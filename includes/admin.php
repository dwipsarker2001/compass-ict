<?php
/**
 * Admin management logic. Every save_* function validates its input and returns
 * an error string (or null on success), so pages stay thin. Pages must call
 * require_role('admin') before using any of this.
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/engagement.php';
require_once __DIR__ . '/payments.php';   // effective_price(), setting()

/** True only for a POST with a valid CSRF token (flashes an error for a bad token). */
function admin_post(): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    if (!csrf_verify()) {
        flash('error', 'Session expired — please try again.');
        return false;
    }
    return true;
}

function ids_in(string $table, int $id, string $where = ''): bool
{
    // $table is always a literal from this file, never user input
    return db_val("SELECT 1 FROM $table WHERE id = ? $where", [$id]) !== null;
}

/** ASCII slug from a title; Bangla-only titles fall back to $fallback. Unique within $table. */
function unique_slug(string $table, string $wanted, string $title, string $fallback, ?int $ignoreId): string
{
    $s = strtolower(trim($wanted !== '' ? $wanted : $title));
    $s = trim((string) preg_replace('/[^a-z0-9]+/', '-', $s), '-');
    if ($s === '') {
        $s = $fallback . '-' . date('ymd');
    }
    $s = substr($s, 0, 100);
    $slug = $s;
    for ($i = 2; db_val("SELECT 1 FROM $table WHERE slug = ? AND id != ?", [$slug, (int) $ignoreId]) !== null; $i++) {
        $slug = $s . '-' . $i;
    }
    return $slug;
}

function money($v): ?float
{
    if ($v === null || $v === '') {
        return null;
    }
    return is_numeric($v) && (float) $v >= 0 && (float) $v <= 1000000 ? round((float) $v, 2) : null;
}

// ============================================================================
// Courses, chapters, topics, lessons
// ============================================================================

/** Keeps the denormalised counters on `courses` in step with real lessons/exams. */
function refresh_course_counts(int $courseId): void
{
    db_run(
        "UPDATE courses SET
            total_classes    = (SELECT COUNT(*) FROM lessons WHERE course_id = ?),
            live_classes     = (SELECT COUNT(*) FROM lessons WHERE course_id = ? AND type = 'live'),
            recorded_classes = (SELECT COUNT(*) FROM lessons WHERE course_id = ? AND type = 'recorded'),
            total_exams      = (SELECT COUNT(*) FROM exams WHERE course_id = ? AND status = 'published')
          WHERE id = ?",
        [$courseId, $courseId, $courseId, $courseId, $courseId]
    );
}

function save_course(?int $id, array $in, ?int $adminId): ?string
{
    $title = trim((string) ($in['title'] ?? ''));
    $cat   = (int) ($in['category_id'] ?? 0);
    $sub   = (int) ($in['subject_id'] ?? 0);
    $price = money($in['price'] ?? '');
    $disc  = money($in['discount_price'] ?? '');
    $status = (string) ($in['status'] ?? 'draft');
    if ($title === '' || mb_strlen($title) > 200) {
        return 'Title is required (max 200 characters).';
    }
    if (!ids_in('categories', $cat) || !ids_in('subjects', $sub)) {
        return 'Choose a valid level and subject.';
    }
    if ($price === null) {
        return 'Enter a valid price (0 for a free course).';
    }
    if ($disc !== null && $disc >= $price) {
        $disc = null;   // a "discount" that is not lower than the price is ignored
    }
    if (!in_array($status, ['draft', 'published', 'unpublished'], true)) {
        return 'Invalid status.';
    }
    $short = mb_substr(trim((string) ($in['short_description'] ?? '')), 0, 255);
    $desc  = trim((string) ($in['description'] ?? ''));
    $dur   = mb_substr(trim((string) ($in['duration_text'] ?? '')), 0, 50);
    $live  = isset($in['has_live']) ? 1 : 0;
    $rec   = isset($in['has_recorded']) ? 1 : 0;
    $slug  = unique_slug('courses', (string) ($in['slug'] ?? ''), $title, 'course', $id);

    if ($id === null) {
        db_run(
            'INSERT INTO courses (title, slug, category_id, subject_id, instructor_id, short_description, description, duration_text, price, discount_price, has_live, has_recorded, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$title, $slug, $cat, $sub, $adminId, $short ?: null, $desc ?: null, $dur ?: null, $price, $disc, $live, $rec, $status]
        );
    } else {
        db_run(
            'UPDATE courses SET title = ?, slug = ?, category_id = ?, subject_id = ?, short_description = ?, description = ?, duration_text = ?,
                    price = ?, discount_price = ?, has_live = ?, has_recorded = ?, status = ? WHERE id = ?',
            [$title, $slug, $cat, $sub, $short ?: null, $desc ?: null, $dur ?: null, $price, $disc, $live, $rec, $status, $id]
        );
    }
    return null;
}

