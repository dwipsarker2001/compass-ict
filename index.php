<?php
require_once __DIR__ . '/includes/auth.php';      // loads config, database, functions and starts the session
require_once __DIR__ . '/includes/courses.php';
require_once __DIR__ . '/includes/payments.php';   // effective_price(), list_purchasable_packages()

$base = '';
$page_title = 'Compass ICT with Kamran Sir | HSC, Degree & Honours';
$meta_desc = 'HSC, Degree ও Honours শিক্ষার্থীদের জন্য ICT, English ও Bangla কোর্স, পরীক্ষা, প্রশ্ন ব্যাংক ও স্মার্ট পারফরম্যান্স বিশ্লেষণ।';
$active = 'home';

$popular_courses = list_courses(null, null, null, 3);
$home_reviews    = latest_approved_reviews(3);
$home_notices    = latest_notices(3);
$home_faqs       = active_faqs();
$home_packages   = list_purchasable_packages();
$home_user       = current_user();
$home_qcount     = (int) db_val("SELECT COUNT(*) FROM questions WHERE status = 'active'");

include 'includes/header.php';
?>

<!-- ========== HERO ========== -->
<section class="hero" id="home">
  <div class="container">
    <div class="hero-grid">
      <div>
        <div class="hero-eyebrow"><i></i> ভর্তি চলছে — HSC ২০২৬ ব্যাচ</div>
        <h1 class="bn">আপনার শেখার সঠিক দিকনির্দেশনা</h1>
        <div class="hero-levels">
          <span>HSC</span><span>Degree</span><span>Honours</span>
        </div>
        <div class="hero-subjects">ICT • English • Bangla</div>
        <p class="desc bn">সঠিক গাইডলাইন, মানসম্মত ক্লাস, নিয়মিত পরীক্ষা ও স্মার্ট পারফরম্যান্স বিশ্লেষণের মাধ্যমে আপনার শিক্ষাজীবনের প্রতিটি ধাপে এগিয়ে চলুন।</p>
        <div class="hero-btns">
          <a href="pages/courses.php" class="btn btn-orange">কোর্স দেখুন</a>
          <a href="pages/exams.php" class="btn btn-outline">ফ্রি পরীক্ষা দিন</a>
        </div>
        <div class="hero-stats">
          <?php echo hero_stats_html(); ?>
        </div>
      </div>
      <div class="hero-visual">
        <svg class="compass-rose" viewBox="0 0 300 300" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
          <circle cx="150" cy="150" r="130" fill="none" stroke="rgba(255,255,255,.25)" stroke-width="2"/>
          <circle cx="150" cy="150" r="96" fill="none" stroke="rgba(255,255,255,.18)" stroke-width="1.5"/>
          <g fill="#FFD500" font-family="Space Grotesk" font-size="16" font-weight="700">
            <text x="145" y="34">N</text><text x="145" y="278">S</text>
            <text x="22" y="156">W</text><text x="268" y="156">E</text>
          </g>
          <path d="M150 60 L168 150 L150 240 L132 150 Z" fill="#FF6500"/>
          <path d="M60 150 L150 138 L240 150 L150 162 Z" fill="#BAE4F0" opacity=".9"/>
          <circle cx="150" cy="150" r="9" fill="#FFFFFF"/>
        </svg>
        <div class="hero-float f1"><span>84%</span> গড় স্কোর বৃদ্ধি</div>
        <div class="hero-float f2"><span>Live</span> ক্লাস প্রতিদিন</div>
        <div class="hero-float f3"><span>24/7</span> প্রশ্ন ব্যাংক</div>
      </div>
    </div>
  </div>
  <svg class="hero-wave" viewBox="0 0 1440 90" xmlns="http://www.w3.org/2000/svg" preserveAspectRatio="none">
    <path fill="#F5FAFC" d="M0,64 C240,10 480,10 720,40 C960,70 1200,70 1440,32 L1440,90 L0,90 Z"/>
  </svg>
</section>

