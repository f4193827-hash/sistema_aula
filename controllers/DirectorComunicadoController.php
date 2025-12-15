<?php
// controllers/DirectorComunicadoController.php
require_once __DIR__ . '/../models/ComunicadoModel.php';
require_once __DIR__ . '/../utilidades/conexion.php';

class DirectorComunicadoController
{
    private $comunicadoModel;

    public function __construct()
    {
        $this->comunicadoModel = new ComunicadoModel();
    }

    /**
     * Obtiene estadísticas de comunicados para el director
     */
    public function obtenerEstadisticas($dniDirector)
    {
        global $conn;

        try {
            $stats = [];

            // Total enviados por el director
            $sql = "SELECT COUNT(*) as count FROM comunicados WHERE dni_remitente = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $dniDirector);
            $stmt->execute();
            $stats['total_enviados'] = $stmt->get_result()->fetch_assoc()['count'];
            $stmt->close();

            // Comunicados sin leer (global)
            $sql = "SELECT COUNT(*) as count 
                    FROM comunicados c 
                    WHERE c.dni_remitente = ? 
                    AND c.id_comunicado NOT IN (SELECT DISTINCT id_comunicado FROM comunicados_leidos)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $dniDirector);
            $stmt->execute();
            $stats['no_leidos'] = $stmt->get_result()->fetch_assoc()['count'];
            $stmt->close();

            // Comunicados urgentes
            $sql = "SELECT COUNT(*) as count FROM comunicados WHERE dni_remitente = ? AND prioridad = 'urgente'";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $dniDirector);
            $stmt->execute();
            $stats['urgentes'] = $stmt->get_result()->fetch_assoc()['count'];
            $stmt->close();

