<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/db.php';
require_once __DIR__ . '/auth.php';

// Si ya tiene sesión activa, llevarlo a su cuenta
if (obtener_usuario_actual($pdo) !== null) {
    header('Location: mi_cuenta.php');
    exit;
}

$centros    = $pdo->query('SELECT id, nombre FROM centros ORDER BY id ASC')->fetchAll();
$idsCentros = array_map('intval', array_column($centros, 'id'));

$errores         = [];
$registroExitoso = false;

$old = [
    'nombre_completo'  => '',
    'fecha_nacimiento' => '',
    'cedula'           => '',
    'centro_id'        => '',
    'cargo'            => '',
    'correo'           => '',
    'telefono'         => '',
    'acepta_datos'     => false,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Filtro anti-spam (honeypot)
    if (!empty($_POST['website_check'])) {
        $registroExitoso = true;
    } elseif (!verificar_csrf()) {
        $errores[] = 'La sesión del formulario expiró. Recarga la página e inténtalo de nuevo.';
    } else {
        $nombre      = preg_replace('/\s+/', ' ', trim((string) ($_POST['nombre_completo'] ?? ''))) ?? '';
        $fecha       = trim((string) ($_POST['fecha_nacimiento'] ?? ''));
        $cedulaRaw   = trim((string) ($_POST['cedula'] ?? ''));
        $cedula      = preg_replace('/\D/', '', $cedulaRaw) ?? '';
        $centroId    = (int) ($_POST['centro_id'] ?? 0);
        $cargo       = normalizar_cargo((string) ($_POST['cargo'] ?? ''));
        $correo      = strtolower(trim((string) ($_POST['correo'] ?? '')));
        $telefonoRaw = trim((string) ($_POST['telefono'] ?? ''));
        $telefono    = preg_replace('/\D/', '', $telefonoRaw) ?? '';
        $password    = (string) ($_POST['password'] ?? '');
        $confirmar   = (string) ($_POST['password_confirm'] ?? '');
        $aceptaDatos = isset($_POST['acepta_datos']) && $_POST['acepta_datos'] === '1';

        $old = [
            'nombre_completo'  => $nombre,
            'fecha_nacimiento' => $fecha,
            'cedula'           => $cedula,
            'centro_id'        => $centroId > 0 ? (string) $centroId : '',
            'cargo'            => $cargo,
            'correo'           => $correo,
            'telefono'         => $telefono,
            'acepta_datos'     => $aceptaDatos,
        ];

        // 1. Nombre completo
        $lenNombre = mb_strlen($nombre, 'UTF-8');
        if ($lenNombre < 5 || $lenNombre > 120) {
            $errores[] = 'Ingresa tu nombre completo (entre 5 y 120 caracteres).';
        }

        // 2. Fecha de nacimiento y rango lógico de edad
        $dtNacimiento = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if (!$dtNacimiento || $dtNacimiento->format('Y-m-d') !== $fecha) {
            $errores[] = 'Selecciona una fecha de nacimiento válida.';
        } else {
            $edad = calcular_edad($fecha);
            if ($dtNacimiento > new DateTimeImmutable('today') || $edad < 15 || $edad > 100) {
                $errores[] = 'Verifica tu fecha de nacimiento (debe corresponder a una edad entre 15 y 100 años).';
            }
        }

        // 3. Cédula (solo dígitos)
        if ($cedulaRaw === '' || !preg_match('/^\d{6,12}$/', $cedula)) {
            $errores[] = 'La cédula debe contener únicamente entre 6 y 12 dígitos.';
        }

        // 4. Centro de trabajo
        if (!in_array($centroId, $idsCentros, true)) {
            $errores[] = 'Selecciona el centro de Funde Huella donde trabajas.';
        }

        // 5. Cargo (ya viene normalizado: primera letra mayúscula)
        $lenCargo = mb_strlen($cargo, 'UTF-8');
        if ($lenCargo < 3 || $lenCargo > 100) {
            $errores[] = 'Ingresa tu puesto o cargo (entre 3 y 100 caracteres).';
        }

        // 6. Correo electrónico
        if ($correo === '' || mb_strlen($correo, 'UTF-8') > 150 || !filter_var($correo, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'Ingresa un correo electrónico válido (Gmail o institucional).';
        }

        // 7. Teléfono (opcional)
        if ($telefonoRaw !== '' && !preg_match('/^\d{7,15}$/', $telefono)) {
            $errores[] = 'El número de celular debe tener entre 7 y 15 dígitos (o déjalo vacío).';
        }

        // 8. Contraseña
        if (strlen($password) < 8) {
            $errores[] = 'La contraseña debe tener mínimo 8 caracteres.';
        } elseif ($password !== $confirmar) {
            $errores[] = 'Las contraseñas no coinciden.';
        }

        // 9. Autorización Habeas Data
        if (!$aceptaDatos) {
            $errores[] = 'Debes autorizar el tratamiento de tus datos personales para enviar la solicitud.';
        }

        // Verificar duplicados en BD
        if (empty($errores)) {
            $stmtDup = $pdo->prepare('SELECT cedula, correo FROM usuarios WHERE cedula = ? OR correo = ?');
            $stmtDup->execute([$cedula, $correo]);
            $duplicados = $stmtDup->fetchAll();

            $dupCedula = false;
            $dupCorreo = false;
            foreach ($duplicados as $fila) {
                if ($fila['cedula'] === $cedula) {
                    $dupCedula = true;
                }
                if ($fila['correo'] === $correo) {
                    $dupCorreo = true;
                }
            }

            if ($dupCedula) {
                $errores[] = 'Ya existe una cuenta o solicitud registrada con ese número de cédula.';
            }
            if ($dupCorreo) {
                $errores[] = 'Ya existe una cuenta o solicitud registrada con ese correo electrónico.';
            }
        }

        // Guardar trabajador como PENDIENTE
        if (empty($errores)) {
            try {
                $stmt = $pdo->prepare(
                    "INSERT INTO usuarios
                     (nombre_completo, fecha_nacimiento, cedula, centro_id, cargo, correo, telefono, password_hash, rol, estado, acepta_datos_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'trabajador', 'pendiente', NOW())"
                );
                $stmt->execute([
                    $nombre,
                    $fecha,
                    $cedula,
                    $centroId,
                    $cargo,
                    $correo,
                    $telefono !== '' ? $telefono : null,
                    password_hash($password, PASSWORD_DEFAULT),
                ]);

                $registroExitoso = true;
                unset($_SESSION['csrf_token']);
                $old = [
                    'nombre_completo'  => '',
                    'fecha_nacimiento' => '',
                    'cedula'           => '',
                    'centro_id'        => '',
                    'cargo'            => '',
                    'correo'           => '',
                    'telefono'         => '',
                    'acepta_datos'     => false,
                ];
            } catch (PDOException $e) {
                if ((string) $e->getCode() === '23000') {
                    $errores[] = 'Ya existe un registro con esa cédula o correo electrónico.';
                } else {
                    error_log('Error registro Funde Huella: ' . $e->getMessage());
                    $errores[] = 'Ocurrió un problema interno al guardar tu solicitud. Intenta nuevamente.';
                }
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
  <title>Registro de Trabajadores - Funde Huella</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <style>
    :root {
      --fh-dark: #1e293b;
      --fh-teal: #178582;
      --fh-gold: #eab308;
      --fh-gold-hover: #ca8a04;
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
    .form-label {
      font-weight: 600;
      font-size: 0.9rem;
      color: var(--fh-dark);
    }
  </style>
</head>
<body>
  <header class="portal-header py-3 mb-4">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
      <a href="../index.php" class="d-inline-flex align-items-center text-decoration-none gap-2 bg-white px-3 py-1 rounded-3">
        <img src="../img/newlogofundehuella.jpg" alt="Logo Funde Huella" style="height: 48px; width: auto;">
      </a>
      <div class="d-flex gap-2">
        <a href="login.php" class="btn btn-sm btn-outline-light rounded-pill px-3">Iniciar sesión</a>
        <a href="../index.php" class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold text-dark">Volver a la web</a>
      </div>
    </div>
  </header>

  <main class="container pb-5" style="max-width: 760px;">
    <div class="card portal-card p-4 p-md-5 bg-white">
      <?php if ($registroExitoso): ?>
        <div class="text-center py-3">
          <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle bg-success bg-opacity-10 text-success" style="width: 72px; height: 72px;">
            <i class="bi bi-check-circle-fill fs-1"></i>
          </div>
          <h1 class="h4 fw-bold text-dark mb-2">¡Solicitud de registro recibida!</h1>
          <p class="text-secondary mb-4">
            Tu cuenta fue creada en estado <strong>Pendiente de aprobación</strong>. Nuestro equipo de
            <strong>Talento Humano</strong> verificará que pertenezcas a Funde Huella antes de habilitar los documentos internos del SG-SST.
          </p>
          <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="login.php" class="btn btn-fh-teal rounded-pill px-4">Ir a iniciar sesión</a>
            <a href="../index.php" class="btn btn-outline-secondary rounded-pill px-4">Volver al sitio principal</a>
          </div>
        </div>
      <?php else: ?>
        <div class="mb-4">
          <span class="badge rounded-pill px-3 py-2 text-uppercase mb-2" style="background-color: rgba(23, 133, 130, 0.12); color: var(--fh-teal);">
            Portal Interno SG-SST
          </span>
          <h1 class="h3 fw-bold mb-1" style="color: var(--fh-dark);">Registro exclusivo para trabajadores</h1>
          <p class="text-secondary mb-0">
            Completa tus datos laborales. Una vez revisados y aprobados por Talento Humano, podrás consultar la documentación interna de la fundación.
          </p>
        </div>

        <?php if (!empty($errores)): ?>
          <div class="alert alert-danger rounded-3" role="alert">
            <strong class="d-block mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i>Revisa los siguientes campos:</strong>
            <ul class="mb-0 ps-3">
              <?php foreach ($errores as $err): ?>
                <li><?= e($err) ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endif; ?>

        <form method="POST" id="formRegistro" autocomplete="off" novalidate>
          <?= csrf_field() ?>
          <!-- Honeypot anti-spam -->
          <input type="text" name="website_check" style="display:none;" tabindex="-1" autocomplete="off">

          <div class="row g-3">
            <div class="col-md-8">
              <label for="nombre_completo" class="form-label">Nombre completo <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="nombre_completo" name="nombre_completo"
                     value="<?= e($old['nombre_completo']) ?>" maxlength="120"
                     placeholder="Ej. María Fernanda López Pérez" required>
            </div>

            <div class="col-md-4">
              <label for="fecha_nacimiento" class="form-label">Fecha de nacimiento <span class="text-danger">*</span></label>
              <input type="date" class="form-control" id="fecha_nacimiento" name="fecha_nacimiento"
                     value="<?= e($old['fecha_nacimiento']) ?>" max="<?= date('Y-m-d') ?>" required>
              <div class="form-text" id="edadPreview">La edad se calcula automáticamente.</div>
            </div>

            <div class="col-md-6">
              <label for="cedula" class="form-label">Número de cédula <span class="text-danger">*</span></label>
              <input type="text" inputmode="numeric" pattern="\d{6,12}" class="form-control" id="cedula" name="cedula"
                     value="<?= e($old['cedula']) ?>" maxlength="12"
                     placeholder="Sin puntos ni espacios" required>
            </div>

            <div class="col-md-6">
              <label for="centro_id" class="form-label">Centro de Funde Huella <span class="text-danger">*</span></label>
              <select class="form-select" id="centro_id" name="centro_id" required>
                <option value="">Selecciona tu sede...</option>
                <?php foreach ($centros as $c): ?>
                  <option value="<?= (int) $c['id'] ?>" <?= (string) $c['id'] === $old['centro_id'] ? 'selected' : '' ?>>
                    <?= e($c['nombre']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="col-md-6">
              <label for="cargo" class="form-label">Puesto o cargo <span class="text-danger">*</span></label>
              <input type="text" class="form-control" id="cargo" name="cargo"
                     value="<?= e($old['cargo']) ?>" maxlength="100"
                     placeholder="Ej. Manipuladora de alimentos" required>
              <div class="form-text">Se guardará con la primera letra en mayúscula.</div>
            </div>

            <div class="col-md-6">
              <label for="telefono" class="form-label">Celular / WhatsApp <span class="text-muted fw-normal">(opcional)</span></label>
              <input type="tel" inputmode="numeric" class="form-control" id="telefono" name="telefono"
                     value="<?= e($old['telefono']) ?>" maxlength="15"
                     placeholder="Ej. 3201234567">
              <div class="form-text">Facilita la validación por Talento Humano.</div>
            </div>

            <div class="col-12">
              <label for="correo" class="form-label">Correo electrónico (Gmail o institucional) <span class="text-danger">*</span></label>
              <input type="email" class="form-control" id="correo" name="correo"
                     value="<?= e($old['correo']) ?>" maxlength="150"
                     placeholder="tucorreo@gmail.com" required>
            </div>

            <div class="col-md-6">
              <label for="password" class="form-label">Contraseña <span class="text-danger">*</span></label>
              <div class="input-group">
                <input type="password" class="form-control" id="password" name="password"
                       minlength="8" placeholder="Mínimo 8 caracteres" required>
                <button class="btn btn-outline-secondary" type="button" data-toggle-pass="password" aria-label="Mostrar contraseña">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>

            <div class="col-md-6">
              <label for="password_confirm" class="form-label">Confirmar contraseña <span class="text-danger">*</span></label>
              <div class="input-group">
                <input type="password" class="form-control" id="password_confirm" name="password_confirm"
                       minlength="8" placeholder="Repite tu contraseña" required>
                <button class="btn btn-outline-secondary" type="button" data-toggle-pass="password_confirm" aria-label="Mostrar contraseña">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>

            <div class="col-12 mt-3">
              <div class="form-check p-3 bg-light rounded-3 border">
                <input class="form-check-input ms-0 me-2" type="checkbox" value="1" id="acepta_datos" name="acepta_datos"
                       <?= $old['acepta_datos'] ? 'checked' : '' ?> required>
                <label class="form-check-label small text-secondary" for="acepta_datos">
                  Autorizo a <strong>Fundación Huella Para El Futuro</strong> para recolectar y tratar mis datos personales conforme a la
                  <a href="#" data-bs-toggle="modal" data-bs-target="#modalDatos" class="fw-semibold" style="color: var(--fh-teal);">
                    autorización de tratamiento de datos (Ley 1581 de 2012)
                  </a>.
                </label>
              </div>
            </div>

            <div class="col-12 d-grid mt-4">
              <button type="submit" class="btn btn-fh-teal btn-lg rounded-pill">
                <i class="bi bi-person-plus-fill me-2"></i>Enviar solicitud de registro
              </button>
            </div>
          </div>
        </form>

        <hr class="my-4">
        <p class="text-center text-secondary mb-0">
          ¿Ya tienes una cuenta registrada?
          <a href="login.php" class="fw-bold text-decoration-none" style="color: var(--fh-teal);">Inicia sesión aquí</a>
        </p>
      <?php endif; ?>
    </div>
  </main>

  <!-- Modal Autorización de Datos -->
  <div class="modal fade" id="modalDatos" tabindex="-1" aria-labelledby="modalDatosLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4 border-0">
        <div class="modal-header">
          <h2 class="modal-title h6 fw-bold" id="modalDatosLabel">Tratamiento de Datos Personales (Ley 1581 de 2012)</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body small text-secondary">
          <p>Al registrarte autorizas de forma libre e informada a <strong>Fundación Huella Para El Futuro</strong> a almacenar tu nombre completo, fecha de nacimiento, número de cédula, sede de trabajo, cargo, correo electrónico y teléfono opcional.</p>
          <p class="mb-2"><strong>Finalidad:</strong></p>
          <ul class="mb-2">
            <li>Verificar tu vinculación laboral activa mediante el equipo de Talento Humano.</li>
            <li>Habilitar el acceso controlado a los documentos internos del SG-SST.</li>
            <li>Registrar evidencias de consulta y lectura exigidas en auditorías del sistema de gestión.</li>
          </ul>
          <p class="mb-0">Puedes solicitar actualización o supresión de tus datos ante el área de Talento Humano o escribiendo a <strong>info.fundehuellaboyaca@gmail.com</strong>.</p>
        </div>
        <div class="modal-footer border-0">
          <button type="button" class="btn btn-fh-teal btn-sm rounded-pill px-4" data-bs-dismiss="modal">Entendido</button>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Formateo visual de cargo: primera letra en mayúscula (respaldado por PHP UTF-8)
    const cargoInput = document.getElementById('cargo');
    if (cargoInput) {
      cargoInput.addEventListener('blur', () => {
        const limpio = cargoInput.value.trim().replace(/\s+/g, ' ');
        if (limpio.length > 0) {
          cargoInput.value = limpio.charAt(0).toLocaleUpperCase('es-CO')
            + limpio.slice(1).toLocaleLowerCase('es-CO');
        }
      });
    }

    // Permitir solo dígitos en cédula y teléfono
    ['cedula', 'telefono'].forEach((id) => {
      const el = document.getElementById(id);
      if (el) {
        el.addEventListener('input', () => {
          el.value = el.value.replace(/\D/g, '');
        });
      }
    });

    // Vista previa de edad a partir de la fecha de nacimiento
    const fechaInput = document.getElementById('fecha_nacimiento');
    const edadPreview = document.getElementById('edadPreview');
    if (fechaInput && edadPreview) {
      const actualizarEdad = () => {
        if (!fechaInput.value) {
          edadPreview.textContent = 'La edad se calcula automáticamente.';
          return;
        }
        const partes = fechaInput.value.split('-').map(Number);
        const nac = new Date(partes[0], partes[1] - 1, partes[2]);
        const hoy = new Date();
        let edad = hoy.getFullYear() - nac.getFullYear();
        const m = hoy.getMonth() - nac.getMonth();
        if (m < 0 || (m === 0 && hoy.getDate() < nac.getDate())) {
          edad--;
        }
        edadPreview.textContent = (edad >= 0 && edad <= 120)
          ? `Edad calculada: ${edad} años`
          : 'Verifica la fecha ingresada.';
      };
      fechaInput.addEventListener('change', actualizarEdad);
      actualizarEdad();
    }

    // Mostrar / ocultar contraseña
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
  </script>
</body>
</html>