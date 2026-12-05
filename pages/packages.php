<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/payments.php';

$base = '../';
$page_title = 'কোর্স প্যাকেজ | Compass ICT with Kamran Sir';
$active = 'courses';
$packages = list_purchasable_packages();
$me = current_user();
include '../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="breadcrumb bn"><a href="../index.php">হোম</a> / প্যাকেজ</div>
    <h1 class="bn-head">কোর্স প্যাকেজ</h1>
    <p style="color:#DCEAF6; margin-bottom:0;" class="bn">একসাথে একাধিক কোর্স নিলে সাশ্রয় — অথবা মাসিক সাবস্ক্রিপশনে সব কোর্স।</p>
  </div>
</section>

<section class="section">
  <div class="container">
    <?php if (!$packages): ?><div class="panel bn" style="text-align:center; color:var(--muted);">এখনো কোনো প্যাকেজ নেই।</div><?php endif; ?>
    <div class="course-grid">
      <?php foreach ($packages as $p): $price = effective_price($p['price'], $p['discount_price']); ?>
      <div class="course-card bn">
        <div class="course-body">
          <?php if ((int) $p['is_popular'] === 1): ?><span class="badge badge-blue" style="align-self:flex-start;">জনপ্রিয়</span><?php endif; ?>
          <h4 class="bn-head"><?php echo e($p['name']); ?></h4>
          <p style="color:var(--muted); font-size:.9rem;"><?php echo e($p['description']); ?></p>
          <?php foreach ($p['courses'] as $pc): ?><div style="font-size:.86rem;">✓ <?php echo e($pc['title']); ?></div><?php endforeach; ?>
          <?php if ($p['type'] === 'monthly_subscription'): ?><div style="font-size:.86rem;">✓ সকল কোর্সে <?php echo (int) SUBSCRIPTION_DAYS; ?> দিনের অ্যাক্সেস</div><?php endif; ?>
          <div class="course-price">
            <strong>৳<?php echo e(number_format($price, 0)); ?></strong>
            <?php if ($price < (float) $p['price']): ?><del>৳<?php echo e(number_format((float) $p['price'], 0)); ?></del><?php endif; ?>
            <span style="font-size:.8rem; color:var(--muted);"><?php echo e($p['duration_text']); ?></span>
          </div>
          <div class="course-actions">
            <?php if ($me === null): ?>
              <a href="login.php?next=<?php echo rawurlencode('pages/checkout.php?package=' . (int) $p['id']); ?>" class="btn btn-orange btn-sm btn-block">কিনতে লগইন করুন</a>
            <?php elseif ($me['role'] === 'student'): ?>
              <a href="checkout.php?package=<?php echo (int) $p['id']; ?>" class="btn btn-orange btn-sm btn-block">কিনুন</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
