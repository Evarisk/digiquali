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
 *   	\file       view/control/control_card.php
 *		\ingroup    digiquali
 *		\brief      Page to create/edit/view control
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
require_once DOL_DOCUMENT_ROOT . '/societe/class/societe.class.php';
require_once DOL_DOCUMENT_ROOT . '/contact/class/contact.class.php';
require_once DOL_DOCUMENT_ROOT . '/ecm/class/ecmfiles.class.php';
require_once DOL_DOCUMENT_ROOT . '/ecm/class/ecmdirectory.class.php';
require_once DOL_DOCUMENT_ROOT . '/categories/class/categorie.class.php';
require_once DOL_DOCUMENT_ROOT . '/projet/class/project.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/images.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/functions2.lib.php';

// Load Saturne libraries.
dol_include_once('/saturne/lib/medias.lib.php');
dol_include_once('/saturne/class/saturnesignature.class.php');
dol_include_once('/saturne/class/task/saturnetask.class.php');

require_once __DIR__ . '/../../class/control.class.php';
require_once __DIR__ . '/../../class/sheet.class.php';
require_once __DIR__ . '/../../class/question.class.php';
require_once __DIR__ . '/../../class/questiongroup.class.php';
require_once __DIR__ . '/../../class/answer.class.php';
require_once __DIR__ . '/../../class/digiqualidocuments/controldocument.class.php';
require_once __DIR__ . '/../../lib/digiquali_control.lib.php';
require_once __DIR__ . '/../../lib/digiquali_answer.lib.php';
require_once __DIR__ . '/../../lib/digiquali_sheet.lib.php';
require_once __DIR__ . '/../../lib/digiquali_linked_object.lib.php';

// Global variables definitions
global $conf, $db, $hookmanager, $langs, $user;

// Load translation files required by the page
saturne_load_langs(['other', 'bills', 'orders', 'projects']);

// Get parameters
$id                  = GETPOST('id', 'int');
$ref                 = GETPOST('ref', 'alpha');
$action              = GETPOST('action', 'aZ09');
$subaction           = GETPOST('subaction', 'aZ09');
$confirm             = GETPOST('confirm', 'alpha');
$cancel              = GETPOST('cancel', 'aZ09');
$contextpage         = GETPOST('contextpage', 'aZ') ? GETPOST('contextpage', 'aZ') : 'controlcard'; // To manage different context of search
$backtopage          = GETPOST('backtopage', 'alpha');
$backtopageforcancel = GETPOST('backtopageforcancel', 'alpha');
$source              = GETPOST('source', 'alpha'); // source PWA
$viewmode            = (GETPOSTISSET('viewmode') ? GETPOST('viewmode', 'alpha') : 'list'); // view mode for new control
$fromType            = GETPOST('fromtype', 'aZ');
$fromId              = GETPOSTINT('fromid');
$fkSheet             = GETPOST('fk_sheet', 'int');

// Initialize objects
// Technical objets
$object           = new Control($db);
$objectLine       = new ControlLine($db);
$document         = new ControlDocument($db);
$signatory        = new SaturneSignature($db, 'digiquali');
$product          = new Product($db);
$sheet            = new Sheet($db);
$question         = new Question($db);
$questionGroup    = new QuestionGroup($db);
$answer           = new Answer($db);
$usertmp          = new User($db);
$thirdparty       = new Societe($db);
$contact          = new Contact($db);
$extrafields      = new ExtraFields($db);
$ecmfile          = new EcmFiles($db);
$ecmdir           = new EcmDirectory($db);
$category         = new Categorie($db);
$task             = new SaturneTask($db);

list($refTaskMod)    = saturne_require_objects_mod(['project/task' => $conf->global->PROJECT_TASK_ADDON]);
$taskNextValue       = $refTaskMod->getNextValue($object->id, $object->element);

// View objects
$form       = new Form($db);
$isFrontend = false;

$hookmanager->initHooks(array('controlcard', 'globalcard')); // Note that conf->hooks_modules contains array

// Fetch optionals attributes and labels
$extrafields->fetch_name_optionals_label($object->table_element);

$search_array_options = $extrafields->getOptionalsFromPost($object->table_element, '', 'search_');

// Initialize array of search criterias
$searchAll = GETPOST('search_all', 'alpha');
$search = array();
foreach ($object->fields as $key => $val) {
    if (GETPOST('search_' . $key, 'alpha')) $search[$key] = GETPOST('search_' . $key, 'alpha');
}

if (empty($action) && empty($id) && empty($ref)) $action = 'view';

// Load object
include DOL_DOCUMENT_ROOT . '/core/actions_fetchobject.inc.php'; // Must be include, not include_once.

// Load project object
if (!empty($object->projectid)) {
    $object->fk_project = $object->projectid; // Need special case because projectid is only on control object
    $object->fetch_project();
}

$objectsMetadata = saturne_get_objects_metadata();

$permissiontoread       = $user->hasRight('digiquali', 'control', 'read');
$permissiontoadd        = $user->hasRight('digiquali', 'control', 'write'); // Used by the include of actions_addupdatedelete.inc.php and actions_lineupdown.inc.php
$permissiontodelete     = $user->hasRight('digiquali', 'control', 'delete') || ($permissiontoadd && isset($object->status) && $object->status == $object::STATUS_DRAFT);
$permissiontosetverdict = $user->hasRight('digiquali', 'control', 'setverdict');

// Permissions for tasks management, the corrective actions being project tasks. A control whose content
// is read-only keeps its action plan visible but no longer editable, unless the setting reopens it. Without the action
// plan, turned off in the Modules page, the answers carry no action
$hasActionPlan                   = digiquali_feature_enabled('actionplan');
$canManageControlActions         = $hasActionPlan && digiquali_can_manage_control_actions($object);
$permissionToReadTask            = $hasActionPlan && ($user->hasRight('project', 'lire') || $user->hasRight('project', 'all', 'lire'));
$permissionToAddTask             = $canManageControlActions && ($user->hasRight('project', 'creer') || $user->hasRight('project', 'all', 'creer'));
$permissionToDeleteTask          = $canManageControlActions && ($user->hasRight('project', 'supprimer') || $user->hasRight('project', 'all', 'supprimer'));
$permissionToManageTaskTimeSpent = $canManageControlActions && $user->hasRight('project', 'time');

$upload_dir = $conf->digiquali->multidir_output[isset($object->entity) ? $object->entity : $conf->entity];

// Security check - Protection if external user
saturne_check_access($permissiontoread, $object);

/*
 * Actions
 */

$parameters = ['id' => $id];
$resHook    = $hookmanager->executeHooks('doActions', $parameters, $object, $action); // Note that $action and $object may have been modified by some hooks.
if ($resHook < 0) {
    setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}

