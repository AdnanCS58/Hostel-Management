<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['super_admin']);
$pageTitle = 'Staff Accounts';
$activePage = 'staff';

$staffRoles = ['super_admin' => 'Super Admin', 'hostel_manager' => 'Hostel Manager', 'security_guard' => 'Security Guard'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';
    $targetId = (int) ($_POST['user_id'] ?? 0);

    if ($action === 'create_staff') {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $role = $_POST['role'] ?? 'hostel_manager';
        $password = $_POST['password'] ?? '';

        if (!isset($staffRoles[$role])) {
            set_flash('error', 'Invalid role selected.');
        } elseif (strlen($fullName) < 3 || !validate_email($email) || strlen($password) < 8) {
            set_flash('error', 'Please provide a valid name, email, and a password of at least 8 characters.');
        } else {
            $exists = $pdo->prepare('SELECT id FROM users WHERE email = :email');
            $exists->execute(['email' => $email]);
            if ($exists->fetch()) {
                set_flash('error', 'An account with this email already exists.');
            } else {
                $roleStmt = $pdo->prepare('SELECT id FROM roles WHERE name = :name');
                $roleStmt->execute(['name' => $role]);
                $roleId = (int) $roleStmt->fetchColumn();
                $pdo->prepare('INSERT INTO users (role_id, full_name, email, phone, password_hash, status, email_verified_at)
                                VALUES (:role_id, :name, :email, :phone, :hash, "active", NOW())')
                    ->execute([
                        'role_id' => $roleId, 'name' => $fullName, 'email' => $email, 'phone' => $phone,
                        'hash' => password_hash($password, PASSWORD_DEFAULT),
                    ]);
                log_activity($pdo, $user['id'], "Created {$staffRoles[$role]} account: $email", 'staff');
                set_flash('success', $staffRoles[$role] . ' account created and activated.');
            }
        }
    }

    if ($action === 'approve') {
        $pdo->prepare('UPDATE users SET status = "active" WHERE id = :id')->execute(['id' => $targetId]);
        log_activity($pdo, $user['id'], "Approved staff account #$targetId", 'staff');
        set_flash('success', 'Account approved.');
    }

    if ($action === 'reject') {
        $pdo->prepare('UPDATE users SET status = "rejected" WHERE id = :id')->execute(['id' => $targetId]);
        log_activity($pdo, $user['id'], "Rejected staff account #$targetId", 'staff');
        set_flash('warning', 'Account rejected.');
    }

    if ($action === 'toggle_status') {
        if ($targetId === $user['id']) {
            set_flash('error', 'You cannot suspend your own account.');
        } else {
            $stmt = $pdo->prepare('SELECT status FROM users WHERE id = :id');
            $stmt->execute(['id' => $targetId]);
            $current = $stmt->fetchColumn();
            $newStatus = $current === 'active' ? 'suspended' : 'active';
            $pdo->prepare('UPDATE users SET status = :s WHERE id = :id')->execute(['s' => $newStatus, 'id' => $targetId]);
            log_activity($pdo, $user['id'], "Set staff account #$targetId to $newStatus", 'staff');
            set_flash('success', "Account $newStatus.");
        }
    }

    if ($action === 'change_role') {
        $newRole = $_POST['new_role'] ?? '';
        if ($targetId === $user['id']) {
            set_flash('error', 'You cannot change your own role.');
        } elseif (!isset($staffRoles[$newRole])) {
            set_flash('error', 'Invalid role.');
        } else {
            $roleStmt = $pdo->prepare('SELECT id FROM roles WHERE name = :name');
            $roleStmt->execute(['name' => $newRole]);
            $roleId = (int) $roleStmt->fetchColumn();
            $pdo->prepare('UPDATE users SET role_id = :rid WHERE id = :id')->execute(['rid' => $roleId, 'id' => $targetId]);
            log_activity($pdo, $user['id'], "Changed role of user #$targetId to {$staffRoles[$newRole]}", 'staff');
            set_flash('success', 'Role updated to ' . $staffRoles[$newRole] . '.');
        }
    }

    if ($action === 'delete') {
        if ($targetId === $user['id']) {
            set_flash('error', 'You cannot delete your own account.');
        } else {
            $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $targetId]);
            log_activity($pdo, $user['id'], "Deleted staff account #$targetId", 'staff');
            set_flash('success', 'Account deleted.');
        }
    }

    redirect('admin/users.php');
}

