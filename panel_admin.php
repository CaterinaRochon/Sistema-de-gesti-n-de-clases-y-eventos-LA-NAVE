<?php
session_start();
require 'conexion.php';
mysqli_report(MYSQLI_REPORT_OFF);

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$tab = $_GET['tab'] ?? 'personas';
$msg = "";
$err = "";

// ==========================================================
// 1. ABM PERSONAS (Alumnos, Profesores, Socios)
// ==========================================================
$persona_ed = null;
if (isset($_GET['del_persona'])) {
    $id = intval($_GET['del_persona']);
    if ($conn->query("DELETE FROM personas WHERE id_persona = $id")) {
        $msg = "🗑️ Persona eliminada correctamente.";
    } else {
        $err = "No se puede eliminar esta persona porque tiene inscripciones, entradas o pagos registrados.";
    }
}
if (isset($_GET['ed_persona'])) {
    $id = intval($_GET['ed_persona']);
    $r = $conn->query("SELECT * FROM personas WHERE id_persona = $id");
    if ($r && $r->num_rows > 0) $persona_ed = $r->fetch_assoc();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_persona'])) {
    $nombre   = $conn->real_escape_string(trim($_POST['nombre']));
    $apellido = $conn->real_escape_string(trim($_POST['apellido']));
    $dni_raw  = preg_replace('/[^0-9]/', '', $_POST['dni'] ?? '');
    $dni_sql  = ($dni_raw !== '') ? "'$dni_raw'" : "NULL";
    $email    = $conn->real_escape_string(trim($_POST['email']));
    $tel      = $conn->real_escape_string(trim($_POST['telefono']));
    $emerg    = $conn->real_escape_string(trim($_POST['contacto_emergencia']));
    $obra     = $conn->real_escape_string(trim($_POST['obra_social']));
    $socio    = isset($_POST['es_socio']) ? 1 : 0;

    if (!empty($_POST['id_persona'])) {
        $id = intval($_POST['id_persona']);
        $sql = "UPDATE personas SET nombre='$nombre', apellido='$apellido', dni=$dni_sql, email='$email', 
                telefono='$tel', contacto_emergencia='$emerg', obra_social='$obra', es_socio=$socio WHERE id_persona=$id";
        if ($conn->query($sql)) { $msg = "✅ Datos actualizados."; $persona_ed = null; }
        else { $err = "No se pudo actualizar. Verificá que el DNI no esté duplicado."; }
    } else {
        $sql = "INSERT INTO personas (nombre, apellido, dni, email, telefono, contacto_emergencia, obra_social, es_socio) 
                VALUES ('$nombre', '$apellido', $dni_sql, '$email', '$tel', '$emerg', '$obra', $socio)";
        if ($conn->query($sql)) { $msg = "✅ Persona registrada con éxito."; }
        else { $err = "No se pudo registrar. Verificá que el DNI no esté duplicado."; }
    }
}

// ==========================================================
// 2. ABM USUARIOS DEL SISTEMA (CON CONTRASEÑA ENCRIPTADA)
// ==========================================================
$usuario_ed = null;
if (isset($_GET['del_usuario'])) {
    $id = intval($_GET['del_usuario']);
    if ($conn->query("DELETE FROM usuarios WHERE id_usuario = $id")) $msg = "🗑️ Usuario eliminado.";
    else $err = "No se pudo eliminar el usuario.";
}
if (isset($_GET['ed_usuario'])) {
    $id = intval($_GET['ed_usuario']);
    $r = $conn->query("SELECT * FROM usuarios WHERE id_usuario = $id");
    if ($r && $r->num_rows > 0) $usuario_ed = $r->fetch_assoc();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_usuario'])) {
    $id_pers  = intval($_POST['id_persona']) ?: "NULL";
    $email    = $conn->real_escape_string(trim($_POST['email']));
    $pass_raw = trim($_POST['password'] ?? '');
    $rol      = $conn->real_escape_string($_POST['rol']);
    $activo   = isset($_POST['activo']) ? 1 : 0;

    if (!empty($_POST['id_usuario'])) {
        $id = intval($_POST['id_usuario']);
        if ($pass_raw !== '') {
            $pass_hash = $conn->real_escape_string(password_hash($pass_raw, PASSWORD_DEFAULT));
            $sql = "UPDATE usuarios SET id_persona=$id_pers, email='$email', password='$pass_hash', rol='$rol', activo=$activo WHERE id_usuario=$id";
        } else {
            $sql = "UPDATE usuarios SET id_persona=$id_pers, email='$email', rol='$rol', activo=$activo WHERE id_usuario=$id";
        }
        if ($conn->query($sql)) { $msg = "✅ Usuario actualizado."; $usuario_ed = null; }
        else $err = "El correo ya pertenece a otro usuario.";
    } else {
        if ($pass_raw === '') {
            $err = "Debés ingresar una contraseña para el nuevo usuario.";
        } else {
            $pass_hash = $conn->real_escape_string(password_hash($pass_raw, PASSWORD_DEFAULT));
            $sql = "INSERT INTO usuarios (id_persona, email, password, rol, activo) VALUES ($id_pers, '$email', '$pass_hash', '$rol', $activo)";
            if ($conn->query($sql)) $msg = "✅ Usuario creado.";
            else $err = "El correo ya está registrado.";
        }
    }
}

