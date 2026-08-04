<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['super_admin', 'hostel_manager']);
$pageTitle = 'Leave Requests';
$activePage = 'leave';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $leaveId = (int) $_POST['leave_id'];
    $decision = $_POST['decision']; // approved | rejected
    $pdo->prepare('UPDATE leave_applications SET status = :s, approved_by = :by WHERE id = :id')
        ->execute(['s' => $decision, 'by' => $user['id'], 'id' => $leaveId]);
    log_activity($pdo, $user['id'], ucfirst($decision) . " leave request #$leaveId", 'leave');
    set_flash('success', "Leave request $decision.");
    redirect('admin/leave.php');
}

$statusFilter = $_GET['status'] ?? '';
$sql = "SELECT l.*, s.student_code, u.full_name FROM leave_applications l
        JOIN students s ON s.id = l.student_id JOIN users u ON u.id = s.user_id WHERE 1=1";
$params = [];
if ($statusFilter) { $sql .= ' AND l.status = :status'; $params['status'] = $statusFilter; }
$sql .= ' ORDER BY l.created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$leaves = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="d-flex gap-2 mb-3">
  <a href="?" class="btn btn-sm <?= !$statusFilter ? 'btn-success' : 'btn-outline-secondary' ?>">All</a>
  <?php foreach (['pending','approved','rejected'] as $s): ?>
    <a href="?status=<?= $s ?>" class="btn btn-sm <?= $statusFilter===$s ? 'btn-success' : 'btn-outline-secondary' ?>"><?= ucfirst($s) ?></a>
  <?php endforeach; ?>
</div>

<div class="card">
  <div class="card-body p-0">
    <table class="table mb-0">
      <thead><tr><th class="ps-3">Student</th><th>From</th><th>To</th><th>Reason</th><th>Status</th><th class="pe-3">Action</th></tr></thead>
      <tbody>
        <?php if (!$leaves): ?><tr><td colspan="6" class="text-center text-muted py-4">No leave requests found.</td></tr><?php endif; ?>
        <?php foreach ($leaves as $l): ?>
          <tr>
            <td class="ps-3"><?= clean($l['full_name']) ?> (<?= clean($l['student_code']) ?>)</td>
            <td><?= format_date($l['from_date']) ?></td>
            <td><?= format_date($l['to_date']) ?></td>
            <td><?= clean($l['reason']) ?></td>
            <td><?= status_badge($l['status']) ?></td>
            <td class="pe-3">
              <?php if ($l['status'] === 'pending'): ?>
                <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="leave_id" value="<?= $l['id'] ?>"><input type="hidden" name="decision" value="approved">
                  <button class="btn btn-sm btn-success">Approve</button></form>
                <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="leave_id" value="<?= $l['id'] ?>"><input type="hidden" name="decision" value="rejected">
                  <button class="btn btn-sm btn-outline-danger">Reject</button></form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
