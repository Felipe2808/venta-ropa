<?php
require_once __DIR__ . '/transacciones.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Si la sesión no tiene credenciales, usa los valores por defecto
$dbUser = $_SESSION['db_user'] ?? 'root';
$dbPass = $_SESSION['db_pass'] ?? '';

try {
    $pdo = new PDO('mysql:host=localhost;dbname=tienda_ropa;charset=utf8mb4', $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    die(json_encode(['error' => 'No hay conexión a la base de datos']));
}
