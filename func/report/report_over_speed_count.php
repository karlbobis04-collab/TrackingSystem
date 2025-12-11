<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_over_speed_count_generate($imeis, $dtf, $dtt, $speed_limit, $data_items, ?string $format = null)
{
    global $ms, $_SESSION, $la, $user_id;

    $direction = get_language_direction();

    $result = '<table dir="' . $direction . '" class="report" width="100%"><tr align="center">';

    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['OBJECT'], $format) . '</th>';

    if (in_array("route_start", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ROUTE_START'], $format) . '</th>';
    }

    if (in_array("route_end", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ROUTE_END'], $format) . '</th>';
    }

    if (in_array("route_length", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ROUTE_LENGTH'], $format) . '</th>';
    }

    if (in_array("move_duration", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['MOVE_DURATION'], $format) . '</th>';
    }

    if (in_array("top_speed", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TOP_SPEED'], $format) . '</th>';
    }

    if (in_array("avg_speed", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['AVG_SPEED'], $format) . '</th>';
    }

    if (in_array("overspeed_count", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['OVERSPEED_COUNT'], $format) . '</th>';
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

    $result .= '</tr>';

    for ($i = 0; $i < count($imeis); ++$i) {
        $imei = $imeis[$i];

        $accuracy = getObjectAccuracy($imei);
        $route = getRoute($user_id, $imei, $dtf, $dtt, 1, true);
        $overspeeds = getRouteOverspeeds($route['route'], $speed_limit);

        if (count($route['route']) == 0) {
            $result .= '<tr dir="' . $direction . '" align="center">';
            $result .= '<td dir="' . $direction . '">' . getObjectName($imei) . '</td>';
            $result .= '<td dir="' . $direction . '" colspan="7">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td>';
            $result .= '</tr>';
        } else {
            $result .= '<tr dir="' . $direction . '" align="center">';

            $result .= '<td dir="' . $direction . '">' . getObjectName($imei) . '</td>';

            if (in_array("route_start", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $route['route'][0][0] . '</td>';
            }

            if (in_array("route_end", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $route['route'][count($route['route']) - 1][0] . '</td>';
            }

            if (in_array("route_length", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $route['route_length'] . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';
            }

            if (in_array("move_duration", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $route['drives_duration'] . '</td>';
            }

            if (in_array("top_speed", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $route['top_speed'] . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>';
            }

            if (in_array("avg_speed", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $route['avg_speed'] . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>';
            }

            if (in_array("overspeed_count", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . count($overspeeds) . '</td>';
            }

            //
            // @todo: move to external service, use cache engine
            $params = [];//$data['route'][count($data['route']) - 1][6];
            $driver = getObjectDriver($user_id, $imei, $params);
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

            $result .= '</tr>';
        }
    }

    $result .= '</table>';

    return $result;
}
