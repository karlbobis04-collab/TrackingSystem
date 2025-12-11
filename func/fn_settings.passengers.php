<?php

session_start();
include('../init.php');
include('fn_common.php');
checkUserSession();

loadLanguage($_SESSION["language"], $_SESSION["units"]);

// check privileges
if ($_SESSION["privileges"] == 'subuser') {
    $user_id = $_SESSION["manager_id"];
} else {
    $user_id = $_SESSION["user_id"];
}

$get_command = isset($_GET['cmd']) ? trim($_GET['cmd']) : null;
$post_command = isset($_POST['cmd']) ? trim($_POST['cmd']) : null;

if ($post_command === 'delete_object_passenger') {
    $passenger_id = $_POST["passenger_id"];

    $q = "DELETE FROM `gs_user_object_passengers` WHERE `passenger_id`='" . $passenger_id . "' AND `user_id`='" . $user_id . "'";
    $r = mysqli_query($ms, $q);

    echo 'OK';
    die;
}

if ($post_command === 'delete_selected_object_passengers') {
    $items = $_POST["items"];

    for ($i = 0; $i < count($items); ++$i) {
        $item = $items[$i];

        $q = "DELETE FROM `gs_user_object_passengers` WHERE `passenger_id`='" . $item . "' AND `user_id`='" . $user_id . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($post_command === 'save_object_passenger') {
    $passenger_id = $_POST["passenger_id"];
    $passenger_name = $_POST["passenger_name"];
    $passenger_assign_id = strtoupper($_POST["passenger_assign_id"]);
    $passenger_idn = $_POST["passenger_idn"];
    $passenger_address = $_POST["passenger_address"];
    $passenger_phone = $_POST["passenger_phone"];
    $passenger_email = $_POST["passenger_email"];
    $passenger_desc = $_POST["passenger_desc"];

    if ($passenger_id == 'false') {
        $q = "INSERT INTO `gs_user_object_passengers`(	`user_id`,
									`passenger_name`,
									`passenger_assign_id`,
									`passenger_idn`,
									`passenger_address`,
									`passenger_phone`,
									`passenger_email`,
									`passenger_desc`)
									VALUES
									('" . $user_id . "',
									 '" . $passenger_name . "',
									 '" . $passenger_assign_id . "',
									 '" . $passenger_idn . "',
									 '" . $passenger_address . "',
									 '" . $passenger_phone . "',
									 '" . $passenger_email . "',
									 '" . $passenger_desc . "')";
    } else {
        $q = "UPDATE `gs_user_object_passengers` SET  	`passenger_name`='" . $passenger_name . "',
									`passenger_assign_id`='" . $passenger_assign_id . "',
									`passenger_idn`='" . $passenger_idn . "',
									`passenger_address`='" . $passenger_address . "',
									`passenger_phone`='" . $passenger_phone . "',
									`passenger_email`='" . $passenger_email . "',
									`passenger_desc`='" . $passenger_desc . "'
									WHERE `passenger_id`='" . $passenger_id . "'";
    }

    $r = mysqli_query($ms, $q);

    echo 'OK';
    die;
}

if ($get_command === 'load_object_passenger_list') {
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

    $q = "SELECT * FROM `gs_user_object_passengers` WHERE `user_id`='" . $user_id . "'";

    if ($search != '') {
        $q .= " AND (UPPER(`passenger_name`) LIKE '%$search%')";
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
            $passenger_id = $row['passenger_id'];
            $passenger_name = $row['passenger_name'];
            $passenger_idn = $row["passenger_idn"];
            $passenger_desc = $row['passenger_desc'];

            // set modify buttons
            $modify = '<a href="#" onclick="settingsObjectPassengerProperties(\'' . $passenger_id . '\');"  title="' . $la['EDIT'] . '"><img src="theme/images/edit.svg" /></a>';
            $modify .= '<a href="#" onclick="settingsObjectPassengerDelete(\'' . $passenger_id . '\');"  title="' . $la['DELETE'] . '"><img src="theme/images/remove3.svg" /></a>';
            // set row
            $response->rows[$i]['id'] = $passenger_id;
            $response->rows[$i]['cell'] = [$passenger_name, $passenger_idn, $passenger_desc, $modify];
            $i++;
        }
    }

    header('Content-type: application/json');
    echo json_encode($response);
    die;
}

if ($post_command === 'load_object_passenger_data') {
    $passenger_id = $_POST["passenger_id"];

    $q = "SELECT * FROM `gs_user_object_passengers` WHERE `passenger_id`='" . $passenger_id . "' AND `user_id`='" . $user_id . "'";
    $r = mysqli_query($ms, $q);
    $row = mysqli_fetch_array($r);

    $result = ['name' => $row['passenger_name'],
        'assign_id' => $row['passenger_assign_id'],
        'idn' => $row['passenger_idn'],
        'address' => $row['passenger_address'],
        'phone' => $row['passenger_phone'],
        'email' => $row['passenger_email'],
        'desc' => $row['passenger_desc'],
    ];

    echo json_encode($result);
    die;
}
