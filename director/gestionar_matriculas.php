<?php
require_once '../utilidades/SessionManager.php';
require_once '../controllers/GestionMatriculasController.php';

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
$gestionController = new GestionMatriculasController();

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    switch ($action) {
        case 'matricular':
            $resultado = $gestionController->matricularAlumno($_POST);
            $_SESSION['mensaje'] = $resultado['mensaje'];
            $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';
            break;

        case 'desmatricular':
            $resultado = $gestionController->desmatricularAlumno($_POST['id_matricula']);
            $_SESSION['mensaje'] = $resultado['mensaje'];
            $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';
            break;

        case 'matricular_masivo':
            $alumnos = $_POST['alumnos'] ?? [];
            $idAsignacion = $_POST['id_asignacion_docente'] ?? 0;
            $resultado = $gestionController->matricularMasivo($alumnos, $idAsignacion);
            $_SESSION['mensaje'] = $resultado['mensaje'];
            $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';
            break;
    }

    // Redirigir para evitar reenvío de formulario
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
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
    'total_matriculas' => 0,
    'alumnos_matriculados' => 0,
    'docentes_con_alumnos' => 0,
    'cursos_con_matriculas' => 0,
    'alumnos_sin_matricula' => 0
];

$resultadoDocentes = $gestionController->obtenerDocentes();
$docentes = $resultadoDocentes['exito'] ? $resultadoDocentes['docentes'] : [];

$resultadoAlumnos = $gestionController->obtenerAlumnosDisponibles();
$alumnos_disponibles = $resultadoAlumnos['exito'] ? $resultadoAlumnos['alumnos'] : [];

$resultadoCursos = $gestionController->obtenerCursosDisponibles();
$cursos_disponibles = $resultadoCursos['exito'] ? $resultadoCursos['cursos'] : [];

$resultadoMatriculas = $gestionController->obtenerMatriculasRecientes(10);
$matriculas_recientes = $resultadoMatriculas['exito'] ? $resultadoMatriculas['matriculas'] : [];

