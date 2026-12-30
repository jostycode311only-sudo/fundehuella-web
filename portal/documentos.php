<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/auth.php';

$usuario         = obtener_usuario_actual($pdo);
$usuarioAprobado = es_aprobado($usuario);
$esGestion       = puede_gestionar_panel($usuario);
$esPendiente     = $usuario !== null && $usuario['estado'] === 'pendiente';

// Consultar únicamente los documentos permitidos para este rol
if ($esGestion) {
    $todos = $pdo->query(
        'SELECT id, codigo, grupo, titulo, categoria, version, es_publico, nivel_acceso
         FROM documentos_sst
         WHERE activo = 1
         ORDER BY grupo ASC, es_publico DESC, codigo ASC'
    )->fetchAll();
} elseif ($usuarioAprobado) {
    $todos = $pdo->query(
        "SELECT id, codigo, grupo, titulo, categoria, version, es_publico, nivel_acceso
         FROM documentos_sst
         WHERE activo = 1 AND nivel_acceso IN ('publico', 'trabajador')
         ORDER BY grupo ASC, es_publico DESC, codigo ASC"
    )->fetchAll();
} else {
    $todos = $pdo->query(
        "SELECT id, codigo, grupo, titulo, categoria, version, es_publico, nivel_acceso
         FROM documentos_sst
         WHERE activo = 1 AND nivel_acceso = 'publico'
         ORDER BY grupo ASC, codigo ASC"
    )->fetchAll();
}

$docsSst  = array_values(array_filter($todos, static fn(array $d): bool => $d['grupo'] === 'SST'));
$docsEsal = array_values(array_filter($todos, static fn(array $d): bool => $d['grupo'] === 'ESAL'));

$totalSstPrivados = (int) $pdo->query(
    "SELECT COUNT(*) FROM documentos_sst WHERE activo = 1 AND grupo = 'SST' AND nivel_acceso = 'trabajador'"
)->fetchColumn();

// Avance de lectura contabilizado únicamente sobre SG-SST
$confirmados = [];
if ($usuarioAprobado) {
    $stmtConf = $pdo->prepare(
        "SELECT l.documento_id, MAX(l.visto_at) AS fecha_confirmacion
         FROM logs_lectura l
         INNER JOIN documentos_sst d ON d.id = l.documento_id
         WHERE l.usuario_id = ? AND l.confirmado_lectura = 1 AND d.grupo = 'SST'
         GROUP BY l.documento_id"
    );
    $stmtConf->execute([(int) $usuario['id']]);
    foreach ($stmtConf->fetchAll() as $fila) {
        $confirmados[(int) $fila['documento_id']] = (string) $fila['fecha_confirmacion'];
    }
}

$totalConfirmadosSst = count($confirmados);
$totalSstVisibles    = count($docsSst);

$categoriasLabel = [
    'Politica'    => ['Política', 'bg-primary bg-opacity-10 text-primary'],
    'Manual'      => ['Manual', 'bg-info bg-opacity-10 text-info-emphasis'],
    'Protocolo'   => ['Protocolo', 'bg-danger bg-opacity-10 text-danger'],
    'Reglamento'  => ['Reglamento', 'bg-warning bg-opacity-25 text-dark'],
    'Objetivos'   => ['Objetivos', 'bg-success bg-opacity-10 text-success'],
    'Informe'     => ['Informe', 'bg-success bg-opacity-10 text-success'],
    'Financiero'  => ['Financiero', 'bg-primary bg-opacity-10 text-primary'],
    'Certificado' => ['Certificado', 'bg-info bg-opacity-10 text-info-emphasis'],
    'Acta'        => ['Acta', 'bg-warning bg-opacity-25 text-dark'],
    'Estatutos'   => ['Estatutos', 'bg-secondary bg-opacity-10 text-dark'],
];

$badgeAcceso = static function (string $nivel): array {
    return match ($nivel) {
        'publico' => ['Público', 'bg-success', 'bi-globe2'],
        'gestion' => ['Solo Admin y TH', 'bg-danger', 'bi-lock-fill'],
        default   => ['Interno', 'bg-dark', 'bi-shield-lock'],
    };
};

