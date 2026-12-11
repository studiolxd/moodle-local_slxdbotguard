# Protección contra bots (`local_slxdbotguard`)

English: [README.md](README.md)

Plugin local de Moodle que protege el **formulario de registro** (`login/signup.php`) y el de **contraseña olvidada**
(`login/forgot_password.php`) frente a bots, sin tocar el núcleo. Combina tres comprobaciones:

1. **Campo trampa (honeypot)**: un campo «Sitio web» que las personas no ven (`display: none`, fuera del orden de
   tabulación y del árbol de accesibilidad) y que los bots sencillos rellenan.
2. **Testigo de tiempo firmado**: el formulario lleva un campo oculto con la hora en que se mostró, firmada con HMAC.
   Se rechazan los envíos sin testigo válido (enviados directamente al script, sin cargar el formulario) y, si se
   configura un tiempo mínimo, los enviados más rápido de lo que una persona puede rellenarlo.
3. **Cloudflare Turnstile**: el desafío de Cloudflare, verificado en el servidor (`siteverify`), comprobando que la
   respuesta es de ese mismo formulario (`action`).

Las comprobaciones locales van primero: si ya han marcado el envío, no se llama a Cloudflare. Desarrollado por Studio
LXD; es genérico (sin textos ni datos de ninguna organización).

## Requisitos

- Moodle 4.5 a 5.3 (`requires = 2024100700`, `supported = [405, 503]`) y PHP 8.1 o superior (el mínimo que exija la versión de Moodle).
- Sin dependencias de otros plugins.
- Para Turnstile: un widget creado en el panel de Cloudflare y salida HTTPS del servidor a
  `challenges.cloudflare.com`.

## Instalación

1. Copiar la carpeta en `local/slxdbotguard` (en Moodle 5.1 o superior, `public/local/slxdbotguard`).
2. Ejecutar la actualización: *Administración del sitio > Notificaciones*, o `php admin/cli/upgrade.php`.
3. Poner las claves de Turnstile (abajo). Sin ellas, el plugin ya aplica el campo trampa y el testigo de tiempo.

## Configuración

*Administración del sitio > Plugins > Plugins locales > Protección contra bots*:

| Ajuste | Nombre | Por defecto | Qué hace |
|---|---|---|---|
| Formulario de registro | `protectsignup` | Sí | Añade las comprobaciones al registro. |
| Formulario de contraseña olvidada | `protectforgotpassword` | Sí | Añade las comprobaciones a contraseña olvidada. |
| Modo | `mode` | Rechazar y anotar | `enforce` rechaza los envíos marcados; `log` solo los anota y los deja pasar, para probar antes de aplicar. |
| Campo trampa | `honeypot` | Sí | Añade y comprueba el campo trampa. |
| Tiempo mínimo | `mintime` | 3 s | Por debajo, el envío se marca. Con 0 solo se exige un testigo válido. |
| Clave del sitio / Clave secreta | `sitekey` / `secretkey` | Vacías | Turnstile se activa con las dos. |
| Dejar pasar si Cloudflare no responde | `failopen` | Sí | Si no se puede verificar con Cloudflare, el envío pasa (las comprobaciones locales siguen aplicándose). |

Los envíos marcados se anotan en el registro estándar con el evento `\local_slxdbotguard\event\bot_detected`
(«Bot detectado en un formulario»), con el formulario, los motivos (`honeypot`, `timer_missing`, `timer_invalid`,
`timer_too_fast`, `turnstile_missing`, `turnstile_failed`, `turnstile_unavailable`) y si se rechazó. Al rechazar,
el formulario muestra un mensaje genérico junto al desafío, salvo cuando solo falta completar Turnstile, para no
indicar a un bot qué comprobación ha fallado.

### Claves de Turnstile

En el panel de Cloudflare: *Turnstile > Add widget*, modo **Managed**, con el nombre de host del sitio. En un sitio de
desarrollo, las claves de prueba de Cloudflare evitan dar de alta el host:

| Clave del sitio | Clave secreta | Resultado |
|---|---|---|
| `1x00000000000000000000AA` | `1x0000000000000000000000000000000AA` | Siempre aprueba |
| `2x00000000000000000000AB` | — | El widget siempre bloquea |
| — | `2x0000000000000000000000000000000AA` | La verificación siempre falla |

## Cómo funciona

- **Puntos de integración** (verificados en el core de Moodle 4.5 a 5.3): los callbacks `extend_signup_form`,
  `validate_extend_signup_form`, `extend_forgot_password_form` y `validate_extend_forgot_password_form`.
- **Colocación**: el registro llama a la extensión antes de la política del sitio y los botones; contraseña olvidada,
  al principio del formulario. El módulo AMD `local_slxdbotguard/turnstile` mueve el desafío justo antes del botón de
  enviar y después lo pinta (renderizado explícito: mover un iframe ya pintado lo recargaría).
- **Script de Cloudflare**: con las claves de Turnstile puestas, ese módulo carga en la página el script oficial del
  widget, `https://challenges.cloudflare.com/turnstile/v0/api.js`. Cloudflare exige cargarlo desde su dominio: no se
  puede alojar en el plugin ni fijar a una versión. Es el único código remoto que se ejecuta, y solo en los formularios
  protegidos (registro y contraseña olvidada). Un sitio con política de seguridad de contenidos (CSP) debe permitir
  `challenges.cloudflare.com` en `script-src` y `frame-src`.
- **Testigo**: se lee de la petición, no de los datos del formulario: si falta, el formulario rellenaría el campo
  con su valor por defecto (un testigo nuevo) y el envío parecería válido. El secreto con el que se firma se crea la
  primera vez (`local_slxdbotguard/secret`).

## Qué no cubre

- **El inicio de sesión**: no crea cuentas ni envía correos; frente a la fuerza bruta está el bloqueo de cuentas del
  núcleo (`lockoutthreshold`).
- **Las vías sin formulario**: `login/token.php` (app móvil y frontends headless) y el registro por servicio web
  (`auth_email_signup_user`), que no pasa por `validate_extend_signup_form`.

## Privacidad

No guarda datos personales propios (los envíos marcados van al registro estándar). Declara como ubicación externa
Cloudflare Turnstile: el widget recoge datos del navegador y el sitio envía a Cloudflare la respuesta y la IP de quien
envía el formulario.

## Desarrollo

- Tests: `vendor/bin/phpunit --testsuite local_slxdbotguard_testsuite`.
- Estilo: `phpcs --standard=moodle-extra` sin avisos.
- AMD: Grunt no compila un plugin enlazado con un symlink (resuelve la ruta real, fuera del árbol de Moodle). Para
  regenerar `amd/build`, compilar desde una copia real en `public/local/slxdbotguard` (`npx grunt amd`, con Node 22) y
  copiar `amd/build` de vuelta al repositorio.
