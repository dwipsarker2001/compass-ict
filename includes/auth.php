<?php
/**
 * Authentication & authorization.
 * Include this file (directly or via a header include) BEFORE any output.
 * It starts a hardened session as a side effect.
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

// Valid bcrypt hash of a random string. Compared against when the email is
// unknown so "unknown email" and "wrong password" take the same time.
const DUMMY_HASH = '$2y$10$oF5psuWQfEdV2r6.tkjcbe6AjqqSlc6uq35LlUa9NuxpGjKfYEVTi';

// ============================================================================
// Session
// ============================================================================
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');   // reject unknown session ids
    ini_set('session.use_only_cookies', '1');  // never accept ids from the URL
    ini_set('session.use_trans_sid', '0');

    $https = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    session_name('COMPASSSID');
    session_set_cookie_params([
        'lifetime' => 0,               // ends when the browser closes
        'path'     => BASE_PATH,
        'secure'   => $https,          // automatically on when served over HTTPS
        'httponly' => true,            // not readable from JavaScript
        'samesite' => 'Lax',
    ]);
    session_start();

    if (isset($_SESSION['uid'])) {
        $ua      = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
        $idle    = isset($_SESSION['last_seen']) && (time() - (int) $_SESSION['last_seen'] > SESSION_IDLE_TIMEOUT);
        $changed = isset($_SESSION['ua']) && !hash_equals((string) $_SESSION['ua'], $ua);
        if ($idle || $changed) {
            reset_session();
            flash('error', $idle
                ? 'দীর্ঘসময় নিষ্ক্রিয় থাকায় সেশন শেষ হয়েছে। আবার লগইন করুন।'
                : 'নিরাপত্তার কারণে আবার লগইন করুন।');
        }
    }
    $_SESSION['last_seen'] = time();
}

/** Wipe session data and issue a fresh session id. */
function reset_session(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

// ============================================================================
// Current user & role guards
// ============================================================================
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (empty($_SESSION['uid'])) {
        return null;
    }
    // Re-read from DB each request so a suspended/banned account loses access immediately.
    $row = db_one(
        'SELECT u.id, u.full_name, u.email, u.phone, u.role, u.status,
                s.id AS student_id, s.academic_level, s.institution
           FROM users u
           LEFT JOIN students s ON s.user_id = u.id
          WHERE u.id = ?',
        [(int) $_SESSION['uid']]
    );
    if ($row === null || $row['status'] !== 'active') {
        reset_session();
        return null;
    }
    return $user = $row;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function dashboard_path(string $role): string
{
    return $role === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php';
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        $uri  = $_SERVER['REQUEST_URI'] ?? '';
        $next = str_starts_with($uri, BASE_PATH) ? substr($uri, strlen(BASE_PATH)) : '';
        $probe = str_starts_with($next, 'admin/') ? 'admin' : 'student';   // format check only; role is re-checked after login
        flash('error', 'চালিয়ে যেতে অনুগ্রহ করে লগইন করুন।');
        redirect('pages/login.php' . (safe_next($next, $probe) !== null ? '?next=' . rawurlencode($next) : ''));
    }
    return $user;
}

/** Allow only users with $role. Others are sent to their own dashboard. */
function require_role(string $role): array
{
    $user = require_login();
    if ($user['role'] !== $role) {
        flash('error', 'এই পেজে আপনার অ্যাক্সেস নেই।');
        redirect(dashboard_path($user['role']));
    }
    return $user;
}

// ============================================================================
// Login
// ============================================================================
function login_is_throttled(string $email, string $ip): bool
{
    $w = (int) LOGIN_WINDOW_MINUTES;
    $perPair = (int) db_val(
        "SELECT COUNT(*) FROM login_attempts
          WHERE email = ? AND ip_address = ? AND success = 0
            AND attempted_at > (NOW() - INTERVAL $w MINUTE)",
        [$email, $ip]
    );
    if ($perPair >= LOGIN_MAX_FAILS) {
        return true;
    }
    $perIp = (int) db_val(
        "SELECT COUNT(*) FROM login_attempts
          WHERE ip_address = ? AND success = 0
            AND attempted_at > (NOW() - INTERVAL $w MINUTE)",
        [$ip]
    );
    return $perIp >= LOGIN_MAX_FAILS_PER_IP;
}

