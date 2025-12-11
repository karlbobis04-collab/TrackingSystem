<?php

session_start();
include('../init.php');
include('fn_common.php');
if (version_compare(PHP_VERSION, '5.5.0', '>=')) {
    include('../tools/email.php');
} else {
    include('../tools/email52.php');
}

checkUserSession();

loadLanguage($_SESSION["language"], $_SESSION["units"]);

$get_command = isset($_GET['cmd']) ? trim($_GET['cmd']) : null;
$post_command = isset($_POST['cmd']) ? trim($_POST['cmd']) : null;

if ($get_command === 'load_subaccount_data_test') // new edit subaccount test
{
    $username = 'tata';
    $email = 'tata@ta.com';

    $q2 = "SELECT gs_objects.*, gs_user_objects.*
			FROM gs_objects
			INNER JOIN gs_user_objects ON gs_objects.imei = gs_user_objects.imei
			WHERE gs_user_objects.user_id='" . (313) . "'";
    $r2 = mysqli_query($ms, $q2);
    $row = mysqli_fetch_array($r2);
    print_r($row);
    echo "<br>" . gettype($row) . $row['protocol'] . "<br>";


    $manager_id = 52;
    $q = "SELECT users.* FROM `gs_users` AS users INNER JOIN `manager_subaccount` AS managers ON users.manager_id = $manager_id or (managers.`user_id` = users.`id` and managers.`manager_id` = $manager_id ) WHERE (users.`privileges` LIKE '%subuser%'  ) or users.`privileges` LIKE '%manager%'";
    die;
}

if ($post_command === 'load_subaccount_data') {
    $manager_id = $_SESSION["user_id"];
    if (key_exists("mid", $_SESSION)) { // new edit subaccount
        //$manager_id =getUserData($manager_id)["manager_id"];
        $manager_id = $_SESSION["mid"];
    }
    // new edit subaccount get manager id

    //  new edit subaccount  subuser
    $q = "SELECT * FROM `gs_users` WHERE `privileges` LIKE '%subuser%' AND `manager_id`='" . $manager_id . "' ORDER BY `email` ASC";

    //new edit subaccount new query
    //$q = "SELECT users.* FROM `gs_users` AS users INNER JOIN `manager_subaccount` AS managers ON users.`manager_id` = managers.`manager_id` or (managers.`user_id` = users.`id` and managers.`manager_id` = $manager_id ) WHERE users.`privileges` LIKE '%subuser%' or users.`privileges` LIKE '%manager%'";
    $q = "SELECT DISTINCT users.* 
      FROM `gs_users` AS users
      LEFT JOIN `manager_subaccount` AS managers ON managers.`user_id` = users.`id`
      WHERE (users.`manager_id` = $manager_id OR managers.`manager_id` = $manager_id)
      AND (users.`privileges` LIKE '%subuser%' OR users.`privileges` LIKE '%manager%')";

    $r = mysqli_query($ms, $q);

    $result = [];

    while ($row = mysqli_fetch_array($r)) {
        $privileges = json_decode($row['privileges'], true);

        $privileges = checkUserPrivilegesArray($privileges);

        $imei = !empty($privileges['imei']) ? $privileges['imei'] : null;
        $marker = !empty($privileges['marker']) ? $privileges['marker'] : null;
        $route = !empty($privileges['route']) ? $privileges['route'] : null;
        $zone = !empty($privileges['zone']) ? $privileges['zone'] : null;
        $dashboard = !empty($privileges['dashboard']) ? $privileges['dashboard'] : null;
        $history = !empty($privileges['history']) ? $privileges['history'] : null;
        $reports = !empty($privileges['reports']) ? $privileges['reports'] : null;
        $tachograph = !empty($privileges['tachograph']) ? $privileges['tachograph'] : null;
        $tasks = !empty($privileges['tasks']) ? $privileges['tasks'] : null;
        $rilogbook = !empty($privileges['rilogbook']) ? $privileges['rilogbook'] : null;
        $dtc = !empty($privileges['dtc']) ? $privileges['dtc'] : null;
        $maintenance = !empty($privileges['maintenance']) ? $privileges['maintenance'] : null;
        $expenses = !empty($privileges['expenses']) ? $privileges['expenses'] : null;
        $object_control = !empty($privileges['object_control']) ? $privileges['object_control'] : null;
        $image_gallery = !empty($privileges['image_gallery']) ? $privileges['image_gallery'] : null;
        $chat = !empty($privileges['chat']) ? $privileges['chat'] : null;

        if (!isset($privileges['au_active'])) {
            $privileges['au_active'] = false;
        }
        $au_active = $privileges['au_active'];

        if (!isset($privileges['au'])) {
            $privileges['au'] = '';
        }
        $au = $privileges['au'];

        $subaccount_id = $row['id'];


        $mid_json = 0; // new edit subaccount
        if (isset($privileges['type'])) { // new edit subaccount
            if ($privileges['type'] == "manager") {
                $mid_json = 0;
            } else {
                $mid_json = $manager_id;
            }
        }


        $result[$subaccount_id] = ['active' => $row['active'],
            'username' => $row['username'],
            'email' => $row['email'],
            'account_expire' => $row['account_expire'],
            'account_expire_dt' => $row['account_expire_dt'],
            'dashboard' => $dashboard,
            'history' => $history,
            'reports' => $reports,
            'tachograph' => $tachograph,
            'tasks' => $tasks,
            'rilogbook' => $rilogbook,
            'dtc' => $dtc,
            'maintenance' => $maintenance,
            'expenses' => $expenses,
            'object_control' => $object_control,
            'image_gallery' => $image_gallery,
            'chat' => $chat,
            'imei' => $imei,
            'marker' => $marker,
            'route' => $route,
            'zone' => $zone,
            'au_active' => $au_active,
            'au' => $au, // new edit,\
            "mid_json" => $mid_json,
            //"subaccounts" => "true"
        ];
    }
    echo json_encode($result);
    die;
}

