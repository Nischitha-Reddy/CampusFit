<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/weather.php';

// Function to get current weather data and forecast
function getCurrentWeather($city = 'Bangalore') {
    $apiKey = WEATHER_API_KEY;
    
    // Only block if API key is completely empty
    if (empty($apiKey) || strlen($apiKey) < 10) {
        return null;
    }
    
    $city = urlencode($city);
    $url = "https://api.openweathermap.org/data/2.5/weather?q=$city&units=metric&appid=$apiKey";
    
    try {
        // Try using cURL first (more reliable)
        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $response = curl_exec($ch);
            curl_close($ch);
        } else {
            // Fallback to file_get_contents
            $response = @file_get_contents($url);
        }
        
        if (!$response) return null;
        
        $data = json_decode($response, true);
        if (!isset($data['main']) || !isset($data['weather'])) {
            return null;
        }
        
        $currentCondition = $data['weather'][0]['main'];
        $currentTemp = round($data['main']['temp']);
        
        // Get forecast to predict tomorrow's weather
        $forecastUrl = "https://api.openweathermap.org/data/2.5/forecast?q=" . urlencode($city) . "&units=metric&appid=$apiKey";
        
        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $forecastUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $forecastResponse = curl_exec($ch);
            curl_close($ch);
        } else {
            $forecastResponse = @file_get_contents($forecastUrl);
        }
        
        $tomorrowPrediction = "Similar conditions expected";
        $tomorrowTemp = null;
        
        if ($forecastResponse) {
            $forecastData = json_decode($forecastResponse, true);
            if (isset($forecastData['list']) && count($forecastData['list']) > 8) {
                // Get forecast for tomorrow (around 24 hours from now)
                $tomorrowForecast = $forecastData['list'][8];
                $tomorrowCondition = $tomorrowForecast['weather'][0]['main'];
                $tomorrowTemp = round($tomorrowForecast['main']['temp']);
                
                // Predict tomorrow's condition based on both current and forecast
                if ($currentTemp > 28) {
                    if ($tomorrowTemp > 27) {
                        $tomorrowPrediction = "Tomorrow will likely be " . strtolower($tomorrowCondition) . " and hot 🌞";
                    } else {
                        $tomorrowPrediction = "Tomorrow will be slightly cooler but still warm ☀️";
                    }
                } elseif ($currentTemp < 15) {
                    if ($tomorrowTemp < 16) {
                        $tomorrowPrediction = "Tomorrow will likely be " . strtolower($tomorrowCondition) . " and cold 🥶";
                    } else {
                        $tomorrowPrediction = "Tomorrow might warm up slightly ❄️";
                    }
                } else {
                    if (strtolower($tomorrowCondition) === strtolower($currentCondition)) {
                        $tomorrowPrediction = "Tomorrow will likely be " . strtolower($tomorrowCondition) . " similar to today 🌤️";
                    } else {
                        $tomorrowPrediction = "Tomorrow expects " . strtolower($tomorrowCondition) . " conditions 🌦️";
                    }
                }
            }
        }
        
        return [
            'city' => $data['name'],
            'temp' => $currentTemp,
            'feels_like' => round($data['main']['feels_like']),
            'humidity' => $data['main']['humidity'],
            'condition' => $currentCondition,
            'description' => $data['weather'][0]['description'],
            'icon' => $data['weather'][0]['icon'],
            'tomorrow_prediction' => $tomorrowPrediction,
            'tomorrow_temp' => $tomorrowTemp
        ];
    } catch (Exception $e) {
        return null;
    }
}

$weather = getCurrentWeather();

// Get user info for recommendations
$user_id = $_SESSION['user_id'];
$tomorrow = date("Y-m-d", strtotime("+1 day"));

$user_stmt = $conn->prepare("SELECT full_name FROM users WHERE user_id=?");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user_stmt->bind_result($user_name);
$user_stmt->fetch();
$user_stmt->close();