function save_chapter(int $courseId, ?int $id, array $in): ?string
{
    $title = trim((string) ($in['title'] ?? ''));
    $order = max(0, (int) ($in['order_no'] ?? 0));
    if ($title === '' || mb_strlen($title) > 200) {
        return 'Chapter title is required (max 200 characters).';
    }
    $subjectId = db_val('SELECT subject_id FROM courses WHERE id = ?', [$courseId]);
    if ($subjectId === null) {
        return 'Course not found.';
    }
    if ($id === null) {
        db_run('INSERT INTO chapters (course_id, subject_id, title, order_no) VALUES (?, ?, ?, ?)', [$courseId, $subjectId, $title, $order]);
    } else {
        db_run('UPDATE chapters SET title = ?, order_no = ? WHERE id = ? AND course_id = ?', [$title, $order, $id, $courseId]);
    }
    return null;
}

function save_topic(int $courseId, array $in): ?string
{
    $chapterId = (int) ($in['chapter_id'] ?? 0);
    $title = trim((string) ($in['title'] ?? ''));
    if ($title === '' || mb_strlen($title) > 200) {
        return 'Topic title is required (max 200 characters).';
    }
    if (db_val('SELECT 1 FROM chapters WHERE id = ? AND course_id = ?', [$chapterId, $courseId]) === null) {
        return 'Choose a chapter of this course.';
    }
    db_run('INSERT INTO topics (chapter_id, title, order_no) VALUES (?, ?, ?)', [$chapterId, $title, max(0, (int) ($in['order_no'] ?? 0))]);
    return null;
}

function save_lesson(int $courseId, ?int $id, array $in): ?string
{
    $title = trim((string) ($in['title'] ?? ''));
    $type  = ($in['type'] ?? '') === 'live' ? 'live' : 'recorded';
    $url   = trim((string) ($in['video_url'] ?? ''));
    $chap  = (int) ($in['chapter_id'] ?? 0) ?: null;
    $topic = (int) ($in['topic_id'] ?? 0) ?: null;
    if ($title === '' || mb_strlen($title) > 200) {
        return 'Lesson title is required (max 200 characters).';
    }
    if ($url !== '' && safe_embed_url($url) === null) {
        return 'Video URL must be a YouTube embed (https://www.youtube.com/embed/ID) or Vimeo player (https://player.vimeo.com/video/ID) link.';
    }
    if ($chap !== null && db_val('SELECT 1 FROM chapters WHERE id = ? AND course_id = ?', [$chap, $courseId]) === null) {
        return 'Chapter does not belong to this course.';
    }
    if ($topic !== null && ($chap === null || db_val('SELECT 1 FROM topics WHERE id = ? AND chapter_id = ?', [$topic, $chap]) === null)) {
        return 'Topic does not belong to the chosen chapter.';
    }
    $dur   = max(0, min(1000, (int) ($in['duration_minutes'] ?? 0)));
    $free  = isset($in['is_free_preview']) ? 1 : 0;
    $order = max(0, (int) ($in['order_no'] ?? 0));
    if ($id === null) {
        db_run('INSERT INTO lessons (course_id, chapter_id, topic_id, title, type, video_url, duration_minutes, is_free_preview, order_no) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$courseId, $chap, $topic, $title, $type, $url ?: null, $dur, $free, $order]);
    } else {
        db_run('UPDATE lessons SET chapter_id = ?, topic_id = ?, title = ?, type = ?, video_url = ?, duration_minutes = ?, is_free_preview = ?, order_no = ? WHERE id = ? AND course_id = ?',
            [$chap, $topic, $title, $type, $url ?: null, $dur, $free, $order, $id, $courseId]);
    }
    refresh_course_counts($courseId);
    return null;
}

// ============================================================================
// Material uploads (stored outside public reach; served by student/material.php)
// ============================================================================
const MATERIAL_EXT = ['pdf' => ['application/pdf'], 'doc' => ['application/msword', 'application/octet-stream'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
    'ppt' => ['application/vnd.ms-powerpoint', 'application/octet-stream'],
    'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'],
    'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png']];

