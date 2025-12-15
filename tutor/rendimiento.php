<?php
// tutor/rendimiento.php - CORREGIDO SEGÚN NORMATIVA MINEDU
require_once __DIR__ . '/../utilidades/SessionManager.php';
require_once __DIR__ . '/../controllers/UsuarioController.php';
require_once __DIR__ . '/../controllers/RendimientoController.php';

// Manejar el logout directo
if (isset($_GET['logout']) && $_GET['logout'] == '1') {
    $usuarioController = new UsuarioController();
    $resultado = $usuarioController->cerrarSesion();
    header("Location: " . $resultado['ruta']);
    exit();
}

// Verificar acceso a la página
$sessionManager = verificarAccesoPagina('rendimiento.php');
$usuarioController = new UsuarioController();
$rendimientoController = new RendimientoController();

// Verificar que el usuario esté logueado
if (!$usuarioController->verificarSesionActiva()) {
    header('Location: ../index.php');
    exit;
}

// Verificar que sea tutor
if (!$usuarioController->verificarRol('tutor')) {
    $_SESSION['mensaje_error'] = 'No tienes permisos para acceder a esta página';
    header('Location: ../index.php');
    exit;
}

$usuario = $usuarioController->obtenerUsuarioActual();
$dniTutor = $usuario['dni'];

// Función para obtener texto del panel por rol
function obtenerTextoPanelPorRol($usuario)
{
    if (!isset($usuario['rol']) || empty($usuario['rol'])) {
        return 'Panel de Usuario';
    }
    $rol = trim($usuario['rol']);
    return 'Panel de ' . ucfirst(strtolower($rol));
}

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

// Obtener filtros
$hijoDniFiltro = isset($_GET['hijo_dni']) ? $_GET['hijo_dni'] : '';
$periodoFiltro = isset($_GET['periodo']) ? $_GET['periodo'] : 'trimestre';

$filtros = [
    'hijo_dni' => $hijoDniFiltro,
    'periodo' => $periodoFiltro
];

// Obtener todas las estadísticas usando el controlador
$resultado = $rendimientoController->obtenerEstadisticasCompletas($dniTutor, $filtros);

// Extraer datos del resultado
$hijos = $resultado['hijos'] ?? [];
$stats_generales = $resultado['stats_generales'] ?? [
    'total_hijos' => 0, 
    'nivel_predominante' => 'C',
    'equivalencia_visual' => '0-10'
];
$contadores_rendimiento = $resultado['contadores_rendimiento'] ?? [
    'excelente' => 0,
    'bueno' => 0,
    'regular' => 0,
    'deficiente' => 0
];
$rendimiento_detallado = $resultado['rendimiento_detallado'] ?? [];
$alertas = $resultado['alertas'] ?? [];
$recomendaciones = $resultado['recomendaciones'] ?? [];
$estadisticas_avanzadas = $resultado['estadisticas_avanzadas'] ?? [
    'cursos_totales' => 0,
    'notas_totales' => 0,
    'tasa_logro_esperado' => 0
];
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rendimiento Académico - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard_docente.css">
    <link rel="stylesheet" href="../styles/rendimiento.css">
</head>

