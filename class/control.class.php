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
 * \file    class/control.class.php
 * \ingroup digiquali
 * \brief   This file is a CRUD class file for Control (Create/Read/Update/Delete).
 */

// Load Dolibarr libraries
require_once DOL_DOCUMENT_ROOT . '/core/lib/ticket.lib.php';

// Load Saturne libraries.
dol_include_once('/saturne/class/saturneobject.class.php');

// Load DigiQuali libraries
require_once __DIR__ . '/../lib/digiquali_features.lib.php';

/**
 * Class for Control.
 */
class Control extends SaturneObject
{
    /**
     * @var string Module name.
     */
    public $module = 'digiquali';

    /**
     * @var string Element type of object.
     */
    public $element = 'control';

    /**
     * @var string Name of table without prefix where object is stored. This is also the key used for extrafields management.
     */
    public $table_element = 'digiquali_control';

    /**
     * @var int Does this object support multicompany module ?
     * 0 = No test on entity, 1 = Test with field entity, 'field@table' = Test with link by field@table.
     */
    public $ismultientitymanaged = 1;

    /**
     * @var int Does object support extrafields ? 0 = No, 1 = Yes.
     */
    public $isextrafieldmanaged = 1;

    /**
     * @var string Name of icon for control. Must be a 'fa-xxx' fontawesome code (or 'fa-xxx_fa_color_size') or 'control@digiquali' if picto is file 'img/object_control.png'.
     */
    public string $picto = 'fontawesome_fa-tasks_fas_#d35968';

    public const STATUS_DELETED   = -1;
    public const STATUS_DRAFT     = 0;
    public const STATUS_VALIDATED = 1;
    public const STATUS_LOCKED    = 2;
    public const STATUS_ARCHIVED  = 3;

    /**
     * 'type' field format:
     *      'integer', 'integer:ObjectClass:PathToClass[:AddCreateButtonOrNot[:Filter[:Sortfield]]]',
     *      'select' (list of values are in 'options'),
     *      'sellist:TableName:LabelFieldName[:KeyFieldName[:KeyFieldParent[:Filter[:Sortfield]]]]',
     *      'chkbxlst:...',
     *      'varchar(x)',
     *      'text', 'text:none', 'html',
     *      'double(24,8)', 'real', 'price',
     *      'date', 'datetime', 'timestamp', 'duration',
     *      'boolean', 'checkbox', 'radio', 'array',
     *      'mail', 'phone', 'url', 'password', 'ip'
     *      Note: Filter can be a string like "(t.ref:like:'SO-%') or (t.date_creation:<:'20160101') or (t.nature:is:NULL)"
     * 'label' the translation key.
     * 'picto' is code of a picto to show before value in forms
     * 'enabled' is a condition when the field must be managed (Example: 1 or '$conf->global->MY_SETUP_PARAM' or '!empty($conf->multicurrency->enabled)' ...)
     * 'position' is the sort order of field.
     * 'notnull' is set to 1 if not null in database. Set to -1 if we must set data to null if empty '' or 0.
     * 'visible' says if field is visible in list (Examples: 0=Not visible, 1=Visible on list and create/update/view forms, 2=Visible on list only, 3=Visible on create/update/view form only (not list), 4=Visible on list and update/view form only (not create). 5=Visible on list and view only (not create/not update). Using a negative value means field is not shown by default on list but can be selected for viewing)
     * 'noteditable' says if field is not editable (1 or 0)
     * 'default' is a default value for creation (can still be overwroted by the Setup of Default Values if field is editable in creation form). Note: If default is set to '(PROV)' and field is 'ref', the default value will be set to '(PROVid)' where id is rowid when a new record is created.
     * 'index' if we want an index in database.
     * 'foreignkey'=>'tablename.field' if the field is a foreign key (it is recommanded to name the field fk_...).
     * 'searchall' is 1 if we want to search in this field when making a search from the quick search button.
     * 'isameasure' must be set to 1 or 2 if field can be used for measure. Field type must be summable like integer or double(24,8). Use 1 in most cases, or 2 if you don't want to see the column total into list (for example for percentage)
     * 'css' and 'cssview' and 'csslist' is the CSS style to use on field. 'css' is used in creation and update. 'cssview' is used in view mode. 'csslist' is used for columns in lists. For example: 'css'=>'minwidth300 maxwidth500 widthcentpercentminusx', 'cssview'=>'wordbreak', 'csslist'=>'tdoverflowmax200'
     * 'help' is a 'TranslationString' to use to show a tooltip on field. You can also use 'TranslationString:keyfortooltiponlick' for a tooltip on click.
     * 'showoncombobox' if value of the field must be visible into the label of the combobox that list record
     * 'disabled' is 1 if we want to have the field locked by a 'disabled' attribute. In most cases, this is never set into the definition of $fields into class, but is set dynamically by some part of code.
     * 'arrayofkeyval' to set a list of values if type is a list of predefined values. For example: array("0"=>"Draft","1"=>"Active","-1"=>"Cancel"). Note that type can be 'integer' or 'varchar'
     * 'autofocusoncreate' to have field having the focus on a create form. Only 1 field should have this property set to 1.
     * 'comment' is not used. You can store here any text of your choice. It is not used by application.
     * 'validate' is 1 if you need to validate with $this->validateField()
     * 'copytoclipboard' is 1 or 2 to allow to add a picto to copy value into clipboard (1=picto after label, 2=picto after value)
     *
     * Note: To have value dynamic, you can set value to 0 in definition and edit the value on the fly into the constructor.
     */

    /**
     * @var array Array with all fields and their property. Do not use it as a static var. It may be modified by constructor.
     */
    public $fields = [
        'rowid'              => ['type' => 'integer',      'label' => 'TechnicalID',      'enabled' => 1, 'position' => 10,  'notnull' => 1, 'visible' => -2, 'noteditable' => 1, 'index' => 1],
        'ref'                => ['type' => 'varchar(128)', 'label' => 'Ref',              'enabled' => 1, 'position' => 20,  'notnull' => 1, 'visible' => 4, 'showinpwa' => 1, 'noteditable' => 1, 'default' => '(PROV)', 'index' => 1, 'searchall' => 1, 'showoncombobox' => 1, 'validate' => 1],
        'ref_ext'            => ['type' => 'varchar(128)', 'label' => 'RefExt',           'enabled' => 1, 'position' => 70,  'notnull' => 0, 'visible' => -2],
        'entity'             => ['type' => 'integer',      'label' => 'Entity',           'enabled' => 1, 'position' => 80,  'notnull' => 1, 'visible' => -2, 'index' => 1],
        'date_creation'      => ['type' => 'datetime',     'label' => 'DateCreation',     'enabled' => 1, 'position' => 90,  'notnull' => 1, 'visible' => 2, 'showinpwa' => 1, 'positioncard' => 10],
        'tms'                => ['type' => 'timestamp',    'label' => 'DateModification', 'enabled' => 1, 'position' => 100, 'notnull' => 0, 'visible' => -2],
        'import_key'         => ['type' => 'varchar(14)',  'label' => 'ImportId',         'enabled' => 1, 'position' => 110, 'notnull' => 0, 'visible' => -2, 'index' => 0],
        'control_date'       => ['type' => 'date',         'label' => 'ControlDate',      'enabled' => 1, 'position' => 120, 'notnull' => 0, 'visible' => 2],
        'next_control_date'  => ['type' => 'date',         'label' => 'NextControlDate',  'enabled' => 1, 'position' => 130, 'notnull' => 0, 'visible' => 2],
        'success_rate'       => ['type' => 'real',         'label' => 'SuccessScore',     'enabled' => 1, 'position' => 140, 'notnull' => 0, 'visible' => 2, 'help' => 'PercentageValue'],
        'status'             => ['type' => 'smallint',     'label' => 'Status',           'enabled' => 1, 'position' => 220, 'notnull' => 1, 'visible' => 5, 'index' => 1, 'searchmulti' => 1, 'default' => 0, 'arrayofkeyval' => [0 => 'StatusDraft', 1 => 'Validated', 2 => 'Locked', 3 => 'Archived'], 'csslist' => 'minwidth200'],
        'label'              => ['type' => 'varchar(255)', 'label' => 'Label',            'enabled' => 1, 'position' => 30,  'notnull' => 0, 'visible' => 4, 'showinpwa' => 1, 'searchall' => 1, 'css' => 'maxwidth500 widthcentpercentminusxx', 'picto' => 'fontawesome_fa-font_fas'],
        'note_public'        => ['type' => 'html',         'label' => 'NotePublic',       'enabled' => 1, 'position' => 150, 'notnull' => 0, 'visible' => -2],
        'note_private'       => ['type' => 'html',         'label' => 'NotePrivate',      'enabled' => 1, 'position' => 160, 'notnull' => 0, 'visible' => -2],
        'verdict'            => ['type' => 'smallint',     'label' => 'Verdict',          'enabled' => 1, 'position' => 170, 'notnull' => 0, 'visible' => 2, 'showinpwa' => 1, 'index' => 1, 'positioncard' => 20, 'arrayofkeyval' => [0 => 'N/A', 1 => 'OK', 2 => 'KO'], 'csslist' => 'center'],
        'mandatory'          => ['type' => 'smallint',     'label' => 'ControlNature',    'enabled' => 1, 'position' => 175, 'notnull' => 0, 'visible' => 2, 'index' => 0, 'default' => 0, 'arrayofkeyval' => [0 => 'InformativeControl', 1 => 'MandatoryControl'], 'csslist' => 'center'],
        'photo'              => ['type' => 'text',         'label' => 'Photo',            'enabled' => 1, 'position' => 180, 'notnull' => 0, 'visible' => -2],
        'track_id'           => ['type' => 'text',         'label' => 'TrackID',          'enabled' => 1, 'position' => 190, 'notnull' => 0, 'visible' => -2],
        'fk_user_creat'      => ['type' => 'integer:User:user/class/user.class.php',           'label' => 'UserAuthor',  'picto' => 'user',                            'enabled' => 1, 'position' => 200, 'notnull' => 1, 'visible' => -2, 'csslist' => 'maxwidth200', 'foreignkey' => 'user.rowid'],
        'fk_user_modif'      => ['type' => 'integer:User:user/class/user.class.php',           'label' => 'UserModif',   'picto' => 'user',                            'enabled' => 1, 'position' => 210, 'notnull' => 0, 'visible' => -2, 'foreignkey' => 'user.rowid'],
        'fk_sheet'           => ['type' => 'integer:Sheet:digiquali/class/sheet.class.php',    'label' => 'Sheet',       'picto' => 'fontawesome_fa-list_fas_#d35968', 'enabled' => 1, 'position' => 40,  'notnull' => 1, 'visible' => 5, 'index' => 1, 'css' => 'minwidth150 maxwidth500 widthcentpercentminusxx', 'csslist' => 'minwidth150', 'foreignkey' => 'digiquali_sheet.rowid'],
        'fk_user_controller' => ['type' => 'integer:User:user/class/user.class.php:1:(t.statut:=:1)', 'label' => 'Controller',  'picto' => 'user',                            'enabled' => 1, 'position' => 50,  'notnull' => 1, 'visible' => 4, 'index' => 1, 'css' => 'maxwidth500 widthcentpercentminusxx', 'foreignkey' => 'user.rowid',   'positioncard' => 1],
        'projectid'          => ['type' => 'integer:Project:projet/class/project.class.php:1', 'label' => 'Project',     'picto' => 'project',                         'enabled' => 1, 'position' => 60,  'notnull' => 0, 'visible' => 4, 'index' => 1, 'css' => 'maxwidth500 widthcentpercentminusxx', 'foreignkey' => 'projet.rowid', 'positioncard' => 2],
        'fk_master_task'     => ['type' => 'integer:Task:projet/class/task.class.php',          'label' => 'MasterTask',  'picto' => 'projecttask',                     'enabled' => '$conf->projet->enabled', 'position' => 61,  'notnull' => -1, 'visible' => 0, 'foreignkey' => 'projet_task.rowid']
    ];

