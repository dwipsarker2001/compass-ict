<?php
// Streams an uploaded study file ONLY to an enrolled student (or an admin). Files live in uploads/materials,
// which Apache blocks directly, so this script is the only way in.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/courses.php';

$user = require_login();
$m = db_one('SELECT m.*, c.status AS course_status FROM materials m JOIN courses c ON c.id = m.course_id WHERE m.id = ?', [(int) ($_GET['id'] ?? 0)]);
$allowed = $m !== null && ($user['role'] === 'admin' || ($user['role'] === 'student' && is_enrolled((int) $user['student_id'], (int) $m['course_id'])));
$file = $m ? dirname(__DIR__) . '/uploads/materials/' . basename((string) $m['file_path']) : '';
if (!$allowed || !is_file($file)) {
    http_response_code(404);
    exit('File not found.');
}
$types = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
$ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
$name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $m['title']) . '.' . $ext;
header('Content-Type: ' . ($types[$ext] ?? 'application/octet-stream'));
header('Content-Disposition: attachment; filename="' . $name . '"');   // always download, never render in the page
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($file));
readfile($file);
exit;
