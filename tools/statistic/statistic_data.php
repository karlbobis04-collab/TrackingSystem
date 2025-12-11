<?php

require_once __DIR__ . '/../ar-php-master/src/Arabic.php';

use ArPHP\I18N\Arabic;

function statistic_data_find_overspeed_by_imei(string $imei, string $dtf, string $dtt, float $speed_limit): ?array
{
    global $la;

    if (empty($imei) || empty($dtf) || empty($dtt) || $speed_limit <= 0) {
        return null;
    }

    $statistic = statistic_data_find_overspeed_data_by_imei(
        statistic_find_user_id_by_imei($imei),
        $imei,
        $dtf,
        $dtt,
        $speed_limit,
        true,
        true
    );

    $data = [
        'imei' => $imei,
        'date_from' => date('Y-m-d H:i:s', strtotime($dtf)),
        'date_to' => date('Y-m-d H:i:s', strtotime($dtt)),
        'speed_limit' => $speed_limit,
        'data' => $statistic,
    ];

    return $data;
}

function statistic_find_find_overspeed_by_user_id(int $user_id, string $dtf, string $dtt, float $speed_limit): ?array
{
    $data = [];
    $objects = statistic_find_objects_by_user_id_with_subaccounts($user_id);
    foreach ($objects as $imei) {
        $statistic = statistic_data_find_overspeed_data_by_imei(
            $user_id,
            $imei,
            $dtf,
            $dtt,
            $speed_limit,
            false,
            false
        );

        $data[] = [
            'imei' => $imei,
            'date_from' => date('Y-m-d H:i:s', strtotime($dtf)),
            'date_to' => date('Y-m-d H:i:s', strtotime($dtt)),
            'speed_limit' => $speed_limit,
            'data' => $statistic,
        ];
    }

    return $data;
}

function statistic_data_find_overspeed_data_by_imei(
    int $user_id,
    string $imei,
    string $dtf,
    string $dtt,
    float $speed_limit,
    bool $include_processed_events = false,
    $include_accuracy_settings = false
): ?array {
    global $la;

    $accuracy = getObjectAccuracy($imei);
    if (!$accuracy) {
        return [
            'statistics' => [
                'total_overspeed_events' => 0,
                'total_route_points' => 0,
                'total_duration_seconds' => 0,
                'total_duration_formatted' => '00:00:00',
                'max_speed' => 0,
                'overall_avg_speed' => 0,
                'events_per_day' => 0,
                'time_period_days' => max(1, ($dtt - $dtf) / 86400),
            ],
            'events' => $include_processed_events ? [] : null,
            'route_points_total' => 0,
            'accuracy_settings' => $include_accuracy_settings ? [] : null,
        ];
    }

    $route = getRouteRaw($imei, $accuracy, $dtf, $dtt);
    if (count($route) == 0) {
        return [
            'statistics' => [
                'total_overspeed_events' => 0,
                'total_route_points' => 0,
                'total_duration_seconds' => 0,
                'total_duration_formatted' => '00:00:00',
                'max_speed' => 0,
                'overall_avg_speed' => 0,
                'events_per_day' => 0,
                'time_period_days' => max(1, ($dtt - $dtf) / 86400),
            ],
            'events' => $include_processed_events ? [] : null,
            'route_points_total' => 0,
            'accuracy_settings' => $include_accuracy_settings ? [] : null,
        ];
    }

    $overspeeds = getRouteOverspeeds($route, $speed_limit);

    $overspeeds_count = count($overspeeds);
    $route_points_total = count($route);

    if ($overspeeds_count == 0) {
        return [
            'statistics' => [
                'total_overspeed_events' => 0,
                'total_route_points' => $route_points_total,
                'total_duration_seconds' => 0,
                'total_duration_formatted' => '00:00:00',
                'max_speed' => 0,
                'overall_avg_speed' => 0,
                'events_per_day' => 0,
                'time_period_days' => max(1, ($dtt - $dtf) / 86400),
            ],
            'events' => $include_processed_events ? [] : null,
            'route_points_total' => $route_points_total,
            'accuracy_settings' => $include_accuracy_settings ? $accuracy : null,
        ];
    }

    $total_duration = 0;
    $max_speed = 0;
    $total_avg_speed = 0;
    $speeds_sum = 0;

    $processed_events = [];

    for ($i = 0; $i < $overspeeds_count; ++$i) {
        $event = $overspeeds[$i];

        $start_time = $event[0];
        $end_time = $event[1];
        $duration = $event[2];
        $top_speed = (float)$event[3];
        $avg_speed = (float)$event[4];
        $lat = isset($event[5]) ? $event[5] : 0;
        $lng = isset($event[6]) ? $event[6] : 0;
        $params = isset($event[7]) ? $event[7] : '';

        $duration_seconds = statistic_data_parse_duration_to_seconds($duration);

        $total_duration += $duration_seconds;
        $max_speed = max($max_speed, $top_speed);
        $speeds_sum += $avg_speed;

        $driver = getObjectDriver($user_id, $imei, $params);
        $trailer = getObjectTrailer($user_id, $imei, $params);

        $na_text = isset($la['NA']) ? $la['NA'] : 'N/A';

        $processed_events[] = [
            'start_time' => $start_time,
            'end_time' => $end_time,
            'duration' => $duration,
            'duration_seconds' => $duration_seconds,
            'top_speed' => $top_speed,
            'avg_speed' => $avg_speed,
            'latitude' => $lat,
            'longitude' => $lng,
            'driver_name' => !empty($driver['driver_name']) ? $driver['driver_name'] : $na_text,
            'trailer_name' => !empty($trailer['trailer_name']) ? $trailer['trailer_name'] : $na_text,
            'params' => $params,
        ];
    }

    $overall_avg_speed = $overspeeds_count > 0 ? round($speeds_sum / $overspeeds_count, 2) : 0;

    $time_period_seconds = $dtt - $dtf;
    $time_period_days = max(1, $time_period_seconds / 86400);
    $events_per_day = round($overspeeds_count / $time_period_days, 2);

    return [
        'statistics' => [
            'total_overspeed_events' => $overspeeds_count,
            'total_route_points' => $route_points_total,
            'total_duration_seconds' => $total_duration,
            'total_duration_formatted' => statistic_data_format_seconds_to_time($total_duration),
            'max_speed' => $max_speed,
            'overall_avg_speed' => $overall_avg_speed,
            'events_per_day' => $events_per_day,
            'time_period_days' => round($time_period_days, 1),
        ],
        'events' => $include_processed_events ? $processed_events : null,
        'route_points_total' => $route_points_total,
        'accuracy_settings' => $include_accuracy_settings ? $accuracy : null,
    ];
}

