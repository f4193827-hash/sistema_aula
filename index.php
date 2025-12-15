<?php
// Iniciar sesión ANTES de cualquier salida HTML
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Capturar notificaciones de la sesión
$notificacion = null;
if (isset($_SESSION['notificacion'])) {
    $notificacion = $_SESSION['notificacion'];
    unset($_SESSION['notificacion']); // Limpiar después de capturar
}

// Debug log (opcional - solo para desarrollo)
$debug_log = null;
if (isset($_SESSION['debug_log'])) {
    $debug_log = $_SESSION['debug_log'];
    unset($_SESSION['debug_log']);
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistema Educativo</title>
    <link rel="stylesheet" href="http://localhost/sistema_aula/styles/login.css">
</head>

<body>
    <div class="login-container">
        <!-- Panel Izquierdo -->
        <div class="login-info">
            <div class="login-info-content">
                <h2>Sistema de Gestión Educativa</h2>
                <p>Plataforma integral para estudiantes, docentes y personal administrativo.</p>

                <div class="feature-list">
                    <div class="feature-item">
                        <div class="feature-icon">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2">
                                <path d="M20 6L9 17l-5-5" />
                            </svg>
                        </div>
                        <span>Acceso seguro y confiable</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2">
                                <path d="M20 6L9 17l-5-5" />
                            </svg>
                        </div>
                        <span>Gestión académica centralizada</span>
                    </div>
                    <div class="feature-item">
                        <div class="feature-icon">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2">
                                <path d="M20 6L9 17l-5-5" />
                            </svg>
                        </div>
                        <span>Soporte disponible las 24 horas</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel Derecho - Formulario -->
        <div class="login-form-section">
            <div class="login-form-header">
                <h3>Iniciar Sesión</h3>
                <p>Ingresa tus credenciales institucionales para acceder</p>
            </div>

            <form id="frmlogin" class="login-form" method="POST" action="../sistema_aula/utilidades/auth.php">
                <div class="input-group">
                    <label for="email-login">Correo Institucional</label>
                    <div class="input-wrapper">
                        <input type="email" id="email-login" name="email" required
                            placeholder="usuario@institucion.edu.pe" autocomplete="username">
                        <div class="input-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" />
                                <polyline points="22,6 12,13 2,6" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="input-group">
                    <label for="password-login">Contraseña</label>
                    <div class="input-wrapper">
                        <input type="password" id="password-login" name="contraseña" required placeholder="••••••••"
                            autocomplete="current-password">
                        <div class="input-icon">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2" />
                                <path d="M7 11V7a5 5 0 0 1 10 0v4" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="form-row">
                    <div class="checkbox-wrapper">
                        <input type="checkbox" name="remember" id="remember-login">
                        <label for="remember-login">Mantener sesión activa</label>
                    </div>
                    <button type="button" class="forgot-link" onclick="abrirModal()">
                        ¿Olvidaste tu contraseña?
                    </button>
                </div>

                <button type="submit" class="login-btn" name="btnloginx">
                    Ingresar al Sistema
                </button>
            </form>
        </div>
    </div>

    <!-- Modal Recuperación -->
    <div class="modal-overlay" id="modalRecuperar" onclick="cerrarModalClick(event)">
        <div class="modal-content">
            <form action="../sistemaescolar/util/recuperar.php" method="POST" onsubmit="return validarCorreo()">
                <div class="modal-header">
                    <h3>
                        <div class="modal-icon">
                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2">
                                <circle cx="12" cy="12" r="10" />
                                <path d="M12 16v-4M12 8h.01" />
                            </svg>
                        </div>
                        Recuperar Contraseña
                    </h3>
                    <p>Ingresa tu correo institucional y te enviaremos las instrucciones para restablecer tu contraseña.
                    </p>
                </div>

                <div class="modal-body">
                    <div class="input-group">
                        <label for="email-recovery">Correo Institucional</label>
                        <div class="input-wrapper">
                            <input type="email" id="email-recovery" name="txtcorreo" required
                                placeholder="usuario@institucion.edu.pe" maxlength="60" autocomplete="email">
                            <div class="input-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2">
                                    <path
                                        d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" />
                                    <polyline points="22,6 12,13 2,6" />
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="cerrarModal()">
                        Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        Enviar Solicitud
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Notificación -->
    <div class="notification" id="notification">
        <div class="notification-icon" id="notificationIcon"></div>
        <div class="notification-content">
            <div class="notification-title" id="notificationTitle"></div>
            <div class="notification-message" id="notificationMessage"></div>
        </div>
        <button class="notification-close" onclick="cerrarNotificacion()">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="18" y1="6" x2="6" y2="18" />
                <line x1="6" y1="6" x2="18" y2="18" />
            </svg>
        </button>
    </div>

    <script>
        // Sistema de notificaciones mejorado
        function mostrarNotificacion(titulo, mensaje, tipo = "success") {
            const notification = document.getElementById('notification');
            const notificationTitle = document.getElementById('notificationTitle');
            const notificationMessage = document.getElementById('notificationMessage');
            const notificationIcon = document.getElementById('notificationIcon');

            notification.classList.remove('success', 'error', 'warning');
            notification.classList.add(tipo);

            // Iconos según el tipo
            if (tipo === "success") {
                notificationIcon.innerHTML = `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <path d="M20 6L9 17l-5-5"/>
        </svg>`;
            } else if (tipo === "error") {
                notificationIcon.innerHTML = `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <circle cx="12" cy="12" r="10"/>
          <line x1="15" y1="9" x2="9" y2="15"/>
          <line x1="9" y1="9" x2="15" y2="15"/>
        </svg>`;
            } else if (tipo === "warning") {
                notificationIcon.innerHTML = `<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
          <line x1="12" y1="9" x2="12" y2="13"/>
          <line x1="12" y1="17" x2="12.01" y2="17"/>
        </svg>`;
            }

            notificationTitle.textContent = titulo;
            notificationMessage.textContent = mensaje;
            notification.classList.add('show');

            // Auto-cerrar después de 5 segundos
            setTimeout(() => {
                notification.classList.remove('show');
            }, 5000);
        }

        function cerrarNotificacion() {
            document.getElementById('notification').classList.remove('show');
        }

        // Verificar notificaciones del servidor al cargar la página
        window.addEventListener('DOMContentLoaded', function () {
            <?php if ($notificacion): ?>
                mostrarNotificacion(
                    <?php echo json_encode($notificacion['titulo']); ?>,
                    <?php echo json_encode($notificacion['mensaje']); ?>,
                    <?php echo json_encode($notificacion['tipo']); ?>
                );
            <?php endif; ?>

            <?php if ($debug_log && is_array($debug_log)): ?>
                console.group('🔍 Debug Log del Sistema');
                <?php foreach ($debug_log as $log): ?>
                    console.log(<?php echo json_encode($log); ?>);
                <?php endforeach; ?>
                console.groupEnd();
            <?php endif; ?>
        });

        // Gestión del modal
        function abrirModal() {
            document.getElementById('modalRecuperar').classList.add('show');
            document.getElementById('email-recovery').value = "";
            document.getElementById('email-recovery').focus();
        }

        function cerrarModal() {
            document.getElementById('modalRecuperar').classList.remove('show');
        }

        function cerrarModalClick(event) {
            if (event.target === document.getElementById('modalRecuperar')) {
                cerrarModal();
            }
        }

        // Cerrar modal con Escape
        document.addEventListener('keydown', function (e) {
            if (e.key === "Escape") {
                cerrarModal();
            }
        });

        // Validación en tiempo real del correo electrónico
        const emailInput = document.getElementById('email-login');
        emailInput.addEventListener('input', function () {
            const wrapper = this.parentElement;
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            if (emailRegex.test(this.value)) {
                wrapper.classList.remove('error');
                wrapper.classList.add('success');
            } else if (this.value.length > 0) {
                wrapper.classList.remove('success', 'error');
            } else {
                wrapper.classList.remove('success', 'error');
            }
        });

        // Validación en tiempo real de la contraseña
        const passwordInput = document.getElementById('password-login');
        passwordInput.addEventListener('input', function () {
            const wrapper = this.parentElement;

            if (this.value.length >= 6) {
                wrapper.classList.remove('error');
                wrapper.classList.add('success');
            } else if (this.value.length > 0) {
                wrapper.classList.remove('success', 'error');
            } else {
                wrapper.classList.remove('success', 'error');
            }
        });

        // Validación del correo en el modal
        function validarCorreo() {
            const emailInput = document.getElementById('email-recovery');
            const mail = emailInput.value.trim();
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            if (!emailRegex.test(mail)) {
                mostrarNotificacion(
                    "Correo inválido",
                    "Por favor, ingresa un correo institucional válido",
                    "error"
                );
                emailInput.parentElement.classList.add('error');
                emailInput.focus();
                return false;
            }

            emailInput.parentElement.classList.remove('error');
            return true;
        }

        // Validación del formulario de login
        document.getElementById('frmlogin').addEventListener('submit', function (e) {
            let isValid = true;
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            if (!emailRegex.test(emailInput.value)) {
                e.preventDefault();
                mostrarNotificacion(
                    "Acceso denegado",
                    "Por favor, verifica tu correo institucional",
                    "error"
                );
                emailInput.parentElement.classList.add('error');
                emailInput.focus();
                isValid = false;
            }

            if (passwordInput.value.length < 6) {
                e.preventDefault();
                mostrarNotificacion(
                    "Contraseña inválida",
                    "La contraseña debe contener al menos 6 caracteres",
                    "error"
                );
                passwordInput.parentElement.classList.add('error');
                if (isValid) passwordInput.focus();
                isValid = false;
            }

            return isValid;
        });

        // Limpiar estados de error al hacer focus
        document.querySelectorAll('input').forEach(input => {
            input.addEventListener('focus', function () {
                this.parentElement.classList.remove('error');
            });
        });
    </script>
</body>

</html>