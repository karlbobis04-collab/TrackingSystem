<?
// ############################################################
// All listed setting can be changed only by editing this file
// Other settings can be changed from CPanel/Manage server
// ############################################################

$gsValues['VERSION_ID'] = 3240;
$gsValues['VERSION'] = '3.24';

$gsValues['HTTP_MODE'] = 'http'; // options: http/https

// lock admin to IP addresses, example $gsValues['ADMIN_IP'] = '127.0.0.1,222.222.222.222,333.333.333.333';
$gsValues['ADMIN_IP'] = '';

// log out admin user if IP changes during active session, provides additional security from session stealing
$gsValues['ADMIN_IP_SESSION_CHECK'] = false; // options: false/true

$gsValues['SERVER_IP'] = '127.0.0.1'; // used only as information in CPanel

// multi server login
$gsValues['MULTI_SERVER_LOGIN'] = false; // options: false/true
$gsValues['MULTI_SERVER_LIST'] = array('' => '');

$gsValues['OBJECT_LIMIT'] = 0; // options: 0 means no limit, number sets limit
$gsValues['LOCATION_FILTER'] = true; // options: false/true
$gsValues['CURL'] = false; // options: false/true

// path to root of web application
// if application is installed not in root folder of web server, then folder name must be added, for example we install it in track folder: $_SERVER['DOCUMENT_ROOT'].'/track';
// very often web servers have no $_SERVER['DOCUMENT_ROOT'] set at all, then direct path should be used, for example c:/wamp/www or any other leading to www or public_html folder
$gsValues['PATH_ROOT'] = $_SERVER['DOCUMENT_ROOT'];
// url to root of web application, example: $gsValues['URL_ROOT'] = 'YOUR_DOMAIN/track';
$gsValues['URL_ROOT'] = 'http://20.172.195.226';

// hardware key, should be same as in GPS-Server.exe
$gsValues['HW_KEY'] = '';

// connection to MySQL database
$gsValues['DB_HOSTNAME'] = '127.0.0.1'; // database host
$gsValues['DB_PORT']     = '3306'; // database host
$gsValues['DB_NAME']         = 'gpsserver'; // database name
$gsValues['DB_USERNAME'] = 'root'; // database user name
$gsValues['DB_PASSWORD'] = ''; // database password

// connection to ClickHouse database (optional, uncomment and configure if needed)
$gsValues['CLICKHOUSE_HOST'] = '127.0.0.1'; // ClickHouse server host
$gsValues['CLICKHOUSE_PORT'] = '8123'; // ClickHouse HTTP port (default: 8123)
$gsValues['CLICKHOUSE_USERNAME'] = 'default'; // ClickHouse username
$gsValues['CLICKHOUSE_PASSWORD'] = ''; // ClickHouse password
$gsValues['CLICKHOUSE_DATABASE'] = 'default'; // ClickHouse database name
$gsValues['CLICKHOUSE_TIMEOUT'] = 30; // Connection timeout in seconds
$gsValues['CLICKHOUSE_DEBUG'] = false; // Enable debug logging (options: false/true)

// error_reporting(E_ERROR | E_PARSE);
