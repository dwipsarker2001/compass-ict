<?php
require_once __DIR__ . '/../includes/auth.php';

if (is_logged_in()) {
    redirect(dashboard_path(current_user()['role']));
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $errors['form'] = 'সেশনের মেয়াদ শেষ হয়েছে। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        [$errors, $clean] = validate_registration($_POST);
        if (!$errors) {
            $res = register_student($clean);
            if ($res['ok']) {
                login_user($res['user_id']);
                flash('success', 'রেজিস্ট্রেশন সফল হয়েছে। Compass ICT-তে স্বাগতম!');
                redirect('student/dashboard.php');
            }
            $errors = $res['errors'];
        }
    }
}

$base = '../';
$page_title = 'রেজিস্ট্রেশন | Compass ICT with Kamran Sir';
$active = 'register';
include '../includes/header.php';
?>

<section class="auth-wrap">
  <div class="auth-visual">
    <svg width="90" height="90" viewBox="0 0 100 100" style="margin-bottom:24px;">
      <circle cx="50" cy="50" r="46" fill="none" stroke="#FFFFFF" stroke-width="3"/>
      <path d="M50 14 L62 50 L50 86 L38 50 Z" fill="#FF6500"/>
    </svg>
    <h2 class="bn-head" style="color:#fff; font-size:1.8rem;">যাত্রা শুরু করুন আজই</h2>
    <p class="bn" style="color:#DCEAF6; max-width:340px;">রেজিস্ট্রেশন করে অ্যাক্সেস পান কোর্স, পরীক্ষা ও প্রশ্ন ব্যাংকের।</p>
  </div>
  <div class="auth-form-side">
    <div class="auth-card">
      <h2 class="bn-head">রেজিস্ট্রেশন করুন</h2>
      <p class="bn" style="margin-bottom:26px;">নতুন অ্যাকাউন্ট তৈরি করুন</p>
      <?php if ($errors): ?>
      <div class="flash flash-error" role="alert"><ul><?php foreach ($errors as $err) { echo '<li>' . e($err) . '</li>'; } ?></ul></div>
      <?php endif; ?>
      <form id="registerForm" method="post" action="" novalidate>
        <?php echo csrf_field(); ?>
        <div class="field">
          <label class="bn" for="full_name">পুরো নাম</label>
          <input type="text" id="full_name" name="full_name" placeholder="আপনার নাম লিখুন" value="<?php echo old('full_name'); ?>" maxlength="100" autocomplete="name" required>
        </div>
        <div class="field-row">
          <div class="field">
            <label class="bn" for="email">ইমেইল</label>
            <input type="email" id="email" name="email" placeholder="you@example.com" value="<?php echo old('email'); ?>" maxlength="150" autocomplete="email" required>
          </div>
          <div class="field">
            <label class="bn" for="mobile">মোবাইল নম্বর</label>
            <input type="tel" id="mobile" name="mobile" placeholder="01XXXXXXXXX" value="<?php echo old('mobile'); ?>" autocomplete="tel" required>
          </div>
        </div>
        <div class="field-row">
          <div class="field">
            <label class="bn" for="level">একাডেমিক লেভেল</label>
            <select id="level" name="level" required>
              <option value="">নির্বাচন করুন</option>
              <option value="hsc"<?php echo (($_POST['level'] ?? '') === 'hsc') ? ' selected' : ''; ?>>HSC</option>
              <option value="degree"<?php echo (($_POST['level'] ?? '') === 'degree') ? ' selected' : ''; ?>>Degree</option>
              <option value="honours"<?php echo (($_POST['level'] ?? '') === 'honours') ? ' selected' : ''; ?>>Honours</option>
            </select>
          </div>
          <div class="field">
            <label class="bn" for="institution">প্রতিষ্ঠান</label>
            <input type="text" id="institution" name="institution" placeholder="স্কুল/কলেজের নাম" value="<?php echo old('institution'); ?>" maxlength="200">
          </div>
        </div>
        <div class="field-row">
          <div class="field">
            <label class="bn" for="password">পাসওয়ার্ড</label>
            <input type="password" id="password" name="password" placeholder="কমপক্ষে ৮ অক্ষর, অক্ষর + সংখ্যা" minlength="8" autocomplete="new-password" required>
          </div>
          <div class="field">
            <label class="bn" for="confirm_password">পাসওয়ার্ড নিশ্চিত করুন</label>
            <input type="password" id="confirm_password" name="confirm_password" placeholder="••••••••" autocomplete="new-password" required>
          </div>
        </div>
        <button type="submit" class="btn btn-orange btn-block bn" style="margin-top:8px;">রেজিস্ট্রেশন সম্পন্ন করুন</button>
      </form>
      <div class="auth-switch bn">ইতিমধ্যে অ্যাকাউন্ট আছে? <a href="login.php">লগইন করুন</a></div>
    </div>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
<script src="../assets/js/auth.js"></script>
