<?php
// Kept for old links: certificate verification is public and lives in /certificate/verify.php
require_once __DIR__ . '/../includes/auth.php';
$id = (string) ($_GET['id'] ?? '');
redirect('certificate/verify.php' . (preg_match('/^[A-Za-z0-9\-]{8,40}$/', $id) ? '?id=' . rawurlencode($id) : ''));
