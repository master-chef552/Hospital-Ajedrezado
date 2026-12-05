<?php
// atender.php — el doctor registra la falta o finaliza la cita (receta + bitácora).
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/citas.php';

$action     = $_POST['action'] ?? '';
$id_usuario = requiereApi(ROL_DOCTOR);   // el id del doctor sale de la sesión, no del formulario
$id_cita    = (int)($_POST['id_cita'] ?? 0);

// La cita debe ser de este doctor y estar pagada (pendiente de atender)
$st = sqlsrv_query($conn,
    "SELECT c.id_paciente FROM cita c
     INNER JOIN doctor d ON d.cedula = c.cedula
     INNER JOIN empleado e ON e.id_empleado = d.id_empleado
     WHERE c.id_cita = ? AND e.id_usuario = ? AND c.id_estado_cita = ?",
    [$id_cita, $id_usuario, CITA_PAGADA]);
$citaRow = $st ? sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC) : null;
if (!$citaRow) {
    responderJson(['success' => false, 'error' => 'La cita no existe, no es tuya o ya fue atendida.'], 404);
}

if ($action === 'registrarFalta') {
    $stmt = sqlsrv_query($conn, 'UPDATE cita SET id_estado_cita = ? WHERE id_cita = ?', [CITA_FALTA, $id_cita]);

    if (!$stmt) {
        http_response_code(500);
        echo json_encode(["error" => "Error al registrar la falta", "details" => sqlsrv_errors()]);
        exit;
    }

    header('Content-Type: application/json');
   echo json_encode(["success" => true, "message" => "Falta registrada exitosamente"]);
exit;

}


//finalizamos la cita

if ($action === 'finalizarCita') {
    $id_paciente   = (int)$citaRow['id_paciente'];
    $id_cita_php   = $id_cita;
    $diagnostico   = trim($_POST['diagnostico'] ?? '');
    $nombre_med    = trim($_POST['nombre_medicamento'] ?? '');
    $dosis         = trim($_POST['dosis'] ?? '');
    $observaciones = trim($_POST['observaciones'] ?? '');
    $fechaHora     = date('Y-m-d H:i:s');

    if ($diagnostico === '' || $nombre_med === '' || $dosis === '' || $observaciones === '') {
        responderJson(['success' => false, 'error' => 'Llena todos los campos.'], 400);
    }

    if (!sqlsrv_begin_transaction($conn)) {
        responderJson(['success' => false, 'error' => 'No se pudo iniciar la transacción.'], 500);
    }

    try {
        // 1) Obtengo datos del doctor (igual que antes)
        $sql = "
          SELECT esp.nombre_especialidad,
                 con.numero_consultorio,
                 d.cedula,
                 CONCAT(u.nombre,' ',u.ap_paterno,' ',u.ap_materno) AS nombre_doctor
          FROM usuario u
          JOIN empleado e ON e.id_usuario = u.id_usuario
          JOIN doctor d   ON d.id_empleado = e.id_usuario
          JOIN doctor_especialidad de ON de.cedula = d.cedula
          JOIN especialidad esp        ON esp.id_especialidad = de.id_especialidad
          JOIN asignacion_consultorio asi ON asi.cedula = d.cedula
          JOIN consultorio con ON con.id_consultorio = asi.id_consultorio
          WHERE u.id_usuario = ?";
        $stmt = sqlsrv_query($conn, $sql, [$id_usuario]);
        if (!$stmt) throw new Exception("Error al obtener datos del doctor: ". print_r(sqlsrv_errors(), true));
        $doctor = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        if (!$doctor) throw new Exception("Doctor no encontrado.");
        extract($doctor, EXTR_PREFIX_ALL, "doc");
        // $doc_nombre_especialidad, $doc_numero_consultorio, $doc_cedula, $doc_nombre_doctor

        // 2) Obtengo datos del paciente
        $sql = "
          SELECT CONCAT(u.nombre,' ',u.ap_paterno,' ',u.ap_materno) AS nombre_paciente
          FROM usuario u
          JOIN paciente p ON p.id_usuario = u.id_usuario
          WHERE p.id_paciente = ?";
        $stmt = sqlsrv_query($conn, $sql, [$id_paciente]);
        if (!$stmt) throw new Exception("Error al obtener datos del paciente: ". print_r(sqlsrv_errors(), true));
        $pac = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        if (!$pac) throw new Exception("Paciente no encontrado.");
        $nombre_paciente = $pac['nombre_paciente'];

        // 3) Llamada al SP para generar receta (ahora devuelve id_receta e id_cita)
        $sql = "EXEC sp_generar_receta ?, ?, ?, ?, ?, ?";
        $params = [
          $id_paciente,          // @id_paciente
          $doc_cedula,           // @id_medico (cédula)
          $diagnostico,          // @diagnostico
          $nombre_med,           // @medicamento
          $dosis,                // @dosis
          $observaciones         // @observaciones
        ];
        $stmt = sqlsrv_query($conn, $sql, $params);
        if (!$stmt) {
            throw new Exception("Error al generar receta: ". print_r(sqlsrv_errors(), true));
        }
        // Leer el SELECT final del SP
        $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
        $nuevo_id_receta = $row['id_receta'] ?? null;
        $id_cita_sp      = $row['id_cita'] ?? $id_cita_php;
        if (!$nuevo_id_receta) throw new Exception('El procedimiento no regresó el id de la receta.');

        // 4) Inserto la bitácora usando las dos IDs obtenidas
        // Primero obtengo nuevo id_bitacora
        $nuevo_id_bitacora = siguienteId($conn, 'bitacora', 'id_bitacora');

        // Inserción definitiva
        $sql = "
          INSERT INTO bitacora
            (id_bitacora, fecha_movimiento, especialidad, nombre_paciente,
             consultorio, cedula, nombre_doctor, id_cita, id_receta, id_paciente)
          VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $params = [
          $nuevo_id_bitacora,
          $fechaHora,
          $doc_nombre_especialidad,
          $nombre_paciente,
          $doc_numero_consultorio,
          $doc_cedula,
          $doc_nombre_doctor,
          $id_cita_sp,
          $nuevo_id_receta,
          $id_paciente
        ];
        $stmt = sqlsrv_query($conn, $sql, $params);
        if (!$stmt) throw new Exception("Error al insertar bitácora: ". print_r(sqlsrv_errors(), true));




        $stmt3 = sqlsrv_query($conn, 'UPDATE cita SET id_estado_cita = ? WHERE id_cita = ?', [CITA_ATENDIDA, $id_cita_php]);
        if (!$stmt3) {
            throw new Exception("Error al actualizar estado de cita: ". print_r(sqlsrv_errors(), true));
        }
        sqlsrv_commit($conn);

        // 5) Respuesta JSON
        header('Content-Type: application/json');
        echo json_encode([
          "success"       => true,
          "message"       => "Cita finalizada exitosamente",
          "id_cita_used"  => $id_cita_sp,
          "id_receta"     => $nuevo_id_receta
        ]);
        exit;


        

    } catch (Exception $e) {
        sqlsrv_rollback($conn);
        error_log('atender.php: ' . $e->getMessage());
        responderJson(['success' => false, 'error' => 'No se pudo finalizar la cita. Intenta de nuevo.'], 500);
    }
}

responderJson(['success' => false, 'error' => 'Acción no válida'], 400);

