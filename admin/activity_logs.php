<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['super_admin', 'hostel_manager']);
$pageTitle = 'Activity Logs';
$activePage = 'logs';

$module = $_GET['module'] ?? '';
$sql = "SELECT a.*, u.full_name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id WHERE 1=1";
$params = [];
if ($module) { $sql .= ' AND a.module = :module'; $params['module'] = $module; }
$sql .= ' ORDER BY a.created_at DESC LIMIT 300';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$logs = $stmt->fetchAll();

$modules = $pdo->query("SELECT DISTINCT module FROM activity_logs WHERE module != '' ORDER BY module")->fetchAll(PDO::FETCH_COLUMN);

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2" method="GET">
      <div class="col-md-4">
        <select name="module" class="form-select" onchange="this.form.submit()">
          <option value="">All Modules</option>
          <?php foreach ($modules as $m): ?><option value="<?= clean($m) ?>" <?= $module===$m?'selected':'' ?>><?= clean(ucfirst($m)) ?></option><?php endforeach; ?>
        </select>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-body p-0">
    <table class="table mb-0" id="logsTable">
      <thead><tr><th class="ps-3">User</th><th>Action</th><th>Module</th><th>IP</th><th class="pe-3">When</th></tr></thead>
      <tbody>
        <?php if (!$logs): ?><tr><td colspan="5" class="text-center text-muted py-4">No activity logs recorded yet.</td></tr><?php endif; ?>
        <?php foreach ($logs as $l): ?>
          <tr>
            <td class="ps-3"><?= clean($l['full_name'] ?? 'System') ?></td>
            <td><?= clean($l['action']) ?></td>
            <td><span class="badge bg-light text-dark"><?= clean($l['module'] ?: '—') ?></span></td>
            <td class="small text-muted"><?= clean($l['ip_address'] ?: '—') ?></td>
            <td class="pe-3 small text-muted"><?= format_date($l['created_at'], 'd M Y, h:i A') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<script>$(function(){ $('#logsTable').DataTable({ pageLength: 20, order: [] }); });</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
