<?php
/* Copyright (C) 2022-2023 EVARISK <technique@evarisk.com>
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
 * \file    lib/digiquali_control.lib.php
 * \ingroup digiquali
 * \brief   Library files with common functions for Control.
 */

// Load Saturne libraries.
dol_include_once('/saturne/lib/object.lib.php');

/**
 * Prepare array of tabs for control.
 *
 * @param  Control $object Control object.
 * @return array           Array of tabs.
 * @throws Exception
 */
function control_prepare_head(Control $object): array
{
    // Global variables definitions.
    global $conf, $db, $langs;

    $head[1][0] = dol_buildpath('/digiquali/view/object_medias.php', 1) . '?id=' . $object->id . '&object_type=control';
    $head[1][1] = $conf->browser->layout != 'phone' ? '<i class="fas fa-file-image pictofixedwidth"></i>' . $langs->trans('Medias') : '<i class="fas fa-file-image"></i>';
    $head[1][2] = 'medias';

	// Initialize technical objects
	$controlEquipment = new ControlEquipment($db);

	$controlEquipmentArray = $controlEquipment->fetchFromParent($object->id);
	if (is_array($controlEquipmentArray) && !empty($controlEquipmentArray)) {
		$nbEquipment = count($controlEquipmentArray);
	} else {
		$nbEquipment = 0;
	}

	$head[2][0]  = dol_buildpath('/digiquali/view/control/control_equipment.php', 1) . '?id=' . $object->id;
	$head[2][1]  = $conf->browser->layout != 'phone' ? '<i class="fas fa-toolbox pictofixedwidth"></i>' . $langs->trans('ControlEquipment') : '<i class="fas fa-toolbox"></i>';
    $head[2][1] .= '<span class="badge marginleftonlyshort">' . $nbEquipment . '</span>';
	$head[2][2]  = 'equipment';

    // Action plan tab. Index 15 places it between the attendants tab (10) and the notes one (20),
    // saturne_object_prepare_head() sorting the tabs on their key
    $head[15][0]  = dol_buildpath('/digiquali/view/control/control_actionplan.php', 1) . '?id=' . $object->id;
    $head[15][1]  = $conf->browser->layout != 'phone' ? '<i class="fas fa-clipboard-list pictofixedwidth"></i>' . $langs->trans('ActionPlan') : '<i class="fas fa-clipboard-list"></i>';
    $head[15][1] .= '<span class="badge marginleftonlyshort">' . digiquali_count_control_actions($object->id) . '</span>';
    $head[15][2]  = 'actionplan';

	$moreparam['documentType']       = 'ControlDocument';
    $moreparam['attendantTableMode'] = 'simple';
    // Same rule as the card banner: the Saturne tabs show the photo only when the control has one
    $moreparam['handlePhoto']        = !empty($object->photo);

    $head = saturne_object_prepare_head($object, $head, $moreparam, true);

    // One tab per group (#2913): the action plan and the events stay on their own, the two tabs of DoliLetter make one
    return saturne_head_set_groups($head, [
        'sheet' => [
            'label' => $langs->trans('TabGroupSheet'),
            'picto' => 'fas fa-info-circle',
            'tabs'  => ['card', 'equipment', 'attendants', 'medias'],
        ],
        'documents' => [
            'label' => $langs->trans('TabGroupDocuments'),
            'picto' => 'fas fa-file-alt',
            'tabs'  => ['document', 'note'],
        ],
        'spread' => [
            'label' => $langs->trans('TabGroupSpread'),
            'picto' => 'fas fa-bullhorn',
            'tabs'  => ['spread', 'spreaddocuments'],
        ],
    ]);
}

/**
 * Get linked object infos
 *
 * @param  CommonObject $linkedObject     Linked object (product, productlot, project, etc.)
 * @param  array        $linkableElements Array of linkable elements infos (product, productlot, project, etc.)
 * @return array        $out              Array of linked object infos to display on public interface
 * @see    saturne_get_objects_metadata() Get linkable objects for sheet for example (product, productlot, project, etc.)
 */
