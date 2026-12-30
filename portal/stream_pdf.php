<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/auth.php';

// Evitar acceso directo pegando la URL en la barra del navegador
$cabeceraVisor = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
if ($cabeceraVisor !== 'FundeHuellaViewer') {
    http_response_code(403);
    exit('Acceso directo no permitido. Abre el documento desde el visor oficial.');
}

$docId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($docId === false || $docId === null || $docId <= 0) {
    http_response_code(400);
    exit('Identificador de documento inválido.');
}

$stmt = $pdo->prepare(
    'SELECT id, grupo, archivo_pdf, es_publico, nivel_acceso
     FROM documentos_sst
     WHERE id = ? AND activo = 1
     LIMIT 1'
);
$stmt->execute([$docId]);
$doc = $stmt->fetch();

if (!$doc) {
    http_response_code(404);
    exit('Documento no encontrado.');
}

$usuario = ($doc['nivel_acceso'] !== 'publico') ? obtener_usuario_actual($pdo) : null;
if (!puede_ver_documento($doc, $usuario)) {
    if ($usuario === null) {
        http_response_code(401);
        exit('Debes iniciar sesión para ver este documento.');
    }
    http_response_code(403);
    exit('No tienes permisos para acceder a este documento.');
}

session_write_close();

$baseDir  = realpath(ruta_carpeta_documento((string) $doc['grupo']));
$nombre   = basename((string) $doc['archivo_pdf']);
$rutaReal = $baseDir !== false ? realpath($baseDir . DIRECTORY_SEPARATOR . $nombre) : false;

if (
    $baseDir === false
    || $rutaReal === false
    || strpos($rutaReal, $baseDir . DIRECTORY_SEPARATOR) !== 0
    || !is_file($rutaReal)
    || !is_readable($rutaReal)
) {
    http_response_code(404);
    exit('El archivo PDF aún no se encuentra cargado en la carpeta protegida.');
}

$peso = filesize($rutaReal);
if ($peso === false) {
    http_response_code(500);
    exit('No se pudo leer el tamaño del documento.');
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="documento-sg-sst.pdf"');
header('Content-Length: ' . $peso);
header('Accept-Ranges: none');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, no-cache, must-revalidate, private');
header('Pragma: no-cache');
header('Expires: 0');

readfile($rutaReal);
exit;