<?php

use PHPMailer\PHPMailer\PHPMailer;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host = config('mail.mailers.smtp.host');
    $mail->SMTPAuth = true;

    $mail->Username = config('mail.mailers.smtp.username');
    $mail->Password = config('mail.mailers.smtp.password');

    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->setFrom(config('mail.from.address'), config('mail.from.name'));
    $mail->addAddress('recipient@example.com');

    $mail->isHTML(true);
    $mail->Subject = 'Test Email';
    $mail->Body = 'Hello! This is a test email.';

    $mail->send();

    echo 'Email sent successfully';

} catch (Exception $e) {
    echo "Email failed: {$mail->ErrorInfo}";
}
