<?php

class ControllerCron extends BaseController {

	public function assesmentAttempts() {
		$endDate = time();
		$hasMore = true;
		$aData = array();
		date_default_timezone_set('UTC');
		$syncDate = $this->getLastRunDate('assesment_results');
		$params['startDate'] = (strtotime($syncDate) - 86400) * 1000;
		$params['cursor'] = '';
		while ($hasMore) {
			$hasMore = false;
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_URL,API_URL . 'assessmentAttempts?' . http_build_query($params));
			curl_setopt($ch, CURLOPT_HTTPHEADER,array('Authorization: Bearer ' . API_KEY));
			$result = json_decode(curl_exec($ch),true);
			curl_close($ch);
			if(isset($result['assessmentAttempts']) && !empty($result['assessmentAttempts'])) {
				$aData = array_merge($aData,$result['assessmentAttempts']);
				if(isset($result['pageInfo']) && $result['pageInfo']['hasMore'] == 1 && $result['pageInfo']['cursor'] != '') {
					$params['cursor'] = $result['pageInfo']['cursor'];
					$hasMore = true;
				}
			}
		}
		$this->updateLastRunDate('assesment_results',$endDate);
		$assesmentRows = [];
		$questionRows = [];
		$fields = array('assesment_id','attempt_id','first_name','last_name','email','course_id','course_title','page_title','assesment_type','passed','grade','status','time_elapsed','updated_at','created_at');
		$questionFields = array('attempt_id','question','answer','correct');
		foreach ($aData as $row) {
			$arr = array('"' . $row['assessment']['id'] . '"','"' . $row['id'] . '"','"' . $row['user']['firstName'] . '"','"' . $row['user']['lastName'] . '"','"' . $row['user']['email'] . '"','"' . $row['courseId'] . '"','"' . $row['course']['title'] . '"','"' . $row['assessment']['title'] . '"','"' . $row['assessment']['type'] . '"',($row['passed'] != '' ? $row['passed'] : 0),($row['grade'] != '' ? $row['grade'] : 0),'"' . $row['status'] . '"','"' . $row['timeElapsedInSeconds'] . '"','"' . date('Y-m-d H:i:s',strtotime($row['updatedAt'])) . '"','"' . date('Y-m-d H:i:s',strtotime($row['createdAt'])) . '"');
			$assesmentRows[] = ' (' . implode(',', $arr) . ')';
			foreach ($row['answers'] as $answer) {
				$oObj = 
				$arr = array(ORM::get_db()->quote($row['id']),ORM::get_db()->quote($answer['question']),ORM::get_db()->quote($answer['answer']),($answer['correct'] != '' ? $answer['correct'] : 0));
				$questionRows[] = ' (' . implode(',', $arr) . ')';
			}
		}
		if(!empty($assesmentRows))
			ORM::raw_execute('INSERT INTO assesment_results_overview(' . implode(',',$fields) . ') VALUES ' . implode(',', $assesmentRows) . ' ON DUPLICATE KEY UPDATE passed = VALUES(passed),grade = VALUES(grade),status = VALUES(status),time_elapsed = VALUES(time_elapsed),updated_at = VALUES(updated_at);');
		if(!empty($questionRows))
			ORM::raw_execute('INSERT INTO assesment_questions(' . implode(',',$questionFields) . ') VALUES ' . implode(',', $questionRows) . ' ON DUPLICATE KEY UPDATE answer = VALUES(answer),correct = VALUES(correct);');
		ORM::raw_execute('UPDATE assesment_results_overview co INNER JOIN customer_users cu ON co.email = cu.email SET co.customer_id = cu.customer_id WHERE co.customer_id = 0');
	}

	public function courses() {
		$oObj = ORM::for_table('thought_industries_sync')->where('type','courses')->where('date',date('Y-m-d'))->find_one();
		if($oObj && $oObj->cursor == '')
			return;
		$aValues = array();
		$aCustomValues = [];
		$aMetaValues = [];
		$aIds = [];
		$params['types'] = array('courses','learningPaths','courseGroups');
		$params['query'] = '(-tags:"Salesforce-Events")';
		$params['cursor'] = $oObj ? $oObj->cursor : '';
		$fields = array('id','title','slug','description','metaTitle','metaDescription','sku','status','source','priceInCents','url','asset','contentTypeLabel','courseStartDate','courseEndDate','createdAt','updatedAt','authorsAndInstructors');
		$aMetaFields = CHtml::listData(ORM::for_table('course_meta_fields')->select_many('id','slug')->where('ti_field',0)->find_array(),'slug','id');
		$dateFields = array('courseStartDate','courseEndDate','createdAt','updatedAt');
		$db = ORM::get_db();
		$date = $db->quote(date('Y-m-d H:i:s'));
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_URL,API_URL . 'content?' . http_build_query($params));
		curl_setopt($ch, CURLOPT_HTTPHEADER,array('Authorization: Bearer ' . API_KEY));
		$result = json_decode(curl_exec($ch),true);
		curl_close($ch);
		$newCursor = '';
		if(isset($result['contentItems']) && !empty($result['contentItems'])) {
			foreach ($result['contentItems'] as $course) {
				$arr = [];
				foreach ($fields as $field) {
					$val = $field != 'authorsAndInstructors' ? $course[$field] : (!empty($course['authorsAndInstructors']) ? $course['authorsAndInstructors'][0] : '');
					if(in_array($field, $dateFields))
						$val = ($val != null && $val != '' ? date('Y-m-d H:i:s',strtotime($val)) : '');
					$arr[] = $db->quote($val);
				}
				$aIds[] = $db->quote($course['id']);
				$publisher = '';
				if(isset($course['customFields']) && !empty($course['customFields'])) {
					$customFields = $course['customFields'];
					foreach ($customFields as $fieldTitle => $fieldValue) {
						if(is_array($fieldValue) && !empty($fieldValue))
							$fieldValue = $fieldValue[0];
						if($fieldValue == '')
							continue;
						$aCustomValues[] = '(' . implode(',', [$db->quote($course['id']),$db->quote($fieldTitle),$db->quote($fieldValue)]) . ')';
						$slug = strtolower(str_replace('-', '_', $fieldTitle));
						if(isset($aMetaFields[$slug]))
							$aMetaValues[] = '(' . implode(',', [$db->quote($course['id']),$aMetaFields[$slug],$db->quote($fieldValue),$date,1]) . ')';
						if($fieldTitle == 'publisher')
							$publisher = $fieldValue;
					}
				}
				$tags = [];
				if(isset($course['tags']) && !empty($course['tags'])) {
					$aTags = $course['tags'];
					foreach ($aTags as $aTag) {
						if($aTag['label'] == '' || in_array($aTag['label'], $tags))
							continue;
						$tags[] = $aTag['label'];
					}
				}
				$arr[] = $db->quote($publisher);
				$arr[] = $db->quote((!empty($tags) ? implode(',', $tags) : ''));
				$aValues[] = ' (' . implode(',', $arr) . ')';
			}
			if(isset($result['pageInfo']) && $result['pageInfo']['hasMore'] == 1 && $result['pageInfo']['cursor'] != '')
				$newCursor = $result['pageInfo']['cursor'];
		}
		if(!$oObj) {
			$oObj = ORM::for_table('thought_industries_sync')->create();
			$oObj->date = date('Y-m-d');
			$oObj->type = 'courses';
		}
		$oObj->cursor = $newCursor;
		$oObj->save();
		if(!empty($aIds))
			ORM::raw_execute('DELETE FROM course_custom_fields WHERE course_id IN (' . implode(',', $aIds) . ')');
		if(!empty($aCustomValues))
			ORM::raw_execute('INSERT INTO course_custom_fields (course_id,title,value) VALUES ' . implode(', ', $aCustomValues));
		if(!empty($aMetaValues))
			ORM::raw_execute('INSERT INTO course_meta_fields_values (course_id,meta_field,meta_value,created_at,created_by) VALUES ' . implode(', ', $aMetaValues) . ' ON DUPLICATE KEY UPDATE meta_value = VALUES(meta_value),updated_at = VALUES(created_at),updated_by = 1');
		if(empty($aValues))
			return;
		$cols = array('id','title','slug','description','meta_title','meta_description','sku','status','source','price','url','image','course_type','start_date','end_date','created_at','updated_at','display_author','publisher','tags');
		$aUpdate = [];
		foreach ($cols as $col) {
			if($col == 'id')	
				continue;
			$aUpdate[] = $col . ' = VALUES(' . $col . ')';
		}
		ORM::raw_execute('INSERT INTO courses(' . implode(',',$cols) . ') VALUES ' . implode(',', $aValues) . ' ON DUPLICATE KEY UPDATE ' . implode(',', $aUpdate) . ';');
	}

	public function awards() {
		$hasMore = true;
		$aData = array();
		date_default_timezone_set('UTC');
		$syncDate = $this->getLastRunDate('awards');
		$params['startDate'] = strtotime($syncDate) * 1000;
		$endDate = time();
		$params['cursor'] = '';
		while ($hasMore) {
			$hasMore = false;
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_URL,API_URL . 'events/award?' . http_build_query($params));
			curl_setopt($ch, CURLOPT_HTTPHEADER,array('Authorization: Bearer ' . API_KEY));
			$result = json_decode(curl_exec($ch),true);
			curl_close($ch);
			if(isset($result['events']) && !empty($result['events'])) {
				$aData = array_merge($aData,$result['events']);
				if(isset($result['pageInfo']) && $result['pageInfo']['hasMore'] == 1 && $result['pageInfo']['cursor'] != '') {
					$params['cursor'] = $result['pageInfo']['cursor'];
					$hasMore = true;
				}
			}
		}
		$this->updateLastRunDate('awards',$endDate);
		$eventRows = [];
		$fields = array('company_id','resource_title','resource_type','resource_sku','resource_id','amount','award_amount','award_type_label','award_when','user','timestamp');
		$db = ORM::get_db();
		foreach ($aData as $row) {
			$arr = [];
			foreach ($fields as $field) {
				$key = str_replace('_', '', lcfirst(ucwords($field, '_')));
				$val = '""';
				if(isset($row[$key]) && $row[$key] != '') {
					if($field == 'timestamp')
						$val = date('Y-m-d H:i:s',strtotime($row[$key]));
					$val = $db->quote($row[$key]);
				}
				$arr[] = $val;
			}
			$eventRows[] = ' (' . implode(',', $arr) . ')';
		}
		if(!empty($eventRows))
			ORM::raw_execute('INSERT INTO awards(' . implode(',',$fields) . ') VALUES ' . implode(',', $eventRows) . ';');
		ORM::raw_execute('UPDATE awards a INNER JOIN customer_users cu ON a.user = cu.email SET a.customer_id = cu.customer_id WHERE a.customer_id = 0');
	}

	public function getLastRunDate($report) {
		$oDate = ORM::for_table('reports_sync')->where('report',$report)->find_one();
		if(!$oDate) {
			$oDate = ORM::for_table('reports_sync')->create();
			$oDate->set(array('report' => $report,'last_sync' => date('Y-m-d 00:00:00',strtotime('-1 day'))));
			$oDate->save();
		}
		return $oDate->last_sync;
	}

	public function updateLastRunDate($report, $date) {
		$oDate = ORM::for_table('reports_sync')->where('report',$report)->find_one();
		$oDate->last_sync = date('Y-m-d H:i:s',$date);
		$oDate->save();
	}

	public function users() {
		$aUsers = ORM::for_table('customer_users')->where_null('passcode')->where_not_equal('user_id','')->find_many();
		$aRows = [];
		$fields = array('firstName' => 'first_name','lastName' => 'last_name','email' => 'email','ref4' => 'learner_id','ref7' => 'passcode');
		foreach ($aUsers as $aUser) {
			$passcode = substr(md5(uniqid(rand(), true)),0,6);
			$aUser->passcode = $passcode;
			$aUser->save();
			$row = [];
			foreach ($fields as $field => $col) {
				$row[] = $field != 'ref4' ? $aUser->{$col} : TRANSCRIPT_URL . substr(($aUser->learner_id != '' ? $aUser->learner_id : $aUser->user_id),-8,8);
			}
			$aRows[] = $row;
		}
		$filename = '/import/update_users.csv';
		$file = DIR_FILES . $filename;
		$fp = fopen($file, 'w');
		fputcsv($fp, array_keys($fields));
		foreach ($aRows as $row)
		    fputcsv($fp, $row);
		fclose($fp);
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_URL,API_URL . 'users/bulkImport');
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
		curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array('url' => HTTP_FILES . $filename)));
		$res = json_decode(curl_exec($ch),true);
		curl_close($ch);
	}

	public function salesforce() {
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_URL,API_URL . 'users/bulkImport');
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
		curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
		curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array('url' => HTTP_FILES . '/import/learners.csv','licenseIds' => ['c2dd3bbd-9522-4fcb-831d-f9c200fab2f3'])));
		$res = json_decode(curl_exec($ch),true);
		curl_close($ch);
	}

	public function updateSalesforceUsers() {
		$files = glob(DIR_FILES . '/import/learners/*.csv');
		foreach($files as $f) {
			if (($handle = fopen($f, "r")) === FALSE)
				return;
			$rows = [];
			$colIdx = [];
			$rowIdx = 1;
			$i = 0;
			$license = str_replace('.csv', '', basename($f));
			$aCourses = CHtml::listData(ORM::for_table('salesforce_learners')->table_alias('sl')
							->select_many_expr('sl.learner_sku',['skus' => 'GROUP_CONCAT(DISTINCT sc.course_sku)'])
							->inner_join('salesforce_learner_courses','sc.learner_slug = sl.learner_sku','sc')
							->inner_join('salesforce_sessions','s.sku = sc.course_sku','s')
							->where('sl.sublicense_id',$license)
							->where_not_null('s.session_id')
							->group_by('sl.learner_sku')
							->find_array(),'learner_sku','skus');
			$bTimeout = false;
			while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
				if($rowIdx++ == 1)
					continue;
				$custId = $data[3];
				if(!isset($aCourses[$custId]))
					continue;
				$ch = curl_init();
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLOPT_URL,API_URL . 'users');
				curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
				curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
				curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['externalCustomerId' => $custId,'upsert' => true,'courseSkus' => explode(',', $aCourses[$custId])]));
				$res = json_decode(curl_exec($ch),true);
				curl_close($ch);
				if(isset($res['errors']) && !empty($res['errors'])) {
					$bTimeout = true;
					break;
				}
				if($i > 0 && $i++ % 19 == 0)
					sleep(2);
			}
			fclose($handle);
			if($bTimeout)
				break;
			rename($f, str_replace('/import/learners/', '/import/queued_learners/',$f));
		}
	}

	public function updateSalesforceCourseGroups() {
		$hasMore = true;
		$params['query'] = 'tags:"Salesforce-Events"';
		$params['cursor'] = '';
		$aRows = [];
		$aExams = [];
		while ($hasMore) {
			$hasMore = false;
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			$queryString = http_build_query($params);
			$queryString .= '&types[]=courseGroups';
			curl_setopt($ch, CURLOPT_URL,API_URL . 'content?' . $queryString);
			curl_setopt($ch, CURLOPT_HTTPHEADER,array('Authorization: Bearer ' . API_KEY));
			$result = json_decode(curl_exec($ch),true);
			curl_close($ch);
			if(isset($result['contentItems']) && !empty($result['contentItems'])) {
				foreach($result['contentItems'] as $content) {
					$aRows[] = 'UPDATE salesforce_course_groups SET course_id = "' . $content['id'] . '" WHERE title = "' . $content['title'] . '";'; 
				}
				if(isset($result['pageInfo']) && $result['pageInfo']['hasMore'] == 1 && $result['pageInfo']['cursor'] != '') {
					$params['cursor'] = $result['pageInfo']['cursor'];
					$hasMore = true;
				}
			}
		}
		if(!empty($aRows))
			ORM::raw_execute(implode(' ',$aRows));
	}

	public function updateSalesforceCourses() {
		$hasMore = true;
		$params['query'] = 'tags:"Salesforce-Events"';
		$params['cursor'] = '';
		$params['sort'] = 'title:asc';
		$aRows = [];
		$aExams = [];
		while ($hasMore) {
			$hasMore = false;
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			$queryString = http_build_query($params);
			$queryString .= '&types[]=courses';
			curl_setopt($ch, CURLOPT_URL,API_URL . 'content?' . $queryString);
			curl_setopt($ch, CURLOPT_HTTPHEADER,array('Authorization: Bearer ' . API_KEY));
			$result = json_decode(curl_exec($ch),true);
			curl_close($ch);
			if(isset($result['contentItems']) && !empty($result['contentItems'])) {
				foreach($result['contentItems'] as $content) {
					// $aRows[] = 'UPDATE salesforce_sessions SET session_id = "' . $content['id'] . '" WHERE title = "' . $content['title'] . '";'; 
					$aExams[] = 'UPDATE salesforce_exams SET session_id = "' . $content['id'] . '" WHERE title = "' . $content['title'] . '";'; 
				}
				if(isset($result['pageInfo']) && $result['pageInfo']['hasMore'] == 1 && $result['pageInfo']['cursor'] != '') {
					$params['cursor'] = $result['pageInfo']['cursor'];
					$hasMore = true;
				}
			}
		}
		if(!empty($aRows))
			ORM::raw_execute(implode(' ',$aRows));
		if(!empty($aExams))
			ORM::raw_execute(implode(' ',$aExams));
	}

	public function learnerFiles() {
		$aCourses = ORM::for_table('salesforce_learner_courses')->table_alias('l')->inner_join('salesforce_sessions','ss.sku = l.course_sku AND ss.session_id IS NOT NULL','ss')->select_many('l.course_sku','ss.session_id')->group_by('l.course_sku')->find_array();
		$cols = ['firstName','lastName','email','externalCustomerId'];
		$fields = ['first_name','last_name','email','learner_sku'];
		foreach($aCourses as $aCourse) {
			$aLearners = ORM::for_table('salesforce_learners')->table_alias('l')
							->select_many_expr('l.*')
							->inner_join('salesforce_learner_courses','sl.learner_slug = l.learner_sku','sl')
							->where('sl.course_sku',$aCourse['course_sku'])->find_array();
			$filename = $aCourse['session_id'] . '.csv';
			$file = DIR_FILES . "/import/learners/" . $filename;
			$fp = fopen($file, 'w');
			fputcsv($fp, $cols);
			foreach ($aLearners as $aLearner) {
				$fieldCols = [];
				foreach ($fields as $field)
					$fieldCols[] = $aLearner[$field];
			    fputcsv($fp, $fieldCols);
			}
			fclose($fp);
		}
	}

	public function learnerImport() {
		$files = glob(DIR_FILES . '/import/learners/*.csv');
		foreach($files as $i => $f) {
			if($i == 100)
				break;
			$courseId = str_replace('.csv', '', basename($f));
			$url = str_replace(DIR_FILES . '/import/learners/', 'https://api.iti.com/assets/files/import/learners/', $f);
			$params = array('url' => $url,'courseIds' => [$courseId]);
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_URL,API_URL . 'users/bulkImport');
			curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
			curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
			$res = json_decode(curl_exec($ch),true);
			if(isset($res['errors']) && !empty($res['errors']))
				break;
			curl_close($ch);
			rename($f, str_replace('/import/learners/', '/import/queued_learners/',$f));
		}
	}

	public function sessionFiles() {
		$aSessions = ORM::for_table('salesforce_sessions')->table_alias('sc')
					->select_many_expr(['course_id' => 'cg.session_id'],'sc.title','sc.start_date','sc.end_date','sc.sku')
					->inner_join('salesforce_sessions','cg.group = sc.group AND cg.is_sample = 1','cg')
					->where_null('sc.session_id')
					->where_not_null('cg.session_id')
					->where('sc.is_sample',0)
					->group_by('sc.title')->find_array();
		$fileIndex = 1;
		foreach ($aSessions as $i => $aSession) {
			if($i == 0 || $i % 500 == 0) {
				if($i > 0)
					fclose($fp);
				$filename = 'sessions_' . $fileIndex++ . '.csv';
				$file = DIR_FILES . "/import/sessions/" . $filename;
				$fp = fopen($file, 'w');
				fputcsv($fp, ['courseIdToClone','courseIdToUpdate','sessionName','sessionStatus','sessionSku','seatsLimit','assignTo','priceInCents','customField.name.1','customField.value.1','customField.name.2','customField.value.2','enableWaitlisting','accessStartDate','accessEndDate','enrollmentStartDate','enrollmentEndDate','meeting.idToUpdate.1','meeting.idToDelete.1','meeting.title.1','meeting.instructor.1','meeting.locationId.1','meeting.attendeeInfo.1','meeting.startDate.1','meeting.endDate.1','tag.1','tag.2']);
			}
			$startDate = date('Y-m-d',strtotime($aSession['start_date'])) . 'T16:00:00.000Z';
			$endDate = date('Y-m-d',strtotime($aSession['end_date'])) . 'T23:00:00.000Z';
			$title = $aSession['title'];
			$fieldCols = [$aSession['course_id'],'',$title,'Draft',$aSession['sku'],'','','','','','','','',$startDate,$endDate,$startDate,$endDate,'','',$title,'','','',$startDate,$endDate,'Client-Site Events','Salesforce-Events'];
		    fputcsv($fp, $fieldCols);
		}
		fclose($fp);
	}

	public function sessionImport() {
		$files = glob(DIR_FILES . '/import/sessions/*.csv');
		foreach($files as $f) {
			$url = str_replace(DIR_FILES . '/import/sessions/', 'https://api.iti.com/assets/files/import/sessions/', $f);
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_URL,API_URL . 'content/session/inPersonEvent/bulk');
			curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
			curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['bulkImportAssetPath' => $url]));
			$res = json_decode(curl_exec($ch),true);
			curl_close($ch);
			unlink($f);
		}
	}

	public function examFiles() {
		$aExams = ORM::for_table('salesforce_exams')->table_alias('sc')
					->select_many_expr(['course_id' => 'cg.session_id'],'sc.title','sc.date')
					->inner_join('salesforce_sessions','cg.group = sc.group AND cg.is_sample = 1','cg')
					->where_null('sc.session_id')
					->where_not_null('cg.session_id')->group_by('sc.title')->find_array();
		$fileIndex = 1;
		foreach ($aExams as $i => $aExam) {
			if($i == 0 || $i % 500 == 0) {
				if($i > 0)
					fclose($fp);
				$filename = 'exams_' . $fileIndex++ . '.csv';
				$file = DIR_FILES . "/import/exams/" . $filename;
				$fp = fopen($file, 'w');
				fputcsv($fp, ['courseIdToClone','courseIdToUpdate','sessionName','sessionStatus','sessionSku','seatsLimit','assignTo','priceInCents','customField.name.1','customField.value.1','customField.name.2','customField.value.2','enableWaitlisting','accessStartDate','accessEndDate','enrollmentStartDate','enrollmentEndDate','meeting.idToUpdate.1','meeting.idToDelete.1','meeting.title.1','meeting.instructor.1','meeting.locationId.1','meeting.attendeeInfo.1','meeting.startDate.1','meeting.endDate.1','tag.1','tag.2']);
			}
			$startDate = $aExam['date'] . 'T16:00:00.000Z';
			$endDate = $aExam['date'] . 'T23:00:00.000Z';
			$title = $aExam['title'];
			$fieldCols = [$aExam['course_id'],'',$title,'Draft','','','','','','','','','',$startDate,$endDate,$startDate,$endDate,'','',$title,'','','',$startDate,$endDate,'Client-Site Events','Salesforce-Events'];
		    fputcsv($fp, $fieldCols);
		}
		fclose($fp);
	}

	public function examImport() {
		$files = glob(DIR_FILES . '/import/exams/*.csv');
		foreach($files as $f) {
			$url = str_replace(DIR_FILES . '/import/exams/', 'https://api.iti.com/assets/files/import/exams/', $f);
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_URL,API_URL . 'content/session/inPersonEvent/bulk');
			curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
			curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['bulkImportAssetPath' => $url]));
			$res = json_decode(curl_exec($ch),true);
			curl_close($ch);
			unlink($f);
		}
	}

	public function syncUserDetails() {
		$aData = array();
		$oObj = ORM::for_table('thought_industries_sync')->where('type','users')->where('date',date('Y-m-d'))->find_one();
		if($oObj && $oObj->cursor == '')
			return;
		$cursor = $oObj ? $oObj->cursor : '';
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_URL,API_URL . 'users' . ($cursor != '' ? '?cursor=' . $cursor : ''));
		curl_setopt($ch, CURLOPT_HTTPHEADER,array('Authorization: Bearer ' . API_KEY));
		$result = json_decode(curl_exec($ch),true);
		curl_close($ch);
		$newCursor = '';
		if(isset($result['users']) && !empty($result['users'])) {
			$aData = $result['users'];
			if(isset($result['pageInfo']) && $result['pageInfo']['hasMore'] == 1 && $result['pageInfo']['cursor'] != '') {
				$newCursor = $result['pageInfo']['cursor'];
			}
		}
		if(!$oObj) {
			$oObj = ORM::for_table('thought_industries_sync')->create();
			$oObj->date = date('Y-m-d');
			$oObj->type = 'users';
		}
		$oObj->cursor = $newCursor;
		$oObj->save();
		$userRows = [];
		foreach ($aData as $row) {
			$userRows[] = "UPDATE customer_users SET first_name = '" . $row['firstName'] . "', last_name = '" . $row['lastName'] . "', email = '" . $row['email'] . "', detail = '" . json_encode($row) . "',asset = '" . $row['asset'] . "', company = '" . $row['ref1'] . "',external_customer_id = '" . $row['externalCustomerId'] . "' WHERE user_id = '" . $row['id'] . "';";
		}
		if(!empty($userRows))
			ORM::raw_execute(implode(' ', $userRows));
	}

	public function convertExamFile() {
		if (($handle = fopen(DIR_FILES . "/import/uploaded_exams.csv", "r")) === FALSE)
			return;
		$rowIdx = 1;
		$i = 0;
		$fileIndex = 1;
		while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
			if($rowIdx++ == 1)
				continue;
			$ids = array_filter(explode(',', $data[1]));
			foreach ($ids as $id) {
				if($id == '')
					continue;
				$i++;
				if($i == 0 || $i % 500 == 0) {
					if($i > 0)
						fclose($fp);
					$filename = 'exams_' . $fileIndex++ . '.csv';
					$file = DIR_FILES . "/import/archive/" . $filename;
					$fp = fopen($file, 'w');
					fputcsv($fp, ['courseIdToClone','courseIdToUpdate','sessionName','sessionStatus']);
				}
				fputcsv($fp, ['',$id,$data[0],'Archived']);
			}
		}
		fclose($handle);
		fclose($fp);
	}

	public function examCertify() {
		$files = glob(DIR_FILES . '/import/exam_learners/*.csv');
		foreach($files as $f) {
			if (($handle = fopen($f, "r")) === FALSE)
				return;
			$courseId = str_replace('.csv', '', basename($f));
			$i = 0;
			while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
				if($i++ == 0)
					continue;
				$ch = curl_init();
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLOPT_URL,API_URL . 'users/' . $data[0] . '/certify');
				curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
				curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
				$aParams = ['id' => $data[0],'resourceType' => 'course','resourceId' => $courseId];
				if($data[1] != '')
					$aParams['issuedAt'] = date('Y-m-d',strtotime($data[1])) . 'T23:59:59.000Z';
				if($data[2] != '')
					$aParams['expirationDate'] = date('Y-m-d',strtotime($data[2])) . 'T23:59:59.000Z';
				curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($aParams));
				$res = json_decode(curl_exec($ch),true);
				curl_close($ch);
				if($i > 0 && $i % 20 == 0)
					sleep(2);
			}
			unlink($f);
		}
	}

	public function certificateUpload() {
		$aRows = ORM::for_table('issue_certificates')->table_alias('ic')->select_many_expr('ic.id',['learner_id' => 'IFNULL(cu.learner_id,cu.user_id)'],'ic.resource_id','ic.resource_type','ic.issue_date','ic.expiry_date')->inner_join('customer_users','cu.user_id = ic.learner_id','cu')->left_outer_join('sub_licenses_assignment','sl.user_id = cu.id','sl')->where_null('sl.user_id')->where_null('ic.response')->order_by_asc('ic.id')->limit(20)->find_array();
		$aIds = [];
		foreach($aRows as $i => $row) {
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_URL,API_URL . 'users/' . $row['learner_id'] . '/certify');
			curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
			curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
			$aParams = ['id' => $row['learner_id'],'resourceType' => $row['resource_type'],'resourceId' => $row['resource_id'],'sendEmail' => false];
			if($row['issue_date'] != '' && $row['issue_date'] != '0000-00-00')
				$aParams['issuedAt'] = $row['issue_date'] . 'T23:59:59.000Z';
			if($row['expiry_date'] != '' && $row['expiry_date'] != '0000-00-00')
				$aParams['expirationDate'] = $row['expiry_date'] . 'T23:59:59.000Z';
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($aParams));
			$res = json_decode(curl_exec($ch),true);
			curl_close($ch);
			if(isset($res['errors']) && !empty($res['errors']))
				ORM::raw_execute('UPDATE issue_certificates SET response = ? WHERE id = ?',[json_encode($res['errors']),$row['id']]);
			else
				$aIds[] = $row['id'];
		}
		if(!empty($aIds))
			ORM::raw_execute('DELETE FROM issue_certificates WHERE id IN (' . implode(',', $aIds) . ')');
	}

	public function syncClients() {
		$aClients = array();
		$params['cursor'] = '';
		$hasMore = true;
		while ($hasMore) {
			$hasMore = false;
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_URL,API_URL . 'clients?' . http_build_query($params));
			curl_setopt($ch, CURLOPT_HTTPHEADER,array('Authorization: Bearer ' . API_KEY));
			$result = json_decode(curl_exec($ch),true);
			curl_close($ch);
			if(isset($result['clients']) && !empty($result['clients'])) {
				$aClients = array_merge($aClients,$result['clients']);
				if(isset($result['pageInfo']) && $result['pageInfo']['hasMore'] == 1 && $result['pageInfo']['cursor'] != '') {
					$params['cursor'] = $result['pageInfo']['cursor'];
					$hasMore = true;
				}
			}
		}
		$sql = 'INSERT INTO customers (name,panorama_name,email,customer_id,created_at,created_by) VALUES ';
		$rows = [];
		foreach ($aClients as $client) {
			$rows[] = '("' . $client['name'] . '","' . $client['name'] . '","","' . $client['id'] . '","' . date('Y-m-d H:i:s') . '",1)'; 
		}
		if(!empty($rows)) {
			$sql .= implode(', ', $rows) . ' ON DUPLICATE KEY UPDATE name = VALUES(name),panorama_name = VALUES(panorama_name),customer_id = VALUES(customer_id),updated_at = VALUES(created_at),updated_by = VALUES(updated_by)';
			ORM::raw_execute($sql);
		}
	}

	public function syncClientCourses() {
		$aClients = ORM::for_table('customers')->select_many('id','customer_id')->where_not_null('customer_id')->where('is_deleted',0)->find_array();
		$rows = [];
		$clientIds = [];
		$db = ORM::get_db();
		foreach ($aClients as $client) {
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_URL,API_URL . 'clients/' . $client['customer_id']);
			curl_setopt($ch, CURLOPT_HTTPHEADER,array('Authorization: Bearer ' . API_KEY));
			$result = json_decode(curl_exec($ch),true);
			curl_close($ch);
			$clientIds[] = $db->quote($client['customer_id']);
			if(isset($result['courseTags']) && !empty($result['courseTags'])) {
				foreach ($result['courseTags'] as $tag) {
					if($tag['label'] == '')
						continue;
					$rows[] = '(' . $db->quote($client['customer_id']) . ',' . $db->quote($tag['label']) . ')';
				}
			}
			if(!isset($result['learningPathIds']) && !isset($result['courseIds']))
				continue;
			$aIds = $result['learningPathIds'];
			$aIds = array_merge($aIds,$result['courseIds']);
			ORM::raw_execute('UPDATE courses SET customer_id = ? WHERE id IN ("' . implode('","', $aIds) . '")',[$client['id']]);
		}
		ORM::raw_execute('DELETE FROM customer_course_tags WHERE customer_id IN (' . implode(',', $clientIds) . ')');
		if(!empty($rows))
			ORM::raw_execute('INSERT INTO customer_course_tags (customer_id,tag) VALUES ' . implode(', ', $rows));
	}

	public function syncClientLicenses() {
		$aClients = ORM::for_table('customers')->select_many('id','customer_id')->where_not_null('customer_id')->where('is_deleted',0)->find_array();
		$rows = [];
		$clientIds = [];
		$db = ORM::get_db();
		foreach ($aClients as $client) {
			$hasMore = true;
			$params['cursor'] = '';
			$clientIds[] = $db->quote($client['customer_id']);
			while ($hasMore) {
				$hasMore = false;
				$ch = curl_init();
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				curl_setopt($ch, CURLOPT_URL,API_URL . 'clients/' . $client['customer_id'] . '/licenses?' . http_build_query($params));
				curl_setopt($ch, CURLOPT_HTTPHEADER,array('Authorization: Bearer ' . API_KEY));
				$result = json_decode(curl_exec($ch),true);
				curl_close($ch);
				if(isset($result['licenses']) && !empty($result['licenses'])) {
					foreach ($result['licenses'] as $license) {
						if($license['id'] == '')
							continue;
						$rows[] = '(' . $db->quote($client['customer_id']) . ',' . implode(',', [$db->quote($license['id']),$db->quote($license['name']),$db->quote($license['sku'])]) . ')';
					}
					if(isset($result['pageInfo']) && $result['pageInfo']['hasMore'] == 1 && $result['pageInfo']['cursor'] != '') {
						$params['cursor'] = $result['pageInfo']['cursor'];
						$hasMore = true;
					}
				}
			}
		}
		ORM::raw_execute('DELETE FROM customer_licenses WHERE customer_id IN (' . implode(',', $clientIds) . ')');
		if(!empty($rows))
			ORM::raw_execute('INSERT INTO customer_licenses (customer_id,license_id,name,sku) VALUES ' . implode(', ', $rows) . ' ON DUPLICATE KEY UPDATE name = VALUES(name), sku = VALUES(sku);');
	}

	public function learnerExamFiles() {
		$aExams = ORM::for_table('salesforce_exams')->table_alias('l')->select('l.session_id')->group_by('l.session_id')->where_not_null('l.session_id')->find_array();
		$cols = ['firstName','lastName','email','externalCustomerId','status','completionDate'];
		$fields = ['first_name','last_name','email','learner_id'];
		foreach($aExams as $aExam) {
			$aLearners = ORM::for_table('salesforce_exams')->table_alias('sl')
							->select_many_expr('l.*','sl.learner_id','sl.exam_status','sl.expiration_date','sl.date')
							->left_outer_join('salesforce_learners','sl.learner_id = l.learner_sku','l')
							->where('sl.session_id',$aExam['session_id'])->find_array();
			$filename = $aExam['session_id'] . '.csv';
			$file = DIR_FILES . "/import/exam_learners/" . $filename;
			$fp = fopen($file, 'w');
			fputcsv($fp, $cols);
			foreach ($aLearners as $aLearner) {
				$fieldCols = [];
				foreach ($fields as $field)
					$fieldCols[] = $aLearner[$field];
				$fieldCols[] = $aLearner['exam_status'] == 'Pass' ? 'completed' : 'not-completed';
				$fieldCols[] = $aLearner['expiration_date'] != '' && $aLearner['expiration_date'] != '0000-00-00' ? $aLearner['expiration_date'] : $aLearner['date'];
			    fputcsv($fp, $fieldCols);
			}
			fclose($fp);
		}
	}

	public function learnerExamsImport() {
		$files = glob(DIR_FILES . '/import/exam_learners/*.csv');
		foreach($files as $i => $f) {
			if($i == 20)
				break;
			$courseId = str_replace('.csv', '', basename($f));
			$url = str_replace(DIR_FILES . '/import/exam_learners/', 'https://api.iti.com/assets/files/import/exam_learners_queued/', $f);
			$params = array('url' => $url,'courseIds' => [$courseId]);
			$ch = curl_init();
			curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
			curl_setopt($ch, CURLOPT_URL,API_URL . 'users/bulkImport');
			curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
			curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
			curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
			$res = json_decode(curl_exec($ch),true);
			curl_close($ch);
			if(isset($res['errors']) && !empty($res['errors']))
				break;
			rename($f, str_replace('/import/exam_learners/', '/import/exam_learners_queued/',$f));
		}
	}

	public function bulkLicenseAssignment() {
       	$aUsers = ORM::for_table('customer_users')->table_alias('cu')->select_many_expr('cu.email','cu.external_customer_id',['user_identifier' => 'IFNULL(cu.learner_id,cu.user_id)'],'l.*')->inner_join('sub_licenses_assignment','l.user_id = cu.id','l')->group_by('cu.id')->order_by_asc('l.id')->limit(10)->find_array();
        foreach ($aUsers as $aUser) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_URL,API_URL . 'users/' . $aUser['user_identifier']);
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
            $licenseIds = explode(',', $aUser['sublicenses']);
            $apiParams = ['email' => $aUser['email']];
            if($aUser['external_customer_id'] != '')
            	$apiParams['externalCustomerId'] = $aUser['external_customer_id'];
            if(!empty($licenseIds))
            	$apiParams['studentLicenseIds'] = $licenseIds;
            if($aUser['replace_license_access'] == 1)
                $apiParams['replaceLicenseAccess'] = true;
            $completionParams = ['courseIds' => [],'learningPathIds' => []];
            $completionDates = $aUser['completion_dates'] != '' ? unserialize($aUser['completion_dates']) : [];
            if($aUser['courses'] != '') {
            	$apiParams['courseSlugs'] = explode(',', $aUser['courses']);
            	if($aUser['replace_course_access'] == 1)
            		$apiParams['replaceCourseAccess'] = true;
            	$courseIds = array_values(CHtml::listData(ORM::for_table('courses')->select('id')->where_in('slug',$apiParams['courseSlugs'])->find_array(),'id','id'));
            	foreach($courseIds as $courseId) {
            		if(isset($completionDates['course'][$courseId]) && $completionDates['course'][$courseId] != '')
            			$completionParams['courseIds'][$courseId] = $completionDates['course'][$courseId];
            		else if($aUser['complete_course'] == 1)
            			$completionParams['courseIds'][$courseId] = date('Y-m-d');
            	}
            }
            if($aUser['learning_paths'] != '') {
            	$apiParams['learningPathSlugs'] = explode(',', $aUser['learning_paths']);
            	if($aUser['replace_path_access'] == 1)
            		$apiParams['replaceLearningPathAccess'] = true;
            	$pathIds = array_values(CHtml::listData(ORM::for_table('courses')->select('id')->where_in('slug',$apiParams['learningPathSlugs'])->find_array(),'id','id'));
           		foreach($pathIds as $pathId) {
            		if(isset($completionDates['learning_path'][$pathId]) && $completionDates['learning_path'][$pathId] != '')
            			$completionParams['learningPathIds'][$pathId] = $completionDates['course'][$pathId];
            		else if($aUser['complete_course'] == 1)
            			$completionParams['learningPathIds'][$pathId] = date('Y-m-d');
            	}
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($apiParams));
            $res = json_decode(curl_exec($ch),true);
            curl_close($ch);
            if(!empty($completionParams['courseIds']) || !empty($completionParams['learningPathIds']))
            	$this->queueCourseCompletion($aUser['user_identifier'],$completionParams);
        }
        ORM::raw_execute('DELETE FROM sub_licenses_assignment WHERE id <= ?',[$aUser['id']]);
	}

    public function queueCourseCompletion($userId,$params) {
        foreach(['course','learningPath'] as $key) {
            foreach($params[$key . 'Ids'] as $resourceId => $completionDate) {
                $this->triggerCompletion($key,[$key . 'Id' => $resourceId,'userId' => $userId,'completionDate' => ($completionDate != '' ? $completionDate : date('Y-m-d'))]);
            }
        }
    }

    public function triggerCompletion($resourceType,$params) {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_URL,API_URL . $resourceType . 'ExternalActivity');
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($params));
        $res = json_decode(curl_exec($ch),true);
        curl_close($ch);
    }

    public function certificates() {
    	$aCustomers = ORM::for_table('customers')->select_many('id','last_webhook_run','fcc_webhook')->where_not_null('fcc_webhook')->find_array();
    	$time = date('Y-m-d H:i:s');
    	$aIds = [];
    	$certificateIds = [];
    	foreach($aCustomers as $customer) {
    		if($customer['fcc_webhook'] == '')
    			continue;
    		$res = [];
			$res['certificates'] = ORM::for_table('user_certificates')->table_alias('uc')
					->select_many_expr('cu.first_name','cu.last_name','cu.email','uc.certificate_id',['learning_path' => "IF(uc.resource_type = 'learningPath',uc.resource_title,'')"],['course_name' => "IF(uc.resource_type != 'learningPath',uc.resource_title,'')"],['content_type' => 'uc.resource_type'],'uc.issued_on',array('expiration_date' => 'IF(uc.expiration_date = "0000-00-00","",uc.expiration_date)'),'c.source','uc.pdf_asset',['course_sku' => 'cr.sku'],'cu.user_id')
					->inner_join('customer_users','cu.email = uc.user AND cu.customer_id = uc.customer_id','cu')
					->inner_join('customers','co.id = cu.customer_id AND co.is_deleted = 0','co')
					->left_outer_join('certificates_log','uc.certificate_id = c.certificate_id','c')
					->left_outer_join('courses','cr.id = uc.resource_id','cr')
					->where('co.id',$customer['id'])
					->where_raw('IFNULL(c.added_on,uc.issued_on) > ?',[($customer['last_webhook_run'] != '' ? $customer['last_webhook_run'] : date('Y-m-d 00:00:00',strtotime('-1 month')))])
					->where('uc.webhook_sync',0)
					->group_by('uc.certificate_id')
					->find_array();
			if(!empty($res['certificates'])) {
				$res['totalCount'] = count($res['certificates']);
			    $curl = curl_init($customer['fcc_webhook']);
			    curl_setopt($curl, CURLOPT_HTTPHEADER, array("Content-Type" => "application/json"));
		        curl_setopt($curl, CURLOPT_POST, TRUE);
		        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode(['data' => $res]));
			    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
			    $result = json_decode(curl_exec($curl),true);
			    curl_close($curl);
			    if(!isset($result['error']) || $result['error'] == '') {
					$aIds[] = $customer['id'];
					$certificateIds = array_merge($certificateIds,array_keys(CHtml::listData($res['certificates'],'certificate_id','certificate_id')));
					if(!empty($certificateIds))
    					ORM::raw_execute('UPDATE user_certificates SET webhook_sync = 1 WHERE certificate_id IN ("' . implode('","', $certificateIds) . '")');
			    }
			}
			else
				$aIds[] = $customer['id'];
    	}
    	if(!empty($aIds))
    		ORM::raw_execute('UPDATE customers SET last_webhook_run = ? WHERE id IN (' . implode(',', $aIds) . ')',[$time]);
    }

    public function resetCourseProgress() {
       	$aRows = ORM::for_table('reset_course_assignment')->table_alias('l')->select_many_expr(['user_identifier' => 'IFNULL(cu.learner_id,cu.user_id)'],'l.*')->inner_join('customer_users','l.user_id = cu.id','cu')->order_by_asc('l.id')->limit(10)->find_array();
        foreach ($aRows as $aRow) {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_URL,API_URL . 'users/' . $aRow['user_identifier'] . '/resetProgress');
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json','Authorization: Bearer ' . API_KEY));
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['courseId' => $aRow['course_id'],'revokeAccess' => false]));
            $res = json_decode(curl_exec($ch),true);
            curl_close($ch);
        }
        ORM::raw_execute('DELETE FROM reset_course_assignment WHERE id <= ?',[$aRow['id']]);
	}

	public function removeUserDuplicates() {
		$aUsers = CHtml::listData(ORM::for_table('customer_users')->select_many_expr('user_id',['min_id' => 'MIN(id)'],['rows' => 'COUNT(DISTINCT id)'])->group_by('user_id')->limit(1000)->having_raw('`rows` > 1')->find_array(),'user_id','min_id');
		ORM::raw_execute('DELETE FROM customer_users WHERE user_id IN ("' . implode('","', array_keys($aUsers)) . '") AND id NOT IN (' . implode(',', array_values($aUsers)) . ')');
	}

	public function meetings() {
		$oObj = ORM::for_table('thought_industries_sync')->where('type','meetings')->where('date',date('Y-m-d'))->find_one();
		if($oObj && $oObj->cursor == '')
			return;
		$aValues = array();
		$aIds = [];
		$params['cursor'] = $oObj ? $oObj->cursor : '';
		$fields = array('id','title','course_id','course_title','location_id','location_name','instructors','attendeeInfo','startDate','endDate');
		$dateFields = array('startDate','endDate');
		$db = ORM::get_db();
		$date = $db->quote(date('Y-m-d H:i:s'));
		$ch = curl_init();
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_URL,API_URL . 'meetings?' . http_build_query($params));
		curl_setopt($ch, CURLOPT_HTTPHEADER,array('Authorization: Bearer ' . API_KEY));
		$result = json_decode(curl_exec($ch),true);
		curl_close($ch);
		$newCursor = '';
		if(isset($result['meetings']) && !empty($result['meetings'])) {
			foreach ($result['meetings'] as $meeting) {
				$arr = [];
				foreach ($fields as $field) {
					if(strpos($field, 'course') !== false || strpos($field, 'location') !== false) {
						$key = explode('_', $field);
						$val = (isset($meeting[$key[0]][$key[1]]) ? $meeting[$key[0]][$key[1]] : null);
					}
					else if($field == 'instructors')
						$val = (!empty($meeting['instructors']) ? $meeting['instructors'][0] : null);
					else if($field == 'startDate' || $field == 'endDate')
						$val = ($meeting[$field] != null && $meeting[$field] != '' ? date('Y-m-d H:i:s',strtotime($meeting[$field])) : '');
					else
						$val = $meeting[$field];
					$arr[] = $db->quote($val);
				}
				$aIds[] = $db->quote($meeting['id']);
				$aValues[] = ' (' . implode(',', $arr) . ')';
			}
			if(isset($result['pageInfo']) && $result['pageInfo']['hasMore'] == 1 && $result['pageInfo']['cursor'] != '')
				$newCursor = $result['pageInfo']['cursor'];
		}
		if(!$oObj) {
			$oObj = ORM::for_table('thought_industries_sync')->create();
			$oObj->date = date('Y-m-d');
			$oObj->type = 'meetings';
		}
		$oObj->cursor = $newCursor;
		$oObj->save();
		if(empty($aValues))
			return;
		$cols = array('id','title','course_id','course_title','location_id','location_name','instructor','attendee_info','start_date','end_date');
		$aUpdate = [];
		foreach ($cols as $col) {
			if($col == 'id')	
				continue;
			$aUpdate[] = $col . ' = VALUES(' . $col . ')';
		}
		ORM::raw_execute('INSERT INTO meetings(' . implode(',',$cols) . ') VALUES ' . implode(',', $aValues) . ' ON DUPLICATE KEY UPDATE ' . implode(',', $aUpdate) . ';');
		ORM::raw_execute('UPDATE meetings m INNER JOIN courses c ON c.id = m.course_id SET m.customer_id = c.customer_id WHERE m.customer_id = 0');
	}
}