<?php
declare(strict_types=1);

// Copia este archivo como database.php y coloca tus credenciales locales.
$host = '127.0.0.1';
$db   = 'cervetec';
$user = 'root';
$pass = '0110';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$db};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok' => false,
        'error' => 'No fue posible conectar con MySQL. Revisa config/database.php y que MySQL esté iniciado.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}