// ==========================================================
// 3. ABM TALLERES
// ==========================================================
$taller_ed = null;
if (isset($_GET['del_taller'])) {
    $id = intval($_GET['del_taller']);
    if ($conn->query("DELETE FROM talleres WHERE id_taller = $id")) $msg = "🗑️ Taller eliminado.";
    else $err = "No se puede eliminar un taller con alumnos, asistencias o pagos asociados.";
}
if (isset($_GET['ed_taller'])) {
    $id = intval($_GET['ed_taller']);
    $r = $conn->query("SELECT * FROM talleres WHERE id_taller = $id");
    if ($r && $r->num_rows > 0) $taller_ed = $r->fetch_assoc();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_taller'])) {
    $nombre  = $conn->real_escape_string(trim($_POST['nombre']));
    $desc    = $conn->real_escape_string(trim($_POST['descripcion']));
    $id_prof = intval($_POST['id_profesor']);
    $dias    = $conn->real_escape_string(trim($_POST['dias_horarios']));
    $cupo    = intval($_POST['cupo_maximo']);
    $costo   = floatval($_POST['costo_mensual']);
    $estado  = $conn->real_escape_string($_POST['estado']);

    if (!empty($_POST['id_taller'])) {
        $id = intval($_POST['id_taller']);
        $sql = "UPDATE talleres SET nombre='$nombre', descripcion='$desc', id_profesor=$id_prof, dias_horarios='$dias', cupo_maximo=$cupo, costo_mensual=$costo, estado='$estado' WHERE id_taller=$id";
        if ($conn->query($sql)) { $msg = "✅ Taller actualizado."; $taller_ed = null; }
    } else {
        $sql = "INSERT INTO talleres (nombre, descripcion, id_profesor, dias_horarios, cupo_maximo, costo_mensual, estado) VALUES ('$nombre', '$desc', $id_prof, '$dias', $cupo, $costo, '$estado')";
        if ($conn->query($sql)) $msg = "✅ Taller creado.";
    }
}

