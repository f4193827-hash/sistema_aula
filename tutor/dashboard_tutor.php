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

// Obtener todas las estadísticas
$resultadoEstadisticas = $tutorController->obtenerEstadisticasGenerales($dniTutor);
$stats = $resultadoEstadisticas['exito'] ? $resultadoEstadisticas['estadisticas'] : [];

// Obtener lista de hijos
$resultadoHijos = $tutorController->obtenerHijos($dniTutor);
$hijos = $resultadoHijos['exito'] ? $resultadoHijos['hijos'] : [];

// Obtener alertas de bajo rendimiento
$resultadoAlertas = $tutorController->obtenerAlertasBajoRendimiento($dniTutor);
$hijosConBajoRendimiento = $resultadoAlertas['exito'] ? $resultadoAlertas['alertas'] : [];

// Obtener notas recientes
$resultadoNotasRecientes = $tutorController->obtenerNotasRecientes($dniTutor, 5);
$notasRecientes = $resultadoNotasRecientes['exito'] ? $resultadoNotasRecientes['notas'] : [];

// Obtener alertas generales
$resultadoAlertasGenerales = $tutorController->obtenerAlertas($dniTutor);
$alertasGenerales = $resultadoAlertasGenerales['exito'] ? $resultadoAlertasGenerales['alertas'] : [];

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

// FUNCIÓN AGREGADA: Convertir nota numérica a letra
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

// FUNCIÓN AGREGADA: Obtener clase CSS según nota letra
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

