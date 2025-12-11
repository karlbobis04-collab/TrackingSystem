<?php

session_start();
include('../init.php');
include('fn_common.php');

$get_command = isset($_GET['cmd']) ? trim($_GET['cmd']) : null;
$post_command = isset($_POST['cmd']) ? trim($_POST['cmd']) : null;

if ($post_command === 'load_language') {
    if (isset($_SESSION["language"])) {
        $lng = $_SESSION["language"];
    } else {
        $lng = $gsValues['LANGUAGE'];
    }

    if (isset($_SESSION["units"])) {
        loadLanguage($lng, $_SESSION["units"]);
    } else {
        loadLanguage($lng);
    }

    echo json_encode($la);
    die;
}
