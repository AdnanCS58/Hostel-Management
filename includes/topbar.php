<div class="hms-content">
  <div class="hms-topbar">
    <div class="d-flex align-items-center gap-3">
      <button class="btn btn-sm btn-light d-lg-none" id="sidebarToggle"><i class="bi bi-list fs-5"></i></button>
      <h5 class="mb-0 fw-bold"><?= clean($pageTitle) ?></h5>
    </div>
    <div class="d-flex align-items-center gap-3">
      <button class="btn btn-sm btn-light" id="darkModeToggle" title="Toggle dark mode"><i class="bi bi-moon-stars"></i></button>
      <div class="dropdown">
        <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
          <img src="<?= rtrim(APP_URL,'/') ?>/<?= clean($user['photo']) ?>" class="avatar-sm me-2" alt="">
          <span class="fw-semibold text-dark small d-none d-sm-inline"><?= clean($user['name']) ?></span>
        </a>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><span class="dropdown-item-text small text-muted"><?= clean(ucwords(str_replace('_',' ',$user['role']))) ?></span></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="<?= rtrim(APP_URL,'/') ?>/account/profile.php"><i class="bi bi-person me-2"></i>Profile</a></li>
          <li><a class="dropdown-item text-danger" href="<?= rtrim(APP_URL,'/') ?>/auth/logout.php" data-confirm="Log out?"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
        </ul>
      </div>
    </div>
  </div>
  <div class="hms-main">
