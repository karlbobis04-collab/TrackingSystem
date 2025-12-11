<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_zone_in_out_with_general_information_generate($imei, $dtf, $dtt, $speed_limit, $stop_duration, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $zone_ids, $data_items, ?string $format = null) //ZONE_IN_OUT_WITH_GEN_INFO
{
    global $ms, $_SESSION, $la, $user_id;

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
    $result .= '<tr dir="' . $direction . '">
				<td dir="' . $direction . '"><strong>' . get_language_translation($la['ROUTE_START'], $format) . ':</strong></td>
				<td dir="' . $direction . '">' . $data['route'][0][0] . '</td>
			</tr>';


    $result .= '<tr dir="' . $direction . '">
				<td dir="' . $direction . '"><strong>' . get_language_translation($la['ROUTE_END'], $format) . ':</strong></td>
				<td dir="' . $direction . '">' . $data['route'][count($data['route']) - 1][0] . '</td>
			</tr>';


    $result .= '<tr dir="' . $direction . '">
				<td dir="' . $direction . '"><strong>' . get_language_translation($la['ROUTE_LENGTH'], $format) . ':</strong></td>
				<td dir="' . $direction . '">' . $data['route_length'] . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>
			</tr>';

    $result .= '<tr dir="' . $direction . '">
				<td dir="' . $direction . '"><strong>' . get_language_translation($la['MOVE_DURATION'], $format) . ':</strong></td>
				<td dir="' . $direction . '">' . $data['drives_duration'] . '</td>
			</tr>';

    $result .= '<tr dir="' . $direction . '">
				<td dir="' . $direction . '"><strong>' . get_language_translation($la['STOP_DURATION'], $format) . ':</strong></td>
				<td dir="' . $direction . '">' . $data['stops_duration'] . '</td>
			</tr>';

    $result .= '<tr dir="' . $direction . '">
				<td dir="' . $direction . '"><strong>' . get_language_translation($la['STOP_COUNT'], $format) . ':</strong></td>
				<td dir="' . $direction . '">' . count($data['stops']) . '</td>
			</tr>';

    $result .= '<tr dir="' . $direction . '">
				<td dir="' . $direction . '"><strong>' . get_language_translation($la['TOP_SPEED'], $format) . ':</strong></td>
				<td dir="' . $direction . '">' . $data['top_speed'] . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>
			</tr>';

    $result .= '<tr dir="' . $direction . '">
				<td dir="' . $direction . '"><strong>' . get_language_translation($la['AVG_SPEED'], $format) . ':</strong></td>
				<td dir="' . $direction . '">' . $data['avg_speed'] . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>
			</tr>';

    $result .= '<tr dir="' . $direction . '">
				<td dir="' . $direction . '"><strong>' . get_language_translation($la['OVERSPEED_COUNT'], $format) . ':</strong></td>
				<td dir="' . $direction . '">' . $overspeeds_count . '</td>
			</tr>';

    $result .= '<tr dir="' . $direction . '">
				<td dir="' . $direction . '"><strong>' . get_language_translation($la['FUEL_CONSUMPTION'], $format) . ':</strong></td>
				<td dir="' . $direction . '">' . $data['fuel_consumption'] . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>
			</tr>';

    if ($_SESSION["unit_capacity"] == 'l') {
        $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong>' . get_language_translation($la['AVG_FUEL_CONSUMPTION_100_KM'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . $data['fuel_consumption_per_100km'] . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>
				</tr>';
    } else {
        $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong>' . get_language_translation($la['AVG_FUEL_CONSUMPTION_MPG'], $format) . ':</strong></td>
					<td dir="' . $direction . '">' . $data['fuel_consumption_mpg'] . ' ' . get_language_translation($la['UNIT_MI'], $format) . '</td>
				</tr>';
    }

    $result .= '<tr dir="' . $direction . '">
				<td dir="' . $direction . '"><strong>' . get_language_translation($la['FUEL_COST'], $format) . ':</strong></td>
				<td dir="' . $direction . '">' . $data['fuel_cost'] . ' ' . $_SESSION["currency"] . '</td>
			</tr>';

    $result .= '<tr dir="' . $direction . '">
				<td dir="' . $direction . '"><strong>' . get_language_translation($la['ENGINE_WORK'], $format) . ':</strong></td>
				<td dir="' . $direction . '">' . $data['engine_work'] . '</td>
			</tr>';

    $result .= '<tr dir="' . $direction . '">
				<td dir="' . $direction . '"><strong>' . get_language_translation($la['ENGINE_IDLE'], $format) . ':</strong></td>
				<td dir="' . $direction . '">' . $data['engine_idle'] . '</td>
			</tr>';

    $result .= '<tr dir="' . $direction . '">
				<td dir="' . $direction . '"><strong>' . get_language_translation($la['ODOMETER'], $format) . ':</strong></td>
				<td dir="' . $direction . '">' . $odometer . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>
			</tr>';

    $result .= '<tr dir="' . $direction . '">
				<td dir="' . $direction . '"><strong>' . get_language_translation($la['ENGINE_HOURS'], $format) . ':</strong></td>
				<td dir="' . $direction . '">' . getObjectEngineHours($imei, true) . '</td>
			</tr>';

    $result .= '<tr dir="' . $direction . '">';

    $params = $data['route'][count($data['route']) - 1][6];
    $driver = getObjectDriver($user_id, $imei, $params);
    if (empty($driver['driver_name'])) {
        $driver['driver_name'] = get_language_translation($la['NA'], $format);
    }

    $result .= '<td dir="' . $direction . '"><strong>' . get_language_translation($la['DRIVER'], $format) . ':</strong></td>
				<td dir="' . $direction . '">' . $driver['driver_name'] . '</td>
				</tr>';

    $result .= '<tr dir="' . $direction . '">';
    $params = $data['route'][count($data['route']) - 1][6];
    $trailer = getObjectTrailer($user_id, $imei, $params);
    if (empty($trailer['trailer_name'])) {
        $trailer['trailer_name'] = get_language_translation($la['NA'], $format);
    }

    $result .= '<td dir="' . $direction . '"><strong>' . get_language_translation($la['TRAILER'], $format) . ':</strong></td>
				<td dir="' . $direction . '">' . $trailer['trailer_name'] . '</td>
				</tr>';

    $result .= '</table>';

    $result .= '<br/>';

    // zone in/out
    $zone_ids = explode(",", $zone_ids);

    $accuracy = getObjectAccuracy($imei);

    $route = getRouteRaw($imei, $accuracy, $dtf, $dtt);
    //$route = removeRouteFakeCoordinates($route, array());

    $q = "SELECT * FROM `gs_user_zones` WHERE `user_id`='" . $user_id . "'";
    $r = mysqli_query($ms, $q);
    $zones = [];

    while ($row = mysqli_fetch_array($r)) {
        if (in_array($row['zone_id'], $zone_ids)) {
            $zones[] = [$row['zone_id'], $row['zone_name'], $row['zone_vertices']];
        }
    }

    if ((count($route) == 0) || (count($zones) == 0)) {
        return false;
    }

    $in_zones = [];
    $in_zone = 0;
    $in_zone_route_length = 0;
    $in_zone_engine_hours = 0;
    $in_zones_total = [];

    // get ACC sensor
    $sensor = getSensorFromType($imei, 'acc');
    $acc = $sensor[0]['param'];

    for ($i = 0; $i < count($route); ++$i) {
        $point_dt_tracker = $route[$i][0];
        $point_lat = $route[$i][1];
        $point_lng = $route[$i][2];
        $point_params = $route[$i][6];

        for ($j = 0; $j < count($zones); ++$j) {
            $zone_id = $zones[$j][0];
            $zone_name = $zones[$j][1];
            $zone_vertices = $zones[$j][2];

            $isPointInPolygon = isPointInPolygon($zone_vertices, $point_lat, $point_lng);

            if ($isPointInPolygon) {
                if ($in_zone == 0) {
                    $in_zone_start = $route[$i][0];
                    $in_zone_name = $zone_name;
                    $in_zone_lat = $point_lat;
                    $in_zone_lng = $point_lng;
                    $in_zone = $zone_id;
                }

                if (isset($prev_point_lat) && isset($prev_point_lng)) {
                    $in_zone_route_length += getLengthBetweenCoordinates($prev_point_lat, $prev_point_lng, $point_lat, $point_lng);

                    if ($acc !== false) {
                        if (isset($prev_point_params[$acc]) && isset($point_params[$acc])) {
                            if (($prev_point_params[$acc] == '1') && ($point_params[$acc] == '1')) {
                                $in_zone_engine_hours += strtotime($point_dt_tracker) - strtotime($prev_point_dt_tracker);
                            }
                        }
                    }
                }
            } else {
                if ($in_zone == $zone_id) {
                    $in_zone_end = $route[$i][0];
                    $in_zone_duration = strtotime($in_zone_end) - strtotime($in_zone_start);

                    $in_zone_route_length = convDistanceUnits($in_zone_route_length, 'km', $_SESSION["unit_distance"]);
                    $in_zone_route_length = (round($in_zone_route_length * 100) / 100);

                    $in_zones[] = [$in_zone_start,
                        $in_zone_end,
                        $in_zone_duration,
                        $in_zone_route_length,
                        $in_zone_engine_hours,
                        $in_zone_name,
                        $in_zone_lat,
                        $in_zone_lng,
                    ];

                    if (isset($in_zones_total[$zone_id])) {
                        $in_zones_total[$zone_id]['duration'] += $in_zone_duration;
                        $in_zones_total[$zone_id]['route_length'] += $in_zone_route_length;
                        $in_zones_total[$zone_id]['engine_hours'] += $in_zone_engine_hours;
                    } else {
                        $in_zones_total[$zone_id] = ['name' => $in_zone_name, 'duration' => $in_zone_duration, 'route_length' => $in_zone_route_length, 'engine_hours' => $in_zone_engine_hours];
                    }

                    $in_zone = 0;
                    $in_zone_route_length = 0;
                    $in_zone_engine_hours = 0;
                }
            }
        }

        $prev_point_dt_tracker = $point_dt_tracker;
        $prev_point_lat = $point_lat;
        $prev_point_lng = $point_lng;
        $prev_point_params = $point_params;
    }

    // add last zone record if it did not leave
    if ($in_zone != 0) {
        $in_zone_end = $route[$i - 1][0];
        $in_zone_duration = strtotime($in_zone_end) - strtotime($in_zone_start);

        $in_zone_route_length = convDistanceUnits($in_zone_route_length, 'km', $_SESSION["unit_distance"]);
        $in_zone_route_length = (round($in_zone_route_length * 100) / 100);

        $in_zones[] = [$in_zone_start,
            get_language_translation($la['NA'], $format),
            $in_zone_duration,
            $in_zone_route_length,
            $in_zone_engine_hours,
            $in_zone_name,
            $in_zone_lat,
            $in_zone_lng,
        ];

        if (isset($in_zones_total[$zone_id])) {
            $in_zones_total[$zone_id]['duration'] += $in_zone_duration;
            $in_zones_total[$zone_id]['route_length'] += $in_zone_route_length;
            $in_zones_total[$zone_id]['engine_hours'] += $in_zone_engine_hours;
        } else {
            $in_zones_total[$zone_id] = ['name' => $in_zone_name, 'duration' => $in_zone_duration, 'route_length' => $in_zone_route_length, 'engine_hours' => $in_zone_engine_hours];
        }
    }

    if (count($in_zones) == 0) {
        return false;
    }

    $result .= '<table dir="' . $direction . '" class="report" width="100%"><tr align="center">';

    if (in_array("zone_in", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ZONE_IN'], $format) . '</th>';
    }

    if (in_array("zone_out", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ZONE_OUT'], $format) . '</th>';
    }

    if (in_array("duration", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DURATION'], $format) . '</th>';
    }

    if (in_array("route_length", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ROUTE_LENGTH'], $format) . '</th>';
    }

    if (in_array("engine_hours", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ENGINE_HOURS'], $format) . '</th>';
    }

    if (in_array("zone_name", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ZONE_NAME'], $format) . '</th>';
    }

    if (in_array("zone_position", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ZONE_POSITION'], $format) . '</th>';
    }

    $result .= '</tr>';

    for ($i = 0; $i < count($in_zones); ++$i) {
        $result .= '<tr dir="' . $direction . '" align="center">';

        if (in_array("zone_in", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $in_zones[$i][0] . '</td>';
        }

        if (in_array("zone_out", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $in_zones[$i][1] . '</td>';
        }

        if (in_array("duration", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . getTimeDetails($in_zones[$i][2], true) . '</td>';
        }

        if (in_array("route_length", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $in_zones[$i][3] . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';
        }

        if (in_array("engine_hours", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . getTimeDetails($in_zones[$i][4], true) . '</td>';
        }

        if (in_array("zone_name", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $in_zones[$i][5] . '</td>';
        }

        if (in_array("zone_position", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . report_get_possition($in_zones[$i][6], $in_zones[$i][7], $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses) . '</td>';
        }

        $result .= '</tr>';
    }

    $result .= '</table>';

    if (in_array("total", $data_items)) {

        $result .= '<br/>';

        usort($in_zones_total, function ($a, $b) {
            return strcmp($a["name"], $b["name"]);
        });

        $result .= '<table dir="' . $direction . '">';
        foreach ($in_zones_total as $key => $value) {
            $result .= '<tr dir="' . $direction . '">
					<td dir="' . $direction . '"><strong>' . $value['name'] . ':</strong></td>
					<td dir="' . $direction . '">' . getTimeDetails($value['duration'], true) . ';</td>
					<td dir="' . $direction . '">' . $value['route_length'] . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . ';</td>
					<td dir="' . $direction . '">' . getTimeDetails($value['engine_hours'], true) . '.</td>
				</tr>';
        }
        $result .= '</table>';
    }

    return $result;
}
