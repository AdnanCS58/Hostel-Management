<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['student']);
$pageTitle = 'Apply Leave';
$activePage = 'leave';

$stmt = $pdo->prepare('SELECT id FROM students WHERE user_id = :uid');
$stmt->execute(['uid' => $user['id']]);
$studentId = $stmt->fetchColumn();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $from = $_POST['from_date'] ?? '';
    $to = $_POST['to_date'] ?? '';
    $reason = trim($_POST['reason'] ?? '');

    if (!$from || !$to || strtotime($to) < strtotime($from)) {
        $errors[] = 'Please provide a valid date range.';
    } elseif (!$reason) {
        $errors[] = 'Please provide a reason for your leave.';
    } else {
        $pdo->prepare('INSERT INTO leave_applications (student_id, from_date, to_date, reason) VALUES (:sid, :from, :to, :reason)')
            ->execute(['sid' => $studentId, 'from' => $from, 'to' => $to, 'reason' => $reason]);
        log_activity($pdo, $user['id'], 'Applied for leave', 'leave');
        set_flash('success', 'Leave application submitted.');
        redirect('student/leave.php');
    }
}

$leaves = $pdo->prepare('SELECT * FROM leave_applications WHERE student_id = :sid ORDER BY created_at DESC');
$leaves->execute(['sid' => $studentId]);
$leaves = $leaves->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $e) echo clean($e); ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Apply for Leave</div>
      <div class="card-body">
        <form method="POST">
          <?= csrf_field() ?>
          <div class="mb-2"><label class="form-label small">From Date</label><input type="date" name="from_date" class="form-control" required></div>
          <div class="mb-2"><label class="form-label small">To Date</label><input type="date" name="to_date" class="form-control" required></div>
          <div class="mb-2"><label class="form-label small">Reason</label><textarea name="reason" class="form-control" rows="3" required></textarea></div>
          <button class="btn btn-success w-100">Submit Application</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Leave History</div>
      <div class="card-body p-0">
        <table class="table mb-0">
          <thead><tr><th class="ps-3">From</th><th>To</th><th>Reason</th><th class="pe-3">Status</th></tr></thead>
          <tbody>
            <?php if (!$leaves): ?><tr><td colspan="4" class="text-center text-muted py-4">No leave applications yet.</td></tr><?php endif; ?>
            <?php foreach ($leaves as $l): ?>
              <tr><td class="ps-3"><?= format_date($l['from_date']) ?></td><td><?= format_date($l['to_date']) ?></td>
                  <td><?= clean($l['reason']) ?></td><td class="pe-3"><?= status_badge($l['status']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
