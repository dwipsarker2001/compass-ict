<?php
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect(dashboard_path(current_user()['role']));
}

$errors = [];
$next   = (string) ($_POST['next'] ?? $_GET['next'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors[] = 'সেশনের মেয়াদ শেষ হয়েছে। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $r = attempt_login((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''), 'admin');
        if ($r['ok']) {
            redirect(safe_next($next, $r['role']) ?? dashboard_path($r['role']));
        }
        $errors[] = $r['error'];
    }
}

$base = '../';
$page_title = 'Admin Login | Compass ICT';
$meta_desc = 'Compass ICT admin login';
$active = 'admin-login';
include '../includes/header.php';
?>

<section class="auth-wrap">
  <div class="auth-visual">
    <svg width="90" height="90" viewBox="0 0 100 100" style="margin-bottom:24px;">
      <circle cx="50" cy="50" r="46" fill="none" stroke="#FFFFFF" stroke-width="3"/>
      <path d="M50 14 L62 50 L50 86 L38 50 Z" fill="#FF6500"/>
    </svg>
    <h2 class="bn-head" style="color:#fff; font-size:1.8rem;">অ্যাডমিন প্যানেল</h2>
    <p class="bn" style="color:#DCEAF6; max-width:340px;">কোর্স, প্রশ্ন ব্যাংক, পরীক্ষা ও পেমেন্ট ম্যানেজ করতে অ্যাডমিন অ্যাকাউন্টে লগইন করুন।</p>
  </div>
  <div class="auth-form-side">
    <div class="auth-card">
      <h2 class="bn-head">অ্যাডমিন লগইন</h2>
      <p class="bn" style="margin-bottom:26px;">শুধুমাত্র অনুমোদিত অ্যাডমিনদের জন্য</p>
      <?php if ($errors): ?>
      <div class="flash flash-error" role="alert"><?php foreach ($errors as $err) { echo e($err) . '<br>'; } ?></div>
      <?php endif; ?>
      <form id="loginForm" method="post" action="" novalidate>
        <?php echo csrf_field(); ?>
        <input type="hidden" name="next" value="<?php echo e($next); ?>">
        <div class="field">
          <label class="bn" for="email">ইমেইল</label>
          <input type="email" id="email" name="email" placeholder="you@example.com" value="<?php echo old('email'); ?>" autocomplete="username" required>
        </div>
        <div class="field">
          <label class="bn" for="password">পাসওয়ার্ড</label>
          <input type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
        </div>
        <button type="submit" class="btn btn-orange btn-block bn">লগইন করুন</button>
      </form>
            <div class="auth-switch bn" style="margin-top:6px;"><a href="../pages/login.php">← শিক্ষার্থী লগইন</a></div>
    </div>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
<script src="../assets/js/auth.js"></script>