$renderTarjeta = static function (array $doc) use ($categoriasLabel, $badgeAcceso, $usuarioAprobado, $confirmados): void {
    $idDoc     = (int) $doc['id'];
    $catClave  = (string) $doc['categoria'];
    $nivel     = (string) $doc['nivel_acceso'];
    $esSst     = $doc['grupo'] === 'SST';
    [$catTexto, $catClase] = $categoriasLabel[$catClave] ?? [$catClave, 'bg-light text-dark'];
    [$accTexto, $accClase, $accIcon] = $badgeAcceso($nivel);
    $estaConf  = $esSst && isset($confirmados[$idDoc]);
    $textoBus  = mb_strtolower($doc['codigo'] . ' ' . $doc['titulo'], 'UTF-8');
    ?>
    <div class="col-md-6 col-lg-4 doc-item" data-texto="<?= e($textoBus) ?>">
      <div class="card doc-card bg-white h-100 p-4 d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
          <span class="badge <?= e($catClase) ?> rounded-pill px-3 py-2"><?= e($catTexto) ?></span>
          <span class="badge <?= e($accClase) ?> rounded-pill px-2 py-1">
            <i class="bi <?= e($accIcon) ?> me-1"></i><?= e($accTexto) ?>
          </span>
        </div>

        <div class="small text-muted fw-semibold mb-1">
          <?= e($doc['codigo']) ?> &middot; <?= e($doc['version']) ?>
        </div>
        <h3 class="h6 fw-bold text-dark mb-3 flex-grow-1"><?= e($doc['titulo']) ?></h3>

        <?php if ($usuarioAprobado && $esSst): ?>
          <div class="mb-3">
            <?php if ($estaConf): ?>
              <span class="small text-success fw-semibold">
                <i class="bi bi-check-circle-fill me-1"></i>
                Lectura confirmada (<?= e(date('d/m/Y', strtotime($confirmados[$idDoc]))) ?>)
              </span>
            <?php else: ?>
              <span class="small text-muted">
                <i class="bi bi-clock me-1"></i>Pendiente por confirmar lectura
              </span>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <a href="visor.php?id=<?= $idDoc ?>" class="btn btn-fh-teal rounded-pill w-100 mt-auto">
          <i class="bi bi-eye-fill me-2"></i>Ver documento
        </a>
      </div>
    </div>
    <?php
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Centro Documental - Funde Huella</title>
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
    .doc-card {
      border: none;
      border-radius: 16px;
      border-top: 4px solid transparent;
      box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
      transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    }
    .doc-card:hover {
      transform: translateY(-4px);
      border-top-color: var(--fh-teal);
      box-shadow: 0 14px 30px rgba(15, 23, 42, 0.12);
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
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
      <a href="../index.php" class="d-inline-flex align-items-center bg-white px-3 py-1 rounded-3 text-decoration-none">
        <img src="../img/newlogofundehuella.jpg" alt="Logo Funde Huella" style="height: 48px; width: auto;">
      </a>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if ($usuario !== null): ?>
          <?php if ($esGestion): ?>
            <a href="admin/usuarios.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
              <i class="bi bi-people-fill me-1"></i>Panel
            </a>
          <?php endif; ?>
          <a href="mi_cuenta.php" class="btn btn-sm btn-outline-light rounded-pill px-3">
            <i class="bi bi-person-circle me-1"></i>Mi cuenta
          </a>
          <form method="POST" action="logout.php" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold text-dark">
              <i class="bi bi-box-arrow-right me-1"></i>Salir
            </button>
          </form>
        <?php else: ?>
          <a href="login.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Iniciar sesión</a>
          <a href="registro.php" class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold text-dark">Registrarme</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="container pb-5">
    <div class="bg-white rounded-4 shadow-sm p-4 mb-4">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <span class="badge rounded-pill px-3 py-2 text-uppercase mb-2"
                style="background-color: rgba(23, 133, 130, 0.12); color: var(--fh-teal);">
            Centro Documental Funde Huella
          </span>
          <h1 class="h3 fw-bold mb-1" style="color: var(--fh-dark);">Documentación Institucional y SG-SST</h1>
          <p class="text-secondary small mb-0">
            Visualización protegida en línea. Cada cuenta visualiza únicamente los documentos autorizados para su rol.
          </p>
        </div>

        <?php if ($usuarioAprobado): ?>
          <div class="text-md-end bg-light rounded-3 px-4 py-3 border">
            <small class="text-muted d-block">Tu avance SG-SST</small>
            <strong class="fs-5" style="color: var(--fh-teal);">
              <?= $totalConfirmadosSst ?> / <?= $totalSstVisibles ?>
            </strong>
            <small class="text-secondary d-block">confirmados</small>
          </div>
        <?php endif; ?>
      </div>

      <?php if ($esPendiente): ?>
        <div class="alert alert-warning rounded-3 mt-3 mb-0">
          <i class="bi bi-hourglass-split me-2"></i>
          <strong>Cuenta pendiente de aprobación.</strong> Por ahora solo puedes ver los documentos públicos.
          Cuando Talento Humano apruebe tu registro se habilitarán los <strong><?= $totalSstPrivados ?> documentos internos del SG-SST</strong>.
        </div>
      <?php elseif ($usuario === null): ?>
        <div class="alert alert-info rounded-3 mt-3 mb-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div>
            <i class="bi bi-lock-fill me-2"></i>
            Mostrando únicamente los <strong>2 documentos públicos</strong>. Si perteneces a Funde Huella, inicia sesión para ver la documentación asignada a tu rol.
          </div>
          <div class="d-flex gap-2">
            <a href="login.php" class="btn btn-sm btn-fh-teal rounded-pill px-3">Iniciar sesión</a>
            <a href="registro.php" class="btn btn-sm btn-outline-dark rounded-pill px-3">Registrarme</a>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <?php if (count($todos) > 2): ?>
      <div class="bg-white rounded-4 shadow-sm p-3 mb-4">
        <div class="input-group">
          <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-muted"></i></span>
          <input type="search" id="buscadorDoc" class="form-control border-start-0"
                 placeholder="Buscar en SG-SST y ESAL por código o título...">
        </div>
      </div>
    <?php endif; ?>

    <!-- Bloque 1: ESAL (Antiguos) -->
    <section class="mb-5 seccion-docs">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <h2 class="h5 fw-bold mb-0" style="color: var(--fh-dark);">
            <i class="bi bi-building-check me-2" style="color: var(--fh-teal);"></i>Documentos Institucionales y ESAL
          </h2>
          <small class="text-muted">
            <?= $esGestion
              ? 'Acceso completo de Dirección: ves el Informe de Gestión público y los 9 documentos confidenciales.'
              : 'Únicamente el Informe de Gestión está habilitado para consulta pública.' ?>
          </small>
        </div>
        <span class="badge bg-white text-dark border rounded-pill px-3 py-2"><?= count($docsEsal) ?> documento(s)</span>
      </div>
      <div class="row g-4">
        <?php foreach ($docsEsal as $doc): ?>
          <?php $renderTarjeta($doc); ?>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Bloque 2: SG-SST (Nuevos) -->
    <section class="seccion-docs">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
          <h2 class="h5 fw-bold mb-0" style="color: var(--fh-dark);">
            <i class="bi bi-shield-check me-2" style="color: var(--fh-teal);"></i>Documentación SG-SST
          </h2>
          <small class="text-muted">
            <?= $usuarioAprobado
              ? 'Políticas, manuales, protocolos y reglamentos internos del sistema de gestión.'
              : 'Únicamente el Reglamento Interno de Trabajo está habilitado para consulta pública.' ?>
          </small>
        </div>
        <span class="badge bg-white text-dark border rounded-pill px-3 py-2"><?= count($docsSst) ?> documento(s)</span>
      </div>
      <div class="row g-4">
        <?php foreach ($docsSst as $doc): ?>
          <?php $renderTarjeta($doc); ?>
        <?php endforeach; ?>
      </div>
    </section>

    <div id="sinResultados" class="text-center py-5 d-none">
      <i class="bi bi-file-earmark-x fs-1 text-muted d-block mb-2"></i>
      <p class="text-secondary mb-0">No se encontraron documentos con ese criterio.</p>
    </div>
  </main>

  <script>
    const buscador = document.getElementById('buscadorDoc');
    const secciones = document.querySelectorAll('.seccion-docs');
    const sinResultados = document.getElementById('sinResultados');

    if (buscador) {
      buscador.addEventListener('input', () => {
        const q = buscador.value.trim().toLocaleLowerCase('es-CO');
        let totalVisibles = 0;

        secciones.forEach((sec) => {
          const cards = sec.querySelectorAll('.doc-item');
          let secVisibles = 0;
          cards.forEach((card) => {
            const match = q === '' || (card.dataset.texto || '').includes(q);
            card.classList.toggle('d-none', !match);
            if (match) secVisibles++;
          });
          sec.classList.toggle('d-none', secVisibles === 0);
          totalVisibles += secVisibles;
        });

        if (sinResultados) {
          sinResultados.classList.toggle('d-none', totalVisibles > 0);
        }
      });
    }
  </script>
</body>
</html>