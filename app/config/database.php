<?php
declare(strict_types=1);

$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = getenv('DB_PORT') ?: '3306';
$database = getenv('DB_NAME') ?: 'quan_ly_thuc_tap';
$username = getenv('DB_USERNAME');
$password = getenv('DB_PASSWORD');

if ($username === false || trim($username) === '') {
    throw new InvalidArgumentException('Thiếu biến môi trường DB_USERNAME.');
}

if ($password === false) {
    $password = '';
}

if (filter_var($port, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]) === false) {
    throw new InvalidArgumentException('DB_PORT không hợp lệ.');
}

$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $database);

return new PDO($dsn, $username, $password, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
]);
