<?php
// perfil.php — datos del usuario con sesión, para paciente, doctor o recepcionista.
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/auth.php';

$id_usuario = requiereApi();
$rol        = (int)$_SESSION['id_tipo_usuario'];

$st = sqlsrv_query($conn,
    "SELECT nombre, ap_paterno, ap_materno,
            CONVERT(varchar(10), fecha_nacimiento, 23) AS fecha_nacimiento,
            telefono, correo
     FROM usuario WHERE id_usuario = ?", [$id_usuario]);
$u = $st ? sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC) : null;
if (!$u) responderJson(['error' => 'Usuario no encontrado'], 404);

$extra = [];
if ($rol === ROL_PACIENTE) {
    $st = sqlsrv_query($conn, 'SELECT curp FROM paciente WHERE id_usuario = ?', [$id_usuario]);
    if ($st && ($r = sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC))) {
        $extra['CURP'] = $r['curp'];
    }
} elseif ($rol === ROL_DOCTOR) {
    $st = sqlsrv_query($conn,
        "SELECT d.cedula, esp.nombre_especialidad, con.numero_consultorio, con.planta,
                CONVERT(varchar(5), asi.hora_inicio, 108) AS hora_inicio,
                CONVERT(varchar(5), asi.hora_fin, 108) AS hora_fin, asi.dias
         FROM doctor d
         INNER JOIN empleado e ON e.id_empleado = d.id_empleado
         LEFT JOIN doctor_especialidad de ON de.cedula = d.cedula
         LEFT JOIN especialidad esp ON esp.id_especialidad = de.id_especialidad
         LEFT JOIN asignacion_consultorio asi ON asi.cedula = d.cedula
         LEFT JOIN consultorio con ON con.id_consultorio = asi.id_consultorio
         WHERE e.id_usuario = ?", [$id_usuario]);
    if ($st && ($r = sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC))) {
        $extra['Cédula profesional'] = $r['cedula'];
        $extra['Especialidad']       = $r['nombre_especialidad'];
        $extra['Consultorio']        = trim($r['numero_consultorio'] . ' — ' . $r['planta'], ' —');
        $extra['Horario']            = $r['hora_inicio'] ? "{$r['dias']}, {$r['hora_inicio']} a {$r['hora_fin']}" : null;
    }
} elseif ($rol === ROL_RECEPCIONISTA) {
    $st = sqlsrv_query($conn, 'SELECT rfc, estatus FROM empleado WHERE id_usuario = ?', [$id_usuario]);
    if ($st && ($r = sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC))) {
        $extra['RFC']     = $r['rfc'];
        $extra['Estatus'] = $r['estatus'];
    }
}

$titulos = [ROL_PACIENTE => 'Paciente', ROL_DOCTOR => 'Doctor', ROL_RECEPCIONISTA => 'Recepcionista'];
$u['rol']    = $titulos[$rol] ?? '';
$u['inicio'] = paginaInicioRol($rol);
$u['extra']  = array_filter($extra, fn($v) => $v !== null && $v !== '');
responderJson($u);
