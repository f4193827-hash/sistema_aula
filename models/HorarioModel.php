<?php
// models/HorarioModel.php
require_once __DIR__ . '/../utilidades/conexion.php';

class HorarioModel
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
     * Crear un nuevo horario
     */
    public function crear($datos)
    {
        $sql = "INSERT INTO horarios 
                (tipo, titulo, descripcion, ruta_imagen, grado, seccion, dni_docente, año_academico, dni_director, activo) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare (crear horario): " . $this->conn->error);
            return false;
        }

        $stmt->bind_param(
            "sssssssss",
            $datos['tipo'],
            $datos['titulo'],
            $datos['descripcion'],
            $datos['ruta_imagen'],
            $datos['grado'],
            $datos['seccion'],
            $datos['dni_docente'],
            $datos['año_academico'],
            $datos['dni_director']
        );

        $resultado = $stmt->execute();

        if ($resultado) {
            $id = $this->conn->insert_id;
            $stmt->close();
            return $id;
        }

        $stmt->close();
        return false;
    }

    /**
     * Obtener horarios para el director (todos)
     */
    public function obtenerTodos($año_academico = null)
    {
        if (!$año_academico) {
            $año_academico = date('Y');
        }

        $sql = "SELECT h.*, 
                       u_dir.nombre as director_nombre, 
                       u_dir.apellido as director_apellido,
                       u_doc.nombre as docente_nombre,
                       u_doc.apellido as docente_apellido
                FROM horarios h
                LEFT JOIN usuarios u_dir ON h.dni_director = u_dir.dni
                LEFT JOIN usuarios u_doc ON h.dni_docente = u_doc.dni
                WHERE h.año_academico = ? AND h.activo = 1
                ORDER BY h.fecha_subida DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $año_academico);
        $stmt->execute();
        $result = $stmt->get_result();

        $horarios = [];
        while ($row = $result->fetch_assoc()) {
            $horarios[] = $row;
        }

        $stmt->close();
        return $horarios;
    }

    /**
     * Obtener horarios para un docente
     */
    public function obtenerPorDocente($dni_docente, $año_academico = null)
    {
        if (!$año_academico) {
            $año_academico = date('Y');
        }

        $sql = "SELECT h.*, 
                       u_dir.nombre as director_nombre, 
                       u_dir.apellido as director_apellido
                FROM horarios h
                LEFT JOIN usuarios u_dir ON h.dni_director = u_dir.dni
                WHERE h.año_academico = ? 
                AND h.activo = 1
                AND (h.tipo = 'general' OR (h.tipo = 'atencion_padres' AND h.dni_docente = ?))
                ORDER BY 
                    CASE h.tipo 
                        WHEN 'atencion_padres' THEN 1 
                        WHEN 'general' THEN 2 
                    END,
                    h.fecha_subida DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("is", $año_academico, $dni_docente);
        $stmt->execute();
        $result = $stmt->get_result();

        $horarios = [];
        while ($row = $result->fetch_assoc()) {
            $horarios[] = $row;
        }

        $stmt->close();
        return $horarios;
    }

    /**
     * Obtener horarios para un tutor (basado en grados/secciones de sus hijos)
     */
    public function obtenerPorTutor($dni_tutor, $año_academico = null)
    {
        if (!$año_academico) {
            $año_academico = date('Y');
        }

        // Primero obtenemos los grados y secciones de los hijos del tutor
        $sql_grados = "SELECT DISTINCT grado, seccion 
                       FROM alumnos 
                       WHERE tutor_dni = ? AND activo = 1";

        $stmt = $this->conn->prepare($sql_grados);
        $stmt->bind_param("s", $dni_tutor);
        $stmt->execute();
        $result = $stmt->get_result();

        $grados_secciones = [];
        while ($row = $result->fetch_assoc()) {
            $grados_secciones[] = $row;
        }
        $stmt->close();

        if (empty($grados_secciones)) {
            return [];
        }

        // Construir condiciones WHERE dinámicamente
        $condiciones = [];
        $tipos_params = "i";
        $params = [$año_academico];

        foreach ($grados_secciones as $gs) {
            $condiciones[] = "(h.grado = ? AND h.seccion = ?)";
            $tipos_params .= "ss";
            $params[] = $gs['grado'];
            $params[] = $gs['seccion'];
        }

        $where_grados = implode(" OR ", $condiciones);

        $sql = "SELECT h.*, 
                       u_dir.nombre as director_nombre, 
                       u_dir.apellido as director_apellido
                FROM horarios h
                LEFT JOIN usuarios u_dir ON h.dni_director = u_dir.dni
                WHERE h.año_academico = ? 
                AND h.activo = 1
                AND (h.tipo = 'general' OR (h.tipo = 'clases' AND ($where_grados)))
                ORDER BY 
                    CASE h.tipo 
                        WHEN 'clases' THEN 1 
                        WHEN 'general' THEN 2 
                    END,
                    h.grado, h.seccion, h.fecha_subida DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($tipos_params, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        $horarios = [];
        while ($row = $result->fetch_assoc()) {
            $horarios[] = $row;
        }

        $stmt->close();
        return $horarios;
    }

    /**
     * Obtener un horario por ID
     */
    public function obtenerPorId($id_horario)
    {
        $sql = "SELECT h.*, 
                       u_dir.nombre as director_nombre, 
                       u_dir.apellido as director_apellido,
                       u_doc.nombre as docente_nombre,
                       u_doc.apellido as docente_apellido
                FROM horarios h
                LEFT JOIN usuarios u_dir ON h.dni_director = u_dir.dni
                LEFT JOIN usuarios u_doc ON h.dni_docente = u_doc.dni
                WHERE h.id_horario = ?";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id_horario);
        $stmt->execute();
        $result = $stmt->get_result();
        $horario = $result->fetch_assoc();
        $stmt->close();

        return $horario;
    }

    /**
     * Actualizar un horario
     */
    public function actualizar($id_horario, $datos)
    {
        $sql = "UPDATE horarios 
                SET tipo = ?, 
                    titulo = ?, 
                    descripcion = ?, 
                    grado = ?, 
                    seccion = ?, 
                    dni_docente = ?";

        $params = [
            $datos['tipo'],
            $datos['titulo'],
            $datos['descripcion'],
            $datos['grado'],
            $datos['seccion'],
            $datos['dni_docente']
        ];
        $types = "ssssss";

        // Si hay nueva imagen
        if (!empty($datos['ruta_imagen'])) {
            $sql .= ", ruta_imagen = ?";
            $params[] = $datos['ruta_imagen'];
            $types .= "s";
        }

        $sql .= " WHERE id_horario = ?";
        $params[] = $id_horario;
        $types .= "i";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Desactivar un horario (soft delete)
     */
    public function desactivar($id_horario)
    {
        $sql = "UPDATE horarios SET activo = 0 WHERE id_horario = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id_horario);
        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Eliminar físicamente un horario y su imagen
     */
    public function eliminar($id_horario)
    {
        // Obtener ruta de imagen antes de eliminar
        $horario = $this->obtenerPorId($id_horario);

        $sql = "DELETE FROM horarios WHERE id_horario = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $id_horario);
        $resultado = $stmt->execute();
        $stmt->close();

        // Eliminar archivo físico si existe
        if ($resultado && $horario && file_exists($horario['ruta_imagen'])) {
            unlink($horario['ruta_imagen']);
        }

        return $resultado;
    }

    /**
     * Obtener estadísticas de horarios
     */
    public function obtenerEstadisticas($año_academico = null)
    {
        if (!$año_academico) {
            $año_academico = date('Y');
        }

        $stats = [];

        // Total horarios activos
        $sql = "SELECT COUNT(*) as count FROM horarios WHERE activo = 1 AND año_academico = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $año_academico);
        $stmt->execute();
        $stats['total'] = $stmt->get_result()->fetch_assoc()['count'];
        $stmt->close();

        // Por tipo
        $sql = "SELECT tipo, COUNT(*) as count 
                FROM horarios 
                WHERE activo = 1 AND año_academico = ?
                GROUP BY tipo";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $año_academico);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $stats['por_tipo'][$row['tipo']] = $row['count'];
        }
        $stmt->close();

        return $stats;
    }

    /**
     * Obtener grados y secciones únicos con horarios
     */
    public function obtenerGradosSeccionesConHorarios($año_academico = null)
    {
        if (!$año_academico) {
            $año_academico = date('Y');
        }

        $sql = "SELECT DISTINCT grado, seccion 
                FROM horarios 
                WHERE tipo = 'clases' AND activo = 1 AND año_academico = ?
                ORDER BY grado, seccion";

        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("i", $año_academico);
        $stmt->execute();
        $result = $stmt->get_result();

        $grados = [];
        while ($row = $result->fetch_assoc()) {
            $grados[] = $row;
        }

        $stmt->close();
        return $grados;
    }
}