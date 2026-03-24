<?php
use PHPMailer\PHPMailer\PHPMailer;

$mail = new PHPMailer(true);
$mail->isSMTP();
$mail->Host = 'smtp.office365.com';
$mail->SMTPAuth = true;
$mail->Username = 'your@email.com';
$mail->Password = 'password';

$mail->addAddress($to);
$mail->Subject = $subject;
$mail->Body = $message;
$mail->send();
?>