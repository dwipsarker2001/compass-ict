<?php
/**
 * Reusable helpers: output escaping, URLs, CSRF, flash messages, validation.
 * Requires config.php to be loaded first (BASE_PATH, PASSWORD_MIN_LENGTH).
 */
declare(strict_types=1);

require_once __DIR__ . '/database.php';   // setting() reads the database

/** Escape for HTML output. Use on EVERY dynamic value you print. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Absolute URL path for a project-relative path: url('student/dashboard.php'). */
function url(string $path = ''): string
{
    return BASE_PATH . ltrim($path, '/');
}

/** Full https://host/... URL for a project-relative path. Set APP_URL in config.local.php for production (the Host header is client-controlled). */
function absolute_url(string $path): string
{
    $https  = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    $origin = (defined('APP_URL') && APP_URL !== '') ? rtrim((string) APP_URL, '/') : ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    return $origin . url($path);
}

/** Redirect to a project-relative path (or a '/'-prefixed absolute path) and stop. */
function redirect(string $path)
{
    header('Location: ' . (str_starts_with($path, '/') ? $path : url($path)));
    exit;
}

/** Client IP. REMOTE_ADDR only — X-Forwarded-For can be forged by the client. */
function client_ip(): string
{
    $ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP);
    return $ip !== false ? $ip : '0.0.0.0';
}

function setting(string $key, string $default = ''): string
{
    $v = db_val('SELECT setting_value FROM settings WHERE setting_key = ?', [$key]);
    return $v === null ? $default : (string) $v;
}

/** Instructor photo: assets/images/kamran-sir.jpg if you add it, otherwise an initial avatar (no stock-photo stranger). */
function instructor_photo(string $base, string $alt = 'Md. Kamran Ahmad'): string
{
    if (is_file(__DIR__ . '/../assets/images/kamran-sir.jpg')) {
        return '<img src="' . e($base) . 'assets/images/kamran-sir.jpg" alt="' . e($alt) . '" style="width:100%;height:100%;object-fit:cover;">';
    }
    return '<div class="avatar-initial avatar-lg" role="img" aria-label="' . e($alt) . '" style="width:140px;height:140px;font-size:3.4rem;margin:auto;">K</div>';
}

// --- CSRF -----------------------------------------------------------------------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(?string $token = null): bool
{
    $token ??= (string) ($_POST['csrf_token'] ?? '');
    return $token !== '' && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

// --- Flash messages (shown once after a redirect) --------------------------------
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'msg' => $message];
}

function flash_render(): string
{
    $out = '';
    foreach ($_SESSION['flash'] ?? [] as $f) {
        $type = in_array($f['type'], ['success', 'error', 'info'], true) ? $f['type'] : 'info';
        $out .= '<div class="container"><div class="flash flash-' . $type . '" role="status">'
              . e($f['msg']) . '</div></div>';
    }
    unset($_SESSION['flash']);
    return $out;
}

/** Previously submitted (escaped) form value, for sticky forms. Never used for passwords. */
function old(string $key): string
{
    $v = $_POST[$key] ?? '';
    return is_scalar($v) ? e($v) : '';
}

/**
 * Returns the URL only if it is an https embed from an allowed video host
 * (YouTube / Vimeo); otherwise null. Stops javascript:/data: or arbitrary-site iframes.
 */
function safe_embed_url(?string $url): ?string
{
    $url = trim((string) $url);
    if (preg_match('#^https://(www\.youtube(-nocookie)?\.com/embed/[A-Za-z0-9_\-]{6,20}|player\.vimeo\.com/video/\d{4,12})(\?[A-Za-z0-9=&_%\-]*)?$#', $url)) {
        return $url;
    }
    return null;
}

// --- Validation -------------------------------------------------------------------
/** Bangla → ASCII digits, strips spaces/dashes, converts +880… / 880… to 01… */
function normalize_mobile(string $mobile): string
{
    $mobile = strtr($mobile, [
        '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
        '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
    ]);
    $mobile = preg_replace('/[\s\-()]/', '', $mobile) ?? '';
    if (str_starts_with($mobile, '+880')) {
        $mobile = '0' . substr($mobile, 4);
    } elseif (str_starts_with($mobile, '880')) {
        $mobile = '0' . substr($mobile, 3);
    }
    return $mobile;
}

/** Bangladeshi mobile: 01[3-9] followed by 8 digits. */
function is_valid_mobile(string $mobile): bool
{
    return preg_match('/^01[3-9]\d{8}$/', $mobile) === 1;
}

/** Returns an error message, or null when the password is acceptable. */
function password_error(string $password): ?string
{
    if (strlen($password) < PASSWORD_MIN_LENGTH) {
        return 'পাসওয়ার্ড কমপক্ষে ' . PASSWORD_MIN_LENGTH . ' অক্ষরের হতে হবে।';
    }
    if (strlen($password) > 72) {   // bcrypt only uses the first 72 bytes
        return 'পাসওয়ার্ড ৭২ বাইটের বেশি হতে পারবে না।';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'পাসওয়ার্ডে অন্তত একটি ইংরেজি অক্ষর ও একটি সংখ্যা থাকতে হবে।';
    }
    return null;
}

/**
 * Validates a post-login "next" target. Only internal student/admin/pages
 * paths are allowed (blocks open redirects like //evil.com or https://…).
 */
function safe_next(?string $next, string $role): ?string
{
    $next = trim((string) $next);
    if (!preg_match('#^(student|admin|pages)/[A-Za-z0-9_\-/]+\.php(\?[A-Za-z0-9_=&\-]*)?$#', $next)) {
        return null;
    }
    if (preg_match('#^pages/(login|register|logout)\.php#', $next)) {
        return null;
    }
    if (str_starts_with($next, 'admin/') && $role !== 'admin') {
        return null;
    }
    if (str_starts_with($next, 'student/') && $role !== 'student') {
        return null;
    }
    return $next;
}
