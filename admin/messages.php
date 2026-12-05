<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';

$base = '../';
$user = require_role('admin');

if (admin_post()) {
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    if ($action === 'delete') {
        db_run('DELETE FROM contact_messages WHERE id = ?', [$id]);
        flash('success', 'Message deleted.');
    } elseif ($action === 'read' || $action === 'unread') {
        db_run('UPDATE contact_messages SET status = ? WHERE id = ?', [$action === 'read' ? 'read' : 'new', $id]);
    }
    redirect('admin/messages.php');
}
$rows = db_all('SELECT * FROM contact_messages ORDER BY status = \'new\' DESC, created_at DESC, id DESC LIMIT 200');

$page_title = 'Messages | Admin';
$active_side = 'messages';
include '../includes/admin-header.php';
?>
<div class="dash-topbar"><div class="dash-welcome"><h1>Messages</h1><p style="margin:0;">Sent from the public Contact form. Reply by email.</p></div></div>
<?php foreach ($rows as $r): ?>
<div class="panel notif-item<?php echo $r['status'] === 'new' ? ' unread' : ''; ?>">
  <div style="flex:1; min-width:260px;">
    <strong><?php echo e($r['subject'] ?: '(no subject)'); ?></strong>
    <div style="font-size:.82rem; color:var(--muted);"><?php echo e($r['name']); ?> • <a href="mailto:<?php echo e($r['email']); ?>"><?php echo e($r['email']); ?></a> • <?php echo e(date('d M Y, h:i A', strtotime($r['created_at']))); ?></div>
    <p style="margin:8px 0 0;"><?php echo nl2br(e($r['message'])); ?></p>
  </div>
  <form method="post" style="display:flex; gap:6px;"><?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>">
    <button name="action" value="<?php echo $r['status'] === 'new' ? 'read' : 'unread'; ?>" class="btn btn-ghost btn-sm"><?php echo $r['status'] === 'new' ? 'Mark read' : 'Mark unread'; ?></button>
    <button name="action" value="delete" class="btn btn-ghost btn-sm" onclick="return confirm('Delete this message?');">Delete</button></form>
</div>
<?php endforeach; ?>
<?php if (!$rows): ?><div class="panel" style="text-align:center; color:var(--muted);">No messages yet.</div><?php endif; ?>
<?php include '../includes/dash-footer.php'; ?>
