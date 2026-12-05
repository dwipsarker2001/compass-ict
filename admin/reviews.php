<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/engagement.php';

$base = '../';
$user = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int) ($_POST['review_id'] ?? 0);
    $action = (string) ($_POST['action'] ?? '');
    if (!csrf_verify()) {
        flash('error', 'Session expired — please try again.');
    } elseif (in_array($action, ['approve', 'reject'], true)) {
        $ok = set_review_status($id, $action === 'approve' ? 'approved' : 'rejected');
        flash($ok ? 'success' : 'error', $ok ? "Review #$id " . ($action === 'approve' ? 'approved' : 'rejected') . '.' : "Review #$id not found.");
    }
    redirect('admin/reviews.php?status=' . rawurlencode((string) ($_GET['status'] ?? 'pending')));
}

$status = (string) ($_GET['status'] ?? 'pending');
$rows = admin_reviews($status === 'all' ? '' : $status);
$page_title = 'Reviews | Admin';
$active_side = 'reviews';
include '../includes/admin-header.php';
?>

<div class="dash-topbar"><div class="dash-welcome"><h1>Reviews</h1><p style="margin:0;">Only approved reviews appear on the website.</p></div></div>
<div class="filter-bar">
  <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $k => $label): ?>
    <a href="?status=<?php echo $k; ?>" class="btn btn-sm <?php echo $status === $k ? 'btn-deep' : 'btn-ghost'; ?>"><?php echo $label; ?></a>
  <?php endforeach; ?>
</div>

<div class="panel" style="padding:0;"><div class="table-wrap"><table>
  <thead><tr><th>Student</th><th>Course</th><th>Rating</th><th>Review</th><th>Status</th><th>Action</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?php echo e($r['full_name']); ?></td>
      <td><?php echo e($r['course_title']); ?></td>
      <td><?php echo str_repeat('★', (int) $r['rating']) . str_repeat('☆', 5 - (int) $r['rating']); ?></td>
      <td style="max-width:320px;"><?php echo nl2br(e($r['review_text'])); ?></td>
      <td><span class="status-pill <?php echo ['pending' => 'pending', 'approved' => 'pass', 'rejected' => 'fail'][$r['status']]; ?>"><?php echo e($r['status']); ?></span></td>
      <td>
        <form method="post" style="display:flex; gap:6px;">
          <?php echo csrf_field(); ?><input type="hidden" name="review_id" value="<?php echo (int) $r['id']; ?>">
          <?php if ($r['status'] !== 'approved'): ?><button name="action" value="approve" class="btn btn-deep btn-sm">Approve</button><?php endif; ?>
          <?php if ($r['status'] !== 'rejected'): ?><button name="action" value="reject" class="btn btn-ghost btn-sm">Reject</button><?php endif; ?>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" style="text-align:center; color:var(--muted);">No reviews here.</td></tr><?php endif; ?>
  </tbody></table></div></div>

<?php include '../includes/dash-footer.php'; ?>
