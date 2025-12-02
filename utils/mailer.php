<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../libs/PHPMailer/PHPMailer.php';
require_once __DIR__ . '/../libs/PHPMailer/SMTP.php';
require_once __DIR__ . '/../libs/PHPMailer/Exception.php';
require_once __DIR__ . '/email_templates/verification_template.php';
require_once __DIR__ . '/email_templates/password_reset_template.php';


class Mailer {
    public static function send($to, $subject, $link, $template) {
        $config = require __DIR__ . '/../config/mail.php';
        
        $mail = new PHPMailer(true);

        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host       = $config['host'];
            $mail->SMTPAuth   = true;
            $mail->Username   = $config['username'];
            $mail->Password   = $config['password'];
            $mail->SMTPSecure = $config['secure'];
            $mail->Port       = $config['port'];

            // Recipients
            $mail->setFrom($config['from_email'], $config['from_name']);
            $mail->addAddress($to);

            // Content
            $mail->isHTML(true);
            $mail->Subject = $subject;

            // Embed logo
            $logo_path = __DIR__ . '/../assets/spendCo.jpg';
            if (file_exists($logo_path)) {
                $mail->addEmbeddedImage($logo_path, 'logo');
            }

            // Get body from template
            if ($template === 'verification') {
                $mail->Body = getVerificationEmailTemplate($link);
            } elseif ($template === 'password_reset') {
                $mail->Body = getPasswordResetEmailTemplate($link);
            } else {
                $mail->Body = $link; // Fallback
            }

            $mail->send();
            return true;
        } catch (Exception $e) {
            // In a real app, you would log this error.
            // error_log("Message could not be sent. Mailer Error: {$mail->ErrorInfo}");
            return false;
        }
    }
}
?>
