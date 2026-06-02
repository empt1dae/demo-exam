<?php
// config/db.php
// Простое подключение к MySQL через PDO (для XAMPP).

declare(strict_types=1);

$DB_HOST = '127.0.0.1';
$DB_PORT = '3307';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'conference_rf';
$DB_CHARSET = 'utf8mb4';

try {
    $dsn = "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset={$DB_CHARSET}";
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo 'Ошибка подключения к базе данных. Проверьте config/db.php и наличие БД.';
    exit;
}

function h(mixed $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

