<?php
// recibo.php — genera el comprobante de pago en PDF.
//   POST id_cita, modo=pagar  → marca la cita como pagada (simulación de pago) y descarga el PDF
//   POST id_cita, modo=ver    → sólo descarga el comprobante
// Reemplaza a recibopdf.php y recibopdf2.php. Todos los datos salen de la BD,
// no del formulario, y se verifica que la cita sea del paciente con sesión
// (o que quien lo pide sea recepcionista).

require_once __DIR__ . '/../libreria/dompdf/autoload.inc.php';
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/citas.php';

use Dompdf\Dompdf;

$id_usuario = (int)($_SESSION['id_usuario'] ?? 0);
$rol        = (int)($_SESSION['id_tipo_usuario'] ?? 0);
if (!$id_usuario || !in_array($rol, [ROL_PACIENTE, ROL_RECEPCIONISTA], true)) {
    header('Location: ../html/login.html');
    exit;
}

$id_cita = (int)($_POST['id_cita'] ?? $_POST['id'] ?? 0);
$modo    = $_POST['modo'] ?? 'ver';

$sql = "SELECT
    c.id_cita, c.folio, c.fecha_cita, c.id_estado_cita,
    pu.id_usuario AS id_usuario_paciente,
    CONCAT(pu.nombre, ' ', pu.ap_paterno, ' ', pu.ap_materno) AS paciente,
    CONCAT(du.nombre, ' ', du.ap_paterno, ' ', du.ap_materno) AS doctor,
    esp.nombre_especialidad AS especialidad,
    con.numero_consultorio AS consultorio,
    pg.monto
FROM cita c
INNER JOIN paciente p ON p.id_paciente = c.id_paciente
INNER JOIN usuario pu ON pu.id_usuario = p.id_usuario
INNER JOIN doctor d ON d.cedula = c.cedula
INNER JOIN empleado e ON e.id_empleado = d.id_empleado
INNER JOIN usuario du ON du.id_usuario = e.id_usuario
LEFT JOIN doctor_especialidad de ON de.cedula = d.cedula
LEFT JOIN especialidad esp ON esp.id_especialidad = de.id_especialidad
LEFT JOIN asignacion_consultorio asi ON asi.cedula = c.cedula
LEFT JOIN consultorio con ON con.id_consultorio = asi.id_consultorio
LEFT JOIN pago pg ON pg.id_pago = c.id_pago
WHERE c.id_cita = ?";

$stmt = sqlsrv_query($conn, $sql, [$id_cita]);
$cita = $stmt ? sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC) : null;

if (!$cita || ($rol === ROL_PACIENTE && (int)$cita['id_usuario_paciente'] !== $id_usuario)) {
    http_response_code(404);
    exit('No se encontró la cita.');
}

if ($modo === 'pagar') {
    if ((int)$cita['id_estado_cita'] === CITA_PENDIENTE_PAGO) {
        marcarCitaPagada($conn, $id_cita, $rol === ROL_RECEPCIONISTA ? 'Efectivo' : 'Tarjeta');
    }
} elseif ((int)$cita['id_estado_cita'] === CITA_PENDIENTE_PAGO) {
    exit('Esta cita todavía no está pagada.');
}

$fecha = $cita['fecha_cita'] instanceof DateTime ? $cita['fecha_cita'] : new DateTime((string)$cita['fecha_cita']);
$e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

ob_start();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Comprobante de pago</title>
  <style><?= file_get_contents(__DIR__ . '/../css/reportePDF.css') ?></style>
</head>
<body>
  <h1>Hospital Ajedrezado — Comprobante de pago</h1>
  <p>Gracias por su pago. Presente este comprobante el día de su cita.</p>

  <table>
    <tr>
      <th>Folio</th><th>Paciente</th><th>Doctor</th><th>Especialidad</th>
      <th>Consultorio</th><th>Fecha</th><th>Hora</th><th>Monto</th>
    </tr>
    <tr>
      <td><?= $e($cita['folio']) ?></td>
      <td><?= $e($cita['paciente']) ?></td>
      <td><?= $e($cita['doctor']) ?></td>
      <td><?= $e($cita['especialidad']) ?></td>
      <td><?= $e($cita['consultorio']) ?></td>
      <td><?= $e($fecha->format('d/m/Y')) ?></td>
      <td><?= $e($fecha->format('H:i')) ?></td>
      <td>$<?= $e(number_format((float)($cita['monto'] ?? COSTO_CONSULTA), 2)) ?> MXN</td>
    </tr>
  </table>

  <p style="margin-top:40px;font-size:12px;color:#666;">
    Emitido el <?= date('d/m/Y H:i') ?>. Si tiene alguna pregunta, no dude en contactarnos.<br>
    &copy; <?= date('Y') ?> Hospital Ajedrezado. Todos los derechos reservados.
  </p>
</body>
</html>
<?php
$html = ob_get_clean();

$dompdf = new Dompdf();
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('letter', 'landscape');
$dompdf->render();
$dompdf->stream('comprobante_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string)$cita['folio']) . '.pdf', ['Attachment' => true]);
exit;
