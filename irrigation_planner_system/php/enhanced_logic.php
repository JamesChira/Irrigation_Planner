<?php
function getEnhancedWaterAdvice($soil_type, $crop_type, $city = 'Nairobi') {
    $apiKey = 'demo'; // Replace with your OpenWeatherMap API key
    $url = "http://api.openweathermap.org/data/2.5/forecast?q={$city}&appid={$apiKey}&units=metric";

    $response = file_get_contents($url);
    $data = json_decode($response, true);

    $weather_main = $data['list'][0]['weather'][0]['main'];
    $rain_expected = $weather_main === "Rain";

    $base_water = 20; // base liters per acre

    switch ($soil_type) {
        case 'clay': $multiplier = 0.8; break;
        case 'sandy': $multiplier = 1.2; break;
        default: $multiplier = 1.0;
    }

    switch ($crop_type) {
        case 'beans': $crop_factor = 1.1; break;
        case 'maize': $crop_factor = 1.3; break;
        default: $crop_factor = 1.0;
    }

    $total_liters = $base_water * $multiplier * $crop_factor;
    $advice = $rain_expected ? "Rain expected. Do not water." : "Water with approx. $total_liters liters per acre.";

    return ["liters" => $total_liters, "advice" => $advice, "weather" => $weather_main];
}
?>