<?php
declare(strict_types=1);

date_default_timezone_set('America/Bogota');

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__) . '/auth.php';

$actual   = requerir_panel_admin($pdo);
$actualId = (int) $actual['id'];

function csv_seguro_pqrs(?string $valor): string
{
    $txt = (string) $valor;
    if ($txt !== '' && in_array($txt[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $txt;
    }
    return $txt;
}

$estadosValidos = ['todos', 'nueva', 'en_proceso', 'respondida', 'cerrada'];
$tiposValidos   = ['todos', 'Petición', 'Queja', 'Reclamo', 'Sugerencia', 'Felicitación'];
$correosValidos = ['todos', 'enviado', 'no_enviado'];

$filtroEstado = $_GET['estado'] ?? 'todos';
if (!in_array($filtroEstado, $estadosValidos, true)) {
    $filtroEstado = 'todos';
}

$filtroTipo = $_GET['tipo'] ?? 'todos';
if (!in_array($filtroTipo, $tiposValidos, true)) {
    $filtroTipo = 'todos';
}

$filtroCorreo = $_GET['correo'] ?? 'todos';
if (!in_array($filtroCorreo, $correosValidos, true)) {
    $filtroCorreo = 'todos';
}

$filtroQ = trim((string) ($_GET['q'] ?? ''));

$buildUrl = static function (array $extra = []) use ($filtroEstado, $filtroTipo, $filtroCorreo, $filtroQ): string {
    $params = [];
    if ($filtroEstado !== 'todos') $params['estado'] = $filtroEstado;
    if ($filtroTipo !== 'todos') $params['tipo'] = $filtroTipo;
    if ($filtroCorreo !== 'todos') $params['correo'] = $filtroCorreo;
    if ($filtroQ !== '') $params['q'] = $filtroQ;
    $params = array_merge($params, $extra);
    return 'pqrs.php' . (!empty($params) ? '?' . http_build_query($params) : '');
};

// Actualizar estado y nota interna
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'actualizar_pqrs') {
    if (!verificar_csrf()) {
        $_SESSION['flash_admin_pqrs'] = [
            'tipo'  => 'danger',
            'texto' => 'Token de seguridad inválido. Recarga la página e inténtalo de nuevo.',
        ];
    } else {
        $pqrsId      = filter_input(INPUT_POST, 'pqrs_id', FILTER_VALIDATE_INT);
        $nuevoEstado = (string) ($_POST['estado'] ?? '');
        $notaInterna = mb_substr(trim((string) ($_POST['nota_interna'] ?? '')), 0, 2000, 'UTF-8');

        if ($pqrsId === false || $pqrsId === null || $pqrsId <= 0 || !in_array($nuevoEstado, ['nueva', 'en_proceso', 'respondida', 'cerrada'], true)) {
            $_SESSION['flash_admin_pqrs'] = [
                'tipo'  => 'danger',
                'texto' => 'Datos inválidos para actualizar la solicitud.',
            ];
        } else {
            $stmtChk = $pdo->prepare('SELECT radicado FROM pqrs WHERE id = ? LIMIT 1');
            $stmtChk->execute([$pqrsId]);
            $rad = $stmtChk->fetchColumn();

            if ($rad === false) {
                $_SESSION['flash_admin_pqrs'] = [
                    'tipo'  => 'danger',
                    'texto' => 'No se encontró la solicitud seleccionada.',
                ];
            } else {
                $stmtUpd = $pdo->prepare(
                    "UPDATE pqrs
                     SET estado = ?,
                         nota_interna = ?,
                         atendido_por = ?,
                         respondida_at = CASE
                           WHEN ? IN ('respondida', 'cerrada') THEN COALESCE(respondida_at, NOW())
                           ELSE NULL
                         END
                     WHERE id = ?"
                );
                $stmtUpd->execute([
                    $nuevoEstado,
                    $notaInterna !== '' ? $notaInterna : null,
                    $actualId,
                    $nuevoEstado,
                    $pqrsId,
                ]);

                $_SESSION['flash_admin_pqrs'] = [
                    'tipo'  => 'success',
                    'texto' => "La solicitud {$rad} fue actualizada correctamente.",
                ];
            }
        }
    }

    header('Location: ' . $buildUrl());
    exit;
}

$flash = $_SESSION['flash_admin_pqrs'] ?? null;
unset($_SESSION['flash_admin_pqrs']);

// Contadores globales
$conteos = [
    'nueva'      => 0,
    'en_proceso' => 0,
    'respondida' => 0,
    'cerrada'    => 0,
];
foreach ($pdo->query('SELECT estado, COUNT(*) AS total FROM pqrs GROUP BY estado')->fetchAll() as $row) {
    if (isset($conteos[$row['estado']])) {
        $conteos[$row['estado']] = (int) $row['total'];
    }
}
$sinCorreo = (int) $pdo->query('SELECT COUNT(*) FROM pqrs WHERE email_enviado = 0')->fetchColumn();

// Filtros dinámicos (compartidos por tabla y exportación CSV)
$condiciones = [];
$parametros  = [];

if ($filtroEstado !== 'todos') {
    $condiciones[] = 'p.estado = ?';
    $parametros[]  = $filtroEstado;
}
if ($filtroTipo !== 'todos') {
    $condiciones[] = 'p.tipo = ?';
    $parametros[]  = $filtroTipo;
}
if ($filtroCorreo === 'enviado') {
    $condiciones[] = 'p.email_enviado = 1';
} elseif ($filtroCorreo === 'no_enviado') {
    $condiciones[] = 'p.email_enviado = 0';
}
if ($filtroQ !== '') {
    $condiciones[] = '(p.radicado LIKE ? OR p.nombre LIKE ? OR p.email LIKE ? OR p.telefono LIKE ? OR p.entidad LIKE ? OR p.mensaje LIKE ?)';
    $like = '%' . $filtroQ . '%';
    array_push($parametros, $like, $like, $like, $like, $like, $like);
}

$sqlBase = 'SELECT p.*, u.nombre_completo AS gestor_nombre
            FROM pqrs p
            LEFT JOIN usuarios u ON u.id = p.atendido_por';

if (!empty($condiciones)) {
    $sqlBase .= ' WHERE ' . implode(' AND ', $condiciones);
}
$sqlBase .= " ORDER BY FIELD(p.estado, 'nueva', 'en_proceso', 'respondida', 'cerrada'), p.created_at DESC";

$stmtList = $pdo->prepare($sqlBase);
$stmtList->execute($parametros);
$solicitudes = $stmtList->fetchAll();

// Exportación CSV compatible con Excel
if (($_GET['exportar'] ?? '') === 'csv') {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $nombreCsv = 'reporte_pqrs_' . date('Y-m-d_Hi') . '.csv';
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreCsv . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, private');

    $out = fopen('php://output', 'w');
    if ($out === false) {
        exit('No se pudo generar el archivo.');
    }
    fwrite($out, "\xEF\xBB\xBF");

    fputcsv($out, [
        'Radicado', 'Fecha Radicación', 'Tipo', 'Estado', 'Nombre', 'Teléfono',
        'Entidad', 'Correo', 'Correo Notificado', 'Mensaje', 'Atendido Por',
        'Fecha Respuesta', 'Nota Interna',
    ], ';');

    foreach ($solicitudes as $s) {
        fputcsv($out, [
            csv_seguro_pqrs($s['radicado']),
            csv_seguro_pqrs(date('d/m/Y H:i', strtotime((string) $s['created_at']))),
            csv_seguro_pqrs($s['tipo']),
            csv_seguro_pqrs($s['estado']),
            csv_seguro_pqrs($s['nombre']),
            csv_seguro_pqrs($s['telefono']),
            csv_seguro_pqrs($s['entidad'] ?? ''),
            csv_seguro_pqrs($s['email']),
            ((int) $s['email_enviado']) === 1 ? 'Sí' : 'No',
            csv_seguro_pqrs($s['mensaje']),
            csv_seguro_pqrs($s['gestor_nombre'] ?? ''),
            $s['respondida_at'] ? date('d/m/Y H:i', strtotime((string) $s['respondida_at'])) : '',
            csv_seguro_pqrs($s['nota_interna'] ?? ''),
        ], ';');
    }

    fclose($out);
    exit;
}

$estadosUi = [
    'nueva'      => ['Nueva', 'bg-primary'],
    'en_proceso' => ['En proceso', 'bg-warning text-dark'],
    'respondida' => ['Respondida', 'bg-success'],
    'cerrada'    => ['Cerrada', 'bg-secondary'],
];

$tiposUi = [
    'Petición'     => 'bg-info bg-opacity-10 text-info-emphasis',
    'Queja'        => 'bg-danger bg-opacity-10 text-danger',
    'Reclamo'      => 'bg-warning bg-opacity-25 text-dark',
    'Sugerencia'   => 'bg-primary bg-opacity-10 text-primary',
    'Felicitación' => 'bg-success bg-opacity-10 text-success',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Gestión de PQRS - Panel Funde Huella</title>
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
      box-shadow: 0 8px 22px rgba(15, 23, 42, 0.06);
      text-decoration: none;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .kpi-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 12px 26px rgba(15, 23, 42, 0.12);
    }
    .kpi-active {
      outline: 2px solid var(--fh-teal);
    }
    .panel-card {
      border: none;
      border-radius: 16px;
      box-shadow: 0 8px 26px rgba(15, 23, 42, 0.06);
    }
    .table > :not(caption) > * > * {
      vertical-align: middle;
    }
  </style>
</head>
<body>
  <header class="portal-header py-3 mb-4">
    <div class="container-fluid px-lg-5 d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div class="d-flex align-items-center gap-3">
        <a href="../../index.php" class="d-inline-flex align-items-center bg-white px-3 py-1 rounded-3 text-decoration-none">
          <img src="../../img/newlogofundehuella.jpg" alt="Logo Funde Huella" style="height: 36px; width: auto;">
        </a>
        <div class="text-white d-none d-sm-block">
          <div class="fw-bold small lh-1">Bandeja PQRS</div>
          <small class="text-white-50"><?= e($actual['nombre_completo']) ?></small>
        </div>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="usuarios.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
          <i class="bi bi-people-fill me-1"></i>Usuarios
        </a>
        <a href="auditoria.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
          <i class="bi bi-clipboard2-data-fill me-1"></i>Auditoría SG-SST
        </a>
        <a href="pqrs.php" class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold text-dark">
          <i class="bi bi-chat-left-text-fill me-1"></i>PQRS
        </a>
        <a href="../documentos.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
          <i class="bi bi-file-earmark-pdf-fill me-1"></i>Documentos
        </a>
        <a href="../mi_cuenta.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
          <i class="bi bi-person-circle me-1"></i>Mi cuenta
        </a>
        <form method="POST" action="../logout.php" class="m-0">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm btn-danger rounded-pill px-3">
            <i class="bi bi-box-arrow-right"></i>
          </button>
        </form>
      </div>
    </div>
  </header>

  <main class="container-fluid px-lg-5 pb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
      <div>
        <h1 class="h3 fw-bold mb-1" style="color: var(--fh-dark);">Gestión de PQRS Ciudadanas</h1>
        <p class="text-secondary small mb-0">
          Seguimiento interno con número de radicado, estado de atención y respaldo ante fallos de correo.
        </p>
      </div>
      <a href="<?= e($buildUrl(['exportar' => 'csv'])) ?>" class="btn btn-success rounded-pill px-4 fw-semibold">
        <i class="bi bi-file-earmark-spreadsheet-fill me-2"></i>Exportar CSV (Excel)
      </a>
    </div>

    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['tipo']) ?> alert-dismissible fade show rounded-3" role="alert">
        <?= e($flash['texto']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    <?php endif; ?>

    <!-- KPIs filtrables -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-xl">
        <a href="pqrs.php?estado=nueva" class="card kpi-card bg-white p-3 <?= $filtroEstado === 'nueva' ? 'kpi-active' : '' ?>">
          <small class="text-muted">Nuevas</small>
          <strong class="fs-3 text-primary"><?= $conteos['nueva'] ?></strong>
        </a>
      </div>
      <div class="col-6 col-xl">
        <a href="pqrs.php?estado=en_proceso" class="card kpi-card bg-white p-3 <?= $filtroEstado === 'en_proceso' ? 'kpi-active' : '' ?>">
          <small class="text-muted">En proceso</small>
          <strong class="fs-3 text-warning-emphasis"><?= $conteos['en_proceso'] ?></strong>
        </a>
      </div>
      <div class="col-6 col-xl">
        <a href="pqrs.php?estado=respondida" class="card kpi-card bg-white p-3 <?= $filtroEstado === 'respondida' ? 'kpi-active' : '' ?>">
          <small class="text-muted">Respondidas</small>
          <strong class="fs-3 text-success"><?= $conteos['respondida'] ?></strong>
        </a>
      </div>
      <div class="col-6 col-xl">
        <a href="pqrs.php?estado=cerrada" class="card kpi-card bg-white p-3 <?= $filtroEstado === 'cerrada' ? 'kpi-active' : '' ?>">
          <small class="text-muted">Cerradas</small>
          <strong class="fs-3 text-secondary"><?= $conteos['cerrada'] ?></strong>
        </a>
      </div>
      <div class="col-12 col-xl">
        <a href="pqrs.php?correo=no_enviado" class="card kpi-card bg-white p-3 <?= $filtroCorreo === 'no_enviado' ? 'kpi-active' : '' ?>">
          <small class="text-muted">Sin aviso correo</small>
          <strong class="fs-3 <?= $sinCorreo > 0 ? 'text-danger' : 'text-secondary' ?>"><?= $sinCorreo ?></strong>
        </a>
      </div>
    </div>

    <!-- Filtros -->
    <div class="card panel-card bg-white p-3 mb-4">
      <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
          <label class="form-label small fw-semibold mb-1">Buscar</label>
          <input type="search" name="q" class="form-control form-control-sm"
                 value="<?= e($filtroQ) ?>" placeholder="Radicado, nombre, correo, entidad o texto...">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label small fw-semibold mb-1">Estado</label>
          <select name="estado" class="form-select form-select-sm">
            <option value="todos" <?= $filtroEstado === 'todos' ? 'selected' : '' ?>>Todos</option>
            <option value="nueva" <?= $filtroEstado === 'nueva' ? 'selected' : '' ?>>Nuevas</option>
            <option value="en_proceso" <?= $filtroEstado === 'en_proceso' ? 'selected' : '' ?>>En proceso</option>
            <option value="respondida" <?= $filtroEstado === 'respondida' ? 'selected' : '' ?>>Respondidas</option>
            <option value="cerrada" <?= $filtroEstado === 'cerrada' ? 'selected' : '' ?>>Cerradas</option>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label small fw-semibold mb-1">Tipo</label>
          <select name="tipo" class="form-select form-select-sm">
            <option value="todos" <?= $filtroTipo === 'todos' ? 'selected' : '' ?>>Todos</option>
            <?php foreach (['Petición', 'Queja', 'Reclamo', 'Sugerencia', 'Felicitación'] as $t): ?>
              <option value="<?= e($t) ?>" <?= $filtroTipo === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label small fw-semibold mb-1">Correo</label>
          <select name="correo" class="form-select form-select-sm">
            <option value="todos" <?= $filtroCorreo === 'todos' ? 'selected' : '' ?>>Todos</option>
            <option value="enviado" <?= $filtroCorreo === 'enviado' ? 'selected' : '' ?>>Notificado</option>
            <option value="no_enviado" <?= $filtroCorreo === 'no_enviado' ? 'selected' : '' ?>>No enviado</option>
          </select>
        </div>
        <div class="col-6 col-md-2 d-flex gap-2">
          <button type="submit" class="btn btn-sm btn-dark w-100">Filtrar</button>
          <a href="pqrs.php" class="btn btn-sm btn-outline-secondary" title="Limpiar filtros">
            <i class="bi bi-arrow-counterclockwise"></i>
          </a>
        </div>
      </form>
    </div>

    <!-- Tabla -->
    <div class="card panel-card bg-white overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover mb-0 small">
          <thead class="table-light text-uppercase text-muted">
            <tr>
              <th class="ps-4">Radicado / Fecha</th>
              <th>Solicitante</th>
              <th>Tipo y Mensaje</th>
              <th>Estado / Correo</th>
              <th>Gestión</th>
              <th class="text-end pe-4">Acción</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($solicitudes)): ?>
              <tr>
                <td colspan="6" class="text-center py-5 text-muted">
                  <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                  No hay PQRS que coincidan con los filtros seleccionados.
                </td>
              </tr>
            <?php endif; ?>

            <?php foreach ($solicitudes as $s): ?>
              <?php
                [$estTxt, $estCls] = $estadosUi[$s['estado']] ?? [ucfirst($s['estado']), 'bg-secondary'];
                $tipoCls = $tiposUi[$s['tipo']] ?? 'bg-light text-dark';
                $telDigitos = preg_replace('/\D/', '', (string) $s['telefono']) ?? '';
                $waNumero   = strlen($telDigitos) === 10 ? '57' . $telDigitos : $telDigitos;
                $extracto   = mb_strimwidth((string) $s['mensaje'], 0, 95, '...', 'UTF-8');
                $mailOk     = ((int) $s['email_enviado']) === 1;
              ?>
              <tr>
                <td class="ps-4 text-nowrap">
                  <div class="fw-bold text-dark"><?= e($s['radicado']) ?></div>
                  <div class="text-muted" style="font-size: 0.78rem;">
                    <?= e(date('d/m/Y H:i', strtotime((string) $s['created_at']))) ?>
                  </div>
                </td>
                <td>
                  <div class="fw-bold text-dark"><?= e($s['nombre']) ?></div>
                  <?php if (!empty($s['entidad'])): ?>
                    <div class="text-muted" style="font-size: 0.78rem;"><?= e($s['entidad']) ?></div>
                  <?php endif; ?>
                  <div class="text-break"><?= e($s['email']) ?></div>
                  <?php if ($telDigitos !== ''): ?>
                    <a href="https://wa.me/<?= e($waNumero) ?>" target="_blank" rel="noopener noreferrer"
                       class="text-success text-decoration-none fw-semibold">
                      <i class="bi bi-whatsapp me-1"></i><?= e($s['telefono']) ?>
                    </a>
                  <?php endif; ?>
                </td>
                <td style="max-width: 310px;">
                  <span class="badge <?= e($tipoCls) ?> rounded-pill px-2 py-1 mb-1"><?= e($s['tipo']) ?></span>
                  <div class="text-secondary"><?= e($extracto) ?></div>
                </td>
                <td>
                  <span class="badge <?= e($estCls) ?> rounded-pill d-inline-block mb-1"><?= e($estTxt) ?></span><br>
                  <?php if ($mailOk): ?>
                    <span class="text-success" style="font-size: 0.76rem;">
                      <i class="bi bi-envelope-check-fill me-1"></i>Correo enviado
                    </span>
                  <?php else: ?>
                    <span class="text-danger fw-semibold" style="font-size: 0.76rem;">
                      <i class="bi bi-envelope-x-fill me-1"></i>Sin aviso correo
                    </span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($s['gestor_nombre'])): ?>
                    <div class="fw-semibold text-dark"><?= e($s['gestor_nombre']) ?></div>
                  <?php else: ?>
                    <span class="text-muted">Sin asignar</span>
                  <?php endif; ?>
                  <?php if (!empty($s['respondida_at'])): ?>
                    <div class="text-success" style="font-size: 0.76rem;">
                      Resp.: <?= e(date('d/m/Y H:i', strtotime((string) $s['respondida_at']))) ?>
                    </div>
                  <?php endif; ?>
                  <?php if (!empty($s['nota_interna'])): ?>
                    <div class="text-secondary fst-italic mt-1" style="font-size: 0.76rem;">
                      “<?= e(mb_strimwidth((string) $s['nota_interna'], 0, 55, '...', 'UTF-8')) ?>”
                    </div>
                  <?php endif; ?>
                </td>
                <td class="text-end pe-4">
                  <button type="button" class="btn btn-sm btn-dark rounded-pill px-3"
                          data-bs-toggle="modal" data-bs-target="#modalPqrs"
                          data-id="<?= (int) $s['id'] ?>"
                          data-radicado="<?= e($s['radicado']) ?>"
                          data-tipo="<?= e($s['tipo']) ?>"
                          data-fecha="<?= e(date('d/m/Y H:i', strtotime((string) $s['created_at']))) ?>"
                          data-nombre="<?= e($s['nombre']) ?>"
                          data-entidad="<?= e($s['entidad'] ?? 'Persona natural') ?>"
                          data-email="<?= e($s['email']) ?>"
                          data-telefono="<?= e($s['telefono']) ?>"
                          data-mensaje="<?= e($s['mensaje']) ?>"
                          data-estado="<?= e($s['estado']) ?>"
                          data-nota="<?= e($s['nota_interna'] ?? '') ?>">
                    <i class="bi bi-eye-fill me-1"></i>Gestionar
                  </button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>

  <!-- Modal detalle y gestión -->
  <div class="modal fade" id="modalPqrs" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
      <form method="POST" class="modal-content rounded-4 border-0">
        <?= csrf_field() ?>
        <input type="hidden" name="accion" value="actualizar_pqrs">
        <input type="hidden" name="pqrs_id" id="detId">

        <div class="modal-header">
          <div>
            <h2 class="modal-title h6 fw-bold mb-0">
              <span id="detRadicado"></span> · <span class="text-secondary fw-normal" id="detTipo"></span>
            </h2>
            <small class="text-muted">Radicada el <span id="detFecha"></span></small>
          </div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>

        <div class="modal-body">
          <div class="row g-2 small bg-light rounded-3 p-3 mb-3 border">
            <div class="col-md-6"><span class="text-muted d-block">Solicitante</span><strong id="detNombre"></strong></div>
            <div class="col-md-6"><span class="text-muted d-block">Entidad</span><strong id="detEntidad"></strong></div>
            <div class="col-md-6"><span class="text-muted d-block">Correo</span><a id="detEmailLink" href="#" class="fw-semibold text-decoration-none"></a></div>
            <div class="col-md-6"><span class="text-muted d-block">Teléfono</span><strong id="detTelefono"></strong></div>
          </div>

          <div class="mb-3">
            <label class="form-label small fw-bold text-dark">Detalle de la solicitud</label>
            <div id="detMensaje" class="p-3 bg-white border rounded-3 small" style="white-space: pre-wrap;"></div>
          </div>

          <div class="row g-3">
            <div class="col-md-4">
              <label for="detEstado" class="form-label small fw-bold text-dark">Estado</label>
              <select name="estado" id="detEstado" class="form-select" required>
                <option value="nueva">Nueva</option>
                <option value="en_proceso">En proceso</option>
                <option value="respondida">Respondida</option>
                <option value="cerrada">Cerrada</option>
              </select>
            </div>
            <div class="col-md-8">
              <label for="detNota" class="form-label small fw-bold text-dark">Nota interna (no visible al público)</label>
              <textarea name="nota_interna" id="detNota" rows="3" maxlength="2000" class="form-control"
                        placeholder="Ej. Se respondió por correo el 30/12 con soporte de entrega del PAE..."></textarea>
            </div>
          </div>
        </div>

        <div class="modal-footer border-0">
          <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Cerrar</button>
          <button type="submit" class="btn btn-sm btn-dark rounded-pill px-4 fw-semibold">Guardar cambios</button>
        </div>
      </form>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const modalPqrs = document.getElementById('modalPqrs');
    if (modalPqrs) {
      modalPqrs.addEventListener('show.bs.modal', (ev) => {
        const b = ev.relatedTarget;
        document.getElementById('detId').value = b.dataset.id;
        document.getElementById('detRadicado').textContent = b.dataset.radicado;
        document.getElementById('detTipo').textContent = b.dataset.tipo;
        document.getElementById('detFecha').textContent = b.dataset.fecha;
        document.getElementById('detNombre').textContent = b.dataset.nombre;
        document.getElementById('detEntidad').textContent = b.dataset.entidad;
        document.getElementById('detTelefono').textContent = b.dataset.telefono;
        document.getElementById('detMensaje').textContent = b.dataset.mensaje;
        document.getElementById('detEstado').value = b.dataset.estado;
        document.getElementById('detNota').value = b.dataset.nota;

        const emailLink = document.getElementById('detEmailLink');
        emailLink.textContent = b.dataset.email;
        emailLink.href = 'mailto:' + b.dataset.email + '?subject=' + encodeURIComponent('Respuesta ' + b.dataset.radicado + ' - Funde Huella');
      });
    }
  </script>
</body>
</html>