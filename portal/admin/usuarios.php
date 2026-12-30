<?php
declare(strict_types=1);

date_default_timezone_set('America/Bogota');

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__) . '/auth.php';

$actual     = requerir_panel_admin($pdo);
$esAdminSup = es_super_admin($actual);

$centros = $pdo->query('SELECT id, nombre FROM centros ORDER BY id ASC')->fetchAll();

// Mensajes flash (patrón Post-Redirect-Get)
$flash = $_SESSION['admin_flash'] ?? null;
unset($_SESSION['admin_flash']);

function redirigir_con_flash(string $tipo, string $texto, array $filtros = []): void
{
    $_SESSION['admin_flash'] = ['tipo' => $tipo, 'texto' => $texto];
    $query = http_build_query(array_filter($filtros, static fn($v) => $v !== '' && $v !== 0));
    header('Location: usuarios.php' . ($query !== '' ? '?' . $query : ''));
    exit;
}

// Procesamiento de acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $filtrosRetorno = [
        'estado' => trim((string) ($_POST['ret_estado'] ?? '')),
        'centro' => (int) ($_POST['ret_centro'] ?? 0),
        'q'      => trim((string) ($_POST['ret_q'] ?? '')),
    ];

    if (!verificar_csrf()) {
        redirigir_con_flash('danger', 'Token de seguridad inválido. Recarga la página e inténtalo de nuevo.', $filtrosRetorno);
    }

    $accion   = trim((string) ($_POST['accion'] ?? ''));
    $targetId = (int) ($_POST['usuario_id'] ?? 0);
    $obs      = trim((string) ($_POST['observacion'] ?? ''));
    if (mb_strlen($obs, 'UTF-8') > 255) {
        $obs = mb_substr($obs, 0, 255, 'UTF-8');
    }

    if ($targetId <= 0) {
        redirigir_con_flash('danger', 'Usuario inválido.', $filtrosRetorno);
    }

    $stmtTarget = $pdo->prepare('SELECT id, nombre_completo, rol, estado FROM usuarios WHERE id = ? LIMIT 1');
    $stmtTarget->execute([$targetId]);
    $target = $stmtTarget->fetch();

    if (!$target) {
        redirigir_con_flash('danger', 'El usuario no existe.', $filtrosRetorno);
    }

    // Reglas de protección de jerarquía
    if ($targetId === (int) $actual['id']) {
        redirigir_con_flash('warning', 'Por seguridad, no puedes modificar tu propia cuenta desde este panel.', $filtrosRetorno);
    }
    if ($target['rol'] === 'admin') {
        redirigir_con_flash('warning', 'Las cuentas de Administrador están protegidas y no se modifican desde este panel.', $filtrosRetorno);
    }
    if (!$esAdminSup && $target['rol'] !== 'trabajador') {
        redirigir_con_flash('danger', 'No tienes permisos para modificar cuentas de Talento Humano.', $filtrosRetorno);
    }

    try {
        switch ($accion) {
            case 'aprobar':
            case 'reactivar':
                $stmt = $pdo->prepare(
                    "UPDATE usuarios
                     SET estado = 'aprobado',
                         aprobado_por = ?,
                         aprobado_at = NOW(),
                         observacion_admin = ?
                     WHERE id = ?"
                );
                $stmt->execute([(int) $actual['id'], $obs !== '' ? $obs : null, $targetId]);
                $verbo = $accion === 'reactivar' ? 'reactivada' : 'aprobada';
                redirigir_con_flash('success', "Cuenta de {$target['nombre_completo']} {$verbo} correctamente.", $filtrosRetorno);

            case 'rechazar':
                $stmt = $pdo->prepare(
                    "UPDATE usuarios
                     SET estado = 'rechazado',
                         aprobado_por = ?,
                         aprobado_at = NOW(),
                         observacion_admin = ?
                     WHERE id = ?"
                );
                $stmt->execute([(int) $actual['id'], $obs !== '' ? $obs : null, $targetId]);
                redirigir_con_flash('success', "Solicitud de {$target['nombre_completo']} rechazada.", $filtrosRetorno);

            case 'inactivar':
                $stmt = $pdo->prepare(
                    "UPDATE usuarios
                     SET estado = 'inactivo',
                         aprobado_por = ?,
                         aprobado_at = NOW(),
                         observacion_admin = ?
                     WHERE id = ?"
                );
                $stmt->execute([(int) $actual['id'], $obs !== '' ? $obs : null, $targetId]);
                redirigir_con_flash('success', "Cuenta de {$target['nombre_completo']} desactivada. Perdió acceso de inmediato.", $filtrosRetorno);

            case 'cambiar_rol':
                if (!$esAdminSup) {
                    redirigir_con_flash('danger', 'Solo el Administrador puede cambiar roles.', $filtrosRetorno);
                }
                $nuevoRol = trim((string) ($_POST['nuevo_rol'] ?? ''));
                if (!in_array($nuevoRol, ['trabajador', 'talento_humano'], true)) {
                    redirigir_con_flash('danger', 'Rol solicitado no válido.', $filtrosRetorno);
                }
                // Si se promueve a talento_humano alguien pendiente, se aprueba automáticamente
                if ($nuevoRol === 'talento_humano' && $target['estado'] === 'pendiente') {
                    $stmt = $pdo->prepare(
                        "UPDATE usuarios
                         SET rol = ?, estado = 'aprobado', aprobado_por = ?, aprobado_at = NOW()
                         WHERE id = ?"
                    );
                    $stmt->execute([$nuevoRol, (int) $actual['id'], $targetId]);
                } else {
                    $stmt = $pdo->prepare('UPDATE usuarios SET rol = ? WHERE id = ?');
                    $stmt->execute([$nuevoRol, $targetId]);
                }
                $rolTexto = $nuevoRol === 'talento_humano' ? 'Talento Humano' : 'Trabajador';
                redirigir_con_flash('success', "Rol de {$target['nombre_completo']} actualizado a {$rolTexto}.", $filtrosRetorno);

            case 'reset_password':
                $nuevaPass = (string) ($_POST['nueva_password'] ?? '');
                if (strlen($nuevaPass) < 8) {
                    redirigir_con_flash('danger', 'La nueva contraseña debe tener mínimo 8 caracteres.', $filtrosRetorno);
                }
                $stmt = $pdo->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?');
                $stmt->execute([password_hash($nuevaPass, PASSWORD_DEFAULT), $targetId]);
                redirigir_con_flash('success', "Contraseña actualizada para {$target['nombre_completo']}. Indícale que la use para ingresar.", $filtrosRetorno);

            default:
                redirigir_con_flash('danger', 'Acción no reconocida.', $filtrosRetorno);
        }
    } catch (PDOException $e) {
        error_log('Error admin usuarios Funde Huella: ' . $e->getMessage());
        redirigir_con_flash('danger', 'Ocurrió un error al actualizar la cuenta.', $filtrosRetorno);
    }
}

