<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_general_generate($imei, $dtf, $dtt, $speed_limit, $stop_duration, $data_items, ?string $format = null)
{
    global $la, $user_id;

    $direction = get_language_direction();

    $result = '';
    $data = getRoute($user_id, $imei, $dtf, $dtt, $stop_duration, true);

    if (count($data['route']) == 0) {
        return false;
    }

    if ($speed_limit > 0) {
        $overspeeds = getRouteOverspeeds($data['route'], $speed_limit);
        $overspeeds_count = count($overspeeds);
    } else {
        $overspeeds_count = 0;
    }

    $odometer = getObjectOdometer($imei);
    $odometer = floor(convDistanceUnits($odometer, 'km', $_SESSION["unit_distance"]));

    $result .= '<table dir="' . $direction . '">';
    if (in_array("route_start", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['ROUTE_START'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation($data['route'][0][0], $format) . '</td>
				</tr>';
    }

    if (in_array("route_end", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['ROUTE_END'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation($data['route'][count($data['route']) - 1][0], $format) . '</td>
				</tr>';
    }

    if (in_array("route_length", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['ROUTE_LENGTH'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation($data['route_length'], $format) . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>
				</tr>';
    }

    if (in_array("move_duration", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['MOVE_DURATION'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation($data['drives_duration'], $format) . '</td>
				</tr>';
    }

    if (in_array("stop_duration", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['STOP_DURATION'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation($data['stops_duration'], $format) . '</td>
				</tr>';
    }

    if (in_array("stop_count", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['STOP_COUNT'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation(count($data['stops']), $format) . '</td>
				</tr>';
    }

    if (in_array("top_speed", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['TOP_SPEED'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation($data['top_speed'], $format) . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>
				</tr>';
    }

    if (in_array("avg_speed", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['AVG_SPEED'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation($data['avg_speed'], $format) . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>
				</tr>';
    }

    if (in_array("overspeed_count", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['OVERSPEED_COUNT'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation($overspeeds_count, $format) . '</td>
				</tr>';
    }

    if (in_array("fuel_consumption", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['FUEL_CONSUMPTION'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation($data['fuel_consumption'], $format) . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>
				</tr>';
    }

    if (in_array("avg_fuel_consumption", $data_items)) {
        if ($_SESSION["unit_capacity"] == 'l') {
            $result .= '<tr dir="' . $direction . '">
						<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['AVG_FUEL_CONSUMPTION_100_KM'], $format) . ':</strong></td>
						<td dir="' . $direction . '">' . get_language_translation($data['fuel_consumption_per_100km'], $format) . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>
					</tr>';
        } else {
            $result .= '<tr dir="' . $direction . '">
						<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['AVG_FUEL_CONSUMPTION_MPG'], $format) . ':</strong></td>
						<td dir="' . $direction . '">' . get_language_translation($data['fuel_consumption_mpg'], $format) . ' ' . get_language_translation($la['UNIT_MI'], $format) . '</td>
					</tr>';
        }
    }

    if (in_array("fuel_cost", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['FUEL_COST'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation($data['fuel_cost'], $format) . ' ' . $_SESSION["currency"] . '</td>
				</tr>';
    }

    if (in_array("engine_work", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['ENGINE_WORK'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation($data['engine_work'], $format) . '</td>
				</tr>';
    }

    if (in_array("engine_idle", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['ENGINE_IDLE'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation($data['engine_idle'], $format) . '</td>
				</tr>';
    }

    if (in_array("odometer", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['ODOMETER'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation($odometer, $format) . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>
				</tr>';
    }

    if (in_array("engine_hours", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['ENGINE_HOURS'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . getObjectEngineHours($imei, true) . '</td>
				</tr>';
    }

    $params = $data['route'][count($data['route']) - 1][6];
    $driver = getObjectDriver($user_id, $imei, $params);

    if (in_array("driver", $data_items)) {
        $result .= '<tr dir="' . $direction . '">';

        if (empty($driver['driver_name'])) {
            $driver['driver_name'] = get_language_translation($la['NA'], $format);
        }

        $result .= '<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['DRIVER'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . $driver['driver_name'] . '</td>
					</tr>';
    }

    if (in_array("address", $data_items)) {
        $result .= '<tr dir="' . $direction . '">';

        $result .= '<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['ADDRESS'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation((!empty($driver['driver_address']) ? $driver['driver_address'] : $la['NA']), $format) . '</td>
					</tr>';
    }

    if (in_array("phone", $data_items)) {
        $result .= '<tr dir="' . $direction . '">';

        $result .= '<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['PHONE'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation((!empty($driver['driver_phone']) ? $driver['driver_phone'] : $la['NA']), $format) . '</td>
					</tr>';
    }

    if (in_array("description", $data_items)) {
        $result .= '<tr dir="' . $direction . '">';

        $result .= '<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['DESCRIPTION'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation((!empty($driver['driver_desc']) ? $driver['driver_desc'] : $la['NA']), $format) . '</td>
					</tr>';
    }

    if (in_array("trailer", $data_items)) {
        $result .= '<tr dir="' . $direction . '">';

        $params = $data['route'][count($data['route']) - 1][6];
        $trailer = getObjectTrailer($user_id, $imei, $params);
        if (empty($trailer['trailer_name'])) {
            $trailer['trailer_name'] = get_language_translation($la['NA'], $format);
        }

        $result .= '<td dir="' . $direction . '"><strong dir="' . $direction . '">' . get_language_translation($la['TRAILER'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . get_language_translation($trailer['trailer_name'], $format) . '</td>
					</tr>';
    }

    if (in_array("custom_fields", $data_items)) {
        $custom_fields = getObjectCustomFields($imei);

        foreach ($custom_fields as $key => $value) {
            $result .= '<tr dir="' . $direction . '">
						<td dir="' . $direction . '"><strong dir="' . $direction . '">' . $value['name'] . ':</strong></td>
						<td dir="' . $direction . '">' . get_language_translation($value['value'], $format) . '</td>
					</tr>';
        }
    }

    $result .= '</table>';

    return $result;
}
