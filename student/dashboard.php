<?php
require_once __DIR__ . '/../includes/courses.php';
require_once __DIR__ . '/../includes/exams.php';

$base = '../';
$page_title = 'ড্যাশবোর্ড | Compass ICT';
$active_side = 'dashboard';
include '../includes/student-header.php';

$sid = (int) $user['student_id'];

$myCourses = db_all(
    "SELECT e.*, c.title, c.slug
       FROM enrollments e JOIN courses c ON c.id = e.course_id
      WHERE e.student_id = ?
      ORDER BY e.last_activity_at DESC, e.enrolled_at DESC
      LIMIT 3",
    [$sid]
);
$courseCount = (int) db_val('SELECT COUNT(*) FROM enrollments WHERE student_id = ?', [$sid]);
$gradients = ['', 'background:linear-gradient(135deg,#0091B9,#BAE4F0);', 'background:linear-gradient(135deg,#FF6500,#FFD500);'];

$examStats     = student_exam_stats($sid);
$upcomingExams = upcoming_exams_for_student($sid, 3);
$recentResults = recent_results($sid, 3);
$typeLabels    = ['topic' => 'টপিক টেস্ট', 'chapter' => 'চ্যাপ্টার টেস্ট', 'weekly' => 'সাপ্তাহিক পরীক্ষা', 'monthly' => 'মাসিক পরীক্ষা', 'model' => 'মডেল টেস্ট', 'full_syllabus' => 'ফুল সিলেবাস পরীক্ষা'];
?>

<div class="dash-topbar">
  <div class="dash-welcome bn">
    <h1>স্বাগতম, <?php echo e($user['full_name']); ?></h1>
    <p style="margin:0;">আজ চালিয়ে যান আপনার শেখার যাত্রা।</p>
  </div>
  <a href="exams.php" class="btn btn-orange bn">নতুন পরীক্ষা দিন</a>
</div>

<div class="kpi-grid">
  <div class="kpi-card bn">
    <div class="kpi-icon" style="background:var(--ice);">📚</div>
    <strong><?php echo $courseCount; ?></strong><span>আমার কোর্স</span>
  </div>
  <div class="kpi-card bn">
    <div class="kpi-icon" style="background:#FFF3C4;">📝</div>
    <strong><?php echo count($upcomingExams); ?></strong><span>আসন্ন পরীক্ষা</span>
  </div>
  <div class="kpi-card bn">
    <div class="kpi-icon" style="background:#DCF6E8;">✅</div>
    <strong><?php echo $examStats['total_exams']; ?></strong><span>সম্পন্ন পরীক্ষা</span>
  </div>
  <div class="kpi-card bn">
    <div class="kpi-icon" style="background:#FCE1E1;">📊</div>
    <strong><?php echo $examStats['avg_percent']; ?>%</strong><span>গড় স্কোর</span>
  </div>
</div>

<div class="dash-grid">
  <div>
    <div class="panel">
      <div class="panel-head bn"><h3>Continue Learning</h3><a href="courses.php" class="bn" style="font-size:.85rem; color:var(--blue-cyan); font-weight:700;">সব কোর্স →</a></div>

      <?php if (!$myCourses): ?>
        <p class="bn" style="color:var(--muted); padding:8px 0;">আপনি এখনো কোনো কোর্সে এনরোল করেননি। <a href="../pages/courses.php" style="color:var(--blue-cyan); font-weight:700;">কোর্স ব্রাউজ করুন →</a></p>
      <?php else: foreach ($myCourses as $i => $mc): $pct = (int) $mc['progress_percent']; ?>
      <div class="continue-item">
        <div class="continue-thumb" style="<?php echo $gradients[$i % 3]; ?>"></div>
        <div class="continue-info bn">
          <h4><?php echo e($mc['title']); ?></h4>
          <div class="progress-track"><div class="progress-fill" style="width:<?php echo $pct; ?>%;"></div></div>
          <span style="font-size:.8rem; color:var(--muted);"><?php echo $pct; ?>% সম্পন্ন</span>
        </div>
        <a href="course-view.php?slug=<?php echo e($mc['slug']); ?>" class="btn btn-deep btn-sm bn">Continue</a>
      </div>
      <?php endforeach; endif; ?>
    </div>

    <div class="panel">
      <div class="panel-head bn"><h3>Recent Results</h3><a href="results.php" class="bn" style="font-size:.85rem; color:var(--blue-cyan); font-weight:700;">সব ফলাফল →</a></div>
      <div class="table-wrap" style="border:none;">
        <table class="bn">
          <thead><tr><th>পরীক্ষা</th><th>স্কোর</th><th>নির্ভুলতা</th><th>অবস্থা</th></tr></thead>
          <tbody>
            <?php if (!$recentResults): ?>
            <tr><td colspan="4" style="color:var(--muted); text-align:center;">এখনো কোনো পরীক্ষা দেননি।</td></tr>
            <?php else: foreach ($recentResults as $r): ?>
            <tr>
              <td><a href="result-detail.php?attempt=<?php echo (int) $r['attempt_id']; ?>" style="color:var(--dark);"><?php echo e($r['exam_title']); ?></a></td>
              <td><?php echo e((float) $r['obtained_marks']); ?>/<?php echo e((float) $r['total_marks']); ?></td>
              <td><?php echo e((float) $r['accuracy_percent']); ?>%</td>
              <td><span class="status-pill <?php echo $r['pass_status']; ?>"><?php echo $r['pass_status'] === 'pass' ? 'Pass' : 'Fail'; ?></span></td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div>
    <div class="panel">
      <div class="panel-head bn"><h3>Upcoming Exams</h3></div>
      <?php if (!$upcomingExams): ?>
        <p class="bn" style="color:var(--muted); padding:8px 0;">কোনো নির্ধারিত আসন্ন পরীক্ষা নেই।</p>
      <?php else: foreach ($upcomingExams as $ex): ?>
      <div class="upcoming-item bn">
        <div><h4 style="margin-bottom:4px; font-size:.92rem;"><?php echo e($ex['title']); ?></h4><span style="font-size:.8rem; color:var(--muted);"><?php echo (int) $ex['duration_minutes']; ?> মিনিট</span></div>
        <div class="u-date"><?php echo e(date('d M', strtotime($ex['start_time']))); ?><br><?php echo e(date('h:i A', strtotime($ex['start_time']))); ?></div>
      </div>
      <?php endforeach; endif; ?>
      <a href="exams.php" class="btn btn-ghost btn-block btn-sm bn" style="margin-top:14px;">সব পরীক্ষা দেখুন</a>
    </div>

    <div class="panel">
      <div class="panel-head bn"><h3>Certificates</h3></div>
      <div class="continue-item">
        <div class="continue-thumb" style="background:linear-gradient(135deg,#FFD500,#FF6500); border-radius:50%;"></div>
        <div class="continue-info bn"><h4>HSC ICT ফুল কোর্স</h4><span style="font-size:.8rem; color:var(--muted);">সম্পন্ন হলে সার্টিফিকেট পাবেন</span></div>
      </div>
      <a href="certificates.php" class="btn btn-ghost btn-block btn-sm bn">সার্টিফিকেট দেখুন</a>
    </div>
  </div>
</div>

<?php include '../includes/dash-footer.php'; ?>
