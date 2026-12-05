<?php
// mainDoctor.php — API de la agenda del doctor.
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/citas.php';

$esFormulario = $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancelarCita';

// Sesión de doctor obligatoria
if ($esFormulario && (empty($_SESSION['id_usuario']) || (int)($_SESSION['id_tipo_usuario'] ?? 0) !== ROL_DOCTOR)) {
    header('Location: ../html/login.html');
    exit;
}
$id_usuario = requiereApi(ROL_DOCTOR);

// Cédula del doctor con sesión
$st  = sqlsrv_query($conn,
    'SELECT d.cedula FROM doctor d INNER JOIN empleado e ON e.id_empleado = d.id_empleado WHERE e.id_usuario = ?',
    [$id_usuario]);
$row = $st ? sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC) : null;
if (!$row) responderJson(['error' => 'No se encontró la cédula del doctor'], 404);
$cedula = $row['cedula'];

/** ¿La cita pertenece a este doctor? */
function citaDelDoctor($conn, int $id_cita, string $cedula): bool {
    $st = sqlsrv_query($conn, 'SELECT COUNT(*) AS n FROM cita WHERE id_cita = ? AND cedula = ?', [$id_cita, $cedula]);
    return $st && sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC)['n'] > 0;
}

// --- Solicitar cancelación (la recepcionista la confirma después) ---
if ($esFormulario) {
    $id_cita = (int)($_POST['id_cita'] ?? 0);
    if ($id_cita && citaDelDoctor($conn, $id_cita, $cedula)) {
        sqlsrv_query($conn, 'UPDATE cita SET id_estado_cita = ? WHERE id_cita = ? AND id_estado_cita = ?',
            [CITA_CANCEL_SOLIC, $id_cita, CITA_PAGADA]);
        header('Location: ../html/mainDoctorhtml.php?cancelada=1');
    } else {
        header('Location: ../html/mainDoctorhtml.php?error=1');
    }
    exit;
}

$action = $_GET['action'] ?? '';

// --- Datos de una cita ---
if ($action === 'getInfoCita') {
    $id_cita = (int)($_GET['id_cita'] ?? 0);
    if (!$id_cita || !citaDelDoctor($conn, $id_cita, $cedula)) {
        responderJson(['error' => 'No se encontró la cita'], 404);
    }

    $sql = "SELECT
        CONCAT(u.nombre, ' ', u.ap_paterno, ' ', u.ap_materno) AS nombrePaciente,
        c.id_paciente, c.cedula, c.folio, c.fecha_cita, con.numero_consultorio
        FROM cita c
        LEFT JOIN asignacion_consultorio asi ON asi.cedula = c.cedula
        LEFT JOIN consultorio con ON con.id_consultorio = asi.id_consultorio
        INNER JOIN paciente p ON p.id_paciente = c.id_paciente
        INNER JOIN usuario u ON u.id_usuario = p.id_usuario
        WHERE c.id_cita = ?";
    $st   = sqlsrv_query($conn, $sql, [$id_cita]);
    $cita = $st ? sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC) : null;
    if (!$cita) responderJson(['error' => 'No se encontró la cita'], 404);

    if ($cita['fecha_cita'] instanceof DateTime) {
        $cita['fecha_cita'] = $cita['fecha_cita']->format('Y-m-d H:i');
    }
    responderJson($cita);
}

// --- Historial del paciente (sólo de pacientes que tienen cita con este doctor) ---
if ($action === 'getHistorialPaciente') {
    $id_paciente = (int)($_GET['id_paciente'] ?? 0);
    $st = sqlsrv_query($conn, 'SELECT COUNT(*) AS n FROM cita WHERE id_paciente = ? AND cedula = ?', [$id_paciente, $cedula]);
    if (!$id_paciente || !$st || sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC)['n'] == 0) {
        responderJson(['error' => 'Paciente no encontrado'], 404);
    }

    $sql = "SELECT b.nombre_paciente, re.diagnostico, re.medicamento, re.dosis, re.observaciones,
                   b.nombre_doctor, b.especialidad, b.consultorio, b.fecha_movimiento
            FROM bitacora b
            INNER JOIN receta re ON re.id_receta = b.id_receta
            WHERE b.id_paciente = ?
            ORDER BY b.fecha_movimiento DESC";
    $st = sqlsrv_query($conn, $sql, [$id_paciente]);
    if ($st === false) {
        // Por si la tabla receta usa otros nombres de columna, intentamos la consulta original.
        $st = sqlsrv_query($conn, "SELECT b.nombre_paciente, re.diagnostico, b.nombre_doctor, b.especialidad,
                   b.consultorio, b.fecha_movimiento
            FROM bitacora b INNER JOIN receta re ON re.id_receta = b.id_receta
            WHERE b.id_paciente = ? ORDER BY b.fecha_movimiento DESC", [$id_paciente]);
    }
    if ($st === false) responderJson(['error' => 'Error al obtener el historial'], 500);

    $historial = [];
    while ($r = sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC)) {
        if ($r['fecha_movimiento'] instanceof DateTime) {
            $r['fecha_movimiento'] = $r['fecha_movimiento']->format('Y-m-d H:i');
        }
        $historial[] = $r;
    }
    responderJson($historial);   // lista vacía = sin historial (ya no es un error 404)
}

// --- Todas las citas del doctor ---
$sql = "SELECT c.id_cita, p.id_paciente,
        CONCAT(up.nombre, ' ', up.ap_paterno, ' ', up.ap_materno) AS nombrePaciente,
        c.fecha_cita, c.id_estado_cita, ec.estado AS estado_cita
    FROM cita c
    INNER JOIN paciente p ON c.id_paciente = p.id_paciente
    INNER JOIN usuario up ON p.id_usuario = up.id_usuario
    LEFT JOIN estado_cita ec ON ec.id_estado_cita = c.id_estado_cita
    WHERE c.cedula = ?
    ORDER BY c.fecha_cita";
$st = sqlsrv_query($conn, $sql, [$cedula]);
if ($st === false) responderJson(['error' => 'Error al consultar citas'], 500);

$citas = [];
while ($r = sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC)) {
    if ($r['fecha_cita'] instanceof DateTime) {
        $r['fecha_cita'] = $r['fecha_cita']->format('Y-m-d H:i');
    }
    $citas[] = $r;
}
responderJson($citas);
