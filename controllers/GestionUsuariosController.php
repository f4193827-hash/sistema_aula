<?php
// controllers/GestionUsuariosController.php
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/AlumnoModel.php';
require_once __DIR__ . '/../utilidades/conexion.php';

class GestionUsuariosController
{
    private $usuarioModel;
    private $alumnoModel;

    public function __construct()
    {
        $this->usuarioModel = new Usuario();
        $this->alumnoModel = new AlumnoModel();
    }

    /**
     * Obtiene estadísticas generales
     */
    public function obtenerEstadisticas()
    {
        global $conn;

        try {
            $stats = [];

            // Total usuarios (excluyendo directores y administradores)
            $sql = "SELECT COUNT(*) as count FROM usuarios WHERE rol NOT IN ('director', 'administrador')";
            $result = $conn->query($sql);
            $stats['total_usuarios'] = $result->fetch_assoc()['count'];

            // Total alumnos activos
            $sql = "SELECT COUNT(*) as count FROM alumnos WHERE activo = 1";
            $result = $conn->query($sql);
            $stats['total_alumnos'] = $result->fetch_assoc()['count'];

            // Total docentes
            $sql = "SELECT COUNT(*) as count FROM usuarios WHERE rol = 'docente'";
            $result = $conn->query($sql);
            $stats['total_docentes'] = $result->fetch_assoc()['count'];

            // Total tutores con alumnos asignados
            $sql = "SELECT COUNT(DISTINCT tutor_dni) as count FROM alumnos WHERE activo = 1 AND tutor_dni IS NOT NULL";
            $result = $conn->query($sql);
            $stats['total_tutores'] = $result->fetch_assoc()['count'];

            return [
                'exito' => true,
                'estadisticas' => $stats
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerEstadisticas: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener estadísticas',
                'estadisticas' => []
            ];
        }
    }

    /**
     * Obtiene lista de usuarios (excluyendo directores y administradores)
     */
    public function obtenerUsuarios()
    {
        global $conn;

        try {
            $sql = "SELECT * FROM usuarios WHERE rol NOT IN ('director', 'administrador') ORDER BY created_at DESC";
            $result = $conn->query($sql);

            $usuarios = [];
            while ($row = $result->fetch_assoc()) {
                $usuarios[] = $row;
            }

            return [
                'exito' => true,
                'usuarios' => $usuarios,
                'total' => count($usuarios)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerUsuarios: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener usuarios',
                'usuarios' => []
            ];
        }
    }

    /**
     * Obtiene lista de alumnos con información de tutor
     */
    public function obtenerAlumnos()
    {
        global $conn;

        try {
            $sql = "SELECT a.*, u.nombre as tutor_nombre, u.apellido as tutor_apellido 
                    FROM alumnos a 
                    LEFT JOIN usuarios u ON a.tutor_dni = u.dni 
                    ORDER BY a.created_at DESC";
            $result = $conn->query($sql);

            $alumnos = [];
            while ($row = $result->fetch_assoc()) {
                $alumnos[] = $row;
            }

            return [
                'exito' => true,
                'alumnos' => $alumnos,
                'total' => count($alumnos)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerAlumnos: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener alumnos',
                'alumnos' => []
            ];
        }
    }

    /**
     * Obtiene tutores disponibles
     */
    public function obtenerTutoresDisponibles()
    {
        global $conn;

        try {
            $sql = "SELECT dni, nombre, apellido FROM usuarios WHERE rol IN ('tutor') ORDER BY nombre";
            $result = $conn->query($sql);

            $tutores = [];
            while ($row = $result->fetch_assoc()) {
                $tutores[] = $row;
            }

            return [
                'exito' => true,
                'tutores' => $tutores,
                'total' => count($tutores)
            ];

        } catch (Exception $e) {
            error_log("Error en obtenerTutoresDisponibles: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al obtener tutores',
                'tutores' => []
            ];
        }
    }

