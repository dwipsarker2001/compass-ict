<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/courses.php';

$base = '../';
$page_title = 'সকল কোর্স | Compass ICT with Kamran Sir';
$active = 'courses';

$level   = (string) ($_GET['level'] ?? '');
$subject = (string) ($_GET['subject'] ?? '');
$q       = trim((string) ($_GET['q'] ?? ''));
$level   = in_array($level, ['hsc', 'degree', 'honours'], true) ? $level : '';
$subject = in_array($subject, ['ict', 'english', 'bangla'], true) ? $subject : '';

$courses = list_courses($level ?: null, $subject ?: null, $q !== '' ? $q : null);

$me = current_user();
$enrolledIds = [];
if ($me !== null && $me['role'] === 'student') {
    $rows = db_all('SELECT course_id FROM enrollments WHERE student_id = ?', [$me['student_id']]);
    $enrolledIds = array_column($rows, 'course_id');
}

include '../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="breadcrumb bn"><a href="../index.php">হোম</a> / কোর্সসমূহ</div>
    <h1 class="bn-head">সকল কোর্স</h1>
    <p style="color:#DCEAF6; margin-bottom:0;" class="bn">HSC, Degree ও Honours — প্রতিটি স্তরের জন্য সাজানো কোর্স।</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <form class="filter-bar bn" data-filter-bar method="get" action="">
      <input type="text" name="q" class="grow" placeholder="কোর্স খুঁজুন..." value="<?php echo e($q); ?>">
      <select name="level">
        <option value="">সকল লেভেল</option>
        <option value="hsc"<?php echo $level === 'hsc' ? ' selected' : ''; ?>>HSC</option>
        <option value="degree"<?php echo $level === 'degree' ? ' selected' : ''; ?>>Degree</option>
        <option value="honours"<?php echo $level === 'honours' ? ' selected' : ''; ?>>Honours</option>
      </select>
      <select name="subject">
        <option value="">সকল বিষয়</option>
        <option value="ict"<?php echo $subject === 'ict' ? ' selected' : ''; ?>>ICT</option>
        <option value="english"<?php echo $subject === 'english' ? ' selected' : ''; ?>>English</option>
        <option value="bangla"<?php echo $subject === 'bangla' ? ' selected' : ''; ?>>Bangla</option>
      </select>
      <noscript><button type="submit" class="btn btn-deep btn-sm">খুঁজুন</button></noscript>
    </form>

    <?php if (!$courses): ?>
      <div class="panel bn" style="text-align:center; color:var(--muted);">এই ফিল্টারে কোনো কোর্স পাওয়া যায়নি।</div>
    <?php endif; ?>

    <div class="course-grid">
      <?php foreach ($courses as $c): [$now, $was] = course_price_display($c); $enrolled = in_array((int) $c['id'], $enrolledIds, true); ?>
      <div class="course-card" data-course-card data-level="<?php echo e($c['level_slug']); ?>" data-subject="<?php echo e($c['subject_slug']); ?>" data-title="<?php echo e($c['title']); ?>">
        <div class="course-thumb">
          <span class="course-badge"><?php echo e(mb_strtoupper($c['level_slug'])); ?></span>
          <span class="course-live" style="<?php echo $c['has_live'] ? '' : 'color:var(--blue-cyan);'; ?>"><?php if ($c['has_live']) { ?><i></i> Live<?php } else { echo 'Recorded'; } ?></span>
          <?php $__th = course_thumb($c, $base); echo $__th !== '' ? $__th : '<svg viewBox="0 0 64 64" fill="none"><rect x="6" y="12" width="52" height="36" rx="4" stroke="#fff" stroke-width="2.5"/><path d="M26 24 L40 30 L26 36 Z" fill="#FFD500"/></svg>'; ?>
        </div>
        <div class="course-body">
          <span class="course-level bn"><?php echo e(mb_strtoupper($c['level_slug'])); ?> • <?php echo e($c['subject_name']); ?></span>
          <h4 class="bn-head"><?php echo e($c['title']); ?></h4>
          <span class="course-instr">👤 <?php echo e('Md. Kamran Ahmad'); ?></span>
          <div class="course-meta bn"><span><?php echo e((int) $c['total_classes']); ?> ক্লাস</span><span><?php echo e((int) $c['total_exams']); ?> পরীক্ষা</span><span><?php echo e($c['duration_text']); ?></span></div>
          <div class="course-price"><strong>৳<?php echo e($now); ?></strong><?php if ($was): ?><del>৳<?php echo e($was); ?></del><?php endif; ?></div>
          <div class="course-actions">
            <?php if ($enrolled): ?>
              <a href="../student/course-view.php?slug=<?php echo e($c['slug']); ?>" class="btn btn-orange btn-sm bn">চালিয়ে যান</a>
            <?php else: ?>
              <a href="course-details.php?slug=<?php echo e($c['slug']); ?>" class="btn btn-deep btn-sm bn">Enroll</a>
            <?php endif; ?>
            <a href="course-details.php?slug=<?php echo e($c['slug']); ?>" class="btn btn-ghost btn-sm bn">বিস্তারিত</a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
