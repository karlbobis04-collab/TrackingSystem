<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_rag_by_object_generate($imeis, $dtf, $dtt, $speed_limit, $data_items, $other, ?string $format = null)
{
    global $ms, $_SESSION, $la, $user_id;

    $direction = get_language_direction();

    $result = '<table dir="' . $direction . '" class="report" width="100%" ><tr align="center">';

    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DRIVER'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['OBJECT'], $format) . '</th>';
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

    //
    if (in_array("vehicle_plate", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['VEHICLE_PLATE'], $format) . '</th>';
    }
    if (in_array("vehicle_transport_model", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['VEHICLE_TRANSPORT_MODEL'], $format) . '</th>';
    }
    if (in_array("vehicle_yom", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['VEHICLE_YOM'], $format) . '</th>';
    }
    if (in_array("vehicle_pmv_code", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['VEHICLE_PMV_CODE'], $format) . '</th>';
    }
    if (in_array("driver_name", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DRIVER_NAME'], $format) . '</th>';
    }
    if (in_array("driver_id_number", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DRIVER_ID_NUMBER'], $format) . '</th>';
    }
    if (in_array("driver_department", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DRIVER_DEPARTMENT'], $format) . '</th>';
    }
    if (in_array("driver_phone", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DRIVER_PHONE'], $format) . '</th>';
    }
    if (in_array("driver_position", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DRIVER_POSITION'], $format) . '</th>';
    }
    //

    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['RAG'], $format) . '</th>';
    $result .= '</tr>';

    $rag = [];

    for ($i = 0; $i < count($imeis); ++$i) {
        $imei = $imeis[$i];

        $data = getRoute($user_id, $imei, $dtf, $dtt, 1, true);

        if (count($data['route']) == 0) {
            continue;
        }

        $haccel_count = 0;
        $hbrake_count = 0;
        $hcorn_count = 0;

        $q = "SELECT * FROM `gs_user_events_data` WHERE `user_id`='" . $user_id . "' AND `imei`='" . $imei . "'
			AND `type`='haccel' AND dt_tracker BETWEEN '" . $dtf . "' AND '" . $dtt . "' ORDER BY dt_tracker ASC";
        $r = mysqli_query($ms, $q);

        $haccel_count = mysqli_num_rows($r);

        $q = "SELECT * FROM `gs_user_events_data` WHERE `user_id`='" . $user_id . "' AND `imei`='" . $imei . "'
			AND `type`='hbrake' AND dt_tracker BETWEEN '" . $dtf . "' AND '" . $dtt . "' ORDER BY dt_tracker ASC";
        $r = mysqli_query($ms, $q);

        $hbrake_count = mysqli_num_rows($r);

        $q = "SELECT * FROM `gs_user_events_data` WHERE `user_id`='" . $user_id . "' AND `imei`='" . $imei . "'
			AND `type`='hcorn' AND dt_tracker BETWEEN '" . $dtf . "' AND '" . $dtt . "' ORDER BY dt_tracker ASC";
        $r = mysqli_query($ms, $q);

        $hcorn_count = mysqli_num_rows($r);

        $q = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "'";
        $r = mysqli_query($ms, $q);
        $row = mysqli_fetch_array($r);
        $params = json_decode($row['params'], true);
        $driver = getObjectDriver($user_id, $imei, $params);

        if ($driver == false) {
            continue;
        }

        $route_length = $data['route_length'];

        $overspeed_duration = 0;
        $overspeed = 0;

        for ($j = 0; $j < count($data['route']); ++$j) {
            $speed = $data['route'][$j][5];

            if ($speed > $speed_limit) {
                if ($overspeed == 0) {
                    $overspeed_start = $data['route'][$j][0];
                    $overspeed = 1;
                }
            } else {
                if ($overspeed == 1) {
                    $overspeed_end = $data['route'][$j][0];
                    $overspeed_duration += strtotime($overspeed_end) - strtotime($overspeed_start);
                    $overspeed = 0;
                }
            }
        }

        if ($route_length > 0) {
            $overspeed_score = $overspeed_duration / 10 / $route_length * 100;
            $overspeed_score = round($overspeed_score * 100) / 100;

            $haccel_score = $haccel_count / $route_length * 100;
            $haccel_score = round($haccel_score * 100) / 100;

            $hbrake_score = $hbrake_count / $route_length * 100;
            $hbrake_score = round($hbrake_score * 100) / 100;

            $hcorn_score = $hcorn_count / $route_length * 100;
            $hcorn_score = round($hcorn_score * 100) / 100;
        } else {
            $overspeed_score = 0;
            $haccel_score = 0;
            $hbrake_score = 0;
            $hcorn_score = 0;
        }

        $rag_score = 0;

        if (in_array("overspeed_score", $data_items)) {
            $rag_score += $overspeed_score;
        }

        if (in_array("harsh_acceleration_score", $data_items)) {
            $rag_score += $haccel_score;
        }

        if (in_array("harsh_braking_score", $data_items)) {
            $rag_score += $hbrake_score;
        }

        if (in_array("harsh_cornering_score", $data_items)) {
            $rag_score += $hcorn_score;
        }

        $rag_score = round($rag_score * 100) / 100;

        $rag[] = ['driver_name' => $driver['driver_name'],
            'object_name' => getObjectName($imei),
            'route_length' => $route_length,
            'overspeed_duration' => $overspeed_duration,
            'overspeed_score' => $overspeed_score,
            'haccel_count' => $haccel_count,
            'haccel_score' => $haccel_score,
            'hbrake_count' => $hbrake_count,
            'hbrake_score' => $hbrake_score,
            'hcorn_count' => $hcorn_count,
            'hcorn_score' => $hcorn_score,
            'rag_score' => $rag_score,
        ];
    }

    usort($rag, function ($a, $b) {
        return strcmp($a["driver_name"], $b["driver_name"]);
    });

    if (count($rag) == 0) {
        $result .= '<tr dir="' . $direction . '"><td dir="' . $direction . '" align="center" colspan="12">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr>';
    }

    // list all drivers
    for ($i = 0; $i < count($rag); ++$i) {
        $result .= '<tr dir="' . $direction . '" align="center">';

        $result .= '<td dir="' . $direction . '">' . $rag[$i]['driver_name'] . '</td>';
        $result .= '<td dir="' . $direction . '">' . $rag[$i]['object_name'] . '</td>';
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

        //
        // @todo: move to external service, use cache engine
        $object_data_extended = getObjectsDataExtended($imei);
        if (in_array('vehicle_plate', $data_items)) {
            $value = !empty($object_data_extended['plate_number']) ? $object_data_extended['plate_number'] : $la['NA'];
            $result .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
        }
        if (in_array('vehicle_transport_model', $data_items)) {
            $value = !empty($object_data_extended['model']) ? $object_data_extended['model'] : $la['NA'];
            $result .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
        }
        if (in_array('vehicle_yom', $data_items)) {
            $value = !empty($object_data_extended['yom']) ? $object_data_extended['yom'] : $la['NA'];
            $result .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
        }
        if (in_array('vehicle_pmv_code', $data_items)) {
            $value = !empty($object_data_extended['pmv_code']) ? $object_data_extended['pmv_code'] : $la['NA'];
            $result .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
        }
        if (in_array('driver_name', $data_items)) {
            $value = !empty($driver['driver_name']) ? $driver['driver_name'] : $la['NA'];
            $result .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
        }
        if (in_array('driver_id_number', $data_items)) {
            $value = !empty($driver['driver_id']) ? $driver['driver_id'] : $la['NA'];
            $result .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
        }
        if (in_array('driver_department', $data_items)) {
            $value = !empty($driver['driver_address']) ? $driver['driver_address'] : $la['NA'];
            $result .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
        }
        if (in_array('driver_phone', $data_items)) {
            $value = !empty($driver['driver_phone']) ? $driver['driver_phone'] : $la['NA'];
            $result .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
        }
        if (in_array('driver_position', $data_items)) {
            $value = !empty($driver['driver_desc']) ? $driver['driver_desc'] : $la['NA'];
            $result .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
        }
        //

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
