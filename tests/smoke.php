<?php
/**
 * Compass ICT — function smoke test.   Open: http://localhost/compass-ict/tests/smoke.php
 *
 * Runs the project's REAL functions against YOUR database: registration, login, course/lesson creation,
 * enrolment, progress, certificates, reviews, payments, packages, question bank, exams, autosave, grading,
 * analytics, profile, password change/reset, contact form, notices, FAQ and security helpers.
 * It creates test rows (names start with "SMOKE", emails smoke-*@example.test) and deletes them at the end.
 * Use a development database only. Works from localhost only. DELETE the tests/ folder before going live.
 */
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Localhost only. Delete the tests/ folder from the server.');
}
ob_start();   // keep headers open: login/session functions send cookies
error_reporting(E_ALL);
ini_set('display_errors', '1');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/exams.php';
require_once __DIR__ . '/../includes/account.php';

$run = $_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify();
$results = [];
$section = '';
$S = [];                       // ids created by the test, used for clean-up
$tag = 'smoke' . date('His') . random_int(10, 99);

function sec(string $s): void { global $section; $section = $s; }
function chk(string $name, $cond, string $detail = ''): bool
{
    global $results, $section;
    $results[] = [$section, $name, (bool) $cond, $detail];
    return (bool) $cond;
}
function guard(string $label, callable $fn): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        chk($label . ' — CRASHED', false, get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')');
    }
}
function lastId(string $table, string $where = '1=1', array $p = []): int
{
    return (int) db_val("SELECT MAX(id) FROM $table WHERE $where", $p);
}

