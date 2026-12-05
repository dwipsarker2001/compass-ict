<?php
/**
 * Course / curriculum / enrollment / progress helpers (Phase 4).
 * Requires database.php + functions.php to already be loaded.
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

require_once __DIR__ . '/engagement.php';

/** Published course by slug, with level/subject names and instructor joined in. Null if not found/published. */
function get_course_by_slug(string $slug): ?array
{
    return db_one(
        "SELECT c.*, cat.name AS level_name, cat.slug AS level_slug,
                sub.name AS subject_name, sub.slug AS subject_slug,
                a.bio AS instructor_bio, u.full_name AS instructor_name
           FROM courses c
           JOIN categories cat ON cat.id = c.category_id
           JOIN subjects sub   ON sub.id = c.subject_id
           LEFT JOIN admins a  ON a.id = c.instructor_id
           LEFT JOIN users u   ON u.id = a.user_id
          WHERE c.slug = ? AND c.status = 'published'
          LIMIT 1",
        [$slug]
    );
}

/** Published courses, optionally filtered by level slug / subject slug / free-text search. */
function list_courses(?string $levelSlug = null, ?string $subjectSlug = null, ?string $q = null, int $limit = 100): array
{
    $sql    = "SELECT c.*, cat.name AS level_name, cat.slug AS level_slug, sub.name AS subject_name, sub.slug AS subject_slug
                 FROM courses c
                 JOIN categories cat ON cat.id = c.category_id
                 JOIN subjects sub   ON sub.id = c.subject_id
                WHERE c.status = 'published'";
    $params = [];
    if ($levelSlug) {
        $sql .= ' AND cat.slug = ?';
        $params[] = $levelSlug;
    }
    if ($subjectSlug) {
        $sql .= ' AND sub.slug = ?';
        $params[] = $subjectSlug;
    }
    if ($q !== null && $q !== '') {
        $sql .= ' AND c.title LIKE ?';
        $params[] = '%' . $q . '%';
    }
    $sql .= ' ORDER BY c.id DESC LIMIT ' . max(1, min(100, $limit));
    return db_all($sql, $params);
}

/** Curriculum grouped as chapters -> topics -> lessons (lessons without a chapter land in a trailing "other" group). */
function get_curriculum(int $courseId): array
{
    $chapters = db_all('SELECT * FROM chapters WHERE course_id = ? ORDER BY order_no, id', [$courseId]);
    $lessons  = db_all('SELECT * FROM lessons WHERE course_id = ? ORDER BY order_no, id', [$courseId]);

    $byChapter = [];
    $loose     = [];
    foreach ($lessons as $lesson) {
        if ($lesson['chapter_id'] !== null) {
            $byChapter[(int) $lesson['chapter_id']][] = $lesson;
        } else {
            $loose[] = $lesson;
        }
    }
    $groups = [];
    foreach ($chapters as $ch) {
        $groups[] = ['chapter' => $ch, 'lessons' => $byChapter[(int) $ch['id']] ?? []];
    }
    if ($loose) {
        $groups[] = ['chapter' => null, 'lessons' => $loose];
    }
    return $groups;
}

/** All lessons of a course in curriculum order (flat), used for prev/next navigation. */
function get_course_lessons_flat(int $courseId): array
{
    $flat = [];
    foreach (get_curriculum($courseId) as $group) {
        foreach ($group['lessons'] as $lesson) {
            $flat[] = $lesson;
        }
    }
    return $flat;
}

/** The student's active enrollment row for a course, or null. */
function find_enrollment(int $studentId, int $courseId): ?array
{
    return db_one(
        "SELECT * FROM enrollments
          WHERE student_id = ? AND course_id = ? AND status != 'expired'
            AND (expiry_date IS NULL OR expiry_date >= CURDATE())
          LIMIT 1",
        [$studentId, $courseId]
    );
}

function is_enrolled(int $studentId, int $courseId): bool
{
    return find_enrollment($studentId, $courseId) !== null;
}

/**
 * Enrols a student in a FREE course (effective price 0). Paid courses must go
 * through checkout + verified payment (includes/payments.php); this function
 * refuses them so no caller can bypass payment. Idempotent.
 */
function enroll_student(int $studentId, int $courseId): array
{
    if (is_enrolled($studentId, $courseId)) {
        return ['ok' => true, 'already' => true];
    }
    $course = db_one("SELECT id, price, discount_price FROM courses WHERE id = ? AND status = 'published'", [$courseId]);
    if ($course === null) {
        return ['ok' => false, 'already' => false, 'error' => 'কোর্সটি খুঁজে পাওয়া যায়নি।'];
    }
    $price = (float) $course['price'];
    $disc  = $course['discount_price'] !== null ? (float) $course['discount_price'] : null;
    $effective = ($disc !== null && $disc < $price) ? $disc : $price;
    if ($effective > 0) {
        return ['ok' => false, 'already' => false, 'paid' => true, 'error' => 'এটি একটি পেইড কোর্স — অনুগ্রহ করে পেমেন্ট সম্পন্ন করুন।'];
    }
    db_run(
        "INSERT INTO enrollments (student_id, course_id, status, expiry_date, last_activity_at)
         VALUES (?, ?, 'active', DATE_ADD(CURDATE(), INTERVAL " . (int) COURSE_ACCESS_DAYS . " DAY), NOW())",
        [$studentId, $courseId]
    );
    return ['ok' => true, 'already' => false];
}

