<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$dataFile = 'data.json';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    $temperature = isset($input['temperature']) ? floatval($input['temperature']) : null;
    $humidity = isset($input['humidity']) ? floatval($input['humidity']) : null;
    $airQualityLevel = isset($input['air_quality_level']) ? $input['air_quality_level'] : 'good';
    $aqi = isset($input['aqi']) ? intval($input['aqi']) : 65;
    $overcrowdingLevel = isset($input['overcrowding_level']) ? $input['overcrowding_level'] : 'low';
    $overcrowdingPercent = isset($input['overcrowding_percent']) ? intval($input['overcrowding_percent']) : 0;
    $motion = isset($input['motion']) ? $input['motion'] : false;
    $soundRaw = isset($input['sound_raw']) ? intval($input['sound_raw']) : 0;
    $irObstacle = isset($input['ir_obstacle']) ? $input['ir_obstacle'] : false;
    $distanceCm = isset($input['distance_cm']) ? intval($input['distance_cm']) : 400;
    $pollen = isset($input['pollen']) ? $input['pollen'] : [
        ['name' => 'الأشجار', 'level' => 'medium', 'value' => 7.2],
        ['name' => 'الحشائش', 'level' => 'low', 'value' => 3.1],
        ['name' => 'الأعشاب الضارة', 'level' => 'high', 'value' => 9.5]
    ];
    $gases = [
        'co' => 2.3,
        'co2' => 580,
        'alcohol' => 0.8,
        'benzene' => 0.0062,
        'nh4' => 0.4,
        'lpg' => 1.2
    ];

    if ($temperature !== null && $humidity !== null) {
        $record = [
            'timestamp' => time(),
            'temperature' => $temperature,
            'humidity' => $humidity,
            'air_quality_level' => $airQualityLevel,
            'aqi' => $aqi,
            'overcrowding_level' => $overcrowdingLevel,
            'overcrowding_percent' => $overcrowdingPercent,
            'motion' => $motion,
            'sound_raw' => $soundRaw,
            'ir_obstacle' => $irObstacle,
            'distance_cm' => $distanceCm,
            'pollen' => $pollen,
            'gases' => $gases
        ];

        $existing = [];
        if (file_exists($dataFile)) {
            $existing = json_decode(file_get_contents($dataFile), true);
            if (!is_array($existing)) $existing = [];
        }

        array_unshift($existing, $record);
        $existing = array_slice($existing, 0, 100);

        file_put_contents($dataFile, json_encode($existing, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        echo json_encode(['success' => true, 'message' => 'Data saved']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Missing temperature or humidity']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}
?>