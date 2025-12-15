<?php
// director/solicitudes_director.php - VERSIÓN CORREGIDA
require_once __DIR__ . '/../utilidades/SessionManager.php';
require_once __DIR__ . '/../controllers/UsuarioController.php';
require_once __DIR__ . '/../controllers/DirectorSolicitudController.php';

// Verificar acceso a la página
$sessionManager = verificarAccesoPagina('solicitudes_director.php');
$usuarioController = new UsuarioController();
$solicitudController = new DirectorSolicitudController();

// Verificar que el usuario esté logueado y sea director
if (!$usuarioController->verificarSesionActiva()) {
    header('Location: ../index.php');
    exit;
}

if (!$usuarioController->verificarRol('director')) {
    $_SESSION['mensaje_error'] = 'No tienes permisos para acceder a esta página';
    header('Location: dashboard_director.php');
    exit;
}

$usuario = $usuarioController->obtenerUsuarioActual();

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

// Procesar acción individual
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_individual'])) {
    $idSolicitud = intval($_POST['id_solicitud']);
    $accion = $_POST['accion'];
    $comentario = isset($_POST['comentario']) ? trim($_POST['comentario']) : '';

    $resultado = $solicitudController->procesarSolicitudIndividual($idSolicitud, $accion, $comentario);

    if ($resultado['exito']) {
        $_SESSION['mensaje_exito'] = $resultado['mensaje'];
    } else {
        $_SESSION['mensaje_error'] = $resultado['mensaje'];
    }

    header("Location: solicitudes_director.php");
    exit();
}

// Procesar acción por lote
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion_lote'])) {
    $solicitudesSeleccionadas = json_decode($_POST['solicitudes_json'], true);
    
    if (!empty($solicitudesSeleccionadas)) {
        $resultado = $solicitudController->procesarSolicitudesLote($solicitudesSeleccionadas);

        if ($resultado['exito']) {
            $_SESSION['mensaje_exito'] = $resultado['mensaje'];
        } else {
            $_SESSION['mensaje_error'] = $resultado['mensaje'];
        }
    } else {
        $_SESSION['mensaje_error'] = 'No se seleccionaron solicitudes para procesar';
    }

    header("Location: solicitudes_director.php");
    exit();
}

// Obtener estadísticas
$resultado_stats = $solicitudController->obtenerEstadisticas();
$stats = $resultado_stats['estadisticas'];

// Obtener docentes
$resultado_docentes = $solicitudController->obtenerDocentes();
$docentes = $resultado_docentes['docentes'];

// Aplicar filtros
$filtros = [];
if (isset($_GET['estado']) && $_GET['estado'] !== '') {
    $filtros['estado'] = $_GET['estado'];
}
if (isset($_GET['docente']) && $_GET['docente'] !== '') {
    $filtros['docente'] = $_GET['docente'];
}

// Obtener solicitudes
$resultado_solicitudes = $solicitudController->obtenerSolicitudes($filtros);
$solicitudes = $resultado_solicitudes['solicitudes'];

