<?php
// comunicados_receptor.php
require_once __DIR__ . '/../utilidades/SessionManager.php';
require_once __DIR__ . '/../controllers/UsuarioController.php';
require_once __DIR__ . '/../controllers/ComunicadoController.php';

// Manejar el logout directo
if (isset($_GET['logout']) && $_GET['logout'] == '1') {
    $usuarioController = new UsuarioController();
    $resultado = $usuarioController->cerrarSesion();
    header("Location: " . $resultado['ruta']);
    exit();
}

// Verificar acceso a la página
$sessionManager = verificarAccesoPagina('comunicados_receptor.php');
$usuarioController = new UsuarioController();
$comunicadoController = new ComunicadoController();

// Verificar que el usuario esté logueado
if (!$usuarioController->verificarSesionActiva()) {
    header('Location: ../index.php');
    exit;
}

// Verificar que sea tutor o docente
if (!$usuarioController->tieneAlgunRol(['tutor', 'docente'])) {
    $_SESSION['mensaje_error'] = 'No tienes permisos para acceder a esta página';
    header('Location: ../index.php');
    exit;
}

$usuario = $usuarioController->obtenerUsuarioActual();
$dni_usuario = $usuario['dni'];
$rol_usuario = $usuario['rol'];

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

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    // Marcar comunicado como leído
    if (isset($_GET['marcar_leido']) && !empty($_GET['marcar_leido'])) {
        $id_comunicado = (int) $_GET['marcar_leido'];
        $resultado = $comunicadoController->marcarComoLeido($id_comunicado, $dni_usuario);

        $_SESSION['mensaje'] = $resultado['mensaje'];
        $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'danger';

        header("Location: comunicados_receptor.php");
        exit();
    }

    // Marcar todos como leídos
    if (isset($_GET['marcar_todos_leidos']) && $_GET['marcar_todos_leidos'] == '1') {
        $resultado = $comunicadoController->marcarTodosComoLeidos($dni_usuario, $rol_usuario);

        $_SESSION['mensaje'] = $resultado['mensaje'];
        $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'danger';

        header("Location: comunicados_receptor.php");
        exit();
    }
}

// Obtener estadísticas
$resultado_stats = $comunicadoController->obtenerEstadisticasReceptor($dni_usuario, $rol_usuario);
$stats_comunicados = $resultado_stats['estadisticas'] ?? [
    'total_recibidos' => 0,
    'no_leidos' => 0,
    'urgentes_no_leidos' => 0,
    'leidos_hoy' => 0
];

// Obtener comunicados según filtro (si existe)
$filtro_actual = isset($_GET['filtro']) ? $_GET['filtro'] : 'todos';

// Usar siempre obtenerPorEstado para todos los filtros
$resultado_comunicados = $comunicadoController->obtenerPorEstado($dni_usuario, $rol_usuario, $filtro_actual);
$comunicados = $resultado_comunicados['comunicados'] ?? [];

// Debug: descomentar estas líneas si necesitas ver qué está pasando
// echo "<!-- Filtro actual: $filtro_actual -->";
// echo "<!-- Total comunicados: " . count($comunicados) . " -->";
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Comunicados - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard_docente.css">
    <link rel="stylesheet" href="../styles/comunicados_receptor.css">
</head>

