<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';

$base = '../';
$user = require_role('admin');
$error = null;

if (admin_post()) {
    $id = (int) ($_POST['id'] ?? 0);
    if (($_POST['action'] ?? '') === 'delete') {
        $inUse = db_val('SELECT 1 FROM courses WHERE subject_id = ? LIMIT 1', [$id]) !== null
              || db_val('SELECT 1 FROM questions WHERE subject_id = ? LIMIT 1', [$id]) !== null
              || db_val('SELECT 1 FROM exams WHERE subject_id = ? LIMIT 1', [$id]) !== null;
        if ($inUse) {
            flash('error', 'This subject is used by courses, questions or exams and cannot be deleted.');
        } else {
            db_run('DELETE FROM subjects WHERE id = ?', [$id]);
            flash('success', 'Subject deleted.');
        }
        redirect('admin/subjects.php');
    }
    $error = save_subject($id > 0 ? $id : null, $_POST);
    if ($error === null) {
        flash('success', 'Subject saved.');
        redirect('admin/subjects.php');
    }
}
$editing = isset($_GET['edit']) ? db_one('SELECT * FROM subjects WHERE id = ?', [(int) $_GET['edit']]) : null;
$subjects = db_all('SELECT s.*, (SELECT COUNT(*) FROM courses c WHERE c.subject_id = s.id) AS courses, (SELECT COUNT(*) FROM questions q WHERE q.subject_id = s.id) AS questions FROM subjects s ORDER BY s.name');
$categories = db_all('SELECT * FROM categories ORDER BY order_no, id');

$page_title = 'Subjects | Admin';
$active_side = 'subjects';
include '../includes/admin-header.php';
?>
<div class="dash-topbar"><div class="dash-welcome"><h1>Subjects &amp; Categories</h1><p style="margin:0;">Levels: <?php echo e(implode(' • ', array_column($categories, 'name'))); ?> (fixed). Subjects are shared across levels.</p></div></div>
<div class="panel">
  <h3><?php echo $editing ? 'Edit subject #' . (int) $editing['id'] : 'Add subject'; ?></h3>
  <?php if ($error): ?><div class="flash flash-error" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <form method="post" action="subjects.php"><?php echo csrf_field(); ?>
    <input type="hidden" name="id" value="<?php echo (int) ($editing['id'] ?? 0); ?>">
    <div class="field-row">
      <div class="field"><label>Name</label><input type="text" name="name" maxlength="100" value="<?php echo e($_POST['name'] ?? $editing['name'] ?? ''); ?>" required></div>
      <div class="field"><label>Slug (optional, a-z 0-9 -)</label><input type="text" name="slug" maxlength="100" value="<?php echo e($_POST['slug'] ?? $editing['slug'] ?? ''); ?>"></div>
    </div>
    <button class="btn btn-deep">Save</button> <?php if ($editing): ?><a href="subjects.php" class="btn btn-ghost">Cancel</a><?php endif; ?>
  </form>
</div>
<div class="panel" style="padding:0;"><div class="table-wrap"><table>
  <thead><tr><th>Name</th><th>Slug</th><th>Courses</th><th>Questions</th><th></th></tr></thead><tbody>
  <?php foreach ($subjects as $s): ?>
    <tr><td><?php echo e($s['name']); ?></td><td><?php echo e($s['slug']); ?></td><td><?php echo (int) $s['courses']; ?></td><td><?php echo (int) $s['questions']; ?></td>
      <td style="white-space:nowrap;"><a href="?edit=<?php echo (int) $s['id']; ?>" class="btn btn-ghost btn-sm">Edit</a>
      <form method="post" style="display:inline;"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int) $s['id']; ?>"><button class="btn btn-ghost btn-sm" onclick="return confirm('Delete this subject?');">Delete</button></form></td></tr>
  <?php endforeach; ?>
  </tbody></table></div></div>
<?php include '../includes/dash-footer.php'; ?>
