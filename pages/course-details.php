<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/courses.php';
require_once __DIR__ . '/../includes/payments.php';

$base = '../';
$active = 'courses';

$slug = (string) ($_GET['slug'] ?? '');
$course = $slug !== '' ? get_course_by_slug($slug) : null;

if ($course === null) {
    http_response_code(404);
    $page_title = 'কোর্স পাওয়া যায়নি | Compass ICT';
    include '../includes/header.php';
    echo '<section class="section"><div class="container" style="text-align:center;">'
       . '<h2 class="bn-head">দুঃখিত, এই কোর্সটি পাওয়া যায়নি।</h2>'
       . '<p class="bn"><a href="courses.php">সকল কোর্স দেখুন →</a></p></div></section>';
    include '../includes/footer.php';
    exit;
}

$page_title = e($course['title']) . ' | Compass ICT with Kamran Sir';
$curriculum = get_curriculum((int) $course['id']);
$materials  = db_all('SELECT * FROM materials WHERE course_id = ? ORDER BY id', [$course['id']]);
$reviews    = get_course_reviews((int) $course['id']);
[$now, $was] = course_price_display($course);

$me = current_user();
$enrolled = false;
if ($me !== null && $me['role'] === 'student') {
    $enrolled = is_enrolled((int) $me['student_id'], (int) $course['id']);
}

include '../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="breadcrumb bn"><a href="../index.php">হোম</a> / <a href="courses.php">কোর্সসমূহ</a> / <?php echo e($course['title']); ?></div>
    <h1 class="bn-head"><?php echo e($course['title']); ?></h1>
    <p style="color:#DCEAF6;margin-bottom:0;" class="bn"><?php echo e($course['instructor_name'] ?? 'Md. Kamran Ahmad'); ?> • <?php echo e(mb_strtoupper($course['level_slug'])); ?> • <?php echo e($course['subject_name']); ?></p>
  </div>
</section>

