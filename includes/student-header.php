<?php
require_once __DIR__ . '/auth.php';
$user = require_role('student');   // students only; everyone else is redirected
require_once __DIR__ . '/engagement.php';
$unread_notifications = unread_notification_count((int) $user['id']);

/**
 * Student dashboard shell.
 * Expects: $base, $page_title, $active_side (dashboard|courses|exams|results|analytics|profile|certificates)
 */
$base = $base ?? '../';
$page_title = $page_title ?? 'Student Dashboard | Compass ICT';
$active_side = $active_side ?? 'dashboard';
$student_name = $user['full_name'];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo e($page_title); ?></title>
<meta name="robots" content="noindex">
<link rel="stylesheet" href="<?php echo $base; ?>assets/css/style.css">
<link rel="stylesheet" href="<?php echo $base; ?>assets/css/responsive.css">
</head>
<body>

<header class="navbar">
  <div class="container">
    <a href="<?php echo $base; ?>index.php" class="brand">
      <svg class="brand-mark" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <circle cx="50" cy="50" r="46" fill="none" stroke="#FFFFFF" stroke-width="4"/>
        <circle cx="50" cy="50" r="3" fill="#FFD500"/>
        <path d="M50 12 L60 50 L50 88 L40 50 Z" fill="#FF6500"/>
        <path d="M12 50 L50 43 L88 50 L50 57 Z" fill="#BAE4F0" opacity=".85"/>
      </svg>
      <span class="brand-text"><strong>COMPASS ICT</strong><small>with Kamran Sir</small></span>
    </a>
    <div class="nav-actions">
      <a href="<?php echo $base; ?>index.php" class="nav-link-plain">← ওয়েবসাইটে ফিরুন</a>
      <div class="nav-user">
        <span class="avatar-initial" aria-hidden="true"><?php echo e(mb_strtoupper(mb_substr($student_name, 0, 1))); ?></span>
        <span><?php echo e($student_name); ?></span>
      </div>
      <form method="post" action="<?php echo $base; ?>pages/logout.php" class="inline-form">
        <?php echo csrf_field(); ?>
        <button type="submit" class="btn btn-outline btn-sm">লগআউট</button>
      </form>
    </div>
  </div>
</header>

<main class="dash-shell">
  <aside class="dash-side">
    <div class="side-group">
      <div class="side-label">Overview</div>
      <a href="dashboard.php" class="side-link <?php echo $active_side=='dashboard'?'active':''; ?>">🧭<span>ড্যাশবোর্ড</span></a>
    </div>
    <div class="side-group">
      <div class="side-label">Learning</div>
      <a href="courses.php" class="side-link <?php echo $active_side=='courses'?'active':''; ?>">📚<span>আমার কোর্স</span></a>
      <a href="course-view.php" class="side-link <?php echo $active_side=='course-view'?'active':''; ?>">🎬<span>কোর্স ভিউ</span></a>
      <a href="certificates.php" class="side-link <?php echo $active_side=='certificates'?'active':''; ?>">🏅<span>সার্টিফিকেট</span></a>
    </div>
    <div class="side-group">
      <div class="side-label">Examination</div>
      <a href="exams.php" class="side-link <?php echo $active_side=='exams'?'active':''; ?>">📝<span>আমার পরীক্ষা</span></a>
      <a href="results.php" class="side-link <?php echo $active_side=='results'?'active':''; ?>">📊<span>ফলাফল</span></a>
      <a href="analytics.php" class="side-link <?php echo $active_side=='analytics'?'active':''; ?>">📈<span>পারফরম্যান্স</span></a>
    </div>
    <div class="side-group">
      <div class="side-label">Account</div>
      <a href="notifications.php" class="side-link <?php echo $active_side=='notifications'?'active':''; ?>">🔔<span>নোটিফিকেশন<?php if ($unread_notifications > 0): ?> <b class="nav-badge"><?php echo (int) $unread_notifications; ?></b><?php endif; ?></span></a>
      <a href="payments.php" class="side-link <?php echo $active_side=='payments'?'active':''; ?>">💳<span>পেমেন্ট</span></a>
      <a href="profile.php" class="side-link <?php echo $active_side=='profile'?'active':''; ?>">👤<span>প্রোফাইল</span></a>
    </div>
  </aside>
  <div class="dash-main">
<?php echo flash_render(); ?>
