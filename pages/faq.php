<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/engagement.php';

$base = '../';
$page_title = 'সাধারণ জিজ্ঞাসা | Compass ICT with Kamran Sir';
$active = '';
$faqs = active_faqs();
include '../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="breadcrumb bn"><a href="../index.php">হোম</a> / সাধারণ জিজ্ঞাসা</div>
    <h1 class="bn-head">প্রায়শই জিজ্ঞাসিত প্রশ্ন</h1>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="faq-list bn">
      <?php foreach ($faqs as $i => $f): ?>
      <div class="faq-item<?php echo $i === 0 ? ' open' : ''; ?>"><div class="faq-q"><?php echo e($f['question']); ?> <i>+</i></div><div class="faq-a"><p><?php echo nl2br(e($f['answer'])); ?></p></div></div>
      <?php endforeach; ?>
      <?php if (!$faqs): ?><p style="text-align:center; color:var(--muted);">শীঘ্রই প্রশ্নোত্তর যুক্ত করা হবে।</p><?php endif; ?>
    </div>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
