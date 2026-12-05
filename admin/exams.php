<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';

$base = '../';
$user = require_role('admin');
$adminId = admin_id_for_user((int) $user['id']);
$error = null;

if (admin_post()) {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'questions') {
        $picked = [];
        foreach ((array) ($_POST['pick'] ?? []) as $qid => $on) {
            $picked[(int) $qid] = $_POST['marks'][$qid] ?? 0;
        }
        $err = set_exam_questions($id, $picked);
        flash($err === null ? 'success' : 'error', $err ?? 'Exam questions saved.');
        redirect('admin/exams.php?questions=' . $id);
    }
    if ($action === 'delete') {
        if (exam_attempt_count($id) > 0) {
            flash('error', 'Students have attempted this exam — set it to "unpublished" instead of deleting.');
        } else {
            db_run('DELETE FROM exam_questions WHERE exam_id = ?', [$id]);
            db_run('DELETE FROM exams WHERE id = ?', [$id]);
            flash('success', 'Exam deleted.');
        }
        redirect('admin/exams.php');
    }
    $error = save_exam($id > 0 ? $id : null, $_POST, $adminId);
    if ($error === null) {
        flash('success', 'Exam saved.');
        redirect('admin/exams.php');
    }
}

$pickExam = isset($_GET['questions']) ? db_one('SELECT * FROM exams WHERE id = ?', [(int) $_GET['questions']]) : null;
$editing  = isset($_GET['edit']) ? db_one('SELECT * FROM exams WHERE id = ?', [(int) $_GET['edit']]) : null;
$page_title = 'Exams | Admin';
$active_side = 'exams';
include '../includes/admin-header.php';

