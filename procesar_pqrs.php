<?php
declare(strict_types=1);

date_default_timezone_set('America/Bogota');

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/portal/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

// Filtro anti-spam (honeypot): responde éxito silencioso sin guardar basura
if (!empty($_POST['website_check'])) {
    $_SESSION['flash_pqrs'] = [
        'tipo'     => 'success',
        'texto'    => 'Hemos recibido tu solicitud correctamente.',
        'radicado' => '',
    ];
    header('Location: index.php#contacto');
    exit;
}

// Verificación CSRF
if (!verificar_csrf()) {
    $_SESSION['flash_pqrs'] = [
        'tipo'     => 'danger',
        'texto'    => 'La sesión del formulario expiró. Recarga la página e inténtalo de nuevo.',
        'radicado' => '',
    ];
    header('Location: index.php#contacto');
    exit;
}

// Cooldown de 30 segundos por sesión para evitar envíos duplicados
$ahora = time();
$ultimoEnvio = (int) ($_SESSION['pqrs_ultimo_envio'] ?? 0);
if ($ultimoEnvio > 0 && ($ahora - $ultimoEnvio) < 30) {
    $restante = 30 - ($ahora - $ultimoEnvio);
    $_SESSION['flash_pqrs'] = [
        'tipo'     => 'warning',
        'texto'    => "Ya recibimos una solicitud reciente. Espera {$restante} segundos antes de enviar otra.",
        'radicado' => '',
    ];
    header('Location: index.php#contacto');
    exit;
}

$tiposValidos = ['Petición', 'Queja', 'Reclamo', 'Sugerencia', 'Felicitación'];

$nombre      = preg_replace('/\s+/', ' ', trim((string) ($_POST['nombre'] ?? ''))) ?? '';
$telefono    = preg_replace('/\s+/', ' ', trim((string) ($_POST['telefono'] ?? ''))) ?? '';
$entidad     = preg_replace('/\s+/', ' ', trim((string) ($_POST['entidad'] ?? ''))) ?? '';
$email       = strtolower(trim((string) ($_POST['email'] ?? '')));
$tipo        = trim((string) ($_POST['tipo_pqrs'] ?? 'Petición'));
$mensaje     = trim((string) ($_POST['mensaje'] ?? ''));
$aceptaDatos = isset($_POST['acepta_datos']) && $_POST['acepta_datos'] === '1';

$old = [
    'nombre'       => $nombre,
    'telefono'     => $telefono,
    'entidad'      => $entidad,
    'email'        => $email,
    'tipo_pqrs'    => in_array($tipo, $tiposValidos, true) ? $tipo : 'Petición',
    'mensaje'      => $mensaje,
    'acepta_datos' => $aceptaDatos,
];

$errores = [];
$telDigitos = preg_replace('/\D/', '', $telefono) ?? '';

if (mb_strlen($nombre, 'UTF-8') < 3 || mb_strlen($nombre, 'UTF-8') > 120) {
    $errores[] = 'Ingresa tu nombre completo (mínimo 3 caracteres).';
}
if (strlen($telDigitos) < 7 || strlen($telDigitos) > 15 || mb_strlen($telefono, 'UTF-8') > 25) {
    $errores[] = 'Ingresa un teléfono o celular válido (entre 7 y 15 dígitos).';
}
if (mb_strlen($entidad, 'UTF-8') > 120) {
    $errores[] = 'El campo de institución/empresa no puede superar 120 caracteres.';
}
if (!in_array($tipo, $tiposValidos, true)) {
    $errores[] = 'Selecciona un tipo de solicitud válido.';
}
if ($email === '' || mb_strlen($email, 'UTF-8') > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errores[] = 'Ingresa un correo electrónico válido.';
}
if (mb_strlen($mensaje, 'UTF-8') < 10 || mb_strlen($mensaje, 'UTF-8') > 3000) {
    $errores[] = 'Describe tu solicitud (entre 10 y 3.000 caracteres).';
}
if (!$aceptaDatos) {
    $errores[] = 'Debes autorizar el tratamiento de datos personales para radicar la PQRS.';
}