    /**
     * @var int ID.
     */
    public int $rowid;

    /**
     * @var string Ref.
     */
    public $ref;

    /**
     * @var string Ref ext.
     */
    public $ref_ext;

    /**
     * @var int Entity.
     */
    public $entity;

    /**
     * @var int|string Creation date.
     */
    public $date_creation;

    /**
     * @var int|string Timestamp.
     */
    public $tms;

    /**
     * @var string Import key.
     */
    public $import_key;

    /**
     * @var int Status.
     */
    public $status;

    /**
     * @var string|null Label, optional : null until set, so that a control created without one (API, CLI) can be
     *                  saved. #2823: a typed property without default is fatal when createCommon() reads it.
     */
    public ?string $label = null;

    /**
     * @var string Public note.
     */
    public $note_public;

    /**
     * @var string Private note.
     */
    public $note_private;

    /**
     * @var int|null Verdict.
     */
    public ?int $verdict = null;

    /**
     * @var int|string|null Nature of the control : 1 mandatory, it decides the status of the controlled object, 0
     *                      informative. The one of the sheet, set by create() and kept by update() : only the sheet
     *                      changes it, see Sheet::alignControls().
     */
    public $mandatory = null;

    /**
     * @var string|null Photo path.
     */
    public ?string $photo = '';

    /**
     * @var int|string NextControlDate.
     */
    public $next_control_date;

    /**
     * @var int|string ControlDate.
     */
    public $control_date;

    /**
     * @var float|string|null Success rate
     */
    public $success_rate;

    /**
     * @var string|null Track ID
     */
    public ?string $track_id;
    /**
     * @var int User ID.
     */
    public $fk_user_creat;

    /**
     * @var int|null User ID.
     */
    public $fk_user_modif;

    /**
     * @var int Sheet ID.
     */
    public int $fk_sheet = 0;

    /**
     * @var Sheet|null Sheet of the control, kept by getSheet() : private, the REST API does not output it.
     */
    private $sheetCache = null;

    /**
     * @var int|string|null User ID.
     */
    public $fk_user_controller;

    /**
     * @var int|string|null Project ID.
     */
    public $projectid;

    /**
     * @var int|null Master task ID (auto-created on control creation).
     */
    public $fk_master_task;

    /**
     * @var string Name of subtable line
     */
    public $table_element_line = 'digiquali_controldet';

    /**
     * @var ControlLine[] Array of subtable lines
     */
    public $lines = [];

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct(DoliDB $db)
    {
        parent::__construct($db, $this->module, $this->element);

        // Set default values
        $this->control_date = dol_now('tzuser');
        $this->track_id     = generate_random_id();
    }

    /**
     * Create object into database
     *
     * @param  User        $user      User that creates
     * @param  int<0,1>    $noTrigger 0 = launch triggers after, 1 = disable triggers
     * @return int<-1,max>            Return integer 0 < if KO, ID of created object if OK
     * @throws Exception
     */
    public function create(User $user, int $noTrigger = 0): int
    {
        global $conf;

        // #2931: a control takes the nature of its sheet, whatever the value given (form, mobile app, vehicle logbook,
        // API, clone)
        $sheet           = $this->getSheet();
        $this->mandatory = ($sheet !== null && !empty($sheet->default_control_mandatory)) ? 1 : 0;

        $result = parent::create($user, $noTrigger);
        if ($result > 0) {
            // #2442: assign the definitive ref right away instead of keeping the (PROV…) placeholder,
            // so answer medias are never stored under a temporary ref path (which broke on validation).
            require_once __DIR__ . '/../lib/digiquali_answer.lib.php';
            digiquali_set_definitive_ref($this, $user);

            // Load Digiquali libraries
            require_once __DIR__ . '/sheet.class.php';

            $sheet       = new Sheet($this->db);
            $controlLine = new ControlLine($this->db);

            $sheet->fetch($this->fk_sheet);

            if ($sheet->success_rate > 0) {
                $this->success_rate = $sheet->success_rate;
                $this->setValueFrom('success_rate', $this->success_rate, '', '', 'text', '', $user);
            }

            if (!empty($sheet->photo)) {
                dol_mkdir($conf->digiquali->multidir_output[$conf->entity] . '/control/' . $this->ref . '/photos/');
                $file = $conf->digiquali->multidir_output[$conf->entity] . '/sheet/' . $sheet->ref . '/photos/' . $sheet->photo;

                if (file_exists($file)) {
                    dol_copy($file, $conf->digiquali->multidir_output[$conf->entity] . '/control/' . $this->ref . '/photos/' . $sheet->photo);
                    $this->photo = $sheet->photo;
                    $this->setValueFrom('photo', $this->photo, '', '', 'text', '', $user);
                }
            }

            $questions = $sheet->fetchAllQuestions();
            if (!empty($questions)) {
                foreach ($questions as $question) {
                    $controlLine->ref         = $controlLine->getNextNumRef();
                    $fk_element              = 'fk_'. $this->element;
                    $controlLine->fk_control = $this->id;
                    $controlLine->fk_question = $question->id;
                    $controlLine->answer      = '';
                    $controlLine->comment     = '';
                    $controlLine->entity      = $conf->entity;
                    $controlLine->status      = 1;

                    $controlLine->create($user);
                }
            }

            if (($this->context['createfromclone'] ?? '') != 'createfromclone') {
                $objectsMetadata = saturne_get_objects_metadata();
                foreach ($objectsMetadata as $objectMetadata) {
                    if (!empty(GETPOST($objectMetadata['post_name'])) && GETPOST($objectMetadata['post_name']) > 0) {
                        $this->add_object_linked($objectMetadata['link_name'], GETPOST($objectMetadata['post_name']));
                    }
                }

                // Load Saturne libraries
                dol_include_once('/saturne/class/saturnesignature.class.php');

                $signatory = new SaturneSignature($this->db, $this->module, $this->element);
                $signatory->setSignatory($this->id, $this->element, 'user', [$this->fk_user_controller], 'Controller', 1);
            }
        }

        return $result;
    }

    /**
     * Update object into database
     *
     * #2931: the nature of the control is the one saved, whatever the value given (card, API) : only the sheet changes
     * it, see Sheet::alignControls().
     *
     * @param  User      $user      User that modifies
     * @param  int<0,1>  $noTrigger 0 = launch triggers after, 1 = disable triggers
     * @return int<-1,1>            Return integer < 0 if KO, > 0 if OK
     * @throws Exception
     */
    public function update(User $user, int $noTrigger = 0): int
    {
        $resql = $this->db->query('SELECT mandatory FROM ' . $this->db->prefix() . $this->table_element . ' WHERE rowid = ' . ((int) $this->id));
        if ($resql && ($obj = $this->db->fetch_object($resql))) {
            $this->mandatory = $obj->mandatory;
        }

        return parent::update($user, $noTrigger);
    }

    /**
     * Load list of objects in memory from the database.
     *
     * @param  string      $sortorder    Sort Order
     * @param  string      $sortfield    Sort field
     * @param  int         $limit        limit
     * @param  int         $offset       Offset
     * @param  array       $filter       Filter array. Example array('field'=>'valueforlike', 'customurl'=>...)
     * @param  string      $filtermode   Filter mode (AND or OR)
     * @return array|int                 int <0 if KO, array of pages if OK
     */
    public function fetchAllWithLeftJoin($sortorder = '', $sortfield = '', $limit = 0, $offset = 0, array $filter = array(), $filtermode = 'AND', $fetchCategories = false, $leftJoin = '')
    {
        dol_syslog(__METHOD__, LOG_DEBUG);

        $records = array();

        $sql                                                                              = 'SELECT ';
        $sql                                                                             .= $this->getFieldList('t');
        $sql                                                                             .= ' FROM ' . MAIN_DB_PREFIX . $this->table_element . ' as t';
        if (isModEnabled('categorie') && $fetchCategories) {
            require_once DOL_DOCUMENT_ROOT . '/categories/class/categorie.class.php';
            $sql .= Categorie::getFilterJoinQuery('control', 't.rowid');
        }
        if (dol_strlen($leftJoin)) {
            $sql .= ' ' . $leftJoin;
        }
        if (isset($this->ismultientitymanaged) && $this->ismultientitymanaged == 1) $sql .= ' WHERE t.entity IN (' . getEntity($this->table_element) . ')';
        else $sql                                                                        .= ' WHERE 1 = 1';

        // Manage filter
        $sqlwhere = array();
        if (count($filter) > 0) {
            foreach ($filter as $key => $value) {
                // customsql first, and the type of a key absent from the fields (customsql, t.xxx) read as empty: reading it
                // raised "Undefined array key" then "Trying to access array offset on null" (#2885)
                if ($key == 't.rowid') {
                    $sqlwhere[] = $key . '=' . $value;
                } elseif ($key == 'customsql') {
                    $sqlwhere[] = $value;
                } elseif (in_array($this->fields[$key]['type'] ?? '', array('date', 'datetime', 'timestamp'))) {
                    $sqlwhere[] = $key . ' = \'' . $this->db->idate($value) . '\'';
                } elseif (strpos($value, '%') === false) {
                    $sqlwhere[] = $key . ' IN (' . $this->db->sanitize($this->db->escape($value)) . ')';
                } else {
                    $sqlwhere[] = $key . ' LIKE \'%' . $this->db->escape($value) . '%\'';
                }
            }
        }
        if (count($sqlwhere) > 0) {
            $sql .= ' AND (' . implode(' ' . $filtermode . ' ', $sqlwhere) . ')';
        }

        if ( ! empty($sortfield)) {
            $sql .= $this->db->order($sortfield, $sortorder);
        }
        if ( ! empty($limit)) {
            $sql .= ' ' . $this->db->plimit($limit, $offset);
        }

        $resql = $this->db->query($sql);
        if ($resql) {
            $num = $this->db->num_rows($resql);
            $i   = 0;
            while ($i < ($limit ? min($limit, $num) : $num)) {
                $obj = $this->db->fetch_object($resql);

                $record = new self($this->db);
                $record->setVarsFromFetchObj($obj);

                $records[$record->id] = $record;

                $i++;
            }
            $this->db->free($resql);

            return $records;
        } else {
            $this->errors[] = 'Error ' . $this->db->lasterror();
            dol_syslog(__METHOD__ . ' ' . join(',', $this->errors), LOG_ERR);

            return -1;
        }
    }