<!-- ========== ACADEMIC CATEGORIES ========== -->
<section class="section" id="categories">
  <div class="container">
    <div class="section-head center">
      <div class="bearing"><span>একাডেমিক পর্যায়</span></div>
      <h2 class="bn-head">যেই পর্যায়েই থাকুন, সঠিক পথ আছে আমাদের কাছে</h2>
    </div>
    <div class="cat-grid">
      <div class="cat-card accent">
        <span class="cat-tag">HSC</span>
        <h3 class="bn-head">উচ্চ মাধ্যমিক</h3>
        <p class="bn">বোর্ড পরীক্ষা ও ভর্তি প্রস্তুতির জন্য সম্পূর্ণ একাডেমিক ও পরীক্ষাভিত্তিক প্রস্তুতি।</p>
        <a href="pages/courses.php?level=hsc" class="btn btn-ghost btn-sm">কোর্স দেখুন</a>
      </div>
      <div class="cat-card">
        <span class="cat-tag">DEGREE</span>
        <h3 class="bn-head">ডিগ্রি পাস কোর্স</h3>
        <p class="bn">ডিগ্রি পর্যায়ের গুরুত্বপূর্ণ বিষয়গুলো সহজ ও সংগঠিতভাবে শেখার সুযোগ।</p>
        <a href="pages/courses.php?level=degree" class="btn btn-ghost btn-sm">কোর্স দেখুন</a>
      </div>
      <div class="cat-card">
        <span class="cat-tag">HONOURS</span>
        <h3 class="bn-head">অনার্স প্রোগ্রাম</h3>
        <p class="bn">অনার্স শিক্ষার্থীদের জন্য বিষয়ভিত্তিক কোর্স ও পরীক্ষার প্রস্তুতি।</p>
        <a href="pages/courses.php?level=honours" class="btn btn-ghost btn-sm">কোর্স দেখুন</a>
      </div>
    </div>
  </div>
</section>

<!-- ========== POPULAR COURSES ========== -->
<section class="section section-alt" id="courses">
  <div class="container">
    <div class="section-head">
      <div class="bearing"><span>জনপ্রিয় কোর্স</span></div>
      <h2 class="bn-head">সবচেয়ে বেশি এনরোল হওয়া কোর্সসমূহ</h2>
      <p class="bn">লাইভ ক্লাস, রেকর্ডেড লেকচার, প্র্যাকটিস এক্সাম ও পারফরম্যান্স ট্র্যাকিং সহ সম্পূর্ণ প্যাকেজ।</p>
    </div>
    <div class="course-grid">
      <?php foreach ($popular_courses as $c): [$now, $was] = course_price_display($c); ?>
      <div class="course-card">
        <div class="course-thumb">
          <span class="course-badge"><?php echo e(mb_strtoupper($c['level_slug'])); ?></span>
          <span class="course-live" style="<?php echo $c['has_live'] ? '' : 'color:var(--blue-cyan);'; ?>"><?php if ($c['has_live']) { ?><i></i> Live<?php } else { echo 'Recorded'; } ?></span>
          <?php $__th = course_thumb($c, $base); echo $__th !== '' ? $__th : '<svg viewBox="0 0 64 64" fill="none"><rect x="6" y="12" width="52" height="36" rx="4" stroke="#fff" stroke-width="2.5"/><path d="M26 24 L40 30 L26 36 Z" fill="#FFD500"/></svg>'; ?>
        </div>
        <div class="course-body">
          <span class="course-level bn"><?php echo e(mb_strtoupper($c['level_slug'])); ?> • <?php echo e($c['subject_name']); ?></span>
          <h4 class="bn-head"><?php echo e($c['title']); ?></h4>
          <span class="course-instr">👤 Md. Kamran Ahmad</span>
          <div class="course-meta bn"><span><?php echo e((int) $c['total_classes']); ?> ক্লাস</span><span><?php echo e((int) $c['total_exams']); ?> পরীক্ষা</span><span><?php echo e($c['duration_text']); ?></span></div>
          <div class="course-price"><strong>৳<?php echo e($now); ?></strong><?php if ($was): ?><del>৳<?php echo e($was); ?></del><?php endif; ?></div>
          <div class="course-actions">
            <a href="pages/course-details.php?slug=<?php echo e($c['slug']); ?>" class="btn btn-deep btn-sm">Enroll</a>
            <a href="pages/course-details.php?slug=<?php echo e($c['slug']); ?>" class="btn btn-ghost btn-sm">বিস্তারিত</a>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (!$popular_courses): ?><p class="bn" style="grid-column:1/-1; text-align:center; color:var(--muted);">শীঘ্রই কোর্স যুক্ত করা হবে।</p><?php endif; ?>
    </div>
    <div class="text-center" style="margin-top:34px;">
      <a href="pages/courses.php" class="btn btn-outline" style="border-color:var(--blue-deep); color:var(--blue-deep);">সব কোর্স দেখুন</a>
    </div>
  </div>
