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
 * \file    core/tpl/actions/digiquali_activity_actions.tpl.php
 * \ingroup digiquali
 * \brief   Template page for activity actions
 */

/**
 * The following vars must be defined:
 * Global     : $langs, $user
 * Parameters : $action
 * Objects    : $activity, $object (process shown on the page)
 * Variables  : $permissionToReadActivity, $permissionToAddActivity, $permissionToDeleteActivity
 */

// Activity action
if ($action == 'create_activity' && !empty($permissionToAddActivity)) {
    $data = json_decode(file_get_contents('php://input'), true);

    $activity->label      = $data['label'];
    $activity->fk_element = (int) $object->id;

    $activity->create($user);
    // @todo manage error
}

if ($action == 'fetch_activity' && !empty($permissionToReadActivity)) {
    $data = json_decode(file_get_contents('php://input'), true);
    $activity->fetchFromElement((int) ($data['from_id'] ?? 0), (int) $object->id);
    // @todo manage error
}

if ($action == 'update_activity' && !empty($permissionToAddActivity)) {
    $data  = json_decode(file_get_contents('php://input'), true);
    $field = (string) ($data['field'] ?? '');
    if ($activity->isFieldEditableInList($field) && $activity->fetchFromElement((int) ($data['object_id'] ?? 0), (int) $object->id) > 0) {
        $value = trim((string) ($data['value'] ?? ''));

        // A field left on its "not known" placeholder was not filled in
        $isFilled = $value !== $langs->transnoentities('NotKnown');
        if ($isFilled && $activity->fields[$field]['type'] === 'real') {
            // Scores are typed with or without the percent sign, and with the decimal separator of the language
            $value    = $value !== '' ? price2num(str_replace('%', '', $value)) : null;
            $isFilled = $value === null || is_numeric($value);
        }

        if ($isFilled) {
            $activity->$field = $value;

            $activity->update($user);
            // @todo manage error
        }
    }
}

if ($action == 'delete_activity' && !empty($permissionToDeleteActivity)) {
    $data = json_decode(file_get_contents('php://input'), true);
    if ($activity->fetchFromElement((int) ($data['activity_id'] ?? 0), (int) $object->id) > 0) {
        $activity->delete($user);
        // @todo manage error
    }
}

require_once __DIR__ . '/digiquali_riskassessment_actions.tpl.php';
