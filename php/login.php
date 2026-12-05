<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../html/login.html');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    header('Location: ../html/login.html?error=2');
    exit;
}

$sql  = 'SELECT id_usuario, id_tipo_usuario, contrasena FROM usuario WHERE correo = ?';
$stmt = sqlsrv_query($conn, $sql, [strtolower($username)]);
if ($stmt === false) {
    error_log('login: ' . print_r(sqlsrv_errors(), true));
    header('Location: ../html/login.html?error=3');
    exit;
}

$row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
$guardada = $row['contrasena'] ?? '';

// Acepta contraseñas con hash (nuevas) y en texto plano (cuentas viejas).
$esHash = strncmp($guardada, '$2y$', 4) === 0 || strncmp($guardada, '$argon2', 7) === 0;
$valida = $row && ($esHash ? password_verify($password, $guardada) : hash_equals($guardada, $password));

if (!$valida) {
    header('Location: ../html/login.html?error=1');
    exit;
}

// Si la cuenta tenía la contraseña en texto plano, la convertimos a hash.
// (Requiere que la columna contrasena sea VARCHAR(255); ver README.)
if (!$esHash) {
    sqlsrv_query($conn, 'UPDATE usuario SET contrasena = ? WHERE id_usuario = ?',
        [password_hash($password, PASSWORD_DEFAULT), $row['id_usuario']]);
}

// Cuenta de empleado dada de baja: no puede entrar.
if ((int)$row['id_tipo_usuario'] !== ROL_PACIENTE) {
    $st = sqlsrv_query($conn, 'SELECT estatus FROM empleado WHERE id_usuario = ?', [$row['id_usuario']]);
    $emp = $st ? sqlsrv_fetch_array($st, SQLSRV_FETCH_ASSOC) : null;
    if ($emp && strcasecmp(trim($emp['estatus']), 'Activo') !== 0) {
        header('Location: ../html/login.html?error=5');
        exit;
    }
}

session_regenerate_id(true);
$_SESSION['id_usuario']      = (int)$row['id_usuario'];
$_SESSION['id_tipo_usuario'] = (int)$row['id_tipo_usuario'];

$destino = paginaInicioRol((int)$row['id_tipo_usuario']);
header('Location: ../html/' . ($destino === 'login.html' ? 'login.html?error=4' : $destino));
exit;
