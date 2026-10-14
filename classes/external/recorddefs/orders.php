<?php
// This file is part of GCS Program Management - A Plugin for 
// Moodle Learning Management System.
//
// GCS Program Management is free software: you can redistribute it and/or
// modify it under the terms of the GNU General Public License as published
// by the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// GCS Program Management is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.
/**
 * Defines record.
 *
 * @package    local_gcs
 * @copyright  2024 Grace Communion Seminary
 * @author     Bret Miller
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_gcs\external;

use external_single_structure;
use external_value;

class ordersrecord {
    public $recdef;

    /**
     * Initializes the record field list definition
     */
    public function __construct() {
        $this->recdef = [
            'id' => new external_value(PARAM_INT, 'Identity Key'),
            'studentid' => new external_value(PARAM_INT, 'Student ID'),
            'orderdate' => new external_value(PARAM_INT, 'Order Date'),
            'paymentmethod' => new external_value(PARAM_TEXT, 'Pyment method'),
            'ordertotal' => new external_value(PARAM_FLOAT, 'Tuition paid'),
            'description' => new external_value(PARAM_TEXT, 'Description'),
            'comments' => new external_value(PARAM_TEXT, 'Comments'),
            'tranid' => new external_value(PARAM_INT, 'RegFox transactionid'),
        ];
    }
}
