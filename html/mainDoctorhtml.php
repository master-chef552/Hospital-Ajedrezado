<?php
require_once __DIR__ . '/../php/auth.php';
requierePagina(ROL_DOCTOR);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Hospital Ajedrezado</title>
  <link rel="icon" href="../imagenes/kaguyafondo.jpg" type="image/png">
  <link rel="stylesheet" href="../css/mainDoctor.css">
</head>
<body>
  

    <!-- Navbar -->
    <div class="navbar">
      <a href="mainDoctorhtml.php" class="color">
        <div class="hospital-name">Hospital Ajedrezado</div>
      </a>
      <div class="profile-button">
        <a href="../php/logout.php" class="logout">Cerrar sesión</a>
        <a href="perfil.php">
          <img src="../imagenes/sesion.png" alt="Perfil">
        </a>
      </div>
    </div>

    <!-- Bienvenida -->
    <div class="welcome">
      <h1>Bienvenido</h1>
      <p id="aviso" class="aviso" style="display:none;"></p>
    </div>

    <!-- Agenda -->
    <div class="agenda">
      <h3>Agenda</h3>

      <div class="botones">
            <p>Citas</p>
             <button type="button" id="btn-pendientes" class="disenio">Pendientes</button>
             <button type="button" id="btn-atendidas" class="disenio">Atendidas</button>
          </div>

      <div class="agenda-citasDatos">
        <div class="agenda-citas" id="agenda-citas">
          <!-- Aquí se mostrarán los id de las citas -->
          
        </div>

        
        <div class="agenda-datos" id ="agenda-datos">
          <!-- Aqui se mostraran los datos de las citas -->
        </div>
      </div>

      <div class="agenda-footer" id="agenda-footer">
        <!-- aqui van los botones para atender o cancelar una cita --> 
      </div>
    </div> <!-- fin del div .agenda -->



    <!-- Historial del paciente -->
    <div class="historialPaciente" id="historialPaciente">
      <h3>Historial del paciente</h3>
      <div class="infoPaciente">
        <!-- Historial medico del paciente -->
      </div>
      
    </div>



    <script>
let todasLasCitas = [];

