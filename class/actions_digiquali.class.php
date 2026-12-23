<?php
/* Copyright (C) 2022-2026 EVARISK <technique@evarisk.com>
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
 * \file    class/actions_digiquali.class.php
 * \ingroup digiquali
 * \brief   DigiQuali hook overload
 */

require_once __DIR__ . '/../lib/digiquali_features.lib.php';

/**
 * Class ActionsDigiquali
 */
class ActionsDigiquali
{
    /**
     * @var DoliDB Database handler
     */
    public DoliDB $db;

    /**
     * @var string Error code (or message)
     */
    public string $error = '';

    /**
     * @var array Errors
     */
    public array $errors = [];

    /**
     * @var string[] Warning codes (or messages)
     */
    public array $warnings = [];

    /**
     * @var array Hook results. Propagated to $hookmanager->resArray for later reuse
     */
    public array $results = [];

    /**
     * @var string|null String displayed by executeHook() immediately after return
     */
    public ?string $resprints;

    /**
     * Constructor
     *
     *  @param DoliDB $db Database handler
     */
    public function __construct(DoliDB $db)
    {
        $this->db = $db;
    }

    /**
     * Overloading the constructCategory function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function constructCategory(array $parameters): int
    {
        if (strpos($parameters['context'], 'category') !== false) {
            $tags = [
                'question' => [
                    'id'        => 436301001,
                    'code'      => 'question',
                    'obj_class' => 'Question',
                    'obj_table' => 'digiquali_question',
                    'label'     => 'Question'
                ],
                'sheet' => [
                    'id'        => 436301002,
                    'code'      => 'sheet',
                    'obj_class' => 'Sheet',
                    'obj_table' => 'digiquali_sheet',
                    'label'     => 'Sheet'
                ],
                'control' => [
                    'id'        => 436301003,
                    'code'      => 'control',
                    'obj_class' => 'Control',
                    'obj_table' => 'digiquali_control',
                    'label'     => 'Control'
                ],
                'survey' => [
                    'id'        => 436301004,
                    'code'      => 'survey',
                    'obj_class' => 'Survey',
                    'obj_table' => 'digiquali_survey',
                    'label'     => 'Survey'
                ],
                'questiongroup' => [
                    'id'        => 436301005,
                    'code'      => 'questiongroup',
                    'obj_class' => 'QuestionGroup',
                    'obj_table' => 'digiquali_questiongroup',
                    'label'     => 'QuestionGroup'
                ]
            ];

            // The page listing the types of tags shows the ones of the features left on. The types themselves are kept: the
            // tags already set are read with them
            if (preg_match('#/categories/index\.php$#', $_SERVER['PHP_SELF'])) {
                $features = ['question' => 'sheet', 'sheet' => 'sheet', 'control' => 'control', 'survey' => 'survey', 'questiongroup' => 'sheet'];
                $tags     = array_filter($tags, function (string $type) use ($features): bool {
                    return digiquali_feature_enabled($features[$type]);
                }, ARRAY_FILTER_USE_KEY);
            }
            $this->results = $tags;
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the getElementProperties function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function getElementProperties(array $parameters): int
    {
        if (preg_match('/elementproperties|category/', $parameters['context'])) {
            $objectElements = ['question', 'questiongroup', 'sheet', 'control', 'survey'];
            if (in_array($parameters['elementType'], $objectElements)) {
                // Path relative to DOL_DOCUMENT_ROOT as installed (custom/digiquali on a standard install): categories/index.php
                // prepends DOL_DOCUMENT_ROOT, dol_include_once() resolves it too. Bare name only outside the main document root
                $moduleDir  = dirname(dol_buildpath('/digiquali/digiqualiindex.php', 0));
                $modulePath = strpos($moduleDir, DOL_DOCUMENT_ROOT . '/') === 0 ? substr($moduleDir, strlen(DOL_DOCUMENT_ROOT) + 1) : 'digiquali';

                $out = [
                    'module'        => 'digiquali',
                    'table_element' => 'digiquali_' . $parameters['elementType'],
                    'classpath'     => $modulePath . '/class',
                ];
                $this->results = $out;
            }
        }

        return 0;
    }

    /**
     * Overloading the addHtmlHeader function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function addHtmlHeader(array $parameters): int
    {
        if (strpos($parameters['context'], 'categoryindex') !== false && digiquali_feature_enabled('sheet')) {
            $resourcesRequired = [
                'js'  => '/digiquali/js/digiquali.js'
            ];

            $out  = '<!-- Includes JS added by module digiquali -->';
            $out .= '<script src="' . dol_buildpath($resourcesRequired['js'], 1) . '"></script>';

            $this->resprints = $out;
        }

        // The public interface button of the banner (formDolBanner) and the quick control creator of the product card
        // (formObjectOptions) are styled by the DigiQuali stylesheet, which a native page does not load
        if (preg_match('/\b(productcard|productlotcard)\b/', $parameters['context']) && digiquali_feature_enabled('control')) {
            dol_include_once('/saturne/lib/asset.lib.php');

            $this->resprints = '<!-- Includes CSS added by module digiquali -->';
            $this->resprints .= '<link rel="stylesheet" type="text/css" href="' . saturne_asset_full_url('/digiquali/css/digiquali.min.css') . '">';
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the hookSetManifest function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function hookSetManifest(array $parameters): int
    {
        if (strpos($_SERVER['PHP_SELF'], 'digiquali') !== false && digiquali_feature_enabled('mobileapp')) {
            $this->resprints = dol_buildpath('/digiquali/manifest.json.php', 1);
            return 1; // or return 1 to replace standard code
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the doActions function : replacing the parent's function with the one below
     *
     * @param  array       $parameters Hook metadata (context, etc...)
     * @param  object      $object     The object to process
     * @param  string|null $action     Current action (if set). Generally create or edit or null
     * @return int                     0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function doActions(array $parameters, $object, ?string $action): int
    {
        global $conf;

        if (strpos($parameters['context'], 'categorycard') !== false) {
            require_once __DIR__ . '/../class/question.class.php';
            require_once __DIR__ . '/../class/sheet.class.php';
            require_once __DIR__ . '/../class/control.class.php';
            require_once __DIR__ . '/../class/survey.class.php';
        }

        $qrCodeObjectMetadata = $this->getQRCodeObjectMetadata($parameters['context']);
        if (!empty($qrCodeObjectMetadata) && $action == 'generate_qrcodes' && GETPOST('confirm', 'alpha') == 'yes') {
            $objectIds = array_map('intval', GETPOST('toselect', 'array'));
            if ($this->generateQRCodeLabels($qrCodeObjectMetadata, $objectIds, GETPOST('modellabel', 'aZ09')) < 0) {
                setEventMessages($this->error, $this->errors, 'errors');
            }
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the printMainArea function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function printMainArea(array $parameters): int
    {
        global $langs;

        // The core does not empty the output between two hooks: what addHtmlHeader printed in the head would be printed again here
        $this->resprints = '';

        if (preg_match('/digiqualiview|digiqualistandardagenda|digiqualielementdocument|digiqualielementagenda/', $parameters['context'])) {
            require_once __DIR__ . '/../class/digiqualielement.class.php';

            $digiQualiElement = new DigiQualiElement($this->db);

            ob_start();
            $moreParams = [
                'moduleNameLowerCase'             => $digiQualiElement->module,
                'objectClassName'                 => 'DigiQualiElement',
                'objectElement'                   => $digiQualiElement->element,
                'objectFields'                    => $digiQualiElement->fields,
                'sideBarSecondaryNavigationTitle' => $langs->trans('DigiQualiElementNavigationTitle'),
                'sideBarSecondaryTitle'           => $langs->trans('Mapping')
            ];
            saturne_more_left_menu($moreParams);
            $this->resprints = ob_get_clean();
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the saturneCustomHeaderFunction function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function saturneCustomHeaderFunction(array $parameters): int
    {
        if (preg_match('/digiqualielementdocument|digiqualistandardagenda|digiqualielementagenda/', $parameters['context'])) {
            $this->results = ['loadMediaGallery' => 1, 'moreCSSOnBody' => 'sidebar-secondary-opened'];
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the formObjectOptions function : replacing the parent's function with the one below
     *
     * @param  array       $parameters Hook metadata (context, etc...)
     * @param  object|null $object     Current object
     * @param  string|null $action     Current action (create, edit or empty on the view of the card)
     * @return int                     0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function formObjectOptions(array $parameters, ?object $object, ?string $action = ''): int
    {
        global $conf, $extrafields, $langs;

        // The core does not empty the output between two hooks: what an earlier one left (the stylesheet of the
        // product card) would be printed in the field table
        $this->resprints = '';

        // Public ticket page: the core passes an ActionsTicket, not a Dolibarr element, nothing to add
        if (!is_object($object) || empty($object->element)) {
            return 0;
        }

        if (!isset($conf->cache['objectsMetadata']) || empty($conf->cache['objectsMetadata'])) {
            dol_include_once('/saturne/lib/object.lib.php');
            $objectsMetadata                = saturne_get_objects_metadata();
            $conf->cache['objectsMetadata'] = $objectsMetadata;
        } else {
            $objectsMetadata = $conf->cache['objectsMetadata'];
        }

        foreach($objectsMetadata as $objectMetadata) {
            if ($objectMetadata['tab_type'] == $object->element) {
                if (strpos($parameters['context'], $objectMetadata['hook_name_card']) !== false) {
                    $picto            = img_picto('', 'fontawesome_fa-clipboard-check_fas_#d35968', 'class="pictofixedwidth"');
                    $extraFieldsNames = ['qc_frequency', 'qc_default_sheet', 'control_history_link'];
                    foreach ($extraFieldsNames as $extraFieldsName) {
                        if (isset($extrafields->attributes[$object->table_element]['label'][$extraFieldsName])) {
                            $extrafields->attributes[$object->table_element]['label'][$extraFieldsName] = $picto . $langs->transnoentities($extrafields->attributes[$object->table_element]['label'][$extraFieldsName]);
                        }
                    }
                }
            }
        }

        // The extrafield only reserves the row, the link is computed. On a product, only once the module has added it
        // (reactivation or link setup), the first display creating the short URL
        if (digiquali_feature_enabled('publichistory') && preg_match('/\bproductlotcard\b|\bproductcard\b/', $parameters['context']) && isset($extrafields->attributes[$object->table_element]['label']['control_history_link'])) {
            $object->array_options['options_control_history_link'] = $this->getPublicControlHistoryLink($object);
        }

        // On the view of the product card only: the creation and edit forms call this hook too
        if (digiquali_feature_enabled('control') && preg_match('/\bproductcard\b/', $parameters['context']) && $object->element == 'product' && $object->id > 0 && !in_array($action, ['create', 'edit'], true)) {
            $this->resprints = $this->getQuickControlCreator($object, 'product', $objectsMetadata['product'] ?? []);
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the formDolBanner function : replacing the parent's function with the one below
     *
     * @param  array       $parameters Hook metadata (context, etc...), morehtmlref by reference
     * @param  object|null $object     Object of the banner
     * @return int                     0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function formDolBanner(array $parameters, ?object $object): int
    {
        global $extrafields, $langs;

        // The core appends the output of the hook to the reference: what an earlier hook left must not land there
        $this->resprints = '';

        // A button next to the reference opens the public interface, the objects that have one carrying its extrafield
        if (digiquali_feature_enabled('publichistory') && $object instanceof CommonObject && $object->id > 0 && preg_match('/\b(productcard|productlotcard)\b/', $parameters['context']) && isset($extrafields->attributes[$object->table_element]['label']['control_history_link'])) {
            $langs->load('digiquali@digiquali');

            // On a line of its own under the reference, after what the card already stacks there (the label of a product)
            $button  = '<div class="refidno digiquali-public-control-banner">';
            $button .= '<a class="digiquali-public-control-button" href="' . dol_escape_htmltag($this->getPublicControlHistoryUrl($object)) . '" target="_blank" title="' . dol_escape_htmltag($langs->trans('PublicControl')) . '">';
            $button .= '<img class="digiquali-public-control-button__logo" src="' . dol_buildpath('/digiquali/img/digiquali_color.svg', 1) . '" alt="DigiQuali">';
            $button .= $langs->trans('OpenPublicControl');
            $button .= '<i class="fas fa-external-link-alt digiquali-public-control-button__external"></i>';
            $button .= '</a>';
            $button .= '</div>';

            $parameters['morehtmlref'] .= $button;
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Quick creation of a control from the card of the controlled object: a row of the field table with the control
     * models linked to the object type and a "+" that creates the control at once, as on the vehicle card of DoliCar
     *
     * @param  CommonObject $object         Controlled object
     * @param  string       $objectType     Key of the object type in the Saturne metadata and in the models links, e.g. product
     * @param  array        $objectMetadata Saturne metadata of the object type (post_name, link_name)
     * @return string                       Table row, empty when the link is disabled, the user cannot create a control or no model is linked
     * @throws Exception
     */
    protected function getQuickControlCreator(CommonObject $object, string $objectType, array $objectMetadata): string
    {
        global $langs, $user;

        if (empty($objectMetadata) || !getDolGlobalInt('DIGIQUALI_SHEET_LINK_' . dol_strtoupper($objectType)) || !$user->hasRight('digiquali', 'control', 'write')) {
            return '';
        }

        require_once __DIR__ . '/sheet.class.php';

        // Locked models only: the control card refuses the others
        $sheet              = new Sheet($this->db);
        $quickControlSheets = $sheet->fetchAll('ASC', 'label', 0, 0, ['customsql' => "t.type = 'control' AND t.status = " . Sheet::STATUS_LOCKED . " AND t.element_linked LIKE '%\"" . $this->db->escape($objectType) . "\"%'"]);
        if (!is_array($quickControlSheets) || empty($quickControlSheets)) {
            return '';
        }

        $quickControlMetadata = $objectMetadata;

        ob_start();
        include __DIR__ . '/../core/tpl/control/control_quick_create.tpl.php';
        return ob_get_clean();
    }