if ($post_command === 'delete_subaccount') {
    $subaccount_id = $_POST["subaccount_id"];
    $manager_id = $_SESSION["user_id"];
    if (key_exists("mid", $_SESSION)) { // new edit subaccount
        //$manager_id =getUserData($manager_id)["manager_id"];
        //$manager_id = $_SESSION["mid"];
    }
//    $manager_id = getUserData($item)["manager_id"];
    // new edit
    if ($subaccount_id > 1) {
        $q = "DELETE FROM `gs_users`
              WHERE `id` = '" . $subaccount_id . "'
              AND (`manager_id` = '" . $manager_id . "' 
                   OR EXISTS (
                       SELECT 1 
                       FROM `manager_subaccount` AS managers 
                       WHERE managers.`user_id` = `gs_users`.`id` 
                       AND managers.`manager_id` = '" . $manager_id . "'
                   )
              )";

        $r = mysqli_query($ms, $q);
        $q2 = "DELETE FROM `manager_subaccount` WHERE  `user_id`='" . $subaccount_id . "'";
        $r2 = mysqli_query($ms, $q2);
    }

    echo 'OK';


    die;
}

if ($post_command === 'delete_selected_subaccounts') {
    $items = $_POST["items"];
    $manager_id = $_SESSION["user_id"];
    if (key_exists("mid", $_SESSION)) { // new edit subaccount
        //$manager_id =getUserData($manager_id)["manager_id"];
        //$manager_id = $_SESSION["mid"];
    }
    for ($i = 0; $i < count($items); ++$i) {
        $item = $items[$i];
        if ($item > 1) {
            $manager_id = getUserData($item)["manager_id"];
            $q = "DELETE users 
                  FROM `gs_users` AS users
                  LEFT JOIN manager_subaccount AS managers ON managers.user_id = users.id
                  WHERE users.`id` = '" . $item . "' 
                  AND (users.`manager_id` = '" . $manager_id . "' OR managers.`manager_id` = '" . $manager_id . "')";

            $r = mysqli_query($ms, $q);
            $q2 = "DELETE FROM `manager_subaccount` WHERE  `user_id`='" . $subaccount_id . "'";
            $r2 = mysqli_query($ms, $q2);
        }

    }

    echo 'OK';
    die;
}

