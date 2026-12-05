<?php
/**
 * Commerce (Phase 7): checkout orders, payment verification and access grants.
 *
 * HOW PAYMENT WORKS (important — read before going live)
 *  - The student sends money via bKash/Nagad to the number in `settings`, then
 *    submits the TrxID they received. That creates a payment with status 'pending'.
 *  - Nothing grants access at that point. Access is granted ONLY by
 *    verify_payment(), which an ADMIN triggers after checking the TrxID and amount
 *    in the real bKash/Nagad merchant app/statement. The student's browser never
 *    decides whether a payment succeeded.
 *  - The amount is ALWAYS computed here from the database price, never from the form.
 *  - Card payments are not available: they need a real PCI-compliant gateway
 *    (e.g. SSLCommerz). When you add one, put the gateway's server-to-server
 *    confirmation call inside a new function that ends by calling
 *    activate_payment_access() — never trust a redirect or client-side flag.
 */
declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/functions.php';

require_once __DIR__ . '/engagement.php';
require_once __DIR__ . '/courses.php';   // is_enrolled()

/** Price actually charged: the discount price when it is lower than the list price. */
function effective_price($price, $discount): float
{
    $p = (float) $price;
    $d = $discount !== null ? (float) $discount : null;
    return ($d !== null && $d < $p) ? $d : $p;
}

/** Packages that can actually be bought: monthly plans, or bundles that contain courses. */
function list_purchasable_packages(): array
{
    $rows = db_all(
        "SELECT p.* FROM packages p
          WHERE p.status = 'active'
            AND (p.type = 'monthly_subscription'
                 OR EXISTS (SELECT 1 FROM package_courses pc WHERE pc.package_id = p.id))
          ORDER BY p.is_popular DESC, p.price ASC"
    );
    foreach ($rows as &$r) {
        $r['courses'] = db_all(
            "SELECT c.id, c.title FROM package_courses pc JOIN courses c ON c.id = pc.course_id
              WHERE pc.package_id = ? AND c.status = 'published' ORDER BY c.id",
            [$r['id']]
        );
    }
    unset($r);
    return $rows;
}

function get_purchasable_package(int $id): ?array
{
    foreach (list_purchasable_packages() as $p) {
        if ((int) $p['id'] === $id) {
            return $p;
        }
    }
    return null;
}

function has_pending_payment(int $studentId, ?int $courseId, ?int $packageId): bool
{
    if ($courseId !== null) {
        return db_val("SELECT 1 FROM payments WHERE student_id = ? AND course_id = ? AND status = 'pending' LIMIT 1", [$studentId, $courseId]) !== null;
    }
    return db_val("SELECT 1 FROM payments WHERE student_id = ? AND package_id = ? AND status = 'pending' LIMIT 1", [$studentId, $packageId]) !== null;
}

/**
 * Creates a PENDING payment for exactly one course or one package.
 * @return array{ok:bool, error?:string, payment_id?:int}
 */
