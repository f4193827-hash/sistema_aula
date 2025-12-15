<?php
require_once '../utilidades/SessionManager.php';
require_once '../controllers/DirectorComunicadoController.php';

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

function obtenerTextoPanelPorRol($usuario)
{
    if (!isset($usuario['rol']) || empty($usuario['rol'])) {
        return 'Panel de Usuario';
    }
    $rol = trim($usuario['rol']);
    $rolFormateado = ucfirst(strtolower($rol));
    return 'Panel de ' . $rolFormateado;
}

// Instanciar el controlador
$comunicadoController = new DirectorComunicadoController();

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Enviar nuevo comunicado
    if (isset($_POST['enviar_comunicado'])) {
        $datos = [
            'titulo' => trim($_POST['titulo']),
            'mensaje' => trim($_POST['mensaje']),
            'destinatarios' => $_POST['destinatarios'],
            'prioridad' => $_POST['prioridad'],
            'dni_remitente' => $usuario['dni']
        ];

        $resultado = $comunicadoController->crearComunicado($datos);
        $_SESSION['mensaje'] = $resultado['mensaje'];
        $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';

        header("Location: comunicados.php");
        exit();
    }

    // Eliminar comunicado
    if (isset($_POST['eliminar_comunicado']) && isset($_POST['id_comunicado'])) {
        $idComunicado = intval($_POST['id_comunicado']);
        $resultado = $comunicadoController->eliminarComunicado($idComunicado, $usuario['dni']);
        $_SESSION['mensaje'] = $resultado['mensaje'];
        $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';

        header("Location: comunicados.php");
        exit();
    }
}

// Marcar comunicado como leído (para otros roles, se mantiene compatibilidad)
if (isset($_GET['marcar_leido']) && !empty($_GET['marcar_leido']) && $usuario['rol'] !== 'director') {
    require_once '../utilidades/conexion.php';

    $id_comunicado = (int) $_GET['marcar_leido'];
    $dni_usuario = $usuario['dni'];

    $check_stmt = $conn->prepare("SELECT id FROM comunicados_leidos WHERE id_comunicado = ? AND dni_usuario = ?");
    $check_stmt->bind_param("is", $id_comunicado, $dni_usuario);
    $check_stmt->execute();
    $result = $check_stmt->get_result();

    if ($result->num_rows == 0) {
        $stmt = $conn->prepare("INSERT INTO comunicados_leidos (id_comunicado, dni_usuario, fecha_lectura) VALUES (?, ?, NOW())");
        if ($stmt) {
            $stmt->bind_param("is", $id_comunicado, $dni_usuario);
            $stmt->execute();
            $stmt->close();
        }
    }
    $check_stmt->close();

    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }

    header("Location: comunicados.php");
    exit();
}

// Obtener estadísticas
$rol_usuario = $usuario['rol'];
$dni_usuario = $usuario['dni'];

