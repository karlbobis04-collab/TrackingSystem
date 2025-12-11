<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_drives_and_stops_summary_generate($imei, $dtf, $dtt, $stop_duration, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, bool $fullTable = false, ?string $format = null) //DRIVES_AND_STOPS
{
    global $la, $user_id, $ms;

    $direction = get_language_direction();

    $data = getRoute($user_id, $imei, $dtf, $dtt, $stop_duration, true);

    if (count($data['route']) < 2) {
        return false;
    }

    $route = $data['route'];
    $startDateTime = new DateTime($route[0][0]);
    $finishDateTime = new DateTime($route[count($route) - 1][0]);

    $q = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "'";
    $r = mysqli_query($ms, $q);
    $object = mysqli_fetch_array($r);

    $result = '';

    if ($fullTable === true) {
        $result .= '<table dir="' . $direction . '" style="width: 100%; text-align: center; border-collapse: collapse;">';
        $result .= '<thead dir="' . $direction . '">';
        $result .= '<tr dir="' . $direction . '" style="background-color: #fafafa;">';
        $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['OBJECT'], $format) . '</th>';
        $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['DATE'], $format) . '</th>';
        $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . 'Date\Time Start' . '</th>';
        $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . 'Date\Time End' . '</th>';
        $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['MOVE_DURATION'], $format) . '</th>';
        $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['STOP_DURATION'], $format) . '</th>';
        $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['ROUTE_LENGTH'], $format) . '</th>';
        $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['TOP_SPEED'], $format) . '</th>';
        $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['AVG_SPEED'], $format) . '</th>';
        $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['ENGINE_WORK'], $format) . '</th>';
        $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['ENGINE_IDLE'], $format) . '</th>';
        $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . 'Stoped with contact off' . '</th>';
        $result .= '</tr>';
        $result .= '</thead>';
    }

    $result .= '<tr dir="' . $direction . '">';
    $result .= '<td dir="' . $direction . '">' . $object['name'] . '</td>';
    $result .= '<td dir="' . $direction . '">' . (new DateTime())->format('Y-m-d') . '</td>';
    $result .= '<td dir="' . $direction . '">' . $startDateTime->format('Y-m-d H:i:s') . '</td>';
    $result .= '<td dir="' . $direction . '">' . $finishDateTime->format('Y-m-d H:i:s') . '</td>';
    $result .= '<td dir="' . $direction . '">' . (in_array('move_duration', $data_items) ? $data['drives_duration'] : '') . '</td>';
    $result .= '<td dir="' . $direction . '">' . (in_array('stop_duration', $data_items) ? $data['stops_duration'] : '') . '</td>';
    $result .= '<td dir="' . $direction . '">' . (in_array('route_length', $data_items) ? $data['route_length'] : '') . '</td>';
    $result .= '<td dir="' . $direction . '">' . (in_array('top_speed', $data_items) ? $data['top_speed'] : '') . '</td>';
    $result .= '<td dir="' . $direction . '">' . (in_array('avg_speed', $data_items) ? $data['avg_speed'] : '') . '</td>';
    $result .= '<td dir="' . $direction . '">' . (in_array('engine_work', $data_items) ? $data['engine_work'] : '') . '</td>';
    $result .= '<td dir="' . $direction . '">' . (in_array('engine_idle', $data_items) ? $data['engine_idle'] : '') . '</td>';
    $result .= '<td dir="' . $direction . '">' . (in_array('stop_duration', $data_items) && in_array('engine_idle', $data_items) ? report_drives_and_stops_summary_format_seconds_to_date_time(report_drives_and_stops_summary_calculate_time_difference($data['stops_duration'], $data['engine_idle'])) : 'n/a') . '</td>';
    $result .= '</tr>';

    if ($fullTable === true) {
        $result .= '</tbody>';
        $result .= '</table>';
    }

    return $result;
}

function report_drives_and_stops_summary_calculate_time_difference($time1, $time2)
{
    $toSeconds = function ($timeStr) {
        $parts = explode(' ', trim($timeStr));
        $seconds = 0;

        for ($i = 0; $i < count($parts); $i += 2) {
            $value = intval($parts[$i]);
            $unit = $parts[$i + 1];

            switch ($unit) {
                case 'y':
                    $seconds += $value * 365.25 * 86400;
                    break;
                case 'mo':
                    $seconds += $value * 30.44 * 86400;
                    break;
                case 'd':
                    $seconds += $value * 86400;
                    break;
                case 'h':
                    $seconds += $value * 3600;
                    break;
                case 'min':
                    $seconds += $value * 60;
                    break;
                case 's':
                    $seconds += $value;
                    break;
            }
        }
        return $seconds;
    };

    return $toSeconds($time1) - $toSeconds($time2);
}

function report_drives_and_stops_summary_format_seconds_to_date_time($seconds): string
{
    $years = floor($seconds / (365.25 * 86400));
    $seconds -= $years * (365.25 * 86400);

    $months = floor($seconds / (30.44 * 86400));
    $seconds -= $months * (30.44 * 86400);

    $days = floor($seconds / 86400);
    $seconds -= $days * 86400;

    $hours = floor($seconds / 3600);
    $seconds -= $hours * 3600;

    $minutes = floor($seconds / 60);
    $seconds -= $minutes * 60;

    $result = [];
    if ($years > 0) $result[] = "$years y";
    if ($months > 0) $result[] = "$months mo";
    if ($days > 0) $result[] = "$days d";
    if ($hours > 0) $result[] = "$hours h";
    if ($minutes > 0) $result[] = "$minutes min";
    if ($seconds > 0) $result[] = "$seconds s";

    return implode(' ', $result);
}
