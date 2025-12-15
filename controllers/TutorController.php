<?php
// controllers/TutorController.php
require_once __DIR__ . '/../models/AlumnoModel.php';
require_once __DIR__ . '/../models/NotaModel.php';
require_once __DIR__ . '/../models/CursoModel.php';

class TutorController
{
    private $alumnoModel;
    private $notaModel;
    private $cursoModel;

    public function __construct()
    {
        $this->alumnoModel = new AlumnoModel();
        $this->notaModel = new NotaModel();
        $this->cursoModel = new CursoModel();
    }

    /**
     * Obtiene todas las estadísticas para el dashboard del tutor
     */
    public function obtenerEstadisticasGenerales($dniTutor)
    {
        try {
            $estadisticas = [];

            // Estadísticas de hijos
            $estadisticas['hijos'] = $this->obtenerEstadisticasHijos($dniTutor);

            // Estadísticas de cursos
            $estadisticas['cursos'] = $this->obtenerEstadisticasCursos($dniTutor);

            // Estadísticas de notas
            $estadisticas['notas'] = $this->obtenerEstadisticasNotas($dniTutor);

            // Estadísticas de rendimiento
            $estadisticas['rendimiento'] = $this->obtenerEstadisticasRendimiento($dniTutor);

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
     * Obtiene estadísticas de hijos del tutor
     */
    private function obtenerEstadisticasHijos($dniTutor)
    {
        global $conn;

        $stats = [];

        // Total de hijos
        $sql = "SELECT COUNT(*) as count FROM alumnos WHERE tutor_dni = ? AND activo = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $dniTutor);
        $stmt->execute();
        $stats['total_hijos'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();

        // Hijos aprobados (equivalente >= 11 o mayoría de A/AD)
        // Usamos la conversión: AD=18, A=15, B=12, C=10
        $sql = "SELECT COUNT(DISTINCT a.dni) as count
                FROM alumnos a
                WHERE a.tutor_dni = ? 
                  AND a.activo = 1
                  AND EXISTS (
                      SELECT 1 FROM notas n WHERE n.dni_alumno = a.dni
                  )
                  AND (
                      SELECT AVG(
                          CASE 
                              WHEN n2.valor_nota = 'AD' THEN 18
                              WHEN n2.valor_nota = 'A' THEN 15
                              WHEN n2.valor_nota = 'B' THEN 12
                              WHEN n2.valor_nota = 'C' THEN 10
                              ELSE 0
                          END
                      )
                      FROM notas n2
                      WHERE n2.dni_alumno = a.dni
                  ) >= 11";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $dniTutor);
        $stmt->execute();
        $stats['hijos_aprobados'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();

        // Hijos en riesgo
        $stats['hijos_riesgo'] = $stats['total_hijos'] - $stats['hijos_aprobados'];

        return $stats;
    }


    /**
     * Obtiene estadísticas de cursos
     */
    private function obtenerEstadisticasCursos($dniTutor)
    {
        global $conn;

        $stats = [];

        $sql = "SELECT COUNT(DISTINCT dc.id_curso) as count 
                FROM docente_cursos dc 
                JOIN alumno_matriculas am ON dc.id_asignacion_docente = am.id_asignacion_docente
                JOIN alumnos a ON am.dni_alumno = a.dni
                WHERE a.tutor_dni = ? 
                    AND dc.año_academico = YEAR(CURDATE()) 
                    AND dc.activo = 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $dniTutor);
        $stmt->execute();
        $stats['total_cursos'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();

        return $stats;
    }


    /**
     * Obtiene estadísticas de notas
     */
    private function obtenerEstadisticasNotas($dniTutor)
    {
        global $conn;

        $stats = [];

        // Promedio general de todos los hijos (usando equivalencias)
        $sql = "SELECT AVG(
                    CASE 
                        WHEN n.valor_nota = 'AD' THEN 18
                        WHEN n.valor_nota = 'A' THEN 15
                        WHEN n.valor_nota = 'B' THEN 12
                        WHEN n.valor_nota = 'C' THEN 10
                        ELSE 0
                    END
                ) as promedio
                FROM notas n
                JOIN alumnos a ON n.dni_alumno = a.dni
                WHERE a.tutor_dni = ? 
                    AND n.fecha_registro >= DATE_SUB(CURDATE(), INTERVAL 3 MONTH)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $dniTutor);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stats['promedio_general'] = $result['promedio'] ? round($result['promedio'], 2) : 0;
        $stmt->close();

        // Notas registradas esta semana
        $sql = "SELECT COUNT(*) as count 
                FROM notas n 
                JOIN alumnos a ON n.dni_alumno = a.dni
                WHERE a.tutor_dni = ? 
                    AND n.fecha_registro >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $dniTutor);
        $stmt->execute();
        $stats['notas_semana'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();

        return $stats;
    }
    /**
     * Obtiene estadísticas de rendimiento
     */
    private function obtenerEstadisticasRendimiento($dniTutor)
    {
        global $conn;

        $stats = [];

        $sql = "SELECT COUNT(*) as count
                FROM docente_cursos dc
                JOIN alumno_matriculas am ON dc.id_asignacion_docente = am.id_asignacion_docente
                JOIN alumnos a ON am.dni_alumno = a.dni
                LEFT JOIN notas n ON a.dni = n.dni_alumno AND dc.id_curso = n.id_curso
                WHERE a.tutor_dni = ? 
                    AND dc.año_academico = YEAR(CURDATE()) 
                    AND dc.activo = 1
                    AND n.id_nota IS NULL";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $dniTutor);
        $stmt->execute();
        $stats['evaluaciones_pendientes'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();

        return $stats;
    }


    /**
     * Obtiene la lista de hijos del tutor
     */
    public function obtenerHijos($dniTutor)
    {
        try {
            $hijos = $this->alumnoModel->obtenerPorTutor($dniTutor);

            // Enriquecer datos de cada hijo
            foreach ($hijos as &$hijo) {
                // Obtener promedio (equivalente numérico)
                $hijo['promedio_general'] = $this->alumnoModel->calcularPromedioGeneral($hijo['dni']);

                // Obtener total de notas
                $hijo['total_notas'] = $this->alumnoModel->contarNotas($hijo['dni']);

                // Obtener cursos
                $hijo['total_cursos'] = count($this->alumnoModel->obtenerCursos($hijo['dni']));
            }

            return [
                'exito' => true,
                'hijos' => $hijos,
                'total' => count($hijos)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerHijos: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener la lista de hijos',
                'hijos' => []
            ];
        }
    }

    /**
     * Obtiene alertas de bajo rendimiento
     */
    public function obtenerAlertasBajoRendimiento($dniTutor, $umbralPromedio = 11)
    {
        global $conn;

        try {
            $sql = "SELECT 
                        a.dni,
                        a.nombres,
                        a.apellidos,
                        a.grado,
                        a.seccion,
                        AVG(n.valor_nota) as promedio
                    FROM alumnos a
                    JOIN notas n ON a.dni = n.dni_alumno
                    WHERE a.tutor_dni = ? 
                        AND a.activo = 1
                        AND n.fecha_registro >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH)
                    GROUP BY a.dni, a.nombres, a.apellidos, a.grado, a.seccion
                    HAVING AVG(n.valor_nota) < ?
                    ORDER BY promedio ASC";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sd", $dniTutor, $umbralPromedio);
            $stmt->execute();
            $result = $stmt->get_result();

            $alertas = [];
            while ($row = $result->fetch_assoc()) {
                $row['promedio'] = round($row['promedio'], 2);
                $alertas[] = $row;
            }

            $stmt->close();

            return [
                'exito' => true,
                'alertas' => $alertas,
                'total' => count($alertas)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerAlertasBajoRendimiento: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener las alertas',
                'alertas' => []
            ];
        }
    }

    /**
     * Obtiene el rendimiento detallado por hijo
     */
    public function obtenerRendimientoPorHijo($dniTutor)
    {
        try {
            $hijos = $this->alumnoModel->obtenerPorTutor($dniTutor);
            $rendimiento = [];

            foreach ($hijos as $hijo) {
                $cursos = $this->alumnoModel->obtenerCursos($hijo['dni']);

                $cursosDetalle = [];
                foreach ($cursos as $curso) {
                    $promedio = $this->notaModel->calcularPromedioPorCurso($hijo['dni'], $curso['id_curso']);
                    $totalNotas = count($this->notaModel->obtenerNotasPorCurso($hijo['dni'], $curso['id_curso']));

                    $cursosDetalle[] = [
                        'curso_nombre' => $curso['nombre'],
                        'promedio' => $promedio,
                        'total_notas' => $totalNotas,
                        'estado' => $promedio >= 11 ? 'Aprobado' : 'Desaprobado'
                    ];
                }

                $rendimiento[] = [
                    'hijo' => [
                        'dni' => $hijo['dni'],
                        'nombres' => $hijo['nombres'],
                        'apellidos' => $hijo['apellidos'],
                        'grado' => $hijo['grado'],
                        'seccion' => $hijo['seccion']
                    ],
                    'promedio_general' => $this->alumnoModel->calcularPromedioGeneral($hijo['dni']),
                    'cursos' => $cursosDetalle
                ];
            }

            return [
                'exito' => true,
                'rendimiento' => $rendimiento,
                'total' => count($rendimiento)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerRendimientoPorHijo: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener el rendimiento',
                'rendimiento' => []
            ];
        }
    }

    /**
     * Obtiene el historial de notas recientes
     */
    /**
     * Obtiene el historial de notas recientes
     * CORREGIDO: Eliminado n.nota_letra que ya no existe en la BD
     */
    public function obtenerNotasRecientes($dniTutor, $limite = 10)
    {
        global $conn;

        try {
            // CORRECCIÓN: Eliminado 'n.nota_letra' de la consulta
            $sql = "SELECT 
                    n.id_nota,
                    n.valor_nota,
                    n.numero_sesion,
                    n.fecha_registro,
                    a.nombres as alumno_nombres,
                    a.apellidos as alumno_apellidos,
                    c.nombre as curso_nombre,
                    dc.grado,
                    dc.seccion
                FROM notas n
                JOIN alumnos a ON n.dni_alumno = a.dni
                JOIN cursos c ON n.id_curso = c.id_curso
                JOIN docente_cursos dc ON n.id_curso = dc.id_curso
                JOIN alumno_matriculas am ON a.dni = am.dni_alumno 
                    AND am.id_asignacion_docente = dc.id_asignacion_docente
                WHERE a.tutor_dni = ?
                ORDER BY n.fecha_registro DESC
                LIMIT ?";

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                error_log("Error en prepare obtenerNotasRecientes: " . $conn->error);
                return [
                    'exito' => false,
                    'mensaje' => 'Error al preparar la consulta: ' . $conn->error,
                    'notas' => []
                ];
            }

            $stmt->bind_param("si", $dniTutor, $limite);
            $stmt->execute();
            $result = $stmt->get_result();

            $notas = [];
            while ($row = $result->fetch_assoc()) {
                $notas[] = $row;
            }

            $stmt->close();

            return [
                'exito' => true,
                'notas' => $notas,
                'total' => count($notas)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerNotasRecientes: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener las notas recientes',
                'notas' => []
            ];
        }
    }
    /**
     * Obtiene estadísticas comparativas entre hijos
     */
    public function obtenerEstadisticasComparativas($dniTutor)
    {
        try {
            $hijos = $this->alumnoModel->obtenerPorTutor($dniTutor);
            $comparativas = [];

            foreach ($hijos as $hijo) {
                $comparativas[] = [
                    'dni' => $hijo['dni'],
                    'nombre_completo' => $hijo['nombres'] . ' ' . $hijo['apellidos'],
                    'grado' => $hijo['grado'],
                    'seccion' => $hijo['seccion'],
                    'promedio_general' => $this->alumnoModel->calcularPromedioGeneral($hijo['dni']),
                    'total_notas' => $this->alumnoModel->contarNotas($hijo['dni']),
                    'total_cursos' => count($this->alumnoModel->obtenerCursos($hijo['dni']))
                ];
            }

            // Ordenar por promedio descendente
            usort($comparativas, function ($a, $b) {
                return $b['promedio_general'] <=> $a['promedio_general'];
            });

            return [
                'exito' => true,
                'comparativas' => $comparativas,
                'total' => count($comparativas)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerEstadisticasComparativas: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener las estadísticas comparativas',
                'comparativas' => []
            ];
        }
    }