// Conteos globales para tarjetas KPI
$conteos = [
    'pendiente' => 0,
    'aprobado'  => 0,
    'rechazado' => 0,
    'inactivo'  => 0,
];
foreach ($pdo->query('SELECT estado, COUNT(*) AS total FROM usuarios GROUP BY estado')->fetchAll() as $fila) {
    if (isset($conteos[$fila['estado']])) {
        $conteos[$fila['estado']] = (int) $fila['total'];
    }
}
$totalUsuarios = array_sum($conteos);

// Filtros GET
$estadosPermitidos = ['pendiente', 'aprobado', 'rechazado', 'inactivo', 'todos'];
$filtroEstado      = trim((string) ($_GET['estado'] ?? 'todos'));
if (!in_array($filtroEstado, $estadosPermitidos, true)) {
    $filtroEstado = 'todos';
}
$filtroCentro = (int) ($_GET['centro'] ?? 0);
$filtroQ      = trim((string) ($_GET['q'] ?? ''));

$condiciones = [];
$params      = [];

if ($filtroEstado !== 'todos') {
    $condiciones[] = 'u.estado = ?';
    $params[]      = $filtroEstado;
}
if ($filtroCentro > 0) {
    $condiciones[] = 'u.centro_id = ?';
    $params[]      = $filtroCentro;
}
if ($filtroQ !== '') {
    $like          = '%' . $filtroQ . '%';
    $condiciones[] = '(u.nombre_completo LIKE ? OR u.cedula LIKE ? OR u.correo LIKE ? OR u.cargo LIKE ?)';
    $params[]      = $like;
    $params[]      = $like;
    $params[]      = $like;
    $params[]      = $like;
}

