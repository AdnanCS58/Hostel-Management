<?php
require_once __DIR__ . '/../includes/auth_check.php';
$user = require_role(['student']);
$pageTitle = 'Pay Rent';
$activePage = 'payments';

$stmt = $pdo->prepare('SELECT id FROM students WHERE user_id = :uid');
$stmt->execute(['uid' => $user['id']]);
$studentId = $stmt->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $invoiceId = (int) $_POST['invoice_id'];
    $method = $_POST['payment_method'];
    $txnId = trim($_POST['transaction_id'] ?? '');

    $invStmt = $pdo->prepare("SELECT * FROM invoices WHERE id = :id AND student_id = :sid AND status IN ('unpaid','partial','overdue')");
    $invStmt->execute(['id' => $invoiceId, 'sid' => $studentId]);
    $invoice = $invStmt->fetch();

    if (!$invoice) {
        set_flash('error', 'Invoice not found or already paid.');
    } elseif ($method !== 'cash' && $txnId === '') {
        set_flash('error', 'Please provide a transaction ID for ' . payment_method_label($method) . ' payments.');
    } else {
        $pdo->prepare("INSERT INTO payments (invoice_id, student_id, amount, payment_method, transaction_id, status)
                        VALUES (:inv, :sid, :amt, :method, :txn, 'pending')")
            ->execute([
                'inv' => $invoiceId, 'sid' => $studentId, 'amt' => $invoice['total_amount'],
                'method' => $method, 'txn' => $txnId ?: null,
            ]);
        log_activity($pdo, $user['id'], "Submitted payment for invoice {$invoice['invoice_number']}", 'payments');
        set_flash('success', 'Payment submitted! It will be verified by the hostel office shortly.');
    }
    redirect('student/payments.php');
}

$invoices = $pdo->prepare("SELECT * FROM invoices WHERE student_id = :sid ORDER BY billing_month DESC");
$invoices->execute(['sid' => $studentId]);
$invoices = $invoices->fetchAll();

$payments = $pdo->prepare("SELECT p.*, i.invoice_number FROM payments p JOIN invoices i ON i.id = p.invoice_id
                            WHERE p.student_id = :sid ORDER BY p.paid_at DESC");
$payments->execute(['sid' => $studentId]);
$payments = $payments->fetchAll();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
require_once __DIR__ . '/../includes/topbar.php';
?>

<div class="card mb-4">
  <div class="card-header">My Invoices</div>
  <div class="card-body p-0">
    <table class="table mb-0">
      <thead><tr><th class="ps-3">Invoice #</th><th>Billing Month</th><th>Amount</th><th>Due Date</th><th>Status</th><th class="pe-3">Action</th></tr></thead>
      <tbody>
        <?php if (!$invoices): ?><tr><td colspan="6" class="text-center text-muted py-4">No invoices yet.</td></tr><?php endif; ?>
        <?php foreach ($invoices as $i): ?>
          <tr>
            <td class="ps-3"><?= clean($i['invoice_number']) ?></td>
            <td><?= format_date($i['billing_month'], 'M Y') ?></td>
            <td><?= format_money($i['total_amount']) ?></td>
            <td><?= format_date($i['due_date']) ?></td>
            <td><?= status_badge($i['status']) ?></td>
            <td class="pe-3">
              <?php if (in_array($i['status'], ['unpaid','partial','overdue'], true)): ?>
                <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#payModal"
                  data-invoice="<?= $i['id'] ?>" data-amount="<?= $i['total_amount'] ?>" data-num="<?= clean($i['invoice_number']) ?>">Pay Now</button>
              <?php else: ?>
                <a href="receipt.php?invoice_id=<?= $i['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary">Receipt</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header">Payment History</div>
  <div class="card-body p-0">
    <table class="table mb-0">
      <thead><tr><th class="ps-3">Invoice</th><th>Amount</th><th>Method</th><th>Date</th><th class="pe-3">Status</th></tr></thead>
      <tbody>
        <?php if (!$payments): ?><tr><td colspan="5" class="text-center text-muted py-4">No payment history yet.</td></tr><?php endif; ?>
        <?php foreach ($payments as $p): ?>
          <tr>
            <td class="ps-3"><?= clean($p['invoice_number']) ?></td>
            <td><?= format_money($p['amount']) ?></td>
            <td><?= clean(payment_method_label($p['payment_method'])) ?></td>
            <td><?= format_date($p['paid_at'], 'd M Y') ?></td>
            <td class="pe-3"><?= status_badge($p['status']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Pay Modal -->
<div class="modal fade" id="payModal"><div class="modal-dialog"><div class="modal-content">
  <form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="invoice_id" id="pm_invoice_id">
    <div class="modal-header"><h5 class="modal-title">Pay Invoice <span id="pm_num"></span></h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <p>Amount Due: <strong id="pm_amount"></strong></p>
      <div class="mb-2"><label class="form-label small">Payment Method</label>
        <select name="payment_method" id="pm_method" class="form-select" required onchange="toggleTxnFields()">
          <option value="cash">Cash (pay at hostel office)</option>
          <option value="bkash">bKash</option>
          <option value="nagad">Nagad</option>
          <option value="rocket">Rocket</option>
          <option value="bank_transfer">Bank Transfer</option>
        </select></div>
      <div class="mb-2" id="txnField">
        <label class="form-label small" id="txnLabel">Transaction ID</label>
        <input type="text" name="transaction_id" id="txnInput" class="form-control" placeholder="Required for non-cash payments">
      </div>
      <p class="small text-muted mb-0">This is a demo payment flow. Submitting will mark your payment as "pending" until the hostel office verifies it.</p>
    </div>
    <div class="modal-footer"><button class="btn btn-success">Submit Payment</button></div>
  </form>
</div></div></div>

<script>
document.querySelectorAll('[data-bs-target="#payModal"]').forEach(btn => {
  btn.addEventListener('click', function () {
    document.getElementById('pm_invoice_id').value = this.dataset.invoice;
    document.getElementById('pm_amount').textContent = this.dataset.amount;
    document.getElementById('pm_num').textContent = this.dataset.num;
    toggleTxnFields();
  });
});

function toggleTxnFields() {
  const method = document.getElementById('pm_method').value;
  const labels = {
    cash: null,
    bkash: 'bKash Transaction ID',
    nagad: 'Nagad Transaction ID',
    rocket: 'Rocket Transaction ID',
    bank_transfer: 'Bank Transaction / Reference ID',
  };
  const field = document.getElementById('txnField');
  const label = document.getElementById('txnLabel');
  const input = document.getElementById('txnInput');
  if (labels[method] === null) {
    field.style.display = 'none';
    input.required = false;
  } else {
    field.style.display = 'block';
    label.textContent = labels[method];
    input.required = true;
  }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
