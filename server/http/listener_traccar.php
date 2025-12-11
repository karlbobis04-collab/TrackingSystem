<?php

ob_start();
echo "OK";
header("Content-length: " . (string)ob_get_length());
ob_end_flush();

chdir('../');
include('s_insert.php');

$raw_data = json_decode(file_get_contents("php://input"), true);
$position = $raw_data['position'];
$device = $raw_data['device'];
$posAttr = [];
$eventVal = "";
$data = [];

if ($position && is_array($position['attributes'])) {
    foreach ($position['attributes'] as $key => $value) {
        if (is_bool($value)) {
            $posAttr[$key] = $value ? "1" : "0";
        } else {
            $posAttr[$key] = (string)$value;
        }

        if ($key === "alarm") {
            $eventVal = $posAttr[$key];
        }
    }
}

$factor = 1.852;
$speedVal = $position['speed'] * $factor;

if ($position['valid']) {
    $data = [
        "op" => "loc",
        "imei" => $device['uniqueId'],
        "lat" => (string)$position['latitude'],
        "lng" => (string)$position['longitude'],
        "altitude" => (string)$position['altitude'],
        "speed" => (string)$speedVal,
        "angle" => (string)$position['course'],
        "protocol" => $position['protocol'],
        "net_protocol" => "tcp",
        "params" => json_encode($posAttr),
        "loc_valid" => "1",
        "event" => $eventVal,
        "ip" => "",
        "port" => "",
        "deviceId" => (string)$device['id'],
        "dt_tracker" => $position['deviceTime'],
    ];
} else {
    $data = [
        "op" => "noloc",
        "imei" => $device['uniqueId'],
        "protocol" => $position['protocol'],
        "net_protocol" => "tcp",
        "params" => json_encode($posAttr),
        "event" => $eventVal,
        "ip" => "",
        "port" => "",
        "deviceId" => (string)$device['id'],
    ];
}

$loc = $data;

if (!isset($loc["imei"])) {
    die;
}

$loc['dt_server'] = gmdate("Y-m-d H:i:s");
$loc['params'] = paramsToArray($loc['params']);

if (@$loc["op"] == "loc") {
    insert_db_loc($loc);
} else if (@$loc["op"] == "noloc") {
    insert_db_noloc($loc);
} else if (@$loc["op"] == "imgloc") {
    insert_db_imgloc($loc);
}

mysqli_close($ms);
die;
