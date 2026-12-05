<?php
$base = '../';
$page_title = 'আমাদের সম্পর্কে | Compass ICT with Kamran Sir';
$active = 'about';
include '../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="breadcrumb bn"><a href="../index.php">হোম</a> / আমাদের সম্পর্কে</div>
    <h1 class="bn-head">আমাদের সম্পর্কে</h1>
  </div>
</section>

<section class="section">
  <div class="container split">
    <div>
      <div class="bearing"><span>ব্র্যান্ড স্টোরি</span></div>
      <h2 class="bn-head" style="color:var(--blue-deep);">Compass ICT with Kamran Sir</h2>
      <p class="bn">Compass ICT with Kamran Sir একটি আধুনিক শিক্ষা প্ল্যাটফর্ম, যার লক্ষ্য হলো শিক্ষার্থীদের সঠিক দিকনির্দেশনা, মানসম্মত শিক্ষা, নিয়মিত অনুশীলন এবং পরীক্ষাভিত্তিক প্রস্তুতির মাধ্যমে তাদের একাডেমিক যাত্রাকে আরও সহজ ও কার্যকর করা।</p>
      <div class="panel-badges bn">
        <span>Learn</span><span>Practice</span><span>Test</span><span>Analyze</span><span>Improve</span>
      </div>
    </div>
    <div class="mock-panel">
      <svg viewBox="0 0 300 300" width="100%">
        <circle cx="150" cy="150" r="120" fill="none" stroke="#BAE4F0" stroke-width="3"/>
        <path d="M150 50 L168 150 L150 250 L132 150 Z" fill="#FF6500"/>
        <path d="M50 150 L150 138 L250 150 L150 162 Z" fill="#004E9B" opacity=".85"/>
        <circle cx="150" cy="150" r="8" fill="#FFD500"/>
      </svg>
    </div>
  </div>
</section>

<section class="section section-ice">
  <div class="container">
    <div class="instructor-panel">
      <div class="instructor-photo"><?php echo instructor_photo($base); ?></div>
      <div class="instructor-info">
        <div class="bearing"><span>প্রতিষ্ঠাতা ও প্রধান শিক্ষক</span></div>
        <h3>Md. Kamran Ahmad</h3>
        <div class="role">Instructor — Computer Science &amp; Technology</div>
        <p class="bn" style="color:#CFE3F4;"><?php echo e(instructor_bio_text()); ?></p>
        <div class="instructor-stats">
          <?php echo instructor_stats_html(); ?>
        </div>
      </div>
    </div>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
