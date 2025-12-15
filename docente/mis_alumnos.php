<?php
// docente/mis_alumnos.php
// Asegurarse de que la ruta a SessionManager sea correcta
require_once __DIR__ . '/../utilidades/SessionManager.php';
require_once __DIR__ . '/../controllers/UsuarioController.php';
require_once __DIR__ . '/../controllers/AlumnoController.php';
require_once __DIR__ . '/../models/CursoModel.php';

// Verificar acceso a la página
$sessionManager = verificarAccesoPagina('mis_alumnos.php');
$usuarioController = new UsuarioController();
$alumnoController = new AlumnoController();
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

$busqueda = isset($_GET['busqueda']) ? trim($_GET['busqueda']) : '';

// Obtener datos usando los controllers
$resultado_alumnos = $alumnoController->obtenerAlumnosDocente($dni_docente, $filtros);
$alumnos_organizados = $resultado_alumnos['alumnos'] ?? [];

// Aplicar filtro de búsqueda manual (nombre, apellido, DNI)
if (!empty($busqueda)) {
    $alumnos_organizados = array_filter($alumnos_organizados, function ($alumno) use ($busqueda) {
        $busqueda_lower = strtolower($busqueda);
        return stripos($alumno['nombres'], $busqueda) !== false ||
            stripos($alumno['apellidos'], $busqueda) !== false ||
            stripos($alumno['dni'], $busqueda) !== false;
    });
}

// Obtener cursos del docente para el filtro
$cursos_docente = $cursoModel->obtenerPorDocente($dni_docente);

// Obtener grados y secciones
$grados_secciones_result = $alumnoController->obtenerGradosSecciones($dni_docente);
$grados_secciones = $grados_secciones_result['grados_secciones'] ?? [];

// Calcular estadísticas generales
$total_alumnos = count($alumnos_organizados);
$total_asignaciones = 0;
$alumnos_con_tutor = 0;
$suma_promedios = 0;
$contador_promedios = 0;
$niveles_distribucion = [];
foreach ($alumnos_organizados as $alumno) {
    $total_asignaciones += count($alumno['cursos']);

    if (!empty($alumno['tutor'])) {
        $alumnos_con_tutor++;
    }

    // Obtener nivel predominante en lugar de promedio
    $detalle = $alumnoController->obtenerDetalleAlumno($alumno['dni'], $dni_docente);
    if ($detalle['exito'] && !empty($detalle['nivel_predominante'])) {
        // Contar estudiantes por nivel
        if (!isset($niveles_distribucion[$detalle['nivel_predominante']])) {
            $niveles_distribucion[$detalle['nivel_predominante']] = 0;
        }
        $niveles_distribucion[$detalle['nivel_predominante']]++;
    }
}

