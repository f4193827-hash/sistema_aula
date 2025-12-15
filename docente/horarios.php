<?php
require_once '../utilidades/SessionManager.php';
require_once '../controllers/DirectorHorarioController.php';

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
$horarioController = new DirectorHorarioController();

// Procesar acciones POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Subir nuevo horario
    if (isset($_POST['subir_horario'])) {
        $datos = [
            'tipo' => $_POST['tipo'],
            'titulo' => trim($_POST['titulo']),
            'descripcion' => trim($_POST['descripcion']),
            'grado' => $_POST['grado'] ?? null,
            'seccion' => $_POST['seccion'] ?? null,
            'dni_docente' => $_POST['dni_docente'] ?? null,
            'año_academico' => $_POST['año_academico'] ?? date('Y'),
            'dni_director' => $usuario['dni']
        ];

        $archivo = $_FILES['imagen_horario'] ?? null;

        $resultado = $horarioController->crearHorario($datos, $archivo);
        $_SESSION['mensaje'] = $resultado['mensaje'];
        $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';

        header("Location: horarios.php");
        exit();
    }

    // Eliminar horario
    if (isset($_POST['eliminar_horario']) && isset($_POST['id_horario'])) {
        $idHorario = intval($_POST['id_horario']);
        $resultado = $horarioController->eliminarHorario($idHorario, $usuario['dni']);
        $_SESSION['mensaje'] = $resultado['mensaje'];
        $_SESSION['tipo_mensaje'] = $resultado['exito'] ? 'success' : 'error';

        header("Location: horarios.php");
        exit();
    }
}

// Obtener estadísticas
$rol_usuario = $usuario['rol'];
$dni_usuario = $usuario['dni'];

// Obtener horarios según el rol
if ($rol_usuario == 'director') {
    $resultadoStats = $horarioController->obtenerEstadisticas($dni_usuario);
    $stats_horarios = $resultadoStats['exito'] ? $resultadoStats['estadisticas'] : [];

    // Filtros
    $filtro_tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
    $filtro_grado = isset($_GET['grado']) ? $_GET['grado'] : '';

    $filtros = [];
    if (!empty($filtro_tipo)) {
        $filtros['tipo'] = $filtro_tipo;
    }
    if (!empty($filtro_grado)) {
        $filtros['grado'] = $filtro_grado;
    }

    // Obtener horarios enviados
    $resultadoHorarios = $horarioController->obtenerHorariosEnviados($dni_usuario, $filtros);
    $horarios = $resultadoHorarios['exito'] ? $resultadoHorarios['horarios'] : [];

    // Obtener docentes y grados para formularios
    $resultadoDocentes = $horarioController->obtenerDocentes();
    $docentes = $resultadoDocentes['exito'] ? $resultadoDocentes['docentes'] : [];

    $resultadoGrados = $horarioController->obtenerGradosSecciones();
    $grados_secciones = $resultadoGrados['exito'] ? $resultadoGrados['grados_secciones'] : [];

} elseif ($rol_usuario == 'docente') {
    $resultadoHorarios = $horarioController->obtenerHorariosDocente($dni_usuario);
    $horarios = $resultadoHorarios['exito'] ? $resultadoHorarios['horarios'] : [];

    // Estadísticas para docentes
    $stats_horarios = [];
    $stats_horarios['total_horarios'] = count($horarios);
    $stats_horarios['horarios_atencion'] = count(array_filter($horarios, function ($h) {
        return $h['tipo'] == 'atencion_padres';
    }));
    $stats_horarios['horarios_generales'] = count(array_filter($horarios, function ($h) {
        return $h['tipo'] == 'general';
    }));

} else { // tutor
    $resultadoHorarios = $horarioController->obtenerHorariosTutor($dni_usuario);
    $horarios = $resultadoHorarios['exito'] ? $resultadoHorarios['horarios'] : [];

    // Estadísticas para tutores
    $stats_horarios = [];
    $stats_horarios['total_horarios'] = count($horarios);
    $stats_horarios['horarios_clases'] = count(array_filter($horarios, function ($h) {
        return $h['tipo'] == 'clases';
    }));
    $stats_horarios['horarios_generales'] = count(array_filter($horarios, function ($h) {
        return $h['tipo'] == 'general';
    }));
}

