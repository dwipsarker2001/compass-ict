<?php
/**
 * Exam engine (Phase 5): question bank queries, exam listing/access,
 * attempt lifecycle (start/resume/submit), server-side auto-evaluation,
 * and result/analytics aggregation.
 *
 * Security note: the exam timer is ADVISORY on the client. The real deadline
 * is always recomputed server-side from attempts.started_at + duration_minutes,
 * and evaluate_and_submit_attempt() is the only place marks are produced.
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

require_once __DIR__ . '/engagement.php';
require_once __DIR__ . '/courses.php';   // is_enrolled() is used by can_access_exam()

// ============================================================================
// Question bank
// ============================================================================

/** Published-course-independent question bank search for pages/question-bank.php. */
function search_questions(array $filters, int $page = 1, int $perPage = 10): array
{
    // Subjects are level-independent (ICT/English/Bangla are shared across HSC/Degree/
    // Honours, subjects.category_id is always NULL), so a question's "level" has to be
    // derived through its chapter's course instead of through subjects->categories.
    $where  = ["q.status = 'active'"];
    $params = [];

    if (!empty($filters['level'])) {
        $where[] = 'cat.slug = ?';
        $params[] = $filters['level'];
    }
    if (!empty($filters['subject'])) {
        $where[] = 'sub.slug = ?';
        $params[] = $filters['subject'];
    }
    if (!empty($filters['chapter'])) {
        $where[] = 'q.chapter_id = ?';
        $params[] = (int) $filters['chapter'];
    }
    if (!empty($filters['topic'])) {
        $where[] = 'q.topic_id = ?';
        $params[] = (int) $filters['topic'];
    }
    if (!empty($filters['type']) && in_array($filters['type'], ['mcq', 'cq'], true)) {
        $where[] = 'q.question_type = ?';
        $params[] = $filters['type'];
    }
    if (!empty($filters['difficulty']) && in_array($filters['difficulty'], ['easy', 'medium', 'hard'], true)) {
        $where[] = 'q.difficulty = ?';
        $params[] = $filters['difficulty'];
    }

    $joins = "JOIN subjects sub ON sub.id = q.subject_id
              LEFT JOIN chapters ch ON ch.id = q.chapter_id
              LEFT JOIN courses crs ON crs.id = ch.course_id
              LEFT JOIN categories cat ON cat.id = crs.category_id";
    $whereSql = implode(' AND ', $where);
    $total = (int) db_val("SELECT COUNT(*) FROM questions q $joins WHERE $whereSql", $params);

    $perPage = max(1, min(50, $perPage));
    $offset  = (max(1, $page) - 1) * $perPage;
    $rows = db_all(
        "SELECT q.*, sub.name AS subject_name, ch.title AS chapter_title
           FROM questions q $joins
          WHERE $whereSql
          ORDER BY q.id DESC
          LIMIT $perPage OFFSET $offset",
        $params
    );

    foreach ($rows as &$r) {
        $r['options'] = db_all(
            'SELECT * FROM question_options WHERE question_id = ? ORDER BY order_no, id',
            [$r['id']]
        );
    }
    unset($r);

    return ['items' => $rows, 'total' => $total, 'pages' => (int) ceil($total / $perPage)];
}

// ============================================================================
// Exam listing & access
// ============================================================================

function get_exam(int $examId): ?array
{
    return db_one(
        "SELECT e.*, c.title AS course_title, c.slug AS course_slug, sub.name AS subject_name
           FROM exams e
           LEFT JOIN courses c  ON c.id = e.course_id
           LEFT JOIN subjects sub ON sub.id = e.subject_id
          WHERE e.id = ?",
        [$examId]
    );
}

