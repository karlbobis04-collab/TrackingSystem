<?php

set_time_limit(300);

session_start();
include('../init.php');
include('fn_common.php');
include('fn_route.php');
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

if ($post_command === 'deprecated_load_route_data') {
    $t = time();
    $imei = $_POST['imei'];
    $dtf = $_POST['dtf'];
    $dtt = $_POST['dtt'];
    $min_stop_duration = $_POST['min_stop_duration'];

    if (!checkUserToObjectPrivileges($user_id, $imei)) {
        exit(0);
    }

    $result = getRoute($user_id, $imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $min_stop_duration, true);
    $language_direction = isset($_SESSION['language']) && $_SESSION['language'] === 'arabic' ? 'rtl' : 'ltr';
    if ($language_direction === 'rtl') {
        require_once __DIR__ . '/../tools/ar-php-master/src/Arabic.php';

        $i18nArabic = new \ArPHP\I18N\Arabic();

        if (!empty($result['stops']) && is_array($result['stops'])) {
            foreach ($result['stops'] as $key => $item) {
                if (!empty($item[8])) {
                    $result['stops'][$key][8] = $i18nArabic->utf8Glyphs($item[8]);
                }
                if (!empty($item[11])) {
                    $result['stops'][$key][11] = $i18nArabic->utf8Glyphs($item[11]);
                }
            }
        }
        if (!empty($result['drives']) && is_array($result['drives'])) {
            foreach ($result['drives'] as $key => $item) {
                if (!empty($item[6])) {
                    $result['drives'][$key][6] = $i18nArabic->utf8Glyphs($item[6]);
                }
                if (!empty($item[12])) {
                    $result['drives'][$key][12] = $i18nArabic->utf8Glyphs($item[12]);
                }
            }
        }
    }

    header('Content-type: application/json');

    echo json_encode($result);
    exit(0);
}

if ($post_command === 'load_route_data') {
    $t = time();
    $imei = $_POST['imei'];
    $dtf = $_POST['dtf'];
    $dtt = $_POST['dtt'];
    $min_stop_duration = $_POST['min_stop_duration'];

    if (!checkUserToObjectPrivileges($user_id, $imei)) {
        exit(0);
    }

    $result = getRoute($user_id, $imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $min_stop_duration, true);

    /**
    $language_direction = isset($_SESSION['language']) && $_SESSION['language'] === 'arabic' ? 'rtl' : 'ltr';
    $result = getRoute($user_id, $imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $min_stop_duration, true);
    if (!empty($result['stops']) && is_array($result['stops'])) {
        foreach ($result['stops'] as $key => $value) {
            $diff = strtotime($value[7]) - strtotime($value[6]);
            $event_duration_label = getTimeDetailsMultiLanguage($diff, true, $language_direction);
            if ($event_duration_label) {
                $result['stops'][$key][8] = $event_duration_label;
            }
        }
    }
    if (!empty($result['drives']) && is_array($result['drives']) && $language_direction === 'rtl') {
        $arabic = $arabic ?? new Arabic();
        foreach ($result['drives'] as $key => $value) {
            $result['drives'][$key][6] = $arabic->utf8Glyphs($value[6], 200, true, true);
        }
    }
    */

    header('Content-type: application/json');

    echo json_encode($result);
    exit(0);
}

if ($post_command === 'delete_selected_msgs') {
    if ($_SESSION["obj_history_clear"] == 'true') {
        $imei = $_POST["imei"];
        $items = $_POST["items"];

        for ($i = 0; $i < count($items); ++$i) {
            $item = $items[$i];

            $q = "DELETE FROM `gs_object_data_" . $imei . "` WHERE `dt_tracker`='" . $item . "'";
            $r = mysqli_query($ms, $q);
        }

        echo 'OK';
    }

    die;
}

if ($get_command === 'load_msg_list_empty') {
    $response = new stdClass();
    $response->page = 1;
    $response->total = 1;
    $response->records = 0;

    header('Content-type: application/json');
    echo json_encode($response);
    die;
}

if ($get_command === 'load_msg_list') {
    $imei = $_GET['imei'];
    $dtf = convUserUTCTimezone($_GET['dtf']);
    $dtt = convUserUTCTimezone($_GET['dtt']);

    if (!checkUserToObjectPrivileges($user_id, $imei)) {
        die;
    }

    $page = $_GET['page']; // get the requested page
    $limit = $_GET['rows']; // get how many rows we want to have into the grid
    $sidx = $_GET['sidx']; // get index row - i.e. user click to sort
    $sord = $_GET['sord']; // get the direction

    if (!$sidx) $sidx = 1;

    // get records number
    $q = "SELECT DISTINCT	dt_server,
					dt_tracker,
					lat,
					lng,
					altitude,
					angle,
					speed,
					params
					FROM `gs_object_data_" . $imei . "` WHERE dt_tracker BETWEEN '" . $dtf . "' AND '" . $dtt . "'";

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
            $dt_server = convUserTimezone($row['dt_server']);
            $dt_tracker = convUserTimezone($row['dt_tracker']);

            $row['lat'] = sprintf('%0.6f', $row['lat']);
            $row['lng'] = sprintf('%0.6f', $row['lng']);

            $row['altitude'] = convAltitudeUnits($row['altitude'], 'km', $_SESSION["unit_distance"]) . ' ' . $la["UNIT_HEIGHT"];
            $row['speed'] = convSpeedUnits($row['speed'], 'km', $_SESSION["unit_distance"]) . ' ' . $la["UNIT_SPEED"];

            $row['params'] = trim($row['params']);
            if (!empty($row['params'])) {
                $row['params'] = json_decode($row['params'], true);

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

                if (array_key_exists('io109', $row['params'])) {
                    $hex = (string) $row['params']['io109'];
                    if (is_hex_string_2($hex)) {
                        // Decode hex to ASCII bytes
                        $decoded = convert_hex2bin_2($hex);
                        // Remove CRLF if present at the start or end
                        // Covers: "\r\n...","...\r\n","\r...","\n...","...\r","...\n"
                        $decoded = preg_replace('/^(?:\r\n|\r|\n)|(?:\r\n|\r|\n)$/', '', $decoded);
                        // Re-encode to hex (uppercase), ensuring no CR/LF remains
                        $rehex = strtoupper(bin2hex($decoded));
                        $row['params']['io109'] = $rehex;
                    }
                }

                $arr_params = [];
                foreach ($row['params'] as $key => $value) {
                    array_push($arr_params, $key . '=' . $value);
                }

                $row['params'] = implode(', ', $arr_params);
            }

            //$response->rows[$i]['id'] = $i;
            $response->rows[$i]['id'] = $row['dt_tracker'];
            $response->rows[$i]['cell'] = [$dt_tracker, $dt_server, $row['lat'], $row['lng'], $row['altitude'], $row['angle'], $row['speed'], $row['params']];
            $i++;
        }
    }

    header('Content-type: application/json');
    echo json_encode($response);
    die;
}

function convert_hex2bin_2($str)
{
    $sbin = "";
    $len = strlen($str);
    for ($i = 0; $i < $len; $i += 2) {
        $sbin .= pack("H*", substr($str, $i, 2));
    }
    return $sbin;
}

// Helper to validate hex string (uppercase/lowercase, even length)
function is_hex_string_2($hex): bool
{
    if (!is_string($hex) || $hex === '') {
        return false;
    }
    if ((strlen($hex) % 2) !== 0) {
        return false;
    }
    return (bool) preg_match('/^[0-9a-fA-F]+$/', $hex);
}
