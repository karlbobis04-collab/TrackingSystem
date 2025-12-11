<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_route_data_with_sensors_generate($imei, $dtf, $dtt, $sensors, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, ?string $format = null)
{
    global $ms, $_SESSION, $gsValues, $la;

    $direction = get_language_direction();

    $result = '';

    $accuracy = getObjectAccuracy($imei);

    $route = getRouteRaw($imei, $accuracy, $dtf, $dtt);
    if (count($route) == 0) {
        return false;
    }

    $result = '<table dir="' . $direction . '" class="report" width="100%" ><tr align="center">';

    if (in_array("time", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TIME'], $format) . '</th>';
    }

    if (in_array("position", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['POSITION'], $format) . '</th>';
    }

    if (in_array("speed", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['SPEED'], $format) . '</th>';
    }

    if (in_array("altitude", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ALTITUDE'], $format) . '</th>';
    }

    if (in_array("angle", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ANGLE'], $format) . '</th>';
    }

    for ($k = 0; $k < count($sensors); ++$k) {
        $sensor = $sensors[$k];
        if (($sensors[$k]['result_type'] == 'logic') || ($sensors[$k]['result_type'] == 'value') || ($sensors[$k]['result_type'] == 'percentage')) {
            $result .= '<th dir="' . $direction . '">' . $sensor['name'] . '</th>';
        }
    }

    $result .= '</tr>';

    $is_interval = false;

    for ($i = 0; $i < count($route); ++$i) {
        $dt_tracker = $route[$i][0];

        if (isset($prev_dt_tracker)) {
            $dt_difference = strtotime($dt_tracker) - strtotime($prev_dt_tracker);
            if ($dt_difference >= 300) {
                $is_interval = true;
            }
        }

        if (($i == 0) || ($i == count($route) - 1) || ($is_interval == true)) {
            $prev_dt_tracker = $dt_tracker;
            $is_interval = false;

            $lat = $route[$i][1];
            $lng = $route[$i][2];
            $altitude = $route[$i][3];
            $angle = $route[$i][4];
            $speed = $route[$i][5];
            $params = $route[$i][6];

            $result .= '<tr dir="' . $direction . '" align="center">';

            if (in_array("time", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $dt_tracker . '</td>';
            }

            if (in_array("position", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . report_get_possition($lat, $lng, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses) . '</td>';
            }

            if (in_array("speed", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $speed . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>';
            }

            if (in_array("altitude", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $altitude . ' ' . get_language_translation($la['UNIT_HEIGHT'], $format) . '</td>';
            }

            if (in_array("angle", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $angle . '</td>';
            }

            for ($k = 0; $k < count($sensors); ++$k) {
                $sensor = $sensors[$k];
                if (($sensors[$k]['result_type'] == 'logic') || ($sensors[$k]['result_type'] == 'value') || ($sensors[$k]['result_type'] == 'percentage')) {
                    $sensor_data = getSensorValue($params, $sensors[$k]);
                    $result .= '<td dir="' . $direction . '">' . $sensor_data['value_full'] . '</td>';
                }
            }

            $result .= '</tr>';
        }
    }

    $result .= '</table>';

    return $result;
}
