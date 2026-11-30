<?php
session_start();
require 'conexion.php';
mysqli_report(MYSQLI_REPORT_OFF);

if (!isset($_SESSION['rol']) || ($_SESSION['rol'] !== 'profesor' && $_SESSION['rol'] !== 'admin')) {
    header("Location: login.php");
    exit();
}

$id_profesor_sesion = intval($_SESSION['id_persona'] ?? 0);
$es_admin = ($_SESSION['rol'] === 'admin');
$mensaje_asistencia = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['guardar_asistencia'])) {
    $id_taller = intval($_POST['id_taller']);
    $fecha     = date('Y-m-d');
    $presentes = $_POST['presentes'] ?? [];

    $conn->query("DELETE FROM asistencias WHERE id_taller = $id_taller AND fecha = '$fecha'");

    $res_inscriptos = $conn->query("SELECT id_alumno FROM inscripciones_talleres WHERE id_taller = $id_taller AND estado = 'Activo'");
    if ($res_inscriptos) {
        while ($row = $res_inscriptos->fetch_assoc()) {
            $id_al  = intval($row['id_alumno']);
            $estado = in_array($id_al, $presentes) ? 'Presente' : 'Ausente';
            $conn->query("INSERT INTO asistencias (id_taller, id_alumno, fecha, estado) VALUES ($id_taller, $id_al, '$fecha', '$estado')");
        }
        $mensaje_asistencia = "✅ Asistencia del día guardada correctamente.";
    }
}

$filtro_profe = (!$es_admin && $id_profesor_sesion > 0) ? "WHERE id_profesor = $id_profesor_sesion" : "";
$talleres = $conn->query("SELECT id_taller, nombre, dias_horarios FROM talleres $filtro_profe");
$taller_seleccionado = isset($_GET['taller']) ? intval($_GET['taller']) : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Profesor - La Nave Circo</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; margin: 0; padding: 20px; color: #333; }
        .header { display: flex; justify-content: space-between; align-items: center; background: #1d3557; color: white; padding: 15px 25px; border-radius: 12px; margin-bottom: 25px; }
        .btn-salir { background: #e63946; color: white; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-weight: bold; }
        .contenedor { max-width: 850px; margin: 0 auto; }
        .card { background: #fff; padding: 25px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.08); margin-bottom: 25px; }
        select { padding: 10px; border: 1px solid #ccc; border-radius: 6px; width: 100%; max-width: 420px; margin: 6px 0 15px; }
        table { width: 100%; border-collapse: collapse; margin: 15px 0; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; }
        .ficha-extra { font-size: 0.88rem; color: #444; margin-top: 5px; line-height: 1.5; }
        .badge-med { background: #fef3c7; color: #92400e; padding: 2px 8px; border-radius: 5px; font-weight: 600; display: inline-block; margin-top: 3px; }
        .btn-primario { padding: 10px 20px; background: #2a9d8f; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; }
        .alerta-ok { background: #d4edda; color: #155724; padding: 12px; border-radius: 6px; margin-bottom: 15px; font-weight: bold; }
    </style>
</head>
<body>
<div class="contenedor">
    <div class="header">
        <h2>🎪 Panel de Profesores</h2>
        <div>
            <?php if ($es_admin): ?>
                <a href="panel_admin.php" style="color:#fff; margin-right:15px; font-weight:bold;">← Volver a Admin</a>
            <?php endif; ?>
            <a href="logout.php" class="btn-salir">Cerrar sesión</a>
        </div>
    </div>

    <div class="card">
        <h3>📋 Mis Talleres y Asistencia (<?php echo date('d/m/Y'); ?>)</h3>
        <?php if ($mensaje_asistencia): ?><div class="alerta-ok"><?php echo $mensaje_asistencia; ?></div><?php endif; ?>

        <form method="GET" action="panel_profesor.php">
            <label><strong>Seleccionar mi taller:</strong></label><br>
            <select name="taller" onchange="this.form.submit()">
                <option value="0">-- Elegí tu taller --</option>
                <?php if ($talleres): while ($t = $talleres->fetch_assoc()): ?>
                    <option value="<?php echo $t['id_taller']; ?>" <?php echo ($taller_seleccionado == $t['id_taller']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($t['nombre'] . ($t['dias_horarios'] ? " ({$t['dias_horarios']})" : "")); ?>
                    </option>
                <?php endwhile; endif; ?>
            </select>
        </form>

        <?php if ($taller_seleccionado > 0): ?>
            <?php
            $alumnos = $conn->query("SELECT p.* FROM personas p 
                                     INNER JOIN inscripciones_talleres i ON p.id_persona = i.id_alumno 
                                     WHERE i.id_taller = $taller_seleccionado AND i.estado = 'Activo'
                                     ORDER BY p.apellido ASC");
            ?>
            <?php if ($alumnos && $alumnos->num_rows > 0): ?>
                <form method="POST" action="panel_profesor.php?taller=<?php echo $taller_seleccionado; ?>">
                    <input type="hidden" name="id_taller" value="<?php echo $taller_seleccionado; ?>">
                    <table>
                        <thead>
                            <tr>
                                <th>Alumno/a · Emergencia y Obra Social</th>
                                <th style="text-align:center;">Presente</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($al = $alumnos->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($al['nombre'] . ' ' . $al['apellido']); ?></strong>
                                        <?php if ($al['es_socio']): ?><span style="background:#dbeafe; color:#1e40af; padding:2px 6px; border-radius:4px; font-size:0.78rem; margin-left:6px;">SOCIO</span><?php endif; ?>
                                        <div class="ficha-extra">
                                            🚨 <strong>Emergencia:</strong> <?php echo htmlspecialchars($al['contacto_emergencia'] ?: 'Sin registrar'); ?><br>
                                            📞 <strong>Tel:</strong> <?php echo htmlspecialchars($al['telefono'] ?: '-'); ?>
                                            <?php if (!empty($al['telefono'])): ?>
                                                <a href="https://wa.me/549<?php echo preg_replace('/[^0-9]/', '', $al['telefono']); ?>" target="_blank" style="color:#2a9d8f; font-weight:bold; text-decoration:none; margin-left:6px;">[WhatsApp ↗]</a>
                                            <?php endif; ?><br>
                                            <span class="badge-med">🏥 Obra Social: <?php echo htmlspecialchars($al['obra_social'] ?: 'No informada'); ?></span>
                                        </div>
                                    </td>
                                    <td style="text-align:center;">
                                        <input type="checkbox" name="presentes[]" value="<?php echo $al['id_persona']; ?>" checked style="transform:scale(1.4);">
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                    <button type="submit" name="guardar_asistencia" class="btn-primario">Guardar Asistencia</button>
                </form>
            <?php else: ?>
                <p>No hay alumnos inscriptos en este taller todavía.</p>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
</body>
</html>