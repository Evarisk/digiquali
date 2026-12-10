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
 * \file    lib/digiquali_question.lib.php
 * \ingroup digiquali
 * \brief   Library files with common functions for Question.
 */

// Load Saturne libraries.
dol_include_once('/saturne/lib/object.lib.php');

/**
 * Prepare array of tabs for question.
 *
 * @param  Question $object Question object.
 * @return array            Array of tabs.
 * @throws Exception
 */
function question_prepare_head(Question $object): array
{
    return saturne_object_prepare_head($object);
}

/**
 * Render the help of the question types whose answer works unlike a choice, to print under the type selector
 *
 * One block per such type, the one of the picked type shown : question.js swaps them when another type is picked
 *
 * @param  string $selectedType Type picked on the form, or type of the question
 * @return string               HTML output
 */
function digiquali_question_type_help(string $selectedType): string
{
    global $langs;

    $typeHelps = [Question::TYPE_PHOTO_MULTIPLE => 'PhotoMultipleTypeHelp'];

    $out = '';
    foreach ($typeHelps as $type => $helpKey) {
        $out .= '<div class="question-type-help opacitymedium' . ($type == $selectedType ? '' : ' hidden') . '" data-question-type="' . dol_escape_htmltag($type) . '">';
        $out .= '<i class="fas fa-info-circle" aria-hidden="true"></i> ' . $langs->trans($helpKey);
        $out .= '</div>';
    }

    return $out;
}

/**
 * Folder where the example photos of a question being created wait, relative to the DigiQuali folder: the question has
 * no reference yet, the folder belongs to the session (a fixed one was shared by every user creating a question)
 *
 * @param  string $photoType photo_ok or photo_ko
 * @return string            Folder
 * @throws Exception
 */
function digiquali_question_creation_sub_dir(string $photoType): string
{
    dol_include_once('/saturne/lib/medias.lib.php');

    return 'question/tmp/' . saturne_get_upload_token('digiquali_question_creation') . '/' . $photoType;
}

/**
 * Folder of the example photos of a question (photo_ok, photo_ko), relative to the DigiQuali folder
 *
 * @param  Question $question  Question, not created yet on the creation form
 * @param  string   $photoType photo_ok or photo_ko
 * @return string              Folder
 * @throws Exception
 */
function digiquali_question_photo_sub_dir(Question $question, string $photoType): string
{
    if ($question->id > 0) {
        return 'question/' . dol_sanitizeFileName($question->ref) . '/' . $photoType;
    }

    return digiquali_question_creation_sub_dir($photoType);
}

/**
 * Saturne media block of the example photos of a question: the camera, the device, the media library of DigiQuali and
 * the photo editor, which also tells which photo the question shows (photo_ok / photo_ko field)
 *
 * @param  Question $question  Question, not created yet on the creation form
 * @param  string   $photoType photo_ok or photo_ko
 * @param  bool     $canAdd    True when photos can be added to the question
 * @return string              HTML of the block
 * @throws Exception
 */
function digiquali_question_media_block(Question $question, string $photoType, bool $canAdd): string
{
    global $conf;

    require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
    dol_include_once('/saturne/lib/medias.lib.php');

    $subDir = digiquali_question_photo_sub_dir($question, $photoType);

    // The block creates its folder as soon as it is displayed: looking at a question must not leave empty folders behind
    $missingDirs = [];
    for ($dir = $conf->digiquali->multidir_output[$conf->entity] . '/' . $subDir; !dol_is_dir($dir) && $dir !== dirname($dir); $dir = dirname($dir)) {
        $missingDirs[] = $dir;
    }

    $options = [
        'show_photo'   => true,
        'show_audio'   => false,
        'show_file'    => false,
        'show_upload'  => $canAdd,
        'show_library' => true,
    ];
    // A created question says which of its photos it shows, the editor lets another one be picked
    if ($question->id > 0) {
        $options['object']         = $question;
        $options['object_subtype'] = $photoType;
    }

    $block = saturne_render_media_block('digiquali', $subDir, str_replace('_', '-', $photoType), '', $options);

    foreach ($missingDirs as $missingDir) {
        dol_delete_dir($missingDir, 1);
    }

    return $block;
}

/**
 * Photo added, taken from the media library or removed from a media block of the example photos of a question: the
 * Saturne media block posts on the page and expects itself back, refreshed. The folder comes from the browser, so only
 * those of the question are writable.
 *
 * A refused action sends the block back unchanged.
 *
 * @param  Question $question  Question of the card, not created yet on the creation form
 * @param  string   $action    Requested action: anything but uploadPhoto, linkPhoto and deletePhoto returns at once
 * @param  bool     $canAdd    True when photos can be added to the question
 * @param  bool     $canDelete True when photos can be removed from the question
 * @return void                Ends the request when it handled the action
 * @throws Exception
 */