/** Mark one lesson watched/completed for a student and refresh the course's progress_percent. */
function mark_lesson_complete(int $studentId, int $lessonId): bool
{
    $lesson = db_one('SELECT course_id FROM lessons WHERE id = ?', [$lessonId]);
    if ($lesson === null || !is_enrolled($studentId, (int) $lesson['course_id'])) {
        return false;
    }
    db_run(
        'INSERT INTO lesson_progress (student_id, lesson_id, is_completed, completed_at, last_viewed_at)
         VALUES (?, ?, 1, NOW(), NOW())
         ON DUPLICATE KEY UPDATE is_completed = 1, completed_at = COALESCE(completed_at, NOW()), last_viewed_at = NOW()',
        [$studentId, $lessonId]
    );
    recompute_course_progress($studentId, (int) $lesson['course_id']);
    return true;
}

/** Just updates "last seen" without marking complete (called when a lesson is opened). */
function touch_lesson_progress(int $studentId, int $lessonId): void
{
    db_run(
        'INSERT INTO lesson_progress (student_id, lesson_id, is_completed, last_viewed_at)
         VALUES (?, ?, 0, NOW())
         ON DUPLICATE KEY UPDATE last_viewed_at = NOW()',
        [$studentId, $lessonId]
    );
    db_run(
        "UPDATE enrollments SET last_activity_at = NOW() WHERE student_id = ? AND course_id = (SELECT course_id FROM lessons WHERE id = ?)",
        [$studentId, $lessonId]
    );
}

/** Recalculates enrollments.progress_percent (and status) from completed-lesson counts. */
function recompute_course_progress(int $studentId, int $courseId): void
{
    $total = (int) db_val('SELECT COUNT(*) FROM lessons WHERE course_id = ?', [$courseId]);
    $done  = (int) db_val(
        'SELECT COUNT(*) FROM lesson_progress lp
           JOIN lessons l ON l.id = lp.lesson_id
          WHERE lp.student_id = ? AND l.course_id = ? AND lp.is_completed = 1',
        [$studentId, $courseId]
    );
    $percent = $total > 0 ? (int) round(($done / $total) * 100) : 0;
    $status  = $percent >= 100 ? 'completed' : 'active';
    db_run(
        'UPDATE enrollments SET progress_percent = ?, status = ?, last_activity_at = NOW() WHERE student_id = ? AND course_id = ?',
        [$percent, $status, $studentId, $courseId]
    );
    if ($percent >= 100) {
        issue_certificate($studentId, $courseId);   // idempotent; also sends the notification
    }
}

/** Set of completed lesson ids for a student, for quickly checking ticks in a curriculum list. */
function completed_lesson_ids(int $studentId, int $courseId): array
{
    $rows = db_all(
        'SELECT lp.lesson_id FROM lesson_progress lp
           JOIN lessons l ON l.id = lp.lesson_id
          WHERE lp.student_id = ? AND l.course_id = ? AND lp.is_completed = 1',
        [$studentId, $courseId]
    );
    return array_column($rows, 'lesson_id');
}

/** Approved reviews for a course, newest first, plus the average rating and count. */
function get_course_reviews(int $courseId, int $limit = 6): array
{
    $reviews = db_all(
        "SELECT r.rating, r.review_text, r.created_at, u.full_name
           FROM reviews r
           JOIN students s ON s.id = r.student_id
           JOIN users u    ON u.id = s.user_id
          WHERE r.course_id = ? AND r.status = 'approved'
          ORDER BY r.created_at DESC LIMIT " . max(1, min(20, $limit)),
        [$courseId]
    );
    $agg = db_one(
        "SELECT ROUND(AVG(rating),1) AS avg_rating, COUNT(*) AS total FROM reviews WHERE course_id = ? AND status = 'approved'",
        [$courseId]
    );
    return ['items' => $reviews, 'avg' => (float) ($agg['avg_rating'] ?? 0), 'total' => (int) ($agg['total'] ?? 0)];
}

/** Course price formatted for display: [current, original-or-null]. */
function course_price_display(array $course): array
{
    $price = (float) $course['price'];
    $disc  = $course['discount_price'] !== null ? (float) $course['discount_price'] : null;
    $now   = $disc !== null && $disc < $price ? $disc : $price;
    $was   = $disc !== null && $disc < $price ? $price : null;
    return [number_format($now, 0), $was !== null ? number_format($was, 0) : null];
}


/** <img> for a course's uploaded thumbnail, or '' when it has none (callers then show the default artwork). */
function course_thumb(array $course, string $base): string
{
    if (empty($course['thumbnail'])) {
        return '';
    }
    return '<img src="' . e($base) . 'pages/thumb.php?course=' . (int) $course['id'] . '" alt="' . e($course['title']) . '" loading="lazy">';
}