    /**
     * Crea un nuevo usuario
     */
    public function crearUsuario($datos)
    {
        global $conn;

        try {
            // Validaciones
            if (
                empty($datos['dni']) || empty($datos['nombre']) || empty($datos['apellido']) ||
                empty($datos['correo']) || empty($datos['contraseña']) || empty($datos['rol'])
            ) {
                return [
                    'exito' => false,
                    'mensaje' => 'Todos los campos son obligatorios'
                ];
            }

            // Verificar que el rol sea válido (solo docente o tutor)
            if (!in_array($datos['rol'], ['docente', 'tutor'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'Solo puedes crear usuarios con rol de docente o tutor'
                ];
            }

            // Verificar DNI único
            $stmt = $conn->prepare("SELECT dni FROM usuarios WHERE dni = ?");
            $stmt->bind_param("s", $datos['dni']);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'Ya existe un usuario con este DNI'
                ];
            }
            $stmt->close();

            // Verificar correo único
            $stmt = $conn->prepare("SELECT correo FROM usuarios WHERE correo = ?");
            $stmt->bind_param("s", $datos['correo']);
            $stmt->execute();
            if ($stmt->get_result()->num_rows > 0) {
                $stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'Ya existe un usuario con este correo electrónico'
                ];
            }
            $stmt->close();

            // Hashear contraseña
            $password_hash = password_hash($datos['contraseña'], PASSWORD_DEFAULT);

