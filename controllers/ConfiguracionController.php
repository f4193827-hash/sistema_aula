<?php
// controllers/ConfiguracionController.php
require_once __DIR__ . '/../models/Usuario.php';

class ConfiguracionController
{
    private $usuarioModel;

    public function __construct()
    {
        $this->usuarioModel = new Usuario();
    }

    /**
     * Actualiza los datos personales del usuario
     */
    public function actualizarDatosPersonales($dni, $datos)
    {
        try {
            // Validaciones
            if (empty($datos['nombre']) || empty($datos['apellido']) || empty($datos['correo'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'Todos los campos son obligatorios'
                ];
            }

            // Validar formato de email
            if (!filter_var($datos['correo'], FILTER_VALIDATE_EMAIL)) {
                return [
                    'exito' => false,
                    'mensaje' => 'El formato del correo electrónico no es válido'
                ];
            }

            // Verificar si el correo ya existe para otro usuario
            $usuarioExistente = $this->usuarioModel->obtenerPorCorreo($datos['correo']);
            if ($usuarioExistente && $usuarioExistente['dni'] !== $dni) {
                return [
                    'exito' => false,
                    'mensaje' => 'El correo electrónico ya está siendo utilizado por otro usuario'
                ];
            }

            // Actualizar datos
            $resultado = $this->usuarioModel->actualizarDatosPersonales($dni, $datos);

            if ($resultado) {
                return [
                    'exito' => true,
                    'mensaje' => 'Datos personales actualizados correctamente',
                    'datos' => $datos
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al actualizar los datos'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en actualizarDatosPersonales: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al actualizar los datos: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Cambia la contraseña del usuario
     */
    public function cambiarPassword($dni, $passwordActual, $passwordNueva, $confirmarPassword)
    {
        try {
            // Validaciones básicas
            if (empty($passwordActual) || empty($passwordNueva) || empty($confirmarPassword)) {
                return [
                    'exito' => false,
                    'mensaje' => 'Todos los campos de contraseña son obligatorios'
                ];
            }

            if ($passwordNueva !== $confirmarPassword) {
                return [
                    'exito' => false,
                    'mensaje' => 'Las contraseñas nuevas no coinciden'
                ];
            }

            if (strlen($passwordNueva) < 6) {
                return [
                    'exito' => false,
                    'mensaje' => 'La nueva contraseña debe tener al menos 6 caracteres'
                ];
            }

            // Obtener usuario y verificar contraseña actual
            $usuario = $this->usuarioModel->obtenerPorDni($dni);

            if (!$usuario) {
                return [
                    'exito' => false,
                    'mensaje' => 'Usuario no encontrado'
                ];
            }

            if (!$this->usuarioModel->verificarPassword($passwordActual, $usuario['password'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'La contraseña actual es incorrecta'
                ];
            }

            // Actualizar contraseña
            $resultado = $this->usuarioModel->actualizarPassword($dni, $passwordNueva);

            if ($resultado) {
                return [
                    'exito' => true,
                    'mensaje' => 'Contraseña actualizada correctamente'
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al actualizar la contraseña'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en cambiarPassword: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al cambiar la contraseña: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene las sesiones activas del usuario
     */
    public function obtenerSesionesActivas($dni)
    {
        try {
            $sesiones = $this->usuarioModel->obtenerSesionesActivas($dni);

            return [
                'exito' => true,
                'sesiones' => $sesiones,
                'total' => count($sesiones)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerSesionesActivas: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener las sesiones activas',
                'sesiones' => []
            ];
        }
    }

    /**
     * Cierra todas las sesiones excepto la actual
     */
    public function cerrarOtrasSesiones($dni, $tokenActual)
    {
        try {
            $resultado = $this->usuarioModel->cerrarOtrasSesiones($dni, $tokenActual);

            if ($resultado !== false) {
                return [
                    'exito' => true,
                    'mensaje' => "Se cerraron $resultado sesiones activas",
                    'sesiones_cerradas' => $resultado
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al cerrar las sesiones'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en cerrarOtrasSesiones: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al cerrar las sesiones: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene el historial de actividad del usuario
     */
    public function obtenerActividadReciente($dni, $limite = 10)
    {
        try {
            $actividades = $this->usuarioModel->obtenerActividadReciente($dni, $limite);

            return [
                'exito' => true,
                'actividades' => $actividades,
                'total' => count($actividades)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerActividadReciente: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener la actividad reciente',
                'actividades' => []
            ];
        }
    }

    /**
     * Obtiene estadísticas de sesiones del usuario
     */
    public function obtenerEstadisticasSesiones($dni)
    {
        try {
            $stats = $this->usuarioModel->obtenerEstadisticasSesiones($dni);

            return [
                'exito' => true,
                'estadisticas' => $stats
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerEstadisticasSesiones: " . $e->getMessage());
            return [
                'exito' => false,
                'estadisticas' => [
                    'sesiones_activas' => 0,
                    'total_sesiones' => 0,
                    'ultima_actividad' => null
                ]
            ];
        }
    }
}