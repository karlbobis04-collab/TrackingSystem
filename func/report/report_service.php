<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_service_generate($imei, $data_items, ?string $format = null)
{
    global $ms, $_SESSION, $la, $user_id;

    $direction = get_language_direction();

    $result = '';

    $q = "SELECT * FROM `gs_object_services` WHERE `imei`='" . $imei . "' ORDER BY name asc";
    $r = mysqli_query($ms, $q);
    $count = mysqli_num_rows($r);

    if ($count == 0) {
        return false;
    }

    $result = '<table dir="' . $direction . '" class="report" width="100%"><tr align="center">';

    if (in_array("service", $data_items)) {
        $result .= '<th dir="' . $direction . '" width="20%">' . get_language_translation($la['SERVICE'], $format) . '</th>';
    }

    if (in_array("last_service", $data_items)) {
        $result .= '<th dir="' . $direction . '" width="15%">' . get_language_translation($la['LAST_SERVICE'], $format) . ' (' . get_language_translation($la['UNIT_DISTANCE'], $format) . ')</th>
					<th dir="' . $direction . '" width="15%">' . get_language_translation($la['LAST_SERVICE'], $format) . ' (' . get_language_translation($la['UNIT_H'], $format) . ')</th>
					<th dir="' . $direction . '" width="15%">' . get_language_translation($la['LAST_SERVICE'], $format) . '</th>';
    }

    if (in_array("status", $data_items)) {
        $result .= '<th dir="' . $direction . '" width="35%">' . get_language_translation($la['STATUS'], $format) . '</th>';
    }

    $result .= '</tr>';

    // get real odometer and engine hours
    $odometer = getObjectOdometer($imei);
    $odometer = floor(convDistanceUnits($odometer, 'km', $_SESSION["unit_distance"]));

    $engine_hours = getObjectEngineHours($imei, false);

    while ($row = mysqli_fetch_array($r)) {
        $service_id = $row["service_id"];
        $name = $row['name'];
        $odo_last = get_language_translation($la['NA'], $format);
        $engh_last = get_language_translation($la['NA'], $format);
        $days_last = get_language_translation($la['NA'], $format);

        $status_arr = [];

        if ($row['odo'] == 'true') {
            $row['odo_interval'] = floor(convDistanceUnits($row['odo_interval'], 'km', $_SESSION["unit_distance"]));
            $row['odo_last'] = floor(convDistanceUnits($row['odo_last'], 'km', $_SESSION["unit_distance"]));

            $odo_diff = $odometer - $row['odo_last'];
            $odo_diff = $row['odo_interval'] - $odo_diff;

            if ($odo_diff <= 0) {
                $odo_diff = abs($odo_diff);
                $status_arr[] = '<font color="red">' . get_language_translation($la['ODOMETER_EXPIRED'], $format) . ' (' . $odo_diff . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . ')</font>';
            } else {
                $status_arr[] = get_language_translation($la['ODOMETER_LEFT'], $format) . ' (' . $odo_diff . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . ')';
            }

            $odo_last = $row['odo_last'];
        }

        if ($row['engh'] == 'true') {
            $engh_diff = $engine_hours - $row['engh_last'];
            $engh_diff = $row['engh_interval'] - $engh_diff;

            if ($engh_diff <= 0) {
                $engh_diff = abs($engh_diff);
                $status_arr[] = '<font color="red">' . get_language_translation($la['ENGINE_HOURS_EXPIRED'], $format) . ' (' . $engh_diff . ' ' . get_language_translation($la['UNIT_H'], $format) . ')</font>';
            } else {
                $status_arr[] = get_language_translation($la['ENGINE_HOURS_LEFT'], $format) . ' (' . $engh_diff . ' ' . get_language_translation($la['UNIT_H'], $format) . ')';
            }

            $engh_last = $row['engh_last'];
        }

        if ($row['days'] == 'true') {
            $days_diff = strtotime(gmdate("M d Y ")) - (strtotime($row['days_last']));
            $days_diff = floor($days_diff / 3600 / 24);
            $days_diff = $row['days_interval'] - $days_diff;

            if ($days_diff <= 0) {
                $days_diff = abs($days_diff);
                $status_arr[] = '<font color="red">' . get_language_translation($la['DAYS_EXPIRED'], $format) . ' (' . $days_diff . ')</font>';
            } else {
                $status_arr[] = get_language_translation($la['DAYS_LEFT'], $format) . ' (' . $days_diff . ')';
            }

            $days_last = $row['days_last'];
        }

        if (in_array("service", $data_items)) {
            $result .= '<tr dir="' . $direction . '"><td dir="' . $direction . '">' . $name . '</td>';
        }

        if (in_array("last_service", $data_items)) {
            $result .= '<td dir="' . $direction . '" align="center">' . $odo_last . '</td>
					<td dir="' . $direction . '" align="center">' . $engh_last . '</td>
					<td dir="' . $direction . '" align="center">' . $days_last . '</td>';
        }

        if (in_array("status", $data_items)) {
            $status = strtolower(implode(", ", $status_arr));
            $result .= '<td dir="' . $direction . '">' . $status . '</td>';
        }

        $result .= '</tr>';
    }

    $result .= '</table>';

    return $result;
}