<body>
    <div class="container" id="mainContent">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2><i class="fas fa-graduation-cap"></i> EduPanel</h2>
                <p><?php echo htmlspecialchars(obtenerTextoPanelPorRol($usuario)); ?></p>
            </div>
            <ul class="sidebar-menu">
                <?php if ($usuario['rol'] == 'docente'): ?>
                    <li><a href="dashboard_docente.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="notas_docente.php"><i class="fas fa-clipboard-list"></i> Mis Notas</a></li>
                    <li><a href="solicitudes_docente.php"><i class="fas fa-paper-plane"></i> Solicitudes</a></li>
                    <li><a href="comunicados_receptor.php" class="active"><i
                                class="fas fa-bullhorn <?php echo $stats_comunicados['no_leidos'] > 0 ? 'notification-badge' : ''; ?>"
                                <?php echo $stats_comunicados['no_leidos'] > 0 ? 'data-count="' . $stats_comunicados['no_leidos'] . '"' : ''; ?>></i>
                            Comunicados</a></li>
                <?php elseif ($usuario['rol'] == 'tutor'): ?>
                    <li><a href="dashboard_tutor.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="mis_hijos.php"><i class="fas fa-child"></i> Mis Hijos</a></li>
                    <li><a href="rendimiento.php"><i class="fas fa-trophy"></i> Rendimiento</a></li>
                    <li><a href="analisis_cursos.php"><i class="fas fa-chart-bar"></i> Análisis Cursos</a></li>
                    <li><a href="comunicados_receptor.php" class="active"><i
                                class="fas fa-bullhorn <?php echo $stats_comunicados['no_leidos'] > 0 ? 'notification-badge' : ''; ?>"
                                <?php echo $stats_comunicados['no_leidos'] > 0 ? 'data-count="' . $stats_comunicados['no_leidos'] . '"' : ''; ?>></i>
                            Comunicados</a></li>
                <?php endif; ?>
                <li><a href="configuracion.php"><i class="fas fa-cog"></i> Configuración</a></li>
                <li><a href="?logout=1" onclick="return confirm('¿Está seguro de que desea cerrar la sesión?')"><i
                            class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1><i class="fas fa-bullhorn"></i> Mis Comunicados</h1>
                <div class="user-info">
                    <span>Bienvenido, <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></span>
                    <div class="user-avatar"><?php echo strtoupper(substr(obtenerNombreCompleto($usuario), 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Mostrar mensajes de éxito o error -->
            <?php if (isset($_SESSION['mensaje'])): ?>
                <div class="alert alert-<?php echo htmlspecialchars($_SESSION['tipo_mensaje']); ?>">
                    <i
                        class="fas fa-<?php echo $_SESSION['tipo_mensaje'] == 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                    <?php echo htmlspecialchars($_SESSION['mensaje']); ?>
                </div>
                <?php unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']); ?>
            <?php endif; ?>

            <!-- Estadísticas -->
            <div class="stats-comunicados">
                <div class="stat-comunicado">
                    <h4><?php echo (int) $stats_comunicados['total_recibidos']; ?></h4>
                    <p><i class="fas fa-inbox"></i> Total Recibidos</p>
                </div>
                <div class="stat-comunicado no-leidos">
                    <h4><?php echo (int) $stats_comunicados['no_leidos']; ?></h4>
                    <p><i class="fas fa-envelope"></i> Sin Leer</p>
                </div>
                <div class="stat-comunicado urgentes">
                    <h4><?php echo (int) $stats_comunicados['urgentes_no_leidos']; ?></h4>
                    <p><i class="fas fa-exclamation-triangle"></i> Urgentes Sin Leer</p>
                </div>
                <div class="stat-comunicado leidos-hoy">
                    <h4><?php echo (int) $stats_comunicados['leidos_hoy']; ?></h4>
                    <p><i class="fas fa-check-circle"></i> Leídos Hoy</p>
                </div>
            </div>

            <!-- Filtros y búsqueda -->
            <div class="filtros-container">
                <div class="filtros-group">
                    <button class="filtro-btn <?php echo $filtro_actual == 'todos' ? 'activo' : ''; ?>"
                        onclick="window.location.href='?filtro=todos'">
                        <i class="fas fa-list"></i> Todos
                    </button>
                    <button class="filtro-btn <?php echo $filtro_actual == 'no-leidos' ? 'activo' : ''; ?>"
                        onclick="window.location.href='?filtro=no-leidos'">
                        <i class="fas fa-envelope"></i> Sin Leer
                    </button>
                    <button class="filtro-btn urgente <?php echo $filtro_actual == 'urgentes' ? 'activo' : ''; ?>"
                        onclick="window.location.href='?filtro=urgentes'">
                        <i class="fas fa-exclamation-triangle"></i> Urgentes
                    </button>
                    <button class="filtro-btn <?php echo $filtro_actual == 'leidos' ? 'activo' : ''; ?>"
                        onclick="window.location.href='?filtro=leidos'">
                        <i class="fas fa-check-circle"></i> Leídos
                    </button>
                </div>

                <div class="buscador">
                    <input type="text" id="buscador" placeholder="Buscar comunicados..."
                        onkeyup="buscarComunicados(this.value)">
                    <i class="fas fa-search"></i>
                </div>

                <?php if ($stats_comunicados['no_leidos'] > 0): ?>
                    <a href="?marcar_todos_leidos=1" class="btn-marcar-todos"
                        onclick="return confirm('¿Marcar todos los comunicados como leídos?')">
                        <i class="fas fa-check-double"></i> Marcar Todos como Leídos
                    </a>
                <?php endif; ?>
            </div>

            <div class="comunicados-container">
                <!-- Lista de comunicados -->
                <div class="comunicados-lista">
                    <?php if (!empty($comunicados)): ?>
                        <?php foreach ($comunicados as $comunicado): ?>
                            <div class="comunicado-item <?php echo htmlspecialchars($comunicado['prioridad']); ?> <?php echo !$comunicado['leido'] ? 'no-leido' : ''; ?>"
                                data-prioridad="<?php echo htmlspecialchars($comunicado['prioridad']); ?>"
                                data-leido="<?php echo (int) $comunicado['leido']; ?>">
                                <div class="comunicado-header">
                                    <h4 class="comunicado-titulo">
                                        <?php echo htmlspecialchars($comunicado['titulo']); ?>
                                    </h4>
                                    <div class="comunicado-meta">
                                        <span
                                            class="prioridad-badge prioridad-<?php echo htmlspecialchars($comunicado['prioridad']); ?>">
                                            <?php echo strtoupper(htmlspecialchars($comunicado['prioridad'])); ?>
                                        </span>
                                        <small><?php echo date('d/m/Y H:i', strtotime($comunicado['fecha_envio'])); ?></small>
                                    </div>
                                </div>

                                <div class="comunicado-mensaje">
                                    <?php echo nl2br(htmlspecialchars($comunicado['mensaje'])); ?>
                                </div>

                                <div class="comunicado-footer">
                                    <div>
                                        <strong>De:</strong>
                                        <?php echo htmlspecialchars($comunicado['nombre_remitente'] . ' ' . $comunicado['apellido_remitente']); ?>
                                        <br>
                                        <strong>Para:</strong>
                                        <?php echo $comunicado['destinatarios'] == 'todos' ? 'Todos los usuarios' : ucfirst(htmlspecialchars($comunicado['destinatarios'])) . 's'; ?>
                                    </div>

                                    <?php if (!$comunicado['leido']): ?>
                                        <a href="?marcar_leido=<?php echo (int) $comunicado['id_comunicado']; ?>&filtro=<?php echo $filtro_actual; ?>"
                                            class="btn-marcar-leido">
                                            <i class="fas fa-check"></i> Marcar como leído
                                        </a>
                                    <?php else: ?>
                                        <div class="estado-leido">
                                            <i class="fas fa-check-circle"></i>
                                            Leído el <?php echo date('d/m/Y H:i', strtotime($comunicado['fecha_lectura'])); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <h3>No hay comunicados</h3>
                            <p>No hay comunicados disponibles con el filtro seleccionado.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Auto-hide alerts después de 5 segundos
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);

        // Función para buscar comunicados
        function buscarComunicados(texto) {
            const comunicados = document.querySelectorAll('.comunicado-item');
            const textoBusqueda = texto.toLowerCase();

            comunicados.forEach(comunicado => {
                const titulo = comunicado.querySelector('.comunicado-titulo').textContent.toLowerCase();
                const mensaje = comunicado.querySelector('.comunicado-mensaje').textContent.toLowerCase();
                const remitente = comunicado.querySelector('.comunicado-footer').textContent.toLowerCase();

                const coincide = titulo.includes(textoBusqueda) ||
                    mensaje.includes(textoBusqueda) ||
                    remitente.includes(textoBusqueda);

                comunicado.style.display = coincide ? 'block' : 'none';
            });
        }

        // Función para actualizar contador de notificaciones
        function actualizarContadorNotificaciones() {
            const noLeidos = document.querySelectorAll('.comunicado-item.no-leido').length;
            const iconos = document.querySelectorAll('.notification-badge');

            iconos.forEach(icono => {
                if (noLeidos > 0) {
                    icono.setAttribute('data-count', noLeidos);
                    icono.classList.add('notification-badge');
                } else {
                    icono.classList.remove('notification-badge');
                    icono.removeAttribute('data-count');
                }
            });
        }

        // Animación suave para los elementos
        document.addEventListener('DOMContentLoaded', function () {
            const comunicados = document.querySelectorAll('.comunicado-item');

            comunicados.forEach((comunicado, index) => {
                comunicado.style.opacity = '0';
                comunicado.style.transform = 'translateY(20px)';

                setTimeout(() => {
                    comunicado.style.transition = 'all 0.5s ease';
                    comunicado.style.opacity = '1';
                    comunicado.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });

        // Manejar responsive del sidebar
        function toggleSidebar() {
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');

            sidebar.classList.toggle('collapsed');
            mainContent.classList.toggle('expanded');
        }

        // Auto-colapsar sidebar en móviles
        if (window.innerWidth <= 768) {
            const sidebar = document.querySelector('.sidebar');
            const mainContent = document.querySelector('.main-content');

            sidebar.classList.add('collapsed');
            mainContent.classList.add('expanded');
        }

        // Manejar redimensionado de ventana
        window.addEventListener('resize', function () {
            if (window.innerWidth <= 768) {
                const sidebar = document.querySelector('.sidebar');
                const mainContent = document.querySelector('.main-content');

                sidebar.classList.add('collapsed');
                mainContent.classList.add('expanded');
            }
        });

        // Efecto de scroll suave para navegación
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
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

        // Función de escape para cerrar modales o elementos activos
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                // Limpiar búsqueda
                const buscador = document.getElementById('buscador');
                if (buscador.value !== '') {
                    buscador.value = '';
                    buscarComunicados('');
                }
            }
        });
    </script>
</body>

</html>