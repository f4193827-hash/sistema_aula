<?php
// utilidades/SessionManager.php - VERSIÓN CORREGIDA PARA BD REAL
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Incluir conexión
$conexion_path = __DIR__ . '/conexion.php';
if (file_exists($conexion_path)) {
    require_once $conexion_path;
}

class SessionManager
{
    private $conn;
    private $paginasRoles;

    public function __construct($connection = null)
    {
        global $conn;
        $this->conn = $connection ?? $conn;
        $this->cargarConfiguracionPaginas();
    }

    private function cargarConfiguracionPaginas()
    {
        $posiblesRutas = [
            __DIR__ . '/paginas_roles.php',
            __DIR__ . '/../paginas_roles.php',
        ];

        foreach ($posiblesRutas as $ruta) {
            if (file_exists($ruta)) {
                $this->paginasRoles = include $ruta;
                error_log("✓ Configuración de páginas cargada desde: " . $ruta);
                return;
            }
        }

        // Configuración por defecto
        $this->paginasRoles = [
            'director' => [
                'dashboard_director.php',
                'index.php',
                'gestionar_usuarios.php',
                'configuracion.php',
                'solicitudes_director.php',
                'gestionar_cursos.php',
                'gestionar_matriculas.php',
                'comunicados.php',
                'horarios.php',
            ],
            'docente' => [
                'dashboard_docente.php',
                'registrar_notas.php',
                'configuracion.php',
                'mis_alumnos.php',
                'mis_notas.php',
                'exportar_notas.php',
                'solicitudes_docente.php',
                'horarios.php',
                'comunicados_receptor.php',
            ],
            'tutor' => [
                'dashboard_tutor.php',
                'configuracion.php',
                'mis_hijos.php',
                'rendimiento.php',
                'analisis_cursos.php',
                'comunicados_receptor.php',
                'horarios.php',
            ]
        ];
        error_log("⚠ Usando configuración de páginas por defecto");
    }

