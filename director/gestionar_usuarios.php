<?php
require_once '../utilidades/SessionManager.php';
require_once '../controllers/GestionUsuariosController.php';

// Manejar el logout directo
if (isset($_GET['logout']) && $_GET['logout'] == '1') {
    require_once '../utilidades/conexion.php';

    if (isset($_SESSION['token_sesion'])) {
        $token = $_SESSION['token_sesion'];
        $stmt = $conn->prepare("UPDATE sesiones SET activa = 0, fecha_cierre = NOW() WHERE token_sesion = ?");
        if ($stmt) {
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $stmt->close();
        }
    }

    session_unset();
    session_destroy();
    header("Location: ../index.php");
    exit();
}

// Verificar acceso a la página
$sessionManager = verificarAccesoPagina();
$usuario = obtenerUsuarioLogueado();

// Verificar que sea director
if ($usuario['rol'] !== 'director') {
    header("Location: dashboard_" . $usuario['rol'] . ".php");
    exit();
}

// Instanciar el controlador
$gestionController = new GestionUsuariosController();

// ... (código anterior se mantiene igual hasta la sección de procesamiento POST)

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Verificar si es una petición AJAX
    $esAjax = !empty($_POST['ajax']) && $_POST['ajax'] === 'true';

    switch ($action) {
        case 'crear_usuario':
            $resultado = $gestionController->crearUsuario($_POST);
            $_SESSION['mensaje'] = $resultado['mensaje'];
            $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';
            break;

        case 'editar_usuario':
            $resultado = $gestionController->actualizarUsuario($_POST['dni'], $_POST);
            $_SESSION['mensaje'] = $resultado['mensaje'];
            $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';
            break;

        case 'eliminar_usuario':
            $confirmar = isset($_POST['confirmar_quitar_asignacion']) && $_POST['confirmar_quitar_asignacion'] === 'si';
            $resultado = $gestionController->eliminarUsuario($_POST['dni'], $confirmar);

            if (isset($resultado['requiere_confirmacion']) && $resultado['requiere_confirmacion']) {
                $_SESSION['confirmar_eliminacion'] = $resultado['datos_confirmacion'];
                $_SESSION['mensaje'] = "El tutor tiene " . $resultado['datos_confirmacion']['total_alumnos'] . " alumno(s) asignado(s). ¿Desea eliminar y quitar la asignación?";
                $_SESSION['tipo_mensaje'] = 'warning';
            } else {
                $_SESSION['mensaje'] = $resultado['mensaje'];
                $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';
                unset($_SESSION['confirmar_eliminacion']);
            }
            break;

        case 'crear_alumno':
            // Validar y limpiar el tutor_dni antes de enviar
            if (empty($_POST['tutor_dni']) || trim($_POST['tutor_dni']) === '') {
                $_POST['tutor_dni'] = null;
            }

            $resultado = $gestionController->crearAlumno($_POST);
            $_SESSION['mensaje'] = $resultado['mensaje'];
            $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';
            break;

        case 'editar_alumno':
            $resultado = $gestionController->actualizarAlumno($_POST['dni_original'], $_POST);
            $_SESSION['mensaje'] = $resultado['mensaje'];
            $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';
            break;

        case 'eliminar_alumno':
            $resultado = $gestionController->eliminarAlumno($_POST['dni']);
            $_SESSION['mensaje'] = $resultado['mensaje'];
            $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';
            break;

        case 'buscar_tutor':
            // IMPORTANTE: Para peticiones AJAX, devolver JSON y salir
            $resultado = $gestionController->buscarTutor($_POST['dni_tutor']);

            if ($esAjax) {
                header('Content-Type: application/json');
                echo json_encode($resultado);
                exit(); // Crucial: salir aquí para no redirigir
            }
            break;
    }

    // Solo redirigir si NO es una petición AJAX
    if (!$esAjax) {
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Función auxiliar para obtener nombre completo
function obtenerNombreCompleto($usuario)
{
    $nombre = '';
    if (isset($usuario['nombre']) && isset($usuario['apellido'])) {
        $nombre = trim($usuario['nombre'] . ' ' . $usuario['apellido']);
    } elseif (isset($usuario['nombre'])) {
        $nombre = $usuario['nombre'];
    } elseif (isset($usuario['dni'])) {
        $nombre = 'Usuario: ' . $usuario['dni'];
    } else {
        $nombre = 'Usuario';
    }
    return $nombre;
}

// Obtener datos para la vista
$resultadoStats = $gestionController->obtenerEstadisticas();
$stats = $resultadoStats['exito'] ? $resultadoStats['estadisticas'] : [
    'total_usuarios' => 0,
    'total_alumnos' => 0,
    'total_docentes' => 0,
    'total_tutores' => 0
];

$resultadoUsuarios = $gestionController->obtenerUsuarios();
$usuarios = $resultadoUsuarios['exito'] ? $resultadoUsuarios['usuarios'] : [];

$resultadoAlumnos = $gestionController->obtenerAlumnos();
$alumnos = $resultadoAlumnos['exito'] ? $resultadoAlumnos['alumnos'] : [];

$resultadoTutores = $gestionController->obtenerTutoresDisponibles();
$tutores_disponibles = $resultadoTutores['exito'] ? $resultadoTutores['tutores'] : [];
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Usuarios - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/dashboard_docente.css">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/gestionar_usuarios.css">
</head>

<body>
    <div class="container" id="mainContent">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-graduation-cap"></i> EduPanel</h2>
                <p>Panel de Director</p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard_director.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="solicitudes_director.php"><i class="fas fa-clipboard-check"></i> Solicitudes</a></li>
                <li><a href="gestionar_cursos.php"><i class="fas fa-book"></i> Cursos</a></li>
                <li><a href="gestionar_usuarios.php" class="active"><i class="fas fa-users"></i> Usuarios</a></li>
                <li><a href="gestionar_matriculas.php"><i class="fas fa-user-graduate"></i> Matrículas</a></li>
                <li><a href="configuracion.php"><i class="fas fa-cog"></i> Configuración</a></li>
                <li><a href="?logout=1" onclick="return confirm('¿Está seguro de que desea cerrar la sesión?')"><i
                            class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1><i class="fas fa-users"></i> Gestión de Usuarios y Alumnos</h1>
                <div class="user-info">
                    <span>Bienvenido, <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></span>
                    <div class="user-avatar"><?php echo strtoupper(substr(obtenerNombreCompleto($usuario), 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Mostrar mensajes -->
            <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-<?php echo $_SESSION['tipo_mensaje']; ?>">
                <i class="fas fa-<?php
                    echo $_SESSION['tipo_mensaje'] == 'success' ? 'check-circle' :
                        ($_SESSION['tipo_mensaje'] == 'warning' ? 'exclamation-triangle' : 'times-circle');
                    ?>"></i>
                <?php echo htmlspecialchars($_SESSION['mensaje']); ?>

                <?php if (isset($_SESSION['confirmar_eliminacion'])): ?>
                <div style="margin-top: 15px;">
                    <strong>Alumnos asignados:</strong>
                    <p><?php echo htmlspecialchars($_SESSION['confirmar_eliminacion']['nombres_alumnos']); ?></p>
                    <button class="btn btn-danger btn-sm" onclick="mostrarConfirmacionEliminar()">
                        <i class="fas fa-trash"></i> Confirmar eliminación
                    </button>
                </div>
                <?php endif; ?>
            </div>
            <?php
                if (!isset($_SESSION['confirmar_eliminacion'])) {
                    unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']);
                }
                ?>
            <?php endif; ?>

            <!-- Estadísticas -->
            <div class="stats-section">
                <h2><i class="fas fa-chart-pie"></i> Resumen</h2>
                <div class="stats-grid">
                    <div class="stat-card blue">
                        <div class="icon"><i class="fas fa-users"></i></div>
                        <h3><?php echo $stats['total_usuarios']; ?></h3>
                        <p>Total Usuarios</p>
                    </div>
                    <div class="stat-card green">
                        <div class="icon"><i class="fas fa-user-graduate"></i></div>
                        <h3><?php echo $stats['total_alumnos']; ?></h3>
                        <p>Total Alumnos</p>
                    </div>
                    <div class="stat-card orange">
                        <div class="icon"><i class="fas fa-chalkboard-teacher"></i></div>
                        <h3><?php echo $stats['total_docentes']; ?></h3>
                        <p>Total Docentes</p>
                    </div>
                    <div class="stat-card purple">
                        <div class="icon"><i class="fas fa-user-tie"></i></div>
                        <h3><?php echo $stats['total_tutores']; ?></h3>
                        <p>Total Tutores</p>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="tabs">
                <button class="tab active" onclick="openTab(event, 'usuarios')">
                    <i class="fas fa-users"></i> Gestionar Usuarios
                </button>
                <button class="tab" onclick="openTab(event, 'alumnos')">
                    <i class="fas fa-user-graduate"></i> Gestionar Alumnos
                </button>
            </div>

            <!-- Tab Content: Usuarios -->
            <div id="usuarios" class="tab-content active">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-user-plus"></i> Crear Nuevo Usuario</h3>
                    </div>
                    <div class="card-content">
                        <form method="POST">
                            <input type="hidden" name="action" value="crear_usuario">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="dni">DNI *</label>
                                    <input type="text" id="dni" name="dni" required maxlength="8" pattern="[0-9]{8}">
                                </div>
                                <div class="form-group">
                                    <label for="nombre">Nombre *</label>
                                    <input type="text" id="nombre" name="nombre" required maxlength="100">
                                </div>
                                <div class="form-group">
                                    <label for="apellido">Apellido *</label>
                                    <input type="text" id="apellido" name="apellido" required maxlength="100">
                                </div>
                                <div class="form-group">
                                    <label for="correo">Correo Electrónico *</label>
                                    <input type="email" id="correo" name="correo" required maxlength="255">
                                </div>
                                <div class="form-group">
                                    <label for="contraseña">Contraseña *</label>
                                    <input type="password" id="contraseña" name="contraseña" required minlength="6">
                                </div>
                                <div class="form-group">
                                    <label for="rol">Rol *</label>
                                    <select id="rol" name="rol" required>
                                        <option value="">Seleccionar rol</option>
                                        <option value="docente">Docente</option>
                                        <option value="tutor">Tutor</option>
                                    </select>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Crear Usuario
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Lista de Usuarios -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-list"></i> Lista de Usuarios</h3>
                    </div>
                    <div class="card-content">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>DNI</th>
                                        <th>Nombre</th>
                                        <th>Apellido</th>
                                        <th>Correo</th>
                                        <th>Rol</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($usuarios) > 0): ?>
                                    <?php foreach ($usuarios as $user): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($user['dni']); ?></td>
                                        <td><?php echo htmlspecialchars($user['nombre']); ?></td>
                                        <td><?php echo htmlspecialchars($user['apellido']); ?></td>
                                        <td><?php echo htmlspecialchars($user['correo']); ?></td>
                                        <td><?php echo ucfirst($user['rol']); ?></td>
                                        <td>
                                            <span
                                                class="status-badge status-<?php echo $user['activo'] ? 'activo' : 'inactivo'; ?>">
                                                <?php echo $user['activo'] ? 'Activo' : 'Inactivo'; ?>
                                            </span>
                                        </td>
                                        <td class="actions">
                                            <button class="btn btn-warning btn-sm"
                                                onclick='editarUsuario(<?php echo json_encode($user['dni']); ?>, <?php echo json_encode($user['nombre']); ?>, <?php echo json_encode($user['apellido']); ?>, <?php echo json_encode($user['correo']); ?>, <?php echo json_encode($user['activo']); ?>)'>
                                                <i class="fas fa-edit"></i> Editar
                                            </button>
                                            <form method="POST" style="display: inline;"
                                                onsubmit="return confirm('¿Está seguro de eliminar este usuario?')">
                                                <input type="hidden" name="action" value="eliminar_usuario">
                                                <input type="hidden" name="dni"
                                                    value="<?php echo htmlspecialchars($user['dni']); ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-trash"></i> Eliminar
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php else: ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; padding: 20px;">
                                            No hay usuarios registrados
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tab Content: Alumnos -->
            <div id="alumnos" class="tab-content">
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-user-graduate"></i> Crear Nuevo Alumno</h3>
                    </div>
                    <div class="card-content">
                        <form method="POST">
                            <input type="hidden" name="action" value="crear_alumno">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="dni_alumno">DNI *</label>
                                    <input type="text" id="dni_alumno" name="dni" required maxlength="8"
                                        placeholder="Ingresa un dni" pattern="[0-9]{8}">
                                </div>
                                <div class="form-group">
                                    <label for="nombres">Nombres *</label>
                                    <input type="text" id="nombres" name="nombres" required maxlength="100"
                                        placeholder="Ingresa un nombre">
                                </div>
                                <div class="form-group">
                                    <label for="apellidos">Apellidos *</label>
                                    <input type="text" id="apellidos" name="apellidos" required maxlength="100"
                                        placeholder="Ingresa un apellido">
                                </div>
                                <div class="form-group">
                                    <label for="grado">Grado *</label>
                                    <select id="grado" name="grado" required>
                                        <option value="">Seleccionar grado</option>
                                        <option value="1ro">1er Grado</option>
                                        <option value="2do">2do Grado</option>
                                        <option value="3er">3er Grado</option>
                                        <option value="4to">4to Grado</option>
                                        <option value="5to">5to Grado</option>
                                        <option value="6to">6to Grado</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="seccion">Sección *</label>
                                    <select id="seccion" name="seccion" required>
                                        <option value="">Seleccionar sección</option>
                                        <option value="A">A</option>
                                        <option value="B">B</option>
                                        <option value="C">C</option>
                                        <option value="D">D</option>
                                        <option value="E">E</option>
                                        <option value="F">F</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label for="buscar_tutor">Buscar Tutor (opcional)</label>
                                    <div class="tutor-search">
                                        <input type="text" id="buscar_tutor" placeholder="Ingrese DNI del tutor"
                                            maxlength="8" pattern="[0-9]{8}">
                                    </div>
                                    <div id="tutor-info" class="tutor-info"></div>
                                    <input type="hidden" id="tutor_dni" name="tutor_dni">
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Crear Alumno
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Lista de Alumnos -->
                <div class="card">
                    <div class="card-header">
                        <h3><i class="fas fa-list"></i> Lista de Alumnos</h3>
                    </div>
                    <div class="card-content">
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>DNI</th>
                                        <th>Nombres</th>
                                        <th>Apellidos</th>
                                        <th>Grado</th>
                                        <th>Sección</th>
                                        <th>Tutor</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($alumnos) > 0): ?>
                                    <?php foreach ($alumnos as $alumno): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($alumno['dni']); ?></td>
                                        <td><?php echo htmlspecialchars($alumno['nombres']); ?></td>
                                        <td><?php echo htmlspecialchars($alumno['apellidos']); ?></td>
                                        <td><?php echo htmlspecialchars($alumno['grado']); ?></td>
                                        <td><?php echo htmlspecialchars($alumno['seccion']); ?></td>
                                        <td>
                                            <?php if (!empty($alumno['tutor_nombre'])): ?>
                                            <?php echo htmlspecialchars($alumno['tutor_nombre'] . ' ' . $alumno['tutor_apellido']); ?>
                                            <?php else: ?>
                                            <span style="color: #666;">Sin tutor</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span
                                                class="status-badge status-<?php echo $alumno['activo'] ? 'activo' : 'inactivo'; ?>">
                                                <?php echo $alumno['activo'] ? 'Activo' : 'Inactivo'; ?>
                                            </span>
                                        </td>
                                        <td class="actions">
                                            <button class="btn btn-warning btn-sm"
                                                onclick='editarAlumno(<?php echo json_encode($alumno['dni']); ?>, <?php echo json_encode($alumno['nombres']); ?>, <?php echo json_encode($alumno['apellidos']); ?>, <?php echo json_encode($alumno['grado']); ?>, <?php echo json_encode($alumno['seccion']); ?>, <?php echo json_encode($alumno['tutor_dni']); ?>, <?php echo json_encode($alumno['activo']); ?>)'>
                                                <i class="fas fa-edit"></i> Editar
                                            </button>
                                            <form method="POST" style="display: inline;"
                                                onsubmit="return confirm('¿Está seguro de eliminar este alumno?')">
                                                <input type="hidden" name="action" value="eliminar_alumno">
                                                <input type="hidden" name="dni"
                                                    value="<?php echo htmlspecialchars($alumno['dni']); ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">
                                                    <i class="fas fa-trash"></i> Eliminar
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php else: ?>
                                    <tr>
                                        <td colspan="8" style="text-align: center; padding: 20px;">
                                            No hay alumnos registrados
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para editar usuario -->
    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editUserModal')">&times;</span>
            <h3><i class="fas fa-edit"></i> Editar Usuario</h3>
            <form method="POST">
                <input type="hidden" name="action" value="editar_usuario">
                <input type="hidden" id="edit_dni" name="dni">

                <div class="form-group">
                    <label for="edit_nombre">Nombre *</label>
                    <input type="text" id="edit_nombre" name="nombre" required maxlength="100">
                </div>

                <div class="form-group">
                    <label for="edit_apellido">Apellido *</label>
                    <input type="text" id="edit_apellido" name="apellido" required maxlength="100">
                </div>

                <div class="form-group">
                    <label for="edit_correo">Correo Electrónico *</label>
                    <input type="email" id="edit_correo" name="correo" required maxlength="255">
                </div>

                <div class="form-group">
                    <label for="edit_nueva_contraseña">Nueva Contraseña (dejar vacío para mantener actual)</label>
                    <input type="password" id="edit_nueva_contraseña" name="nueva_contraseña" minlength="6">
                </div>

                <div class="form-group">
                    <label for="edit_activo">Estado *</label>
                    <select id="edit_activo" name="activo" required>
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>

                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" class="btn btn-secondary"
                        onclick="closeModal('editUserModal')">Cancelar</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal para editar alumno -->
    <div id="editStudentModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('editStudentModal')">&times;</span>
            <h3><i class="fas fa-edit"></i> Editar Alumno</h3>
            <form method="POST">
                <input type="hidden" name="action" value="editar_alumno">
                <input type="hidden" id="edit_dni_original" name="dni_original">

                <div class="form-group">
                    <label for="edit_dni_alumno">DNI *</label>
                    <input type="text" id="edit_dni_alumno" name="dni" required maxlength="8" pattern="[0-9]{8}">
                </div>

                <div class="form-group">
                    <label for="edit_nombres">Nombres *</label>
                    <input type="text" id="edit_nombres" name="nombres" required maxlength="100">
                </div>

                <div class="form-group">
                    <label for="edit_apellidos">Apellidos *</label>
                    <input type="text" id="edit_apellidos" name="apellidos" required maxlength="100">
                </div>

                <div class="form-group">
                    <label for="edit_grado">Grado *</label>
                    <select id="edit_grado" name="grado" required>
                        <option value="">Seleccionar grado</option>
                        <option value="1er">1er Grado</option>
                        <option value="2do">2do Grado</option>
                        <option value="3er">3er Grado</option>
                        <option value="4to">4to Grado</option>
                        <option value="5to">5to Grado</option>
                        <option value="6to">6to Grado</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="edit_seccion">Sección *</label>
                    <select id="edit_seccion" name="seccion" required>
                        <option value="">Seleccionar sección</option>
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="C">C</option>
                        <option value="D">D</option>
                        <option value="E">E</option>
                        <opt></output>
                    </select>
                </div>

                <div class="form-group">
                    <label for="edit_tutor_dni">Tutor</label>
                    <select id="edit_tutor_dni" name="tutor_dni">
                        <option value="">Sin tutor</option>
                        <?php foreach ($tutores_disponibles as $tutor): ?>
                        <option value="<?php echo htmlspecialchars($tutor['dni']); ?>">
                            <?php echo htmlspecialchars($tutor['nombre'] . ' ' . $tutor['apellido'] . ' (' . $tutor['dni'] . ')'); ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="edit_activo_alumno">Estado *</label>
                    <select id="edit_activo_alumno" name="activo" required>
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>

                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" class="btn btn-secondary"
                        onclick="closeModal('editStudentModal')">Cancelar</button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-save"></i> Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal para confirmar eliminación con alumnos -->
    <div id="confirmDeleteModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('confirmDeleteModal')">&times;</span>
            <h3><i class="fas fa-exclamation-triangle"></i> Confirmar Eliminación</h3>
            <form method="POST">
                <input type="hidden" name="action" value="eliminar_usuario">
                <input type="hidden" id="confirm_dni" name="dni">
                <input type="hidden" name="confirmar_quitar_asignacion" value="si">

                <div style="margin: 20px 0;">
                    <p><strong>¿Está seguro de eliminar este tutor?</strong></p>
                    <p>El tutor tiene alumnos asignados. Al eliminarlo, se removerá la asignación de tutoría de estos
                        alumnos.</p>
                </div>

                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" class="btn btn-secondary"
                        onclick="closeModal('confirmDeleteModal')">Cancelar</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash"></i> Confirmar Eliminación
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    // Función para cambiar entre tabs
    function openTab(evt, tabName) {
        var i, tabcontent, tablinks;

        tabcontent = document.getElementsByClassName("tab-content");
        for (i = 0; i < tabcontent.length; i++) {
            tabcontent[i].classList.remove("active");
        }

        tablinks = document.getElementsByClassName("tab");
        for (i = 0; i < tablinks.length; i++) {
            tablinks[i].classList.remove("active");
        }

        document.getElementById(tabName).classList.add("active");
        evt.currentTarget.classList.add("active");
    }

    // Función para abrir modal
    function openModal(modalId) {
        document.getElementById(modalId).style.display = "block";
    }

    // Función para cerrar modal
    function closeModal(modalId) {
        document.getElementById(modalId).style.display = "none";
    }

    // Cerrar modal al hacer click fuera
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = "none";
        }
    }

    // Función para editar usuario
    function editarUsuario(dni, nombre, apellido, correo, activo) {
        document.getElementById('edit_dni').value = dni;
        document.getElementById('edit_nombre').value = nombre;
        document.getElementById('edit_apellido').value = apellido;
        document.getElementById('edit_correo').value = correo;
        document.getElementById('edit_activo').value = activo;
        openModal('editUserModal');
    }

    // Función para editar alumno
    function editarAlumno(dni, nombres, apellidos, grado, seccion, tutorDni, activo) {
        document.getElementById('edit_dni_original').value = dni;
        document.getElementById('edit_dni_alumno').value = dni;
        document.getElementById('edit_nombres').value = nombres;
        document.getElementById('edit_apellidos').value = apellidos;
        document.getElementById('edit_grado').value = grado;
        document.getElementById('edit_seccion').value = seccion;
        document.getElementById('edit_tutor_dni').value = tutorDni || '';
        document.getElementById('edit_activo_alumno').value = activo;
        openModal('editStudentModal');
    }

    // Función para buscar tutor - CORREGIDA
    async function buscarTutor() {
        const dniInput = document.getElementById('buscar_tutor');
        const dniTutor = dniInput.value.trim();
        const tutorInfo = document.getElementById('tutor-info');
        const tutorDniHidden = document.getElementById('tutor_dni');

        if (!dniTutor || dniTutor.length !== 8) {
            tutorInfo.innerHTML = '<p style="color: red; margin-top: 10px;">Ingrese un DNI válido de 8 dígitos</p>';
            tutorDniHidden.value = '';
            return;
        }

        // Mostrar indicador de carga
        tutorInfo.innerHTML = '<p style="margin-top: 10px;"><i class="fas fa-spinner fa-spin"></i> Buscando...</p>';

        try {
            const formData = new FormData();
            formData.append('ajax', 'true');
            formData.append('action', 'buscar_tutor');
            formData.append('dni_tutor', dniTutor);

            const response = await fetch(window.location.href, {
                method: 'POST',
                body: formData
            });

            if (!response.ok) {
                throw new Error('Error en la respuesta del servidor');
            }

            const data = await response.json();

            if (data.success) {
                tutorInfo.innerHTML = `
                        <div style="padding: 10px; background: #e8f5e9; border-left: 3px solid #4caf50; margin-top: 10px; border-radius: 4px;">
                            <p style="margin: 5px 0;"><strong>✓ Tutor encontrado:</strong></p>
                            <p style="margin: 5px 0;">${data.tutor.nombre} ${data.tutor.apellido}</p>
                            <p style="margin: 5px 0;"><small>DNI: ${data.tutor.dni} | Rol: ${data.tutor.rol}</small></p>
                        </div>
                    `;
                tutorDniHidden.value = dniTutor;
            } else {
                tutorInfo.innerHTML = `
                        <div style="padding: 10px; background: #ffebee; border-left: 3px solid #f44336; margin-top: 10px; border-radius: 4px;">
                            <p style="margin: 0; color: #c62828;">✗ ${data.message}</p>
                        </div>
                    `;
                tutorDniHidden.value = '';
            }
        } catch (error) {
            tutorInfo.innerHTML = `
                    <div style="padding: 10px; background: #ffebee; border-left: 3px solid #f44336; margin-top: 10px; border-radius: 4px;">
                        <p style="margin: 0; color: #c62828;">✗ Error al buscar el tutor. Por favor, intenta nuevamente.</p>
                    </div>
                `;
            tutorDniHidden.value = '';
            console.error('Error:', error);
        }
    }
    // Función para mostrar confirmación de eliminación
    function mostrarConfirmacionEliminar() {
        <?php if (isset($_SESSION['confirmar_eliminacion'])): ?>
        const dni = '<?php echo $_SESSION['confirmar_eliminacion']['dni']; ?>';
        document.getElementById('confirm_dni').value = dni;
        openModal('confirmDeleteModal');
        <?php endif; ?>
    }

    // Auto-mostrar modal si hay confirmación pendiente
    <?php if (isset($_SESSION['confirmar_eliminacion'])): ?>
    window.addEventListener('DOMContentLoaded', function() {
        setTimeout(function() {
            mostrarConfirmacionEliminar();
        }, 500);
    });
    <?php endif; ?>

    // Validación de formularios
    document.addEventListener('DOMContentLoaded', function() {
        // Validar DNI (solo números, 8 dígitos)
        const dniInputs = document.querySelectorAll('input[name="dni"], input[id^="dni"]');
        dniInputs.forEach(input => {
            input.addEventListener('input', function() {
                this.value = this.value.replace(/[^0-9]/g, '').slice(0, 8);
            });
        });

        // Auto-cerrar alertas después de 5 segundos
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });
    });

    // Prevenir envío múltiple de formularios
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
            }
        });
    });
    </script>
</body>

</html>