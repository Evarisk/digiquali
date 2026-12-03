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
 * \file    core/tpl/frontend/pwa_control_verdict.tpl.php
 * \ingroup digiquali
 * \brief   End of a control on the PWA : fit / unfit, then a sheet that validates, signs and locks it.
 *
 * Printed in the summary of the answer wizard, inside its form. A choice opens the sheet, which posts the verdict, the
 * signature of the user when the lock waits for it, and validate_object for a control still to validate.
 *
 * The following vars must be defined:
 * Global     : $db, $langs, $user
 * Objects    : $object (Control)
 * Parameters : $mustSign True when the user still has to sign the control
 */

dol_include_once('/saturne/class/saturnesignature.class.php');

// Another attendant who has not signed holds the lock : the control then stays validated with its verdict
$verdictSignatory       = new SaturneSignature($db, 'digiquali', $object->element);
$verdictSignatories     = $verdictSignatory->fetchSignatories($object->id, $object->element);
$otherSignaturesPending = false;
if (is_array($verdictSignatories)) {
    foreach ($verdictSignatories as $verdictAttendant) {
        $isCurrentUser = $verdictAttendant->element_type == 'user' && (int) $verdictAttendant->element_id === (int) $user->id;
        if (!$isCurrentUser && $verdictAttendant->isAwaitingSignature()) {
            $otherSignaturesPending = true;
            break;
        }
    }
}
?>
<div class="answer-wizard__verdict">
    <div class="answer-wizard__verdict-title"><?php echo $langs->trans('PwaControlVerdictTitle'); ?></div>
    <div class="answer-wizard__verdict-choices">
        <?php
        // A control created by the quick verdict of the public page already holds one : it is shown, the user still chooses
        foreach ([1 => ['fit', 'check', 'PwaControlFit'], 2 => ['unfit', 'times', 'PwaControlUnfit']] as $verdictValue => $verdictChoice) {
            $isCurrentVerdict = (int) $object->verdict === $verdictValue;
            print '<button type="button" class="answer-wizard__verdict-choice answer-wizard__verdict-choice--' . $verdictChoice[0] . ($isCurrentVerdict ? ' answer-wizard__verdict-choice--current' : '') . '" data-verdict="' . $verdictValue . '" aria-pressed="' . ($isCurrentVerdict ? 'true' : 'false') . '">';
            print '<i class="fas fa-' . $verdictChoice[1] . '"></i> ' . $langs->trans($verdictChoice[2]);
            print '</button>';
        }
        ?>
    </div>
</div>

<div class="answer-wizard__confirm answer-wizard__verdict-sheet" data-verdict="" hidden>
    <div class="answer-wizard__picker-backdrop answer-wizard__confirm-close"></div>
    <div class="answer-wizard__picker-sheet">
        <div class="answer-wizard__picker-title">
            <span class="answer-wizard__verdict-sheet-title answer-wizard__verdict-sheet-title--fit"><i class="fas fa-check-circle"></i> <?php echo $langs->trans('PwaControlFitTitle'); ?></span>
            <span class="answer-wizard__verdict-sheet-title answer-wizard__verdict-sheet-title--unfit"><i class="fas fa-times-circle"></i> <?php echo $langs->trans('PwaControlUnfitTitle'); ?></span>
        </div>
        <p class="answer-wizard__confirm-text"
           data-pattern="<?php echo dol_escape_htmltag($langs->transnoentities('PwaControlVerdictText', '%COUNT%', '%TOTAL%')); ?>"></p>
        <p class="answer-wizard__verdict-warning answer-wizard__verdict-warning--unfit">
            <i class="fas fa-exclamation-triangle"></i> <?php echo $langs->trans('BeCarefullVerdictKO'); ?>
        </p>
        <?php if ($otherSignaturesPending) { ?>
            <p class="answer-wizard__verdict-warning">
                <i class="fas fa-info-circle"></i> <?php echo $langs->trans('PwaControlOtherSignaturesPending'); ?>
            </p>
        <?php } ?>

        <?php if ($mustSign) { ?>
            <div class="answer-wizard__signature">
                <div class="answer-wizard__signature-label"><?php echo $langs->trans('PwaControlYourSignature'); ?></div>
                <div class="answer-wizard__signature-pad">
                    <canvas class="answer-wizard__signature-canvas"></canvas>
                    <button type="button" class="answer-wizard__signature-erase" aria-label="<?php echo dol_escape_htmltag($langs->trans('ClearSignature')); ?>">
                        <i class="fas fa-eraser"></i>
                    </button>
                </div>
                <input type="hidden" name="controller_signature" value="">
            </div>
        <?php } ?>

        <input type="hidden" name="verdict" value="">
        <div class="answer-wizard__confirm-actions">
            <button type="button" class="answer-wizard__button answer-wizard__button--ghost answer-wizard__confirm-close">
                <?php echo $langs->trans('Cancel'); ?>
            </button>
            <button type="submit" name="validate_object" value="1" class="answer-wizard__button answer-wizard__button--primary answer-wizard__verdict-submit"<?php echo $mustSign ? ' disabled' : ''; ?>>
                <?php echo $langs->trans($otherSignaturesPending ? 'Validate' : 'PwaControlValidateAndLock'); ?>
            </button>
        </div>
    </div>
</div>