if (empty($resHook)) {
    $error = 0;

    // Block content-modifying actions on read-only (locked/archived) objects
    $modifyingActions = ['set_categories', 'confirm_setVerdict', 'confirm_set_reopen', 'uploadPhoto', 'uploadFile', 'deleteFile', 'deletePhoto', 'save', 'update'];
    if ((in_array($action, $modifyingActions) || preg_match('/^set[a-z]/', $action)) && isset($object->status) && !$object->isModifiable()) {
        setEventMessages($langs->trans('ObjectIsReadOnly', ucfirst($langs->transnoentities('The' . ucfirst($object->element)))), [], 'warnings');
        $action = '';
    }

    $backurlforlist = dol_buildpath('/digiquali/view/control/control_list.php?source=' . $source, 1);

    if (empty($backtopage) || ($cancel && empty($id))) {
        if (empty($backtopage) || ($cancel && strpos($backtopage, '__ID__'))) {
            if (empty($id) && (($action != 'add' && $action != 'create') || $cancel)) $backtopage = $backurlforlist;
            else $backtopage = dol_buildpath('/digiquali/view/control/control_card.php', 1) . '?id=' . ($id > 0 ? $id : '__ID__') . '&source=' . $source;
        }
    }

	// Action clone object: #2929 a clone is a creation, it needs the write right
	if ($action == 'confirm_clone' && $confirm == 'yes' && $permissiontoadd) {
        $options['label']              = GETPOST('clone_label');
        $options['fk_user_controller'] = GETPOSTINT('clone_fk_user_controller');
        $options['answers']            = GETPOST('clone_answers');
        $options['attendants']         = GETPOST('clone_attendants');
        $options['photos']             = GETPOST('clone_photos');
        $options['control_equipments'] = GETPOST('clone_control_equipments');
        if ($object->id > 0) {
            $result = $object->createFromClone($user, $object->id, $options);
            if ($result > 0) {
                header("Location: " . $_SERVER['PHP_SELF'] . '?id=' . $result);
                exit();
            } else {
                setEventMessages($object->error, $object->errors, 'errors');
                $action = '';
            }
        }
    }

    if ($action == 'add' && !$cancel) {
        $urlParameters = [
            'action'   => 'create',
            'viewmode' => $viewmode,
            'source'   => $source,
            'fk_sheet' => $fkSheet,
            'fromtype' => $fromType,
            'fromid'   => $fromId
        ];
        $urlParameters = http_build_query($urlParameters);

        if ($fkSheet < 0) {
            setEventMessages($langs->trans('NeedFkSheet'), [], 'errors');
            header('Location: ' . $_SERVER['PHP_SELF'] . '?' . $urlParameters);
            exit;
        }

        $controlledObjectSelected = 0;
        foreach ($objectsMetadata as $objectType => $objectMetadata) {
            if (!empty(GETPOST($objectMetadata['post_name'])) && GETPOST($objectMetadata['post_name']) > 0) {
                $controlledObjectSelected++;
            }
        }

        if ($controlledObjectSelected == 0) {
            setEventMessages($langs->trans('NeedObjectToControl'), [], 'errors');
            header('Location: ' . $_SERVER['PHP_SELF'] . '?' . $urlParameters);
            exit;
        }
    }

    // #2687: change the controller, its signatory follows (handled before the generic set action which would skip it)
    if ($action == 'setfk_user_controller' && $permissiontoadd) {
        $controllerId = GETPOSTINT('fk_user_controller');
        if ($controllerId > 0 && $object->fetch((int) $id) > 0) {
            $object->fk_user_controller = $controllerId;
            $result = $object->update($user);
            if ($result > 0) {
                $signatory->setSignatory($object->id, $object->element, 'user', [$controllerId], 'Controller');
                header('Location: ' . $_SERVER['PHP_SELF'] . '?id=' . $object->id);
                exit;
            } else {
                setEventMessages($object->error, $object->errors, 'errors');
            }
        }
        $action = '';
    }

    // Actions cancel, add, update, update_extras, confirm_validate, confirm_delete, confirm_deleteline, confirm_clone, confirm_close, confirm_setdraft, confirm_reopen
    include DOL_DOCUMENT_ROOT . '/core/actions_addupdatedelete.inc.php';

    // #2743: warn as soon as the typed dates disagree, the date is kept as typed
    if ($action == 'view' && in_array(GETPOST('action', 'aZ09'), ['setcontrol_date', 'setnext_control_date']) && $object->isNextControlDateBeforeControlDate()) {
        setEventMessages($langs->trans('NextControlDateBeforeControlDate', dol_print_date($object->getNextControlDate(), 'day'), dol_print_date($object->getControlDateTimestamp(), 'day')), [], 'warnings');
    }

    // Actions set_thirdparty, set_project
    require_once dol_buildpath('/saturne/core/tpl/actions/banner_actions.tpl.php');

    // Move linked tasks to the new project so they follow the control
    if ($action == 'set_project' && $permissiontoadd) {
        $object->setLinkedTasksProject(GETPOSTINT(GETPOST('project_key', 'aZ09')), $user);
    }

    if ($action == 'set_categories' && $permissiontoadd) {
        if ($object->fetch($id) > 0) {
            $result = $object->setCategories(GETPOST('categories', 'array'));
            header('Location: ' . $_SERVER['PHP_SELF'] . '?id=' . $id);
            exit();
        }
    }

    if ($action == 'show_only_questions_with_no_answer' || $action == 'show_ok_ko_photos') {
        $data = json_decode(file_get_contents('php://input'), true);
        if (isset($data[$action])) {
            $tabParam['DIGIQUALI_' . dol_strtoupper($action)] = $data[$action];
            dol_set_user_param($db, $conf, $user, $tabParam);
        }
    }

    require_once __DIR__ . '/../../core/tpl/digiquali_answers_save_action.tpl.php';

    require_once __DIR__ . '/../../core/tpl/digiquali_answers_task_action.tpl.php';

    // Actions builddoc, forcebuilddoc, remove_file.
    require_once dol_buildpath('/saturne/core/tpl/documents/documents_action.tpl.php');

    // Action to generate pdf from odt file
    require_once dol_buildpath('/saturne/core/tpl/documents/saturne_manual_pdf_generation_action.tpl.php');

    if ($action == 'confirm_setVerdict' && $permissiontosetverdict && !GETPOST('cancel', 'alpha')) {
        $object->fetch($id);
        if (!$error) {
            $object->verdict = GETPOST('verdict', 'int');
            $object->note_public .= (!empty($object->note_public) ? chr(0x0A) : '') . GETPOST('noteControl');
            $result = $object->update($user);
            if ($result > 0) {
                // Set verdict Control
                $urltogo = str_replace('__ID__', $result, $backtopage);
                $urltogo = preg_replace('/--IDFORBACKTOPAGE--/', $id, $urltogo); // New method to autoselect project after a New on another form object creation
                header('Location: ' . $urltogo);
                exit;
            } else {
                // Set verdict Control error
                if (!empty($object->errors)) setEventMessages(null, $object->errors, 'errors');
                else setEventMessages($object->error, null, 'errors');
            }
        }
    }

    // Action to set status STATUS_REOPENED
    if ($action == 'confirm_set_reopen' && $permissiontoadd) {
        $object->fetch($id);
        if (!$error) {
            $result = $object->setDraft($user, false);
            if ($result > 0) {
                $object->verdict = null;
                $result = $object->update($user);
                // Set reopened OK
                $urltogo = str_replace('__ID__', $result, $backtopage);
                $urltogo = preg_replace('/--IDFORBACKTOPAGE--/', $id, $urltogo); // New method to autoselect project after a New on another form object creation
                header('Location: ' . $urltogo);
                exit;
            } else {
                // Set reopened KO
                if (!empty($object->errors)) setEventMessages(null, $object->errors, 'errors');
                else setEventMessages($object->error, null, 'errors');
            }
        }
    }

    // Actions uploadPhoto, linkPhoto, uploadFile, deletePhoto, deleteFile posted by the Saturne media block,
    // for a user allowed to change the control, as on the PWA answer screen
    if ($permissiontoadd) {
        require __DIR__ . '/../../core/tpl/actions/digiquali_media_block_actions.tpl.php';
    }

    // Actions confirm_lock, confirm_archive
    require_once dol_buildpath('/saturne/core/tpl/actions/object_workflow_actions.tpl.php');

    // Actions to send emails
    $triggersendname = 'CONTROL_SENTBYMAIL';
    $autocopy        = 'MAIN_MAIL_AUTOCOPY_AUDIT_TO';
    $trackid         = 'control' . $object->id;
    include DOL_DOCUMENT_ROOT . '/core/actions_sendmails.inc.php';
}

/*
 * View
 */

$title    = $langs->trans('Control');
$help_url = 'FR:Module_DigiQuali';

if ($source == 'pwa') {
    $conf->dol_hide_topmenu  = 1;
    $conf->dol_hide_leftmenu = 1;
}

saturne_header(1,'', $title, $help_url);

