<?php
declare(strict_types=1);

date_default_timezone_set('America/Bogota');

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/auth.php';

$docId     = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$docCodigo = strtoupper(trim((string) ($_GET['codigo'] ?? '')));

if ($docId !== false && $docId !== null && $docId > 0) {
    $stmt = $pdo->prepare(
        'SELECT id, codigo, grupo, titulo, categoria, version, es_publico, nivel_acceso
         FROM documentos_sst WHERE id = ? AND activo = 1 LIMIT 1'
    );
    $stmt->execute([$docId]);
} elseif ($docCodigo !== '' && preg_match('/^[A-Z0-9-]{3,30}$/', $docCodigo)) {
    $stmt = $pdo->prepare(
        'SELECT id, codigo, grupo, titulo, categoria, version, es_publico, nivel_acceso
         FROM documentos_sst WHERE codigo = ? AND activo = 1 LIMIT 1'
    );
    $stmt->execute([$docCodigo]);
} else {
    header('Location: documentos.php');
    exit;
}

$doc = $stmt->fetch();
if (!$doc) {
    http_response_code(404);
    exit('El documento solicitado no existe o fue deshabilitado.');
}

$docId           = (int) $doc['id'];
$usuario         = obtener_usuario_actual($pdo);
$usuarioAprobado = es_aprobado($usuario);
$esSst           = ((string) $doc['grupo']) === 'SST';

// Control de acceso unificado (publico / trabajador / gestion)
if (!puede_ver_documento($doc, $usuario)) {
    if ($usuario === null) {
        header('Location: login.php?msg=acceso_restringido');
        exit;
    }
    header('Location: documentos.php');
    exit;
}

$ipOrigen = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
$avisoConfirmacion = isset($_GET['confirmado']) && $_GET['confirmado'] === '1';

// Confirmación explícita de lectura (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'confirmar_lectura') {
    if ($usuarioAprobado && $esSst && verificar_csrf()) {
        $stmtExiste = $pdo->prepare(
            'SELECT id FROM logs_lectura
             WHERE usuario_id = ? AND documento_id = ? AND confirmado_lectura = 1
             LIMIT 1'
        );
        $stmtExiste->execute([(int) $usuario['id'], $docId]);

        if (!$stmtExiste->fetch()) {
            $stmtIns = $pdo->prepare(
                'INSERT INTO logs_lectura (usuario_id, documento_id, confirmado_lectura, ip_origen)
                 VALUES (?, ?, 1, ?)'
            );
            $stmtIns->execute([
                (int) $usuario['id'],
                $docId,
                $ipOrigen !== '' ? $ipOrigen : null,
            ]);
        }

        header("Location: visor.php?id={$docId}&confirmado=1");
        exit;
    }
}

// Registrar visita de usuarios autenticados (evita duplicados dentro de 15 minutos)
if ($usuario !== null) {
    $stmtReciente = $pdo->prepare(
        'SELECT id FROM logs_lectura
         WHERE usuario_id = ? AND documento_id = ? AND confirmado_lectura = 0
           AND visto_at >= (NOW() - INTERVAL 15 MINUTE)
         LIMIT 1'
    );
    $stmtReciente->execute([(int) $usuario['id'], $docId]);
    if (!$stmtReciente->fetch()) {
        $pdo->prepare(
            'INSERT INTO logs_lectura (usuario_id, documento_id, confirmado_lectura, ip_origen)
             VALUES (?, ?, 0, ?)'
        )->execute([
            (int) $usuario['id'],
            $docId,
            $ipOrigen !== '' ? $ipOrigen : null,
        ]);
    }
}

// Consultar si ya confirmó lectura de este documento
$fechaConfirmado = null;
if ($usuarioAprobado) {
    $stmtConf = $pdo->prepare(
        'SELECT MAX(visto_at) AS fecha_confirmacion
         FROM logs_lectura
         WHERE usuario_id = ? AND documento_id = ? AND confirmado_lectura = 1'
    );
    $stmtConf->execute([(int) $usuario['id'], $docId]);
    $resConf = $stmtConf->fetchColumn();
    if ($resConf) {
        $fechaConfirmado = (string) $resConf;
    }
}

