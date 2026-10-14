<?php
// File: local_gcs\classes\event\observer.php

namespace local_gcs\event;
defined('MOODLE_INTERNAL') || die();
require_once(__dir__.'/../data.php');

class observer {
    /**
     * Handle the user_merged_success event - Merge student in GCS tables
     *
     * @param \tool_mergeusers\event\user_merged_success $event The event object.
     * @return void
     */
    public static function on_user_merged_success(\tool_mergeusers\event\user_merged_success $event) {
 		$f = fopen("/home/gcswww/test.gcs.edu/local/gcs/classes/event/debug.log", "w");
        // Get event data
        $data = $event->get_data();
        $keepuserid = $data['other']['usersinvolved']['toid']; // Target user ID
        $dropuserid = $data['other']['usersinvolved']['fromid']; // Source user ID
		fwrite($f, "keepuserid: " . $keepuserid . ", dropuserid: " . $dropuserid . "\n");

        // Example action: Log the merge event to a custom table
        global $DB;

		try {
			// get keepstuid from keepuserid in the student record
			$recs = \local_gcs\data::get_student_by_userid($keepuserid);
			fwrite($f, "-----------------------------------\n");
			fwrite($f, print_r($recs, true));
 			if (count($recs) !== 1) {
				return false;
			}
			$sturec = array_pop($recs);
			$keepstuid = $sturec->id;
			fwrite($f, "-----------------------------------\n");
			fwrite($f, "keepstuid: " . $keepstuid . "\n");

			// get dropstuid from dropuserid in the student record
			$recs = \local_gcs\data::get_student_by_userid($dropuserid);
			fwrite($f, "-----------------------------------\n");
			fwrite($f, print_r($recs, true));
 			if (count($recs) !== 1) {
				return false;
			}
			$sturec = array_pop($recs);
 			$dropstuid = $sturec->id;
			fwrite($f, "-----------------------------------\n");
			fwrite($f, "dropstuid: " . $dropstuid . "\n");
			
			$sqlparams = ['keepstuid' => $keepstuid, 'dropstuid' => $dropstuid];
			
			// move local_gcs_classes_taken records
			$sql = 'update {local_gcs_classes_taken} set studentid=:keepstuid where studentid=:dropstuid';
			if (!$DB->execute($sql, $sqlparams)) {
				return false;
			}
			
			// move local_gcs_orders records
			$sql = 'update {local_gcs_orders} set studentid=:keepstuid where studentid=:dropstuid';
			if (!$DB->execute($sql, $sqlparams)) {
				return false;
			}
			
			// move local_gcs_program_completion records
			$sql = 'update {local_gcs_program_completion} set studentid=:keepstuid where studentid=:dropstuid';
			if (!$DB->execute($sql, $sqlparams)) {
				return false;
			}
			
			// move local_gcs_regfox_registrant records
			$sql = 'update {local_gcs_regfox_registrant} set studentid=:keepstuid where studentid=:dropstuid';
			if (!$DB->execute($sql, $sqlparams)) {
				return false;
			}
			
			// move local_gcs_sch_given records
			$sql = 'update {local_gcs_sch_given} set studentid=:keepstuid where studentid=:dropstuid';
			if (!$DB->execute($sql, $sqlparams)) {
				return false;
			}
			
			// finally, delete the dropped student record
			if (!$DB->delete_records_select('local_gcs_student', 'id=:id', ['id' => $dropstuid])) {
				return false;
			}
		} catch (dml_exception $e) {
			echo 'Update failed: ' . $e->getMessage();
		} finally {
			fclose($f);
		}

       return true;
    }
}