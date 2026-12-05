<?php
// registroRecep.php — la recepcionista da de alta pacientes, doctores o recepcionistas.
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/auth.php';

// Sólo una recepcionista con sesión puede crear cuentas (antes cualquiera podía).
if (empty($_SESSION['id_usuario']) || (int)($_SESSION['id_tipo_usuario'] ?? 0) !== ROL_RECEPCIONISTA) {
    header('Location: ../html/login.html');
    exit;
}

function volver(string $msg): void {
    header('Location: ../html/mainRecepcionistahtml.php?error=' . urlencode($msg));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../html/mainRecepcionistahtml.php');
    exit;
}

// 1) Recoger y sanitizar
$tipoUsuario    = trim($_POST['tipoUsuario'] ?? '');
$nombre         = ucwords(strtolower(trim($_POST['nombre'] ?? '')));
$apPaterno      = ucwords(strtolower(trim($_POST['apellidoPaterno'] ?? '')));
$apMaterno      = ucwords(strtolower(trim($_POST['apellidoMaterno'] ?? '')));
$fechaNac       = $_POST['fechaDeNacimiento'] ?? '';
$telefono       = trim($_POST['telefono'] ?? '');
$nombreUsuario  = trim($_POST['nombreDeUsuario'] ?? '');
$correo         = strtolower(trim($_POST['correo'] ?? ''));
$pass           = $_POST['contrasena'] ?? '';
$pass2          = $_POST['contrasena2'] ?? '';
$tipoEmpleado   = trim($_POST['tipoEmpleado'] ?? '');
$sueldo         = trim($_POST['sueldo'] ?? '');
$rfc            = trim($_POST['rfc'] ?? '');
$especialidad   = trim($_POST['especialidad'] ?? '');
$cedulaDoctor   = trim($_POST['cedulaDoctor'] ?? '');
$curp           = strtoupper(trim($_POST['curp'] ?? ''));

// 2) Validaciones básicas
if (
    !$tipoUsuario || !$nombre || !$apPaterno || !$apMaterno ||
    !$fechaNac || !$telefono || !$nombreUsuario ||
    !$correo || !$pass || !$pass2
) {
    volver('Todos los campos son obligatorios.');
}
if ($pass !== $pass2) {
    volver('Las contraseñas no coinciden.');
}
if (strlen($pass) < 8) {
    volver('La contraseña debe tener al menos 8 caracteres.');
}
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    volver('El correo no es válido.');
}
$st = sqlsrv_query($conn, 'SELECT COUNT(*) AS n FROM usuario WHERE correo = ?', [$correo]);
if ($st && sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC)['n'] > 0) {
    volver('Ya existe una cuenta con ese correo.');
}

// 3) Determinar id_tipo_usuario
if ($tipoUsuario === 'paciente') {
    $idTipoUsr = 1;
    if (!preg_match('/^[A-Z]{4}\d{6}[HM][A-Z]{5}[A-Z0-9]\d$/', $curp)) {
        volver('La CURP del paciente no es válida.');
    }
} elseif ($tipoUsuario === 'empleado') {
    if(empty($sueldo) || empty($rfc)) {
        volver('Sueldo y RFC son obligatorios para empleados.');
    } elseif ($tipoEmpleado === 'Doctor') {
        $idTipoUsr = 2;
        if (empty($especialidad) || empty($cedulaDoctor)) {
            volver('Debes indicar la especialidad y la cédula del doctor.');
        }
        $st = sqlsrv_query($conn, 'SELECT COUNT(*) AS n FROM doctor WHERE cedula = ?', [$cedulaDoctor]);
        if ($st && sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC)['n'] > 0) {
            volver('Ya existe un doctor con esa cédula.');
        }
    } elseif ($tipoEmpleado === 'Recepcionista') {
        $idTipoUsr = 3;
    } else {
        volver('Debes seleccionar tipo de empleado.');
    }
} else {
    volver('Tipo de usuario no válido.');
}

// 4) Iniciar transacción
if (!sqlsrv_begin_transaction($conn)) {
    volver('No se pudo iniciar la transacción.');
}

