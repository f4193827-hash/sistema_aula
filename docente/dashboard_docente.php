<?php
// docente/dashboard_docente.php
require_once __DIR__ . '/../utilidades/SessionManager.php';
require_once __DIR__ . '/../controllers/UsuarioController.php';
require_once __DIR__ . '/../controllers/dashboardController.php';

// Manejar el logout directo
if (isset($_GET['logout']) && $_GET['logout'] == '1') {
    cerrarSesionUsuario();
    exit();
}

// Verificar acceso a la página
$sessionManager = verificarAccesoPagina('dashboard_docente.php');
$usuarioController = new UsuarioController();
$dashboardController = new DashboardController();

// Verificar que el usuario esté logueado y sea docente
if (!$usuarioController->verificarSesionActiva()) {
    header('Location: ../index.php');
    exit;
}

if (!$usuarioController->verificarRol('docente')) {
    $_SESSION['mensaje_error'] = 'No tienes permisos para acceder a esta página';
    header('Location: ../index.php');
    exit;
}

$usuario = $usuarioController->obtenerUsuarioActual();
$dni_docente = $usuario['dni'];
$año_actual = date('Y');

// Función para obtener nombre completo
function obtenerNombreCompleto($usuario)
{
    if (isset($usuario['nombre']) && isset($usuario['apellido'])) {
        return trim($usuario['nombre'] . ' ' . $usuario['apellido']);
    } elseif (isset($usuario['nombre'])) {
        return $usuario['nombre'];
    } elseif (isset($usuario['dni'])) {
        return 'Usuario: ' . $usuario['dni'];
    }
    return 'Usuario';
}

function obtenerTextoPanelPorRol($usuario)
{
    if (!isset($usuario['rol']) || empty($usuario['rol'])) {
        return 'Panel de Usuario';
    }
    $rol = trim($usuario['rol']);
    return 'Panel de ' . ucfirst(strtolower($rol));
}

// Obtener datos usando los controllers
$resultado_stats = $dashboardController->obtenerEstadisticasDocente($dni_docente, $año_actual);
$stats = $resultado_stats['estadisticas'] ?? [];

$resultado_cursos = $dashboardController->obtenerDetalleCursos($dni_docente, $año_actual);
$detalle_cursos = $resultado_cursos['cursos'] ?? [];

$resultado_progreso = $dashboardController->obtenerProgresoSesiones($dni_docente, $año_actual);
$progreso_sesiones = $resultado_progreso['progreso'] ?? [];

$resultado_actividad = $dashboardController->obtenerActividadReciente($dni_docente, 10);
$actividad_reciente = $resultado_actividad['actividades'] ?? [];

