<?php
// docente/solicitudes_docente.php
require_once __DIR__ . '/../utilidades/SessionManager.php';
require_once __DIR__ . '/../controllers/UsuarioController.php';
require_once __DIR__ . '/../controllers/SolicitudController.php';

// Verificar acceso a la página
$sessionManager = verificarAccesoPagina('solicitudes_docente.php');
$usuarioController = new UsuarioController();
$solicitudController = new SolicitudController();

// Verificar que el usuario esté logueado y sea docente
if (!$usuarioController->verificarSesionActiva()) {
    header('Location: ../index.php');
    exit;
}

if (!$usuarioController->verificarRol('docente')) {
    $_SESSION['mensaje_error'] = 'No tienes permisos para acceder a esta página';
    header('Location: dashboard_docente.php');
    exit;
}

$usuario = $usuarioController->obtenerUsuarioActual();
$dni_docente = $usuario['dni'];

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

// Procesar formulario de nueva solicitud
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_solicitud'])) {
    $id_nota = $_POST['id_nota'];
    $valor_nuevo = $_POST['valor_nuevo'];
    $motivo = $_POST['motivo'];

    $resultado = $solicitudController->crearSolicitud($dni_docente, $id_nota, $valor_nuevo, $motivo);

    if ($resultado['exito']) {
        $_SESSION['mensaje_exito'] = $resultado['mensaje'];
    } else {
        $_SESSION['mensaje_error'] = $resultado['mensaje'];
    }

    header("Location: solicitudes_docente.php");
    exit();
}

// Obtener estadísticas
$resultado_stats = $solicitudController->obtenerEstadisticas($dni_docente);
$stats = $resultado_stats['estadisticas'];

// Filtro por estado
$filtro_estado = isset($_GET['estado']) ? $_GET['estado'] : 'todas';

// Obtener solicitudes
$resultado_solicitudes = $solicitudController->obtenerSolicitudesDocente($dni_docente, $filtro_estado);
$solicitudes = $resultado_solicitudes['solicitudes'];

