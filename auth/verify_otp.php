<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../helpers/mailer.php';

start_secure_session();

if (empty($_SESSION['pending_otp_user_id'])) {
    redirect('auth/register.php');
}
$userId = (int) $_SESSION['pending_otp_user_id'];
$errors = [];

$stmt = $pdo->prepare('SELECT full_name, email FROM users WHERE id = :id');
$stmt->execute(['id' => $userId]);
$user = $stmt->fetch();
if (!$user) redirect('auth/register.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? 'verify';

    if ($action === 'resend') {
        $otp = generate_otp();
        $stmt = $pdo->prepare(
            'INSERT INTO otp_verifications (user_id, otp_code, purpose, expires_at)
             VALUES (:uid, :otp, "registration", DATE_ADD(NOW(), INTERVAL :mins MINUTE))'
        );
        $stmt->execute(['uid' => $userId, 'otp' => $otp, 'mins' => OTP_EXPIRY_MINUTES]);
        send_otp_email($user['email'], $user['full_name'], $otp, 'registration');
        set_flash('success', 'A new code has been sent to your email.');
        redirect('auth/verify_otp.php');
    }

    $submittedOtp = trim($_POST['otp_code'] ?? '');
    $stmt = $pdo->prepare(
        "SELECT id FROM otp_verifications
         WHERE user_id = :uid AND purpose = 'registration' AND otp_code = :otp
           AND used_at IS NULL AND expires_at >= NOW()
         ORDER BY id DESC LIMIT 1"
    );
    $stmt->execute(['uid' => $userId, 'otp' => $submittedOtp]);
    $record = $stmt->fetch();

    if (!$record) {
        $errors[] = 'That code is invalid or has expired. Please try again or resend a new code.';
    } else {
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE otp_verifications SET used_at = NOW() WHERE id = :id')
            ->execute(['id' => $record['id']]);
        $pdo->prepare('UPDATE users SET email_verified_at = NOW() WHERE id = :id')
            ->execute(['id' => $userId]);
        log_activity($pdo, $userId, 'Verified email via OTP', 'auth');
        $pdo->commit();

        unset($_SESSION['pending_otp_user_id']);
        set_flash('success', 'Email verified! Your account is now pending manager approval before you can log in.');
        redirect('auth/login.php');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Verify OTP — <?= clean(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-wrapper">
  <div class="auth-card card shadow-lg border-0">
    <div class="card-body p-4 p-md-5 text-center">
      <div class="auth-logo mb-2"><i class="bi bi-shield-lock-fill"></i></div>
      <h4 class="fw-bold">Verify Your Email</h4>
      <p class="text-muted small">We sent a 6-digit code to <strong><?= clean($user['email']) ?></strong></p>

      <?php if ($errors): ?>
        <div class="alert alert-danger text-start"><?php foreach ($errors as $e) echo clean($e); ?></div>
      <?php endif; ?>

      <form method="POST" class="mt-3">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="verify">
        <input type="text" name="otp_code" class="form-control form-control-lg text-center otp-input"
               maxlength="6" pattern="\d{6}" required placeholder="••••••" autofocus>
        <button type="submit" class="btn btn-success w-100 py-2 fw-semibold mt-3">Verify Code</button>
      </form>

      <form method="POST" class="mt-2">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="resend">
        <button type="submit" class="btn btn-link btn-sm">Didn't get a code? Resend</button>
      </form>

      <p class="small text-muted mt-3">
        Dev note: SMTP not yet configured? Check <code>/uploads/mail_log.txt</code> for the code.
      </p>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
