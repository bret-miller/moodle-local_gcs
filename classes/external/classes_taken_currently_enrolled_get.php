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
 * Get classes taken for GCS Program Management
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
require_once(__dir__.'/recorddefs/classtaken.php');

require_login();
require_capability('local/gcs:administrator', \context_system::instance());

/**
 * Get list of classes taken
 */
class classes_taken_currently_enrolled_get extends \external_api {
    /**
     * Returns description of method parameters
     * @return external_function_parameters
     */
    public static function execute_parameters() {
        return new external_function_parameters([]);
    }
    /**
     * Returns description of method returns
     * @return external_external_multiple_structure
     */
    public static function execute_returns() {
        $def = new classtakenrecord();
        return new external_multiple_structure(
            new external_single_structure($def->recdef)
        );
    }
    /**
     * Get current list of classes taken
     * @param  int  $stuid student id
     * @return hash of classes taken records
     */
    public static function execute() {
        global $DB;
        $sql = "
with curtrm as (
	select td.termyear, td.termcode
	from mdl_local_gcs_term_dates td
	where td.registrationstart < unix_timestamp()
	order by td.registrationstart desc
	limit 1
)
select ct.*
from mdl_local_gcs_classes_taken ct
join curtrm on curtrm.termyear=ct.termyear and curtrm.termcode=ct.termcode
join mdl_course crs on crs.shortname=ct.coursecode
join mdl_local_gcs_student s on s.id=ct.studentid
join mdl_user u on u.id=s.mdluserid
join mdl_user_enrolments ue on ue.userid=u.id
join mdl_enrol e on e.id=ue.enrolid and e.courseid=crs.id and e.enrol='manual'
";
        $list = $DB->get_records_sql(
            $sql,
            [],
            $limitfrom = 0,
            $limitnum = 0
        );
        return $list;
    }
}
