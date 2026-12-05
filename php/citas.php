<?php
// citas.php — lógica de citas compartida entre paciente y recepcionista.
// Estados de cita usados en el proyecto (tabla estado_cita):
//   1 = Pendiente de pago, 2 = Pagada / confirmada, 6 = Atendida,
//   7 = Paciente faltó,    8 = Cancelación solicitada por el doctor
// El estado "Cancelada" se busca por nombre en la tabla (ver idEstadoCancelada).

require_once __DIR__ . '/auth.php';

const CITA_PENDIENTE_PAGO = 1;
const CITA_PAGADA         = 2;
const CITA_ATENDIDA       = 6;
const CITA_FALTA          = 7;
const CITA_CANCEL_SOLIC   = 8;
const COSTO_CONSULTA      = '500.00';

const ERRORES_CITA = [
    '1' => 'Debe completar todos los campos.',
    '2' => 'La fecha debe estar entre 48 horas y 3 meses a partir de hoy.',
    '3' => 'Horario fuera del horario de atención del doctor.',
    '4' => 'El paciente ya tiene una cita activa con este doctor.',
    '5' => 'El doctor no está disponible en ese horario.',
    '6' => 'No se pudo registrar la cita. Intenta de nuevo.',
    '7' => 'Las citas sólo se agendan de lunes a viernes.',
];

function idEstadoCancelada($conn): int {
    // Si la tabla tiene un estado llamado "Cancelada", se usa; si no, el 3.
    return idEstadoPorNombre($conn, 'estado_cita', 'Cancelad%') ?? 3;
}

/**
 * Registra una cita nueva con su pago pendiente.
 * Devuelve ['ok' => true, 'id_cita' => n] o ['ok' => false, 'error' => código].
 */
function agendarCita($conn, int $id_paciente, string $cedula, string $fecha, string $hora): array {
    if (!$id_paciente || $cedula === '' || $fecha === '' || $hora === '') {
        return ['ok' => false, 'error' => '1'];
    }

    $hora      = substr($hora, 0, 5);           // HH:MM
    $fechaHora = "$fecha $hora:00";
    $ts        = strtotime($fechaHora);
    if ($ts === false || $ts < time() + 48 * 3600 || $ts > strtotime('+3 months')) {
        return ['ok' => false, 'error' => '2'];
    }
    if ((int)date('N', $ts) >= 6) {
        return ['ok' => false, 'error' => '7'];
    }

    // Horario del doctor (asignacion_consultorio); si no tiene, 08:00–18:00.
    $inicio = '08:00';
    $fin    = '18:00';
    $st = sqlsrv_query($conn,
        "SELECT CONVERT(varchar(5), hora_inicio, 108) AS ini, CONVERT(varchar(5), hora_fin, 108) AS fin
         FROM asignacion_consultorio WHERE cedula = ?", [$cedula]);
    if ($st && ($h = sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC))) {
        $inicio = $h['ini'] ?: $inicio;
        $fin    = $h['fin'] ?: $fin;
    }
    if ($hora < $inicio || $hora >= $fin) {
        return ['ok' => false, 'error' => '3'];
    }

    // Cita activa duplicada paciente–doctor
    $st = sqlsrv_query($conn,
        'SELECT COUNT(*) AS cnt FROM cita WHERE id_paciente = ? AND cedula = ? AND id_estado_cita IN (?, ?)',
        [$id_paciente, $cedula, CITA_PENDIENTE_PAGO, CITA_PAGADA]);
    if ($st && sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC)['cnt'] > 0) {
        return ['ok' => false, 'error' => '4'];
    }

    // Doctor ocupado a esa hora (ignorando citas canceladas)
    $st = sqlsrv_query($conn,
        'SELECT COUNT(*) AS cnt FROM cita WHERE cedula = ? AND fecha_cita = ? AND id_estado_cita IN (?, ?)',
        [$cedula, $fechaHora, CITA_PENDIENTE_PAGO, CITA_PAGADA]);
    if ($st && sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC)['cnt'] > 0) {
        return ['ok' => false, 'error' => '5'];
    }

    if (!sqlsrv_begin_transaction($conn)) {
        return ['ok' => false, 'error' => '6'];
    }
    try {
        $id_pago = siguienteId($conn, 'pago', 'id_pago');
        $limite  = date('Y-m-d H:i:s', time() + 48 * 3600);
        $ok = sqlsrv_query($conn,
            "INSERT INTO pago (id_pago, monto, forma_pago, limite_pago, id_estado_pago) VALUES (?, ?, 'Tarjeta', ?, 2)",
            [$id_pago, COSTO_CONSULTA, $limite]);
        if ($ok === false) throw new Exception('pago: ' . print_r(sqlsrv_errors(), true));

        $id_cita = siguienteId($conn, 'cita', 'id_cita');
        // Folio único: cédula-paciente-cita (antes se repetía si el paciente volvía con el mismo doctor)
        $folio = $cedula . '-' . $id_paciente . '-' . $id_cita;
        $ok = sqlsrv_query($conn,
            'INSERT INTO cita (id_cita, cedula, id_paciente, id_pago, fecha_cita, fecha_registro, estatus_cita, id_estado_cita, folio)
             VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)',
            [$id_cita, $cedula, $id_paciente, $id_pago, $fechaHora, date('Y-m-d H:i:s'), CITA_PENDIENTE_PAGO, $folio]);
        if ($ok === false) throw new Exception('cita: ' . print_r(sqlsrv_errors(), true));

        sqlsrv_commit($conn);
        return ['ok' => true, 'id_cita' => $id_cita, 'folio' => $folio];
    } catch (Exception $e) {
        sqlsrv_rollback($conn);
        error_log('agendarCita: ' . $e->getMessage());
        return ['ok' => false, 'error' => '6'];
    }
}