/** Published exams for the public exams listing page. */
function list_public_exams(): array
{
    return db_all(
        "SELECT e.*, c.title AS course_title, sub.name AS subject_name,
                (SELECT COUNT(*) FROM exam_questions eq WHERE eq.exam_id = e.id) AS question_count
           FROM exams e
           LEFT JOIN courses c  ON c.id = e.course_id
           LEFT JOIN subjects sub ON sub.id = e.subject_id
          WHERE e.status = 'published'
          ORDER BY e.id DESC"
    );
}

/** Exams a specific student can see, each annotated with their attempt status. */
function list_student_exams(int $studentId): array
{
    $rows = db_all(
        "SELECT e.*, c.title AS course_title,
                (SELECT COUNT(*) FROM exam_questions eq WHERE eq.exam_id = e.id) AS question_count
           FROM exams e
           LEFT JOIN courses c ON c.id = e.course_id
          WHERE e.status = 'published'
            AND (
                  e.is_free = 1
                  OR e.course_id IS NULL
                  OR e.course_id IN (SELECT course_id FROM enrollments WHERE student_id = ?)
            )
          ORDER BY e.id DESC",
        [$studentId]
    );
    foreach ($rows as &$r) {
        $attempt = db_one(
            "SELECT a.status, r.obtained_marks, r.total_marks, r.accuracy_percent, r.pass_status
               FROM attempts a LEFT JOIN results r ON r.attempt_id = a.id
              WHERE a.exam_id = ? AND a.student_id = ?
              ORDER BY a.id DESC LIMIT 1",
            [$r['id'], $studentId]
        );
        $r['attempt'] = $attempt;
        $r['window']  = exam_window_status($r);
    }
    unset($r);
    return $rows;
}

/** 'upcoming' | 'closed' | 'open' based on exam.start_time / end_time. */
function exam_window_status(array $exam): string
{
    $now = time();
    if (!empty($exam['start_time']) && strtotime($exam['start_time']) > $now) {
        return 'upcoming';
    }
    if (!empty($exam['end_time']) && strtotime($exam['end_time']) < $now) {
        return 'closed';
    }
    return 'open';
}

/** Whether a student is allowed to attempt this exam (course access rule). */
function can_access_exam(int $studentId, array $exam): bool
{
    if ((int) $exam['is_free'] === 1 || $exam['course_id'] === null) {
        return true;
    }
    return is_enrolled($studentId, (int) $exam['course_id']);
}

// ============================================================================
// Attempts
// ============================================================================

function get_active_attempt(int $studentId, int $examId): ?array
{
    return db_one(
        "SELECT * FROM attempts WHERE exam_id = ? AND student_id = ? AND status = 'in_progress' ORDER BY id DESC LIMIT 1",
        [$examId, $studentId]
    );
}

function get_latest_attempt(int $studentId, int $examId): ?array
{
    return db_one(
        'SELECT * FROM attempts WHERE exam_id = ? AND student_id = ? ORDER BY id DESC LIMIT 1',
        [$examId, $studentId]
    );
}

/** Starts a brand-new attempt. Caller must already have confirmed there is no attempt yet. */
function start_attempt(int $studentId, int $examId): int
{
    db_run(
        "INSERT INTO attempts (exam_id, student_id, started_at, status) VALUES (?, ?, NOW(), 'in_progress')",
        [$examId, $studentId]
    );
    return (int) db()->lastInsertId();
}

/** Seconds remaining before the server-side deadline for an in-progress attempt. */
function attempt_seconds_remaining(array $attempt, array $exam): int
{
    $deadline = strtotime($attempt['started_at']) + ((int) $exam['duration_minutes'] * 60);
    return max(0, $deadline - time());
}

/**
 * Deterministically shuffled question list for one attempt (stable across page
 * reloads because the shuffle is seeded from the attempt id, not stored in the DB).
 * Each question carries its options, similarly shuffled when randomize_options is on.
 */
