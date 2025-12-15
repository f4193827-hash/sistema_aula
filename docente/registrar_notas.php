<?php
// docente/registrar_notas.php - VERSIÓN CUALITATIVA MINEDU
require_once __DIR__ . '/../utilidades/SessionManager.php';
require_once __DIR__ . '/../controllers/UsuarioController.php';
require_once __DIR__ . '/../controllers/AlumnoController.php';
require_once __DIR__ . '/../controllers/NotaController.php';
require_once __DIR__ . '/../models/CursoModel.php';

// Manejar el logout directo
if (isset($_GET['logout']) && $_GET['logout'] == '1') {
    $usuarioController = new UsuarioController();
    $resultado = $usuarioController->cerrarSesion();
    header("Location: " . $resultado['ruta']);
    exit();
}

// Verificar acceso a la página
$sessionManager = verificarAccesoPagina('registrar_notas.php');
$usuarioController = new UsuarioController();
$alumnoController = new AlumnoController();
$notaController = new NotaController();
$cursoModel = new CursoModel();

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

// Procesar filtros
$filtros = [];
if (isset($_GET['grado']) && !empty($_GET['grado'])) {
    $filtros['grado'] = $_GET['grado'];
}
if (isset($_GET['seccion']) && !empty($_GET['seccion'])) {
    $filtros['seccion'] = $_GET['seccion'];
}
if (isset($_GET['curso']) && !empty($_GET['curso'])) {
    $filtros['curso'] = $_GET['curso'];
}
if (isset($_GET['sesion']) && !empty($_GET['sesion'])) {
    $filtros['sesion'] = $_GET['sesion'];
}

// Procesar registro de notas masivo - CON DEBUGGING
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_notas_sesion'])) {
    // Log para debugging
    error_log("=== INICIO REGISTRO DE NOTAS ===");
    error_log("POST recibido: " . print_r($_POST, true));
    
    $sesion = $_POST['numero_sesion'];
    $curso_id = $_POST['curso_id'];
    $notas = $_POST['notas'];
    
    error_log("Sesión: " . $sesion);
    error_log("Curso ID: " . $curso_id);
    error_log("DNI Docente: " . $dni_docente);
    error_log("Notas recibidas: " . print_r($notas, true));
    
    $resultado = $notaController->registrarNotasSesion(
        $dni_docente,
        $curso_id,
        $sesion,
        $notas
    );
    
    error_log("Resultado: " . print_r($resultado, true));
    error_log("=== FIN REGISTRO DE NOTAS ===");
    
    $_SESSION['mensaje'] = $resultado['mensaje'];
    $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'danger';
    
    // Redirigir con los mismos filtros
    $redirect_params = [
        'grado' => $_GET['grado'] ?? '',
        'seccion' => $_GET['seccion'] ?? '',
        'curso' => $_GET['curso'] ?? '',
        'sesion' => $_GET['sesion'] ?? ''
    ];
    
    header("Location: " . $_SERVER['PHP_SELF'] . "?" . http_build_query($redirect_params));
    exit();
}

// Obtener cursos del docente
$cursos_docente = $cursoModel->obtenerPorDocente($dni_docente);

// Obtener número de sesiones asignadas para el curso seleccionado
$numero_sesiones_asignadas = 0;
if (!empty($filtros['curso'])) {
    $numero_sesiones_asignadas = $cursoModel->obtenerNumeroSesiones(
        $dni_docente, 
        $filtros['curso']
    );
}

// Validar que la sesión seleccionada esté dentro del rango permitido
if (!empty($filtros['sesion']) && !empty($filtros['curso'])) {
    if ($filtros['sesion'] > $numero_sesiones_asignadas) {
        $_SESSION['mensaje'] = "La sesión {$filtros['sesion']} no está disponible. Este curso solo tiene {$numero_sesiones_asignadas} sesiones asignadas.";
        $_SESSION['tipo_mensaje'] = "warning";
        unset($filtros['sesion']);
    }
}

// Obtener grados y secciones únicos
$grados_secciones_result = $alumnoController->obtenerGradosSecciones($dni_docente);
$grados_secciones = $grados_secciones_result['grados_secciones'] ?? [];

// Obtener alumnos y estado de sesión si hay filtros completos
$alumnos = [];
$estado_sesion = null;
$notas_existentes = [];

