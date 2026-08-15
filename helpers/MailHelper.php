<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/autoload.php';

class MailHelper {
    /**
     * Send email notification via PHPMailer.
     * Fallback: Logs emails to logs/email_log.txt for local offline testing.
     */
    public static function send($to, $subject, $body, $altBody = '') {
        $mail = new PHPMailer(true);
        try {
            // SMTP Configurations (configurable by user)
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com'; 
            $mail->SMTPAuth   = true;
            $mail->Username   = 'demo.construction.payroll@gmail.com'; 
            $mail->Password   = 'app-specific-password';   
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            // Recipients
            $mail->setFrom('payroll@constructioncompany.com', 'Construction Payroll System');
            $mail->addAddress($to);

            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;
            $mail->AltBody = $altBody ?: strip_tags($body);

            $mail->send();
            return true;
        } catch (Exception $e) {
            // Write to local logs for testing in local environment
            $logDir = __DIR__ . '/../logs';
            if (!is_dir($logDir)) {
                mkdir($logDir, 0777, true);
            }
            $logFile = $logDir . '/email_log.txt';
            $logMessage = "[" . date('Y-m-d H:i:s') . "] TO: $to | SUBJECT: $subject\n" . 
                         "BODY: \n$body\n" . 
                         "SMTP ERROR: " . $mail->ErrorInfo . "\n" .
                         "========================================================================\n";
            file_put_contents($logFile, $logMessage, FILE_APPEND);
            return false; 
        }
    }
}
?>
