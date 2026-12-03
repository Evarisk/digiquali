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
