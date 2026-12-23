<?php
/* Copyright (C) 2026 EVARISK <technique@evarisk.com>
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
 * \file    lib/digiquali_features.lib.php
 * \ingroup digiquali
 * \brief   Features of DigiQuali: the parts of the application each entity turns on or off (DigiQuali > Modules).
 *
 *          The page, the menus, the tabs and the pages answering that their feature is off come from Saturne, which reads
 *          the declaration below: see saturne/lib/feature.lib.php for the values of a feature. What DigiQuali adds to the
 *          cards and lists of the others (extra fields, buttons, mass actions, tag types) asks the functions at the end.
 *
 *          Everything DigiQuali shows belongs to a feature, but its home page and its settings: with every feature off, the
 *          cards and the lists of Dolibarr are the ones of Dolibarr. The triggers and the rights are not concerned: what they
 *          record is there when a feature comes back. The public pages are never blocked: a QR code stuck on an equipment or
 *          a link already sent keeps answering.
 */

/**
 * Features of DigiQuali, by key
 *
 * @return array<string, array<string, mixed>>
 */
function digiquali_features(): array
{
    // The menus of the tags lead to one page or the other, see the descriptor of the module
    $tagPages = function (string $type): array {
        return ['/categories/categorie_list.php?type=' . $type, '/categories/index.php?type=' . $type];
    };

    return [
        'sheet' => [
            'group'     => 'control',
            'icon'      => 'fas fa-list',
            'pages'     => [
                'view/question/',
                'view/questiongroup/',
                'view/sheet/',
                'admin/question.php',
                'admin/questiongroup.php',
                'admin/sheet.php',
                '/saturne/admin/object.php?module_name=DigiQuali&object_type=answer',
            ],
            'links'     => array_merge($tagPages('question'), $tagPages('sheet')),
            'setup'     => 'admin/sheet.php',
            'essential' => true,
        ],
        'control' => [
            'group'     => 'control',
            'icon'      => 'fas fa-tasks',
            'requires'  => ['sheet'],
            'pages'     => [
                'view/control/',
                'view/controldet/',
                'view/object_medias.php?object_type=control',
                'view/frontend/pwa_controls.php',
                'view/frontend/pwa_control_create.php',
                'view/frontend/pwa_answer.php?object_type=control',
                'admin/control.php',
            ],
            'shared'    => ['admin/publicinterface.php', '/saturne/admin/documents.php?module_name=DigiQuali'],
            'links'     => $tagPages('control'),
            'setup'     => 'admin/control.php',
            'essential' => true,
        ],
        'actionplan' => [
            'group'     => 'control',
            'icon'      => 'fas fa-clipboard-list',
            'requires'  => ['control'],
            'dolibarr'  => 'project',
            'pages'     => ['view/control/control_actionplan.php'],
            'essential' => true,
        ],
        'controlequipment' => [
            'group'    => 'control',
            'icon'     => 'fas fa-toolbox',
            'requires' => ['control'],
            'pages'    => ['view/control/control_equipment.php'],
        ],
        'survey' => [
            'group'    => 'control',
            'icon'     => 'fas fa-marker',
            'requires' => ['sheet'],
            'pages'    => [
                'view/survey/',
                'view/object_medias.php?object_type=survey',
                'view/frontend/pwa_surveys.php',
                'view/frontend/pwa_answer.php?object_type=survey',
                'admin/survey.php',
            ],
            'shared'   => ['admin/publicinterface.php', '/saturne/admin/documents.php?module_name=DigiQuali'],
            'links'    => $tagPages('survey'),
            'setup'    => 'admin/survey.php',
        ],
        'mobileapp' => [
            'group'     => 'field',
            'icon'      => 'fas fa-mobile-alt',
            'requires'  => ['sheet'],
            'pages'     => ['view/frontend/', 'ajax/pwa_search.php', '/saturne/admin/pwa.php?module_name=DigiQuali'],
            'essential' => true,
        ],
        'publichistory' => [
            'group'    => 'field',
            'icon'     => 'fas fa-globe',
            'requires' => ['control'],
            'links'    => ['public/control/public_control_history.php'],
            'setup'    => 'admin/control.php',
        ],
        'qrcodelabel' => [
            'group'    => 'field',
            'icon'     => 'fas fa-qrcode',
            'requires' => ['publichistory'],
        ],
        'mapping' => [
            'group' => 'steer',
            'icon'  => 'fas fa-sitemap',
            'pages' => ['view/digiqualistandard/', 'view/digiqualielement/', 'admin/mapping.php'],
            'setup' => 'admin/mapping.php',
        ],
        'medialibrary' => [
            'group' => 'steer',
            'icon'  => 'fas fa-images',
            'pages' => ['/saturne/view/saturne_medias.php?module_name=digiquali'],
        ],
        'datatools' => [
            'group'    => 'steer',
            'icon'     => 'fas fa-file-import',
            'requires' => ['sheet'],
            'pages'    => ['view/digiqualitools.php', 'view/sheet/sheet_export.php'],
        ],
    ];
}

