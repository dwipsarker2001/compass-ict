<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/engagement.php';

$base = '../';
$user = require_role('student');

// Mark read (POST + CSRF), then redirect before any HTML
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_verify()) {
    mark_notifications_read((int) $user['id'], isset($_POST['id']) ? (int) $_POST['id'] : null);
    redirect('student/notifications.php');
}

$page_title  = 'নোটিফিকেশন | Compass ICT';
$active_side = 'notifications';
include '../includes/student-header.php';
$items = user_notifications((int) $user['id']);
?>

<div class="dash-topbar">
  <div class="dash-welcome bn"><h1>নোটিফিকেশন</h1></div>
  <?php if ($unread_notifications > 0): ?>
  <form method="post"><?php echo csrf_field(); ?><button class="btn btn-ghost btn-sm bn">সব পঠিত করুন</button></form>
  <?php endif; ?>
</div>

<?php if (!$items): ?>
  <div class="panel bn" style="text-align:center; color:var(--muted);">কোনো নোটিফিকেশন নেই।</div>
<?php endif; ?>
<?php foreach ($items as $n): ?>
<div class="panel bn notif-item<?php echo $n['is_read'] ? '' : ' unread'; ?>">
  <div style="flex:1;">
    <strong><?php echo e($n['title']); ?></strong>
    <?php if ($n['message']): ?><div style="color:var(--muted); font-size:.88rem;"><?php echo e($n['message']); ?></div><?php endif; ?>
    <div style="color:var(--muted); font-size:.76rem; margin-top:4px;"><?php echo e(date('d M Y, h:i A', strtotime($n['created_at']))); ?></div>
  </div>
  <div style="display:flex; gap:8px; align-items:center;">
    <?php if ($n['link']): ?><a href="<?php echo e(url($n['link'])); ?>" class="btn btn-deep btn-sm">দেখুন</a><?php endif; ?>
    <?php if (!$n['is_read']): ?>
    <form method="post"><?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int) $n['id']; ?>"><button class="btn btn-ghost btn-sm">পঠিত</button></form>
    <?php endif; ?>
  </div>
</div>
<?php endforeach; ?>

<?php include '../includes/dash-footer.php'; ?>
