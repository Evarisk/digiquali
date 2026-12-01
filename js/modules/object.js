/* Copyright (C) 2024-2025 EVARISK <technique@evarisk.com>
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
 *
 * Library javascript to enable Browser notifications
 */

/**
 * \file    js/modules/object.js
 * \ingroup digiquali
 * \brief   JavaScript object file for module DigiQuali
 */

/**
 * Init object JS
 *
 * @memberof DigiQuali_Object
 *
 * @since   1.11.0
 * @version 1.11.0
 *
 * @type {Object}
 */
window.digiquali.object = {};

/**
 * Object init
 *
 * @memberof DigiQuali_Object
 *
 * @since   1.11.0
 * @version 23.2.0
 *
 * @returns {void}
 */
window.digiquali.object.init = function() {
  window.digiquali.object.event();

  window.digiquali.object.placePercents();
  window.digiquali.object.updateGlobalScore();
  $('textarea.question-answer, textarea.question-comment').each(window.digiquali.object.fitTextAnswer);
};

/**
 * Object event
 *
 * @memberof DigiQuali_Object
 *
 * @since   1.11.0
 * @version 23.2.0
 *
 * @returns {void}
 */
window.digiquali.object.event = function() {
  $(document).on( 'input focus', 'textarea.question-answer, textarea.question-comment', window.digiquali.object.fitTextAnswer);
  // The display toggles of the card reload the questions through AJAX : fit the text answers and comments that came with them
  $(document).ajaxComplete(function() {
    $('textarea.question-answer, textarea.question-comment').filter(function() {
      return this.style.height === '';
    }).each(window.digiquali.object.fitTextAnswer);
  });
  $(document).on( 'change', '.object-table.linked-objects select', window.digiquali.object.disableOtherSelectors);
  $(document).on( 'click', '.answer:not(.disable)', window.digiquali.object.selectAnswer);
  $(document).on( 'input', '.input-answer:not(.disable)', window.digiquali.object.selectAnswer);
  $(document).on( 'keyup', '.question-comment', window.digiquali.object.showCommentUnsaved);
  $(document).on( 'blur', '.question-comment', window.digiquali.object.saveCommentAuto);
  $(document).on( 'click', '.question-comment-suggestion', window.digiquali.object.addCommentFromLibrary);
  $(document).on( 'blur', 'textarea.question-answer', window.digiquali.object.saveTextOrNumericAnswer);
  $(document).on( 'change', 'input[type="number"].question-answer', window.digiquali.object.saveTextOrNumericAnswer);
  $(document).on( 'change', '.question-duration__input', window.digiquali.object.saveDurationAnswer);
  $(document).on( 'change', '.question-answer', window.digiquali.object.changeStatusQuestion);
  $(document).on( 'click', '.answer:not(.disable)', window.digiquali.object.changeStatusQuestion);
  $(document).on('input', '.question-answer[type="range"]', function () {
    window.digiquali.object.rangePercent.call(this, false);
  });
};

/**
 * Fit the height of a text answer or of a comment to its text, so a pasted text shows whole without scrolling in the field
 *
 * @memberof DigiQuali_Object
 *
 * @since   23.3.0
 * @version 23.3.0
 *
 * @returns {void}
 */
window.digiquali.object.fitTextAnswer = function() {
  // A hidden field has no height to measure : it keeps the height of its rows until it is shown and focused
  if (!this.offsetParent) {
    return;
  }

  // Back to the height of its rows first, so the field also shrinks when text is removed
  this.style.height = 'auto';

  // scrollHeight counts the padding but not the borders, which a border-box height includes
  const style  = getComputedStyle(this);
  const height = style.boxSizing === 'border-box'
    ? this.scrollHeight + this.offsetHeight - this.clientHeight
    : this.scrollHeight - parseFloat(style.paddingTop) - parseFloat(style.paddingBottom);

  this.style.height = height + 'px';
};

/**
 * Disable selectors on object selection
 *
 * @since   1.8.0
 * @version 1.11.0
 *
 * @return {void}
 */
window.digiquali.object.disableOtherSelectors = function() {
  var objectForm = document.getElementById('createObjectForm');
  var formData   = new FormData(objectForm);

  let selectorId   = $(this).attr('id');
  let selectorData = formData.get(selectorId);

  if (selectorData >= 0) {
    $('.object-table.linked-objects').find('select').not('#' + selectorId).attr('disabled', 1);
  } else {
    $('.object-table.linked-objects').find('select').not('#' + selectorId).removeAttr('disabled');
  }
};

/**
 * Select an answer on question
 *
 * @since   1.0.0
 * @version 1.11.0
 *
 * @return {void}
 */
