<?php

// To timeout session in 40 min
function session_time_out()
{
	if (isset($_SESSION['LAST_ACTIVITY']) && ((time() - $_SESSION['LAST_ACTIVITY']) > 1800)) // 30 mins
	{   
		$redirect_url = '';
		// handle login redirect after session timeout
		if(isset($_SESSION['redirect_url']) && $_SESSION['redirect_url'] != ''){
			$redirect_url = $_SESSION['redirect_url'];
		}
		// last request was more than 30 minutes ago
		if(isset($_SESSION['user_id'])){
			session_unset();     // unset $_SESSION variable for the run-time  
			initSession(SESSION_NAME); // destroy session data in storage
			$_SESSION['redirect_url'] = $redirect_url;
		}
	}   
	$_SESSION['LAST_ACTIVITY'] = time(); // update last activity time stamp    
}

function initSession($name = '',$session_id = null) {
	//write and close current session
	if (session_id()) {
		$a = session_id();
		session_unset();

		if (!$session_id)
			session_regenerate_id(true);
	}

	if ($session_id) {
		session_id($session_id);
	}
	session_name($name);
	session_start();
}

//for debuging
function d($mParam, $bExit = 0, $bVarDump = 0, $echoInFile = 0, $htmlencode = 1) {
	ob_start();

	print get_back_trace("\n");
	if (!$bVarDump) {
		print_r($mParam);
	} else {
		var_dump($mParam);
	}
	if($htmlencode)
		$sStr = htmlspecialchars(ob_get_contents());
	else
		$sStr = ob_get_contents();
	ob_clean();
	if ($echoInFile) {
		if($echoInFile == 1)
			$echoInFile = date('Y-m-d');

		file_put_contents(LOG_FILES . '/' . $echoInFile . '.log', $sStr, FILE_APPEND);
	} else {
		echo '<hr><pre>' . $sStr . '</pre><hr>';
	}
	if ($bExit)
		exit;
}

function get_back_trace($NL = "\n") {
	$dbgTrace = debug_backtrace();
	$dbgMsg = "Trace[";
	foreach ($dbgTrace as $dbgIndex => $dbgInfo) {
		if ($dbgIndex > 0 && isset($dbgInfo['file'])) {
			$dbgMsg .= "\t at $dbgIndex  " . $dbgInfo['file'] . " (line {$dbgInfo['line']}) -> {$dbgInfo['function']}(" . (isset($dbgInfo['args']) ? count($dbgInfo['args']) : 0) . ")$NL";
		}
	}
	$dbgMsg .= "]" . $NL;
	return $dbgMsg;
}

function sendEmail($subj, $body, $emails, $cc = false, $bcc = false, $attachment = false, $filename = '', $cc_addresses = array(), $content_type = false) {
	try {
		$app = \Slim\Slim::getInstance();
		$mail = new PHPMailer(true);
		if ($app->siteConfig->get('email_configuration','is_smtp') == 1) {
			$mail->IsSMTP();
			$mail->Host = $app->siteConfig->get('email_configuration','smtp_host');
			if($app->siteConfig->get('email_configuration','is_smtp_auth') == 1) {
				$mail->SMTPAuth = true;
				$mail->Username = $app->siteConfig->get('email_configuration','smtp_user');
				$mail->Password = $app->siteConfig->get('email_configuration','smtp_pass');
			}
			$mail->Port = $app->siteConfig->get('email_configuration','smtp_port');
			$mail->SMTPSecure = 'tls';
		}
		$mail->From = $app->siteConfig->get('email_configuration','admin_email');
		$mail->FromName = $app->siteConfig->get('email_configuration','admin_name');
		$mail->isHtml(true);
		foreach ($emails as $email) {
			$mail->AddAddress($email);
		}

		if ($cc) {
			$mail->AddCC($cc);
		}
		if ($bcc) {
			$mail->AddBCC($bcc);
		}

		foreach ($cc_addresses as $address) {
			$mail->AddCC($address);
		}

		if(isset($_SESSION['admin_email'])) {
			if (empty($emails)) {
				$mail->AddAddress($_SESSION['admin_email']);
			} 
			else {
				$mail->AddBCC($_SESSION['admin_email']);
			}
		}
		
		if ($attachment) {
			if ($content_type) {
				$mail->AddStringAttachment($attachment, $filename, "base64", $content_type);
			} else {
				$mail->AddStringAttachment($attachment, $filename);
			}
		}


		$mail->Subject = $subj;
		if(strpos($body, '{FOOTER}') !== FALSE)
			$body = str_replace('{FOOTER}', $app->siteConfig->get('email_configuration','footer_text'), $body);
		$mail->Body = $body;

		if (LOCAL_ENVIRONMENT != 1 && !$mail->Send())
			throw new Exception($mail->ErrorInfo);

		return true;
	} catch(phpmailerException $e) {
		d($e->getMessage(),0,0,1);
	} catch(Exception $e) {
		d($e->getMessage(),0,0,1);
		return $e->getMessage();
	}
}