    /**
     * Obtiene alertas generales para el tutor
     */
    public function obtenerAlertas($dniTutor)
    {
        $alertas = [];

        // Alertas de bajo rendimiento
        $resultadoBajoRendimiento = $this->obtenerAlertasBajoRendimiento($dniTutor);
        if ($resultadoBajoRendimiento['exito'] && $resultadoBajoRendimiento['total'] > 0) {
            foreach ($resultadoBajoRendimiento['alertas'] as $hijo) {
                $alertas[] = [
                    'tipo' => 'warning',
                    'icono' => 'exclamation-triangle',
                    'mensaje' => "{$hijo['nombres']} {$hijo['apellidos']} ({$hijo['grado']} - {$hijo['seccion']}) - Promedio: {$hijo['promedio']}",
                    'titulo' => 'Atención: Bajo Rendimiento',
                    'prioridad' => 'alta'
                ];
            }
        }

        // Alertas de evaluaciones pendientes
        $stats = $this->obtenerEstadisticasGenerales($dniTutor);
        if ($stats['exito']) {
            $evaluacionesPendientes = $stats['estadisticas']['rendimiento']['evaluaciones_pendientes'];
            if ($evaluacionesPendientes > 0) {
                $alertas[] = [
                    'tipo' => 'info',
                    'icono' => 'info-circle',
                    'mensaje' => "Hay {$evaluacionesPendientes} evaluación(es) pendiente(s) de registrar",
                    'titulo' => 'Evaluaciones Pendientes',
                    'prioridad' => 'media'
                ];
            }
        }

        return [
            'exito' => true,
            'alertas' => $alertas,
            'total' => count($alertas)
        ];
    }
    /**
     * Obtiene datos detallados de cada hijo, incluyendo filtros de periodo
     */
    public function obtenerDatosDetalladosHijos($dniTutor, $periodo = 'actual')
    {
        try {
            $hijos = $this->alumnoModel->obtenerPorTutor($dniTutor);
            $datosDetallados = [];
            foreach ($hijos as $hijo) {
                // Obtener cursos de acuerdo al periodo
                $cursos = $this->alumnoModel->obtenerCursos($hijo['dni']); // Si deseas filtrar por año o periodo, ajusta aquí

                $notasDetalladas = [];
                foreach ($cursos as $curso) {
                    // Si el periodo no es "actual", filtra aquí según necesidad
                    // Supongamos tienes un campo 'año_academico' en los cursos
                    if ($periodo != 'actual' && isset($curso['año_academico']) && $curso['año_academico'] != $periodo) {
                        continue;
                    }
                    $notas = $this->notaModel->obtenerNotasPorCurso($hijo['dni'], $curso['id_curso']);
                    $promedio = $this->notaModel->calcularPromedioPorCurso($hijo['dni'], $curso['id_curso']);

                    $notasDetalladas[] = [
                        'curso_nombre' => $curso['nombre'],
                        'notas' => $notas,
                        'promedio' => $promedio
                    ];
                }
                $datosDetallados[] = [
                    'dni' => $hijo['dni'],
                    'nombres' => $hijo['nombres'],
                    'apellidos' => $hijo['apellidos'],
                    'grado' => $hijo['grado'],
                    'seccion' => $hijo['seccion'],
                    'notas_detalladas' => $notasDetalladas
                ];
            }
            return [
                'exito' => true,
                'datos' => $datosDetallados
            ];
        } catch (Exception $e) {
            error_log("Error en obtenerDatosDetalladosHijos: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener los datos detallados de los hijos',
                'datos' => []
            ];
        }
    }
    public function obtenerHijosConEstadisticas($dniTutor, $filtros = [])
    {
        try {
            $hijos = $this->alumnoModel->obtenerPorTutor($dniTutor);
            $hijosConEstadisticas = [];

            foreach ($hijos as $hijo) {
                $dniAlumno = $hijo['dni'];

                // Obtener cursos del hijo
                $cursos = $this->alumnoModel->obtenerCursos($dniAlumno);

                // Obtener todas las notas del hijo
                $todasLasNotas = [];
                foreach ($cursos as $curso) {
                    $notasCurso = $this->notaModel->obtenerNotasPorCurso($dniAlumno, $curso['id_curso']);
                    $todasLasNotas = array_merge($todasLasNotas, $notasCurso);
                }

                // Calcular estadísticas de notas
                $estadisticasNotas = $this->calcularEstadisticasNotas($todasLasNotas);

                // Obtener últimas 5 notas
                usort($todasLasNotas, function ($a, $b) {
                    return strtotime($b['fecha_registro']) - strtotime($a['fecha_registro']);
                });
                $ultimasNotas = array_slice($todasLasNotas, 0, 5);

                // Enriquecer últimas notas con nombre del curso
                foreach ($ultimasNotas as &$nota) {
                    foreach ($cursos as $curso) {
                        if ($curso['id_curso'] == $nota['id_curso']) {
                            $nota['curso'] = $curso['nombre'];
                            break;
                        }
                    }
                }

                // Calcular promedio general
                $promedio = $this->alumnoModel->calcularPromedioGeneral($dniAlumno);

                // Determinar estado
                $estado = $promedio >= 11 ? 'Aprobado' : 'En riesgo';

                $hijosConEstadisticas[] = [
                    'info' => $hijo,
                    'promedio' => $promedio,
                    'estado' => $estado,
                    'total_cursos' => count($cursos),
                    'total_notas' => count($todasLasNotas),
                    'estadisticas_notas' => $estadisticasNotas,
                    'ultimas_notas' => $ultimasNotas
                ];
            }

            // Aplicar filtro si se seleccionó un hijo específico
            if (!empty($filtros['hijo_dni'])) {
                $hijosConEstadisticas = array_filter($hijosConEstadisticas, function ($hijo) use ($filtros) {
                    return $hijo['info']['dni'] === $filtros['hijo_dni'];
                });
            }

            return [
                'exito' => true,
                'hijos' => $hijosConEstadisticas,
                'total' => count($hijosConEstadisticas)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerHijosConEstadisticas: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener información de los hijos',
                'hijos' => []
            ];
        }
    }
    /**
     * Calcula estadísticas detalladas de un array de notas
     */
    private function calcularEstadisticasNotas($notas)
    {
        $totalNotas = count($notas);

        if ($totalNotas === 0) {
            return [
                'total_notas' => 0,
                'nota_maxima' => 0,
                'nota_minima' => 0,
                'notas_aprobadas' => 0,
                'notas_desaprobadas' => 0
            ];
        }

        $valores = array_column($notas, 'valor_nota');
        $notaMaxima = max($valores);
        $notaMinima = min($valores);

        $notasAprobadas = 0;
        $notasDesaprobadas = 0;

        foreach ($valores as $valor) {
            if ($valor >= 11) {
                $notasAprobadas++;
            } else {
                $notasDesaprobadas++;
            }
        }

        return [
            'total_notas' => $totalNotas,
            'nota_maxima' => $notaMaxima,
            'nota_minima' => $notaMinima,
            'notas_aprobadas' => $notasAprobadas,
            'notas_desaprobadas' => $notasDesaprobadas
        ];
    }
    /**
     * Obtiene estadísticas generales agregadas de todos los hijos
     */
    public function obtenerEstadisticasGeneralesHijos($dniTutor)
    {
        try {
            $resultado = $this->obtenerHijosConEstadisticas($dniTutor);

            if (!$resultado['exito']) {
                return $resultado;
            }

            $hijos = $resultado['hijos'];
            $totalHijos = count($hijos);

            $estadisticas = [
                'total_hijos' => $totalHijos,
                'hijos_aprobados' => 0,
                'hijos_en_riesgo' => 0,
                'promedio_general' => 0,
                'total_cursos' => 0,
                'total_notas' => 0
            ];

            if ($totalHijos === 0) {
                return [
                    'exito' => true,
                    'estadisticas' => $estadisticas
                ];
            }

            $sumaPromedios = 0;

            foreach ($hijos as $hijo) {
                // Contar hijos aprobados/en riesgo
                if ($hijo['estado'] === 'Aprobado') {
                    $estadisticas['hijos_aprobados']++;
                } else {
                    $estadisticas['hijos_en_riesgo']++;
                }

                // Sumar promedios
                $sumaPromedios += $hijo['promedio'];

                // Sumar cursos y notas
                $estadisticas['total_cursos'] += $hijo['total_cursos'];
                $estadisticas['total_notas'] += $hijo['total_notas'];
            }

            // Calcular promedio general
            $estadisticas['promedio_general'] = round($sumaPromedios / $totalHijos, 2);

            return [
                'exito' => true,
                'estadisticas' => $estadisticas
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerEstadisticasGeneralesHijos: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al calcular estadísticas generales',
                'estadisticas' => []
            ];
        }
    }
    /**
     * Obtiene análisis completo de cursos por hijo con métricas avanzadas
     */
    public function obtenerAnalisisCursosPorHijo($dniTutor, $dniAlumno)
    {
        try {
            global $conn;

            // Verificar que el alumno pertenece al tutor
            $alumno = $this->alumnoModel->obtenerPorDni($dniAlumno);
            if (!$alumno || $alumno['tutor_dni'] !== $dniTutor) {
                return [
                    'exito' => false,
                    'mensaje' => 'El alumno no pertenece a este tutor'
                ];
            }

            // Obtener información del hijo
            $hijo_info = [
                'dni' => $alumno['dni'],
                'nombres' => $alumno['nombres'],
                'apellidos' => $alumno['apellidos'],
                'grado' => $alumno['grado'],
                'seccion' => $alumno['seccion']
            ];

            // Obtener cursos con análisis detallado
            $query_cursos = "SELECT c.id_curso, 
                            c.nombre, 
                            c.creditos, 
                            MAX(dc.numero_sesiones) as numero_sesiones, 
                            MAX(dc.grado) as grado, 
                            MAX(dc.seccion) as seccion,
                            COUNT(n.id_nota) as total_notas,
                            AVG(n.valor_nota) as promedio,
                            MIN(n.valor_nota) as nota_minima,
                            MAX(n.valor_nota) as nota_maxima,
                            GROUP_CONCAT(n.valor_nota ORDER BY n.numero_sesion) as todas_notas,
                            GROUP_CONCAT(n.fecha_registro ORDER BY n.numero_sesion) as fechas_notas
                     FROM cursos c 
                     JOIN docente_cursos dc ON c.id_curso = dc.id_curso
                     JOIN alumno_matriculas am ON dc.id_asignacion_docente = am.id_asignacion_docente
                     LEFT JOIN notas n ON c.id_curso = n.id_curso AND am.dni_alumno = n.dni_alumno
                     WHERE am.dni_alumno = ? 
                       AND dc.año_academico = YEAR(CURDATE()) 
                       AND dc.activo = 1
                     GROUP BY c.id_curso, c.nombre, c.creditos
                     ORDER BY c.nombre";

            $stmt = $conn->prepare($query_cursos);
            $stmt->bind_param("s", $dniAlumno);
            $stmt->execute();
            $cursos_result = $stmt->get_result();

            $analisis_cursos = [];
            while ($curso = $cursos_result->fetch_assoc()) {
                $curso_analisis = $this->procesarAnalisisCurso($curso, $dniAlumno);
                $analisis_cursos[] = $curso_analisis;
            }
            $stmt->close();

            // Calcular estadísticas generales
            $estadisticas_generales = $this->calcularEstadisticasGeneralesCursos($analisis_cursos);

            return [
                'exito' => true,
                'hijo_info' => $hijo_info,
                'analisis_cursos' => $analisis_cursos,
                'estadisticas_generales' => $estadisticas_generales
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerAnalisisCursosPorHijo: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener el análisis de cursos',
                'analisis_cursos' => []
            ];
        }
    }