// Texto dinámico de la marca de agua
$fechaHoraMarca = date('d/m/Y H:i');
if ($usuario !== null) {
    $marcaLinea1 = $usuario['nombre_completo'] . ' · CC ' . $usuario['cedula'];
    $marcaLinea2 = $usuario['centro_nombre'] . ' · ' . $fechaHoraMarca;
} else {
    $marcaLinea1 = 'CONSULTA PÚBLICA · FUNDE HUELLA';
    $marcaLinea2 = 'DOCUMENTO DE SOLO LECTURA · ' . $fechaHoraMarca;
}

$streamUrl = 'stream_pdf.php?id=' . $docId;
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($doc['codigo']) ?> - Visor Funde Huella</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    :root {
      --fh-dark: #0f172a;
      --fh-bar: #1e293b;
      --fh-teal: #178582;
      --fh-gold: #eab308;
    }
    body {
      background-color: #334155;
      color: #f8fafc;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
      user-select: none;
      -webkit-user-select: none;
    }
    .viewer-topbar {
      background-color: var(--fh-dark);
      border-bottom: 3px solid var(--fh-gold);
      position: sticky;
      top: 0;
      z-index: 1030;
    }
    .viewer-controls {
      background-color: var(--fh-bar);
      border-bottom: 1px solid rgba(255, 255, 255, 0.1);
      position: sticky;
      top: 67px;
      z-index: 1020;
    }
    .viewer-stage {
      flex-grow: 1;
      overflow: auto;
      padding: 24px 12px 48px;
      display: flex;
      justify-content: center;
      align-items: flex-start;
    }
    .canvas-shell {
      position: relative;
      background-color: #ffffff;
      border-radius: 6px;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
      overflow: hidden;
      display: inline-block;
    }
    #pdfCanvas {
      display: block;
      max-width: 100%;
      height: auto;
      pointer-events: none;
    }
    .watermark-layer {
      position: absolute;
      inset: 0;
      pointer-events: none;
      background-repeat: repeat;
      background-position: center;
      z-index: 5;
    }
    .page-input {
      width: 58px;
      text-align: center;
      padding: 2px 6px;
      background-color: #0f172a;
      color: #ffffff;
      border: 1px solid #475569;
      border-radius: 6px;
      font-size: 0.9rem;
    }
    .viewer-footer {
      background-color: var(--fh-dark);
      border-top: 1px solid rgba(255, 255, 255, 0.12);
    }
    /* Bloqueo de impresión */
    @media print {
      body * {
        display: none !important;
      }
      body::after {
        content: "La impresión y descarga de documentos internos de Funde Huella están deshabilitadas.";
        display: block;
        color: #111827;
        font-family: Arial, sans-serif;
        font-size: 18px;
        text-align: center;
        padding: 80px 24px;
      }
    }
  </style>
