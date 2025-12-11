<?php

session_start();
include('../init.php');
include('fn_common.php');
checkUserSession();
loadLanguage($_SESSION["language"], $_SESSION["units"]);

require_once __DIR__ . '/../tools/cache/cache.php';

// Moon, #1625
if (!defined('CHECK_SUB_ACCOUNT_PERMISSIONS')) {
    define('CHECK_SUB_ACCOUNT_PERMISSIONS', false);
}

// check privileges
if ($_SESSION["privileges"] == 'subuser') {
    $user_id = $_SESSION["manager_id"];
} else {
    $user_id = $_SESSION["user_id"];
}

global $la;

$get_command = isset($_GET['cmd']) ? trim($_GET['cmd']) : null;
$post_command = isset($_POST['cmd']) ? trim($_POST['cmd']) : null;

if ($get_command === 'load_object_list_all') {
    $page = $_GET['page']; // get the requested page
    $limit = $_GET['rows']; // get how many rows we want to have into the grid
    $sidx = $_GET['sidx']; // get index row - i.e. user click to sort
    $sord = $_GET['sord']; // get the direction
    if (!empty($_GET['s'])) {
        $search = caseToUpper(strip_tags(trim($_GET['s'])));
    } else {
        $search = '';
    }

    if (!$sidx) $sidx = 1;

    // check privileges
    if ($_SESSION["privileges"] == 'subuser' || key_exists("mid", $_SESSION)) // new edit subuser
    {
        if (getUserData($user_id)["manager_id"]) {
            $q = "SELECT gs_objects.*, gs_user_objects.* , gs_user_object_groups.*
				FROM gs_objects
				INNER JOIN gs_user_objects ON gs_objects.imei = gs_user_objects.imei
				LEFT JOIN gs_user_object_groups ON gs_user_objects.group_id = gs_user_object_groups.group_id
				WHERE gs_user_objects.user_id='" . getUserData($user_id)["manager_id"] . "' AND gs_user_objects.imei IN (" . $_SESSION["privileges_imei"] . ")";
        } else {
            $q = "SELECT gs_objects.*, gs_user_objects.* , gs_user_object_groups.*
					FROM gs_objects
					INNER JOIN gs_user_objects ON gs_objects.imei = gs_user_objects.imei
					LEFT JOIN gs_user_object_groups ON gs_user_objects.group_id = gs_user_object_groups.group_id
					WHERE gs_user_objects.user_id='" . $user_id . "' AND gs_user_objects.imei IN (" . $_SESSION["privileges_imei"] . ")";
        }
    } else {
        $q = "SELECT gs_objects.*, gs_user_objects.* , gs_user_object_groups.*
					FROM gs_objects
					INNER JOIN gs_user_objects ON gs_objects.imei = gs_user_objects.imei
					LEFT JOIN gs_user_object_groups ON gs_user_objects.group_id = gs_user_object_groups.group_id
					WHERE gs_user_objects.user_id='" . $user_id . "'";
    }

    if ($search != '') {
        $q .= " AND (UPPER(gs_objects.imei) LIKE '%$search%' OR UPPER(gs_objects.name) LIKE '%$search%')";
    }

    $r = mysqli_query($ms, $q);
    if ($r) {
        $count = mysqli_num_rows($r);
    } else {
        $count = 0;
    }

    if ($count > 0) {
        $total_pages = ceil($count / $limit);
    } else {
        $total_pages = 1;
    }

    if ($page > $total_pages) $page = $total_pages;
    $start = $limit * $page - $limit; // do not put $limit*($page - 1)

    // prevent injection attacks
    if (!isMySQLOrderByValid($sidx, $sord)) {
        die;
    }

    if (!isMySQLLimitValid($start, $limit)) {
        die;
    }

    $q .= " ORDER BY $sidx $sord LIMIT $start, $limit";
    $r = mysqli_query($ms, $q);

    $response = new stdClass();
    $response->page = $page;
    $response->total = $total_pages;
    $response->records = $count;

    if ($r) {
        $i = 1;
        $response->rows[0]['id'] = 111111;
        $response->rows[0]['cell'] = ['name', 'imei', ' time server'];
        while ($row = mysqli_fetch_array($r, MYSQLI_ASSOC)) {
            $imei = $row['imei'];

            // $group_name = $row['group_name'];

            // if ($group_name != '')
            // {
            // 	$group_name = '<a href="#" onclick="settingsObjectGroupProperties(\''.$row['group_id'].'\');" title="Edit">'.$group_name.'</a>';
            // }

            // $object_expire_dt = '';

            // if ($row['active'] == 'true')
            // {
            // 	$active = '<img src="theme/images/tick-green.svg" />';

            // 	if ($row['object_expire'] == 'true')
            // 	{
            // 		$object_expire_dt = $row['object_expire_dt'];
            // 	}
            // }
            // else
            // {
            // 	$active = '<img src="theme/images/remove-red.svg" style="width:12px;" />';

            // 	if ($row['object_expire'] == 'true')
            // 	{
            // 		if ($_SESSION["billing"] == true)
            // 		{
            // 			$object_expire_dt = '<a href="#" onclick="billingOpen();">'.$la['ACTIVATE'].'</a>';
            // 		}
            // 		else
            // 		{
            // 			$object_expire_dt = $row['object_expire_dt'];
            // 		}
            // 	}
            // }

            // set modify buttons
            // $modify = '<a href="#" onclick="settingsObjectEdit(\''.$imei.'\');" title="'.$la['EDIT'].'"><img src="theme/images/edit.svg" /></a>';
            // $modify .= '<a href="#" onclick="settingsObjectDuplicate(\''.$imei.'\');" title="'.$la['DUPLICATE'].'"><img src="theme/images/copy.svg" /></a>';
            // $modify .= '<a href="#" onclick="settingsObjectClearHistory(\''.$imei.'\');" title="'.$la['CLEAR_HISTORY'].'"><img src="theme/images/erase.svg" /></a>';
            // $modify .= '<a href="#" onclick="settingsObjectDelete(\''.$imei.'\');" title="'.$la['DELETE'].'"><img src="theme/images/remove3.svg" /></a>';

            // set row
            $response->rows[$i]['id'] = $imei;
            $response->rows[$i]['cell'] = [$row['name'], $imei, $row['dt_server']/*,$modify*/];
            // $response[$i] = array($row['name'],$imei,$row['dt_server']/*,$modify*/);
            $i++;
        }
    }

    header('Content-type: application/json');
    echo json_encode($response);
    die;
}

