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
 * Process course registration data from RegFox webhooks
 *
 * @package    local_gcs
 * @copyright  2023 Grace Communion Seminary
 * @author     Bret Miller
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_gcs;

class regfox_processor {
    /** @var bool $interactive whether this is running interactive or as a task. */
    public $interactive;
    /** @var string $logrecs log records. */
    public $logrecs;
    /** @var class local_gcs\agreement_processor $ap agreement processor. */
    public $ap;
    /** @var class local_gcs\settings $settings local_gcs plugin settings. */
    public $settings;

    /**
     * Initializes the RegFox Processor class
     *
     * @param bool $interactive optional indicator if running interactively, default is false.
     */
    public function __construct($interactive = false) {
        $this->interactive = $interactive;
        $this->logrecs = '--------------------------------------------------------------------------------'.PHP_EOL;
        $this->logthis('Interactive: '.json_encode($this->interactive));
        $this->ap = new agreement_processor($this->interactive);
		$this->settings = new settings();
    }
	
	public function validate_webhook($postdata, $sig) {
		$validerr = '';
		$appkey = '';
        $hook = json_decode($postdata);
        if ($hook) {
			if (property_exists($hook,'meta')) {
				$meta = $hook->meta;
				if (property_exists($meta,'appKey')) {
					$appkey = $meta->appKey;
				} else {
					$validerr = 'Missing appKey in webhook meta.';
				}
			} else {
				$validerr = 'Missing meta in webhook data.';
			}
		} else {
			$validerr = 'Invalid JSON data in webhook.';
		}
		if ($appkey != '') {
            // If we need to modify the webhook, provide a way to skip the validation.S
            if ($sig != '**OVERRIDE**') {
                $hash = hash_hmac('sha256', $postdata, $this->settings->rfsecret);
                if ($sig != $hash) {
                    $validerr = 'Skipping webhook, invalid signature.';
                }
            }
		}
		if ($validerr == '') {
			return true;
		} else {
			$this->logthis($validerr);
			return false;
		}
	}

    /**
     * Process the raw webhook data
     *
     * @param none
     */
    public function process_webhooks() {
        // Process raw webhooks into registrants and classes.
        $recs = data::get_regfox_webhooks_unprocessed();
        $this->logthis("Found ".count($recs)." webhooks to process.");
        foreach ($recs as $rec) {
            /* DEBUG CODE
            $f = fopen("/home/gcswww/logs/debug-regfox_processor.log", "w");
            fwrite($f, "-----------------------------------\n");
            fwrite($f, "Webhook rec:\n".print_r($rec,true)."\n");
            fwrite($f, "-----------------------------------\n");
            fclose($f);
            // */
			if (self::validate_webhook($rec->postdata, $rec->signature)) {
                // Note that building the transaction class also builds the registration and class classes attached to it.
                $tran = new regfox_transaction($rec->id, $rec->postdata);
                // And saving the transaction also saves the registrants and classes registered.
                $tran->save();
                $rec->processedtime = time();
                data::update_regfox_webhook($rec);
                $this->logthis('Paid by: '.$tran->firstname.' '.$tran->lastname.' ('.$tran->email.')');
                $this->logthis('Total cost: '.number_format(floatval($tran->total), 2). ' ('.$tran->paymethod.')');
                $this->logthis('Students:');
                foreach ($tran->registrants as $reg) {
                    $this->logthis('... '.$reg->firstname.' '.$reg->lastname.' ('.$reg->email.')');
                    $this->logthis('... Scholarship: '.$reg->scholarshipcode);
                    $this->logthis('... Total: '.number_format(floatval($reg->amount), 2));
                    foreach ($reg->classes as $class) {
                        $this->logthis('....... '.$class->coursecode.' - '.$class->title);
                    }
                }
            } else {
                $rec->processedtime = time(); // For invalid webhooks, just mark them processed so we don't keep trying.
                data::update_regfox_webhook($rec);
			}
        }
        $log = $this->logrecs;
        $this->logrecs = PHP_EOL;
        return $log;
    }

