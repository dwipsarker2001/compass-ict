<?php
/**
 * Free-course enrolment endpoint. enroll_student() refuses paid courses, so
 * paid courses are sent to checkout (pages/checkout.php), where access is only
 * granted after an admin verifies the payment.
 */
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/courses.php';

$user = require_role('student');

$courseId = (int) ($_POST['course_id'] ?? 0);
$slug     = (string) ($_POST['slug'] ?? '');
$back     = 'course-details.php' . ($slug !== '' ? '?slug=' . rawurlencode($slug) : '');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify() || $courseId <= 0) {
    flash('error', 'অনুরোধটি সম্পন্ন করা যায়নি। আবার চেষ্টা করুন।');
    redirect($back);
}

$res = enroll_student((int) $user['student_id'], $courseId);
if (!empty($res['paid']) && $slug !== '') {
    redirect('pages/checkout.php?course=' . rawurlencode($slug));
}
if (!$res['ok']) {
    flash('error', $res['error'] ?? 'এনরোলমেন্ট সম্পন্ন করা যায়নি।');
} elseif ($res['already']) {
    flash('info', 'আপনি ইতোমধ্যে এই কোর্সে এনরোল করা আছেন।');
} else {
    flash('success', 'এনরোলমেন্ট সফল হয়েছে! কোর্সটি এখন আপনার ড্যাশবোর্ডে পাবেন।');
}

redirect($res['ok'] && !$res['already'] ? '../student/courses.php' : $back);
