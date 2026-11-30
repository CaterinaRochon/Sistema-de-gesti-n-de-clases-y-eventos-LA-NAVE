<?php
session_start();
require 'conexion.php';
mysqli_report(MYSQLI_REPORT_OFF);

if (!isset($_SESSION['rol'])) {
    header("Location: login.php");
    exit();
}

$msg = "";

// Registrar pago de cuota mensual con período (YYYY-MM) y beneficio de socio (20% desc.)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cobrar_cuota'])) {
    $id_al   = intval($_POST['id_alumno']);
    $id_tal  = intval($_POST['id_taller']);
    $periodo = $conn->real_escape_string($_POST['periodo']);
    $metodo  = $conn->real_escape_string($_POST['metodo_pago']);
    $ahora   = date('Y-m-d H:i:s');

    $q_info = $conn->query("SELECT p.es_socio, t.nombre, t.costo_mensual FROM personas p, talleres t WHERE p.id_persona=$id_al AND t.id_taller=$id_tal");
    if ($q_info && $q_info->num_rows > 0) {
        $inf = $q_info->fetch_assoc();
        $monto = floatval($inf['costo_mensual']);
        if ($inf['es_socio']) {
            $monto = $monto * 0.80; // 20% descuento por ser socio
        }
        $concepto = $conn->real_escape_string("Cuota $periodo - " . $inf['nombre'] . ($inf['es_socio'] ? " (Desc. Socio 20%)" : ""));
        $conn->query("INSERT INTO pagos (id_persona, id_taller, id_entrada, periodo, monto, fecha_pago, concepto, metodo_pago) 
                      VALUES ($id_al, $id_tal, NULL, '$periodo', $monto, '$ahora', '$concepto', '$metodo')");
        $msg = "✅ Cuota del período $periodo registrada ($" . number_format($monto, 0, ',', '.') . ").";
    }
}