$pendingStaff = $pdo->query("
  SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id
  WHERE r.name IN ('super_admin','hostel_manager','security_guard') AND u.status = 'pending'
  ORDER BY u.created_at
")->fetchAll();

$allStaff = $pdo->query("
  SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON r.id = u.role_id
  WHERE r.name IN ('super_admin','hostel_manager','security_guard')
  ORDER BY FIELD(r.name,'super_admin','hostel_manager','security_guard'), u.full_name
")->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<?php if ($pendingStaff): ?>
<div class="card mb-4">
  <div class="card-header">Pending Approvals (<?= count($pendingStaff) ?>)</div>
  <div class="card-body p-0">
    <table class="table mb-0">
      <thead><tr><th class="ps-3">Name</th><th>Email</th><th>Requested Role</th><th>Registered</th><th class="pe-3">Action</th></tr></thead>
      <tbody>
        <?php foreach ($pendingStaff as $p): ?>
          <tr>
            <td class="ps-3"><?= clean($p['full_name']) ?></td>
            <td><?= clean($p['email']) ?></td>
            <td><span class="badge bg-light text-dark"><?= clean($staffRoles[$p['role_name']]) ?></span></td>
            <td><?= format_date($p['created_at']) ?></td>
            <td class="pe-3">
              <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="user_id" value="<?= $p['id'] ?>">
                <button class="btn btn-sm btn-success">Approve</button></form>
              <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="reject"><input type="hidden" name="user_id" value="<?= $p['id'] ?>">
                <button class="btn btn-sm btn-outline-danger" data-confirm="Reject this registration?">Reject</button></form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<div class="card mb-4">
  <div class="card-header">Create Staff Account</div>
  <div class="card-body">
    <form method="POST" class="row g-2 align-items-end">
      <?= csrf_field() ?><input type="hidden" name="action" value="create_staff">
      <div class="col-md-3"><label class="form-label small">Full Name</label><input type="text" name="full_name" class="form-control" required></div>
      <div class="col-md-3"><label class="form-label small">Email</label><input type="email" name="email" class="form-control" required></div>
      <div class="col-md-2"><label class="form-label small">Phone</label><input type="text" name="phone" class="form-control"></div>
      <div class="col-md-2"><label class="form-label small">Role</label>
        <select name="role" class="form-select">
          <option value="hostel_manager">Hostel Manager</option>
          <option value="security_guard">Security Guard</option>
          <option value="super_admin">Super Admin</option>
        </select></div>
      <div class="col-md-2"><label class="form-label small">Password</label><input type="password" name="password" class="form-control" required minlength="8"></div>
      <div class="col-12"><button class="btn btn-success"><i class="bi bi-person-plus me-1"></i>Create Account (active immediately)</button></div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">All Staff (<?= count($allStaff) ?>)</div>
  <div class="card-body p-0">
    <table class="table mb-0" id="staffTable">
      <thead><tr><th class="ps-3">Name</th><th>Email</th><th>Role</th><th>Status</th><th class="pe-3">Actions</th></tr></thead>
      <tbody>
        <?php foreach ($allStaff as $s): ?>
          <tr>
            <td class="ps-3"><?= clean($s['full_name']) ?><?= $s['id']===$user['id'] ? ' <span class="badge bg-light text-dark">You</span>' : '' ?></td>
            <td><?= clean($s['email']) ?></td>
            <td>
              <?php if ($s['id'] !== $user['id']): ?>
                <form method="POST" class="d-flex gap-1"><?= csrf_field() ?><input type="hidden" name="action" value="change_role"><input type="hidden" name="user_id" value="<?= $s['id'] ?>">
                  <select name="new_role" class="form-select form-select-sm" style="width:auto">
                    <?php foreach ($staffRoles as $key => $label): ?>
                      <option value="<?= $key ?>" <?= $s['role_name']===$key?'selected':'' ?>><?= clean($label) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <button class="btn btn-sm btn-outline-success" data-confirm="Change this user's role?">Set</button>
                </form>
              <?php else: ?>
                <span class="badge bg-light text-dark"><?= clean($staffRoles[$s['role_name']]) ?></span>
              <?php endif; ?>
            </td>
            <td><?= status_badge($s['status']) ?></td>
            <td class="pe-3">
              <?php if ($s['id'] !== $user['id']): ?>
                <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle_status"><input type="hidden" name="user_id" value="<?= $s['id'] ?>">
                  <button class="btn btn-sm btn-outline-warning" data-confirm="<?= $s['status']==='active' ? 'Suspend' : 'Reactivate' ?> this account?">
                    <?= $s['status']==='active' ? 'Suspend' : 'Activate' ?></button></form>
                <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?= $s['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger" data-confirm="Permanently delete this account?">Delete</button></form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<script>$(function(){ $('#staffTable').DataTable({ pageLength: 15, order: [] }); });</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
