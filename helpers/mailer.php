<?php
/**
 * Email helper.
 *
 * PRODUCTION: install PHPMailer via Composer:
 *     composer require phpmailer/phpmailer
 * and this file will use it automatically once vendor/autoload.php exists.
 *
 * DEVELOPMENT (no SMTP configured / no Composer yet): emails are written to
 * /uploads/mail_log.txt instead of being sent, so the whole auth flow
 * (registration, OTP, password reset) is fully testable out of the box.
 */

function send_mail(string $toEmail, string $toName, string $subject, string $htmlBody): bool
{
    $vendorAutoload = __DIR__ . '/../vendor/autoload.php';

    if (file_exists($vendorAutoload) && MAIL_HOST !== '') {
        require_once $vendorAutoload;
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = MAIL_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = MAIL_USERNAME;
            $mail->Password   = MAIL_PASSWORD;
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = MAIL_PORT;

            $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
            $mail->addAddress($toEmail, $toName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log('Mail send failed: ' . $mail->ErrorInfo);
            return false;
        }
    }

    // --- Dev fallback: log instead of sending ---
    $logPath = __DIR__ . '/../uploads/mail_log.txt';
    $entry = "\n===== " . date('Y-m-d H:i:s') . " =====\n"
           . "To: {$toName} <{$toEmail}>\n"
           . "Subject: {$subject}\n"
           . "--- Body ---\n" . strip_tags($htmlBody) . "\n";
    file_put_contents($logPath, $entry, FILE_APPEND);
    return true;
}

function send_otp_email(string $email, string $name, string $otp, string $purpose): bool
{
    $labels = [
        'registration'    => 'Verify Your Email',
        'password_reset'  => 'Password Reset Code',
        'login_mfa'       => 'Your Login Verification Code',
    ];
    $subject = $labels[$purpose] ?? 'Your Verification Code';
    $body = "
        <p>Hi " . htmlspecialchars($name) . ",</p>
        <p>Your verification code is:</p>
        <h2 style='letter-spacing:4px'>{$otp}</h2>
        <p>This code expires in " . OTP_EXPIRY_MINUTES . " minutes. If you did not request this, you can ignore this email.</p>
        <p>— " . APP_NAME . "</p>
    ";
    return send_mail($email, $name, $subject, $body);
}

function send_reset_link_email(string $email, string $name, string $link): bool
{
    $body = "
        <p>Hi " . htmlspecialchars($name) . ",</p>
        <p>We received a request to reset your password. Click the link below (valid for "
        . PASSWORD_RESET_EXPIRY_MINUTES . " minutes):</p>
        <p><a href='{$link}'>{$link}</a></p>
        <p>If you did not request this, you can safely ignore this email.</p>
        <p>— " . APP_NAME . "</p>
    ";
    return send_mail($email, $name, 'Reset Your Password', $body);
}
