<?php
// docente/mis_notas.php
require_once __DIR__ . '/../utilidades/SessionManager.php';
require_once __DIR__ . '/../controllers/UsuarioController.php';
require_once __DIR__ . '/../controllers/AlumnoController.php';
require_once __DIR__ . '/../models/CursoModel.php';
require_once __DIR__ . '/../models/NotaModel.php';

// Manejar el logout directo
if (isset($_GET['logout']) && $_GET['logout'] == '1') {
    $usuarioController = new UsuarioController();
    $resultado = $usuarioController->cerrarSesion();
    header("Location: " . $resultado['ruta']);
    exit();
}

// Verificar acceso a la página
$sessionManager = verificarAccesoPagina('mis_notas.php');
$usuarioController = new UsuarioController();
$alumnoController = new AlumnoController();
$cursoModel = new CursoModel();
$notaModel = new NotaModel();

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

// Procesar eliminación de nota
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar_nota'])) {
    $id_nota = $_POST['id_nota'];

    $resultado = $notaModel->eliminar($id_nota, $dni_docente);

    if ($resultado) {
        $_SESSION['mensaje'] = "Nota eliminada exitosamente";
        $_SESSION['tipo_mensaje'] = "success";
    } else {
        $_SESSION['mensaje'] = "Error al eliminar la nota. Verifique que no tenga solicitudes pendientes.";
        $_SESSION['tipo_mensaje'] = "danger";
    }

    header("Location: " . $_SERVER['PHP_SELF'] . "?" . http_build_query($_GET));
    exit();
}

// Procesar filtros
$filtros = [];
if (isset($_GET['curso']) && !empty($_GET['curso'])) {
    $filtros['curso'] = $_GET['curso'];
}
if (isset($_GET['grado']) && !empty($_GET['grado'])) {
    $filtros['grado'] = $_GET['grado'];
}
if (isset($_GET['seccion']) && !empty($_GET['seccion'])) {
    $filtros['seccion'] = $_GET['seccion'];
}
if (isset($_GET['mes']) && !empty($_GET['mes'])) {
    $filtros['mes'] = $_GET['mes'];
}
if (isset($_GET['año']) && !empty($_GET['año'])) {
    $filtros['año'] = $_GET['año'];
} else {
    $filtros['año'] = date('Y');
}

// Obtener estadísticas del docente
$stats = $notaModel->obtenerEstadisticasDocente($dni_docente);

// Obtener cursos del docente para filtros
$cursos_docente = $cursoModel->obtenerPorDocente($dni_docente, $filtros['año']);

// Obtener grados y secciones únicos
$grados_secciones_result = $alumnoController->obtenerGradosSecciones($dni_docente);
$grados_secciones = $grados_secciones_result['grados_secciones'] ?? [];

// Obtener notas con filtros
$notas = $notaModel->obtenerPorDocente($dni_docente, $filtros);

// Obtener datos para gráficos
$datos_graficos = $notaModel->obtenerDatosGraficos($dni_docente, 6);

// Agregar solicitudes pendientes a las estadísticas
global $conn;
$query_solicitudes = "SELECT COUNT(*) as count 
                     FROM solicitudes_modificacion 
                     WHERE dni_docente = ? AND estado = 'pendiente'";
