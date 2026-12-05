<?php
// Logout is POST-only + CSRF-protected so other sites can't log a user out with an <img> tag.
require_once __DIR__ . '/../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    reset_session();
    flash('success', 'সফলভাবে লগআউট হয়েছে।');
    redirect('pages/login.php');
}
redirect('index.php');
