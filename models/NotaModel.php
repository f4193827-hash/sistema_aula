<?php
// models/NotaModel.php - VERSIÓN CUALITATIVA MINEDU - CORREGIDA
require_once __DIR__ . '/../utilidades/conexion.php';

class NotaModel
{
    private $conn;

    // Constantes de la escala cualitativa MINEDU
    const LOGRO_DESTACADO = 'AD';
    const LOGRO_ESPERADO = 'A';
    const EN_PROCESO = 'B';
    const EN_INICIO = 'C';

    // Descripciones oficiales según MINEDU
    private $descripciones_notas = [
        'AD' => 'Logro Destacado - El estudiante demuestra un nivel superior a lo esperado',
        'A' => 'Logro Esperado - El estudiante demuestra el nivel esperado',
        'B' => 'En Proceso - El estudiante está próximo o cerca al nivel esperado',
        'C' => 'En Inicio - El estudiante muestra un progreso mínimo en competencias'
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
     * Valida que la nota sea una de las permitidas (AD, A, B, C)
     */
    public function validarNotaLetra($nota)
    {
        $notas_validas = ['AD', 'A', 'B', 'C'];
        return in_array(strtoupper($nota), $notas_validas);
    }

    /**
     * Obtiene la descripción de una nota según MINEDU
     */
    public function obtenerDescripcionNota($nota)
    {
        return $this->descripciones_notas[strtoupper($nota)] ?? 'Nota no válida';
    }

    /**
     * Registra una nota en formato cualitativo
     * CORREGIDO: Usa valor_nota
     */
    public function registrar($dniAlumno, $idCurso, $numeroSesion, $notaLetra)
    {
        // Normalizar la nota a mayúsculas
        $notaLetra = strtoupper(trim($notaLetra));

        // Validar formato
        if (!$this->validarNotaLetra($notaLetra)) {
            error_log("Nota inválida: " . $notaLetra);
            return false;
        }

        // Verificar si ya existe la nota
        if ($this->existeNota($dniAlumno, $idCurso, $numeroSesion)) {
            return false;
        }

        // Insertar en el campo valor_nota
        $sql = "INSERT INTO notas (dni_alumno, id_curso, numero_sesion, valor_nota, fecha_registro) 
                VALUES (?, ?, ?, ?, NOW())";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("siis", $dniAlumno, $idCurso, $numeroSesion, $notaLetra);
        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Actualiza una nota existente
     * CORREGIDO: Usa valor_nota
     */
    public function actualizar($idNota, $notaLetra)
    {
        // Normalizar y validar
        $notaLetra = strtoupper(trim($notaLetra));

        if (!$this->validarNotaLetra($notaLetra)) {
            error_log("Nota inválida en actualización: " . $notaLetra);
            return false;
        }

        $sql = "UPDATE notas 
                SET valor_nota = ?, updated_at = NOW() 
                WHERE id_nota = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("si", $notaLetra, $idNota);
        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Registra múltiples notas en una transacción
     */
    public function registrarMasivo($notas, $idCurso, $numeroSesion)
    {
        $this->conn->begin_transaction();
        $errores = 0;
        $registradas = 0;

        try {
            foreach ($notas as $dniAlumno => $notaLetra) {
                if (!empty($notaLetra)) {
                    $notaLetra = strtoupper(trim($notaLetra));

                    if ($this->validarNotaLetra($notaLetra)) {
                        if (!$this->existeNota($dniAlumno, $idCurso, $numeroSesion)) {
                            if ($this->registrar($dniAlumno, $idCurso, $numeroSesion, $notaLetra)) {
                                $registradas++;
                            } else {
                                $errores++;
                            }
                        }
                    } else {
                        $errores++;
                        error_log("Nota inválida para alumno {$dniAlumno}: {$notaLetra}");
                    }
                }
            }

            $this->conn->commit();
            return ['registradas' => $registradas, 'errores' => $errores];

        } catch (Exception $e) {
            $this->conn->rollback();
            error_log("Error en registrarMasivo: " . $e->getMessage());
            return ['registradas' => 0, 'errores' => count($notas)];
        }
    }

    /**
     * Verifica si existe una nota
     */
    public function existeNota($dniAlumno, $idCurso, $numeroSesion)
    {
        $sql = "SELECT COUNT(*) as count FROM notas 
                WHERE dni_alumno = ? AND id_curso = ? AND numero_sesion = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("sii", $dniAlumno, $idCurso, $numeroSesion);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        return $row['count'] > 0;
    }

    /**
     * Obtiene una nota por ID
     */
    public function obtenerPorId($idNota)
    {
        $sql = "SELECT n.*, a.nombres, a.apellidos, c.nombre as curso_nombre
                FROM notas n
                JOIN alumnos a ON n.dni_alumno = a.dni
                JOIN cursos c ON n.id_curso = c.id_curso
                WHERE n.id_nota = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return null;
        }

        $stmt->bind_param("i", $idNota);
        $stmt->execute();
        $result = $stmt->get_result();
        $nota = $result->fetch_assoc();
        $stmt->close();

        return $nota;
    }

    /**
     * Obtiene notas por docente con filtros
     * CORREGIDO: Usa valor_nota
     */
    public function obtenerPorDocente($dniDocente, $filtros = [])
    {
        $where_conditions = ["dc.dni_docente = ?", "dc.año_academico = YEAR(CURDATE())", "dc.activo = 1"];
        $params = [$dniDocente];
        $param_types = "s";

        if (!empty($filtros['curso'])) {
            $where_conditions[] = "dc.id_curso = ?";
            $params[] = $filtros['curso'];
            $param_types .= "i";
        }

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

        if (!empty($filtros['mes'])) {
            $where_conditions[] = "MONTH(n.fecha_registro) = ?";
            $params[] = $filtros['mes'];
            $param_types .= "i";
        }

        if (!empty($filtros['año'])) {
            $where_conditions[] = "YEAR(n.fecha_registro) = ?";
            $params[] = $filtros['año'];
            $param_types .= "i";
        }

        $sql = "SELECT n.*, a.nombres, a.apellidos, a.dni as alumno_dni, 
                       c.nombre as curso_nombre, dc.grado, dc.seccion,
                       sm.estado as solicitud_estado, sm.id_solicitud
                FROM notas n
                JOIN alumnos a ON n.dni_alumno = a.dni
                JOIN cursos c ON n.id_curso = c.id_curso
                JOIN docente_cursos dc ON n.id_curso = dc.id_curso
                JOIN alumno_matriculas am ON n.dni_alumno = am.dni_alumno 
                    AND am.id_asignacion_docente = dc.id_asignacion_docente
                LEFT JOIN solicitudes_modificacion sm ON n.id_nota = sm.id_nota 
                    AND sm.estado = 'pendiente'
                WHERE " . implode(" AND ", $where_conditions) . "
                ORDER BY n.fecha_registro DESC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param($param_types, ...$params);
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
     * Elimina una nota
     */
    public function eliminar($idNota, $dniDocente)
    {
        // Verificar que el docente puede eliminar la nota
        $sql_verificar = "SELECT n.* FROM notas n 
                         JOIN docente_cursos dc ON n.id_curso = dc.id_curso
                         JOIN alumno_matriculas am ON n.dni_alumno = am.dni_alumno 
                            AND am.id_asignacion_docente = dc.id_asignacion_docente
                         WHERE n.id_nota = ? 
                            AND dc.dni_docente = ? 
                            AND dc.año_academico = YEAR(CURDATE()) 
                            AND dc.activo = 1";

        $stmt = $this->conn->prepare($sql_verificar);
        $stmt->bind_param("is", $idNota, $dniDocente);
        $stmt->execute();
        $nota_existe = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        if (!$nota_existe) {
            return false;
        }

        // Verificar que no tenga solicitudes pendientes
        if ($this->tieneSolicitudPendiente($idNota)) {
            return false;
        }

        $sql = "DELETE FROM notas WHERE id_nota = ?";
        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return false;
        }

        $stmt->bind_param("i", $idNota);
        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Verifica si una nota tiene solicitud de modificación pendiente
     */
    public function tieneSolicitudPendiente($idNota)
    {
        $sql = "SELECT COUNT(*) as count FROM solicitudes_modificacion 
                WHERE id_nota = ? AND estado = 'pendiente'";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return true;
        }

        $stmt->bind_param("i", $idNota);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        return $row['count'] > 0;
    }

    /**
     * Obtiene estadísticas de notas por docente
     * Adaptado para formato cualitativo
     * CORREGIDO: Usa valor_nota
     */
    public function obtenerEstadisticasDocente($dniDocente)
    {
        $stats = [];

        // Total de notas
        $sql = "SELECT COUNT(*) as total FROM notas n 
                JOIN docente_cursos dc ON n.id_curso = dc.id_curso
                JOIN alumno_matriculas am ON n.dni_alumno = am.dni_alumno 
                    AND am.id_asignacion_docente = dc.id_asignacion_docente
                WHERE dc.dni_docente = ? 
                    AND dc.año_academico = YEAR(CURDATE()) 
                    AND dc.activo = 1";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            error_log("Error en prepare total_notas: " . $this->conn->error);
            $stats['total_notas'] = 0;
        } else {
            $stmt->bind_param("s", $dniDocente);
            $stmt->execute();
            $result = $stmt->get_result();
            $stats['total_notas'] = $result->fetch_assoc()['total'];
            $stmt->close();
        }

        // Distribución por nivel de logro - CONSULTA SIMPLIFICADA
        $sql_distribucion = "SELECT 
                    valor_nota,
                    COUNT(*) as cantidad
                FROM notas n 
                JOIN docente_cursos dc ON n.id_curso = dc.id_curso
                JOIN alumno_matriculas am ON n.dni_alumno = am.dni_alumno 
                    AND am.id_asignacion_docente = dc.id_asignacion_docente
                WHERE dc.dni_docente = ? 
                    AND dc.año_academico = YEAR(CURDATE()) 
                    AND dc.activo = 1
                    AND n.valor_nota IS NOT NULL
                GROUP BY valor_nota
                ORDER BY FIELD(valor_nota, 'AD', 'A', 'B', 'C')";

        $stmt = $this->conn->prepare($sql_distribucion);
        if (!$stmt) {
            error_log("Error en prepare distribucion: " . $this->conn->error);
            $stats['distribucion'] = [];
        } else {
            $stmt->bind_param("s", $dniDocente);
            $stmt->execute();
            $result = $stmt->get_result();

            $distribucion = [];
            $total_para_porcentaje = $stats['total_notas'] > 0 ? $stats['total_notas'] : 1;

            while ($row = $result->fetch_assoc()) {
                $porcentaje = round(($row['cantidad'] / $total_para_porcentaje) * 100, 1);
                $distribucion[$row['valor_nota']] = [
                    'cantidad' => $row['cantidad'],
                    'porcentaje' => $porcentaje
                ];
            }
            $stats['distribucion'] = $distribucion;
            $stmt->close();
        }

        // Notas este mes
        $sql_mes = "SELECT COUNT(*) as total FROM notas n 
                    JOIN docente_cursos dc ON n.id_curso = dc.id_curso
                    JOIN alumno_matriculas am ON n.dni_alumno = am.dni_alumno 
                        AND am.id_asignacion_docente = dc.id_asignacion_docente
                    WHERE dc.dni_docente = ? 
                        AND MONTH(n.fecha_registro) = MONTH(CURDATE()) 
                        AND YEAR(n.fecha_registro) = YEAR(CURDATE()) 
                        AND dc.activo = 1";

        $stmt = $this->conn->prepare($sql_mes);
        if (!$stmt) {
            error_log("Error en prepare notas_mes: " . $this->conn->error);
            $stats['notas_mes'] = 0;
        } else {
            $stmt->bind_param("s", $dniDocente);
            $stmt->execute();
            $result = $stmt->get_result();
            $stats['notas_mes'] = $result->fetch_assoc()['total'];
            $stmt->close();
        }

        // Agregar promedio_general como NULL ya que no aplica para notas cualitativas
        $stats['promedio_general'] = null;

        return $stats;
    }

    /**
     * Obtiene notas existentes para una sesión específica
     * CORREGIDO: Usa valor_nota
     */
    public function obtenerNotasExistentes($idCurso, $numeroSesion)
    {
        $sql = "SELECT dni_alumno, valor_nota FROM notas 
                WHERE id_curso = ? AND numero_sesion = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("ii", $idCurso, $numeroSesion);
        $stmt->execute();
        $result = $stmt->get_result();

        $notasExistentes = [];
        while ($row = $result->fetch_assoc()) {
            $notasExistentes[$row['dni_alumno']] = $row['valor_nota'];
        }

        $stmt->close();
        return $notasExistentes;
    }

    /**
     * Obtiene todas las notas de un alumno en un curso específico
     */
    public function obtenerNotasPorCurso($dniAlumno, $idCurso)
    {
        $sql = "SELECT * FROM notas 
                WHERE dni_alumno = ? AND id_curso = ? 
                ORDER BY numero_sesion ASC";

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
     * Cuenta el total de notas de un alumno
     */
    public function contarNotas($dniAlumno, $dniDocente = null)
    {
        if ($dniDocente) {
            $sql = "SELECT COUNT(*) as total 
                    FROM notas n 
                    JOIN docente_cursos dc ON n.id_curso = dc.id_curso
                    JOIN alumno_matriculas am ON n.dni_alumno = am.dni_alumno 
                        AND am.id_asignacion_docente = dc.id_asignacion_docente
                    WHERE n.dni_alumno = ? 
                        AND dc.dni_docente = ? 
                        AND dc.año_academico = YEAR(CURDATE()) 
                        AND dc.activo = 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ss", $dniAlumno, $dniDocente);
        } else {
            $sql = "SELECT COUNT(*) as total FROM notas WHERE dni_alumno = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $dniAlumno);
        }

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return 0;
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        return $row['total'];
    }

    /**
     * Calcula la moda (nota más frecuente) para un alumno en un curso
     * Esta es más representativa que un promedio en escala cualitativa
     * CORREGIDO: Usa valor_nota
     */
    public function calcularModaPorCurso($dniAlumno, $idCurso)
    {
        $sql = "SELECT valor_nota, COUNT(*) as frecuencia 
                FROM notas 
                WHERE dni_alumno = ? AND id_curso = ?
                GROUP BY valor_nota
                ORDER BY frecuencia DESC, FIELD(valor_nota, 'AD', 'A', 'B', 'C')
                LIMIT 1";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return null;
        }

        $stmt->bind_param("si", $dniAlumno, $idCurso);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        return $row ? $row['valor_nota'] : null;
    }

    /**
     * Calcula el nivel de logro predominante de un alumno
     * CORREGIDO: Usa valor_nota
     */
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

        if (!$stmt) {
            error_log("Error en prepare: " . $this->conn->error);
            return null;
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        return $row ? $row['valor_nota'] : null;
    }

    /**
     * Obtiene el conteo de sesiones con notas para un curso
     */
    public function contarSesionesConNotas($dniDocente, $idCurso = null)
    {
        if ($idCurso) {
            $sql = "SELECT COUNT(DISTINCT CONCAT(n.id_curso, '-', n.numero_sesion)) as total
                    FROM notas n
                    JOIN docente_cursos dc ON n.id_curso = dc.id_curso
                    WHERE dc.dni_docente = ? 
                        AND dc.id_curso = ?
                        AND dc.año_academico = YEAR(CURDATE()) 
                        AND dc.activo = 1";

            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("si", $dniDocente, $idCurso);
        } else {
            $sql = "SELECT COUNT(DISTINCT CONCAT(n.id_curso, '-', n.numero_sesion)) as total
                    FROM notas n
                    JOIN docente_cursos dc ON n.id_curso = dc.id_curso
                    WHERE dc.dni_docente = ? 
                        AND dc.año_academico = YEAR(CURDATE()) 
                        AND dc.activo = 1";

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

        return $row['total'];
    }

    /**
     * Obtiene descripción de la nota letra con formato HTML
     * CORREGIDO: Usa valor_nota conceptualmente
     */
    public function obtenerBadgeNota($notaLetra)
    {
        $badges = [
            'AD' => '<span class="badge badge-logro-destacado"><i class="fas fa-star"></i> AD - Logro Destacado</span>',
            'A' => '<span class="badge badge-logro-esperado"><i class="fas fa-check-circle"></i> A - Logro Esperado</span>',
            'B' => '<span class="badge badge-en-proceso"><i class="fas fa-clock"></i> B - En Proceso</span>',
            'C' => '<span class="badge badge-en-inicio"><i class="fas fa-seedling"></i> C - En Inicio</span>'
        ];

        return $badges[strtoupper($notaLetra)] ?? '<span class="badge badge-secondary">Sin calificación</span>';
    }
    /**
     * Obtiene datos para gráficos de evolución - ADAPTADO PARA NOTAS CUALITATIVAS
     * Ya que las notas son cualitativas (AD, A, B, C), este método retorna la distribución
     * de notas por mes en lugar de promedios
     */
    public function obtenerDatosGraficos($dniDocente, $meses = 6)
    {
        $datos = [];

        // Obtener distribución de notas por mes para los últimos X meses
        $sql = "SELECT 
                DATE_FORMAT(n.fecha_registro, '%Y-%m') as mes,
                COUNT(*) as cantidad_notas,
                n.valor_nota,
                COUNT(CASE WHEN n.valor_nota = 'AD' THEN 1 END) as total_ad,
                COUNT(CASE WHEN n.valor_nota = 'A' THEN 1 END) as total_a,
                COUNT(CASE WHEN n.valor_nota = 'B' THEN 1 END) as total_b,
                COUNT(CASE WHEN n.valor_nota = 'C' THEN 1 END) as total_c
            FROM notas n
            JOIN docente_cursos dc ON n.id_curso = dc.id_curso
            JOIN alumno_matriculas am ON n.dni_alumno = am.dni_alumno 
                AND am.id_asignacion_docente = dc.id_asignacion_docente
            WHERE dc.dni_docente = ? 
                AND dc.año_academico = YEAR(CURDATE()) 
                AND dc.activo = 1
                AND n.fecha_registro >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
            GROUP BY DATE_FORMAT(n.fecha_registro, '%Y-%m')
            ORDER BY mes ASC";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare obtenerDatosGraficos: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("si", $dniDocente, $meses);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            // Calcular un "promedio simulado" para mantener compatibilidad con el gráfico existente
            // Asignamos valores numéricos: AD=18, A=15, B=12, C=10
            $suma_ponderada = ($row['total_ad'] * 18) +
                ($row['total_a'] * 15) +
                ($row['total_b'] * 12) +
                ($row['total_c'] * 10);

            $total = $row['total_ad'] + $row['total_a'] + $row['total_b'] + $row['total_c'];
            $promedio_mes = $total > 0 ? round($suma_ponderada / $total, 2) : 0;

            $datos[] = [
                'mes' => $row['mes'],
                'cantidad_notas' => $total,
                'promedio_mes' => $promedio_mes,
                'total_ad' => $row['total_ad'],
                'total_a' => $row['total_a'],
                'total_b' => $row['total_b'],
                'total_c' => $row['total_c']
            ];
        }

        $stmt->close();

        // Si no hay datos, rellenar con meses vacíos
        if (empty($datos)) {
            for ($i = $meses - 1; $i >= 0; $i--) {
                $fecha = date('Y-m', strtotime("-$i months"));
                $datos[] = [
                    'mes' => $fecha,
                    'cantidad_notas' => 0,
                    'promedio_mes' => 0,
                    'total_ad' => 0,
                    'total_a' => 0,
                    'total_b' => 0,
                    'total_c' => 0
                ];
            }
        }

        return $datos;
    }

    /**
     * Método alternativo: Obtiene distribución de notas por mes (sin promedio simulado)
     * Para usar en gráficos de barras apiladas
     */
    public function obtenerDistribucionMensual($dniDocente, $meses = 6)
    {
        $datos = [];

        $sql = "SELECT 
                DATE_FORMAT(n.fecha_registro, '%Y-%m') as mes,
                n.valor_nota,
                COUNT(*) as cantidad
            FROM notas n
            JOIN docente_cursos dc ON n.id_curso = dc.id_curso
            JOIN alumno_matriculas am ON n.dni_alumno = am.dni_alumno 
                AND am.id_asignacion_docente = dc.id_asignacion_docente
            WHERE dc.dni_docente = ? 
                AND dc.año_academico = YEAR(CURDATE()) 
                AND dc.activo = 1
                AND n.fecha_registro >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
            GROUP BY DATE_FORMAT(n.fecha_registro, '%Y-%m'), n.valor_nota
            ORDER BY mes ASC, FIELD(n.valor_nota, 'AD', 'A', 'B', 'C')";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare obtenerDistribucionMensual: " . $this->conn->error);
            return [];
        }

