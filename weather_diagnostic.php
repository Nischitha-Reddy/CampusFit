<?php
/**
 * Weather API Diagnostic Tool
 * Check if weather API is working correctly
 */

require_once __DIR__ . '/config.php';

echo "<h1>🌤️ Weather API Diagnostic</h1>";
echo "<hr>";

// Check 1: API Key
echo "<h2>1. API Key Configuration</h2>";
$apiKey = WEATHER_API_KEY;
if (empty($apiKey) || $apiKey === 'YOUR_OPENWEATHERMAP_API_KEY_HERE') {
    echo "❌ API Key is not configured<br>";
} else {
    echo "✅ API Key is configured: " . substr($apiKey, 0, 10) . "..." . "<br>";
}

// Check 2: cURL availability
echo "<h2>2. cURL Support</h2>";
if (function_exists('curl_init')) {
    echo "✅ cURL is available<br>";
} else {
    echo "⚠️ cURL is not available (will use file_get_contents)<br>";
}

// Check 3: file_get_contents with URLs
echo "<h2>3. URL File Access (file_get_contents)</h2>";
$allow_url_fopen = ini_get('allow_url_fopen');
if ($allow_url_fopen) {
    echo "✅ allow_url_fopen is enabled<br>";
} else {
    echo "❌ allow_url_fopen is disabled<br>";
}

// Check 4: Test API Call
echo "<h2>4. API Call Test</h2>";
$city = "Bengalore"; 
$url = "https://api.openweathermap.org/data/2.5/weather?q=" . urlencode($city) . "&units=metric&appid=" . $apiKey;

echo "URL: <code>" . $url . "</code><br><br>";

// Try cURL
if (function_exists('curl_init')) {
    echo "<strong>Testing with cURL:</strong><br>";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($httpCode == 200) {
        echo "✅ cURL Request successful (HTTP 200)<br>";
        $data = json_decode($response, true);
        if ($data) {
            echo "✅ JSON decoded successfully<br>";
            echo "City: " . $data['name'] . "<br>";
            echo "Temperature: " . $data['main']['temp'] . "°C<br>";
            echo "Condition: " . $data['weather'][0]['main'] . "<br>";
        }
    } else {
        echo "❌ cURL Request failed (HTTP $httpCode)<br>";
        if ($error) {
            echo "Error: " . $error . "<br>";
        }
    }
} else {
    echo "<strong>Testing with file_get_contents:</strong><br>";
    if ($allow_url_fopen) {
        $response = @file_get_contents($url);
        if ($response) {
            echo "✅ file_get_contents successful<br>";
            $data = json_decode($response, true);
            if ($data) {
                echo "✅ JSON decoded successfully<br>";
                echo "City: " . $data['name'] . "<br>";
                echo "Temperature: " . $data['main']['temp'] . "°C<br>";
                echo "Condition: " . $data['weather'][0]['main'] . "<br>";
            }
        } else {
            echo "❌ file_get_contents failed<br>";
        }
    }
}

echo "<hr>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<ol>";
echo "<li>If API Key is not configured, go to <a href='config.php'>config.php</a> and add your OpenWeatherMap API key</li>";
echo "<li>If no errors above, refresh dashboard.php to see weather data</li>";
echo "<li>If errors persist, contact support with the diagnostic information above</li>";
echo "</ol>";
?>
