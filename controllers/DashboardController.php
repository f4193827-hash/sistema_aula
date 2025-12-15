<?php
// controllers/DashboardController.php
require_once __DIR__ . '/../models/CursoModel.php';
require_once __DIR__ . '/../models/NotaModel.php';
require_once __DIR__ . '/../models/AlumnoModel.php';

class DashboardController
{
    private $cursoModel;
    private $notaModel;
    private $alumnoModel;

    public function __construct()
    {
        $this->cursoModel = new CursoModel();
        $this->notaModel = new NotaModel();
        $this->alumnoModel = new AlumnoModel();
    }

    /**
     * Obtiene todas las estadísticas para el dashboard del docente
     */
    public function obtenerEstadisticasDocente($dniDocente, $añoAcademico = null)
    {
        if (!$añoAcademico) {
            $añoAcademico = date('Y');
        }

        try {
            $estadisticas = [];

            // 1. Total de cursos asignados
            $estadisticas['total_cursos'] = $this->contarCursosDocente($dniDocente, $añoAcademico);

            // 2. Total de alumnos únicos
            $estadisticas['total_alumnos'] = $this->contarAlumnosDocente($dniDocente, $añoAcademico);

            // 3. Total de sesiones programadas
            $estadisticas['sesiones_programadas'] = $this->contarSesionesProgramadas($dniDocente, $añoAcademico);

            // 4. Sesiones con notas registradas
            $estadisticas['sesiones_con_notas'] = $this->notaModel->contarSesionesConNotas($dniDocente);

            // 5. Total de notas registradas
            $stats_notas = $this->notaModel->obtenerEstadisticasDocente($dniDocente);
            $estadisticas['total_notas'] = $stats_notas['total_notas'];
            $estadisticas['promedio_general'] = $stats_notas['promedio_general'];
            $estadisticas['notas_mes'] = $stats_notas['notas_mes'];

            // 6. Solicitudes pendientes
            $estadisticas['solicitudes_pendientes'] = $this->contarSolicitudesPendientes($dniDocente);

            // Calcular porcentajes
            $estadisticas['porcentaje_sesiones'] = $estadisticas['sesiones_programadas'] > 0 ?
                round(($estadisticas['sesiones_con_notas'] / $estadisticas['sesiones_programadas']) * 100, 1) : 0;

            $estadisticas['promedio_notas_por_sesion'] = $estadisticas['sesiones_con_notas'] > 0 ?
                round($estadisticas['total_notas'] / $estadisticas['sesiones_con_notas'], 1) : 0;

            return [
                'exito' => true,
                'estadisticas' => $estadisticas
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerEstadisticasDocente: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener las estadísticas',
                'estadisticas' => []
            ];
        }
    }

    /**
     * Obtiene el detalle de cursos del docente
     */
    public function obtenerDetalleCursos($dniDocente, $añoAcademico = null)
    {
        if (!$añoAcademico) {
            $añoAcademico = date('Y');
        }

        try {
            $detalleCursos = $this->cursoModel->obtenerDetallePorDocente($dniDocente, $añoAcademico);

            return [
                'exito' => true,
                'cursos' => $detalleCursos,
                'total' => count($detalleCursos)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerDetalleCursos: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener el detalle de cursos',
                'cursos' => []
            ];
        }
    }

    /**
     * Obtiene el progreso de sesiones por curso
     */
    public function obtenerProgresoSesiones($dniDocente, $añoAcademico = null)
    {
        if (!$añoAcademico) {
            $añoAcademico = date('Y');
        }

        try {
            $progreso = $this->cursoModel->obtenerProgresoSesiones($dniDocente, $añoAcademico);

            return [
                'exito' => true,
                'progreso' => $progreso,
                'total' => count($progreso)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerProgresoSesiones: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener el progreso de sesiones',
                'progreso' => []
            ];
        }
    }

    /**
     * Obtiene la actividad reciente del docente
     */
    public function obtenerActividadReciente($dniDocente, $limite = 10)
    {
        global $conn;

        try {
            $sql = "SELECT 
                'nota' as tipo,
                n.fecha_registro as fecha,
                c.nombre as curso_nombre,
                dc.grado,
                dc.seccion,
                a.nombres,
                a.apellidos,
                n.numero_sesion,
                n.valor_nota as valor
            FROM notas n
            JOIN docente_cursos dc ON n.id_curso = dc.id_curso
            JOIN cursos c ON dc.id_curso = c.id_curso
            JOIN alumnos a ON n.dni_alumno = a.dni
            WHERE dc.dni_docente = ? 
                AND dc.año_academico = YEAR(CURDATE()) 
                AND dc.activo = 1
            ORDER BY n.fecha_registro DESC
            LIMIT ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $dniDocente, $limite);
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
     * Métodos auxiliares privados
     */
    private function contarCursosDocente($dniDocente, $añoAcademico)
    {
        global $conn;

        $sql = "SELECT COUNT(DISTINCT id_curso) as total 
                FROM docente_cursos 
                WHERE dni_docente = ? AND año_academico = ? AND activo = 1";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $dniDocente, $añoAcademico);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $result['total'] ?? 0;
    }

    private function contarAlumnosDocente($dniDocente, $añoAcademico)
    {
        global $conn;

        $sql = "SELECT COUNT(DISTINCT am.dni_alumno) as total 
                FROM alumno_matriculas am 
                JOIN docente_cursos dc ON am.id_asignacion_docente = dc.id_asignacion_docente
                WHERE dc.dni_docente = ? AND dc.año_academico = ? AND dc.activo = 1";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $dniDocente, $añoAcademico);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $result['total'] ?? 0;
    }

    private function contarSesionesProgramadas($dniDocente, $añoAcademico)
    {
        global $conn;

        $sql = "SELECT SUM(numero_sesiones) as total 
                FROM docente_cursos 
                WHERE dni_docente = ? AND año_academico = ? AND activo = 1";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $dniDocente, $añoAcademico);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $result['total'] ?? 0;
    }

    private function contarSolicitudesPendientes($dniDocente)
    {
        global $conn;

        $sql = "SELECT COUNT(*) as total 
                FROM solicitudes_modificacion 
                WHERE dni_docente = ? AND estado = 'pendiente'";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $dniDocente);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $result['total'] ?? 0;
    }
}
?>