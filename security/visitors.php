<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['security_guard']);
$pageTitle = 'Visitor Log';
$activePage = 'visitors';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'register') {
        $studentStmt = $pdo->prepare('SELECT id, status FROM students WHERE student_code = :code OR id = :code');
        $studentStmt->execute(['code' => trim($_POST['student_code'])]);
        $student = $studentStmt->fetch();

        if (!$student) {
            set_flash('error', 'No student found with that code.');
        } else {
            $blacklisted = (int) $pdo->query("SELECT COUNT(*) FROM visitors WHERE visitor_phone = " .
                $pdo->quote(trim($_POST['visitor_phone'] ?? '')) . " AND is_blacklisted = 1")->fetchColumn();
            if ($blacklisted > 0) {
                set_flash('error', 'This visitor is blacklisted and cannot be checked in.');
            } else {
                $pdo->prepare('INSERT INTO visitors (student_id, visitor_name, visitor_phone, purpose, check_in, verified_by)
                                VALUES (:sid, :name, :phone, :purpose, NOW(), :by)')
                    ->execute([
                        'sid' => $student['id'], 'name' => trim($_POST['visitor_name']),
                        'phone' => trim($_POST['visitor_phone'] ?? ''), 'purpose' => trim($_POST['purpose'] ?? ''),
                        'by' => $user['id'],
                    ]);
                log_activity($pdo, $user['id'], 'Checked in visitor: ' . trim($_POST['visitor_name']), 'visitors');
                set_flash('success', 'Visitor checked in.');
            }
        }
    }

    if ($action === 'checkout') {
        $pdo->prepare('UPDATE visitors SET check_out = NOW() WHERE id = :id')->execute(['id' => (int) $_POST['visitor_id']]);
        log_activity($pdo, $user['id'], 'Checked out visitor #' . (int) $_POST['visitor_id'], 'visitors');
        set_flash('success', 'Visitor checked out.');
    }

    if ($action === 'blacklist') {
        $pdo->prepare('UPDATE visitors SET is_blacklisted = 1 WHERE id = :id')->execute(['id' => (int) $_POST['visitor_id']]);
        set_flash('warning', 'Visitor blacklisted.');
    }

    redirect('security/visitors.php');
}

$onPremises = $pdo->query("
  SELECT v.*, s.student_code, u.full_name AS student_name FROM visitors v
  JOIN students s ON s.id = v.student_id JOIN users u ON u.id = s.user_id
  WHERE v.check_in IS NOT NULL AND v.check_out IS NULL ORDER BY v.check_in DESC
")->fetchAll();

$todayLog = $pdo->query("
  SELECT v.*, s.student_code, u.full_name AS student_name FROM visitors v
  JOIN students s ON s.id = v.student_id JOIN users u ON u.id = s.user_id
  WHERE DATE(v.created_at) = CURDATE() ORDER BY v.created_at DESC
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Register New Visitor</div>
      <div class="card-body">
        <form method="POST">
          <?= csrf_field() ?><input type="hidden" name="action" value="register">
          <div class="mb-2"><label class="form-label small">Student Code (person being visited)</label>
            <input type="text" name="student_code" class="form-control" placeholder="e.g. STU-2026-0001" required></div>
          <div class="mb-2"><label class="form-label small">Visitor Name</label>
            <input type="text" name="visitor_name" class="form-control" required></div>
          <div class="mb-2"><label class="form-label small">Visitor Phone</label>
            <input type="text" name="visitor_phone" class="form-control"></div>
          <div class="mb-2"><label class="form-label small">Purpose of Visit</label>
            <input type="text" name="purpose" class="form-control"></div>
          <button class="btn btn-success w-100"><i class="bi bi-person-check me-1"></i>Check In</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card mb-3">
      <div class="card-header">Currently On Premises (<?= count($onPremises) ?>)</div>
      <div class="card-body p-0">
        <table class="table mb-0">
          <thead><tr><th class="ps-3">Visitor</th><th>Visiting</th><th>Check In</th><th class="pe-3">Action</th></tr></thead>
          <tbody>
            <?php if (!$onPremises): ?><tr><td colspan="4" class="text-center text-muted py-3">No visitors currently on premises.</td></tr><?php endif; ?>
            <?php foreach ($onPremises as $v): ?>
              <tr>
                <td class="ps-3"><?= clean($v['visitor_name']) ?></td>
                <td><?= clean($v['student_name']) ?> (<?= clean($v['student_code']) ?>)</td>
                <td><?= format_date($v['check_in'], 'h:i A') ?></td>
                <td class="pe-3">
                  <form method="POST" class="d-inline"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="checkout"><input type="hidden" name="visitor_id" value="<?= $v['id'] ?>">
                    <button class="btn btn-sm btn-outline-success">Check Out</button>
                  </form>
                  <form method="POST" class="d-inline"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="blacklist"><input type="hidden" name="visitor_id" value="<?= $v['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" data-confirm="Blacklist this visitor?">Blacklist</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Today's Visitor Log</div>
      <div class="card-body p-0">
        <table class="table mb-0">
          <thead><tr><th class="ps-3">Visitor</th><th>Visiting</th><th>Check In</th><th class="pe-3">Check Out</th></tr></thead>
          <tbody>
            <?php if (!$todayLog): ?><tr><td colspan="4" class="text-center text-muted py-3">No visitor entries today.</td></tr><?php endif; ?>
            <?php foreach ($todayLog as $v): ?>
              <tr>
                <td class="ps-3"><?= clean($v['visitor_name']) ?><?= $v['is_blacklisted'] ? ' <span class="badge bg-danger">Blacklisted</span>' : '' ?></td>
                <td><?= clean($v['student_name']) ?> (<?= clean($v['student_code']) ?>)</td>
                <td><?= $v['check_in'] ? format_date($v['check_in'], 'h:i A') : '—' ?></td>
                <td class="pe-3"><?= $v['check_out'] ? format_date($v['check_out'], 'h:i A') : '<span class="badge bg-warning text-dark">On Premises</span>' ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
