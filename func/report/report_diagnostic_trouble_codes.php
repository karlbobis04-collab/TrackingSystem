<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_diagnostic_trouble_codes_generate($imeis, $dtf, $dtt, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, ?string $format = null)
{
    global $ms, $_SESSION, $la, $user_id;

    $direction = get_language_direction();

    $result = '<table dir="' . $direction . '" class="report" width="100%" ><tr align="center">';

    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TIME'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['OBJECT'], $format) . '</th>';

    if (in_array("code", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['CODE'], $format) . '</th>';
    }

    if (in_array("position", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['POSITION'], $format) . '</th>';
    }

    $result .= '</tr>';

    $imeis_str = '';
    for ($i = 0; $i < count($imeis); ++$i) {
        $imeis_str .= '"' . $imeis[$i] . '",';
    }
    $imeis_str = rtrim($imeis_str, ',');

    $q = "SELECT * FROM `gs_dtc_data` WHERE `imei` IN (" . $imeis_str . ") AND dt_server BETWEEN '" . $dtf . "' AND '" . $dtt . "' ORDER BY dt_server DESC";
    $r = mysqli_query($ms, $q);
    $count = mysqli_num_rows($r);

    if ($count == 0) {
        $result .= '<tr dir="' . $direction . '"><td dir="' . $direction . '" align="center" colspan="4">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr>';
    }

    while ($row = mysqli_fetch_array($r)) {
        $dt_tracker = convUserTimezone($row['dt_tracker']);
        $imei = $row['imei'];
        $code = strtoupper($row["code"]);
        $lat = $row["lat"];
        $lng = $row["lng"];

        $object_name = getObjectName($imei);

        $result .= '<tr dir="' . $direction . '" align="center">';

        $result .= '<td dir="' . $direction . '">' . $dt_tracker . '</td>';
        $result .= '<td dir="' . $direction . '">' . $object_name . '</td>';

        if (in_array("code", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $code . '</td>';
        }

        if (in_array("position", $data_items)) {
            $position = report_get_possition($lat, $lng, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses);
            $result .= '<td dir="' . $direction . '">' . $position . '</td>';
        }

        $result .= '</tr>';
    }

    $result .= '</table>';

    return $result;
}