const esc = v => String(v ?? '').replace(/[&<>"']/g,
  c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

const fetchJSON = url => fetch(url, { credentials: 'include' }).then(async r => {
  const data = await r.json().catch(() => ({}));
  if (!r.ok) throw new Error(data.error || `Error HTTP ${r.status}`);
  return data;
});

// Avisos que regresa el servidor (?cancelada=1, ?error=1, ?finalizada=1, ?falta=1)
(function () {
  const q = new URLSearchParams(location.search);
  const aviso = document.getElementById('aviso');
  const msgs = {
    cancelada: ['Se envió la solicitud de cancelación a recepción.', 'ok'],
    finalizada: ['La cita se finalizó y la receta quedó registrada.', 'ok'],
    falta: ['Se registró la inasistencia del paciente.', 'ok'],
    error: ['No se pudo completar la acción.', 'error']
  };
  for (const k in msgs) {
    if (q.has(k)) {
      aviso.textContent = msgs[k][0];
      aviso.className = 'aviso ' + msgs[k][1];
      aviso.style.display = 'block';
    }
  }
})();

document.addEventListener("DOMContentLoaded", () => {
  fetchJSON("../php/mainDoctor.php")
    .then(data => {
      todasLasCitas = data;
      mostrarLista('pendientes');   // al entrar se ven directo las pendientes
    })
    .catch(err => {
      document.getElementById("agenda-citas").innerHTML = `<p>${esc(err.message)}</p>`;
    });
});

// tipo = 'pendientes' (pagadas, por atender) o 'atendidas'
function mostrarLista(tipo) {
  const citasDiv = document.getElementById("agenda-citas");
  const botones  = document.getElementById("agenda-footer");
  document.getElementById("agenda-datos").innerHTML = "";
  document.querySelector("#historialPaciente .infoPaciente").innerHTML = "";
  botones.innerHTML = "";

  const estado = tipo === 'atendidas' ? 6 : 2;
  const lista  = todasLasCitas.filter(c => Number(c.id_estado_cita) === estado);

  if (lista.length === 0) {
    citasDiv.innerHTML = `<p>No hay citas ${tipo === 'atendidas' ? 'atendidas' : 'pendientes'}.</p>`;
    return;
  }

  let html = `<table class="citas-table">
    <thead><tr><th>${tipo === 'atendidas' ? 'Citas atendidas' : 'Próximas citas'}</th></tr></thead><tbody>`;
  lista.forEach(c => {
    html += `<tr><td style="text-align:center;">
      <button type="button" class="disenio btn-cita" data-idcita="${esc(c.id_cita)}" data-idpaciente="${esc(c.id_paciente)}">
        ${esc(c.fecha_cita)} — ${esc(c.nombrePaciente)}
      </button></td></tr>`;
  });
  citasDiv.innerHTML = html + `</tbody></table>`;

  citasDiv.querySelectorAll(".btn-cita").forEach(btn => {
    btn.addEventListener("click", () => {
      const idCita = btn.dataset.idcita;
      const idPaciente = btn.dataset.idpaciente;
      mostrarDatosCita(idCita);

      if (tipo === 'pendientes') {
        botones.innerHTML = `
          <form method="POST" action="../php/mainDoctor.php" style="display:inline;"
                onsubmit="return confirm('¿Solicitar la cancelación de esta cita?');">
            <input type="hidden" name="action" value="cancelarCita">
            <input type="hidden" name="id_cita" value="${esc(idCita)}">
            <button type="submit" class="disenio">Solicitar cancelación</button>
          </form>
          <form method="POST" action="atenderhtml.php" style="display:inline;">
            <input type="hidden" name="id_paciente" value="${esc(idPaciente)}">
            <input type="hidden" name="id_cita" value="${esc(idCita)}">
            <button type="submit" class="disenio1">Atender cita</button>
          </form>`;
      } else {
        botones.innerHTML = `<p>Cita atendida</p>`;
      }
    });
  });
}

// Datos de la cita seleccionada + historial del paciente
function mostrarDatosCita(id_cita) {
  const datosDiv = document.getElementById("agenda-datos");
  datosDiv.innerHTML = "<p>Cargando…</p>";

  fetchJSON(`../php/mainDoctor.php?action=getInfoCita&id_cita=${encodeURIComponent(id_cita)}`)
    .then(cita => {
      datosDiv.innerHTML = `
        <table class="datos-cita-table">
          <thead><tr><th colspan="2">Datos de la cita</th></tr></thead>
          <tbody>
            <tr><td><strong>Paciente:</strong></td><td>${esc(cita.nombrePaciente)}</td></tr>
            <tr><td><strong>Folio:</strong></td><td>${esc(cita.folio)}</td></tr>
            <tr><td><strong>Fecha:</strong></td><td>${esc(cita.fecha_cita)}</td></tr>
            <tr><td><strong>Consultorio:</strong></td><td>${esc(cita.numero_consultorio)}</td></tr>
          </tbody>
        </table>`;
      mostrarHistorial(cita.id_paciente);
    })
    .catch(err => { datosDiv.innerHTML = `<p>${esc(err.message)}</p>`; });
}

function mostrarHistorial(id_paciente) {
  const div = document.querySelector("#historialPaciente .infoPaciente");
  div.innerHTML = "<p>Cargando historial…</p>";

  fetchJSON(`../php/mainDoctor.php?action=getHistorialPaciente&id_paciente=${encodeURIComponent(id_paciente)}`)
    .then(historial => {
      if (!historial.length) {
        div.innerHTML = "<p>Este paciente aún no tiene consultas registradas.</p>";
        return;
      }
      let html = `<table class="datos-cita-table"><tbody>`;
      historial.forEach(item => {
        html += `
          <tr><td><strong>Fecha:</strong></td><td>${esc(item.fecha_movimiento)}</td></tr>
          <tr><td><strong>Doctor:</strong></td><td>${esc(item.nombre_doctor)} (${esc(item.especialidad)})</td></tr>
          <tr><td><strong>Consultorio:</strong></td><td>${esc(item.consultorio)}</td></tr>
          <tr><td><strong>Diagnóstico:</strong></td><td>${esc(item.diagnostico)}</td></tr>
          ${item.medicamento ? `<tr><td><strong>Medicamento:</strong></td><td>${esc(item.medicamento)} — ${esc(item.dosis)}</td></tr>` : ''}
          ${item.observaciones ? `<tr><td><strong>Observaciones:</strong></td><td>${esc(item.observaciones)}</td></tr>` : ''}
          <tr><td colspan="2"><hr></td></tr>`;
      });
      div.innerHTML = html + `</tbody></table>`;
    })
    .catch(err => { div.innerHTML = `<p>${esc(err.message)}</p>`; });
}

document.getElementById("btn-atendidas").addEventListener("click", () => mostrarLista('atendidas'));
document.getElementById("btn-pendientes").addEventListener("click", () => mostrarLista('pendientes'));
</script>

    
</body>
</html>
