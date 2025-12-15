<?php
// controllers/ComunicadoController.php
require_once __DIR__ . '/../models/ComunicadoModel.php';

class ComunicadoController
{
    private $comunicadoModel;

    public function __construct()
    {
        $this->comunicadoModel = new ComunicadoModel();
    }

    /**
     * Obtiene comunicados del receptor con filtros
     */
    public function obtenerComunicadosReceptor($dniUsuario, $rolUsuario, $filtros = [])
    {
        try {
            $comunicados = $this->comunicadoModel->obtenerPorReceptor($dniUsuario, $rolUsuario, $filtros);

            return [
                'exito' => true,
                'comunicados' => $comunicados,
                'total' => count($comunicados)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerComunicadosReceptor: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener los comunicados',
                'comunicados' => []
            ];
        }
    }

    /**
     * Obtiene estadísticas de comunicados para el receptor
     */
    public function obtenerEstadisticasReceptor($dniUsuario, $rolUsuario)
    {
        try {
            $stats = $this->comunicadoModel->obtenerEstadisticasReceptor($dniUsuario, $rolUsuario);

            return [
                'exito' => true,
                'estadisticas' => $stats
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerEstadisticasReceptor: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener las estadísticas',
                'estadisticas' => [
                    'total_recibidos' => 0,
                    'no_leidos' => 0,
                    'urgentes_no_leidos' => 0,
                    'leidos_hoy' => 0
                ]
            ];
        }
    }

    /**
     * Marca un comunicado como leído
     */
    public function marcarComoLeido($idComunicado, $dniUsuario)
    {
        try {
            // Verificar si ya existe el registro de lectura
            if ($this->comunicadoModel->yaEstaLeido($idComunicado, $dniUsuario)) {
                return [
                    'exito' => false,
                    'mensaje' => 'Este comunicado ya está marcado como leído'
                ];
            }

            $resultado = $this->comunicadoModel->marcarComoLeido($idComunicado, $dniUsuario);

            if ($resultado) {
                return [
                    'exito' => true,
                    'mensaje' => 'Comunicado marcado como leído exitosamente'
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al marcar el comunicado como leído'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en marcarComoLeido: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al marcar el comunicado: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Marca todos los comunicados no leídos como leídos
     */
    public function marcarTodosComoLeidos($dniUsuario, $rolUsuario)
    {
        try {
            $resultado = $this->comunicadoModel->marcarTodosComoLeidos($dniUsuario, $rolUsuario);

            if ($resultado !== false) {
                return [
                    'exito' => true,
                    'mensaje' => "Se marcaron {$resultado} comunicado(s) como leídos",
                    'total_marcados' => $resultado
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al marcar los comunicados como leídos'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en marcarTodosComoLeidos: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al marcar todos los comunicados: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene comunicados filtrados por estado
     */
    public function obtenerPorEstado($dniUsuario, $rolUsuario, $estado)
    {
        try {
            $comunicados = [];

            switch ($estado) {
                case 'no-leidos':
                    $comunicados = $this->comunicadoModel->obtenerNoLeidos($dniUsuario, $rolUsuario);
                    break;

                case 'leidos':
                    $comunicados = $this->comunicadoModel->obtenerLeidos($dniUsuario, $rolUsuario);
                    break;

                case 'urgentes':
                    $comunicados = $this->comunicadoModel->obtenerUrgentes($dniUsuario, $rolUsuario);
                    break;

                case 'todos':
                default:
                    $comunicados = $this->comunicadoModel->obtenerPorReceptor($dniUsuario, $rolUsuario);
                    break;
            }

            return [
                'exito' => true,
                'comunicados' => $comunicados,
                'total' => count($comunicados)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerPorEstado: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener los comunicados filtrados',
                'comunicados' => []
            ];
        }
    }

    /**
     * Obtiene detalle de un comunicado específico
     */
    public function obtenerDetalleComunicado($idComunicado, $dniUsuario, $rolUsuario)
    {
        try {
            $comunicado = $this->comunicadoModel->obtenerPorId($idComunicado);

            if (!$comunicado) {
                return [
                    'exito' => false,
                    'mensaje' => 'Comunicado no encontrado'
                ];
            }

            // Verificar que el usuario tiene acceso a este comunicado
            if ($comunicado['destinatarios'] !== 'todos' && $comunicado['destinatarios'] !== $rolUsuario) {
                return [
                    'exito' => false,
                    'mensaje' => 'No tienes permisos para ver este comunicado'
                ];
            }

            // Verificar si está leído
            $comunicado['leido'] = $this->comunicadoModel->yaEstaLeido($idComunicado, $dniUsuario);

            return [
                'exito' => true,
                'comunicado' => $comunicado
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerDetalleComunicado: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener el detalle del comunicado'
            ];
        }
    }

    /**
     * Obtiene comunicados recientes (últimos N)
     */
    public function obtenerRecientes($dniUsuario, $rolUsuario, $limite = 5)
    {
        try {
            $comunicados = $this->comunicadoModel->obtenerRecientes($dniUsuario, $rolUsuario, $limite);

            return [
                'exito' => true,
                'comunicados' => $comunicados,
                'total' => count($comunicados)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerRecientes: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener los comunicados recientes',
                'comunicados' => []
            ];
        }
    }

    /**
     * Obtiene alertas de comunicados urgentes no leídos
     */
    public function obtenerAlertasUrgentes($dniUsuario, $rolUsuario)
    {
        try {
            $urgentes = $this->comunicadoModel->obtenerUrgentesNoLeidos($dniUsuario, $rolUsuario);

            return [
                'exito' => true,
                'tiene_alertas' => count($urgentes) > 0,
                'alertas' => $urgentes,
                'total' => count($urgentes)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerAlertasUrgentes: " . $e->getMessage());
            return [
                'exito' => false,
                'tiene_alertas' => false,
                'alertas' => [],
                'total' => 0
            ];
        }
    }

    /**
     * Busca comunicados por término
     */
    public function buscarComunicados($dniUsuario, $rolUsuario, $termino)
    {
        try {
            $comunicados = $this->comunicadoModel->buscar($dniUsuario, $rolUsuario, $termino);

            return [
                'exito' => true,
                'comunicados' => $comunicados,
                'total' => count($comunicados),
                'termino' => $termino
            ];

        } catch (Exception $e) {
            error_log("Error en buscarComunicados: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al buscar comunicados',
                'comunicados' => []
            ];
        }
    }
}