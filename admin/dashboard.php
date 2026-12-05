<?php
$base = '../';
$page_title = 'Admin Dashboard | Compass ICT';
$active_side = 'dashboard';
include '../includes/admin-header.php';   // enforces admin role

// Live counts. Revenue counts only payments verified server-side.
$stats = [
    ['🎓', 'Total Students',    (int) db_val("SELECT COUNT(*) FROM users WHERE role = 'student'")],
    ['📚', 'Total Courses',     (int) db_val('SELECT COUNT(*) FROM courses')],
    ['🎟', 'Total Enrollments', (int) db_val('SELECT COUNT(*) FROM enrollments')],
    ['📝', 'Total Exams',       (int) db_val('SELECT COUNT(*) FROM exams')],
    ['🗂', 'Total Questions',   (int) db_val('SELECT COUNT(*) FROM questions')],
    ['✍️', 'Exam Attempts',     (int) db_val('SELECT COUNT(*) FROM attempts')],
    ['💰', 'Total Revenue',     '৳' . number_format((float) db_val("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'verified'"), 0)],
];

$recent = db_all(
    "SELECT u.full_name, u.email, u.created_at, s.academic_level
       FROM users u
       LEFT JOIN students s ON s.user_id = u.id
      WHERE u.role = 'student'
      ORDER BY u.created_at DESC, u.id DESC
      LIMIT 8"
);
$levels = ['hsc' => 'HSC', 'degree' => 'Degree', 'honours' => 'Honours'];
?>

<?php
$demoHash = '$2y$10$EvBFFGsxZYtjbf/.RW4feuahk30bmRcD2wzrFfnIcrBKGx625nXsm';   // hash of the published demo password
$demoAccounts = db_all('SELECT email FROM users WHERE password_hash = ?', [$demoHash]);
?>
<?php if ($demoAccounts): ?>
<div class="flash flash-error" role="alert"><strong>Security:</strong> demo accounts still use the published demo password (Password123). Change or delete them before going live: <?php echo e(implode(', ', array_column($demoAccounts, 'email'))); ?></div>
<?php endif; ?>

<div class="dash-topbar">
  <div class="dash-welcome">
    <h1>Welcome, <?php echo e($user['full_name']); ?></h1>
    <p style="margin:0;">Platform overview</p>
  </div>
</div>

<div class="kpi-grid">
  <?php foreach ($stats as [$icon, $label, $value]): ?>
  <div class="kpi-card">
    <div class="kpi-icon" style="background:var(--ice);"><?php echo $icon; ?></div>
    <strong><?php echo e($value); ?></strong><span><?php echo e($label); ?></span>
  </div>
  <?php endforeach; ?>
</div>

<div class="panel">
  <div class="panel-head"><h3>Recent registrations</h3></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Name</th><th>Email</th><th>Level</th><th>Joined</th></tr></thead>
      <tbody>
        <?php foreach ($recent as $r): ?>
        <tr>
          <td><?php echo e($r['full_name']); ?></td>
          <td><?php echo e($r['email']); ?></td>
          <td><?php echo e($levels[$r['academic_level']] ?? '—'); ?></td>
          <td><?php echo e(date('d M Y', strtotime($r['created_at']))); ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$recent): ?><tr><td colspan="4">No students yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include '../includes/dash-footer.php'; ?>