function getQueryString() {
	$aUrl = array();
	$app = \Slim\Slim::getInstance();
	if ($app->request()->get()) {
		foreach ($app->request()->get() as $sKey => $sValue) {
			$aUrl[] = $sKey . '=' . $sValue;
		}
	}
	if (empty($aUrl))
		return '';

	return '?' . join('&', $aUrl);
}

/**
 * Convert a string to camel case, optionally capitalizing the first char and optionally setting which characters are
 * acceptable.
 *
 * First, take existing camel case and add a space between each word so that it is in Title Form; note that
 *   consecutive capitals (acronyms) are considered a single word.
 * Second, capture all contigious words, capitalize the first letter and then convert the rest into lower case.
 * Third, strip out all the non-desirable characters (i.e, non numerics).
 *
 * EXAMPLES:
 * $str = 'Please_RSVP: b4 you-all arrive!';
 *
 * To convert a string to camel case:
 *  strtocamel($str); // gives: PleaseRsvpB4YouAllArrive
 *
 * To convert a string to an acronym:
 *  strtocamel($str, true, 'A-Z'); // gives: PRBYAA
 *
 * To convert a string to first-lower camel case without numerics but with underscores:
 *  strtocamel($str, false, 'A-Za-z_'); // gives: please_RsvpBYouAllArrive
 *
 * @param  string  $str              text to convert to camel case.
 * @param  bool    $capitalizeFirst  optional. whether to capitalize the first chare (e.g. "camelCase" vs. "CamelCase").
 * @param  string  $allowed          optional. regex of the chars to allow in the final string
 *
 * @return string camel cased result
 *
 * @author Sean P. O. MacCath-Moran   www.emanaton.com
 */
function strtocamel($str, $capitalizeFirst = true, $allowed = 'A-Za-z0-9') {
	return str_replace(
			array(
		'/([A-Z][a-z])/e', // all occurances of caps followed by lowers
		'/([a-zA-Z])([a-zA-Z]*)/e', // all occurances of words w/ first char captured separately
		'/[^' . $allowed . ']+/e', // all non allowed chars (non alpha numerics, by default)
		'/^([a-zA-Z])/e' // first alpha char
			), array(
		'" ".$1', // add spaces
		'strtoupper("$1").strtolower("$2")', // capitalize first, lower the rest
		'', // delete undesired chars
		'strto' . ($capitalizeFirst ? 'upper' : 'lower') . '("$1")' // force first char to upper or lower
			), $str
	);
}

function addRoutes($app, $authenticate) {
	$string = file_get_contents("routes.json");
	$aRoutes = json_decode($string, true);
	$sRoute = $app->request()->getResourceUri();
	if ($aRoutes) {
		foreach ($aRoutes as $aRoute) {
			if ($aRoute['route'] == $sRoute) {

				$mAuth = function() {
					
				};
				if ($aRoute['auth']) {
					$mAuth = $authenticate($app);
				}
				$mCallback = function() {
					
				};
				if ($aRoute['controller']) {
					$mCallback = "Controller" . $aRoute['controller'];
					if ($aRoute['method'] != "") {
						$mCallback .=":" . $aRoute['method'];
					} else {
						$mCallback .=":index";
					}
				}
				$app->{$aRoute['type']}($aRoute['route'], $mAuth, $mCallback);
			}
		}
	}
}

