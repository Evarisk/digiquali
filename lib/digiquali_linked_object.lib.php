<?php

/* Copyright (C) 2022-2026 EVARISK <technique@evarisk.com>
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
 * \file    lib/digiquali_linked_object.lib.php
 * \ingroup digiquali
 * \brief   Library files with functions for DigiQuali linked objects
 */

dol_include_once('/saturne/lib/object.lib.php');
dol_include_once('/saturne/lib/linked_object.lib.php');
require_once __DIR__ . '/digiquali_features.lib.php';

// Configuration constant prefix driving every link of the module.
define('DIGIQUALI_LINKED_OBJECT_CONST_PREFIX', 'DIGIQUALI_SHEET_LINK_');

// DigiQuali objects are never offered as a link target.
define('DIGIQUALI_LINKED_OBJECT_EXCLUDED_PREFIX', 'digiquali_');

// Element types carrying the links on the DigiQuali side.
define('DIGIQUALI_LINKED_OBJECT_ELEMENT_TYPES', 'digiquali_control,digiquali_survey');

// Condition of the extrafields added to the linked objects, the one of their feature is appended to it.
define('DIGIQUALI_LINKED_OBJECT_EXTRAFIELD_CONDITION', '$conf->digiquali->enabled');

/**
 * Get the metadata of an object from its element link name
 *
 * Tabs and links carry the link name of the element (fromtype=commande), which is not always the key the
 * metadata array is indexed with (order) : reading the array with it lands on a missing entry, and every
 * consumer of the result then works on null.
 *
 * @param  array<string, array<string, mixed>> $objectsMetadata Result of saturne_get_objects_metadata()
 * @param  string                              $linkName        Element link name, ex. 'commande'
 * @return array<string, mixed>                                 Matching metadata | empty array if none matches
 */
function digiquali_get_object_metadata_from_link_name(array $objectsMetadata, string $linkName): array
{
    if (empty($linkName)) {
        return [];
    }

    foreach ($objectsMetadata as $objectMetadata) {
        if (($objectMetadata['link_name'] ?? '') == $linkName) {
            return $objectMetadata;
        }
    }

    return [];
}

/**
 * Move the object types a sheet links to from a legacy alias to the entry it duplicates
 *
 * saturne_get_objects_metadata() also lists some objects under a legacy key ('contrat' for 'contract'), flagged
 * 'alias_of'. A sheet saved while both were offered may link to the alias : read as the entry it duplicates, so that
 * the object is shown once (Evarisk/Saturne#1201).
 *
 * @param  array<string, int>                  $elementLinked   Decoded element_linked of a sheet, objectType => 1
 * @param  array<string, array<string, mixed>> $objectsMetadata Result of saturne_get_objects_metadata(), aliases included
 * @return array<string, int>                                   Same map, alias keys moved to the entry they duplicate
 */
function digiquali_merge_linked_object_aliases(array $elementLinked, array $objectsMetadata): array
{
    foreach ($objectsMetadata as $objectType => $objectMetadata) {
        $aliasOf = $objectMetadata['alias_of'] ?? '';
        if (empty($aliasOf) || !array_key_exists($objectType, $elementLinked)) {
            continue;
        }
        if (!empty($elementLinked[$objectType])) {
            $elementLinked[$aliasOf] = $elementLinked[$objectType];
        }
        unset($elementLinked[$objectType]);
    }

    return $elementLinked;
}

/**
 * Move the links saved under a legacy alias of an object to the entry it duplicates, in the current entity
 *
 * While saturne_get_objects_metadata() listed the contract twice ('contract' and its alias 'contrat'), the setup and
 * the sheet card offered both, so DIGIQUALI_SHEET_LINK_CONTRAT and sheets linked to 'contrat' may exist. The setup now
 * hides the alias and could no longer disable its constant : it is moved to the constant of the entry it duplicates,
 * the sheets too (Evarisk/Saturne#1201). Idempotent.
 *
 * @return int Number of constants and sheets moved, -1 on error
 */