if ($rol_usuario == 'director') {
    $resultadoStats = $comunicadoController->obtenerEstadisticas($dni_usuario);
    $stats_comunicados = $resultadoStats['exito'] ? $resultadoStats['estadisticas'] : [];

    // Filtros
    $filtro_prioridad = isset($_GET['prioridad']) ? $_GET['prioridad'] : '';
    $filtro_destinatarios = isset($_GET['destinatarios']) ? $_GET['destinatarios'] : '';

    $filtros = [];
    if (!empty($filtro_prioridad)) {
        $filtros['prioridad'] = $filtro_prioridad;
    }
    if (!empty($filtro_destinatarios)) {
        $filtros['destinatarios'] = $filtro_destinatarios;
    }

    // Obtener comunicados enviados
    $resultadoComunicados = $comunicadoController->obtenerComunicadosEnviados($dni_usuario, $filtros);
    $comunicados = $resultadoComunicados['exito'] ? $resultadoComunicados['comunicados'] : [];

} else {
    // Para otros roles, usar el modelo directamente (compatibilidad)
    require_once '../utilidades/conexion.php';

    $comunicados_query = "
        SELECT c.*, u.nombre as nombre_remitente, u.apellido as apellido_remitente,
               cl.fecha_lectura,
               CASE WHEN cl.id IS NOT NULL THEN 1 ELSE 0 END as leido
        FROM comunicados c 
        LEFT JOIN usuarios u ON c.dni_remitente = u.dni 
        LEFT JOIN comunicados_leidos cl ON c.id_comunicado = cl.id_comunicado AND cl.dni_usuario = '$dni_usuario'
        WHERE (c.destinatarios = '$rol_usuario' OR c.destinatarios = 'todos')
        AND c.activo = 1
        ORDER BY c.fecha_envio DESC
    ";

    $comunicados_result = $conn->query($comunicados_query);

    $comunicados = [];
    while ($row = $comunicados_result->fetch_assoc()) {
        $comunicados[] = $row;
    }

    // Estadísticas para receptores
    $stats_comunicados = [];
    $stats_comunicados['total_recibidos'] = count($comunicados);
    $stats_comunicados['no_leidos'] = 0;
    $stats_comunicados['urgentes_no_leidos'] = 0;

    foreach ($comunicados as $com) {
        if (!$com['leido']) {
            $stats_comunicados['no_leidos']++;
            if ($com['prioridad'] == 'urgente') {
                $stats_comunicados['urgentes_no_leidos']++;
            }
        }
    }

    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
}

