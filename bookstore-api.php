<?php

$header = ['Content-Type: application/json','X-Shopify-Access-Token: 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'];
$pageInfo = '';
$params = ['fields' => 'id,title,product_type,status','limit' => 250];
$fp = fopen('iti-bookstore-products.csv', 'w');
fputcsv($fp, ['ID','Title','Product Type','Status']);
$baseUrl = 'https://iti-bookstore.myshopify.com/admin/api/2023-01/products.json?';
do {
	$curl = curl_init();
	curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
	if($pageInfo != '')
		$params['page_info'] = $pageInfo;
	curl_setopt($curl, CURLOPT_URL, $baseUrl . http_build_query($params));
	curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
	curl_setopt($curl, CURLOPT_HEADER, 1);
	$responseStr = curl_exec($curl);
	$header_size = curl_getinfo($curl, CURLINFO_HEADER_SIZE);
	$responseHeaders = headersToArray(substr($responseStr, 0, $header_size));
	if(isset($responseHeaders['Link']) && $responseHeaders['Link'] != '') {
		$links = explode(',', str_replace(['<','>'], '', $responseHeaders['Link']));
		foreach($links as $link) {
			if(strpos($link, 'rel="next"') !== false) {
				$queryParams = [];
				parse_str(str_replace([$baseUrl,'; rel="next"'], '', $link),$queryParams);
				if(isset($queryParams['page_info']) && $queryParams['page_info'] != '')
					$pageInfo = $queryParams['page_info'];
			}
		}
	}
	else
		$pageInfo = '';
	$body = substr($responseStr, $header_size);
	$response = json_decode($body,true);
	if(!empty($response) && isset($response['products'])) {
		foreach ($response['products'] as $customer) {
			fputcsv($fp, [$customer['id'],$customer['title'],$customer['product_type'],$customer['status']]);
		}
	}
	curl_close($curl);
} while($pageInfo != '');
fclose($fp);

function headersToArray( $str )
{
    $headers = array();
    $headersTmpArray = explode( "\r\n" , $str );
    for ( $i = 0 ; $i < count( $headersTmpArray ) ; ++$i )
    {
        // we dont care about the two \r\n lines at the end of the headers
        if ( strlen( $headersTmpArray[$i] ) > 0 )
        {
            // the headers start with HTTP status codes, which do not contain a colon so we can filter them out too
            if ( strpos( $headersTmpArray[$i] , ":" ) )
            {
                $headerName = substr( $headersTmpArray[$i] , 0 , strpos( $headersTmpArray[$i] , ":" ) );
                $headerValue = substr( $headersTmpArray[$i] , strpos( $headersTmpArray[$i] , ":" )+1 );
                $headers[$headerName] = $headerValue;
            }
        }
    }
    return $headers;
}