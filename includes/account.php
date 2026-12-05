<?php
/**
 * Account features (Phase 11): profile editing, change password, password reset
 * and the public Contact form. Needs includes/auth.php (login throttling) loaded first.
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/engagement.php';
require_once __DIR__ . '/auth.php';   // login_is_throttled(), record_login_attempt()

// ============================================================================
// Profile
// ============================================================================

/** Updates name, mobile, level and institution. The email (the login) is deliberately not editable here. */
function update_profile(int $userId, array $in): array
{
    $errors = [];
    $name   = trim((string) preg_replace('/\s+/u', ' ', (string) ($in['full_name'] ?? '')));
    $mobile = normalize_mobile((string) ($in['mobile'] ?? ''));
    $level  = (string) ($in['level'] ?? '');
    $inst   = trim((string) preg_replace('/\s+/u', ' ', (string) ($in['institution'] ?? '')));

    $len = mb_strlen($name);
    if ($len < 3 || $len > 100 || !preg_match('/^[\p{L}\p{M}\s.\'\-]+$/u', $name)) {
        $errors['full_name'] = 'সঠিক পুরো নাম লিখুন (৩–১০০ অক্ষর, শুধু অক্ষর)।';
    }
    if (!is_valid_mobile($mobile)) {
        $errors['mobile'] = 'সঠিক মোবাইল নম্বর দিন (যেমন 01XXXXXXXXX)।';
    } elseif (db_val('SELECT 1 FROM users WHERE phone = ? AND id != ?', [$mobile, $userId]) !== null) {
        $errors['mobile'] = 'এই মোবাইল নম্বর অন্য একটি অ্যাকাউন্টে ব্যবহৃত হচ্ছে।';
    }
    if (!in_array($level, ['hsc', 'degree', 'honours'], true)) {
        $errors['level'] = 'একাডেমিক লেভেল নির্বাচন করুন।';
    }
    if (mb_strlen($inst) > 200) {
        $errors['institution'] = 'প্রতিষ্ঠানের নাম ২০০ অক্ষরের মধ্যে হতে হবে।';
    }
    if ($errors) {
        return ['ok' => false, 'errors' => $errors];
    }
    $pdo = db();
    try {
        $pdo->beginTransaction();
        db_run('UPDATE users SET full_name = ?, phone = ? WHERE id = ?', [$name, $mobile, $userId]);
        db_run('UPDATE students SET academic_level = ?, institution = ? WHERE user_id = ?', [$level, $inst !== '' ? $inst : null, $userId]);
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e->getCode() === '23000') {
            return ['ok' => false, 'errors' => ['mobile' => 'এই মোবাইল নম্বর অন্য একটি অ্যাকাউন্টে ব্যবহৃত হচ্ছে।']];
        }
        error_log('update_profile failed: ' . $e->getMessage());
        return ['ok' => false, 'errors' => ['form' => 'প্রোফাইল সংরক্ষণ করা যায়নি। আবার চেষ্টা করুন।']];
    }
    return ['ok' => true, 'errors' => []];
}

/**
 * Changes the password after checking the CURRENT one. Wrong current passwords count toward the
 * same lockout as failed logins, so this form can't be used to guess a password.
 */
function change_password(array $user, string $current, string $new, string $confirm): ?string
{
    $email = strtolower((string) $user['email']);
    $ip    = client_ip();
    if (login_is_throttled($email, $ip)) {
        return 'অনেকবার ভুল চেষ্টা হয়েছে। ' . LOGIN_WINDOW_MINUTES . ' মিনিট পর আবার চেষ্টা করুন।';
    }
    $hash = (string) db_val('SELECT password_hash FROM users WHERE id = ?', [$user['id']]);
    if ($current === '' || !password_verify($current, $hash)) {
        record_login_attempt($email, $ip, false);
        return 'বর্তমান পাসওয়ার্ড সঠিক নয়।';
    }
    if (($msg = password_error($new)) !== null) {
        return $msg;
    }
    if ($new !== $confirm) {
        return 'নতুন পাসওয়ার্ড দুটি মিলছে না।';
    }
    if (hash_equals($current, $new)) {
        return 'নতুন পাসওয়ার্ড আগের পাসওয়ার্ডের থেকে আলাদা হতে হবে।';
    }
    db_run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
    session_regenerate_id(true);
    notify_user((int) $user['id'], 'আপনার পাসওয়ার্ড পরিবর্তন করা হয়েছে', 'আপনি না করে থাকলে এখনই আমাদের জানান।');
    return null;
}

// ============================================================================
// Password reset (email link)
// ============================================================================

/**
 * Creates a reset token for an ACTIVE account and returns the link, or null when nothing was
 * created (unknown email, inactive account, or rate limit). Callers must show the SAME message
 * either way so the form can't be used to discover which emails are registered.
 */
