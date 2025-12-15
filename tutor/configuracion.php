<?php
// Archivo según el rol (docente/configuracion.php, tutor/configuracion.php, etc.)
require_once __DIR__ . '/../utilidades/SessionManager.php';
require_once __DIR__ . '/../controllers/UsuarioController.php';
require_once __DIR__ . '/../controllers/ConfiguracionController.php';

// Manejar el logout directo
if (isset($_GET['logout']) && $_GET['logout'] == '1') {
    $usuarioController = new UsuarioController();
    $resultado = $usuarioController->cerrarSesion();
    header("Location: ../index.php");
    exit();
}

// Verificar acceso a la página
$sessionManager = verificarAccesoPagina('configuracion.php');
$usuarioController = new UsuarioController();
$configController = new ConfiguracionController();

// Verificar que el usuario esté logueado
if (!$usuarioController->verificarSesionActiva()) {
    header('Location: ../index.php');
    exit;
}

$usuario = $usuarioController->obtenerUsuarioActual();
$dni_usuario = $usuario['dni'];
$token_actual = $_SESSION['token_sesion'] ?? '';

// Funciones auxiliares
function obtenerTextoPanelPorRol($usuario)
{
    if (!isset($usuario['rol']) || empty($usuario['rol'])) {
        return 'Panel de Usuario';
    }
    $rol = trim($usuario['rol']);
    return 'Panel de ' . ucfirst(strtolower($rol));
}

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

function obtenerDashboardPorRol($rol)
{
    $rol = strtolower(trim($rol));
    return 'dashboard_' . $rol . '.php';
}

function generarMenuPorRol($rol)
{
    $rol = strtolower(trim($rol));
    $dashboardUrl = obtenerDashboardPorRol($rol);

    $menuItems = [];

    switch ($rol) {
        case 'docente':
            $menuItems = [
                ['url' => $dashboardUrl, 'icon' => 'tachometer-alt', 'text' => 'Dashboard'],
                ['url' => 'mis_alumnos.php', 'icon' => 'users', 'text' => 'Mis Alumnos'],
                ['url' => 'registrar_notas.php', 'icon' => 'edit', 'text' => 'Registrar Notas'],
                ['url' => 'mis_notas.php', 'icon' => 'chart-line', 'text' => 'Mis Notas'],
                ['url' => 'solicitudes_docente.php', 'icon' => 'clipboard-check', 'text' => 'Solicitudes']
            ];
            break;

        case 'administrador':
            $menuItems = [
                ['url' => $dashboardUrl, 'icon' => 'tachometer-alt', 'text' => 'Dashboard'],
                ['url' => 'gestionar_usuarios.php', 'icon' => 'users-cog', 'text' => 'Usuarios'],
                ['url' => 'gestionar_cursos.php', 'icon' => 'book', 'text' => 'Cursos'],
                ['url' => 'reportes.php', 'icon' => 'chart-pie', 'text' => 'Reportes'],
                ['url' => 'configuracion_sistema.php', 'icon' => 'cogs', 'text' => 'Sistema']
            ];
            break;

        case 'tutor':
            $menuItems = [
                ['url' => $dashboardUrl, 'icon' => 'tachometer-alt', 'text' => 'Dashboard'],
                ['url' => 'mis_hijos.php', 'icon' => 'child', 'text' => 'Mis Hijos'],
                ['url' => 'analisis_cursos.php', 'icon' => 'chart-bar', 'text' => 'Analisis cursos'],
                ['url' => 'rendimiento.php', 'icon' => 'fas fa-trophy', 'text' => 'Rendimiento'],
                ['url' => 'comunicados.php', 'icon' => 'bullhorn', 'text' => 'Comunicados']
            ];
            break;

        case 'director':
            $menuItems = [
                ['url' => $dashboardUrl, 'icon' => 'tachometer-alt', 'text' => 'Dashboard'],
                ['url' => 'solicitudes_director.php', 'icon' => 'clipboard-list', 'text' => 'Solicitudes'],
                ['url' => 'gestionar_cursos.php', 'icon' => 'fas fa-book', 'text' => 'Cursos'],
                ['url' => 'gestionar_usuarios.php', 'icon' => 'users', 'text' => 'Usuarios'],
                ['url' => 'gestionar_matriculas.php', 'icon' => 'fas fa-user-graduate', 'text' => 'Matriculas']
            ];
            break;

        default:
            $menuItems = [
                ['url' => '../index.php', 'icon' => 'tachometer-alt', 'text' => 'Dashboard']
            ];
            break;
    }

    // Agregar elementos comunes
    $commonItems = [
        ['url' => 'configuracion.php', 'icon' => 'cog', 'text' => 'Configuración', 'active' => true],
        ['url' => '?logout=1', 'icon' => 'sign-out-alt', 'text' => 'Cerrar Sesión', 'onclick' => 'return confirm(\'¿Está seguro de que desea cerrar la sesión?\')']
    ];

    return array_merge($menuItems, $commonItems);
}

