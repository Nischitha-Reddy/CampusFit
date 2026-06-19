<?php
require 'config.php';
require 'send_otp.php'; // reuse PHPMailer function

function sendRecommendation($user_id, $email, $recommended_outfits){
    // Create token
    $token = bin2hex(random_bytes(16));
    global $conn;
    
    // Use prepared statement to prevent SQL injection
    $stmt = $conn->prepare("UPDATE users SET recommendation_token = ? WHERE user_id = ?");
    if (!$stmt) {
        die("Database error: " . $conn->error);
    }
    $stmt->bind_param("si", $token, $user_id);
    $stmt->execute();
    $stmt->close();

    $link = APP_URL . "/recommendation.php?user_id=$user_id&token=$token";

    $body = "<h3>Your CampusFit Outfit Recommendations:</h3><ul>";
    foreach($recommended_outfits as $outfit){
        $body .= "<li>" . htmlspecialchars($outfit['color']) . " " . htmlspecialchars($outfit['occasion']) . " outfit</li>";
    }
    $body .= "</ul>";
    $body .= "<p>Click <a href='" . htmlspecialchars($link) . "'>here</a> to see your outfits on CampusFit!</p>";

    return sendOTP($email, $body); // reuse function for sending HTML email
}
