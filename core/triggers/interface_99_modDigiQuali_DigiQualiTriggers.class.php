<?php

/* Copyright (C) 2022-2026 EVARISK <technique@evarisk.com>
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
 * or see https://www.gnu.org/
 */

/**
 * \file    core/triggers/interface_99_modDigiQuali_DigiQualiTriggers.class.php
 * \ingroup digiquali
 * \brief   DigiQuali trigger
 */

// Load Dolibarr libraries
require_once DOL_DOCUMENT_ROOT . '/core/lib/date.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/triggers/dolibarrtriggers.class.php';

// Load DigiQuali libraries
require_once __DIR__ . '/../../lib/digiquali_features.lib.php';

/**
 * Class of triggers for DigiQuali module
 */
class InterfaceDigiQualiTriggers extends DolibarrTriggers
{
    /**
     * @var string Trigger version.
     */
    public $version;

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct(DoliDB $db)
    {
        parent::__construct($db);

        $this->name        = preg_replace('/^Interface/i', '', get_class($this));
        $this->family      = 'demo';
        $this->description = 'DigiQuali triggers.';
        $this->version     = '23.9.0';
        $this->picto       = 'digiquali_color@digiquali';
    }

    /**
     * Function called when a Dolibarr business event is done.
     * All functions "runTrigger" are triggered if file
     * is inside directory core/triggers
     *
     * @param  string       $action Event action code
     * @param  CommonObject $object Object
     * @param  User         $user   Object user
     * @param  Translate    $langs  Object langs
     * @param  Conf         $conf   Object conf
     * @return int                  0 < if KO, 0 if no triggered ran, >0 if OK
     * @throws Exception
     */
    public function runTrigger($action, $object, User $user, Translate $langs, Conf $conf): int
    {
        if (!isModEnabled('digiquali')) {
            return 0; // If module is not enabled, we do nothing
        }

        // Every event of the instance comes through here, also those another module sends with an object that is not
        // a CommonObject (ExternalAccess passes its Context on externalAccessInitController): none of them concerns
        // DigiQuali, and the event prepared below reads an id, element, module and ref that such an object may lack
        if (!($object instanceof CommonObject)) {
            return 0;
        }

        // Data and type of action are stored into $object and $action
        dol_syslog("Trigger '" . $this->name . "' for action '$action' launched by " . __FILE__ . '. id=' . $object->id);

        require_once DOL_DOCUMENT_ROOT . '/comm/action/class/actioncomm.class.php';

        $actionComm = new ActionComm($this->db);

        // An action code without "_" (externalAccessInitController, for instance) carries no trigger type
        $triggerType = dol_ucfirst(dol_strtolower(explode('_', $action)[1] ?? ''));

        $actionComm->code         = 'AC_' . $action;
        $actionComm->type_code    = 'AC_OTH_AUTO';
        $actionComm->elementid    = $object->id;
        $actionComm->elementtype  = $object->element . '@' . $object->module;
        $actionComm->label        = $langs->transnoentities('Object' . $triggerType . 'Trigger', $langs->transnoentities(ucfirst($object->element)), $object->ref);
        $actionComm->datep        = dol_now();
        $actionComm->userownerid  = $user->id;
        $actionComm->percentage   = -1;

        if (getDolGlobalInt('DIGIQUALI_ADVANCED_TRIGGER') === 1 &&
            method_exists($object, 'getTriggerDescription') &&
            !empty($object->fields)) {
            $actionComm->note_private = $object->getTriggerDescription();
        }

        // Processes and sub-processes are both DigiQualiElement objects: the event names the element type, not the class
        if ($object->element === 'digiqualielement' && !empty($object->element_type)) {
            $actionComm->label = $langs->transnoentities('Object' . $triggerType . 'Trigger', $langs->transnoentities(dol_ucfirst($object->element_type)), $object->ref);
        }

        $objects = [
            'QUESTION',
            'SHEET',
            'CONTROL',
            'SURVEY',
            'QUESTIONGROUP',
            'ACTIVITY',
            'DIGIQUALIELEMENT'
        ];

        $triggerTypes = [
            'CREATE',
            'MODIFY',
            'DELETE',
            'VALIDATE',
            'UNVALIDATE',
            'LOCK',
            'ARCHIVE',
            'SENTBYMAIL'
        ];

        $extraActions = [
            'CONTROL_SAVEANSWER',
            'SURVEY_SAVEANSWER',
            'SHEET_ADDQUESTION',
            'SHEET_ADDQUESTIONGROUP',
            'QUESTIONGROUP_ADDQUESTION',
            'QUESTIONGROUP_ADDQUESTIONGROUP'
        ];

        $actions = array_merge(
            array_merge(...array_map(fn($s) => array_map(fn($p) => "{$p}_{$s}", $objects), $triggerTypes)),
            $extraActions
        );

        // #2932: an addition names what was added, the event is attached to the sheet or group that received it
        $addActions = ['SHEET_ADDQUESTION', 'SHEET_ADDQUESTIONGROUP', 'QUESTIONGROUP_ADDQUESTION', 'QUESTIONGROUP_ADDQUESTIONGROUP'];
        if (!empty($object->context['added_refs']) && in_array($action, $addActions, true)) {
            $actionComm->label = $langs->transnoentities('Object' . $triggerType . 'RefTrigger', implode(', ', (array) $object->context['added_refs']));
        }

        if (in_array($action, $actions, true)) {
            $actionComm->create($user);
        }

        switch ($action) {
            case 'ANSWER_CREATE' :
            case 'ANSWER_MODIFY' :
            case 'ANSWER_DELETE' :
                $actionComm->elementid   = $object->fk_question;
                $actionComm->elementtype = 'question@' . $object->module;
                $actionComm->create($user);
                break;

            case 'CONTROLDOCUMENT_GENERATE' :
            case 'SURVEYDOCUMENT_GENERATE' :
                $actionComm->elementid   = $object->parent_id;
                $actionComm->elementtype = $object->parent_type . '@' . $object->module;
                $actionComm->create($user);
                break;

            case 'SHEET_REMOVEQUESTION' :
            case 'SHEET_REMOVEQUESTIONGROUP' :
            case 'QUESTIONGROUP_REMOVEQUESTION' :
                // Name the removed question or group, the event is attached to its parent
                $actionComm->label = $langs->transnoentities('Object' . $triggerType . 'Trigger', $object->context['removed_ref'] ?? '');
                $actionComm->create($user);
                break;

            case 'SHEET_SORTQUESTIONS' :
            case 'QUESTIONGROUP_SORTQUESTIONS' :
                // #2932: a drag and drop changes the order of the questions in the controls and their documents
                if (!empty($object->context['sorted_group_ref'])) {
                    $actionComm->label = $langs->transnoentities('ObjectSortquestionsInGroupTrigger', $object->context['sorted_group_ref']);
                }
                $actionComm->create($user);
                break;

            case 'CONTROL_CREATE' :
                // The task holding the actions of the control, for an entity that has the action plan
                if (isModEnabled('projet') && !empty($object->projectid) && digiquali_feature_enabled('actionplan')) {
                    require_once DOL_DOCUMENT_ROOT . '/projet/class/task.class.php';

                    $taskAddon = !empty($conf->global->PROJECT_TASK_ADDON) ? $conf->global->PROJECT_TASK_ADDON : 'mod_task_simple';
                    require_once DOL_DOCUMENT_ROOT . '/core/modules/project/task/' . $taskAddon . '.php';
                    $refMod = new $taskAddon();

                    $now             = dol_now();
                    $task            = new Task($this->db);
                    $controlLabel    = !empty($object->label) ? $object->label : $object->ref;
                    $date            = dol_print_date($now, 'day');
                    $task->ref       = $refMod->getNextValue(null, $task);
                    $task->fk_project = $object->projectid;
                    $task->label     = $controlLabel . ' - ' . $date;
                    $task->date_start = $now;
                    $task->progress  = 0;

                    $taskId = $task->create($user);
                    if ($taskId > 0) {
                        $object->setValueFrom('fk_master_task', $taskId, '', null, 'text', '', $user, 'CONTROL_MODIFY');
                    }
                }
                break;
        }

        // A deleted object leaves no short URL leading to its public control history: it would lead to a 404 and
        // clutter the list of redirections. Only when Saturne provides short URLs (s/ entry point)
        if (substr($action, -7) === '_DELETE' && is_file(dol_buildpath('/saturne/s/index.php'))) {
            require_once __DIR__ . '/../../lib/digiquali_control.lib.php';

            digiquali_delete_public_control_short_urls($object);
        }

        return 0;
    }
}