// ==========================================================
// 4. ABM EVENTOS + PARTICIPACIONES EN EVENTOS
// ==========================================================
$evento_ed = null;
if (isset($_GET['del_evento'])) {
    $id = intval($_GET['del_evento']);
    if ($conn->query("DELETE FROM eventos WHERE id_evento = $id")) $msg = "🗑️ Evento eliminado.";
    else $err = "No se puede eliminar un evento con entradas emitidas.";
}
if (isset($_GET['ed_evento'])) {
    $id = intval($_GET['ed_evento']);
    $r = $conn->query("SELECT * FROM eventos WHERE id_evento = $id");
    if ($r && $r->num_rows > 0) $evento_ed = $r->fetch_assoc();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_evento'])) {
    $nombre  = $conn->real_escape_string(trim($_POST['nombre']));
    $desc    = $conn->real_escape_string(trim($_POST['descripcion']));
    $id_prof = intval($_POST['id_profesor']) ?: "NULL";
    $ubic    = $conn->real_escape_string(trim($_POST['ubicacion']));
    $fh      = $conn->real_escape_string($_POST['fecha_hora']);
    $cap     = intval($_POST['capacidad_maxima']);
    $precio  = floatval($_POST['precio']);
    $tipo_e  = $conn->real_escape_string($_POST['tipo_entrada']);

    if (!empty($_POST['id_evento'])) {
        $id = intval($_POST['id_evento']);
        $sql = "UPDATE eventos SET nombre='$nombre', descripcion='$desc', id_profesor=$id_prof, ubicacion='$ubic', fecha_hora='$fh', capacidad_maxima=$cap, precio=$precio, tipo_entrada='$tipo_e' WHERE id_evento=$id";
        if ($conn->query($sql)) { $msg = "✅ Evento actualizado."; $evento_ed = null; }
    } else {
        $sql = "INSERT INTO eventos (nombre, descripcion, id_profesor, ubicacion, fecha_hora, capacidad_maxima, precio, tipo_entrada) VALUES ('$nombre', '$desc', $id_prof, '$ubic', '$fh', $cap, $precio, '$tipo_e')";
        if ($conn->query($sql)) $msg = "✅ Evento publicado.";
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_participacion'])) {
    $id_ev = intval($_POST['id_evento']);
    $id_pe = intval($_POST['id_persona']);
    $rol_e = $conn->real_escape_string(trim($_POST['rol_escena']));
    if ($conn->query("INSERT INTO participaciones_eventos (id_evento, id_persona, rol_escena) VALUES ($id_ev, $id_pe, '$rol_e')")) {
        $msg = "✅ Participación en evento registrada.";
    }
}

// ==========================================================
// 5. EQUIPAMIENTO, USO DE HORAS Y MANTENIMIENTOS
// ==========================================================
$equipo_ed = null;
if (isset($_GET['del_equipo'])) {
    $id = intval($_GET['del_equipo']);
    if ($conn->query("DELETE FROM equipamiento WHERE id_equipo = $id")) $msg = "🗑️ Elemento eliminado.";
    else $err = "No se puede eliminar porque tiene registros de uso o mantenimiento.";
}
if (isset($_GET['ed_equipo'])) {
    $id = intval($_GET['ed_equipo']);
    $r = $conn->query("SELECT * FROM equipamiento WHERE id_equipo = $id");
    if ($r && $r->num_rows > 0) $equipo_ed = $r->fetch_assoc();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_equipo'])) {
    $nombre = $conn->real_escape_string(trim($_POST['nombre']));
    $cat    = $conn->real_escape_string(trim($_POST['categoria']));
    $fadq   = $conn->real_escape_string($_POST['fecha_adquisicion']);
    $vida   = intval($_POST['vida_util_horas']);
    $estado = $conn->real_escape_string($_POST['estado']);

    if (!empty($_POST['id_equipo'])) {
        $id = intval($_POST['id_equipo']);
        $conn->query("UPDATE equipamiento SET nombre='$nombre', categoria='$cat', fecha_adquisicion='$fadq', vida_util_horas=$vida, estado='$estado' WHERE id_equipo=$id");
        $msg = "✅ Equipamiento actualizado."; $equipo_ed = null;
    } else {
        $conn->query("INSERT INTO equipamiento (nombre, categoria, fecha_adquisicion, vida_util_horas, estado) VALUES ('$nombre', '$cat', '$fadq', $vida, '$estado')");
        $msg = "✅ Equipamiento registrado.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_uso'])) {
    $id_eq  = intval($_POST['id_equipo']);
    $id_tal = intval($_POST['id_taller']) ?: "NULL";
    $id_ev  = intval($_POST['id_evento']) ?: "NULL";
    $fecha  = $conn->real_escape_string($_POST['fecha']);
    $horas  = floatval($_POST['horas_usadas']);

    if ($horas > 0 && $conn->query("INSERT INTO uso_equipamiento (id_equipo, id_taller, id_evento, fecha, horas_usadas) VALUES ($id_eq, $id_tal, $id_ev, '$fecha', $horas)")) {
        $conn->query("UPDATE equipamiento SET horas_uso_acumuladas = horas_uso_acumuladas + $horas WHERE id_equipo = $id_eq");
        $conn->query("UPDATE equipamiento SET estado = 'Requiere Revision' WHERE id_equipo = $id_eq AND horas_uso_acumuladas >= (vida_util_horas * 0.85) AND estado = 'Optimo'");
        $msg = "✅ Uso registrado (+{$horas} hs sumadas al desgaste acumulado).";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_mant'])) {
    $id_eq  = intval($_POST['id_equipo']);
    $f_rev  = $conn->real_escape_string($_POST['fecha_revision']);
    $f_prox = $conn->real_escape_string($_POST['proxima_revision']);
    $desc   = $conn->real_escape_string(trim($_POST['descripcion']));
    $est_m  = $conn->real_escape_string($_POST['estado']);

    if ($conn->query("INSERT INTO mantenimientos (id_equipo, fecha_revision, proxima_revision, descripcion, estado) VALUES ($id_eq, '$f_rev', '$f_prox', '$desc', '$est_m')")) {
        if ($est_m === 'Realizado') {
            $conn->query("UPDATE equipamiento SET estado = 'Optimo' WHERE id_equipo = $id_eq");
        }
        $msg = "✅ Revisión de mantenimiento registrada.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Administración - La Nave Circo</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f6f9; margin: 0; padding: 20px; color: #333; }
        .contenedor { max-width: 1050px; margin: 0 auto; }
        .topbar { display: flex; justify-content: space-between; align-items: center; background: #1d3557; color: #fff; padding: 15px 25px; border-radius: 12px; margin-bottom: 18px; flex-wrap: wrap; gap: 10px; }
        .tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 20px; }
        .tabs a { padding: 10px 16px; background: #fff; color: #1d3557; text-decoration: none; border-radius: 8px; font-weight: 600; border: 1px solid #cbd5e1; }
        .tabs a.active { background: #2a9d8f; color: #fff; border-color: #2a9d8f; }
        .card { background: #fff; padding: 22px; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.06); margin-bottom: 22px; }
        .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; }
        label { font-weight: 600; font-size: 0.9rem; display: block; margin-bottom: 4px; }
        input[type="text"], input[type="password"], input[type="email"], input[type="number"], input[type="date"], input[type="datetime-local"], select, textarea {
            width: 100%; padding: 9px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; margin-bottom: 10px;
        }
        .btn { padding: 10px 18px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold; text-decoration: none; display: inline-block; }
        .btn-ok { background: #2a9d8f; color: #fff; }
        .btn-ed { background: #f4a261; color: #fff; padding: 5px 10px; font-size: 0.85rem; }
        .btn-del { background: #e63946; color: #fff; padding: 5px 10px; font-size: 0.85rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 0.92rem; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #eee; }
        th { background: #f8f9fa; }
        .ok { background: #d4edda; color: #155724; padding: 12px; border-radius: 8px; margin-bottom: 15px; font-weight: bold; }
        .err { background: #f8d7da; color: #721c24; padding: 12px; border-radius: 8px; margin-bottom: 15px; font-weight: bold; }
    </style>
</head>
<body>
<div class="contenedor">
    <div class="topbar">
        <h2 style="margin:0;">🎪 Administración General — La Nave</h2>
        <div style="display:flex; gap:12px; align-items:center;">
            <a href="cuotas_reportes.php" style="background:#f4a261; color:#fff; padding:8px 14px; border-radius:6px; text-decoration:none; font-weight:bold;">💰 Cuotas y Reportes</a>
            <a href="panel_profesor.php" style="color:#fff; text-decoration:none;">Vista Profe</a>
            <a href="panel_boletero.php" style="color:#fff; text-decoration:none;">Vista Boletería</a>
            <a href="index.html" style="color:#fff; text-decoration:none;">Web Pública</a>
            <a href="logout.php" style="background:#e63946; color:#fff; padding:8px 14px; border-radius:6px; text-decoration:none; font-weight:bold;">Salir</a>
        </div>
    </div>

    <div class="tabs">
        <a href="?tab=personas" class="<?php echo $tab==='personas'?'active':''; ?>">👥 Alumnos / Profesores / Socios</a>
        <a href="?tab=usuarios" class="<?php echo $tab==='usuarios'?'active':''; ?>">🔐 Usuarios y Roles</a>
        <a href="?tab=talleres" class="<?php echo $tab==='talleres'?'active':''; ?>">🎪 Talleres</a>
        <a href="?tab=eventos" class="<?php echo $tab==='eventos'?'active':''; ?>">🎭 Eventos y Participaciones</a>
        <a href="?tab=equipamiento" class="<?php echo $tab==='equipamiento'?'active':''; ?>">🪢 Equipamiento, Uso y Mantenimiento</a>
    </div>

    <?php if ($msg): ?><div class="ok"><?php echo $msg; ?></div><?php endif; ?>
    <?php if ($err): ?><div class="err"><?php echo $err; ?></div><?php endif; ?>

    <!-- ========================================================== -->
    <!-- PESTAÑA 1: ABM PERSONAS (ALUMNOS, PROFESORES, SOCIOS)      -->
    <!-- ========================================================== -->
    <?php if ($tab === 'personas'): ?>
        <div class="card">
            <h3><?php echo $persona_ed ? "✏️ Editar Persona" : "➕ Alta de Alumno / Profesor / Socio"; ?></h3>
            <form method="POST" action="?tab=personas">
                <input type="hidden" name="id_persona" value="<?php echo $persona_ed['id_persona'] ?? ''; ?>">
                <div class="grid-2">
                    <div><label>Nombre *</label><input type="text" name="nombre" required value="<?php echo htmlspecialchars($persona_ed['nombre'] ?? ''); ?>"></div>
                    <div><label>Apellido *</label><input type="text" name="apellido" required value="<?php echo htmlspecialchars($persona_ed['apellido'] ?? ''); ?>"></div>
                    <div><label>DNI</label><input type="text" name="dni" value="<?php echo htmlspecialchars($persona_ed['dni'] ?? ''); ?>"></div>
                    <div><label>Email *</label><input type="email" name="email" required value="<?php echo htmlspecialchars($persona_ed['email'] ?? ''); ?>"></div>
                    <div><label>Teléfono</label><input type="text" name="telefono" value="<?php echo htmlspecialchars($persona_ed['telefono'] ?? ''); ?>"></div>
                    <div><label>Contacto de Emergencia *</label><input type="text" name="contacto_emergencia" value="<?php echo htmlspecialchars($persona_ed['contacto_emergencia'] ?? ''); ?>" placeholder="Nombre y teléfono"></div>
                    <div><label>Obra Social / Cobertura *</label><input type="text" name="obra_social" value="<?php echo htmlspecialchars($persona_ed['obra_social'] ?? ''); ?>"></div>
                    <div style="padding-top:24px;">
                        <label><input type="checkbox" name="es_socio" <?php echo !empty($persona_ed['es_socio']) ? 'checked' : ''; ?>> Es Socio/a Activo de La Nave</label>
                    </div>
                </div>
                <button type="submit" name="save_persona" class="btn btn-ok"><?php echo $persona_ed ? "Guardar Cambios" : "Registrar Persona"; ?></button>
                <?php if ($persona_ed): ?><a href="?tab=personas" class="btn" style="background:#ccc; color:#333;">Cancelar</a><?php endif; ?>
            </form>
        </div>

        <div class="card">
            <h3>📋 Padrón de Alumnos, Profesores y Socios</h3>
            <table>
                <thead><tr><th>Nombre</th><th>DNI</th><th>Socio</th><th>Contacto Emergencia</th><th>Obra Social</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php $res = $conn->query("SELECT * FROM personas ORDER BY id_persona DESC");
                    while ($p = $res->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($p['nombre'].' '.$p['apellido']); ?></strong><br><small><?php echo htmlspecialchars($p['email']); ?></small></td>
                        <td><?php echo htmlspecialchars($p['dni'] ?: '-'); ?></td>
                        <td><?php echo $p['es_socio'] ? '✅ Sí (Desc. 20%)' : 'No'; ?></td>
                        <td><?php echo htmlspecialchars($p['contacto_emergencia'] ?: '-'); ?></td>
                        <td><?php echo htmlspecialchars($p['obra_social'] ?: '-'); ?></td>
                        <td>
                            <a href="?tab=personas&ed_persona=<?php echo $p['id_persona']; ?>" class="btn btn-ed">Editar</a>
                            <a href="?tab=personas&del_persona=<?php echo $p['id_persona']; ?>" class="btn btn-del" onclick="return confirm('¿Eliminar persona?');">Borrar</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    <!-- ========================================================== -->
    <!-- PESTAÑA 2: ABM USUARIOS                                    -->
    <!-- ========================================================== -->
    <?php elseif ($tab === 'usuarios'): ?>
        <div class="card">
            <h3><?php echo $usuario_ed ? "✏️ Editar Usuario" : "➕ Alta de Usuario del Sistema"; ?></h3>
            <form method="POST" action="?tab=usuarios">
                <input type="hidden" name="id_usuario" value="<?php echo $usuario_ed['id_usuario'] ?? ''; ?>">
                <div class="grid-2">
                    <div>
                        <label>Persona vinculada</label>
                        <select name="id_persona">
                            <option value="">-- Sin vincular --</option>
                            <?php $ps = $conn->query("SELECT id_persona, nombre, apellido FROM personas ORDER BY nombre");
                            while ($pr = $ps->fetch_assoc()): ?>
                                <option value="<?php echo $pr['id_persona']; ?>" <?php echo (($usuario_ed['id_persona'] ?? 0) == $pr['id_persona']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($pr['nombre'].' '.$pr['apellido']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div><label>Email de acceso *</label><input type="email" name="email" required value="<?php echo htmlspecialchars($usuario_ed['email'] ?? ''); ?>"></div>
                    <div>
                        <label><?php echo $usuario_ed ? "Nueva Contraseña (dejar vacía para mantener)" : "Contraseña *"; ?></label>
                        <input type="password" name="password" <?php echo $usuario_ed ? '' : 'required'; ?> placeholder="<?php echo $usuario_ed ? '••••••••' : 'Ingresá una contraseña'; ?>">
                    </div>
                    <div>
                        <label>Rol *</label>
                        <select name="rol">
                            <option value="admin" <?php echo (($usuario_ed['rol']??'')==='admin')?'selected':''; ?>>Administrador</option>
                            <option value="profesor" <?php echo (($usuario_ed['rol']??'')==='profesor')?'selected':''; ?>>Profesor</option>
                            <option value="boletero" <?php echo (($usuario_ed['rol']??'')==='boletero')?'selected':''; ?>>Boletero</option>
                        </select>
                    </div>
                </div>
                <label><input type="checkbox" name="activo" <?php echo (!isset($usuario_ed) || $usuario_ed['activo']) ? 'checked' : ''; ?>> Usuario Activo</label><br><br>
                <button type="submit" name="save_usuario" class="btn btn-ok">Guardar Usuario</button>
                <?php if ($usuario_ed): ?><a href="?tab=usuarios" class="btn" style="background:#ccc; color:#333;">Cancelar</a><?php endif; ?>
            </form>
        </div>
        <div class="card">
            <h3>🔐 Usuarios Registrados</h3>
            <table>
                <thead><tr><th>Email</th><th>Persona</th><th>Rol</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php $us = $conn->query("SELECT u.*, p.nombre, p.apellido FROM usuarios u LEFT JOIN personas p ON u.id_persona = p.id_persona");
                    while ($u = $us->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($u['email']); ?></strong></td>
                        <td><?php echo htmlspecialchars(($u['nombre']??'').' '.($u['apellido']??'')); ?></td>
                        <td><?php echo strtoupper($u['rol']); ?></td>
                        <td><?php echo $u['activo'] ? 'Activo' : 'Inactivo'; ?></td>
                        <td>
                            <a href="?tab=usuarios&ed_usuario=<?php echo $u['id_usuario']; ?>" class="btn btn-ed">Editar</a>
                            <a href="?tab=usuarios&del_usuario=<?php echo $u['id_usuario']; ?>" class="btn btn-del" onclick="return confirm('¿Eliminar usuario?');">Borrar</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    <!-- ========================================================== -->
    <!-- PESTAÑA 3: ABM TALLERES                                    -->
    <!-- ========================================================== -->
    <?php elseif ($tab === 'talleres'): ?>
        <div class="card">
            <h3><?php echo $taller_ed ? "✏️ Editar Taller" : "➕ Alta de Taller"; ?></h3>
            <form method="POST" action="?tab=talleres">
                <input type="hidden" name="id_taller" value="<?php echo $taller_ed['id_taller'] ?? ''; ?>">
                <div class="grid-2">
                    <div><label>Nombre *</label><input type="text" name="nombre" required value="<?php echo htmlspecialchars($taller_ed['nombre'] ?? ''); ?>"></div>
                    <div>
                        <label>Profesor a cargo *</label>
                        <select name="id_profesor" required>
                            <?php $ps = $conn->query("SELECT id_persona, nombre, apellido FROM personas ORDER BY nombre");
                            while ($pr = $ps->fetch_assoc()): ?>
                                <option value="<?php echo $pr['id_persona']; ?>" <?php echo (($taller_ed['id_profesor'] ?? 0) == $pr['id_persona']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($pr['nombre'].' '.$pr['apellido']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div><label>Días y Horarios</label><input type="text" name="dias_horarios" value="<?php echo htmlspecialchars($taller_ed['dias_horarios'] ?? ''); ?>" placeholder="Ej: Martes 18:00 hs"></div>
                    <div><label>Cupo Máximo *</label><input type="number" name="cupo_maximo" required value="<?php echo $taller_ed['cupo_maximo'] ?? 20; ?>"></div>
                    <div><label>Cuota Mensual ($) *</label><input type="number" step="0.01" name="costo_mensual" required value="<?php echo $taller_ed['costo_mensual'] ?? 0; ?>"></div>
                    <div>
                        <label>Estado</label>
                        <select name="estado">
                            <option value="Activo" <?php echo (($taller_ed['estado']??'')==='Activo')?'selected':''; ?>>Activo</option>
                            <option value="Inactivo" <?php echo (($taller_ed['estado']??'')==='Inactivo')?'selected':''; ?>>Inactivo</option>
                        </select>
                    </div>
                </div>
                <label>Descripción</label><textarea name="descripcion" rows="2"><?php echo htmlspecialchars($taller_ed['descripcion'] ?? ''); ?></textarea>
                <button type="submit" name="save_taller" class="btn btn-ok">Guardar Taller</button>
            </form>
        </div>
        <div class="card">
            <h3>🎪 Talleres</h3>
            <table>
                <thead><tr><th>Taller</th><th>Profesor</th><th>Horario</th><th>Cupo</th><th>Cuota</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php $ts = $conn->query("SELECT t.*, p.nombre AS pn, p.apellido AS pa FROM talleres t LEFT JOIN personas p ON t.id_profesor = p.id_persona");
                    while ($t = $ts->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($t['nombre']); ?></strong></td>
                        <td><?php echo htmlspecialchars(($t['pn']??'').' '.($t['pa']??'')); ?></td>
                        <td><?php echo htmlspecialchars($t['dias_horarios'] ?? '-'); ?></td>
                        <td><?php echo $t['cupo_maximo']; ?></td>
                        <td>$<?php echo number_format($t['costo_mensual'], 0, ',', '.'); ?></td>
                        <td>
                            <a href="?tab=talleres&ed_taller=<?php echo $t['id_taller']; ?>" class="btn btn-ed">Editar</a>
                            <a href="?tab=talleres&del_taller=<?php echo $t['id_taller']; ?>" class="btn btn-del" onclick="return confirm('¿Eliminar taller?');">Borrar</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    <!-- ========================================================== -->
    <!-- PESTAÑA 4: ABM EVENTOS + PARTICIPACIONES                   -->
    <!-- ========================================================== -->
    <?php elseif ($tab === 'eventos'): ?>
        <div class="card">
            <h3><?php echo $evento_ed ? "✏️ Editar Evento" : "➕ Alta de Evento / Función"; ?></h3>
            <form method="POST" action="?tab=eventos">
                <input type="hidden" name="id_evento" value="<?php echo $evento_ed['id_evento'] ?? ''; ?>">
                <div class="grid-2">
                    <div><label>Nombre del Evento *</label><input type="text" name="nombre" required value="<?php echo htmlspecialchars($evento_ed['nombre'] ?? ''); ?>"></div>
                    <div>
                        <label>Profesor que Dirige</label>
                        <select name="id_profesor">
                            <option value="">-- Seleccionar --</option>
                            <?php $ps = $conn->query("SELECT id_persona, nombre, apellido FROM personas ORDER BY nombre");
                            while ($pr = $ps->fetch_assoc()): ?>
                                <option value="<?php echo $pr['id_persona']; ?>" <?php echo (($evento_ed['id_profesor'] ?? 0) == $pr['id_persona']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($pr['nombre'].' '.$pr['apellido']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div><label>Ubicación *</label><input type="text" name="ubicacion" required value="<?php echo htmlspecialchars($evento_ed['ubicacion'] ?? 'Galpón Principal La Nave'); ?>"></div>
                    <div><label>Fecha y Hora *</label><input type="datetime-local" name="fecha_hora" required value="<?php echo isset($evento_ed['fecha_hora']) ? date('Y-m-d\TH:i', strtotime($evento_ed['fecha_hora'])) : ''; ?>"></div>
                    <div><label>Capacidad Máxima *</label><input type="number" name="capacidad_maxima" required value="<?php echo $evento_ed['capacidad_maxima'] ?? 100; ?>"></div>
                    <div>
                        <label>Tipo de Entrada</label>
                        <select name="tipo_entrada">
                            <option value="Fija" <?php echo (($evento_ed['tipo_entrada']??'')==='Fija')?'selected':''; ?>>Fija</option>
                            <option value="Bono contribucion" <?php echo (($evento_ed['tipo_entrada']??'')==='Bono contribucion')?'selected':''; ?>>Bono contribución</option>
                            <option value="A la gorra digital" <?php echo (($evento_ed['tipo_entrada']??'')==='A la gorra digital')?'selected':''; ?>>A la gorra digital</option>
                        </select>
                    </div>
                    <div><label>Precio Sugerido / Fijo ($)</label><input type="number" step="0.01" name="precio" value="<?php echo $evento_ed['precio'] ?? 0; ?>"></div>
                </div>
                <label>Descripción</label><textarea name="descripcion" rows="2"><?php echo htmlspecialchars($evento_ed['descripcion'] ?? ''); ?></textarea>
                <button type="submit" name="save_evento" class="btn btn-ok">Guardar Evento</button>
            </form>
        </div>

        <div class="card">
            <h3>🎭 Asignar Participación de Artistas/Alumnos en Eventos</h3>
            <form method="POST" action="?tab=eventos" class="grid-2">
                <div>
                    <label>Evento</label>
                    <select name="id_evento" required>
                        <?php $evs = $conn->query("SELECT id_evento, nombre FROM eventos ORDER BY fecha_hora DESC");
                        while ($e = $evs->fetch_assoc()): ?><option value="<?php echo $e['id_evento']; ?>"><?php echo htmlspecialchars($e['nombre']); ?></option><?php endwhile; ?>
                    </select>
                </div>
                <div>
                    <label>Artista / Alumno</label>
                    <select name="id_persona" required>
                        <?php $ps = $conn->query("SELECT id_persona, nombre, apellido FROM personas ORDER BY nombre");
                        while ($pr = $ps->fetch_assoc()): ?><option value="<?php echo $pr['id_persona']; ?>"><?php echo htmlspecialchars($pr['nombre'].' '.$pr['apellido']); ?></option><?php endwhile; ?>
                    </select>
                </div>
                <div><label>Rol en escena</label><input type="text" name="rol_escena" required placeholder="Ej: Acróbata en telas"></div>
                <div style="padding-top:22px;"><button type="submit" name="save_participacion" class="btn btn-ok">Agregar Participación</button></div>
            </form>
        </div>

        <div class="card">
            <h3>📅 Listado de Eventos</h3>
            <table>
                <thead><tr><th>Evento</th><th>Dirige</th><th>Ubicación / Fecha</th><th>Capacidad</th><th>Entrada</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php $evs = $conn->query("SELECT e.*, p.nombre AS pn, p.apellido AS pa FROM eventos e LEFT JOIN personas p ON e.id_profesor = p.id_persona ORDER BY e.fecha_hora DESC");
                    while ($e = $evs->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($e['nombre']); ?></strong></td>
                        <td><?php echo htmlspecialchars(($e['pn']??'').' '.($e['pa']??'')); ?></td>
                        <td><?php echo htmlspecialchars($e['ubicacion']); ?><br><small><?php echo date('d/m/Y H:i', strtotime($e['fecha_hora'])); ?> hs</small></td>
                        <td><?php echo $e['capacidad_maxima']; ?></td>
                        <td><?php echo htmlspecialchars($e['tipo_entrada']); ?> ($<?php echo number_format($e['precio'],0,',','.'); ?>)</td>
                        <td>
                            <a href="?tab=eventos&ed_evento=<?php echo $e['id_evento']; ?>" class="btn btn-ed">Editar</a>
                            <a href="?tab=eventos&del_evento=<?php echo $e['id_evento']; ?>" class="btn btn-del" onclick="return confirm('¿Eliminar evento?');">Borrar</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    <!-- ========================================================== -->
    <!-- PESTAÑA 5: EQUIPAMIENTO, HORAS DE USO Y MANTENIMIENTOS     -->
    <!-- ========================================================== -->
    <?php elseif ($tab === 'equipamiento'): ?>
        <div class="card">
            <h3><?php echo $equipo_ed ? "✏️ Editar Elemento" : "➕ Alta de Equipamiento de Circo"; ?></h3>
            <form method="POST" action="?tab=equipamiento" class="grid-2">
                <input type="hidden" name="id_equipo" value="<?php echo $equipo_ed['id_equipo'] ?? ''; ?>">
                <div><label>Nombre del elemento *</label><input type="text" name="nombre" required value="<?php echo htmlspecialchars($equipo_ed['nombre'] ?? ''); ?>"></div>
                <div><label>Categoría *</label><input type="text" name="categoria" required value="<?php echo htmlspecialchars($equipo_ed['categoria'] ?? 'Aéreo'); ?>"></div>
                <div><label>Fecha Adquisición *</label><input type="date" name="fecha_adquisicion" required value="<?php echo $equipo_ed['fecha_adquisicion'] ?? date('Y-m-d'); ?>"></div>
                <div><label>Vida Útil (horas) *</label><input type="number" name="vida_util_horas" required value="<?php echo $equipo_ed['vida_util_horas'] ?? 400; ?>"></div>
                <div>
                    <label>Estado</label>
                    <select name="estado">
                        <option value="Optimo" <?php echo (($equipo_ed['estado']??'')==='Optimo')?'selected':''; ?>>Óptimo</option>
                        <option value="Requiere Revision" <?php echo (($equipo_ed['estado']??'')==='Requiere Revision')?'selected':''; ?>>Requiere Revisión</option>
                        <option value="Fuera de Servicio" <?php echo (($equipo_ed['estado']??'')==='Fuera de Servicio')?'selected':''; ?>>Fuera de Servicio</option>
                    </select>
                </div>
                <div style="padding-top:22px;"><button type="submit" name="save_equipo" class="btn btn-ok">Guardar Equipo</button></div>
            </form>
        </div>

        <div class="grid-2">
            <div class="card">
                <h3>⏱️ Registrar Horas de Uso (Clase / Evento)</h3>
                <form method="POST" action="?tab=equipamiento">
                    <label>Equipamiento *</label>
                    <select name="id_equipo" required>
                        <?php $eqs = $conn->query("SELECT id_equipo, nombre FROM equipamiento");
                        while ($eq = $eqs->fetch_assoc()): ?><option value="<?php echo $eq['id_equipo']; ?>"><?php echo htmlspecialchars($eq['nombre']); ?></option><?php endwhile; ?>
                    </select>
                    <label>Taller (opcional)</label>
                    <select name="id_taller">
                        <option value="">-- Ninguno --</option>
                        <?php $ts = $conn->query("SELECT id_taller, nombre FROM talleres");
                        while ($t = $ts->fetch_assoc()): ?><option value="<?php echo $t['id_taller']; ?>"><?php echo htmlspecialchars($t['nombre']); ?></option><?php endwhile; ?>
                    </select>
                    <label>Evento (opcional)</label>
                    <select name="id_evento">
                        <option value="">-- Ninguno --</option>
                        <?php $evs = $conn->query("SELECT id_evento, nombre FROM eventos");
                        while ($e = $evs->fetch_assoc()): ?><option value="<?php echo $e['id_evento']; ?>"><?php echo htmlspecialchars($e['nombre']); ?></option><?php endwhile; ?>
                    </select>
                    <label>Fecha *</label><input type="date" name="fecha" required value="<?php echo date('Y-m-d'); ?>">
                    <label>Horas utilizadas *</label><input type="number" step="0.5" name="horas_usadas" required value="2">
                    <button type="submit" name="save_uso" class="btn btn-ok">Sumar Horas de Uso</button>
                </form>
            </div>

            <div class="card">
                <h3>🛠️ Registrar Mantenimiento / Próxima Revisión</h3>
                <form method="POST" action="?tab=equipamiento">
                    <label>Equipamiento *</label>
                    <select name="id_equipo" required>
                        <?php $eqs = $conn->query("SELECT id_equipo, nombre FROM equipamiento");
                        while ($eq = $eqs->fetch_assoc()): ?><option value="<?php echo $eq['id_equipo']; ?>"><?php echo htmlspecialchars($eq['nombre']); ?></option><?php endwhile; ?>
                    </select>
                    <label>Fecha de Revisión *</label><input type="date" name="fecha_revision" required value="<?php echo date('Y-m-d'); ?>">
                    <label>Próxima Revisión Programada *</label><input type="date" name="proxima_revision" required value="<?php echo date('Y-m-d', strtotime('+60 days')); ?>">
                    <label>Detalle de revisión *</label><input type="text" name="descripcion" required placeholder="Ej: Control de costuras y anclajes">
                    <label>Estado</label>
                    <select name="estado">
                        <option value="Realizado">Realizado (Deja equipo Óptimo)</option>
                        <option value="Pendiente">Pendiente</option>
                        <option value="Urgente">Urgente</option>
                    </select>
                    <button type="submit" name="save_mant" class="btn btn-ok">Guardar Mantenimiento</button>
                </form>
            </div>
        </div>

        <div class="card">
            <h3>🪢 Inventario y Desgaste Acumulado</h3>
            <table>
                <thead><tr><th>Elemento</th><th>Categoría</th><th>Uso Acumulado / Vida Útil</th><th>Estado</th><th>Acciones</th></tr></thead>
                <tbody>
                    <?php $eqs = $conn->query("SELECT * FROM equipamiento");
                    while ($eq = $eqs->fetch_assoc()): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($eq['nombre']); ?></strong></td>
                        <td><?php echo htmlspecialchars($eq['categoria']); ?></td>
                        <td><strong><?php echo $eq['horas_uso_acumuladas']; ?> hs</strong> / <?php echo $eq['vida_util_horas']; ?> hs</td>
                        <td><?php echo htmlspecialchars($eq['estado']); ?></td>
                        <td>
                            <a href="?tab=equipamiento&ed_equipo=<?php echo $eq['id_equipo']; ?>" class="btn btn-ed">Editar</a>
                            <a href="?tab=equipamiento&del_equipo=<?php echo $eq['id_equipo']; ?>" class="btn btn-del" onclick="return confirm('¿Eliminar?');">Borrar</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
</body>
</html>