    /**
     * Procesa el análisis detallado de un curso individual
     */
    private function procesarAnalisisCurso($curso, $dniAlumno)
    {
        global $conn;

        $curso_analisis = [];
        $curso_analisis['info'] = $curso;

        // Calcular estadísticas básicas
        $curso_analisis['promedio'] = $curso['promedio'] ? round($curso['promedio'], 2) : 0;
        $curso_analisis['total_notas'] = $curso['total_notas'];
        $curso_analisis['nota_minima'] = $curso['nota_minima'] ?: 0;
        $curso_analisis['nota_maxima'] = $curso['nota_maxima'] ?: 0;
        $curso_analisis['porcentaje_evaluado'] = round(($curso['total_notas'] / max($curso['numero_sesiones'], 1)) * 100, 1);

        // Analizar progreso
        $notas_array = $curso['todas_notas'] ? explode(',', $curso['todas_notas']) : [];
        $progreso = 0;

        if (count($notas_array) >= 4) {
            $mitad = floor(count($notas_array) / 2);
            $primera_mitad = array_slice($notas_array, 0, $mitad);
            $segunda_mitad = array_slice($notas_array, $mitad);

            $promedio_primera = array_sum($primera_mitad) / count($primera_mitad);
            $promedio_segunda = array_sum($segunda_mitad) / count($segunda_mitad);

            $progreso = $promedio_segunda - $promedio_primera;
        }

        $curso_analisis['progreso'] = round($progreso, 2);

        // Calcular consistencia
        $curso_analisis['consistencia'] = count($notas_array) > 1 ?
            $this->calcularConsistencia($notas_array) : 1;

        // Generar análisis inteligente
        $analisis_resultado = $this->analizarRendimiento(
            $curso_analisis['promedio'],
            $curso_analisis['progreso'],
            $curso_analisis['consistencia'],
            $curso['nombre']
        );

        $curso_analisis['analisis'] = $analisis_resultado;

        // Calcular métricas adicionales
        $curso_analisis['estado_aprobacion'] = $curso_analisis['promedio'] >= 11 ? 'Aprobado' : 'En riesgo';
        $curso_analisis['puntos_para_aprobar'] = max(0, 11 - $curso_analisis['promedio']);

        // Análisis de tendencia (últimas 3 notas)
        $curso_analisis['tendencia'] = $this->calcularTendencia($notas_array, $curso_analisis['promedio']);

        // Obtener notas detalladas por sesión
        $query_notas_sesion = "SELECT numero_sesion, valor_nota, fecha_registro 
                           FROM notas 
                           WHERE dni_alumno = ? AND id_curso = ?
                           ORDER BY numero_sesion";
        $stmt_notas = $conn->prepare($query_notas_sesion);
        $stmt_notas->bind_param("si", $dniAlumno, $curso['id_curso']);
        $stmt_notas->execute();
        $notas_sesion = $stmt_notas->get_result();

        $curso_analisis['notas_sesiones'] = [];
        while ($nota_sesion = $notas_sesion->fetch_assoc()) {
            $curso_analisis['notas_sesiones'][$nota_sesion['numero_sesion']] = $nota_sesion;
        }
        $stmt_notas->close();

        // Generar recomendaciones personalizadas
        $curso_analisis['recomendaciones'] = $this->generarRecomendaciones(
            $curso_analisis['promedio'],
            $curso_analisis['tendencia']['tipo'],
            $curso_analisis['consistencia']
        );

        return $curso_analisis;
    }

