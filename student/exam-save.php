<?php
// JSON endpoint used by assets/js/exam.js to autosave one answer. Same rules as the exam page:
// logged-in student, CSRF token, an exam they may take, an attempt that is still running.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exams.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$fail = static function (int $code, string $err): void {
    http_response_code($code);
    echo json_encode(['ok' => false, 'error' => $err]);
    exit;
};

$user = current_user();
if ($user === null || $user['role'] !== 'student') {
    $fail(401, 'login');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify()) {
    $fail(403, 'csrf');
}
$exam = get_exam((int) ($_POST['exam'] ?? 0));
if ($exam === null || $exam['status'] !== 'published' || !can_access_exam((int) $user['student_id'], $exam)) {
    $fail(404, 'exam');
}
$attempt = get_active_attempt((int) $user['student_id'], (int) $exam['id']);
if ($attempt === null) {
    $fail(409, 'no_attempt');
}
$res = save_attempt_answer($attempt, $exam, (int) ($_POST['question_id'] ?? 0), $_POST['option_id'] ?? null, $_POST['text'] ?? null, ($_POST['marked'] ?? '0') === '1');
if (!$res['ok']) {
    $fail($res['error'] === 'time_up' ? 409 : 422, $res['error']);
}
echo json_encode(['ok' => true]);
