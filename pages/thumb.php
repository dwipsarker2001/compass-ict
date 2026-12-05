<?php
// Streams a PUBLISHED course's thumbnail. uploads/ itself is blocked by Apache, so this is the only way to reach the file.
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/database.php';

$c = db_one("SELECT thumbnail FROM courses WHERE id = ? AND status = 'published'", [(int) ($_GET['course'] ?? 0)]);
$file = $c && $c['thumbnail'] ? dirname(__DIR__) . '/uploads/courses/' . basename((string) $c['thumbnail']) : '';
if ($file === '' || !is_file($file)) {
    http_response_code(404);
    exit;
}
$types = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
if (!isset($types[$ext])) {
    http_response_code(404);
    exit;
}
header('Content-Type: ' . $types[$ext]);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=86400');
header('Content-Length: ' . filesize($file));
readfile($file);
