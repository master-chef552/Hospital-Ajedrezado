<?php
// recepcion.php — API de las páginas de la recepcionista:
//   GET  ?action=buscarPacientes&q=...        pacientes por nombre, CURP o correo
//   POST ?action=agendar                      id_paciente, id_medico (cédula), fecha_cita, hora_cita
//   GET  ?action=citas&tipo=activas|porCobrar&q=...
//   POST ?action=cancelar                     id_cita
//   POST ?action=cobrar                       id_cita
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/citas.php';

requiereApi(ROL_RECEPCIONISTA);
$action = $_GET['action'] ?? '';
$esPost = $_SERVER['REQUEST_METHOD'] === 'POST';

function fmtFechas(array $r): array {
    foreach ($r as $k => $v) {
        if ($v instanceof DateTime) $r[$k] = $v->format('Y-m-d H:i');
    }
    return $r;
}

// ---------- Buscar pacientes ----------
if ($action === 'buscarPacientes') {
    $q = trim($_GET['q'] ?? '');
    if (mb_strlen($q) < 2) responderJson([]);
    $like = '%' . $q . '%';
    $sql = "SELECT TOP 20 p.id_paciente, p.curp, u.correo, u.telefono,
                   CONCAT(u.nombre, ' ', u.ap_paterno, ' ', u.ap_materno) AS nombre
            FROM paciente p
            INNER JOIN usuario u ON u.id_usuario = p.id_usuario
            WHERE p.curp LIKE ? OR u.correo LIKE ?
               OR CONCAT(u.nombre, ' ', u.ap_paterno, ' ', u.ap_materno) LIKE ?
            ORDER BY u.nombre, u.ap_paterno";
    $st = sqlsrv_query($conn, $sql, [$like, $like, $like]);
    if ($st === false) responderJson(['error' => 'Error al buscar pacientes'], 500);
    $out = [];
    while ($r = sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC)) $out[] = $r;
    responderJson($out);
}

// ---------- Agendar cita para un paciente ----------
if ($action === 'agendar' && $esPost) {
    $r = agendarCita($conn, (int)($_POST['id_paciente'] ?? 0), trim($_POST['id_medico'] ?? ''),
        $_POST['fecha_cita'] ?? '', $_POST['hora_cita'] ?? '');
    if ($r['ok']) {
        responderJson(['success' => true, 'message' => "Cita registrada con folio {$r['folio']}.", 'id_cita' => $r['id_cita']]);
    }
    responderJson(['success' => false, 'error' => ERRORES_CITA[$r['error']] ?? 'No se pudo registrar la cita.'], 400);
}

// ---------- Listar citas ----------
if ($action === 'citas') {
    $tipo    = $_GET['tipo'] ?? 'activas';
    $estados = $tipo === 'porCobrar' ? [CITA_PENDIENTE_PAGO] : [CITA_PENDIENTE_PAGO, CITA_PAGADA, CITA_CANCEL_SOLIC];
    $q       = trim($_GET['q'] ?? '');
    $marcas  = implode(',', array_fill(0, count($estados), '?'));

    $sql = "SELECT TOP 100 c.id_cita, c.folio, c.fecha_cita, c.id_estado_cita, ec.estado,
                   CONCAT(pu.nombre, ' ', pu.ap_paterno, ' ', pu.ap_materno) AS paciente,
                   CONCAT(du.nombre, ' ', du.ap_paterno) AS doctor,
                   pg.monto, pg.limite_pago
            FROM cita c
            INNER JOIN paciente p ON p.id_paciente = c.id_paciente
            INNER JOIN usuario pu ON pu.id_usuario = p.id_usuario
            INNER JOIN doctor d ON d.cedula = c.cedula
            INNER JOIN empleado e ON e.id_empleado = d.id_empleado
            INNER JOIN usuario du ON du.id_usuario = e.id_usuario
            LEFT JOIN estado_cita ec ON ec.id_estado_cita = c.id_estado_cita
            LEFT JOIN pago pg ON pg.id_pago = c.id_pago
            WHERE c.id_estado_cita IN ($marcas)";
    $params = $estados;
    if ($q !== '') {
        $sql .= " AND (c.folio LIKE ? OR p.curp LIKE ?
                  OR CONCAT(pu.nombre, ' ', pu.ap_paterno, ' ', pu.ap_materno) LIKE ?)";
        array_push($params, "%$q%", "%$q%", "%$q%");
    }
    // Primero las solicitudes de cancelación de los doctores, luego por fecha
    $sql .= ' ORDER BY CASE WHEN c.id_estado_cita = ' . CITA_CANCEL_SOLIC . ' THEN 0 ELSE 1 END, c.fecha_cita';

    $st = sqlsrv_query($conn, $sql, $params);
    if ($st === false) responderJson(['error' => 'Error al consultar citas'], 500);
    $out = [];
    while ($r = sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC)) $out[] = fmtFechas($r);
    responderJson($out);
}

// ---------- Cancelar cita ----------
if ($action === 'cancelar' && $esPost) {
    $id_cita = (int)($_POST['id_cita'] ?? 0);
    $st = sqlsrv_query($conn,
        'UPDATE cita SET id_estado_cita = ? WHERE id_cita = ? AND id_estado_cita IN (?, ?, ?)',
        [idEstadoCancelada($conn), $id_cita, CITA_PENDIENTE_PAGO, CITA_PAGADA, CITA_CANCEL_SOLIC]);
    if ($st === false || sqlsrv_rows_affected($st) < 1) {
        responderJson(['success' => false, 'error' => 'La cita no existe o ya no se puede cancelar.'], 400);
    }
    responderJson(['success' => true, 'message' => 'Cita cancelada.']);
}

// ---------- Cobrar cita en ventanilla ----------
if ($action === 'cobrar' && $esPost) {
    $id_cita = (int)($_POST['id_cita'] ?? 0);
    $st = sqlsrv_query($conn, 'SELECT id_estado_cita FROM cita WHERE id_cita = ?', [$id_cita]);
    $r  = $st ? sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC) : null;
    if (!$r || (int)$r['id_estado_cita'] !== CITA_PENDIENTE_PAGO) {
        responderJson(['success' => false, 'error' => 'La cita no está pendiente de pago.'], 400);
    }
    if (!marcarCitaPagada($conn, $id_cita, 'Efectivo')) {
        responderJson(['success' => false, 'error' => 'No se pudo registrar el pago.'], 500);
    }
    responderJson(['success' => true, 'message' => 'Pago registrado.']);
}

responderJson(['error' => 'Acción no válida'], 400);