if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Horarios - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../styles/dashboard_docente.css">
    <link rel="stylesheet" href="../styles/comunicados.css">
    <style>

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
                    <li><a href="comunicados.php"><i class="fas fa-bullhorn"></i> Comunicados</a></li>
                    <li><a href="horarios.php" class="active"><i class="fas fa-clock"></i> Horarios</a></li>
                    <li><a href="configuracion.php"><i class="fas fa-cog"></i> Configuración</a></li>
                <?php elseif ($rol_usuario == 'docente'): ?>
                    <li><a href="dashboard_docente.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="alumnos.php"><i class="fas fa-users"></i> Alumnos</a></li>
                    <li><a href="notas.php"><i class="fas fa-chart-bar"></i> Notas</a></li>
                    <li><a href="solicitudes.php"><i class="fas fa-clipboard-list"></i> Solicitudes</a></li>
                    <li><a href="comunicados.php"><i class="fas fa-bullhorn"></i> Comunicados</a></li>
                    <li><a href="horarios.php" class="active"><i class="fas fa-clock"></i> Horarios</a></li>
                    <li><a href="configuracion.php"><i class="fas fa-cog"></i> Configuración</a></li>
                <?php else: ?>
                    <li><a href="dashboard_tutor.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="alumnos_tutor.php"><i class="fas fa-user-graduate"></i> Mis Alumnos</a></li>
                    <li><a href="horarios.php" class="active"><i class="fas fa-clock"></i> Horarios</a></li>
                    <li><a href="comunicados.php"><i class="fas fa-bullhorn"></i> Comunicados</a></li>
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
                <h1><i class="fas fa-clock"></i> Horarios</h1>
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
                        <h4><?php echo $stats_horarios['total'] ?? 0; ?></h4>
                        <p><i class="fas fa-clock"></i> Total Horarios</p>
                    </div>
                    <div class="stat-comunicado">
                        <h4><?php echo $stats_horarios['por_tipo']['clases'] ?? 0; ?></h4>
                        <p><i class="fas fa-chalkboard"></i> Horarios de Clases</p>
                    </div>
                    <div class="stat-comunicado">
                        <h4><?php echo $stats_horarios['por_tipo']['atencion_padres'] ?? 0; ?></h4>
                        <p><i class="fas fa-users"></i> Atención Padres</p>
                    </div>
                    <div class="stat-comunicado">
                        <h4><?php echo $stats_horarios['horarios_mes'] ?? 0; ?></h4>
                        <p><i class="fas fa-calendar"></i> Este Mes</p>
                    </div>
                <?php else: ?>
                    <div class="stat-comunicado">
                        <h4><?php echo $stats_horarios['total_horarios'] ?? 0; ?></h4>
                        <p><i class="fas fa-clock"></i> Total Horarios</p>
                    </div>
                    <?php if ($rol_usuario == 'docente'): ?>
                        <div class="stat-comunicado">
                            <h4><?php echo $stats_horarios['horarios_atencion'] ?? 0; ?></h4>
                            <p><i class="fas fa-users"></i> Atención</p>
                        </div>
                        <div class="stat-comunicado">
                            <h4><?php echo $stats_horarios['horarios_generales'] ?? 0; ?></h4>
                            <p><i class="fas fa-globe"></i> Generales</p>
                        </div>
                    <?php else: ?>
                        <div class="stat-comunicado">
                            <h4><?php echo $stats_horarios['horarios_clases'] ?? 0; ?></h4>
                            <p><i class="fas fa-chalkboard"></i> Clases</p>
                        </div>
                        <div class="stat-comunicado">
                            <h4><?php echo $stats_horarios['horarios_generales'] ?? 0; ?></h4>
                            <p><i class="fas fa-globe"></i> Generales</p>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <?php if ($rol_usuario == 'director'): ?>
                <!-- Filtros Avanzados -->
                <div class="filter-section">
                    <h4><i class="fas fa-filter"></i> Filtros Avanzados</h4>
                    <form method="GET" class="filter-row">
                        <div class="filter-group">
                            <label for="tipo">Filtrar por Tipo:</label>
                            <select name="tipo" id="tipo">
                                <option value="">Todos los tipos</option>
                                <option value="clases" <?php echo $filtro_tipo == 'clases' ? 'selected' : ''; ?>>Horarios
                                    de Clases</option>
                                <option value="atencion_padres" <?php echo $filtro_tipo == 'atencion_padres' ? 'selected' : ''; ?>>Atención a Padres
                                </option>
                                <option value="general" <?php echo $filtro_tipo == 'general' ? 'selected' : ''; ?>>
                                    Generales</option>
                            </select>
                        </div>

                        <div class="filter-group">
                            <label for="grado">Filtrar por Grado:</label>
                            <select name="grado" id="grado">
                                <option value="">Todos los grados</option>
                                <?php
                                $grados_unicos = array_unique(array_column($grados_secciones, 'grado'));
                                foreach ($grados_unicos as $grado):
                                    ?>
                                    <option value="<?php echo $grado; ?>" <?php echo $filtro_grado == $grado ? 'selected' : ''; ?>>
                                        <?php echo $grado; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="filter-buttons">
                            <button type="submit" class="btn-filter btn-primary">
                                <i class="fas fa-search"></i> Filtrar
                            </button>
                            <a href="horarios.php" class="btn-filter btn-secondary">
                                <i class="fas fa-times"></i> Limpiar
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Formulario para subir horarios -->
                <div class="form-upload">
                    <h3><i class="fas fa-upload"></i> Subir Nuevo Horario</h3>
                    <form method="POST" enctype="multipart/form-data" id="formSubirHorario">
                        <input type="hidden" name="subir_horario" value="1">

                        <div class="form-row">
                            <div class="form-group">
                                <label for="tipo_horario">Tipo de Horario *</label>
                                <select id="tipo_horario" name="tipo" required>
                                    <option value="">Seleccionar tipo</option>
                                    <option value="clases">Horario de Clases</option>
                                    <option value="atencion_padres">Atención a Padres</option>
                                    <option value="general">Horario General</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="titulo">Título del Horario *</label>
                                <input type="text" id="titulo" name="titulo" required
                                    placeholder="Ej: Horario 3° C - Turno Tarde">
                            </div>
                        </div>

                        <!-- Campos condicionales para Horario de Clases -->
                        <div class="form-row conditional-field" id="campos_clases">
                            <div class="form-group">
                                <label for="grado_clase">Grado *</label>
                                <select id="grado_clase" name="grado">
                                    <option value="">Seleccionar grado</option>
                                    <?php foreach ($grados_unicos as $grado): ?>
                                        <option value="<?php echo $grado; ?>"><?php echo $grado; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="seccion_clase">Sección *</label>
                                <select id="seccion_clase" name="seccion">
                                    <option value="">Seleccionar sección</option>
                                    <?php
                                    $secciones_unicas = array_unique(array_column($grados_secciones, 'seccion'));
                                    foreach ($secciones_unicas as $seccion):
                                        ?>
                                        <option value="<?php echo $seccion; ?>"><?php echo $seccion; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Campos condicionales para Atención a Padres -->
                        <div class="form-row conditional-field" id="campos_atencion">
                            <div class="form-group">
                                <label for="dni_docente">Docente *</label>
                                <select id="dni_docente" name="dni_docente">
                                    <option value="">Seleccionar docente</option>
                                    <?php foreach ($docentes as $docente): ?>
                                        <option value="<?php echo $docente['dni']; ?>">
                                            <?php echo $docente['apellido'] . ', ' . $docente['nombre']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="descripcion">Descripción</label>
                            <textarea id="descripcion" name="descripcion" rows="3"
                                placeholder="Información adicional sobre el horario (opcional)"></textarea>
                        </div>

                        <div class="form-group">
                            <label>Imagen del Horario * (JPG, PNG, GIF - Max 5MB)</label>
                            <div class="file-input-wrapper">
                                <input type="file" id="imagen_horario" name="imagen_horario" accept="image/*" required>
                                <label for="imagen_horario" class="file-input-label" id="file-label">
                                    <i class="fas fa-cloud-upload-alt"></i>
                                    <span id="file-name">Seleccionar imagen</span>
                                </label>
                            </div>
                        </div>

                        <button type="submit" class="btn-enviar">
                            <i class="fas fa-upload"></i> Subir Horario
                        </button>
                    </form>
                </div>
            <?php endif; ?>

            <!-- Lista de horarios -->
            <div class="comunicados-lista">
                <h3><i class="fas fa-list"></i>
                    <?php echo $rol_usuario == 'director' ? 'Horarios Publicados' : 'Horarios Disponibles'; ?>
                </h3>

                <?php if (!empty($horarios)): ?>
                    <?php foreach ($horarios as $horario): ?>
                        <div class="horario-item <?php echo $horario['tipo']; ?>">
                            <div class="horario-header">
                                <h4 class="horario-titulo">
                                    <?php echo htmlspecialchars($horario['titulo']); ?>
                                </h4>
                                <div class="comunicado-meta">
                                    <span class="tipo-badge tipo-<?php echo $horario['tipo']; ?>">
                                        <?php
                                        $tipo_texto = $horario['tipo'] == 'clases' ? 'CLASES' :
                                            ($horario['tipo'] == 'atencion_padres' ? 'ATENCIÓN' : 'GENERAL');
                                        echo $tipo_texto;
                                        ?>
                                    </span>
                                    <small><?php echo date('d/m/Y', strtotime($horario['fecha_subida'])); ?></small>
                                </div>
                            </div>

                            <?php if (!empty($horario['descripcion'])): ?>
                                <div class="comunicado-mensaje">
                                    <?php echo nl2br(htmlspecialchars($horario['descripcion'])); ?>
                                </div>
                            <?php endif; ?>

                            <div class="horario-imagen-container">
                                <img src="<?php echo htmlspecialchars($horario['ruta_imagen']); ?>"
                                    alt="<?php echo htmlspecialchars($horario['titulo']); ?>"
                                    onclick="verImagenGrande('<?php echo htmlspecialchars($horario['ruta_imagen']); ?>', '<?php echo htmlspecialchars($horario['titulo']); ?>')">
                            </div>

                            <div class="horario-footer">
                                <div>
                                    <?php if ($horario['tipo'] == 'clases'): ?>
                                        <strong>Grado:</strong> <?php echo htmlspecialchars($horario['grado']); ?> -
                                        <strong>Sección:</strong> <?php echo htmlspecialchars($horario['seccion']); ?>
                                    <?php elseif ($horario['tipo'] == 'atencion_padres' && isset($horario['docente_nombre'])): ?>
                                        <strong>Docente:</strong>
                                        <?php echo htmlspecialchars($horario['docente_nombre'] . ' ' . $horario['docente_apellido']); ?>
                                    <?php else: ?>
                                        <strong>Tipo:</strong> Horario General
                                    <?php endif; ?>
                                    <br>
                                    <strong>Publicado por:</strong>
                                    <?php echo htmlspecialchars($horario['director_nombre'] . ' ' . $horario['director_apellido']); ?>
                                </div>

                                <?php if ($rol_usuario == 'director'): ?>
                                    <div class="horario-actions">
                                        <form method="POST" style="display: inline;"
                                            onsubmit="return confirm('¿Está seguro de que desea eliminar este horario?');">
                                            <input type="hidden" name="eliminar_horario" value="1">
                                            <input type="hidden" name="id_horario" value="<?php echo $horario['id_horario']; ?>">
                                            <button type="submit" class="btn-eliminar" title="Eliminar horario">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-comunicados">
                        <i class="fas fa-inbox"></i>
                        <p>No hay horarios disponibles en este momento</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal para ver imagen en grande -->
    <div id="modalImagen" class="modal-imagen" onclick="cerrarModal()">
        <div class="modal-content-imagen">
            <span class="close-modal">&times;</span>
            <img id="imagenGrande" src="" alt="">
            <div id="tituloImagen"></div>
        </div>
    </div>

    <script>
        // Manejo de campos condicionales según tipo de horario
        document.addEventListener('DOMContentLoaded', function () {
            const tipoHorario = document.getElementById('tipo_horario');
            const camposClases = document.getElementById('campos_clases');
            const camposAtencion = document.getElementById('campos_atencion');
            const inputFile = document.getElementById('imagen_horario');
            const fileName = document.getElementById('file-name');

            // Ocultar todos los campos condicionales al inicio
            if (camposClases) camposClases.style.display = 'none';
            if (camposAtencion) camposAtencion.style.display = 'none';

            // Cambiar campos según tipo seleccionado
            if (tipoHorario) {
                tipoHorario.addEventListener('change', function () {
                    // Ocultar todos
                    if (camposClases) camposClases.style.display = 'none';
                    if (camposAtencion) camposAtencion.style.display = 'none';

                    // Resetear required
                    document.querySelectorAll('.conditional-field select').forEach(select => {
                        select.removeAttribute('required');
                    });

                    // Mostrar según selección
                    if (this.value === 'clases') {
                        camposClases.style.display = 'flex';
                        document.getElementById('grado_clase').setAttribute('required', 'required');
                        document.getElementById('seccion_clase').setAttribute('required', 'required');
                    } else if (this.value === 'atencion_padres') {
                        camposAtencion.style.display = 'flex';
                        document.getElementById('dni_docente').setAttribute('required', 'required');
                    }
                });
            }

            // Mostrar nombre del archivo seleccionado
            if (inputFile) {
                inputFile.addEventListener('change', function () {
                    if (this.files && this.files[0]) {
                        const file = this.files[0];
                        fileName.textContent = file.name;

                        // Validar tamaño
                        if (file.size > 5 * 1024 * 1024) {
                            alert('El archivo es demasiado grande. Máximo 5MB.');
                            this.value = '';
                            fileName.textContent = 'Seleccionar imagen';
                        }
                    }
                });
            }
        });

        // Función para ver imagen en grande
        function verImagenGrande(src, titulo) {
            const modal = document.getElementById('modalImagen');
            const img = document.getElementById('imagenGrande');
            const tituloDiv = document.getElementById('tituloImagen');

            img.src = src;
            tituloDiv.textContent = titulo;
            modal.style.display = 'flex';
        }

        // Función para cerrar modal
        function cerrarModal() {
            document.getElementById('modalImagen').style.display = 'none';
        }

        // Cerrar modal con ESC
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                cerrarModal();
            }
        });
    </script>

    <style>
        /* Estilos adicionales para horarios */
        .horario-item {
            background: white;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-left: 4px solid #3498db;
            transition: all 0.3s ease;
            margin-bottom: 20px;
        }

        .horario-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.15);
        }

        .horario-item.clases {
            border-left-color: #3498db;
        }

        .horario-item.atencion_padres {
            border-left-color: #e67e22;
        }

        .horario-item.general {
            border-left-color: #27ae60;
        }

        .horario-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .horario-titulo {
            font-size: 18px;
            font-weight: 600;
            color: #2c3e50;
            margin: 0;
        }

        .tipo-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            color: white;
        }

        .tipo-clases {
            background: #3498db;
        }

        .tipo-atencion_padres {
            background: #e67e22;
        }

        .tipo-general {
            background: #27ae60;
        }

        .horario-imagen-container {
            margin: 15px 0;
            text-align: center;
        }

        .horario-imagen-container img {
            max-width: 100%;
            max-height: 400px;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .horario-imagen-container img:hover {
            transform: scale(1.02);
        }

        .horario-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 15px;
            border-top: 1px solid #eee;
            font-size: 14px;
            color: #7f8c8d;
        }

        .horario-actions {
            display: flex;
            gap: 10px;
        }

        .btn-eliminar {
            background: #e74c3c;
            color: white;
            padding: 8px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: background 0.3s ease;
        }

        .btn-eliminar:hover {
            background: #c0392b;
        }

        /* Modal para imagen grande */
        .modal-imagen {
            display: none;
            position: fixed;
            z-index: 10000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.9);
            align-items: center;
            justify-content: center;
        }

        .modal-content-imagen {
            position: relative;
            max-width: 90%;
            max-height: 90%;
        }

        .modal-content-imagen img {
            max-width: 100%;
            max-height: 80vh;
            border-radius: 8px;
        }

        #tituloImagen {
            color: white;
            text-align: center;
            padding: 15px;
            font-size: 18px;
            font-weight: 600;
        }

        .close-modal {
            position: absolute;
            top: -40px;
            right: 0;
            color: white;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
        }

        .close-modal:hover {
            color: #ccc;
        }

        /* Formulario de subida */
        .form-upload {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 25px;
        }

        .form-upload h3 {
            margin-bottom: 20px;
            color: #2c3e50;
        }

        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .conditional-field {
            display: none;
        }

        .file-input-wrapper {
            position: relative;
        }

        .file-input-wrapper input[type="file"] {
            display: none;
        }

        .file-input-label {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 15px;
            background: #ecf0f1;
            border: 2px dashed #bdc3c7;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .file-input-label:hover {
            background: #d5dbdb;
            border-color: #95a5a6;
        }

        .no-comunicados {
            text-align: center;
            padding: 60px 20px;
            color: #7f8c8d;
        }

        .no-comunicados i {
            font-size: 64px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        /* Filtros */
        .filter-section {
            background: white;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .filter-section h4 {
            margin-bottom: 15px;
            color: #2c3e50;
        }

        .filter-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            align-items: end;
        }

        .filter-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #555;
        }

        .filter-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }

        .filter-buttons {
            display: flex;
            gap: 10px;
        }

        .btn-filter {
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: #3498db;
            color: white;
        }

        .btn-primary:hover {
            background: #2980b9;
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            .filter-row {
                grid-template-columns: 1fr;
            }

            .horario-header {
                flex-direction: column;
                gap: 10px;
            }

            .horario-footer {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
        }
    </style>
</body>

</html>