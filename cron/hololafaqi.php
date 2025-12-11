<?php

require_once(__DIR__ . '/../init.php');
require_once(__DIR__ . '/../func/fn_common.php');
require_once(__DIR__ . '/../tools/gc_func.php');

global $ms, $mstest;

$q = "SELECT imei, lat, lng, speed, altitude, dt_tracker, params FROM gs_objects WHERE imei IN (
        359632103665482,
        359632104748071,
        359632104531675,
        359632103960529,
        359632104173700,
        359632105764135,
        359632105216581,
        359632105651035,
        359632108008027,
        359632105643321,
        359632105643404,
        359632100076576,
        359632103826266,
        866344055896547,
        359632104652802,
        359632102254122,
        359632107900299,
        359632107764133,
        359632106808238,
        359632107900356,
        359632105768904,
        866907058159533,
        357073296401686,
        359632105278649,
        359632100818415,
        359632107804897,
        359632100096277,
        359632107635101,
        359632107648971,
        359632107753532,
        359632107764174,
        359632100811584,
        359632102136444,
        359632105383399,
        359632104173635,
        359632107877521,
        359632102282628,
        359632105649138,
        359632104531816,
        359632103730039,
        359632103883788,
        359632103955404,
        359632107979772,
        359632103959190,
        359632104776486,
        359632104748063,
        359632107189232,
        359632104103426,
        359632100093555,
        359632104173684,
        359632105278631,
        359632104019994,
        359632103955495,
        359632104215931,
        359632104014714,
        359632104066383,
        359632107765569,
        359632103863103,
        359632104173726,
        359632104066359,
        864454076791080,
        359632105288929,
        359632102304844,
        359632107773803,
        359632106549030,
        359632100819454,
        359632100096293
    )";

$r = mysqli_query($ms, $q);

$objects = [];
$logFile = __DIR__ . '/data/hololafaqi_log_' . date('Y-m-d') . '.txt';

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
