<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';

$base = '../';
$user = require_role('admin');

$examId = (int) ($_GET['exam'] ?? 0);
$exams = db_all('SELECT id, title FROM exams ORDER BY id DESC');
$rows = db_all(
    "SELECT r.*, e.title AS exam_title, u.full_name
       FROM results r JOIN exams e ON e.id = r.exam_id JOIN students s ON s.id = r.student_id JOIN users u ON u.id = s.user_id
      " . ($examId ? 'WHERE r.exam_id = ?' : '') . ' ORDER BY r.created_at DESC LIMIT 300',
    $examId ? [$examId] : []
);
$pending = count(pending_cq_answers());

$page_title = 'Exam Results | Admin';
$active_side = 'exam-results';
include '../includes/admin-header.php';
?>
<div class="dash-topbar"><div class="dash-welcome"><h1>Exam Results</h1><p style="margin:0;"><?php echo $pending; ?> written answer(s) waiting for marks — <a href="grading.php">open grading</a></p></div></div>
<form method="get" class="filter-bar"><select name="exam" onchange="this.form.submit()"><option value="">All exams</option><?php foreach ($exams as $x): ?><option value="<?php echo (int) $x['id']; ?>"<?php echo $examId === (int) $x['id'] ? ' selected' : ''; ?>><?php echo e($x['title']); ?></option><?php endforeach; ?></select></form>
<div class="panel" style="padding:0;"><div class="table-wrap"><table>
  <thead><tr><th>Student</th><th>Exam</th><th>Score</th><th>✓ / ✗ / –</th><th>Accuracy</th><th>Rank</th><th>Result</th><th>Date</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?php echo e($r['full_name']); ?></td><td><?php echo e($r['exam_title']); ?></td><td><?php echo e((float) $r['obtained_marks']); ?>/<?php echo e((float) $r['total_marks']); ?></td>
      <td><?php echo (int) $r['correct_count']; ?> / <?php echo (int) $r['wrong_count']; ?> / <?php echo (int) $r['skipped_count']; ?></td><td><?php echo e((float) $r['accuracy_percent']); ?>%</td>
      <td><?php echo $r['rank_position'] ? '#' . (int) $r['rank_position'] : '—'; ?></td>
      <td><span class="status-pill <?php echo $r['pass_status']; ?>"><?php echo $r['pass_status'] === 'pass' ? 'Pass' : 'Fail'; ?></span></td><td><?php echo e(date('d M Y', strtotime($r['created_at']))); ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8" style="text-align:center; color:var(--muted);">No results yet.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php include '../includes/dash-footer.php'; ?>
