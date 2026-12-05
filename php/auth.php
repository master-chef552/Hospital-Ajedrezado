<?php
// auth.php — utilidades de sesión y permisos por rol.
// Tipos de usuario (tabla tipo_usuario): 1 = Paciente, 2 = Doctor, 3 = Recepcionista

const ROL_PACIENTE      = 1;
const ROL_DOCTOR        = 2;
const ROL_RECEPCIONISTA = 3;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Página de inicio de cada rol (rutas relativas a /html). */
function paginaInicioRol(int $rol): string {
    switch ($rol) {
        case ROL_PACIENTE:      return 'mainPacientehtml.php';
        case ROL_DOCTOR:        return 'mainDoctorhtml.php';
        case ROL_RECEPCIONISTA: return 'mainRecepcionistahtml.php';
        default:                return 'login.html';
    }
}

/**
 * Para páginas HTML: si no hay sesión o el rol no coincide, redirige.
 * Uso: require_once __DIR__ . '/../php/auth.php'; requierePagina(ROL_DOCTOR);
 */
function requierePagina(int ...$roles): void {
    $rol = (int)($_SESSION['id_tipo_usuario'] ?? 0);
    if (empty($_SESSION['id_usuario'])) {
        header('Location: login.html');
        exit;
    }
    if ($roles && !in_array($rol, $roles, true)) {
        header('Location: ' . paginaInicioRol($rol));
        exit;
    }
}

/**
 * Para endpoints que responden JSON: corta con 401/403 si no hay permiso.
 * Devuelve el id_usuario de la sesión.
 */
function requiereApi(int ...$roles): int {
    $rol = (int)($_SESSION['id_tipo_usuario'] ?? 0);
    if (empty($_SESSION['id_usuario'])) {
        responderJson(['error' => 'Sesión no iniciada'], 401);
    }
    if ($roles && !in_array($rol, $roles, true)) {
        responderJson(['error' => 'No tienes permiso para esta acción'], 403);
    }
    return (int)$_SESSION['id_usuario'];
}

function responderJson($data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data);
    exit;
}

/** Busca el id de un estado por su nombre (evita adivinar números mágicos). */
function idEstadoPorNombre($conn, string $tabla, string $patron): ?int {
    $tablas = ['estado_cita' => 'id_estado_cita', 'estado_pago' => 'id_estado_pago'];
    if (!isset($tablas[$tabla])) return null;
    $col  = $tablas[$tabla];
    $stmt = sqlsrv_query($conn, "SELECT TOP 1 $col AS id FROM $tabla WHERE estado LIKE ?", [$patron]);
    if ($stmt === false) return null;
    $row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);
    return $row ? (int)$row['id'] : null;
}

/** Siguiente id para tablas sin IDENTITY. */
function siguienteId($conn, string $tabla, string $columna): int {
    $stmt = sqlsrv_query($conn, "SELECT ISNULL(MAX($columna), 0) + 1 AS next_id FROM $tabla");
    $row  = $stmt ? sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC) : null;
    return (int)($row['next_id'] ?? 1);
}
