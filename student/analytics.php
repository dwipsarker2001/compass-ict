<?php
require_once __DIR__ . '/../includes/exams.php';

$base = '../';
$page_title = 'পারফরম্যান্স অ্যানালিটিক্স | Compass ICT';
$active_side = 'analytics';
include '../includes/student-header.php';   // enforces student role, sets $user

$sid = (int) $user['student_id'];
$stats   = student_exam_stats($sid);
$trend   = score_trend_series($sid, 10);
$subject = subject_performance($sid);
$chapter = chapter_performance($sid, 8);
$split   = answer_split_totals($sid);
$history = exam_history_with_comparison($sid);
$diff    = difficulty_performance($sid);
$types   = exam_type_performance($sid);
$weak    = weak_topics($sid);
$timeUsed = average_time_used_percent($sid);
$diffLabels = ['easy' => 'সহজ', 'medium' => 'মধ্যম', 'hard' => 'কঠিন'];
$typeLabels = ['topic' => 'টপিক টেস্ট', 'chapter' => 'চ্যাপ্টার টেস্ট', 'weekly' => 'সাপ্তাহিক', 'monthly' => 'মাসিক', 'model' => 'মডেল টেস্ট', 'full_syllabus' => 'ফুল সিলেবাস'];

$chartData = [
    'trend'   => ['labels' => array_map(static fn ($r) => $r['title'], $trend), 'data' => array_map(static fn ($r) => (float) $r['pct'], $trend)],
    'subject' => ['labels' => array_map(static fn ($r) => $r['subject'], $subject), 'data' => array_map(static fn ($r) => (float) $r['pct'], $subject)],
    'chapter' => ['labels' => array_map(static fn ($r) => $r['chapter'], $chapter), 'data' => array_map(static fn ($r) => (float) $r['pct'], $chapter)],
    'difficulty' => ['labels' => array_map(static fn ($r) => $diffLabels[$r['difficulty']] ?? $r['difficulty'], $diff), 'data' => array_map(static fn ($r) => (float) $r['pct'], $diff)],
    'split'   => ['সঠিক' => $split['correct'], 'ভুল' => $split['wrong'], 'বাদ' => $split['skipped']],
];
?>

<div class="dash-topbar">
  <div class="dash-welcome bn"><h1>পারফরম্যান্স অ্যানালিটিক্স</h1><p style="margin:0;">আপনার অগ্রগতি ও দুর্বলতা বিশ্লেষণ করুন।</p></div>
</div>

<div class="kpi-grid">
  <div class="kpi-card bn"><div class="kpi-icon" style="background:var(--ice);">📈</div><strong><?php echo $stats['avg_percent']; ?>%</strong><span>গড় স্কোর</span></div>
  <div class="kpi-card bn"><div class="kpi-icon" style="background:#FFF3C4;">📝</div><strong><?php echo $stats['total_exams']; ?></strong><span>মোট পরীক্ষা</span></div>
  <div class="kpi-card bn"><div class="kpi-icon" style="background:#DCF6E8;">🏆</div><strong><?php echo $stats['best_percent']; ?>%</strong><span>সর্বোচ্চ স্কোর</span></div>
  <div class="kpi-card bn"><div class="kpi-icon" style="background:<?php echo $stats['improvement'] >= 0 ? '#DCF6E8' : '#FCE1E1'; ?>;">📊</div><strong><?php echo ($stats['improvement'] >= 0 ? '+' : '') . $stats['improvement']; ?>%</strong><span>উন্নতির হার</span></div>
</div>

<?php if ($stats['total_exams'] === 0): ?>
  <div class="panel bn" style="text-align:center; color:var(--muted);">এখনো কোনো পরীক্ষার তথ্য নেই — একটি পরীক্ষা দিন, এখানে বিশ্লেষণ দেখা যাবে। <a href="exams.php" class="btn btn-deep btn-sm" style="margin-left:8px;">পরীক্ষা দিন</a></div>
<?php endif; ?>

<div class="dash-grid">
  <div class="panel">
    <div class="panel-head bn"><h3>স্কোর ট্রেন্ড</h3></div>
    <canvas id="scoreTrendChart" height="130"></canvas>
  </div>
  <div class="panel">
    <div class="panel-head bn"><h3>সঠিক vs ভুল vs বাদ</h3></div>
    <canvas id="answerSplitChart" height="180"></canvas>
  </div>
</div>

<div class="dash-grid">
  <div class="panel">
    <div class="panel-head bn"><h3>বিষয়ভিত্তিক পারফরম্যান্স</h3></div>
    <canvas id="subjectPerfChart" height="150"></canvas>
  </div>
  <div class="panel">
    <div class="panel-head bn"><h3>অধ্যায়ভিত্তিক নির্ভুলতা</h3></div>
    <canvas id="chapterPerfChart" height="150"></canvas>
  </div>
