// recepcion.js — utilidades compartidas por las páginas de la recepcionista.

const API = '../php/recepcion.php';

/** Escapa texto antes de meterlo en innerHTML (evita inyección de HTML). */
function esc(v) {
  return String(v ?? '').replace(/[&<>"']/g,
    c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

async function getJSON(url) {
  const r = await fetch(url, { credentials: 'include' });
  const data = await r.json().catch(() => ({}));
  if (!r.ok || data.error) throw new Error(data.error || `Error HTTP ${r.status}`);
  return data;
}

async function postJSON(url, campos) {
  const r = await fetch(url, {
    method: 'POST',
    credentials: 'include',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: new URLSearchParams(campos)
  });
  const data = await r.json().catch(() => ({}));
  if (!r.ok || data.error) throw new Error(data.error || `Error HTTP ${r.status}`);
  return data;
}

function aviso(texto, tipo = 'ok') {
  const el = document.getElementById('aviso');
  el.textContent = texto;
  el.className = 'aviso ' + tipo;
  el.scrollIntoView({ behavior: 'smooth', block: 'center' });
}

/** Ejecuta fn cuando el usuario deja de teclear (para búsquedas). */
function debounce(fn, ms = 350) {
  let t;
  return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
}

/** Descarga el comprobante PDF de una cita (abre recibo.php en otra pestaña). */
function descargarComprobante(idCita) {
  const form = document.createElement('form');
  form.method = 'POST';
  form.action = '../php/recibo.php';
  form.target = '_blank';
  for (const [name, value] of Object.entries({ id_cita: idCita, modo: 'ver' })) {
    const i = document.createElement('input');
    i.type = 'hidden'; i.name = name; i.value = value;
    form.appendChild(i);
  }
  document.body.appendChild(form);
  form.submit();
  form.remove();
}
