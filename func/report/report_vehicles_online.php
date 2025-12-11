<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_vehicles_online_generate($imeis, $dtf, $dtt, ?string $format = null)
{
    global $ms;

    $direction = get_language_direction();

    $iteratorDate = new DateTime($dtf);
    $endDate = new DateTime($dtt);
    $vehiclesPlates = [];
    $html = '';

    while ($iteratorDate->getTimestamp() < $endDate->getTimestamp()) {
        $data = [];
        $html .= '<table dir="' . $direction . '" style="text-align:center" class="report" width="100%">
                  <tr dir="' . $direction . '" align="center">
                  <th dir="' . $direction . '">Plate</th>
                  <th dir="' . $direction . '">Vehicle / equipment</th>
                  <th dir="' . $direction . '">Date</th>
                  <th dir="' . $direction . '">Status</th></tr>';
        foreach ($imeis as $imei) {
            if (!isset($vehiclesPlates[$imei])) {
                $vehiclesPlates[$imei] = getObjectField($imei, 'name');
            }

            $plate = $vehiclesPlates[$imei];
            $vehicleEquipment = getObjectField($imei, 'vehicle_equipment');
            $distanceKm = 0;
            $prevPoing = [];
            $onlineStatus = false;
            $stringDate = $iteratorDate->format('Y-m-d');

            $q = "SELECT lat, lng FROM gs_object_data_$imei WHERE dt_server LIKE '" . $stringDate . "%'";
            $r = mysqli_query($ms, $q);

            while (($row = mysqli_fetch_array($r)) && !$onlineStatus) {
                if (!empty($prevPoing)) {
                    $distanceKm += haversineGreatCircleDistance($prevPoing['lat'], $prevPoing['lng'], $row['lat'], $row['lng']);
                    if ($distanceKm >= 1) {
                        $onlineStatus = true;
                    }
                }
                $prevPoing = $row;
            }
            $onlineStatusText = ($onlineStatus) ? '✅' : '❌';
            $html .= '<tr dir="' . $direction . '"><td dir="' . $direction . '">'.$plate.'</td><td dir="' . $direction . '">'.$vehicleEquipment.'</td><td dir="' . $direction . '">'.$stringDate.'</td><td dir="' . $direction . '">'.$onlineStatusText.'</td></tr>';
        }
        $html .= '</table>';
        $iteratorDate->modify('+1 day');
    }

    return $html;
}
