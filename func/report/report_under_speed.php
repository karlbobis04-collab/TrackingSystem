<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_under_speed_generate($imei, $dtf, $dtt, $speed_limit, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, ?string $format = null)
{
    global $la, $user_id;

    $direction = get_language_direction();

    $accuracy = getObjectAccuracy($imei);

    $route = getRouteRaw($imei, $accuracy, $dtf, $dtt);
    //$route = removeRouteFakeCoordinates($route, array());
    $underpeeds = getRouteUnderspeeds($route, $speed_limit);

    if ((count($route) == 0) || (count($underpeeds) == 0)) {
        return false;
    }

    $result = '<table dir="' . $direction . '" class="report" width="100%"><tr align="center">';

    if (in_array("start", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['START'], $format) . '</th>';
    }

    if (in_array("end", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['END'], $format) . '</th>';
    }

    if (in_array("duration", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DURATION'], $format) . '</th>';
    }

    if (in_array("top_speed", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TOP_SPEED'], $format) . '</th>';
    }

    if (in_array("avg_speed", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['AVG_SPEED'], $format) . '</th>';
    }

    if (in_array("underspeed_position", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['UNDERSPEED_POSITION'], $format) . '</th>';
    }

    if (in_array("driver", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DRIVER'], $format) . '</th>';
    }

    if (in_array("trailer", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TRAILER'], $format) . '</th>';
    }

    $result .= '</tr>';

    for ($i = 0; $i < count($underpeeds); ++$i) {
        $result .= '<tr dir="' . $direction . '" align="center">';

        if (in_array("start", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $underpeeds[$i][0] . '</td>';
        }

        if (in_array("end", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $underpeeds[$i][1] . '</td>';
        }

        if (in_array("duration", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $underpeeds[$i][2] . '</td>';
        }

        if (in_array("top_speed", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $underpeeds[$i][3] . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>';
        }

        if (in_array("avg_speed", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $underpeeds[$i][4] . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>';
        }

        if (in_array("underspeed_position", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . report_get_possition($underpeeds[$i][5], $underpeeds[$i][6], $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses) . '</td>';
        }

        if (in_array("driver", $data_items)) {
            $params = $underpeeds[$i][7];
            $driver = getObjectDriver($user_id, $imei, $params);
            if (empty($driver['driver_name'])) {
                $driver['driver_name'] = get_language_translation($la['NA'], $format);
            }

            $result .= '<td dir="' . $direction . '">' . $driver['driver_name'] . '</td>';
        }

        if (in_array("trailer", $data_items)) {
            $params = $underpeeds[$i][7];
            $trailer = getObjectTrailer($user_id, $imei, $params);
            if (empty($trailer['trailer_name'])) {
                $trailer['trailer_name'] = get_language_translation($la['NA'], $format);
            }

            $result .= '<td dir="' . $direction . '">' . $trailer['trailer_name'] . '</td>';
        }

        $result .= '</tr>';
    }

    $result .= '</table>';

    return $result;
}
