<?php
require_once __DIR__ . '/transacciones.php';

// La tienda opera en horario de México; las fechas se muestran y registran así.
date_default_timezone_set('America/Mexico_City');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si la sesión no tiene credenciales, usa los valores por defecto
$dbUser = $_SESSION['db_user'] ?? 'root';
$dbPass = $_SESSION['db_pass'] ?? '';
$dbHost = $_SESSION['db_host'] ?? 'localhost';

try {
    $pdo = new PDO("mysql:host=$dbHost;dbname=tienda_ropa;charset=utf8mb4", $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    // La columna `fecha` es TIMESTAMP: se muestra en la hora local de la tienda.
    $zona = new DateTimeZone('America/Mexico_City');
    $pdo->exec("SET time_zone = '" . (new DateTimeImmutable('now', $zona))->format('P') . "'");
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode(['error' => 'No hay conexión a la base de datos']));
}