function get_linked_object_infos(CommonObject $linkedObject, array $linkableElements): array
{
    global $conf, $db, $hookmanager, $langs, $user;

    // Load Dolibarr libraries
    require_once DOL_DOCUMENT_ROOT . '/core/class/link.class.php';
    require_once DOL_DOCUMENT_ROOT . '/ecm/class/ecmfiles.class.php';

    // Initialize technical objects
    $link     = new Link($db);
    $ecmFiles = new EcmFiles($db);

    $permissionToRead = $user->hasRight('produit', 'lire');

    $linkableElement = $linkableElements[$linkedObject->element] ?? [];

    // Some elements don't share their name with their modulepart nor with their $conf key (product => produit / $conf->product, productlot => product_batch / $conf->productbatch)
    $elementMapping = [
        'product'    => ['modulePart' => 'produit', 'confKey' => 'product'],
        'productlot' => ['modulePart' => 'product_batch', 'confKey' => 'productbatch']
    ];

    $modulePart = $elementMapping[$linkedObject->element]['modulePart'] ?? $linkedObject->element;
    $confKey    = $elementMapping[$linkedObject->element]['confKey'] ?? $linkedObject->element;
    $uploadDir  = $conf->$confKey->multidir_output[$conf->entity] ?? '';

    $out['linkedObject']['images'] = dol_strlen($uploadDir) > 0 ? saturne_show_medias_linked($modulePart, $uploadDir . '/' . $linkedObject->ref . '/', 'small', 1, 0, 0, 0, 100, 100, 0, 0, 1,  $linkedObject->ref . '/', $linkedObject, 'photo', 0, 0,0, 1) : '';
    if ($linkedObject->element == 'productlot') {
        $linkedObject->element = 'product_lot';
    }

    // Only the shared files of the object: the instance may share thousands of them
    $ecmFiles->fetchAll('', '', 0, 0, "(t.share:isnot:null) AND (t.src_object_type:=:'" . $db->escape($linkedObject->element) . "') AND (t.src_object_id:=:" . ((int) $linkedObject->id) . ")");

    // Filter ecm files by filepath containing linked object element
    $filteredEcmFilesLine = [];
    if (is_array($ecmFiles->lines) && !empty($ecmFiles->lines)) {
        $filteredEcmFilesLine = array_filter($ecmFiles->lines, function ($ecmFilesLine) use ($linkedObject) {
            return $linkedObject->element == $ecmFilesLine->src_object_type && $linkedObject->id == $ecmFilesLine->src_object_id;
        });
    }

    if ($linkedObject->element == 'product_lot') {
        $linkedObject->element = 'productlot';
    }

    $out['linkedObject']['links'] = [];
    $out['linkedObject']['files'] = $filteredEcmFilesLine;
    $out['linkedObject']['title']      = $langs->transnoentities(!empty($linkableElement['langs']) ? $linkableElement['langs'] : dol_ucfirst($linkedObject->element));
    if (method_exists($linkedObject, 'getNomUrl')) {
        $out['linkedObject']['name_field'] = $linkedObject->getNomUrl(1, !$permissionToRead ? 'nolink' : '');
    } else {
        // Some linked objects (e.g. productbatch) don't implement getNomUrl(): fall back to picto + name
        $picto = !empty($linkableElement['picto']) ? img_picto('', $linkableElement['picto'], 'class="pictofixedwidth"') : '';
        $name  = !empty($linkedObject->ref) ? $linkedObject->ref : (!empty($linkedObject->label) ? $linkedObject->label : ($linkedObject->batch ?? ''));
        $out['linkedObject']['name_field'] = $picto . dol_escape_htmltag($name);
    }

    // Per-element label and description field mapping
    $elementFieldsMap = [
        'product'    => ['label' => 'label',  'description' => 'description'],
        'productlot' => ['label' => '',       'description' => 'note_public'],
        'user'       => ['label' => '',       'description' => 'job'],
        'thirdparty' => ['label' => '',       'description' => 'note_public'],
        'contact'    => ['label' => '',       'description' => 'poste'],
        'project'    => ['label' => 'title',  'description' => 'description'],
        'task'       => ['label' => 'label',  'description' => 'description'],
    ];

    $fields = $elementFieldsMap[$linkedObject->element] ?? ['label' => '', 'description' => ''];

    $out['linkedObject']['label']       = ($fields['label'] && !empty($linkedObject->{$fields['label']}))
        ? dol_escape_htmltag($linkedObject->{$fields['label']})
        : '';
    $out['linkedObject']['description'] = ($fields['description'] && !empty($linkedObject->{$fields['description']}))
        ? dol_escape_htmltag($linkedObject->{$fields['description']})
        : '';

    $link->fetchAll($out['linkedObject']['links'], $linkedObject->element, $linkedObject->id);

    foreach ($out['linkedObject']['links'] as $link) {
        $link->name_field = $out['linkedObject']['name_field'];
    }
    foreach ($out['linkedObject']['files'] as $file) {
        $file->name_field = $out['linkedObject']['name_field'];
    }

    $out['linkedObject']['qc_frequency'] = '';

    $qcFrequency = get_parent_linked_object_qc_frequency($linkedObject, $linkableElements);
    if ($qcFrequency > 0 && getDolGlobalInt('DIGIQUALI_SHOW_QC_FREQUENCY_PUBLIC_INTERFACE')) {
        $out['linkedObject']['qc_frequency'] = '<i class="objet-icon fas fa-history"></i>' . $qcFrequency;
    }

    $out['parentLinkedObject']['files']      = [];
    $out['parentLinkedObject']['links']      = [];
    $out['parentLinkedObject']['images']     = '';
    $out['parentLinkedObject']['title']      = '';
    $out['parentLinkedObject']['name_field'] = '';
    if (isset($linkableElement['fk_parent']) && getDolGlobalInt('DIGIQUALI_SHOW_PARENT_LINKED_OBJECT_ON_PUBLIC_INTERFACE')) {
        $linkedObjectParentData = [];
        foreach ($linkableElements as $value) {
            if (isset($value['post_name']) && $value['post_name'] === $linkableElement['fk_parent']) {
                $linkedObjectParentData = $value;
                break;
            }
        }

        if (!empty($linkedObjectParentData['class_path'])) {
            require_once dol_buildpath('/' . $linkedObjectParentData['class_path']);

            $parentLinkedObject = new $linkedObjectParentData['class_name']($db);

            $parentLinkedObject->fetch($linkedObject->{$linkableElement['fk_parent']});

            $parentModulePart = $elementMapping[$parentLinkedObject->element]['modulePart'] ?? $parentLinkedObject->element;
            $parentConfKey    = $elementMapping[$parentLinkedObject->element]['confKey'] ?? $parentLinkedObject->element;
            $parentUploadDir  = $conf->$parentConfKey->multidir_output[$conf->entity] ?? '';

            $out['parentLinkedObject']['images']     = dol_strlen($parentUploadDir) > 0 ? saturne_show_medias_linked($parentModulePart, $parentUploadDir . '/' . $parentLinkedObject->ref . '/', 'small', 1, 0, 0, 0, 100, 100, 0, 0, 1,  $parentLinkedObject->ref . '/', $parentLinkedObject, 'photo', 0, 0,0, 1) : '';
            $out['parentLinkedObject']['title']      = $langs->transnoentities($linkedObjectParentData['langs']);
            $out['parentLinkedObject']['name_field'] = $permissionToRead ? $parentLinkedObject->getNomUrl(1, '', 0, -1, 1) : img_picto('', $linkedObjectParentData['picto'], 'class="pictofixedwidth"') . $parentLinkedObject->{$linkedObjectParentData['name_field']};

            // Only the shared files of the parent object: the instance may share thousands of them
            $ecmFiles->fetchAll('', '', 0, 0, "(t.share:isnot:null) AND (t.src_object_type:=:'" . $db->escape($parentLinkedObject->element) . "') AND (t.src_object_id:=:" . ((int) $parentLinkedObject->id) . ")");

            $filteredEcmFilesLine = [];
            if (is_array($ecmFiles->lines) && !empty($ecmFiles->lines)) {
                $filteredEcmFilesLine = array_filter($ecmFiles->lines, function ($ecmFilesLine) use ($parentLinkedObject) {
                    return $parentLinkedObject->element == $ecmFilesLine->src_object_type && $parentLinkedObject->id == $ecmFilesLine->src_object_id;
                });
            }
            $out['parentLinkedObject']['files'] = $filteredEcmFilesLine;
            $link->fetchAll($out['parentLinkedObject']['links'], $parentLinkedObject->element, $parentLinkedObject->id);
            foreach ($out['parentLinkedObject']['links'] as $link) {
                $link->name_field = $out['parentLinkedObject']['name_field'];
            }
            foreach ($out['parentLinkedObject']['files'] as $file) {
                $file->name_field = $out['parentLinkedObject']['name_field'];
            }
        }
    }

    $out['images'] = $out['linkedObject']['images'];
    if (!empty($out['parentLinkedObject']['images']) && strpos($out['parentLinkedObject']['images'], 'nophoto') === false) {
        $out['images'] = $out['parentLinkedObject']['images'];
    }

    $out['files']  = array_merge($out['linkedObject']['files'], $out['parentLinkedObject']['files']);
    $out['links']  = array_merge($out['linkedObject']['links'], $out['parentLinkedObject']['links']);

    // Let other modules append the shared files and links of their own objects bound to the linked object
    $parameters = ['linkableElements' => $linkableElements, 'linkedObjectInfoArray' => $out];
    $resHook    = $hookmanager->executeHooks('digiqualiLinkedObjectDocumentation', $parameters, $linkedObject);
    if ($resHook >= 0) {
        $out['files'] = array_merge($out['files'], $hookmanager->resArray['files'] ?? []);
        $out['links'] = array_merge($out['links'], $hookmanager->resArray['links'] ?? []);
    }

    return $out;
}

/**
 * Get control infos
 *
 * Returns data only, the public templates render it: the status of the linked object, drawn from its locked
 * controls by digiquali_get_object_control_status(), and the list of its locked controls, only the mandatory ones
 * once it has some. With DIGIQUALI_SHOW_PENDING_CONTROLS_ON_PUBLIC_HISTORY, the list also shows the validated
 * controls waiting to be locked, without a verdict: they change neither the status nor the next control date.
 *
 * @param  CommonObject $linkedObject Linked object (product, productlot, project, etc.)
 * @return array        $out          ['status' => [...], 'control' => [id => [...]]]
 * @throws Exception
 */
