<?php
require_once __DIR__ . '/config.php';

function getWeatherCategory($city){
    // Get API key from config
    $apiKey = WEATHER_API_KEY;
    
    if (empty($apiKey) || $apiKey === 'YOUR_OPENWEATHERMAP_API_KEY_HERE') {
       
        return 'normal';
    }
    
    $city = urlencode($city);
    $url = "https://api.openweathermap.org/data/2.5/weather?q=$city&units=metric&appid=$apiKey";

    $response = @file_get_contents($url);
    if(!$response) return 'normal';

    $data = json_decode($response, true);
    if (!isset($data['main']) || !isset($data['weather'])) {
        return 'normal';
    }
    
    $temp = $data['main']['temp'];
    $condition = strtolower($data['weather'][0]['main']);

    if($condition == 'rain'){
        return 'rainy';
    } elseif($temp > 25){
        return 'hot';
    } elseif($temp < 18){
        return 'cold';
    } else {
        return 'normal';
    }
}
?>