function statistic_data_find_kilometers_by_user_id(int $user_id, string $dtf, string $dtt, float $kilometers): ?array
{
    global $ms;

    if (!statistic_validate_user_id($user_id) || empty($dtf) || empty($dtt) || $kilometers <= 0) {
        return null;
    }

    $objects = statistic_find_objects_by_user_id_with_subaccounts($user_id);

    $results = [
        'total' => count($objects),
        'exceeded' => 0,
        'not_reached' => 0,
        'vehicles' => [
            'exceeded' => [],
            'not_reached' => []
        ],
        'filter_criteria' => [
            'date_from' => $dtf,
            'date_to' => $dtt,
            'kilometers' => $kilometers
        ]
    ];

    foreach ($objects as $imei) {
        $distance = statistic_data_calculate_distance_for_imei($imei, $dtf, $dtt);

        if ($distance > $kilometers) {
            $results['exceeded']++;
        } else {
            $results['not_reached']++;
        }
    }

    $results['percent_exceeded'] = $results['total'] > 0
        ? round(($results['exceeded'] / $results['total']) * 100, 2)
        : 0;

    $results['percent_not_reached'] = $results['total'] > 0
        ? round(($results['not_reached'] / $results['total']) * 100, 2)
        : 0;

    return $results;
}

function statistic_data_find_kilometers_by_user_id_2(int $user_id, DateTimeInterface $date_from, DateTimeInterface $date_to, float $kilometers, ?array $filters = null): ?array
{
    global $ms;

    if (!statistic_validate_user_id($user_id) || $kilometers <= 0) {
        return null;
    }

    $objects = statistic_find_objects_by_user_id_with_subaccounts($user_id);
    foreach ($objects as $index => $imei) {
        //
        $object = fn_statistic_data_get_object_by_imei($imei);
        $user_object = fn_statistic_data_get_user_object_by_imei($imei);

        if (!$object || !$user_object) {
            unset($objects[$index]);
            continue;
        }

        $matchModel = fn_statistic_data_filters_object_matches_model($object, $user_object, $filters);
        $matchRegion = fn_statistic_data_filters_object_matches_region($object, $user_object, $filters);
        $matchProject = fn_statistic_data_filters_object_matches_project($object, $user_object, $filters);
        $matchDepartment = fn_statistic_data_filters_object_matches_department($object, $user_object, $filters);

        $criteria = strtoupper((string)($filters['criteria'] ?? 'OR'));
        $matchesAll = ($criteria === 'OR')
            ? ($matchModel || $matchRegion || $matchProject || $matchDepartment)
            : ($matchModel && $matchRegion && $matchProject && $matchDepartment);

        if (!$matchesAll) {
            unset($objects[$index]);
            continue;
        }
        //
    }

    $results = [
        'total' => count($objects),
        'exceeded' => 0,
        'not_reached' => 0,
        'vehicles' => [
            'exceeded' => [],
            'not_reached' => []
        ],
        'filter_criteria' => [
            'date_from' => $date_from->format('Y-m-d H:i:s'),
            'date_to' => $date_to->format('Y-m-d H:i:s'),
            'kilometers' => $kilometers
        ]
    ];

    foreach ($objects as $imei) {
        $distance = statistic_data_calculate_distance_for_imei_2($imei, $date_from, $date_to);

        if ($distance > $kilometers) {
            $results['exceeded']++;
        } else {
            $results['not_reached']++;
        }
    }

    $results['percent_exceeded'] = $results['total'] > 0
        ? round(($results['exceeded'] / $results['total']) * 100, 2)
        : 0;

    $results['percent_not_reached'] = $results['total'] > 0
        ? round(($results['not_reached'] / $results['total']) * 100, 2)
        : 0;

    return $results;
}

function statistic_data_find_activity_by_user_id(int $user_id, int $activity): ?array
{
    global $ms;

    if (!statistic_validate_user_id($user_id) || $activity <= 0) {
        return null;
    }

    $objects = statistic_find_objects_by_user_id_with_subaccounts($user_id);

    if (empty($objects)) {
        return null;
    }

    $time_range = statistic_data_format_time_range($activity);

    $query = "SELECT `active`, `mileage_1`, `mileage_2`, `mileage_3`, `mileage_4`, `mileage_5` FROM `gs_objects` WHERE `imei` IN (" . implode(',', $objects) . ");";
    $result = mysqli_query($ms, $query);

    $results = [
        'total' => count($objects),
        'active_count' => 0,
        'active_percent' => 0,
        'inactive_count' => 0,
        'inactive_percent' => 0,
        'time_range' => $time_range
    ];

    while ($object = mysqli_fetch_array($result, MYSQLI_ASSOC)) {
        if ($object['active'] !== 'true') {
            continue;
        }

        if ($object['mileage_1'] > 0) {
            $results['active_count']++;
        } else {
            $results['inactive_count']++;
        }
    }

    $results['active_percent'] = $results['total'] > 0
        ? round(($results['active_count'] / $results['total']) * 100, 2)
        : 0;

    $results['inactive_percent'] = $results['total'] > 0
        ? round(($results['inactive_count'] / $results['total']) * 100, 2)
        : 0;

    return $results;
}

