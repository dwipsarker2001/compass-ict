<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/courses.php';

$base = '../';
$user = require_role('student');   // redirects happen before any HTML
$sid  = (int) $user['student_id'];

$course = get_course_by_slug((string) ($_GET['slug'] ?? ''));
if ($course === null) {
    flash('error', 'কোর্সটি খুঁজে পাওয়া যায়নি।');
    redirect('student/courses.php');
}
if (!can_review($sid, (int) $course['id'])) {
    flash('error', 'কোর্সটি সম্পন্ন করার পর রিভিউ দেওয়া যাবে।');
    redirect('student/courses.php');
}

$error = null;
$existing = get_student_review($sid, (int) $course['id']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'সেশনের মেয়াদ শেষ হয়েছে। আবার চেষ্টা করুন।';
    } else {
        $res = save_review($sid, (int) $course['id'], (int) ($_POST['rating'] ?? 0), (string) ($_POST['review_text'] ?? ''));
        if ($res['ok']) {
            flash('success', 'ধন্যবাদ! আপনার রিভিউ অনুমোদনের পর প্রকাশিত হবে।');
            redirect('student/courses.php');
        }
        $error = $res['error'];
    }
}
$rating = (int) ($_POST['rating'] ?? ($existing['rating'] ?? 5));
$text   = (string) ($_POST['review_text'] ?? ($existing['review_text'] ?? ''));

$page_title  = 'রিভিউ দিন | Compass ICT';
$active_side = 'courses';
include '../includes/student-header.php';
?>

<div class="dash-topbar"><div class="dash-welcome bn"><h1>রিভিউ দিন</h1><p style="margin:0;"><?php echo e($course['title']); ?></p></div></div>

<div class="panel bn" style="max-width:600px;">
  <?php if ($existing): ?>
    <p style="color:var(--muted); font-size:.88rem;">আপনি আগেই রিভিউ দিয়েছেন (অবস্থা: <strong><?php echo ['pending' => 'অনুমোদনের অপেক্ষায়', 'approved' => 'প্রকাশিত', 'rejected' => 'প্রকাশিত হয়নি'][$existing['status']]; ?></strong>)। সম্পাদনা করলে আবার অনুমোদনের জন্য যাবে।</p>
  <?php endif; ?>
  <?php if ($error): ?><div class="flash flash-error" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <form method="post" action="">
    <?php echo csrf_field(); ?>
    <div class="field">
      <label for="rating">রেটিং</label>
      <select id="rating" name="rating">
        <?php for ($i = 5; $i >= 1; $i--): ?>
        <option value="<?php echo $i; ?>"<?php echo $rating === $i ? ' selected' : ''; ?>><?php echo str_repeat('★', $i) . str_repeat('☆', 5 - $i); ?></option>
        <?php endfor; ?>
      </select>
    </div>
    <div class="field">
      <label for="review_text">আপনার মতামত</label>
      <textarea id="review_text" name="review_text" rows="5" maxlength="1000" style="width:100%; border:1.5px solid var(--line); border-radius:10px; padding:12px; font-family:inherit;"><?php echo e($text); ?></textarea>
    </div>
    <button type="submit" class="btn btn-orange btn-block">রিভিউ জমা দিন</button>
  </form>
</div>

<?php include '../includes/dash-footer.php'; ?>
