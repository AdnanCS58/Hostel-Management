<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['security_guard']);
$pageTitle = 'Scan QR Code';
$activePage = 'scan';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<div class="row g-3">
  <div class="col-lg-5">
    <div class="card">
      <div class="card-header">Camera Scanner</div>
      <div class="card-body">
        <div id="reader" style="width:100%"></div>
        <p class="text-muted small mt-2">Allow camera access, then hold the student's QR card in view. No camera? Enter the code manually below.</p>
        <form id="manualForm" class="d-flex gap-2">
          <input type="text" id="manualCode" class="form-control" placeholder="Enter QR code manually">
          <button class="btn btn-outline-success" type="submit">Verify</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-7">
    <div class="card" id="resultCard" style="display:none">
      <div class="card-header">Scan Result</div>
      <div class="card-body" id="resultBody"></div>
    </div>
    <div class="card" id="placeholderCard">
      <div class="card-body text-center text-muted py-5">
        <i class="bi bi-qr-code-scan fs-1 d-block mb-2"></i>
        Scan a student's QR code to see their details here.
      </div>
    </div>
  </div>
</div>

<script>
const csrfToken = <?= json_encode(csrf_token()) ?>;

async function verifyCode(code) {
  const res = await fetch('<?= rtrim(APP_URL,"/") ?>/security/verify_qr.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ code, csrf_token: csrfToken })
  });
  const data = await res.json();
  renderResult(data);
}

function renderResult(data) {
  document.getElementById('placeholderCard').style.display = 'none';
  const card = document.getElementById('resultCard');
  card.style.display = 'block';
  const body = document.getElementById('resultBody');

  if (!data.ok) {
    body.innerHTML = `<div class="alert alert-danger mb-0">${data.message}</div>`;
    return;
  }
  if (!data.student) {
    body.innerHTML = `<div class="alert alert-danger mb-0">${data.message}</div>`;
    return;
  }
  const s = data.student;
  const badge = data.valid
    ? '<span class="badge bg-success fs-6">VALID</span>'
    : '<span class="badge bg-danger fs-6">INVALID / INACTIVE</span>';
  body.innerHTML = `
    <div class="d-flex align-items-center gap-3 mb-3">
      <img src="${s.photo}" width="72" height="72" class="rounded-circle" style="object-fit:cover">
      <div>
        <h5 class="mb-0">${s.name}</h5>
        <div class="text-muted small">${s.code}</div>
        ${badge}
      </div>
    </div>
    <table class="table table-sm mb-0">
      <tr><th>Room</th><td>${s.room}</td></tr>
      <tr><th>Hostel</th><td>${s.hostel}</td></tr>
      <tr><th>Status</th><td>${s.status}</td></tr>
      <tr><th>Scan Time</th><td>${s.scan_time}</td></tr>
    </table>
  `;
  showToast(data.valid ? 'success' : 'error', data.valid ? 'Valid student verified.' : 'Invalid or inactive QR code.');
}

document.getElementById('manualForm').addEventListener('submit', function (e) {
  e.preventDefault();
  const code = document.getElementById('manualCode').value.trim();
  if (code) verifyCode(code);
});

// Camera scanner (gracefully does nothing if no camera/permission available)
try {
  const scanner = new Html5Qrcode('reader');
  Html5Qrcode.getCameras().then(cameras => {
    if (cameras && cameras.length) {
      scanner.start(cameras[0].id, { fps: 10, qrbox: 220 }, decodedText => {
        verifyCode(decodedText);
      }).catch(() => {});
    }
  }).catch(() => {
    document.getElementById('reader').innerHTML = '<p class="text-muted small">No camera available — use manual entry.</p>';
  });
} catch (e) {
  document.getElementById('reader').innerHTML = '<p class="text-muted small">Camera scanner unavailable — use manual entry.</p>';
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