// Part to create
if ($action == 'create') {
    $moreHtmlRight  = '<a class="btnTitle butActionNew ' . (($viewmode == 'list') ? '' : 'btnTitleSelected') . '" href="' . $_SERVER['PHP_SELF'] . '?action=create&viewmode=images&source=' . $source . '"><span class="fas fa-3x fa-images valignmiddle paddingleft" title="' . $langs->trans('ViewModeImages') . '"></span></a>';
    $moreHtmlRight .= '<a class="btnTitle butActionNew ' . (($viewmode == 'list') ? 'btnTitleSelected' : '') . '" href="' . $_SERVER['PHP_SELF'] . '?action=create&viewmode=list&source=' . $source . '"><span class="fas fa-3x fa-list valignmiddle paddingleft" title="' . $langs->trans('ViewModeList') . '"></span></a>';
    print load_fiche_titre($langs->trans('NewControl'), $moreHtmlRight, 'object_' . $object->picto);

    $urlParameters = [
        'viewmode' => $viewmode,
        'source'   => $source,
        'fromtype' => $fromType,
        'fromid'   => $fromId
    ];
    $urlParameters = http_build_query($urlParameters);

    print '<form method="POST" id="createObjectForm" action="' . $_SERVER['PHP_SELF'] . '?' . $urlParameters . '">';
    print '<input type="hidden" name="token" value="' . newToken() . '">';
    print '<input type="hidden" name="action" value="add">';
    if ($backtopage) {
        print '<input type="hidden" name="backtopage" value="' . $backtopage . '">';
    }
    if ($backtopageforcancel) {
        print '<input type="hidden" name="backtopageforcancel" value="' . $backtopageforcancel . '">';
    }
    print dol_get_fiche_head();

    print '<table class="border centpercent tableforfieldcreate control-table">';

    if ($fkSheet > 0) {
        $sheet->fetch($fkSheet);
        $_POST['label'] = $sheet->label;
        $object->fields['label']['visible']              = 1;
        $object->fields['fk_user_controller']['visible'] = 1;
        $object->fields['fk_user_controller']['default'] = $user->id;
        if (!empty($conf->projet->enabled)) {
            if (!empty($sheet->show_project)) {
                $object->fields['projectid']['visible'] = 1;
            }
            if (!empty($sheet->fk_project)) {
                $_POST['projectid'] = $sheet->fk_project;
            }
        }
        // Store show_project to handle hidden input after commonfields
        $sheetShowProject = $sheet->show_project;
        $sheetDefaultProjectId = $sheet->fk_project;
    }

    if ($viewmode == 'images') {
        if (!getDolGlobalInt('DIGIQUALI_SHEET_MAIN_CATEGORIES_SET')) {
            print '<div class="wpeo-notice notice-warning notice-red">';
            print '<div class="notice-content">';
            print '<b><div class="notice-subtitle">' . digiquali_sheet_config_notice_message($langs->trans('GenerateSheetTags'), $langs->trans('GenerateSheetTagsAskAdmin'), '#sheetCategories') . '</div></b>';
            print '</div></div>';
            print '</table>';
            print dol_get_fiche_end();
            print '</form>';
            exit;
        }

        print '<div class="sheet-images-container">';
        print '<div class="titre center">' . $langs->trans('SheetCategories') . '</div>';
        print '<div class="sheet-grid-images sheet-categories">';
        $category->fetch($conf->global->DIGIQUALI_SHEET_MAIN_CATEGORY);
        $mainCategories = $category->get_filles();
        if (is_array($mainCategories) && !empty($mainCategories)) {
            foreach ($mainCategories as $mainCategory) {
                saturne_show_category_image($mainCategory, 0, 'photo-sheet-category');
            }
        }
        print '</div>';
        if (GETPOSTISSET('sheetCategoryID')) {
            $category->fetch(GETPOSTINT('sheetCategoryID'));
            $mainSubCategories = $category->get_filles();
            if (is_array($mainSubCategories) && !empty($mainSubCategories)) {
                print '<div class="titre center">' . $langs->trans('SheetSubCategories') . '</div>';
                print '<div class="sheet-grid-images sheet-sub-categories">';
                foreach ($mainSubCategories as $mainSubCategory) {
                    saturne_show_category_image($mainSubCategory, 0, 'photo-sheet-sub-category');
                }
                print '</div>';
            }
        }
        print '<div class="titre center">' . $langs->trans('Sheet') . '</div>';
        print '<div class="sheet-grid-images sheet-elements">';
        print '<input type="hidden" name="fk_sheet" value="' . GETPOST('fk_sheet') . '">';
        if (GETPOSTISSET('sheetCategoryID') || (GETPOSTISSET('sheetSubCategoryID') && GETPOST('sheetSubCategoryID') != 'undefined')) {
            $sheets = saturne_fetch_all_object_type('Sheet', '', '', 0, 0, ['customsql' => 'cp.fk_categorie = ' . ((GETPOSTISSET('sheetSubCategoryID') && GETPOST('sheetSubCategoryID') != 'undefined') ? GETPOSTINT('sheetSubCategoryID') : GETPOSTINT('sheetCategoryID'))], 'AND', false, true, true);
            if (is_array($sheets) && !empty($sheets)) {
                foreach ($sheets as $sheetSingle) {
                    print saturne_show_medias_linked('digiquali', $conf->digiquali->multidir_output[$conf->entity] . '/sheet/' . $sheetSingle->ref . '/photos/', 'small', '', 0, 0, 0, 50, 50, 1, 1, 0, 'sheet/' . $sheetSingle->ref . '/photos/', $sheetSingle, '', 0, 0, 0, 0, 'photo-sheet');
                }
            }
        }
        print '</div></div>';
    } else {
        //FK SHEET
        $filter          = 's.type = ' . '"' . $object->element . '" AND s.status = ' . Sheet::STATUS_LOCKED;
        $filter         .= !empty(GETPOST('fromtype', 'aZ09')) ? " AND s.element_linked LIKE '%" . $db->escape($db->escapeforlike(GETPOST('fromtype', 'aZ09'))) . "%'" : '';
        print '<tr><td class="fieldrequired">' . ($source != 'pwa' ? $langs->trans('Sheet') : img_picto('', $sheet->picto . '_2em', 'class="pictofixedwidth"')) . '</td><td>';
        print ($source != 'pwa' ? img_picto('', $sheet->picto, 'class="pictofixedwidth"') : '') . $sheet->selectSheetList(GETPOST('fk_sheet') ?: $sheet->id, 'fk_sheet', $filter, 1);
        if ($source != 'pwa') {
            print '<a class="butActionNew" href="' . dol_buildpath('/digiquali/view/sheet/sheet_card.php', 1) . '?action=create" target="_blank"><span class="fa fa-plus-circle valignmiddle" title="' . $langs->trans('AddSheet') . '"></span></a>';
        }
        print '</td></tr>';
    }

    if ($source == 'pwa') {
        $object->fields['fk_user_controller']['type']  = 'integer:User:user/class/user.class.php:0:(t.statut:=:1)';
        $object->fields['fk_user_controller']['label'] = img_picto('', 'fontawesome_fa-user_fas_#79633f_2em', 'class="pictofixedwidth"');
        $object->fields['fk_user_controller']['picto'] = '';
        $object->fields['projectid']['type']           = 'integer:Project:projet/class/project.class.php';
        $object->fields['projectid']['label']          = img_picto('', 'fontawesome_fa-project-diagram_fas_#6c6aa8_2em', 'class="pictofixedwidth"');
        $object->fields['projectid']['picto']          = '';
    } elseif ($hasActionPlan) {
        // The project of the control holds its action plan: not to be mistaken for a project controlled, chosen below
        $object->fields['projectid']['label'] = 'ControlActionPlanProject';
    }

    // Common attributes
    require_once DOL_DOCUMENT_ROOT . '/core/tpl/commonfields_add.tpl.php';

    // #2931: the nature of the control is the one of its sheet, shown and not chosen; the form is rendered again when the sheet changes
    if ($fkSheet > 0) {
        print '<tr class="field_mandatory"><td>' . ($source != 'pwa' ? $langs->trans('ControlNature') . ' ' . img_picto($langs->trans('ControlNatureHelp'), 'help') : img_picto($langs->trans('ControlNature'), 'fontawesome_fa-balance-scale_fas_#000000_2em', 'class="pictofixedwidth"')) . '</td><td>';
        print ($source != 'pwa' ? img_picto('', 'fontawesome_fa-balance-scale_fas', 'class="pictofixedwidth"') : '') . $langs->trans(!empty($sheet->default_control_mandatory) ? 'MandatoryControl' : 'InformativeControl');
        print '</td></tr>';
    }

    // Hidden project input when project field is not visible but sheet has a default project
    if ($fkSheet > 0 && empty($sheetShowProject) && !empty($sheetDefaultProjectId)) {
        print '<input type="hidden" name="projectid" value="' . intval($sheetDefaultProjectId) . '">';
    }

    if ($fkSheet > 0) {
        // Default control tags from sheet
        $defaultControlTags = json_decode($sheet->default_control_tags ?? '[]', true) ?: [];
        $selectedCategories = GETPOSTISSET('categories') ? GETPOST('categories', 'array') : $defaultControlTags;

        // Categories
        if (!empty($conf->categorie->enabled)) {
            if (!empty($sheet->show_tags)) {
                print '<tr><td>' . ($source != 'pwa' ? $langs->trans('Categories') : img_picto('', 'fontawesome_fa-tags_fas_#000000_2em', 'class="pictofixedwidth"')) . '</td><td>';
                $categoryArborescence = $form->select_all_categories('control', '', 'parent', 64, 0, 1);
                print ($source != 'pwa' ? img_picto('', 'category', 'class="pictofixedwidth"') : '') . $form::multiselectarray('categories', $categoryArborescence, $selectedCategories, '', 0, 'minwidth100imp maxwidth500 widthcentpercentminusxx');
                if ($source != 'pwa') {
                    print '<a class="butActionNew" href="' . DOL_URL_ROOT . '/categories/index.php?type=control&backtopage=' . urlencode($_SERVER['PHP_SELF'] . '?action=create') . '" target="_blank"><span class="fa fa-plus-circle valignmiddle" title="' . $langs->trans('AddCategories') . '"></span></a>';
                }
                print '</td></tr>';
            } else {
                // Hidden inputs to still apply default tags
                foreach ($selectedCategories as $catId) {
                    print '<input type="hidden" name="categories[]" value="' . intval($catId) . '">';
                }
            }
        }

        // Other attributes
        include DOL_DOCUMENT_ROOT . '/core/tpl/extrafields_add.tpl.php';
    }

    print '</table>';

    if ($fkSheet > 0) {
        print '<hr>';

        print '<table class="border centpercent tableforfieldcreate object-table linked-objects">';

        foreach($objectsMetadata as $objectType => $objectMetadata) {
            if (!empty($objectMetadata['conf'] && (!empty(GETPOST('fromtype')) && GETPOST('fromtype') == $objectMetadata['link_name']) || (preg_match('/"'. $objectType .'":1/',$sheet->element_linked)))) {
                $objectPostName = $objectMetadata['post_name'];
                $objectPost     = GETPOST($objectPostName) ?: (GETPOST('fromtype') == $objectMetadata['link_name'] ? GETPOST('fromid') : '');

                $objectFilter = [];
                if ((dol_strlen($objectMetadata['fk_parent']) > 0 && GETPOSTINT($objectMetadata['parent_post']) > 0)) {
                    $objectFilter = ['customsql' => $objectMetadata['fk_parent'] . ' = ' . GETPOSTINT($objectMetadata['parent_post'])];
                } elseif (!empty($objectMetadata['filter'])) {
                    $objectFilter = ['customsql' => $objectMetadata['filter']];
                }
                $objectArray = digiquali_get_controllable_object_options($objectType, $objectMetadata, $objectFilter);

                // Objects controlled, set apart from the project of the action plan above
                print '<tr><td class="titlefieldcreate">' . ($source != 'pwa' ? $langs->transnoentities($objectMetadata['langs']) . ' <span class="opacitymedium">(' . dol_strtolower($langs->transnoentities('ControlledObject')) . ')</span>' : img_picto('', $objectMetadata['picto'], 'class="pictofixedwidth fa-3x"')) . '</td><td>';
                print($source != 'pwa' ? img_picto('', $objectMetadata['picto'], 'class="pictofixedwidth"') : '');
                print $form->selectArray($objectPostName, $objectArray, $objectPost, $langs->trans('Select') . ' ' . strtolower($langs->trans($objectMetadata['langs'])), 0, 0, '', 0, 0, dol_strlen(GETPOST('fromtype')) > 0 && GETPOST('fromtype') != $objectMetadata['link_name'], '', 'maxwidth500 widthcentpercentminusxx');
                if ($source != 'pwa') {
                    print '<a class="butActionNew" href="' . dol_buildpath($objectMetadata['create_url'], 1) . '?action=create&backtopage=' . urlencode($_SERVER['PHP_SELF'] . '?action=create') . '" target="_blank"><span class="fa fa-plus-circle valignmiddle" title="' . $langs->trans('Create') . ' ' . strtolower($langs->trans($objectMetadata['langs'])) . '"></span></a>';
                }
                print '</td></tr>';
            }
        }

        print '</table>';
    }

    print dol_get_fiche_end();

    print $form->buttonsSaveCancel('Create', 'Cancel', [], 0, 'wpeo-button');

    print '</form>';
}