</head>
<body oncontextmenu="return false;">
  <!-- Barra superior -->
  <header class="viewer-topbar py-2 px-3">
    <div class="container-fluid d-flex flex-wrap justify-content-between align-items-center gap-2">
      <div class="d-flex align-items-center gap-3 min-w-0">
        <a href="documentos.php" class="btn btn-sm btn-outline-light rounded-pill px-3 flex-shrink-0">
          <i class="bi bi-arrow-left me-1"></i>Documentos
        </a>
        <div class="text-truncate">
          <span class="badge bg-warning text-dark me-1"><?= e($doc['codigo']) ?></span>
          <strong class="small text-white"><?= e($doc['titulo']) ?></strong>
          <span class="small text-white-50 ms-1"><?= e($doc['version']) ?></span>
        </div>
      </div>

      <span class="badge rounded-pill px-3 py-2 bg-secondary bg-opacity-50 text-light small d-none d-md-inline-flex align-items-center gap-1">
        <i class="bi bi-shield-lock-fill text-warning"></i>Solo lectura (sin descarga)
      </span>
    </div>
  </header>

  <!-- Controles de navegación y zoom -->
  <div class="viewer-controls py-2 px-3">
    <div class="container-fluid d-flex flex-wrap justify-content-center align-items-center gap-2 gap-md-3">
      <div class="btn-group btn-group-sm" role="group" aria-label="Paginación">
        <button type="button" class="btn btn-outline-light" id="btnPrev" disabled>
          <i class="bi bi-chevron-left"></i> Anterior
        </button>
        <button type="button" class="btn btn-outline-light" id="btnNext" disabled>
          Siguiente <i class="bi bi-chevron-right"></i>
        </button>
      </div>

      <div class="d-flex align-items-center gap-2 small">
        <span>Página</span>
        <input type="number" id="inputPagina" class="page-input" value="1" min="1" disabled>
        <span>de <strong id="totalPaginas">-</strong></span>
      </div>

      <div class="btn-group btn-group-sm" role="group" aria-label="Zoom">
        <button type="button" class="btn btn-outline-light" id="btnZoomOut" title="Alejar">
          <i class="bi bi-zoom-out"></i>
        </button>
        <span class="btn btn-dark disabled text-white" id="zoomTexto">100%</span>
        <button type="button" class="btn btn-outline-light" id="btnZoomIn" title="Acercar">
          <i class="bi bi-zoom-in"></i>
        </button>
        <button type="button" class="btn btn-outline-light" id="btnAjustar" title="Ajustar al ancho">
          <i class="bi bi-arrows-expand-vertical"></i> Ajustar
        </button>
      </div>

      <button type="button" class="btn btn-sm btn-outline-warning" id="btnPantallaCompleta" title="Pantalla completa">
        <i class="bi bi-fullscreen"></i>
      </button>
    </div>
  </div>

  <?php if ($avisoConfirmacion): ?>
    <div class="container mt-3">
      <div class="alert alert-success alert-dismissible fade show py-2 rounded-3 mb-0" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>
        <strong>¡Lectura confirmada!</strong> Tu registro quedó guardado como evidencia de consulta SG-SST.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
      </div>
    </div>
  <?php endif; ?>

  <!-- Escenario del PDF -->
  <main class="viewer-stage" id="viewerStage">
    <div id="estadoCarga" class="text-center py-5">
      <div class="spinner-border text-warning mb-3" role="status"></div>
      <p class="mb-0 text-light">Cargando documento de forma segura...</p>
    </div>

    <div id="cajaError" class="alert alert-danger rounded-4 d-none" style="max-width: 560px;" role="alert">
      <h2 class="h6 fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i>No se pudo abrir el documento</h2>
      <p class="small mb-2" id="textoError">Verifica que el archivo PDF exista en la carpeta protegida.</p>
      <a href="documentos.php" class="btn btn-sm btn-outline-danger rounded-pill px-3">Volver al listado</a>
    </div>

    <div class="canvas-shell d-none" id="canvasShell">
      <canvas id="pdfCanvas"></canvas>
      <div class="watermark-layer" id="watermarkLayer" aria-hidden="true"></div>
    </div>
  </main>

  <!-- Barra inferior: confirmación de lectura para auditoría SG-SST -->
  <footer class="viewer-footer py-3 px-3">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
      <small class="text-white-50">
        Visualizando como: <strong class="text-white"><?= e($usuario !== null ? $usuario['nombre_completo'] : 'Visitante público') ?></strong>
      </small>

      <?php if ($usuarioAprobado && $esSst): ?>
        <?php if ($fechaConfirmado !== null): ?>
          <span class="badge bg-success rounded-pill px-3 py-2">
            <i class="bi bi-check2-circle me-1"></i>
            Lectura confirmada el <?= e(date('d/m/Y H:i', strtotime($fechaConfirmado))) ?>
          </span>
        <?php else: ?>
          <form method="POST" class="m-0">
            <?= csrf_field() ?>
            <input type="hidden" name="accion" value="confirmar_lectura">
            <button type="submit" class="btn btn-sm btn-warning fw-bold text-dark rounded-pill px-4">
              <i class="bi bi-check2-square me-1"></i>Confirmo que leí y comprendí este documento
            </button>
          </form>
        <?php endif; ?>
      <?php else: ?>
        <small class="text-white-50">Documento público de consulta · Funde Huella</small>
      <?php endif; ?>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <!-- PDF.js v3.11.174 (compilación clásica compatible con XAMPP / Hostinger) -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
  <script>
    pdfjsLib.GlobalWorkerOptions.workerSrc =
      'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

    const streamUrl  = <?= json_encode($streamUrl, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const marca1     = <?= json_encode($marcaLinea1, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    const marca2     = <?= json_encode($marcaLinea2, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

    const canvas       = document.getElementById('pdfCanvas');
    const ctx          = canvas.getContext('2d');
    const canvasShell  = document.getElementById('canvasShell');
    const estadoCarga  = document.getElementById('estadoCarga');
    const cajaError    = document.getElementById('cajaError');
    const textoError   = document.getElementById('textoError');
    const viewerStage  = document.getElementById('viewerStage');

    const btnPrev      = document.getElementById('btnPrev');
    const btnNext      = document.getElementById('btnNext');
    const inputPagina  = document.getElementById('inputPagina');
    const totalPagEl   = document.getElementById('totalPaginas');
    const btnZoomIn    = document.getElementById('btnZoomIn');
    const btnZoomOut   = document.getElementById('btnZoomOut');
    const btnAjustar   = document.getElementById('btnAjustar');
    const zoomTexto    = document.getElementById('zoomTexto');
    const btnFull      = document.getElementById('btnPantallaCompleta');

    let pdfDoc       = null;
    let paginaActual = 1;
    let escalaActual = 1.0;
    let renderTask   = null;
    let anchoBaseDoc = 612;

    function escapeXml(str) {
      return String(str).replace(/[<>&"']/g, (ch) => ({
        '<': '&lt;', '>': '&gt;', '&': '&amp;', '"': '&quot;', "'": '&apos;'
      }[ch]));
    }

    function aplicarMarcaAgua(linea1, linea2) {
      const svg = `
        <svg xmlns="http://www.w3.org/2000/svg" width="380" height="240" viewBox="0 0 380 240">
          <g transform="rotate(-24 190 120)" fill="rgba(15, 23, 42, 0.14)" font-family="Arial, sans-serif" text-anchor="middle">
            <text x="190" y="108" font-size="14" font-weight="700">${escapeXml(linea1)}</text>
            <text x="190" y="128" font-size="12" font-weight="600">${escapeXml(linea2)}</text>
          </g>
        </svg>`;
      const layer = document.getElementById('watermarkLayer');
      if (layer) {
        layer.style.backgroundImage = `url("data:image/svg+xml;charset=utf-8,${encodeURIComponent(svg)}")`;
      }
    }

    function actualizarControles() {
      if (!pdfDoc) return;
      inputPagina.value = paginaActual;
      btnPrev.disabled = paginaActual <= 1;
      btnNext.disabled = paginaActual >= pdfDoc.numPages;
      zoomTexto.textContent = `${Math.round(escalaActual * 100)}%`;
    }

    function calcularEscalaAjustada() {
      const anchoDisponible = Math.max(viewerStage.clientWidth - 36, 280);
      return Math.min(Math.max(anchoDisponible / anchoBaseDoc, 0.5), 1.6);
    }

    async function renderizarPagina(num) {
      if (!pdfDoc) return;
      paginaActual = Math.min(Math.max(1, num), pdfDoc.numPages);
      actualizarControles();

      if (renderTask) {
        renderTask.cancel();
      }

      const page = await pdfDoc.getPage(paginaActual);
      const outputScale = Math.min(window.devicePixelRatio || 1, 2);
      const viewport = page.getViewport({ scale: escalaActual });

      canvas.width  = Math.floor(viewport.width * outputScale);
      canvas.height = Math.floor(viewport.height * outputScale);
      canvas.style.width  = Math.floor(viewport.width) + 'px';
      canvas.style.height = Math.floor(viewport.height) + 'px';

      const transform = outputScale !== 1
        ? [outputScale, 0, 0, outputScale, 0, 0]
        : null;

      renderTask = page.render({
        canvasContext: ctx,
        transform,
        viewport,
      });

      try {
        await renderTask.promise;
        renderTask = null;
      } catch (err) {
        if (err && err.name !== 'RenderingCancelledException') {
          console.error('Error al renderizar página:', err);
        }
      }
    }

    function mostrarError(msg) {
      estadoCarga.classList.add('d-none');
      canvasShell.classList.add('d-none');
      textoError.textContent = msg;
      cajaError.classList.remove('d-none');
    }

    // Bloqueos disuasorios contra descarga/impresión rápida
    document.addEventListener('keydown', (e) => {
      const ctrl = e.ctrlKey || e.metaKey;
      if (ctrl && ['s', 'p'].includes(e.key.toLowerCase())) {
        e.preventDefault();
        return;
      }
      if (!pdfDoc) return;
      if (document.activeElement !== inputPagina) {
        if (e.key === 'ArrowLeft' && paginaActual > 1) {
          renderizarPagina(paginaActual - 1);
        } else if (e.key === 'ArrowRight' && paginaActual < pdfDoc.numPages) {
          renderizarPagina(paginaActual + 1);
        }
      }
    });

    btnPrev.addEventListener('click', () => renderizarPagina(paginaActual - 1));
    btnNext.addEventListener('click', () => renderizarPagina(paginaActual + 1));

    inputPagina.addEventListener('change', () => {
      const val = parseInt(inputPagina.value, 10);
      if (!Number.isNaN(val)) {
        renderizarPagina(val);
      }
    });

    btnZoomIn.addEventListener('click', () => {
      if (!pdfDoc) return;
      escalaActual = Math.min(escalaActual + 0.2, 2.5);
      renderizarPagina(paginaActual);
    });

    btnZoomOut.addEventListener('click', () => {
      if (!pdfDoc) return;
      escalaActual = Math.max(escalaActual - 0.2, 0.5);
      renderizarPagina(paginaActual);
    });

    btnAjustar.addEventListener('click', () => {
      if (!pdfDoc) return;
      escalaActual = calcularEscalaAjustada();
      renderizarPagina(paginaActual);
    });

    btnFull.addEventListener('click', () => {
      if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen?.();
      } else {
        document.exitFullscreen?.();
      }
    });

    // Cargar PDF mediante stream_pdf.php con cabecera de verificación
    aplicarMarcaAgua(marca1, marca2);

    pdfjsLib.getDocument({
      url: streamUrl,
      withCredentials: true,
      httpHeaders: { 'X-Requested-With': 'FundeHuellaViewer' },
      disableRange: true,
      disableStream: true,
    }).promise.then(async (pdf) => {
      pdfDoc = pdf;
      totalPagEl.textContent = pdf.numPages;
      inputPagina.max = pdf.numPages;
      inputPagina.disabled = false;

      const primeraPagina = await pdf.getPage(1);
      anchoBaseDoc = primeraPagina.getViewport({ scale: 1.0 }).width;
      escalaActual = calcularEscalaAjustada();

      estadoCarga.classList.add('d-none');
      canvasShell.classList.remove('d-none');
      await renderizarPagina(1);
    }).catch((err) => {
      console.error('Error cargando PDF:', err);
      mostrarError('No se pudo cargar el archivo PDF. Verifica que ya esté convertido y guardado en private_docs/sst/ con el nombre registrado en la base de datos.');
    });
  </script>
</body>
</html>