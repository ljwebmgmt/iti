<?php

class ControllerParticipant extends BaseController {

    public function orders() {
        $data['header_title'] = 'Shopify Orders';
        $data['aCustomers'] = CHtml::listData(ORM::for_table('order','participant')->distinct()->select('customer_name')->where('is_deleted',0)->order_by_asc('customer_name')->find_array(),'customer_name','customer_name');
        $rows = ORM::for_table('order','participant')->distinct()->select('paid_status')->where('is_deleted',0)->order_by_asc('paid_status')->find_array();
        foreach($rows as $row)
            $data['aStatus'][$row['paid_status']] = ucfirst($row['paid_status']);
        $data['start'] = date('Y-m-01');
        $data['end'] = date('Y-m-t');
        $data['aScript'][] = 'assets/js/participant/orders.js';
        $this->app->render('participant/orders.php',$data);
    }

    public function ordersData($filters,$search) {
        $oOrm = ORM::for_table('order','participant')->table_alias('o')
                        ->select_many_expr('o.id','o.order_id','o.order_number','o.customer_name','o.customer_email','o.paid_status','o.order_total','stats.num_courses','stats.num_seats','stats.seats_used','o.created_on')
                        ->raw_join('LEFT JOIN (SELECT oc.order_id,COUNT(DISTINCT oc.course_id) AS num_courses,SUM(oc.seats) AS num_seats,(SELECT COUNT(*) FROM order_course_user ocu WHERE ocu.order_id = oc.order_id) AS seats_used FROM order_course oc GROUP BY oc.order_id)',['o.id','=','stats.order_id'],'stats')
                        ->where('o.is_deleted',0)
                        ->group_by('o.id');
        foreach ($filters as $field => $filter) {
            if($field == 'show_actions' || $field == 'csrf_token' || $field == 'has_edit_permission')
                continue;
            if(empty($filter))
                continue;
            if($field == 'start_date')
                $oOrm = $oOrm->where_gte('o.created_on',$filter);
            else if($field == 'end_date')
                $oOrm = $oOrm->where_lte('o.created_on',$filter);
            else
                $oOrm = $oOrm->where('o.' . $field,$filter);
        }
        if ($search != '') {
            $term = '%' . trim(strtolower($search)) . '%';
            $cols = ['customer_name','order_status','paid_status','order_total'];
            $searchQuery = [];
            $searchParams = [];
            foreach($cols as $col) {
                $searchQuery[] = 'o.' . $col . ' LIKE ?';
                $searchParams[] = $term;
            }
            $oOrm = $oOrm->where_raw('(' . implode(' OR ',$searchQuery) . ')',$searchParams);
            unset($params['search']);
        }
        return $oOrm;
    }

    public function listOrders() {
        $params = $this->request->post();
        $res =  array(
            "draw" => intval($params['draw']),
            "recordsTotal" => 0,
            "recordsFiltered" => 0,
            "data" => array()
        );
        try {
            $filters = $params['filters'];
            unset($params['filters']);
            $aOrders = $this->ordersData($filters,(isset($params['search']) && $params['search']['value'] != '' ? $params['search']['value'] : ''));
            $iIdx = 0;
            $columns = [
                ['db' => 'order_number','dt' => $iIdx++,'formatter' => function($val,$row) {
                    return '<a href="' . PARTICIPANT_WEB_URL . 'orders/' . encryptParticipantOrder(json_encode(['id' => $row['id'], 'order_id' => $row['order_id']])) . '" class="open-details text-link" data-order="' . $val . '">' . $val . '</a>';
                }],
                ['db' => 'customer_name','dt' => $iIdx++],
                ['db' => 'customer_email','dt' => $iIdx++],
                ['db' => 'paid_status','dt' => $iIdx++],
                ['db' => 'order_total','dt' => $iIdx++,'formatter' => function($val) { return number_format($val,2); }],
                ['db' => 'num_courses','dt' => $iIdx++],
                ['db' => 'num_seats','dt' => $iIdx++],
                ['db' => 'seats_used','dt' => $iIdx++],
                ['db' => 'created_on','dt' => $iIdx++,'formatter' => function($val) { return date('m/d/Y h:i A',strtotime($val)); }]
            ];
            if($filters['show_actions']) {
                $columns[] = array('db' => 'id','dt' => $iIdx++,'formatter' => function($val,$row) {
                    $html = '';
                    return $html;
                });
            }
            $res = DTHelper::DT_simple($params,$aOrders, $columns,'order',true,true,'','participant');
        }
        catch(Exception $ex) {
            $res['error'] = $ex->getMessage();
        }
        echo json_encode($res);
    }

    public function exportOrders() {
        $bError = false;
        $params = $this->request->post();
        try {
            $search = '';
            if(isset($params['wildcard_search'])) {
                $search = $params['wildcard_search'];
                unset($params['wildcard_search']);
            }
            $oOrm = $this->ordersData($params,$search);
            $aSubmissions = $oOrm->find_array();
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename=shopify_orders_' . date('YmdHis') . '.csv');
            $output = fopen('php://output', 'w');
            $colNames = [];
            $metaFields = [];
            fputcsv($output, ['Order No.','Customer Name','Customer Email','Payment Status','Order Total ($)','No. of Products','No. of Seats','Seats Utilized','Created On']);
            foreach ($aSubmissions as $aSubmission) {
                fputcsv($output, [$aSubmission['order_number'],$aSubmission['customer_name'],$aSubmission['customer_email'],ucfirst($aSubmission['paid_status']),$aSubmission['order_total'],$aSubmission['num_courses'],$aSubmission['num_seats'],$aSubmission['seats_used'],date('m/d/Y h:i A',strtotime($aSubmission['created_on']))]);
            }
        }
        catch(Exception $ex) {
            $bError = true;
            $this->app->flash('error','An error occurred while processing your request');
        }
        if($bError)
            $this->app->redirect(HTTP_MAIN_SERVER . 'participant/orders');
    }

}