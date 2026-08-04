<?php
/**
 * Shared dashboard header. Expects $pageTitle to be set by the including page.
 * Must be included AFTER auth_check.php + require_role() so current_user() works.
 */
$user = current_user();
$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= clean($pageTitle) ?> — <?= clean(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@1.13.11/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<link rel="stylesheet" href="<?= rtrim(APP_URL,'/') ?>/assets/css/style.css">
</head>
<body data-auth-guard="1"
      data-session-lifetime="<?= SESSION_LIFETIME ?>"
      data-logout-url="<?= rtrim(APP_URL,'/') ?>/auth/logout.php">

<div class="toast-container position-fixed top-0 end-0 p-3" id="toastContainer" style="z-index:1080"></div>

<?php foreach (get_flashes() as $f): ?>
  <div data-toast class="toast align-items-center text-white bg-<?= clean($f['type'] === 'error' ? 'danger' : $f['type']) ?> border-0 position-fixed top-0 end-0 m-3" style="z-index:1080" role="alert">
    <div class="d-flex">
      <div class="toast-body"><?= clean($f['message']) ?></div>
      <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
    </div>
  </div>
<?php endforeach; ?>