// FUNCIÓN AGREGADA: Obtener descripción de la nota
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
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Tutor - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/dashboard_docente.css">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/tutor.css">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/director.css">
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

    /* Tooltip para descripción */
    .nota-letra-badge[title] {
        cursor: help;
        position: relative;
    }

    /* Mejora en tabla de notas recientes */
    .notas-recientes-table table td {
        vertical-align: middle;
    }

    /* Animación hover */
    .nota-letra-badge:hover {
        transform: scale(1.05);
        transition: transform 0.2s ease;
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
                <li><a href="dashboard_tutor.php" class="active"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                </li>
                <li><a href="mis_hijos.php"><i class="fas fa-child"></i> Mis Hijos</a></li>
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
                <h1><i class="fas fa-user-friends"></i> Panel del Tutor</h1>
                <div class="user-info">
                    <span>Bienvenido, <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></span>
                    <div class="user-avatar"><?php echo strtoupper(substr(obtenerNombreCompleto($usuario), 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Alertas Generales -->
            <?php if (!empty($alertasGenerales)): ?>
            <div style="margin-bottom: 20px;">
                <?php foreach ($alertasGenerales as $alerta): ?>
                <div class="alert-box <?php echo $alerta['tipo']; ?>">
                    <i class="fas fa-<?php echo $alerta['icono']; ?>"></i>
                    <div style="flex: 1;">
                        <strong><?php echo htmlspecialchars($alerta['titulo']); ?></strong>
                        <br>
                        <span><?php echo htmlspecialchars($alerta['mensaje']); ?></span>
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
                        <div class="icon"><i class="fas fa-child"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['hijos']['total_hijos'] ?? 0; ?></h3>
                            <p>Mis Hijos</p>
                        </div>
                    </div>
                    <div class="stat-card green">
                        <div class="icon"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['hijos']['hijos_aprobados'] ?? 0; ?></h3>
                            <p>Hijos Aprobados</p>
                        </div>
                    </div>
                    <div class="stat-card orange">
                        <div class="icon"><i class="fas fa-chart-line"></i></div>
                        <div class="stat-card-content">
                            <h3>
                                <?php
                                $promedioGeneral = $stats['notas']['promedio_general'] ?? 0;
                                echo convertirNotaALetra($promedioGeneral);
                                ?>
                            </h3>
                            <p>Nivel General</p>
                        </div>
                    </div>
                    <div class="stat-card red">
                        <div class="icon"><i class="fas fa-exclamation-triangle"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['hijos']['hijos_riesgo'] ?? 0; ?></h3>
                            <p>Hijos en Riesgo</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Estadísticas Secundarias -->
            <div class="stats-container">
                <div class="stats-grid">
                    <div class="stat-card blue">
                        <div class="icon"><i class="fas fa-book"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['cursos']['total_cursos'] ?? 0; ?></h3>
                            <p>Total Cursos</p>
                        </div>
                    </div>
                    <div class="stat-card green">
                        <div class="icon"><i class="fas fa-edit"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['notas']['notas_semana'] ?? 0; ?></h3>
                            <p>Notas Esta Semana</p>
                        </div>
                    </div>
                    <div class="stat-card orange">
                        <div class="icon"><i class="fas fa-clock"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['rendimiento']['evaluaciones_pendientes'] ?? 0; ?></h3>
                            <p>Evaluaciones Pendientes</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Resumen de Hijos -->
            <?php if (!empty($hijos)): ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-users"></i> Resumen de Mis Hijos</h3>
                    <span class="badge badge-primary"><?php echo count($hijos); ?> hijo(s)</span>
                </div>
                <div class="card-content">
                    <div class="hijos-grid">
                        <?php foreach ($hijos as $hijo): ?>
                        <div class="hijo-card">
                            <div class="hijo-header">
                                <div class="hijo-info">
                                    <h4><?php echo htmlspecialchars($hijo['nombres'] . ' ' . $hijo['apellidos']); ?>
                                    </h4>
                                    <p><?php echo htmlspecialchars($hijo['grado'] . ' - ' . $hijo['seccion']); ?></p>
                                </div>
                                <div>
                                    <?php
                                            $promedio = $hijo['promedio_general'];
                                            $notaLetra = convertirNotaALetra($promedio);
                                            $claseNota = obtenerClaseNotaLetra($notaLetra);
                                            $descripcion = obtenerDescripcionNota($notaLetra);
                                            ?>
                                    <div class="nota-letra-badge <?php echo $claseNota; ?>"
                                        title="<?php echo $descripcion; ?>">
                                        <strong><?php echo $notaLetra; ?></strong>
                                    </div>
                                </div>
                            </div>
                            <div class="hijo-stats">
                                <div class="hijo-stat-item">
                                    <div class="value"><?php echo $hijo['total_cursos']; ?></div>
                                    <div class="label">Cursos</div>
                                </div>
                                <div class="hijo-stat-item">
                                    <div class="value"><?php echo $hijo['total_notas']; ?></div>
                                    <div class="label">Notas</div>
                                </div>
                                <div class="hijo-stat-item">
                                    <div class="value">
                                        <?php echo $promedio >= 11 ? '<i class="fas fa-check" style="color: #27ae60;"></i>' : '<i class="fas fa-times" style="color: #e74c3c;"></i>'; ?>
                                    </div>
                                    <div class="label">Estado</div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Notas Recientes -->
            <?php if (!empty($notasRecientes)): ?>
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> Notas Recientes</h3>
                </div>
                <div class="card-content">
                    <div class="notas-recientes-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Alumno</th>
                                    <th>Curso</th>
                                    <th>Grado/Sección</th>
                                    <th>Sesión</th>
                                    <th>Calificación</th>
                                    <th>Fecha</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($notasRecientes as $nota): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($nota['alumno_nombres'] . ' ' . $nota['alumno_apellidos']); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($nota['curso_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($nota['grado'] . ' - ' . $nota['seccion']); ?></td>
                                    <td>Sesión <?php echo $nota['numero_sesion']; ?></td>
                                    <td>
                                        <?php
                                                // Usar nota_letra de la BD si existe, sino convertir
                                                $notaLetra = !empty($nota['nota_letra']) ? $nota['nota_letra'] : convertirNotaALetra($nota['valor_nota']);
                                                $claseNota = obtenerClaseNotaLetra($notaLetra);
                                                $descripcion = obtenerDescripcionNota($notaLetra);
                                                ?>
                                        <span class="nota-letra-badge <?php echo $claseNota; ?>"
                                            title="<?php echo $descripcion; ?>">
                                            <strong><?php echo $notaLetra; ?></strong>
                                        </span>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($nota['fecha_registro'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Alertas de Bajo Rendimiento -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-bell"></i> Alertas y Notificaciones</h3>
                </div>
                <div class="card-content">
                    <?php if (!empty($hijosConBajoRendimiento)): ?>
                    <?php foreach ($hijosConBajoRendimiento as $hijo): ?>
                    <div class="alert-box warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <div style="flex: 1;">
                            <strong>Atención: Bajo Rendimiento</strong>
                            <br>
                            <span><?php echo htmlspecialchars($hijo['nombres'] . ' ' . $hijo['apellidos']); ?>
                                (<?php echo htmlspecialchars($hijo['grado'] . ' - ' . $hijo['seccion']); ?>) -
                                Calificación: <?php echo convertirNotaALetra($hijo['promedio']); ?></span>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <div class="no-alerts">
                        <i class="fas fa-check-circle"></i>
                        <h4>¡Excelente!</h4>
                        <p>No hay alertas pendientes. Todos tus hijos mantienen un buen rendimiento académico.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Accesos Rápidos -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-rocket"></i> Accesos Rápidos</h3>
                </div>
                <div class="card-content">
                    <div class="quick-actions">
                        <a href="horarios.php" class="quick-action-btn blue">
                            <i class="fas fa-clock"></i>
                            <span>Ver horario</span>
                        </a>
                        <a href="comunicados_receptor.php" class="quick-action-btn orange">
                            <i class="fas fa-bullhorn"></i>
                            <span>Comunicados</span>
                        </a>
                        <a href="rendimiento.php" class="quick-action-btn green">
                            <i class="fas fa-trophy"></i>
                            <span>Rendimiento</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    // A   uto-hide alerts después de 5 segundos
    setT imeout(() => {
        cons t alerts = document.querySelectorAll('.alert');
        aler ts.forEach(alert => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        });
    }, 5000);

    // Animaciones de entrada para las tarjetas
    document.addEventListener('DOMContentLoaded', function() {
        cons t cards = document.querySelectorAll('.card, .stat-card');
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