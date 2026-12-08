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
 * Renders the Cloudflare Turnstile widget of a protected form.
 *
 * The challenge is moved right before the submit button first (the forgotten password form adds it at the start of
 * the form) and then rendered explicitly: moving an iframe that is already rendered would reload it.
 *
 * @module     local_slxdbotguard/turnstile
 * @copyright  2026 Studio LXD
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

const SCRIPT_URL = 'https://challenges.cloudflare.com/turnstile/v0/api.js';
const ONLOAD_CALLBACK = 'localSlxdbotguardTurnstileOnload';
const CONTAINER_ID = 'local-slxdbotguard-turnstile';
const ITEM_SELECTOR = '#fitem_id_slxdbotguard_challenge';

/**
 * Moves the challenge right before the form item of the submit button.
 *
 * When the button is in a group (the sign-up form has Create account and Cancel in one), its own item is inside the
 * item of the group: the challenge goes before the outermost one, in a row of its own.
 *
 * @param {HTMLElement} item Form item of the challenge.
 */
const moveBeforeSubmit = (item) => {
    const form = item.closest('form');
    const submit = form ? form.querySelector('[type="submit"]') : null;
    let submititem = submit ? submit.closest('.fitem') : null;
    while (submititem && submititem.parentElement && submititem.parentElement.closest('.fitem')) {
        submititem = submititem.parentElement.closest('.fitem');
    }
    if (submititem && submititem !== item && submititem.parentNode) {
        submititem.parentNode.insertBefore(item, submititem);
    }
};

/**
 * Renders the widget.
 *
 * @param {string} sitekey Site key of the widget.
 * @param {string} action The protected form, checked when the response is verified.
 */
export const init = (sitekey, action) => {
    const container = document.getElementById(CONTAINER_ID);
    if (!container) {
        return;
    }
    const item = container.closest(ITEM_SELECTOR);
    if (item) {
        moveBeforeSubmit(item);
    }

    const render = () => window.turnstile.render(container, {
        sitekey,
        action,
        size: 'flexible',
        theme: 'auto',
        language: 'auto',
    });

    if (window.turnstile) {
        render();
        return;
    }
    window[ONLOAD_CALLBACK] = render;
    const script = document.createElement('script');
    script.src = `${SCRIPT_URL}?render=explicit&onload=${ONLOAD_CALLBACK}`;
    script.async = true;
    script.defer = true;
    document.head.appendChild(script);
};