function get_control_infos(CommonObject $linkedObject): array
{
    global $conf, $db, $langs, $user;

    $permissionToReadControl  = $user->hasRight('digiquali', 'control', 'read');
    $permissionToWriteControl = $user->hasRight('digiquali', 'control', 'write');

    // Every key read by the public templates is defined, whatever the linked object holds
    $out = [
        'status'  => [
            'key'                => 'none',
            'last_control'       => [],
            'next_control_date'  => 0,
            'next_control_days'  => null,
            'next_control_color' => '',
            'create_url'         => '',
            // Controls under way (draft or validated, not locked yet): the page then says none was locked, instead of
            // none was carried out
            'unlocked_controls'  => 0
        ],
        'control' => []
    ];

    $linkedControls = $linkedObject->linkedObjects['digiquali_control'] ?? [];

    $out['status']['unlocked_controls'] = count(array_filter($linkedControls, function ($control) {
        return in_array((int) $control->status, [Control::STATUS_DRAFT, Control::STATUS_VALIDATED], true);
    }));

    // Only a locked control carries a verdict
    $controls = array_filter($linkedControls, function ($control) {
        return $control->status == Control::STATUS_LOCKED && !empty($control->control_date);
    });

    // Most recent first
    usort($controls, function ($a, $b) {
        return $b->control_date - $a->control_date;
    });

    // The next control starts from the last one, whatever its nature
    $lastControl = reset($controls);

    // The status comes from the mandatory controls when the object has some, else from its last control
    $controlStatus = digiquali_get_object_control_status($controls);
    $statusKeys    = $controlStatus['keys'];

    // Once the object has mandatory controls, the public page shows only them: an informative control (a quarterly
    // check) neither changes the status nor appears in the list
    if ($controlStatus['mandatory']) {
        $controls = array_filter($controls, function ($control) {
            return !empty($control->mandatory);
        });
    }

    // The project names the customer or the site: only a user allowed to read projects sees it
    $permissionToReadProject = $user->hasRight('projet', 'lire');

    $controllers    = [];
    $getControlCard = function ($control) use ($conf, $db, $langs, $permissionToReadControl, $permissionToReadProject, $statusKeys, &$controllers): array {
        $sheet = $control->getSheet() ?? new Sheet($db);

        // No link on the thumbnail: it would open the photo editor, and the whole card is already a link
        $image = saturne_show_medias_linked('digiquali', $conf->digiquali->multidir_output[$conf->entity] . '/' . $control->element . '/'. $control->ref . '/photos/', 'small', '', 0, 0, 0, 100, 100, 1, 0, 1, $control->element . '/'. $control->ref . '/photos/', $control, 'photo', 0, 0,0, 1);

        if ($control->fk_user_controller > 0 && !isset($controllers[$control->fk_user_controller])) {
            $controller = new User($db);
            $controller->fetch($control->fk_user_controller);
            $controllers[$control->fk_user_controller] = $controller->getFullName($langs);
        }

        $project = '';
        if ($permissionToReadProject && $control->projectid > 0) {
            $control->fk_project = $control->projectid;
            $control->fetch_project();
            $project = $control->project->ref . ' - ' . $control->project->title;
        }

        return [
            'ref'               => $control->ref,
            'url'               => $permissionToReadControl ? dol_buildpath('/digiquali/view/control/control_card.php', 1) . '?id=' . $control->id : '',
            'control_date'      => $control->control_date,
            'next_control_date' => $control->next_control_date ?: 0,
            'sheet'             => $sheet->label ?: $sheet->ref,
            'mandatory'         => (int) $control->mandatory,
            'period'            => $sheet->getControlPeriodLabel(),
            'controller'        => $controllers[$control->fk_user_controller] ?? '',
            'project'           => $project,
            'note'              => dol_trunc(trim(dol_string_nohtmltag((string) $control->note_public, 1)), 160),
            'verdict'           => $control->verdict == 1 ? 'ok' : 'ko',
            // The last control of a sheet whose next control date is reached is no longer OK: a later one is due
            'status'            => $statusKeys[$control->id] ?? ($control->verdict == 1 ? 'ok' : 'ko'),
            'image'             => strpos($image, 'nophoto') === false ? $image : ''
        ];
    };

    // On option, the validated controls waiting to be locked come first, the most recent ones: no verdict yet, so no
    // status and no next control date. Like the locked ones, only the mandatory ones once the object has some
    if (getDolGlobalInt('DIGIQUALI_SHOW_PENDING_CONTROLS_ON_PUBLIC_HISTORY')) {
        $pendingControls = array_filter($linkedControls, function ($control) use ($controlStatus) {
            return $control->status == Control::STATUS_VALIDATED && (!$controlStatus['mandatory'] || !empty($control->mandatory));
        });
        // A control created before the control date was set at creation has only its creation date
        $pendingDate = function ($control): int {
            return (int) ($control->control_date ?: $control->date_creation);
        };
        usort($pendingControls, function ($a, $b) use ($pendingDate) {
            return $pendingDate($b) - $pendingDate($a);
        });
        foreach ($pendingControls as $control) {
            $out['control'][$control->id] = array_merge($getControlCard($control), ['control_date' => $pendingDate($control), 'verdict' => '', 'status' => 'pending', 'next_control_date' => 0]);
        }
    }

    foreach ($controls as $control) {
        $out['control'][$control->id] = $getControlCard($control);

        if (getDolGlobalInt('DIGIQUALI_SHOW_LAST_CONTROL_FIRST_ON_PUBLIC_HISTORY')) {
            break;
        }
    }

    $statusControl = $controlStatus['control'];
    if ($statusControl !== null) {
        $out['status']['key']          = $controlStatus['key'];
        $out['status']['last_control'] = $out['control'][$statusControl->id] ?? $getControlCard($statusControl);

        // The next date of a sheet no longer used is no longer a deadline
        $statusSheet = $statusControl->getSheet();
        if (!empty($statusControl->next_control_date) && ($statusSheet === null || $statusSheet->status != Sheet::STATUS_ARCHIVED)) {
            $out['status']['next_control_date']  = $statusControl->next_control_date;
            $out['status']['next_control_days']  = $statusControl->getNextControlDelay();
            $out['status']['next_control_color'] = $statusControl->getNextControlDateColor();
        }
    }

    // The control is created in the PWA, without going through the back office
    if (getDolGlobalInt('DIGIQUALI_SHOW_ADD_CONTROL_BUTTON_ON_PUBLIC_INTERFACE') && $permissionToWriteControl) {
        $createParameters = ['fromtype' => $linkedObject->element, 'fromid' => $linkedObject->id];
        // The next control starts from the last one: same sheet, project and tags
        if (!empty($lastControl)) {
            $createParameters['fk_sheet']  = $lastControl->fk_sheet;
            $createParameters['projectid'] = $lastControl->projectid > 0 ? $lastControl->projectid : '';
            if (isModEnabled('categorie')) {
                require_once DOL_DOCUMENT_ROOT . '/categories/class/categorie.class.php';
                $category   = new Categorie($db);
                $categories = $category->containing($lastControl->id, $lastControl->element);
                if (is_array($categories) && !empty($categories)) {
                    $createParameters['categories'] = implode(',', array_column($categories, 'id'));
                }
            }
        }
        $out['status']['create_url'] = dol_buildpath('/digiquali/view/frontend/pwa_control_create.php', 1) . '?' . http_build_query(array_filter($createParameters));
    }

    return $out;
}

/**
 * Get the status of a controlled object, drawn from its controls.
 *
 * Only a locked control carries a verdict. A mandatory control is the one that decides : once the object has one,
 * the status comes from the last mandatory control of each sheet, and the informative controls (a quarterly check) no
 * longer change it. Without any, the last control decides : an informative control redone since is no longer due. A
 * control of an archived sheet, no longer used, decides only when the object has no other control, and it is then
 * never overdue.
 *
 * @param  CommonObject[] $controls Controls of the object, in any order and any status
 * @return array                   ['key' => none, ok, ko or overdue, 'control' => the control the status comes from
 *                                  or null, 'controls' => the controls deciding the status, the worst first,
 *                                  'keys' => the status of each deciding control, by control id, 'mandatory' => whether
 *                                  the status comes from mandatory controls]
 * @throws Exception
 */