// Obtener estadísticas del docente si hay filtro
$stats_docente = null;
if (isset($filtros['docente'])) {
    $resultado_stats_docente = $solicitudController->obtenerEstadisticasDocente($filtros['docente']);
    $stats_docente = $resultado_stats_docente['estadisticas'];
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestionar Solicitudes - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/dashboard_docente.css">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/solicitudes_director.css">
    <style>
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

    .cambio-preview {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 15px;
        padding: 15px;
        background: #f9fafb;
        border-radius: 8px;
        margin: 10px 0;
    }

    .cambio-preview .nivel-display {
        text-align: center;
        flex: 1;
    }

    .cambio-preview .nivel-display .label {
        font-size: 11px;
        color: #6b7280;
        margin-bottom: 5px;
        text-transform: uppercase;
        font-weight: 600;
    }

    .cambio-preview .arrow {
        font-size: 20px;
        color: #9ca3af;
    }

    /* ESTILOS ADICIONALES PARA BOTONES */
    .solicitud-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding-top: 15px;
        border-top: 1px solid #e5e7eb;
        margin-top: 15px;
    }

    .btn {
        padding: 8px 16px;
        border: none;
        border-radius: 6px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .btn-success {
        background: #10b981;
        color: white;
    }

    .btn-success:hover {
        background: #059669;
    }

    .btn-danger {
        background: #ef4444;
        color: white;
    }

    .btn-danger:hover {
        background: #dc2626;
    }

    .btn-sm {
        padding: 6px 12px;
        font-size: 13px;
    }

    .text-muted {
        color: #6b7280;
        font-size: 13px;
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
                <li><a href="dashboard_director.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                <li><a href="solicitudes_director.php" class="active"><i class="fas fa-clipboard-check"></i>
                        Solicitudes</a></li>
                <li><a href="gestionar_cursos.php"><i class="fas fa-book"></i> Cursos</a></li>
                <li><a href="gestionar_usuarios.php"><i class="fas fa-users"></i> Usuarios</a></li>
                <li><a href="gestionar_matriculas.php"><i class="fas fa-user-graduate"></i> Matrículas</a></li>
                <li><a href="configuracion.php"><i class="fas fa-cog"></i> Configuración</a></li>
                <li><a href="dashboard_director.php?logout=1"
                        onclick="return confirm('¿Está seguro de que desea cerrar la sesión?')">
                        <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                    </a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1><i class="fas fa-clipboard-check"></i> Gestión de Solicitudes de Modificación</h1>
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

            <!-- Filtros -->
            <div class="filter-section">
                <form method="GET" id="filter-form">
                    <div class="filter-row">
                        <div class="filter-group">
                            <label><i class="fas fa-filter"></i> Filtrar por Estado</label>
                            <select name="estado" class="form-control">
                                <option value="">Todos los estados</option>
                                <option value="pendiente"
                                    <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'pendiente') ? 'selected' : ''; ?>>
                                    Pendiente</option>
                                <option value="aprobada"
                                    <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'aprobada') ? 'selected' : ''; ?>>
                                    Aprobada</option>
                                <option value="rechazada"
                                    <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'rechazada') ? 'selected' : ''; ?>>
                                    Rechazada</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label><i class="fas fa-chalkboard-teacher"></i> Filtrar por Docente</label>
                            <select name="docente" class="form-control">
                                <option value="">Todos los docentes</option>
                                <?php foreach ($docentes as $docente): ?>
                                <option value="<?php echo htmlspecialchars($docente['dni']); ?>"
                                    <?php echo (isset($_GET['docente']) && $_GET['docente'] == $docente['dni']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($docente['nombre'] . ' ' . $docente['apellido']); ?>
                                    (<?php echo $docente['total_solicitudes']; ?>)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="filter-buttons">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-search"></i> Filtrar
                            </button>
                            <a href="solicitudes_director.php" class="btn btn-secondary">
                                <i class="fas fa-redo"></i> Limpiar
                            </a>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Estadísticas del docente filtrado -->
            <?php if ($stats_docente): ?>
            <div class="stats-docente">
                <h4><i class="fas fa-user-tie"></i> Estadísticas del Docente Seleccionado</h4>
                <div class="stats-docente-grid">
                    <div class="stat-item">
                        <span class="number"><?php echo $stats_docente['total_aprobadas']; ?></span>
                        <span class="label">Aprobadas Totales</span>
                    </div>
                    <div class="stat-item">
                        <span
                            class="number"><?php echo $stats_docente['primera_aprobacion'] ? date('d/m/Y', strtotime($stats_docente['primera_aprobacion'])) : 'N/A'; ?></span>
                        <span class="label">Primera Aprobación</span>
                    </div>
                    <div class="stat-item">
                        <span
                            class="number"><?php echo $stats_docente['ultima_aprobacion'] ? date('d/m/Y', strtotime($stats_docente['ultima_aprobacion'])) : 'N/A'; ?></span>
                        <span class="label">Última Aprobación</span>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Acciones por lote -->
            <div class="actions-bulk" id="actions-bulk">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <strong>Seleccionadas:</strong>
                        <span class="selected-count" id="selected-count">0</span>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <button class="btn btn-success" onclick="procesarLote('aprobar')">
                            <i class="fas fa-check"></i> Aprobar Seleccionadas
                        </button>
                        <button class="btn btn-danger" onclick="procesarLote('rechazar')">
                            <i class="fas fa-times"></i> Rechazar Seleccionadas
                        </button>
                    </div>
                </div>
            </div>

            <!-- Lista de Solicitudes -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Solicitudes
                        <?php if (!empty($filtros)): ?>
                        - Filtradas (<?php echo count($solicitudes); ?>)
                        <?php endif; ?>
                    </h3>
                </div>
                <div class="card-content">
                    <?php if (count($solicitudes) > 0): ?>
                    <?php foreach ($solicitudes as $solicitud): ?>
                    <?php
                    // DEBUGGING: Verificar el estado real
                    $estadoReal = strtolower(trim($solicitud['estado']));
                    $esPendiente = ($estadoReal === 'pendiente');
                    ?>
                    <div class="solicitud-card">
                        <div class="solicitud-header">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <?php if ($esPendiente): ?>
                                <input type="checkbox" class="solicitud-checkbox"
                                    data-id="<?php echo $solicitud['id_solicitud']; ?>"
                                    onchange="actualizarSeleccion()">
                                <?php endif; ?>
                                <strong>Solicitud
                                    #<?php echo str_pad($solicitud['id_solicitud'], 4, '0', STR_PAD_LEFT); ?></strong>
                                <span class="status-badge status-<?php echo $estadoReal; ?>">
                                    <?php echo ucfirst($estadoReal); ?>
                                </span>
                                <?php if ($esPendiente): ?>
                                <span
                                    class="days-badge <?php echo $solicitud['dias_pendiente'] >= 3 ? 'urgent' : ''; ?>">
                                    <?php echo $solicitud['dias_pendiente']; ?> días
                                </span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <small class="text-muted">
                                    <?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_solicitud'])); ?>
                                </small>
                            </div>
                        </div>

                        <div class="solicitud-body">
                            <div class="solicitud-info">
                                <div class="info-item">
                                    <i class="fas fa-chalkboard-teacher"></i>
                                    <div>
                                        <strong>Docente:</strong><br>
                                        <?php echo htmlspecialchars($solicitud['nombre_docente'] . ' ' . $solicitud['apellido_docente']); ?>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-user-graduate"></i>
                                    <div>
                                        <strong>Alumno:</strong><br>
                                        <?php echo htmlspecialchars($solicitud['nombre_alumno'] . ' ' . $solicitud['apellido_alumno']); ?>
                                        <small>(DNI: <?php echo $solicitud['dni_alumno']; ?>)</small>
                                    </div>
                                </div>
                                <div class="info-item">
                                    <i class="fas fa-book"></i>
                                    <div>
                                        <strong>Curso:</strong><br>
                                        <?php echo htmlspecialchars($solicitud['nombre_curso']); ?>
                                        <small>Sesión <?php echo $solicitud['numero_sesion']; ?></small>
                                    </div>
                                </div>
                            </div>

                            <div class="cambio-preview">
                                <div class="nivel-display">
                                    <div class="label">Nivel Anterior</div>
                                    <div class="nivel-badge nivel-<?php echo $solicitud['valor_anterior']; ?>">
                                        <?php echo $solicitud['valor_anterior']; ?>
                                    </div>
                                </div>
                                <div class="arrow">
                                    <i class="fas fa-arrow-right"></i>
                                </div>
                                <div class="nivel-display">
                                    <div class="label">Nivel Solicitado</div>
                                    <div class="nivel-badge nivel-<?php echo $solicitud['valor_nuevo']; ?>">
                                        <?php echo $solicitud['valor_nuevo']; ?>
                                    </div>
                                </div>
                            </div>

                            <?php if (!empty($solicitud['motivo'])): ?>
                            <div
                                style="padding: 15px; background: #f9fafb; border-left: 3px solid #3b82f6; border-radius: 4px; margin: 15px 0;">
                                <strong><i class="fas fa-comment-alt"></i> Motivo:</strong><br>
                                <p style="margin: 8px 0 0 0; line-height: 1.6;">
                                    <?php echo nl2br(htmlspecialchars($solicitud['motivo'])); ?>
                                </p>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="solicitud-footer">
                            <div>
                                <?php if (!$esPendiente && !empty($solicitud['fecha_respuesta'])): ?>
                                <small class="text-muted">
                                    <i class="fas fa-clock"></i> Procesado:
                                    <?php echo date('d/m/Y H:i', strtotime($solicitud['fecha_respuesta'])); ?>
                                </small>
                                <?php endif; ?>
                            </div>
                            <div style="display: flex; gap: 10px;">
                                <?php if ($esPendiente): ?>
                                <button class="btn btn-success btn-sm"
                                    onclick="abrirModalAprobar(<?php echo $solicitud['id_solicitud']; ?>)">
                                    <i class="fas fa-check"></i> Aprobar
                                </button>
                                <button class="btn btn-danger btn-sm"
                                    onclick="abrirModalRechazar(<?php echo $solicitud['id_solicitud']; ?>)">
                                    <i class="fas fa-times"></i> Rechazar
                                </button>
                                <?php else: ?>
                                <small class="text-muted">
                                    <i class="fas fa-info-circle"></i> Ya procesada
                                </small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-clipboard-list"></i>
                        <h3>No hay solicitudes</h3>
                        <p>No se encontraron solicitudes con los filtros aplicados.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Aprobar -->
    <div class="modal" id="modal-aprobar">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-check-circle" style="color: #28a745;"></i> Aprobar Solicitud</h3>
                <span class="close" onclick="cerrarModal('modal-aprobar')">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" id="form-aprobar">
                    <input type="hidden" name="accion_individual" value="1">
                    <input type="hidden" name="id_solicitud" id="id_solicitud_aprobar">
                    <input type="hidden" name="accion" value="aprobar">

                    <div class="form-group">
                        <label><i class="fas fa-comment"></i> Comentario (opcional):</label>
                        <textarea name="comentario" rows="4" class="form-control"
                            placeholder="Agregar comentario sobre la aprobación..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modal-aprobar')">Cancelar</button>
                <button type="submit" form="form-aprobar" class="btn btn-success">
                    <i class="fas fa-check"></i> Confirmar Aprobación
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Rechazar -->
    <div class="modal" id="modal-rechazar">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-times-circle" style="color: #dc3545;"></i> Rechazar Solicitud</h3>
                <span class="close" onclick="cerrarModal('modal-rechazar')">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" id="form-rechazar">
                    <input type="hidden" name="accion_individual" value="1">
                    <input type="hidden" name="id_solicitud" id="id_solicitud_rechazar">
                    <input type="hidden" name="accion" value="rechazar">

                    <div class="form-group">
                        <label><i class="fas fa-comment"></i> Motivo del rechazo: *</label>
                        <textarea name="comentario" rows="4" required class="form-control"
                            placeholder="Explica el motivo del rechazo..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary"
                    onclick="cerrarModal('modal-rechazar')">Cancelar</button>
                <button type="submit" form="form-rechazar" class="btn btn-danger">
                    <i class="fas fa-times"></i> Confirmar Rechazo
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Lote -->
    <div class="modal" id="modal-lote">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modal-lote-titulo"><i class="fas fa-check-circle"></i> Procesar por Lote</h3>
                <span class="close" onclick="cerrarModal('modal-lote')">&times;</span>
            </div>
            <div class="modal-body">
                <form method="POST" id="form-lote">
                    <input type="hidden" name="accion_lote" value="1">
                    <input type="hidden" name="solicitudes_json" id="solicitudes_json">

                    <p id="modal-lote-mensaje"></p>

                    <div class="form-group">
                        <label><i class="fas fa-comment"></i> Comentario general:</label>
                        <textarea id="comentario-lote" rows="4" class="form-control"
                            placeholder="Comentario para todas las solicitudes..."></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="cerrarModal('modal-lote')">Cancelar</button>
                <button type="button" id="btn-confirmar-lote" class="btn btn-primary">
                    <i class="fas fa-check"></i> Confirmar
                </button>
            </div>
        </div>
    </div>

    <script>
    let solicitudesSeleccionadas = [];

    function abrirModalAprobar(idSolicitud) {
        document.getElementById('id_solicitud_aprobar').value = idSolicitud;
        document.getElementById('modal-aprobar').style.display = 'flex';
    }

    function abrirModalRechazar(idSolicitud) {
        document.getElementById('id_solicitud_rechazar').value = idSolicitud;
        document.getElementById('modal-rechazar').style.display = 'flex';
    }

    function cerrarModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }

    function actualizarSeleccion() {
        const checkboxes = document.querySelectorAll('.solicitud-checkbox:checked');
        solicitudesSeleccionadas = Array.from(checkboxes).map(cb => cb.dataset.id);

        document.getElementById('selected-count').textContent = solicitudesSeleccionadas.length;

        if (solicitudesSeleccionadas.length > 0) {
            document.getElementById('actions-bulk').classList.add('show');
        } else {
            document.getElementById('actions-bulk').classList.remove('show');
        }
    }

    function procesarLote(accion) {
        if (solicitudesSeleccionadas.length === 0) {
            alert('Selecciona al menos una solicitud');
            return;
        }

        const comentario = '';
        const solicitudes = solicitudesSeleccionadas.map(id => ({
            id_solicitud: id,
            accion: accion,
            comentario: comentario
        }));

        const accionTexto = accion === 'aprobar' ? 'aprobar' : 'rechazar';
        const color = accion === 'aprobar' ? '#28a745' : '#dc3545';

        document.getElementById('modal-lote-titulo').innerHTML =
            `<i class="fas fa-${accion === 'aprobar' ? 'check' : 'times'}-circle" style="color: ${color};"></i> ${accionTexto.charAt(0).toUpperCase() + accionTexto.slice(1)} Solicitudes`;

        document.getElementById('modal-lote-mensaje').innerHTML =
            `¿Estás seguro de que deseas <strong>${accionTexto}</strong> ${solicitudesSeleccionadas.length} solicitud(es)?`;

        document.getElementById('solicitudes_json').value = JSON.stringify(solicitudes);

        document.getElementById('btn-confirmar-lote').onclick = function() {
            const comentarioLote = document.getElementById('comentario-lote').value;
            const solicitudesConComentario = solicitudesSeleccionadas.map(id => ({
                id_solicitud: id,
                accion: accion,
                comentario: comentarioLote
            }));
            document.getElementById('solicitudes_json').value = JSON.stringify(solicitudesConComentario);
            document.getElementById('form-lote').submit();
        };

        document.getElementById('modal-lote').style.display = 'flex';
    }

    // Cerrar modal al hacer clic fuera
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    }

    // Auto-hide alerts después de 5 segundos
    setTimeout(() => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        });
    }, 5000);
    </script>
</body>

</html>