// Obtener el menú dinámico
$menuItems = generarMenuPorRol($usuario['rol']);

// Variables para mensajes
$mensaje = '';
$tipo_mensaje = '';

// Procesar formularios
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Actualizar datos personales
    if (isset($_POST['actualizar_datos'])) {
        $datos = [
            'nombre' => trim($_POST['nombre']),
            'apellido' => trim($_POST['apellido']),
            'correo' => trim($_POST['correo'])
        ];

        $resultado = $configController->actualizarDatosPersonales($dni_usuario, $datos);

        $mensaje = $resultado['mensaje'];
        $tipo_mensaje = $resultado['exito'] ? 'success' : 'danger';

        // Actualizar sesión si fue exitoso
        if ($resultado['exito']) {
            $_SESSION['usuario']['nombre'] = $datos['nombre'];
            $_SESSION['usuario']['apellido'] = $datos['apellido'];
            $_SESSION['usuario']['correo'] = $datos['correo'];
            $usuario = $usuarioController->obtenerUsuarioActual();
        }
    }

    // Cambiar contraseña
    if (isset($_POST['cambiar_password'])) {
        $resultado = $configController->cambiarPassword(
            $dni_usuario,
            $_POST['password_actual'],
            $_POST['password_nueva'],
            $_POST['confirmar_password']
        );

        $mensaje = $resultado['mensaje'];
        $tipo_mensaje = $resultado['exito'] ? 'success' : 'danger';

        // Cerrar otras sesiones por seguridad si fue exitoso
        if ($resultado['exito']) {
            $configController->cerrarOtrasSesiones($dni_usuario, $token_actual);
        }
    }

    // Cerrar todas las sesiones
    if (isset($_POST['cerrar_todas_sesiones'])) {
        $resultado = $configController->cerrarOtrasSesiones($dni_usuario, $token_actual);

        $mensaje = $resultado['mensaje'];
        $tipo_mensaje = $resultado['exito'] ? 'success' : 'danger';
    }
}

// Obtener datos para la vista usando los controllers
$resultado_sesiones = $configController->obtenerSesionesActivas($dni_usuario);
$sesiones_activas = $resultado_sesiones['sesiones'] ?? [];

$resultado_actividades = $configController->obtenerActividadReciente($dni_usuario, 5);
$actividades_recientes = $resultado_actividades['actividades'] ?? [];

