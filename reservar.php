<?php
require 'conexion.php';
mysqli_report(MYSQLI_REPORT_OFF);

$tipo    = $_GET['tipo'] ?? $_POST['tipo'] ?? 'evento';
$id_item = intval($_GET['id'] ?? $_POST['id_item'] ?? 0);

$item = null;
$disponibles = 0;

if ($tipo === 'taller' && $id_item > 0) {
    $res = $conn->query("SELECT * FROM talleres WHERE id_taller = $id_item LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $fila = $res->fetch_assoc();
        $res_oc = $conn->query("SELECT COUNT(*) AS total FROM inscripciones_talleres WHERE id_taller = $id_item AND estado = 'Activo'");
        $ocupados = ($res_oc) ? intval($res_oc->fetch_assoc()['total']) : 0;
        $disponibles = max(0, intval($fila['cupo_maximo']) - $ocupados);

        $item = [
            'id'           => $fila['id_taller'],
            'nombre'       => $fila['nombre'],
            'precio'       => floatval($fila['costo_mensual']),
            'tipo_entrada' => 'Cuota Mensual',
            'disponibles'  => $disponibles
        ];
    }
} elseif ($tipo === 'evento' && $id_item > 0) {
    $res = $conn->query("SELECT * FROM eventos WHERE id_evento = $id_item AND fecha_hora >= NOW() LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $fila = $res->fetch_assoc();
        $res_ve = $conn->query("SELECT COALESCE(SUM(cantidad), 0) AS vendidas FROM entradas WHERE id_evento = $id_item AND estado != 'Cancelada'");
        $vendidas = ($res_ve) ? intval($res_ve->fetch_assoc()['vendidas']) : 0;
        $disponibles = max(0, intval($fila['capacidad_maxima']) - $vendidas);

        $item = [
            'id'           => $fila['id_evento'],
            'nombre'       => $fila['nombre'],
            'precio'       => floatval($fila['precio']),
            'tipo_entrada' => $fila['tipo_entrada'],
            'disponibles'  => $disponibles
        ];
    }
}

