<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';

$base = '../';
$user = require_role('admin');

if (admin_post()) {
    $err = grade_cq_answer((int) ($_POST['answer_id'] ?? 0), is_numeric($_POST['marks'] ?? null) ? (float) $_POST['marks'] : -1.0);
    flash($err === null ? 'success' : 'error', $err ?? 'Marks saved — the student\'s result and rank were updated.');
    redirect('admin/grading.php');
}
$rows = pending_cq_answers();

$page_title = 'CQ Grading | Admin';
$active_side = 'exam-results';
include '../includes/admin-header.php';
?>
<div class="dash-topbar"><div class="dash-welcome"><h1>Grade written answers</h1><p style="margin:0;">Oldest first. Saving marks updates the student's score, pass/fail and the exam's ranks, and notifies the student.</p></div></div>
<?php foreach ($rows as $r): ?>
<div class="panel">
  <div style="font-size:.82rem; color:var(--muted);"><?php echo e($r['full_name']); ?> • <?php echo e($r['exam_title']); ?> • max <?php echo e((float) $r['max_marks']); ?> marks</div>
  <p style="font-weight:700; margin:8px 0;"><?php echo nl2br(e($r['question_text'])); ?></p>
  <div style="background:var(--bg-light); border-radius:10px; padding:12px; margin-bottom:10px;"><strong style="font-size:.8rem; color:var(--muted);">Student's answer</strong><br><?php echo nl2br(e($r['answer_text'])); ?></div>
  <?php if ($r['explanation']): ?><details style="margin-bottom:10px;"><summary>Model answer</summary><?php echo nl2br(e($r['explanation'])); ?></details><?php endif; ?>
  <form method="post" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;"><?php echo csrf_field(); ?>
    <input type="hidden" name="answer_id" value="<?php echo (int) $r['id']; ?>">
    <label>Marks (0–<?php echo e((float) $r['max_marks']); ?>) <input type="number" name="marks" min="0" max="<?php echo e((float) $r['max_marks']); ?>" step="0.25" required style="width:100px;"></label>
    <button class="btn btn-deep btn-sm">Save marks</button>
  </form>
</div>
<?php endforeach; ?>
<?php if (!$rows): ?><div class="panel" style="text-align:center; color:var(--muted);">Nothing to grade right now.</div><?php endif; ?>
<?php include '../includes/dash-footer.php'; ?>