    public function verificarSesion()
    {
        // Verificar que existan los datos básicos de sesión
        if (!isset($_SESSION['usuario']) || !isset($_SESSION['usuario']['dni']) || !isset($_SESSION['usuario']['rol'])) {
            error_log("✗ Sesión inválida: Faltan datos en \$_SESSION");
            return false;
        }

        // Si no hay token, pero hay usuario, la sesión es válida (sistema legacy)
        if (!isset($_SESSION['token_sesion'])) {
            error_log("⚠ Sesión válida sin token (modo compatibilidad)");
            return true;
        }

        // Si hay token, verificar en la base de datos
        if ($this->conn) {
            $token = $_SESSION['token_sesion'];
            $dni = $_SESSION['usuario']['dni'];

            // ✅ CONSULTA CORREGIDA SEGÚN ESQUEMA DE BD REAL
            $stmt = $this->conn->prepare("
                SELECT 
                    s.id,
                    s.usuario_dni,
                    s.token_sesion,
                    s.fecha_inicio,
                    s.ultimo_acceso,
                    s.activa,
                    u.rol,
                    u.activo,
                    u.nombre,
                    u.apellido,
                    u.correo
                FROM sesiones s 
                INNER JOIN usuarios u ON s.usuario_dni = u.dni 
                WHERE s.token_sesion = ? 
                AND s.usuario_dni = ? 
                AND s.activa = 1
            ");

            if ($stmt) {
                $stmt->bind_param("ss", $token, $dni);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($row = $result->fetch_assoc()) {
                    // ✅ VERIFICAR CAMPO CORRECTO: activo (TINYINT)
                    if ($row['activo'] != 1) {
                        error_log("✗ Usuario inactivo: " . $dni);
                        $stmt->close();
                        return false;
                    }

                    // Actualizar última actividad
                    $this->actualizarUltimaActividad($token);

                    // ✅ ACTUALIZAR CON CAMPOS CORRECTOS
                    $_SESSION['usuario']['rol'] = $row['rol'];
                    $_SESSION['usuario']['activo'] = $row['activo'];
                    $_SESSION['usuario']['nombre'] = $row['nombre'];
                    $_SESSION['usuario']['apellido'] = $row['apellido'];
                    $_SESSION['usuario']['correo'] = $row['correo'];

                    $stmt->close();
                    error_log("✓ Sesión verificada en BD para: " . $dni);
                    return true;
                }
                $stmt->close();
            }
        }

        error_log("✓ Sesión válida (sin verificación BD)");
        return true;
    }

    public function verificarPermisosPagina($pagina = null)
    {
        // 1. Verificar sesión
        if (!$this->verificarSesion()) {
            error_log("✗ Sesión no válida - verificarPermisosPagina");
            return false;
        }

        // 2. Obtener nombre de página
        if ($pagina === null) {
            $pagina = basename($_SERVER['PHP_SELF']);
        } else {
            $pagina = basename($pagina);
        }

        // 3. Obtener y normalizar rol
        $rolUsuario = strtolower(trim($_SESSION['usuario']['rol']));

        error_log("╔════════════════════════════════");
        error_log("🔍 VERIFICANDO PERMISOS");
        error_log("   Usuario: " . $_SESSION['usuario']['dni']);
        error_log("   Rol: " . $rolUsuario);
        error_log("   Página: " . $pagina);

        // 4. Verificar que el rol exista en la configuración
        if (!isset($this->paginasRoles[$rolUsuario])) {
            error_log("✗ Rol no encontrado en configuración: " . $rolUsuario);
            error_log("   Roles disponibles: " . implode(", ", array_keys($this->paginasRoles)));
            return false;
        }

        $paginasPermitidas = $this->paginasRoles[$rolUsuario];

        // 5. Verificar acceso universal
        if (in_array('*', $paginasPermitidas)) {
            error_log("✓ Acceso universal permitido");
            return true;
        }

        // 6. Verificar si la página está en la lista
        $permitida = in_array($pagina, $paginasPermitidas);

        if ($permitida) {
            error_log("✓ ACCESO PERMITIDO");
        } else {
            error_log("✗ ACCESO DENEGADO");
            error_log("   Páginas permitidas para '$rolUsuario':");
            foreach ($paginasPermitidas as $pag) {
                error_log("      - " . $pag);
            }
        }
        error_log("╚════════════════════════════════");

        return $permitida;
    }

    private function actualizarUltimaActividad($token)
    {
        if ($this->conn) {
            // ✅ CONSULTA CORRECTA - ultimo_acceso existe en tabla sesiones
            $stmt = $this->conn->prepare("
                UPDATE sesiones 
                SET ultimo_acceso = NOW() 
                WHERE token_sesion = ?
            ");
            if ($stmt) {
                $stmt->bind_param("s", $token);
                $stmt->execute();
                $stmt->close();
            }
        }
    }

    public function cerrarSesion()
    {
        if (isset($_SESSION['token_sesion']) && $this->conn) {
            // ✅ CONSULTA CORRECTA - activa y fecha_cierre existen en tabla sesiones
            $stmt = $this->conn->prepare("
                UPDATE sesiones 
                SET activa = 0, fecha_cierre = NOW() 
                WHERE token_sesion = ?
            ");
            if ($stmt) {
                $stmt->bind_param("s", $_SESSION['token_sesion']);
                $stmt->execute();
                $stmt->close();
            }
        }

        session_unset();
        session_destroy();

        if (isset($_COOKIE['token_sesion'])) {
            setcookie('token_sesion', '', time() - 3600, '/');
        }
    }

    public function redirigirALogin($mensaje = "Debes iniciar sesión para acceder a esta página")
    {
        $_SESSION['mensaje_error'] = $mensaje;

        // Determinar la ruta correcta al index
        $niveles = substr_count($_SERVER['SCRIPT_NAME'], '/') - 2;
        $ruta = str_repeat('../', max(0, $niveles)) . 'index.php';

        error_log("→ Redirigiendo a login: " . $ruta);
        header("Location: " . $ruta);
        exit();
    }

    public function redirigirPorRol($mensaje = null)
    {
        if (!$this->verificarSesion()) {
            $this->redirigirALogin();
            return;
        }

        if ($mensaje) {
            $_SESSION['mensaje_error'] = $mensaje;
        }

        $rol = strtolower(trim($_SESSION['usuario']['rol']));

        $dashboards = [
            'director' => 'director/dashboard_director.php',
            'docente' => 'docente/dashboard_docente.php',
            'tutor' => 'tutor/dashboard_tutor.php'
        ];

        if (!isset($dashboards[$rol])) {
            $this->cerrarSesion();
            $this->redirigirALogin("Rol no reconocido");
            return;
        }

        // Determinar si estamos en una subcarpeta
        $paginaActual = basename($_SERVER['PHP_SELF']);
        $scriptPath = $_SERVER['SCRIPT_NAME'];

        // Si ya estamos en el dashboard correcto, no redirigir
        if (strpos($scriptPath, $dashboards[$rol]) !== false) {
            return;
        }

        // Calcular ruta relativa
        $niveles = substr_count($scriptPath, '/') - 2;
        $ruta = str_repeat('../', max(0, $niveles)) . $dashboards[$rol];

        error_log("→ Redirigiendo a dashboard: " . $ruta);
        header("Location: " . $ruta);
        exit();
    }
}

/**
 * FUNCIÓN PRINCIPAL - Usar en todas las páginas protegidas
 */
function verificarAccesoPagina($pagina = null)
{
    global $conn;

    $sessionManager = new SessionManager($conn);

    // Obtener nombre de página
    if ($pagina === null) {
        $pagina = basename($_SERVER['PHP_SELF']);
    }

    error_log("╔═══════════════════════════════════");
    error_log("🔐 INICIANDO VERIFICACIÓN DE ACCESO");
    error_log("   Página solicitada: " . $pagina);
    error_log("   Script: " . $_SERVER['SCRIPT_NAME']);

    // Verificar sesión
    if (!$sessionManager->verificarSesion()) {
        error_log("✗ Sesión inválida - Redirigiendo a login");
        error_log("╚═══════════════════════════════════");
        $sessionManager->redirigirALogin();
        exit();
    }

    // Verificar permisos
    if (!$sessionManager->verificarPermisosPagina($pagina)) {
        error_log("✗ Sin permisos - Redirigiendo a dashboard");
        error_log("╚═══════════════════════════════════");
        $sessionManager->redirigirPorRol("No tienes permisos para acceder a: " . $pagina);
        exit();
    }

    error_log("✓ ACCESO CONCEDIDO");
    error_log("╚═══════════════════════════════════");

    return $sessionManager;
}

// Funciones auxiliares
function obtenerUsuarioLogueado()
{
    return isset($_SESSION['usuario']) ? $_SESSION['usuario'] : null;
}

function cerrarSesionUsuario()
{
    global $conn;
    $sessionManager = new SessionManager($conn);
    $sessionManager->cerrarSesion();

    $niveles = substr_count($_SERVER['SCRIPT_NAME'], '/') - 2;
    $ruta = str_repeat('../', max(0, $niveles)) . 'index.php';

    header("Location: " . $ruta);
    exit();
}
?>