function digiquali_get_object_control_status(array $controls): array
{
    require_once __DIR__ . '/../class/control.class.php';
    require_once __DIR__ . '/../class/sheet.class.php';

    $out = ['key' => 'none', 'control' => null, 'controls' => [], 'keys' => [], 'mandatory' => false];

    $controls = array_filter($controls, function ($control) {
        return $control instanceof Control && $control->status == Control::STATUS_LOCKED;
    });
    if (empty($controls)) {
        return $out;
    }

    // Most recent first
    $getDate = function (Control $control): int {
        return $control->getControlDateTimestamp() ?: (int) $control->date_creation;
    };
    usort($controls, function (Control $a, Control $b) use ($getDate): int {
        return [$getDate($b), $b->id] <=> [$getDate($a), $a->id];
    });

    $currentControls   = [];
    $archivedControls  = [];
    $mandatoryControls = [];
    foreach ($controls as $control) {
        $sheet = $control->getSheet();
        if ($sheet !== null && $sheet->status == Sheet::STATUS_ARCHIVED) {
            $archivedControls[] = $control;
            continue;
        }

        $currentControls[] = $control;
        if (!empty($control->mandatory) && !isset($mandatoryControls[$control->fk_sheet])) {
            $mandatoryControls[$control->fk_sheet] = $control;
        }
    }

    if (!empty($mandatoryControls)) {
        $decidingControls = array_values($mandatoryControls);
    } elseif (!empty($currentControls)) {
        $decidingControls = [reset($currentControls)];
    } else {
        $decidingControls = [reset($archivedControls)];
    }

    // The worst status first, then the nearest next control date : the deadline to meet first
    $keys = [];
    foreach ($decidingControls as $control) {
        $keys[$control->id] = digiquali_get_control_status_key($control);
    }
    $ranks = ['ko' => 0, 'overdue' => 1, 'ok' => 2];
    usort($decidingControls, function (Control $a, Control $b) use ($keys, $ranks): int {
        $nextA = !empty($a->next_control_date) ? (int) $a->next_control_date : PHP_INT_MAX;
        $nextB = !empty($b->next_control_date) ? (int) $b->next_control_date : PHP_INT_MAX;

        return [$ranks[$keys[$a->id]], $nextA] <=> [$ranks[$keys[$b->id]], $nextB];
    });

    $out['controls']  = $decidingControls;
    $out['control']   = reset($decidingControls);
    $out['key']       = $keys[$out['control']->id];
    $out['keys']      = $keys;
    $out['mandatory'] = !empty($mandatoryControls);

    return $out;
}

/**
 * Get the status a locked control gives to the object it controls.
 *
 * An OK verdict no longer holds once the next control date is reached (same threshold as getNextControlDateColor()),
 * unless the sheet is archived : the periodicity of a sheet no longer used no longer applies.
 *
 * @param  Control $control Locked control
 * @return string           ok, ko or overdue
 * @throws Exception
 */
function digiquali_get_control_status_key(Control $control): string
{
    if ($control->verdict != 1) {
        return 'ko';
    }

    $sheet = $control->getSheet();
    if (!empty($control->next_control_date) && ($sheet === null || $sheet->status != Sheet::STATUS_ARCHIVED)) {
        $nextControlDays = $control->getNextControlDelay();
        if ($nextControlDays !== null && $nextControlDays <= 0) {
            return 'overdue';
        }
    }

    return 'ok';
}

/**
 * Get the deadline of a next control date, as the public page and the lock confirmation show it.
 *
 * @param  int|null $days Days left before the next control date, negative once past (Control::getNextControlDelay())
 * @return string         Translated deadline, empty when there is no next control date
 */
function digiquali_get_next_control_deadline_label(?int $days): string
{
    global $langs;

    if ($days === null) {
        return '';
    }

    if ($days < -1) {
        return $langs->transnoentities('NextControlOverdueSince', abs($days));
    }
    if ($days == -1) {
        return $langs->transnoentities('NextControlOverdueOneDay');
    }
    if ($days == 0) {
        return $langs->transnoentities('NextControlToday');
    }
    if ($days == 1) {
        return $langs->transnoentities('NextControlTomorrow');
    }

    return $langs->transnoentities('NextControlInDays', $days);
}

/**
 * Get the objects of a type a control can be linked to, as the options of a select
 *
 * A lot is named after its product, and after its vehicle when DoliCar knows it, so that it can be found by any of them.
 *
 * @param  string $objectType     Object type, key of saturne_get_objects_metadata()
 * @param  array  $objectMetadata Metadata of this object type
 * @param  array  $objectFilter   Filter passed to saturne_fetch_all_object_type()
 * @return array  $objectArray    Object names, by object id
 * @throws Exception
 */
function digiquali_get_controllable_object_options(string $objectType, array $objectMetadata, array $objectFilter = []): array
{
    global $db;

    $objectArray = [];
    $objectList  = saturne_fetch_all_object_type($objectMetadata['class_name'], '', '', 0, 0, $objectFilter);
    if (!is_array($objectList) || empty($objectList)) {
        return $objectArray;
    }

    require_once DOL_DOCUMENT_ROOT . '/product/class/product.class.php';
    if ($objectType == 'productlot' && isModEnabled('dolicar')) {
        require_once dol_buildpath('/dolicar/class/registrationcertificatefr.class.php');
    }

    $product = new Product($db);
    foreach ($objectList as $objectSingle) {
        $objectName = '';
        $nameField  = $objectMetadata['name_field'];
        if (strstr($nameField, ',')) {
            foreach (explode(', ', $nameField) as $subnameField) {
                $objectName .= $objectSingle->$subnameField . ' ';
            }
        } elseif ($objectType == 'productlot') {
            $product->fetch($objectSingle->fk_product);
            $objectName = $objectSingle->$nameField . ' - ' . $product->ref;
            if (isModEnabled('dolicar')) {
                $registrationCertificate      = new RegistrationCertificateFr($db);
                $registrationCertificatesList = $registrationCertificate->fetchAll('', '', 0, 0, ['customsql' => 'fk_lot = ' . ((int) $objectSingle->id)]);
                if (is_array($registrationCertificatesList) && !empty($registrationCertificatesList)) {
                    $registrationCertificate = reset($registrationCertificatesList);
                    $parts = [];
                    if (!empty($registrationCertificate->a_registration_number)) {
                        $parts[] = $registrationCertificate->a_registration_number;
                    }
                    if (!empty($registrationCertificate->e_vehicle_serial_number)) {
                        $parts[] = $registrationCertificate->e_vehicle_serial_number;
                    }
                    $parts[]    = $product->ref;
                    $objectName = implode(' - ', $parts);
                }
            }
        } else {
            $objectName = $objectSingle->$nameField;
        }
        $objectArray[$objectSingle->id] = $objectName;
    }

    return $objectArray;
}

/**
 * Get parent linked object qc frequency
 *
 * @param  CommonObject $linkedObject    Linked object (product, productlot, project, etc.)
 * @param  array        $objectsMetadata Array of objects with metadata  (product, productlot, project, etc.)
 * @return int          $qcFrequency     QC frequency
 * @throws Exception
 */
function get_parent_linked_object_qc_frequency(CommonObject $linkedObject, array $objectsMetadata): int
{
    // Load Objects metadata
    if (empty($objectsMetadata)) {
        $objectsMetadata = saturne_get_objects_metadata();
    }

    $qcFrequency = 0;

    // $linkedObject->element holds the link name, the metadata is keyed by object type : they differ
    // for thirdparty/societe, contact/socpeople and task/project_task, hence this lookup.
    $objectMetadata = [];
    foreach ($objectsMetadata as $objectsMetadataEntry) {
        if (($objectsMetadataEntry['link_name'] ?? '') === $linkedObject->element) {
            $objectMetadata = $objectsMetadataEntry;
            break;
        }
    }

    if (isset($objectMetadata['fk_parent'])) {
        $parentLinkedObject = null;
        foreach ($objectsMetadata as $objectMetadata) {
            if (isset($objectMetadata['post_name']) && $objectMetadata['post_name'] === $objectMetadata['fk_parent']) {
                $parentLinkedObject = $objectMetadata['object'];
                break;
            }
        }

        if ($parentLinkedObject != null) {
            $parentLinkedObject->fetch($linkedObject->{$objectMetadata['fk_parent']});
            if (empty($linkedObject->array_options['options_qc_frequency']) && !empty($parentLinkedObject->array_options['options_qc_frequency'])) {
                $qcFrequency = $parentLinkedObject->array_options['options_qc_frequency'];
                //. ' ' . $langs->transnoentities('Days') . ' (' . $langs->transnoentities('Inherited') . ')';
            }
        }
    }

    return $qcFrequency;
}

