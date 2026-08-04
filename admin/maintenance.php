<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['super_admin', 'hostel_manager']);
$pageTitle = 'Maintenance';
$activePage = 'maintenance';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $pdo->prepare('INSERT INTO maintenance_requests (room_id, reported_by, category, description)
                        VALUES (:room, :by, :cat, :desc)')
            ->execute([
                'room' => (int) $_POST['room_id'], 'by' => $user['id'],
                'cat' => $_POST['category'], 'desc' => trim($_POST['description']),
            ]);
        log_activity($pdo, $user['id'], 'Logged a maintenance request', 'maintenance');
        set_flash('success', 'Maintenance request logged.');
    }

    if ($action === 'update') {
        $reqId = (int) $_POST['request_id'];
        $pdo->prepare('UPDATE maintenance_requests SET status=:status, assigned_worker=:worker, completion_report=:report WHERE id=:id')
            ->execute([
                'status' => $_POST['status'], 'worker' => trim($_POST['assigned_worker'] ?? ''),
                'report' => trim($_POST['completion_report'] ?? ''), 'id' => $reqId,
            ]);
        log_activity($pdo, $user['id'], "Updated maintenance request #$reqId", 'maintenance');
        set_flash('success', 'Maintenance request updated.');
    }
    redirect('admin/maintenance.php');
}

$rooms = $pdo->query("SELECT r.id, r.room_number, h.name AS hostel_name FROM rooms r JOIN hostels h ON h.id = r.hostel_id ORDER BY r.room_number")->fetchAll();
$requests = $pdo->query("SELECT m.*, r.room_number, h.name AS hostel_name, u.full_name AS reported_by_name
                          FROM maintenance_requests m JOIN rooms r ON r.id = m.room_id
                          JOIN hostels h ON h.id = r.hostel_id JOIN users u ON u.id = m.reported_by
                          ORDER BY m.created_at DESC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Log Maintenance Issue</div>
      <div class="card-body">
        <form method="POST">
          <?= csrf_field() ?><input type="hidden" name="action" value="create">
          <div class="mb-2"><label class="form-label small">Room</label>
            <select name="room_id" class="form-select" required>
              <?php foreach ($rooms as $r): ?><option value="<?= $r['id'] ?>"><?= clean($r['room_number']) ?> (<?= clean($r['hostel_name']) ?>)</option><?php endforeach; ?>
            </select></div>
          <div class="mb-2"><label class="form-label small">Category</label>
            <select name="category" class="form-select">
              <option value="electrical">Electrical</option><option value="water">Water</option>
              <option value="furniture">Furniture</option><option value="internet">Internet</option>
              <option value="cleaning">Cleaning</option><option value="other">Other</option>
            </select></div>
          <div class="mb-2"><label class="form-label small">Description</label><textarea name="description" class="form-control" rows="3" required></textarea></div>
          <button class="btn btn-success w-100">Log Request</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <?php foreach ($requests as $r): ?>
      <div class="card mb-3">
        <div class="card-body">
          <div class="d-flex justify-content-between">
            <h6><?= ucfirst($r['category']) ?> — <?= clean($r['room_number']) ?> <span class="text-muted small">(<?= clean($r['hostel_name']) ?>)</span></h6>
            <?= status_badge($r['status']) ?>
          </div>
          <p class="small text-muted mb-1">Reported by <?= clean($r['reported_by_name']) ?> · <?= format_date($r['created_at']) ?></p>
          <p class="mb-2"><?= clean($r['description']) ?></p>
          <form method="POST" class="row g-2 align-items-end">
            <?= csrf_field() ?><input type="hidden" name="action" value="update"><input type="hidden" name="request_id" value="<?= $r['id'] ?>">
            <div class="col-md-3"><label class="form-label small">Status</label>
              <select name="status" class="form-select form-select-sm">
                <?php foreach (['reported','assigned','in_progress','completed'] as $s): ?>
                  <option value="<?= $s ?>" <?= $r['status']===$s?'selected':'' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
                <?php endforeach; ?>
              </select></div>
            <div class="col-md-4"><label class="form-label small">Assigned Worker</label>
              <input type="text" name="assigned_worker" class="form-control form-control-sm" value="<?= clean($r['assigned_worker'] ?? '') ?>"></div>
            <div class="col-md-4"><label class="form-label small">Completion Notes</label>
              <input type="text" name="completion_report" class="form-control form-control-sm" value="<?= clean($r['completion_report'] ?? '') ?>"></div>
            <div class="col-md-1"><button class="btn btn-sm btn-success w-100">Save</button></div>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$requests): ?><div class="text-center text-muted py-5">No maintenance requests logged yet.</div><?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
