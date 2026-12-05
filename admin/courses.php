<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';

$base = '../';
$user = require_role('admin');
$adminId = admin_id_for_user((int) $user['id']);
$error = null;

if (admin_post()) {
    $id = (int) ($_POST['id'] ?? 0);
    $action = (string) ($_POST['action'] ?? 'save');
    if ($action === 'delete') {
        // a course with students, payments or exams must be unpublished, not deleted
        $busy = db_val('SELECT 1 FROM enrollments WHERE course_id = ? LIMIT 1', [$id]) !== null
             || db_val('SELECT 1 FROM payments WHERE course_id = ? LIMIT 1', [$id]) !== null
             || db_val('SELECT 1 FROM exams WHERE course_id = ? LIMIT 1', [$id]) !== null;
        if ($busy) {
            flash('error', 'This course has students, payments or exams. Set it to "unpublished" instead of deleting.');
        } else {
            db_run('DELETE FROM courses WHERE id = ?', [$id]);
            flash('success', 'Course deleted.');
        }
        redirect('admin/courses.php');
    }
    $error = save_course($id > 0 ? $id : null, $_POST, $adminId);
    if ($error === null) {
        $savedId = $id > 0 ? $id : (int) db()->lastInsertId();   // nothing else inserts between save_course() and here
        $thumbError = store_course_thumbnail($savedId, $_FILES['thumbnail'] ?? []);
        if ($thumbError === null) {
            flash('success', 'Course saved.');
            redirect('admin/courses.php');
        }
        $error = 'Course saved, but the thumbnail was not: ' . $thumbError;
    }
}

$editing = isset($_GET['edit']) ? db_one('SELECT * FROM courses WHERE id = ?', [(int) $_GET['edit']]) : null;
$f = ($_SERVER['REQUEST_METHOD'] === 'POST' && $error) ? $_POST : ($editing ?? [
    'title' => '', 'slug' => '', 'category_id' => 1, 'subject_id' => 1, 'short_description' => '', 'description' => '', 'duration_text' => '',
    'price' => '0', 'discount_price' => '', 'has_live' => 0, 'has_recorded' => 1, 'status' => 'draft']);
$cats = db_all('SELECT id, name FROM categories ORDER BY order_no, id');
$subs = db_all('SELECT id, name FROM subjects ORDER BY name');
$rows = db_all(
    "SELECT c.*, cat.name AS level_name, sub.name AS subject_name,
            (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) AS students
       FROM courses c JOIN categories cat ON cat.id = c.category_id JOIN subjects sub ON sub.id = c.subject_id
      ORDER BY c.id DESC"
);

$page_title = 'Courses | Admin';
$active_side = 'courses';
include '../includes/admin-header.php';
?>
<div class="dash-topbar"><div class="dash-welcome"><h1>Courses</h1><p style="margin:0;">Only <strong>published</strong> courses appear on the website. Add chapters, lessons and files under "Lessons".</p></div></div>

<div class="panel">
  <h3><?php echo $editing ? 'Edit course #' . (int) $editing['id'] : 'Add course'; ?></h3>
  <?php if ($error): ?><div class="flash flash-error" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <form method="post" action="courses.php" enctype="multipart/form-data"><?php echo csrf_field(); ?>
    <input type="hidden" name="id" value="<?php echo (int) ($editing['id'] ?? 0); ?>">
    <div class="field"><label>Title</label><input type="text" name="title" maxlength="200" value="<?php echo e($f['title']); ?>" required></div>
    <div class="field-row">
      <div class="field"><label>Level</label><select name="category_id"><?php foreach ($cats as $c): ?><option value="<?php echo (int) $c['id']; ?>"<?php echo (int) $f['category_id'] === (int) $c['id'] ? ' selected' : ''; ?>><?php echo e($c['name']); ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Subject</label><select name="subject_id"><?php foreach ($subs as $s): ?><option value="<?php echo (int) $s['id']; ?>"<?php echo (int) $f['subject_id'] === (int) $s['id'] ? ' selected' : ''; ?>><?php echo e($s['name']); ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field-row">
      <div class="field"><label>Price (৳, 0 = free)</label><input type="number" name="price" min="0" step="0.01" value="<?php echo e($f['price']); ?>" required></div>
      <div class="field"><label>Discount price (৳, optional — must be lower)</label><input type="number" name="discount_price" min="0" step="0.01" value="<?php echo e($f['discount_price']); ?>"></div>
    </div>
    <div class="field-row">
      <div class="field"><label>Duration text (e.g. ৬ মাস)</label><input type="text" name="duration_text" maxlength="50" value="<?php echo e($f['duration_text']); ?>"></div>
      <div class="field"><label>Slug (optional, a-z 0-9 -)</label><input type="text" name="slug" maxlength="100" value="<?php echo e($f['slug']); ?>"></div>
    </div>
    <div class="field"><label>Thumbnail (JPG, PNG or WebP, max 2 MB<?php echo !empty($editing['thumbnail']) ? ' — an image is already set; choose a file to replace it' : ''; ?>)</label>
      <input type="file" name="thumbnail" accept="image/jpeg,image/png,image/webp"></div>
    <div class="field"><label>Short description</label><input type="text" name="short_description" maxlength="255" value="<?php echo e($f['short_description']); ?>"></div>
    <div class="field"><label>Description</label><textarea name="description" rows="5" style="width:100%; border:1.5px solid var(--line); border-radius:10px; padding:10px; font-family:inherit;"><?php echo e($f['description']); ?></textarea></div>
    <div class="field">
      <label><input type="checkbox" name="has_live" value="1"<?php echo !empty($f['has_live']) ? ' checked' : ''; ?>> Has live classes</label>
      <label><input type="checkbox" name="has_recorded" value="1"<?php echo !empty($f['has_recorded']) ? ' checked' : ''; ?>> Has recorded classes</label>
    </div>
    <div class="field"><label>Status</label><select name="status"><?php foreach (['draft', 'published', 'unpublished'] as $st): ?><option value="<?php echo $st; ?>"<?php echo $f['status'] === $st ? ' selected' : ''; ?>><?php echo ucfirst($st); ?></option><?php endforeach; ?></select></div>
    <button class="btn btn-deep">Save course</button> <?php if ($editing): ?><a href="courses.php" class="btn btn-ghost">Cancel</a><?php endif; ?>
  </form>
</div>

<div class="panel" style="padding:0;"><div class="table-wrap"><table>
  <thead><tr><th>Course</th><th>Level / Subject</th><th>Price</th><th>Lessons</th><th>Students</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?php echo e($r['title']); ?></td><td><?php echo e($r['level_name'] . ' • ' . $r['subject_name']); ?></td>
      <td>৳<?php echo e(number_format(effective_price($r['price'], $r['discount_price']), 0)); ?></td>
      <td><?php echo (int) $r['total_classes']; ?></td><td><?php echo (int) $r['students']; ?></td>
      <td><span class="status-pill <?php echo $r['status'] === 'published' ? 'pass' : 'pending'; ?>"><?php echo e($r['status']); ?></span></td>
      <td style="white-space:nowrap;"><a href="lessons.php?course=<?php echo (int) $r['id']; ?>" class="btn btn-deep btn-sm">Lessons</a>
        <a href="?edit=<?php echo (int) $r['id']; ?>" class="btn btn-ghost btn-sm">Edit</a>
        <form method="post" style="display:inline;"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>"><button class="btn btn-ghost btn-sm" onclick="return confirm('Delete this course?');">Delete</button></form></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" style="text-align:center; color:var(--muted);">No courses yet.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php include '../includes/dash-footer.php'; ?>
