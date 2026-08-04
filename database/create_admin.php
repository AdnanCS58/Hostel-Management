<?php
/**
 * ONE-TIME SETUP SCRIPT — creates the very first Super Admin account.
 *
 * Run this once in your browser after importing schema.sql:
 *   http://localhost/hostel-management/database/create_admin.php
 *
 * For safety, this script refuses to run if ANY user already exists in the
 * database — it can only ever create the very first account. Once you've
 * created your admin and logged in, DELETE THIS FILE. Every other account
 * (managers, guards, additional admins, students) is created afterward from
 * inside the app: students and managers self-register and get approved by
 * an admin; guard accounts and role changes are handled by a Super Admin
 * under Admin > Staff Accounts.
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/security.php';

start_secure_session();

$existingUsers = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$errors = [];
$done = false;

if ($existingUsers > 0) {
    // Refuse outright — this script must never be usable to mint a second admin.
    http_response_code(403);
    ?>
    <!DOCTYPE html><html><head><meta charset="UTF-8"><title>Setup already complete</title></head>
    <body style="font-family:sans-serif;max-width:600px;margin:60px auto;line-height:1.6">
      <h2>Setup already complete</h2>
      <p>This system already has <?= $existingUsers ?> account(s), so this bootstrap script has disabled itself.</p>
      <p>To create additional Manager or Security Guard accounts, log in as a Super Admin and go to
        <strong>Admin &rarr; Staff Accounts</strong>. If you've lost access to the only admin account,
        you'll need to update the <code>users</code> table directly via phpMyAdmin.</p>
      <p><strong>Please delete this file (<code>database/create_admin.php</code>) now.</strong></p>
    </body></html>
    <?php
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (strlen($fullName) < 3) $errors[] = 'Full name must be at least 3 characters.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Please provide a valid email address.';
    if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Password must be at least 8 characters and include an uppercase letter and a number.';
    }
    if ($password !== $confirm) $errors[] = 'Passwords do not match.';

    if (!$errors) {
        // Re-check under the same request to close the race condition window.
        $recheck = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($recheck > 0) {
            $errors[] = 'An account was already created. Refresh this page — it will now show as complete.';
        } else {
            $superAdminRoleId = (int) $pdo->query("SELECT id FROM roles WHERE name = 'super_admin'")->fetchColumn();
            $stmt = $pdo->prepare(
                'INSERT INTO users (role_id, full_name, email, password_hash, status, email_verified_at)
                 VALUES (:role_id, :name, :email, :hash, "active", NOW())'
            );
            $stmt->execute([
                'role_id' => $superAdminRoleId,
                'name'    => $fullName,
                'email'   => $email,
                'hash'    => password_hash($password, PASSWORD_DEFAULT),
            ]);
            $done = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Admin Account</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="auth-body">
<div class="auth-wrapper">
  <div class="auth-card card shadow-lg border-0">
    <div class="card-body p-4 p-md-5">

      <?php if ($done): ?>
        <div class="text-center">
          <div class="auth-logo mb-2"><i class="bi bi-check-circle-fill"></i></div>
          <h4 class="fw-bold">Super Admin account created</h4>
          <p class="text-muted small">You can now log in with the email and password you just set.</p>
          <a href="../auth/login.php" class="btn btn-success w-100 py-2 fw-semibold mb-2">Go to Login</a>
          <p class="text-danger small fw-semibold">Now delete this file: database/create_admin.php</p>
        </div>
      <?php else: ?>
        <div class="text-center mb-4">
          <div class="auth-logo mb-2"><i class="bi bi-shield-lock-fill"></i></div>
          <h4 class="fw-bold mb-0">Create Your Super Admin Account</h4>
          <p class="text-muted small">One-time setup — this only works because no accounts exist yet.</p>
        </div>

        <?php if ($errors): ?>
          <div class="alert alert-danger"><ul class="mb-0 ps-3"><?php foreach ($errors as $e): ?><li><?= clean($e) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>

        <form method="POST">
          <?= csrf_field() ?>
          <div class="mb-3"><label class="form-label">Full Name</label><input type="text" name="full_name" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Email Address</label><input type="email" name="email" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required minlength="8">
            <div class="form-text">At least 8 characters, 1 uppercase letter, 1 number.</div></div>
          <div class="mb-3"><label class="form-label">Confirm Password</label><input type="password" name="confirm_password" class="form-control" required minlength="8"></div>
          <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">Create Super Admin Account</button>
        </form>
      <?php endif; ?>

    </div>
  </div>
</div>
</body>
</html>
