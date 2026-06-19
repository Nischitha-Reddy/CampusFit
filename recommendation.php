<?php
session_start();
require 'db.php';
require 'weather.php';

// ------------------------
// Token verification (optional for email link access)
// ------------------------
$user_id = intval($_GET['user_id'] ?? $_SESSION['user_id'] ?? 0);
$token   = isset($_GET['token']) ? trim($_GET['token']) : null;

if(!$user_id){
    header("Location: login.php");
    exit;
}

// If accessed via email, verify token
if($token){
    $stmt = $conn->prepare("SELECT recommendation_token, full_name, gender FROM users WHERE user_id=?");
    if (!$stmt) {
        die("Database error: " . $conn->error);
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($db_token, $name, $gender);
    $stmt->fetch();
    $stmt->close();

    // Verify token matches
    if (!hash_equals($token, $db_token ?? '')) {
        die("Unauthorized access!");
    }
} else {
    // Accessed via logged-in session - verify user is logged in
    if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] != $user_id) {
        die("Unauthorized access!");
    }
    
    $stmt = $conn->prepare("SELECT full_name, gender FROM users WHERE user_id=?");
    if (!$stmt) {
        die("Database error: " . $conn->error);
    }
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->bind_result($name, $gender);
    $stmt->fetch();
    $stmt->close();
}

// ------------------------
// Tomorrow's date
// ------------------------
$tomorrow = date("Y-m-d", strtotime("+1 day"));

// ------------------------
// Fetch tomorrow's events
// ------------------------
$stmt = $conn->prepare("
    SELECT event_id, title, event_type, dress_type, dress_description, recurrence, weekdays, event_date
    FROM calendar_events
    WHERE user_id=? AND 
          (event_date=? OR 
           recurrence='daily' OR 
           (recurrence='weekly' AND FIND_IN_SET(DAYNAME(?), weekdays))
          )
");
$stmt->bind_param("iss", $user_id, $tomorrow, $tomorrow);
$stmt->execute();
$result = $stmt->get_result();
$eventItems = [];
while($row = $result->fetch_assoc()) $eventItems[] = $row;
$stmt->close();

// ------------------------
// Fetch user preferences
// ------------------------
$stmt = $conn->prepare("SELECT favorite_color, style, comfort FROM preferences WHERE user_id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($fav_color, $style_pref, $comfort_pref);
$stmt->fetch();
$stmt->close();

// ------------------------
// Weather category
// ------------------------
$weather_category = getWeatherCategory('Mumbai');

// ------------------------
// Generate outfit recommendation message
// ------------------------
$message = "Good morning $name! 🌞 Here's your outfit for tomorrow: ";

foreach($eventItems as $event){
    $message .= "<br><br><strong>Event:</strong> {$event['title']} ({$event['event_type']})<br>";
    $message .= "<strong>Dress Code:</strong> {$event['dress_type']}<br>";
    $message .= "<strong>Details:</strong> {$event['dress_description']}";
}

switch($weather_category){
    case 'cold':  $message .= "It will be chilly, grab your jacket! "; break;
    case 'rainy': $message .= "Rain is expected, stay dry with your raincoat! "; break;
    case 'hot':   $message .= "It's going to be hot, wear something light! "; break;
    default:      $message .= "Have a great day and stay stylish! "; break;
}
$message .= "💖";

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CAMPUSFIT – Tomorrow's Recommendation</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<div class="container">
    <div class="header">
        <h1>CAMPUSFIT</h1>
        <p>Tomorrow’s Outfit Recommendations</p>
    </div>

    <div class="card card-purple">
        <h2><?php echo $message; ?></h2>
    </div>
</div>
</body>
</html>