if ($run) {
    $email  = "smoke-$tag@example.test";
    $mobile = '019' . random_int(10000000, 99999999);
    $pass   = 'Smoke12345';

    // ------------------------------------------------------------------ environment
    sec('Environment');
    guard('database', function () { chk('database answers', db_val('SELECT 1') === 1 || (int) db_val('SELECT 1') === 1); });
    $adminId = (int) db_val('SELECT id FROM admins ORDER BY id LIMIT 1');
    $cat = (int) db_val('SELECT id FROM categories ORDER BY id LIMIT 1');
    $sub = (int) db_val('SELECT id FROM subjects ORDER BY id LIMIT 1');
    chk('an admin account exists (admins table)', $adminId > 0);
    chk('categories and subjects exist', $cat > 0 && $sub > 0);

    // ------------------------------------------------------------------ registration & login
    sec('Registration & login');
    guard('registration', function () use ($email, $mobile, $pass, &$S) {
        [$e1, $clean] = validate_registration(['full_name' => 'Smoke Tester', 'email' => $email, 'mobile' => $mobile, 'level' => 'hsc', 'institution' => 'Test', 'password' => $pass, 'confirm_password' => $pass]);
        chk('valid form passes validation', !$e1, json_encode($e1, JSON_UNESCAPED_UNICODE));
        $r = register_student($clean);
        chk('student account created', $r['ok'], json_encode($r['errors'] ?? [], JSON_UNESCAPED_UNICODE));
        $S['uid'] = (int) ($r['user_id'] ?? 0);
        $S['sid'] = (int) db_val('SELECT id FROM students WHERE user_id = ?', [$S['uid']]);
        chk('students row linked to the user', $S['sid'] > 0);
        chk('password stored as a hash', str_starts_with((string) db_val('SELECT password_hash FROM users WHERE id = ?', [$S['uid']]), '$2'));
        [$weak] = validate_registration(['full_name' => 'Weak Pass', 'email' => "smoke-w-$email", 'mobile' => '01911111111', 'level' => 'hsc', 'password' => 'abc', 'confirm_password' => 'abc']);
        chk('weak password rejected', isset($weak['password']));
        [$dup] = validate_registration(['full_name' => 'Dup Mail', 'email' => $email, 'mobile' => '01922222222', 'level' => 'hsc', 'password' => $pass, 'confirm_password' => $pass]);
        chk('duplicate email rejected', isset($dup['email']));
    });
    guard('login', function () use ($email, $pass, $tag) {
        chk('wrong password rejected', !attempt_login($email, 'WrongPass1')['ok']);
        $r = attempt_login($email, $pass);
        chk('correct password logs in as student', $r['ok'] && $r['role'] === 'student', (string) $r['error']);
        chk('session holds the user', (current_user()['email'] ?? '') === $email);
        chk('student cannot use the admin login', !attempt_login($email, $pass, 'admin')['ok']);
        $ghost = "smoke-lock-$tag@example.test";
        for ($i = 0; $i < 5; $i++) { attempt_login($ghost, 'bad'); }
        chk('5 failed logins lock the account temporarily', login_is_throttled($ghost, client_ip()));
    });

    // ------------------------------------------------------------------ courses (admin side) + public views
    sec('Courses, chapters, lessons');
    guard('courses', function () use ($adminId, $cat, $sub, $tag, &$S) {
        $err = save_course(null, ['title' => "SMOKE Free $tag", 'category_id' => $cat, 'subject_id' => $sub, 'price' => '0', 'status' => 'published', 'has_recorded' => '1'], $adminId);
        chk('free course saved', $err === null, (string) $err);
        $S['free'] = lastId('courses', "title = ?", ["SMOKE Free $tag"]);
        chk('negative price rejected', save_course(null, ['title' => 'SMOKE bad', 'category_id' => $cat, 'subject_id' => $sub, 'price' => '-5'], $adminId) !== null);
        chk('chapter saved', save_chapter($S['free'], null, ['title' => 'SMOKE Chapter', 'order_no' => 1]) === null);
        $S['chap'] = lastId('chapters', 'course_id = ?', [$S['free']]);
        chk('topic saved', save_topic($S['free'], ['chapter_id' => $S['chap'], 'title' => 'SMOKE Topic']) === null);
        $S['topic'] = lastId('topics', 'chapter_id = ?', [$S['chap']]);
        foreach ([1, 2] as $n) {
            $form = ['title' => "SMOKE Lesson $n", 'type' => 'recorded', 'duration_minutes' => 10, 'chapter_id' => $S['chap'], 'topic_id' => $S['topic'], 'order_no' => $n];
            if ($n === 1) { $form['is_free_preview'] = '1'; }
            $e = save_lesson($S['free'], null, $form);
            chk("lesson $n saved", $e === null, (string) $e);
        }
        $S['lessons'] = array_map('intval', array_column(db_all('SELECT id FROM lessons WHERE course_id = ? ORDER BY order_no', [$S['free']]), 'id'));
        chk('course lesson counter updated automatically', (int) db_val('SELECT total_classes FROM courses WHERE id = ?', [$S['free']]) === 2);
        chk('unsafe video URL rejected', save_lesson($S['free'], null, ['title' => 'x', 'video_url' => 'javascript:alert(1)']) !== null);
        $slug = (string) db_val('SELECT slug FROM courses WHERE id = ?', [$S['free']]);
        chk('public course page can load it by slug', get_course_by_slug($slug) !== null);
        chk('course listing/search finds it', count(list_courses(null, null, "SMOKE Free $tag")) >= 1);
        $cur = get_curriculum($S['free']);
        chk('curriculum groups lessons under the chapter', isset($cur[0]) && count($cur[0]['lessons']) === 2);
        // paid courses
        foreach (['paid' => ['500', '400'], 'paid2' => ['300', '']] as $k => [$price, $disc]) {
            $e = save_course(null, ['title' => "SMOKE $k $tag", 'category_id' => $cat, 'subject_id' => $sub, 'price' => $price, 'discount_price' => $disc, 'status' => 'published'], $adminId);
            chk("$k course saved", $e === null, (string) $e);
            $S[$k] = lastId('courses', 'title = ?', ["SMOKE $k $tag"]);
        }
        chk('discount price is used as the selling price', effective_price(500, 400) === 400.0);
    });

    // ------------------------------------------------------------------ enrolment, progress, certificate, review
    sec('Enrolment, progress, certificate, review');
    guard('enrolment', function () use (&$S) {
        $sid = $S['sid'];
        $r = enroll_student($sid, $S['free']);
        chk('free course: enrolment works', $r['ok'] && !$r['already']);
        chk('free course: is_enrolled() true', is_enrolled($sid, $S['free']));
        chk('free course: enrolling twice is harmless', enroll_student($sid, $S['free'])['already'] === true);
        $p = enroll_student($sid, $S['paid']);
        chk('PAID course cannot be self-enrolled (payment required)', !$p['ok'] && !empty($p['paid']));
        chk('a lesson that does not exist cannot be completed', mark_lesson_complete($sid, 99999999) === false);
        chk('lesson 1 marked complete', mark_lesson_complete($sid, $S['lessons'][0]));
        chk('progress = 50% after 1 of 2 lessons', (int) db_val('SELECT progress_percent FROM enrollments WHERE student_id = ? AND course_id = ?', [$sid, $S['free']]) === 50);
        chk('lesson 2 marked complete', mark_lesson_complete($sid, $S['lessons'][1]));
        chk('progress = 100% and status completed', db_val("SELECT status FROM enrollments WHERE student_id = ? AND course_id = ?", [$sid, $S['free']]) === 'completed');
        $cert = db_one('SELECT * FROM certificates WHERE student_id = ? AND course_id = ?', [$sid, $S['free']]);
        chk('certificate issued automatically at 100%', $cert !== null);
        if ($cert) {
            $found = get_certificate_by_code($cert['certificate_code']);
            chk('public verification finds the certificate', $found !== null && $found['course_title'] !== '');
            chk('certificate code format CICT-YYYY-XXXXXXXX', (bool) preg_match('/^CICT-\d{4}-[A-F0-9]{8}$/', $cert['certificate_code']));
            chk('verification URL builds', str_contains(certificate_verify_url($cert['certificate_code']), 'certificate/verify.php?id='));
        }
        chk('student received a notification', unread_notification_count($S['uid']) >= 1);
        chk('student can review the completed course', can_review($sid, $S['free']));
        chk('review saved (pending)', save_review($sid, $S['free'], 5, 'SMOKE great course')['ok']);
        $rid = lastId('reviews', 'student_id = ?', [$sid]);
        chk('pending review is NOT public', !in_array('SMOKE great course', array_column(latest_approved_reviews(50), 'review_text'), true));
        chk('admin approves the review', set_review_status($rid, 'approved'));
        chk('approved review is public', in_array('SMOKE great course', array_column(latest_approved_reviews(50), 'review_text'), true));
        chk('cannot review a course you have not completed', !save_review($sid, $S['paid'], 5, 'x')['ok']);
    });

    // ------------------------------------------------------------------ payments & packages
    sec('Payments & packages');
    guard('payments', function () use (&$S, $tag) {
        $sid = $S['sid'];
        $trx = strtoupper('SMK' . dechex(time()) . random_int(10, 99));
        $r = create_payment($sid, 'bkash', $trx, $S['paid'], null);
        chk('payment submitted (pending)', $r['ok'], (string) ($r['error'] ?? ''));
        $pid = (int) ($r['payment_id'] ?? 0);
        chk('amount comes from the database price (400), not the form', (float) db_val('SELECT amount FROM payments WHERE id = ?', [$pid]) === 400.0);
        chk('pending payment gives NO access yet', !is_enrolled($sid, $S['paid']));
        chk('second pending payment for same course blocked', !create_payment($sid, 'bkash', $trx . 'X', $S['paid'], null)['ok']);
        chk('card payments are refused', !create_payment($sid, 'card', 'ABCDEF123', $S['paid2'], null)['ok']);
        chk('bad TrxID format rejected', !create_payment($sid, 'nagad', '!!', $S['paid2'], null)['ok']);
        chk('admin verifies payment', verify_payment($pid));
        chk('verified payment grants access', is_enrolled($sid, $S['paid']));
        chk('verifying twice does nothing', verify_payment($pid) === false);
        chk('payment status is verified', db_val('SELECT status FROM payments WHERE id = ?', [$pid]) === 'verified');
        $dup = create_payment($sid, 'bkash', $trx, $S['paid2'], null);
        chk('same TrxID cannot be reused', !$dup['ok']);
        $trx2 = strtoupper('SMR' . dechex(time()) . random_int(10, 99));
        $r2 = create_payment($sid, 'nagad', $trx2, $S['paid2'], null);
        chk('second payment submitted', $r2['ok']);
        chk('admin can reject a payment', reject_payment((int) $r2['payment_id'], 'SMOKE wrong amount'));
        chk('rejected payment gives no access', !is_enrolled($sid, $S['paid2']));
        // package
        $e = save_package(null, ['name' => "SMOKE Pkg $tag", 'type' => 'academic_package', 'price' => '900', 'course_ids' => [$S['paid'], $S['paid2']], 'status' => 'active']);
        chk('package saved', $e === null, (string) $e);
        $S['pkg'] = lastId('packages', 'name = ?', ["SMOKE Pkg $tag"]);
        chk('package is purchasable', get_purchasable_package($S['pkg']) !== null);
        $trx3 = strtoupper('SMP' . dechex(time()) . random_int(10, 99));
        $r3 = create_payment($sid, 'bkash', $trx3, null, $S['pkg']);
        chk('package payment submitted', $r3['ok'], (string) ($r3['error'] ?? ''));
        chk('package payment verified', verify_payment((int) $r3['payment_id']));
        chk('package gave access to its other course', is_enrolled($sid, $S['paid2']));
    });

    // ------------------------------------------------------------------ question bank
    sec('Question bank');
    guard('questions', function () use ($adminId, $sub, $tag, &$S) {
        $base = ['question_type' => 'mcq', 'subject_id' => $sub, 'option_a' => 'A1', 'option_b' => 'B1', 'option_c' => 'C1', 'option_d' => 'D1', 'difficulty' => 'easy', 'marks' => '1', 'explanation' => 'because', 'chapter_id' => $S['chap'], 'topic_id' => $S['topic']];
        $e = save_question(null, $base + ['question_text' => "SMOKE Q1 $tag", 'correct' => 'B'], $adminId);
        chk('MCQ saved', $e === null, (string) $e);
        $S['q1'] = lastId('questions', 'question_text = ?', ["SMOKE Q1 $tag"]);
        chk('MCQ stored with 4 options and the right correct option', (int) db_val('SELECT COUNT(*) FROM question_options WHERE question_id = ?', [$S['q1']]) === 4
            && db_val('SELECT option_label FROM question_options WHERE question_id = ? AND is_correct = 1', [$S['q1']]) === 'B');
        $e = save_question(null, $base + ['question_text' => "SMOKE Q2 $tag", 'correct' => 'C'], $adminId);
        chk('second MCQ saved', $e === null, (string) $e);
        $S['q2'] = lastId('questions', 'question_text = ?', ["SMOKE Q2 $tag"]);
        $e = save_question(null, ['question_type' => 'cq', 'subject_id' => $sub, 'question_text' => "SMOKE CQ $tag", 'marks' => '4', 'difficulty' => 'medium'], $adminId);
        chk('CQ (written) question saved', $e === null, (string) $e);
        $S['q3'] = lastId('questions', 'question_text = ?', ["SMOKE CQ $tag"]);
        chk('MCQ with a missing option rejected', save_question(null, array_merge($base, ['question_text' => 'x', 'option_d' => '', 'correct' => 'A']), $adminId) !== null);
        chk('editing a question keeps its option rows', save_question($S['q1'], $base + ['question_text' => "SMOKE Q1 $tag edited", 'correct' => 'B'], $adminId) === null
            && (int) db_val('SELECT COUNT(*) FROM question_options WHERE question_id = ?', [$S['q1']]) === 4);
        chk('public question bank search finds it', search_questions(['type' => 'mcq'], 1, 50)['total'] >= 2);
        chk('CSV export protects against formulas', csv_safe('=1+1') === "'=1+1" && csv_unsafe("'=1+1") === '=1+1' && csv_safe('normal') === 'normal');
    });

    // ------------------------------------------------------------------ exam: create, take, autosave, evaluate, grade
    sec('Exam: build, take, grade');
    guard('exam', function () use ($adminId, $sub, $tag, &$S) {
        $sid = $S['sid'];
        $form = ['title' => "SMOKE Exam $tag", 'exam_type' => 'chapter', 'course_id' => '', 'subject_id' => $sub, 'duration_minutes' => '20', 'pass_marks' => '2', 'randomize_questions' => '1', 'randomize_options' => '1', 'is_free' => '1', 'status' => 'draft'];
        chk('exam created (draft)', save_exam(null, $form, $adminId) === null);
        $S['exam'] = lastId('exams', 'title = ?', ["SMOKE Exam $tag"]);
        chk('exam cannot be published without questions', save_exam($S['exam'], array_merge($form, ['status' => 'published']), $adminId) !== null);
        chk('questions attached to the exam', set_exam_questions($S['exam'], [$S['q1'] => 1, $S['q2'] => 1, $S['q3'] => 4]) === null);
        chk('total marks calculated (6)', (float) db_val('SELECT total_marks FROM exams WHERE id = ?', [$S['exam']]) === 6.0);
        chk('exam published', save_exam($S['exam'], array_merge($form, ['status' => 'published']), $adminId) === null);
        $exam = get_exam($S['exam']);
        chk('student may take the free exam', can_access_exam($sid, $exam));
        chk('window is open (no start/end set)', exam_window_status($exam) === 'open');

        $aid = start_attempt($sid, $S['exam']);
        $attempt = db_one('SELECT * FROM attempts WHERE id = ?', [$aid]);
        chk('attempt started, server timer > 0', attempt_seconds_remaining($attempt, $exam) > 0);
        $qs = get_attempt_questions($exam, $aid);
        chk('3 questions served', count($qs) === 3);
        chk('question order is stable for the same attempt', array_column($qs, 'id') === array_column(get_attempt_questions($exam, $aid), 'id'));
        $byId = [];
        foreach ($qs as $q) { $byId[(int) $q['id']] = $q; }
        $correct = static function (array $q): int { foreach ($q['options'] as $o) { if ((int) $o['is_correct'] === 1) { return (int) $o['id']; } } return 0; };
        $wrong = static function (array $q): int { foreach ($q['options'] as $o) { if ((int) $o['is_correct'] !== 1) { return (int) $o['id']; } } return 0; };
        chk('autosave: correct answer', save_attempt_answer($attempt, $exam, $S['q1'], $correct($byId[$S['q1']]), null, false)['ok']);
        chk('autosave: wrong answer + marked for review', save_attempt_answer($attempt, $exam, $S['q2'], $wrong($byId[$S['q2']]), null, true)['ok']);
        chk('autosave: written answer', save_attempt_answer($attempt, $exam, $S['q3'], null, 'SMOKE my written answer', false)['ok']);
        chk('autosave refuses an option from another question', save_attempt_answer($attempt, $exam, $S['q1'], $correct($byId[$S['q2']]), null, false)['error'] === 'bad_option');
        chk('autosave refuses a question not in the exam', save_attempt_answer($attempt, $exam, 99999999, 1, null, false)['error'] === 'bad_question');
        chk('mark-for-review flag was stored', (int) db_val('SELECT is_marked_for_review FROM answers WHERE attempt_id = ? AND question_id = ?', [$aid, $S['q2']]) === 1);

        $posted = saved_answers_as_posted($qs, $aid);
        $res = evaluate_and_submit_attempt($attempt, $exam, $qs, $posted, false);
        chk('exam submitted and evaluated', $res['ok']);
        $result = get_result_by_attempt($aid, $sid);
        chk('result: 1 correct, 1 wrong', $result && (int) $result['correct_count'] === 1 && (int) $result['wrong_count'] === 1, json_encode($result));
        chk('result: obtained 1 of 6, accuracy 50%', $result && (float) $result['obtained_marks'] === 1.0 && (float) $result['total_marks'] === 6.0 && (float) $result['accuracy_percent'] === 50.0);
        chk('result: below pass mark = fail, rank assigned', $result && $result['pass_status'] === 'fail' && (int) $result['rank_position'] >= 1);
        chk('autosave is refused after submission', save_attempt_answer(db_one('SELECT * FROM attempts WHERE id = ?', [$aid]), $exam, $S['q1'], 1, null, false)['error'] === 'closed');
        chk('review screen data loads', count(get_attempt_review($aid, $sid)) === 3);
        // grading
        $pending = pending_cq_answers($S['exam']);
        chk('written answer waits in the grading queue', count($pending) === 1);
        chk('marks above the maximum are refused', grade_cq_answer((int) $pending[0]['id'], 9.0) !== null);
        chk('teacher grades the written answer (3/4)', grade_cq_answer((int) $pending[0]['id'], 3.0) === null);
        $result = get_result_by_attempt($aid, $sid);
        chk('result updated to 4/6 and now passes', (float) $result['obtained_marks'] === 4.0 && $result['pass_status'] === 'pass');
        chk('graded answer leaves the queue', count(pending_cq_answers($S['exam'])) === 0);
        $S['attempt'] = $aid;
    });

    // ------------------------------------------------------------------ analytics
    sec('Analytics');
    guard('analytics', function () use (&$S) {
        $sid = $S['sid'];
        $st = student_exam_stats($sid);
        chk('overall stats', $st['total_exams'] >= 1 && $st['avg_percent'] > 0, json_encode($st));
        foreach (['score_trend_series' => 'trend', 'answer_split_totals' => 'split', 'subject_performance' => 'subject', 'chapter_performance' => 'chapter', 'difficulty_performance' => 'difficulty', 'exam_type_performance' => 'exam types', 'weak_topics' => 'weak topics', 'exam_history_with_comparison' => 'history'] as $fn => $label) {
            $v = $fn($sid);
            chk("$label query runs", is_array($v));
        }
        chk('history shows the exam with a class average', count(exam_history_with_comparison($sid)) >= 1);
        chk('recent results + upcoming exams queries run', is_array(recent_results($sid)) && is_array(upcoming_exams_for_student($sid)));
    });

    // ------------------------------------------------------------------ account
    sec('Profile, password, reset, contact');
    guard('account', function () use ($email, $mobile, $pass, $tag, &$S) {
        $uid = $S['uid'];
        $r = update_profile($uid, ['full_name' => 'Smoke Renamed', 'mobile' => $mobile, 'level' => 'degree', 'institution' => 'SMOKE Uni']);
        chk('profile updated', $r['ok'], json_encode($r['errors'], JSON_UNESCAPED_UNICODE));
        chk('profile change stored', db_val('SELECT academic_level FROM students WHERE user_id = ?', [$uid]) === 'degree');
        chk('invalid mobile rejected', !update_profile($uid, ['full_name' => 'Smoke Renamed', 'mobile' => '123', 'level' => 'hsc'])['ok']);
        $user = current_user();
        chk('change password: wrong current password refused', is_string(change_password($user, 'WrongPass1', 'Smoke99999', 'Smoke99999')));
        chk('change password: weak new password refused', is_string(change_password($user, $pass, 'abc', 'abc')));
        chk('change password works', change_password($user, $pass, 'Smoke99999', 'Smoke99999') === null);
        chk('old password no longer works, new one does', !attempt_login($email, $pass)['ok'] && attempt_login($email, 'Smoke99999')['ok']);

        $reset = create_password_reset($email);
        chk('password reset link created', $reset !== null && str_contains($reset['link'], 'reset-password.php?token='));
        if ($reset) {
            parse_str((string) parse_url($reset['link'], PHP_URL_QUERY), $q);
            $token = (string) ($q['token'] ?? '');
            chk('token is 64 hex chars and only its hash is stored', preg_match('/^[a-f0-9]{64}$/', $token) === 1 && db_val('SELECT 1 FROM password_resets WHERE token_hash = ?', [hash('sha256', $token)]) !== null && db_val('SELECT 1 FROM password_resets WHERE token_hash = ?', [$token]) === null);
            chk('valid token recognised', find_valid_reset($token) !== null);
            chk('reset: weak password refused', is_string(complete_password_reset($token, 'abc', 'abc')));
            chk('reset completes', complete_password_reset($token, 'Reset12345a', 'Reset12345a') === null);
            chk('token cannot be used twice', is_string(complete_password_reset($token, 'Another12345', 'Another12345')) && find_valid_reset($token) === null);
            chk('login works with the reset password', attempt_login($email, 'Reset12345a')['ok']);
        }
        chk('reset for an unknown email creates nothing', create_password_reset("nobody-$tag@example.test") === null);

        $ce = "smoke-contact-$tag@example.test";
        chk('contact message saved', save_contact_message(['name' => 'Smoke Visitor', 'email' => $ce, 'subject' => 'hi', 'message' => 'This is a smoke test message.']) === null
            && (int) db_val('SELECT COUNT(*) FROM contact_messages WHERE email = ?', [$ce]) === 1);
        save_contact_message(['name' => 'Bot', 'email' => $ce, 'message' => 'Bot message long enough', 'website' => 'http://spam']);
        chk('honeypot: bot message is silently dropped', (int) db_val('SELECT COUNT(*) FROM contact_messages WHERE email = ?', [$ce]) === 1);
        chk('too-short message refused', is_string(save_contact_message(['name' => 'Smoke Visitor', 'email' => $ce, 'message' => 'short'])));
        chk('invalid email refused', is_string(save_contact_message(['name' => 'Smoke Visitor', 'email' => 'nope', 'message' => 'This is long enough text.'])));
    });

    // ------------------------------------------------------------------ notices & faq
    sec('Notices & FAQ');
    guard('content', function () use ($adminId, $tag, &$S) {
        chk('notice saved', save_notice(null, ['title' => "SMOKE Notice $tag", 'category' => 'general', 'publish_date' => date('Y-m-d'), 'status' => 'published'], $adminId) === null);
        $S['notice'] = lastId('notices', 'title = ?', ["SMOKE Notice $tag"]);
        chk('published notice appears on the site', in_array("SMOKE Notice $tag", array_column(latest_notices(100), 'title'), true));
        chk('invalid notice date refused', save_notice(null, ['title' => 'x', 'category' => 'general', 'publish_date' => '2026-13-45'], $adminId) !== null);
        chk('FAQ saved', save_faq(null, ['question' => "SMOKE FAQ $tag?", 'answer' => 'answer', 'order_no' => 999, 'status' => 'active']) === null);
        $S['faq'] = lastId('faqs', 'question = ?', ["SMOKE FAQ $tag?"]);
        chk('active FAQ appears on the site', in_array("SMOKE FAQ $tag?", array_column(active_faqs(), 'question'), true));
    });

    // ------------------------------------------------------------------ security helpers
    sec('Security helpers');
    guard('security', function () {
        chk('YouTube embed accepted', safe_embed_url('https://www.youtube.com/embed/abcdefghijk') !== null);
        chk('javascript: URL rejected', safe_embed_url('javascript:alert(1)') === null);
        chk('other website rejected', safe_embed_url('https://evil.example/embed/abcdefghijk') === null);
        chk('open redirect //evil.com blocked', safe_next('//evil.com', 'student') === null && safe_next('https://evil.com', 'student') === null);
        chk('student cannot be redirected into admin/', safe_next('admin/dashboard.php', 'student') === null);
        chk('internal page allowed', safe_next('student/exams.php', 'student') === 'student/exams.php');
        chk('mobile normalised (+8801…)', normalize_mobile('+8801712345678') === '01712345678' && is_valid_mobile('01712345678') && !is_valid_mobile('01212345678'));
        chk('password rules', password_error('abc') !== null && password_error('abcdefgh') !== null && password_error('abcdefg1') === null);
        $_POST['csrf_token'] = csrf_token();
        chk('CSRF: correct token accepted', csrf_verify());
        $_POST['csrf_token'] = 'forged';
        chk('CSRF: forged token refused', !csrf_verify());
        chk('output escaping', e('<script>"x"</script>') === '&lt;script&gt;&quot;x&quot;&lt;/script&gt;');
    });

    // ------------------------------------------------------------------ clean-up
    sec('Clean-up');
    $in = static fn (array $a): string => $a ? implode(',', array_map('intval', $a)) : '0';
    $sids = [(int) ($S['sid'] ?? 0)]; $uids = [(int) ($S['uid'] ?? 0)];
    $cids = array_filter([$S['free'] ?? 0, $S['paid'] ?? 0, $S['paid2'] ?? 0]);
    $eids = [(int) ($S['exam'] ?? 0)];
    $qids = array_filter([$S['q1'] ?? 0, $S['q2'] ?? 0, $S['q3'] ?? 0]);
    $pids = [(int) ($S['pkg'] ?? 0)];
    $att = array_column(db_all('SELECT id FROM attempts WHERE student_id IN (' . $in($sids) . ')'), 'id');
    $sql = [
        'DELETE FROM answers WHERE attempt_id IN (' . $in($att) . ')',
        'DELETE FROM results WHERE attempt_id IN (' . $in($att) . ')',
        'DELETE FROM attempts WHERE student_id IN (' . $in($sids) . ')',
        'DELETE FROM lesson_progress WHERE student_id IN (' . $in($sids) . ')',
        'DELETE FROM certificates WHERE student_id IN (' . $in($sids) . ')',
        'DELETE FROM reviews WHERE student_id IN (' . $in($sids) . ')',
        'DELETE FROM notifications WHERE user_id IN (' . $in($uids) . ')',
        'DELETE FROM password_resets WHERE user_id IN (' . $in($uids) . ')',
        'DELETE FROM payments WHERE student_id IN (' . $in($sids) . ')',
        'DELETE FROM subscriptions WHERE student_id IN (' . $in($sids) . ')',
        'DELETE FROM enrollments WHERE student_id IN (' . $in($sids) . ')',
        'DELETE FROM exam_questions WHERE exam_id IN (' . $in($eids) . ')',
        'DELETE FROM exams WHERE id IN (' . $in($eids) . ')',
        'DELETE FROM question_options WHERE question_id IN (' . $in($qids) . ')',
        'DELETE FROM questions WHERE id IN (' . $in($qids) . ')',
        'DELETE FROM package_courses WHERE package_id IN (' . $in($pids) . ')',
        'DELETE FROM packages WHERE id IN (' . $in($pids) . ')',
        'DELETE FROM lessons WHERE course_id IN (' . $in($cids) . ')',
        'DELETE FROM topics WHERE chapter_id IN (SELECT id FROM chapters WHERE course_id IN (' . $in($cids) . '))',
        'DELETE FROM chapters WHERE course_id IN (' . $in($cids) . ')',
        'DELETE FROM courses WHERE id IN (' . $in($cids) . ')',
        'DELETE FROM students WHERE id IN (' . $in($sids) . ')',
        'DELETE FROM users WHERE id IN (' . $in($uids) . ')',
        "DELETE FROM login_attempts WHERE email LIKE 'smoke-%@example.test'",
        "DELETE FROM contact_messages WHERE email LIKE 'smoke-%@example.test'",
        'DELETE FROM notices WHERE id IN (' . $in([(int) ($S['notice'] ?? 0)]) . ')',
        'DELETE FROM faqs WHERE id IN (' . $in([(int) ($S['faq'] ?? 0)]) . ')',
    ];
    $leftover = [];
    foreach ($sql as $stmt) {
        try { db()->exec($stmt); } catch (Throwable $e) { $leftover[] = substr($stmt, 0, 60) . ' → ' . $e->getMessage(); }
    }
    chk('all test rows removed', !$leftover, implode(' | ', $leftover));
    chk('no SMOKE rows left in courses/users', (int) db_val("SELECT COUNT(*) FROM courses WHERE title LIKE 'SMOKE %'") === 0 && (int) db_val("SELECT COUNT(*) FROM users WHERE email LIKE 'smoke-%@example.test'") === 0);
    $_SESSION = [];
}

