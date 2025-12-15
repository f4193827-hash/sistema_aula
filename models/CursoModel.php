<?php
// models/CursoModel.php
require_once __DIR__ . '/../utilidades/conexion.php';

class CursoModel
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
     * Obtiene todos los cursos activos
     */
    public function obtenerTodos()
    {
        $sql = "SELECT * FROM cursos WHERE activo = 1 ORDER BY nombre";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return [];
        }

        $stmt->execute();
        $result = $stmt->get_result();

        $cursos = [];
        while ($row = $result->fetch_assoc()) {
            $cursos[] = $row;
        }

        $stmt->close();
        return $cursos;
    }

    /**
     * Obtiene un curso por ID
     */
    public function obtenerPorId($idCurso)
    {
        $sql = "SELECT * FROM cursos WHERE id_curso = ? AND activo = 1";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return null;
        }

        $stmt->bind_param("i", $idCurso);
        $stmt->execute();
        $result = $stmt->get_result();
        $curso = $result->fetch_assoc();
        $stmt->close();

        return $curso;
    }

    /**
     * Obtiene cursos asignados a un docente
     */
    public function obtenerPorDocente($dniDocente, $añoAcademico = null)
    {
        if (!$añoAcademico) {
            $añoAcademico = date('Y');
        }

        $sql = "SELECT DISTINCT c.id_curso, c.nombre, c.creditos
                FROM cursos c 
                JOIN docente_cursos dc ON c.id_curso = dc.id_curso 
                WHERE dc.dni_docente = ? 
                    AND dc.año_academico = ? 
                    AND dc.activo = 1
                ORDER BY c.nombre";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("si", $dniDocente, $añoAcademico);
        $stmt->execute();
        $result = $stmt->get_result();

        $cursos = [];
        while ($row = $result->fetch_assoc()) {
            $cursos[] = $row;
        }

        $stmt->close();
        return $cursos;
    }

    /**
     * Obtiene detalle completo de cursos por docente
     */
    public function obtenerDetallePorDocente($dniDocente, $añoAcademico = null)
    {
        if (!$añoAcademico) {
            $añoAcademico = date('Y');
        }

        $sql = "SELECT 
                    c.nombre as curso_nombre,
                    c.creditos,
                    dc.grado,
                    dc.seccion,
                    dc.numero_sesiones,
                    dc.id_asignacion_docente,
                    COUNT(DISTINCT am.dni_alumno) as total_alumnos,
                    COUNT(DISTINCT CONCAT(n.id_curso, '-', n.numero_sesion)) as sesiones_con_notas,
                    COUNT(n.id_nota) as total_notas_registradas,
                    ROUND(AVG(n.valor_nota), 2) as promedio_curso
                FROM docente_cursos dc
                JOIN cursos c ON dc.id_curso = c.id_curso
                LEFT JOIN alumno_matriculas am ON dc.id_asignacion_docente = am.id_asignacion_docente
                LEFT JOIN notas n ON dc.id_curso = n.id_curso
                WHERE dc.dni_docente = ? 
                    AND dc.año_academico = ? 
                    AND dc.activo = 1
                GROUP BY dc.id_asignacion_docente, c.id_curso, c.nombre, c.creditos, 
                         dc.grado, dc.seccion, dc.numero_sesiones
                ORDER BY c.nombre, dc.grado, dc.seccion";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("si", $dniDocente, $añoAcademico);
        $stmt->execute();
        $result = $stmt->get_result();

        $cursos = [];
        while ($row = $result->fetch_assoc()) {
            $cursos[] = $row;
        }

        $stmt->close();
        return $cursos;
    }

    /**
     * Obtiene el número de sesiones asignadas para un curso específico
     */
    public function obtenerNumeroSesiones($dniDocente, $idCurso, $añoAcademico = null)
    {
        if (!$añoAcademico) {
            $añoAcademico = date('Y');
        }

        $sql = "SELECT numero_sesiones 
                FROM docente_cursos 
                WHERE dni_docente = ? 
                    AND id_curso = ? 
                    AND año_academico = ? 
                    AND activo = 1
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return 0;
        }

        $stmt->bind_param("sii", $dniDocente, $idCurso, $añoAcademico);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $numeroSesiones = $row['numero_sesiones'];
        } else {
            $numeroSesiones = 0;
        }

        $stmt->close();
        return $numeroSesiones;
    }

    /**
     * Crear un nuevo curso
     */
    public function crear($datos)
    {
        $sql = "INSERT INTO cursos (nombre, creditos, activo) 
                VALUES (?, ?, 1)";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("si", $datos['nombre'], $datos['creditos']);
        $resultado = $stmt->execute();

        if ($resultado) {
            $idCurso = $this->conn->insert_id;
            $stmt->close();
            return $idCurso;
        }

        $stmt->close();
        return false;
    }

    /**
     * Actualizar un curso
     */
    public function actualizar($idCurso, $datos)
    {
        $sql = "UPDATE cursos 
                SET nombre = ?, creditos = ?
                WHERE id_curso = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("sii", $datos['nombre'], $datos['creditos'], $idCurso);
        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Desactivar un curso
     */
    public function desactivar($idCurso)
    {
        $sql = "UPDATE cursos SET activo = 0 WHERE id_curso = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("i", $idCurso);
        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Asignar curso a docente
     */
    public function asignarDocente($datos)
    {
        $sql = "INSERT INTO docente_cursos 
                (dni_docente, id_curso, año_academico, numero_sesiones, grado, seccion, activo) 
                VALUES (?, ?, ?, ?, ?, ?, 1)";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param(
            "siiiss",
            $datos['dni_docente'],
            $datos['id_curso'],
            $datos['año_academico'],
            $datos['numero_sesiones'],
            $datos['grado'],
            $datos['seccion']
        );

        $resultado = $stmt->execute();

        if ($resultado) {
            $idAsignacion = $this->conn->insert_id;
            $stmt->close();
            return $idAsignacion;
        }

        $stmt->close();
        return false;
    }

    /**
     * Obtiene progreso de sesiones por curso
     */
    public function obtenerProgresoSesiones($dniDocente, $añoAcademico = null)
    {
        if (!$añoAcademico) {
            $añoAcademico = date('Y');
        }

        $sql = "SELECT 
                    c.nombre as curso_nombre,
                    dc.grado,
                    dc.seccion,
                    dc.numero_sesiones as total_sesiones,
                    COUNT(DISTINCT n.numero_sesion) as sesiones_completadas,
                    ROUND((COUNT(DISTINCT n.numero_sesion) / dc.numero_sesiones) * 100, 1) as porcentaje_avance
                FROM docente_cursos dc
                JOIN cursos c ON dc.id_curso = c.id_curso
                LEFT JOIN notas n ON dc.id_curso = n.id_curso
                WHERE dc.dni_docente = ? 
                    AND dc.año_academico = ? 
                    AND dc.activo = 1
                GROUP BY dc.id_asignacion_docente, c.id_curso, c.nombre, dc.grado, dc.seccion, dc.numero_sesiones
                ORDER BY porcentaje_avance DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("si", $dniDocente, $añoAcademico);
        $stmt->execute();
        $result = $stmt->get_result();

        $progreso = [];
        while ($row = $result->fetch_assoc()) {
            $progreso[] = $row;
        }

        $stmt->close();
        return $progreso;
    }
}