    /**
     * Overloading the saturnePrintFieldListLoopObject function : replacing the parent's function with the one below
     *
     * @param  array       $parameters Hook metadata (context, etc...)
     * @param  object|null $object     Current object
     * @return int                     0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function printFieldListSelect(array $parameters, ?object $object = null): int
    {
        global $sortfield, $sortorder;

        if (preg_match('/\bsheetlist\b/', $parameters['context'])) {
            $sql = ',COUNT(ee.fk_target) AS nb_question';
            $this->resprints = $sql;
        }

        if (preg_match('/\bcontrollist\b/', $parameters['context'])) {
            $sql = ', DATEDIFF(t.next_control_date, CURDATE()) AS days_remaining_before_next_control';
            $this->resprints = $sql;
        }

        if (preg_match('/surveylist|controllist/', $parameters['context']) && $object instanceof CommonObject) {
            $this->resprints .= $this->getLinkedElementSortSelect($object, (string) $sortfield, (string) $sortorder);
            $this->resprints .= $this->getLinkedObjectSortSelect($object, (string) $sortfield, (string) $sortorder);
            $this->resprints .= $this->getRegistrationCertificateSortSelect($object, (string) $sortfield, (string) $sortorder);
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Return the element types a list shows in its single linked object column, in the order the column
     * displays and sorts them : by translated type label.
     *
     * Only the types switched on in the configuration are kept. 'contrat' is registered as an alias of
     * 'contract' and points at the same links : it is dropped, so a contract is not shown twice.
     *
     * @return array<string, array> Objects metadata, indexed by link name
     * @throws Exception
     */
    protected function getLinkedObjectTypes(): array
    {
        global $conf, $langs;

        if (isset($conf->cache['digiqualiLinkedObjectTypes'])) {
            return $conf->cache['digiqualiLinkedObjectTypes'];
        }

        if (!isset($conf->cache['objectsMetadata']) || empty($conf->cache['objectsMetadata'])) {
            dol_include_once('/saturne/lib/object.lib.php');
            $conf->cache['objectsMetadata'] = saturne_get_objects_metadata();
        }

        $linkedObjectTypes = [];
        foreach ($conf->cache['objectsMetadata'] as $objectMetadata) {
            if (empty($objectMetadata['conf']) || !empty($objectMetadata['alias_of']) || empty($objectMetadata['link_name']) || isset($linkedObjectTypes[$objectMetadata['link_name']])) {
                continue;
            }
            $linkedObjectTypes[$objectMetadata['link_name']] = $objectMetadata;
        }

        uasort($linkedObjectTypes, function (array $first, array $second) use ($langs): int {
            return strcasecmp(dol_string_unaccent($langs->transnoentities($first['langs'] ?? '')), dol_string_unaccent($langs->transnoentities($second['langs'] ?? '')));
        });

        $conf->cache['digiqualiLinkedObjectTypes'] = $linkedObjectTypes;

        return $linkedObjectTypes;
    }

    /**
     * Return the columns holding the name of an element type, among the ones its metadata declares.
     *
     * A metadata can name a column its table does not have (the label of an accident investigation) : one
     * such column in the sort or the search of the linked object column, which spans every element type,
     * would break the whole list query. The columns are read once for all the types, and an element type
     * none of them exists for falls back on its id.
     *
     * @param  array    $objectMetadata Metadata of the element type
     * @param  string[] $moreColumns    Other columns to use when the table has them
     * @return string[]                 Existing columns, never empty
     */
    protected function getLinkedObjectNameColumns(array $objectMetadata, array $moreColumns = []): array
    {
        global $conf;

        if (!isset($conf->cache['digiqualiLinkedObjectColumns'])) {
            $tables = [];
            foreach ($this->getLinkedObjectTypes() as $linkedObjectType) {
                if (!empty($linkedObjectType['table_element'])) {
                    $tables[] = '\'' . $this->db->escape(strtolower($this->db->prefix() . $linkedObjectType['table_element'])) . '\'';
                }
            }

            $tableColumns = [];
            if (!empty($tables)) {
                $sql  = 'SELECT LOWER(TABLE_NAME) AS table_name, LOWER(COLUMN_NAME) AS column_name FROM information_schema.COLUMNS';
                $sql .= ' WHERE TABLE_SCHEMA = DATABASE() AND LOWER(TABLE_NAME) IN (' . implode(', ', $tables) . ')';
                $resql = $this->db->query($sql);
                if ($resql) {
                    while ($obj = $this->db->fetch_object($resql)) {
                        $tableColumns[$obj->table_name][$obj->column_name] = true;
                    }
                    $this->db->free($resql);
                }
            }
            $conf->cache['digiqualiLinkedObjectColumns'] = $tableColumns;
        }

        $tableColumns = $conf->cache['digiqualiLinkedObjectColumns'][strtolower($this->db->prefix() . ($objectMetadata['table_element'] ?? ''))] ?? [];

        $columns = [];
        foreach (array_merge(explode(',', $objectMetadata['name_field'] ?? ''), $moreColumns) as $column) {
            $column = strtolower(trim($column));
            if ($column !== '' && isset($tableColumns[$column]) && !in_array($column, $columns, true)) {
                $columns[] = $column;
            }
        }

        return !empty($columns) ? $columns : ['rowid'];
    }

    /**
     * Build the SELECT expressions that let a list be sorted on its single linked object column.
     *
     * The column gathers the elements of every type linked to the listed object, so the sort key is made of
     * the rank of the first linked type, in the order the column shows them, followed by the name of the
     * first element of that type : the list is grouped by element type, each group sorted by name. Like the
     * columns per element type, two aliases are produced, the value and a flag keeping the objects linked to
     * nothing at the bottom whatever the direction.
     *
     * The names come from tables whose collations can differ (latin1 on the oldest instances, utf8mb4 on the
     * tables of the newer modules) : each one is converted to utf8mb4, otherwise COALESCE() would fail on an
     * illegal mix of collations.
     *
     * The expressions are emitted only when the list is sorted on that column.
     *
     * @param  CommonObject $object    Listed object (control or survey)
     * @param  string       $sortfield Requested sort field(s), comma separated
     * @param  string       $sortorder Requested sort order(s), comma separated
     * @return string                  SQL to append to the SELECT, empty when the column is not sorted on
     * @throws Exception
     */
    protected function getLinkedObjectSortSelect(CommonObject $object, string $sortfield, string $sortorder): string
    {
        if (!isset($object->fields['linked_object']) || !in_array('sortvalue_linked_object', array_map('trim', explode(',', $sortfield)), true)) {
            return '';
        }

        // The direction is repeated for every token by saturne_get_title_field_of_list, so the first one
        // is the direction the empty flag will be sorted with
        $isDescending = (bool) preg_match('/^desc/i', trim((string) (explode(',', $sortorder)[0] ?? '')));

        $sortValues = [];
        $typeRank   = 0;
        foreach ($this->getLinkedObjectTypes() as $objectMetadata) {
            $typeRank++;
            if (empty($objectMetadata['table_element'])) {
                continue;
            }

            $nameColumns = $this->getLinkedObjectNameColumns($objectMetadata);
            $nameSelect  = 'CONVERT(' . (count($nameColumns) > 1 ? 'CONCAT_WS(\' \', lnk.' . implode(', lnk.', $nameColumns) . ')' : 'lnk.' . $nameColumns[0]) . ' USING utf8mb4)';

            // Name of the first element of this type linked to the listed object
            $subQuery  = '(SELECT ' . $nameSelect . ' FROM ' . $this->db->prefix() . $objectMetadata['table_element'] . ' AS lnk';
            $subQuery .= ' INNER JOIN ' . $this->db->prefix() . 'element_element AS eelnk ON (eelnk.fk_source = lnk.rowid)';
            $subQuery .= ' WHERE eelnk.fk_target = t.rowid';
            $subQuery .= ' AND eelnk.targettype = \'' . $this->db->escape($object->module . '_' . $object->element) . '\'';
            $subQuery .= ' AND eelnk.sourcetype = \'' . $this->db->escape($objectMetadata['link_name']) . '\'';
            $subQuery .= ' ORDER BY ' . $nameSelect . ' LIMIT 1)';

            $sortValues[] = 'CONCAT(\'' . sprintf('%03d', $typeRank) . '\', ' . $subQuery . ')';
        }

        if (empty($sortValues)) {
            return '';
        }

        $sortValue = 'COALESCE(' . implode(', ', $sortValues) . ')';

        return ', ' . $sortValue . ' AS sortvalue_linked_object, (' . $sortValue . ($isDescending ? ' IS NOT NULL' : ' IS NULL') . ') AS sortempty_linked_object';
    }

    /**
     * Build the WHERE clause of the search on the single linked object column : the objects linked to an
     * element of any type whose name, ref or label matches the searched text.
     *
     * @param  CommonObject $object      Listed object (control or survey)
     * @param  string       $searchValue Searched text
     * @return string                    SQL to append to the WHERE
     * @throws Exception
     */
    protected function getLinkedObjectSearchWhere(CommonObject $object, string $searchValue): string
    {
        $conditions = [];
        foreach ($this->getLinkedObjectTypes() as $objectMetadata) {
            if (empty($objectMetadata['table_element'])) {
                continue;
            }

            $searchedColumns = [];
            foreach ($this->getLinkedObjectNameColumns($objectMetadata, ['ref', 'label']) as $column) {
                $searchedColumns[] = 'lnk.' . $column;
            }

            $condition  = 'EXISTS (SELECT 1 FROM ' . $this->db->prefix() . $objectMetadata['table_element'] . ' AS lnk';
            $condition .= ' INNER JOIN ' . $this->db->prefix() . 'element_element AS eelnk ON (eelnk.fk_source = lnk.rowid)';
            $condition .= ' WHERE eelnk.fk_target = t.rowid';
            $condition .= ' AND eelnk.targettype = \'' . $this->db->escape($object->module . '_' . $object->element) . '\'';
            $condition .= ' AND eelnk.sourcetype = \'' . $this->db->escape($objectMetadata['link_name']) . '\'';
            $condition .= natural_search($searchedColumns, $searchValue) . ')';

            $conditions[] = $condition;
        }

        return ' AND ' . (!empty($conditions) ? '(' . implode(' OR ', $conditions) . ')' : '1 = 0');
    }

