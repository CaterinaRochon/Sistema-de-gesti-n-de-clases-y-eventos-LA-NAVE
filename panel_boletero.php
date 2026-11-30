<?php
session_start();
require 'conexion.php';

if (!isset($_SESSION['rol']) || ($_SESSION['rol'] !== 'boletero' && $_SESSION['rol'] !== 'admin')) {
    header("Location: login.php");
    exit();
}

$alerta_codigo = "";
$tipo_alerta   = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['validar_codigo'])) {
    $codigo = $conn->real_escape_string(strtoupper(trim($_POST['codigo_qr'])));

    $sql = "SELECT e.*, ev.nombre AS evento_nombre, ev.fecha_hora, p.nombre, p.apellido 
            FROM entradas e
            INNER JOIN eventos ev ON e.id_evento = ev.id_evento
            INNER JOIN personas p ON e.id_comprador = p.id_persona
            WHERE e.codigo_qr = '$codigo' LIMIT 1";
    $res = $conn->query($sql);

    if ($res && $res->num_rows > 0) {
        $ent = $res->fetch_assoc();
        $fecha_evento = date('Y-m-d', strtotime($ent['fecha_hora']));
        $hoy = date('Y-m-d');

        if ($fecha_evento !== $hoy) {
            $tipo_alerta = "error";
            $alerta_codigo = "⚠️ ENTRADA DE OTRA FECHA: Este código corresponde al evento '{$ent['evento_nombre']}' del día " . date('d/m/Y', strtotime($ent['fecha_hora'])) . ", no es válido para hoy.";
        } elseif ($ent['estado'] === 'Ingresado') {
            $tipo_alerta = "error";
            $alerta_codigo = "❌ CÓDIGO YA UTILIZADO anteriormente por {$ent['nombre']} {$ent['apellido']}.";
        } elseif ($ent['estado'] === 'Cancelada') {
            $tipo_alerta = "error";
            $alerta_codigo = "❌ Esta entrada figura CANCELADA.";
        } else {
            if ($ent['estado'] === 'Reservada' && floatval($ent['importe']) > 0) {
                $ahora   = date('Y-m-d H:i:s');
                $periodo = date('Y-m');
                $concepto = $conn->real_escape_string("Entrada en puerta ({$ent['cantidad']}x): " . $ent['evento_nombre']);
                $conn->query("INSERT INTO pagos (id_persona, id_taller, id_entrada, periodo, monto, fecha_pago, concepto, metodo_pago) 
                              VALUES ({$ent['id_comprador']}, NULL, {$ent['id_entrada']}, '$periodo', {$ent['importe']}, '$ahora', '$concepto', 'Efectivo')");
            }

            $conn->query("UPDATE entradas SET estado = 'Ingresado' WHERE id_entrada = {$ent['id_entrada']}");
            $tipo_alerta = "ok";
            $alerta_codigo = "✅ ¡INGRESO HABILITADO! {$ent['nombre']} {$ent['apellido']} ({$ent['cantidad']} entrada/s) — {$ent['evento_nombre']}.";
        }
    } else {
        $tipo_alerta = "error";
        $alerta_codigo = "❌ Código inexistente: '$codigo'.";
    }
}

$ultimas_entradas = $conn->query("SELECT e.codigo_qr, e.cantidad, e.importe, e.estado, ev.nombre AS evento, ev.fecha_hora, p.nombre, p.apellido 
                                  FROM entradas e
                                  INNER JOIN eventos ev ON e.id_evento = ev.id_evento
                                  INNER JOIN personas p ON e.id_comprador = p.id_persona
                                  ORDER BY e.id_entrada DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Boletería - La Nave Circo</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; margin: 0; padding: 20px; color: #333; }
        .header { display: flex; justify-content: space-between; align-items: center; background: #1d3557; color: white; padding: 15px 25px; border-radius: 12px; margin-bottom: 25px; }
        .btn-salir { background: #e63946; color: white; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-weight: bold; }
        .contenedor { max-width: 850px; margin: 0 auto; }
        .card { background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); margin-bottom: 25px; }
        input[type="text"] { padding: 12px; border: 2px solid #1d3557; border-radius: 8px; width: 100%; max-width: 350px; font-size: 1.1rem; text-transform: uppercase; margin-bottom: 12px; }
        .btn-primario { padding: 12px 22px; background: #2a9d8f; color: white; border: none; border-radius: 8px; cursor: pointer; font-weight: bold; }
        .alerta-ok { background: #d4edda; color: #155724; padding: 14px; border-radius: 8px; margin-bottom: 15px; font-weight: bold; }
        .alerta-error { background: #f8d7da; color: #721c24; padding: 14px; border-radius: 8px; margin-bottom: 15px; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; }
    </style>
</head>
<body>
<div class="contenedor">
    <div class="header">
        <h2>🎟️ Panel de Boletería (Hoy: <?php echo date('d/m/Y'); ?>)</h2>
        <div>
            <?php if ($_SESSION['rol'] === 'admin'): ?>
                <a href="panel_admin.php" style="color:#fff; margin-right:15px; font-weight:bold;">← Volver a Admin</a>
            <?php endif; ?>
            <a href="logout.php" class="btn-salir">Cerrar sesión</a>
        </div>
    </div>

    <div class="card">
        <h3>🔍 Validar Código en Puerta (Solo eventos de hoy)</h3>
        <?php if ($alerta_codigo): ?>
            <div class="<?php echo ($tipo_alerta === 'ok') ? 'alerta-ok' : 'alerta-error'; ?>"><?php echo $alerta_codigo; ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="text" name="codigo_qr" placeholder="Ej: NAVE-A1B2C3" required autofocus><br>
            <button type="submit" name="validar_codigo" class="btn-primario">Validar y dar ingreso</button>
        </form>
    </div>

    <div class="card">
        <h3>📋 Últimas entradas emitidas</h3>
        <table>
            <thead>
                <tr>
                    <th>Código</th>
                    <th>Espectador</th>
                    <th>Evento (Fecha)</th>
                    <th>Cant / Importe</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($ultimas_entradas): while ($u = $ultimas_entradas->fetch_assoc()): ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($u['codigo_qr']); ?></strong></td>
                    <td><?php echo htmlspecialchars($u['nombre'] . ' ' . $u['apellido']); ?></td>
                    <td><?php echo htmlspecialchars($u['evento']) . " (" . date('d/m', strtotime($u['fecha_hora'])) . ")"; ?></td>
                    <td><?php echo $u['cantidad']; ?>x ($<?php echo number_format($u['importe'], 0, ',', '.'); ?>)</td>
                    <td><?php echo htmlspecialchars($u['estado']); ?></td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>