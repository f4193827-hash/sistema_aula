<?php
// controllers/RendimientoController.php
require_once __DIR__ . '/../models/RendimientoModel.php';
require_once __DIR__ . '/../models/AlumnoModel.php';

class RendimientoController
{
    private $rendimientoModel;
    private $alumnoModel;

    public function __construct()
    {
        $this->rendimientoModel = new RendimientoModel();
        $this->alumnoModel = new AlumnoModel();
    }

    /**
     * Obtiene el periodo de fecha según el filtro
     */
    private function obtenerFechaInicio($periodo)
    {
        switch ($periodo) {
            case 'mes':
                return "DATE_SUB(CURDATE(), INTERVAL 1 MONTH)";
            case 'trimestre':
                return "DATE_SUB(CURDATE(), INTERVAL 3 MONTH)";
            case 'semestre':
                return "DATE_SUB(CURDATE(), INTERVAL 6 MONTH)";
            case 'año':
                return "DATE_SUB(CURDATE(), INTERVAL 1 YEAR)";
            default:
                return "DATE_SUB(CURDATE(), INTERVAL 3 MONTH)";
        }
    }

    /**
     * Obtiene todas las estadísticas de rendimiento
     */
    public function obtenerEstadisticasCompletas($dniTutor, $filtros = [])
    {
        try {
            // Determinar periodo
            $periodo = isset($filtros['periodo']) ? $filtros['periodo'] : 'trimestre';
            $fechaInicio = $this->obtenerFechaInicio($periodo);

            // Filtro de hijo específico
            $hijoDniFiltro = isset($filtros['hijo_dni']) && !empty($filtros['hijo_dni'])
                ? $filtros['hijo_dni']
                : null;

            // Obtener lista de hijos
            $hijos = $this->alumnoModel->obtenerPorTutor($dniTutor);

            // Estadísticas generales
            $statsGenerales = $this->rendimientoModel->obtenerEstadisticasGenerales($dniTutor, $fechaInicio);
            $statsGenerales['total_hijos'] = count($hijos);

            // Contadores de rendimiento
            $contadoresRendimiento = $this->rendimientoModel->obtenerContadoresRendimiento($dniTutor, $fechaInicio);

            // Rendimiento detallado por hijo
            $rendimientoDetallado = $this->rendimientoModel->obtenerRendimientoDetallado(
                $dniTutor,
                $fechaInicio,
                $hijoDniFiltro
            );

            // Recomendaciones y alertas
            $recomendacionesAlertas = $this->rendimientoModel->obtenerRecomendacionesAlertas($rendimientoDetallado);

            // Estadísticas avanzadas
            $estadisticasAvanzadas = $this->rendimientoModel->obtenerEstadisticasAvanzadas($rendimientoDetallado);

            return [
                'exito' => true,
                'hijos' => $hijos,
                'stats_generales' => $statsGenerales,
                'contadores_rendimiento' => $contadoresRendimiento,
                'rendimiento_detallado' => $rendimientoDetallado,
                'alertas' => $recomendacionesAlertas['alertas'],
                'recomendaciones' => $recomendacionesAlertas['recomendaciones'],
                'estadisticas_avanzadas' => $estadisticasAvanzadas,
                'periodo_actual' => $periodo
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerEstadisticasCompletas: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener las estadísticas de rendimiento',
                'hijos' => [],
                'stats_generales' => ['total_hijos' => 0, 'promedio_general' => 0],
                'contadores_rendimiento' => [
                    'excelente' => 0,
                    'bueno' => 0,
                    'regular' => 0,
                    'deficiente' => 0
                ],
                'rendimiento_detallado' => [],
                'alertas' => [],
                'recomendaciones' => [],
                'estadisticas_avanzadas' => [
                    'cursos_totales' => 0,
                    'notas_totales' => 0,
                    'cursos_aprobados_total' => 0,
                    'cursos_desaprobados_total' => 0,
                    'tasa_aprobacion' => 0
                ],
                'periodo_actual' => 'trimestre'
            ];
        }
    }

    /**
     * Obtiene rendimiento específico de un hijo
     */
    public function obtenerRendimientoHijo($dniTutor, $dniHijo, $periodo = 'trimestre')
    {
        try {
            // Verificar que el hijo pertenece al tutor
            $alumno = $this->alumnoModel->obtenerPorDni($dniHijo);

            if (!$alumno || $alumno['tutor_dni'] !== $dniTutor) {
                return [
                    'exito' => false,
                    'mensaje' => 'El alumno no pertenece a este tutor'
                ];
            }

            $fechaInicio = $this->obtenerFechaInicio($periodo);

            $rendimientoDetallado = $this->rendimientoModel->obtenerRendimientoDetallado(
                $dniTutor,
                $fechaInicio,
                $dniHijo
            );

            if (empty($rendimientoDetallado)) {
                return [
                    'exito' => false,
                    'mensaje' => 'No se encontró información de rendimiento para este alumno'
                ];
            }

            return [
                'exito' => true,
                'rendimiento' => $rendimientoDetallado[$dniHijo]
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerRendimientoHijo: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener el rendimiento del hijo'
            ];
        }
    }

    /**
     * Exporta datos de rendimiento (básico - JSON)
     */
    public function exportarDatos($dniTutor, $periodo = 'trimestre')
    {
        try {
            $datos = $this->obtenerEstadisticasCompletas($dniTutor, ['periodo' => $periodo]);

            if (!$datos['exito']) {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al exportar los datos'
                ];
            }

            $exportData = [
                'fecha_exportacion' => date('Y-m-d H:i:s'),
                'periodo' => $periodo,
                'promedio_general' => $datos['stats_generales']['promedio_general'],
                'total_hijos' => $datos['stats_generales']['total_hijos'],
                'contadores_rendimiento' => $datos['contadores_rendimiento'],
                'tasa_aprobacion' => $datos['estadisticas_avanzadas']['tasa_aprobacion']
            ];

            return [
                'exito' => true,
                'datos' => $exportData,
                'formato' => 'json'
            ];

        } catch (Exception $e) {
            error_log("Error en exportarDatos: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al exportar los datos'
            ];
        }
    }
}