function digiquali_run_linked_object_alias_backward(): int
{
    global $conf, $db;

    if (!function_exists('saturne_get_objects_metadata')) {
        return 0;
    }

    $objectsMetadata = saturne_get_objects_metadata();
    $moved           = 0;
    foreach ($objectsMetadata as $objectType => $objectMetadata) {
        $aliasOf = $objectMetadata['alias_of'] ?? '';
        if (empty($aliasOf)) {
            continue;
        }

        $aliasConstName = DIGIQUALI_LINKED_OBJECT_CONST_PREFIX . strtoupper($objectType);
        if (getDolGlobalString($aliasConstName) !== '') {
            if (getDolGlobalInt($aliasConstName) > 0) {
                dolibarr_set_const($db, DIGIQUALI_LINKED_OBJECT_CONST_PREFIX . strtoupper($aliasOf), 1, 'integer', 0, '', $conf->entity);
            }
            dolibarr_del_const($db, $aliasConstName, $conf->entity);
            $moved++;
        }

        $sql  = 'SELECT rowid, element_linked FROM ' . MAIN_DB_PREFIX . 'digiquali_sheet';
        $sql .= ' WHERE entity = ' . ((int) $conf->entity);
        $sql .= " AND element_linked LIKE '%" . $db->escape($db->escapeforlike('"' . $objectType . '"')) . "%'";
        $resql = $db->query($sql);
        if (!$resql) {
            return -1;
        }
        while ($obj = $db->fetch_object($resql)) {
            $elementLinked = json_decode((string) $obj->element_linked, true);
            if (!is_array($elementLinked) || !array_key_exists($objectType, $elementLinked)) {
                continue;
            }
            // As an object, so that a sheet left with no link stays '{}' as the sheet card reads it
            $elementLinked = (object) digiquali_merge_linked_object_aliases($elementLinked, $objectsMetadata);
            $sqlUpdate     = 'UPDATE ' . MAIN_DB_PREFIX . "digiquali_sheet SET element_linked = '" . $db->escape(json_encode($elementLinked)) . "'";
            $sqlUpdate    .= ' WHERE rowid = ' . ((int) $obj->rowid);
            if (!$db->query($sqlUpdate)) {
                return -1;
            }
            $moved++;
        }
        $db->free($resql);
    }

    return $moved;
}

/**
 * Get the extrafield definitions carried by DigiQuali linked objects
 *
 * @return array Definitions accepted by saturne_sync_linked_object_extrafields()
 */
function digiquali_get_linked_object_extrafield_definitions(): array
{
    return [
        [
            'name'           => 'qc_frequency',
            'label'          => 'QcFrequency',
            'type'           => 'int',
            'pos'            => 100,
            'size'           => 10,
            'default_value'  => '',
            'param'          => 'a:1:{s:7:"options";a:1:{s:0:"";N;}}',
            'alwayseditable' => 1,
            'list'           => 1,
            'langfile'       => 'digiquali@digiquali',
            'enabled'        => DIGIQUALI_LINKED_OBJECT_EXTRAFIELD_CONDITION . digiquali_feature_condition('control'),
            'object_types'   => []
        ],
        [
            // Default sheet of the controls of the object, before the one of its type in the sheet setup. The list
            // offers every locked control sheet: one not linked to the type of the object is skipped when used, see
            // digiquali_get_default_control_sheet(). The whole filter sits in brackets, the core cuts it at the first
            // colon outside of them
            'name'           => 'qc_default_sheet',
            'label'          => 'QcDefaultSheet',
            'type'           => 'sellist',
            'pos'            => 105,
            'size'           => '',
            'default_value'  => '',
            'param'          => serialize(['options' => ["digiquali_sheet:ref|label:rowid::((type:=:'control') AND (status:=:2) AND (entity:=:\$ENTITY\$))" => null]]),
            'alwayseditable' => 1,
            'list'           => 1,
            'langfile'       => 'digiquali@digiquali',
            'enabled'        => DIGIQUALI_LINKED_OBJECT_EXTRAFIELD_CONDITION . digiquali_feature_condition('control'),
            'object_types'   => []
        ],
        [
            'name'           => 'control_history_link',
            'label'          => 'ControlHistoryLink',
            'type'           => 'varchar',
            'pos'            => 110,
            'size'           => 255,
            'default_value'  => '',
            'param'          => '',
            'alwayseditable' => 0,
            'list'           => 5,
            'langfile'       => 'digiquali@digiquali',
            'enabled'        => DIGIQUALI_LINKED_OBJECT_EXTRAFIELD_CONDITION . digiquali_feature_condition('publichistory'),
            // A product managed without lots has its own public history, like a lot
            'object_types'   => ['productlot', 'product']
        ]
    ];
}

