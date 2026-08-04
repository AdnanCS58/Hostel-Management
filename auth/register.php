<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/security.php';
require_once __DIR__ . '/../includes/functions.php';

start_secure_session();

$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => '', 'account_type' => 'student'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $old['full_name']    = trim($_POST['full_name'] ?? '');
    $old['email']        = trim($_POST['email'] ?? '');
    $old['phone']        = trim($_POST['phone'] ?? '');
    $old['account_type'] = ($_POST['account_type'] ?? 'student') === 'hostel_manager' ? 'hostel_manager' : 'student';
    $password         = $_POST['password'] ?? '';
    $confirmPassword  = $_POST['confirm_password'] ?? '';

    if (strlen($old['full_name']) < 3) {
        $errors[] = 'Full name must be at least 3 characters.';
    }
    if (!validate_email($old['email'])) {
        $errors[] = 'Please provide a valid email address.';
    }
    if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must be at least 8 characters and include an uppercase letter and a number.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Passwords do not match.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email');
        $stmt->execute(['email' => $old['email']]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with this email already exists.';
        }
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $roleStmt = $pdo->prepare('SELECT id FROM roles WHERE name = :name');
            $roleStmt->execute(['name' => $old['account_type']]);
            $roleId = (int) $roleStmt->fetchColumn();
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $pdo->prepare(
                'INSERT INTO users (role_id, full_name, email, phone, password_hash, status)
                 VALUES (:role_id, :name, :email, :phone, :hash, "pending")'
            );
            $stmt->execute([
                'role_id' => $roleId,
                'name'    => $old['full_name'],
                'email'   => $old['email'],
                'phone'   => $old['phone'],
                'hash'    => $hash,
            ]);
            $userId = (int) $pdo->lastInsertId();

            // Students additionally get a hostel-side profile row (student code, room, etc.)
            if ($old['account_type'] === 'student') {
                $studentCode = 'STU-' . date('Y') . '-' . str_pad((string) $userId, 4, '0', STR_PAD_LEFT);
                $stmt = $pdo->prepare(
                    'INSERT INTO students (user_id, student_code, status) VALUES (:uid, :code, "pending")'
                );
                $stmt->execute(['uid' => $userId, 'code' => $studentCode]);
            }

            // Create + email an OTP to verify the account
            $otp = generate_otp();
            $stmt = $pdo->prepare(
                'INSERT INTO otp_verifications (user_id, otp_code, purpose, expires_at)
                 VALUES (:uid, :otp, "registration", DATE_ADD(NOW(), INTERVAL :mins MINUTE))'
            );
            $stmt->execute(['uid' => $userId, 'otp' => $otp, 'mins' => OTP_EXPIRY_MINUTES]);

            log_activity($pdo, $userId, 'Registered account (pending approval)', 'auth');

            require_once __DIR__ . '/../helpers/mailer.php';
            send_otp_email($old['email'], $old['full_name'], $otp, 'registration');

            $pdo->commit();

            $_SESSION['pending_otp_user_id'] = $userId;
            set_flash('success', 'Account created! We emailed you a 6-digit code — enter it below to verify your email.');
            redirect('auth/verify_otp.php');
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Registration failed. Please try again.';
            if (APP_ENV === 'development') $errors[] = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register — <?= clean(APP_NAME) ?></title>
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
        <p class="text-muted small">Create your account</p>
      </div>

      <?php if ($errors): ?>
        <div class="alert alert-danger">
          <ul class="mb-0 ps-3">
            <?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form method="POST" novalidate>
        <?= csrf_field() ?>

        <div class="mb-3">
          <label class="form-label">I am registering as</label>
          <div class="btn-group w-100" role="group">
            <input type="radio" class="btn-check" name="account_type" id="typeStudent" value="student" <?= $old['account_type']==='student' ? 'checked' : '' ?>>
            <label class="btn btn-outline-success" for="typeStudent"><i class="bi bi-mortarboard me-1"></i>Student</label>

            <input type="radio" class="btn-check" name="account_type" id="typeManager" value="hostel_manager" <?= $old['account_type']==='hostel_manager' ? 'checked' : '' ?>>
            <label class="btn btn-outline-success" for="typeManager"><i class="bi bi-briefcase me-1"></i>Hostel Manager</label>
          </div>
          <div class="form-text">Both account types require approval by a Super Admin before you can log in.</div>
        </div>

        <div class="mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="full_name" class="form-control" required value="<?= clean($old['full_name']) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Email Address</label>
          <input type="email" name="email" class="form-control" required value="<?= clean($old['email']) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Phone Number</label>
          <input type="text" name="phone" class="form-control" value="<?= clean($old['phone']) ?>">
        </div>
        <div class="mb-3">
          <label class="form-label">Password</label>
          <input type="password" name="password" id="password" class="form-control" required minlength="8">
          <div class="form-text">At least 8 characters, 1 uppercase letter, 1 number.</div>
        </div>
        <div class="mb-3">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="confirm_password" class="form-control" required minlength="8">
        </div>
        <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">Create Account</button>
      </form>

      <p class="text-center mt-4 mb-0 small">
        Already have an account? <a href="login.php" class="fw-semibold">Sign In</a>
      </p>
      <p class="text-center mt-1 mb-0 small text-muted">
        Security Guard accounts are created by a Super Admin, not through this form.
      </p>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