function get_attempt_questions(array $exam, int $attemptId): array
{
    $rows = db_all(
        'SELECT eq.marks AS exam_marks, q.*
           FROM exam_questions eq JOIN questions q ON q.id = eq.question_id
          WHERE eq.exam_id = ?
          ORDER BY eq.order_no, eq.id',
        [$exam['id']]
    );

    if ((int) $exam['randomize_questions'] === 1) {
        $rows = seeded_shuffle($rows, $attemptId * 97 + 1);
    }

    foreach ($rows as &$q) {
        $opts = db_all('SELECT * FROM question_options WHERE question_id = ? ORDER BY order_no, id', [$q['id']]);
        if ((int) $exam['randomize_options'] === 1) {
            $opts = seeded_shuffle($opts, $attemptId * 97 + (int) $q['id']);
        }
        $q['options'] = $opts;
    }
    unset($q);

    return $rows;
}

/** Fisher-Yates shuffle seeded for reproducibility (same seed -> same order every time). */
function seeded_shuffle(array $items, int $seed): array
{
    mt_srand($seed);
    for ($i = count($items) - 1; $i > 0; $i--) {
        $j = mt_rand(0, $i);
        [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
    }
    mt_srand();   // reseed randomly so nothing else in the request is affected
    return $items;
}

/**
 * Evaluates and finalizes an attempt: scores every MCQ answer against the
 * correct option (CQ answers are stored but left for manual grading),
 * writes the results row, and marks the attempt submitted.
 *
 * @param array $postedAnswers [question_id => ['option_id' => ?int, 'text' => ?string]]
 */
function evaluate_and_submit_attempt(array $attempt, array $exam, array $questions, array $postedAnswers, bool $isAutoSubmit): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $totalMarks = 0.0;
        $obtained   = 0.0;
        $correct = $wrong = $skipped = 0;

        foreach ($questions as $q) {
            $marks = (float) $q['exam_marks'];
            $totalMarks += $marks;
            $posted = $postedAnswers[$q['id']] ?? null;

            if ($q['question_type'] === 'mcq') {
                $selectedId = $posted['option_id'] ?? null;
                if ($selectedId === null) {
                    $skipped++;
                    $isCorrect = null;
                    $awarded = 0.0;
                } else {
                    $correctOpt = null;
                    foreach ($q['options'] as $opt) {
                        if ((int) $opt['is_correct'] === 1) {
                            $correctOpt = (int) $opt['id'];
                        }
                    }
                    $isCorrect = ($correctOpt !== null && $correctOpt === (int) $selectedId);
                    $awarded = $isCorrect ? $marks : 0.0;
                    $isCorrect ? $correct++ : $wrong++;
                }
                db_run(
                    'INSERT INTO answers (attempt_id, question_id, selected_option_id, is_correct, marks_obtained)
                     VALUES (?, ?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE selected_option_id = VALUES(selected_option_id),
                                             is_correct = VALUES(is_correct), marks_obtained = VALUES(marks_obtained)',
                    [$attempt['id'], $q['id'], $selectedId, $isCorrect === null ? null : (int) $isCorrect, $awarded]
                );
                $obtained += $awarded;
            } else {   // CQ — stored for the teacher to grade manually; not auto-scored
                $text = trim((string) ($posted['text'] ?? ''));
                if ($text === '') {
                    $skipped++;
                }
                db_run(
                    'INSERT INTO answers (attempt_id, question_id, answer_text, marks_obtained)
                     VALUES (?, ?, ?, 0)
                     ON DUPLICATE KEY UPDATE answer_text = VALUES(answer_text)',
                    [$attempt['id'], $q['id'], $text !== '' ? $text : null]
                );
            }
        }

        $attempted = $correct + $wrong;
        $accuracy  = $attempted > 0 ? round(($correct / $attempted) * 100, 2) : 0.0;
        $pass      = $obtained >= (float) $exam['pass_marks'] ? 'pass' : 'fail';
        $startedTs = strtotime($attempt['started_at']);
        $timeTaken = max(0, time() - $startedTs);

        db_run(
            "UPDATE attempts SET status = ?, submitted_at = NOW(), time_taken_seconds = ? WHERE id = ?",
            [$isAutoSubmit ? 'auto_submitted' : 'submitted', $timeTaken, $attempt['id']]
        );
        db_run(
            'INSERT INTO results (attempt_id, exam_id, student_id, total_marks, obtained_marks, correct_count, wrong_count, skipped_count, accuracy_percent, pass_status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE total_marks = VALUES(total_marks), obtained_marks = VALUES(obtained_marks),
                                     correct_count = VALUES(correct_count), wrong_count = VALUES(wrong_count),
                                     skipped_count = VALUES(skipped_count), accuracy_percent = VALUES(accuracy_percent),
                                     pass_status = VALUES(pass_status)',
            [$attempt['id'], $exam['id'], $attempt['student_id'], $totalMarks, $obtained, $correct, $wrong, $skipped, $accuracy, $pass]
        );

        // Simple live rank: 1 + how many other submitted attempts on this exam scored higher.
        $rank = 1 + (int) db_val(
            "SELECT COUNT(*) FROM results WHERE exam_id = ? AND obtained_marks > ? AND attempt_id != ?",
            [$exam['id'], $obtained, $attempt['id']]
        );
        db_run('UPDATE results SET rank_position = ? WHERE attempt_id = ?', [$rank, $attempt['id']]);

        $pdo->commit();
        notify_student((int) $attempt['student_id'], 'পরীক্ষার ফলাফল প্রস্তুত', $exam['title'], 'student/result-detail.php?attempt=' . (int) $attempt['id']);
        return ['ok' => true, 'attempt_id' => $attempt['id']];
    } catch (Throwable $e) {
        $pdo->rollBack();
        error_log('evaluate_and_submit_attempt failed: ' . $e->getMessage());
        return ['ok' => false];
    }
}

