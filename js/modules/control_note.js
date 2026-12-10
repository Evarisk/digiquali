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
 * \file    js/modules/control_note.js
 * \ingroup digiquali
 * \brief   Comment of a control on the PWA answer screen: saved as it is typed, as the answers are.
 */

window.digiquali.controlNote = {};

/**
 * Timer of the save waiting for the typing to pause.
 */
window.digiquali.controlNote.timer = null;

/**
 * Control note init
 *
 * @return {void}
 */
window.digiquali.controlNote.init = function init() {
  window.digiquali.controlNote.event();
};

/**
 * Control note event initialization.
 *
 * @return {void}
 */
window.digiquali.controlNote.event = function event() {
  $(document).on('input', '.pwa-answer-control-medias__comment', window.digiquali.controlNote.schedule);
  $(document).on('change', '.pwa-answer-control-medias__comment', window.digiquali.controlNote.save);
};

/**
 * Save once the typing pauses.
 *
 * @return {void}
 */
window.digiquali.controlNote.schedule = function schedule() {
  let textarea = this;

  clearTimeout(window.digiquali.controlNote.timer);
  window.digiquali.controlNote.timer = setTimeout(function() {
    window.digiquali.controlNote.save.call(textarea);
  }, 1000);
};

/**
 * Save the comment, unless it is the one saved last.
 *
 * @return {void}
 */
window.digiquali.controlNote.save = function save() {
  let $textarea = $(this);
  let $state    = $textarea.siblings('.pwa-answer-control-medias__state');
  let note      = $textarea.val();

  clearTimeout(window.digiquali.controlNote.timer);
  if ($textarea.prop('readonly') || $textarea.data('saved-note') === note) {
    return;
  }

  $.ajax({
    url      : $textarea.data('save-url'),
    type     : 'POST',
    dataType : 'json',
    data     : {action: 'save_note', token: $('input[name="token"]').first().val(), note_public: note},
    success  : function(response) {
      if (response && response.success) {
        $textarea.data('saved-note', note);
        $state.text($textarea.data('label-saved'));
      }
    }
  });
};
