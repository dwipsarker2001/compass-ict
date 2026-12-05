<?php
require_once __DIR__ . '/../includes/auth.php';

$base = '../';
$page_title = 'ফ্রি রিসোর্স | Compass ICT with Kamran Sir';
$active = 'resources';

// Everything below comes from the database: free exams and free-preview lessons.
$freeExams = db_all(
    "SELECT e.id, e.title, e.duration_minutes, e.total_marks,
            (SELECT COUNT(*) FROM exam_questions eq WHERE eq.exam_id = e.id) AS question_count
       FROM exams e WHERE e.is_free = 1 AND e.status = 'published' ORDER BY e.id DESC LIMIT 6"
);
$freeLessons = db_all(
    "SELECT l.title, l.duration_minutes, c.title AS course_title, c.slug
       FROM lessons l JOIN courses c ON c.id = l.course_id
      WHERE l.is_free_preview = 1 AND c.status = 'published' ORDER BY l.id DESC LIMIT 6"
);
$me = current_user();
include '../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="breadcrumb bn"><a href="../index.php">হোম</a> / ফ্রি রিসোর্স</div>
    <h1 class="bn-head">ফ্রি লার্নিং জোন</h1>
    <p style="color:#DCEAF6;margin-bottom:0;" class="bn">টাকা খরচ না করেই শুরু করুন শেখা।</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="res-grid bn">
      <?php foreach ($freeLessons as $l): ?>
      <div class="res-card"><div class="res-icon">🎬</div><h4><?php echo e($l['title']); ?></h4><p><?php echo e($l['course_title']); ?> • <?php echo (int) $l['duration_minutes']; ?> মিনিট</p>
        <a href="course-details.php?slug=<?php echo e(rawurlencode($l['slug'])); ?>" class="btn btn-ghost btn-sm">কোর্স দেখুন</a></div>
      <?php endforeach; ?>

      <?php foreach ($freeExams as $ex): ?>
      <div class="res-card"><div class="res-icon">✅</div><h4><?php echo e($ex['title']); ?></h4><p><?php echo (int) $ex['question_count']; ?> টি প্রশ্ন • <?php echo (int) $ex['duration_minutes']; ?> মিনিট • ফ্রি</p>
        <?php if ($me !== null && $me['role'] === 'student'): ?>
          <a href="../student/exam.php?exam=<?php echo (int) $ex['id']; ?>" class="btn btn-ghost btn-sm">পরীক্ষা দিন</a>
        <?php else: ?>
          <a href="login.php?next=<?php echo rawurlencode('pages/free-resources.php'); ?>" class="btn btn-ghost btn-sm">লগইন করে পরীক্ষা দিন</a>
        <?php endif; ?></div>
      <?php endforeach; ?>

      <div class="res-card"><div class="res-icon">✍️</div><h4>প্রশ্ন ব্যাংক</h4><p>বিষয় ও অধ্যায়ভিত্তিক MCQ ও CQ — উত্তর ও ব্যাখ্যাসহ, সম্পূর্ণ ফ্রি।</p><a href="question-bank.php" class="btn btn-ghost btn-sm">অনুশীলন করুন</a></div>
    </div>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