function statistic_data_find_activity_by_user_id_2(int $user_id, DateTimeInterface $date_from, DateTimeInterface $date_to, ?array $filters = null): ?array
{
    global $ms;

    if (!statistic_validate_user_id($user_id)) {
        return null;
    }

    $results = [
        'total' => 0,
        'active_count' => 0,
        'active_percent' => 0,
        'inactive_count' => 0,
        'inactive_percent' => 0,
    ];

    $objects = statistic_find_objects_by_user_id_with_subaccounts($user_id);
    foreach ($objects as $index => $imei) {
        //
        $object = fn_statistic_data_get_object_by_imei($imei);
        $user_object = fn_statistic_data_get_user_object_by_imei($imei);

        if (!$object || !$user_object) {
            unset($objects[$index]);
            continue;
        }

        $matchModel = fn_statistic_data_filters_object_matches_model($object, $user_object, $filters);
        $matchRegion = fn_statistic_data_filters_object_matches_region($object, $user_object, $filters);
        $matchProject = fn_statistic_data_filters_object_matches_project($object, $user_object, $filters);
        $matchDepartment = fn_statistic_data_filters_object_matches_department($object, $user_object, $filters);

        $criteria = strtoupper((string)($filters['criteria'] ?? 'OR'));
        $matchesAll = ($criteria === 'OR')
            ? ($matchModel || $matchRegion || $matchProject || $matchDepartment)
            : ($matchModel && $matchRegion && $matchProject && $matchDepartment);

        if (!$matchesAll) {
            unset($objects[$index]);
            continue;
        }
        //
    }

    if (empty($objects)) {
        return $results;
    }

    $SPEED_MOVE_THRESHOLD_KMH = 0.25;
    $DIST_MOVE_THRESHOLD_METERS = 10;
    $PAIR_WINDOW_MINUTES = 100;

    $dt_from = (clone $date_from)->format('Y-m-d H:i:s');
    $dt_to   = (clone $date_to)->format('Y-m-d H:i:s');
    if ($dt_from > $dt_to) {
        [$dt_from, $dt_to] = [$dt_to, $dt_from];
    }

    $validImeis = [];
    foreach ($objects as $imei) {
        if (!ctype_digit($imei)) {
            continue;
        }
        $len = strlen($imei);
        if ($len < 4 || $len > 32) {
            continue;
        }

        $tableName = 'gs_object_data_' . $imei;
        $stmt = mysqli_prepare(
            $ms,
            "SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1"
        );
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $tableName);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($res && mysqli_fetch_row($res)) {
                $validImeis[] = $imei;
            }
            mysqli_stmt_close($stmt);
        }
    }

    if (empty($validImeis)) {
        return $results;
    }

    $selects = [];
    $params = [];
    $paramTypes = '';

    $speedLiteral = (float)$SPEED_MOVE_THRESHOLD_KMH;
    $pairWinMin = (int)$PAIR_WINDOW_MINUTES;
    $distMeters = (float)$DIST_MOVE_THRESHOLD_METERS;

    foreach ($validImeis as $imei) {
        $table = '`gs_object_data_' . $imei . '`';

        $selects[] = "
            SELECT
                ? AS imei,
                (EXISTS (
                    SELECT 1
                    FROM $table AS tA
                    WHERE tA.dt_tracker BETWEEN ? AND ?
                      AND tA.speed >= {$speedLiteral}
                    LIMIT 1
                ) OR EXISTS (
                    SELECT 1
                    FROM $table AS t1
                    JOIN $table AS t2
                      ON t2.dt_tracker > t1.dt_tracker
                     AND t2.dt_tracker <= DATE_ADD(t1.dt_tracker, INTERVAL {$pairWinMin} MINUTE)
                    WHERE t1.dt_tracker BETWEEN ? AND ?
                      AND t1.lat <> 0 AND t1.lng <> 0
                      AND t2.lat <> 0 AND t2.lng <> 0
                      AND (6371000 * 2 * ASIN(SQRT(
                           POW(SIN(RADIANS(t2.lat - t1.lat) / 2), 2) +
                           COS(RADIANS(t1.lat)) * COS(RADIANS(t2.lat)) *
                           POW(SIN(RADIANS(t2.lng - t1.lng) / 2), 2)
                      ))) >= {$distMeters}
                    LIMIT 1
                )) AS active
        ";

        $paramTypes .= 'sssss';
        $params[] = $imei;
        $params[] = $dt_from;
        $params[] = $dt_to;
        $params[] = $dt_from;
        $params[] = $dt_to;
    }

    $sql = 'SELECT imei, active FROM (' . implode(' UNION ALL ', $selects) . ') AS T';

    $stmt = mysqli_prepare($ms, $sql);
    if ($stmt === false) {
        throw new RuntimeException('Failed to prepare statement: ' . mysqli_error($ms));
    }

    $bindArgs = [$paramTypes];
    foreach ($params as $k => $v) {
        $bindArgs[] = &$params[$k];
    }
    call_user_func_array([$stmt, 'bind_param'], $bindArgs);

    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $activeImeis = [];
    $inactiveImeis = [];
    while ($row = mysqli_fetch_assoc($result)) {
        if ((int)$row['active'] === 1) {
            $activeImeis[] = $row['imei'];
        } else {
            $inactiveImeis[] = $row['imei'];
        }
    }
    mysqli_stmt_close($stmt);

    $total = count($validImeis);
    $activeCount = count($activeImeis);
    $inactiveCount = count($inactiveImeis);

    return [
        'total' => $total,
        'active_count' => $activeCount,
        'active_percent' => $total > 0 ? round(($activeCount / $total) * 100, 2) : 0.0,
        'inactive_count' => $inactiveCount,
        'inactive_percent' => $total > 0 ? round(($inactiveCount / $total) * 100, 2) : 0.0,
    ];
}