function showErrors($aErrors) {
	$sErrors = '<div class="errorSummary"><p>Please fix the following input errors:</p>
				<ul>';
	foreach ($aErrors as $sKey => $aError) {
		foreach ($aError as $error) {
			$sErrors .= '<li>' . $error . '</li>';
		}
	}
	$sErrors .= '</ul></div>';
	return $sErrors;
}

function uploadFile($file, $directory, $allowZip = false) {
	$json = array();
	try{
		if (!isset($file['name']) || empty($file['tmp_name'])) {
			throw new Exception('Invalid file');
		}
		$bThumb = false;
		if($directory == 'tasks' || $directory == 'tickets' || $directory == 'inventory')
			$bThumb = true;
		$directory = rtrim(DIR_FILES . '/' . str_replace('../', '', $directory), '/');

		if (!is_dir($directory)) {
			mkdir($directory,0777,true);
		}
		$allowed = array(
			'image/jpeg',
			'image/pjpeg',
			'image/jpg',
			'image/png',
			'image/x-png',
			'image/gif',
			'image/bmp',
			'image/webp',
			'text/plain',
			'text/richtext',
			"text/csv",
			'application/msword',
			'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
			'application/vnd.ms-excel',
			'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
			'application/vnd.ms-powerpoint',
			'application/vnd.openxmlformats-officedocument.presentationml.presentation',
			'application/pdf',
			'application/x-pdf',
			'application/octet-stream',
			'audio/mpeg',
			'audio/mp4',
			'audio/vnd.wav',
			'video/mp4',
			'video/3gpp',
			'video/quicktime',
			'video/x-msvideo',
			'video/x-ms-wmv',
			'application/x-mpegURL',
			'video/MP2T',
			'audio/wav',
			'audio/webm',
			'video/webm',
			'application/x-zip-compressed',
			'application/vnd.rar',
			'application/zip',
			'multipart/x-zip',
			'application/octet-stream',
			'application/x-rar-compressed',
			'application/postscript',
			'application/x-tar',
			'application/x-bzip2',
			'application/x-7z-compressed',
			'application/x-gtar'
		);
		$zips = array('zip','rar');
		if ((strlen(utf8_decode($file['name'])) < 3) || (strlen(utf8_decode($file['name'])) > 255)) {
			throw new Exception('File name is invalid');
		}
		$app = \Slim\Slim::getInstance();
		if ($file['size'] > (int) $app->siteConfig->get('file_upload','size')) {
			throw new Exception('File size exceeds limit');
		}
		if (in_array($file['type'], $allowed) == FALSE) {
			throw new Exception('File type ' . $file['type'] . ' is not allowed');
		}
		if ($file['error'] != UPLOAD_ERR_OK) {
			throw new Exception($files['error']);
		}
		$dir = $directory . '/' . (isset($file['new_name']) ? $file['new_name'] : basename($file['name']));
		$path_parts = pathinfo($dir);
		$ext = $path_parts['extension'];
		if (@move_uploaded_file($file['tmp_name'], $dir)) {
			if($bThumb && strpos($file['type'], 'image') !== FALSE)
				resize_image($dir, 300,200,true);
			$json['success'] = 'File uploaded successfully';
		} else {
			throw new Exception('An error occurred while uploading the file');
		}
	} catch(Exception $ex){
		$json['error'] = $ex->getMessage();
	}
	return $json;
}

function isRarOrZip($file) {
	$bytes = file_get_contents($file, FALSE, NULL, 0, 7);
	$ext = strtolower(substr($file, - 4));
	if ($ext == '.rar' and bin2hex($bytes) == '526172211a0700') {
		return TRUE;
	}
	if ($ext == '.zip' and substr($bytes, 0, 2) == 'PK') {
		return TRUE;
	}
	return FALSE;
}

function callService($method, $url, $data = false, $bearerToken = false,$jsonResponse = true)
{
    $curl = curl_init();
    switch ($method)
    {
        case "POST":
            curl_setopt($curl, CURLOPT_POST, 1);
            if ($data)
                curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
            break;
        case "PUT":
            curl_setopt($curl, CURLOPT_PUT, 1);
            break;
        default:
            if ($data)
                $url = sprintf("%s/%s", $url, implode('/', $data));
    }
    $header = array('Content-Type: application/json');
    if($bearerToken)
    	$header[] = 'Authorization: Bearer ' . $bearerToken;
    curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
    curl_setopt($curl, CURLOPT_URL, $url);
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
    $result = curl_exec($curl);
    if($jsonResponse)
    	$result = json_decode($result,true);
    curl_close($curl);
    return $result;
}

