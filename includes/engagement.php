<?php
/**
 * Engagement features (Phase 8): notifications, certificates, reviews,
 * notices and FAQs. Requires database.php + functions.php to be loaded.
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

// ============================================================================
// Bangla display helpers
// ============================================================================
function bn_digits($value): string
{
    return strtr((string) $value, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']);
}

/** ['২০', 'সেপ্টে'] for a Y-m-d date — day number and short Bangla month for the notice date badge. */
function bn_day_month(string $date): array
{
    $months = [1 => 'জানু', 'ফেব্রু', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টে', 'অক্টো', 'নভে', 'ডিসে'];
    $ts = strtotime($date);
    return [bn_digits(date('d', $ts)), $months[(int) date('n', $ts)]];
}

const NOTICE_CATEGORIES = [
    'admission' => 'ভর্তি বিজ্ঞপ্তি', 'exam' => 'পরীক্ষার নোটিশ', 'course' => 'কোর্স নোটিশ',
    'routine' => 'ক্লাস রুটিন', 'result' => 'ফলাফল', 'general' => 'সাধারণ ঘোষণা',
];

// ============================================================================
// Notifications
// ============================================================================

/** Creates a notification. Never throws — a failed notification must not break the action that triggered it. */
function notify_user(int $userId, string $title, ?string $message = null, ?string $link = null): void
{
    try {
        db_run(
            'INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)',
            [$userId, mb_substr($title, 0, 200), $message !== null ? mb_substr($message, 0, 500) : null, $link]
        );
    } catch (Throwable $e) {
        error_log('notify_user failed: ' . $e->getMessage());
    }
}

/** $link is a project-relative path (e.g. 'student/courses.php'), rendered through url(). Never throws. */
function notify_student(int $studentId, string $title, ?string $message = null, ?string $link = null): void
{
    try {
        $userId = db_val('SELECT user_id FROM students WHERE id = ?', [$studentId]);
        if ($userId !== null) {
            notify_user((int) $userId, $title, $message, $link);
        }
    } catch (Throwable $e) {
        error_log('notify_student failed: ' . $e->getMessage());
    }
}

function unread_notification_count(int $userId): int
{
    return (int) db_val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
}

function user_notifications(int $userId, int $limit = 50): array
{
    return db_all(
        'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT ' . max(1, min(100, $limit)),
        [$userId]
    );
}

/** Marks one notification (or all, when $id is null) as read — only the owner's rows. */
function mark_notifications_read(int $userId, ?int $id = null): void
{
    if ($id !== null) {
        db_run('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND id = ?', [$userId, $id]);
    } else {
        db_run('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$userId]);
    }
}

// ============================================================================
// Certificates
// ============================================================================

function new_certificate_code(): string
{
    return 'CICT-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(4)));
}

/**
 * Issues (once) a certificate for a COMPLETED course. Returns the certificate row,
 * or null if the student has not completed the course. Idempotent.
 */
function issue_certificate(int $studentId, int $courseId): ?array
{
    $existing = db_one('SELECT * FROM certificates WHERE student_id = ? AND course_id = ? LIMIT 1', [$studentId, $courseId]);
    if ($existing !== null) {
        return $existing;
    }
    $done = db_val(
        "SELECT 1 FROM enrollments WHERE student_id = ? AND course_id = ? AND (status = 'completed' OR progress_percent >= 100) LIMIT 1",
        [$studentId, $courseId]
    );
    if ($done === null) {
        return null;
    }
    for ($try = 0; $try < 3; $try++) {   // retry only on a (very unlikely) code collision
        try {
            db_run(
                'INSERT INTO certificates (student_id, course_id, certificate_code, issued_date) VALUES (?, ?, ?, CURDATE())',
                [$studentId, $courseId, new_certificate_code()]
            );
            break;
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') {
                error_log('issue_certificate failed: ' . $e->getMessage());
                return null;
            }
            $again = db_one('SELECT * FROM certificates WHERE student_id = ? AND course_id = ? LIMIT 1', [$studentId, $courseId]);
            if ($again !== null) {   // another request issued it first
                return $again;
            }
        }
    }
    $cert = db_one('SELECT * FROM certificates WHERE student_id = ? AND course_id = ? LIMIT 1', [$studentId, $courseId]);
    if ($cert !== null) {
        $title = (string) db_val('SELECT title FROM courses WHERE id = ?', [$courseId]);
        notify_student($studentId, 'কোর্স সম্পন্ন — সার্টিফিকেট প্রস্তুত!', $title, 'student/certificates.php');
    }
    return $cert;
}

const CERTIFICATE_SELECT = "SELECT cert.*, u.full_name AS student_name, c.title AS course_title, c.slug AS course_slug,
                                   iu.full_name AS instructor_name
                              FROM certificates cert
                              JOIN students s ON s.id = cert.student_id
                              JOIN users u ON u.id = s.user_id
                              JOIN courses c ON c.id = cert.course_id
                              LEFT JOIN admins ia ON ia.id = c.instructor_id
                              LEFT JOIN users iu ON iu.id = ia.user_id";

/** Looks a certificate up by its public code. Malformed codes return null without touching the database. */
function get_certificate_by_code(string $code): ?array
{
    $code = strtoupper(trim($code));
    if (!preg_match('/^[A-Z0-9\-]{8,40}$/', $code)) {
        return null;
    }
    return db_one(CERTIFICATE_SELECT . ' WHERE cert.certificate_code = ? LIMIT 1', [$code]);
}

function student_certificates(int $studentId): array
{
    return db_all(CERTIFICATE_SELECT . ' WHERE cert.student_id = ? ORDER BY cert.issued_date DESC, cert.id DESC', [$studentId]);
}

function admin_certificates(): array
{
    return db_all(CERTIFICATE_SELECT . ' ORDER BY cert.issued_date DESC, cert.id DESC LIMIT 200');
}

/** Absolute public verification URL for the QR code. Set APP_URL in config.local.php for production. */
function certificate_verify_url(string $code): string
{
    $origin = defined('APP_URL') && APP_URL !== ''
        ? rtrim((string) APP_URL, '/')
        : ((!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    return $origin . url('certificate/verify.php?id=' . rawurlencode($code));
}

// ============================================================================
// Reviews
// ============================================================================

/** Only students who COMPLETED the course may review it. */
function can_review(int $studentId, int $courseId): bool
{
    return db_val(
        "SELECT 1 FROM enrollments WHERE student_id = ? AND course_id = ? AND (status = 'completed' OR progress_percent >= 100) LIMIT 1",
        [$studentId, $courseId]
    ) !== null;
}

function get_student_review(int $studentId, int $courseId): ?array
{
    return db_one('SELECT * FROM reviews WHERE student_id = ? AND course_id = ? ORDER BY id DESC LIMIT 1', [$studentId, $courseId]);
}

/** One review per student per course; editing sends it back to 'pending' for re-approval. */
function save_review(int $studentId, int $courseId, int $rating, string $text): array
{
    $text = trim($text);
    if ($rating < 1 || $rating > 5) {
        return ['ok' => false, 'error' => 'রেটিং ১ থেকে ৫ এর মধ্যে দিন।'];
    }
    if (mb_strlen($text) > 1000) {
        return ['ok' => false, 'error' => 'রিভিউ ১০০০ অক্ষরের মধ্যে লিখুন।'];
    }
    if (!can_review($studentId, $courseId)) {
        return ['ok' => false, 'error' => 'শুধু সম্পন্ন করা কোর্সের রিভিউ দেওয়া যায়।'];
    }
    $existing = get_student_review($studentId, $courseId);
    if ($existing !== null) {
        db_run("UPDATE reviews SET rating = ?, review_text = ?, status = 'pending' WHERE id = ?", [$rating, $text !== '' ? $text : null, $existing['id']]);
    } else {
        db_run("INSERT INTO reviews (student_id, course_id, rating, review_text, status) VALUES (?, ?, ?, ?, 'pending')", [$studentId, $courseId, $rating, $text !== '' ? $text : null]);
    }
    return ['ok' => true];
}

function admin_reviews(string $status = ''): array
{
    $sql = "SELECT r.*, u.full_name, c.title AS course_title
              FROM reviews r
              JOIN students s ON s.id = r.student_id
              JOIN users u ON u.id = s.user_id
              JOIN courses c ON c.id = r.course_id";
    if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
        return db_all($sql . ' WHERE r.status = ? ORDER BY r.created_at DESC, r.id DESC LIMIT 200', [$status]);
    }
    return db_all($sql . ' ORDER BY r.created_at DESC, r.id DESC LIMIT 200');
}

function set_review_status(int $reviewId, string $status): bool
{
    if (!in_array($status, ['approved', 'rejected'], true)) {
        return false;
    }
    $review = db_one('SELECT r.student_id, c.title FROM reviews r JOIN courses c ON c.id = r.course_id WHERE r.id = ?', [$reviewId]);
    if ($review === null) {
        return false;
    }
    db_run('UPDATE reviews SET status = ? WHERE id = ?', [$status, $reviewId]);
    notify_student(
        (int) $review['student_id'],
        $status === 'approved' ? 'আপনার রিভিউ প্রকাশিত হয়েছে' : 'আপনার রিভিউ প্রকাশ করা হয়নি',
        $review['title'],
        'student/courses.php'
    );
    return true;
}

/** Latest APPROVED reviews across all courses, for the homepage. Unapproved reviews are never returned. */
function latest_approved_reviews(int $limit = 3): array
{
    return db_all(
        "SELECT r.rating, r.review_text, u.full_name, c.title AS course_title
           FROM reviews r
           JOIN students s ON s.id = r.student_id
           JOIN users u ON u.id = s.user_id
           JOIN courses c ON c.id = r.course_id
          WHERE r.status = 'approved' AND r.review_text IS NOT NULL AND r.review_text != ''
          ORDER BY r.created_at DESC, r.id DESC LIMIT " . max(1, min(12, $limit))
    );
}

// ============================================================================
// Notices
// ============================================================================
function latest_notices(int $limit = 3): array
{
    return db_all(
        "SELECT * FROM notices WHERE status = 'published' AND publish_date <= CURDATE()
          ORDER BY publish_date DESC, id DESC LIMIT " . max(1, min(100, $limit))
    );
}

function admin_id_for_user(int $userId): ?int
{
    $id = db_val('SELECT id FROM admins WHERE user_id = ?', [$userId]);
    return $id === null ? null : (int) $id;
}

/** Create (when $id is null) or update a notice. Returns an error message or null on success. */
function save_notice(?int $id, array $in, ?int $adminId): ?string
{
    $title = trim((string) ($in['title'] ?? ''));
    $cat   = (string) ($in['category'] ?? 'general');
    $date  = (string) ($in['publish_date'] ?? '');
    $stat  = ($in['status'] ?? '') === 'draft' ? 'draft' : 'published';
    if ($title === '' || mb_strlen($title) > 200) {
        return 'Title is required (max 200 characters).';
    }
    if (!isset(NOTICE_CATEGORIES[$cat])) {
        return 'Invalid category.';
    }
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) {
        return 'Invalid publish date.';
    }
    $desc = trim((string) ($in['description'] ?? ''));
    if ($id === null) {
        db_run('INSERT INTO notices (title, description, category, publish_date, status, created_by) VALUES (?, ?, ?, ?, ?, ?)',
            [$title, $desc !== '' ? $desc : null, $cat, $date, $stat, $adminId]);
    } else {
        db_run('UPDATE notices SET title = ?, description = ?, category = ?, publish_date = ?, status = ? WHERE id = ?',
            [$title, $desc !== '' ? $desc : null, $cat, $date, $stat, $id]);
    }
    return null;
}

// ============================================================================
// FAQs
// ============================================================================
function active_faqs(): array
{
    return db_all("SELECT * FROM faqs WHERE status = 'active' ORDER BY order_no, id");
}

/** Create (when $id is null) or update a FAQ. Returns an error message or null on success. */
function save_faq(?int $id, array $in): ?string
{
    $q = trim((string) ($in['question'] ?? ''));
    $a = trim((string) ($in['answer'] ?? ''));
    $order  = max(0, (int) ($in['order_no'] ?? 0));
    $status = ($in['status'] ?? '') === 'inactive' ? 'inactive' : 'active';
    if ($q === '' || mb_strlen($q) > 255 || $a === '') {
        return 'Question (max 255 characters) and answer are required.';
    }
    if ($id === null) {
        db_run('INSERT INTO faqs (question, answer, order_no, status) VALUES (?, ?, ?, ?)', [$q, $a, $order, $status]);
    } else {
        db_run('UPDATE faqs SET question = ?, answer = ?, order_no = ?, status = ? WHERE id = ?', [$q, $a, $order, $status, $id]);
    }
    return null;
}


// ============================================================================
// Public statistics (real numbers from the database — never hard-coded)
// ============================================================================
function bn_count(int $n): string
{
    return bn_digits(number_format($n));
}

/** Hero strip: students, courses, questions and (only when reviews exist) the average rating. Zero values are hidden. */
function hero_stats_html(): string
{
    $s = [
        ['শিক্ষার্থী', (int) db_val("SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active'")],
        ['কোর্স', (int) db_val("SELECT COUNT(*) FROM courses WHERE status = 'published'")],
        ['প্রশ্ন ব্যাংক', (int) db_val("SELECT COUNT(*) FROM questions WHERE status = 'active'")],
    ];
    $html = '';
    foreach ($s as [$label, $n]) {
        if ($n > 0) {
            $html .= '<div><strong>' . e(bn_count($n)) . '</strong><span>' . e($label) . '</span></div>';
        }
    }
    $r = db_one("SELECT COUNT(*) AS n, AVG(rating) AS a FROM reviews WHERE status = 'approved'");
    if ($r && (int) $r['n'] > 0) {
        $html .= '<div><strong>' . e(bn_digits(number_format((float) $r['a'], 1))) . '/৫</strong><span>রেটিং</span></div>';
    }
    return $html;
}

/** Instructor strip. Years of experience come from Settings and are hidden until you enter a real number. */
function instructor_stats_html(): string
{
    $years = (int) setting('instructor_experience_years');
    $html = '';
    if ($years > 0) {
        $html .= '<div><strong>' . e(bn_count($years)) . '+</strong><span>বছরের অভিজ্ঞতা</span></div>';
    }
    $students = (int) db_val("SELECT COUNT(*) FROM users WHERE role = 'student' AND status = 'active'");
    $courses  = (int) db_val("SELECT COUNT(*) FROM courses WHERE status = 'published'");
    if ($students > 0) {
        $html .= '<div><strong>' . e(bn_count($students)) . '</strong><span>শিক্ষার্থী</span></div>';
    }
    if ($courses > 0) {
        $html .= '<div><strong>' . e(bn_count($courses)) . '</strong><span>কোর্স</span></div>';
    }
    return $html;
}

function instructor_bio_text(): string
{
    $b = setting('instructor_bio');
    return $b !== '' ? $b : 'Compass ICT with Kamran Sir-এর ইন্সট্রাক্টর — শিক্ষার্থীদের সঠিক দিকনির্দেশনা, নিয়মিত অনুশীলন ও পরীক্ষাভিত্তিক প্রস্তুতিতে সহায়তা করেন।';
}