function statistic_find_status_data_by_user_id(int $user_id, string $date_from, string $date_to, ?string $direction, ?string $type): ?array
{
    global $ms, $la;

    if (!statistic_validate_user_id($user_id)) {
        return null;
    }

    $objects = statistic_find_objects_by_user_id_with_subaccounts($user_id);
    $data = [];

    $timestamp_from = strtotime($date_from);
    $timestamp_to = strtotime($date_to);
    $total_seconds = $timestamp_to - $timestamp_from;

    $result = [];
    foreach ($objects as $imei) {
        $q2 = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "'";
        $r2 = mysqli_query($ms, $q2);
        $row2 = mysqli_fetch_array($r2);

        if ($row2['active'] !== 'true') {
            continue;
        }

        $result[$imei] = [];
        // $result[$imei]['v'] = true;
        // $result[$imei]['f'] = false;
        $result[$imei]['status'] = null;
        $result[$imei]['status_label'] = '';
        $result[$imei]['evt'] = null;
        $result[$imei]['evtac'] = null;
        $result[$imei]['evtohc'] = null;
        // $result[$imei]['a'] = '';
        $result[$imei]['location'] = [];
        // $result[$imei]['d'] = [];
        $result[$imei]['last_image_file'] = null;

        $dt_server = $row2['dt_server'];
        $dt_tracker = $row2['dt_tracker'];
        $lat = $row2['lat'];
        $lng = $row2['lng'];
        // $altitude = $row2['altitude'];
        $angle = $row2['angle'];
        // $speed = $row2['speed'];
        $params = json_decode($row2['params'], true);

        $speed = 'km'; //convSpeedUnits($speed, 'km', $_SESSION["unit_distance"]);
        $altitude = 'km'; //convAltitudeUnits($altitude, 'km', $_SESSION["unit_distance"]);

        $dt_last_stop = strtotime($row2['dt_last_stop']);
        $dt_last_idle = strtotime($row2['dt_last_idle']);
        $dt_last_move = strtotime($row2['dt_last_move']);

        if (($dt_last_stop > 0) || ($dt_last_move > 0)) {
            // stopped and moving
            if ($dt_last_stop >= $dt_last_move) {
                $result[$imei]['status'] = $la['CHART_STOPPED'];
                $result[$imei]['status_label'] = statistic_data_format_time_details(strtotime(gmdate("Y-m-d H:i:s")) - $dt_last_stop, true, $direction, $type);
            } else {
                $result[$imei]['status'] = $la['CHART_MOVING'];
                $result[$imei]['status_label'] = statistic_data_format_time_details(strtotime(gmdate("Y-m-d H:i:s")) - $dt_last_move, true, $direction, $type);
            }

            // idle
            if (($dt_last_stop <= $dt_last_idle) && ($dt_last_move <= $dt_last_idle)) {
                $result[$imei]['status'] = $la['CHART_IDLE'];
                $result[$imei]['status_label'] = statistic_data_format_time_details(strtotime(gmdate("Y-m-d H:i:s")) - $dt_last_idle, true, $direction, $type);
            }
        }

        $result[$imei]['protocol'] = $row2['protocol'];

        // connection/loc valid check
        $dt_now = gmdate("Y-m-d H:i:s");
        $dt_difference = strtotime($dt_now) - strtotime($dt_server);
        if ($dt_difference < 10 /*$gsValues['CONNECTION_TIMEOUT']*/ * 60) {
            $loc_valid = $row2['loc_valid'];

            if ($loc_valid == 1) {
                $conn = 2;
            } else {
                $conn = 1;
            }
        } else {
            // offline status
            if (strtotime($dt_server) > 0) {
                $result[$imei]['status'] = $la['CHART_OFFLINE'];
                $result[$imei]['status_label'] = statistic_data_format_time_details(strtotime(gmdate("Y-m-d H:i:s")) - strtotime($dt_server), true, $direction, $type);
            }

            $conn = 0;
            $speed = 0;
        }

        $result[$imei]['cn'] = $conn;

        if (($lat != 0) && ($lng != 0)) {
            $result[$imei]['location'][] = [
                statistic_data_format_user_timezone($dt_server),
                statistic_data_format_user_timezone($dt_tracker),
                $lat,
                $lng,
                $altitude,
                $angle,
                $speed,
                $params];
        }

        // odometer and engine_hours
        // $odometer = floor(convDistanceUnits($row2['odometer'], 'km', $_SESSION["unit_distance"]));
        $engine_hours = floor($row2['engine_hours'] / 60 / 60);

        $result[$imei]['odometer'] = $row2['odometer'] ?? null;
        $result[$imei]['engine_hours'] = $row2['engine_hours']; // we do not use conversion, because we need engine hours in seconds

        $result[$imei]['vehicle_name'] = $row2['name'] ?? null;

        // last image file
        $result[$imei]['last_image_file'] = $row2['last_img_file'];
    }

    return $result;
}

function statistic_data_format_user_timezone($dt)
{
    if (!isset($_SESSION["timezone"])) {
        $_SESSION["timezone"] = "+ 0 hour";
    }

    if (!isset($_SESSION["dst"])) {
        $_SESSION["dst"] = "false";
    }

    if (strtotime($dt) > 0) {
        $dt = gmdate("Y-m-d H:i:s", strtotime($dt . $_SESSION["timezone"]));

        // DST
        if ($_SESSION["dst"] == 'true') {
            $dt_ = gmdate('m-d H:i:s', strtotime($dt));
            $dst_start = $_SESSION["dst_start"] . ':00';
            $dst_end = $_SESSION["dst_end"] . ':00';

            if (isDateInRange(convDateToNum($dt_), convDateToNum($dst_start), convDateToNum($dst_end))) {
                $dt = gmdate("Y-m-d H:i:s", strtotime($dt . '+ 1 hour'));
            }
        }
    }

    return $dt;
}

