<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/engagement.php';

$base = '../';
$user = require_role('admin');
$rows = admin_certificates();
$page_title = 'Certificates | Admin';
$active_side = 'certificates';
include '../includes/admin-header.php';
?>

<div class="dash-topbar"><div class="dash-welcome"><h1>Certificates</h1><p style="margin:0;">Issued automatically when a student completes 100% of a course.</p></div></div>

<div class="panel" style="padding:0;"><div class="table-wrap"><table>
  <thead><tr><th>Certificate ID</th><th>Student</th><th>Course</th><th>Issued</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><strong><?php echo e($r['certificate_code']); ?></strong></td><td><?php echo e($r['student_name']); ?></td><td><?php echo e($r['course_title']); ?></td>
      <td><?php echo e($r['issued_date']); ?></td>
      <td style="white-space:nowrap;"><a href="../certificate/view.php?id=<?php echo e(rawurlencode($r['certificate_code'])); ?>" class="btn btn-ghost btn-sm">View</a>
        <a href="../certificate/verify.php?id=<?php echo e(rawurlencode($r['certificate_code'])); ?>" class="btn btn-ghost btn-sm">Verify page</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" style="text-align:center; color:var(--muted);">No certificates issued yet.</td></tr><?php endif; ?>
  </tbody></table></div></div>

<?php include '../includes/dash-footer.php'; ?>
