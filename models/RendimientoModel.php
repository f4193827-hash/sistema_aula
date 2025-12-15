<?php
// models/RendimientoModel.php - CORREGIDO SEGÚN NORMATIVA MINEDU
require_once __DIR__ . '/../utilidades/conexion.php';

class RendimientoModel
{
    private $conn;

    // Orden de logros según MINEDU (de mayor a menor)
    private $ordenLogros = ['AD' => 4, 'A' => 3, 'B' => 2, 'C' => 1];

    // Equivalencias solo para visualización (NO para promedios)
    private $equivalenciasVisuales = [
        'AD' => '18-20',  // Logro Destacado
        'A' => '14-17',   // Logro Esperado
        'B' => '11-13',   // En Proceso
        'C' => '0-10'     // En Inicio
    ];

    public function __construct()
    {
        global $conn;
        $this->conn = $conn;

        if (!$this->conn) {
            throw new Exception("Error: No hay conexión a la base de datos");
        }
    }

    /**
     * Obtiene estadísticas generales del tutor
     * Usa nivel predominante en lugar de promedio numérico
     */
    public function obtenerEstadisticasGenerales($dniTutor, $fechaInicio)
    {
        $stats = [];

        // Obtener el nivel de logro predominante de todos los hijos
        $sql = "SELECT n.valor_nota, COUNT(*) as frecuencia
                FROM notas n
                JOIN alumnos a ON n.dni_alumno = a.dni
                WHERE a.tutor_dni = ? 
                  AND n.fecha_registro >= $fechaInicio 
                  AND a.activo = 1
                GROUP BY n.valor_nota
                ORDER BY frecuencia DESC, FIELD(n.valor_nota, 'AD', 'A', 'B', 'C')
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (obtenerEstadisticasGenerales): " . $this->conn->error);
            return ['nivel_predominante' => 'C', 'equivalencia_visual' => '0-10'];
        }

        $stmt->bind_param("s", $dniTutor);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        $nivelPredominante = $result ? strtoupper(trim($result['valor_nota'])) : 'C';

        $stats['nivel_predominante'] = $nivelPredominante;
        $stats['equivalencia_visual'] = $this->equivalenciasVisuales[$nivelPredominante] ?? '0-10';
        $stats['descripcion_logro'] = $this->obtenerDescripcionLogro($nivelPredominante);

        $stmt->close();

