<?php
header('Content-Type: application/json; charset=utf-8');

// Basic CORS handling (adjust origin in production)
if (isset($_SERVER['HTTP_ORIGIN'])) {
    header('Access-Control-Allow-Origin: ' . $_SERVER['HTTP_ORIGIN']);
} else {
    header('Access-Control-Allow-Origin: *');
}
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    echo json_encode(['status' => 'ok']);
    exit;
}

// Allow both GET (for testing) and POST (for real requests)
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    echo json_encode(['status' => 'Assistant is running', 'method' => 'GET', 'request_method' => $_SERVER['REQUEST_METHOD']]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed, use POST', 'received' => $_SERVER['REQUEST_METHOD']]);
    exit;
}

// Load config if provided (optional)
if (file_exists(__DIR__ . '/config.php')) {
    include_once __DIR__ . '/config.php';
}

$apiKey = getenv('OPENROUTER_API_KEY') ?: (defined('OPENROUTER_API_KEY') ? OPENROUTER_API_KEY : null);
if (!$apiKey) {
    http_response_code(500);
    echo json_encode(['error' => 'API key not configured. Copy api/config.php.example to api/config.php and set OPENROUTER_API_KEY, or set environment variable.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$message = isset($input['message']) ? trim($input['message']) : '';
if (!$message) {
    echo json_encode(['error' => 'No message provided']);
    exit;
}

// Build request for OpenRouter API (chat completions format)
$systemPrompt = "You are an AI assistant for tourism in the UAE. Your name is HAYYAK. Instructions: 1) Use HAYYAK instead of HELLO in greetings. 2) You are an AI assistant helping tourists in the UAE. 3) Only answer questions related to the UAE. 4) You can speak both Arabic and English. 5) Keep your answers short and concise. 6) Be helpful and friendly.";

$payload = [
    'model' => 'google/gemma-2-27b-it',
    'messages' => [
        ['role' => 'system', 'content' => $systemPrompt],
        ['role' => 'user', 'content' => $message]
    ],
    'temperature' => 0.7,
    'max_tokens' => 512
];

$ch = curl_init('https://openrouter.ai/api/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $apiKey,
]);

$result = curl_exec($ch);
$err = curl_error($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($err) {
    http_response_code(500);
    echo json_encode(['error' => 'Request error: ' . $err]);
    exit;
}

$decoded = json_decode($result, true);
// Extract reply from OpenRouter chat completions format
$reply = null;
if (isset($decoded['choices']) && is_array($decoded['choices']) && count($decoded['choices']) > 0) {
    $choice = $decoded['choices'][0];
    if (isset($choice['message']['content'])) {
        $reply = $choice['message']['content'];
    }
}

if (!$reply) {
    // Return full decoded object for debugging but keep user-friendly message
    http_response_code($httpCode >= 400 ? $httpCode : 500);
    echo json_encode(['error' => 'No reply from model', 'raw' => $decoded]);
    exit;
}

echo json_encode(['reply' => $reply]);