</section>

<!-- ========== WHY COMPASS ICT ========== -->
<section class="section section-ice">
  <div class="container">
    <div class="section-head center">
      <div class="bearing"><span>কেন কম্পাস ICT</span></div>
      <h2 class="bn-head">যা আমাদের আলাদা করে তোলে</h2>
    </div>
    <div class="feature-grid">
      <div class="feature-card">
        <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="#004E9B" stroke-width="2"><path d="M4 6h16M4 12h10M4 18h14"/></svg></div>
        <h4 class="bn-head">Structured Learning</h4>
        <p class="bn">গুছানো সিলেবাস ও পরিকল্পিত শেখার ব্যবস্থা।</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="#004E9B" stroke-width="2"><path d="M4 4l16 8-16 8V4z"/></svg></div>
        <h4 class="bn-head">Quality Classes</h4>
        <p class="bn">সহজবোধ্য ও পরীক্ষাভিত্তিক ক্লাস।</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="#004E9B" stroke-width="2"><path d="M9 11l3 3L22 4M2 12l3 3 4-4"/></svg></div>
        <h4 class="bn-head">Regular Exams</h4>
        <p class="bn">নিয়মিত পরীক্ষা ও অনুশীলন।</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="#004E9B" stroke-width="2"><path d="M4 20V10M12 20V4M20 20v-7"/></svg></div>
        <h4 class="bn-head">Smart Analytics</h4>
        <p class="bn">নিজের দুর্বলতা ও অগ্রগতি বিশ্লেষণ।</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="#004E9B" stroke-width="2"><rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 9h8M8 13h5"/></svg></div>
        <h4 class="bn-head">Question Bank</h4>
        <p class="bn">বিষয় ও অধ্যায়ভিত্তিক প্রশ্ন অনুশীলন।</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon"><svg viewBox="0 0 24 24" fill="none" stroke="#004E9B" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c1.5-4 6-6 8-6s6.5 2 8 6"/></svg></div>
        <h4 class="bn-head">Expert Guidance</h4>
        <p class="bn">অভিজ্ঞ শিক্ষকের নির্দেশনা ও সহযোগিতা।</p>
      </div>
    </div>
  </div>
</section>