function statistic_data_format_time_details(?string $sec, ?string $show_days, ?string $direction, ?string $type): ?string
{
    global $la;

    $seconds = 0;
    $hours = 0;
    $minutes = 0;

    if ($sec % 86400 <= 0) {
        $days = $sec / 86400;
    }
    if ($sec % 86400 > 0) {
        $rest = ($sec % 86400);
        $days = ($sec - $rest) / 86400;

        if ($rest % 3600 > 0) {
            $rest1 = ($rest % 3600);
            $hours = ($rest - $rest1) / 3600;

            if ($rest1 % 60 > 0) {
                $rest2 = ($rest1 % 60);
                $minutes = ($rest1 - $rest2) / 60;
                $seconds = $rest2;
            } else {
                $minutes = $rest1 / 60;
            }
        } else {
            $hours = $rest / 3600;
        }
    }

    if ($show_days == false) {
        $hours += $days * 24;
        $days = 0;
    }

    $arabic = new Arabic();

    if ($direction === 'rtl') {
        $parts = [];

        if ($days > 0) {
            $parts[] = $days . ' ' . $la['UNIT_D'];
        }
        if ($hours > 0) {
            $parts[] = $hours . ' ' . $la['UNIT_H'];
        }
        if ($minutes > 0) {
            $parts[] = $minutes . ' ' . $la['UNIT_MIN'];
        }
        if ($seconds > 0) {
            $parts[] = $seconds . ' ' . $la['UNIT_S'];
        }

        $result = implode(' ', $parts);

        if ($type === 'pdf') {
            $arabic = $arabic ?? new Arabic();
            $result = $arabic->utf8Glyphs($result, 200, true, true);
        }

        return $result;
    }

    if ($direction === 'ltr') {
        if ($days > 0) {
            $days = $days . ' ' . $la['UNIT_D'] . ' ';
        } else {
            $days = false;
        }
        if ($hours > 0) {
            $hours = $hours . ' ' . $la['UNIT_H'] . ' ';
        } else {
            $hours = false;
        }
        if ($minutes > 0) {
            $minutes = $minutes . ' ' . $la['UNIT_MIN'] . ' ';
        } else {
            $minutes = false;
        }
        $seconds = $seconds . ' ' . $la['UNIT_S'];

        return $days . $hours . $minutes . $seconds;
    }

    return null;
}

function statistic_data_format_time_range(int $seconds): string {
    $days = floor($seconds / 86400);
    $hours = floor(($seconds % 86400) / 3600);
    $minutes = floor(($seconds % 3600) / 60);
    $remaining_seconds = $seconds % 60;

    $parts = [];

    if ($days > 0) {
        $parts[] = $days . 'd';
    }
    if ($hours > 0) {
        $parts[] = $hours . 'h';
    }
    if ($minutes > 0) {
        $parts[] = $minutes . 'm';
    }
    if ($remaining_seconds > 0 || empty($parts)) {
        $parts[] = $remaining_seconds . 's';
    }

    return implode(' ', $parts);
}

function statistic_data_calculate_distance_for_imei(string $imei, string $date_from, string $date_to): float {
    global $ms;

    $query = "SELECT 
        t1.imei,
        SUM(
            6371 * 2 * ASIN(
                SQRT(
                    POW(SIN(RADIANS(t2.lat - t1.lat) / 2), 2) +
                    COS(RADIANS(t1.lat)) * COS(RADIANS(t2.lat)) *
                    POW(SIN(RADIANS(t2.lng - t1.lng) / 2), 2)
                )
            )
        ) as distance_km
    FROM gs_user_events_data t1
    JOIN gs_user_events_data t2 
        ON t1.imei = t2.imei 
        AND t2.dt_tracker > t1.dt_tracker
        AND t2.dt_tracker <= DATE_ADD(t1.dt_tracker, INTERVAL 5 MINUTE)
    WHERE t1.imei = ? 
        AND t1.dt_tracker BETWEEN ? AND ?
        AND t1.lat != 0 
        AND t1.lng != 0 
        AND t2.lat != 0 
        AND t2.lng != 0
    GROUP BY t1.imei";

    if ($stmt = mysqli_prepare($ms, $query)) {
        mysqli_stmt_bind_param($stmt, 'sss', $imei, $date_from, $date_to);

        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            return $row ? (float)$row['distance_km'] : 0.0;
        }

        mysqli_stmt_close($stmt);
    }

    return 0.0;
}

function statistic_data_calculate_distance_for_imei_2(string $imei, DateTimeInterface $date_from, DateTimeInterface $date_to): float {
    global $ms;

    if (!ctype_digit($imei)) {
        return 0.0;
    }
    $len = strlen($imei);
    if ($len < 4 || $len > 32) {
        return 0.0;
    }

    $dt_from = (clone $date_from)->format('Y-m-d H:i:s');
    $dt_to   = (clone $date_to)->format('Y-m-d H:i:s');
    if ($dt_from > $dt_to) {
        [$dt_from, $dt_to] = [$dt_to, $dt_from];
    }

    $tableName = 'gs_object_data_' . $imei;
    if ($stmt = mysqli_prepare(
        $ms,
        "SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1"
    )) {
        mysqli_stmt_bind_param($stmt, 's', $tableName);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $exists = ($res && mysqli_fetch_row($res)) ? true : false;
        mysqli_stmt_close($stmt);
        if (!$exists) {
            return 0.0;
        }
    } else {
        return 0.0;
    }

    $tableQuoted = '`' . mysqli_real_escape_string($ms, $tableName) . '`';

    $query = "
        SELECT
            IFNULL(SUM(segment_km), 0) AS distance_km
        FROM (
            SELECT
                IF(
                    @prev_lat IS NULL OR @prev_lng IS NULL OR @prev_dt IS NULL,
                    0,
                    6371 * 2 * ASIN(SQRT(
                        POW(SIN(RADIANS(t.lat - @prev_lat) / 2), 2) +
                        COS(RADIANS(@prev_lat)) * COS(RADIANS(t.lat)) *
                        POW(SIN(RADIANS(t.lng - @prev_lng) / 2), 2)
                    ))
                ) AS segment_km,
                @prev_lat := t.lat AS _set_prev_lat,
                @prev_lng := t.lng AS _set_prev_lng,
                @prev_dt  := t.dt_tracker AS _set_prev_dt
            FROM (SELECT @prev_lat := NULL, @prev_lng := NULL, @prev_dt := NULL) vars, {$tableQuoted} t
            WHERE t.dt_tracker BETWEEN ? AND ?
              AND t.lat <> 0 AND t.lng <> 0
            ORDER BY t.dt_tracker ASC
        ) AS distances
    ";

    $distance = 0.0;
    if ($stmt = mysqli_prepare($ms, $query)) {
        mysqli_stmt_bind_param($stmt, 'ss', $dt_from, $dt_to);
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($result)) {
                $distance = isset($row['distance_km']) ? (float)$row['distance_km'] : 0.0;
            }
        }
        mysqli_stmt_close($stmt);
    }

    return $distance;
}