$resultado_stats = $configController->obtenerEstadisticasSesiones($dni_usuario);
$estadisticas_sesiones = $resultado_stats['estadisticas'] ?? [];
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Configuración - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/dashboard_docente.css">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/configuracion.css">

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
                <?php foreach ($menuItems as $item): ?>
                    <li>
                        <a href="<?php echo htmlspecialchars($item['url']); ?>" <?php echo isset($item['active']) && $item['active'] ? 'class="active"' : ''; ?>     <?php echo isset($item['onclick']) ? 'onclick="' . htmlspecialchars($item['onclick']) . '"' : ''; ?>>
                            <i class="fas fa-<?php echo htmlspecialchars($item['icon']); ?>"></i>
                            <?php echo htmlspecialchars($item['text']); ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1><i class="fas fa-cog"></i> Configuración</h1>
                <div class="user-info">
                    <span>Bienvenido, <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></span>
                    <div class="user-avatar"><?php echo strtoupper(substr(obtenerNombreCompleto($usuario), 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Mostrar mensajes -->
            <?php if (!empty($mensaje)): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?>">
                    <i
                        class="fas fa-<?php echo $tipo_mensaje == 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                    <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>

            <!-- Información del Usuario -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-user"></i> Información del Usuario</h3>
                </div>
                <div class="card-content">
                    <div class="info-card">
                        <h4>Detalles de la Cuenta</h4>
                        <p><strong>DNI:</strong> <span
                                class="info-value"><?php echo htmlspecialchars($usuario['dni']); ?></span></p>
                        <p><strong>Rol:</strong> <span
                                class="info-value"><?php echo htmlspecialchars($usuario['rol']); ?></span></p>
                        <p><strong>Estado:</strong> <span
                                class="info-value"><?php echo ($usuario['activo'] ?? 1) ? 'Activo' : 'Inactivo'; ?></span>
                        </p>
                        <p><strong>Fecha de Creación:</strong> <span
                                class="info-value"><?php echo isset($usuario['created_at']) ? date('d/m/Y H:i', strtotime($usuario['created_at'])) : 'No disponible'; ?></span>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Datos Personales -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-user-edit"></i> Datos Personales</h3>
                </div>
                <div class="card-content">
                    <form method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="dni">DNI</label>
                                <input type="text" id="dni" class="form-control"
                                    value="<?php echo htmlspecialchars($usuario['dni']); ?>" disabled>
                                <small class="text-muted">El DNI no se puede modificar</small>
                            </div>
                            <div class="form-group">
                                <label for="nombre">Nombre *</label>
                                <input type="text" id="nombre" name="nombre" class="form-control"
                                    value="<?php echo htmlspecialchars($usuario['nombre'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="apellido">Apellido *</label>
                                <input type="text" id="apellido" name="apellido" class="form-control"
                                    value="<?php echo htmlspecialchars($usuario['apellido'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="correo">Correo Electrónico *</label>
                                <input type="email" id="correo" name="correo" class="form-control"
                                    value="<?php echo htmlspecialchars($usuario['correo'] ?? ''); ?>" required>
                            </div>
                        </div>
                        <button type="submit" name="actualizar_datos" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar Cambios
                        </button>
                    </form>
                </div>
            </div>

            <!-- Cambiar Contraseña -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-key"></i> Cambiar Contraseña</h3>
                </div>
                <div class="card-content">
                    <form method="POST">
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="password_actual">Contraseña Actual *</label>
                                <input type="password" id="password_actual" name="password_actual" class="form-control"
                                    required>
                            </div>
                            <div class="form-group">
                                <label for="password_nueva">Nueva Contraseña *</label>
                                <input type="password" id="password_nueva" name="password_nueva" class="form-control"
                                    required minlength="6">
                                <div class="password-strength" id="passwordStrength"></div>
                                <small class="text-muted">Mínimo 6 caracteres</small>
                            </div>
                            <div class="form-group">
                                <label for="confirmar_password">Confirmar Nueva Contraseña *</label>
                                <input type="password" id="confirmar_password" name="confirmar_password"
                                    class="form-control" required minlength="6">
                            </div>
                        </div>
                        <button type="submit" name="cambiar_password" class="btn btn-warning">
                            <i class="fas fa-key"></i> Cambiar Contraseña
                        </button>
                    </form>
                </div>
            </div>

            <!-- Sesiones Activas -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-desktop"></i> Sesiones Activas</h3>
                    <span class="status-badge status-active"><?php echo count($sesiones_activas); ?> Activas</span>
                </div>
                <div class="card-content">
                    <?php if (count($sesiones_activas) > 0): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Dispositivo</th>
                                        <th>IP</th>
                                        <th>Último Acceso</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sesiones_activas as $sesion): ?>
                                        <tr>
                                            <td>
                                                <i
                                                    class="fas fa-<?php echo strpos(strtolower($sesion['user_agent']), 'mobile') !== false ? 'mobile-alt' : 'desktop'; ?>"></i>
                                                <?php
                                                $ua = $sesion['user_agent'];
                                                if (strpos($ua, 'Chrome') !== false)
                                                    echo 'Chrome';
                                                elseif (strpos($ua, 'Firefox') !== false)
                                                    echo 'Firefox';
                                                elseif (strpos($ua, 'Safari') !== false)
                                                    echo 'Safari';
                                                elseif (strpos($ua, 'Edge') !== false)
                                                    echo 'Edge';
                                                else
                                                    echo 'Navegador';
                                                ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($sesion['ip_address']); ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($sesion['ultimo_acceso'])); ?></td>
                                            <td>
                                                <?php if ($sesion['token_sesion'] === $token_actual): ?>
                                                    <span class="status-badge status-current">Actual</span>
                                                <?php else: ?>
                                                    <span class="status-badge status-active">Activa</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <hr class="divider">
                        <form method="POST"
                            onsubmit="return confirm('¿Está seguro de cerrar todas las otras sesiones activas?')">
                            <button type="submit" name="cerrar_todas_sesiones" class="btn btn-danger">
                                <i class="fas fa-sign-out-alt"></i> Cerrar Otras Sesiones
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            No hay otras sesiones activas
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Actividad Reciente -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-history"></i> Actividad Reciente</h3>
                </div>
                <div class="card-content">
                    <?php if (count($actividades_recientes) > 0): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Acción</th>
                                        <th>Fecha</th>
                                        <th>IP</th>
                                        <th>Detalles</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($actividades_recientes as $actividad): ?>
                                        <tr>
                                            <td>
                                                <i class="fas fa-<?php
                                                switch ($actividad['accion']) {
                                                    case 'login':
                                                        echo 'sign-in-alt';
                                                        break;
                                                    case 'logout':
                                                        echo 'sign-out-alt';
                                                        break;
                                                    case 'update':
                                                        echo 'edit';
                                                        break;
                                                    default:
                                                        echo 'info-circle';
                                                }
                                                ?>"></i>
                                                <?php echo htmlspecialchars($actividad['accion']); ?>
                                            </td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($actividad['fecha_hora'])); ?></td>
                                            <td><?php echo htmlspecialchars($actividad['ip_address']); ?></td>
                                            <td><?php echo htmlspecialchars($actividad['detalles'] ?? 'Sin detalles'); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle"></i>
                            No hay actividad reciente registrada
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Password strength indicator
        document.getElementById('password_nueva').addEventListener('input', function () {
            const password = this.value;
            const strengthBar = document.getElementById('passwordStrength');
            let strength = 0;

            if (password.length >= 6) strength++;
            if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;

            strengthBar.className = 'password-strength';
            if (strength >= 3) {
                strengthBar.classList.add('strength-strong');
            } else if (strength >= 2) {
                strengthBar.classList.add('strength-medium');
            } else if (strength >= 1) {
                strengthBar.classList.add('strength-weak');
            }
        });

        // Password confirmation validation
        document.getElementById('confirmar_password').addEventListener('input', function () {
            const password = document.getElementById('password_nueva').value;
            const confirmPassword = this.value;

            if (password !== confirmPassword && confirmPassword !== '') {
                this.setCustomValidity('Las contraseñas no coinciden');
            } else {
                this.setCustomValidity('');
            }
        });

        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function () {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function (alert) {
                setTimeout(function () {
                    alert.style.opacity = '0';
                    setTimeout(function () {
                        alert.remove();
                    }, 500);
                }, 5000);
            });
        });
    </script>
</body>

</html>