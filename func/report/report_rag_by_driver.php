<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_rag_by_driver_generate($imeis, $dtf, $dtt, $speed_limit, $data_items, $other, ?string $format = null)
{
    global $ms, $_SESSION, $la, $user_id;

    $direction = get_language_direction();

    $result = '<table dir="' . $direction . '" class="report" width="100%" ><tr align="center">';

    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DRIVER'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ROUTE_LENGTH'], $format) . '</th>';

    if (in_array("overspeed_score", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['OVERSPEED_DURATION'], $format) . '</th>';
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['OVERSPEED_SCORE'], $format) . '</th>';
    }

    if (in_array("harsh_acceleration_score", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['HARSH_ACCELERATION_COUNT'], $format) . '</th>';
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['HARSH_ACCELERATION_SCORE'], $format) . '</th>';
    }

    if (in_array("harsh_braking_score", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['HARSH_BRAKING_COUNT'], $format) . '</th>';
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['HARSH_BRAKING_SCORE'], $format) . '</th>';
    }

    if (in_array("harsh_cornering_score", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['HARSH_CORNERING_COUNT'], $format) . '</th>';
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['HARSH_CORNERING_SCORE'], $format) . '</th>';
    }

    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['RAG'], $format) . '</th>';
    $result .= '</tr>';

    $driver_routes = [];
    $driver_events = [];
    $rag = [];

    for ($i = 0; $i < count($imeis); ++$i) {
        $imei = $imeis[$i];

        $sensor = getSensorFromType($imei, 'da');

        if ($sensor) {
            // routes
            $accuracy = getObjectAccuracy($imei);

            $route = getRouteRaw($imei, $accuracy, $dtf, $dtt);

            if (count($route) == 0) {
                continue;
            }

            // filter jumping cordinates
            $route = removeRouteJunkPoints($route, $accuracy);

            $driver_assign_id = false;
            $driver_assign_id_prev = false;
            $overspeed = 0;

            for ($j = 0; $j < count($route) - 1; ++$j) {
                $sensor_data = getSensorValue($route[$j][6], $sensor[0]);
                $driver_assign_id = $sensor_data['value'];

                if (($driver_assign_id_prev == false) || ($driver_assign_id_prev == $driver_assign_id)) {
                    if (!isset($driver_routes[$driver_assign_id])) {
                        $driver_routes[$driver_assign_id] = [];
                        $driver_routes[$driver_assign_id]['route_length'] = 0;
                        $driver_routes[$driver_assign_id]['overspeed_duration'] = 0;
                    }

                    // route length
                    $route_length = getLengthBetweenCoordinates($route[$j][1], $route[$j][2], $route[$j + 1][1], $route[$j + 1][2]);
                    $route_length = convDistanceUnits($route_length, 'km', $_SESSION["unit_distance"]);

                    $driver_routes[$driver_assign_id]['route_length'] += $route_length;

                    // overspeeds
                    if ($route[$j][5] > $speed_limit) {
                        if ($overspeed == 0) {
                            $overspeed_start = $route[$j][0];
                            $overspeed = 1;
                        }
                    } else {
                        if ($overspeed == 1) {
                            $overspeed_end = $route[$j][0];
                            $driver_routes[$driver_assign_id]['overspeed_duration'] += strtotime($overspeed_end) - strtotime($overspeed_start);
                            $overspeed = 0;
                        }
                    }
                }

                $driver_assign_id_prev = $driver_assign_id;
            }

            // events
            $q = "SELECT * FROM `gs_user_events_data` WHERE `user_id`='" . $user_id . "' AND `imei`='" . $imei . "' AND dt_tracker BETWEEN '" . $dtf . "' AND '" . $dtt . "' ORDER BY dt_tracker ASC";
            $r = mysqli_query($ms, $q);

            while ($event = mysqli_fetch_array($r)) {
                $params = json_decode($event['params'], true);

                $sensor_data = getSensorValue($params, $sensor[0]);
                $driver_assign_id = $sensor_data['value'];

                if (!isset($driver_events[$driver_assign_id])) {
                    $driver_events[$driver_assign_id] = [];
                    $driver_events[$driver_assign_id]['haccel_count'] = 0;
                    $driver_events[$driver_assign_id]['hbrake_count'] = 0;
                    $driver_events[$driver_assign_id]['hcorn_count'] = 0;
                }

                if ($event['type'] == 'haccel') {
                    $driver_events[$driver_assign_id]['haccel_count'] += 1;
                }

                if ($event['type'] == 'hbrake') {
                    $driver_events[$driver_assign_id]['hbrake_count'] += 1;
                }

                if ($event['type'] == 'hcorn') {
                    $driver_events[$driver_assign_id]['hcorn_count'] += 1;
                }
            }
        }
    }

    // merge
    $rag = $driver_routes;

    foreach ($rag as $key => $value) {
        if (isset($driver_events[$key])) {
            $rag[$key] = array_merge($rag[$key], $driver_events[$key]);
        } else {
            $rag[$key]['haccel_count'] = 0;
            $rag[$key]['hbrake_count'] = 0;
            $rag[$key]['hcorn_count'] = 0;
        }
    }

    // rag
    foreach ($rag as $key => $value) {
        // skip drivers with 0 ID
        if ((string)$key == '0') {
            continue;
        }

        $q = "SELECT * FROM `gs_user_object_drivers` WHERE UPPER(`driver_assign_id`)='" . strtoupper($key) . "' AND `user_id`='" . $user_id . "'";
        $r = mysqli_query($ms, $q);
        $driver = mysqli_fetch_array($r);

        if ($driver) {
            $rag[$key]['driver_name'] = $driver['driver_name'];
        } else {
            $rag[$key]['driver_name'] = strtoupper($key);
        }

        $rag[$key]['route_length'] = sprintf('%0.2f', $rag[$key]['route_length']);

        if ($rag[$key]['route_length'] > 0) {
            $rag[$key]['overspeed_score'] = $rag[$key]['overspeed_duration'] / 10 / $rag[$key]['route_length'] * 100;
            $rag[$key]['overspeed_score'] = round($rag[$key]['overspeed_score'] * 100) / 100;

            $rag[$key]['haccel_score'] = $rag[$key]['haccel_count'] / $rag[$key]['route_length'] * 100;
            $rag[$key]['haccel_score'] = round($rag[$key]['haccel_score'] * 100) / 100;

            $rag[$key]['hbrake_score'] = $rag[$key]['hbrake_count'] / $rag[$key]['route_length'] * 100;
            $rag[$key]['hbrake_score'] = round($rag[$key]['hbrake_score'] * 100) / 100;

            $rag[$key]['hcorn_score'] = $rag[$key]['hcorn_count'] / $rag[$key]['route_length'] * 100;
            $rag[$key]['hcorn_score'] = round($rag[$key]['hcorn_score'] * 100) / 100;
        } else {
            $rag[$key]['overspeed_score'] = 0;
            $rag[$key]['haccel_score'] = 0;
            $rag[$key]['hbrake_score'] = 0;
            $rag[$key]['hcorn_score'] = 0;
        }

        $rag_score = 0;

        if (in_array("overspeed_score", $data_items)) {
            $rag_score += $rag[$key]['overspeed_score'];
        }

        if (in_array("harsh_acceleration_score", $data_items)) {
            $rag_score += $rag[$key]['haccel_score'];
        }

        if (in_array("harsh_braking_score", $data_items)) {
            $rag_score += $rag[$key]['hbrake_score'];
        }

        if (in_array("harsh_cornering_score", $data_items)) {
            $rag_score += $rag[$key]['hcorn_score'];
        }

        $rag[$key]['rag_score'] = round($rag_score * 100) / 100;
    }

    usort($rag, function ($a, $b) {
        return strcmp($a["driver_name"], $b["driver_name"]);
    });

    if (count($rag) == 0) {
        $result .= '<tr><td align="center" colspan="11">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr>';
    }

    // list all drivers
    for ($i = 0; $i < count($rag); ++$i) {
        $result .= '<tr dir="' . $direction . '" align="center">';

        $result .= '<td dir="' . $direction . '">' . $rag[$i]['driver_name'] . '</td>';
        $result .= '<td dir="' . $direction . '">' . $rag[$i]['route_length'] . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';

        if (in_array("overspeed_score", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . getTimeDetails($rag[$i]['overspeed_duration'], true) . '</td>';
            $result .= '<td dir="' . $direction . '">' . $rag[$i]['overspeed_score'] . '</td>';
        }

        if (in_array("harsh_acceleration_score", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $rag[$i]['haccel_count'] . '</td>';
            $result .= '<td dir="' . $direction . '">' . $rag[$i]['haccel_score'] . '</td>';
        }

        if (in_array("harsh_braking_score", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $rag[$i]['hbrake_count'] . '</td>';
            $result .= '<td dir="' . $direction . '">' . $rag[$i]['hbrake_score'] . '</td>';
        }

        if (in_array("harsh_cornering_score", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $rag[$i]['hcorn_count'] . '</td>';
            $result .= '<td dir="' . $direction . '">' . $rag[$i]['hcorn_score'] . '</td>';
        }

        if ($rag[$i]['rag_score'] <= $other['high_score'] / 2) {
            $rag_color = '#00FF00';
        } else if (($rag[$i]['rag_score'] > $other['high_score'] / 2) && ($rag[$i]['rag_score'] <= $other['high_score'])) {
            $rag_color = '#FFFF00';
        } else if ($rag[$i]['rag_score'] > $other['high_score']) {
            $rag_color = '#FF0000';
        }

        //if ($rag[$i]['rag_score'] <= 1)
        //{
        //	$rag_color = '#00FF00';
        //}
        //else if (($rag[$i]['rag_score'] > 1) && ($rag[$i]['rag_score'] <= 3))
        //{
        //	$rag_color = '#FFFF00';
        //}
        //else if ($rag[$i]['rag_score'] > 3)
        //{
        //	$rag_color = '#FF0000';
        //}

        $result .= '<td dir="' . $direction . '" bgcolor="' . $rag_color . '">' . $rag[$i]['rag_score'] . '</td>';

        $result .= '</tr>';
    }

    $result .= '</table>';

    return $result;

}
