<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

function sendOTP($email, $otp)
{
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'vbm5274@gmail.com';
        $mail->Password = 'ehwm ofoz ndky mogp';
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = 587;

        $mail->SMTPOptions = [
    'ssl' => [
        'verify_peer'       => false,
        'verify_peer_name'  => false,
        'allow_self_signed' => true
    ]
];
        $mail->setFrom('vbm5274@gmail.com', 'CampusFit');
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'CampusFit OTP';
        $mail->Body = "Your OTP is <b>$otp</b>";

        $mail->send();
        return true;

    } catch (Exception $e) {
        echo "<pre>";
        echo "PHPMailer ERROR:\n";
        echo $mail->ErrorInfo;
        exit;
    }
}


