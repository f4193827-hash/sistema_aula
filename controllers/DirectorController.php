<?php
// controllers/DirectorController.php
require_once __DIR__ . '/../models/CursoModel.php';
require_once __DIR__ . '/../models/NotaModel.php';
require_once __DIR__ . '/../models/AlumnoModel.php';
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/SolicitudModel.php';

class DirectorController
{
    private $cursoModel;
    private $notaModel;
    private $alumnoModel;
    private $usuarioModel;
    private $solicitudModel;

    public function __construct()
    {
        $this->cursoModel = new CursoModel();
        $this->notaModel = new NotaModel();
        $this->alumnoModel = new AlumnoModel();
        $this->usuarioModel = new Usuario();
        $this->solicitudModel = new SolicitudModel();
    }

    /**
     * Obtiene todas las estadísticas para el dashboard del director
     */
    public function obtenerEstadisticasGenerales()
    {
        try {
            $estadisticas = [];

            // Estadísticas de usuarios
            $estadisticas['usuarios'] = $this->obtenerEstadisticasUsuarios();

            // Estadísticas de alumnos
            $estadisticas['alumnos'] = $this->obtenerEstadisticasAlumnos();

            // Estadísticas de cursos
            $estadisticas['cursos'] = $this->obtenerEstadisticasCursos();

            // Estadísticas de solicitudes
            $estadisticas['solicitudes'] = $this->obtenerEstadisticasSolicitudes();

            // Estadísticas de notas
            $estadisticas['notas'] = $this->obtenerEstadisticasNotas();

            // Estadísticas de sesiones
            $estadisticas['sesiones'] = $this->obtenerEstadisticasSesiones();

            return [
                'exito' => true,
                'estadisticas' => $estadisticas
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerEstadisticasGenerales: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener las estadísticas',
                'estadisticas' => []
            ];
        }
    }

    /**
     * Obtiene estadísticas de usuarios
     */
    private function obtenerEstadisticasUsuarios()
    {
        global $conn;

        $stats = [];

        // Total de usuarios
        $sql = "SELECT COUNT(*) as count FROM usuarios";
        $result = $conn->query($sql);
        $stats['total_usuarios'] = $result->fetch_assoc()['count'];

        // Usuarios activos
        $sql = "SELECT COUNT(*) as count FROM usuarios WHERE activo = 1";
        $result = $conn->query($sql);
        $stats['usuarios_activos'] = $result->fetch_assoc()['count'];

        // Total docentes
        $sql = "SELECT COUNT(*) as count FROM usuarios WHERE rol = 'docente'";
        $result = $conn->query($sql);
        $stats['total_docentes'] = $result->fetch_assoc()['count'];

        // Total directores
        $sql = "SELECT COUNT(*) as count FROM usuarios WHERE rol = 'director'";
        $result = $conn->query($sql);
        $stats['total_directores'] = $result->fetch_assoc()['count'];

        // Total tutores
        $sql = "SELECT COUNT(*) as count FROM usuarios WHERE rol = 'tutor'";
        $result = $conn->query($sql);
        $stats['total_tutores'] = $result->fetch_assoc()['count'];

        return $stats;
    }

    /**
     * Obtiene estadísticas de alumnos
     */
    private function obtenerEstadisticasAlumnos()
    {
        global $conn;

        $stats = [];

        // Total estudiantes activos
        $sql = "SELECT COUNT(*) as count FROM alumnos WHERE activo = 1";
        $result = $conn->query($sql);
        $stats['total_estudiantes'] = $result->fetch_assoc()['count'];

        // Estudiantes inactivos
        $sql = "SELECT COUNT(*) as count FROM alumnos WHERE activo = 0";
        $result = $conn->query($sql);
        $stats['estudiantes_inactivos'] = $result->fetch_assoc()['count'];

        return $stats;
    }