function create_payment(int $studentId, string $method, string $trxId, ?int $courseId, ?int $packageId): array
{
    if (($courseId === null) === ($packageId === null)) {
        return ['ok' => false, 'error' => 'অবৈধ অনুরোধ।'];
    }
    if (!in_array($method, ['bkash', 'nagad'], true)) {
        return ['ok' => false, 'error' => 'এই পেমেন্ট পদ্ধতিটি এখনো চালু হয়নি।'];
    }
    $trxId = strtoupper(trim($trxId));
    if (!preg_match('/^[A-Z0-9]{6,20}$/', $trxId)) {
        return ['ok' => false, 'error' => 'সঠিক Transaction ID (TrxID) দিন — ৬–২০টি অক্ষর/সংখ্যা।'];
    }

    if ($courseId !== null) {
        $course = db_one("SELECT price, discount_price FROM courses WHERE id = ? AND status = 'published'", [$courseId]);
        if ($course === null) {
            return ['ok' => false, 'error' => 'কোর্সটি খুঁজে পাওয়া যায়নি।'];
        }
        if (is_enrolled($studentId, $courseId)) {
            return ['ok' => false, 'error' => 'আপনি ইতোমধ্যে এই কোর্সে এনরোল করা আছেন।'];
        }
        $amount = effective_price($course['price'], $course['discount_price']);
    } else {
        $package = get_purchasable_package((int) $packageId);
        if ($package === null) {
            return ['ok' => false, 'error' => 'প্যাকেজটি খুঁজে পাওয়া যায়নি।'];
        }
        $amount = effective_price($package['price'], $package['discount_price']);
    }
    if ($amount <= 0) {
        return ['ok' => false, 'error' => 'এটি বিনামূল্যের আইটেম — পেমেন্ট প্রয়োজন নেই।'];
    }
    if ((int) db_val("SELECT COUNT(*) FROM payments WHERE student_id = ? AND status = 'pending'", [$studentId]) >= 5) {
        return ['ok' => false, 'error' => 'অনেকগুলো পেমেন্ট যাচাইয়ের অপেক্ষায় আছে। যাচাই সম্পন্ন হওয়া পর্যন্ত অপেক্ষা করুন।'];
    }
    if (has_pending_payment($studentId, $courseId, $packageId)) {
        return ['ok' => false, 'error' => 'এই আইটেমের জন্য আপনার একটি পেমেন্ট ইতোমধ্যে যাচাইয়ের অপেক্ষায় আছে।'];
    }

    try {
        db_run(
            "INSERT INTO payments (student_id, course_id, package_id, amount, method, transaction_id, status)
             VALUES (?, ?, ?, ?, ?, ?, 'pending')",
            [$studentId, $courseId, $packageId, $amount, $method, $trxId]
        );
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {   // unique transaction_id: this TrxID was already submitted
            return ['ok' => false, 'error' => 'এই Transaction ID আগেই ব্যবহার করা হয়েছে।'];
        }
        error_log('create_payment failed: ' . $e->getMessage());
        return ['ok' => false, 'error' => 'পেমেন্ট জমা দেওয়া যায়নি। আবার চেষ্টা করুন।'];
    }
    return ['ok' => true, 'payment_id' => (int) db()->lastInsertId()];
}

// ============================================================================
// Granting access (only ever called after verification)
// ============================================================================

/** Creates or extends one course enrollment. The new expiry counts from today or the current expiry, whichever is later. */
function grant_course_access(int $studentId, int $courseId, int $days, ?int $packageId): int
{
    $existing = db_one('SELECT id, expiry_date FROM enrollments WHERE student_id = ? AND course_id = ? LIMIT 1', [$studentId, $courseId]);
    $baseTs   = time();
    if ($existing !== null && $existing['expiry_date'] !== null && strtotime($existing['expiry_date']) > $baseTs) {
        $baseTs = strtotime($existing['expiry_date']);
    }
    $expiry = date('Y-m-d', $baseTs + $days * 86400);

    if ($existing !== null) {
        db_run(
            "UPDATE enrollments SET expiry_date = ?, status = IF(status = 'expired', 'active', status),
                    package_id = COALESCE(?, package_id) WHERE id = ?",
            [$expiry, $packageId, $existing['id']]
        );
        return (int) $existing['id'];
    }
    db_run(
        "INSERT INTO enrollments (student_id, course_id, package_id, expiry_date, status, last_activity_at)
         VALUES (?, ?, ?, ?, 'active', NOW())",
        [$studentId, $courseId, $packageId, $expiry]
    );
    return (int) db()->lastInsertId();
}

