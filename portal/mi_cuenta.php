<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/auth.php';

$usuario = obtener_usuario_actual($pdo);
if ($usuario === null) {
    header('Location: login.php?msg=acceso_restringido');
    exit;
}

// Datos complementarios para el resumen de perfil
$stmt = $pdo->prepare(
    'SELECT fecha_nacimiento, telefono, created_at, aprobado_at FROM usuarios WHERE id = ? LIMIT 1'
);
$stmt->execute([(int) $usuario['id']]);
$detalle = $stmt->fetch() ?: [];

$edadCalculada = !empty($detalle['fecha_nacimiento'])
    ? calcular_edad((string) $detalle['fecha_nacimiento']) . ' años'
    : 'No registrada';

$rolesLegibles = [
    'admin'          => ['Administrador', 'bg-primary'],
    'talento_humano' => ['Talento Humano', 'bg-success'],
    'trabajador'     => ['Trabajador', 'bg-secondary'],
];
[$rolTexto, $rolClase] = $rolesLegibles[$usuario['rol']] ?? ['Trabajador', 'bg-secondary'];

$estadosLegibles = [
    'aprobado'  => ['Aprobado', 'bg-success'],
    'pendiente' => ['Pendiente de aprobación', 'bg-warning text-dark'],
];
[$estadoTexto, $estadoClase] = $estadosLegibles[$usuario['estado']] ?? [ucfirst($usuario['estado']), 'bg-secondary'];

$tieneDocs  = file_exists(__DIR__ . '/documentos.php');
$tieneAdmin = file_exists(__DIR__ . '/admin/usuarios.php');
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mi Cuenta - Portal Funde Huella</title>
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
    .portal-card {
      border: none;
      border-radius: 18px;
      box-shadow: 0 14px 36px rgba(15, 23, 42, 0.08);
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
        <img src="../img/newlogofundehuella.jpg" alt="Logo Funde Huella" style="height: 38px; width: auto;">
      </a>
      <div class="d-flex align-items-center gap-2">
        <a href="../index.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Sitio web</a>
        <form method="POST" action="logout.php" class="m-0">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold text-dark">
            <i class="bi bi-box-arrow-right me-1"></i>Cerrar sesión
          </button>
        </form>
      </div>
    </div>
  </header>

  <main class="container pb-5" style="max-width: 860px;">
    <div class="card portal-card p-4 p-md-5 bg-white">
      <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
          <h1 class="h4 fw-bold mb-1" style="color: var(--fh-dark);">
            Hola, <?= e($usuario['nombre_completo']) ?>
          </h1>
          <p class="text-secondary small mb-0">Resumen de tu cuenta en el Portal Interno de Funde Huella</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
          <span class="badge <?= e($rolClase) ?> rounded-pill px-3 py-2"><?= e($rolTexto) ?></span>
          <span class="badge <?= e($estadoClase) ?> rounded-pill px-3 py-2"><?= e($estadoTexto) ?></span>
        </div>
      </div>

      <?php if ($usuario['estado'] === 'pendiente'): ?>
        <div class="alert alert-warning rounded-3 mb-4">
          <i class="bi bi-hourglass-split me-2"></i>
          <strong>Tu cuenta está pendiente de aprobación.</strong>
          Cuando Talento Humano verifique tus datos, podrás ver los 12 documentos internos del SG-SST.
          Mientras tanto, podrás consultar el Reglamento Interno público en cuanto se habilite el módulo de documentos.
        </div>
      <?php endif; ?>

      <div class="row g-3 mb-4">
        <div class="col-md-4">
          <div class="p-3 bg-light rounded-3 h-100">
            <small class="text-muted d-block">Cédula</small>
            <strong><?= e($usuario['cedula']) ?></strong>
          </div>
        </div>
        <div class="col-md-4">
          <div class="p-3 bg-light rounded-3 h-100">
            <small class="text-muted d-block">Edad</small>
            <strong><?= e($edadCalculada) ?></strong>
          </div>
        </div>
        <div class="col-md-4">
          <div class="p-3 bg-light rounded-3 h-100">
            <small class="text-muted d-block">Centro</small>
            <strong><?= e($usuario['centro_nombre']) ?></strong>
          </div>
        </div>
        <div class="col-md-4">
          <div class="p-3 bg-light rounded-3 h-100">
            <small class="text-muted d-block">Cargo</small>
            <strong><?= e($usuario['cargo']) ?></strong>
          </div>
        </div>
        <div class="col-md-6">
          <div class="p-3 bg-light rounded-3 h-100">
            <small class="text-muted d-block">Correo electrónico</small>
            <strong class="text-break"><?= e($usuario['correo']) ?></strong>
          </div>
        </div>
        <div class="col-md-4">
          <div class="p-3 bg-light rounded-3 h-100">
            <small class="text-muted d-block">Celular</small>
            <strong><?= e($detalle['telefono'] ?? 'No registrado') ?></strong>
          </div>
        </div>
      </div>

      <div class="d-flex flex-wrap gap-3 pt-2 border-top">
        <?php if ($tieneDocs): ?>
          <a href="documentos.php" class="btn btn-fh-teal rounded-pill px-4">
            <i class="bi bi-file-earmark-pdf-fill me-2"></i>Ver documentos SG-SST
          </a>
        <?php else: ?>
          <button type="button" class="btn btn-secondary rounded-pill px-4" disabled>
            <i class="bi bi-file-earmark-pdf-fill me-2"></i>Documentos SG-SST (Fase 3)
          </button>
        <?php endif; ?>

        <?php if (puede_gestionar_panel($usuario)): ?>
          <?php if ($tieneAdmin): ?>
            <a href="admin/usuarios.php" class="btn btn-outline-primary rounded-pill px-4">
              <i class="bi bi-people-fill me-2"></i>Panel de aprobación
            </a>
          <?php else: ?>
            <button type="button" class="btn btn-outline-secondary rounded-pill px-4" disabled>
              <i class="bi bi-people-fill me-2"></i>Panel de aprobación (Fase 4)
            </button>
          <?php endif; ?>
        <?php endif; ?>
      </div>
    </div>
  </main>
</body>
</html>