function isValidDate($date, $format = 'Y-m-d')
{
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}

function formatBytes($bytes, $precision = 2) { 
    $units = array('B', 'KB', 'MB', 'GB', 'TB'); 
    $bytes = max($bytes, 0); 
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024)); 
    $pow = min($pow, count($units) - 1); 
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow]; 
} 

function balanceTags($text) {
    $tagstack  = array();
    $stacksize = 0;
    $tagqueue  = '';
    $newtext   = '';
    $single_tags = array( 'area', 'base', 'basefont', 'br', 'col', 'command', 'embed', 'frame', 'hr', 'img', 'input', 'isindex', 'link', 'meta', 'param', 'source' );
    $nestable_tags = array( 'blockquote', 'div', 'object', 'q', 'span' );
    $text = str_replace( '< !--', '<    !--', $text );
    $text = preg_replace( '#<([0-9]{1})#', '&lt;$1', $text );
    $tag_pattern = (
        '#<' . // Start with an opening bracket.
        '(/?)' . // Group 1 - If it's a closing tag it'll have a leading slash.
        '(' . // Group 2 - Tag name.
            // Custom element tags have more lenient rules than HTML tag names.
            '(?:[a-z](?:[a-z0-9._]*)-(?:[a-z0-9._-]+)+)' .
                '|' .
            // Traditional tag rules approximate HTML tag names.
            '(?:[\w:]+)' .
        ')' .
        '(?:' .
            // We either immediately close the tag with its '>' and have nothing here.
            '\s*' .
            '(/?)' . // Group 3 - "attributes" for empty tag.
                '|' .
            // Or we must start with space characters to separate the tag name from the attributes (or whitespace).
            '(\s+)' . // Group 4 - Pre-attribute whitespace.
            '([^>]*)' . // Group 5 - Attributes.
        ')' .
        '>#' // End with a closing bracket.
    );
 
    while ( preg_match( $tag_pattern, $text, $regex ) ) {
        $full_match        = $regex[0];
        $has_leading_slash = ! empty( $regex[1] );
        $tag_name          = $regex[2];
        $tag               = strtolower( $tag_name );
        $is_single_tag     = in_array( $tag, $single_tags, true );
        $pre_attribute_ws  = isset( $regex[4] ) ? $regex[4] : '';
        $attributes        = trim( isset( $regex[5] ) ? $regex[5] : $regex[3] );
        $has_self_closer   = '/' === substr( $attributes, -1 );
 
        $newtext .= $tagqueue;
 
        $i = strpos( $text, $full_match );
        $l = strlen( $full_match );
 
        // Clear the shifter.
        $tagqueue = '';
        if ( $has_leading_slash ) { // End tag.
            // If too many closing tags.
            if ( $stacksize <= 0 ) {
                $tag = '';
                // Or close to be safe $tag = '/' . $tag.
 
                // If stacktop value = tag close value, then pop.
            } elseif ( $tagstack[ $stacksize - 1 ] === $tag ) { // Found closing tag.
                $tag = '</' . $tag . '>'; // Close tag.
                array_pop( $tagstack );
                $stacksize--;
            } else { // Closing tag not at top, search for it.
                for ( $j = $stacksize - 1; $j >= 0; $j-- ) {
                    if ( $tagstack[ $j ] === $tag ) {
                        // Add tag to tagqueue.
                        for ( $k = $stacksize - 1; $k >= $j; $k-- ) {
                            $tagqueue .= '</' . array_pop( $tagstack ) . '>';
                            $stacksize--;
                        }
                        break;
                    }
                }
                $tag = '';
            }
        } else { // Begin tag.
            if ( $has_self_closer ) { // If it presents itself as a self-closing tag...
                // ...but it isn't a known single-entity self-closing tag, then don't let it be treated as such
                // and immediately close it with a closing tag (the tag will encapsulate no text as a result).
                if ( ! $is_single_tag ) {
                    $attributes = trim( substr( $attributes, 0, -1 ) ) . "></$tag";
                }
            } elseif ( $is_single_tag ) { // Else if it's a known single-entity tag but it doesn't close itself, do so.
                $pre_attribute_ws = ' ';
                $attributes      .= '/';
            } else { // It's not a single-entity tag.
                // If the top of the stack is the same as the tag we want to push, close previous tag.
                if ( $stacksize > 0 && ! in_array( $tag, $nestable_tags, true ) && $tagstack[ $stacksize - 1 ] === $tag ) {
                    $tagqueue = '</' . array_pop( $tagstack ) . '>';
                    $stacksize--;
                }
                $stacksize = array_push( $tagstack, $tag );
            }
 
            // Attributes.
            if ( $has_self_closer && $is_single_tag ) {
                // We need some space - avoid <br/> and prefer <br />.
                $pre_attribute_ws = ' ';
            }
 
            $tag = '<' . $tag . $pre_attribute_ws . $attributes . '>';
            // If already queuing a close tag, then put this tag on too.
            if ( ! empty( $tagqueue ) ) {
                $tagqueue .= $tag;
                $tag       = '';
            }
        }
        $newtext .= substr( $text, 0, $i ) . $tag;
        $text     = substr( $text, $i + $l );
    }
 
    // Clear tag queue.
    $newtext .= $tagqueue;
 
    // Add remaining text.
    $newtext .= $text;
 
    while ( $x = array_pop( $tagstack ) ) {
        $newtext .= '</' . $x . '>'; // Add remaining tags to close.
    }
 
    // WP fix for the bug with HTML comments.
    $newtext = str_replace( '< !--', '<!--', $newtext );
    $newtext = str_replace( '<    !--', '< !--', $newtext );
    return $newtext;
}

