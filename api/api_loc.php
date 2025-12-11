<?php

ob_start();
echo "OK";
header("Connection: close");
header("Content-length: " . (string)ob_get_length());
ob_end_flush();

if (!isset($_GET["imei"])) {
    die;
}

chdir('../server');
include('s_insert.php');

$loc = [];

$loc['imei'] = $_GET["imei"];
$loc['protocol'] = $_GET["protocol"];
$loc['net_protocol'] = '';
$loc['ip'] = '';
$loc['port'] = '';
$loc['dt_server'] = gmdate("Y-m-d H:i:s");
$loc['dt_tracker'] = gmdate("Y-m-d H:i:s");

if (@$_GET["protocol"] != "") {
    $loc['protocol'] = $_GET["protocol"];
} else {
    $loc['protocol'] = "api_loc";
}


if (@$_GET["dt"] != "") {
    $loc['dt_tracker'] = $_GET["dt"];
}

$loc['lat'] = @$_GET["lat"];
$loc['lng'] = @$_GET["lng"];
$loc['altitude'] = @$_GET["altitude"];
$loc['angle'] = @$_GET["angle"];
$loc['speed'] = @$_GET["speed"];
$loc['loc_valid'] = @$_GET["loc_valid"];
$loc['params'] = @$_GET["params"];
$loc['event'] = @$_GET["event"];

if (@$_GET["deviceId"] != "") {
    $loc['deviceId'] = @$_GET["deviceId"];
}

$loc['params'] = paramsToArray(@$loc['params']);

if ($loc["loc_valid"] == 1) {
    insert_db_loc($loc);
} else if ($loc["loc_valid"] == 0) {
    insert_db_noloc($loc);
}

mysqli_close($ms);
die;
