<?php
require_once '../db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$user_msg = $input['message'] ?? '';

if (empty($user_msg)) {
    echo json_encode(['error' => 'Empty message']);
    exit;
}

// 1. Fetch some product context to make the bot "smart" about our items
try {
    $stmt = $pdo->query("SELECT name, price, description FROM products LIMIT 5");
    $products = $stmt->fetchAll();
    $context = "You are the Fortress AI Assistant. You help users with product queries and general eCommerce help. 
    Current top products: " . json_encode($products);
} catch (PDOException $e) {
    $context = "You are the Fortress AI Assistant.";
}

// 2. Call OpenAI API
$apiKey = OPENAI_API_KEY;
if (empty($apiKey) || $apiKey === 'your_openai_key_here') {
    echo json_encode(['reply' => "I am currently in disconnected mode (API key missing). However, I can still help you with general site navigation!"]);
    exit;
}

$data = [
    'model' => 'gpt-3.5-turbo',
    'messages' => [
        ['role' => 'system', 'content' => $context],
        ['role' => 'user', 'content' => $user_msg]
    ],
    'max_tokens' => 200
];

$ch = curl_init('https://api.openai.com/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $apiKey
]);

$response = curl_exec($ch);
curl_close($ch);

$result = json_decode($response, true);
$reply = $result['choices'][0]['message']['content'] ?? "Protocol Error: Intelligence connection failed.";

echo json_encode(['reply' => $reply]);
