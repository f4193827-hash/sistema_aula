<?php
// controllers/DirectorSolicitudController.php - VERSIÓN CORREGIDA
require_once __DIR__ . '/../models/SolicitudModel.php';
require_once __DIR__ . '/../models/NotaModel.php';
require_once __DIR__ . '/../utilidades/conexion.php';

class DirectorSolicitudController
{
    private $solicitudModel;
    private $notaModel;

    public function __construct()
    {
        $this->solicitudModel = new SolicitudModel();
        $this->notaModel = new NotaModel();
    }

    /**
     * Obtiene estadísticas de solicitudes
     */
    public function obtenerEstadisticas()
    {
        global $conn;

        try {
            $stats = [];

            $stats['pendientes'] = $conn->query("SELECT COUNT(*) as count FROM solicitudes_modificacion WHERE estado = 'pendiente'")->fetch_assoc()['count'];
            $stats['aprobadas'] = $conn->query("SELECT COUNT(*) as count FROM solicitudes_modificacion WHERE estado = 'aprobada'")->fetch_assoc()['count'];
            $stats['rechazadas'] = $conn->query("SELECT COUNT(*) as count FROM solicitudes_modificacion WHERE estado = 'rechazada'")->fetch_assoc()['count'];
            $stats['total'] = $stats['pendientes'] + $stats['aprobadas'] + $stats['rechazadas'];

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
     * Obtiene lista de docentes con solicitudes
     */
    public function obtenerDocentes()
    {
        global $conn;

        try {
            $sql = "SELECT DISTINCT u.dni, u.nombre, u.apellido, COUNT(s.id_solicitud) as total_solicitudes
                    FROM usuarios u
                    INNER JOIN solicitudes_modificacion s ON u.dni = s.dni_docente
                    WHERE u.rol = 'docente'
                    GROUP BY u.dni, u.nombre, u.apellido
                    ORDER BY u.nombre, u.apellido";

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
     * Obtiene solicitudes con filtros
     */
    public function obtenerSolicitudes($filtros = [])
    {
        global $conn;

        try {
            $where_conditions = [];
            $params = [];
            $types = "";

            if (isset($filtros['estado']) && !empty($filtros['estado'])) {
                $where_conditions[] = "s.estado = ?";
                $params[] = $filtros['estado'];
                $types .= "s";
            }

            if (isset($filtros['docente']) && !empty($filtros['docente'])) {
                $where_conditions[] = "s.dni_docente = ?";
                $params[] = $filtros['docente'];
                $types .= "s";
            }

            $where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

            $sql = "SELECT s.*, 
                           u1.nombre as nombre_docente, u1.apellido as apellido_docente,
                           a.nombres as nombre_alumno, a.apellidos as apellido_alumno,
                           c.nombre as nombre_curso,
                           n.id_curso,
                           DATEDIFF(NOW(), s.fecha_solicitud) as dias_pendiente
                    FROM solicitudes_modificacion s 
                    INNER JOIN usuarios u1 ON s.dni_docente = u1.dni 
                    INNER JOIN alumnos a ON s.dni_alumno = a.dni
                    INNER JOIN notas n ON s.id_nota = n.id_nota
                    INNER JOIN cursos c ON n.id_curso = c.id_curso
                    $where_clause 
                    ORDER BY s.fecha_solicitud DESC";

            if (!empty($params)) {
                $stmt = $conn->prepare($sql);
                $stmt->bind_param($types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
            } else {
                $result = $conn->query($sql);
            }

            $solicitudes = [];
            while ($row = $result->fetch_assoc()) {
                $solicitudes[] = $row;
            }

            if (isset($stmt)) {
                $stmt->close();
            }

            return [
                'exito' => true,
                'solicitudes' => $solicitudes,
                'total' => count($solicitudes)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerSolicitudes: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener solicitudes',
                'solicitudes' => []
            ];
        }
    }

    /**
     * Obtiene notificaciones (solicitudes nuevas del día)
     */
    public function obtenerNotificaciones()
    {
        global $conn;

        try {
            $sql = "SELECT COUNT(*) as count 
                    FROM solicitudes_modificacion 
                    WHERE estado = 'pendiente' AND DATE(fecha_solicitud) = CURDATE()";

            $result = $conn->query($sql);
            $count = $result->fetch_assoc()['count'];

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
     * Obtiene estadísticas por docente (solo aprobadas)
     */
    public function obtenerEstadisticasDocente($dniDocente)
    {
        global $conn;

        try {
            $sql = "SELECT 
                        COUNT(*) as total_aprobadas,
                        MIN(fecha_respuesta) as primera_aprobacion,
                        MAX(fecha_respuesta) as ultima_aprobacion
                    FROM solicitudes_modificacion s
                    WHERE s.estado = 'aprobada' AND s.dni_docente = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $dniDocente);
            $stmt->execute();
            $result = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $result['promedio_notas'] = 'N/A';

            return [
                'exito' => true,
                'estadisticas' => $result
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerEstadisticasDocente: " . $e->getMessage());
            return [
                'exito' => false,
                'estadisticas' => null
            ];
        }
    }

    /**
     * Procesa una solicitud individual - VERSIÓN CORREGIDA Y SIMPLIFICADA
     */
    public function procesarSolicitudIndividual($idSolicitud, $accion, $comentario = '')
    {
        global $conn;

        try {
            if ($accion === 'aprobar') {
                // 1. Obtener datos completos de la solicitud
                $stmt = $conn->prepare("
                SELECT s.*, n.id_curso, n.dni_alumno as nota_dni_alumno, n.valor_nota as valor_actual
                FROM solicitudes_modificacion s
                INNER JOIN notas n ON s.id_nota = n.id_nota
                WHERE s.id_solicitud = ? AND s.estado = 'pendiente'
            ");
                $stmt->bind_param("i", $idSolicitud);
                $stmt->execute();
                $solicitud = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$solicitud) {
                    error_log("Solicitud #{$idSolicitud}: No encontrada o ya procesada");
                    return [
                        'exito' => false,
                        'mensaje' => 'Solicitud no encontrada o ya fue procesada.'
                    ];
                }

                // 2. Validar que valor_nuevo sea una letra válida
                $nivelesValidos = ['AD', 'A', 'B', 'C'];
                $valorNuevo = strtoupper(trim($solicitud['valor_nuevo']));

                if (!in_array($valorNuevo, $nivelesValidos)) {
                    error_log("Solicitud #{$idSolicitud}: Nivel de logro inválido: {$valorNuevo}");
                    return [
                        'exito' => false,
                        'mensaje' => "El nivel de logro '{$valorNuevo}' no es válido. Debe ser AD, A, B o C."
                    ];
                }

                // 3. Verificar si la nota ya tiene el valor solicitado
                $valorActualNormalizado = strtoupper(trim($solicitud['valor_actual']));
                if ($valorActualNormalizado === $valorNuevo) {
                    error_log("Solicitud #{$idSolicitud}: La nota ya tiene el valor solicitado ({$valorNuevo})");

                    // Actualizar la solicitud como aprobada aunque no haya cambio
                    $dniDirector = $_SESSION['dni'] ?? null;
                    $stmt = $conn->prepare("
                    UPDATE solicitudes_modificacion 
                    SET estado = 'aprobada', 
                        dni_director = ?,
                        fecha_respuesta = NOW(), 
                        comentario_director = ? 
                    WHERE id_solicitud = ?
                ");
                    $comentarioFinal = $comentario . " (Nota: El valor ya estaba actualizado en el sistema)";
                    $stmt->bind_param("ssi", $dniDirector, $comentarioFinal, $idSolicitud);
                    $stmt->execute();
                    $stmt->close();

                    return [
                        'exito' => true,
                        'mensaje' => "✅ Solicitud aprobada. La nota ya tenía el valor {$valorNuevo}."
                    ];
                }

                // Log para debug
                error_log("=== PROCESANDO SOLICITUD #{$idSolicitud} ===");
                error_log("DNI Alumno: {$solicitud['dni_alumno']}");
                error_log("ID Curso: {$solicitud['id_curso']}");
                error_log("Número Sesión: {$solicitud['numero_sesion']}");
                error_log("Valor Actual: {$valorActualNormalizado}");
                error_log("Valor Nuevo: {$valorNuevo}");

                $conn->begin_transaction();

                try {
                    // 4. Actualizar la nota - FORZAR ACTUALIZACIÓN con updated_at
                    $updateQuery = "
                    UPDATE notas 
                    SET valor_nota = ?, 
                        updated_at = NOW() 
                    WHERE dni_alumno = ? 
                        AND id_curso = ? 
                        AND numero_sesion = ?
                ";

                    $stmt = $conn->prepare($updateQuery);
                    if (!$stmt) {
                        throw new Exception("Error en prepare UPDATE notas: " . $conn->error);
                    }

                    $stmt->bind_param(
                        "ssii",
                        $valorNuevo,
                        $solicitud['dni_alumno'],
                        $solicitud['id_curso'],
                        $solicitud['numero_sesion']
                    );

                    if (!$stmt->execute()) {
                        throw new Exception("Error al ejecutar UPDATE: " . $stmt->error);
                    }

                    $affectedRows = $stmt->affected_rows;
                    error_log("UPDATE notas - Affected rows: {$affectedRows}");

                    // Verificar que se actualizó usando mysqli_info
                    $info = $conn->info;
                    error_log("MySQL Info: {$info}");

                    // Extraer información de filas coincidentes
                    if (preg_match('/Rows matched: (\d+)/', $info, $matches)) {
                        $rowsMatched = (int) $matches[1];
                        error_log("Rows matched: {$rowsMatched}");

                        if ($rowsMatched === 0) {
                            throw new Exception("No se encontró la nota en la base de datos");
                        }
                    }

                    $stmt->close();

                    // 5. Actualizar estado de solicitud
                    $dniDirector = $_SESSION['dni'] ?? null;

                    $stmt2 = $conn->prepare("
                    UPDATE solicitudes_modificacion 
                    SET estado = 'aprobada', 
                        dni_director = ?,
                        fecha_respuesta = NOW(), 
                        comentario_director = ? 
                    WHERE id_solicitud = ?
                ");

                    if (!$stmt2) {
                        throw new Exception("Error en prepare UPDATE solicitud: " . $conn->error);
                    }

                    $stmt2->bind_param("ssi", $dniDirector, $comentario, $idSolicitud);

                    if (!$stmt2->execute() || $stmt2->affected_rows === 0) {
                        throw new Exception("Error al actualizar el estado de la solicitud");
                    }

                    $stmt2->close();

                    // 6. Commit de la transacción
                    $conn->commit();

                    error_log("✅ Solicitud #{$idSolicitud} aprobada exitosamente");

                    return [
                        'exito' => true,
                        'mensaje' => "✅ Solicitud aprobada exitosamente. La nota se actualizó de {$valorActualNormalizado} a {$valorNuevo}."
                    ];

                } catch (Exception $e) {
                    $conn->rollback();
                    error_log("❌ Error en transacción aprobar: " . $e->getMessage());
                    error_log("Stack trace: " . $e->getTraceAsString());

                    return [
                        'exito' => false,
                        'mensaje' => 'Error al aprobar la solicitud: ' . $e->getMessage()
                    ];
                }

            } elseif ($accion === 'rechazar') {
                $dniDirector = $_SESSION['dni'] ?? null;

                $stmt = $conn->prepare("
                UPDATE solicitudes_modificacion 
                SET estado = 'rechazada', 
                    dni_director = ?,
                    fecha_respuesta = NOW(), 
                    comentario_director = ? 
                WHERE id_solicitud = ? 
                    AND estado = 'pendiente'
            ");

                $stmt->bind_param("ssi", $dniDirector, $comentario, $idSolicitud);

                if ($stmt->execute() && $stmt->affected_rows > 0) {
                    $stmt->close();
                    error_log("✅ Solicitud #{$idSolicitud} rechazada exitosamente");

                    return [
                        'exito' => true,
                        'mensaje' => '✅ Solicitud rechazada exitosamente.'
                    ];
                } else {
                    $error = $stmt->error;
                    $stmt->close();
                    error_log("❌ Error al rechazar solicitud #{$idSolicitud}: {$error}");

                    return [
                        'exito' => false,
                        'mensaje' => 'La solicitud no pudo ser rechazada. Puede que ya haya sido procesada.'
                    ];
                }

            } elseif ($accion === 'editar') {
                return $this->editarSolicitud($idSolicitud, $_POST['nuevo_valor'], $_POST['nuevo_motivo'] ?? '', $comentario);
            }

            return [
                'exito' => false,
                'mensaje' => 'Acción no válida.'
            ];

        } catch (Exception $e) {
            error_log("❌ Error crítico en procesarSolicitudIndividual: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al procesar la solicitud: ' . $e->getMessage()
            ];
        }
    }
    /**
     * Edita una solicitud pendiente
     */
    private function editarSolicitud($idSolicitud, $nuevoValor, $nuevoMotivo, $comentario)
    {
        global $conn;

        try {
            $nuevoValor = strtoupper(trim($nuevoValor));
            $nivelesValidos = ['AD', 'A', 'B', 'C'];

            if (!in_array($nuevoValor, $nivelesValidos)) {
                return [
                    'exito' => false,
                    'mensaje' => 'Error: El nivel de logro debe ser AD, A, B o C.'
                ];
            }

            $stmt = $conn->prepare("
            UPDATE solicitudes_modificacion 
            SET valor_nuevo = ?, 
                motivo = ?, 
                comentario_director = ? 
            WHERE id_solicitud = ? 
                AND estado = 'pendiente'
        ");

            $stmt->bind_param("sssi", $nuevoValor, $nuevoMotivo, $comentario, $idSolicitud);

            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $stmt->close();
                return [
                    'exito' => true,
                    'mensaje' => '✅ Solicitud editada exitosamente.'
                ];
            } else {
                $stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'No se pudo editar la solicitud. Puede que ya haya sido procesada.'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en editarSolicitud: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al editar la solicitud: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Procesa solicitudes en lote
     */
    public function procesarSolicitudesLote($solicitudes)
    {
        global $conn;

        try {
            $exitosos = 0;
            $errores = 0;
            $mensajes_error = [];

            foreach ($solicitudes as $solicitud) {
                $idSolicitud = intval($solicitud['id_solicitud']);
                $accion = $solicitud['accion'];
                $comentario = isset($solicitud['comentario']) ? trim($solicitud['comentario']) : '';

                $resultado = $this->procesarSolicitudIndividual($idSolicitud, $accion, $comentario);

                if ($resultado['exito']) {
                    $exitosos++;
                } else {
                    $errores++;
                    $mensajes_error[] = "Solicitud #{$idSolicitud}: {$resultado['mensaje']}";
                }
            }

            $mensaje_final = "✅ Procesadas exitosamente: {$exitosos}";
            if ($errores > 0) {
                $mensaje_final .= " | ❌ Errores: {$errores}";
                if (!empty($mensajes_error)) {
                    $mensaje_final .= "\nDetalles: " . implode("; ", $mensajes_error);
                }
            }

            return [
                'exito' => $errores === 0,
                'mensaje' => $mensaje_final,
                'exitosos' => $exitosos,
                'errores' => $errores
            ];

        } catch (Exception $e) {
            error_log("Error en procesarSolicitudesLote: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error crítico al procesar las solicitudes en lote: ' . $e->getMessage()
            ];
        }
    }
}
?>