window.digiquali.object.selectAnswer = function() {
  let questionElement = $(this).closest('.select-answer.answer-cell');
  let questionId      = questionElement.attr('data-questionId');
  let publicInterface = $(this).closest('.table-id-' + questionId).attr('data-publicInterface');
  let autoSave        = $(this).closest('.table-id-' + questionId).attr('data-autoSave');
  let answer          = '';
  let answerValue     = $(this).hasClass('answer') ? $(this).attr('value') : $(this).val();
  let comment         = $(this).closest('.table-id-' + questionId).find('textarea[name="comment' + questionId + '"]').val();

  if ($(this).closest('.table-cell').hasClass('select-answer')) {
    if ($(this).hasClass('multiple-answers')) {
      $(this).closest('span').toggleClass('active');
      let selectedValues = [];
      questionElement.find('.multiple-answers.active').each(function() {
        selectedValues.push($(this).attr('value'));
      });
      answer = selectedValues;
    } else {
      $(this).closest('.table-cell').find('.answer.active').css( 'background-color', '#fff' );

      $(this).closest('.table-cell').find('span').removeClass('active');
      $(this).closest('span').addClass('active');
      answer = answerValue;
    }
    if ($(this).hasClass('active')) {
      let answerColor = $(this).closest('.answer-cell').find('.answer-color-' + $(this).attr('value')).val();
      $(this).attr('style', $(this).attr('style') + ' background:' + answerColor + ';');
    } else {
      $(this).attr('style', $(this).attr('style') + ' background:#fff;');
    }
    $(this).closest('.answer-cell').find('.question-answer').val(answer);
  }

  window.digiquali.object.updateLiveScore(questionId, answer);

  // Answers are saved on the fly on both interfaces: a public session interrupted after
  // twenty questions must not lose them. Only the submit button validates the object.
  window.digiquali.object.saveAnswer(questionId, answer, comment);
  if (publicInterface) {
    window.digiquali.object.updateButtonsStatus();
  }
};

window.digiquali.object.changeStatusQuestion = function() {
  $(this).closest('.question').addClass('question-complete');
  window.digiquali.object.updateButtonsStatus();
};

/**
 * Show a comment for a question answer if focus out
 *
 * @since   1.1.0
 * @version 1.11.0
 *
 * @return {void}
 */
window.digiquali.object.showCommentUnsaved = function() {
  if (!$(this).hasClass('show-comment-unsaved-message') && !$('.question-answer-container').hasClass('question-answer-container-pwa')) {
    $(this).after('<p style="color:red;">Commentaire non enregistré</p>');
    $(this).addClass('show-comment-unsaved-message');
  }
  window.digiquali.object.updateButtonsStatus();
};

/**
 * Change buttons status
 *
 * @since   1.1.0
 * @version 1.11.0
 *
 * @return {void}
 */
window.digiquali.object.updateButtonsStatus = function() {
  $('#saveButton').removeClass('butActionRefused');
  $('#saveButton').addClass('butAction');
  $('#saveButton').css('background', '#0d8aff');
  $('.fa-circle').css('display', 'inline');
  $('#saveButton').removeAttr('onclick').off('click').on('click', function(e) {
    e.preventDefault();
    e.stopPropagation();
    $("#saveObject").submit();
  });

  $('.validateButton').removeClass('butAction');
  let $dialog = $('#dialog-confirm-actionButtonValidate');
  if ($dialog.length) {
    $dialog.attr('data-original-id', 'dialog-confirm-actionButtonValidate');
    $dialog.removeAttr('id');
  }
  $('.validateButton').addClass('butActionRefused');
};

/**
 * Notices of the answer saves still on screen, by type
 *
 * @since   23.6.0
 * @version 23.6.0
 *
 * @type {Object}
 */
window.digiquali.object.saveNotices = window.digiquali.object.saveNotices || {};

/**
 * Show the notice of an answer save, one of each type at a time
 *
 * jNotify takes its notices away one after the other, one every three to four seconds : answering question after
 * question stacked them faster than they went, up to a column of notices that did not seem to leave anymore. A new
 * notice of a type is only shown once the previous one of that type is fading out
 *
 * @since   23.6.0
 * @version 23.6.0
 *
 * @param  {string} message Notice text
 * @param  {string} type    jNotify type : success or error
 * @return {void}
 */
window.digiquali.object.notifySave = function(message, type) {
  if (window.digiquali.object.saveNotices[type]) {
    return;
  }

  // Options as an object : jNotify only reads its second argument, the options given after the type were dropped
  window.digiquali.object.saveNotices[type] = $.jnotify(message, {
    type: type,
    delay: 1500,
    beforeRemove: function() {
      window.digiquali.object.saveNotices[type] = null;
    }
  });
};

