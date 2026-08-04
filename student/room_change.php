<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['student']);
$pageTitle = 'Request Room Change';
$activePage = 'room';

$stmt = $pdo->prepare('SELECT id, room_id FROM students WHERE user_id = :uid');
$stmt->execute(['uid' => $user['id']]);
$student = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $existing = $pdo->prepare("SELECT COUNT(*) FROM room_waiting_list WHERE student_id = :sid AND status = 'waiting'");
    $existing->execute(['sid' => $student['id']]);
    if ((int) $existing->fetchColumn() > 0) {
        set_flash('warning', 'You already have a pending room change request.');
    } else {
        $pdo->prepare('INSERT INTO room_waiting_list (student_id, preferred_room_type) VALUES (:sid, :type)')
            ->execute(['sid' => $student['id'], 'type' => $_POST['preferred_room_type'] ?: null]);
        log_activity($pdo, $user['id'], 'Requested a room change', 'allocations');
        set_flash('success', 'Room change request submitted. The hostel manager will review it.');
    }
    redirect('student/room_change.php');
}

$myRequests = $pdo->prepare('SELECT * FROM room_waiting_list WHERE student_id = :sid ORDER BY requested_at DESC');
$myRequests->execute(['sid' => $student['id']]);
$myRequests = $myRequests->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">Request a Room Change</div>
      <div class="card-body">
        <form method="POST">
          <?= csrf_field() ?>
          <div class="mb-2"><label class="form-label small">Preferred Room Type</label>
            <select name="preferred_room_type" class="form-select">
              <option value="">No preference</option>
              <option value="single">Single</option><option value="double">Double</option>
              <option value="triple">Triple</option><option value="dormitory">Dormitory</option>
            </select></div>
          <button class="btn btn-success w-100">Submit Request</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-7">
    <div class="card">
      <div class="card-header">My Requests</div>
      <div class="card-body p-0">
        <table class="table mb-0">
          <thead><tr><th class="ps-3">Preferred Type</th><th>Requested</th><th class="pe-3">Status</th></tr></thead>
          <tbody>
            <?php if (!$myRequests): ?><tr><td colspan="3" class="text-center text-muted py-4">No requests yet.</td></tr><?php endif; ?>
            <?php foreach ($myRequests as $r): ?>
              <tr><td class="ps-3"><?= clean(ucfirst($r['preferred_room_type'] ?: 'Any')) ?></td>
                  <td><?= format_date($r['requested_at']) ?></td><td class="pe-3"><?= status_badge($r['status']) ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
