<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/payments.php';

$base = '../';
$user = require_role('admin');   // admins only — this page grants paid access

// --- Verify / reject (POST + CSRF, then redirect before any HTML) ---------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int) ($_POST['payment_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    if (!csrf_verify()) {
        flash('error', 'Session expired — please try again.');
    } elseif ($action === 'verify') {
        $ok = verify_payment($id);
        flash($ok ? 'success' : 'error', $ok ? "Payment #$id verified — access granted." : "Payment #$id could not be verified (already processed?).");
    } elseif ($action === 'reject') {
        $ok = reject_payment($id, (string) ($_POST['note'] ?? ''));
        flash($ok ? 'success' : 'error', $ok ? "Payment #$id rejected." : "Payment #$id could not be rejected (already processed?).");
    }
    redirect('admin/payments.php' . (isset($_GET['status']) ? '?status=' . rawurlencode((string) $_GET['status']) : ''));
}

$status = (string) ($_GET['status'] ?? 'pending');
$rows   = admin_payments($status === 'all' ? '' : $status);
$page_title = 'Payments | Admin';
$active_side = 'payments';
include '../includes/admin-header.php';
?>

<div class="dash-topbar"><div class="dash-welcome"><h1>Payments</h1><p style="margin:0;">Check each TrxID in your bKash/Nagad app (amount + sender) before verifying.</p></div></div>

<div class="filter-bar">
  <?php foreach (['pending' => 'Pending', 'verified' => 'Verified', 'failed' => 'Rejected', 'all' => 'All'] as $k => $label): ?>
    <a href="?status=<?php echo $k; ?>" class="btn btn-sm <?php echo $status === $k ? 'btn-deep' : 'btn-ghost'; ?>"><?php echo $label; ?></a>
  <?php endforeach; ?>
</div>

<div class="panel" style="padding:0;">
  <div class="table-wrap">
    <table>
      <thead><tr><th>#</th><th>Student</th><th>Item</th><th>Amount</th><th>Method</th><th>TrxID</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><?php echo (int) $r['id']; ?></td>
          <td><?php echo e($r['full_name']); ?><div style="font-size:.76rem; color:var(--muted);"><?php echo e($r['email']); ?></div></td>
          <td><?php echo e($r['course_title'] ?? $r['package_name'] ?? '—'); ?></td>
          <td>৳<?php echo e(number_format((float) $r['amount'], 0)); ?></td>
          <td><?php echo e(strtoupper($r['method'])); ?></td>
          <td><strong><?php echo e($r['transaction_id']); ?></strong></td>
          <td><span class="status-pill <?php echo ['pending' => 'pending', 'verified' => 'pass', 'failed' => 'fail'][$r['status']]; ?>"><?php echo e($r['status']); ?></span></td>
          <td><?php echo e(date('d M Y H:i', strtotime($r['paid_at']))); ?></td>
          <td>
            <?php if ($r['status'] === 'pending'): ?>
            <form method="post" style="display:flex; gap:6px; flex-wrap:wrap;">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="payment_id" value="<?php echo (int) $r['id']; ?>">
              <button name="action" value="verify" class="btn btn-deep btn-sm" onclick="return confirm('Verified this TrxID and amount in the bKash/Nagad app?');">Verify</button>
              <input type="text" name="note" placeholder="Reject reason" style="width:120px; padding:6px 8px; border:1px solid var(--line); border-radius:8px;">
              <button name="action" value="reject" class="btn btn-ghost btn-sm">Reject</button>
            </form>
            <?php else: ?>—<?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="9" style="text-align:center; color:var(--muted);">No payments here.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/dash-footer.php'; ?>
