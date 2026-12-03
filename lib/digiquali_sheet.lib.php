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
 * \file    lib/digiquali_sheet.lib.php
 * \ingroup digiquali
 * \brief   Library files with common functions for Sheet.
 */

// Load Saturne libraries.
dol_include_once('/saturne/lib/object.lib.php');

/**
 * Prepare array of tabs for sheet.
 *
 * @param  Sheet $object Sheet object.
 * @return array         Array of tabs.
 * @throws Exception
 */
function sheet_prepare_head(Sheet $object): array
{
    // Global variables definitions
    global $conf, $langs;

    $head[1][0] = dol_buildpath('/digiquali/view/sheet/sheet_stats.php', 1) . '?id=' . $object->id;
    $head[1][1] = $conf->browser->layout != 'phone' ? '<i class="fas fa-chart-bar pictofixedwidth"></i>' . $langs->trans('Statistics') : '<i class="fas fa-chart-bar"></i>';
    $head[1][2] = 'stats';

    $head[2][0] = dol_buildpath('/digiquali/view/sheet/sheet_export.php', 1) . '?id=' . $object->id;
    $head[2][1] = $conf->browser->layout != 'phone' ? '<i class="fas fa-file-export pictofixedwidth"></i>' . $langs->trans('Export') : '<i class="fas fa-file-export"></i>';
    $head[2][2] = 'export';

    return saturne_object_prepare_head($object, $head);
}

/**
 * Build the message of a notice sending the user to the sheet configuration.
 *
 * Only a user allowed to change the configuration gets the link: the others would be sent to a
 * page that refuses them or shows its settings read only, they are asked to call an administrator.
 *
 * @param  string $linkMessage     Message shown as a link to the configuration
 * @param  string $askAdminMessage Message shown, without link, to the users who may not change it
 * @param  string $anchor          Anchor of the configuration page, with its leading #
 * @return string                  HTML of the message
 */
function digiquali_sheet_config_notice_message(string $linkMessage, string $askAdminMessage, string $anchor = ''): string
{
    if (saturne_check_admin_write_access()) {
        return '<a href="' . dol_buildpath('/digiquali/admin/sheet.php', 1) . $anchor . '">' . $linkMessage . '</a>';
    }

    return $askAdminMessage;
}

/**
 * Show a list of tags as the core shows the tags of an object (Form::showCategories()): a pill of the colour of each
 * tag, linking to it. The core only shows the tags linked to an object, these ones are a list of ids (the default tags
 * of the controls of a sheet)
 *
 * @param  int[]|string[] $categoryIds Ids of the tags, those not found are skipped
 * @return string                      HTML of the list, empty when no tag is found
 * @throws Exception
 */
function digiquali_show_category_list(array $categoryIds): string
{
    global $db;

    require_once DOL_DOCUMENT_ROOT . '/categories/class/categorie.class.php';

    $tags = [];
    foreach ($categoryIds as $categoryId) {
        $category = new Categorie($db);
        if ((int) $categoryId <= 0 || $category->fetch((int) $categoryId) <= 0) {
            continue;
        }

        // White text on a dark tag, black on a light one, as the core does
        $textClass = (!empty($category->color) && colorIsLight($category->color)) ? 'categtextblack' : 'categtextwhite';

        $tag  = '<li class="select2-search-choice-dolibarr noborderoncategories' . (empty($tags) ? ' nomarginleft' : '') . ' ' . $textClass . '" style="background: #' . dol_escape_htmltag($category->color ?: 'bbb') . ';">';
        $tag .= '<a href="' . DOL_URL_ROOT . '/categories/viewcat.php?id=' . ((int) $category->id) . '&type=' . urlencode((string) $category->type) . '" class="' . $textClass . '">';
        $tag .= img_picto('', 'category', 'class="paddingright"') . dol_escape_htmltag($category->label);
        $tag .= '</a></li>';

        $tags[] = $tag;
    }

    return empty($tags) ? '' : '<div class="select2-container-multi-dolibarr"><ul class="select2-choices-dolibarr">' . implode(' ', $tags) . '</ul></div>';
}

/**
 * Name of the constant holding the default sheet of the controls of a type of object, set in the sheet setup
 *
 * @param  string $objectType Object type, key of saturne_get_objects_metadata() (productlot, thirdparty...)
 * @return string             Constant name
 */
function digiquali_get_default_control_sheet_const_name(string $objectType): string
{
    return 'DIGIQUALI_DEFAULT_CONTROL_SHEET_' . dol_strtoupper($objectType);
}

/**
 * Whether a sheet may control a type of object: a control sheet, locked, linked to that type. The control creation
 * refuses the others
 *
 * @param  Sheet  $sheet      Sheet, fetched
 * @param  string $objectType Object type, key of saturne_get_objects_metadata()
 * @return bool               True if the sheet may control the type
 */
function digiquali_sheet_can_control(Sheet $sheet, string $objectType): bool
{
    if ($sheet->id <= 0 || $sheet->type != 'control' || (int) $sheet->status != Sheet::STATUS_LOCKED) {
        return false;
    }

    $elementLinked = json_decode((string) $sheet->element_linked, true);

    return is_array($elementLinked) && !empty($elementLinked[$objectType]);
}

/**
 * Sheets that may control a type of object, by label
 *
 * The locked control sheets are read once per request: the sheet setup asks for every type of object
 *
 * @param  string  $objectType Object type, key of saturne_get_objects_metadata()
 * @return Sheet[]             Sheets by id, empty when none
 * @throws Exception
 */
function digiquali_get_controllable_sheets(string $objectType): array
{
    global $db;

    static $controlSheets = null;

    require_once __DIR__ . '/../class/sheet.class.php';

    if ($controlSheets === null) {
        $sheet         = new Sheet($db);
        $controlSheets = $sheet->fetchAll('ASC', 'label', 0, 0, ['customsql' => "t.type = 'control' AND t.status = " . Sheet::STATUS_LOCKED]);
        if (!is_array($controlSheets)) {
            $controlSheets = [];
        }
    }

    return array_filter($controlSheets, function (Sheet $sheet) use ($objectType): bool {
        return digiquali_sheet_can_control($sheet, $objectType);
    });
}

/**
 * Default sheet of the controls of an object: the one set on the object (qc_default_sheet extrafield), else the one set
 * for its type in the sheet setup
 *
 * A sheet that can no longer control the object (unlocked, archived, unlinked from the type, deleted) is skipped, the
 * next one then applies
 *
 * @param  CommonObject $object     Controlled object
 * @param  string       $objectType Object type, key of saturne_get_objects_metadata()
 * @return Sheet|null               Default sheet, null when none applies
 * @throws Exception
 */
function digiquali_get_default_control_sheet(CommonObject $object, string $objectType): ?Sheet
{
    global $db;

    require_once __DIR__ . '/../class/sheet.class.php';

    if (!isset($object->array_options['options_qc_default_sheet'])) {
        $object->fetch_optionals();
    }

    $sheetIds = [
        (int) ($object->array_options['options_qc_default_sheet'] ?? 0),
        getDolGlobalInt(digiquali_get_default_control_sheet_const_name($objectType))
    ];

    foreach ($sheetIds as $sheetId) {
        $sheet = new Sheet($db);
        if ($sheetId > 0 && $sheet->fetch($sheetId) > 0 && digiquali_sheet_can_control($sheet, $objectType)) {
            return $sheet;
        }
    }

    return null;
}
