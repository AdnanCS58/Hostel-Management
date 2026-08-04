<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['super_admin', 'hostel_manager']);
$pageTitle = 'Hostels & Rooms';
$activePage = 'rooms';

function recalc_room_status(PDO $pdo, int $roomId): void {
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

    if ($action === 'add_hostel') {
        $pdo->prepare('INSERT INTO hostels (name, building, block, address, manager_id, total_floors)
                        VALUES (:name, :building, :block, :address, :manager_id, :floors)')
            ->execute([
                'name' => trim($_POST['name']), 'building' => trim($_POST['building'] ?? ''),
                'block' => trim($_POST['block'] ?? ''), 'address' => trim($_POST['address'] ?? ''),
                'manager_id' => $_POST['manager_id'] ?: null, 'floors' => (int) ($_POST['total_floors'] ?? 1),
            ]);
        log_activity($pdo, $user['id'], 'Added new hostel', 'rooms');
        set_flash('success', 'Hostel added.');
    }

    if ($action === 'add_room') {
        $imagePath = null;
        if (!empty($_FILES['image']['name'])) {
            [$ok, $result] = validate_uploaded_file($_FILES['image'], ALLOWED_IMAGE_TYPES);
            if ($ok) {
                $filename = safe_filename($_FILES['image']['name']);
                move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../uploads/rooms/' . $filename);
                $imagePath = 'uploads/rooms/' . $filename;
            }
        }
        $pdo->prepare('INSERT INTO rooms (hostel_id, room_number, floor, room_type, capacity, rent_amount, facilities, image, status)
                        VALUES (:hostel_id, :room_number, :floor, :room_type, :capacity, :rent, :facilities, :image, "vacant")')
            ->execute([
                'hostel_id' => (int) $_POST['hostel_id'], 'room_number' => trim($_POST['room_number']),
                'floor' => (int) $_POST['floor'], 'room_type' => $_POST['room_type'],
                'capacity' => (int) $_POST['capacity'], 'rent' => (float) $_POST['rent_amount'],
                'facilities' => trim($_POST['facilities'] ?? ''), 'image' => $imagePath,
            ]);
        log_activity($pdo, $user['id'], 'Added new room', 'rooms');
        set_flash('success', 'Room added.');
    }

    if ($action === 'edit_room') {
        $roomId = (int) $_POST['room_id'];
        $pdo->prepare('UPDATE rooms SET room_number=:num, floor=:floor, room_type=:type, capacity=:cap,
                        rent_amount=:rent, facilities=:fac, status=:status WHERE id=:id')
            ->execute([
                'num' => trim($_POST['room_number']), 'floor' => (int) $_POST['floor'],
                'type' => $_POST['room_type'], 'cap' => (int) $_POST['capacity'],
                'rent' => (float) $_POST['rent_amount'], 'fac' => trim($_POST['facilities'] ?? ''),
                'status' => $_POST['status'], 'id' => $roomId,
            ]);
        recalc_room_status($pdo, $roomId);
        log_activity($pdo, $user['id'], "Updated room #$roomId", 'rooms');
        set_flash('success', 'Room updated.');
    }

    if ($action === 'delete_room') {
        $roomId = (int) $_POST['room_id'];
        $stmt = $pdo->prepare('SELECT current_occupancy FROM rooms WHERE id = :id');
        $stmt->execute(['id' => $roomId]);
        $room = $stmt->fetch();
        if ($room && $room['current_occupancy'] > 0) {
            set_flash('error', 'Cannot delete a room that currently has students assigned.');
        } else {
            $pdo->prepare('DELETE FROM rooms WHERE id = :id')->execute(['id' => $roomId]);
            log_activity($pdo, $user['id'], "Deleted room #$roomId", 'rooms');
            set_flash('success', 'Room deleted.');
        }
    }

    redirect('admin/rooms.php');
}

$hostels = $pdo->query("SELECT h.*, u.full_name AS manager_name FROM hostels h LEFT JOIN users u ON u.id = h.manager_id ORDER BY h.id")->fetchAll();
$rooms = $pdo->query("SELECT r.*, h.name AS hostel_name FROM rooms r JOIN hostels h ON h.id = r.hostel_id ORDER BY h.name, r.floor, r.room_number")->fetchAll();
$managers = $pdo->query("SELECT u.id, u.full_name FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name = 'hostel_manager'")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
  <div class="d-flex gap-3">
    <?php
      $totalRooms = count($rooms);
      $vacant = count(array_filter($rooms, fn($r)=>$r['status']==='vacant'));
      $full = count(array_filter($rooms, fn($r)=>$r['status']==='full'));
    ?>
    <span class="badge bg-light text-dark">Total Rooms: <?= $totalRooms ?></span>
    <span class="badge bg-light text-dark">Vacant: <?= $vacant ?></span>
    <span class="badge bg-light text-dark">Full: <?= $full ?></span>
  </div>
  <div class="d-flex gap-2">
    <button class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#hostelModal"><i class="bi bi-building me-1"></i>Add Hostel</button>
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#roomModal"><i class="bi bi-plus-lg me-1"></i>Add Room</button>
  </div>
</div>

<div class="row g-3 mb-3">
  <?php foreach ($hostels as $h): ?>
    <div class="col-md-4">
      <div class="card h-100">
        <div class="card-body">
          <h6 class="fw-bold"><i class="bi bi-building me-1 text-emerald"></i><?= clean($h['name']) ?></h6>
          <p class="small text-muted mb-1"><?= clean($h['building']) ?> · Block <?= clean($h['block']) ?> · <?= (int) $h['total_floors'] ?> floor(s)</p>
          <p class="small text-muted mb-1"><?= clean($h['address'] ?: '—') ?></p>
          <p class="small mb-0">Manager: <strong><?= clean($h['manager_name'] ?? 'Unassigned') ?></strong></p>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<div class="row g-3" id="roomCards">
  <?php foreach ($rooms as $r): ?>
    <div class="col-md-6 col-xl-4">
      <div class="card h-100">
        <?php if ($r['image']): ?>
          <img src="<?= rtrim(APP_URL,'/') ?>/<?= clean($r['image']) ?>" class="card-img-top" style="height:140px;object-fit:cover">
        <?php endif; ?>
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-start">
            <h6 class="fw-bold mb-1"><?= clean($r['room_number']) ?> <span class="text-muted fw-normal small">(<?= clean($r['hostel_name']) ?>)</span></h6>
            <?= status_badge($r['status']) ?>
          </div>
          <p class="small text-muted mb-1">Floor <?= (int) $r['floor'] ?> · <?= ucfirst($r['room_type']) ?> · <?= (int) $r['current_occupancy'] ?>/<?= (int) $r['capacity'] ?> occupied</p>
          <p class="small text-muted mb-1"><?= clean($r['facilities'] ?: 'No facilities listed') ?></p>
          <p class="fw-semibold text-emerald mb-2"><?= format_money($r['rent_amount']) ?> / month</p>
          <div class="d-flex gap-2">
            <button class="btn btn-sm btn-outline-secondary edit-room-btn"
              data-id="<?= $r['id'] ?>" data-num="<?= clean($r['room_number']) ?>" data-floor="<?= $r['floor'] ?>"
              data-type="<?= $r['room_type'] ?>" data-cap="<?= $r['capacity'] ?>" data-rent="<?= $r['rent_amount'] ?>"
              data-fac="<?= clean($r['facilities']) ?>" data-status="<?= $r['status'] ?>"
              data-bs-toggle="modal" data-bs-target="#editRoomModal"><i class="bi bi-pencil"></i></button>
            <form method="POST" class="d-inline"><?= csrf_field() ?>
              <input type="hidden" name="action" value="delete_room"><input type="hidden" name="room_id" value="<?= $r['id'] ?>">
              <button class="btn btn-sm btn-outline-danger" data-confirm="Delete this room?"><i class="bi bi-trash"></i></button>
            </form>
          </div>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (!$rooms): ?><div class="col-12 text-center text-muted py-4">No rooms added yet.</div><?php endif; ?>
</div>

<!-- Add Hostel Modal -->
<div class="modal fade" id="hostelModal"><div class="modal-dialog"><div class="modal-content">
  <form method="POST">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_hostel">
    <div class="modal-header"><h5 class="modal-title">Add Hostel</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <div class="mb-2"><label class="form-label small">Name</label><input name="name" class="form-control" required></div>
      <div class="mb-2"><label class="form-label small">Building</label><input name="building" class="form-control"></div>
      <div class="mb-2"><label class="form-label small">Block</label><input name="block" class="form-control"></div>
      <div class="mb-2"><label class="form-label small">Address</label><input name="address" class="form-control"></div>
      <div class="mb-2"><label class="form-label small">Total Floors</label><input type="number" name="total_floors" class="form-control" value="1" min="1"></div>
      <div class="mb-2"><label class="form-label small">Manager</label>
        <select name="manager_id" class="form-select"><option value="">— Unassigned —</option>
          <?php foreach ($managers as $m): ?><option value="<?= $m['id'] ?>"><?= clean($m['full_name']) ?></option><?php endforeach; ?>
        </select></div>
    </div>
    <div class="modal-footer"><button class="btn btn-success">Save Hostel</button></div>
  </form>
</div></div></div>

<!-- Add Room Modal -->
<div class="modal fade" id="roomModal"><div class="modal-dialog"><div class="modal-content">
  <form method="POST" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="action" value="add_room">
    <div class="modal-header"><h5 class="modal-title">Add Room</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <div class="mb-2"><label class="form-label small">Hostel</label>
        <select name="hostel_id" class="form-select" required>
          <?php foreach ($hostels as $h): ?><option value="<?= $h['id'] ?>"><?= clean($h['name']) ?></option><?php endforeach; ?>
        </select></div>
      <div class="row g-2">
        <div class="col-6"><label class="form-label small">Room Number</label><input name="room_number" class="form-control" required></div>
        <div class="col-6"><label class="form-label small">Floor</label><input type="number" name="floor" class="form-control" value="1" min="0" required></div>
      </div>
      <div class="row g-2 mt-1">
        <div class="col-6"><label class="form-label small">Room Type</label>
          <select name="room_type" class="form-select"><option value="single">Single</option><option value="double" selected>Double</option><option value="triple">Triple</option><option value="dormitory">Dormitory</option></select></div>
        <div class="col-6"><label class="form-label small">Capacity</label><input type="number" name="capacity" class="form-control" value="2" min="1" required></div>
      </div>
      <div class="mb-2 mt-2"><label class="form-label small">Rent Amount (BDT/month)</label><input type="number" step="0.01" name="rent_amount" class="form-control" required></div>
      <div class="mb-2"><label class="form-label small">Facilities (comma separated)</label><input name="facilities" class="form-control" placeholder="AC, WiFi, Attached Bath"></div>
      <div class="mb-2"><label class="form-label small">Room Image</label><input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp"></div>
    </div>
    <div class="modal-footer"><button class="btn btn-success">Save Room</button></div>
  </form>
</div></div></div>

<!-- Edit Room Modal -->
<div class="modal fade" id="editRoomModal"><div class="modal-dialog"><div class="modal-content">
  <form method="POST" id="editRoomForm">
    <?= csrf_field() ?><input type="hidden" name="action" value="edit_room">
    <input type="hidden" name="room_id" id="er_id">
    <div class="modal-header"><h5 class="modal-title">Edit Room</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <div class="row g-2">
        <div class="col-6"><label class="form-label small">Room Number</label><input name="room_number" id="er_num" class="form-control" required></div>
        <div class="col-6"><label class="form-label small">Floor</label><input type="number" name="floor" id="er_floor" class="form-control" required></div>
      </div>
      <div class="row g-2 mt-1">
        <div class="col-6"><label class="form-label small">Room Type</label>
          <select name="room_type" id="er_type" class="form-select"><option value="single">Single</option><option value="double">Double</option><option value="triple">Triple</option><option value="dormitory">Dormitory</option></select></div>
        <div class="col-6"><label class="form-label small">Capacity</label><input type="number" name="capacity" id="er_cap" class="form-control" required></div>
      </div>
      <div class="mb-2 mt-2"><label class="form-label small">Rent Amount</label><input type="number" step="0.01" name="rent_amount" id="er_rent" class="form-control" required></div>
      <div class="mb-2"><label class="form-label small">Facilities</label><input name="facilities" id="er_fac" class="form-control"></div>
      <div class="mb-2"><label class="form-label small">Status</label>
        <select name="status" id="er_status" class="form-select"><option value="vacant">Vacant</option><option value="partially_occupied">Partially Occupied</option><option value="full">Full</option><option value="maintenance">Maintenance</option></select></div>
    </div>
    <div class="modal-footer"><button class="btn btn-success">Update Room</button></div>
  </form>
</div></div></div>

<script>
document.querySelectorAll('.edit-room-btn').forEach(btn => {
  btn.addEventListener('click', function () {
    document.getElementById('er_id').value = this.dataset.id;
    document.getElementById('er_num').value = this.dataset.num;
    document.getElementById('er_floor').value = this.dataset.floor;
    document.getElementById('er_type').value = this.dataset.type;
    document.getElementById('er_cap').value = this.dataset.cap;
    document.getElementById('er_rent').value = this.dataset.rent;
    document.getElementById('er_fac').value = this.dataset.fac;
    document.getElementById('er_status').value = this.dataset.status;
  });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
