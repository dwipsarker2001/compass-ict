<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account.php';

if (is_logged_in()) {
    redirect(dashboard_path(current_user()['role']));
}

$error = null;
$done  = false;
$devLink = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'সেশনের মেয়াদ শেষ হয়েছে। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $reset = create_password_reset((string) ($_POST['email'] ?? ''));
        if ($reset !== null) {
            $sent = send_password_reset_email($reset['user'], $reset['link']);
            if (!$sent) {
                error_log('Password reset email could not be sent (is mail() configured?). Link: ' . $reset['link']);
            }
            if (APP_ENV === 'development') {
                $devLink = $reset['link'];   // XAMPP has no mail server, so developers get the link on screen — never in production
            }
        }
        $done = true;   // the SAME message is shown whether or not the email is registered
    }
}

$base = '../';
$page_title = 'পাসওয়ার্ড রিসেট | Compass ICT with Kamran Sir';
$active = 'login';
include '../includes/header.php';
?>

<section class="auth-wrap">
  <div class="auth-visual">
    <h2 class="bn-head" style="color:#fff; font-size:1.8rem;">পাসওয়ার্ড ভুলে গেছেন?</h2>
    <p class="bn" style="color:#DCEAF6; max-width:340px;">চিন্তার কিছু নেই। আপনার ইমেইল দিন, আমরা রিসেট করার লিংক পাঠাব।</p>
  </div>
  <div class="auth-form-side">
    <div class="auth-card">
      <h2 class="bn-head">পাসওয়ার্ড রিসেট</h2>
      <?php if ($done): ?>
        <div class="flash flash-success bn" role="status" style="margin-top:18px;">যদি এই ইমেইলে কোনো অ্যাকাউন্ট থাকে, তাহলে পাসওয়ার্ড রিসেটের লিংক পাঠানো হয়েছে। ইনবক্স (এবং স্প্যাম ফোল্ডার) দেখুন। লিংকটি ৬০ মিনিট কার্যকর থাকবে।</div>
        <?php if ($devLink): ?>
          <div class="flash flash-info" role="note"><strong>Development mode only:</strong> email isn't configured on this machine, so here is the link: <br><a href="<?php echo e($devLink); ?>" style="word-break:break-all;"><?php echo e($devLink); ?></a></div>
        <?php endif; ?>
        <div class="auth-switch bn"><a href="login.php">← লগইন পেজে ফিরে যান</a></div>
      <?php else: ?>
        <?php if ($error): ?><div class="flash flash-error" role="alert"><?php echo e($error); ?></div><?php endif; ?>
        <form method="post" action="">
          <?php echo csrf_field(); ?>
          <div class="field">
            <label class="bn" for="email">ইমেইল</label>
            <input type="email" id="email" name="email" placeholder="you@example.com" value="<?php echo old('email'); ?>" autocomplete="email" required>
          </div>
          <button type="submit" class="btn btn-orange btn-block bn">রিসেট লিংক পাঠান</button>
        </form>
        <div class="auth-switch bn"><a href="login.php">← লগইন পেজে ফিরে যান</a></div>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
