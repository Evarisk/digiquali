<?php
/* Copyright (C) 2026 EVARISK <technique@evarisk.com>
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
 * \file    core/tpl/frontend/pwa_answer_control_medias.tpl.php
 * \ingroup digiquali
 * \brief   Photos, voice messages and comment of a control on the PWA answer screen, under its header : those of the
 *          quick verdict of the public control page show there, and more can be added until the control is locked.
 */

/**
 * The following vars must be defined:
 * Global  : $langs
 * Objects : $object (Control)
 * Variable: $canEditControlMedias, $controlNoteText (public note as plain text)
 */

// The photos in the folder of the photo of the control, the voice messages in its documents, as the quick verdict
// stores them. The audio part of the Saturne block always offers to record : read only, it is hidden by the style
$controlMediasClass = 'pwa-answer-control-medias' . ($canEditControlMedias ? '' : ' pwa-answer-control-medias--readonly'); ?>
<div class="<?php echo $controlMediasClass; ?>">
    <div class="pwa-answer-control-medias__title"><i class="fas fa-camera"></i> <?php echo $langs->transnoentities('ControlMediasAndComment'); ?></div>

    <div class="pwa-answer-control-medias__blocks">
        <?php echo saturne_render_media_block('digiquali', digiquali_control_photo_sub_dir($object), 'control-photo', '', ['show_photo' => true, 'show_audio' => false, 'show_upload' => $canEditControlMedias]);
        echo saturne_render_media_block('digiquali', 'control/' . dol_sanitizeFileName($object->ref), 'control-audio', '', ['show_photo' => false, 'show_audio' => true, 'show_upload' => $canEditControlMedias]); ?>
    </div>

    <?php // Saved as it is typed, and with the answers when the page is sent ?>
    <textarea name="note_public" class="pwa-answer-control-medias__comment" rows="2"
        placeholder="<?php echo dol_escape_htmltag($langs->transnoentities('ControlNotePlaceholder')); ?>"
        aria-label="<?php echo dol_escape_htmltag($langs->transnoentities('ControlNotePlaceholder')); ?>"
        data-save-url="<?php echo dol_escape_htmltag($_SERVER['PHP_SELF'] . '?id=' . $object->id . '&object_type=' . $object->element); ?>"
        data-label-saved="<?php echo dol_escape_htmltag($langs->transnoentities('ControlNoteSaved')); ?>"
        <?php echo $canEditControlMedias ? '' : 'readonly'; ?>><?php echo dol_escape_htmltag($controlNoteText); ?></textarea>
    <div class="pwa-answer-control-medias__state" aria-live="polite"></div>
</div>
