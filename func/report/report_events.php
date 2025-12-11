<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_events_generate($imei, $dtf, $dtt, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, ?string $format = null)
{
    global $ms, $_SESSION, $la, $user_id;

    $direction = get_language_direction();

    $q = "SELECT * FROM `gs_user_events_data` WHERE `user_id`='" . $user_id . "' AND `imei`='" . $imei . "' AND dt_tracker BETWEEN '" . $dtf . "' AND '" . $dtt . "' ORDER BY dt_tracker ASC";
    $r = mysqli_query($ms, $q);
    $count = mysqli_num_rows($r);

    if ($count == 0) {
        return false;
    }

    $result = '<table dir="' . $direction . '" class="report" width="100%"><tr align="center">';

    if (in_array("time", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TIME'], $format) . '</th>';
    }

    if (in_array("event", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['EVENT'], $format) . '</th>';
    }

    if (in_array("event_position", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['EVENT_POSITION'], $format) . '</th>';
    }

    if (in_array("driver", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DRIVER'], $format) . '</th>';
    }

    if (in_array("trailer", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TRAILER'], $format) . '</th>';
    }

    $result .= '</tr>';

    $total_events = [];

    while ($event_data = mysqli_fetch_array($r)) {
        $result .= '<tr dir="' . $direction . '" align="center">';

        if (in_array("time", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . convUserTimezone($event_data['dt_tracker']) . '</td>';
        }

        if (in_array("event", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $event_data['event_desc'] . '</td>';
        }

        if (in_array("event_position", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . report_get_possition($event_data['lat'], $event_data['lng'], $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses) . '</td>';
        }

        if (in_array("driver", $data_items)) {
            $params = json_decode($event_data['params'], true);
            $driver = getObjectDriver($user_id, $imei, $params);
            if (empty($driver['driver_name'])) {
                $driver['driver_name'] = get_language_translation($la['NA'], $format);
            }

            $result .= '<td dir="' . $direction . '">' . $driver['driver_name'] . '</td>';
        }

        if (in_array("trailer", $data_items)) {
            $params = json_decode($event_data['params'], true);
            $trailer = getObjectTrailer($user_id, $imei, $params);
            if (empty($trailer['trailer_name'])) {
                $trailer['trailer_name'] = get_language_translation($la['NA'], $format);
            }

            $result .= '<td dir="' . $direction . '">' . $trailer['trailer_name'] . '</td>';
        }

        $result .= '</tr>';

        if (isset($total_events[$event_data['event_desc']])) {
            $total_events[$event_data['event_desc']]++;
        } else {
            $total_events[$event_data['event_desc']] = 1;
        }
    }

    $result .= '</table>';

    if (in_array("total", $data_items)) {
        $result .= '<br/>';

        ksort($total_events);

        $result .= '<table dir="' . $direction . '">';
        foreach ($total_events as $key => $value) {
            $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong>' . $key . ':</strong></td>
					<td dir="' . $direction . '">' . $value . '</td>
				</tr>';
        }
        $result .= '</table>';
    }

    return $result;
}
