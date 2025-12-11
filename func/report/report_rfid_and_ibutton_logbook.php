<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_rfid_and_ibutton_logbook_generate($imeis, $dtf, $dtt, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, ?string $format = null)
{
    global $ms, $_SESSION, $la, $user_id;

    $direction = get_language_direction();

    $result = '<table dir="' . $direction . '" class="report" width="100%" ><tr align="center">';

    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TIME'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['OBJECT'], $format) . '</th>';

    if (in_array("group", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['GROUP'], $format) . '</th>';
    }

    if (in_array("name", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['NAME'], $format) . '</th>';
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

    $q = "SELECT * FROM `gs_rilogbook_data` WHERE `imei` IN (" . $imeis_str . ") AND dt_server BETWEEN '" . $dtf . "' AND '" . $dtt . "' ORDER BY dt_server DESC";
    $r = mysqli_query($ms, $q);
    $count = mysqli_num_rows($r);

    if ($count == 0) {
        $result .= '<tr dir="' . $direction . '"><td dir="' . $direction . '" align="center" colspan="5">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr>';
    }

    while ($row = mysqli_fetch_array($r)) {
        $dt_tracker = convUserTimezone($row['dt_tracker']);
        $imei = $row['imei'];
        $group = $row["group"];
        $assign_id = strtoupper($row["assign_id"]);
        $lat = $row["lat"];
        $lng = $row["lng"];

        $object_name = getObjectName($imei);

        if ($group == 'da') {
            $q2 = "SELECT * FROM `gs_user_object_drivers` WHERE `user_id`='" . $user_id . "' AND `driver_assign_id`='" . $assign_id . "'";
            $r2 = mysqli_query($ms, $q2);
            $row2 = mysqli_fetch_array($r2);

            if ($row2) {
                $assign_id = $row2["driver_name"];
            }

            $group = get_language_translation($la['DRIVER'], $format);
        } else if ($group == 'pa') {
            $q2 = "SELECT * FROM `gs_user_object_passengers` WHERE `user_id`='" . $user_id . "' AND `passenger_assign_id`='" . $assign_id . "'";
            $r2 = mysqli_query($ms, $q2);
            $row2 = mysqli_fetch_array($r2);

            if ($row2) {
                $assign_id = $row2["passenger_name"];
            }

            $group = get_language_translation($la['PASSENGER'], $format);
        } else if ($group == 'ta') {
            $q2 = "SELECT * FROM `gs_user_object_trailers` WHERE `user_id`='" . $user_id . "' AND `trailer_assign_id`='" . $assign_id . "'";
            $r2 = mysqli_query($ms, $q2);
            $row2 = mysqli_fetch_array($r2);

            if ($row2) {
                $assign_id = $row2["trailer_name"];
            }

            $group = get_language_translation($la['TRAILER'], $format);
        }

        $result .= '<tr dir="' . $direction . '" align="center">';

        $result .= '<td dir="' . $direction . '">' . $dt_tracker . '</td>';
        $result .= '<td dir="' . $direction . '">' . $object_name . '</td>';

        if (in_array("group", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $group . '</td>';
        }

        if (in_array("name", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $assign_id . '</td>';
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
