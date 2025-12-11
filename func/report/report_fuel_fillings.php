<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_fuel_fillings_generate($imei, $dtf, $dtt, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, ?string $format = null)
{
    global $la, $user_id;

    $direction = get_language_direction();

    $result = '';

    $accuracy = getObjectAccuracy($imei);
    $fuel_sensors = getSensorFromType($imei, 'fuel');

    $route = getRouteRaw($imei, $accuracy, $dtf, $dtt);
    $ff = getRouteFuelFillings($route, $accuracy, $fuel_sensors);

    if ((count($route) == 0) || (count($ff['fillings']) == 0)) {
        return false;
    }

    $result = '<table dir="' . $direction . '" class="report" width="100%"><tr align="center">';

    if (in_array("time", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TIME'], $format) . '</th>';
    }

    if (in_array("position", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['POSITION'], $format) . '</th>';
    }

    if (in_array("before", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['BEFORE'], $format) . '</th>';
    }

    if (in_array("after", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['AFTER'], $format) . '</th>';
    }

    if (in_array("filled", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['FILLED'], $format) . '</th>';
    }

    if (in_array("sensor", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['SENSOR'], $format) . '</th>';
    }

    if (in_array("driver", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DRIVER'], $format) . '</th>';
    }

    if (in_array("trailer", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TRAILER'], $format) . '</th>';
    }

    $result .= '</tr>';

    for ($i = 0; $i < count($ff['fillings']); ++$i) {
        $lat = $ff['fillings'][$i][1];
        $lng = $ff['fillings'][$i][2];

        $result .= '<tr dir="' . $direction . '" align="center">';

        if (in_array("time", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $ff['fillings'][$i][0] . '</td>';
        }

        if (in_array("position", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . report_get_possition($lat, $lng, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses) . '</td>';
        }

        if (in_array("before", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $ff['fillings'][$i][3] . ' ' . $ff['fillings'][$i][7] . '</td>';
        }

        if (in_array("after", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $ff['fillings'][$i][4] . ' ' . $ff['fillings'][$i][7] . '</td>';
        }

        if (in_array("filled", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $ff['fillings'][$i][5] . ' ' . $ff['fillings'][$i][7] . '</td>';
        }

        if (in_array("sensor", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $ff['fillings'][$i][6] . '</td>';
        }

        if (in_array("driver", $data_items)) {
            $params = $ff['fillings'][$i][8];
            $driver = getObjectDriver($user_id, $imei, $params);
            if (empty($driver['driver_name'])) {
                $driver['driver_name'] = get_language_translation($la['NA'], $format);
            }

            $result .= '<td dir="' . $direction . '">' . $driver['driver_name'] . '</td>';
        }

        if (in_array("trailer", $data_items)) {
            $params = $ff['fillings'][$i][8];
            $trailer = getObjectTrailer($user_id, $imei, $params);
            if (empty($trailer['trailer_name'])) {
                $trailer['trailer_name'] = get_language_translation($la['NA'], $format);
            }

            $result .= '<td dir="' . $direction . '">' . $trailer['trailer_name'] . '</td>';
        }

        $result .= '</tr>';
    }

    $result .= '</table>';

    if (in_array("total", $data_items)) {
        $result .= '<br/>';
        $result .= '<table dir="' . $direction . '">';
        $result .= '<tr dir="' . $direction . '"><td dir="' . $direction . '"><strong>' . get_language_translation($la['FILLED'], $format) . ':</strong></td><td dir="' . $direction . '">' . $ff['total_filled'] . '</td></tr>';
        $result .= '</table>';
    }

    return $result;
}
