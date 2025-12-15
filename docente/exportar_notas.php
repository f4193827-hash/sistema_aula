<?php
// docente/exportar_notas.php - VERSIÓN CORREGIDA PARA NOTAS CUALITATIVAS
require_once __DIR__ . '/../utilidades/SessionManager.php';
require_once __DIR__ . '/../controllers/UsuarioController.php';
require_once __DIR__ . '/../controllers/ExportacionController.php';

// Manejar el logout directo
if (isset($_GET['logout']) && $_GET['logout'] == '1') {
    $usuarioController = new UsuarioController();
    $resultado = $usuarioController->cerrarSesion();
    header("Location: " . $resultado['ruta']);
    exit();
}

// Verificar acceso a la página
$sessionManager = verificarAccesoPagina('exportar_notas.php');
$usuarioController = new UsuarioController();
$exportacionController = new ExportacionController();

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

// Validar solicitud de exportación
$validacion = $exportacionController->validarSolicitudExportacion();

if (!$validacion['valido']) {
    header('Location: mis_notas.php');
    exit;
}

$tipoExportacion = $validacion['tipo'];
$usuario = $usuarioController->obtenerUsuarioActual();
$dniDocente = $usuario['dni'];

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

// Ejecutar exportación según tipo
if ($tipoExportacion === 'excel') {
    $resultadoExportacion = $exportacionController->exportarExcel($dniDocente, $usuario, $filtros);
} elseif ($tipoExportacion === 'pdf') {
    $resultadoExportacion = $exportacionController->exportarPDF($dniDocente, $usuario, $filtros);
}

// Verificar si hay error
if (!$resultadoExportacion['exito']) {
    $_SESSION['mensaje_error'] = $resultadoExportacion['mensaje'];
    header('Location: mis_notas.php');
    exit;
}

// Obtener datos para la exportación
$datosOrganizados = $resultadoExportacion['datos'];
$nombreArchivo = $resultadoExportacion['nombre_archivo'];
$añoAcademico = $resultadoExportacion['año_academico'];

// Función para obtener nombre completo
function obtenerNombreCompleto($usuario)
{
    if (isset($usuario['nombre']) && isset($usuario['apellido'])) {
        return trim($usuario['nombre'] . ' ' . $usuario['apellido']);
    } elseif (isset($usuario['nombre'])) {
        return $usuario['nombre'];
    }
    return 'Docente';
}

$nombreDocente = obtenerNombreCompleto($usuario);