if ($get_command === 'load_wasl_logs') {
    global $ms;

    $rootUser = getRootUser($_SESSION["user_id"])['id'];

    $imei = $_GET['imei'];
    $from = $_GET['from'] ?? null;
    $to = $_GET['to'] ?? null;

    $q = "SELECT imei FROM gs_user_objects WHERE user_id='" . $rootUser . "' AND imei = '" . $imei . "'";
    $r = mysqli_query($ms, $q);

    if (!mysqli_num_rows($r)) {
        echo "NO_ACCESS_TO_THIS_OBJECT";
        exit;
    }

    $q = "SELECT * FROM wasl_logs WHERE imei = '" . $imei . "'";

    if (!is_null($from)) {
        $q .= " AND date >= '" . $from . "'";
    }

    if (!is_null($to)) {
        $q .= " AND date <= '" . $to . "'";
    }

    $q .= " ORDER BY date DESC LIMIT 50";

    $rows = [];

    $r = mysqli_query($ms, $q);

    while ($row = mysqli_fetch_array($r, MYSQLI_ASSOC)) {
        $rows[] = [
            "date" => $row['date'],
            "state" => $row['state'],
            "request_body" => stripslashes($row['request_body']),
            "response_code" => $row['response_code'],
            "response_body" => stripslashes($row['response_body']),
        ];
    }

    $content = json_encode($rows, JSON_THROW_ON_ERROR);

    header('HTTP/1.1 200 OK');
    header('Content-Type: application/json');
    echo $content;
    exit(0);
}

if ($get_command === 'get_dropdown_fields') {
    $fields = getDropdownFields($_SESSION["user_id"], $_GET['key'], $_GET['value']);

    echo json_encode($fields);
}

if ($post_command === 'add_dropdown_field') {
    addDropdownField($_SESSION["user_id"], $_POST['key'], $_POST['value'], $_POST['imeis']);

    echo "OK";
}

if ($post_command === 'delete_dropdown_field') {
    $fields = deleteDropdownField($_SESSION["user_id"], $_POST['key'], $_POST['value']);

    echo "OK";
}

if ($post_command === 'update_dropdown_field') {
    $fields = updateDropdownField($_SESSION["user_id"], $_POST['value'], $_POST['id'], $_POST['imeis']);

    echo "OK";
}

if ($post_command === 'delete_dropdown_field_by_id') {
    $fields = deleteDropdownFieldById($_SESSION["user_id"], $_POST['id']);

    echo "OK";
}

if ($get_command === 'get_all_dropdown_field') {
    $fields = getAllDropdownField($_SESSION["user_id"], $_GET['key']);


    header('Content-type: application/json');
    echo json_encode($fields);
}

