<?php
// controllers/AlumnoController.php
require_once __DIR__ . '/../models/AlumnoModel.php';
require_once __DIR__ . '/../models/NotaModel.php';
require_once __DIR__ . '/../models/CursoModel.php';

class AlumnoController
{
    private $alumnoModel;
    private $notaModel;
    private $cursoModel;

    public function __construct()
    {
        $this->alumnoModel = new AlumnoModel();
        $this->notaModel = new NotaModel();
        $this->cursoModel = new CursoModel();
    }

    /**
     * Obtiene los alumnos de un docente con filtros
     */
    public function obtenerAlumnosDocente($dniDocente, $filtros = [])
    {
        try {
            $alumnos = $this->alumnoModel->obtenerPorDocente($dniDocente, $filtros);

            // Organizar alumnos para evitar duplicados
            $alumnosOrganizados = [];

            foreach ($alumnos as $alumno) {
                $dni = $alumno['dni'];

                if (!isset($alumnosOrganizados[$dni])) {
                    $alumnosOrganizados[$dni] = [
                        'dni' => $alumno['dni'],
                        'nombres' => $alumno['nombres'],
                        'apellidos' => $alumno['apellidos'],
                        'grado' => $alumno['alumno_grado'],
                        'seccion' => $alumno['alumno_seccion'],
                        'tutor_dni' => $alumno['tutor_dni'],
                        'cursos' => [],
                        'tutor' => null
                    ];

                    // Agregar información del tutor
                    if (!empty($alumno['tutor_nombres']) && !empty($alumno['tutor_apellidos'])) {
                        $alumnosOrganizados[$dni]['tutor'] = [
                            'dni' => $alumno['tutor_dni'],
                            'nombres' => $alumno['tutor_nombres'],
                            'apellidos' => $alumno['tutor_apellidos'],
                            'email' => $alumno['tutor_email']
                        ];
                    }
                }

                // Agregar curso si no existe
                $cursoExiste = false;
                foreach ($alumnosOrganizados[$dni]['cursos'] as $cursoExistente) {
                    if ($cursoExistente['id_curso'] == $alumno['id_curso']) {
                        $cursoExiste = true;
                        break;
                    }
                }

                if (!$cursoExiste) {
                    $alumnosOrganizados[$dni]['cursos'][] = [
                        'id_curso' => $alumno['id_curso'],
                        'nombre' => $alumno['curso'],
                        'grado' => $alumno['docente_grado'],
                        'seccion' => $alumno['docente_seccion']
                    ];
                }
            }

            return [
                'exito' => true,
                'alumnos' => $alumnosOrganizados,
                'total' => count($alumnosOrganizados)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerAlumnosDocente: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener los alumnos',
                'alumnos' => []
            ];
        }
    }

    /**
     * Obtiene información completa de un alumno
     */
    public function obtenerDetalleAlumno($dniAlumno, $dniDocente = null)
    {
        try {
            $alumno = $this->alumnoModel->obtenerPorDni($dniAlumno);

            if (!$alumno) {
                return [
                    'exito' => false,
                    'mensaje' => 'Alumno no encontrado'
                ];
            }

            $cursos = $this->alumnoModel->obtenerCursos($dniAlumno);

            // Cambiar de promedio a nivel predominante
            $nivelPredominante = $this->alumnoModel->calcularNivelPredominante($dniAlumno, $dniDocente);

            // CORRECCIÓN: contarNotas() solo acepta 1 parámetro
            $totalNotas = $this->alumnoModel->contarNotas($dniAlumno);

            foreach ($cursos as &$curso) {
                $notas = $this->notaModel->obtenerNotasPorCurso($dniAlumno, $curso['id_curso']);
                $curso['notas'] = $notas;
                $curso['total_notas'] = count($notas);
                $curso['nivel_predominante'] = $this->notaModel->calcularModaPorCurso($dniAlumno, $curso['id_curso']);
            }

            return [
                'exito' => true,
                'alumno' => $alumno,
                'cursos' => $cursos,
                'nivel_predominante' => $nivelPredominante,
                'total_notas' => $totalNotas
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerDetalleAlumno: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener los detalles del alumno'
            ];
        }
    }


