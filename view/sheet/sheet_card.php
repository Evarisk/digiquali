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
 *   	\file       view/sheet/sheet_card.php
 *		\ingroup    digiquali
 *		\brief      Page to create/edit/view sheet
 */

// Load DigiQuali environment
if (file_exists('../digiquali.main.inc.php')) {
	require_once __DIR__ . '/../digiquali.main.inc.php';
} elseif (file_exists('../../digiquali.main.inc.php')) {
	require_once __DIR__ . '/../../digiquali.main.inc.php';
} else {
	die('Include of digiquali main fails');
}

// Libraries
require_once DOL_DOCUMENT_ROOT . '/core/class/doleditor.class.php';
require_once DOL_DOCUMENT_ROOT . '/categories/class/categorie.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/html.formprojet.class.php';

require_once __DIR__ . '/../../class/sheet.class.php';
require_once __DIR__ . '/../../class/question.class.php';
require_once __DIR__ . '/../../class/questiongroup.class.php';
require_once __DIR__ . '/../../lib/digiquali_sheet.lib.php';
require_once __DIR__ . '/../../lib/digiquali_linked_object.lib.php';

// Global variables definitions
global $conf, $db, $hookmanager, $langs, $user;

// Load translation files required by the page
saturne_load_langs(["other", "product", 'bills', 'orders']);

// Get parameters
$id                  = GETPOST('id', 'int');
$ref                 = GETPOST('ref', 'alpha');
$action              = GETPOST('action', 'aZ09');
$subaction           = GETPOST('subaction', 'aZ09');
$confirm             = GETPOST('confirm', 'alpha');
$cancel              = GETPOST('cancel', 'aZ09');
$contextpage         = GETPOST('contextpage', 'aZ') ?GETPOST('contextpage', 'aZ') : 'sheetcard'; // To manage different context of search
$backtopage          = GETPOST('backtopage', 'alpha');
$backtopageforcancel = GETPOST('backtopageforcancel', 'alpha');

// Initialize technical objects
// Technical objets
$object        = new Sheet($db);
$question      = new Question($db);
$questionGroup = new QuestionGroup($db);
$extrafields   = new ExtraFields($db);
$category      = new Categorie($db);

// View objects
$form        = new Form($db);
$formproject = new FormProjets($db);

$hookmanager->initHooks(array('sheetcard', 'globalcard')); // Note that conf->hooks_modules contains array

// Fetch optionals attributes and labels
$extrafields->fetch_name_optionals_label($object->table_element);

$search_array_options = $extrafields->getOptionalsFromPost($object->table_element, '', 'search_');

// Initialize array of search criterias
$searchAll = GETPOST("search_all", 'alpha');
$search = array();
foreach ($object->fields as $key => $val) {
	if (GETPOST('search_'.$key, 'alpha')) $search[$key] = GETPOST('search_'.$key, 'alpha');
}

if (empty($action) && empty($id) && empty($ref)) $action = 'view';

// Load object
include DOL_DOCUMENT_ROOT.'/core/actions_fetchobject.inc.php'; // Must be include, not include_once.

$permissiontoread   = $user->hasRight('digiquali', 'sheet', 'read');
$permissiontoadd    = $user->hasRight('digiquali', 'sheet', 'write'); // Used by the include of actions_addupdatedelete.inc.php and actions_lineupdown.inc.php
$permissiontodelete = $user->hasRight('digiquali', 'sheet', 'delete') || ($permissiontoadd && isset($object->status) && $object->status == $object::STATUS_DRAFT);

// Types offered in the forms: a type turned off in the Modules page is left out, the sheet that has it keeps it
$sheetTypes = array_filter($object->fields['type']['arrayofkeyval'], function (string $type) use ($object): bool {
    return digiquali_feature_enabled($type) || ($object->id > 0 && $object->type == $type);
}, ARRAY_FILTER_USE_KEY);

// Security check - Protection if external user
saturne_check_access($permissiontoread, $object);

/*
 * Actions
 */

$parameters = array();
$reshook = $hookmanager->executeHooks('doActions', $parameters, $object, $action); // Note that $action and $object may have been modified by some hooks
if ($reshook < 0) setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');