/**
 * Save answer after click event
 *
 * @since   1.9.0
 * @version 23.6.0
 *
 * @param  {int}    questionId Question ID
 * @param  {string} answer     Answer value
 * @param  {string} comment    Comment value
 * @return {void}
 */
window.digiquali.object.saveTimeouts = window.digiquali.object.saveTimeouts || {};

window.digiquali.object.saveAnswer = function(questionId, answer, comment) {
  let token          = window.saturne.toolbox.getToken();
  let querySeparator = window.saturne.toolbox.getQuerySeparator(document.URL);
  let answerVal      = Array.isArray(answer) ? answer.join(',') : answer;

  if (window.digiquali.object.saveTimeouts[questionId]) {
    clearTimeout(window.digiquali.object.saveTimeouts[questionId]);
  }

  window.digiquali.object.saveTimeouts[questionId] = setTimeout(function() {
    $.ajax({
      url: document.URL + querySeparator + 'action=save',
      type: 'POST',
      data: {
        token: token,
        autoSave: 'true',
        questionId: questionId,
        answer: answerVal,
        comment: comment
      },
      success: function(resp) {
        let $resp = $(resp);
        $('.progress-info').replaceWith($resp.find('.progress-info'));
        $('#saveButton').replaceWith($resp.find('#saveButton'));
        
        
        let $hiddenDialog = $('[data-original-id="dialog-confirm-actionButtonValidate"]');
        if ($hiddenDialog.length) {
          $hiddenDialog.attr('id', 'dialog-confirm-actionButtonValidate');
          $hiddenDialog.removeAttr('data-original-id');
        }
        $('#dialog-confirm-actionButtonValidate>.confirmmessage').replaceWith($resp.find('#dialog-confirm-actionButtonValidate>.confirmmessage'));
        
        let $newValidateBtn = $resp.find('.validateButton');
        if ($newValidateBtn.length) {
          $('.validateButton').attr('class', $newValidateBtn.attr('class'));
          $('.validateButton').attr('title', $newValidateBtn.attr('title') || '');
          if ($newValidateBtn.attr('id')) {
            $('.validateButton').attr('id', $newValidateBtn.attr('id'));
          } else {
            $('.validateButton').removeAttr('id');
          }
        }
        // Refresh the per-group answered-question counters in real time so that questions inside
        // groups (and nested sub-groups) are reflected immediately, on both backend and public interfaces.
        $('.group-answer-counter').each(function() {
          let groupId       = $(this).attr('data-group-id');
          let $freshCounter = $resp.find('.group-answer-counter[data-group-id="' + groupId + '"]');
          if ($freshCounter.length) {
            $(this).text($freshCounter.first().text());
          }
        });
        // Remove the red unsaved warning from the comment box that was saved
        let $commentArea = $('.question-comment[name="comment' + questionId + '"]');
        if ($commentArea.length) {
            $commentArea.removeClass('show-comment-unsaved-message');
            $commentArea.next('p').remove();
        }
        window.digiquali.object.notifySave('Sauvegarde réussie', 'success');
      },
      error: function() {
        window.digiquali.object.notifySave('Erreur de sauvegarde', 'error');
      }
    });
  }, 1000);
};

/**
 * Auto-save text or numeric answer on blur/change
 *
 * @since   1.12.0
 * @version 1.12.0
 *
 * @return {void}
 */
window.digiquali.object.saveTextOrNumericAnswer = function() {
  let inputName = $(this).attr('name');
  if (inputName && inputName.indexOf('answer') === 0) {
    let questionId      = inputName.replace('answer', '');
    let answer          = $(this).val();
    let comment         = $(this).closest('.table-id-' + questionId).find('textarea[name="comment' + questionId + '"]').val() || '';
    let publicInterface = $(this).closest('.table-id-' + questionId).attr('data-publicInterface');

    window.digiquali.object.updateLiveScore(questionId, answer);

    window.digiquali.object.saveAnswer(questionId, answer, comment);
    if (publicInterface) {
      window.digiquali.object.updateButtonsStatus();
    }
  }
};

/**
 * Auto-save a duration answer on change of one of its hour / minute / second fields
 *
 * The three fields are only an input helper : the answer itself is the total in seconds, carried by
 * the hidden input named answer<questionId>, which is what the server reads.
 *
 * @since   23.0.0
 * @version 23.0.0
 *
 * @return {void}
 */
