<?php
// mainPaciente.php — API de la página del paciente.
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/citas.php';

$action = $_GET['action'] ?? '';

// --- Especialidades (cualquier usuario con sesión) ---
if ($action === 'getEspecialidades') {
    requiereApi();
    responderJson(especialidades($conn));
}

// --- Doctores por especialidad ---
if ($action === 'getDoctores') {
    requiereApi();
    $id_esp = (int)($_GET['id_especialidad'] ?? 0);
    responderJson($id_esp ? doctoresPorEspecialidad($conn, $id_esp) : []);
}

// --- Citas del paciente ---
if ($action === 'getCitas') {
    $id_usuario = requiereApi(ROL_PACIENTE);

    $sql = "SELECT
        p.id_paciente, c.folio, c.id_cita, c.id_estado_cita,
        ud.nombre AS nombre_doctor, ud.ap_paterno AS apellido_doctor,
        c.fecha_cita, ec.estado AS estado_cita,
        esp.nombre_especialidad
    FROM cita c
    INNER JOIN paciente p ON c.id_paciente = p.id_paciente
    INNER JOIN doctor d ON c.cedula = d.cedula
    INNER JOIN empleado e ON d.id_empleado = e.id_empleado
    INNER JOIN usuario ud ON e.id_usuario = ud.id_usuario
    INNER JOIN estado_cita ec ON ec.id_estado_cita = c.id_estado_cita
    INNER JOIN doctor_especialidad de ON de.cedula = d.cedula
    INNER JOIN especialidad esp ON esp.id_especialidad = de.id_especialidad
    WHERE p.id_usuario = ?
    ORDER BY c.fecha_cita DESC";

    $stmt = sqlsrv_query($conn, $sql, [$id_usuario]);
    if ($stmt === false) responderJson(['error' => 'Error al consultar tus citas'], 500);

    $out = [];
    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        if ($row['fecha_cita'] instanceof DateTime) {
            $row['fecha_cita'] = $row['fecha_cita']->format('Y-m-d H:i:s');
        }
        $out[] = $row;
    }
    responderJson($out);
}

// --- Agendar nueva cita ---
if ($action === 'agendarCita' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_usuario = (int)($_SESSION['id_usuario'] ?? 0);
    if (!$id_usuario || (int)($_SESSION['id_tipo_usuario'] ?? 0) !== ROL_PACIENTE) {
        header('Location: ../html/login.html');
        exit;
    }

    $st  = sqlsrv_query($conn, 'SELECT id_paciente FROM paciente WHERE id_usuario = ?', [$id_usuario]);
    $row = $st ? sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC) : null;
    if (!$row) {
        header('Location: ../html/login.html');
        exit;
    }

    $r = agendarCita($conn, (int)$row['id_paciente'],
        trim($_POST['id_medico'] ?? ''), $_POST['fecha_cita'] ?? '', $_POST['hora_cita'] ?? '');

    header('Location: ../html/mainPacientehtml.php?' . ($r['ok'] ? 'success=1' : 'error=' . $r['error']));
    exit;
}

responderJson(['error' => 'Acción no válida'], 404);
