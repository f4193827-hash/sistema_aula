<?php
session_start();

$clave_correcta = "1234"; // puedes cambiarla si el profe pide otra

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST["password"]) && $_POST["password"] === $clave_correcta) {
        $_SESSION["acceso_rama2"] = true;
    }
}

if (!isset($_SESSION["acceso_rama2"])) {
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <title>Rama 2</title>
    </head>
    <body>
        <h1>HOLA SOY rama 2 y estoy aqui</h1>
        <p>PON CONTRASEÑA para ingresar</p>

        <form method="POST">
            <input type="password" name="password" placeholder="Contraseña" required>
            <br><br>
            <button type="submit">Ingresar</button>
        </form>
    </body>
    </html>
    <?php
    exit;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Acceso concedido</title>
</head>
<body>
    <h1>Acceso concedido a la rama 2</h1>
    <p>Bienvenido 🎉</p>
</body>
</html>
