<?php
declare(strict_types=1);

function iniciar_sesion_segura(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $esHttps = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    );

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $esHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

iniciar_sesion_segura();

/**
 * Escapa cualquier salida en HTML para prevenir XSS.
 */
function e(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

/**
 * Protección CSRF para todos los formularios POST.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verificar_csrf(): bool
{
    $enviado = $_POST['csrf_token'] ?? '';
    return is_string($enviado)
        && isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $enviado);
}

/**
 * Convierte el cargo dejando únicamente la primera letra en mayúscula (soporta tildes y ñ).
 */
function normalizar_cargo(string $cargo): string
{
    $limpio = preg_replace('/\s+/', ' ', trim($cargo)) ?? '';
    if ($limpio === '') {
        return '';
    }
    $primera = mb_strtoupper(mb_substr($limpio, 0, 1, 'UTF-8'), 'UTF-8');
    $resto   = mb_strtolower(mb_substr($limpio, 1, null, 'UTF-8'), 'UTF-8');
    return $primera . $resto;
}

/**
 * Calcula la edad actual exacta a partir de YYYY-MM-DD.
 */
function calcular_edad(string $fechaNacimiento): int
{
    $nacimiento = new DateTimeImmutable($fechaNacimiento);
    $hoy        = new DateTimeImmutable('today');
    return $nacimiento->diff($hoy)->y;
}

/**
 * Cierra y destruye la sesión de forma limpia.
 */
function cerrar_sesion(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/**
 * Verifica el usuario activo directamente contra MySQL.
 * Si fue desactivado, rechazado o eliminado, cierra la sesión al instante.
 */
function obtener_usuario_actual(PDO $pdo): ?array
{
    if (empty($_SESSION['usuario_id'])) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT u.id, u.nombre_completo, u.cedula, u.centro_id, c.nombre AS centro_nombre,
                u.cargo, u.correo, u.rol, u.estado
         FROM usuarios u
         INNER JOIN centros c ON c.id = u.centro_id
         WHERE u.id = ?
         LIMIT 1'
    );
    $stmt->execute([(int) $_SESSION['usuario_id']]);
    $usuario = $stmt->fetch();

    if (!$usuario || in_array($usuario['estado'], ['inactivo', 'rechazado'], true)) {
        cerrar_sesion();
        return null;
    }

    return $usuario;
}

function es_aprobado(?array $usuario): bool
{
    return $usuario !== null && $usuario['estado'] === 'aprobado';
}

function puede_gestionar_panel(?array $usuario): bool
{
    return $usuario !== null
        && $usuario['estado'] === 'aprobado'
        && in_array($usuario['rol'], ['admin', 'talento_humano'], true);
}

function es_super_admin(?array $usuario): bool
{
    return $usuario !== null
        && $usuario['estado'] === 'aprobado'
        && $usuario['rol'] === 'admin';
}

function requerir_panel_admin(PDO $pdo): array
{
    $usuario = obtener_usuario_actual($pdo);
    if (!puede_gestionar_panel($usuario)) {
        header('Location: ../login.php?msg=acceso_restringido');
        exit;
    }
    return $usuario;
}

/**
 * Evalúa si el usuario actual (o visitante null) puede abrir un documento según nivel_acceso.
 */
function puede_ver_documento(array $doc, ?array $usuario): bool
{
    $nivel = (string) ($doc['nivel_acceso'] ?? (((int) ($doc['es_publico'] ?? 0) === 1) ? 'publico' : 'trabajador'));

    if ($nivel === 'publico') {
        return true;
    }

    if (!es_aprobado($usuario)) {
        return false;
    }

    if ($nivel === 'trabajador') {
        return in_array($usuario['rol'], ['trabajador', 'talento_humano', 'admin'], true);
    }

    if ($nivel === 'gestion') {
        return in_array($usuario['rol'], ['talento_humano', 'admin'], true);
    }

    return false;
}

/**
 * Devuelve la carpeta física protegida según el grupo del documento.
 */
function ruta_carpeta_documento(string $grupo): string
{
    return $grupo === 'ESAL' ? PRIVATE_ESAL_PATH : PRIVATE_SST_PATH;
}