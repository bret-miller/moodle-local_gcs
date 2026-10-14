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

class regfoxtransactionrecord {
    /** @var external single_structure $rec regfox registrant record */
    public $rec;

    /**
     * Initializes the RegFox registrant record definition
     */
    public function __construct() {
        $this->rec = new external_single_structure([
            'id' => new external_value(PARAM_INT, 'Identity Key'),
            'orderstatus' => new external_value(PARAM_TEXT, 'Order status'),
            'ordernumber' => new external_value(PARAM_TEXT, 'Order number'),
            'firstname' => new external_value(PARAM_TEXT, 'First name'),
            'lastname' => new external_value(PARAM_TEXT, 'Last name'),
            'email' => new external_value(PARAM_TEXT, 'Email address'),
            'paymethod' => new external_value(PARAM_TEXT, 'Payment method'),
            'formname' => new external_value(PARAM_TEXT, 'Form name'),
            'transactionid' => new external_value(PARAM_TEXT, 'Transaction id'),
            'total' => new external_value(PARAM_FLOAT, 'Transaction total'),
            'transactiontime' => new external_value(PARAM_INT, 'Transaction time'),
            'timestamp' => new external_value(PARAM_INT, 'Time processed'),
            'webhookid' => new external_value(PARAM_INT, 'Webhook id'),
        ]);
    }
}
