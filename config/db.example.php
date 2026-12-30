<?php
declare(strict_types=1);

// Credenciales locales XAMPP (en Hostinger reemplaza con los datos de hPanel)
$db_host    = 'localhost';
$db_name    = 'fundehuella_portal';
$db_user    = 'USUARIO_BD';
$db_pass    = 'CLAVE_BD';
$db_charset = 'utf8mb4';

// Ruta absoluta a los PDFs privados.
// En Hostinger, si subes "private_docs" un nivel arriba de public_html, cambia a:
// define('PRIVATE_SST_PATH', dirname(__DIR__, 2) . '/private_docs/sst/');
if (!defined('PRIVATE_SST_PATH')) {
    define('PRIVATE_SST_PATH', dirname(__DIR__) . '/private_docs/sst/');
}

$dsn = "mysql:host={$db_host};dbname={$db_name};charset={$db_charset}";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (PDOException $e) {
    error_log('Error de conexión BD Funde Huella: ' . $e->getMessage());
    http_response_code(500);
    exit('Error interno: no se pudo conectar con la base de datos.');
}