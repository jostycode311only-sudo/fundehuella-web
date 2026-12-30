<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/auth.php';

if (obtener_usuario_actual($pdo) !== null) {
    header('Location: mi_cuenta.php');
    exit;
}

$error   = '';
$aviso   = '';
$idInput = '';

$msg = $_GET['msg'] ?? '';
if ($msg === 'sesion_cerrada') {
    $aviso = 'Has cerrado sesión correctamente.';
} elseif ($msg === 'acceso_restringido') {
    $error = 'Inicia sesión con una cuenta autorizada para acceder a esa sección.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ahora        = time();
    $bloqueoHasta = (int) ($_SESSION['login_bloqueo_hasta'] ?? 0);

    if ($bloqueoHasta > $ahora) {
        $restante = $bloqueoHasta - $ahora;
        $error = "Demasiados intentos fallidos. Espera {$restante} segundos antes de volver a intentar.";
    } elseif (!verificar_csrf()) {
        $error = 'Token de seguridad inválido. Recarga la página e inténtalo de nuevo.';
    } else {
        $idInput  = trim((string) ($_POST['identificador'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($idInput === '' || $password === '') {
            $error = 'Ingresa tu correo o cédula y tu contraseña.';
        } else {
            $usuario = null;
            if (strpos($idInput, '@') !== false) {
                $correo = strtolower($idInput);
                $stmt = $pdo->prepare(
                    'SELECT id, password_hash, rol, estado FROM usuarios WHERE correo = ? LIMIT 1'
                );
                $stmt->execute([$correo]);
                $usuario = $stmt->fetch() ?: null;
            } else {
                $cedula = preg_replace('/\D/', '', $idInput) ?? '';
                if ($cedula !== '') {
                    $stmt = $pdo->prepare(
                        'SELECT id, password_hash, rol, estado FROM usuarios WHERE cedula = ? LIMIT 1'
                    );
                    $stmt->execute([$cedula]);
                    $usuario = $stmt->fetch() ?: null;
                }
            }

            if (!$usuario || !password_verify($password, $usuario['password_hash'])) {
                $intentos = ((int) ($_SESSION['login_intentos'] ?? 0)) + 1;
                $_SESSION['login_intentos'] = $intentos;
                if ($intentos >= 5) {
                    $_SESSION['login_bloqueo_hasta'] = $ahora + 60;
                    $_SESSION['login_intentos']      = 0;
                    $error = 'Demasiados intentos fallidos. Espera 60 segundos antes de volver a intentar.';
                } else {
                    $error = 'Credenciales incorrectas. Verifica tu correo/cédula y contraseña.';
                }
            } elseif ($usuario['estado'] === 'rechazado') {
                $error = 'Tu solicitud de registro no fue aprobada. Si eres trabajador activo, comunícate con Talento Humano.';
            } elseif ($usuario['estado'] === 'inactivo') {
                $error = 'Tu cuenta se encuentra desactivada. Comunícate con Talento Humano si requieres asistencia.';
            } else {
                // Login exitoso (aprobado o pendiente)
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = (int) $usuario['id'];
                unset($_SESSION['login_intentos'], $_SESSION['login_bloqueo_hasta']);

                header('Location: mi_cuenta.php');
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Iniciar Sesión - Portal Funde Huella</title>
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
    .login-card {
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
      <a href="../index.php" class="d-inline-flex align-items-center bg-white px-3 py-1 rounded-3 text-decoration-none">
        <img src="../img/newlogofundehuella.jpg" alt="Logo Funde Huella" style="height: 48px; width: auto;">
      </a>
      <a href="../index.php" class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold text-dark">Volver a la web</a>
    </div>
  </header>

  <main class="container flex-grow-1 d-flex align-items-center justify-content-center py-5">
    <div class="card login-card p-4 p-md-5 bg-white w-100" style="max-width: 460px;">
      <div class="text-center mb-4">
        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle"
             style="width: 60px; height: 60px; background-color: rgba(23, 133, 130, 0.12); color: var(--fh-teal);">
          <i class="bi bi-shield-lock-fill fs-3"></i>
        </div>
        <h1 class="h4 fw-bold mb-1" style="color: var(--fh-dark);">Portal de Trabajadores</h1>
        <p class="text-secondary small mb-0">Documentación interna del SG-SST · Funde Huella</p>
      </div>

      <?php if ($aviso !== ''): ?>
        <div class="alert alert-success rounded-3 py-2 small"><?= e($aviso) ?></div>
      <?php endif; ?>

      <?php if ($error !== ''): ?>
        <div class="alert alert-danger rounded-3 py-2 small">
          <i class="bi bi-exclamation-circle-fill me-1"></i><?= e($error) ?>
        </div>
      <?php endif; ?>

      <form method="POST" autocomplete="on">
        <?= csrf_field() ?>

        <div class="mb-3">
          <label for="identificador" class="form-label fw-semibold small text-dark">Correo electrónico o número de cédula</label>
          <input type="text" class="form-control" id="identificador" name="identificador"
                 value="<?= e($idInput) ?>" placeholder="tucorreo@gmail.com o 1054..." required autofocus>
        </div>

        <div class="mb-4">
          <label for="password" class="form-label fw-semibold small text-dark">Contraseña</label>
          <div class="input-group">
            <input type="password" class="form-control" id="password" name="password"
                   placeholder="Ingresa tu contraseña" required>
            <button class="btn btn-outline-secondary" type="button" id="togglePass" aria-label="Mostrar contraseña">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>

        <div class="d-grid">
          <button type="submit" class="btn btn-fh-teal btn-lg rounded-pill">
            <i class="bi bi-box-arrow-in-right me-2"></i>Ingresar
          </button>
        </div>
      </form>

      <hr class="my-4">
      <p class="text-center text-secondary small mb-2">
        ¿Eres trabajador de Funde Huella y aún no tienes cuenta?
        <a href="registro.php" class="fw-bold text-decoration-none" style="color: var(--fh-teal);">Regístrate aquí</a>
      </p>
      <p class="text-center text-muted small mb-0">
        Si olvidaste tu contraseña, solicítale el restablecimiento al área de Talento Humano o Sistemas.
      </p>
    </div>
  </main>

  <script>
    const btn = document.getElementById('togglePass');
    const pass = document.getElementById('password');
    if (btn && pass) {
      btn.addEventListener('click', () => {
        const mostrar = pass.type === 'password';
        pass.type = mostrar ? 'text' : 'password';
        btn.querySelector('i').className = mostrar ? 'bi bi-eye-slash' : 'bi bi-eye';
      });
    }
  </script>
</body>
</html>