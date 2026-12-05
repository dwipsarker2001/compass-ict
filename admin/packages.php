<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';

$base = '../';
$user = require_role('admin');
$error = null;

if (admin_post()) {
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') {
        if (db_val('SELECT 1 FROM payments WHERE package_id = ? LIMIT 1', [$id]) !== null || db_val('SELECT 1 FROM subscriptions WHERE package_id = ? LIMIT 1', [$id]) !== null) {
            flash('error', 'This package has payments/subscriptions — set it to inactive instead of deleting.');
        } else {
            db_run('DELETE FROM package_courses WHERE package_id = ?', [$id]);
            db_run('DELETE FROM packages WHERE id = ?', [$id]);
            flash('success', 'Package deleted.');
        }
        redirect('admin/packages.php');
    }
    $error = save_package($id > 0 ? $id : null, $_POST);
    if ($error === null) {
        flash('success', 'Package saved.');
        redirect('admin/packages.php');
    }
}
$editing = isset($_GET['edit']) ? db_one('SELECT * FROM packages WHERE id = ?', [(int) $_GET['edit']]) : null;
$P = ($_SERVER['REQUEST_METHOD'] === 'POST' && $error) ? $_POST : ($editing ?? ['name' => '', 'type' => 'academic_package', 'description' => '', 'price' => '', 'discount_price' => '', 'duration_text' => '', 'is_popular' => 0, 'status' => 'active']);
$selected = $editing ? array_map('intval', array_column(db_all('SELECT course_id FROM package_courses WHERE package_id = ?', [$editing['id']]), 'course_id')) : array_map('intval', (array) ($_POST['course_ids'] ?? []));
$courses = db_all('SELECT id, title FROM courses ORDER BY title');
$rows = db_all("SELECT p.*, (SELECT COUNT(*) FROM package_courses pc WHERE pc.package_id = p.id) AS courses FROM packages p ORDER BY p.id DESC");

$page_title = 'Packages | Admin';
$active_side = 'packages';
include '../includes/admin-header.php';
?>
<div class="dash-topbar"><div class="dash-welcome"><h1>Packages</h1><p style="margin:0;">Bundles of courses, or a monthly plan that unlocks every published course. Students buy them from the Packages page.</p></div></div>
<div class="panel">
  <h3><?php echo $editing ? 'Edit package #' . (int) $editing['id'] : 'Add package'; ?></h3>
  <?php if ($error): ?><div class="flash flash-error" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <form method="post" action="packages.php"><?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int) ($editing['id'] ?? 0); ?>">
    <div class="field-row">
      <div class="field"><label>Name</label><input type="text" name="name" maxlength="150" value="<?php echo e($P['name']); ?>" required></div>
      <div class="field"><label>Type</label><select name="type"><?php foreach (['subject_package' => 'Subject package', 'academic_package' => 'Complete academic package', 'monthly_subscription' => 'Monthly subscription'] as $k => $l): ?><option value="<?php echo $k; ?>"<?php echo $P['type'] === $k ? ' selected' : ''; ?>><?php echo $l; ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field-row">
      <div class="field"><label>Price (৳)</label><input type="number" name="price" min="1" step="0.01" value="<?php echo e($P['price']); ?>" required></div>
      <div class="field"><label>Discount price (optional)</label><input type="number" name="discount_price" min="0" step="0.01" value="<?php echo e($P['discount_price']); ?>"></div>
    </div>
    <div class="field-row">
      <div class="field"><label>Description</label><input type="text" name="description" maxlength="255" value="<?php echo e($P['description']); ?>"></div>
      <div class="field"><label>Duration text (e.g. /৬ মাস)</label><input type="text" name="duration_text" maxlength="50" value="<?php echo e($P['duration_text']); ?>"></div>
    </div>
    <div class="field"><label>Courses included (not used for monthly subscriptions)</label>
      <?php foreach ($courses as $c): ?><label style="display:block;"><input type="checkbox" name="course_ids[]" value="<?php echo (int) $c['id']; ?>"<?php echo in_array((int) $c['id'], $selected, true) ? ' checked' : ''; ?>> <?php echo e($c['title']); ?></label><?php endforeach; ?></div>
    <div class="field"><label><input type="checkbox" name="is_popular" value="1"<?php echo !empty($P['is_popular']) ? ' checked' : ''; ?>> Mark as popular</label>
      <select name="status"><option value="active"<?php echo $P['status'] === 'active' ? ' selected' : ''; ?>>Active</option><option value="inactive"<?php echo $P['status'] === 'inactive' ? ' selected' : ''; ?>>Inactive</option></select></div>
    <button class="btn btn-deep">Save package</button> <?php if ($editing): ?><a href="packages.php" class="btn btn-ghost">Cancel</a><?php endif; ?>
  </form>
</div>
<div class="panel" style="padding:0;"><div class="table-wrap"><table>
  <thead><tr><th>Package</th><th>Type</th><th>Price</th><th>Courses</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?php echo e($r['name']); ?></td><td><?php echo e($r['type']); ?></td><td>৳<?php echo e(number_format(effective_price($r['price'], $r['discount_price']), 0)); ?></td><td><?php echo (int) $r['courses']; ?></td>
      <td><span class="status-pill <?php echo $r['status'] === 'active' ? 'pass' : 'pending'; ?>"><?php echo e($r['status']); ?></span></td>
      <td style="white-space:nowrap;"><a href="?edit=<?php echo (int) $r['id']; ?>" class="btn btn-ghost btn-sm">Edit</a>
        <form method="post" style="display:inline;"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>"><button class="btn btn-ghost btn-sm" onclick="return confirm('Delete package?');">Delete</button></form></td></tr>
  <?php endforeach; ?>
  </tbody></table></div></div>
<?php include '../includes/dash-footer.php'; ?>
