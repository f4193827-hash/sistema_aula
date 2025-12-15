<?php
// controllers/HorarioController.php
require_once __DIR__ . '/../models/HorarioModel.php';

class HorarioController
{
    private $horarioModel;
    private $uploadDir = '../uploads/horarios/';

    public function __construct()
    {
        $this->horarioModel = new HorarioModel();

        // Crear directorio si no existe
        if (!file_exists($this->uploadDir)) {
            mkdir($this->uploadDir, 0777, true);
        }
    }

    /**
     * Subir y crear un nuevo horario
     */
    public function crear($datos, $archivo)
    {
        try {
            // Validaciones básicas
            if (empty($datos['tipo']) || empty($datos['titulo']) || empty($datos['dni_director'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'Faltan campos obligatorios'
                ];
            }

            // Validar tipo de horario
            if (!in_array($datos['tipo'], ['clases', 'atencion_padres', 'general'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'Tipo de horario no válido'
                ];
            }

            // Validaciones específicas por tipo
            if ($datos['tipo'] == 'clases' && (empty($datos['grado']) || empty($datos['seccion']))) {
                return [
                    'exito' => false,
                    'mensaje' => 'Para horarios de clases debe especificar grado y sección'
                ];
            }

            if ($datos['tipo'] == 'atencion_padres' && empty($datos['dni_docente'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'Para horarios de atención debe especificar un docente'
                ];
            }

            // Validar archivo
            if (empty($archivo) || $archivo['error'] !== UPLOAD_ERR_OK) {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al subir la imagen'
                ];
            }

            // Validar tipo de archivo
            $tiposPermitidos = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            if (!in_array($archivo['type'], $tiposPermitidos)) {
                return [
                    'exito' => false,
                    'mensaje' => 'Solo se permiten imágenes (JPG, PNG, GIF)'
                ];
            }

            // Validar tamaño (max 5MB)
            if ($archivo['size'] > 5 * 1024 * 1024) {
                return [
                    'exito' => false,
                    'mensaje' => 'La imagen no debe superar los 5MB'
                ];
            }

            // Generar nombre único para la imagen
            $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
            $nombreArchivo = uniqid('horario_') . '_' . time() . '.' . $extension;
            $rutaDestino = $this->uploadDir . $nombreArchivo;

            // Mover archivo
            if (!move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al guardar la imagen'
                ];
            }

            // Preparar datos para guardar
            $datosHorario = [
                'tipo' => $datos['tipo'],
                'titulo' => $datos['titulo'],
                'descripcion' => $datos['descripcion'] ?? '',
                'ruta_imagen' => $rutaDestino,
                'grado' => ($datos['tipo'] == 'clases') ? $datos['grado'] : null,
                'seccion' => ($datos['tipo'] == 'clases') ? $datos['seccion'] : null,
                'dni_docente' => ($datos['tipo'] == 'atencion_padres') ? $datos['dni_docente'] : null,
                'año_academico' => $datos['año_academico'] ?? date('Y'),
                'dni_director' => $datos['dni_director']
            ];

            // Guardar en BD
            $id = $this->horarioModel->crear($datosHorario);

            if ($id) {
                return [
                    'exito' => true,
                    'mensaje' => 'Horario subido exitosamente',
                    'id_horario' => $id
                ];
            } else {
                // Si falla, eliminar imagen
                if (file_exists($rutaDestino)) {
                    unlink($rutaDestino);
                }
                return [
                    'exito' => false,
                    'mensaje' => 'Error al guardar el horario en la base de datos'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en crear horario: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al crear el horario: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener horarios según el rol del usuario
     */
    public function obtenerPorUsuario($dni, $rol, $año_academico = null)
    {
        try {
            if (!$año_academico) {
                $año_academico = date('Y');
            }

            $horarios = [];

            switch ($rol) {
                case 'director':
                    $horarios = $this->horarioModel->obtenerTodos($año_academico);
                    break;

                case 'docente':
                    $horarios = $this->horarioModel->obtenerPorDocente($dni, $año_academico);
                    break;

                case 'tutor':
                    $horarios = $this->horarioModel->obtenerPorTutor($dni, $año_academico);
                    break;

                default:
                    return [
                        'exito' => false,
                        'mensaje' => 'Rol no válido',
                        'horarios' => []
                    ];
            }

            return [
                'exito' => true,
                'horarios' => $horarios,
                'total' => count($horarios)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerPorUsuario: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener los horarios',
                'horarios' => []
            ];
        }
    }

    /**
     * Actualizar un horario
     */
    public function actualizar($id_horario, $datos, $archivo = null)
    {
        try {
            $horarioActual = $this->horarioModel->obtenerPorId($id_horario);

            if (!$horarioActual) {
                return [
                    'exito' => false,
                    'mensaje' => 'Horario no encontrado'
                ];
            }

            $datosActualizar = [
                'tipo' => $datos['tipo'],
                'titulo' => $datos['titulo'],
                'descripcion' => $datos['descripcion'] ?? '',
                'grado' => ($datos['tipo'] == 'clases') ? $datos['grado'] : null,
                'seccion' => ($datos['tipo'] == 'clases') ? $datos['seccion'] : null,
                'dni_docente' => ($datos['tipo'] == 'atencion_padres') ? $datos['dni_docente'] : null,
            ];

            // Si hay nueva imagen
            if ($archivo && $archivo['error'] === UPLOAD_ERR_OK) {
                // Validar imagen
                $tiposPermitidos = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
                if (!in_array($archivo['type'], $tiposPermitidos)) {
                    return [
                        'exito' => false,
                        'mensaje' => 'Solo se permiten imágenes'
                    ];
                }

                // Subir nueva imagen
                $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
                $nombreArchivo = uniqid('horario_') . '_' . time() . '.' . $extension;
                $rutaDestino = $this->uploadDir . $nombreArchivo;

                if (move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
                    $datosActualizar['ruta_imagen'] = $rutaDestino;

                    // Eliminar imagen anterior
                    if (file_exists($horarioActual['ruta_imagen'])) {
                        unlink($horarioActual['ruta_imagen']);
                    }
                }
            }

            $resultado = $this->horarioModel->actualizar($id_horario, $datosActualizar);

            if ($resultado) {
                return [
                    'exito' => true,
                    'mensaje' => 'Horario actualizado exitosamente'
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al actualizar el horario'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en actualizar horario: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al actualizar el horario: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Eliminar un horario
     */
    public function eliminar($id_horario)
    {
        try {
            $resultado = $this->horarioModel->eliminar($id_horario);

            if ($resultado) {
                return [
                    'exito' => true,
                    'mensaje' => 'Horario eliminado exitosamente'
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al eliminar el horario'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en eliminar horario: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al eliminar el horario: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener estadísticas
     */
    public function obtenerEstadisticas($año_academico = null)
    {
        try {
            return [
                'exito' => true,
                'estadisticas' => $this->horarioModel->obtenerEstadisticas($año_academico)
            ];
        } catch (Exception $e) {
            error_log("Error en obtenerEstadisticas: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener estadísticas',
                'estadisticas' => []
            ];
        }
    }
}