    /**
     * Validate object
     *
     * A control created before #2442 may still have its (PROVn) ref : it gets its definitive ref first, and its directory
     * with it, so that the validation triggers already find its answer photos where they will be read.
     *
     * @param  User      $user      User making status change
     * @param  int<0,1>  $noTrigger 0 = launch triggers after, 1 = disable triggers
     * @return int<-1,1>            Return integer 0 < if KO, 0 = Nothing done, > 0 if OK
     * @throws Exception
     */
    public function validate(User $user, int $noTrigger = 0): int
    {
        if ($this->status == self::STATUS_DRAFT) {
            require_once __DIR__ . '/../lib/digiquali_answer.lib.php';
            digiquali_set_definitive_ref($this, $user);
        }

        return parent::validate($user, $noTrigger);
    }

    /**
     * Set draft status
     *
     * @param  User      $user      Object user that modify
     * @param  int<0,1>  $noTrigger 0 = launch triggers after, 1 = disable triggers
     * @return int<-1,1>            Return integer 0 < if KO, > 0 if OK
     */
    public function setDraft(User $user, int $noTrigger = 0): int
    {
        // Protection
        if ($this->status <= self::STATUS_DRAFT) {
            return 0;
        }

        $signatory = new SaturneSignature($this->db);
        $signatory->deleteSignatoriesSignatures($this->id, 'control');

        return $this->setStatusCommon($user, self::STATUS_DRAFT, $noTrigger, 'CONTROL_UNVALIDATE');
    }

    /**
     * Get the sheet of the control, fetched once.
     *
     * @return Sheet|null Sheet, null when the control has none or it no longer exists
     * @throws Exception
     */
    public function getSheet(): ?Sheet
    {
        if ($this->fk_sheet <= 0) {
            return null;
        }

        if ($this->sheetCache === null || $this->sheetCache->id != $this->fk_sheet) {
            require_once __DIR__ . '/sheet.class.php';

            $sheet = new Sheet($this->db);
            if ($sheet->fetch($this->fk_sheet) <= 0) {
                return null;
            }
            $this->sheetCache = $sheet;
        }

        return $this->sheetCache;
    }

    /**
     * Answer every simple question of the control the same way: all OK, or all KO
     *
     * The quick verdict of the public control page gives one verdict for the whole object. Only the OK / KO questions,
     * with or without "to fix" and "not applicable", carry it: they get their OK answer (check pictogram) or their KO
     * answer (times pictogram). The other questions stay empty, no answer of theirs stands for a verdict.
     *
     * @param  bool        $isOk True to answer OK, false to answer KO
     * @param  User        $user User that answers
     * @return int<-1,max>       Number of questions answered, -1 on error
     * @throws Exception
     */
    public function fillSimpleAnswers(bool $isOk, User $user): int
    {
        global $conf;

        require_once __DIR__ . '/answer.class.php';
        require_once __DIR__ . '/question.class.php';

        $sheet = $this->getSheet();
        if ($sheet === null) {
            return 0;
        }

        $questions = $sheet->fetchAllQuestions();
        if (!is_array($questions)) {
            return 0;
        }

        $answered = 0;
        foreach ($questions as $question) {
            if (!in_array($question->type, [Question::TYPE_OK_KO, Question::TYPE_OK_KO_TOFIX_NA], true)) {
                continue;
            }

            $answer          = new Answer($this->db);
            $questionAnswers = $answer->fetchAll('ASC', 'position', 0, 0, ['fk_question' => $question->id, 'status' => 1]);

            $okPosition   = null;
            $koPosition   = null;
            $firstCorrect = null;
            $firstWrong   = null;
            foreach (is_array($questionAnswers) ? $questionAnswers : [] as $questionAnswer) {
                $position = (int) $questionAnswer->position;
                if (($questionAnswer->pictogram ?? '') === 'check' && $okPosition === null) {
                    $okPosition = $position;
                }
                if (($questionAnswer->pictogram ?? '') === 'times' && $koPosition === null) {
                    $koPosition = $position;
                }
                if (!empty($questionAnswer->correct) && $firstCorrect === null) {
                    $firstCorrect = $position;
                }
                if (empty($questionAnswer->correct) && $firstWrong === null) {
                    $firstWrong = $position;
                }
            }

            // The pictogram first, as the control document reads it: the answers of the older questions are all flagged
            // wrong, OK included. The flag only helps a question whose pictograms were changed, once one answer is right
            $okPosition     = $okPosition ?? $firstCorrect;
            $koPosition     = $koPosition ?? ($firstCorrect !== null ? $firstWrong : null);
            $answerPosition = $isOk ? $okPosition : $koPosition;
            if ($answerPosition === null) {
                continue;
            }

            // The control creation adds one line per question, a line removed since is added back
            $controlLine = new ControlLine($this->db);
            $lines       = $controlLine->fetchFromParentWithQuestion($this->id, $question->id);
            if (is_array($lines) && !empty($lines)) {
                $controlLine = array_shift($lines);
            } else {
                $controlLine->ref         = $controlLine->getNextNumRef();
                $controlLine->fk_control  = $this->id;
                $controlLine->fk_question = $question->id;
                $controlLine->comment     = '';
                $controlLine->entity      = $conf->entity;
                $controlLine->status      = 1;
            }

            $controlLine->answer        = (string) $answerPosition;
            $controlLine->earned_points = $question->calculateEarnedPoints($controlLine->answer);
            $controlLine->score_rate    = $question->points > 0 ? $controlLine->earned_points / (float) $question->points : 0.0;

            $result = $controlLine->id > 0 ? $controlLine->update($user) : $controlLine->create($user);
            if ($result < 0) {
                $this->error  = $controlLine->error;
                $this->errors = $controlLine->errors;
                return -1;
            }

            $answered++;
        }

        return $answered;
    }

    /**
     * Get the control period, a number and its unit.
     *
     * A KO verdict imposes its own period. An OK verdict takes the one of the sheet, the period of this kind of control
     * (two years for a roadworthiness test), and else the periodicity in days of the controlled object.
     *
     * @return array{0: int, 1: string} [number, unit d, m or y], [0, 'd'] when no period applies
     * @throws Exception
     */
    public function getQcPeriod(): array
    {
        if ($this->verdict == 2) {
            return [30, 'd'];
        }

        if ($this->verdict != 1) {
            return [0, 'd'];
        }

        $sheet = $this->getSheet();
        if ($sheet !== null && (int) $sheet->qc_frequency > 0) {
            return [(int) $sheet->qc_frequency, in_array($sheet->qc_frequency_unit, Sheet::PERIOD_UNITS, true) ? $sheet->qc_frequency_unit : 'd'];
        }

        if (empty($this->linkedObjects)) {
            $this->fetchObjectLinked('', '', '', $this->module . '_' . $this->element);
        }

        // linkedObjects is empty when the control has no link, or when the linked object belongs to a
        // module that has been disabled since : fetchObjectLinked() silently drops those types.
        $linkedObjectType = !empty($this->linkedObjects) ? key($this->linkedObjects) : '';
        $linkedObject     = !empty($linkedObjectType) ? current($this->linkedObjects[$linkedObjectType]) : null;

        return [!empty($linkedObject->array_options['options_qc_frequency']) ? (int) $linkedObject->array_options['options_qc_frequency'] : 0, 'd'];
    }

    /**
     * Get the control periodicity, in days : the reminders of the next control count in days.
     *
     * @return int<0,max> Number of days from the control date to the next control date, 0 when no period applies
     * @throws Exception
     */
    public function getQcFrequency(): int
    {
        [$number, $unit] = $this->getQcPeriod();
        if ($number <= 0) {
            return 0;
        }
        if ($unit == 'd') {
            return $number;
        }

        require_once DOL_DOCUMENT_ROOT . '/core/lib/date.lib.php';

        $from = $this->getControlDateTimestamp() ?: dol_now('tzuser');

        return (int) round((dol_time_plus_duree($from, $number, $unit) - $from) / (24 * 3600));
    }

    /**
     * Get the date the control was performed as a timestamp.
     *
     * The property holds a timestamp once fetched, a date string when it comes from a form, and an
     * empty value on a control that has not been performed yet : arithmetic on it needs this.
     *
     * @return int<0,max> Timestamp, 0 when the control has no date
     */
    public function getControlDateTimestamp(): int
    {
        if (empty($this->control_date)) {
            return 0;
        }

        return is_numeric($this->control_date) ? (int) $this->control_date : (int) dol_stringtotime((string) $this->control_date);
    }

    /**
     * Get the next control date, the one already set or the one the lock will compute.
     *
     * The next control date is only written in database when the control is locked : the lock
     * confirmation has to announce the very date setLocked() will write, hence this shared computation.
     *
     * @return int<0,max> Timestamp of the next control date, 0 when no periodicity applies
     * @throws Exception
     */
    public function getNextControlDate(): int
    {
        require_once DOL_DOCUMENT_ROOT . '/core/lib/date.lib.php';

        if (dol_strlen($this->next_control_date) > 0) {
            return is_numeric($this->next_control_date) ? (int) $this->next_control_date : (int) dol_stringtotime((string) $this->next_control_date);
        }

        [$number, $unit] = $this->getQcPeriod();
        if ($number <= 0) {
            return 0;
        }

        // The period runs from the date the control was performed, the date the lock confirmation announces, not
        // from the day the control happens to be locked. In months or years : the same day, whatever the 29th of February.
        return dol_time_plus_duree($this->getControlDateTimestamp() ?: dol_now('tzuser'), $number, $unit);
    }

    /**
     * Get the number of days left before the next control date, counted from today.
     *
     * Signed : a next control date already past gives a negative number, the delay the object is overdue by.
     * Same computation as the status of the controlled object and its public page, so that the lock confirmation
     * announces the deadline they will show.
     *
     * @return int|null Number of days, negative once the date is past, null when there is no next control date
     * @throws Exception
     */
    public function getNextControlDelay(): ?int
    {
        $nextControlDate = $this->getNextControlDate();
        if ($nextControlDate <= 0) {
            return null;
        }

        return (int) round(($nextControlDate - dol_now('tzuser')) / (24 * 3600));
    }

    /**
     * Is the next control date set before the date the control was performed?
     *
     * A typing error nothing used to catch : once the control is locked the date can no longer be
     * corrected, and the controlled object looks overdue (DoliCar reads it for the vehicle status).
     * A computed next control date always comes after the control date, only a typed one is checked.
     * Compared by day : the control date keeps the hour it was created at, a typed date is at midnight.
     *
     * @return bool True when both dates are set and the next control date falls on an earlier day
     * @throws Exception
     */
    public function isNextControlDateBeforeControlDate(): bool
    {
        require_once DOL_DOCUMENT_ROOT . '/core/lib/date.lib.php';

        if (dol_strlen($this->next_control_date) <= 0) {
            return false;
        }

        $controlDate = $this->getControlDateTimestamp();

        return $controlDate > 0 && $this->getNextControlDate() < dol_get_first_hour($controlDate);
    }