// ============================================================================
// Results & analytics
// ============================================================================

function get_result_by_attempt(int $attemptId, int $studentId): ?array
{
    return db_one(
        "SELECT r.*, e.title AS exam_title, e.exam_type, e.duration_minutes, a.time_taken_seconds, a.status AS attempt_status
           FROM results r
           JOIN exams e ON e.id = r.exam_id
           JOIN attempts a ON a.id = r.attempt_id
          WHERE r.attempt_id = ? AND r.student_id = ?",
        [$attemptId, $studentId]
    );
}

/** Per-question breakdown for the "detailed solution" review screen. */
function get_attempt_review(int $attemptId, int $studentId): array
{
    $attempt = db_one('SELECT * FROM attempts WHERE id = ? AND student_id = ?', [$attemptId, $studentId]);
    if ($attempt === null) {
        return [];
    }
    $questions = db_all(
        'SELECT eq.marks AS exam_marks, q.*
           FROM exam_questions eq JOIN questions q ON q.id = eq.question_id
          WHERE eq.exam_id = ?
          ORDER BY eq.order_no, eq.id',
        [$attempt['exam_id']]
    );
    foreach ($questions as &$q) {
        $q['options'] = db_all('SELECT * FROM question_options WHERE question_id = ? ORDER BY order_no, id', [$q['id']]);
        $q['answer']  = db_one('SELECT * FROM answers WHERE attempt_id = ? AND question_id = ?', [$attemptId, $q['id']]);
    }
    unset($q);
    return $questions;
}

function recent_results(int $studentId, int $limit = 5): array
{
    return db_all(
        "SELECT r.*, e.title AS exam_title, e.exam_type
           FROM results r JOIN exams e ON e.id = r.exam_id
          WHERE r.student_id = ?
          ORDER BY r.created_at DESC LIMIT " . max(1, min(50, $limit)),
        [$studentId]
    );
}

function upcoming_exams_for_student(int $studentId, int $limit = 5): array
{
    $rows = db_all(
        "SELECT e.* FROM exams e
          WHERE e.status = 'published' AND e.start_time IS NOT NULL AND e.start_time > NOW()
            AND (e.is_free = 1 OR e.course_id IS NULL OR e.course_id IN (SELECT course_id FROM enrollments WHERE student_id = ?))
          ORDER BY e.start_time ASC LIMIT " . max(1, min(20, $limit)),
        [$studentId]
    );
    return $rows;
}

