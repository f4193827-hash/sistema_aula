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

// Obtener hijos con estadísticas completas (usando el controlador)
$resultadoHijos = $tutorController->obtenerHijosConEstadisticas($dniTutor, $filtros);
$hijos = $resultadoHijos['exito'] ? $resultadoHijos['hijos'] : [];

// Obtener lista básica de hijos para el filtro (sin filtrar)
$resultadoListaHijos = $tutorController->obtenerHijos($dniTutor);
$listaHijos = $resultadoListaHijos['exito'] ? $resultadoListaHijos['hijos'] : [];

// Obtener estadísticas generales
$resultadoEstadisticas = $tutorController->obtenerEstadisticasGeneralesHijos($dniTutor);
$estadisticas = $resultadoEstadisticas['exito'] ? $resultadoEstadisticas['estadisticas'] : [];

// Si hay un hijo filtrado, recalcular estadísticas solo para ese hijo
if (!empty($filtros['hijo_dni']) && !empty($hijos)) {
    $hijoFiltrado = $hijos[0];
    $estadisticas = [
        'total_hijos' => 1,
        'hijos_aprobados' => $hijoFiltrado['estado'] === 'Aprobado' ? 1 : 0,
        'hijos_en_riesgo' => $hijoFiltrado['estado'] === 'En riesgo' ? 1 : 0,
        'promedio_general' => $hijoFiltrado['promedio'],
        'total_cursos' => $hijoFiltrado['total_cursos'],
        'total_notas' => $hijoFiltrado['total_notas']
    ];
}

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

// FUNCIONES AGREGADAS: Convertir nota numérica a letra
function convertirNotaALetra($valorNota)
{
    if ($valorNota >= 18 && $valorNota <= 20) {
        return 'AD'; // Logro destacado
    } elseif ($valorNota >= 14 && $valorNota < 18) {
        return 'A';  // Logro esperado
    } elseif ($valorNota >= 11 && $valorNota < 14) {
        return 'B';  // En proceso
    } elseif ($valorNota >= 0 && $valorNota < 11) {
        return 'C';  // En inicio
    }
    return '-'; // Valor inválido
}

function obtenerClaseNotaLetra($notaLetra)
{
    switch ($notaLetra) {
        case 'AD':
            return 'nota-ad';
        case 'A':
            return 'nota-a';
        case 'B':
            return 'nota-b';
        case 'C':
            return 'nota-c';
        default:
            return 'nota-default';
    }
}

function obtenerDescripcionNota($notaLetra)
{
    switch ($notaLetra) {
        case 'AD':
            return 'Logro Destacado';
        case 'A':
            return 'Logro Esperado';
        case 'B':
            return 'En Proceso';
        case 'C':
            return 'En Inicio';
        default:
            return 'Sin calificar';
    }
}

