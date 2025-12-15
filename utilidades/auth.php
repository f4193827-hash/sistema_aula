<?php
// utilidades/auth.php - Procesa el inicio de sesión usando el controlador
require_once '../controllers/UsuarioController.php';

$controller = new UsuarioController();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultado = $controller->iniciarSesion();

    if ($resultado['exito']) {
        // Inicio de sesión exitoso - mostrar mensaje de éxito
        $_SESSION['notificacion'] = [
            'tipo' => 'success',
            'titulo' => '¡Bienvenido!',
            'mensaje' => $resultado['mensaje']
        ];

        header("Location: " . $resultado['ruta']);
        exit();
    } else {
        // Error en el inicio de sesión - preparar notificación
        $_SESSION['notificacion'] = [
            'tipo' => 'error',
            'titulo' => 'Error de inicio de sesión',
            'mensaje' => $resultado['mensaje']
        ];

        // Modo debug (desactivar en producción)
        $debug_mode = false; // Cambiar a true para debug
        if ($debug_mode && isset($resultado['debug'])) {
            $_SESSION['debug_log'] = $resultado['debug'];
        }

        header("Location: ../index.php");
        exit();
    }
} else {
    // Si no es POST, redirigir al index
    $_SESSION['notificacion'] = [
        'tipo' => 'error',
        'titulo' => 'Acceso no permitido',
        'mensaje' => 'Método de acceso no válido'
    ];

    header("Location: ../index.php");
    exit();
}
?>