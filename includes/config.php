<?php
/**
 * COMPASS ICT — configuration.
 *
 * Do NOT put real passwords in this file. Create includes/config.local.php
 * (same folder) and define() your own values there; it is loaded first and
 * should never be shared or committed. Example:
 *
 *   <?php
 *   define('DB_PASS', 'your-mysql-password');
 *   define('APP_ENV', 'production');
 */
declare(strict_types=1);

$__local = __DIR__ . '/config.local.php';
if (is_file($__local)) {
    require $__local;
}

// --- Database (env vars win, e.g. Docker; else XAMPP defaults: root with empty password — change this!) -----
defined('DB_HOST') || define('DB_HOST', getenv('DB_HOST') !== false ? (string) getenv('DB_HOST') : '127.0.0.1');
defined('DB_NAME') || define('DB_NAME', getenv('DB_NAME') !== false ? (string) getenv('DB_NAME') : 'compass_ict');
defined('DB_USER') || define('DB_USER', getenv('DB_USER') !== false ? (string) getenv('DB_USER') : 'root');
defined('DB_PASS') || define('DB_PASS', getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '');

// --- Environment --------------------------------------------------------------
defined('APP_ENV') || define('APP_ENV', getenv('APP_ENV') !== false ? (string) getenv('APP_ENV') : 'development');   // 'development' | 'production'

// --- Auth / session policy ----------------------------------------------------
defined('SESSION_IDLE_TIMEOUT')     || define('SESSION_IDLE_TIMEOUT', 7200); // seconds of inactivity
defined('LOGIN_MAX_FAILS')          || define('LOGIN_MAX_FAILS', 5);         // per email + IP
defined('LOGIN_MAX_FAILS_PER_IP')   || define('LOGIN_MAX_FAILS_PER_IP', 20); // per IP, any email
defined('LOGIN_WINDOW_MINUTES')     || define('LOGIN_WINDOW_MINUTES', 15);
defined('PASSWORD_MIN_LENGTH')      || define('PASSWORD_MIN_LENGTH', 8);

// Public origin used in certificate QR codes, e.g. 'https://compassict.com' (auto-detected when empty)
defined('APP_URL') || define('APP_URL', getenv('APP_URL') !== false ? (string) getenv('APP_URL') : '');

// --- Commerce (Phase 7) ----------------------------------------------------------
defined('COURSE_ACCESS_DAYS')       || define('COURSE_ACCESS_DAYS', 180);    // access granted per course purchase
defined('SUBSCRIPTION_DAYS')        || define('SUBSCRIPTION_DAYS', 30);      // access granted per monthly payment

// --- Errors: never show raw errors to visitors in production ------------------
ini_set('log_errors', '1');
ini_set('display_errors', APP_ENV === 'development' ? '1' : '0');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Dhaka');

// --- URL path of the project root, auto-detected (e.g. "/compass-ict/") --------
if (!defined('BASE_PATH')) {
    $root = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    $doc  = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $path = ($doc !== '' && strpos($root, $doc) === 0) ? substr($root, strlen($doc)) : '/compass-ict';
    define('BASE_PATH', rtrim($path, '/') . '/');
}
