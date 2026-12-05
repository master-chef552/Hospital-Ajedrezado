<?php
require_once __DIR__ . '/../php/auth.php';
requierePagina(ROL_RECEPCIONISTA);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dar de baja a un doctor</title>
  <link rel="icon" href="../imagenes/kaguyafondo.jpg" type="image/png">
  <link rel="stylesheet" href="../css/darBajaDoc.css">
</head>
<body>
  <!-- Barra de navegación -->
  <div class="navbar">
      <a href="mainRecepcionistahtml.php" class="color"><div class="hospital-name">Hospital Ajedrezado</div></a>
    <div class="profile-button">
        <a href="mainRecepcionistahtml.php"><img src="../imagenes/sesion.png" alt="Inicio"></a>
    </div>
  </div>



  <div class="contenedor">
  <div class="baja-doctor-box">
    <input type="text" id="cedulaDoctor" placeholder="Ingresar cédula" class="input-cedula" required>
    <button id="buscarDoctor" class="btn-buscar">Buscar Doctor</button>

    <div id="infoDoctor" class="info-doctor">
      <!-- Aquí se mostrará la información del doctor -->
    </div>

    <button class="btn-baja">Dar de baja doctor</button>
  </div>
</div>



 <!-- Script de búsqueda -->
  <script>
  let doctorData = null;
  const esc = v => String(v ?? '').replace(/[&<>"']/g,
    c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

  document.getElementById('buscarDoctor').addEventListener('click', () => {
    const cedula = document.getElementById('cedulaDoctor').value.trim();
    const infoDiv = document.getElementById('infoDoctor');
    infoDiv.textContent = 'Buscando…';

    if (!cedula) {
      infoDiv.innerHTML = '<p>Por favor ingresa una cédula.</p>';
      return;
    }

    fetch('../php/darBaja.php?action=buscar', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ cedula })
    })
    .then(res => res.json())
    .then(data => {
      if (data.error) {
        infoDiv.innerHTML = `<p style="color:red;">${esc(data.error)}</p>`;
        doctorData = null;
      } else {
        doctorData = data;
        infoDiv.innerHTML = `
          <p><strong>Cédula:</strong> ${esc(data.cedula)}</p>
          <p><strong>Nombre:</strong> ${esc(data.nombre)}</p>
          <p><strong>Teléfono:</strong> ${esc(data.telefono)}</p>
          <p><strong>Fecha de nacimiento:</strong> ${esc(data.fecha_nac)}</p>
          <p><strong>Estatus:</strong> ${esc(data.estatus)}</p>
          <p><strong>Citas pendientes:</strong> ${data.pendientes === 'si' ? 'Sí' : 'No'}</p>
        `;
      }
    })
    .catch(err => {
      console.error(err);
      infoDiv.textContent = 'Ocurrió un error al buscar.';
      doctorData = null;
    });
  });

  document.querySelector('.btn-baja').addEventListener('click', () => {
    const infoDiv = document.getElementById('infoDoctor');
    if (!doctorData) {
      alert('Primero debes buscar un doctor.');
      return;
    }
    if (doctorData.pendientes === 'si') {
      alert('No puedes dar de baja: aún tiene citas pendientes.');
      return;
    }

    if (!confirm(`¿Dar de baja al doctor ${doctorData.nombre}? Ya no podrá iniciar sesión ni recibir citas.`)) return;

    // Si no hay pendientes, procedemos a dar de baja
    fetch('../php/darBaja.php?action=darBaja', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: new URLSearchParams({ cedula: doctorData.cedula })
    })
    .then(res => res.json())
    .then(resp => {
      if (resp.error) {
        infoDiv.innerHTML = `<p style="color:red;">${esc(resp.error)}</p>`;
      } else {
        infoDiv.innerHTML = `<p style="color:green;">${esc(resp.message || 'Doctor dado de baja exitosamente.')}</p>`;
        doctorData = null;
      }
    })
    .catch(err => {
      console.error(err);
      infoDiv.textContent = 'Ocurrió un error al dar de baja.';
    });
  });
</script>



 
</body>
</html>

