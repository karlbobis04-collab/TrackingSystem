<?php

require_once(__DIR__ . '/BaseClass.php');

class AmanaJeddah extends BaseClass
{
    private static $username = 'rmsexternal501';
    private static $password = '@PI$#&%Induct';
    private static $clientToken = '97730!$rms@*Sahab';
    private static $apiEndpoint = 'https://rms-madinati.alsahab.sa';
    private static $vehicles = [
        '860264059471780'
    ];

    private function getAuthToken()
    {
        $data = $this->getData();

        if (!isset($data['valid_to']) || $data['valid_to'] <= time()) {
            $authData = $this->auth();
            $data = array_merge($data, $authData);
            $this->saveData($this->getDatafilePath(), $data);
        }

        return $data['token'];
    }

    private function auth()
    {
        $curl = curl_init();
        $time = time();

        curl_setopt_array($curl, array(
            CURLOPT_URL => self::$apiEndpoint . "/api/users/TLAVL",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS =>'{
             "UserName": "' . self::$username . '",
             "Password": "' . self::$password . '",
             "ClientToken": "' . self::$clientToken . '"
            }',
            CURLOPT_HTTPHEADER => array(
                'Content-Type: application/json'
            ),
        ));

        $responseJson = curl_exec($curl);

        curl_close($curl);

        $response = json_decode($responseJson, 1);

        if ($response['loginStatus'] != 1) {
            Throw new \Exception('auth_failed');
        }

        return [
            'token' => $response['token'],
            'valid_to' => $time + 86400,
        ];
    }

    public function run()
    {
        $token = $this->getAuthToken();
        $data = [];

        $q = "SELECT * FROM gs_objects WHERE imei IN (" . implode(',', self::$vehicles) . ")";
        $r = mysqli_query($this->DB(), $q);
        while($row=mysqli_fetch_array($r))
        {
            $params = json_decode($row['params'], 1);
            $vehicle['imei'] = $row['imei'];
            $vehicle['movementTime'] = $row['engine_hours'];
            $vehicle['priority' ]= 1;
            $vehicle['longitude'] = $row['lng'];
            $vehicle['latitude'] = $row['lat'];
            $vehicle['altitude'] = $row['altitude'];
            $vehicle['angle'] = $row['angle'];
            $vehicle['speed'] = $row['speed'];
            $vehicle['movement'] = $row['active']; // ??
            $vehicle['digitalInput1'] = $params['ignition'] ?? 0; // ignition
            $vehicle['analogInput1'] = $params['io1'] ?? 0; //io1
            $vehicle['Ignition'] = $row['ignition'] ?? 0; // ignition
            $vehicle['Distance'] = $params['distance'] ?? 0;; //distance
            $vehicle['TotalDistance'] = $row['odometer'];
            $vehicle['GreenDrivingType'] = $params['greenDrivingType'] ?? 0;
            $vehicle['EventId'] = $params['eventId'] ?? 0;
            $vehicle['lastTag'] = $params['lastTag'] ?? 0;
            $vehicle['wasteCollectionTime'] = $params['wasteCollectionTime'] ?? 0;
            $vehicle['wasteLatitude'] = $params['wasteLatitude'] ?? 0;
            $vehicle['wasteLongitude'] = $params['wasteLongitude'] ?? 0;
            $vehicle['grossWeight'] = $params['grossWeight'] ?? 0;
            $vehicle['Ed0'] = $params['ed0'] ?? 0;
            $vehicle['Ed1'] = $params['ed1'] ?? 0;
            $vehicle['Input1'] = $params['input1'] ?? 0;
            $vehicle['Input2'] = $params['input2'] ?? 0;
            $vehicle['Input3'] = $params['input3'] ?? 0;
            $vehicle['Input4'] = $params['input4'] ?? 0;
            $vehicle['Input5'] = $params['input5'] ?? 0;
            $vehicle['plateNumber'] = $row['plate_number'];

            $data[] = $vehicle;
        }

        $this->sendRequest($data, $token);
        $this->writeToFile();
    }

    private function sendRequest($data, $token)
    {
        $curl = curl_init();

        curl_setopt_array($curl, array(
            CURLOPT_URL => self::$apiEndpoint . '/api/CAP/AddAvlData',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => array(
                'AuthorizationHeader: '. $token,
                'Content-Type: application/json'
            ),
        ));

        $response = curl_exec($curl);

        curl_close($curl);
        echo $response;
    }
}