<!-- ========== LIVE + RECORDED CLASSES ========== -->
<section class="section section-alt">
  <div class="container split">
    <div>
      <div class="bearing"><span>ক্লাস সিস্টেম</span></div>
      <h2 class="bn-head" style="color:var(--blue-deep);">লাইভ ক্লাস মিস করলেও রেকর্ডেড ক্লাসে সব পাবেন</h2>
      <div class="panel-badges bn">
        <span>Live Class</span><span>Recorded Class</span><span>PDF Notes</span><span>Lecture Sheet</span>
      </div>
      <ul class="check-list bn">
        <li><svg width="20" height="20" fill="none" stroke="#0091B9" stroke-width="2.5"><path d="M4 10l4 4 8-8"/></svg> প্রতিদিন নির্ধারিত সময়ে লাইভ ক্লাস</li>
        <li><svg width="20" height="20" fill="none" stroke="#0091B9" stroke-width="2.5"><path d="M4 10l4 4 8-8"/></svg> ক্লাসের রেকর্ডিং সাথে সাথেই আপলোড</li>
        <li><svg width="20" height="20" fill="none" stroke="#0091B9" stroke-width="2.5"><path d="M4 10l4 4 8-8"/></svg> প্রতিটি অধ্যায়ের জন্য আলাদা লেকচার শিট</li>
        <li><svg width="20" height="20" fill="none" stroke="#0091B9" stroke-width="2.5"><path d="M4 10l4 4 8-8"/></svg> ক্লাসের নিচে সরাসরি প্রশ্ন করার সুযোগ</li>
      </ul>
      <a href="pages/courses.php" class="btn btn-deep">ক্লাস রুটিন দেখুন</a>
    </div>
    <div class="mock-panel">
      <div class="panel-head"><h3 class="bn-head">আজকের ক্লাস রুটিন</h3><span class="chip">লাইভ</span></div>
      <div class="continue-item">
        <div class="continue-thumb"></div>
        <div class="continue-info bn">
          <h4>অধ্যায় ৫ — ডেটাবেজ ম্যানেজমেন্ট সিস্টেম</h4>
          <span style="font-size:.82rem;color:var(--muted);">রাত ৮:০০ — Md. Kamran Ahmad</span>
        </div>
      </div>
      <div class="continue-item">
        <div class="continue-thumb" style="background:linear-gradient(135deg,#0091B9,#BAE4F0);"></div>
        <div class="continue-info bn">
          <h4>English 2nd Paper — Right Forms of Verbs</h4>
          <span style="font-size:.82rem;color:var(--muted);">রাত ৯:০০ — Kamran Sir Team</span>
        </div>
      </div>
      <div class="continue-item">
        <div class="continue-thumb" style="background:linear-gradient(135deg,#FF6500,#FFD500);"></div>
        <div class="continue-info bn">
          <h4>Weekly Model Test — ICT অধ্যায় ১-৩</h4>
          <span style="font-size:.82rem;color:var(--muted);">রাত ১০:০০ — MCQ পরীক্ষা</span>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ========== EXAMINATION SYSTEM ========== -->
<section class="section section-ice" id="exams">
  <div class="container">
    <div class="section-head center">
      <div class="bearing"><span>পরীক্ষা পদ্ধতি</span></div>
      <h2 class="bn-head">প্রতিটি স্তরে পরীক্ষা দিয়ে যাচাই করুন নিজের প্রস্তুতি</h2>
    </div>
    <div class="exam-types bn">
      <div class="exam-type-pill"><span>০১</span>টপিক টেস্ট</div>
      <div class="exam-type-pill"><span>০২</span>চ্যাপ্টার টেস্ট</div>
      <div class="exam-type-pill"><span>০৩</span>উইকলি টেস্ট</div>
      <div class="exam-type-pill"><span>০৪</span>মান্থলি এক্সাম</div>
      <div class="exam-type-pill"><span>০৫</span>মডেল টেস্ট</div>
      <div class="exam-type-pill"><span>০৬</span>ফুল সিলেবাস</div>
    </div>
    <div class="text-center" style="margin-top:30px;">
      <a href="pages/exams.php" class="btn btn-orange">এখনই পরীক্ষা দিন</a>
    </div>
  </div>
</section>

