<?php
declare(strict_types=1);

date_default_timezone_set('America/Bogota');

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/portal/auth.php';

$resultado = null;
$error     = '';
$radInput  = '';
$mailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ahora = time();
    $bloqueo = (int) ($_SESSION['pqrs_cons_bloqueo'] ?? 0);

    if ($bloqueo > $ahora) {
        $restante = $bloqueo - $ahora;
        $error = "Demasiadas consultas seguidas. Espera {$restante} segundos antes de volver a intentar.";
    } elseif (!verificar_csrf()) {
        $error = 'La sesión del formulario expiró. Recarga la página e inténtalo de nuevo.';
    } else {
        $radInput  = strtoupper(trim((string) ($_POST['radicado'] ?? '')));
        $mailInput = strtolower(trim((string) ($_POST['email'] ?? '')));

        if ($radInput === '' || $mailInput === '' || !filter_var($mailInput, FILTER_VALIDATE_EMAIL)) {
            $error = 'Ingresa tu número de radicado y un correo electrónico válido.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT radicado, tipo, estado, created_at, respondida_at
                 FROM pqrs
                 WHERE radicado = ? AND LOWER(email) = ?
                 LIMIT 1'
            );
            $stmt->execute([$radInput, $mailInput]);
            $fila = $stmt->fetch();

            if (!$fila) {
                $intentos = ((int) ($_SESSION['pqrs_cons_intentos'] ?? 0)) + 1;
                $_SESSION['pqrs_cons_intentos'] = $intentos;
                if ($intentos >= 10) {
                    $_SESSION['pqrs_cons_bloqueo']  = $ahora + 60;
                    $_SESSION['pqrs_cons_intentos'] = 0;
                }
                $error = 'No se encontró una PQRS que coincida con ese número de radicado y correo electrónico.';
            } else {
                unset($_SESSION['pqrs_cons_intentos'], $_SESSION['pqrs_cons_bloqueo']);
                $resultado = $fila;
            }
        }
    }
}

$estadosPublicos = [
    'nueva'      => ['Recibida', 'bg-primary', 'Tu solicitud fue radicada y está pendiente de revisión inicial por nuestro equipo.'],
    'en_proceso' => ['En proceso', 'bg-warning text-dark', 'Nuestro equipo está verificando y tramitando tu solicitud.'],
    'respondida' => ['Respondida', 'bg-success', 'Ya se emitió respuesta al correo electrónico o teléfono registrado.'],
    'cerrada'    => ['Cerrada', 'bg-secondary', 'El trámite de esta solicitud ha finalizado.'],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Consultar Estado de PQRS - Funde Huella</title>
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
      display: flex;
      flex-direction: column;
    }
    .portal-header {
      background: linear-gradient(135deg, var(--fh-dark) 0%, #0f172a 100%);
      border-bottom: 4px solid var(--fh-gold);
    }
    .consulta-card {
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
  <header class="portal-header py-3">
    <div class="container d-flex justify-content-between align-items-center">
      <a href="index.php" class="d-inline-flex align-items-center bg-white px-3 py-1 rounded-3 text-decoration-none">
        <img src="img/newlogofundehuella.jpg" alt="Logo Funde Huella" style="height: 48px; width: auto;">
      </a>
      <a href="index.php#contacto" class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold text-dark">
        Volver a PQRS
      </a>
    </div>
  </header>

  <main class="container flex-grow-1 d-flex align-items-center justify-content-center py-5">
    <div class="card consulta-card p-4 p-md-5 bg-white w-100" style="max-width: 560px;">
      <div class="text-center mb-4">
        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
             style="width: 58px; height: 58px; background-color: rgba(23, 133, 130, 0.12); color: var(--fh-teal);">
          <i class="bi bi-search fs-4"></i>
        </div>
        <h1 class="h4 fw-bold mb-1" style="color: var(--fh-dark);">Consultar estado de PQRS</h1>
        <p class="text-secondary small mb-0">
          Ingresa tu número de radicado y el mismo correo electrónico con el que enviaste tu solicitud.
        </p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger rounded-3 py-2 small">
          <i class="bi bi-exclamation-circle-fill me-1"></i><?= e($error) ?>
        </div>
      <?php endif; ?>

      <form method="POST" autocomplete="off">
        <?= csrf_field() ?>
        <div class="mb-3">
          <label for="radicado" class="form-label fw-semibold small text-dark">Número de radicado</label>
          <input type="text" class="form-control text-uppercase" id="radicado" name="radicado"
                 value="<?= e($radInput) ?>" placeholder="Ej. PQRS-2026-0001" maxlength="25" required>
        </div>
        <div class="mb-4">
          <label for="email" class="form-label fw-semibold small text-dark">Correo electrónico registrado</label>
          <input type="email" class="form-control" id="email" name="email"
                 value="<?= e($mailInput) ?>" placeholder="tucorreo@gmail.com" maxlength="150" required>
        </div>
        <div class="d-grid">
          <button type="submit" class="btn btn-fh-teal btn-lg rounded-pill">
            <i class="bi bi-search me-2"></i>Consultar estado
          </button>
        </div>
      </form>

      <?php if ($resultado !== null): ?>
        <?php [$estTxt, $estCls, $estDesc] = $estadosPublicos[$resultado['estado']] ?? [ucfirst($resultado['estado']), 'bg-secondary', '']; ?>
        <div class="mt-4 p-4 rounded-4 bg-light border">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <span class="fw-bold text-dark"><?= e($resultado['radicado']) ?></span>
            <span class="badge <?= e($estCls) ?> rounded-pill px-3 py-2"><?= e($estTxt) ?></span>
          </div>
          <p class="small text-secondary mb-3"><?= e($estDesc) ?></p>
          <div class="row g-2 small">
            <div class="col-6">
              <span class="text-muted d-block">Tipo</span>
              <strong class="text-dark"><?= e($resultado['tipo']) ?></strong>
            </div>
            <div class="col-6">
              <span class="text-muted d-block">Fecha de radicación</span>
              <strong class="text-dark"><?= e(date('d/m/Y H:i', strtotime((string) $resultado['created_at']))) ?></strong>
            </div>
            <?php if (!empty($resultado['respondida_at'])): ?>
              <div class="col-12 mt-2">
                <span class="text-muted d-block">Fecha de respuesta</span>
                <strong class="text-success"><?= e(date('d/m/Y H:i', strtotime((string) $resultado['respondida_at']))) ?></strong>
              </div>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>