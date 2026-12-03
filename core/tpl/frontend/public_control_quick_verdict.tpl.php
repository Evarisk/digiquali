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
 * \file    core/tpl/frontend/public_control_quick_verdict.tpl.php
 * \ingroup digiquali
 * \brief   Quick verdict of the public control page: photos and voice messages (Saturne media block), a comment and
 *          the big OK / KO buttons, which control the object with its default sheet.
 */

/**
 * The following vars must be defined:
 * Variable : $langs, $linkedObject, $quickVerdictSheet, $quickVerdictFromType, $quickVerdictSubDir
 */

// A section of the page like the next control: its title, then a card ?>
<div class="pwa-section">
    <h2 class="pwa-section-title">
        <i class="fas fa-bolt"></i> <?php echo $langs->transnoentities('QuickVerdict'); ?>
        <span class="public-control-quick-verdict__sheet"><i class="fas fa-list"></i> <?php echo dol_escape_htmltag($quickVerdictSheet->label ?: $quickVerdictSheet->ref); ?></span>
    </h2>

    <div class="public-control-quick-verdict">
        <?php // The Saturne media block sends each photo and voice message at once: it sits outside the form, which would post its file fields again ?>
        <div class="public-control-quick-verdict__medias">
            <?php echo saturne_render_media_block('digiquali', $quickVerdictSubDir, 'quick-verdict', '', ['show_photo' => true, 'show_audio' => true, 'show_gallery' => true, 'show_upload' => true]);
            // The block hands each photo over to the Saturne editor before sending it
            echo saturne_photo_editor_modal(); ?>
        </div>

        <?php // Once created, the control opens on the answer screen of the PWA, which then brings back to this page ?>
        <form class="public-control-quick-verdict__form" method="POST" action="<?php echo dol_buildpath('/digiquali/view/frontend/pwa_control_create.php', 1); ?>">
            <input type="hidden" name="token" value="<?php echo newToken(); ?>">
            <input type="hidden" name="action" value="quickverdict">
            <input type="hidden" name="fromtype" value="<?php echo dol_escape_htmltag($quickVerdictFromType); ?>">
            <input type="hidden" name="fromid" value="<?php echo (int) $linkedObject->id; ?>">
            <input type="hidden" name="backtopage" value="<?php echo dol_escape_htmltag($_SERVER['REQUEST_URI']); ?>">

            <textarea name="quick_verdict_comment" class="public-control-quick-verdict__comment" rows="2" placeholder="<?php echo dol_escape_htmltag($langs->transnoentities('QuickVerdictComment')); ?>" aria-label="<?php echo dol_escape_htmltag($langs->transnoentities('QuickVerdictComment')); ?>"></textarea>

            <?php // Icons only, the label in the tooltip and for screen readers: compliant with its OK / KO questions
            // answered, compliant with nothing answered, not compliant with its OK / KO questions answered
            $quickVerdictButtons = [
                'ok'      => ['icon' => 'fa-check-double', 'class' => 'ok', 'label' => 'QuickVerdictOkPrefilled'],
                'okblank' => ['icon' => 'fa-check', 'class' => 'ok-blank', 'label' => 'QuickVerdictOkBlank'],
                'ko'      => ['icon' => 'fa-times', 'class' => 'ko', 'label' => 'QuickVerdictKoPrefilled']
            ]; ?>
            <div class="public-control-quick-verdict__buttons">
                <?php foreach ($quickVerdictButtons as $quickVerdictValue => $quickVerdictButton) {
                    $quickVerdictLabel = dol_escape_htmltag($langs->transnoentities($quickVerdictButton['label'])); ?>
                    <button type="submit" name="verdict" value="<?php echo $quickVerdictValue; ?>" class="public-control-quick-verdict__button public-control-quick-verdict__button--<?php echo $quickVerdictButton['class']; ?>" title="<?php echo $quickVerdictLabel; ?>" aria-label="<?php echo $quickVerdictLabel; ?>">
                        <i class="fas <?php echo $quickVerdictButton['icon']; ?>"></i>
                    </button>
                <?php } ?>
            </div>

            <div class="public-control-quick-verdict__help"><?php echo $langs->transnoentities('QuickVerdictHelp'); ?></div>
        </form>
    </div>
</div>