if ($get_command === 'load_online_object_list') {
    //$page = $_GET['page']; // get the requested page
    //$limit = $_GET['rows']; // get how many rows we want to have into the grid
    //$sidx = $_GET['sidx']; // get index row - i.e. user click to sort
    //$sord = $_GET['sord']; // get the direction
    if (!empty($_GET['s'])) {
        $search = caseToUpper(strip_tags(trim($_GET['s'])));
    } else {
        $search = '';
    }

    //if(!$sidx) $sidx =1;

    // check privileges
    if (($_SESSION["privileges"] == 'subuser' && CHECK_SUB_ACCOUNT_PERMISSIONS) || key_exists("mid", $_SESSION)) // new edit subuser
    {
        $q = "SELECT gs_objects.*, gs_user_objects.* , gs_user_object_groups.*
					FROM gs_objects
					INNER JOIN gs_user_objects ON gs_objects.imei = gs_user_objects.imei
					LEFT JOIN gs_user_object_groups ON gs_user_objects.group_id = gs_user_object_groups.group_id
					WHERE gs_user_objects.user_id='" . $user_id . "' AND gs_user_objects.imei IN (" . $_SESSION["privileges_imei"] . ")";
    } else {
        $q = "SELECT gs_objects.*, gs_user_objects.* , gs_user_object_groups.*
					FROM gs_objects
					INNER JOIN gs_user_objects ON gs_objects.imei = gs_user_objects.imei
					LEFT JOIN gs_user_object_groups ON gs_user_objects.group_id = gs_user_object_groups.group_id
					WHERE gs_user_objects.user_id='" . $user_id . "'";
    }

    if ($search != '') {
        $q .= " AND (UPPER(gs_objects.imei) LIKE '%$search%' OR UPPER(gs_objects.name) LIKE '%$search%')";
    }

    $r = mysqli_query($ms, $q);
    // if ($r)
    // {
    // 	$count = mysqli_num_rows($r);
    // }
    // else
    // {
    // 	$count = 0;
    // }

    // if ($count > 0)
    // {
    // 	$total_pages = ceil($count/$limit);
    // }
    // else
    // {
    // 	$total_pages = 1;
    // }

    // if ($page > $total_pages) $page=$total_pages;
    // $start = $limit*$page - $limit; // do not put $limit*($page - 1)

    // prevent injection attacks
    // if (!isMySQLOrderByValid($sidx, $sord))
    // {
    // 	die;
    // }

    // if (!isMySQLLimitValid($start, $limit))
    // {
    // 	die;
    // }

    //$q .= " ORDER BY $sidx $sord LIMIT $start, $limit";
    //$r = mysqli_query($ms, $q);

    $response = new stdClass();
    //$response->page = $page;
    //$response->total = $total_pages;
    //$response->records = $count;

    if ($r) {
        $i = 1;
        $response->rows[0]['id'] = 111111;
        $response->rows[0]['cell'] = ['name', 'imei', ' status'];
        while ($row = mysqli_fetch_array($r, MYSQLI_ASSOC)) {
            $imei = $row['imei'];

            // $q2 = "SELECT * FROM `gs_objects` WHERE `imei`='".$imei."'";
            // $r2 = mysqli_query($ms, $q2);
            // $row2 = mysqli_fetch_array($r2);

            if ($row['active'] == 'true') {
                $status = '';
                $dt_last_stop = strtotime($row['dt_last_stop']);
                $dt_last_idle = strtotime($row['dt_last_idle']);
                $dt_last_move = strtotime($row['dt_last_move']);
                if (($dt_last_stop > 0) || ($dt_last_move > 0)) {
                    // stopped and moving
                    if ($dt_last_stop >= $dt_last_move) {
                        $status = 'Stopped';
                    } else {
                        $status = 'Moving';
                    }
                    // idle
                    if (($dt_last_stop <= $dt_last_idle) && ($dt_last_move <= $dt_last_idle)) {
                        $status = 'Engine idle';
                    }
                }

                $dt_server = $row['dt_server'];
                // connection/loc valid check
                $dt_now = gmdate("Y-m-d H:i:s");
                $dt_difference = strtotime($dt_now) - strtotime($dt_server);
                if ($dt_difference < $gsValues['CONNECTION_TIMEOUT'] * 60) {
                    // $loc_valid = $row2['loc_valid'];

                    // if ($loc_valid == 1)
                    // {
                    // 	$conn = 2;
                    // }
                    // else
                    // {
                    // 	$conn = 1;
                    // }
                } else {
                    // offline status
                    if (strtotime($dt_server) > 0) {
                        $status = 'off';
                    }

                    // $conn = 0;
                    // $speed = 0;
                }

                if ($status == 'Stopped' || $status == 'Moving' || $status == 'Engine idle') {
                    //$imei = $row['imei'];

                    // $group_name = $row['group_name'];

                    // if ($group_name != '')
                    // {
                    // 	$group_name = '<a href="#" onclick="settingsObjectGroupProperties(\''.$row['group_id'].'\');" title="Edit">'.$group_name.'</a>';
                    // }

                    $object_expire_dt = '';

                    // if ($row['active'] == 'true')
                    // {
                    // 	$active = '<img src="theme/images/tick-green.svg" />';

                    if ($row['object_expire'] == 'true') {
                        $object_expire_dt = $row['object_expire_dt'];
                    }
                    // }
                    // else
                    // {
                    // 	$active = '<img src="theme/images/remove-red.svg" style="width:12px;" />';

                    // if ($row2['object_expire'] == 'true')
                    // {
                    // 	if ($_SESSION["billing"] == true)
                    // 	{
                    // 		$object_expire_dt = '<a href="#" onclick="billingOpen();">'.$la['ACTIVATE'].'</a>';
                    // 	}
                    // 	else
                    // 	{
                    // 		$object_expire_dt = $row['object_expire_dt'];
                    // 	}
                    // }
                    //}

                    // set modify buttons
                    // $modify = '<a href="#" onclick="settingsObjectEdit(\''.$imei.'\');" title="'.$la['EDIT'].'"><img src="theme/images/edit.svg" /></a>';
                    // $modify .= '<a href="#" onclick="settingsObjectDuplicate(\''.$imei.'\');" title="'.$la['DUPLICATE'].'"><img src="theme/images/copy.svg" /></a>';
                    // $modify .= '<a href="#" onclick="settingsObjectClearHistory(\''.$imei.'\');" title="'.$la['CLEAR_HISTORY'].'"><img src="theme/images/erase.svg" /></a>';
                    // $modify .= '<a href="#" onclick="settingsObjectDelete(\''.$imei.'\');" title="'.$la['DELETE'].'"><img src="theme/images/remove3.svg" /></a>';

                    // set row
                    $response->rows[$i]['id'] = $imei;
                    $response->rows[$i]['cell'] = [$row['name'], $imei,/*$group_name,$active,*/
                        $status/*,$modify*/];
                    $i++;
                }
            }
        }
    }
    header('Content-type: application/json');
    echo json_encode($response);
    die;
}

