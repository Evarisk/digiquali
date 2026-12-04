<?php
/* Copyright (C) 2026 EVARISK <technique@evarisk.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    view/frontend/pwa_answer.php
 * \ingroup digiquali
 * \brief   PWA mobile screen to answer the questions of a control or a survey.
 *
 * Same wizard as the public QR page, wrapped in the PWA chrome. Answers are saved on the
 * fly. A control ends with its verdict (fit / unfit) : it is then validated, signed by the
 * user when needed and locked, so that it shows on the public page of its object.
 * Without the right to set a verdict, "Finish" only validates it.
 */

// Load DigiQuali environment
if (file_exists('../digiquali.main.inc.php')) {
    require_once __DIR__ . '/../digiquali.main.inc.php';
} elseif (file_exists('../../digiquali.main.inc.php')) {
    require_once __DIR__ . '/../../digiquali.main.inc.php';
} else {
    die('Include of digiquali main fails');
}

// Get module parameters
$objectType = GETPOST('object_type', 'alpha');
if (!in_array($objectType, ['control', 'survey'])) {
    $objectType = 'control';
}

// Load DigiQuali libraries
require_once __DIR__ . '/../../class/' . $objectType . '.class.php';
require_once __DIR__ . '/../../class/sheet.class.php';
require_once __DIR__ . '/../../class/question.class.php';
require_once __DIR__ . '/../../class/questiongroup.class.php';
require_once __DIR__ . '/../../class/answer.class.php';
require_once __DIR__ . '/../../lib/digiquali_answer.lib.php';
require_once __DIR__ . '/../../lib/digiquali_answer_wizard.lib.php';
require_once __DIR__ . '/../../lib/digiquali_pwa.lib.php';
require_once __DIR__ . '/../../lib/digiquali_control.lib.php';

global $conf, $db, $hookmanager, $langs, $user;

saturne_load_langs();

// Get parameters
$id         = GETPOST('id', 'int');
$action     = GETPOST('action', 'aZ09');
$backtopage = GETPOST('backtopage', 'alpha');

// The page to go back to once done: the list, unless the control was started from another page of this site
if (!preg_match('/^\/[^\/]/', $backtopage)) {
    $backtopage = '';
}
$pwaBackUrl = $backtopage ?: dol_buildpath('/digiquali/view/frontend/pwa_' . $objectType . 's.php', 1) . '?source=pwa';

// Initialize technical objects
$className  = ucfirst($objectType);
$object     = new $className($db);
$className  = $className . 'Line';
$objectLine = new $className($db);
$sheet      = new Sheet($db);

$hookmanager->initHooks(['pwaanswer', $objectType . 'card']);

$object->fetch($id);

$permissionToRead  = $user->hasRight('digiquali', $objectType, 'read');
$permissionToWrite = $user->hasRight('digiquali', $objectType, 'write');

// A control ends with its verdict, as on its card : the signature of the user and the lock come with it
$permissionToSetVerdict = $objectType == 'control' && !empty($permissionToWrite) && $user->hasRight('digiquali', 'control', 'setverdict');

if (empty($permissionToRead)) {
    accessforbidden();
}
if ($object->id <= 0) {
    accessforbidden($langs->trans('ErrorRecordNotFound'));
}

// The verdict is given at the end of a draft control, the one a quick verdict of the public page created included : the
// choice made at the end replaces it. A control validated without verdict is finished the same way
$canSetVerdict = $permissionToSetVerdict && ($object->status == $object::STATUS_DRAFT || ($object->status == $object::STATUS_VALIDATED && empty($object->verdict)));

// A collect session is the template of its responses and is never answered, nor is a response once its session is
// closed (see lib/digiquali_survey.lib.php) : both are shown read only, and nothing posted here changes them
$sessionNotice = [];
if ($objectType == 'survey') {
    require_once __DIR__ . '/../../lib/digiquali_survey.lib.php';
    if (digiquali_survey_is_session($object)) {
        $sessionNotice = ['SurveySessionTemplateTitle', 'SurveySessionTemplateNotAnswered', 'info'];
    } elseif ((int) $object->status === Survey::STATUS_DRAFT && digiquali_survey_response_session_closed($object)) {
        $sessionNotice = ['SurveySessionClosedPublic', 'SurveySessionClosedNotSent', 'warning'];
    }
}

