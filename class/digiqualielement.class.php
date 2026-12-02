<?php
/* Copyright (C) 2025 EVARISK <technique@evarisk.com>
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
 * \file    class/digiqualielement.class.php
 * \ingroup digiquali
 * \brief   This file is a CRUD class file for DigiQualiElement (Create/Read/Update/Delete)
 */

// Load Saturne libraries
dol_include_once('/saturne/class/saturneelement.class.php');

/**
 * Class for DigiQualiElement
 */
class DigiQualiElement extends SaturneElement
{
    /**
     * @var string Module name
     */
    public $module = 'digiquali';

    /**
     * @var string Element type of object
     */
    public $element = 'digiqualielement';

    public const ELEMENT_TYPE_0 = 'process';
    public const ELEMENT_TYPE_1 = 'subprocess';

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct(DoliDB $db)
    {
        parent::__construct($db, $this->module, $this->element);

        // The record stores the type name (process, subprocess) the card displays; the 0 and 1 keys stay for the
        // creation links of the Saturne side menu, which post the type as a number
        $this->fields['element_type']['arrayofkeyval'] = [0 => 'Process', 1 => 'SubProcess', self::ELEMENT_TYPE_0 => 'Process', self::ELEMENT_TYPE_1 => 'SubProcess'];
        $this->fields['element_type']['prefix']       = [0 => 'P', 1 => 'SP'];
    }
}