    /**
     * Is one of the equipments used by the control past its expiry date?
     *
     * Only checked when DIGIQUALI_LOCK_CONTROL_OUTDATED_EQUIPMENT is enabled : the control can then be
     * neither validated nor locked. Without the equipments, turned off in the Modules page, nobody could
     * replace the outdated one : it no longer blocks the control.
     *
     * @return bool True if an equipment is outdated
     * @throws Exception
     */
    public function hasOutdatedEquipment(): bool
    {
        if (!getDolGlobalInt('DIGIQUALI_LOCK_CONTROL_OUTDATED_EQUIPMENT') || !digiquali_feature_enabled('controlequipment')) {
            return false;
        }

        $controlEquipment  = new ControlEquipment($this->db);
        $controlEquipments = $controlEquipment->fetchFromParent($this->id);
        if (is_array($controlEquipments) && !empty($controlEquipments)) {
            foreach ($controlEquipments as $equipmentControl) {
                $data = json_decode($equipmentControl->json, true);
                $dluo = $data['dluo'];
                if (!empty($dluo) && $dluo <= dol_now()) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Get the steps left before the control can be locked.
     *
     * A control is locked once validated, given a verdict and signed by all its attendants : the card
     * lists these steps and the mass lock skips the controls that still have some.
     *
     * @return string[] Translation keys of the steps left, empty when the control can be locked
     * @throws Exception
     */
    public function getLockBlockers(): array
    {
        dol_include_once('/saturne/class/saturnesignature.class.php');

        if ($this->status != self::STATUS_VALIDATED) {
            return ['ControlLockStepValidate'];
        }

        $blockers = [];
        if (empty($this->verdict)) {
            $blockers[] = 'ControlLockStepVerdict';
        }

        // No attendant at all does not block the lock, an attendant who has not signed yet does
        $signatory = new SaturneSignature($this->db);
        if (!$signatory->checkSignatoriesSignatures($this->id, $this->element)) {
            $blockers[] = 'ControlLockStepSign';
        }

        if ($this->hasOutdatedEquipment()) {
            $blockers[] = 'ControlEquipmentOutdated';
        }

        return $blockers;
    }

    /**
     * Can the control be locked now?
     *
     * @return bool True if the control is validated, has a verdict and is signed by all its attendants
     * @throws Exception
     */
    public function isLockable(): bool
    {
        return empty($this->getLockBlockers());
    }

    /**
     * Set locked status
     *
     * @param  User      $user      Object user that modify
     * @param  int<0,1>  $noTrigger 0 = launch triggers after, 1 = disable triggers
     * @return int<-1,1>            Return integer 0 < if KO, > 0 if OK
     */
    public function setLocked(User $user, int $noTrigger = 0): int
    {
        global $langs;

        require_once DOL_DOCUMENT_ROOT . '/comm/action/class/actioncomm.class.php';

        $this->fetchObjectLinked('', '', '', $this->module . '_' . $this->element);

        // linkedObjects is empty when the control has no link, or when the linked object belongs to a
        // module that has been disabled since : fetchObjectLinked() silently drops those types.
        $linkedObjectType = !empty($this->linkedObjects) ? key($this->linkedObjects) : '';
        $linkedObject     = !empty($linkedObjectType) ? current($this->linkedObjects[$linkedObjectType]) : null;

        $qcFrequency = $this->getQcFrequency();

        // Next control date is automatically calculated if not set, the same date the lock
        // confirmation announced to the user.
        if (dol_strlen($this->next_control_date) <= 0 && $qcFrequency > 0) {
            $this->next_control_date = $this->db->idate($this->getNextControlDate());
            $this->setValueFrom('next_control_date', $this->next_control_date, '', '', 'date', '', $user);
        }

        // The reminder is about the linked object : without one there is nothing to remind about.
        if (!empty($this->next_control_date) && !empty($linkedObject)) {
            // Get object metadata infos on current linked object
            $objectMetadataInfos = [];
            $objectsMetadata     = saturne_get_objects_metadata();
            foreach ($objectsMetadata as $objectMetadata) {
                if ($objectMetadata['link_name'] != $linkedObjectType) {
                    continue;
                }
                $objectMetadataInfos = $objectMetadata;
            }

            // Create actioncomm for control reminder
            $actionComm = new ActionComm($this->db);

            $actionComm->code        = 'AC_' . dol_strtoupper($this->element) . '_REMINDER';
            $actionComm->type_code   = 'AC_OTH_AUTO';
            $actionComm->fk_element  = $linkedObject->id;
            $actionComm->elementtype = $linkedObject->element;
            $actionComm->label       = $langs->transnoentities(ucfirst($this->element) . 'ReminderTrigger', $langs->transnoentities($objectMetadataInfos['langs']) . ' ' . $linkedObject->{$objectMetadataInfos['name_field']}, $qcFrequency);
            $actionComm->datep       = dol_now();
            $actionComm->datef       = dol_time_plus_duree(dol_now(), $qcFrequency, 'd');
            $actionComm->userownerid = $user->id;
            $actionComm->percentage  = ActionComm::EVENT_TODO;
            $actioncommID            = $actionComm->create($user);

            // Create reminders
            if ($actioncommID > 0 && getDolGlobalInt(dol_strtoupper($this->module) . '_' . dol_strtoupper($this->element) . '_REMINDER_ENABLED') && (getDolGlobalString('AGENDA_REMINDER_BROWSER') || getDolGlobalString('AGENDA_REMINDER_EMAIL'))) {
                $actionCommReminder = new ActionCommReminder($this->db);

                $actionCommReminder->status        = ActionCommReminder::STATUS_TODO;
                $actionCommReminder->fk_actioncomm = $actioncommID;
                $actionCommReminder->fk_user       = $user->id;

                $nextControlDate = is_int($this->next_control_date) ? $this->next_control_date : dol_stringtotime($this->next_control_date);
                $reminderArray   = explode(',' , getDolGlobalString(dol_strtoupper($this->module) . '_' . dol_strtoupper($this->element) . '_REMINDER_FREQUENCY'));
                foreach ($reminderArray as $reminder) {
                    if ($qcFrequency >= $reminder) {
                        $actionCommReminder->dateremind  = dol_time_plus_duree($nextControlDate, -$reminder, 'd');
                        $actionCommReminder->offsetvalue = $reminder;
                        $actionCommReminder->offsetunit  = 'd';
                        $actionCommReminder->typeremind  = getDolGlobalString(dol_strtoupper($this->module) . '_' . dol_strtoupper($this->element) . '_REMINDER_TYPE');
                        $actionCommReminder->create($user);
                    }
                }
            }
        }

        return parent::setLocked($user, $noTrigger);
    }

    /**
     * Move every task related to this control to a new project.
     *
     * Moves both the master task (fk_master_task) and all tasks linked to the control lines,
     * so the linked tasks follow the control when its project changes.
     *
     * @param  int<0,max> $newProjectId New project ID
     * @param  User       $user         User that performs the action
     * @return int<-1,1>                Return integer < 0 if KO, > 0 if OK
     * @throws Exception
     */
    public function setLinkedTasksProject(int $newProjectId, User $user): int
    {
        if ($newProjectId <= 0) {
            return 1;
        }

        require_once DOL_DOCUMENT_ROOT . '/projet/class/task.class.php';

        $this->db->begin();

        // Move the master task created with the control. The database column is fk_projet
        if (!empty($this->fk_master_task)) {
            $masterTask = new Task($this->db);
            if ($masterTask->fetch($this->fk_master_task) > 0 && $masterTask->fk_project != $newProjectId) {
                $masterTask->setValueFrom('fk_projet', $newProjectId, '', null, 'int', '', $user);
            }
        }

        // Move every task linked to the control lines
        $this->fetchLines();
        if (is_array($this->lines)) {
            foreach ($this->lines as $line) {
                $line->fetchObjectLinked($line->id, $line->element);
                foreach ($line->linkedObjects['project_task'] ?? [] as $task) {
                    if ($task->fk_project != $newProjectId) {
                        $task->setValueFrom('fk_projet', $newProjectId, '', null, 'int', '', $user);
                    }
                }
            }
        }

        $this->db->commit();

        return 1;
    }

    /**
     * Clone an object into another one.
     *
     * @param  User      $user    User that creates
     * @param  int       $fromID  ID of object to clone.
     * @param  array     $options Options array.
     * @return int                New object created, <0 if KO.
     * @throws Exception
     */
    public function createFromClone(User $user, int $fromID, array $options): int
    {
        global $conf, $langs;

        dol_syslog(__METHOD__, LOG_DEBUG);

        $error = 0;

        $object = new self($this->db);
        $this->db->begin();

        // Load source object.
        $result = $object->fetchCommon($fromID);
        if ($result > 0 && ! empty($object->table_element_line)) {
            $object->fetchLines();
        }

        // #2927: an archived sheet is out of service, a clone would put it back into use without anyone deciding it
        require_once __DIR__ . '/sheet.class.php';
        $sheet = new Sheet($this->db);
        if ($result > 0 && $sheet->fetch((int) $object->fk_sheet) > 0 && (int) $sheet->status === Sheet::STATUS_ARCHIVED) {
            $this->db->rollback();
            $langs->load('digiquali@digiquali');
            $this->error  = $langs->transnoentities('CloneControlArchivedSheet', $sheet->ref);
            $this->errors = [$this->error];
            return -1;
        }

        $objectRef = $object->ref;

        // Reset some properties.
        unset($object->fk_user_creat);
        unset($object->import_key);

        // Clear fields.
        if (property_exists($object, 'ref')) {
            $object->ref = '';
        }
        if (property_exists($object, 'date_creation')) {
            $object->date_creation = dol_now();
        }
        if (property_exists($object, 'status')) {
            $object->status = 0;
        }
        if (property_exists($object, 'verdict')) {
            $object->verdict = 0;
        }
        if (!empty($options['label'])) {
            if (property_exists($object, 'label')) {
                $object->label = $options['label'];
            }
        }
        if (empty($options['photos'])) {
            $object->photo = '';
        }
        if (property_exists($object, 'control_date')) {
            $object->control_date = dol_now('tzuser');
        }
        if (property_exists($object, 'next_control_date')) {
            $object->next_control_date = '';
        }
        if (property_exists($object, 'track_id')) {
            $object->track_id = generate_random_id();
        }
        // #2687: the controller is chosen in the clone modal, a clone is often made for someone else.
        if (!empty($options['fk_user_controller']) && (int) $options['fk_user_controller'] > 0) {
            $object->fk_user_controller = (int) $options['fk_user_controller'];
        }

        $object->context['createfromclone'] = 'createfromclone';

        $object->fetchObjectLinked('','', $object->id, 'digiquali_' . $object->element,  'OR', 1, 'sourcetype', 0);

        $controlID = $object->create($user);

        if ($controlID > 0) {
            $objectFromClone = new self($this->db);
            $objectFromClone->fetch($controlID);

            // Categories.
            $cat = new Categorie($this->db);
            $categories = $cat->containing($fromID, 'control');
            if (is_array($categories) && !empty($categories)) {
                foreach($categories as $cat) {
                    $categoryIds[] = $cat->id;
                }
                $object->setCategories($categoryIds);
            }

            // Add objects linked
            $objectsMetadata = saturne_get_objects_metadata();
            foreach ($objectsMetadata as $objectMetadata) {
                if (!empty($object->linkedObjectsIds[$objectMetadata['link_name']])) {
                    $object->add_object_linked($objectMetadata['link_name'], current($object->linkedObjectsIds[$objectMetadata['link_name']]));
                }
            }

            // Add Attendants.
            $signatory = new SaturneSignature($this->db);
            if (!empty($options['attendants'])) {
                // Load signatory from source object.
                $signatories = $signatory->fetchSignatory('', $fromID, $this->element);
                if (is_array($signatories) && !empty($signatories)) {
                    foreach ($signatories as $role => $arrayRole) {
                        // The controller may have been changed in the clone modal, it is set below.
                        if ($role == 'Controller') {
                            continue;
                        }
                        foreach ($arrayRole as $signatoryRole) {
                            $signatory->createFromClone($user, $signatoryRole->id, $controlID);
                        }
                    }
                }
            }
            $signatory->setSignatory($objectFromClone->id, $this->element, 'user', [$objectFromClone->fk_user_controller], 'Controller', 1);

            // Add Photos.
            if (!empty($options['photos'])) {
                $dir  = $conf->digiquali->multidir_output[$conf->entity] . '/control';
                $path = $dir . '/' . $objectRef . '/photos';
                dol_mkdir($dir . '/' . $objectFromClone->ref . '/photos');
                dolCopyDir($path,$dir . '/' . $objectFromClone->ref . '/photos', 0, 1);
            }

            // #2687: create() rebuilds the lines from the sheet with empty answers, fill them back from the source.
            if (!empty($options['answers'])) {
                $controlLine = new ControlLine($this->db);
                $sourceLines = $controlLine->fetchAll('', '', 0, 0, ['customsql' => 't.fk_control = ' . $fromID . ' AND t.status > 0']);
                if (is_array($sourceLines) && !empty($sourceLines)) {
                    foreach ($sourceLines as $sourceLine) {
                        $clonedLines = $controlLine->fetchFromParentWithQuestion($controlID, (int) $sourceLine->fk_question);
                        // A question removed from the sheet since has no line on the clone.
                        if (!is_array($clonedLines) || empty($clonedLines)) {
                            continue;
                        }

                        // Typed properties without default stay uninitialized when the column is NULL.
                        $clonedLine                = array_shift($clonedLines);
                        $clonedLine->answer        = $sourceLine->answer ?? null;
                        $clonedLine->comment       = $sourceLine->comment ?? null;
                        $clonedLine->answer_photo  = $sourceLine->answer_photo ?? null;
                        $clonedLine->earned_points = $sourceLine->earned_points ?? null;
                        $clonedLine->score_rate    = $sourceLine->score_rate ?? null;
                        if ($clonedLine->update($user, 1) < 0) {
                            $error++;
                            $this->error  = $clonedLine->error;
                            $this->errors = $clonedLine->errors;
                        }
                    }
                }

                // Answer photos belong to the answers, PhotoMultiple answers even reference them by file name.
                $dir  = $conf->digiquali->multidir_output[$conf->entity] . '/control';
                $path = $dir . '/' . $objectRef . '/answer_photo';
                if (dol_is_dir($path)) {
                    dol_mkdir($dir . '/' . $objectFromClone->ref . '/answer_photo');
                    dolCopyDir($path, $dir . '/' . $objectFromClone->ref . '/answer_photo', '0', 1);
                }
            }

            // Add control equipments
            if (!empty($options['control_equipments'])) {
                $controlEquipment  = new ControlEquipment($this->db);
                $controlEquipments = $controlEquipment->fetchFromParent($fromID);
                if (is_array($controlEquipments) && !empty($controlEquipments)) {
                    foreach ($controlEquipments as $controlEquipment) {
                        $controlEquipment->createFromClone($user, $controlEquipment->id, $controlID);
                    }
                }
            }
        } else {
            $error++;
            $this->error  = $object->error;
            $this->errors = $object->errors;
        }

        unset($object->context['createfromclone']);

        // End.
        if (!$error) {
            $this->db->commit();
            return $controlID;
        } else {
            $this->db->rollback();
            return -1;
        }
    }

    /**
     * Return the label of the verdict.
     *
     * @param  int     $mode 0 = long label, 1 = short label, 2 = Picto + short label, 3 = Picto, 4 = Picto + long label, 5 = Short label + Picto, 6 = Long label + Picto.
     * @return string        Label of verdict.
     */
    public function getLibVerdict(int $mode = 0): string
    {
        return $this->libVerdict($this->verdict, $mode);
    }

    /**
     * Return the verdict.
     *
     * @param  int|null $verdict ID verdict.
     * @param  int      $mode    0 = long label, 1 = short label, 2 = Picto + short label, 3 = Picto, 4 = Picto + long label, 5 = Short label + Picto, 6 = Long label + Picto.
     * @return string            Label of verdict.
     */
    public function libVerdict(?int $verdict, int $mode = 0): string
    {
        global $langs;

        if (empty($verdict)) {
            $verdict = 0;
        }

        // Labels of their own: written into labelStatus, they replaced the status labels of the object, which
        // LibStatut() only fills when empty, and labelStatusShort held the short status labels, not the verdict ones
        $labelVerdict = [
            0 => $langs->trans('NA'),
            1 => $langs->trans('OK'),
            2 => $langs->trans('KO'),
        ];

        $verdictType = 'status' . $verdict;
        if ($verdict == 0) {
            $verdictType = 'status6';
        }
        if ($verdict == 1) {
            $verdictType = 'status4';
        }
        if ($verdict == 2) {
            $verdictType = 'status8';
        }

        return dolGetStatus($labelVerdict[$verdict] ?? '', $labelVerdict[$verdict] ?? '', '', $verdictType, $mode);
    }

    /**
     * Return the status.
     *
     * @param  int    $status ID status.
     * @param  int    $mode   0 = long label, 1 = short label, 2 = Picto + short label, 3 = Picto, 4 = Picto + long label, 5 = Short label + Picto, 6 = Long label + Picto.
     * @return string         Label of status.
     */
    public function LibStatut(int $status, int $mode = 0): string
    {
        if (empty($this->labelStatus) || empty($this->labelStatusShort)) {
            global $langs;

            $this->labelStatus[self::STATUS_DRAFT]          = $langs->transnoentitiesnoconv('StatusDraft');
            $this->labelStatus[self::STATUS_VALIDATED]      = $langs->transnoentitiesnoconv('Validated');
            $this->labelStatus[self::STATUS_LOCKED]         = $langs->transnoentitiesnoconv('Locked');
            $this->labelStatus[self::STATUS_ARCHIVED]       = $langs->transnoentitiesnoconv('Archived');
            $this->labelStatus[self::STATUS_DELETED]        = $langs->transnoentitiesnoconv('Deleted');

            $this->labelStatusShort[self::STATUS_DRAFT]     = $langs->transnoentitiesnoconv('StatusDraft');
            $this->labelStatusShort[self::STATUS_VALIDATED] = $langs->transnoentitiesnoconv('Validated');
            $this->labelStatusShort[self::STATUS_LOCKED]    = $langs->transnoentitiesnoconv('Locked');
            $this->labelStatusShort[self::STATUS_ARCHIVED]  = $langs->transnoentitiesnoconv('Archived');
            $this->labelStatusShort[self::STATUS_DELETED]   = $langs->transnoentitiesnoconv('Deleted');
        }

        $statusType = 'status' . $status;
        if ($status == self::STATUS_VALIDATED) {
            $statusType = 'status4';
        }
        if ($status == self::STATUS_LOCKED) {
            $statusType = 'status6';
        }
        if ($status == self::STATUS_ARCHIVED) {
            $statusType = 'status8';
        }
        if ($status == self::STATUS_DELETED) {
            $statusType = 'status9';
        }

        return dolGetStatus($this->labelStatus[$status], $this->labelStatusShort[$status], '', $statusType, $mode);
    }

    /**
     * Return HTML string to put an input field into a page
     * Code very similar with showInputField of extra fields
     *
     * @param  string          $key         Key of attribute
     * @param  string|string[] $value       Preselected value to show (for date type it must be in timestamp format, for amount or price it must be a php numeric value, for array type must be array)
     * @param  string          $moreparam   To add more parameters on html input tag
     * @param  string          $keysuffix   Suffix string to add into name and id of field (can be used to avoid duplicate names)
     * @param  string          $keyprefix   Prefix string to add into name and id of field (can be used to avoid duplicate names)
     * @param  string|int      $morecss     Value for css to define style/length of field. May also be a numeric
     * @param  int<0,1>        $nonewbutton Force to not show the new button on field that are links to object
     * @return string          $out         HTML string to put an input field into a page
     * @throws Exception
     */
    public function showInputField($val, $key, $value, $moreparam = '', $keysuffix = '', $keyprefix = '', $morecss = 0, $nonewbutton = 0): string
    {
        global $conf;

        if (!isset($conf->cache['objectsMetadata']) || empty($conf->cache['objectsMetadata'])) {
            $objectsMetadata                = saturne_get_objects_metadata();
            $conf->cache['objectsMetadata'] = $objectsMetadata;
        } else {
            $objectsMetadata = $conf->cache['objectsMetadata'];
        }

        foreach($objectsMetadata as $objectMetadata) {
            if ($objectMetadata['conf'] > 0 && $key == $objectMetadata['post_name']) {
                $out          = '';
                $objectArrays = [];
                $objects      = saturne_fetch_all_object_type($objectMetadata['class_name']);
                if (is_array($objects) && !empty($objects)) {
                    $nameFields = explode(', ', $objectMetadata['name_field']);
                    foreach ($objects as $object) {
                        $objectArrays[$object->id] = array_reduce($nameFields, function($carry, $field) use ($object) {
                            return $carry . ' ' . $object->{$field};
                        });
                    }

                    $out = Form::selectarray($keyprefix . $key . $keysuffix, $objectArrays, $value, 1, 0, 0, '', 0, 0, 0, '', $val['csslist'] ?: '');
                }

                return $out;
            }
        }

        return parent::showInputField($val, $key, $value, $moreparam, $keysuffix, $keyprefix, $morecss, $nonewbutton);
    }

    /**
     * Get next control date color
     *
     * @return string $nextControlDateColor Next control date color
     */
    function getNextControlDateColor(): string
    {
        $nextControl                = (int) round(($this->next_control_date - dol_now('tzuser'))/(3600 * 24));
        $nextControlDateColor       = getDolGlobalString('DIGIQUALI_NEXT_CONTROL_DATE_COLOR_90', '#C7BA10');
        $nextControlDateFrequencies = [0 => '#FF3535', 30 => '#FD7E00', 60 => '#FFB700', 90 => '#C7BA10'];
        foreach ($nextControlDateFrequencies as $nextControlDateFrequency => $nextControlDateFrequencyDefaultColor) {
            if ($nextControl <= $nextControlDateFrequency) {
                $nextControlDateColor = getDolGlobalString('DIGIQUALI_NEXT_CONTROL_DATE_COLOR_' . $nextControlDateFrequency, $nextControlDateFrequencyDefaultColor);
                break;
            }
        }

        return $nextControlDateColor;
    }

    /**
     * Load dashboard info.
     *
     * @return array
     * @throws Exception
     */
    public function load_dashboard(): array
    {
        global $user, $langs;

        $confName        = dol_strtoupper($this->module) . '_DASHBOARD_CONFIG';
        $dashboardConfig = property_exists($user->conf, $confName) ? json_decode($user->conf->$confName) : null;
        $array           = ['graphs' => [], 'lists' => [], 'disabledGraphs' => []];

        if (isModEnabled('categorie')) {
            if (empty($dashboardConfig->graphs->ControlsTagsRepartition->hide)) {
                $array['graphs'][] = $this->getNbControlsTagsByVerdict();
            } else {
                $array['disabledGraphs']['ControlsTagsRepartition'] = $langs->transnoentities(
                    'ControlsTagsRepartition'
                );
            }
        }
        if (empty($dashboardConfig->graphs->ControlsRepartition->hide)) {
            $array['graphs'][] = $this->getNbControlsByVerdict();
        } else {
            $array['disabledGraphs']['ControlsRepartition'] = $langs->transnoentities('ControlsRepartition');
        }
        if (empty($dashboardConfig->graphs->ControlsByFiscalYear->hide)) {
            $array['graphs'][] = $this->getNbControlsByMonth();
        } else {
            $array['disabledGraphs']['ControlsByFiscalYear'] = $langs->transnoentities('ControlsByFiscalYear');
        }
        if (empty($dashboardConfig->graphs->ControlListsByNextControl->hide)) {
            $array['lists'][] = $this->getControlListsByNextControl();
        } else {
            $array['disabledGraphs']['ControlListsByNextControl'] = $langs->transnoentities('ControlListsByNextControl');
        }

        return $array;
    }

    /**
     * Get controls by verdict.
     *
     * @return array     Graph datas (label/color/type/title/data etc..).
     * @throws Exception
     */
    public function getNbControlsByVerdict(): array
    {
        global $langs;

        // Graph Title parameters.
        $array['title'] = $langs->transnoentities('ControlsRepartition');
        $array['name']  = 'ControlsRepartition';
        $array['picto'] = $this->picto;

        // Graph parameters.
        $array['width']      = '100%';
        $array['height']     = 400;
        $array['type']       = 'pie';
        $array['showlegend'] = 1;
        $array['dataset']    = 1;

        $array['labels'] = [
            0 => [
                'label' => 'N/A',
                'color' => '#999999'
            ],
            1 => [
                'label' => $langs->transnoentities('OK'),
                'color' => '#47e58e'
            ],
            2 => [
                'label' => $langs->transnoentities('KO'),
                'color' => '#e05353'
            ],
        ];

        $arrayNbControlByVerdict = [0 => 0, 1 => 0, 2 => 0];
        $controls = $this->fetchAll('', '', 0, 0, ['customsql' => 't.status >= 0']);
        if (is_array($controls) && !empty($controls)) {
            foreach ($controls as $control) {
                if (empty($control->verdict)) {
                    $arrayNbControlByVerdict[0]++;
                } else {
                    $arrayNbControlByVerdict[$control->verdict]++;
                }
            }
            ksort($arrayNbControlByVerdict);
        }

        $array['data'] = $arrayNbControlByVerdict;

        return $array;
    }

    /**
     * Get controls with tags by verdict.
     *
     * @return array     Graph datas (label/color/type/title/data etc..).
     * @throws Exception
     */
    public function getNbControlsTagsByVerdict(): array
    {
        global $db, $langs;

        require_once DOL_DOCUMENT_ROOT . '/categories/class/categorie.class.php';

        $category = new Categorie($db);

        // Graph Title parameters.
        $array['title'] = $langs->transnoentities('ControlsTagsRepartition');
        $array['name']  = 'ControlsTagsRepartition';
        $array['picto'] = $this->picto;

        // Graph parameters.
        $array['width']      = '100%';
        $array['height']     = 400;
        $array['type']       = 'bar';
        $array['showlegend'] = 1;
        $array['dataset']    = 3;

        $array['labels'] = [
            0 => [
                'label' => 'N/A',
                'color' => '#999999'
            ],
            1 => [
                'label' => $langs->transnoentities('OK'),
                'color' => '#47e58e'
            ],
            2 => [
                'label' => $langs->transnoentities('KO'),
                'color' => '#e05353'
            ]
        ];

        $array['data'] = [];
        $categories    = $category->get_all_categories('control');
        if (is_array($categories) && !empty($categories)) {
            foreach ($categories as $category) {
                $arrayNbControlByVerdict = [0 => 0, 1 => 0, 2 => 0];
                $controls = $this->fetchAll('', '', 0, 0, ['customsql' => 'cp.fk_categorie = ' . $category->id . ' AND t.status >= 0'], 'AND', true);
                if (is_array($controls) && !empty($controls)) {
                    foreach ($controls as $control) {
                        if (empty($control->verdict)) {
                            $arrayNbControlByVerdict[0]++;
                        } else {
                            if (!isset($arrayNbControlByVerdict[$control->verdict])) {
                                $arrayNbControlByVerdict[$control->verdict] = 0;
                            }
                            $arrayNbControlByVerdict[$control->verdict]++;
                        }
                    }
                    $array['data'][] = [$category->label, $arrayNbControlByVerdict[0],  $arrayNbControlByVerdict[1], $arrayNbControlByVerdict[2]];
                }
            }
        }

        return $array;
    }

    /**
     * Get controls by month.
     *
     * @return array     Graph datas (label/color/type/title/data etc..).
     * @throws Exception
     */
    public function getNbControlsByMonth(): array
    {
        global $conf, $langs;

        $startMonth  = getDolGlobalInt('SOCIETE_FISCAL_MONTH_START', 1);
        $currentYear = date('Y', dol_now());
        $years       = [0 => $currentYear - 2, 1 => $currentYear - 1, 2 => $currentYear];

        // Graph Title parameters.
        $array['title'] = $langs->transnoentities('ControlsByFiscalYear');
        $array['name']  = 'ControlsByFiscalYear';
        $array['picto'] = $this->picto;

        // Graph parameters.
        $array['width']      = '100%';
        $array['height']     = 400;
        $array['type']       = 'bar';
        $array['showlegend'] = 1;
        $array['dataset']    = 3;

        $array['labels'] = [
            0 => [
                'label' => $years[0],
                'color' => '#9567AA'
            ],
            1 => [
                'label' => $years[1],
                'color' => '#4F9EBE'
            ],
            2 => [
                'label' => $years[2],
                'color' => '#FAC461'
            ]
        ];

        $arrayNbControls = array_fill(0, count($years), array_fill(1, 12, 0));
        for ($i = 1; $i <= 12; $i++) {
            foreach ($years as $key => $year) {
                $controls = $this->fetchAll('', '', 0, 0, ['customsql' => 'MONTH (t.date_creation) = ' . $i . ' AND YEAR (t.date_creation) = ' . $year . ' AND t.status >= 0']);
                if (is_array($controls) && !empty($controls)) {
                    $arrayNbControls[$key][$i] = count($controls);
                }
            }

            $month    = $langs->transnoentitiesnoconv('MonthShort' . sprintf('%02d', $i));
            $arrayKey = ($i - $startMonth + 12) % 12;
            $array['data'][$arrayKey] = [
                $month,
                $arrayNbControls[0][$i],
                $arrayNbControls[1][$i],
                $arrayNbControls[2][$i]
            ];
        }
        ksort($array['data']);

        return $array;
    }

    /**
     * Get controls list by next control
     *
     * @return array    $array Graph datas (label/color/type/title/data etc..)
     * @throws Exception
     */
    public function getControlListsByNextControl(): array
    {
        global $langs;

        // Graph Title parameters
        $array['title'] = $langs->transnoentities('ControlListsByNextControl');
        $array['name']  = 'ControlListsByNextControl';
        $array['picto'] = $this->picto;

        // Graph parameters
        $array['type']   = 'list';
        $array['labels'] = ['Ref', 'ControlledObject', 'Controller', 'Project', 'Sheet', 'ControlDate', 'NextControl', 'Verdict'];

        require_once __DIR__ . '/sheet.class.php';

        // A control is still to be redone only while it is the last one of its sheet on one of the objects it controls :
        // once redone, the new control carries the next date. A control of an archived sheet, no longer used, is not to
        // be redone. Filtered here and not after the fetch, so that the 10 lines are all controls to redo.
        // The date of the last locked control of each sheet on each object is grouped once : no subquery per control,
        // an object controlled every day for years stays fast. The highest id decides between controls of the same date.
        $controlTable = $this->db->prefix() . $this->table_element;
        $linkTable    = $this->db->prefix() . 'element_element';
        $targetType   = $this->db->escape($this->module . '_' . $this->element);
        $doneDate     = function (string $alias): string {
            return 'COALESCE(' . $alias . '.control_date, ' . $alias . '.date_creation)';
        };

        $lastDates  = 'SELECT eld.fk_source, eld.sourcetype, cld.fk_sheet, MAX(' . $doneDate('cld') . ') AS last_date';
        $lastDates .= ' FROM ' . $linkTable . ' AS eld INNER JOIN ' . $controlTable . ' AS cld ON cld.rowid = eld.fk_target';
        $lastDates .= " WHERE eld.targettype = '" . $targetType . "' AND cld.status >= " . self::STATUS_LOCKED;
        $lastDates .= ' GROUP BY eld.fk_source, eld.sourcetype, cld.fk_sheet';

        $lastControls  = 'SELECT elc.fk_target FROM ' . $linkTable . ' AS elc';
        $lastControls .= ' INNER JOIN ' . $controlTable . ' AS clc ON clc.rowid = elc.fk_target';
        $lastControls .= ' INNER JOIN (' . $lastDates . ') AS lastdone ON lastdone.fk_source = elc.fk_source AND lastdone.sourcetype = elc.sourcetype';
        $lastControls .= ' AND lastdone.fk_sheet = clc.fk_sheet AND lastdone.last_date = ' . $doneDate('clc');
        $lastControls .= " WHERE elc.targettype = '" . $targetType . "'";
        $lastControls .= ' AND NOT EXISTS (SELECT 1 FROM ' . $linkTable . ' AS esd INNER JOIN ' . $controlTable . ' AS csd ON csd.rowid = esd.fk_target';
        $lastControls .= ' WHERE esd.fk_source = elc.fk_source AND esd.sourcetype = elc.sourcetype AND esd.targettype = elc.targettype';
        $lastControls .= ' AND csd.fk_sheet = clc.fk_sheet AND csd.status >= ' . self::STATUS_LOCKED . ' AND ' . $doneDate('csd') . ' = lastdone.last_date AND csd.rowid > clc.rowid)';

        $customSql  = 't.status = ' . self::STATUS_LOCKED . ' AND t.next_control_date IS NOT NULL';
        $customSql .= ' AND NOT EXISTS (SELECT 1 FROM ' . $this->db->prefix() . 'digiquali_sheet AS s WHERE s.rowid = t.fk_sheet AND s.status = ' . Sheet::STATUS_ARCHIVED . ')';
        $customSql .= ' AND t.rowid IN (' . $lastControls . ')';

        $arrayControlListsByNextControl = [];
        $controls                       = $this->fetchAll('ASC', 'next_control_date', 10, 0, ['customsql' => $customSql]);
        if (is_array($controls) && !empty($controls)) {
            $objectsMetadata = saturne_get_objects_metadata();

            // linkedObjects is keyed by link_name, the metadata by object type : they differ for
            // thirdparty/societe, contact/socpeople and task/project_task, hence this lookup table.
            $metadataByLinkName = [];
            foreach ($objectsMetadata as $objectMetadata) {
                if (!empty($objectMetadata['link_name'])) {
                    $metadataByLinkName[$objectMetadata['link_name']] = $objectMetadata;
                }
            }

            foreach ($controls as $control) {
                $control->fetchObjectLinked('', '', $control->id, 'digiquali_control');

                // The first linked object of a type switched on is shown : a control can also be linked to an object
                // the configuration hides (a lot and its registration certificate). A control with no link, or only
                // links to disabled modules, has nothing to show in the LinkedObject column : skip it instead of
                // dereferencing null.
                $linkedObjectType = '';
                foreach (!empty($control->linkedObjects) ? array_keys($control->linkedObjects) : [] as $linkName) {
                    if (!empty($metadataByLinkName[$linkName]['conf'])) {
                        $linkedObjectType = $linkName;
                        break;
                    }
                }
                if (empty($linkedObjectType)) {
                    continue;
                }

                if (!empty($control->projectid)) {
                    $control->fk_project = $control->projectid; // Need special case because projectid is only on control object
                    $control->fetch_project();
                }

                $userTmp = new User($this->db);
                $sheet   = new Sheet($this->db);

                $userTmp->fetch($control->fk_user_controller);
                $sheet->fetch($control->fk_sheet);

                if (!empty($control->next_control_date)) {
                    $nextControl          = (int) round(($control->next_control_date - dol_now('tzuser'))/(3600 * 24));
                    $nextControlDateColor = $control->getNextControlDateColor();
                    $verdictColor         = $control->verdict == 1 ? 'green' : ($control->verdict == 2 ? 'red' : 'grey');

                    $arrayControlListsByNextControl[$control->id]['Ref']['value']           = $control->getNomUrl(1);
                    $arrayControlListsByNextControl[$control->id]['Ref']['morecss']         = 'left';
                    $arrayControlListsByNextControl[$control->id]['LinkedObject']['value']  = $control->linkedObjects[$linkedObjectType][key($control->linkedObjects[$linkedObjectType])]->getNomUrl(1);
                    $arrayControlListsByNextControl[$control->id]['Controller']['value']    = $userTmp->getNomUrl(1);
                    $arrayControlListsByNextControl[$control->id]['Project']['value']       = !empty($control->projectid) ? $control->project->getNomUrl(1) : '';
                    $arrayControlListsByNextControl[$control->id]['Sheet']['value']         = $sheet->getNomUrl(1);
                    $arrayControlListsByNextControl[$control->id]['ControlDate']['value']   = dol_print_date($control->control_date ?: $control->date_creation, 'day');
                    $arrayControlListsByNextControl[$control->id]['NextControl']['value']   = '<div class="wpeo-button" style="background-color: ' . $nextControlDateColor .'; border-color: ' . $nextControlDateColor . ' ">' . $nextControl . '<br>' . $langs->trans('Days') . '</div>';
                    $arrayControlListsByNextControl[$control->id]['NextControl']['morecss'] = 'dashboard-control';
                    $arrayControlListsByNextControl[$control->id]['Verdict']['value']       = '<div class="wpeo-button button-'. $verdictColor .'">' . $control->fields['verdict']['arrayofkeyval'][!is_null($control->verdict) ? $control->verdict : 3] . '</div>';
                    $arrayControlListsByNextControl[$control->id]['Verdict']['morecss']     = 'dashboard-control';
                }
            }
        }
        $array['data'] = $arrayControlListsByNextControl;

        return $array;
    }

    /**
     * Write information of trigger description
     *
     * @return string Description to display in actioncomm->note_private
     */
    public function getTriggerDescription(): string
    {
        global $db, $langs;

        // Load DigiQuali libraries
        require_once __DIR__ . '/../class/sheet.class.php';

        $sheet = new Sheet($db);
        $sheet->fetch($this->fk_sheet);

        $ret  = parent::getTriggerDescription();
        $ret .= $langs->transnoentities('Sheet') . ' : ' . $sheet->ref . ' - ' . $sheet->label . '<br>';
        if ($this->fk_user_controller > 0) {
            $user = new User($db);
            $user->fetch($this->fk_user_controller);
            $ret .= $langs->transnoentities('Controller') . ' : ' . ucfirst($user->firstname) . ' ' . dol_strtoupper($user->lastname) . '<br>';
        }
        if (!empty($this->project)) {
            $ret .= $langs->transnoentities('Project') . ' : ' . $this->project->ref . ' ' . $this->project->title . '<br>';
        }
        $ret .= (!empty($this->verdict) ? $langs->transnoentities('Verdict') . ' : ' . $langs->transnoentities($this->fields['verdict']['arrayofkeyval'][$this->verdict]) . '<br>' : '');
        $ret .= (!empty($this->photo) ? $langs->transnoentities('Photo') . ' : ' . $this->photo . '<br>' : '');

        return $ret;
    }

    /**
     * Display control questions & answers
     */
    public function displayAnswers(ControlLine $objectLine, array $questionsAndGroups, bool $isFrontend, int $level = 0)
    {
        // $user is required by the included template, which reads the per-user display preferences.
        // The task permissions and the public flag are page level variables the template needs too :
        // without them a question rendered through here would silently lose its corrective actions
        global $conf, $langs, $user;
        global $permissionToAddTask, $permissionToReadTask, $permissionToDeleteTask, $permissionToManageTaskTimeSpent, $taskPublicView;

        $object = $this;

        require __DIR__ . '/../core/tpl/digiquali_answers.tpl.php';
    }
}

/**
 * Class for ControlLine
 */
class ControlLine extends SaturneObject
{
    /**
     * @var string Module name
     */
    public $module = 'digiquali';

    /**
     * @var string Element type of object
     */
    public $element = 'controldet';

    /**
     * @var string Name of table without prefix where object is stored. This is also the key used for extrafields management
     */
    public $table_element = 'digiquali_controldet';

    /**
     * @var int Does this object support multicompany module ?
     * 0 = No test on entity, 1 = Test with field entity, 'field@table' = Test with link by field@table
     */
    public $ismultientitymanaged = 1;

    /**
     * @var int Does object support extrafields ? 0 = No, 1 = Yes
     */
    public $isextrafieldmanaged = 1;

    const STATUS_DRAFT = 0;
	const STATUS_VALIDATED = 1;
	const STATUS_CANCELED = 9;

    /**
     * 'type' field format:
     *      'integer', 'integer:ObjectClass:PathToClass[:AddCreateButtonOrNot[:Filter[:Sortfield]]]',
     *      'select' (list of values are in 'options'),
     *      'sellist:TableName:LabelFieldName[:KeyFieldName[:KeyFieldParent[:Filter[:Sortfield]]]]',
     *      'chkbxlst:...',
     *      'varchar(x)',
     *      'text', 'text:none', 'html',
     *      'double(24,8)', 'real', 'price',
     *      'date', 'datetime', 'timestamp', 'duration',
     *      'boolean', 'checkbox', 'radio', 'array',
     *      'mail', 'phone', 'url', 'password', 'ip'
     *      Note: Filter can be a string like "(t.ref:like:'SO-%') or (t.date_creation:<:'20160101') or (t.nature:is:NULL)"
     * 'label' the translation key.
     * 'picto' is code of a picto to show before value in forms
     * 'enabled' is a condition when the field must be managed (Example: 1 or '$conf->global->MY_SETUP_PARAM' or '!empty($conf->multicurrency->enabled)' ...)
     * 'position' is the sort order of field.
     * 'notnull' is set to 1 if not null in database. Set to -1 if we must set data to null if empty '' or 0.
     * 'visible' says if field is visible in list (Examples: 0=Not visible, 1=Visible on list and create/update/view forms, 2=Visible on list only, 3=Visible on create/update/view form only (not list), 4=Visible on list and update/view form only (not create). 5=Visible on list and view only (not create/not update). Using a negative value means field is not shown by default on list but can be selected for viewing)
     * 'noteditable' says if field is not editable (1 or 0)
     * 'default' is a default value for creation (can still be overwroted by the Setup of Default Values if field is editable in creation form). Note: If default is set to '(PROV)' and field is 'ref', the default value will be set to '(PROVid)' where id is rowid when a new record is created.
     * 'index' if we want an index in database.
     * 'foreignkey'=>'tablename.field' if the field is a foreign key (it is recommanded to name the field fk_...).
     * 'searchall' is 1 if we want to search in this field when making a search from the quick search button.
     * 'isameasure' must be set to 1 or 2 if field can be used for measure. Field type must be summable like integer or double(24,8). Use 1 in most cases, or 2 if you don't want to see the column total into list (for example for percentage)
     * 'css' and 'cssview' and 'csslist' is the CSS style to use on field. 'css' is used in creation and update. 'cssview' is used in view mode. 'csslist' is used for columns in lists. For example: 'css'=>'minwidth300 maxwidth500 widthcentpercentminusx', 'cssview'=>'wordbreak', 'csslist'=>'tdoverflowmax200'
     * 'help' is a 'TranslationString' to use to show a tooltip on field. You can also use 'TranslationString:keyfortooltiponlick' for a tooltip on click.
     * 'showoncombobox' if value of the field must be visible into the label of the combobox that list record
     * 'disabled' is 1 if we want to have the field locked by a 'disabled' attribute. In most cases, this is never set into the definition of $fields into class, but is set dynamically by some part of code.
     * 'arrayofkeyval' to set a list of values if type is a list of predefined values. For example: array("0"=>"Draft","1"=>"Active","-1"=>"Cancel"). Note that type can be 'integer' or 'varchar'
     * 'autofocusoncreate' to have field having the focus on a create form. Only 1 field should have this property set to 1.
     * 'comment' is not used. You can store here any text of your choice. It is not used by application.
     * 'validate' is 1 if you need to validate with $this->validateField()
     * 'copytoclipboard' is 1 or 2 to allow to add a picto to copy value into clipboard (1=picto after label, 2=picto after value)
     *
     * Note: To have value dynamic, you can set value to 0 in definition and edit the value on the fly into the constructor
     */

    /**
     * @var array Array with all fields and their property. Do not use it as a static var. It may be modified by constructor
     */
    public $fields = [
        'rowid'             => ['type' => 'integer',      'label' => 'TechnicalID',      'enabled' => 1, 'position' => 1,   'notnull' => 1, 'visible' => 0, 'noteditable' => 1, 'index' => 1, 'comment' => 'Id'],
        'ref'               => ['type' => 'varchar(128)', 'label' => 'Ref',              'enabled' => 1, 'position' => 10,  'notnull' => 1, 'visible' => 1, 'noteditable' => 1, 'default' => '(PROV)', 'index' => 1, 'searchall' => 1, 'showoncombobox' => 1, 'validate' => 1, 'comment' => 'Reference of object'],
        'ref_ext'           => ['type' => 'varchar(128)', 'label' => 'RefExt',           'enabled' => 1, 'position' => 20,  'notnull' => 0, 'visible' => 0],
        'entity'            => ['type' => 'integer',      'label' => 'Entity',           'enabled' => 1, 'position' => 30,  'notnull' => 1, 'visible' => 0, 'index' => 1],
        'date_creation'     => ['type' => 'datetime',     'label' => 'DateCreation',     'enabled' => 1, 'position' => 40,  'notnull' => 1, 'visible' => -1],
        'tms'               => ['type' => 'timestamp',    'label' => 'DateModification', 'enabled' => 1, 'position' => 50,  'notnull' => 0, 'visible' => -2],
        'import_key'        => ['type' => 'varchar(14)',  'label' => 'ImportId',         'enabled' => 1, 'position' => 60,  'notnull' => 0, 'visible' => 0, 'index' => 0],
        'status'            => ['type' => 'integer',     'label' => 'Status',           'enabled' => 1, 'position' => 500,  'notnull' => 1, 'visible' => -1, 'index' => 1, 'default' => 1],
        'type'              => ['type' => 'varchar(128)', 'label' => 'Type',             'enabled' => 0, 'position' => 80,  'notnull' => 0, 'visible' => -1],
        'answer'            => ['type' => 'text',         'label' => 'Answer',           'enabled' => 1, 'position' => 90,  'notnull' => 0, 'visible' => -1],
        'answer_photo'      => ['type' => 'text',         'label' => 'AnswerPhoto',      'enabled' => 0, 'position' => 100, 'notnull' => 0, 'visible' => -1],
        'comment'           => ['type' => 'text',         'label' => 'Comment',          'enabled' => 1, 'position' => 110, 'notnull' => 0, 'visible' => -1],
        'earned_points'     => ['type' => 'real',         'label' => 'EarnedPoints',     'enabled' => 1, 'position' => 111, 'notnull' => 0, 'visible' => -1],
        'score_rate'        => ['type' => 'real',         'label' => 'ScoreRate',        'enabled' => 1, 'position' => 112, 'notnull' => 0, 'visible' => -1],
        'fk_user_creat'     => ['type' => 'integer:User:user/class/user.class.php',              'label' => 'UserAuthor', 'picto' => 'user',                                'enabled' => 1, 'position' => 70, 'notnull' => 1, 'visible' => -1, 'foreignkey' => 'user.rowid'],
        'fk_user_modif'     => ['type' => 'integer:User:user/class/user.class.php',              'label' => 'UserModif',  'picto' => 'user',                                'enabled' => 1, 'position' => 75, 'notnull' => 0, 'visible' => -2, 'foreignkey' => 'user.rowid'],
        'fk_control'        => ['type' => 'integer:control:digiquali/class/control.class.php',    'label' => 'Control',    'picto' => 'fontawesome_fa-tasks_fas_#d35968',    'enabled' => 1, 'position' => 2,  'notnull' => 1, 'visible' => -1, 'index' => 1, 'css' => 'maxwidth500 widthcentpercentminusxx', 'foreignkey' => 'digiquali_survey.rowid'],
        'fk_question'       => ['type' => 'integer:question:digiquali/class/question.class.php', 'label' => 'Question',   'picto' => 'fontawesome_fa-question_fas_#d35968', 'enabled' => 1, 'position' => 4,  'notnull' => 1, 'visible' => -1, 'index' => 1, 'css' => 'maxwidth500 widthcentpercentminusxx', 'foreignkey' => 'digiquali_question.rowid'],
    ];

    /**
     * @var int ID
     */
    public int $rowid;

    /**
     * @var string Ref
     */
    public $ref;

    /**
     * @var string Ref ext
     */
    public $ref_ext;

    /**
     * @var int Entity
     */
    public $entity;

    /**
     * @var int|string Creation date
     */
    public $date_creation;

    /**
     * @var int|string Timestamp
     */
    public $tms;

    /**
     * @var string Import key
     */
    public $import_key;

    /**
     * @var int Status
     */
    public $status;

    /**
     * @var string|null Type
     */
    public ?string $type;

    /**
     * @var string|null Answer
     */
    public ?string $answer = '';

    /**
     * @var string|null Answer photo
     */
    public ?string $answer_photo;

    /**
     * @var string|null Comment
     */
    public ?string $comment = '';

    /**
     * @var float|null Earned points
     */
    public ?float $earned_points;

    /**
     * @var float|null Score rate
     */
    public ?float $score_rate;

    /**
     * @var int User ID
     */
    public $fk_user_creat;

    /**
     * @var int|null User ID
     */
    public $fk_user_modif;

    /**
     * @var int Control ID
     */
    public int $fk_control;

    /**
     * @var int|null Question ID
     */
    public ?int $fk_question;

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct(DoliDB $db)
    {
        parent::__construct($db, $this->module, $this->element);
    }

    /**
     * Load control line from database form parent with question
     *
     * @param  int        $controlID  Control id
     * @param  int        $questionID Question id
     * @return array|int              Int <0 if KO, array of pages if OK
     * @throws Exception
     */
    public function fetchFromParentWithQuestion(int $controlID, int $questionID)
    {
        return $this->fetchAll('', '', 1, 0, ['customsql' => 't.fk_control = ' . $controlID . ' AND t.fk_question = ' . $questionID . ' AND t.status > 0']);
    }

    /**
     * Return HTML string to put an output field into a page
     *
     * The answer of a PhotoMultiple question is a JSON of the comment and status of each photo : the
     * answer card shows it as the photos it describes
     *
     * @param  array{type:string,label:string,enabled:int<0,2>|string,position:int,notnull?:int,visible:int<-6,6>,noteditable?:int,default?:int|string,index?:int,foreignkey?:string,searchall?:int,isameasure?:int,css?:string,csslist?:string,cssview?:string,help?:string,showoncombobox?:int,disabled?:int,arrayofkeyval?:array<int|string,string>,comment?:string,validate?:int,required?:int,picto?:string} $val Array of properties of field to show
     * @param  string          $key       Key of attribute
     * @param  string|int|null $value     Preselected value to show
     * @param  string          $moreparam To add more parameters on html tag
     * @param  string          $keysuffix Suffix string to add into name and id of field
     * @param  string          $keyprefix Prefix string to add into name and id of field
     * @param  mixed           $morecss   Value for CSS to use
     * @return string                     HTML output
     * @throws Exception
     */
    public function showOutputField($val, $key, $value, $moreparam = '', $keysuffix = '', $keyprefix = '', $morecss = '')
    {
        if ($key == 'answer' && !empty($value) && !empty($this->fk_question)) {
            require_once __DIR__ . '/question.class.php';

            $question = new Question($this->db);
            $control  = new Control($this->db);
            if ($question->fetch($this->fk_question) > 0 && $question->type == Question::TYPE_PHOTO_MULTIPLE && $control->fetch($this->fk_control) > 0) {
                require_once __DIR__ . '/../lib/digiquali_answer.lib.php';

                return digiquali_photo_multiple_render_output($question, $control, (string) $value);
            }
        }

        return parent::showOutputField($val, $key, $value, $moreparam, $keysuffix, $keyprefix, $morecss);
    }
}

class ControlEquipment extends SaturneObject
{
	/**
	 * @var string Module name.
	 */
	public $module = 'digiquali';

	/**
	 * @var string element to identify managed object
	 */
	public $element = 'control_equipment';

	/**
	 * @var string Name of table without prefix where object is stored
	 */
	public $table_element = 'digiquali_control_equipment';

    /**
     * @var string Name of icon for control_equipment. Must be a 'fa-xxx' fontawesome code (or 'fa-xxx_fa_color_size') or 'control_equipment@digiquali' if picto is file 'img/object_control_equipment.png'.
     */
    public string $picto = 'fontawesome_fa-toolbox_fas_#d35968';

	public const STATUS_DELETED = -1;
	public const STATUS_ENABLED = 1;

	/**
	 * @var array  Array with all fields and their property. Do not use it as a static var. It may be modified by constructor.
	 */
	public $fields = [

		'ref'           => ['type' => 'varchar(128)', 'label' => 'Ref', 'enabled' => '1', 'position' => 10, 'notnull' => 1, 'visible' => 1, 'noteditable' => '1', 'index' => 1, 'searchall' => 1, 'showoncombobox' => '1', 'comment' => 'Reference of object'],
		'ref_ext'       => ['type' => 'varchar(128)', 'label' => 'RefExt', 'enabled' => '1', 'position' => 20, 'notnull' => 0, 'visible' => 0],
		'entity'        => ['type' => 'integer', 'label' => 'Entity', 'enabled' => '1', 'position' => 20, 'notnull' => 1, 'visible' => 0],
		'date_creation' => ['type' => 'datetime', 'label' => 'DateCreation', 'enabled' => '1', 'position' => 30, 'notnull' => 1, 'visible' => 0],
		'tms'           => ['type' => 'timestamp', 'label' => 'DateModification', 'enabled' => '1', 'position' => 40, 'notnull' => 0, 'visible' => 0],
		'status'        => ['type' => 'status', 'label' => 'Status', 'enabled' => '1', 'position' => 50, 'notnull' => 1, 'visible' => 0, 'default' => self::STATUS_ENABLED],
		'json'          => ['type' => 'text', 'label' => 'JSON', 'enabled' => '1', 'position' => 60, 'notnull' => 1, 'visible' => 0],
        'fk_product'    => ['type' => 'integer', 'label' => 'FkProduct', 'enabled' => '1', 'position' => 70, 'notnull' => 1, 'visible' => 0],
        'fk_lot'        => ['type' => 'integer', 'label' => 'FkLot', 'enabled' => '1', 'position' => 75, 'notnull' => 1, 'visible' => 0],
		'fk_control'    => ['type' => 'integer', 'label' => 'FkControl', 'enabled' => '1', 'position' => 80, 'notnull' => 0, 'visible' => 0],
	];

    /**
     * @var int Status
     */
    public $status = self::STATUS_ENABLED;

    /**
     * @var string Json.
     */
    public $json;

    /**
     * @var int Fk_product.
     */
	public $fk_product;

    /**
     * @var int Fk_lot.
     */
    public $fk_lot;


    /**
     * @var int Fk_control.
     */
	public $fk_control;

	/**
	 * Constructor
	 *
	 * @param DoliDB $db Database handler
	 */
	public function __construct(DoliDB $db)
	{
		parent::__construct($db, $this->module, $this->element);
	}

    /**
     *    Load control line from database and from parent
     *
     * @param  int       $control_id id of parent control equipment to fetch
     * @param  int       $limit      limit of object to fetch
     * @return array|int             <0 if KO, >0 if OK
     */
    public function fetchFromParent($control_id, $limit = 0)
    {
        return $this->fetchAll('', '', $limit, 0, ['customsql' => 'fk_control = ' . $control_id]);
    }

    /**
     * Clone an object into another one
     *
     * @param  User       $user      User that creates
     * @param  int        $fromID    ID of object to clone
     * @param  int        $controlID ID of control
     * @return int                   New object created, <0 if KO
     * @throws Exception
     */
    public function createFromClone(User $user, int $fromID, int $controlID): int
    {
        dol_syslog(__METHOD__, LOG_DEBUG);

        $object = new self($this->db);

        $this->db->begin();

        // Load source object
        $object->fetchCommon($fromID);

        // Reset some properties
        unset($object->id);

        // Clear fields
        if (property_exists($object, 'ref')) {
            $object->ref = $object->getNextNumRef();
        }
        if (property_exists($object, 'date_creation')) {
            $object->date_creation = dol_now();
        }
        if (property_exists($object, 'fk_control')) {
            $object->fk_control = $controlID;
        }
        if (property_exists($object, 'status')) {
            $object->status = self::STATUS_ENABLED;
        }

        // Create clone
        $object->context['createfromclone'] = 'createfromclone';
        $result                             = $object->createCommon($user);
        unset($object->context['createfromclone']);

        // End
        if ($result > 0) {
            $this->db->commit();
            return $result;
        } else {
            $this->db->rollback();
            return -1;
        }
    }
}
