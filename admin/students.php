<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['super_admin', 'hostel_manager']);
$pageTitle = 'Student Management';
$activePage = 'students';

// ---- Handle actions (PRG pattern) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $studentId = (int) ($_POST['student_id'] ?? 0);

    if ($action === 'approve') {
        $stmt = $pdo->prepare('SELECT user_id FROM students WHERE id = :id');
        $stmt->execute(['id' => $studentId]);
        if ($row = $stmt->fetch()) {
            $pdo->prepare("UPDATE students SET status = 'approved' WHERE id = :id")->execute(['id' => $studentId]);
            $pdo->prepare("UPDATE users SET status = 'active' WHERE id = :id")->execute(['id' => $row['user_id']]);
            log_activity($pdo, $user['id'], "Approved student #$studentId", 'students');
            set_flash('success', 'Student approved and account activated.');
        }
    } elseif ($action === 'reject') {
        $stmt = $pdo->prepare('SELECT user_id FROM students WHERE id = :id');
        $stmt->execute(['id' => $studentId]);
        if ($row = $stmt->fetch()) {
            $pdo->prepare("UPDATE users SET status = 'rejected' WHERE id = :id")->execute(['id' => $row['user_id']]);
            log_activity($pdo, $user['id'], "Rejected student #$studentId", 'students');
            set_flash('warning', 'Student registration rejected.');
        }
    } elseif ($action === 'suspend') {
        $stmt = $pdo->prepare('SELECT user_id FROM students WHERE id = :id');
        $stmt->execute(['id' => $studentId]);
        if ($row = $stmt->fetch()) {
            $pdo->prepare("UPDATE students SET status = 'suspended' WHERE id = :id")->execute(['id' => $studentId]);
            $pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = :id")->execute(['id' => $row['user_id']]);
            log_activity($pdo, $user['id'], "Suspended student #$studentId", 'students');
            set_flash('warning', 'Student suspended.');
        }
    } elseif ($action === 'delete') {
        if ($user['role'] !== 'super_admin') {
            set_flash('error', 'Only Super Admin can delete student records.');
        } else {
            $stmt = $pdo->prepare('SELECT user_id, room_id FROM students WHERE id = :id');
            $stmt->execute(['id' => $studentId]);
            if ($row = $stmt->fetch()) {
                $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $row['user_id']]); // cascades to students
                if ($row['room_id']) {
                    $pdo->prepare("UPDATE rooms SET current_occupancy = GREATEST(current_occupancy - 1, 0) WHERE id = :id")
                        ->execute(['id' => $row['room_id']]);
                }
                log_activity($pdo, $user['id'], "Deleted student #$studentId", 'students');
                set_flash('success', 'Student record deleted.');
            }
        }
    }
    redirect('admin/students.php' . (isset($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}

// ---- CSV export ----
if (($_GET['export'] ?? '') === 'csv') {
    $rows = $pdo->query("
        SELECT s.student_code, u.full_name, u.email, u.phone, s.department, s.semester,
               s.guardian_name, s.guardian_phone, s.blood_group, s.admission_date,
               r.room_number, s.status
        FROM students s JOIN users u ON u.id = s.user_id
        LEFT JOIN rooms r ON r.id = s.room_id
        ORDER BY s.id DESC
    ")->fetchAll();
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="students_export_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Student Code','Full Name','Email','Phone','Department','Semester','Guardian','Guardian Phone','Blood Group','Admission Date','Room','Status']);
    foreach ($rows as $r) fputcsv($out, $r);
    fclose($out);
    exit;
}

// ---- List with filters ----
$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['q'] ?? '');

$sql = "SELECT s.*, u.full_name, u.email, u.phone, u.photo, u.status AS account_status,
               r.room_number, h.name AS hostel_name
        FROM students s
        JOIN users u ON u.id = s.user_id
        LEFT JOIN rooms r ON r.id = s.room_id
        LEFT JOIN hostels h ON h.id = r.hostel_id
        WHERE 1=1";
$params = [];
if ($statusFilter) { $sql .= " AND s.status = :status"; $params['status'] = $statusFilter; }
if ($search) {
    $sql .= " AND (u.full_name LIKE :q OR s.student_code LIKE :q OR u.email LIKE :q OR s.department LIKE :q)";
    $params['q'] = "%$search%";
}
$sql .= " ORDER BY s.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="card mb-3">
  <div class="card-body">
    <form class="row g-2 align-items-end" method="GET">
      <div class="col-md-5">
        <label class="form-label small">Search</label>
        <input type="text" name="q" class="form-control" placeholder="Name, code, email, department..." value="<?= clean($search) ?>">
      </div>
      <div class="col-md-3">
        <label class="form-label small">Status</label>
        <select name="status" class="form-select">
          <option value="">All Statuses</option>
          <?php foreach (['pending','approved','active','suspended','checked_out'] as $s): ?>
            <option value="<?= $s ?>" <?= $statusFilter === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_',' ',$s)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <button class="btn btn-success w-100"><i class="bi bi-search me-1"></i>Filter</button>
      </div>
      <div class="col-md-2">
        <a href="?export=csv<?= $statusFilter ? '&status='.$statusFilter : '' ?>" class="btn btn-outline-success w-100"><i class="bi bi-download me-1"></i>Export</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header d-flex justify-content-between align-items-center">
    <span>All Students (<?= count($students) ?>)</span>
  </div>
  <div class="card-body p-0">
    <table class="table table-hover mb-0" id="studentsTable">
      <thead><tr>
        <th class="ps-3">Student</th><th>Code</th><th>Department</th><th>Room</th>
        <th>Account</th><th>Hostel Status</th><th class="pe-3">Actions</th>
      </tr></thead>
      <tbody>
        <?php if (!$students): ?><tr><td colspan="7" class="text-center text-muted py-4">No students found.</td></tr><?php endif; ?>
        <?php foreach ($students as $s): ?>
          <tr>
            <td class="ps-3">
              <div class="d-flex align-items-center gap-2">
                <img src="<?= rtrim(APP_URL,'/') ?>/<?= clean($s['photo']) ?>" class="avatar-sm">
                <div><div class="fw-semibold"><?= clean($s['full_name']) ?></div><div class="text-muted small"><?= clean($s['email']) ?></div></div>
              </div>
            </td>
            <td><?= clean($s['student_code']) ?></td>
            <td><?= clean($s['department'] ?: '—') ?></td>
            <td><?= clean($s['room_number'] ? $s['room_number'].' ('.$s['hostel_name'].')' : 'Unassigned') ?></td>
            <td><?= status_badge($s['account_status']) ?></td>
            <td><?= status_badge($s['status']) ?></td>
            <td class="pe-3">
              <div class="d-flex gap-1 flex-wrap">
                <a href="student_edit.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                <?php if ($s['status'] === 'pending' && $s['account_status'] === 'pending'): ?>
                  <form method="POST" class="d-inline"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="approve"><input type="hidden" name="student_id" value="<?= $s['id'] ?>">
                    <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i></button>
                  </form>
                  <form method="POST" class="d-inline"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="reject"><input type="hidden" name="student_id" value="<?= $s['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" data-confirm="Reject this registration?"><i class="bi bi-x-lg"></i></button>
                  </form>
                <?php elseif ($s['status'] !== 'suspended'): ?>
                  <form method="POST" class="d-inline"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="suspend"><input type="hidden" name="student_id" value="<?= $s['id'] ?>">
                    <button class="btn btn-sm btn-outline-warning" data-confirm="Suspend this student?"><i class="bi bi-pause-circle"></i></button>
                  </form>
                <?php endif; ?>
                <?php if ($user['role'] === 'super_admin'): ?>
                  <form method="POST" class="d-inline"><?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete"><input type="hidden" name="student_id" value="<?= $s['id'] ?>">
                    <button class="btn btn-sm btn-outline-danger" data-confirm="Permanently delete this student record?"><i class="bi bi-trash"></i></button>
                  </form>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<script>
$(function(){ $('#studentsTable').DataTable({ pageLength: 10, order: [] }); });
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