/**
 * Get task infos
 *
 * @param  Task  $task Task object
 * @return array $out  Array of task infos to display
 * @throws Exception
 */
function get_task_infos(Task $task): array
{
    global $conf, $db, $langs;

    $out = [];

    $out['task']['ref']   = $task->getNomUrl(1, 'withproject');
    $out['task']['label'] = $task->label;

    $userTmp = new User($db);
    $userTmp->fetch($task->fk_user_creat);
    $out['task']['author'] = $userTmp->getNomUrl(1);

    $out['task']['assigned']         = [];
    $out['task']['assigned_user_id'] = 0;
    $assignedContacts = $task->liste_contact(-1, 'internal', 0, 'TASKEXECUTIVE');
    if (is_array($assignedContacts)) {
        foreach ($assignedContacts as $assignedContact) {
            $userTmp->fetch($assignedContact['id']);
            $out['task']['assigned'][] = $userTmp->getNomUrl(1);
            if (empty($out['task']['assigned_user_id'])) {
                $out['task']['assigned_user_id'] = $assignedContact['id'];
            }
        }
    }

    if (empty($task->date_start) && empty($task->date_end)) {
        $out['task']['date'] = dol_print_date($task->date_c, 'dayhour');
    } else {
        $out['task']['date']  = !empty($task->date_start) ? dol_print_date($task->date_start, 'dayhour') : '?';
        $out['task']['date'] .= ' - ' . (!empty($task->date_end) ? dol_print_date($task->date_end, 'dayhour') : '?');
    }

    $out['task']['time'] = 'N/A';
    $task->getSummaryOfTimeSpent();
    if ($task->timespent_total_duration > 0 && $task->planned_workload > 0) {
        $out['task']['time'] = convertSecondToTime($task->timespent_total_duration) . ' / ' . convertSecondToTime($task->planned_workload);
    }

    // Always defined, so that consumers can iterate without checking the key on a task with no time spent
    $out['task']['timespent'] = [];

    $task->fetchTimeSpentOnTask();
    if (is_array($task->lines) && !empty($task->lines)) {
        foreach ($task->lines as $timespent) {
            $out['task']['timespent'][$timespent->timespent_line_id]['id'] = $timespent->timespent_line_id;

            $userTmp->fetch($timespent->timespent_line_fk_user);
            $out['task']['timespent'][$timespent->timespent_line_id]['author'] = $userTmp->getNomUrl(1);

            if (!empty($timespent->timespent_line_datehour)) {
                $out['task']['timespent'][$timespent->timespent_line_id]['date'] = dol_print_date($timespent->timespent_line_datehour, 'dayhour');
            }
            if (!empty($timespent->timespent_line_note)) {
                $out['task']['timespent'][$timespent->timespent_line_id]['comment'] = $timespent->timespent_line_note;
            }
            if (!empty($timespent->timespent_line_duration)) {
                $out['task']['timespent'][$timespent->timespent_line_id]['duration'] = convertSecondToTime($timespent->timespent_line_duration);
            }
        }
    }

    $out['task']['timespentSingle']['id']       = $task->timespent_id;
    $out['task']['timespentSingle']['date']     = dol_print_date($task->timespent_datehour, '%Y-%m-%dT%H:%M');
    $out['task']['timespentSingle']['comment']  = $task->timespent_note;
    $out['task']['timespentSingle']['duration'] = $task->timespent_duration / 60;

    $out['task']['progress'] = $task->progress;
    $out['task']['budget']   = price($task->budget_amount, 0, $langs, 1, 0, 0, $conf->currency);

    return $out;
}

/**
 * Prepare array of tabs for ControlLine
 *
 * @param	ControlLine	$object					ControlLine
 * @return 	array<array{string,string,string}>	Array of tabs
 */
function controldetPrepareHead($object)
{
	global $db, $langs, $conf;

	$langs->load("digiquali@digiquali");

	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath("/digiquali/view/controldet/controldet_card.php", 1).'?id='.$object->id;
	$head[$h][1] = $langs->trans("Controldet");
	$head[$h][2] = 'card';
	$h++;

	complete_head_from_modules($conf, $langs, $object, $head, $h, 'test@test');

	complete_head_from_modules($conf, $langs, $object, $head, $h, 'test@test', 'remove');

	return $head;
}

/**
 * Get the lots/serials of a product along with the stock holding them.
 *
 * The controls tab of a product lists the controls linked to the product itself. Lots and serials are
 * distinct objects, so the controls really carried out on the units held in stock never show up there.
 * The second list of that tab is restricted to those lots and shows in which warehouse each of them
 * stands : both needs are served by this map, which the page caches for the list hooks to reuse.
 *
 * @param  int   $productId Id of the parent product
 * @return array            Lot id => ['lot' => ProductLot, 'warehouses' => Entrepot[], 'qty' => float], ordered by batch
 * @throws Exception
 */
function digiquali_get_product_lot_stock(int $productId): array
{
    global $db;

    if ($productId <= 0 || !isModEnabled('productbatch')) {
        return [];
    }

    // Load Dolibarr libraries
    require_once DOL_DOCUMENT_ROOT . '/product/stock/class/entrepot.class.php';
    require_once DOL_DOCUMENT_ROOT . '/product/stock/class/productlot.class.php';

    // Lots/serials of the product
    $lots = [];
    $sql  = 'SELECT pl.* FROM ' . $db->prefix() . 'product_lot AS pl';
    $sql .= ' WHERE pl.fk_product = ' . $productId;
    $sql .= ' AND pl.entity IN (' . getEntity('productlot') . ')';
    $sql .= ' ORDER BY pl.batch';

    $resql = $db->query($sql);
    if (!$resql) {
        dol_syslog('digiquali_get_product_lot_stock ' . $db->lasterror(), LOG_ERR);
        return [];
    }
    while ($obj = $db->fetch_object($resql)) {
        $productLot = new ProductLot($db);
        $productLot->setVarsFromFetchObj($obj);
        $lots[(int) $obj->rowid] = ['lot' => $productLot, 'warehouses' => [], 'qty' => 0];
    }
    $db->free($resql);

    if (empty($lots)) {
        return [];
    }

    $lotIdsByBatch = [];
    foreach ($lots as $lotId => $lotData) {
        $lotIdsByBatch[(string) $lotData['lot']->batch] = $lotId;
    }

    // Warehouses holding each lot. The stock rows carry the batch value, not the lot id, hence the
    // lookup on the batch built above
    $sql  = 'SELECT ps.fk_entrepot AS warehouse_id, pb.batch, SUM(pb.qty) AS qty';
    $sql .= ' FROM ' . $db->prefix() . 'product_batch AS pb';
    $sql .= ' INNER JOIN ' . $db->prefix() . 'product_stock AS ps ON (ps.rowid = pb.fk_product_stock)';
    $sql .= ' INNER JOIN ' . $db->prefix() . 'entrepot AS e ON (e.rowid = ps.fk_entrepot)';
    $sql .= ' WHERE ps.fk_product = ' . $productId;
    $sql .= ' AND e.entity IN (' . getEntity('stock') . ')';
    $sql .= ' GROUP BY ps.fk_entrepot, pb.batch, e.ref';
    $sql .= ' HAVING SUM(pb.qty) <> 0';
    $sql .= ' ORDER BY e.ref, pb.batch';

    $resql = $db->query($sql);
    if ($resql) {
        $warehouses = [];
        while ($obj = $db->fetch_object($resql)) {
            $lotId = $lotIdsByBatch[(string) $obj->batch] ?? 0;
            if (empty($lotId)) {
                // A batch held in stock without its lot record is not an object a control can point at
                continue;
            }

            $warehouseId = (int) $obj->warehouse_id;
            if (!isset($warehouses[$warehouseId])) {
                $warehouse                = new Entrepot($db);
                $warehouses[$warehouseId] = ($warehouse->fetch($warehouseId) > 0 ? $warehouse : null);
            }
            if (!is_object($warehouses[$warehouseId])) {
                continue;
            }

            $lots[$lotId]['warehouses'][$warehouseId] = $warehouses[$warehouseId];
            $lots[$lotId]['qty']                     += (float) $obj->qty;
        }
        $db->free($resql);
    } else {
        dol_syslog('digiquali_get_product_lot_stock ' . $db->lasterror(), LOG_ERR);
    }

    return $lots;
}

