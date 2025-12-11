<?php

session_start();
include('../init.php');
include('fn_common.php');
checkUserSession();

$get_command = isset($_GET['cmd']) ? trim($_GET['cmd']) : null;
$post_command = isset($_POST['cmd']) ? trim($_POST['cmd']) : null;

if ($get_command === 'logo_png') {
    if ($_SESSION["cpanel_privileges"] != 'super_admin') {
        die;
    }

    $postdata = file_get_contents("php://input");

    if (isset($postdata)) {
        $imageData = $postdata;
        $filteredData = substr($imageData, strpos($imageData, ",") + 1);

        $unencodedData = base64_decode($filteredData);

        $file_path = $gsValues['PATH_ROOT'] . 'img/logo.png';

        if (!isFilePathValid($file_path)) {
            die;
        }

        $fp = fopen($file_path, 'wb');
        fwrite($fp, $unencodedData);
        fclose($fp);

        $file_url = $gsValues['URL_ROOT'] . '/img/logo.png';
        echo $file_url;
    }
}

if ($get_command === 'logo_svg') {
    if ($_SESSION["cpanel_privileges"] != 'super_admin') {
        die;
    }

    $postdata = file_get_contents("php://input");

    if (isset($postdata)) {
        $imageData = $postdata;
        $filteredData = substr($imageData, strpos($imageData, ",") + 1);

        $unencodedData = base64_decode($filteredData);

        $file_path = $gsValues['PATH_ROOT'] . 'img/logo.svg';

        if (!isFilePathValid($file_path)) {
            die;
        }

        $fp = fopen($file_path, 'wb');
        fwrite($fp, $unencodedData);
        fclose($fp);

        $file_url = $gsValues['URL_ROOT'] . '/img/logo.svg';
        echo $file_url;
    }
}

if ($get_command === 'logo_small_png') {
    if ($_SESSION["cpanel_privileges"] != 'super_admin') {
        die;
    }

    $postdata = file_get_contents("php://input");

    if (isset($postdata)) {
        $imageData = $postdata;
        $filteredData = substr($imageData, strpos($imageData, ",") + 1);

        $unencodedData = base64_decode($filteredData);

        $file_path = $gsValues['PATH_ROOT'] . 'img/logo_small.png';

        if (!isFilePathValid($file_path)) {
            die;
        }

        $fp = fopen($file_path, 'wb');
        fwrite($fp, $unencodedData);
        fclose($fp);

        $file_url = $gsValues['URL_ROOT'] . '/img/logo_small.png';
        echo $file_url;
    }
}

if ($get_command === 'logo_small_svg') {
    if ($_SESSION["cpanel_privileges"] != 'super_admin') {
        die;
    }

    $postdata = file_get_contents("php://input");

    if (isset($postdata)) {
        $imageData = $postdata;
        $filteredData = substr($imageData, strpos($imageData, ",") + 1);

        $unencodedData = base64_decode($filteredData);

        $file_path = $gsValues['PATH_ROOT'] . 'img/logo_small.svg';

        if (!isFilePathValid($file_path)) {
            die;
        }

        $fp = fopen($file_path, 'wb');
        fwrite($fp, $unencodedData);
        fclose($fp);

        $file_url = $gsValues['URL_ROOT'] . '/img/logo_small.svg';
        echo $file_url;
    }
}

if ($get_command === 'favicon_png') {
    if ($_SESSION["cpanel_privileges"] != 'super_admin') {
        die;
    }

    $postdata = file_get_contents("php://input");

    if (isset($postdata)) {
        $imageData = $postdata;
        $filteredData = substr($imageData, strpos($imageData, ",") + 1);

        $unencodedData = base64_decode($filteredData);

        $file_path = $gsValues['PATH_ROOT'] . 'favicon.png';

        if (!isFilePathValid($file_path)) {
            die;
        }

        $fp = fopen($file_path, 'wb');
        fwrite($fp, $unencodedData);
        fclose($fp);

        $file_url = $gsValues['URL_ROOT'] . '/favicon.png';
        echo $file_url;
    }
}

if ($get_command === 'favicon_ico') {
    if ($_SESSION["cpanel_privileges"] != 'super_admin') {
        die;
    }

    $postdata = file_get_contents("php://input");

    if (isset($postdata)) {
        $imageData = $postdata;
        $filteredData = substr($imageData, strpos($imageData, ",") + 1);

        $unencodedData = base64_decode($filteredData);

        $file_path = $gsValues['PATH_ROOT'] . 'favicon.ico';

        if (!isFilePathValid($file_path)) {
            die;
        }

        $fp = fopen($file_path, 'wb');
        fwrite($fp, $unencodedData);
        fclose($fp);

        $file_url = $gsValues['URL_ROOT'] . '/favicon.ico';
        echo $file_url;
    }
}

