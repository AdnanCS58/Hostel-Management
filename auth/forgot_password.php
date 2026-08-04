<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../helpers/mailer.php';

start_secure_session();

$errors = [];
$sent = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $email = trim($_POST['email'] ?? '');

    if (!validate_email($email)) {
        $errors[] = 'Please provide a valid email address.';
    } else {
        $stmt = $pdo->prepare('SELECT id, full_name FROM users WHERE email = :email');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        // Always show the same success message whether or not the account exists,
        // so the form can't be used to enumerate registered emails.
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $pdo->prepare(
                'INSERT INTO password_resets (user_id, token, expires_at)
                 VALUES (:uid, :token, DATE_ADD(NOW(), INTERVAL :mins MINUTE))'
            )->execute([
                'uid'   => $user['id'],
                'token' => hash('sha256', $token),
                'mins'  => PASSWORD_RESET_EXPIRY_MINUTES,
            ]);

            $link = rtrim(APP_URL, '/') . '/auth/reset_password.php?token=' . $token . '&uid=' . $user['id'];
            send_reset_link_email($email, $user['full_name'], $link);
            log_activity($pdo, $user['id'], 'Requested password reset', 'auth');
        }
        $sent = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password — <?= clean(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-wrapper">
  <div class="auth-card card shadow-lg border-0">
    <div class="card-body p-4 p-md-5">
      <div class="text-center mb-4">
        <div class="auth-logo mb-2"><i class="bi bi-key-fill"></i></div>
        <h4 class="fw-bold mb-0">Forgot Password</h4>
        <p class="text-muted small">Enter your email to receive a reset link</p>
      </div>

      <?php if ($sent): ?>
        <div class="alert alert-success">
          If an account with that email exists, a reset link has been sent. It expires in
          <?= PASSWORD_RESET_EXPIRY_MINUTES ?> minutes.
          <div class="small mt-2">Dev note: no SMTP configured? Check <code>/uploads/mail_log.txt</code>.</div>
        </div>
      <?php endif; ?>
      <?php if ($errors): ?>
        <div class="alert alert-danger"><?php foreach ($errors as $e) echo clean($e); ?></div>
      <?php endif; ?>

      <form method="POST">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" required autofocus>
        </div>
        <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">Send Reset Link</button>
      </form>
      <p class="text-center mt-4 mb-0 small"><a href="login.php">← Back to Login</a></p>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