// Obtener notificaciones
$resultadoNotificaciones = $comunicadoController->obtenerNotificaciones($dni_usuario);
$notificaciones_nuevas = $resultadoNotificaciones['exito'] ? $resultadoNotificaciones['notificaciones'] : 0;
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comunicados - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard_docente.css">
    <link rel="stylesheet" href="../styles/comunicados.css">
    <style>
    .filter-section {
        background: white;
        padding: 20px;
        border-radius: 10px;
        margin-bottom: 20px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }

    .filter-row {
        display: flex;
        gap: 20px;
        align-items: end;
        flex-wrap: wrap;
    }

    .filter-group {
        flex: 1;
        min-width: 200px;
    }

    .filter-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: 600;
        color: #333;
    }

    .filter-group select {
        width: 100%;
        padding: 10px;
        border: 2px solid #e1e5e9;
        border-radius: 8px;
        font-size: 14px;
        background: white;
        transition: border-color 0.3s;
    }

    .filter-group select:focus {
        border-color: #007bff;
        outline: none;
    }

    .filter-buttons {
        display: flex;
        gap: 10px;
    }

    .btn-filter {
        padding: 10px 20px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        font-size: 14px;
        font-weight: 600;
        transition: all 0.3s;
    }

    .btn-primary {
        background: #007bff;
        color: white;
    }

    .btn-primary:hover {
        background: #0056b3;
    }

    .btn-secondary {
        background: #6c757d;
        color: white;
    }

    .btn-secondary:hover {
        background: #545b62;
    }

    .badge-lectura {
        display: inline-block;
        padding: 4px 8px;
        border-radius: 12px;
        font-size: 0.85em;
        font-weight: 600;
        margin-left: 10px;
    }

    .badge-lectura.alta {
        background: #28a745;
        color: white;
    }

    .badge-lectura.media {
        background: #ffc107;
        color: #856404;
    }

    .badge-lectura.baja {
        background: #dc3545;
        color: white;
    }

    .comunicado-stats {
        display: flex;
        gap: 15px;
        align-items: center;
        font-size: 0.9em;
        color: #666;
        margin-top: 10px;
    }

    .comunicado-stats i {
        margin-right: 5px;
    }
    </style>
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
                <?php if ($rol_usuario == 'director'): ?>
                <li><a href="dashboard_director.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="solicitudes_director.php"><i class="fas fa-clipboard-check"></i> Solicitudes</a></li>
                <li><a href="gestionar_cursos.php"><i class="fas fa-book"></i> Cursos</a></li>
                <li><a href="gestionar_usuarios.php"><i class="fas fa-users"></i> Usuarios</a></li>
                <li><a href="gestionar_matriculas.php"><i class="fas fa-user-graduate"></i> Matrículas</a></li>
                <li><a href="comunicados.php" class="active"><i class="fas fa-bullhorn"></i> Comunicados</a></li>
                <li><a href="configuracion.php"><i class="fas fa-cog"></i> Configuración</a></li>
                <?php elseif ($rol_usuario == 'docente'): ?>
                <li><a href="dashboard_docente.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="alumnos.php"><i class="fas fa-users"></i> Alumnos</a></li>
                <li><a href="notas.php"><i class="fas fa-chart-bar"></i> Notas</a></li>
                <li><a href="solicitudes.php"><i class="fas fa-clipboard-list"></i> Solicitudes</a></li>
                <li><a href="comunicados.php" class="active"><i class="fas fa-bullhorn"></i> Comunicados</a></li>
                <li><a href="configuracion.php"><i class="fas fa-cog"></i> Configuración</a></li>
                <?php else: ?>
                <li><a href="dashboard_tutor.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="alumnos_tutor.php"><i class="fas fa-user-graduate"></i> Mis Alumnos</a></li>
                <li><a href="comunicados.php" class="active"><i class="fas fa-bullhorn"></i> Comunicados</a></li>
                <li><a href="configuracion.php"><i class="fas fa-cog"></i> Configuración</a></li>
                <?php endif; ?>
                <li><a href="?logout=1" onclick="return confirm('¿Está seguro de que desea cerrar la sesión?')"><i
                            class="fas fa-sign-out-alt"></i> Cerrar Sesión</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1><i class="fas fa-bullhorn"></i> Comunicados</h1>
                <div class="user-info">
                    <span>Bienvenido, <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></span>
                    <div class="user-avatar"><?php echo strtoupper(substr(obtenerNombreCompleto($usuario), 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Mostrar mensajes de éxito o error -->
            <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-<?php echo $_SESSION['tipo_mensaje']; ?>">
                <i
                    class="fas fa-<?php echo $_SESSION['tipo_mensaje'] == 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                <?php echo $_SESSION['mensaje']; ?>
            </div>
            <?php unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']); ?>
            <?php endif; ?>

            <!-- Estadísticas -->
            <div class="stats-comunicados">
                <?php if ($rol_usuario == 'director'): ?>
                <div class="stat-comunicado">
                    <h4><?php echo $stats_comunicados['total_enviados'] ?? 0; ?></h4>
                    <p><i class="fas fa-paper-plane"></i> Total Enviados</p>
                </div>
                <div class="stat-comunicado">
                    <h4><?php echo $stats_comunicados['no_leidos'] ?? 0; ?></h4>
                    <p><i class="fas fa-envelope"></i> Sin Leer</p>
                </div>
                <div class="stat-comunicado">
                    <h4><?php echo $stats_comunicados['urgentes'] ?? 0; ?></h4>
                    <p><i class="fas fa-exclamation-triangle"></i> Urgentes</p>
                </div>
                <div class="stat-comunicado">
                    <h4><?php echo $stats_comunicados['comunicados_mes'] ?? 0; ?></h4>
                    <p><i class="fas fa-calendar"></i> Este Mes</p>
                </div>
                <?php else: ?>
                <div class="stat-comunicado">
                    <h4><?php echo $stats_comunicados['total_recibidos'] ?? 0; ?></h4>
                    <p><i class="fas fa-inbox"></i> Total Recibidos</p>
                </div>
                <div class="stat-comunicado">
                    <h4><?php echo $stats_comunicados['no_leidos'] ?? 0; ?></h4>
                    <p><i class="fas fa-envelope"></i> Sin Leer</p>
                </div>
                <div class="stat-comunicado">
                    <h4><?php echo $stats_comunicados['urgentes_no_leidos'] ?? 0; ?></h4>
                    <p><i class="fas fa-exclamation-triangle"></i> Urgentes Sin Leer</p>
                </div>
                <?php endif; ?>
            </div>

            <?php if ($rol_usuario == 'director'): ?>
            <!-- Filtros Avanzados (solo para directores) -->
            <div class="filter-section">
                <h4><i class="fas fa-filter"></i> Filtros Avanzados</h4>
                <form method="GET" class="filter-row">
                    <div class="filter-group">
                        <label for="prioridad">Filtrar por Prioridad:</label>
                        <select name="prioridad" id="prioridad">
                            <option value="">Todas las prioridades</option>
                            <option value="normal" <?php echo $filtro_prioridad == 'normal' ? 'selected' : ''; ?>>Normal
                            </option>
                            <option value="alta" <?php echo $filtro_prioridad == 'alta' ? 'selected' : ''; ?>>Alta
                            </option>
                            <option value="urgente" <?php echo $filtro_prioridad == 'urgente' ? 'selected' : ''; ?>>
                                Urgente</option>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label for="destinatarios">Filtrar por Destinatarios:</label>
                        <select name="destinatarios" id="destinatarios">
                            <option value="">Todos los destinatarios</option>
                            <option value="todos" <?php echo $filtro_destinatarios == 'todos' ? 'selected' : ''; ?>>
                                Todos los usuarios</option>
                            <option value="docente" <?php echo $filtro_destinatarios == 'docente' ? 'selected' : ''; ?>>
                                Solo Docentes</option>
                            <option value="tutor" <?php echo $filtro_destinatarios == 'tutor' ? 'selected' : ''; ?>>Solo
                                Tutores</option>
                        </select>
                    </div>

                    <div class="filter-buttons">
                        <button type="submit" class="btn-filter btn-primary">
                            <i class="fas fa-search"></i> Filtrar
                        </button>
                        <a href="comunicados.php" class="btn-filter btn-secondary">
                            <i class="fas fa-times"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <div class="comunicados-container">
                <!-- Formulario para enviar comunicados (solo para directores) -->
                <?php if ($rol_usuario == 'director'): ?>
                <div class="form-comunicado">
                    <h3><i class="fas fa-plus-circle"></i> Nuevo Comunicado</h3>
                    <form method="POST" id="formComunicado">
                        <input type="hidden" name="enviar_comunicado" value="1">

                        <div class="form-group">
                            <label for="titulo_comunicado">Título del Comunicado</label>
                            <input type="text" id="titulo_comunicado" name="titulo" required
                                placeholder="Ej: Reunión de coordinación pedagógica">
                        </div>

                        <div class="form-group">
                            <label for="destinatarios_comunicado">Destinatarios</label>
                            <select id="destinatarios_comunicado" name="destinatarios" required>
                                <option value="">Seleccionar destinatarios</option>
                                <option value="todos">Todos los usuarios</option>
                                <option value="docente">Solo Docentes</option>
                                <option value="tutor">Solo Tutores</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="prioridad_comunicado">Prioridad</label>
                            <select id="prioridad_comunicado" name="prioridad" required>
                                <option value="normal">Normal</option>
                                <option value="alta">Alta</option>
                                <option value="urgente">Urgente</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="mensaje_comunicado">Mensaje</label>
                            <textarea id="mensaje_comunicado" name="mensaje" required
                                placeholder="Escriba aquí el contenido del comunicado..."></textarea>
                        </div>

                        <button type="submit" class="btn-enviar">
                            <i class="fas fa-paper-plane"></i> Enviar Comunicado
                        </button>
                    </form>
                </div>
                <?php endif; ?>

                <!-- Lista de comunicados -->
                <div class="comunicados-lista">
                    <h3><i class="fas fa-list"></i>
                        <?php echo $rol_usuario == 'director' ? 'Comunicados Enviados' : 'Comunicados Recibidos'; ?>
                    </h3>

                    <?php if (!empty($comunicados)): ?>
                    <?php foreach ($comunicados as $comunicado): ?>
                    <div
                        class="comunicado-item <?php echo $comunicado['prioridad']; ?> <?php echo (isset($comunicado['leido']) && !$comunicado['leido']) ? 'no-leido' : ''; ?>">
                        <div class="comunicado-header">
                            <h4 class="comunicado-titulo">
                                <?php if (isset($comunicado['leido']) && !$comunicado['leido']): ?>
                                <i class="fas fa-circle" style="color: #3498db; font-size: 8px; margin-right: 8px;"></i>
                                <?php endif; ?>
                                <?php echo htmlspecialchars($comunicado['titulo']); ?>
                            </h4>
                            <div class="comunicado-meta">
                                <span class="prioridad-badge prioridad-<?php echo $comunicado['prioridad']; ?>">
                                    <?php echo strtoupper($comunicado['prioridad']); ?>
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
                                <strong>Para:</strong> <?php echo ucfirst($comunicado['destinatarios']); ?>

                                <?php if ($rol_usuario == 'director' && isset($comunicado['total_leidos'])): ?>
                                <div class="comunicado-stats">
                                    <span><i class="fas fa-eye"></i> <?php echo $comunicado['total_leidos']; ?> de
                                        <?php echo $comunicado['total_destinatarios'] ?? 0; ?> han leído</span>
                                    <?php if (isset($comunicado['porcentaje_leido'])): ?>
                                    <?php
                                                    $porcentaje = $comunicado['porcentaje_leido'];
                                                    $clase_badge = $porcentaje >= 70 ? 'alta' : ($porcentaje >= 40 ? 'media' : 'baja');
                                                    ?>
                                    <span class="badge-lectura <?php echo $clase_badge; ?>">
                                        <?php echo $porcentaje; ?>% lectura
                                    </span>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </div>

                            <?php if ($rol_usuario != 'director' && isset($comunicado['leido']) && !$comunicado['leido']): ?>
                            <a href="?marcar_leido=<?php echo $comunicado['id_comunicado']; ?>"
                                class="btn-marcar-leido">
                                <i class="fas fa-check"></i> Marcar como leído
                            </a>
                            <?php elseif ($rol_usuario != 'director' && isset($comunicado['fecha_lectura'])): ?>
                            <small style="color: #27ae60;">
                                <i class="fas fa-check-circle"></i> Leído el
                                <?php echo date('d/m/Y H:i', strtotime($comunicado['fecha_lectura'])); ?>
                            </small>
                            <?php elseif ($rol_usuario == 'director'): ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <div class="comunicado-item">
                        <div class="comunicado-mensaje" style="text-align: center; color: #7f8c8d;">
                            <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; opacity: 0.5;"></i>
                            <p><?php echo $rol_usuario == 'director' ? 'No ha enviado comunicados aún' : 'No hay comunicados disponibles'; ?>
                            </p>
                        </div>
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

    document.getElementById('formComunicado')?.addEventListener('submit', function(e) {
        const titulo = document.getElementById('titulo').value.trim();
        const mensaje = document.getElementById('mensaje').value.trim();
        const destinatarios = document.getElementById('destinatarios').value;
        const prioridad = document.getElementById('prioridad').value;

        // Validar campos vacíos
        if (!titulo || !mensaje || !destinatarios || !prioridad) {
            e.preventDefault();
            alert('Por favor complete todos los campos requeridos');
            return false;
        }

        // Validar longitud del mensaje
        if (mensaje.length < 10) {
            e.preventDefault();
            alert('El mensaje debe tener al menos 10 caracteres');
            return false;
        }

        // Confirmar envío
        if (!confirm('¿Está seguro de enviar este comunicado?')) {
            e.preventDefault();
            return false;
        }

        // Si todo está bien, permitir el envío
        return true;
    });

    // Animaciones de entrada
    document.addEventListener('DOMContentLoaded', function() {
        const items = document.querySelectorAll('.comunicado-item');
        items.forEach((item, index) => {
            item.style.opacity = '0';
            item.style.transform = 'translateY(20px)';
            item.style.transition = 'all 0.6s ease';

            setTimeout(() => {
                item.style.opacity = '1';
                item.style.transform = 'translateY(0)';
            }, index * 100);
        });

        // Animación para estadísticas
        const stats = document.querySelectorAll('.stat-comunicado');
        stats.forEach((stat, index) => {
            stat.style.opacity = '0';
            stat.style.transform = 'scale(0.8)';
            stat.style.transition = 'all 0.5s ease';

            setTimeout(() => {
                stat.style.opacity = '1';
                stat.style.transform = 'scale(1)';
            }, index * 150);
        });

        // Animación para el formulario
        const formComunicado = document.querySelector('.form-comunicado');
        if (formComunicado) {
            formComunicado.style.opacity = '0';
            formComunicado.style.transform = 'translateY(-20px)';
            formComunicado.style.transition = 'all 0.6s ease';

            setTimeout(() => {
                formComunicado.style.opacity = '1';
                formComunicado.style.transform = 'translateY(0)';
            }, 200);
        }
    });

    // Función para confirmar marcado como leído
    document.querySelectorAll('.btn-marcar-leido').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const url = this.href;

            if (confirm('¿Marcar este comunicado como leído?')) {
                // Agregar efecto visual antes de redirigir
                const comunicadoItem = this.closest('.comunicado-item');
                comunicadoItem.style.transition = 'all 0.3s ease';
                comunicadoItem.style.opacity = '0.7';
                comunicadoItem.style.transform = 'scale(0.98)';

                setTimeout(() => {
                    window.location.href = url;
                }, 300);
            }
        });
    });
    // Efecto hover mejorado para comunicados
    document.querySelectorAll('.comunicado-item').forEach(item => {
        item.addEventListener('mouseenter', function() {
            this.style.transition = 'all 0.3s ease';
            this.style.transform = 'translateY(-5px)';
            this.style.boxShadow = '0 8px 25px rgba(0, 0, 0, 0.15)';
        });

        item.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = '0 4px 6px rgba(0, 0, 0, 0.1)';
        });
    });

    // Función para filtrar comunicados (funcionalidad adicional)
    function filtrarComunicados(filtro) {
        const comunicados = document.querySelectorAll('.comunicado-item');
        comunicados.forEach(comunicado => {
            const prioridad = comunicado.classList.contains('urgente') ? 'urgente' :
                comunicado.classList.contains('alta') ? 'alta' : 'normal';

            if (filtro === 'todos' || prioridad === filtro) {
                comunicado.style.display = 'block';
                comunicado.style.animation = 'fadeIn 0.5s ease';
            } else {
                comunicado.style.display = 'none';
            }
        });
    }

    // Función para buscar comunicados
    function buscarComunicados(termino) {
        const comunicados = document.querySelectorAll('.comunicado-item');
        const terminoLower = termino.toLowerCase();

        comunicados.forEach(comunicado => {
            const titulo = comunicado.querySelector('.comunicado-titulo').textContent.toLowerCase();
            const mensaje = comunicado.querySelector('.comunicado-mensaje').textContent.toLowerCase();

            if (titulo.includes(terminoLower) || mensaje.includes(terminoLower)) {
                comunicado.style.display = 'block';
                comunicado.style.animation = 'fadeIn 0.5s ease';
            } else {
                comunicado.style.display = 'none';
            }
        });
    }

    // Agregar estilos CSS para animaciones
    const style = document.createElement('style');
    style.textContent = `
            @keyframes fadeIn {
                from { opacity: 0; transform: translateY(10px); }
                to { opacity: 1; transform: translateY(0); }
            }
            
            .comunicado-item {
                animation: fadeIn 0.6s ease;
            }
            
            .stat-comunicado:hover {
                transform: scale(1.05) !important;
                transition: all 0.3s ease !important;
            }
            
            .form-comunicado:hover {
                transform: translateY(-2px) !important;
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15) !important;
            }
        `;
    document.head.appendChild(style);

    // Notificación de éxito personalizada
    function mostrarNotificacion(mensaje, tipo = 'success') {
        const notificacion = document.createElement('div');
        notificacion.className = `alert alert-${tipo}`;
        notificacion.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 1000;
                max-width: 300px;
                animation: slideInRight 0.5s ease;
            `;
        notificacion.innerHTML = `
                <i class="fas fa-${tipo === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i>
                ${mensaje}
            `;

        document.body.appendChild(notificacion);

        setTimeout(() => {
            notificacion.style.animation = 'slideOutRight 0.5s ease';
            setTimeout(() => notificacion.remove(), 500);
        }, 4000);
    }

    // Agregar animaciones de slide
    const slideAnimations = document.createElement('style');
    slideAnimations.textContent = `
            @keyframes slideInRight {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            
            @keyframes slideOutRight {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
        `;
    document.head.appendChild(slideAnimations);
    </script>
</body>

</html