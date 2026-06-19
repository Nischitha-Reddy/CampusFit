<?php
require_once 'db.php';

echo "Script started<br>";
file_put_contents("scheduler_log.txt", date("Y-m-d H:i:s") . " Ran\n", FILE_APPEND);

// Function to get current weather
function getWeatherForReminder($city = 'Mumbai') {
    $apiKey = WEATHER_API_KEY;
    if (empty($apiKey) || strlen($apiKey) < 10) {
        return null;
    }

    $city = urlencode($city);
    $url = "https://api.openweathermap.org/data/2.5/weather?q=$city&units=metric&appid=$apiKey";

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

        if (!$response) return null;
        $data = json_decode($response, true);
        if (!isset($data['main']) || !isset($data['weather'])) {
            return null;
        }

        return [
            'temp' => round($data['main']['temp']),
            'condition' => $data['weather'][0]['main'],
            'description' => $data['weather'][0]['description'],
            'humidity' => $data['main']['humidity']
        ];
    } catch (Exception $e) {
        return null;
    }
}

// Function to get outfit suggestion based on weather
function getOutfitSuggestionForEmail($weather) {
    if (!$weather) {
        return "Wear comfortable clothing suitable for the day";
    }

    $temp = $weather['temp'];
    $condition = strtolower($weather['condition']);

    if (strpos($condition, 'rain') !== false) {
        return "☔ Rainy weather expected! Wear a waterproof jacket and carry an umbrella.";
    } elseif (strpos($condition, 'cloud') !== false) {
        return "☁️ Cloudy weather. Light clothing with a cardigan would be perfect.";
    } elseif (strpos($condition, 'clear') !== false || strpos($condition, 'sunny') !== false) {
        if ($temp > 30) {
            return "🌞 Hot and sunny! Wear light, breathable clothing and use sunscreen.";
        } else {
            return "☀️ Clear and pleasant weather. Your outfit will look great!";
        }
    } elseif (strpos($condition, 'snow') !== false) {
        return "❄️ Snowy conditions! Wear warm layers and insulated boots.";
    } else {
        if ($temp > 28) {
            return "🌞 Warm weather. Light and breathable clothing recommended.";
        } elseif ($temp < 15) {
            return "🥶 Cool weather. Wear layers and a warm jacket.";
        } else {
            return "🌤️ Pleasant weather. Your outfit should work great!";
        }
    }
}