<section class="section">
  <div class="container split" style="align-items:flex-start;">

    <div>
      <div class="panel">
        <div class="panel-badges bn">
          <?php if ($course['has_live']): ?><span>Live Class</span><?php endif; ?>
          <?php if ($course['has_recorded']): ?><span>Recorded Class</span><?php endif; ?>
          <span>Lecture Sheet</span><span>Chapter Test</span><span>Model Test</span><span>Q&amp;A Support</span>
        </div>
        <h3 class="bn-head" style="color:var(--blue-deep);">কোর্স সম্পর্কে</h3>
        <p class="bn"><?php echo nl2br(e($course['description'] ?: $course['short_description'] ?: '')); ?></p>
        <div class="course-meta bn" style="margin-top:14px;">
          <span>মোট ক্লাস: <?php echo e((int) $course['total_classes']); ?></span>
          <span>লাইভ ক্লাস: <?php echo e((int) $course['live_classes']); ?></span>
          <span>রেকর্ডেড: <?php echo e((int) $course['recorded_classes']); ?></span>
          <span>মেয়াদ: <?php echo e($course['duration_text']); ?></span>
          <span>পরীক্ষা: <?php echo e((int) $course['total_exams']); ?></span>
        </div>
      </div>

      <div class="panel">
        <h3 class="bn-head" style="color:var(--blue-deep);">কারিকুলাম</h3>
        <?php if (!$curriculum): ?>
          <p class="bn" style="color:var(--muted);">কারিকুলাম শীঘ্রই যুক্ত করা হবে।</p>
        <?php endif; ?>
        <div class="curr-list bn">
          <?php foreach ($curriculum as $i => $group): $ch = $group['chapter']; ?>
          <div class="curr-chapter<?php echo $i === 0 ? ' open' : ''; ?>" style="border:1px solid var(--line); border-radius:12px; margin-bottom:12px; overflow:hidden;">
            <div class="curr-head" role="button" tabindex="0" style="padding:16px 18px; display:flex; justify-content:space-between; cursor:pointer; background:var(--bg-light); font-weight:700;">
              <span><?php echo $ch ? e($ch['title']) : 'অন্যান্য ক্লাস'; ?></span><span><?php echo count($group['lessons']); ?> ক্লাস</span>
            </div>
            <ul class="curr-body" style="padding:8px 18px 14px;">
              <?php foreach ($group['lessons'] as $lesson): $unlocked = $enrolled || (int) $lesson['is_free_preview'] === 1; ?>
              <li style="padding:8px 0; border-bottom:1px solid var(--line); display:flex; justify-content:space-between; gap:10px;">
                <span><?php echo $unlocked ? '→' : '🔒'; ?> <?php echo e($lesson['title']); ?><?php if ((int) $lesson['is_free_preview'] === 1): ?> <span class="badge badge-blue" style="font-size:.68rem;">ফ্রি প্রিভিউ</span><?php endif; ?></span>
                <span style="color:var(--muted); font-size:.82rem; white-space:nowrap;"><?php echo e((int) $lesson['duration_minutes']); ?> মিনিট</span>
              </li>
              <?php endforeach; ?>
              <?php if (!$group['lessons']): ?><li style="padding:8px 0; color:var(--muted);">কোনো ক্লাস যুক্ত নেই।</li><?php endif; ?>
            </ul>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <?php if ($materials): ?>
      <div class="panel">
        <h3 class="bn-head" style="color:var(--blue-deep);">স্টাডি ম্যাটেরিয়াল</h3>
        <ul class="check-list bn">
          <?php foreach ($materials as $m): ?>
          <li><svg width="18" height="18" fill="none" stroke="#0091B9" stroke-width="3"><path d="M2 8l3 3 7-7"/></svg>
            <?php echo e($m['title']); ?>
            <?php if (!$enrolled): ?><span style="color:var(--muted); font-size:.82rem;"> (এনরোল করলে উন্মুক্ত হবে)</span><?php endif; ?>
          </li>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <div class="panel">
        <h3 class="bn-head" style="color:var(--blue-deep);">ইন্সট্রাক্টর</h3>
        <div style="display:flex; gap:16px; align-items:center;">
          <div class="avatar-initial" style="width:64px;height:64px;font-size:1.6rem;" aria-hidden="true"><?php echo e(mb_strtoupper(mb_substr($course['instructor_name'] ?? 'K', 0, 1))); ?></div>
          <div class="bn"><strong><?php echo e($course['instructor_name'] ?? 'Md. Kamran Ahmad'); ?></strong>
            <p style="margin:0; font-size:.88rem;"><?php echo e($course['instructor_bio'] ?? 'Instructor — Computer Science & Technology'); ?></p>
          </div>
        </div>
      </div>

      <div class="panel">
        <h3 class="bn-head" style="color:var(--blue-deep);">
          শিক্ষার্থীদের রিভিউ
          <?php if ($reviews['total'] > 0): ?><span style="font-size:.85rem; color:var(--muted); font-weight:500;">(<?php echo e($reviews['avg']); ?>★ • <?php echo e($reviews['total']); ?> রিভিউ)</span><?php endif; ?>
        </h3>
        <?php if (!$reviews['items']): ?>
          <p class="bn" style="color:var(--muted);">এখনো কোনো রিভিউ নেই।</p>
        <?php else: ?>
        <div class="review-grid bn" style="grid-template-columns:1fr;">
          <?php foreach ($reviews['items'] as $r): ?>
          <div class="review-card">
            <div class="review-stars"><?php echo str_repeat('★', (int) $r['rating']) . str_repeat('☆', 5 - (int) $r['rating']); ?></div>
            <p>“<?php echo e($r['review_text']); ?>”</p>
            <div class="review-user">
              <div class="avatar-initial" aria-hidden="true"><?php echo e(mb_strtoupper(mb_substr($r['full_name'], 0, 1))); ?></div>
              <div><strong><?php echo e($r['full_name']); ?></strong><span><?php echo e(date('d M Y', strtotime($r['created_at']))); ?></span></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <aside>
      <div class="panel" style="position:sticky; top:96px;">
        <div class="course-thumb" style="border-radius:14px; margin-bottom:18px;">
          <?php $__th = course_thumb($course, $base); echo $__th !== '' ? $__th : '<svg viewBox="0 0 64 64" fill="none"><rect x="6" y="12" width="52" height="36" rx="4" stroke="#fff" stroke-width="2.5"/><path d="M26 24 L40 30 L26 36 Z" fill="#FFD500"/></svg>'; ?>
        </div>
        <div class="course-price bn" style="margin-bottom:16px;"><strong style="font-size:1.7rem;">৳<?php echo e($now); ?></strong><?php if ($was): ?><del>৳<?php echo e($was); ?></del><?php endif; ?></div>

        <?php if ($enrolled): ?>
          <a href="../student/course-view.php?slug=<?php echo e($course['slug']); ?>" class="btn btn-orange btn-block bn" style="margin-bottom:10px;">কোর্সে যান — চালিয়ে যান</a>
        <?php elseif ($me === null): ?>
          <a href="login.php?next=<?php echo rawurlencode('pages/course-details.php?slug=' . $course['slug']); ?>" class="btn btn-orange btn-block bn" style="margin-bottom:10px;">কিনতে লগইন করুন</a>
        <?php elseif ($me['role'] === 'student'): ?>
          <?php if (effective_price($course['price'], $course['discount_price']) > 0): ?>
            <a href="checkout.php?course=<?php echo e($course['slug']); ?>" class="btn btn-orange btn-block bn" style="margin-bottom:10px;">এখনই কিনুন</a>
          <?php else: ?>
          <form method="post" action="enroll.php">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="course_id" value="<?php echo (int) $course['id']; ?>">
            <input type="hidden" name="slug" value="<?php echo e($course['slug']); ?>">
            <button type="submit" class="btn btn-orange btn-block bn" style="margin-bottom:10px;">বিনামূল্যে এনরোল করুন</button>
          </form>
          <?php endif; ?>
        <?php endif; ?>

        <a href="../pages/exams.php" class="btn btn-ghost btn-block bn">ফ্রি ক্লাস দেখুন</a>
        <ul class="check-list bn" style="margin-top:22px;">
          <li><svg width="18" height="18" fill="none" stroke="#0091B9" stroke-width="3"><path d="M2 8l3 3 7-7"/></svg> <?php echo e((int) $course['total_classes']); ?> টি ক্লাস</li>
          <li><svg width="18" height="18" fill="none" stroke="#0091B9" stroke-width="3"><path d="M2 8l3 3 7-7"/></svg> <?php echo e((int) $course['total_exams']); ?> টি পরীক্ষা</li>
          <li><svg width="18" height="18" fill="none" stroke="#0091B9" stroke-width="3"><path d="M2 8l3 3 7-7"/></svg> <?php echo e($course['duration_text']); ?> অ্যাক্সেস</li>
          <li><svg width="18" height="18" fill="none" stroke="#0091B9" stroke-width="3"><path d="M2 8l3 3 7-7"/></svg> সার্টিফিকেট প্রদান</li>
        </ul>
      </div>
    </aside>

  </div>
</section>

<?php include '../includes/footer.php'; ?>