    /**
     * Calcula la consistencia de las notas (qué tan estables son)
     */
    private function calcularConsistencia($notas)
    {
        if (count($notas) < 2)
            return 1;

        $promedio = array_sum($notas) / count($notas);
        $varianza = 0;

        foreach ($notas as $nota) {
            $varianza += pow($nota - $promedio, 2);
        }

        $desviacion = sqrt($varianza / count($notas));
        $coeficiente_variacion = $promedio > 0 ? $desviacion / $promedio : 0;

        // Convertir a escala de consistencia (0-1, donde 1 es muy consistente)
        return max(0, 1 - ($coeficiente_variacion / 0.5));
    }

    /**
     * Analiza el rendimiento y genera mensaje motivador
     */
    private function analizarRendimiento($promedio, $progreso, $consistencia, $nombre_curso)
    {
        $analisis = [];

        // Determinar nivel de rendimiento
        if ($promedio >= 17) {
            $nivel = 'excelente';
            $color = 'success';
            $icono = 'fas fa-trophy';
            $mensajes = [
                "¡Increíble trabajo en $nombre_curso! Tu hijo/a está brillando con un promedio excepcional.",
                "¡Sobresaliente! En $nombre_curso está demostrando un dominio extraordinario de la materia.",
                "¡Felicitaciones! El rendimiento en $nombre_curso es ejemplar. ¡Sigue así!",
                "¡Excelencia académica! En $nombre_curso está alcanzando niveles superiores."
            ];
        } elseif ($promedio >= 14) {
            $nivel = 'muy_bueno';
            $color = 'info';
            $icono = 'fas fa-star';
            $mensajes = [
                "¡Muy buen desempeño en $nombre_curso! Está en el camino hacia la excelencia.",
                "¡Felicitaciones! En $nombre_curso muestra un rendimiento muy sólido y constante.",
                "¡Genial! El progreso en $nombre_curso es muy prometedor. ¡Continúa así!",
                "¡Muy bien! En $nombre_curso demuestra dedicación y buenos resultados."
            ];
        } elseif ($promedio >= 11) {
            $nivel = 'bueno';
            $color = 'warning';
            $icono = 'fas fa-thumbs-up';
            $mensajes = [
                "Buen trabajo en $nombre_curso. Con un poco más de esfuerzo puede alcanzar resultados aún mejores.",
                "Va por buen camino en $nombre_curso. ¡El esfuerzo constante dará grandes frutos!",
                "Rendimiento positivo en $nombre_curso. ¡Sigamos trabajando juntos para crecer más!",
                "Buen avance en $nombre_curso. Con dedicación adicional puede superar sus propias expectativas."
            ];
        } else {
            $nivel = 'necesita_mejora';
            $color = 'danger';
            $icono = 'fas fa-heart';
            $mensajes = [
                "En $nombre_curso hay oportunidades de crecimiento. ¡Juntos podemos lograr grandes mejoras!",
                "Es momento de fortalecer los conocimientos en $nombre_curso. ¡Cada pequeño paso cuenta!",
                "En $nombre_curso podemos trabajar juntos para alcanzar mejores resultados. ¡Tu potencial es enorme!",
                "Oportunidad de brillar más en $nombre_curso. ¡Con apoyo y dedicación todo es posible!"
            ];
        }

        // Analizar progreso
        if ($progreso > 0) {
            $mensaje_progreso = " Además, ¡está mejorando! Su progreso es evidente.";
        } elseif ($progreso < 0) {
            $mensaje_progreso = " Necesitamos enfocarnos en recuperar el ritmo anterior.";
        } else {
            $mensaje_progreso = " Mantiene un rendimiento estable.";
        }

        // Analizar consistencia
        if ($consistencia >= 0.8) {
            $mensaje_consistencia = " Su consistencia es admirable.";
        } elseif ($consistencia >= 0.6) {
            $mensaje_consistencia = " Muestra buena regularidad en sus calificaciones.";
        } else {
            $mensaje_consistencia = " Trabajemos en mantener un rendimiento más constante.";
        }

        $analisis['nivel'] = $nivel;
        $analisis['color'] = $color;
        $analisis['icono'] = $icono;
        $analisis['mensaje'] = $mensajes[array_rand($mensajes)] . $mensaje_progreso . $mensaje_consistencia;

        return $analisis;
    }

