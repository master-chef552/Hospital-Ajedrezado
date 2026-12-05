<?php
require_once __DIR__ . '/../php/auth.php';
requierePagina();
$inicio = paginaInicioRol((int)$_SESSION['id_tipo_usuario']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mi perfil</title>
  <link rel="icon" href="../imagenes/kaguyafondo.jpg" type="image/png">
  <link rel="stylesheet" href="../css/perfil.css">
</head>
<body>
  <!-- Navbar -->
  <div class="navbar">
    <a href="<?= $inicio ?>" class="color">
      <div class="hospital-name">Hospital Ajedrezado</div>
    </a>
    <div class="profile-button">
      <a href="../php/logout.php" class="logout">Cerrar sesión</a>
    </div>
  </div>

  <!-- Contenedor principal -->
  <div class="profile-container">
    <h1 id="titulo">Mi perfil</h1>
    <div class="profile-details">
      <div class="profile-photo">
        <img src="../imagenes/sesion.png" alt="Foto de perfil">
      </div>
      <div class="profile-info">
        <table id="tablaPerfil">
          <tr>
            <th>Nombre completo:</th>
            <td id="td-nombre">Cargando…</td>
          </tr>
          <tr>
            <th>Fecha de nacimiento:</th>
            <td id="td-fecha_nacimiento">Cargando…</td>
          </tr>
          <tr>
            <th>Correo:</th>
            <td id="td-correo">Cargando…</td>
          </tr>
          <tr>
            <th>Teléfono:</th>
            <td id="td-telefono">Cargando…</td>
          </tr>
        </table>
      </div>
    </div>
    <div class="profile-footer">
      <a href="<?= $inicio ?>">← Volver al inicio</a>
    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const esc = v => String(v ?? '').replace(/[&<>"']/g,
        c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

      fetch('../php/perfil.php', { credentials: 'include' })
        .then(res => res.ok ? res.json() : Promise.reject(res.statusText))
        .then(u => {
          document.getElementById('titulo').textContent = `Perfil del ${u.rol}`;
          document.getElementById('td-nombre').textContent =
            `${u.nombre} ${u.ap_paterno} ${u.ap_materno}`;
          const [a, m, d] = (u.fecha_nacimiento || '').split('-');
          document.getElementById('td-fecha_nacimiento').textContent = a ? `${d}/${m}/${a}` : '—';
          document.getElementById('td-correo').textContent = u.correo;
          document.getElementById('td-telefono').textContent = u.telefono;

          const tabla = document.getElementById('tablaPerfil');
          for (const [k, v] of Object.entries(u.extra || {})) {
            tabla.insertAdjacentHTML('beforeend', `<tr><th>${esc(k)}:</th><td>${esc(v)}</td></tr>`);
          }
        })
        .catch(err => {
          console.error('Error cargando perfil:', err);
          document.querySelectorAll('.profile-info td').forEach(td => td.textContent = '—');
        });
    });
  </script>
</body>
</html>
