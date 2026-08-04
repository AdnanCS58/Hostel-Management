<?php
/**
 * NOTE: named profile_page.php (not profile.php) because this directory's
 * .htaccess denies all direct web access to /includes/. The publicly
 * reachable entry point is /account/profile.php, which requires this file.
 */
require_once __DIR__ . '/auth_check.php';
$user = require_login();
$pageTitle = 'Profile Settings';
$activePage = 'profile';

$errors = [];
$success = null;

$stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id');
$stmt->execute(['id' => $user['id']]);
$account = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $formType = $_POST['form_type'] ?? '';

    if ($formType === 'profile') {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if (strlen($fullName) < 3) {
            $errors[] = 'Full name must be at least 3 characters.';
        } else {
            $pdo->prepare('UPDATE users SET full_name = :n, phone = :p WHERE id = :id')
                ->execute(['n' => $fullName, 'p' => $phone, 'id' => $user['id']]);
            $_SESSION['user_name'] = $fullName;
            log_activity($pdo, $user['id'], 'Updated profile', 'account');
            set_flash('success', 'Profile updated successfully.');
            redirect('includes/profile.php');
        }
    } elseif ($formType === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $account['password_hash'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($new) < 8 || !preg_match('/[A-Z]/', $new) || !preg_match('/[0-9]/', $new)) {
            $errors[] = 'New password must be at least 8 characters with an uppercase letter and a number.';
        } elseif ($new !== $confirm) {
            $errors[] = 'New passwords do not match.';
        } else {
            $pdo->prepare('UPDATE users SET password_hash = :h WHERE id = :id')
                ->execute(['h' => password_hash($new, PASSWORD_DEFAULT), 'id' => $user['id']]);
            log_activity($pdo, $user['id'], 'Changed password', 'account');
            set_flash('success', 'Password changed successfully.');
            redirect('includes/profile.php');
        }
    }
}

require_once __DIR__ . '/header.php';
require_once __DIR__ . '/sidebar.php';
require_once __DIR__ . '/topbar.php';
?>

<?php if ($errors): ?>
  <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Profile Information</div>
      <div class="card-body">
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="form_type" value="profile">
          <div class="mb-3"><label class="form-label">Full Name</label>
            <input type="text" name="full_name" class="form-control" value="<?= clean($account['full_name']) ?>" required></div>
          <div class="mb-3"><label class="form-label">Email (read-only)</label>
            <input type="email" class="form-control" value="<?= clean($account['email']) ?>" disabled></div>
          <div class="mb-3"><label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" value="<?= clean($account['phone'] ?? '') ?>"></div>
          <button type="submit" class="btn btn-success">Save Changes</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="card">
      <div class="card-header">Change Password</div>
      <div class="card-body">
        <form method="POST">
          <?= csrf_field() ?>
          <input type="hidden" name="form_type" value="password">
          <div class="mb-3"><label class="form-label">Current Password</label>
            <input type="password" name="current_password" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">New Password</label>
            <input type="password" name="new_password" class="form-control" required minlength="8"></div>
          <div class="mb-3"><label class="form-label">Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" required minlength="8"></div>
          <button type="submit" class="btn btn-success">Update Password</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
