<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_travel_sheet_day_night_generate($imei, $dtf, $dtt, $stop_duration, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $other, ?string $format = null) //TRAVEL_SHEET_DAY_NIGHT
{
    global $la, $user_id;

    $direction = get_language_direction();

    $result = '';
    $data = getRoute($user_id, $imei, $dtf, $dtt, $stop_duration, true);

    if (count($data['drives']) < 1) {
        return false;
    }

    // get odo sensor
    $odo_sensor = getSensorFromType($imei, 'odo');

    $result = '<table dir="' . $direction . '" class="report" width="100%"><tr align="center">';

    if (in_array("time_a", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TIME_A'], $format) . '</th>';
    }

    if (in_array("position_a", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['POSITION_A'], $format) . '</th>';
    }

    if (in_array("odometer_a", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ODOMETER_A'], $format) . '</th>';
    }

    if (in_array("time_b", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TIME_B'], $format) . '</th>';
    }

    if (in_array("position_b", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['POSITION_B'], $format) . '</th>';
    }

    if (in_array("odometer_b", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ODOMETER_B'], $format) . '</th>';
    }

    if (in_array("duration", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DURATION'], $format) . '</th>';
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

    // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
    /*if (in_array("driver", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DRIVER'], $format) . '</th>';
    }*/

    // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
    /*if (in_array("address", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DEPARTMENT'], $format) . '</th>';
    }*/

    // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
    /*if (in_array("phone", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['PHONE'], $format) . '</th>';
    }*/

    // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
    /*if (in_array("description", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ROLE'], $format) . '</th>';
    }*/

    // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
    /*if (in_array("model", $data_items)) {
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

    $total_day_duration = 0;
    $total_day_route_length = 0;
    $total_day_fuel_consumption = 0;
    $total_day_avg_fuel_consumption = 0;
    $total_day_fuel_cost = 0;

    $total_night_duration = 0;
    $total_night_route_length = 0;
    $total_night_fuel_consumption = 0;
    $total_night_avg_fuel_consumption = 0;
    $total_night_fuel_cost = 0;

    for ($j = 0; $j < count($data['drives']); ++$j) {
        $route_id_a = $data['drives'][$j][0];
        $route_id_b = $data['drives'][$j][2];

        $lat1 = sprintf("%01.6f", $data['route'][$route_id_a][1]);
        $lng1 = sprintf("%01.6f", $data['route'][$route_id_a][2]);
        $lat2 = sprintf("%01.6f", $data['route'][$route_id_b][1]);
        $lng2 = sprintf("%01.6f", $data['route'][$route_id_b][2]);

        $time_a = $data['drives'][$j][4];
        $time_b = $data['drives'][$j][5];

        $params_a = $data['route'][$route_id_a][6];
        $params_b = $data['route'][$route_id_b][6];

        // day night
        $is_night = false;
        $dt_check = intval(date("Hi", strtotime($time_a)));
        $from = intval($other["dn_starts_hour"] . $other["dn_starts_minute"]);
        $to = intval($other["dn_ends_hour"] . $other["dn_ends_minute"]);

        if ($from > $to) {
            if (($from <= $dt_check) && (2400 >= $dt_check)) {
                $is_night = true;
            }

            if (($to >= $dt_check) && (0000 <= $dt_check)) {
                $is_night = true;
            }
        } else {
            if (($from <= $dt_check) && ($to >= $dt_check)) {
                $is_night = true;
            }
        }

        // this prevents double geocoder calling
        if (!isset($position_a)) {
            $position_a = report_get_possition($lat1, $lng1, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses);
        } else {
            $position_a = $position_b;
        }

        $position_b = report_get_possition($lat2, $lng2, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses);

        if ($odo_sensor) {
            if ($odo_sensor[0]['result_type'] == 'abs') {
                $odometer_a = getSensorValue($params_a, $odo_sensor[0]);
                $odometer_a = convDistanceUnits($odometer_a['value'], 'km', $_SESSION["unit_distance"]);
                $odometer_a = round($odometer_a * 100) / 100;
                $odometer_a = $odometer_a . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format);
            } else {
                $odometer_a = get_language_translation($la['NA'], $format);
            }
        } else {
            $odometer_a = get_language_translation($la['NA'], $format);
        }

        if ($odo_sensor) {
            if ($odo_sensor[0]['result_type'] == 'abs') {
                $odometer_b = getSensorValue($params_b, $odo_sensor[0]);
                $odometer_b = convDistanceUnits($odometer_b['value'], 'km', $_SESSION["unit_distance"]);
                $odometer_b = round($odometer_b * 100) / 100;
                $odometer_b = $odometer_b . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format);
            } else {
                $odometer_b = get_language_translation($la['NA'], $format);
            }
        } else {
            $odometer_b = get_language_translation($la['NA'], $format);
        }

        $duration = $data['drives'][$j][6];

        if ($is_night) {
            $diff = strtotime($time_b) - strtotime($time_a);
            $total_night_duration += $diff;
        } else {
            $diff = strtotime($time_b) - strtotime($time_a);
            $total_day_duration += $diff;
        }

        $route_length = $data['drives'][$j][7];

        if ($is_night) {
            $total_night_route_length += $route_length;
        } else {
            $total_day_route_length += $route_length;
        }

        $fuel_consumption = $data['drives'][$j][10];

        if (isset($data['stops'][$j])) {
            $fuel_consumption += $data['stops'][$j][9];
        }

        $fuel_consumption = round($fuel_consumption * 100) / 100;

        if ($is_night) {
            $total_night_fuel_consumption += $fuel_consumption;
        } else {
            $total_day_fuel_consumption += $fuel_consumption;
        }

        if ($_SESSION["unit_capacity"] == 'l') {
            $avg_fuel_consumption = $data['drives'][$j][13];
        } else {
            $avg_fuel_consumption = $data['drives'][$j][14];
        }

        $fuel_cost = $data['drives'][$j][11];

        if (isset($data['stops'][$j])) {
            $fuel_cost += $data['stops'][$j][10];
        }

        $fuel_cost = round($fuel_cost * 100) / 100;

        if ($is_night) {
            $total_night_fuel_cost += $fuel_cost;
        } else {
            $total_day_fuel_cost += $fuel_cost;
        }

        if ($is_night) {
            $result .= '<tr dir="' . $direction . '" align="center" class="night">';
        } else {
            $result .= '<tr dir="' . $direction . '" align="center">';
        }

        if (in_array("time_a", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $time_a . '</td>';
        }

        if (in_array("position_a", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $position_a . '</td>';
        }

        if (in_array("odometer_a", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $odometer_a . '</td>';
        }

        if (in_array("time_b", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $time_b . '</td>';
        }

        if (in_array("position_b", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $position_b . '</td>';
        }

        if (in_array("odometer_b", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $odometer_b . '</td>';
        }

        if (in_array("duration", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $duration . '</td>';
        }

        if (in_array("route_length", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $route_length . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';
        }

        if (in_array("fuel_consumption", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $fuel_consumption . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>';
        }

        if (in_array("avg_fuel_consumption", $data_items)) {
            if ($_SESSION["unit_capacity"] == 'l') {
                $result .= '<td dir="' . $direction . '">' . $avg_fuel_consumption . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>';
            } else {
                $result .= '<td dir="' . $direction . '">' . $avg_fuel_consumption . ' ' . get_language_translation($la['UNIT_MI'], $format) . '</td>';
            }
        }

        if (in_array("fuel_cost", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $fuel_cost . ' ' . $_SESSION["currency"] . '</td>';
        }

        $params = $data['route'][count($data['route']) - 1][6];
        $driver = getObjectDriver($user_id, $imei, $params);

        // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
        /*if (in_array("driver", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $driver['driver_name'] . '</td>';
        }*/

        // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
        /*if (in_array("address", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $driver['driver_address'] . '</td>';
        }*/

        // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
        /*if (in_array("phone", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $driver['driver_phone'] . '</td>';
        }*/

        // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
        /*if (in_array("description", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $driver['driver_desc'] . '</td>';
        }*/

        // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
        /*if (in_array("model", $data_items)) {
            $model = getObjectField($imei, 'model');
            $result .= '<td dir="' . $direction . '">' . $model . '</td>';
        }*/

        if (in_array("trailer", $data_items)) {
            $params = $data['route'][$data['drives'][$j][1]][6];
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

    if (($total_night_fuel_consumption > 0) && ($total_night_route_length > 0)) {
        $total_night_avg_fuel_consumption = ($total_night_fuel_consumption / $total_night_route_length) * 100;
        $total_night_avg_fuel_consumption = round($total_night_avg_fuel_consumption * 100) / 100;
    }

    if (($total_day_fuel_consumption > 0) && ($total_day_route_length > 0)) {
        $total_day_avg_fuel_consumption = ($total_day_fuel_consumption / $total_day_route_length) * 100;
        $total_day_avg_fuel_consumption = round($total_day_avg_fuel_consumption * 100) / 100;
    }

    if (in_array("total", $data_items)) {
        $result .= '<tr dir="' . $direction . '" align="center">';

        if (in_array("time_a", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("position_a", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("odometer_a", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("time_b", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("position_b", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("odometer_b", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("duration", $data_items)) {
            $total_day_duration = getTimeDetails($total_day_duration, true);
            $result .= '<td dir="' . $direction . '">' . $total_day_duration . '</td>';
        }

        if (in_array("route_length", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $total_day_route_length . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';
        }

        if (in_array("fuel_consumption", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $total_day_fuel_consumption . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>';
        }

        if (in_array("avg_fuel_consumption", $data_items)) {
            if ($_SESSION["unit_capacity"] == 'l') {
                $result .= '<td dir="' . $direction . '">' . $total_day_avg_fuel_consumption . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>';
            } else {
                $result .= '<td dir="' . $direction . '">' . $total_day_avg_fuel_consumption . ' ' . get_language_translation($la['UNIT_MI'], $format) . '</td>';
            }
        }

        if (in_array("fuel_cost", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $total_day_fuel_cost . ' ' . $_SESSION["currency"] . '</td>';
        }

        if (in_array("driver", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("trailer", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        $result .= '</tr>';
    }

    if (in_array("total", $data_items)) {
        $result .= '<tr dir="' . $direction . '" align="center">';

        if (in_array("time_a", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("position_a", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("odometer_a", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("time_b", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("position_b", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("odometer_b", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("duration", $data_items)) {
            $total_night_duration = getTimeDetails($total_night_duration, true);
            $result .= '<td dir="' . $direction . '" class="night">' . $total_night_duration . '</td>';
        }

        if (in_array("route_length", $data_items)) {
            $result .= '<td dir="' . $direction . '" class="night">' . $total_night_route_length . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';
        }

        if (in_array("fuel_consumption", $data_items)) {
            $result .= '<td dir="' . $direction . '" class="night">' . $total_night_fuel_consumption . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>';
        }

        if (in_array("avg_fuel_consumption", $data_items)) {
            if ($_SESSION["unit_capacity"] == 'l') {
                $result .= '<td dir="' . $direction . '" class="night">' . $total_night_avg_fuel_consumption . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>';
            } else {
                $result .= '<td dir="' . $direction . '" class="night">' . $total_night_avg_fuel_consumption . ' ' . get_language_translation($la['UNIT_MI'], $format) . '</td>';
            }
        }

        if (in_array("fuel_cost", $data_items)) {
            $result .= '<td dir="' . $direction . '" class="night">' . $total_night_fuel_cost . ' ' . $_SESSION["currency"] . '</td>';
        }

        if (in_array("driver", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("trailer", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        $result .= '</tr>';
    }

    if (in_array("total", $data_items)) {
        $result .= '<tr dir="' . $direction . '" align="center">';

        if (in_array("time_a", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("position_a", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("odometer_a", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("time_b", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("position_b", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("odometer_b", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("duration", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $data['drives_duration'] . '</td>';
        }

        if (in_array("route_length", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $data['route_length'] . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';
        }

        if (in_array("fuel_consumption", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $data['fuel_consumption'] . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>';
        }

        if (in_array("avg_fuel_consumption", $data_items)) {
            if ($_SESSION["unit_capacity"] == 'l') {
                $result .= '<td dir="' . $direction . '">' . $data['fuel_consumption_per_100km'] . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>';
            } else {
                $result .= '<td dir="' . $direction . '">' . $data['fuel_consumption_mpg'] . ' ' . get_language_translation($la['UNIT_MI'], $format) . '</td>';
            }
        }

        if (in_array("fuel_cost", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $data['fuel_cost'] . ' ' . $_SESSION["currency"] . '</td>';
        }

        if (in_array("driver", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        if (in_array("trailer", $data_items)) {
            $result .= '<td dir="' . $direction . '"></td>';
        }

        $result .= '</tr>';
    }

    $result .= '</table>';

    return $result;
}