    /**
     * Build the SELECT expressions that let a control / survey list be sorted on a linked element column.
     *
     * Those columns (contract, project, product, etc.) hold values coming from llx_element_element, not
     * from the listed object's own table, so ordering on them requires a correlated subquery returning
     * the linked object's name. Two aliases are produced per sorted column:
     *  - sortvalue_<post_name> the linked object name, the actual sort criteria
     *  - sortempty_<post_name> a flag keeping the rows without any linked element at the bottom
     * They are deliberately prefixed: an alias named after the field itself would land in $object-><key>
     * through setVarsFromFetchObj and feed a ref string to a column declared as integer:<Class>.
     * The flag polarity follows the requested direction, because the generic list applies one and the
     * same direction to every sort token: sorting "is empty" ascending, or "is not empty" descending,
     * both push the empty rows last.
     *
     * The expressions are emitted only for the column currently sorted on, so a list displayed without
     * sorting on a linked element keeps exactly the query it had before.
     *
     * @param  CommonObject $object    Listed object (control or survey)
     * @param  string       $sortfield Requested sort field(s), comma separated
     * @param  string       $sortorder Requested sort order(s), comma separated
     * @return string                  SQL to append to the SELECT, empty when no linked element is sorted on
     * @throws Exception
     */
    protected function getLinkedElementSortSelect(CommonObject $object, string $sortfield, string $sortorder): string
    {
        global $conf;

        if (empty($sortfield)) {
            return '';
        }

        if (!isset($conf->cache['objectsMetadata']) || empty($conf->cache['objectsMetadata'])) {
            dol_include_once('/saturne/lib/object.lib.php');
            $conf->cache['objectsMetadata'] = saturne_get_objects_metadata();
        }

        $sortedFields = array_map('trim', explode(',', $sortfield));
        // The direction is repeated for every token by saturne_get_title_field_of_list, so the first one
        // is the direction the empty flag will be sorted with
        $isDescending = (bool) preg_match('/^desc/i', trim((string) (explode(',', $sortorder)[0] ?? '')));

        $out      = '';
        $rendered = [];
        foreach ($conf->cache['objectsMetadata'] as $objectMetadata) {
            if (empty($objectMetadata['conf']) || !in_array('sortvalue_' . $objectMetadata['post_name'], $sortedFields, true)) {
                continue;
            }
            if (empty($objectMetadata['table_element']) || empty($objectMetadata['name_field'])) {
                continue;
            }
            // 'contrat' is registered as an alias of 'contract' and carries the same post_name
            if (isset($rendered[$objectMetadata['post_name']])) {
                continue;
            }
            $rendered[$objectMetadata['post_name']] = 1;

            $nameFields = array_map('trim', explode(',', $objectMetadata['name_field']));
            $nameSelect = count($nameFields) > 1
                ? 'CONCAT_WS(\' \', lnk.' . implode(', lnk.', $nameFields) . ')'
                : 'lnk.' . $nameFields[0];

            $subQuery  = '(SELECT ' . $nameSelect . ' FROM ' . $this->db->prefix() . $objectMetadata['table_element'] . ' AS lnk';
            $subQuery .= ' INNER JOIN ' . $this->db->prefix() . 'element_element AS eesort ON (eesort.fk_source = lnk.rowid)';
            $subQuery .= ' WHERE eesort.fk_target = t.rowid';
            $subQuery .= ' AND eesort.targettype = \'' . $this->db->escape($object->module . '_' . $object->element) . '\'';
            $subQuery .= ' AND eesort.sourcetype = \'' . $this->db->escape($objectMetadata['link_name']) . '\'';
            $subQuery .= ' ORDER BY ' . $nameSelect . ' LIMIT 1)';

            $out .= ', ' . $subQuery . ' AS sortvalue_' . $objectMetadata['post_name'];
            $out .= ', (' . $subQuery . ($isDescending ? ' IS NOT NULL' : ' IS NULL') . ') AS sortempty_' . $objectMetadata['post_name'];
        }

        return $out;
    }

    /**
     * Return the ids of the objects the generic list is about to display.
     *
     * $sqlForList is the snapshot the saturne list exposes for aggregate hooks: the whole filtered query,
     * before sorting and pagination. Wrapping it as a subquery, with the very order and limit the list
     * applies, yields exactly the rows of the current page - including when the sort references an alias
     * that only exists inside that query.
     *
     * @return int[] Ids of the page, empty when the list variables are out of reach
     */
    protected function getListPageObjectIds(): array
    {
        global $limit, $offset, $sortfield, $sortorder, $sqlForList;

        if (empty($sqlForList)) {
            return [];
        }

        $sql  = 'SELECT listpage.rowid FROM (' . $sqlForList;
        $sql .= $this->db->order($sortfield, $sortorder);
        $sql .= (!empty($limit) ? $this->db->plimit($limit + 1, $offset) : '');
        $sql .= ') AS listpage';

        $resql = $this->db->query($sql);
        if (!$resql) {
            return [];
        }

        $ids = [];
        while ($obj = $this->db->fetch_object($resql)) {
            $ids[] = (int) $obj->rowid;
        }
        $this->db->free($resql);

        return $ids;
    }

    /**
     * Load, for a whole page of listed objects, the date of the last agenda event of each status change.
     *
     * The last_status_date column used to call ActionComm::getActions() once per status and per row, so
     * one hundred queries for a page of twenty-five. Each of them orders by datep and takes the first
     * row, and MySQL resolves part of them with an index_merge intersection on idx_actioncomm_entity -
     * an index every row matches - which costs 30ms instead of 0.3ms. One query scoped to the ids of the
     * page replaces them all and always uses idx_actioncomm_fk_element.
     *
     * Rows are read in ascending datep order and each one overwrites the previous entry of its key, so
     * the value kept is the one of the greatest datep: the same record getActions() returned.
     *
     * @param  CommonObject $object Listed object (control or survey), giving the agenda element type
     * @param  int[]        $ids    Ids to load
     * @return array<int, array<string, int>> Timestamps indexed by object id, then by agenda code
     */
    protected function loadLastStatusDates(CommonObject $object, array $ids): array
    {
        $ids = array_filter(array_map('intval', $ids));
        if (empty($ids)) {
            return [];
        }

        $codes = [];
        foreach (['VALIDATE', 'UNVALIDATE', 'LOCK', 'ARCHIVE'] as $code) {
            $codes[] = '\'AC_' . dol_strtoupper($object->element) . '_' . $code . '\'';
        }

        $sql  = 'SELECT fk_element, code, datec FROM ' . $this->db->prefix() . 'actioncomm';
        $sql .= ' WHERE entity IN (' . getEntity('agenda') . ')';
        $sql .= ' AND elementtype = \'' . $this->db->escape($object->element . '@' . $object->module) . '\'';
        $sql .= ' AND code IN (' . implode(', ', $codes) . ')';
        $sql .= ' AND fk_element IN (' . implode(', ', $ids) . ')';
        $sql .= ' ORDER BY datep ASC';

        $resql = $this->db->query($sql);
        if (!$resql) {
            return [];
        }

        $lastStatusDates = [];
        while ($obj = $this->db->fetch_object($resql)) {
            $lastStatusDates[(int) $obj->fk_element][$obj->code] = $this->db->jdate($obj->datec);
        }
        $this->db->free($resql);

        // Ids without any agenda event must still count as loaded, otherwise the caller reloads them one by one
        foreach ($ids as $id) {
            if (!isset($lastStatusDates[$id])) {
                $lastStatusDates[$id] = [];
            }
        }

        return $lastStatusDates;
    }

    /**
     * Return the FROM and WHERE that walk from the links of a listed object to the registration certificates
     * of DoliCar it concerns.
     *
     * A vehicle of DoliCar is the lot/serial (the VIN) its registration certificate carries : a control
     * concerns the certificate linked to it, and the one of the lot/serial it is linked to. The caller
     * appends the condition on eerc.fk_target, the certificate being aliased rc.
     *
     * @param  CommonObject $object Listed object (control), giving the link target type
     * @return string               SQL, from FROM to the end of a WHERE that more conditions can follow
     */
    protected function getRegistrationCertificateJoin(CommonObject $object): string
    {
        $sql  = ' FROM ' . $this->db->prefix() . 'element_element AS eerc';
        $sql .= ' INNER JOIN ' . $this->db->prefix() . 'dolicar_registrationcertificatefr AS rc ON (';
        $sql .= '(eerc.sourcetype = \'dolicar_registrationcertificatefr\' AND rc.rowid = eerc.fk_source)';
        $sql .= ' OR (eerc.sourcetype = \'productlot\' AND rc.fk_lot = eerc.fk_source))';
        $sql .= ' WHERE eerc.targettype = \'' . $this->db->escape($object->module . '_' . $object->element) . '\'';

        return $sql;
    }

    /**
     * Build the SELECT expressions that let the list be sorted on its registration certificate column : the
     * first registration number of the listed object, and a flag keeping the objects without any certificate
     * at the bottom whatever the direction, as for the controlled object column.
     *
     * The expressions are emitted only when the list is sorted on that column.
     *
     * @param  CommonObject $object    Listed object (control)
     * @param  string       $sortfield Requested sort field(s), comma separated
     * @param  string       $sortorder Requested sort order(s), comma separated
     * @return string                  SQL to append to the SELECT, empty when the column is not sorted on
     */
    protected function getRegistrationCertificateSortSelect(CommonObject $object, string $sortfield, string $sortorder): string
    {
        if (!isset($object->fields['registration_certificate']) || !in_array('sortvalue_registration_certificate', array_map('trim', explode(',', $sortfield)), true)) {
            return '';
        }

        // The direction is repeated for every token by saturne_get_title_field_of_list, so the first one
        // is the direction the empty flag will be sorted with
        $isDescending = (bool) preg_match('/^desc/i', trim((string) (explode(',', $sortorder)[0] ?? '')));

        $sortValue = '(SELECT rc.ref' . $this->getRegistrationCertificateJoin($object) . ' AND eerc.fk_target = t.rowid ORDER BY rc.ref LIMIT 1)';

        return ', ' . $sortValue . ' AS sortvalue_registration_certificate, (' . $sortValue . ($isDescending ? ' IS NOT NULL' : ' IS NULL') . ') AS sortempty_registration_certificate';
    }

    /**
     * Build the WHERE clause of the search on the registration certificate column : the objects concerning a
     * certificate whose registration number contains the searched text.
     *
     * A plate is written with dashes on the certificate (AB-123-CD) and often typed without them, or with
     * spaces : both sides are compared without their dashes and spaces.
     *
     * @param  CommonObject $object      Listed object (control)
     * @param  string       $searchValue Searched text
     * @return string                    SQL to append to the WHERE, empty when nothing is left to search
     */
    protected function getRegistrationCertificateSearchWhere(CommonObject $object, string $searchValue): string
    {
        $plate = str_replace(['-', ' '], '', $searchValue);
        if ($plate === '') {
            return '';
        }

        $like       = ' LIKE \'%' . $this->db->escape($this->db->escapeforlike($plate)) . '%\'';
        $conditions = [];
        foreach (['rc.ref', 'rc.a_registration_number'] as $column) {
            $conditions[] = 'REPLACE(REPLACE(' . $column . ', \'-\', \'\'), \' \', \'\')' . $like;
        }

        return ' AND EXISTS (SELECT 1' . $this->getRegistrationCertificateJoin($object) . ' AND eerc.fk_target = t.rowid AND (' . implode(' OR ', $conditions) . '))';
    }

    /**
     * Load, for a whole page of listed objects, the ids of the registration certificates each one concerns,
     * in registration number order : one query for the page instead of one per row.
     *
     * @param  CommonObject $object Listed object (control)
     * @param  int[]        $ids    Ids to load
     * @return array<int, int[]>    Certificate ids indexed by object id, an empty array for an object without any
     */
    protected function loadRegistrationCertificateIds(CommonObject $object, array $ids): array
    {
        $ids = array_filter(array_map('intval', $ids));
        if (empty($ids)) {
            return [];
        }

        $sql  = 'SELECT eerc.fk_target, rc.rowid' . $this->getRegistrationCertificateJoin($object);
        $sql .= ' AND eerc.fk_target IN (' . implode(', ', $ids) . ')';
        $sql .= ' ORDER BY rc.ref';

        // Ids without any certificate must still count as loaded, otherwise the caller reloads them one by one
        $registrationCertificateIds = array_fill_keys($ids, []);

        $resql = $this->db->query($sql);
        if (!$resql) {
            return $registrationCertificateIds;
        }

        while ($obj = $this->db->fetch_object($resql)) {
            // A control linked both to a certificate and to its lot meets the certificate twice
            if (!in_array((int) $obj->rowid, $registrationCertificateIds[(int) $obj->fk_target], true)) {
                $registrationCertificateIds[(int) $obj->fk_target][] = (int) $obj->rowid;
            }
        }
        $this->db->free($resql);

        return $registrationCertificateIds;
    }