/**
 * Can the corrective actions of a control still be managed?
 *
 * Adding, editing or deleting an action changes the content of the control, so it follows the state of
 * that control like every other modification of the answers screen does. A locked control is the one
 * case teams may want to reopen : corrective actions are often followed up long after the control itself
 * has been closed, hence the setting. An archived control stays read-only whatever the setting says.
 *
 * @param  Control $control Control the action plan belongs to
 * @return bool             True if the corrective actions of the control can be added, edited or deleted
 */
function digiquali_can_manage_control_actions(Control $control): bool
{
    if ($control->isModifiable()) {
        return true;
    }

    return (int) $control->status === Control::STATUS_LOCKED && getDolGlobalInt('DIGIQUALI_CONTROL_MANAGE_ACTIONS_ON_LOCKED_CONTROL') > 0;
}

/**
 * Get the action plan of a control : the tasks carried by the answers of its questions.
 *
 * An action is a project task linked to a control line, the line being the answer given to one question
 * of the control. The link lives in llx_element_element and can have been written in either direction,
 * hence the union. Everything the action plan displays about an action is gathered here : the question
 * it answers, the answer given to that question, and the users it is assigned to.
 *
 * @param  Control $control Control the action plan belongs to
 * @return array            List of ['task' => SaturneTask, 'line' => ControlLine, 'question' => Question|null, 'answer' => Answer|null, 'assignees' => User[]]
 * @throws Exception
 */
function digiquali_get_control_actions(Control $control): array
{
    global $db;

    if (empty($control->id)) {
        return [];
    }

    // Load Dolibarr libraries
    require_once DOL_DOCUMENT_ROOT . '/user/class/user.class.php';

    // Load Saturne libraries
    dol_include_once('/saturne/class/task/saturnetask.class.php');

    // Load DigiQuali libraries
    require_once __DIR__ . '/../class/answer.class.php';
    require_once __DIR__ . '/../class/question.class.php';

    $controlLine = new ControlLine($db);
    $lines       = $controlLine->fetchAll('', '', 0, 0, ['customsql' => 't.fk_control = ' . $control->id . ' AND t.status > 0']);
    if (!is_array($lines) || empty($lines)) {
        return [];
    }

    // Tasks linked to those lines. The link is written from the task or from the line depending on the
    // code path that created it, so both directions are read
    $lineIds = implode(',', array_map('intval', array_keys($lines)));
    $sql     = 'SELECT fk_target AS line_id, fk_source AS task_id FROM ' . $db->prefix() . 'element_element';
    $sql    .= " WHERE sourcetype = 'project_task' AND targettype = 'controldet' AND fk_target IN (" . $lineIds . ')';
    $sql    .= ' UNION ';
    $sql    .= 'SELECT fk_source AS line_id, fk_target AS task_id FROM ' . $db->prefix() . 'element_element';
    $sql    .= " WHERE sourcetype = 'controldet' AND targettype = 'project_task' AND fk_source IN (" . $lineIds . ')';

    $resql = $db->query($sql);
    if (!$resql) {
        dol_syslog('digiquali_get_control_actions ' . $db->lasterror(), LOG_ERR);
        return [];
    }
    $taskIdsByLine = [];
    while ($obj = $db->fetch_object($resql)) {
        $taskIdsByLine[(int) $obj->line_id][] = (int) $obj->task_id;
    }
    $db->free($resql);

    if (empty($taskIdsByLine)) {
        return [];
    }

    $questions = [];
    $answers   = [];
    $users     = [];
    $actions   = [];

    foreach ($taskIdsByLine as $lineId => $taskIds) {
        $line = $lines[$lineId] ?? null;
        if (empty($line)) {
            continue;
        }

        // Question of the line, and the answer given to it. The line holds the positions of the chosen
        // answers, not their ids, which is how the whole module reads an answer back
        $questionId = (int) $line->fk_question;
        if (!isset($questions[$questionId])) {
            $question              = new Question($db);
            $questions[$questionId] = ($question->fetch($questionId) > 0 ? $question : null);

            $answerObject        = new Answer($db);
            $questionAnswers     = $answerObject->fetchAll('', 'position', 0, 0, ['customsql' => 't.fk_question = ' . $questionId]);
            $answers[$questionId] = is_array($questionAnswers) ? $questionAnswers : [];
        }

        $givenAnswer = null;
        if (!empty($line->answer) && $line->answer !== '0') {
            $positions = array_map('trim', explode(',', (string) $line->answer));
            foreach ($answers[$questionId] as $questionAnswer) {
                if (in_array((string) $questionAnswer->position, $positions, true)) {
                    $givenAnswer = $questionAnswer;
                    break;
                }
            }
        }

        foreach ($taskIds as $taskId) {
            $task = new SaturneTask($db);
            if ($task->fetch($taskId) <= 0) {
                continue;
            }

            $assignees = [];
            foreach ($task->getListContactId('internal') as $contactId) {
                if (!isset($users[$contactId])) {
                    $assignee          = new User($db);
                    $users[$contactId] = ($assignee->fetch($contactId) > 0 ? $assignee : null);
                }
                if (is_object($users[$contactId])) {
                    $assignees[$contactId] = $users[$contactId];
                }
            }

            $actions[$taskId] = [
                'task'      => $task,
                'line'      => $line,
                'question'  => $questions[$questionId],
                'answer'    => $givenAnswer,
                'assignees' => $assignees
            ];
        }
    }

    return $actions;
}

/**
 * Tell where an action of a control action plan stands.
 *
 * Dolibarr tasks carry a progress and a deadline but no state of their own, so the three states the
 * action plan speaks of are read from those : a fully progressed action is done, an action past its
 * deadline is late, anything else is running.
 *
 * @param  Task   $task Action to qualify
 * @return string       'done', 'late' or 'ongoing'
 */
function digiquali_get_control_action_status(Task $task): string
{
    if ((float) $task->progress >= 100) {
        return 'done';
    }
    if (!empty($task->date_end) && $task->date_end < dol_now()) {
        return 'late';
    }

    return 'ongoing';
}

/**
 * Count the actions of a control action plan by state, and how far it has gone.
 *
 * @param  array $actions Actions as returned by digiquali_get_control_actions()
 * @return array          ['total' => int, 'done' => int, 'ongoing' => int, 'late' => int, 'progress' => int]
 */
