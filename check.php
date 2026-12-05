<?php
/**
 * Setup self-check — open http://localhost/compass-ict/check.php
 * Shows what is wrong with the PHP/MySQL setup (missing tables, old database, disabled extensions, folders).
 * Works ONLY from the same computer (localhost). DELETE this file before putting the site online.
 */
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('This page only works on localhost. Delete check.php from the server.');
}
header('Content-Type: text/html; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', '1');

$rows = [];
$add = static function (string $name, bool $ok, string $detail = '', string $fix = '') use (&$rows): void {
    $rows[] = [$ok, $name, $detail, $fix];
};

// 1. PHP
$add('PHP version ≥ 8.0', version_compare(PHP_VERSION, '8.0.0', '>='), 'Found ' . PHP_VERSION, 'Install the current XAMPP (PHP 8.x).');
foreach (['pdo_mysql', 'mbstring', 'fileinfo', 'json', 'ctype'] as $ext) {
    $add("PHP extension: $ext", extension_loaded($ext), '', "Open xampp/php/php.ini, remove the ';' before extension=$ext, restart Apache.");
}

// 2. Config + DB connection
$cfgOk = is_file(__DIR__ . '/includes/config.php');
$add('includes/config.php found', $cfgOk, '', 'Unzip the whole project into htdocs/compass-ict/ (keep the folder structure).');
$pdo = null;
if ($cfgOk) {
    require_once __DIR__ . '/includes/config.php';
    $add('Project folder URL', true, 'BASE_PATH = ' . BASE_PATH . '   (it should match your browser address, e.g. /compass-ict/)');
    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $add('Database connection', true, 'Connected to "' . DB_NAME . '" as ' . DB_USER . ' (MySQL ' . $pdo->query('SELECT VERSION()')->fetchColumn() . ')');
    } catch (Throwable $e) {
        $add('Database connection', false, $e->getMessage(),
            'Start MySQL in the XAMPP control panel. Import sql/database.sql in phpMyAdmin. If your MySQL root has a password, put it in includes/config.local.php: <?php define(\'DB_PASS\', \'yourpassword\');');
    }
}

// 3. Tables and migrations
if ($pdo) {
    $expected = 'users students admins categories subjects courses course_categories chapters topics lessons materials enrollments packages package_courses subscriptions questions question_options exams exam_questions attempts answers results payments reviews notices faqs certificates certificate_verifications notifications settings login_attempts lesson_progress password_resets contact_messages';
    $have = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $missing = array_values(array_diff(explode(' ', $expected), $have));
    $add('All ' . count(explode(' ', $expected)) . ' tables exist', !$missing, $missing ? 'Missing: ' . implode(', ', $missing) : 'OK',
        'Import the LATEST sql/database.sql into a fresh database (drop the old compass_ict first), or run the phase*_migration.sql files in order.');

    $cols = static function (string $table) use ($pdo): array {
        try { return $pdo->query('SHOW COLUMNS FROM `' . $table . '`')->fetchAll(PDO::FETCH_COLUMN); } catch (Throwable $e) { return []; }
    };
    $needCols = ['lesson_progress' => ['student_id', 'last_viewed_at'], 'payments' => ['course_id', 'rejection_note'],
                 'enrollments' => ['student_id', 'expiry_date', 'progress_percent'], 'answers' => ['is_marked_for_review'], 'users' => ['phone', 'status']];
    foreach ($needCols as $t => $cs) {
        if (!in_array($t, $have, true)) continue;
        $lack = array_diff($cs, $cols($t));
        $add("Table `$t` is the current version", !$lack, $lack ? 'Missing columns: ' . implode(', ', $lack) : 'OK',
            'Your database is older than the code. Run the phase*_migration.sql files (phase7 → phase12) or re-import database.sql.');
    }

    foreach (['users' => 2, 'courses' => 1, 'lessons' => 1, 'questions' => 1, 'exams' => 1, 'settings' => 5] as $t => $min) {
        if (!in_array($t, $have, true)) continue;
        $n = (int) $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        $add("Sample data in `$t`", $n >= $min, "$n rows", 'The sample data did not import — re-import sql/database.sql completely (it must finish without errors).');
    }
}

// 4. Folders and session
foreach (['uploads/materials', 'uploads/courses'] as $d) {
    $p = __DIR__ . '/' . $d;
    $add("Folder $d is writable", is_dir($p) && is_writable($p), '', 'Create the folder inside the project (uploads/materials, uploads/courses).');
}
$add('Sessions work', session_start() && session_id() !== '', '', 'Check session.save_path in php.ini.');
$add('Email sending (mail())', false, 'XAMPP has no mail server by default — password-reset emails will not arrive. In development the link is shown on screen instead.', 'Optional now; set up mail before going live.');

$failed = count(array_filter($rows, static fn ($r) => !$r[0]));
?>
<!DOCTYPE html>
<html lang="bn"><head><meta charset="utf-8"><title>Compass ICT — Setup check</title>
<style>body{font-family:system-ui,sans-serif;max-width:860px;margin:30px auto;padding:0 16px;color:#172033}
.r{border:1px solid #e1edf3;border-radius:10px;padding:12px 14px;margin:8px 0}.ok{border-left:5px solid #1a9c5b}.bad{border-left:5px solid #c73c1f;background:#fff5f3}
small{color:#5c6b80;display:block;margin-top:4px}code{background:#f0f5f8;padding:1px 5px;border-radius:4px}</style></head><body>
<h1>Compass ICT — Setup check</h1>
<p><strong><?php echo $failed === 0 ? '✔ Everything checked looks fine.' : '✘ ' . $failed . ' problem(s) found — fix them from the top.'; ?></strong></p>
<?php foreach ($rows as [$ok, $name, $detail, $fix]): ?>
  <div class="r <?php echo $ok ? 'ok' : 'bad'; ?>"><?php echo $ok ? '✔' : '✘'; ?> <strong><?php echo htmlspecialchars($name); ?></strong>
    <?php if ($detail): ?><small><?php echo htmlspecialchars($detail); ?></small><?php endif; ?>
    <?php if (!$ok && $fix): ?><small><b>Fix:</b> <?php echo htmlspecialchars($fix); ?></small><?php endif; ?></div>
<?php endforeach; ?>
<p style="margin-top:24px;color:#5c6b80;">When everything is fixed, <b>delete check.php</b>. If the site still shows an error, copy the exact error text (or the line from <code>xampp/php/logs/php_error_log</code>) and send it.</p>
</body></html>
