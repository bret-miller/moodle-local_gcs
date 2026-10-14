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
 * Defines a RegFox product, part of a RegFox transaction
 *
 * @package    local_gcs
 * @copyright  2025 Grace Communion Seminary
 * @author     Bret Miller
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_gcs;

class regfox_product {
    /** @var int record id */
    public $id;
    /** @var int registrant id */
    public $regid;
    /** @var string product code or course code */
    public $productcode;
    /** @var float cost of this product */
    public $unitprice;
    /** @var int quantity */
    public $qty;
    /** @var float unitprice x qty */
    public $qtyprice;
    /** @var int time processed */
    public $processedtime;
    /** @var int order item record id */
    public $itemid;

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
        if ($argc == 0) {
            // Initialize blank regfox product record.
            $this->id = 0;
            $this->regid = 0;
            $this->productcode = '';
            $this->unitprice = 0;
            $this->qty = 0;
            $this->qtyprice = 0;
            $this->processedtime = 0;
            $this->itemid = 0;
        } else if (gettype($args[0]) == 'int') {
            // Read from database.
            $rec = data::get_regfox_product($args[0]);
            $this->id = $rec->id;
            $this->regid = $rec->regid;
            $this->productcode = $rec->productcode;
            $this->unitprice = $rec->unitprice;
            $this->qty = $rec->qty;
            $this->qtyprice = $rec->qtyprice;
            $this->processedtime = $rec->processedtime;
            $this->itemid = $rec->itemid;
        } else {
            // Build from object properties.
            $rec = $args[0];
            $this->id = $rec->id;
            $this->regid = $rec->regid;
            $this->productcode = $rec->productcode;
            $this->unitprice = $rec->unitprice;
            $this->qty = $rec->qty;
            $this->qtyprice = $rec->qtyprice;
            $this->processedtime = $rec->processedtime;
            if (property_exists($rec, 'itemid')) {
                $this->itemid = $rec->itemid;
            } else {
                $this->itemid = 0;
            }
        }
    }

    /**
     * Saves a regfox product record to the database
     */
    public function save() {
		
        $f = fopen("/data/gcswww/logs/!-regfox-product.log", "a");
        fwrite($f,"\n--------------------------------------------------------------------------------\n");
		fwrite($f,print_r($this,true));
        fwrite($f,"\n--------------------------------------------------------------------------------\n");
        fclose($f);

        if ($this->id == 0) {
            $this->id = data::insert_regfox_product($this);
        } else {
            data::update_regfox_product($this);
        }
    }
}
