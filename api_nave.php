<?php
header('Content-Type: application/json; charset=utf-8');
require 'conexion.php';
mysqli_report(MYSQLI_REPORT_OFF);

$respuesta = [
    'talleres' => [],
    'eventos'  => []
];

$sql_talleres = "SELECT t.*, p.nombre AS prof_nombre, p.apellido AS prof_apellido 
                 FROM talleres t 
                 LEFT JOIN personas p ON t.id_profesor = p.id_persona
                 WHERE t.estado = 'Activo'";
$res_talleres = $conn->query($sql_talleres);

if ($res_talleres) {
    while ($fila = $res_talleres->fetch_assoc()) {
        $id_t = intval($fila['id_taller']);
        $res_cupo = $conn->query("SELECT COUNT(*) AS total FROM inscripciones_talleres WHERE id_taller = $id_t AND estado = 'Activo'");
        $ocupados = ($res_cupo) ? intval($res_cupo->fetch_assoc()['total']) : 0;
        $fila['cupos_libres'] = max(0, intval($fila['cupo_maximo']) - $ocupados);
        $respuesta['talleres'][] = $fila;
    }
}

$sql_eventos = "SELECT * FROM eventos WHERE fecha_hora >= NOW() ORDER BY fecha_hora ASC";
$res_eventos = $conn->query($sql_eventos);

if ($res_eventos) {
    while ($fila = $res_eventos->fetch_assoc()) {
        $id_e = intval($fila['id_evento']);
        $res_vend = $conn->query("SELECT COALESCE(SUM(cantidad), 0) AS vendidas FROM entradas WHERE id_evento = $id_e AND estado != 'Cancelada'");
        $vendidas = ($res_vend) ? intval($res_vend->fetch_assoc()['vendidas']) : 0;
        $fila['entradas_disponibles'] = max(0, intval($fila['capacidad_maxima']) - $vendidas);
        $respuesta['eventos'][] = $fila;
    }
}

echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
?>