    /**
     * Process the unprocessed registrants and class registrations
     *
     * @param none
     */
    public function process_registrants() {
        // Process unprocessed prducts & classes. Note that records are keyed by id.
		$rfprecs = data::get_regfox_products_unprocessed();
        $rfcrecs = data::get_regfox_classes_unprocessed();
        $rfrrecs = data::get_regfox_registrants_unprocessed();
        $this->logthis("Found ".count($rfprecs)." products to process for ".count($rfrrecs)." registrants.");
        $this->logthis("Found ".count($rfcrecs)." classes to process for ".count($rfrrecs)." registrants.");
        $registrants = [];
        // Build array of unprocessed registrants.
        foreach ($rfrrecs as $rec) {
            $rfreg = new regfox_registrant($rec);
            $registrants[$rfreg->id] = $rfreg;
        }
        // Attach products to registrants.
        foreach ($rfprecs as $rec) {
            $rfprod = new regfox_product($rec);
            $rfreg = $registrants[$rfprod->regid];
            array_push($rfreg->products, $rfprod);
        }
        // Attach classes to registrants.
        foreach ($rfcrecs as $rec) {
            $rfclass = new regfox_class($rec);
            $rfreg = $registrants[$rfclass->regid];
            array_push($rfreg->classes, $rfclass);
        }
        // Process them.
        foreach ($registrants as $rfreg) {
            $this->logrecs = $this->process_registrant($rfreg)['log'];
        }
        $log = $this->logrecs;
        $this->logrecs = PHP_EOL;
        return $log;
    }

