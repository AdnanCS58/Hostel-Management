<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['student']);
$pageTitle = 'My Room';
$activePage = 'room';

$stmt = $pdo->prepare("SELECT s.*, r.*, h.name AS hostel_name, h.address, r.id AS room_pk
                        FROM students s LEFT JOIN rooms r ON r.id = s.room_id
                        LEFT JOIN hostels h ON h.id = r.hostel_id WHERE s.user_id = :uid");
$stmt->execute(['uid' => $user['id']]);
$data = $stmt->fetch();

$roommates = [];
if ($data && $data['room_id']) {
    $rm = $pdo->prepare("SELECT u.full_name, u.photo, s.student_code FROM students s JOIN users u ON u.id = s.user_id
                          WHERE s.room_id = :rid AND s.user_id != :uid");
    $rm->execute(['rid' => $data['room_id'], 'uid' => $user['id']]);
    $roommates = $rm->fetchAll();
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<?php if (!$data || !$data['room_id']): ?>
  <div class="alert alert-info">You haven't been allocated a room yet. Once the hostel manager approves and assigns you, your room details will appear here.</div>
<?php else: ?>
<div class="row g-3">
  <div class="col-lg-6">
    <div class="card">
      <?php if ($data['image']): ?><img src="<?= rtrim(APP_URL,'/') ?>/<?= clean($data['image']) ?>" class="card-img-top" style="height:220px;object-fit:cover"><?php endif; ?>
      <div class="card-body">
        <h5>Room <?= clean($data['room_number']) ?></h5>
        <p class="text-muted mb-1"><?= clean($data['hostel_name']) ?> — <?= clean($data['address']) ?></p>
        <p class="mb-1">Floor: <?= (int) $data['floor'] ?> · Type: <?= ucfirst($data['room_type']) ?></p>
        <p class="mb-1">Occupancy: <?= (int) $data['current_occupancy'] ?> / <?= (int) $data['capacity'] ?></p>
        <p class="mb-1">Facilities: <?= clean($data['facilities'] ?: 'None listed') ?></p>
        <p class="fw-semibold text-emerald mb-0"><?= format_money($data['rent_amount']) ?> / month</p>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Roommates</div>
      <div class="card-body">
        <?php if (!$roommates): ?><p class="text-muted">You're the only student currently assigned to this room.</p><?php endif; ?>
        <?php foreach ($roommates as $r): ?>
          <div class="d-flex align-items-center gap-2 mb-2">
            <img src="<?= rtrim(APP_URL,'/') ?>/<?= clean($r['photo']) ?>" class="avatar-sm">
            <div><?= clean($r['full_name']) ?> <span class="text-muted small">(<?= clean($r['student_code']) ?>)</span></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="card mt-3">
      <div class="card-body d-flex gap-2 flex-wrap">
        <a href="../student/complaints.php" class="btn btn-outline-success btn-sm">Report an Issue</a>
        <a href="../student/room_change.php" class="btn btn-outline-success btn-sm">Request Room Change</a>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