$resultadoDistribucion = $gestionController->obtenerDistribucionPorGrados();
$distribucion_grados = $resultadoDistribucion['exito'] ? $resultadoDistribucion['distribucion'] : [];
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Matrículas - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/dashboard_docente.css">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/gestionar_matriculas.css">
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
                <li><a href="gestionar_usuarios.php"><i class="fas fa-users"></i> Usuarios</a></li>
                <li><a href="gestionar_matriculas.php" class="active"><i class="fas fa-user-graduate"></i>
                        Matrículas</a></li>
                <li><a href="configuracion.php"><i class="fas fa-cog"></i> Configuración</a></li>
                <li><a href="?logout=1" onclick="return confirm('¿Está seguro de que desea cerrar la sesión?')"><i
                            class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1><i class="fas fa-user-graduate"></i> Gestión de Matrículas</h1>
                <div class="user-info">
                    <span>Bienvenido, <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></span>
                    <div class="user-avatar"><?php echo strtoupper(substr(obtenerNombreCompleto($usuario), 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Mostrar mensajes -->
            <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-<?php echo $_SESSION['tipo_mensaje']; ?>">
                <i class=" fas fa-<?php
                    echo $_SESSION['tipo_mensaje'] == 'success' ? 'check-circle' :
                        ($_SESSION['tipo_mensaje'] == 'warning' ? 'exclamation-triangle' : 'times-circle');
                    ?>"></i>
                <?php echo htmlspecialchars($_SESSION['mensaje']); ?>
            </div>
            <?php unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']); ?>
            <?php endif; ?>

            <!-- Estadísticas -->
            <div class="stats-section">
                <h2><i class="fas fa-chart-pie"></i> Resumen de Matrículas</h2>
                <div class="stats-grid">
                    <div class="stat-card blue">
                        <div class="icon"><i class="fas fa-list-alt"></i></div>
                        <h3><?php echo $stats['total_matriculas']; ?></h3>
                        <p>Total Matrículas</p>
                        <small>Activas en el sistema</small>
                    </div>
                    <div class="stat-card green">
                        <div class="icon"><i class="fas fa-user-graduate"></i></div>
                        <h3><?php echo $stats['alumnos_matriculados']; ?></h3>
                        <p>Alumnos Matriculados</p>
                        <small>Con al menos 1 curso</small>
                    </div>
                    <div class="stat-card orange">
                        <div class="icon"><i class="fas fa-chalkboard-teacher"></i></div>
                        <h3><?php echo $stats['docentes_con_alumnos']; ?></h3>
                        <p>Docentes Activos</p>
                        <small>Con alumnos matriculados</small>
                    </div>
                    <div class="stat-card purple">
                        <div class="icon"><i class="fas fa-book"></i></div>
                        <h3><?php echo $stats['cursos_con_matriculas']; ?></h3>
                        <p>Cursos con Matrículas</p>
                        <small>Cursos activos</small>
                    </div>
                </div>
            </div>

            <!-- Alerta de alumnos sin matricular -->
            <?php if ($stats['alumnos_sin_matricula'] > 0): ?>
            <div class="card urgent">
                <div class="card-header">
                    <h3><i class="fas fa-exclamation-triangle"></i> Alumnos Sin Matricular</h3>
                    <span class="urgent-badge"><?php echo $stats['alumnos_sin_matricula']; ?> Estudiantes</span>
                </div>
                <div class="card-content">
                    <p>Hay <?php echo $stats['alumnos_sin_matricula']; ?> estudiantes activos que no están
                        matriculados en ningún curso. Es recomendable revisar y matricularlos según corresponda.</p>
                    <div class="card-actions">
                        <button class="btn btn-primary" onclick="mostrarFormularioMatricula()">
                            <i class="fas fa-plus"></i> Matricular Alumnos
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Formulario de Matrícula (oculto por defecto) -->
            <div class="card" id="formulario-matricula" style="display: none;">
                <div class="card-header">
                    <h3><i class="fas fa-plus-circle"></i> Nueva Matrícula</h3>
                    <button class="btn btn-secondary btn-sm" onclick="ocultarFormularioMatricula()">
                        <i class="fas fa-times"></i> Cerrar
                    </button>
                </div>
                <div class="card-content">
                    <form method="POST">
                        <input type="hidden" name="action" value="matricular">

                        <div class="form-grid">
                            <div class="form-group">
                                <label for="dni_alumno">Seleccionar Alumno *</label>
                                <select name="dni_alumno" id="dni_alumno" required>
                                    <option value="">-- Seleccione un alumno --</option>
                                    <?php foreach ($alumnos_disponibles as $alumno): ?>
                                    <option value="<?php echo htmlspecialchars($alumno['dni']); ?>">
                                        <?php echo htmlspecialchars($alumno['apellidos'] . ', ' . $alumno['nombres'] . ' - ' . $alumno['grado'] . '-' . $alumno['seccion']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="id_asignacion_docente">Curso y Docente *</label>
                                <select name="id_asignacion_docente" id="id_asignacion_docente" required>
                                    <option value="">-- Seleccione un curso --</option>
                                    <?php foreach ($cursos_disponibles as $curso): ?>
                                    <option value="<?php echo $curso['id_asignacion_docente']; ?>">
                                        <?php echo htmlspecialchars($curso['nombre_curso'] . ' - ' . $curso['grado'] . '-' . $curso['seccion'] . ' (Prof. ' . $curso['apellido'] . ')'); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-save"></i> Matricular Alumno
                        </button>
                    </form>
                </div>
            </div>

            <!-- Distribución por Grados -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-layer-group"></i> Distribución de Matrículas por Grado</h3>
                </div>
                <div class="card-content">
                    <div class="grades-distribution">
                        <?php foreach ($distribucion_grados as $grado): ?>
                        <div class="grade-item">
                            <div class="grade-info">
                                <h4><?php echo htmlspecialchars($grado['grado']); ?></h4>
                                <span class="grade-count"><?php echo $grado['total_matriculas']; ?> matrículas</span>
                                <small><?php echo $grado['alumnos_unicos']; ?> alumnos únicos</small>
                            </div>
                            <div class="grade-progress">
                                <div class="progress-bar"
                                    style="width: <?php echo $stats['total_matriculas'] > 0 ? ($grado['total_matriculas'] / $stats['total_matriculas']) * 100 : 0; ?>%">
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Docentes y sus Asignaciones -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-chalkboard-teacher"></i> Docentes y sus Cursos</h3>
                </div>
                <div class="card-content">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Docente</th>
                                    <th>Cursos Asignados</th>
                                    <th>Alumnos Matriculados</th>
                                    <th>Cursos Detalle</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($docentes) > 0): ?>
                                <?php foreach ($docentes as $docente): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($docente['apellido'] . ', ' . $docente['nombre']); ?></strong>
                                        <small class="text-muted d-block">DNI:
                                            <?php echo htmlspecialchars($docente['dni']); ?></small>
                                    </td>
                                    <td>
                                        <div class="stat-badge blue"><?php echo $docente['total_cursos_asignados']; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="stat-badge green">
                                            <?php echo $docente['total_alumnos_matriculados']; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="courses-detail">
                                            <?php echo $docente['cursos_detalle'] ? htmlspecialchars($docente['cursos_detalle']) : 'Sin cursos asignados'; ?>
                                        </div>
                                    </td>
                                    <td class="actions">
                                        <?php if ($docente['total_cursos_asignados'] > 0): ?>
                                        <button class="btn btn-primary btn-sm"
                                            onclick="verDetalleCursos('<?php echo htmlspecialchars($docente['dni']); ?>')">
                                            <i class="fas fa-eye"></i> Ver Detalle
                                        </button>
                                        <?php else: ?>
                                        <span class="text-muted">Sin cursos</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 20px;">
                                        No hay docentes con cursos asignados
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Matrículas Recientes -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> Matrículas Recientes</h3>
                </div>
                <div class="card-content">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Alumno</th>
                                    <th>Curso</th>
                                    <th>Docente</th>
                                    <th>Fecha Matrícula</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($matriculas_recientes) > 0): ?>
                                <?php foreach ($matriculas_recientes as $matricula): ?>
                                <tr>
                                    <td>#<?php echo str_pad($matricula['id_matricula'], 4, '0', STR_PAD_LEFT); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($matricula['apellidos'] . ', ' . $matricula['nombres']); ?></strong>
                                        <small
                                            class="text-muted d-block"><?php echo htmlspecialchars($matricula['grado'] . '-' . $matricula['seccion']); ?></small>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($matricula['nombre_curso']); ?></strong>
                                        <small
                                            class="text-muted d-block"><?php echo htmlspecialchars($matricula['curso_grado'] . '-' . $matricula['curso_seccion']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($matricula['apellido_docente'] . ', ' . $matricula['nombre_docente']); ?>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($matricula['fecha_matricula'])); ?></td>
                                    <td class="actions">
                                        <form method="POST" style="display: inline;"
                                            onsubmit="return confirm('¿Está seguro de desmatricular a este alumno?')">
                                            <input type="hidden" name="action" value="desmatricular">
                                            <input type="hidden" name="id_matricula"
                                                value="<?php echo $matricula['id_matricula']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">
                                                <i class="fas fa-user-minus"></i> Desmatricular
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 20px;">
                                        No hay matrículas recientes
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Accesos Rápidos -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-rocket"></i> Accesos Rápidos</h3>
                </div>
                <div class="card-content">
                    <div class="quick-actions">
                        <button onclick="mostrarFormularioMatricula()" class="quick-action-btn blue">
                            <i class="fas fa-plus"></i>
                            <span>Nueva Matrícula</span>
                        </button>
                        <a href="gestionar_cursos.php" class="quick-action-btn green">
                            <i class="fas fa-book"></i>
                            <span>Gestionar Cursos</span>
                        </a>
                        <a href="gestionar_usuarios.php" class="quick-action-btn orange">
                            <i class="fas fa-chalkboard-teacher"></i>
                            <span>Gestionar Docentes</span>
                        </a>
                        <a href="dashboard_director.php" class="quick-action-btn purple">
                            <i class="fas fa-chart-line"></i>
                            <span>Dashboard</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Función para mostrar el formulario de matrícula
    function mostrarFormularioMatricula() {
        document.getElementById('formulario-matricula').style.display = 'block';
        document.getElementById('formulario-matricula').scrollIntoView({
            behavior: 'smooth'
        });
    }

    // Función para ocultar el formulario de matrícula
    function ocultarFormularioMatricula() {
        document.getElementById('formulario-matricula').style.display = 'none';
    }

    // Función para ver detalle de cursos de un docente
    function verDetalleCursos(dniDocente) {
        alert('Función de detalle para docente: ' + dniDocente +
            '\n\nEsta funcionalidad se puede expandir para mostrar más información específica.');
    }

    // Auto-hide alerts después de 5 segundos
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        });
    }, 5000);

    // Animaciones de entrada para las tarjetas
    document.addEventListener('DOMContentLoaded', function() {
        const cards = document.querySelectorAll('.card, .stat-card');
        cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            setTimeout(() => {
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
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