if ($get_command === 'load_problem_object_list') {
    if (!empty($_GET['s'])) {
        $search = caseToUpper(strip_tags(trim($_GET['s'])));
    } else {
        $search = '';
    }

    //if(!$sidx) $sidx =1;

    // check privileges
    if (($_SESSION["privileges"] == 'subuser' && CHECK_SUB_ACCOUNT_PERMISSIONS) || key_exists("mid", $_SESSION)) // new edit subuser
    {
        $q = "SELECT gs_objects.*, gs_user_objects.* , gs_user_object_groups.*
					FROM gs_objects
					INNER JOIN gs_user_objects ON gs_objects.imei = gs_user_objects.imei
					LEFT JOIN gs_user_object_groups ON gs_user_objects.group_id = gs_user_object_groups.group_id
					WHERE gs_user_objects.user_id='" . $user_id . "' AND gs_user_objects.imei IN (" . $_SESSION["privileges_imei"] . ")";
    } else {
        $q = "SELECT gs_objects.*, gs_user_objects.* , gs_user_object_groups.*
					FROM gs_objects
					INNER JOIN gs_user_objects ON gs_objects.imei = gs_user_objects.imei
					LEFT JOIN gs_user_object_groups ON gs_user_objects.group_id = gs_user_object_groups.group_id
					WHERE gs_user_objects.user_id='" . $user_id . "'";
    }

    if ($search != '') {
        $q .= " AND (UPPER(gs_objects.imei) LIKE '%$search%' OR UPPER(gs_objects.name) LIKE '%$search%')";
    }

    $r = mysqli_query($ms, $q);

    $response = new stdClass();

    if ($r) {
        $i = 1;
        $response->rows[0]['id'] = 111111;
        $response->rows[0]['cell'] = ['name', 'imei', 'problem status'];
        while ($row = mysqli_fetch_array($r, MYSQLI_ASSOC)) {
            $imei = $row['imei'];

            if ($row['active'] == 'true') {
                $status = false;
                $problem_status = '';
                $conn = 0;
                $dt_last_stop = strtotime($row['dt_last_stop']);
                $dt_last_idle = strtotime($row['dt_last_idle']);
                $dt_last_move = strtotime($row['dt_last_move']);
                if (($dt_last_stop > 0) || ($dt_last_move > 0)) {
                    // stopped and moving
                    if ($dt_last_stop >= $dt_last_move) {
                        $status = 's';
                    } else {
                        $status = 'm';
                    }
                    // idle
                    if (($dt_last_stop <= $dt_last_idle) && ($dt_last_move <= $dt_last_idle)) {
                        $status = 'i';
                    }
                }
                $dt_server = $row['dt_server'];
                // connection/loc valid check
                $dt_now = gmdate("Y-m-d H:i:s");
                $dt_difference = strtotime($dt_now) - strtotime($dt_server);
                if ($dt_difference < $gsValues['CONNECTION_TIMEOUT'] * 60) {
                    $loc_valid = $row['loc_valid'];

                    if ($loc_valid == 1) {
                        $conn = 2;
                    } else {
                        $conn = 1;
                    }
                } else {
                    // offline status
                    if (strtotime($dt_server) > 0) {
                        $status = 'off';
                    }
                    $conn = 0;
                }
                if ($status == false || $status == 'off') {
                    if ($status == 'off') {
                        $problem_status = 'offline';
                    } else {
                        $problem_status = 'No data has been received';
                    }
                    $object_expire_dt = '';
                    if ($row['object_expire'] == 'true') {
                        $object_expire_dt = $row['object_expire_dt'];
                    }

                    $path = '';

                    $ConnectionIcon = '';
                    switch ($conn) {
                        case 0:
                            $ConnectionIcon = '<img src="' . $path . 'theme/images/connection-no.svg" style="width: 16px;" title="' . (!empty($la['CONNECTION_NO_GPS_NO']) ? $la['CONNECTION_NO_GPS_NO'] : '') . '"/>';
                            break;
                        case 1:
                            $ConnectionIcon = '<img src="' . $path . 'theme/images/connection-gsm.svg" style="width: 16px;" title="' . (!empty($la['CONNECTION_YES_GPS_NO']) ? $la['CONNECTION_YES_GPS_NO'] : '') . '"/>';
                            break;
                        case 2:
                            $ConnectionIcon = '<img src="' . $path . 'theme/images/connection-gsm-gps.svg" style="width: 16px;" title="' . (!empty($la['CONNECTION_YES_GPS_YES']) ? $la['CONNECTION_YES_GPS_YES'] : '') . '"/>';
                            break;
                    }

                    $problem_status .= '  ' . $ConnectionIcon;
                    // set row
                    $response->rows[$i]['id'] = $imei;
                    $response->rows[$i]['cell'] = [$row['name'], $imei,/*$group_name,$active,*/
                        $problem_status/*,$modify*/];
                    $i++;
                }
            }
        }
    }
    header('Content-type: application/json');
    echo json_encode($response);
    die;
}

