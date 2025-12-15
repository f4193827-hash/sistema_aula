<?php
// models/SolicitudModel.php
require_once __DIR__ . '/../utilidades/conexion.php';

class SolicitudModel
{
    private $conn;

    public function __construct()
    {
        global $conn;
        $this->conn = $conn;

        if (!$this->conn) {
            throw new Exception("Error: No hay conexión a la base de datos");
        }
    }

    /**
     * Crea una nueva solicitud de modificación
     */
    public function crear($datos)
    {
        $sql = "INSERT INTO solicitudes_modificacion 
                (dni_docente, dni_alumno, id_nota, numero_sesion, valor_anterior, valor_nuevo, motivo, estado, fecha_solicitud) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente', NOW())";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param(
            "ssissss",
            $datos['dni_docente'],
            $datos['dni_alumno'],
            $datos['id_nota'],
            $datos['numero_sesion'],
            $datos['valor_anterior'],
            $datos['valor_nuevo'],
            $datos['motivo']
        );

        $resultado = $stmt->execute();

        if ($resultado) {
            $idSolicitud = $this->conn->insert_id;
            $stmt->close();
            return $idSolicitud;
        }

        $stmt->close();
        return false;
    }

    /**
     * Obtiene solicitudes por docente con filtros
     */
    public function obtenerPorDocente($dniDocente, $estado = null)
    {
        $where_conditions = ["sm.dni_docente = ?"];
        $params = [$dniDocente];
        $param_types = "s";

        if ($estado && $estado !== 'todas') {
            $where_conditions[] = "sm.estado = ?";
            $params[] = $estado;
            $param_types .= "s";
        }

        // Según el diagrama: notas tiene (id_nota, dni_alumno, id_curso, numero_sesion, valor_nota)
        // docente_cursos tiene (id_asignacion_docente, dni_docente, id_curso, año_academico, grado, seccion)
        // alumno_matriculas tiene (id_matricula, dni_alumno, id_asignacion_docente)
        $sql = "SELECT sm.*, 
                       a.nombres, 
                       a.apellidos, 
                       c.nombre as curso_nombre,
                       dc.grado,
                       dc.seccion,
                       DATEDIFF(NOW(), sm.fecha_solicitud) as dias_transcurridos
                FROM solicitudes_modificacion sm
                INNER JOIN notas n ON sm.id_nota = n.id_nota
                INNER JOIN alumnos a ON sm.dni_alumno = a.dni
                INNER JOIN cursos c ON n.id_curso = c.id_curso
                INNER JOIN docente_cursos dc ON n.id_curso = dc.id_curso 
                    AND dc.dni_docente = sm.dni_docente
                WHERE " . implode(" AND ", $where_conditions) . "
                ORDER BY sm.fecha_solicitud DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param($param_types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        $solicitudes = [];
        while ($row = $result->fetch_assoc()) {
            $solicitudes[] = $row;
        }

        $stmt->close();
        return $solicitudes;
    }

    /**
     * Obtiene una solicitud por ID
     */
    public function obtenerPorId($idSolicitud)
    {
        $sql = "SELECT sm.*, 
                       a.nombres, 
                       a.apellidos, 
                       c.nombre as curso_nombre,
                       dc.grado,
                       dc.seccion
                FROM solicitudes_modificacion sm
                INNER JOIN notas n ON sm.id_nota = n.id_nota
                INNER JOIN alumnos a ON sm.dni_alumno = a.dni
                INNER JOIN cursos c ON n.id_curso = c.id_curso
                INNER JOIN docente_cursos dc ON n.id_curso = dc.id_curso 
                    AND dc.dni_docente = sm.dni_docente
                WHERE sm.id_solicitud = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return null;
        }

        $stmt->bind_param("i", $idSolicitud);
        $stmt->execute();
        $result = $stmt->get_result();
        $solicitud = $result->fetch_assoc();
        $stmt->close();

        return $solicitud;
    }

    /**
     * Verifica si existe una solicitud pendiente para una nota
     */
    public function existeSolicitudPendiente($idNota)
    {
        $sql = "SELECT COUNT(*) as count 
                FROM solicitudes_modificacion 
                WHERE id_nota = ? AND estado = 'pendiente'";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return true; // Por seguridad, asumimos que existe
        }

        $stmt->bind_param("i", $idNota);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        return $row['count'] > 0;
    }

    /**
     * Cuenta solicitudes por estado para un docente
     */
    public function contarPorEstado($dniDocente, $estado = null)
    {
        if ($estado) {
            $sql = "SELECT COUNT(*) as count 
                    FROM solicitudes_modificacion 
                    WHERE dni_docente = ? AND estado = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ss", $dniDocente, $estado);
        } else {
            $sql = "SELECT COUNT(*) as count 
                    FROM solicitudes_modificacion 
                    WHERE dni_docente = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $dniDocente);
        }

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return 0;
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        return $row['count'];
    }

    /**
     * Obtiene estadísticas de solicitudes por docente
     */
    public function obtenerEstadisticas($dniDocente)
    {
        return [
            'pendientes' => $this->contarPorEstado($dniDocente, 'pendiente'),
            'aprobadas' => $this->contarPorEstado($dniDocente, 'aprobada'),
            'rechazadas' => $this->contarPorEstado($dniDocente, 'rechazada'),
            'total' => $this->contarPorEstado($dniDocente)
        ];
    }

    /**
     * Obtiene notas disponibles para crear solicitudes (sin solicitudes pendientes)
     */
    public function obtenerNotasDisponibles($dniDocente, $limite = 100)
    {
        // Según diagrama: notas, alumnos, cursos, docente_cursos
        $sql = "SELECT n.*, 
                       a.nombres, 
                       a.apellidos, 
                       c.nombre as curso_nombre, 
                       dc.grado, 
                       dc.seccion,
                       n.fecha_registro
                FROM notas n
                INNER JOIN alumnos a ON n.dni_alumno = a.dni
                INNER JOIN cursos c ON n.id_curso = c.id_curso
                INNER JOIN docente_cursos dc ON n.id_curso = dc.id_curso 
                    AND dc.dni_docente = ?
                INNER JOIN alumno_matriculas am ON n.dni_alumno = am.dni_alumno 
                    AND am.id_asignacion_docente = dc.id_asignacion_docente
                WHERE dc.año_academico = YEAR(CURDATE()) 
                    AND dc.activo = 1
                    AND n.id_nota NOT IN (
                        SELECT id_nota 
                        FROM solicitudes_modificacion 
                        WHERE estado = 'pendiente'
                    )
                ORDER BY n.fecha_registro DESC
                LIMIT ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("si", $dniDocente, $limite);
        $stmt->execute();
        $result = $stmt->get_result();

        $notas = [];
        while ($row = $result->fetch_assoc()) {
            $notas[] = $row;
        }

        $stmt->close();
        return $notas;
    }

    /**
     * Actualiza el estado de una solicitud (solo para director)
     */
    public function actualizarEstado($idSolicitud, $estado, $dniDirector, $comentario = null)
    {
        $sql = "UPDATE solicitudes_modificacion 
                SET estado = ?, 
                    dni_director = ?, 
                    comentario_director = ?, 
                    fecha_respuesta = NOW() 
                WHERE id_solicitud = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("sssi", $estado, $dniDirector, $comentario, $idSolicitud);
        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Cancela una solicitud (solo si está pendiente)
     */
    public function cancelar($idSolicitud, $dniDocente)
    {
        $sql = "UPDATE solicitudes_modificacion 
                SET estado = 'rechazada', 
                    comentario_director = 'Cancelada por el docente', 
                    fecha_respuesta = NOW() 
                WHERE id_solicitud = ? 
                    AND dni_docente = ? 
                    AND estado = 'pendiente'";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("is", $idSolicitud, $dniDocente);
        $resultado = $stmt->execute();
        $affected = $stmt->affected_rows;
        $stmt->close();

        return $resultado && $affected > 0;
    }

    /**
     * Obtiene información de la nota asociada a una solicitud
     */
    public function obtenerInfoNota($idNota, $dniDocente)
    {
        $sql = "SELECT n.*, 
                       dc.dni_docente, 
                       a.nombres, 
                       a.apellidos, 
                       c.nombre as curso_nombre,
                       dc.grado,
                       dc.seccion
                FROM notas n 
                INNER JOIN docente_cursos dc ON n.id_curso = dc.id_curso
                INNER JOIN alumno_matriculas am ON n.dni_alumno = am.dni_alumno 
                    AND am.id_asignacion_docente = dc.id_asignacion_docente
                INNER JOIN alumnos a ON n.dni_alumno = a.dni
                INNER JOIN cursos c ON n.id_curso = c.id_curso
                WHERE n.id_nota = ? 
                    AND dc.dni_docente = ? 
                    AND dc.año_academico = YEAR(CURDATE()) 
                    AND dc.activo = 1";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return null;
        }

        $stmt->bind_param("is", $idNota, $dniDocente);
        $stmt->execute();
        $result = $stmt->get_result();
        $nota = $result->fetch_assoc();
        $stmt->close();

        return $nota;
    }

    /**
     * Obtiene solicitudes pendientes más antiguas (para alertas)
     */
    public function obtenerSolicitudesPendientesAntiguas($dniDocente, $diasMinimo = 3)
    {
        $sql = "SELECT sm.*, 
                       DATEDIFF(NOW(), sm.fecha_solicitud) as dias_transcurridos,
                       a.nombres, 
                       a.apellidos, 
                       c.nombre as curso_nombre
                FROM solicitudes_modificacion sm
                INNER JOIN notas n ON sm.id_nota = n.id_nota
                INNER JOIN alumnos a ON sm.dni_alumno = a.dni
                INNER JOIN cursos c ON n.id_curso = c.id_curso
                WHERE sm.dni_docente = ? 
                    AND sm.estado = 'pendiente'
                    AND DATEDIFF(NOW(), sm.fecha_solicitud) >= ?
                ORDER BY sm.fecha_solicitud ASC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("si", $dniDocente, $diasMinimo);
        $stmt->execute();
        $result = $stmt->get_result();

        $solicitudes = [];
        while ($row = $result->fetch_assoc()) {
            $solicitudes[] = $row;
        }

        $stmt->close();
        return $solicitudes;
    }

    /**
     * Obtiene el historial de solicitudes para una nota específica
     */
    public function obtenerHistorialPorNota($idNota)
    {
        $sql = "SELECT * FROM solicitudes_modificacion 
                WHERE id_nota = ? 
                ORDER BY fecha_solicitud DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("i", $idNota);
        $stmt->execute();
        $result = $stmt->get_result();

        $historial = [];
        while ($row = $result->fetch_assoc()) {
            $historial[] = $row;
        }

        $stmt->close();
        return $historial;
    }

    /**
     * Verifica si un docente puede crear más solicitudes (límite por seguridad)
     */
    public function verificarLimiteSolicitudes($dniDocente, $limiteDiario = 20)
    {
        $sql = "SELECT COUNT(*) as count 
                FROM solicitudes_modificacion 
                WHERE dni_docente = ? 
                    AND DATE(fecha_solicitud) = CURDATE()";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return ['puede_crear' => false, 'solicitudes_hoy' => 0];
        }

        $stmt->bind_param("s", $dniDocente);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        $solicitudesHoy = $row['count'];

        return [
            'puede_crear' => $solicitudesHoy < $limiteDiario,
            'solicitudes_hoy' => $solicitudesHoy,
            'limite' => $limiteDiario
        ];
    }
}