    /**
     * Calcula la tendencia basada en las últimas notas
     */
    private function calcularTendencia($notas_array, $promedio_general)
    {
        if (count($notas_array) >= 3) {
            $ultimas_notas = array_slice($notas_array, -3);
            $tendencia_promedio = array_sum($ultimas_notas) / count($ultimas_notas);

            if ($tendencia_promedio > $promedio_general) {
                return [
                    'tipo' => 'mejorando',
                    'texto' => 'Tendencia al alza',
                    'icono' => 'fas fa-arrow-up text-success'
                ];
            } elseif ($tendencia_promedio < $promedio_general) {
                return [
                    'tipo' => 'declinando',
                    'texto' => 'Necesita atención',
                    'icono' => 'fas fa-arrow-down text-warning'
                ];
            } else {
                return [
                    'tipo' => 'estable',
                    'texto' => 'Rendimiento estable',
                    'icono' => 'fas fa-minus text-info'
                ];
            }
        } else {
            return [
                'tipo' => 'insuficiente',
                'texto' => 'Datos insuficientes',
                'icono' => 'fas fa-question text-muted'
            ];
        }
    }

    /**
     * Genera recomendaciones personalizadas basadas en el rendimiento
     */
    private function generarRecomendaciones($promedio, $tendencia_tipo, $consistencia)
    {
        $recomendaciones = [];

        // Recomendaciones basadas en el promedio
        if ($promedio >= 17) {
            $recomendaciones[] = [
                'tipo' => 'excelencia',
                'icono' => 'fas fa-trophy',
                'titulo' => 'Mantener la Excelencia',
                'descripcion' => 'Su hijo/a está destacando. Anímelo a seguir con esta dedicación y considere actividades de enriquecimiento.'
            ];
        } elseif ($promedio >= 14) {
            $recomendaciones[] = [
                'tipo' => 'fortalecimiento',
                'icono' => 'fas fa-arrow-up',
                'titulo' => 'Camino a la Excelencia',
                'descripcion' => 'Con un poco más de esfuerzo puede alcanzar la excelencia. Revisen juntos los temas más desafiantes.'
            ];
        } elseif ($promedio >= 11) {
            $recomendaciones[] = [
                'tipo' => 'mejora',
                'icono' => 'fas fa-chart-line',
                'titulo' => 'Oportunidad de Crecimiento',
                'descripcion' => 'Establezcan un horario de estudio regular y busquen apoyo adicional en los temas más difíciles.'
            ];
        } else {
            $recomendaciones[] = [
                'tipo' => 'atencion',
                'icono' => 'fas fa-heart',
                'titulo' => 'Necesita Apoyo Inmediato',
                'descripcion' => 'Es importante buscar ayuda adicional. Considere tutoría personalizada y comunicación frecuente con el docente.'
            ];
        }

        // Recomendaciones basadas en la tendencia
        if ($tendencia_tipo == 'declinando') {
            $recomendaciones[] = [
                'tipo' => 'alerta',
                'icono' => 'fas fa-exclamation-triangle',
                'titulo' => 'Atención a la Tendencia',
                'descripcion' => 'Las calificaciones recientes muestran una tendencia descendente. Es momento de revisar hábitos de estudio.'
            ];
        }

        // Recomendaciones basadas en la consistencia
        if ($consistencia < 0.6) {
            $recomendaciones[] = [
                'tipo' => 'estabilidad',
                'icono' => 'fas fa-balance-scale',
                'titulo' => 'Trabajar en Consistencia',
                'descripcion' => 'Las calificaciones varían mucho. Ayúdelo a establecer rutinas de estudio más regulares.'
            ];
        }

        return $recomendaciones;
    }

    /**
     * Calcula estadísticas generales de todos los cursos
     */
    private function calcularEstadisticasGeneralesCursos($analisis_cursos)
    {
        $total_cursos = count($analisis_cursos);
        $cursos_aprobados = 0;
        $suma_promedios = 0;
        $creditos_totales = 0;

        foreach ($analisis_cursos as $curso) {
            if ($curso['estado_aprobacion'] == 'Aprobado') {
                $cursos_aprobados++;
            }
            $suma_promedios += $curso['promedio'];
            $creditos_totales += $curso['info']['creditos'];
        }

        return [
            'total_cursos' => $total_cursos,
            'cursos_aprobados' => $cursos_aprobados,
            'cursos_en_riesgo' => $total_cursos - $cursos_aprobados,
            'promedio_general' => $total_cursos > 0 ? round($suma_promedios / $total_cursos, 2) : 0,
            'creditos_totales' => $creditos_totales,
            'porcentaje_aprobacion' => $total_cursos > 0 ? round(($cursos_aprobados / $total_cursos) * 100, 1) : 0
        ];
    }
}