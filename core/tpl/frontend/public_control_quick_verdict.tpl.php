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
 * \brief   Quick verdict of the public control page: a photo, a voice message and the big OK / KO buttons, which
 *          control the object with its default sheet.
 */

/**
 * The following vars must be defined:
 * Variable : $langs, $linkedObject, $quickVerdictSheet, $quickVerdictFromType
 */

// Once created, the control opens on the answer screen of the PWA, which then brings back to this page ?>
<form class="public-control-quick-verdict" method="POST" action="<?php echo dol_buildpath('/digiquali/view/frontend/pwa_control_create.php', 1); ?>" enctype="multipart/form-data">
    <input type="hidden" name="token" value="<?php echo newToken(); ?>">
    <input type="hidden" name="action" value="quickverdict">
    <input type="hidden" name="fromtype" value="<?php echo dol_escape_htmltag($quickVerdictFromType); ?>">
    <input type="hidden" name="fromid" value="<?php echo (int) $linkedObject->id; ?>">
    <input type="hidden" name="backtopage" value="<?php echo dol_escape_htmltag($_SERVER['REQUEST_URI']); ?>">

    <div class="public-control-quick-verdict__header">
        <div class="public-control-quick-verdict__title"><?php echo $langs->transnoentities('QuickVerdict'); ?></div>
        <div class="public-control-quick-verdict__sheet"><i class="fas fa-list"></i> <?php echo dol_escape_htmltag($quickVerdictSheet->label ?: $quickVerdictSheet->ref); ?></div>
    </div>

    <div class="public-control-quick-verdict__medias">
        <label class="public-control-quick-verdict__media public-control-quick-verdict__photo">
            <input type="file" name="quick_verdict_photo" accept="image/*" capture="environment">
            <img class="public-control-quick-verdict__photo-preview" alt="" hidden>
            <i class="fas fa-camera"></i>
            <span><?php echo $langs->transnoentities('QuickVerdictPhoto'); ?></span>
        </label>

        <?php // Shown by the script only, when the browser can record into the form ?>
        <button type="button" class="public-control-quick-verdict__media public-control-quick-verdict__audio" hidden
            data-label-start="<?php echo dol_escape_htmltag($langs->transnoentities('QuickVerdictAudio')); ?>"
            data-label-stop="<?php echo dol_escape_htmltag($langs->transnoentities('QuickVerdictAudioStop')); ?>"
            data-label-again="<?php echo dol_escape_htmltag($langs->transnoentities('QuickVerdictAudioAgain')); ?>"
            data-label-denied="<?php echo dol_escape_htmltag($langs->transnoentities('QuickVerdictAudioDenied')); ?>">
            <i class="fas fa-microphone"></i>
            <span class="public-control-quick-verdict__audio-label"><?php echo $langs->transnoentities('QuickVerdictAudio'); ?></span>
        </button>
        <input type="file" name="quick_verdict_audio" class="public-control-quick-verdict__audio-input" hidden>
    </div>
    <audio class="public-control-quick-verdict__audio-preview" controls hidden></audio>

    <div class="public-control-quick-verdict__buttons">
        <button type="submit" name="verdict" value="ok" class="public-control-quick-verdict__button public-control-quick-verdict__button--ok">
            <i class="fas fa-check"></i>
            <span><?php echo $langs->transnoentities('QuickVerdictOk'); ?></span>
        </button>
        <button type="submit" name="verdict" value="ko" class="public-control-quick-verdict__button public-control-quick-verdict__button--ko">
            <i class="fas fa-times"></i>
            <span><?php echo $langs->transnoentities('QuickVerdictKo'); ?></span>
        </button>
    </div>

    <div class="public-control-quick-verdict__help"><?php echo $langs->transnoentities('QuickVerdictHelp'); ?></div>
</form>
