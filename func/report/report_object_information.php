<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_object_information_generate($imeis, $data_items, ?string $format = null)
{
    global $ms, $_SESSION, $gsValues, $la, $user_id;

    $direction = get_language_direction();

    $groups = [];

    $q = "SELECT * FROM `gs_user_object_groups` WHERE `user_id`='" . $user_id . "' ORDER BY `group_id` ASC";
    $r = mysqli_query($ms, $q);

    while ($row = mysqli_fetch_array($r)) {
        $groups[$row['group_id']] = $row['group_name'];
    }

    $result = '<table dir="' . $direction . '" class="report" width="100%" ><tr align="center">';

    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['OBJECT'], $format) . '</th>';

    if (in_array("imei", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['IMEI'], $format) . '</th>';
    }

    if (in_array("group", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['GROUP'], $format) . '</th>';
    }

    if (in_array("transport_model", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TRANSPORT_MODEL'], $format) . '</th>';
    }

    if (in_array("vin", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['VIN'], $format) . '</th>';
    }

    if (in_array("plate_number", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['PLATE_NUMBER'], $format) . '</th>';
    }

    if (in_array("odometer", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ODOMETER'], $format) . '</th>';
    }

    if (in_array("engine_hours", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ENGINE_HOURS'], $format) . '</th>';
    }

    if (in_array("gps_device", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['GPS_DEVICE'], $format) . '</th>';
    }

    if (in_array("sim_card_number", $data_items)) {
        if ($gsValues['SIM_NUMBER'] == 'true') {
            $result .= '<th dir="' . $direction . '">' . get_language_translation($la['SIM_CARD_NUMBER'], $format) . '</th>';
        }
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

    for ($i = 0; $i < count($imeis); ++$i) {
        $imei = $imeis[$i];

        $q = "SELECT gs_objects.*, gs_user_objects.*
				FROM gs_objects
				INNER JOIN gs_user_objects ON gs_objects.imei = gs_user_objects.imei
				WHERE gs_user_objects.user_id='" . $user_id . "' AND gs_user_objects.imei='" . $imei . "'";
        $r = mysqli_query($ms, $q);
        $row = mysqli_fetch_array($r);

        $odometer = getObjectOdometer($imei);
        $odometer = floor(convDistanceUnits($odometer, 'km', $_SESSION["unit_distance"]));

        $result .= '<tr dir="' . $direction . '" align="center">';

        $result .= '<td dir="' . $direction . '">' . $row['name'] . '</td>';

        if (in_array("imei", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $row['imei'] . '</td>';
        }

        if (in_array("group", $data_items)) {
            $group_name = '';

            if (isset($groups[$row['group_id']])) {
                $group_name = $groups[$row['group_id']];
            }

            $result .= '<td dir="' . $direction . '">' . $group_name . '</td>';
        }

        if (in_array("transport_model", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $row['model'] . '</td>';
        }

        if (in_array("vin", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $row['vin'] . '</td>';
        }

        if (in_array("plate_number", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $row['plate_number'] . '</td>';
        }

        if (in_array("odometer", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $odometer . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';
        }

        if (in_array("engine_hours", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . getObjectEngineHours($imei, true) . '</td>';
        }

        if (in_array("gps_device", $data_items)) {
            $result .= '<td dir="' . $direction . '">' . $row['device'] . '</td>';
        }

        if (in_array("sim_card_number", $data_items)) {
            if ($gsValues['SIM_NUMBER'] == 'true') {
                $result .= '<td dir="' . $direction . '">' . $row['sim_number'] . '</td>';
            }
        }

        // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
        /*if (in_array("driver", $data_items)) {
            $params = json_decode($row['params'], true);
            $driver = getObjectDriver($user_id, $imei, $params);
            if ($driver['driver_name'] == '') {
                $driver['driver_name'] = get_language_translation($la['NA'], $format);
            }

            $result .= '<td dir="' . $direction . '">' . $driver['driver_name'] . '</td>';
        }*/

        if (in_array("trailer", $data_items)) {
            $params = json_decode($row['params'], true);
            $trailer = getObjectTrailer($user_id, $imei, $params);
            if (empty($trailer['trailer_name'])) {
                $trailer['trailer_name'] = get_language_translation($la['NA'], $format);
            }

            $result .= '<td dir="' . $direction . '">' . $trailer['trailer_name'] . '</td>';
        }

        //
        // @todo: move to external service, use cache engine
        $params = json_decode($row['params'], true);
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
