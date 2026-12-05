<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';

$base = '../';
$user = require_role('admin');

if (admin_post()) {
    $id = (int) ($_POST['id'] ?? 0);
    $sub = db_one("SELECT student_id, package_id FROM subscriptions WHERE id = ? AND status = 'active'", [$id]);
    if ($sub !== null) {
        // cancelling ends the plan and the access it granted (enrolments created by this package)
        db_run("UPDATE subscriptions SET status = 'cancelled' WHERE id = ?", [$id]);
        db_run("UPDATE enrollments SET expiry_date = CURDATE() WHERE student_id = ? AND package_id = ? AND (expiry_date IS NULL OR expiry_date > CURDATE())", [$sub['student_id'], $sub['package_id']]);
        notify_student((int) $sub['student_id'], 'আপনার সাবস্ক্রিপশন বাতিল করা হয়েছে', null, 'student/payments.php');
        flash('success', 'Subscription cancelled.');
    } else {
        flash('error', 'Subscription not found or already ended.');
    }
    redirect('admin/subscriptions.php');
}
db_run("UPDATE subscriptions SET status = 'expired' WHERE status = 'active' AND end_date < CURDATE()");   // keep statuses honest
$rows = db_all("SELECT sb.*, u.full_name, u.email, p.name AS package_name FROM subscriptions sb
                  JOIN students s ON s.id = sb.student_id JOIN users u ON u.id = s.user_id JOIN packages p ON p.id = sb.package_id
                 ORDER BY sb.id DESC LIMIT 200");
$page_title = 'Subscriptions | Admin';
$active_side = 'subscriptions';
include '../includes/admin-header.php';
?>
<div class="dash-topbar"><div class="dash-welcome"><h1>Subscriptions</h1><p style="margin:0;">Created automatically when a monthly-plan payment is verified.</p></div></div>
<div class="panel" style="padding:0;"><div class="table-wrap"><table>
  <thead><tr><th>Student</th><th>Plan</th><th>Start</th><th>End</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td><?php echo e($r['full_name']); ?><div style="font-size:.76rem; color:var(--muted);"><?php echo e($r['email']); ?></div></td><td><?php echo e($r['package_name']); ?></td><td><?php echo e($r['start_date']); ?></td><td><?php echo e($r['end_date']); ?></td>
      <td><span class="status-pill <?php echo $r['status'] === 'active' ? 'pass' : 'pending'; ?>"><?php echo e($r['status']); ?></span></td>
      <td><?php if ($r['status'] === 'active'): ?><form method="post"><?php echo csrf_field(); ?><input type="hidden" name="id" value="<?php echo (int) $r['id']; ?>"><button class="btn btn-ghost btn-sm" onclick="return confirm('Cancel this subscription and end the access it gave?');">Cancel</button></form><?php endif; ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" style="text-align:center; color:var(--muted);">No subscriptions yet.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php include '../includes/dash-footer.php'; ?>