if ($post_command === 'save_subaccount') {
    $result = '';

    $subaccount_id = $_POST["subaccount_id"];
    $active = $_POST["active"];
    $username = strtolower($_POST["username"]);
    $email = strtolower($_POST["email"]);
    $password = $_POST["password"];
    $send = $_POST["send"];
    $account_expire = $_POST["account_expire"];
    $account_expire_dt = $_POST["account_expire_dt"];

    $privileges = [];
    $privileges['type'] = 'subuser'; // new edit subaccount
    $privileges['kml'] = stringToBool($gsValues['KML']);
    $privileges['dashboard'] = stringToBool($_POST["dashboard"]);
    $privileges['history'] = stringToBool($_POST["history"]);
    $privileges['reports'] = stringToBool($_POST["reports"]);
    $privileges['tachograph'] = stringToBool($_POST["tachograph"]);
    $privileges['tasks'] = stringToBool($_POST["tasks"]);
    $privileges['rilogbook'] = stringToBool($_POST["rilogbook"]);
    $privileges['dtc'] = stringToBool($_POST["dtc"]);
    $privileges['maintenance'] = stringToBool($_POST['maintenance']);
    $privileges['expenses'] = stringToBool($_POST['expenses']);
    $privileges['object_control'] = stringToBool($_POST["object_control"]);
    $privileges['image_gallery'] = stringToBool($_POST["image_gallery"]);
    $privileges['chat'] = stringToBool($_POST["chat"]);
    $privileges['imei'] = $_POST["imei"] ?? "";
    $privileges['marker'] = $_POST["marker"] ?? "";
    $privileges['route'] = $_POST["route"] ?? "";
    $privileges['zone'] = $_POST["zone"] ?? "";
    $privileges['au_active'] = stringToBool($_POST["au_active"]);
    $privileges['au'] = $_POST["au"];

    // new edit subaccount mid
    $mid_json = $_POST["mid_json"];

    if ($mid_json == 0 && $subaccount_id != 'false') {
        $privileges['type'] = 'manager'; // new edit subaccount
    }
    if (key_exists("mid", $_SESSION)) { // new edit subaccount
        $privileges['mid'] = $_SESSION["mid"];
    } else {
        $privileges['mid'] = $_SESSION["user_id"];
    }

    $privileges = json_encode($privileges);

    $manager_id = $_SESSION["user_id"];
    if (key_exists("mid", $_SESSION)) { // new edit subaccount
        //$manager_id =getUserData($manager_id)["manager_id"];
        $manager_id = $_SESSION["mid"];
    }
    if ($subaccount_id == 'false') {

        // new edit subaccount $manager_id
        $result = addUserNoWasl($send, $active, $account_expire, $account_expire_dt, $privileges, 0, $username, $email, $password, 'true', 'false', '', 'false', '', 'true', 'true', 'false');

        $q2 = "SELECT id FROM `gs_users` WHERE username = '$username' AND email = '$email' limit 1 ";
        $r2 = mysqli_query($ms, $q2);
        $row = mysqli_fetch_row($r2);
        $userId = -5;
        if ($row) {
            $userId = $row[0];
            if (intval($userId) > 1) {
                $q3 = "INSERT INTO manager_subaccount (`user_id`,`manager_id`) VALUES($userId,$manager_id)";
                $r3 = mysqli_query($ms, $q3);
            }
        }
    } else {
        // check if same username and email is not used by another user
        $q = "SELECT * FROM `gs_users` WHERE `username`='" . $username . "' AND `id`<>'" . $subaccount_id . "' LIMIT 1";
        $r = mysqli_query($ms, $q);
        $num = mysqli_num_rows($r);

        if ($num != 0) {
            echo 'ERROR_USERNAME_EXISTS';
            die;
        }

        $q = "SELECT * FROM `gs_users` WHERE `email`='" . $email . "' AND `id`<>'" . $subaccount_id . "' LIMIT 1";
        $r = mysqli_query($ms, $q);
        $num = mysqli_num_rows($r);

        if ($num != 0) {
            echo 'ERROR_EMAIL_EXISTS';
            die;
        }

        $q = "UPDATE `gs_users` AS users
              LEFT JOIN manager_subaccount AS managers ON managers.user_id = users.id
              SET `active` = '" . $active . "',
                  `account_expire` = '" . $account_expire . "',
                  `account_expire_dt` = '" . $account_expire_dt . "',
                  `username` = '" . $username . "',
                  `email` = '" . $email . "',
                  `privileges` = '" . $privileges . "'
              WHERE users.`id` = '" . $subaccount_id . "' 
              AND (users.`manager_id` = '" . $manager_id . "' OR managers.`manager_id` = '" . $manager_id . "')";


        $r = mysqli_query($ms, $q);

        if ($password != '') {
            //	if($manager_id && $mid){
            $q = "UPDATE `gs_users` AS users
                  LEFT JOIN manager_subaccount AS managers ON managers.user_id = users.id
                  SET `password` = '" . md5($password) . "' 
                  WHERE users.`id` = '" . $subaccount_id . "' 
                  AND (users.`manager_id` = '" . $manager_id . "' OR managers.`manager_id` = '" . $manager_id . "')";

            $r = mysqli_query($ms, $q);
        }

        $result = 'OK';
    }

    echo $result;
    die;
}

