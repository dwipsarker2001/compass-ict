<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';

$base = '../';
$user = require_role('admin');
$error = null;
if (admin_post()) {
    $error = save_settings($_POST);
    if ($error === null) {
        flash('success', 'Settings saved.');
        redirect('admin/settings.php');
    }
}
$current = [];
foreach (SETTING_KEYS as $k => $label) {
    $current[$k] = $_SERVER['REQUEST_METHOD'] === 'POST' && $error ? (string) ($_POST[$k] ?? '') : setting($k);
}
$page_title = 'Settings | Admin';
$active_side = 'settings';
include '../includes/admin-header.php';
?>
<div class="dash-topbar"><div class="dash-welcome"><h1>Settings</h1><p style="margin:0;">Contact details, payment numbers and social links.</p></div></div>
<div class="panel" style="max-width:720px;">
  <?php if ($error): ?><div class="flash flash-error" role="alert"><?php echo e($error); ?></div><?php endif; ?>
  <form method="post" action="settings.php">
    <?php echo csrf_field(); ?>
    <?php foreach (SETTING_KEYS as $k => $label): ?>
      <div class="field"><label for="s_<?php echo e($k); ?>"><?php echo e($label); ?></label>
        <input type="text" id="s_<?php echo e($k); ?>" name="<?php echo e($k); ?>" maxlength="500" value="<?php echo e($current[$k]); ?>"></div>
    <?php endforeach; ?>
    <button class="btn btn-deep">Save settings</button>
  </form>
</div>
<?php include '../includes/dash-footer.php'; ?>