$periodo_filtro = $_GET['periodo'] ?? date('Y-m');
$f_desde = $_GET['desde'] ?? date('Y-m-01');
$f_hasta = $_GET['hasta'] ?? date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Control de Cuotas y Reportes - La Nave</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; margin: 0; padding: 20px; color: #333; }
        .contenedor { max-width: 1000px; margin: 0 auto; }
        .topbar { display: flex; justify-content: space-between; align-items: center; background: #1d3557; color: #fff; padding: 15px 25px; border-radius: 12px; margin-bottom: 20px; }
        .card { background: #fff; padding: 22px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); margin-bottom: 25px; }
        .filtros { display: flex; gap: 12px; flex-wrap: wrap; align-items: end; background: #f8f9fa; padding: 14px; border-radius: 8px; margin-bottom: 15px; }
        input, select { padding: 8px 10px; border: 1px solid #ccc; border-radius: 6px; }
        .btn { padding: 9px 16px; background: #2a9d8f; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f1f5f9; }
        .ok { background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 15px; font-weight: bold; }
    </style>
</head>
<body>
<div class="contenedor">
    <div class="topbar">
        <h2 style="margin:0;">📊 Control de Cuotas Mensuales y Reportes</h2>
        <div>
            <a href="panel_admin.php" style="color:#fff; margin-right:15px; font-weight:bold;">← Volver a Administración</a>
            <a href="logout.php" style="background:#e63946; color:#fff; padding:8px 14px; border-radius:6px; text-decoration:none; font-weight:bold;">Salir</a>
        </div>
    </div>

    <?php if ($msg): ?><div class="ok"><?php echo $msg; ?></div><?php endif; ?>

    <!-- ========================================================== -->
    <!-- MÓDULO 1: CONTROL DE CUOTAS MENSUALES POR PERÍODO          -->
    <!-- ========================================================== -->
    <div class="card">
        <h3>💳 Control de Cuotas Mensuales (Estado de Pago por Período)</h3>
        <form method="GET" class="filtros">
            <div>
                <label><strong>Período (Mes/Año):</strong></label><br>
                <input type="month" name="periodo" value="<?php echo htmlspecialchars($periodo_filtro); ?>">
            </div>
            <input type="hidden" name="desde" value="<?php echo $f_desde; ?>">
            <input type="hidden" name="hasta" value="<?php echo $f_hasta; ?>">
            <button type="submit" class="btn" style="background:#1d3557;">Ver Estado del Mes</button>
        </form>

        <table>
            <thead>
                <tr>
                    <th>Alumno/a</th>
                    <th>Socio</th>
                    <th>Taller</th>
                    <th>Valor Cuota</th>
                    <th>Estado <?php echo $periodo_filtro; ?></th>
                    <th>Registrar Pago</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql_cuotas = "SELECT i.id_alumno, i.id_taller, p.nombre, p.apellido, p.es_socio, t.nombre AS taller, t.costo_mensual,
                               (SELECT id_pago FROM pagos pg WHERE pg.id_persona = i.id_alumno AND pg.id_taller = i.id_taller AND pg.periodo = '$periodo_filtro' LIMIT 1) AS pago_id
                               FROM inscripciones_talleres i
                               INNER JOIN personas p ON i.id_alumno = p.id_persona
                               INNER JOIN talleres t ON i.id_taller = t.id_taller
                               WHERE i.estado = 'Activo'";
                $res_c = $conn->query($sql_cuotas);
                if ($res_c): while ($c = $res_c->fetch_assoc()):
                    $cuota_final = $c['es_socio'] ? ($c['costo_mensual'] * 0.80) : $c['costo_mensual'];
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($c['nombre'].' '.$c['apellido']); ?></strong></td>
                    <td><?php echo $c['es_socio'] ? '✅ Socio (-20%)' : 'No'; ?></td>
                    <td><?php echo htmlspecialchars($c['taller']); ?></td>
                    <td>$<?php echo number_format($cuota_final, 0, ',', '.'); ?></td>
                    <td>
                        <?php if ($c['pago_id']): ?>
                            <span style="color:#155724; font-weight:bold;">✅ PAGADA</span>
                        <?php else: ?>
                            <span style="color:#b91c1c; font-weight:bold;">❌ ADEUDA</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if (!$c['pago_id']): ?>
                            <form method="POST" style="display:flex; gap:6px;">
                                <input type="hidden" name="id_alumno" value="<?php echo $c['id_alumno']; ?>">
                                <input type="hidden" name="id_taller" value="<?php echo $c['id_taller']; ?>">
                                <input type="hidden" name="periodo" value="<?php echo $periodo_filtro; ?>">
                                <select name="metodo_pago">
                                    <option value="Efectivo">Efectivo</option>
                                    <option value="Mercado Pago">Mercado Pago</option>
                                    <option value="Transferencia">Transferencia</option>
                                </select>
                                <button type="submit" name="cobrar_cuota" class="btn">Cobrar</button>
                            </form>
                        <?php else: ?>
                            —
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- FILTRO GLOBAL DE FECHAS PARA LOS DOS REPORTES -->
    <form method="GET" class="filtros" style="background:#fff; border:1px solid #cbd5e1;">
        <input type="hidden" name="periodo" value="<?php echo $periodo_filtro; ?>">
        <div><label><strong>Reportes Desde:</strong></label><br><input type="date" name="desde" value="<?php echo $f_desde; ?>"></div>
        <div><label><strong>Reportes Hasta:</strong></label><br><input type="date" name="hasta" value="<?php echo $f_hasta; ?>"></div>
        <button type="submit" class="btn" style="background:#1d3557;">Aplicar Rango de Fechas</button>
    </form>

    <!-- ========================================================== -->
    <!-- REPORTE 1: PRESENTISMO Y RENTABILIDAD POR TALLER (RF10)    -->
    <!-- ========================================================== -->
    <div class="card">
        <h3>📈 Reporte 1: Presentismo y Rentabilidad por Taller</h3>
        <table>
            <thead>
                <tr>
                    <th>Taller</th>
                    <th>Inscriptos Activos</th>
                    <th>Presentes / Registros</th>
                    <th>% Presentismo</th>
                    <th>Ingresos Recaudados ($)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql_rep1 = "SELECT t.id_taller, t.nombre,
                             (SELECT COUNT(*) FROM inscripciones_talleres i WHERE i.id_taller = t.id_taller AND i.estado='Activo') AS inscriptos,
                             (SELECT COUNT(*) FROM asistencias a WHERE a.id_taller = t.id_taller AND a.fecha BETWEEN '$f_desde' AND '$f_hasta') AS total_asist,
                             (SELECT COUNT(*) FROM asistencias a WHERE a.id_taller = t.id_taller AND a.estado='Presente' AND a.fecha BETWEEN '$f_desde' AND '$f_hasta') AS presentes,
                             (SELECT COALESCE(SUM(pg.monto), 0) FROM pagos pg WHERE pg.id_taller = t.id_taller AND DATE(pg.fecha_pago) BETWEEN '$f_desde' AND '$f_hasta') AS recaudado
                             FROM talleres t";
                $r1 = $conn->query($sql_rep1);
                if ($r1): while ($row = $r1->fetch_assoc()):
                    $porc = ($row['total_asist'] > 0) ? round(($row['presentes'] / $row['total_asist']) * 100, 1) : 0;
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($row['nombre']); ?></strong></td>
                    <td><?php echo $row['inscriptos']; ?> alumnos</td>
                    <td><?php echo $row['presentes']; ?> / <?php echo $row['total_asist']; ?></td>
                    <td><strong><?php echo $porc; ?>%</strong></td>
                    <td><strong>$<?php echo number_format($row['recaudado'], 2, ',', '.'); ?></strong></td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- ========================================================== -->
    <!-- REPORTE 2: DESGASTE DE MATERIALES FRENTE A EVENTOS (RF11)  -->
    <!-- ========================================================== -->
    <div class="card">
        <h3>🪢 Reporte 2: Desgaste de Materiales frente a Eventos y Clases</h3>
        <table>
            <thead>
                <tr>
                    <th>Equipamiento</th>
                    <th>Horas en Clases (Período)</th>
                    <th>Horas en Eventos (Período)</th>
                    <th>Desgaste Total Acumulado</th>
                    <th>% Vida Útil Consumida</th>
                    <th>Estado Actual</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $sql_rep2 = "SELECT eq.*,
                             (SELECT COALESCE(SUM(u.horas_usadas), 0) FROM uso_equipamiento u WHERE u.id_equipo = eq.id_equipo AND u.id_taller IS NOT NULL AND u.fecha BETWEEN '$f_desde' AND '$f_hasta') AS hs_talleres,
                             (SELECT COALESCE(SUM(u.horas_usadas), 0) FROM uso_equipamiento u WHERE u.id_equipo = eq.id_equipo AND u.id_evento IS NOT NULL AND u.fecha BETWEEN '$f_desde' AND '$f_hasta') AS hs_eventos
                             FROM equipamiento eq";
                $r2 = $conn->query($sql_rep2);
                if ($r2): while ($eq = $r2->fetch_assoc()):
                    $desgaste_pct = ($eq['vida_util_horas'] > 0) ? round(($eq['horas_uso_acumuladas'] / $eq['vida_util_horas']) * 100, 1) : 0;
                ?>
                <tr>
                    <td><strong><?php echo htmlspecialchars($eq['nombre']); ?></strong></td>
                    <td><?php echo $eq['hs_talleres']; ?> hs</td>
                    <td><?php echo $eq['hs_eventos']; ?> hs</td>
                    <td><?php echo $eq['horas_uso_acumuladas']; ?> / <?php echo $eq['vida_util_horas']; ?> hs</td>
                    <td><strong><?php echo $desgaste_pct; ?>%</strong></td>
                    <td><?php echo htmlspecialchars($eq['estado']); ?></td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>