<!-- ========== QUESTION BANK ========== -->
<section class="section section-alt" id="qbank">
  <div class="container split">
    <div class="mock-panel">
      <div class="filter-bar" style="margin-bottom:16px; box-shadow:none; border:1px solid var(--line);">
        <select class="bn"><option>HSC</option><option>Degree</option><option>Honours</option></select>
        <select class="bn"><option>ICT</option><option>English</option><option>Bangla</option></select>
        <select class="bn"><option>সকল অধ্যায়</option></select>
      </div>
      <div class="notice-item" style="padding:14px 0;">
        <div class="notice-date bn" style="background:var(--ice);">MCQ<span>Easy</span></div>
        <div class="bn"><h4>নিচের কোনটি দ্বিতীয় প্রজন্মের ভাষা?</h4></div>
      </div>
      <div class="notice-item" style="padding:14px 0;">
        <div class="notice-date bn" style="background:var(--ice);">CQ<span>Medium</span></div>
        <div class="bn"><h4>ডেটাবেজ ও DBMS-এর মধ্যে পার্থক্য লেখো।</h4></div>
      </div>
      <div class="notice-item" style="padding:14px 0;">
        <div class="notice-date bn" style="background:var(--ice);">MCQ<span>Hard</span></div>
        <div class="bn"><h4>নিচের কোনটি নরমালাইজেশনের ধাপ নয়?</h4></div>
      </div>
    </div>
    <div>
      <div class="bearing"><span>প্রশ্ন ব্যাংক</span></div>
      <h2 class="bn-head" style="color:var(--blue-deep);"><?php echo $home_qcount > 0 ? e(bn_count($home_qcount)) . ' টি ' : ''; ?>MCQ ও CQ প্রশ্ন, বিষয় ও অধ্যায় অনুযায়ী সাজানো</h2>
      <p class="bn">একাডেমিক লেভেল, বিষয়, অধ্যায়, টপিক ও কঠিনতা অনুযায়ী ফিল্টার করে নিজের মতো প্র্যাকটিস করুন।</p>
      <ul class="check-list bn">
        <li><svg width="20" height="20" fill="none" stroke="#0091B9" stroke-width="2.5"><path d="M4 10l4 4 8-8"/></svg> Easy / Medium / Hard — কঠিনতা অনুযায়ী প্রশ্ন</li>
        <li><svg width="20" height="20" fill="none" stroke="#0091B9" stroke-width="2.5"><path d="M4 10l4 4 8-8"/></svg> প্রতিটি প্রশ্নে বিস্তারিত ব্যাখ্যা</li>
        <li><svg width="20" height="20" fill="none" stroke="#0091B9" stroke-width="2.5"><path d="M4 10l4 4 8-8"/></svg> প্রশ্নগুলো একাধিক পরীক্ষায় পুনরায় ব্যবহারযোগ্য</li>
      </ul>
      <a href="pages/question-bank.php" class="btn btn-deep">প্রশ্ন ব্যাংক ব্রাউজ করুন</a>
    </div>
  </div>
</section>

<!-- ========== PERFORMANCE ANALYTICS ========== -->
<section class="section section-ice">
  <div class="container split">
    <div>
      <div class="bearing"><span>স্মার্ট অ্যানালিটিক্স</span></div>
      <h2 class="bn-head" style="color:var(--blue-deep);">প্রতিটি পরীক্ষার পর জানুন আপনি ঠিক কোথায় দাঁড়িয়ে আছেন</h2>
      <p class="bn">স্কোর ট্রেন্ড, বিষয়ভিত্তিক পারফরম্যান্স ও অধ্যায়ভিত্তিক দুর্বলতা — সবকিছু একসাথে দেখুন চার্টে।</p>
      <a href="student/analytics.php" class="btn btn-deep">অ্যানালিটিক্স দেখুন</a>
    </div>
    <div class="analytics-card">
      <div class="stat-row bn">
        <div class="stat-box"><strong>৮৪%</strong><span>গড় স্কোর</span></div>
        <div class="stat-box"><strong>৪২</strong><span>মোট পরীক্ষা</span></div>
        <div class="stat-box"><strong>৯২%</strong><span>সর্বোচ্চ স্কোর</span></div>
        <div class="stat-box"><strong>+১৮%</strong><span>উন্নতি</span></div>
      </div>
      <canvas id="homeChart" height="150"></canvas>
    </div>
  </div>
</section>

<!-- ========== INSTRUCTOR ========== -->
<section class="section section-alt">
  <div class="container">
    <div class="instructor-panel">
      <div class="instructor-photo">
        <?php echo instructor_photo($base); ?>
      </div>
      <div class="instructor-info">
        <div class="bearing"><span>ইন্সট্রাক্টর</span></div>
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

