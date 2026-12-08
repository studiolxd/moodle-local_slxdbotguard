<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Spanish strings for local_slxdbotguard.
 *
 * @package    local_slxdbotguard
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['eventbotdetected'] = 'Bot detectado en un formulario';
$string['failopen'] = 'Dejar pasar los envíos si no se puede contactar con Cloudflare';
$string['failopen_desc'] = 'Si no se puede contactar con Cloudflare para verificar el desafío, deja pasar el envío (las comprobaciones locales se siguen aplicando) en lugar de rechazarlo. Rechazarlo dejaría a todo el mundo sin poder registrarse mientras Cloudflare no responda.';
$string['formsheading'] = 'Formularios protegidos';
$string['formsheading_desc'] = 'Formularios a los que se añaden las comprobaciones. Los envíos marcados se anotan en el registro estándar (evento «Bot detectado en un formulario»).';
$string['honeypot'] = 'Campo trampa';
$string['honeypot_desc'] = 'Añade un campo que las personas nunca ven y que los bots sencillos rellenan. Un envío con ese campo relleno se marca como bot.';
$string['honeypotlabel'] = 'Sitio web';
$string['localheading'] = 'Comprobaciones locales';
$string['mintime'] = 'Tiempo mínimo para rellenar el formulario';
$string['mintime_desc'] = 'Segundos entre que se muestra el formulario y se envía por debajo de los cuales el envío se marca como bot. Los envíos que no vienen del formulario mostrado por el sitio (sin su testigo firmado) se marcan siempre. 0: solo se comprueba el testigo.';
$string['mode'] = 'Modo';
$string['mode_desc'] = 'Rechazar los envíos marcados, o solo anotarlos y dejarlos pasar, para ver qué se rechazaría antes de aplicar las comprobaciones.';
$string['modeenforce'] = 'Rechazar y anotar';
$string['modelog'] = 'Solo anotar';
$string['pluginname'] = 'Protección contra bots';
$string['privacy:metadata:cloudflareturnstile'] = 'Para distinguir a las personas de los bots, el desafío de Cloudflare Turnstile recoge datos del navegador y el sitio envía la respuesta del desafío a Cloudflare para verificarla.';
$string['privacy:metadata:cloudflareturnstile:browserdata'] = 'Datos del navegador y de cómo interactúa con el desafío, que recoge el widget de Turnstile.';
$string['privacy:metadata:cloudflareturnstile:ipaddress'] = 'La dirección IP de la persona que envía el formulario.';
$string['protectforgotpassword'] = 'Formulario de contraseña olvidada';
$string['protectforgotpassword_desc'] = 'Añade las comprobaciones al formulario de contraseña olvidada (login/forgot_password.php).';
$string['protectsignup'] = 'Formulario de registro';
$string['protectsignup_desc'] = 'Añade las comprobaciones al formulario de registro (login/signup.php), que se muestra cuando está activado el autorregistro por correo electrónico.';
$string['secretkey'] = 'Clave secreta';
$string['secretkey_desc'] = 'Clave secreta del widget de Turnstile, con la que se verifican las respuestas en Cloudflare.';
$string['sitekey'] = 'Clave del sitio';
$string['sitekey_desc'] = 'Clave del sitio del widget de Turnstile.';
$string['turnstileheading'] = 'Cloudflare Turnstile';
$string['turnstileheading_desc'] = 'Turnstile se activa cuando están las dos claves; sin ellas solo se aplican las comprobaciones locales. Crea un widget en el panel de Cloudflare (Turnstile), en modo «Managed», con el nombre de host del sitio. En un sitio de desarrollo usa las claves de prueba de Cloudflare: la clave del sitio 1x00000000000000000000AA y la clave secreta 1x0000000000000000000000000000000AA siempre aprueban; la clave secreta 2x0000000000000000000000000000000AA siempre rechaza.';
$string['turnstilemissing'] = 'Completa la verificación antes de continuar.';
$string['verificationfailed'] = 'No hemos podido comprobar que el formulario lo ha enviado una persona. Inténtalo de nuevo.';