// Send email with PHPMailer
function sendEventReminderEmail($email, $name, $event, $wardrobe, $weather, $outfit_suggestion) {
    require_once __DIR__ . '/phpmailer/PHPMailer.php';
    require_once __DIR__ . '/phpmailer/SMTP.php';
    require_once __DIR__ . '/phpmailer/Exception.php';
    
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        $mail->isSMTP();
        $mail->Host = MAIL_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = MAIL_USERNAME;
        $mail->Password = MAIL_PASSWORD;
        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = MAIL_PORT;
        
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($email, $name);
        
        $event_date = date('l, F j, Y', strtotime($event['event_date']));
        $weather_html = '';
        if ($weather) {
            $weather_html = "
            <div style='background: #e3f2fd; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #2196F3;'>
                <h4 style='margin: 0 0 10px 0; color: #1976D2;'>🌤️ Weather Forecast for Tomorrow</h4>
                <p style='margin: 5px 0;'><strong>Temperature:</strong> {$weather['temp']}°C</p>
                <p style='margin: 5px 0;'><strong>Condition:</strong> {$weather['description']}</p>
                <p style='margin: 5px 0;'><strong>Humidity:</strong> {$weather['humidity']}%</p>
            </div>";
        }

        $outfit_image = '';
        if ($wardrobe && !empty($wardrobe['image_path'])) {
            $image_url = 'http://localhost/campusfit/' . ltrim($wardrobe['image_path'], '/');
            $outfit_image = "<img src='{$image_url}' alt='{$wardrobe['dress_name']}' style='width: 100%; max-width: 300px; border-radius: 10px; margin: 15px 0;'>";
        }

        $html_content = "
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; background: #f5f5f5; }
                .container { max-width: 600px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
                h2 { color: #0f172a; border-bottom: 3px solid #FF69B4; padding-bottom: 10px; }
                .event-box { background: #fff3e0; padding: 15px; border-radius: 8px; margin: 15px 0; border-left: 4px solid #FF9800; }
                .suggestion { background: #c7ff00; padding: 15px; border-radius: 8px; margin: 15px 0; font-weight: bold; }
                .footer { color: #999; font-size: 12px; margin-top: 20px; text-align: center; }
            </style>
        </head>
        <body>
            <div class='container'>
                <h2>🔔 Event Reminder - Tomorrow!</h2>
                
                <p>Hi <strong>{$name}</strong>,</p>
                <p>You have an important event scheduled for tomorrow! Here are the details:</p>
                
                <div class='event-box'>
                    <h3 style='margin-top: 0;'>{$event['title']}</h3>
                    <p><strong>Date & Time:</strong> {$event_date}</p>
                    <p><strong>Selected Outfit:</strong> {$wardrobe['dress_name']} ({$wardrobe['category_name']})</p>
                </div>

                {$outfit_image}

                {$weather_html}

                <div class='suggestion'>
                    <p>💡 <strong>Outfit Suggestion:</strong></p>
                    <p>{$outfit_suggestion}</p>
                </div>
                
                <p>Don't forget to prepare your outfit and check the weather before the event!</p>
                <p><a href='http://localhost/campusfit/dashboard.php' style='display: inline-block; background: #FF69B4; color: white; padding: 10px 20px; border-radius: 5px; text-decoration: none;'>View Dashboard</a></p>
                
                <div class='footer'>
                    <p>CampusFit - Your Personal Outfit Assistant</p>
                </div>
            </div>
        </body>
        </html>";
        
        $mail->isHTML(true);
        $mail->Subject = "🔔 Event Reminder: {$event['title']} - Tomorrow!";
        $mail->Body = $html_content;
        
        return $mail->send();
    } catch (Exception $e) {
        error_log("Email notification failed: " . $e->getMessage());
        return false;
    }
}

$tomorrow = date('Y-m-d', strtotime('+1 day'));

// Fetch users with events tomorrow
$query = "SELECT u.user_id, u.full_name, u.email, 
                 ce.event_id, ce.title, ce.event_date, ce.wardrobe_id,
                 uw.dress_name, wc.category_name,
                 GROUP_CONCAT(DISTINCT wi.image_path SEPARATOR '||') AS image_paths
          FROM users u
          JOIN calendar_events ce ON u.user_id = ce.user_id
          LEFT JOIN user_wardrobe uw ON ce.wardrobe_id = uw.wardrobe_id
          LEFT JOIN wardrobe_categories wc ON uw.category_id = wc.category_id
          LEFT JOIN user_wardrobe_images uwi ON uw.wardrobe_id = uwi.wardrobe_id
          LEFT JOIN wardrobe_images wi ON uwi.image_id = wi.image_id
          WHERE DATE(ce.event_date) = ? AND u.email_verified = 1
          GROUP BY ce.event_id";

$stmt = $conn->prepare($query);
$stmt->bind_param("s", $tomorrow);
$stmt->execute();
$result = $stmt->get_result();
echo "Rows found: " . $result->num_rows . "<br>";


$weather = getWeatherForReminder();
$outfit_suggestion = getOutfitSuggestionForEmail($weather);

while($event = $result->fetch_assoc()){
    $wardrobe = [
        'dress_name' => $event['dress_name'] ?? 'Your selected outfit',
        'category_name' => $event['category_name'] ?? 'Wardrobe',
        'image_path' => !empty($event['image_paths']) ? explode('||', $event['image_paths'])[0] : null
    ];
    
    // Check if reminder already sent
    $check_sent = $conn->prepare("SELECT event_id FROM calendar_events WHERE event_id = ? AND notification_sent = 1");
    $check_sent->bind_param("i", $event['event_id']);
    $check_sent->execute();
    
    if ($check_sent->get_result()->num_rows === 0) {
        // Send email
        $sent = sendEventReminderEmail($event['email'], $event['full_name'], $event, $wardrobe, $weather, $outfit_suggestion);
        
        // Mark as sent
        if ($sent) {
            $update_sent = $conn->prepare("UPDATE calendar_events SET notification_sent = 1 WHERE event_id = ?");
            $update_sent->bind_param("i", $event['event_id']);
            $update_sent->execute();
            $update_sent->close();
        }
    }
    $check_sent->close();
}
?>

