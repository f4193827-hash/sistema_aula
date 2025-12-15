<?php
// models/AlumnoModel.php
require_once __DIR__ . '/../utilidades/conexion.php';

class AlumnoModel
{
    private $conn;
    private $equivalencias = [
        'AD' => 18,  // Logro Destacado (18-20)
        'A' => 15,  // Logro Esperado (14-17)
        'B' => 12,  // En Proceso (11-13)
        'C' => 10   // En Inicio (0-10)
    ];
    public function __construct()
    {
        global $conn;
        $this->conn = $conn;

        if (!$this->conn) {
            throw new Exception("Error: No hay conexión a la base de datos");
        }
    }


    /**
     * Obtiene un alumno por DNI
     */
    public function obtenerPorDni($dni)
    {
        $sql = "SELECT * FROM alumnos WHERE dni = ? AND activo = 1";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return null;
        }

        $stmt->bind_param("s", $dni);
        $stmt->execute();
        $result = $stmt->get_result();
        $alumno = $result->fetch_assoc();
        $stmt->close();

        return $alumno;
    }

    /**
     * Obtiene todos los alumnos por tutor
     */
    public function obtenerPorTutor($dniTutor)
    {
        $sql = "SELECT * FROM alumnos WHERE tutor_dni = ? AND activo = 1 ORDER BY apellidos, nombres";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("s", $dniTutor);
        $stmt->execute();
        $result = $stmt->get_result();

        $alumnos = [];
        while ($row = $result->fetch_assoc()) {
            $alumnos[] = $row;
        }

        $stmt->close();
        return $alumnos;
    }

    /**
     * Obtiene alumnos por docente (a través de matriculas)
     */
    public function obtenerPorDocente($dniDocente, $filtros = [])
    {
        $where_conditions = ["dc.dni_docente = ?", "a.activo = 1", "dc.año_academico = YEAR(CURDATE())", "dc.activo = 1"];
        $params = [$dniDocente];
        $param_types = "s";

        // Aplicar filtros opcionales
        if (!empty($filtros['grado'])) {
            $where_conditions[] = "dc.grado = ?";
            $params[] = $filtros['grado'];
            $param_types .= "s";
        }

        if (!empty($filtros['seccion'])) {
            $where_conditions[] = "dc.seccion = ?";
            $params[] = $filtros['seccion'];
            $param_types .= "s";
        }

        if (!empty($filtros['curso'])) {
            $where_conditions[] = "dc.id_curso = ?";
            $params[] = $filtros['curso'];
            $param_types .= "i";
        }

        $sql = "SELECT DISTINCT 
                    a.dni, 
                    a.nombres, 
                    a.apellidos, 
                    a.grado as alumno_grado,
                    a.seccion as alumno_seccion,
                    a.tutor_dni,
                    dc.grado as docente_grado, 
                    dc.seccion as docente_seccion, 
                    c.nombre as curso, 
                    c.id_curso, 
                    dc.id_asignacion_docente,
                    u_tutor.nombre as tutor_nombres,
                    u_tutor.apellido as tutor_apellidos,
                    u_tutor.correo as tutor_email
                FROM alumnos a 
                JOIN alumno_matriculas am ON a.dni = am.dni_alumno 
                JOIN docente_cursos dc ON am.id_asignacion_docente = dc.id_asignacion_docente
                JOIN cursos c ON dc.id_curso = c.id_curso 
                LEFT JOIN usuarios u_tutor ON a.tutor_dni = u_tutor.dni
                WHERE " . implode(" AND ", $where_conditions) . "
                ORDER BY dc.grado, dc.seccion, a.apellidos, a.nombres";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param($param_types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();

        $alumnos = [];
        while ($row = $result->fetch_assoc()) {
            $alumnos[] = $row;
        }

        $stmt->close();
        return $alumnos;
    }

    /**
     * Obtiene el promedio general de un alumno
     */
    /**
     * Calcula el nivel de logro predominante (en lugar de promedio)
     */
    public function obtenerNotaPredominante($dniAlumno)
    {
        $sql = "SELECT valor_nota, COUNT(*) as frecuencia 
                FROM notas 
                WHERE dni_alumno = ?
                GROUP BY valor_nota
                ORDER BY frecuencia DESC, FIELD(valor_nota, 'AD', 'A', 'B', 'C')
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare obtenerNotaPredominante: " . $this->conn->error);
            return 'C';
        }

        $stmt->bind_param("s", $dniAlumno);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        return $row ? $row['valor_nota'] : 'C';
    }


    public function calcularNivelPredominante($dniAlumno, $dniDocente = null)
    {
        if ($dniDocente) {
            $sql = "SELECT valor_nota, COUNT(*) as frecuencia 
                FROM notas n 
                JOIN docente_cursos dc ON n.id_curso = dc.id_curso
                JOIN alumno_matriculas am ON n.dni_alumno = am.dni_alumno 
                    AND am.id_asignacion_docente = dc.id_asignacion_docente
                WHERE n.dni_alumno = ? 
                    AND dc.dni_docente = ? 
                    AND dc.año_academico = YEAR(CURDATE()) 
                    AND dc.activo = 1
                GROUP BY valor_nota
                ORDER BY frecuencia DESC, FIELD(valor_nota, 'AD', 'A', 'B', 'C')
                LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ss", $dniAlumno, $dniDocente);
        } else {
            $sql = "SELECT valor_nota, COUNT(*) as frecuencia 
                FROM notas 
                WHERE dni_alumno = ?
                GROUP BY valor_nota
                ORDER BY frecuencia DESC, FIELD(valor_nota, 'AD', 'A', 'B', 'C')
                LIMIT 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $dniAlumno);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        return $row ? $row['valor_nota'] : null;
    }
    public function calcularPromedioGeneral($dniAlumno)
    {
        $sql = "SELECT valor_nota FROM notas WHERE dni_alumno = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare calcularPromedioGeneral: " . $this->conn->error);
            return 0;
        }

        $stmt->bind_param("s", $dniAlumno);
        $stmt->execute();
        $result = $stmt->get_result();

        $suma = 0;
        $cantidad = 0;

        while ($row = $result->fetch_assoc()) {
            $nota = strtoupper(trim($row['valor_nota']));
            if (isset($this->equivalencias[$nota])) {
                $suma += $this->equivalencias[$nota];
                $cantidad++;
            }
        }

        $stmt->close();

        return $cantidad > 0 ? round($suma / $cantidad, 2) : 0;
    }

    /**
     * Cuenta las notas de un alumno
     */
    public function contarNotas($dniAlumno)
    {
        $sql = "SELECT COUNT(*) as total FROM notas WHERE dni_alumno = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare contarNotas: " . $this->conn->error);
            return 0;
        }

        $stmt->bind_param("s", $dniAlumno);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        return $row['total'];
    }
    /**
     * Obtiene los cursos de un alumno
     */
    public function obtenerCursos($dniAlumno)
    {
        $sql = "SELECT DISTINCT c.id_curso, c.nombre, c.creditos,
                       dc.grado, dc.seccion, dc.numero_sesiones
                FROM cursos c
                JOIN docente_cursos dc ON c.id_curso = dc.id_curso
                JOIN alumno_matriculas am ON dc.id_asignacion_docente = am.id_asignacion_docente
                WHERE am.dni_alumno = ? 
                  AND dc.año_academico = YEAR(CURDATE()) 
                  AND dc.activo = 1
                  AND c.activo = 1
                ORDER BY c.nombre";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare obtenerCursos: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("s", $dniAlumno);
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
     * Obtiene las notas de un alumno por curso
     */
    public function obtenerNotasPorCurso($dniAlumno, $idCurso)
    {
        $sql = "SELECT * FROM notas 
                WHERE dni_alumno = ? AND id_curso = ? 
                ORDER BY numero_sesion";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("si", $dniAlumno, $idCurso);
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
     * Crear un nuevo alumno
     */
    public function crear($datos)
    {
        $sql = "INSERT INTO alumnos (dni, nombres, apellidos, grado, seccion, tutor_dni, activo) 
                VALUES (?, ?, ?, ?, ?, ?, 1)";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param(
            "ssssss",
            $datos['dni'],
            $datos['nombres'],
            $datos['apellidos'],
            $datos['grado'],
            $datos['seccion'],
            $datos['tutor_dni']
        );

        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Actualizar un alumno
     */
    public function actualizar($dni, $datos)
    {
        $sql = "UPDATE alumnos 
                SET nombres = ?, 
                    apellidos = ?, 
                    grado = ?, 
                    seccion = ?, 
                    tutor_dni = ?
                WHERE dni = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param(
            "ssssss",
            $datos['nombres'],
            $datos['apellidos'],
            $datos['grado'],
            $datos['seccion'],
            $datos['tutor_dni'],
            $dni
        );

        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Desactivar un alumno (soft delete)
     */
    public function desactivar($dni)
    {
        $sql = "UPDATE alumnos SET activo = 0 WHERE dni = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("s", $dni);
        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Obtiene grados y secciones únicos por docente
     */
    public function obtenerGradosSeccionesPorDocente($dniDocente)
    {
        $sql = "SELECT DISTINCT dc.grado, dc.seccion 
                FROM docente_cursos dc 
                WHERE dc.dni_docente = ? 
                    AND dc.activo = 1 
                    AND dc.año_academico = YEAR(CURDATE())
                ORDER BY dc.grado, dc.seccion";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("s", $dniDocente);
        $stmt->execute();
        $result = $stmt->get_result();

        $gradosSecciones = [];
        while ($row = $result->fetch_assoc()) {
            $gradosSecciones[] = $row;
        }

        $stmt->close();
        return $gradosSecciones;
    }
    // Agregar al final de AlumnoModel.php, antes del cierre de la clase

    /**
     * Actualiza un alumno con cambio de DNI
     * Versión extendida que permite cambiar el DNI
     */
    public function actualizarConCambioDNI($dni_original, $datos)
    {
        global $conn;

        $conn->begin_transaction();

        try {
            // Si el DNI cambió, actualizar referencias
            if ($datos['dni'] !== $dni_original) {
                // Actualizar referencias en otras tablas
                $stmt = $conn->prepare("UPDATE notas SET dni_alumno = ? WHERE dni_alumno = ?");
                $stmt->bind_param("ss", $datos['dni'], $dni_original);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare("UPDATE alumno_matriculas SET dni_alumno = ? WHERE dni_alumno = ?");
                $stmt->bind_param("ss", $datos['dni'], $dni_original);
                $stmt->execute();
                $stmt->close();

                $stmt = $conn->prepare("UPDATE solicitudes_modificacion SET dni_alumno = ? WHERE dni_alumno = ?");
                $stmt->bind_param("ss", $datos['dni'], $dni_original);
                $stmt->execute();
                $stmt->close();
            }

            // Actualizar el alumno
            $sql = "UPDATE alumnos 
                SET dni = ?, 
                    nombres = ?, 
                    apellidos = ?, 
                    grado = ?, 
                    seccion = ?, 
                    tutor_dni = ?,
                    activo = ?
                WHERE dni = ?";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param(
                "ssssssis",
                $datos['dni'],
                $datos['nombres'],
                $datos['apellidos'],
                $datos['grado'],
                $datos['seccion'],
                $datos['tutor_dni'],
                $datos['activo'],
                $dni_original
            );

            $resultado = $stmt->execute();
            $stmt->close();

            if ($resultado) {
                $conn->commit();
                return true;
            } else {
                $conn->rollback();
                return false;
            }

        } catch (Exception $e) {
            $conn->rollback();
            error_log("Error en actualizarConCambioDNI: " . $e->getMessage());
            return false;
        }
    }
    public function obtenerEstadisticasNotas($dniAlumno)
    {
        $sql = "SELECT valor_nota, COUNT(*) as cantidad
                FROM notas
                WHERE dni_alumno = ?
                GROUP BY valor_nota
                ORDER BY FIELD(valor_nota, 'AD', 'A', 'B', 'C')";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare obtenerEstadisticasNotas: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("s", $dniAlumno);
        $stmt->execute();
        $result = $stmt->get_result();

        $estadisticas = [
            'AD' => 0,
            'A' => 0,
            'B' => 0,
            'C' => 0,
            'total' => 0
        ];

        while ($row = $result->fetch_assoc()) {
            $nota = strtoupper($row['valor_nota']);
            $estadisticas[$nota] = (int) $row['cantidad'];
            $estadisticas['total'] += (int) $row['cantidad'];
        }

        $stmt->close();
        return $estadisticas;
    }
    public function estaAprobado($dniAlumno)
    {
        $estadisticas = $this->obtenerEstadisticasNotas($dniAlumno);

        if ($estadisticas['total'] == 0) {
            return false;
        }

        // Considera aprobado si tiene más A y AD que B y C
        $notasAltas = $estadisticas['AD'] + $estadisticas['A'];
        $notasBajas = $estadisticas['B'] + $estadisticas['C'];

        return $notasAltas > $notasBajas;
    }
    public function obtenerTodasLasNotas($dniAlumno)
    {
        $sql = "SELECT n.*, c.nombre as curso_nombre
                FROM notas n
                JOIN cursos c ON n.id_curso = c.id_curso
                WHERE n.dni_alumno = ?
                ORDER BY n.fecha_registro DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare obtenerTodasLasNotas: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("s", $dniAlumno);
        $stmt->execute();
        $result = $stmt->get_result();

        $notas = [];
        while ($row = $result->fetch_assoc()) {
            $notas[] = $row;
        }

        $stmt->close();
        return $notas;
    }
}