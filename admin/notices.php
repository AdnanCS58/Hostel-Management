<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['super_admin', 'hostel_manager']);
$pageTitle = 'Notice Board';
$activePage = 'notices';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $attachment = null;
        if (!empty($_FILES['attachment']['name'])) {
            [$ok, $result] = validate_uploaded_file($_FILES['attachment'], ['pdf']);
            if ($ok) {
                $filename = safe_filename($_FILES['attachment']['name']);
                move_uploaded_file($_FILES['attachment']['tmp_name'], __DIR__ . '/../uploads/documents/' . $filename);
                $attachment = 'uploads/documents/' . $filename;
            }
        }
        $publishAt = !empty($_POST['publish_at']) ? $_POST['publish_at'] : date('Y-m-d H:i:s');
        $pdo->prepare('INSERT INTO notices (title, content, attachment, is_pinned, publish_at, created_by)
                        VALUES (:title, :content, :att, :pin, :pub, :by)')
            ->execute([
                'title' => trim($_POST['title']), 'content' => trim($_POST['content']),
                'att' => $attachment, 'pin' => isset($_POST['is_pinned']) ? 1 : 0,
                'pub' => $publishAt, 'by' => $user['id'],
            ]);
        log_activity($pdo, $user['id'], 'Published a notice', 'notices');
        set_flash('success', 'Notice published.');
    }

    if ($action === 'toggle_pin') {
        $pdo->prepare('UPDATE notices SET is_pinned = NOT is_pinned WHERE id = :id')->execute(['id' => (int) $_POST['notice_id']]);
    }
    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM notices WHERE id = :id')->execute(['id' => (int) $_POST['notice_id']]);
        set_flash('success', 'Notice deleted.');
    }
    redirect('admin/notices.php');
}

$notices = $pdo->query("SELECT n.*, u.full_name AS author FROM notices n JOIN users u ON u.id = n.created_by ORDER BY n.is_pinned DESC, n.publish_at DESC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="row g-3">
  <div class="col-lg-4">
    <div class="card">
      <div class="card-header">Publish Notice</div>
      <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
          <?= csrf_field() ?><input type="hidden" name="action" value="create">
          <div class="mb-2"><label class="form-label small">Title</label><input name="title" class="form-control" required></div>
          <div class="mb-2"><label class="form-label small">Content</label><textarea name="content" class="form-control" rows="4" required></textarea></div>
          <div class="mb-2"><label class="form-label small">Attach PDF (optional)</label><input type="file" name="attachment" class="form-control" accept=".pdf"></div>
          <div class="mb-2"><label class="form-label small">Schedule (optional — leave blank to publish now)</label>
            <input type="datetime-local" name="publish_at" class="form-control"></div>
          <div class="form-check mb-2"><input type="checkbox" name="is_pinned" class="form-check-input" id="pinCheck"><label class="form-check-label" for="pinCheck">Pin as important</label></div>
          <button class="btn btn-success w-100">Publish</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-8">
    <?php foreach ($notices as $n): ?>
      <div class="card mb-3">
        <div class="card-body">
          <div class="d-flex justify-content-between">
            <h6 class="mb-1"><?= $n['is_pinned'] ? '<span class="badge bg-warning text-dark me-1">Pinned</span>' : '' ?><?= clean($n['title']) ?></h6>
            <div class="d-flex gap-1">
              <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_pin"><input type="hidden" name="notice_id" value="<?= $n['id'] ?>">
                <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-pin-angle"></i></button></form>
              <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="notice_id" value="<?= $n['id'] ?>">
                <button class="btn btn-sm btn-outline-danger" data-confirm="Delete this notice?"><i class="bi bi-trash"></i></button></form>
            </div>
          </div>
          <p class="text-muted small mb-2">By <?= clean($n['author']) ?> · <?= format_date($n['publish_at'], 'd M Y, h:i A') ?>
            <?= strtotime($n['publish_at']) > time() ? '<span class="badge bg-info">Scheduled</span>' : '' ?></p>
          <p class="mb-2"><?= nl2br(clean($n['content'])) ?></p>
          <?php if ($n['attachment']): ?><a href="<?= rtrim(APP_URL,'/') ?>/<?= clean($n['attachment']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-file-earmark-pdf me-1"></i>View Attachment</a><?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$notices): ?><div class="text-center text-muted py-5">No notices published yet.</div><?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
