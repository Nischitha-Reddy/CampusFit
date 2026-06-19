<?php

require 'db.php';
require __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$tomorrow = date('Y-m-d', strtotime('+1 day'));

$sql = "
SELECT
    ce.event_id,
    ce.title,
    ce.event_date,
    u.email,
    uw.dress_name
FROM calendar_events ce
JOIN users u ON ce.user_id = u.user_id
JOIN user_wardrobe uw ON ce.wardrobe_id = uw.wardrobe_id
WHERE ce.event_date = '$tomorrow'
AND ce.notification_sent = 0
";

$result = mysqli_query($conn, $sql);

echo "Rows Found: " . mysqli_num_rows($result) . "<br><br>";

while ($row = mysqli_fetch_assoc($result))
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

        $mail->addAddress($row['email']);

        $mail->isHTML(true);

        $mail->Subject = 'CampusFit Outfit Reminder';

        $mail->Body = "
        <h2>👕 CampusFit Reminder</h2>

        <p>Hello,</p>

        <p>This is a reminder for your upcoming event.</p>

        <p><strong>Event:</strong> {$row['title']}</p>

        <p><strong>Date:</strong> {$row['event_date']}</p>

        <p><strong>Selected Outfit:</strong> {$row['dress_name']}</p>

        <p>Tomorrow is your scheduled event. Be prepared!</p>

        <br>

        <p>Regards,<br>CampusFit Team</p>
        ";

        $mail->send();

        echo "✅ Mail sent to: " . $row['email'] . "<br>";

        mysqli_query(
            $conn,
            "UPDATE calendar_events
             SET notification_sent = 1
             WHERE event_id = {$row['event_id']}"
        );

    } catch (Exception $e) {

        echo "❌ Mail Error: " . $mail->ErrorInfo . "<br>";
    }
}

echo "<br><b>Reminder check completed.</b>";

?>