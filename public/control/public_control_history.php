<?php
/* Copyright (C) 2022-2025 EVARISK <technique@evarisk.com>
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
 * \file    public/control/public_control_history.php
 * \ingroup digiquali
 * \brief   Public page to view control history
 */

if (!defined('NOTOKENRENEWAL')) {
    define('NOTOKENRENEWAL', 1);
}
if (!defined('NOREQUIREMENU')) {
    define('NOREQUIREMENU', 1);
}
if (!defined('NOREQUIREHTML')) {
    define('NOREQUIREHTML', 1);
}
if (!defined('NOLOGIN')) {     // This means this output page does not require to be logged
    define('NOLOGIN', 1);
}
if (!defined('NOCSRFCHECK')) { // We accept to go on this page from external website
    define('NOCSRFCHECK', 1);
}
if (!defined('NOIPCHECK')) {   // Do not check IP defined into conf $dolibarr_main_restrict_ip
    define('NOIPCHECK', 1);
}
if (!defined('NOBROWSERNOTIF')) {
    define('NOBROWSERNOTIF', 1);
}

// Better performance by disabling some features not used in this page
if (!defined('DISABLE_CKEDITOR')) {
    define('DISABLE_CKEDITOR', 1);
}
if (!defined('DISABLE_JQUERY_TABLEDND')) {
    define('DISABLE_JQUERY_TABLEDND', 1);
}
if (!defined('DISABLE_JS_GRAPH')) {
    define('DISABLE_JS_GRAPH', 1);
}
if (!defined('DISABLE_MULTISELECT')) {
    define('DISABLE_MULTISELECT', 1);
}

// Load DigiQuali environment
if (file_exists('../../digiquali.main.inc.php')) {
    require_once __DIR__ . '/../../digiquali.main.inc.php';
} elseif (file_exists('../../../digiquali.main.inc.php')) {
    require_once __DIR__ . '/../../../digiquali.main.inc.php';
} else {
    die('Include of digiquali main fails');
}

// Load Dolibarr libraries
require_once DOL_DOCUMENT_ROOT . '/product/stock/class/productlot.class.php';

// Load DigiQuali libraries
require_once __DIR__ . '/../../class/control.class.php';
require_once __DIR__ . '/../../class/sheet.class.php';
require_once __DIR__ . '/../../lib/digiquali_sheet.lib.php';
require_once __DIR__ . '/../../lib/digiquali_control.lib.php';

// Global variables definitions
global $conf, $db, $hookmanager, $langs;

// Better performance by disabling some features not used in this page provide by conf
if (isModEnabled('multicompany')) {
    unset($conf->modules_parts['css']['multicompany']); // To avoid loading multicompany CSS
    unset($conf->modules_parts['js']['multicompany']);  // To avoid loading multicompany JS
}

if (isModEnabled('saturne')) {
    unset($conf->modules_parts['css']['saturne']); // To avoid loading saturne CSS
    unset($conf->modules_parts['js']['saturne']);  // To avoid loading saturne JS
}

// Load translation files required by the page
saturne_load_langs();

// Get parameters
$trackId = GETPOST('track_id', 'alpha');
$action  = GETPOST('action', 'aZ09');
$entity  = GETPOSTINT('entity');
$route   = GETPOSTISSET('route') ? GETPOST('route') : 'linkedObjectAndControl';

// Initialize technical objects
$object = new Control($db);
$sheet  = new Sheet($db);
$user   = new User($db);

// Not the saturnepublicinterface context: Saturne prints the company logo there, already in the header of this page
$hookmanager->initHooks(['publiccontrol']); // Note that conf->hooks_modules contains array

// Load user
if (!isset($_SESSION['dol_login'])) {
    $user->loadDefaultValues();
} else {
    $user->fetch('', $_SESSION['dol_login'], '', 1);
    $user->getrights();
}

// Load entity: the entity of the link is a number, without one the page keeps the setup of the current entity
if (!isModEnabled('multicompany') || $entity <= 0) {
    $entity = $conf->entity;
}
$conf->setEntityValues($db, $entity);

// Load linkable elements
$linkableElements = saturne_get_objects_metadata();

// Load object: the track id carries the element and the id of the controlled object. It comes from the URL of a
// public page, so it is decoded defensively and only a Dolibarr object can be instantiated from it. Signed track ids
// are base64 "URL safe" (- and _), the former unsigned ones plain base64: both decode once - and _ are put back
$objectData = json_decode((string) base64_decode(strtr($trackId, '-_', '+/'), true));
$objectType = (is_object($objectData) && isset($objectData->type) && is_string($objectData->type)) ? $objectData->type : '';
$objectId   = (is_object($objectData) && isset($objectData->id)) ? (int) $objectData->id : 0;
$objectKey  = (is_object($objectData) && isset($objectData->key) && is_string($objectData->key)) ? $objectData->key : '';

if ($objectType === '' || $objectId <= 0 || !class_exists($objectType) || !is_subclass_of($objectType, 'CommonObject')) {
    httponly_accessforbidden($langs->trans('ErrorRecordNotFound'), 404);
}

