<?php
// utilidades/debug_permisos.php - Herramienta para visualizar permisos por rol
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/SessionManager.php';

// Solo permitir acceso a administradores o en modo desarrollo
$permitir_debug = true; // Cambiar a false en producción

if (!$permitir_debug) {
    die("Modo debug desactivado");
}

?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Debug - Permisos por Rol</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            min-height: 100vh;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
            overflow: hidden;
        }

        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
        }

        .header p {
            font-size: 1.1em;
            opacity: 0.9;
        }

        .content {
            padding: 30px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }

        .stat-card .number {
            font-size: 2.5em;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .stat-card .label {
            font-size: 0.9em;
            opacity: 0.9;
        }

        .roles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .role-card {
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .role-card:hover {
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
            transform: translateY(-5px);
        }

        .role-header {
            padding: 20px;
            color: white;
            font-weight: bold;
            font-size: 1.3em;
            text-align: center;
        }

        .role-director {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }

        .role-docente {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }

        .role-tutor {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        }

        .role-body {
            padding: 20px;
            background: #f8f9fa;
        }

        .pages-list {
            list-style: none;
        }

        .pages-list li {
            padding: 12px;
            margin-bottom: 8px;
            background: white;
            border-radius: 6px;
            border-left: 4px solid;
            display: flex;
            align-items: center;
            transition: all 0.2s ease;
        }

        .pages-list li:hover {
            transform: translateX(5px);
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        .role-director .pages-list li {
            border-left-color: #667eea;
        }

        .role-docente .pages-list li {
            border-left-color: #f5576c;
        }

        .role-tutor .pages-list li {
            border-left-color: #00f2fe;
        }

        .page-icon {
            margin-right: 10px;
            font-size: 1.2em;
        }

        .page-count {
            background: #667eea;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: bold;
            margin-top: 10px;
            display: inline-block;
        }

        .comparison-table {
            margin-top: 40px;
            overflow-x: auto;
        }

        .comparison-table h2 {
            margin-bottom: 20px;
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }

        td {
            padding: 12px 15px;
            border-bottom: 1px solid #e0e0e0;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover {
            background: #f8f9fa;
        }

        .check {
            color: #28a745;
            font-weight: bold;
            font-size: 1.2em;
        }

        .cross {
            color: #dc3545;
            font-weight: bold;
            font-size: 1.2em;
        }

        .alert {
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 5px solid;
        }

        .alert-info {
            background: #d1ecf1;
            border-color: #0c5460;
            color: #0c5460;
        }

        .alert-warning {
            background: #fff3cd;
            border-color: #856404;
            color: #856404;
        }

        @media (max-width: 768px) {
            .roles-grid {
                grid-template-columns: 1fr;
            }

            .stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>🔐 Debug de Permisos por Rol</h1>
            <p>Sistema de Gestión Escolar - Matriz de Acceso</p>
        </div>

        <div class="content">
            <?php
            // Cargar configuración de páginas
            $sessionManager = new SessionManager($conn);
            $paginasRoles = include __DIR__ . '/paginas_roles.php';

            // Obtener todas las páginas únicas
            $todasPaginas = [];
            foreach ($paginasRoles as $rol => $paginas) {
                $todasPaginas = array_merge($todasPaginas, $paginas);
            }
            $todasPaginas = array_unique($todasPaginas);
            sort($todasPaginas);

            // Contar estadísticas
            $totalRoles = count($paginasRoles);
            $totalPaginas = count($todasPaginas);

            // Calcular páginas promedio por rol
            $totalPaginasPorRol = 0;
            foreach ($paginasRoles as $paginas) {
                $totalPaginasPorRol += count($paginas);
            }
            $promedioPaginas = round($totalPaginasPorRol / $totalRoles, 1);
            ?>

            <div class="alert alert-info">
                <strong>ℹ️ Información:</strong> Esta herramienta muestra qué páginas puede acceder cada rol del
                sistema.
                Use esta información para verificar que los permisos estén configurados correctamente.
            </div>

            <!-- Estadísticas -->
            <div class="stats">
                <div class="stat-card">
                    <div class="number"><?php echo $totalRoles; ?></div>
                    <div class="label">Roles Configurados</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?php echo $totalPaginas; ?></div>
                    <div class="label">Páginas Únicas</div>
                </div>
                <div class="stat-card">
                    <div class="number"><?php echo $promedioPaginas; ?></div>
                    <div class="label">Páginas por Rol (Promedio)</div>
                </div>
            </div>

            <!-- Tarjetas por rol -->
            <div class="roles-grid">
                <?php foreach ($paginasRoles as $rol => $paginas): ?>
                    <div class="role-card role-<?php echo $rol; ?>">
                        <div class="role-header role-<?php echo $rol; ?>">
                            <?php
                            $iconos = [
                                'director' => '👔',
                                'docente' => '👨‍🏫',
                                'tutor' => '👨‍👩‍👧'
                            ];
                            echo $iconos[$rol] ?? '👤';
                            ?>
                            <?php echo strtoupper($rol); ?>
                        </div>
                        <div class="role-body">
                            <ul class="pages-list">
                                <?php foreach ($paginas as $pagina): ?>
                                    <li>
                                        <span class="page-icon">📄</span>
                                        <?php echo $pagina; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <div class="page-count">
                                <?php echo count($paginas); ?> páginas permitidas
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Tabla de comparación -->
            <div class="comparison-table">
                <h2>📊 Matriz de Permisos Detallada</h2>
                <table>
                    <thead>
                        <tr>
                            <th>Página</th>
                            <?php foreach ($paginasRoles as $rol => $paginas): ?>
                                <th style="text-align: center;">
                                    <?php
                                    $iconos = [
                                        'director' => '👔',
                                        'docente' => '👨‍🏫',
                                        'tutor' => '👨‍👩‍👧'
                                    ];
                                    echo $iconos[$rol] ?? '👤';
                                    ?>
                                    <?php echo ucfirst($rol); ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($todasPaginas as $pagina): ?>
                            <tr>
                                <td><strong><?php echo $pagina; ?></strong></td>
                                <?php foreach ($paginasRoles as $rol => $paginas): ?>
                                    <td style="text-align: center;">
                                        <?php if (in_array($pagina, $paginas)): ?>
                                            <span class="check">✓</span>
                                        <?php else: ?>
                                            <span class="cross">✗</span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Análisis de permisos -->
            <div class="comparison-table">
                <h2>🔍 Análisis de Permisos</h2>

                <?php
                // Encontrar páginas compartidas entre todos los roles
                $paginasComunes = $paginasRoles[array_key_first($paginasRoles)];
                foreach ($paginasRoles as $rol => $paginas) {
                    $paginasComunes = array_intersect($paginasComunes, $paginas);
                }

                // Encontrar páginas exclusivas de cada rol
                $paginasExclusivas = [];
                foreach ($paginasRoles as $rol => $paginas) {
                    $exclusivas = $paginas;
                    foreach ($paginasRoles as $otroRol => $otrasPaginas) {
                        if ($rol !== $otroRol) {
                            $exclusivas = array_diff($exclusivas, $otrasPaginas);
                        }
                    }
                    $paginasExclusivas[$rol] = array_values($exclusivas);
                }
                ?>

                <div class="alert alert-info">
                    <strong>📌 Páginas Comunes (Accesibles por todos los roles):</strong>
                    <ul style="margin-top: 10px; margin-left: 20px;">
                        <?php if (empty($paginasComunes)): ?>
                            <li>No hay páginas comunes entre todos los roles</li>
                        <?php else: ?>
                            <?php foreach ($paginasComunes as $pagina): ?>
                                <li><?php echo $pagina; ?></li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>

                <?php foreach ($paginasExclusivas as $rol => $exclusivas): ?>
                    <?php if (!empty($exclusivas)): ?>
                        <div class="alert alert-warning">
                            <strong>🔒 Páginas Exclusivas de <?php echo ucfirst($rol); ?>:</strong>
                            <ul style="margin-top: 10px; margin-left: 20px;">
                                <?php foreach ($exclusivas as $pagina): ?>
                                    <li><?php echo $pagina; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</body>

</html>