function convertDataUri($html) {
	if($html == '')
		return '';
	$images = get_images($html);
	$directory = rtrim(DIR_FILES . '/data/');
	if (!is_dir($directory)) {
		mkdir($directory,0777,true);
	}
	foreach($images as $image) {
		if(!isset($image['attrs']['src']) || $image['attrs']['src'] == '' || substr($image['attrs']['src'], 0, 4) != 'data')
			continue;
		$srcParts = explode(',', $image['attrs']['src']);
		if(count($srcParts) < 2)
			continue;
		$content = base64_decode(str_replace(' ', '+', $srcParts[1]));
		$info = getimagesizefromstring($content);
		if(empty($info))
			continue;
		$filename = date('YmdHis') . '_' . str_replace(' ','_',(isset($image['attrs']['data-filename']) ? $image['attrs']['data-filename'] : 'dropped_image.' . getExtensionFromMime($info['mime'])));
		file_put_contents($directory . $filename, $content);
		$html = str_replace($image['html'], '<img src="' . HTTP_FILES . '/data/' . $filename . '" ' . (isset($image['attrs']['style']) ? 'style="' . $image['attrs']['style'] . '"' : '') . '>', $html);
	}
	return $html;
}

function get_images($html_string)
{
    $images = array();
    preg_match_all('/<img[^>]+>/', $html_string, $image_matches, PREG_SET_ORDER);
    foreach ($image_matches as $image_match)
    {
        $image  = array('html' => $image_match[0],'attrs' => array());
        $image_attr_matches = array();
        preg_match_all('/(src|data-filename|style)="([^"]*)"/i', $image_match[0], $image_attr_matches, PREG_SET_ORDER);
        foreach ($image_attr_matches as $image_attr)
        {
            $image['attrs'][$image_attr[1]] = $image_attr[2];
        }
        $images[] = $image;
    }
    return $images;
}

