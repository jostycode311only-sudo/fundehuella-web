<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Filtro anti-spam (honeypot)
    if (!empty($_POST['website_check'])) {
        header("Location: index.php?pqrs=ok#contacto");
        exit;
    }

    $nombre   = htmlspecialchars(strip_tags(trim($_POST['nombre'] ?? '')), ENT_QUOTES, 'UTF-8');
    $telefono = htmlspecialchars(strip_tags(trim($_POST['telefono'] ?? '')), ENT_QUOTES, 'UTF-8');
    $entidad  = htmlspecialchars(strip_tags(trim($_POST['entidad'] ?? 'Persona Natural')), ENT_QUOTES, 'UTF-8');
    $email    = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $tipo     = htmlspecialchars(strip_tags(trim($_POST['tipo_pqrs'] ?? 'Petición')), ENT_QUOTES, 'UTF-8');
    $mensaje  = htmlspecialchars(strip_tags(trim($_POST['mensaje'] ?? '')), ENT_QUOTES, 'UTF-8');

    if (empty($nombre) || empty($telefono) || !filter_var($email, FILTER_VALIDATE_EMAIL) || empty($mensaje)) {
        header("Location: index.php?pqrs=error#contacto");
        exit;
    }

    $destinatario = "info.fundehuellaboyaca@gmail.com";
    $asunto = "Nueva {$tipo} Web - {$nombre} (Funde Huella)";

    $cuerpo = "Se ha recibido una nueva solicitud desde el portal web de Fundación Huella Para El Futuro:\n\n";
    $cuerpo .= "Tipo de solicitud: {$tipo}\n";
    $cuerpo .= "Nombre completo: {$nombre}\n";
    $cuerpo .= "Teléfono / Celular: {$telefono}\n";
    $cuerpo .= "Institución / Empresa: {$entidad}\n";
    $cuerpo .= "Correo electrónico: {$email}\n\n";
    $cuerpo .= "Mensaje o detalle:\n{$mensaje}\n";

    $headers  = "From: Portal Web Funde Huella <no-reply@fundehuellaboyaca.org>\r\n";
    $headers .= "Reply-To: {$email}\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

    if (@mail($destinatario, $asunto, $cuerpo, $headers)) {
        header("Location: index.php?pqrs=ok#contacto");
    } else {
        header("Location: index.php?pqrs=error#contacto");
    }
    exit;
}

header("Location: index.php");
exit;