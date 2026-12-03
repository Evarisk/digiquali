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
 * \brief   Quick verdict of the public control page: photo preview, voice message recorded into the form, big OK / KO
 *          buttons sent once.
 */

window.digiquali.quickVerdict = {};

/**
 * Recorder of the voice message under way, null when none is.
 */
window.digiquali.quickVerdict.recorder = null;

/**
 * Pieces of the voice message under way.
 */
window.digiquali.quickVerdict.chunks = [];

/**
 * Quick verdict init
 *
 * @return {void}
 */
window.digiquali.quickVerdict.init = function init() {
  window.digiquali.quickVerdict.event();

  // The voice message is sent with the form: a browser that cannot record into a file field keeps the photo only
  if (window.MediaRecorder && window.DataTransfer && navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
    $('.public-control-quick-verdict__audio').prop('hidden', false);
  }
};

/**
 * Quick verdict event initialization.
 *
 * @return {void}
 */
window.digiquali.quickVerdict.event = function event() {
  $(document).on('change', '.public-control-quick-verdict__photo input[type="file"]', window.digiquali.quickVerdict.showPhoto);
  $(document).on('click', '.public-control-quick-verdict__audio', window.digiquali.quickVerdict.toggleRecording);
  $(document).on('click', '.public-control-quick-verdict__button', window.digiquali.quickVerdict.pickVerdict);
  $(document).on('submit', '.public-control-quick-verdict', window.digiquali.quickVerdict.submit);
  // Back from the answer screen, the page may come from the browser cache with its buttons still waiting
  $(window).on('pageshow', window.digiquali.quickVerdict.reset);
};

/**
 * Show the photo taken in its button.
 *
 * @return {void}
 */
window.digiquali.quickVerdict.showPhoto = function showPhoto() {
  let $label   = $(this).closest('.public-control-quick-verdict__photo');
  let $preview = $label.find('.public-control-quick-verdict__photo-preview');
  let file     = this.files && this.files[0];

  if (!file) {
    $preview.prop('hidden', true).removeAttr('src');
    $label.removeClass('is-filled');
    return;
  }

  $preview.attr('src', URL.createObjectURL(file)).prop('hidden', false);
  $label.addClass('is-filled');
};

/**
 * Start the voice message, or stop the one under way.
 *
 * @return {void}
 */
window.digiquali.quickVerdict.toggleRecording = function toggleRecording() {
  let $button  = $(this);
  let $form    = $button.closest('.public-control-quick-verdict');
  let recorder = window.digiquali.quickVerdict.recorder;

  if (recorder && recorder.state === 'recording') {
    recorder.stop();
    return;
  }

  navigator.mediaDevices.getUserMedia({audio: true}).then(function(stream) {
    let newRecorder = new MediaRecorder(stream);

    window.digiquali.quickVerdict.chunks = [];
    newRecorder.addEventListener('dataavailable', function(dataEvent) {
      if (dataEvent.data && dataEvent.data.size > 0) {
        window.digiquali.quickVerdict.chunks.push(dataEvent.data);
      }
    });
    newRecorder.addEventListener('stop', function() {
      stream.getTracks().forEach(function(track) {
        track.stop();
      });
      window.digiquali.quickVerdict.storeRecording($form, newRecorder.mimeType);
    });

    newRecorder.start();
    window.digiquali.quickVerdict.recorder = newRecorder;
    $button.removeClass('is-filled is-denied').addClass('is-recording');
    $button.find('.public-control-quick-verdict__audio-label').text($button.data('label-stop'));
  }).catch(function() {
    $button.addClass('is-denied');
    $button.find('.public-control-quick-verdict__audio-label').text($button.data('label-denied'));
  });
};

/**
 * Put the voice message in the file field of the form, and send the form when a verdict was given while recording.
 *
 * @param  {jQuery} $form    Quick verdict form
 * @param  {string} mimeType Type the browser recorded in
 * @return {void}
 */
window.digiquali.quickVerdict.storeRecording = function storeRecording($form, mimeType) {
  let $button   = $form.find('.public-control-quick-verdict__audio');
  let type      = (mimeType || 'audio/webm').split(';')[0];
  let extension = type.indexOf('mp4') !== -1 ? 'm4a' : (type.indexOf('ogg') !== -1 ? 'ogg' : 'webm');
  let file      = new File(window.digiquali.quickVerdict.chunks, 'voice.' + extension, {type: type});
  let transfer  = new window.DataTransfer();

  window.digiquali.quickVerdict.recorder = null;
  $button.removeClass('is-recording');

  // A press too short records nothing: there is no message to send
  if (file.size > 0) {
    transfer.items.add(file);
    $form.find('.public-control-quick-verdict__audio-input')[0].files = transfer.files;
    $form.find('.public-control-quick-verdict__audio-preview').attr('src', URL.createObjectURL(file)).prop('hidden', false);
    $button.addClass('is-filled');
  }
  $button.find('.public-control-quick-verdict__audio-label').text($button.data(file.size > 0 ? 'label-again' : 'label-start'));

  // A programmatic submit sends no button: the verdict goes in a field of its own
  if ($form.hasClass('is-sending')) {
    $('<input type="hidden" name="verdict">').val($form.data('verdict')).appendTo($form);
    $form[0].submit();
  }
};

/**
 * Remember the verdict of the button pressed: the submit event does not tell it on every browser.
 *
 * @return {void}
 */
window.digiquali.quickVerdict.pickVerdict = function pickVerdict() {
  $(this).closest('.public-control-quick-verdict').data('verdict', $(this).val());
};

/**
 * Send the verdict once: a second press would create a second control. A voice message under way is stopped first,
 * the form leaves with it.
 *
 * @param  {Event} event Submit event
 * @return {void}
 */
window.digiquali.quickVerdict.submit = function submit(event) {
  let $form    = $(this);
  let recorder = window.digiquali.quickVerdict.recorder;

  if ($form.hasClass('is-sending')) {
    event.preventDefault();
    return;
  }

  $form.addClass('is-sending');
  $form.find('.public-control-quick-verdict__button[value="' + $form.data('verdict') + '"]').addClass('is-chosen');

  if (recorder && recorder.state === 'recording') {
    event.preventDefault();
    recorder.stop();
  }
};

/**
 * Make the buttons usable again on a page shown from the browser cache.
 *
 * @param  {Event} event Pageshow event
 * @return {void}
 */
window.digiquali.quickVerdict.reset = function reset(event) {
  if (event.originalEvent && event.originalEvent.persisted) {
    $('.public-control-quick-verdict').removeClass('is-sending').find('input[type="hidden"][name="verdict"]').remove();
    $('.public-control-quick-verdict__button').removeClass('is-chosen');
  }
};
