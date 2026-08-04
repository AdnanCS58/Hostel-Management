<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';

start_secure_session();

// Already logged in? send to dashboard.
if (!empty($_SESSION['user_id'])) {
    redirect(dashboard_path_for($_SESSION['user_role']));
}

function dashboard_path_for(string $role): string
{
    return match ($role) {
        'super_admin', 'hostel_manager' => 'admin/dashboard.php',
        'security_guard' => 'security/dashboard.php',
        'student' => 'student/dashboard.php',
        default => 'auth/login.php',
    };
}

$errors = [];
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $oldEmail = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    $stmt = $pdo->prepare(
        "SELECT u.*, r.name AS role_name FROM users u
         JOIN roles r ON r.id = u.role_id
         WHERE u.email = :email"
    );
    $stmt->execute(['email' => $oldEmail]);
    $user = $stmt->fetch();

    if (!$user) {
        $errors[] = 'Invalid email or password.';
    } elseif (!empty($user['locked_until']) && strtotime($user['locked_until']) > time()) {
        $mins = ceil((strtotime($user['locked_until']) - time()) / 60);
        $errors[] = "Account temporarily locked due to repeated failed logins. Try again in {$mins} minute(s).";
    } elseif (!password_verify($password, $user['password_hash'])) {
        $attempts = $user['failed_login_attempts'] + 1;
        $lockUntil = null;
        if ($attempts >= MAX_LOGIN_ATTEMPTS) {
            $lockUntil = date('Y-m-d H:i:s', time() + LOCKOUT_MINUTES * 60);
            $attempts = 0;
        }
        $pdo->prepare('UPDATE users SET failed_login_attempts = :a, locked_until = :l WHERE id = :id')
            ->execute(['a' => $attempts, 'l' => $lockUntil, 'id' => $user['id']]);
        $errors[] = 'Invalid email or password.';
    } elseif ($user['status'] !== 'active') {
        $statusMsg = [
            'pending'   => 'Your account is awaiting approval from the hostel manager.',
            'suspended' => 'Your account has been suspended. Please contact the hostel office.',
            'rejected'  => 'Your registration was not approved. Please contact the hostel office.',
        ];
        $errors[] = $statusMsg[$user['status']] ?? 'Your account is not active.';
    } else {
        // Success
        $pdo->prepare('UPDATE users SET failed_login_attempts = 0, locked_until = NULL,
                        last_login_at = NOW(), last_login_ip = :ip WHERE id = :id')
            ->execute(['ip' => $_SERVER['REMOTE_ADDR'] ?? null, 'id' => $user['id']]);

        session_regenerate_id(true);
        $_SESSION['user_id']    = $user['id'];
        $_SESSION['user_name']  = $user['full_name'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role']  = $user['role_name'];
        $_SESSION['user_photo'] = $user['photo'];

        if ($remember) {
            $token = bin2hex(random_bytes(32));
            $pdo->prepare('UPDATE users SET remember_token = :t WHERE id = :id')
                ->execute(['t' => hash('sha256', $token), 'id' => $user['id']]);
            setcookie('hms_remember', $user['id'] . ':' . $token, [
                'expires'  => time() + REMEMBER_ME_DAYS * 86400,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        }

        log_activity($pdo, $user['id'], 'Logged in', 'auth');
        set_flash('success', 'Welcome back, ' . $user['full_name'] . '!');
        redirect(dashboard_path_for($user['role_name']));
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — <?= clean(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-wrapper">
  <div class="auth-card card shadow-lg border-0">
    <div class="card-body p-4 p-md-5">
      <div class="text-center mb-4">
        <div class="auth-logo mb-2"><i class="bi bi-building-fill-check"></i></div>
        <h4 class="fw-bold mb-0"><?= clean(APP_NAME) ?></h4>
        <p class="text-muted small">Sign in to your account</p>
      </div>

      <?php foreach (get_flashes() as $f): ?>
        <div class="alert alert-<?= clean($f['type']) ?>"><?= clean($f['message']) ?></div>
      <?php endforeach; ?>

      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>

      <form method="POST" novalidate>
        <?= csrf_field() ?>
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" required value="<?= clean($oldEmail) ?>" autofocus>
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password" class="form-control" required>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-3">
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="remember">
            <label class="form-check-label small" for="remember">Remember Me</label>
          </div>
          <a href="forgot_password.php" class="small">Forgot Password?</a>
        </div>
        <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">Sign In</button>
      </form>

      <p class="text-center mt-4 mb-0 small">
        New student? <a href="register.php" class="fw-semibold">Create an account</a>
      </p>

      <div class="demo-creds mt-4 p-3 rounded small">
        <strong>First time setting this up?</strong><br>
        Run <code>database/create_admin.php</code> once to create your Super Admin account (then delete that file).
        Students and Hostel Managers can register above; the Super Admin approves them from the admin panel.
      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
