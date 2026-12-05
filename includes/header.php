<?php
require_once __DIR__ . '/auth.php';

/**
 * Shared public header/navbar include.
 * Expects (optionally) before include:
 *   $base        -> relative path prefix to project root ('', '../')
 *   $page_title  -> string
 *   $meta_desc   -> string
 *   $active      -> one of: home, courses, exams, qbank, resources, about, contact
 *   (login state comes from the real session: guest | student | admin)
 */
$base = $base ?? '';
$page_title = $page_title ?? 'Compass ICT with Kamran Sir | HSC, Degree & Honours';
$meta_desc = $meta_desc ?? 'HSC, Degree ও Honours শিক্ষার্থীদের জন্য ICT, English ও Bangla কোর্স, পরীক্ষা, প্রশ্ন ব্যাংক ও স্মার্ট পারফরম্যান্স বিশ্লেষণ।';
$active = $active ?? '';
$__user = current_user();
$auth = $__user['role'] ?? 'guest';
?>
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo e($page_title); ?></title>
<meta name="description" content="<?php echo e($meta_desc); ?>">
<?php
$__https  = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
$__origin = (defined('APP_URL') && APP_URL !== '') ? rtrim((string) APP_URL, '/') : ($__https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
$__query  = [];
if (!empty($_GET['slug']) && is_string($_GET['slug']) && preg_match('/^[A-Za-z0-9\-]{1,120}$/', $_GET['slug'])) {
    $__query['slug'] = $_GET['slug'];
}
$canonical = $__origin . strtok($_SERVER['REQUEST_URI'] ?? '/', '?') . ($__query ? '?' . http_build_query($__query) : '');
?>
<link rel="canonical" href="<?php echo e($canonical); ?>">
<meta property="og:url" content="<?php echo e($canonical); ?>">
<meta property="og:locale" content="bn_BD">
<meta name="twitter:card" content="summary">
<meta property="og:title" content="<?php echo e($page_title); ?>">
<meta property="og:description" content="<?php echo e($meta_desc); ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Compass ICT with Kamran Sir">
<link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><circle cx=%2250%22 cy=%2250%22 r=%2246%22 fill=%22%23004E9B%22/><path d=%22M50 14 L62 50 L50 86 L38 50 Z%22 fill=%22%23FF6500%22/></svg>">
<link rel="stylesheet" href="<?php echo $base; ?>assets/css/style.css">
<link rel="stylesheet" href="<?php echo $base; ?>assets/css/responsive.css">
</head>
<body>
<a class="skip-link" href="#main-content">মূল কনটেন্টে যান</a>

<header class="navbar">
  <div class="container">
    <a href="<?php echo $base; ?>index.php" class="brand">
      <svg class="brand-mark" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <circle cx="50" cy="50" r="46" fill="none" stroke="#FFFFFF" stroke-width="4"/>
        <circle cx="50" cy="50" r="3" fill="#FFD500"/>
        <path d="M50 12 L60 50 L50 88 L40 50 Z" fill="#FF6500"/>
        <path d="M12 50 L50 43 L88 50 L50 57 Z" fill="#BAE4F0" opacity=".85"/>
      </svg>
      <span class="brand-text">
        <strong>COMPASS ICT</strong>
        <small>with Kamran Sir</small>
      </span>
    </a>

    <nav class="nav-links">
      <a href="<?php echo $base; ?>index.php" class="<?php echo $active=='home'?'active':''; ?>">হোম</a>
      <a href="<?php echo $base; ?>pages/courses.php" class="<?php echo $active=='courses'?'active':''; ?>">কোর্সসমূহ</a>
      <a href="<?php echo $base; ?>pages/exams.php" class="<?php echo $active=='exams'?'active':''; ?>">পরীক্ষা</a>
      <a href="<?php echo $base; ?>pages/question-bank.php" class="<?php echo $active=='qbank'?'active':''; ?>">প্রশ্ন ব্যাংক</a>
      <a href="<?php echo $base; ?>pages/free-resources.php" class="<?php echo $active=='resources'?'active':''; ?>">ফ্রি রিসোর্স</a>
      <a href="<?php echo $base; ?>pages/about.php" class="<?php echo $active=='about'?'active':''; ?>">আমাদের সম্পর্কে</a>
      <a href="<?php echo $base; ?>pages/contact.php" class="<?php echo $active=='contact'?'active':''; ?>">যোগাযোগ</a>
    </nav>

    <div class="nav-actions">
      <?php if ($auth === 'student' || $auth === 'admin'): ?>
        <a href="<?php echo $base . ($auth === 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php'); ?>" class="nav-link-plain"><?php echo $auth === 'admin' ? 'অ্যাডমিন প্যানেল' : 'ড্যাশবোর্ড'; ?></a>
        <?php if ($auth === 'student'): ?><a href="<?php echo $base; ?>student/profile.php" class="nav-link-plain">প্রোফাইল</a><?php endif; ?>
        <form method="post" action="<?php echo $base; ?>pages/logout.php" class="inline-form">
          <?php echo csrf_field(); ?>
          <button type="submit" class="btn btn-outline btn-sm">লগআউট</button>
        </form>
      <?php else: ?>
        <a href="<?php echo $base; ?>pages/login.php" class="nav-link-plain">লগইন</a>
        <a href="<?php echo $base; ?>pages/register.php" class="btn btn-outline btn-sm">রেজিস্ট্রেশন</a>
        <a href="<?php echo $base; ?>pages/courses.php" class="btn btn-orange btn-sm">Enroll Now</a>
      <?php endif; ?>
    </div>

    <button class="hamburger" aria-label="Menu" aria-expanded="false">
      <span></span><span></span><span></span>
    </button>
  </div>
</header>
<main id="main-content">
<?php echo flash_render(); ?>