            // Insertar usuario
            $stmt = $conn->prepare("INSERT INTO usuarios (dni, nombre, apellido, correo, password, rol, activo, created_at) 
                                   VALUES (?, ?, ?, ?, ?, ?, 1, NOW())");
            $stmt->bind_param(
                "ssssss",
                $datos['dni'],
                $datos['nombre'],
                $datos['apellido'],
                $datos['correo'],
                $password_hash,
                $datos['rol']
            );

            if ($stmt->execute()) {
                $stmt->close();
                return [
                    'exito' => true,
                    'mensaje' => 'Usuario creado exitosamente'
                ];
            } else {
                $error = $stmt->error;
                $stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'Error al crear usuario: ' . $error
                ];
            }

        } catch (Exception $e) {
            error_log("Error en crearUsuario: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al crear usuario: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Actualiza un usuario existente
     */
    public function actualizarUsuario($dni, $datos)
    {
        global $conn;

        try {
            // Verificar que el usuario no sea director
            $stmt = $conn->prepare("SELECT rol FROM usuarios WHERE dni = ?");
            $stmt->bind_param("s", $dni);
            $stmt->execute();
            $result = $stmt->get_result();
            $usuario_actual = $result->fetch_assoc();
            $stmt->close();

            if (!$usuario_actual) {
                return [
                    'exito' => false,
                    'mensaje' => 'Usuario no encontrado'
                ];
            }

            if ($usuario_actual['rol'] === 'director') {
                return [
                    'exito' => false,
                    'mensaje' => 'No tienes permisos para editar usuarios con rol de director'
                ];
            }

            // Construir query
            $query = "UPDATE usuarios SET nombre = ?, apellido = ?, correo = ?, activo = ?";
            $params = [$datos['nombre'], $datos['apellido'], $datos['correo'], $datos['activo']];
            $types = "sssi";

            // Agregar contraseña si se proporciona
            if (!empty($datos['nueva_contraseña'])) {
                $password_hash = password_hash($datos['nueva_contraseña'], PASSWORD_DEFAULT);
                $query .= ", password = ?";
                $params[] = $password_hash;
                $types .= "s";
            }

            $query .= " WHERE dni = ?";
            $params[] = $dni;
            $types .= "s";

            $stmt = $conn->prepare($query);
            $stmt->bind_param($types, ...$params);

            if ($stmt->execute()) {
                $stmt->close();
                return [
                    'exito' => true,
                    'mensaje' => 'Usuario actualizado exitosamente'
                ];
            } else {
                $error = $stmt->error;
                $stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'Error al actualizar usuario: ' . $error
                ];
            }

        } catch (Exception $e) {
            error_log("Error en actualizarUsuario: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al actualizar usuario: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Elimina un usuario
     */
    public function eliminarUsuario($dni, $confirmar_quitar_asignacion = false)
    {
        global $conn;

        try {
            // Verificar que el usuario no sea director
            $stmt = $conn->prepare("SELECT rol, nombre, apellido FROM usuarios WHERE dni = ?");
            $stmt->bind_param("s", $dni);
            $stmt->execute();
            $result = $stmt->get_result();
            $usuario = $result->fetch_assoc();
            $stmt->close();

            if (!$usuario) {
                return [
                    'exito' => false,
                    'mensaje' => 'Usuario no encontrado'
                ];
            }

            if ($usuario['rol'] === 'director') {
                return [
                    'exito' => false,
                    'mensaje' => 'No tienes permisos para eliminar usuarios con rol de director'
                ];
            }

            // Verificar si tiene alumnos asignados
            if ($usuario['rol'] === 'tutor' || $usuario['rol'] === 'docente') {
                $stmt = $conn->prepare("SELECT COUNT(*) as total, GROUP_CONCAT(CONCAT(nombres, ' ', apellidos) SEPARATOR ', ') as nombres_alumnos 
                                       FROM alumnos WHERE tutor_dni = ? AND activo = 1");
                $stmt->bind_param("s", $dni);
                $stmt->execute();
                $result = $stmt->get_result();
                $alumnos_info = $result->fetch_assoc();
                $stmt->close();

                if ($alumnos_info['total'] > 0) {
                    if (!$confirmar_quitar_asignacion) {
                        return [
                            'exito' => false,
                            'mensaje' => 'El tutor tiene alumnos asignados',
                            'requiere_confirmacion' => true,
                            'datos_confirmacion' => [
                                'dni' => $dni,
                                'nombre' => $usuario['nombre'] . ' ' . $usuario['apellido'],
                                'total_alumnos' => $alumnos_info['total'],
                                'nombres_alumnos' => $alumnos_info['nombres_alumnos']
                            ]
                        ];
                    }

                    // Quitar asignación de alumnos
                    $stmt = $conn->prepare("UPDATE alumnos SET tutor_dni = NULL WHERE tutor_dni = ?");
                    $stmt->bind_param("s", $dni);
                    $stmt->execute();
                    $stmt->close();
                }
            }

            // Eliminar usuario
            $stmt = $conn->prepare("DELETE FROM usuarios WHERE dni = ?");
            $stmt->bind_param("s", $dni);

            if ($stmt->execute()) {
                $mensaje = 'Usuario eliminado exitosamente';
                if (isset($alumnos_info) && $alumnos_info['total'] > 0) {
                    $mensaje .= ". Se removió la asignación de " . $alumnos_info['total'] . " alumno(s)";
                }

                $stmt->close();
                return [
                    'exito' => true,
                    'mensaje' => $mensaje
                ];
            } else {
                $error = $stmt->error;
                $stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'Error al eliminar usuario: ' . $error
                ];
            }

        } catch (Exception $e) {
            error_log("Error en eliminarUsuario: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al eliminar usuario: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Crea un nuevo alumno
     */
    public function crearAlumno($datos)
    {
        try {
            // Validaciones
            if (
                empty($datos['dni']) || empty($datos['nombres']) || empty($datos['apellidos']) ||
                empty($datos['grado']) || empty($datos['seccion'])
            ) {
                return [
                    'exito' => false,
                    'mensaje' => 'Todos los campos obligatorios deben estar completos'
                ];
            }

            // Verificar DNI único
            $alumnoExistente = $this->alumnoModel->obtenerPorDni($datos['dni']);
            if ($alumnoExistente) {
                return [
                    'exito' => false,
                    'mensaje' => 'Ya existe un alumno con este DNI'
                ];
            }

            // Verificar que el tutor existe si se proporciona
            if (!empty($datos['tutor_dni'])) {
                $tutor = $this->usuarioModel->obtenerPorDni($datos['tutor_dni']);
                if (!$tutor || !in_array($tutor['rol'], ['tutor', 'docente'])) {
                    return [
                        'exito' => false,
                        'mensaje' => 'El DNI del tutor no es válido o no corresponde a un tutor/docente'
                    ];
                }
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
     * Actualiza un alumno existente
     */
    public function actualizarAlumno($dni_original, $datos)
    {
        try {
            // Verificar que el alumno existe
            $alumno = $this->alumnoModel->obtenerPorDni($dni_original);
            if (!$alumno) {
                return [
                    'exito' => false,
                    'mensaje' => 'Alumno no encontrado'
                ];
            }

            // Verificar que el tutor existe si se proporciona
            if (!empty($datos['tutor_dni'])) {
                $tutor = $this->usuarioModel->obtenerPorDni($datos['tutor_dni']);
                if (!$tutor || !in_array($tutor['rol'], ['tutor', 'docente'])) {
                    return [
                        'exito' => false,
                        'mensaje' => 'El DNI del tutor no es válido o no corresponde a un tutor/docente'
                    ];
                }
            }

            // Si se cambia el DNI, verificar que no exista
            if ($datos['dni'] !== $dni_original) {
                $alumnoExistente = $this->alumnoModel->obtenerPorDni($datos['dni']);
                if ($alumnoExistente) {
                    return [
                        'exito' => false,
                        'mensaje' => 'Ya existe un alumno con el nuevo DNI'
                    ];
                }
            }

            $resultado = $this->alumnoModel->actualizar($dni_original, $datos);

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
     * Elimina un alumno
     */
    public function eliminarAlumno($dni)
    {
        global $conn;

        try {
            $stmt = $conn->prepare("DELETE FROM alumnos WHERE dni = ?");
            $stmt->bind_param("s", $dni);

            if ($stmt->execute()) {
                $stmt->close();
                return [
                    'exito' => true,
                    'mensaje' => 'Alumno eliminado exitosamente'
                ];
            } else {
                $error = $stmt->error;
                $stmt->close();
                return [
                    'exito' => false,
                    'mensaje' => 'Error al eliminar alumno: ' . $error
                ];
            }

        } catch (Exception $e) {
            error_log("Error en eliminarAlumno: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al eliminar alumno: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Busca un tutor por DNI
     */
    public function buscarTutor($dni_tutor)
    {
        try {
            // Validar que el DNI no esté vacío
            if (empty($dni_tutor) || strlen(trim($dni_tutor)) !== 8) {
                return [
                    'success' => false,
                    'message' => 'DNI inválido. Debe tener 8 dígitos'
                ];
            }

            // Limpiar el DNI
            $dni_tutor = trim($dni_tutor);

            // Obtener el usuario por DNI
            $usuario = $this->usuarioModel->obtenerPorDni($dni_tutor);

            // Verificar que el usuario existe
            if (!$usuario) {
                return [
                    'success' => false,
                    'message' => 'No se encontró un usuario con el DNI: ' . $dni_tutor
                ];
            }

            // Verificar que el usuario esté activo
            if ($usuario['activo'] != 1) {
                return [
                    'success' => false,
                    'message' => 'El usuario con DNI ' . $dni_tutor . ' está inactivo'
                ];
            }

            // Verificar que tenga el rol correcto (tutor o docente)
            if (!in_array($usuario['rol'], ['tutor', 'docente'])) {
                return [
                    'success' => false,
                    'message' => 'El usuario con DNI ' . $dni_tutor . ' no es un tutor ni docente (Rol: ' . $usuario['rol'] . ')'
                ];
            }

            // Todo correcto, devolver el tutor
            return [
                'success' => true,
                'tutor' => [
                    'dni' => $usuario['dni'],
                    'nombre' => $usuario['nombre'],
                    'apellido' => $usuario['apellido'],
                    'correo' => $usuario['correo'],
                    'rol' => $usuario['rol']
                ]
            ];

        } catch (Exception $e) {
            error_log("Error en buscarTutor: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error al buscar el tutor. Intente nuevamente.'
            ];
        }
    }
}