<?php

session_start();
include('../init.php');
include('fn_common.php');
checkUserSession();

loadLanguage($_SESSION["language"], $_SESSION["units"]);

require_once __DIR__ . '/../tools/cache/cache.php';
require_once __DIR__ . '/../tools/user/user_data.php';

// check privileges
if ($_SESSION["privileges"] == 'subuser') {
    $user_id = $_SESSION["manager_id"];
} else {
    $user_id = $_SESSION["user_id"];
}

$get_command = isset($_GET['cmd']) ? trim($_GET['cmd']) : null;
$post_command = isset($_POST['cmd']) ? trim($_POST['cmd']) : null;

if ($post_command === 'load_events_data') {
    $result = [];

    $period = $_POST['period'];
    $dtf = $_POST['dtf'];
    $dtt = $_POST['dtt'];

    if ($period == 'today') {
        if ($_SESSION["privileges"] == 'subuser') {
            $q = "SELECT * FROM `gs_user_last_events_data` WHERE `user_id`='" . $user_id . "' AND `imei` IN (" . $_SESSION["privileges_imei"] . ")";
        } else {
            $q = "SELECT * FROM `gs_user_last_events_data` WHERE `user_id`='" . $user_id . "'";
        }
    } else {
        if ($_SESSION["privileges"] == 'subuser') {
            $q = "SELECT * FROM `gs_user_events_data` WHERE `user_id`='" . $user_id . "' AND `imei` IN (" . $_SESSION["privileges_imei"] . ")";
        } else {
            $q = "SELECT * FROM `gs_user_events_data` WHERE `user_id`='" . $user_id . "'";
        }
    }

    $q .= " AND dt_tracker BETWEEN '" . convUserUTCTimezone($dtf) . "' AND '" . convUserUTCTimezone($dtt) . "'";

    $filters = fn_dashboard_filters_normalize_request_filters($user_id, $_POST['filters'] ?? []);

    $r = mysqli_query($ms, $q);
    while ($row = mysqli_fetch_array($r, MYSQLI_ASSOC)) {

        //
        $object = fn_dashboard_get_object_by_imei($row['imei']);
        $user_object = fn_dashboard_get_user_object_by_imei($row['imei']);

        if (!$object || !$user_object) {
            continue;
        }

        $matchModel = fn_dashboard_filters_object_matches_model($object, $user_object, $filters);
        $matchRegion = fn_dashboard_filters_object_matches_region($object, $user_object, $filters);
        $matchProject = fn_dashboard_filters_object_matches_project($object, $user_object, $filters);
        $matchDepartment = fn_dashboard_filters_object_matches_department($object, $user_object, $filters);

        $criteria = strtoupper((string)($filters['criteria'] ?? 'OR'));
        $matchesAll = ($criteria === 'OR')
            ? ($matchModel || $matchRegion || $matchProject || $matchDepartment)
            : ($matchModel && $matchRegion && $matchProject && $matchDepartment);

        if (!$matchesAll) {
            continue;
        }
        //

        if (checkObjectActive($row['imei']) == true) {
            $type = $row['type'];

            if (isset($result[$type])) {
                $result[$type]['count'] += 1;
            } else {
                $result[$type] = [];
                $result[$type]['count'] = 1;

                $name = '';

                if ($type == 'sos') {
                    $name = $la['SOS'];
                } else if ($type == 'bracon') {
                    $name = $la['BRACELET_ON'];
                } else if ($type == 'bracoff') {
                    $name = $la['BRACELET_OFF'];
                } else if ($type == 'dismount') {
                    $name = $la['DISMOUNT'];
                } else if ($type == 'door') {
                    $name = $la['DOOR'];
                } else if ($type == 'mandown') {
                    $name = $la['MAN_DOWN'];
                } else if ($type == 'shock') {
                    $name = $la['SHOCK'];
                } else if ($type == 'tow') {
                    $name = $la['TOW'];
                } else if ($type == 'pwrcut') {
                    $name = $la['POWER_CUT'];
                } else if ($type == 'gpsantcut') {
                    $name = $la['GPS_ANTENNA_CUT'];
                } else if ($type == 'jamming') {
                    $name = $la['SIGNAL_JAMMING'];
                } else if ($type == 'lowdc') {
                    $name = $la['LOW_DC'];
                } else if ($type == 'lowbat') {
                    $name = $la['LOW_BATTERY'];
                } else if ($type == 'connyes') {
                    $name = $la['CONNECTION_YES'];
                } else if ($type == 'connno') {
                    $name = $la['CONNECTION_NO'];
                } else if ($type == 'gpsyes') {
                    $name = $la['GPS_YES'];
                } else if ($type == 'gpsno') {
                    $name = $la['GPS_NO'];
                } else if ($type == 'stopped') {
                    $name = $la['STOPPED'];
                } else if ($type == 'moving') {
                    $name = $la['MOVING'];
                } else if ($type == 'engidle') {
                    $name = $la['ENGINE_IDLE'];
                } else if ($type == 'overspeed') {
                    $name = $la['OVERSPEED'];
                } else if ($type == 'underspeed') {
                    $name = $la['UNDERSPEED'];
                } else if ($type == 'haccel') {
                    $name = $la['HARSH_ACCELERATION'];
                } else if ($type == 'hbrake') {
                    $name = $la['HARSH_BRAKING'];
                } else if ($type == 'hcorn') {
                    $name = $la['HARSH_CORNERING'];
                } else if ($type == 'driverch') {
                    $name = $la['DRIVER_CHANGE'];
                } else if ($type == 'trailerch') {
                    $name = $la['TRAILER_CHANGE'];
                } else if ($type == 'param') {
                    $name = $la['PARAMETER'];
                } else if ($type == 'sensor') {
                    $name = $la['SENSOR'];
                } else if ($type == 'service') {
                    $name = $la['SERVICE'];
                } else if ($type == 'dtc') {
                    $name = $la['DIAGNOSTIC_TROUBLE_CODES'];
                } else if ($type == 'route_in') {
                    $name = $la['ROUTE_IN'];
                } else if ($type == 'route_out') {
                    $name = $la['ROUTE_OUT'];
                } else if ($type == 'zone_in') {
                    $name = $la['ZONE_IN'];
                } else if ($type == 'zone_out') {
                    $name = $la['ZONE_OUT'];
                }

                $result[$type]['name'] = $name;
            }
        }
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($post_command === 'load_maintenance_data') {
    $result = [];

    if ($_SESSION["privileges"] == 'subuser') {
        $q = "SELECT gs_objects.*, gs_object_services.*
				FROM gs_objects
				INNER JOIN gs_object_services ON gs_objects.imei = gs_object_services.imei
				WHERE gs_object_services.imei IN (" . $_SESSION["privileges_imei"] . ")";
    } else {
        $q = "SELECT gs_objects.*, gs_object_services.*
				FROM gs_objects
				INNER JOIN gs_object_services ON gs_objects.imei = gs_object_services.imei
				WHERE gs_object_services.imei IN (" . getUserObjectIMEIs($user_id) . ")";
    }

    $q .= " ORDER BY gs_objects.name ASC";

    $r = mysqli_query($ms, $q);

    $filters = fn_dashboard_filters_normalize_request_filters($user_id, $_POST['filters'] ?? []);

    if ($r) {
        while ($row = mysqli_fetch_array($r, MYSQLI_ASSOC)) {

            //
            $object = fn_dashboard_get_object_by_imei($row['imei']);
            $user_object = fn_dashboard_get_user_object_by_imei($row['imei']);

            if (!$object || !$user_object) {
                continue;
            }

            $matchModel = fn_dashboard_filters_object_matches_model($object, $user_object, $filters);
            $matchRegion = fn_dashboard_filters_object_matches_region($object, $user_object, $filters);
            $matchProject = fn_dashboard_filters_object_matches_project($object, $user_object, $filters);
            $matchDepartment = fn_dashboard_filters_object_matches_department($object, $user_object, $filters);

            $criteria = strtoupper((string)($filters['criteria'] ?? 'OR'));
            $matchesAll = ($criteria === 'OR')
                ? ($matchModel || $matchRegion || $matchProject || $matchDepartment)
                : ($matchModel && $matchRegion && $matchProject && $matchDepartment);

            if (!$matchesAll) {
                continue;
            }
            //

            $service_id = $row['service_id'];
            $imei = $row['imei'];
            $object_name = getObjectName($imei);
            $name = $row['name'];

            $odometer = getObjectOdometer($imei);
            $odometer = floor(convDistanceUnits($odometer, 'km', $_SESSION["unit_distance"]));

            $odometer_left_val = 0;
            $odometer_left = '-';

            if ($row['odo'] == 'true') {
                $row['odo_interval'] = floor(convDistanceUnits($row['odo_interval'], 'km', $_SESSION["unit_distance"]));
                $row['odo_last'] = floor(convDistanceUnits($row['odo_last'], 'km', $_SESSION["unit_distance"]));

                $odo_diff = $odometer - $row['odo_last'];
                $odo_diff = $row['odo_interval'] - $odo_diff;

                $odometer_left_val = $odo_diff;

                if ($odo_diff <= 0) {
                    $odo_diff = abs($odo_diff);
                    $odometer_left = '<font color="red">' . $la["EXPIRED"] . ' (' . $odo_diff . ' ' . $la["UNIT_DISTANCE"] . ')</font>';
                } else {
                    $odometer_left = $odo_diff . ' ' . $la["UNIT_DISTANCE"];
                }
            }

            $odometer = $odometer . ' ' . $la["UNIT_DISTANCE"];

            $engine_hours = getObjectEngineHours($imei, false);

            $engine_hours_left_val = 0;
            $engine_hours_left = '-';

            if ($row['engh'] == 'true') {
                $engh_diff = $engine_hours - $row['engh_last'];
                $engh_diff = $row['engh_interval'] - $engh_diff;

                $engine_hours_left_val = $engh_diff;

                if ($engh_diff <= 0) {
                    $engh_diff = abs($engh_diff);
                    $engine_hours_left = '<font color="red">' . $la["EXPIRED"] . ' (' . $engh_diff . ' ' . $la["UNIT_H"] . ')</font>';
                } else {
                    $engine_hours_left = $engh_diff . ' ' . $la["UNIT_H"];
                }
            }

            $engine_hours = $engine_hours . ' ' . $la["UNIT_H"];

            $days_left_val = 0;
            $days_left = '-';

            if ($row['days'] == 'true') {
                $days_diff = strtotime(gmdate("Y-m-d")) - (strtotime($row['days_last']));
                $days_diff = floor($days_diff / 3600 / 24);
                $days_diff = $row['days_interval'] - $days_diff;

                $days_left_val = $days_diff;

                if ($days_diff <= 0) {
                    $days_left = abs($days_diff);
                    $days_left = '<font color="red">' . $la["EXPIRED"] . ' (' . $days_left . ' ' . $la["UNIT_D"] . ')</font>';
                } else {
                    $days_left = $days_diff;
                }
            }

            $result[] = ['object_name' => $object_name, 'name' => $name, 'odometer_left' => $odometer_left, 'engine_hours_left' => $engine_hours_left, 'days_left' => $days_left, 'odometer_left_val' => $odometer_left_val, 'engine_hours_left_val' => $engine_hours_left_val, 'days_left_val' => $days_left_val];
        }
    }

    //usort($result, function($a,$b){
    //	$c = $a['odometer_left_val'] - $b['odometer_left_val'];
    //	$c .= $a['engine_hours_left_val'] - $b['engine_hours_left_val'];
    //	$c .= $a['days_left_val'] - $b['days_left_val'];
    //	return $c;
    //});

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($post_command === 'load_tasks_data') {
    $result = [];

    $dtf = $_POST['dtf'];
    $dtt = $_POST['dtt'];

    if ($_SESSION["privileges"] == 'subuser') {
        $q = "SELECT * FROM `gs_object_tasks` WHERE `imei` IN (" . $_SESSION["privileges_imei"] . ")";
    } else {
        $q = "SELECT * FROM `gs_object_tasks` WHERE `imei` IN (" . getUserObjectIMEIs($user_id) . ")";
    }

    $q .= " AND dt_task BETWEEN '" . convUserUTCTimezone($dtf) . "' AND '" . convUserUTCTimezone($dtt) . "'";

    $filters = fn_dashboard_filters_normalize_request_filters($user_id, $_POST['filters'] ?? []);

    $r = mysqli_query($ms, $q);
    while ($row = mysqli_fetch_array($r, MYSQLI_ASSOC)) {

        //
        $object = fn_dashboard_get_object_by_imei($row['imei']);
        $user_object = fn_dashboard_get_user_object_by_imei($row['imei']);

        if (!$object || !$user_object) {
            continue;
        }

        $matchModel = fn_dashboard_filters_object_matches_model($object, $user_object, $filters);
        $matchRegion = fn_dashboard_filters_object_matches_region($object, $user_object, $filters);
        $matchProject = fn_dashboard_filters_object_matches_project($object, $user_object, $filters);
        $matchDepartment = fn_dashboard_filters_object_matches_department($object, $user_object, $filters);

        $criteria = strtoupper((string)($filters['criteria'] ?? 'OR'));
        $matchesAll = ($criteria === 'OR')
            ? ($matchModel || $matchRegion || $matchProject || $matchDepartment)
            : ($matchModel && $matchRegion && $matchProject && $matchDepartment);

        if (!$matchesAll) {
            continue;
        }
        //

        if (checkObjectActive($row['imei']) == true) {
            $status = $row['status'];

            if (isset($result[$status])) {
                $result[$status]['count'] += 1;
            } else {
                $result[$status] = [];
                $result[$status]['count'] = 1;

                $name = '';

                if ($status == 0) {
                    $name = $la['NEW'];
                } else if ($status == 1) {
                    $name = $la['IN_PROGRESS'];
                } else if ($status == 2) {
                    $name = $la['COMPLETED'];
                } else if ($status == 3) {
                    $name = $la['FAILED'];
                }

                $result[$status]['name'] = $name;
            }
        }
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($post_command === 'load_odometer_data') {
    $result = [];

    if ($_SESSION["privileges"] == 'subuser') {
        $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' AND `imei` IN (" . $_SESSION["privileges_imei"] . ") ORDER BY `imei` ASC";
    } else {
        $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' ORDER BY `imei` ASC";
    }

    $filters = fn_dashboard_filters_normalize_request_filters($user_id, $_POST['filters'] ?? []);

    $r = mysqli_query($ms, $q);
    while ($row = mysqli_fetch_array($r, MYSQLI_ASSOC)) {

        //
        $object = fn_dashboard_get_object_by_imei($row['imei']);
        $user_object = fn_dashboard_get_user_object_by_imei($row['imei']);

        if (!$object || !$user_object) {
            continue;
        }

        $matchModel = fn_dashboard_filters_object_matches_model($object, $user_object, $filters);
        $matchRegion = fn_dashboard_filters_object_matches_region($object, $user_object, $filters);
        $matchProject = fn_dashboard_filters_object_matches_project($object, $user_object, $filters);
        $matchDepartment = fn_dashboard_filters_object_matches_department($object, $user_object, $filters);

        $criteria = strtoupper((string)($filters['criteria'] ?? 'OR'));
        $matchesAll = ($criteria === 'OR')
            ? ($matchModel || $matchRegion || $matchProject || $matchDepartment)
            : ($matchModel && $matchRegion && $matchProject && $matchDepartment);

        if (!$matchesAll) {
            continue;
        }
        //

        $imei = $row['imei'];

        $q2 = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "'";
        $r2 = mysqli_query($ms, $q2);
        $row2 = mysqli_fetch_array($r2, MYSQLI_ASSOC);

        $row2['odometer'] = floor(convDistanceUnits($row2['odometer'], 'km', $_SESSION["unit_distance"]));

        if ($row2['active'] == 'true') {
            $result[] = ['name' => $row2['name'], 'odometer' => $row2['odometer']];
        }
    }

    usort($result, function ($a, $b) {
        $c = $b['odometer'] - $a['odometer'];
        return $c;
    });

    $result_top[] = [];

    if (count($result) > 10) {
        for ($i = 0; $i < 10; ++$i) {
            $result_top[] = $result[$i];
        }

        $result = $result_top;
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($post_command === 'load_mileage_data') {
    $result = [];

    $curr_dt = gmdate("Y-m-d", strtotime(convUserIDTimezone($_SESSION['user_id'], gmdate("Y-m-d H:i:s"))));

    $moved_objects = [
        'day1' => 0,
        'day2' => 0,
        'day3' => 0,
        'day4' => 0,
        'day5' => 0
    ];

    $result['mileage_dt_1'] = gmdate("m-d", strtotime($curr_dt));
    $result['mileage_dt_2'] = gmdate("m-d", strtotime($curr_dt . ' - 1 day'));
    $result['mileage_dt_3'] = gmdate("m-d", strtotime($curr_dt . ' - 2 day'));
    $result['mileage_dt_4'] = gmdate("m-d", strtotime($curr_dt . ' - 3 day'));
    $result['mileage_dt_5'] = gmdate("m-d", strtotime($curr_dt . ' - 4 day'));

    $result['mileage_1'] = 0;
    $result['mileage_2'] = 0;
    $result['mileage_3'] = 0;
    $result['mileage_4'] = 0;
    $result['mileage_5'] = 0;

    if ($_SESSION["privileges"] == 'subuser') {
        $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' AND `imei` IN (" . $_SESSION["privileges_imei"] . ") ORDER BY `imei` ASC";
    } else {
        $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' ORDER BY `imei` ASC";
    }

    $filters = fn_dashboard_filters_normalize_request_filters($user_id, $_POST['filters'] ?? []);

    $r = mysqli_query($ms, $q);
    while ($row = mysqli_fetch_array($r, MYSQLI_ASSOC)) {

        //
        $object = fn_dashboard_get_object_by_imei($row['imei']);
        $user_object = fn_dashboard_get_user_object_by_imei($row['imei']);

        if (!$object || !$user_object) {
            continue;
        }

        $matchModel = fn_dashboard_filters_object_matches_model($object, $user_object, $filters);
        $matchRegion = fn_dashboard_filters_object_matches_region($object, $user_object, $filters);
        $matchProject = fn_dashboard_filters_object_matches_project($object, $user_object, $filters);
        $matchDepartment = fn_dashboard_filters_object_matches_department($object, $user_object, $filters);

        $criteria = strtoupper((string)($filters['criteria'] ?? 'OR'));
        $matchesAll = ($criteria === 'OR')
            ? ($matchModel || $matchRegion || $matchProject || $matchDepartment)
            : ($matchModel && $matchRegion && $matchProject && $matchDepartment);

        if (!$matchesAll) {
            continue;
        }
        //

        $imei = $row['imei'];

        $q2 = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "'";
        $r2 = mysqli_query($ms, $q2);
        $row2 = mysqli_fetch_array($r2, MYSQLI_ASSOC);

        if ($row2['active'] == 'true') {
            if ($row2['mileage_1'] > 0) {
                $moved_objects['day1']++;
            }
            if ($row2['mileage_2'] > 0) {
                $moved_objects['day2']++;
            }
            if ($row2['mileage_3'] > 0) {
                $moved_objects['day3']++;
            }
            if ($row2['mileage_4'] > 0) {
                $moved_objects['day4']++;
            }
            if ($row2['mileage_5'] > 0) {
                $moved_objects['day5']++;
            }

            $result['mileage_1'] += $row2['mileage_1'];
            $result['mileage_2'] += $row2['mileage_2'];
            $result['mileage_3'] += $row2['mileage_3'];
            $result['mileage_4'] += $row2['mileage_4'];
            $result['mileage_5'] += $row2['mileage_5'];
        }
    }

    $result['mileage_1'] = floor(convDistanceUnits($result['mileage_1'], 'km', $_SESSION["unit_distance"]));
    $result['mileage_2'] = floor(convDistanceUnits($result['mileage_2'], 'km', $_SESSION["unit_distance"]));
    $result['mileage_3'] = floor(convDistanceUnits($result['mileage_3'], 'km', $_SESSION["unit_distance"]));
    $result['mileage_4'] = floor(convDistanceUnits($result['mileage_4'], 'km', $_SESSION["unit_distance"]));
    $result['mileage_5'] = floor(convDistanceUnits($result['mileage_5'], 'km', $_SESSION["unit_distance"]));

    $result['mileage_dt_1'] = $result['mileage_dt_1'] . ' (' . $moved_objects['day1'] . ')';
    $result['mileage_dt_2'] = $result['mileage_dt_2'] . ' (' . $moved_objects['day2'] . ')';
    $result['mileage_dt_3'] = $result['mileage_dt_3'] . ' (' . $moved_objects['day3'] . ')';
    $result['mileage_dt_4'] = $result['mileage_dt_4'] . ' (' . $moved_objects['day4'] . ')';
    $result['mileage_dt_5'] = $result['mileage_dt_5'] . ' (' . $moved_objects['day5'] . ')';

    if (($result['mileage_1'] == 0) && ($result['mileage_2'] == 0) && ($result['mileage_3'] == 0) && ($result['mileage_4'] == 0) && ($result['mileage_5'] == 0)) {
        $result = [];
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

// Moon, #1625
if (!defined('CHECK_SUB_ACCOUNT_PERMISSIONS')) {
    define('CHECK_SUB_ACCOUNT_PERMISSIONS', false);
}

if ($post_command === 'load_objects_data') {
    if (!empty($_SESSION["privileges_imei"]) && !empty($_SESSION["privileges"]) && $_SESSION["privileges"] === 'subuser' && CHECK_SUB_ACCOUNT_PERMISSIONS) {
        $q = "SELECT o.*
              FROM `gs_user_objects` uo
              INNER JOIN `gs_objects` o ON o.`imei` = uo.`imei`
              WHERE uo.`user_id`='" . $user_id . "'
                AND uo.`imei` IN (" . $_SESSION["privileges_imei"] . ")
                AND o.`active`='true'
              ORDER BY o.`imei` ASC";
    } else {
        $q = "SELECT o.*
              FROM `gs_user_objects` uo
              INNER JOIN `gs_objects` o ON o.`imei` = uo.`imei`
              WHERE uo.`user_id`='" . $user_id . "'
                AND o.`active`='true'
              ORDER BY o.`imei` ASC";
    }

    $r = mysqli_query($ms, $q);

    $result = [];

    $filters = fn_dashboard_filters_normalize_request_filters($user_id, $_POST['filters'] ?? []);

    while ($row2 = mysqli_fetch_array($r, MYSQLI_ASSOC)) {
        if ($row2['active'] !== 'true') {
            continue;
        }

        //
        $object = fn_dashboard_get_object_by_imei($row2['imei']);
        $user_object = fn_dashboard_get_user_object_by_imei($row2['imei']);

        if (!$object || !$user_object) {
            continue;
        }

        $matchModel = fn_dashboard_filters_object_matches_model($object, $user_object, $filters);
        $matchRegion = fn_dashboard_filters_object_matches_region($object, $user_object, $filters);
        $matchProject = fn_dashboard_filters_object_matches_project($object, $user_object, $filters);
        $matchDepartment = fn_dashboard_filters_object_matches_department($object, $user_object, $filters);

        $criteria = strtoupper((string)($filters['criteria'] ?? 'OR'));
        $matchesAll = ($criteria === 'OR')
            ? ($matchModel || $matchRegion || $matchProject || $matchDepartment)
            : ($matchModel && $matchRegion && $matchProject && $matchDepartment);

        if (!$matchesAll) {
            continue;
        }
        //

        $imei = $row2['imei'];

        $result[$imei] = [];
        $result[$imei]['v'] = true;
        $result[$imei]['f'] = false;
        $result[$imei]['s'] = false;
        $result[$imei]['evt'] = false;
        $result[$imei]['evtac'] = false;
        $result[$imei]['evtohc'] = false;
        $result[$imei]['a'] = '';
        $result[$imei]['l'] = [];
        $result[$imei]['d'] = [];
        $result[$imei]['lif'] = '';

        $dt_server = $row2['dt_server'];
        $dt_tracker = $row2['dt_tracker'];
        $lat = $row2['lat'];
        $lng = $row2['lng'];
        $altitude = $row2['altitude'];
        $angle = $row2['angle'];
        $speed = $row2['speed'];
        $params = json_decode($row2['params'], true);

        $speed = convSpeedUnits($speed, 'km', $_SESSION["unit_distance"]);
        $altitude = convAltitudeUnits($altitude, 'km', $_SESSION["unit_distance"]);

        // status
        $result[$imei]['status'] = false;

        $result[$imei]['ststr'] = '';

        $dt_last_stop = strtotime($row2['dt_last_stop']);
        $dt_last_idle = strtotime($row2['dt_last_idle']);
        $dt_last_move = strtotime($row2['dt_last_move']);

        if (($dt_last_stop > 0) || ($dt_last_move > 0)) {
            if ($dt_last_stop >= $dt_last_move) {
                $result[$imei]['status'] = 'stopped';
            } else {
                $result[$imei]['status'] = 'moving';
            }

            if (($dt_last_stop <= $dt_last_idle) && ($dt_last_move <= $dt_last_idle)) {
                $result[$imei]['status'] = 'idle';
            }
        }

        // protocol
        $result[$imei]['p'] = $row2['protocol'];

        // connection/loc valid check
        $dt_now = gmdate("Y-m-d H:i:s");
        $dt_difference = strtotime($dt_now) - strtotime($dt_server);
        if ($dt_difference < $gsValues['CONNECTION_TIMEOUT'] * 60) {
            $loc_valid = $row2['loc_valid'];

            if ($loc_valid == 1) {
                $conn = 2;
            } else {
                $conn = 1;
            }
        } else {
            // offline status
            if (strtotime($dt_server) > 0) {
                $result[$imei]['status'] = 'offline';
            }

            $conn = 0;
            $speed = 0;
        }

        $result[$imei]['cn'] = $conn;

        // location data
        if (($lat != 0) && ($lng != 0)) {
            $result[$imei]['d'][] = [
                convUserTimezone($dt_server),
                convUserTimezone($dt_tracker),
                $lat,
                $lng,
                $altitude,
                $angle,
                $speed,
                $params
            ];
        }

        // odometer and engine_hours
        $odometer = floor(convDistanceUnits($row2['odometer'], 'km', $_SESSION["unit_distance"]));
        $engine_hours = floor($row2['engine_hours'] / 60 / 60);

        $result[$imei]['o'] = $odometer;
        $result[$imei]['eh'] = $row2['engine_hours']; // we do not use conversion, because we need engine hours in seconds

        // service
        $result[$imei]['sr'] = [];

        /**
        $q3 = "SELECT * FROM `gs_object_services` WHERE `imei`='" . $imei . "' ORDER BY name asc";
        $r3 = mysqli_query($ms, $q3);
        */

        /*
        while ($row3 = mysqli_fetch_array($r3, MYSQLI_ASSOC)) {
            $left_arr = [];
            $expired_arr = [];

            if ($row3['odo'] == 'true') {
                $row3['odo_interval'] = floor(convDistanceUnits($row3['odo_interval'], 'km', $_SESSION["unit_distance"]));
                $row3['odo_last'] = floor(convDistanceUnits($row3['odo_last'], 'km', $_SESSION["unit_distance"]));

                $odo_diff = $odometer - $row3['odo_last'];
                $odo_diff = $row3['odo_interval'] - $odo_diff;

                if ($odo_diff <= 0) {
                    $expired_arr[] = abs($odo_diff) . ' ' . $la["UNIT_DISTANCE"];
                } else {
                    $left_arr[] = $odo_diff . ' ' . $la["UNIT_DISTANCE"];
                }
            }

            if ($row3['engh'] == 'true') {
                $engh_diff = $engine_hours - $row3['engh_last'];
                $engh_diff = $row3['engh_interval'] - $engh_diff;

                if ($engh_diff <= 0) {
                    $expired_arr[] = abs($engh_diff) . ' ' . $la["UNIT_H"];
                } else {
                    $left_arr[] = $engh_diff . ' ' . $la["UNIT_H"];
                }
            }

            if ($row3['days'] == 'true') {
                $days_diff = strtotime(gmdate("M d Y ")) - (strtotime($row3['days_last']));
                $days_diff = floor($days_diff / 3600 / 24);
                $days_diff = $row3['days_interval'] - $days_diff;

                if ($days_diff <= 0) {
                    $expired_arr[] = abs($days_diff) . ' ' . $la["UNIT_D"];
                } else {
                    $left_arr[] = $days_diff . ' ' . $la["UNIT_D"];
                }
            }

            $status = '';

            if (count($left_arr) > 0) {
                $status = $la["LEFT"] . ' (' . implode(", ", $left_arr) . ')';
            }

            if (count($expired_arr) > 0) {
                $status = '<font color="red">' . $la["EXPIRED"] . ' (' . implode(", ", $expired_arr) . ')</font>';
            }

            if ($status != '') {
                $result[$imei]['sr'][] = ['name' => $row3['name'], 'data_list' => $row3['data_list'], 'popup' => $row3['popup'], 'status' => $status];
            }
        }
        */

        // last image file
        $result[$imei]['lif'] = $row2['last_img_file'];
    }

    mysqli_close($ms);

    ob_start();
    header('Content-type: application/json');
    echo json_encode($result);
    header("Connection: close");
    header("Content-length: " . (string)ob_get_length());
    ob_end_flush();
    die;
}

if ($get_command === 'load_filters_data') {
    $response = [];

    $normalize_filter_items = static function ($items): array {
        $filtered = [];
        $seenNames = [];
        foreach ($items as $item) {
            $name = isset($item['name']) ? trim((string)$item['name']) : '';
            if (empty($name) || isset($seenNames[$name])) {
                continue;
            }
            $seenNames[$name] = true;
            $filtered[] = $item;
        }
        return $filtered;
    };

    $identifier = md5(json_encode([
        'user_id' => $user_id,
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $cache_key = cache_build_cache_key(
        'dashboard_filters',
        [
            'identifier' => $identifier,
        ],
    );
    $cache_data = cache_get_cache($cache_key);
    if (!$cache_data) {
        $models = user_data_get_user_models($user_id);
        $cache_data['models'] = $normalize_filter_items($models);

        $regions = user_data_get_user_regions($user_id);
        $cache_data['regions'] = $normalize_filter_items($regions);

        $projects = user_data_get_user_projects($user_id);
        $cache_data['projects'] = $normalize_filter_items($projects);

        $departments = user_data_get_user_departments($user_id);
        $cache_data['departments'] = $normalize_filter_items($departments);

        $criteria = user_data_get_user_criteria($user_id);
        $cache_data['criteria'] = $normalize_filter_items($criteria);

        cache_set_cache(
            $cache_key,
            $cache_data,
            60 * 5,
            cache_build_cache_tags(['dashboard_filters']),
        );
    }

    $response = $cache_data;

    header('HTTP/1.1 200 OK');
    header('Content-Type: application/json');
    echo json_encode($response, JSON_THROW_ON_ERROR);
    exit(0);
}

/**
 * @throws JsonException
 */
function fn_dashboard_filters_normalize_request_filters(int $user_id, $raw): array
{
    global $ms;

    $get_request_filter = static function ($arr, $key) {
        return is_array($arr) && !empty($arr[$key]) ? $arr[$key] : null;
    };

    if (is_string($raw)) {
        $normalized = json_decode(stripslashes($raw), true, 512, JSON_THROW_ON_ERROR);
    } else {
        $normalized = $raw;
    }

    $identifier = md5(json_encode([
        'user_id' => $user_id,
        'normalized' => $normalized,
    ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $cache_key = cache_build_cache_key(
        'statistic_filters',
        [
            'identifier' => $identifier,
        ],
    );
    $cache_data = cache_get_cache($cache_key);
    if (!$cache_data) {
        $models = $get_request_filter($normalized, 'models');
        $regions = $get_request_filter($normalized, 'regions');
        $projects = $get_request_filter($normalized, 'projects');
        $departments = $get_request_filter($normalized, 'departments');
        $criteria = $get_request_filter($normalized, 'criteria');

        $filters = [
            'models' => $models,
            'regions' => $regions,
            'projects' => $projects,
            'departments' => $departments,
            'criteria' => !empty($criteria) ? $criteria : 'OR',
        ];

        if (!empty($filters['models'])) {
            $query = "SELECT imei, model FROM gs_objects WHERE imei='" . $filters['models'] . "' LIMIT 1";
            $object = mysqli_fetch_array(mysqli_query($ms, $query), MYSQLI_ASSOC);
            if (!empty($object['model'])) {
                $filters['models'] = $object['model'];
            }
        }

        $cache_data = $filters;

        cache_set_cache(
            $cache_key,
            $cache_data,
            60 * 5,
            cache_build_cache_tags(['statistic_filters']),
        );
    }

    return $cache_data;
}

function fn_dashboard_filters_object_matches_model(array $object, array $user_object, array $filters): bool
{
    if (empty($filters['models'])) {
        return true;
    }

    return isset($object['model']) && (string)$object['model'] === (string)$filters['models'];
}

function fn_dashboard_filters_object_matches_region(array $object, array $user_object, array $filters): bool
{
    if (empty($filters['regions'])) {
        return true;
    }

    return isset($user_object['group_id']) && (string)$user_object['group_id'] === (string)$filters['regions'];
}

function fn_dashboard_filters_object_matches_project(array $object, array $user_object, array $filters): bool
{
    if (empty($filters['projects'])) {
        return true;
    }

    return isset($user_object['driver_id']) && (string)$user_object['driver_id'] === (string)$filters['projects'];
}

function fn_dashboard_filters_object_matches_department(array $object, array $user_object, array $filters): bool
{
    if (empty($filters['departments'])) {
        return true;
    }

    return isset($user_object['trailer_id']) && (string)$user_object['trailer_id'] === (string)$filters['departments'];
}

function fn_dashboard_get_object_by_imei(string $imei): array
{
    global $ms;

    $cache_key = cache_build_cache_key(
        'objects',
        [
            'identifier' => md5(serialize($imei)),
        ],
    );
    $cache_data = cache_get_cache($cache_key);
    if (!$cache_data) {
        $q = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "' LIMIT 1";
        $r = mysqli_query($ms, $q);

        $cache_data = mysqli_fetch_array($r, MYSQLI_ASSOC);

        cache_set_cache(
            $cache_key,
            $cache_data,
            60 * 30,
            cache_build_cache_tags(['objects']),
        );
    }

    return $cache_data;
}

function fn_dashboard_get_user_object_by_imei(string $imei): array
{
    global $ms;

    $cache_key = cache_build_cache_key(
        'user_objects',
        [
            'identifier' => md5(serialize($imei)),
        ],
    );
    $cache_data = cache_get_cache($cache_key);
    if (!$cache_data) {
        $q = "SELECT * FROM `gs_user_objects` WHERE `imei`='" . $imei . "' LIMIT 1";
        $r = mysqli_query($ms, $q);

        $cache_data = mysqli_fetch_array($r, MYSQLI_ASSOC);

        cache_set_cache(
            $cache_key,
            $cache_data,
            60 * 30,
            cache_build_cache_tags(['user_objects']),
        );
    }

    return $cache_data;
}
