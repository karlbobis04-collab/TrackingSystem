<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_general_information_ssem_millage_merged_generate($imeis, $dtf, $dtt, $speed_limit, $stop_duration, $data_items, ?string $format = null)
{
    global $la, $user_id;

    $direction = get_language_direction();

    $result = '<table dir="' . $direction . '" class="report" width="100%"><tr align="center">';
    $result .= '<th dir="' . $direction . '">#</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['NAME'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['PMV_CODE'], $format) . '</th>';
    //$result .= '<th dir="' . $direction . '">' .get_language_translation($la['sequenceNumber'], $format).'</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TYPE_OF_VEHICLE_EQUIPMENT'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['PLATE_NUMBER'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['CHASSIS_NUMBER'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['REGION'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['PROJECT'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ODOMETER'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ENGINE_HOURS'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ANGLE_SENSORS_HOURS'], $format) . '</th>';

    $result .= '</tr>';

    $is_data = false;

    for ($i = 0; $i < count($imeis); $i++) {
        $imei = $imeis[$i];

        $object = getObjectData($imeis[$i]);
        $customFields = getObjectCustomFieldsWithKeys($imeis[$i]);

        $odometer = getObjectOdometer($imei);
        $odometer = floor(convDistanceUnits($odometer, 'km', $_SESSION["unit_distance"]));

        $result .= '<tr dir="' . $direction . '" align="center">';

        $result .= '<td dir="' . $direction . '">' . ($i + 1) . '</td>';
        $result .= '<td dir="' . $direction . '">' . $object['name'] . '</td>';
        $result .= '<td dir="' . $direction . '">' . $object['vehicle_equipment'] ?? null . '</td>';
        $result .= '<td dir="' . $direction . '">' . $object['plate_number'] . '</td>';
        $result .= '<td dir="' . $direction . '">' . $object['vin'] . '</td>';
        $result .= '<td dir="' . $direction . '">' . $object['region'] . '</td>';
        $result .= '<td dir="' . $direction . '">' . $object['project'] . '</td>';

        if (in_array("odometer", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $odometer . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';
        }

        if (in_array("engine_hours", $data_items)) {
            $engine_hours = getObjectEngineHours($imei, true);

            $result .= '<td dir="' . $direction . '">' . $engine_hours . '</td>';
        }

        $params = json_decode($object['params'], 1);
        $sensorValue = $params['io463'] ?? null;

        $result .= '<td dir="' . $direction . '">' . $sensorValue . '</td>';

        $result .= '</tr>';
    }

    $result .= '</table>';

    return $result;
}
