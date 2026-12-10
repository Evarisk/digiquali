<?php
/* Copyright (C) 2022-2024 EVARISK <technique@evarisk.com>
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
 * \file    core/tpl/digiquali_answers_save_action.tpl.php
 * \ingroup digiquali
 * \brief   Template page for answers save action
 */

/**
 * The following vars must be defined:
 * Global     : $conf, $langs, $user
 * Parameters : $action
 * Objects    : $object, $objectLine, $sheet
 */

if ($action == 'save') {
    $isAutoSave = false;
    $data = [];

    $rawPost = file_get_contents('php://input');
    if (!empty($rawPost) && strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
        $jsonPost = json_decode($rawPost, true);
        if (isset($jsonPost['autoSave']) && $jsonPost['autoSave'] == true) {
            $isAutoSave = true;
            $data = $jsonPost;
        }
    } elseif (GETPOST('autoSave', 'alpha') === 'true') {
        $isAutoSave = true;
        $data = $_POST;
    }

    $id = GETPOST('id', 'int');

    if ($id > 0 && empty($object->id)) {
        $object->fetch($id);
    }

    // A response of a collect session closes with its session : once the planned closing date is past, nothing is saved
    // any more, whichever page the answer comes through, and the session gets closed at that moment
    if ($object->element == 'survey' && $object->id > 0) {
        require_once __DIR__ . '/../../lib/digiquali_survey.lib.php';

        // A collect session is the template of its responses: it is never answered itself, its answers would be those
        // of nobody. Its card shows its questions read only, this stops a request sent anyway
        if (digiquali_survey_is_session($object)) {
            if ($isAutoSave) {
                top_httphead('application/json');
                http_response_code(409);
                print json_encode(['success' => false, 'code' => 'session_template', 'message' => $langs->transnoentities('SurveySessionTemplateNotAnswered')]);
                exit;
            }
            setEventMessages($langs->transnoentities('SurveySessionTemplateNotAnswered'), [], 'errors');
            $action = '';
            return;
        }

        if (digiquali_survey_response_session_closed($object)) {
            if ($isAutoSave) {
                top_httphead('application/json');
                http_response_code(409);
                print json_encode(['success' => false, 'code' => 'session_closed', 'message' => $langs->transnoentities('SurveySessionClosedNotSaved')]);
                exit;
            }
            // A full submit shows the page again, read only, with the reason
            setEventMessages($langs->transnoentities('SurveySessionClosedNotSaved'), [], 'errors');
            $action = '';
            return;
        }
    }

    $sheet->fetch($object->fk_sheet);
    $questions = $sheet->fetchAllQuestions();

    if (!empty($questions)) {
        $lineClass = get_class($objectLine);
        $fkField = ($object->element === 'survey') ? 'fk_survey' : 'fk_control';
        
        foreach ($questions as $question) {
            // If AutoSave, ONLY process the specific question to save time
            if ($isAutoSave) {
                if (!isset($data['questionId']) || $question->id != $data['questionId']) {
                    continue;
                }
            }

            $line = new $lineClass($db);
            $resLines = $line->fetchFromParentWithQuestion($object->id, $question->id);
            
            $lineExists = false;
            // fetchFromParentWithQuestion usually returns an array of objects
            if (is_array($resLines) && count($resLines) > 0) {
                $line = array_shift($resLines);
                $lineExists = true;
            } else {
                // Init new line properties manually if it doesn't exist
                $line->$fkField = $object->id;
                $line->fk_question = $question->id;
                $line->status = 1;
            }
            
            // The auto-save reads a JSON body, which GETPOST() does not : its values get the filters of a full submit
            // below, the answer of a multiple photos question is rebuilt further down
            if ($isAutoSave) {
                if (isset($data['answer']) && is_scalar($data['answer'])) {
                    $line->answer = $question->type == Question::TYPE_PHOTO_MULTIPLE ? (string) $data['answer'] : sanitizeVal((string) $data['answer'], 'alphanohtml');
                }
                if (isset($data['comment']) && is_scalar($data['comment'])) {
                    $line->comment = sanitizeVal((string) $data['comment'], 'alphanohtml');
                }
            } else {
                if (isset($_POST['answer' . $question->id])) {
                    // The default filter strips the quotes, which would break a JSON answer : it is rebuilt below instead
                    $line->answer = GETPOST('answer' . $question->id, ($question->type == Question::TYPE_PHOTO_MULTIPLE ? 'none' : 'alphanohtml'));
                }
                if (isset($_POST['comment' . $question->id])) {
                    $line->comment = GETPOST('comment' . $question->id);
                }
            }

            // Only the rows that fit the expected shape are kept, the answer comes from the browser
            if ($question->type == Question::TYPE_PHOTO_MULTIPLE && $line->answer !== null) {
                require_once __DIR__ . '/../../lib/digiquali_answer.lib.php';
                $line->answer = digiquali_photo_multiple_sanitize((string) $line->answer);
            }

            // Calculate and set the score on the line
            if ($line->answer !== null) {
                $line->earned_points = $question->calculateEarnedPoints($line->answer);
                if ($question->points > 0) {
                    $line->score_rate = $line->earned_points / (float)$question->points;
                } else {
                    $line->score_rate = 0;
                }
            }

            if ($lineExists) {
                if ($line->id > 0) {
                    $res = $line->update($user);
                    if ($res < 0) {
                        setEventMessages($line->error, $line->errors, 'errors');
                    }
                }
            } else {
                if ($line->$fkField > 0 && $line->fk_question > 0) {
                    $line->date_creation = dol_now();
                    $res = $line->create($user);
                    if ($res < 0) {
                        setEventMessages($line->error, $line->errors, 'errors');
                    }
                }
            }
        }

        // The lines above are saved through their own ControlLine/SurveyLine instances, so the
        // $object->lines loaded at the top of the page is now stale. Reload it so every counter
        // recomputed further down (answered-questions progress bar, per-group answer counters and
        // statistics) reflects the answer that was just saved, including questions inside groups.
        if ($object->id > 0) {
            $object->fetchLines();
        }
    }

    if (GETPOSTISSET('public_interface')) {
        $object->validate($user);
        if ($sheet->type == 'survey') {
            $object->setLocked($user);
        }

        $object->call_trigger(dol_strtoupper($object->element) . '_SAVEANSWER', $user);

        setEventMessages($langs->trans('AnswerSaved'), []);
        header('Location: ' . $_SERVER['PHP_SELF'] . (GETPOSTISSET('track_id') ? '?track_id=' . GETPOST('track_id', 'alpha')  . '&object_type=' . GETPOST('object_type', 'alpha') . '&document_type=' . GETPOST('document_type', 'alpha') . '&entity=' . $conf->entity : '?id=' . GETPOST('id', 'int')));
        exit;
    }
}
