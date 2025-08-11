<?php
function getWeatherForecast() {
    $city = 'Nairobi';
    $apiKey = 'demo'; // Replace with your OpenWeatherMap API key
    $url = "http://api.openweathermap.org/data/2.5/forecast?q={$city}&appid={$apiKey}&units=metric";

    $response = file_get_contents($url);
    $data = json_decode($response, true);

    if ($data && isset($data['list'][0]['weather'][0]['main'])) {
        return $data['list'][0]['weather'][0]['main'];
    }
    return "Unknown";
}
?>