if (empty($reshook)) {
	$error = 0;

	$backurlforlist = dol_buildpath('/digiquali/view/sheet/sheet_list.php', 1);

	if (empty($backtopage) || ($cancel && empty($id))) {
		if (empty($backtopage) || ($cancel && strpos($backtopage, '__ID__'))) {
			if (empty($id) && (($action != 'add' && $action != 'create') || $cancel)) $backtopage = $backurlforlist;
			else $backtopage = dol_buildpath('/digiquali/view/sheet/sheet_card.php', 1).'?id='.($id > 0 ? $id : '__ID__');
		}
	}

    // Block content-modifying actions on read-only (locked/archived) objects. The control period and the default nature
    // of the controls decide the next control dates and the nature of the new controls, not the questions : they stay
    // editable on a locked sheet, still in use, not on an archived one
    $modifyingActions   = ['addQuestionGroup', 'addQuestion', 'unlinkQuestion', 'unlinkQuestionGroup', 'update', 'moveLine', 'set_mandatory'];
    $controlRuleActions = ['setcontrolperiod', 'setdefault_control_mandatory'];
    $isControlRuleAction = in_array($action, $controlRuleActions) && isset($object->status) && $object->status != Sheet::STATUS_ARCHIVED;
    if ((in_array($action, $modifyingActions) || preg_match('/^set[a-z]/', $action)) && !$isControlRuleAction && isset($object->status) && !$object->isModifiable()) {
        setEventMessages($langs->trans('ObjectIsReadOnly', ucfirst($langs->transnoentities('The' . ucfirst($object->element)))), [], 'warnings');
        $action = '';
    }

    if ($action == 'addQuestionGroup' && $permissiontoadd) {
        $questionGroupId = GETPOST('questionGroupId');
        $targetQuestionGroupId = GETPOST('targetGroupId');
        if ($questionGroupId > 0) {
			$questionGroup->fetch($questionGroupId);

			// Linked new group to its parent (it could be the model or another group of the model)
			if ($targetQuestionGroupId == 0) {
				$targetLinkedId = $id;
				$targetElementType = $object->element;
			} else {
				$targetLinkedId = $targetQuestionGroupId;
				$targetElementType = 'questiongroup';
			}
			$questionGroup->add_object_linked('digiquali_' . $targetElementType, $targetLinkedId);

            if ($targetQuestionGroupId > 0) {
				$object->updateQuestionsAndGroupsPosition([], [], true, $targetQuestionGroupId, 'digiquali_questiongroup');
			} else {
				$object->updateQuestionsAndGroupsPosition([], [], true);
			}

            // #2932: the event names the added group
            $object->context['added_refs'] = [$questionGroup->ref];
            $object->call_trigger('SHEET_ADDQUESTIONGROUP', $user);
            setEventMessages($langs->trans('AddQuestionGroupLink', 1) . ' ' . $questionGroup->ref, []);
            header("Location: " . $_SERVER['PHP_SELF'] . '?id=' . GETPOST('id'));
            exit;
        }
    }

	if ($action == 'addQuestion' && $permissiontoadd) {
		$questionIds = GETPOST('questionId', 'array');
		$isAjax      = GETPOSTINT('ajax');

		if (is_array($questionIds) && !empty($questionIds)) {
			// Add questions to target group or to sheet root
			$targetQuestionGroupId = GETPOSTINT('targetGroupId');
			if ($targetQuestionGroupId == 0) {
				$targetLinkedId    = $id;
				$targetElementType = $object->element;
			} else {
				$targetLinkedId    = $targetQuestionGroupId;
				$targetElementType = 'questiongroup';
			}

			$addedRefs = [];
			foreach ($questionIds as $questionId) {
				if ($questionId > 0 && $question->fetch($questionId) > 0) {
					$question->add_object_linked('digiquali_' . $targetElementType, $targetLinkedId);

					// Reindex after each add so every new question gets its own sequential position
					if ($targetQuestionGroupId > 0) {
						$object->updateQuestionsAndGroupsPosition([], [], true, $targetQuestionGroupId, 'digiquali_questiongroup');
					} else {
						$object->updateQuestionsAndGroupsPosition([], [], true);
					}

					$addedRefs[] = $question->ref;
				}
			}

			if (!empty($addedRefs)) {
				// #2932: the event names the added questions
				$object->context['added_refs'] = $addedRefs;
				$object->call_trigger('SHEET_ADDQUESTION', $user);
				setEventMessages($langs->trans('AddQuestionLink', count($addedRefs)) . ' ' . implode(', ', $addedRefs), []);
			}

			if (empty($isAjax)) {
				header("Location: " . $_SERVER['PHP_SELF'] . '?id=' . $id);
				exit;
			}
			// Ajax: do not redirect, fall through to re-render the refreshed sheet card
		} elseif (empty($isAjax)) {
			setEventMessages($langs->trans('ErrorNoQuestionSelected'), null, 'errors');
		}
	}

	if ($action == 'unlinkQuestion' && $permissiontoadd) {
		$questionId    = GETPOSTINT('questionId');
		$parentGroupId = GETPOSTINT('parentGroupId');

		if ($questionId > 0 && $question->fetch($questionId) > 0) {
			// Remove only the link of the clicked line: the question can also belong to other sheets and groups
			$sourceId   = $parentGroupId > 0 ? $parentGroupId : $object->id;
			$sourceType = $parentGroupId > 0 ? 'digiquali_questiongroup' : 'digiquali_sheet';

			if ($question->deleteObjectLinked($sourceId, $sourceType, $questionId, 'digiquali_question') > 0) {
				$object->context['removed_ref'] = $question->ref;
				$object->call_trigger('SHEET_REMOVEQUESTION', $user);
				setEventMessages($langs->trans('removeQuestionLink') . ' ' . $question->ref, []);
			} else {
				setEventMessages($question->error, $question->errors, 'errors');
			}
		}

		header("Location: " . $_SERVER['PHP_SELF'] . '?id=' . GETPOST('id') . '&page_y=' . GETPOST('page_y'));
		exit;
	}

    if ($action == 'unlinkQuestionGroup' && $permissiontoadd) {
        $questionGroupId = GETPOSTINT('questionGroupId');
        $parentGroupId   = GETPOSTINT('parentGroupId');

        if ($questionGroupId > 0 && $questionGroup->fetch($questionGroupId) > 0) {
            // Remove only the link of the clicked line: the group can also belong to other sheets and groups
            $sourceId   = $parentGroupId > 0 ? $parentGroupId : $object->id;
            $sourceType = $parentGroupId > 0 ? 'digiquali_questiongroup' : 'digiquali_sheet';

            if ($questionGroup->deleteObjectLinked($sourceId, $sourceType, $questionGroup->id, 'digiquali_questiongroup') > 0) {
                $object->context['removed_ref'] = $questionGroup->ref;
                $object->call_trigger('SHEET_REMOVEQUESTIONGROUP', $user);
                setEventMessages($langs->trans('RemoveQuestionGroupLink') . ' ' . $questionGroup->ref, []);
            } else {
                setEventMessages($questionGroup->error, $questionGroup->errors, 'errors');
            }
        }

        header("Location: " . $_SERVER['PHP_SELF'] . '?id=' . GETPOST('id') . '&page_y=' . GETPOST('page_y'));
        exit;
    }

	if ($action == 'add' && $permissiontoadd && !$cancel) {
		// linked_object comes as an array (multiselect) or a scalar (single select in unique mode)
		$linkedObjectsPost = GETPOST('linked_object', 'array');
		if (empty($linkedObjectsPost) && dol_strlen(GETPOST('linked_object', 'alphanohtml')) > 0) {
			$linkedObjectsPost = [GETPOST('linked_object', 'alphanohtml')];
		}
		$showArray = [];
		if (!empty($linkedObjectsPost)) {
			foreach ($linkedObjectsPost as $linked_object_type) {
				$showArray[$linked_object_type] = 1;
			}
		} else {
			setEventMessages($langs->trans('NoLinkedObjectSelected'), null, 'errors');
			if (dol_strlen(GETPOST('label')) > 0) {
				header("Location: " . $_SERVER['PHP_SELF'] . '?action=create&label=' . GETPOST('label'));
				exit;
			}
		}
		$object->element_linked = json_encode($showArray);

		$object->default_control_tags = json_encode(GETPOST('default_control_tags', 'array'));
		// The generic add/update include re-reads this 'text' field with GETPOST(..., 'nohtml'),
		// which warns on the array posted by the multiselect : hand it the encoded value
		$_POST['default_control_tags'] = $object->default_control_tags;
		$_POST['show_project'] = GETPOST('ctrl_show_project');
		$_POST['show_tags'] = GETPOST('ctrl_show_tags');

		if (empty(GETPOST('categories', 'array'))) {
			$category->fetch($conf->global->DIGIQUALI_SHEET_DEFAULT_TAG);
			$defaultCategory[] = $category->id;
			$_POST['categories'] = $defaultCategory;
		}
	}

	if ($action == 'update' && $permissiontoadd) {
		// linked_object comes as an array (multiselect) or a scalar (single select in unique mode)
		$linkedObjectsPost = GETPOST('linked_object', 'array');
		if (empty($linkedObjectsPost) && dol_strlen(GETPOST('linked_object', 'alphanohtml')) > 0) {
			$linkedObjectsPost = [GETPOST('linked_object', 'alphanohtml')];
		}
		$showArray = [];
		if (!empty($linkedObjectsPost)) {
			foreach ($linkedObjectsPost as $linked_object_type) {
				$showArray[$linked_object_type] = 1;
			}
		}
		$object->element_linked = json_encode($showArray);

		$object->default_control_tags = json_encode(GETPOST('default_control_tags', 'array'));
		// The generic add/update include re-reads this 'text' field with GETPOST(..., 'nohtml'),
		// which warns on the array posted by the multiselect : hand it the encoded value
		$_POST['default_control_tags'] = $object->default_control_tags;
		$_POST['show_project'] = GETPOST('ctrl_show_project');
		$_POST['show_tags'] = GETPOST('ctrl_show_tags');

		if (empty(GETPOST('categories', 'array'))) {
			$category->fetch($conf->global->DIGIQUALI_SHEET_DEFAULT_TAG);
			$defaultCategory[] = $category->id;
			$_POST['categories'] = $defaultCategory;
		} else {
			$object->setCategories(GETPOST('categories', 'array'));
		}
	}

	if ($action == 'moveLine' && $permissiontoadd) {
		$newPositionsArray = json_decode(file_get_contents('php://input'), true);

		// Only the positions change : sheet.js cancels a move out of the parent, so the links of the moved line stay as they are
		$groupId = GETPOST('groupId', 'int');

		if ($groupId >= 0) {
			$questionPositions = [];
			foreach ($newPositionsArray['question_positions'] as $singleQuestionPosition) {
				$questionPositions[$singleQuestionPosition['position']] = $singleQuestionPosition['id'];
			}
			$questionGroupPositions = [];
			foreach ($newPositionsArray['questiongroup_positions'] as $singleQuestionGroupPosition) {
				$questionGroupPositions[$singleQuestionGroupPosition['position']] = $singleQuestionGroupPosition['id'];
			}
			if ($groupId == 0) {
				$object->updateQuestionsAndGroupsPosition($questionPositions, $questionGroupPositions);
			} else {
				$group = new QuestionGroup($object->db);
				$group->fetch($groupId);
				$group->updateQuestionsPositions($questionPositions);
				$group->updateQuestionGroupsPositions($questionGroupPositions);
				$object->context['sorted_group_ref'] = $group->ref;
			}

			// #2932: the new order is what the controls and their documents show, the sheet keeps a trace of it
			$object->call_trigger('SHEET_SORTQUESTIONS', $user);
		}
	}

	// Action to delete
	if ($action == 'confirm_delete' && !empty($permissiontodelete)) {
		if (!($object->id > 0)) {
			dol_print_error('', 'Error, object must be fetched before being deleted');
			exit;
		}

		if (method_exists($object, 'isErasable') && $object->isErasable() <= 0) {
			$langs->load("errors");
			$object->errors = $langs->trans('ErrorQuestionUsedInSheet',$object->ref);
			$result = 0;
		} else {
			$result = $object->delete($user);
		}

		if ($result > 0) {
			// Delete OK
			setEventMessages("RecordDeleted", null, 'mesgs');

			header("Location: ".$backurlforlist);
			exit;
		} else {
			$error++;
			if (!empty($object->errors)) {
				setEventMessages(null, $object->errors, 'errors');
			} else {
				setEventMessages($object->error, null, 'errors');
			}
		}
		$action = '';
	}

	// Action clone object: #2929 a clone is a creation, it needs the write right
	if ($action == 'confirm_clone' && $confirm == 'yes' && $permissiontoadd) {
		if ($object->id > 0) {
			$result = $object->createFromClone($user, $object->id);
			if ($result > 0) {
				header("Location: " . $_SERVER['PHP_SELF'] . '?id=' . $result);
				exit();
			} else {
				setEventMessages($object->error, $object->errors, 'errors');
				$action = '';
			}
		}
	}

	// The control period is a positive number of days, months or years : anything else means the sheet has none
	if (in_array($action, ['add', 'update']) && GETPOSTISSET('qc_frequency')) {
		$_POST['qc_frequency']      = GETPOSTINT('qc_frequency') > 0 ? (string) GETPOSTINT('qc_frequency') : '';
		$_POST['qc_frequency_unit'] = in_array(GETPOST('qc_frequency_unit', 'aZ09'), Sheet::PERIOD_UNITS, true) ? GETPOST('qc_frequency_unit', 'aZ09') : 'd';
	}

	// The number and the unit of the period are edited together
	if ($action == 'setcontrolperiod' && $permissiontoadd && !$cancel) {
		$object->qc_frequency      = GETPOSTINT('qc_frequency') > 0 ? GETPOSTINT('qc_frequency') : null;
		$object->qc_frequency_unit = in_array(GETPOST('qc_frequency_unit', 'aZ09'), Sheet::PERIOD_UNITS, true) ? GETPOST('qc_frequency_unit', 'aZ09') : 'd';
		if ($object->update($user) > 0) {
			setEventMessages($langs->trans('RecordSaved'), null);
			// The controls already made keep the former next control date : ask whether they follow
			$alignScope = 'period';
			$action     = !empty($object->getControlsToAlign(false)) ? 'aligncontrols' : '';
		} else {
			setEventMessages($object->error, $object->errors, 'errors');
			$action = '';
		}
	}

	// The controls already made from the sheet do not follow a new rule by themselves : once the nature or the
	// period saved, the card asks whether they do. The update keeps the page to ask it, it redirects otherwise
	$actionBeforeSave = $action;
	if ($action == 'update' && $permissiontoadd) {
		$noback = 1;
	}

	// Actions cancel, add, update, update_extras, confirm_validate, confirm_delete, confirm_deleteline, confirm_clone, confirm_close, confirm_setdraft, confirm_reopen
	include DOL_DOCUMENT_ROOT.'/core/actions_addupdatedelete.inc.php';

	if ($action == 'view' && in_array($actionBeforeSave, ['update', 'setdefault_control_mandatory'])) {
		$alignScope = $actionBeforeSave == 'update' ? 'all' : 'nature';
		if (!empty($object->getControlsToAlign(true, $alignScope == 'all'))) {
			$action = 'aligncontrols';
		} elseif ($actionBeforeSave == 'update') {
			header('Location: ' . str_replace('__ID__', (string) $object->id, $backtopage ?: $backurlforlist));
			exit;
		}
	}

	// The controls already made from the sheet follow its nature and its period
	if ($action == 'confirm_aligncontrols' && $confirm == 'yes' && $permissiontoadd && $object->status != Sheet::STATUS_ARCHIVED) {
		$align  = GETPOST('align', 'aZ09');
		$result = $object->alignControls($align != 'period', $align != 'nature');
		if ($result >= 0) {
			setEventMessages($langs->trans('ControlsAligned', $result), null);
		} else {
			setEventMessages($object->error, $object->errors, 'errors');
		}
		header('Location: ' . $_SERVER['PHP_SELF'] . '?id=' . $object->id);
		exit;
	}

	// Action to set status STATUS_LOCKED
	if ($action == 'confirm_lock' && $permissiontoadd) {
		$object->fetch($id);
		if ( ! $error) {
			$result = $object->setLocked($user, false);
			if ($result > 0) {
                // Need update question status because import allow STATUS_VALIDATED prohibed single add
                if ($object->import_key > 0) {
                    $object->fetchObjectLinked($id, 'digiquali_' . $object->element);
                    if (is_array($object->linkedObjects['digiquali_question']) && !empty($object->linkedObjects['digiquali_question'])) {
                        foreach ($object->linkedObjects['digiquali_question'] as $question) {
                            if ($question->status == Question::STATUS_VALIDATED) {
                                $question->setLocked($user, false);
                            }
                        }
                    }
                }
				// Set locked OK
				$urltogo = str_replace('__ID__', $result, $backtopage);
				$urltogo = preg_replace('/--IDFORBACKTOPAGE--/', $id, $urltogo); // New method to autoselect project after a New on another form object creation
				header("Location: " . $urltogo);
				exit;
			} else {
				// Set locked KO
				if ( ! empty($object->errors)) setEventMessages(null, $object->errors, 'errors');
				else setEventMessages($object->error, null, 'errors');
			}
		}
	}

    // Action to set status STATUS_ARCHIVED.
    if ($action == 'confirm_archive' && $permissiontoadd) {
        $object->fetch($id);
        if (!$error) {
            $result = $object->setArchived($user);
            if ($result > 0) {
                // Set Archived OK.
                $urltogo = str_replace('__ID__', $result, $backtopage);
                $urltogo = preg_replace('/--IDFORBACKTOPAGE--/', $id, $urltogo); // New method to autoselect project after a New on another form object creation.
                header('Location: ' . $urltogo);
                exit;
            } elseif (!empty($object->errors)) { // Set Archived KO.
                setEventMessages('', $object->errors, 'errors');
            } else {
                setEventMessages($object->error, [], 'errors');
            }
        }
    }

    // Action to set status back to STATUS_VALIDATED from STATUS_ARCHIVED.
    if ($action == 'confirm_unarchive' && $permissiontoadd) {
        $object->fetch($id);
        if (!$error) {
            $result = $object->setUnarchived($user);
            if ($result > 0) {
                // Set Unarchived OK.
                $urltogo = str_replace('__ID__', $result, $backtopage);
                $urltogo = preg_replace('/--IDFORBACKTOPAGE--/', $id, $urltogo);
                header('Location: ' . $urltogo);
                exit;
            } elseif (!empty($object->errors)) { // Set Unarchived KO.
                setEventMessages('', $object->errors, 'errors');
            } else {
                setEventMessages($object->error, [], 'errors');
            }
        }
    }

    if ($action == 'set_mandatory' && $permissiontoadd) {
        $questionId = GETPOST('questionId', 'int');
		$questionRef = GETPOST('questionRef', 'alpha');

        if ($questionId > 0) {
            $mandatoryArray = dol_strlen($object->mandatory_questions) > 0 ? json_decode($object->mandatory_questions, true) : [];

            if (in_array($questionId, $mandatoryArray)) {
                $mandatoryArray = array_diff($mandatoryArray, [$questionId]);
				$successMessage = $langs->trans('QuestionUnMandatorized', $questionRef);
			} else {
				$mandatoryArray[] = $questionId;
				$successMessage = $langs->trans('QuestionMandatorized', $questionRef);
			}

            $object->mandatory_questions = json_encode($mandatoryArray);
            $result = $object->update($user);

			if ($result > 0) {
				setEventMessage($successMessage);
				$urltogo = str_replace('__ID__', $result, $backtopage);
				$urltogo = preg_replace('/--IDFORBACKTOPAGE--/', $id, $urltogo); // New method to autoselect project after a New on another form object creation.
				header('Location: ' . $urltogo . '#questionList');
			} else {
                setEventMessages('', $object->errors, 'errors');
            }
        }
    }
}