<body>
    <div class="container">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-graduation-cap"></i> EduPanel</h2>
                <p><?php echo htmlspecialchars(obtenerTextoPanelPorRol($usuario)); ?></p>
            </div>
            <ul class="sidebar-menu">
                <li><a href="dashboard_tutor.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="mis_hijos.php"><i class="fas fa-child"></i> Mis Hijos</a></li>
                <li><a href="analisis_cursos.php"><i class="fas fa-book"></i> Análisis por Curso</a></li>
                <li><a href="rendimiento.php" class="active"><i class="fas fa-trophy"></i> Rendimiento</a></li>
                <li><a href="configuracion.php"><i class="fas fa-cog"></i> Configuración</a></li>
                <li><a href="?logout=1" onclick="return confirm('¿Está seguro de que desea cerrar la sesión?')"><i
                            class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1><i class="fas fa-chart-line"></i> Rendimiento Académico</h1>
                <div class="user-info">
                    <span>Bienvenido, <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></span>
                    <div class="user-avatar"><?php echo strtoupper(substr(obtenerNombreCompleto($usuario), 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Mostrar mensajes -->
            <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-<?php echo htmlspecialchars($_SESSION['tipo_mensaje']); ?>">
                <i
                    class="fas fa-<?php echo $_SESSION['tipo_mensaje'] == 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                <?php echo htmlspecialchars($_SESSION['mensaje']); ?>
            </div>
            <?php unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']); ?>
            <?php endif; ?>
            <!-- Filtros -->
            <div class="filters">
                <form method="GET" id="filtro-form">
                    <div class="filter-group">
                        <label>Seleccionar Hijo:</label>
                        <select name="hijo_dni" onchange="document.getElementById('filtro-form').submit()">
                            <option value="">Todos los hijos</option>
                            <?php foreach ($hijos as $hijo): ?>
                            <option value="<?php echo htmlspecialchars($hijo['dni']); ?>"
                                <?php echo $hijoDniFiltro == $hijo['dni'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($hijo['nombres'] . ' ' . $hijo['apellidos'] . ' - ' . $hijo['grado'] . ' ' . $hijo['seccion']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Período:</label>
                        <select name="periodo" onchange="document.getElementById('filtro-form').submit()">
                            <option value="mes" <?php echo $periodoFiltro == 'mes' ? 'selected' : ''; ?>>Último mes
                            </option>
                            <option value="trimestre" <?php echo $periodoFiltro == 'trimestre' ? 'selected' : ''; ?>>
                                Último trimestre</option>
                            <option value="semestre" <?php echo $periodoFiltro == 'semestre' ? 'selected' : ''; ?>>
                                Último semestre</option>
                            <option value="año" <?php echo $periodoFiltro == 'año' ? 'selected' : ''; ?>>Último año
                            </option>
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

            <!-- Estadísticas Generales - Niveles de Logro -->
            <div class="stats-container" id="rendimiento-general">
                <div class="stats-grid">
                    <div class="stat-card green">
                        <div class="icon"><i class="fas fa-trophy"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $contadores_rendimiento['excelente']; ?></h3>
                            <p>Logro Destacado (AD)</p>
                        </div>
                    </div>
                    <div class="stat-card blue">
                        <div class="icon"><i class="fas fa-thumbs-up"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $contadores_rendimiento['bueno']; ?></h3>
                            <p>Logro Esperado (A)</p>
                        </div>
                    </div>
                    <div class="stat-card orange">
                        <div class="icon"><i class="fas fa-clock"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $contadores_rendimiento['regular']; ?></h3>
                            <p>En Proceso (B)</p>
                        </div>
                    </div>
                    <div class="stat-card red">
                        <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $contadores_rendimiento['deficiente']; ?></h3>
                            <p>En Inicio (C)</p>
                        </div>
                    </div>
                </div>

                <!-- Resumen General -->
                <div class="card" style="margin-top: 20px;">
                    <div class="card-header">
                        <h3><i class="fas fa-chart-line"></i> Resumen General de Rendimiento</h3>
                        <span class="badge badge-primary">
                            Nivel Predominante: <?php echo htmlspecialchars($stats_generales['nivel_predominante']); ?>
                            (<?php echo htmlspecialchars($stats_generales['equivalencia_visual']); ?>)
                        </span>
                    </div>
                    <div class="card-content">
                        <div class="rendimiento-resumen">
                            <div class="rendimiento-indicador-logro">
                                <div class="nivel-badge <?php 
                                    $nivel = $stats_generales['nivel_predominante'];
                                    echo ($nivel == 'AD') ? 'green' : (($nivel == 'A') ? 'blue' : (($nivel == 'B') ? 'orange' : 'red')); 
                                ?>">
                                    <span
                                        class="nivel-letra"><?php echo htmlspecialchars($stats_generales['nivel_predominante']); ?></span>
                                    <span class="nivel-descripcion">
                                        <?php 
                                        switch($stats_generales['nivel_predominante']) {
                                            case 'AD': echo 'Logro Destacado'; break;
                                            case 'A': echo 'Logro Esperado'; break;
                                            case 'B': echo 'En Proceso'; break;
                                            case 'C': echo 'En Inicio'; break;
                                            default: echo 'Sin Evaluar';
                                        }
                                        ?>
                                    </span>
                                    <span
                                        class="nivel-rango"><?php echo htmlspecialchars($stats_generales['equivalencia_visual']); ?></span>
                                </div>
                            </div>
                            <div class="rendimiento-mensaje">
                                <p><?php echo htmlspecialchars($stats_generales['descripcion_logro'] ?? 'Evaluación en curso'); ?>
                                </p>
                                <div class="rendimiento-stats">
                                    <span><strong><?php echo $stats_generales['total_hijos']; ?></strong> hijos
                                        monitoreados</span>
                                    <span><strong><?php echo ucfirst($periodoFiltro); ?></strong> evaluado</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Rendimiento Detallado por Hijo -->
            <div class="card" id="rendimiento-detallado">
                <div class="card-header">
                    <h3><i class="fas fa-list-alt"></i> Rendimiento Detallado por Hijo</h3>
                </div>
                <div class="card-content">
                    <?php if (!empty($rendimiento_detallado)): ?>
                    <div class="rendimiento-hijos-grid">
                        <?php foreach ($rendimiento_detallado as $dni => $datos): ?>
                        <div class="hijo-rendimiento-card">
                            <div class="hijo-header">
                                <div class="hijo-info">
                                    <h4><?php echo htmlspecialchars($datos['info']['nombres'] . ' ' . $datos['info']['apellidos']); ?>
                                    </h4>
                                    <span
                                        class="grado"><?php echo htmlspecialchars($datos['info']['grado'] . ' - ' . $datos['info']['seccion']); ?></span>
                                </div>
                                <div class="tendencia-indicator">
                                    <?php if ($datos['tendencia'] == 'mejorando'): ?>
                                    <i class="fas fa-arrow-up text-success" title="Mejorando"></i>
                                    <?php elseif ($datos['tendencia'] == 'empeorando'): ?>
                                    <i class="fas fa-arrow-down text-danger" title="Descendiendo"></i>
                                    <?php else: ?>
                                    <i class="fas fa-minus text-warning" title="Estable"></i>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="rendimiento-principal-logro">
                                <div class="nivel-predominante-display">
                                    <div class="nivel-badge-grande <?php 
                                        $nivel = $datos['nivel_predominante'];
                                        echo ($nivel == 'AD') ? 'green' : (($nivel == 'A') ? 'blue' : (($nivel == 'B') ? 'orange' : 'red')); 
                                    ?>">
                                        <span
                                            class="nivel-letra-grande"><?php echo htmlspecialchars($datos['nivel_predominante']); ?></span>
                                    </div>
                                    <div class="nivel-info">
                                        <span
                                            class="nivel-titulo"><?php echo htmlspecialchars($datos['nivel_rendimiento']['nivel']); ?></span>
                                        <span
                                            class="nivel-equivalencia"><?php echo htmlspecialchars($datos['equivalencia_visual']); ?></span>
                                    </div>
                                </div>
                            </div>

                            <!-- Distribución de Logros -->
                            <div class="distribucion-logros">
                                <h5>Distribución de Calificaciones:</h5>
                                <div class="logros-badges">
                                    <span class="logro-badge green" title="Logro Destacado">
                                        AD: <?php echo $datos['distribucion_logros']['AD']; ?>
                                    </span>
                                    <span class="logro-badge blue" title="Logro Esperado">
                                        A: <?php echo $datos['distribucion_logros']['A']; ?>
                                    </span>
                                    <span class="logro-badge orange" title="En Proceso">
                                        B: <?php echo $datos['distribucion_logros']['B']; ?>
                                    </span>
                                    <span class="logro-badge red" title="En Inicio">
                                        C: <?php echo $datos['distribucion_logros']['C']; ?>
                                    </span>
                                </div>
                            </div>

                            <div class="estadisticas-hijo">
                                <div class="stat">
                                    <span class="stat-value"><?php echo count($datos['cursos']); ?></span>
                                    <span class="stat-label">Cursos</span>
                                </div>
                                <div class="stat">
                                    <span class="stat-value"><?php echo $datos['cursos_aprobados']; ?></span>
                                    <span class="stat-label">Con Logro</span>
                                </div>
                                <div class="stat">
                                    <span class="stat-value"><?php echo $datos['cursos_desaprobados']; ?></span>
                                    <span class="stat-label">En Proceso</span>
                                </div>
                                <div class="stat">
                                    <span class="stat-value"><?php echo $datos['total_notas']; ?></span>
                                    <span class="stat-label">Evaluaciones</span>
                                </div>
                            </div>

                            <div class="mensaje-rendimiento">
                                <p><?php echo htmlspecialchars($datos['mensaje_rendimiento']); ?></p>
                            </div>

                            <div class="acciones-hijo">
                                <button class="btn btn-primary btn-sm" onclick="toggleCursos('<?php echo $dni; ?>')">
                                    <i class="fas fa-eye"></i> Ver Cursos
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-chart-line"></i>
                        <h3>Sin datos de rendimiento</h3>
                        <p>No hay información de rendimiento disponible para el período seleccionado.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Análisis por Curso -->
            <div class="card" id="analisis-cursos">
                <div class="card-header">
                    <h3><i class="fas fa-book"></i> Análisis Detallado por Curso</h3>
                </div>
                <div class="card-content">
                    <?php if (!empty($rendimiento_detallado)): ?>
                    <?php foreach ($rendimiento_detallado as $dni => $datos): ?>
                    <div class="cursos-detalle" id="cursos-<?php echo $dni; ?>" style="display: none;">
                        <h4 class="estudiante-nombre">
                            <i class="fas fa-user"></i>
                            <?php echo htmlspecialchars($datos['info']['nombres'] . ' ' . $datos['info']['apellidos']); ?>
                        </h4>

                        <?php if (!empty($datos['cursos'])): ?>
                        <div class="cursos-grid">
                            <?php foreach ($datos['cursos'] as $curso): ?>
                            <div class="curso-card">
                                <div class="curso-header">
                                    <h5><?php echo htmlspecialchars($curso['nombre']); ?></h5>
                                    <span class="badge <?php 
                                        echo ($curso['estado'] == 'Aprobado') ? 'badge-success' : 
                                             (($curso['estado'] == 'En Proceso') ? 'badge-warning' : 'badge-danger'); 
                                    ?>">
                                        <?php echo htmlspecialchars($curso['estado']); ?>
                                    </span>
                                </div>

                                <div class="curso-stats">
                                    <div class="curso-logro">
                                        <div class="nivel-badge-curso <?php 
                                            $nivel = $curso['nivel_predominante'];
                                            echo ($nivel == 'AD') ? 'green' : (($nivel == 'A') ? 'blue' : (($nivel == 'B') ? 'orange' : 'red')); 
                                        ?>">
                                            <span
                                                class="nivel-letra"><?php echo htmlspecialchars($curso['nivel_predominante']); ?></span>
                                        </div>
                                        <div class="nivel-descripcion-curso">
                                            <span
                                                class="nivel-titulo-curso"><?php echo htmlspecialchars($curso['nivel_rendimiento']['nivel']); ?></span>
                                            <span
                                                class="nivel-rango-curso"><?php echo htmlspecialchars($curso['equivalencia_visual']); ?></span>
                                        </div>
                                    </div>

                                    <div class="curso-progreso">
                                        <div class="progreso-info">
                                            <span>Progreso: <?php echo $curso['progreso']; ?>%</span>
                                            <span><?php echo $curso['total_notas']; ?>/<?php echo $curso['total_sesiones']; ?>
                                                sesiones</span>
                                        </div>
                                        <div class="progress-bar">
                                            <div class="progress-fill"
                                                style="width: <?php echo $curso['progreso']; ?>%"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-book"></i>
                            <p>No hay cursos registrados para este estudiante.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Estadísticas Avanzadas -->
            <div class="card" id="estadisticas">
                <div class="card-header">
                    <h3><i class="fas fa-chart-bar"></i> Estadísticas Avanzadas</h3>
                </div>
                <div class="card-content">
                    <div class="estadisticas-avanzadas">
                        <div class="grafico-rendimiento">
                            <h4>Distribución de Niveles de Logro</h4>
                            <div class="barras-rendimiento">
                                <?php
                                $niveles = [
                                    'excelente' => ['nombre' => 'Logro Destacado (AD)', 'color' => 'green'],
                                    'bueno' => ['nombre' => 'Logro Esperado (A)', 'color' => 'blue'],
                                    'regular' => ['nombre' => 'En Proceso (B)', 'color' => 'orange'],
                                    'deficiente' => ['nombre' => 'En Inicio (C)', 'color' => 'red']
                                ];
                                $total_hijos = array_sum($contadores_rendimiento);
                                foreach ($contadores_rendimiento as $nivel => $cantidad):
                                    $porcentaje = $total_hijos > 0 ? round(($cantidad / $total_hijos) * 100, 1) : 0;
                                ?>
                                <div class="barra-item">
                                    <span class="barra-label"><?php echo $niveles[$nivel]['nombre']; ?></span>
                                    <div class="barra-container">
                                        <div class="barra-fill <?php echo $niveles[$nivel]['color']; ?>"
                                            style="width: <?php echo $porcentaje; ?>%"></div>
                                    </div>
                                    <span class="barra-valor"><?php echo $cantidad; ?>
                                        (<?php echo $porcentaje; ?>%)</span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="resumen-estadistico">
                            <h4>Resumen Estadístico</h4>
                            <div class="estadisticas-grid">
                                <div class="estadistica-item">
                                    <div class="estadistica-icono blue">
                                        <i class="fas fa-users"></i>
                                    </div>
                                    <div class="estadistica-info">
                                        <span
                                            class="estadistica-valor"><?php echo $stats_generales['total_hijos']; ?></span>
                                        <span class="estadistica-label">Total de Hijos</span>
                                    </div>
                                </div>

                                <div class="estadistica-item">
                                    <div class="estadistica-icono green">
                                        <i class="fas fa-chart-line"></i>
                                    </div>
                                    <div class="estadistica-info">
                                        <span
                                            class="estadistica-valor"><?php echo htmlspecialchars($stats_generales['nivel_predominante']); ?></span>
                                        <span class="estadistica-label">Nivel Predominante</span>
                                    </div>
                                </div>

                                <div class="estadistica-item">
                                    <div class="estadistica-icono orange">
                                        <i class="fas fa-book"></i>
                                    </div>
                                    <div class="estadistica-info">
                                        <span
                                            class="estadistica-valor"><?php echo $estadisticas_avanzadas['cursos_totales']; ?></span>
                                        <span class="estadistica-label">Cursos Matriculados</span>
                                    </div>
                                </div>

                                <div class="estadistica-item">
                                    <div class="estadistica-icono purple">
                                        <i class="fas fa-clipboard-list"></i>
                                    </div>
                                    <div class="estadistica-info">
                                        <span
                                            class="estadistica-valor"><?php echo $estadisticas_avanzadas['notas_totales']; ?></span>
                                        <span class="estadistica-label">Evaluaciones Registradas</span>
                                    </div>
                                </div>

                                <div class="estadistica-item">
                                    <div
                                        class="estadistica-icono <?php echo $estadisticas_avanzadas['tasa_logro_esperado'] >= 70 ? 'green' : ($estadisticas_avanzadas['tasa_logro_esperado'] >= 50 ? 'orange' : 'red'); ?>">
                                        <i class="fas fa-percentage"></i>
                                    </div>
                                    <div class="estadistica-info">
                                        <span
                                            class="estadistica-valor"><?php echo $estadisticas_avanzadas['tasa_logro_esperado']; ?>%</span>
                                        <span class="estadistica-label">Tasa de Logro Esperado</span>
                                    </div>
                                </div>

                                <div class="estadistica-item">
                                    <div class="estadistica-icono info">
                                        <i class="fas fa-calendar-alt"></i>
                                    </div>
                                    <div class="estadistica-info">
                                        <span class="estadistica-valor"><?php echo ucfirst($periodoFiltro); ?></span>
                                        <span class="estadistica-label">Período Evaluado</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recomendaciones y Alertas -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-lightbulb"></i> Recomendaciones y Alertas</h3>
                </div>
                <div class="card-content">
                    <div class="recomendaciones-container">
                        <?php if (!empty($alertas)): ?>
                        <div class="alertas-section">
                            <h4><i class="fas fa-exclamation-circle"></i> Alertas Importantes</h4>
                            <div class="alertas-lista">
                                <?php foreach ($alertas as $alerta): ?>
                                <div class="alerta-item <?php echo $alerta['tipo']; ?>">
                                    <i class="fas fa-<?php echo $alerta['icono']; ?>"></i>
                                    <span><?php echo $alerta['mensaje']; ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($recomendaciones)): ?>
                        <div class="recomendaciones-section">
                            <h4><i class="fas fa-lightbulb"></i> Recomendaciones</h4>
                            <div class="recomendaciones-lista">
                                <?php foreach ($recomendaciones as $recomendacion): ?>
                                <div class="recomendacion-item <?php echo $recomendacion['tipo']; ?>">
                                    <i class="fas fa-<?php echo $recomendacion['icono']; ?>"></i>
                                    <span><?php echo $recomendacion['mensaje']; ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (empty($alertas) && empty($recomendaciones)): ?>
                        <div class="empty-state">
                            <i class="fas fa-check-circle"></i>
                            <h3>Todo en orden</h3>
                            <p>No hay alertas ni recomendaciones en este momento.</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Scripts -->
    <script>
    // Toggle visibility de cursos por hijo
    function toggleCursos(dniAlumno) {
        const cursosDiv = document.getElementById('cursos-' + dniAlumno);
        if (cursosDiv) {
            if (cursosDiv.style.display === 'none' || cursosDiv.style.display === '') {
                // Ocultar todos los demás cursos
                document.querySelectorAll('.cursos-detalle').forEach(div => {
                    div.style.display = 'none';
                });
                // Mostrar el seleccionado
                cursosDiv.style.display = 'block';
                // Hacer scroll al elemento
                cursosDiv.scrollIntoView({
                    behavior: 'smooth',
                    block: 'nearest'
                });
            } else {
                cursosDiv.style.display = 'none';
            }
        }
    }

    // Smooth scroll para navegación interna
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Auto-hide alerts después de 5 segundos
    setTimeout(function() {
        const alerts = document.querySelectorAll('.alert:not(.alert-info)');
        alerts.forEach(alert => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 5000);

    // Animaciones de entrada para las tarjetas
    document.addEventListener('DOMContentLoaded', function() {
        const cards = document.querySelectorAll('.hijo-rendimiento-card, .curso-card');
        cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            setTimeout(() => {
                card.style.transition = 'opacity 0.5s, transform 0.5s';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, index * 100);
        });
    });

    // Confirmación antes de limpiar filtros
    document.querySelector('.btn-info[href*="PHP_SELF"]')?.addEventListener('click', function(e) {
        if (window.location.search) {
            if (!confirm('¿Está seguro de que desea limpiar todos los filtros?')) {
                e.preventDefault();
            }
        }
    });

    // Imprimir reporte
    function imprimirReporte() {
        window.print();
    }

    // Exportar datos (función básica)
    function exportarDatos() {
        const periodo = '<?php echo $periodoFiltro; ?>';
        window.location.href = 'exportar_rendimiento.php?periodo=' + periodo;
    }

    // Tooltip simple
    document.querySelectorAll('[title]').forEach(element => {
        element.addEventListener('mouseenter', function() {
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip-custom';
            tooltip.textContent = this.getAttribute('title');
            document.body.appendChild(tooltip);

            const rect = this.getBoundingClientRect();
            tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
            tooltip.style.top = rect.top - tooltip.offsetHeight - 5 + 'px';

            this._tooltip = tooltip;
        });

        element.addEventListener('mouseleave', function() {
            if (this._tooltip) {
                this._tooltip.remove();
                this._tooltip = null;
            }
        });
    });

    // Actualizar página cada 5 minutos para datos frescos
    setTimeout(function() {
        location.reload();
    }, 300000); // 5 minutos

    // Manejo de errores de carga de imágenes
    document.querySelectorAll('img').forEach(img => {
        img.addEventListener('error', function() {
            this.style.display = 'none';
        });
    });

    // Validación de formulario de filtros
    const filtroForm = document.getElementById('filtro-form');
    if (filtroForm) {
        filtroForm.addEventListener('submit', function() {
            // Mostrar indicador de carga
            const loadingDiv = document.createElement('div');
            loadingDiv.className = 'loading-overlay';
            loadingDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cargando datos...';
            document.body.appendChild(loadingDiv);
        });
    }
    </script>

    <style>
    /* Estilos adicionales para tooltips */
    .tooltip-custom {
        position: fixed;
        background: rgba(0, 0, 0, 0.8);
        color: white;
        padding: 5px 10px;
        border-radius: 4px;
        font-size: 12px;
        pointer-events: none;
        z-index: 10000;
        white-space: nowrap;
    }

    /* Loading overlay */
    .loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.9);
        display: flex;
        justify-content: center;
        align-items: center;
        font-size: 24px;
        z-index: 9999;
    }

    .loading-overlay i {
        margin-right: 10px;
        font-size: 32px;
    }

    /* Estilos para impresión */
    @media print {

        .sidebar,
        .filters,
        .acciones-hijo,
        .btn {
            display: none !important;
        }

        .main-content {
            margin-left: 0 !important;
            padding: 20px !important;
        }

        .card {
            page-break-inside: avoid;
            box-shadow: none !important;
            border: 1px solid #ddd !important;
        }

        body {
            background: white !important;
        }
    }

    /* Responsive adicional */
    @media (max-width: 768px) {
        .rendimiento-hijos-grid {
            grid-template-columns: 1fr;
        }

        .cursos-grid {
            grid-template-columns: 1fr;
        }

        .estadisticas-grid {
            grid-template-columns: 1fr;
        }

        .filters form {
            flex-direction: column;
        }

        .filter-group {
            width: 100%;
            margin-bottom: 10px;
        }
    }
    </style>

</body>

</html>