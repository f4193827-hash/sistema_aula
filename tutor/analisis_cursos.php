<?php
require_once '../utilidades/SessionManager.php';
require_once '../controllers/TutorController.php';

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
$tutorController = new TutorController();

// Obtener DNI del tutor
$dniTutor = $usuario['dni'];

// Procesar filtros
$filtros = [
    'hijo_dni' => isset($_GET['hijo_dni']) ? $_GET['hijo_dni'] : ''
];

// Obtener lista de hijos para el filtro
$resultadoListaHijos = $tutorController->obtenerHijos($dniTutor);
$listaHijos = $resultadoListaHijos['exito'] ? $resultadoListaHijos['hijos'] : [];

// Variables para el análisis
$analisis_cursos = [];
$estadisticas_generales = [];
$hijo_info = [];

// Si hay un hijo seleccionado, obtener el análisis completo
if (!empty($filtros['hijo_dni'])) {
    $resultadoAnalisis = $tutorController->obtenerAnalisisCursosPorHijo($dniTutor, $filtros['hijo_dni']);

    if ($resultadoAnalisis['exito']) {
        $hijo_info = $resultadoAnalisis['hijo_info'];
        $analisis_cursos = $resultadoAnalisis['analisis_cursos'];
        $estadisticas_generales = $resultadoAnalisis['estadisticas_generales'];
    }
}

// Funciones de utilidad (igual que dashboard_tutor.php)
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
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Análisis por Cursos - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard_docente.css">
    <link rel="stylesheet" href="../styles/analisis_cursos.css">
</head>