// Valores por defecto si no hay datos
if (empty($stats)) {
    $stats = [
        'total_cursos' => 0,
        'total_alumnos' => 0,
        'sesiones_programadas' => 0,
        'sesiones_con_notas' => 0,
        'total_notas' => 0,
        'solicitudes_pendientes' => 0,
        'porcentaje_sesiones' => 0,
        'promedio_notas_por_sesion' => 0
    ];
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Docente - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/dashboard_docente.css">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/docente.css">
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
                <li><a href="dashboard_docente.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                </li>
                <li><a href="mis_alumnos.php"><i class="fas fa-users"></i> Mis Alumnos</a></li>
                <li><a href="registrar_notas.php"><i class="fas fa-edit"></i> Registrar Notas</a></li>
                <li><a href="mis_notas.php"><i class="fas fa-chart-line"></i> Mis Notas</a></li>
                <li><a href="solicitudes_docente.php"><i class="fas fa-clipboard-check"></i> Solicitudes</a></li>
                <li><a href="configuracion.php"><i class="fas fa-cog"></i> Configuración</a></li>
                <li><a href="?logout=1" onclick="return confirm('¿Está seguro de que desea cerrar la sesión?')"><i
                            class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1><i class="fas fa-tachometer-alt"></i> Dashboard Docente</h1>
                <div class="user-info">
                    <span>Bienvenido, <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></span>
                    <div class="user-avatar"><?php echo strtoupper(substr(obtenerNombreCompleto($usuario), 0, 1)); ?>
                    </div>
                </div>
            </div>

            <div class="dashboard-container">
                <!-- Welcome Card -->
                <div class="welcome-card">
                    <h2><i class="fas fa-chalkboard-teacher"></i> ¡Bienvenido de vuelta!</h2>
                    <p>Año Académico <?php echo $año_actual; ?> - Aquí tienes un resumen de tu actividad docente</p>
                </div>

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card blue">
                        <div class="stat-header">
                            <div>
                                <div class="stat-number"><?php echo $stats['total_cursos']; ?></div>
                                <div class="stat-label">Cursos Asignados</div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-book"></i>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card green">
                        <div class="stat-header">
                            <div>
                                <div class="stat-number"><?php echo $stats['total_alumnos']; ?></div>
                                <div class="stat-label">Alumnos Total</div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-users"></i>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card orange">
                        <div class="stat-header">
                            <div>
                                <div class="stat-number"><?php echo $stats['sesiones_con_notas']; ?></div>
                                <div class="stat-label">Sesiones con Notas</div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                        </div>
                        <div class="stat-progress">
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $stats['porcentaje_sesiones']; ?>%">
                                </div>
                            </div>
                            <div class="progress-text">
                                <span><?php echo $stats['sesiones_con_notas']; ?> de
                                    <?php echo $stats['sesiones_programadas']; ?> sesiones</span>
                                <span><?php echo $stats['porcentaje_sesiones']; ?>%</span>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card purple">
                        <div class="stat-header">
                            <div>
                                <div class="stat-number"><?php echo $stats['total_notas']; ?></div>
                                <div class="stat-label">Notas Registradas</div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-clipboard-list"></i>
                            </div>
                        </div>
                        <div class="stat-progress">
                            <div class="progress-text">
                                <span>Promedio: <?php echo $stats['promedio_notas_por_sesion']; ?> notas/sesión</span>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card teal">
                        <div class="stat-header">
                            <div>
                                <div class="stat-number"><?php echo $stats['sesiones_programadas']; ?></div>
                                <div class="stat-label">Sesiones Programadas</div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-calendar-alt"></i>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card red">
                        <div class="stat-header">
                            <div>
                                <div class="stat-number"><?php echo $stats['solicitudes_pendientes']; ?></div>
                                <div class="stat-label">Solicitudes Pendientes</div>
                            </div>
                            <div class="stat-icon">
                                <i class="fas fa-exclamation-circle"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Content Grid -->
                <div class="content-grid">
                    <!-- Detalle de Cursos -->
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-books"></i> Mis Cursos - Detalle por Curso
                        </div>
                        <div class="card-content">
                            <?php if (!empty($detalle_cursos)): ?>
                            <?php foreach ($detalle_cursos as $curso): ?>
                            <div class="curso-item">
                                <div class="curso-header">
                                    <div>
                                        <div class="curso-nombre">
                                            <?php echo htmlspecialchars($curso['curso_nombre']); ?>
                                        </div>
                                        <small style="color: #7f8c8d;">
                                            <?php echo $curso['grado']; ?> - <?php echo $curso['seccion']; ?>
                                        </small>
                                    </div>
                                    <div class="curso-grado">
                                        <?php echo $curso['creditos']; ?> créditos
                                    </div>
                                </div>

                                <div class="curso-stats">
                                    <div class="curso-stat">
                                        <div class="curso-stat-number"><?php echo $curso['total_alumnos']; ?></div>
                                        <div class="curso-stat-label">Alumnos</div>
                                    </div>
                                    <div class="curso-stat">
                                        <div class="curso-stat-number"><?php echo $curso['sesiones_con_notas']; ?></div>
                                        <div class="curso-stat-label">Sesiones</div>
                                    </div>
                                    <div class="curso-stat">
                                        <div class="curso-stat-number"><?php echo $curso['total_notas_registradas']; ?>
                                        </div>
                                        <div class="curso-stat-label">Notas</div>
                                    </div>
                                    <div class="curso-stat">
                                        <div class="curso-stat-number"><?php echo $curso['promedio_curso'] ?? '0.0'; ?>
                                        </div>
                                        <div class="curso-stat-label">Promedio</div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-book-open"></i>
                                <h4>No hay cursos asignados</h4>
                                <p>No tienes cursos asignados para este año académico.</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Progreso de Sesiones -->
                    <div class="card">
                        <div class="card-header">
                            <i class="fas fa-chart-bar"></i> Progreso de Sesiones por Curso
                        </div>
                        <div class="card-content">
                            <?php if (!empty($progreso_sesiones)): ?>
                            <?php foreach ($progreso_sesiones as $progreso): ?>
                            <div class="curso-item">
                                <div class="curso-header">
                                    <div>
                                        <div class="curso-nombre">
                                            <?php echo htmlspecialchars($progreso['curso_nombre']); ?>
                                        </div>
                                        <small style="color: #7f8c8d;">
                                            <?php echo $progreso['grado']; ?> - <?php echo $progreso['seccion']; ?>
                                        </small>
                                    </div>
                                    <div class="curso-grado">
                                        <?php echo $progreso['porcentaje_avance']; ?>%
                                    </div>
                                </div>

                                <div class="progress-session">
                                    <div class="session-progress-bar">
                                        <div class="session-progress-fill <?php
                                                echo $progreso['porcentaje_avance'] >= 75 ? 'progress-green' :
                                                    ($progreso['porcentaje_avance'] >= 50 ? 'progress-orange' : 'progress-red');
                                                ?>" style="width: <?php echo $progreso['porcentaje_avance']; ?>%">
                                        </div>
                                    </div>
                                    <div class="progress-text">
                                        <span><?php echo $progreso['sesiones_completadas']; ?> de
                                            <?php echo $progreso['total_sesiones']; ?> sesiones</span>
                                        <span><?php echo $progreso['porcentaje_avance']; ?>%</span>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-chart-bar"></i>
                                <h4>No hay datos de progreso</h4>
                                <p>No se encontró información de progreso de sesiones.</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Actividad Reciente -->
                <div class="card" style="grid-column: 1 / -1;">
                    <div class="card-header">
                        <i class="fas fa-clock"></i> Actividad Reciente
                    </div>
                    <div class="card-content">
                        <?php if (!empty($actividad_reciente)): ?>
                        <?php foreach ($actividad_reciente as $actividad): ?>
                        <div class="actividad-item">
                            <div class="actividad-icon">
                                <i class="fas fa-clipboard-check"></i>
                            </div>
                            <div class="actividad-content">
                                <div class="actividad-titulo">
                                    Nota registrada: <?php echo $actividad['valor']; ?> -
                                    <?php echo htmlspecialchars($actividad['nombres'] . ' ' . $actividad['apellidos']); ?>
                                </div>
                                <div class="actividad-detalle">
                                    <?php echo htmlspecialchars($actividad['curso_nombre']); ?> -
                                    <?php echo $actividad['grado']; ?> <?php echo $actividad['seccion']; ?> -
                                    Sesión <?php echo $actividad['numero_sesion']; ?>
                                </div>
                            </div>
                            <div class="actividad-fecha">
                                <?php echo date('d/m/Y H:i', strtotime($actividad['fecha'])); ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-history"></i>
                            <h4>No hay actividad reciente</h4>
                            <p>No se ha registrado actividad reciente en tus cursos.</p>
                        </div>
                        <?php endif; ?>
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
                        <a href="comunicados_receptor.php" class="quick-action-btn blue">
                            <i class="fas fa-bullhorn"></i>
                            <span>Mis comunicados</span>
                        </a>
                        <a href="horarios.php" class="quick-action-btn green">
                            <i class="fas fa-clock"></i>
                            <span>Mi horario</span>
                        </a>
                        <a href="mis_notas.php" class="quick-action-btn orange">
                            <i class="fas fa-chart-line"></i>
                            <span>Mis notas</span>
                        </a>
                        <a href="solicitudes_docente.php" class="quick-action-btn purple">
                            <i class="fas fa-clipboard-check"></i>
                            <span>Enviar Solicitudes</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>


    <script>
    // Animaciones para las barras de progreso
    document.addEventListener('DOMContentLoaded', function() {
        // Animar las barras de progreso principales
        const progressBars = document.querySelectorAll('.progress-fill');
        progressBars.forEach(bar => {
            const width = bar.style.width;
            bar.style.width = '0%';
            setTimeout(() => {
                bar.style.width = width;
            }, 500);
        });

        // Animar las barras de progreso de sesiones
        const sessionProgressBars = document.querySelectorAll('.session-progress-fill');
        sessionProgressBars.forEach(bar => {
            const width = bar.style.width;
            bar.style.width = '0%';
            setTimeout(() => {
                bar.style.width = width;
            }, 700);
        });

        // Animar los números de las estadísticas
        const statNumbers = document.querySelectorAll('.stat-number');
        statNumbers.forEach(num => {
            const finalValue = parseInt(num.textContent);
            let currentValue = 0;
            const increment = finalValue / 30;
            const timer = setInterval(() => {
                currentValue += increment;
                if (currentValue >= finalValue) {
                    currentValue = finalValue;
                    clearInterval(timer);
                }
                num.textContent = Math.floor(currentValue);
            }, 50);
        });
    });
    </script>
</body>

</html>