    /**
     * Obtiene estadísticas de cursos
     */
    private function obtenerEstadisticasCursos()
    {
        global $conn;

        $stats = [];

        // Total cursos
        $sql = "SELECT COUNT(*) as count FROM cursos WHERE activo = 1";
        $result = $conn->query($sql);
        $stats['total_cursos'] = $result->fetch_assoc()['count'];

        // Asignaciones activas
        $sql = "SELECT COUNT(*) as count FROM docente_cursos WHERE activo = 1 AND año_academico = YEAR(CURDATE())";
        $result = $conn->query($sql);
        $stats['asignaciones_activas'] = $result->fetch_assoc()['count'];

        return $stats;
    }

    /**
     * Obtiene estadísticas de solicitudes
     */
    private function obtenerEstadisticasSolicitudes()
    {
        global $conn;

        $stats = [];

        // Solicitudes pendientes
        $sql = "SELECT COUNT(*) as count FROM solicitudes_modificacion WHERE estado = 'pendiente'";
        $result = $conn->query($sql);
        $stats['solicitudes_pendientes'] = $result->fetch_assoc()['count'];

        // Solicitudes aprobadas
        $sql = "SELECT COUNT(*) as count FROM solicitudes_modificacion WHERE estado = 'aprobada'";
        $result = $conn->query($sql);
        $stats['solicitudes_aprobadas'] = $result->fetch_assoc()['count'];

        // Solicitudes rechazadas
        $sql = "SELECT COUNT(*) as count FROM solicitudes_modificacion WHERE estado = 'rechazada'";
        $result = $conn->query($sql);
        $stats['solicitudes_rechazadas'] = $result->fetch_assoc()['count'];

        return $stats;
    }

    /**
     * Obtiene estadísticas de notas
     */
    private function obtenerEstadisticasNotas()
    {
        global $conn;

        $stats = [];

        // Total notas
        $sql = "SELECT COUNT(*) as count FROM notas";
        $result = $conn->query($sql);
        $stats['total_notas'] = $result->fetch_assoc()['count'];

        // Promedio general
        $sql = "SELECT AVG(valor_nota) as promedio FROM notas";
        $result = $conn->query($sql);
        $promedio = $result->fetch_assoc()['promedio'];
        $stats['promedio_general'] = $promedio ? round($promedio, 1) : 0;

        return $stats;
    }

    /**
     * Obtiene estadísticas de sesiones
     */
    private function obtenerEstadisticasSesiones()
    {
        global $conn;

        $stats = [];

        // Sesiones activas
        $sql = "SELECT COUNT(*) as count FROM sesiones WHERE activa = 1";
        $result = $conn->query($sql);
        $stats['sesiones_activas'] = $result->fetch_assoc()['count'];

        return $stats;
    }