<!-- ========== STUDENT REVIEWS ========== -->
<?php if ($home_reviews): ?>
<section class="section section-ice">
  <div class="container">
    <div class="section-head center">
      <div class="bearing"><span>শিক্ষার্থীদের মতামত</span></div>
      <h2 class="bn-head">শিক্ষার্থীরা যা বলছে</h2>
    </div>
    <div class="review-grid bn">
      <?php foreach ($home_reviews as $rv): ?>
      <div class="review-card">
        <div class="review-stars"><?php echo str_repeat('★', (int) $rv['rating']) . str_repeat('☆', 5 - (int) $rv['rating']); ?></div>
        <p>“<?php echo e($rv['review_text']); ?>”</p>
        <div class="review-user"><div class="avatar-initial" aria-hidden="true"><?php echo e(mb_strtoupper(mb_substr($rv['full_name'], 0, 1))); ?></div><div><strong><?php echo e($rv['full_name']); ?></strong><span><?php echo e($rv['course_title']); ?></span></div></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ========== COURSE PACKAGES ========== -->
<section class="section section-alt">
  <div class="container">
    <div class="section-head center">
      <div class="bearing"><span>প্যাকেজ</span></div>
      <h2 class="bn-head">আপনার জন্য সঠিক প্যাকেজ বেছে নিন</h2>
    </div>
    <div class="pkg-grid bn">
      <?php foreach ($home_packages as $pk): $pkNow = effective_price($pk['price'], $pk['discount_price']); ?>
      <div class="pkg-card<?php echo (int) $pk['is_popular'] === 1 ? ' popular' : ''; ?>">
        <?php if ((int) $pk['is_popular'] === 1): ?><span class="pkg-popular-tag">সবচেয়ে জনপ্রিয়</span><?php endif; ?>
        <h4><?php echo e($pk['name']); ?></h4>
        <p><?php echo e($pk['description']); ?></p>
        <div class="pkg-price">৳<?php echo e(bn_count((int) round($pkNow))); ?><span><?php echo e($pk['duration_text']); ?></span></div>
        <ul>
          <?php foreach ($pk['courses'] as $pc): ?><li>✓ <?php echo e($pc['title']); ?></li><?php endforeach; ?>
          <?php if ($pk['type'] === 'monthly_subscription'): ?><li>✓ সকল কোর্সে <?php echo e(bn_count((int) SUBSCRIPTION_DAYS)); ?> দিনের অ্যাক্সেস</li><?php endif; ?>
        </ul>
        <?php if ($home_user === null): ?>
          <a href="pages/login.php?next=<?php echo rawurlencode('pages/checkout.php?package=' . (int) $pk['id']); ?>" class="btn <?php echo (int) $pk['is_popular'] === 1 ? 'btn-orange' : 'btn-ghost'; ?> btn-block">কিনতে লগইন করুন</a>
        <?php elseif ($home_user['role'] === 'student'): ?>
          <a href="pages/checkout.php?package=<?php echo (int) $pk['id']; ?>" class="btn <?php echo (int) $pk['is_popular'] === 1 ? 'btn-orange' : 'btn-ghost'; ?> btn-block">এনরোল করুন</a>
        <?php else: ?>
          <a href="pages/packages.php" class="btn btn-ghost btn-block">বিস্তারিত</a>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
      <?php if (!$home_packages): ?><p style="grid-column:1/-1; text-align:center; color:var(--muted);">শীঘ্রই প্যাকেজ যুক্ত করা হবে।</p><?php endif; ?>
    </div>
  </div>
</section>