function material_dir(): string
{
    return dirname(__DIR__) . '/uploads/materials';
}

function store_material(int $courseId, ?int $lessonId, string $title, array $file): ?string
{
    $title = trim($title);
    if ($title === '' || mb_strlen($title) > 200) {
        return 'Material title is required (max 200 characters).';
    }
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
        return 'Choose a file to upload (upload failed or no file selected).';
    }
    if ($file['size'] > 10 * 1024 * 1024) {
        return 'File is too large (max 10 MB).';
    }
    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if (!isset(MATERIAL_EXT[$ext])) {
        return 'Allowed file types: ' . implode(', ', array_keys(MATERIAL_EXT)) . '.';
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);   // sniff content, never trust the browser's type
    if (!in_array($mime, MATERIAL_EXT[$ext], true)) {
        return 'File content does not match its extension.';
    }
    if ($lessonId !== null && db_val('SELECT 1 FROM lessons WHERE id = ? AND course_id = ?', [$lessonId, $courseId]) === null) {
        return 'Lesson does not belong to this course.';
    }
    $dir = material_dir();
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return 'Upload folder is not writable.';
    }
    $name = bin2hex(random_bytes(16)) . '.' . $ext;     // random name: the original filename is never used on disk
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return 'Could not save the file.';
    }
    db_run('INSERT INTO materials (course_id, lesson_id, title, file_path, file_type, file_size_kb) VALUES (?, ?, ?, ?, ?, ?)',
        [$courseId, $lessonId, $title, 'uploads/materials/' . $name, $ext, (int) ceil($file['size'] / 1024)]);
    return null;
}

function delete_material(int $id, int $courseId): void
{
    $m = db_one('SELECT file_path FROM materials WHERE id = ? AND course_id = ?', [$id, $courseId]);
    if ($m === null) {
        return;
    }
    db_run('DELETE FROM materials WHERE id = ?', [$id]);
    $file = material_dir() . '/' . basename((string) $m['file_path']);   // basename: no path traversal
    if (is_file($file)) {
        @unlink($file);
    }
}

// ============================================================================
// Questions
// ============================================================================

/** Validated question data from a form row or CSV row. Returns [error|null, clean]. */
function clean_question(array $in): array
{
    $type = ($in['question_type'] ?? '') === 'cq' ? 'cq' : 'mcq';
    $text = trim((string) ($in['question_text'] ?? ''));
    $sub  = (int) ($in['subject_id'] ?? 0);
    $chap = (int) ($in['chapter_id'] ?? 0) ?: null;
    $topic = (int) ($in['topic_id'] ?? 0) ?: null;
    $diff = in_array(($in['difficulty'] ?? ''), ['easy', 'medium', 'hard'], true) ? $in['difficulty'] : 'medium';
    $marks = is_numeric($in['marks'] ?? null) ? round((float) $in['marks'], 2) : 1.0;
    $status = ($in['status'] ?? '') === 'inactive' ? 'inactive' : 'active';
    $err = null;
    if ($text === '') {
        $err = 'Question text is required.';
    } elseif (!ids_in('subjects', $sub)) {
        $err = 'Choose a valid subject.';
    } elseif ($marks <= 0 || $marks > 50) {
        $err = 'Marks must be between 0.01 and 50.';
    } elseif ($chap !== null && !ids_in('chapters', $chap)) {
        $err = 'Chapter not found.';
    } elseif ($topic !== null && ($chap === null || db_val('SELECT 1 FROM topics WHERE id = ? AND chapter_id = ?', [$topic, $chap]) === null)) {
        $err = 'Topic does not belong to the chosen chapter.';
    }
    $opts = [];
    $correct = strtoupper(trim((string) ($in['correct'] ?? '')));
    if ($err === null && $type === 'mcq') {
        foreach (['A', 'B', 'C', 'D'] as $L) {
            $o = trim((string) ($in['option_' . strtolower($L)] ?? ''));
            if ($o === '' || mb_strlen($o) > 500) {
                $err = "Option $L is required (max 500 characters).";
                break;
            }
            $opts[$L] = $o;
        }
        if ($err === null && !isset($opts[$correct])) {
            $err = 'Choose the correct option (A–D).';
        }
    }
    return [$err, ['type' => $type, 'text' => $text, 'subject' => $sub, 'chapter' => $chap, 'topic' => $topic,
        'difficulty' => $diff, 'marks' => $marks, 'status' => $status, 'explanation' => trim((string) ($in['explanation'] ?? '')),
        'options' => $opts, 'correct' => $correct]];
}