        $stmt->bind_param("si", $dniDocente, $meses);
        $stmt->execute();
        $result = $stmt->get_result();

        $meses_datos = [];
        while ($row = $result->fetch_assoc()) {
            $mes = $row['mes'];
            if (!isset($meses_datos[$mes])) {
                $meses_datos[$mes] = [
                    'mes' => $mes,
                    'AD' => 0,
                    'A' => 0,
                    'B' => 0,
                    'C' => 0,
                    'total' => 0
                ];
            }
            $meses_datos[$mes][$row['valor_nota']] = (int) $row['cantidad'];
            $meses_datos[$mes]['total'] += (int) $row['cantidad'];
        }

        $stmt->close();

        return array_values($meses_datos);
    }
    public function calcularPromedioPorCurso($dniAlumno, $idCurso)
    {
        // Equivalencias numéricas
        $equivalencias = [
            'AD' => 18,
            'A' => 15,
            'B' => 12,
            'C' => 10
        ];

        $sql = "SELECT valor_nota FROM notas 
            WHERE dni_alumno = ? AND id_curso = ?";

        $stmt = $this->conn->prepare($sql);

        if (!$stmt) {
            error_log("Error en prepare calcularPromedioPorCurso: " . $this->conn->error);
            return 0;
        }

        $stmt->bind_param("si", $dniAlumno, $idCurso);
        $stmt->execute();
        $result = $stmt->get_result();

        $suma = 0;
        $cantidad = 0;

        while ($row = $result->fetch_assoc()) {
            $nota = strtoupper(trim($row['valor_nota']));
            if (isset($equivalencias[$nota])) {
                $suma += $equivalencias[$nota];
                $cantidad++;
            }
        }

        $stmt->close();

        return $cantidad > 0 ? round($suma / $cantidad, 2) : 0;
    }
}
?>