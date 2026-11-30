<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acceso Staff - La Nave Circo</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f5ff; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .login-box { background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); width: 90%; max-width: 360px; border-top: 5px solid #00A878; }
        h2 { color: #00A878; margin-top: 0; text-align: center; }
        input { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #8E94F2; border-radius: 6px; box-sizing: border-box; font-size: 16px; }
        button { width: 100%; padding: 12px; background: #8E94F2; color: white; border: none; border-radius: 6px; font-size: 16px; font-weight: bold; cursor: pointer; }
        button:hover { background: #757ce8; }
        .error { color: #d9534f; font-size: 14px; text-align: center; }
        .volver { display: block; text-align: center; margin-top: 15px; color: #555; text-decoration: none; font-size: 14px; }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>La Nave · Acceso</h2>
        <?php if(isset($_GET['error'])) echo "<p class='error'>Email o contraseña incorrectos</p>"; ?>
        <form action="validar_login.php" method="POST">
            <input type="email" name="email" placeholder="Correo electrónico" required>
            <input type="password" name="password" placeholder="Contraseña" required>
            <button type="submit">Ingresar</button>
        </form>
        <a href="index.html" class="volver">← Volver a la web</a>
    </div>
</body>
</html>