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
 * Defines a RegFox registrant, part of a RegFox transaction
 *
 * @package    local_gcs
 * @copyright  2023 Grace Communion Seminary
 * @author     Bret Miller
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_gcs;

class regfox_registrant {
    /** @var int id */
    public $id;
    /** @var string email */
    public $email;
    /** @var string firstname */
    public $firstname;
    /** @var string lastname */
    public $lastname;
    /** @var string preferred name */
    public $preferredfirstname;
    /** @var int date/time birthdate */
    public $birthdate;
    /** @var string scholarship code */
    public $scholarshipcode;
    /** @var float total amount for this registrant */
    public $amount;
    /** @var int transaction id */
    public $tranid;
    /** @var int date/time registrant processed */
    public $processedtime;
    /** @var int student id */
    public $studentid;
    /** @var string country */
    public $country;
    /** @var string street address 1 */
    public $address1;
    /** @var string street address 2 */
    public $address2;
    /** @var string city */
    public $city;
    /** @var string state/province */
    public $stateprovince;
    /** @var string zip/postal code */
    public $zip;
    /** @var array class list */
    public $classes;
    /** @var array product list */
    public $products;

    /**
     * Initializes a RegFox registrant from transaction data
     *
     * @param int $arg registrant id or object $arg registrant data from transaction
     */

    public function __construct($arg) {
        if (!$arg) {
            // Create empty registrant.
            $this->blankrec();
        } else if ( (gettype($arg) == 'integer')
            || ( (gettype($arg) == 'string') && (intval($arg) > 0) ) ) {
            // Load registrant from database.
            $id = intval($arg);
            $recs = data::get_regfox_registrants($id);
            if (count($recs)) {
                $rec = array_pop($recs);
                $this->fill($rec);
            }
        } else {
            // Build from object properties.
            $this->fill($arg);
        }
    }

    /** Initialize blank registrant class
     *
     * @param onone
     */
    public function blankrec() {
        $this->id = 0;
        $this->email = '';
        $this->firstname = '';
        $this->lastname = '';
        $this->preferredfirstname = '';
        $this->birthdate = null;
        $this->scholarshipcode = '';
        $this->amount = 0;
        $this->tranid = 0;
        $this->processedtime = 0;
        $this->studentid = 0;
		$this->country = '';
		$this->address1 = '';
		$this->address2 = null;
		$this->city = '';
		$this->stateprovince= '';
		$this->zip = '';
        $this->classes = [];
        $this->products = [];
    }

    /** Initialize registrant class from object properties
     *
     * @param object $rec registrant data
     */
    public function fill($rec) {
        $this->id = $rec->id;
        $this->email = $rec->email;
        $this->firstname = $rec->firstname;
        $this->lastname = $rec->lastname;
        $this->preferredfirstname = $rec->preferredfirstname;
        $this->birthdate = $rec->birthdate;
        $this->scholarshipcode = $rec->scholarshipcode;
        $this->amount = $rec->amount;
        if (is_null($this->amount)) {
            $this->amount = 0;
        }
        if (property_exists($rec, 'processedtime')) {
            $this->processedtime = $rec->processedtime;
        } else {
            $this->processedtime = 0;
        }
        $this->tranid = $rec->tranid;
		if (property_exists($rec, 'country')) {
			$this->country = $rec->country;
		}
		if (property_exists($rec, 'address1')) {
			$this->address1 = $rec->address1;
		}
		if (property_exists($rec, 'address2')) {
			$this->address2 = $rec->address2;
		}
		if (property_exists($rec, 'city')) {
			$this->city = $rec->city;
		}
		if (property_exists($rec, 'stateprovince')) {
			$this->stateprovince = $rec->stateprovince;
		}
		if (property_exists($rec, 'zip')) {
			$this->zip = $rec->zip;
		}
        $this->classes = [];
        $this->products = [];
        if (property_exists($rec, 'studentid')) {
            $this->studentid = $rec->studentid;
        } else {
            $this->studentid = 0;
        }
    }

