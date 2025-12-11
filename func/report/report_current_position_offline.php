<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_current_position_offline_generate($imeis, $dtf, $dtt, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $status, ?string $format = null)
{
    global $ms, $_SESSION, $gsValues, $la, $user_id;

    $direction = get_language_direction();

    $result = '';

    $result = '<table dir="' . $direction . '" class="report" width="100%" ><tr align="center">';

    $result .= '<th dir="' . $direction . '">' . get_language_translation($la['OBJECT'], $format) . '</th>';

    if (in_array("time", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['TIME'], $format) . '</th>';
    }

    if (in_array("position", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['POSITION'], $format) . '</th>';
    }

    if (in_array("speed", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['SPEED'], $format) . '</th>';
    }

    if (in_array("altitude", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ALTITUDE'], $format) . '</th>';
    }

    if (in_array("angle", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ANGLE'], $format) . '</th>';
    }

    if (in_array("status", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['STATUS'], $format) . '</th>';
    }

    if (in_array("odometer", $data_items)) {
        $result .= '<th dir="' . $direction . '">' . get_language_translation($la['ODOMETER'], $format) . '</th>';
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

    for ($i = 0; $i < count($imeis); ++$i) {
        $imei = $imeis[$i];

        $q = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "'";
        $r = mysqli_query($ms, $q);

        while ($row = mysqli_fetch_array($r)) {
            $dt_server = $row['dt_server'];
            $dt_tracker = $row['dt_tracker'];
            $lat = $row['lat'];
            $lng = $row['lng'];
            $altitude = $row['altitude'];
            $angle = $row['angle'];
            $speed = $row['speed'];

            if (($lat != 0) && ($lng != 0)) {
                $speed = convSpeedUnits($speed, 'km', $_SESSION["unit_distance"]);
                $altitude = convAltitudeUnits($altitude, 'km', $_SESSION["unit_distance"]);

                // status
                $status_type = false;
                $status_str = '';
                $dt_last_stop = strtotime($row['dt_last_stop']);
                $dt_last_idle = strtotime($row['dt_last_idle']);
                $dt_last_move = strtotime($row['dt_last_move']);

                if (($dt_last_stop > 0) || ($dt_last_move > 0)) {
                    // stopped and moving
                    if ($dt_last_stop >= $dt_last_move) {
                        $status_type = 'stopped';
                        $status_str = get_language_translation($la['STOPPED'], $format) . ' ' . getTimeDetails(strtotime(gmdate("Y-m-d H:i:s")) - $dt_last_stop, true);
                    } else {
                        $status_type = 'moving';
                        $status_str = get_language_translation($la['MOVING'], $format) . ' ' . getTimeDetails(strtotime(gmdate("Y-m-d H:i:s")) - $dt_last_move, true);
                    }

                    // idle
                    if (($dt_last_stop <= $dt_last_idle) && ($dt_last_move <= $dt_last_idle)) {
                        $status_type = 'idle';
                        $status_str = get_language_translation($la['ENGINE_IDLE'], $format) . ' ' . getTimeDetails(strtotime(gmdate("Y-m-d H:i:s")) - $dt_last_idle, true);
                    }
                }

                // offline status
                $dt_now = gmdate("Y-m-d H:i:s");
                $dt_difference = strtotime($dt_now) - strtotime($dt_server);
                if ($dt_difference > $gsValues['CONNECTION_TIMEOUT'] * 60) {
                    if (strtotime($dt_server) > 0) {
                        $status_type = 'offline';
                        $status_str = get_language_translation($la['OFFLINE'], $format) . ' ' . getTimeDetails(strtotime(gmdate("Y-m-d H:i:s")) - strtotime($dt_server), true);
                    }

                    $speed = 0;
                }

                // filter status
                if (($status != false) && ($status != $status_type)) {
                    continue;
                }

                $odometer = getObjectOdometer($imei);
                $odometer = floor(convDistanceUnits($odometer, 'km', $_SESSION["unit_distance"]));

                $result .= '<tr dir="' . $direction . '" align="center">';

                $result .= '<td dir="' . $direction . '">' . get_language_translation(getObjectName($imei), $format) . '</td>';

                if (in_array("time", $data_items)) {
                    $result .= '<td dir="' . $direction . '">' . get_language_translation(convUserTimezone($dt_tracker), $format) . '</td>';
                }

                if (in_array("position", $data_items)) {
                    $result .= '<td dir="' . $direction . '">' . get_language_translation(report_get_possition($lat, $lng, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses), $format, false) . '</td>';
                }

                if (in_array("speed", $data_items)) {
                    $result .= '<td dir="' . $direction . '">' . get_language_translation($speed, $format) . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>';
                }

                if (in_array("altitude", $data_items)) {
                    $result .= '<td dir="' . $direction . '">' . get_language_translation($altitude, $format) . ' ' . get_language_translation($la['UNIT_HEIGHT'], $format) . '</td>';
                }

                if (in_array("angle", $data_items)) {
                    $result .= '<td dir="' . $direction . '">' . get_language_translation($angle, $format) . '</td>';
                }

                if (in_array("status", $data_items)) {
                    $result .= '<td dir="' . $direction . '">' . get_language_translation($status_str, $format) . '</td>';
                }

                if (in_array("odometer", $data_items)) {
                    $result .= '<td dir="' . $direction . '">' . get_language_translation($odometer, $format) . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>';
                }

                if (in_array("engine_hours", $data_items)) {
                    $result .= '<td dir="' . $direction . '">' . get_language_translation(getObjectEngineHours($imei, true), $format) . '</td>';
                }

                // @todo: obsolete, remove in future versions on time of migration to the Tracking Engine module
                /*if (in_array("driver", $data_items)) {
                    $params = json_decode($row['params'], true);
                    $driver = getObjectDriver($user_id, $imei, $params);
                    if ($driver['driver_name'] == '') {
                        $driver['driver_name'] = get_language_translation($la['NA'], $format);
                    }

                    $result .= '<td dir="' . $direction . '">' . get_language_translation($driver['driver_name'], $format) . '</td>';
                }*/

                if (in_array("trailer", $data_items)) {
                    $params = json_decode($row['params'], true);
                    $trailer = getObjectTrailer($user_id, $imei, $params);
                    if (empty($trailer['trailer_name'])) {
                        $trailer['trailer_name'] = get_language_translation($la['NA'], $format);
                    }

                    $result .= '<td dir="' . $direction . '">' . get_language_translation($trailer['trailer_name'], $format) . '</td>';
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
            } else {
                $result .= '<tr dir="' . $direction . '" align="center">';
                $result .= '<td dir="' . $direction . '">' . get_language_translation(getObjectName($imei), $format) . '</td>';
                $result .= '<td dir="' . $direction . '" colspan="18">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td>';
                $result .= '</tr>';
            }
        }
    }

    $result .= '</table>';

    return $result;
}
