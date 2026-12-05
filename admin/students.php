<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/admin.php';

$base = '../';
$user = require_role('admin');

if (admin_post()) {
    $uid = (int) ($_POST['user_id'] ?? 0);
    $to  = ($_POST['status'] ?? '') === 'banned' ? 'banned' : 'active';
    // only students can be changed here — never another admin or yourself
    $n = db_run("UPDATE users SET status = ? WHERE id = ? AND role = 'student'", [$to, $uid])->rowCount();
    flash($n ? 'success' : 'error', $n ? "Student #$uid set to $to." : 'Nothing changed.');
    redirect('admin/students.php' . (!empty($_GET['q']) ? '?q=' . rawurlencode((string) $_GET['q']) : ''));
}

$q = trim((string) ($_GET['q'] ?? ''));
$where = "u.role = 'student'";
$params = [];
if ($q !== '') {
    $where .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
    $like = '%' . $q . '%';
    $params = [$like, $like, $like];
}
$rows = db_all(
    "SELECT u.id, u.full_name, u.email, u.phone, u.status, u.created_at, s.academic_level, s.institution,
            (SELECT COUNT(*) FROM enrollments e WHERE e.student_id = s.id) AS courses
       FROM users u LEFT JOIN students s ON s.user_id = u.id
      WHERE $where ORDER BY u.created_at DESC, u.id DESC LIMIT 200",
    $params
);

$page_title = 'Students | Admin';
$active_side = 'students';
include '../includes/admin-header.php';
?>
<div class="dash-topbar"><div class="dash-welcome"><h1>Students</h1><p style="margin:0;"><?php echo count($rows); ?> shown (max 200)</p></div></div>

<form method="get" class="filter-bar"><input type="text" name="q" class="grow" value="<?php echo e($q); ?>" placeholder="Search name, email or mobile"><button class="btn btn-deep btn-sm">Search</button></form>

<div class="panel" style="padding:0;"><div class="table-wrap"><table>
  <thead><tr><th>Name</th><th>Email / Mobile</th><th>Level</th><th>Institution</th><th>Courses</th><th>Joined</th><th>Status</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?php echo e($r['full_name']); ?></td>
      <td><?php echo e($r['email']); ?><div style="font-size:.76rem; color:var(--muted);"><?php echo e($r['phone']); ?></div></td>
      <td><?php echo e(strtoupper((string) $r['academic_level'])); ?></td><td><?php echo e($r['institution']); ?></td>
      <td><?php echo (int) $r['courses']; ?></td><td><?php echo e(date('d M Y', strtotime($r['created_at']))); ?></td>
      <td><span class="status-pill <?php echo $r['status'] === 'active' ? 'pass' : 'fail'; ?>"><?php echo e($r['status']); ?></span></td>
      <td>
        <form method="post" style="display:inline;"><?php echo csrf_field(); ?><input type="hidden" name="user_id" value="<?php echo (int) $r['id']; ?>">
          <?php if ($r['status'] === 'banned'): ?><button name="status" value="active" class="btn btn-ghost btn-sm">Reactivate</button>
          <?php else: ?><button name="status" value="banned" class="btn btn-ghost btn-sm" onclick="return confirm('Suspend this student? They will be signed out on their next page load.');">Suspend</button><?php endif; ?>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8" style="text-align:center; color:var(--muted);">No students found.</td></tr><?php endif; ?>
  </tbody></table></div></div>
<?php include '../includes/dash-footer.php'; ?>
