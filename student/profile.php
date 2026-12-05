<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account.php';

$base = '../';
$user = require_role('student');   // redirects happen before any HTML

$profileErrors = [];
$passwordError = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $profileErrors['form'] = 'সেশনের মেয়াদ শেষ হয়েছে। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } elseif (($_POST['action'] ?? '') === 'profile') {
        $res = update_profile((int) $user['id'], $_POST);
        if ($res['ok']) {
            flash('success', 'প্রোফাইল হালনাগাদ হয়েছে।');
            redirect('student/profile.php');
        }
        $profileErrors = $res['errors'];
    } elseif (($_POST['action'] ?? '') === 'password') {
        $passwordError = change_password($user, (string) ($_POST['current_password'] ?? ''), (string) ($_POST['new_password'] ?? ''), (string) ($_POST['confirm_password'] ?? ''));
        if ($passwordError === null) {
            flash('success', 'পাসওয়ার্ড পরিবর্তন হয়েছে।');
            redirect('student/profile.php');
        }
    }
}

$posted = ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'profile' && $profileErrors);
$v = [
    'full_name'   => $posted ? (string) ($_POST['full_name'] ?? '') : $user['full_name'],
    'mobile'      => $posted ? (string) ($_POST['mobile'] ?? '') : $user['phone'],
    'level'       => $posted ? (string) ($_POST['level'] ?? '') : (string) $user['academic_level'],
    'institution' => $posted ? (string) ($_POST['institution'] ?? '') : (string) $user['institution'],
];
$levels = ['hsc' => 'HSC', 'degree' => 'Degree', 'honours' => 'Honours'];

$page_title  = 'আমার প্রোফাইল | Compass ICT';
$active_side = 'profile';
include '../includes/student-header.php';
?>

<div class="dash-topbar"><div class="dash-welcome bn"><h1>আমার প্রোফাইল</h1><p style="margin:0;">ব্যক্তিগত তথ্য ও পাসওয়ার্ড পরিচালনা করুন।</p></div></div>

<div class="dash-grid">
  <div class="panel bn">
    <h3>ব্যক্তিগত তথ্য</h3>
    <?php if ($profileErrors): ?><div class="flash flash-error" role="alert"><ul><?php foreach ($profileErrors as $er) { echo '<li>' . e($er) . '</li>'; } ?></ul></div><?php endif; ?>
    <form method="post" action="profile.php">
      <?php echo csrf_field(); ?><input type="hidden" name="action" value="profile">
      <div class="field"><label for="full_name">পুরো নাম</label><input type="text" id="full_name" name="full_name" maxlength="100" value="<?php echo e($v['full_name']); ?>" required></div>
      <div class="field"><label>ইমেইল (লগইন আইডি — পরিবর্তনযোগ্য নয়)</label><input type="email" value="<?php echo e($user['email']); ?>" readonly></div>
      <div class="field-row">
        <div class="field"><label for="mobile">মোবাইল নম্বর</label><input type="tel" id="mobile" name="mobile" value="<?php echo e($v['mobile']); ?>" required></div>
        <div class="field"><label for="level">একাডেমিক লেভেল</label>
          <select id="level" name="level"><?php foreach ($levels as $k => $l): ?><option value="<?php echo $k; ?>"<?php echo $v['level'] === $k ? ' selected' : ''; ?>><?php echo $l; ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="field"><label for="institution">প্রতিষ্ঠান</label><input type="text" id="institution" name="institution" maxlength="200" value="<?php echo e($v['institution']); ?>"></div>
      <button class="btn btn-deep">সংরক্ষণ করুন</button>
    </form>
  </div>

  <div class="panel bn">
    <h3>পাসওয়ার্ড পরিবর্তন</h3>
    <?php if ($passwordError): ?><div class="flash flash-error" role="alert"><?php echo e($passwordError); ?></div><?php endif; ?>
    <form method="post" action="profile.php">
      <?php echo csrf_field(); ?><input type="hidden" name="action" value="password">
      <div class="field"><label for="current_password">বর্তমান পাসওয়ার্ড</label><input type="password" id="current_password" name="current_password" autocomplete="current-password" required></div>
      <div class="field"><label for="new_password">নতুন পাসওয়ার্ড (কমপক্ষে ৮ অক্ষর, অক্ষর + সংখ্যা)</label><input type="password" id="new_password" name="new_password" minlength="8" autocomplete="new-password" required></div>
      <div class="field"><label for="confirm_password">নতুন পাসওয়ার্ড আবার</label><input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required></div>
      <button class="btn btn-deep">পাসওয়ার্ড বদলান</button>
    </form>
  </div>
</div>

<?php include '../includes/dash-footer.php'; ?>
