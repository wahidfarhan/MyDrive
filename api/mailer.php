<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/PHPMailer/Exception.php';
require __DIR__ . '/PHPMailer/PHPMailer.php';
require __DIR__ . '/PHPMailer/SMTP.php';

require_once __DIR__ . '/config.php';

function sendRecoveryEmail($to, $otp) {
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        // Recipients
        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'MyDrive Password Recovery Code';
        $mail->Body    = "
        <div style='font-family: Arial, sans-serif; padding: 20px; background: #0f172a; color: #ffffff; border-radius: 12px; border: 1px solid #1e293b;'>
            <h2 style='color: #3b82f6; margin-top: 0;'>MyDrive Security</h2>
            <p style='color: #94a3b8;'>You requested a password reset for your MyDrive account.</p>
            <div style='background: rgba(59, 130, 246, 0.1); padding: 20px; border-radius: 12px; text-align: center; margin: 25px 0; border: 1px dashed #3b82f6;'>
                <span style='font-size: 32px; font-weight: bold; letter-spacing: 8px; color: #3b82f6;'>$otp</span>
            </div>
            <p style='color: #94a3b8;'>Please enter this code in the recovery screen to reset your password. This code will expire in 15 minutes.</p>
            <p style='font-size: 12px; color: #64748b; margin-top: 30px;'>If you did not request this, please ignore this email and ensure your account is secure.</p>
            <hr style='border: none; border-top: 1px solid #1e293b; margin: 20px 0;'>
            <p style='font-size: 11px; color: #475569; text-align: center;'>&copy; " . date('Y') . " MyDrive - Developed by CodingVerse</p>
        </div>";
        $mail->AltBody = "Your MyDrive recovery code is: $otp";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error: {$mail->ErrorInfo}");
        return false;
    }
}

function sendLoginNotification($to, $username) {
    $mail = new PHPMailer(true);
    $ip = $_SERVER['REMOTE_ADDR'];
    $time = date('Y-m-d H:i:s');
    $device = $_SERVER['HTTP_USER_AGENT'];

    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to);

        $mail->isHTML(true);
        $mail->Subject = 'New Login Alert - MyDrive';
        $mail->Body    = "
        <div style='font-family: Arial, sans-serif; padding: 20px; background: #0f172a; color: #ffffff; border-radius: 12px; border: 1px solid #1e293b;'>
            <h2 style='color: #3b82f6;'>Security Alert</h2>
            <p>Hello <strong>$username</strong>, a new login was detected on your account.</p>
            <div style='background: rgba(255, 255, 255, 0.05); padding: 15px; border-radius: 8px; margin: 20px 0;'>
                <p style='margin: 5px 0;'><strong>Time:</strong> $time</p>
                <p style='margin: 5px 0;'><strong>IP Address:</strong> $ip</p>
                <p style='margin: 5px 0; font-size: 12px;'><strong>Device:</strong> $device</p>
            </div>
            <p style='color: #94a3b8;'>If this was you, you can safely ignore this email. If not, please <strong>reset your password immediately</strong>.</p>
            <hr style='border: none; border-top: 1px solid #1e293b; margin: 20px 0;'>
            <p style='font-size: 11px; color: #475569;'>MyDrive Security Team</p>
        </div>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        return false;
    }
}
?>
