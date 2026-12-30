<?php
declare(strict_types=1);

date_default_timezone_set('America/Bogota');

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/auth.php';

$usuario = obtener_usuario_actual($pdo);
if ($usuario === null) {
    header('Location: login.php?msg=acceso_restringido');
    exit;
}

// Procesamiento de cambio de contraseña propio
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'cambiar_password') {
    $ahora        = time();
    $bloqueoHasta = (int) ($_SESSION['pass_bloqueo_hasta'] ?? 0);

    if ($bloqueoHasta > $ahora) {
        $restante = $bloqueoHasta - $ahora;
        $_SESSION['flash_pass'] = [
            'tipo'  => 'danger',
            'texto' => "Demasiados intentos fallidos. Espera {$restante} segundos antes de intentar de nuevo.",
        ];
    } elseif (!verificar_csrf()) {
        $_SESSION['flash_pass'] = [
            'tipo'  => 'danger',
            'texto' => 'El token de seguridad expiró. Recarga la página e inténtalo de nuevo.',
        ];
    } else {
        $passActual  = (string) ($_POST['password_actual'] ?? '');
        $passNueva   = (string) ($_POST['password_nueva'] ?? '');
        $passConfirm = (string) ($_POST['password_confirm'] ?? '');

        if ($passActual === '' || $passNueva === '' || $passConfirm === '') {
            $_SESSION['flash_pass'] = [
                'tipo'  => 'danger',
                'texto' => 'Completa los tres campos de contraseña.',
            ];
        } elseif (strlen($passNueva) < 8) {
            $_SESSION['flash_pass'] = [
                'tipo'  => 'danger',
                'texto' => 'La nueva contraseña debe tener mínimo 8 caracteres.',
            ];
        } elseif (strlen($passNueva) > 72) {
            $_SESSION['flash_pass'] = [
                'tipo'  => 'danger',
                'texto' => 'La nueva contraseña no puede superar los 72 caracteres.',
            ];
        } elseif ($passNueva !== $passConfirm) {
            $_SESSION['flash_pass'] = [
                'tipo'  => 'danger',
                'texto' => 'La nueva contraseña y su confirmación no coinciden.',
            ];
        } elseif ($passNueva === $passActual) {
            $_SESSION['flash_pass'] = [
                'tipo'  => 'warning',
                'texto' => 'La nueva contraseña debe ser diferente a la actual.',
            ];
        } else {
            $stmtHash = $pdo->prepare('SELECT password_hash FROM usuarios WHERE id = ? LIMIT 1');
            $stmtHash->execute([(int) $usuario['id']]);
            $hashActual = (string) ($stmtHash->fetchColumn() ?: '');

            if ($hashActual === '' || !password_verify($passActual, $hashActual)) {
                $intentos = ((int) ($_SESSION['pass_intentos'] ?? 0)) + 1;
                $_SESSION['pass_intentos'] = $intentos;

                if ($intentos >= 5) {
                    $_SESSION['pass_bloqueo_hasta'] = $ahora + 60;
                    $_SESSION['pass_intentos']      = 0;
                    $_SESSION['flash_pass'] = [
                        'tipo'  => 'danger',
                        'texto' => 'Contraseña actual incorrecta. Por seguridad, espera 60 segundos antes de reintentar.',
                    ];
                } else {
                    $_SESSION['flash_pass'] = [
                        'tipo'  => 'danger',
                        'texto' => 'La contraseña actual no es correcta.',
                    ];
                }
            } else {
                $nuevoHash = password_hash($passNueva, PASSWORD_DEFAULT);
                $stmtUpd   = $pdo->prepare('UPDATE usuarios SET password_hash = ? WHERE id = ?');
                $stmtUpd->execute([$nuevoHash, (int) $usuario['id']]);

                unset($_SESSION['pass_intentos'], $_SESSION['pass_bloqueo_hasta']);
                session_regenerate_id(true);

                $_SESSION['flash_pass'] = [
                    'tipo'  => 'success',
                    'texto' => 'Tu contraseña se actualizó correctamente.',
                ];
            }
        }
    }

    header('Location: mi_cuenta.php#seguridad');
    exit;
}

