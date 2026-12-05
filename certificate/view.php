<?php
// Printable certificate — visible only to its owner (or an admin).
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/engagement.php';

$user = require_login();
$cert = get_certificate_by_code((string) ($_GET['id'] ?? ''));
if ($cert === null || ($user['role'] !== 'admin' && (int) $cert['student_id'] !== (int) ($user['student_id'] ?? 0))) {
    flash('error', 'সার্টিফিকেটটি খুঁজে পাওয়া যায়নি।');
    redirect(dashboard_path($user['role']));
}
$verifyUrl = certificate_verify_url($cert['certificate_code']);
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Certificate — <?php echo e($cert['certificate_code']); ?></title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="cert-body">
  <div class="cert-actions"><button onclick="window.print()" class="btn btn-orange">প্রিন্ট / PDF সংরক্ষণ</button> <a href="../student/certificates.php" class="btn btn-ghost">← ফিরে যান</a></div>

  <div class="cert-sheet">
    <div class="cert-border">
      <div class="cert-brand">COMPASS ICT <small>with Kamran Sir</small></div>
      <div class="cert-title bn">সার্টিফিকেট অব কমপ্লিশন</div>
      <p class="bn cert-line">এই মর্মে প্রত্যয়ন করা যাচ্ছে যে</p>
      <div class="cert-name bn"><?php echo e($cert['student_name']); ?></div>
      <p class="bn cert-line"><strong><?php echo e($cert['course_title']); ?></strong> কোর্সটি সফলভাবে সম্পন্ন করেছেন।</p>

      <div class="cert-foot">
        <div class="bn"><div class="cert-label">সম্পন্নের তারিখ</div><strong><?php echo e(date('d F Y', strtotime($cert['issued_date']))); ?></strong>
          <div class="cert-label" style="margin-top:10px;">Certificate ID</div><strong><?php echo e($cert['certificate_code']); ?></strong></div>
        <div class="cert-sign bn"><div class="cert-signline"></div><strong><?php echo e($cert['instructor_name'] ?? 'Md. Kamran Ahmad'); ?></strong><div class="cert-label">Instructor</div></div>
        <div style="text-align:center;"><div id="qr"></div><div class="cert-label" style="margin-top:6px;">স্ক্যান করে যাচাই করুন</div></div>
      </div>
    </div>
  </div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
  <script>
    if (window.QRCode) {
      new QRCode(document.getElementById('qr'), { text: <?php echo json_encode($verifyUrl, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP); ?>, width: 110, height: 110 });
    } else {
      document.getElementById('qr').textContent = 'QR লোড হয়নি (ইন্টারনেট প্রয়োজন)';
    }
  </script>
</body>
</html>
