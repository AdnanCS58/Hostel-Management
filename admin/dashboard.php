<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['super_admin', 'hostel_manager']);
$pageTitle = 'Dashboard';
$activePage = 'dashboard';

// ---- Live stats ----
$totalStudents      = (int) $pdo->query("SELECT COUNT(*) FROM students WHERE status IN ('active','approved')")->fetchColumn();
$occupiedRooms      = (int) $pdo->query("SELECT COUNT(*) FROM rooms WHERE status IN ('full','partially_occupied')")->fetchColumn();
$availableRooms     = (int) $pdo->query("SELECT COUNT(*) FROM rooms WHERE status = 'vacant'")->fetchColumn();
$pendingComplaints  = (int) $pdo->query("SELECT COUNT(*) FROM complaints WHERE status IN ('pending','processing')")->fetchColumn();
$visitorsToday      = (int) $pdo->query("SELECT COUNT(*) FROM visitors WHERE DATE(check_in) = CURDATE()")->fetchColumn();
$monthlyIncome      = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='verified' AND MONTH(paid_at)=MONTH(CURDATE()) AND YEAR(paid_at)=YEAR(CURDATE())")->fetchColumn();
$pendingPayments    = (float) $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM invoices WHERE status IN ('unpaid','partial','overdue')")->fetchColumn();
$pendingApprovals   = (int) $pdo->query("SELECT COUNT(*) FROM students WHERE status = 'pending'")->fetchColumn();
$pendingStaffCount  = $user['role'] === 'super_admin'
    ? (int) $pdo->query("SELECT COUNT(*) FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name IN ('super_admin','hostel_manager','security_guard') AND u.status='pending'")->fetchColumn()
    : 0;

// ---- Chart data: monthly revenue (last 6 months) ----
$revenueStmt = $pdo->query("
  SELECT DATE_FORMAT(paid_at, '%Y-%m') AS ym, SUM(amount) AS total
  FROM payments WHERE status = 'verified' AND paid_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
  GROUP BY ym ORDER BY ym
");
$revenueRows = $revenueStmt->fetchAll();
$revenueLabels = []; $revenueData = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-$i months"));
    $revenueLabels[] = date('M Y', strtotime($ym . '-01'));
    $match = array_values(array_filter($revenueRows, fn($r) => $r['ym'] === $ym));
    $revenueData[] = $match ? (float) $match[0]['total'] : 0;
}

// ---- Chart data: room occupancy ----
$occStmt = $pdo->query("SELECT status, COUNT(*) c FROM rooms GROUP BY status");
$occRows = $occStmt->fetchAll();
$occLabels = []; $occData = [];
foreach ($occRows as $r) { $occLabels[] = ucwords(str_replace('_',' ',$r['status'])); $occData[] = (int) $r['c']; }

// ---- Chart data: complaint statistics ----
$compStmt = $pdo->query("SELECT status, COUNT(*) c FROM complaints GROUP BY status");
$compRows = $compStmt->fetchAll();
$compLabels = []; $compData = [];
foreach ($compRows as $r) { $compLabels[] = ucwords($r['status']); $compData[] = (int) $r['c']; }

