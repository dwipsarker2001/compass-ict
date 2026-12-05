<?php
// PUBLIC page — anyone holding a certificate ID or scanning its QR code can verify it.
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/engagement.php';

$base = '../';
$page_title = 'সার্টিফিকেট যাচাই | Compass ICT with Kamran Sir';
$active = '';
$id   = trim((string) ($_GET['id'] ?? ''));
$cert = $id !== '' ? get_certificate_by_code($id) : null;
include '../includes/header.php';
?>

<section class="section">
  <div class="container">
    <div class="panel" style="max-width:640px; margin:0 auto; text-align:center;">
      <form method="get" action="" class="bn" style="display:flex; gap:8px; margin-bottom:22px;">
        <input type="text" name="id" value="<?php echo e($id); ?>" placeholder="Certificate ID (যেমন CICT-2026-XXXXXXXX)" maxlength="40" style="flex:1; padding:12px 14px; border:1.5px solid var(--line); border-radius:10px;">
        <button class="btn btn-deep">যাচাই করুন</button>
      </form>

      <?php if ($cert): ?>
        <div class="badge badge-green" style="margin-bottom:16px;">✔ Verified Certificate</div>
        <h2 class="bn-head" style="color:var(--blue-deep);">সার্টিফিকেট যাচাই সফল হয়েছে</h2>
        <div style="border:2px solid var(--ice); border-radius:16px; padding:30px; margin:24px 0;" class="bn">
          <p style="margin-bottom:6px; color:var(--muted); font-size:.85rem;">এই সার্টিফিকেটটি প্রদান করা হয়েছে</p>
          <h3 class="bn-head" style="color:var(--blue-deep); margin-bottom:4px;"><?php echo e($cert['student_name']); ?></h3>
          <p style="margin-bottom:18px;"><?php echo e($cert['course_title']); ?> কোর্স সফলভাবে সম্পন্ন করার জন্য</p>
          <div class="course-meta" style="justify-content:center;">
            <span>Certificate ID: <?php echo e($cert['certificate_code']); ?></span>
            <span>Instructor: <?php echo e($cert['instructor_name'] ?? 'Md. Kamran Ahmad'); ?></span>
            <span>Issued: <?php echo e(date('d M Y', strtotime($cert['issued_date']))); ?></span>
          </div>
        </div>
      <?php elseif ($id !== ''): ?>
        <div class="flash flash-error bn" role="alert">এই ID-এর কোনো সার্টিফিকেট পাওয়া যায়নি। ID টি আবার ঠিকভাবে লিখে চেষ্টা করুন।</div>
      <?php else: ?>
        <p class="bn" style="color:var(--muted);">যাচাই করতে সার্টিফিকেটের ID লিখুন বা QR কোড স্ক্যান করুন।</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<?php include '../includes/footer.php'; ?>