    /**
     * Initializes a RegFox registrant from webhook transaction data
     *
     * @param object $reg registrant data from transaction
     * @param string $appkey webhook appkey (indicates product vs class registration)
     */
    public function from_webhook($reg) {
        $f = fopen("/home/gcswww/logs/! regfox_registrant_from_webhook.log", "a");
        fwrite($f,"\n--------------------------------------------------------------------------------\n");
		fwrite($f,print_r($reg,true));
        fwrite($f,"\n--------------------------------------------------------------------------------\n");
        fclose($f);
        // Build registrant from transaction data.
        $this->blankrec();
        $this->id = 0;
        $this->amount = $reg->amount;
        if (is_null($this->amount)) {
            $this->amount = 0;
        }
        $this->classes = [];
        $regitems = $reg->data;
        $products = [];
        foreach ($regitems as $item) {
            $f = fopen("/home/gcswww/logs/! regfox_registrant_from_webhook_item.log", "a");
            fwrite($f,"\n--------------------------------------------------------------------------------\n");
            fwrite($f,print_r($item,true));
            fwrite($f,"\n--------------------------------------------------------------------------------\n");
            fclose($f);
            $products = [];
            switch ($item->key) {
                case 'name':
                    $this->firstname = $item->first->value;
                    $this->lastname = $item->last->value;
                    break;
                case 'preferredName':
                    $this->preferredfirstname = $item->value;
                    break;
                case 'dateOfBirth':
                    $this->birthdate = strtotime($item->value);
                    break;
                case 'email':
                    $this->email = $item->value;
                    break;
                case 'classes':
                    $products = $item->products;
                    break;
                case 'merchandise':
                    $products = $item->products;
                    break;
                case 'scholarshipCode':
                    $this->scholarshipcode = $item->value;
                    break;
				case 'address':
					//$allcountries = get_string_manager()->get_list_of_countries(true);
					$this->country = $item->country->value;
					$this->address1 = $item->street1->value;
					if (property_exists($item, 'street2')) {
						$this->address2 = $item->street2->value;
					} else {
						$this->address2 = null;
					}
					$this->city = $item->city->value;
					$this->stateprovince = $item->state->value;
					$this->zip = $item->postalCode->value;
                    break;
                case 'transcriptFor':
                    $prod = new regfox_product();
                    $prod->regid = $this->id;
                    foreach ($item->options as $opt) {
                        switch ($opt->key) {
                            case 'au':
                                $prod->productcode = 'AUTRAN';
                                array_push($this->products, $prod);
                                break;
                            default:
                                $prod->productcode = 'GCS06';
                                array_push($this->products, $prod);
                                break;
                        }
                    }
                case 'registrationOptions':
                    foreach ($item->options as $opt) {
                        if ($opt->key == 'option1') {
                            foreach ($this->products as $prod) {
                                if (($prod->productcode == 'AUTRAN') || ($prod->productcode == 'GCS06')) {
                                    $prod->unitprice = $opt->amount;
                                    $prod->qty = 1;
                                    $prod->qtyprice = $prod->unitprice;
                                }
                            }
                        }
                    }
                    break;
                case 'add100ForGeorgia':
                    if ($item->value == '1') {
                        foreach ($this->products as $prod) {
                            if ($prod->productcode == 'AUTRAN') {
                                $prod->productcode = 'AUTRANX';
                            } else if ($prod->productcode == 'GCS06') {
                                $prod->productcode = 'GCS09';
                            }
                        }
                    }
            }
            foreach ($products as $product) {
				$prod = new regfox_product();
				$class = new regfox_class();
				$cinf = explode(' – ', $product->label);
				if (count($cinf) == 2) {
					$prod->productcode = trim($cinf[0]);
					$class->coursecode = trim($cinf[0]);
					$class->title = trim($cinf[1]);
				} else {
					$code = data::get_code_by_description('productcode',$product->label);
					if ($code) {
						$prod->productcode = $code->code;
						$class->coursecode = $code->code;
						$class->title = $code->description;
					} else {
						$prod->productcode = substr($product->label, 0, 5);
						$class->coursecode = substr($product->label, 0, 5);
						$class->title = substr($product->label, 8);
					}
				}
				foreach ($product->variants as $var) {
					$class->credittypecode = $var->label;
					$class->cost = $var->price;
					$prod->unitprice = $var->price;
					$class->paid = $var->amount;
					$class->discount = $var->discount;
				}
				$prod->qty = 1;
				$prod->qtyprice = $prod->unitprice;
				array_push($this->products, $prod);
				
				// Now we check to see if this is a valid course. If so, we treat it as a class registration too.
				if (data::get_course_by_coursecode($class->coursecode)) {
					array_push($this->classes, $class);
				}
            }
        }
		
        $f = fopen("/home/gcswww/logs/! regfox_registrant.log", "a");
        fwrite($f,"\n--------------------------------------------------------------------------------\n");
		fwrite($f,print_r($this,true));
        fwrite($f,"\n--------------------------------------------------------------------------------\n");
        fclose($f);

    }


    /**
     * Removes the classes and products properties. These do not exist in the table
	 * so to be a match for the table, we remove the extra fields.
	 * Required for an external service function.
     *
     */
    public function remove_classes() {
        unset($this->classes);
		unset($this->products);
    }


    /**
     * Saves a RegFox registrant record from the current object
     *
     * @param int $tranid transaction id
     */
    public function save($tranid=0) {
        if ($tranid) {
            $this->tranid = $tranid;
        }
        // RegFox allows a street address longer than 40 characters. If it is, try to split it.
        if (strlen($this->address1) > 40 ) {
            if ($this->address2) {
                $this->address3 = $this->address2;
            }
            $a1 = substr($this->address1, 0, 40);
            $comma = strrpos($a1, ','); 
            if (!$comma) { // No comma, try space.
                $comma = strrpos($a1, ' ');
            }
            if (!$comma) { // No space either.
                    $this->address2 = substr($this->$address1, 40);
                    $this->address1 = $a1;
            } else {
                $this->address2 = substr($this->address1, $comma);
                $this->address1 = substr($this->address1, 0, $comma);
            }
        }

        $f = fopen("/data/gcswww/logs/!-regfox-registrant.log", "a");
        fwrite($f,"\n--------------------------------------------------------------------------------\n");
		fwrite($f,print_r($this,true));
        fwrite($f,"\n--------------------------------------------------------------------------------\n");
        fclose($f);


        $rec = [
            'id' => $this->id,
            'email' => $this->email,
            'firstname' => $this->firstname,
            'lastname' => $this->lastname,
            'preferredfirstname' => $this->preferredfirstname,
            'birthdate' => $this->birthdate,
            'scholarshipcode' => $this->scholarshipcode,
            'amount' => $this->amount,
            'tranid' => $this->tranid,
            'processedtime' => $this->processedtime,
            'studentid' => $this->studentid,
			'country' => $this->country,
			'address1' => $this->address1,
			'address2' => $this->address2,
			'city' => $this->city,
			'stateprovince' => $this->stateprovince,
			'zip' => $this->zip,
        ];
        if ($this->id == 0) {
            $regid = data::insert_regfox_registrant($rec);
            $this->id = $regid;
			foreach ($this->products as $prod) {
				$prod->regid = $regid;
				$prod->save();
			}
            foreach ($this->classes as $class) {
                $class->regid = $regid;
                $class->save();
            }
        } else {
            data::update_regfox_registrant($rec);
        }
        return;
    }
}