function statistic_data_calculate_distance_for_imei_20(string $imei, DateTimeInterface $date_from, DateTimeInterface $date_to): float {
    global $ms;

    $query = "SELECT 
        t1.imei,
        SUM(
            6371 * 2 * ASIN(
                SQRT(
                    POW(SIN(RADIANS(t2.lat - t1.lat) / 2), 2) +
                    COS(RADIANS(t1.lat)) * COS(RADIANS(t2.lat)) *
                    POW(SIN(RADIANS(t2.lng - t1.lng) / 2), 2)
                )
            )
        ) as distance_km
    FROM gs_user_events_data t1
    JOIN gs_user_events_data t2 
        ON t1.imei = t2.imei 
        AND t2.dt_tracker > t1.dt_tracker
        AND t2.dt_tracker <= DATE_ADD(t1.dt_tracker, INTERVAL 15 MINUTE)
    WHERE t1.imei = ? 
        AND t1.dt_tracker BETWEEN ? AND ?
        AND t1.lat != 0 
        AND t1.lng != 0 
        AND t2.lat != 0 
        AND t2.lng != 0
    GROUP BY t1.imei";

    if ($stmt = mysqli_prepare($ms, $query)) {
        mysqli_stmt_bind_param($stmt, 'sss', $imei, $date_from, $date_to);

        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            return $row ? (float)$row['distance_km'] : 0.0;
        }

        mysqli_stmt_close($stmt);
    }

    return 0.0;
}

function statistic_data_get_event_statistics(
    int $user_id,
    string $imei,
    string $dtf,
    string $dtt,
    float $speed_limit
): ?array {
    global $ms;

    if (!statistic_validate_user_id($user_id) ||
        !statistic_validate_imei($imei) ||
        !statistic_data_validate_overspeed_params($imei, $dtf, $dtt, $speed_limit)) {
        return null;
    }

    $accuracy = getObjectAccuracy($imei);
    if (!$accuracy) {
        return null;
    }

    $route = getRouteRaw($imei, $accuracy, $dtf, $dtt);
    $total_route_points = count($route);

    if ($total_route_points == 0) {
        return null;
    }

    $overspeeds = getRouteOverspeeds($route, $speed_limit);
    $total_overspeed_events = count($overspeeds);

    $query = "SELECT COUNT(*) as total_events,
                     SUM(CASE WHEN type = 'overspeed' THEN 1 ELSE 0 END) as overspeed_db_events,
                     SUM(CASE WHEN type = 'zone_in' THEN 1 ELSE 0 END) as zone_in_events,
                     SUM(CASE WHEN type = 'zone_out' THEN 1 ELSE 0 END) as zone_out_events,
                     SUM(CASE WHEN type = 'sos' THEN 1 ELSE 0 END) as sos_events,
                     SUM(CASE WHEN type = 'stopped' THEN 1 ELSE 0 END) as stopped_events,
                     SUM(CASE WHEN type = 'moving' THEN 1 ELSE 0 END) as moving_events
              FROM gs_user_events_data 
              WHERE user_id = ? 
              AND imei = ? 
              AND dt_tracker BETWEEN ? AND ?";

    $event_stats = [
        'total_database_events' => 0,
        'overspeed_db_events' => 0,
        'zone_in_events' => 0,
        'zone_out_events' => 0,
        'sos_events' => 0,
        'stopped_events' => 0,
        'moving_events' => 0,
    ];

    if ($stmt = mysqli_prepare($ms, $query)) {
        mysqli_stmt_bind_param($stmt, "isss", $user_id, $imei, $dtf, $dtt);

        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);

            if ($row) {
                $event_stats = [
                    'total_database_events' => (int)$row['total_events'],
                    'overspeed_db_events' => (int)$row['overspeed_db_events'],
                    'zone_in_events' => (int)$row['zone_in_events'],
                    'zone_out_events' => (int)$row['zone_out_events'],
                    'sos_events' => (int)$row['sos_events'],
                    'stopped_events' => (int)$row['stopped_events'],
                    'moving_events' => (int)$row['moving_events'],
                ];
            }
        }

        mysqli_stmt_close($stmt);
    }

    $time_period_seconds = strtotime($dtt) - strtotime($dtf);
    $time_period_days = max(1, $time_period_seconds / 86400);

    return [
        'route_statistics' => [
            'total_route_points' => $total_route_points,
            'total_overspeed_events_calculated' => $total_overspeed_events,
            'events_per_day' => round($total_overspeed_events / $time_period_days, 2),
            'time_period_days' => round($time_period_days, 1),
            'time_period_hours' => round($time_period_seconds / 3600, 1),
        ],
        'database_events' => $event_stats,
        'summary' => [
            'route_data_points' => $total_route_points,
            'calculated_overspeed_events' => $total_overspeed_events,
            'database_total_events' => $event_stats['total_database_events'],
            'database_overspeed_events' => $event_stats['overspeed_db_events'],
            'overspeed_detection_rate' => $total_route_points > 0 ?
                round(($total_overspeed_events / $total_route_points) * 100, 2) : 0,
        ]
    ];
}