// ---- Chart data: student growth (last 6 months, cumulative signups) ----
$growthStmt = $pdo->query("
  SELECT DATE_FORMAT(admission_date, '%Y-%m') AS ym, COUNT(*) AS c
  FROM students WHERE admission_date IS NOT NULL AND admission_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
  GROUP BY ym ORDER BY ym
");
$growthRows = $growthStmt->fetchAll();
$growthLabels = []; $growthData = [];
for ($i = 5; $i >= 0; $i--) {
    $ym = date('Y-m', strtotime("-$i months"));
    $growthLabels[] = date('M Y', strtotime($ym . '-01'));
    $match = array_values(array_filter($growthRows, fn($r) => $r['ym'] === $ym));
    $growthData[] = $match ? (int) $match[0]['c'] : 0;
}

// ---- Recent activity ----
$recentActivity = $pdo->query("
  SELECT a.action, a.module, a.created_at, u.full_name
  FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id
  ORDER BY a.created_at DESC LIMIT 8
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<?php if ($pendingApprovals > 0): ?>
<div class="alert alert-warning d-flex align-items-center justify-content-between mb-3">
  <div><i class="bi bi-person-plus-fill me-2"></i><strong><?= $pendingApprovals ?></strong> student registration(s) awaiting your approval.</div>
  <a href="students.php?status=pending" class="btn btn-sm btn-warning">Review Now</a>
</div>
<?php endif; ?>

<?php if ($pendingStaffCount > 0): ?>
<div class="alert alert-warning d-flex align-items-center justify-content-between mb-4">
  <div><i class="bi bi-person-badge me-2"></i><strong><?= $pendingStaffCount ?></strong> staff (manager) registration(s) awaiting your approval.</div>
  <a href="users.php" class="btn btn-sm btn-warning">Review Now</a>
</div>
<?php endif; ?>

<div class="row g-3 mb-2">
  <div class="col-6 col-xl-3">
    <div class="stat-card d-flex align-items-center gap-3">
      <div class="stat-icon bg-navy"><i class="bi bi-people-fill"></i></div>
      <div><div class="stat-value"><?= $totalStudents ?></div><div class="stat-label">Total Students</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card d-flex align-items-center gap-3">
      <div class="stat-icon bg-emerald"><i class="bi bi-door-closed-fill"></i></div>
      <div><div class="stat-value"><?= $occupiedRooms ?></div><div class="stat-label">Occupied Rooms</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card d-flex align-items-center gap-3">
      <div class="stat-icon" style="background:#0ea5e9"><i class="bi bi-door-open-fill"></i></div>
      <div><div class="stat-value"><?= $availableRooms ?></div><div class="stat-label">Available Rooms</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card d-flex align-items-center gap-3">
      <div class="stat-icon" style="background:#f59e0b"><i class="bi bi-exclamation-circle-fill"></i></div>
      <div><div class="stat-value"><?= $pendingComplaints ?></div><div class="stat-label">Pending Complaints</div></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="stat-card d-flex align-items-center gap-3">
      <div class="stat-icon" style="background:#8b5cf6"><i class="bi bi-person-badge-fill"></i></div>
      <div><div class="stat-value"><?= $visitorsToday ?></div><div class="stat-label">Visitors Today</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card d-flex align-items-center gap-3">
      <div class="stat-icon bg-emerald"><i class="bi bi-cash-stack"></i></div>
      <div><div class="stat-value"><?= format_money($monthlyIncome) ?></div><div class="stat-label">Monthly Income</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card d-flex align-items-center gap-3">
      <div class="stat-icon" style="background:#ef4444"><i class="bi bi-hourglass-split"></i></div>
      <div><div class="stat-value"><?= format_money($pendingPayments) ?></div><div class="stat-label">Pending Payments</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card d-flex align-items-center gap-3">
      <div class="stat-icon bg-navy"><i class="bi bi-person-plus-fill"></i></div>
      <div><div class="stat-value"><?= $pendingApprovals ?></div><div class="stat-label">Pending Approvals</div></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">Monthly Revenue</div>
      <div class="card-body"><canvas id="revenueChart" height="220"></canvas></div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">Room Occupancy</div>
      <div class="card-body"><canvas id="occupancyChart" height="220"></canvas></div>
    </div>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">Complaint Statistics</div>
      <div class="card-body"><canvas id="complaintChart" height="220"></canvas></div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card h-100">
      <div class="card-header">Student Growth</div>
      <div class="card-body"><canvas id="growthChart" height="220"></canvas></div>
    </div>
  </div>
</div>

<div class="card">
  <div class="card-header">Recent Activity</div>
  <div class="card-body p-0">
    <table class="table mb-0">
      <thead><tr><th class="ps-3">User</th><th>Action</th><th>Module</th><th class="pe-3">When</th></tr></thead>
      <tbody>
        <?php if (!$recentActivity): ?>
          <tr><td colspan="4" class="text-center text-muted py-4">No activity recorded yet.</td></tr>
        <?php endif; ?>
        <?php foreach ($recentActivity as $a): ?>
          <tr>
            <td class="ps-3"><?= clean($a['full_name'] ?? 'System') ?></td>
            <td><?= clean($a['action']) ?></td>
            <td><span class="badge bg-light text-dark"><?= clean($a['module'] ?: '—') ?></span></td>
            <td class="pe-3 text-muted small"><?= format_date($a['created_at'], 'd M Y, h:i A') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
const chartFont = { family: "'Segoe UI', sans-serif" };
Chart.defaults.font = chartFont;

new Chart(document.getElementById('revenueChart'), {
  type: 'bar',
  data: {
    labels: <?= json_encode($revenueLabels) ?>,
    datasets: [{ label: 'Revenue (BDT)', data: <?= json_encode($revenueData) ?>, backgroundColor: '#10b981', borderRadius: 6 }]
  },
  options: { responsive: true, plugins: { legend: { display: false } } }
});

new Chart(document.getElementById('occupancyChart'), {
  type: 'doughnut',
  data: {
    labels: <?= json_encode($occLabels) ?>,
    datasets: [{ data: <?= json_encode($occData) ?>, backgroundColor: ['#10b981','#0ea5e9','#f59e0b','#94a3b8','#ef4444'] }]
  },
  options: { responsive: true }
});

new Chart(document.getElementById('complaintChart'), {
  type: 'pie',
  data: {
    labels: <?= json_encode($compLabels) ?>,
    datasets: [{ data: <?= json_encode($compData) ?>, backgroundColor: ['#f59e0b','#0ea5e9','#10b981','#94a3b8'] }]
  },
  options: { responsive: true }
});

new Chart(document.getElementById('growthChart'), {
  type: 'line',
  data: {
    labels: <?= json_encode($growthLabels) ?>,
    datasets: [{ label: 'New Students', data: <?= json_encode($growthData) ?>, borderColor: '#0f1f3d', backgroundColor: 'rgba(15,31,61,.08)', fill: true, tension: .35 }]
  },
  options: { responsive: true, plugins: { legend: { display: false } } }
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
