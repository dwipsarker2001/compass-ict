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
        $r = attempt_login((string) ($_POST['email'] ?? ''), (string) ($_POST['password'] ?? ''));
        if ($r['ok']) {
            redirect(safe_next($next, $r['role']) ?? dashboard_path($r['role']));
        }
        $errors[] = $r['error'];
    }
}

$base = '../';
$page_title = 'লগইন | Compass ICT with Kamran Sir';
$active = 'login';
include '../includes/header.php';
?>

<section class="auth-wrap">
  <div class="auth-visual">
    <svg width="90" height="90" viewBox="0 0 100 100" style="margin-bottom:24px;">
      <circle cx="50" cy="50" r="46" fill="none" stroke="#FFFFFF" stroke-width="3"/>
      <path d="M50 14 L62 50 L50 86 L38 50 Z" fill="#FF6500"/>
    </svg>
    <h2 class="bn-head" style="color:#fff; font-size:1.8rem;">আবার স্বাগতম!</h2>
    <p class="bn" style="color:#DCEAF6; max-width:340px;">লগইন করে চালিয়ে যান আপনার শেখা, পরীক্ষা ও পারফরম্যান্স ট্র্যাকিং।</p>
  </div>
  <div class="auth-form-side">
    <div class="auth-card">
      <h2 class="bn-head">লগইন করুন</h2>
      <p class="bn" style="margin-bottom:26px;">আপনার অ্যাকাউন্টে প্রবেশ করুন</p>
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
      <div class="auth-switch bn" style="margin-top:14px;"><a href="forgot-password.php">পাসওয়ার্ড ভুলে গেছেন?</a></div>
      <div class="auth-switch bn">অ্যাকাউন্ট নেই? <a href="register.php">রেজিস্ট্রেশন করুন</a></div>
      <div class="auth-switch bn" style="margin-top:6px;"><a href="../admin/login.php">অ্যাডমিন লগইন →</a></div>
    </div>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
<script src="../assets/js/auth.js"></script>