/** Aggregate KPIs for the dashboard & analytics pages. */
function student_exam_stats(int $studentId): array
{
    $row = db_one(
        "SELECT COUNT(*) AS total_exams,
                ROUND(AVG(CASE WHEN total_marks > 0 THEN obtained_marks / total_marks * 100 END), 1) AS avg_percent,
                ROUND(MAX(CASE WHEN total_marks > 0 THEN obtained_marks / total_marks * 100 END), 1) AS best_percent
           FROM results WHERE student_id = ?",
        [$studentId]
    );
    $total = (int) ($row['total_exams'] ?? 0);
    $avg   = (float) ($row['avg_percent'] ?? 0);
    $best  = (float) ($row['best_percent'] ?? 0);

    // Improvement = average of the latest 3 results vs the 3 before that, in percentage points.
    $recentPct = db_all(
        "SELECT CASE WHEN total_marks > 0 THEN obtained_marks / total_marks * 100 ELSE 0 END AS pct
           FROM results WHERE student_id = ? ORDER BY created_at DESC LIMIT 6",
        [$studentId]
    );
    $vals = array_map(static fn ($r) => (float) $r['pct'], $recentPct);
    $improvement = 0.0;
    if (count($vals) >= 2) {
        $newHalf = array_slice($vals, 0, (int) ceil(count($vals) / 2));
        $oldHalf = array_slice($vals, (int) ceil(count($vals) / 2));
        if ($oldHalf) {
            $improvement = round(array_sum($newHalf) / count($newHalf) - array_sum($oldHalf) / count($oldHalf), 1);
        }
    }

    return ['total_exams' => $total, 'avg_percent' => $avg, 'best_percent' => $best, 'improvement' => $improvement];
}

/** Score trend data (oldest -> newest) for Chart.js. */
function score_trend_series(int $studentId, int $limit = 10): array
{
    $rows = db_all(
        "SELECT e.title, r.created_at,
                CASE WHEN r.total_marks > 0 THEN ROUND(r.obtained_marks / r.total_marks * 100, 1) ELSE 0 END AS pct
           FROM results r JOIN exams e ON e.id = r.exam_id
          WHERE r.student_id = ?
          ORDER BY r.created_at DESC LIMIT " . max(1, min(30, $limit)),
        [$studentId]
    );
    return array_reverse($rows);
}

/** Correct / wrong / skipped totals across all of the student's exams. */
function answer_split_totals(int $studentId): array
{
    $row = db_one(
        'SELECT COALESCE(SUM(correct_count),0) AS correct, COALESCE(SUM(wrong_count),0) AS wrong, COALESCE(SUM(skipped_count),0) AS skipped
           FROM results WHERE student_id = ?',
        [$studentId]
    );
    return ['correct' => (int) $row['correct'], 'wrong' => (int) $row['wrong'], 'skipped' => (int) $row['skipped']];
}

/** Average accuracy grouped by subject, for the "subject-wise performance" chart. */
function subject_performance(int $studentId): array
{
    return db_all(
        "SELECT sub.name AS subject, ROUND(AVG(CASE WHEN r.total_marks > 0 THEN r.obtained_marks / r.total_marks * 100 END), 1) AS pct
           FROM results r
           JOIN exams e ON e.id = r.exam_id
           LEFT JOIN subjects sub ON sub.id = e.subject_id
          WHERE r.student_id = ? AND sub.name IS NOT NULL
          GROUP BY sub.id, sub.name
          ORDER BY sub.name",
        [$studentId]
    );
}

