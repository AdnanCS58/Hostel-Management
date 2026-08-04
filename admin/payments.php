<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['super_admin', 'hostel_manager']);
$pageTitle = 'Rent & Payments';
$activePage = 'payments';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'generate_invoices') {
        // Generate this month's invoice for every actively housed student who doesn't already have one.
        $billingMonth = date('Y-m-01');
        $dueDate = date('Y-m-10');
        $students = $pdo->query("SELECT s.id, s.room_id, r.rent_amount FROM students s
                                  JOIN rooms r ON r.id = s.room_id WHERE s.status = 'active'")->fetchAll();
        $count = 0;
        foreach ($students as $s) {
            $exists = $pdo->prepare("SELECT COUNT(*) FROM invoices WHERE student_id=:sid AND billing_month=:bm");
            $exists->execute(['sid' => $s['id'], 'bm' => $billingMonth]);
            if ((int) $exists->fetchColumn() > 0) continue;

            $invoiceNumber = 'INV-' . date('Y-md') . '-' . str_pad((string) $s['id'], 4, '0', STR_PAD_LEFT) . '-' . random_int(100, 999);
            $pdo->prepare("INSERT INTO invoices (student_id, room_id, invoice_number, billing_month, rent_amount, total_amount, due_date, status)
                            VALUES (:sid, :rid, :inv, :bm, :rent, :rent, :due, 'unpaid')")
                ->execute(['sid' => $s['id'], 'rid' => $s['room_id'], 'inv' => $invoiceNumber, 'bm' => $billingMonth, 'rent' => $s['rent_amount'], 'due' => $dueDate]);
            $count++;
        }
        log_activity($pdo, $user['id'], "Generated $count invoice(s) for " . date('F Y'), 'payments');
        set_flash('success', "$count invoice(s) generated for " . date('F Y') . '.');
    }

    if ($action === 'mark_overdue') {
        $pdo->exec("UPDATE invoices SET status='overdue' WHERE status='unpaid' AND due_date < CURDATE()");
        set_flash('success', 'Overdue invoices updated.');
    }

    if ($action === 'verify_payment') {
        $paymentId = (int) $_POST['payment_id'];
        $decision = $_POST['decision']; // verified | rejected
        $stmt = $pdo->prepare('SELECT * FROM payments WHERE id = :id');
        $stmt->execute(['id' => $paymentId]);
        $payment = $stmt->fetch();
        if ($payment) {
            $pdo->prepare('UPDATE payments SET status=:s, verified_by=:by WHERE id=:id')
                ->execute(['s' => $decision, 'by' => $user['id'], 'id' => $paymentId]);
            if ($decision === 'verified') {
                $invStmt = $pdo->prepare('SELECT total_amount FROM invoices WHERE id = :id');
                $invStmt->execute(['id' => $payment['invoice_id']]);
                $invoice = $invStmt->fetch();
                $paidStmt = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE invoice_id=:id AND status='verified'");
                $paidStmt->execute(['id' => $payment['invoice_id']]);
                $totalPaid = (float) $paidStmt->fetchColumn();
                $newStatus = $totalPaid >= $invoice['total_amount'] ? 'paid' : 'partial';
                $pdo->prepare('UPDATE invoices SET status = :s WHERE id = :id')->execute(['s' => $newStatus, 'id' => $payment['invoice_id']]);
            }
            log_activity($pdo, $user['id'], ucfirst($decision) . " payment #$paymentId", 'payments');
            set_flash('success', 'Payment ' . $decision . '.');
        }
    }
    redirect('admin/payments.php');
}

$invoices = $pdo->query("
  SELECT i.*, s.student_code, u.full_name, r.room_number FROM invoices i
  JOIN students s ON s.id = i.student_id JOIN users u ON u.id = s.user_id
  JOIN rooms r ON r.id = i.room_id ORDER BY i.created_at DESC LIMIT 100
")->fetchAll();

$pendingPayments = $pdo->query("
  SELECT p.*, s.student_code, u.full_name, i.invoice_number FROM payments p
  JOIN students s ON s.id = p.student_id JOIN users u ON u.id = s.user_id
  JOIN invoices i ON i.id = p.invoice_id WHERE p.status = 'pending' ORDER BY p.paid_at
")->fetchAll();

$totalCollected = (float) $pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='verified' AND MONTH(paid_at)=MONTH(CURDATE())")->fetchColumn();
$totalDue = (float) $pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM invoices WHERE status IN ('unpaid','partial','overdue')")->fetchColumn();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="stat-card d-flex align-items-center gap-3">
    <div class="stat-icon bg-emerald"><i class="bi bi-cash-stack"></i></div>
    <div><div class="stat-value"><?= format_money($totalCollected) ?></div><div class="stat-label">Collected This Month</div></div></div></div>
  <div class="col-md-4"><div class="stat-card d-flex align-items-center gap-3">
    <div class="stat-icon" style="background:#ef4444"><i class="bi bi-hourglass-split"></i></div>
    <div><div class="stat-value"><?= format_money($totalDue) ?></div><div class="stat-label">Outstanding Dues</div></div></div></div>
  <div class="col-md-4"><div class="stat-card d-flex align-items-center gap-3">
    <div class="stat-icon" style="background:#f59e0b"><i class="bi bi-clock-history"></i></div>
    <div><div class="stat-value"><?= count($pendingPayments) ?></div><div class="stat-label">Payments Awaiting Verification</div></div></div></div>
</div>

<div class="d-flex gap-2 mb-3">
  <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="generate_invoices">
    <button class="btn btn-success"><i class="bi bi-receipt me-1"></i>Generate This Month's Invoices</button></form>
  <form method="POST"><?= csrf_field() ?><input type="hidden" name="action" value="mark_overdue">
    <button class="btn btn-outline-danger"><i class="bi bi-exclamation-triangle me-1"></i>Flag Overdue Invoices</button></form>
</div>

<?php if ($pendingPayments): ?>
<div class="card mb-4">
  <div class="card-header">Payments Awaiting Verification</div>
  <div class="card-body p-0">
    <table class="table mb-0">
      <thead><tr><th class="ps-3">Student</th><th>Invoice</th><th>Amount</th><th>Method</th><th>Txn ID</th><th class="pe-3">Action</th></tr></thead>
      <tbody>
        <?php foreach ($pendingPayments as $p): ?>
          <tr>
            <td class="ps-3"><?= clean($p['full_name']) ?> (<?= clean($p['student_code']) ?>)</td>
            <td><?= clean($p['invoice_number']) ?></td>
            <td><?= format_money($p['amount']) ?></td>
            <td><?= clean(payment_method_label($p['payment_method'])) ?></td>
            <td><?= clean($p['transaction_id'] ?: '—') ?></td>
            <td class="pe-3">
              <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="verify_payment">
                <input type="hidden" name="payment_id" value="<?= $p['id'] ?>"><input type="hidden" name="decision" value="verified">
                <button class="btn btn-sm btn-success">Verify</button></form>
              <form method="POST" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="verify_payment">
                <input type="hidden" name="payment_id" value="<?= $p['id'] ?>"><input type="hidden" name="decision" value="rejected">
                <button class="btn btn-sm btn-outline-danger" data-confirm="Reject this payment?">Reject</button></form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php endif; ?>

<div class="card">
  <div class="card-header">All Invoices</div>
  <div class="card-body p-0">
    <table class="table mb-0" id="invoicesTable">
      <thead><tr><th class="ps-3">Invoice #</th><th>Student</th><th>Room</th><th>Billing Month</th><th>Amount</th><th>Due Date</th><th class="pe-3">Status</th></tr></thead>
      <tbody>
        <?php foreach ($invoices as $i): ?>
          <tr>
            <td class="ps-3"><?= clean($i['invoice_number']) ?></td>
            <td><?= clean($i['full_name']) ?> (<?= clean($i['student_code']) ?>)</td>
            <td><?= clean($i['room_number']) ?></td>
            <td><?= format_date($i['billing_month'], 'M Y') ?></td>
            <td><?= format_money($i['total_amount']) ?></td>
            <td><?= format_date($i['due_date']) ?></td>
            <td class="pe-3"><?= status_badge($i['status']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<script>$(function(){ $('#invoicesTable').DataTable({ pageLength: 10, order: [] }); });</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
