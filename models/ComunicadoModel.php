<?php
// models/ComunicadoModel.php
require_once __DIR__ . '/../utilidades/conexion.php';

class ComunicadoModel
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
     * Obtiene comunicados por receptor (usuario)
     */
    public function obtenerPorReceptor($dniUsuario, $rolUsuario, $filtros = [])
    {
        // Primero construimos la condición WHERE base
        $sql = "SELECT c.*, 
                       u.nombre as nombre_remitente, 
                       u.apellido as apellido_remitente,
                       cl.fecha_lectura,
                       CASE WHEN cl.id IS NOT NULL THEN 1 ELSE 0 END as leido
                FROM comunicados c
                LEFT JOIN usuarios u ON c.dni_remitente = u.dni
                LEFT JOIN comunicados_leidos cl ON c.id_comunicado = cl.id_comunicado 
                    AND cl.dni_usuario = ?
                WHERE (c.destinatarios = ? OR c.destinatarios = 'todos')";

        $params = [$dniUsuario, $rolUsuario];
        $param_types = "ss";

        // Aplicar filtros adicionales si existen
        if (!empty($filtros['prioridad'])) {
            $sql .= " AND c.prioridad = ?";
            $params[] = $filtros['prioridad'];
            $param_types .= "s";
        }

        $sql .= " ORDER BY c.fecha_envio DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare obtenerPorReceptor: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param($param_types, ...$params);

        if (!$stmt->execute()) {
            error_log("Error en execute obtenerPorReceptor: " . $stmt->error);
            $stmt->close();
            return [];
        }

        $result = $stmt->get_result();

        $comunicados = [];
        while ($row = $result->fetch_assoc()) {
            $comunicados[] = $row;
        }

        $stmt->close();
        return $comunicados;
    }

    /**
     * Obtiene comunicados no leídos
     */
    public function obtenerNoLeidos($dniUsuario, $rolUsuario)
    {
        $sql = "SELECT c.*, 
                       u.nombre as nombre_remitente, 
                       u.apellido as apellido_remitente,
                       NULL as fecha_lectura,
                       0 as leido
                FROM comunicados c
                LEFT JOIN usuarios u ON c.dni_remitente = u.dni
                LEFT JOIN comunicados_leidos cl ON c.id_comunicado = cl.id_comunicado 
                    AND cl.dni_usuario = ?
                WHERE (c.destinatarios = ? OR c.destinatarios = 'todos')
                AND cl.id IS NULL
                ORDER BY c.fecha_envio DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare obtenerNoLeidos: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("ss", $dniUsuario, $rolUsuario);

        if (!$stmt->execute()) {
            error_log("Error en execute obtenerNoLeidos: " . $stmt->error);
            $stmt->close();
            return [];
        }

        $result = $stmt->get_result();

        $comunicados = [];
        while ($row = $result->fetch_assoc()) {
            $comunicados[] = $row;
        }

        $stmt->close();
        return $comunicados;
    }

    /**
     * Obtiene comunicados leídos
     */
    public function obtenerLeidos($dniUsuario, $rolUsuario)
    {
        $sql = "SELECT c.*, 
                       u.nombre as nombre_remitente, 
                       u.apellido as apellido_remitente,
                       cl.fecha_lectura,
                       1 as leido
                FROM comunicados c
                LEFT JOIN usuarios u ON c.dni_remitente = u.dni
                INNER JOIN comunicados_leidos cl ON c.id_comunicado = cl.id_comunicado 
                    AND cl.dni_usuario = ?
                WHERE (c.destinatarios = ? OR c.destinatarios = 'todos')
                ORDER BY cl.fecha_lectura DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare obtenerLeidos: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("ss", $dniUsuario, $rolUsuario);

        if (!$stmt->execute()) {
            error_log("Error en execute obtenerLeidos: " . $stmt->error);
            $stmt->close();
            return [];
        }

        $result = $stmt->get_result();

        $comunicados = [];
        while ($row = $result->fetch_assoc()) {
            $comunicados[] = $row;
        }

        $stmt->close();
        return $comunicados;
    }

    /**
     * Obtiene comunicados urgentes
     */
    public function obtenerUrgentes($dniUsuario, $rolUsuario)
    {
        $sql = "SELECT c.*, 
                       u.nombre as nombre_remitente, 
                       u.apellido as apellido_remitente,
                       cl.fecha_lectura,
                       CASE WHEN cl.id IS NOT NULL THEN 1 ELSE 0 END as leido
                FROM comunicados c
                LEFT JOIN usuarios u ON c.dni_remitente = u.dni
                LEFT JOIN comunicados_leidos cl ON c.id_comunicado = cl.id_comunicado 
                    AND cl.dni_usuario = ?
                WHERE (c.destinatarios = ? OR c.destinatarios = 'todos')
                AND c.prioridad = 'urgente'
                ORDER BY c.fecha_envio DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare obtenerUrgentes: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("ss", $dniUsuario, $rolUsuario);

        if (!$stmt->execute()) {
            error_log("Error en execute obtenerUrgentes: " . $stmt->error);
            $stmt->close();
            return [];
        }

        $result = $stmt->get_result();

        $comunicados = [];
        while ($row = $result->fetch_assoc()) {
            $comunicados[] = $row;
        }

        $stmt->close();
        return $comunicados;
    }

    /**
     * Obtiene comunicados urgentes no leídos
     */
    public function obtenerUrgentesNoLeidos($dniUsuario, $rolUsuario)
    {
        $sql = "SELECT c.*, 
                       u.nombre as nombre_remitente, 
                       u.apellido as apellido_remitente,
                       NULL as fecha_lectura,
                       0 as leido
                FROM comunicados c
                LEFT JOIN usuarios u ON c.dni_remitente = u.dni
                LEFT JOIN comunicados_leidos cl ON c.id_comunicado = cl.id_comunicado 
                    AND cl.dni_usuario = ?
                WHERE (c.destinatarios = ? OR c.destinatarios = 'todos')
                AND c.prioridad = 'urgente'
                AND cl.id IS NULL
                ORDER BY c.fecha_envio DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare obtenerUrgentesNoLeidos: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("ss", $dniUsuario, $rolUsuario);

        if (!$stmt->execute()) {
            error_log("Error en execute obtenerUrgentesNoLeidos: " . $stmt->error);
            $stmt->close();
            return [];
        }

        $result = $stmt->get_result();

        $comunicados = [];
        while ($row = $result->fetch_assoc()) {
            $comunicados[] = $row;
        }

        $stmt->close();
        return $comunicados;
    }

    /**
     * Obtiene estadísticas de comunicados para el receptor
     */
    public function obtenerEstadisticasReceptor($dniUsuario, $rolUsuario)
    {
        $stats = [];

        // Total recibidos
        $sql = "SELECT COUNT(*) as count
                FROM comunicados c
                WHERE c.destinatarios = ? OR c.destinatarios = 'todos'";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $rolUsuario);
        $stmt->execute();
        $stats['total_recibidos'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();

        // No leídos
        $sql = "SELECT COUNT(*) as count
                FROM comunicados c
                LEFT JOIN comunicados_leidos cl ON c.id_comunicado = cl.id_comunicado 
                    AND cl.dni_usuario = ?
                WHERE (c.destinatarios = ? OR c.destinatarios = 'todos')
                AND cl.id IS NULL";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $dniUsuario, $rolUsuario);
        $stmt->execute();
        $stats['no_leidos'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();

        // Urgentes no leídos
        $sql = "SELECT COUNT(*) as count
                FROM comunicados c
                LEFT JOIN comunicados_leidos cl ON c.id_comunicado = cl.id_comunicado 
                    AND cl.dni_usuario = ?
                WHERE (c.destinatarios = ? OR c.destinatarios = 'todos')
                AND c.prioridad = 'urgente'
                AND cl.id IS NULL";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $dniUsuario, $rolUsuario);
        $stmt->execute();
        $stats['urgentes_no_leidos'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();

        // Leídos hoy
        $sql = "SELECT COUNT(*) as count
                FROM comunicados_leidos cl
                JOIN comunicados c ON c.id_comunicado = cl.id_comunicado
                WHERE cl.dni_usuario = ?
                AND DATE(cl.fecha_lectura) = CURDATE()
                AND (c.destinatarios = ? OR c.destinatarios = 'todos')";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ss", $dniUsuario, $rolUsuario);
        $stmt->execute();
        $stats['leidos_hoy'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();

        return $stats;
    }

    /**
     * Marca un comunicado como leído
     */
    public function marcarComoLeido($idComunicado, $dniUsuario)
    {
        $sql = "INSERT INTO comunicados_leidos (id_comunicado, dni_usuario, fecha_lectura) 
                VALUES (?, ?, NOW())";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare marcarComoLeido: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("is", $idComunicado, $dniUsuario);
        $resultado = $stmt->execute();

        if (!$resultado) {
            error_log("Error en execute marcarComoLeido: " . $stmt->error);
        }

        $stmt->close();

        return $resultado;
    }

    /**
     * Verifica si un comunicado ya está leído
     */
    public function yaEstaLeido($idComunicado, $dniUsuario)
    {
        $sql = "SELECT COUNT(*) as count 
                FROM comunicados_leidos 
                WHERE id_comunicado = ? AND dni_usuario = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare yaEstaLeido: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("is", $idComunicado, $dniUsuario);
        $stmt->execute();
        $result = $stmt->get_result();
        $count = $result->fetch_assoc()['count'];
        $stmt->close();

        return $count > 0;
    }

    /**
     * Marca todos los comunicados no leídos como leídos
     */
    public function marcarTodosComoLeidos($dniUsuario, $rolUsuario)
    {
        // Obtener IDs de comunicados no leídos
        $sql = "SELECT c.id_comunicado
                FROM comunicados c
                LEFT JOIN comunicados_leidos cl ON c.id_comunicado = cl.id_comunicado 
                    AND cl.dni_usuario = ?
                WHERE (c.destinatarios = ? OR c.destinatarios = 'todos')
                AND cl.id IS NULL";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare marcarTodosComoLeidos: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("ss", $dniUsuario, $rolUsuario);
        $stmt->execute();
        $result = $stmt->get_result();

        $count = 0;
        while ($row = $result->fetch_assoc()) {
            if ($this->marcarComoLeido($row['id_comunicado'], $dniUsuario)) {
                $count++;
            }
        }

        $stmt->close();
        return $count;
    }

    /**
     * Obtiene un comunicado por ID
     */
    public function obtenerPorId($idComunicado)
    {
        $sql = "SELECT c.*, 
                       u.nombre as nombre_remitente, 
                       u.apellido as apellido_remitente
                FROM comunicados c
                LEFT JOIN usuarios u ON c.dni_remitente = u.dni
                WHERE c.id_comunicado = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare obtenerPorId: " . $this->conn->error);
            return null;
        }

        $stmt->bind_param("i", $idComunicado);
        $stmt->execute();
        $result = $stmt->get_result();
        $comunicado = $result->fetch_assoc();
        $stmt->close();

        return $comunicado;
    }

    /**
     * Obtiene comunicados recientes
     */
    public function obtenerRecientes($dniUsuario, $rolUsuario, $limite = 5)
    {
        $sql = "SELECT c.*, 
                       u.nombre as nombre_remitente, 
                       u.apellido as apellido_remitente,
                       cl.fecha_lectura,
                       CASE WHEN cl.id IS NOT NULL THEN 1 ELSE 0 END as leido
                FROM comunicados c
                LEFT JOIN usuarios u ON c.dni_remitente = u.dni
                LEFT JOIN comunicados_leidos cl ON c.id_comunicado = cl.id_comunicado 
                    AND cl.dni_usuario = ?
                WHERE (c.destinatarios = ? OR c.destinatarios = 'todos')
                ORDER BY c.fecha_envio DESC
                LIMIT ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare obtenerRecientes: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("ssi", $dniUsuario, $rolUsuario, $limite);
        $stmt->execute();
        $result = $stmt->get_result();

        $comunicados = [];
        while ($row = $result->fetch_assoc()) {
            $comunicados[] = $row;
        }

        $stmt->close();
        return $comunicados;
    }

    /**
     * Busca comunicados por término
     */
    public function buscar($dniUsuario, $rolUsuario, $termino)
    {
        $termino_busqueda = "%{$termino}%";

        $sql = "SELECT c.*, 
                       u.nombre as nombre_remitente, 
                       u.apellido as apellido_remitente,
                       cl.fecha_lectura,
                       CASE WHEN cl.id IS NOT NULL THEN 1 ELSE 0 END as leido
                FROM comunicados c
                LEFT JOIN usuarios u ON c.dni_remitente = u.dni
                LEFT JOIN comunicados_leidos cl ON c.id_comunicado = cl.id_comunicado 
                    AND cl.dni_usuario = ?
                WHERE (c.destinatarios = ? OR c.destinatarios = 'todos')
                AND (c.titulo LIKE ? OR c.mensaje LIKE ? OR 
                     CONCAT(u.nombre, ' ', u.apellido) LIKE ?)
                ORDER BY c.fecha_envio DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare buscar: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("sssss", $dniUsuario, $rolUsuario, $termino_busqueda, $termino_busqueda, $termino_busqueda);
        $stmt->execute();
        $result = $stmt->get_result();

        $comunicados = [];
        while ($row = $result->fetch_assoc()) {
            $comunicados[] = $row;
        }

        $stmt->close();
        return $comunicados;
    }
}