if (!empty($filtros['curso']) && !empty($filtros['sesion'])) {
    // Obtener alumnos
    $resultado_alumnos = $alumnoController->obtenerAlumnosDocente($dni_docente, $filtros);
    $alumnos = array_values($resultado_alumnos['alumnos']);
    
    // Obtener estado de la sesión
    $estado_sesion = $notaController->obtenerEstadoSesion(
        $dni_docente,
        $filtros['curso'],
        $filtros['sesion'],
        $filtros
    );
    
    // Obtener notas existentes
    $notas_existentes = $notaController->obtenerNotasExistentesSesion(
        $filtros['curso'],
        $filtros['sesion']
    );
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Notas - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/dashboard_docente.css">
    <style>
    /* Estilos específicos para el sistema cualitativo MINEDU */
    .nota-selector {
        display: flex;
        gap: 8px;
        justify-content: center;
        flex-wrap: wrap;
    }

    .nota-btn {
        width: 60px;
        height: 60px;
        border: 2px solid #ddd;
        border-radius: 10px;
        background: white;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 18px;
        position: relative;
    }

    .nota-btn:hover {
        transform: scale(1.05);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .nota-btn.selected {
        border-width: 3px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        transform: scale(1.08);
    }

    .nota-btn.selected::after {
        content: '✓';
        position: absolute;
        top: -5px;
        right: -5px;
        background: white;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: bold;
    }

    .nota-btn i {
        font-size: 20px;
        margin-bottom: 4px;
    }

    .nota-btn.nota-ad {
        border-color: #9b59b6;
        color: #9b59b6;
    }

    .nota-btn.nota-ad.selected {
        background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%);
        color: white;
        border-color: #8e44ad;
    }

    .nota-btn.nota-a {
        border-color: #27ae60;
        color: #27ae60;
    }

    .nota-btn.nota-a.selected {
        background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
        color: white;
        border-color: #229954;
    }

    .nota-btn.nota-b {
        border-color: #f39c12;
        color: #f39c12;
    }

    .nota-btn.nota-b.selected {
        background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
        color: white;
        border-color: #e67e22;
    }

    .nota-btn.nota-c {
        border-color: #3498db;
        color: #3498db;
    }

    .nota-btn.nota-c.selected {
        background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
        color: white;
        border-color: #2980b9;
    }

    .nota-descripcion {
        font-size: 11px;
        color: #7f8c8d;
        margin-top: 5px;
        text-align: center;
        max-width: 200px;
    }

    .badge-logro-destacado {
        background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%);
        color: white;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .badge-logro-esperado {
        background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
        color: white;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .badge-en-proceso {
        background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
        color: white;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .badge-en-inicio {
        background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
        color: white;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }

    .info-minedu {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 20px;
        border-radius: 12px;
        margin-bottom: 25px;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    }

    .info-minedu h4 {
        margin: 0 0 15px 0;
        font-size: 18px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .escalas-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-top: 15px;
    }

    .escala-item {
        background: rgba(255, 255, 255, 0.15);
        padding: 12px;
        border-radius: 8px;
        border-left: 4px solid white;
    }

    .escala-item strong {
        font-size: 16px;
        display: block;
        margin-bottom: 5px;
    }

    .escala-item small {
        opacity: 0.95;
        line-height: 1.4;
    }

    .table-notas {
        background: white;
        border-radius: 10px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .table-notas th {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 15px;
        font-weight: 600;
    }

    .table-notas td {
        padding: 15px;
        border-bottom: 1px solid #ecf0f1;
    }

    .table-notas tbody tr:hover {
        background: #f8f9fa;
    }

    .bulk-actions {
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
        margin-bottom: 20px;
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        align-items: center;
    }

    .bulk-actions p {
        margin: 0;
        font-weight: 600;
        color: #2c3e50;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 15px;
        margin-bottom: 15px;
    }

    .form-group label {
        display: block;
        margin-bottom: 8px;
        font-weight: 600;
        color: #2c3e50;
    }

    .form-group select {
        width: 100%;
        padding: 10px;
        border: 2px solid #ddd;
        border-radius: 8px;
        font-size: 14px;
        transition: border-color 0.3s;
    }

    .form-group select:focus {
        outline: none;
        border-color: #667eea;
    }

    input[type="hidden"].nota-input-hidden {
        display: none;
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
                <li><a href="registrar_notas.php" class="active"><i class="fas fa-edit"></i> Registrar Notas</a></li>
                <li><a href="mis_notas.php"><i class="fas fa-chart-line"></i> Mis Notas</a></li>
                <li><a href="solicitudes_docente.php"><i class="fas fa-clipboard-check"></i> Solicitudes</a></li>
                <li><a href="configuracion.php"><i class="fas fa-cog"></i> Configuración</a></li>
                <li><a href="?logout=1" onclick="return confirm('¿Está seguro de que desea cerrar la sesión?')">
                        <i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <h1><i class="fas fa-edit"></i> Registrar Notas por Sesión</h1>
                <div class="user-info">
                    <span>Docente: <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></span>
                    <div class="user-avatar"><?php echo strtoupper(substr(obtenerNombreCompleto($usuario), 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Información MINEDU -->
            <div class="info-minedu">
                <h4><i class="fas fa-award"></i> Sistema de Evaluación Cualitativa - MINEDU</h4>
                <p style="margin: 0 0 15px 0; opacity: 0.95;">
                    La evaluación se realiza mediante una escala de calificación cualitativa que describe el nivel de
                    logro alcanzado por el estudiante en las competencias.
                </p>
                <div class="escalas-grid">
                    <div class="escala-item">
                        <strong><i class="fas fa-star"></i> AD - Logro Destacado</strong>
                        <small>El estudiante demuestra un nivel superior a lo esperado respecto a la
                            competencia.</small>
                    </div>
                    <div class="escala-item">
                        <strong><i class="fas fa-check-circle"></i> A - Logro Esperado</strong>
                        <small>El estudiante demuestra el nivel esperado respecto a la competencia.</small>
                    </div>
                    <div class="escala-item">
                        <strong><i class="fas fa-clock"></i> B - En Proceso</strong>
                        <small>El estudiante está próximo o cerca al nivel esperado de la competencia.</small>
                    </div>
                    <div class="escala-item">
                        <strong><i class="fas fa-seedling"></i> C - En Inicio</strong>
                        <small>El estudiante muestra un progreso mínimo en competencias según el nivel esperado.</small>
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
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-filter"></i> Filtros de Búsqueda</h3>
                </div>
                <div class="card-content">
                    <form method="GET" id="filtro-form">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Grado:</label>
                                <select name="grado" onchange="document.getElementById('filtro-form').submit()">
                                    <option value="">Seleccionar grado</option>
                                    <?php
                                    $grados_unicos = array_unique(array_column($grados_secciones, 'grado'));
                                    foreach ($grados_unicos as $grado): ?>
                                    <option value="<?php echo htmlspecialchars($grado); ?>"
                                        <?php echo (isset($filtros['grado']) && $filtros['grado'] == $grado) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($grado); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Sección:</label>
                                <select name="seccion" onchange="document.getElementById('filtro-form').submit()">
                                    <option value="">Seleccionar sección</option>
                                    <?php
                                    $secciones_filtradas = $grados_secciones;
                                    if (isset($filtros['grado'])) {
                                        $secciones_filtradas = array_filter($grados_secciones, function($item) use ($filtros) {
                                            return $item['grado'] == $filtros['grado'];
                                        });
                                    }
                                    $secciones_unicas = array_unique(array_column($secciones_filtradas, 'seccion'));
                                    foreach ($secciones_unicas as $seccion): ?>
                                    <option value="<?php echo htmlspecialchars($seccion); ?>"
                                        <?php echo (isset($filtros['seccion']) && $filtros['seccion'] == $seccion) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($seccion); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Curso:</label>
                                <select name="curso" onchange="document.getElementById('filtro-form').submit()"
                                    required>
                                    <option value="">Seleccionar curso</option>
                                    <?php foreach ($cursos_docente as $curso): ?>
                                    <option value="<?php echo $curso['id_curso']; ?>"
                                        <?php echo (isset($filtros['curso']) && $filtros['curso'] == $curso['id_curso']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($curso['nombre']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Número de Sesión:</label>
                                <?php if (!empty($filtros['curso']) && $numero_sesiones_asignadas > 0): ?>
                                <select name="sesion" onchange="document.getElementById('filtro-form').submit()">
                                    <option value="">Seleccionar sesión</option>
                                    <?php for ($i = 1; $i <= $numero_sesiones_asignadas; $i++): ?>
                                    <option value="<?php echo $i; ?>"
                                        <?php echo (isset($filtros['sesion']) && $filtros['sesion'] == $i) ? 'selected' : ''; ?>>
                                        Sesión <?php echo $i; ?>
                                    </option>
                                    <?php endfor; ?>
                                </select>
                                <small style="display: block; color: #7f8c8d; margin-top: 5px;">
                                    <i class="fas fa-info-circle"></i>
                                    Sesiones asignadas: <?php echo $numero_sesiones_asignadas; ?>
                                </small>
                                <?php else: ?>
                                <select name="sesion" disabled>
                                    <option value="">Primero seleccione un curso</option>
                                </select>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div style="text-align: center; margin-top: 15px;">
                            <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-info">
                                <i class="fas fa-redo"></i> Limpiar Filtros
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <?php if (!empty($filtros['curso']) && !empty($filtros['sesion']) && !empty($alumnos)): ?>

            <!-- Estado de la Sesión -->
            <?php
                $total = $estado_sesion['total_alumnos'];
                $con_nota = $estado_sesion['alumnos_con_nota'];
                $porcentaje = $total > 0 ? ($con_nota / $total) * 100 : 0;
            ?>

            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-chart-pie"></i> Estado de la Sesión <?php echo $filtros['sesion']; ?></h3>
                    <span class="badge badge-info">
                        <?php echo $filtros['sesion']; ?> de <?php echo $numero_sesiones_asignadas; ?> sesiones
                    </span>
                </div>
                <div class="card-content">
                    <?php if ($porcentaje == 100): ?>
                    <div
                        style="background: #d4edda; padding: 15px; border-radius: 8px; color: #155724; text-align: center;">
                        <i class="fas fa-check-circle" style="font-size: 24px;"></i>
                        <p style="margin: 10px 0 0 0; font-weight: 600;">¡Sesión Completa! Todos los estudiantes tienen
                            calificación.</p>
                    </div>
                    <?php elseif ($porcentaje > 0): ?>
                    <div
                        style="background: #fff3cd; padding: 15px; border-radius: 8px; color: #856404; text-align: center;">
                        <i class="fas fa-exclamation-triangle" style="font-size: 24px;"></i>
                        <p style="margin: 10px 0 0 0; font-weight: 600;">
                            Sesión Incompleta: <?php echo $con_nota; ?> de <?php echo $total; ?> estudiantes
                            (<?php echo round($porcentaje, 1); ?>%)
                        </p>
                    </div>
                    <?php else: ?>
                    <div
                        style="background: #d1ecf1; padding: 15px; border-radius: 8px; color: #0c5460; text-align: center;">
                        <i class="fas fa-clipboard-list" style="font-size: 24px;"></i>
                        <p style="margin: 10px 0 0 0; font-weight: 600;">Sesión Nueva: Ningún estudiante tiene
                            calificación.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Registro de Notas -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-users"></i> Calificar Estudiantes - Sesión <?php echo $filtros['sesion']; ?>
                    </h3>
                    <span class="badge badge-primary"><?php echo count($alumnos); ?> estudiantes</span>
                </div>
                <div class="card-content">

                    <?php if ($porcentaje < 100): ?>
                    <div class="bulk-actions">
                        <p><strong>Acciones Rápidas:</strong></p>
                        <button type="button" class="btn btn-success" onclick="llenarTodasNotas('A')">
                            <i class="fas fa-check-circle"></i> Todas con A
                        </button>
                        <button type="button" class="btn btn-warning" onclick="limpiarTodasNotas()">
                            <i class="fas fa-eraser"></i> Limpiar
                        </button>
                    </div>
                    <?php endif; ?>

                    <form method="POST" id="form-notas" onsubmit="return validarFormulario()">
                        <input type="hidden" name="registrar_notas_sesion" value="1">
                        <input type="hidden" name="numero_sesion" value="<?php echo $filtros['sesion']; ?>">
                        <input type="hidden" name="curso_id" value="<?php echo $filtros['curso']; ?>">

                        <table class="table table-notas">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Estudiante</th>
                                    <th>Grado y Sección</th>
                                    <th style="text-align: center;">Nivel de Logro</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $contador = 1;
                                foreach ($alumnos as $alumno):
                                    $tiene_nota = isset($notas_existentes[$alumno['dni']]);
                                    $nota_actual = $tiene_nota ? $notas_existentes[$alumno['dni']] : '';
                                ?>
                                <tr>
                                    <td><?php echo $contador++; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($alumno['nombres'] . ' ' . $alumno['apellidos']); ?></strong>
                                        <br>
                                        <small style="color: #7f8c8d;">DNI:
                                            <?php echo htmlspecialchars($alumno['dni']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($alumno['grado'] . ' - ' . $alumno['seccion']); ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <?php if ($tiene_nota): ?>
                                        <?php
                                            $badge_class = '';
                                            $icon = '';
                                            switch($nota_actual) {
                                                case 'AD':
                                                    $badge_class = 'badge-logro-destacado';
                                                    $icon = 'fa-star';
                                                    break;
                                                case 'A':
                                                    $badge_class = 'badge-logro-esperado';
                                                    $icon = 'fa-check-circle';
                                                    break;
                                                case 'B':
                                                    $badge_class = 'badge-en-proceso';
                                                    $icon = 'fa-clock';
                                                    break;
                                                case 'C':
                                                    $badge_class = 'badge-en-inicio';
                                                    $icon = 'fa-seedling';
                                                    break;
                                            }
                                            ?>
                                        <span class="<?php echo $badge_class; ?>">
                                            <i class="fas <?php echo $icon; ?>"></i>
                                            <?php echo htmlspecialchars($nota_actual); ?>
                                        </span>
                                        <input type="hidden" name="notas[<?php echo $alumno['dni']; ?>]"
                                            value="<?php echo htmlspecialchars($nota_actual); ?>"
                                            class="nota-input-hidden">
                                        <?php else: ?>
                                        <div class="nota-selector">
                                            <button type="button" class="nota-btn nota-ad" data-nota="AD"
                                                data-dni="<?php echo $alumno['dni']; ?>">
                                                <i class="fas fa-star"></i>
                                                <span>AD</span>
                                            </button>
                                            <button type="button" class="nota-btn nota-a" data-nota="A"
                                                data-dni="<?php echo $alumno['dni']; ?>">
                                                <i class="fas fa-check-circle"></i>
                                                <span>A</span>
                                            </button>
                                            <button type="button" class="nota-btn nota-b" data-nota="B"
                                                data-dni="<?php echo $alumno['dni']; ?>">
                                                <i class="fas fa-clock"></i>
                                                <span>B</span>
                                            </button>
                                            <button type="button" class="nota-btn nota-c" data-nota="C"
                                                data-dni="<?php echo $alumno['dni']; ?>">
                                                <i class="fas fa-seedling"></i>
                                                <span>C</span>
                                            </button>
                                        </div>
                                        <input type="hidden" name="notas[<?php echo $alumno['dni']; ?>]" value=""
                                            class="nota-input" data-dni="<?php echo $alumno['dni']; ?>">
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($tiene_nota): ?>
                                        <span class="badge badge-success">
                                            <i class="fas fa-check"></i> Calificado
                                        </span>
                                        <?php else: ?>
                                        <span class="badge badge-warning">
                                            <i class="fas fa-hourglass-half"></i> Pendiente
                                        </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>

                        <?php if ($porcentaje < 100): ?>
                        <div
                            style="text-align: center; margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-save"></i> Guardar Calificaciones
                            </button>
                            <p style="margin: 10px 0 0 0; color: #7f8c8d; font-size: 14px;">
                                <i class="fas fa-info-circle"></i> Solo se guardarán las calificaciones nuevas. Las
                                existentes no se modificarán.
                            </p>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <?php elseif (!empty($filtros['curso']) && !empty($filtros['sesion']) && empty($alumnos)): ?>
            <div class="card">
                <div class="card-content">
                    <div style="text-align: center; padding: 40px;">
                        <i class="fas fa-users-slash" style="font-size: 60px; color: #bdc3c7; margin-bottom: 20px;"></i>
                        <h3 style="color: #7f8c8d;">No hay estudiantes matriculados</h3>
                        <p style="color: #95a5a6;">
                            No se encontraron estudiantes para esta combinación de filtros.
                            <br>Verifica los grados, secciones y cursos seleccionados.
                        </p>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>

    <script>
    // Funciones para el sistema cualitativo - CON DEBUGGING
    document.addEventListener('DOMContentLoaded', function() {
        console.log('DOM cargado - Inicializando sistema de notas cualitativas');

        // Event listeners para los botones de nota
        document.querySelectorAll('.nota-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault(); // Prevenir comportamiento por defecto

                const nota = this.dataset.nota;
                const dni = this.dataset.dni;
                const input = document.querySelector(`input.nota-input[data-dni="${dni}"]`);

                console.log('Botón clickeado:', {
                    nota,
                    dni,
                    input
                });

                if (input) {
                    // Remover selección de otros botones del mismo alumno
                    const container = this.closest('.nota-selector');
                    container.querySelectorAll('.nota-btn').forEach(btn => {
                        btn.classList.remove('selected');
                    });

                    // Seleccionar este botón
                    this.classList.add('selected');
                    input.value = nota;

                    console.log('Nota asignada:', input.name, '=', input.value);
                } else {
                    console.error('No se encontró el input para el DNI:', dni);
                }
            });
        });
    });

    // Función para llenar todas las notas con un valor específico
    function llenarTodasNotas(valor) {
        console.log('Llenando todas las notas con:', valor);
        let contador = 0;

        document.querySelectorAll('.nota-selector').forEach(selector => {
            const buttons = selector.querySelectorAll('.nota-btn');
            const input = selector.parentElement.querySelector('.nota-input');

            if (input && input.value === '') {
                // Remover todas las selecciones
                buttons.forEach(btn => btn.classList.remove('selected'));

                // Seleccionar el botón correspondiente
                const targetBtn = selector.querySelector(`.nota-btn[data-nota="${valor}"]`);
                if (targetBtn) {
                    targetBtn.classList.add('selected');
                    input.value = valor;
                    contador++;
                    console.log('Nota asignada:', input.name, '=', input.value);
                }
            }
        });

        console.log(`Se llenaron ${contador} notas con ${valor}`);
        alert(`Se asignó la calificación "${valor}" a ${contador} estudiante(s)`);
    }
    // Función para limpiar todas las notas
    function limpiarTodasNotas() {
        console.log('Limpiando todas las notas');
        let contador = 0;

        document.querySelectorAll('.nota-selector').forEach(selector => {
            const buttons = selector.querySelectorAll('.nota-btn');
            const input = selector.parentElement.querySelector('.nota-input');

            if (input && input.value === '') {
                buttons.forEach(btn => btn.classList.remove('selected'));
                input.value = '';
                contador++;
            }
        });

        console.log(`Se limpiaron ${contador} notas`);
    }

    // Validar formulario antes de enviar
    function validarFormulario() {
        console.log('Validando formulario...');

        const inputs = document.querySelectorAll('.nota-input');
        let notasValidas = 0;
        const notasDetalle = [];

        inputs.forEach(input => {
            if (input.value !== '') {
                notasValidas++;
                notasDetalle.push({
                    dni: input.dataset.dni,
                    nota: input.value,
                    name: input.name
                });
            }
        });

        console.log('Notas a enviar:', notasDetalle);
        console.log('Total de notas válidas:', notasValidas);

        if (notasValidas === 0) {
            alert('Debe seleccionar al menos una calificación para continuar.');
            return false;
        }

        const mensaje =
            `¿Está seguro de que desea registrar ${notasValidas} calificación(es)?\n\nEsta acción no se puede deshacer.`;
        const confirmado = confirm(mensaje);

        console.log('Usuario confirmó:', confirmado);

        return confirmado;
    }
    const formNotas = document.getElementById('form-notas');
    if (formNotas) {
        console.log('Formulario encontrado, agregando event listener');

        formNotas.addEventListener('submit', function(e) {
            console.log('Formulario enviado');

            // Mostrar todos los datos del formulario
            const formData = new FormData(this);
            console.log('Datos del formulario:');
            for (let [key, value] of formData.entries()) {
                console.log(key, '=', value);
            }

            if (!validarFormulario()) {
                e.preventDefault();
                console.log('Validación falló, envío cancelado');
            } else {
                console.log('Validación exitosa, enviando formulario...');
            }
        });
    } else {
        console.error('No se encontró el formulario con id "form-notas"');
    }

    // Verificar estado inicial
    console.log('Botones de nota encontrados:', document.querySelectorAll('.nota-btn').length);
    console.log('Inputs de nota encontrados:', document.querySelectorAll('.nota-input').length);
    </script>
</body>

</html>