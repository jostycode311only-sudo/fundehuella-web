<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verificar_csrf()) {
    cerrar_sesion();
    header('Location: login.php?msg=sesion_cerrada');
    exit;
}

if (!empty($_SESSION['usuario_id'])) {
    header('Location: mi_cuenta.php');
    exit;
}

header('Location: login.php');
exit;