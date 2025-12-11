<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_routes_with_stops_generate($imei, $dtf, $dtt, $speed_limit, $stop_duration, $data_items, $stops, ?string $format = null)
{
    global $la, $user_id;

    $direction = get_language_direction();

    $result = '';
    $data = getRoute($user_id, $imei, $dtf, $dtt, $stop_duration, true);

    if (count($data['route']) == 0) {
        return false;
    }

    $result .= '<script type="text/javascript">
				$(document).ready(function ()
				{
					initMap("' . $imei . '");
					
					var route = transformToHistoryRoute(' . json_encode($data) . ');
					
					showRoute("' . $imei . '", route, ' . $stops . ');
				})
			</script>';

    $result .= '<div dir="' . $direction . '" id="map_' . $imei . '" class="map"></div>';

    if ($speed_limit > 0) {
        $overspeeds = getRouteOverspeeds($data['route'], $speed_limit);
        $overspeeds_count = count($overspeeds);
    } else {
        $overspeeds_count = 0;
    }

    $odometer = getObjectOdometer($imei);
    $odometer = floor(convDistanceUnits($odometer, 'km', $_SESSION["unit_distance"]));

    $table = [];

    if (in_array("route_start", $data_items)) {
        $table[] = ['name' => get_language_translation($la['ROUTE_START'], $format), 'value' => $data['route'][0][0]];
    }

    if (in_array("route_end", $data_items)) {
        $table[] = ['name' => get_language_translation($la['ROUTE_END'], $format), 'value' => $data['route'][count($data['route']) - 1][0]];
    }

    if (in_array("route_length", $data_items)) {
        $table[] = ['name' => get_language_translation($la['ROUTE_LENGTH'], $format), 'value' => $data['route_length'] . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format)];
    }

    if (in_array("move_duration", $data_items)) {
        $table[] = ['name' => get_language_translation($la['MOVE_DURATION'], $format), 'value' => $data['drives_duration']];
    }

    if (in_array("stop_duration", $data_items)) {
        $table[] = ['name' => get_language_translation($la['STOP_DURATION'], $format), 'value' => $data['stops_duration']];
    }

    if (in_array("stop_count", $data_items)) {
        $table[] = ['name' => get_language_translation($la['STOP_COUNT'], $format), 'value' => count($data['stops'])];
    }

    if (in_array("top_speed", $data_items)) {
        $table[] = ['name' => get_language_translation($la['TOP_SPEED'], $format), 'value' => $data['top_speed'] . ' ' . get_language_translation($la['UNIT_SPEED'], $format)];
    }

    if (in_array("avg_speed", $data_items)) {
        $table[] = ['name' => get_language_translation($la['AVG_SPEED'], $format), 'value' => $data['avg_speed'] . ' ' . get_language_translation($la['UNIT_SPEED'], $format)];
    }

    if (in_array("overspeed_count", $data_items)) {
        $table[] = ['name' => get_language_translation($la['OVERSPEED_COUNT'], $format), 'value' => $overspeeds_count];
    }

    if (in_array("fuel_consumption", $data_items)) {
        $table[] = ['name' => get_language_translation($la['FUEL_CONSUMPTION'], $format), 'value' => $data['fuel_consumption'] . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format)];
    }

    if (in_array("avg_fuel_consumption", $data_items)) {
        if ($_SESSION["unit_capacity"] == 'l') {
            $table[] = ['name' => get_language_translation($la['AVG_FUEL_CONSUMPTION_100_KM'], $format), 'value' => $data['fuel_consumption_per_100km'] . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format)];

        } else {
            $table[] = ['name' => get_language_translation($la['AVG_FUEL_CONSUMPTION_MPG'], $format), 'value' => $data['fuel_consumption_mpg'] . ' ' . get_language_translation($la['UNIT_MI'], $format)];

        }
    }

    if (in_array("fuel_cost", $data_items)) {
        $table[] = ['name' => get_language_translation($la['FUEL_COST'], $format), 'value' => $data['fuel_cost'] . ' ' . $_SESSION["currency"]];
    }

    if (in_array("engine_work", $data_items)) {
        $table[] = ['name' => get_language_translation($la['ENGINE_WORK'], $format), 'value' => $data['engine_work']];
    }

    if (in_array("engine_idle", $data_items)) {
        $table[] = ['name' => get_language_translation($la['ENGINE_IDLE'], $format), 'value' => $data['engine_idle']];
    }

    if (in_array("odometer", $data_items)) {
        $table[] = ['name' => get_language_translation($la['ODOMETER'], $format), 'value' => $odometer . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format)];
    }

    if (in_array("engine_hours", $data_items)) {
        $table[] = ['name' => get_language_translation($la['ENGINE_HOURS'], $format), 'value' => getObjectEngineHours($imei, true)];
    }

    if (in_array("driver", $data_items)) {
        $result .= '<tr dir="' . $direction . '">';

        $params = $data['route'][count($data['route']) - 1][6];
        $driver = getObjectDriver($user_id, $imei, $params);
        if (empty($driver['driver_name'])) {
            $driver['driver_name'] = get_language_translation($la['NA'], $format);
        }

        $table[] = ['name' => get_language_translation($la['DRIVER'], $format), 'value' => $driver['driver_name']];
    }

    if (in_array("trailer", $data_items)) {
        $result .= '<tr dir="' . $direction . '">';

        $params = $data['route'][count($data['route']) - 1][6];
        $trailer = getObjectTrailer($user_id, $imei, $params);
        if (empty($trailer['trailer_name'])) {
            $trailer['trailer_name'] = get_language_translation($la['NA'], $format);
        }

        $table[] = ['name' => get_language_translation($la['TRAILER'], $format), 'value' => $trailer['trailer_name']];
    }

    $rows = '';

    $table_half_cnt = round(count($table) / 2);

    for ($i = 0; $i < $table_half_cnt; ++$i) {
        $rows .= '<tr dir="' . $direction . '">
				<td dir="' . $direction . '"><strong>' . $table[$i]['name'] . ':</strong></td>
				<td dir="' . $direction . '">' . $table[$i]['value'] . '</td>';

        if (isset($table[$table_half_cnt + $i])) {
            $rows .= '<td dir="' . $direction . '"><strong>' . $table[$table_half_cnt + $i]['name'] . ':</strong></td>
					<td dir="' . $direction . '">' . $table[$table_half_cnt + $i]['value'] . '</td>';
        }

        $rows .= '</tr>';
    }

    if ($rows != '') {
        $result .= '</br>';
        $result .= '<table dir="' . $direction . '">';
        $result .= $rows;
        $result .= '</table>';
    }

    return $result;
}
