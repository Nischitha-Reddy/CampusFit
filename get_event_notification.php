<?php
session_start();
require 'db.php';
require_once __DIR__ . '/config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['events' => []]);
    exit;
}

$user_id = $_SESSION['user_id'];
$tomorrow = date('Y-m-d', strtotime('+1 day'));

// Get weather data
$weather = null;
$apiKey = WEATHER_API_KEY;
if (!empty($apiKey) && strlen($apiKey) > 10) {
    $url = "https://api.openweathermap.org/data/2.5/weather?q=Mumbai&units=metric&appid=" . urlencode($apiKey);
    
    try {
        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $response = curl_exec($ch);
            curl_close($ch);
        } else {
            $response = @file_get_contents($url);
        }

        if ($response) {
            $data = json_decode($response, true);
            if (isset($data['main']) && isset($data['weather'])) {
                $weather = [
                    'temp' => round($data['main']['temp']),
                    'condition' => $data['weather'][0]['main'],
                    'description' => $data['weather'][0]['description'],
                    'humidity' => $data['main']['humidity']
                ];
            }
        }
    } catch (Exception $e) {
        // Weather fetch failed, continue without it
    }
}

// Generate outfit suggestion based on weather
function getOutfitSuggestion($weather) {
    if (!$weather) {
        return "Wear comfortable clothing suitable for the day";
    }

    $temp = $weather['temp'];
    $condition = strtolower($weather['condition']);

    if (strpos($condition, 'rain') !== false) {
        return "☔ Rainy weather - wear waterproof jacket and carry umbrella";
    } elseif (strpos($condition, 'cloud') !== false) {
        return "☁️ Cloudy weather - light clothing with cardigan would be perfect";
    } elseif (strpos($condition, 'clear') !== false || strpos($condition, 'sunny') !== false) {
        if ($temp > 30) {
            return "🌞 Hot and sunny - wear light, breathable clothing";
        } else {
            return "☀️ Clear and pleasant - your outfit will look great!";
        }
    } elseif (strpos($condition, 'snow') !== false) {
        return "❄️ Snowy conditions - wear warm layers and boots";
    } else {
        if ($temp > 28) {
            return "🌞 Warm weather - light and breathable clothing";
        } elseif ($temp < 15) {
            return "🥶 Cool weather - wear layers and warm jacket";
        } else {
            return "🌤️ Pleasant weather - any outfit works great!";
        }
    }
}

// Fetch tomorrow's events
$query = "SELECT DISTINCT ce.event_id, ce.title, ce.event_date, ce.wardrobe_id,
                 uw.dress_name, uw.wardrobe_id,
                 wc.category_name,
                 GROUP_CONCAT(DISTINCT wi.image_path SEPARATOR '||') AS image_paths
          FROM calendar_events ce
          LEFT JOIN user_wardrobe uw ON ce.wardrobe_id = uw.wardrobe_id
          LEFT JOIN wardrobe_categories wc ON uw.category_id = wc.category_id
          LEFT JOIN user_wardrobe_images uwi ON uw.wardrobe_id = uwi.wardrobe_id
          LEFT JOIN wardrobe_images wi ON uwi.image_id = wi.image_id
          WHERE ce.user_id = ? AND DATE(ce.event_date) = ?
          GROUP BY ce.event_id
          ORDER BY ce.event_date ASC";

$stmt = $conn->prepare($query);
$stmt->bind_param("is", $user_id, $tomorrow);
$stmt->execute();
$result = $stmt->get_result();

$events = [];
while ($row = $result->fetch_assoc()) {
    $events[] = [
        'event_id' => $row['event_id'],
        'title' => $row['title'],
        'event_date' => $row['event_date'],
        'dress_name' => $row['dress_name'] ?? 'Your selected outfit',
        'category_name' => $row['category_name'] ?? 'Wardrobe',
        'image_path' => !empty($row['image_paths']) ? explode('||', $row['image_paths'])[0] : null,
        'weather' => $weather,
        'outfit_suggestion' => getOutfitSuggestion($weather)
    ];
}

echo json_encode(['events' => $events]);
?>
