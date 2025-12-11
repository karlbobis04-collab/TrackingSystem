<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_drives_and_stops_ssem_generate($imei, $dtf, $dtt, $stop_duration, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, ?string $format = null)
{
    global $la, $user_id, $ms;

    $direction = get_language_direction();

    $result = '';

    $data = getRoute($user_id, $imei, $dtf, $dtt, $stop_duration, true);

    $q = "SELECT gs_user_object_groups.group_name
					FROM gs_user_objects
					LEFT JOIN gs_user_object_groups ON gs_user_objects.group_id = gs_user_object_groups.group_id
					WHERE gs_user_objects.imei = " . $imei;
    $r = mysqli_query($ms, $q);
    $row = mysqli_fetch_array($r);
    $groupName = $row['group_name'] ?? null;

    if (count($data['route']) < 2) {
        return false;
    }

    $result = '<table dir="' . $direction . '" class="report" width="100%"><tr align="center">';

    $result .= '<th dir="' . $direction . '" rowspan="2">' . get_language_translation($la['OBJECT'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '" rowspan="2">' . get_language_translation($la['GROUP'], $format) . '</th>';

    if (in_array("status", $data_items)) {
        $result .= '<th dir="' . $direction . '" rowspan="2">' . get_language_translation($la['STATUS'], $format) . '</th>';
    }

    if (in_array("start", $data_items)) {
        $result .= '<th dir="' . $direction . '" colspan="2">' . get_language_translation($la['START'], $format) . '</th>';
    }

    if (in_array("end", $data_items)) {
        $result .= '<th dir="' . $direction . '" colspan="2">' . get_language_translation($la['END'], $format) . '</th>';
    }

    if (in_array("duration", $data_items)) {
        $result .= '<th dir="' . $direction . '" rowspan="2">' . get_language_translation($la['DURATION'], $format) . '</th>';
    }

    $result .= '<th dir="' . $direction . '" colspan="3">' . get_language_translation($la['STOP_POSITION'], $format) . '</th>';

    // if (in_array("fuel_consumption", $data_items))
    // {
    // 	$result .= '<th rowspan="2">'.get_language_translation($la['FUEL_CONSUMPTION'], $format).'</th>';
    // }

    // if (in_array("avg_fuel_consumption", $data_items))
    // {
    // 	if ($_SESSION["unit_capacity"] == 'l')
    // 	{
    // 		$result .= '<th rowspan="2">'.get_language_translation($la['AVG_FUEL_CONSUMPTION_100_KM'], $format).'</th>';
    // 	}
    // 	else
    // 	{
    // 		$result .= '<th rowspan="2">'.get_language_translation($la['AVG_FUEL_CONSUMPTION_MPG'], $format).'</th>';
    // 	}
    // }

    // if (in_array("fuel_cost", $data_items))
    // {
    // 	$result .= '<th rowspan="2">'.get_language_translation($la['FUEL_COST'], $format).'</th>';
    // }

    if (in_array("engine_idle", $data_items)) {
        $result .= '<th dir="' . $direction . '" rowspan="2">' . get_language_translation($la['ENGINE_IDLE'], $format) . '</th>';
    }

    if (in_array("driver", $data_items)) {
        $result .= '<th dir="' . $direction . '" rowspan="2">' . get_language_translation($la['DRIVER'], $format) . '</th>';
    }

    if (in_array("trailer", $data_items)) {
        $result .= '<th dir="' . $direction . '" rowspan="2">' . get_language_translation($la['TRAILER'], $format) . '</th>';
    }

    $result .= '</tr>';

    $result .= '<tr dir="' . $direction . '" align="center">
                    <th dir="' . $direction . '">' . get_language_translation($la['DATE'], $format) . '</th>
                    <th dir="' . $direction . '">' . get_language_translation($la['TIME'], $format) . '</th>
                    <th dir="' . $direction . '">' . get_language_translation($la['DATE'], $format) . '</th>
                    <th dir="' . $direction . '">' . get_language_translation($la['TIME'], $format) . '</th>
                    <th dir="' . $direction . '">' . get_language_translation($la['LENGTH'], $format) . '</th>
                    <th dir="' . $direction . '">' . get_language_translation($la['TOP_SPEED'], $format) . '</th>
                    <th dir="' . $direction . '">' . get_language_translation($la['AVG_SPEED'], $format) . '</th>
                    </tr>';

    $dt_sort = [];
    for ($i = 0; $i < count($data['stops']); ++$i) {
        $dt_sort[] = $data['stops'][$i][6];
    }
    for ($i = 0; $i < count($data['drives']); ++$i) {
        $dt_sort[] = $data['drives'][$i][4];
    }
    sort($dt_sort);

    for ($i = 0; $i < count($dt_sort); ++$i) {
        for ($j = 0; $j < count($data['stops']); ++$j) {
            if ($data['stops'][$j][6] == $dt_sort[$i]) {
                $lat = sprintf("%01.6f", $data['stops'][$j][2]);
                $lng = sprintf("%01.6f", $data['stops'][$j][3]);

                $result .= '<tr dir="' . $direction . '" align="center">';
                $result .= '<td dir="' . $direction . '">' . getObjectName($imei) . '</td>';
                $result .= '<td dir="' . $direction . '">' . $groupName . '</td>';
                if (in_array("status", $data_items)) {
                    $result .= '<td dir="' . $direction . '">' . get_language_translation($la['STOPPED'], $format) . '</td>';
                }

                if (in_array("start", $data_items)) {
                    $pieces = explode(" ", $data['stops'][$j][6]);
                    $date = $pieces[0];
                    $time = $pieces[1];
                    $result .= '<td dir="' . $direction . '">' . $date . '</td>';
                    $result .= '<td dir="' . $direction . '">' . $time . '</td>';
                }

                if (in_array("end", $data_items)) {
                    $pieces = explode(" ", $data['stops'][$j][7]);
                    $date = $pieces[0];
                    $time = $pieces[1];
                    $result .= '<td dir="' . $direction . '">' . $date . '</td>';
                    $result .= '<td dir="' . $direction . '">' . $time . '</td>';
                }

                if (in_array("duration", $data_items)) {
                    $pieces = explode(" ", $data['stops'][$j][8]);
                    if (count($pieces) == 8) {
                        $days = $pieces[0];
                        $houres = $pieces[2];
                        $_houres = $days * 24;
                        $new_houres = $houres + $_houres;
                        $new_duration = get_language_translation($new_houres . ' ' . $la['UNIT_H'] . ' ' . $pieces[4] . ' ' . $pieces[5] . ' ' . $pieces[6] . ' ' . $pieces[7], $format);

                        if ($format == 'pdf') {
                            $result .= '<td dir="' . $direction . '">
                                            <span class="dayes">' . get_language_translation($data['stops'][$j][8], $format) . '</span><br>
                                        </td>';
                        } else {
                            $result .= '<td dir="' . $direction . '">
                                            <input type="checkbox" class="days_hours" id="d_h">
                                            <label for="d_h" style="margin-left:5px">Show Hours Only</label><br>
                                            <span class="dayes">' . get_language_translation($data['stops'][$j][8], $format) . '</span><br>
                                            <span class="hours" style="display:none">' . $new_duration . '<span>
                                        </td>';
                        }
                    } else {
                        $result .= '<td dir="' . $direction . '">' . get_language_translation($data['stops'][$j][8], $format) . '</td>';
                    }
                }

                $result .= '<td dir="' . $direction . '" colspan="3">' . report_get_possition($lat, $lng, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses) . '</td>';

                // if (in_array("fuel_consumption", $data_items))
                // {
                // 	$result .= '<td dir="' . $direction . '">' .$data['stops'][$j][9].' '.get_language_translation($la['UNIT_CAPACITY'], $format).'</td>';
                // }

                // if (in_array("avg_fuel_consumption", $data_items))
                // {
                // 	$result .= '<td></td>';
                // }

                // if (in_array("fuel_cost", $data_items))
                // {
                // 	$result .= '<td dir="' . $direction . '">' .$data['stops'][$j][10].' '.$_SESSION["currency"].'</td>';
                // }

                if (in_array("engine_idle", $data_items)) {
                    $result .= '<td dir="' . $direction . '">' . $data['stops'][$j][11] . '</td>';
                }

                if (in_array("driver", $data_items)) {
                    $params = $data['route'][$data['stops'][$j][0]][6];
                    $driver = getObjectDriver($user_id, $imei, $params);
                    if (empty($driver['driver_name'])) {
                        $driver['driver_name'] = get_language_translation($la['NA'], $format);
                    }

                    $result .= '<td dir="' . $direction . '">' . $driver['driver_name'] . '</td>';
                }

                if (in_array("trailer", $data_items)) {
                    $params = $data['route'][$data['stops'][$j][0]][6];
                    $trailer = getObjectTrailer($user_id, $imei, $params);
                    if (empty($trailer['trailer_name'])) {
                        $trailer['trailer_name'] = get_language_translation($la['NA'], $format);
                    }

                    $result .= '<td dir="' . $direction . '">' . $trailer['trailer_name'] . '</td>';
                }

                $result .= '</tr>';
            }
        }
        for ($j = 0; $j < count($data['drives']); ++$j) {
            if ($data['drives'][$j][4] == $dt_sort[$i]) {
                $result .= '<tr dir="' . $direction . '" align="center">';

                $result .= '<td dir="' . $direction . '">' . getObjectName($imei) . '</td>';
                $result .= '<td dir="' . $direction . '">' . $groupName . '</td>';
                if (in_array("status", $data_items)) {
                    $result .= '<td dir="' . $direction . '">' . get_language_translation($la['MOVING'], $format) . '</td>';
                }

                if (in_array("start", $data_items)) {
                    $pieces = explode(" ", $data['drives'][$j][4]);
                    $date = $pieces[0];
                    $time = $pieces[1];
                    $result .= '<td dir="' . $direction . '">' . $date . '</td>';
                    $result .= '<td dir="' . $direction . '">' . $time . '</td>';
                }

                if (in_array("end", $data_items)) {
                    $pieces = explode(" ", $data['drives'][$j][5]);
                    $date = $pieces[0];
                    $time = $pieces[1];
                    $result .= '<td dir="' . $direction . '">' . $date . '</td>';
                    $result .= '<td dir="' . $direction . '">' . $time . '</td>';
                }

                if (in_array("duration", $data_items)) {
                    $result .= '<td dir="' . $direction . '">' . $data['drives'][$j][6] . '</td>';
                }

                $result .= '<td dir="' . $direction . '">' . $data['drives'][$j][7] . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>
                                <td>' . $data['drives'][$j][8] . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>
                                <td>' . $data['drives'][$j][9] . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>';

                // if (in_array("fuel_consumption", $data_items))
                // {
                // 	$result .= '<td dir="' . $direction . '">' .$data['drives'][$j][10].' '.get_language_translation($la['UNIT_CAPACITY'], $format).'</td>';
                // }

                // if (in_array("avg_fuel_consumption", $data_items))
                // {
                // 	if ($_SESSION["unit_capacity"] == 'l')
                // 	{
                // 		$result .= '<td dir="' . $direction . '">' .$data['drives'][$j][13].' '.get_language_translation($la['UNIT_CAPACITY'], $format).'</td>';
                // 	}
                // 	else
                // 	{
                // 		$result .= '<td dir="' . $direction . '">' .$data['drives'][$j][14].' '.get_language_translation($la['UNIT_MI'], $format).'</td>';
                // 	}
                // }

                // if (in_array("fuel_cost", $data_items))
                // {
                // 	$result .= '<td dir="' . $direction . '">' .$data['drives'][$j][11].' '.$_SESSION["currency"].'</td>';
                // }

                if (in_array("engine_idle", $data_items)) {
                    $result .= '<td></td>';
                }

                if (in_array("driver", $data_items)) {
                    $params = $data['route'][$data['drives'][$j][1]][6];
                    $driver = getObjectDriver($user_id, $imei, $params);
                    if (empty($driver['driver_name'])) {
                        $driver['driver_name'] = get_language_translation($la['NA'], $format);
                    }

                    $result .= '<td dir="' . $direction . '">' . $driver['driver_name'] . '</td>';
                }

                if (in_array("trailer", $data_items)) {
                    $params = $data['route'][$data['drives'][$j][1]][6];
                    $trailer = getObjectTrailer($user_id, $imei, $params);
                    if (empty($trailer['trailer_name'])) {
                        $trailer['trailer_name'] = get_language_translation($la['NA'], $format);
                    }

                    $result .= '<td dir="' . $direction . '">' . $trailer['trailer_name'] . '</td>';
                }

                $result .= '</tr>';
            }
        }
    }
    $result .= '</table><br/>';
    $result .= '<script>
                    $(".days_hours").click(function(){
                            if($(this).is(":checked"))
                            {
                                console.log("Checkbox is checked.");
                                $( ".dayes" ).hide();  // checked
                                $( ".hours" ).show();
                            }
                            else
                            {
                                console.log("Checkbox is unchecked.");
                                $( ".hours" ).hide();  // unchecked
                                $( ".dayes" ).show();
                            }
                        });
                            </script>';
    $result .= '<table>';

    if (in_array("move_duration", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
                            <td dir="' . $direction . '"><strong>' . get_language_translation($la['MOVE_DURATION'], $format) . ':</strong></td>
                            <td dir="' . $direction . '">' . $data['drives_duration'] . '</td>
                        </tr>';
    }

    if (in_array("stop_duration", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
                            <td dir="' . $direction . '"><strong>' . get_language_translation($la['STOP_DURATION'], $format) . ':</strong></td>
                            <td dir="' . $direction . '">' . $data['stops_duration'] . '</td>
                        </tr>';
    }

    if (in_array("route_length", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
                            <td dir="' . $direction . '"><strong>' . get_language_translation($la['ROUTE_LENGTH'], $format) . ':</strong></td>
                            <td dir="' . $direction . '">' . $data['route_length'] . ' ' . get_language_translation($la['UNIT_DISTANCE'], $format) . '</td>
                        </tr>';
    }

    if (in_array("top_speed", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
                            <td dir="' . $direction . '"><strong>' . get_language_translation($la['TOP_SPEED'], $format) . ':</strong></td>
                            <td dir="' . $direction . '">' . $data['top_speed'] . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>
                        </tr>';
    }

    if (in_array("avg_speed", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
                            <td dir="' . $direction . '"><strong>' . get_language_translation($la['AVG_SPEED'], $format) . ':</strong></td>
                            <td dir="' . $direction . '">' . $data['avg_speed'] . ' ' . get_language_translation($la['UNIT_SPEED'], $format) . '</td>
                        </tr>';
    }

    if (in_array("fuel_consumption", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
                            <td dir="' . $direction . '"><strong>' . get_language_translation($la['FUEL_CONSUMPTION'], $format) . ':</strong></td>
                            <td dir="' . $direction . '">' . $data['fuel_consumption'] . ' ' . get_language_translation($la['UNIT_CAPACITY'], $format) . '</td>
                        </tr>';
    }

    if (in_array("avg_fuel_consumption", $data_items)) {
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
    }

    if (in_array("fuel_cost", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
                            <td dir="' . $direction . '"><strong>' . get_language_translation($la['FUEL_COST'], $format) . ':</strong></td>
                            <td dir="' . $direction . '">' . $data['fuel_cost'] . ' ' . $_SESSION["currency"] . '</td>
                        </tr>';
    }

    if (in_array("engine_work", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
                            <td dir="' . $direction . '"><strong>' . get_language_translation($la['ENGINE_WORK'], $format) . ':</strong></td>
                            <td dir="' . $direction . '">' . $data['engine_work'] . '</td>
                        </tr>';
    }

    if (in_array("engine_idle", $data_items)) {
        $result .= '<tr dir="' . $direction . '">
                            <td dir="' . $direction . '"><strong>' . get_language_translation($la['ENGINE_IDLE'], $format) . ':</strong></td>
                            <td dir="' . $direction . '">' . $data['engine_idle'] . '</td>
                        </tr>';
    }

    $result .= '</table>';

    return $result;
}
