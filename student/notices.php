<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['student']);
$pageTitle = 'Notice Board';
$activePage = 'notices';

$notices = $pdo->query("SELECT n.*, u.full_name AS author FROM notices n JOIN users u ON u.id = n.created_by
                         WHERE n.publish_at <= NOW() ORDER BY n.is_pinned DESC, n.publish_at DESC")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="row justify-content-center">
  <div class="col-lg-8">
    <?php foreach ($notices as $n): ?>
      <div class="card mb-3">
        <div class="card-body">
          <h6 class="mb-1"><?= $n['is_pinned'] ? '<span class="badge bg-warning text-dark me-1">Pinned</span>' : '' ?><?= clean($n['title']) ?></h6>
          <p class="text-muted small mb-2">By <?= clean($n['author']) ?> · <?= format_date($n['publish_at'], 'd M Y, h:i A') ?></p>
          <p class="mb-2"><?= nl2br(clean($n['content'])) ?></p>
          <?php if ($n['attachment']): ?><a href="<?= rtrim(APP_URL,'/') ?>/<?= clean($n['attachment']) ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-file-earmark-pdf me-1"></i>View Attachment</a><?php endif; ?>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$notices): ?><div class="text-center text-muted py-5">No notices published yet.</div><?php endif; ?>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
