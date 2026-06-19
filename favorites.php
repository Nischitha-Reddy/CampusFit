<?php
session_start();
require 'db.php';
require 'weather.php';

// Verify user is logged in and requesting their own data
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$requested_user_id = intval($_GET['user_id'] ?? 0);

// Security: Users can only view their own favorites
if ($requested_user_id != $_SESSION['user_id']) {
    die("Unauthorized access!");
}

$user_id = $_SESSION['user_id'];

// -----------------------
// Get today's weather
// -----------------------
$city_stmt = $conn->prepare("SELECT user_city FROM users WHERE user_id=?");
$city_stmt->bind_param("i", $user_id);
$city_stmt->execute();
$city_stmt->bind_result($city);
$city_stmt->fetch();
$city_stmt->close();

$city = $city ?? 'Bangalore';
$weather_category = getWeatherCategory($city);

// -----------------------
// Fetch favorite outfits
// -----------------------
$stmt = $conn->prepare("
    SELECT o.* 
    FROM outfits o
    INNER JOIN favorites f ON o.outfit_id = f.outfit_id
    WHERE f.user_id=?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

// -----------------------
// Display favorites grid
// -----------------------
echo "<h2>Your Favorite Outfits ❤️</h2>";
echo "<p>Today's weather: <strong>$weather_category</strong></p>";

if ($result->num_rows > 0) {
    echo "<div style='display:flex; flex-wrap:wrap;'>";

    while ($row = $result->fetch_assoc()) {
        // Check if outfit matches today's weather
        $matches_weather = ($row['weather'] === $weather_category);

        $opacity = $matches_weather ? "1" : "0.5"; // dim outfits not matching weather
        $note = $matches_weather ? "" : "<br><small style='color:red;'>Not ideal for today's weather</small>";

        echo "<div style='margin:10px; text-align:center; border:1px solid #ccc; padding:10px; border-radius:8px; width:150px; opacity:$opacity;'>";
        echo "<img src='".$row['image_path']."' width='120'><br>";
        echo "<strong>".$row['color']." ".$row['occasion']." (".$row['weather'].")</strong>$note<br>";

        // Remove from favorites
        echo "<form method='POST' action='remove_from_favorites.php'>
                <input type='hidden' name='outfit_id' value='".$row['outfit_id']."'>
                <button type='submit'>🗑 Remove</button>
              </form>";
        echo "</div>";
    }

    echo "</div>";
} else {
    echo "<p style='font-size:16px; color:#555;'>You have no favorite outfits yet. Start adding some from your recommendations! 💖</p>";
}

// -----------------------
// Display any message from remove/add
// -----------------------
if (isset($_GET['msg'])) {
    echo "<p style='font-size:16px; color:green; font-weight:bold;'>".htmlspecialchars($_GET['msg'])."</p>";
}
?>
