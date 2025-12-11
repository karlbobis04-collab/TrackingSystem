<?php

require_once(__DIR__ . '/../init.php');
require_once(__DIR__ . '/../func/fn_common.php');
require_once(__DIR__ . '/../tools/gc_func.php');

global $ms, $mstest;

$q = "SELECT imei, lat, lng, speed, altitude, dt_tracker, params FROM gs_objects WHERE imei IN (
        359632105515909,
        359632106555193,
        359632106704569,
        866907058861575,
        359632105964909,
        359632107157692,
        359632105378548,
        866907059145895,
        359632107249663,
        359632105495599,
        359632105602913,
        866344051899412,
        866907059145796,
        352625690513104,
        359632105999335,
        359632105512740,
        359632105550385,
        359632105960923
    )";

$r = mysqli_query($ms, $q);

$objects = [];
$logFile = __DIR__ . '/data/afaqi_log_' . date('Y-m-d') . '.txt';

while ($row = mysqli_fetch_assoc($r)) {
    $params = json_decode($row['params'], true);
    $paramsToSend = is_array($params) ? array_map('strval', $params) : [];
    $paramsToSend['sat'] = isset($params['sat']) ? (string)$params['sat'] : "0";

    $data = [
        "deviceid" => (string)$row['imei'],
        "timestamp" => (string)strtotime($row['dt_tracker']), // Текущее время в Unix timestamp
        "lat" => (string)$row['lat'],
        "lon" => (string)$row['lng'],
        "location" => "{$row['lat']},{$row['lng']}",
        "speed" => (string)$row['speed'],
        "bearing" => "0",
        "altitude" => (string)$row['altitude'],
        "accuracy" => isset($params['gpslev']) ? (string)$params['gpslev'] : "0",
        "batt" => isset($params['power']) ? (string)$params['power'] : "0",
        "hdop" => "0",
        "sat" => isset($params['sat']) ? (string)$params['sat'] : "0",
        "acc" => isset($params['acc']) ? (string)$params['acc'] : "0",
        "params" => $paramsToSend,
    ];
    $json_data = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    $ch = curl_init('http://212.70.49.110:12054/');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Accept: application/json',
        'charset=utf-8',
    ]);

    $response = curl_exec($ch);
    $http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $logEntry = sprintf("[%s] Request: %s\n[%s] Response status: %s\n\n",
        date('Y-m-d H:i:s'),
        $json_data,
        date('Y-m-d H:i:s'),
        $http_status
    );
    file_put_contents($logFile, $logEntry, FILE_APPEND);
}