if ($get_command === 'load_idel_object_list') {
    if (!empty($_GET['s'])) {
        $search = caseToUpper(strip_tags(trim($_GET['s'])));
    } else {
        $search = '';
    }

    //if(!$sidx) $sidx =1;

    // check privileges
    if (($_SESSION["privileges"] == 'subuser' && CHECK_SUB_ACCOUNT_PERMISSIONS) || key_exists("mid", $_SESSION)) // new edit subuser
    {
        $q = "SELECT gs_objects.*, gs_user_objects.* , gs_user_object_groups.*
					FROM gs_objects
					INNER JOIN gs_user_objects ON gs_objects.imei = gs_user_objects.imei
					LEFT JOIN gs_user_object_groups ON gs_user_objects.group_id = gs_user_object_groups.group_id
					WHERE gs_user_objects.user_id='" . $user_id . "' AND gs_user_objects.imei IN (" . $_SESSION["privileges_imei"] . ")";
    } else {
        $q = "SELECT gs_objects.*, gs_user_objects.* , gs_user_object_groups.*
					FROM gs_objects
					INNER JOIN gs_user_objects ON gs_objects.imei = gs_user_objects.imei
					LEFT JOIN gs_user_object_groups ON gs_user_objects.group_id = gs_user_object_groups.group_id
					WHERE gs_user_objects.user_id='" . $user_id . "'";
    }


    if ($search != '') {
        $q .= " AND (UPPER(gs_objects.imei) LIKE '%$search%' OR UPPER(gs_objects.name) LIKE '%$search%')";
    }

    $r = mysqli_query($ms, $q);

    $response = new stdClass();

    if ($r) {
        $i = 1;
        $response->rows[0]['id'] = 111111;
        $response->rows[0]['cell'] = ['name', 'imei', 'Engine idle'];
        while ($row = mysqli_fetch_array($r, MYSQLI_ASSOC)) {
            $imei = $row['imei'];

            if ($row['active'] == 'true') {
                $status = false;
                $dt_last_stop = strtotime($row['dt_last_stop']);
                $dt_last_idle = strtotime($row['dt_last_idle']);
                $dt_last_move = strtotime($row['dt_last_move']);
                if (($dt_last_stop > 0) || ($dt_last_move > 0)) {
                    // stopped and moving
                    if ($dt_last_stop >= $dt_last_move) {
                        $status = 's';
                    } else {
                        $status = 'm';
                    }
                    // idle
                    if (($dt_last_stop <= $dt_last_idle) && ($dt_last_move <= $dt_last_idle)) {
                        $status = 'i';
                    }
                }
                $dt_server = $row['dt_server'];
                // connection/loc valid check
                $dt_now = gmdate("Y-m-d H:i:s");
                $dt_difference = strtotime($dt_now) - strtotime($dt_server);
                if ($dt_difference < $gsValues['CONNECTION_TIMEOUT'] * 60) {

                } else {
                    // offline status
                    if (strtotime($dt_server) > 0) {
                        $status = 'off';
                    }
                }
                if ($status == 'i') {
                    $engine_idle = 'Engine idle ' . getTimeDetails(strtotime(gmdate("Y-m-d H:i:s")) - $dt_last_idle, true);
                    // set row
                    $response->rows[$i]['id'] = $imei;
                    $response->rows[$i]['cell'] = [$row['name'], $imei, $engine_idle];
                    $i++;
                }
            }
        }
    }
    header('Content-type: application/json');
    echo json_encode($response);
    die;
}