window.digiquali.object.saveDurationAnswer = function() {
  const $container = $(this).closest('.question-duration');
  const questionId = $container.attr('data-question-id');
  if (!questionId) {
    return;
  }

  let filled = false;

  const readUnit = function(unit) {
    const raw = $container.find('[data-duration-unit="' + unit + '"]').val();
    if (String(raw).trim() === '') {
      return 0;
    }
    filled = true;
    const parsed = parseInt(raw, 10);

    return isNaN(parsed) || parsed < 0 ? 0 : parsed;
  };

  const seconds = (readUnit('hour') * 3600) + (readUnit('minute') * 60) + readUnit('second');
  // Three empty fields is not an answer of zero : it has to stay an empty answer, like a cleared
  // numeric question, otherwise the question counts as answered as soon as it is touched
  const total   = filled ? seconds : '';
  const $answer = $container.find('.question-answer');

  $answer.val(total);
  // Marks the question as complete and refreshes the save buttons, like any other answer input
  $answer.trigger('change');

  const comment         = $(this).closest('.table-id-' + questionId).find('textarea[name="comment' + questionId + '"]').val() || '';
  const publicInterface = $(this).closest('.table-id-' + questionId).attr('data-publicInterface');

  window.digiquali.object.updateLiveScore(questionId, total);
  window.digiquali.object.saveAnswer(questionId, total, comment);

  if (publicInterface) {
    window.digiquali.object.updateButtonsStatus();
  }
};

/**
 * Range purcent
 *
 * @since   1.11.0
 * @version 1.11.0
 *
 * @return {void}
 */
window.digiquali.object.rangePercent = function(fromInit) {
  const mobile      = window.saturne.toolbox.isPhone();
  const slider      = $(this);
  const value       = parseFloat(slider.val());
  const min         = parseInt(slider.attr('min'));
  const max         = parseInt(slider.attr('max'));
  const sliderWidth = slider.width();
  const sliderPos   = slider.position().left;
  const sliderTop   = slider.position().top;
  var thumbWidth    = mobile ? 36 : 70;
  let questionId      = (slider.attr('name') || '').replace('answer', '');
  let publicInterface = $(this).closest('.table-id-' + questionId).attr('data-publicInterface');
  let autoSave        = $(this).closest('.table-id-' + questionId).attr('data-autoSave');

  slider.parent().find('.range-percent').remove();

  const rangePercentValue = (Math.round(value * 100) / 100).toFixed(2);
  const rangePercent = $('<span class="range-percent">' + rangePercentValue + '%</span>');
  if (!mobile) {
    rangePercent.css('transform', 'translateX(0)');
  }

  rangePercent.addClass('badge badge-primary');

  rangePercent.css('top', (sliderTop - (thumbWidth * 1.05) / 2 - (mobile ? 10 : 5)) + 'px');

  var pos = (value - min) / (max - min);

  // how to get the thumb width
  var thumbCorrect = -thumbWidth * (pos - 0.5);
  var titlePos = sliderPos + Math.round((pos * sliderWidth) - (mobile ? 0 : thumbWidth / 4) + thumbCorrect);

  rangePercent.css('left', titlePos);
  slider.attr('value', rangePercentValue);

  slider.parent().append(rangePercent);

  if (!fromInit) {
    window.digiquali.object.updateLiveScore(questionId, rangePercentValue);
    let comment = $(this).closest('.table-id-' + questionId).find('textarea[name="comment' + questionId + '"]').val() || '';
    window.digiquali.object.saveAnswer(questionId, rangePercentValue, comment);
    if (publicInterface) {
      window.digiquali.object.updateButtonsStatus();
    }
  }

};

