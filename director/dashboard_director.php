<?php
require_once '../utilidades/SessionManager.php';
require_once '../controllers/DirectorController.php';

// Manejar el logout directo
if (isset($_GET['logout']) && $_GET['logout'] == '1') {
    require_once '../utilidades/conexion.php';

    // Cerrar sesión en la base de datos
    if (isset($_SESSION['token_sesion'])) {
        $token = $_SESSION['token_sesion'];
        $stmt = $conn->prepare("UPDATE sesiones SET activa = 0, fecha_cierre = NOW() WHERE token_sesion = ?");
        if ($stmt) {
            $stmt->bind_param("s", $token);
            $stmt->execute();
            $stmt->close();
        }
    }

    // Limpiar sesión
    session_unset();
    session_destroy();

    // Redirigir al login
    header("Location: ../index.php");
    exit();
}

// Verificar acceso a la página
$sessionManager = verificarAccesoPagina();
$usuario = obtenerUsuarioLogueado();

// Instanciar el controlador
$directorController = new DirectorController();

// Obtener todas las estadísticas
$resultadoEstadisticas = $directorController->obtenerEstadisticasGenerales();
$stats = $resultadoEstadisticas['exito'] ? $resultadoEstadisticas['estadisticas'] : [];

// Obtener distribución por grados
$resultadoDistribucion = $directorController->obtenerDistribucionPorGrados();
$distribucion_grados = $resultadoDistribucion['exito'] ? $resultadoDistribucion['distribucion'] : [];

// Obtener rendimiento por grado
$resultadoRendimiento = $directorController->obtenerRendimientoPorGrado();
$rendimiento_grados = $resultadoRendimiento['exito'] ? $resultadoRendimiento['rendimiento'] : [];

// Obtener solicitudes recientes
$resultadoSolicitudes = $directorController->obtenerSolicitudesRecientes(5);
$solicitudes_recientes = $resultadoSolicitudes['exito'] ? $resultadoSolicitudes['solicitudes'] : [];

// Obtener actividad reciente
$resultadoActividad = $directorController->obtenerActividadReciente(5);
$actividad_reciente = $resultadoActividad['exito'] ? $resultadoActividad['actividades'] : [];

// Obtener alertas
$resultadoAlertas = $directorController->obtenerAlertas();
$alertas = $resultadoAlertas['exito'] ? $resultadoAlertas['alertas'] : [];

// Funciones de utilidad
function obtenerTextoPanelPorRol($usuario)
{
    if (!isset($usuario['rol']) || empty($usuario['rol'])) {
        return 'Panel de Usuario';
    }
    $rol = trim($usuario['rol']);
    $rolFormateado = ucfirst(strtolower($rol));
    return 'Panel de ' . $rolFormateado;
}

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

function obtenerRol($usuario)
{
    return isset($usuario['rol']) ? $usuario['rol'] : 'Sin rol';
}

// Calcular total de estudiantes para porcentajes
$total_estudiantes = isset($stats['alumnos']['total_estudiantes']) ? $stats['alumnos']['total_estudiantes'] : 1;
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Director - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/dashboard_docente.css">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/director.css">
</head>

