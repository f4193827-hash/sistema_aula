<?php
// utilidades/logout.php - Script de cierre de sesión
require_once __DIR__ . '/../controllers/UsuarioController.php';

$controller = new UsuarioController();
$resultado = $controller->cerrarSesion();

// Mensaje de éxito
$_SESSION['mensaje_exito'] = $resultado['mensaje'];

// Redirigir al login
header("Location: ../index.php");
exit();
?>