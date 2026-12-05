<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exams.php';

$base = '../';
$page_title = 'পরীক্ষাসমূহ | Compass ICT with Kamran Sir';
$active = 'exams';

$exams = list_public_exams();
$typeLabels = ['topic' => 'টপিক টেস্ট', 'chapter' => 'চ্যাপ্টার টেস্ট', 'weekly' => 'সাপ্তাহিক পরীক্ষা', 'monthly' => 'মাসিক পরীক্ষা', 'model' => 'মডেল টেস্ট', 'full_syllabus' => 'ফুল সিলেবাস পরীক্ষা'];

include '../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="breadcrumb bn"><a href="../index.php">হোম</a> / পরীক্ষাসমূহ</div>
    <h1 class="bn-head">পরীক্ষাসমূহ</h1>
    <p style="color:#DCEAF6; margin-bottom:0;" class="bn">টপিক টেস্ট থেকে মডেল টেস্ট — নিয়মিত অনুশীলনের জন্য সকল পরীক্ষা এখানে।</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if (!$exams): ?>
      <div class="panel bn" style="text-align:center; color:var(--muted);">এখনো কোনো পরীক্ষা প্রকাশিত হয়নি।</div>
    <?php endif; ?>

    <?php foreach ($exams as $ex): ?>
    <div class="exam-card bn">
      <div class="exam-info">
        <h4><?php echo e($ex['title']); ?> <?php if ((int) $ex['is_free'] === 1): ?><span class="badge badge-blue">ফ্রি</span><?php endif; ?></h4>
        <div class="exam-meta">
          <span><?php echo e($typeLabels[$ex['exam_type']] ?? $ex['exam_type']); ?></span>
          <span><?php echo (int) $ex['question_count']; ?> টি প্রশ্ন</span>
          <span><?php echo (int) $ex['duration_minutes']; ?> মিনিট</span>
          <span>পূর্ণমান <?php echo e((float) $ex['total_marks']); ?></span>
          <?php if ($ex['course_title']): ?><span><?php echo e($ex['course_title']); ?></span><?php endif; ?>
        </div>
      </div>
      <?php $me = current_user(); ?>
      <?php if ($me === null): ?>
        <a href="login.php?next=<?php echo rawurlencode('pages/exams.php'); ?>" class="btn btn-orange btn-sm">পরীক্ষা দিতে লগইন করুন</a>
      <?php elseif ($me['role'] === 'student'): ?>
        <a href="../student/exam.php?exam=<?php echo (int) $ex['id']; ?>" class="btn btn-deep btn-sm">বিস্তারিত দেখুন</a>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