function resize_image($file,$width = 0, $height = 0, $proportional = false, $quality = 100,$grayscale = false) {
      
    if ( $height <= 0 && $width <= 0 ) return false;
    if ( $file === null && !file_exists($file)) return false;

    # Setting defaults and meta
    $info                         = getimagesize($file);
    $image                        = '';
    $final_width                  = 0;
    $final_height                 = 0;
    list($width_old, $height_old) = $info;
	$cropHeight = $cropWidth = 0;

    # Calculating proportionality
    if ($proportional) {
      if      ($width  == 0)  $factor = $height/$height_old;
      elseif  ($height == 0)  $factor = $width/$width_old;
      else                    $factor = min( $width / $width_old, $height / $height_old );

      $final_width  = round( $width_old * $factor );
      $final_height = round( $height_old * $factor );
    }
    else {
      $final_width = ( $width <= 0 ) ? $width_old : $width;
      $final_height = ( $height <= 0 ) ? $height_old : $height;
	  $widthX = $width_old / $width;
	  $heightX = $height_old / $height;
	  
	  $x = min($widthX, $heightX);
	  $cropWidth = ($width_old - $width * $x) / 2;
	  $cropHeight = ($height_old - $height * $x) / 2;
    }

    # Loading image to memory according to type
    switch ($info[2]) {
      case IMAGETYPE_JPEG:  $image = imagecreatefromjpeg($file);  break;
      case IMAGETYPE_GIF:   $image = imagecreatefromgif($file);  break;
      case IMAGETYPE_PNG:   $image = imagecreatefrompng($file);  break;
      default: return false;
    }
    
    # Making the image grayscale, if needed
    if ($grayscale) {
      imagefilter($image, IMG_FILTER_GRAYSCALE);
    }    
    
    # This is the resizing/resampling/transparency-preserving magic
    $image_resized = imagecreatetruecolor( $final_width, $final_height );
    if ( ($info[2] == IMAGETYPE_GIF) || ($info[2] == IMAGETYPE_PNG) ) {
      $transparency = imagecolortransparent($image);
      $palletsize = imagecolorstotal($image);

      if ($transparency >= 0 && $transparency < $palletsize) {
        $transparent_color  = imagecolorsforindex($image, $transparency);
        $transparency       = imagecolorallocate($image_resized, $transparent_color['red'], $transparent_color['green'], $transparent_color['blue']);
        imagefill($image_resized, 0, 0, $transparency);
        imagecolortransparent($image_resized, $transparency);
      }
      elseif ($info[2] == IMAGETYPE_PNG) {
        imagealphablending($image_resized, false);
        $color = imagecolorallocatealpha($image_resized, 0, 0, 0, 127);
        imagefill($image_resized, 0, 0, $color);
        imagesavealpha($image_resized, true);
      }
    }
    imagecopyresampled($image_resized, $image, 0, 0, $cropWidth, $cropHeight, $final_width, $final_height, $width_old - 2 * $cropWidth, $height_old - 2 * $cropHeight);
	
	$filename = basename($file);
	$ext = pathinfo($file, PATHINFO_EXTENSION);
	$output = str_replace($filename, str_replace('.' . $ext, '-thumb.' . $ext, $filename), $file);
    
    # Writing image according to type to the output destination and image quality
    switch ($info[2]) {
      case IMAGETYPE_GIF:   imagegif($image_resized, $output);    break;
      case IMAGETYPE_JPEG:  imagejpeg($image_resized, $output, $quality);   break;
      case IMAGETYPE_PNG:
        $quality = 9 - (int)((0.9*$quality)/10.0);
        imagepng($image_resized, $output, $quality);
        break;
      default: return false;
    }

    return true;
}

function product_image($img, $dimension) {
	$sizes = array('s' => 36,'m' => 64,'l' => 165);
	$size = '';
	if(isset($sizes[$dimension]))
		$size = $sizes[$dimension];
    if($img == '' || !file_exists(DIR_INVENTORY_FILES . $img))
    	$img = 'missing.png';
    return '<img src="' . HTTP_INVENTORY_FILES . $img . '" style="display:block;margin:auto;' . ($size != '' ? 'max-width:' . $size . 'px;height:' . $size . 'px;' : '') . '" />';
}

function generatePdf($html,$destination = '',$bWatermark = false) {
	$options = new \Dompdf\Options();
	$options->set('isRemoteEnabled', true);
    $dompdf = new Dompdf\Dompdf($options);
    $dompdf->set_paper('letter', 'landscape');
    $dompdf->load_html($html);
    $dompdf->render();
    if($bWatermark) {
    	$canvas = $dompdf->getCanvas(); 
		$w = $canvas->get_width(); 
		$h = $canvas->get_height(); 
		$imageURL = HTTP_IMAGE . 'short_logo.png'; 
		$imgWidth = 150; 
		$imgHeight = 150; 
		$canvas->set_opacity(.03); 
		$x = (($w - $imgWidth)/2); 
		$y = (($h - $imgHeight)/2); 
		$canvas->image($imageURL, $x, $y, $imgWidth, $imgHeight); 
    }
    if($destination != '')
    	file_put_contents($destination, $dompdf->output());
    else
    	$dompdf->stream('file.pdf',array('Attachment' => false));
}

