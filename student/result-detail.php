<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/exams.php';

$base = '../';
$user = require_role('student');

$attemptId = (int) ($_GET['attempt'] ?? 0);
$result = $attemptId > 0 ? get_result_by_attempt($attemptId, (int) $user['student_id']) : null;

if ($result === null) {
    flash('error', 'এই ফলাফলটি খুঁজে পাওয়া যায়নি।');
    redirect('student/results.php');
}

$page_title  = $result['exam_title'] . ' — ফলাফল | Compass ICT';
$active_side = 'results';
$review      = get_attempt_review($attemptId, (int) $user['student_id']);
$pct         = (float) $result['total_marks'] > 0 ? round(((float) $result['obtained_marks'] / (float) $result['total_marks']) * 100) : 0;

include '../includes/student-header.php';
?>

<div class="dash-topbar">
  <div class="dash-welcome bn"><h1><?php echo e($result['exam_title']); ?></h1></div>
  <a href="results.php" class="btn btn-ghost bn btn-sm">← সকল ফলাফল</a>
</div>

<div class="result-hero bn">
  <div class="score-ring" style="background:conic-gradient(#fff 0% <?php echo $pct; ?>%, rgba(255,255,255,.25) <?php echo $pct; ?>% 100%);">
    <span><?php echo $pct; ?>%</span>
  </div>
  <div class="result-stat-grid">
    <div><strong><?php echo e((float) $result['obtained_marks']); ?>/<?php echo e((float) $result['total_marks']); ?></strong><span>স্কোর</span></div>
    <div><strong><?php echo (int) $result['correct_count']; ?></strong><span>সঠিক উত্তর</span></div>
    <div><strong><?php echo (int) $result['wrong_count']; ?></strong><span>ভুল উত্তর</span></div>
    <div><strong><?php echo (int) $result['skipped_count']; ?></strong><span>বাদ দেওয়া</span></div>
    <div><strong><?php echo e((float) $result['accuracy_percent']); ?>%</strong><span>নির্ভুলতা</span></div>
    <div><strong><?php echo $result['rank_position'] ? '#' . (int) $result['rank_position'] : '—'; ?></strong><span>র‍্যাংক</span></div>
    <div><strong><?php echo $result['pass_status'] === 'pass' ? 'পাস' : 'ফেল'; ?></strong><span>ফলাফল</span></div>
    <div><strong><?php echo gmdate('i:s', (int) $result['time_taken_seconds']); ?></strong><span>সময় নিয়েছেন</span></div>
  </div>
</div>

<div class="panel-head bn" style="margin-bottom:14px;"><h3>বিস্তারিত সমাধান</h3></div>

<?php foreach ($review as $i => $q): $ans = $q['answer']; ?>
<div class="review-q bn">
  <div class="q-meta"><?php echo $i + 1; ?> নং প্রশ্ন • <?php echo e((float) $q['exam_marks']); ?> নম্বর • <?php echo e((float) ($ans['marks_obtained'] ?? 0)); ?> প্রাপ্ত</div>
  <h4 style="font-weight:700; margin:0 0 14px;"><?php echo nl2br(e($q['question_text'])); ?></h4>

  <?php if ($q['question_type'] === 'mcq'): ?>
    <?php foreach ($q['options'] as $opt):
      $isSelected = $ans && (int) $ans['selected_option_id'] === (int) $opt['id'];
      $isCorrectOpt = (int) $opt['is_correct'] === 1;
      $cls = $isCorrectOpt ? 'correct-ans' : ($isSelected ? 'wrong-ans' : '');
    ?>
    <div class="q-opt <?php echo $cls; ?>">
      <strong><?php echo e($opt['option_label']); ?>.</strong> <?php echo e($opt['option_text']); ?>
      <?php if ($isSelected): ?><span style="float:right; font-size:.78rem; color:var(--muted);">আপনার উত্তর</span><?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php if (!$ans || $ans['selected_option_id'] === null): ?><p style="color:var(--muted); font-size:.85rem; margin-top:8px;">আপনি এই প্রশ্নের উত্তর দেননি।</p><?php endif; ?>
  <?php else: ?>
    <div style="background:var(--bg-light); border-radius:10px; padding:14px; margin-bottom:10px;">
      <strong style="display:block; margin-bottom:6px; font-size:.82rem; color:var(--muted);">আপনার উত্তর:</strong>
      <?php echo $ans && $ans['answer_text'] ? nl2br(e($ans['answer_text'])) : '<em style="color:var(--muted);">উত্তর দেওয়া হয়নি</em>'; ?>
    </div>
    <?php if ($ans && $ans['is_correct'] !== null): ?>
      <p style="font-size:.85rem; color:#128A4F; font-weight:700;">✔ শিক্ষক মূল্যায়ন করেছেন: <?php echo e((float) $ans['marks_obtained']); ?>/<?php echo e((float) $q['exam_marks']); ?> নম্বর</p>
    <?php elseif ($ans && $ans['answer_text']): ?>
      <p style="font-size:.8rem; color:var(--orange); font-weight:600;">✎ এই উত্তরটি শিক্ষক কর্তৃক ম্যানুয়ালি মূল্যায়ন করা হবে।</p>
    <?php endif; ?>
  <?php endif; ?>

  <?php if ($q['explanation']): ?>
  <div style="margin-top:10px; padding-top:10px; border-top:1px dashed var(--line); font-size:.88rem; color:var(--muted);">
    <strong style="color:var(--dark);">ব্যাখ্যা:</strong> <?php echo nl2br(e($q['explanation'])); ?>
  </div>
  <?php endif; ?>
</div>
<?php endforeach; ?>

<?php include '../includes/dash-footer.php'; ?>
