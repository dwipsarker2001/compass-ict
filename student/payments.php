<?php
require_once __DIR__ . '/../includes/payments.php';

$base = '../';
$page_title = 'পেমেন্ট ইতিহাস | Compass ICT';
$active_side = 'payments';
include '../includes/student-header.php';   // enforces student role, sets $user

$rows = student_payments((int) $user['student_id']);
$labels = ['pending' => ['যাচাই চলছে', 'pending'], 'verified' => ['যাচাই সম্পন্ন', 'pass'], 'failed' => ['বাতিল', 'fail']];
?>

<div class="dash-topbar">
  <div class="dash-welcome bn"><h1>পেমেন্ট ইতিহাস</h1><p style="margin:0;">আপনার সকল পেমেন্ট ও যাচাইয়ের অবস্থা।</p></div>
  <a href="../pages/packages.php" class="btn btn-orange bn btn-sm">প্যাকেজ দেখুন</a>
</div>

<?php if (!$rows): ?>
  <div class="panel bn" style="text-align:center; color:var(--muted);">এখনো কোনো পেমেন্ট নেই।</div>
<?php else: ?>
<div class="panel" style="padding:0;">
  <div class="table-wrap">
    <table>
      <thead><tr><th>আইটেম</th><th>পরিমাণ</th><th>পদ্ধতি</th><th>TrxID</th><th>অবস্থা</th><th>তারিখ</th></tr></thead>
      <tbody class="bn">
        <?php foreach ($rows as $r): [$text, $cls] = $labels[$r['status']]; ?>
        <tr>
          <td><?php echo e($r['course_title'] ?? $r['package_name'] ?? '—'); ?></td>
          <td>৳<?php echo e(number_format((float) $r['amount'], 0)); ?></td>
          <td><?php echo e(strtoupper($r['method'])); ?></td>
          <td><?php echo e($r['transaction_id']); ?></td>
          <td><span class="status-pill <?php echo $cls; ?>"><?php echo $text; ?></span>
            <?php if ($r['status'] === 'failed' && $r['rejection_note']): ?><div style="font-size:.76rem; color:var(--muted);"><?php echo e($r['rejection_note']); ?></div><?php endif; ?></td>
          <td><?php echo e(date('d M Y', strtotime($r['paid_at']))); ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<?php include '../includes/dash-footer.php'; ?>