/*
 * View
 */

$title    = $langs->trans('Sheet');
$help_url = 'FR:Module_DigiQuali';

// Legacy aliases ('contrat' for 'contract') left out : the object would be offered twice (Evarisk/Saturne#1201)
$allObjectsMetadata = saturne_get_objects_metadata();
$objectsMetadata    = array_filter($allObjectsMetadata, function ($objectMetadata) {
	return empty($objectMetadata['alias_of']);
});

saturne_header(1,'', $title, $help_url);

// Control period : a number and its unit (days, months, years)
$periodUnitOptions = ['d' => dol_strtolower($langs->trans('Days')), 'm' => dol_strtolower($langs->trans('Months')), 'y' => dol_strtolower($langs->trans('Years'))];
$printPeriodInputs = function (int $number, string $unit) use ($form, $periodUnitOptions): string {
	$out  = '<input class="flat maxwidth75" type="number" min="1" step="1" name="qc_frequency" value="' . ($number > 0 ? $number : '') . '">';
	$out .= ' ' . $form::selectarray('qc_frequency_unit', $periodUnitOptions, in_array($unit, Sheet::PERIOD_UNITS, true) ? $unit : 'd', 0, 0, 0, '', 0, 0, 0, '', 'maxwidth100');
	return $out;
};
$natureOptions = [0 => $langs->trans('InformativeControl'), 1 => $langs->trans('MandatoryControl')];