/** Inserts or updates one question + options. Options are updated IN PLACE so students' past answers stay linked. */
function write_question(?int $id, array $q, ?int $adminId): int
{
    $pdo = db();
    $own = !$pdo->inTransaction();
    if ($own) {
        $pdo->beginTransaction();
    }
    try {
        if ($id === null) {
            db_run('INSERT INTO questions (subject_id, chapter_id, topic_id, question_type, question_text, explanation, difficulty, marks, created_by, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$q['subject'], $q['chapter'], $q['topic'], $q['type'], $q['text'], $q['explanation'] ?: null, $q['difficulty'], $q['marks'], $adminId, $q['status']]);
            $id = (int) $pdo->lastInsertId();
        } else {
            db_run('UPDATE questions SET subject_id = ?, chapter_id = ?, topic_id = ?, question_type = ?, question_text = ?, explanation = ?, difficulty = ?, marks = ?, status = ? WHERE id = ?',
                [$q['subject'], $q['chapter'], $q['topic'], $q['type'], $q['text'], $q['explanation'] ?: null, $q['difficulty'], $q['marks'], $q['status'], $id]);
        }
        if ($q['type'] === 'mcq') {
            $n = 1;
            foreach ($q['options'] as $L => $text) {
                $isCorrect = (int) ($L === $q['correct']);
                $has = db_val('SELECT id FROM question_options WHERE question_id = ? AND option_label = ?', [$id, $L]);
                if ($has !== null) {
                    db_run('UPDATE question_options SET option_text = ?, is_correct = ?, order_no = ? WHERE id = ?', [$text, $isCorrect, $n, $has]);
                } else {
                    db_run('INSERT INTO question_options (question_id, option_label, option_text, is_correct, order_no) VALUES (?, ?, ?, ?, ?)', [$id, $L, $text, $isCorrect, $n]);
                }
                $n++;
            }
        }
        if ($own) {
            $pdo->commit();
        }
        return $id;
    } catch (Throwable $e) {
        if ($own && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function save_question(?int $id, array $in, ?int $adminId): ?string
{
    [$err, $q] = clean_question($in);
    if ($err !== null) {
        return $err;
    }
    if ($id !== null) {
        $old = db_val('SELECT question_type FROM questions WHERE id = ?', [$id]);
        if ($old === null) {
            return 'Question not found.';
        }
        if ($old !== $q['type'] && db_val('SELECT 1 FROM answers WHERE question_id = ? LIMIT 1', [$id]) !== null) {
            return 'This question already has student answers — its type (MCQ/CQ) can no longer be changed.';
        }
    }
    write_question($id, $q, $adminId);
    return null;
}

/** Deleting a question would cascade-delete students' answers, so used questions are only deactivated. */
function delete_or_deactivate_question(int $id): string
{
    $used = db_val('SELECT 1 FROM exam_questions WHERE question_id = ? LIMIT 1', [$id]) !== null
         || db_val('SELECT 1 FROM answers WHERE question_id = ? LIMIT 1', [$id]) !== null;
    if ($used) {
        db_run("UPDATE questions SET status = 'inactive' WHERE id = ?", [$id]);
        return 'Question is used in exams/answers, so it was deactivated instead of deleted.';
    }
    db_run('DELETE FROM question_options WHERE question_id = ?', [$id]);
    db_run('DELETE FROM questions WHERE id = ?', [$id]);
    return 'Question deleted.';
}

/** Spreadsheet-formula protection for exported cells: a leading = + - @ would run as a formula in Excel, so it gets a leading apostrophe. */
function csv_safe(?string $v): string
{
    $v = (string) $v;
    return $v !== '' && strpbrk($v[0], "=+-@\t\r") !== false ? "'" . $v : $v;
}

/** Reverses csv_safe() on import so an exported file can be re-imported unchanged. */
function csv_unsafe(?string $v): string
{
    $v = (string) $v;
    return strlen($v) > 1 && $v[0] === "'" && strpbrk($v[1], "=+-@\t\r") !== false ? substr($v, 1) : $v;
}

/**
 * Imports questions from an uploaded CSV. Header columns:
 * question_type,subject,question,option_a,option_b,option_c,option_d,correct,explanation,difficulty,marks,chapter_id,topic_id
 * (subject = ict | english | bangla). Valid rows are imported; invalid rows are reported with their line number.
 * @return array{imported:int, errors:string[]}
 */
function import_questions_csv(array $file, ?int $adminId): array
{
    $res = ['imported' => 0, 'errors' => []];
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
        $res['errors'][] = 'Choose a CSV file.';
        return $res;
    }
    if ($file['size'] > 1024 * 1024) {
        $res['errors'][] = 'CSV is too large (max 1 MB).';
        return $res;
    }
    $h = fopen($file['tmp_name'], 'r');
    $bom = fread($h, 3);
    if ($bom !== "\xEF\xBB\xBF") {
        rewind($h);   // not a UTF-8 BOM, so keep the first bytes
    }
    $header = fgetcsv($h);
    if (!$header) {
        $res['errors'][] = 'Empty CSV.';
        return $res;
    }
    $header = array_map(static fn ($c) => strtolower(trim((string) $c)), $header);
    foreach (['question_type', 'subject', 'question'] as $need) {
        if (!in_array($need, $header, true)) {
            $res['errors'][] = "Missing required column: $need";
            return $res;
        }
    }
    $subjects = array_column(db_all('SELECT id, slug FROM subjects'), 'id', 'slug');
    $line = 1;
    $pdo = db();
    $pdo->beginTransaction();
    try {
        while (($row = fgetcsv($h)) !== false && $line < 2001) {   // hard cap: 2000 rows per import
            $line++;
            if (count(array_filter($row, static fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }
            $r = array_map('csv_unsafe', array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), '')));
            $in = [
                'question_type' => strtolower(trim($r['question_type'])), 'subject_id' => $subjects[strtolower(trim($r['subject']))] ?? 0,
                'question_text' => $r['question'], 'option_a' => $r['option_a'] ?? '', 'option_b' => $r['option_b'] ?? '',
                'option_c' => $r['option_c'] ?? '', 'option_d' => $r['option_d'] ?? '', 'correct' => $r['correct'] ?? '',
                'explanation' => $r['explanation'] ?? '', 'difficulty' => strtolower(trim($r['difficulty'] ?? 'medium')),
                'marks' => ($r['marks'] ?? '') !== '' ? $r['marks'] : 1, 'chapter_id' => $r['chapter_id'] ?? 0, 'topic_id' => $r['topic_id'] ?? 0,
            ];
            [$err, $q] = clean_question($in);
            if ($err !== null) {
                $res['errors'][] = "Line $line: $err";
                continue;
            }
            write_question(null, $q, $adminId);
            $res['imported']++;
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('import_questions_csv failed: ' . $e->getMessage());
        return ['imported' => 0, 'errors' => ['Import failed and was rolled back (database error).']];
    } finally {
        fclose($h);
    }
    return $res;
}

// ============================================================================
// Exams
// ============================================================================
function parse_dt(string $v): ?string
{
    $v = trim($v);
    if ($v === '') {
        return null;
    }
    $d = DateTime::createFromFormat('Y-m-d\TH:i', $v);
    return $d ? $d->format('Y-m-d H:i:s') : null;
}

function exam_attempt_count(int $examId): int
{
    return (int) db_val('SELECT COUNT(*) FROM attempts WHERE exam_id = ?', [$examId]);
}

function save_exam(?int $id, array $in, ?int $adminId): ?string
{
    $title  = trim((string) ($in['title'] ?? ''));
    $type   = (string) ($in['exam_type'] ?? '');
    $course = (int) ($in['course_id'] ?? 0) ?: null;
    $sub    = (int) ($in['subject_id'] ?? 0) ?: null;
    $dur    = (int) ($in['duration_minutes'] ?? 0);
    $pass   = is_numeric($in['pass_marks'] ?? null) ? round((float) $in['pass_marks'], 2) : 0.0;
    $start  = parse_dt((string) ($in['start_time'] ?? ''));
    $end    = parse_dt((string) ($in['end_time'] ?? ''));
    $status = (string) ($in['status'] ?? 'draft');
    if ($title === '' || mb_strlen($title) > 200) {
        return 'Title is required (max 200 characters).';
    }
    if (!in_array($type, ['topic', 'chapter', 'weekly', 'monthly', 'model', 'full_syllabus'], true)) {
        return 'Choose an exam type.';
    }
    if (($course !== null && !ids_in('courses', $course)) || ($sub !== null && !ids_in('subjects', $sub))) {
        return 'Course or subject not found.';
    }
    if ($dur < 1 || $dur > 600) {
        return 'Duration must be 1–600 minutes.';
    }
    if ($pass < 0) {
        return 'Pass marks cannot be negative.';
    }
    if (!empty($in['start_time']) && $start === null || !empty($in['end_time']) && $end === null) {
        return 'Invalid start/end time.';
    }
    if ($start !== null && $end !== null && $end <= $start) {
        return 'End time must be after the start time.';
    }
    if (!in_array($status, ['draft', 'published', 'unpublished'], true)) {
        return 'Invalid status.';
    }
    $total = $id !== null ? (float) db_val('SELECT COALESCE(SUM(marks),0) FROM exam_questions WHERE exam_id = ?', [$id]) : 0.0;
    if ($total > 0 && $pass > $total) {
        return "Pass marks cannot exceed the exam's total marks ($total).";
    }
    if ($status === 'published' && $total <= 0) {
        return 'Add questions to the exam before publishing it.';
    }
    $rq = isset($in['randomize_questions']) ? 1 : 0;
    $ro = isset($in['randomize_options']) ? 1 : 0;
    $free = isset($in['is_free']) ? 1 : 0;
    if ($id === null) {
        db_run('INSERT INTO exams (title, course_id, subject_id, exam_type, pass_marks, duration_minutes, randomize_questions, randomize_options, start_time, end_time, is_free, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$title, $course, $sub, $type, $pass, $dur, $rq, $ro, $start, $end, $free, $status, $adminId]);
        $id = (int) db()->lastInsertId();
    } else {
        db_run('UPDATE exams SET title = ?, course_id = ?, subject_id = ?, exam_type = ?, pass_marks = ?, duration_minutes = ?, randomize_questions = ?, randomize_options = ?, start_time = ?, end_time = ?, is_free = ?, status = ? WHERE id = ?',
            [$title, $course, $sub, $type, $pass, $dur, $rq, $ro, $start, $end, $free, $status, $id]);
    }
    if ($course !== null) {
        refresh_course_counts($course);
    }
    return null;
}

/** Replaces an exam's question set. Refused once students have attempted it (it would change past results). */
function set_exam_questions(int $examId, array $picked): ?string
{
    if (exam_attempt_count($examId) > 0) {
        return 'Students have already attempted this exam, so its questions can no longer be changed. Duplicate the exam instead.';
    }
    $rows = [];
    foreach ($picked as $qid => $marks) {
        $qid = (int) $qid;
        $m = is_numeric($marks) ? round((float) $marks, 2) : 0.0;
        if ($qid > 0 && $m > 0 && $m <= 50 && db_val("SELECT 1 FROM questions WHERE id = ? AND status = 'active'", [$qid]) !== null) {
            $rows[$qid] = $m;
        }
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        db_run('DELETE FROM exam_questions WHERE exam_id = ?', [$examId]);
        $n = 1;
        foreach ($rows as $qid => $m) {
            db_run('INSERT INTO exam_questions (exam_id, question_id, marks, order_no) VALUES (?, ?, ?, ?)', [$examId, $qid, $m, $n++]);
        }
        $total = array_sum($rows);
        db_run('UPDATE exams SET total_marks = ?, pass_marks = LEAST(pass_marks, ?) WHERE id = ?', [$total, $total, $examId]);
        if ($total <= 0) {
            db_run("UPDATE exams SET status = 'draft' WHERE id = ? AND status = 'published'", [$examId]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('set_exam_questions failed: ' . $e->getMessage());
        return 'Could not save the question set.';
    }
    $courseId = db_val('SELECT course_id FROM exams WHERE id = ?', [$examId]);
    if ($courseId !== null) {
        refresh_course_counts((int) $courseId);
    }
    return null;
}

// ============================================================================
// CQ grading
// ============================================================================

/** Answers waiting for a teacher's marks (written answers not graded yet). */
function pending_cq_answers(?int $examId = null): array
{
    $sql = "SELECT ans.id, ans.answer_text, ans.attempt_id, q.question_text, q.explanation, eq.marks AS max_marks,
                   e.id AS exam_id, e.title AS exam_title, u.full_name
              FROM answers ans
              JOIN questions q ON q.id = ans.question_id AND q.question_type = 'cq'
              JOIN attempts at ON at.id = ans.attempt_id
              JOIN exams e ON e.id = at.exam_id
              JOIN exam_questions eq ON eq.exam_id = e.id AND eq.question_id = q.id
              JOIN students s ON s.id = at.student_id
              JOIN users u ON u.id = s.user_id
             WHERE ans.is_correct IS NULL AND ans.answer_text IS NOT NULL AND ans.answer_text != ''
               AND at.status IN ('submitted', 'auto_submitted')";
    $p = [];
    if ($examId !== null) {
        $sql .= ' AND e.id = ?';
        $p[] = $examId;
    }
    return db_all($sql . ' ORDER BY ans.id ASC LIMIT 100', $p);
}

/** Gives marks to one written answer and recomputes that attempt's result and the exam's ranks. */
function grade_cq_answer(int $answerId, float $marks): ?string
{
    $a = db_one(
        "SELECT ans.id, ans.attempt_id, at.exam_id, at.student_id, eq.marks AS max_marks
           FROM answers ans
           JOIN questions q ON q.id = ans.question_id AND q.question_type = 'cq'
           JOIN attempts at ON at.id = ans.attempt_id
           JOIN exam_questions eq ON eq.exam_id = at.exam_id AND eq.question_id = q.id
          WHERE ans.id = ?",
        [$answerId]
    );
    if ($a === null) {
        return 'Answer not found.';
    }
    if ($marks < 0 || $marks > (float) $a['max_marks']) {
        return 'Marks must be between 0 and ' . (float) $a['max_marks'] . '.';
    }
    $pdo = db();
    $pdo->beginTransaction();
    try {
        db_run('UPDATE answers SET marks_obtained = ?, is_correct = ? WHERE id = ?', [$marks, (int) ($marks > 0), $answerId]);
        $obtained = (float) db_val('SELECT COALESCE(SUM(marks_obtained),0) FROM answers WHERE attempt_id = ?', [$a['attempt_id']]);
        $pass = (float) db_val('SELECT pass_marks FROM exams WHERE id = ?', [$a['exam_id']]);
        db_run('UPDATE results SET obtained_marks = ?, pass_status = ? WHERE attempt_id = ?', [$obtained, $obtained >= $pass ? 'pass' : 'fail', $a['attempt_id']]);
        foreach (db_all('SELECT id, obtained_marks FROM results WHERE exam_id = ?', [$a['exam_id']]) as $r) {   // ranks depend on everyone's marks
            $rank = 1 + (int) db_val('SELECT COUNT(*) FROM results WHERE exam_id = ? AND obtained_marks > ?', [$a['exam_id'], $r['obtained_marks']]);
            db_run('UPDATE results SET rank_position = ? WHERE id = ?', [$rank, $r['id']]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('grade_cq_answer failed: ' . $e->getMessage());
        return 'Could not save the marks.';
    }
    notify_student((int) $a['student_id'], 'আপনার লিখিত উত্তর মূল্যায়ন হয়েছে', null, 'student/result-detail.php?attempt=' . (int) $a['attempt_id']);
    return null;
}

// ============================================================================
// Packages, subjects, settings
// ============================================================================
function save_package(?int $id, array $in): ?string
{
    $name  = trim((string) ($in['name'] ?? ''));
    $type  = (string) ($in['type'] ?? '');
    $price = money($in['price'] ?? '');
    $disc  = money($in['discount_price'] ?? '');
    $status = ($in['status'] ?? '') === 'inactive' ? 'inactive' : 'active';
    if ($name === '' || mb_strlen($name) > 150) {
        return 'Name is required (max 150 characters).';
    }
    if (!in_array($type, ['subject_package', 'academic_package', 'monthly_subscription'], true)) {
        return 'Choose a package type.';
    }
    if ($price === null || $price <= 0) {
        return 'Enter a valid price greater than 0.';
    }
    if ($disc !== null && $disc >= $price) {
        $disc = null;
    }
    $courseIds = array_values(array_unique(array_filter(array_map('intval', (array) ($in['course_ids'] ?? [])))));
    if ($type !== 'monthly_subscription' && !$courseIds) {
        return 'Select at least one course for this package.';
    }
    $desc = mb_substr(trim((string) ($in['description'] ?? '')), 0, 255);
    $dur  = mb_substr(trim((string) ($in['duration_text'] ?? '')), 0, 50);
    $pop  = isset($in['is_popular']) ? 1 : 0;
    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($id === null) {
            db_run('INSERT INTO packages (name, type, description, price, discount_price, duration_text, is_popular, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$name, $type, $desc ?: null, $price, $disc, $dur ?: null, $pop, $status]);
            $id = (int) $pdo->lastInsertId();
        } else {
            db_run('UPDATE packages SET name = ?, type = ?, description = ?, price = ?, discount_price = ?, duration_text = ?, is_popular = ?, status = ? WHERE id = ?',
                [$name, $type, $desc ?: null, $price, $disc, $dur ?: null, $pop, $status, $id]);
        }
        db_run('DELETE FROM package_courses WHERE package_id = ?', [$id]);
        if ($type !== 'monthly_subscription') {
            foreach ($courseIds as $cid) {
                if (ids_in('courses', $cid)) {
                    db_run('INSERT INTO package_courses (package_id, course_id) VALUES (?, ?)', [$id, $cid]);
                }
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('save_package failed: ' . $e->getMessage());
        return 'Could not save the package.';
    }
    return null;
}

function save_subject(?int $id, array $in): ?string
{
    $name = trim((string) ($in['name'] ?? ''));
    if ($name === '' || mb_strlen($name) > 100) {
        return 'Subject name is required (max 100 characters).';
    }
    $slug = unique_slug('subjects', (string) ($in['slug'] ?? ''), $name, 'subject', $id);
    if ($id === null) {
        db_run('INSERT INTO subjects (name, slug) VALUES (?, ?)', [$name, $slug]);
    } else {
        db_run('UPDATE subjects SET name = ?, slug = ? WHERE id = ?', [$name, $slug, $id]);
    }
    return null;
}

const SETTING_KEYS = [
    'site_name' => 'Site name', 'site_tagline' => 'Tagline', 'contact_email' => 'Contact email', 'contact_phone' => 'Contact phone',
    'bkash_number' => 'bKash number (shown at checkout)', 'nagad_number' => 'Nagad number (shown at checkout)',
    'payment_note' => 'Checkout note', 'instructor_bio' => 'Instructor bio (homepage/About)', 'instructor_experience_years' => 'Instructor years of experience (number; empty = hidden)', 'facebook_url' => 'Facebook URL (https://…)', 'youtube_url' => 'YouTube URL (https://…)', 'telegram_url' => 'Telegram URL (https://…)',
];

function save_settings(array $in): ?string
{
    $clean = [];
    foreach (SETTING_KEYS as $k => $label) {
        $v = trim((string) ($in[$k] ?? ''));
        if (mb_strlen($v) > 500) {
            return "$label is too long.";
        }
        if (str_ends_with($k, '_url') && $v !== '' && !preg_match('#^https://#i', $v)) {
            return "$label must start with https://";
        }
        if ($k === 'instructor_experience_years' && $v !== '' && !ctype_digit($v)) {
            return 'Years of experience must be a whole number.';
        }
        if ($k === 'contact_email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
            return 'Contact email is not valid.';
        }
        $clean[$k] = $v;
    }
    foreach ($clean as $k => $v) {
        db_run('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$k, $v]);
    }
    return null;
}


// ============================================================================
// Course thumbnail (stored in uploads/courses, served by pages/thumb.php)
// ============================================================================
const THUMB_MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

function store_course_thumbnail(int $courseId, array $file): ?string
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;   // no new image chosen — keep the current one
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
        return 'Thumbnail upload failed.';
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return 'Thumbnail is too large (max 2 MB).';
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $info = @getimagesize($file['tmp_name']);          // must be a real, decodable image
    if (!isset(THUMB_MIME[$mime]) || $info === false || $info[0] > 4000 || $info[1] > 4000) {
        return 'Thumbnail must be a JPG, PNG or WebP image (max 4000×4000).';
    }
    $dir = dirname(__DIR__) . '/uploads/courses';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
        return 'Upload folder is not writable.';
    }
    $name = bin2hex(random_bytes(16)) . '.' . THUMB_MIME[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return 'Could not save the thumbnail.';
    }
    $old = db_val('SELECT thumbnail FROM courses WHERE id = ?', [$courseId]);
    db_run('UPDATE courses SET thumbnail = ? WHERE id = ?', ['uploads/courses/' . $name, $courseId]);
    if ($old && is_file($dir . '/' . basename((string) $old))) {
        @unlink($dir . '/' . basename((string) $old));
    }
    return null;
}
