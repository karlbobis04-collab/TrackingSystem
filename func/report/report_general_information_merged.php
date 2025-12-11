<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_general_information_merged_generate($imeis, $dtf, $dtt, $speed_limit, $stop_duration, $data_items, ?string $format = null)
{
    global $la, $user_id;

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

    if (in_array("stop_duration", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['STOP_DURATION'], $format) . '</th>';
    }

    if (in_array("stop_count", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['STOP_COUNT'], $format) . '</th>';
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

    if (in_array("fuel_consumption", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['FUEL_CONSUMPTION'], $format) . '</th>';
    }

    if (in_array("avg_fuel_consumption", $data_items)) {
        if ($_SESSION["unit_capacity"] == 'l') {
            $result .= '<th dir="' . $direction . '">' . get_language_translation($la['AVG_FUEL_CONSUMPTION_100_KM'], $format) . '</th>';
        } else {
            $result .= '<th dir="' . $direction . '">' . get_language_translation($la['AVG_FUEL_CONSUMPTION_MPG'], $format) . '</th>';
        }
    }

    if (in_array("fuel_cost", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['FUEL_COST'], $format) . '</th>';
    }

    if (in_array("engine_work", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ENGINE_WORK'], $format) . '</th>';
    }

    if (in_array("engine_idle", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ENGINE_IDLE'], $format) . '</th>';
    }

    if (in_array("odometer", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ODOMETER'], $format) . '</th>';
    }

    if (in_array("engine_hours", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ENGINE_HOURS'], $format) . '</th>';
    }

    // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
    /*if (in_array("driver", $data_items) && true === false) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DRIVER'], $format) . '</th>';
    }*/

    // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
    /*if (in_array("address", $data_items) && true === false) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DEPARTMENT'], $format) . '</th>';
    }*/

    // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
    /*if (in_array("phone", $data_items) && true === false) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['PHONE'], $format) . '</th>';
    }*/

    // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
    /*if (in_array("description", $data_items) && true === false) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ROLE'], $format) . '</th>';
    }*/

    // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
    /*if (in_array("model", $data_items) && true === false) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['MODEL'], $format) . '</th>';
    }*/

    if (in_array("trailer", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TRAILER'], $format) . '</th>';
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

    $total_route_length = 0;
    $total_drives_duration = 0;
    $total_stops_duration = 0;
    $total_stop_count = 0;
    $total_top_speed = 0;
    $total_avg_speed = 0;
    $total_overspeed_count = 0;
    $total_fuel_consumption = 0;
    $total_avg_fuel_consumption = 0;
    $total_avg_fuel_consumption_cnt = 0;
    $total_fuel_cost = 0;
    $total_engine_work = 0;
    $total_engine_idle = 0;
    $total_odometer = 0;
    $total_engine_hours = 0;

    $is_data = false;

    for ($i = 0; $i < count($imeis); ++$i) {
        $imei = $imeis[$i];

        $data = getRoute($user_id, $imei, $dtf, $dtt, $stop_duration, true);

        if (count($data['route']) == 0) {
            $result .= '<tr dir="' . $direction . '" align="center">';
            $result .= '<td dir="' . $direction . '">' . get_language_translation(getObjectName($imei), $format) . '</td>';
            $result .= '<td colspan="28" dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td>';
            $result .= '</tr>';
        } else {
            $is_data = true;

            if ($speed_limit > 0) {
                $overspeeds = getRouteOverspeeds($data['route'], $speed_limit);
                $overspeed_count = count($overspeeds);
            } else {
                $overspeed_count = 0;
            }

            $odometer = getObjectOdometer($imei);
            $odometer = floor(convDistanceUnits($odometer, 'km', $_SESSION["unit_distance"]));

            $result .= '<tr dir="' . $direction . '" align="center">';

            $result .= '<td dir="' . $direction . '">' . getObjectName($imei) . '</td>';

            if (in_array("route_start", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . get_language_translation($data['route'][0][0], $format) . '</td>';
            }

            if (in_array("route_end", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . get_language_translation($data['route'][count($data['route']) - 1][0], $format) . '</td>';
            }

            if (in_array("route_length", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . get_language_translation($data['route_length'], $format) . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';

                $total_route_length += $data['route_length'];
            }

            if (in_array("move_duration", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . get_language_translation(($data['drives_duration'] ?? $la['NA']), $format) . '</td>';

                $total_drives_duration += $data['drives_duration_time'];
            }

            if (in_array("stop_duration", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . get_language_translation($data['stops_duration'], $format) . '</td>';

                $total_stops_duration += $data['stops_duration_time'];
            }

            if (in_array("stop_count", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . count($data['stops']) . '</td>';

                $total_stop_count += count($data['stops']);
            }

            if (in_array("top_speed", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . get_language_translation($data['top_speed'], $format) . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>';
            }

            if (in_array("avg_speed", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . get_language_translation($data['avg_speed'], $format) . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>';
            }

            if (in_array("overspeed_count", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . get_language_translation($overspeed_count, $format) . '</td>';

                $total_overspeed_count += $overspeed_count;
            }

            if (in_array("fuel_consumption", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . get_language_translation($data['fuel_consumption'], $format) . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>';

                $total_fuel_consumption += $data['fuel_consumption'];
            }

            if (in_array("avg_fuel_consumption", $data_items)) {
                if ($_SESSION["unit_capacity"] == 'l') {
                    $result .= '<td dir="' . $direction . '">' . get_language_translation($data['fuel_consumption_per_100km'], $format) . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>';
                    $total_avg_fuel_consumption += $data['fuel_consumption_per_100km'];

                    if ($data['fuel_consumption_per_100km'] > 0) {
                        $total_avg_fuel_consumption_cnt += 1;
                    }
                } else {
                    $result .= '<td dir="' . $direction . '">' . get_language_translation($data['fuel_consumption_mpg'], $format) . ' ' . get_language_translation($la['UNIT_MI'], $format) . '</td>';
                    $total_avg_fuel_consumption += $data['fuel_consumption_mpg'];

                    if ($data['fuel_consumption_mpg'] > 0) {
                        $total_avg_fuel_consumption_cnt += 1;
                    }
                }
            }

            if (in_array("fuel_cost", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . get_language_translation(($data['fuel_cost'] . ' ' . $_SESSION["currency"]), $format) . '</td>';

                $total_fuel_cost += $data['fuel_cost'];
            }

            if (in_array("engine_work", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . get_language_translation($data['engine_work'], $format) . '</td>';

                $total_engine_work += $data['engine_work_time'];
            }

            if (in_array("engine_idle", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . get_language_translation($data['engine_idle'], $format) . '</td>';

                $total_engine_idle += $data['engine_idle_time'];
            }

            if (in_array("odometer", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . get_language_translation($odometer, $format) . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';

                $total_odometer += $odometer;
            }

            if (in_array("engine_hours", $data_items)) {
                $engine_hours = getObjectEngineHours($imei, true);

                $result .= '<td dir="' . $direction . '">' . get_language_translation($engine_hours, $format) . '</td>';

                $total_engine_hours += floatval($engine_hours);
            }
            $params = $data['route'][count($data['route']) - 1][6];
            $driver = getObjectDriver($user_id, $imei, $params);

            // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
            /*if (in_array("driver", $data_items) && true === false) {
                $result .= '<td dir="' . $direction . '">' . $driver['driver_name'] . '</td>';
            }*/

            // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
            /*if (in_array("address", $data_items) && true === false) {
                $result .= '<td dir="' . $direction . '">' . $driver['driver_address'] . '</td>';
            }*/

            // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
            /*if (in_array("phone", $data_items) && true === false) {
                $result .= '<td dir="' . $direction . '">' . $driver['driver_phone'] . '</td>';
            }*/

            // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
            /*if (in_array("description", $data_items) && true === false) {
                $result .= '<td dir="' . $direction . '">' . $driver['driver_desc'] . '</td>';
            }*/

            // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
            /*if (in_array("model", $data_items) && true === false) {
                $model = getObjectField($imei, 'model');
                $result .= '<td dir="' . $direction . '">' . $model . '</td>';
            }*/

            if (in_array("trailer", $data_items)) {
                $params = $data['route'][count($data['route']) - 1][6];
                $trailer = getObjectTrailer($user_id, $imei, $params);
                if (empty($trailer['trailer_name'])) {
                    $trailer['trailer_name'] = get_language_translation($la['NA'], $format);
                }

                $result .= '<td dir="' . $direction . '">' . $trailer['trailer_name'] . '</td>';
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

            $result .= '</tr>';
        }
    }

    if (in_array("total", $data_items) && ($is_data == true)) {
        $result .= '<tr dir="' . $direction . '" align="center">';

        $result .= '<td dir="' . $direction . '"></td>';

        if (in_array("route_start", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("route_end", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("route_length", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . get_language_translation($total_route_length, $format) . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';
        }

        if (in_array("move_duration", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . getTimeDetails($total_drives_duration, true) . '</td>';
        }

        if (in_array("stop_duration", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . getTimeDetails($total_stops_duration, true) . '</td>';
        }

        if (in_array("stop_count", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . get_language_translation($total_stop_count, $format) . '</td>';
        }

        if (in_array("top_speed", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("avg_speed", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("overspeed_count", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . get_language_translation($total_overspeed_count, $format) . '</td>';
        }

        if (in_array("fuel_consumption", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . get_language_translation($total_fuel_consumption, $format) . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>';
        }

        if (in_array("avg_fuel_consumption", $data_items)) {
            if (($total_avg_fuel_consumption > 0) && ($total_avg_fuel_consumption_cnt > 0)) {
                $total_avg_fuel_consumption = $total_avg_fuel_consumption / $total_avg_fuel_consumption_cnt;
                $total_avg_fuel_consumption = round($total_avg_fuel_consumption * 100) / 100;
            }

            if ($_SESSION["unit_capacity"] == 'l') {
                $result .= '<td dir="' . $direction . '">' . get_language_translation($total_avg_fuel_consumption, $format) . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>';
            } else {
                $result .= '<td dir="' . $direction . '">' . get_language_translation($total_avg_fuel_consumption, $format) . ' ' . get_language_translation($la['UNIT_MI'], $format) . '</td>';
            }
        }

        if (in_array("fuel_cost", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . get_language_translation(($total_fuel_cost . ' ' . $_SESSION["currency"]), $format) . '</td>';
        }

        if (in_array("engine_work", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . get_language_translation(getTimeDetails($total_engine_work, true), $format) . '</td>';
        }

        if (in_array("engine_idle", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . get_language_translation(getTimeDetails($total_engine_idle, true), $format) . '</td>';
        }

        if (in_array("odometer", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . get_language_translation($total_odometer, $format) . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';
        }

        if (in_array("engine_hours", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . get_language_translation($total_engine_hours, $format) . ' ' . get_language_translation($la['UNIT_H'], $format) . '</td>';
        }

        if (in_array("driver", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("trailer", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }
        if (in_array("vehicle_plate", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }
        if (in_array("vehicle_transport_model", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }
        if (in_array("vehicle_yom", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }
        if (in_array("vehicle_pmv_code", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }
        if (in_array("driver_name", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }
        if (in_array("driver_id_number", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }
        if (in_array("driver_department", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }
        if (in_array("driver_phone", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }
        if (in_array("driver_position", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        $result .= '</tr>';
    }

    $result .= '</table>';

    return $result;
}
