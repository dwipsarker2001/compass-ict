<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/courses.php';

$base = '../';
$user = require_role('student');   // must run, and any redirect must happen, before student-header.php prints HTML

$slug   = (string) ($_GET['slug'] ?? '');
$course = $slug !== '' ? get_course_by_slug($slug) : null;

if ($course === null) {
    flash('error', 'কোর্সটি খুঁজে পাওয়া যায়নি।');
    redirect('student/courses.php');
}
if (!is_enrolled((int) $user['student_id'], (int) $course['id'])) {
    flash('error', 'এই কোর্সে আপনার এনরোলমেন্ট নেই।');
    redirect('pages/course-details.php?slug=' . rawurlencode($course['slug']));
}

// Mark-complete action (POST, CSRF-protected) — redirect (PRG) happens before any HTML is sent
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_lesson_id'])) {
    if (csrf_verify()) {
        mark_lesson_complete((int) $user['student_id'], (int) $_POST['complete_lesson_id']);
        flash('success', 'ক্লাসটি সম্পন্ন হিসেবে চিহ্নিত হয়েছে।');
    } else {
        flash('error', 'সেশনের মেয়াদ শেষ হয়েছে। আবার চেষ্টা করুন।');
    }
    redirect('student/course-view.php?slug=' . rawurlencode($course['slug']) . '&lesson=' . (int) $_POST['complete_lesson_id']);
}

$curriculum = get_curriculum((int) $course['id']);
$flat       = get_course_lessons_flat((int) $course['id']);
$doneIds    = completed_lesson_ids((int) $user['student_id'], (int) $course['id']);

$lessonId = (int) ($_GET['lesson'] ?? 0);
$current  = null;
foreach ($flat as $l) {
    if ((int) $l['id'] === $lessonId) {
        $current = $l;
        break;
    }
}
if ($current === null) {
    $current = $flat[0] ?? null;   // default to the first lesson
}
if ($current !== null) {
    touch_lesson_progress((int) $user['student_id'], (int) $current['id']);
}

$materials = $current
    ? db_all('SELECT * FROM materials WHERE course_id = ? AND (lesson_id = ? OR lesson_id IS NULL) ORDER BY lesson_id IS NULL, id', [$course['id'], $current['id']])
    : [];

$page_title  = ($current ? $current['title'] . ' — ' : '') . $course['title'] . ' | Compass ICT';
$active_side = 'course-view';
include '../includes/student-header.php';   // now safe to start printing HTML
?>

<div class="dash-topbar">
  <div class="dash-welcome bn">
    <h1><?php echo e($course['title']); ?></h1>
    <p style="margin:0;"><?php echo $current ? e($current['title']) : 'কোনো ক্লাস যুক্ত নেই'; ?></p>
  </div>
</div>

<div class="dash-grid">
  <div>
    <div class="panel" style="padding:0; overflow:hidden;">
      <div style="aspect-ratio:16/9; background:linear-gradient(135deg,#004E9B,#0091B9); display:flex; align-items:center; justify-content:center;">
        <?php $embed = $current ? safe_embed_url($current['video_url'] ?? null) : null; ?>
        <?php if ($embed !== null): ?>
          <iframe src="<?php echo e($embed); ?>" style="width:100%; height:100%; border:0;" allowfullscreen referrerpolicy="strict-origin-when-cross-origin" sandbox="allow-scripts allow-same-origin allow-presentation" title="<?php echo e($current['title']); ?>"></iframe>
        <?php else: ?>
          <svg width="70" height="70" viewBox="0 0 64 64" fill="none"><circle cx="32" cy="32" r="30" stroke="#fff" stroke-width="2.5"/><path d="M26 22 L44 32 L26 42 Z" fill="#FFD500"/></svg>
        <?php endif; ?>
      </div>
      <div style="padding:22px;" class="bn">
        <?php if ($current): ?>
          <h3 class="bn-head" style="color:var(--blue-deep);"><?php echo e($current['title']); ?></h3>
          <p style="color:var(--muted); font-size:.9rem;">
            <?php echo $current['type'] === 'live' ? '🔴 লাইভ ক্লাস' : '🎬 রেকর্ডেড ক্লাস'; ?> •
            <?php echo e((int) $current['duration_minutes']); ?> মিনিট
          </p>
          <?php if ($materials): ?>
          <div class="panel-badges"><?php foreach ($materials as $m) { echo '<a href="material.php?id=' . (int) $m['id'] . '" style="text-decoration:none;"><span>📄 ' . e($m['title']) . '</span></a>'; } ?></div>
          <?php endif; ?>

          <form method="post" action="" style="margin-top:16px;">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="complete_lesson_id" value="<?php echo (int) $current['id']; ?>">
            <?php if (in_array((int) $current['id'], $doneIds, true)): ?>
              <button type="submit" class="btn btn-ghost btn-sm" disabled>✓ সম্পন্ন হয়েছে</button>
            <?php else: ?>
              <button type="submit" class="btn btn-orange btn-sm">সম্পন্ন হিসেবে চিহ্নিত করুন</button>
            <?php endif; ?>
          </form>
        <?php else: ?>
          <p style="color:var(--muted);">এই কোর্সে এখনো কোনো ক্লাস যুক্ত করা হয়নি।</p>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div>
    <div class="panel">
      <div class="panel-head bn"><h3>কারিকুলাম</h3></div>
      <div class="bn" style="display:flex; flex-direction:column; gap:4px;">
        <?php foreach ($curriculum as $group): foreach ($group['lessons'] as $l):
          $isCurrent = $current && (int) $l['id'] === (int) $current['id'];
          $isDone    = in_array((int) $l['id'], $doneIds, true);
        ?>
        <a href="?slug=<?php echo e($course['slug']); ?>&lesson=<?php echo (int) $l['id']; ?>"
           class="side-link<?php echo $isCurrent ? ' active' : ''; ?>"
           style="cursor:pointer; text-decoration:none; display:block;<?php echo $isCurrent ? ' background:var(--ice); font-weight:700;' : ''; ?>">
          <?php echo $isDone ? '✅' : ($isCurrent ? '▶' : '○'); ?> <?php echo e($l['title']); ?>
        </a>
        <?php endforeach; endforeach; ?>
        <?php if (!$flat): ?><p style="color:var(--muted); padding:8px 0;">কোনো ক্লাস নেই।</p><?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/dash-footer.php'; ?>