$exito = false;
$error = "";
$codigo_generado = "";
$resumen = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $item) {
    $nombre     = $conn->real_escape_string(trim($_POST['nombre']));
    $apellido   = $conn->real_escape_string(trim($_POST['apellido']));
    $dni_raw    = preg_replace('/[^0-9]/', '', $_POST['dni'] ?? '');
    $dni_sql    = ($dni_raw !== '') ? "'$dni_raw'" : "NULL"; // Evita Duplicate entry '' for key 'dni'
    $email      = $conn->real_escape_string(trim($_POST['email']));
    $telefono   = $conn->real_escape_string(trim($_POST['telefono'] ?? ''));
    $emergencia = $conn->real_escape_string(trim($_POST['contacto_emergencia'] ?? ''));
    $obra_soc   = $conn->real_escape_string(trim($_POST['obra_social'] ?? ''));
    $metodo     = $conn->real_escape_string($_POST['metodo_pago']);
    $cantidad   = max(1, intval($_POST['cantidad'] ?? 1));

    // Validar disponibilidad antes de procesar
    if ($item['disponibles'] <= 0) {
        $error = "Lo sentimos, ya no quedan cupos o entradas disponibles para esta actividad.";
    } elseif ($tipo === 'evento' && $cantidad > $item['disponibles']) {
        $error = "Solo quedan {$item['disponibles']} entradas disponibles para este evento.";
    } else {
        // Buscar persona por DNI o Email para no duplicar registros
        $id_persona = 0;
        $cond_busqueda = ($dni_raw !== '') ? "dni = '$dni_raw' OR email = '$email'" : "email = '$email'";
        $res_p = $conn->query("SELECT id_persona FROM personas WHERE $cond_busqueda LIMIT 1");

        if ($res_p && $res_p->num_rows > 0) {
            $id_persona = intval($res_p->fetch_assoc()['id_persona']);
            // Actualizamos datos de contacto/emergencia si los completó
            $conn->query("UPDATE personas SET telefono='$telefono', contacto_emergencia='$emergencia', obra_social='$obra_soc' WHERE id_persona=$id_persona");
        } else {
            $sql_p = "INSERT INTO personas (nombre, apellido, dni, email, telefono, contacto_emergencia, obra_social) 
                      VALUES ('$nombre', '$apellido', $dni_sql, '$email', '$telefono', '$emergencia', '$obra_soc')";
            if ($conn->query($sql_p)) {
                $id_persona = $conn->insert_id;
            } else {
                // Mensaje amigable sin exponer errores crudos de MySQL
                $error = "No pudimos registrar tus datos. Verificá que el DNI o correo electrónico no estén asociados a otra cuenta.";
            }
        }

        if ($id_persona > 0 && $error === "") {
            $ahora   = date('Y-m-d H:i:s');
            $hoy     = date('Y-m-d');
            $periodo = date('Y-m');

            if ($tipo === 'evento') {
                // Calcular importe según tipo de entrada (Fija vs A la gorra / Bono)
                if ($item['tipo_entrada'] === 'Fija') {
                    $monto_total = $item['precio'] * $cantidad;
                } else {
                    $aporte = floatval($_POST['monto_libre'] ?? 0);
                    $monto_total = max(0, $aporte);
                }

                $codigo_generado = 'NAVE-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
                $estado_entrada  = ($metodo === 'Efectivo' && $monto_total > 0) ? 'Reservada' : 'Pagada';

                $sql_ent = "INSERT INTO entradas (id_evento, id_comprador, codigo_qr, cantidad, importe, estado, fecha_reserva) 
                            VALUES ($id_item, $id_persona, '$codigo_generado', $cantidad, $monto_total, '$estado_entrada', '$ahora')";

                if ($conn->query($sql_ent)) {
                    $id_entrada_nueva = $conn->insert_id;
                    if ($monto_total > 0 && $metodo !== 'Efectivo') {
                        $concepto = $conn->real_escape_string("Entrada ({$cantidad}x): " . $item['nombre']);
                        $conn->query("INSERT INTO pagos (id_persona, id_taller, id_entrada, periodo, monto, fecha_pago, concepto, metodo_pago) 
                                      VALUES ($id_persona, NULL, $id_entrada_nueva, '$periodo', $monto_total, '$ahora', '$concepto', '$metodo')");
                    }
                    $exito = true;
                    $resumen = [
                        'titulo'   => $item['nombre'] . " ({$cantidad} entrada/s)",
                        'persona'  => "$nombre $apellido",
                        'estado'   => $estado_entrada,
                        'metodo'   => $metodo,
                        'monto'    => $monto_total
                    ];
                } else {
                    $error = "Ocurrió un inconveniente al generar tu reserva. Por favor, intentá nuevamente.";
                }

            } elseif ($tipo === 'taller') {
                // Verificar que no esté ya inscripto en el mismo taller
                $ya_ins = $conn->query("SELECT id_inscripcion FROM inscripciones_talleres WHERE id_alumno = $id_persona AND id_taller = $id_item AND estado = 'Activo'");
                if ($ya_ins && $ya_ins->num_rows > 0) {
                    $error = "Ya te encontrás inscripto/a en este taller.";
                } else {
                    $monto_total = $item['precio'];
                    $sql_ins = "INSERT INTO inscripciones_talleres (id_alumno, id_taller, fecha_inscripcion, estado) 
                                VALUES ($id_persona, $id_item, '$hoy', 'Activo')";

                    if ($conn->query($sql_ins)) {
                        $codigo_generado = 'TALLER-' . $id_item . '-' . $id_persona;
                        if ($monto_total > 0 && $metodo !== 'Efectivo') {
                            $concepto = $conn->real_escape_string("Cuota $periodo - " . $item['nombre']);
                            $conn->query("INSERT INTO pagos (id_persona, id_taller, id_entrada, periodo, monto, fecha_pago, concepto, metodo_pago) 
                                          VALUES ($id_persona, $id_item, NULL, '$periodo', $monto_total, '$ahora', '$concepto', '$metodo')");
                        }
                        $exito = true;
                        $resumen = [
                            'titulo'  => $item['nombre'],
                            'persona' => "$nombre $apellido",
                            'estado'  => 'Inscripción Activa',
                            'metodo'  => $metodo,
                            'monto'   => $monto_total
                        ];
                    } else {
                        $error = "No se pudo completar la inscripción en este momento. Intentá nuevamente.";
                    }
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservar - La Nave Espacio Cultural</title>
    <link rel="stylesheet" href="styles.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display:ital@0;1&family=Permanent+Marker&display=swap" rel="stylesheet">
    <style>
        .reserva-box { max-width: 540px; margin: 40px auto; background: #fff; padding: 35px; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.08); border: 2px solid #1e1e1e; }
        .reserva-box h1 { font-family: 'DM Serif Display', serif; font-size: 2rem; margin-bottom: 10px; }
        .campo { margin-bottom: 14px; }
        .campo label { display: block; font-weight: 600; margin-bottom: 5px; }
        .campo input, .campo select { width: 100%; padding: 11px; border: 1.5px solid #ccc; border-radius: 10px; font-family: inherit; font-size: 1rem; box-sizing: border-box; }
        .ticket-ok { background: #f0fdf4; border: 2px dashed #16a34a; padding: 25px; border-radius: 16px; text-align: center; }
        .codigo-gigante { font-family: 'Permanent Marker', monospace; font-size: 2.1rem; background: #1e1e1e; color: #fde047; padding: 12px 20px; border-radius: 10px; display: inline-block; margin: 15px 0; letter-spacing: 2px; }
        .btn-confirmar { width: 100%; padding: 14px; background: #1e1e1e; color: #fff; border: none; border-radius: 999px; font-size: 1.05rem; font-weight: 600; cursor: pointer; margin-top: 10px; }
        .btn-confirmar:hover { background: #e63946; }
        .alerta-err { background: #fef2f2; color: #b91c1c; border: 1px solid #f87171; padding: 12px; border-radius: 10px; margin-bottom: 15px; font-weight: 600; }
    </style>
</head>
<body>

<div class="reserva-box">
    <a href="index.html" style="text-decoration: none; color: #555; font-weight: 600;">← Volver a La Nave</a>

    <?php if (!$item): ?>
        <h1 style="margin-top: 20px;">Actividad no disponible</h1>
        <p>Elegí un taller vigente o un próximo evento desde la página principal.</p>

    <?php elseif ($exito): ?>
        <div class="ticket-ok" style="margin-top: 20px;">
            <p style="font-weight: 700; color: #16a34a; margin: 0;">¡LISTO! YA TENÉS TU LUGAR</p>
            <h2 style="margin: 8px 0;"><?php echo htmlspecialchars($resumen['titulo']); ?></h2>
            <p>A nombre de: <strong><?php echo htmlspecialchars($resumen['persona']); ?></strong></p>
            <p style="margin-bottom: 0; font-size: 0.9rem;">Presentá este código en la puerta de La Nave:</p>
            <div class="codigo-gigante"><?php echo $codigo_generado; ?></div>
            <p style="font-size: 0.95rem; color: #444;">
                Estado: <strong><?php echo $resumen['estado']; ?></strong> · 
                Medio: <strong><?php echo $resumen['metodo']; ?></strong> · 
                Total: <strong>$<?php echo number_format($resumen['monto'], 0, ',', '.'); ?></strong>
            </p>
        </div>

    <?php else: ?>
        <p class="eyebrow" style="margin-top: 20px;">
            <?php echo ($tipo === 'taller') ? 'INSCRIPCIÓN A TALLER' : 'RESERVA DE ENTRADA (' . strtoupper($item['tipo_entrada']) . ')'; ?>
        </p>
        <h1><?php echo htmlspecialchars($item['nombre']); ?></h1>
        <p style="color: #555; margin-bottom: 20px;">
            Disponibles: <strong><?php echo $item['disponibles']; ?> lugares</strong>
            <?php if ($item['tipo_entrada'] === 'Fija' || $tipo === 'taller'): ?>
                · Valor: <strong>$<?php echo number_format($item['precio'], 0, ',', '.'); ?></strong>
            <?php endif; ?>
        </p>

        <?php if ($error): ?>
            <div class="alerta-err"><?php echo $error; ?></div>
        <?php endif; ?>

        <?php if ($item['disponibles'] <= 0): ?>
            <div class="alerta-err">Cupos agotados para esta actividad.</div>
        <?php else: ?>
            <form method="POST">
                <input type="hidden" name="tipo" value="<?php echo htmlspecialchars($tipo); ?>">
                <input type="hidden" name="id_item" value="<?php echo $id_item; ?>">

                <div class="campo">
                    <label>Nombre *</label>
                    <input type="text" name="nombre" required placeholder="Tu nombre">
                </div>
                <div class="campo">
                    <label>Apellido *</label>
                    <input type="text" name="apellido" required placeholder="Tu apellido">
                </div>
                <div class="campo">
                    <label>DNI *</label>
                    <input type="text" name="dni" required placeholder="Sin puntos (ej: 40123456)">
                </div>
                <div class="campo">
                    <label>Email *</label>
                    <input type="email" name="email" required placeholder="tu@email.com">
                </div>
                <div class="campo">
                    <label>Teléfono / WhatsApp</label>
                    <input type="text" name="telefono" placeholder="291...">
                </div>

                <?php if ($tipo === 'taller'): ?>
                    <div class="campo">
                        <label>Contacto de Emergencia (Nombre y Teléfono) *</label>
                        <input type="text" name="contacto_emergencia" required placeholder="Ej: Mamá Laura - 2914000111">
                    </div>
                    <div class="campo">
                        <label>Obra Social / Cobertura Médica *</label>
                        <input type="text" name="obra_social" required placeholder="Ej: IOMA / OSDE / Ninguna">
                    </div>
                <?php else: ?>
                    <div class="campo">
                        <label>Cantidad de entradas</label>
                        <input type="number" name="cantidad" min="1" max="<?php echo $item['disponibles']; ?>" value="1" required>
                    </div>
                    <?php if ($item['tipo_entrada'] !== 'Fija'): ?>
                        <div class="campo">
                            <label>Aporte voluntario ($) — <?php echo htmlspecialchars($item['tipo_entrada']); ?></label>
                            <input type="number" name="monto_libre" min="0" step="100" value="<?php echo $item['precio']; ?>" placeholder="Ingresá el monto de tu aporte">
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <div class="campo">
                    <label>Método de pago</label>
                    <select name="metodo_pago" required>
                        <option value="Mercado Pago">Mercado Pago</option>
                        <option value="Transferencia">Transferencia Bancaria</option>
                        <option value="Efectivo">Efectivo en puerta / boletería</option>
                    </select>
                </div>

                <button type="submit" class="btn-confirmar">Confirmar y generar código ↗</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>

</body>
</html>