        return $stats;
    }

    /**
     * Obtiene contadores de rendimiento por nivel
     */
    public function obtenerContadoresRendimiento($dniTutor, $fechaInicio)
    {
        $contadores = [
            'excelente' => 0,  // AD
            'bueno' => 0,      // A
            'regular' => 0,    // B
            'deficiente' => 0  // C
        ];

        // Obtener todos los alumnos del tutor
        $sql = "SELECT dni FROM alumnos WHERE tutor_dni = ? AND activo = 1";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (obtenerContadoresRendimiento): " . $this->conn->error);
            return $contadores;
        }

        $stmt->bind_param("s", $dniTutor);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $nivelPredominante = $this->calcularNivelPredominanteAlumno($row['dni'], $fechaInicio);

            // Clasificar según nivel predominante
            switch ($nivelPredominante) {
                case 'AD':
                    $contadores['excelente']++;
                    break;
                case 'A':
                    $contadores['bueno']++;
                    break;
                case 'B':
                    $contadores['regular']++;
                    break;
                case 'C':
                    $contadores['deficiente']++;
                    break;
            }
        }

        $stmt->close();
        return $contadores;
    }

    /**
     * Calcula el nivel de logro predominante de un alumno
     */
    private function calcularNivelPredominanteAlumno($dniAlumno, $fechaInicio)
    {
        $sql = "SELECT valor_nota, COUNT(*) as frecuencia 
                FROM notas 
                WHERE dni_alumno = ? AND fecha_registro >= $fechaInicio
                GROUP BY valor_nota
                ORDER BY frecuencia DESC, FIELD(valor_nota, 'AD', 'A', 'B', 'C')
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en calcularNivelPredominanteAlumno: " . $this->conn->error);
            return 'C';
        }

        $stmt->bind_param("s", $dniAlumno);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        return $row ? strtoupper(trim($row['valor_nota'])) : 'C';
    }

    /**
     * Obtiene rendimiento detallado por hijo
     */
    public function obtenerRendimientoDetallado($dniTutor, $fechaInicio, $hijoDniFiltro = null)
    {
        $rendimiento_detallado = [];

        // Query base para obtener hijos
        $sql = "SELECT dni, nombres, apellidos, grado, seccion 
                FROM alumnos 
                WHERE tutor_dni = ? AND activo = 1";

        if (!empty($hijoDniFiltro)) {
            $sql .= " AND dni = ?";
        }

        $sql .= " ORDER BY nombres, apellidos";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (obtenerRendimientoDetallado): " . $this->conn->error);
            return [];
        }

        if (!empty($hijoDniFiltro)) {
            $stmt->bind_param("ss", $dniTutor, $hijoDniFiltro);
        } else {
            $stmt->bind_param("s", $dniTutor);
        }

        $stmt->execute();
        $hijos_result = $stmt->get_result();

        while ($hijo = $hijos_result->fetch_assoc()) {
            $dniAlumno = $hijo['dni'];

            // Información básica del hijo
            $info_hijo = [
                'info' => $hijo,
                'cursos' => [],
                'nivel_predominante' => '',
                'equivalencia_visual' => '',
                'total_notas' => 0,
                'cursos_aprobados' => 0,
                'cursos_desaprobados' => 0,
                'distribucion_logros' => ['AD' => 0, 'A' => 0, 'B' => 0, 'C' => 0],
                'nivel_rendimiento' => [],
                'mensaje_rendimiento' => '',
                'tendencia' => 'estable'
            ];

            // Obtener cursos del hijo
            $info_hijo['cursos'] = $this->obtenerCursosHijo($dniAlumno, $fechaInicio);

            // Calcular nivel predominante del hijo
            $info_hijo['nivel_predominante'] = $this->calcularNivelPredominanteAlumno($dniAlumno, $fechaInicio);
            $info_hijo['equivalencia_visual'] = $this->equivalenciasVisuales[$info_hijo['nivel_predominante']] ?? '0-10';

            // Obtener distribución de logros
            $info_hijo['distribucion_logros'] = $this->obtenerDistribucionLogros($dniAlumno, $fechaInicio);

            // Calcular estadísticas de cursos
            foreach ($info_hijo['cursos'] as $curso) {
                $info_hijo['total_notas'] += $curso['total_notas'];

                if ($curso['estado'] == 'Aprobado') {
                    $info_hijo['cursos_aprobados']++;
                } else {
                    $info_hijo['cursos_desaprobados']++;
                }
            }

            // Determinar nivel de rendimiento visual
            $info_hijo['nivel_rendimiento'] = $this->obtenerNivelRendimientoPorLogro($info_hijo['nivel_predominante']);
            $info_hijo['mensaje_rendimiento'] = $this->obtenerMensajeRendimientoPorLogro($info_hijo['nivel_predominante']);

            // Calcular tendencia
            $info_hijo['tendencia'] = $this->calcularTendencia($dniAlumno, $fechaInicio);

            $rendimiento_detallado[$dniAlumno] = $info_hijo;
        }

        $stmt->close();
        return $rendimiento_detallado;
    }

    /**
     * Obtiene la distribución de niveles de logro de un alumno
     */
    private function obtenerDistribucionLogros($dniAlumno, $fechaInicio)
    {
        $distribucion = ['AD' => 0, 'A' => 0, 'B' => 0, 'C' => 0];

        $sql = "SELECT valor_nota, COUNT(*) as cantidad
                FROM notas
                WHERE dni_alumno = ? AND fecha_registro >= $fechaInicio
                GROUP BY valor_nota";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            return $distribucion;
        }

        $stmt->bind_param("s", $dniAlumno);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $nota = strtoupper(trim($row['valor_nota']));
            if (isset($distribucion[$nota])) {
                $distribucion[$nota] = (int) $row['cantidad'];
            }
        }

        $stmt->close();
        return $distribucion;
    }

    /**
     * Obtiene los cursos de un hijo con sus estadísticas
     */
    private function obtenerCursosHijo($dniAlumno, $fechaInicio)
    {
        $cursos = [];

        $sql = "SELECT DISTINCT c.id_curso, c.nombre, dc.numero_sesiones, dc.grado, dc.seccion
                FROM cursos c 
                JOIN docente_cursos dc ON c.id_curso = dc.id_curso
                JOIN alumno_matriculas am ON dc.id_asignacion_docente = am.id_asignacion_docente
                WHERE am.dni_alumno = ? 
                    AND dc.año_academico = YEAR(CURDATE()) 
                    AND dc.activo = 1
                ORDER BY c.nombre";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (obtenerCursosHijo): " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("s", $dniAlumno);
        $stmt->execute();
        $cursos_result = $stmt->get_result();

        while ($curso = $cursos_result->fetch_assoc()) {
            // Obtener nivel predominante del curso
            $sql_notas = "SELECT valor_nota, COUNT(*) as frecuencia
                          FROM notas 
                          WHERE dni_alumno = ? 
                            AND id_curso = ? 
                            AND fecha_registro >= $fechaInicio
                          GROUP BY valor_nota
                          ORDER BY frecuencia DESC, FIELD(valor_nota, 'AD', 'A', 'B', 'C')
                          LIMIT 1";

            $stmt_notas = $this->conn->prepare($sql_notas);
            $stmt_notas->bind_param("si", $dniAlumno, $curso['id_curso']);
            $stmt_notas->execute();
            $notas_result = $stmt_notas->get_result()->fetch_assoc();

            $nivelPredominanteCurso = $notas_result ? strtoupper(trim($notas_result['valor_nota'])) : 'C';

            // Contar total de notas en el curso
            $sql_count = "SELECT COUNT(*) as total FROM notas 
                         WHERE dni_alumno = ? AND id_curso = ? AND fecha_registro >= $fechaInicio";
            $stmt_count = $this->conn->prepare($sql_count);
            $stmt_count->bind_param("si", $dniAlumno, $curso['id_curso']);
            $stmt_count->execute();
            $total_notas_curso = $stmt_count->get_result()->fetch_assoc()['total'];

            $stmt_notas->close();
            $stmt_count->close();

            // Calcular progreso del curso
            $progreso = $curso['numero_sesiones'] > 0
                ? round(($total_notas_curso / $curso['numero_sesiones']) * 100, 1)
                : 0;

            // Estado del curso: Aprobado si tiene A o AD predominante
            $estado_curso = ($nivelPredominanteCurso == 'AD' || $nivelPredominanteCurso == 'A') ? 'Aprobado' : 'En Proceso';

            // Si tiene C predominante, está en riesgo
            if ($nivelPredominanteCurso == 'C') {
                $estado_curso = 'En Riesgo';
            }

            $cursos[] = [
                'id_curso' => $curso['id_curso'],
                'nombre' => $curso['nombre'],
                'nivel_predominante' => $nivelPredominanteCurso,
                'equivalencia_visual' => $this->equivalenciasVisuales[$nivelPredominanteCurso],
                'total_notas' => $total_notas_curso,
                'total_sesiones' => $curso['numero_sesiones'],
                'progreso' => $progreso,
                'estado' => $estado_curso,
                'nivel_rendimiento' => $this->obtenerNivelRendimientoPorLogro($nivelPredominanteCurso)
            ];
        }

        $stmt->close();
        return $cursos;
    }

    /**
     * Calcula la tendencia de rendimiento de un alumno
     */
    private function calcularTendencia($dniAlumno, $fechaInicio)
    {
        // Nivel predominante actual
        $nivelActual = $this->calcularNivelPredominanteAlumno($dniAlumno, $fechaInicio);

        // Nivel predominante anterior (3 meses antes del periodo actual)
        $sql_anterior = "SELECT valor_nota, COUNT(*) as frecuencia
                         FROM notas
                         WHERE dni_alumno = ? 
                           AND fecha_registro BETWEEN DATE_SUB($fechaInicio, INTERVAL 3 MONTH) AND $fechaInicio
                         GROUP BY valor_nota
                         ORDER BY frecuencia DESC, FIELD(valor_nota, 'AD', 'A', 'B', 'C')
                         LIMIT 1";

        $stmt = $this->conn->prepare($sql_anterior);

        if (!$stmt) {
            return 'estable';
        }

        $stmt->bind_param("s", $dniAlumno);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$result) {
            return 'estable';
        }

        $nivelAnterior = strtoupper(trim($result['valor_nota']));

        // Comparar niveles usando el orden de logros
        $ordenActual = $this->ordenLogros[$nivelActual] ?? 0;
        $ordenAnterior = $this->ordenLogros[$nivelAnterior] ?? 0;

        if ($ordenActual > $ordenAnterior) {
            return 'mejorando';
        } elseif ($ordenActual < $ordenAnterior) {
            return 'empeorando';
        } else {
            return 'estable';
        }
    }

    /**
     * Determina el nivel de rendimiento según el logro MINEDU
     */
    private function obtenerNivelRendimientoPorLogro($nivelLogro)
    {
        switch ($nivelLogro) {
            case 'AD':
                return ['nivel' => 'Logro Destacado', 'color' => 'green', 'icon' => 'trophy'];
            case 'A':
                return ['nivel' => 'Logro Esperado', 'color' => 'blue', 'icon' => 'thumbs-up'];
            case 'B':
                return ['nivel' => 'En Proceso', 'color' => 'orange', 'icon' => 'clock'];
            case 'C':
                return ['nivel' => 'En Inicio', 'color' => 'red', 'icon' => 'exclamation-triangle'];
            default:
                return ['nivel' => 'Sin Evaluación', 'color' => 'gray', 'icon' => 'question'];
        }
    }

    /**
     * Obtiene descripción del logro según MINEDU
     */
    private function obtenerDescripcionLogro($nivel)
    {
        switch ($nivel) {
            case 'AD':
                return 'El estudiante demuestra aprendizajes que superan el nivel esperado';
            case 'A':
                return 'El estudiante evidencia el nivel esperado respecto a la competencia';
            case 'B':
                return 'El estudiante está próximo o cerca al nivel esperado respecto a la competencia';
            case 'C':
                return 'El estudiante muestra un progreso mínimo en una competencia';
            default:
                return 'Sin evaluación registrada';
        }
    }

    /**
     * Obtiene mensaje de rendimiento según el logro
     */
    private function obtenerMensajeRendimientoPorLogro($nivelLogro)
    {
        switch ($nivelLogro) {
            case 'AD':
                return "¡Rendimiento sobresaliente! Su hijo ha alcanzado el logro destacado, superando las expectativas.";
            case 'A':
                return "Buen rendimiento académico. Su hijo ha logrado las competencias esperadas para su nivel.";
            case 'B':
                return "En proceso de aprendizaje. Su hijo está próximo a lograr las competencias esperadas. Se recomienda apoyo adicional.";
            case 'C':
                return "En inicio. Su hijo requiere mayor tiempo y acompañamiento para desarrollar las competencias esperadas.";
            default:
                return "Sin evaluaciones registradas en el período seleccionado.";
        }
    }

    /**
     * Obtiene recomendaciones y alertas
     */
    public function obtenerRecomendacionesAlertas($rendimientoDetallado)
    {
        $alertas = [];
        $recomendaciones = [];

        foreach ($rendimientoDetallado as $dni => $datos) {
            $nombre_hijo = $datos['info']['nombres'] . ' ' . $datos['info']['apellidos'];
            $nivelPredominante = $datos['nivel_predominante'];

            // Generar alertas según nivel de logro
            if ($nivelPredominante == 'C') {
                $alertas[] = [
                    'tipo' => 'danger',
                    'icono' => 'exclamation-triangle',
                    'mensaje' => "<strong>{$nombre_hijo}</strong> se encuentra en nivel de Inicio (C). Requiere acompañamiento pedagógico intensivo."
                ];
            }

            if ($datos['tendencia'] == 'empeorando') {
                $alertas[] = [
                    'tipo' => 'warning',
                    'icono' => 'arrow-down',
                    'mensaje' => "<strong>{$nombre_hijo}</strong> muestra una tendencia descendente en sus niveles de logro."
                ];
            }

            if ($datos['cursos_desaprobados'] > 0) {
                $alertas[] = [
                    'tipo' => 'warning',
                    'icono' => 'book',
                    'mensaje' => "<strong>{$nombre_hijo}</strong> tiene {$datos['cursos_desaprobados']} curso(s) que requieren mayor atención."
                ];
            }

            // Generar recomendaciones según nivel de logro
            if ($nivelPredominante == 'AD') {
                $recomendaciones[] = [
                    'tipo' => 'success',
                    'icono' => 'trophy',
                    'mensaje' => "¡Felicitaciones! <strong>{$nombre_hijo}</strong> ha alcanzado el Logro Destacado. Continúe motivándolo con nuevos desafíos."
                ];
            } elseif ($nivelPredominante == 'A') {
                $recomendaciones[] = [
                    'tipo' => 'info',
                    'icono' => 'thumbs-up',
                    'mensaje' => "<strong>{$nombre_hijo}</strong> ha logrado las competencias esperadas. Considere actividades de reforzamiento para alcanzar el logro destacado."
                ];
            } elseif ($nivelPredominante == 'B') {
                $recomendaciones[] = [
                    'tipo' => 'warning',
                    'icono' => 'hand-paper',
                    'mensaje' => "<strong>{$nombre_hijo}</strong> está en proceso. Se recomienda apoyo personalizado y seguimiento constante."
                ];
            }

            if ($datos['tendencia'] == 'mejorando') {
                $recomendaciones[] = [
                    'tipo' => 'success',
                    'icono' => 'arrow-up',
                    'mensaje' => "<strong>{$nombre_hijo}</strong> muestra mejora progresiva en sus logros. ¡Continúe con el acompañamiento actual!"
                ];
            }
        }

        return [
            'alertas' => $alertas,
            'recomendaciones' => $recomendaciones
        ];
    }

    /**
     * Obtiene estadísticas avanzadas
     */
    public function obtenerEstadisticasAvanzadas($rendimientoDetallado)
    {
        $cursos_totales = 0;
        $notas_totales = 0;
        $cursos_aprobados_total = 0;
        $cursos_en_proceso_total = 0;
        $distribucion_general = ['AD' => 0, 'A' => 0, 'B' => 0, 'C' => 0];

        foreach ($rendimientoDetallado as $datos) {
            $cursos_totales += count($datos['cursos']);
            $notas_totales += $datos['total_notas'];
            $cursos_aprobados_total += $datos['cursos_aprobados'];
            $cursos_en_proceso_total += $datos['cursos_desaprobados'];

            // Sumar distribución de logros
            foreach ($datos['distribucion_logros'] as $nivel => $cantidad) {
                $distribucion_general[$nivel] += $cantidad;
            }
        }

        $tasa_logro_esperado = $cursos_totales > 0
            ? round((($cursos_aprobados_total) / $cursos_totales) * 100, 1)
            : 0;

        return [
            'cursos_totales' => $cursos_totales,
            'notas_totales' => $notas_totales,
            'cursos_aprobados_total' => $cursos_aprobados_total,
            'cursos_en_proceso_total' => $cursos_en_proceso_total,
            'tasa_logro_esperado' => $tasa_logro_esperado,
            'distribucion_general' => $distribucion_general
        ];
    }
}