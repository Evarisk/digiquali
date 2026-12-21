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
 * \file    core/tpl/actions/digiquali_media_block_actions.tpl.php
 * \ingroup digiquali
 * \brief   Actions posted by the Saturne media block (js/modules/mediaBlock.js).
 *
 * The block posts on document.URL with action=uploadPhoto|linkPhoto|uploadFile|deletePhoto|deleteFile, and
 * add_audio|delete_audio for the voice messages, and replays the HTML of the response, so every page hosting the
 * block must handle these actions and must NOT redirect. Shared by the control and survey cards, the PWA answer
 * screen and the public answer page.
 *
 * The following vars must be defined:
 * Global     : $conf, $db, $langs, $user
 * Parameters : $action
 * Objects    : $object (Control or Survey the page shows)
 */

require_once __DIR__ . '/../../../lib/digiquali_answer.lib.php';

// The folder is posted by the block: only the ones the page shows for its object are worked on
if (!digiquali_answer_media_dir_is_allowed($object, $action, defined('NOLOGIN'))) {
    return;
}

// Photos sent or taken from the media library, and voice messages recorded or removed: the actions of Saturne shared
// by every media block, so a photo gets the same thumbs, the same checks and joins the media library of DigiQuali as
// everywhere else, and a voice message is stored under its real format
if (in_array($action, ['uploadPhoto', 'linkPhoto', 'add_audio', 'delete_audio'], true)) {
    require_once DOL_DOCUMENT_ROOT . '/core/lib/images.lib.php';
    dol_include_once('/saturne/lib/medias.lib.php');

    require dol_buildpath('/saturne/core/tpl/actions/media_block_actions.tpl.php');
}

// Action to upload a document into the answer (controldet) linked files via the media block AJAX upload
if ($action == 'uploadFile' && !empty($conf->global->MAIN_UPLOAD_DOC)) {
    $fkControl  = GETPOSTINT('fk_control');
    $fkQuestion = GETPOSTINT('fk_question');

    if ($fkControl > 0 && $fkQuestion > 0) {
        // Resolve the answer line; create it on the fly so a document can be attached before answering
        $answerLine = new ControlLine($db);
        $resLines   = $answerLine->fetchFromParentWithQuestion($fkControl, $fkQuestion);
        if (is_array($resLines) && !empty($resLines)) {
            $answerLine = array_shift($resLines);
        } else {
            $answerLine->fk_control    = $fkControl;
            $answerLine->fk_question   = $fkQuestion;
            $answerLine->status        = ControlLine::STATUS_VALIDATED;
            $answerLine->date_creation = dol_now();
            $answerLine->create($user);
        }

        if ($answerLine->id > 0) {
            $uploadedFiles = isset($_FILES['userfile']) ? $_FILES['userfile'] : [];
            $invalidFile   = false;
            $invalidName   = '';

            if (!empty($uploadedFiles['tmp_name'])) {
                $forbiddenExt  = ['html', 'htm', 'xhtml', 'shtml', 'svg', 'svgz', 'xml', 'xsl', 'js', 'mjs', 'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'pht', 'sh', 'bash', 'ksh', 'pl', 'py', 'cgi', 'bat', 'cmd', 'exe', 'com', 'swf', 'hta', 'vbs', 'ps1'];
                $forbiddenMime = ['text/html', 'image/svg+xml', 'application/xhtml+xml', 'text/xml', 'application/xml', 'text/javascript', 'application/javascript', 'application/x-httpd-php', 'text/x-php', 'application/x-sh', 'application/x-msdownload', 'application/x-executable', 'application/x-csh', 'application/x-bat'];

                $tmpNames  = is_array($uploadedFiles['tmp_name']) ? $uploadedFiles['tmp_name'] : [$uploadedFiles['tmp_name']];
                $origNames = is_array($uploadedFiles['name']) ? $uploadedFiles['name'] : [$uploadedFiles['name']];

                foreach ($tmpNames as $key => $tmpName) {
                    if (empty($tmpName)) {
                        continue;
                    }

                    $origName = (string) ($origNames[$key] ?? '');
                    $nameParts = explode('.', strtolower($origName));
                    array_shift($nameParts);

                    $finfo    = new finfo(FILEINFO_MIME_TYPE);
                    $mimeType = $finfo->file($tmpName);

                    if (array_intersect($nameParts, $forbiddenExt) || in_array($mimeType, $forbiddenMime, true) || strpos($mimeType, 'text/html') === 0 || strpos($mimeType, 'image/svg+xml') === 0) {
                        $invalidFile = true;
                        $invalidName = $origName;
                        break;
                    }
                }
            }

            if ($invalidFile) {
                $langs->load('errors');
                setEventMessages($langs->trans('ErrorFilenameExtensionNotAllowed', $invalidName), null, 'errors');
            } else {
                $uploadDir = $conf->digiquali->dir_output . '/controldet/' . dol_sanitizeFileName($answerLine->ref);
                if (!dol_is_dir($uploadDir)) {
                    dol_mkdir($uploadDir);
                }

                $allowOverwrite = GETPOSTINT('overwrite') ? 1 : 0;
                dol_add_file_process($uploadDir, $allowOverwrite, 1, 'userfile', '', null, '', 1);
            }
        }
    }
}

// Action to delete a document from the answer (controldet) linked files via the media block AJAX upload
// deleteFile = remove an attached document ; deletePhoto = remove an answer photo (same file-removal logic)
if ($action == 'deleteFile' || $action == 'deletePhoto') {
    $uploadModuleName = GETPOST('module_name', 'alpha');
    $uploadSubDir     = GETPOST('sub_dir', 'alpha');
    $fileName         = dol_sanitizeFileName(GETPOST('filename', 'alpha'));

    if (!empty($uploadModuleName) && !empty($fileName) && !empty($uploadSubDir) && strpos($uploadSubDir, '..') === false) {
        $uploadModuleNameLowerCase = dol_strtolower($uploadModuleName);
        $uploadDir                 = !empty($conf->$uploadModuleNameLowerCase->dir_output)
            ? $conf->$uploadModuleNameLowerCase->dir_output
            : $conf->ecm->dir_output . '/' . $uploadModuleNameLowerCase;
        $uploadDir                .= '/' . $uploadSubDir;

        $filePath = $uploadDir . '/' . $fileName;
        if (dol_is_file($filePath)) {
            dol_delete_file($filePath);
        }
    }
}