function create_password_reset(string $email): ?array
{
    $email = strtolower(trim($email));
    if ($email === '' || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return null;
    }
    $ip = client_ip();
    if ((int) db_val('SELECT COUNT(*) FROM password_resets WHERE ip_address = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [$ip]) >= 5) {
        return null;
    }
    $user = db_one("SELECT id, email, full_name FROM users WHERE email = ? AND status = 'active'", [$email]);
    if ($user === null) {
        return null;
    }
    if ((int) db_val('SELECT COUNT(*) FROM password_resets WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [$user['id']]) >= 3) {
        return null;
    }
    $token = bin2hex(random_bytes(32));                       // 256-bit secret, only ever sent by email
    db_run('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$user['id']]);   // older links stop working
    db_run(
        'INSERT INTO password_resets (user_id, token_hash, expires_at, ip_address) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 60 MINUTE), ?)',
        [$user['id'], hash('sha256', $token), $ip]
    );
    return ['user' => $user, 'link' => absolute_url('pages/reset-password.php?token=' . $token)];
}

/** Sends the reset email with PHP mail(). Returns false when the server has no mail setup (typical for XAMPP). */
function send_password_reset_email(array $user, string $link): bool
{
    $from = setting('contact_email');
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
        $from = 'no-reply@' . preg_replace('/[^A-Za-z0-9.\-]/', '', explode(':', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'))[0]);
    }
    $subject = '=?UTF-8?B?' . base64_encode('পাসওয়ার্ড রিসেট — Compass ICT with Kamran Sir') . '?=';
    $body = "আপনার পাসওয়ার্ড রিসেট করতে নিচের লিংকে ক্লিক করুন (৬০ মিনিট পর্যন্ত কার্যকর):\r\n\r\n$link\r\n\r\n"
          . "আপনি অনুরোধ না করে থাকলে এই ইমেইলটি উপেক্ষা করুন — আপনার পাসওয়ার্ড অপরিবর্তিত থাকবে।\r\n";
    $headers = "From: Compass ICT <$from>\r\nContent-Type: text/plain; charset=UTF-8\r\nMIME-Version: 1.0\r\n";
    return @mail((string) $user['email'], $subject, $body, $headers);   // $user['email'] was validated by filter_var above
}

/** The still-valid reset row for a token, or null (malformed, unknown, used or expired). */
function find_valid_reset(string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    return db_one(
        "SELECT pr.id, pr.user_id, u.email FROM password_resets pr JOIN users u ON u.id = pr.user_id
          WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW() AND u.status = 'active'",
        [hash('sha256', $token)]
    );
}

/** Sets the new password, burns the token (and any other open ones) and clears the login lockout. */
function complete_password_reset(string $token, string $new, string $confirm): ?string
{
    if (($msg = password_error($new)) !== null) {
        return $msg;
    }
    if ($new !== $confirm) {
        return 'পাসওয়ার্ড দুটি মিলছে না।';
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $row = db_one(
            "SELECT pr.id, pr.user_id, u.email FROM password_resets pr JOIN users u ON u.id = pr.user_id
              WHERE pr.token_hash = ? AND pr.used_at IS NULL AND pr.expires_at > NOW() AND u.status = 'active' FOR UPDATE",
            [hash('sha256', $token)]
        );
        if ($row === null) {
            $pdo->rollBack();
            return 'এই লিংকটির মেয়াদ শেষ হয়েছে বা আগেই ব্যবহার করা হয়েছে। নতুন করে অনুরোধ করুন।';
        }
        db_run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $row['user_id']]);
        db_run('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$row['user_id']]);
        db_run('DELETE FROM login_attempts WHERE email = ?', [strtolower((string) $row['email'])]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('complete_password_reset failed: ' . $e->getMessage());
        return 'পাসওয়ার্ড পরিবর্তন করা যায়নি। আবার চেষ্টা করুন।';
    }
    notify_user((int) $row['user_id'], 'আপনার পাসওয়ার্ড রিসেট করা হয়েছে', 'আপনি না করে থাকলে এখনই আমাদের জানান।');
    return null;
}

// ============================================================================
// Contact form
// ============================================================================

/** Saves a contact message. Returns an error text, or null (also null for a bot that filled the hidden field). */
function save_contact_message(array $in): ?string
{
    if (trim((string) ($in['website'] ?? '')) !== '') {   // honeypot: humans never see this field
        return null;
    }
    $name  = trim((string) preg_replace('/\s+/u', ' ', (string) ($in['name'] ?? '')));
    $email = strtolower(trim((string) ($in['email'] ?? '')));
    $subj  = trim((string) preg_replace('/\s+/u', ' ', (string) ($in['subject'] ?? '')));
    $msg   = trim((string) ($in['message'] ?? ''));
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
        return 'আপনার নাম লিখুন (২–১০০ অক্ষর)।';
    }
    if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'সঠিক ইমেইল ঠিকানা দিন।';
    }
    if (mb_strlen($subj) > 200) {
        return 'বিষয় ২০০ অক্ষরের মধ্যে লিখুন।';
    }
    if (mb_strlen($msg) < 10 || mb_strlen($msg) > 3000) {
        return 'বার্তা ১০–৩০০০ অক্ষরের মধ্যে লিখুন।';
    }
    $ip = client_ip();
    if ((int) db_val('SELECT COUNT(*) FROM contact_messages WHERE ip_address = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [$ip]) >= 5) {
        return 'আপনি অনেকগুলো বার্তা পাঠিয়েছেন। কিছুক্ষণ পর আবার চেষ্টা করুন।';
    }
    db_run('INSERT INTO contact_messages (name, email, subject, message, ip_address) VALUES (?, ?, ?, ?, ?)', [$name, $email, $subj !== '' ? $subj : null, $msg, $ip]);
    return null;
}
