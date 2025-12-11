<?php

require_once(__DIR__ . '/../init.php');
require_once(__DIR__ . '/../func/fn_common.php');
require_once(__DIR__ . '/../tools/gc_func.php');

global $ms;


function auth()
{
    $clientId = 'y6gTdSGGkVzFI5Mdu6IGotJhTAvIjTmh';
    $clientSecret = 'MMh1gVXzakZ2GEYZ';

    $curl = curl_init();

    curl_setopt_array($curl, [
        CURLOPT_URL => 'https://apiservices.balady.gov.sa/oauth/v1/token',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/x-www-form-urlencoded',
            'Authorization: Basic ' . base64_encode($clientId . ':' . $clientSecret),
        ],
    ]);

    $response = curl_exec($curl);
    curl_close($curl);
    $data = json_decode($response, true);

    if (isset($data['access_token'])) {
        return $data['access_token'];
    } else {
        throw new Exception('auth_failed: ' . $response);
    }
}

$auth = '';

if (empty($auth)) {
    $auth = auth();
}


$q = "SELECT imei,lat,lng,speed,altitude,accuracy,params, dt_server, dt_tracker, plate_number FROM gs_objects WHERE gs_objects.imei IN (863540061886785)";
$r = mysqli_query($ms, $q);
$result = [];
$params = [];

while ($row = mysqli_fetch_array($r)) {

    $params = json_decode($row['params'], 1);

    $result[] = [
        'iMEI' => $row['imei'],
        'latitude' => (double)$row['lat'],
        'longitude' => (double)$row['lng'],
        'movementTime' => $row['dt_server'],
        'priority' => (int)$params['io11000'] ?? 0,
        'altitude' => (int)$row['altitude'],
        'angle' => (int)$row['angle'] ?? 0,
        'speed' => (int)$row['speed'] ?? 0,
        'movement' => (int)$params['io240'] ?? 0,
        'digitalInput1' => (int)$params['io239'] ?? 0,
        'analogInput1' => (int)$params['io9'] ?? 0,
        'ignition' => (int)$params['io239'] ?? 0,
        'distance' => (double)$params['io134'] ?? 0,
        'totalDistance' => (double)$row['odometer'],
        'greenDrivingType' => (int)$params['io253'] ?? 0,
        'eventId' => 0,
        'tag' => $params['io78'] ?? "",
        'lastTag' => $params['io78'] ?? "",
        'wasteCollectionTime' => $row['dt_tracker'],
        'wasteLatitude' => (double)$row['lat'],
        'wasteLongitude' => (double)$row['lng'],
        'grossWeight' => (int)$params['io9'] ?? 0,
        'eD0' => 0,
        'eD1' => 0,
        'input1' => (int)$params['io1'] ?? 0,
        'input2' => (int)$params['io2'] ?? 0,
        'input3' => (int)$params['io3'] ?? 0,
        'input4' => (int)$params['io4'] ?? 0,
        'input5' => (int)$params['io5'] ?? 0,
        'plateNumber' => $row['plate_number'],
    ];
}


$curl = curl_init();

curl_setopt_array($curl, [
    CURLOPT_URL => 'https://apiservices.balady.gov.sa/v1/madinati-construction-services/vehicles-tracking',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_ENCODING => '',
    CURLOPT_MAXREDIRS => 10,
    CURLOPT_TIMEOUT => 0,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($result),
    CURLOPT_HTTPHEADER => [
        'Authorization: Bearer ' . $auth,
        'Content-Type: application/json',
    ],
]);

$response = curl_exec($curl);

curl_close($curl);

echo $response;
