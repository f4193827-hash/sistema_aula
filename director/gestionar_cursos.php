<?php
require_once '../utilidades/SessionManager.php';
require_once '../controllers/GestionCursosController.php';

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

// Instanciar el controlador
$cursosController = new GestionCursosController();

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['accion'])) {
        switch ($_POST['accion']) {
            case 'asignar_curso':
                $datos = [
                    'dni_docente' => $_POST['dni_docente'],
                    'id_curso' => $_POST['id_curso'],
                    'año_academico' => $_POST['año_academico'],
                    'numero_sesiones' => $_POST['numero_sesiones'],
                    'grado' => $_POST['grado'],
                    'seccion' => $_POST['seccion']
                ];
                
                $resultado = $cursosController->asignarCurso($datos);
                $_SESSION['mensaje'] = $resultado['mensaje'];
                $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';
                break;
                
            case 'desactivar_asignacion':
                $resultado = $cursosController->desactivarAsignacion($_POST['id_asignacion']);
                $_SESSION['mensaje'] = $resultado['mensaje'];
                $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';
                break;
                
            case 'activar_asignacion':
                $resultado = $cursosController->activarAsignacion($_POST['id_asignacion']);
                $_SESSION['mensaje'] = $resultado['mensaje'];
                $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';
                break;
            case 'crear_curso':
                $datos = [
                    'nombre' => $_POST['nombre_curso'],
                    'creditos'=> $_POST['creditos'],
                ];
                $resultado = $cursosController->crearCurso( $datos);
                $_SESSION['mensaje'] = $resultado['mensaje'];
                $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';
                break;
            case'editar_curso':
                $datos = [
                    'nombre' => $_POST['nombre_curso'],
                    'creditos' => $_POST['creditos'],
                ];
                $resultado = $cursosController->actualizarCurso($_POST['id_curso'], $datos);
                $_SESSION['mensaje'] = $resultado['mensaje'];
                $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';
                break;
            case 'desactivar_curso':
                $resultado = $cursosController->desactivarCurso($_POST['id_curso']);
                $_SESSION['mensaje'] = $resultado['mensaje'];
                $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';
                break;
            case 'activar_curso':
                $resultado = $cursosController->activarCurso( $_POST['id_curso']);
                $_SESSION['mensaje'] = $resultado['mensaje'];
                $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';
            }
        
        // Redirigir para evitar reenvío del formulario
        header('Location: gestionar_cursos.php');
        exit();
    }
}