    /**
     * Obtiene alumnos de un tutor
     */
    public function obtenerAlumnosTutor($dniTutor)
    {
        try {
            $alumnos = $this->alumnoModel->obtenerPorTutor($dniTutor);

            // Enriquecer datos
            foreach ($alumnos as &$alumno) {
                $alumno['cursos'] = $this->alumnoModel->obtenerCursos($alumno['dni']);
                $alumno['promedio_general'] = $this->alumnoModel->calcularNivelPredominante($alumno['dni']);
                $alumno['total_notas'] = $this->alumnoModel->contarNotas($alumno['dni']);
            }

            return [
                'exito' => true,
                'alumnos' => $alumnos,
                'total' => count($alumnos)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerAlumnosTutor: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener los alumnos',
                'alumnos' => []
            ];
        }
    }

    /**
     * Obtiene estadísticas de un alumno por curso
     */
    public function obtenerEstadisticasPorCurso($dniAlumno)
    {
        try {
            $cursos = $this->alumnoModel->obtenerCursos($dniAlumno);
            $estadisticas = [];

            foreach ($cursos as $curso) {
                $notas = $this->notaModel->obtenerNotasPorCurso($dniAlumno, $curso['id_curso']);

                $promedio = 0;
                $notaMaxima = 0;
                $notaMinima = 20;
                $totalNotas = count($notas);

                if ($totalNotas > 0) {
                    $sumaNotas = 0;
                    foreach ($notas as $nota) {
                        $sumaNotas += $nota['valor_nota'];
                        if ($nota['valor_nota'] > $notaMaxima) {
                            $notaMaxima = $nota['valor_nota'];
                        }
                        if ($nota['valor_nota'] < $notaMinima) {
                            $notaMinima = $nota['valor_nota'];
                        }
                    }
                    $promedio = round($sumaNotas / $totalNotas, 2);
                }

                $progreso = $curso['numero_sesiones'] > 0
                    ? round(($totalNotas / $curso['numero_sesiones']) * 100, 1)
                    : 0;

                $estadisticas[] = [
                    'curso' => $curso['nombre'],
                    'id_curso' => $curso['id_curso'],
                    'promedio' => $promedio,
                    'total_notas' => $totalNotas,
                    'total_sesiones' => $curso['numero_sesiones'],
                    'progreso' => $progreso,
                    'nota_maxima' => $notaMaxima,
                    'nota_minima' => $totalNotas > 0 ? $notaMinima : 0,
                    'estado' => $promedio >= 11 ? 'Aprobado' : 'Desaprobado'
                ];
            }

            return [
                'exito' => true,
                'estadisticas' => $estadisticas
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerEstadisticasPorCurso: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener las estadísticas',
                'estadisticas' => []
            ];
        }
    }

    /**
     * Crear nuevo alumno
     */
    public function crearAlumno($datos)
    {
        try {
            // Validaciones
            if (empty($datos['dni']) || empty($datos['nombres']) || empty($datos['apellidos'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'Todos los campos obligatorios deben estar completos'
                ];
            }

            // Verificar si ya existe
            $alumnoExistente = $this->alumnoModel->obtenerPorDni($datos['dni']);
            if ($alumnoExistente) {
                return [
                    'exito' => false,
                    'mensaje' => 'Ya existe un alumno con este DNI'
                ];
            }

            $resultado = $this->alumnoModel->crear($datos);

            if ($resultado) {
                return [
                    'exito' => true,
                    'mensaje' => 'Alumno creado exitosamente'
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al crear el alumno'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en crearAlumno: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al crear el alumno: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Actualizar alumno
     */
    public function actualizarAlumno($dni, $datos)
    {
        try {
            // Verificar que el alumno existe
            $alumno = $this->alumnoModel->obtenerPorDni($dni);
            if (!$alumno) {
                return [
                    'exito' => false,
                    'mensaje' => 'Alumno no encontrado'
                ];
            }

            $resultado = $this->alumnoModel->actualizar($dni, $datos);

            if ($resultado) {
                return [
                    'exito' => true,
                    'mensaje' => 'Alumno actualizado exitosamente'
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al actualizar el alumno'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en actualizarAlumno: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al actualizar el alumno: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Desactivar alumno
     */
    public function desactivarAlumno($dni)
    {
        try {
            $resultado = $this->alumnoModel->desactivar($dni);

            if ($resultado) {
                return [
                    'exito' => true,
                    'mensaje' => 'Alumno desactivado exitosamente'
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al desactivar el alumno'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en desactivarAlumno: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al desactivar el alumno: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene grados y secciones para filtros
     */
    public function obtenerGradosSecciones($dniDocente)
    {
        try {
            return [
                'exito' => true,
                'grados_secciones' => $this->alumnoModel->obtenerGradosSeccionesPorDocente($dniDocente)
            ];
        } catch (Exception $e) {
            error_log("Error en obtenerGradosSecciones: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener grados y secciones'
            ];
        }
    }
}