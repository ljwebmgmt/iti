<?php

class ControllerHooks extends BaseController {
	public function users() {
		$body = $this->request->getBody();
		$body = json_decode($body,true);
		$users = json_decode($body['attachment']['data'],true);
		$fields = array('user_id' => 'ID','first_name' => 'First Name','last_name' => 'Last Name','email' => 'Email','joined_at' => 'Join Date','role_type' => 'Role Type','customer_name' => 'Client Name','is_disabled' => 'Account Disabled? (Yes / No)');
		foreach (array_chunk($users, 1000) as $chunk) {
			$sql = 'INSERT INTO customer_users(user_id,first_name,last_name,email,joined_at,role_type,customer_name,is_disabled,learner_id,manager_id) VALUES';
			$rows = [];
			foreach ($chunk as $key => $user) {
				$row = [];
				foreach ($fields as $col => $field) {
					$val = isset($user[$field]) ? $user[$field] : '';
					if($col == 'is_disabled')
						$val = $val == 'Yes' ? 1 : 0;
					$row[] = $val != '' ? '"' . str_replace('"', '', $val) . '"' : '""';
				}
				$rows[] = ' (' . implode(',', $row) . ',"' . ($user['Role Type'] == 'Manager' ? '' : $user['ID']) . '","' . ($user['Role Type'] == 'Manager' ? $user['ID'] : '') . '")';
			}
			if(!empty($rows)) {
				$sql .= implode(',', $rows) . ' ON DUPLICATE KEY UPDATE first_name = VALUES(first_name), last_name = VALUES(last_name), email = VALUES(email), joined_at = VALUES(joined_at), role_type = VALUES(role_type), customer_name = IF(VALUES(customer_name) != "",VALUES(customer_name),customer_name), user_id = VALUES(user_id), learner_id = IF(VALUES(learner_id) != "", VALUES(learner_id),learner_id), manager_id = IF(VALUES(manager_id) != "", VALUES(manager_id),manager_id), is_disabled = VALUES(is_disabled);';
				ORM::raw_execute($sql);
				ORM::raw_execute('UPDATE customer_users cu INNER JOIN customers c ON c.panorama_name = cu.customer_name SET cu.customer_id = c.id');
			}
		}
	}

	public function contentActions() {
		$body = $this->request->getBody();
		$body = json_decode($body,true);
		$actions = json_decode($body['attachment']['data'],true);
		$fields = array('Email' => 'learner_email','Content Type' => 'content_type','Content Title' => 'content_title','Type' => 'type','Source' => 'source','License ID' => 'license_number','Timestamp Time' => 'action_at');
		$rows = [];
		$db = ORM::get_db();
		foreach ($actions as $key => $action) {
			$row = [];
			foreach ($fields as $field => $col)
				$row[] = $action[$field] != '' ? $db->quote($action[$field]) : '""';
			$rows[] = ' (' . implode(',', $row) . ')';
		}
		ORM::raw_execute('INSERT INTO content_actions_log(' . implode(',',array_values($fields)) . ') VALUES ' . implode(',', $rows) . ';');
		ORM::raw_execute('UPDATE content_actions_log co INNER JOIN customer_users cu ON co.learner_email = cu.email SET co.customer_id = cu.customer_id WHERE co.customer_id = 0');
	}