function digiquali_get_control_action_stats(array $actions): array
{
    $stats = ['total' => count($actions), 'done' => 0, 'ongoing' => 0, 'late' => 0, 'progress' => 0];

    foreach ($actions as $action) {
        $stats[digiquali_get_control_action_status($action['task'])]++;
    }

    if ($stats['total'] > 0) {
        $stats['progress'] = (int) round($stats['done'] * 100 / $stats['total']);
    }

    return $stats;
}

/**
 * Count the actions of the action plan of a control.
 *
 * The tab badge only needs how many there are : this counts them in one query instead of building
 * every action the way digiquali_get_control_actions() does.
 *
 * @param  int $controlId Id of the control
 * @return int            Number of actions carried by the answers of the control
 */
function digiquali_count_control_actions(int $controlId): int
{
    global $db;

    if ($controlId <= 0) {
        return 0;
    }

    $lines  = '(SELECT rowid FROM ' . $db->prefix() . 'digiquali_controldet WHERE fk_control = ' . $controlId . ' AND status > 0)';
    $sql    = 'SELECT COUNT(*) AS nb FROM (';
    $sql   .= "SELECT fk_source AS task_id FROM " . $db->prefix() . "element_element WHERE sourcetype = 'project_task' AND targettype = 'controldet' AND fk_target IN " . $lines;
    $sql   .= ' UNION ';
    $sql   .= "SELECT fk_target AS task_id FROM " . $db->prefix() . "element_element WHERE sourcetype = 'controldet' AND targettype = 'project_task' AND fk_source IN " . $lines;
    $sql   .= ') AS controlactions';

    $resql = $db->query($sql);
    if (!$resql) {
        dol_syslog('digiquali_count_control_actions ' . $db->lasterror(), LOG_ERR);
        return 0;
    }
    $obj = $db->fetch_object($resql);
    $db->free($resql);

    return (int) ($obj->nb ?? 0);
}

/**
 * Ids of the tasks that make up the action plan of a control.
 *
 * The public answer interface has no logged in user to check rights against : what it is allowed to
 * touch is what the control behind the track_id carries. This lists it in one query, without building
 * every action the way digiquali_get_control_actions() does.
 *
 * @param  int   $controlId Id of the control
 * @return int[]            Ids of the tasks carried by the answers of the control
 */
function digiquali_get_control_action_task_ids(int $controlId): array
{
    global $db;

    if ($controlId <= 0) {
        return [];
    }

    $lines  = '(SELECT rowid FROM ' . $db->prefix() . 'digiquali_controldet WHERE fk_control = ' . $controlId . ' AND status > 0)';
    $sql    = "SELECT fk_source AS task_id FROM " . $db->prefix() . "element_element WHERE sourcetype = 'project_task' AND targettype = 'controldet' AND fk_target IN " . $lines;
    $sql   .= ' UNION ';
    $sql   .= "SELECT fk_target AS task_id FROM " . $db->prefix() . "element_element WHERE sourcetype = 'controldet' AND targettype = 'project_task' AND fk_source IN " . $lines;

    $resql = $db->query($sql);
    if (!$resql) {
        dol_syslog('digiquali_get_control_action_task_ids ' . $db->lasterror(), LOG_ERR);
        return [];
    }

    $taskIds = [];
    while ($obj = $db->fetch_object($resql)) {
        $taskIds[] = (int) $obj->task_id;
    }
    $db->free($resql);

    return $taskIds;
}

/**
 * Keep the actions of a control action plan matching the filters of the page.
 *
 * An action is spread over a task, the control line it answers and the answer given to that line, so
 * no single query holds every criteria : the plan is filtered once built.
 *
 * @param  array $actions Actions as returned by digiquali_get_control_actions()
 * @param  array $filters ['question' => int, 'status' => string, 'verdict' => string, 'assignee' => int, 'text' => string], empty values matching everything
 * @return array          The actions the filters keep
 */
function digiquali_filter_control_actions(array $actions, array $filters): array
{
    $questionId = (int) ($filters['question'] ?? 0);
    $status     = (string) ($filters['status'] ?? '');
    $verdict    = (string) ($filters['verdict'] ?? '');
    $assigneeId = (int) ($filters['assignee'] ?? 0);
    $text       = dol_strtolower(trim((string) ($filters['text'] ?? '')));

    return array_filter($actions, function (array $action) use ($questionId, $status, $verdict, $assigneeId, $text) {
        if ($questionId > 0 && (!is_object($action['question']) || $action['question']->id != $questionId)) {
            return false;
        }
        if ($status !== '' && digiquali_get_control_action_status($action['task']) !== $status) {
            return false;
        }
        if ($verdict !== '' && (!is_object($action['answer']) || $action['answer']->value !== $verdict)) {
            return false;
        }
        if ($assigneeId > 0 && !isset($action['assignees'][$assigneeId])) {
            return false;
        }
        if ($text !== '') {
            $haystack = dol_strtolower($action['task']->ref . ' ' . $action['task']->label . ' ' . $action['task']->description);
            if (is_object($action['question'])) {
                $haystack .= ' ' . dol_strtolower($action['question']->ref . ' ' . $action['question']->label);
            }
            if (strpos($haystack, $text) === false) {
                return false;
            }
        }

        return true;
    });
}

/**
 * Get the secret signing the track ids of the public control history, created on first call
 *
 * Shared by every entity: the public page is reached without one
 *
 * @return string Secret (64 hexadecimal characters)
 * @throws Exception
 */
function digiquali_public_control_secret(): string
{
    global $db;

    $secret = getDolGlobalString('DIGIQUALI_PUBLIC_CONTROL_SECRET');
    if (dol_strlen($secret) < 64) {
        require_once DOL_DOCUMENT_ROOT . '/core/lib/admin.lib.php';

        $secret = bin2hex(random_bytes(32));
        dolibarr_set_const($db, 'DIGIQUALI_PUBLIC_CONTROL_SECRET', $secret, 'chaine', 0, '', 0);
    }

    return $secret;
}

/**
 * Get the key signing the track id of an object: without the secret, the URL of another object cannot be guessed
 *
 * @param  string $objectType Object element (productlot...)
 * @param  int    $objectId   Object id
 * @return string             Key (16 hexadecimal characters)
 * @throws Exception
 */
function digiquali_public_control_key(string $objectType, int $objectId): string
{
    return substr(hash_hmac('sha256', dol_strtolower($objectType) . ':' . $objectId, digiquali_public_control_secret()), 0, 16);
}

/**
 * Get the signed track id of an object for the public control history
 *
 * Base64 "URL safe" (- and _ instead of + and /, no =), so it can be put in a URL as it is
 *
 * @param  CommonObject $object Controlled object
 * @return string               Track id
 * @throws Exception
 */
function digiquali_public_control_track_id(CommonObject $object): string
{
    $data = ['type' => $object->element, 'id' => (int) $object->id, 'key' => digiquali_public_control_key($object->element, (int) $object->id)];

    return rtrim(strtr(base64_encode((string) json_encode($data)), '+/', '-_'), '=');
}

/**
 * Get the URL of the public control history of an object
 *
 * @param  CommonObject $object Controlled object
 * @param  bool         $signed False for the former unsigned URL, still used by the links published before signing
 * @return string               Full URL
 * @throws Exception
 */
function digiquali_public_control_history_url(CommonObject $object, bool $signed = true): string
{
    global $conf;

    $trackId = $signed ? digiquali_public_control_track_id($object) : base64_encode((string) json_encode(['type' => $object->element, 'id' => (int) $object->id]));

    return dol_buildpath('/digiquali/public/control/public_control_history.php', 3) . '?track_id=' . $trackId . '&entity=' . $conf->entity;
}

/**
 * Check whether an unsigned track id may still open the public control history
 *
 * Unsigned track ids can be guessed from one object to the next, they are only accepted when they were not guessed:
 * for a back office user, or when a link published with EasyURL leads to them (QR codes stuck before signing)
 *
 * @param  string $trackId Track id as received
 * @param  User   $user    Current user, logged in or not
 * @return bool            True if allowed
 */
