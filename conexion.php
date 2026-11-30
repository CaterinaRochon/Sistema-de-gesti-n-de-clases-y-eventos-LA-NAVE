<?php
$servidor = "localhost";
$usuario = "root";       // Usuario por defecto en XAMPP
$password = "";          // Contraseña vacía por defecto en XAMPP
$base_datos = "la_nave_circo";

$conn = new mysqli($servidor, $usuario, $password, $base_datos);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Error de conexión con la base de datos: " . $conn->connect_error);
}
?>