$whereSql = !empty($condiciones) ? 'WHERE ' . implode(' AND ', $condiciones) : '';

$sql = "SELECT u.id, u.nombre_completo, u.fecha_nacimiento, u.cedula, u.cargo, u.correo, u.telefono,
               u.rol, u.estado, u.observacion_admin, u.aprobado_at, u.created_at,
               c.nombre AS centro_nombre,
               ap.nombre_completo AS aprobador_nombre
        FROM usuarios u
        INNER JOIN centros c ON c.id = u.centro_id
        LEFT JOIN usuarios ap ON ap.id = u.aprobado_por
        {$whereSql}
        ORDER BY FIELD(u.estado, 'pendiente', 'aprobado', 'inactivo', 'rechazado'),
                 FIELD(u.rol, 'admin', 'talento_humano', 'trabajador'),
                 u.created_at DESC";

$stmtLista = $pdo->prepare($sql);
$stmtLista->execute($params);
$usuarios = $stmtLista->fetchAll();

$rolesBadge = [
    'admin'          => ['Administrador', 'bg-primary'],
    'talento_humano' => ['Talento Humano', 'bg-success'],
    'trabajador'     => ['Trabajador', 'bg-secondary'],
];
$estadosBadge = [
    'pendiente' => ['Pendiente', 'bg-warning text-dark'],
    'aprobado'  => ['Aprobado', 'bg-success'],
    'rechazado' => ['Rechazado', 'bg-danger'],
    'inactivo'  => ['Inactivo', 'bg-dark'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel de Usuarios - Funde Huella</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    :root {
      --fh-dark: #1e293b;
      --fh-teal: #178582;
      --fh-gold: #eab308;
    }
    body {
      background-color: #eef5f7;
      min-height: 100vh;
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
    }
    .portal-header {
      background: linear-gradient(135deg, var(--fh-dark) 0%, #0f172a 100%);
      border-bottom: 4px solid var(--fh-gold);
    }
    .kpi-card {
      border: none;
      border-radius: 16px;
      box-shadow: 0 6px 20px rgba(15, 23, 42, 0.06);
      text-decoration: none;
      color: inherit;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .kpi-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 12px 26px rgba(15, 23, 42, 0.12);
    }
    .table-card {
      border: none;
      border-radius: 18px;
      box-shadow: 0 10px 30px rgba(15, 23, 42, 0.07);
      overflow: hidden;
    }
    .btn-fh-teal {
      background-color: var(--fh-teal);
      color: #ffffff;
      border: none;
      font-weight: 600;
    }
    .btn-fh-teal:hover {
      background-color: #126b68;
      color: #ffffff;
    }
  </style>
</head>
<body>
  <header class="portal-header py-3 mb-4">
    <div class="container-fluid px-lg-5 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div class="d-flex align-items-center gap-3">
        <a href="../../index.php" class="d-inline-flex align-items-center bg-white px-3 py-1 rounded-3 text-decoration-none">
          <img src="../../img/newlogofundehuella.jpg" alt="Logo Funde Huella" style="height: 48px; width: auto;">
        </a>
        <div class="d-flex flex-wrap gap-2">
          <a href="usuarios.php" class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold text-dark">
            <i class="bi bi-people-fill me-1"></i>Usuarios
          </a>
          <a href="auditoria.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
            <i class="bi bi-clipboard2-check-fill me-1"></i>Auditoría SG-SST
          </a>
          <a href="../documentos.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i>Documentos
          </a>
          <a href="pqrs.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
            <i class="bi bi-chat-left-text-fill me-1"></i>PQRS
          </a>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2">
        <a href="../mi_cuenta.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Mi cuenta</a>
        <form method="POST" action="../logout.php" class="m-0">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3">
            <i class="bi bi-box-arrow-right me-1"></i>Salir
          </button>
        </form>
      </div>
    </div>
  </header>

  <main class="container-fluid px-lg-5 pb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <div>
        <h1 class="h3 fw-bold mb-1" style="color: var(--fh-dark);">Panel de aprobación y control de personal</h1>
        <p class="text-secondary small mb-0">
          Sesión de <strong><?= e($actual['nombre_completo']) ?></strong>
          (<?= e($esAdminSup ? 'Administrador' : 'Talento Humano') ?>).
          <?php if ($esAdminSup): ?>
            Puedes gestionar trabajadores y roles de Talento Humano.
          <?php else: ?>
            Puedes aprobar, rechazar, desactivar o restablecer claves de trabajadores.
          <?php endif; ?>
        </p>
      </div>
    </div>

    <?php if (is_array($flash)): ?>
      <div class="alert alert-<?= e($flash['tipo']) ?> alert-dismissible fade show rounded-3 shadow-sm" role="alert">
        <?= e($flash['texto']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    <?php endif; ?>

    <!-- Tarjetas resumen clicables -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3">
        <a href="usuarios.php?estado=pendiente" class="card kpi-card p-3 bg-white border-start border-warning border-4 d-block">
          <small class="text-muted fw-semibold text-uppercase">Pendientes</small>
          <div class="fs-2 fw-bold text-warning"><?= $conteos['pendiente'] ?></div>
          <small class="text-secondary">Por revisar y aprobar</small>
        </a>
      </div>
      <div class="col-6 col-lg-3">
        <a href="usuarios.php?estado=aprobado" class="card kpi-card p-3 bg-white border-start border-success border-4 d-block">
          <small class="text-muted fw-semibold text-uppercase">Aprobados</small>
          <div class="fs-2 fw-bold text-success"><?= $conteos['aprobado'] ?></div>
          <small class="text-secondary">Con acceso activo</small>
        </a>
      </div>
      <div class="col-6 col-lg-3">
        <a href="usuarios.php?estado=inactivo" class="card kpi-card p-3 bg-white border-start border-dark border-4 d-block">
          <small class="text-muted fw-semibold text-uppercase">Inactivos</small>
          <div class="fs-2 fw-bold text-dark"><?= $conteos['inactivo'] ?></div>
          <small class="text-secondary">Acceso suspendido</small>
        </a>
      </div>
      <div class="col-6 col-lg-3">
        <a href="usuarios.php?estado=todos" class="card kpi-card p-3 bg-white border-start border-primary border-4 d-block">
          <small class="text-muted fw-semibold text-uppercase">Total registrados</small>
          <div class="fs-2 fw-bold text-primary"><?= $totalUsuarios ?></div>
          <small class="text-secondary">Rechazados: <?= $conteos['rechazado'] ?></small>
        </a>
      </div>
    </div>

    <!-- Barra de filtros -->
    <div class="bg-white rounded-4 shadow-sm p-3 mb-4">
      <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
          <label for="q" class="form-label small fw-semibold mb-1">Buscar trabajador</label>
          <input type="search" id="q" name="q" class="form-control"
                 value="<?= e($filtroQ) ?>" placeholder="Nombre, cédula, correo o cargo...">
        </div>
        <div class="col-6 col-md-3">
          <label for="estado" class="form-label small fw-semibold mb-1">Estado</label>
          <select id="estado" name="estado" class="form-select">
            <option value="todos" <?= $filtroEstado === 'todos' ? 'selected' : '' ?>>Todos</option>
            <option value="pendiente" <?= $filtroEstado === 'pendiente' ? 'selected' : '' ?>>Pendientes</option>
            <option value="aprobado" <?= $filtroEstado === 'aprobado' ? 'selected' : '' ?>>Aprobados</option>
            <option value="inactivo" <?= $filtroEstado === 'inactivo' ? 'selected' : '' ?>>Inactivos</option>
            <option value="rechazado" <?= $filtroEstado === 'rechazado' ? 'selected' : '' ?>>Rechazados</option>
          </select>
        </div>
        <div class="col-6 col-md-3">
          <label for="centro" class="form-label small fw-semibold mb-1">Centro / Sede</label>
          <select id="centro" name="centro" class="form-select">
            <option value="0">Todas las sedes</option>
            <?php foreach ($centros as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= $filtroCentro === (int) $c['id'] ? 'selected' : '' ?>>
                <?= e($c['nombre']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
          <button type="submit" class="btn btn-fh-teal flex-grow-1">Filtrar</button>
          <a href="usuarios.php" class="btn btn-outline-secondary" title="Limpiar filtros">
            <i class="bi bi-arrow-counterclockwise"></i>
          </a>
        </div>
      </form>
    </div>

    <!-- Tabla de usuarios -->
    <div class="card table-card bg-white">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>Trabajador</th>
              <th>Cédula / Sede / Cargo</th>
              <th>Rol</th>
              <th>Estado y trazabilidad</th>
              <th class="text-end" style="min-width: 260px;">Acciones</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($usuarios)): ?>
              <tr>
                <td colspan="5" class="text-center py-5 text-secondary">
                  <i class="bi bi-inbox fs-2 d-block mb-2 text-muted"></i>
                  No se encontraron usuarios con esos filtros.
                </td>
              </tr>
            <?php else: ?>
              <?php foreach ($usuarios as $u): ?>
                <?php
                  $uid      = (int) $u['id'];
                  $edadTxt  = calcular_edad((string) $u['fecha_nacimiento']) . ' años';
                  [$rolTxt, $rolCls]       = $rolesBadge[$u['rol']] ?? ['Trabajador', 'bg-secondary'];
                  [$estadoTxt, $estadoCls] = $estadosBadge[$u['estado']] ?? [ucfirst($u['estado']), 'bg-secondary'];

                  $esProtegido = ($uid === (int) $actual['id'])
                      || ($u['rol'] === 'admin')
                      || (!$esAdminSup && $u['rol'] !== 'trabajador');
                ?>
                <tr>
                  <td>
                    <div class="fw-bold text-dark"><?= e($u['nombre_completo']) ?></div>
                    <div class="small text-secondary"><?= e($u['correo']) ?></div>
                    <div class="small text-muted">
                      <?= e($edadTxt) ?>
                      <?php if (!empty($u['telefono'])): ?>
                        &middot; <i class="bi bi-whatsapp text-success"></i> <?= e($u['telefono']) ?>
                      <?php endif; ?>
                    </div>
                  </td>
                  <td>
                    <div class="small fw-semibold">CC <?= e($u['cedula']) ?></div>
                    <div class="small text-secondary"><?= e($u['centro_nombre']) ?></div>
                    <div class="small text-dark"><?= e($u['cargo']) ?></div>
                  </td>
                  <td>
                    <span class="badge <?= e($rolCls) ?> rounded-pill px-3 py-2"><?= e($rolTxt) ?></span>
                  </td>
                  <td>
                    <span class="badge <?= e($estadoCls) ?> rounded-pill px-3 py-1 mb-1"><?= e($estadoTxt) ?></span>
                    <div class="small text-muted">
                      Registro: <?= e(date('d/m/Y', strtotime((string) $u['created_at']))) ?>
                    </div>
                    <?php if (!empty($u['aprobado_at'])): ?>
                      <div class="small text-secondary">
                        Gestión: <?= e(date('d/m/Y H:i', strtotime((string) $u['aprobado_at']))) ?>
                        <?php if (!empty($u['aprobador_nombre'])): ?>
                          <br>por <strong><?= e($u['aprobador_nombre']) ?></strong>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>
                    <?php if (!empty($u['observacion_admin'])): ?>
                      <div class="small text-danger fst-italic mt-1">
                        Nota: <?= e($u['observacion_admin']) ?>
                      </div>
                    <?php endif; ?>
                  </td>
                  <td class="text-end">
                    <?php if ($esProtegido): ?>
                      <span class="badge bg-light text-muted border px-3 py-2">
                        <i class="bi bi-shield-check me-1"></i>
                        <?= $uid === (int) $actual['id'] ? 'Tu cuenta' : 'Protegido' ?>
                      </span>
                    <?php else: ?>
                      <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                        <?php if ($u['estado'] === 'pendiente'): ?>
                          <!-- Aprobar directo en 1 clic -->
                          <form method="POST" class="d-inline m-0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="accion" value="aprobar">
                            <input type="hidden" name="usuario_id" value="<?= $uid ?>">
                            <input type="hidden" name="ret_estado" value="<?= e($filtroEstado) ?>">
                            <input type="hidden" name="ret_centro" value="<?= (int) $filtroCentro ?>">
                            <input type="hidden" name="ret_q" value="<?= e($filtroQ) ?>">
                            <button type="submit" class="btn btn-sm btn-success rounded-pill px-3" title="Aprobar cuenta">
                              <i class="bi bi-check-lg me-1"></i>Aprobar
                            </button>
                          </form>
                          <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3"
                                  data-bs-toggle="modal" data-bs-target="#modalEstado"
                                  data-id="<?= $uid ?>"
                                  data-nombre="<?= e($u['nombre_completo']) ?>"
                                  data-accion="rechazar"
                                  data-titulo="Rechazar solicitud"
                                  data-boton="Rechazar cuenta"
                                  data-btnclase="btn-danger">
                            <i class="bi bi-x-lg"></i> Rechazar
                          </button>
                        <?php elseif ($u['estado'] === 'aprobado'): ?>
                          <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3"
                                  data-bs-toggle="modal" data-bs-target="#modalEstado"
                                  data-id="<?= $uid ?>"
                                  data-nombre="<?= e($u['nombre_completo']) ?>"
                                  data-accion="inactivar"
                                  data-titulo="Desactivar cuenta"
                                  data-boton="Desactivar acceso"
                                  data-btnclase="btn-dark">
                            <i class="bi bi-person-slash me-1"></i>Inactivar
                          </button>
                        <?php else: ?>
                          <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3"
                                  data-bs-toggle="modal" data-bs-target="#modalEstado"
                                  data-id="<?= $uid ?>"
                                  data-nombre="<?= e($u['nombre_completo']) ?>"
                                  data-accion="reactivar"
                                  data-titulo="Reactivar cuenta"
                                  data-boton="Reactivar acceso"
                                  data-btnclase="btn-success">
                            <i class="bi bi-arrow-repeat me-1"></i>Reactivar
                          </button>
                        <?php endif; ?>

                        <!-- Restablecer contraseña -->
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill"
                                title="Restablecer contraseña"
                                data-bs-toggle="modal" data-bs-target="#modalPassword"
                                data-id="<?= $uid ?>"
                                data-nombre="<?= e($u['nombre_completo']) ?>">
                          <i class="bi bi-key-fill"></i>
                        </button>

                        <!-- Cambio de rol (solo Admin) -->
                        <?php if ($esAdminSup): ?>
                          <?php $nuevoRol = $u['rol'] === 'talento_humano' ? 'trabajador' : 'talento_humano'; ?>
                          <form method="POST" class="d-inline m-0"
                                onsubmit="return confirm('¿Cambiar el rol de <?= e($u['nombre_completo']) ?>?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="accion" value="cambiar_rol">
                            <input type="hidden" name="usuario_id" value="<?= $uid ?>">
                            <input type="hidden" name="nuevo_rol" value="<?= e($nuevoRol) ?>">
                            <input type="hidden" name="ret_estado" value="<?= e($filtroEstado) ?>">
                            <input type="hidden" name="ret_centro" value="<?= (int) $filtroCentro ?>">
                            <input type="hidden" name="ret_q" value="<?= e($filtroQ) ?>">
                            <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill"
                                    title="<?= $nuevoRol === 'talento_humano' ? 'Asignar rol Talento Humano' : 'Pasar a rol Trabajador' ?>">
                              <i class="bi <?= $nuevoRol === 'talento_humano' ? 'bi-person-up' : 'bi-person-down' ?>"></i>
                            </button>
                          </form>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <!-- Modal compartido: Rechazar / Inactivar / Reactivar -->
  <div class="modal fade" id="modalEstado" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form method="POST" class="modal-content rounded-4 border-0 shadow">
        <?= csrf_field() ?>
        <input type="hidden" name="usuario_id" id="meUsuarioId">
        <input type="hidden" name="accion" id="meAccion">
        <input type="hidden" name="ret_estado" value="<?= e($filtroEstado) ?>">
        <input type="hidden" name="ret_centro" value="<?= (int) $filtroCentro ?>">
        <input type="hidden" name="ret_q" value="<?= e($filtroQ) ?>">

        <div class="modal-header">
          <h2 class="modal-title h6 fw-bold" id="meTitulo">Actualizar cuenta</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <p class="small text-secondary mb-3">
            Usuario: <strong class="text-dark" id="meNombre"></strong>
          </p>
          <label for="meObs" class="form-label small fw-semibold">Observación interna <span class="text-muted fw-normal">(opcional)</span></label>
          <textarea name="observacion" id="meObs" rows="3" maxlength="255" class="form-control"
                    placeholder="Ej. Finalización de contrato, reingreso confirmado, no figura en nómina..."></textarea>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn rounded-pill px-4 fw-semibold" id="meBoton">Confirmar</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal compartido: Restablecer contraseña -->
  <div class="modal fade" id="modalPassword" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <form method="POST" class="modal-content rounded-4 border-0 shadow" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="accion" value="reset_password">
        <input type="hidden" name="usuario_id" id="mpUsuarioId">
        <input type="hidden" name="ret_estado" value="<?= e($filtroEstado) ?>">
        <input type="hidden" name="ret_centro" value="<?= (int) $filtroCentro ?>">
        <input type="hidden" name="ret_q" value="<?= e($filtroQ) ?>">

        <div class="modal-header">
          <h2 class="modal-title h6 fw-bold">Restablecer contraseña</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <p class="small text-secondary mb-3">
            Asignar una nueva contraseña temporal para: <strong class="text-dark" id="mpNombre"></strong>
          </p>
          <label for="mpInput" class="form-label small fw-semibold">Nueva contraseña (mínimo 8 caracteres)</label>
          <input type="text" name="nueva_password" id="mpInput" class="form-control"
                 minlength="8" placeholder="Escribe una clave temporal segura" required>
          <div class="form-text">Se mostrará en texto claro aquí para que puedas copiársela al trabajador; en la base de datos se guarda cifrada.</div>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-fh-teal rounded-pill px-4">Guardar contraseña</button>
        </div>
      </form>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const modalEstado = document.getElementById('modalEstado');
    if (modalEstado) {
      modalEstado.addEventListener('show.bs.modal', (ev) => {
        const btn = ev.relatedTarget;
        if (!btn) return;
        document.getElementById('meUsuarioId').value = btn.getAttribute('data-id') || '';
        document.getElementById('meAccion').value = btn.getAttribute('data-accion') || '';
        document.getElementById('meNombre').textContent = btn.getAttribute('data-nombre') || '';
        document.getElementById('meTitulo').textContent = btn.getAttribute('data-titulo') || 'Actualizar cuenta';
        document.getElementById('meObs').value = '';
        const submitBtn = document.getElementById('meBoton');
        submitBtn.textContent = btn.getAttribute('data-boton') || 'Confirmar';
        submitBtn.className = 'btn rounded-pill px-4 fw-semibold ' + (btn.getAttribute('data-btnclase') || 'btn-primary');
      });
    }

    const modalPass = document.getElementById('modalPassword');
    if (modalPass) {
      modalPass.addEventListener('show.bs.modal', (ev) => {
        const btn = ev.relatedTarget;
        if (!btn) return;
        document.getElementById('mpUsuarioId').value = btn.getAttribute('data-id') || '';
        document.getElementById('mpNombre').textContent = btn.getAttribute('data-nombre') || '';
        document.getElementById('mpInput').value = '';
      });
    }
  </script>
</body>
</html>