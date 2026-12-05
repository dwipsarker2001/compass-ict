<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/account.php';

$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'সেশনের মেয়াদ শেষ হয়েছে। পেজ রিফ্রেশ করে আবার চেষ্টা করুন।';
    } else {
        $error = save_contact_message($_POST);
        if ($error === null) {
            flash('success', 'ধন্যবাদ! আপনার বার্তা পাঠানো হয়েছে। আমরা শীঘ্রই যোগাযোগ করব।');
            redirect('pages/contact.php');
        }
    }
}

$base = '../';
$page_title = 'যোগাযোগ | Compass ICT with Kamran Sir';
$meta_desc  = 'Compass ICT with Kamran Sir-এর সাথে যোগাযোগ করুন — কোর্স, পেমেন্ট বা যেকোনো প্রশ্নের জন্য।';
$active = 'contact';
$email = setting('contact_email');
$phone = setting('contact_phone');
include '../includes/header.php';
?>

<section class="page-header">
  <div class="container">
    <div class="breadcrumb bn"><a href="../index.php">হোম</a> / যোগাযোগ</div>
    <h1 class="bn-head">যোগাযোগ করুন</h1>
    <p style="color:#DCEAF6; margin-bottom:0;" class="bn">কোর্স, পেমেন্ট বা যেকোনো প্রশ্ন — আমাদের লিখুন।</p>
  </div>
</section>

<section class="section">
  <div class="container split" style="align-items:flex-start;">
    <div class="panel bn">
      <h3 class="bn-head" style="color:var(--blue-deep);">বার্তা পাঠান</h3>
      <?php if ($error): ?><div class="flash flash-error" role="alert"><?php echo e($error); ?></div><?php endif; ?>
      <form method="post" action="contact.php">
        <?php echo csrf_field(); ?>
        <div class="field-row">
          <div class="field"><label for="name">আপনার নাম</label><input type="text" id="name" name="name" maxlength="100" value="<?php echo old('name'); ?>" autocomplete="name" required></div>
          <div class="field"><label for="email">ইমেইল</label><input type="email" id="email" name="email" maxlength="150" value="<?php echo old('email'); ?>" autocomplete="email" required></div>
        </div>
        <div class="field"><label for="subject">বিষয় (ঐচ্ছিক)</label><input type="text" id="subject" name="subject" maxlength="200" value="<?php echo old('subject'); ?>"></div>
        <div class="field"><label for="message">আপনার বার্তা</label><textarea id="message" name="message" rows="6" minlength="10" maxlength="3000" required style="width:100%; border:1.5px solid var(--line); border-radius:10px; padding:12px; font-family:inherit;"><?php echo old('message'); ?></textarea></div>
        <!-- honeypot: hidden from people, bots fill it in -->
        <div style="position:absolute; left:-9999px;" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <button type="submit" class="btn btn-orange btn-block">বার্তা পাঠান</button>
      </form>
    </div>

    <aside class="panel bn">
      <h3 class="bn-head" style="color:var(--blue-deep);">সরাসরি যোগাযোগ</h3>
      <?php if ($email !== ''): ?><p>✉ <a href="mailto:<?php echo e($email); ?>"><?php echo e($email); ?></a></p><?php endif; ?>
      <?php if ($phone !== ''): ?><p>📞 <a href="tel:<?php echo e(preg_replace('/[^0-9+]/', '', $phone)); ?>"><?php echo e($phone); ?></a></p><?php endif; ?>
      <p style="color:var(--muted); font-size:.9rem;">পেমেন্ট বা কোর্স সংক্রান্ত সমস্যা হলে আপনার Transaction ID ও নাম বার্তায় লিখে দিন।</p>
      <p><a href="faq.php" class="btn btn-ghost btn-sm">সাধারণ জিজ্ঞাসা দেখুন</a></p>
    </aside>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