// Función auxiliar para obtener nombre completo
function obtenerNombreCompleto($usuario) {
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

function obtenerTextoPanelPorRol($usuario) {
    if (!isset($usuario['rol']) || empty($usuario['rol'])) {
        return 'Panel de Usuario';
    }
    $rol = trim($usuario['rol']);
    $rolFormateado = ucfirst(strtolower($rol));
    return 'Panel de ' . $rolFormateado;
}

// Obtener estadísticas
$resultadoStats = $cursosController->obtenerEstadisticas();
$stats = $resultadoStats['exito'] ? $resultadoStats['estadisticas'] : [];

// Obtener filtros
$filtros = [
    'docente' => $_GET['filtro_docente'] ?? '',
    'curso' => $_GET['filtro_curso'] ?? '',
    'estado' => isset($_GET['filtro_estado']) ? $_GET['filtro_estado'] : '',
    'grado' => $_GET['filtro_grado'] ?? ''
];
// Obtener filtros para lista de cursos
$filtrosCursos = [
    'nombre' => $_GET['filtro_nombre_curso'] ?? '',
    'estado' => isset($_GET['filtro_estado_curso']) ? $_GET['filtro_estado_curso'] : ''
];

// Obtener todos los cursos con estadísticas
$resultadoListaCursos = $cursosController->obtenerTodosCursos($filtrosCursos);
$listaCursos = $resultadoListaCursos['exito'] ? $resultadoListaCursos['cursos'] : [];

// Obtener datos
$resultadoAsignaciones = $cursosController->obtenerAsignaciones($filtros);
$asignaciones = $resultadoAsignaciones['exito'] ? $resultadoAsignaciones['asignaciones'] : [];

$resultadoDocentes = $cursosController->obtenerDocentes();
$docentes = $resultadoDocentes['exito'] ? $resultadoDocentes['docentes'] : [];

$resultadoCursos = $cursosController->obtenerCursos();
$cursos = $resultadoCursos['exito'] ? $resultadoCursos['cursos'] : [];

$resultadoGrados = $cursosController->obtenerGrados();
$grados = $resultadoGrados['exito'] ? $resultadoGrados['grados'] : [];

$resultadoDistribucion = $cursosController->obtenerDistribucionPorGrados();
$distribucion_grados = $resultadoDistribucion['exito'] ? $resultadoDistribucion['distribucion'] : [];

$resultadoCursosPopulares = $cursosController->obtenerCursosPopulares(5);
$cursos_populares = $resultadoCursosPopulares['exito'] ? $resultadoCursosPopulares['cursos'] : [];
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Cursos - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/dashboard_docente.css">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/gestionar_cursos.css">
</head>

<body>
    <div class="container" id="mainContent">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-graduation-cap"></i> EduPanel</h2>
                <p><?php echo obtenerTextoPanelPorRol($usuario); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard_director.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="solicitudes_director.php"><i class="fas fa-clipboard-check"></i> Solicitudes</a></li>
                <li><a href="gestionar_cursos.php" class="active"><i class="fas fa-book"></i> Cursos</a></li>
                <li><a href="gestionar_usuarios.php"><i class="fas fa-users"></i> Usuarios</a></li>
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
                <h1><i class="fas fa-book"></i> Gestión de Cursos</h1>
                <div class="user-info">
                    <span>Bienvenido, <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></span>
                    <div class="user-avatar"><?php echo strtoupper(substr(obtenerNombreCompleto($usuario), 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Mostrar mensajes -->
            <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-<?php echo $_SESSION['tipo_mensaje']; ?>">
                <i
                    class="fas fa-<?php echo $_SESSION['tipo_mensaje'] == 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                <?php echo $_SESSION['mensaje']; ?>
            </div>
            <?php unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']); ?>
            <?php endif; ?>

            <!-- Estadísticas Principales -->
            <div class="stats-section">
                <h2><i class="fas fa-chart-pie"></i> Resumen de Cursos</h2>
                <div class="stats-grid">
                    <div class="stat-card blue">
                        <div class="icon"><i class="fas fa-book"></i></div>
                        <h3><?php echo $stats['total_cursos'] ?? 0; ?></h3>
                        <p>Total Cursos</p>
                        <small>Disponibles en el sistema</small>
                    </div>
                    <div class="stat-card green">
                        <div class="icon"><i class="fas fa-chalkboard-teacher"></i></div>
                        <h3><?php echo $stats['total_docentes'] ?? 0; ?></h3>
                        <p>Docentes Activos</p>
                        <small>Disponibles para asignar</small>
                    </div>
                    <div class="stat-card orange">
                        <div class="icon"><i class="fas fa-link"></i></div>
                        <h3><?php echo $stats['asignaciones_activas'] ?? 0; ?></h3>
                        <p>Asignaciones Activas</p>
                        <small><?php echo $stats['asignaciones_inactivas'] ?? 0; ?> inactivas</small>
                    </div>
                    <div class="stat-card purple">
                        <div class="icon"><i class="fas fa-percentage"></i></div>
                        <h3><?php echo ($stats['total_cursos'] ?? 0) > 0 ? round((($stats['asignaciones_activas'] ?? 0) / $stats['total_cursos']) * 100, 1) : 0; ?>%
                        </h3>
                        <p>Tasa de Asignación</p>
                        <small>Cursos con docentes</small>
                    </div>
                </div>
            </div>

            <!-- Distribución por Grados -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-layer-group"></i> Distribución de Asignaciones por Grado</h3>
                </div>
                <div class="card-content">
                    <div class="distribution-grid">
                        <?php foreach ($distribucion_grados as $grado): ?>
                        <div class="distribution-card">
                            <h4><?php echo htmlspecialchars($grado['grado']); ?></h4>
                            <div class="distribution-stats">
                                <div>
                                    <div style="font-size: 24px; font-weight: bold;"><?php echo $grado['cantidad']; ?>
                                    </div>
                                    <small>Total</small>
                                </div>
                                <div>
                                    <div style="font-size: 24px; font-weight: bold; color: #90EE90;">
                                        <?php echo $grado['activas']; ?></div>
                                    <small>Activas</small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Cursos Más Populares -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-trophy"></i> Cursos Más Asignados</h3>
                </div>
                <div class="card-content">
                    <div class="popular-courses">
                        <?php foreach ($cursos_populares as $curso): ?>
                        <div class="popular-course-item">
                            <div class="course-info">
                                <h5><?php echo htmlspecialchars($curso['nombre']); ?></h5>
                                <small><?php echo $curso['asignaciones_activas']; ?> activas de
                                    <?php echo $curso['total_asignaciones']; ?> totales</small>
                            </div>
                            <div class="course-stats">
                                <div class="course-count"><?php echo $curso['total_asignaciones']; ?></div>
                                <small>asignaciones</small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Filtros -->
            <div class="filter-section">
                <h3><i class="fas fa-filter"></i> Filtrar Asignaciones</h3>
                <form method="GET" action="">
                    <div class="filter-grid">
                        <div class="filter-group">
                            <label for="filtro_docente">Buscar Docente:</label>
                            <input type="text" id="filtro_docente" name="filtro_docente"
                                value="<?php echo htmlspecialchars($filtros['docente']); ?>"
                                placeholder="Nombre, apellido o DNI">
                        </div>
                        <div class="filter-group">
                            <label for="filtro_curso">Curso:</label>
                            <input type="text" id="filtro_curso" name="filtro_curso"
                                value="<?php echo htmlspecialchars($filtros['curso']); ?>"
                                placeholder="Nombre del curso">
                        </div>
                        <div class="filter-group">
                            <label for="filtro_grado">Grado:</label>
                            <select id="filtro_grado" name="filtro_grado">
                                <option value="">Todos los grados</option>
                                <?php foreach ($grados as $grado): ?>
                                <option value="<?php echo htmlspecialchars($grado['grado']); ?>"
                                    <?php echo $filtros['grado'] == $grado['grado'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($grado['grado']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="filtro_estado">Estado:</label>
                            <select id="filtro_estado" name="filtro_estado">
                                <option value="">Todos</option>
                                <option value="1" <?php echo $filtros['estado'] === '1' ? 'selected' : ''; ?>>Activos
                                </option>
                                <option value="0" <?php echo $filtros['estado'] === '0' ? 'selected' : ''; ?>>Inactivos
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filtrar
                        </button>
                        <a href="gestionar_cursos.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>
            <!-- Lista de Cursos -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-book"></i> Gestión de Cursos</h3>
                    <button onclick="openCourseModal()" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> Nuevo Curso
                    </button>
                </div>
                <div class="card-content">
                    <!-- Filtros de cursos -->
                    <div class="filter-section" style="margin-bottom: 20px; padding: 15px;">
                        <form method="GET" action="">
                            <div class="filter-grid">
                                <div class="filter-group">
                                    <label for="filtro_nombre_curso">Buscar Curso:</label>
                                    <input type="text" id="filtro_nombre_curso" name="filtro_nombre_curso"
                                        value="<?php echo htmlspecialchars($filtrosCursos['nombre']); ?>"
                                        placeholder="Nombre del curso">
                                </div>
                                <div class="filter-group">
                                    <label for="filtro_estado_curso">Estado:</label>
                                    <select id="filtro_estado_curso" name="filtro_estado_curso">
                                        <option value="">Todos</option>
                                        <option value="1"
                                            <?php echo $filtrosCursos['estado'] === '1' ? 'selected' : ''; ?>>Activos
                                        </option>
                                        <option value="0"
                                            <?php echo $filtrosCursos['estado'] === '0' ? 'selected' : ''; ?>>Inactivos
                                        </option>
                                    </select>
                                </div>
                            </div>
                            <div class="filter-actions">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search"></i> Filtrar
                                </button>
                                <a href="gestionar_cursos.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Limpiar
                                </a>
                            </div>
                        </form>
                    </div>

                    <!-- Tabla de cursos -->
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre del Curso</th>
                                    <th>Créditos</th>
                                    <th>Asignaciones</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($listaCursos)): ?>
                                <?php foreach ($listaCursos as $curso): ?>
                                <tr>
                                    <td><?php echo str_pad($curso['id_curso'], 3, '0', STR_PAD_LEFT); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($curso['nombre']); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge badge-primary">
                                            <i class="fas fa-award"></i> <?php echo $curso['creditos']; ?> créditos
                                        </span>
                                    </td>
                                    <td>
                                        <small>
                                            Total: <?php echo $curso['total_asignaciones'] ?? 0; ?><br>
                                            <span style="color: #27ae60;">Activas:
                                                <?php echo $curso['asignaciones_activas'] ?? 0; ?></span>
                                        </small>
                                    </td>
                                    <td>
                                        <span
                                            class="status-badge status-<?php echo $curso['activo'] ? 'activo' : 'inactivo'; ?>">
                                            <?php echo $curso['activo'] ? 'Activo' : 'Inactivo'; ?>
                                        </span>
                                    </td>
                                    <td class="actions">
                                        <button
                                            onclick="openEditCourseModal(<?php echo htmlspecialchars(json_encode($curso)); ?>)"
                                            class="btn btn-info btn-sm" title="Editar curso">
                                            <i class="fas fa-edit"></i>
                                        </button>

                                        <?php if ($curso['activo']): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="accion" value="desactivar_curso">
                                            <input type="hidden" name="id_curso"
                                                value="<?php echo $curso['id_curso']; ?>">
                                            <button type="submit" class="btn btn-warning btn-sm"
                                                onclick="return confirm('¿Está seguro de que desea desactivar este curso?\n\nNota: Solo se puede desactivar si no tiene asignaciones activas.')"
                                                title="Desactivar curso">
                                                <i class="fas fa-ban"></i>
                                            </button>
                                        </form>
                                        <?php else: ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="accion" value="activar_curso">
                                            <input type="hidden" name="id_curso"
                                                value="<?php echo $curso['id_curso']; ?>">
                                            <button type="submit" class="btn btn-success btn-sm"
                                                onclick="return confirm('¿Está seguro de que desea activar este curso?')"
                                                title="Activar curso">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center">
                                        <div style="padding: 40px;">
                                            <i class="fas fa-inbox"
                                                style="font-size: 48px; color: #ccc; margin-bottom: 15px;"></i>
                                            <p>No se encontraron cursos con los filtros aplicados.</p>
                                            <button onclick="openCourseModal()" class="btn btn-primary">
                                                <i class="fas fa-plus"></i> Crear nuevo curso
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <!-- Lista de Asignaciones -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Asignaciones de Cursos</h3>
                    <span class="status-badge status-activo"><?php echo count($asignaciones); ?> resultados</span>
                </div>
                <div class="card-content">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Docente</th>
                                    <th>Curso</th>
                                    <th>Año</th>
                                    <th>Grado</th>
                                    <th>Sección</th>
                                    <th>Sesiones</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($asignaciones)): ?>
                                <?php foreach ($asignaciones as $asignacion): ?>
                                <tr>
                                    <td><?php echo str_pad($asignacion['id_asignacion_docente'], 3, '0', STR_PAD_LEFT); ?>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($asignacion['nombre_docente'] . ' ' . $asignacion['apellido_docente']); ?></strong>
                                        <br><small>DNI:
                                            <?php echo htmlspecialchars($asignacion['dni_docente']); ?></small>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($asignacion['nombre_curso']); ?></strong>
                                        <br><small><?php echo $asignacion['creditos']; ?> créditos</small>
                                    </td>
                                    <td><?php echo $asignacion['año_academico']; ?></td>
                                    <td><?php echo htmlspecialchars($asignacion['grado']); ?></td>
                                    <td><?php echo htmlspecialchars($asignacion['seccion']); ?></td>
                                    <td><?php echo $asignacion['numero_sesiones']; ?></td>
                                    <td>
                                        <span
                                            class="status-badge status-<?php echo $asignacion['activo'] ? 'activo' : 'inactivo'; ?>">
                                            <?php echo $asignacion['activo'] ? 'Activo' : 'Inactivo'; ?>
                                        </span>
                                    </td>
                                    <td class="actions">
                                        <?php if ($asignacion['activo']): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="accion" value="desactivar_asignacion">
                                            <input type="hidden" name="id_asignacion"
                                                value="<?php echo $asignacion['id_asignacion_docente']; ?>">
                                            <button type="submit" class="btn btn-warning btn-sm"
                                                onclick="return confirm('¿Está seguro de que desea desactivar esta asignación?')">
                                                <i class="fas fa-pause"></i> Desactivar
                                            </button>
                                        </form>
                                        <?php else: ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="accion" value="activar_asignacion">
                                            <input type="hidden" name="id_asignacion"
                                                value="<?php echo $asignacion['id_asignacion_docente']; ?>">
                                            <button type="submit" class="btn btn-success btn-sm"
                                                onclick="return confirm('¿Está seguro de que desea activar esta asignación?')">
                                                <i class="fas fa-play"></i> Activar
                                            </button>
                                        </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="9" class="text-center">
                                        <div style="padding: 40px;">
                                            <i class="fas fa-inbox"
                                                style="font-size: 48px; color: #ccc; margin-bottom: 15px;"></i>
                                            <p>No se encontraron asignaciones con los filtros aplicados.</p>
                                            <button onclick="openAssignmentModal()" class="btn btn-primary">
                                                <i class="fas fa-plus"></i> Crear nueva asignación
                                            </button>
                                        </div>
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
    <!-- Botón flotante para nuevo curso -->
    <button class="btn-floating btn-floating-secondary" onclick="openCourseModal()" title="Crear Curso"
        style="bottom: 100px;">
        <i class="fas fa-book-medical"></i>
    </button>

    <!-- Botón flotante para nueva asignación -->
    <button class="btn-floating" onclick="openAssignmentModal()" title="Asignar Curso">
        <i class="fas fa-plus"></i>
    </button>

    <!-- Modal para asignar curso -->
    <div id="assignmentModal" class="assignment-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-link"></i> Asignar Curso a Docente</h2>
                <span class="close" onclick="closeAssignmentModal()">&times;</span>
            </div>
            <form method="POST" action="">
                <input type="hidden" name="accion" value="asignar_curso">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="dni_docente">Docente:</label>
                        <select id="dni_docente" name="dni_docente" required>
                            <option value="">Seleccionar docente...</option>
                            <?php foreach ($docentes as $docente): ?>
                            <option value="<?php echo $docente['dni']; ?>">
                                <?php echo htmlspecialchars($docente['nombre'] . ' ' . $docente['apellido'] . ' - ' . $docente['dni']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="id_curso">Curso:</label>
                        <select id="id_curso" name="id_curso" required>
                            <option value="">Seleccionar curso...</option>
                            <?php foreach ($cursos as $curso): ?>
                            <option value="<?php echo $curso['id_curso']; ?>">
                                <?php echo htmlspecialchars($curso['nombre'] . ' (' . $curso['creditos'] . ' créditos)'); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="año_academico">Año Académico:</label>
                        <select id="año_academico" name="año_academico" required>
                            <option value="">Seleccionar año...</option>
                            <?php 
                            $current_year = date('Y');
                            for ($year = $current_year - 1; $year <= $current_year + 2; $year++): ?>
                            <option value="<?php echo $year; ?>"
                                <?php echo $year == $current_year ? 'selected' : ''; ?>>
                                <?php echo $year; ?>
                            </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="grado">Grado:</label>
                        <select id="grado" name="grado" required>
                            <option value="">Seleccionar grado...</option>
                            <option value="1ro">1° Primaria</option>
                            <option value="2do">2° Primaria</option>
                            <option value="3ro">3° Primaria</option>
                            <option value="4to">4° Primaria</option>
                            <option value="5to">5° Primaria</option>
                            <option value="6to">6° Primaria</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="seccion">Sección:</label>
                        <select id="seccion" name="seccion" required>
                            <option value="">Seleccionar sección...</option>
                            <option value="A">A</option>
                            <option value="B">B</option>
                            <option value="C">C</option>
                            <option value="D">D</option>
                            <option value="E">E</option>
                            <option value="F">F</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="numero_sesiones">Número de Sesiones:</label>
                        <input type="number" id="numero_sesiones" name="numero_sesiones" min="1" max="100" required
                            placeholder="Ej: 20">
                    </div>
                </div>
                <div style="margin-top: 30px; text-align: right;">
                    <button type="button" onclick="closeAssignmentModal()" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Asignar Curso
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- Modal para crear curso -->
    <div id="courseModal" class="assignment-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-book-medical"></i> Crear Nuevo Curso</h2>
                <span class="close" onclick="closeCourseModal()">&times;</span>
            </div>
            <form method="POST" action="" id="courseForm">
                <input type="hidden" name="accion" value="crear_curso">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nombre_curso">Nombre del Curso: <span style="color: red;">*</span></label>
                        <input type="text" id="nombre_curso" name="nombre_curso" required maxlength="100"
                            placeholder="Ej: Matemáticas, Comunicación">
                        <small style="color: #666; margin-top: 5px;">Máximo 100 caracteres</small>
                    </div>
                    <div class="form-group">
                        <label for="creditos">Créditos: <span style="color: red;">*</span></label>
                        <input type="number" id="creditos" name="creditos" min="1" max="10" required placeholder="1-10">
                        <small style="color: #666; margin-top: 5px;">Entre 1 y 10 créditos</small>
                    </div>
                </div>
                <div style="margin-top: 30px; text-align: right;">
                    <button type="button" onclick="closeCourseModal()" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Crear Curso
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- Modal para editar curso -->
    <div id="editCourseModal" class="assignment-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Editar Curso</h2>
                <span class="close" onclick="closeEditCourseModal()">&times;</span>
            </div>
            <form method="POST" action="" id="editCourseForm">
                <input type="hidden" name="accion" value="editar_curso">
                <input type="hidden" id="edit_id_curso" name="id_curso">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="edit_nombre_curso">Nombre del Curso: <span style="color: red;">*</span></label>
                        <input type="text" id="edit_nombre_curso" name="nombre_curso" required maxlength="100"
                            placeholder="Ej: Matemáticas, Comunicación">
                        <small style="color: #666; margin-top: 5px;">Máximo 100 caracteres</small>
                    </div>
                    <div class="form-group">
                        <label for="edit_creditos">Créditos: <span style="color: red;">*</span></label>
                        <input type="number" id="edit_creditos" name="creditos" min="1" max="10" required
                            placeholder="1-10">
                        <small style="color: #666; margin-top: 5px;">Entre 1 y 10 créditos</small>
                    </div>
                </div>
                <div class="form-group"
                    style="margin-top: 15px; padding: 15px; background: #f8f9fa; border-radius: 5px;">
                    <strong>Información de asignaciones:</strong>
                    <p id="edit_info_asignaciones" style="margin: 10px 0 0 0; color: #666;"></p>
                </div>
                <div style="margin-top: 30px; text-align: right;">
                    <button type="button" onclick="closeEditCourseModal()" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    // Función para abrir modal de editar curso
    function openEditCourseModal(curso) {
        document.getElementById('edit_id_curso').value = curso.id_curso;
        document.getElementById('edit_nombre_curso').value = curso.nombre;
        document.getElementById('edit_creditos').value = curso.creditos;

        // Mostrar información de asignaciones
        const totalAsignaciones = curso.total_asignaciones || 0;
        const asignacionesActivas = curso.asignaciones_activas || 0;
        const infoText =
            `Este curso tiene ${totalAsignaciones} asignación(es) en total, de las cuales ${asignacionesActivas} están activas.`;
        document.getElementById('edit_info_asignaciones').textContent = infoText;

        document.getElementById('editCourseModal').style.display = 'block';
    }

    function closeEditCourseModal() {
        document.getElementById('editCourseModal').style.display = 'none';
        document.getElementById('editCourseForm').reset();
    }

    // Validación del formulario de edición
    document.getElementById('editCourseForm').addEventListener('submit', function(e) {
        const nombre = document.getElementById('edit_nombre_curso').value.trim();
        const creditos = document.getElementById('edit_creditos').value;

        if (!nombre) {
            e.preventDefault();
            alert('El nombre del curso es obligatorio.');
            return false;
        }

        if (nombre.length > 100) {
            e.preventDefault();
            alert('El nombre del curso no puede exceder 100 caracteres.');
            return false;
        }

        if (!creditos || parseInt(creditos) < 1 || parseInt(creditos) > 10) {
            e.preventDefault();
            alert('Los créditos deben ser un número entre 1 y 10.');
            return false;
        }
    });

    // Actualizar el evento de clic fuera del modal
    window.onclick = function(event) {
        var assignmentModal = document.getElementById('assignmentModal');
        var courseModal = document.getElementById('courseModal');
        var editCourseModal = document.getElementById('editCourseModal');

        if (event.target == assignmentModal) {
            assignmentModal.style.display = 'none';
        }

        if (event.target == courseModal) {
            courseModal.style.display = 'none';
        }

        if (event.target == editCourseModal) {
            editCourseModal.style.display = 'none';
        }
    }

    // Atajo de teclado para cerrar modales
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeAssignmentModal();
            closeCourseModal();
            closeEditCourseModal();
        }
    });
    /// Funciones para el modal de crear curso
    function openCourseModal() {
        document.getElementById('courseModal').style.display = 'block';
    }

    function closeCourseModal() {
        document.getElementById('courseModal').style.display = 'none';
        document.getElementById('courseForm').reset();
    }

    // Validación del formulario de curso
    document.getElementById('courseForm').addEventListener('submit', function(e) {
        const nombre = document.getElementById('nombre_curso').value.trim();
        const creditos = document.getElementById('creditos').value;

        if (!nombre) {
            e.preventDefault();
            alert('El nombre del curso es obligatorio.');
            return false;
        }

        if (nombre.length > 100) {
            e.preventDefault();
            alert('El nombre del curso no puede exceder 100 caracteres.');
            return false;
        }

        if (!creditos || parseInt(creditos) < 1 || parseInt(creditos) > 10) {
            e.preventDefault();
            alert('Los créditos deben ser un número entre 1 y 10.');
            return false;
        }
    });

    // Cerrar modal de curso al hacer clic fuera
    window.onclick = function(event) {
        var assignmentModal = document.getElementById('assignmentModal');
        var courseModal = document.getElementById('courseModal');

        if (event.target == assignmentModal) {
            assignmentModal.style.display = 'none';
        }

        if (event.target == courseModal) {
            courseModal.style.display = 'none';
        }
    }
    // Funciones para el modal
    function openAssignmentModal() {
        document.getElementById('assignmentModal').style.display = 'block';
    }

    function closeAssignmentModal() {
        document.getElementById('assignmentModal').style.display = 'none';
    }

    // Cerrar modal al hacer clic fuera de él
    window.onclick = function(event) {
        var modal = document.getElementById('assignmentModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }

    // Auto-hide alerts after 5 seconds
    document.addEventListener('DOMContentLoaded', function() {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(function(alert) {
            setTimeout(function() {
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.style.display = 'none';
                }, 300);
            }, 5000);
        });
    });

    // Smooth scrolling for navigation
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelector(this.getAttribute('href')).scrollIntoView({
                behavior: 'smooth'
            });
        });
    });

    // Enhanced form validation
    document.querySelector('form[method="POST"]').addEventListener('submit', function(e) {
        const docente = document.getElementById('dni_docente').value;
        const curso = document.getElementById('id_curso').value;
        const año = document.getElementById('año_academico').value;
        const grado = document.getElementById('grado').value;
        const seccion = document.getElementById('seccion').value;
        const sesiones = document.getElementById('numero_sesiones').value;

        if (!docente || !curso || !año || !grado || !seccion || !sesiones) {
            e.preventDefault();
            alert('Por favor, complete todos los campos obligatorios.');
            return false;
        }

        if (parseInt(sesiones) < 1 || parseInt(sesiones) > 100) {
            e.preventDefault();
            alert('El número de sesiones debe estar entre 1 y 100.');
            return false;
        }
    });

    // Real-time search functionality
    let searchTimeout;
    document.getElementById('filtro_docente').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            // Auto-submit form after 500ms of no typing
            // document.querySelector('form[method="GET"]').submit();
        }, 500);
    });

    document.getElementById('filtro_curso').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            // Auto-submit form after 500ms of no typing
            // document.querySelector('form[method="GET"]').submit();
        }, 500);
    });

    // Keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Ctrl + N for new assignment
        if (e.ctrlKey && e.key === 'n') {
            e.preventDefault();
            openAssignmentModal();
        }

        // Escape to close modal
        if (e.key === 'Escape') {
            closeAssignmentModal();
        }
    });

    // Responsive table handling
    function makeTableResponsive() {
        const table = document.querySelector('.table');
        const wrapper = table.closest('.table-responsive');

        if (window.innerWidth < 768) {
            wrapper.style.overflowX = 'auto';
        } else {
            wrapper.style.overflowX = 'visible';
        }
    }

    window.addEventListener('resize', makeTableResponsive);
    document.addEventListener('DOMContentLoaded', makeTableResponsive);

    // Tooltip functionality for truncated text
    document.querySelectorAll('td').forEach(cell => {
        if (cell.scrollWidth > cell.clientWidth) {
            cell.title = cell.textContent;
        }
    });

    // Loading animation for form submissions
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function() {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Procesando...';
                submitBtn.disabled = true;
            }
        });
    });

    // Statistics animation on page load
    document.addEventListener('DOMContentLoaded', function() {
        const statNumbers = document.querySelectorAll('.stat-card h3');
        statNumbers.forEach(stat => {
            const finalValue = parseInt(stat.textContent);
            let currentValue = 0;
            const increment = finalValue / 50;

            const timer = setInterval(() => {
                currentValue += increment;
                if (currentValue >= finalValue) {
                    stat.textContent = finalValue + (stat.textContent.includes('%') ? '%' : '');
                    clearInterval(timer);
                } else {
                    stat.textContent = Math.floor(currentValue) + (stat.textContent.includes(
                        '%') ? '%' : '');
                }
            }, 20);
        });
    });
    </script>
</body>

</html>