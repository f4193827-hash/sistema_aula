<?php
// controllers/ExportacionController.php - VERSIÓN CORREGIDA PARA NOTAS CUALITATIVAS
require_once __DIR__ . '/../models/NotaModel.php';
require_once __DIR__ . '/../models/AlumnoModel.php';
require_once __DIR__ . '/../models/CursoModel.php';

class ExportacionController
{
    private $notaModel;
    private $alumnoModel;
    private $cursoModel;

    // Equivalencias numéricas para ordenamiento y estadísticas
    private $equivalencias = [
        'AD' => 18,
        'A' => 15,
        'B' => 12,
        'C' => 10
    ];

    public function __construct()
    {
        $this->notaModel = new NotaModel();
        $this->alumnoModel = new AlumnoModel();
        $this->cursoModel = new CursoModel();
    }

    /**
     * Obtiene datos organizados para exportación
     */
    public function obtenerDatosExportacion($dniDocente, $filtros = [])
    {
        try {
            // Obtener notas con filtros
            $notas = $this->notaModel->obtenerPorDocente($dniDocente, $filtros);

            // Organizar datos por sección y estudiante
            $datosOrganizados = [];

            foreach ($notas as $nota) {
                $claveSeccion = $nota['grado'] . ' - ' . $nota['seccion'];
                $claveEstudiante = $nota['alumno_dni'];

                // Inicializar sección si no existe
                if (!isset($datosOrganizados[$claveSeccion])) {
                    $datosOrganizados[$claveSeccion] = [
                        'curso' => $nota['curso_nombre'],
                        'grado' => $nota['grado'],
                        'seccion' => $nota['seccion'],
                        'id_curso' => $nota['id_curso'],
                        'numero_sesiones' => $this->obtenerNumeroSesionesPorNota($nota),
                        'estudiantes' => []
                    ];
                }

                // Inicializar estudiante si no existe
                if (!isset($datosOrganizados[$claveSeccion]['estudiantes'][$claveEstudiante])) {
                    $datosOrganizados[$claveSeccion]['estudiantes'][$claveEstudiante] = [
                        'nombres' => $nota['nombres'],
                        'apellidos' => $nota['apellidos'],
                        'dni' => $nota['alumno_dni'],
                        'notas' => []
                    ];
                }

                // Agregar nota en la sesión correspondiente (mantener como letra)
                $datosOrganizados[$claveSeccion]['estudiantes'][$claveEstudiante]['notas'][$nota['numero_sesion']] = strtoupper($nota['valor_nota']);
            }

            return [
                'exito' => true,
                'datos' => $datosOrganizados,
                'total_secciones' => count($datosOrganizados)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerDatosExportacion: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener los datos para exportación',
                'datos' => []
            ];
        }
    }

    /**
     * Obtiene el número de sesiones por nota
     */
    private function obtenerNumeroSesionesPorNota($nota)
    {
        global $conn;

        $sql = "SELECT dc.numero_sesiones 
                FROM docente_cursos dc
                WHERE dc.id_curso = ? 
                    AND dc.grado = ? 
                    AND dc.seccion = ?
                    AND dc.año_academico = YEAR(CURDATE())
                    AND dc.activo = 1
                LIMIT 1";

        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            error_log("Error en prepare (obtenerNumeroSesionesPorNota): " . $conn->error);
            return 0;
        }

        $stmt->bind_param("iss", $nota['id_curso'], $nota['grado'], $nota['seccion']);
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
     * Calcula la nota predominante (moda) de un estudiante
     */
    public function calcularNotaPredominante($estudiante)
    {
        $frecuencias = [
            'AD' => 0,
            'A' => 0,
            'B' => 0,
            'C' => 0
        ];

        foreach ($estudiante['notas'] as $nota) {
            $notaUpper = strtoupper(trim($nota));
            if (isset($frecuencias[$notaUpper])) {
                $frecuencias[$notaUpper]++;
            }
        }

        // Encontrar la nota más frecuente
        arsort($frecuencias);
        $notaPredominante = array_key_first($frecuencias);

        return $frecuencias[$notaPredominante] > 0 ? $notaPredominante : '-';
    }

    /**
     * Calcula promedio numérico equivalente (para estadísticas)
     */
    public function calcularPromedioNumerico($estudiante)
    {
        $suma = 0;
        $cantidad = 0;

        foreach ($estudiante['notas'] as $nota) {
            $notaUpper = strtoupper(trim($nota));
            if (isset($this->equivalencias[$notaUpper])) {
                $suma += $this->equivalencias[$notaUpper];
                $cantidad++;
            }
        }

        return $cantidad > 0 ? round($suma / $cantidad, 2) : 0;
    }

