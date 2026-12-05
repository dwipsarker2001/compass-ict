<?php
require_once __DIR__ . '/../includes/courses.php';

$base = '../';
$page_title = 'সার্টিফিকেট | Compass ICT';
$active_side = 'certificates';
include '../includes/student-header.php';   // enforces student role, sets $user

$sid   = (int) $user['student_id'];
$certs = student_certificates($sid);
$inProgress = db_all(
    "SELECT c.title, e.progress_percent
       FROM enrollments e JOIN courses c ON c.id = e.course_id
      WHERE e.student_id = ? AND e.status = 'active' AND e.progress_percent < 100
      ORDER BY e.progress_percent DESC",
    [$sid]
);
?>

<div class="dash-topbar">
  <div class="dash-welcome bn"><h1>আমার সার্টিফিকেট</h1><p style="margin:0;">সম্পন্ন করা কোর্সের সার্টিফিকেট।</p></div>
</div>

<div class="course-grid">
  <?php foreach ($certs as $c): ?>
  <div class="panel bn" style="text-align:center;">
    <div style="aspect-ratio:4/3; border:2px dashed var(--ice); border-radius:14px; display:flex; align-items:center; justify-content:center; margin-bottom:16px; background:var(--bg-light);">
      <svg width="60" height="60" viewBox="0 0 64 64" fill="none"><circle cx="32" cy="24" r="14" stroke="#004E9B" stroke-width="2.5"/><path d="M22 36 L18 56 L32 48 L46 56 L42 36" stroke="#FF6500" stroke-width="2.5" fill="none"/></svg>
    </div>
    <h4 class="bn-head"><?php echo e($c['course_title']); ?></h4>
    <p style="font-size:.85rem; margin:4px 0;">Certificate ID: <?php echo e($c['certificate_code']); ?></p>
    <p style="font-size:.8rem; color:var(--muted);">প্রদান: <?php echo e(date('d M Y', strtotime($c['issued_date']))); ?></p>
    <div style="display:flex; gap:8px;">
      <a href="../certificate/view.php?id=<?php echo e(rawurlencode($c['certificate_code'])); ?>" class="btn btn-deep btn-sm" style="flex:1;">দেখুন / প্রিন্ট</a>
      <a href="../certificate/verify.php?id=<?php echo e(rawurlencode($c['certificate_code'])); ?>" class="btn btn-ghost btn-sm" style="flex:1;">যাচাই করুন</a>
    </div>
  </div>
  <?php endforeach; ?>

  <?php foreach ($inProgress as $ip): ?>
  <div class="panel bn" style="text-align:center; opacity:.6;">
    <div style="aspect-ratio:4/3; border:2px dashed var(--line); border-radius:14px; display:flex; align-items:center; justify-content:center; margin-bottom:16px;">🔒</div>
    <h4 class="bn-head"><?php echo e($ip['title']); ?></h4>
    <p style="font-size:.85rem;"><?php echo (int) $ip['progress_percent']; ?>% সম্পন্ন — কোর্স শেষ হলে আনলক হবে</p>
  </div>
  <?php endforeach; ?>

  <?php if (!$certs && !$inProgress): ?>
  <div class="panel bn" style="grid-column:1/-1; text-align:center; color:var(--muted);">এখনো কোনো সার্টিফিকেট নেই — একটি কোর্স সম্পন্ন করুন।</div>
  <?php endif; ?>
</div>

<?php include '../includes/dash-footer.php'; ?>
