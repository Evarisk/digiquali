/* Copyright (C) 2026 EVARISK <technique@evarisk.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    js/modules/quick_verdict.js
 * \ingroup digiquali
 * \brief   Quick verdict of the public control page: the big OK / KO buttons, sent once.
 */

window.digiquali.quickVerdict = {};

/**
 * Quick verdict init
 *
 * @return {void}
 */
window.digiquali.quickVerdict.init = function init() {
  window.digiquali.quickVerdict.event();
};

/**
 * Quick verdict event initialization.
 *
 * @return {void}
 */
window.digiquali.quickVerdict.event = function event() {
  $(document).on('click', '.public-control-quick-verdict__button', window.digiquali.quickVerdict.pickVerdict);
  $(document).on('submit', '.public-control-quick-verdict__form', window.digiquali.quickVerdict.submit);
  // Back from the answer screen, the page may come from the browser cache with its buttons still waiting
  $(window).on('pageshow', window.digiquali.quickVerdict.reset);
};

/**
 * Remember the button pressed, to keep it lit while the form leaves: the submit event does not tell it on every browser.
 *
 * @return {void}
 */
window.digiquali.quickVerdict.pickVerdict = function pickVerdict() {
  $(this).closest('.public-control-quick-verdict__form').data('verdict', $(this).val());
};

/**
 * Send the verdict once: a second press would create a second control.
 *
 * @param  {Event} event Submit event
 * @return {void}
 */
window.digiquali.quickVerdict.submit = function submit(event) {
  let $form = $(this);

  if ($form.hasClass('is-sending')) {
    event.preventDefault();
    return;
  }

  $form.addClass('is-sending');
  $form.find('.public-control-quick-verdict__button[value="' + $form.data('verdict') + '"]').addClass('is-chosen');
};

/**
 * Make the buttons usable again on a page shown from the browser cache.
 *
 * @param  {Event} event Pageshow event
 * @return {void}
 */
window.digiquali.quickVerdict.reset = function reset(event) {
  if (event.originalEvent && event.originalEvent.persisted) {
    $('.public-control-quick-verdict__form').removeClass('is-sending');
    $('.public-control-quick-verdict__button').removeClass('is-chosen');
  }
};