if ($pickExam):
    $locked = exam_attempt_count((int) $pickExam['id']) > 0;
    $chosen = array_column(db_all('SELECT question_id, marks FROM exam_questions WHERE exam_id = ?', [$pickExam['id']]), 'marks', 'question_id');
    $bank = db_all("SELECT q.id, q.question_type, q.question_text, q.marks, q.difficulty, s.name AS subject FROM questions q JOIN subjects s ON s.id = q.subject_id
                     WHERE q.status = 'active' " . ($pickExam['subject_id'] ? 'AND q.subject_id = ' . (int) $pickExam['subject_id'] : '') . ' ORDER BY q.id DESC LIMIT 400');
?>
<div class="dash-topbar"><div class="dash-welcome"><h1>Exam questions</h1><p style="margin:0;"><?php echo e($pickExam['title']); ?> — <a href="exams.php">← all exams</a></p></div></div>
<?php if ($locked): ?><div class="flash flash-info" role="status">Students have attempted this exam, so its questions are locked.</div><?php endif; ?>
<form method="post" action="exams.php?questions=<?php echo (int) $pickExam['id']; ?>"><?php echo csrf_field(); ?>
  <input type="hidden" name="action" value="questions"><input type="hidden" name="id" value="<?php echo (int) $pickExam['id']; ?>">
  <div class="panel" style="padding:0;"><div class="table-wrap"><table>
    <thead><tr><th>Use</th><th>Question</th><th>Type</th><th>Subject</th><th>Marks in this exam</th></tr></thead><tbody>
    <?php foreach ($bank as $q): $on = isset($chosen[$q['id']]); ?>
      <tr><td><input type="checkbox" name="pick[<?php echo (int) $q['id']; ?>]" value="1"<?php echo $on ? ' checked' : ''; ?><?php echo $locked ? ' disabled' : ''; ?> aria-label="Use question <?php echo (int) $q['id']; ?>"></td>
        <td style="max-width:420px;"><?php echo e(mb_strimwidth($q['question_text'], 0, 120, '…')); ?></td><td><?php echo e(strtoupper($q['question_type'])); ?></td><td><?php echo e($q['subject']); ?></td>
        <td><input type="number" name="marks[<?php echo (int) $q['id']; ?>]" min="0.01" max="50" step="0.01" value="<?php echo e($on ? (float) $chosen[$q['id']] : (float) $q['marks']); ?>" style="width:90px;"<?php echo $locked ? ' disabled' : ''; ?>></td></tr>
    <?php endforeach; ?>
    <?php if (!$bank): ?><tr><td colspan="5" style="text-align:center; color:var(--muted);">No active questions for this subject yet.</td></tr><?php endif; ?>
    </tbody></table></div></div>
  <?php if (!$locked): ?><button class="btn btn-deep" style="margin-top:14px;">Save question set</button><?php endif; ?>
</form>
<?php else:
    $courses = db_all('SELECT id, title FROM courses ORDER BY title');
    $subjects = db_all('SELECT id, name FROM subjects ORDER BY name');
    $E = ($_SERVER['REQUEST_METHOD'] === 'POST' && $error) ? $_POST : ($editing ?? ['title' => '', 'exam_type' => 'chapter', 'course_id' => '', 'subject_id' => '', 'duration_minutes' => 30, 'pass_marks' => 0,
        'randomize_questions' => 1, 'randomize_options' => 1, 'start_time' => '', 'end_time' => '', 'is_free' => 0, 'status' => 'draft']);
    $dt = static fn ($v) => $v ? date('Y-m-d\TH:i', strtotime((string) $v)) : '';
    $rows = db_all("SELECT e.*, c.title AS course_title, (SELECT COUNT(*) FROM exam_questions eq WHERE eq.exam_id = e.id) AS qn, (SELECT COUNT(*) FROM attempts a WHERE a.exam_id = e.id) AS attempts
                      FROM exams e LEFT JOIN courses c ON c.id = e.course_id ORDER BY e.id DESC");
?>
<div class="dash-topbar"><div class="dash-welcome"><h1>Exams</h1><p style="margin:0;">Create an exam, then pick its questions. An exam needs questions before it can be published.</p></div></div>
<div class="panel">
  <h3><?php echo $editing ? 'Edit exam #' . (int) $editing['id'] : 'Create exam'; ?></h3>
  <?php if ($error): ?><div class="flash flash-error" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <form method="post" action="exams.php"><?php echo csrf_field(); ?>
    <input type="hidden" name="id" value="<?php echo (int) ($editing['id'] ?? 0); ?>">
    <div class="field"><label>Title</label><input type="text" name="title" maxlength="200" value="<?php echo e($E['title']); ?>" required></div>
    <div class="field-row">
      <div class="field"><label>Type</label><select name="exam_type"><?php foreach (['topic' => 'Topic test', 'chapter' => 'Chapter test', 'weekly' => 'Weekly test', 'monthly' => 'Monthly exam', 'model' => 'Model test', 'full_syllabus' => 'Full syllabus'] as $k => $l): ?><option value="<?php echo $k; ?>"<?php echo $E['exam_type'] === $k ? ' selected' : ''; ?>><?php echo $l; ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Course (blank = standalone)</label><select name="course_id"><option value="">— none —</option><?php foreach ($courses as $c): ?><option value="<?php echo (int) $c['id']; ?>"<?php echo (int) $E['course_id'] === (int) $c['id'] ? ' selected' : ''; ?>><?php echo e($c['title']); ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field-row">
      <div class="field"><label>Subject</label><select name="subject_id"><option value="">— none —</option><?php foreach ($subjects as $s): ?><option value="<?php echo (int) $s['id']; ?>"<?php echo (int) $E['subject_id'] === (int) $s['id'] ? ' selected' : ''; ?>><?php echo e($s['name']); ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Duration (minutes)</label><input type="number" name="duration_minutes" min="1" max="600" value="<?php echo (int) $E['duration_minutes']; ?>"></div>
    </div>
    <div class="field-row">
      <div class="field"><label>Pass marks</label><input type="number" name="pass_marks" min="0" step="0.01" value="<?php echo e($E['pass_marks']); ?>"></div>
      <div class="field"><label>Status</label><select name="status"><?php foreach (['draft', 'published', 'unpublished'] as $st): ?><option value="<?php echo $st; ?>"<?php echo $E['status'] === $st ? ' selected' : ''; ?>><?php echo ucfirst($st); ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field-row">
      <div class="field"><label>Opens (optional)</label><input type="datetime-local" name="start_time" value="<?php echo e($dt($E['start_time'])); ?>"></div>
      <div class="field"><label>Closes (optional)</label><input type="datetime-local" name="end_time" value="<?php echo e($dt($E['end_time'])); ?>"></div>
    </div>
    <div class="field">
      <label><input type="checkbox" name="randomize_questions" value="1"<?php echo !empty($E['randomize_questions']) ? ' checked' : ''; ?>> Randomise question order</label>
      <label><input type="checkbox" name="randomize_options" value="1"<?php echo !empty($E['randomize_options']) ? ' checked' : ''; ?>> Randomise options</label>
      <label><input type="checkbox" name="is_free" value="1"<?php echo !empty($E['is_free']) ? ' checked' : ''; ?>> Free for everyone</label>
    </div>
    <button class="btn btn-deep">Save exam</button> <?php if ($editing): ?><a href="exams.php" class="btn btn-ghost">Cancel</a><?php endif; ?>
  </form>
</div>
<div class="panel" style="padding:0;"><div class="table-wrap"><table>
  <thead><tr><th>Exam</th><th>Course</th><th>Questions</th><th>Marks</th><th>Attempts</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?php echo e($r['title']); ?></td><td><?php echo e($r['course_title'] ?? 'Standalone'); ?></td><td><?php echo (int) $r['qn']; ?></td><td><?php echo e((float) $r['total_marks']); ?> (pass <?php echo e((float) $r['pass_marks']); ?>)</td><td><?php echo (int) $r['attempts']; ?></td>
      <td><span class="status-pill <?php echo $r['status'] === 'published' ? 'pass' : 'pending'; ?>"><?php echo e($r['status']); ?></span></td>
      <td style="white-space:nowrap;"><a href="?questions=<?php echo (int) $r['id']; ?>" class="btn btn-deep btn-sm">Questions</a>
        <a href="?edit=<?php echo (int) $r['id']; ?>" class="btn btn-ghost btn-sm">Edit</a>
        <form method="post" style="display:inline;"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>"><button class="btn btn-ghost btn-sm" onclick="return confirm('Delete exam?');">Delete</button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" style="text-align:center; color:var(--muted);">No exams yet.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php endif; ?>
<?php include '../includes/dash-footer.php'; ?>