    /**
     * Process one unprocessed registrant, product orders and class registrations for the registrant
     *
     * @param local_gcs\regfox_registrant $rfreg RegFox registrant
     * @return array
     *     'processed' = whether or not we could fully process the registrant.
     *     'registrant' = the registrant record we tried to process.
     *                    the studentid will be nonzero if we matched a student.
     *     'log = information about what we did.
     */
    public function process_registrant($rfreg) {
        $rftran  = new regfox_transaction($rfreg->tranid); // Get the transaction for this registrant.
        $this->logthis('Found order '.$rftran->ordernumber.', for registrant '.$rfreg->firstname.' '.$rfreg->lastname);
        if ($rfreg->studentid) {
            $stus = data::get_student_by_id($rfreg->studentid);
        } else {
            // We need the student ID.
            $stus = data::get_students_by_email($rfreg->email);
        }
		$stu = 0;
		$myuser = 0;
        if (count($stus) == 1) {
            // Found 1 student that matches, so we continue.
            $stu = array_pop($stus);
            if (!$rfreg->studentid) {
                $rfreg->studentid = $stu->id;
                $rfreg->save();
            }
        } else {
            if (count($stus)) {
                $msg = 'Found registrant '.$rfreg->firstname.' '.$rfreg->lastname.' ('.
                    $rfreg->email.') but multiple students match this email.';
                $this->logthis($msg);
                if (!$this->interactive) {
                    utils::send_notification_email('Student Match Error', "<p>$msg</p>");
                }
            } else {
				// We try to look up the student by pulling in a user with a matching email.
				// The we use the userid to pull in the student.
				$myuser = \core_user::get_user_by_email($rfreg->email);
				if ($myuser) {
					$stu = data::get_student_by_userid($myuser->id);
					if ($stu) {
						// We found the student to match the registrant, so record that fact.
						if (!$rfreg->studentid) {
							$rfreg->studentid = $stu->id;
							$rfreg->save();
						}
					}
				}
				if (!$rfreg->studentid) {
					// Still no match. Let's see how to handle this.
					if ($this->settings->unmatchedregistrant == 'autoadd') {
						// We can just automatically add the user (if necessary) and student.
						if ($myuser) {
							$userid = $myuser->id;
						} else {
							$password = utils::generate_passphrase();
							$urecs = [ (object) [
								username => $rfreg->preferredfirstname . "." . $rfreg->lastname,
								auth => 'manual',
								password => $password,
								firstname => $rfreg->preferredfirstname,
								lastname => $rfreg->lastname,
								email => $rfreg->email,
								maildisplay => 0, // Hidden.
								city => $rfreg->city . ", " . $rfreg->stateprovince,
								country => $rfreg->country,
								idnumber => '',
								address => $rfreg->address,
								mailformat => 1, // Html.
							] ];
							$users = \core_user::create_users($urecs);
							$userid = null;
							foreach ($users as $user) {
								$userid = $user.id;
								$this->logthis('Added '+$user->username+", id="+ $user>id);
							}
						}
						// Add a student record.
						$rec = (object) [
							id => 0,
							legallastname => $rfreg->lastname,
							legalfirstname => $rfreg->firstname,
							legalmiddlename => '',
							preferredfirstname => $rfreg->preferredfirstname,
							programcode => '',
							acceptancedate => null,
							statuscode => 'ACT',
							exitdate => null,
							idnumber => '',
							mdluserid => $userid,
							address => $rfreg->address,
							address2 => $rfreg->address2,
							city => $rfreg->city,
							stateprovince => $rfreg->stateprovince,
							zip => $rfreg->zip,
							country => $rfreg->country,
							birthdate => null,
							birthplace => '',
							ssn => '',
							citizenship => '',
							alienregnumber => '',
							visatype => '',
							isveteran => 0,
							isgraduated => 0,
							ethniccode => '',
							donotemail => 0,
							scholarshipeligible => '',
							regfoxemails => $rfreg->email,
						];
						$stu = \local_gcs\data::insert_students($rec);
						$this->logthis('Added new student, id=' . $stu->id);
						$rfreg->studentid = $stu->id;
						$rfreg->save();
					} else {
						// Requires manual intervention, so notify someone.
						$msg = 'Found registrant '.$rfreg->firstname.' '.$rfreg->lastname.' ('.
							$rfreg->email.') but no students match this email.';
						$this->logthis($msg);
						if (!$this->interactive) {
							utils::send_notification_email('Student Match Error', "<p>$msg</p>");
						}
					}
				}
            }
        }

        if ($rfreg->studentid) { // Can only process if we have the student id.
            $stu = data::get_students($rfreg->studentid);
            $this->logthis('Found student id = '.$rfreg->studentid.' '.$stu->legalfirstname.' '.$stu->legallastname);
            $credittypes = data::get_codes('cr_type');
			// Find the default in case needed below
			$dftcredittypecode = '';
			foreach ($credittypes as $crt) {
				if ($rfclass->extrainfo == '*dft') {
					$dftcredittypecode = $crt->code;
					break;
				}
			}

			$order = false;
            if (count($rfreg->products) == 0) {
                // Get the unprocessed class registrations for this registrant.
                $rfreg->products = data::get_regfox_products($rfreg->id);
            }
            if (count($rfreg->classes) == 0) {
                // Get the unprocessed class registrations for this registrant.
                $rfreg->classes = data::get_regfox_classes_unprocessed($rfreg->id);
            }
			
			foreach ($rfreg->products as $rfprod) {
				if (!$rfprod->processedtime) { // Only process product if not already processed.
					// If we don't have an order see if one exists already for this transaction.
					if (!$order) {
						$orders = data::get_order_by_tranid($rftran->id);
						if ($orders) {
							foreach ($orders as $or) {
								$order = $or;
							}
						}
						// If we still don't have an order, create one.
						if (!$order) {
							$order = new order();
							$order->studentid = $rfreg->studentid;
							$order->orderdate = $rftran->transactiontime;
							$order->paymentmethod = $rftran->paymethod;
							$order->ordertotal = $rftran->total;
							$order->description = $rftran->formname;
							$order->comments = '';
							$order->tranid = $rftran->transactionid;
							$order->save();
						}
					}
				
					$orderitem = new orderitem();
					$orderitem->orderid = $order->id;
					$orderitem->productcode = $rfprod->productcode;
					$orderitem->unitprice = $rfprod->unitprice;
					$orderitem->qty = $rfprod->qty;
					$orderitem->qtyprice = $rfprod->qtyprice;
					$orderitem->comments = '';
					$orderitem->save();
					$rfprod = new regfox_product($rfprod);
					$rfprod->itemid = $orderitem->id;
					$rfprod->processedtime = time();
					$rfprod->save();
				}
			}

            foreach ($rfreg->classes as $rfclass) {
                // First fix the credittype code to use the code not the description.
                foreach ($credittypes as $crt) {
                    if ($rfclass->credittypecode == $crt->description) {
                        $rfclass->credittypecode = $crt->code;
                        break;
                    }
                }
				// use the default code if not found
				if ($rfclass->credittypecode == '') {
					$rfclass->credittypecode = $dftcredittypecode;
				}
				
                // Pull the year and term from the order number and lookup or create the class.
				$orderpart = explode("-",$rftran->ordernumber);
				if (!preg_match('/^GCS[0-9][0-9][0-9][0-9][0-9]$/',$orderpart[0])) {
					// Order number not in GCSyyyyn format, cannot identify term for the class.
					break;
				}
                $ty = intval(substr($rftran->ordernumber, 3, 4));
                $tc = intval(substr($rftran->ordernumber, 7, 1));
                $cls = new classrec($rfclass->coursecode, $ty, $tc);
                $msg  = 'Found class id = ' . $cls->id;
                $msg .= ', course code = ' . $cls->coursecode;
                $msg .= ', term = ' . $cls->termyear . $cls->termcode;
                if ($cls->id) {
                    // We found or created the class record so we can proceed with processing the registration.
                    $ctr = new classes_taken($stu->id, $ty, $tc, $cls->coursecode);
                    if (!$ctr->id) {
                        // Need to create classes taken record. to complete registration.
                        $ctr->termyear = $ty;
                        $ctr->termcode = $tc;
                        $ctr->coursecode = $cls->coursecode;
                        $ctr->studentid = $stu->id;
                        $ctr->idnumber = $stu->idnumber;
                        $ctr->registrationdate = $rftran->transactiontime;
                        $ctr->credittypecode = $rfclass->credittypecode;
                        $ctr->studentpaid = $rfclass->paid;
                        $ctr->orderitemid = $orderitem->id;// fill in from new order item above

                        // Original tuition (does not change with a refund).
                        $ctr->tuitionpaid = $rfclass->paid; // Init w/what student paid.
                        if ($ctr->credittypecode != 'AUD') {
                            // Lookup per unit cost.
                            $coderec = data::get_code_by_code('configvalues', 'perunitcost');
                            $perunitcost = 260;//floatval($coderec->extrainfo);
                            $ctr->tuitionpaid = $perunitcost * $cls->coursehours; // Get from codeset configvalues rec.
                        }
                        // Tuition paid initially (will be reduced when a refund/partial refund is issued).
                        $ctr->classtuition = $ctr->tuitionpaid;
                        $ctr->fee = $cls->extrafee;
                        $ctr->regfoxcode = $rfreg->scholarshipcode;
                        $schs = data::get_sch_given_logical($rfreg->studentid, $ty);
                        $schcat = '';
                        // Calculate what student should have paid based on approved scholarship.
                        $calcschstupaid = $ctr->tuitionpaid;
                        if (count($schs)) {
                            $sch = array_pop($schs);
                            if ($sch->decision == 'APPROVED') {
                                $ctr->scholarshippedamount = $sch->perunitamount * $cls->coursehours;
                                $ctr->scholarshipid = $sch->id;
                                $schcat = $sch->category;
                                // Calculate the schnolarship amount.
                                $calcschstupaid = ($ctr->tuitionpaid - $ctr->scholarshippedamount);
                            }
                        }
                        $ctr->ordertotal = $ctr->studentpaid + $ctr->scholarshippedamount + $ctr->fee;
						$rfprod = false;
						foreach ($rfreg->products as $p) {
							if ($p->productcode == $ctr->coursecode) {
								$rfprod = $p;
								break;
							}
						}
						if ($rfprod) {
							$i = gettype($rfprod->itemid);
							$itemid = intval($rfprod->itemid);
							//$orderitem = new orderitem($itemid);
							$ctr->linenumber = $rfprod->itemid;
							$ctr->ordernumber = $orderitem->orderid;
							$this->logthis("Created classes taken record:\n".print_r($ctr, true));
							$msg = $this->ap->reminder($ctr);
							$this->logthis($msg);
		// /*
		$f = fopen("/home/gcswww/test.gcs.edu/local/gcs/debug-regfox.log", "w");
		fwrite($f, "-----------------------------------\n");
		fwrite($f, "Order:\n".print_r($order,true)."\n");
		fwrite($f, "OrderItem:\n".print_r($orderitem,true)."\n");
		fwrite($f, "RFpeos:\n".print_r($rfprod,true)."\n");
		fwrite($f, "CTR:\n".print_r($ctr,true)."\n");
		fwrite($f, "-----------------------------------\n");
		fclose($f);
		// */
							$ctr->save();
							if ($stu->mdluserid) {
								enrollment::enroll_user($stu->mdluserid, $ctr->coursecode);
							}
							if ($calcschstupaid != $ctr->studentpaid || ($schcat != '' && $ctr->regfoxcode != '' && strtoupper($schcat) != strtoupper($ctr->regfoxcode))) {
								// Student didn't pay expected amount or they used a different regfox code than their scholarship?
								$msg =
									'=================================================='.PHP_EOL.
									'======= CHECK TUITION PAID AND REGFOX CODE ======='.PHP_EOL.
									'=================================================='.PHP_EOL.
									'Student: '.$stu->legalfirstname.' '.$stu->legallastname.PHP_EOL.
									'Actual amount paid: ' . number_format($ctr->studentpaid, 2) .PHP_EOL.
									'Full class tuition: ' . number_format($ctr->tuitionpaid, 2) .PHP_EOL;
								if ($ctr->regfoxcode) {
									$msg .= 'RegFox code: ' . $ctr->regfoxcode.PHP_EOL;
								}
								$msg .= number_format($ty, 0, '.', '').' Scholarship: ';
								if ($schcat != '') {
									$msg .= $schcat . ' per unit amount ' . number_format($sch->perunitamount, 2).PHP_EOL.
										'Expected scholarship amount: '.number_format($ctr->scholarshippedamount, 2).PHP_EOL;
								} else {
									$msg .= '(none)'.PHP_EOL;
								}
								$msg .= 'Expected amount paid: '.number_format($calcschstupaid, 2);
								$this->logthis($msg);
								utils::send_notification_email('Check Tuition Paid', nl2br($msg));
							}
						}
                    }
                    if ($ctr->id) {
                        // Then we mark the registration as processed.
                        $rfclass = new regfox_class($rfclass);
                        $now = time();
                        $rfclass->processedtime = $now;
                        $rfclass->save();

                        // Check to make sure the regfox discount code exists, otherwise add it.
                        if (strlen($ctr->regfoxcode) > 0 && !data::get_code_by_code('scholarship_accounting', $ctr->regfoxcode)) {
                            data::insert_code((object)[
                                'id' => 0,
                                'codeset' => 'scholarship_accounting',
                                'code' => $ctr->regfoxcode,
                                'description' => '',
                            ]);
                        }
                    }
                }
            }
        }

		// If there are no unprocessed products or classes, then we're done with this registrant.
        $rfclasses = data::get_regfox_classes_unprocessed($rfreg->id);
        $rfproducts = data::get_regfox_products_unprocessed($rfreg->id);
        if ((!count($rfclasses)) && (!count($rfproducts))) {
            $allprocessed = true;
        } else {
            $allprocessed = false;
        }
        if ($allprocessed) {
            $now = time();
            $rfreg->processedtime = $now;
            $rfreg->save();
            $rftran->processedtime = $now;
            $rftran->save();

            $order = array_pop(data::get_order_by_tranid($rftran->transactionid));
            if ($order) {
                $stu = array_pop(data::get_student_by_id($order->studentid));
                $orderitems = data::get_orderitems($order->id);
                $msg =
                    '=================================================='.PHP_EOL.
                    '========== RegFox Order Placed for Fees =========='.PHP_EOL.
                    '=================================================='.PHP_EOL.
                    'Student: '.$stu->legalfirstname.' '.$stu->legallastname.PHP_EOL.
                    'Order description: ' . $order->description .PHP_EOL.PHP_EOL.
                    'Order comments: ' . $order->comments .PHP_EOL.PHP_EOL.
                    'Order items: ' .PHP_EOL;
                foreach ($orderitems as $orderitem) {
                    $code = data::get_code_by_code('productcode',$orderitem->productcode);
                    $msg .= $orderitem->productcode . ' - ' . $code->description .PHP_EOL;
                }
                $this->logthis($msg);
                utils::send_notification_email('GCS Product Order', nl2br($msg));
            }
        }
        $log = $this->logrecs;
        $this->logrecs = PHP_EOL;
        return [
            'processed' => $allprocessed,
            'registrant' => $rfreg,
            'log' => $log,
        ];
    }

    /**
     * Alert unprocessed registrants.
     *
     * @param none
     * @return none
     */
    public function alert_unprocessed_registrants() {
		$rfregs = data::get_regfox_registrants_unprocessed();
		if (count($rfregs)) {
			utils::send_notification_email('Regfox Student Matching Required', 
				"<p>There are unprocessed registrants pending. Please go to RegFox Processing and match them.</p>");
		}
	}

    /**
     * Add a message to the log records.
     *
     * @param none
     */
    private function logthis($logrec) {
        $this->logrecs .= $logrec.PHP_EOL;
        if (!$this->interactive) {
            mtrace($logrec);
        }
    }
}