// Part to create
if ($action == 'create') {
	print load_fiche_titre($langs->trans('NewSheet'), '', 'object_' . $object->picto);

	print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="action" value="add">';
	if ($backtopage) print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';
	if ($backtopageforcancel) print '<input type="hidden" name="backtopageforcancel" value="'.$backtopageforcancel.'">';

	print dol_get_fiche_head();

	print '<table class="border centpercent tableforfieldcreate sheet-table">'."\n";

	//Label -- Libellé
	print '<tr><td class="fieldrequired">' . $langs->trans("Label") . '</td><td>';
	print '<input class="flat" type="text" size="36" name="label" id="label" value="' . GETPOST('label') . '">';
	print '</td></tr>';

	// Description -- Description
	print '<tr><td class=""><label class="" for="description">' . $langs->trans("Description") . '</label></td><td>';
	$doleditor = new DolEditor('description', GETPOST('description'), '', 90, 'dolibarr_details', '', false, true, $conf->global->FCKEDITOR_ENABLE_SOCIETE, ROWS_3, '90%');
	$doleditor->Create();
	print '</td></tr>';

    // Type -- Type
    print '<tr><td class="fieldrequired">' . $langs->trans('Type') . '</td><td>';
    print $form::selectarray('type', $sheetTypes, GETPOST('type'));
    print '</td></tr>';

	if (!empty($conf->categorie->enabled)) {
		// Categories
		print '<tr><td class="fieldrequired">' . img_picto('', 'category', 'class="paddingrightonly"') . $langs->trans("Categories").'</td><td>';
		$cate_arbo = $form->select_all_categories('sheet', '', 'parent', 64, 0, 1);
		print $form::multiselectarray('categories', $cate_arbo, GETPOST('categories', 'array'), '', 0, 'minwidth100imp maxwidth500 widthcentpercentminusxx');
        print '<a class="butActionNew" href="' . DOL_URL_ROOT . '/categories/index.php?type=sheet&backtopage=' . urlencode($_SERVER['PHP_SELF'] . '?action=create') . '" target="_blank"><span class="fa fa-plus-circle valignmiddle paddingleft" title="' . $langs->trans('AddCategories') . '"></span></a>';
		print "</td></tr>";
	}

	// Control creation options
	print '<tr class="liste_titre"><td colspan="2"><b>' . $langs->trans('ControlCreationOptions') . '</b></td></tr>';

	// Default project for control
	if (!empty($conf->projet->enabled)) {
		print '<tr><td>' . img_picto('', 'project', 'class="paddingrightonly"') . $langs->trans('DefaultControlProject') . '</td><td>';
		print $formproject->select_projects(-1, GETPOSTINT('fk_project'), 'fk_project', 0, 0, 1, 0, 0, 0, 0, '', 1, 0, 'maxwidth500');
		print '</td></tr>';

		// Show project on control
		print '<tr><td>' . $langs->trans('ShowProjectOnControl') . ' ' . img_picto($langs->trans('ShowProjectOnControlHelp'), 'help') . '</td><td>';
		print $form::selectarray('ctrl_show_project', [0 => $langs->trans('No'), 1 => $langs->trans('Yes')], GETPOSTISSET('ctrl_show_project') ? GETPOST('ctrl_show_project') : 1);
		print '</td></tr>';
	}

	// Default control tags
	if (!empty($conf->categorie->enabled)) {
		print '<tr><td>' . img_picto('', 'category', 'class="paddingrightonly"') . $langs->trans('DefaultControlTags') . ' ' . img_picto($langs->trans('DefaultControlTagsHelp'), 'help') . '</td><td>';
		$controlCateArbo = $form->select_all_categories('control', '', 'parent', 64, 0, 1);
		print $form::multiselectarray('default_control_tags', $controlCateArbo, GETPOST('default_control_tags', 'array'), '', 0, 'minwidth100imp maxwidth500 widthcentpercentminusxx');
		print '</td></tr>';

		// Show tags on control
		print '<tr><td>' . $langs->trans('ShowTagsOnControl') . ' ' . img_picto($langs->trans('ShowTagsOnControlHelp'), 'help') . '</td><td>';
		print $form::selectarray('ctrl_show_tags', [0 => $langs->trans('No'), 1 => $langs->trans('Yes')], GETPOSTISSET('ctrl_show_tags') ? GETPOST('ctrl_show_tags') : 1);
		print '</td></tr>';
	}

	// Control period and default nature of the controls
	print '<tr><td>' . $langs->trans('ControlPeriod') . ' ' . img_picto($langs->trans('ControlPeriodHelp'), 'help') . '</td><td>';
	print $printPeriodInputs(GETPOSTINT('qc_frequency'), GETPOSTISSET('qc_frequency_unit') ? GETPOST('qc_frequency_unit', 'aZ09') : 'd');
	print '</td></tr>';

	print '<tr><td>' . $langs->trans('DefaultControlNature') . ' ' . img_picto($langs->trans('DefaultControlNatureHelp'), 'help') . '</td><td>';
	print $form::selectarray('default_control_mandatory', $natureOptions, GETPOSTISSET('default_control_mandatory') ? GETPOSTINT('default_control_mandatory') : 0);
	print '</td></tr>';

    // Linked elements: the shortcut to the configuration is only offered to the users allowed to change it
    $sheetAdminUrl  = dol_buildpath('/digiquali/admin/sheet.php', 1);
    $sheetAdminLink = saturne_check_admin_write_access() ? ' <a href="' . $sheetAdminUrl . '" target="_blank"><span class="opacitymedium">(' . $langs->trans('ConfigureYourObjectsHere') . ')</span></a>' : '';
    print '<tr class="liste_titre"><td colspan="2"><b>' . $langs->trans('ControlledObjectsTitle') . '</b>' . $sheetAdminLink . '</td></tr>';

    if (getDolGlobalInt('DIGIQUALI_SHEET_LINKED_OBJECT_SELECT2')) {
        // Compact dropdown (select2) rendering, opt-in via admin config
        $linkableElementOptions = [];
        foreach ($objectsMetadata as $objectType => $objectMetadata) {
            if (empty($objectMetadata['conf'])) {
                continue;
            }
            $objectLabel = $langs->trans($objectMetadata['langs']);
            $linkableElementOptions[$objectType] = [
                'id'        => $objectType,
                'label'     => $objectLabel,
                'data-html' => img_picto('', $objectMetadata['picto'], 'class="pictofixedwidth"') . $objectLabel,
            ];
        }

        if (!empty($linkableElementOptions)) {
            $selectedLinkedObjects   = GETPOST('linked_object', 'array');
            // addjscombo = 0: skip Dolibarr's select2 init, we enhance it ourselves so the picto shows both in the list and on the selection
            $linkedObjectPlaceholder = 'data-placeholder="' . dol_escape_htmltag($langs->transnoentities('NoLinkedObjectSelected')) . '"';
            print '<tr><td colspan="2">';
            if ($conf->global->DIGIQUALI_SHEET_UNIQUE_LINKED_ELEMENT) {
                print $form->selectarray('linked_object', $linkableElementOptions, (!empty($selectedLinkedObjects) ? reset($selectedLinkedObjects) : ''), 1, 0, 0, $linkedObjectPlaceholder, 0, 0, 0, '', 'minwidth300 maxwidth500 widthcentpercentminusx', 0);
            } else {
                print $form->multiselectArray('linked_object', $linkableElementOptions, $selectedLinkedObjects, 0, 0, 'minwidth300 maxwidth500 widthcentpercentminusx', 0, 0, $linkedObjectPlaceholder, '', '', 0);
            }
            print '</td></tr>';
        } else {
            $noticeMessage = digiquali_sheet_config_notice_message($langs->transnoentities('MissingConfigElementTypeMessage'), $langs->transnoentities('MissingConfigElementTypeAskAdmin'));
            print saturne_show_notice($langs->transnoentities('MissingConfigElementTypeTitle'), $noticeMessage, 'error', 'notice-infos', true);
        }
    } else {
        // Default rendering: one row per controllable object type
        $nbLinkableElements = 0;
        foreach ($objectsMetadata as $objectType => $objectMetadata) {
            if (empty($objectMetadata['conf'])) {
                continue;
            }

            print '<tr><td class="">' . img_picto('', $objectMetadata['picto'], 'class="paddingrightonly"') . $langs->trans($objectMetadata['langs']) . '</td><td>';
            $linkedObjects = empty(GETPOST('linked_object')) ? [] : GETPOST('linked_object');
            if ($conf->global->DIGIQUALI_SHEET_UNIQUE_LINKED_ELEMENT) {
                print '<input type="radio" id="show_' . $objectType . '" name="linked_object[]" value="' . $objectType . '"' . (in_array($objectType, $linkedObjects) ? 'checked' : '') .'>';
            } else {
                print '<input type="checkbox" id="show_' . $objectType . '" name="linked_object[]" value="' . $objectType . '"' . (in_array($objectType, $linkedObjects) ? 'checked' : '') .'>';
            }
            print '</td></tr>';
            $nbLinkableElements++;
        }

        if ($nbLinkableElements == 0) {
            $noticeMessage = digiquali_sheet_config_notice_message($langs->transnoentities('MissingConfigElementTypeMessage'), $langs->transnoentities('MissingConfigElementTypeAskAdmin'));
            print saturne_show_notice($langs->transnoentities('MissingConfigElementTypeTitle'), $noticeMessage, 'error', 'notice-infos', true);
        }
    }



	// Other attributes
	include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_add.tpl.php';

	print '</table>';

	print dol_get_fiche_end();

	print '<div class="center">';
	print '<input type="submit" class="button wpeo-button" name="add" value="'.dol_escape_htmltag($langs->trans("Create")).'">';
	print '&nbsp; ';
	print '<input type="'.($backtopage ? "submit" : "button").'" class="button button-cancel" name="cancel" value="'.dol_escape_htmltag($langs->trans("Cancel")).'"'.($backtopage ? '' : ' onclick="javascript:history.go(-1)"').'>'; // Cancel for create does not post form if we don't know the backtopage
	print '</div>';

	print '</form>';
}

