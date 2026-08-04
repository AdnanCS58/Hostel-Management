<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';

start_secure_session();

$uid   = (int) ($_GET['uid'] ?? $_POST['uid'] ?? 0);
$token = $_GET['token'] ?? $_POST['token'] ?? '';
$errors = [];
$valid = false;

if ($uid && $token) {
    $stmt = $pdo->prepare(
        "SELECT id FROM password_resets
         WHERE user_id = :uid AND token = :token AND used = 0 AND expires_at >= NOW()
         ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute(['uid' => $uid, 'token' => hash('sha256', $token)]);
    $resetRow = $stmt->fetch();
    $valid = (bool) $resetRow;
}

if (!$valid && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $errors[] = 'This password reset link is invalid or has expired. Please request a new one.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $valid) {
    require_csrf();
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must be at least 8 characters and include an uppercase letter and a number.';
    } elseif ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    } else {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id')
            ->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $uid]);
        $pdo->prepare('UPDATE password_resets SET used = 1 WHERE id = :id')
            ->execute(['id' => $resetRow['id']]);
        log_activity($pdo, $uid, 'Reset password', 'auth');
        $pdo->commit();

        set_flash('success', 'Your password has been reset. Please sign in.');
        redirect('auth/login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password — <?= clean(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-wrapper">
  <div class="auth-card card shadow-lg border-0">
    <div class="card-body p-4 p-md-5">
      <div class="text-center mb-4">
        <div class="auth-logo mb-2"><i class="bi bi-shield-lock-fill"></i></div>
        <h4 class="fw-bold mb-0">Reset Password</h4>
      </div>

      <?php if ($errors): ?>
        <div class="alert alert-danger"><?php foreach ($errors as $e) echo clean($e); ?></div>
      <?php endif; ?>

      <?php if ($valid): ?>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="uid" value="<?= (int) $uid ?>">
        <input type="hidden" name="token" value="<?= clean($token) ?>">
        <div class="mb-3">
          <label class="form-label">New Password</label>
          <input type="password" name="password" class="form-control" required minlength="8" autofocus>
        </div>
        <div class="mb-3">
          <label class="form-label">Confirm New Password</label>
          <input type="password" name="confirm_password" class="form-control" required minlength="8">
        </div>
        <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">Reset Password</button>
      </form>
      <?php else: ?>
        <a href="forgot_password.php" class="btn btn-outline-success w-100">Request a new link</a>
      <?php endif; ?>
      <p class="text-center mt-4 mb-0 small"><a href="login.php">← Back to Login</a></p>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