if ($get_command === 'login_background') {
    if ($_SESSION["cpanel_privileges"] != 'super_admin') {
        die;
    }

    $postdata = file_get_contents("php://input");

    if (isset($postdata)) {
        $imageData = $postdata;
        $filteredData = substr($imageData, strpos($imageData, ",") + 1);

        $unencodedData = base64_decode($filteredData);

        $file_path = $gsValues['PATH_ROOT'] . 'img/login-background.jpg';

        if (!isFilePathValid($file_path)) {
            die;
        }

        $fp = fopen($file_path, 'wb');
        fwrite($fp, $unencodedData);
        fclose($fp);

        $file_url = $gsValues['URL_ROOT'] . '/img/login-background.jpg';
        echo $file_url;
    }
}

if ($get_command === 'driver_photo') {
    $postdata = file_get_contents("php://input");

    if (isset($postdata)) {
        $imageData = $postdata;
        $filteredData = substr($imageData, strpos($imageData, ",") + 1);

        $unencodedData = base64_decode($filteredData);

        $file_path = $gsValues['PATH_ROOT'] . 'data/user/drivers/' . $_SESSION["user_id"] . '_temp.png';
        $file_url = $gsValues['URL_ROOT'] . '/data/user/drivers/' . $_SESSION["user_id"] . '_temp.png';

        if (!isFilePathValid($file_path)) {
            die;
        }

        $fp = fopen($file_path, 'wb');
        fwrite($fp, $unencodedData);
        fclose($fp);

        echo $file_url;
    }
}

if ($get_command === 'object_icon_png') {
    $postdata = file_get_contents("php://input");

    if (isset($postdata)) {
        $imageData = $postdata;
        $filteredData = substr($imageData, strpos($imageData, ",") + 1);

        $unencodedData = base64_decode($filteredData);

        $file_path = $gsValues['PATH_ROOT'] . 'data/user/objects/' . $_SESSION["user_id"] . '_' . md5(gmdate("Y-m-d H:i:s")) . '.png';

        if (!isFilePathValid($file_path)) {
            die;
        }

        $fp = fopen($file_path, 'wb');
        fwrite($fp, $unencodedData);
        fclose($fp);
    }
}

if ($get_command === 'object_icon_svg') {
    $postdata = file_get_contents("php://input");

    if (isset($postdata)) {
        $imageData = $postdata;
        $filteredData = substr($imageData, strpos($imageData, ",") + 1);

        $unencodedData = base64_decode($filteredData);

        $file_path = $gsValues['PATH_ROOT'] . 'data/user/objects/' . $_SESSION["user_id"] . '_' . md5(gmdate("Y-m-d H:i:s")) . '.svg';

        if (!isFilePathValid($file_path)) {
            die;
        }

        $fp = fopen($file_path, 'wb');
        fwrite($fp, $unencodedData);
        fclose($fp);
    }
}

if ($get_command === 'places_icon_png') {
    $postdata = file_get_contents("php://input");

    if (isset($postdata)) {
        $imageData = $postdata;
        $filteredData = substr($imageData, strpos($imageData, ",") + 1);

        $unencodedData = base64_decode($filteredData);

        $file_path = $gsValues['PATH_ROOT'] . 'data/user/places/' . $_SESSION["user_id"] . '_' . md5(gmdate("Y-m-d H:i:s")) . '.png';

        if (!isFilePathValid($file_path)) {
            die;
        }

        $fp = fopen($file_path, 'wb');
        fwrite($fp, $unencodedData);
        fclose($fp);
    }
}

if ($get_command === 'places_icon_svg') {
    $postdata = file_get_contents("php://input");

    if (isset($postdata)) {
        $imageData = $postdata;
        $filteredData = substr($imageData, strpos($imageData, ",") + 1);

        $unencodedData = base64_decode($filteredData);

        $file_path = $gsValues['PATH_ROOT'] . 'data/user/places/' . $_SESSION["user_id"] . '_' . md5(gmdate("Y-m-d H:i:s")) . '.svg';

        if (!isFilePathValid($file_path)) {
            die;
        }

        $fp = fopen($file_path, 'wb');
        fwrite($fp, $unencodedData);
        fclose($fp);
    }
}

