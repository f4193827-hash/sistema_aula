<?php
// controllers/SolicitudController.php
require_once __DIR__ . '/../models/SolicitudModel.php';

class SolicitudController
{
    private $solicitudModel;

    public function __construct()
    {
        $this->solicitudModel = new SolicitudModel();
    }

    /**
     * Crea una nueva solicitud de modificación de nota
     */
    public function crearSolicitud($dniDocente, $idNota, $valorNuevo, $motivo)
    {
        try {
            // Validar datos de entrada
            $validacion = $this->validarDatosSolicitud($valorNuevo, $motivo);
            if (!$validacion['valido']) {
                return [
                    'exito' => false,
                    'mensaje' => implode('. ', $validacion['errores'])
                ];
            }

            // Verificar límite diario de solicitudes
            $limiteInfo = $this->solicitudModel->verificarLimiteSolicitudes($dniDocente);
            if (!$limiteInfo['puede_crear']) {
                return [
                    'exito' => false,
                    'mensaje' => "Has alcanzado el límite diario de solicitudes ({$limiteInfo['limite']}). Intenta mañana."
                ];
            }

            // Obtener información de la nota
            $infoNota = $this->solicitudModel->obtenerInfoNota($idNota, $dniDocente);

            if (!$infoNota) {
                return [
                    'exito' => false,
                    'mensaje' => 'No tienes permisos para modificar esta nota o la nota no existe'
                ];
            }

            // Verificar si ya existe una solicitud pendiente
            if ($this->solicitudModel->existeSolicitudPendiente($idNota)) {
                return [
                    'exito' => false,
                    'mensaje' => 'Ya existe una solicitud pendiente para esta nota'
                ];
            }

            // Verificar que la nota nueva sea diferente a la actual
            if ($valorNuevo == $infoNota['valor_nota']) {
                return [
                    'exito' => false,
                    'mensaje' => 'El nuevo nivel debe ser diferente al nivel actual'
                ];
            }

            // Crear la solicitud
            $datos = [
                'dni_docente' => $dniDocente,
                'dni_alumno' => $infoNota['dni_alumno'],
                'id_nota' => $idNota,
                'numero_sesion' => $infoNota['numero_sesion'],
                'valor_anterior' => $infoNota['valor_nota'],
                'valor_nuevo' => $valorNuevo,
                'motivo' => trim($motivo)
            ];

            $idSolicitud = $this->solicitudModel->crear($datos);

            if ($idSolicitud) {
                return [
                    'exito' => true,
                    'mensaje' => 'Solicitud de modificación enviada exitosamente al director',
                    'id_solicitud' => $idSolicitud
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al crear la solicitud. Por favor, intenta nuevamente'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en crearSolicitud: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al crear la solicitud: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene solicitudes del docente con filtros
     */
    public function obtenerSolicitudesDocente($dniDocente, $estado = null)
    {
        try {
            $solicitudes = $this->solicitudModel->obtenerPorDocente($dniDocente, $estado);

            return [
                'exito' => true,
                'solicitudes' => $solicitudes,
                'total' => count($solicitudes)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerSolicitudesDocente: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener las solicitudes',
                'solicitudes' => []
            ];
        }
    }

    /**
     * Obtiene estadísticas de solicitudes
     */
    public function obtenerEstadisticas($dniDocente)
    {
        try {
            $estadisticas = $this->solicitudModel->obtenerEstadisticas($dniDocente);

            return [
                'exito' => true,
                'estadisticas' => $estadisticas
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerEstadisticas: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener las estadísticas',
                'estadisticas' => [
                    'pendientes' => 0,
                    'aprobadas' => 0,
                    'rechazadas' => 0,
                    'total' => 0
                ]
            ];
        }
    }

    /**
     * Obtiene notas disponibles para crear solicitudes
     */
    public function obtenerNotasDisponibles($dniDocente, $limite = 100)
    {
        try {
            $notas = $this->solicitudModel->obtenerNotasDisponibles($dniDocente, $limite);

            return [
                'exito' => true,
                'notas' => $notas,
                'total' => count($notas)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerNotasDisponibles: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener las notas disponibles',
                'notas' => []
            ];
        }
    }

    /**
     * Cancela una solicitud (solo si está pendiente)
     */
    public function cancelarSolicitud($idSolicitud, $dniDocente)
    {
        try {
            $resultado = $this->solicitudModel->cancelar($idSolicitud, $dniDocente);

            if ($resultado) {
                return [
                    'exito' => true,
                    'mensaje' => 'Solicitud cancelada exitosamente'
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'No se pudo cancelar la solicitud. Verifica que esté pendiente y sea tuya'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en cancelarSolicitud: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al cancelar la solicitud: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene detalle de una solicitud
     */
    public function obtenerDetalleSolicitud($idSolicitud)
    {
        try {
            $solicitud = $this->solicitudModel->obtenerPorId($idSolicitud);

            if (!$solicitud) {
                return [
                    'exito' => false,
                    'mensaje' => 'Solicitud no encontrada'
                ];
            }

            return [
                'exito' => true,
                'solicitud' => $solicitud
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerDetalleSolicitud: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener el detalle de la solicitud'
            ];
        }
    }

    /**
     * Verifica si una nota puede ser modificada (sin solicitudes pendientes)
     */
    public function puedeModificarNota($idNota, $dniDocente)
    {
        try {
            // Verificar que la nota pertenece al docente
            $infoNota = $this->solicitudModel->obtenerInfoNota($idNota, $dniDocente);

            if (!$infoNota) {
                return [
                    'exito' => false,
                    'puede_modificar' => false,
                    'mensaje' => 'No tienes permisos sobre esta nota'
                ];
            }

            // Verificar si existe solicitud pendiente
            $tieneSolicitudPendiente = $this->solicitudModel->existeSolicitudPendiente($idNota);

            return [
                'exito' => true,
                'puede_modificar' => !$tieneSolicitudPendiente,
                'mensaje' => $tieneSolicitudPendiente ? 'Ya existe una solicitud pendiente' : 'Puede modificar',
                'info_nota' => $infoNota
            ];

        } catch (Exception $e) {
            error_log("Error en puedeModificarNota: " . $e->getMessage());
            return [
                'exito' => false,
                'puede_modificar' => false,
                'mensaje' => 'Error al verificar permisos'
            ];
        }
    }

    /**
     * Obtiene el conteo de solicitudes por estado en formato resumido
     */
    public function obtenerResumenEstado($dniDocente)
    {
        try {
            $stats = $this->solicitudModel->obtenerEstadisticas($dniDocente);

            return [
                'exito' => true,
                'resumen' => [
                    'pendientes' => $stats['pendientes'],
                    'aprobadas' => $stats['aprobadas'],
                    'rechazadas' => $stats['rechazadas'],
                    'total' => $stats['total'],
                    'tasa_aprobacion' => $stats['total'] > 0
                        ? round(($stats['aprobadas'] / $stats['total']) * 100, 1)
                        : 0
                ]
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerResumenEstado: " . $e->getMessage());
            return [
                'exito' => false,
                'resumen' => [
                    'pendientes' => 0,
                    'aprobadas' => 0,
                    'rechazadas' => 0,
                    'total' => 0,
                    'tasa_aprobacion' => 0
                ]
            ];
        }
    }

    /**
     * Valida los datos antes de crear una solicitud
     */
    private function validarDatosSolicitud($valorNuevo, $motivo)
    {
        $errores = [];
        $nivelesValidos = ['AD', 'A', 'B', 'C'];

        // Validar nivel de logro
        $valorNuevo = strtoupper(trim($valorNuevo));
        if (empty($valorNuevo)) {
            $errores[] = 'Debes seleccionar un nivel de logro';
        } elseif (!in_array($valorNuevo, $nivelesValidos)) {
            $errores[] = 'El nivel de logro debe ser AD, A, B o C';
        }

        // Validar motivo
        $motivoLimpio = trim($motivo);
        if (empty($motivoLimpio)) {
            $errores[] = 'El motivo es obligatorio';
        } elseif (strlen($motivoLimpio) < 10) {
            $errores[] = 'El motivo debe tener al menos 10 caracteres';
        } elseif (strlen($motivoLimpio) > 1000) {
            $errores[] = 'El motivo no puede exceder los 1000 caracteres';
        }

        return [
            'valido' => empty($errores),
            'errores' => $errores
        ];
    }

    /**
     * Obtiene alertas de solicitudes pendientes antiguas
     */
    public function obtenerAlertas($dniDocente, $diasMinimo = 3)
    {
        try {
            $solicitudesAntiguas = $this->solicitudModel->obtenerSolicitudesPendientesAntiguas($dniDocente, $diasMinimo);

            return [
                'exito' => true,
                'tiene_alertas' => count($solicitudesAntiguas) > 0,
                'alertas' => $solicitudesAntiguas,
                'total' => count($solicitudesAntiguas)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerAlertas: " . $e->getMessage());
            return [
                'exito' => false,
                'tiene_alertas' => false,
                'alertas' => [],
                'total' => 0
            ];
        }
    }

    /**
     * Obtiene el historial de solicitudes para una nota
     */
    public function obtenerHistorialNota($idNota)
    {
        try {
            $historial = $this->solicitudModel->obtenerHistorialPorNota($idNota);

            return [
                'exito' => true,
                'historial' => $historial,
                'total' => count($historial)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerHistorialNota: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener el historial',
                'historial' => []
            ];
        }
    }
}