<?php

function isSecure() {
    return
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || $_SERVER['SERVER_PORT'] == 443
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] == 'https');
}

define("__DIRNAME__", __DIR__);
define('MAIN_DIR',  '/');
define('HTTP_MAIN', $_SERVER['HTTP_HOST'] . MAIN_DIR);
define('HTTP_IMAGE', (isSecure() ? 'https' : 'http') . '://' . HTTP_MAIN . 'assets/img/');
define('HTTP_MAIN_SERVER', (isSecure() ? 'https' : 'http') . '://' . HTTP_MAIN);
define('DIR_FILES',__DIRNAME__  . '/assets/files');
define('HTTP_FILES',(isSecure() ? 'https' : 'http') . '://' . HTTP_MAIN . 'assets/files');
define('FILES_PATH','assets/files');
define('LOG_FILES',__DIRNAME__  . '/log');
define('HTTP_LOG',(isSecure() ? 'https' : 'http') . '://' . HTTP_MAIN . 'log/');
define('SESSION_NAME', 'ITI');
define('LOCAL_ENVIRONMENT',0);
define('API_URL','https://learn.iti.com/incoming/v2/');
define('API_KEY','mz5eg0vtinrdturwmv75lw44vl7n8ze6');
define('TRANSCRIPT_URL', 'https://transcript.iti.com/');
define("PARTICIPANT_SESSION_NAME", 'ITI_WEB');
define("ENCRYPT_KEY", '1234517898012121');
define("ENCRYPT_SYSTEM", 'AES-128-CTR');
define('PARTICIPANT_WEB_URL','https://participant.iti.com/');