function generateExcelFile($sheets,$name,$download = false,$directory = '') {
	$reader = new \PhpOffice\PhpSpreadsheet\Reader\Html();
	$spreadsheet = null;
	$i = 0;
	$titles = array();
	foreach($sheets as $title => $sSheet) {
		$titles[$i] = substr(ucwords(str_replace('_', ' ', $title)),0,30);
		$reader->setSheetIndex($i++);
		$spreadsheet = $reader->loadFromString($sSheet,$spreadsheet);
	}
	$writer = \PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, 'Xlsx');
	foreach ($spreadsheet->getWorksheetIterator() as $worksheet) {
		$index = $spreadsheet->getIndex($worksheet);
	    $spreadsheet->setActiveSheetIndex($index);
	    $sheet = $spreadsheet->getActiveSheet();
	    if(isset($titles[$index]))
	    	$sheet->setTitle($titles[$index]);
	    foreach ($sheet->getColumnIterator() as $column) {
		    $sheet->getColumnDimension($column->getColumnIndex())->setAutoSize(true);
		}
	}
	if($download) {
		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header('Content-Disposition: attachment; filename="' . $name . '.xlsx"');
		$writer->save('php://output');
	}
	else {
		$directory = rtrim(DIR_FILES . '/' . str_replace('../', '', $directory), '/');
		if (!is_dir($directory)) {
			mkdir($directory,0777,true);
		}
		$name .= '_' . date('YmdHis');
		$writer->save($directory . '/' . $name . '.xlsx');
	}
	return $name . '.xlsx';
}

function getExtensionFromMime($mime) {
	$types = array(
        'image/bmp'	=> 'bmp',
        'image/x-bmp' => 'bmp',
        'image/x-bitmap' => 'bmp',
        'image/x-xbitmap' => 'bmp',
        'image/x-win-bitmap' => 'bmp',
        'image/x-windows-bmp' => 'bmp',
        'image/ms-bmp' => 'bmp',
        'image/x-ms-bmp' => 'bmp',
        'image/gif' => 'gif',
        'image/x-icon' => 'ico',
        'image/x-ico' => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
        'image/jpx'	=> 'jp2',
        'image/jpm' => 'jp2',
        'image/jpeg' => 'jpg',
        'image/pjpeg' => 'jpeg',
        'image/png' => 'png',
        'image/x-png' => 'png',
        'image/webp' => 'webp'
	);
	return isset($types[$mime]) ? $types[$mime] : '';
}

function initials($str) {
    $ret = '';
    $words = explode(' ', $str);
    foreach ($words as $word)
        $ret .= strtoupper($word[0]);
    return $ret;
}

function isGUID($str) {
	return preg_match('/^\{?[A-Za-z0-9]{8}-[A-Za-z0-9]{4}-[A-Za-z0-9]{4}-[A-Za-z0-9]{4}-[A-Za-z0-9]{12}\}?$/', $str);
}

function formatMinutes($time, $format = '%02d:%02d') {
    if ($time < 1) {
        return;
    }
    $hours = floor($time / 60);
    $minutes = ($time % 60);
    return sprintf($format, $hours, $minutes);
}

function generateGUID()
{
    if(function_exists('com_create_guid') === true)
        return trim(com_create_guid(), '{}');
    return sprintf('%04X%04X-%04X-%04X-%04X-%04X%04X%04X', mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(16384, 20479), mt_rand(32768, 49151), mt_rand(0, 65535), mt_rand(0, 65535), mt_rand(0, 65535));
}

function encryptParticipantOrder($obj){
    return urlencode(base64_encode(openssl_encrypt($obj, ENCRYPT_SYSTEM, PARTICIPANT_SESSION_NAME, 0, ENCRYPT_KEY)));
}

?>