function statistic_data_get_multi_imei_event_breakdown(
    int $user_id,
    array $imeis,
    string $dtf,
    string $dtt
): array {
    global $ms;

    $results = [];

    if (!statistic_validate_user_id($user_id) || empty($imeis)) {
        return $results;
    }

    $placeholders = str_repeat('?,', count($imeis) - 1) . '?';

    $query = "SELECT imei,
                     type,
                     COUNT(*) as event_count
              FROM gs_user_events_data 
              WHERE user_id = ? 
              AND imei IN ($placeholders)
              AND dt_tracker BETWEEN ? AND ?
              GROUP BY imei, type
              ORDER BY imei, type";

    if ($stmt = mysqli_prepare($ms, $query)) {
        $bind_types = 'i' . str_repeat('s', count($imeis)) . 'ss';
        $bind_values = array_merge([$user_id], $imeis, [$dtf, $dtt]);

        mysqli_stmt_bind_param($stmt, $bind_types, ...$bind_values);

        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);

            while ($row = mysqli_fetch_assoc($result)) {
                $imei = $row['imei'];
                $type = $row['type'];
                $count = (int)$row['event_count'];

                if (!isset($results[$imei])) {
                    $results[$imei] = [
                        'total_events' => 0,
                        'events_by_type' => []
                    ];
                }

                $results[$imei]['events_by_type'][$type] = $count;
                $results[$imei]['total_events'] += $count;
            }
        }

        mysqli_stmt_close($stmt);
    }

    return $results;
}

function statistic_find_user_id_by_imei(string $imei): ?int
{
    global $ms;

    if (!statistic_validate_imei($imei)) {
        return null;
    }

    $imei = strtoupper($imei);

    $query = "SELECT user_objects.user_id 
              FROM gs_user_objects AS user_objects
              INNER JOIN gs_objects AS objects ON objects.imei = user_objects.imei
              WHERE user_objects.imei = ? 
              LIMIT 1";

    if ($stmt = mysqli_prepare($ms, $query)) {
        mysqli_stmt_bind_param($stmt, "s", $imei);
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);

            return $row ? (int)$row['user_id'] : null;
        }
        mysqli_stmt_close($stmt);
    }

    return null;
}

function statistic_find_objects_by_user_id(int $user_id): array
{
    global $ms;

    if (!statistic_validate_user_id($user_id)) {
        return [];
    }

    $user_id_int = (int)$user_id;
    $imei_list = [];

    $query = "SELECT DISTINCT objects.imei 
              FROM gs_objects AS objects
              INNER JOIN gs_user_objects AS user_objects ON user_objects.imei = objects.imei
              WHERE user_objects.user_id = ? 
              AND objects.imei IS NOT NULL 
              AND objects.imei != ''
              ORDER BY objects.imei ASC";

    if ($stmt = mysqli_prepare($ms, $query)) {
        mysqli_stmt_bind_param($stmt, "i", $user_id_int);
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                if (!empty($row['imei'])) {
                    $imei_list[] = $row['imei'];
                }
            }
        }
        mysqli_stmt_close($stmt);
    }

    return $imei_list;
}

function statistic_find_objects_by_user_id_with_subaccounts_(int $user_id): array
{
    global $ms;

    $imei_list = [];
    if (!statistic_validate_user_id($user_id)) {
        return $imei_list;
    }

    $query = "SELECT DISTINCT objects.imei 
              FROM gs_objects AS objects
              INNER JOIN gs_user_objects AS user_objects ON user_objects.imei = objects.imei
              LEFT JOIN gs_users AS users ON users.id = user_objects.user_id
              LEFT JOIN manager_subaccount AS managers ON managers.user_id = users.id
              WHERE (user_objects.user_id = ? 
                     OR users.manager_id = ? 
                     OR managers.manager_id = ?)
              AND objects.imei IS NOT NULL 
              AND objects.imei != ''
              ORDER BY objects.imei ASC";

    if ($stmt = mysqli_prepare($ms, $query)) {
        mysqli_stmt_bind_param($stmt, "iii", $user_id, $user_id, $user_id);
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                if (!empty($row['imei']) && statistic_validate_imei($row['imei'])) {
                    $imei_list[] = $row['imei'];
                }
            }
        }
        mysqli_stmt_close($stmt);
    }

    return $imei_list;
}

function statistic_find_objects_by_user_id_with_subaccounts(int $user_id): array
{
    global $ms;

    $objects = [];
    if (!statistic_validate_user_id($user_id)) {
        return $objects;
    }

    $query = "SELECT DISTINCT objects.imei 
              FROM gs_objects AS objects
              INNER JOIN gs_user_objects AS user_objects ON user_objects.imei = objects.imei
              LEFT JOIN gs_users AS users ON users.id = user_objects.user_id
              LEFT JOIN manager_subaccount AS managers ON managers.user_id = users.id
              WHERE (user_objects.user_id = ? 
                     OR users.manager_id = ? 
                     OR managers.manager_id = ?)
              AND objects.imei IS NOT NULL 
              AND objects.imei != ''
              ORDER BY objects.imei ASC";

    if ($stmt = mysqli_prepare($ms, $query)) {
        mysqli_stmt_bind_param($stmt, "iii", $user_id, $user_id, $user_id);
        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($result)) {
                if (!empty($row['imei']) && statistic_validate_imei($row['imei'])) {
                    $objects[] = $row['imei'];
                }
            }
        }
        mysqli_stmt_close($stmt);
    }

    $user = statistic_data_find_user_find_by_id($user_id);

    if (!empty($user['privileges']['imei'])) {
        $imei = explode(',', rtrim($user['privileges']['imei'], ','));
        if (!empty($imei) && is_array($imei)) {
            $objects = array_merge($objects, $imei);
        }
    }
    $objects = array_unique($objects);

    return $objects;
}