/** Per-chapter accuracy (MCQ-only, derived from individual answers), for the "chapter-wise accuracy" chart. */
function chapter_performance(int $studentId, int $limit = 8): array
{
    return db_all(
        "SELECT ch.title AS chapter,
                ROUND(SUM(ans.is_correct = 1) / COUNT(*) * 100, 1) AS pct
           FROM answers ans
           JOIN attempts at ON at.id = ans.attempt_id
           JOIN questions q ON q.id = ans.question_id
           JOIN chapters ch ON ch.id = q.chapter_id
          WHERE at.student_id = ? AND ans.is_correct IS NOT NULL
          GROUP BY ch.id, ch.title
          ORDER BY ch.order_no, ch.id
          LIMIT " . max(1, min(20, $limit)),
        [$studentId]
    );
}

// ============================================================================
// Phase 6 — deeper analytics
// ============================================================================

/** Every result with the exam's class average and the student's percentile among that exam's participants. */
function exam_history_with_comparison(int $studentId): array
{
    $rows = db_all(
        "SELECT r.attempt_id, e.title, e.exam_type, r.created_at, r.obtained_marks, r.total_marks, r.accuracy_percent,
                CASE WHEN r.total_marks > 0 THEN ROUND(r.obtained_marks / r.total_marks * 100, 1) ELSE 0 END AS pct,
                (SELECT ROUND(AVG(CASE WHEN r2.total_marks > 0 THEN r2.obtained_marks / r2.total_marks * 100 END), 1)
                   FROM results r2 WHERE r2.exam_id = r.exam_id) AS class_avg,
                (SELECT COUNT(*) FROM results r2 WHERE r2.exam_id = r.exam_id) AS participants,
                (SELECT COUNT(*) FROM results r2 WHERE r2.exam_id = r.exam_id AND r2.obtained_marks < r.obtained_marks) AS beaten
           FROM results r JOIN exams e ON e.id = r.exam_id
          WHERE r.student_id = ?
          ORDER BY r.created_at DESC",
        [$studentId]
    );
    foreach ($rows as &$r) {
        $others = (int) $r['participants'] - 1;
        $r['percentile'] = $others > 0 ? (int) round(((int) $r['beaten'] / $others) * 100) : null;   // null = nobody to compare with
    }
    unset($r);
    return $rows;
}

/** Accuracy by question difficulty (MCQ answers only). */
function difficulty_performance(int $studentId): array
{
    return db_all(
        "SELECT q.difficulty, COUNT(*) AS answered, ROUND(SUM(ans.is_correct = 1) / COUNT(*) * 100, 1) AS pct
           FROM answers ans
           JOIN attempts at ON at.id = ans.attempt_id
           JOIN questions q ON q.id = ans.question_id
          WHERE at.student_id = ? AND ans.is_correct IS NOT NULL
          GROUP BY q.difficulty
          ORDER BY FIELD(q.difficulty, 'easy', 'medium', 'hard')",
        [$studentId]
    );
}

/** Average score grouped by exam type (topic/chapter/weekly/monthly/model/full_syllabus). */
function exam_type_performance(int $studentId): array
{
    return db_all(
        "SELECT e.exam_type, COUNT(*) AS exams,
                ROUND(AVG(CASE WHEN r.total_marks > 0 THEN r.obtained_marks / r.total_marks * 100 END), 1) AS pct
           FROM results r JOIN exams e ON e.id = r.exam_id
          WHERE r.student_id = ?
          GROUP BY e.exam_type
          ORDER BY pct DESC",
        [$studentId]
    );
}

/** Weakest topics (below $threshold % accuracy), worst first — the "what to revise" list. */
function weak_topics(int $studentId, float $threshold = 60.0, int $limit = 5): array
{
    return db_all(
        "SELECT t.title AS topic, ch.title AS chapter,
                COUNT(*) AS answered, ROUND(SUM(ans.is_correct = 1) / COUNT(*) * 100, 1) AS pct
           FROM answers ans
           JOIN attempts at ON at.id = ans.attempt_id
           JOIN questions q ON q.id = ans.question_id
           JOIN topics t ON t.id = q.topic_id
           JOIN chapters ch ON ch.id = t.chapter_id
          WHERE at.student_id = ? AND ans.is_correct IS NOT NULL
          GROUP BY t.id, t.title, ch.title
          HAVING pct < " . (float) $threshold . "
          ORDER BY pct ASC, answered DESC
          LIMIT " . max(1, min(20, $limit)),
        [$studentId]
    );
}

