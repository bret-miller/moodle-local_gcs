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
 * Defines an order item
 *
 * @package    local_gcs
 * @copyright  2025 Grace Communion Seminary
 * @author     Bret Miller
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_gcs;

class orderitem {
    /** @var int record id */
    public $id;
    /** @var int order id */
    public $orderid;
    /** @var string product code or course code */
    public $productcode;
    /** @var float cost of this product */
    public $unitprice;
    /** @var int quantity */
    public $qty;
    /** @var float unitprice x qty */
    public $qtyprice;
    /** @var string comments */
    public $comments;

    /**
     * Initializes a regfox product record
     *
     * @param none for blank record
     *     or int $id to read from database
     *     or object $rec to build from object properties
     */
    public function __construct() {
        $args = func_get_args();
        $argc = func_num_args();
		$blankrec = false;
        if (gettype($args[0]) != 'object') {
            // Read from database.
            $rec = data::get_orderitem(intval($args[0]));
			if ($rec) {
				$this->id = $rec->id;
				$this->orderid = $rec->orderid;
				$this->productcode = $rec->productcode;
				$this->unitprice = $rec->unitprice;
				$this->qty = $rec->qty;
				$this->qtyprice = $rec->qtyprice;
				$this->comments = $rec->comments;
			} else {
				$blankrec = true;
			}
        } else if (($argc == 0) || ($blankrec))  {
            // Initialize blank regfox product record.
            $this->id = 0;
            $this->orderid = 0;
            $this->productcode = '';
            $this->unitprice = 0;
            $this->qty = 0;
            $this->qtyprice = 0;
            $this->comments = '';
        } else {
            // Build from object properties.
            $rec = $args[0];
            $this->id = $rec->id;
            $this->orderid = $rec->orderid;
            $this->productcode = $rec->productcode;
            $this->unitprice = $rec->unitprice;
            $this->qty = $rec->qty;
            $this->qtyprice = $rec->qtyprice;
            $this->comments = $rec->comments;
        }
    }

    /**
     * Saves an orderitem record to the database
     */
    public function save() {
        // $f = fopen("/home/gcswww/test.gcs.edu/local/gcs/regfox.log", "a");
        // fwrite($f,"\n--------------------------------------------------------------------------------\n");
		// fwrite($f,print_r($this,true));
        // fwrite($f,"\n--------------------------------------------------------------------------------\n");
        // fclose($f);

        if ($this->id == 0) {
			$orderitem = data::insert_orderitem($this);
			$this->id = $orderitem->id;
        } else {
            data::update_orderitem($this);
        }
    }
}
