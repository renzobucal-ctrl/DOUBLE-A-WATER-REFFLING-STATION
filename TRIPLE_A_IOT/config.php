<?php

function getDB(): PDO {
    $host = getenv('DB_HOST') ?: ($_SERVER['DB_HOST'] ?? '127.0.0.1');
    $port = getenv('DB_PORT') ?: ($_SERVER['DB_PORT'] ?? '3306');
    $db   = getenv('DB_NAME') ?: ($_SERVER['DB_NAME'] ?? 'triple_a_water_iot');
    $user = getenv('DB_USER') ?: ($_SERVER['DB_USER'] ?? 'root');
    $pass = getenv('DB_PASS');
    if ($pass === false) {
        $pass = $_SERVER['DB_PASS'] ?? '';
    }

    if (filter_var($host, FILTER_VALIDATE_IP) && $host === '127.0.0.1'
        && !in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true)) {
        throw new RuntimeException('Production database configuration is missing. Set DB_HOST, DB_NAME, DB_USER, and DB_PASS.');
    }

    $dsn  = "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4";
    return new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

function getJsonInput(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0]));

    if ($contentType === 'application/json') {
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Request body must be valid JSON.']);
            exit;
        }
        return $data;
    }

    return is_array($data) ? $data : $_POST;
}