// The photos, the voice messages and the comment of a control are its own, beside the answers : they stay editable
// until it is locked, like on its card
$canEditControlMedias = $objectType == 'control' && !empty($permissionToWrite) && $object->status < $object::STATUS_LOCKED;

/*
 * Actions
 */

// The comment of the control is its public note, the one the public control page shows. The page shows it as plain
// text : a note written with the editor of the card is only replaced once the text itself is changed, its formatting
// would be lost otherwise
$controlNoteText   = $objectType == 'control' ? trim(dol_string_nohtmltag((string) $object->note_public, 0)) : '';
$postedControlNote = trim(GETPOST('note_public', 'alphanohtml'));

// Saved as it is typed
if ($action == 'save_note') {
    $noteSaved = false;
    if ($canEditControlMedias) {
        $noteSaved = $postedControlNote === $controlNoteText || $object->setValueFrom('note_public', $postedControlNote, '', null, 'text', '', $user) > 0;
    }

    top_httphead('application/json');
    print json_encode(['success' => $noteSaved]);
    exit;
}

if ($action == 'save' && !empty($permissionToWrite)) {
    // The comment of the control goes with the answers when the page is sent as a whole
    if ($canEditControlMedias && GETPOSTISSET('note_public') && $postedControlNote !== $controlNoteText) {
        $object->setValueFrom('note_public', $postedControlNote, '', null, 'text', '', $user);
    }

    // Handles both the per-answer autosave and the full form submit. It never validates the
    // object: that only happens when $_POST['public_interface'] is set, which this page never sends.
    // A validated control only receives its verdict here : its answers stay the ones it was validated with
    $isAutoSave = false;
    if ($objectType != 'control' || $object->status == $object::STATUS_DRAFT) {
        require_once __DIR__ . '/../../core/tpl/digiquali_answers_save_action.tpl.php';
    }

    // $isAutoSave is set by the template above. A real submit means the user is done: without
    // this the page would simply redraw itself, which looks like the button did nothing since
    // the answers were already saved as they were given. A submit the template refused (a session,
    // or a response of a closed one, see $sessionNotice) validates nothing : the page shows why
    if (empty($isAutoSave) && empty($sessionNotice)) {
        // Locking the answers is irreversible for the user, so it only happens through the
        // explicit confirmation sheet, never as a side effect of saving
        if (GETPOSTINT('validate_object') && $object->status == $object::STATUS_DRAFT) {
            $object->validate($user);
            if ($sheet->type == 'survey') {
                $object->setLocked($user);
            }
            $object->call_trigger(dol_strtoupper($object->element) . '_SAVEANSWER', $user);
        }

        // Verdict chosen at the end of the control : it is signed and locked in the same go, so that it shows on the
        // public page of its object right away
        $verdict = GETPOSTINT('verdict');
        if ($canSetVerdict && in_array($verdict, [1, 2], true) && $object->status == $object::STATUS_VALIDATED) {
            $finishResult = digiquali_pwa_finish_control($object, $user, $verdict, GETPOST('controller_signature', 'none'));
            if (!empty($finishResult['locked'])) {
                setEventMessages($langs->trans('PwaControlLocked'), []);
            } elseif (!empty($finishResult['blockers'])) {
                $lockStepsLeft = array_map(function ($blocker) use ($langs) {
                    return $langs->transnoentities($blocker);
                }, $finishResult['blockers']);
                setEventMessages($langs->trans('PwaControlNotLockedYet') . ' ' . implode(', ', $lockStepsLeft), [], 'warnings');
            } else {
                setEventMessages($finishResult['error'], [], 'errors');
            }
        } else {
            setEventMessages($langs->trans('AnswerSaved'), []);
        }

        header('Location: ' . $pwaBackUrl);
        exit;
    }
}

if (!empty($permissionToWrite) && empty($sessionNotice)) {
    // Actions uploadPhoto, uploadFile, deletePhoto, deleteFile, add_audio, delete_audio posted by the Saturne media block.
    // It replays the HTML of the response to refresh itself, so this must not redirect.
    require __DIR__ . '/../../core/tpl/actions/digiquali_media_block_actions.tpl.php';

    // A photo added to the folder of the control, or its photo removed : the control keeps one, the public control page
    // showing only that one
    if ($canEditControlMedias && in_array($action, ['uploadPhoto', 'linkPhoto', 'deletePhoto'], true) && GETPOST('sub_dir', 'alphanohtml') === digiquali_control_photo_sub_dir($object)) {
        digiquali_control_refresh_photo($object, $user);
    }
}