/** Applies a verified payment: course enrolment, package bundle, or monthly subscription. Runs inside the caller's transaction. */
function activate_payment_access(array $payment): array
{
    $studentId = (int) $payment['student_id'];
    $enrollmentId = null;
    $subscriptionId = null;

    if ($payment['course_id'] !== null) {
        $enrollmentId = grant_course_access($studentId, (int) $payment['course_id'], (int) COURSE_ACCESS_DAYS, null);
    } else {
        $package = db_one('SELECT * FROM packages WHERE id = ?', [$payment['package_id']]);
        if ($package === null) {
            throw new RuntimeException('package missing');
        }
        if ($package['type'] === 'monthly_subscription') {
            $days    = (int) SUBSCRIPTION_DAYS;
            $courses = db_all("SELECT id FROM courses WHERE status = 'published'");
            foreach ($courses as $c) {
                $eid = grant_course_access($studentId, (int) $c['id'], $days, (int) $package['id']);
                $enrollmentId ??= $eid;
            }
            $sub = db_one("SELECT id, end_date FROM subscriptions WHERE student_id = ? AND package_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1", [$studentId, $package['id']]);
            if ($sub !== null) {
                $base = max(time(), strtotime($sub['end_date']));
                db_run('UPDATE subscriptions SET end_date = ? WHERE id = ?', [date('Y-m-d', $base + $days * 86400), $sub['id']]);
                $subscriptionId = (int) $sub['id'];
            } else {
                db_run(
                    "INSERT INTO subscriptions (student_id, package_id, start_date, end_date, status) VALUES (?, ?, CURDATE(), ?, 'active')",
                    [$studentId, $package['id'], date('Y-m-d', time() + $days * 86400)]
                );
                $subscriptionId = (int) db()->lastInsertId();
            }
        } else {
            $courses = db_all(
                "SELECT c.id FROM package_courses pc JOIN courses c ON c.id = pc.course_id
                  WHERE pc.package_id = ? AND c.status = 'published'",
                [$package['id']]
            );
            foreach ($courses as $c) {
                $eid = grant_course_access($studentId, (int) $c['id'], (int) COURSE_ACCESS_DAYS, (int) $package['id']);
                $enrollmentId ??= $eid;
            }
        }
    }
    return ['enrollment_id' => $enrollmentId, 'subscription_id' => $subscriptionId];
}

/**
 * ADMIN action: mark a pending payment verified and grant access, atomically.
 * Safe to call twice — only a row that is still 'pending' is processed.
 */
function verify_payment(int $paymentId): bool
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $payment = db_one("SELECT * FROM payments WHERE id = ? AND status = 'pending' FOR UPDATE", [$paymentId]);
        if ($payment === null) {
            $pdo->rollBack();
            return false;
        }
        $grant = activate_payment_access($payment);
        db_run(
            "UPDATE payments SET status = 'verified', verified_at = NOW(), enrollment_id = ?, subscription_id = ? WHERE id = ?",
            [$grant['enrollment_id'], $grant['subscription_id'], $paymentId]
        );
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('verify_payment failed: ' . $e->getMessage());
        return false;
    }
    notify_student((int) $payment['student_id'], 'পেমেন্ট যাচাই সম্পন্ন', 'আপনার কোর্স/প্যাকেজ এখন চালু হয়েছে।', 'student/courses.php');
    return true;
}

/** ADMIN action: reject a pending payment (wrong amount / TrxID not found). No access is granted. */
function reject_payment(int $paymentId, string $note): bool
{
    $note = mb_substr(trim($note), 0, 255);
    $studentId = db_val("SELECT student_id FROM payments WHERE id = ? AND status = 'pending'", [$paymentId]);
    $ok = db_run(
        "UPDATE payments SET status = 'failed', rejection_note = ? WHERE id = ? AND status = 'pending'",
        [$note !== '' ? $note : null, $paymentId]
    )->rowCount() === 1;
    if ($ok && $studentId !== null) {
        notify_student((int) $studentId, 'পেমেন্ট গ্রহণ করা যায়নি', $note !== '' ? $note : 'TrxID বা পরিমাণ মেলেনি। সহায়তার জন্য যোগাযোগ করুন।', 'student/payments.php');
    }
    return $ok;
}

// ============================================================================
// Listings
// ============================================================================
const PAYMENT_SELECT = "SELECT pay.*, u.full_name, u.email, c.title AS course_title, pk.name AS package_name
                          FROM payments pay
                          JOIN students s ON s.id = pay.student_id
                          JOIN users u ON u.id = s.user_id
                          LEFT JOIN courses c ON c.id = pay.course_id
                          LEFT JOIN packages pk ON pk.id = pay.package_id";

function student_payments(int $studentId): array
{
    return db_all(PAYMENT_SELECT . ' WHERE pay.student_id = ? ORDER BY pay.paid_at DESC, pay.id DESC', [$studentId]);
}

function admin_payments(string $status = ''): array
{
    if (in_array($status, ['pending', 'verified', 'failed'], true)) {
        return db_all(PAYMENT_SELECT . ' WHERE pay.status = ? ORDER BY pay.paid_at DESC, pay.id DESC LIMIT 200', [$status]);
    }
    return db_all(PAYMENT_SELECT . ' ORDER BY pay.paid_at DESC, pay.id DESC LIMIT 200');
}