// Without its key, a track id can be guessed from one object to the next: only a signed one opens the page, apart
// from the links that were not guessed (see digiquali_public_control_unsigned_allowed())
$isSigned = $objectKey !== '' && hash_equals(digiquali_public_control_key($objectType, $objectId), $objectKey);
if (!$isSigned && !digiquali_public_control_unsigned_allowed($trackId, $user)) {
    httponly_accessforbidden($langs->trans('ErrorRecordNotFound'), 404);
}

$linkedObject = new $objectType($db);
if ($linkedObject->fetch($objectId) <= 0) {
    httponly_accessforbidden($langs->trans('ErrorRecordNotFound'), 404);
}

// The registry of Saturne is keyed by type (thirdparty, productlot...), not by element (societe...): look the
// entry up by key, then by class. An object missing from the registry keeps an empty entry, its optional parts
// (picto, parent object) being skipped
$linkableElement     = $linkableElements[$linkedObject->element] ?? [];
$linkableElementType = !empty($linkableElement) ? $linkedObject->element : '';
if (empty($linkableElement)) {
    foreach ($linkableElements as $type => $metadata) {
        if (isset($metadata['class_name']) && strcasecmp($metadata['class_name'], get_class($linkedObject)) === 0) {
            $linkableElement     = $metadata;
            $linkableElementType = $type;
            break;
        }
    }
}
$linkedObject->fetchObjectLinked($objectId, $linkedObject->element, null, 'digiquali_control');

// Routes to display different views
$routes = [
    'linkedObjectAndControl' => '/../../core/tpl/frontend/linked_object_and_control_frontend_view.tpl.php',
    'controlList'            => '/../../core/tpl/frontend/control_item_frontend_view.tpl.php',
    'controlDocumentation'   => '/../../core/tpl/frontend/control_documentation_frontend_view.tpl.php'
];
$defaultRoute = 'linkedObjectAndControl';
$externals    = [];

// Quick verdict: the big OK / KO buttons, for a logged in user allowed to control, once the object has a default sheet
// (its own, else the one of its type in the sheet setup). The creation page finds the object from its link name. The
// photos and voice messages, taken through the Saturne media block before the control exists, wait in a folder of the
// session and the object
$quickVerdictSheet    = null;
$quickVerdictSubDir   = '';
$quickVerdictFromType = $linkableElement['link_name'] ?? '';
if ($linkableElementType !== '' && $quickVerdictFromType !== '' && $user->hasRight('digiquali', 'control', 'write')) {
    $quickVerdictSheet = digiquali_get_default_control_sheet($linkedObject, $linkableElementType);
    if ($quickVerdictSheet !== null) {
        $quickVerdictSubDir = digiquali_quick_verdict_sub_dir($linkableElementType, $linkedObject->id);
    }
}

/*
 * Actions
 */

// The media block posts on the page and expects itself back. This page opens without login: only the waiting folder
// of the quick verdict is writable, by the user allowed to control, with the token of the page
if (in_array($action, ['uploadPhoto', 'deletePhoto', 'add_audio', 'delete_audio'], true)) {
    if ($quickVerdictSubDir !== '' && GETPOST('module_name', 'alpha') === 'digiquali' && GETPOST('sub_dir', 'alphanohtml') === $quickVerdictSubDir && GETPOST('token', 'alpha') === newToken()) {
        require dol_buildpath('/saturne/core/tpl/actions/media_block_actions.tpl.php');
    }
    $action = '';
}

$parameters = ['trackId' => $trackId, 'entity' => $entity, 'linkedObject' => $linkedObject, 'linkableElements' => $linkableElements, 'linkableElement' => $linkableElement];
$resHook    = $hookmanager->executeHooks('doActions', $parameters, $object, $action); // Note that $action and $project may have been modified by some hooks
if ($resHook < 0) {
    setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}

/*
 * View
 */

$title = $langs->transnoentities('PublicControl');

$conf->dol_hide_topmenu  = 1;
$conf->dol_hide_leftmenu = 1;

$controlInfoArray = get_control_infos($linkedObject);
$showNavigation   = getDolGlobalInt('DIGIQUALI_ENABLE_PUBLIC_CONTROL_HISTORY');

saturne_header(0, '', $title, '', '', 0, 0, [], [], '', 'template-pwa page-public-control' . (!$showNavigation ? ' page-public-control--no-nav' : ''));

$pwaHeaderTitle = $langs->transnoentities('PublicControlTracking');
require_once __DIR__ . '/../../core/tpl/frontend/digiquali_public_pwa_header.tpl.php'; ?>

<div id="publicControlHistory">
    <?php
    // The navigation runs the digiqualiPublicControlTab hook, which registers the views of other modules: it
    // must come before the view is picked
    if ($showNavigation) {
        require __DIR__ . '/../../core/tpl/frontend/public_control_nav.tpl.php';
    } ?>

    <div class="public-control-content">
        <?php
        if (!isset($routes[$route])) {
            $route = $defaultRoute;
        }
        if (in_array($route, $externals)) {
            // A view of another module renders without its own container: it gets the one of this page
            $fromExternModule = true;
            print '<div class="pwa-container public-control-screen"><div class="public-control-sheet">';
            require_once __DIR__ . $routes[$route];
            print '</div></div>';
        } else {
            require_once __DIR__ . $routes[$route];
        } ?>
    </div>
</div><?php

llxFooter('', 'public');
$db->close();
