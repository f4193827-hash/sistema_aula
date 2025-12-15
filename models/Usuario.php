<?php
// models/Usuario.php
require_once __DIR__ . '/../utilidades/conexion.php';

class Usuario
{
    private $conn;

    public function __construct()
    {
        global $conn;
        $this->conn = $conn;

        // Verificar conexión
        if (!$this->conn) {
            throw new Exception("Error: No hay conexión a la base de datos");
        }
    }

    /**
     * Obtiene un usuario por su correo
     */
    public function obtenerPorCorreo($correo)
    {
        $sql = "SELECT * FROM usuarios WHERE correo = ? AND activo = 1";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return null;
        }

        $stmt->bind_param("s", $correo);

        if (!$stmt->execute()) {
            error_log("Error en execute: " . $stmt->error);
            $stmt->close();
            return null;
        }

        $result = $stmt->get_result();
        $usuario = $result->fetch_assoc();
        $stmt->close();
        return $usuario;
    }

    /**
     * Obtiene un usuario por su DNI
     */
    public function obtenerPorDni($dni)
    {
        $sql = "SELECT * FROM usuarios WHERE dni = ? AND activo = 1";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return null;
        }

        $stmt->bind_param("s", $dni);

        if (!$stmt->execute()) {
            error_log("Error en execute: " . $stmt->error);
            $stmt->close();
            return null;
        }

        $result = $stmt->get_result();
        $usuario = $result->fetch_assoc();
        $stmt->close();
        return $usuario;
    }

    /**
     * Verifica si la contraseña es correcta
     * Soporta tanto password_hash como contraseñas planas (legacy)
     */
    public function verificarPassword($password, $hash)
    {
        // Primero intentar con password_verify (contraseñas hasheadas)
        if (password_verify($password, $hash)) {
            return true;
        }

        // Si falla, comparar directamente (contraseñas planas - legacy)
        return $password === $hash;
    }

    /**
     * Crea una nueva sesión en la base de datos
     */
    public function crearSesion($dni, $token, $ip, $userAgent)
    {
        $sql = "INSERT INTO sesiones 
                (usuario_dni, token_sesion, ip_address, user_agent, activa, fecha_inicio, ultimo_acceso) 
                VALUES (?, ?, ?, ?, 1, NOW(), NOW())";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (crearSesion): " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("ssss", $dni, $token, $ip, $userAgent);
        $resultado = $stmt->execute();

        if (!$resultado) {
            error_log("Error en execute (crearSesion): " . $stmt->error);
        }

        $stmt->close();
        return $resultado;
    }

    /**
     * Cierra todas las sesiones activas de un usuario
     */
    public function cerrarSesionesUsuario($dni)
    {
        $sql = "UPDATE sesiones 
                SET activa = 0, fecha_cierre = NOW() 
                WHERE usuario_dni = ? AND activa = 1";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (cerrarSesionesUsuario): " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("s", $dni);
        $resultado = $stmt->execute();
        $stmt->close();
        return $resultado;
    }

    /**
     * Verifica si una sesión es válida
     */
    public function verificarSesion($token, $dni)
    {
        $sql = "SELECT s.*, u.rol, u.activo, u.nombre, u.apellido, u.correo
                FROM sesiones s 
                INNER JOIN usuarios u ON s.usuario_dni = u.dni 
                WHERE s.token_sesion = ? AND s.usuario_dni = ? AND s.activa = 1";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (verificarSesion): " . $this->conn->error);
            return null;
        }

        $stmt->bind_param("ss", $token, $dni);

        if (!$stmt->execute()) {
            error_log("Error en execute (verificarSesion): " . $stmt->error);
            $stmt->close();
            return null;
        }

        $result = $stmt->get_result();
        $sesion = $result->fetch_assoc();
        $stmt->close();
        return $sesion;
    }

    /**
     * Actualiza la última actividad de una sesión
     */
    public function actualizarUltimaActividad($token)
    {
        $sql = "UPDATE sesiones 
                SET ultimo_acceso = NOW() 
                WHERE token_sesion = ? AND activa = 1";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (actualizarUltimaActividad): " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("s", $token);
        $resultado = $stmt->execute();
        $stmt->close();
        return $resultado;
    }

    /**
     * Cierra una sesión específica
     */
    public function cerrarSesion($token)
    {
        $sql = "UPDATE sesiones 
                SET activa = 0, fecha_cierre = NOW() 
                WHERE token_sesion = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (cerrarSesion): " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("s", $token);
        $resultado = $stmt->execute();
        $stmt->close();
        return $resultado;
    }

    /**
     * Limpia sesiones antiguas
     * Elimina sesiones inactivas de más de 7 días y sesiones muy antiguas
     */
    public function limpiarSesionesAntiguas()
    {
        // Eliminar sesiones inactivas de más de 7 días
        $sql1 = "DELETE FROM sesiones 
                 WHERE activa = 0 AND fecha_cierre < DATE_SUB(NOW(), INTERVAL 7 DAY)";

        $stmt1 = $this->conn->prepare($sql1);

        if (!$stmt1) {
            error_log("Error en prepare (limpiarSesionesAntiguas): " . $this->conn->error);
            return 0;
        }

        $stmt1->execute();
        $eliminadas = $stmt1->affected_rows;
        $stmt1->close();

        // Eliminar sesiones activas muy antiguas (más de 30 días sin actividad)
        $sql2 = "DELETE FROM sesiones 
                 WHERE ultimo_acceso < DATE_SUB(NOW(), INTERVAL 30 DAY)";

        $stmt2 = $this->conn->prepare($sql2);

        if ($stmt2) {
            $stmt2->execute();
            $eliminadas += $stmt2->affected_rows;
            $stmt2->close();
        }

        return $eliminadas;
    }

    /**
     * Registra un log de sesión
     */
    public function registrarLog($sesionId, $dni, $accion, $ip, $userAgent, $token, $detalles = null)
    {
        $detallesJson = $detalles ? json_encode(['mensaje' => $detalles]) : null;

        $sql = "INSERT INTO logs_sesiones 
                (sesion_id, usuario_dni, accion, ip_address, user_agent, token_sesion, detalles, fecha_hora) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (registrarLog): " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("issssss", $sesionId, $dni, $accion, $ip, $userAgent, $token, $detallesJson);
        $resultado = $stmt->execute();

        if (!$resultado) {
            error_log("Error en execute (registrarLog): " . $stmt->error);
        }

        $stmt->close();
        return $resultado;
    }

    /**
     * Obtiene el ID de la sesión por token
     */
    public function obtenerIdSesion($token)
    {
        $sql = "SELECT id FROM sesiones WHERE token_sesion = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (obtenerIdSesion): " . $this->conn->error);
            return null;
        }

        $stmt->bind_param("s", $token);

        if (!$stmt->execute()) {
            error_log("Error en execute (obtenerIdSesion): " . $stmt->error);
            $stmt->close();
            return null;
        }

        $result = $stmt->get_result();
        $sesion = $result->fetch_assoc();
        $stmt->close();
        return $sesion ? $sesion['id'] : null;
    }

    /**
     * Verifica si el usuario está activo
     */
    public function estaActivo($dni)
    {
        $sql = "SELECT activo FROM usuarios WHERE dni = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (estaActivo): " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("s", $dni);

        if (!$stmt->execute()) {
            error_log("Error en execute (estaActivo): " . $stmt->error);
            $stmt->close();
            return false;
        }

        $result = $stmt->get_result();
        $usuario = $result->fetch_assoc();
        $stmt->close();
        return $usuario && $usuario['activo'] == 1;
    }

    /**
     * Actualiza el timestamp de última actualización
     */
    public function actualizarUltimoAcceso($dni)
    {
        $sql = "UPDATE usuarios 
                SET created_at = NOW() 
                WHERE dni = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (actualizarUltimoAcceso): " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("s", $dni);
        $resultado = $stmt->execute();

        if (!$resultado) {
            error_log("Error en execute (actualizarUltimoAcceso): " . $stmt->error);
        }

        $stmt->close();
        return $resultado;
    }

    /* ========================================================================
     * NUEVOS MÉTODOS PARA EL MÓDULO DE CONFIGURACIÓN
     * ======================================================================== */

    /**
     * Actualiza los datos personales del usuario
     */
    public function actualizarDatosPersonales($dni, $datos)
    {
        $sql = "UPDATE usuarios 
                SET nombre = ?, apellido = ?, correo = ? 
                WHERE dni = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (actualizarDatosPersonales): " . $this->conn->error);
            return false;
        }

        $stmt->bind_param(
            "ssss",
            $datos['nombre'],
            $datos['apellido'],
            $datos['correo'],
            $dni
        );

        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Actualiza la contraseña del usuario
     */
    public function actualizarPassword($dni, $passwordNueva)
    {
        // Hashear la nueva contraseña
        $passwordHash = password_hash($passwordNueva, PASSWORD_DEFAULT);

        $sql = "UPDATE usuarios 
                SET password = ? 
                WHERE dni = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (actualizarPassword): " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("ss", $passwordHash, $dni);
        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Obtiene todas las sesiones activas de un usuario
     */
    public function obtenerSesionesActivas($dni)
    {
        $sql = "SELECT id, fecha_inicio, ultimo_acceso, ip_address, user_agent, token_sesion 
                FROM sesiones 
                WHERE usuario_dni = ? AND activa = 1 
                ORDER BY ultimo_acceso DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (obtenerSesionesActivas): " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("s", $dni);

        if (!$stmt->execute()) {
            error_log("Error en execute (obtenerSesionesActivas): " . $stmt->error);
            $stmt->close();
            return [];
        }

        $result = $stmt->get_result();
        $sesiones = [];

        while ($row = $result->fetch_assoc()) {
            $sesiones[] = $row;
        }

        $stmt->close();
        return $sesiones;
    }

    /**
     * Cierra todas las sesiones excepto la actual
     */
    public function cerrarOtrasSesiones($dni, $tokenActual)
    {
        $sql = "UPDATE sesiones 
                SET activa = 0, fecha_cierre = NOW() 
                WHERE usuario_dni = ? AND token_sesion != ? AND activa = 1";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (cerrarOtrasSesiones): " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("ss", $dni, $tokenActual);
        $resultado = $stmt->execute();
        $sesiones_cerradas = $stmt->affected_rows;
        $stmt->close();

        return $resultado ? $sesiones_cerradas : false;
    }

    /**
     * Obtiene el historial de actividad del usuario
     */
    public function obtenerActividadReciente($dni, $limite = 5)
    {
        $sql = "SELECT accion, fecha_hora, ip_address, detalles 
                FROM logs_sesiones 
                WHERE usuario_dni = ? 
                ORDER BY fecha_hora DESC 
                LIMIT ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (obtenerActividadReciente): " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("si", $dni, $limite);

        if (!$stmt->execute()) {
            error_log("Error en execute (obtenerActividadReciente): " . $stmt->error);
            $stmt->close();
            return [];
        }

        $result = $stmt->get_result();
        $actividades = [];

        while ($row = $result->fetch_assoc()) {
            $actividades[] = $row;
        }

        $stmt->close();
        return $actividades;
    }

    /**
     * Obtiene estadísticas de sesiones del usuario
     */
    public function obtenerEstadisticasSesiones($dni)
    {
        $stats = [];

        // Sesiones activas
        $sql = "SELECT COUNT(*) as total FROM sesiones WHERE usuario_dni = ? AND activa = 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $dni);
        $stmt->execute();
        $stats['sesiones_activas'] = $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();

        // Total de sesiones
        $sql = "SELECT COUNT(*) as total FROM sesiones WHERE usuario_dni = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $dni);
        $stmt->execute();
        $stats['total_sesiones'] = $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();

        // Última actividad
        $sql = "SELECT MAX(ultimo_acceso) as ultima FROM sesiones WHERE usuario_dni = ? AND activa = 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $dni);
        $stmt->execute();
        $stats['ultima_actividad'] = $stmt->get_result()->fetch_assoc()['ultima'];
        $stmt->close();

        return $stats;
    }
}
?>