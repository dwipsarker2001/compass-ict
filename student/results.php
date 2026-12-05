<?php
require_once __DIR__ . '/../includes/exams.php';

$base = '../';
$page_title = 'ফলাফল | Compass ICT';
$active_side = 'results';
include '../includes/student-header.php';   // enforces student role, sets $user

$results = recent_results((int) $user['student_id'], 50);
$typeLabels = ['topic' => 'টপিক টেস্ট', 'chapter' => 'চ্যাপ্টার টেস্ট', 'weekly' => 'সাপ্তাহিক পরীক্ষা', 'monthly' => 'মাসিক পরীক্ষা', 'model' => 'মডেল টেস্ট', 'full_syllabus' => 'ফুল সিলেবাস পরীক্ষা'];
?>

<div class="dash-topbar">
  <div class="dash-welcome bn"><h1>পরীক্ষার ফলাফল</h1><p style="margin:0;">আপনার সকল পরীক্ষার ফলাফল ও বিস্তারিত সমাধান।</p></div>
</div>

<?php if (!$results): ?>
  <div class="panel bn" style="text-align:center; color:var(--muted);">
    এখনো কোনো পরীক্ষা দেননি।
    <div style="margin-top:14px;"><a href="exams.php" class="btn btn-deep btn-sm">পরীক্ষা দিন</a></div>
  </div>
<?php else: ?>
<div class="panel" style="padding:0;">
  <div class="table-wrap">
    <table>
      <thead><tr><th>পরীক্ষা</th><th>ধরন</th><th>স্কোর</th><th>নির্ভুলতা</th><th>ফলাফল</th><th>তারিখ</th><th></th></tr></thead>
      <tbody class="bn">
        <?php foreach ($results as $r): ?>
        <tr>
          <td><?php echo e($r['exam_title']); ?></td>
          <td><?php echo e($typeLabels[$r['exam_type']] ?? $r['exam_type']); ?></td>
          <td><?php echo e((float) $r['obtained_marks']); ?>/<?php echo e((float) $r['total_marks']); ?></td>
          <td><?php echo e((float) $r['accuracy_percent']); ?>%</td>
          <td><span class="status-pill <?php echo $r['pass_status']; ?>"><?php echo $r['pass_status'] === 'pass' ? 'পাস' : 'ফেল'; ?></span></td>
          <td><?php echo e(date('d M Y', strtotime($r['created_at']))); ?></td>
          <td><a href="result-detail.php?attempt=<?php echo (int) $r['attempt_id']; ?>" class="btn btn-ghost btn-sm">বিস্তারিত</a></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php include '../includes/dash-footer.php'; ?>
