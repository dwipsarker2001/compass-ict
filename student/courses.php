<?php
require_once __DIR__ . '/../includes/courses.php';

$base = '../';
$page_title = 'আমার কোর্স | Compass ICT';
$active_side = 'courses';
include '../includes/student-header.php';   // enforces student role, sets $user

$rows = db_all(
    "SELECT e.*, c.title, c.slug, c.duration_text
       FROM enrollments e JOIN courses c ON c.id = e.course_id
      WHERE e.student_id = ?
      ORDER BY e.last_activity_at DESC, e.enrolled_at DESC",
    [$user['student_id']]
);
$gradients = ['linear-gradient(135deg,var(--blue-deep),var(--blue-cyan))', 'linear-gradient(135deg,#0091B9,#BAE4F0)', 'linear-gradient(135deg,#FF6500,#FFD500)'];
?>

<div class="dash-topbar">
  <div class="dash-welcome bn"><h1>আমার কোর্স</h1><p style="margin:0;">আপনার এনরোল করা কোর্সসমূহ ও অগ্রগতি।</p></div>
</div>

<?php if (!$rows): ?>
  <div class="panel bn" style="text-align:center; color:var(--muted);">
    আপনি এখনো কোনো কোর্সে এনরোল করেননি।
    <div style="margin-top:14px;"><a href="../pages/courses.php" class="btn btn-deep btn-sm bn">কোর্স ব্রাউজ করুন</a></div>
  </div>
<?php else: ?>
<div class="course-grid bn">
  <?php foreach ($rows as $i => $r): $pct = (int) $r['progress_percent']; ?>
  <div class="course-card">
    <div class="course-thumb" style="background:<?php echo $gradients[$i % 3]; ?>;">
      <span class="course-badge"><?php echo $r['status'] === 'completed' ? 'সম্পন্ন' : $pct . '%'; ?></span>
    </div>
    <div class="course-body">
      <span class="course-level"><?php echo e($r['duration_text']); ?></span>
      <h4><?php echo e($r['title']); ?></h4>
      <div class="progress-track"><div class="progress-fill" style="width:<?php echo $pct; ?>%;"></div></div>
      <span style="font-size:.8rem; color:var(--muted);">
        <?php echo $pct; ?>% সম্পন্ন •
        শেষ কার্যক্রম: <?php echo $r['last_activity_at'] ? e(date('d M', strtotime($r['last_activity_at']))) : 'এখনো শুরু হয়নি'; ?>
      </span>
      <div class="course-actions"><?php if ($r['status'] === 'completed'): ?>
        <a href="certificates.php" class="btn btn-ghost btn-sm">সার্টিফিকেট</a>
        <a href="review.php?slug=<?php echo e($r['slug']); ?>" class="btn btn-deep btn-sm">রিভিউ করুন</a>
      <?php else: ?>
        <a href="course-view.php?slug=<?php echo e($r['slug']); ?>" class="btn btn-deep btn-sm btn-block">Continue Learning</a>
      <?php endif; ?></div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include '../includes/dash-footer.php'; ?>