<!-- ========== FREE LEARNING ZONE ========== -->
<section class="section section-ice" id="resources">
  <div class="container">
    <div class="section-head center">
      <div class="bearing"><span>ফ্রি লার্নিং জোন</span></div>
      <h2 class="bn-head">টাকা খরচ না করেই শুরু করুন শেখা</h2>
    </div>
    <div class="res-grid bn">
      <div class="res-card">
        <div class="res-icon">🎬</div>
        <h4>ফ্রি ক্লাস</h4>
        <p>নির্বাচিত টপিকের উপর ফ্রি ভিডিও লেকচার।</p>
        <a href="pages/free-resources.php" class="btn btn-ghost btn-sm">দেখুন</a>
      </div>
      <div class="res-card">
        <div class="res-icon">📄</div>
        <h4>ফ্রি PDF নোট</h4>
        <p>গুরুত্বপূর্ণ অধ্যায়ের সংক্ষিপ্ত নোট।</p>
        <a href="pages/free-resources.php" class="btn btn-ghost btn-sm">ডাউনলোড</a>
      </div>
      <div class="res-card">
        <div class="res-icon">✅</div>
        <h4>ফ্রি মডেল টেস্ট</h4>
        <p>সাপ্তাহিক ফ্রি মডেল টেস্ট দিন।</p>
        <a href="pages/exams.php" class="btn btn-ghost btn-sm">পরীক্ষা দিন</a>
      </div>
      <div class="res-card">
        <div class="res-icon">✍️</div>
        <h4>গুরুত্বপূর্ণ প্রশ্ন</h4>
        <p>বোর্ড পরীক্ষায় বারবার আসা প্রশ্নসমূহ।</p>
        <a href="pages/question-bank.php" class="btn btn-ghost btn-sm">দেখুন</a>
      </div>
    </div>
  </div>
</section>

<!-- ========== NOTICES ========== -->
<section class="section section-alt">
  <div class="container">
    <div class="section-head">
      <div class="bearing"><span>নোটিশ ও আপডেট</span></div>
      <h2 class="bn-head">সর্বশেষ ঘোষণা</h2>
    </div>
    <div class="notice-list bn">
      <?php foreach ($home_notices as $n): [$nd, $nm] = bn_day_month($n['publish_date']); ?>
      <div class="notice-item">
        <div class="notice-date"><?php echo e($nd); ?><span><?php echo e($nm); ?></span></div>
        <div><span class="notice-tag"><?php echo e(NOTICE_CATEGORIES[$n['category']] ?? ''); ?></span><h4><?php echo e($n['title']); ?></h4></div>
      </div>
      <?php endforeach; ?>
      <?php if (!$home_notices): ?><p style="text-align:center; color:var(--muted);">এখনো কোনো নোটিশ নেই।</p><?php endif; ?>
    </div>
    <div class="text-center" style="margin-top:22px;"><a href="pages/notices.php" class="btn btn-outline" style="border-color:var(--blue-deep); color:var(--blue-deep);">সব নোটিশ দেখুন</a></div>
  </div>
</section>

<!-- ========== FAQ ========== -->
<section class="section section-ice">
  <div class="container">
    <div class="section-head center">
      <div class="bearing"><span>সাধারণ জিজ্ঞাসা</span></div>
      <h2 class="bn-head">প্রায়শই জিজ্ঞাসিত প্রশ্ন</h2>
    </div>
    <div class="faq-list bn">
      <?php foreach ($home_faqs as $i => $f): ?>
      <div class="faq-item<?php echo $i === 0 ? ' open' : ''; ?>">
        <div class="faq-q"><?php echo e($f['question']); ?> <i>+</i></div>
        <div class="faq-a"><p><?php echo nl2br(e($f['answer'])); ?></p></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ========== FINAL CTA ========== -->
<section class="section section-alt">
  <div class="container">
    <div class="final-cta bn">
      <h2>আপনার সাফল্যের যাত্রা শুরু হোক আজ থেকেই!</h2>
      <p>শুধু পড়লেই হবে না — সঠিকভাবে শিখুন, নিয়মিত অনুশীলন করুন, পরীক্ষা দিন এবং নিজের অগ্রগতি বিশ্লেষণ করুন।</p>
      <div class="hero-btns">
        <a href="pages/courses.php" class="btn btn-orange">কোর্স দেখুন</a>
        <a href="pages/exams.php" class="btn btn-outline">ফ্রি পরীক্ষা দিন</a>
      </div>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.4/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('homeChart'), {
  type:'line',
  data:{labels:['১','২','৩','৪','৫','৬','৭'],datasets:[{label:'স্কোর %',data:[60,66,70,68,78,81,84],borderColor:'#FF6500',backgroundColor:'rgba(255,101,0,.12)',fill:true,tension:.35,pointBackgroundColor:'#004E9B'}]},
  options:{plugins:{legend:{display:false}},scales:{y:{min:0,max:100}}}
});
</script>
