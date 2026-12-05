<?php
require_once __DIR__ . '/auth.php';
$user = require_role('admin');   // admins only
try {
    $unread_messages = (int) db_val("SELECT COUNT(*) FROM contact_messages WHERE status = 'new'");
} catch (Throwable $e) {
    $unread_messages = 0;   // table missing until the Phase 11 migration is run
}

/**
 * Admin dashboard shell.
 * Expects: $base, $page_title, $active_side
 */
$base = $base ?? '../';
$page_title = $page_title ?? 'Admin Dashboard | Compass ICT';
$active_side = $active_side ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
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
      <span class="brand-text"><strong>COMPASS ICT</strong><small>Admin Panel</small></span>
    </a>
    <div class="nav-actions">
      <div class="nav-user">
        <span class="avatar-initial" aria-hidden="true"><?php echo e(mb_strtoupper(mb_substr($user['full_name'], 0, 1))); ?></span>
        <span><?php echo e($user['full_name']); ?> (Admin)</span>
      </div>
      <form method="post" action="<?php echo $base; ?>pages/logout.php" class="inline-form">
        <?php echo csrf_field(); ?>
        <button type="submit" class="btn btn-outline btn-sm">Logout</button>
      </form>
    </div>
  </div>
</header>

<main class="dash-shell">
  <aside class="dash-side">
    <div class="side-group">
      <div class="side-label">Overview</div>
      <a href="dashboard.php" class="side-link <?php echo $active_side=='dashboard'?'active':''; ?>">🧭<span>Dashboard</span></a>
    </div>
    <div class="side-group">
      <div class="side-label">People</div>
      <a href="students.php" class="side-link <?php echo $active_side=='students'?'active':''; ?>">🎓<span>Students</span></a>
    </div>
    <div class="side-group">
      <div class="side-label">Academics</div>
      <a href="courses.php" class="side-link <?php echo $active_side=='courses'?'active':''; ?>">📚<span>Courses</span></a>
      <a href="subjects.php" class="side-link <?php echo $active_side=='subjects'?'active':''; ?>">🧩<span>Subjects &amp; Categories</span></a>
      <a href="courses.php" class="side-link <?php echo $active_side=='lessons'?'active':''; ?>">🎬<span>Lessons &amp; Materials</span></a>
    </div>
    <div class="side-group">
      <div class="side-label">Examination</div>
      <a href="questions.php" class="side-link <?php echo $active_side=='questions'?'active':''; ?>">🗂<span>Question Bank</span></a>
      <a href="exams.php" class="side-link <?php echo $active_side=='exams'?'active':''; ?>">📝<span>Exams</span></a>
      <a href="exam-results.php" class="side-link <?php echo $active_side=='exam-results'?'active':''; ?>">📊<span>Exam Results</span></a>
    </div>
    <div class="side-group">
      <div class="side-label">Commerce</div>
      <a href="payments.php" class="side-link <?php echo $active_side=='payments'?'active':''; ?>">💳<span>Payments</span></a>
      <a href="packages.php" class="side-link <?php echo $active_side=='packages'?'active':''; ?>">📦<span>Packages</span></a>
      <a href="subscriptions.php" class="side-link <?php echo $active_side=='subscriptions'?'active':''; ?>">🔁<span>Subscriptions</span></a>
    </div>
    <div class="side-group">
      <div class="side-label">Engagement</div>
      <a href="reviews.php" class="side-link <?php echo $active_side=='reviews'?'active':''; ?>">⭐<span>Reviews</span></a>
      <a href="notices.php" class="side-link <?php echo $active_side=='notices'?'active':''; ?>">📢<span>Notices</span></a>
      <a href="faqs.php" class="side-link <?php echo $active_side=='faqs'?'active':''; ?>">❓<span>FAQs</span></a>
      <a href="messages.php" class="side-link <?php echo $active_side=='messages'?'active':''; ?>">✉<span>Messages<?php if ($unread_messages > 0): ?> <b class="nav-badge"><?php echo (int) $unread_messages; ?></b><?php endif; ?></span></a>
      <a href="certificates.php" class="side-link <?php echo $active_side=='certificates'?'active':''; ?>">🏅<span>Certificates</span></a>
      <a href="settings.php" class="side-link <?php echo $active_side=='settings'?'active':''; ?>">⚙️<span>Settings</span></a>
    </div>
  </aside>
  <div class="dash-main">
<?php echo flash_render(); ?>
