<?php
/** Shared sidebar. Expects $user (from current_user()) and $activePage string. */
$base = rtrim(APP_URL, '/');
$activePage = $activePage ?? '';
function nav_active(string $key, string $active): string { return $key === $active ? 'active' : ''; }
?>
<aside class="hms-sidebar">
  <div class="brand">
    <i class="bi bi-building-fill-check"></i>
    <span class="fw-bold text-white">Hostel<span class="text-emerald">MS</span></span>
  </div>

  <nav class="nav flex-column py-2">
    <?php if (in_array($user['role'], ['super_admin','hostel_manager'], true)): ?>
      <div class="nav-section-title">Overview</div>
      <a class="nav-link <?= nav_active('dashboard',$activePage) ?>" href="<?= $base ?>/admin/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>

      <div class="nav-section-title">Management</div>
      <a class="nav-link <?= nav_active('students',$activePage) ?>" href="<?= $base ?>/admin/students.php"><i class="bi bi-people-fill"></i> Students</a>
      <a class="nav-link <?= nav_active('rooms',$activePage) ?>" href="<?= $base ?>/admin/rooms.php"><i class="bi bi-door-open-fill"></i> Rooms &amp; Hostels</a>
      <a class="nav-link <?= nav_active('allocations',$activePage) ?>" href="<?= $base ?>/admin/allocations.php"><i class="bi bi-arrow-left-right"></i> Room Allocation</a>
      <a class="nav-link <?= nav_active('visitors',$activePage) ?>" href="<?= $base ?>/admin/visitors.php"><i class="bi bi-person-badge"></i> Visitors</a>
      <a class="nav-link <?= nav_active('payments',$activePage) ?>" href="<?= $base ?>/admin/payments.php"><i class="bi bi-cash-coin"></i> Rent &amp; Payments</a>
      <a class="nav-link <?= nav_active('complaints',$activePage) ?>" href="<?= $base ?>/admin/complaints.php"><i class="bi bi-exclamation-circle"></i> Complaints</a>
      <a class="nav-link <?= nav_active('notices',$activePage) ?>" href="<?= $base ?>/admin/notices.php"><i class="bi bi-megaphone-fill"></i> Notice Board</a>
      <a class="nav-link <?= nav_active('leave',$activePage) ?>" href="<?= $base ?>/admin/leave.php"><i class="bi bi-calendar-check"></i> Leave Requests</a>
      <a class="nav-link <?= nav_active('maintenance',$activePage) ?>" href="<?= $base ?>/admin/maintenance.php"><i class="bi bi-tools"></i> Maintenance</a>

      <div class="nav-section-title">Insights</div>
      <a class="nav-link <?= nav_active('reports',$activePage) ?>" href="<?= $base ?>/admin/reports.php"><i class="bi bi-bar-chart-fill"></i> Reports</a>
      <a class="nav-link <?= nav_active('logs',$activePage) ?>" href="<?= $base ?>/admin/activity_logs.php"><i class="bi bi-clock-history"></i> Activity Logs</a>

      <?php if ($user['role'] === 'super_admin'): ?>
      <div class="nav-section-title">System</div>
      <a class="nav-link <?= nav_active('staff',$activePage) ?>" href="<?= $base ?>/admin/users.php"><i class="bi bi-person-badge"></i> Staff Accounts</a>
      <a class="nav-link <?= nav_active('settings',$activePage) ?>" href="<?= $base ?>/admin/settings.php"><i class="bi bi-gear-fill"></i> System Settings</a>
      <?php endif; ?>

    <?php elseif ($user['role'] === 'security_guard'): ?>
      <div class="nav-section-title">Security</div>
      <a class="nav-link <?= nav_active('dashboard',$activePage) ?>" href="<?= $base ?>/security/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
      <a class="nav-link <?= nav_active('scan',$activePage) ?>" href="<?= $base ?>/security/scan_qr.php"><i class="bi bi-qr-code-scan"></i> Scan QR Code</a>
      <a class="nav-link <?= nav_active('visitors',$activePage) ?>" href="<?= $base ?>/security/visitors.php"><i class="bi bi-person-badge"></i> Visitor Log</a>

    <?php elseif ($user['role'] === 'student'): ?>
      <div class="nav-section-title">My Hostel</div>
      <a class="nav-link <?= nav_active('dashboard',$activePage) ?>" href="<?= $base ?>/student/dashboard.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
      <a class="nav-link <?= nav_active('room',$activePage) ?>" href="<?= $base ?>/student/my_room.php"><i class="bi bi-door-open-fill"></i> My Room</a>
      <a class="nav-link <?= nav_active('room_change',$activePage) ?>" href="<?= $base ?>/student/room_change.php"><i class="bi bi-arrow-left-right"></i> Room Change Request</a>
      <a class="nav-link <?= nav_active('payments',$activePage) ?>" href="<?= $base ?>/student/payments.php"><i class="bi bi-cash-coin"></i> Pay Rent</a>
      <a class="nav-link <?= nav_active('complaints',$activePage) ?>" href="<?= $base ?>/student/complaints.php"><i class="bi bi-exclamation-circle"></i> Complaints</a>
      <a class="nav-link <?= nav_active('leave',$activePage) ?>" href="<?= $base ?>/student/leave.php"><i class="bi bi-calendar-check"></i> Apply Leave</a>
      <a class="nav-link <?= nav_active('notices',$activePage) ?>" href="<?= $base ?>/student/notices.php"><i class="bi bi-megaphone-fill"></i> Notices</a>
      <a class="nav-link <?= nav_active('qr',$activePage) ?>" href="<?= $base ?>/student/my_qr.php"><i class="bi bi-qr-code"></i> My QR Card</a>
    <?php endif; ?>

    <div class="nav-section-title">Account</div>
    <a class="nav-link <?= nav_active('profile',$activePage) ?>" href="<?= $base ?>/account/profile.php"><i class="bi bi-person-circle"></i> Profile Settings</a>
    <a class="nav-link" href="<?= $base ?>/auth/logout.php" data-confirm="Are you sure you want to log out?"><i class="bi bi-box-arrow-right"></i> Logout</a>
  </nav>
</aside>