// Función para obtener el color del icono según el nivel
function obtenerIconoNivel($notaLetra)
{
    switch ($notaLetra) {
        case 'AD':
            return '<i class="fas fa-trophy" style="color: #9b59b6;"></i>';
        case 'A':
            return '<i class="fas fa-star" style="color: #3498db;"></i>';
        case 'B':
            return '<i class="fas fa-chart-line" style="color: #f39c12;"></i>';
        case 'C':
            return '<i class="fas fa-seedling" style="color: #e74c3c;"></i>';
        default:
            return '<i class="fas fa-question" style="color: #95a5a6;"></i>';
    }
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Hijos - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard_docente.css">
    <link rel="stylesheet" href="../styles/mis_hijos.css">
    <style>
    /* Estilos para las notas en letras */
    .nota-letra-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 8px 16px;
        border-radius: 25px;
        font-weight: bold;
        font-size: 16px;
        text-align: center;
        min-width: 60px;
        letter-spacing: 1px;
    }

    .nota-ad {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        box-shadow: 0 2px 8px rgba(102, 126, 234, 0.3);
    }

    .nota-a {
        background: linear-gradient(135deg, #48c6ef 0%, #6f86d6 100%);
        color: white;
        box-shadow: 0 2px 8px rgba(72, 198, 239, 0.3);
    }

    .nota-b {
        background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
        color: #d35400;
        box-shadow: 0 2px 8px rgba(252, 182, 159, 0.3);
    }

    .nota-c {
        background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
        color: #c0392b;
        box-shadow: 0 2px 8px rgba(255, 154, 158, 0.3);
    }

    .nota-default {
        background: #ecf0f1;
        color: #7f8c8d;
    }

    .nota-letra-badge[title] {
        cursor: help;
        position: relative;
    }

    .nota-letra-badge:hover {
        transform: scale(1.05);
        transition: transform 0.2s ease;
    }

    /* Ajuste para las estadísticas de notas */
    .notas-detalle {
        margin-top: 15px;
        padding-top: 15px;
        border-top: 1px solid #eee;
    }

    .nivel-descripcion {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        margin-top: 5px;
        color: #7f8c8d;
    }

    .stat-item .nota-letra-badge {
        margin-top: 5px;
    }

    /* Ocultar rangos numéricos */
    .nota-rango {
        display: none !important;
    }

    /* Modificar visualización de últimas notas */
    .nota-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px;
        background: #f8f9fa;
        border-radius: 8px;
        margin-bottom: 8px;
    }

    .nota-item .nota-valor {
        min-width: 60px;
        text-align: center;
    }
    </style>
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
                <li><a href="dashboard_tutor.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="mis_hijos.php" class="active"><i class="fas fa-child"></i> Mis Hijos</a></li>
                <li><a href="analisis_cursos.php"><i class="fas fa-book"></i> Análisis por Curso</a></li>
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
                <h1><i class="fas fa-child"></i> Mis Hijos</h1>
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

            <?php if (!empty($estadisticas) && $estadisticas['total_hijos'] > 0): ?>
            <!-- Estadísticas Principales -->
            <div class="stats-container">
                <div class="stats-grid">
                    <div class="stat-card blue">
                        <div class="icon"><i class="fas fa-child"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $estadisticas['total_hijos']; ?></h3>
                            <p><?php echo $estadisticas['total_hijos'] == 1 ? 'Hijo' : 'Hijos'; ?>
                                <?php echo !empty($filtros['hijo_dni']) ? 'Seleccionado' : 'Total'; ?>
                            </p>
                        </div>
                    </div>
                    <div class="stat-card green">
                        <div class="icon"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $estadisticas['hijos_aprobados']; ?></h3>
                            <p>Hijos Aprobados</p>
                        </div>
                    </div>
                    <div class="stat-card orange">
                        <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $estadisticas['hijos_en_riesgo']; ?></h3>
                            <p>Hijos en Riesgo</p>
                        </div>
                    </div>
                    <div class="stat-card purple">
                        <div class="icon"><i class="fas fa-chart-line"></i></div>
                        <div class="stat-card-content">
                            <h3>
                                <?php
                                    $nivelGeneral = convertirNotaALetra($estadisticas['promedio_general']);
                                    echo $nivelGeneral;
                                    ?>
                            </h3>
                            <p>Nivel General</p>
                        </div>
                    </div>
                    <div class="stat-card teal">
                        <div class="icon"><i class="fas fa-book"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $estadisticas['total_cursos']; ?></h3>
                            <p>Total Cursos</p>
                        </div>
                    </div>
                    <div class="stat-card red">
                        <div class="icon"><i class="fas fa-edit"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $estadisticas['total_notas']; ?></h3>
                            <p>Total Notas</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filtros -->
            <?php if (count($listaHijos) > 1): ?>
            <div class="filters">
                <form method="GET" id="filtro-form">
                    <div class="filter-group">
                        <label><i class="fas fa-child"></i> Seleccionar Hijo:</label>
                        <select name="hijo_dni" onchange="document.getElementById('filtro-form').submit()">
                            <option value="">Todos los hijos (<?php echo count($listaHijos); ?>)</option>
                            <?php foreach ($listaHijos as $hijo): ?>
                            <option value="<?php echo $hijo['dni']; ?>"
                                <?php echo $filtros['hijo_dni'] == $hijo['dni'] ? 'selected' : ''; ?>>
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
            <?php endif; ?>

            <!-- Tarjetas de Hijos -->
            <div class="hijos-grid">
                <?php foreach ($hijos as $hijoData):
                        $hijo = $hijoData['info'];
                        $nivelHijo = convertirNotaALetra($hijoData['promedio']);
                        $claseNivel = obtenerClaseNotaLetra($nivelHijo);
                        $descripcionNivel = obtenerDescripcionNota($nivelHijo);
                        ?>
                <div class="hijo-card" data-estado="<?php echo $hijoData['estado']; ?>">
                    <div class="hijo-header">
                        <div class="hijo-avatar">
                            <?php echo strtoupper(substr($hijo['nombres'], 0, 1) . substr($hijo['apellidos'], 0, 1)); ?>
                        </div>
                        <div class="hijo-info">
                            <h3><?php echo htmlspecialchars($hijo['nombres'] . ' ' . $hijo['apellidos']); ?></h3>
                            <p class="hijo-grado">
                                <?php echo htmlspecialchars($hijo['grado'] . ' - ' . $hijo['seccion']); ?>
                            </p>
                        </div>
                        <div class="hijo-status">
                            <span
                                class="badge <?php echo $hijoData['estado'] == 'Aprobado' ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo $hijoData['estado']; ?>
                            </span>
                        </div>
                    </div>

                    <div class="hijo-stats">
                        <div class="stat-row">
                            <div class="stat-item">
                                <i class="fas fa-book"></i>
                                <span class="stat-label">Cursos</span>
                                <span class="stat-value"><?php echo $hijoData['total_cursos']; ?></span>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-chart-line"></i>
                                <span class="stat-label">Nivel</span>
                                <span class="nota-letra-badge <?php echo $claseNivel; ?>"
                                    title="<?php echo $descripcionNivel; ?>">
                                    <?php echo $nivelHijo; ?>
                                </span>
                                <div class="nivel-descripcion">
                                    <?php echo obtenerIconoNivel($nivelHijo); ?>
                                    <span><?php echo $descripcionNivel; ?></span>
                                </div>
                            </div>
                            <div class="stat-item">
                                <i class="fas fa-edit"></i>
                                <span class="stat-label">Notas</span>
                                <span
                                    class="stat-value"><?php echo $hijoData['estadisticas_notas']['total_notas']; ?></span>
                            </div>
                        </div>

                        <?php if ($hijoData['estadisticas_notas']['total_notas'] > 0): ?>
                        <div class="notas-detalle">
                            <!-- Rango de notas eliminado según normativa MINEDU -->
                            <div class="notas-aprobacion">
                                <div class="aprobadas">
                                    <i class="fas fa-check"></i>
                                    <?php echo $hijoData['estadisticas_notas']['notas_aprobadas']; ?> logradas
                                </div>
                                <div class="desaprobadas">
                                    <i class="fas fa-seedling"></i>
                                    <?php echo $hijoData['estadisticas_notas']['notas_desaprobadas']; ?> en proceso
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($hijoData['ultimas_notas'])): ?>
                    <div class="ultimas-notas">
                        <h4><i class="fas fa-history"></i> Últimas Calificaciones</h4>
                        <div class="notas-lista">
                            <?php foreach ($hijoData['ultimas_notas'] as $nota):
                                            $notaLetra = convertirNotaALetra($nota['valor_nota']);
                                            $claseNotaItem = obtenerClaseNotaLetra($notaLetra);
                                            $descripcionNotaItem = obtenerDescripcionNota($notaLetra);
                                            ?>
                            <div class="nota-item">
                                <div class="nota-info">
                                    <span class="curso"><?php echo htmlspecialchars($nota['curso']); ?></span>
                                    <span class="sesion">Sesión <?php echo $nota['numero_sesion']; ?></span>
                                </div>
                                <div class="nota-valor">
                                    <span class="nota-letra-badge <?php echo $claseNotaItem; ?>"
                                        title="<?php echo $descripcionNotaItem; ?>">
                                        <?php echo $notaLetra; ?>
                                    </span>
                                </div>
                                <div class="nota-fecha">
                                    <?php echo date('d/m/Y', strtotime($nota['fecha_registro'])); ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div class="hijo-actions">
                        <a href="analisis_cursos.php?hijo_dni=<?php echo $hijo['dni']; ?>" class="btn btn-primary">
                            <i class="fas fa-chart-bar"></i> Ver Análisis
                        </a>
                        <a href="rendimiento.php?hijo_dni=<?php echo $hijo['dni']; ?>" class="btn btn-secondary">
                            <i class="fas fa-trophy"></i> Ver Rendimiento
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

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

    <script src="../scripts/mis_hijos.js"></script>
</body>

</html>