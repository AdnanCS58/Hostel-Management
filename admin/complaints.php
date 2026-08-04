<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['super_admin', 'hostel_manager']);
$pageTitle = 'Complaints';
$activePage = 'complaints';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $complaintId = (int) ($_POST['complaint_id'] ?? 0);

    if ($action === 'assign') {
        $pdo->prepare('UPDATE complaints SET assigned_to = :to, status = "processing" WHERE id = :id')
            ->execute(['to' => (int) $_POST['assigned_to'], 'id' => $complaintId]);
        log_activity($pdo, $user['id'], "Assigned complaint #$complaintId", 'complaints');
        set_flash('success', 'Complaint assigned.');
    }
    if ($action === 'update_status') {
        $pdo->prepare('UPDATE complaints SET status = :s WHERE id = :id')
            ->execute(['s' => $_POST['status'], 'id' => $complaintId]);
        log_activity($pdo, $user['id'], "Updated complaint #$complaintId status to {$_POST['status']}", 'complaints');
        set_flash('success', 'Status updated.');
    }
    if ($action === 'comment' && trim($_POST['comment'] ?? '') !== '') {
        $pdo->prepare('INSERT INTO complaint_comments (complaint_id, user_id, comment) VALUES (:cid, :uid, :c)')
            ->execute(['cid' => $complaintId, 'uid' => $user['id'], 'c' => trim($_POST['comment'])]);
        set_flash('success', 'Comment added.');
    }
    redirect('admin/complaints.php');
}

$statusFilter = $_GET['status'] ?? '';
$sql = "SELECT c.*, s.student_code, u.full_name, a.full_name AS assigned_name
        FROM complaints c JOIN students s ON s.id = c.student_id JOIN users u ON u.id = s.user_id
        LEFT JOIN users a ON a.id = c.assigned_to WHERE 1=1";
$params = [];
if ($statusFilter) { $sql .= " AND c.status = :status"; $params['status'] = $statusFilter; }
$sql .= " ORDER BY FIELD(c.priority,'high','medium','low'), c.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

$staff = $pdo->query("SELECT u.id, u.full_name FROM users u JOIN roles r ON r.id = u.role_id
                       WHERE r.name IN ('hostel_manager','security_guard')")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="d-flex gap-2 mb-3">
  <a href="?" class="btn btn-sm <?= !$statusFilter ? 'btn-success' : 'btn-outline-secondary' ?>">All</a>
  <?php foreach (['pending','processing','resolved','closed'] as $s): ?>
    <a href="?status=<?= $s ?>" class="btn btn-sm <?= $statusFilter===$s ? 'btn-success' : 'btn-outline-secondary' ?>"><?= ucfirst($s) ?></a>
  <?php endforeach; ?>
</div>

<div class="row g-3">
  <?php foreach ($complaints as $c): ?>
    <div class="col-lg-6">
      <div class="card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <div>
              <h6 class="mb-0"><?= clean($c['category']) ?>
                <span class="badge bg-<?= $c['priority']==='high'?'danger':($c['priority']==='medium'?'warning':'secondary') ?>"><?= ucfirst($c['priority']) ?></span>
              </h6>
              <div class="text-muted small"><?= clean($c['full_name']) ?> (<?= clean($c['student_code']) ?>) · <?= format_date($c['created_at'],'d M Y') ?></div>
            </div>
            <?= status_badge($c['status']) ?>
          </div>
          <p class="mb-2"><?= clean($c['description']) ?></p>
          <?php if ($c['image']): ?><img src="<?= rtrim(APP_URL,'/') ?>/<?= clean($c['image']) ?>" class="img-fluid rounded mb-2" style="max-height:150px"><?php endif; ?>
          <p class="small mb-2">Assigned to: <strong><?= clean($c['assigned_name'] ?: 'Unassigned') ?></strong></p>

          <div class="d-flex gap-2 flex-wrap mb-2">
            <form method="POST" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="action" value="assign"><input type="hidden" name="complaint_id" value="<?= $c['id'] ?>">
              <select name="assigned_to" class="form-select form-select-sm" style="width:auto">
                <option value="">Assign staff...</option>
                <?php foreach ($staff as $st): ?><option value="<?= $st['id'] ?>" <?= $c['assigned_to']==$st['id']?'selected':'' ?>><?= clean($st['full_name']) ?></option><?php endforeach; ?>
              </select>
              <button class="btn btn-sm btn-outline-success">Set</button>
            </form>
            <form method="POST" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="action" value="update_status"><input type="hidden" name="complaint_id" value="<?= $c['id'] ?>">
              <select name="status" class="form-select form-select-sm" style="width:auto" onchange="this.form.submit()">
                <?php foreach (['pending','processing','resolved','closed'] as $s): ?><option value="<?= $s ?>" <?= $c['status']===$s?'selected':'' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
              </select>
            </form>
          </div>

          <button class="btn btn-sm btn-light w-100" data-bs-toggle="collapse" data-bs-target="#comments-<?= $c['id'] ?>">View / Add Comments</button>
          <div class="collapse mt-2" id="comments-<?= $c['id'] ?>">
            <?php
              $cs = $pdo->prepare("SELECT cc.*, u.full_name FROM complaint_comments cc JOIN users u ON u.id = cc.user_id WHERE complaint_id = :id ORDER BY cc.created_at");
              $cs->execute(['id' => $c['id']]);
              foreach ($cs->fetchAll() as $cm): ?>
                <div class="border-bottom py-1 small"><strong><?= clean($cm['full_name']) ?>:</strong> <?= clean($cm['comment']) ?> <span class="text-muted"><?= format_date($cm['created_at'],'d M h:i A') ?></span></div>
            <?php endforeach; ?>
            <form method="POST" class="d-flex gap-1 mt-2"><?= csrf_field() ?><input type="hidden" name="action" value="comment"><input type="hidden" name="complaint_id" value="<?= $c['id'] ?>">
              <input type="text" name="comment" class="form-control form-control-sm" placeholder="Add a comment...">
              <button class="btn btn-sm btn-success">Post</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (!$complaints): ?><div class="col-12 text-center text-muted py-5">No complaints found.</div><?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