// Obtener notas disponibles para crear nuevas solicitudes
$resultado_notas = $solicitudController->obtenerNotasDisponibles($dni_docente);
$notas_disponibles = $resultado_notas['notas'];
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Solicitudes - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/dashboard_docente.css">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/solicitudes_docente.css">
    <style>
    .nota-item {
        padding: 15px;
        border: 2px solid #e5e7eb;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.2s;
        background: white;
    }

    .nota-item:hover {
        border-color: #3b82f6;
        box-shadow: 0 2px 8px rgba(59, 130, 246, 0.2);
    }

    .nota-item.selected {
        border-color: #3b82f6;
        background: #eff6ff;
    }

    .nivel-badge {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 14px;
    }

    .nivel-AD {
        background: #d1fae5;
        color: #065f46;
    }

    .nivel-A {
        background: #dbeafe;
        color: #1e40af;
    }

    .nivel-B {
        background: #fef3c7;
        color: #92400e;
    }

    .nivel-C {
        background: #fee2e2;
        color: #991b1b;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #374151;
    }

    .form-control {
        width: 100%;
        padding: 10px;
        border: 2px solid #e5e7eb;
        border-radius: 6px;
        font-size: 14px;
    }

    .form-control:focus {
        outline: none;
        border-color: #3b82f6;
    }

    select.form-control {
        cursor: pointer;
    }

    .notas-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 12px;
        max-height: 400px;
        overflow-y: auto;
        margin-bottom: 20px;
        padding: 4px;
    }

    .cambio-preview {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 20px;
        padding: 20px;
        background: #f9fafb;
        border-radius: 8px;
        margin: 15px 0;
    }

    .cambio-preview .nivel-display {
        text-align: center;
        flex: 1;
    }

    .cambio-preview .nivel-display .label {
        font-size: 12px;
        color: #6b7280;
        margin-bottom: 8px;
        text-transform: uppercase;
        font-weight: 600;
    }

    .cambio-preview .nivel-display .valor {
        font-size: 32px;
        font-weight: 700;
    }

    .cambio-preview .arrow {
        font-size: 24px;
        color: #9ca3af;
    }

    .solicitud-card {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 15px;
        background: white;
    }

    .solicitud-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 15px;
        padding-bottom: 15px;
        border-bottom: 2px solid #f3f4f6;
    }

    .status-badge {
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
        margin-left: 10px;
    }

    .status-pendiente {
        background: #fef3c7;
        color: #92400e;
    }

    .status-aprobada {
        background: #d1fae5;
        color: #065f46;
    }

    .status-rechazada {
        background: #fee2e2;
        color: #991b1b;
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
                <li><a href="dashboard_docente.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="mis_alumnos.php"><i class="fas fa-users"></i> Mis Alumnos</a></li>
                <li><a href="registrar_notas.php"><i class="fas fa-edit"></i> Registrar Notas</a></li>
                <li><a href="mis_notas.php"><i class="fas fa-chart-line"></i> Mis Notas</a></li>
                <li><a href="solicitudes_docente.php" class="active"><i class="fas fa-clipboard-check"></i>
                        Solicitudes</a></li>
                <li><a href="configuracion.php"><i class="fas fa-cog"></i> Configuración</a></li>
                <li><a href="dashboard_docente.php?logout=1"
                        onclick="return confirm('¿Está seguro de que desea cerrar la sesión?')">
                        <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                    </a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1><i class="fas fa-clipboard-check"></i> Mis Solicitudes de Modificación</h1>
                <div class="user-info">
                    <span>Bienvenido, <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></span>
                    <div class="user-avatar"><?php echo strtoupper(substr(obtenerNombreCompleto($usuario), 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Mostrar mensajes -->
            <?php
            $mensajes = $usuarioController->obtenerMensajes();
            if ($mensajes['error']):
                ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i>
                <?php echo htmlspecialchars($mensajes['error']); ?>
            </div>
            <?php endif; ?>

            <?php if ($mensajes['exito']): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                <?php echo htmlspecialchars($mensajes['exito']); ?>
            </div>
            <?php endif; ?>

            <!-- Stats Cards -->
            <div class="stats-container">
                <div class="stats-grid">
                    <div class="stat-card orange">
                        <div class="icon"><i class="fas fa-clock"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['pendientes']; ?></h3>
                            <p>Pendientes</p>
                        </div>
                    </div>
                    <div class="stat-card green">
                        <div class="icon"><i class="fas fa-check-circle"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['aprobadas']; ?></h3>
                            <p>Aprobadas</p>
                        </div>
                    </div>
                    <div class="stat-card red">
                        <div class="icon"><i class="fas fa-times-circle"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['rechazadas']; ?></h3>
                            <p>Rechazadas</p>
                        </div>
                    </div>
                    <div class="stat-card blue">
                        <div class="icon"><i class="fas fa-list"></i></div>
                        <div class="stat-card-content">
                            <h3><?php echo $stats['total']; ?></h3>
                            <p>Total</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Botón Nueva Solicitud -->
            <div style="margin-bottom: 20px;">
                <button class="btn btn-primary" onclick="abrirModalNuevaSolicitud()">
                    <i class="fas fa-plus"></i> Nueva Solicitud de Modificación
                </button>
            </div>

            <!-- Filter Tabs -->
            <div class="filter-tabs">
                <a href="?estado=todas" class="filter-tab <?php echo $filtro_estado == 'todas' ? 'active' : ''; ?>">
                    <i class="fas fa-list"></i> Todas (<?php echo $stats['total']; ?>)
                </a>
                <a href="?estado=pendiente"
                    class="filter-tab <?php echo $filtro_estado == 'pendiente' ? 'active' : ''; ?>">
                    <i class="fas fa-clock"></i> Pendientes (<?php echo $stats['pendientes']; ?>)
                </a>
                <a href="?estado=aprobada"
                    class="filter-tab <?php echo $filtro_estado == 'aprobada' ? 'active' : ''; ?>">
                    <i class="fas fa-check-circle"></i> Aprobadas (<?php echo $stats['aprobadas']; ?>)
                </a>
                <a href="?estado=rechazada"
                    class="filter-tab <?php echo $filtro_estado == 'rechazada' ? 'active' : ''; ?>">
                    <i class="fas fa-times-circle"></i> Rechazadas (<?php echo $stats['rechazadas']; ?>)
                </a>
            </div>

            <!-- Lista de Solicitudes -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Mis Solicitudes
                        <?php if ($filtro_estado !== 'todas'): ?>
                        - <?php echo ucfirst($filtro_estado); ?>
                        <?php endif; ?>
                    </h3>
                </div>
                <div class="card-content">
                    <?php if (count($solicitudes) > 0): ?>
                    <?php foreach ($solicitudes as $solicitud): ?>
                    <div class="solicitud-card">
                        <div class="solicitud-header">
                            <div>
                                <strong>Solicitud
                                    #<?php echo str_pad($solicitud['id_solicitud'], 4, '0', STR_PAD_LEFT); ?></strong>
                                <span class="status-badge status-<?php echo $solicitud['estado']; ?>">
                                    <?php echo ucfirst($solicitud['estado']); ?>
                                </span>
                            </div>
                            <div>
                                <small class="text-muted">
                                    <?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_solicitud'])); ?>
                                </small>
                            </div>
                        </div>

                        <div class="solicitud-body">
                            <div
                                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 20px;">
                                <div>
                                    <strong><i class="fas fa-user-graduate"></i> Alumno:</strong><br>
                                    <?php echo htmlspecialchars($solicitud['nombres'] . ' ' . $solicitud['apellidos']); ?><br>
                                    <small class="text-muted">DNI:
                                        <?php echo htmlspecialchars($solicitud['dni_alumno']); ?></small>
                                </div>
                                <div>
                                    <strong><i class="fas fa-book"></i> Curso:</strong><br>
                                    <?php echo htmlspecialchars($solicitud['curso_nombre']); ?><br>
                                    <small class="text-muted">Sesión <?php echo $solicitud['numero_sesion']; ?> -
                                        <?php echo $solicitud['grado'] . ' ' . $solicitud['seccion']; ?></small>
                                </div>
                            </div>

                            <div class="cambio-preview">
                                <div class="nivel-display">
                                    <div class="label">Nivel Anterior</div>
                                    <div class="valor nivel-badge nivel-<?php echo $solicitud['valor_anterior']; ?>">
                                        <?php echo $solicitud['valor_anterior']; ?>
                                    </div>
                                </div>
                                <div class="arrow">
                                    <i class="fas fa-arrow-right"></i>
                                </div>
                                <div class="nivel-display">
                                    <div class="label">Nivel Solicitado</div>
                                    <div class="valor nivel-badge nivel-<?php echo $solicitud['valor_nuevo']; ?>">
                                        <?php echo $solicitud['valor_nuevo']; ?>
                                    </div>
                                </div>
                            </div>

                            <?php if (!empty($solicitud['motivo'])): ?>
                            <div
                                style="padding: 15px; background: #f9fafb; border-left: 3px solid #3b82f6; border-radius: 4px; margin-bottom: 15px;">
                                <strong><i class="fas fa-comment-alt"></i> Motivo:</strong><br>
                                <p style="margin: 8px 0 0 0; line-height: 1.6;">
                                    <?php echo nl2br(htmlspecialchars($solicitud['motivo'])); ?>
                                </p>
                            </div>
                            <?php endif; ?>

                            <?php if ($solicitud['estado'] !== 'pendiente'): ?>
                            <div
                                style="padding: 15px; background: #f9fafb; border-left: 3px solid <?php echo $solicitud['estado'] == 'aprobada' ? '#10b981' : '#ef4444'; ?>; border-radius: 4px;">
                                <div
                                    style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                    <strong><i class="fas fa-user-tie"></i> Respuesta del Director:</strong>
                                    <small class="text-muted">
                                        <?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_respuesta'])); ?>
                                    </small>
                                </div>
                                <?php if (!empty($solicitud['comentario_director'])): ?>
                                <p style="margin: 0; line-height: 1.6;">
                                    <?php echo nl2br(htmlspecialchars($solicitud['comentario_director'])); ?>
                                </p>
                                <?php else: ?>
                                <p style="margin: 0; font-style: italic; color: #6b7280;">Sin comentarios adicionales.
                                </p>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-clipboard-list"></i>
                        <h3>No hay solicitudes</h3>
                        <p>
                            <?php if ($filtro_estado == 'todas'): ?>
                            Aún no has enviado ninguna solicitud de modificación.
                            <?php else: ?>
                            No tienes solicitudes con estado "<?php echo $filtro_estado; ?>".
                            <?php endif; ?>
                        </p>
                        <button class="btn btn-primary" onclick="abrirModalNuevaSolicitud()">
                            <i class="fas fa-plus"></i> Crear Primera Solicitud
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Nueva Solicitud -->
    <div class="modal" id="modal-nueva-solicitud">
        <div class="modal-content modal-large">
            <div class="modal-header">
                <h3><i class="fas fa-plus"></i> Nueva Solicitud de Modificación</h3>
                <span class="close" onclick="cerrarModal('modal-nueva-solicitud')">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" id="form-nueva-solicitud">
                    <input type="hidden" name="crear_solicitud" value="1">
                    <input type="hidden" name="id_nota" id="id_nota_seleccionada">

                    <div class="form-group">
                        <label><i class="fas fa-clipboard-list"></i> Selecciona la evaluación a modificar:</label>
                        <div class="notas-grid" id="notas-grid">
                            <?php if (count($notas_disponibles) > 0): ?>
                            <?php foreach ($notas_disponibles as $nota): ?>
                            <div class="nota-item"
                                onclick="seleccionarNota(this, <?php echo $nota['id_nota']; ?>, '<?php echo $nota['valor_nota']; ?>')">
                                <div style="margin-bottom: 10px;">
                                    <strong><?php echo htmlspecialchars($nota['nombres'] . ' ' . $nota['apellidos']); ?></strong>
                                    <span class="nivel-badge nivel-<?php echo $nota['valor_nota']; ?>"
                                        style="float: right;">
                                        <?php echo $nota['valor_nota']; ?>
                                    </span>
                                </div>
                                <div style="font-size: 13px; color: #666;">
                                    <i class="fas fa-book"></i>
                                    <?php echo htmlspecialchars($nota['curso_nombre']); ?><br>
                                    <i class="fas fa-calendar"></i> Sesión <?php echo $nota['numero_sesion']; ?><br>
                                    <i class="fas fa-clock"></i>
                                    <?php echo date('d/m/Y', strtotime($nota['fecha_registro'])); ?><br>
                                    <i class="fas fa-graduation-cap"></i>
                                    <?php echo $nota['grado'] . ' - ' . $nota['seccion']; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <?php else: ?>
                            <div class="empty-state">
                                <i class="fas fa-exclamation-circle"></i>
                                <h4>No hay evaluaciones disponibles</h4>
                                <p>No tienes evaluaciones sin solicitudes pendientes.</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div id="form-cambio" style="display: none;">
                        <div class="form-group">
                            <label><i class="fas fa-clipboard-check"></i> Nivel actual:</label>
                            <div id="nivel-actual-display"
                                style="padding: 12px; background: #f3f4f6; border-radius: 6px; font-weight: 600;"></div>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-edit"></i> Nuevo nivel de logro: *</label>
                            <select name="valor_nuevo" id="valor_nuevo" class="form-control" required>
                                <option value="">-- Selecciona el nuevo nivel --</option>
                                <option value="AD">AD - Logro Destacado</option>
                                <option value="A">A - Logro Esperado</option>
                                <option value="B">B - En Proceso</option>
                                <option value="C">C - En Inicio</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-comment-dots"></i> Motivo de la modificación: *</label>
                            <textarea name="motivo" rows="4" required class="form-control"
                                placeholder="Explica el motivo pedagógico de la modificación. Ejemplo: 'El estudiante demostró un nivel superior en la evaluación de recuperación...'"></textarea>
                            <small style="color: #6b7280; display: block; margin-top: 6px;">
                                Mínimo 10 caracteres
                            </small>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary"
                    onclick="cerrarModal('modal-nueva-solicitud')">Cancelar</button>
                <button type="button" class="btn btn-primary" onclick="enviarSolicitud()" id="btn-enviar"
                    style="display: none;">
                    <i class="fas fa-paper-plane"></i> Enviar Solicitud
                </button>
            </div>
        </div>
    </div>

    <script>
    function abrirModalNuevaSolicitud() {
        document.getElementById('modal-nueva-solicitud').style.display = 'block';
        document.getElementById('form-cambio').style.display = 'none';
        document.getElementById('btn-enviar').style.display = 'none';
        document.getElementById('form-nueva-solicitud').reset();

        const items = document.querySelectorAll('.nota-item');
        items.forEach(item => item.classList.remove('selected'));
    }

    function cerrarModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }

    function seleccionarNota(element, idNota, valorActual) {
        const items = document.querySelectorAll('.nota-item');
        items.forEach(item => item.classList.remove('selected'));
        element.classList.add('selected');

        document.getElementById('id_nota_seleccionada').value = idNota;
        document.getElementById('nivel-actual-display').innerHTML = `
            <span class="nivel-badge nivel-${valorActual}">${valorActual}</span>
        `;

        document.getElementById('form-cambio').style.display = 'block';
        document.getElementById('btn-enviar').style.display = 'inline-block';

        // Reset select
        document.getElementById('valor_nuevo').value = '';
    }

    function enviarSolicitud() {
        const idNota = document.getElementById('id_nota_seleccionada').value;
        const valorNuevo = document.getElementById('valor_nuevo').value;
        const motivo = document.querySelector('textarea[name="motivo"]').value.trim();

        if (!idNota) {
            alert('Selecciona una evaluación');
            return;
        }

        if (!valorNuevo) {
            alert('Selecciona el nuevo nivel de logro');
            return;
        }

        if (motivo.length < 10) {
            alert('El motivo debe tener al menos 10 caracteres');
            return;
        }

        if (confirm('¿Enviar esta solicitud al director?')) {
            document.getElementById('form-nueva-solicitud').submit();
        }
    }

    window.onclick = function(event) {
        const modal = document.getElementById('modal-nueva-solicitud');
        if (event.target === modal) {
            modal.style.display = 'none';
        }
    }
    </script>
</body>

</html>