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
 * Insert a code of study for GCS code Management
 *
 * @package    local_gcs
 * @copyright  2023 Grace Communion Seminary
 * @author     Bret Miller
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_gcs\external;

defined('MOODLE_INTERNAL') || die();

use external_function_parameters;
use external_multiple_structure;
use external_single_structure;
use external_value;
require_once($_SERVER['DOCUMENT_ROOT'].'/lib/externallib.php');
require_once(__dir__.'/../data.php');
require_once(__dir__.'/recorddefs/code.php');

require_login();
require_capability('local/gcs:administrator', \context_system::instance());

/**
 * Insert a code record
 */
class code_insert extends \external_api {
    /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        $def = new coderecord();
        return new external_function_parameters([
            'rec' => new external_single_structure($def->recdef, 'code record without ID', VALUE_REQUIRED),
        ]);
    }
    /**
     * Returns description of method returns
     * @return nothing
     */
    public static function execute_returns() {
        $def = new coderecord();
        new external_single_structure($def->recdef);
    }
    /**
     * Insert a code record
     * @param object/array $coderec code record
     */
    public static function execute($rec) {
        return \local_gcs\data::insert_code($rec);
    }
}