function statistic_data_find_user_find_by_id(int $user_id): ?array
{
    global $ms;

    $stmt = $ms->prepare("SELECT * FROM gs_users WHERE id = ? LIMIT 1");
    if (!$stmt) {
        return null;
    }

    $stmt->bind_param("i", $user_id);
    if (!$stmt->execute()) {
        return null;
    }

    $result = $stmt->get_result();
    if (!$result) {
        return null;
    }

    $user = $result->fetch_assoc();
    $stmt->close();

    if (!$user) {
        return null;
    }

    unset($user['password']);
    unset($user['password_hash']);
    unset($user['password_salt']);

    if (!empty($user['privileges']) && statistic_data_validate_json($user['privileges'])) {
        $user['privileges'] = json_decode($user['privileges'], true);
    }

    return $user;
}

function statistic_count_imei_by_user_id(int $user_id): int
{
    global $ms;

    if (!statistic_validate_user_id($user_id)) {
        return 0;
    }

    $query = "SELECT COUNT(DISTINCT objects.imei) as imei_count 
              FROM gs_objects AS objects
              INNER JOIN gs_user_objects AS user_objects ON user_objects.imei = objects.imei
              WHERE user_objects.user_id = ? 
              AND objects.imei IS NOT NULL 
              AND objects.imei != ''";

    if ($stmt = mysqli_prepare($ms, $query)) {
        mysqli_stmt_bind_param($stmt, "i", $user_id);

        if (mysqli_stmt_execute($stmt)) {
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);
            return (int)($row['imei_count'] ?? 0);
        }

        mysqli_stmt_close($stmt);
    }

    return 0;
}

function statistic_data_normalize(array $data): array
{
    return $data;
}

function statistic_data_validate_json(?string $json = null): bool
{
    if (empty($json)) {
        return false;
    }

    json_decode($json, false);
    return json_last_error() === JSON_ERROR_NONE;
}

function statistic_data_get_overspeed_summary(string $imei, string $dtf, string $dtt, float $speed_limit): ?array
{
    $full_stats = statistic_data_find_overspeed_by_imei($imei, $dtf, $dtt, $speed_limit);

    if ($full_stats === null) {
        return null;
    }

    return [
        'imei' => $full_stats['imei'],
        'period' => [
            'from' => $full_stats['date_from'],
            'to' => $full_stats['date_to'],
        ],
        'speed_limit' => $full_stats['speed_limit'],
        'total_overspeed_events' => $full_stats['statistics']['total_events'],
        'total_overspeed_duration' => $full_stats['statistics']['total_duration_formatted'],
        'highest_speed_recorded' => $full_stats['statistics']['max_speed'],
        'average_overspeed' => $full_stats['statistics']['overall_avg_speed'],
        'events_per_day' => $full_stats['statistics']['events_per_day'],
    ];
}

function statistic_data_validate_overspeed_params(
    string $imei,
    string $date_range_from,
    string $date_range_to,
    float $speed_limit
): bool {
    if (!statistic_validate_imei($imei)) {
        return false;
    }

    if (!statistic_validate_date_range($date_range_from, $date_range_to)) {
        return false;
    }

    if (!statistic_validate_speed_limit($speed_limit)) {
        return false;
    }

    $dtf_int = strtotime($date_range_from);
    $dtt_int = strtotime($date_range_to);

    if ($dtf_int === false || $dtt_int === false) {
        return false;
    }

    if (($dtt_int - $dtf_int) > (31 * 24 * 3600)) {
        return false;
    }

    return true;
}

function statistic_data_format_seconds_to_time(int $seconds): string
{
    if ($seconds < 60) {
        return $seconds . 's';
    } elseif ($seconds < 3600) {
        $minutes = floor($seconds / 60);
        $remaining_seconds = $seconds % 60;
        return sprintf('%dm %02ds', $minutes, $remaining_seconds);
    } else {
        $hours = floor($seconds / 3600);
        $remaining_minutes = floor(($seconds % 3600) / 60);
        $remaining_seconds = $seconds % 60;
        return sprintf('%dh %02dm %02ds', $hours, $remaining_minutes, $remaining_seconds);
    }
}

function statistic_data_parse_duration_to_seconds($duration): int
{
    if (is_numeric($duration)) {
        return (int)$duration;
    }

    if (is_string($duration)) {
        $parts = explode(':', $duration);
        if (count($parts) == 3) {
            return (int)$parts[0] * 3600 + (int)$parts[1] * 60 + (int)$parts[2];
        } elseif (count($parts) == 2) {
            return (int)$parts[0] * 60 + (int)$parts[1];
        }
    }

    return 0;
}

function fn_statistic_data_filters_object_matches_model(array $object, array $user_object, array $filters): bool
{
    if (empty($filters['models'])) {
        return true;
    }

    return isset($object['model']) && (string)$object['model'] === (string)$filters['models'];
}

function fn_statistic_data_filters_object_matches_region(array $object, array $user_object, array $filters): bool
{
    if (empty($filters['regions'])) {
        return true;
    }

    return isset($user_object['group_id']) && (string)$user_object['group_id'] === (string)$filters['regions'];
}

function fn_statistic_data_filters_object_matches_project(array $object, array $user_object, array $filters): bool
{
    if (empty($filters['projects'])) {
        return true;
    }

    return isset($user_object['driver_id']) && (string)$user_object['driver_id'] === (string)$filters['projects'];
}

function fn_statistic_data_filters_object_matches_department(array $object, array $user_object, array $filters): bool
{
    if (empty($filters['departments'])) {
        return true;
    }

    return isset($user_object['trailer_id']) && (string)$user_object['trailer_id'] === (string)$filters['departments'];
}

function fn_statistic_data_get_object_by_imei(string $imei): array
{
    global $ms;

    $q = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "' LIMIT 1";
    $r = mysqli_query($ms, $q);

    return mysqli_fetch_array($r, MYSQLI_ASSOC);
}

function fn_statistic_data_get_user_object_by_imei(string $imei): array
{
    global $ms;

    $q = "SELECT * FROM `gs_user_objects` WHERE `imei`='" . $imei . "' LIMIT 1";
    $r = mysqli_query($ms, $q);

    return mysqli_fetch_array($r, MYSQLI_ASSOC);
}
