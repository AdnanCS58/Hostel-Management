<?php
/**
 * Payment reminder cron job.
 *
 * Not triggered automatically by the web app — schedule it with XAMPP's cron
 * (Linux/Mac) or Windows Task Scheduler to run daily, e.g.:
 *   php /path/to/hostel-management/helpers/send_payment_reminders.php
 *
 * Emails every student with an invoice due within 3 days or already overdue.
 * Uses the same helpers/mailer.php as the rest of the app (dev mode logs to
 * uploads/mail_log.txt if SMTP isn't configured).
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/mailer.php';

$stmt = $pdo->query("
  SELECT i.*, u.full_name, u.email FROM invoices i
  JOIN students s ON s.id = i.student_id JOIN users u ON u.id = s.user_id
  WHERE i.status IN ('unpaid','partial','overdue')
    AND i.due_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY)
");
$invoices = $stmt->fetchAll();

$sent = 0;
foreach ($invoices as $inv) {
    $overdue = strtotime($inv['due_date']) < time();
    $subject = $overdue ? 'Overdue Rent Payment' : 'Upcoming Rent Payment Reminder';
    $body = "
        <p>Hi " . htmlspecialchars($inv['full_name']) . ",</p>
        <p>This is a reminder that invoice <strong>{$inv['invoice_number']}</strong> for
        " . format_money($inv['total_amount']) . " is " . ($overdue ? 'now overdue' : 'due on ' . date('d M Y', strtotime($inv['due_date']))) . ".</p>
        <p>Please log in and complete your payment as soon as possible to avoid late fees.</p>
        <p>— " . APP_NAME . "</p>
    ";
    if (send_mail($inv['email'], $inv['full_name'], $subject, $body)) $sent++;
}

echo "Sent {$sent} payment reminder(s) out of " . count($invoices) . " due/overdue invoice(s).\n";
