<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['super_admin', 'hostel_manager']);
$pageTitle = 'Visitor Management';
$activePage = 'visitors';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'unblacklist') {
        $pdo->prepare('UPDATE visitors SET is_blacklisted = 0 WHERE id = :id')->execute(['id' => (int) $_POST['visitor_id']]);
        set_flash('success', 'Visitor removed from blacklist.');
    }
    redirect('admin/visitors.php');
}

$stats = [
    'today' => (int) $pdo->query("SELECT COUNT(*) FROM visitors WHERE DATE(check_in)=CURDATE()")->fetchColumn(),
    'week'  => (int) $pdo->query("SELECT COUNT(*) FROM visitors WHERE check_in >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)")->fetchColumn(),
    'onsite'=> (int) $pdo->query("SELECT COUNT(*) FROM visitors WHERE check_in IS NOT NULL AND check_out IS NULL")->fetchColumn(),
    'blacklisted' => (int) $pdo->query("SELECT COUNT(*) FROM visitors WHERE is_blacklisted=1")->fetchColumn(),
];

$visitors = $pdo->query("
  SELECT v.*, s.student_code, u.full_name AS student_name FROM visitors v
  JOIN students s ON s.id = v.student_id JOIN users u ON u.id = s.user_id
  ORDER BY v.created_at DESC LIMIT 200
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="row g-3 mb-4">
  <div class="col-6 col-xl-3"><div class="stat-card d-flex align-items-center gap-3">
    <div class="stat-icon bg-navy"><i class="bi bi-person-badge-fill"></i></div>
    <div><div class="stat-value"><?= $stats['today'] ?></div><div class="stat-label">Today</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat-card d-flex align-items-center gap-3">
    <div class="stat-icon bg-emerald"><i class="bi bi-calendar-week"></i></div>
    <div><div class="stat-value"><?= $stats['week'] ?></div><div class="stat-label">Last 7 Days</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat-card d-flex align-items-center gap-3">
    <div class="stat-icon" style="background:#0ea5e9"><i class="bi bi-door-open-fill"></i></div>
    <div><div class="stat-value"><?= $stats['onsite'] ?></div><div class="stat-label">On Premises Now</div></div></div></div>
  <div class="col-6 col-xl-3"><div class="stat-card d-flex align-items-center gap-3">
    <div class="stat-icon" style="background:#ef4444"><i class="bi bi-slash-circle-fill"></i></div>
    <div><div class="stat-value"><?= $stats['blacklisted'] ?></div><div class="stat-label">Blacklisted</div></div></div></div>
</div>

<div class="card">
  <div class="card-header">All Visitor Records</div>
  <div class="card-body p-0">
    <table class="table mb-0" id="visitorsTable">
      <thead><tr><th class="ps-3">Visitor</th><th>Phone</th><th>Visiting</th><th>Purpose</th><th>Check In</th><th>Check Out</th><th class="pe-3">Action</th></tr></thead>
      <tbody>
        <?php foreach ($visitors as $v): ?>
          <tr>
            <td class="ps-3"><?= clean($v['visitor_name']) ?> <?= $v['is_blacklisted'] ? '<span class="badge bg-danger">Blacklisted</span>' : '' ?></td>
            <td><?= clean($v['visitor_phone'] ?: '—') ?></td>
            <td><?= clean($v['student_name']) ?> (<?= clean($v['student_code']) ?>)</td>
            <td><?= clean($v['purpose'] ?: '—') ?></td>
            <td><?= $v['check_in'] ? format_date($v['check_in'], 'd M, h:i A') : '—' ?></td>
            <td><?= $v['check_out'] ? format_date($v['check_out'], 'd M, h:i A') : '—' ?></td>
            <td class="pe-3">
              <?php if ($v['is_blacklisted']): ?>
                <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="unblacklist">
                  <input type="hidden" name="visitor_id" value="<?= $v['id'] ?>">
                  <button class="btn btn-sm btn-outline-secondary">Remove Blacklist</button></form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<script>$(function(){ $('#visitorsTable').DataTable({ pageLength: 15, order: [] }); });</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
