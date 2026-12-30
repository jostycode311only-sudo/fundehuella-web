<?php
declare(strict_types=1);

date_default_timezone_set('America/Bogota');

require_once dirname(__DIR__, 2) . '/config/db.php';
require_once dirname(__DIR__) . '/auth.php';

$actual = requerir_panel_admin($pdo);

function csv_seguro(?string $valor): string
{
    $txt = (string) $valor;
    if ($txt !== '' && in_array($txt[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $txt;
    }
    return $txt;
}

// Filtros
$vistasValidas = ['cumplimiento', 'documentos', 'historial'];
$vista = $_GET['vista'] ?? 'cumplimiento';
if (!in_array($vista, $vistasValidas, true)) {
    $vista = 'cumplimiento';
}

$filtroCentro = filter_input(INPUT_GET, 'centro_id', FILTER_VALIDATE_INT);
$filtroCentro = ($filtroCentro !== false && $filtroCentro !== null && $filtroCentro > 0) ? $filtroCentro : 0;

$filtroDoc = filter_input(INPUT_GET, 'doc_id', FILTER_VALIDATE_INT);
$filtroDoc = ($filtroDoc !== false && $filtroDoc !== null && $filtroDoc > 0) ? $filtroDoc : 0;

$filtroLectura = $_GET['lectura'] ?? 'todos';
if (!in_array($filtroLectura, ['todos', 'confirmado', 'pendiente'], true)) {
    $filtroLectura = 'todos';
}

$filtroRol = $_GET['rol'] ?? 'todos';
if (!in_array($filtroRol, ['todos', 'trabajador', 'talento_humano', 'admin'], true)) {
    $filtroRol = 'todos';
}

$filtroQ = trim((string) ($_GET['q'] ?? ''));

$centros = $pdo->query('SELECT id, nombre FROM centros ORDER BY id ASC')->fetchAll();
$docsActivos = $pdo->query(
    "SELECT id, codigo, titulo, categoria, version, es_publico
     FROM documentos_sst
     WHERE activo = 1 AND grupo = 'SST'
     ORDER BY es_publico DESC, codigo ASC"
)->fetchAll();

$docSeleccionado = null;
foreach ($docsActivos as $d) {
    if ((int) $d['id'] === $filtroDoc) {
        $docSeleccionado = $d;
        break;
    }
}
if ($filtroDoc > 0 && $docSeleccionado === null) {
    $filtroDoc = 0;
}

$totalDocsActivos = count($docsActivos);

// Usuarios aprobados filtrados
$condUsers = ["u.estado = 'aprobado'"];
$parUsers  = [];
if ($filtroCentro > 0) {
    $condUsers[] = 'u.centro_id = ?';
    $parUsers[]  = $filtroCentro;
}
if ($filtroRol !== 'todos') {
    $condUsers[] = 'u.rol = ?';
    $parUsers[]  = $filtroRol;
}
if ($filtroQ !== '') {
    $condUsers[] = '(u.nombre_completo LIKE ? OR u.cedula LIKE ? OR u.cargo LIKE ?)';
    $like = '%' . $filtroQ . '%';
    array_push($parUsers, $like, $like, $like);
}

$stmtUsers = $pdo->prepare(
    'SELECT u.id, u.nombre_completo, u.cedula, u.cargo, u.rol, u.centro_id, c.nombre AS centro_nombre
     FROM usuarios u
     INNER JOIN centros c ON c.id = u.centro_id
     WHERE ' . implode(' AND ', $condUsers) . '
     ORDER BY c.nombre ASC, u.nombre_completo ASC'
);
$stmtUsers->execute($parUsers);
$usuariosAprobados = $stmtUsers->fetchAll();

// Agregación segura compatible con ONLY_FULL_GROUP_BY
$mapaLogs = [];
$confirmadosPorDoc = [];
$vistasPorDoc = [];

$sqlAgg = 'SELECT usuario_id, documento_id,
                  MAX(confirmado_lectura) AS confirmado,
                  MAX(CASE WHEN confirmado_lectura = 1 THEN visto_at ELSE NULL END) AS fecha_confirmado,
                  MAX(visto_at) AS ultima_vista,
                  COUNT(*) AS total_eventos
           FROM logs_lectura
           WHERE usuario_id IS NOT NULL
           GROUP BY usuario_id, documento_id';
foreach ($pdo->query($sqlAgg)->fetchAll() as $row) {
    $uid = (int) $row['usuario_id'];
    $did = (int) $row['documento_id'];
    $mapaLogs[$uid][$did] = [
        'confirmado'       => ((int) $row['confirmado']) === 1,
        'fecha_confirmado' => $row['fecha_confirmado'] ? (string) $row['fecha_confirmado'] : null,
        'ultima_vista'     => $row['ultima_vista'] ? (string) $row['ultima_vista'] : null,
        'total_eventos'    => (int) $row['total_eventos'],
    ];
}

// Construir filas de cumplimiento por trabajador
$filasCumplimiento = [];
$totalConfirmacionesScope = 0;
$totalEsperadoScope = count($usuariosAprobados) * ($filtroDoc > 0 ? 1 : $totalDocsActivos);

foreach ($usuariosAprobados as $u) {
    $uid = (int) $u['id'];

    if ($filtroDoc > 0) {
        $reg = $mapaLogs[$uid][$filtroDoc] ?? null;
        $conf = $reg !== null && $reg['confirmado'];
        if ($conf) {
            $totalConfirmacionesScope++;
        }
        if ($filtroLectura === 'confirmado' && !$conf) {
            continue;
        }
        if ($filtroLectura === 'pendiente' && $conf) {
            continue;
        }
        $filasCumplimiento[] = [
            'usuario'          => $u,
            'confirmados'      => $conf ? 1 : 0,
            'total_docs'       => 1,
            'porcentaje'       => $conf ? 100 : 0,
            'estado_doc'       => $conf ? 'confirmado' : ($reg !== null ? 'visto' : 'sin_abrir'),
            'fecha_confirmado' => $reg['fecha_confirmado'] ?? null,
            'ultima_vista'     => $reg['ultima_vista'] ?? null,
            'eventos'          => $reg['total_eventos'] ?? 0,
        ];
    } else {
        $confCount = 0;
        $ultima    = null;
        foreach ($docsActivos as $d) {
            $did = (int) $d['id'];
            $reg = $mapaLogs[$uid][$did] ?? null;
            if ($reg !== null) {
                if ($reg['confirmado']) {
                    $confCount++;
                    $confirmadosPorDoc[$did] = ($confirmadosPorDoc[$did] ?? 0) + 1;
                }
                $vistasPorDoc[$did] = ($vistasPorDoc[$did] ?? 0) + 1;
                if ($reg['ultima_vista'] !== null && ($ultima === null || $reg['ultima_vista'] > $ultima)) {
                    $ultima = $reg['ultima_vista'];
                }
            }
        }
        $totalConfirmacionesScope += $confCount;
        $pct = $totalDocsActivos > 0 ? (int) round(($confCount / $totalDocsActivos) * 100) : 0;
        $completo = ($totalDocsActivos > 0 && $confCount === $totalDocsActivos);

        if ($filtroLectura === 'confirmado' && !$completo) {
            continue;
        }
        if ($filtroLectura === 'pendiente' && $completo) {
            continue;
        }
        $filasCumplimiento[] = [
            'usuario'          => $u,
            'confirmados'      => $confCount,
            'total_docs'       => $totalDocsActivos,
            'porcentaje'       => $pct,
            'estado_doc'       => $completo ? 'confirmado' : ($ultima !== null ? 'visto' : 'sin_abrir'),
            'fecha_confirmado' => null,
            'ultima_vista'     => $ultima,
            'eventos'          => 0,
        ];
    }
}

$porcentajeGlobal = $totalEsperadoScope > 0
    ? (int) round(($totalConfirmacionesScope / $totalEsperadoScope) * 100)
    : 0;

// Recalcular avance por documento (para la pestaña "documentos")
$resumenDocs = [];
$confirmadosPorDoc = [];
$vistasPorDoc = [];
foreach ($usuariosAprobados as $u) {
    $uid = (int) $u['id'];
    foreach ($docsActivos as $d) {
        $did = (int) $d['id'];
        $reg = $mapaLogs[$uid][$did] ?? null;
        if ($reg !== null) {
            $vistasPorDoc[$did] = ($vistasPorDoc[$did] ?? 0) + 1;
            if ($reg['confirmado']) {
                $confirmadosPorDoc[$did] = ($confirmadosPorDoc[$did] ?? 0) + 1;
            }
        }
    }
}
foreach ($docsActivos as $d) {
    if ($filtroDoc > 0 && (int) $d['id'] !== $filtroDoc) {
        continue;
    }
    $did = (int) $d['id'];
    $baseUsers = count($usuariosAprobados);
    $confD = $confirmadosPorDoc[$did] ?? 0;
    $vistD = $vistasPorDoc[$did] ?? 0;
    $resumenDocs[] = [
        'doc'         => $d,
        'confirmados' => $confD,
        'vistos'      => $vistD,
        'total_users' => $baseUsers,
        'porcentaje'  => $baseUsers > 0 ? (int) round(($confD / $baseUsers) * 100) : 0,
    ];
}

// Consulta de historial cronológico
$obtenerHistorial = static function (int $limite) use (
    $pdo, $filtroCentro, $filtroDoc, $filtroLectura, $filtroRol, $filtroQ
): array {
    $cond = [];
    $par  = [];

    if ($filtroCentro > 0) {
        $cond[] = 'u.centro_id = ?';
        $par[]  = $filtroCentro;
    }
    if ($filtroDoc > 0) {
        $cond[] = 'l.documento_id = ?';
        $par[]  = $filtroDoc;
    }
    if ($filtroRol !== 'todos') {
        $cond[] = 'u.rol = ?';
        $par[]  = $filtroRol;
    }
    if ($filtroLectura === 'confirmado') {
        $cond[] = 'l.confirmado_lectura = 1';
    } elseif ($filtroLectura === 'pendiente') {
        $cond[] = 'l.confirmado_lectura = 0';
    }
    if ($filtroQ !== '') {
        $cond[] = '(u.nombre_completo LIKE ? OR u.cedula LIKE ? OR d.codigo LIKE ? OR d.titulo LIKE ?)';
        $like = '%' . $filtroQ . '%';
        array_push($par, $like, $like, $like, $like);
    }

    $sql = 'SELECT l.id, l.visto_at, l.confirmado_lectura, l.ip_origen,
                   u.nombre_completo, u.cedula, u.cargo, u.rol,
                   c.nombre AS centro_nombre,
                   d.codigo, d.titulo, d.version
            FROM logs_lectura l
            INNER JOIN documentos_sst d ON d.id = l.documento_id
            LEFT JOIN usuarios u ON u.id = l.usuario_id
            LEFT JOIN centros c ON c.id = u.centro_id';

    if (!empty($cond)) {
        $sql .= ' WHERE ' . implode(' AND ', $cond);
    }
    $sql .= ' ORDER BY l.visto_at DESC LIMIT ' . max(1, $limite);

    $stmt = $pdo->prepare($sql);
    $stmt->execute($par);
    return $stmt->fetchAll();
};

// Exportación CSV compatible con Excel (UTF-8 BOM + ;)
if (($_GET['exportar'] ?? '') === 'csv') {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $fechaArchivo = date('Y-m-d_Hi');
    $nombreCsv = "auditoria_sgsst_{$vista}_{$fechaArchivo}.csv";

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $nombreCsv . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, private');

    $out = fopen('php://output', 'w');
    if ($out === false) {
        exit('No se pudo generar el archivo.');
    }
    // BOM UTF-8 para tildes y ñ en Excel
    fwrite($out, "\xEF\xBB\xBF");

    if ($vista === 'historial') {
        fputcsv($out, ['Fecha y Hora', 'Trabajador', 'Cédula', 'Centro', 'Cargo', 'Código Doc', 'Documento', 'Versión', 'Acción', 'IP'], ';');
        foreach ($obtenerHistorial(5000) as $ev) {
            fputcsv($out, [
                csv_seguro(date('d/m/Y H:i:s', strtotime((string) $ev['visto_at']))),
                csv_seguro($ev['nombre_completo'] ?? 'Usuario eliminado'),
                csv_seguro($ev['cedula'] ?? ''),
                csv_seguro($ev['centro_nombre'] ?? ''),
                csv_seguro($ev['cargo'] ?? ''),
                csv_seguro($ev['codigo']),
                csv_seguro($ev['titulo']),
                csv_seguro($ev['version']),
                ((int) $ev['confirmado_lectura']) === 1 ? 'Confirmó lectura' : 'Visualizó',
                csv_seguro($ev['ip_origen'] ?? ''),
            ], ';');
        }
    } elseif ($vista === 'documentos') {
        fputcsv($out, ['Código', 'Documento', 'Versión', 'Acceso', 'Trabajadores Confirmados', 'Trabajadores que Visualizaron', 'Total Aprobados Filtrados', 'Porcentaje Cumplimiento'], ';');
        foreach ($resumenDocs as $rd) {
            fputcsv($out, [
                csv_seguro($rd['doc']['codigo']),
                csv_seguro($rd['doc']['titulo']),
                csv_seguro($rd['doc']['version']),
                ((int) $rd['doc']['es_publico']) === 1 ? 'Público' : 'Interno',
                $rd['confirmados'],
                $rd['vistos'],
                $rd['total_users'],
                $rd['porcentaje'] . '%',
            ], ';');
        }
    } else {
        if ($docSeleccionado !== null) {
            fputcsv($out, ['Trabajador', 'Cédula', 'Centro', 'Cargo', 'Documento', 'Estado', 'Fecha Confirmación', 'Última Vista'], ';');
            foreach ($filasCumplimiento as $fc) {
                $estadoCsv = $fc['estado_doc'] === 'confirmado'
                    ? 'Confirmado'
                    : ($fc['estado_doc'] === 'visto' ? 'Solo visualizado' : 'Sin abrir');
                fputcsv($out, [
                    csv_seguro($fc['usuario']['nombre_completo']),
                    csv_seguro($fc['usuario']['cedula']),
                    csv_seguro($fc['usuario']['centro_nombre']),
                    csv_seguro($fc['usuario']['cargo']),
                    csv_seguro($docSeleccionado['codigo'] . ' - ' . $docSeleccionado['titulo']),
                    $estadoCsv,
                    $fc['fecha_confirmado'] ? date('d/m/Y H:i', strtotime($fc['fecha_confirmado'])) : '',
                    $fc['ultima_vista'] ? date('d/m/Y H:i', strtotime($fc['ultima_vista'])) : '',
                ], ';');
            }
        } else {
            fputcsv($out, ['Trabajador', 'Cédula', 'Centro', 'Cargo', 'Confirmados', 'Total Documentos', 'Porcentaje', 'Última Actividad'], ';');
            foreach ($filasCumplimiento as $fc) {
                fputcsv($out, [
                    csv_seguro($fc['usuario']['nombre_completo']),
                    csv_seguro($fc['usuario']['cedula']),
                    csv_seguro($fc['usuario']['centro_nombre']),
                    csv_seguro($fc['usuario']['cargo']),
                    $fc['confirmados'],
                    $fc['total_docs'],
                    $fc['porcentaje'] . '%',
                    $fc['ultima_vista'] ? date('d/m/Y H:i', strtotime($fc['ultima_vista'])) : 'Sin actividad',
                ], ';');
            }
        }
    }

    fclose($out);
    exit;
}

$historial = $vista === 'historial' ? $obtenerHistorial(300) : [];

$linkVista = static function (string $nuevaVista) use ($filtroCentro, $filtroDoc, $filtroLectura, $filtroRol, $filtroQ): string {
    $p = ['vista' => $nuevaVista];
    if ($filtroCentro > 0) $p['centro_id'] = $filtroCentro;
    if ($filtroDoc > 0) $p['doc_id'] = $filtroDoc;
    if ($filtroLectura !== 'todos') $p['lectura'] = $filtroLectura;
    if ($filtroRol !== 'todos') $p['rol'] = $filtroRol;
    if ($filtroQ !== '') $p['q'] = $filtroQ;
    return 'auditoria.php?' . http_build_query($p);
};

$linkCsv = $linkVista($vista) . '&exportar=csv';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>Auditoría SG-SST - Panel Funde Huella</title>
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
    .panel-card {
      border: none;
      border-radius: 16px;
      box-shadow: 0 8px 26px rgba(15, 23, 42, 0.06);
    }
    .nav-pills .nav-link.active {
      background-color: var(--fh-teal);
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
          <div class="fw-bold small lh-1">Auditoría Documental</div>
          <small class="text-white-50"><?= e($actual['nombre_completo']) ?></small>
        </div>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="usuarios.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
          <i class="bi bi-people-fill me-1"></i>Usuarios
        </a>
        <a href="auditoria.php" class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold text-dark">
          <i class="bi bi-clipboard2-data-fill me-1"></i>Auditoría SG-SST
        </a>
        <a href="../documentos.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
          <i class="bi bi-file-earmark-pdf-fill me-1"></i>Documentos
        </a>
        <a href="../mi_cuenta.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
          <i class="bi bi-person-circle me-1"></i>Mi cuenta
        </a>
        <a href="pqrs.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
          <i class="bi bi-chat-left-text-fill me-1"></i>PQRS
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
        <h1 class="h3 fw-bold mb-1" style="color: var(--fh-dark);">Evidencias de lectura SG-SST</h1>
        <p class="text-secondary small mb-0">
          Seguimiento de visualización y confirmación por centro de operación, documento y trabajador.
        </p>
      </div>
      <a href="<?= e($linkCsv) ?>" class="btn btn-success rounded-pill px-4 fw-semibold">
        <i class="bi bi-file-earmark-spreadsheet-fill me-2"></i>Exportar CSV (Excel)
      </a>
    </div>

    <!-- KPIs -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3">
        <div class="card panel-card bg-white p-3">
          <small class="text-muted">Personal aprobado (filtro)</small>
          <strong class="fs-3" style="color: var(--fh-dark);"><?= count($usuariosAprobados) ?></strong>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card panel-card bg-white p-3">
          <small class="text-muted">Documentos evaluados</small>
          <strong class="fs-3 text-primary"><?= $docSeleccionado ? 1 : $totalDocsActivos ?></strong>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card panel-card bg-white p-3">
          <small class="text-muted">Confirmaciones registradas</small>
          <strong class="fs-3 text-success"><?= $totalConfirmacionesScope ?> / <?= $totalEsperadoScope ?></strong>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="card panel-card bg-white p-3">
          <small class="text-muted">Cumplimiento global</small>
          <strong class="fs-3" style="color: var(--fh-teal);"><?= $porcentajeGlobal ?>%</strong>
        </div>
      </div>
    </div>

    <!-- Pestañas de vista -->
    <ul class="nav nav-pills mb-3 gap-2">
      <li class="nav-item">
        <a class="nav-link rounded-pill px-4 <?= $vista === 'cumplimiento' ? 'active' : 'bg-white text-dark border' ?>"
           href="<?= e($linkVista('cumplimiento')) ?>">
          <i class="bi bi-person-check-fill me-1"></i>Cumplimiento por trabajador
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link rounded-pill px-4 <?= $vista === 'documentos' ? 'active' : 'bg-white text-dark border' ?>"
           href="<?= e($linkVista('documentos')) ?>">
          <i class="bi bi-files me-1"></i>Avance por documento
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link rounded-pill px-4 <?= $vista === 'historial' ? 'active' : 'bg-white text-dark border' ?>"
           href="<?= e($linkVista('historial')) ?>">
          <i class="bi bi-clock-history me-1"></i>Historial de eventos
        </a>
      </li>
    </ul>

    <!-- Filtros -->
    <div class="card panel-card bg-white p-3 mb-4">
      <form method="GET" class="row g-2 align-items-end">
        <input type="hidden" name="vista" value="<?= e($vista) ?>">
        <div class="col-md-3">
          <label class="form-label small fw-semibold mb-1">Buscar</label>
          <input type="search" name="q" class="form-control form-control-sm"
                 value="<?= e($filtroQ) ?>" placeholder="Nombre, cédula, cargo o código...">
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label small fw-semibold mb-1">Centro</label>
          <select name="centro_id" class="form-select form-select-sm">
            <option value="0">Todos los centros</option>
            <?php foreach ($centros as $c): ?>
              <option value="<?= (int) $c['id'] ?>" <?= $filtroCentro === (int) $c['id'] ? 'selected' : '' ?>>
                <?= e($c['nombre']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-6 col-md-3">
          <label class="form-label small fw-semibold mb-1">Documento</label>
          <select name="doc_id" class="form-select form-select-sm">
            <option value="0">Todos los documentos (<?= $totalDocsActivos ?>)</option>
            <?php foreach ($docsActivos as $d): ?>
              <option value="<?= (int) $d['id'] ?>" <?= $filtroDoc === (int) $d['id'] ? 'selected' : '' ?>>
                <?= e($d['codigo']) ?> - <?= e(mb_strimwidth($d['titulo'], 0, 42, '...', 'UTF-8')) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-6 col-md-2">
          <label class="form-label small fw-semibold mb-1">Estado lectura</label>
          <select name="lectura" class="form-select form-select-sm">
            <option value="todos" <?= $filtroLectura === 'todos' ? 'selected' : '' ?>>Todos</option>
            <option value="confirmado" <?= $filtroLectura === 'confirmado' ? 'selected' : '' ?>><?= $vista === 'historial' ? 'Confirmaciones' : 'Al día / Confirmado' ?></option>
            <option value="pendiente" <?= $filtroLectura === 'pendiente' ? 'selected' : '' ?>><?= $vista === 'historial' ? 'Solo visualizaciones' : 'Pendientes' ?></option>
          </select>
        </div>
        <div class="col-6 col-md-2 d-flex gap-2">
          <button type="submit" class="btn btn-sm btn-dark w-100">Filtrar</button>
          <a href="auditoria.php?vista=<?= e($vista) ?>" class="btn btn-sm btn-outline-secondary" title="Limpiar">
            <i class="bi bi-arrow-counterclockwise"></i>
          </a>
        </div>
      </form>
    </div>

    <!-- Contenido según pestaña -->
    <div class="card panel-card bg-white overflow-hidden">
      <?php if ($vista === 'cumplimiento'): ?>
        <div class="table-responsive">
          <table class="table table-hover mb-0 small">
            <thead class="table-light text-uppercase text-muted">
              <tr>
                <th class="ps-4">Trabajador</th>
                <th>Cédula</th>
                <th>Centro / Cargo</th>
                <?php if ($docSeleccionado !== null): ?>
                  <th>Estado en <?= e($docSeleccionado['codigo']) ?></th>
                  <th>Fecha confirmación</th>
                <?php else: ?>
                  <th style="min-width: 210px;">Avance de lectura</th>
                <?php endif; ?>
                <th class="pe-4">Última actividad</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($filasCumplimiento)): ?>
                <tr>
                  <td colspan="6" class="text-center py-5 text-muted">Sin registros para los filtros seleccionados.</td>
                </tr>
              <?php endif; ?>
              <?php foreach ($filasCumplimiento as $fc): ?>
                <tr>
                  <td class="ps-4 fw-bold text-dark"><?= e($fc['usuario']['nombre_completo']) ?></td>
                  <td><?= e($fc['usuario']['cedula']) ?></td>
                  <td>
                    <div class="fw-semibold"><?= e($fc['usuario']['centro_nombre']) ?></div>
                    <div class="text-muted"><?= e($fc['usuario']['cargo']) ?></div>
                  </td>
                  <?php if ($docSeleccionado !== null): ?>
                    <td>
                      <?php if ($fc['estado_doc'] === 'confirmado'): ?>
                        <span class="badge bg-success rounded-pill px-3">Confirmado</span>
                      <?php elseif ($fc['estado_doc'] === 'visto'): ?>
                        <span class="badge bg-warning text-dark rounded-pill px-3">Solo visualizado</span>
                      <?php else: ?>
                        <span class="badge bg-light text-muted border rounded-pill px-3">Sin abrir</span>
                      <?php endif; ?>
                    </td>
                    <td>
                      <?= $fc['fecha_confirmado'] ? e(date('d/m/Y H:i', strtotime($fc['fecha_confirmado']))) : '<span class="text-muted">—</span>' ?>
                    </td>
                  <?php else: ?>
                    <td>
                      <div class="d-flex justify-content-between mb-1">
                        <span class="fw-semibold"><?= $fc['confirmados'] ?> / <?= $fc['total_docs'] ?></span>
                        <span class="fw-bold <?= $fc['porcentaje'] === 100 ? 'text-success' : 'text-secondary' ?>"><?= $fc['porcentaje'] ?>%</span>
                      </div>
                      <div class="progress" style="height: 8px;">
                        <div class="progress-bar <?= $fc['porcentaje'] === 100 ? 'bg-success' : 'bg-info' ?>"
                             style="width: <?= $fc['porcentaje'] ?>%"></div>
                      </div>
                    </td>
                  <?php endif; ?>
                  <td class="pe-4">
                    <?= $fc['ultima_vista'] ? e(date('d/m/Y H:i', strtotime($fc['ultima_vista']))) : '<span class="text-muted">Sin actividad</span>' ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

      <?php elseif ($vista === 'documentos'): ?>
        <div class="table-responsive">
          <table class="table table-hover mb-0 small">
            <thead class="table-light text-uppercase text-muted">
              <tr>
                <th class="ps-4">Documento</th>
                <th>Acceso</th>
                <th>Visto por</th>
                <th>Confirmado por</th>
                <th style="min-width: 220px;" class="pe-4">Cumplimiento</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($resumenDocs as $rd): ?>
                <tr>
                  <td class="ps-4">
                    <span class="badge bg-dark me-1"><?= e($rd['doc']['codigo']) ?></span>
                    <strong class="text-dark"><?= e($rd['doc']['titulo']) ?></strong>
                    <span class="text-muted ms-1"><?= e($rd['doc']['version']) ?></span>
                  </td>
                  <td>
                    <?php if (((int) $rd['doc']['es_publico']) === 1): ?>
                      <span class="badge bg-success rounded-pill">Público</span>
                    <?php else: ?>
                      <span class="badge bg-secondary rounded-pill">Interno</span>
                    <?php endif; ?>
                  </td>
                  <td><?= $rd['vistos'] ?> / <?= $rd['total_users'] ?></td>
                  <td class="fw-bold text-success"><?= $rd['confirmados'] ?> / <?= $rd['total_users'] ?></td>
                  <td class="pe-4">
                    <div class="d-flex justify-content-between mb-1">
                      <span class="fw-semibold"><?= $rd['porcentaje'] ?>%</span>
                      <a href="auditoria.php?vista=cumplimiento&doc_id=<?= (int) $rd['doc']['id'] ?>&centro_id=<?= $filtroCentro ?>"
                         class="text-decoration-none fw-semibold" style="color: var(--fh-teal);">Ver detalle</a>
                    </div>
                    <div class="progress" style="height: 8px;">
                      <div class="progress-bar <?= $rd['porcentaje'] === 100 ? 'bg-success' : 'bg-warning' ?>"
                           style="width: <?= $rd['porcentaje'] ?>%"></div>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

      <?php else: ?>
        <div class="p-3 bg-light border-bottom small text-muted">
          Mostrando hasta los <strong>300 eventos más recientes</strong> (la exportación CSV incluye hasta 5.000).
        </div>
        <div class="table-responsive">
          <table class="table table-hover mb-0 small">
            <thead class="table-light text-uppercase text-muted">
              <tr>
                <th class="ps-4">Fecha y hora</th>
                <th>Trabajador</th>
                <th>Centro / Cargo</th>
                <th>Documento</th>
                <th>Acción</th>
                <th class="pe-4">IP</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($historial)): ?>
                <tr>
                  <td colspan="6" class="text-center py-5 text-muted">Aún no hay eventos registrados con esos filtros.</td>
                </tr>
              <?php endif; ?>
              <?php foreach ($historial as $ev): ?>
                <tr>
                  <td class="ps-4 text-nowrap"><?= e(date('d/m/Y H:i:s', strtotime((string) $ev['visto_at']))) ?></td>
                  <td>
                    <div class="fw-bold text-dark"><?= e($ev['nombre_completo'] ?? 'Usuario eliminado') ?></div>
                    <div class="text-muted">CC <?= e($ev['cedula'] ?? '—') ?></div>
                  </td>
                  <td>
                    <div class="fw-semibold"><?= e($ev['centro_nombre'] ?? '—') ?></div>
                    <div class="text-muted"><?= e($ev['cargo'] ?? '—') ?></div>
                  </td>
                  <td>
                    <span class="badge bg-dark me-1"><?= e($ev['codigo']) ?></span>
                    <?= e($ev['titulo']) ?>
                  </td>
                  <td>
                    <?php if (((int) $ev['confirmado_lectura']) === 1): ?>
                      <span class="badge bg-success rounded-pill px-3">Confirmó lectura</span>
                    <?php else: ?>
                      <span class="badge bg-light text-dark border rounded-pill px-3">Visualizó</span>
                    <?php endif; ?>
                  </td>
                  <td class="pe-4 text-muted"><?= e($ev['ip_origen'] ?? '—') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>