// Configurar headers para descarga
if ($tipoExportacion === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: max-age=0');
} elseif ($tipoExportacion === 'pdf') {
    header('Content-Type: application/pdf; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
    header('Cache-Control: max-age=0');
}

// BOM para UTF-8
echo "\xEF\xBB\xBF";

// Cerrar conexión a BD
global $conn;
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <style>
    body {
        font-family: Arial, sans-serif;
    }

    table {
        border-collapse: collapse;
        width: 100%;
        margin-bottom: 20px;
    }

    th,
    td {
        border: 1px solid #000;
        padding: 8px;
        text-align: center;
        font-size: 11pt;
    }

    th {
        background-color: #4472C4;
        color: white;
        font-weight: bold;
    }

    .header-info {
        background-color: #E7E6E6;
        font-weight: bold;
        text-align: left;
        padding: 10px;
    }

    .seccion-header {
        background-color: #70AD47;
        color: white;
        font-weight: bold;
    }

    .estudiante-nombre {
        text-align: left;
        background-color: #F2F2F2;
        font-weight: bold;
    }

    /* Colores para notas cualitativas */
    .nota-AD {
        background-color: #C6EFCE;
        font-weight: bold;
        color: #006100;
    }

    .nota-A {
        background-color: #D4EDDA;
        font-weight: bold;
        color: #155724;
    }

    .nota-B {
        background-color: #FFF3CD;
        font-weight: bold;
        color: #856404;
    }

    .nota-C {
        background-color: #F8D7DA;
        font-weight: bold;
        color: #721C24;
    }

    .promedio-cell {
        font-weight: bold;
        background-color: #E7E6E6;
    }

    h2 {
        color: #4472C4;
        text-align: center;
    }

    h3 {
        color: #70AD47;
        margin-top: 20px;
    }

    .info-general {
        margin-bottom: 20px;
    }

    .leyenda {
        margin-top: 30px;
        padding: 10px;
        background-color: #F2F2F2;
        border: 1px solid #CCC;
    }

    .leyenda-item {
        display: inline-block;
        margin-right: 20px;
        padding: 5px 10px;
    }
    </style>
</head>

<body>

    <h2>REPORTE DE CALIFICACIONES - <?php echo strtoupper($nombreDocente); ?></h2>

    <div class="info-general">
        <p><strong>Fecha de Generación:</strong> <?php echo date('d/m/Y H:i:s'); ?></p>
        <p><strong>Año Académico:</strong> <?php echo $añoAcademico; ?></p>
        <p><strong>Sistema de Calificación:</strong> Escala Cualitativa MINEDU (AD, A, B, C)</p>
    </div>

    <?php if (empty($datosOrganizados)): ?>
    <p style="text-align: center; color: red; font-weight: bold;">
        No se encontraron notas con los filtros aplicados.
    </p>
    <?php else: ?>

    <?php foreach ($datosOrganizados as $claveSeccion => $seccionData): ?>

    <h3>CURSO: <?php echo strtoupper($seccionData['curso']); ?> - SECCIÓN: <?php echo $claveSeccion; ?></h3>

    <table>
        <thead>
            <tr class="seccion-header">
                <th rowspan="2" style="width: 40px;">N°</th>
                <th rowspan="2" style="width: 250px;">ESTUDIANTE</th>
                <th colspan="<?php echo $seccionData['numero_sesiones']; ?>">SESIONES DE APRENDIZAJE</th>
                <th rowspan="2" style="width: 100px;">NOTA PREDOMINANTE</th>
                <th rowspan="2" style="width: 80px;">EQUIV. NUM.</th>
            </tr>
            <tr class="seccion-header">
                <?php for ($i = 1; $i <= $seccionData['numero_sesiones']; $i++): ?>
                <th style="width: 60px;">S<?php echo $i; ?></th>
                <?php endfor; ?>
            </tr>
        </thead>
        <tbody>
            <?php
                    $contador = 1;
                    foreach ($seccionData['estudiantes'] as $estudiante):
                        ?>
            <tr>
                <td><?php echo $contador; ?></td>
                <td class="estudiante-nombre">
                    <?php echo strtoupper($estudiante['apellidos'] . ', ' . $estudiante['nombres']); ?>
                </td>

                <?php
                            // Mostrar notas por sesión
                            for ($sesion = 1; $sesion <= $seccionData['numero_sesiones']; $sesion++):
                                $nota = isset($estudiante['notas'][$sesion]) ? strtoupper($estudiante['notas'][$sesion]) : '';
                                $claseNota = $nota !== '' ? 'nota-' . $nota : '';
                                ?>
                <td class="<?php echo $claseNota; ?>">
                    <?php echo $nota !== '' ? $nota : '-'; ?>
                </td>
                <?php endfor; ?>

                <td class="promedio-cell">
                    <?php
                                $notaPredominante = $exportacionController->calcularNotaPredominante($estudiante);
                                $claseNotaPred = $notaPredominante !== '-' ? 'nota-' . $notaPredominante : '';
                                ?>
                    <span class="<?php echo $claseNotaPred; ?>">
                        <?php echo $notaPredominante; ?>
                    </span>
                </td>

                <td class="promedio-cell">
                    <?php
                                $promedioNumerico = $exportacionController->calcularPromedioNumerico($estudiante);
                                echo $promedioNumerico > 0 ? number_format($promedioNumerico, 1) : '-';
                                ?>
                </td>
            </tr>
            <?php $contador++; ?>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php
            // Estadísticas de la sección
            $estadisticas = $exportacionController->calcularEstadisticasSeccion($seccionData);
            ?>

    <table style="width: 50%; margin-left: auto;">
        <tr class="header-info">
            <td colspan="2"><strong>ESTADÍSTICAS DE LA SECCIÓN</strong></td>
        </tr>
        <tr>
            <td style="text-align: left;"><strong>Total de Estudiantes:</strong></td>
            <td><?php echo $estadisticas['total_estudiantes']; ?></td>
        </tr>
        <tr>
            <td style="text-align: left;"><strong>Estudiantes con Notas:</strong></td>
            <td><?php echo $estadisticas['estudiantes_con_notas']; ?></td>
        </tr>
        <tr>
            <td style="text-align: left;"><strong>Promedio Numérico Sección:</strong></td>
            <td><?php echo $estadisticas['promedio_seccion'] > 0 ? number_format($estadisticas['promedio_seccion'], 2) : '-'; ?>
            </td>
        </tr>
        <tr>
            <td style="text-align: left;"><strong>Logro Destacado (AD):</strong></td>
            <td><?php echo $estadisticas['distribucion']['AD']; ?></td>
        </tr>
        <tr>
            <td style="text-align: left;"><strong>Logro Esperado (A):</strong></td>
            <td><?php echo $estadisticas['distribucion']['A']; ?></td>
        </tr>
        <tr>
            <td style="text-align: left;"><strong>En Proceso (B):</strong></td>
            <td><?php echo $estadisticas['distribucion']['B']; ?></td>
        </tr>
        <tr>
            <td style="text-align: left;"><strong>En Inicio (C):</strong></td>
            <td><?php echo $estadisticas['distribucion']['C']; ?></td>
        </tr>
    </table>

    <br><br>

    <?php endforeach; ?>

    <!-- Resumen General de Todas las Secciones -->
    <h3>RESUMEN GENERAL - TODAS LAS SECCIONES</h3>
    <table>
        <thead>
            <tr class="header-info">
                <th>SECCIÓN</th>
                <th>TOTAL ESTUDIANTES</th>
                <th>CON NOTAS</th>
                <th>PROMEDIO NUMÉRICO</th>
                <th>AD</th>
                <th>A</th>
                <th>B</th>
                <th>C</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($datosOrganizados as $claveSeccion => $seccionData): ?>
            <?php
                    $estadisticas = $exportacionController->calcularEstadisticasSeccion($seccionData);
                    ?>
            <tr>
                <td style="font-weight: bold;"><?php echo $claveSeccion; ?></td>
                <td><?php echo $estadisticas['total_estudiantes']; ?></td>
                <td><?php echo $estadisticas['estudiantes_con_notas']; ?></td>
                <td><?php echo $estadisticas['promedio_seccion'] > 0 ? number_format($estadisticas['promedio_seccion'], 2) : '-'; ?>
                </td>
                <td class="nota-AD"><?php echo $estadisticas['distribucion']['AD']; ?></td>
                <td class="nota-A"><?php echo $estadisticas['distribucion']['A']; ?></td>
                <td class="nota-B"><?php echo $estadisticas['distribucion']['B']; ?></td>
                <td class="nota-C"><?php echo $estadisticas['distribucion']['C']; ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <?php endif; ?>

    <!-- Leyenda de Calificaciones -->
    <div class="leyenda">
        <h4>LEYENDA - ESCALA DE CALIFICACIÓN CUALITATIVA MINEDU:</h4>
        <div class="leyenda-item nota-AD">AD - Logro Destacado (18-20)</div>
        <div class="leyenda-item nota-A">A - Logro Esperado (14-17)</div>
        <div class="leyenda-item nota-B">B - En Proceso (11-13)</div>
        <div class="leyenda-item nota-C">C - En Inicio (0-10)</div>
    </div>

    <br>
    <p style="text-align: center; font-size: 10pt; color: #666;">
        <em>Generado el <?php echo date('d/m/Y \a \l\a\s H:i:s'); ?> por el Sistema Escolar EduPanel</em>
    </p>

</body>

</html>