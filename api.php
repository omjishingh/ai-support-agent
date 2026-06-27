<?php

declare(strict_types=1);

session_start();

$config = require __DIR__ . '/config.php';
require_once __DIR__ . '/lib/AiAgent.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input) || empty($input['messages']) || !is_array($input['messages'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Messages required']);
    exit;
}

// Logged-in PlasticShark user (jab site se embed karo)
$sessionUserId = null;
if (!empty($_SESSION['user_id'])) {
    $sessionUserId = (int) $_SESSION['user_id'];
} elseif (!empty($input['user_id'])) {
    $sessionUserId = (int) $input['user_id'];
}

$agent = new AiAgent($config);
$result = $agent->chat($input['messages'], $sessionUserId);

if (isset($result['error'])) {
    http_response_code(502);
    echo json_encode(['error' => $result['error']]);
    exit;
}

echo json_encode([
    'choices' => [[
        'message' => [
            'role' => 'assistant',
            'content' => $result['content'] ?? '',
        ],
    ]],
    'model' => $result['model'] ?? $config['model'],
    'usage' => $result['usage'] ?? null,
]);