// Part to edit record
if (($id || $ref) && $action == 'edit') {
	print load_fiche_titre($langs->trans('ModifySheet'), '', 'object_' . $object->picto);

	print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
	print '<input type="hidden" name="token" value="'.newToken().'">';
	print '<input type="hidden" name="conf_unique_linked_element" value="'.$conf->global->DIGIQUALI_SHEET_UNIQUE_LINKED_ELEMENT.'">';
	print '<input type="hidden" name="action" value="update">';
	print '<input type="hidden" name="id" value="'.$object->id.'">';
	if ($backtopage) print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';
	if ($backtopageforcancel) print '<input type="hidden" name="backtopageforcancel" value="'.$backtopageforcancel.'">';

	print dol_get_fiche_head();

	print '<table class="border centpercent tableforfieldedit sheet-table">'."\n";

	//Ref -- Ref
	print '<tr><td class="titlefieldcreate fieldrequired">' . $langs->trans("Ref") . '</td><td>';
	print $object->ref;
	print '</td></tr>';

	//Label -- Libellé
	print '<tr><td class="fieldrequired">' . $langs->trans("Label") . '</td><td>';
	print '<input class="flat" type="text" size="36" name="label" id="label" value="' . $object->label . '">';
	print '</td></tr>';

	// Description -- Description
	print '<tr><td class=""><label class="" for="description">' . $langs->trans("Description") . '</label></td><td>';
	$doleditor = new DolEditor('description', $object->description, '', 90, 'dolibarr_details', '', false, true, $conf->global->FCKEDITOR_ENABLE_SOCIETE, ROWS_3, '90%');
	$doleditor->Create();
	print '</td></tr>';

    // Type -- Type
    print '<tr><td class="fieldrequired">' . $langs->trans('Type') . '</td><td>';
    print $form::selectarray('type', $sheetTypes, $object->type);
    print '</td></tr>';

	// Tags-Categories
	if ($conf->categorie->enabled) {
		print '<tr><td class="fieldrequired">' . img_picto('', 'category', 'class="paddingrightonly"') . $langs->trans("Categories").'</td><td>';
		$cate_arbo = $form->select_all_categories('sheet', '', 'parent', 64, 0, 1);
		$c = new Categorie($db);
		$cats = $c->containing($object->id, 'sheet');
		$arrayselected = array();
		if (is_array($cats)) {
			foreach ($cats as $cat) {
				$arrayselected[] = $cat->id;
			}
		}
		print $form::multiselectarray('categories', $cate_arbo, (GETPOSTISSET('categories') ? GETPOST('categories', 'array') : $arrayselected), '', 0, 'minwidth100imp maxwidth500 widthcentpercentminusxx');
		print "</td></tr>";
	}

	// Control creation options
	print '<tr class="liste_titre"><td colspan="2"><b>' . $langs->trans('ControlCreationOptions') . '</b></td></tr>';

	// Default project for control
	if (!empty($conf->projet->enabled)) {
		print '<tr><td>' . img_picto('', 'project', 'class="paddingrightonly"') . $langs->trans('DefaultControlProject') . '</td><td>';
		print $formproject->select_projects(-1, $object->fk_project, 'fk_project', 0, 0, 1, 0, 0, 0, 0, '', 1, 0, 'maxwidth500');
		print '</td></tr>';

		// Show project on control
		print '<tr><td>' . $langs->trans('ShowProjectOnControl') . ' ' . img_picto($langs->trans('ShowProjectOnControlHelp'), 'help') . '</td><td>';
		print $form::selectarray('ctrl_show_project', [0 => $langs->trans('No'), 1 => $langs->trans('Yes')], GETPOSTISSET('ctrl_show_project') ? GETPOST('ctrl_show_project') : $object->show_project);
		print '</td></tr>';
	}

	// Default control tags
	if (!empty($conf->categorie->enabled)) {
		print '<tr><td>' . img_picto('', 'category', 'class="paddingrightonly"') . $langs->trans('DefaultControlTags') . ' ' . img_picto($langs->trans('DefaultControlTagsHelp'), 'help') . '</td><td>';
		$controlCateArbo = $form->select_all_categories('control', '', 'parent', 64, 0, 1);
		$defaultControlTagsSelected = GETPOSTISSET('default_control_tags') ? GETPOST('default_control_tags', 'array') : (json_decode($object->default_control_tags ?? '[]', true) ?: []);
		print $form::multiselectarray('default_control_tags', $controlCateArbo, $defaultControlTagsSelected, '', 0, 'minwidth100imp maxwidth500 widthcentpercentminusxx');
		print '</td></tr>';

		// Show tags on control
		print '<tr><td>' . $langs->trans('ShowTagsOnControl') . ' ' . img_picto($langs->trans('ShowTagsOnControlHelp'), 'help') . '</td><td>';
		print $form::selectarray('ctrl_show_tags', [0 => $langs->trans('No'), 1 => $langs->trans('Yes')], GETPOSTISSET('ctrl_show_tags') ? GETPOST('ctrl_show_tags') : $object->show_tags);
		print '</td></tr>';
	}

	// Control period and default nature of the controls
	print '<tr><td>' . $langs->trans('ControlPeriod') . ' ' . img_picto($langs->trans('ControlPeriodHelp'), 'help') . '</td><td>';
	print $printPeriodInputs(GETPOSTISSET('qc_frequency') ? GETPOSTINT('qc_frequency') : (int) $object->qc_frequency, GETPOSTISSET('qc_frequency_unit') ? GETPOST('qc_frequency_unit', 'aZ09') : (string) $object->qc_frequency_unit);
	print '</td></tr>';

	print '<tr><td>' . $langs->trans('DefaultControlNature') . ' ' . img_picto($langs->trans('DefaultControlNatureHelp'), 'help') . '</td><td>';
	print $form::selectarray('default_control_mandatory', $natureOptions, GETPOSTISSET('default_control_mandatory') ? GETPOSTINT('default_control_mandatory') : (int) $object->default_control_mandatory);
	print '</td></tr>';

    // Linked elements
    print '<tr class="liste_titre"><td colspan="2"><b>' . $langs->trans('ControlledObjectsTitle') . '</b></td></tr>';

	// A sheet still saved under a legacy alias is read as the entry it duplicates
	$elementLinked = (object) digiquali_merge_linked_object_aliases((array) (json_decode($object->element_linked ?? '{}', true) ?? []), $allObjectsMetadata);

	if (getDolGlobalInt('DIGIQUALI_SHEET_LINKED_OBJECT_SELECT2')) {
		// Compact dropdown (select2) rendering, opt-in via admin config
		$linkableElementOptions = [];
		$selectedLinkedObjects  = [];
		foreach ($objectsMetadata as $key => $element) {
			if (empty($element['conf'])) {
				continue;
			}
			$objectLabel = $langs->trans($element['langs']);
			$linkableElementOptions[$key] = [
				'id'        => $key,
				'label'     => $objectLabel,
				'data-html' => img_picto('', $element['picto'], 'class="pictofixedwidth"') . $objectLabel,
			];
			if (!empty($elementLinked->$key)) {
				$selectedLinkedObjects[] = $key;
			}
		}

		if (!empty($linkableElementOptions)) {
			if (GETPOSTISSET('linked_object')) {
				$selectedLinkedObjects = GETPOST('linked_object', 'array');
			}
			// addjscombo = 0: skip Dolibarr's select2 init, we enhance it ourselves so the picto shows both in the list and on the selection
			$linkedObjectPlaceholder = 'data-placeholder="' . dol_escape_htmltag($langs->transnoentities('NoLinkedObjectSelected')) . '"';
			print '<tr><td colspan="2">';
			if ($conf->global->DIGIQUALI_SHEET_UNIQUE_LINKED_ELEMENT) {
				print $form->selectarray('linked_object', $linkableElementOptions, (!empty($selectedLinkedObjects) ? reset($selectedLinkedObjects) : ''), 1, 0, 0, $linkedObjectPlaceholder, 0, 0, 0, '', 'minwidth300 maxwidth500 widthcentpercentminusx', 0);
			} else {
				print $form->multiselectArray('linked_object', $linkableElementOptions, $selectedLinkedObjects, 0, 0, 'minwidth300 maxwidth500 widthcentpercentminusx', 0, 0, $linkedObjectPlaceholder, '', '', 0);
			}
			print '</td></tr>';
		}
	} else {
		// Default rendering: one row per controllable object type
		foreach ($objectsMetadata as $key => $element) {
			if (empty($element['conf'])) {
				continue;
			}
			print '<tr><td class="">' . img_picto('', $element['picto'], 'class="paddingrightonly"') . $langs->trans($element['langs']) . '</td><td>';
			if ($conf->global->DIGIQUALI_SHEET_UNIQUE_LINKED_ELEMENT) {
				print '<input type="radio" id="show_' . $key . '" name="linked_object[]" value="'.$key.'"'.(!empty($elementLinked->$key) ? ' checked=checked' : '').'>';
			} else {
				print '<input type="checkbox" id="show_' . $key . '" name="linked_object[]" value="'.$key.'"'.(!empty($elementLinked->$key) ? ' checked=checked' : '').'>';
			}
			print '</td></tr>';
		}
	}



	// Other attributes
	include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_edit.tpl.php';

	print '</table>';

	print dol_get_fiche_end();

	print '<div class="center"><input type="submit" class="button button-save wpeo-button" name="save" value="'.$langs->trans("Save").'">';
	print ' &nbsp; <input type="submit" class="button button-cancel" name="cancel" value="'.$langs->trans("Cancel").'">';
	print '</div>';

	print '</form>';
}

