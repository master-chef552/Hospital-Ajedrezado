<?php
// registro.php — alta de pacientes desde la página pública "Crear cuenta".
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../html/createAccount.html');
    exit;
}

function volver(string $codigo): void {
    header('Location: ../html/createAccount.html?error=' . $codigo);
    exit;
}

// 1) Recoger y normalizar
$nombre      = mb_convert_case(trim($_POST['nombre'] ?? ''), MB_CASE_TITLE, 'UTF-8');
$ap_paterno  = mb_convert_case(trim($_POST['ap_paterno'] ?? ''), MB_CASE_TITLE, 'UTF-8');
$ap_materno  = mb_convert_case(trim($_POST['ap_materno'] ?? ''), MB_CASE_TITLE, 'UTF-8');
$fecha_nac   = $_POST['fecha_nacimiento'] ?? '';
$curp        = strtoupper(trim($_POST['curp'] ?? ''));
$telefono    = preg_replace('/\D/', '', $_POST['telefono'] ?? '');
$correo      = strtolower(trim($_POST['correo'] ?? ''));
$password    = $_POST['contrasena'] ?? '';
$confirmPass = $_POST['confirmarContrasena'] ?? '';
$nombre_usuario = strtolower(trim($_POST['nombre_usuario'] ?? '')) ?: mb_strtolower($nombre, 'UTF-8');
// El tipo de usuario NUNCA se toma del formulario: aquí sólo se crean pacientes.
$idTipoUsr = ROL_PACIENTE;

// 2) Validaciones
if (!$nombre || !$ap_paterno || !$ap_materno || !$fecha_nac || !$curp || !$telefono || !$correo || !$password) {
    volver('campos');
}
if ($password !== $confirmPass)                         volver('pass');
if (strlen($password) < 8)                              volver('passCorta');
if (!filter_var($correo, FILTER_VALIDATE_EMAIL))        volver('correo');
if (!preg_match('/^[A-Z]{4}\d{6}[HM][A-Z]{5}[A-Z0-9]\d$/', $curp)) volver('curp');
if (strlen($telefono) !== 10)                           volver('telefono');
if (strtotime($fecha_nac) === false || strtotime($fecha_nac) > time()) volver('fecha');

// ¿Correo o CURP ya registrados?
$st = sqlsrv_query($conn, 'SELECT COUNT(*) AS n FROM usuario WHERE correo = ?', [$correo]);
if ($st && sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC)['n'] > 0) volver('correoExiste');
$st = sqlsrv_query($conn, 'SELECT COUNT(*) AS n FROM paciente WHERE curp = ?', [$curp]);
if ($st && sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC)['n'] > 0) volver('curpExiste');

// 3) Transacción
if (!sqlsrv_begin_transaction($conn)) volver('bd');

try {
    $nextUsr = siguienteId($conn, 'usuario', 'id_usuario');
    $sqlUsr = '
      INSERT INTO usuario
        (id_usuario, nombre, ap_paterno, ap_materno, fecha_nacimiento,
         telefono, contrasena, nombre_usuario, correo, id_tipo_usuario)
      VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
    $ok = sqlsrv_query($conn, $sqlUsr, [
        $nextUsr, $nombre, $ap_paterno, $ap_materno, $fecha_nac,
        $telefono, password_hash($password, PASSWORD_DEFAULT), $nombre_usuario, $correo, $idTipoUsr,
    ]);
    if ($ok === false) throw new Exception('usuario: ' . print_r(sqlsrv_errors(), true));

    $nextPac = siguienteId($conn, 'paciente', 'id_paciente');
    $ok = sqlsrv_query($conn, 'INSERT INTO paciente (id_paciente, id_usuario, curp) VALUES (?, ?, ?)',
        [$nextPac, $nextUsr, $curp]);
    if ($ok === false) throw new Exception('paciente: ' . print_r(sqlsrv_errors(), true));

    if (!sqlsrv_commit($conn)) throw new Exception('commit: ' . print_r(sqlsrv_errors(), true));

    header('Location: ../html/login.html?registered=1');
    exit;
} catch (Exception $e) {
    sqlsrv_rollback($conn);
    error_log('registro.php: ' . $e->getMessage());
    volver('bd');
}