/**
 * Give the extrafields already there the condition of their definition, so that they follow their feature
 *
 * Saturne adds the missing extrafields and leaves the others as they are: those of an entity older than the Modules page
 * would stay on the cards once their feature is off. A condition changed by hand is kept.
 *
 * @return int Number of extrafields updated, -1 on error
 */
function digiquali_update_linked_object_extrafield_conditions(): int
{
    global $db;

    $updated = 0;
    foreach (digiquali_get_linked_object_extrafield_definitions() as $definition) {
        $condition = $definition['enabled'];

        $sql  = 'UPDATE ' . MAIN_DB_PREFIX . "extrafields SET enabled = '" . $db->escape($condition) . "'";
        $sql .= " WHERE name = '" . $db->escape($definition['name']) . "' AND enabled <> '" . $db->escape($condition) . "'";
        $sql .= " AND (enabled = '" . $db->escape(DIGIQUALI_LINKED_OBJECT_EXTRAFIELD_CONDITION) . "'";
        $sql .= " OR enabled LIKE '" . $db->escape($db->escapeforlike(DIGIQUALI_LINKED_OBJECT_EXTRAFIELD_CONDITION . ' && !getDolGlobalInt(')) . "%')";

        $resql = $db->query($sql);
        if (!$resql) {
            dol_syslog(__FUNCTION__ . ' ' . $db->lasterror(), LOG_ERR);
            return -1;
        }
        $updated += $db->affected_rows($resql);
    }

    return $updated;
}

/**
 * Get every object whose extrafields the module manages
 *
 * Wider than the linkable set on purpose : DigiQuali objects are never linkable, but the extrafields
 * an older version left on their own tables must still be cleaned up.
 *
 * @return array Deduplicated subset of saturne_get_objects_metadata()
 */
function digiquali_get_managed_objects(): array
{
    global $conf;

    if (!function_exists('saturne_get_objects_metadata') || !function_exists('saturne_filter_linkable_objects')) {
        return [];
    }

    if (empty($conf->cache['digiqualiObjectsMetadata'])) {
        $conf->cache['digiqualiObjectsMetadata'] = saturne_get_objects_metadata();
    }

    return saturne_filter_linkable_objects($conf->cache['digiqualiObjectsMetadata']);
}

/**
 * Get the objects a sheet may be linked to
 *
 * @return array Subset of digiquali_get_managed_objects()
 */
function digiquali_get_linkable_objects(): array
{
    global $conf;

    if (!function_exists('saturne_get_objects_metadata') || !function_exists('saturne_filter_linkable_objects')) {
        return [];
    }

    if (empty($conf->cache['digiqualiObjectsMetadata'])) {
        $conf->cache['digiqualiObjectsMetadata'] = saturne_get_objects_metadata();
    }

    $excludedPrefixes = [DIGIQUALI_LINKED_OBJECT_EXCLUDED_PREFIX];

    return saturne_filter_linkable_objects($conf->cache['digiqualiObjectsMetadata'], $excludedPrefixes);
}

/**
 * Get the object types whose link is enabled
 *
 * @return array List of enabled object types
 */
