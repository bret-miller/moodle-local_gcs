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
 * Defines an order
 *
 * @package    local_gcs
 * @copyright  2025 Grace Communion Seminary
 * @author     Bret Miller
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_gcs;

class order {
    /** @var int record id */
    public $id;
    /** @var int student id */
    public $studentid;
    /** @var int (timestamp) order date */
    public $orderdate;
    /** @var string payment method */
    public $paymentmethod;
    /** @var float total paid for this order */
    public $ordertotal;
    /** @var string description of this order */
    public $description;
    /** @var string comments */
    public $comments;
    /** @var int regfox transaction id */
    public $tranid;

    /**
     * Initializes an order record
     *
     * @param none for blank record
     *     or int $id to read from database
     *     or object $rec to build from object properties
     */
    public function __construct() {
        $args = func_get_args();
        $argc = func_num_args();
        if ($argc == 0) {
            // Initialize blank regfox product record.
            $this->id = 0;
            $this->studentid = 0;
            $this->orderdate = 0;
            $this->paymentmethod = '';
            $this->ordertotal = 0;
            $this->description = '';
            $this->comments = '';
            $this->tranid = 0;
        } else if (gettype($args[0]) == 'int') {
            // Read from database.
            $rec = data::get_order($args[0]);
            $this->id = $rec->id;
            $this->studentid = $rec->studentid;
            $this->orderdate = $rec->orderdate;
            $this->paymentmethod = $rec->paymentmethod;
            $this->ordertotal = $rec->ordertotal;
            $this->description = $rec->description;
            $this->comments = $rec->comments;
            $this->tranid = $rec->tranid;
        } else {
            // Build from object properties.
            $rec = $args[0];
            $this->id = $rec->id;
            $this->studentid = $rec->studentid;
            $this->orderdate = $rec->orderdate;
            $this->paymentmethod = $rec->paymentmethod;
            $this->ordertotal = $rec->ordertotal;
            $this->description = $rec->description;
            $this->comments = $rec->comments;
            if (property_exists($rec, 'tranid')) {
				$this->tranid = $rec->tranid;
            } else {
                $this->tranid = 0;
            }
        }
    }

    /**
     * Saves a regfox product record to the database
     */
    public function save() {
        if ($this->id == 0) {
			$rec = data::insert_order($this);
            $this->id = $rec->id;
        } else {
            data::update_order($this);
        }
    }
}