            // Comunicados del mes
            $sql = "SELECT COUNT(*) as count FROM comunicados 
                    WHERE dni_remitente = ? 
                    AND MONTH(fecha_envio) = MONTH(CURDATE()) 
                    AND YEAR(fecha_envio) = YEAR(CURDATE())";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $dniDirector);
            $stmt->execute();
            $stats['comunicados_mes'] = $stmt->get_result()->fetch_assoc()['count'];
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
     * Obtiene comunicados enviados por el director con filtros
     */
    public function obtenerComunicadosEnviados($dniDirector, $filtros = [])
    {
        global $conn;

        try {
            $where_conditions = ["c.dni_remitente = ?"];
            $params = [$dniDirector];
            $param_types = "s";

            // Aplicar filtros
            if (!empty($filtros['prioridad'])) {
                $where_conditions[] = "c.prioridad = ?";
                $params[] = $filtros['prioridad'];
                $param_types .= "s";
            }

            if (!empty($filtros['destinatarios'])) {
                $where_conditions[] = "c.destinatarios = ?";
                $params[] = $filtros['destinatarios'];
                $param_types .= "s";
            }

            if (!empty($filtros['fecha_desde'])) {
                $where_conditions[] = "DATE(c.fecha_envio) >= ?";
                $params[] = $filtros['fecha_desde'];
                $param_types .= "s";
            }

            if (!empty($filtros['fecha_hasta'])) {
                $where_conditions[] = "DATE(c.fecha_envio) <= ?";
                $params[] = $filtros['fecha_hasta'];
                $param_types .= "s";
            }

            $sql = "SELECT c.*, 
                           u.nombre as nombre_remitente, 
                           u.apellido as apellido_remitente,
                           (SELECT COUNT(*) FROM comunicados_leidos cl WHERE cl.id_comunicado = c.id_comunicado) as total_leidos,
                           CASE 
                               WHEN c.destinatarios = 'todos' THEN (SELECT COUNT(*) FROM usuarios WHERE activo = 1)
                               WHEN c.destinatarios = 'docente' THEN (SELECT COUNT(*) FROM usuarios WHERE rol = 'docente' AND activo = 1)
                               WHEN c.destinatarios = 'tutor' THEN (SELECT COUNT(*) FROM usuarios WHERE rol = 'tutor' AND activo = 1)
                           END as total_destinatarios
                    FROM comunicados c 
                    LEFT JOIN usuarios u ON c.dni_remitente = u.dni 
                    WHERE " . implode(" AND ", $where_conditions) . "
                    ORDER BY c.fecha_envio DESC";

            if (!empty($params)) {
                $stmt = $conn->prepare($sql);
                $stmt->bind_param($param_types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            } else {
                $result = $conn->query($sql);
            }

            $comunicados = [];
            while ($row = $result->fetch_assoc()) {
                // Calcular porcentaje de lectura
                $row['porcentaje_leido'] = $row['total_destinatarios'] > 0
                    ? round(($row['total_leidos'] / $row['total_destinatarios']) * 100, 1)
                    : 0;
                $comunicados[] = $row;
            }

            if (isset($stmt)) {
                $stmt->close();
            }

            return [
                'exito' => true,
                'comunicados' => $comunicados,
                'total' => count($comunicados)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerComunicadosEnviados: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener comunicados',
                'comunicados' => []
            ];
        }
    }

    /**
     * Crea un nuevo comunicado
     */
    public function crearComunicado($datos)
    {
        global $conn;

        try {
            // Validaciones
            if (empty($datos['titulo'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'El título es obligatorio'
                ];
            }

            if (empty($datos['mensaje'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'El mensaje es obligatorio'
                ];
            }

            if (empty($datos['destinatarios'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'Debe seleccionar los destinatarios'
                ];
            }

            if (strlen($datos['mensaje']) < 10) {
                return [
                    'exito' => false,
                    'mensaje' => 'El mensaje debe tener al menos 10 caracteres'
                ];
            }

            // Insertar comunicado
            $sql = "INSERT INTO comunicados (titulo, mensaje, destinatarios, prioridad, dni_remitente, fecha_envio, activo) 
                    VALUES (?, ?, ?, ?, ?, NOW(), 1)";

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                error_log("Error en prepare: " . $conn->error);
                return [
                    'exito' => false,
                    'mensaje' => 'Error al preparar la consulta'
                ];
            }

            $stmt->bind_param(
                "sssss",
                $datos['titulo'],
                $datos['mensaje'],
                $datos['destinatarios'],
                $datos['prioridad'],
                $datos['dni_remitente']
            );

            if ($stmt->execute()) {
                $idComunicado = $conn->insert_id;
                $stmt->close();

                return [
                    'exito' => true,
                    'mensaje' => 'Comunicado enviado exitosamente',
                    'id_comunicado' => $idComunicado
                ];
            } else {
                error_log("Error en execute: " . $stmt->error);
                $stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'Error al enviar el comunicado'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en crearComunicado: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al crear comunicado: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene detalle de un comunicado específico con estadísticas de lectura
     */
    public function obtenerDetalleComunicado($idComunicado, $dniDirector)
    {
        global $conn;

        try {
            // Verificar que el comunicado pertenece al director
            $sql = "SELECT c.*, 
                           u.nombre as nombre_remitente, 
                           u.apellido as apellido_remitente,
                           (SELECT COUNT(*) FROM comunicados_leidos cl WHERE cl.id_comunicado = c.id_comunicado) as total_leidos
                    FROM comunicados c
                    LEFT JOIN usuarios u ON c.dni_remitente = u.dni
                    WHERE c.id_comunicado = ? AND c.dni_remitente = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("is", $idComunicado, $dniDirector);
            $stmt->execute();
            $result = $stmt->get_result();
            $comunicado = $result->fetch_assoc();
            $stmt->close();

            if (!$comunicado) {
                return [
                    'exito' => false,
                    'mensaje' => 'Comunicado no encontrado'
                ];
            }

            // Obtener lista de usuarios que leyeron
            $sql = "SELECT cl.*, u.nombre, u.apellido, u.rol, cl.fecha_lectura
                    FROM comunicados_leidos cl
                    JOIN usuarios u ON cl.dni_usuario = u.dni
                    WHERE cl.id_comunicado = ?
                    ORDER BY cl.fecha_lectura DESC";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $idComunicado);
            $stmt->execute();
            $result = $stmt->get_result();

            $lectores = [];
            while ($row = $result->fetch_assoc()) {
                $lectores[] = $row;
            }
            $stmt->close();

            $comunicado['lectores'] = $lectores;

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
     * Obtiene estadísticas de lectura por rol
     */
    public function obtenerEstadisticasLecturaPorRol($idComunicado, $dniDirector)
    {
        global $conn;

        try {
            // Verificar que el comunicado pertenece al director
            $sql = "SELECT destinatarios FROM comunicados WHERE id_comunicado = ? AND dni_remitente = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("is", $idComunicado, $dniDirector);
            $stmt->execute();
            $result = $stmt->get_result();
            $comunicado = $result->fetch_assoc();
            $stmt->close();

            if (!$comunicado) {
                return [
                    'exito' => false,
                    'mensaje' => 'Comunicado no encontrado'
                ];
            }

            $estadisticas = [];

            // Obtener estadísticas por rol
            if ($comunicado['destinatarios'] === 'todos') {
                $roles = ['docente', 'tutor', 'director'];
            } else {
                $roles = [$comunicado['destinatarios']];
            }

            foreach ($roles as $rol) {
                // Total de usuarios con ese rol
                $sql = "SELECT COUNT(*) as total FROM usuarios WHERE rol = ? AND activo = 1";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("s", $rol);
                $stmt->execute();
                $total = $stmt->get_result()->fetch_assoc()['total'];
                $stmt->close();

                // Usuarios que leyeron
                $sql = "SELECT COUNT(*) as leidos 
                        FROM comunicados_leidos cl
                        JOIN usuarios u ON cl.dni_usuario = u.dni
                        WHERE cl.id_comunicado = ? AND u.rol = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("is", $idComunicado, $rol);
                $stmt->execute();
                $leidos = $stmt->get_result()->fetch_assoc()['leidos'];
                $stmt->close();

                $estadisticas[$rol] = [
                    'total' => $total,
                    'leidos' => $leidos,
                    'no_leidos' => $total - $leidos,
                    'porcentaje' => $total > 0 ? round(($leidos / $total) * 100, 1) : 0
                ];
            }

            return [
                'exito' => true,
                'estadisticas' => $estadisticas
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerEstadisticasLecturaPorRol: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener estadísticas de lectura'
            ];
        }
    }

    /**
     * Elimina (desactiva) un comunicado
     */
    public function eliminarComunicado($idComunicado, $dniDirector)
    {
        global $conn;

        try {
            // Verificar que el comunicado pertenece al director
            $sql = "UPDATE comunicados 
                    SET activo = 0 
                    WHERE id_comunicado = ? AND dni_remitente = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("is", $idComunicado, $dniDirector);

            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $stmt->close();
                return [
                    'exito' => true,
                    'mensaje' => 'Comunicado eliminado exitosamente'
                ];
            } else {
                $stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'No se pudo eliminar el comunicado. Puede que no exista o no tenga permisos.'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en eliminarComunicado: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al eliminar comunicado: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene lista de usuarios que no han leído un comunicado
     */
    public function obtenerNoLectores($idComunicado, $dniDirector)
    {
        global $conn;

        try {
            // Verificar que el comunicado pertenece al director
            $sql = "SELECT destinatarios FROM comunicados WHERE id_comunicado = ? AND dni_remitente = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("is", $idComunicado, $dniDirector);
            $stmt->execute();
            $result = $stmt->get_result();
            $comunicado = $result->fetch_assoc();
            $stmt->close();

            if (!$comunicado) {
                return [
                    'exito' => false,
                    'mensaje' => 'Comunicado no encontrado'
                ];
            }

            // Construir consulta según destinatarios
            $where_rol = "";
            if ($comunicado['destinatarios'] !== 'todos') {
                $where_rol = " AND u.rol = '" . $comunicado['destinatarios'] . "'";
            }

            $sql = "SELECT u.dni, u.nombre, u.apellido, u.correo, u.rol
                    FROM usuarios u
                    WHERE u.activo = 1 
                    $where_rol
                    AND u.dni NOT IN (
                        SELECT dni_usuario 
                        FROM comunicados_leidos 
                        WHERE id_comunicado = ?
                    )
                    ORDER BY u.rol, u.apellido, u.nombre";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $idComunicado);
            $stmt->execute();
            $result = $stmt->get_result();

            $noLectores = [];
            while ($row = $result->fetch_assoc()) {
                $noLectores[] = $row;
            }
            $stmt->close();

            return [
                'exito' => true,
                'no_lectores' => $noLectores,
                'total' => count($noLectores)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerNoLectores: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener usuarios que no han leído'
            ];
        }
    }

    /**
     * Obtiene notificaciones de comunicados recientes
     */
    public function obtenerNotificaciones($dniDirector)
    {
        global $conn;

        try {
            // Comunicados enviados hoy
            $sql = "SELECT COUNT(*) as count 
                    FROM comunicados 
                    WHERE dni_remitente = ? AND DATE(fecha_envio) = CURDATE()";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $dniDirector);
            $stmt->execute();
            $count = $stmt->get_result()->fetch_assoc()['count'];
            $stmt->close();

            return [
                'exito' => true,
                'notificaciones' => $count
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerNotificaciones: " . $e->getMessage());
            return [
                'exito' => false,
                'notificaciones' => 0
            ];
        }
    }

    /**
     * Busca comunicados por término
     */
    public function buscarComunicados($dniDirector, $termino)
    {
        global $conn;

        try {
            $termino_busqueda = "%{$termino}%";

            $sql = "SELECT c.*, 
                           u.nombre as nombre_remitente, 
                           u.apellido as apellido_remitente,
                           (SELECT COUNT(*) FROM comunicados_leidos cl WHERE cl.id_comunicado = c.id_comunicado) as total_leidos
                    FROM comunicados c
                    LEFT JOIN usuarios u ON c.dni_remitente = u.dni
                    WHERE c.dni_remitente = ?
                    AND (c.titulo LIKE ? OR c.mensaje LIKE ?)
                    ORDER BY c.fecha_envio DESC";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sss", $dniDirector, $termino_busqueda, $termino_busqueda);
            $stmt->execute();
            $result = $stmt->get_result();

            $comunicados = [];
            while ($row = $result->fetch_assoc()) {
                $comunicados[] = $row;
            }
            $stmt->close();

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