    /**
     * Calcula estadísticas por sección
     */
    public function calcularEstadisticasSeccion($seccionData)
    {
        $totalEstudiantes = count($seccionData['estudiantes']);
        $sumaPromedios = 0;
        $estudiantesConNotas = 0;

        $distribucion = [
            'AD' => 0,
            'A' => 0,
            'B' => 0,
            'C' => 0
        ];

        foreach ($seccionData['estudiantes'] as $estudiante) {
            if (!empty($estudiante['notas'])) {
                $notaPredominante = $this->calcularNotaPredominante($estudiante);
                if ($notaPredominante !== '-') {
                    $distribucion[$notaPredominante]++;
                }

                $promedioNumerico = $this->calcularPromedioNumerico($estudiante);
                if ($promedioNumerico > 0) {
                    $sumaPromedios += $promedioNumerico;
                    $estudiantesConNotas++;
                }
            }
        }

        $promedioSeccion = $estudiantesConNotas > 0 ? round($sumaPromedios / $estudiantesConNotas, 2) : 0;

        return [
            'total_estudiantes' => $totalEstudiantes,
            'estudiantes_con_notas' => $estudiantesConNotas,
            'promedio_seccion' => $promedioSeccion,
            'distribucion' => $distribucion
        ];
    }

    /**
     * Obtiene la clase CSS según la nota (letra)
     */
    public function obtenerClaseNota($nota)
    {
        $notaUpper = strtoupper(trim($nota));

        switch ($notaUpper) {
            case 'AD':
                return 'nota-alta';
            case 'A':
                return 'nota-media-alta';
            case 'B':
                return 'nota-media';
            case 'C':
                return 'nota-baja';
            default:
                return '';
        }
    }

    /**
     * Obtiene color según la nota
     */
    public function obtenerColorNota($nota)
    {
        $notaUpper = strtoupper(trim($nota));

        switch ($notaUpper) {
            case 'AD':
                return '#C6EFCE'; // Verde claro
            case 'A':
                return '#D4EDDA'; // Verde suave
            case 'B':
                return '#FFF3CD'; // Amarillo
            case 'C':
                return '#F8D7DA'; // Rojo claro
            default:
                return '#FFFFFF';
        }
    }

    /**
     * Genera el nombre del archivo de exportación
     */
    public function generarNombreArchivo($usuario, $extension = 'xls')
    {
        $nombreCompleto = $this->obtenerNombreCompleto($usuario);
        $fechaActual = date('Y-m-d_H-i-s');
        return "Notas_{$nombreCompleto}_{$fechaActual}.{$extension}";
    }

    /**
     * Obtiene el nombre completo del usuario
     */
    private function obtenerNombreCompleto($usuario)
    {
        if (isset($usuario['nombre']) && isset($usuario['apellido'])) {
            return trim($usuario['nombre'] . ' ' . $usuario['apellido']);
        } elseif (isset($usuario['nombre'])) {
            return $usuario['nombre'];
        }
        return 'Docente';
    }

    /**
     * Valida que se solicite exportación
     */
    public function validarSolicitudExportacion()
    {
        if (!isset($_GET['export'])) {
            return [
                'valido' => false,
                'tipo' => null
            ];
        }

        $tipo = $_GET['export'];

        if (!in_array($tipo, ['excel', 'pdf'])) {
            return [
                'valido' => false,
                'tipo' => null
            ];
        }

        return [
            'valido' => true,
            'tipo' => $tipo
        ];
    }

    /**
     * Exporta a Excel (formato HTML interpretado como Excel)
     */
    public function exportarExcel($dniDocente, $usuario, $filtros = [])
    {
        try {
            // Obtener datos organizados
            $resultado = $this->obtenerDatosExportacion($dniDocente, $filtros);

            if (!$resultado['exito']) {
                return [
                    'exito' => false,
                    'mensaje' => $resultado['mensaje']
                ];
            }

            return [
                'exito' => true,
                'datos' => $resultado['datos'],
                'nombre_archivo' => $this->generarNombreArchivo($usuario, 'xls'),
                'año_academico' => $filtros['año'] ?? date('Y')
            ];

        } catch (Exception $e) {
            error_log("Error en exportarExcel: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al exportar a Excel'
            ];
        }
    }

    /**
     * Exporta a PDF
     */
    public function exportarPDF($dniDocente, $usuario, $filtros = [])
    {
        try {
            $resultado = $this->obtenerDatosExportacion($dniDocente, $filtros);

            if (!$resultado['exito']) {
                return [
                    'exito' => false,
                    'mensaje' => $resultado['mensaje']
                ];
            }

            return [
                'exito' => true,
                'datos' => $resultado['datos'],
                'nombre_archivo' => $this->generarNombreArchivo($usuario, 'pdf'),
                'año_academico' => $filtros['año'] ?? date('Y')
            ];

        } catch (Exception $e) {
            error_log("Error en exportarPDF: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al exportar a PDF'
            ];
        }
    }
}