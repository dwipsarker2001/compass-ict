<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';

$base = '../';
$user = require_role('admin');

$course = db_one('SELECT id, title, slug FROM courses WHERE id = ?', [(int) ($_GET['course'] ?? 0)]);
if ($course === null) {
    flash('error', 'Choose a course first.');
    redirect('admin/courses.php');
}
$cid = (int) $course['id'];
$here = 'admin/lessons.php?course=' . $cid;
$error = null;

if (admin_post()) {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    switch ($action) {
        case 'chapter':
            $error = save_chapter($cid, $id > 0 ? $id : null, $_POST);
            break;
        case 'delete_chapter':   // lessons keep existing, just lose their chapter (FK is ON DELETE SET NULL)
            db_run('DELETE FROM chapters WHERE id = ? AND course_id = ?', [$id, $cid]);
            flash('success', 'Chapter deleted.');
            redirect($here);
        case 'topic':
            $error = save_topic($cid, $_POST);
            break;
        case 'lesson':
            $error = save_lesson($cid, $id > 0 ? $id : null, $_POST);
            break;
        case 'delete_lesson':
            db_run('DELETE FROM lessons WHERE id = ? AND course_id = ?', [$id, $cid]);
            refresh_course_counts($cid);
            flash('success', 'Lesson deleted.');
            redirect($here);
        case 'material':
            $error = store_material($cid, (int) ($_POST['lesson_id'] ?? 0) ?: null, (string) ($_POST['title'] ?? ''), $_FILES['file'] ?? []);
            break;
        case 'delete_material':
            delete_material($id, $cid);
            flash('success', 'Material deleted.');
            redirect($here);
    }
    if ($error === null && $action !== '') {
        flash('success', 'Saved.');
        redirect($here);
    }
}

$chapters  = db_all('SELECT * FROM chapters WHERE course_id = ? ORDER BY order_no, id', [$cid]);
$topics    = db_all('SELECT t.* FROM topics t JOIN chapters c ON c.id = t.chapter_id WHERE c.course_id = ? ORDER BY t.order_no, t.id', [$cid]);
$lessons   = db_all('SELECT l.*, c.title AS chapter_title FROM lessons l LEFT JOIN chapters c ON c.id = l.chapter_id WHERE l.course_id = ? ORDER BY l.order_no, l.id', [$cid]);
$materials = db_all('SELECT m.*, l.title AS lesson_title FROM materials m LEFT JOIN lessons l ON l.id = m.lesson_id WHERE m.course_id = ? ORDER BY m.id DESC', [$cid]);
$editLesson = isset($_GET['edit']) ? db_one('SELECT * FROM lessons WHERE id = ? AND course_id = ?', [(int) $_GET['edit'], $cid]) : null;
$L = ($_SERVER['REQUEST_METHOD'] === 'POST' && $error && ($_POST['action'] ?? '') === 'lesson') ? $_POST
   : ($editLesson ?? ['title' => '', 'type' => 'recorded', 'video_url' => '', 'chapter_id' => '', 'topic_id' => '', 'duration_minutes' => 30, 'order_no' => count($lessons) + 1, 'is_free_preview' => 0]);

$page_title = 'Lessons | Admin';
$active_side = 'lessons';
include '../includes/admin-header.php';
?>
<div class="dash-topbar"><div class="dash-welcome"><h1>Lessons &amp; Materials</h1><p style="margin:0;"><?php echo e($course['title']); ?> — <a href="courses.php">← all courses</a></p></div></div>
<?php if ($error): ?><div class="flash flash-error" role="alert"><?php echo e($error); ?></div><?php endif; ?>

<div class="dash-grid">
  <div class="panel">
    <h3>Chapters</h3>
    <?php foreach ($chapters as $c): ?>
      <div style="display:flex; justify-content:space-between; gap:8px; padding:6px 0; border-bottom:1px solid var(--line);"><span><?php echo (int) $c['order_no']; ?>. <?php echo e($c['title']); ?></span>
        <form method="post"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete_chapter"><input type="hidden" name="id" value="<?php echo (int) $c['id']; ?>"><button class="btn btn-ghost btn-sm" onclick="return confirm('Delete chapter? Its lessons are kept.');">✕</button></form></div>
    <?php endforeach; ?>
    <form method="post" style="margin-top:12px;"><?php echo csrf_field(); ?><input type="hidden" name="action" value="chapter">
      <div class="field"><input type="text" name="title" maxlength="200" placeholder="New chapter title" required></div>
      <div class="field"><input type="number" name="order_no" min="0" value="<?php echo count($chapters) + 1; ?>" aria-label="Order"></div>
      <button class="btn btn-deep btn-sm">Add chapter</button></form>
  </div>
  <div class="panel">
    <h3>Add topic</h3>
    <form method="post"><?php echo csrf_field(); ?><input type="hidden" name="action" value="topic">
      <div class="field"><select name="chapter_id" required><option value="">Chapter…</option><?php foreach ($chapters as $c): ?><option value="<?php echo (int) $c['id']; ?>"><?php echo e($c['title']); ?></option><?php endforeach; ?></select></div>
      <div class="field"><input type="text" name="title" maxlength="200" placeholder="Topic title" required></div>
      <button class="btn btn-deep btn-sm">Add topic</button></form>
    <p style="font-size:.8rem; color:var(--muted); margin-top:10px;"><?php echo count($topics); ?> topic(s) so far.</p>
  </div>
</div>

