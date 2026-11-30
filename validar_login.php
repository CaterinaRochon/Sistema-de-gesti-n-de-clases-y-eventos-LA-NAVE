<?php
session_start();
require 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = $conn->real_escape_string(trim($_POST['email']));
    $password = trim($_POST['password']);

    $sql = "SELECT * FROM usuarios WHERE email = '$email' AND activo = 1 LIMIT 1";
    $res = $conn->query($sql);

    if ($res && $res->num_rows > 0) {
        $user = $res->fetch_assoc();
        // Soporta contraseña plana de prueba o password_verify
        if ($password === $user['password'] || password_verify($password, $user['password'])) {
            $_SESSION['id_usuario'] = $user['id_usuario'];
            $_SESSION['id_persona'] = $user['id_persona'];
            $_SESSION['rol']        = $user['rol'];
            $_SESSION['email']      = $user['email'];

            if ($user['rol'] === 'admin') {
                header("Location: panel_admin.php");
            } elseif ($user['rol'] === 'profesor') {
                header("Location: panel_profesor.php");
            } elseif ($user['rol'] === 'boletero') {
                header("Location: panel_boletero.php");
            } else {
                header("Location: index.html");
            }
            exit();
        }
    }
}

header("Location: login.php?error=1");
exit();
?>