# Hospital Ajedrezado

Sistema web de citas médicas con tres roles: **paciente**, **doctor** y **recepcionista**.
Hecho con PHP, SQL Server (extensión `sqlsrv`), HTML/CSS/JS y [Dompdf](https://github.com/dompdf/dompdf) para los comprobantes en PDF.

## Qué puede hacer cada rol

| Rol | Funciones |
|---|---|
| Paciente | Crear cuenta, agendar citas (48 h a 3 meses, lunes a viernes, en el horario del doctor), pagar y descargar el comprobante, ver su perfil |
| Doctor | Ver citas pendientes y atendidas, ver el historial del paciente, atender la cita (diagnóstico + receta), registrar faltas, pedir cancelaciones |
| Recepcionista | Dar de alta pacientes, doctores y recepcionistas; agendar citas para un paciente; cancelar citas (incluidas las que pidió cancelar un doctor); cobrar citas en ventanilla; dar de baja a doctores |

## Instalación

1. Instala PHP 7.4 o superior con los drivers de SQL Server (`php_sqlsrv`) — por ejemplo con XAMPP en Windows.
2. Copia la carpeta del proyecto dentro de `htdocs`.
3. Copia `php/config.example.php` como `php/config.php` y pon el servidor, base de datos, usuario y contraseña de tu SQL Server.
   `config.php` está en `.gitignore`, así que la contraseña no se sube a GitHub.
4. Ejecuta en tu base de datos la migración de abajo (una sola vez).
5. Abre `http://localhost/Hospital-Ajedrezado/html/main.html`.

### Migración de la base de datos

Las contraseñas ahora se guardan con `password_hash()` (bcrypt, 60 caracteres). La columna necesita espacio:

```sql
ALTER TABLE usuario ALTER COLUMN contrasena VARCHAR(255) NOT NULL;
```

Las cuentas que ya existían con la contraseña en texto plano siguen funcionando: la primera vez que inician sesión, la contraseña se convierte a hash automáticamente.

Para cancelar citas, el sistema busca en `estado_cita` un estado cuyo nombre empiece con *Cancelad*; si no existe usa el id 3. Si en tu base el estado cancelado tiene otro id, agrégalo o ajusta `idEstadoCancelada()` en `php/citas.php`.

## Estados de cita usados

| id | Significado |
|---|---|
| 1 | Pendiente de pago |
| 2 | Pagada / por atender |
| 6 | Atendida |
| 7 | El paciente faltó |
| 8 | El doctor pidió cancelarla |

Están como constantes en `php/citas.php`.

## Estructura

```
html/   páginas (las .php revisan la sesión y el rol antes de mostrarse)
php/    endpoints y lógica
  auth.php        sesión, roles y utilidades comunes
  citas.php       agendar / pagar citas (lo usan paciente y recepcionista)
  recepcion.php   API de las páginas de recepción
  recibo.php      comprobante en PDF
css/    estilos
js/     scripts compartidos
libreria/dompdf
```

## Seguridad

- Cada página y cada endpoint revisa que haya sesión **y** que el rol sea el correcto.
- Un paciente sólo ve y paga sus propias citas; un doctor sólo ve sus citas y el historial de sus pacientes.
- Las consultas usan parámetros (`?`) para evitar inyección SQL y el texto se escapa antes de mostrarse.
- **Importante:** la contraseña de la base que estaba en `php/conexion.php` quedó en el historial público de GitHub. Cámbiala en SQL Server.