// Fetch tomorrow's events
$event_stmt = $conn->prepare("
    SELECT event_id, title, description, wardrobe_id
    FROM calendar_events
    WHERE user_id=? AND event_date=?
    LIMIT 5
");
$event_stmt->bind_param("is", $user_id, $tomorrow);
$event_stmt->execute();
$event_result = $event_stmt->get_result();
$events = [];
while($row = $event_result->fetch_assoc()) {
    $events[] = $row;
}
$event_stmt->close();

// Get recommended wardrobe
$recommended_wardrobe = null;
$wardrobe_image = null;

if (!empty($events) && $events[0]['wardrobe_id']) {
    // If there's an event with a wardrobe, use that
    $wardrobe_id = $events[0]['wardrobe_id'];
    $ward_stmt = $conn->prepare("
        SELECT uw.dress_name, uw.category_id, uw.image_id, wc.category_name,
               wi.image_path
        FROM user_wardrobe uw
        LEFT JOIN wardrobe_categories wc ON uw.category_id = wc.category_id
        LEFT JOIN wardrobe_images wi ON uw.image_id = wi.image_id
        WHERE uw.wardrobe_id=?
    ");
    $ward_stmt->bind_param("i", $wardrobe_id);
    $ward_stmt->execute();
    $ward_result = $ward_stmt->get_result();
    if ($ward_row = $ward_result->fetch_assoc()) {
        $recommended_wardrobe = $ward_row;
        $wardrobe_image = $ward_row['image_path'];
        
        // If no image assigned, get first image user selected for this item
        if (empty($wardrobe_image)) {
            // Get from user_wardrobe_images (images user selected for this item)
            $img_stmt = $conn->prepare("
                SELECT wi.image_path FROM wardrobe_images wi
                INNER JOIN user_wardrobe_images uwi ON wi.image_id = uwi.image_id
                WHERE uwi.wardrobe_id = ?
                LIMIT 1
            ");
            $img_stmt->bind_param("i", $wardrobe_id);
            $img_stmt->execute();
            $img_result = $img_stmt->get_result();
            
            if ($img_result->num_rows > 0) {
                $img_row = $img_result->fetch_assoc();
                $wardrobe_image = $img_row['image_path'];
            }
            $img_stmt->close();
        }
    }
    $ward_stmt->close();
} else {
    // No event or no wardrobe selected, pick random from user's wardrobe
    $random_stmt = $conn->prepare("
        SELECT uw.wardrobe_id, uw.dress_name, uw.category_id, uw.image_id, wc.category_name,
               wi.image_path
        FROM user_wardrobe uw
        LEFT JOIN wardrobe_categories wc ON uw.category_id = wc.category_id
        LEFT JOIN wardrobe_images wi ON uw.image_id = wi.image_id
        WHERE uw.user_id=?
        ORDER BY RAND()
        LIMIT 1
    ");
    $random_stmt->bind_param("i", $user_id);
    $random_stmt->execute();
    $random_result = $random_stmt->get_result();
    if ($random_row = $random_result->fetch_assoc()) {
        $recommended_wardrobe = $random_row;
        $wardrobe_image = $random_row['image_path'];
        
        // If no image assigned, get first image user selected for this item
        if (empty($wardrobe_image)) {
            // Get from user_wardrobe_images (images user selected for this item)
            $wardrobe_id = $random_row['wardrobe_id'];
            $img_stmt = $conn->prepare("
                SELECT wi.image_path FROM wardrobe_images wi
                INNER JOIN user_wardrobe_images uwi ON wi.image_id = uwi.image_id
                WHERE uwi.wardrobe_id = ?
                LIMIT 1
            ");
            $img_stmt->bind_param("i", $wardrobe_id);
            $img_stmt->execute();
            $img_result = $img_stmt->get_result();
            
            if ($img_result->num_rows > 0) {
                $img_row = $img_result->fetch_assoc();
                $wardrobe_image = $img_row['image_path'];
            }
            $img_stmt->close();
        }
    }
    $random_stmt->close();
}

// Get weather category
$weather_category = getWeatherCategory(city:'Banglore');

// Generate recommendation message
$recommendation_message = "Good morning <strong>$user_name</strong>! 🌞 Here's your outfit for tomorrow:";
$has_events = !empty($events);



// Add wardrobe recommendation
if ($recommended_wardrobe) {
    $recommendation_message .= "\n\n<strong>👕 Recommended Outfit:</strong> {$recommended_wardrobe['dress_name']} <em>({$recommended_wardrobe['category_name']})</em>";
}

// Add weather-based suggestion
$recommendation_message .= "\n\n<strong>🌤️ Weather Tip:</strong> ";
switch($weather_category){
    case 'cold':  $recommendation_message .= "It will be chilly, grab your jacket!"; break;
    case 'rainy': $recommendation_message .= "Rain is expected, stay dry with your raincoat!"; break;
    case 'hot':   $recommendation_message .= "It's going to be hot, wear something light!"; break;
    default:      $recommendation_message .= "Have a great day and stay stylish!"; break;
}
$recommendation_message .= " 💖";

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CAMPUSFIT – Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .dashboard-container {
            max-width: 1200px;
            margin: auto;
        }

        .header-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }

        .header-section h1 {
            font-size: 48px;
            margin-bottom: 5px;
        }

        .header-section p {
            font-size: 16px;
            color: #666;
        }

        .nav-buttons {
            display: flex;
            gap: 10px;
        }

        .nav-buttons a {
            padding: 10px 15px;
            border: 3px solid black;
            border-radius: 10px;
            background: white;
            color: black;
            text-decoration: none;
            font-weight: bold;
            transition: all 0.3s;
        }

        .nav-buttons a:hover {
            background: black;
            color: white;
            box-shadow: 5px 5px 0 black;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-top: 30px;
        }

        .dashboard-card:first-child {
            grid-row: span 3;
        }

        .dashboard-card {
            border: 3px solid black;
            border-radius: 14px;
            padding: 25px;
            background: white;
            box-shadow: 5px 5px 0 rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            min-height: 250px;
            display: flex;
            flex-direction: column;
        }

        .dashboard-card:hover {
            box-shadow: 8px 8px 0 black;
            transform: translateY(-3px);
        }

        .dashboard-card h3 {
            font-size: 24px;
            margin-bottom: 15px;
            border-bottom: 3px solid black;
            padding-bottom: 10px;
        }

        .dashboard-card p {
            font-size: 16px;
            margin-bottom: 20px;
            flex-grow: 1;
            line-height: 1.6;
        }

        .dashboard-card.card-purple {
            background: #8b5cf6;
            color: white;
        }

        .dashboard-card.card-purple h3 {
            border-color: white;
        }

        .dashboard-card.card-green {
            background: #c7ff00;
        }

        .dashboard-card.card-pink {
            background: #f9a8d4;
        }

        .dashboard-card .btn {
            display: inline-block;
            padding: 12px 20px;
            border: 3px solid black;
            border-radius: 12px;
            background: black;
            color: white;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            box-shadow: 5px 5px 0 black;
            transition: all 0.3s;
            align-self: flex-start;
        }

        .dashboard-card .btn:hover {
            transform: translate(-2px, -2px);
            box-shadow: 7px 7px 0 black;
        }

        @media (max-width: 768px) {
            .header-section {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .nav-buttons {
                flex-wrap: wrap;
            }

            .dashboard-grid {
                grid-template-columns: 1fr;
            }

            .dashboard-card:first-child {
                grid-row: span 1;
            }
        }
    </style>
</head>
<body>

<div class="dashboard-container">

    <!-- HEADER -->
    <div class="header-section">
        <div>
            <h1>CAMPUSFIT</h1>
            <p>Your Daily Outfit Companion for College ✨</p>
        </div>
        <div class="nav-buttons">
            <a href="chatbot.php" >
    🤖 Fashion Assistant
</a>
            <a href="dashboard.php">Dashboard</a>
            <a href="wardrobe/online_wardrobe.php">Wardrobe</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>


    <!-- DASHBOARD CARDS -->
    <div class="dashboard-grid">

        <!-- Recommendations Card -->
        <div class="dashboard-card" style="grid-column: 1 / 2;">
            <h3>🎯 Daily Recommendations</h3>
            <div id="notification-container" style="margin-bottom: 15px;"></div>

            <div style="display: flex; flex-direction: column; gap: 15px;">
                <!-- Outfit Image -->
                <?php if (!empty($wardrobe_image)): ?>
<?php else: ?>
    <div style="width: auto; height: auto; background: #f0f0f0; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #999;">
        No image available
    </div>
<?php endif; ?>
                
                <!-- Recommendation Text -->
                <div style="font-size: 14px; line-height: 1.8; color: #2c3e50;">
                    <?php echo nl2br($recommendation_message); ?>
                </div>
                
                <!-- Weather Tip - Highlighted -->
                <div style="background: linear-gradient(135deg, #FFD93D 0%, #FFA502 100%); padding: 15px; border-radius: 10px; margin-top: 10px; box-shadow: 0 4px 10px rgba(255, 160, 2, 0.3);">
                    <div style="font-size: 16px; font-weight: bold; color: #fff; line-height: 1.6;">
                        🌡️ 
                        <?php 
                        switch($weather_category){
                            case 'cold':  echo "❄️ <strong>It's Cold Today!</strong> Grab your warm jacket and layers!"; break;
                            case 'rainy': echo "☔ <strong>Rainy Weather Ahead!</strong> Don't forget your raincoat and umbrella!"; break;
                            case 'hot':   echo "☀️ <strong>Stay Cool!</strong> Wear light, breathable fabrics and use sunscreen!"; break;
                            default:      echo "😊 <strong>Perfect Weather!</strong> Stay stylish and have a great day!"; break;
                        }
                        ?>
                    </div>
                </div>
                
                <!-- Outfit Name - Prominent -->
                <?php if ($recommended_wardrobe): ?>
                    <div style="background: #f0f4f8; padding: 12px; border-radius: 8px; border-left: 4px solid #667eea;">
                        <div style="font-size: 13px; color: #666; margin-bottom: 5px;">SUGGESTED OUTFIT</div>
                        <div style="font-size: 16px; font-weight: bold; color: #333;">
                            👕 <?php echo $recommended_wardrobe['dress_name']; ?> 
                            <span style="font-size: 12px; color: #8b5cf6; background: #e9d5ff; padding: 3px 8px; border-radius: 12px; margin-left: 8px;">
                                <?php echo $recommended_wardrobe['category_name']; ?>
                            </span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Calendar Card -->
        <div class="dashboard-card card-purple">
            <h3>📅 Event Calendar</h3>
            <p>Mark important lab days, exams, college functions and special events to plan your outfits in advance.</p>
            <a href="calendar.php" class="btn" style="background: white; color: #8b5cf6; border-color: white;">Open Calendar</a>
        </div>

        <!-- Weather Card -->
        <div class="dashboard-card card-green">
            <h3>🌦 Weather Smart</h3>
            <?php if ($weather): ?>
                <div style="font-size: 12px; line-height: 1.6;">
                    <div style="margin-bottom: 10px;">
                        <strong style="font-size: 13px;"><?php echo htmlspecialchars($weather['city']); ?></strong>
                    </div>
                    
                    <!-- Today's Weather (Compact) -->
                    <div style="margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid rgba(0,0,0,0.15);">
                        <div style="font-size: 11px; color: #555; font-weight: bold;">Today:</div>
                        <div style="font-size: 18px; font-weight: bold; color: #000;">
                            <?php echo $weather['temp']; ?>°C
                        </div>
                        <div style="text-transform: capitalize; font-size: 11px; color: #333;">
                            <?php echo htmlspecialchars($weather['condition']); ?> • Humidity: <?php echo $weather['humidity']; ?>%
                        </div>
                    </div>
                    
                    <!-- Tomorrow's Prediction (Compact) -->
                    <div style="background: rgba(255,255,255,0.5); padding: 8px; border-radius: 6px;">
                        <div style="font-size: 11px; color: #555; font-weight: bold; margin-bottom: 4px;">Tomorrow:</div>
                        <div style="font-size: 14px; color: #1a1a1a; line-height: 1.5; font-weight: 500;">
                            <?php echo htmlspecialchars($weather['tomorrow_prediction']); ?>
                        </div>
                        <?php if ($weather['tomorrow_temp']): ?>
                            <div style="font-size: 11px; color: #666; margin-top: 4px;">
                                Expected: ~<?php echo $weather['tomorrow_temp']; ?>°C
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <p style="font-size: 12px; color: #666;">
                    Weather data unavailable. 
                    <a href="weather_diagnostic.php" style="color: #8b5cf6; text-decoration: underline;">Run diagnostic</a>
                </p>
            <?php endif; ?>
        </div>

        <!-- Wardrobe Card -->
        <div class="dashboard-card">
            <h3>👕 Online Wardrobe</h3>
            <p>Build your digital wardrobe by adding your favorite clothes and organizing them by category.</p>
            <a href="wardrobe/online_wardrobe.php" class="btn" style="background: black;">View Wardrobe</a>
        </div>

        
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {

    fetch('get_event_notification.php')
        .then(response => response.json())
        .then(data => {

            const container = document.getElementById('notification-container');
            container.innerHTML = '';

            if (!data.events || data.events.length === 0) {
                return;
            }

            const seen = new Set();

            data.events.forEach(event => {

                if (seen.has(event.event_id)) return;
                seen.add(event.event_id);

                const eventDate = new Date(event.event_date);
                const imageUrl = event.image_path 
                    ? event.image_path 
                    : 'img/placeholder.png';

                const notification = document.createElement('div');

                notification.style.background = "linear-gradient(135deg, #667eea 0%, #764ba2 100%)";
                notification.style.color = "white";
                notification.style.padding = "20px";
                notification.style.borderRadius = "10px";
                notification.style.marginBottom = "15px";

                notification.innerHTML = `
                    <div style="display:flex; gap:15px;">
                        <img src="${imageUrl}" 
                             style="width:100px;height:100px;object-fit:cover;border-radius:8px;">
                        <div>
                            <h4 style="margin:0;">🔔 Event Tomorrow!</h4>
                            <p style="margin:5px 0;"><strong>${event.title}</strong></p>
                            <p style="margin:5px 0;">📅 ${eventDate.toLocaleDateString()}</p>
                            <p style="margin:5px 0;">👕 Outfit: ${event.dress_name || ''}</p>
                        </div>
                    </div>
                `;

                container.appendChild(notification);
            });

        })
        .catch(error => {
            console.error('Error fetching notifications:', error);
        });

});
</script>


</body>
</html>
