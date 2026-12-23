<?php
/* Copyright (C) 2025 EVARISK <technique@evarisk.com>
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
 * \file    core/tpl/actions/digiquali_riskassessment_task_actions.tpl.php
 * \ingroup digiquali
 * \brief   Template page for risk assessment task actions in risk assessment object
 */

/**
 * The following vars must be defined:
 * Globals    : $db, $langs, $user
 * Parameters : $action
 * Objects    : $riskAssessmentTask
 */

// Permission: a task of Dolibarr follows the rights on the projects, as the buttons of the list do
$permissionToReadRiskAssessmentTask   = $user->hasRight('projet', 'lire') || $user->hasRight('projet', 'all', 'lire');
$permissionToAddRiskAssessmentTask    = $user->hasRight('projet', 'creer') || $user->hasRight('projet', 'all', 'creer');
$permissionToDeleteRiskAssessmentTask = $user->hasRight('projet', 'supprimer') || $user->hasRight('projet', 'all', 'supprimer');

// The tasks of the risk assessments are the ones of the project chosen in the setup
$fetchRiskAssessmentTask = static function (int $taskId) use ($riskAssessmentTask): bool {
    $projectId = getDolGlobalInt('DIGIQUALI_MAPPING_PROJECT');

    return $projectId > 0 && $taskId > 0 && $riskAssessmentTask->fetch($taskId) > 0 && (int) $riskAssessmentTask->fk_project === $projectId;
};

// Risk assessment action
if ($action == 'create_riskassessment_task' && !empty($permissionToAddRiskAssessmentTask)) {
    $data = json_decode(file_get_contents('php://input'), true);

    $riskAssessmentTask->ref                                                       = 'TK0001-001';
    $riskAssessmentTask->label                                                     = $data['label'];
    $riskAssessmentTask->fk_project                                                = getDolGlobalInt('DIGIQUALI_MAPPING_PROJECT');
//    $riskAssessmentTask->date_start                                                = $data['date_start'];
//    $riskAssessmentTask->date_end                                                  = $data['date_end'];
    $riskAssessmentTask->budget_amount                                             = $data['budget_amount'];
//    $riskAssessmentTask->array_options['options_fk_' . $data['fk_object_element']] = $data['fk_object_id'];

    $riskAssessmentTask->create($user);
    // @todo manage error
}

if ($action == 'fetch_riskassessment_task' && !empty($permissionToReadRiskAssessmentTask)) {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!$fetchRiskAssessmentTask((int) ($data['from_id'] ?? 0))) {
        $riskAssessmentTask = new Task($db);
    }
    // @todo manage error
}

if ($action == 'update_riskassessment_task' && !empty($permissionToAddRiskAssessmentTask)) {
    $data = json_decode(file_get_contents('php://input'), true);
    if ($fetchRiskAssessmentTask((int) ($data['object_id'] ?? 0))) {
        $riskAssessmentTask->comment              = $data['comment'];
        $riskAssessmentTask->gravity_percentage   = $data['gravity_percentage'];
        $riskAssessmentTask->frequency_percentage = $data['frequency_percentage'];
        $riskAssessmentTask->control_percentage   = $data['control_percentage'];

        $riskAssessmentTask->update($user);
        // @todo manage error
    }
}

if ($action == 'delete_riskassessment_task' && !empty($permissionToDeleteRiskAssessmentTask)) {
    $data = json_decode(file_get_contents('php://input'), true);

    if ($fetchRiskAssessmentTask((int) ($data['object_id'] ?? 0))) {
        $riskAssessmentTask->delete($user);
        // @todo manage error
    }
}
