<?php
require_once __DIR__ . '/../php/auth.php';
requierePagina(ROL_RECEPCIONISTA);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cobrar citas — Recepción</title>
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
    <h1>Cobrar citas en ventanilla</h1>
    <p class="ayuda">Citas pendientes de pago. Al cobrar, la cita queda confirmada y se puede imprimir el comprobante.</p>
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
    const pesos = n => Number(n || 500).toLocaleString('es-MX', { style: 'currency', currency: 'MXN' });

    async function cargar() {
      try {
        const citas = await getJSON(`${API}?action=citas&tipo=porCobrar&q=${encodeURIComponent(buscar.value.trim())}`);
        if (!citas.length) { lista.innerHTML = '<p>No hay citas pendientes de pago.</p>'; return; }
        lista.innerHTML = `<table class="tabla"><thead><tr>
            <th>Folio</th><th>Paciente</th><th>Doctor</th><th>Fecha de la cita</th><th>Pagar antes de</th><th>Monto</th><th></th>
          </tr></thead><tbody>` +
          citas.map(c => `<tr>
              <td data-label="Folio">${esc(c.folio)}</td>
              <td data-label="Paciente">${esc(c.paciente)}</td>
              <td data-label="Doctor">${esc(c.doctor)}</td>
              <td data-label="Fecha">${esc(c.fecha_cita)}</td>
              <td data-label="Límite">${esc(c.limite_pago || '—')}</td>
              <td data-label="Monto">${esc(pesos(c.monto))}</td>
              <td><button class="boton exito chico" data-id="${esc(c.id_cita)}" data-folio="${esc(c.folio)}" data-monto="${esc(pesos(c.monto))}">Cobrar</button></td>
            </tr>`).join('') + '</tbody></table>';
      } catch (err) {
        lista.innerHTML = `<p>${esc(err.message)}</p>`;
      }
    }

    lista.addEventListener('click', async e => {
      const b = e.target.closest('button[data-id]');
      if (!b) return;
      if (!confirm(`¿Registrar el pago de ${b.dataset.monto} en efectivo para el folio ${b.dataset.folio}?`)) return;
      b.disabled = true;
      try {
        await postJSON(`${API}?action=cobrar`, { id_cita: b.dataset.id });
        aviso(`Pago registrado para el folio ${b.dataset.folio}.`, 'ok');
        const el = document.getElementById('aviso');
        const btnPdf = document.createElement('button');
        btnPdf.className = 'boton chico';
        btnPdf.style.marginLeft = '10px';
        btnPdf.textContent = 'Imprimir comprobante';
        btnPdf.onclick = () => descargarComprobante(b.dataset.id);
        el.appendChild(btnPdf);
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
