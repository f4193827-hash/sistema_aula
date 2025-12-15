<?php
// controllers/UsuarioController.php
require_once '../models/Usuario.php';

class UsuarioController
{
    private $usuarioModel;
    private $debug = [];

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->usuarioModel = new Usuario();
        $this->debug[] = "UsuarioController iniciado";
    }

    private function generarTokenSesion()
    {
        return bin2hex(random_bytes(32));
    }

    public function iniciarSesion()
    {
        $this->debug[] = "Método iniciarSesion llamado";

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->debug[] = "Método no es POST";
            return [
                'exito' => false,
                'mensaje' => 'Método de solicitud no permitido',
                'ruta' => '../index.php',
                'debug' => $this->debug
            ];
        }

        // Obtener y limpiar datos
        $email = trim($_POST['email'] ?? '');
        $contraseña = $_POST['contraseña'] ?? '';

        $this->debug[] = "Email recibido: " . $email;
        $this->debug[] = "Contraseña recibida: " . (empty($contraseña) ? 'VACÍA' : 'OK (' . strlen($contraseña) . ' caracteres)');

        // Validaciones básicas
        if (empty($email) || empty($contraseña)) {
            $this->debug[] = "Validación fallida: campos vacíos";
            return [
                'exito' => false,
                'mensaje' => 'Por favor completa todos los campos requeridos',
                'ruta' => null,
                'debug' => $this->debug
            ];
        }

        // Validar formato de email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->debug[] = "Formato de email inválido";
            return [
                'exito' => false,
                'mensaje' => 'El formato del correo electrónico no es válido',
                'ruta' => null,
                'debug' => $this->debug
            ];
        }

        // Buscar usuario por email - CORRECCIÓN AQUÍ
        $this->debug[] = "Buscando usuario en BD...";
        $usuario = $this->usuarioModel->obtenerPorCorreo($email); // Cambiado de obtenerPorEmail a obtenerPorCorreo

        if (!$usuario) {
            $this->debug[] = "Usuario NO encontrado en BD";
            return [
                'exito' => false,
                'mensaje' => 'No existe una cuenta asociada a este correo electrónico',
                'ruta' => null,
                'debug' => $this->debug
            ];
        }

        $this->debug[] = "Usuario encontrado: " . $usuario['nombre'] . " " . $usuario['apellido'];
        $this->debug[] = "Rol del usuario: " . $usuario['rol'];
        $this->debug[] = "Estado del usuario: " . ($usuario['activo'] == 1 ? 'activo' : 'inactivo');

        // Verificar si el usuario está activo ANTES de verificar la contraseña
        if (!$this->usuarioModel->estaActivo($usuario['dni'])) {
            $this->debug[] = "Usuario inactivo";
            return [
                'exito' => false,
                'mensaje' => 'Tu cuenta ha sido desactivada. Por favor, contacta al administrador del sistema',
                'ruta' => null,
                'debug' => $this->debug
            ];
        }

        // Verificar contraseña - usa 'password' no 'password_hash'
        $this->debug[] = "Verificando contraseña...";
        if (!$this->usuarioModel->verificarPassword($contraseña, $usuario['password'])) {
            $this->debug[] = "Contraseña incorrecta";
            return [
                'exito' => false,
                'mensaje' => 'La contraseña ingresada es incorrecta. Por favor, verifica tus credenciales',
                'ruta' => null,
                'debug' => $this->debug
            ];
        }

        $this->debug[] = "Contraseña verificada correctamente";

        $dni = $usuario['dni'];

        // Cerrar sesiones anteriores
        $this->debug[] = "Cerrando sesiones anteriores del usuario...";
        $this->usuarioModel->cerrarSesionesUsuario($dni);

        // Generar token de sesión
        $tokenSesion = $this->generarTokenSesion();
        $ipAddress = $_SERVER['REMOTE_ADDR'];
        $userAgent = $_SERVER['HTTP_USER_AGENT'];

        $this->debug[] = "Creando nueva sesión en BD...";
        if (!$this->usuarioModel->crearSesion($dni, $tokenSesion, $ipAddress, $userAgent)) {
            $this->debug[] = "Error al crear sesión en BD";
            return [
                'exito' => false,
                'mensaje' => 'Error al crear la sesión. Por favor, intenta nuevamente o contacta al soporte técnico',
                'ruta' => null,
                'debug' => $this->debug
            ];
        }

        $this->debug[] = "Sesión creada exitosamente en BD";

        // Actualizar último acceso
        $this->usuarioModel->actualizarUltimoAcceso($dni);

        // Guardar en sesión PHP
        $_SESSION['usuario'] = $usuario;
        $_SESSION['token_sesion'] = $tokenSesion;

        $this->debug[] = "Datos guardados en sesión PHP";

        // Guardar en cookie (30 días)
        setcookie('token_sesion', $tokenSesion, time() + (86400 * 30), '/');

        // Registrar log
        $sesionId = $this->usuarioModel->obtenerIdSesion($tokenSesion);
        if ($sesionId) {
            $this->usuarioModel->registrarLog(
                $sesionId,
                $dni,
                'login',
                $ipAddress,
                $userAgent,
                $tokenSesion,
                'Inicio de sesión exitoso - IP: ' . $ipAddress
            );
        }

        // Determinar ruta
        $ruta = $this->obtenerRutaPorRol($usuario['rol']);
        $this->debug[] = "Ruta de redirección determinada: " . $ruta;

        return [
            'exito' => true,
            'mensaje' => 'Inicio de sesión exitoso. ¡Bienvenido ' . $usuario['nombre'] . '!',
            'ruta' => $ruta,
            'debug' => $this->debug
        ];
    }

    public function cerrarSesion()
    {
        if (isset($_SESSION['token_sesion'])) {
            $token = $_SESSION['token_sesion'];
            $dni = $_SESSION['usuario']['dni'] ?? null;

            $this->usuarioModel->cerrarSesion($token);

            if ($dni) {
                $sesionId = $this->usuarioModel->obtenerIdSesion($token);
                if ($sesionId) {
                    $this->usuarioModel->registrarLog(
                        $sesionId,
                        $dni,
                        'logout',
                        $_SERVER['REMOTE_ADDR'],
                        $_SERVER['HTTP_USER_AGENT'],
                        $token,
                        'Cierre de sesión manual'
                    );
                }
            }
        }

        session_unset();
        session_destroy();

        if (isset($_COOKIE['token_sesion'])) {
            setcookie('token_sesion', '', time() - 3600, '/');
        }

        return [
            'exito' => true,
            'mensaje' => 'Sesión cerrada correctamente',
            'ruta' => '../index.php'
        ];
    }

    public function verificarSesionActiva()
    {
        if (!isset($_SESSION['token_sesion']) || !isset($_SESSION['usuario'])) {
            return false;
        }

        $token = $_SESSION['token_sesion'];
        $dni = $_SESSION['usuario']['dni'];

        $sesion = $this->usuarioModel->verificarSesion($token, $dni);

        if (!$sesion) {
            $this->cerrarSesion();
            return false;
        }

        if ($sesion['activo'] != 1) { // Comparar con 1 ya que activo es un campo numérico
            $this->cerrarSesion();
            return false;
        }

        $this->usuarioModel->actualizarUltimaActividad($token);

        $_SESSION['usuario']['rol'] = $sesion['rol'];
        $_SESSION['usuario']['activo'] = $sesion['activo'];
        $_SESSION['usuario']['nombre'] = $sesion['nombre'];
        $_SESSION['usuario']['apellido'] = $sesion['apellido'];
        $_SESSION['usuario']['correo'] = $sesion['correo'];

        return true;
    }

    private function obtenerRutaPorRol($rol)
    {
        // Normalizar el rol (minúsculas para coincidir con el archivo de roles)
        $rol = strtolower(trim($rol));

        $rutas = [
            'director' => '../director/dashboard_director.php',
            'docente' => '../docente/dashboard_docente.php',
            'tutor' => '../tutor/dashboard_tutor.php'
        ];

        return $rutas[$rol] ?? '../index.php';
    }


    public function obtenerUsuarioActual()
    {
        if ($this->verificarSesionActiva()) {
            return $_SESSION['usuario'] ?? null;
        }
        return null;
    }

    public function verificarRol($rol)
    {
        $usuario = $this->obtenerUsuarioActual();
        if (!$usuario) {
            return false;
        }
        return trim($usuario['rol']) === trim($rol);
    }

    public function tieneAlgunRol($roles)
    {
        $usuario = $this->obtenerUsuarioActual();
        if (!$usuario) {
            return false;
        }

        $rolUsuario = trim($usuario['rol']);
        foreach ($roles as $rol) {
            if ($rolUsuario === trim($rol)) {
                return true;
            }
        }
        return false;
    }

    public function obtenerMensajes()
    {
        $mensajes = [
            'error' => $_SESSION['mensaje_error'] ?? null,
            'exito' => $_SESSION['mensaje_exito'] ?? null
        ];

        unset($_SESSION['mensaje_error']);
        unset($_SESSION['mensaje_exito']);

        return $mensajes;
    }
}
?>