	public function certificateLog() {
		$names = $this->saveCSV();
		if(!in_array('certificates.csv', $names))
			return;
		$rowIdx = 1;
		if (($handle = fopen(DIR_FILES . "/hooks/certificates.csv", "r")) === FALSE)
			return;
		$fields = array('Last Name' => 'last_name','First Name' => 'first_name','Email' => 'email','ID' => 'certificate_id','Content Name (Learning Path)' => 'learning_path','Content Name (Course)' => 'course_name','Content Type' => 'content_type','Issued On' => 'issued_on','Expiration Date' => 'expiration_date','Source' => 'source');
		$rows = [];
		$colIdx = [];
		while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
			if($rowIdx++ == 1) {
				$num = count($data);
				for ($c = 0; $c < $num; $c++) {
					if(isset($fields[$data[$c]]))
						$colIdx[$fields[$data[$c]]] = $c;
				}
				continue;
			}
			$row = [];
			foreach ($colIdx as $field => $idx)
				$row[] = $data[$idx] != '' ? '"' . ($field != 'issued_on' && $field != 'expiration_date' ? str_replace('"',"'",$data[$idx]) : date('Y-m-d',strtotime($data[$idx]))) . '"' : '""';
			$rows[] = ' (' . implode(',', $row) . ',"' . date('Y-m-d H:i:s') . '")';
		}
		fclose($handle);
		ORM::raw_execute('INSERT INTO certificates_log(' . implode(',',array_keys($colIdx)) . ',added_on) VALUES ' . implode(',', $rows) . ' ON DUPLICATE KEY UPDATE learning_path = VALUES(learning_path),course_name = VALUES(course_name),content_type = VALUES(content_type),issued_on = VALUES(issued_on),expiration_date = VALUES(expiration_date),source = VALUES(source),added_on = VALUES(added_on);');
		ORM::raw_execute('UPDATE certificates_log co INNER JOIN customer_users cu ON co.email = cu.email SET co.customer_id = cu.customer_id,co.user_id = cu.user_id WHERE (co.customer_id = 0 OR cu.user_id IS NULL)');
		unlink(DIR_FILES . "/hooks/certificates.csv");
	}

	public function assessmentResult() {
		$names = $this->saveCSV();
		if(!in_array('assessment_attempts.csv', $names))
			return;
		$rowIdx = 1;
		if (($handle = fopen(DIR_FILES . "/hooks/assessment_attempts.csv", "r")) === FALSE)
			return;
		$fields = array('Last Name' => 'last_name','First Name' => 'first_name','Email' => 'email','Course Title' => 'course_title','Page Title' => 'page_title','Passed' => 'passed','Grade' => 'grade','Date' => 'date');
		$rows = [];
		$colIdx = [];
		while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
			if($rowIdx++ == 1) {
				$num = count($data);
				for ($c = 0; $c < $num; $c++) {
					if(isset($fields[$data[$c]]))
						$colIdx[$fields[$data[$c]]] = $c;
				}
				continue;
			}
			$row = [];
			foreach ($colIdx as $field => $idx) {
				$val = str_replace('"',"'",$data[$idx]);
				if($field == 'date')
					$val = date('Y-m-d',strtotime($data[$idx]));
				elseif($field == 'passed')
					$val = $val == 'Yes' ? 1 : 0;
				$row[] = $data[$idx] != '' ? '"' . $val . '"' : '""';
			}
			$rows[] = ' (' . implode(',', $row) . ')';
		}
		fclose($handle);
		ORM::raw_execute('INSERT INTO assesment_results_overview(' . implode(',',array_keys($colIdx)) . ') VALUES ' . implode(',', $rows) . ';');
		ORM::raw_execute('UPDATE assesment_results_overview co INNER JOIN customer_users cu ON co.email = cu.email SET co.customer_id = cu.customer_id WHERE co.customer_id = 0');
		unlink(DIR_FILES . "/hooks/assessment_attempts.csv");
		if(!in_array('questions.csv', $names))
			return;
		$rowIdx = 1;
		if (($handle = fopen(DIR_FILES . "/hooks/questions.csv", "r")) === FALSE)
			return;
		$fields = array('Last Name' => 'last_name','First Name' => 'first_name','Email' => 'email','Course Title' => 'course_title','Page Title' => 'page_title','Question' => 'question','Answer' => 'answer','Date' => 'date');
		$rows = [];
		$colIdx = [];
		while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
			if($rowIdx++ == 1) {
				$num = count($data);
				for ($c = 0; $c < $num; $c++) {
					if(isset($fields[$data[$c]]))
						$colIdx[$fields[$data[$c]]] = $c;
				}
				continue;
			}
			$row = [];
			foreach ($colIdx as $field => $idx)
				$row[] = $data[$idx] != '' ? '"' . ($field != 'date' ? str_replace('"',"'",$data[$idx]) : date('Y-m-d',strtotime($data[$idx]))) . '"' : '""';
			$rows[] = ' (' . implode(',', $row) . ')';
		}
		fclose($handle);
		ORM::raw_execute('INSERT INTO assesment_questions(' . implode(',',array_keys($colIdx)) . ') VALUES ' . implode(',', $rows) . ' ON DUPLICATE KEY UPDATE answer = VALUES(answer),correct = VALUES(correct);');
		ORM::raw_execute('UPDATE assesment_questions co INNER JOIN customer_users cu ON co.email = cu.email SET co.customer_id = cu.customer_id WHERE co.customer_id = 0');
		unlink(DIR_FILES . "/hooks/questions.csv");
	}

	public function contentUsage() {
		$names = $this->saveCSV();
		if(!in_array('content_usage_details.csv', $names))
			return;
		$rowIdx = 1;
		if (($handle = fopen(DIR_FILES . "/hooks/content_usage_details.csv", "r")) === FALSE)
			return;
		$fields = array('Title','Content Type','Panorama Name','Source','Author','License','Total Content Views','Total Content Completions');
		$date = date('Y-m-d H:i:s');
		$rows = [];
		$colIdx = [];
		$db = ORM::get_db();
		while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
			if($rowIdx++ == 1) {
				$num = count($data);
				for ($c = 0; $c < $num; $c++) {
					if(in_array($data[$c], $fields)) {
						$col = str_replace(' ', '_', strtolower($data[$c]));
						$colIdx[$col] = $c;
					}
				}
				continue;
			}
			$row = [];
			foreach ($colIdx as $field => $idx)
				$row[] = $data[$idx] != '' ? $db->quote($data[$idx]) : '""';
			$row[] = $db->quote($date);
			$rows[] = ' (' . implode(',', $row) . ')';
		}
		fclose($handle);
		ORM::raw_execute('INSERT INTO content_usage(' . implode(',',array_keys($colIdx)) . ',created_at) VALUES ' . implode(',', $rows) . ';');
		ORM::raw_execute('UPDATE content_usage c INNER JOIN customers cu ON c.panorama_name = cu.panorama_name SET c.customer_id = cu.id WHERE c.customer_id = 0');
		foreach ($names as $name)
			unlink(DIR_FILES . "/hooks/" . $name);
	}

	public function learnerContent() {
		$body = $this->request->getBody();
		$body = json_decode($body,true);
		$contents = json_decode($body['attachment']['data'],true);
		$fields = array('Last Name' => 'last_name','First Name' => 'first_name','Email' => 'email','Content Title' => 'title','% Complete' => 'percent_completed','View Time (hours)' => 'view_time','Views' => 'views','All License Names' => 'license_names');
		$rows = [];
		$db = ORM::get_db();
		foreach ($contents as $key => $content) {
			$row = [];
			foreach ($fields as $field => $col)
				$row[] = $content[$field] != '' ? $db->quote($content[$field]) : '""';
			$rows[] = ' (' . implode(',', $row) . ')';
		}
		ORM::raw_execute('TRUNCATE TABLE learner_content_progress');
		ORM::raw_execute('INSERT INTO learner_content_progress(' . implode(',',array_values($fields)) . ') VALUES ' . implode(',', $rows) . ';');
		ORM::raw_execute('UPDATE learner_content_progress c INNER JOIN customer_users cu ON c.email = cu.email SET c.customer_id = cu.customer_id WHERE c.customer_id = 0');
	}

	public function learnerLog() {
		$body = $this->request->getBody();
		$body = json_decode($body,true);
		$learners = json_decode($body['attachment']['data'],true);
		$rows = [];
		$fields = array('Last Name','First Name','Email','Last Active Date Time','License Name','Started Count','Completed Count','Total Views');
		$cols = [];
		$updateClause = [];
		$db = ORM::get_db();
		$i = 0;
		foreach ($learners as $key => $data) {
			$row = [];
			foreach ($fields as $field) {
				if($i == 0) {
					$col = str_replace(' ', '_', strtolower($field));
					$updateClause[] = $col . ' = VALUES(' . $col . ')';
					$cols[] = $col;
				}
				$row[] = $data[$field] != '' ? $db->quote(($field == 'Last Active Date Time' ? date('Y-m-d H:i:s',strtotime($data[$field])) : $data[$field])) : '""';
			}
			$rows[] = ' (' . implode(',', $row) . ')';
			$i++;
		}
		ORM::raw_execute('INSERT INTO learner_log(' . implode(',',$cols) . ') VALUES ' . implode(',', $rows) . ' ON DUPLICATE KEY UPDATE ' . implode(', ', $updateClause) . ';');
		ORM::raw_execute('UPDATE learner_log c INNER JOIN customer_users cu ON c.email = cu.email SET c.customer_id = cu.customer_id WHERE c.customer_id = 0');
	}

	public function learnerStatusLog() {
		$names = $this->saveCSV();
		if(!in_array('learner_usage_details.csv', $names))
			return;
		$rowIdx = 1;
		if (($handle = fopen(DIR_FILES . "/hooks/learner_usage_details.csv", "r")) === FALSE)
			return;
		$fields = array('Last Name','First Name','Email','Content Type','Title','Status','Client Name','Views','Last Active Date');
		$rows = [];
		$colIdx = [];
		$db = ORM::get_db();
		while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
			if($rowIdx++ == 1) {
				$num = count($data);
				for ($c = 0; $c < $num; $c++) {
					if(in_array($data[$c], $fields)) {
						$col = str_replace(' ', '_', strtolower($data[$c]));
						$colIdx[$col] = $c;
					}
				}
				continue;
			}
			$row = [];
			foreach ($colIdx as $field => $idx)
				$row[] = $data[$idx] != '' ? $db->quote(($field == 'last_active_date' ? date('Y-m-d',strtotime($data[$idx])) : $data[$idx])) : '""';
			$rows[] = ' (' . implode(',', $row) . ')';
		}
		fclose($handle);
		ORM::raw_execute('INSERT INTO learner_status_log(' . implode(',',array_keys($colIdx)) . ') VALUES ' . implode(',', $rows) . ';');
		ORM::raw_execute('UPDATE learner_status_log c INNER JOIN customer_users cu ON c.email = cu.email SET c.customer_id = cu.customer_id WHERE c.customer_id = 0');
		foreach ($names as $name)
			unlink(DIR_FILES . "/hooks/" . $name);
	}

	public function learningPathActionsLog() {
		$names = $this->saveCSV();
		if(!in_array('learning_path_actions.csv', $names))
			return;
		$rowIdx = 1;
		if (($handle = fopen(DIR_FILES . "/hooks/learning_path_actions.csv", "r")) === FALSE)
			return;
		$fields = array('Email','Learning Path','Milestone','License ID','Type','Source','Timestamp');
		$rows = [];
		$colIdx = [];
		$db = ORM::get_db();
		while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
			if($rowIdx++ == 1) {
				$num = count($data);
				for ($c = 0; $c < $num; $c++) {
					if(in_array($data[$c], $fields) || $data[$c] == 'Timetamp') {
						$col = str_replace(' ', '_', ($data[$c] != 'Timetamp' ? strtolower($data[$c]) : 'timestamp'));
						$colIdx[$col] = $c;
					}
				}
				continue;
			}
			$row = [];
			foreach ($colIdx as $field => $idx)
				$row[] = $data[$idx] != '' ? $db->quote(($field == 'timestamp' ? date('Y-m-d H:i:s',strtotime($data[$idx])) : $data[$idx])) : '""';
			$rows[] = ' (' . implode(',', $row) . ')';
		}
		fclose($handle);
		ORM::raw_execute('INSERT INTO learning_path_actions_log(' . implode(',',array_keys($colIdx)) . ') VALUES ' . implode(',', $rows) . ';');
		ORM::raw_execute('UPDATE learning_path_actions_log c INNER JOIN customer_users cu ON c.email = cu.email SET c.customer_id = cu.customer_id WHERE c.customer_id = 0');
		foreach ($names as $name)
			unlink(DIR_FILES . "/hooks/" . $name);
	}

	public function testimonialLog() {
		$names = $this->saveCSV();
		if(!in_array('testimonials.csv', $names))
			return;
		$rowIdx = 1;
		if (($handle = fopen(DIR_FILES . "/hooks/testimonials.csv", "r")) === FALSE)
			return;
		$fields = array('First Name','Last Name','Email','Content Group','Timestamp','Rating','Approved','Body');
		$rows = [];
		$colIdx = [];
		$db = ORM::get_db();
		while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
			if($rowIdx++ == 1) {
				$num = count($data);
				for ($c = 0; $c < $num; $c++) {
					if(in_array($data[$c], $fields)) {
						$col = str_replace(' ', '_', strtolower($data[$c]));
						$colIdx[$col] = $c;
					}
				}
				continue;
			}
			$row = [];
			foreach ($colIdx as $field => $idx)
				$row[] = $data[$idx] != '' ? $db->quote(($field == 'timestamp' ? date('Y-m-d H:i:s',strtotime($data[$idx])) : $data[$idx])) : '""';
			$rows[] = ' (' . implode(',', $row) . ')';
		}
		fclose($handle);
		ORM::raw_execute('INSERT INTO testimonial_log(' . implode(',',array_keys($colIdx)) . ') VALUES ' . implode(',', $rows) . ';');
		ORM::raw_execute('UPDATE testimonial_log c INNER JOIN customer_users cu ON c.email = cu.email SET c.customer_id = cu.customer_id WHERE c.customer_id = 0');
		foreach ($names as $name)
			unlink(DIR_FILES . "/hooks/" . $name);
	}

	public function certificates() {
		$body = $this->request->getBody();
		$body = json_decode($body,true);
		$certificates = json_decode($body['attachment']['data'],true);
		$sql = 'INSERT INTO user_certificates(certificate_id,pdf_asset,user,company_id,issued_on,resource_id,resource_title,resource_sku,resource_slug,expiration_date,resource_type) VALUES';
		$rows = [];
		$courseFields = array('certficate_id' => 'Certificate ID','pdf_asset' => 'PDF Asset Path','user' => 'Email','company_id' => 'Site ID','issued_on' => 'Issued On','resource_id' => 'Course ID','resource_title' => 'Course Name','resource_sku' => 'Course SKU','resource_slug' => 'Course Slug','expiration_date' => 'Expiration Date','resource_type' => 'Content Type');
		$learningPathFields = array('certficate_id' => 'Certificate ID','pdf_asset' => 'PDF Asset Path','user' => 'Email','company_id' => 'Site ID','issued_on' => 'Issued On','resource_id' => 'Learning Path ID','resource_title' => 'Learning Path','resource_sku' => 'SKU','resource_slug' => 'Slug','expiration_date' => 'Expiration Date','resource_type' => 'Content Type');
		$db = ORM::get_db();
		foreach ($certificates as $certificate) {
			$row = [];
			$certContentType = $certificate['Content Type'] != '' ? $certificate['Content Type'] : 'course';
			foreach (${$certContentType . 'Fields'} as $col => $field) {
				$val = $certificate[$field];
				if($val != '' && ($col == 'issued_on' || $col == 'expiration_date'))
					$val = date('Y-m-d',strtotime($val));
				$row[] = $val != '' ? $db->quote($val) : '""';
			}
			$rows[] = ' (' . implode(',', $row) . ')';
		}
		if(!empty($rows)) {
			$sql .= implode(',', $rows) . ' ON DUPLICATE KEY UPDATE pdf_asset = VALUES(pdf_asset),company_id = VALUES(company_id),issued_on = VALUES(issued_on),resource_id = VALUES(resource_id),resource_title = VALUES(resource_title),resource_sku = VALUES(resource_sku),resource_slug = VALUES(resource_slug),expiration_date = VALUES(expiration_date),resource_type = VALUES(resource_type);';
			ORM::raw_execute($sql);
			ORM::raw_execute('UPDATE user_certificates c INNER JOIN customer_users cu ON c.user = cu.email SET c.customer_id = cu.customer_id WHERE c.customer_id = 0');
		}
	}

	public function meetings() {
		$body = $this->request->getBody();
		$body = json_decode($body,true);
		$meetings = json_decode($body['attachment']['data'],true);
		$rows = ['meetings' => [],'courses' => []];
		$fields = array('id' => 'ID','title' => 'Meeting Title','course_id' => 'Content ID','course_title' => 'Content Title','location_id' => 'Location ID','instructor' => 'Instructors','attendee_info' => 'Attendee Info','start_date' => 'Start Time','end_date' => 'End Time','is_deleted' => 'Deleted (Yes / No)');
		$courseFields = ['id' => 'Content ID','title' => 'Content Title','slug' => 'Slug','sku' => 'SKU','status' => 'Status','start_date' => 'Start Time','end_date' => 'End Time','source' => 'Source','course_type' => 'Content Type'];
		$db = ORM::get_db();
		foreach ($meetings as $meeting) {
			$row = [];
			foreach(['fields','courseFields'] as $fieldsArr) {
				$key = $fieldsArr == 'courseFields' ? 'courses' : 'meetings';
				foreach ($fields as $col => $field) {
					$val = $meeting[$field];
					if($val != '' && ($col == 'start_date' || $col == 'end_date'))
						$val = date('Y-m-d H:i:s',strtotime($val));
					else if($col == 'is_deleted')
						$val = ($val == 'Yes' ? 1 : 0);
					$row[] = $val != '' ? $db->quote($val) : '""';
				}
			}
			
			$rows[$key][] = ' (' . implode(',', $row) . ')';
		}
		if(!empty($rows['courses'])) {
			$cols = ['id','title','slug','sku','status','source','course_type','start_date','end_date'];
			$aUpdate = [];
			foreach ($cols as $col) {
				if($col == 'id')	
					continue;
				$aUpdate[] = $col . ' = VALUES(' . $col . ')';
			}
			ORM::raw_execute('INSERT INTO courses(' . implode(',',$cols) . ') VALUES ' . implode(',', $rows['courses']) . ' ON DUPLICATE KEY UPDATE ' . implode(',', $aUpdate) . ';');
		}
		if(!empty($rows['meetings'])) {
			$cols = array('id','title','course_id','course_title','location_id','instructor','attendee_info','start_date','end_date','is_deleted');
			$aUpdate = [];
			foreach ($cols as $col) {
				if($col == 'id')	
					continue;
				$aUpdate[] = $col . ' = VALUES(' . $col . ')';
			}
			ORM::raw_execute('INSERT INTO meetings(' . implode(',',$cols) . ') VALUES ' . implode(',', $rows['meetings']) . ' ON DUPLICATE KEY UPDATE ' . implode(',', $aUpdate) . ';');
		}
	}

	public function saveCSV() {
		$body = $this->request->getBody();
		$body = json_decode($body,true);
		$filenames = array();
		if(isset($body['attachment']) && $body['attachment']['data'] != '') {
			$destination = DIR_FILES . "/hooks/";
			$zipName = uniqid(time(), true) . ".zip";
			$file = fopen($destination . $zipName, "w+");
			fputs($file, base64_decode($body['attachment']['data']));
			fclose($file);
			$zip = new ZipArchive;
			$res = $zip->open($destination . $zipName);
			if ($res === TRUE) {
				$zip->extractTo($destination);
	 			$zip->close();
	 			$extractDir = $destination . $body['type'] . '-' . strtolower(str_replace(' ','_',$body['scheduled_plan']['title']));
	 			if(is_dir($extractDir)) {
	 				$files = glob($extractDir . '/*.*');
					foreach($files as $file){
						$filenames[] = basename($file);
						copy($file, str_replace($extractDir,$destination,$file));
						unlink($file);
					}
	 			}
			}
			unlink($destination . $zipName);
			rmdir($extractDir);
		}
		return $filenames;
	}
}