// Part to show record
if ($object->id > 0 && (empty($action) || ($action != 'edit' && $action != 'create'))) {
	if ($object->displayTree()) {
		print $object->getQuestionAndGroupsTree();
	}
    print '<div id="cardContent" class="' . ($object->displayTree() ? 'margin-for-tree' : '') . '">';
	$res = $object->fetch_optionals();

	saturne_get_fiche_head($object, 'card', $title);
	saturne_banner_tab($object, 'ref', '', 1, 'ref', 'ref', '', !empty($object->photo));

	$formconfirm = '';

	// SetLocked confirmation
	if (($action == 'lock' && (empty($conf->use_javascript_ajax) || !empty($conf->dol_use_jmobile))) || (!empty($conf->use_javascript_ajax) && empty($conf->dol_use_jmobile))) {
		$formconfirm .= $form->formconfirm($_SERVER["PHP_SELF"] . '?id=' . $object->id, $langs->trans('LockObject', $langs->transnoentities('The' . ucfirst($object->element))), $langs->trans('ConfirmLockObject', $langs->transnoentities('The' . ucfirst($object->element))), 'confirm_lock', '', 'yes', 'actionButtonLock', 350, 600);
	}

	// Clone confirmation
	if (($action == 'clone' && (empty($conf->use_javascript_ajax) || !empty($conf->dol_use_jmobile))) || (!empty($conf->use_javascript_ajax) && empty($conf->dol_use_jmobile))) {
		$formconfirm .= $form->formconfirm($_SERVER["PHP_SELF"] . '?id=' . $object->id, $langs->trans('CloneObject', $langs->transnoentities('The' . ucfirst($object->element))), $langs->trans('ConfirmCloneObject', $langs->transnoentities('The' . ucfirst($object->element)), $object->ref), 'confirm_clone', '', 'yes', 'actionButtonClone', 350, 600);
	}

	// Confirmation to delete
	if ($action == 'delete') {
		$formconfirm = $form->formconfirm($_SERVER['PHP_SELF'] . '?id=' . $object->id, $langs->trans('Delete') . ' ' . $langs->transnoentities('The' . ucfirst($object->element)), $langs->trans('ConfirmDeleteObject', $langs->transnoentities('The' . ucfirst($object->element))), 'confirm_delete', '', 'yes', 1);
	}

	// Controls already made that do not follow the nature or the period just saved
	if ($action == 'aligncontrols' && $permissiontoadd && $object->status != Sheet::STATUS_ARCHIVED) {
		$alignScope   = $alignScope ?? 'all';
		$alignChanges = $object->getControlsToAlign($alignScope != 'period', $alignScope != 'nature');
		if (!empty($alignChanges)) {
			$natureCount  = count(array_filter($alignChanges, static function ($change) { return isset($change['mandatory']); }));
			$dateCount    = count(array_filter($alignChanges, static function ($change) { return isset($change['next_control_date']); }));
			$alignDetails = [];
			if ($natureCount > 0) {
				$alignDetails[] = $langs->trans('AlignControlsNature', $langs->transnoentities(!empty($object->default_control_mandatory) ? 'MandatoryControl' : 'InformativeControl'), $natureCount);
			}
			if ($dateCount > 0) {
				$alignDetails[] = $langs->trans('AlignControlsNextDate', $object->getControlPeriodLabel(), $dateCount);
			}
			$alignQuestion = $langs->trans('AlignControlsQuestion', count($alignChanges)) . '<ul><li>' . implode('</li><li>', $alignDetails) . '</li></ul>' . $langs->trans('AlignControlsConfirm');
			$formconfirm  .= $form->formconfirm($_SERVER['PHP_SELF'] . '?id=' . $object->id . '&align=' . $alignScope, $langs->trans('AlignControlsTitle'), $alignQuestion, 'confirm_aligncontrols', '', 'yes', 1, 300, 600);
		}
	}

	// Call Hook formConfirm
	$parameters = ['formConfirm' => $formconfirm];
	$reshook = $hookmanager->executeHooks('formConfirm', $parameters, $object, $action); // Note that $action and $object may have been modified by hook
	if (empty($reshook)) {
		$formconfirm .= $hookmanager->resPrint;
	} elseif ($reshook > 0) {
		$formconfirm = $hookmanager->resPrint;
	}

	// Print form confirm
	print $formconfirm;

    if ($conf->browser->layout == 'phone') {
        $onPhone = 1;
    } else {
        $onPhone = 0;
    }

	// Object card
	// ------------------------------------------------------------

	print '<div class="fichecenter">';
	print '<div class="fichehalfleft">';
	print '<table class="border centpercent tableforfield">';

	unset($object->fields['label']); // Hide field already shown in banner

    print '<tr class="field_success_rate"><td class="titlefield fieldname_success_rate">';
    print $form->editfieldkey('SuccessScore', 'success_rate', $object->success_rate, $object, $permissiontoadd && $object->status < Sheet::STATUS_LOCKED, 'string', '', 0, 0,'id', $langs->trans('PercentageValue'));
    print '</td><td class="valuefield fieldname_success_rate">';
    if ($action == 'editsuccess_rate') {
        print '<form action="' . $_SERVER['PHP_SELF'] . '?id=' . $object->id . '" method="post">';
        print '<input type="hidden" name="token" value="' . newToken() . '">';
        print '<input type="hidden" name="action" value="setsuccess_rate">';
        print '<table class="nobordernopadding centpercent">';
        print '<tbody><tr><td><input type="number" id="success_rate" name="success_rate" step="0.01" min="0" max="100" onkeyup=window.saturne.utils.enforceMinMax(this) value="' . $object->success_rate . '">';
        print '</td><td class="left"><input type="submit" class="smallpaddingimp button" name="modify" value="' . $langs->trans('Modify') . '"><input type="submit" class="smallpaddingimp button button-cancel" name="cancel" value="' . $langs->trans('Cancel') . '"></td></tr></tbody></table>';
        print '</form>';
    } else {
        print (!empty($object->success_rate) ? price2num($object->success_rate, 2) : 0) . ' %';
    }
    print '</td></tr>';

	// Common attributes
	include DOL_DOCUMENT_ROOT.'/core/tpl/commonfields_view.tpl.php';

	// Categories
	if ($conf->categorie->enabled) {
		print '<tr><td class="valignmiddle">' . img_picto('', 'category', 'class="paddingrightonly"') . $langs->trans("Categories").'</td><td>';
		print $form->showCategories($object->id, 'sheet', 1);
		print "</td></tr>";
	}

	// Control creation options
	print '<tr class="liste_titre"><td colspan="2"><b>' . $langs->trans('ControlCreationOptions') . '</b></td></tr>';

	// Default project for control
	if (!empty($conf->projet->enabled)) {
		print '<tr><td class="titlefield">' . img_picto('', 'project', 'class="paddingrightonly"') . $langs->trans('DefaultControlProject') . '</td><td>';
		if (!empty($object->fk_project)) {
			$tmpProject = new Project($db);
			$tmpProject->fetch($object->fk_project);
			print $tmpProject->getNomUrl(1);
		} else {
			print '<span class="opacitymedium">' . $langs->trans('None') . '</span>';
		}
		print '</td></tr>';

		// Show project on control
		print '<tr><td>' . $langs->trans('ShowProjectOnControl') . '</td><td>';
		print yn($object->show_project);
		print '</td></tr>';
	}

	// Default control tags
	if (!empty($conf->categorie->enabled)) {
		print '<tr><td>' . img_picto('', 'category', 'class="paddingrightonly"') . $langs->trans('DefaultControlTags') . '</td><td>';
		// Shown as the tags of the sheet above: Categorie has no getHtmlColor(), its call ended the page in a fatal error
		$defaultControlTagIds  = json_decode($object->default_control_tags ?? '[]', true) ?: [];
		$defaultControlTagList = is_array($defaultControlTagIds) ? digiquali_show_category_list($defaultControlTagIds) : '';
		print $defaultControlTagList !== '' ? $defaultControlTagList : '<span class="opacitymedium">' . $langs->trans('None') . '</span>';
		print '</td></tr>';

		// Show tags on control
		print '<tr><td>' . $langs->trans('ShowTagsOnControl') . '</td><td>';
		print yn($object->show_tags);
		print '</td></tr>';
	}

	// Control period and default nature of the controls : a survey has neither a next date nor a nature
	if ($object->type == 'control') {
		$permissionToEditControlRules = $permissiontoadd && $object->status != Sheet::STATUS_ARCHIVED;

		print '<tr class="field_qc_frequency"><td>';
		print $form->editfieldkey('ControlPeriod', 'qc_frequency', (string) (int) $object->qc_frequency, $object, $permissionToEditControlRules, 'integer', '', 0, 3, 'id', $langs->trans('ControlPeriodHelp'));
		print '</td><td>';
		if ($action == 'editqc_frequency' && $permissionToEditControlRules) {
			print '<form method="POST" action="' . $_SERVER['PHP_SELF'] . '?id=' . $object->id . '">';
			print '<input type="hidden" name="token" value="' . newToken() . '">';
			print '<input type="hidden" name="action" value="setcontrolperiod">';
			print '<input type="hidden" name="id" value="' . $object->id . '">';
			print $printPeriodInputs((int) $object->qc_frequency, (string) $object->qc_frequency_unit);
			print ' <input type="submit" class="button smallpaddingimp" name="modify" value="' . $langs->trans('Modify') . '">';
			print ' <input type="submit" class="button smallpaddingimp button-cancel" name="cancel" value="' . $langs->trans('Cancel') . '">';
			print '</form>';
		} elseif ((int) $object->qc_frequency > 0) {
			print $object->getControlPeriodLabel();
		} else {
			print '<span class="opacitymedium">' . $langs->trans('SheetQcFrequencyFromObject') . '</span>';
		}
		print '</td></tr>';

		$natureSelect = 'select;0:' . $langs->trans('InformativeControl') . ',1:' . $langs->trans('MandatoryControl');
		print '<tr class="field_default_control_mandatory"><td>';
		print $form->editfieldkey('DefaultControlNature', 'default_control_mandatory', (string) (int) $object->default_control_mandatory, $object, $permissionToEditControlRules, $natureSelect, '', 0, 3, 'id', $langs->trans('DefaultControlNatureHelp'));
		print '</td><td>';
		print $form->editfieldval('DefaultControlNature', 'default_control_mandatory', (int) $object->default_control_mandatory, $object, $permissionToEditControlRules, $natureSelect, '', null, null, 'id=' . $object->id);
		print '</td></tr>';
	}

	// Linked elements
	print '<tr class="liste_titre"><td colspan="2"><b>' . $langs->trans('ControlledObjectsTitle') . '</b></td></tr>';

	// A sheet still saved under a legacy alias is read as the entry it duplicates
	$elementLinked = (object) digiquali_merge_linked_object_aliases((array) (json_decode($object->element_linked ?? '{}', true) ?? []), $allObjectsMetadata);

	//FK Element
	foreach ($objectsMetadata as $key => $element) {
		if (empty($elementLinked->$key) || empty($element['conf'])) {
			continue;
		}
		print '<tr><td class="">' . img_picto('', $element['picto'], 'class="paddingrightonly"') . $langs->trans($element['langs']) . '</td><td>';
		print '<input type="radio" id="show_' . $key . '" name="show_' . $key . '" checked disabled>';
		print '</td></tr>';
	}

    print '<tr class="linked-medias photo question-table"><td class=""><label for="photos">' . $langs->trans('Photo') . '</label></td><td class="linked-medias-list">';
    $pathPhotos = $conf->digiquali->multidir_output[$conf->entity] . '/sheet/'. $object->ref . '/photos/';
    $fileArray  = dol_dir_list($pathPhotos, 'files'); ?>
    <span class="add-medias" <?php echo ($object->status < Sheet::STATUS_LOCKED) ? '' : 'style="display:none"' ?>>
        <input hidden multiple class="fast-upload<?php echo getDolGlobalInt('SATURNE_USE_FAST_UPLOAD_IMPROVEMENT') ? '-improvement' : ''; ?>" id="fast-upload-photo-default" type="file" name="userfile[]" capture="environment" accept="image/*">
        <input type="hidden" class="fast-upload-options" data-from-subtype="photo" data-from-subdir="photos"/>
        <label for="fast-upload-photo-default">
            <div class="wpeo-button <?php echo ($onPhone ? 'button-square-40' : 'button-square-50'); ?>">
                <i class="fas fa-camera"></i><i class="fas fa-plus-circle button-add"></i>
            </div>
        </label>
        <input type="hidden" class="favorite-photo" id="photo" name="photo" value="<?php echo $object->photo ?>"/>
        <div class="wpeo-button <?php echo ($onPhone ? 'button-square-40' : 'button-square-50'); ?> 'open-media-gallery add-media modal-open" value="0">
            <input type="hidden" class="modal-options" data-modal-to-open="media_gallery" data-from-id="<?php echo $object->id?>" data-from-type="sheet" data-from-subtype="photo" data-from-subdir="photos"/>
            <i class="fas fa-folder-open"></i><i class="fas fa-plus-circle button-add"></i>
        </div>
    </span>
    <?php
    print saturne_show_medias_linked('digiquali', $pathPhotos, 'small', 0, 0, 0, 0, $onPhone ? 40 : 50, $onPhone ? 40 : 50, 0, 0, 0, 'sheet/'. $object->ref . '/photos/', $object, 'photo', $object->status < Sheet::STATUS_LOCKED, $permissiontodelete && $object->status < Sheet::STATUS_LOCKED);
    print '</td></tr>';

	// Other attributes. Fields from hook formObjectOptions and Extrafields.
	include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_view.tpl.php';

	print '</table>';
	print '</div>';
	print '</div>';

	print '<div class="clearboth"></div>';

	// Hidden until sheet.js opens it on a refused move: jQuery UI shows it then (not the hidden class, !important)
	print '<div id="dialog-moved-error" style="display: none;" title="' . $langs->trans('Error') . '">';
	print '<p>';
	print $langs->trans("LineMovedOutsideParentError");
	print '</p>';
	print '</div>';

    $questionsAndGroups = $object->fetchQuestionsAndGroups();



	// Buttons for actions
	if ($action != 'presend' && $action != 'editline') {
		print '<div class="tabsAction">';
		$parameters = [];
		$reshook = $hookmanager->executeHooks('addMoreActionsButtons', $parameters, $object, $action); // Note that $action and $object may have been modified by hook
		if ($reshook < 0) {
			setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
		}

		if (empty($reshook) && $permissiontoadd) {
			// Create object depending on sheet type, unless this type is turned off in the Modules page
			$canCreateObject = digiquali_feature_enabled($object->type);
			if ($canCreateObject && $object->status == $object::STATUS_LOCKED) {
				print '<a class="butAction" href="' . dol_buildpath('/digiquali/view/' . $object->type . '/' . $object->type . '_card.php', 1) . '?action=create&fk_sheet=' . $object->id . '"><i class="fas fa-plus-circle"></i> ' . $langs->trans('New' . ucfirst($object->type)) . '</a>';
			} elseif ($canCreateObject) {
				print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('ObjectMustBeLocked', ucfirst($langs->transnoentities('The' . ucfirst($object->element))))) . '"><i class="fas fa-plus-circle"></i> ' . $langs->trans('New' . ucfirst($object->type)) . '</span>';
			}

			// Modify
			if ($object->status != $object::STATUS_LOCKED && $object->status != $object::STATUS_ARCHIVED) {
				print '<a class="butAction" id="actionButtonEdit" href="' . $_SERVER['PHP_SELF'] . '?id=' . $object->id . '&action=edit' . '"><i class="fas fa-edit"></i> ' . $langs->trans('Modify') . '</a>';
			} else {
				print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('ObjectMustBeUnlocked', ucfirst($langs->transnoentities('The' . ucfirst($object->element))))) . '"><i class="fas fa-edit"></i> ' . $langs->trans('Modify') . '</span>';
			}

			// Lock
			if ($object->status == $object::STATUS_VALIDATED) {
				print saturne_get_action_button('actionButtonLock', '<i class="fas fa-lock-open"></i> ' . $langs->trans('Lock'), 'lock', $_SERVER['PHP_SELF'] . '?id=' . $object->id);
			} else {
				print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('ObjectMustBeValidated', $langs->transnoentities('The' . ucfirst($object->element)))) . '"><i class="fas fa-lock-open"></i> ' . $langs->trans('Lock') . '</span>';
			}

			// Clone
			print saturne_get_action_button('actionButtonClone', '<i class="fas fa-clone"></i> ' . $langs->trans('Clone'), 'clone', $_SERVER['PHP_SELF'] . '?id=' . $object->id);

            // Archive
            if ($object->status == $object::STATUS_LOCKED) {
                print '<a class="butAction" href="' . $_SERVER['PHP_SELF'] . '?id=' . $object->id . '&action=confirm_archive&token=' . newToken() . '"><i class="fas fa-archive"></i> ' . $langs->trans('Archive') . '</a>';
            } else {
                print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('ObjectMustBeLockedToArchive', ucfirst($langs->transnoentities('The' . ucfirst($object->element))))) . '"><i class="fas fa-archive"></i> ' . $langs->trans('Archive') . '</span>';
            }

            // Unarchive
            if ($object->status == $object::STATUS_ARCHIVED) {
                print '<a class="butAction" href="' . $_SERVER['PHP_SELF'] . '?id=' . $object->id . '&action=confirm_unarchive&token=' . newToken() . '"><i class="fas fa-box-open"></i> ' . $langs->trans('Unarchive') . '</a>';
            }

			// Delete (need delete permission, or if draft, just need create/modify permission)
			print dolGetButtonAction('<i class="fas fa-trash"></i> ' . $langs->trans('Delete'), '', 'delete', $_SERVER['PHP_SELF'] . '?id=' . $object->id . '&action=delete&token=' . newToken(), '', $permissiontodelete || ($object->status == $object::STATUS_DRAFT && $permissiontoadd));
		}
		print '</div>';
	}

    if (is_array($questionsAndGroups) && !empty($questionsAndGroups)) {
        $questionCounter = count($questionsAndGroups);
    } else {
        $questionCounter = 0;
    }

