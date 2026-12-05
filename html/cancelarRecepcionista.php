<?php
require_once __DIR__ . '/../php/auth.php';
requierePagina(ROL_RECEPCIONISTA);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cancelar citas — Recepción</title>
  <link rel="icon" href="../imagenes/kaguyafondo.jpg" type="image/png">
  <link rel="stylesheet" href="../css/recepcion.css">
</head>
<body>
  <div class="navbar">
    <a href="mainRecepcionistahtml.php" class="color"><div class="hospital-name">Hospital Ajedrezado</div></a>
    <div class="nav-links">
      <a href="mainRecepcionistahtml.php">Inicio</a>
      <a href="../php/logout.php">Cerrar sesión</a>
    </div>
  </div>

  <div class="contenido">
    <h1>Cancelar una cita</h1>
    <p class="ayuda">Aparecen primero (en naranja) las citas cuya cancelación pidió el doctor.</p>
    <div id="aviso" class="aviso"></div>

    <div class="fila">
      <div class="campo">
        <label for="buscar">Filtrar por folio, CURP o nombre del paciente</label>
        <input type="search" id="buscar" placeholder="Opcional" autocomplete="off">
      </div>
    </div>

    <div id="lista"><p>Cargando citas…</p></div>
  </div>

  <script src="../js/recepcion.js"></script>
  <script>
    const lista = document.getElementById('lista');
    const buscar = document.getElementById('buscar');

    async function cargar() {
      try {
        const citas = await getJSON(`${API}?action=citas&tipo=activas&q=${encodeURIComponent(buscar.value.trim())}`);
        if (!citas.length) { lista.innerHTML = '<p>No hay citas activas.</p>'; return; }
        lista.innerHTML = `<table class="tabla"><thead><tr>
            <th>Folio</th><th>Paciente</th><th>Doctor</th><th>Fecha</th><th>Estado</th><th></th>
          </tr></thead><tbody>` +
          citas.map(c => {
            const solicitud = Number(c.id_estado_cita) === 8;
            return `<tr class="${solicitud ? 'solicitud' : ''}">
              <td data-label="Folio">${esc(c.folio)}</td>
              <td data-label="Paciente">${esc(c.paciente)}</td>
              <td data-label="Doctor">${esc(c.doctor)}</td>
              <td data-label="Fecha">${esc(c.fecha_cita)}</td>
              <td data-label="Estado"><span class="etiqueta ${solicitud ? 'naranja' : ''}">${esc(c.estado)}</span></td>
              <td><button class="boton peligro chico" data-id="${esc(c.id_cita)}" data-folio="${esc(c.folio)}">Cancelar</button></td>
            </tr>`;
          }).join('') + '</tbody></table>';
      } catch (err) {
        lista.innerHTML = `<p>${esc(err.message)}</p>`;
      }
    }

    lista.addEventListener('click', async e => {
      const b = e.target.closest('button[data-id]');
      if (!b) return;
      if (!confirm(`¿Cancelar la cita con folio ${b.dataset.folio}? Esta acción no se puede deshacer.`)) return;
      b.disabled = true;
      try {
        const r = await postJSON(`${API}?action=cancelar`, { id_cita: b.dataset.id });
        aviso(`${r.message} (folio ${b.dataset.folio})`, 'ok');
        cargar();
      } catch (err) {
        aviso(err.message, 'error');
        b.disabled = false;
      }
    });

    buscar.addEventListener('input', debounce(cargar));
    cargar();
  </script>
</body>
</html>
