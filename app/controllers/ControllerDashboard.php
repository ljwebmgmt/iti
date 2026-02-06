<?php

class ControllerDashboard extends BaseController {

	public function index() {
        $data['header_title'] = 'Dashboard';
        if(!$_SESSION['is_customer'])
            $data['counts']['customers'] = ORM::for_table('customers')->where('is_deleted',0)->count('id');
        $customerId = $_SESSION['panorama_id'];
        $oReports = ORM::for_table('customer_reports')->where('is_deleted',0);
        if($_SESSION['is_customer'] && $customerId > 0)
            $oReports = $oReports->where('customer_id',$customerId);
        $data['counts']['reports'] = $oReports->count('id');
        $oReportRuns = ORM::for_table('report_runs');
        if($_SESSION['is_customer'] && $customerId > 0)
            $oReportRuns = $oReportRuns->where('customer_id',$customerId);
        $data['counts']['runs'] = $oReportRuns->count('id');
        $data['reportCounts'] = CHtml::listData($oReports->select_many_expr('report',array('count' => 'COUNT(DISTINCT id)'))->group_by('report')->find_array(),'report','count');
        $data['triggerCounts'] = CHtml::listData($oReportRuns->select_many_expr('type',array('count' => 'COUNT(DISTINCT id)'))->where_gte('created_at',date('Y-m-d',strtotime('-30 days')))->group_by('type')->find_array(),'type','count');
        $oRecords = ORM::for_table('report_runs')->table_alias('rr')->select_many_expr('rr.*','cr.title','cr.delivery_type','cr.file_type')->inner_join('customer_reports','cr.id = rr.report_id AND cr.customer_id = rr.customer_id','cr')->order_by_desc('created_at')->limit(10);
        if($_SESSION['is_customer'] && $customerId > 0)
            $oRecords = $oRecords->where('rr.customer_id',$customerId);
        $data['aRecords'] = $oRecords->find_array();
        $data['reports'] = $this->app->siteConfig->get('company_information','reports');
        foreach ($data['aReports'] as $key => $value) {
            $data[$key . '_filters'] = CHtml::listData(ORM::for_table($key . '_filters')->find_array(),'report_id',function($row) { return $row; });
        }
        $this->app->render('dashboard.php',$data);
	}
}