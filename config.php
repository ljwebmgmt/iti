<?php
header('Access-Control-Allow-Origin: *');
header("Access-Control-Expose-Headers: Content-Length, X-JSON");
header("Access-Control-Allow-Methods: GET, POST, PATCH, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: *");
ini_set("auto_detect_line_endings", true);
ini_set('upload_max_filesize', '100M');
ini_set('post_max_size', '100M');
ini_set('max_input_time', 9000);
ini_set('max_execution_time', 9000);
ini_set('memory_limit','2G');
error_reporting(E_ERROR);
set_time_limit(0);
date_default_timezone_set('America/Los_Angeles');

require_once __DIR__ . '/vendor/Slim/Slim.php';
require_once __DIR__ . '/vendor/Paris/Validator.php';
require_once __DIR__ . '/vendor/Paris/idiorm.php';
require_once __DIR__ . '/vendor/Paris/paris.php';
require_once __DIR__ . '/vendor/PHPMailer/class.phpmailer.php';
require_once __DIR__ . '/vendor/CHtml.php';
require_once __DIR__ . '/vendor/dompdf/autoload.inc.php';
require_once __DIR__ . '/vendor/PhpSpreadsheet/autoloader.php';
require_once __DIR__ . '/vendor/ZipStream/autoloader.php';
require_once __DIR__ . '/vendor/MyCLabs/Enum.php';
require_once __DIR__ . '/lib/Setting.php';
require_once __DIR__ . '/lib/DTHelper.php';
require_once __DIR__ . '/vendor/phpseclib/sftpData.php';

define("DB_USER", getenv('DB_USER') ?: 'root'); 
define("DB_PASS", getenv('DB_PASS') ?: 'root');
define("DB_NAME", getenv('DB_NAME') ?: 'iti');
define("DB_HOST",'localhost');
define("PARTICIPANT_DB_NAME", getenv('PARTICIPANT_DB_NAME') ?: 'iti_participant');
define("INSTANCE_NAME", getenv('CLOUD_SQL_CONNECTION_NAME'));
if (isset($_SERVER['GAE_ENV'])) {
    $dsn = "mysql:unix_socket=/cloudsql/" . INSTANCE_NAME . ";dbname=" . DB_NAME;
    $dsn_participant = "mysql:unix_socket=/cloudsql/" . INSTANCE_NAME . ";dbname=" . PARTICIPANT_DB_NAME;
} else {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME;
    $dsn_participant = "mysql:host=" . DB_HOST . ";dbname=" . PARTICIPANT_DB_NAME;
}
ORM::configure($dsn);
ORM::configure('username', DB_USER);
ORM::configure('password', DB_PASS);
ORM::configure('return_result_sets', true);
ORM::configure($dsn_participant,null,'participant');
ORM::configure('username', DB_USER,'participant');
ORM::configure('password', DB_PASS,'participant');
ORM::configure('return_result_sets', true,'participant');
ORM::configure('driver_options', array(PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8'),'participant');

\Slim\Slim::registerAutoloader();

$app = new \Slim\QSlim(array(
    'view' => '\Slim\LayoutView',
    'layout' => 'layout.php'
        ));

$app->add(new \Slim\Middleware\CsrfGuard());

$app->siteConfig = function(){
	return new SiteConfig();
};

require_once 'lib/CommonHelper.php';
require_once 'lib/Hooks.php';