// QUESTIONS LINES
    print '<div class="div-table-responsive-no-min">';
    print load_fiche_titre($langs->trans("LinkedQuestionsList", $questionCounter), '', '', 0, 'questionList');
    print '<table id="tablelines" class="centpercent noborder noshadow">'; ?>
    <script>
        $(document).ready(function(){
            $(".sheet-move-line").css("background-image",'url(<?php echo DOL_URL_ROOT.'/theme/'.$conf->theme.'/img/grip.png'; ?>)');
            $(".sheet-move-line").css("background-repeat","no-repeat");
            $(".sheet-move-line").css("background-position","center center");
        });
    </script>
    <?php
// Lines
    print '<thead><tr class="liste_titre">';
    print '<td class="maxwidth300 widthcentpercentminusx">' . $langs->trans('Ref') . '</td>';
    print '<td>' . $langs->trans('Label') . '</td>';
    print '<td>' . $langs->trans('Description') . '</td>';
    print '<td>' . $langs->trans('QuestionType') . '</td>';
    print '<td>' . $langs->trans('NumberOfPoints') . '</td>';
    print '<td>' . $langs->trans('GradingPolicy') . '</td>';
    $mandatoryAllCheckbox = $object->status < Sheet::STATUS_LOCKED ? ' <input type="checkbox" id="mandatory-all" title="' . dol_escape_htmltag($langs->trans('SetAllMandatory')) . '">' : '';
    print '<td class="center">' . $langs->trans('Mandatory') . $mandatoryAllCheckbox . '</td>';
    print '<td class="center">' . $langs->trans('PhotoOk') . '</td>';
    print '<td class="center">' . $langs->trans('PhotoKo') . '</td>';
    print '<td class="center">' . $langs->trans('Status') . '</td>';
    print '<td class="center">' . $langs->trans('Action') . '</td>';
    print '<td class="center"></td>';
    print '</tr></thead>';
    print '<tbody>';

    $object->displayGroupsAndQuestions($questionsAndGroups);

	$isAddFormsVisible = true;
	$groupId = 0; // root of the model
    require __DIR__ . '/../../view/sheet/sheet_addforms.tpl.php';

	print '</table>';
	print '</div>';

	print '<div class="fichehalfright">';

	$maxEvent = 10;

	$morehtmlcenter = dolGetButtonTitle($langs->trans('SeeAll'), '', 'fa fa-bars imgforviewmode', dol_buildpath('/saturne/view/saturne_agenda.php', 1) . '?id=' . $object->id . '&module_name=DigiQuali&object_type=' . $object->element);

	// List of actions on element
	include_once DOL_DOCUMENT_ROOT.'/core/class/html.formactions.class.php';
	$formactions = new FormActions($db);
	$somethingshown = $formactions->showactions($object, $object->element.'@'.$object->module, (is_object($object->thirdparty) ? $object->thirdparty->id : 0), 1, '', $maxEvent, '', $morehtmlcenter);

	print '</div>';
	print dol_get_fiche_end();
}
// End of page
llxFooter();
$db->close();
