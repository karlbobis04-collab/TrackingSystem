<?php

set_time_limit(0);

session_start();
include('../init.php');
include('fn_common.php');
include('../tools/sms.php');
if (version_compare(PHP_VERSION, '5.5.0', '>=')) {
    include('../tools/email.php');
} else {
    include('../tools/email52.php');
}

checkUserSession();
checkUserCPanelPrivileges();

loadLanguage($_SESSION["language"], $_SESSION["units"]);

$get_command = isset($_GET['cmd']) ? trim($_GET['cmd']) : null;
$post_command = isset($_POST['cmd']) ? trim($_POST['cmd']) : null;

if ($get_command === 'load_subaccount_list') {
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

    $q = "SELECT * FROM `gs_users` WHERE `privileges` LIKE '%subuser%' AND `manager_id`!='0'";

    if ($search != '') {
        $q .= " AND (UPPER(`username`) LIKE '%$search%' OR UPPER(`email`) LIKE '%$search%')";
    }

    $r = mysqli_query($ms, $q);
    $count = mysqli_num_rows($r);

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
        $i = 0;
        while ($row = mysqli_fetch_array($r)) {
            if ($row['active'] == 'true') {
                $active = '<a href="#" onclick="userSubaccountsDeactivate(\'' . $row['id'] . '\');" title="' . $la['DEACTIVATE'] . '"><img src="theme/images/tick-green.svg" /></a>';
            } else {
                $active = '<a href="#" onclick="userSubaccountsActivate(\'' . $row['id'] . '\');" title="' . $la['ACTIVATE'] . '"><img src="theme/images/remove-red.svg" style="width:12px;" />';
            }

            $username = '<input id="dialog_subaccounts_subaccount_list_grid_username_' . $row['id'] . '" value="' . $row['username'] . '" type="text"/>';
            $email = '<input id="dialog_subaccounts_subaccount_list_grid_email_' . $row['id'] . '" value="' . $row['email'] . '" type="text"/>';
            $password = '<input id="dialog_subaccounts_subaccount_list_grid_password_' . $row['id'] . '" value="" placeholder="Enter new password" type="text"/>';

            $ip = $row['ip'];

            $used_in = '';

            $q2 = "SELECT * FROM `gs_users` WHERE `id`='" . $row['manager_id'] . "'";
            $r2 = mysqli_query($ms, $q2);

            if ($r2) {
                $row2 = mysqli_fetch_array($r2);
                if ($row2) {
                    $used_in = '<a href="#" onclick="userEdit(\'' . $row2['id'] . '\');">' . $row2['username'] . '</a>';
                } else {
                    $used_in = '<a href="#">User Not Found</a>';
                }
            }

            // set modify buttons
            $modify = '<a href="#" onclick="userSubaccountsEdit(\'' . $row['id'] . '\');" title="' . $la['SAVE'] . '"><img src="theme/images/save.svg" /></a>';
            $modify .= '<a href="#" onclick="userSubaccountsDelete(\'' . $row['id'] . '\');" title="' . $la['DELETE'] . '"><img src="theme/images/remove3.svg" /></a>';
            // set row
            $response->rows[$i]['id'] = $row['id'];
            $response->rows[$i]['cell'] = [$username, $email, $password, $active, $ip, $used_in, $modify];
            $i++;
        }
    }

    header('Content-type: application/json');
    echo json_encode($response);
    die;
}

