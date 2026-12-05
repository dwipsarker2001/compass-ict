<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/engagement.php';

$base = '../';
$user = require_role('admin');

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    if (!csrf_verify()) {
        $error = 'Session expired — please try again.';
    } elseif ($action === 'delete') {
        db_run('DELETE FROM notices WHERE id = ?', [$id]);
        flash('success', 'Notice deleted.');
        redirect('admin/notices.php');
    } elseif ($action === 'save') {
        $error = save_notice($id > 0 ? $id : null, $_POST, admin_id_for_user((int) $user['id']));
        if ($error === null) {
            flash('success', 'Notice saved.');
            redirect('admin/notices.php');
        }
    }
}

$editing = isset($_GET['edit']) ? db_one('SELECT * FROM notices WHERE id = ?', [(int) $_GET['edit']]) : null;
$f = $_SERVER['REQUEST_METHOD'] === 'POST' && $error ? $_POST : ($editing ?? ['title' => '', 'description' => '', 'category' => 'general', 'publish_date' => date('Y-m-d'), 'status' => 'published']);
$rows = db_all('SELECT * FROM notices ORDER BY publish_date DESC, id DESC LIMIT 200');

$page_title = 'Notices | Admin';
$active_side = 'notices';
include '../includes/admin-header.php';
?>

<div class="dash-topbar"><div class="dash-welcome"><h1>Notices</h1><p style="margin:0;">Published notices appear on the homepage and the notices page.</p></div></div>

<div class="panel">
  <h3><?php echo $editing ? 'Edit notice #' . (int) $editing['id'] : 'Add notice'; ?></h3>
  <?php if ($error): ?><div class="flash flash-error" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <form method="post" action="notices.php">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?php echo (int) ($editing['id'] ?? 0); ?>">
    <div class="field"><label>Title</label><input type="text" name="title" maxlength="200" value="<?php echo e($f['title']); ?>" required></div>
    <div class="field"><label>Description (optional)</label><textarea name="description" rows="3" style="width:100%; border:1.5px solid var(--line); border-radius:10px; padding:10px; font-family:inherit;"><?php echo e($f['description']); ?></textarea></div>
    <div class="field-row">
      <div class="field"><label>Category</label><select name="category"><?php foreach (NOTICE_CATEGORIES as $k => $label): ?><option value="<?php echo $k; ?>"<?php echo $f['category'] === $k ? ' selected' : ''; ?>><?php echo e($label); ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Publish date</label><input type="date" name="publish_date" value="<?php echo e($f['publish_date']); ?>" required></div>
    </div>
    <div class="field"><label>Status</label><select name="status"><option value="published"<?php echo $f['status'] === 'published' ? ' selected' : ''; ?>>Published</option><option value="draft"<?php echo $f['status'] === 'draft' ? ' selected' : ''; ?>>Draft</option></select></div>
    <button class="btn btn-deep">Save notice</button> <?php if ($editing): ?><a href="notices.php" class="btn btn-ghost">Cancel</a><?php endif; ?>
  </form>
</div>

<div class="panel" style="padding:0;"><div class="table-wrap"><table>
  <thead><tr><th>Date</th><th>Title</th><th>Category</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?php echo e($r['publish_date']); ?></td><td><?php echo e($r['title']); ?></td><td><?php echo e(NOTICE_CATEGORIES[$r['category']] ?? $r['category']); ?></td>
      <td><span class="status-pill <?php echo $r['status'] === 'published' ? 'pass' : 'pending'; ?>"><?php echo e($r['status']); ?></span></td>
      <td style="white-space:nowrap;"><a href="?edit=<?php echo (int) $r['id']; ?>" class="btn btn-ghost btn-sm">Edit</a>
        <form method="post" style="display:inline;"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>"><button class="btn btn-ghost btn-sm" onclick="return confirm('Delete this notice?');">Delete</button></form></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" style="text-align:center; color:var(--muted);">No notices yet.</td></tr><?php endif; ?>
  </tbody></table></div></div>

<?php include '../includes/dash-footer.php'; ?>