if ($get_command === 'load_subaccount_list') {
    $manager_id = $_SESSION["user_id"];
    if (isset($_SESSION["mid"])) { // new edit subaccount
        //$manager_id =getUserData($manager_id)["manager_id"];
        $manager_id = $_SESSION["mid"];
    }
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

    // get records number new edit subaccount
    $q = "SELECT * FROM `gs_users` WHERE   `privileges` LIKE '%subuser%' AND `manager_id`='" . $manager_id . "'";

    // new edit
    //$q = "SELECT users.* FROM `gs_users` AS users INNER JOIN `manager_subaccount` AS managers ON users.`manager_id` = managers.`manager_id` or (managers.`user_id` = users.`id` and managers.`manager_id` = $manager_id ) ";
    //$q = "SELECT users.* FROM `gs_users` AS users INNER JOIN `manager_subaccount` AS managers ON users.manager_id = $manager_id or (managers.`user_id` = users.`id` and managers.`manager_id` = $manager_id ) WHERE (users.`privileges` LIKE '%subuser%'  ) or users.`privileges` LIKE '%manager%'";
    $q = "SELECT DISTINCT  users.* FROM `gs_users` AS users INNER JOIN `manager_subaccount` AS managers ON users.manager_id = $manager_id or (managers.`user_id` = users.`id` and managers.`manager_id` = $manager_id ) WHERE (users.`privileges` LIKE '%subuser%'  ) or users.`privileges` LIKE '%manager%'";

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
            $subaccount_id = $row["id"];
            $username = $row['username'];
            $email = $row['email'];

            if ($row['active'] == 'true') {
                $active = '<img src="theme/images/tick-green.svg" />';
            } else {
                $active = '<img src="theme/images/remove-red.svg" style="width:12px;" />';
            }

            $privileges = json_decode($row['privileges'], true);

            $imeis = !empty($privileges['imei']) && is_string($privileges['imei']) ? explode(",", trim($privileges['imei'])) : [];
            $imeis = array_unique(array_filter($imeis, function ($value) {
                $value = is_string($value) ? trim($value) : null;
                return !empty($value);
            }));
            $imeis = count($imeis);

            $markers = !empty($privileges['marker']) && is_string($privileges['marker']) ? explode(",", trim($privileges['marker'])) : [];
            $markers = array_unique(array_filter($markers, function ($value) {
                $value = is_string($value) ? trim($value) : null;
                return !empty($value);
            }));
            $markers = count($markers);

            $routes = !empty($privileges['route']) && is_string($privileges['route']) ? explode(",", trim($privileges['route'])) : [];
            $routes = array_unique(array_filter($routes, function ($value) {
                $value = is_string($value) ? trim($value) : null;
                return !empty($value);
            }));
            $routes = count($routes);

            $zones = !empty($privileges['zone']) && is_string($privileges['zone']) ? explode(",", trim($privileges['zone'])) : [];
            $zones = array_unique(array_filter($zones, function ($value) {
                $value = is_string($value) ? trim($value) : null;
                return !empty($value);
            }));
            $zones = count($zones);

            $places = $markers . '/' . $routes . '/' . $zones;

            // set modify buttons
            $modify = '<a href="#" onclick="settingsSubaccountProperties(\'' . $subaccount_id . '\');" title="' . $la['EDIT'] . '"><img src="theme/images/edit.svg"/></a>';
            $modify .= '<a href="#" onclick="settingsSubaccountDelete(\'' . $subaccount_id . '\');" title="' . $la['DELETE'] . '"><img src="theme/images/remove3.svg"/></a>';
            // set row
            $response->rows[$i]['id'] = $subaccount_id;
            $response->rows[$i]['cell'] = [$username, $email, $active, $imeis, $places, $modify];
            $i++;
        }
    }

    header('Content-type: application/json');
    echo json_encode($response);
    die;
}