function digiquali_get_enabled_linked_object_types(): array
{
    $linkableObjects = digiquali_get_linkable_objects();

    if (function_exists('saturne_get_enabled_linked_object_types')) {
        return saturne_get_enabled_linked_object_types($linkableObjects, DIGIQUALI_LINKED_OBJECT_CONST_PREFIX);
    }
    
    return [];
}

/**
 * Measure how much each linkable object is used
 *
 * @return array objectType => ['links' => int, 'extrafields' => [name => int]]
 */
function digiquali_get_linked_object_usage(): array
{
    if (function_exists('saturne_get_linked_object_usage')) {
        return saturne_get_linked_object_usage(
            digiquali_get_linkable_objects(),
            ['qc_frequency'],
            explode(',', DIGIQUALI_LINKED_OBJECT_ELEMENT_TYPES)
        );
    }
    
    return [];
}

/**
 * Align extrafields, tabs and hooks on the enabled links
 *
 * Idempotent : replaying it converges to the same state whatever the starting point.
 * Must be called from a web request, see saturne_refresh_module_registrations().
 *
 * 'kept' lists the extrafields Saturne keeps on an object whose link is disabled, because a saved export
 * model still uses them (Evarisk/Saturne#1906) ; always empty with a Saturne that predates it.
 *
 * @return array ['tabs' => int, 'hooks' => int, 'added' => string[], 'deleted' => string[], 'kept' => string[], 'errors' => int]
 */
function digiquali_sync_linked_objects(): array
{
    $enabledObjectTypes = digiquali_get_enabled_linked_object_types();

    $extraFieldReport = ['added' => [], 'deleted' => [], 'kept' => [], 'errors' => 0];
    if (function_exists('saturne_sync_linked_object_extrafields')) {
        $extraFieldReport = saturne_sync_linked_object_extrafields(
            digiquali_get_linked_object_extrafield_definitions(),
            digiquali_get_managed_objects(),
            $enabledObjectTypes
        );
    }

    if (digiquali_update_linked_object_extrafield_conditions() < 0) {
        $extraFieldReport['errors']++;
    }

    $registrationReport = ['tabs' => 0, 'hooks' => 0, 'errors' => 0];
    if (function_exists('saturne_refresh_module_registrations')) {
        $registrationReport = saturne_refresh_module_registrations('digiquali', 'modDigiQuali');
    }

    return [
        'tabs'    => $registrationReport['tabs'],
        'hooks'   => $registrationReport['hooks'],
        'added'   => $extraFieldReport['added'],
        'deleted' => $extraFieldReport['deleted'],
        'kept'    => $extraFieldReport['kept'] ?? [],
        'errors'  => $extraFieldReport['errors'] + $registrationReport['errors']
    ];
}

/**
 * Enable every link that is already in use, so that a cleanup can never hide existing data
 *
 * The target set is the union of the links already enabled, the objects carrying at least one
 * element_element row towards a control or a survey, and the objects carrying at least one
 * qc_frequency value. Only missing constants are written : a link explicitly disabled and unused
 * stays disabled.
 *
 * @return array List of object types enabled by this call
 */
function digiquali_run_linked_object_backward(): array
{
    global $conf, $db;

    $usage              = digiquali_get_linked_object_usage();
    $enabledObjectTypes = [];

    foreach (array_keys(digiquali_get_linkable_objects()) as $objectType) {
        $constName = DIGIQUALI_LINKED_OBJECT_CONST_PREFIX . strtoupper($objectType);

        if (getDolGlobalInt($constName) > 0) {
            continue;
        }

        $isUsed = $usage[$objectType]['links'] > 0 || $usage[$objectType]['extrafields']['qc_frequency'] > 0;
        if (!$isUsed) {
            continue;
        }

        dolibarr_set_const($db, $constName, 1, 'integer', 0, '', $conf->entity);
        $enabledObjectTypes[] = $objectType;
    }

    return $enabledObjectTypes;
}