// Part to show record
if ($object->id > 0 && (empty($action) || ($action != 'create'))) {
    $object->fetch_optionals();

    saturne_get_fiche_head($object, 'card', $title);
    saturne_banner_tab($object, 'ref', '', 1, 'ref', 'ref', '', !empty($object->photo));

    $sheet->fetch($object->fk_sheet);
    $questionsAndGroups = $sheet->fetchQuestionsAndGroups();
    $object->fetchObjectLinked('', '', $object->id, 'digiquali_control');

    // linkedObjects is empty when the control has no link, or when the linked object belongs to a
    // module that has been disabled since : fetchObjectLinked() silently drops those types.
    $linkedObjectType = !empty($object->linkedObjects) ? key($object->linkedObjects) : '';

    // Build the full list of question IDs of the sheet, including questions nested inside (sub-)groups.
    // fetchAllQuestions() walks the question groups recursively, so deeply nested questions are counted too.
    $questionIds    = [];
    $sheetQuestions = $sheet->fetchAllQuestions();
    if (is_array($sheetQuestions) && !empty($sheetQuestions)) {
        foreach ($sheetQuestions as $sheetQuestion) {
            $questionIds[] = $sheetQuestion->id;
        }
    }

    $questionCounter = 0;
    if (!empty($questionIds)) {
        $questionCounter = count($questionIds);
    }

    $answerCounter = 0;
    if (is_array($object->lines) && !empty($object->lines)) {
        foreach ($object->lines as $objectLine) {
            if (dol_strlen($objectLine->answer) > 0) {
                $answerCounter++;
            }
        }
    }

    $formConfirm = '';

    // If conf activated we check that at least one control equipment is outdated
    $equipmentOutdated = $object->hasOutdatedEquipment();

    // Steps left before the lock, listed by the lock button and the notice of a validated control
    $lockBlockers = $object->getLockBlockers();

    if (($action == 'setVerdict' && (empty($conf->use_javascript_ajax) || !empty($conf->dol_use_jmobile))) || (!empty($conf->use_javascript_ajax) && empty($conf->dol_use_jmobile))) {
        $formquestion = [
            ['type' => 'select', 'name' => 'verdict',     'label' => '<span class="fieldrequired">' . $langs->trans('VerdictControl') . '</span>', 'values' => ['1' => 'OK', '2' => 'KO'], 'select_show_empty' => 0],
            ['type' => 'text',   'name' => 'noteControl', 'label' => '<div class="note-control" style="margin-top: 20px;">' . $langs->trans('NoteControl') . '</div>']
        ];

        $formConfirm .= $form->formconfirm($_SERVER['PHP_SELF'] . '?id=' . $object->id, $langs->trans('SetOK/KO'), $langs->transnoentities('BeCarefullVerdictKO'), 'confirm_setVerdict', $formquestion, 'yes', 'actionButtonVerdict', 300);
    }

    // Validate confirmation
    if (($action == 'validate' && (empty($conf->use_javascript_ajax) || !empty($conf->dol_use_jmobile))) || (!empty($conf->use_javascript_ajax) && empty($conf->dol_use_jmobile))) {
        $questionConfirmInfo = $langs->trans('YouAnswered') . ' ' . $answerCounter . ' ' . $langs->trans('question(s)')  . ' ' . $langs->trans('On') . ' ' . $questionCounter . '.';
        if ($questionCounter - $answerCounter != 0) {
            $questionConfirmInfo .= '<br><b>' . $langs->trans('BewareQuestionsAnswered', $questionCounter - $answerCounter) . '</b>';
        }

        $questionConfirmInfo .= '<br><br><b>' . $langs->trans('ConfirmValidateControl') . '</b>';
        $formConfirm .= $form->formconfirm($_SERVER['PHP_SELF'] . '?id=' . $object->id, $langs->trans('ValidateControl'), $questionConfirmInfo, 'confirm_validate', '', 'yes', 'actionButtonValidate', 250);
    }

    // Draft confirmation
    if (($action == 'draft' && (empty($conf->use_javascript_ajax) || !empty($conf->dol_use_jmobile))) || (!empty($conf->use_javascript_ajax) && empty($conf->dol_use_jmobile))) {
        $formConfirm .= $form->formconfirm($_SERVER['PHP_SELF'] . '?id=' . $object->id . '&object_type=' . $object->element, $langs->trans('ReOpenObject', $langs->transnoentities('The' . ucfirst($object->element))), $langs->trans('ConfirmReOpenObject', $langs->transnoentities('The' . ucfirst($object->element)), $langs->transnoentities('The' . ucfirst($object->element))), 'confirm_set_reopen', '', 'yes', 'actionButtonInProgress', 350, 600);
    }

    // Lock confirmation. The next control date is only written in database by the lock itself :
    // preview the date it will set, otherwise the confirmation always announces NA and 0 day.
    // #2811: the deadline is counted from today, a next control date already past is announced as overdue.
    $nextControlDate     = $object->getNextControlDate();
    $nextControlDeadline = digiquali_get_next_control_deadline_label($object->getNextControlDelay());
    $nextControlDeadline = $nextControlDeadline ?: $langs->transnoentities('NA');
    if (($action == 'lock' && (empty($conf->use_javascript_ajax) || !empty($conf->dol_use_jmobile))) || (!empty($conf->use_javascript_ajax) && empty($conf->dol_use_jmobile))) {
        // A KO verdict has its own periodicity : the warning does not replace the announced dates
        $lockConfirmContent = $langs->trans('ConfirmLockObject', $langs->transnoentities('The' . ucfirst($object->element)));
        if ($object->verdict == 2) {
            $lockConfirmContent .= '<br>' . $langs->transnoentities('BeCarefullVerdictKO');
        }
        $lockConfirmContent .= '<br><br>' . $langs->transnoentities('LockControlDate', dol_print_date($object->control_date), $nextControlDate > 0 ? dol_print_date($nextControlDate) : $langs->transnoentities('NA'), $nextControlDeadline);
        // #2743: last chance to correct a next control date typed before the control date
        if ($object->isNextControlDateBeforeControlDate()) {
            $lockConfirmContent .= '<br>' . img_warning('', '', 'paddingright') . '<span class="warning">' . $langs->transnoentities('NextControlDateBeforeControlDate', dol_print_date($nextControlDate, 'day'), dol_print_date($object->getControlDateTimestamp(), 'day')) . '</span>';
        }
        $lockConfirmContent .= '<br><br>' . $langs->transnoentities('ControlLockConsequences');

        $formConfirm .= $form->formconfirm($_SERVER["PHP_SELF"] . '?id=' . $object->id, $langs->trans('LockObject', $langs->transnoentities('The' . ucfirst($object->element))), $lockConfirmContent, 'confirm_lock', '', 'yes', 'actionButtonLock', 350, 600);
    }

    // Clone confirmation
    if (($action == 'clone' && (empty($conf->use_javascript_ajax) || !empty($conf->dol_use_jmobile))) || (!empty($conf->use_javascript_ajax) && empty($conf->dol_use_jmobile))) {
        // Define confirmation messages
        // Without a loadable linked object the clone label falls back on the control reference.
        $objectMetadata   = digiquali_get_object_metadata_from_link_name($objectsMetadata, $linkedObjectType);
        $linkedObjectName = $object->ref;
        if (!empty($objectMetadata['link_name']) && !empty($object->linkedObjects[$objectMetadata['link_name']])) {
            $linkedObject     = current($object->linkedObjects[$objectMetadata['link_name']]);
            $linkedObjectName = $linkedObject->{$objectMetadata['name_field']};
        }

        $formQuestionClone = [
            ['type' => 'text',     'name' => 'clone_label', 'label' => $langs->trans('NewLabelForClone', $langs->transnoentities('The' . ucfirst($object->element))), 'value' => dol_print_date($object->control_date, '%Y%m%d') . '-' . $linkedObjectName, 'size' => 24],
            ['type' => 'other',    'name' => 'clone_fk_user_controller', 'label' => $langs->trans('Controller'),             'value' => $form->select_dolusers($object->fk_user_controller, 'clone_fk_user_controller', 0, null, 0, '', '', '0', 0, 0, '', 0, '', 'minwidth200', 1)],
            ['type' => 'checkbox', 'name' => 'clone_answers',            'label' => $langs->trans('CloneAnswers'),           'value' => 1],
            ['type' => 'checkbox', 'name' => 'clone_attendants',         'label' => $langs->trans('CloneAttendants'),        'value' => 1],
            ['type' => 'checkbox', 'name' => 'clone_photos',             'label' => $langs->trans('ClonePhotos'),            'value' => 1],
            ['type' => 'checkbox', 'name' => 'clone_control_equipments', 'label' => $langs->trans('CloneControlEquipments'), 'value' => 1]
        ];
        if (!digiquali_feature_enabled('controlequipment')) {
            array_pop($formQuestionClone);
        }

        $formConfirm .= $form->formconfirm($_SERVER['PHP_SELF'] . '?id=' . $object->id, $langs->trans('CloneObject', $langs->transnoentities('The' . ucfirst($object->element))), $langs->trans('ConfirmCloneObject', $langs->transnoentities('The' . ucfirst($object->element)), $object->ref), 'confirm_clone', $formQuestionClone, 'yes', 'actionButtonClone', 420, 600);
    }

    // Delete confirmation
    if ($action == 'delete') {
        $formConfirm .= $form->formconfirm($_SERVER['PHP_SELF'] . '?id=' . $object->id, $langs->trans('DeleteObject', $langs->transnoentities('The' . ucfirst($object->element))), $langs->trans('ConfirmDeleteObject', $langs->transnoentities('The' . ucfirst($object->element))), 'confirm_delete', '', 'yes', 1);
    }

    // Call Hook formConfirm
    $parameters = ['formConfirm' => $formConfirm];
    $resHook    = $hookmanager->executeHooks('formConfirm', $parameters, $object, $action); // Note that $action and $object may have been modified by hook
    if (empty($resHook)) {
        $formConfirm .= $hookmanager->resPrint;
    } elseif ($resHook > 0) {
        $formConfirm = $hookmanager->resPrint;
    }

    // Print form confirm
    print $formConfirm;

    if ($conf->browser->layout == 'phone') {
        $onPhone = 1;
    } else {
        $onPhone = 0;
    }

    print '<div class="fichecenter object-infos' . ($onPhone ? ' hidden' : '') . '">';
    print '<div class="fichehalfleft">';
    print '<table class="border centpercent tableforfield">';

    // Common attributes
    unset($object->fields['label']);     // Hide field already shown in banner
    unset($object->fields['projectid']); // Hide field already shown in banner
    unset($object->fields['fk_user_controller']); // Shown below with its own edit form

    if (getDolGlobalInt('SATURNE_ENABLE_PUBLIC_INTERFACE')) {
        // Answer public interface
        $publicAnswerUrl = dol_buildpath('/digiquali/public/public_answer.php', 3) . '?track_id=' . $object->track_id . '&object_type=' . $object->element . '&document_type=ControlDocument&entity=' . $conf->entity;
        print '<tr><td class="titlefield">' . $langs->trans('PublicAnswer') . ' <a href="' . $publicAnswerUrl . '" target="_blank"><i class="fas fa-qrcode"></i></a>';
        print showValueWithClipboardCPButton($publicAnswerUrl, 0, '&nbsp;');
        print '</td><td>';
        print '<a href="' . $publicAnswerUrl . '" target="_blank">' . $langs->trans('GoToPublicAnswerPage') . ' <i class="fa fa-external-link"></a>';
        print '</td></tr>';
    }

    // #2687: the controller stays editable until the control is locked, a clone keeps the source one otherwise
    $permissionToEditController = $permissiontoadd && $object->status < Control::STATUS_LOCKED;
    print '<tr class="field_fk_user_controller"><td class="titlefield fieldname_fk_user_controller">';
    print $form->editfieldkey('Controller', 'fk_user_controller', $object->fk_user_controller, $object, $permissionToEditController);
    print '</td><td class="valuefield fieldname_fk_user_controller">';
    if ($action == 'editfk_user_controller' && $permissionToEditController) {
        print '<form method="POST" action="' . $_SERVER['PHP_SELF'] . '?id=' . $object->id . '">';
        print '<input type="hidden" name="token" value="' . newToken() . '">';
        print '<input type="hidden" name="action" value="setfk_user_controller">';
        print img_picto('', 'user', 'class="pictofixedwidth"') . $form->select_dolusers($object->fk_user_controller, 'fk_user_controller', 0, null, 0, '', '', '0', 0, 0, '', 0, '', 'minwidth200', 1);
        print '<input type="submit" class="button smallpaddingimp valignmiddle" value="' . $langs->trans('Modify') . '">';
        print '</form>';
    } elseif ($object->fk_user_controller > 0) {
        $controller = new User($db);
        $controller->fetch($object->fk_user_controller);
        print $controller->getNomUrl(-1);
    }
    print '</td></tr>';

    print '<tr class="field_control_date"><td class="titlefield fieldname_control_date">';
    print $form->editfieldkey('ControlDate', 'control_date', $object->control_date, $object, $permissiontoadd && $object->status < Control::STATUS_LOCKED, 'datepicker');
    print '</td><td class="valuefield fieldname_control_date">';
    print $form->editfieldval('ControlDate', 'control_date', $object->control_date, $object, $permissiontoadd && $object->status < Control::STATUS_LOCKED, 'datepicker', '', null, null, "id=$object->id");
    print '</td></tr>';

    print '<tr class="field_next_control_date"><td class="titlefield fieldname_next_control_date">';
    print $form->editfieldkey('NextControlDate', 'next_control_date', $object->next_control_date, $object, $permissiontoadd && $object->status < Control::STATUS_LOCKED, 'datepicker');
    print '</td><td class="valuefield fieldname_next_control_date">';
    print $form->editfieldval('NextControlDate', 'next_control_date', $object->next_control_date, $object, $permissiontoadd && $object->status < Control::STATUS_LOCKED, 'datepicker', '', null, null, "id=$object->id");
    // #2743: indicative only, a locked control keeps it too so the overdue status can be explained
    if ($object->isNextControlDateBeforeControlDate()) {
        $nextControlDateWarning = $langs->trans('NextControlDateBeforeControlDate', dol_print_date($object->getNextControlDate(), 'day'), dol_print_date($object->getControlDateTimestamp(), 'day'));
        print ' <span class="warning classfortooltip" title="' . dol_escape_htmltag($nextControlDateWarning) . '">' . img_warning('', '', 'paddingright') . $langs->trans('NextControlDateBeforeControlDateShort') . '</span>';
    }
    print '</td></tr>';

    // Nature : a mandatory control decides the status of the controlled object. #2931: it comes from the sheet and is
    // only changed there (the sheet card offers to apply it to the controls already made), never on the control. Printed
    // as is : editfieldval() shows its select on action=editmandatory even without the right to edit
    print '<tr class="field_mandatory"><td class="titlefield fieldname_mandatory">';
    print $form->textwithpicto($langs->trans('ControlNature'), $langs->trans('ControlNatureHelp'));
    print '</td><td class="valuefield fieldname_mandatory">';
    print $langs->trans(!empty($object->mandatory) ? 'MandatoryControl' : 'InformativeControl');
    print '</td></tr>';

    print '<tr class="field_verdict"><td class="titlefield fieldname_verdict">';
    print $langs->trans('Verdict');
    print '</td><td class="valuefield fieldname_verdict">';
    $verdictColor = $object->verdict == 1 ? 'green' : ($object->verdict == 2 ? 'red' : 'grey');
    print '<div class="wpeo-button button-' . $verdictColor . '">' . $object->fields['verdict']['arrayofkeyval'][(!empty($object->verdict)) ? $object->verdict : 0] . '</div>';
    print '</td>';

    require_once DOL_DOCUMENT_ROOT . '/core/tpl/commonfields_view.tpl.php';

    // Categories
    if (isModEnabled('categorie')) {
        print '<tr><td class="valignmiddle">' . $langs->trans('Categories') . '</td>';
        if ($action != 'categories') {
            print '<td style="display: flex">' . ($object->status < Control::STATUS_LOCKED ? '<a class="editfielda" href="' . $_SERVER['PHP_SELF'] . '?action=categories&token=' . newToken() . '&id=' . $object->id . '">' . img_edit($langs->trans('Modify')) . '</a>' : '<img src="" alt="">');
            print $form->showCategories($object->id, 'control', 1) . '</td>';
        }
        if ($permissiontoadd && $action == 'categories') {
            $categoryArborescence = $form->select_all_categories('control', '', 'parent', 64, 0, 1);
            $categoryArborescence = empty($categoryArborescence) ? [] : $categoryArborescence;
            if (is_array($categoryArborescence)) {
                print '<td>';
                print '<form action="' . $_SERVER['PHP_SELF'] . '?id=' . $object->id . '" method="post">';
                print '<input type="hidden" name="token" value="' . newToken() . '">';
                print '<input type="hidden" name="action" value="set_categories">';

                $cats          = $category->containing($object->id, 'control');
                $arraySelected = [];
                if (is_array($cats)) {
                    foreach ($cats as $cat) {
                        $arraySelected[] = $cat->id;
                    }
                }
                print img_picto('', 'category') . $form->multiselectarray('categories', $categoryArborescence, (GETPOSTISSET('categories') ? GETPOST('categories', 'array') : $arraySelected), '', 0, 'minwidth100imp quatrevingtpercent widthcentpercentminusx');
                print '<input type="submit" class="button button-edit small" value="' . $langs->trans('Save') . '">';
                print '</form>';
                print '</td>';
            }
        }
        print '</tr>';
    }

    foreach ($objectsMetadata as $objectMetadata) {
        if (empty($objectMetadata['conf']) || $objectMetadata['link_name'] != $linkedObjectType) {
            continue;
        }

        $linkedObject = $object->linkedObjects[$objectMetadata['link_name']][key($object->linkedObjects[$objectMetadata['link_name']])];
        print '<tr><td class="titlefield">';
        print $langs->trans($objectMetadata['langs']);
        print '</td><td>';
        print $linkedObject->getNomUrl(1);
        print property_exists($linkedObject, $objectMetadata['label_field']) ? '<span class="opacitymedium">' . ' - ' . dol_trunc($linkedObject->{$objectMetadata['label_field']}) . '</span>' : '';
        $qcFrequency = get_parent_linked_object_qc_frequency($linkedObject, $objectsMetadata);
        if ($qcFrequency > 0 || !empty($linkedObject->array_options['options_qc_frequency'])) {
            print '<br><b>' . $langs->transnoentities('QcFrequency') . ' : ' . ($qcFrequency > 0 ? $qcFrequency . '(' . $langs->transnoentities('Inherited') . ')' : $linkedObject->array_options['options_qc_frequency']) . '</b>';
        }
        print '<td></tr>';
    }

    print '<tr class="linked-medias photo question-table"><td class=""><label for="photos">' . $langs->trans("Photo") . '</label></td><td class="linked-medias-list">';
    print '<input type="hidden" class="favorite-photo" id="photo" name="photo" value="' . dol_escape_htmltag($object->photo) . '"/>';
    // The picking buttons offer the device and the media library, as the answers of the control do. The folder is the one
    // of the photo of the control, named after its ref as its document and its public page read it, not after its id
    print saturne_render_media_block('digiquali', 'control/' . dol_sanitizeFileName($object->ref) . '/photos', '', '', [
        'show_photo'   => true,
        'show_audio'   => false,
        'show_upload'  => $object->status < Control::STATUS_LOCKED,
        'show_library' => true,
    ]);
    print '</td></tr>';

    $averagePercentageQuestions = 0;
    $percentQuestionCounter     = 0;
    if (!empty($sheet->linkedObjects['digiquali_question']) && is_array($sheet->linkedObjects['digiquali_question'])) {
        foreach ($sheet->linkedObjects['digiquali_question'] as $questionLinked) {
            if ($questionLinked->type !== 'Percentage') {
                continue; // Skip non-percentage questions
            }

            $percentQuestionCounter++;
            foreach ($object->lines as $line) {
                // An unanswered line holds an empty string (Control::create), which is a fatal in PHP 8: 0 + '' is a TypeError
                if ($line->fk_question === $questionLinked->id && is_numeric($line->answer)) {
                    $averagePercentageQuestions += (float) $line->answer;
                }
            }
        }
    }

    $averagePercentageQuestions = ($percentQuestionCounter > 0) ? ($averagePercentageQuestions / $percentQuestionCounter) : 0;

    if ($percentQuestionCounter > 0) {
        print '<tr class="field_success_rate"><td class="titlefield fieldname_success_rate">';
        print $form->editfieldkey('SuccessScore', 'success_rate', $object->success_rate, $object, $permissiontoadd && $object->status < Control::STATUS_LOCKED, 'string', '', 0, 0, 'id', $langs->trans('PercentageValue'));
        print '</td><td class="valuefield fieldname_success_rate">';
        if ($action == 'editsuccess_rate') {
            print '<form action="' . $_SERVER['PHP_SELF'] . '?id=' . $object->id . '" method="post">';
            print '<input type="hidden" name="token" value="' . newToken() . '">';
            print '<input type="hidden" name="action" value="setsuccess_rate">';
            print '<table class="nobordernopadding centpercent">';
            print '<tbody><tr><td><input type="number" id="success_rate" name="success_rate" min="0" max="100" onkeyup=window.saturne.utils.enforceMinMax(this) value="' . $object->success_rate . '">';
            print '</td><td class="left"><input type="submit" class="smallpaddingimp button" name="modify" value="' . $langs->trans('Modify') . '"><input type="submit" class="smallpaddingimp button button-cancel" name="cancel" value="' . $langs->trans('Cancel') . '"></td></tr></tbody></table>';
            print '</form>';
        } else {
            print (!empty($object->success_rate) ? price2num($object->success_rate, 2) : 0) . ' %';
        }
        print '</td></tr>';

        print '<tr class="field_average"><td class="titlefield fieldname_average">';
        print $langs->trans('AveragePercentageQuestions');
        print '</td><td class="valuefield fieldname_average">';
        print '<span class="badge badge-' . ($object->success_rate > $averagePercentageQuestions ? 'status8' : 'status4') . ' badge-status' . '">' . price2num($averagePercentageQuestions, 2) . ' %</div>';
        print '</td></tr>';
    }

    // Other attributes. Fields from hook formObjectOptions and Extrafields
    require_once DOL_DOCUMENT_ROOT . '/core/tpl/extrafields_view.tpl.php';

    print '</table>';
    print '</div>';
    print '</div>';

    $cantValidateControl = 0;
    $mandatoryArray      = json_decode($sheet->mandatory_questions, true);
    if (is_array($mandatoryArray) && !empty($mandatoryArray) && is_array($questionIds) && !empty($questionIds)) {
        foreach ($questionIds as $questionId) {
            if (in_array($questionId, $mandatoryArray)) {
                $controldettmp = $objectLine;
                $resultQuestion = $question->fetch($questionId);
                $resultAnswer = $controldettmp->fetchFromParentWithQuestion($object->id, $questionId);
                if (($resultAnswer > 0 && is_array($resultAnswer)) || !empty($controldettmp)) {
                    $itemControlDet = (is_array($resultAnswer) && !empty($resultAnswer)) ? array_shift($resultAnswer) : $controldettmp;
                    if ($resultQuestion > 0) {
                        if (empty($itemControlDet->comment) && empty($itemControlDet->answer)) {
                            $cantValidateControl++;
                        }
                    }
                }
            }
        }
    }

    print '<div class="clearboth"></div>';

    if ($equipmentOutdated == true) { ?>
        <div class="wpeo-notice notice-error">
            <div class="notice-content">
                <div class="notice-title"><?php echo $langs->trans('ControlEquipmentOutdated') ?></div>
            </div>
            <a class="butAction" href="<?php echo dol_buildpath('/digiquali/view/control/control_equipment.php', 1) . '?id=' . $object->id ?>"><?php echo $langs->trans("GoToEquipmentHours", $usertmp->getFullName($langs)) ?></a>
        </div>
    <?php }

    // A validated control is neither final nor published yet: tell what is left before the lock
    if ($object->status == Control::STATUS_VALIDATED) {
        require __DIR__ . '/../../core/tpl/control/control_lock_steps.tpl.php';
    }

    print '<form method="POST" action="' . $_SERVER['PHP_SELF'] . '?action=save&id=' . $object->id . '" id="saveObject" enctype="multipart/form-data">';
    print '<input type="hidden" name="token" value="' . newToken() . '">';
    print '<input type="hidden" name="action" value="save">';

    // Buttons for actions
    if ($action != 'presend') {
        print '<div class="tabsAction">';
        $parameters = [];
        $resHook    = $hookmanager->executeHooks('addMoreActionsButtons', $parameters, $object, $action); // Note that $action and $object may have been modified by hook
        if ($resHook < 0) {
            setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
        }

        if (empty($resHook)) {
            // Validate
            $displayButton = $onPhone ? '<i class="fas fa-check fa-2x"></i>' : '<i class="fas fa-check"></i><span class="hideonsmartphone"> ' . $langs->trans('Validate') . '</span>';
            if ($object->status == $object::STATUS_DRAFT && empty($cantValidateControl) && !$equipmentOutdated) {
                print saturne_get_action_button('actionButtonValidate', $displayButton, 'validate', $_SERVER['PHP_SELF'] . '?id=' . $object->id, 'validateButton butAction');
            } else if ($cantValidateControl > 0) {
                print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('QuestionMustBeAnswered', $cantValidateControl)) . '">' . $displayButton . '</span>';
            } else if ($equipmentOutdated) {
                print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('ControlEquipmentOutdated'))  . '">' . $displayButton . '</span>';
            } elseif ($object->status < $object::STATUS_DRAFT) {
                print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('ControlMustBeDraft')) . '">' . $displayButton . '</span>';
            }

            // ReOpen
            $displayButton = $onPhone ? '<i class="fas fa-lock fa-2x"></i>' : '<i class="fas fa-lock"></i><span class="hideonsmartphone"> ' . $langs->trans('ReOpenDoli') . '</span>';
            if ($object->status == Control::STATUS_VALIDATED) {
                print saturne_get_action_button('actionButtonInProgress', $displayButton, 'draft', $_SERVER['PHP_SELF'] . '?id=' . $object->id);
            } elseif ($object->status > Control::STATUS_VALIDATED) {
                print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('ObjectMustBeValidated', ucfirst($langs->transnoentities('The' . ucfirst($object->element))))) . '">' . $displayButton . '</span>';
            }

            // Set verdict control
            $displayButton = $onPhone ? '<i class="far fa-check-circle fa-2x"></i>' : '<i class="far fa-check-circle"></i><span class="hideonsmartphone"> ' . $langs->trans('SetOK/KO') . '</span>';
            if ($object->status == $object::STATUS_VALIDATED && $object->verdict == null && !$equipmentOutdated) {
                if ($permissiontosetverdict) {
                    print saturne_get_action_button('actionButtonVerdict', $displayButton, 'setVerdict', $_SERVER['PHP_SELF'] . '?id=' . $object->id);
                }
            } elseif ($object->status == $object::STATUS_DRAFT) {
                print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('ControlMustBeValidatedToSetVerdict')) . '">' . $displayButton . '</span>';
            } else if ($equipmentOutdated) {
                print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('ControlEquipmentOutdated'))  . '">' . $displayButton . '</span>';
            } else {
                print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('ControlVerdictSelected'))  . '">' . $displayButton . '</span>';
            }

            // Sign
            $displayButton = $onPhone ? '<i class="fas fa-signature fa-2x"></i>' : '<i class="fas fa-signature"></i><span class="hideonsmartphone"> ' . $langs->trans('Sign') . '</span>';
            if ($object->status == $object::STATUS_VALIDATED && !$signatory->checkSignatoriesSignatures($object->id, $object->element) && $object->verdict > 0) {
                print '<a class="butAction" id="actionButtonSign" href="' . dol_buildpath('/saturne/view/saturne_attendants.php', 3) . '?id=' . $object->id . '&module_name=DigiQuali&object_type=' . $object->element . '&document_type=ControlDocument&attendant_table_mode=simple">' . $displayButton . '</a>';
            } else {
                print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('ObjectMustBeValidatedToSign', ucfirst($langs->transnoentities('The' . ucfirst($object->element))))) . '">' . $displayButton . '</span>';
            }

            // Lock
            $displayButton = $onPhone ? '<i class="fas fa-lock-open fa-2x"></i>' : '<i class="fas fa-lock-open"></i><span class="hideonsmartphone"> ' . $langs->trans('Lock') . '</span>';
            if (empty($lockBlockers)) {
                print saturne_get_action_button('actionButtonLock', $displayButton, 'lock', $_SERVER['PHP_SELF'] . '?id=' . $object->id);
            } elseif ($object->status < $object::STATUS_LOCKED) {
                // Name the steps left rather than a generic message: the user knows what to do next
                $lockBlockersLabels = array_map([$langs, 'transnoentities'], $lockBlockers);
                print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->transnoentities('ControlLockStepsLeft') . '<br>- ' . implode('<br>- ', $lockBlockersLabels)) . '">' . $displayButton . '</span>';
            } else {
                print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('ControlAlreadyLocked')) . '">' . $displayButton . '</span>';
            }

            // Send email
            $displayButton = $onPhone ? '<i class="fas fa-envelope fa-2x"></i>' : '<i class="fas fa-envelope"></i><span class="hideonsmartphone"> ' . $langs->trans('SendMail') . '</span>';
            if ($object->status == $object::STATUS_LOCKED) {
                $fileparams = dol_most_recent_file($upload_dir . '/' . $object->element . 'document' . '/' . $object->ref);
                if (!empty($fileparams) && file_exists($fileparams['fullname']) && !strstr($fileparams['name'], 'specimen')) {
                    $forcebuilddoc = 0;
                } else {
                    $forcebuilddoc = 1;
                }
                print dolGetButtonAction($displayButton, '', 'default', $_SERVER['PHP_SELF'] . '?id=' . $object->id . '&action=presend&forcebuilddoc=' . $forcebuilddoc . '&mode=init#formmailbeforetitle', '', $object->status == $object::STATUS_LOCKED);
            } else {
                print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('ObjectMustBeLockedToSendEmail', ucfirst($langs->transnoentities('The' . ucfirst($object->element))))) . '">' . $displayButton . '</span>';
            }

            // Archive
            $displayButton = $onPhone ?  '<i class="fas fa-archive fa-2x"></i>' : '<i class="fas fa-archive"></i><span class="hideonsmartphone"> ' . $langs->trans('Archive') . '</span>';
            if ($object->status == Control::STATUS_LOCKED && !empty(dol_dir_list($upload_dir . '/' . $object->element . 'document/' . dol_sanitizeFileName($object->ref)))) {
                print '<a class="butAction" href="' . $_SERVER['PHP_SELF'] . '?id=' . $object->id . '&action=confirm_archive&token=' . newToken() . '">' . $displayButton . '</a>';
            } else {
                print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('ObjectMustBeLockedToArchive', ucfirst($langs->transnoentities('The' . ucfirst($object->element))))) . '">' . $displayButton . '</span>';
            }

            // Unarchive
            $displayButton = $onPhone ? '<i class="fas fa-box-open fa-2x"></i>' : '<i class="fas fa-box-open"></i><span class="hideonsmartphone"> ' . $langs->trans('Unarchive') . '</span>';
            if ($object->status == Control::STATUS_ARCHIVED) {
                print '<a class="butAction" href="' . $_SERVER['PHP_SELF'] . '?id=' . $object->id . '&action=confirm_unarchive&token=' . newToken() . '">' . $displayButton . '</a>';
            }

            // Clone: #2927 an archived sheet creates no more controls, the button says why and what to do instead
            $displayButton = $onPhone ? '<i class="fas fa-clone fa-2x"></i>' : '<i class="fas fa-clone"></i><span class="hideonsmartphone"> ' . $langs->trans('ToClone') . '</span>';
            if (!$permissiontoadd) {
                print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('NotEnoughPermissions')) . '">' . $displayButton . '</span>';
            } elseif ((int) $sheet->status === Sheet::STATUS_ARCHIVED) {
                print '<span class="butActionRefused classfortooltip" title="' . dol_escape_htmltag($langs->trans('CloneControlArchivedSheet', $sheet->ref)) . '">' . $displayButton . '</span>';
            } else {
                print saturne_get_action_button('actionButtonClone', $displayButton, 'clone', $_SERVER['PHP_SELF'] . '?id=' . $object->id);
            }

            // Delete (need delete permission, or if draft, just need create/modify permission)
            $displayButton = $onPhone ? '<i class="fas fa-trash fa-2x"></i>' : '<i class="fas fa-trash"></i><span class="hideonsmartphone"> ' . $langs->trans('Delete') . '</span>';
            print dolGetButtonAction($displayButton, '', 'delete', $_SERVER['PHP_SELF'] . '?id=' . $object->id . '&action=delete&token=' . newToken(), '', $permissiontodelete || ($object->status == Control::STATUS_DRAFT && $permissiontoadd));
        }
        print '</div>';
    }

    // View section tabs
    print '<div class="control-view-nav">';
    print '<span class="control-view-tab active" data-section="controlQuestionsSection"><i class="fas fa-list-ul"></i> ' . $langs->trans('Questions') . '</span>';
    print '<span class="control-view-tab" data-section="controlStatsSection"><i class="fas fa-chart-bar"></i> ' . $langs->trans('TagStatistics') . '</span>';
    print '</div>';

    print '<div id="controlQuestionsSection">';

    // QUESTION LINES
    print '<div class="div-table-responsive-no-min questionLines" style="overflow-x: unset !important">';

    if (is_array($questionIds) && !empty($questionIds)) {
        ksort($questionIds);
    } ?>

    <div class="progress-info">
        <span class="badge badge-info" style="margin-right: 10px;"><?php print $answerCounter . '/' . $questionCounter; ?></span>
        <div class="progress-bar" style="margin-right: 10px;">
            <?php
            if ($questionCounter > 0) {
                $percentage = ($answerCounter / $questionCounter) * 100;
            } else {
                $percentage = 0;
            }
            if ($percentage == 100) {
                $class = 'progress-bar-success';
            } elseif ($percentage > 0) {
                $class = 'progress-bar-warning';
            } else {
                $class = 'progress-bar-danger';
            }
            print ('<progress class="progress ' . $class . '" max="100" value="' . $percentage . '" style="width: 100%;" title="' . ($questionCounter > 0 ? $answerCounter . '/' . $questionCounter : 0) . '"></progress>');
            ?>
        </div>
        <?php if ($answerCounter != $questionCounter) {
            print img_picto($langs->trans(!empty($user->conf->DIGIQUALI_SHOW_ONLY_QUESTIONS_WITH_NO_ANSWER) ? 'Enabled' : 'Disabled'), !empty($user->conf->DIGIQUALI_SHOW_ONLY_QUESTIONS_WITH_NO_ANSWER) ? 'switch_on' : 'switch_off', 'data-toggle-action="show_only_questions_with_no_answer" data-toggle-key="show_only_questions_with_no_answer" data-update-targets=".progress-info,.question-answer-container" class="marginrightonly"');
            print $form->textwithpicto(!empty($user->conf->DIGIQUALI_SHOW_ONLY_QUESTIONS_WITH_NO_ANSWER) && $user->conf->DIGIQUALI_SHOW_ONLY_QUESTIONS_WITH_NO_ANSWER ? '<i class="fas fa-eye"></i>' : '<i class="fas fa-eye-slash"></i>', $langs->trans('ShowOnlyQuestionsWithNoAnswer'), 1, 'help', 'marginrightonly');
        } else {
            $user->conf->DIGIQUALI_SHOW_ONLY_QUESTIONS_WITH_NO_ANSWER = 0;
        }
        print img_picto($langs->trans(!empty($user->conf->DIGIQUALI_SHOW_OK_KO_PHOTOS) ? 'Enabled' : 'Disabled'), !empty($user->conf->DIGIQUALI_SHOW_OK_KO_PHOTOS) ? 'switch_on' : 'switch_off', 'data-toggle-action="show_ok_ko_photos" data-toggle-key="show_ok_ko_photos" data-update-targets=".progress-info,.question-answer-container" class="marginrightonly"');
        print $form->textwithpicto(img_picto('', 'fa-image'), $langs->trans('DisplayMediasSample'));
        ?>
    </div>