<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-graduation-cap"></i> EduPanel</h2>
                <p><?php echo obtenerTextoPanelPorRol($usuario); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard_director.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                </li>
                <li><a href="solicitudes_director.php"><i class="fas fa-clipboard-check"></i> Solicitudes</a></li>
                <li><a href="gestionar_cursos.php"><i class="fas fa-book"></i> Cursos</a></li>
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
                <h1><i class="fas fa-user-tie"></i> Panel del Director</h1>
                <div class="user-info">
                    <span>Bienvenido, <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></span>
                    <div class="user-avatar"><?php echo strtoupper(substr(obtenerNombreCompleto($usuario), 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Alertas -->
            <?php if (!empty($alertas)): ?>
            <div style="margin-bottom: 20px;">
                <?php foreach ($alertas as $alerta): ?>
                <div class="alert-box <?php echo $alerta['tipo']; ?>">
                    <i class="fas fa-<?php echo $alerta['icono']; ?>"></i>
                    <div style="flex: 1;">
                        <strong><?php echo htmlspecialchars($alerta['mensaje']); ?></strong>
                        <?php if (isset($alerta['enlace'])): ?>
                        <br>
                        <a href="<?php echo htmlspecialchars($alerta['enlace']); ?>"
                            style="color: inherit; text-decoration: underline;">Ver más</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Mostrar mensajes de sesión -->
            <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-<?php echo $_SESSION['tipo_mensaje']; ?>">
                <i
                    class="fas fa-<?php echo $_SESSION['tipo_mensaje'] == 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                <?php echo $_SESSION['mensaje']; ?>
            </div>
            <?php unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']); ?>
            <?php endif; ?>

            <!-- Estadísticas Principales -->
            <div class="stats-container">
                <div class="stats-grid">
                    <div class="stat-card blue">
                        <div class="icon"><i class="fas fa-users"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['usuarios']['total_usuarios'] ?? 0; ?></h3>
                            <p>Total Usuarios</p>
                        </div>
                    </div>
                    <div class="stat-card green">
                        <div class="icon"><i class="fas fa-user-graduate"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['alumnos']['total_estudiantes'] ?? 0; ?></h3>
                            <p>Estudiantes Activos</p>
                        </div>
                    </div>
                    <div class="stat-card orange">
                        <div class="icon"><i class="fas fa-chalkboard-teacher"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['usuarios']['total_docentes'] ?? 0; ?></h3>
                            <p>Docentes</p>
                        </div>
                    </div>
                    <div class="stat-card purple">
                        <div class="icon"><i class="fas fa-book"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['cursos']['total_cursos'] ?? 0; ?></h3>
                            <p>Cursos Disponibles</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Estadísticas de Solicitudes -->
            <div class="stats-container">
                <div class="stats-grid">
                    <div class="stat-card yellow">
                        <div class="icon"><i class="fas fa-clock"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['solicitudes']['solicitudes_pendientes'] ?? 0; ?></h3>
                            <p>Pendientes</p>
                        </div>
                    </div>
                    <div class="stat-card green">
                        <div class="icon"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['solicitudes']['solicitudes_aprobadas'] ?? 0; ?></h3>
                            <p>Aprobadas</p>
                        </div>
                    </div>
                    <div class="stat-card red">
                        <div class="icon"><i class="fas fa-times-circle"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['solicitudes']['solicitudes_rechazadas'] ?? 0; ?></h3>
                            <p>Rechazadas</p>
                        </div>
                    </div>
                    <div class="stat-card blue">
                        <div class="icon"><i class="fas fa-chart-bar"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['notas']['promedio_general'] ?? 0; ?></h3>
                            <p>Promedio General</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Distribución por Grados -->
            <?php if (!empty($distribucion_grados)): ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-layer-group"></i> Distribución por Grados</h3>
                </div>
                <div class="card-content">
                    <div class="grades-distribution">
                        <?php foreach ($distribucion_grados as $grado): ?>
                        <div class="grade-item">
                            <div class="grade-info">
                                <h4><?php echo htmlspecialchars($grado['grado']); ?></h4>
                                <span class="grade-count"><?php echo $grado['cantidad']; ?> estudiantes</span>
                            </div>
                            <div class="grade-progress">
                                <div class="progress-bar"
                                    style="width: <?php echo ($grado['cantidad'] / $total_estudiantes) * 100; ?>%">
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Rendimiento Académico por Grado -->
            <?php if (!empty($rendimiento_grados)): ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-trophy"></i> Rendimiento Académico por Grado</h3>
                </div>
                <div class="card-content">
                    <div class="performance-grid">
                        <?php foreach ($rendimiento_grados as $rendimiento): ?>
                        <div class="performance-card">
                            <div class="performance-header">
                                <h4><?php echo htmlspecialchars($rendimiento['grado']); ?></h4>
                                <span class="average-badge"><?php echo $rendimiento['promedio_grado']; ?></span>
                            </div>
                            <p><i class="fas fa-clipboard-list"></i> <?php echo $rendimiento['total_notas']; ?>
                                evaluaciones</p>
                            <div class="performance-indicator">
                                <?php
                                        $promedio = $rendimiento['promedio_grado'];
                                        $color = $promedio >= 16 ? 'excellent' : ($promedio >= 14 ? 'good' : ($promedio >= 12 ? 'average' : 'poor'));
                                        $texto = $promedio >= 16 ? 'Excelente' : ($promedio >= 14 ? 'Bueno' : ($promedio >= 12 ? 'Regular' : 'Necesita mejorar'));
                                        ?>
                                <div class="indicator <?php echo $color; ?>"></div>
                                <span class="indicator-text"><?php echo $texto; ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Solicitudes Pendientes (si existen) -->
            <?php if (!empty($solicitudes_recientes)): ?>
            <div class="card urgent">
                <div class="card-header">
                    <h3><i class="fas fa-exclamation-triangle"></i> Solicitudes Pendientes - Acción Requerida</h3>
                    <span class="urgent-badge"><?php echo count($solicitudes_recientes); ?> Pendientes</span>
                </div>
                <div class="card-content">
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Docente</th>
                                    <th>Alumno</th>
                                    <th>Curso</th>
                                    <th>Cambio</th>
                                    <th>Fecha</th>
                                    <th>Días</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($solicitudes_recientes as $sol): ?>
                                <tr class="urgent-row">
                                    <td>#<?php echo str_pad($sol['id_solicitud'], 3, '0', STR_PAD_LEFT); ?></td>
                                    <td><?php echo htmlspecialchars($sol['nombre_docente'] . ' ' . $sol['apellido_docente']); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($sol['nombre_alumno'] . ' ' . $sol['apellido_alumno']); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($sol['curso_nombre'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="change-indicator">
                                            <?php echo $sol['valor_anterior']; ?> → <?php echo $sol['valor_nuevo']; ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($sol['fecha_solicitud'])); ?></td>
                                    <td>
                                        <span class="badge badge-primary"><?php echo $sol['dias_transcurridos']; ?>
                                            días</span>
                                    </td>
                                    <td class="actions">
                                        <a href="ver_solicitud.php?id=<?php echo $sol['id_solicitud']; ?>"
                                            class="btn btn-info btn-sm" title="Ver detalles">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="card-actions">
                        <a href="solicitudes_director.php" class="btn btn-primary">
                            <i class="fas fa-list"></i> Ver Todas las Solicitudes
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Actividad del Sistema -->
            <?php if (!empty($actividad_reciente)): ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> Actividad Reciente del Sistema</h3>
                    <span class="badge badge-primary"><?php echo $stats['sesiones']['sesiones_activas'] ?? 0; ?>
                        sesiones activas</span>
                </div>
                <div class="card-content">
                    <div class="activity-timeline">
                        <?php foreach ($actividad_reciente as $activity): ?>
                        <div class="activity-item">
                            <div class="activity-icon">
                                <i
                                    class="fas fa-<?php echo $activity['accion'] == 'login' ? 'sign-in-alt' : 'user-cog'; ?>"></i>
                            </div>
                            <div class="activity-content">
                                <p><strong><?php echo htmlspecialchars($activity['nombre'] . ' ' . $activity['apellido']); ?></strong>
                                    - <?php echo ucfirst($activity['rol']); ?></p>
                                <p class="activity-action"><?php echo ucfirst($activity['accion']); ?> en el sistema
                                </p>
                                <small
                                    class="activity-time"><?php echo date('d/m/Y H:i:s', strtotime($activity['fecha_hora'])); ?></small>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Accesos Rápidos -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-rocket"></i> Accesos Rápidos</h3>
                </div>
                <div class="card-content">
                    <div class="quick-actions">
                        <a href="comunicados.php" class="quick-action-btn blue">
                            <i class="fas fa-bullhorn"></i>
                            <span>Nuevo Comunicado</span>
                        </a>
                        <a href="horarios.php" class="quick-action-btn green">
                            <i class="fas fa-clock"></i>
                            <span>Horarios</span>
                        </a>
                        <a href="gestionar_usuarios.php" class="quick-action-btn orange">
                            <i class="fas fa-chalkboard-teacher"></i>
                            <span>Gestionar Usuarios</span>
                        </a>
                        <a href="solicitudes_director.php" class="quick-action-btn purple">
                            <i class="fas fa-clipboard-check"></i>
                            <span>Revisar Solicitudes</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Auto-hide alerts después de 5 segundos
    setT imeout(() => {
        const alerts = document.querySelectorAll('.alert');
        aler ts.forEach(alert => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        });
    }, 5000);

    // Animaciones de entrada para las tarjetas
    docu ment.addEventListener('DOMContentLoaded', function() {
        const cards = document.querySelectorAll('.card, .stat-card');
        card s.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            setT imeout(() => {
                card.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });
    });
    </script>
</body>

</html>