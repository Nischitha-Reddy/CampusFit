<?php
session_start();
require 'db.php';
require 'send_recommendation_email.php'; // your function to send recommendation emails
require 'weather.php';

// Ensure user is logged in
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

if(isset($_POST['save_preferences'])){
    $favorite_color = trim($_POST['favorite_color'] ?? '');
    $style = trim($_POST['style'] ?? '');
    $comfort = trim($_POST['comfort'] ?? '');

    if(empty($favorite_color) || empty($style) || empty($comfort)){
        die("Please fill all preference fields.");
    }

    // Check if preference exists
    $stmt = $conn->prepare("SELECT pref_id FROM preferences WHERE user_id=?");
    if (!$stmt) {
        die("Database error: " . $conn->error);
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->store_result();

    if($stmt->num_rows > 0){
        // Update existing preferences
        $stmt->close();
        $stmt2 = $conn->prepare("UPDATE preferences SET favorite_color=?, style=?, comfort=? WHERE user_id=?");
        if (!$stmt2) {
            die("Database error: " . $conn->error);
        }
        $stmt2->bind_param("sssi", $favorite_color, $style, $comfort, $user_id);
        if (!$stmt2->execute()) {
            die("Error updating preferences: " . $stmt2->error);
        }
        $stmt2->close();
    } else {
        // Insert new preferences
        $stmt->close();
        $stmt2 = $conn->prepare("INSERT INTO preferences (user_id, favorite_color, style, comfort) VALUES (?,?,?,?)");
        if (!$stmt2) {
            die("Database error: " . $conn->error);
        }
        $stmt2->bind_param("isss", $user_id, $favorite_color, $style, $comfort);
        if (!$stmt2->execute()) {
            die("Error saving preferences: " . $stmt2->error);
        }
        $stmt2->close();
    }

    // -----------------------------
    // Fetch user info for email
    // -----------------------------
    $stmt = $conn->prepare("SELECT full_name, email, gender, city FROM users WHERE user_id=?");
    if (!$stmt) {
        die("Database error: " . $conn->error);
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($name, $email, $gender, $city);
    $stmt->fetch();
    $stmt->close();

    // -----------------------------
    // Determine tomorrow's weather
    // -----------------------------
    $weather_category = getWeatherCategory($city ?? 'Bangalore');

    // -----------------------------
    // Fetch wardrobe items for recommendation
    // -----------------------------
    $stmt = $conn->prepare("SELECT * FROM wardrobe_items WHERE user_id=? AND style=?");
    $stmt->bind_param("is", $user_id, $style);
    $stmt->execute();
    $result = $stmt->get_result();

    $recommended_items = [];
    while($row = $result->fetch_assoc()){
        $recommended_items[] = $row;
    }
    $stmt->close();

    // -----------------------------
    // Generate friendly message
    // -----------------------------
    $message = "Good morning $name! 🌞 Here’s your outfit for tomorrow: ";
    foreach($recommended_items as $item){
        $message .= $item['name'] . " (" . $item['category'] . "), ";
    }
    if($weather_category == 'cold') $message .= "It will be chilly tomorrow, grab your jacket! ";
    if($weather_category == 'rainy') $message .= "Rain is expected, stay dry with your raincoat! ";
    $message .= "Stay stylish and confident! 💖";

    // -----------------------------
    // Send recommendation email
    // -----------------------------
    $link = "https://yourwebsite.com/recommendation.php?user_id=$user_id&token=" . bin2hex(random_bytes(16));

    // Store token in users table for secure access
    $conn->query("UPDATE users SET recommendation_token='".bin2hex(random_bytes(16))."' WHERE user_id=$user_id");

    $email_body = "<h3>Hello $name! Your CampusFit Outfit Recommendations:</h3>";
    $email_body .= "<p>$message</p>";
    $email_body .= "<p>Click <a href='$link'>here</a> to view your outfits on CampusFit!</p>";

    sendOTP($email, $email_body); // send email using your PHPMailer function

    // Redirect user back to dashboard after saving
    header("Location: dashboard.php");
    exit;
}
?>
