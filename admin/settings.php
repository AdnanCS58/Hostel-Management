<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['super_admin']);
$pageTitle = 'System Settings';
$activePage = 'settings';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    foreach ($_POST as $key => $value) {
        if ($key === 'csrf_token') continue;
        $pdo->prepare("INSERT INTO system_settings (setting_key, setting_value) VALUES (:k, :v)
                        ON DUPLICATE KEY UPDATE setting_value = :v2")
            ->execute(['k' => $key, 'v' => $value, 'v2' => $value]);
    }
    log_activity($pdo, $user['id'], 'Updated system settings', 'settings');
    set_flash('success', 'Settings saved. Note: SMTP/site changes made here are stored in the database; to take effect they also need to be reflected in config/config.php.');
    redirect('admin/settings.php');
}

$rows = $pdo->query('SELECT setting_key, setting_value FROM system_settings')->fetchAll();
$settings = [];
foreach ($rows as $r) $settings[$r['setting_key']] = $r['setting_value'];

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Site Settings</div>
      <div class="card-body">
        <form method="POST">
          <?= csrf_field() ?>
          <div class="mb-2"><label class="form-label small">Site Name</label>
            <input type="text" name="site_name" class="form-control" value="<?= clean($settings['site_name'] ?? '') ?>"></div>
          <div class="mb-2"><label class="form-label small">Default Theme</label>
            <select name="site_theme" class="form-select">
              <option value="light" <?= ($settings['site_theme'] ?? '')==='light'?'selected':'' ?>>Light</option>
              <option value="dark" <?= ($settings['site_theme'] ?? '')==='dark'?'selected':'' ?>>Dark</option>
            </select></div>
          <div class="mb-2"><label class="form-label small">Late Fee Percentage</label>
            <input type="number" name="late_fee_percentage" class="form-control" value="<?= clean($settings['late_fee_percentage'] ?? '5') ?>"></div>
          <button class="btn btn-success">Save Settings</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Email (SMTP) Settings</div>
      <div class="card-body">
        <p class="small text-muted">These are stored for reference. To actually enable SMTP delivery, also set <code>MAIL_HOST</code>, <code>MAIL_USERNAME</code>, <code>MAIL_PASSWORD</code> in <code>config/config.php</code> and install PHPMailer via Composer.</p>
        <form method="POST">
          <?= csrf_field() ?>
          <div class="mb-2"><label class="form-label small">SMTP Host</label><input type="text" name="smtp_host" class="form-control" value="<?= clean($settings['smtp_host'] ?? '') ?>"></div>
          <div class="mb-2"><label class="form-label small">SMTP Port</label><input type="text" name="smtp_port" class="form-control" value="<?= clean($settings['smtp_port'] ?? '587') ?>"></div>
          <div class="mb-2"><label class="form-label small">SMTP Username</label><input type="text" name="smtp_username" class="form-control" value="<?= clean($settings['smtp_username'] ?? '') ?>"></div>
          <div class="mb-2"><label class="form-label small">From Email</label><input type="email" name="smtp_from_email" class="form-control" value="<?= clean($settings['smtp_from_email'] ?? '') ?>"></div>
          <button class="btn btn-success">Save Email Settings</button>
        </form>
      </div>
    </div>

    <div class="card mt-3">
      <div class="card-header">Backup Database</div>
      <div class="card-body">
        <p class="small text-muted">Use phpMyAdmin's Export tab for reliable backups (Export &rarr; <code>hostel_management</code> &rarr; SQL format). A one-click in-app export requires shell access to <code>mysqldump</code>, which most shared XAMPP setups don't expose to PHP for security reasons.</p>
        <a href="http://localhost/phpmyadmin/db_export.php?db=hostel_management" target="_blank" class="btn btn-outline-success btn-sm">Open phpMyAdmin Export</a>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