try {
    // ——— Insertar en usuario ———
    $res = sqlsrv_query($conn, "SELECT ISNULL(MAX(id_usuario),0)+1 AS next_id FROM usuario");
    $row = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC);
    $nextUsr = (int)$row['next_id'];
    sqlsrv_free_stmt($res);

    $sql = "
      INSERT INTO usuario
        (id_usuario, nombre, ap_paterno, ap_materno,
         fecha_nacimiento, telefono, contrasena,
         nombre_usuario, correo, id_tipo_usuario)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ";
    $params = [
        $nextUsr, $nombre, $apPaterno, $apMaterno,
        $fechaNac, $telefono, password_hash($pass, PASSWORD_DEFAULT),
        $nombreUsuario, $correo, $idTipoUsr
    ];
    if (!sqlsrv_query($conn, $sql, $params)) {
        throw new Exception('Error al insertar usuario: ' . print_r(sqlsrv_errors(), true));
    }

    // ——— Si es paciente, falta su registro en la tabla paciente ———
    if ($tipoUsuario === 'paciente') {
        $nextPac = siguienteId($conn, 'paciente', 'id_paciente');
        if (!sqlsrv_query($conn, 'INSERT INTO paciente (id_paciente, id_usuario, curp) VALUES (?, ?, ?)', [$nextPac, $nextUsr, $curp])) {
            throw new Exception('Error al insertar paciente: ' . print_r(sqlsrv_errors(), true));
        }
    }

    // ——— Si es empleado, insertamos en empleado ———
    if ($tipoUsuario === 'empleado') {
        $res = sqlsrv_query($conn, "SELECT ISNULL(MAX(id_empleado),0)+1 AS next_id FROM empleado");
        $row = sqlsrv_fetch_array($res, SQLSRV_FETCH_ASSOC);
        $nextEmp = (int)$row['next_id'];
        sqlsrv_free_stmt($res);

        // id_tipo_empleado: 1=Recepcionista, 2=Doctor según tu tabla tipo_empleado
        $idTipoEmp = ($tipoEmpleado === 'Doctor') ? 2 : 1;

        $sql = "
          INSERT INTO empleado
            (id_empleado, id_usuario, salario, estatus, rfc, id_tipo_empleado)
          VALUES (?, ?, ?, 'Activo', ?, ?)
        ";
        if (!sqlsrv_query($conn, $sql, [ $nextEmp, $nextUsr, $sueldo, $rfc, $idTipoEmp ])) {
            throw new Exception('Error al insertar empleado: ' . print_r(sqlsrv_errors(), true));
        }

        // ——— Si es Doctor, guardamos en doctor y doctor_especialidad ———
        if ($tipoEmpleado === 'Doctor') {
            // 1) doctor
            if (!sqlsrv_query($conn, "INSERT INTO doctor (cedula, id_empleado) VALUES (?, ?)", [ $cedulaDoctor, $nextEmp ])) {
                throw new Exception('Error al insertar doctor: ' . print_r(sqlsrv_errors(), true));
            }

            // 2) buscamos id_especialidad
            $stmt = sqlsrv_query(
                $conn,
                "SELECT id_especialidad FROM especialidad WHERE nombre_especialidad = ?",
                [ $especialidad ]
            );
            $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
            if (!$row) {
                throw new Exception("Especialidad no encontrada: $especialidad");
            }
            $idEsp = $row['id_especialidad'];

            // 3) doctor_especialidad
            $res2 = sqlsrv_query($conn, "SELECT ISNULL(MAX(id_doc_esp),0)+1 AS next_id FROM doctor_especialidad");
            $row2 = sqlsrv_fetch_array($res2, SQLSRV_FETCH_ASSOC);
            $nextDocEsp = (int)$row2['next_id'];
            sqlsrv_free_stmt($res2);

            $sql = "
              INSERT INTO doctor_especialidad
                (id_doc_esp, cedula, id_especialidad, estatus)
              VALUES (?, ?, ?, 'Activo')
            ";
            if (!sqlsrv_query($conn, $sql, [ $nextDocEsp, $cedulaDoctor, $idEsp ])) {
                throw new Exception('Error al insertar doctor_especialidad: ' . print_r(sqlsrv_errors(), true));
            }
            // 4) consultorio

            // Obtener el siguiente ID de consultorio
            $res4 = sqlsrv_query($conn, "SELECT ISNULL(MAX(id_consultorio), 0) + 1 AS next_id FROM consultorio");
            $row4 = sqlsrv_fetch_array($res4, SQLSRV_FETCH_ASSOC);
            $nextConID = (int)$row4['next_id'];
            sqlsrv_free_stmt($res4);

            // Obtener el siguiente número de consultorio ('C-N')
            $res5 = sqlsrv_query($conn, "SELECT ISNULL(MAX(CAST(SUBSTRING(numero_consultorio, 3, 10) AS INT)), 0) + 1 AS next_number
             FROM consultorio
");
            $row5 = sqlsrv_fetch_array($res5, SQLSRV_FETCH_ASSOC);
            $nextConNumber = "C-" . $row5['next_number'];
            sqlsrv_free_stmt($res5);

            // Insertar nuevo consultorio
            $sql = "INSERT INTO consultorio
            (id_consultorio, numero_consultorio, planta)
             VALUES (?, ?, 'Planta Baja')
            ";
            $params = [ $nextConID, $nextConNumber ];

            if (!sqlsrv_query($conn, $sql, $params)) {
           throw new Exception('Error al asignar consultorio: ' . print_r(sqlsrv_errors(), true));
}



//se asigna consultorio
            $res3 = sqlsrv_query($conn, "SELECT ISNULL(MAX(id_asignacion_consultorio),0)+1 AS next_id FROM asignacion_consultorio");
            $row3 = sqlsrv_fetch_array($res3, SQLSRV_FETCH_ASSOC);
            $nextasig = (int)$row3['next_id'];
            sqlsrv_free_stmt($res3);

            $sql = "
              INSERT INTO asignacion_consultorio
                (id_asignacion_consultorio, cedula, id_consultorio, hora_inicio, hora_fin, dias)
              VALUES (?, ?, ?, '08:00:00', '16:00:00', 'Lunes-Viernes')
            ";
            if (!sqlsrv_query($conn, $sql, [ $nextasig, $cedulaDoctor, $nextConID ])) {
                throw new Exception('Error al insertar asignacion_consultorio: ' . print_r(sqlsrv_errors(), true));
            }
        }
    }

    // ——— Commit y redirección ———
    if (!sqlsrv_commit($conn)) {
        throw new Exception('Error al confirmar transacción: ' . print_r(sqlsrv_errors(), true));
    }

    header('Location: ../html/mainRecepcionistahtml.php?user_created=1');
    exit;
}
catch (Exception $e) {
    sqlsrv_rollback($conn);
    error_log('registroRecep.php: ' . $e->getMessage());
    volver('No se pudo crear el perfil. Revisa los datos e inténtalo de nuevo.');
}
