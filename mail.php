<?php
// Gmail SMTP helper using PHPMailer.
// PHPMailer files live in PHPMailer/src/ inside the project folder.

require_once __DIR__ . '/db.php';          // for config()
require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/** Shorten text to fit a column (works with or without the mbstring extension). */
function cut_text(string $text, int $max): string
{
    return function_exists('mb_substr') ? mb_substr($text, 0, $max) : substr($text, 0, $max);
}

/** Record every send attempt in the email_logs table (never throws). */
function log_email(string $to, string $subject, bool $ok, ?string $response): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO email_logs (recipient, subject, success, response) VALUES (:r, :s, :ok, :resp)'
        );
        $stmt->bindValue(':r', cut_text($to, 150));
        $stmt->bindValue(':s', cut_text($subject, 200));
        $stmt->bindValue(':ok', $ok, PDO::PARAM_BOOL);
        $stmt->bindValue(':resp', $response);
        $stmt->execute();
    } catch (Throwable $e) {
        error_log('email_logs insert failed: ' . $e->getMessage());
    }
}

/**
 * Send an email through Gmail SMTP.
 * Returns true on success, or an error string on failure (it never throws,
 * so a mail problem won't break checkout).
 */
function send_mail(string $toEmail, string $toName, string $subject, string $htmlBody): true|string
{
    $cfg  = config();
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = $cfg['smtp_host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $cfg['smtp_user'];
        $mail->Password   = $cfg['smtp_pass'];       // the 16-character App Password
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int) $cfg['smtp_port']; // 587
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($cfg['mail_from'], "Khyle's Portal");
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $htmlBody;
        $mail->AltBody = strip_tags($htmlBody);

        $mail->send();
        log_email($toEmail, $subject, true, 'Sent');
        return true;
    } catch (Exception $e) {
        error_log('Mail error: ' . $mail->ErrorInfo);
        log_email($toEmail, $subject, false, $mail->ErrorInfo);
        return $mail->ErrorInfo;
    }
}

/**
 * Build and send the order confirmation email.
 * $order is the $order_data array already built in order.php.
 */
function send_order_confirmation(array $order): true|string
{
    $appUrl = rtrim(config()['app_url'], '/');

    $rows = '';
    foreach ($order['items'] as $item) {
        $rows .= '<tr>'
            . '<td style="padding:6px 0">' . htmlspecialchars($item['title']) . '</td>'
            . '<td style="padding:6px 0;text-align:right">₱' . number_format($item['price'], 2) . '</td>'
            . '</tr>';
    }

    $html = '
    <div style="font-family:Arial,sans-serif;max-width:520px;margin:auto">
        <h2>Thanks for your purchase, ' . htmlspecialchars($order['fullname']) . '!</h2>
        <p><strong>Order ID:</strong> ' . htmlspecialchars($order['order_id']) . '<br>
           <strong>Date:</strong> ' . htmlspecialchars($order['order_date']) . ' '
        . htmlspecialchars($order['order_time']) . '</p>
        <table style="width:100%;border-collapse:collapse">' . $rows . '
            <tr><td style="padding-top:10px;border-top:1px solid #ccc"><strong>Total</strong></td>
                <td style="padding-top:10px;border-top:1px solid #ccc;text-align:right">
                    <strong>₱' . number_format($order['total_price'], 2) . '</strong></td></tr>
        </table>
        <p>Your notes are ready. Log in and open your library to download them
           (each file can be downloaded once):</p>
        <p><a href="' . $appUrl . '/profile.php">Go to my library</a></p>
    </div>';

    return send_mail(
        $order['email'],
        $order['fullname'],
        'Your order ' . $order['order_id'] . ' – Khyle\'s Portal',
        $html
    );
}