if ($post_command === 'edit_subaccounts') {
    $id = $_POST['id'];
    $username = strtolower($_POST['username']);
    $email = strtolower($_POST['email']);
    $password = $_POST['password'];

    // check if same username and email is not used by another user
    $q = "SELECT * FROM `gs_users` WHERE `username`='" . $username . "' AND `id`<>'" . $id . "' LIMIT 1";
    $r = mysqli_query($ms, $q);
    $num = mysqli_num_rows($r);

    if ($num != 0) {
        echo 'ERROR_USERNAME_EXISTS';
        die;
    }

    $q = "SELECT * FROM `gs_users` WHERE `email`='" . $email . "' AND `id`<>'" . $id . "' LIMIT 1";
    $r = mysqli_query($ms, $q);
    $num = mysqli_num_rows($r);

    if ($num != 0) {
        echo 'ERROR_EMAIL_EXISTS';
        die;
    }

    $q = "UPDATE `gs_users` SET `username`='" . $username . "', `email`='" . $email . "' WHERE `id`='" . $id . "'";
    $r = mysqli_query($ms, $q);

    // change password
    if ($password != '') {
        $q = "UPDATE `gs_users` SET `password`='" . md5($password) . "' WHERE `id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($post_command === 'activate_subaccounts') {
    $id = $_POST["id"];

    if ($_SESSION["user_id"] != $id) {
        $q = "UPDATE `gs_users` SET `active`='true' WHERE `id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($post_command === 'deactivate_subaccounts') {
    $id = $_POST["id"];

    if ($_SESSION["user_id"] != $id) {
        $q = "UPDATE `gs_users` SET `active`='false' WHERE `id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($post_command === 'activate_selected_subaccounts') {
    $ids = $_POST["ids"];

    for ($i = 0; $i < count($ids); ++$i) {
        $id = $ids[$i];

        $q = "UPDATE `gs_users` SET `active`='true' WHERE `id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($post_command === 'deactivate_selected_subaccounts') {
    $ids = $_POST["ids"];

    for ($i = 0; $i < count($ids); ++$i) {
        $id = $ids[$i];

        $q = "UPDATE `gs_users` SET `active`='false' WHERE `id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($post_command === 'delete_subaccounts') {
    $id = $_POST['id'];

    $q = "DELETE FROM `gs_users` WHERE `id`='" . $id . "'";
    $r = mysqli_query($ms, $q);

    echo 'OK';
    die;
}

if ($post_command === 'delete_selected_subaccounts') {
    $ids = $_POST["ids"];

    for ($i = 0; $i < count($ids); ++$i) {
        $id = $ids[$i];

        $q = "DELETE FROM `gs_users` WHERE `id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($get_command === 'load_user_list') {
    $page = $_GET['page']; // get the requested page
    $limit = $_GET['rows']; // get how many rows we want to have into the grid
    $sidx = $_GET['sidx']; // get index row - i.e. user click to sort
    $sord = $_GET['sord']; // get the direction
    if (!empty($_GET['s'])) {
        $search = caseToUpper(strip_tags(trim($_GET['s'])));
    } else {
        $search = '';
    }
    $manager_id = !empty($_GET['manager_id']) ? $_GET['manager_id'] : 0;

    if (!$sidx) $sidx = 1;

    $q = "SELECT gs_users.*,
                        (SELECT COUNT(*) 
             FROM gs_users AS b 
             LEFT JOIN manager_subaccount AS sub_managers ON b.id = sub_managers.user_id 
             WHERE b.privileges LIKE '%subuser%' 
             AND (b.manager_id = gs_users.id OR sub_managers.manager_id = gs_users.id OR b.manager_id IS NULL)
            ) as subacc_cnt,
			(SELECT COUNT(*) FROM gs_user_objects WHERE gs_user_objects.user_id = gs_users.id) as obj_cnt
			FROM gs_users";

    // check if admin or manager
    if ($_SESSION["cpanel_privileges"] == 'super_admin') {
        if ($manager_id == 0) {
            $q .= " WHERE `privileges` NOT LIKE ('%subuser%')
				AND (`id` LIKE '%$search%'
				OR UPPER(`privileges`) LIKE '%$search%'
				OR UPPER(`username`) LIKE '%$search%'
				OR UPPER(`email`) LIKE '%$search%')";
        } else {
            $q .= " WHERE `privileges` NOT LIKE ('%subuser%')
				AND `manager_id`='" . $manager_id . "'
				AND (`id` LIKE '%$search%'
				OR UPPER(`privileges`) LIKE '%$search%'
				OR UPPER(`username`) LIKE '%$search%'
				OR UPPER(`email`) LIKE '%$search%')";
        }
    } else if ($_SESSION["cpanel_privileges"] == 'admin') {
        if ($manager_id == 0) {
            $q .= " WHERE `privileges` NOT LIKE ('%subuser%')
				AND  `privileges` NOT LIKE ('%super_admin%')
				AND  (`privileges` NOT LIKE ('%admin%') OR `id`='" . $_SESSION["cpanel_user_id"] . "' )
				AND (`id` LIKE '%$search%'
				OR UPPER(`privileges`) LIKE '%$search%'
				OR UPPER(`username`) LIKE '%$search%'
				OR UPPER(`email`) LIKE '%$search%')";
        } else {
            $q .= " WHERE `privileges` NOT LIKE ('%subuser%')
				AND `manager_id`='" . $manager_id . "'
				AND (`id` LIKE '%$search%'
				OR UPPER(`privileges`) LIKE '%$search%'
				OR UPPER(`username`) LIKE '%$search%'
				OR UPPER(`email`) LIKE '%$search%')";
        }
    } else {
        $q .= " WHERE `privileges` NOT LIKE ('%subuser%')
			AND `manager_id`='" . $_SESSION["cpanel_manager_id"] . "'
			AND (`id` LIKE '%$search%'
			OR UPPER(`privileges`) LIKE '%$search%'
			OR UPPER(`username`) LIKE '%$search%'
			OR UPPER(`email`) LIKE '%$search%')";
    }

    // search for comments
    if ($search == 'HAS COMMENT') {
        $q = substr($q, 0, -1);
        $q .= " OR comment != '')";
    }

    $r = mysqli_query($ms, $q);
    $count = mysqli_num_rows($r);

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
        $i = 0;
        while ($row = mysqli_fetch_array($r)) {
            if ($row['active'] == 'true') {
                $active = '<a href="#" onclick="userDeactivate(\'' . $row['id'] . '\');" title="' . $la['DEACTIVATE'] . '"><img src="theme/images/tick-green.svg" /></a>';
            } else {
                $active = '<a href="#" onclick="userActivate(\'' . $row['id'] . '\');" title="' . $la['ACTIVATE'] . '"><img src="theme/images/remove-red.svg" style="width:12px;" />';
            }

            $expires_on = '';

            if ($row['account_expire'] == 'true') {
                if (strtotime($row['account_expire_dt']) > 0) {
                    $expires_on = $row['account_expire_dt'];
                }
            }

            $row['privileges'] = json_decode($row['privileges'], true);

            $privileges = '';
            if ($row['privileges']['type'] == 'super_admin') {
                $privileges = $la['SUPER_ADMINISTRATOR'];
            }
            if ($row['privileges']['type'] == 'admin') {
                $privileges = $la['ADMINISTRATOR'];
            }
            if ($row['privileges']['type'] == 'manager') {
                $privileges = $la['MANAGER'];
            }
            if ($row['privileges']['type'] == 'user') {
                $privileges = $la['USER'];
            }
            if ($row['privileges']['type'] == 'viewer') {
                $privileges = $la['VIEWER'];
            }

            if ($row['api'] == 'true') {
                $api = '<a href="#" onclick="userAPIDeactivate(\'' . $row['id'] . '\');" title="' . $la['DEACTIVATE'] . '"><img src="theme/images/tick-green.svg" /></a>';
            } else {
                $api = '<a href="#" onclick="userAPIActivate(\'' . $row['id'] . '\');" title="' . $la['ACTIVATE'] . '"><img src="theme/images/remove-red.svg" style="width:12px;" />';
            }

            $dt_reg = convUserTimezone($row['dt_reg']);
            $dt_login = convUserTimezone($row['dt_login']);

            $objects = $row['obj_cnt'];

            // get gps object number
            $q2 = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $row['id'] . "'";
            $r2 = mysqli_query($ms, $q2);

            // check if any object expire soon
            while ($row2 = mysqli_fetch_array($r2)) {
                $imei = $row2['imei'];

                $q3 = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "'";
                $r3 = mysqli_query($ms, $q3);
                $row3 = mysqli_fetch_array($r3);

                if ($row3['object_expire'] == 'true') {
                    $diff = strtotime($row3['object_expire_dt']) - strtotime(gmdate("Y-m-d"));
                    $days = $diff / 86400;
                    if ($days < $gsValues['NOTIFY_OBJ_EXPIRE_PERIOD']) {
                        $objects = '<font color="red">' . $objects . '</font>';
                        break;
                    }
                }
            }

            // set modify buttons
            $modify = '<a href="#" onclick="userEdit(\'' . $row['id'] . '\');" title="' . $la['EDIT'] . '"><img src="theme/images/edit.svg" /></a>';
            // check if user is not admin or manager, if admin or manager do not show delete button;
            if ($_SESSION["user_id"] != $row['id']) {
                $modify .= '<a href="#" onclick="userDelete(\'' . $row['id'] . '\');" title="' . $la['DELETE'] . '"><img src="theme/images/remove3.svg" /></a>';
                $modify .= '<a href="#" onclick="userInquiry(\'' . $row['id'] . '\');" title="' . $la['Inquiry'] . '"><img src="theme/images/search.svg"/></a>';
                $modify .= '<a href="#" onclick="userWASLDelete(\'' . $row['id'] . '\',\'' . $row['referenceKey'] . '\');" title="' . $la['DELETE_WASL'] . '"><img src="theme/images/remove3.svg" /></a>';
            }
            $modify .= '<a href="#" onclick="userLogin(\'' . $row['id'] . '\');" title="' . $la['LOGIN_AS_USER'] . '"><img src="theme/images/key.svg" /></a>';
            // set row
            $response->rows[$i]['id'] = $row['id'];
            $response->rows[$i]['cell'] = [$row['id'], $row['username'], $row['email'], $active, $expires_on, $privileges, $api, $dt_reg, $dt_login, $row['ip'], $row['subacc_cnt'], $objects, $row['usage_email_daily_cnt'], $row['usage_sms_daily_cnt'], $row['usage_webhook_daily_cnt'], $row['usage_api_daily_cnt'], $modify];
            $i++;
        }
    }

    header('Content-type: application/json');
    echo json_encode($response);
    die;
}

if ($get_command === 'load_user_search_list') {
    $result = [];

    if (!empty($_GET['search'])) {
        $search = caseToUpper(strip_tags(trim($_GET['search'])));
    } else {
        $search = '';
    }
    $manager_id = !empty($_GET['manager_id']) ? $_GET['manager_id'] : 0;

    // check if admin or manager
    if ($_SESSION["cpanel_privileges"] == 'super_admin') {
        if ($manager_id == 0) {
            $q = "SELECT * FROM `gs_users`
				WHERE `privileges` NOT LIKE ('%subuser%')
				AND (`id` LIKE '%$search%'
				OR UPPER(`username`) LIKE '%$search%'
				OR UPPER(`email`) LIKE '%$search%')";
        } else {
            $q = "SELECT * FROM `gs_users`
				WHERE `privileges` NOT LIKE ('%subuser%')
				AND `manager_id`='" . $manager_id . "'
				AND (`id` LIKE '%$search%'
				OR UPPER(`username`) LIKE '%$search%'
				OR UPPER(`email`) LIKE '%$search%')";
        }
    } else if ($_SESSION["cpanel_privileges"] == 'admin') {
        if ($manager_id == 0) {
            $q = "SELECT * FROM `gs_users`
				WHERE `privileges` NOT LIKE ('%subuser%')
				AND  `privileges` NOT LIKE ('%super_admin%')
				AND (`id` LIKE '%$search%'
				OR UPPER(`username`) LIKE '%$search%'
				OR UPPER(`email`) LIKE '%$search%')";
        } else {
            $q = "SELECT * FROM `gs_users`
				WHERE `privileges` NOT LIKE ('%subuser%')
				AND  `privileges` NOT LIKE ('%super_admin%')
				AND  `privileges` NOT LIKE ('%admin%')
				AND `manager_id`='" . $manager_id . "'
				AND (`id` LIKE '%$search%'
				OR UPPER(`username`) LIKE '%$search%'
				OR UPPER(`email`) LIKE '%$search%')";
        }
    } else {
        $q = "SELECT * FROM `gs_users`
			WHERE `privileges` NOT LIKE ('%subuser%')
			AND `manager_id`='" . $_SESSION["cpanel_manager_id"] . "'
			AND (`id` LIKE '%$search%'
			OR UPPER(`username`) LIKE '%$search%'
			OR UPPER(`email`) LIKE '%$search%')";
    }

    $q .= " ORDER BY username ASC";

    $r = mysqli_query($ms, $q);

    while ($row = mysqli_fetch_array($r)) {
        $data['value'] = $row['id'];
        $data['text'] = htmlentities(stripslashes($row['username']));
        $result[] = $data;
    }

    echo json_encode($result);
    die;
}

if ($post_command === 'register_user') {
    $email = $_POST['email'];
    $send = $_POST['send'];

    $send_company = $_POST['send_company'];
    $send_indivisual = $_POST['send_indivisual'];

    $identity_number = $_POST['identity_number'];
    $commercial_record_number = $_POST['commercial_record_number'];
    $commercial_record_issueDateHijri = $_POST['commercial_record_issueDateHijri'];
    $phone_number = $_POST['phone_number'];
    $extension_number = $_POST['extension_number'];
    $manager_name = $_POST['manager_name'];
    $manager_phone_number = $_POST['manager_phone_number'];
    $manager_mobile_number = $_POST['manager_mobile_number'];
    $send_wasl_notification = isset($_POST['send_wasl_notification']) && strtolower($_POST['send_wasl_notification']) == 'true';

    if ($email != '') {
        $privileges = [];
        $privileges['type'] = 'user';
        $privileges['map_osm'] = stringToBool($gsValues['USER_MAP_OSM']);
        $privileges['map_bing'] = stringToBool($gsValues['USER_MAP_BING']);
        $privileges['map_google'] = stringToBool($gsValues['USER_MAP_GOOGLE']);
        $privileges['map_google_street_view'] = stringToBool($gsValues['USER_MAP_GOOGLE_STREET_VIEW']);
        $privileges['map_google_traffic'] = stringToBool($gsValues['USER_MAP_GOOGLE_TRAFFIC']);
        $privileges['map_mapbox'] = stringToBool($gsValues['USER_MAP_MAPBOX']);
        $privileges['map_arcgis'] = stringToBool($gsValues['USER_MAP_ARCGIS']);
        $privileges['map_yandex'] = stringToBool($gsValues['USER_MAP_YANDEX']);
        $privileges['kml'] = stringToBool($gsValues['KML']);
        $privileges['dashboard'] = stringToBool($gsValues['DASHBOARD']);
        $privileges['history'] = stringToBool($gsValues['HISTORY']);
        $privileges['reports'] = stringToBool($gsValues['REPORTS']);
        $privileges['tachograph'] = stringToBool($gsValues['TACHOGRAPH']);
        $privileges['tasks'] = stringToBool($gsValues['TASKS']);
        $privileges['rilogbook'] = stringToBool($gsValues['RILOGBOOK']);
        $privileges['dtc'] = stringToBool($gsValues['DTC']);
        $privileges['maintenance'] = stringToBool($gsValues['MAINTENANCE']);
        $privileges['expenses'] = stringToBool($gsValues['EXPENSES']);
        $privileges['object_control'] = stringToBool($gsValues['OBJECT_CONTROL']);
        $privileges['image_gallery'] = stringToBool($gsValues['IMAGE_GALLERY']);
        $privileges['chat'] = stringToBool($gsValues['CHAT']);
        $privileges['subaccounts'] = stringToBool($gsValues['SUBACCOUNTS']);
        $privileges = json_encode($privileges);

        // check if admin or manager
        if (($_SESSION["cpanel_privileges"] == 'super_admin') || ($_SESSION["cpanel_privileges"] == 'admin')) {
            $manager_id = $_POST['manager_id'];

        } else {
            $manager_id = $_SESSION["cpanel_manager_id"];
        }

        $result = addUser(
            $send,
            'true',
            'false',
            '',
            $privileges,
            $manager_id,
            $email,
            $email,
            '',
            $gsValues['OBJ_ADD'],
            $gsValues['OBJ_LIMIT'],
            $gsValues['OBJ_LIMIT_NUM'],
            $gsValues['OBJ_DAYS'],
            $gsValues['OBJ_DAYS_NUM'],
            $gsValues['OBJ_EDIT'],
            $gsValues['OBJ_DELETE'],
            $gsValues['OBJ_HISTORY_CLEAR'],
            $send_company,
            $send_indivisual,
            $identity_number,
            $commercial_record_number,
            $commercial_record_issueDateHijri,
            $phone_number,
            $extension_number,
            $manager_name,
            $manager_phone_number,
            $manager_mobile_number,
            $send_wasl_notification,
        );

        echo $result;
    }
    die;
}

if ($post_command === 'login_user') {
    $id = $_POST["id"];

    checkCPanelToUserPrivileges($id);

    setUserSession($id);

    echo 'OK';
    die;
}

if ($post_command === 'load_user_inquiry') {
    $id = $_POST['user_id'];
    checkCPanelToUserPrivileges($id);

    $q = "SELECT * FROM `gs_users` WHERE `id`='" . $id . "'";
    $r = mysqli_query($ms, $q);
    $row = mysqli_fetch_array($r);
    $result = [
        'referenceKey' => $row['referenceKey'],
        'identity_number' => $row['identity_number'],
        'commercial_record_number' => $row['commercial_record_number'],

    ];
    echo json_encode($result);
    die;
}

if ($post_command === 'load_user_data') {
    $id = $_POST['user_id'];


    checkCPanelToUserPrivileges($id);

    $q = "SELECT * FROM `gs_users` WHERE `id`='" . $id . "'";
    $r = mysqli_query($ms, $q);
    $row = mysqli_fetch_array($r);

    if ($row["api"] == "") {
        $row["api"] = 'false';
    }

    if ($row["api_key"] == "") {
        $row["api_key"] = genUserAPIKey($row["email"]);
    }

    $privileges = [];
    $privileges = json_decode($row['privileges'], true);
    $privileges = checkUserPrivilegesArray($privileges);

    if ($row["sms_gateway_server"] == "") {
        $row["sms_gateway_server"] = 'false';
    }

    $info = json_decode($row['info'], true);
    if ($info == null) {
        $info = ['name' => '',
            'company' => '',
            'address' => '',
            'post_code' => '',
            'city' => '',
            'country' => '',
            'phone1' => '',
            'phone2' => '',
            'email' => '',
        ];
    }

    if ($row["obj_history_clear"] == '') {
        $row["obj_history_clear"] = 'false';
    }

    $result = [
        'id' => $row["id"],
        'active' => $row["active"],
        'account_expire' => $row["account_expire"],
        'account_expire_dt' => $row["account_expire_dt"],
        'privileges' => $privileges,
        'manager_id' => $row["manager_id"],
        'manager_billing' => $row["manager_billing"],
        'username' => $row["username"],
        'email' => $row["email"],
        'api' => $row["api"],
        'api_key' => $row["api_key"],
        'info' => $info,
        'comment' => $row['comment'],
        'obj_add' => $row["obj_add"],
        'obj_limit' => $row["obj_limit"],
        'obj_limit_num' => $row["obj_limit_num"],
        'obj_days' => $row["obj_days"],
        'obj_days_dt' => $row["obj_days_dt"],
        'obj_edit' => $row["obj_edit"],
        'obj_delete' => $row["obj_delete"],
        'obj_history_clear' => $row["obj_history_clear"],
        'sms_gateway_server' => $row['sms_gateway_server'],
        'places_markers' => $row['places_markers'],
        'places_routes' => $row['places_routes'],
        'places_zones' => $row['places_zones'],
        'usage_email_daily' => $row['usage_email_daily'],
        'usage_sms_daily' => $row['usage_sms_daily'],
        'usage_webhook_daily' => $row['usage_webhook_daily'],
        'usage_api_daily' => $row['usage_api_daily'],
        'identity_number' => $row['identity_number'],
        'commercial_record_number' => $row['commercial_record_number'],
        'commercial_record_issueDateHijri' => $row['commercial_record_issueDateHijri'],
        'phone_number' => $row['phone_number'],
        'extension_number' => $row['extension_number'],
        'manager_name' => $row['manager_name'],
        'manager_phone_number' => $row['manager_phone_number'],
        'manager_mobile_number' => $row['manager_mobile_number'],
        'email_valid' => (bool) isEmailValid($row['email']),
        'email_confirmed' => !empty($row['email_confirmed']) ? ((bool) (int) $row['email_confirmed']) : false,
        'mfa_verify_with_email_enabled' => !empty($row['email_confirmed']) ? ((bool) (int) $row['mfa_verify_with_email_enabled']) : false,
    ];
    echo json_encode($result);
    die;
}

if ($post_command === 'inquiry_subaccount') {
    $identity_number = $_POST["identity_number"];
    $commercial_record_number = $_POST["commercial_record_number"];

    $send_company = $_POST["send_company"];
    $send_indivisual = $_POST["send_indivisual"];
    //echo $commercial_record_number;
    if ($send_company == 'true') {

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_URL => 'https://wasl.tga.gov.sa/api/tracking/v1/operating-companies?identityNumber=' . $identity_number . '&commercialRecordNumber=' . $commercial_record_number . '',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => [
                'x-api-key: 69182462-3265-40aa-94e8-ff239b79163b',
                'Content-Type: application/json',
            ],
        ]);

        $response = curl_exec($curl);


        if (curl_errno($curl)) {
            echo 'cURL error: ' . curl_error($curl);
        } else {

            $data = json_decode($response);
            if (isset($data->isValid)) {
                if ($data->isValid == 1) {
                    $valid = "true";
                } else {
                    $valid = "false";
                }


                echo "Refrence number: " . $data->referenceNumber . "\n" . "Registration Date: " . $data->registrationDate . "\n" . "Is Valid: " . $valid . "\n" . "Name: " . $data->name;
                if (isset($data->referenceNumber)) {
                    $q = "UPDATE `gs_users` SET 	`referenceKey`='" . $data->referenceNumber . "'
                      	WHERE `commercial_record_number`='" . $commercial_record_number . "'";
                    $r = mysqli_query($ms, $q);
                }

            } else {
                echo $data->resultCode;
            }
            // cURL executed successfully
            //print_r(curl_getinfo($curl));
            // will display the page contents i.e its html.


        }
        curl_close($curl);

    }


    if ($send_indivisual == 'true') {

        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_URL => 'https://wasl.tga.gov.sa/api/tracking/v1/operating-companies?identityNumber=' . $identity_number . '',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'GET',
            CURLOPT_HTTPHEADER => [
                'x-api-key: 69182462-3265-40aa-94e8-ff239b79163b',
                'Content-Type: application/json',
            ],
        ]);

        $response = curl_exec($curl);


        if (curl_errno($curl)) {
            echo 'cURL error: ' . curl_error($curl);
        } else {

            $data = json_decode($response);
            if (isset($data->isValid)) {
                if ($data->isValid == 1) {
                    $valid = "true";
                } else {
                    $valid = "false";
                }

                echo "Refrence number: " . $data->referenceNumber . "\n" . "Registration Date: " . $data->registrationDate . "\n" . "Is Valid: " . $valid . "\n" . "Name: " . $data->name;
                if (isset($data->referenceNumber)) {
                    $q = "UPDATE `gs_users` SET `referenceKey`='" . $data->referenceNumber . "'
                      	WHERE `commercial_record_number`='" . $commercial_record_number . "'";
                    $r = mysqli_query($ms, $q);
                }

            } else {
                echo $data->resultCode;
            }

            // cURL executed successfully
            //print_r(curl_getinfo($curl));
            // will display the page contents i.e its html.
        }
        curl_close($curl);

    }


}

if ($post_command === 'edit_user') {
    $result = '';

    $response = '';

    $id = $_POST['id'];
    $active = $_POST['active'];
    $account_expire = $_POST['account_expire'];
    $account_expire_dt = $_POST['account_expire_dt'];
    $privileges = $_POST['privileges'];
    $manager_id = $_POST['manager_id'];
    $manager_billing = $_POST['manager_billing'];
    $username = strtolower($_POST['username']);
    $password = $_POST['password'];
    $email = strtolower($_POST['email']);
    $api = $_POST['api'];
    $api_key = $_POST['api_key'];
    $info = $_POST['info'];
    $comment = $_POST['comment'];
    $obj_add = $_POST['obj_add'];
    $obj_limit = $_POST['obj_limit'];
    $obj_limit_num = $_POST['obj_limit_num'];
    $obj_days = $_POST['obj_days'];
    $obj_days_dt = $_POST['obj_days_dt'];
    $obj_edit = $_POST['obj_edit'];
    $obj_delete = $_POST['obj_delete'];
    $obj_history_clear = $_POST['obj_history_clear'];
    $sms_gateway_server = $_POST['sms_gateway_server'];
    $places_markers = $_POST['places_markers'];
    $places_routes = $_POST['places_routes'];
    $places_zones = $_POST['places_zones'];
    $usage_email_daily = $_POST['usage_email_daily'];
    $usage_sms_daily = $_POST['usage_sms_daily'];
    $usage_webhook_daily = $_POST['usage_webhook_daily'];
    $usage_api_daily = $_POST['usage_api_daily'];

    $send_company = $_POST['send_company'];
    $send_indivisual = $_POST['send_indivisual'];

    $identity_number = $_POST['identity_number'];
    $commercial_record_number = $_POST['commercial_record_number'];
    $commercial_record_issueDateHijri = $_POST['commercial_record_issueDateHijri'];
    $phone_number = $_POST['phone_number'];
    $extension_number = $_POST['extension_number'];
    $manager_name = $_POST['manager_name'];
    $manager_phone_number = $_POST['manager_phone_number'];
    $manager_mobile_number = $_POST['manager_mobile_number'];
    $send_wasl_notification = isset($_POST['send_wasl_notification']) && strtolower($_POST['send_wasl_notification']) == 'true';

    checkCPanelToUserPrivileges($id);

    // check if same username and email is not used by another user
    $q = "SELECT * FROM `gs_users` WHERE `username`='" . $username . "' AND `id`<>'" . $id . "' LIMIT 1";
    $r = mysqli_query($ms, $q);
    $num = mysqli_num_rows($r);

    if ($num != 0) {
        echo 'ERROR_USERNAME_EXISTS';
        die;
    }

    $q = "SELECT * FROM `gs_users` WHERE `email`='" . $email . "' AND `id`<>'" . $id . "' LIMIT 1";
    $r = mysqli_query($ms, $q);
    $num = mysqli_num_rows($r);

    if ($num != 0) {
        echo 'ERROR_EMAIL_EXISTS';
        die;
    }


    $privileges = json_decode(stripslashes($privileges), true);

    if ($_SESSION["cpanel_privileges"] == 'super_admin') {
        if ($privileges['type'] == 'manager') {
            $manager_id = $id;
        }
    } else if ($_SESSION["cpanel_privileges"] == 'admin') {
        // prevents from setting higher privileges
        if ($privileges['type'] == 'super_admin') {
            die;
        }

        // prevents from settings other user as admin
        if (($privileges['type'] == 'admin') && ($id != $_SESSION["cpanel_user_id"])) {
            die;
        }

        if ($privileges['type'] == 'manager') {
            $manager_id = $id;
        }
    } else {
        // prevents from setting higher privileges
        if (($privileges['type'] == 'super_admin') || ($privileges['type'] == 'admin')) {
            die;
        }

        // prevents from settings other user as manager
        if (($privileges['type'] == 'manager') && ($id != $_SESSION["cpanel_user_id"])) {
            die;
        }

        // prevents from saving to another user
        if ($id == $_SESSION["cpanel_user_id"]) {
            $privileges['type'] = $_SESSION["cpanel_privileges"];
            $obj_add = $_SESSION["obj_add"];
            $obj_limit = $_SESSION["obj_limit"];
            $obj_limit_num = $_SESSION["obj_limit_num"];
            $obj_days = $_SESSION["obj_days"];
            $obj_days_dt = $_SESSION["obj_days_dt"];
            $manager_billing = $_SESSION["manager_billing"];
        } else {
            $obj_add = 'false';
            $obj_limit = 'false';
            $obj_limit_num = '';
            $obj_days = 'false';
            $obj_days_dt = '';
        }

        $manager_id = $_SESSION["cpanel_manager_id"];
    }

    $privileges = json_encode($privileges);

    // set expiration, but prevent setting it on own account
    if ($id != $_SESSION["cpanel_user_id"]) {
        $q = "UPDATE `gs_users` SET 	`active`='" . $active . "',
							`account_expire`='" . $account_expire . "',
							`account_expire_dt`='" . $account_expire_dt . "'
							WHERE `id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
    }

    if ($send_company == 'true' && $send_wasl_notification) {

        $curl = curl_init();
        // echo $commercial_record_issueDateHijri;

        curl_setopt_array($curl, [
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_URL => 'https://wasl.tga.gov.sa/api/tracking/v1/operating-companies',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => '{
                         "identityNumber": "' . $identity_number . '", 
                        "commercialRecordNumber": "' . $commercial_record_number . '", 
                        "commercialRecordIssueDateHijri": "' . $commercial_record_issueDateHijri . '", 
                        "phoneNumber": "' . $phone_number . '", 
                        "extensionNumber": "' . $extension_number . '",
                        "emailAddress": "' . $email . '", 
                        "managerName": "' . $manager_name . '" ,
                        "managerPhoneNumber": "' . $manager_phone_number . '", 
                        "managerMobileNumber": "' . $manager_mobile_number . '"
                        }',
            CURLOPT_HTTPHEADER => [
                'x-api-key: 69182462-3265-40aa-94e8-ff239b79163b',
                'Content-Type: application/json',

            ],
        ]);

        $response = curl_exec($curl);

        if (curl_errno($curl)) {
            echo 'cURL error: ' . curl_error($curl);
        } else {
            //echo $response;
            //print_r(curl_getinfo($curl));
        }

        curl_close($curl);

        $wasl_rep = json_decode($response);

        $referenceNumber = null;

        if (isset($wasl_rep->resultCode)) {
            $result = $wasl_rep->resultCode;

            if ($result == 'success') {
                $referenceNumber = $wasl_rep->result->referenceNumber;
            }

            if ($result == 'duplicate' && !isWaslCompanyInSystem($identity_number, $commercial_record_number)) {
                $response = inqueryWasl($identity_number, $commercial_record_number);
                $result = "success";
                $referenceNumber = $response["referenceNumber"];
            }
        } else {
            $result = $response; //duplicate
        }
        //    print_r($wasl_rep->result->referenceKey);
        // $wasl_refrence = $wasl_rep->result->referenceKey;

        // echo $response;
        //$wasl_rc = $wasl_rep->resultCode;

        // echo "responsewasl1test";
        if ($result == 'success') {
            // set values
            $q = "UPDATE `gs_users` SET 	`privileges`='" . $privileges . "',
						`manager_id`='" . $manager_id . "',
						`manager_billing`='" . $manager_billing . "',
						`username`='" . $username . "',
						`email`='" . $email . "',
						`api`='" . $api . "',
						`api_key`='" . $api_key . "',
						`info`='" . $info . "',
						`comment`='" . $comment . "',
						`obj_add`='" . $obj_add . "',
						`obj_limit`='" . $obj_limit . "',
						`obj_limit_num`='" . $obj_limit_num . "',
						`obj_days`='" . $obj_days . "',
						`obj_days_dt`='" . $obj_days_dt . "',
						`obj_edit`='" . $obj_edit . "',
						`obj_delete`='" . $obj_delete . "',
						`obj_history_clear`='" . $obj_history_clear . "',
						`sms_gateway_server`='" . $sms_gateway_server . "',
						`places_markers`='" . $places_markers . "',
						`places_routes`='" . $places_routes . "',
						`places_zones`='" . $places_zones . "',
						`usage_email_daily`='" . $usage_email_daily . "',
						`usage_sms_daily`='" . $usage_sms_daily . "',
						`usage_webhook_daily`='" . $usage_webhook_daily . "',
						`usage_api_daily`='" . $usage_api_daily . "',
						`identity_number`='" . $identity_number . "', 
                        `commercial_record_number`='" . $commercial_record_number . "', 
                        `commercial_record_issueDateHijri`='" . $commercial_record_issueDateHijri . "', 
                        `phone_number`='" . $phone_number . "', 
                        `extension_number`='" . $extension_number . "',
                        `manager_name`='" . $manager_name . "',
                        `manager_phone_number`='" . $manager_phone_number . "', 
                        `manager_mobile_number`='" . $manager_mobile_number . "',
                        `referenceKey`=	'" . $referenceNumber . "'

					    WHERE `id`='" . $id . "'";
            $r = mysqli_query($ms, $q);

            //$response = 'OK';

            if (isset($wasl_rep->result->referenceKey)) {
                $tid = $wasl_rep->result->referenceKey;
                $q2 = "UPDATE gs_users SET referenceKey='" . $tid . "' WHERE email='" . $email . "'";
                mysqli_query($ms, $q2);
                //$response = $wasl_rc;
            }
            //	echo $response;
            $result = 'Updated Successfully';
        } else if ($result == 'operating_company_not_found') {
            $result = 'operating_company_not_found';
        } else if ($result == 'duplicate') {
            $result = 'duplicate';
        } else {
            $result = $response;
        }

    } else if ($send_indivisual == 'true' && $send_wasl_notification) {
        $curl = curl_init();

        curl_setopt_array($curl, [
            CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_SSL_VERIFYPEER => 0,
            CURLOPT_URL => 'https://wasl.tga.gov.sa/api/tracking/v1/operating-companies',
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => '{
                            "identityNumber": "' . $identity_number . '", 
                            "dateOfBirthHijri": "' . $commercial_record_issueDateHijri . '",
                            "phoneNumber": "' . $phone_number . '",
                            "extensionNumber": "' . $extension_number . '",
                            "emailAddress": "' . $email . '"
                            }',
            CURLOPT_HTTPHEADER => [
                'x-api-key: 69182462-3265-40aa-94e8-ff239b79163b',
                'Content-Type: application/json',
            ],
        ]);

        $response = curl_exec($curl);

        if (curl_errno($curl)) {
            echo 'cURL error: ' . curl_error($curl);
        } else {
            // cURL executed successfully

            // will display the page contents i.e its html.
        }
        curl_close($curl);
        $wasl_rep = json_decode($response);

        $referenceNumber = null;

        if (isset($wasl_rep->resultCode)) {
            $result = $wasl_rep->resultCode;

            if ($result == 'success') {
                $referenceNumber = $wasl_rep->result->referenceNumber;
            }

            if ($result == 'duplicate' && !isWaslCompanyInSystem($identity_number, $commercial_record_number)) {
                $response = inqueryWasl($identity_number, $commercial_record_number);
                $result = "success";
                $referenceNumber = $response["referenceNumber"];
            }
        } else {
            $result = $response;
        }
        //    print_r($wasl_rep->result->referenceKey);
        // $wasl_refrence = $wasl_rep->result->referenceKey;

        // echo $response;
        //$wasl_rc = $wasl_rep->resultCode;

        // echo "responsewasl1test";
        if ($result == 'success') {
            // set values
            $q = "UPDATE `gs_users` SET 	`privileges`='" . $privileges . "',
						`manager_id`='" . $manager_id . "',
						`manager_billing`='" . $manager_billing . "',
						`username`='" . $username . "',
						`email`='" . $email . "',
						`api`='" . $api . "',
						`api_key`='" . $api_key . "',
						`info`='" . $info . "',
						`comment`='" . $comment . "',
						`obj_add`='" . $obj_add . "',
						`obj_limit`='" . $obj_limit . "',
						`obj_limit_num`='" . $obj_limit_num . "',
						`obj_days`='" . $obj_days . "',
						`obj_days_dt`='" . $obj_days_dt . "',
						`obj_edit`='" . $obj_edit . "',
						`obj_delete`='" . $obj_delete . "',
						`obj_history_clear`='" . $obj_history_clear . "',
						`sms_gateway_server`='" . $sms_gateway_server . "',
						`places_markers`='" . $places_markers . "',
						`places_routes`='" . $places_routes . "',
						`places_zones`='" . $places_zones . "',
						`usage_email_daily`='" . $usage_email_daily . "',
						`usage_sms_daily`='" . $usage_sms_daily . "',
						`usage_webhook_daily`='" . $usage_webhook_daily . "',
						`usage_api_daily`='" . $usage_api_daily . "',
						`identity_number`=	'" . $identityNumber . "',
						`commercial_record_issueDateHijri`=	'" . $commercial_record_issueDateHijri . "',
						`phone_number`=	'" . $phoneNumber . "',	
						`extension_number`=	'" . $extensionNumber . "',
						`referenceKey`=	'" . $referenceNumber . "'
					
						WHERE `id`='" . $id . "'";
            $r = mysqli_query($ms, $q);

            //$response = 'OK';

            if (isset($wasl_rep->result->referenceKey)) {
                $tid = $wasl_rep->result->referenceKey;
                $q2 = "UPDATE gs_users SET referenceKey='" . $tid . "' WHERE email='" . $email . "'";
                mysqli_query($ms, $q2);
                //$response = $wasl_rc;
            }
            //	echo $response;
            $result = 'Updated Successfully';
        } else {
            if ($result == 'operating_company_not_found') {
                $result == 'operating_company_not_found';
            } else if ($result = 'duplicate') {
                $result = 'duplicate';
            } else {
                echo $result;
            }
        }
    } else {
        $q = "UPDATE `gs_users` SET 	`privileges`='" . $privileges . "',
						`manager_id`='" . $manager_id . "',
						`manager_billing`='" . $manager_billing . "',
						`username`='" . $username . "',
						`email`='" . $email . "',
						`api`='" . $api . "',
						`api_key`='" . $api_key . "',
						`info`='" . $info . "',
						`comment`='" . $comment . "',
						`obj_add`='" . $obj_add . "',
						`obj_limit`='" . $obj_limit . "',
						`obj_limit_num`='" . $obj_limit_num . "',
						`obj_days`='" . $obj_days . "',
						`obj_days_dt`='" . $obj_days_dt . "',
						`obj_edit`='" . $obj_edit . "',
						`obj_delete`='" . $obj_delete . "',
						`obj_history_clear`='" . $obj_history_clear . "',
						`sms_gateway_server`='" . $sms_gateway_server . "',
						`places_markers`='" . $places_markers . "',
						`places_routes`='" . $places_routes . "',
						`places_zones`='" . $places_zones . "',
						`usage_email_daily`='" . $usage_email_daily . "',
						`usage_sms_daily`='" . $usage_sms_daily . "',
						`usage_webhook_daily`='" . $usage_webhook_daily . "',
						`usage_api_daily`='" . $usage_api_daily . "',
						`identity_number`='" . $identity_number . "', 
                        `commercial_record_number`='" . $commercial_record_number . "', 
                        `commercial_record_issueDateHijri`='" . $commercial_record_issueDateHijri . "', 
                        `phone_number`='" . $phone_number . "', 
                        `extension_number`='" . $extension_number . "',
                        `manager_name`='" . $manager_name . "',
                        `manager_phone_number`='" . $manager_phone_number . "', 
                        `manager_mobile_number`='" . $manager_mobile_number . "'
						WHERE `id`='" . $id . "'";
        $r = mysqli_query($ms, $q);

        $result = 'Updated Successfully';
    }

    // change password
    if ($password != '') {
        $q = "UPDATE `gs_users` SET `password`='" . md5($password) . "' WHERE `id`='" . $id . "'";
        $r = mysqli_query($ms, $q);

    }

    //	echo 'OK';
    echo $result;
    die;
}

if ($post_command === 'delete_wasl_user') {

    $id = $_POST['id'];

    //	checkCPanelToUserPrivileges($id);

    $referenceKey = $_POST["referenceKey"];
    echo $referenceKey;

    $curl = curl_init();

    curl_setopt_array($curl, [
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_URL => 'https://wasl.tga.gov.sa/api/tracking/v1/operating-companies/' . $referenceKey . '',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'DELETE',
        CURLOPT_HTTPHEADER => [
            'x-api-key: 69182462-3265-40aa-94e8-ff239b79163b',
            'Content-Type: application/json',
        ],
    ]);

    $response = curl_exec($curl);


    if (curl_errno($curl)) {
        echo 'cURL error: ' . curl_error($curl);
    } else {
        $q = "UPDATE gs_users  
            SET  `identity_number`= NULL, 
                 `commercial_record_number`= NULL, 
                 `commercial_record_issueDateHijri`= NULL, 
                 `phone_number`= NULL, 
                 `extension_number`= NULL, 
                 `manager_name`= NULL, 
                 `manager_phone_number`= NULL, 
                 `manager_mobile_number`= NULL, 
                 `referenceKey` = NULL
            WHERE `id` = 6";
        $r = mysqli_query($ms, $q);
        //echo $response;

        // cURL executed successfully
        //print_r(curl_getinfo($curl));
        // will display the page contents i.e its html.
    }
    curl_close($curl);
    $data = json_decode($response);

    echo $data->resultCode;
    // delUser($id);

    //echo 'OK';
    die;


}

if ($post_command === 'delete_user') {
    $id = $_POST["id"];

    checkCPanelToUserPrivileges($id);

    delUser($id);

    echo 'OK';
    die;
}

if ($post_command === 'activate_user') {
    $id = $_POST["id"];

    if ($_SESSION["user_id"] != $id) {
        checkCPanelToUserPrivileges($id);

        $q = "UPDATE `gs_users` SET `active`='true' WHERE `id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($post_command === 'deactivate_user') {
    $id = $_POST["id"];

    if ($_SESSION["user_id"] != $id) {
        checkCPanelToUserPrivileges($id);

        $q = "UPDATE `gs_users` SET `active`='false' WHERE `id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($post_command === 'activate_selected_users') {
    $ids = $_POST["ids"];

    for ($i = 0; $i < count($ids); ++$i) {
        $id = $ids[$i];

        if ($_SESSION["user_id"] != $id) {
            checkCPanelToUserPrivileges($id);

            $q = "UPDATE `gs_users` SET `active`='true' WHERE `id`='" . $id . "'";
            $r = mysqli_query($ms, $q);
        }
    }

    echo 'OK';
    die;
}

if ($post_command === 'deactivate_selected_users') {
    $ids = $_POST["ids"];

    for ($i = 0; $i < count($ids); ++$i) {
        $id = $ids[$i];

        if ($_SESSION["user_id"] != $id) {
            checkCPanelToUserPrivileges($id);

            $q = "UPDATE `gs_users` SET `active`='false' WHERE `id`='" . $id . "'";
            $r = mysqli_query($ms, $q);
        }
    }

    echo 'OK';
    die;
}

if ($post_command === 'activate_user_api') {
    $id = $_POST["id"];

    $q = "UPDATE `gs_users` SET `api`='true' WHERE `id`='" . $id . "'";
    $r = mysqli_query($ms, $q);

    echo 'OK';
    die;
}

if ($post_command === 'deactivate_user_api') {
    $id = $_POST["id"];

    $q = "UPDATE `gs_users` SET `api`='false' WHERE `id`='" . $id . "'";
    $r = mysqli_query($ms, $q);

    echo 'OK';
    die;
}

if ($post_command === 'delete_selected_users') {
    $ids = $_POST["ids"];

    for ($i = 0; $i < count($ids); ++$i) {
        $id = $ids[$i];

        if ($_SESSION["user_id"] != $id) {
            checkCPanelToUserPrivileges($id);

            delUser($id);
        }
    }

    echo 'OK';
    die;
}

if ($get_command === 'load_user_object_list') {
    $page = $_GET['page']; // get the requested page
    $limit = $_GET['rows']; // get how many rows we want to have into the grid
    $sidx = $_GET['sidx']; // get index row - i.e. user click to sort
    $sord = $_GET['sord']; // get the direction
    if (!empty($_GET['s'])) {
        $search = caseToUpper(strip_tags(trim($_GET['s'])));
    } else {
        $search = '';
    }
    $user_id = $_GET['id'];

    if (!$sidx) $sidx = 1;

    // check if admin or manager
    $q = "SELECT gs_objects.*, gs_user_objects.*
			FROM gs_objects
			INNER JOIN gs_user_objects ON gs_objects.imei = gs_user_objects.imei";

    if (($_SESSION["cpanel_privileges"] == 'super_admin') || ($_SESSION["cpanel_privileges"] == 'admin')) {
        $q .= " WHERE gs_user_objects.user_id='" . $user_id . "'";
    } else {
        $q .= " WHERE `manager_id`='" . $_SESSION["cpanel_manager_id"] . "' AND gs_user_objects.user_id='" . $user_id . "'";
    }

    if ($search != '') {
        $q .= " AND (UPPER(gs_objects.imei) LIKE '%$search%' OR UPPER(gs_objects.name) LIKE '%$search%')";
    }

    $r = mysqli_query($ms, $q);
    $count = mysqli_num_rows($r);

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

    $q .= " ORDER BY gs_objects.$sidx $sord LIMIT $start, $limit";
    $r = mysqli_query($ms, $q);

    $response = new stdClass();
    $response->page = $page;
    $response->total = $total_pages;
    $response->records = $count;

    if ($r) {
        $i = 0;
        while ($row = mysqli_fetch_array($r)) {
            $imei = $row['imei'];

            if ($row['active'] == 'true') {
                $active = '<a href="#" onclick="objectDeactivate(\'' . $imei . '\');" title="' . $la['DEACTIVATE'] . '"><img src="theme/images/tick-green.svg" /></a>';
            } else {
                $active = '<a href="#" onclick="objectActivate(\'' . $imei . '\');" title="' . $la['ACTIVATE'] . '"><img src="theme/images/remove-red.svg" style="width:12px;" />';
            }

            $expires_on = '';

            if ($row['object_expire'] == 'true') {
                if (strtotime($row['object_expire_dt']) > 0) {
                    $expires_on = $row['object_expire_dt'];
                }
            }

            $last_connection = $row['dt_server'];
            $dt_now = gmdate("Y-m-d H:i:s");

            $dt_difference = strtotime($dt_now) - strtotime($last_connection);
            if ($dt_difference < $gsValues['CONNECTION_TIMEOUT'] * 60) {
                $loc_valid = $row['loc_valid'];

                if ($loc_valid == 1) {
                    $status = '<img src="theme/images/connection-gsm-gps.svg" />';
                } else {
                    $status = '<img src="theme/images/connection-gsm.svg" />';
                }
            } else {
                $status = '<img src="theme/images/connection-no.svg" />';
            }

            $last_connection = convUserTimezone($last_connection);

            // set modify buttons
            $modify = '<a href="#" onclick="objectEdit(\'' . $imei . '\');" title="' . $la['EDIT'] . '"><img src="theme/images/edit.svg" /></a>';
            $modify .= '<a href="#" onclick="objectClearHistory(\'' . $imei . '\');" title="' . $la['CLEAR_HISTORY'] . '"><img src="theme/images/erase.svg" /></a>';
            $modify .= '<a href="#" onclick="userObjectDelete(\'' . $imei . '\');" title="' . $la['DELETE'] . '"><img src="theme/images/remove3.svg" /></a>';
            // set row
            $response->rows[$i]['id'] = $imei;
            $response->rows[$i]['cell'] = [$row['name'], $imei, $active, $expires_on, $last_connection, $status, $modify];
            $i++;
        }
    }

    header('Content-type: application/json');
    echo json_encode($response);
    die;
}

if ($post_command === 'add_user_objects') {
    $user_id = $_POST['user_id'];
    $imeis = strtoupper($_POST['imeis']);

    $imeis_ = json_decode(stripslashes($imeis), true);

    for ($i = 0; $i < count($imeis_); $i++) {
        $imei = $imeis_[$i];

        // check if admin or manager
        if (($_SESSION["cpanel_privileges"] == 'super_admin') || ($_SESSION["cpanel_privileges"] == 'admin')) {
            $q = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "'";
        } else {
            $q = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "' AND `manager_id`='" . $_SESSION["cpanel_manager_id"] . "'";
        }

        $r = mysqli_query($ms, $q);
        $num = mysqli_num_rows($r);

        if ($num >= 1) {
            addObjectUser($user_id, $imei, 0, 0, 0);
        }
    }

    echo 'OK';
    die;
}

if ($post_command === 'delete_user_object') {
    $user_id = $_POST['user_id'];
    $imei = $_POST['imei'];

    checkCPanelToObjectPrivileges($imei);

    delObjectUser($user_id, $imei);

    echo 'OK';
    die;
}

if ($post_command === 'activate_selected_user_objects') {
    $user_id = $_POST['user_id'];
    $imeis = $_POST["imeis"];

    for ($i = 0; $i < count($imeis); ++$i) {
        $imei = $imeis[$i];

        checkCPanelToObjectPrivileges($imei);

        $q = "UPDATE `gs_objects` SET `active`='true' WHERE `imei`='" . $imei . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($post_command === 'deactivate_selected_user_objects') {
    $user_id = $_POST['user_id'];
    $imeis = $_POST["imeis"];

    for ($i = 0; $i < count($imeis); ++$i) {
        $imei = $imeis[$i];

        checkCPanelToObjectPrivileges($imei);

        $q = "UPDATE `gs_objects` SET `active`='false' WHERE `imei`='" . $imei . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($post_command === 'delete_selected_user_objects') {
    $user_id = $_POST['user_id'];
    $imeis = $_POST["imeis"];

    for ($i = 0; $i < count($imeis); ++$i) {
        $imei = $imeis[$i];

        checkCPanelToObjectPrivileges($imei);

        delObjectUser($user_id, $imei);
    }

    echo 'OK';
    die;
}

if ($get_command === 'load_user_subaccount_list') {
    $page = $_GET['page']; // get the requested page
    $limit = $_GET['rows']; // get how many rows we want to have into the grid
    $sidx = $_GET['sidx']; // get index row - i.e. user click to sort
    $sord = $_GET['sord']; // get the direction
    if (!empty($_GET['s'])) {
        $search = caseToUpper(strip_tags(trim($_GET['s'])));
    } else {
        $search = '';
    }
    $user_id = $_GET['id'];

    if (!$sidx) $sidx = 1;

    // get records number
    $q = "SELECT * FROM `gs_users` WHERE `privileges` LIKE '%subuser%' AND `manager_id`='" . $user_id . "'";

    if ($search != '') {
        $q .= " AND (UPPER(`username`) LIKE '%$search%' OR UPPER(`email`) LIKE '%$search%')";
    }

    $r = mysqli_query($ms, $q);
    $count = mysqli_num_rows($r);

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
        $i = 0;
        while ($row = mysqli_fetch_array($r)) {
            $id = $row['id'];

            if ($row['active'] == 'true') {
                $active = '<a href="#" onclick="userSubaccountDeactivate(\'' . $row['id'] . '\');" title="' . $la['DEACTIVATE'] . '"><img src="theme/images/tick-green.svg" /></a>';
            } else {
                $active = '<a href="#" onclick="userSubaccountActivate(\'' . $row['id'] . '\');" title="' . $la['ACTIVATE'] . '"><img src="theme/images/remove-red.svg" style="width:12px;" />';
            }

            $username = '<input id="dialog_user_edit_subaccount_list_grid_username_' . $id . '" value="' . $row['username'] . '" type="text"/>';
            $email = '<input id="dialog_user_edit_subaccount_list_grid_email_' . $id . '" value="' . $row['email'] . '" type="text"/>';
            $password = '<input id="dialog_user_edit_subaccount_list_grid_password_' . $id . '" value="" placeholder="Enter new password" type="text"/>';

            $ip = $row['ip'];

            // set modify buttons
            $modify = '<a href="#" onclick="userSubaccountEdit(\'' . $id . '\');" title="' . $la['SAVE'] . '"><img src="theme/images/save.svg" /></a>';
            $modify .= '<a href="#" onclick="userSubaccountDelete(\'' . $id . '\');" title="' . $la['DELETE'] . '"><img src="theme/images/remove3.svg" /></a>';
            // set row
            $response->rows[$i]['id'] = $id;
            $response->rows[$i]['cell'] = [$username, $email, $password, $active, $ip, $modify];
            $i++;
        }
    }

    header('Content-type: application/json');
    echo json_encode($response);
    die;
}

if ($post_command === 'edit_user_subaccount') {
    $id = $_POST['id'];
    $username = strtolower($_POST['username']);
    $email = strtolower($_POST['email']);
    $password = $_POST['password'];

    // check if same username and email is not used by another user
    $q = "SELECT * FROM `gs_users` WHERE `username`='" . $username . "' AND `id`<>'" . $id . "' LIMIT 1";
    $r = mysqli_query($ms, $q);
    $num = mysqli_num_rows($r);

    if ($num != 0) {
        echo 'ERROR_USERNAME_EXISTS';
        die;
    }

    $q = "SELECT * FROM `gs_users` WHERE `email`='" . $email . "' AND `id`<>'" . $id . "' LIMIT 1";
    $r = mysqli_query($ms, $q);
    $num = mysqli_num_rows($r);

    if ($num != 0) {
        echo 'ERROR_EMAIL_EXISTS';
        die;
    }

    $q = "UPDATE `gs_users` SET `username`='" . $username . "', `email`='" . $email . "' WHERE `id`='" . $id . "'";
    $r = mysqli_query($ms, $q);

    // change password
    if ($password != '') {
        $q = "UPDATE `gs_users` SET `password`='" . md5($password) . "' WHERE `id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($post_command === 'activate_user_subaccount') {
    $id = $_POST["id"];

    if ($_SESSION["user_id"] != $id) {
        $q = "UPDATE `gs_users` SET `active`='true' WHERE `id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($post_command === 'deactivate_user_subaccount') {
    $id = $_POST["id"];

    if ($_SESSION["user_id"] != $id) {
        $q = "UPDATE `gs_users` SET `active`='false' WHERE `id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($post_command === 'activate_selected_user_subaccounts') {
    $ids = $_POST["ids"];

    for ($i = 0; $i < count($ids); ++$i) {
        $id = $ids[$i];

        $q = "UPDATE `gs_users` SET `active`='true' WHERE `id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($post_command === 'deactivate_selected_user_subaccounts') {
    $ids = $_POST["ids"];

    for ($i = 0; $i < count($ids); ++$i) {
        $id = $ids[$i];

        $q = "UPDATE `gs_users` SET `active`='false' WHERE `id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($post_command === 'delete_user_subaccount') {
    $id = $_POST['id'];

    $q = "DELETE FROM `gs_users` WHERE `id`='" . $id . "'";
    $r = mysqli_query($ms, $q);

    echo 'OK';
    die;
}

if ($post_command === 'delete_selected_user_subaccounts') {
    $ids = $_POST["ids"];

    for ($i = 0; $i < count($ids); ++$i) {
        $id = $ids[$i];

        $q = "DELETE FROM `gs_users` WHERE `id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($get_command === 'load_user_billing_plan_list') {
    $page = $_GET['page']; // get the requested page
    $limit = $_GET['rows']; // get how many rows we want to have into the grid
    $sidx = $_GET['sidx']; // get index row - i.e. user click to sort
    $sord = $_GET['sord']; // get the direction
    if (!empty($_GET['s'])) {
        $search = caseToUpper(strip_tags(trim($_GET['s'])));
    } else {
        $search = '';
    }
    $user_id = $_GET['id'];

    if (!$sidx) $sidx = 1;

    // get records number
    $q = "SELECT * FROM `gs_user_billing_plans` WHERE `user_id`='" . $user_id . "'";
    $r = mysqli_query($ms, $q);
    $count = mysqli_num_rows($r);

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
        $i = 0;
        while ($row = mysqli_fetch_array($r)) {
            $plan_id = $row['plan_id'];
            $dt_purchase = $row['dt_purchase'];
            $name = $row['name'];
            $objects = $row['objects'];
            $period = $row['period'];
            $period_type = $row['period_type'];
            $price = $row['price'];

            $price .= ' ' . $gsValues['BILLING_CURRENCY'];

            $dt_purchase = convUserTimezone($dt_purchase);

            if ($period == 1) {
                $period_type = $la[substr(strtoupper($period_type), 0, -1)];
            } else {
                $period_type = $la[strtoupper($period_type)];
            }

            $period = $period . ' ' . strtolower($period_type);

            // set modify buttons
            $modify = '<a href="#" onclick="userBillingPlanEdit(\'' . $plan_id . '\');" title="' . $la['SAVE'] . '"><img src="theme/images/edit.svg" /></a>';
            $modify .= '<a href="#" onclick="userBillingPlanDelete(\'' . $plan_id . '\');" title="' . $la['DELETE'] . '"><img src="theme/images/remove3.svg" /></a>';

            // set row
            $response->rows[$i]['id'] = $plan_id;
            $response->rows[$i]['cell'] = [$dt_purchase, $name, $objects, $period, $price, $modify];
            $i++;
        }
    }

    header('Content-type: application/json');
    echo json_encode($response);
    die;
}

if ($post_command === 'add_user_billing_plan') {
    $user_id = $_POST['user_id'];
    $dt_purchase = gmdate("Y-m-d H:i:s");
    $name = $_POST["name"];
    $objects = $_POST["objects"];
    $period = $_POST["period"];
    $period_type = $_POST["period_type"];
    $price = $_POST["price"];

    $q = "INSERT INTO `gs_user_billing_plans` 	(`user_id`,
								`dt_purchase`,
								`name`,
								`objects`,
								`period`,
								`period_type`,
								`price`
								) VALUES (
								'" . $user_id . "',
								'" . $dt_purchase . "',
								'" . $name . "',
								'" . $objects . "',
								'" . $period . "',
								'" . $period_type . "',
								'" . $price . "')";
    $r = mysqli_query($ms, $q);

    echo 'OK';
    die;
}

if ($post_command === 'load_user_billing_plan') {
    $result = [];

    $plan_id = $_POST['plan_id'];

    $q = "SELECT * FROM `gs_user_billing_plans` WHERE `plan_id`='" . $plan_id . "'";
    $r = mysqli_query($ms, $q);
    $row = mysqli_fetch_array($r);

    $result = ['name' => $row['name'], 'objects' => $row['objects'], 'period' => $row['period'], 'period_type' => $row['period_type'], 'price' => $row['price']];

    echo json_encode($result);
    die;
}

if ($post_command === 'save_user_billing_plan') {
    $plan_id = $_POST["plan_id"];
    $name = $_POST["name"];
    $objects = $_POST["objects"];
    $period = $_POST["period"];
    $period_type = $_POST["period_type"];
    $price = $_POST["price"];

    $q = "UPDATE `gs_user_billing_plans` SET 	`name`='" . $name . "', 
								`objects`='" . $objects . "',
								`period`='" . $period . "',
								`period_type`='" . $period_type . "',
								`price`='" . $price . "'
								WHERE `plan_id`='" . $plan_id . "'";
    $r = mysqli_query($ms, $q);

    echo 'OK';
    die;
}

if ($post_command === 'delete_user_billing_plan') {
    $id = $_POST['id'];

    $q = "DELETE FROM `gs_user_billing_plans` WHERE `plan_id`='" . $id . "'";
    $r = mysqli_query($ms, $q);

    echo 'OK';
    die;
}

if ($post_command === 'delete_selected_user_billing_plans') {
    $ids = $_POST["ids"];

    for ($i = 0; $i < count($ids); ++$i) {
        $id = $ids[$i];

        $q = "DELETE FROM `gs_user_billing_plans` WHERE `plan_id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($get_command === 'load_user_usage_list') {
    $page = $_GET['page']; // get the requested page
    $limit = $_GET['rows']; // get how many rows we want to have into the grid
    $sidx = $_GET['sidx']; // get index row - i.e. user click to sort
    $sord = $_GET['sord']; // get the direction
    if (!empty($_GET['s'])) {
        $search = caseToUpper(strip_tags(trim($_GET['s'])));
    } else {
        $search = '';
    }
    $user_id = $_GET['id'];

    if (!$sidx) $sidx = 1;

    // get records number
    $q = "SELECT * FROM `gs_user_usage` WHERE `user_id`='" . $user_id . "'";
    $r = mysqli_query($ms, $q);
    $count = mysqli_num_rows($r);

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
        $i = 0;
        while ($row = mysqli_fetch_array($r)) {

            $usage_id = $row['usage_id'];
            $date = $row['dt_usage'];
            $login = $row['login'];
            $email = $row['email'];
            $sms = $row['sms'];
            $webhook = $row['webhook'];
            $api = $row['api'];

            $date = convUserTimezone($date);
            $date = gmdate("Y-m-d", strtotime($date));

            // set modify buttons
            $modify = '<a href="#" onclick="userUsageDelete(\'' . $usage_id . '\');" title="' . $la['DELETE'] . '"><img src="theme/images/remove3.svg" /></a>';

            // set row
            $response->rows[$i]['id'] = $usage_id;
            $response->rows[$i]['cell'] = [$date, $login, $email, $sms, $webhook, $api, $modify];
            $i++;
        }
    }

    header('Content-type: application/json');
    echo json_encode($response);
    die;
}

if ($post_command === 'delete_user_usage') {
    $id = $_POST['id'];

    $q = "SELECT * FROM `gs_user_usage` WHERE `usage_id`='" . $id . "'";
    $r = mysqli_query($ms, $q);
    $row = mysqli_fetch_array($r);

    if (strtotime($row['dt_usage']) == strtotime(gmdate("Y-m-d"))) {
        $q = "UPDATE gs_users SET 	usage_email_daily_cnt=0,
							usage_sms_daily_cnt=0,
							usage_api_daily_cnt=0,
							`dt_usage_d`=''
							WHERE id='" . $row['user_id'] . "'";
        $r = mysqli_query($ms, $q);
    }

    $q = "DELETE FROM `gs_user_usage` WHERE `usage_id`='" . $id . "'";
    $r = mysqli_query($ms, $q);

    echo 'OK';
    die;
}

if ($post_command === 'delete_selected_user_usages') {
    $ids = $_POST["ids"];

    for ($i = 0; $i < count($ids); ++$i) {
        $id = $ids[$i];

        $q = "SELECT * FROM `gs_user_usage` WHERE `usage_id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
        $row = mysqli_fetch_array($r);

        if (strtotime($row['dt_usage']) == strtotime(gmdate("Y-m-d"))) {
            $q = "UPDATE gs_users SET 	usage_email_daily_cnt=0,
								usage_sms_daily_cnt=0,
								usage_api_daily_cnt=0,
								`dt_usage_d`=''
								WHERE id='" . $row['user_id'] . "'";
            $r = mysqli_query($ms, $q);
        }

        $q = "DELETE FROM `gs_user_usage` WHERE `usage_id`='" . $id . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}