</div>

<div class="dash-grid">
  <div class="panel">
    <div class="panel-head bn"><h3>কঠিনতা অনুযায়ী নির্ভুলতা</h3></div>
    <?php if ($diff): ?><canvas id="difficultyChart" height="150"></canvas><?php else: ?><p class="bn" style="color:var(--muted);">এখনো পর্যাপ্ত MCQ উত্তর নেই।</p><?php endif; ?>
  </div>
  <div class="panel bn">
    <div class="panel-head"><h3>দুর্বল টপিক — এগুলো রিভিশন দিন</h3></div>
    <?php if (!$weak): ?>
      <p style="color:var(--muted);">৬০%-এর নিচে কোনো টপিক নেই — চমৎকার! (আরও পরীক্ষা দিলে এখানে তালিকা তৈরি হবে।)</p>
    <?php else: foreach ($weak as $w): ?>
      <div class="progress-row" style="margin-bottom:14px;">
        <div style="display:flex; justify-content:space-between; font-size:.9rem;"><strong><?php echo e($w['topic']); ?></strong><span><?php echo e($w['pct']); ?>%</span></div>
        <div style="font-size:.76rem; color:var(--muted); margin-bottom:4px;"><?php echo e($w['chapter']); ?> • <?php echo (int) $w['answered']; ?> টি উত্তরের ভিত্তিতে</div>
        <div class="progress-track"><div class="progress-fill" style="width:<?php echo (float) $w['pct']; ?>%; background:var(--orange);"></div></div>
      </div>
    <?php endforeach; endif; ?>
    <?php if ($timeUsed !== null): ?>
      <p style="margin-top:16px; font-size:.86rem; color:var(--muted);">⏱ গড়ে আপনি বরাদ্দ সময়ের <strong style="color:var(--dark);"><?php echo (int) $timeUsed; ?>%</strong> ব্যবহার করেন।</p>
    <?php endif; ?>
  </div>
</div>

<?php if ($types): ?>
<div class="panel bn">
  <div class="panel-head"><h3>পরীক্ষার ধরন অনুযায়ী গড় স্কোর</h3></div>
  <?php foreach ($types as $tp): ?>
  <div class="progress-row">
    <div style="display:flex; justify-content:space-between; font-size:.9rem;"><span><?php echo e($typeLabels[$tp['exam_type']] ?? $tp['exam_type']); ?> (<?php echo (int) $tp['exams']; ?> টি)</span><strong><?php echo e($tp['pct']); ?>%</strong></div>
    <div class="progress-track"><div class="progress-fill" style="width:<?php echo (float) $tp['pct']; ?>%;"></div></div>
  </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($history): ?>
<div class="panel" style="padding:0;">
  <div class="panel-head bn" style="padding:20px 24px 0;"><h3>পরীক্ষার ইতিহাস ও ক্লাসের সাথে তুলনা</h3></div>
  <div class="table-wrap" style="border:none;">
    <table>
      <thead><tr><th>পরীক্ষা</th><th>আপনার স্কোর</th><th>ক্লাসের গড়</th><th>পার্থক্য</th><th>পার্সেন্টাইল</th><th>তারিখ</th></tr></thead>
      <tbody class="bn">
        <?php foreach ($history as $h): $delta = $h['class_avg'] !== null ? round((float) $h['pct'] - (float) $h['class_avg'], 1) : null; ?>
        <tr>
          <td><a href="result-detail.php?attempt=<?php echo (int) $h['attempt_id']; ?>" style="color:var(--dark);"><?php echo e($h['title']); ?></a></td>
          <td><?php echo e($h['pct']); ?>%</td>
          <td><?php echo $h['class_avg'] !== null ? e($h['class_avg']) . '%' : '—'; ?></td>
          <td><?php echo $delta === null ? '—' : '<span style="color:' . ($delta >= 0 ? '#128A4F' : '#C73C1F') . ';font-weight:700;">' . ($delta >= 0 ? '+' : '') . e($delta) . '%</span>'; ?></td>
          <td><?php echo $h['percentile'] === null ? '<span style="color:var(--muted);">তুলনার কেউ নেই</span>' : (int) $h['percentile'] . '%'; ?></td>
          <td><?php echo e(date('d M Y', strtotime($h['created_at']))); ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<script>window.COMPASS_ANALYTICS = <?php echo json_encode($chartData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;</script>
<?php
$extra_js = ['https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.4/chart.umd.min.js', 'assets/js/dashboard.js'];
include '../includes/dash-footer.php';
?>
