<?php
require_once __DIR__ . '/../php/auth.php';
requierePagina(ROL_RECEPCIONISTA);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Agendar cita — Recepción</title>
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
    <h1>Agendar una cita</h1>
    <p class="ayuda">Busca al paciente, elige doctor, fecha y hora. La cita queda pendiente de pago por 48 horas
      (se puede cobrar en <a href="cobrarRecepcionista.php">Cobrar citas</a>).</p>
    <div id="aviso" class="aviso"></div>

    <h3>1. Paciente</h3>
    <div class="fila">
      <div class="campo">
        <label for="buscar">Buscar por nombre, CURP o correo</label>
        <input type="search" id="buscar" placeholder="Escribe al menos 2 letras…" autocomplete="off">
      </div>
    </div>
    <div id="resultados"></div>
    <p id="pacienteElegido" class="ayuda"></p>

    <h3>2. Doctor y horario</h3>
    <form id="formCita">
      <div class="fila">
        <div class="campo">
          <label for="especialidad">Especialidad</label>
          <select id="especialidad" required>
            <option value="">-- Elige una especialidad --</option>
          </select>
        </div>
        <div class="campo">
          <label for="doctor">Doctor</label>
          <select id="doctor" required disabled>
            <option value="">-- Primero elige especialidad --</option>
          </select>
        </div>
      </div>
      <div class="fila">
        <div class="campo">
          <label for="fecha">Fecha</label>
          <input type="date" id="fecha" required>
        </div>
        <div class="campo">
          <label for="hora">Hora</label>
          <select id="hora" required></select>
        </div>
      </div>
      <button type="submit" class="boton" id="btnAgendar" disabled>Agendar cita</button>
    </form>
  </div>

  <script src="../js/recepcion.js"></script>
  <script>
    let idPaciente = null;
    const btn = document.getElementById('btnAgendar');
    const actualizarBoton = () => { btn.disabled = !idPaciente; };

    // --- Búsqueda de pacientes ---
    const resultados = document.getElementById('resultados');
    document.getElementById('buscar').addEventListener('input', debounce(async e => {
      const q = e.target.value.trim();
      if (q.length < 2) { resultados.innerHTML = ''; return; }
      try {
        const lista = await getJSON(`${API}?action=buscarPacientes&q=${encodeURIComponent(q)}`);
        if (!lista.length) {
          resultados.innerHTML = '<p class="ayuda">Sin resultados. Puedes darlo de alta desde la página de inicio.</p>';
          return;
        }
        resultados.innerHTML = `<table class="tabla"><thead><tr>
            <th>Nombre</th><th>CURP</th><th>Correo</th><th></th></tr></thead><tbody>` +
          lista.map(p => `<tr data-id="${esc(p.id_paciente)}">
            <td data-label="Nombre">${esc(p.nombre)}</td>
            <td data-label="CURP">${esc(p.curp)}</td>
            <td data-label="Correo">${esc(p.correo)}</td>
            <td><button type="button" class="boton chico" data-id="${esc(p.id_paciente)}" data-nombre="${esc(p.nombre)}">Elegir</button></td>
          </tr>`).join('') + '</tbody></table>';
      } catch (err) {
        resultados.innerHTML = `<p class="ayuda">${esc(err.message)}</p>`;
      }
    }));

    resultados.addEventListener('click', e => {
      const b = e.target.closest('button[data-id]');
      if (!b) return;
      idPaciente = b.dataset.id;
      resultados.querySelectorAll('tr').forEach(tr => tr.classList.toggle('seleccionado', tr.dataset.id === idPaciente));
      document.getElementById('pacienteElegido').innerHTML = `Paciente: <strong>${esc(b.dataset.nombre)}</strong>`;
      actualizarBoton();
    });

    // --- Especialidades y doctores (mismos endpoints que usa el paciente) ---
    const selEsp = document.getElementById('especialidad');
    const selDoc = document.getElementById('doctor');
    getJSON('../php/mainPaciente.php?action=getEspecialidades')
      .then(lista => lista.forEach(es => selEsp.add(new Option(es.nombre, es.id_especialidad))))
      .catch(err => aviso(err.message, 'error'));

    selEsp.addEventListener('change', async () => {
      selDoc.disabled = true;
      selDoc.innerHTML = '<option value="">Cargando…</option>';
      if (!selEsp.value) {
        selDoc.innerHTML = '<option value="">-- Primero elige especialidad --</option>';
        return;
      }
      try {
        const docs = await getJSON(`../php/mainPaciente.php?action=getDoctores&id_especialidad=${selEsp.value}`);
        selDoc.innerHTML = docs.length
          ? '<option value="">-- Elige doctor --</option>'
          : '<option value="">No hay doctores activos</option>';
        docs.forEach(d => selDoc.add(new Option(`${d.nombre} ${d.ap_paterno} ${d.ap_materno}`, d.cedula)));
        selDoc.disabled = !docs.length;
      } catch (err) {
        selDoc.innerHTML = '<option value="">Error al cargar doctores</option>';
      }
    });

    // --- Fecha (48 h a 3 meses) y horas (8:00 a 17:00) ---
    const fecha = document.getElementById('fecha');
    const fmt = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    const min = new Date(Date.now() + 48 * 3600 * 1000);
    const max = new Date(); max.setMonth(max.getMonth() + 3);
    fecha.min = fmt(min);
    fecha.max = fmt(max);
    const selHora = document.getElementById('hora');
    for (let h = 8; h <= 17; h++) {
      const v = `${String(h).padStart(2, '0')}:00`;
      selHora.add(new Option(v, v));
    }

    // --- Enviar ---
    document.getElementById('formCita').addEventListener('submit', async e => {
      e.preventDefault();
      if (!idPaciente) { aviso('Primero elige un paciente.', 'error'); return; }
      btn.disabled = true;
      try {
        const r = await postJSON(`${API}?action=agendar`, {
          id_paciente: idPaciente,
          id_medico: selDoc.value,
          fecha_cita: fecha.value,
          hora_cita: selHora.value
        });
        aviso(r.message, 'ok');
        e.target.reset();
        selDoc.disabled = true;
      } catch (err) {
        aviso(err.message, 'error');
      } finally {
        actualizarBoton();
      }
    });
  </script>
</body>
</html>
