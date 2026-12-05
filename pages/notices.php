<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/engagement.php';

$base = '../';
$page_title = 'নোটিশ ও আপডেট | Compass ICT with Kamran Sir';
$active = '';
$notices = latest_notices(100);
include '../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="breadcrumb bn"><a href="../index.php">হোম</a> / নোটিশ</div>
    <h1 class="bn-head">নোটিশ ও আপডেট</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="notice-list bn">
      <?php foreach ($notices as $n): [$d, $m] = bn_day_month($n['publish_date']); ?>
      <div class="notice-item">
        <div class="notice-date"><?php echo e($d); ?><span><?php echo e($m); ?></span></div>
        <div>
          <span class="notice-tag"><?php echo e(NOTICE_CATEGORIES[$n['category']] ?? ''); ?></span>
          <h4><?php echo e($n['title']); ?></h4>
          <?php if ($n['description']): ?><p style="margin:4px 0 0; color:var(--muted); font-size:.9rem;"><?php echo nl2br(e($n['description'])); ?></p><?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (!$notices): ?><p style="text-align:center; color:var(--muted);">এখনো কোনো নোটিশ নেই।</p><?php endif; ?>
    </div>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