$flashPass = $_SESSION['flash_pass'] ?? null;
unset($_SESSION['flash_pass']);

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
        <img src="../img/newlogofundehuella.jpg" alt="Logo Funde Huella" style="height: 48px; width: auto;">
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
    <!-- Resumen de perfil -->
    <div class="card portal-card p-4 p-md-5 bg-white mb-4">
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
          Mientras tanto, ya puedes consultar los documentos públicos en el centro documental.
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
        <div class="col-md-3">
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
        <div class="col-md-3">
          <div class="p-3 bg-light rounded-3 h-100">
            <small class="text-muted d-block">Celular</small>
            <strong><?= e($detalle['telefono'] ?? 'No registrado') ?></strong>
          </div>
        </div>
      </div>

      <div class="d-flex flex-wrap gap-3 pt-2 border-top">
        <?php if ($tieneDocs): ?>
          <a href="documentos.php" class="btn btn-fh-teal rounded-pill px-4">
            <i class="bi bi-file-earmark-pdf-fill me-2"></i>Ver documentos
          </a>
        <?php endif; ?>

        <?php if (puede_gestionar_panel($usuario) && $tieneAdmin): ?>
          <a href="admin/usuarios.php" class="btn btn-outline-primary rounded-pill px-4">
            <i class="bi bi-people-fill me-2"></i>Panel de aprobación
          </a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Cambio de contraseña -->
    <div id="seguridad" class="card portal-card p-4 p-md-5 bg-white">
      <div class="d-flex align-items-center gap-3 mb-3">
        <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0"
             style="width: 46px; height: 46px; background-color: rgba(23, 133, 130, 0.12); color: var(--fh-teal);">
          <i class="bi bi-key-fill fs-5"></i>
        </div>
        <div>
          <h2 class="h5 fw-bold mb-0" style="color: var(--fh-dark);">Seguridad y contraseña</h2>
          <p class="text-secondary small mb-0">
            Cambia tu clave en cualquier momento, especialmente si te asignaron una contraseña temporal.
          </p>
        </div>
      </div>

      <?php if ($flashPass !== null): ?>
        <div class="alert alert-<?= e($flashPass['tipo']) ?> alert-dismissible fade show rounded-3 py-2 small" role="alert">
          <?= e($flashPass['texto']) ?>
          <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
        </div>
      <?php endif; ?>

      <form method="POST" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="accion" value="cambiar_password">

        <div class="row g-3">
          <div class="col-md-4">
            <label for="password_actual" class="form-label small fw-semibold text-dark">Contraseña actual</label>
            <div class="input-group">
              <input type="password" class="form-control" id="password_actual" name="password_actual"
                     placeholder="Tu clave actual" required>
              <button class="btn btn-outline-secondary" type="button" data-toggle-pass="password_actual" aria-label="Mostrar contraseña">
                <i class="bi bi-eye"></i>
              </button>
            </div>
          </div>

          <div class="col-md-4">
            <label for="password_nueva" class="form-label small fw-semibold text-dark">Nueva contraseña</label>
            <div class="input-group">
              <input type="password" class="form-control" id="password_nueva" name="password_nueva"
                     minlength="8" maxlength="72" placeholder="Mínimo 8 caracteres" required>
              <button class="btn btn-outline-secondary" type="button" data-toggle-pass="password_nueva" aria-label="Mostrar contraseña">
                <i class="bi bi-eye"></i>
              </button>
            </div>
          </div>

          <div class="col-md-4">
            <label for="password_confirm" class="form-label small fw-semibold text-dark">Confirmar nueva</label>
            <div class="input-group">
              <input type="password" class="form-control" id="password_confirm" name="password_confirm"
                     minlength="8" maxlength="72" placeholder="Repite la nueva clave" required>
              <button class="btn btn-outline-secondary" type="button" data-toggle-pass="password_confirm" aria-label="Mostrar contraseña">
                <i class="bi bi-eye"></i>
              </button>
            </div>
            <div id="avisoCoincidencia" class="form-text text-danger d-none">Las contraseñas no coinciden.</div>
          </div>

          <div class="col-12 mt-3">
            <button type="submit" class="btn btn-fh-teal rounded-pill px-4">
              <i class="bi bi-shield-check me-2"></i>Actualizar contraseña
            </button>
          </div>
        </div>
      </form>
    </div>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    document.querySelectorAll('[data-toggle-pass]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const input = document.getElementById(btn.getAttribute('data-toggle-pass'));
        const icon = btn.querySelector('i');
        if (!input || !icon) return;
        const mostrar = input.type === 'password';
        input.type = mostrar ? 'text' : 'password';
        icon.className = mostrar ? 'bi bi-eye-slash' : 'bi bi-eye';
      });
    });

    const nueva = document.getElementById('password_nueva');
    const confirm = document.getElementById('password_confirm');
    const aviso = document.getElementById('avisoCoincidencia');
    if (nueva && confirm && aviso) {
      const validar = () => {
        const noCoincide = confirm.value.length > 0 && nueva.value !== confirm.value;
        aviso.classList.toggle('d-none', !noCoincide);
      };
      nueva.addEventListener('input', validar);
      confirm.addEventListener('input', validar);
    }
  </script>
</body>
</html>