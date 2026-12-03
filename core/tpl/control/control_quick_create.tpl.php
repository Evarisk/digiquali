<?php

/* Copyright (C) 2026 EVARISK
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
 * \file    core/tpl/control/control_quick_create.tpl.php
 * \ingroup digiquali
 * \brief   Template page for the quick creation of a control from the card of the controlled object: a row of the
 *          field table with the control models linked to the object and a "+" that creates the control at once
 */

/**
 * Rendered by ActionsDigiquali::getQuickControlCreator() (inherits its scope).
 * Expects: $langs, $user, $object (controlled object), $quickControlSheets (locked control models linked to the object
 *          type), $quickControlMetadata (Saturne metadata of the object type: post_name, link_name)
 */

require_once DOL_DOCUMENT_ROOT . '/core/lib/ajax.lib.php';

$quickControlSelectId = 'digiquali_quick_control_sheet';

print '<tr class="digiquali-quick-control-row"><td>' . $langs->trans('NewControl') . '</td><td>';

// Posted to the add action of the control card, which creates the control and opens it. When the add fails, the
// card shows its creation form back with the object preselected (fromtype, fromid)
print '<form class="digiquali-quick-control" method="POST" action="' . dol_buildpath('/digiquali/view/control/control_card.php', 1) . '">';
print '<input type="hidden" name="token" value="' . newToken() . '">';
print '<input type="hidden" name="action" value="add">';
print '<input type="hidden" name="' . dol_escape_htmltag($quickControlMetadata['post_name']) . '" value="' . ((int) $object->id) . '">';
print '<input type="hidden" name="fk_user_controller" value="' . ((int) $user->id) . '">';
print '<input type="hidden" name="fromtype" value="' . dol_escape_htmltag($quickControlMetadata['link_name']) . '">';
print '<input type="hidden" name="fromid" value="' . ((int) $object->id) . '">';

print '<img class="digiquali-quick-control__logo" src="' . dol_buildpath('/digiquali/img/digiquali_color.svg', 1) . '" alt="DigiQuali">';
print '<span class="digiquali-quick-control__separator">|</span>';

// Required with an empty first choice: the stylesheet greys out the "+" as long as no model is chosen
print '<select id="' . $quickControlSelectId . '" name="fk_sheet" class="digiquali-quick-control__sheet minwidth150 maxwidth250" required>';
print '<option value="">' . $langs->trans('Sheet') . '</option>';
foreach ($quickControlSheets as $quickControlSheet) {
    print '<option value="' . ((int) $quickControlSheet->id) . '">' . dol_escape_htmltag($quickControlSheet->label) . '</option>';
}
print '</select>';
print ajax_combobox($quickControlSelectId);

print '<button type="submit" class="digiquali-quick-control__add" title="' . dol_escape_htmltag($langs->trans('NewControl')) . '">';
print '<i class="fas fa-plus-circle"></i>';
print '</button>';
print '</form>';

print '</td></tr>';
