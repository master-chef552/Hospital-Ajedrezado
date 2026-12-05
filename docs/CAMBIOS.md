# Cambios realizados al proyecto

Este documento explica qué se corrigió, qué se agregó y qué hay que hacer para que el proyecto funcione después de los cambios.

## Antes de usar el proyecto

1. **Cambiar la contraseña del usuario `nicolas` en SQL Server.** Estaba escrita en `php/conexion.php` dentro de un repositorio público y sigue visible en el historial de commits.
2. Copiar `php/config.example.php` como `php/config.php` y poner ahí el servidor, la base de datos, el usuario y la contraseña. Ese archivo está en `.gitignore`, así que no se sube a GitHub.
3. Ejecutar una vez en la base de datos:
   ```sql
   ALTER TABLE usuario ALTER COLUMN contrasena VARCHAR(255) NOT NULL;
   ```
   Las contraseñas cifradas miden 60 caracteres. Las cuentas que ya existían siguen funcionando y su contraseña se cifra sola la primera vez que inician sesión.

---

## 1. Errores corregidos

### Doctor
| Problema | Causa | Solución |
|---|---|---|
| El historial del paciente nunca aparecía | En `mainDoctorhtml.php` se usaba la variable `item` fuera del `forEach`, lo que lanzaba un error de JavaScript | Se reescribió la función `mostrarHistorial` para recorrer bien el historial |
| Al hacer clic en una cita atendida no se mostraban sus datos | `mostrarDatosCita` recibía el objeto completo de la cita en lugar de su id | Se pasa el id; las citas pendientes y atendidas usan la misma función `mostrarLista` |
| "Solicitar cancelación" mostraba texto JSON en pantalla | `mainDoctor.php` imprimía JSON y luego intentaba redirigir (la redirección ya no funcionaba) | Ahora sólo redirige y la agenda muestra un aviso |
| Un paciente sin historial aparecía como error 404 | El endpoint respondía con error cuando la lista estaba vacía | Responde con una lista vacía y se muestra "aún no tiene consultas" |
| Después de finalizar una cita o marcar una falta no pasaba nada | Sólo se mostraba un `alert` | Regresa a la agenda con un aviso de éxito |
| El botón "atrás" del navegador estaba bloqueado en la página de atender | Un truco con `history.pushState` | Se quitó |

### Paciente
| Problema | Causa | Solución |
|---|---|---|
| El botón "Pagar" no funcionaba en servidores Linux | Llamaba a `reciboPDF.php`, pero el archivo se llamaba `recibopdf.php` (Linux distingue mayúsculas) | Se unificaron los dos recibos en `php/recibo.php` |
| El PDF podía salir dañado | `recibopdf.php` empezaba con un comentario HTML antes de `<?php`, que se enviaba antes del PDF | Se eliminó |
| El folio se repetía | Era `cédula-idPaciente`, igual para todas las citas del mismo paciente con el mismo doctor | Ahora es `cédula-idPaciente-idCita` |
| La fecha mínima se validaba con un día de diferencia | `new Date("AAAA-MM-DD")` se interpreta en UTC | Se comparan las fechas como texto |
| El mensaje de error salía dos veces (texto y `alert`) | — | Sólo se muestra el texto, y hay mensaje de éxito al agendar |
| El doctor aparecía ocupado por citas canceladas | La revisión de disponibilidad contaba todas las citas | Sólo cuenta citas pendientes de pago o pagadas |

### Recepcionista
| Problema | Causa | Solución |
|---|---|---|
| Un paciente dado de alta por la recepcionista no podía agendar citas | Sólo se guardaba en `usuario`, no en `paciente` | Se pide la CURP y se inserta también en `paciente` |
| Los campos de empleado se mostraban y ocultaban mal | Había dos `listeners` que se pisaban (uno revisaba el valor `'doctor'`, que no existe) y ids repetidos (`sueldo`, `rfc`) | Una sola función `actualizarCampos` y ids únicos |
| Errores al crear un perfil salían en una página en blanco con `die()` | — | Se regresa al formulario con el mensaje |
| El formulario se salía de la pantalla | Anchos fijos de 1400 px | Diseño flexible que se acomoda al tamaño de la ventana |
| Se podía dar de baja a un doctor con citas pendientes desde fuera de la página | La revisión sólo estaba en JavaScript | El servidor también lo revisa (incluye citas por pagar y con cancelación solicitada) |

### Perfiles
Las páginas `perfilDoc.html` y `perfilRecepcionista.html` eran copias del perfil del paciente: decían "Perfil del Paciente" y consultaban una tabla que no corresponde, así que no mostraban nada. Se reemplazaron por una sola página, `html/perfil.php`, que muestra los datos de cada rol:

- **Paciente:** CURP.
- **Doctor:** cédula, especialidad, consultorio y horario.
- **Recepcionista:** RFC y estatus.

---

## 2. Funciones nuevas

### Páginas de la recepcionista
Antes `agendar.html`, `cobrar.html` y `cancelar.html` estaban vacías (y `cancelar.html` ni siquiera existía). Ahora:

- **`agendarRecepcionista.php`:** se busca al paciente por nombre, CURP o correo, se elige especialidad, doctor, fecha y hora, y se registra la cita.
- **`cancelarRecepcionista.php`:** lista las citas activas. Las que un doctor pidió cancelar aparecen primero, en naranja. Se puede filtrar por folio, CURP o nombre.
- **`cobrarRecepcionista.php`:** lista las citas pendientes de pago. Al cobrar se registra el pago en efectivo y se puede imprimir el comprobante. Antes decía "Cobrar medicamentos", pero la base de datos no tiene precios de medicamentos, así que se cambió a cobrar citas.

### Otras
- **Cerrar sesión** en todas las pantallas (`php/logout.php`).
- **Reglas al agendar:** sólo de lunes a viernes y dentro del horario del doctor guardado en `asignacion_consultorio`.
- **Confirmaciones** antes de pagar, cancelar, dar de baja o registrar una falta.
- **Mensajes de error claros** en el registro (correo repetido, CURP inválida, teléfono de 10 dígitos, contraseña de al menos 8 caracteres).
- Un empleado dado de baja ya no puede iniciar sesión.

---

## 3. Seguridad

| Problema | Solución |
|---|---|
| Cualquier usuario con sesión podía abrir páginas de otro rol (un paciente podía entrar a la del doctor) | `php/auth.php` revisa la sesión **y** el rol en cada página (`requierePagina`) y en cada endpoint (`requiereApi`) |
| Cualquiera, incluso sin sesión, podía crear doctores o recepcionistas con `registroRecep.php` | Sólo una recepcionista con sesión puede usarlo |
| El formulario público de registro aceptaba el tipo de usuario desde el navegador (se podía crear una cuenta de doctor) | `registro.php` siempre crea pacientes |
| Un paciente podía marcar como pagada la cita de otra persona y el PDF usaba datos enviados desde el navegador | `recibo.php` comprueba que la cita sea del paciente y saca todos los datos de la base |
| Un doctor podía ver citas e historiales de pacientes ajenos | Se comprueba que la cita o el paciente estén relacionados con ese doctor |
| `atender.php` tomaba el id del doctor desde el formulario | Se toma de la sesión |
| Contraseñas guardadas en texto plano | `password_hash()` y `password_verify()`; las viejas se convierten al iniciar sesión |
| Credenciales de la base en el código | Se mueven a `php/config.php` (ignorado por git) o a variables de entorno |
| Datos de la base insertados sin escapar en `innerHTML` | Se escapan con `esc()` antes de mostrarlos |
| Los errores de SQL se mostraban al usuario | Se guardan en el log del servidor y el usuario ve un mensaje genérico |
| La sesión no se renovaba al iniciar sesión | `session_regenerate_id(true)` |
| Finalizar una cita hacía varias escrituras sin transacción | Receta, bitácora y estado de la cita se guardan en una transacción |

---

## 4. Archivos

### Nuevos
| Archivo | Para qué sirve |
|---|---|
| `php/auth.php` | Sesión, roles y utilidades comunes |
| `php/citas.php` | Lógica de agendar y pagar citas, compartida por paciente y recepcionista |
| `php/recepcion.php` | API de las páginas de recepción |
| `php/recibo.php` | Comprobante en PDF (reemplaza a `recibopdf.php` y `recibopdf2.php`) |
| `php/perfil.php` | Datos del perfil de cualquier rol |
| `php/logout.php` | Cerrar sesión |
| `php/config.example.php` | Plantilla de la configuración de la base de datos |
| `html/agendarRecepcionista.php`, `html/cancelarRecepcionista.php`, `html/cobrarRecepcionista.php` | Páginas de recepción |
| `html/perfil.php` | Perfil único |
| `css/recepcion.css`, `css/perfil.css` | Estilos de las páginas nuevas |
| `js/recepcion.js` | Funciones compartidas de las páginas de recepción |
| `README.md`, `.gitignore`, `docs/CAMBIOS.md` | Documentación |

### Eliminados (vacíos, duplicados o reemplazados)
`html/agendar.html`, `html/cobrar.html`, `html/pagar.html`, `html/cancelarhtml.php`, `html/perfilPaciente.html`, `html/perfilDoc.html`, `html/perfilRecepcionista.html`, `php/perfilPaciente.php`, `php/recibopdf.php`, `php/recibopdf2.php`, `css/agendar.css`, `css/cancelar.css`, `css/cobrar.css`, `css/pagar.css`, `css/perfilPaciente.css`, `css/perfilDoc.css`, `css/perfilRecepcionista.css`.

---

## 5. Cosas a revisar en la base de datos

- **Estado "Cancelada":** el sistema busca en `estado_cita` un estado cuyo nombre empiece con *Cancelad*. Si no lo encuentra usa el id 3. Si en tu base es otro número, cámbialo en `idEstadoCancelada()` dentro de `php/citas.php`.
- **Estado de pago "Pagado":** al cobrar se busca en `estado_pago` un estado que empiece con *Pagad*. Si no existe, sólo cambia el estado de la cita.
- **Columnas de `receta`:** el historial intenta mostrar `medicamento`, `dosis` y `observaciones`. Si las columnas se llaman distinto, sólo se muestra el diagnóstico.
- Los cambios no se probaron contra la base de datos real, sólo se revisó la sintaxis y el control de acceso. Conviene probar cada flujo (registro, agendar, pagar, atender, cancelar y cobrar) antes de entregar.