<body>
    <div class="container">
        <!-- Sidebar (igual que mis_hijos.php) -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-graduation-cap"></i> EduPanel</h2>
                <p><?php echo obtenerTextoPanelPorRol($usuario); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard_tutor.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="mis_hijos.php"><i class="fas fa-child"></i> Mis Hijos</a></li>
                <li><a href="analisis_cursos.php" class="active"><i class="fas fa-book"></i> Análisis por Curso</a></li>
                <li><a href="rendimiento.php"><i class="fas fa-trophy"></i> Rendimiento</a></li>
                <li><a href="configuracion.php"><i class="fas fa-cog"></i> Configuración</a></li>
                <li><a href="?logout=1" onclick="return confirm('¿Está seguro de que desea cerrar la sesión?')"><i
                            class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1><i class="fas fa-chart-bar"></i> Análisis Detallado por Cursos</h1>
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

            <!-- Filtros -->
            <?php if (count($listaHijos) > 0): ?>
                <div class="filters">
                    <form method="GET" id="filtro-form">
                        <div class="filter-group">
                            <label><i class="fas fa-child"></i> Seleccionar Hijo:</label>
                            <select name="hijo_dni" onchange="document.getElementById('filtro-form').submit()">
                                <option value="">Seleccionar hijo para análisis...</option>
                                <?php foreach ($listaHijos as $hijo): ?>
                                    <option value="<?php echo $hijo['dni']; ?>" <?php echo $filtros['hijo_dni'] == $hijo['dni'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($hijo['nombres'] . ' ' . $hijo['apellidos'] . ' - ' . $hijo['grado'] . ' ' . $hijo['seccion']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label>&nbsp;</label>
                            <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-info">
                                <i class="fas fa-redo"></i> Limpiar Filtros
                            </a>
                        </div>
                    </form>
                </div>

                <?php if (!empty($hijo_info) && !empty($estadisticas_generales)): ?>
                    <!-- Estadísticas Generales del Estudiante -->
                    <div class="card">
                        <div class="card-header">
                            <h3><i class="fas fa-user-graduate"></i>
                                Resumen General -
                                <?php echo htmlspecialchars($hijo_info['nombres'] . ' ' . $hijo_info['apellidos']); ?>
                            </h3>
                            <span
                                class="badge badge-info"><?php echo htmlspecialchars($hijo_info['grado'] . ' ' . $hijo_info['seccion']); ?></span>
                        </div>
                        <div class="card-content">
                            <div class="stats-grid">
                                <div class="stat-card blue">
                                    <div class="icon"><i class="fas fa-book"></i></div>
                                    <div class="stat-card-content">
                                        <h3><?php echo $estadisticas_generales['total_cursos']; ?></h3>
                                        <p>Total Cursos</p>
                                    </div>
                                </div>
                                <div class="stat-card green">
                                    <div class="icon"><i class="fas fa-check-circle"></i></div>
                                    <div class="stat-card-content">
                                        <h3><?php echo $estadisticas_generales['cursos_aprobados']; ?></h3>
                                        <p>Cursos Aprobados</p>
                                    </div>
                                </div>
                                <div class="stat-card orange">
                                    <div class="icon"><i class="fas fa-chart-line"></i></div>
                                    <div class="stat-card-content">
                                        <h3><?php echo $estadisticas_generales['promedio_general']; ?></h3>
                                        <p>Promedio General</p>
                                    </div>
                                </div>
                                <div
                                    class="stat-card <?php echo $estadisticas_generales['porcentaje_aprobacion'] >= 80 ? 'green' : ($estadisticas_generales['porcentaje_aprobacion'] >= 60 ? 'orange' : 'red'); ?>">
                                    <div class="icon"><i class="fas fa-percentage"></i></div>
                                    <div class="stat-card-content">
                                        <h3><?php echo $estadisticas_generales['porcentaje_aprobacion']; ?>%</h3>
                                        <p>% Aprobación</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Análisis Detallado por Curso -->
                    <div class="cursos-analisis">
                        <?php foreach ($analisis_cursos as $curso): ?>
                            <div class="curso-card">
                                <div class="curso-header">
                                    <div class="curso-title">
                                        <h3>
                                            <i class="<?php echo $curso['analisis']['icono']; ?>"></i>
                                            <?php echo htmlspecialchars($curso['info']['nombre']); ?>
                                        </h3>
                                        <div class="curso-badges">
                                            <span class="badge badge-<?php echo $curso['analisis']['color']; ?>">
                                                <?php echo ucfirst(str_replace('_', ' ', $curso['analisis']['nivel'])); ?>
                                            </span>
                                            <span class="badge badge-secondary">
                                                <?php echo $curso['info']['creditos']; ?> créditos
                                            </span>
                                        </div>
                                    </div>
                                    <div class="curso-promedio">
                                        <span class="promedio-numero"><?php echo $curso['promedio']; ?></span>
                                        <span class="promedio-texto">Promedio</span>
                                    </div>
                                </div>

                                <div class="curso-content">
                                    <!-- Mensaje de Análisis -->
                                    <div class="analisis-mensaje alert alert-<?php echo $curso['analisis']['color']; ?>">
                                        <i class="<?php echo $curso['analisis']['icono']; ?> fa-2x"></i>
                                        <div class="mensaje-content">
                                            <h4>Análisis Personalizado</h4>
                                            <p><?php echo htmlspecialchars($curso['analisis']['mensaje']); ?></p>
                                        </div>
                                    </div>

                                    <!-- Métricas del Curso -->
                                    <div class="metricas-curso">
                                        <div class="metrica">
                                            <div class="metrica-icon">
                                                <i class="fas fa-tasks"></i>
                                            </div>
                                            <div class="metrica-info">
                                                <span class="metrica-label">Progreso de Evaluaciones</span>
                                                <span
                                                    class="metrica-value"><?php echo $curso['total_notas']; ?>/<?php echo $curso['info']['numero_sesiones']; ?>
                                                    sesiones</span>
                                                <div class="progress-bar">
                                                    <div class="progress-fill"
                                                        style="width: <?php echo $curso['porcentaje_evaluado']; ?>%"></div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="metrica">
                                            <div class="metrica-icon">
                                                <i class="<?php echo $curso['tendencia']['icono']; ?>"></i>
                                            </div>
                                            <div class="metrica-info">
                                                <span class="metrica-label">Tendencia Reciente</span>
                                                <span
                                                    class="metrica-value"><?php echo htmlspecialchars($curso['tendencia']['texto']); ?></span>
                                                <?php if ($curso['progreso'] != 0): ?>
                                                    <small class="progreso-detalle">
                                                        <?php echo $curso['progreso'] > 0 ? '+' : ''; ?>                <?php echo $curso['progreso']; ?>
                                                        puntos
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <div class="metrica">
                                            <div class="metrica-icon">
                                                <i class="fas fa-chart-pie"></i>
                                            </div>
                                            <div class="metrica-info">
                                                <span class="metrica-label">Consistencia</span>
                                                <span class="metrica-value">
                                                    <?php
                                                    $consistencia_porcentaje = round($curso['consistencia'] * 100);
                                                    echo $consistencia_porcentaje >= 80 ? 'Muy buena' : ($consistencia_porcentaje >= 60 ? 'Buena' : 'Variable');
                                                    ?>
                                                </span>
                                                <div class="consistency-indicator">
                                                    <div class="consistency-fill"
                                                        style="width: <?php echo $consistencia_porcentaje; ?>%"></div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="metrica">
                                            <div class="metrica-icon">
                                                <i class="fas fa-target"></i>
                                            </div>
                                            <div class="metrica-info">
                                                <span class="metrica-label">Estado de Aprobación</span>
                                                <span
                                                    class="metrica-value <?php echo $curso['estado_aprobacion'] == 'Aprobado' ? 'text-success' : 'text-warning'; ?>">
                                                    <?php echo $curso['estado_aprobacion']; ?>
                                                </span>
                                                <?php if ($curso['puntos_para_aprobar'] > 0): ?>
                                                    <small class="meta-info">
                                                        Necesita <?php echo $curso['puntos_para_aprobar']; ?> puntos más
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Rango de Notas -->
                                    <div class="rango-notas">
                                        <h4><i class="fas fa-chart-area"></i> Rango de Calificaciones</h4>
                                        <div class="notas-range">
                                            <div class="nota-extremo">
                                                <span class="nota-label">Menor</span>
                                                <span class="nota-valor"><?php echo $curso['nota_minima']; ?></span>
                                            </div>
                                            <div class="notas-bar">
                                                <div class="bar-background"></div>
                                                <div class="bar-range"
                                                    style="left: <?php echo ($curso['nota_minima'] / 20) * 100; ?>%; 
                                                           width: <?php echo (($curso['nota_maxima'] - $curso['nota_minima']) / 20) * 100; ?>%">
                                                </div>
                                                <div class="bar-average"
                                                    style="left: <?php echo ($curso['promedio'] / 20) * 100; ?>%">
                                                </div>
                                            </div>
                                            <div class="nota-extremo">
                                                <span class="nota-label">Mayor</span>
                                                <span class="nota-valor"><?php echo $curso['nota_maxima']; ?></span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Notas por Sesión -->
                                    <?php if (!empty($curso['notas_sesiones'])): ?>
                                        <div class="notas-sesiones">
                                            <h4><i class="fas fa-list-ol"></i> Historial de Evaluaciones</h4>
                                            <div class="sesiones-grid">
                                                <?php for ($sesion = 1; $sesion <= $curso['info']['numero_sesiones']; $sesion++): ?>
                                                    <div
                                                        class="sesion-card <?php echo isset($curso['notas_sesiones'][$sesion]) ? 'evaluada' : 'pendiente'; ?>">
                                                        <div class="sesion-header">
                                                            <span class="sesion-numero">S<?php echo $sesion; ?></span>
                                                            <?php if (isset($curso['notas_sesiones'][$sesion])): ?>
                                                                <span class="sesion-nota">
                                                                    <?php echo $curso['notas_sesiones'][$sesion]['valor_nota']; ?>
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="sesion-pendiente">
                                                                    <i class="fas fa-clock"></i>
                                                                </span>
                                                            <?php endif; ?>
                                                        </div>
                                                        <?php if (isset($curso['notas_sesiones'][$sesion])): ?>
                                                            <div class="sesion-fecha">
                                                                <?php echo date('d/m/Y', strtotime($curso['notas_sesiones'][$sesion]['fecha_registro'])); ?>
                                                            </div>
                                                        <?php else: ?>
                                                            <div class="sesion-estado">Pendiente</div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Recomendaciones Personalizadas -->
                                    <div class="recomendaciones">
                                        <h4><i class="fas fa-lightbulb"></i> Recomendaciones</h4>
                                        <div class="recomendaciones-content">
                                            <?php foreach ($curso['recomendaciones'] as $rec): ?>
                                                <div class="recomendacion-item">
                                                    <div class="rec-icono">
                                                        <i class="<?php echo $rec['icono']; ?>"></i>
                                                    </div>
                                                    <div class="rec-content">
                                                        <h5><?php echo htmlspecialchars($rec['titulo']); ?></h5>
                                                        <p><?php echo htmlspecialchars($rec['descripcion']); ?></p>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Información Adicional -->
                    <div class="card">
                        <div class="card-header">
                            <h3><i class="fas fa-info-circle"></i> Información Importante</h3>
                        </div>
                        <div class="card-content">
                            <div class="info-grid">
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-graduation-cap"></i>
                                    </div>
                                    <div class="info-content">
                                        <h4>Sistema de Calificación</h4>
                                        <p>Las calificaciones van de 0 a 20 puntos. La nota mínima aprobatoria es 11.</p>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-calendar-alt"></i>
                                    </div>
                                    <div class="info-content">
                                        <h4>Actualización de Datos</h4>
                                        <p>Los datos se actualizan automáticamente cuando los docentes registran nuevas
                                            calificaciones.</p>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <div class="info-icon">
                                        <i class="fas fa-comments"></i>
                                    </div>
                                    <div class="info-content">
                                        <h4>Comunicación</h4>
                                        <p>Para dudas específicas sobre las calificaciones, contacte directamente con el docente
                                            del curso.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php elseif (!empty($filtros['hijo_dni'])): ?>
                    <!-- Sin datos para el hijo seleccionado -->
                    <div class="card">
                        <div class="card-content text-center">
                            <div class="empty-state">
                                <i class="fas fa-info-circle fa-3x text-info"></i>
                                <h3>Sin Información Disponible</h3>
                                <p>No se encontraron datos de cursos para el estudiante seleccionado.</p>
                                <p class="text-muted">Esto puede deberse a que aún no se han registrado calificaciones o el
                                    estudiante no está matriculado en cursos activos.</p>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- Estado inicial - seleccionar hijo -->
                    <div class="card">
                        <div class="card-content text-center">
                            <div class="empty-state">
                                <i class="fas fa-child fa-3x text-primary"></i>
                                <h3>Análisis Personalizado por Cursos</h3>
                                <p>Seleccione un hijo para ver el análisis detallado de su rendimiento académico por cada curso.
                                </p>
                                <div class="features-list">
                                    <div class="feature-item">
                                        <i class="fas fa-chart-bar"></i>
                                        <span>Análisis inteligente de rendimiento</span>
                                    </div>
                                    <div class="feature-item">
                                        <i class="fas fa-trend-up"></i>
                                        <span>Seguimiento de progreso y tendencias</span>
                                    </div>
                                    <div class="feature-item">
                                        <i class="fas fa-lightbulb"></i>
                                        <span>Recomendaciones personalizadas</span>
                                    </div>
                                    <div class="feature-item">
                                        <i class="fas fa-history"></i>
                                        <span>Historial completo de evaluaciones</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Estado vacío cuando no hay hijos -->
                <div class="empty-state-large">
                    <div class="empty-icon">
                        <i class="fas fa-child"></i>
                    </div>
                    <h2>No hay hijos registrados</h2>
                    <p>No se encontraron hijos asignados a este tutor en el sistema.</p>
                    <p class="empty-subtitle">Contacte con la administración del colegio para verificar la información.</p>
                    <div class="empty-actions">
                        <a href="dashboard_tutor.php" class="btn btn-primary">
                            <i class="fas fa-arrow-left"></i> Volver al Dashboard
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../scripts/analisis_cursos.js"></script>
</body>

</html>