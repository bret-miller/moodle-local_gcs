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
 * Defines a regfox registrant record.
 *
 * @package    local_gcs
 * @copyright  2024 Grace Communion Seminary
 * @author     Bret Miller
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_gcs\external;

use external_single_structure;
use external_value;

class regfoxregistrantrecord {
    /** @var external single_structure $rec regfox registrant record */
    public $rec;

    /**
     * Initializes the RegFox registrant record definition
     */
    public function __construct() {
        $this->rec = new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Identity Key'),
            'email' => new external_value(PARAM_TEXT, 'Email address'),
            'firstname' => new external_value(PARAM_TEXT, 'First name'),
            'lastname' => new external_value(PARAM_TEXT, 'Last name'),
            'preferredfirstname' => new external_value(PARAM_TEXT, 'Preferred First Name'),
            'birthdate' => new external_value(PARAM_INT, 'Birth Date|nolist'),
            'scholarshipcode' => new external_value(PARAM_TEXT, 'Scholarship code'),
            'amount' => new external_value(PARAM_FLOAT, 'Amount paid'),
            'tranid' => new external_value(PARAM_INT, 'Transaction ID'),
            'processedtime' => new external_value(PARAM_INT, 'Time processed'),
            'studentid' => new external_value(PARAM_INT, 'Student id'),
            'country' => new external_value(PARAM_TEXT, 'Country'),
            'address1' => new external_value(PARAM_TEXT, 'Address 1'),
            'address2' => new external_value(PARAM_TEXT, 'Address 2'),
            'city' => new external_value(PARAM_TEXT, 'City'),
            'stateprovince' => new external_value(PARAM_TEXT, 'State/Province'),
            'zip' => new external_value(PARAM_TEXT, 'Zip/Postal code'),
        ]);
    }
}
