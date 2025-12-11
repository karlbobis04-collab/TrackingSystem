<?php

require_once __DIR__ . '/report.php';
require_once __DIR__ . '/../fn_common.php';
require_once __DIR__ . '/../language/language_direction.php';
require_once __DIR__ . '/../language/language_translation.php';

function report_time_sheet_generate($imei, $dtf, $dtt, $speed_limit, $stop_duration, $data_items, $regular_time, ?string $format = null)
{
    global $la, $user_id, $gsValues, $ms;

    $direction = get_language_direction();

    require_once __DIR__ . '/../../tools/geolocation.php';

    $options = [
        'service' => $gsValues['GEOCODER_SERVICE'],
        'auth_key' => $gsValues['GEOCODER_PICKPOINT_KEY'],
        'auth_email' => $gsValues['EMAIL'],
    ];

    set_time_limit(36000);
    ini_set('memory_limit', '65536M');

    $q = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "'";
    $r = mysqli_query($ms, $q);
    $object = mysqli_fetch_array($r);

    $result = '';
    $data = getRoute($user_id, $imei, $dtf, $dtt, $stop_duration, true);

    if (count($data['route']) == 0) {
        return false;
    }

    if ($speed_limit > 0) {
        $overspeeds = getRouteOverspeeds($data['route'], $speed_limit);
        $overspeeds_count = count($overspeeds);
    } else {
        $overspeeds_count = 0;
    }

    $odometer = getObjectOdometer($imei);
    $odometer = floor(convDistanceUnits($odometer, 'km', $_SESSION["unit_distance"]));

    $result .= '<table dir="' . $direction . '" style="width: 100%; text-align: center; border-collapse: collapse;">';
    $result .= '<thead dir="' . $direction . '">';
    $result .= '<tr dir="' . $direction . '" style="background-color: #fafafa;">';
    $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['REPORT_TIME_SHEET_VEHICLE_NAME'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['REPORT_TIME_SHEET_REPORT_DATE'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['REPORT_TIME_SHEET_IGNITION_START_DATE'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['REPORT_TIME_SHEET_ON_TIME'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['REPORT_TIME_SHEET_ON_LOCATION'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['REPORT_TIME_SHEET_ON_KMS'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['REPORT_TIME_SHEET_IGNITION_OFF_DATE'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['REPORT_TIME_SHEET_OFF_TIME'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['REPORT_TIME_SHEET_OFF_LOCATION'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['REPORT_TIME_SHEET_OFF_KMS'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['REPORT_TIME_SHEET_TOTAL_KMS'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['REPORT_TIME_SHEET_REGULAR_HOURS'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['REPORT_TIME_SHEET_RUNNING_HOURS'], $format) . '</th>';
    $result .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['REPORT_TIME_SHEET_EXCESS_IGNITION_HOURS'], $format) . '</th>';
    $result .= '</tr>';
    $result .= '</thead>';

    $dateStart = new DateTime($dtf);
    $dateFinish = new DateTime($dtt);

    $dateStart->modify('-2 day');
    $dateFinish->modify('+2 day');

    $interval = new DateInterval('P1D');
    $dateRange = new DatePeriod($dateStart, $interval, $dateFinish);
    $currentDate = new DateTime();

    $totalKms = 0;
    $totalRegularSeconds = 0;
    $totalRunningSeconds = 0;
    $totalExcessIgnitionSeconds = 0;

    $result .= '<tbody>';
    foreach ($dateRange as $date) {
        $dtfDateTime = new DateTime($dtf);
        $dttDateTime = new DateTime($dtt);

        if ($date < $dtfDateTime || $date > $dttDateTime) {
            continue;
        }

        $startOfDay = clone $date;
        $endOfDay = clone $date;
        $startOfDay->setTime(0, 0, 0);
        $endOfDay->setTime(23, 59, 59);

        if ($date->format('Y-m-d') === $dtfDateTime->format('Y-m-d')) {
            $startOfDay = clone $dtfDateTime;
        }

        if ($date->format('Y-m-d') === $dttDateTime->format('Y-m-d')) {
            $endOfDay = clone $dttDateTime;
        }

        $dayStartTime = $startOfDay->format('Y-m-d H:i:s');
        $dayEndTime = $endOfDay->format('Y-m-d H:i:s');

        $engineWorkTimes = report_time_sheet_calculate_engine_work_time_by_days($data['route'], $dayStartTime, $dayEndTime);

        $firstPoint = null;
        $firstPointLocation = null;
        $firstPointLocationLink = null;
        $finishPoint = null;
        $finishPointLocation = null;
        $finishPointLocationLink = null;

        $options['service'] = 'pickpoint';
        $options['auth_key'] = 'uyRPVwErmtmYDJ7E7TUH';

        foreach ($engineWorkTimes as $engineWorkTimeDate => $engineWorkTimeData) {
            $firstPoint = !empty($engineWorkTimeData['first_location']) ? $engineWorkTimeData['first_location'] : null;
            $finishPoint = !empty($engineWorkTimeData['last_location']) ? $engineWorkTimeData['last_location'] : null;

            if ($firstPoint) {
                $firstPointLocation = geolocation_get_address_by_coordinates((float)$firstPoint['lat'], (float)$firstPoint['lng'], $options);
            } else {
                $firstPointLocation = null;
            }
            if ($firstPointLocation) {
                $firstPointLocationLink = sprintf('<a dir="' . $direction . '" href="https://maps.google.com?q=%s,%s" target="_blank">%s</a>', $firstPoint['lat'], $firstPoint['lng'], $firstPointLocation);
            } else {
                if (isset($firstPoint['lat']) && isset($firstPoint['lng'])) {
                    $firstPointLocationLink = sprintf('<a dir="' . $direction . '" href="https://maps.google.com?q=%s,%s" target="_blank">%s,%s</a>', $firstPoint['lat'], $firstPoint['lng'], sprintf("%.4f", $firstPoint['lat']), sprintf("%.4f", $firstPoint['lng']));
                } else {
                    $firstPointLocationLink = 'n/a';
                }
            }

            if ($finishPoint) {
                $finishPointLocation = geolocation_get_address_by_coordinates((float)$finishPoint['lat'], (float)$finishPoint['lng'], $options);
            } else {
                $finishPointLocation = null;
            }
            if ($finishPointLocation) {
                $finishPointLocationLink = sprintf('<a dir="' . $direction . '" href="https://maps.google.com?q=%s,%s" target="_blank">%s</a>', $finishPoint['lat'], $finishPoint['lng'], $finishPointLocation);
            } else {
                if (isset($firstPoint['lat']) && isset($firstPoint['lng'])) {
                    $finishPointLocationLink = sprintf('<a dir="' . $direction . '" href="https://maps.google.com?q=%s,%s" target="_blank">%s,%s</a>', $finishPoint['lat'], $finishPoint['lng'], sprintf("%.4f", $finishPoint['lat']), sprintf("%.4f", $finishPoint['lng']));
                } else {
                    $finishPointLocationLink = 'n/a';
                }
            }

            $subTotalKm = !empty($engineWorkTimeData['route_length']) ? $engineWorkTimeData['route_length'] : 0;

            $regularSeconds = $regular_time ? $regular_time * 3600 : 0;
            $regularHours = floor($regularSeconds / 3600);
            $regularMinutes = floor(($regularSeconds % 3600) / 60);
            $regularSecs = $regularSeconds % 60;
            $regularHoursFormatted = sprintf("%02d:%02d:%02d", $regularHours, $regularMinutes, $regularSecs);

            $runningSeconds = !empty($engineWorkTimeData['total_seconds']) ? $engineWorkTimeData['total_seconds'] : 0;
            $runningHours = floor($runningSeconds / 3600);
            $runningMinutes = floor(($runningSeconds % 3600) / 60);
            $runningSecs = $runningSeconds % 60;
            $runningHoursFormatted = sprintf("%02d:%02d:%02d", $runningHours, $runningMinutes, $runningSecs);

            if ($runningSeconds > $regularSeconds) {
                $excessIgnitionSeconds = $runningSeconds - $regularSeconds;
                $excessIgnitionHours = floor($excessIgnitionSeconds / 3600);
                $excessIgnitionMinutes = floor(($excessIgnitionSeconds % 3600) / 60);
                $excessIgnitionSecs = $excessIgnitionSeconds % 60;
                $excessIgnitionHoursFormatted = sprintf("%02d:%02d:%02d", $excessIgnitionHours, $excessIgnitionMinutes, $excessIgnitionSecs);
            } else {
                $excessIgnitionSeconds = 0;
                $excessIgnitionHoursFormatted = sprintf("%02d:%02d:%02d", 0, 0, 0);
            }

            $totalKms += $subTotalKm;
            $totalRegularSeconds += (!empty($engineWorkTimeData['first_start']) ? $regularSeconds : 0);
            $totalRunningSeconds += $runningSeconds;
            $totalExcessIgnitionSeconds += $excessIgnitionSeconds;

            $result .= '<tr dir="' . $direction . '">';
            $result .= '<td dir="' . $direction . '">' . $object['name'] . '</td>'; // Vehicle Name
            $result .= '<td dir="' . $direction . '">' . $currentDate->format('M d, Y') . '</td>'; // Report Date
            $result .= '<td dir="' . $direction . '">' . (!empty($engineWorkTimeData['first_start']) ? (new DateTime($engineWorkTimeData['first_start']))->format('M d, Y') : (new DateTime($engineWorkTimeDate))->format('M d, Y')) . '</td>'; // Ignition Start Date
            $result .= '<td dir="' . $direction . '">' . (!empty($engineWorkTimeData['first_start']) ? (new DateTime($engineWorkTimeData['first_start']))->format('H:i:s') : 'n/a') . '</td>'; // On Time / Min time
            $result .= '<td dir="' . $direction . '">' . $firstPointLocationLink . '</td>'; // On Location / https://google.com - link to first route point
            $result .= '<td dir="' . $direction . '">' . (!empty($engineWorkTimeData['first_start']) ? number_format((float)(0 ?? 0), 2, '.', '') : 'n/a') . '</td>'; // On KMs
            $result .= '<td dir="' . $direction . '">' . (!empty($engineWorkTimeData['last_end']) ? (new DateTime($engineWorkTimeData['last_end']))->format('M d, Y') : 'n/a') . '</td>'; // Ignition Off Date
            $result .= '<td dir="' . $direction . '">' . (!empty($engineWorkTimeData['last_end']) ? (new DateTime($engineWorkTimeData['last_end']))->format('H:i:s') : 'n/a') . '</td>'; // Off Time / Max time
            $result .= '<td dir="' . $direction . '">' . $finishPointLocationLink . '</td>'; // Off Location / https://google.com - link to last route point
            $result .= '<td dir="' . $direction . '">' . ($subTotalKm ? number_format((float)($subTotalKm ?? 0), 2, '.', 'n/a') : 'n/a') . '</td>'; // Off KMs
            $result .= '<td dir="' . $direction . '">' . ($subTotalKm ? number_format((float)($subTotalKm ?? 0), 2, '.', 'n/a') : 'n/a') . '</td>'; // Total KMs
            $result .= '<td dir="' . $direction . '">' . (!empty($engineWorkTimeData['first_start']) ? $regularHoursFormatted : 'n/a') . '</td>'; // Regular Hours / Regular Hours
            $result .= '<td dir="' . $direction . '">' . (!empty($engineWorkTimeData['first_start']) ? $runningHoursFormatted : 'n/a') . '</td>'; // Running Hours / Running Hours
            $result .= '<td dir="' . $direction . '">' . (!empty($engineWorkTimeData['first_start']) ? $excessIgnitionHoursFormatted : 'n/a') . '</td>'; // Excess Ignition Hours / Excess Ignition Hours
            $result .= '</tr>';
        }
    }
    $result .= '</tbody>';
    $result .= '<tfoot>';
    $result .= '<tr>';
    $result .= '<td></td>';
    $result .= '<td></td>';
    $result .= '<td></td>';
    $result .= '<td></td>';
    $result .= '<td></td>';
    $result .= '<td></td>';
    $result .= '<td></td>';
    $result .= '<td></td>';
    $result .= '<td></td>';
    $result .= '<td></td>';
    $result .= '<td dir="' . $direction . '">' . number_format((float)($totalKms ?? 0), 2, '.', '') . '</td>';
    $result .= '<td dir="' . $direction . '">' . report_time_sheet_format_seconds_to_time($totalRegularSeconds) . '</td>';
    $result .= '<td dir="' . $direction . '">' . report_time_sheet_format_seconds_to_time($totalRunningSeconds) . '</td>';
    $result .= '<td dir="' . $direction . '">' . report_time_sheet_format_seconds_to_time($totalExcessIgnitionSeconds) . '</td>';
    $result .= '</tr>';
    $result .= '</tfoot>';
    $result .= '</table>';

    return $result;
}

function report_time_sheet_calculate_engine_work_time_by_days($route, $dtf, $dtt): array
{
    $dailyWorkTime = [];
    $engineStartTime = null;
    $engineStartData = null;
    $dtfDateTime = new DateTime($dtf);
    $dttDateTime = new DateTime($dtt);

    $currentDate = clone $dtfDateTime;
    while ($currentDate <= $dttDateTime) {
        $dateKey = $currentDate->format('Y-m-d');
        $dailyWorkTime[$dateKey] = [
            'total_seconds' => 0,
            'route_length' => 0,
            'work_periods' => [],
            'first_start' => null,
            'last_end' => null,
            'first_location' => null,
            'last_location' => null,
        ];
        $currentDate->modify('+1 day');
    }

    $dailyDistances = [];
    $lastValidPoint = null;

    for ($i = 0; $i < count($route); $i++) {
        $currentTime = strtotime($route[$i][0]);
        $currentDateTime = new DateTime($route[$i][0]);

        if ($currentDateTime < $dtfDateTime || $currentDateTime > $dttDateTime) {
            continue;
        }

        $dateKey = date('Y-m-d', $currentTime);
        $ignitionStatus = !empty($route[$i][6]['ignition']) ? $route[$i][6]['ignition'] : "0";

        if (!isset($dailyDistances[$dateKey])) {
            $dailyDistances[$dateKey] = 0;
        }

        if ($ignitionStatus === "1") {
            if ($lastValidPoint !== null) {
                $distance = report_time_sheet_get_route_length(
                    [$lastValidPoint[2], $lastValidPoint[1]],
                    [$route[$i][2], $route[$i][1]]
                );
                $dailyDistances[$dateKey] += $distance;
            }
            $lastValidPoint = $route[$i];
        }
    }

    $lastPoint = null;
    for ($i = 0; $i < count($route); $i++) {
        $currentTime = strtotime($route[$i][0]);
        $currentDateTime = new DateTime($route[$i][0]);
        $dateKey = date('Y-m-d', $currentTime);
        $ignitionStatus = !empty($route[$i][6]['ignition']) ? $route[$i][6]['ignition'] : "0";

        if ($currentDateTime < $dtfDateTime || $currentDateTime > $dttDateTime) {
            continue;
        }

        $locationData = [
            'lat' => $route[$i][1],
            'lng' => $route[$i][2],
        ];

        if ($ignitionStatus === "1") {
            if ($engineStartTime === null) {
                $engineStartTime = $currentTime;
                $engineStartData = [
                    'time' => date('Y-m-d H:i:s', $currentTime),
                    'location' => $locationData,
                    'point_index' => $i,
                ];

                if ($dailyWorkTime[$dateKey]['first_location'] === null) {
                    $dailyWorkTime[$dateKey]['first_location'] = $locationData;
                    $dailyWorkTime[$dateKey]['first_start'] = date('Y-m-d H:i:s', $currentTime);
                }
            }
        } else {
            if ($engineStartTime !== null) {
                $periodLength = 0;
                $lastValidPeriodPoint = null;
                for ($j = $engineStartData['point_index']; $j < $i; $j++) {
                    if ($route[$j][6]['ignition'] === "1") {
                        if ($lastValidPeriodPoint !== null) {
                            $periodLength += report_time_sheet_get_route_length(
                                [$lastValidPeriodPoint[2], $lastValidPeriodPoint[1]],
                                [$route[$j][2], $route[$j][1]]
                            );
                        }
                        $lastValidPeriodPoint = $route[$j];
                    }
                }

                $workPeriod = [
                    'start' => $engineStartData['time'],
                    'end' => date('Y-m-d H:i:s', $currentTime),
                    'duration' => $currentTime - $engineStartTime,
                    'start_location' => $engineStartData['location'],
                    'end_location' => $locationData,
                    'route_length' => $periodLength,
                ];

                $startDate = date('Y-m-d', $engineStartTime);
                $endDate = date('Y-m-d', $currentTime);

                if ($startDate === $endDate) {
                    $dailyWorkTime[$startDate]['total_seconds'] += $workPeriod['duration'];
                    $dailyWorkTime[$startDate]['work_periods'][] = $workPeriod;
                } else {
                    $tempTime = $engineStartTime;
                    $accumulatedLength = 0;

                    while ($tempTime < $currentTime) {
                        $dayKey = date('Y-m-d', $tempTime);
                        $nextDay = strtotime('tomorrow', strtotime($dayKey));
                        $periodEnd = min($nextDay - 1, $currentTime);

                        $dayProportion = ($periodEnd - $tempTime) / $workPeriod['duration'];
                        $dayLength = $workPeriod['route_length'] * $dayProportion;
                        $accumulatedLength += $dayLength;

                        $dailyWorkTime[$dayKey]['total_seconds'] += ($periodEnd - $tempTime);
                        $dailyWorkTime[$dayKey]['work_periods'][] = [
                            'start' => date('Y-m-d H:i:s', $tempTime),
                            'end' => date('Y-m-d H:i:s', $periodEnd),
                            'duration' => $periodEnd - $tempTime,
                            'start_location' => $engineStartData['location'],
                            'end_location' => $locationData,
                            'route_length' => $dayLength,
                        ];

                        $tempTime = $nextDay;
                    }
                }

                $dailyWorkTime[$endDate]['last_end'] = date('Y-m-d H:i:s', $currentTime);
                $dailyWorkTime[$endDate]['last_location'] = $locationData;

                $engineStartTime = null;
                $engineStartData = null;
            }
        }

        $lastPoint = $route[$i];
    }

    if ($engineStartTime !== null) {
        $lastPoint = end($route);
        $lastTime = min(strtotime($lastPoint[0]), $dttDateTime->getTimestamp());
        $dateKey = date('Y-m-d', $lastTime);

        $lastLocationData = [
            'lat' => $lastPoint[1],
            'lng' => $lastPoint[2],
        ];

        $periodLength = 0;
        for ($j = $engineStartData['point_index']; $j < count($route) - 1; $j++) {
            if ($route[$j][6]['ignition'] === "1") {
                $periodLength += report_time_sheet_get_route_length(
                    [$route[$j][2], $route[$j][1]],
                    [$route[$j + 1][2], $route[$j + 1][1]]
                );
            }
        }

        $workPeriod = [
            'start' => $engineStartData['time'],
            'end' => date('Y-m-d H:i:s', $lastTime),
            'duration' => $lastTime - $engineStartTime,
            'start_location' => $engineStartData['location'],
            'end_location' => $lastLocationData,
            'route_length' => $periodLength,
        ];

        $dailyWorkTime[$dateKey]['total_seconds'] += $workPeriod['duration'];
        $dailyWorkTime[$dateKey]['work_periods'][] = $workPeriod;
        $dailyWorkTime[$dateKey]['last_end'] = date('Y-m-d H:i:s', $lastTime);
        $dailyWorkTime[$dateKey]['last_location'] = $lastLocationData;
    }

    /*foreach ($dailyWorkTime as $date => &$data) {
        $data['route_length'] = isset($dailyDistances[$date]) ? $dailyDistances[$date] : 0;
    }*/

    foreach ($dailyWorkTime as $date => &$data) {
        $totalLength = 0;
        foreach ($data['work_periods'] as $period) {
            $totalLength += $period['route_length'];
        }
        $data['route_length'] = $totalLength;
    }

    return $dailyWorkTime;
}

function report_time_sheet_format_seconds_to_time(int $seconds): string
{
    $hours = floor($seconds / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $secs = $seconds % 60;

    return sprintf("%02d:%02d:%02d", $hours, $minutes, $secs);
}

function report_time_sheet_get_route_length($point1, $point2): float
{
    $lat1 = $point1[1];
    $lon1 = $point1[0];
    $lat2 = $point2[1];
    $lon2 = $point2[0];

    $theta = $lon1 - $lon2;
    $dist = sin(deg2rad($lat1)) * sin(deg2rad($lat2)) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($theta));
    $dist = acos($dist);
    $dist = rad2deg($dist);
    $miles = $dist * 60 * 1.1515;

    return $miles * 1.609344;
}
