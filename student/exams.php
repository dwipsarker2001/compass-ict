<?php
require_once __DIR__ . '/../includes/exams.php';

$base = '../';
$page_title = 'আমার পরীক্ষা | Compass ICT';
$active_side = 'exams';
include '../includes/student-header.php';   // enforces student role, sets $user

$exams = list_student_exams((int) $user['student_id']);
$typeLabels = ['topic' => 'টপিক টেস্ট', 'chapter' => 'চ্যাপ্টার টেস্ট', 'weekly' => 'সাপ্তাহিক পরীক্ষা', 'monthly' => 'মাসিক পরীক্ষা', 'model' => 'মডেল টেস্ট', 'full_syllabus' => 'ফুল সিলেবাস পরীক্ষা'];
?>

<div class="dash-topbar">
  <div class="dash-welcome bn"><h1>আমার পরীক্ষা</h1><p style="margin:0;">আপনার জন্য উন্মুক্ত সকল পরীক্ষা।</p></div>
</div>

<?php if (!$exams): ?>
  <div class="panel bn" style="text-align:center; color:var(--muted);">এই মুহূর্তে আপনার জন্য কোনো পরীক্ষা নেই।</div>
<?php endif; ?>

<?php foreach ($exams as $ex): $a = $ex['attempt']; ?>
<div class="exam-card bn">
  <div class="exam-info">
    <h4><?php echo e($ex['title']); ?> <?php if ((int) $ex['is_free'] === 1): ?><span class="badge badge-blue">ফ্রি</span><?php endif; ?></h4>
    <div class="exam-meta">
      <span><?php echo e($typeLabels[$ex['exam_type']] ?? $ex['exam_type']); ?></span>
      <span><?php echo (int) $ex['question_count']; ?> টি প্রশ্ন</span>
      <span><?php echo (int) $ex['duration_minutes']; ?> মিনিট</span>
      <span>পূর্ণমান <?php echo e((float) $ex['total_marks']); ?></span>
      <?php if ($ex['window'] === 'upcoming'): ?><span class="exam-status upcoming">আসছে <?php echo e(date('d M, h:i A', strtotime($ex['start_time']))); ?></span><?php endif; ?>
      <?php if ($ex['window'] === 'closed'): ?><span class="exam-status closed">সময় শেষ</span><?php endif; ?>
    </div>
  </div>

  <?php if ($a !== null && in_array($a['status'], ['submitted', 'auto_submitted'], true)): ?>
    <div style="text-align:right;">
      <div class="exam-status open" style="display:inline-block; margin-bottom:6px;">
        স্কোর: <?php echo e((float) $a['obtained_marks']); ?>/<?php echo e((float) $a['total_marks']); ?>
      </div><br>
      <a href="results.php" class="btn btn-ghost btn-sm">ফলাফল দেখুন</a>
    </div>
  <?php elseif ($a !== null && $a['status'] === 'in_progress'): ?>
    <a href="exam.php?exam=<?php echo (int) $ex['id']; ?>" class="btn btn-orange btn-sm">পরীক্ষা চালিয়ে যান</a>
  <?php elseif ($ex['window'] === 'upcoming'): ?>
    <button class="btn btn-ghost btn-sm" disabled>এখনো শুরু হয়নি</button>
  <?php elseif ($ex['window'] === 'closed'): ?>
    <button class="btn btn-ghost btn-sm" disabled>সময় শেষ</button>
  <?php else: ?>
    <a href="exam.php?exam=<?php echo (int) $ex['id']; ?>" class="btn btn-deep btn-sm">পরীক্ষা শুরু করুন</a>
  <?php endif; ?>
</div>
<?php endforeach; ?>

<?php include '../includes/dash-footer.php'; ?>