function record_login_attempt(string $email, string $ip, bool $success): void
{
    db_run('INSERT INTO login_attempts (email, ip_address, success) VALUES (?, ?, ?)', [$email, $ip, (int) $success]);
    if (random_int(1, 100) === 1) {   // occasional housekeeping
        db_run('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 7 DAY)');
    }
}

/** Bind a verified user to a fresh session. */
function login_user(int $userId): void
{
    session_regenerate_id(true);       // prevents session fixation
    $_SESSION['uid']       = $userId;
    $_SESSION['ua']        = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    $_SESSION['last_seen'] = time();
    unset($_SESSION['csrf']);          // new session → new CSRF token
    db_run('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$userId]);
}

/**
 * @param string|null $requiredRole restrict to one role (admin login page)
 * @return array{ok:bool, error:?string, role:?string}
 */
function attempt_login(string $email, string $password, ?string $requiredRole = null): array
{
    $fail    = static fn (string $m): array => ['ok' => false, 'error' => $m, 'role' => null];
    $generic = 'ইমেইল বা পাসওয়ার্ড সঠিক নয়।';
    $email   = strtolower(trim($email));
    $ip      = client_ip();

    if ($email === '' || $password === '' || strlen($email) > 150 || strlen($password) > 1024) {
        return $fail($generic);
    }
    if (login_is_throttled($email, $ip)) {
        return $fail('অনেকবার ভুল চেষ্টা হয়েছে। ' . LOGIN_WINDOW_MINUTES . ' মিনিট পর আবার চেষ্টা করুন।');
    }

    $user = db_one('SELECT id, password_hash, role, status FROM users WHERE email = ?', [$email]);
    $hash = $user['password_hash'] ?? DUMMY_HASH;
    $pwOk = password_verify($password, $hash);

    if ($user === null || !$pwOk || ($requiredRole !== null && $user['role'] !== $requiredRole)) {
        record_login_attempt($email, $ip, false);
        return $fail($generic);
    }
    if ($user['status'] !== 'active') {   // only revealed after a correct password
        record_login_attempt($email, $ip, false);
        return $fail('আপনার অ্যাকাউন্টটি বর্তমানে সক্রিয় নয়। সহায়তার জন্য যোগাযোগ করুন।');
    }

    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        db_run('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    db_run('DELETE FROM login_attempts WHERE email = ? AND ip_address = ? AND success = 0', [$email, $ip]);
    record_login_attempt($email, $ip, true);
    login_user((int) $user['id']);
    return ['ok' => true, 'error' => null, 'role' => $user['role']];
}

// ============================================================================
// Registration (students only — the role is never read from user input)
// ============================================================================
/** @return array{0: array<string,string>, 1: array<string,string>} [errors, cleaned values] */
function validate_registration(array $in): array
{
    $errors = [];
    $name   = trim((string) preg_replace('/\s+/u', ' ', (string) ($in['full_name'] ?? '')));
    $email  = strtolower(trim((string) ($in['email'] ?? '')));
    $mobile = normalize_mobile((string) ($in['mobile'] ?? ''));
    $level  = (string) ($in['level'] ?? '');
    $inst   = trim((string) preg_replace('/\s+/u', ' ', (string) ($in['institution'] ?? '')));
    $pass   = (string) ($in['password'] ?? '');
    $conf   = (string) ($in['confirm_password'] ?? '');

    $len = mb_strlen($name);
    if ($len < 3 || $len > 100 || !preg_match('/^[\p{L}\p{M}\s.\'\-]+$/u', $name)) {
        $errors['full_name'] = 'সঠিক পুরো নাম লিখুন (৩–১০০ অক্ষর, শুধু অক্ষর)।';
    }
    if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'সঠিক ইমেইল ঠিকানা দিন।';
    }
    if (!is_valid_mobile($mobile)) {
        $errors['mobile'] = 'সঠিক মোবাইল নম্বর দিন (যেমন 01XXXXXXXXX)।';
    }
    if (!in_array($level, ['hsc', 'degree', 'honours'], true)) {
        $errors['level'] = 'একাডেমিক লেভেল নির্বাচন করুন।';
    }
    if (mb_strlen($inst) > 200) {
        $errors['institution'] = 'প্রতিষ্ঠানের নাম ২০০ অক্ষরের মধ্যে হতে হবে।';
    }
    if (($msg = password_error($pass)) !== null) {
        $errors['password'] = $msg;
    } elseif ($pass !== $conf) {
        $errors['confirm_password'] = 'পাসওয়ার্ড দুটি মিলছে না।';
    }

    if (!isset($errors['email']) && db_val('SELECT 1 FROM users WHERE email = ?', [$email])) {
        $errors['email'] = 'এই ইমেইল দিয়ে ইতোমধ্যে অ্যাকাউন্ট আছে।';
    }
    if (!isset($errors['mobile']) && db_val('SELECT 1 FROM users WHERE phone = ?', [$mobile])) {
        $errors['mobile'] = 'এই মোবাইল নম্বর দিয়ে ইতোমধ্যে অ্যাকাউন্ট আছে।';
    }

    return [$errors, [
        'full_name' => $name, 'email' => $email, 'mobile' => $mobile,
        'level' => $level, 'institution' => $inst, 'password' => $pass,
    ]];
}

/**
 * Creates users + students rows in one transaction.
 * @return array{ok:bool, errors:array<string,string>, user_id:?int}
 */
function register_student(array $d): array
{
    $pdo = db();
    try {
        $pdo->beginTransaction();
        db_run(
            "INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?, ?, ?, ?, 'student')",
            [$d['full_name'], $d['email'], $d['mobile'], password_hash($d['password'], PASSWORD_DEFAULT)]
        );
        $userId = (int) $pdo->lastInsertId();
        db_run(
            'INSERT INTO students (user_id, academic_level, institution) VALUES (?, ?, ?)',
            [$userId, $d['level'], $d['institution'] !== '' ? $d['institution'] : null]
        );
        $pdo->commit();
        return ['ok' => true, 'errors' => [], 'user_id' => $userId];
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e->getCode() === '23000') {   // unique key hit in a race between check and insert
            return ['ok' => false, 'errors' => ['email' => 'এই ইমেইল বা মোবাইল দিয়ে ইতোমধ্যে অ্যাকাউন্ট আছে।'], 'user_id' => null];
        }
        error_log('register_student failed: ' . $e->getMessage());
        return ['ok' => false, 'errors' => ['form' => 'রেজিস্ট্রেশন সম্পন্ন করা যায়নি। কিছুক্ষণ পর আবার চেষ্টা করুন।'], 'user_id' => null];
    }
}

// ============================================================================
// HTTP security headers
// ============================================================================
function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');                       // no clickjacking from other sites
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        header('Strict-Transport-Security: max-age=31536000');
    }
    // Pages use some inline scripts/styles, so 'unsafe-inline' is kept; the policy still blocks
    // foreign scripts, plugins and framing. Enforced in production, report-only while developing
    // (so a missed CDN shows up in the browser console instead of breaking the page).
    $csp = "default-src 'self'; "
         . "script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com; "
         . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
         . "font-src 'self' https://fonts.gstatic.com data:; "
         . "img-src 'self' data: https:; "
         . "frame-src https://www.youtube.com https://www.youtube-nocookie.com https://player.vimeo.com; "
         . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'";
    header((APP_ENV === 'production' ? 'Content-Security-Policy: ' : 'Content-Security-Policy-Report-Only: ') . $csp);
}

send_security_headers();
start_secure_session();
