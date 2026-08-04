<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['student']);
$pageTitle = 'My Dashboard';
$activePage = 'dashboard';

$stmt = $pdo->prepare("SELECT s.*, r.room_number, r.rent_amount, h.name AS hostel_name
                        FROM students s
                        LEFT JOIN rooms r ON r.id = s.room_id
                        LEFT JOIN hostels h ON h.id = r.hostel_id
                        WHERE s.user_id = :uid");
$stmt->execute(['uid' => $user['id']]);
$student = $stmt->fetch();

$unpaidStmt = $pdo->prepare("SELECT COUNT(*) c, COALESCE(SUM(total_amount),0) total FROM invoices WHERE student_id = :sid AND status IN ('unpaid','partial','overdue')");
$unpaidStmt->execute(['sid' => $student['id'] ?? 0]);
$unpaid = $unpaidStmt->fetch();

$complaintStmt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE student_id = :sid AND status IN ('pending','processing')");
$complaintStmt->execute(['sid' => $student['id'] ?? 0]);
$openComplaints = (int) $complaintStmt->fetchColumn();

$notices = $pdo->query("SELECT * FROM notices WHERE publish_at <= NOW() ORDER BY is_pinned DESC, publish_at DESC LIMIT 5")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<?php if (!$student || $student['status'] === 'pending'): ?>
<div class="alert alert-warning">Your account is pending approval from the hostel manager. Some features are limited until you're approved.</div>
<?php endif; ?>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="stat-card d-flex align-items-center gap-3">
      <div class="stat-icon bg-navy"><i class="bi bi-door-open-fill"></i></div>
      <div><div class="stat-value"><?= clean($student['room_number'] ?? 'Not Assigned') ?></div><div class="stat-label">My Room</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card d-flex align-items-center gap-3">
      <div class="stat-icon" style="background:#ef4444"><i class="bi bi-cash-stack"></i></div>
      <div><div class="stat-value"><?= format_money((float) ($unpaid['total'] ?? 0)) ?></div><div class="stat-label">Due Balance</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card d-flex align-items-center gap-3">
      <div class="stat-icon" style="background:#f59e0b"><i class="bi bi-exclamation-circle-fill"></i></div>
      <div><div class="stat-value"><?= $openComplaints ?></div><div class="stat-label">Open Complaints</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card d-flex align-items-center gap-3">
      <div class="stat-icon bg-emerald"><i class="bi bi-shield-check"></i></div>
      <div><div class="stat-value"><?= clean(ucwords($student['status'] ?? 'pending')) ?></div><div class="stat-label">Account Status</div></div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">Quick Actions</div>
      <div class="card-body d-flex flex-wrap gap-2">
        <a href="payments.php" class="btn btn-success"><i class="bi bi-cash-coin me-1"></i>Pay Rent</a>
        <a href="complaints.php" class="btn btn-outline-success"><i class="bi bi-exclamation-circle me-1"></i>Submit Complaint</a>
        <a href="leave.php" class="btn btn-outline-success"><i class="bi bi-calendar-check me-1"></i>Apply Leave</a>
        <a href="my_qr.php" class="btn btn-outline-success"><i class="bi bi-qr-code me-1"></i>My QR Card</a>
      </div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">Notice Board</div>
      <div class="card-body">
        <?php if (!$notices): ?><p class="text-muted mb-0">No notices published yet.</p><?php endif; ?>
        <?php foreach ($notices as $n): ?>
          <div class="mb-2 pb-2 border-bottom">
            <?php if ($n['is_pinned']): ?><span class="badge bg-warning text-dark me-1">Pinned</span><?php endif; ?>
            <strong><?= clean($n['title']) ?></strong>
            <div class="text-muted small"><?= format_date($n['publish_at'], 'd M Y') ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
