<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_general_information_ssem_merged_generate($imeis, $dtf, $dtt, $speed_limit, $stop_duration, $data_items, ?string $format = null)
{
    global $la, $user_id;

    $direction = get_language_direction();

    $result = '<table dir="' . $direction . '" class="report" width="100%"><tr align="center">';

    $result .= '<th dir="' . $direction . '">#</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['PMV_CODE'], $format) . '</th>';
//        $result .= '<th dir="' . $direction . '">' .get_language_translation($la['sequenceNumber'], $format).'</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TYPE_OF_VEHICLE_EQUIPMENT'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['PLATE_NUMBER'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['YOM'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['CHASSIS_NUMBER'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['REGION'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['PROJECT'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['STATUS'], $format) . '</th>';
    $result .= '</tr>';

    for ($i = 0; $i < count($imeis); $i++) {

        $object = getObjectData($imeis[$i]);

        $customFields = getObjectCustomFieldsWithKeys($imeis[$i]);

        $result .= '<tr dir="' . $direction . '">';

        $result .= '<td dir="' . $direction . '">' . ($i + 1) . '</td>';
        $result .= '<td dir="' . $direction . '">' . $object['name'] . '</td>';
        $result .= '<td dir="' . $direction . '">' . $object['vehicle_equipment'] . '</td>';
        $result .= '<td dir="' . $direction . '">' . $object['plate_number'] . '</td>';
        $result .= '<td dir="' . $direction . '">' . $object['yom'] . '</td>';
        $result .= '<td dir="' . $direction . '">' . $object['vin'] . '</td>';
        $result .= '<td dir="' . $direction . '">' . $object['region'] . '</td>';
        $result .= '<td dir="' . $direction . '">' . $object['project'] . '</td>';
        $result .= '<td dir="' . $direction . '">' . $object['status'] . '</td>';

        $result .= '</tr>';

    }

    $result .= '</table>';

    return $result;
}
