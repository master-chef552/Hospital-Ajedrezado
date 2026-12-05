<?php
require_once __DIR__ . '/../php/auth.php';
requierePagina(ROL_PACIENTE);
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Pagina de citas</title>
  <link rel="icon" href="../imagenes/kaguyafondo.jpg" type="image/png">
  <link rel="stylesheet" href="../css/mainPaciente.css">
</head>
<body>
  <div class="wrapper">
    <!-- Navbar -->
    <div class="navbar">
      <a href="mainPacientehtml.php" class="color">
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
    </div>

    <div class="windows">
      <!-- Ver mis citas -->
      <div class="expandable-window" style="max-height: 1000px; padding: 1rem;">
        <div class="window-header">Ver mis citas</div>
        <div class="window-content" id="citasContainer">
          <p>Cargando tus citas…</p>
        </div>
      </div>

      <!-- Agendar nuevas citas -->
      <div class="expandable-window" style="max-height: 1000px; padding: 1rem;">
        <div class="window-header">Agendar nuevas citas</div>
        <div class="window-content">

          <div class="panel-body"> 

          <form id="agendarCitaForm" action="../php/mainPaciente.php?action=agendarCita" method="post">
            <div class="form-group">
            <label for="especialidadSelect">Selecciona especialidad:</label>
            <select id="especialidadSelect" required>
              <option value="">-- Elige una especialidad --</option>
            </select>
            </div>

            <div class="form-group">
            <label for="doctorSelect">Selecciona doctor:</label>
            <select name="id_medico" id="doctorSelect" required disabled>
              <option value="">-- Primero selecciona especialidad --</option>
            </select>
            </div>

            <div class="form-group-inline">
            <label for="fechaCita">Fecha de la cita:</label>
            <input type="date" id="fechaCita" name="fecha_cita" required>
            </div>

            <div class="form-group">
            <label for="horaCita">Hora de la cita:</label>
            <input type="time" step="3600" min="08:00" max="17:00" id="horaCita" name="hora_cita" value="12:00" required>
            </div>

            <button type="submit">Solicitar cita</button>
            <p id="errorServidor" style="color: red; font-size: 14px; display: none;"></p>
          </form>
         </div>
        </div>
      </div>
    </div>
  </div>

  <script>
  document.addEventListener('DOMContentLoaded', () => {
    // 1) Toggle de las ventanas
    document.querySelectorAll('.expandable-window .window-header').forEach(h => {
      h.addEventListener('click', () => {
        const c = h.nextElementSibling;
        c.style.maxHeight = c.style.maxHeight && c.style.maxHeight !== "0px"
          ? "0px"
          : c.scrollHeight + "px";
      });
    });

    // 2) Rango de fecha (48h–3m)
    (function(){
      const f = document.getElementById('fechaCita');
      const now = new Date();
      const min = new Date(now.getTime() + 48*3600*1000);
      const max = new Date(); max.setMonth(max.getMonth()+3);
      const fmt = d => `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`;
      f.min = fmt(min);
      f.max = fmt(max);
      document.getElementById('agendarCitaForm')
        .addEventListener('submit', e => {
          // Comparación de texto AAAA-MM-DD (evita el desfase de zona horaria de new Date())
          if (f.value < f.min || f.value > f.max) {
            e.preventDefault();
            alert("La fecha debe ser entre 48 hrs y 3 meses desde hoy.");
          }
        });
    })();

    // 3) Mostrar mensaje de éxito / error según ?success= / ?error=
    (function(){
      const q = new URLSearchParams(location.search);
      const p = document.getElementById('errorServidor');
      if (q.get('success') === '1') {
        p.textContent = 'Cita registrada. Tienes 48 horas para pagarla desde "Ver mis citas".';
        p.style.color = 'green';
        p.style.display = 'block';
        return;
      }
      const err = q.get('error');
      if (!err) return;
      const msgs = {
        '1':'Debe completar todos los campos.',
        '2':'La fecha debe estar entre 48 horas y 3 meses a partir de hoy.',
        '3':'Horario fuera del horario de atención del doctor.',
        '4':'Ya tienes una cita activa con este doctor.',
        '5':'El doctor no está disponible en ese horario.',
        '6':'No se pudo registrar la cita. Intenta de nuevo.',
        '7':'Las citas sólo se agendan de lunes a viernes.'
      };
      p.textContent = msgs[err] || 'Error desconocido.';
      p.style.display = 'block';
    })();

    // Utilidades
    const fetchJSON = url => fetch(url, { credentials: 'include' })
      .then(r => r.ok ? r.json() : Promise.reject(r.statusText));
    const esc = v => String(v ?? '').replace(/[&<>"']/g,
      c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    // 4) Cargar y mostrar citas
    function cargarCitas() {
      fetchJSON('../php/mainPaciente.php?action=getCitas')
        .then(showCitas)
        .catch(err => {
          document.getElementById('citasContainer')
            .innerHTML = `<p style="color:red;">No se pudieron cargar tus citas (${esc(err)}).</p>`;
        });
    }
    cargarCitas();

    function showCitas(data) {
      const ct = document.getElementById('citasContainer');
      if (!data.length) {
        ct.innerHTML = "<p>No tienes citas registradas.</p>";
        return;
      }

      let html = `<table class="citas-table">
        <thead><tr>
          <th>Folio</th><th>Doctor</th><th>Fecha</th><th>Hora</th><th>Estado</th><th>Especialidad</th><th></th>
        </tr></thead><tbody>`;

      data.forEach(r => {
        const [fecha, time] = r.fecha_cita.split(' ');
        const hora = (time || '').slice(0, 5);
        let boton = '';
        if (r.id_estado_cita == 1) {
          boton = `<button type="button" class="boton" data-id="${esc(r.id_cita)}" data-modo="pagar">Pagar $500</button>`;
        } else if ([2, 6].includes(Number(r.id_estado_cita))) {
          boton = `<button type="button" class="boton2" data-id="${esc(r.id_cita)}" data-modo="ver">Comprobante</button>`;
        }

        html += `<tr>
          <td data-label="Folio">${esc(r.folio)}</td>
          <td data-label="Doctor">${esc(r.nombre_doctor + ' ' + r.apellido_doctor)}</td>
          <td data-label="Fecha">${esc(fecha)}</td>
          <td data-label="Hora">${esc(hora)}</td>
          <td data-label="Estatus">${esc(r.estado_cita)}</td>
          <td data-label="Especialidad">${esc(r.nombre_especialidad)}</td>
          <td data-label="">${boton}</td>
        </tr>`;
      });

      ct.innerHTML = html + `</tbody></table>`;
    }

    // Pagar / descargar comprobante: se manda sólo el id de la cita;
    // el servidor saca todos los datos de la base.
    document.addEventListener('click', e => {
      const btn = e.target.closest('[data-modo]');
      if (!btn) return;
      if (btn.dataset.modo === 'pagar' &&
          !confirm('¿Confirmas el pago de $500.00 MXN por esta cita?')) return;

      const form = document.createElement('form');
      form.method = 'POST';
      form.action = '../php/recibo.php';
      for (const [name, value] of Object.entries({ id_cita: btn.dataset.id, modo: btn.dataset.modo })) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;
        form.appendChild(input);
      }
      document.body.appendChild(form);
      form.submit();
      form.remove();
      // El PDF se descarga sin salir de la página; recargamos la tabla para ver el nuevo estado.
      if (btn.dataset.modo === 'pagar') setTimeout(cargarCitas, 1500);
    });

    // 5) Cargar especialidades
    const selEsp = document.getElementById('especialidadSelect');
    fetchJSON('../php/mainPaciente.php?action=getEspecialidades')
      .then(data => {
        data.forEach(es => selEsp.add(new Option(es.nombre, es.id_especialidad)));
      })
      .catch(console.error);

    // 6) Al cambiar especialidad, cargar doctores
    const selDoc = document.getElementById('doctorSelect');
    selEsp.addEventListener('change', () => {
      const id = selEsp.value;
      selDoc.disabled = true;
      selDoc.innerHTML = '<option>Cargando…</option>';
      if (!id) {
        selDoc.innerHTML = '<option>-- Primero selecciona especialidad --</option>';
        return;
      }
      fetchJSON(`../php/mainPaciente.php?action=getDoctores&id_especialidad=${id}`)
        .then(data => {
          selDoc.innerHTML = '<option value="">-- Elige doctor --</option>';
          data.forEach(d => {
          const texto = `${d.nombre} ${d.ap_paterno} ${d.ap_materno}`;
          selDoc.add(new Option(texto, d.cedula)); 
      });
selDoc.disabled = false;

        })
        .catch(_ => {
          selDoc.innerHTML = '<option>Error cargando doctores</option>';
        });
    });
  });
  </script>
  
</body>
</html>
