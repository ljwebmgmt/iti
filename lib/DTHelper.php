<?php 

final class DTHelper {
    /**
     * Create the data output array for the DataTables rows
     *
     *  @param  array $columns Column information array
     *  @param  array $data    Data from the SQL get
     *  @return array          Formatted data in a row based format
     */
    public static function DT_output($columns, $data) {
        $out = array();

        for ($i = 0, $ien = count($data); $i < $ien; $i++) {
            $row = array();

            for ($j = 0, $jen = count($columns); $j < $jen; $j++) {
                $column = $columns[$j];

                // Is there a formatter?
                if (isset($column['formatter'])) {
                    $row[$column['dt']] = $column['formatter']($data[$i][$column['db']], $data[$i]);
                } else {
                    $row[$column['dt']] = $data[$i][$columns[$j]['db']];
                }
            }

            $out[] = $row;
        }

        return $out;
    }

    /**
     * Pull a particular property from each assoc. array in a numeric array, 
     * returning and array of the property values from each item.
     *
     *  @param  array  $a    Array to get data from
     *  @param  string $prop Property to read
     *  @return array        Array of property values
     */
    public static function DT_pluck($a, $prop) {
        $out = array();

        for ($i = 0, $len = count($a); $i < $len; $i++) {
            $out[] = $a[$i][$prop];
        }

        return $out;
    }

    /**
     * Ordering
     *
     * Construct the ORDER BY clause for server-side processing SQL query
     *
     *  @param  array $request Data sent to server by DataTables
     *  @param  array $columns Column information array
     *  @return string SQL order by clause
     */
    public static function DT_order($request, $columns) {
        $orderBy = array();

        if (isset($request['order']) && count($request['order'])) {


            $dtColumns = self::DT_pluck($columns, 'dt');
            $k = 0;
            for ($i = 0, $ien = count($request['order']); $i < $ien; $i++) {
                // Convert the column index into the column data property
                $columnIdx = intval($request['order'][$i]['column']);
                $requestColumn = $request['columns'][$columnIdx];

                $columnIdx = array_search($requestColumn['data'], $dtColumns);
                $column = $columns[$columnIdx];

                if ($requestColumn['orderable'] == 'true') {
                    $dir = $request['order'][$i]['dir'] === 'asc' ?
                            'ASC' :
                            'DESC';

                    if(isset($column['ds'])) {
                        if(is_array($column['ds'])) {
                            $orderBy[$k][0] = $column['ds'][count($column)-1];
                        } else {
                            $orderBy[$k][0] = $column['ds'];
                        }
                    }
                    else 
                        $orderBy[$k][0] = $column['db'];

                    $orderBy[$k][1] = $dir;
                }
                $k++;
            }
        }
        return $orderBy;
    }