    /**
     * Return the registration certificates of DoliCar a listed object concerns, the ids of the whole list page
     * being loaded at its first row. Each certificate is fetched once, however many objects of the page
     * concern it : the controls of a vehicle are often listed together.
     *
     * @param  CommonObject $object Listed object (control)
     * @return CommonObject[]       Registration certificates, in registration number order
     * @throws Exception
     */
    protected function getRegistrationCertificates(CommonObject $object): array
    {
        global $conf;

        if (!isset($conf->cache['digiqualiRegistrationCertificateIds'])) {
            $conf->cache['digiqualiRegistrationCertificateIds'] = $this->loadRegistrationCertificateIds($object, $this->getListPageObjectIds());
        }
        if (!isset($conf->cache['digiqualiRegistrationCertificateIds'][$object->id])) {
            // The page ids could not be determined, so load this row alone rather than show nothing
            $conf->cache['digiqualiRegistrationCertificateIds'] += $this->loadRegistrationCertificateIds($object, [$object->id]);
        }

        $registrationCertificates = [];
        foreach ($conf->cache['digiqualiRegistrationCertificateIds'][$object->id] ?? [] as $registrationCertificateId) {
            if (!array_key_exists($registrationCertificateId, $conf->cache['digiqualiRegistrationCertificates'] ?? [])) {
                // Resolved by its element type, as the linked objects are : DigiQuali does not depend on DoliCar
                $registrationCertificate = fetchObjectByElement($registrationCertificateId, 'dolicar_registrationcertificatefr');

                $conf->cache['digiqualiRegistrationCertificates'][$registrationCertificateId] = is_object($registrationCertificate) ? $registrationCertificate : null;
            }
            if ($conf->cache['digiqualiRegistrationCertificates'][$registrationCertificateId] !== null) {
                $registrationCertificates[] = $conf->cache['digiqualiRegistrationCertificates'][$registrationCertificateId];
            }
        }

        return $registrationCertificates;
    }

