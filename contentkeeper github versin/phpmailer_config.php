<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php'; // Du musst PHPMailer installieren

function sendVerificationCode($email, $code) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'ENDERE-DAS'; // anbieter adresse
        $mail->SMTPAuth   = true;
        $mail->Username   = 'ENDERE-DAS'; // Deine InfinityFree Email
        $mail->Password   = 'ENDERE-DAS'; // Dein Email Passwort
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        
        // Recipients
        $mail->setFrom('noreply@easyvault.com', 'Easy Vault');
        $mail->addAddress($email);
        
        // Content
        $mail->isHTML(true);
        $mail->Subject = ' E-Mail Verifizierung';
        
        $message = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; background: #f5f5f5; padding: 20px; }
                .container { background: white; padding: 30px; border-radius: 10px; max-width: 600px; margin: 0 auto; }
                .header { color: #dc143c; font-size: 24px; font-weight: bold; margin-bottom: 20px; }
                .code { background: #dc143c; color: white; padding: 15px; font-size: 24px; font-weight: bold; text-align: center; border-radius: 8px; margin: 20px 0; }
                .footer { color: #666; font-size: 14px; margin-top: 20px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>- E-Mail Verifizierung</div>
                <p>Hallo!</p>
                <p>Vielen Dank für deine Registrierung bei Easy Vault. Bitte verwende den folgenden Code zur Verifizierung deiner E-Mail-Adresse:</p>
                <div class='code'>$code</div>
                <p>Dieser Code ist 24 Stunden gültig.</p>
                <p><strong>Wichtig:</strong> Wenn du den Code nicht innerhalb von 24 Stunden eingibst, wird dein Konto automatisch gelöscht.</p>
                <div class='footer'>
                    Mit freundlichen Grüßen<br>
                    Dein Team
                </div>
            </div>
        </body>
        </html>
        ";
        
        $mail->Body = $message;
        
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mailer Error: " . $mail->ErrorInfo);
        return false;
    }
}
?>