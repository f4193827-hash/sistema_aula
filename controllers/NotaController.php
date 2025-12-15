<?php
// controllers/NotaController.php - VERSIÓN CUALITATIVA MINEDU
require_once __DIR__ . '/../models/NotaModel.php';
require_once __DIR__ . '/../models/CursoModel.php';

class NotaController
{
    private $notaModel;
    private $cursoModel;

    public function __construct()
    {
        $this->notaModel = new NotaModel();
        $this->cursoModel = new CursoModel();
    }

    /**
     * Registra notas para una sesión completa
     * ADAPTADO PARA NOTAS CUALITATIVAS (AD, A, B, C)
     */
    public function registrarNotasSesion($dniDocente, $idCurso, $numeroSesion, $notas)
    {
        try {
            // Validar que el docente tenga acceso al curso
            if (!$this->validarAccesoDocente($dniDocente, $idCurso)) {
                return [
                    'exito' => false,
                    'mensaje' => 'No tienes permisos para registrar notas en este curso'
                ];
            }

            // Filtrar notas vacías y validar formato
            $notasValidas = [];
            $notasInvalidas = [];

            foreach ($notas as $dniAlumno => $notaLetra) {
                // Si la nota está vacía, omitir
                if (empty($notaLetra)) {
                    continue;
                }

                // Normalizar a mayúsculas
                $notaLetra = strtoupper(trim($notaLetra));

                // Validar que sea una nota válida (AD, A, B, C)
                if (!$this->notaModel->validarNotaLetra($notaLetra)) {
                    $notasInvalidas[] = $dniAlumno;
                    error_log("Nota inválida para alumno {$dniAlumno}: {$notaLetra}");
                    continue;
                }

                // Verificar que el alumno no tenga ya nota en esta sesión
                if ($this->notaModel->existeNota($dniAlumno, $idCurso, $numeroSesion)) {
                    continue;
                }

                $notasValidas[$dniAlumno] = $notaLetra;
            }

            // Si no hay notas válidas, retornar error
            if (empty($notasValidas)) {
                return [
                    'exito' => false,
                    'mensaje' => 'No hay calificaciones válidas para registrar. ' .
                        (count($notasInvalidas) > 0 ? 'Se detectaron ' . count($notasInvalidas) . ' notas inválidas.' : '')
                ];
            }

            // Registrar notas masivamente
            $resultado = $this->notaModel->registrarMasivo($notasValidas, $idCurso, $numeroSesion);

            if ($resultado['registradas'] > 0) {
                $mensaje = "✓ Se registraron {$resultado['registradas']} calificación(es) exitosamente.";

                if ($resultado['errores'] > 0) {
                    $mensaje .= " ({$resultado['errores']} no se pudieron registrar)";
                }

                if (count($notasInvalidas) > 0) {
                    $mensaje .= " Se omitieron " . count($notasInvalidas) . " calificaciones inválidas.";
                }

                return [
                    'exito' => true,
                    'mensaje' => $mensaje,
                    'registradas' => $resultado['registradas'],
                    'errores' => $resultado['errores']
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'No se pudieron registrar las calificaciones. Por favor, intenta nuevamente.'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en registrarNotasSesion: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al registrar calificaciones: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene el estado de una sesión (cuántos alumnos tienen nota)
     */
    public function obtenerEstadoSesion($dniDocente, $idCurso, $numeroSesion, $filtros = [])
    {
        try {
            global $conn;

            // Construir condiciones WHERE para filtros
            $where_conditions = ["dc.dni_docente = ?", "dc.id_curso = ?", "dc.año_academico = YEAR(CURDATE())", "dc.activo = 1"];
            $params = [$dniDocente, $idCurso];
            $param_types = "si";

            if (!empty($filtros['grado'])) {
                $where_conditions[] = "a.grado = ?";
                $params[] = $filtros['grado'];
                $param_types .= "s";
            }

            if (!empty($filtros['seccion'])) {
                $where_conditions[] = "a.seccion = ?";
                $params[] = $filtros['seccion'];
                $param_types .= "s";
            }

            // Total de alumnos
            $sql_total = "SELECT COUNT(DISTINCT a.dni) as total
                         FROM alumnos a
                         JOIN alumno_matriculas am ON a.dni = am.dni_alumno
                         JOIN docente_cursos dc ON am.id_asignacion_docente = dc.id_asignacion_docente
                         WHERE " . implode(" AND ", $where_conditions);

            $stmt = $conn->prepare($sql_total);
            $stmt->bind_param($param_types, ...$params);
            $stmt->execute();
            $total_alumnos = $stmt->get_result()->fetch_assoc()['total'];
            $stmt->close();

            // Alumnos con nota en esta sesión
            $sql_con_nota = "SELECT COUNT(DISTINCT n.dni_alumno) as total
                            FROM notas n
                            JOIN alumnos a ON n.dni_alumno = a.dni
                            JOIN alumno_matriculas am ON a.dni = am.dni_alumno
                            JOIN docente_cursos dc ON am.id_asignacion_docente = dc.id_asignacion_docente
                            WHERE " . implode(" AND ", $where_conditions) . "
                            AND n.id_curso = ? 
                            AND n.numero_sesion = ?";

            $stmt = $conn->prepare($sql_con_nota);
            $params_con_nota = array_merge($params, [$idCurso, $numeroSesion]);
            $param_types_con_nota = $param_types . "ii";
            $stmt->bind_param($param_types_con_nota, ...$params_con_nota);
            $stmt->execute();
            $alumnos_con_nota = $stmt->get_result()->fetch_assoc()['total'];
            $stmt->close();

            return [
                'total_alumnos' => $total_alumnos,
                'alumnos_con_nota' => $alumnos_con_nota,
                'alumnos_sin_nota' => $total_alumnos - $alumnos_con_nota,
                'porcentaje_completado' => $total_alumnos > 0 ? round(($alumnos_con_nota / $total_alumnos) * 100, 1) : 0
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerEstadoSesion: " . $e->getMessage());
            return [
                'total_alumnos' => 0,
                'alumnos_con_nota' => 0,
                'alumnos_sin_nota' => 0,
                'porcentaje_completado' => 0
            ];
        }
    }

    /**
     * Obtiene las notas existentes para una sesión específica
     * CORREGIDO: Usa valor_nota
     */
    public function obtenerNotasExistentesSesion($idCurso, $numeroSesion)
    {
        return $this->notaModel->obtenerNotasExistentes($idCurso, $numeroSesion);
    }

    /**
     * Valida que el docente tenga acceso al curso
     */
    private function validarAccesoDocente($dniDocente, $idCurso)
    {
        global $conn;

        $sql = "SELECT COUNT(*) as count FROM docente_cursos 
                WHERE dni_docente = ? 
                AND id_curso = ? 
                AND año_academico = YEAR(CURDATE()) 
                AND activo = 1";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $dniDocente, $idCurso);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $result['count'] > 0;
    }

    /**
     * Actualiza una nota existente (para solicitudes aprobadas)
     * CORREGIDO: Usa valor_nota
     */
    public function actualizarNota($idNota, $nuevaNotaLetra, $dniDirector = null)
    {
        try {
            // Normalizar nota
            $nuevaNotaLetra = strtoupper(trim($nuevaNotaLetra));

            // Validar formato
            if (!$this->notaModel->validarNotaLetra($nuevaNotaLetra)) {
                return [
                    'exito' => false,
                    'mensaje' => 'El nivel de logro proporcionado no es válido'
                ];
            }

            $resultado = $this->notaModel->actualizar($idNota, $nuevaNotaLetra);

            if ($resultado) {
                return [
                    'exito' => true,
                    'mensaje' => 'Calificación actualizada exitosamente'
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'No se pudo actualizar la calificación'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en actualizarNota: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al actualizar la calificación: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Elimina una nota
     */
    public function eliminarNota($idNota, $dniDocente)
    {
        try {
            $resultado = $this->notaModel->eliminar($idNota, $dniDocente);

            if ($resultado) {
                return [
                    'exito' => true,
                    'mensaje' => 'Calificación eliminada exitosamente'
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'No se pudo eliminar la calificación. Verifica que no tenga solicitudes pendientes.'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en eliminarNota: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al eliminar la calificación: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtiene información detallada de una nota
     */
    public function obtenerDetalleNota($idNota)
    {
        try {
            $nota = $this->notaModel->obtenerPorId($idNota);

            if ($nota) {
                return [
                    'exito' => true,
                    'nota' => $nota
                ];
            } else {
                return [
                    'exito' => false,
                    'mensaje' => 'No se encontró la calificación'
                ];
            }

        } catch (Exception $e) {
            error_log("Error en obtenerDetalleNota: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener el detalle de la calificación'
            ];
        }
    }

    /**
     * Valida que una sesión esté dentro del rango permitido
     */
    public function validarNumeroSesion($dniDocente, $idCurso, $numeroSesion)
    {
        $numeroSesionesAsignadas = $this->cursoModel->obtenerNumeroSesiones($dniDocente, $idCurso);

        return $numeroSesion > 0 && $numeroSesion <= $numeroSesionesAsignadas;
    }

    /**
     * Obtiene las descripciones de las notas según MINEDU
     */
    public function obtenerDescripcionesNotas()
    {
        return [
            'AD' => [
                'nombre' => 'Logro Destacado',
                'descripcion' => 'El estudiante demuestra un nivel superior a lo esperado respecto a la competencia.',
                'color' => '#9b59b6',
                'icono' => 'fa-star'
            ],
            'A' => [
                'nombre' => 'Logro Esperado',
                'descripcion' => 'El estudiante demuestra el nivel esperado respecto a la competencia.',
                'color' => '#27ae60',
                'icono' => 'fa-check-circle'
            ],
            'B' => [
                'nombre' => 'En Proceso',
                'descripcion' => 'El estudiante está próximo o cerca al nivel esperado de la competencia.',
                'color' => '#f39c12',
                'icono' => 'fa-clock'
            ],
            'C' => [
                'nombre' => 'En Inicio',
                'descripcion' => 'El estudiante muestra un progreso mínimo en competencias según el nivel esperado.',
                'color' => '#3498db',
                'icono' => 'fa-seedling'
            ]
        ];
    }
}
?>