if (!empty($errores)) {
    $_SESSION['old_pqrs']   = $old;
    $_SESSION['flash_pqrs'] = [
        'tipo'     => 'danger',
        'texto'    => implode(' ', $errores),
        'radicado' => '',
    ];
    header('Location: index.php#contacto');
    exit;
}

$ipOrigen = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

// 1. Guardar en MySQL y asignar radicado único consecutivo
try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        "INSERT INTO pqrs
         (tipo, nombre, telefono, entidad, email, mensaje, estado, email_enviado, ip_origen, acepta_datos_at)
         VALUES (?, ?, ?, ?, ?, ?, 'nueva', 0, ?, NOW())"
    );
    $stmt->execute([
        $tipo,
        $nombre,
        $telefono,
        $entidad !== '' ? $entidad : null,
        $email,
        $mensaje,
        $ipOrigen !== '' ? $ipOrigen : null,
    ]);

    $pqrsId   = (int) $pdo->lastInsertId();
    $radicado = sprintf('PQRS-%s-%04d', date('Y'), $pqrsId);

    $stmtRad = $pdo->prepare('UPDATE pqrs SET radicado = ? WHERE id = ?');
    $stmtRad->execute([$radicado, $pqrsId]);

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Error al guardar PQRS en BD: ' . $e->getMessage());
    $_SESSION['old_pqrs']   = $old;
    $_SESSION['flash_pqrs'] = [
        'tipo'     => 'danger',
        'texto'    => 'Ocurrió un error al radicar tu solicitud. Por favor intenta de nuevo en unos minutos.',
        'radicado' => '',
    ];
    header('Location: index.php#contacto');
    exit;
}

// 2. Intentar notificación por correo (si falla en XAMPP o por filtro, el registro ya está seguro en MySQL)
$destinatario = 'info.fundehuellaboyaca@gmail.com';
$emailHeader  = str_replace(["\r", "\n"], '', $email);
$asuntoTexto  = "[{$radicado}] Nueva {$tipo} Web - {$nombre}";
$asuntoMime   = '=?UTF-8?B?' . base64_encode($asuntoTexto) . '?=';

$cuerpo  = "Se ha radicado una nueva PQRS en el portal web de Fundación Huella Para El Futuro:\n\n";
$cuerpo .= "Radicado: {$radicado}\n";
$cuerpo .= "Fecha: " . date('d/m/Y H:i:s') . "\n";
$cuerpo .= "Tipo de solicitud: {$tipo}\n";
$cuerpo .= "Nombre completo: {$nombre}\n";
$cuerpo .= "Teléfono / Celular: {$telefono}\n";
$cuerpo .= "Institución / Empresa: " . ($entidad !== '' ? $entidad : 'Persona natural') . "\n";
$cuerpo .= "Correo electrónico: {$email}\n\n";
$cuerpo .= "Mensaje o detalle:\n{$mensaje}\n\n";
$cuerpo .= "---\nPuedes gestionar esta solicitud desde el Panel Administrativo (sección PQRS).\n";

$headers  = "From: Portal Web Funde Huella <no-reply@fundehuellaboyaca.org>\r\n";
$headers .= "Reply-To: {$emailHeader}\r\n";
$headers .= "MIME-Version: 1.0\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

$enviado = @mail($destinatario, $asuntoMime, $cuerpo, $headers);
if ($enviado) {
    try {
        $pdo->prepare('UPDATE pqrs SET email_enviado = 1 WHERE id = ?')->execute([$pqrsId]);
    } catch (PDOException $e) {
        error_log('Error al actualizar email_enviado de PQRS: ' . $e->getMessage());
    }
}

$_SESSION['pqrs_ultimo_envio'] = $ahora;
unset($_SESSION['old_pqrs']);

$_SESSION['flash_pqrs'] = [
    'tipo'     => 'success',
    'texto'    => 'Tu solicitud quedó registrada correctamente en nuestro sistema. Guarda tu número de radicado para consultar su estado.',
    'radicado' => $radicado,
];

header('Location: index.php#contacto');
exit;