    /**
     * Obtiene distribución de alumnos por grado
     */
    public function obtenerDistribucionPorGrados()
    {
        global $conn;

        try {
            $sql = "SELECT grado, COUNT(*) as cantidad 
                    FROM alumnos 
                    WHERE activo = 1 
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
                'mensaje' => 'Error al obtener la distribución por grados',
                'distribucion' => []
            ];
        }
    }

    /**
     * Obtiene rendimiento académico por grado
     */
    public function obtenerRendimientoPorGrado()
    {
        global $conn;

        try {
            $sql = "SELECT a.grado, 
                           AVG(n.valor_nota) as promedio_grado, 
                           COUNT(n.id_nota) as total_notas,
                           COUNT(DISTINCT a.dni) as total_alumnos
                    FROM notas n 
                    JOIN alumnos a ON n.dni_alumno = a.dni 
                    WHERE a.activo = 1
                    GROUP BY a.grado 
                    ORDER BY promedio_grado DESC";

            $result = $conn->query($sql);

            $rendimiento = [];
            while ($row = $result->fetch_assoc()) {
                $row['promedio_grado'] = round($row['promedio_grado'], 2);
                $rendimiento[] = $row;
            }

            return [
                'exito' => true,
                'rendimiento' => $rendimiento,
                'total' => count($rendimiento)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerRendimientoPorGrado: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener el rendimiento por grado',
                'rendimiento' => []
            ];
        }
    }

    /**
     * Obtiene solicitudes recientes (últimas 5)
     */
    public function obtenerSolicitudesRecientes($limite = 5)
    {
        global $conn;

        try {
            $sql = "SELECT s.*, 
                           u1.nombre as nombre_docente, 
                           u1.apellido as apellido_docente, 
                           a.nombres as nombre_alumno, 
                           a.apellidos as apellido_alumno,
                           c.nombre as curso_nombre,
                           DATEDIFF(NOW(), s.fecha_solicitud) as dias_transcurridos
                    FROM solicitudes_modificacion s 
                    LEFT JOIN usuarios u1 ON s.dni_docente = u1.dni 
                    LEFT JOIN alumnos a ON s.dni_alumno = a.dni
                    LEFT JOIN notas n ON s.id_nota = n.id_nota
                    LEFT JOIN cursos c ON n.id_curso = c.id_curso
                    WHERE s.estado = 'pendiente'
                    ORDER BY s.fecha_solicitud DESC 
                    LIMIT ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $limite);
            $stmt->execute();
            $result = $stmt->get_result();

            $solicitudes = [];
            while ($row = $result->fetch_assoc()) {
                $solicitudes[] = $row;
            }

            $stmt->close();

            return [
                'exito' => true,
                'solicitudes' => $solicitudes,
                'total' => count($solicitudes)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerSolicitudesRecientes: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener las solicitudes recientes',
                'solicitudes' => []
            ];
        }
    }

    /**
     * Obtiene actividad reciente del sistema
     */
    public function obtenerActividadReciente($limite = 10)
    {
        global $conn;

        try {
            $sql = "SELECT ls.*, 
                           u.nombre, 
                           u.apellido,
                           u.rol
                    FROM logs_sesiones ls 
                    JOIN usuarios u ON ls.usuario_dni = u.dni 
                    ORDER BY ls.fecha_hora DESC 
                    LIMIT ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $limite);
            $stmt->execute();
            $result = $stmt->get_result();

            $actividades = [];
            while ($row = $result->fetch_assoc()) {
                $actividades[] = $row;
            }

            $stmt->close();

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
     * Obtiene estadísticas detalladas de usuarios por rol
     */
    public function obtenerEstadisticasUsuariosPorRol()
    {
        global $conn;

        try {
            $sql = "SELECT rol, 
                           COUNT(*) as total,
                           SUM(CASE WHEN activo = 1 THEN 1 ELSE 0 END) as activos,
                           SUM(CASE WHEN activo = 0 THEN 1 ELSE 0 END) as inactivos
                    FROM usuarios
                    GROUP BY rol
                    ORDER BY total DESC";

            $result = $conn->query($sql);

            $estadisticas = [];
            while ($row = $result->fetch_assoc()) {
                $estadisticas[] = $row;
            }

            return [
                'exito' => true,
                'estadisticas' => $estadisticas,
                'total' => count($estadisticas)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerEstadisticasUsuariosPorRol: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener las estadísticas por rol',
                'estadisticas' => []
            ];
        }
    }

    /**
     * Obtiene resumen de matrículas por grado y sección
     */
    public function obtenerResumenMatriculas()
    {
        global $conn;

        try {
            $sql = "SELECT a.grado, 
                           a.seccion,
                           COUNT(DISTINCT a.dni) as total_alumnos,
                           COUNT(DISTINCT am.id_asignacion_docente) as cursos_asignados
                    FROM alumnos a
                    LEFT JOIN alumno_matriculas am ON a.dni = am.dni_alumno
                    WHERE a.activo = 1
                    GROUP BY a.grado, a.seccion
                    ORDER BY a.grado, a.seccion";

            $result = $conn->query($sql);

            $resumen = [];
            while ($row = $result->fetch_assoc()) {
                $resumen[] = $row;
            }

            return [
                'exito' => true,
                'resumen' => $resumen,
                'total' => count($resumen)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerResumenMatriculas: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener el resumen de matrículas',
                'resumen' => []
            ];
        }
    }

    /**
     * Obtiene docentes más activos (con más notas registradas)
     */
    public function obtenerDocentesMasActivos($limite = 5)
    {
        global $conn;

        try {
            $sql = "SELECT u.dni, 
                           u.nombre, 
                           u.apellido,
                           COUNT(DISTINCT n.id_nota) as total_notas_registradas,
                           COUNT(DISTINCT dc.id_curso) as cursos_asignados,
                           AVG(n.valor_nota) as promedio_notas
                    FROM usuarios u
                    JOIN docente_cursos dc ON u.dni = dc.dni_docente
                    LEFT JOIN notas n ON dc.id_curso = n.id_curso
                    WHERE u.rol = 'docente' 
                          AND u.activo = 1
                          AND dc.año_academico = YEAR(CURDATE())
                          AND dc.activo = 1
                    GROUP BY u.dni, u.nombre, u.apellido
                    ORDER BY total_notas_registradas DESC
                    LIMIT ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $limite);
            $stmt->execute();
            $result = $stmt->get_result();

            $docentes = [];
            while ($row = $result->fetch_assoc()) {
                $row['promedio_notas'] = $row['promedio_notas'] ? round($row['promedio_notas'], 2) : 0;
                $docentes[] = $row;
            }

            $stmt->close();

            return [
                'exito' => true,
                'docentes' => $docentes,
                'total' => count($docentes)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerDocentesMasActivos: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener los docentes más activos',
                'docentes' => []
            ];
        }
    }

    /**
     * Obtiene alertas importantes para el director
     */
    public function obtenerAlertas()
    {
        $alertas = [];

        // Solicitudes pendientes antiguas (más de 3 días)
        global $conn;
        $sql = "SELECT COUNT(*) as count 
                FROM solicitudes_modificacion 
                WHERE estado = 'pendiente' 
                AND DATEDIFF(NOW(), fecha_solicitud) >= 3";
        $result = $conn->query($sql);
        $solicitudesAntiguas = $result->fetch_assoc()['count'];

        if ($solicitudesAntiguas > 0) {
            $alertas[] = [
                'tipo' => 'warning',
                'icono' => 'exclamation-triangle',
                'mensaje' => "Hay {$solicitudesAntiguas} solicitud(es) pendiente(s) con más de 3 días",
                'enlace' => 'solicitudes_director.php',
                'prioridad' => 'alta'
            ];
        }

        // Cursos sin asignación de docente
        $sql = "SELECT COUNT(*) as count 
                FROM cursos c
                LEFT JOIN docente_cursos dc ON c.id_curso = dc.id_curso 
                    AND dc.año_academico = YEAR(CURDATE()) 
                    AND dc.activo = 1
                WHERE c.activo = 1 
                AND dc.id_asignacion_docente IS NULL";
        $result = $conn->query($sql);
        $cursosSinDocente = $result->fetch_assoc()['count'];

        if ($cursosSinDocente > 0) {
            $alertas[] = [
                'tipo' => 'info',
                'icono' => 'info-circle',
                'mensaje' => "Hay {$cursosSinDocente} curso(s) sin docente asignado",
                'enlace' => 'gestionar_cursos.php',
                'prioridad' => 'media'
            ];
        }

        // Alumnos sin matrícula
        $sql = "SELECT COUNT(*) as count 
                FROM alumnos a
                LEFT JOIN alumno_matriculas am ON a.dni = am.dni_alumno
                WHERE a.activo = 1 
                AND am.id_matricula IS NULL";
        $result = $conn->query($sql);
        $alumnosSinMatricula = $result->fetch_assoc()['count'];

        if ($alumnosSinMatricula > 0) {
            $alertas[] = [
                'tipo' => 'warning',
                'icono' => 'exclamation-circle',
                'mensaje' => "Hay {$alumnosSinMatricula} alumno(s) sin matrícula activa",
                'enlace' => 'gestionar_matriculas.php',
                'prioridad' => 'alta'
            ];
        }

        return [
            'exito' => true,
            'alertas' => $alertas,
            'total' => count($alertas)
        ];
    }
}