function digiquali_public_control_unsigned_allowed(string $trackId, User $user): bool
{
    global $db;

    if ($user->hasRight('digiquali', 'control', 'read')) {
        return true;
    }

    if (!isModEnabled('easyurl') || dol_strlen($trackId) == 0) {
        return false;
    }

    $sql   = 'SELECT COUNT(t.rowid) as nb FROM ' . $db->prefix() . 'easyurl_shortener as t';
    $sql  .= " WHERE t.original_url LIKE '%" . $db->escape($db->escapeforlike('track_id=' . $trackId . '&')) . "%'";
    $resql = $db->query($sql);
    if (!$resql) {
        return false;
    }

    $obj = $db->fetch_object($resql);
    $db->free($resql);

    return is_object($obj) && (int) $obj->nb > 0;
}

/**
 * Delete the Saturne short URLs leading to the public control history of an object, once the object is deleted
 *
 * Every form of the target is looked for : signed or not, absolute or relative to the root of Dolibarr
 *
 * @param  CommonObject $object Deleted object
 * @return int                  Number of deleted short URLs, -1 on error
 * @throws Exception
 */
function digiquali_delete_public_control_short_urls(CommonObject $object): int
{
    global $db;

    if (empty($object->element) || (int) $object->id <= 0) {
        return 0;
    }

    $urls = [digiquali_public_control_history_url($object, false)];
    // No secret yet means no signed URL was ever made: do not create one for a deletion
    if (getDolGlobalString('DIGIQUALI_PUBLIC_CONTROL_SECRET') !== '') {
        $urls[] = digiquali_public_control_history_url($object);
    }

    $targets = [];
    foreach ($urls as $url) {
        $targets[] = "'" . $db->escape($url) . "'";
        if (strpos($url, DOL_MAIN_URL_ROOT . '/') === 0) {
            $targets[] = "'" . $db->escape(substr($url, strlen(DOL_MAIN_URL_ROOT))) . "'";
        }
    }

    $sql = 'DELETE FROM ' . $db->prefix() . 'saturne_object_redirection WHERE to_url IN (' . implode(', ', $targets) . ')';
    $resql = $db->query($sql);
    if (!$resql) {
        return -1;
    }

    return (int) $db->affected_rows($resql);
}

/**
 * Context of the upload token of the quick verdict of an object
 *
 * The photos and voice messages of the quick verdict are taken through the Saturne media block before the control
 * exists: they wait in a folder of this token, one per session and object, see saturne_get_upload_token()
 *
 * @param  string $objectType Object type, key of saturne_get_objects_metadata()
 * @param  int    $objectId   Object id
 * @return string             Upload token context
 */
function digiquali_quick_verdict_upload_context(string $objectType, int $objectId): string
{
    return 'digiquali_quick_verdict_' . $objectType . '_' . $objectId;
}

/**
 * Folder where the medias of the quick verdict of an object wait for their control, relative to the DigiQuali folder
 *
 * @param  string $objectType Object type, key of saturne_get_objects_metadata()
 * @param  int    $objectId   Object id
 * @return string             Folder
 */
function digiquali_quick_verdict_sub_dir(string $objectType, int $objectId): string
{
    dol_include_once('/saturne/lib/medias.lib.php');

    return 'control/tmp/' . saturne_get_upload_token(digiquali_quick_verdict_upload_context($objectType, $objectId));
}

/**
 * Move the medias of a quick verdict to its control, then forget their waiting folder
 *
 * The photos join the photos of the control with their thumbs, the latest one becoming the photo of the control. The
 * voice messages go to the documents of the control
 *
 * @param  Control $control    Control just created
 * @param  string  $objectType Object type, key of saturne_get_objects_metadata()
 * @param  int     $objectId   Object id
 * @param  User    $user       User that controls
 * @return int                 Number of medias moved, -1 if one could not be
 * @throws Exception
 */
function digiquali_move_quick_verdict_medias(Control $control, string $objectType, int $objectId, User $user): int
{
    global $conf;

    require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
    dol_include_once('/saturne/lib/medias.lib.php');

    $subDir     = digiquali_quick_verdict_sub_dir($objectType, $objectId);
    $controlDir = $conf->digiquali->multidir_output[$conf->entity] . '/control/' . dol_sanitizeFileName($control->ref);

    $moved       = 0;
    $error       = 0;
    $latestPhoto = '';

    // Most recent first: the first photo met becomes the photo of the control
    foreach (saturne_get_media_files('digiquali', $subDir, '', '', ['sort_order' => 'desc']) as $file) {
        $targetDir = $file['type'] == 'image' ? $controlDir . '/photos' : $controlDir;
        if (!dol_is_dir($targetDir)) {
            dol_mkdir($targetDir);
        }

        if (!dol_move($file['fullname'], $targetDir . '/' . $file['name'], '0', 1, 0, 0)) {
            $error++;
            continue;
        }

        // The thumbs stay in the waiting folder: built again next to the photo, as the media block does
        if ($file['type'] == 'image') {
            foreach (['mini', 'small', 'medium', 'large'] as $size) {
                saturne_vignette($targetDir . '/' . $file['name'], getDolGlobalInt('SATURNE_MEDIA_MAX_WIDTH_' . dol_strtoupper($size)), getDolGlobalInt('SATURNE_MEDIA_MAX_HEIGHT_' . dol_strtoupper($size)), '_' . $size);
            }
            if ($latestPhoto === '') {
                $latestPhoto = $file['name'];
            }
        }

        $moved++;
    }

    if ($latestPhoto !== '') {
        $control->photo = $latestPhoto;
        if ($control->setValueFrom('photo', $latestPhoto, '', null, 'text', '', $user) < 0) {
            $error++;
        }
    }

    // A media that could not be moved stays in the folder: it is removed with it, the user is told
    saturne_invalidate_upload_token(digiquali_quick_verdict_upload_context($objectType, $objectId), 'digiquali', 'control/tmp');

    return $error > 0 ? -1 : $moved;
}

/**
 * Folder of the photos of a control, relative to the DigiQuali folder: the one its photo, its card on the public
 * control page and the quick verdict use
 *
 * @param  Control $control Control
 * @return string           Folder
 */
function digiquali_control_photo_sub_dir(Control $control): string
{
    return 'control/' . dol_sanitizeFileName($control->ref) . '/photos';
}

/**
 * Keep the photo of a control on a photo of its folder: none set yet, or the one set removed since, the latest one
 * takes its place. The public control page shows the photo of the control only
 *
 * @param  Control $control Control
 * @param  User    $user    User that changes the photos
 * @return void
 * @throws Exception
 */
function digiquali_control_refresh_photo(Control $control, User $user): void
{
    global $conf;

    require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
    require_once DOL_DOCUMENT_ROOT . '/core/lib/images.lib.php';
    dol_include_once('/saturne/lib/medias.lib.php');

    $photoDir = $conf->digiquali->multidir_output[$conf->entity] . '/' . digiquali_control_photo_sub_dir($control);
    if (!saturne_favorite_media_needs_update($control, 'photo', $photoDir)) {
        return;
    }

    $latestPhoto = '';
    foreach (dol_dir_list($photoDir, 'files', 0, '', '(\.meta|_preview.*\.png)$', 'date', SORT_DESC) as $photo) {
        if (image_format_supported($photo['name']) >= 0) {
            $latestPhoto = $photo['name'];
            break;
        }
    }

    if ($latestPhoto != $control->photo) {
        $control->setValueFrom('photo', $latestPhoto, '', null, 'text', '', $user);
        $control->photo = $latestPhoto;
    }
}