if ($post_command === 'load_object_data') {
    if (isset($_POST['imei'])) {
        $imei = !empty($_POST['imei']) ? trim($_POST['imei']) : '';

        // check privileges
        if ($_SESSION["privileges"] == 'subuser' && CHECK_SUB_ACCOUNT_PERMISSIONS) {
            $q = "SELECT * FROM `gs_user_objects`
				WHERE `user_id`='" . $user_id . "' AND `imei`='" . $imei . "' AND `imei` IN (" . $_SESSION["privileges_imei"] . ")";
        } else {
            $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' AND `imei`='" . $imei . "'";
        }
    } else {
        // check privileges
        if ($_SESSION["privileges"] == 'subuser' && CHECK_SUB_ACCOUNT_PERMISSIONS) {
            $q = "SELECT * FROM `gs_user_objects`
				WHERE `user_id`='" . $user_id . "' AND `imei` IN (" . $_SESSION["privileges_imei"] . ") ORDER BY `imei` ASC";
        } else {
            $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' ORDER BY `imei` ASC";
        }
    }

    $r = mysqli_query($ms, $q);

    $result = [];

    while ($row = mysqli_fetch_array($r, MYSQLI_ASSOC)) {
        $imei = $row['imei'];

        $q2 = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "' LIMIT 1";
        $r2 = mysqli_query($ms, $q2);
        $row2 = mysqli_fetch_array($r2, MYSQLI_ASSOC);

        if ($row2['active'] == 'true') {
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
            $result[$imei]['st'] = false;

            $result[$imei]['ststr'] = '';

            $dt_last_stop = strtotime($row2['dt_last_stop']);
            $dt_last_idle = strtotime($row2['dt_last_idle']);
            $dt_last_move = strtotime($row2['dt_last_move']);

            if (($dt_last_stop > 0) || ($dt_last_move > 0)) {
                // stopped and moving
                if ($dt_last_stop >= $dt_last_move) {
                    $result[$imei]['st'] = 's';
                    $result[$imei]['ststr'] = $la['STOPPED'] . ' ' . getTimeDetails(strtotime(gmdate("Y-m-d H:i:s")) - $dt_last_stop, true);
                } else {
                    $result[$imei]['st'] = 'm';
                    $result[$imei]['ststr'] = $la['MOVING'] . ' ' . getTimeDetails(strtotime(gmdate("Y-m-d H:i:s")) - $dt_last_move, true);
                }

                // idle
                if (($dt_last_stop <= $dt_last_idle) && ($dt_last_move <= $dt_last_idle)) {
                    $result[$imei]['st'] = 'i';
                    $result[$imei]['ststr'] = $la['ENGINE_IDLE'] . ' ' . getTimeDetails(strtotime(gmdate("Y-m-d H:i:s")) - $dt_last_idle, true);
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
                    $result[$imei]['st'] = 'off';
                    $result[$imei]['ststr'] = $la['OFFLINE'] . ' ' . getTimeDetails(strtotime(gmdate("Y-m-d H:i:s")) - strtotime($dt_server), true);
                }

                $conn = 0;
                $speed = 0;
            }

            $result[$imei]['cn'] = $conn;

            // location data
            if (($lat != 0) && ($lng != 0)) {
                $result[$imei]['d'][] = [convUserTimezone($dt_server),
                    convUserTimezone($dt_tracker),
                    $lat,
                    $lng,
                    $altitude,
                    $angle,
                    $speed,
                    $params];
            }

            // odometer and engine_hours
            $odometer = floor(convDistanceUnits($row2['odometer'], 'km', $_SESSION["unit_distance"]));
            $engine_hours = floor($row2['engine_hours'] / 60 / 60);

            $result[$imei]['o'] = $odometer;
            $result[$imei]['eh'] = $row2['engine_hours']; // we do not use conversion, because we need engine hours in seconds

            // service
            $result[$imei]['sr'] = [];

            $q3 = "SELECT * FROM `gs_object_services` WHERE `imei`='" . $imei . "' ORDER BY name asc";
            $r3 = mysqli_query($ms, $q3);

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

            // last image file
            $result[$imei]['lif'] = $row2['last_img_file'];
        }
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

if ($post_command === 'load-object-data') {
    // New: pagination + filters
    $page = isset($_POST['page']) ? max(1, (int)$_POST['page']) : 1;
    $perPage = isset($_POST['per_page']) ? (int)$_POST['per_page'] : 200;
    $perPage = max(1, min(500, $perPage)); // cap to protect server
    // $filtersRaw = isset($_POST['filters']) ? $_POST['filters'] : null;

    if (isset($_POST['imei'])) {
        $imei = !empty($_POST['imei']) ? trim($_POST['imei']) : '';

        // check privileges
        if ($_SESSION["privileges"] === 'subuser' && CHECK_SUB_ACCOUNT_PERMISSIONS) {
            $q = "SELECT * FROM `gs_user_objects`
    				WHERE `user_id`='" . $user_id . "' AND `imei`='" . $imei . "' AND `imei` IN (" . $_SESSION["privileges_imei"] . ")";
        } else {
            $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' AND `imei`='" . $imei . "'";
        }
    } else {
        // check privileges
        if ($_SESSION["privileges"] === 'subuser' && CHECK_SUB_ACCOUNT_PERMISSIONS) {
            $q = "SELECT * FROM `gs_user_objects`
    				WHERE `user_id`='" . $user_id . "' AND `imei` IN (" . $_SESSION["privileges_imei"] . ") ORDER BY `imei` ASC";
        } else {
            $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' ORDER BY `imei` ASC";
        }
    }

    // Count total for pagination
    $qCount = preg_replace('/SELECT\s+\*\s+FROM/i', 'SELECT COUNT(*) AS cnt FROM', $q, 1);
    $rCount = mysqli_query($ms, $qCount);
    $totalCount = 0;
    if ($rCount) {
        $rowCnt = mysqli_fetch_array($rCount, MYSQLI_ASSOC);
        $totalCount = (int)($rowCnt['cnt'] ?? 0);
    }

    $totalPages = max(1, (int)ceil($totalCount / $perPage));
    if ($page > $totalPages) { $page = $totalPages; }
    $offset = ($page - 1) * $perPage;

    // Apply LIMIT for page when not requesting single IMEI
    if (!isset($_POST['imei'])) {
        $q .= " LIMIT " . (int)$offset . ", " . (int)$perPage;
    }

    $r = mysqli_query($ms, $q);

    $data = [];

    while ($row = mysqli_fetch_array($r, MYSQLI_ASSOC)) {
        $imei = $row['imei'];

        $q2 = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "' LIMIT 1";
        $r2 = mysqli_query($ms, $q2);
        $row2 = mysqli_fetch_array($r2, MYSQLI_ASSOC);

        if ($row2 && $row2['active'] === 'true') {
            $entry = [];
            $entry['v'] = true;
            $entry['f'] = false;
            $entry['s'] = false;
            $entry['evt'] = false;
            $entry['evtac'] = false;
            $entry['evtohc'] = false;
            $entry['a'] = '';
            $entry['l'] = [];
            $entry['d'] = [];
            $entry['lif'] = '';

            $dt_server = $row2['dt_server'];
            $dt_tracker = $row2['dt_tracker'];
            $lat = $row2['lat'];
            $lng = $row2['lng'];
            $altitude = $row2['altitude'];
            $angle = $row2['angle'];
            $speed = $row2['speed'];
            $params = json_decode($row2['params'], true);

            //
            // echo '<pre>';print_r($params);exit('-0-');
            // At this point params can have approx structure like next
            // Array
            //(
            //    [battery] => 4.055
            //    [distance] => 0
            //    [event] => 0
            //    [hours] => 94750990
            //    [ignition] => 0
            //    [in1] => 1
            //    [in2] => 1
            //    [io109] => 4532383036383934303030303430324236414137374342330d0a
            //    [io11] => 89966060990
            //    [io14] => 141918792
            //    [io207] => 0
            //    [io239] => 0
            //    [io24] => 0
            //    [io240] => 1
            //    [io252] => 0
            //    [io80] => 0
            //    [io9] => 13975
            //    [motion] => 0
            //    [out1] => 0
            //    [power] => 25.176
            //    [priority] => 0
            //    [result] => Param ID:150 Value:0
            //    [rssi] => 5
            //    [sat] => 19
            //    [totalDistance] => 669217.54114371
            //    [type] => 6
            //)
            // Array key io109 has 4532383036383934303030303430324236414137374342330d0a Hex string: 4532383036383934303030303430324236414137374342330d0a
            // It’s a hexadecimal-encoded byte sequence.
            // - Hex string: 4532383036383934303030303430324236414137374342330d0a
            // - Decoded ASCII bytes: “E28068940000402B6AA77CB3\r\n”
            //
            // So io109 holds ASCII text encoded as hex. The format is hex representation of ASCII (ending with 0x0D 0x0A = CRLF).
            // It’s the ASCII text you got after hex-decoding io109. Its content looks like a device/telemetry payload encoded as uppercase hex:
            // Characters are hex digits representing raw bytes.
            // The trailing CRLF was 0D0A; you already removed it, leaving: E28068940000402B6AA77CB3.
            //

            if (array_key_exists('io109', $params)) {
                $hex = (string) $params['io109'];
                if (is_hex_string_1($hex)) {
                    // Decode hex to ASCII bytes
                    $decoded = convert_hex2bin_1($hex);
                    // Remove CRLF if present at the start or end
                    // Covers: "\r\n...","...\r\n","\r...","\n...","...\r","...\n"
                    $decoded = preg_replace('/^(?:\r\n|\r|\n)|(?:\r\n|\r|\n)$/', '', $decoded);
                    // Re-encode to hex (uppercase), ensuring no CR/LF remains
                    $rehex = strtoupper(bin2hex($decoded));
                    $params['io109'] = $rehex;
                }
            }

            $speed = convSpeedUnits($speed, 'km', $_SESSION["unit_distance"]);
            $altitude = convAltitudeUnits($altitude, 'km', $_SESSION["unit_distance"]);

            // status
            $entry['st'] = false;
            $entry['ststr'] = '';

            $dt_last_stop = strtotime($row2['dt_last_stop']);
            $dt_last_idle = strtotime($row2['dt_last_idle']);
            $dt_last_move = strtotime($row2['dt_last_move']);

            if (($dt_last_stop > 0) || ($dt_last_move > 0)) {
                if ($dt_last_stop >= $dt_last_move) {
                    $entry['st'] = 's';
                    $entry['ststr'] = $la['STOPPED'] . ' ' . getTimeDetails(strtotime(gmdate("Y-m-d H:i:s")) - $dt_last_stop, true);
                } else {
                    $entry['st'] = 'm';
                    $entry['ststr'] = $la['MOVING'] . ' ' . getTimeDetails(strtotime(gmdate("Y-m-d H:i:s")) - $dt_last_move, true);
                }
                if (($dt_last_stop <= $dt_last_idle) && ($dt_last_move <= $dt_last_idle)) {
                    $entry['st'] = 'i';
                    $entry['ststr'] = $la['ENGINE_IDLE'] . ' ' . getTimeDetails(strtotime(gmdate("Y-m-d H:i:s")) - $dt_last_idle, true);
                }
            }

            // protocol
            $entry['p'] = $row2['protocol'];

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
                if (strtotime($dt_server) > 0) {
                    $entry['st'] = 'off';
                    $entry['ststr'] = $la['OFFLINE'] . ' ' . getTimeDetails(strtotime(gmdate("Y-m-d H:i:s")) - strtotime($dt_server), true);
                }
                $conn = 0;
                $speed = 0;
            }

            $entry['cn'] = $conn;

            // location data
            if (($lat != 0) && ($lng != 0)) {
                $entry['d'][] = [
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

            $entry['o'] = $odometer;
            $entry['eh'] = $row2['engine_hours']; // seconds

            // service
            $entry['sr'] = [];
            $q3 = "SELECT * FROM `gs_object_services` WHERE `imei`='" . $imei . "' ORDER BY name asc";
            $r3 = mysqli_query($ms, $q3);

            while ($row3 = mysqli_fetch_array($r3, MYSQLI_ASSOC)) {
                $left_arr = [];
                $expired_arr = [];

                if ($row3['odo'] === 'true') {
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

                if ($row3['engh'] === 'true') {
                    $engh_diff = $engine_hours - $row3['engh_last'];
                    $engh_diff = $row3['engh_interval'] - $engh_diff;

                    if ($engh_diff <= 0) {
                        $expired_arr[] = abs($engh_diff) . ' ' . $la["UNIT_H"];
                    } else {
                        $left_arr[] = $engh_diff . ' ' . $la["UNIT_H"];
                    }
                }

                if ($row3['days'] === 'true') {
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
                    $entry['sr'][] = ['name' => $row3['name'], 'data_list' => $row3['data_list'], 'popup' => $row3['popup'], 'status' => $status];
                }
            }

            // last image file
            $entry['lif'] = $row2['last_img_file'];

            $data[$imei] = $entry;
        }
    }

    mysqli_close($ms);

    $response = [
        'data' => $data,
        'meta' => [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $totalCount,
            'total_pages' => $totalPages,
        ],
    ];

    header('Content-type: application/json');
    echo json_encode($response);
    die;
}

function convert_hex2bin_1($str)
{
    $sbin = "";
    $len = strlen($str);
    for ($i = 0; $i < $len; $i += 2) {
        $sbin .= pack("H*", substr($str, $i, 2));
    }
    return $sbin;
}

// Helper to validate hex string (uppercase/lowercase, even length)
function is_hex_string_1($hex): bool
{
    if (!is_string($hex) || $hex === '') {
        return false;
    }
    if ((strlen($hex) % 2) !== 0) {
        return false;
    }
    return (bool) preg_match('/^[0-9a-fA-F]+$/', $hex);
}