function digiquali_question_media_actions(Question $question, string $action, bool $canAdd, bool $canDelete): void
{
    global $conf, $db, $langs, $user;

    if (!in_array($action, ['uploadPhoto', 'linkPhoto', 'deletePhoto'], true) || GETPOST('module_name', 'alpha') !== 'digiquali') {
        return;
    }

    $photoType = '';
    foreach (['photo_ok', 'photo_ko'] as $type) {
        if (GETPOST('sub_dir', 'alphanohtml') === digiquali_question_photo_sub_dir($question, $type)) {
            $photoType = $type;
        }
    }
    if ($photoType === '') {
        http_response_code(403);
        exit;
    }

    if ($action == 'deletePhoto' ? $canDelete : $canAdd) {
        require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
        require_once DOL_DOCUMENT_ROOT . '/core/lib/images.lib.php';
        dol_include_once('/saturne/lib/medias.lib.php');

        // Writes the photo with its thumbs and puts it in the library, copies it from the library, or removes it
        require dol_buildpath('/saturne/core/tpl/actions/media_block_actions.tpl.php');

        // The answers, the documents and the lists show the photo the question names: it must be one still in its folder
        $photoDir = $conf->digiquali->multidir_output[$conf->entity] . '/' . digiquali_question_photo_sub_dir($question, $photoType);
        if ($question->id > 0 && saturne_favorite_media_needs_update($question, $photoType, $photoDir)) {
            $favoritePhoto = '';
            foreach (dol_dir_list($photoDir, 'files', 0, '', '(\.meta|_preview.*\.png)$', 'date', SORT_DESC) as $photo) {
                if (image_format_supported($photo['name']) >= 0) {
                    $favoritePhoto = $photo['name'];
                    break;
                }
            }

            if ($favoritePhoto != $question->$photoType) {
                $question->setValueFrom($photoType, $favoritePhoto, '', null, 'text', '', $user);
                $question->$photoType = $favoritePhoto;
            }
        }
    }

    print digiquali_question_media_block($question, $photoType, $canAdd);
    exit;
}

/**
 * Move the example photos sent on the creation form under the reference of the question just created, the most recent
 * one of each type becoming the one the question shows, then forget the waiting folder
 *
 * @param  Question $question Question just created
 * @param  User     $user     User creating it
 * @return void
 * @throws Exception
 */
function digiquali_question_move_creation_photos(Question $question, User $user): void
{
    global $conf;

    require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
    require_once DOL_DOCUMENT_ROOT . '/core/lib/images.lib.php';
    dol_include_once('/saturne/lib/medias.lib.php');

    $digiQualiDir = $conf->digiquali->multidir_output[$conf->entity];

    foreach (['photo_ok', 'photo_ko'] as $photoType) {
        $waitingDir = $digiQualiDir . '/' . digiquali_question_creation_sub_dir($photoType);
        $photoDir   = $digiQualiDir . '/' . digiquali_question_photo_sub_dir($question, $photoType);
        $favorite   = '';

        foreach (dol_dir_list($waitingDir, 'files', 0, '', '(\.meta|_preview.*\.png)$', 'date', SORT_DESC) as $photo) {
            if (image_format_supported($photo['name']) < 0) {
                continue;
            }

            dol_mkdir($photoDir);
            if (!dol_move($photo['fullname'], $photoDir . '/' . $photo['name'], '0', 1, 0, 0)) {
                continue;
            }

            // The thumbs stay in the waiting folder: built again next to the photo, as the media block does
            foreach (['mini', 'small', 'medium', 'large'] as $size) {
                saturne_vignette($photoDir . '/' . $photo['name'], getDolGlobalInt('SATURNE_MEDIA_MAX_WIDTH_' . dol_strtoupper($size)), getDolGlobalInt('SATURNE_MEDIA_MAX_HEIGHT_' . dol_strtoupper($size)), '_' . $size);
            }

            if ($favorite === '') {
                $favorite = $photo['name'];
            }
        }

        if ($favorite !== '') {
            $question->setValueFrom($photoType, $favorite, '', null, 'text', '', $user);
            $question->$photoType = $favorite;
        }
    }

    saturne_invalidate_upload_token('digiquali_question_creation', 'digiquali', 'question/tmp');
}