/** Average share of the allowed time the student actually used (e.g. 70 = finishes with 30% spare). */
function average_time_used_percent(int $studentId): ?float
{
    $v = db_val(
        "SELECT ROUND(AVG(a.time_taken_seconds / (e.duration_minutes * 60)) * 100, 0)
           FROM attempts a JOIN exams e ON e.id = a.exam_id
          WHERE a.student_id = ? AND a.time_taken_seconds IS NOT NULL AND e.duration_minutes > 0",
        [$studentId]
    );
    return $v === null ? null : (float) $v;
}


// ============================================================================
// Autosave while taking an exam
// ============================================================================

/**
 * Stores ONE in-progress answer (and its "marked for review" flag) without scoring it.
 * Refused after the deadline (+45 s grace), for another student's attempt, for a question
 * that is not in this exam, or for an option that does not belong to the question.
 * @return array{ok:bool, error?:string}
 */
function save_attempt_answer(array $attempt, array $exam, int $questionId, $optionRaw, $textRaw, bool $marked): array
{
    if ($attempt['status'] !== 'in_progress') {
        return ['ok' => false, 'error' => 'closed'];
    }
    $deadline = strtotime($attempt['started_at']) + ((int) $exam['duration_minutes'] * 60);
    if (time() > $deadline + 45) {
        return ['ok' => false, 'error' => 'time_up'];
    }
    $q = db_one(
        'SELECT q.id, q.question_type FROM exam_questions eq JOIN questions q ON q.id = eq.question_id WHERE eq.exam_id = ? AND q.id = ?',
        [$exam['id'], $questionId]
    );
    if ($q === null) {
        return ['ok' => false, 'error' => 'bad_question'];
    }
    $option = null;
    $text   = null;
    if ($q['question_type'] === 'mcq') {
        if (is_scalar($optionRaw) && $optionRaw !== '') {
            $found = db_val('SELECT id FROM question_options WHERE id = ? AND question_id = ?', [(int) $optionRaw, $questionId]);
            if ($found === null) {
                return ['ok' => false, 'error' => 'bad_option'];
            }
            $option = (int) $found;
        }
    } else {
        $t = is_scalar($textRaw) ? mb_substr(trim((string) $textRaw), 0, 5000) : '';
        $text = $t !== '' ? $t : null;
    }
    db_run(
        'INSERT INTO answers (attempt_id, question_id, selected_option_id, answer_text, is_marked_for_review)
         VALUES (?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE selected_option_id = VALUES(selected_option_id), answer_text = VALUES(answer_text),
                                 is_marked_for_review = VALUES(is_marked_for_review)',
        [$attempt['id'], $questionId, $option, $text, (int) $marked]
    );
    return ['ok' => true];
}

/** Rebuilds the "posted answers" array from what was autosaved (used on timeout and for late submissions). */
function saved_answers_as_posted(array $questions, int $attemptId): array
{
    $saved = [];
    foreach (db_all('SELECT question_id, selected_option_id, answer_text FROM answers WHERE attempt_id = ?', [$attemptId]) as $r) {
        $saved[(int) $r['question_id']] = $r;
    }
    $posted = [];
    foreach ($questions as $q) {
        $r = $saved[(int) $q['id']] ?? null;
        $posted[$q['id']] = $q['question_type'] === 'mcq'
            ? ['option_id' => $r && $r['selected_option_id'] !== null ? (int) $r['selected_option_id'] : null]
            : ['text' => (string) ($r['answer_text'] ?? '')];
    }
    return $posted;
}
