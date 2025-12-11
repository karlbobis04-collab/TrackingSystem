<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_logic_sensors_generate($imei, $dtf, $dtt, $sensors, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, ?string $format = null) //LOGIC_SENSORS
{
    global $gsValues, $la, $user_id;

    $direction = get_language_direction();

    $accuracy = getObjectAccuracy($imei);
    $route = getRouteRaw($imei, $accuracy, $dtf, $dtt);
    $lsi = getRouteLogicSensorInfo($route, $accuracy, $sensors);

    if ((count($route) == 0) || (count($lsi) == 0) || ($sensors == false)) {
        return false;
    }

    $result = '<table dir="' . $direction . '" class="report" width="100%"><tr align="center">';

    if (in_array("sensor", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['SENSOR'], $format) . '</th>';
    }

    if (in_array("activation_time", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ACTIVATION_TIME'], $format) . '</th>';
    }

    if (in_array("deactivation_time", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DEACTIVATION_TIME'], $format) . '</th>';
    }

    if (in_array("duration", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DURATION'], $format) . '</th>';
    }

    if (in_array("activation_position", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ACTIVATION_POSITION'], $format) . '</th>';
    }

    if (in_array("deactivation_position", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DEACTIVATION_POSITION'], $format) . '</th>';
    }

    $result .= '</tr>';

    for ($i = 0; $i < count($lsi); ++$i) {
        $sensor_name = $lsi[$i][0];
        $lsi_activation_time = $lsi[$i][1];
        $lsi_deactivation_time = $lsi[$i][2];
        $lsi_duration = $lsi[$i][3];
        $lsi_activation_lat = $lsi[$i][4];
        $lsi_activation_lng = $lsi[$i][5];
        $lsi_deactivation_lat = $lsi[$i][6];
        $lsi_deactivation_lng = $lsi[$i][7];

        $result .= '<tr dir="' . $direction . '" align="center">';

        if (in_array("sensor", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $sensor_name . '</td>';
        }

        if (in_array("activation_time", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $lsi_activation_time . '</td>';
        }

        if (in_array("deactivation_time", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $lsi_deactivation_time . '</td>';
        }

        if (in_array("duration", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $lsi_duration . '</td>';
        }

        if (in_array("activation_position", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . report_get_possition($lsi_activation_lat, $lsi_activation_lng, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses) . '</td>';
        }

        if (in_array("deactivation_position", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . report_get_possition($lsi_deactivation_lat, $lsi_deactivation_lng, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses) . '</td>';
        }

        $result .= '</tr>';
    }

    $result .= '</table>';

    return $result;
}
