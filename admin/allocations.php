<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['super_admin', 'hostel_manager']);
$pageTitle = 'Room Allocation';
$activePage = 'allocations';

function recalc_room_status_2(PDO $pdo, int $roomId): void {
    $stmt = $pdo->prepare('SELECT capacity, current_occupancy FROM rooms WHERE id = :id');
    $stmt->execute(['id' => $roomId]);
    $r = $stmt->fetch();
    if (!$r) return;
    $status = 'vacant';
    if ($r['current_occupancy'] >= $r['capacity']) $status = 'full';
    elseif ($r['current_occupancy'] > 0) $status = 'partially_occupied';
    $pdo->prepare('UPDATE rooms SET status = :s WHERE id = :id')->execute(['s' => $status, 'id' => $roomId]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'allocate' || $action === 'transfer') {
        $studentId = (int) $_POST['student_id'];
        $newRoomId = (int) $_POST['room_id'];

        $stmt = $pdo->prepare('SELECT room_id FROM students WHERE id = :id');
        $stmt->execute(['id' => $studentId]);
        $oldRoomId = $stmt->fetchColumn();

        $roomStmt = $pdo->prepare('SELECT capacity, current_occupancy FROM rooms WHERE id = :id');
        $roomStmt->execute(['id' => $newRoomId]);
        $room = $roomStmt->fetch();

        if (!$room || $room['current_occupancy'] >= $room['capacity']) {
            set_flash('error', 'Selected room has no vacancy.');
        } else {
            $pdo->beginTransaction();
            if ($oldRoomId) {
                $pdo->prepare("UPDATE room_allocations SET status='ended', vacated_date=CURDATE() WHERE student_id=:sid AND status='active'")
                    ->execute(['sid' => $studentId]);
                $pdo->prepare('UPDATE rooms SET current_occupancy = GREATEST(current_occupancy-1,0) WHERE id = :id')
                    ->execute(['id' => $oldRoomId]);
                recalc_room_status_2($pdo, $oldRoomId);
            }
            $pdo->prepare('UPDATE students SET room_id = :rid, status = "active" WHERE id = :sid')
                ->execute(['rid' => $newRoomId, 'sid' => $studentId]);
            $pdo->prepare('UPDATE rooms SET current_occupancy = current_occupancy + 1 WHERE id = :id')
                ->execute(['id' => $newRoomId]);
            recalc_room_status_2($pdo, $newRoomId);

            $pdo->prepare('INSERT INTO room_allocations (student_id, room_id, allocated_by, allocation_date, type, status)
                            VALUES (:sid, :rid, :by, CURDATE(), :type, "active")')
                ->execute(['sid' => $studentId, 'rid' => $newRoomId, 'by' => $user['id'], 'type' => $action === 'transfer' ? 'transfer' : 'new']);

            $pdo->prepare("UPDATE room_waiting_list SET status='allocated' WHERE student_id=:sid AND status='waiting'")
                ->execute(['sid' => $studentId]);

            log_activity($pdo, $user['id'], ucfirst($action) . " room for student #$studentId", 'allocations');
            $pdo->commit();
            set_flash('success', $action === 'transfer' ? 'Student transferred to new room.' : 'Room allocated successfully.');
        }
    }

    if ($action === 'add_waiting') {
        $pdo->prepare('INSERT INTO room_waiting_list (student_id, preferred_room_type) VALUES (:sid, :type)')
            ->execute(['sid' => (int) $_POST['student_id'], 'type' => $_POST['room_type'] ?: null]);
        set_flash('success', 'Added to waiting list.');
    }

    redirect('admin/allocations.php');
}

$unassignedStudents = $pdo->query("
  SELECT s.id, s.student_code, u.full_name FROM students s JOIN users u ON u.id = s.user_id
  WHERE s.status IN ('approved','active') AND s.room_id IS NULL ORDER BY u.full_name
")->fetchAll();

$assignedStudents = $pdo->query("
  SELECT s.id, s.student_code, u.full_name, r.room_number FROM students s
  JOIN users u ON u.id = s.user_id JOIN rooms r ON r.id = s.room_id
  WHERE s.status = 'active' ORDER BY u.full_name
")->fetchAll();

$vacantRooms = $pdo->query("
  SELECT r.*, h.name AS hostel_name FROM rooms r JOIN hostels h ON h.id = r.hostel_id
  WHERE r.current_occupancy < r.capacity ORDER BY h.name, r.room_number
")->fetchAll();

$waitingList = $pdo->query("
  SELECT w.*, s.student_code, u.full_name FROM room_waiting_list w
  JOIN students s ON s.id = w.student_id JOIN users u ON u.id = s.user_id
  WHERE w.status = 'waiting' ORDER BY w.requested_at
")->fetchAll();

$history = $pdo->query("
  SELECT ra.*, s.student_code, u.full_name, r.room_number FROM room_allocations ra
  JOIN students s ON s.id = ra.student_id JOIN users u ON u.id = s.user_id
  JOIN rooms r ON r.id = ra.room_id ORDER BY ra.created_at DESC LIMIT 30
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<ul class="nav nav-tabs mb-3" role="tablist">
  <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#allocate-tab">Allocate / Transfer</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#waiting-tab">Waiting List (<?= count($waitingList) ?>)</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#history-tab">History</button></li>
</ul>

<div class="tab-content">
  <div class="tab-pane fade show active" id="allocate-tab">
    <div class="row g-3">
      <div class="col-lg-6">
        <div class="card">
          <div class="card-header">Allocate New Room</div>
          <div class="card-body">
            <form method="POST">
              <?= csrf_field() ?><input type="hidden" name="action" value="allocate">
              <div class="mb-2"><label class="form-label small">Student (approved, unassigned)</label>
                <select name="student_id" class="form-select" required>
                  <option value="">Select student...</option>
                  <?php foreach ($unassignedStudents as $s): ?><option value="<?= $s['id'] ?>"><?= clean($s['full_name']) ?> (<?= clean($s['student_code']) ?>)</option><?php endforeach; ?>
                </select></div>
              <div class="mb-2"><label class="form-label small">Vacant Room</label>
                <select name="room_id" class="form-select" required>
                  <option value="">Select room...</option>
                  <?php foreach ($vacantRooms as $r): ?><option value="<?= $r['id'] ?>"><?= clean($r['room_number']) ?> — <?= clean($r['hostel_name']) ?> (<?= $r['current_occupancy'] ?>/<?= $r['capacity'] ?>, <?= format_money($r['rent_amount']) ?>)</option><?php endforeach; ?>
                </select></div>
              <button class="btn btn-success"><i class="bi bi-check2-circle me-1"></i>Allocate & Approve</button>
            </form>
          </div>
        </div>
      </div>
      <div class="col-lg-6">
        <div class="card">
          <div class="card-header">Transfer Existing Student</div>
          <div class="card-body">
            <form method="POST">
              <?= csrf_field() ?><input type="hidden" name="action" value="transfer">
              <div class="mb-2"><label class="form-label small">Currently Assigned Student</label>
                <select name="student_id" class="form-select" required>
                  <option value="">Select student...</option>
                  <?php foreach ($assignedStudents as $s): ?><option value="<?= $s['id'] ?>"><?= clean($s['full_name']) ?> (<?= clean($s['student_code']) ?>) — currently <?= clean($s['room_number']) ?></option><?php endforeach; ?>
                </select></div>
              <div class="mb-2"><label class="form-label small">New Room</label>
                <select name="room_id" class="form-select" required>
                  <option value="">Select room...</option>
                  <?php foreach ($vacantRooms as $r): ?><option value="<?= $r['id'] ?>"><?= clean($r['room_number']) ?> — <?= clean($r['hostel_name']) ?> (<?= $r['current_occupancy'] ?>/<?= $r['capacity'] ?>)</option><?php endforeach; ?>
                </select></div>
              <button class="btn btn-outline-success"><i class="bi bi-arrow-left-right me-1"></i>Transfer</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="waiting-tab">
    <div class="card mb-3">
      <div class="card-header">Add to Waiting List</div>
      <div class="card-body">
        <form method="POST" class="row g-2">
          <?= csrf_field() ?><input type="hidden" name="action" value="add_waiting">
          <div class="col-md-6"><select name="student_id" class="form-select" required>
            <option value="">Select student...</option>
            <?php foreach ($unassignedStudents as $s): ?><option value="<?= $s['id'] ?>"><?= clean($s['full_name']) ?> (<?= clean($s['student_code']) ?>)</option><?php endforeach; ?>
          </select></div>
          <div class="col-md-4"><select name="room_type" class="form-select">
            <option value="">Any type</option><option value="single">Single</option><option value="double">Double</option><option value="triple">Triple</option><option value="dormitory">Dormitory</option>
          </select></div>
          <div class="col-md-2"><button class="btn btn-success w-100">Add</button></div>
        </form>
      </div>
    </div>
    <div class="card">
      <div class="card-body p-0">
        <table class="table mb-0">
          <thead><tr><th class="ps-3">Student</th><th>Preferred Type</th><th class="pe-3">Requested</th></tr></thead>
          <tbody>
            <?php if (!$waitingList): ?><tr><td colspan="3" class="text-center text-muted py-4">Waiting list is empty.</td></tr><?php endif; ?>
            <?php foreach ($waitingList as $w): ?>
              <tr><td class="ps-3"><?= clean($w['full_name']) ?> (<?= clean($w['student_code']) ?>)</td>
                  <td><?= clean(ucfirst($w['preferred_room_type'] ?: 'Any')) ?></td>
                  <td class="pe-3"><?= format_date($w['requested_at']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="tab-pane fade" id="history-tab">
    <div class="card">
      <div class="card-body p-0">
        <table class="table mb-0">
          <thead><tr><th class="ps-3">Student</th><th>Room</th><th>Type</th><th>Allocated</th><th>Vacated</th><th class="pe-3">Status</th></tr></thead>
          <tbody>
            <?php if (!$history): ?><tr><td colspan="6" class="text-center text-muted py-4">No allocation history yet.</td></tr><?php endif; ?>
            <?php foreach ($history as $h): ?>
              <tr>
                <td class="ps-3"><?= clean($h['full_name']) ?> (<?= clean($h['student_code']) ?>)</td>
                <td><?= clean($h['room_number']) ?></td>
                <td><?= ucfirst($h['type']) ?></td>
                <td><?= format_date($h['allocation_date']) ?></td>
                <td><?= $h['vacated_date'] ? format_date($h['vacated_date']) : '—' ?></td>
                <td class="pe-3"><?= status_badge($h['status']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
