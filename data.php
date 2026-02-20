<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$dataFile = 'data.json';

if (file_exists($dataFile)) {
    $allData = json_decode(file_get_contents($dataFile), true);
    if (!empty($allData)) {
        $latest = $allData[0];
        echo json_encode([
            'success' => true,
            'data' => $latest,
            'data_source' => 'Real-time from ESP32'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// Fallback sample (no ESP32 yet)
echo json_encode([
    'success' => true,
    'data' => [
        'temperature' => 25.5,
        'humidity' => 65.2,
        'air_quality_level' => 'good',
        'aqi' => 65,
        'overcrowding_level' => 'low',
        'overcrowding_percent' => 12,
        'motion' => false,
        'sound_raw' => 1500,
        'ir_obstacle' => false,
        'distance_cm' => 300,
        'pollen' => [
            ['name' => 'الأشجار', 'level' => 'medium', 'value' => 7.2],
            ['name' => 'الحشائش', 'level' => 'low', 'value' => 3.1],
            ['name' => 'الأعشاب الضارة', 'level' => 'high', 'value' => 9.5]
        ],
        'gases' => [
            'co' => 2.3,
            'co2' => 580,
            'alcohol' => 0.8,
            'benzene' => 0.0062,
            'nh4' => 0.4,
            'lpg' => 1.2
        ]
    ],
    'data_source' => 'Sample data (no ESP32 data yet)'
], JSON_UNESCAPED_UNICODE);
?>