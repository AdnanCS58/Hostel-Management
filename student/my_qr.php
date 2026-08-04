<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['student']);
$pageTitle = 'My QR Card';
$activePage = 'qr';

$stmt = $pdo->prepare("SELECT s.*, u.full_name, u.photo, r.room_number, h.name AS hostel_name
                        FROM students s JOIN users u ON u.id = s.user_id
                        LEFT JOIN rooms r ON r.id = s.room_id LEFT JOIN hostels h ON h.id = r.hostel_id
                        WHERE s.user_id = :uid");
$stmt->execute(['uid' => $user['id']]);
$student = $stmt->fetch();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>

<?php if (!$student || $student['status'] !== 'active'): ?>
  <div class="alert alert-warning">Your QR card will be available once your registration is approved and you're assigned a room.</div>
<?php else: ?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <div class="card">
      <div class="card-body text-center" id="qrCardPrintable">
        <div class="bg-navy text-white rounded-top p-3 mx-n3 mt-n3 mb-3">
          <h6 class="mb-0"><?= clean(APP_NAME) ?></h6>
          <small>Student Identification Card</small>
        </div>
        <img src="<?= rtrim(APP_URL,'/') ?>/<?= clean($student['photo']) ?>" class="rounded-circle mb-2" width="80" height="80" style="object-fit:cover">
        <h5 class="mb-0"><?= clean($student['full_name']) ?></h5>
        <p class="text-muted small mb-2"><?= clean($student['student_code']) ?></p>
        <p class="small mb-1">Room: <strong><?= clean($student['room_number'] ?: '—') ?></strong> (<?= clean($student['hostel_name'] ?: '—') ?>)</p>
        <div id="qrcode" class="d-flex justify-content-center my-3"></div>
        <p class="text-muted small mb-0">Present this code to Security at the gate</p>
      </div>
      <div class="card-footer text-center">
        <button class="btn btn-success btn-sm" onclick="window.print()"><i class="bi bi-printer me-1"></i>Print Card</button>
      </div>
    </div>
  </div>
</div>

<script>
new QRCode(document.getElementById('qrcode'), {
  text: <?= json_encode($student['qr_code']) ?>,
  width: 180, height: 180,
  colorDark: '#0f1f3d', colorLight: '#ffffff'
});
</script>
<style>@media print { .hms-sidebar, .hms-topbar, .btn, footer { display: none !important; } .hms-content { margin-left: 0 !important; } }</style>
<?php endif; ?>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
