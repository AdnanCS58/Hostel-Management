<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['super_admin', 'hostel_manager']);
$pageTitle = 'Reports';
$activePage = 'reports';

$reportType = $_GET['type'] ?? 'students';
$from = $_GET['from'] ?? date('Y-m-01');
$to = $_GET['to'] ?? date('Y-m-d');

$reportQueries = [
    'students' => [
        'label' => 'Student Report',
        'sql' => "SELECT s.student_code, u.full_name, u.email, s.department, s.semester, s.status, s.admission_date
                  FROM students s JOIN users u ON u.id = s.user_id
                  WHERE (s.admission_date IS NULL OR s.admission_date BETWEEN :from AND :to) ORDER BY s.id DESC",
        'headers' => ['Code','Name','Email','Department','Semester','Status','Admission Date'],
    ],
    'rooms' => [
        'label' => 'Room Report',
        'sql' => "SELECT r.room_number, h.name AS hostel, r.room_type, r.capacity, r.current_occupancy, r.rent_amount, r.status
                  FROM rooms r JOIN hostels h ON h.id = r.hostel_id ORDER BY h.name, r.room_number",
        'headers' => ['Room','Hostel','Type','Capacity','Occupied','Rent','Status'],
    ],
    'occupancy' => [
        'label' => 'Occupancy Report',
        'sql' => "SELECT h.name AS hostel, COUNT(r.id) total_rooms,
                         SUM(r.current_occupancy) occupied_beds, SUM(r.capacity) total_beds,
                         ROUND(SUM(r.current_occupancy)/NULLIF(SUM(r.capacity),0)*100,1) occupancy_pct
                  FROM hostels h LEFT JOIN rooms r ON r.hostel_id = h.id GROUP BY h.id",
        'headers' => ['Hostel','Total Rooms','Occupied Beds','Total Beds','Occupancy %'],
    ],
    'visitors' => [
        'label' => 'Visitor Report',
        'sql' => "SELECT u.full_name AS student, s.student_code, v.visitor_name, v.purpose, v.check_in, v.check_out
                  FROM visitors v JOIN students s ON s.id = v.student_id JOIN users u ON u.id = s.user_id
                  WHERE DATE(v.created_at) BETWEEN :from AND :to ORDER BY v.created_at DESC",
        'headers' => ['Student','Code','Visitor','Purpose','Check In','Check Out'],
    ],
    'rent' => [
        'label' => 'Rent Collection Report',
        'sql' => "SELECT u.full_name AS student, s.student_code, i.invoice_number, i.billing_month, i.total_amount, i.status
                  FROM invoices i JOIN students s ON s.id = i.student_id JOIN users u ON u.id = s.user_id
                  WHERE i.billing_month BETWEEN :from AND :to ORDER BY i.billing_month DESC",
        'headers' => ['Student','Code','Invoice','Billing Month','Amount','Status'],
    ],
    'complaints' => [
        'label' => 'Complaint Report',
        'sql' => "SELECT u.full_name AS student, s.student_code, c.category, c.priority, c.status, c.created_at
                  FROM complaints c JOIN students s ON s.id = c.student_id JOIN users u ON u.id = s.user_id
                  WHERE DATE(c.created_at) BETWEEN :from AND :to ORDER BY c.created_at DESC",
        'headers' => ['Student','Code','Category','Priority','Status','Date'],
    ],
    'leave' => [
        'label' => 'Leave Report',
        'sql' => "SELECT u.full_name AS student, s.student_code, l.from_date, l.to_date, l.status
                  FROM leave_applications l JOIN students s ON s.id = l.student_id JOIN users u ON u.id = s.user_id
                  WHERE l.from_date BETWEEN :from AND :to ORDER BY l.from_date DESC",
        'headers' => ['Student','Code','From','To','Status'],
    ],
];

$report = $reportQueries[$reportType] ?? $reportQueries['students'];
$needsDateFilter = !in_array($reportType, ['rooms', 'occupancy'], true);

$stmt = $pdo->prepare($report['sql']);
if ($needsDateFilter) {
    $stmt->execute(['from' => $from, 'to' => $to]);
} else {
    $stmt->execute();
}
$rows = $stmt->fetchAll();

if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $reportType . '_report_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $report['headers']);
    foreach ($rows as $r) fputcsv($out, $r);
    fclose($out);
    exit;
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2 align-items-end" method="GET">
      <div class="col-md-4">
        <label class="form-label small">Report Type</label>
        <select name="type" class="form-select" onchange="this.form.submit()">
          <?php foreach ($reportQueries as $key => $r): ?>
            <option value="<?= $key ?>" <?= $reportType === $key ? 'selected' : '' ?>><?= clean($r['label']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($needsDateFilter): ?>
      <div class="col-md-3"><label class="form-label small">From</label><input type="date" name="from" class="form-control" value="<?= clean($from) ?>"></div>
      <div class="col-md-3"><label class="form-label small">To</label><input type="date" name="to" class="form-control" value="<?= clean($to) ?>"></div>
      <?php endif; ?>
      <div class="col-md-2"><button class="btn btn-success w-100">Apply</button></div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span><?= clean($report['label']) ?> (<?= count($rows) ?> records)</span>
    <a href="?<?= http_build_query(array_merge($_GET, ['export'=>'csv'])) ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-file-earmark-excel me-1"></i>Export (Excel/CSV)</a>
  </div>
  <div class="card-body p-0">
    <table class="table mb-0" id="reportTable">
      <thead><tr><?php foreach ($report['headers'] as $h): ?><th class="ps-3"><?= clean($h) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
        <?php if (!$rows): ?><tr><td colspan="<?= count($report['headers']) ?>" class="text-center text-muted py-4">No data for the selected range.</td></tr><?php endif; ?>
        <?php foreach ($rows as $row): ?>
          <tr><?php foreach ($row as $val): ?><td class="ps-3"><?= clean((string) $val) ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<script>$(function(){ $('#reportTable').DataTable({ pageLength: 15, order: [] }); });</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