<?php if (empty($user->conf->DIGIQUALI_SHOW_ONLY_QUESTIONS_WITH_NO_ANSWER) || !$user->conf->DIGIQUALI_SHOW_ONLY_QUESTIONS_WITH_NO_ANSWER || $answerCounter != $questionCounter) {
        print load_fiche_titre($langs->transnoentities('LinkedQuestionsList', $questionCounter), '', '');
        print '<div id="tablelines" class="question-answer-container">';
        if (!empty($object->project)) {
            if (!empty($permissionToAddTask)) {
                require_once __DIR__ . '/../../core/tpl/modal/modal_task_add.tpl.php';
                require_once __DIR__ . '/../../core/tpl/modal/modal_task_edit.tpl.php';
            }
            if (!empty($permissionToManageTaskTimeSpent)) {
                require_once __DIR__ . '/../../core/tpl/modal/modal_task_timespent_list.tpl.php';
                require_once __DIR__ . '/../../core/tpl/modal/modal_task_timespent_add.tpl.php';
                require_once __DIR__ . '/../../core/tpl/modal/modal_task_timespent_edit.tpl.php';
            }
        }

        if (empty($questionsAndGroups)) {
            print '<div>' . $langs->trans('NoQuestion') . '</div>';
        } else {
            require_once __DIR__ . '/../../core/tpl/digiquali_answers.tpl.php';
        }
        print '</div>';
    }

    print '</div>'; // close questionLines
    print '</div>'; // close controlQuestionsSection
    print '</form>';

    print '<div id="controlStatsSection" style="display:none">';
    require_once __DIR__ . '/../../core/tpl/control_tag_stats.tpl.php';
    print '</div>';

    print dol_get_fiche_end();


    if ($action != 'presend') {
        print '<div class="fichecenter"><div class="fichehalfleft">';

        $objRef    = dol_sanitizeFileName($object->ref);
        $dirFiles  = $object->element . 'document/' . $objRef;
        $fileDir   = $upload_dir . '/' . $dirFiles;
        $urlSource = $_SERVER['PHP_SELF'] . '?id=' . $object->id;

        print saturne_show_documents('digiquali:' . ucfirst($object->element) . 'Document', $dirFiles, $fileDir, $urlSource, $permissiontoadd, $permissiontodelete, $conf->global->DIGIQUALI_CONTROLDOCUMENT_DEFAULT_MODEL, 1, 0, 0, 0, '', '', '', $langs->defaultlang, '', $object, 0, 'remove_file');
        print '</div>';

        print '</div><div class="fichehalfright">';

        $moreHtmlCenter = dolGetButtonTitle($langs->trans('SeeAll'), '', 'fa fa-bars imgforviewmode', dol_buildpath('/saturne/view/saturne_agenda.php', 1) . '?id=' . $object->id . '&module_name=DigiQuali&object_type=' . $object->element);

        // List of actions on element
        require_once DOL_DOCUMENT_ROOT . '/core/class/html.formactions.class.php';
        $formActions = new FormActions($db);
        $formActions->showactions($object, $object->element . '@' . $object->module, 0, 1, '', 10, '', $moreHtmlCenter);

        print '</div></div>';
    }

    //Select mail models is same action as presend
    if (GETPOST('modelselected')) {
        $action = 'presend';
    }

    if ($action == 'presend') {
        $langs->load('mails');

        $ref = dol_sanitizeFileName($object->ref);
        $filelist = dol_dir_list($upload_dir . '/' . $object->element . 'document' . '/' . $ref, 'files', 0, '', '', 'date', SORT_DESC);
        if (!empty($filelist) && is_array($filelist)) {
            $filetype = ['controldocument' => 0];
            foreach ($filelist as $file) {
                if (!strstr($file['name'], 'specimen')) {
                    if (strstr($file['name'], str_replace(' ', '_', $langs->transnoentities('controldocument'))) && $filetype['controldocument'] == 0) {
                        $files[] = $file['fullname'];
                        $filetype['controldocument'] = 1;
                    }
                }
            }
        }

        // Define output language
        $outputlangs = $langs;
        $newlang     = '';
        if (!empty($conf->global->MAIN_MULTILANGS) && empty($newlang)) {
            $newlang = $object->thirdparty->default_lang;
            if (GETPOST('lang_id', 'aZ09')) {
                $newlang = GETPOST('lang_id', 'aZ09');
            }
        }

        if (!empty($newlang)) {
            $outputlangs = new Translate('', $conf);
            $outputlangs->setDefaultLang($newlang);
        }

        print '<div id="formmailbeforetitle" name="formmailbeforetitle"></div>';
        print '<div class="clearboth"></div>';
        print '<br>';
        print load_fiche_titre($langs->trans('SendMail'), '', $object->picto);

        print dol_get_fiche_head();

        // Create form for email.
        require_once DOL_DOCUMENT_ROOT . '/core/class/html.formmail.class.php';
        $formmail = new FormMail($db);

        $formmail->param['langsmodels'] = (empty($newlang) ? $langs->defaultlang : $newlang);
        $formmail->fromtype = (GETPOST('fromtype') ? GETPOST('fromtype') : (!empty($conf->global->MAIN_MAIL_DEFAULT_FROMTYPE) ? $conf->global->MAIN_MAIL_DEFAULT_FROMTYPE : 'user'));

        if ($formmail->fromtype === 'user') {
            $formmail->fromid = $user->id;
        }

        $formmail->withfrom = 1;

        // Define $liste, a list of recipients with email inside <>.
        $liste = [];
        if (!empty($object->socid) && $object->socid > 0 && !is_object($object->thirdparty) && method_exists($object, 'fetch_thirdparty')) {
            $object->fetch_thirdparty();
        }
        if (is_object($object->thirdparty)) {
            foreach ($object->thirdparty->thirdparty_and_contact_email_array(1) as $key => $value) {
                $liste[$key] = $value;
            }
        }

        if (!empty($conf->global->MAIN_MAIL_ENABLED_USER_DEST_SELECT)) {
            $listeuser = [];
            $fuserdest = new User($db);

            $result = $fuserdest->fetchAll('ASC', 't.lastname', 0, 0, ['customsql' => "t.statut = 1 AND t.employee = 1 AND t.email IS NOT NULL AND t.email <> ''"], 'AND', true);
            if ($result > 0 && is_array($fuserdest->users) && count($fuserdest->users) > 0) {
                foreach ($fuserdest->users as $uuserdest) {
                    $listeuser[$uuserdest->id] = $uuserdest->user_get_property($uuserdest->id, 'email');
                }
            } elseif ($result < 0) {
                setEventMessages(null, $fuserdest->errors, 'errors');
            }
            if (count($listeuser) > 0) {
                $formmail->withtouser = $listeuser;
                $formmail->withtoccuser = $listeuser;
            }
        }

        //$arrayoffamiliestoexclude=array('system', 'mycompany', 'object', 'objectamount', 'date', 'user', ...);
        if (!isset($arrayoffamiliestoexclude)) {
            $arrayoffamiliestoexclude = null;
        }

        // Make substitution in email content.
        if ($object) {
            // First we set ->substit (useless, it will be erased later) and ->substit_lines.
            $formmail->setSubstitFromObject($object, $langs);
        }
        $substitutionarray                = getCommonSubstitutionArray($outputlangs, 0, $arrayoffamiliestoexclude, $object);
        $substitutionarray['__TYPE__']    = $langs->trans(ucfirst($object->element));
        $substitutionarray['__THETYPE__'] = $langs->trans('The' . ucfirst($object->element));

        $parameters = ['mode' => 'formemail'];
        complete_substitutions_array($substitutionarray, $outputlangs, $object, $parameters);

        // Find all external contact addresses
        $tmpobject  = $object;
        $contactarr = [];
        $contactarr = $tmpobject->liste_contact(-1);

        if (is_array($contactarr) && count($contactarr) > 0) {
            require_once DOL_DOCUMENT_ROOT . '/contact/class/contact.class.php';
            require_once DOL_DOCUMENT_ROOT . '/societe/class/societe.class.php';
            $contactstatic = new Contact($db);
            $tmpcompany = new Societe($db);

            foreach ($contactarr as $contact) {
                $contactstatic->fetch($contact['id']);
                // Complete substitution array
                $substitutionarray['__CONTACT_NAME_' . $contact['code'] . '__']      = $contactstatic->getFullName($outputlangs, 1);
                $substitutionarray['__CONTACT_LASTNAME_' . $contact['code'] . '__']  = $contactstatic->lastname;
                $substitutionarray['__CONTACT_FIRSTNAME_' . $contact['code'] . '__'] = $contactstatic->firstname;
                $substitutionarray['__CONTACT_TITLE_' . $contact['code'] . '__']     = $contactstatic->getCivilityLabel();

                // Complete $liste with the $contact
                if (empty($liste[$contact['id']])) {    // If this contact id not already into the $liste.
                    $contacttoshow = '';
                    if (isset($object->thirdparty) && is_object($object->thirdparty)) {
                        if ($contactstatic->fk_soc != $object->thirdparty->id) {
                            $tmpcompany->fetch($contactstatic->fk_soc);
                            if ($tmpcompany->id > 0) {
                                $contacttoshow .= $tmpcompany->name . ': ';
                            }
                        }
                    }
                    $contacttoshow .= $contactstatic->getFullName($outputlangs, 1);
                    $contacttoshow .= ' <' . ($contactstatic->email ?: $langs->transnoentitiesnoconv('NoEMail')) . '>';
                    $liste[$contact['id']] = $contacttoshow;
                }
            }
        }

        $formmail->withto              = $liste;
        $formmail->withtofree          = (GETPOSTISSET('sendto') ? (GETPOST('sendto', 'alphawithlgt') ? GETPOST('sendto', 'alphawithlgt') : '1') : '1');
        $formmail->withtocc            = $liste;
        $formmail->withtoccc           = getDolGlobalString('MAIN_EMAIL_USECCC');
        $formmail->withtopic           = $outputlangs->trans('SendMailSubject', '__REF__');
        $formmail->withfile            = 2;
        $formmail->withbody            = 1;
        $formmail->withdeliveryreceipt = 1;
        $formmail->withcancel          = 1;

        // Array of substitutions.
        $formmail->substit = $substitutionarray;

        // Array of other parameters.
        $formmail->param['action']    = 'send';
        $formmail->param['models']    = 'saturne';
        $formmail->param['models_id'] = GETPOST('modelmailselected', 'int');
        $formmail->param['id']        = $object->id;
        $formmail->param['returnurl'] = $_SERVER['PHP_SELF'] . '?id=' . $object->id;
        $formmail->param['fileinit']  = $files;
        $formmail->trackid            = 'control' . $object->id;

        // Show form.
        print $formmail->get_form();

        print dol_get_fiche_end();
    }
}

// Photo editor modal (required by saturne_render_media_block)
require_once dol_buildpath('/saturne/core/tpl/medias/photo_editor_modal.tpl.php');

// End of page
llxFooter();
$db->close();