/**
 * Groups of the Modules page, in their order
 *
 * @return array<string, string> Translation key of the title by group
 */
function digiquali_feature_groups(): array
{
    return [
        'control' => 'DigiqualiFeatureGroupControl',
        'field'   => 'DigiqualiFeatureGroupField',
        'steer'   => 'DigiqualiFeatureGroupSteering',
    ];
}

/**
 * Records of each feature in the current entity, telling the ones nobody uses. A feature showing the records of the others
 * (mobile app, public history, labels, media library, import and export) is not counted: it is never called unused
 *
 * @return array<string, string[]> SQL of the queries counting them, from its FROM, by feature
 */
function digiquali_feature_usage_sources(): array
{
    global $conf;

    $entity       = (int) $conf->entity;
    $prefix       = MAIN_DB_PREFIX . 'digiquali_';
    $linkedTasks  = 'FROM ' . MAIN_DB_PREFIX . 'element_element AS ee INNER JOIN ' . $prefix . 'controldet AS cd ON cd.rowid = ee.';
    $controlLines = ' INNER JOIN ' . $prefix . "control AS c ON c.rowid = cd.fk_control WHERE c.entity = $entity AND cd.status > 0";

    return [
        'sheet'            => ["FROM {$prefix}sheet WHERE entity = $entity"],
        'control'          => ["FROM {$prefix}control WHERE entity = $entity"],
        // An action is linked to the answer it comes from, in one direction or the other
        'actionplan'       => [
            $linkedTasks . 'fk_target' . $controlLines . " AND ee.sourcetype = 'project_task' AND ee.targettype = 'controldet'",
            $linkedTasks . 'fk_source' . $controlLines . " AND ee.sourcetype = 'controldet' AND ee.targettype = 'project_task'",
        ],
        'controlequipment' => ["FROM {$prefix}control_equipment AS e INNER JOIN {$prefix}control AS c ON c.rowid = e.fk_control WHERE c.entity = $entity AND e.status > 0"],
        'survey'           => ["FROM {$prefix}survey WHERE entity = $entity"],
        'mapping'          => ['FROM ' . MAIN_DB_PREFIX . "saturne_object_element WHERE entity = $entity AND element_type IN ('process', 'subprocess')"],
    ];
}

/**
 * Load the engine of the features, missing with a Saturne older than the Modules page
 *
 * @return void
 */
function digiquali_load_feature_engine(): void
{
    if (!function_exists('saturne_feature_enabled') && file_exists(dol_buildpath('/saturne/lib/feature.lib.php'))) {
        dol_include_once('/saturne/lib/feature.lib.php');
    }
}

/**
 * Tell whether a feature is on. All of them are with a Saturne older than the Modules page
 *
 * @param  string $key Feature
 * @return bool
 */
function digiquali_feature_enabled(string $key): bool
{
    digiquali_load_feature_engine();

    return !function_exists('saturne_feature_enabled') || saturne_feature_enabled('digiquali', $key);
}

/**
 * Tell whether a link to a page of DigiQuali is shown: the features the page belongs to are on
 *
 * @param  string $url URL
 * @return bool
 */
function digiquali_feature_url_visible(string $url): bool
{
    digiquali_load_feature_engine();

    return !function_exists('saturne_feature_url_visible') || saturne_feature_url_visible($url, 'digiquali');
}

/**
 * Condition an extra field takes to follow its feature. It keeps its values while it is hidden
 *
 * @param  string $key Feature
 * @return string      Condition starting with &&, empty with a Saturne older than the Modules page
 */
function digiquali_feature_condition(string $key): string
{
    digiquali_load_feature_engine();

    return function_exists('saturne_feature_condition') ? saturne_feature_condition('digiquali', [$key]) : '';
}
