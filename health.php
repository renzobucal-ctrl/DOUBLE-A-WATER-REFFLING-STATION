<?php
header('Content-Type: application/json; charset=utf-8');

$result = [
    'success' => true,
    'php' => PHP_VERSION,
];

try {
    require_once __DIR__ . '/TRIPLE_A_IOT/config.php';
    $pdo = getDB();
    $pdo->query('SELECT 1');
    $result['database'] = 'connected';
} catch (Throwable $error) {
    http_response_code(503);
    $result['success'] = false;
    $result['database'] = 'unavailable';
}

echo json_encode($result);