$pass = count(array_filter($results, static fn ($r) => $r[2]));
$fail = count($results) - $pass;
$noise = trim((string) ob_get_clean());   // PHP warnings/notices raised during the run
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><title>Compass ICT — smoke test</title>
<style>body{font-family:system-ui,sans-serif;max-width:920px;margin:28px auto;padding:0 16px;color:#172033}
h2{margin:26px 0 6px;font-size:1.05rem;color:#004E9B}.r{padding:6px 12px;border-left:4px solid #1a9c5b;margin:3px 0;background:#f6fbf8;border-radius:4px}
.f{border-color:#c73c1f;background:#fff4f1}small{display:block;color:#5c6b80;word-break:break-word}button{background:#ff6500;color:#fff;border:0;padding:12px 22px;border-radius:999px;font-size:1rem;cursor:pointer}</style></head><body>
<h1>Compass ICT — function smoke test</h1>
<?php if (!$run): ?>
  <p>This runs the real functions against <strong>your database</strong> and then deletes the test rows (names start with <code>SMOKE</code>). Use a development database. It takes a few seconds.</p>
  <form method="post"><?php echo csrf_field(); ?><button>Run all tests</button></form>
<?php else: ?>
  <p style="font-size:1.15rem"><strong><?php echo $fail === 0 ? '✔ All ' . $pass . ' checks passed.' : '✘ ' . $fail . ' of ' . count($results) . ' checks FAILED, ' . $pass . ' passed.'; ?></strong></p>
  <?php $last = ''; foreach ($results as [$s, $n, $ok, $d]): if ($s !== $last) { echo '<h2>' . htmlspecialchars($s) . '</h2>'; $last = $s; } ?>
    <div class="r <?php echo $ok ? '' : 'f'; ?>"><?php echo $ok ? '✔' : '✘'; ?> <?php echo htmlspecialchars($n); ?><?php if (!$ok && $d !== ''): ?><small><?php echo htmlspecialchars($d); ?></small><?php endif; ?></div>
  <?php endforeach; ?>
  <?php if ($noise !== ''): ?><h2>PHP warnings / notices raised during the run</h2><pre style="white-space:pre-wrap;background:#fff4f1;padding:10px;border-radius:6px"><?php echo htmlspecialchars(strip_tags($noise)); ?></pre><?php endif; ?>
  <p style="margin-top:22px;color:#5c6b80">Send me the red (✘) lines exactly as shown. Delete the <code>tests/</code> folder before going live. <a href="smoke.php">Run again</a></p>
<?php endif; ?>
</body></html>
