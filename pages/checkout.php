<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/courses.php';
require_once __DIR__ . '/../includes/payments.php';

$base = '../';
$user = require_role('student');
$sid  = (int) $user['student_id'];

// --- Resolve what is being bought (price always comes from the DB) -------------
$course = $package = null;
if (isset($_REQUEST['course'])) {
    $course = get_course_by_slug((string) $_REQUEST['course']);
} elseif (isset($_REQUEST['package'])) {
    $package = get_purchasable_package((int) $_REQUEST['package']);
}
if ($course === null && $package === null) {
    flash('error', 'কেনার জন্য কোনো কোর্স বা প্যাকেজ নির্বাচন করা হয়নি।');
    redirect('pages/courses.php');
}
$itemTitle = $course ? $course['title'] : $package['name'];
$amount    = $course ? effective_price($course['price'], $course['discount_price']) : effective_price($package['price'], $package['discount_price']);
$self      = $course ? 'checkout.php?course=' . rawurlencode($course['slug']) : 'checkout.php?package=' . (int) $package['id'];

if ($course !== null && $amount <= 0) {          // free course: no payment needed
    redirect('pages/course-details.php?slug=' . rawurlencode($course['slug']));
}
if ($course !== null && is_enrolled($sid, (int) $course['id'])) {
    flash('info', 'আপনি ইতোমধ্যে এই কোর্সে এনরোল করা আছেন।');
    redirect('student/course-view.php?slug=' . rawurlencode($course['slug']));
}

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'সেশনের মেয়াদ শেষ হয়েছে। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $res = create_payment(
            $sid,
            (string) ($_POST['method'] ?? ''),
            (string) ($_POST['transaction_id'] ?? ''),
            $course ? (int) $course['id'] : null,
            $package ? (int) $package['id'] : null
        );
        if ($res['ok']) {
            flash('success', 'পেমেন্ট জমা হয়েছে। যাচাই সম্পন্ন হলেই আপনার অ্যাক্সেস চালু হবে।');
            redirect('student/payments.php');
        }
        $error = $res['error'];
    }
}

$numbers = ['bkash' => setting('bkash_number'), 'nagad' => setting('nagad_number')];
$page_title = 'চেকআউট | Compass ICT';
$active = 'courses';
include '../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="breadcrumb bn"><a href="../index.php">হোম</a> / চেকআউট</div>
    <h1 class="bn-head">চেকআউট</h1>
  </div>
</section>

<section class="section">
  <div class="container split" style="align-items:flex-start;">
    <div class="panel bn">
      <h3 class="bn-head" style="color:var(--blue-deep);">পেমেন্ট করুন</h3>
      <?php if ($error): ?><div class="flash flash-error" role="alert"><?php echo e($error); ?></div><?php endif; ?>

      <ol style="padding-left:20px; line-height:1.9; color:var(--muted);">
        <li>নিচের যেকোনো নম্বরে <strong style="color:var(--dark);">৳<?php echo e(number_format($amount, 0)); ?></strong> <em>Send Money</em> করুন।</li>
        <li>বার্তায় প্রাপ্ত <strong style="color:var(--dark);">Transaction ID (TrxID)</strong> নিচে লিখে জমা দিন।</li>
        <li>আমরা যাচাই করার পর আপনার কোর্স চালু হবে।</li>
      </ol>
      <p style="background:var(--bg-light); padding:12px 14px; border-radius:10px;">
        bKash: <strong><?php echo e($numbers['bkash']); ?></strong> &nbsp;•&nbsp; Nagad: <strong><?php echo e($numbers['nagad']); ?></strong>
      </p>
      <p style="font-size:.85rem; color:var(--muted);"><?php echo e(setting('payment_note')); ?></p>

      <form method="post" action="<?php echo e($self); ?>">
        <?php echo csrf_field(); ?>
        <div class="field">
          <label>পেমেন্ট পদ্ধতি</label>
          <label style="display:block;"><input type="radio" name="method" value="bkash"<?php echo ($_POST['method'] ?? 'bkash') === 'bkash' ? ' checked' : ''; ?>> bKash</label>
          <label style="display:block;"><input type="radio" name="method" value="nagad"<?php echo ($_POST['method'] ?? '') === 'nagad' ? ' checked' : ''; ?>> Nagad</label>
          <label style="display:block; color:var(--muted);"><input type="radio" name="method" value="card" disabled> কার্ড (শীঘ্রই আসছে)</label>
        </div>
        <div class="field">
          <label for="transaction_id">Transaction ID (TrxID)</label>
          <input type="text" id="transaction_id" name="transaction_id" maxlength="20" value="<?php echo old('transaction_id'); ?>" placeholder="যেমন: 8N7A6B5C4D" autocomplete="off" required>
        </div>
        <button type="submit" class="btn btn-orange btn-block">পেমেন্ট জমা দিন</button>
      </form>
    </div>

    <aside class="panel bn">
      <h3 class="bn-head" style="color:var(--blue-deep);">অর্ডার সারাংশ</h3>
      <p style="margin:0 0 6px;"><strong><?php echo e($itemTitle); ?></strong></p>
      <?php if ($package): ?>
        <p style="color:var(--muted); font-size:.88rem; margin:0 0 10px;"><?php echo e($package['description']); ?></p>
        <?php if ($package['type'] === 'monthly_subscription'): ?>
          <p style="font-size:.88rem;">সব কোর্সে <?php echo (int) SUBSCRIPTION_DAYS; ?> দিনের অ্যাক্সেস।</p>
        <?php else: foreach ($package['courses'] as $pc): ?>
          <div style="font-size:.88rem;">✓ <?php echo e($pc['title']); ?></div>
        <?php endforeach; endif; ?>
      <?php else: ?>
        <p style="font-size:.88rem; color:var(--muted);"><?php echo (int) COURSE_ACCESS_DAYS; ?> দিনের অ্যাক্সেস।</p>
      <?php endif; ?>
      <div class="course-price" style="margin-top:14px;"><strong style="font-size:1.6rem;">৳<?php echo e(number_format($amount, 0)); ?></strong></div>
    </aside>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
