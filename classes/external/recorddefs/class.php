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

class classrecord {
    public $recdef;

    /**
     * Initializes the class record field list definition
     */
    public function __construct() {
        $this->recdef = [
            'id' => new external_value(PARAM_INT, 'class record id'),
            'termyear' => new external_value(PARAM_INT, 'term year'),
            'termcode' => new external_value(PARAM_TEXT, 'term code'),
            'coursecode' => new external_value(PARAM_TEXT, 'course code'),
            'statuscode' => new external_value(PARAM_TEXT, 'status code'),
            'lectures' => new external_value(PARAM_INT, 'number of lectures in course'),
            'requiredtextbooks' => new external_value(PARAM_TEXT, 'textbooks required for this course'),
            'shorttitle' => new external_value(PARAM_TEXT, 'title of course, shortened for when space is limited'),
            'title' => new external_value(PARAM_TEXT, 'title of course'),
            'description' => new external_value(PARAM_TEXT, 'course description text'),
            'coursehours' => new external_value(PARAM_INT, 'number of academic hours given for this course'),
            'instructor' => new external_value(PARAM_INT, 'user id of default instructor'),
            'extrafee' => new external_value(PARAM_FLOAT, 'Extra Fee'),
            'comments' => new external_value(PARAM_TEXT, 'other miscellaneous comments'),
            ];
    }
}