    /**
     * Overloading the printFieldListFrom function : replacing the parent's function with the one below
     *
     * @param  array       $parameters Hook metadata (context, etc...)
     * @param  object|null $object     Current object
     * @return int                     0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function printFieldListFrom(array $parameters, ?object $object): int
    {
        if (preg_match('/\bsheetlist\b/', $parameters['context'])) {
            $sql = ' LEFT JOIN ' . $this->db->prefix() . 'element_element AS ee ON (t.rowid = ee.fk_source AND ee.sourcetype = "' .  $object->module . '_' . $object->element . '" AND ee.targettype = "digiquali_question")';
            $this->resprints = $sql;
        }

        // The join serves the search on the columns per element type. A list with the single linked object
        // column filters through EXISTS instead, and the join would return an object once per linked element.
        // The link of a response to its collect session is no linked object to filter on : joined, it listed the
        // response once more (see lib/digiquali_survey.lib.php)
        if (preg_match('/surveylist|controllist/', $parameters['context']) && !isset($object->fields['linked_object'])) {
            $sql = ' LEFT JOIN ' . $this->db->prefix() . 'element_element AS ee ON (t.rowid = ee.fk_target AND ee.targettype = "' . $object->module . '_' . $object->element . '" AND ee.sourcetype <> "digiquali_surveysession")';
            $this->resprints = $sql;
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the printFieldListSearch function : replacing the parent's function with the one below
     *
     * @param  array     $parameters Hook metadata (context, etc...)
     * @return int                   0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function printFieldListSearch(array $parameters, $object = null): int
    {
        global $conf;

        if (preg_match('/\bsheetlist\b/', $parameters['context'])) {
            if ($parameters['key'] == 'nb_questions') {
                return 1; // or return 1 to replace standard code
            }
        }

        if (preg_match('/surveylist|controllist/', $parameters['context'])) {
            if ($parameters['key'] == 'linked_object') {
                $searchValue = trim((string) $parameters['val']);
                if ($searchValue !== '' && $object instanceof CommonObject) {
                    $this->resprints = $this->getLinkedObjectSearchWhere($object, $searchValue);
                }
                return 1; // The column has no t.linked_object to filter on
            }

            if ($parameters['key'] == 'registration_certificate') {
                $searchValue = trim((string) $parameters['val']);
                if ($searchValue !== '' && $object instanceof CommonObject) {
                    $this->resprints = $this->getRegistrationCertificateSearchWhere($object, $searchValue);
                }
                // The column has no t.registration_certificate to filter on
                return 1;
            }

            if (!isset($conf->cache['objectsMetadata']) || empty($conf->cache['objectsMetadata'])) {
                dol_include_once('/saturne/lib/object.lib.php');
                $conf->cache['objectsMetadata'] = saturne_get_objects_metadata();
            }
            $objectsMetadata = $conf->cache['objectsMetadata'];
            foreach ($objectsMetadata as $objectMetadata) {
                if (empty($objectMetadata['conf'])) {
                    continue;
                }
                if ($objectMetadata['post_name'] == $parameters['key'] && (int) $parameters['val'] > 0) {
                    $sql = ' AND (ee.fk_source IN (' . $parameters['val'] . ') AND ee.sourcetype = "' . $objectMetadata['link_name'] . '")';
                    $this->resprints = $sql;
                    $conf->global->MAIN_DISABLE_FULL_SCANLIST = 1;
                    return 1; // or return 1 to replace standard code
                }
                if ($parameters['val'] === '-1') {
                    return 1; // or return 1 to replace standard code
                }
            }

            // Signatory role columns (e.g. Controller) have no real t.<role> column: filter by
            // the signatory's name (linked user or contact) through the signature table.
            $signatoriesInDictionary = $conf->cache['signatoriesInDictionary'] ?? [];
            if (is_object($object) && is_array($signatoriesInDictionary) && !empty($signatoriesInDictionary)) {
                foreach ($signatoriesInDictionary as $signatoryInDictionary) {
                    if ($parameters['key'] === $signatoryInDictionary->ref && trim((string) $parameters['val']) !== '') {
                        $nameFilter = natural_search(['su.firstname', 'su.lastname', 'sc.firstname', 'sc.lastname'], $parameters['val'], 0, 1);
                        $sql  = ' AND EXISTS (SELECT 1 FROM ' . $this->db->prefix() . 'saturne_object_signature AS sgn';
                        $sql .= ' LEFT JOIN ' . $this->db->prefix() . 'user AS su ON (sgn.element_type = \'user\' AND sgn.element_id = su.rowid)';
                        $sql .= ' LEFT JOIN ' . $this->db->prefix() . 'socpeople AS sc ON (sgn.element_type = \'socpeople\' AND sgn.element_id = sc.rowid)';
                        $sql .= ' WHERE sgn.fk_object = t.rowid';
                        $sql .= ' AND sgn.object_type = \'' . $this->db->escape($object->element) . '\'';
                        $sql .= ' AND sgn.role = \'' . $this->db->escape($signatoryInDictionary->ref) . '\'';
                        $sql .= ' AND ' . $nameFilter . ')';
                        $this->resprints = $sql;
                        return 1; // or return 1 to replace standard code
                    }
                }
            }
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the printFieldListWhere function : replacing the parent's function with the one below
     *
     * @param  array       $parameters Hook metadata (context, etc...)
     * @param  object|null $object     Current object
     * @return int                     0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function printFieldListWhere(array $parameters, ?object $object = null): int
    {
        global $conf;

        // The banner of the element a tab is opened from asks the same hook for its neighbours (showrefnav): the filter of
        // the list is about the controls, not about this element
        if (empty($parameters['showrefnav']) && preg_match('/surveylist|controllist/', $parameters['context'])) {
            $sql = '';

            // Second list of the controls tab of a product : the controls of its lots/serials. The
            // restriction is carried by the cache and not by $search, which would land in the URL and
            // filter the list of the product itself as well. It is emitted before the verdict clause
            // below, whose OR would otherwise take it out of the branch matching an empty verdict
            if (!empty($conf->cache['digiqualiProductLotStock'])) {
                $lotIds = implode(',', array_map('intval', array_keys($conf->cache['digiqualiProductLotStock'])));
                $sql   .= ' AND EXISTS (SELECT 1 FROM ' . $this->db->prefix() . 'element_element AS eelot';
                $sql   .= ' WHERE eelot.fk_target = t.rowid AND eelot.targettype = "digiquali_control"';
                $sql   .= ' AND eelot.sourcetype = "productlot" AND eelot.fk_source IN (' . $lotIds . '))';
            }

            // Tab of an element : the objects linked to it in llx_element_element, read from the cache set
            // by the list page. When the object also carries that element on one of its own columns (the
            // controller of a control, the project of both), the tab filters on the union of the link and of
            // that column, which no $search criteria can express since they are all ANDed. The filter is held
            // in a single AND (...) and emitted before the verdict clause below, whose OR would otherwise pull
            // it out of the filter. The link is matched by EXISTS rather than by the ee alias joined by
            // printFieldListFrom : an OR on a LEFT JOIN returns the object once per linked element
            if (!empty($conf->cache['digiqualiLinkedElementOrColumn']) && is_object($object)) {
                $orFilter  = $conf->cache['digiqualiLinkedElementOrColumn'];
                $elementId = (int) $orFilter['id'];
                $sql      .= ' AND (EXISTS (SELECT 1 FROM ' . $this->db->prefix() . 'element_element AS eeor';
                $sql      .= ' WHERE eeor.fk_target = t.rowid AND eeor.targettype = "' . $this->db->escape($object->module . '_' . $object->element) . '"';
                $sql      .= ' AND eeor.sourcetype = "' . $this->db->escape($orFilter['link_name']) . '" AND eeor.fk_source = ' . $elementId . ')';
                if (!empty($orFilter['column'])) {
                    $sql .= ' OR t.' . $this->db->sanitize($orFilter['column']) . ' = ' . $elementId;
                }
                $sql .= ')';
            }

            if (isset($parameters['search']['verdict']) && $parameters['search']['verdict'] != '' && $parameters['search']['verdict'] == 0) {
                $sql .= ' OR (t.verdict IS NULL)';
            }

            $this->resprints = $sql;
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the printFieldListGroupBy function : replacing the parent's function with the one below
     *
     * @param  array      $parameters Hook metadata (context, etc...)
     * @return int                    0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function printFieldListGroupBy(array $parameters): int
    {
        if (preg_match('/\bsheetlist\b/', $parameters['context'])) {
            $sql = ' GROUP BY t.rowid';
            $this->resprints = $sql;
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the saturnePrintFieldListLoopObject function : replacing the parent's function with the one below
     *
     * @param array      $parameters Hook metadata (context, etc...)
     * @return int                   0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function printFieldListHaving(array $parameters): int
    {
        if (preg_match('/\bsheetlist\b/', $parameters['context'])) {
            if (!empty($parameters['search']['nb_questions']) && (int) $parameters['search']['nb_questions'] != 0) {
                $sql = ' HAVING nb_question = ' . (int) $parameters['search']['nb_questions'];
                $this->resprints = $sql;
            }
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the printFieldListOption function : replacing the parent's function with the one below
     *
     * @param  array    $parameters Hook metadata (context, etc...)
     * @return int                  0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function printFieldListOption(array $parameters): int
    {
        global $conf, $extrafields, $langs, $object;

        // The hook also runs on the lists that declare no object of their own, and there is nothing to decorate there
        if (!is_object($object)) {
            return 0;
        }

        if (!isset($conf->cache['objectsMetadata']) || empty($conf->cache['objectsMetadata'])) {
            dol_include_once('/saturne/lib/object.lib.php');
            $objectsMetadata = saturne_get_objects_metadata();
            $conf->cache['objectsMetadata'] = $objectsMetadata;
        } else {
            $objectsMetadata = $conf->cache['objectsMetadata'];
        }

        foreach($objectsMetadata as $objectMetadata) {
            if ($objectMetadata['tab_type'] != $object->element) {
                continue;
            }
            if (preg_match('/' . $objectMetadata['hook_name_list'] . '|projecttaskscard/', $parameters['context'])) {
                $picto            = img_picto('', 'fontawesome_fa-clipboard-check_fas_#d35968', 'class="pictofixedwidth"');
                $extraFieldsNames = ['qc_frequency', 'qc_default_sheet', 'control_history_link'];
                foreach ($extraFieldsNames as $extraFieldsName) {
                    if (isset($extrafields->attributes[$object->table_element]['label'][$extraFieldsName])) {
                        $extrafields->attributes[$object->table_element]['label'][$extraFieldsName] = $picto . $langs->transnoentities($extrafields->attributes[$object->table_element]['label'][$extraFieldsName]);
                    }
                }
            }
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the printFieldListValue function : replacing the parent's function with the one below
     *
     * @param  array     $parameters Hook metadata (context, etc...)
     * @return int                   0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function printFieldListValue(array $parameters): int
    {
        global $extrafields;

        if (!digiquali_feature_enabled('publichistory')) {
            return 0;
        }

        $listedObject = null;
        if (strpos($parameters['context'], 'product_lotlist') !== false) {
            $listedObject = $parameters['object'];
        } elseif (preg_match('/\bproductservicelist\b/', $parameters['context']) && !empty($parameters['obj']->rowid) && !empty($parameters['arrayfields']['ef.control_history_link']['checked'])) {
            // The product list passes the row only: its id is all the link needs
            require_once DOL_DOCUMENT_ROOT . '/product/class/product.class.php';

            $listedObject     = new Product($this->db);
            $listedObject->id = (int) $parameters['obj']->rowid;
        }

        if ($listedObject !== null && isset($extrafields->attributes[$listedObject->table_element]['label']['control_history_link'])) {
            $out = $this->getPublicControlHistoryLink($listedObject); ?>
            <script>
                var outJS             = <?php echo json_encode($out); ?>;
                var publicControlCell = $('.liste > tbody > tr.oddeven').find('td[data-key="<?php echo $listedObject->table_element; ?>.control_history_link"]').last();
                publicControlCell.html(outJS);
            </script>
            <?php
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the redirectAfterConnection function : replacing the parent's function with the one below
     *
     * @param array $parameters Hook metadata (context, etc...)
     * @return int                      0 < on error, 0 on success, 1 to replace standard code
    */
    public function redirectAfterConnection(array $parameters): int
    {
        if (strpos($parameters['context'], 'mainloginpage') !== false) {
            if (getDolGlobalInt('DIGIQUALI_REDIRECT_AFTER_CONNECTION')) {
                $this->resprints = dol_buildpath('/digiquali/digiqualiindex.php', 1) . '?mainmenu=digiquali';
            }
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the completeTabsHead function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    function completeTabsHead(array $parameters, $object) : int
    {
        global $conf, $langs;

        if ($object === null || !is_object($object)) {
            return 0;
        }

        if (strpos($parameters['context'], 'main') !== false) {
            if (!empty($parameters['head'])) {
                foreach ($parameters['head'] as $headKey => $headTab) {
                    if (is_array($headTab) && count($headTab) > 0) {
                        // The tab is recognised by its address: its label was stored in the language of the user who enabled the
                        // module, and another module may translate the same key its own way
                        if (isset($headTab[2]) && $headTab[2] === 'control' && is_string($headTab[0]) && strpos($headTab[0], '/digiquali/view/control/control_list.php') !== false && is_string($headTab[1]) && strpos($headTab[1], 'badge') === false) {
                            $object->fetchObjectLinked($object->id, $object->element, null, 'digiquali_control', 'OR', 1, 'sourcetype', 0);
                            if (isset($object->linkedObjectsIds['digiquali_control']) && !empty($object->linkedObjectsIds['digiquali_control'])) {
                                $NbControls = count($object->linkedObjectsIds['digiquali_control']);
                                $parameters['head'][$headKey][1] .= '<span class="badge marginleftonlyshort">' . $NbControls . '</span>';
                            }
                        }
                        if (isset($headTab[2]) && $headTab[2] === 'medias' && is_string($headTab[1]) && strpos($headTab[1], $langs->trans('Medias')) !== false && strpos($headTab[1], 'badge') === false) {
                            $object = $parameters['object'];

                            $object->fetchObjectLinked($object->fk_sheet, 'digiquali_sheet');
                            $questionsLinked = $object->linkedObjects;
                            $linkedMedias    = 0;
                            $confName        = 'DIGIQUALI_' . dol_strtoupper($object->element) . '_USE_LARGE_MEDIA_IN_GALLERY';

                            if (!empty($questionsLinked['digiquali_question']) && is_array($questionsLinked['digiquali_question'])) {
                                foreach ($questionsLinked['digiquali_question'] as $questionLinked) {
                                    if ($questionLinked->acceptsAnswerPhotos()) {
                                        saturne_show_medias_linked('digiquali', $conf->digiquali->multidir_output[$conf->entity] . '/' . $object->element . '/' . $object->ref . '/answer_photo/' . $questionLinked->ref, (getDolGlobalInt($confName) ? 'large' : 'medium'), '', 0, 0, 0, 200, 200, 0, 0, 0, $object->element . '/' . $object->ref . '/answer_photo/' . $questionLinked->ref, $object, '', 0, 0);
                                        $linkedMedias += $object->nbphoto;
                                    }
                                }
                            }

                            $parameters['head'][$headKey][1] .= '<span class="badge marginleftonlyshort">' . $linkedMedias . '</span>';
                        }
                    }
                }
            }
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the saturneBannerTab function : replacing the parent's function with the one below
     *
     * @param  array        $parameters Hook metadata (context, etc...)
     * @param  CommonObject $object     Current object
     * @return int                      0 < on error, 0 on success, 1 to replace standard code
     */
    public function saturneBannerTab(array $parameters, CommonObject $object): int
    {
        global $conf, $langs;

        if (preg_match('/controlcard|surveycard/', $parameters['context'])) {
            if ($conf->browser->layout == 'phone') {
                $this->resprints = '<br><div>' . img_picto('', 'fontawesome_fa-caret-square-down_far_#966EA2F2_fa-2em', 'class="toggle-object-infos pictofixedwidth valignmiddle" style="width: 35px;"') . $langs->trans('DisplayMoreInfo') . '</div>';
            }
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the saturneAdminDocumentData function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function saturneAdminDocumentData(array $parameters): int
    {
        if (strpos($parameters['context'], 'digiqualiadmindocuments') !== false) {
            $types = [
                'ControlDocument' => [
                    'documentType' => 'controldocument',
                    'picto'        => 'fontawesome_fa-tasks_fas_#d35968'
                ],
                'SurveyDocument' => [
                    'documentType' => 'surveydocument',
                    'picto'        => 'fontawesome_fa-marker_fas_#d35968'
                ]
            ];
            if (!digiquali_feature_enabled('control')) {
                unset($types['ControlDocument']);
            }
            if (!digiquali_feature_enabled('survey')) {
                unset($types['SurveyDocument']);
            }
            $this->results = $types;
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the saturneAdminObjectConst function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function saturneAdminObjectConst(array $parameters): int
    {
        if (strpos($parameters['context'], 'surveyadmin') !== false) {
            $constArray['digiquali'] = [
                'DisplayMedias' => [
                    'name'        => 'DisplayMediasSample',
                    'description' => 'DisplaySurveyMediasSampleDescription',
                    'code'        => 'DIGIQUALI_SURVEY_DISPLAY_MEDIAS',
                ],
                'UseLargeSizeMedia' => [
                    'name'        => 'UseLargeSizeMedia',
                    'description' => 'UseLargeSizeMediaDescription',
                    'code'        => 'DIGIQUALI_SURVEY_USE_LARGE_MEDIA_IN_GALLERY',
                ],
                'AutoSaveActionQuestionAnswer' => [
                    'name'        => 'AutoSaveActionQuestionAnswer',
                    'description' => 'AutoSaveActionQuestionAnswerDescription',
                    'code'        => 'DIGIQUALI_SURVEYDET_AUTO_SAVE_ACTION',
                ]
            ];
            $this->results = $constArray;

            return 1; // or return 1 to replace standard code
        }

        if (strpos($parameters['context'], 'controladmin') !== false) {
            $constArray['digiquali'] = [
                'DisplayMedias' => [
                    'name'        => 'DisplayMediasSample',
                    'description' => 'DisplayControlMediasSampleDescription',
                    'code'        => 'DIGIQUALI_CONTROL_DISPLAY_MEDIAS',
                ],
                'UseLargeSizeMedia' => [
                    'name'        => 'UseLargeSizeMedia',
                    'description' => 'UseLargeSizeMediaDescription',
                    'code'        => 'DIGIQUALI_CONTROL_USE_LARGE_MEDIA_IN_GALLERY',
                ],
                'LockControlOutdatedEquipment' => [
                    'name'        => 'LockControlOutdatedEquipment',
                    'description' => 'LockControlOutdatedEquipmentDescription',
                    'code'        => 'DIGIQUALI_LOCK_CONTROL_OUTDATED_EQUIPMENT',
                ],
                'AutoSaveActionQuestionAnswer' => [
                    'name'        => 'AutoSaveActionQuestionAnswer',
                    'description' => 'AutoSaveActionQuestionAnswerDescription',
                    'code'        => 'DIGIQUALI_CONTROLDET_AUTO_SAVE_ACTION',
                ],
                'EnablePublicControlHistory' => [
                    'name'        => 'EnablePublicControlHistory',
                    'description' => 'EnablePublicControlHistoryDescription',
                    'code'        => 'DIGIQUALI_ENABLE_PUBLIC_CONTROL_HISTORY',
                ],
                'ShowQcFrequencyPublicInterface' => [
                    'name'        => 'ShowQcFrequencyPublicInterface',
                    'description' => 'ShowQcFrequencyPublicInterfaceDescription',
                    'code'        => 'DIGIQUALI_SHOW_QC_FREQUENCY_PUBLIC_INTERFACE',
                ],
                'ShowLastControlFirstOnPublicHistory' => [
                    'name'        => 'ShowLastControlFirstOnPublicHistory',
                    'description' => 'ShowLastControlFirstOnPublicHistoryDescription',
                    'code'        => 'DIGIQUALI_SHOW_LAST_CONTROL_FIRST_ON_PUBLIC_HISTORY',
                ],
                'ShowPendingControlsOnPublicHistory' => [
                    'name'        => 'ShowPendingControlsOnPublicHistory',
                    'description' => 'ShowPendingControlsOnPublicHistoryDescription',
                    'code'        => 'DIGIQUALI_SHOW_PENDING_CONTROLS_ON_PUBLIC_HISTORY',
                ],
                'ShowAddControlButtonOnPublicInterface' => [
                    'name'        => 'ShowAddControlButtonOnPublicInterface',
                    'description' => 'ShowAddControlButtonOnPublicInterfaceDescription',
                    'code'        => 'DIGIQUALI_SHOW_ADD_CONTROL_BUTTON_ON_PUBLIC_INTERFACE',
                ],
                'ShowParentLinkedObjectOnPublicInterface' => [
                    'name'        => 'ShowParentLinkedObjectOnPublicInterface',
                    'description' => 'ShowParentLinkedObjectOnPublicInterfaceDescription',
                    'code'        => 'DIGIQUALI_SHOW_PARENT_LINKED_OBJECT_ON_PUBLIC_INTERFACE',
                ]
            ];

            // The settings of the features turned off are left out, their values are kept
            if (!digiquali_feature_enabled('controlequipment')) {
                unset($constArray['digiquali']['LockControlOutdatedEquipment']);
            }
            if (!digiquali_feature_enabled('publichistory')) {
                $constArray['digiquali'] = array_diff_key($constArray['digiquali'], array_flip([
                    'EnablePublicControlHistory',
                    'ShowQcFrequencyPublicInterface',
                    'ShowLastControlFirstOnPublicHistory',
                    'ShowPendingControlsOnPublicHistory',
                    'ShowAddControlButtonOnPublicInterface',
                    'ShowParentLinkedObjectOnPublicInterface',
                ]));
            } elseif (!digiquali_feature_enabled('mobileapp')) {
                // The control is created in the mobile app
                unset($constArray['digiquali']['ShowAddControlButtonOnPublicInterface']);
            }
            $this->results = $constArray;

            return 1; // or return 1 to replace standard code
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the saturnePrintFieldListSearch function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @param  object $object    Current object
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function saturnePrintFieldListSearch(array $parameters, object $object): int
    {
        global $conf;

        if (preg_match('/surveylist|controllist/', $parameters['context'])) {
            $out = [];

            if ($parameters['key'] == 'fk_sheet') {
                require_once __DIR__ . '/sheet.class.php';
                $sheet = new Sheet($this->db);

                $out[$parameters['key']] = $sheet->selectSheetList(GETPOST('fromtype') == 'fk_sheet' ? GETPOST('fromid') : $parameters['search'][$parameters['key']] ?? 0,'search_fk_sheet','s.type = "' . $object->element . '"');
            }

            $this->results = $out;
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the addMoreMassActions function : replacing the parent's function with the one below
     *
     * @param  array  $parameters Hook metadata (context, etc...)
     * @return int                0 < on error, 0 on success, 1 to replace standard code
     */
    public function addMoreMassActions(array $parameters): int
    {
        global $langs;

        if (strpos($parameters['context'], 'questionlist') !== false) {
            $arrayOfMassactions['prelock']           = '<span class="fas fa-lock-open paddingrightonly"></span>' . $langs->trans('Lock');
            $arrayOfMassactions['pre_add_questions'] = '<span class="fas fa-plus-circle paddingrightonly"></span>' . $langs->transnoentities('AddToSheet');

            $out  = '<option value="prelock" data-html="' . dol_escape_htmltag($arrayOfMassactions['prelock']) . '">' . $arrayOfMassactions['prelock'] . '</option>';
            $out .= '<option value="pre_add_questions" data-html="' . dol_escape_htmltag($arrayOfMassactions['pre_add_questions']) . '">' . $arrayOfMassactions['pre_add_questions'] . '</option>';
            $this->resprints = $out;
        }

        if (!empty($this->getQRCodeObjectMetadata($parameters['context']))) {
            $langs->load('digiquali@digiquali');

            $label = '<span class="fas fa-qrcode paddingrightonly"></span>' . $langs->transnoentities('GenerateQRCodes');

            $this->resprints = '<option value="pre_generate_qrcodes" data-html="' . dol_escape_htmltag($label) . '">' . $label . '</option>';
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the doPreMassActions function : replacing the parent's function with the one below
     *
     * @param  array    $parameters Hook metadata (context, etc...)
     * @return int                  0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function doPreMassActions(array $parameters): int
    {
        global $form, $langs;

        if (strpos($parameters['context'], 'questionlist') !== false) {
            if ($parameters['massaction'] == 'prelock') {
                $this->resprints = $form->formconfirm($_SERVER['PHP_SELF'], $langs->trans('ConfirmMassLock'), $langs->trans('ConfirmMassLockingQuestion', count($parameters['toselect'])), 'lock', null, '', 0, 200, 500, 1);
            }

            if ($parameters['massaction'] == 'pre_add_questions') {
                require_once __DIR__ . '/question.class.php';
                require_once __DIR__ . '/sheet.class.php';
                $question = new Question($this->db);
                $sheet    = new Sheet($this->db);
                $sheets   = $sheet->fetchAll('', '', 0, 0, ['customsql' => 't.status = ' . Sheet::STATUS_VALIDATED]);
                if (is_array($sheets) && !empty($sheets)) {
                    // Questions already linked to a sheet are ignored when the mass action runs, tell how many are concerned for each sheet
                    $questionElement = $question->module . '_' . $question->element;
                    $sheetArray      = [];
                    foreach ($sheets as $sheetToSelect) {
                        $sheetToSelect->fetchObjectLinked($sheetToSelect->id, $sheetToSelect->module . '_' . $sheetToSelect->element, null, $questionElement, 'OR', 1, 'position', 0);
                        $linkedQuestionIds = $sheetToSelect->linkedObjectsIds[$questionElement] ?? [];
                        $nbAlreadyInSheet  = count(array_intersect($parameters['toselect'], $linkedQuestionIds));

                        $sheetArray[$sheetToSelect->id] = $sheetToSelect->ref . ' - ' . $sheetToSelect->label . ($nbAlreadyInSheet > 0 ? ' (' . $langs->trans('NbQuestionsAlreadyInSheet', $nbAlreadyInSheet) . ')' : '');
                    }
                    $formQuestion = [
                        ['type' => 'select', 'name' => 'sheet', 'label' => $langs->trans('Sheet'), 'values' => $sheetArray, 'morecss' => 'maxwidth400 maxwidth200onsmartphone']
                    ];
                    $this->resprints = $form->formconfirm($_SERVER['PHP_SELF'], $langs->trans('ConfirmMassAddQuestion'), $langs->trans('ConfirmMassAddingQuestion', count($parameters['toselect'])) . '<br>' . $langs->trans('QuestionsInSheetWillBeIgnored'), 'add_questions', $formQuestion, '', 0, 200, 500, 1);
                } else {
                    setEventMessages('<a href="' . dol_buildpath('/digiquali/view/sheet/sheet_list.php', 1) . '">' . $langs->transnoentities('ObjectNotFound', img_picto('', $sheet->picto, 'class="paddingrightonly"') . $langs->transnoentities(ucfirst($sheet->element))) . '</a>', [], 'warnings');
                }
            }
        }

        // projet/tasks/time.php calls this hook without 'massaction' (only massactions_pre.tpl.php passes it)
        if (($parameters['massaction'] ?? '') == 'pre_generate_qrcodes' && !empty($this->getQRCodeObjectMetadata($parameters['context']))) {
            // format_cards.lib.php fills $_Avery_Labels at include time with the $db of the including scope
            global $_Avery_Labels, $db;

            require_once DOL_DOCUMENT_ROOT . '/core/lib/format_cards.lib.php';

            $langs->load('digiquali@digiquali');

            $labelFormats = [];
            foreach ($_Avery_Labels as $code => $labelFormat) {
                $labelFormats[$code] = $labelFormat['name'];
            }
            $formQuestion = [
                ['type' => 'select', 'name' => 'modellabel', 'label' => $langs->trans('QRCodeLabelFormat'), 'values' => $labelFormats, 'default' => getDolGlobalString('ADHERENT_ETIQUETTE_TYPE', 'L7163'), 'morecss' => 'maxwidth400 maxwidth200onsmartphone']
            ];
            $this->resprints = $form->formconfirm($_SERVER['PHP_SELF'], $langs->trans('GenerateQRCodes'), $langs->trans('ConfirmMassGenerateQRCodes', count($parameters['toselect'])), 'generate_qrcodes', $formQuestion, '', 0, 200, 500, 1);
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the saturneSetVarsFromFetchObj function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @param  object $object    Current object
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function saturneSetVarsFromFetchObj(array $parameters, object $object): int
    {
        global $conf;

        if (preg_match('/surveylist|controllist/', $parameters['context'])) {
            // Load Saturne libraries
            dol_include_once('/saturne/class/saturnesignature.class.php');

            // Load DigiQuali libraries
            require_once __DIR__ . '/sheet.class.php';

            $signatory = new SaturneSignature($this->db, 'digiquali', $object->element);
            $sheet     = new Sheet($this->db);

            $object->fetchLines();
            // This hook serves both the control and the survey list, so the target type must follow the
            // current object: a hard-coded 'digiquali_control' finds no link at all for a survey
            $object->fetchObjectLinked('', '', $object->id, 'digiquali_' . $object->element);

            // A failed fetch() leaves the object as it was, so an unfetched sheet must not reach the cache
            if ($sheet->fetch($object->fk_sheet) > 0) {
                $sheet->fetchObjectLinked($object->fk_sheet, 'digiquali_' . $sheet->element, null, '', 'OR', 1, 'position');
                $conf->cache['sheet'] = $sheet;
            } else {
                $conf->cache['sheet'] = null;
            }

            $filter      = ['customsql' => 'fk_object = ' . $object->id . ' AND status > 0 AND object_type = "' . $object->element . '"'];
            $signatories = $signatory->fetchAll('', 'role', 0, 0, $filter);

            $conf->cache['signatories'] = $signatories;
            $conf->cache['contact']     = [];
            $conf->cache['user']        = [];
            $conf->cache['thirdparty']  = [];
            if (is_array($signatories) && !empty($signatories)) {
                foreach ($signatories as $signatory) {
                    $contact = null; // An unresolved contact must not leak from the previous signatory
                    // fetch user or contact depending on the element type of the signatory
                    if ($signatory->element_type == 'user') {
                        $userTmp = new User($this->db);
                        $userTmp->fetch($signatory->element_id);
                        // fetch contact if user has one linked
                        if ($userTmp->contact_id > 0) {
                            $contact = new Contact($this->db);
                            $contact->fetch($userTmp->contact_id);
                        }
                        $conf->cache['user'][$signatory->role][$signatory->id] = $userTmp;
                    } elseif ($signatory->element_type == 'socpeople') {
                        $contact = new Contact($this->db);
                        $contact->fetch($signatory->element_id);
                    }
                    if (!empty($contact->fk_soc)) {
                        $thirdparty = new Societe($this->db);
                        $thirdparty->fetch($contact->fk_soc);
                        $conf->cache['contact'][$signatory->role][$signatory->id] = $contact;
                        $conf->cache['thirdparty'][$signatory->id]                = $thirdparty;
                    }
                }
            }
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the saturnePrintFieldListLoopObject function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @param  object $object    Current object
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     * @throws Exception
     */
    public function saturnePrintFieldListLoopObject(array $parameters, object $object): int
    {
        global $conf, $langs, $db;

        if (strpos($parameters['context'], 'questionlist') !== false) {
            $out = [];

            if ($parameters['key'] == 'type') {
                $out[$parameters['key']] = $object->showOutputField($parameters['val'], $parameters['key'], $langs->trans($object->{$parameters['key']}), '');
            }

            $this->results = $out;
        }

        if (preg_match('/\bsheetlist\b/', $parameters['context'])) {
            $out = [];

            if ($parameters['key'] == 'nb_questions') {
                $allQuestions               = $object->fetchAllQuestions();
                $out[$parameters['key']]    = is_array($allQuestions) ? count($allQuestions) : 0;
            }

            if ($parameters['key'] == 'photo') {
                $out[$parameters['key']] = saturne_show_medias_linked('digiquali', $conf->digiquali->multidir_output[$object->entity] . '/sheet/' . $object->ref . '/photos/', 'small', 0, 0, 0, 0, 50, 50, 0, 0, 0, 'sheet/' . $object->ref . '/photos/', $object, 'photo', 0, 0);
            }

            // element_linked stores the controllable object types as a JSON map ({"project":1}), which the
            // generic list would print as is: render the object labels instead of the raw JSON
            if ($parameters['key'] == 'element_linked') {
                $objectsMetadata = $conf->cache['objectsMetadata'] ?? [];
                $linkedElements  = json_decode($object->element_linked ?? '', true);
                $labels          = [];
                if (is_array($linkedElements)) {
                    foreach ($linkedElements as $objectType => $isObjectLinked) {
                        if (empty($isObjectLinked)) {
                            continue;
                        }
                        // An imported model can carry an object type this instance does not know (module
                        // disabled or not installed): fall back on the type itself rather than dropping it
                        $objectMetadata = $objectsMetadata[$objectType] ?? [];
                        $picto          = !empty($objectMetadata['picto']) ? img_picto('', $objectMetadata['picto'], 'class="pictofixedwidth"') : '';
                        $labels[]       = $picto . $langs->trans(!empty($objectMetadata['langs']) ? $objectMetadata['langs'] : ucfirst($objectType));
                    }
                }
                // Always feed the column, an empty value would let the template fall back on the raw field
                $out[$parameters['key']] = !empty($labels) ? implode('<br>', $labels) : '<span class="opacitymedium">' . $langs->trans('None') . '</span>';
            }

            $this->results = $out;
        }

        if (preg_match('/surveylist|controllist/', $parameters['context'])) {
            $out = [];

            if ($parameters['key'] == 'fk_sheet') {
                $out[$parameters['key']] = isset($conf->cache['sheet']) ? $conf->cache['sheet']->getNomUrl(1, '', 0, 'maxwidth200onsmartphone maxwidth300', -1, 1) : '';
            }

            // Linked element columns (contract, project, product, etc.) are fed by llx_element_element.
            // Every linked type must be scanned: an object linked to both a contract and a project has
            // to fill both columns, not only the one of the first type returned by fetchObjectLinked()
            $objectsMetadata = $conf->cache['objectsMetadata'] ?? [];
            if (!empty($object->linkedObjects) && is_array($objectsMetadata)) {
                foreach ($objectsMetadata as $objectMetadata) {
                    if (empty($objectMetadata['conf']) || $parameters['key'] != $objectMetadata['post_name']) {
                        continue;
                    }
                    $linkedObjects = $object->linkedObjects[$objectMetadata['link_name']] ?? [];
                    if (empty($linkedObjects)) {
                        continue;
                    }
                    $links = [];
                    foreach ($linkedObjects as $linkedObject) {
                        $links[] = $linkedObject->getNomUrl(1);
                    }
                    $out[$parameters['key']] = implode('<br>', $links);
                }
            }

            // Single linked object column : the elements of every type, in the order the column is sorted on
            if ($parameters['key'] == 'linked_object') {
                $links = [];
                foreach ($this->getLinkedObjectTypes() as $linkName => $objectMetadata) {
                    foreach ($object->linkedObjects[$linkName] ?? [] as $linkedObject) {
                        $links[] = $linkedObject->getNomUrl(1);
                    }
                }
                // Always feed the column, an empty value would let the template fall back on a field the object does not have
                $out[$parameters['key']] = !empty($links) ? implode('<br>', $links) : '&nbsp;';
            }

            if ($parameters['key'] == 'registration_certificate') {
                $links = [];
                foreach ($this->getRegistrationCertificates($object) as $registrationCertificate) {
                    $links[] = $registrationCertificate->getNomUrl(1);
                }
                // Always feed the column, an empty value would let the template fall back on a field the object does not have
                $out[$parameters['key']] = !empty($links) ? implode('<br>', $links) : '&nbsp;';
            }

            // The controls tab of a product carries a warehouse column on its lots/serials list. A
            // control has no warehouse of its own : it gets the ones holding the lot it concerns,
            // read from the stock map the page cached
            if ($parameters['key'] == 'warehouse' && !empty($conf->cache['digiqualiProductLotStock'])) {
                $warehouseLinks = [];
                foreach ($object->linkedObjects['productlot'] ?? [] as $linkedLot) {
                    foreach ($conf->cache['digiqualiProductLotStock'][$linkedLot->id]['warehouses'] ?? [] as $warehouse) {
                        $warehouseLinks[$warehouse->id] = $warehouse->getNomUrl(1);
                    }
                }
                $out[$parameters['key']] = implode('<br>', $warehouseLinks);
            }

            if ($parameters['key'] == 'days_remaining_before_next_control') {
                if (dol_strlen($object->next_control_date) > 0) {
                    $nextControl          = (int) round(($object->next_control_date - dol_now('tzuser'))/(3600 * 24));
                    $nextControlDateColor = $object->getNextControlDateColor();
                    $out[$parameters['key']] = '<div class="wpeo-button" style="background-color: ' . $nextControlDateColor .'; border-color: ' . $nextControlDateColor . ' ">' . $nextControl . '</div>';
                }
            }

            if ($parameters['key'] == 'verdict') {
                $verdictColor            = $object->{$parameters['key']} == 1 ? 'green' : ($object->{$parameters['key']} == 2 ? 'red' : 'grey');
                $out[$parameters['key']] = '<div class="wpeo-button button-' . $verdictColor . '">' . $object->fields['verdict']['arrayofkeyval'][(!empty($object->{$parameters['key']})) ? $object->{$parameters['key']} : 0] . '</div>';
            }

            if ($parameters['key'] == 'question_answered') {
                $NbQuestion  = 0;
                $questionIds = isset($conf->cache['sheet']) ? ($conf->cache['sheet']->linkedObjectsIds['digiquali_question'] ?? []) : [];
                if (is_array($questionIds) && !empty($questionIds)) {
                    $NbQuestion = count($questionIds);
                    $NbAnswer   = 0;
                    if (is_array($object->lines) && !empty($object->lines)) {
                        foreach ($object->lines as $objectLine) {
                            if (dol_strlen($objectLine->answer) > 0) {
                                $NbAnswer++;
                            }
                        }
                    }
                    $out[$parameters['key']]  = $NbAnswer . '/' . $NbQuestion;
                    $out[$parameters['key']] .= ($NbQuestion == $NbAnswer && $object->status == $object::STATUS_DRAFT ? img_picto($langs->transnoentities('ObjectReadyToValidate', dol_strtolower($langs->transnoentities(ucfirst($object->element)))), 'check') : '');
                }
            }

            if ($parameters['key'] == 'last_status_date') {
                if (!isset($conf->cache['lastStatusDatesIds'])) {
                    $conf->cache['lastStatusDatesIds'] = $this->getListPageObjectIds();
                    $conf->cache['lastStatusDates']    = $this->loadLastStatusDates($object, $conf->cache['lastStatusDatesIds']);
                }
                if (!in_array($object->id, $conf->cache['lastStatusDatesIds'], true)) {
                    // The page ids could not be determined, so load this row alone rather than show nothing
                    $conf->cache['lastStatusDatesIds'][] = $object->id;
                    $conf->cache['lastStatusDates']     += $this->loadLastStatusDates($object, [$object->id]);
                }

                $out[$parameters['key']] = '';
                $actionCommCode          = ['VALIDATE' => 'ValidationDate', 'UNVALIDATE' => 'ReopeningDate', 'LOCK' => 'LockingDate', 'ARCHIVE' => 'ArchivingDate'];
                foreach ($actionCommCode as $code => $date) {
                    $lastActionDate = $conf->cache['lastStatusDates'][$object->id]['AC_' . dol_strtoupper($object->element) . '_' . $code] ?? 0;
                    if ($lastActionDate > 0) {
                        $out[$parameters['key']] .= $langs->trans($date) . '<br>' . dol_print_date($lastActionDate, 'dayhour') . '<br>';
                    }
                }
            }

            if ($parameters['key'] == 'average_percentage_questions' || $parameters['key'] == 'verdict_object') {
                $questions = isset($conf->cache['sheet']) ? ($conf->cache['sheet']->linkedObjects['digiquali_question'] ?? []) : [];
                if (is_array($questions) && !empty($questions)) {
                    $questions = array_column($questions, null, 'id');
                }

                $answers = [];
                if (is_array($object->lines) && !empty($object->lines)) {
                    foreach ($object->lines as $objectLine) {
                        if (!isset($questions[$objectLine->fk_question]) || $questions[$objectLine->fk_question]->type !== 'Percentage') {
                            continue; // Skip questions the sheet no longer carries, and non-percentage ones
                        }
                        if (!is_numeric($objectLine->answer)) {
                            continue; // An unanswered question holds '', which array_sum() cannot add
                        }
                        $answers[] = (float) $objectLine->answer;
                    }
                }

                $mean = 0;
                if (!empty($answers)) {
                    $mean = array_sum($answers) / count($answers);
                }

                if ($parameters['key'] == 'average_percentage_questions') {
                    $out[$parameters['key']] = round($mean, 2) . ' %';
                } elseif ($parameters['key'] == 'verdict_object') {
                    // A survey nobody answered yet is not failed: N/A, not KO (same computation as Survey::isCorrect())
                    [$numberOfAnsweredQuestions, , $correctPoints, $totalPoints, $atLeastOneIncorrectSubGroup] = $object->calculatePoints();
                    if (empty($numberOfAnsweredQuestions)) {
                        $out[$parameters['key']] = '<span class="wpeo-button button-grey badge-status">' . $langs->transnoentities('NotApplicable') . '</span>';
                    } else {
                        $isCorrect = !$atLeastOneIncorrectSubGroup && $object->isCorrectFromPoints($correctPoints, $totalPoints);
                        $out[$parameters['key']] = '<span class="wpeo-button button-' . ($isCorrect ? 'green' : 'red') . ' badge-status' . '">' . ($isCorrect ? $langs->transnoentities('OK') : $langs->transnoentities('KO')) . '</span>';
                    }
                }
            }

            $signatoriesInDictionary = $conf->cache['signatoriesInDictionary'];
            if (is_array($signatoriesInDictionary) && !empty($signatoriesInDictionary)) {
                $users       = $conf->cache['user'];
                $contacts    = $conf->cache['contact'];
                $signatories = $conf->cache['signatories'];
                foreach ($signatoriesInDictionary as $signatoryInDictionary) {
                    if ($parameters['key'] == $signatoryInDictionary->ref) {
                        if (is_array($signatories) && !empty($signatories)) {
                            $out[$parameters['key']] = '';
                            foreach ($signatories as $signatory) {
                                if ($signatory->role != $signatoryInDictionary->ref) {
                                    continue;
                                }
                                switch ($signatory->attendance) {
                                    case 1:
                                        $cssButton = '#0d8aff';
                                        $userIcon  = 'fa-user-clock';
                                        break;
                                    case 2:
                                        $cssButton = '#e05353';
                                        $userIcon  = 'fa-user-slash';
                                        break;
                                    default:
                                        $cssButton = '#47e58e';
                                        $userIcon  = 'fa-user';
                                        break;
                                }
                                // Only the roles holding a signatory are cached, so both lookups can miss
                                $roleUsers    = $users[$signatory->role] ?? [];
                                $roleContacts = $contacts[$signatory->role] ?? [];

                                $signatoryName = '';
                                if (!empty($roleUsers[$signatory->id])) {
                                    $signatoryName = $roleUsers[$signatory->id]->getNomUrl(1, '', 0, 0, 24, 1);
                                } elseif (!empty($roleContacts[$signatory->id])) {
                                    $signatoryName = $roleContacts[$signatory->id]->getNomUrl(1);
                                }
                                if (dol_strlen($signatoryName) == 0) {
                                    continue; // Neither the user nor the contact could be loaded
                                }

                                $out[$parameters['key']] .= $signatoryName . ' - ' . $signatory->getLibStatut(3);
                                $out[$parameters['key']] .= ' - <i class="fas ' . $userIcon . '" style="color: ' . $cssButton . '"></i><br>';
                            }
                        }
                    }
                }
            }

            if ($parameters['key'] == 'society_attendants') {
                $thirdparties = $conf->cache['thirdparty'];
                if (is_array($thirdparties) && !empty($thirdparties)) {
                    $out[$parameters['key']]  = '';
                    $alreadyAddedThirdParties = [];
                    foreach ($thirdparties as $thirdparty) {
                        if (!empty($thirdparty->id) && !in_array($thirdparty->id, $alreadyAddedThirdParties)) {
                            $out[$parameters['key']] .= $thirdparty->getNomUrl(1) . '<br>';
                        }
                        $alreadyAddedThirdParties[] = $thirdparty->id;
                    }
                }
            }

            $this->results = $out;
        } elseif (preg_match('/controldetlist/', $parameters['context'])) {
            $out = [];

            if ($parameters['key'] == 'tasks') {
                $sqlGetTasks = "SELECT DISTINCT pt.rowid, pt.ref
                        	FROM ".MAIN_DB_PREFIX."projet_task as pt
                        	INNER JOIN ".MAIN_DB_PREFIX."element_element as dt
                        		ON dt.fk_source = ".$object->id."
                        		AND dt.sourcetype = '".$object->element."'
                        		AND dt.targettype = 'project_task'
                        	WHERE dt.fk_target = pt.rowid";

                $resqlTasks = $db->query($sqlGetTasks);
                if ($resqlTasks) {
                    $task = new Task($db);
                    while ($objTask = $db->fetch_object($resqlTasks)) {
                        $task->fetch($objTask->rowid);
                        $out[$parameters['key']] .= $task->getNomUrl() . '<br>';
                    }
                }
            } elseif ($parameters['key'] == 'question_type') {
                $question = new Question($db);

                if ($object->fk_question) {
                    $question->fetch($object->fk_question);
                    $out[$parameters['key']] = $langs->trans($question->type);
                }
            } elseif ($parameters['key'] == 'answer') {
                if ($object->answer) {
                    // A duration answer is a number of seconds, not the position of an answer row
                    require_once __DIR__ . '/../class/question.class.php';

                    $question = new Question($db);
                    $question->fetch($object->fk_question);

                    if ($question->type == Question::TYPE_DURATION) {
                        require_once __DIR__ . '/../lib/digiquali_answer.lib.php';
                        $out[$parameters['key']] = digiquali_format_duration($object->answer);
                    } elseif ($question->type == Question::TYPE_PHOTO_MULTIPLE) {
                        // A JSON of rows per photo : the list only has room for their count
                        require_once __DIR__ . '/../lib/digiquali_answer.lib.php';
                        $out[$parameters['key']] = dol_escape_htmltag(digiquali_photo_multiple_summary($object->answer));
                    } else {
                        // The stored answer comes from whoever answered : read as the positions of the answers picked (a
                        // multiple choice holds several, separated by commas), shown escaped
                        $labels = [];
                        foreach (array_unique(array_filter(array_map('intval', explode(',', (string) $object->answer)))) as $position) {
                            $answer = new Answer($db);
                            if ($answer->fetch(0, '', ' AND t.position = ' . ((int) $position) . ' AND t.fk_question = ' . ((int) $object->fk_question)) > 0 && dol_strlen((string) $answer->value) > 0) {
                                $labels[] = $answer->value;
                            }
                        }
                        $out[$parameters['key']] = dol_escape_htmltag(implode(', ', $labels)) . ' <span class="opacitymedium" title="value">(' . dol_escape_htmltag((string) $object->answer) . ')</span>';
                    }
                }
            }

            $this->results = $out;
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the addSearchEntry function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function addSearchEntry(array $parameters): int
    {
        global $langs, $user;

        if (strpos($parameters['context'], 'searchform') !== false) {
            $position      = 0;
            $moduleNum     = 436301;
            $searchEntries = [];
            $objects       = ['question' => 'question', 'sheet' => 'list', 'control' => 'tasks', 'survey' => 'marker'];
            foreach ($objects as $objectName => $picto) {
                if ($user->hasRight('digiquali', $objectName, 'read') && digiquali_feature_enabled($objectName == 'question' ? 'sheet' : $objectName)) {
                    $position += 10;
                    $searchEntries['searchinto' . $objectName] = [
                        'position' => $moduleNum . sprintf('%02d', $position),
                        'img'      => 'fontawesome_fa-' . $picto . '_fas_#d35968',
                        'label'    => $langs->trans(ucfirst($objectName)),
                        'text'     => img_picto('', 'fontawesome_fa-' . $picto . '_fas_#d35968', 'class="pictofixedwidth"') . $langs->trans(ucfirst($objectName)),
                        'url'      => dol_buildpath('/digiquali/view/' . $objectName . '/' . $objectName . '_list.php', 1) . '?mainmenu=digiquali' . (!empty($parameters['search_boxvalue']) ? '&search_all=' . urlencode($parameters['search_boxvalue']) : '')
                    ];
                }
            }

            $this->results = $searchEntries;
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the saturneExtendGetObjectsMetadata function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function saturneExtendGetObjectsMetadata(array $parameters): int
    {
        // Paths relative to DOL_DOCUMENT_ROOT as installed (custom/digiquali on a standard install): Saturne < 23.3.0 and older
        // readers prepend DOL_DOCUMENT_ROOT, newer ones use dol_buildpath(). Bare name only outside the main document root
        $moduleDir  = dol_buildpath('/digiquali', 0);
        $modulePath = strpos($moduleDir, DOL_DOCUMENT_ROOT . '/') === 0 ? substr($moduleDir, strlen(DOL_DOCUMENT_ROOT) + 1) : 'digiquali';


        //@todo faire les autres object

        /*
            sheet prob sur fk_skeet/fatal sur sheet
            control problème
        */
        $objects = ['question' => 'comments', 'answer' => 'arrow-right', /*'sheet' => 'list', */ 'control' => 'tasks', 'survey' => 'marker'];
        foreach ($objects as $objectName => $picto) {
            $objectsMetadata['digiquali_' . $objectName] = [
                'mainmenu'       => 'digiquali',
                'leftmenu'       => '',
                'langs'          => ucfirst($objectName),
                'langfile'       => 'digiquali@digiquali',
                'picto'          => 'fontawesome_fa-' . $picto . '_fas_#d35968',
                'color'          => '#d35968',
                'class_name'     => ucfirst($objectName),
                'post_name'      => 'fk_' . $objectName,
                'link_name'      => 'digiquali_' . $objectName,
                'tab_type'       => $objectName,
                'table_element'  => 'digiquali_' . $objectName,
                'name_field'     => 'ref, label',
                'label_field'    => 'label',
                'hook_name_card' => $objectName . 'list',
                'hook_name_list' => $objectName . 'card',
                'create_url'     => $modulePath . '/view/' . $objectName . '/' . $objectName . '_card.php?action=create',
                'class_path'     => $modulePath . '/class/' . $objectName . '.class.php',
                'lib_path'       => $modulePath . '/lib/digiquali_' . $objectName . '.lib.php'
            ];
        }

        // objects specificataions
        $objectsMetadata['digiquali_answer']['create_url'] = '';

        $this->results = $objectsMetadata;

        return 0; // or return 1 to replace standard code
    }

    /**
     * Overloading the saturneMoreObjectsMetadata function : replacing the parent's function with the one below
     *
     * @param  array $parameters Hook metadata (context, etc...)
     * @return int               0 < on error, 0 on success, 1 to replace standard code
     */
    public function saturneMoreObjectsMetadata(array $parameters): int
    {
        if (preg_match('/surveycard|surveylist|digiqualiindex|sheetadmin|controlcard|controllist|sheetcard/', $parameters['context'])) {
            $confCode = 'DIGIQUALI_SHEET_LINK_' . dol_strtoupper($parameters['objectType']);
            $moreObjectsMetadata = [
                'code'       => $confCode,
                'conf'       => getDolGlobalString($confCode),
                'name'       => 'Link' . ucfirst($parameters['objectType']),
                'description'=> 'Link' . ucfirst($parameters['objectType']) . 'Description',
            ];
            $this->results = $moreObjectsMetadata;
        }

        return 0; // or return 1 to replace standard code
    }

    /**
     * Get the URL of the public control history of an object, as short as possible for QR codes
     *
     * An EasyURL link set for this page wins, whether it leads to the signed URL or to the former unsigned one (QR codes
     * stuck before signing), otherwise a Saturne short URL of the signed URL is created on first call.
     * The full signed URL is kept only when Saturne is too old to provide short URLs.
     *
     * @param  CommonObject $object Object whose controls are shown (product lot, ...)
     * @return string               Public URL
     * @throws Exception
     */
    protected function getPublicControlHistoryUrl(CommonObject $object): string
    {
        global $user;

        require_once __DIR__ . '/../lib/digiquali_control.lib.php';

        $fullUrl = digiquali_public_control_history_url($object);

        if (isModEnabled('easyurl')) {
            require_once dol_buildpath('/easyurl/class/shortener.class.php');

            $urls      = "'" . $this->db->escape($fullUrl) . "', '" . $this->db->escape(digiquali_public_control_history_url($object, false)) . "'";
            $shortener = new Shortener($this->db);
            if ($shortener->fetch(0, '', ' AND t.original_url IN (' . $urls . ')') > 0 && !empty($shortener->short_url)) {
                return $shortener->short_url;
            }
        }

        // Saturne provides short URLs since its s/ entry point
        if (is_file(dol_buildpath('/saturne/s/index.php'))) {
            dol_include_once('/saturne/class/saturneredirection.class.php');

            $saturneRedirection = new SaturneRedirection($this->db);

            $shortUrl = $saturneRedirection->getShortUrl($fullUrl, $user);
            if ($shortUrl !== '') {
                return $shortUrl;
            }
        }

        return $fullUrl;
    }

    /**
     * Get the link to the public control history of an object, with its copy button
     *
     * @param  CommonObject $object Object whose controls are shown (product lot, ...)
     * @return string               HTML link
     * @throws Exception
     */
    protected function getPublicControlHistoryLink(CommonObject $object): string
    {
        $url = $this->getPublicControlHistoryUrl($object);

        $out  = '<a href="' . dol_escape_htmltag($url) . '" target="_blank" title="URL : ' . dol_escape_htmltag($url) . '"><i class="fas fa-external-link-alt paddingrightonly"></i>' . dol_escape_htmltag(dol_trunc($url, 64)) . '</a>';
        $out .= showValueWithClipboardCPButton($url, 0, 'none');

        return $out;
    }

    /**
     * Get the registry entry of the object listed in a hook context, when it can get QR code labels
     *
     * Product lots always can, other objects once DigiQuali may control them (DIGIQUALI_SHEET_LINK_<TYPE>), while the entity
     * has the labels. Contexts are compared whole: a substring test would take supplierinvoicelist for invoicelist
     *
     * @param  string               $context Hook context, contexts joined by ":"
     * @return array<string, mixed>          Registry entry of the object, empty if none
     * @throws Exception
     */
    protected function getQRCodeObjectMetadata(string $context): array
    {
        if (!digiquali_feature_enabled('qrcodelabel')) {
            return [];
        }

        require_once __DIR__ . '/../lib/digiquali_linked_object.lib.php';

        $contexts     = explode(':', $context);
        $enabledTypes = array_merge(['productlot'], digiquali_get_enabled_linked_object_types());
        foreach (digiquali_get_linkable_objects() as $objectType => $objectMetadata) {
            if (in_array($objectType, $enabledTypes) && !empty($objectMetadata['hook_name_list']) && in_array($objectMetadata['hook_name_list'], $contexts)) {
                return $objectMetadata;
            }
        }

        return [];
    }

    /**
     * Send a PDF sheet of labels, one QR code to the public control history per object
     *
     * The label engine of Dolibarr core (printsheet, tcpdflabel template) does the layout on the chosen label format.
     * Next to the QR code: the name of the object, and the product of a product lot.
     * On success the PDF is streamed and the script ends.
     *
     * @param  array<string, mixed> $objectMetadata Registry entry of the objects
     * @param  int[]                $objectIds      Object ids
     * @param  string               $modelLabel     Label format code (llx_c_format_cards)
     * @return int                                  -1 on error, the script ends on success
     * @throws Exception
     */
    protected function generateQRCodeLabels(array $objectMetadata, array $objectIds, string $modelLabel): int
    {
        // format_cards.lib.php fills $_Avery_Labels at include time with the $db of the including scope
        global $_Avery_Labels, $conf, $db, $langs;

        require_once DOL_DOCUMENT_ROOT . '/core/lib/format_cards.lib.php';
        require_once DOL_DOCUMENT_ROOT . '/core/modules/printsheet/modules_labels.php';
        require_once DOL_DOCUMENT_ROOT . '/product/class/product.class.php';
        if (!empty($objectMetadata['class_path'])) {
            require_once dol_buildpath('/' . $objectMetadata['class_path']);
        }

        $langs->loadLangs(['errors', 'digiquali@digiquali']);

        if (!isset($_Avery_Labels[$modelLabel])) {
            $this->error = $langs->trans('ErrorFieldRequired', $langs->transnoentities('QRCodeLabelFormat'));
            return -1;
        }

        $className = (string) ($objectMetadata['class_name'] ?? '');
        $nameField = (string) ($objectMetadata['name_field'] ?? 'ref');
        if ($className === '' || !class_exists($className)) {
            $this->error = $langs->trans('ErrorRecordNotFound');
            return -1;
        }

        $records = [];
        foreach ($objectIds as $objectId) {
            $object = new $className($this->db);
            if ($objectId <= 0 || $object->fetch($objectId) <= 0) {
                continue;
            }

            $text = (string) ($object->$nameField ?? $object->ref);
            if ($object->element == 'productlot') {
                $product = new Product($this->db);
                if ($product->fetch($object->fk_product) > 0) {
                    $text .= "\n" . $product->ref;
                }
            }

            $records[] = [
                'textleft'   => '%BARCODE%',
                'textheader' => '',
                'textfooter' => '',
                'textright'  => $text,
                'code'       => $this->getPublicControlHistoryUrl($object),
                'encoding'   => 'QRCODE,M',
                'is2d'       => 1,
            ];
        }

        if (empty($records)) {
            $this->error = $langs->trans('ErrorRecordNotFound');
            return -1;
        }

        $outputDir = $conf->digiquali->multidir_output[$conf->entity] . '/temp';
        dol_mkdir($outputDir);

        $fileName = 'qrcodes_' . dol_print_date(dol_now(), 'dayhourlog') . '.pdf';
        if (doc_label_pdf_create($this->db, $records, $modelLabel, $langs, $outputDir, 'tcpdflabel', $fileName) <= 0) {
            $this->error = $langs->trans('ErrorFailToCreateFile', $fileName);
            return -1;
        }

        $this->db->close();
        exit;
    }
}
