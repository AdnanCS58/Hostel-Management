<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['super_admin', 'hostel_manager']);
$pageTitle = 'Student Profile';
$activePage = 'students';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT s.*, u.full_name, u.email, u.phone, u.photo
                        FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = :id");
$stmt->execute(['id' => $id]);
$student = $stmt->fetch();
if (!$student) { set_flash('error', 'Student not found.'); redirect('admin/students.php'); }

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'profile') {
        $data = [
            'department'        => trim($_POST['department'] ?? ''),
            'semester'          => trim($_POST['semester'] ?? ''),
            'guardian_name'     => trim($_POST['guardian_name'] ?? ''),
            'guardian_phone'    => trim($_POST['guardian_phone'] ?? ''),
            'emergency_contact' => trim($_POST['emergency_contact'] ?? ''),
            'address'           => trim($_POST['address'] ?? ''),
            'blood_group'       => trim($_POST['blood_group'] ?? ''),
            'admission_date'    => $_POST['admission_date'] ?: null,
            'id'                => $id,
        ];
        $pdo->prepare("UPDATE students SET department=:department, semester=:semester,
                        guardian_name=:guardian_name, guardian_phone=:guardian_phone,
                        emergency_contact=:emergency_contact, address=:address,
                        blood_group=:blood_group, admission_date=:admission_date WHERE id=:id")
            ->execute($data);

        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if ($fullName) {
            $pdo->prepare('UPDATE users SET full_name=:n, phone=:p WHERE id=:id')
                ->execute(['n' => $fullName, 'p' => $phone, 'id' => $student['user_id']]);
        }
        log_activity($pdo, $user['id'], "Updated profile for student #$id", 'students');
        set_flash('success', 'Student profile updated.');
        redirect('admin/student_edit.php?id=' . $id);
    }

    if ($formType === 'document' && !empty($_FILES['document']['name'])) {
        [$ok, $result] = validate_uploaded_file($_FILES['document'], ALLOWED_DOC_TYPES);
        if (!$ok) {
            $errors[] = $result;
        } else {
            $filename = safe_filename($_FILES['document']['name']);
            $dest = __DIR__ . '/../uploads/documents/' . $filename;
            move_uploaded_file($_FILES['document']['tmp_name'], $dest);
            $pdo->prepare('INSERT INTO student_documents (student_id, document_type, file_path) VALUES (:sid, :type, :path)')
                ->execute(['sid' => $id, 'type' => trim($_POST['document_type'] ?? 'Document'), 'path' => 'uploads/documents/' . $filename]);
            log_activity($pdo, $user['id'], "Uploaded document for student #$id", 'students');
            set_flash('success', 'Document uploaded.');
            redirect('admin/student_edit.php?id=' . $id);
        }
    }
}

$docs = $pdo->prepare('SELECT * FROM student_documents WHERE student_id = :id ORDER BY uploaded_at DESC');
$docs->execute(['id' => $id]);
$documents = $docs->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<a href="students.php" class="btn btn-sm btn-light mb-3"><i class="bi bi-arrow-left me-1"></i>Back to Students</a>

<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $e) echo clean($e); ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card text-center">
      <div class="card-body">
        <img src="<?= rtrim(APP_URL,'/') ?>/<?= clean($student['photo']) ?>" class="rounded-circle mb-3" width="90" height="90" style="object-fit:cover">
        <h5 class="mb-0"><?= clean($student['full_name']) ?></h5>
        <p class="text-muted small"><?= clean($student['student_code']) ?></p>
        <div class="d-flex justify-content-center gap-2 mb-2"><?= status_badge($student['status']) ?></div>
        <hr>
        <p class="text-start small mb-1"><i class="bi bi-envelope me-2"></i><?= clean($student['email']) ?></p>
        <p class="text-start small mb-1"><i class="bi bi-telephone me-2"></i><?= clean($student['phone'] ?: '—') ?></p>
        <p class="text-start small mb-0"><i class="bi bi-droplet me-2"></i><?= clean($student['blood_group'] ?: '—') ?></p>
      </div>
    </div>

    <div class="card mt-3">
      <div class="card-header">Documents</div>
      <div class="card-body">
        <?php foreach ($documents as $d): ?>
          <div class="d-flex justify-content-between align-items-center mb-2">
            <a href="<?= rtrim(APP_URL,'/') ?>/<?= clean($d['file_path']) ?>" target="_blank"><i class="bi bi-file-earmark-text me-1"></i><?= clean($d['document_type']) ?></a>
            <span class="text-muted small"><?= format_date($d['uploaded_at']) ?></span>
          </div>
        <?php endforeach; ?>
        <?php if (!$documents): ?><p class="text-muted small">No documents uploaded yet.</p><?php endif; ?>
        <form method="POST" enctype="multipart/form-data" class="mt-3">
          <?= csrf_field() ?>
          <input type="hidden" name="form_type" value="document">
          <input type="text" name="document_type" class="form-control form-control-sm mb-2" placeholder="Document type (e.g. NID, Photo ID)" required>
          <input type="file" name="document" class="form-control form-control-sm mb-2" accept=".pdf,.jpg,.jpeg,.png" required>
          <button class="btn btn-sm btn-success w-100">Upload</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <div class="card">
      <div class="card-header">Edit Profile</div>
      <div class="card-body">
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="form_type" value="profile">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label small">Full Name</label>
              <input type="text" name="full_name" class="form-control" value="<?= clean($student['full_name']) ?>"></div>
            <div class="col-md-6"><label class="form-label small">Phone</label>
              <input type="text" name="phone" class="form-control" value="<?= clean($student['phone'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label small">Department</label>
              <input type="text" name="department" class="form-control" value="<?= clean($student['department'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label small">Semester</label>
              <input type="text" name="semester" class="form-control" value="<?= clean($student['semester'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label small">Guardian Name</label>
              <input type="text" name="guardian_name" class="form-control" value="<?= clean($student['guardian_name'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label small">Guardian Phone</label>
              <input type="text" name="guardian_phone" class="form-control" value="<?= clean($student['guardian_phone'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label small">Emergency Contact</label>
              <input type="text" name="emergency_contact" class="form-control" value="<?= clean($student['emergency_contact'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label small">Blood Group</label>
              <input type="text" name="blood_group" class="form-control" value="<?= clean($student['blood_group'] ?? '') ?>" placeholder="e.g. B+"></div>
            <div class="col-md-6"><label class="form-label small">Admission Date</label>
              <input type="date" name="admission_date" class="form-control" value="<?= clean($student['admission_date'] ?? '') ?>"></div>
            <div class="col-12"><label class="form-label small">Address</label>
              <textarea name="address" class="form-control" rows="2"><?= clean($student['address'] ?? '') ?></textarea></div>
          </div>
          <button type="submit" class="btn btn-success mt-3"><i class="bi bi-save me-1"></i>Save Changes</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