/** Marca una cita como pagada y, si existe el estado, también su pago. */
function marcarCitaPagada($conn, int $id_cita, string $formaPago = 'Tarjeta'): bool {
    $ok = sqlsrv_query($conn, 'UPDATE cita SET id_estado_cita = ? WHERE id_cita = ? AND id_estado_cita = ?',
        [CITA_PAGADA, $id_cita, CITA_PENDIENTE_PAGO]);
    if ($ok === false) return false;

    $idPagado = idEstadoPorNombre($conn, 'estado_pago', 'Pagad%');
    if ($idPagado !== null) {
        sqlsrv_query($conn,
            'UPDATE pago SET id_estado_pago = ?, forma_pago = ? WHERE id_pago = (SELECT id_pago FROM cita WHERE id_cita = ?)',
            [$idPagado, $formaPago, $id_cita]);
    }
    return true;
}

/** Lista de especialidades y doctores activos (para los formularios de agendar). */
function especialidades($conn): array {
    $st = sqlsrv_query($conn, 'SELECT id_especialidad, nombre_especialidad AS nombre FROM especialidad ORDER BY nombre_especialidad');
    $out = [];
    while ($st && ($r = sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC))) $out[] = $r;
    return $out;
}

function doctoresPorEspecialidad($conn, int $id_esp): array {
    $sql = "SELECT u.nombre, u.ap_paterno, u.ap_materno, e.nombre_especialidad, d.cedula
            FROM doctor d
            INNER JOIN empleado emp ON d.id_empleado = emp.id_empleado
            INNER JOIN usuario u ON emp.id_usuario = u.id_usuario
            INNER JOIN doctor_especialidad de ON d.cedula = de.cedula
            INNER JOIN especialidad e ON de.id_especialidad = e.id_especialidad
            WHERE e.id_especialidad = ? AND emp.estatus = 'Activo'
            ORDER BY u.nombre, u.ap_paterno";
    $st = sqlsrv_query($conn, $sql, [$id_esp]);
    $out = [];
    while ($st && ($r = sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC))) $out[] = $r;
    return $out;
}
