<?php
require_once __DIR__ . '/../php/auth.php';
requierePagina(ROL_RECEPCIONISTA);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sistema de Recepcionista</title>
  <link rel="icon" href="../imagenes/kaguyafondo.jpg" type="image/png">
  <link rel="stylesheet" href="../css/mainRecepcionista.css">
</head>
<body>

  <!-- Navbar -->
    <div class="navbar">
      <a href="mainRecepcionistahtml.php" class="color">
        <div class="hospital-name">Hospital Ajedrezado</div>
      </a>
      <div class="profile-button">
        <a href="../php/logout.php" class="logout">Cerrar sesión</a>
        <a href="perfil.php">
          <img src="../imagenes/sesion.png" alt="Perfil">
        </a>
      </div>
    </div>

  <div class="welcome">
    <h1>Bienvenido al sistema de Recepcionista</h1>
    <p id="aviso" class="aviso" style="display:none;"></p>
  </div>

  <div class="creaPerfil">
    <h4>Cree un perfil</h4>

    <form action="../php/registroRecep.php" method="post">
      <!-- Primera fila -->
      <div class="fila">
        <div class="caja">
          <h5>Tipo de usuario</h5>
          <select id="tipoUsuario" name="tipoUsuario">
            <option value="paciente">Paciente</option>
            <option value="empleado">Empleado</option>
          </select>
        </div>
        <div class="caja">
          <h5>Nombre</h5>
          <input type="text" id="nombre" name="nombre" placeholder="Ingrese el nombre" required>
        </div>
        <div class="caja">
          <h5>Apellido Paterno</h5>
          <input type="text" id="apellidoPaterno" name="apellidoPaterno" placeholder="Ingrese el apellido paterno" required>
        </div>
        <div class="caja">
          <h5>Apellido Materno</h5>
          <input type="text" id="apellidoMaterno" name="apellidoMaterno" placeholder="Ingrese el apellido materno" required>
        </div>
        <div class="caja">
          <h5>Fecha de Nacimiento</h5>
          <input type="date" id="fechaDeNacimiento" name="fechaDeNacimiento" required>
        </div>
      </div>

      <!-- Segunda fila -->
      <div class="fila">
        <div class="caja">
          <h5>Teléfono</h5>
          <input type="tel" id="telefono" name="telefono" placeholder="Ingrese el teléfono" required>
        </div>
        <div class="caja">
          <h5>Nombre de Usuario</h5>
          <input type="text" id="nombreDeUsuario" name="nombreDeUsuario" placeholder="Ingrese el nombre de usuario" required>
        </div>
        <div class="caja">
          <h5>Correo Electrónico</h5>
          <input type="email" id="correo" name="correo" placeholder="Ingrese el correo" required>
        </div>
        <div class="caja">
          <h5>Contraseña</h5>
          <input type="password" id="contrasena" name="contrasena" placeholder="Ingrese la contraseña" required>
        </div>
        <div class="caja">
          <h5>Confirmar contraseña</h5>
          <input type="password" id="contrasena2" name="contrasena2" placeholder="Confirme la contraseña" required>
        </div>
      </div>

      <!-- Tercera fila: sólo si empleado -->
      <div class="fila">
        <div class="caja" id="cont-tipoEmpleado" style="display: none;">
          <h5>¿Qué tipo de empleado?</h5>
          <select id="tipoEmpleado" name="tipoEmpleado">
            <option value="">-- Seleccione --</option>
            <option value="Recepcionista">Recepcionista</option>
            <option value="Doctor">Doctor</option>
          </select>
        </div>

        <div class="caja" id="cont-curp">
          <h5>CURP del paciente</h5>
          <input type="text" id="curp" name="curp" maxlength="18" placeholder="Ingrese la CURP" style="text-transform:uppercase">
        </div>

        <div class="caja" id="cont-sueldo" style="display: none;">
          <h5>Sueldo:</h5>
          <input type="number" id="sueldo" name="sueldo" min="0" step="0.01" placeholder="Ingrese el sueldo del empleado">
        </div>

        <div class="caja" id="cont-rfc" style="display: none;">
          <h5>RFC:</h5>
          <input type="text" id="rfc" name="rfc" maxlength="13" placeholder="Ingrese el RFC del empleado" style="text-transform:uppercase">
        </div>
      </div>
        <div class="fila">  
          <!-- createPerfil.html (fragmento modificado) -->
          <div class="caja" id="cont-especialidad" style="display: none;">
              <h5>¿Qué especialidad?</h5>
              <select id="especialidad" name="especialidad">
                <option value="">-- Seleccione --</option>
                <option value="Cardiología">Cardiología</option>
                <option value="Dermatología">Dermatología</option>
                <option value="Ginecología">Ginecología</option>
                <option value="Medicina General">Medicina General</option>
                <option value="Nefrología">Nefrología</option>
                <option value="Nutriología">Nutriología</option>
                <option value="Oftalmología">Oftalmología</option>
                <option value="Oncología">Oncología</option>
                <option value="Ortopedia">Ortopedia</option>
                <option value="Pediatría">Pediatría</option>
              </select>
          </div>

          <div class="caja" id="cont-cedula" style="display: none;">
            <h5>Cedula del doctor</h5>
            <input type="text" id="cedulaDoctor" name="cedulaDoctor" placeholder="Ingrese la cédula del doctor">
          </div>

          <button type="submit" class="boton">Crear Perfil</button>

        </div>


    </form>
  </div>

 <div class="funcionExtraP">
    <div class="funcionExtra">
      <h4>Agendar una cita</h4>
      <a href="agendarRecepcionista.php"><button class="boton">Agendar</button></a>
    </div>
    <div class="funcionExtra">
      <h4>Cancelar una cita</h4>
      <a href="cancelarRecepcionista.php"><button class="boton">Cancelar</button></a>
    </div>
    <div class="funcionExtra">
      <h4>Cobrar citas</h4>
      <a href="cobrarRecepcionista.php"><button class="boton">Cobrar</button></a>
    </div>
    <div class="funcionExtra">
      <h4>Dar de baja un Doctor</h4>
      <a href="darBajaDoctorhtml.php"><button class="boton">Dar de baja</button></a>
    </div>
  </div>

  <script>
    const tipoUsuario  = document.getElementById('tipoUsuario');
    const tipoEmpleado = document.getElementById('tipoEmpleado');
    const mostrar = (id, visible) => {
      document.getElementById(id).style.display = visible ? 'flex' : 'none';
    };

    function actualizarCampos() {
      const esEmpleado = tipoUsuario.value === 'empleado';
      const esDoctor   = esEmpleado && tipoEmpleado.value === 'Doctor';
      mostrar('cont-curp', !esEmpleado);
      mostrar('cont-tipoEmpleado', esEmpleado);
      mostrar('cont-sueldo', esEmpleado);
      mostrar('cont-rfc', esEmpleado);
      mostrar('cont-especialidad', esDoctor);
      mostrar('cont-cedula', esDoctor);
      // Sólo son obligatorios los campos que se ven
      document.getElementById('curp').required         = !esEmpleado;
      tipoEmpleado.required                            = esEmpleado;
      document.getElementById('sueldo').required       = esEmpleado;
      document.getElementById('rfc').required          = esEmpleado;
      document.getElementById('especialidad').required = esDoctor;
      document.getElementById('cedulaDoctor').required = esDoctor;
      if (!esEmpleado) tipoEmpleado.value = '';
    }
    tipoUsuario.addEventListener('change', actualizarCampos);
    tipoEmpleado.addEventListener('change', actualizarCampos);
    actualizarCampos();

    document.querySelector('.creaPerfil form').addEventListener('submit', e => {
      if (document.getElementById('contrasena').value !== document.getElementById('contrasena2').value) {
        e.preventDefault();
        alert('Las contraseñas no coinciden.');
      }
    });

    // Aviso de éxito / error que regresa registroRecep.php
    (function () {
      const q = new URLSearchParams(location.search);
      const aviso = document.getElementById('aviso');
      if (q.get('user_created') === '1') {
        aviso.textContent = 'Perfil creado correctamente.';
        aviso.className = 'aviso ok';
      } else if (q.get('error')) {
        aviso.textContent = q.get('error');
        aviso.className = 'aviso error';
      } else {
        return;
      }
      aviso.style.display = 'block';
    })();
  </script>
</body>
</html>