<div class="panel">
  <h3><?php echo $editLesson ? 'Edit lesson #' . (int) $editLesson['id'] : 'Add lesson'; ?></h3>
  <form method="post" action="lessons.php?course=<?php echo $cid; ?>"><?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="lesson"><input type="hidden" name="id" value="<?php echo (int) ($editLesson['id'] ?? 0); ?>">
    <div class="field"><label>Title</label><input type="text" name="title" maxlength="200" value="<?php echo e($L['title']); ?>" required></div>
    <div class="field-row">
      <div class="field"><label>Type</label><select name="type"><option value="recorded"<?php echo $L['type'] === 'recorded' ? ' selected' : ''; ?>>Recorded</option><option value="live"<?php echo $L['type'] === 'live' ? ' selected' : ''; ?>>Live</option></select></div>
      <div class="field"><label>Duration (minutes)</label><input type="number" name="duration_minutes" min="0" max="1000" value="<?php echo (int) $L['duration_minutes']; ?>"></div>
    </div>
    <div class="field-row">
      <div class="field"><label>Chapter</label><select name="chapter_id"><option value="">— none —</option><?php foreach ($chapters as $c): ?><option value="<?php echo (int) $c['id']; ?>"<?php echo (int) $L['chapter_id'] === (int) $c['id'] ? ' selected' : ''; ?>><?php echo e($c['title']); ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Topic (must belong to the chapter)</label><select name="topic_id"><option value="">— none —</option><?php foreach ($topics as $t): ?><option value="<?php echo (int) $t['id']; ?>"<?php echo (int) $L['topic_id'] === (int) $t['id'] ? ' selected' : ''; ?>><?php echo e($t['title']); ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field"><label>Video URL (YouTube embed or Vimeo player link)</label><input type="text" name="video_url" maxlength="255" value="<?php echo e($L['video_url']); ?>" placeholder="https://www.youtube.com/embed/VIDEO_ID"></div>
    <div class="field-row">
      <div class="field"><label>Order</label><input type="number" name="order_no" min="0" value="<?php echo (int) $L['order_no']; ?>"></div>
      <div class="field"><label><input type="checkbox" name="is_free_preview" value="1"<?php echo !empty($L['is_free_preview']) ? ' checked' : ''; ?>> Free preview (visible without enrolling)</label></div>
    </div>
    <button class="btn btn-deep">Save lesson</button> <?php if ($editLesson): ?><a href="lessons.php?course=<?php echo $cid; ?>" class="btn btn-ghost">Cancel</a><?php endif; ?>
  </form>
</div>

<div class="panel" style="padding:0;"><div class="table-wrap"><table>
  <thead><tr><th>#</th><th>Lesson</th><th>Chapter</th><th>Type</th><th>Min</th><th>Video</th><th></th></tr></thead><tbody>
  <?php foreach ($lessons as $l): ?>
    <tr><td><?php echo (int) $l['order_no']; ?></td><td><?php echo e($l['title']); ?><?php if ($l['is_free_preview']): ?> <span class="badge badge-blue">free</span><?php endif; ?></td>
      <td><?php echo e($l['chapter_title'] ?? '—'); ?></td><td><?php echo e($l['type']); ?></td><td><?php echo (int) $l['duration_minutes']; ?></td>
      <td><?php echo $l['video_url'] ? '✓' : '—'; ?></td>
      <td style="white-space:nowrap;"><a href="?course=<?php echo $cid; ?>&edit=<?php echo (int) $l['id']; ?>" class="btn btn-ghost btn-sm">Edit</a>
        <form method="post" style="display:inline;"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete_lesson"><input type="hidden" name="id" value="<?php echo (int) $l['id']; ?>"><button class="btn btn-ghost btn-sm" onclick="return confirm('Delete lesson?');">Delete</button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$lessons): ?><tr><td colspan="7" style="text-align:center; color:var(--muted);">No lessons yet.</td></tr><?php endif; ?>
  </tbody></table></div></div>

<div class="panel">
  <h3>Study materials (PDF, Word, PowerPoint, JPG/PNG — max 10 MB)</h3>
  <form method="post" action="lessons.php?course=<?php echo $cid; ?>" enctype="multipart/form-data"><?php echo csrf_field(); ?><input type="hidden" name="action" value="material">
    <div class="field-row">
      <div class="field"><label>Title</label><input type="text" name="title" maxlength="200" required></div>
      <div class="field"><label>Attach to lesson (optional)</label><select name="lesson_id"><option value="">Whole course</option><?php foreach ($lessons as $l): ?><option value="<?php echo (int) $l['id']; ?>"><?php echo e($l['title']); ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field"><label>File</label><input type="file" name="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png" required></div>
    <button class="btn btn-deep btn-sm">Upload</button>
  </form>
  <?php foreach ($materials as $m): ?>
    <div style="display:flex; justify-content:space-between; gap:10px; padding:8px 0; border-top:1px solid var(--line); margin-top:8px;">
      <span><?php echo e($m['title']); ?> <small style="color:var(--muted);">(<?php echo e(strtoupper((string) $m['file_type'])); ?>, <?php echo (int) $m['file_size_kb']; ?> KB<?php echo $m['lesson_title'] ? ' • ' . e($m['lesson_title']) : ''; ?>)</small></span>
      <form method="post"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete_material"><input type="hidden" name="id" value="<?php echo (int) $m['id']; ?>"><button class="btn btn-ghost btn-sm" onclick="return confirm('Delete file?');">Delete</button></form>
    </div>
  <?php endforeach; ?>
</div>
<?php include '../includes/dash-footer.php'; ?>
