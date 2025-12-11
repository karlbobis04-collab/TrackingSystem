<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_under_speed_count_generate($imeis, $dtf, $dtt, $speed_limit, $data_items, ?string $format = null) //UNDERSPEED_COUNT
{
    global $ms, $_SESSION, $la, $user_id;

    $direction = get_language_direction();

    $result = '<table dir="' . $direction . '" class="report" width="100%"><tr align="center">';

    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['OBJECT'], $format) . '</th>';

    if (in_array("route_start", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ROUTE_START'], $format) . '</th>';
    }

    if (in_array("route_end", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ROUTE_END'], $format) . '</th>';
    }

    if (in_array("route_length", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ROUTE_LENGTH'], $format) . '</th>';
    }

    if (in_array("move_duration", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['MOVE_DURATION'], $format) . '</th>';
    }

    if (in_array("top_speed", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TOP_SPEED'], $format) . '</th>';
    }

    if (in_array("avg_speed", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['AVG_SPEED'], $format) . '</th>';
    }

    if (in_array("underspeed_count", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['UNDERSPEED_COUNT'], $format) . '</th>';
    }

    $result .= '</tr>';

    for ($i = 0; $i < count($imeis); ++$i) {
        $imei = $imeis[$i];

        $accuracy = getObjectAccuracy($imei);
        $route = getRoute($user_id, $imei, $dtf, $dtt, 1, true);
        $underspeeds = getRouteUnderspeeds($route['route'], $speed_limit);

        if (count($route['route']) == 0) {
            $result .= '<tr dir="' . $direction . '" align="center">';
            $result .= '<td dir="' . $direction . '">' . getObjectName($imei) . '</td>';
            $result .= '<td dir="' . $direction . '" colspan="7">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td>';
            $result .= '</tr>';
        } else {
            $result .= '<tr dir="' . $direction . '" align="center">';

            $result .= '<td dir="' . $direction . '">' . getObjectName($imei) . '</td>';

            if (in_array("route_start", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $route['route'][0][0] . '</td>';
            }

            if (in_array("route_end", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $route['route'][count($route['route']) - 1][0] . '</td>';
            }

            if (in_array("route_length", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $route['route_length'] . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';
            }

            if (in_array("move_duration", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $route['drives_duration'] . '</td>';
            }

            if (in_array("top_speed", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $route['top_speed'] . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>';
            }

            if (in_array("avg_speed", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $route['avg_speed'] . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>';
            }

            if (in_array("underspeed_count", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . count($underspeeds) . '</td>';
            }

            $result .= '</tr>';
        }
    }

    $result .= '</table>';

    return $result;
}
