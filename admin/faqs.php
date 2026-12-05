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
        db_run('DELETE FROM faqs WHERE id = ?', [$id]);
        flash('success', 'FAQ deleted.');
        redirect('admin/faqs.php');
    } elseif ($action === 'save') {
        $error = save_faq($id > 0 ? $id : null, $_POST);
        if ($error === null) {
            flash('success', 'FAQ saved.');
            redirect('admin/faqs.php');
        }
    }
}

$editing = isset($_GET['edit']) ? db_one('SELECT * FROM faqs WHERE id = ?', [(int) $_GET['edit']]) : null;
$f = $_SERVER['REQUEST_METHOD'] === 'POST' && $error ? $_POST : ($editing ?? ['question' => '', 'answer' => '', 'order_no' => 0, 'status' => 'active']);
$rows = db_all('SELECT * FROM faqs ORDER BY order_no, id');

$page_title = 'FAQs | Admin';
$active_side = 'faqs';
include '../includes/admin-header.php';
?>

<div class="dash-topbar"><div class="dash-welcome"><h1>FAQs</h1><p style="margin:0;">Active FAQs appear on the homepage and the FAQ page, in order.</p></div></div>

<div class="panel">
  <h3><?php echo $editing ? 'Edit FAQ #' . (int) $editing['id'] : 'Add FAQ'; ?></h3>
  <?php if ($error): ?><div class="flash flash-error" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <form method="post" action="faqs.php">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?php echo (int) ($editing['id'] ?? 0); ?>">
    <div class="field"><label>Question</label><input type="text" name="question" maxlength="255" value="<?php echo e($f['question']); ?>" required></div>
    <div class="field"><label>Answer</label><textarea name="answer" rows="4" required style="width:100%; border:1.5px solid var(--line); border-radius:10px; padding:10px; font-family:inherit;"><?php echo e($f['answer']); ?></textarea></div>
    <div class="field-row">
      <div class="field"><label>Order</label><input type="number" name="order_no" min="0" value="<?php echo (int) $f['order_no']; ?>"></div>
      <div class="field"><label>Status</label><select name="status"><option value="active"<?php echo $f['status'] === 'active' ? ' selected' : ''; ?>>Active</option><option value="inactive"<?php echo $f['status'] === 'inactive' ? ' selected' : ''; ?>>Inactive</option></select></div>
    </div>
    <button class="btn btn-deep">Save FAQ</button> <?php if ($editing): ?><a href="faqs.php" class="btn btn-ghost">Cancel</a><?php endif; ?>
  </form>
</div>

<div class="panel" style="padding:0;"><div class="table-wrap"><table>
  <thead><tr><th>#</th><th>Question</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?php echo (int) $r['order_no']; ?></td><td><?php echo e($r['question']); ?></td>
      <td><span class="status-pill <?php echo $r['status'] === 'active' ? 'pass' : 'pending'; ?>"><?php echo e($r['status']); ?></span></td>
      <td style="white-space:nowrap;"><a href="?edit=<?php echo (int) $r['id']; ?>" class="btn btn-ghost btn-sm">Edit</a>
        <form method="post" style="display:inline;"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>"><button class="btn btn-ghost btn-sm" onclick="return confirm('Delete this FAQ?');">Delete</button></form></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="4" style="text-align:center; color:var(--muted);">No FAQs yet.</td></tr><?php endif; ?>
  </tbody></table></div></div>

<?php include '../includes/dash-footer.php'; ?>