window.digiquali.object.updateLiveScore = function(questionId, answerValue) {
  let $questionContainer = $('.table-id-' + questionId);
  if (!$questionContainer.length) return;

  let type = $questionContainer.attr('data-type');
  let points = parseFloat($questionContainer.attr('data-points')) || 0;
  let gradingPolicy = $questionContainer.attr('data-grading-policy');
  let min = parseFloat($questionContainer.attr('data-min'));
  let max = parseFloat($questionContainer.attr('data-max'));
  
  let earned = 0.0;
  
  if (['Percentage', 'Range'].includes(type)) {
    let answerNum = parseFloat(answerValue);
    if (!isNaN(answerNum)) {
      if (!isNaN(min) && !isNaN(max) && answerNum >= min && answerNum <= max) {
        earned = points;
      } else if (type === 'Percentage' && (!gradingPolicy || gradingPolicy === 'proportional')) {
        earned = Math.round((answerNum / 100) * points * 100) / 100;
      }
    }
  } else if (['OkKo', 'OkKoToFixNonApplicable', 'MarqueNF', 'UniqueChoice', 'MultipleChoices'].includes(type)) {
    let correctAnswersStr = $questionContainer.attr('data-correct-answers') || '';
    let correctAnswers = correctAnswersStr ? correctAnswersStr.split(',') : [];
    
    let answerValueStr = (Array.isArray(answerValue) ? answerValue.join(',') : String(answerValue));
    let selectedAnswers = answerValueStr.split(',');
    
    if (gradingPolicy === 'proportional') {
      let totalCorrectExpected = correctAnswers.length;
      if (totalCorrectExpected > 0) {
        let correctSelected = 0;
        selectedAnswers.forEach(function(ans) {
          if (ans !== '' && correctAnswers.includes(ans)) {
            correctSelected++;
          }
        });
        earned = (correctSelected / totalCorrectExpected) * points;
      }
    } else {
      let isCorrect = true;
      if (correctAnswers.length > 0) {
        selectedAnswers.forEach(function(ans) {
          if (ans !== '' && !correctAnswers.includes(ans)) isCorrect = false;
        });
        correctAnswers.forEach(function(ans) {
          if (!selectedAnswers.includes(ans)) isCorrect = false;
        });
      } else {
        isCorrect = false;
      }
      if (isCorrect) earned = points;
    }
  }

  let displayEarned = Math.round(earned * 100) / 100;
  $questionContainer.find('.score-value').text(displayEarned + ' / ' + points + (points > 1 ? ' points' : ' point'));

  window.digiquali.object.updateGlobalScore();
};

/**
 * Place the object in the right place
 *
 * @since   1.11.0
 * @version 1.11.0
 *
 */
window.digiquali.object.placePercents = function() {
  $('.question-answer[type="range"]').each(function() {
    window.digiquali.object.rangePercent.call(this, true);
  });
}

/**
 * Add a comment of the library to the comment of a question
 *
 * The text is appended, never substituted : the operator picks several predefined comments in a
 * row, and completes them by hand. The blur is then triggered so that the save goes through
 * saveCommentAuto, the very path a typed comment takes.
 *
 * @since   23.1.0
 * @version 23.1.0
 *
 * @returns {void}
 */
window.digiquali.object.addCommentFromLibrary = function(event) {
  event.preventDefault();

  let questionId  = $(this).attr('data-question-id');
  let commentText = $(this).attr('data-comment-text');
  let $comment    = $('.question-comment[name="comment' + questionId + '"]');

  if (!$comment.length || $comment.prop('disabled') || !commentText) {
    return;
  }

  let currentComment = $comment.val();
  $comment.val(currentComment ? currentComment.replace(/\s+$/, '') + '\n' + commentText : commentText);
  // A value set by script fires no input event : grow the field to the added line by hand
  $comment.each(window.digiquali.object.fitTextAnswer);

  $comment.trigger('blur');
};

/**
 * Auto-save comment on blur
 *
 * @since   1.12.0
 * @version 1.12.0
 *
 * @returns {void}
 */
window.digiquali.object.saveCommentAuto = function() {
  let inputName = $(this).attr('name');
  if (inputName && inputName.indexOf('comment') === 0) {
    let questionId = inputName.replace('comment', '');
    let comment    = $(this).val();
    
    // Find answer element. Fallback to common class if closest fails.
    let answerElement = $(this).closest('.table-id-' + questionId).find('.question-answer');
    if(answerElement.length === 0) {
        answerElement = $(this).closest('.answer-cell').find('.question-answer');
    }
    let answer = answerElement.val() || '';
    
    window.digiquali.object.saveAnswer(questionId, answer, comment);
  }
};

window.digiquali.object.updateGlobalScore = function() {
  let totalEarned = 0;
  let totalPoints = 0;
  
  $('.question-answer-container .score-value').each(function() {
    let text = $(this).text();
    let parts = text.split(' / ');
    if (parts.length === 2) {
      let earned = parseFloat(parts[0]);
      let maxStr = parts[1].split(' ')[0];
      let max = parseFloat(maxStr);
      if (!isNaN(earned) && !isNaN(max)) {
        totalEarned += earned;
        totalPoints += max;
      }
    }
  });

  let percentage = 0;
  if (totalPoints > 0) {
    percentage = Math.round((totalEarned / totalPoints) * 100 * 100) / 100;
  }
  
  let $surveyScore = $('#survey-obtained-score');
  if ($surveyScore.length) {
    let roundedEarned = Math.round(totalEarned * 100) / 100;
    let roundedPoints = Math.round(totalPoints * 100) / 100;
    $surveyScore.text(percentage + ' % (' + roundedEarned + ' / ' + roundedPoints + ' points)');
  }
};
