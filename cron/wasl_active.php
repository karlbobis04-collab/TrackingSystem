<?php

exit(0);

require_once (__DIR__ . '/../init.php');
require_once (__DIR__ . '/../func/fn_common.php');
require_once (__DIR__ . '/../tools/gc_func.php');

global $ms, $mstest;

$q = "SELECT * FROM gs_objects WHERE referenceKey IS NOT NULL AND active LIKE 'true'";
$r = mysqli_query($ms, $q);
$locations = [];
$limitCounter = 0;

while($row=mysqli_fetch_array($r))
{
    if (count($locations[$limitCounter]) >= 1000) {
        $limitCounter++;
    }

    if (!isset($locations[$limitCounter])) {
        $locations[$limitCounter] = [];
    }
    if ($row['dt_server'] != "0000-00-00 00:00:00") {
        $locations[$limitCounter][] = prepareObjectWithImei($row);
    }
}

for($i = 0; $i < count($locations); $i++) {
    sendDataToWasl($locations[$i]);
}

function prepareObjectWithImei($object)
{
    $sensorWeight = getSensorFromName($object['imei'], 'weight');

    $weight = getSensorValue(json_decode($object['params'], 1), $sensorWeight[0]);
    $date = new DateTime($object['dt_server'], new DateTimeZone('UTC'));
    $dateTime = $date->format('Y-m-d\TH:i:s\Z');

    return [
        "imei" => $object['imei'],
        "referenceKey" => $object['referenceKey'],
        "driverReferenceKey" => null,
        "weight" => $weight['value'] ?? null,
        "latitude" => $object['lat'],
        "longitude" => $object['lng'],
        "velocity" => $object['speed'],
        "locationTime" => $dateTime,
        "vehicleStatus" => getStatusText($object),
        "address" => geocoderGetAddress($object['lat'], $object['lng']),
        "roleCode" => "T1",
    ];
}

//function recordData($data)
//{
//    global $ms;
//    $q = "INSERT INTO wasl_logs
//            ( imei, date, `state`, `request`, `response` )
//            VALUES ";
//
//    for ($i = 0; $i < count($data); $i++) {
//        if ($i != 0) {
//            $q = $q . ",";
//        }
//        $q .= "('" . $data[$i]['imei'] . "' , '" . $data[$i]['date'] . "' , '" . $data[$i]['state'] . "' , '" . $data[$i]['request'] . "' , '" . $data[$i]['response'] . "')";
//    }
//    var_dump($q);
//    mysqli_query($ms, $q);
//}

function recordData($data)
{
    global $ms;  // Предполагается, что $ms — это объект подключения к базе данных (mysqli)

    // Подготовка запроса с параметрами
    $stmt = mysqli_prepare($ms, "INSERT INTO wasl_logs (imei, date, `state`, `request`, `response`) VALUES (?, ?, ?, ?, ?)");

    if ($stmt === false) {
        die("Ошибка подготовки запроса: " . mysqli_error($ms));
    }

    // Пробегаемся по данным и вставляем каждую запись
    foreach ($data as $row) {
        // Экранируем данные для безопасной вставки
        $imei = $row['imei'];
        $date = $row['date'];
        $state = $row['state'];
        $request = json_encode($row['request']);  // JSON экранируется автоматически
        $response = json_encode($row['response']);  // Тоже экранируется

        // Привязываем параметры к подготовленному выражению
        mysqli_stmt_bind_param($stmt, "sssss", $imei, $date, $state, $request, $response);

        // Выполняем запрос
        if (!mysqli_stmt_execute($stmt)) {
            die("Ошибка выполнения запроса: " . mysqli_stmt_error($stmt));
        }
    }
//var_dump($stmt);
    // Закрываем подготовленное выражение
    mysqli_stmt_close($stmt);
}

function sendDataToWasl($locations)
{
    $records = [];
    $locationsClear = [];
    $cntLocations = count($locations);
    for ($i = 0; $i < $cntLocations; $i++) {

        $request = [
            "referenceKey" => $locations[$i]['referenceKey'],
            "driverReferenceKey" => $locations[$i]['driverReferenceKey'],
            "weight" => (float) $locations[$i]['weight'],
            "latitude" => $locations[$i]['latitude'],
            "longitude" => $locations[$i]['longitude'],
            "velocity" => (float) $locations[$i]['velocity'],
            "locationTime" => $locations[$i]['locationTime'],
            "vehicleStatus" => $locations[$i]['vehicleStatus'],
            "address" => (string) $locations[$i]['address'],
            "roleCode" => $locations[$i]['roleCode'],
        ];

        $records[] = [
            "imei" => $locations[$i]['imei'],
            "response" => "",
            "request" => json_encode([
                'vehicleLocations' => [$request],
                'activity' => "DEFAULT"
            ]),
            "date" => date("Y-m-d H:i:s"),
            "state" => $locations[$i]['vehicleStatus'],
        ];

        $locationsClear[] = $request;
    }


    $data = [
        'vehicleLocations' => $locationsClear,
        'activity' => "DEFAULT"
    ];
    // echo json_encode($data);
//    echo "<pre/>";
//    var_dump($data);

    $curl = curl_init();

    curl_setopt_array($curl, array(
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_URL => 'https://wasl.tga.gov.sa/api/tracking/v1/locations',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => json_encode($data),
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json',
            'x-api-key: 69182462-3265-40aa-94e8-ff239b79163b'
        ),
    ));
//    echo json_encode($data);
    $response = curl_exec($curl);

    if (curl_errno($curl))
    {
        echo 'cURL error: ' . curl_error($curl);
    }
    else
    {
        $http_status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
//        echo "<br/>";
//        echo $http_status;
//        echo json_encode($data);
//        var_dump($response);
        // echo json_encode($data);
    }

    for ($i = 0; $i < count($records); $i++) {
        $records[$i]["response"] = json_encode($response);
    }

    recordData($records);

    curl_close($curl);
}

function getStatusText($object)
{
    $params = json_decode($object['params'], 1);
    $sensorIgnition = getSensorFromType($object['imei'], 'acc');
    $ignition = getSensorValue($params, $sensorIgnition[0]);
    $ignitionValue = $ignition['value'];
    $sensorWeight = getSensorFromName($object['imei'], 'weight');
    $weight = getSensorValue(json_decode($object['params'], 1), $sensorWeight[0]);
    $weightValue = $weight['value'];

//    $ignitionValue = json_decode($object['params'], 1)['ignition'] ?? 0;

    $status = "PARKED_ENGINE_OFF";

    if ($object['speed'] > 5 && $ignitionValue == true) {
        $status = "MOVING";
    }

    if ($object['speed'] < 5 && $ignitionValue == true) {
        $status = "PARKED_ENGINE_ON";
    }

    if ($object['speed'] < 5 && $ignitionValue == false) {
        $status = "PARKED_ENGINE_OFF";
    }

    if (isset($params['io21']) && $params['io21'] == 0) {
        $status = "DEVICE_NO_SIGNAL";
    }

    if (isset($params['io66']) && $params['io66'] == 0) {
        $status = "DEVICE_NOT_WORKING";
    }

    if ($weightValue == 0) {
        $status = "TAMPER_WEIGHT";
    }

    if (isset($params['io247']) && $params['io247'] == 6) {
        $status = "ACCIDENT";
    }
//    var_dump($weightValue);
//    var_dump($object['imei']);
//    var_dump($status);
//    echo "<br/>";
    return $status;
}
