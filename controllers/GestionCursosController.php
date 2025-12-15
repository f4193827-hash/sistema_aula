<?php
// controllers/GestionCursosController.php
require_once __DIR__ . '/../models/CursoModel.php';
require_once __DIR__ . '/../utilidades/conexion.php';

class GestionCursosController
{
    private $cursoModel;

    public function __construct()
    {
        $this->cursoModel = new CursoModel();
    }

    /**
     * Obtiene estadísticas generales de cursos
     */
    public function obtenerEstadisticas()
    {
        global $conn;

        try {
            $stats = [];

            // Total de cursos
            $sql = "SELECT COUNT(*) as count FROM cursos";
            $result = $conn->query($sql);
            $stats['total_cursos'] = $result->fetch_assoc()['count'];

            // Total de docentes activos
            $sql = "SELECT COUNT(*) as count FROM usuarios WHERE rol = 'docente' AND activo = 1";
            $result = $conn->query($sql);
            $stats['total_docentes'] = $result->fetch_assoc()['count'];

            // Asignaciones activas
            $sql = "SELECT COUNT(*) as count FROM docente_cursos WHERE activo = 1";
            $result = $conn->query($sql);
            $stats['asignaciones_activas'] = $result->fetch_assoc()['count'];

            // Asignaciones inactivas
            $sql = "SELECT COUNT(*) as count FROM docente_cursos WHERE activo = 0";
            $result = $conn->query($sql);
            $stats['asignaciones_inactivas'] = $result->fetch_assoc()['count'];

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
     * Obtiene todos los docentes activos
     */
    public function obtenerDocentes()
    {
        global $conn;

        try {
            $sql = "SELECT dni, nombre, apellido FROM usuarios WHERE rol = 'docente' AND activo = 1 ORDER BY nombre, apellido";
            $result = $conn->query($sql);

            $docentes = [];
            while ($row = $result->fetch_assoc()) {
                $docentes[] = $row;
            }

            return [
                'exito' => true,
                'docentes' => $docentes,
                'total' => count($docentes)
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
     * Obtiene todos los cursos
     */
    public function obtenerCursos()
    {
        global $conn;

        try {
            $sql = "SELECT id_curso, nombre, creditos FROM cursos ORDER BY nombre";
            $result = $conn->query($sql);

            $cursos = [];
            while ($row = $result->fetch_assoc()) {
                $cursos[] = $row;
            }

            return [
                'exito' => true,
                'cursos' => $cursos,
                'total' => count($cursos)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerCursos: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener cursos',
                'cursos' => []
            ];
        }
    }

    /**
     * Obtiene grados únicos
     */
    public function obtenerGrados()
    {
        global $conn;

        try {
            $sql = "SELECT DISTINCT grado FROM docente_cursos WHERE grado IS NOT NULL AND grado != '' ORDER BY grado";
            $result = $conn->query($sql);

            $grados = [];
            while ($row = $result->fetch_assoc()) {
                $grados[] = $row;
            }

            return [
                'exito' => true,
                'grados' => $grados,
                'total' => count($grados)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerGrados: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener grados',
                'grados' => []
            ];
        }
    }

    /**
     * Obtiene asignaciones con filtros
     */
    public function obtenerAsignaciones($filtros = [])
    {
        global $conn;

        try {
            $where_conditions = [];
            $params = [];
            $types = '';

            // Filtro por docente
            if (!empty($filtros['docente'])) {
                $where_conditions[] = "(u.nombre LIKE ? OR u.apellido LIKE ? OR u.dni LIKE ?)";
                $search_term = "%{$filtros['docente']}%";
                $params[] = $search_term;
                $params[] = $search_term;
                $params[] = $search_term;
                $types .= 'sss';
            }

            // Filtro por curso
            if (!empty($filtros['curso'])) {
                $where_conditions[] = "c.nombre LIKE ?";
                $params[] = "%{$filtros['curso']}%";
                $types .= 's';
            }

            // Filtro por estado
            if ($filtros['estado'] !== '') {
                $where_conditions[] = "dc.activo = ?";
                $params[] = $filtros['estado'];
                $types .= 'i';
            }

            // Filtro por grado
            if (!empty($filtros['grado'])) {
                $where_conditions[] = "dc.grado = ?";
                $params[] = $filtros['grado'];
                $types .= 's';
            }

            $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

            $sql = "SELECT dc.*, 
                           u.nombre as nombre_docente, 
                           u.apellido as apellido_docente, 
                           c.nombre as nombre_curso, 
                           c.creditos
                    FROM docente_cursos dc
                    LEFT JOIN usuarios u ON dc.dni_docente = u.dni
                    LEFT JOIN cursos c ON dc.id_curso = c.id_curso
                    $where_clause 
                    ORDER BY dc.created_at DESC";

            if (!empty($params)) {
                $stmt = $conn->prepare($sql);
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            } else {
                $result = $conn->query($sql);
            }

            $asignaciones = [];
            while ($row = $result->fetch_assoc()) {
                $asignaciones[] = $row;
            }

            if (isset($stmt)) {
                $stmt->close();
            }

            return [
                'exito' => true,
                'asignaciones' => $asignaciones,
                'total' => count($asignaciones)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerAsignaciones: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener asignaciones',
                'asignaciones' => []
            ];
        }
    }

    /**
     * Obtiene distribución de asignaciones por grado
     */
    public function obtenerDistribucionPorGrados()
    {
        global $conn;

        try {
            $sql = "SELECT grado, 
                           COUNT(*) as cantidad, 
                           SUM(CASE WHEN activo = 1 THEN 1 ELSE 0 END) as activas
                    FROM docente_cursos 
                    WHERE grado IS NOT NULL AND grado != ''
                    GROUP BY grado 
                    ORDER BY grado";

            $result = $conn->query($sql);

            $distribucion = [];
            while ($row = $result->fetch_assoc()) {
                $distribucion[] = $row;
            }

            return [
                'exito' => true,
                'distribucion' => $distribucion,
                'total' => count($distribucion)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerDistribucionPorGrados: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener distribución por grados',
                'distribucion' => []
            ];
        }
    }

    /**
     * Obtiene cursos más asignados
     */
    public function obtenerCursosPopulares($limite = 5)
    {
        global $conn;

        try {
            $sql = "SELECT c.nombre, 
                           COUNT(dc.id_asignacion_docente) as total_asignaciones,
                           SUM(CASE WHEN dc.activo = 1 THEN 1 ELSE 0 END) as asignaciones_activas
                    FROM cursos c
                    LEFT JOIN docente_cursos dc ON c.id_curso = dc.id_curso
                    GROUP BY c.id_curso, c.nombre
                    HAVING total_asignaciones > 0
                    ORDER BY total_asignaciones DESC
                    LIMIT ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $limite);
            $stmt->execute();
            $result = $stmt->get_result();

            $cursos = [];
            while ($row = $result->fetch_assoc()) {
                $cursos[] = $row;
            }

            $stmt->close();

            return [
                'exito' => true,
                'cursos' => $cursos,
                'total' => count($cursos)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerCursosPopulares: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener cursos populares',
                'cursos' => []
            ];
        }
    }

    /**
     * Asigna un curso a un docente
     */
    public function asignarCurso($datos)
    {
        global $conn;

        try {
            // Validar datos obligatorios
            if (
                empty($datos['dni_docente']) || empty($datos['id_curso']) ||
                empty($datos['año_academico']) || empty($datos['numero_sesiones']) ||
                empty($datos['grado']) || empty($datos['seccion'])
            ) {
                return [
                    'exito' => false,
                    'mensaje' => 'Todos los campos son obligatorios'
                ];
            }

            // Verificar si ya existe la asignación
            $check_stmt = $conn->prepare("SELECT id_asignacion_docente 
                                          FROM docente_cursos 
                                          WHERE dni_docente = ? 
                                            AND id_curso = ? 
                                            AND año_academico = ? 
                                            AND grado = ? 
                                            AND seccion = ? 
                                            AND activo = 1");
            $check_stmt->bind_param(
                "siiss",
                $datos['dni_docente'],
                $datos['id_curso'],
                $datos['año_academico'],
                $datos['grado'],
                $datos['seccion']
            );
            $check_stmt->execute();
            $existing = $check_stmt->get_result();

            if ($existing->num_rows > 0) {
                $check_stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'Ya existe una asignación activa para este docente en este curso, grado y sección'
                ];
            }
            $check_stmt->close();

            // Crear la asignación
            $stmt = $conn->prepare("INSERT INTO docente_cursos 
                                   (dni_docente, id_curso, año_academico, numero_sesiones, grado, seccion, activo) 
                                   VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->bind_param(
                "siiiss",
                $datos['dni_docente'],
                $datos['id_curso'],
                $datos['año_academico'],
                $datos['numero_sesiones'],
                $datos['grado'],
                $datos['seccion']
            );

            if ($stmt->execute()) {
                $stmt->close();
                return [
                    'exito' => true,
                    'mensaje' => 'Curso asignado exitosamente al docente'
                ];
            } else {
                $error = $conn->error;
                $stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'Error al asignar el curso: ' . $error
                ];
            }

        } catch (Exception $e) {
            error_log("Error en asignarCurso: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al asignar el curso: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Desactiva una asignación
     */
    public function desactivarAsignacion($idAsignacion)
    {
        global $conn;

        try {
            $stmt = $conn->prepare("UPDATE docente_cursos SET activo = 0 WHERE id_asignacion_docente = ?");
            $stmt->bind_param("i", $idAsignacion);

            if ($stmt->execute()) {
                $stmt->close();
                return [
                    'exito' => true,
                    'mensaje' => 'Asignación desactivada exitosamente'
                ];
            } else {
                $stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'Error al desactivar la asignación'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en desactivarAsignacion: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al desactivar la asignación: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Activa una asignación
     */
    public function activarAsignacion($idAsignacion)
    {
        global $conn;

        try {
            $stmt = $conn->prepare("UPDATE docente_cursos SET activo = 1 WHERE id_asignacion_docente = ?");
            $stmt->bind_param("i", $idAsignacion);

            if ($stmt->execute()) {
                $stmt->close();
                return [
                    'exito' => true,
                    'mensaje' => 'Asignación activada exitosamente'
                ];
            } else {
                $stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'Error al activar la asignación'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en activarAsignacion: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al activar la asignación: ' . $e->getMessage()
            ];
        }
    }
    /**
     * Crea un nuevo curso
     */
    /**
     * Actualiza un curso existente
     */
    public function actualizarCurso($idCurso, $datos)
    {
        try {
            // Validar datos obligatorios
            if (empty($datos['nombre']) || empty($datos['creditos'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'El nombre y los créditos son obligatorios'
                ];
            }

            // Validar créditos
            if (!is_numeric($datos['creditos']) || $datos['creditos'] < 1 || $datos['creditos'] > 10) {
                return [
                    'exito' => false,
                    'mensaje' => 'Los créditos deben ser un número entre 1 y 10'
                ];
            }

            // Verificar que el curso existe
            global $conn;
            $check_stmt = $conn->prepare("SELECT id_curso FROM cursos WHERE id_curso = ?");
            $check_stmt->bind_param("i", $idCurso);
            $check_stmt->execute();
            $result = $check_stmt->get_result();

            if ($result->num_rows === 0) {
                $check_stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'El curso no existe'
                ];
            }
            $check_stmt->close();

            // Verificar si ya existe otro curso con ese nombre
            $check_stmt = $conn->prepare("SELECT id_curso FROM cursos WHERE nombre = ? AND id_curso != ? AND activo = 1");
            $check_stmt->bind_param("si", $datos['nombre'], $idCurso);
            $check_stmt->execute();
            $existing = $check_stmt->get_result();

            if ($existing->num_rows > 0) {
                $check_stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'Ya existe otro curso con este nombre'
                ];
            }
            $check_stmt->close();

            // Actualizar el curso usando el modelo
            $resultado = $this->cursoModel->actualizar($idCurso, $datos);

            if ($resultado) {
                return [
                    'exito' => true,
                    'mensaje' => 'Curso actualizado exitosamente'
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al actualizar el curso'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en actualizarCurso: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al actualizar el curso: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Desactiva un curso
     */
    public function desactivarCurso($idCurso)
    {
        try {
            // Verificar que no tenga asignaciones activas
            global $conn;
            $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM docente_cursos WHERE id_curso = ? AND activo = 1");
            $check_stmt->bind_param("i", $idCurso);
            $check_stmt->execute();
            $result = $check_stmt->get_result();
            $row = $result->fetch_assoc();
            $check_stmt->close();

            if ($row['count'] > 0) {
                return [
                    'exito' => false,
                    'mensaje' => 'No se puede desactivar el curso porque tiene asignaciones activas'
                ];
            }

            $resultado = $this->cursoModel->desactivar($idCurso);

            if ($resultado) {
                return [
                    'exito' => true,
                    'mensaje' => 'Curso desactivado exitosamente'
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al desactivar el curso'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en desactivarCurso: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al desactivar el curso: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Activa un curso
     */
    public function activarCurso($idCurso)
    {
        global $conn;

        try {
            $stmt = $conn->prepare("UPDATE cursos SET activo = 1 WHERE id_curso = ?");
            $stmt->bind_param("i", $idCurso);

            if ($stmt->execute()) {
                $stmt->close();
                return [
                    'exito' => true,
                    'mensaje' => 'Curso activado exitosamente'
                ];
            } else {
                $stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'Error al activar el curso'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en activarCurso: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al activar el curso: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene todos los cursos con filtros (incluyendo inactivos)
     */
    public function obtenerTodosCursos($filtros = [])
    {
        global $conn;

        try {
            $where_conditions = [];
            $params = [];
            $types = '';

            // Filtro por nombre - CORREGIDO: agregar alias de tabla
            if (!empty($filtros['nombre'])) {
                $where_conditions[] = "c.nombre LIKE ?";
                $params[] = "%{$filtros['nombre']}%";
                $types .= 's';
            }

            // Filtro por estado - CORREGIDO: agregar alias de tabla
            if (isset($filtros['estado']) && $filtros['estado'] !== '') {
                $where_conditions[] = "c.activo = ?";
                $params[] = $filtros['estado'];
                $types .= 'i';
            }

            $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

            $sql = "SELECT 
                c.id_curso,
                c.nombre,
                c.creditos,
                c.activo,
                c.created_at,
                COUNT(DISTINCT dc.id_asignacion_docente) as total_asignaciones,
                SUM(CASE WHEN dc.activo = 1 THEN 1 ELSE 0 END) as asignaciones_activas
            FROM cursos c
            LEFT JOIN docente_cursos dc ON c.id_curso = dc.id_curso
            $where_clause
            GROUP BY c.id_curso, c.nombre, c.creditos, c.activo, c.created_at
            ORDER BY c.nombre";

            if (!empty($params)) {
                $stmt = $conn->prepare($sql);

                // Verificar si prepare fue exitoso
                if (!$stmt) {
                    throw new Exception("Error en prepare: " . $conn->error);
                }

                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            } else {
                $result = $conn->query($sql);

                // Verificar si query fue exitoso
                if (!$result) {
                    throw new Exception("Error en query: " . $conn->error);
                }
            }

            $cursos = [];
            while ($row = $result->fetch_assoc()) {
                $cursos[] = $row;
            }

            if (isset($stmt)) {
                $stmt->close();
            }

            return [
                'exito' => true,
                'cursos' => $cursos,
                'total' => count($cursos)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerTodosCursos: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener cursos: ' . $e->getMessage(),
                'cursos' => []
            ];
        }
    }

    public function crearCurso($datos)
    {
        try {
            // Validar datos obligatorios
            if (empty($datos['nombre']) || empty($datos['creditos'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'El nombre y los créditos son obligatorios'
                ];
            }

            // Validar créditos
            if (!is_numeric($datos['creditos']) || $datos['creditos'] < 1 || $datos['creditos'] > 10) {
                return [
                    'exito' => false,
                    'mensaje' => 'Los créditos deben ser un número entre 1 y 10'
                ];
            }

            // Verificar si ya existe un curso con ese nombre
            global $conn;
            $check_stmt = $conn->prepare("SELECT id_curso FROM cursos WHERE nombre = ? AND activo = 1");
            $check_stmt->bind_param("s", $datos['nombre']);
            $check_stmt->execute();
            $existing = $check_stmt->get_result();

            if ($existing->num_rows > 0) {
                $check_stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'Ya existe un curso con este nombre'
                ];
            }
            $check_stmt->close();

            // Crear el curso usando el modelo
            $idCurso = $this->cursoModel->crear($datos);

            if ($idCurso) {
                return [
                    'exito' => true,
                    'mensaje' => 'Curso creado exitosamente',
                    'id_curso' => $idCurso
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al crear el curso'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en crearCurso: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al crear el curso: ' . $e->getMessage()
            ];
        }
    }
}