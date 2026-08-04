<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['security_guard']);
$pageTitle = 'Security Dashboard';
$activePage = 'dashboard';

$visitorsToday = (int) $pdo->query("SELECT COUNT(*) FROM visitors WHERE DATE(check_in) = CURDATE()")->fetchColumn();
$currentlyIn   = (int) $pdo->query("SELECT COUNT(*) FROM visitors WHERE check_in IS NOT NULL AND check_out IS NULL")->fetchColumn();
$scansToday    = (int) $pdo->query("SELECT COUNT(*) FROM qr_scan_logs WHERE DATE(scanned_at) = CURDATE()")->fetchColumn();
$blacklisted   = (int) $pdo->query("SELECT COUNT(*) FROM visitors WHERE is_blacklisted = 1")->fetchColumn();

$recentVisitors = $pdo->query("
  SELECT v.*, s.student_code, u.full_name AS student_name
  FROM visitors v
  JOIN students s ON s.id = v.student_id
  JOIN users u ON u.id = s.user_id
  ORDER BY v.created_at DESC LIMIT 8
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3">
    <div class="stat-card d-flex align-items-center gap-3">
      <div class="stat-icon bg-navy"><i class="bi bi-person-badge-fill"></i></div>
      <div><div class="stat-value"><?= $visitorsToday ?></div><div class="stat-label">Visitors Today</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card d-flex align-items-center gap-3">
      <div class="stat-icon bg-emerald"><i class="bi bi-door-open-fill"></i></div>
      <div><div class="stat-value"><?= $currentlyIn ?></div><div class="stat-label">Currently On Premises</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card d-flex align-items-center gap-3">
      <div class="stat-icon" style="background:#0ea5e9"><i class="bi bi-qr-code-scan"></i></div>
      <div><div class="stat-value"><?= $scansToday ?></div><div class="stat-label">QR Scans Today</div></div>
    </div>
  </div>
  <div class="col-6 col-xl-3">
    <div class="stat-card d-flex align-items-center gap-3">
      <div class="stat-icon" style="background:#ef4444"><i class="bi bi-slash-circle-fill"></i></div>
      <div><div class="stat-value"><?= $blacklisted ?></div><div class="stat-label">Blacklisted Visitors</div></div>
    </div>
  </div>
</div>

<div class="card mb-4">
  <div class="card-body d-flex flex-wrap gap-2">
    <a href="scan_qr.php" class="btn btn-success"><i class="bi bi-qr-code-scan me-1"></i>Scan Student QR Code</a>
    <a href="visitors.php" class="btn btn-outline-success"><i class="bi bi-person-plus me-1"></i>Register New Visitor</a>
  </div>
</div>

<div class="card">
  <div class="card-header">Recent Visitor Log</div>
  <div class="card-body p-0">
    <table class="table mb-0">
      <thead><tr><th class="ps-3">Visitor</th><th>Visiting</th><th>Purpose</th><th>Check In</th><th class="pe-3">Check Out</th></tr></thead>
      <tbody>
        <?php if (!$recentVisitors): ?><tr><td colspan="5" class="text-center text-muted py-4">No visitor records yet.</td></tr><?php endif; ?>
        <?php foreach ($recentVisitors as $v): ?>
          <tr>
            <td class="ps-3"><?= clean($v['visitor_name']) ?></td>
            <td><?= clean($v['student_name']) ?> (<?= clean($v['student_code']) ?>)</td>
            <td><?= clean($v['purpose'] ?: '—') ?></td>
            <td><?= $v['check_in'] ? format_date($v['check_in'], 'd M, h:i A') : '—' ?></td>
            <td class="pe-3"><?= $v['check_out'] ? format_date($v['check_out'], 'd M, h:i A') : '<span class="badge bg-warning text-dark">On Premises</span>' ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
