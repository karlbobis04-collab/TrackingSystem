<?php

set_time_limit(36000);
ini_set('memory_limit', '65536M');

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_over_speed_generate($imei, $dtf, $dtt, $speed_limit, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, ?string $format = null)
{
    global $la, $user_id;

    $direction = get_language_direction();

    $accuracy = getObjectAccuracy($imei);

    $route = getRouteRaw($imei, $accuracy, $dtf, $dtt);
    //$route = removeRouteFakeCoordinates($route, array());
    $overspeeds = getRouteOverspeeds($route, $speed_limit);

    if ((count($route) == 0) || (count($overspeeds) == 0)) {
        return false;
    }

    $result = '<table dir="' . $direction . '" class="report" width="100%"><tr align="center">';

    if (in_array("start", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['START'], $format) . '</th>';
    }

    if (in_array("end", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['END'], $format) . '</th>';
    }

    if (in_array("duration", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['DURATION'], $format) . '</th>';
    }

    if (in_array("top_speed", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TOP_SPEED'], $format) . '</th>';
    }

    if (in_array("avg_speed", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['AVG_SPEED'], $format) . '</th>';
    }

    if (in_array("overspeed_position", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['OVERSPEED_POSITION'], $format) . '</th>';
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

    for ($i = 0; $i < count($overspeeds); ++$i) {
        $result .= '<tr dir="' . $direction . '" align="center">';

        if (in_array("start", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $overspeeds[$i][0] . '</td>';
        }

        if (in_array("end", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $overspeeds[$i][1] . '</td>';
        }

        if (in_array("duration", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $overspeeds[$i][2] . '</td>';
        }

        if (in_array("top_speed", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $overspeeds[$i][3] . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>';
        }

        if (in_array("avg_speed", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $overspeeds[$i][4] . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>';
        }

        if (in_array("overspeed_position", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . report_get_possition($overspeeds[$i][5], $overspeeds[$i][6], $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses) . '</td>';
        }

        // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
        /*if (in_array("driver", $data_items)) {
            $params = $overspeeds[$i][7];
            $driver = getObjectDriver($user_id, $imei, $params);
            if ($driver['driver_name'] == '') {
                $driver['driver_name'] = get_language_translation($la['NA'], $format);
            }

            $result .= '<td dir="' . $direction . '">' . $driver['driver_name'] . '</td>';
        }*/

        if (in_array("trailer", $data_items)) {
            $params = $overspeeds[$i][7];
            $trailer = getObjectTrailer($user_id, $imei, $params);
            if (empty($trailer['trailer_name'])) {
                $trailer['trailer_name'] = get_language_translation($la['NA'], $format);
            }

            $result .= '<td dir="' . $direction . '">' . $trailer['trailer_name'] . '</td>';
        }

        //
        // @todo: move to external service, use cache engine
        $params = $overspeeds[$i][7];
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

    $result .= '</table>';

    return $result;
}
