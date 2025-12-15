<?php
// controllers/GestionMatriculasController.php
require_once __DIR__ . '/../models/AlumnoModel.php';
require_once __DIR__ . '/../models/CursoModel.php';
require_once __DIR__ . '/../utilidades/conexion.php';

class GestionMatriculasController
{
    private $alumnoModel;
    private $cursoModel;

    public function __construct()
    {
        $this->alumnoModel = new AlumnoModel();
        $this->cursoModel = new CursoModel();
    }

    /**
     * Obtiene estadísticas generales de matrículas
     */
    public function obtenerEstadisticas()
    {
        global $conn;

        try {
            $stats = [];

            // Total de matrículas activas
            $sql = "SELECT COUNT(*) as count FROM alumno_matriculas WHERE estado = 'activa'";
            $result = $conn->query($sql);
            $stats['total_matriculas'] = $result->fetch_assoc()['count'];

            // Total de alumnos matriculados (únicos)
            $sql = "SELECT COUNT(DISTINCT dni_alumno) as count FROM alumno_matriculas WHERE estado = 'activa'";
            $result = $conn->query($sql);
            $stats['alumnos_matriculados'] = $result->fetch_assoc()['count'];

            // Total de docentes con alumnos matriculados
            $sql = "SELECT COUNT(DISTINCT dc.dni_docente) as count 
                    FROM docente_cursos dc 
                    JOIN alumno_matriculas am ON dc.id_asignacion_docente = am.id_asignacion_docente 
                    WHERE am.estado = 'activa' AND dc.activo = 1";
            $result = $conn->query($sql);
            $stats['docentes_con_alumnos'] = $result->fetch_assoc()['count'];

            // Total de cursos con matrículas
            $sql = "SELECT COUNT(DISTINCT dc.id_curso) as count 
                    FROM docente_cursos dc 
                    JOIN alumno_matriculas am ON dc.id_asignacion_docente = am.id_asignacion_docente 
                    WHERE am.estado = 'activa' AND dc.activo = 1";
            $result = $conn->query($sql);
            $stats['cursos_con_matriculas'] = $result->fetch_assoc()['count'];

            // Alumnos sin matricular
            $sql = "SELECT COUNT(*) as count 
                    FROM alumnos a 
                    WHERE a.activo = 1 
                    AND a.dni NOT IN (SELECT DISTINCT dni_alumno FROM alumno_matriculas WHERE estado = 'activa')";
            $result = $conn->query($sql);
            $stats['alumnos_sin_matricula'] = $result->fetch_assoc()['count'];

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
     * Obtiene lista de docentes con sus asignaciones y contadores
     */
    public function obtenerDocentes()
    {
        global $conn;

        try {
            $sql = "SELECT 
                        u.dni, u.nombre, u.apellido,
                        COUNT(dc.id_asignacion_docente) as total_cursos_asignados,
                        COUNT(am.id_matricula) as total_alumnos_matriculados,
                        GROUP_CONCAT(CONCAT(c.nombre, ' (', dc.grado, '-', dc.seccion, ')') SEPARATOR ', ') as cursos_detalle
                    FROM usuarios u
                    LEFT JOIN docente_cursos dc ON u.dni = dc.dni_docente AND dc.activo = 1
                    LEFT JOIN cursos c ON dc.id_curso = c.id_curso
                    LEFT JOIN alumno_matriculas am ON dc.id_asignacion_docente = am.id_asignacion_docente AND am.estado = 'activa'
                    WHERE u.rol = 'docente' AND u.activo = 1
                    GROUP BY u.dni, u.nombre, u.apellido
                    ORDER BY u.apellido, u.nombre";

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
     * Obtiene alumnos disponibles para matricular
     */
    public function obtenerAlumnosDisponibles()
    {
        global $conn;

        try {
            $sql = "SELECT dni, nombres, apellidos, grado, seccion 
                    FROM alumnos 
                    WHERE activo = 1 
                    ORDER BY grado, seccion, apellidos, nombres";

            $result = $conn->query($sql);

            $alumnos = [];
            while ($row = $result->fetch_assoc()) {
                $alumnos[] = $row;
            }

            return [
                'exito' => true,
                'alumnos' => $alumnos,
                'total' => count($alumnos)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerAlumnosDisponibles: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener alumnos',
                'alumnos' => []
            ];
        }
    }

    /**
     * Obtiene cursos/asignaciones disponibles para matricular
     */
    public function obtenerCursosDisponibles()
    {
        global $conn;

        try {
            $sql = "SELECT 
                        dc.id_asignacion_docente,
                        c.nombre as nombre_curso,
                        dc.grado, dc.seccion,
                        u.nombre, u.apellido
                    FROM docente_cursos dc
                    JOIN cursos c ON dc.id_curso = c.id_curso
                    JOIN usuarios u ON dc.dni_docente = u.dni
                    WHERE dc.activo = 1
                    ORDER BY dc.grado, dc.seccion, c.nombre";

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
            error_log("Error en obtenerCursosDisponibles: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener cursos',
                'cursos' => []
            ];
        }
    }

    /**
     * Obtiene matrículas recientes
     */
    public function obtenerMatriculasRecientes($limite = 10)
    {
        global $conn;

        try {
            $sql = "SELECT 
                        am.id_matricula, am.fecha_matricula,
                        a.nombres, a.apellidos, a.grado, a.seccion,
                        u.nombre as nombre_docente, u.apellido as apellido_docente,
                        c.nombre as nombre_curso,
                        dc.grado as curso_grado, dc.seccion as curso_seccion
                    FROM alumno_matriculas am
                    JOIN alumnos a ON am.dni_alumno = a.dni
                    JOIN docente_cursos dc ON am.id_asignacion_docente = dc.id_asignacion_docente
                    JOIN usuarios u ON dc.dni_docente = u.dni
                    JOIN cursos c ON dc.id_curso = c.id_curso
                    WHERE am.estado = 'activa'
                    ORDER BY am.fecha_matricula DESC
                    LIMIT ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $limite);
            $stmt->execute();
            $result = $stmt->get_result();

            $matriculas = [];
            while ($row = $result->fetch_assoc()) {
                $matriculas[] = $row;
            }

            $stmt->close();

            return [
                'exito' => true,
                'matriculas' => $matriculas,
                'total' => count($matriculas)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerMatriculasRecientes: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener matrículas recientes',
                'matriculas' => []
            ];
        }
    }

    /**
     * Obtiene distribución de matrículas por grado
     */
    public function obtenerDistribucionPorGrados()
    {
        global $conn;

        try {
            $sql = "SELECT 
                        a.grado,
                        COUNT(am.id_matricula) as total_matriculas,
                        COUNT(DISTINCT am.dni_alumno) as alumnos_unicos
                    FROM alumno_matriculas am
                    JOIN alumnos a ON am.dni_alumno = a.dni
                    WHERE am.estado = 'activa'
                    GROUP BY a.grado
                    ORDER BY a.grado";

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
     * Matricula a un alumno en un curso
     */
    public function matricularAlumno($datos)
    {
        global $conn;

        try {
            // Validaciones
            if (empty($datos['dni_alumno']) || empty($datos['id_asignacion_docente'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'Todos los campos son obligatorios'
                ];
            }

            // Verificar si ya está matriculado
            $stmt = $conn->prepare("SELECT * FROM alumno_matriculas WHERE dni_alumno = ? AND id_asignacion_docente = ? AND estado = 'activa'");
            $stmt->bind_param("si", $datos['dni_alumno'], $datos['id_asignacion_docente']);
            $stmt->execute();
            $resultado = $stmt->get_result();

            if ($resultado->num_rows > 0) {
                $stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'El alumno ya está matriculado en este curso'
                ];
            }
            $stmt->close();

            // Insertar nueva matrícula
            $stmt = $conn->prepare("INSERT INTO alumno_matriculas (dni_alumno, id_asignacion_docente, fecha_matricula, estado) VALUES (?, ?, NOW(), 'activa')");
            $stmt->bind_param("si", $datos['dni_alumno'], $datos['id_asignacion_docente']);

            if ($stmt->execute()) {
                $stmt->close();
                return [
                    'exito' => true,
                    'mensaje' => 'Alumno matriculado exitosamente'
                ];
            } else {
                $error = $stmt->error;
                $stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'Error al matricular al alumno: ' . $error
                ];
            }

        } catch (Exception $e) {
            error_log("Error en matricularAlumno: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al matricular al alumno: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Desmatricula a un alumno
     */
    public function desmatricularAlumno($idMatricula)
    {
        global $conn;

        try {
            $stmt = $conn->prepare("UPDATE alumno_matriculas SET estado = 'inactiva' WHERE id_matricula = ?");
            $stmt->bind_param("i", $idMatricula);

            if ($stmt->execute()) {
                $stmt->close();
                return [
                    'exito' => true,
                    'mensaje' => 'Alumno desmatriculado exitosamente'
                ];
            } else {
                $error = $stmt->error;
                $stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'Error al desmatricular al alumno: ' . $error
                ];
            }

        } catch (Exception $e) {
            error_log("Error en desmatricularAlumno: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al desmatricular al alumno: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene matrículas de un alumno específico
     */
    public function obtenerMatriculasAlumno($dniAlumno)
    {
        global $conn;

        try {
            $sql = "SELECT 
                        am.id_matricula, am.fecha_matricula, am.estado,
                        c.nombre as nombre_curso,
                        dc.grado, dc.seccion,
                        u.nombre as nombre_docente, u.apellido as apellido_docente
                    FROM alumno_matriculas am
                    JOIN docente_cursos dc ON am.id_asignacion_docente = dc.id_asignacion_docente
                    JOIN cursos c ON dc.id_curso = c.id_curso
                    JOIN usuarios u ON dc.dni_docente = u.dni
                    WHERE am.dni_alumno = ?
                    ORDER BY am.fecha_matricula DESC";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $dniAlumno);
            $stmt->execute();
            $result = $stmt->get_result();

            $matriculas = [];
            while ($row = $result->fetch_assoc()) {
                $matriculas[] = $row;
            }

            $stmt->close();

            return [
                'exito' => true,
                'matriculas' => $matriculas,
                'total' => count($matriculas)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerMatriculasAlumno: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener matrículas del alumno',
                'matriculas' => []
            ];
        }
    }

    /**
     * Obtiene alumnos matriculados en un curso específico
     */
    public function obtenerAlumnosPorCurso($idAsignacionDocente)
    {
        global $conn;

        try {
            $sql = "SELECT 
                        a.dni, a.nombres, a.apellidos, a.grado, a.seccion,
                        am.fecha_matricula
                    FROM alumno_matriculas am
                    JOIN alumnos a ON am.dni_alumno = a.dni
                    WHERE am.id_asignacion_docente = ? AND am.estado = 'activa'
                    ORDER BY a.apellidos, a.nombres";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $idAsignacionDocente);
            $stmt->execute();
            $result = $stmt->get_result();

            $alumnos = [];
            while ($row = $result->fetch_assoc()) {
                $alumnos[] = $row;
            }

            $stmt->close();

            return [
                'exito' => true,
                'alumnos' => $alumnos,
                'total' => count($alumnos)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerAlumnosPorCurso: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener alumnos del curso',
                'alumnos' => []
            ];
        }
    }

    /**
     * Matricula masiva de alumnos
     */
    public function matricularMasivo($alumnos, $idAsignacionDocente)
    {
        global $conn;

        try {
            $conn->begin_transaction();

            $exitosos = 0;
            $errores = 0;

            foreach ($alumnos as $dniAlumno) {
                // Verificar si ya está matriculado
                $stmt = $conn->prepare("SELECT * FROM alumno_matriculas WHERE dni_alumno = ? AND id_asignacion_docente = ? AND estado = 'activa'");
                $stmt->bind_param("si", $dniAlumno, $idAsignacionDocente);
                $stmt->execute();
                $resultado = $stmt->get_result();

                if ($resultado->num_rows > 0) {
                    $errores++;
                    $stmt->close();
                    continue;
                }
                $stmt->close();

                // Insertar matrícula
                $stmt = $conn->prepare("INSERT INTO alumno_matriculas (dni_alumno, id_asignacion_docente, fecha_matricula, estado) VALUES (?, ?, NOW(), 'activa')");
                $stmt->bind_param("si", $dniAlumno, $idAsignacionDocente);

                if ($stmt->execute()) {
                    $exitosos++;
                } else {
                    $errores++;
                }
                $stmt->close();
            }

            if ($errores == 0) {
                $conn->commit();
                return [
                    'exito' => true,
                    'mensaje' => "Se matricularon exitosamente $exitosos alumno(s)",
                    'exitosos' => $exitosos,
                    'errores' => $errores
                ];
            } else {
                $conn->rollback();
                return [
                    'exito' => false,
                    'mensaje' => "Error en la matrícula masiva. $exitosos exitosas, $errores con errores",
                    'exitosos' => $exitosos,
                    'errores' => $errores
                ];
            }

        } catch (Exception $e) {
            $conn->rollback();
            error_log("Error en matricularMasivo: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error en la matrícula masiva: ' . $e->getMessage()
            ];
        }
    }
}