    /**
     * Searching / Filtering
     *
     * Construct the WHERE clause for server-side processing SQL query.
     *
     * NOTE this does not match the built-in DataTables filtering which does it
     * word by word on any field. It's possible to do here performance on large
     * databases would be very poor
     *
     *  @param  array $request Data sent to server by DataTables
     *  @param  array $columns Column information array
     *  @param  array $bindings Array of values for PDO bindings, used in the
     *    sql_exec() function
     *  @return string SQL where clause
     */
    public static function DT_filter($oModel, $request, $columns) {
        $dtColumns = self::DT_pluck($columns, 'dt');
        if (isset($request['search']) && $request['search']['value'] != '') {
            $str = $request['search']['value'];
            $aWhere = array();
            for ($i = 0, $ien = count($request['columns']); $i < $ien; $i++) {
                $requestColumn = $request['columns'][$i];
                $columnIdx = array_search($requestColumn['data'], $dtColumns);
                $column = $columns[$columnIdx];
                if ($requestColumn['searchable'] == 'true') {
                    //$binding = SSP::bind($bindings, '%' . $str . '%', PDO::PARAM_STR);
                    if(isset($column['ds'])) {
                        if(is_array($column['ds'])) {
                            foreach ($column['ds'] as $value) {
                                $aWhere[] = 'LOWER(' . $value . ')' . ' LIKE "%' . strtolower($str) . '%"';
                            }
                        } else 
                            $aWhere[] = 'LOWER(' . $column['ds'] . ')' . ' LIKE "%' . strtolower($str) . '%"';
                    } else
                        $aWhere[] = 'LOWER(' . $column['db'] . ')' . ' LIKE "%' . strtolower($str) . '%"';

                    if(isset($column['type']) && $column['type'] == 'date')
                        $aWhere[] = 'LOWER(DATE_FORMAT('.$column['ds'].', \'%d-%b-%Y\'))' . ' LIKE "%' . strtolower($str) . '%"';
                }
            }
        }

        // Individual column filtering
        for ($i = 0, $ien = count($request['columns']); $i < $ien; $i++) {
            $requestColumn = $request['columns'][$i];
            $columnIdx = array_search($requestColumn['data'], $dtColumns);
            $column = $columns[$columnIdx];

            $str = $requestColumn['search']['value'];

            if ($requestColumn['searchable'] == 'true' &&
                    $str != '') {
//		$binding = SSP::bind($bindings, '%' . $str . '%', PDO::PARAM_STR);
//		$columnSearch[] = "`" . $column['db'] . "` LIKE " . $binding;
                $aWhere[] = 'LOWER(' . $column['db'] . ') LIKE "%' . strtolower($str) . '%"';
//		$oModel = $oModel->where_like('LOWER(' . $column['db'] . ')', '%' . strtolower($str) . '%');
            }
        }

        if (!empty($aWhere)) {
            $oModel = $oModel->where_raw('(' . join(' OR ', $aWhere) . ')', array());
        }
        return $oModel;
    }

    /**
     * Perform the SQL queries needed for an server-side processing requested,
     * utilising the helper functions of this class, limit(), order() and
     * filter() among others. The returned array is ready to be encoded as JSON
     * in response to an SSP request, or can be modified if needed before
     * sending back to the client.
     *
     *  @param  array $request Data sent to server by DataTables
     *  @param  array $sql_details SQL connection details - see sql_connect()
     *  @param  string $table SQL table to query
     *  @param  string $primaryKey Primary key of the table
     *  @param  array $columns Column information array
     *  @return array          Server-side processing response array
     */
    public static function DT_simple($request, $oModel, $columns, $table, $bGroup = false, $isFilter = true,$countQuery = '',$connectionName = '') {
        // Build the SQL query string from the request
        $aOrder = self::DT_order($request, $columns);
        // Main query to actually get the data
        $oModel = self::DT_filter($oModel, $request, $columns);
        $oCount = clone $oModel;
        if ($aOrder) {
            foreach ($aOrder as $order) {
                if($order[1] == 'ASC')
                    $oModel = $oModel->order_by_asc($order[0], $order[1]);
                else
                    $oModel = $oModel->order_by_desc($order[0], $order[1]);
            }
        }
        if (isset($request['start']) && $request['length'] != -1) {
            $oModel = $oModel->offset($request['start'])->limit($request['length']);
        }
        if($bGroup){            
           $aResults = $oCount->select_expr('count(*)','count')->find_many(true);
           $recordsFiltered = count($aResults);
        } else {
           $recordsFiltered = $oCount->count();
        } 

        $aData = $oModel->find_array(true);
        if(!$isFilter) {
            $recordsTotal = $recordsFiltered;
        } else {
            if($connectionName != '')
                $oCount = ORM::for_table($table,$connectionName);
            else
                $oCount = ORM::for_table($table);
            if($countQuery != '')
                $oCount = $oCount->where_raw($countQuery);
            $recordsTotal = $oCount->count();
        }

        /*
         * Output
         */
        return array(
            "draw" => intval($request['draw']),
            "recordsTotal" => intval($recordsTotal),
            "recordsFiltered" => intval($recordsFiltered),
            "data" => self::DT_output($columns, $aData)
        );
    }
}
 ?>