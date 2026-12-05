<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';

$base = '../';
$user = require_role('admin');
$adminId = admin_id_for_user((int) $user['id']);

// Sample CSV download (sent before any HTML)
if (isset($_GET['sample'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="questions-sample.csv"');
    echo "\xEF\xBB\xBF" . "question_type,subject,question,option_a,option_b,option_c,option_d,correct,explanation,difficulty,marks,chapter_id,topic_id\n"
       . "mcq,ict,\"HTML এর পূর্ণরূপ কী?\",Hyper Text Markup Language,High Text Machine Language,Hyper Tool Multi Language,Home Text Markup Language,A,HTML = Hyper Text Markup Language,easy,1,,\n"
       . "cq,ict,\"বাইনারি সংখ্যা পদ্ধতি ব্যাখ্যা করো।\",,,,,,,medium,5,,\n";
    exit;
}

// CSV export (same columns as the import, so an exported file can be re-imported). Honours the current filters.
if (isset($_GET['export'])) {
    $ew = '1=1'; $ep = [];
    if (!empty($_GET['subject'])) { $ew .= ' AND q.subject_id = ?'; $ep[] = (int) $_GET['subject']; }
    if (in_array($_GET['type'] ?? '', ['mcq', 'cq'], true)) { $ew .= ' AND q.question_type = ?'; $ep[] = $_GET['type']; }
    if (trim((string) ($_GET['q'] ?? '')) !== '') { $ew .= ' AND q.question_text LIKE ?'; $ep[] = '%' . trim((string) $_GET['q']) . '%'; }
    $qs = db_all("SELECT q.*, s.slug AS subject_slug FROM questions q JOIN subjects s ON s.id = q.subject_id WHERE $ew ORDER BY q.id LIMIT 5000", $ep);
    $opts = [];
    if ($qs) {
        $idList = implode(',', array_map('intval', array_column($qs, 'id')));   // integers only
        foreach (db_all("SELECT question_id, option_label, option_text, is_correct FROM question_options WHERE question_id IN ($idList) ORDER BY order_no") as $o) {
            $opts[(int) $o['question_id']][$o['option_label']] = $o;
        }
    }
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="questions-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");   // UTF-8 BOM so Excel shows Bangla correctly
    fputcsv($out, ['question_type', 'subject', 'question', 'option_a', 'option_b', 'option_c', 'option_d', 'correct', 'explanation', 'difficulty', 'marks', 'chapter_id', 'topic_id']);
    foreach ($qs as $r) {
        $o = $opts[(int) $r['id']] ?? [];
        $correct = '';
        foreach ($o as $L => $row) { if ($row['is_correct']) { $correct = $L; } }
        fputcsv($out, [$r['question_type'], $r['subject_slug'], csv_safe($r['question_text']),
            csv_safe($o['A']['option_text'] ?? ''), csv_safe($o['B']['option_text'] ?? ''), csv_safe($o['C']['option_text'] ?? ''), csv_safe($o['D']['option_text'] ?? ''),
            $correct, csv_safe($r['explanation']), $r['difficulty'], (float) $r['marks'], $r['chapter_id'], $r['topic_id']]);
    }
    fclose($out);
    exit;
}

$error = null;
$importReport = null;
if (admin_post()) {
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    if ($action === 'delete') {
        flash('success', delete_or_deactivate_question($id));
        redirect('admin/questions.php');
    }
    if ($action === 'import') {
        $importReport = import_questions_csv($_FILES['csv'] ?? [], $adminId);
        if ($importReport['imported'] > 0) {
            flash('success', $importReport['imported'] . ' question(s) imported.' . ($importReport['errors'] ? ' Some rows were skipped — see below.' : ''));
        }
    } else {
        $error = save_question($id > 0 ? $id : null, $_POST, $adminId);
        if ($error === null) {
            flash('success', 'Question saved.');
            redirect('admin/questions.php');
        }
    }
}

$fSubject = (int) ($_GET['subject'] ?? 0);
$fType = in_array($_GET['type'] ?? '', ['mcq', 'cq'], true) ? $_GET['type'] : '';
$fSearch = trim((string) ($_GET['q'] ?? ''));
$where = '1=1'; $params = [];
if ($fSubject) { $where .= ' AND q.subject_id = ?'; $params[] = $fSubject; }
if ($fType)    { $where .= ' AND q.question_type = ?'; $params[] = $fType; }
if ($fSearch !== '') { $where .= ' AND q.question_text LIKE ?'; $params[] = '%' . $fSearch . '%'; }
$rows = db_all("SELECT q.*, s.name AS subject_name FROM questions q JOIN subjects s ON s.id = q.subject_id WHERE $where ORDER BY q.id DESC LIMIT 100", $params);

$subjects = db_all('SELECT id, name FROM subjects ORDER BY name');
$chapters = db_all('SELECT ch.id, ch.title, c.title AS course FROM chapters ch JOIN courses c ON c.id = ch.course_id ORDER BY c.id, ch.order_no');
$topics   = db_all('SELECT id, chapter_id, title FROM topics ORDER BY chapter_id, order_no');
$editing  = isset($_GET['edit']) ? db_one('SELECT * FROM questions WHERE id = ?', [(int) $_GET['edit']]) : null;
$opts = []; $correct = '';
if ($editing) {
    foreach (db_all('SELECT * FROM question_options WHERE question_id = ? ORDER BY order_no', [$editing['id']]) as $o) {
        $opts[strtolower($o['option_label'])] = $o['option_text'];
        if ($o['is_correct']) { $correct = $o['option_label']; }
    }
}
$Q = ($_SERVER['REQUEST_METHOD'] === 'POST' && $error) ? $_POST : ($editing ? array_merge($editing, ['option_a' => $opts['a'] ?? '', 'option_b' => $opts['b'] ?? '', 'option_c' => $opts['c'] ?? '', 'option_d' => $opts['d'] ?? '', 'correct' => $correct])
   : ['question_type' => 'mcq', 'subject_id' => 1, 'chapter_id' => '', 'topic_id' => '', 'question_text' => '', 'explanation' => '', 'difficulty' => 'medium', 'marks' => '1', 'status' => 'active', 'option_a' => '', 'option_b' => '', 'option_c' => '', 'option_d' => '', 'correct' => 'A']);

$page_title = 'Question Bank | Admin';
$active_side = 'questions';
include '../includes/admin-header.php';
?>
<div class="dash-topbar"><div class="dash-welcome"><h1>Question Bank</h1><p style="margin:0;">Questions can be reused in many exams. Used questions are deactivated, not deleted, to protect students' results.</p></div></div>

<div class="panel">
  <h3><?php echo $editing ? 'Edit question #' . (int) $editing['id'] : 'Add question'; ?></h3>
  <?php if ($error): ?><div class="flash flash-error" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <form method="post" action="questions.php"><?php echo csrf_field(); ?>
    <input type="hidden" name="id" value="<?php echo (int) ($editing['id'] ?? 0); ?>">
    <div class="field-row">
      <div class="field"><label>Type</label><select name="question_type"><option value="mcq"<?php echo $Q['question_type'] === 'mcq' ? ' selected' : ''; ?>>MCQ</option><option value="cq"<?php echo $Q['question_type'] === 'cq' ? ' selected' : ''; ?>>CQ (written)</option></select></div>
      <div class="field"><label>Subject</label><select name="subject_id"><?php foreach ($subjects as $s): ?><option value="<?php echo (int) $s['id']; ?>"<?php echo (int) $Q['subject_id'] === (int) $s['id'] ? ' selected' : ''; ?>><?php echo e($s['name']); ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field-row">
      <div class="field"><label>Chapter</label><select name="chapter_id"><option value="">— none —</option><?php foreach ($chapters as $c): ?><option value="<?php echo (int) $c['id']; ?>"<?php echo (int) $Q['chapter_id'] === (int) $c['id'] ? ' selected' : ''; ?>><?php echo e($c['course'] . ' › ' . $c['title']); ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Topic (of that chapter)</label><select name="topic_id"><option value="">— none —</option><?php foreach ($topics as $t): ?><option value="<?php echo (int) $t['id']; ?>"<?php echo (int) $Q['topic_id'] === (int) $t['id'] ? ' selected' : ''; ?>>#<?php echo (int) $t['chapter_id']; ?> › <?php echo e($t['title']); ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field"><label>Question</label><textarea name="question_text" rows="3" required style="width:100%; border:1.5px solid var(--line); border-radius:10px; padding:10px; font-family:inherit;"><?php echo e($Q['question_text']); ?></textarea></div>
    <div class="field-row">
      <?php foreach (['a', 'b', 'c', 'd'] as $L): ?>
      <div class="field"><label>Option <?php echo strtoupper($L); ?> <small>(MCQ only)</small></label><input type="text" name="option_<?php echo $L; ?>" maxlength="500" value="<?php echo e($Q['option_' . $L] ?? ''); ?>"></div>
      <?php endforeach; ?>
    </div>
    <div class="field-row">
      <div class="field"><label>Correct option</label><select name="correct"><?php foreach (['A', 'B', 'C', 'D'] as $L): ?><option<?php echo strtoupper((string) ($Q['correct'] ?? '')) === $L ? ' selected' : ''; ?>><?php echo $L; ?></option><?php endforeach; ?></select></div>
      <div class="field"><label>Difficulty</label><select name="difficulty"><?php foreach (['easy', 'medium', 'hard'] as $d): ?><option value="<?php echo $d; ?>"<?php echo $Q['difficulty'] === $d ? ' selected' : ''; ?>><?php echo ucfirst($d); ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field-row">
      <div class="field"><label>Default marks</label><input type="number" name="marks" min="0.01" max="50" step="0.01" value="<?php echo e($Q['marks']); ?>"></div>
      <div class="field"><label>Status</label><select name="status"><option value="active"<?php echo $Q['status'] === 'active' ? ' selected' : ''; ?>>Active</option><option value="inactive"<?php echo $Q['status'] === 'inactive' ? ' selected' : ''; ?>>Inactive</option></select></div>
    </div>
    <div class="field"><label>Explanation / model answer</label><textarea name="explanation" rows="3" style="width:100%; border:1.5px solid var(--line); border-radius:10px; padding:10px; font-family:inherit;"><?php echo e($Q['explanation']); ?></textarea></div>
    <button class="btn btn-deep">Save question</button> <?php if ($editing): ?><a href="questions.php" class="btn btn-ghost">Cancel</a><?php endif; ?>
  </form>
</div>

<div class="panel">
  <h3>Import from CSV</h3>
  <p style="font-size:.88rem; color:var(--muted);">Columns: question_type, subject (ict/english/bangla), question, option_a–d, correct (A–D), explanation, difficulty, marks, chapter_id, topic_id. Max 1 MB / 2000 rows. <a href="?sample=1">Download a sample</a>. <a href="?export=1&amp;<?php echo e(http_build_query(array_filter(['subject' => $_GET['subject'] ?? '', 'type' => $_GET['type'] ?? '', 'q' => $_GET['q'] ?? '']))); ?>">Export questions (CSV, current filters)</a>.</p>
  <form method="post" action="questions.php" enctype="multipart/form-data"><?php echo csrf_field(); ?><input type="hidden" name="action" value="import">
    <input type="file" name="csv" accept=".csv,text/csv" required> <button class="btn btn-deep btn-sm">Import</button></form>
  <?php if ($importReport && $importReport['errors']): ?>
    <div class="flash flash-error" role="alert" style="margin-top:12px;"><strong><?php echo (int) $importReport['imported']; ?> imported. Skipped:</strong><ul><?php foreach (array_slice($importReport['errors'], 0, 30) as $er): ?><li><?php echo e($er); ?></li><?php endforeach; ?></ul></div>
  <?php endif; ?>
</div>

<form method="get" class="filter-bar">
  <input type="text" name="q" class="grow" placeholder="Search question text" value="<?php echo e($fSearch); ?>">
  <select name="subject"><option value="">All subjects</option><?php foreach ($subjects as $s): ?><option value="<?php echo (int) $s['id']; ?>"<?php echo $fSubject === (int) $s['id'] ? ' selected' : ''; ?>><?php echo e($s['name']); ?></option><?php endforeach; ?></select>
  <select name="type"><option value="">MCQ + CQ</option><option value="mcq"<?php echo $fType === 'mcq' ? ' selected' : ''; ?>>MCQ</option><option value="cq"<?php echo $fType === 'cq' ? ' selected' : ''; ?>>CQ</option></select>
  <button class="btn btn-deep btn-sm">Filter</button>
</form>
<div class="panel" style="padding:0;"><div class="table-wrap"><table>
  <thead><tr><th>#</th><th>Question</th><th>Type</th><th>Subject</th><th>Level</th><th>Marks</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?php echo (int) $r['id']; ?></td><td style="max-width:380px;"><?php echo e(mb_strimwidth($r['question_text'], 0, 110, '…')); ?></td>
      <td><?php echo e(strtoupper($r['question_type'])); ?></td><td><?php echo e($r['subject_name']); ?></td><td><?php echo e($r['difficulty']); ?></td><td><?php echo e((float) $r['marks']); ?></td>
      <td><span class="status-pill <?php echo $r['status'] === 'active' ? 'pass' : 'pending'; ?>"><?php echo e($r['status']); ?></span></td>
      <td style="white-space:nowrap;"><a href="?edit=<?php echo (int) $r['id']; ?>" class="btn btn-ghost btn-sm">Edit</a>
        <form method="post" style="display:inline;"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>"><button class="btn btn-ghost btn-sm" onclick="return confirm('Delete (or deactivate if used)?');">Delete</button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8" style="text-align:center; color:var(--muted);">No questions match.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php include '../includes/dash-footer.php'; ?>