// Read only from here, as the public answer page shows a closed response : no field, no button to finish
if (!empty($sessionNotice)) {
    $object->status = $object::STATUS_LOCKED;
}

/*
 * View
 */

$title    = $langs->trans('Answers') . ' - ' . $object->ref;
$help_url = 'FR:Module_DigiQuali';
// llxHeader() does not load the Saturne assets on its own, and the media block needs both its
// JS and its CSS: without saturne.min.css the linked photos render unconstrained.
$moreJS   = ['/saturne/js/saturne.min.js', '/digiquali/js/digiquali.min.js'];
$moreCSS  = ['/saturne/css/saturne.min.css', '/digiquali/css/digiquali.min.css'];

// End of a control : its verdict, then the signature of the user when the lock still waits for it
$showVerdict = $canSetVerdict;
$mustSign    = $showVerdict && digiquali_pwa_control_must_sign($object, $user);
if ($mustSign) {
    $moreJS[] = '/saturne/js/includes/signature-pad.min.js';
}

$conf->dol_hide_topmenu  = 1;
$conf->dol_hide_leftmenu = 1;

llxHeader('', $title, $help_url, '', 0, 0, $moreJS, $moreCSS, '', 'template-pwa pwa-answer');

// Installed as an app there is no browser back button, so the header carries the way out
$pwaHeaderBackUrl    = $pwaBackUrl;
$pwaHeaderCenterHtml = '<div class="pwa-header-indicator"><i class="fas fa-clipboard-check"></i> ' . dol_escape_htmltag($object->ref) . '</div>';
require_once __DIR__ . '/../../core/tpl/frontend/digiquali_pwa_header.tpl.php';

$sheet->fetch($object->fk_sheet);
$questionsAndGroups = $sheet->fetchQuestionsAndGroups();
$wizardSteps        = digiquali_answer_wizard_build_steps($object, $questionsAndGroups);

print '<form method="POST" action="' . $_SERVER['PHP_SELF'] . '?action=save&id=' . $object->id . '&object_type=' . $object->element . (!empty($backtopage) ? '&backtopage=' . urlencode($backtopage) : '') . '" id="saveObject" enctype="multipart/form-data">';
print '<input type="hidden" name="token" value="' . newToken() . '">';
print '<input type="hidden" name="action" value="save">';

print '<div class="question-answer-container question-answer-container-pwa">';

if (!empty($sessionNotice)) {
    print saturne_show_notice($langs->transnoentities($sessionNotice[0]), $langs->transnoentities($sessionNotice[1]), $sessionNotice[2], 'pwa-answer-session', true, false);
}

// Intro screen: what is being answered
ob_start();
require __DIR__ . '/../../core/tpl/frontend/pwa_answer_object_header.tpl.php';
$wizardIntroHtml = ob_get_clean();

// After the questions: the photos, the voice messages and the comment of a control
$wizardAfterStepsHtml = '';
if ($objectType == 'control') {
    ob_start();
    require __DIR__ . '/../../core/tpl/frontend/pwa_answer_control_medias.tpl.php';
    $wizardAfterStepsHtml = ob_get_clean();
}

// Summary screen: the verdict of a control, otherwise save everything and go back to the list
ob_start();
if ($showVerdict) {
    require __DIR__ . '/../../core/tpl/frontend/pwa_control_verdict.tpl.php';
} elseif ($object->status == $object::STATUS_DRAFT && !empty($permissionToWrite)) {
    print '<div class="answer-wizard__summary-actions">';
    print '<button type="button" class="answer-wizard__button answer-wizard__button--primary answer-wizard__finish">' . $langs->trans('AnswerWizardFinish') . '</button>';
    print '</div>';
}
$wizardSummaryExtraHtml = ob_get_clean();

$isFrontend            = true;
$wizardExtraClass      = 'answer-wizard--pwa';
$wizardValidateConfirm = !$showVerdict;
require __DIR__ . '/../../core/tpl/frontend/digiquali_answer_wizard.tpl.php';

print '</div>';
print '</form>';

// Required by the media block: without it, picking a photo silently does nothing
require_once dol_buildpath('/saturne/core/tpl/medias/photo_editor_modal.tpl.php');

llxFooter();
$db->close();