$stmt = $conn->prepare($query_solicitudes);
$stmt->bind_param("s", $dni_docente);
$stmt->execute();
$stats['solicitudes_pendientes'] = $stmt->get_result()->fetch_assoc()['count'];
$stmt->close();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Notas - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/dashboard_docente.css">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/mis_notas.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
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
                <li><a href="mis_notas.php" class="active"><i class="fas fa-chart-line"></i> Mis Notas</a></li>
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
                <h1><i class="fas fa-chart-line"></i> Mis Notas Registradas</h1>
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

            <!-- Stats Cards - CORREGIDO PARA NOTAS CUALITATIVAS -->
            <div class="stats-grid">
                <div class="stat-card blue">
                    <div class="icon"><i class="fas fa-clipboard-list"></i></div>
                    <div class="stat-card-content">
                        <h3><?php echo $stats['total_notas']; ?></h3>
                        <p>Total de Notas</p>
                    </div>
                </div>
                <div class="stat-card green">
                    <div class="icon"><i class="fas fa-chart-bar"></i></div>
                    <div class="stat-card-content">
                        <h3><?php
                        // Mostrar la distribución de notas en lugar del promedio
                        $distribucion = $stats['distribucion'] ?? [];
                        if (!empty($distribucion)) {
                            $nota_predominante = array_key_first($distribucion);
                            echo $nota_predominante;
                        } else {
                            echo 'N/A';
                        }
                        ?></h3>
                        <p>Nota Predominante</p>
                    </div>
                </div>
                <div class="stat-card orange">
                    <div class="icon"><i class="fas fa-calendar-alt"></i></div>
                    <div class="stat-card-content">
                        <h3><?php echo $stats['notas_mes']; ?></h3>
                        <p>Notas Este Mes</p>
                    </div>
                </div>
                <div class="stat-card red">
                    <div class="icon"><i class="fas fa-clock"></i></div>
                    <div class="stat-card-content">
                        <h3><?php echo $stats['solicitudes_pendientes']; ?></h3>
                        <p>Solicitudes Pendientes</p>
                    </div>
                </div>
            </div>


            <!-- Gráfico de Evolución -->
            <?php if (!empty($datos_graficos)): ?>
            <div class="chart-container">
                <h3><i class="fas fa-chart-area"></i> Evolución de Notas - Últimos 6 Meses</h3>
                <div class="chart-wrapper">
                    <canvas id="graficoEvolucion"></canvas>
                </div>
            </div>
            <?php endif; ?>

            <!-- Filtros -->
            <div class="filters">
                <h3><i class="fas fa-filter"></i> Filtrar Notas</h3>
                <form method="GET">
                    <div class="filter-group">
                        <label>Curso:</label>
                        <select name="curso">
                            <option value="">Todos los cursos</option>
                            <?php foreach ($cursos_docente as $curso): ?>
                            <option value="<?php echo $curso['id_curso']; ?>"
                                <?php echo (isset($filtros['curso']) && $filtros['curso'] == $curso['id_curso']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($curso['nombre']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Grado:</label>
                        <select name="grado">
                            <option value="">Todos los grados</option>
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



                    <div class="filter-group">
                        <label>Mes:</label>
                        <select name="mes">
                            <option value="">Todos los meses</option>
                            <?php
                            $meses = [
                                1 => 'Enero',
                                2 => 'Febrero',
                                3 => 'Marzo',
                                4 => 'Abril',
                                5 => 'Mayo',
                                6 => 'Junio',
                                7 => 'Julio',
                                8 => 'Agosto',
                                9 => 'Septiembre',
                                10 => 'Octubre',
                                11 => 'Noviembre',
                                12 => 'Diciembre'
                            ];
                            foreach ($meses as $num => $nombre): ?>
                            <option value="<?php echo $num; ?>"
                                <?php echo (isset($filtros['mes']) && $filtros['mes'] == $num) ? 'selected' : ''; ?>>
                                <?php echo $nombre; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <label>Año:</label>
                        <select name="año">
                            <?php for ($i = date('Y'); $i >= date('Y') - 3; $i--): ?>
                            <option value="<?php echo $i; ?>"
                                <?php echo (isset($filtros['año']) && $filtros['año'] == $i) ? 'selected' : ''; ?>>
                                <?php echo $i; ?>
                            </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="filter-group">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filtrar
                        </button>
                    </div>

                    <div class="filter-group">
                        <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-info">
                            <i class="fas fa-redo"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>

            <!-- Botones de Exportación -->
            <div class="export-buttons">
                <button class="btn btn-success" onclick="exportarExcel()">
                    <i class="fas fa-file-excel"></i> Exportar Excel
                </button>
            </div>

            <!-- Lista de Notas -->
            <div class="card">
                <div class="card-header">
                    <h3><i class="fas fa-list"></i> Listado de Notas</h3>
                </div>
                <div class="card-content">
                    <?php if (count($notas) > 0): ?>
                    <div class="table-responsive">
                        <table class="table" id="tabla-notas">
                            <thead>
                                <tr>
                                    <th>Fecha Registro</th>
                                    <th>Estudiante</th>
                                    <th>Curso</th>
                                    <th>Grado/Sección</th>
                                    <th>Sesión</th>
                                    <th>Nota</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <!-- Tabla de Notas - CORREGIDO PARA VALOR_NOTA -->
                            <tbody>
                                <?php foreach ($notas as $nota):
                                        // Determinar clase según nota cualitativa
                                        $valor = $nota['valor_nota'];
                                        $clase_nota = '';
                                        switch ($valor) {
                                            case 'AD':
                                                $clase_nota = 'nota-alta';
                                                break;
                                            case 'A':
                                                $clase_nota = 'nota-media-alta';
                                                break;
                                            case 'B':
                                                $clase_nota = 'nota-media';
                                                break;
                                            case 'C':
                                                $clase_nota = 'nota-baja';
                                                break;
                                            default:
                                                $clase_nota = '';
                                        }
                                        ?>
                                <tr class="<?php echo $clase_nota; ?>">
                                    <td><?php echo date('d/m/Y H:i', strtotime($nota['fecha_registro'])); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($nota['nombres'] . ' ' . $nota['apellidos']); ?></strong>
                                        <br><small
                                            class="text-muted"><?php echo htmlspecialchars($nota['alumno_dni']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($nota['curso_nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($nota['grado'] . ' - ' . $nota['seccion']); ?></td>
                                    <td>
                                        <span class="badge badge-info">Sesión
                                            <?php echo $nota['numero_sesion']; ?></span>
                                    </td>
                                    <td>
                                        <?php
                                                // Mostrar badge para notas cualitativas
                                                echo $notaModel->obtenerBadgeNota($nota['valor_nota']);
                                                ?>
                                    </td>
                                    <td>
                                        <?php if (isset($nota['solicitud_estado']) && $nota['solicitud_estado'] == 'pendiente'): ?>
                                        <span class="badge badge-warning">
                                            <i class="fas fa-clock"></i> Modificación Pendiente
                                        </span>
                                        <?php else: ?>
                                        <span class="badge badge-success">
                                            <i class="fas fa-check"></i> Registrada
                                        </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-clipboard-list"></i>
                        <h3>No hay notas registradas</h3>
                        <p>No se encontraron notas con los filtros seleccionados.</p>
                        <a href="registrar_notas.php" class="btn btn-primary">
                            <i class="fas fa-plus"></i> Registrar Primera Nota
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <!-- Modal de Solicitud de Modificación - CORREGIDO PARA NOTAS CUALITATIVAS -->
    <div id="modalModificarNota" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h4><i class="fas fa-edit"></i> Solicitar Modificación de Nota</h4>
                <span class="close" onclick="cerrarModal('modalModificarNota')">&times;</span>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Nota:</strong> La modificación de notas requiere aprobación del director.
                </div>
                <form id="formSolicitudModificacion" action="procesar_solicitud_modificacion.php" method="POST">
                    <input type="hidden" name="id_nota" id="notaModificarId">

                    <div class="form-group">
                        <label for="nota_actual">Nota Actual:</label>
                        <input type="text" id="nota_actual" class="form-control" readonly>
                    </div>

                    <div class="form-group">
                        <label for="nueva_nota">Nueva Nota: <span class="required">*</span></label>
                        <select name="nueva_nota" id="nueva_nota" class="form-control" required>
                            <option value="">Seleccione una nota</option>
                            <option value="AD">AD - Logro Destacado</option>
                            <option value="A">A - Logro Esperado</option>
                            <option value="B">B - En Proceso</option>
                            <option value="C">C - En Inicio</option>
                        </select>
                        <small class="form-text">Seleccione el nivel de logro correspondiente</small>
                    </div>

                    <div class="form-group">
                        <label for="justificacion">Justificación: <span class="required">*</span></label>
                        <textarea name="justificacion" id="justificacion" class="form-control" rows="4" required
                            placeholder="Explique el motivo de la modificación..."></textarea>
                    </div>

                    <div class="modal-actions">
                        <button type="button" class="btn btn-secondary" onclick="cerrarModal('modalModificarNota')">
                            <i class="fas fa-times"></i> Cancelar
                        </button>
                        <button type="submit" class="btn btn-warning">
                            <i class="fas fa-paper-plane"></i> Enviar Solicitud
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <!-- Modal Detalle de Nota -->
    <div class="modal" id="modal-detalle-nota">
        <div class="modal-content" style="max-width: 900px;">
            <div class="modal-header">
                <h3><i class="fas fa-info-circle"></i> Detalle de Calificación</h3>
                <span class="close" onclick="cerrarModalDetalle()">&times;</span>
            </div>
            <div class="modal-body" id="modal-detalle-body">
                <div class="loading-spinner" style="text-align: center; padding: 40px;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 48px; color: #3498db;"></i>
                    <p style="margin-top: 15px;">Cargando información...</p>
                </div>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-secondary" onclick="cerrarModalDetalle()">Cerrar</button>
            </div>
        </div>
    </div>

    <script>
    // Datos para el gráfico
    <?php if (!empty($datos_graficos)): ?>
    const datosGraficos = <?php echo json_encode($datos_graficos); ?>;

    // Configurar gráfico de evolución
    const ctx = document.getElementById('graficoEvolucion').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: datosGraficos.map(d => {
                const [year, month] = d.mes.split('-');
                const fecha = new Date(year, month - 1);
                return fecha.toLocaleDateString('es-ES', {
                    month: 'short',
                    year: 'numeric'
                });
            }),
            datasets: [{
                    label: 'Cantidad de Notas',
                    data: datosGraficos.map(d => d.cantidad_notas),
                    borderColor: '#3498db',
                    backgroundColor: 'rgba(52, 152, 219, 0.1)',
                    tension: 0.4,
                    yAxisID: 'y'
                },
                {
                    label: 'Promedio Mensual',
                    data: datosGraficos.map(d => parseFloat(d.promedio_mes).toFixed(2)),
                    borderColor: '#e74c3c',
                    backgroundColor: 'rgba(231, 76, 60, 0.1)',
                    tension: 0.4,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            scales: {
                x: {
                    display: true,
                    title: {
                        display: true,
                        text: 'Mes'
                    }
                },
                y: {
                    type: 'linear',
                    display: true,
                    position: 'left',
                    title: {
                        display: true,
                        text: 'Cantidad de Notas'
                    },
                },
                y1: {
                    type: 'linear',
                    display: true,
                    position: 'right',
                    title: {
                        display: true,
                        text: 'Promedio'
                    },
                    grid: {
                        drawOnChartArea: false,
                    },
                    min: 0,
                    max: 20
                }
            },
            plugins: {
                legend: {
                    position: 'top',
                },
                title: {
                    display: false
                }
            }
        }
    });
    <?php endif; ?>

    // Funciones para modales
    function abrirModal(modalId) {
        document.getElementById(modalId).style.display = 'block';
    }

    function cerrarModal(modalId) {
        document.getElementById(modalId).style.display = 'none';

        // Limpiar formularios
        if (modalId === 'modalModificarNota') {
            document.getElementById('formSolicitudModificacion').reset();
        }
    }

    function confirmarEliminacion(idNota) {
        document.getElementById('notaEliminarId').value = idNota;
        abrirModal('modalEliminarNota');
    }

    // Función corregida para abrir modal de modificación
    function abrirModalModificacion(idNota, valorActual) {
        document.getElementById('notaModificarId').value = idNota;
        document.getElementById('nota_actual').value = valorActual;
        document.getElementById('nueva_nota').value = '';
        document.getElementById('justificacion').value = '';
        abrirModal('modalModificarNota');
    }

    function verDetalleNota(idNota) {
        abrirModal('modalDetalleNota');

        // Cargar detalles via AJAX
        fetch(`obtener_detalle_nota.php?id=${idNota}`)
            .then(response => response.text())
            .then(data => {
                document.getElementById('detalleNotaContent').innerHTML = data;
            })
            .catch(error => {
                document.getElementById('detalleNotaContent').innerHTML =
                    '<div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> Error al cargar los detalles</div>';
            });
    }

    // Funciones de exportación
    function exportarExcel() {
        const params = new URLSearchParams(window.location.search);
        params.set('export', 'excel');
        window.location.href = 'exportar_notas.php?' + params.toString();
    }

    function exportarPDF() {
        const params = new URLSearchParams(window.location.search);
        params.set('export', 'pdf');
        window.open('exportar_notas.php?' + params.toString(), '_blank');
    }

    // Filtro dinámico de secciones basado en grado
    document.querySelector('select[name="grado"]').addEventListener('change', function() {
        const gradoSeleccionado = this.value;
        const selectSeccion = document.querySelector('select[name="seccion"]');
        const secciones = <?php echo json_encode($grados_secciones); ?>;

        // Limpiar opciones de sección
        selectSeccion.innerHTML = '<option value="">Todas las secciones</option>';

        // Filtrar secciones por grado
        if (gradoSeleccionado) {
            const seccionesFiltradas = secciones.filter(item => item.grado === gradoSeleccionado);
            const seccionesUnicas = [...new Set(seccionesFiltradas.map(item => item.seccion))];

            seccionesUnicas.forEach(seccion => {
                const option = document.createElement('option');
                option.value = seccion;
                option.textContent = seccion;
                selectSeccion.appendChild(option);
            });
        } else {
            // Si no hay grado seleccionado, mostrar todas las secciones
            const todasSecciones = [...new Set(secciones.map(item => item.seccion))];
            todasSecciones.forEach(seccion => {
                const option = document.createElement('option');
                option.value = seccion;
                option.textContent = seccion;
                selectSeccion.appendChild(option);
            });
        }
    });

    // Cerrar modales al hacer clic fuera
    window.addEventListener('click', function(event) {
        const modales = ['modalEliminarNota', 'modalModificarNota', 'modalDetalleNota'];
        modales.forEach(modalId => {
            const modal = document.getElementById(modalId);
            if (event.target === modal) {
                cerrarModal(modalId);
            }
        });
    });

    // Validación del formulario de modificación - ADAPTADA PARA NOTAS CUALITATIVAS
    document.getElementById('formSolicitudModificacion').addEventListener('submit', function(e) {
        const nuevaNota = document.getElementById('nueva_nota').value;
        const notaActual = document.getElementById('nota_actual').value;
        const justificacion = document.getElementById('justificacion').value.trim();

        if (nuevaNota === notaActual) {
            e.preventDefault();
            alert('La nueva nota debe ser diferente a la nota actual.');
            return;
        }

        if (!nuevaNota || nuevaNota === '') {
            e.preventDefault();
            alert('Debe seleccionar una nota.');
            return;
        }

        if (justificacion.length < 10) {
            e.preventDefault();
            alert('La justificación debe tener al menos 10 caracteres.');
            return;
        }

        if (!confirm('¿Está seguro de enviar esta solicitud de modificación?')) {
            e.preventDefault();
        }
    });

    // Auto-refresh cada 5 minutos para actualizar estados
    setInterval(function() {
        location.reload();
    }, 300000);

    // Búsqueda en tiempo real en la tabla
    function filtrarTabla() {
        const input = document.getElementById('busquedaTabla');
        const filtro = input.value.toLowerCase();
        const tabla = document.getElementById('tabla-notas');
        const filas = tabla.getElementsByTagName('tr');

        for (let i = 1; i < filas.length; i++) {
            const fila = filas[i];
            const texto = fila.textContent.toLowerCase();

            if (texto.includes(filtro)) {
                fila.style.display = '';
            } else {
                fila.style.display = 'none';
            }
        }
    }

    // Añadir campo de búsqueda dinámicamente
    document.addEventListener('DOMContentLoaded', function() {
        const cardHeader = document.querySelector('.card-header');
        if (cardHeader && document.getElementById('tabla-notas')) {
            const searchDiv = document.createElement('div');
            searchDiv.innerHTML = `
                    <input type="text" id="busquedaTabla" placeholder="Buscar en la tabla..." 
                           style="padding: 8px; border: 1px solid #ddd; border-radius: 4px; width: 250px;"
                           onkeyup="filtrarTabla()">
                `;
            cardHeader.appendChild(searchDiv);
        }
    });

    // Tooltips para botones deshabilitados
    document.querySelectorAll('button[disabled]').forEach(button => {
        button.title = 'Acción no disponible - Tiene solicitudes pendientes';
    });

    // Función para resaltar notas según el valor
    function aplicarEstilosNotas() {
        const filas = document.querySelectorAll('#tabla-notas tbody tr');
        filas.forEach(fila => {
            // Ya se aplican las clases desde PHP, esta función es redundante
            // pero la dejamos por compatibilidad
        });
    }

    // Aplicar estilos al cargar la página
    document.addEventListener('DOMContentLoaded', aplicarEstilosNotas);

    // Función para mostrar/ocultar estadísticas
    function toggleStats() {
        const statsGrid = document.querySelector('.stats-grid');
        const button = event.target;

        if (statsGrid.style.display === 'none') {
            statsGrid.style.display = 'grid';
            button.innerHTML = '<i class="fas fa-eye-slash"></i> Ocultar Estadísticas';
        } else {
            statsGrid.style.display = 'none';
            button.innerHTML = '<i class="fas fa-eye"></i> Mostrar Estadísticas';
        }
    }
    </script>

    <style>
    .badge-logro-destacado {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 6px 12px;
        border-radius: 20px;
        font-weight: bold;
    }

    .badge-logro-esperado {
        background: linear-gradient(135deg, #56ab2f 0%, #a8e063 100%);
        color: white;
        padding: 6px 12px;
        border-radius: 20px;
        font-weight: bold;
    }

    .badge-en-proceso {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        color: white;
        padding: 6px 12px;
        border-radius: 20px;
        font-weight: bold;
    }

    .badge-en-inicio {
        background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        color: white;
        padding: 6px 12px;
        border-radius: 20px;
        font-weight: bold;
    }

    /* Clases para filas según nota */
    .nota-alta {
        background-color: rgba(102, 126, 234, 0.1);
    }

    .nota-media-alta {
        background-color: rgba(86, 171, 47, 0.1);
    }

    .nota-media {
        background-color: rgba(240, 147, 251, 0.1);
    }

    .nota-baja {
        background-color: rgba(250, 112, 154, 0.1);
    }
    </style>
</body>

</html>