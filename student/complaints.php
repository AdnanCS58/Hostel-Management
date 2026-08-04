<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['student']);
$pageTitle = 'My Complaints';
$activePage = 'complaints';

$stmt = $pdo->prepare('SELECT id FROM students WHERE user_id = :uid');
$stmt->execute(['uid' => $user['id']]);
$studentId = $stmt->fetchColumn();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'submit') {
        $category = trim($_POST['category'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $priority = $_POST['priority'] ?? 'medium';

        if (!$category || !$description) {
            $errors[] = 'Category and description are required.';
        } else {
            $imagePath = null;
            if (!empty($_FILES['image']['name'])) {
                [$ok, $result] = validate_uploaded_file($_FILES['image'], ALLOWED_IMAGE_TYPES);
                if ($ok) {
                    $filename = safe_filename($_FILES['image']['name']);
                    move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/../uploads/complaints/' . $filename);
                    $imagePath = 'uploads/complaints/' . $filename;
                } else {
                    $errors[] = $result;
                }
            }
            if (!$errors) {
                $pdo->prepare('INSERT INTO complaints (student_id, category, description, priority, image) VALUES (:sid, :cat, :desc, :pri, :img)')
                    ->execute(['sid' => $studentId, 'cat' => $category, 'desc' => $description, 'pri' => $priority, 'img' => $imagePath]);
                log_activity($pdo, $user['id'], 'Submitted a complaint', 'complaints');
                set_flash('success', 'Complaint submitted successfully.');
                redirect('student/complaints.php');
            }
        }
    }

    if ($formType === 'comment') {
        $complaintId = (int) $_POST['complaint_id'];
        if (trim($_POST['comment'] ?? '') !== '') {
            $pdo->prepare('INSERT INTO complaint_comments (complaint_id, user_id, comment) VALUES (:cid, :uid, :c)')
                ->execute(['cid' => $complaintId, 'uid' => $user['id'], 'c' => trim($_POST['comment'])]);
        }
        redirect('student/complaints.php');
    }
}

$complaints = $pdo->prepare('SELECT * FROM complaints WHERE student_id = :sid ORDER BY created_at DESC');
$complaints->execute(['sid' => $studentId]);
$complaints = $complaints->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $e) echo clean($e); ?></div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Submit a Complaint</div>
      <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
          <?= csrf_field() ?><input type="hidden" name="form_type" value="submit">
          <div class="mb-2"><label class="form-label small">Category</label>
            <select name="category" class="form-select" required>
              <option value="Electrical">Electrical</option><option value="Water">Water</option>
              <option value="Furniture">Furniture</option><option value="Internet">Internet</option>
              <option value="Cleaning">Cleaning</option><option value="Other">Other</option>
            </select></div>
          <div class="mb-2"><label class="form-label small">Priority</label>
            <select name="priority" class="form-select">
              <option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option>
            </select></div>
          <div class="mb-2"><label class="form-label small">Description</label>
            <textarea name="description" class="form-control" rows="3" required></textarea></div>
          <div class="mb-2"><label class="form-label small">Attach Photo (optional)</label>
            <input type="file" name="image" class="form-control" accept=".jpg,.jpeg,.png,.webp"></div>
          <button class="btn btn-success w-100">Submit Complaint</button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-8">
    <?php foreach ($complaints as $c): ?>
      <div class="card mb-3">
        <div class="card-body">
          <div class="d-flex justify-content-between">
            <h6><?= clean($c['category']) ?> <span class="badge bg-<?= $c['priority']==='high'?'danger':($c['priority']==='medium'?'warning':'secondary') ?>"><?= ucfirst($c['priority']) ?></span></h6>
            <?= status_badge($c['status']) ?>
          </div>
          <p class="small text-muted mb-1"><?= format_date($c['created_at'], 'd M Y, h:i A') ?></p>
          <p><?= clean($c['description']) ?></p>
          <?php if ($c['image']): ?><img src="<?= rtrim(APP_URL,'/') ?>/<?= clean($c['image']) ?>" class="img-fluid rounded mb-2" style="max-height:150px"><?php endif; ?>

          <button class="btn btn-sm btn-light w-100" data-bs-toggle="collapse" data-bs-target="#c-<?= $c['id'] ?>">View Updates</button>
          <div class="collapse mt-2" id="c-<?= $c['id'] ?>">
            <?php
              $cs = $pdo->prepare("SELECT cc.*, u.full_name FROM complaint_comments cc JOIN users u ON u.id = cc.user_id WHERE complaint_id = :id ORDER BY cc.created_at");
              $cs->execute(['id' => $c['id']]);
              $rows = $cs->fetchAll();
              if (!$rows): ?><p class="small text-muted">No updates yet.</p><?php endif;
              foreach ($rows as $cm): ?>
                <div class="border-bottom py-1 small"><strong><?= clean($cm['full_name']) ?>:</strong> <?= clean($cm['comment']) ?></div>
            <?php endforeach; ?>
            <form method="POST" class="d-flex gap-1 mt-2"><?= csrf_field() ?><input type="hidden" name="form_type" value="comment"><input type="hidden" name="complaint_id" value="<?= $c['id'] ?>">
              <input type="text" name="comment" class="form-control form-control-sm" placeholder="Add a reply...">
              <button class="btn btn-sm btn-success">Reply</button>
            </form>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$complaints): ?><div class="text-center text-muted py-5">You haven't submitted any complaints yet.</div><?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