// Determinar nivel predominante general del curso
$nivel_predominante_curso = '';
if (!empty($niveles_distribucion)) {
    arsort($niveles_distribucion);
    $nivel_predominante_curso = array_key_first($niveles_distribucion);
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis Alumnos - <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/dashboard_docente.css">
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/mis_alumnos.css">
</head>
<style>

</style>

<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="sidebar-header">
            <h2><i class="fas fa-graduation-cap"></i> EduPanel</h2>
            <p><?php echo obtenerTextoPanelPorRol($usuario); ?></p>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard_docente.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="mis_alumnos.php" class="active"><i class="fas fa-users"></i> Mis Alumnos</a></li>
            <li><a href="registrar_notas.php"><i class="fas fa-edit"></i> Registrar Notas</a></li>
            <li><a href="mis_notas.php"><i class="fas fa-chart-line"></i> Mis Notas</a></li>
            <li><a href="solicitudes_docente.php"><i class="fas fa-clipboard-check"></i> Solicitudes</a></li>
            <li><a href="configuracion.php"><i class="fas fa-cog"></i> Configuración</a></li>
            <li><a href="dashboard_docente.php?logout=1"
                    onclick="return confirm('¿Está seguro de que desea cerrar la sesión?')">
                    <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
                </a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="alumnos-container">
        <!-- Header -->
        <div class="header">
            <h1><i class="fas fa-users"></i> Mis Alumnos</h1>
            <div class="user-info">
                <span>Bienvenido, <?php echo htmlspecialchars(obtenerNombreCompleto($usuario)); ?></span>
                <div class="user-avatar"><?php echo strtoupper(substr(obtenerNombreCompleto($usuario), 0, 1)); ?></div>
            </div>
        </div>

        <!-- Estadísticas -->
        <div class="stats-summary">
            <h3><i class="fas fa-chart-bar"></i> Resumen General</h3>
            <div class="stats-grid-summary">
                <div class="stat-item">
                    <div class="stat-number"><?php echo $total_alumnos; ?></div>
                    <div class="stat-label">Total Alumnos</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $total_asignaciones; ?></div>
                    <div class="stat-label">Asignaciones</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $alumnos_con_tutor; ?></div>
                    <div class="stat-label">Con Tutor</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo $nivel_predominante_curso ?: 'N/A'; ?></div>
                    <div class="stat-label">Nivel Predominante</div>
                </div>
            </div>
        </div>

        <!-- Filtros y Búsqueda -->
        <div class="search-section">
            <h2><i class="fas fa-search"></i> Buscar y Filtrar Alumnos</h2>
            <form method="GET" class="search-filters">
                <div class="search-input">
                    <input type="text" name="busqueda" placeholder="Buscar por nombre, apellido o DNI..."
                        value="<?php echo htmlspecialchars($busqueda); ?>">
                    <i class="fas fa-search search-icon"></i>
                </div>

                <div class="filter-group">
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
                    <select name="seccion">
                        <option value="">Todas las secciones</option>
                        <?php
                        $secciones_filtradas = $grados_secciones;
                        if (isset($filtros['grado'])) {
                            $secciones_filtradas = array_filter($secciones_filtradas, function ($item) use ($filtros) {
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

                <div class="filter-group">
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
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                </div>
            </form>
        </div>

        <!-- Grid de Alumnos -->
        <?php if (count($alumnos_organizados) > 0): ?>
        <div class="alumnos-grid">
            <?php foreach ($alumnos_organizados as $alumno):
                    $detalle_alumno = $alumnoController->obtenerDetalleAlumno($alumno['dni'], $dni_docente);
                    $total_notas = $detalle_alumno['total_notas'] ?? 0;
                    ?>
            <div class="alumno-card">
                <!-- Header de la carta -->
                <div class="alumno-header">
                    <div class="alumno-avatar">
                        <?php echo strtoupper(substr($alumno['nombres'], 0, 1) . substr($alumno['apellidos'], 0, 1)); ?>
                    </div>
                    <div class="alumno-name">
                        <?php echo htmlspecialchars($alumno['nombres'] . ' ' . $alumno['apellidos']); ?>
                    </div>
                    <div class="alumno-dni">
                        DNI: <?php echo htmlspecialchars($alumno['dni']); ?>
                    </div>
                </div>

                <!-- Cuerpo de la carta -->
                <div class="alumno-body">
                    <!-- Información Personal -->
                    <div class="info-section">
                        <h4><i class="fas fa-user"></i> Información Personal</h4>
                        <div class="info-item">
                            <span class="info-label">Grado:</span>
                            <span class="info-value"><?php echo htmlspecialchars($alumno['grado']); ?>°</span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Sección:</span>
                            <span class="info-value"><?php echo htmlspecialchars($alumno['seccion']); ?></span>
                        </div>
                        <?php if (!empty($alumno['tutor_dni'])): ?>
                        <div class="info-item">
                            <span class="info-label">Tutor DNI:</span>
                            <span class="info-value"><?php echo htmlspecialchars($alumno['tutor_dni']); ?></span>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Rendimiento Académico -->
                    <div class="info-section">
                        <h4><i class="fas fa-chart-line"></i> Rendimiento</h4>
                        <div class="info-item">
                            <span class="info-label">Nivel Predominante:</span>
                            <span class="info-value">
                                <?php
                                        $nivel = $detalle_alumno['nivel_predominante'] ?? null;
                                        if (!$nivel) {
                                            echo '<span class="nota-badge nota-sin-notas"><i class="fas fa-minus"></i> Sin notas</span>';
                                        } else {
                                            $clase_nivel = '';
                                            $icono = '';
                                            switch ($nivel) {
                                                case 'AD':
                                                    $clase_nivel = 'nota-ad';
                                                    $icono = 'fa-star';
                                                    $texto = 'AD - Logro Destacado';
                                                    break;
                                                case 'A':
                                                    $clase_nivel = 'nota-a';
                                                    $icono = 'fa-check-circle';
                                                    $texto = 'A - Logro Esperado';
                                                    break;
                                                case 'B':
                                                    $clase_nivel = 'nota-b';
                                                    $icono = 'fa-clock';
                                                    $texto = 'B - En Proceso';
                                                    break;
                                                case 'C':
                                                    $clase_nivel = 'nota-c';
                                                    $icono = 'fa-seedling';
                                                    $texto = 'C - En Inicio';
                                                    break;
                                            }
                                            echo '<span class="nota-badge ' . $clase_nivel . '">';
                                            echo '<i class="fas ' . $icono . '"></i> ' . $texto;
                                            echo '</span>';
                                        }
                                        ?>
                            </span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Total de Notas:</span>
                            <span class="info-value"><?php echo $total_notas; ?></span>
                        </div>
                    </div>
                    <!-- Cursos -->
                    <div class="info-section">
                        <h4><i class="fas fa-book"></i> Cursos</h4>
                        <div class="cursos-list">
                            <?php foreach ($alumno['cursos'] as $curso): ?>
                            <div class="curso-tag"
                                title="<?php echo htmlspecialchars($curso['nombre'] . ' - ' . $curso['grado'] . '° ' . $curso['seccion']); ?>">
                                <?php echo htmlspecialchars($curso['grado'] . '° ' . $curso['seccion'] . ' - ' . substr($curso['nombre'], 0, 8)); ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Tutor/Apoderado -->
                    <?php if (!empty($alumno['tutor'])): ?>
                    <div class="info-section">
                        <h4><i class="fas fa-user-tie"></i> Tutor/Apoderado</h4>
                        <div class="tutor-item">
                            <div class="tutor-name">
                                <?php echo htmlspecialchars($alumno['tutor']['nombres'] . ' ' . $alumno['tutor']['apellidos']); ?>
                            </div>
                            <?php if (!empty($alumno['tutor']['email'])): ?>
                            <div class="tutor-contact">
                                <i class="fas fa-envelope"></i>
                                <?php echo htmlspecialchars($alumno['tutor']['email']); ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Acciones -->
                <div class="card-actions">
                    <a href="registrar_notas.php?alumno=<?php echo $alumno['dni']; ?>"
                        class="btn btn-primary btn-small">
                        <i class="fas fa-edit"></i> Notas
                    </a>
                    <button class="btn btn-info btn-small" onclick="verDetalle('<?php echo $alumno['dni']; ?>')">
                        <i class="fas fa-eye"></i> Detalle
                    </button>
                    <button class="btn btn-success btn-small" onclick="contactarTutor('<?php echo $alumno['dni']; ?>')">
                        <i class="fas fa-phone"></i> Contacto
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="no-results">
            <i class="fas fa-user-slash"></i>
            <h3>No se encontraron alumnos</h3>
            <p>No hay alumnos que coincidan con los criterios de búsqueda seleccionados.</p>
            <a href="mis_alumnos.php" class="btn btn-primary" style="margin-top: 15px;">
                <i class="fas fa-refresh"></i> Ver todos los alumnos
            </a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Modal para detalles del alumno -->
    <div id="modalDetalle" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-user"></i> Detalle del Alumno</h3>
                <span class="close" onclick="cerrarModal()">&times;</span>
            </div>
            <div id="contenidoDetalle" class="modal-body">
                <!-- Contenido se carga dinámicamente -->
            </div>
        </div>
    </div>

    <!-- Modal para contactar tutor -->
    <div id="modalContacto" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3><i class="fas fa-phone"></i> Contactar Tutor</h3>
                <span class="close" onclick="cerrarModalContacto()">&times;</span>
            </div>
            <div id="contenidoContacto" class="modal-body">
                <!-- Contenido se carga dinámicamente -->
            </div>
        </div>
    </div>

    <script>
    // Datos de alumnos para JavaScript
    const alumnosData = <?php echo json_encode($alumnos_organizados); ?>;

    // Función para mostrar detalles del alumno
    function verDetalle(dni) {
        const alumno = alumnosData[dni];

        if (!alumno) {
            alert('No se pudo cargar la información del alumno');
            return;
        }

        let html = `
                <div class="detalle-completo">
                    <div class="detalle-header">
                        <div class="alumno-avatar-large">
                            ${alumno.nombres.charAt(0)}${alumno.apellidos.charAt(0)}
                        </div>
                        <div class="alumno-info-large">
                            <h2>${alumno.nombres} ${alumno.apellidos}</h2>
                            <p><strong>DNI:</strong> ${alumno.dni}</p>
                        </div>
                    </div>
                    
                    <div class="detalle-grid">
                        <div class="detalle-seccion">
                            <h4><i class="fas fa-user"></i> Información Personal</h4>
                            <table class="detalle-table">
                                <tr><td>Nombres:</td><td>${alumno.nombres}</td></tr>
                                <tr><td>Apellidos:</td><td>${alumno.apellidos}</td></tr>
                                <tr><td>DNI:</td><td>${alumno.dni}</td></tr>
                                <tr><td>Grado:</td><td>${alumno.grado}°</td></tr>
                                <tr><td>Sección:</td><td>${alumno.seccion}</td></tr>
            `;

        if (alumno.tutor_dni) {
            html += `<tr><td>Tutor DNI:</td><td>${alumno.tutor_dni}</td></tr>`;
        }

        html += `
                            </table>
                        </div>
                        
                        <div class="detalle-seccion">
                            <h4><i class="fas fa-book"></i> Cursos Asignados</h4>
                            <div class="cursos-detalle">
            `;

        alumno.cursos.forEach(curso => {
            html += `
                    <div class="curso-detalle-item">
                        <strong>${curso.nombre}</strong>
                        <span class="grado-seccion">${curso.grado}° ${curso.seccion}</span>
                    </div>
                `;
        });

        html += `
                            </div>
                        </div>
                    </div>
            `;

        if (alumno.tutor) {
            html += `
                    <div class="detalle-seccion">
                        <h4><i class="fas fa-user-tie"></i> Tutor/Apoderado</h4>
                        <div class="tutor-detalle-item">
                            <div class="tutor-info">
                                <strong>${alumno.tutor.nombres} ${alumno.tutor.apellidos}</strong>
                                <span class="tutor-dni">(DNI: ${alumno.tutor.dni})</span>
                            </div>
                `;
            if (alumno.tutor.email) {
                html += `
                            <div class="tutor-contacto">
                                <span><i class="fas fa-envelope"></i> ${alumno.tutor.email}</span>
                            </div>
                    `;
            }
            html += `
                        </div>
                    </div>
                `;
        }

        html += '</div>';

        document.getElementById('contenidoDetalle').innerHTML = html;
        document.getElementById('modalDetalle').style.display = 'flex';
    }

    // Función para contactar tutor
    function contactarTutor(dni) {
        const alumno = alumnosData[dni];

        if (!alumno || !alumno.tutor) {
            alert('Este alumno no tiene tutor registrado');
            return;
        }

        let html = `
                <div class="contacto-completo">
                    <div class="alumno-info-contacto">
                        <h3>Contactar tutor de: ${alumno.nombres} ${alumno.apellidos}</h3>
                        <p><strong>DNI Alumno:</strong> ${alumno.dni}</p>
                    </div>
                    
                    <div class="tutor-contacto-item">
                        <div class="tutor-header">
                            <h4>${alumno.tutor.nombres} ${alumno.tutor.apellidos}</h4>
                            <span class="tutor-dni-badge">DNI: ${alumno.tutor.dni}</span>
                        </div>
                        <div class="tutor-contacto-opciones">
            `;

        if (alumno.tutor.email) {
            html += `
                    <a href="mailto:${alumno.tutor.email}?subject=Información sobre ${alumno.nombres} ${alumno.apellidos}" 
                       class="btn-contacto btn-email">
                        <i class="fas fa-envelope"></i> Email: ${alumno.tutor.email}
                    </a>
                `;
        } else {
            html += `
                    <p class="no-contact">No hay información de contacto disponible</p>
                `;
        }

        html += `
                        </div>
                    </div>
                </div>
            `;

        document.getElementById('contenidoContacto').innerHTML = html;
        document.getElementById('modalContacto').style.display = 'flex';
    }

    // Funciones para cerrar modales
    function cerrarModal() {
        document.getElementById('modalDetalle').style.display = 'none';
    }

    function cerrarModalContacto() {
        document.getElementById('modalContacto').style.display = 'none';
    }

    // Cerrar modales al hacer clic fuera
    window.onclick = function(event) {
        const modalDetalle = document.getElementById('modalDetalle');
        const modalContacto = document.getElementById('modalContacto');

        if (event.target === modalDetalle) {
            modalDetalle.style.display = 'none';
        }
        if (event.target === modalContacto) {
            modalContacto.style.display = 'none';
        }
    }

    // Actualizar secciones cuando cambie el grado
    document.addEventListener('DOMContentLoaded', function() {
        const gradoSelect = document.querySelector('select[name="grado"]');
        const seccionSelect = document.querySelector('select[name="seccion"]');

        if (gradoSelect && seccionSelect) {
            const gradosSecciones = <?php echo json_encode($grados_secciones); ?>;

            gradoSelect.addEventListener('change', function() {
                const gradoSeleccionado = this.value;

                seccionSelect.innerHTML = '<option value="">Todas las secciones</option>';

                const seccionesFiltradas = gradosSecciones.filter(item =>
                    !gradoSeleccionado || item.grado === gradoSeleccionado
                );

                const seccionesUnicas = [...new Set(seccionesFiltradas.map(item => item.seccion))];

                seccionesUnicas.forEach(seccion => {
                    const option = document.createElement('option');
                    option.value = seccion;
                    option.textContent = seccion;
                    seccionSelect.appendChild(option);
                });
            });
        }

        // Animación de entrada para las cartas
        const cards = document.querySelectorAll('.alumno-card');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        }, {
            threshold: 0.1
        });

        cards.forEach(card => {
            observer.observe(card);
        });
    });
    </script>
    <style>
    /* Reemplazar estilos de promedio-badge con nota-badge */
    .nota-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 6px 12px;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.9em;
    }

    .nota-ad {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }

    .nota-a {
        background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        color: white;
    }

    .nota-b {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        color: white;
    }

    .nota-c {
        background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        color: #333;
    }

    .nota-sin-notas {
        background: #e0e0e0;
        color: #757575;
    }
    </style>
</body>

</html>