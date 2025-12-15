<?php
// Configuración de conexión a la base de datos
$host = "localhost";
$user = "root";
$password = "123456";
$database = "sistema_escolar";
$port = 3306;

$conn = new mysqli($host, $user, $password, $database, $port);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}
?>