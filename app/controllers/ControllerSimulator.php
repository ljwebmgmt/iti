<?php

class ControllerSimulator extends BaseController {

	public function xmlGenerator() {
        $data['header_title'] = 'Course Simulator - XML Generator';
        $data['aCranes'] = CHtml::listData(ORM::for_table('simulator_cranes')->find_array(),'slug','title');
        $data['aCourseTypes'] = CHtml::listData(ORM::for_table('simulator_course_types')->order_by_asc('sort_order')->find_array(),'id','title');
        $data['aScript'][] = 'assets/js/crud.js';
        $data['aScript'][] = 'assets/js/simulator/xml.js';
        $data['aScript'][] = 'assets/vendor/tagsinput/bootstrap-tagsinput.min.js';
        $data['aCSS'][] = 'assets/vendor/tagsinput/bootstrap-tagsinput.css';
        $this->app->render('simulator/xml_generator.php',$data);
	}

    public function setupXMLGenerator() {
        $res = [];
        try {
            $params = $this->request->post();
            $view = $this->app->view();
            $data['aCranes'] = CHtml::listData(ORM::for_table('simulator_cranes')->where_in('slug',$params['cranes'])->find_array(),'slug','title');
            $courseTypes = ORM::for_table('simulator_course_types')->where_in('id',$params['course_types'])->order_by_asc('sort_order')->find_array();
            $data['aCourseTypes'] = CHtml::listData($courseTypes,'id','title');
            $data['aCourseColors'] = CHtml::listData($courseTypes,'id','color_code');
            $data['aScenarios'] = CHtml::listData(ORM::for_table('simulator_course_scenarios')->table_alias('cs')
                ->select_many_expr('cs.course_type','cs.scenario_id','cs.scenario_name','cs.optimum_time','cs.learning_objectives','cs.learning_objective_description','cs.difficulty','cs.description','cs.image_path',['cranes' => 'GROUP_CONCAT(DISTINCT cs.crane)'],'cs.id')
                ->inner_join('simulator_course_types','ct.title = cs.course_type','ct')
                ->group_by('ct.title')
                ->group_by('cs.scenario_id')
                ->order_by_asc('ct.sort_order')
                ->order_by_asc('cs.id')->where_in('cs.crane',$params['cranes'])->where_in('ct.id',$params['course_types'])->find_array(),'scenario_id',function($row) { return $row; },'course_type');
            $data['params'] = ['course_name' => $params['course_name'],'chapters' => $params['chapters']];
            $view->setData($data);
            $res['html'] = $view->fetch('simulator/generator_table.php');
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function generateXML() {
        $res = [];
        try {
            $params = $this->request->post();
            $aCranes = CHtml::listData(ORM::for_table('simulator_cranes')->find_array(),'slug',function($row) { return ['xml_slug' => $row['xml_slug'],'title' => $row['title']]; });
            $localizedKey = 'USERLOC_XML_GENERATOR_' . date('YmdHis');
            $Id = strtoupper(str_replace(' ', '_', $params['course_name'])) . '_' . date('YmdHis');
            $xml = '<Course LocalizedKey="' . $localizedKey . '" Id="' . $Id . '" AllowCheats="true" UseHornHoldToMainMenu="true">';
            foreach($params['scenarios'] as $chapter => $aArr) {
                    $chapterKey = str_replace([' ','&'],'', $chapter);
                    $cranes = array_keys($aArr);
                    $allowedCranes = [];
                    foreach ($cranes as $crane) {
                            $allowedCranes[] = $aCranes[$crane]['xml_slug'];
                    }
                    $xml .= '<Chapter LocalizedKey="' . $localizedKey . '_' . $chapterKey . '" Id="' . $Id . '_' . $chapterKey . '" UnlockedInMenu="true" AllowCraneTypes="' . implode(' ', $allowedCranes) . '">';
                    foreach($aArr as $crane => $scenarios) {
                            $xml .= '<!-- ' . $aCranes[$crane]['title'] . ' -->';
                            $aScenarioTags = CHtml::listData(ORM::for_table('simulator_course_scenarios')->where_in('scenario_id',$scenarios)->select_many('xml','scenario_id')->find_array(),'scenario_id','xml');
                            foreach($scenarios as $scenario)
                                    $xml .= $aScenarioTags[$scenario];
                    }
                    $xml .= '</Chapter>';
            }
            $xml .= '</Course>';
            $filename = '/simulator/course_xml_' . date('YmdHis') . '.xml';
            file_put_contents(DIR_FILES . $filename, $xml);
            $res['file_url'] = HTTP_FILES . $filename;
            $res['filename'] = basename($filename);
            $res['success'] = 'XML File generated successfully';
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }
}