<?php
// controllers/DirectorHorarioController.php
require_once __DIR__ . '/../models/HorarioModel.php';
require_once __DIR__ . '/../models/Usuario.php';

class DirectorHorarioController
{
    private $horarioModel;
    private $usuarioModel;
    private $uploadDir = '../uploads/horarios/';

    public function __construct()
    {
        $this->horarioModel = new HorarioModel();
        $this->usuarioModel = new Usuario();

        // Crear directorio si no existe
        if (!file_exists($this->uploadDir)) {
            mkdir($this->uploadDir, 0777, true);
        }
    }

    /**
     * Crear un nuevo horario (Director)
     */
    public function crearHorario($datos, $archivo)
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
            error_log("Error en crearHorario: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al crear el horario: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener horarios enviados por el director con filtros
     */
    public function obtenerHorariosEnviados($dni_director, $filtros = [])
    {
        try {
            $año_academico = isset($filtros['año_academico']) ? $filtros['año_academico'] : date('Y');

            // Obtener todos los horarios
            $horarios = $this->horarioModel->obtenerTodos($año_academico);

            // Aplicar filtros adicionales si existen
            if (!empty($filtros)) {
                $horarios = array_filter($horarios, function ($horario) use ($filtros) {
                    if (isset($filtros['tipo']) && !empty($filtros['tipo'])) {
                        if ($horario['tipo'] !== $filtros['tipo']) {
                            return false;
                        }
                    }
                    if (isset($filtros['grado']) && !empty($filtros['grado'])) {
                        if ($horario['grado'] !== $filtros['grado']) {
                            return false;
                        }
                    }
                    return true;
                });
            }

            return [
                'exito' => true,
                'horarios' => array_values($horarios),
                'total' => count($horarios)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerHorariosEnviados: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener los horarios',
                'horarios' => []
            ];
        }
    }

    /**
     * Obtener horarios para docentes
     */
    public function obtenerHorariosDocente($dni_docente, $año_academico = null)
    {
        try {
            if (!$año_academico) {
                $año_academico = date('Y');
            }

            $horarios = $this->horarioModel->obtenerPorDocente($dni_docente, $año_academico);

            return [
                'exito' => true,
                'horarios' => $horarios,
                'total' => count($horarios)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerHorariosDocente: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener los horarios',
                'horarios' => []
            ];
        }
    }

    /**
     * Obtener horarios para tutores
     */
    public function obtenerHorariosTutor($dni_tutor, $año_academico = null)
    {
        try {
            if (!$año_academico) {
                $año_academico = date('Y');
            }

            $horarios = $this->horarioModel->obtenerPorTutor($dni_tutor, $año_academico);

            return [
                'exito' => true,
                'horarios' => $horarios,
                'total' => count($horarios)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerHorariosTutor: " . $e->getMessage());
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
    public function actualizarHorario($id_horario, $datos, $dni_director, $archivo = null)
    {
        try {
            $horarioActual = $this->horarioModel->obtenerPorId($id_horario);

            if (!$horarioActual) {
                return [
                    'exito' => false,
                    'mensaje' => 'Horario no encontrado'
                ];
            }

            // Verificar que el director sea el mismo que lo creó
            if ($horarioActual['dni_director'] !== $dni_director) {
                return [
                    'exito' => false,
                    'mensaje' => 'No tiene permisos para modificar este horario'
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
            error_log("Error en actualizarHorario: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al actualizar el horario: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Eliminar un horario
     */
    public function eliminarHorario($id_horario, $dni_director)
    {
        try {
            $horario = $this->horarioModel->obtenerPorId($id_horario);

            if (!$horario) {
                return [
                    'exito' => false,
                    'mensaje' => 'Horario no encontrado'
                ];
            }

            // Verificar que el director sea el mismo que lo creó
            if ($horario['dni_director'] !== $dni_director) {
                return [
                    'exito' => false,
                    'mensaje' => 'No tiene permisos para eliminar este horario'
                ];
            }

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
            error_log("Error en eliminarHorario: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al eliminar el horario: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener estadísticas de horarios
     */
    public function obtenerEstadisticas($dni_director = null)
    {
        try {
            $año_academico = date('Y');
            $stats = $this->horarioModel->obtenerEstadisticas($año_academico);

            // Estadísticas adicionales
            global $conn;

            // Total horarios del director
            if ($dni_director) {
                $sql = "SELECT COUNT(*) as count FROM horarios WHERE dni_director = ? AND activo = 1 AND año_academico = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $dni_director, $año_academico);
                $stmt->execute();
                $stats['total_enviados'] = $stmt->get_result()->fetch_assoc()['count'];
                $stmt->close();
            }

            // Horarios del mes actual
            $sql = "SELECT COUNT(*) as count FROM horarios WHERE activo = 1 AND año_academico = ? AND MONTH(fecha_subida) = MONTH(CURDATE())";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $año_academico);
            $stmt->execute();
            $stats['horarios_mes'] = $stmt->get_result()->fetch_assoc()['count'];
            $stmt->close();

            return [
                'exito' => true,
                'estadisticas' => $stats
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

    /**
     * Obtener todos los docentes activos (para formularios)
     */
    public function obtenerDocentes()
    {
        try {
            global $conn;

            $sql = "SELECT dni, nombre, apellido FROM usuarios WHERE rol = 'docente' AND activo = 1 ORDER BY apellido, nombre";
            $result = $conn->query($sql);

            $docentes = [];
            while ($row = $result->fetch_assoc()) {
                $docentes[] = $row;
            }

            return [
                'exito' => true,
                'docentes' => $docentes
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerDocentes: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener docentes',
                'docentes' => []
            ];
        }
    }

    /**
     * Obtener grados y secciones únicos (para formularios)
     */
    public function obtenerGradosSecciones()
    {
        try {
            global $conn;

            $sql = "SELECT DISTINCT grado, seccion FROM alumnos WHERE activo = 1 ORDER BY grado, seccion";
            $result = $conn->query($sql);

            $grados_secciones = [];
            while ($row = $result->fetch_assoc()) {
                $grados_secciones[] = $row;
            }

            return [
                'exito' => true,
                'grados_secciones' => $grados_secciones
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerGradosSecciones: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener grados y secciones',
                'grados_secciones' => []
            ];
        }
    }
}