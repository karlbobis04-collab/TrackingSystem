<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_tasks_generate($imeis, $dtf, $dtt, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, ?string $format = null)
{
    global $ms, $_SESSION, $la, $user_id;

    $direction = get_language_direction();

    $result = '<table dir="' . $direction . '" class="report" width="100%" ><tr align="center">';

    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TIME'], $format) . '</th>';

    if (in_array("name", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['NAME'], $format) . '</th>';
    }

    if (in_array("description", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DESCRIPTION'], $format) . '</th>';
    }

    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['OBJECT'], $format) . '</th>';

    if (in_array("from", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['FROM'], $format) . '</th>';
    }

    if (in_array("start_time", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['START_TIME'], $format) . '</th>';
    }

    if (in_array("to", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TO'], $format) . '</th>';
    }

    if (in_array("end_time", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['END_TIME'], $format) . '</th>';
    }

    if (in_array("priority", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['PRIORITY'], $format) . '</th>';
    }

    if (in_array("status", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['STATUS'], $format) . '</th>';
    }

    $result .= '</tr>';

    $imeis_str = '';
    for ($i = 0; $i < count($imeis); ++$i) {
        $imeis_str .= '"' . $imeis[$i] . '",';
    }
    $imeis_str = rtrim($imeis_str, ',');

    $q = "SELECT * FROM `gs_object_tasks` WHERE `imei` IN (" . $imeis_str . ") AND dt_task BETWEEN '" . $dtf . "' AND '" . $dtt . "' ORDER BY dt_task DESC";
    $r = mysqli_query($ms, $q);
    $count = mysqli_num_rows($r);

    if ($count == 0) {
        $result .= '<tr dir="' . $direction . '"><td dir="' . $direction . '" align="center" colspan="4">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr>';
    }

    while ($row = mysqli_fetch_array($r)) {
        $dt_task = convUserTimezone($row['dt_task']);
        $name = $row['name'];
        $desc = $row['desc'];
        $imei = $row['imei'];
        $priority = $row["priority"];
        $status = $row["status"];

        $object_name = getObjectName($imei);

        $result .= '<tr dir="' . $direction . '" align="center">';

        $result .= '<td dir="' . $direction . '">' . $dt_task . '</td>';

        if (in_array("name", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $name . '</td>';
        }

        if (in_array("description", $data_items)) {
            $result .= '<td style="max-width: 250px;">' . $desc . '</td>';
        }

        $result .= '<td dir="' . $direction . '">' . $object_name . '</td>';

        if (in_array("from", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $row["start_address"] . '</td>';
        }

        if (in_array("start_time", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $row["start_from_dt"] . ' - ' . $row["start_to_dt"] . '</td>';
        }

        if (in_array("to", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $row["end_address"] . '</td>';
        }

        if (in_array("end_time", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $row["end_from_dt"] . ' - ' . $row["end_to_dt"] . '</td>';
        }

        if (in_array("priority", $data_items)) {
            if ($priority == 'low') {
                $priority = get_language_translation($la['LOW'], $format);
            } else if ($priority == 'normal') {
                $priority = get_language_translation($la['NORMAL'], $format);
            } else if ($priority == 'high') {
                $priority = get_language_translation($la['HIGH'], $format);
            }

            $result .= '<td dir="' . $direction . '">' . $priority . '</td>';
        }

        if (in_array("status", $data_items)) {
            if ($status == 0) {
                $status = get_language_translation($la['NEW'], $format);
            } else if ($status == 1) {
                $status = get_language_translation($la['IN_PROGRESS'], $format);
            } else if ($status == 2) {
                $status = get_language_translation($la['COMPLETED'], $format);
            } else if ($status == 3) {
                $status = get_language_translation($la['FAILED'], $format);
            }

            $result .= '<td dir="' . $direction . '">' . $status . '</td>';
        }

        $result .= '</tr>';
    }

    $result .= '</table>';

    return $result;
}
