<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_mileage_daily_generate($imei, $dtf, $dtt, $data_items, ?string $format = null) //MILEAGE_DAILY
{
    global $la, $user_id;

    $direction = get_language_direction();

    $result = '';

    // get date ranges
    $dates = [];
    $current = strtotime($dtf);
    $last = strtotime($dtt);

    while ($current < $last) {
        $date = gmdate('Y-m-d H:i:s', $current);

        if (count($dates) == 0) {
            $dates[] = $date;
        } else {
            $dates[] = convUserUTCTimezone(substr(convUserTimezone($date), 0, 10));
        }

        $current = strtotime('+1 day', $current);
    }

    array_push($dates, $dtt);

    $rows = '';

    $total_drives_duration = 0;
    $total_route_length = 0;
    $total_fuel_consumption = 0;
    $total_fuel_cost = 0;
    $total_engine_hours = 0;

    for ($i = 0; $i < count($dates) - 1; ++$i) {
        $result .= $dates[$i] . '</br>';

        $data = getRoute($user_id, $imei, $dates[$i], $dates[$i + 1], 1, true);

        if (count($data['route']) > 0) {
            $rows .= '<tr dir="' . $direction . '" align="center">';

            if (in_array("time", $data_items)) {
                $rows .= '<td dir="' . $direction . '">' . substr($data['route'][0][0], 0, 10) . '</td>';
            }

            if (in_array("start", $data_items)) {
                $rows .= '<td dir="' . $direction . '">' . $data['route'][0][0] . '</td>';
            }

            if (in_array("end", $data_items)) {
                $rows .= '<td dir="' . $direction . '">' . $data['route'][count($data['route']) - 1][0] . '</td>';
            }

            if (in_array("move_duration", $data_items)) {
                $rows .= '<td dir="' . $direction . '">' . $data['drives_duration'] . '</td>';
                $total_drives_duration += $data['drives_duration_time'];
            }

            if (in_array("route_length", $data_items)) {
                $rows .= '<td dir="' . $direction . '">' . $data['route_length'] . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';
                $total_route_length += $data['route_length'];
            }

            if (in_array("fuel_consumption", $data_items)) {
                $rows .= '<td dir="' . $direction . '">' . $data['fuel_consumption'] . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>';
                $total_fuel_consumption += $data['fuel_consumption'];
            }

            if (in_array("avg_fuel_consumption", $data_items)) {
                if ($_SESSION["unit_capacity"] == 'l') {
                    $rows .= '<td dir="' . $direction . '">' . $data['fuel_consumption_per_100km'] . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>';
                } else {
                    $rows .= '<td dir="' . $direction . '">' . $data['fuel_consumption_mpg'] . ' ' . get_language_translation($la['UNIT_MI'], $format) . '</td>';
                }
            }

            if (in_array("fuel_cost", $data_items)) {
                $rows .= '<td dir="' . $direction . '">' . $data['fuel_cost'] . ' ' . $_SESSION["currency"] . '</td>';
                $total_fuel_cost += $data['fuel_cost'];
            }

            if (in_array("engine_hours", $data_items)) {
                $rows .= '<td dir="' . $direction . '">' . getTimeDetails($data['engine_work_time'], true) . '</td>';
                $total_engine_hours += $data['engine_work_time'];
            }

            // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
            /*if (in_array("driver", $data_items)) {
                $params = $data['route'][0][6];
                $driver = getObjectDriver($user_id, $imei, $params);
                if ($driver['driver_name'] == '') {
                    $driver['driver_name'] = get_language_translation($la['NA'], $format);
                }

                $rows .= '<td dir="' . $direction . '">' . $driver['driver_name'] . '</td>';
            }*/

            if (in_array("trailer", $data_items)) {
                $params = $data['route'][0][6];
                $trailer = getObjectTrailer($user_id, $imei, $params);
                if (empty($trailer['trailer_name'])) {
                    $trailer['trailer_name'] = get_language_translation($la['NA'], $format);
                }

                $rows .= '<td dir="' . $direction . '">' . $trailer['trailer_name'] . '</td>';
            }

            //
            // @todo: move to external service, use cache engine
            $params = $data['route'][0][6];
            $driver = getObjectDriver($user_id, $imei, $params);
            $object_data_extended = getObjectsDataExtended($imei);
            if (in_array('vehicle_plate', $data_items)) {
                $value = !empty($object_data_extended['plate_number']) ? $object_data_extended['plate_number'] : $la['NA'];
                $rows .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
            }
            if (in_array('vehicle_transport_model', $data_items)) {
                $value = !empty($object_data_extended['model']) ? $object_data_extended['model'] : $la['NA'];
                $rows .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
            }
            if (in_array('vehicle_yom', $data_items)) {
                $value = !empty($object_data_extended['yom']) ? $object_data_extended['yom'] : $la['NA'];
                $rows .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
            }
            if (in_array('vehicle_pmv_code', $data_items)) {
                $value = !empty($object_data_extended['pmv_code']) ? $object_data_extended['pmv_code'] : $la['NA'];
                $rows .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
            }
            if (in_array('driver_name', $data_items)) {
                $value = !empty($driver['driver_name']) ? $driver['driver_name'] : $la['NA'];
                $rows .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
            }
            if (in_array('driver_id_number', $data_items)) {
                $value = !empty($driver['driver_id']) ? $driver['driver_id'] : $la['NA'];
                $rows .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
            }
            if (in_array('driver_department', $data_items)) {
                $value = !empty($driver['driver_address']) ? $driver['driver_address'] : $la['NA'];
                $rows .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
            }
            if (in_array('driver_phone', $data_items)) {
                $value = !empty($driver['driver_phone']) ? $driver['driver_phone'] : $la['NA'];
                $rows .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
            }
            if (in_array('driver_position', $data_items)) {
                $value = !empty($driver['driver_desc']) ? $driver['driver_desc'] : $la['NA'];
                $rows .= '<td dir="' . $direction . '">' . get_language_translation($value, $format) . '</td>';
            }
            //

            $rows .= '</tr>';
        }
    }

    if ($rows == '') {
        return false;
    } else {
        $result = '<table dir="' . $direction . '" class="report" width="100%"><tr align="center">';

        if (in_array("time", $data_items)) {
            $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TIME'], $format) . '</th>';
        }

        if (in_array("start", $data_items)) {
            $result .= '<th dir="' . $direction . '">' . get_language_translation($la['START'], $format) . '</th>';
        }

        if (in_array("end", $data_items)) {
            $result .= '<th dir="' . $direction . '">' . get_language_translation($la['END'], $format) . '</th>';
        }

        if (in_array("move_duration", $data_items)) {
            $result .= '<th dir="' . $direction . '">' . get_language_translation($la['MOVE_DURATION'], $format) . '</th>';
        }

        if (in_array("route_length", $data_items)) {
            $result .= '<th dir="' . $direction . '">' . get_language_translation($la['LENGTH'], $format) . '</th>';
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

        if (in_array("engine_hours", $data_items)) {
            $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ENGINE_HOURS'], $format) . '</th>';
        }

        // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
        /*if (in_array("driver", $data_items)) {
            $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DRIVER'], $format) . '</th>';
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

        $result .= $rows;

        if (in_array("total", $data_items)) {
            $result .= '<tr dir="' . $direction . '" align="center">';

            if (in_array("time", $data_items)) {
                $result .= '<td dir="' . $direction . '"></td>';
            }

            if (in_array("start", $data_items)) {
                $result .= '<td dir="' . $direction . '"></td>';
            }

            if (in_array("end", $data_items)) {
                $result .= '<td dir="' . $direction . '"></td>';
            }

            if (in_array("move_duration", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . getTimeDetails($total_drives_duration, false) . '</td>';
            }

            if (in_array("route_length", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $total_route_length . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';
            }

            if (in_array("fuel_consumption", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $total_fuel_consumption . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>';
            }

            if (in_array("avg_fuel_consumption", $data_items)) {
                if ($_SESSION["unit_capacity"] == 'l') {
                    $total_avg_fuel_consumption = 0;

                    if (($total_fuel_consumption > 0) && ($total_route_length > 0)) {
                        $total_avg_fuel_consumption = ($total_fuel_consumption / $total_route_length) * 100;
                        $total_avg_fuel_consumption = round($total_avg_fuel_consumption * 100) / 100;
                    }

                    $result .= '<td dir="' . $direction . '">' . $total_avg_fuel_consumption . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>';
                } else {
                    $total_avg_fuel_consumption = 0;

                    if (($total_fuel_consumption > 0) && ($total_route_length > 0)) {
                        $total_avg_fuel_consumption = ($total_route_length / $total_fuel_consumption);
                        $total_avg_fuel_consumption = round($total_avg_fuel_consumption * 100) / 100;
                    }

                    $result .= '<td dir="' . $direction . '">' . $total_avg_fuel_consumption . ' ' . get_language_translation($la['UNIT_MI'], $format) . '</td>';
                }
            }

            if (in_array("fuel_cost", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . $total_fuel_cost . ' ' . $_SESSION["currency"] . '</td>';
            }

            if (in_array("engine_hours", $data_items)) {
                $result .= '<td dir="' . $direction . '">' . getTimeDetails($total_engine_hours, true) . '</td>';
            }

            if (in_array("driver", $data_items)) {
                $result .= '<td></td>';
            }

            if (in_array("trailer", $data_items)) {
                $result .= '<td></td>';
            }

            $result .= '</tr>';
        }

        $result .= '</table>';
    }

    return $result;
}
