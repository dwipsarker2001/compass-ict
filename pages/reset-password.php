<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account.php';

header('Referrer-Policy: no-referrer');   // the secret token is in the URL — never leak it to other sites
header('X-Robots-Tag: noindex');

if (is_logged_in()) {
    redirect(dashboard_path(current_user()['role']));
}

$token = (string) ($_POST['token'] ?? $_GET['token'] ?? '');
$valid = find_valid_reset($token) !== null;
$error = null;

if ($valid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'সেশনের মেয়াদ শেষ হয়েছে। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $error = complete_password_reset($token, (string) ($_POST['password'] ?? ''), (string) ($_POST['confirm_password'] ?? ''));
        if ($error === null) {
            flash('success', 'পাসওয়ার্ড পরিবর্তন হয়েছে। নতুন পাসওয়ার্ড দিয়ে লগইন করুন।');
            redirect('pages/login.php');
        }
    }
}

$base = '../';
$page_title = 'নতুন পাসওয়ার্ড | Compass ICT with Kamran Sir';
$meta_desc  = 'নতুন পাসওয়ার্ড সেট করুন।';
$active = 'login';
include '../includes/header.php';
?>
<section class="auth-wrap">
  <div class="auth-visual">
    <h2 class="bn-head" style="color:#fff; font-size:1.8rem;">নতুন পাসওয়ার্ড</h2>
    <p class="bn" style="color:#DCEAF6; max-width:340px;">কমপক্ষে ৮ অক্ষর — একটি ইংরেজি অক্ষর ও একটি সংখ্যাসহ।</p>
  </div>
  <div class="auth-form-side">
    <div class="auth-card">
      <h2 class="bn-head">নতুন পাসওয়ার্ড সেট করুন</h2>
      <?php if (!$valid): ?>
        <div class="flash flash-error bn" role="alert" style="margin-top:18px;">এই লিংকটির মেয়াদ শেষ হয়েছে বা এটি সঠিক নয়।</div>
        <div class="auth-switch bn"><a href="forgot-password.php">নতুন লিংকের জন্য অনুরোধ করুন</a></div>
      <?php else: ?>
        <?php if ($error): ?><div class="flash flash-error" role="alert"><?php echo e($error); ?></div><?php endif; ?>
        <form method="post" action="reset-password.php">
          <?php echo csrf_field(); ?>
          <input type="hidden" name="token" value="<?php echo e($token); ?>">
          <div class="field">
            <label class="bn" for="password">নতুন পাসওয়ার্ড</label>
            <input type="password" id="password" name="password" minlength="8" autocomplete="new-password" required>
          </div>
          <div class="field">
            <label class="bn" for="confirm_password">পাসওয়ার্ড আবার লিখুন</label>
            <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
          </div>
          <button type="submit" class="btn btn-orange btn-block bn">পাসওয়ার্ড পরিবর্তন করুন</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
