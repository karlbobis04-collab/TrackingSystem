<?php

session_start();
include('../init.php');
include('fn_common.php');
include('../tools/sms.php');
checkUserSession();

loadLanguage($_SESSION["language"], $_SESSION["units"]);

$get_command = isset($_GET['cmd']) ? trim($_GET['cmd']) : null;
$post_command = isset($_POST['cmd']) ? trim($_POST['cmd']) : null;

if ($post_command === 'clear_sms_queue') {
    clearSMSAPPQueue($_SESSION['sms_gateway_identifier']);
    echo 'OK';

    die;
}

if ($post_command === 'load_server_data') {
    $custom_maps = [];

    $q = "SELECT * FROM `gs_maps` ORDER BY `name` ASC";
    $r = mysqli_query($ms, $q);

    while ($row = mysqli_fetch_array($r)) {
        $map_id = $row['map_id'];
        $name = $row['name'];
        $active = $row['active'];
        $type = $row['type'];
        $url = $row['url'];
        $layers = $row['layers'];

        $layer_id = 'map_' . strtolower($name) . '_' . $map_id;

        if ($active == 'true') {
            $custom_maps[] = ['layer_id' => $layer_id, 'name' => $name, 'active' => $active, 'type' => $type, 'url' => $url, 'layers' => $layers];
        }
    }

    if (($gsValues['MAP_OSM'] == 'true') && ($_SESSION['privileges_map_osm'] == true)) {
        $map_osm = 'true';
    } else {
        $map_osm = 'false';
    }
    if (($gsValues['MAP_BING'] == 'true') && ($_SESSION['privileges_map_bing'] == true)) {
        $map_bing = 'true';
    } else {
        $map_bing = 'false';
    }
    if (($gsValues['MAP_GOOGLE'] == 'true') && ($_SESSION['privileges_map_google'] == true)) {
        $map_google = 'true';
    } else {
        $map_google = 'false';
    }
    if (($gsValues['MAP_GOOGLE_STREET_VIEW'] == 'true') && ($_SESSION['privileges_map_google_street_view'] == true)) {
        $map_google_street_view = 'true';
    } else {
        $map_google_street_view = 'false';
    }
    if (($gsValues['MAP_GOOGLE_TRAFFIC'] == 'true') && ($_SESSION['privileges_map_google_traffic'] == true)) {
        $map_google_traffic = 'true';
    } else {
        $map_google_traffic = 'false';
    }
    if (($gsValues['MAP_MAPBOX'] == 'true') && ($_SESSION['privileges_map_mapbox'] == true)) {
        $map_mapbox = 'true';
    } else {
        $map_mapbox = 'false';
    }
    if (($gsValues['MAP_ARCGIS'] == 'true') && ($_SESSION['privileges_map_arcgis'] == true)) {
        $map_arcgis = 'true';
    } else {
        $map_arcgis = 'false';
    }
    if (($gsValues['MAP_YANDEX'] == 'true') && ($_SESSION['privileges_map_yandex'] == true)) {
        $map_yandex = 'true';
    } else {
        $map_yandex = 'false';
    }

    $result = ['url_root' => $gsValues['URL_ROOT'],
        'map_custom' => $custom_maps,
        'map_osm' => $map_osm,
        'map_bing' => $map_bing,
        'map_google' => $map_google,
        'map_google_street_view' => $map_google_street_view,
        'map_google_traffic' => $map_google_traffic,
        'map_mapbox' => $map_mapbox,
        'map_arcgis' => $map_arcgis,
        'map_yandex' => $map_yandex,
        'map_bing_key' => $gsValues['MAP_BING_KEY'],
        'map_mapbox_key' => $gsValues['MAP_MAPBOX_KEY'],
        'map_arcgis_key' => $gsValues['MAP_ARCGIS_KEY'],
        'routing_osmr_service_url' => $gsValues['ROUTING_OSMR_SERVICE_URL'],
        'map_layer' => $gsValues['MAP_LAYER'],
        'map_zoom' => $gsValues['MAP_ZOOM'],
        'map_lat' => $gsValues['MAP_LAT'],
        'map_lng' => $gsValues['MAP_LNG'],
        'address_display_object_data_list' => $gsValues['ADDRESS_DISPLAY_OBJECT_DATA_LIST'],
        'address_display_event_data_list' => $gsValues['ADDRESS_DISPLAY_EVENT_DATA_LIST'],
        'address_display_history_route_data_list' => $gsValues['ADDRESS_DISPLAY_HISTORY_ROUTE_DATA_LIST'],
        'notify_obj_expire' => $gsValues['NOTIFY_OBJ_EXPIRE'],
        'notify_obj_expire_period' => $gsValues['NOTIFY_OBJ_EXPIRE_PERIOD'],
        'notify_account_expire' => $gsValues['NOTIFY_ACCOUNT_EXPIRE'],
        'notify_account_expire_period' => $gsValues['NOTIFY_ACCOUNT_EXPIRE_PERIOD'],
        'sim_number' => $gsValues['SIM_NUMBER'],
        'object_control_default_templates' => $gsValues['OBJECT_CONTROL_DEFAULT_TEMPLATES']];

    echo json_encode($result);
    die;
}

if ($post_command === 'load_user_data') {
    // dashboard
    if (($_SESSION['dashboard'] == '') || (json_decode($_SESSION['dashboard'], true) == null)) {
        $dashboard = ['open_after_login' => false];
    } else {
        $dashboard = json_decode($_SESSION['dashboard'], true);
    }

    // groups_collapsed
    $default = ['objects' => false,
        'markers' => false,
        'routes' => false,
        'zones' => false,
    ];

    if (($_SESSION['groups_collapsed'] == '') || (json_decode($_SESSION['groups_collapsed'], true) == null)) {
        $groups_collapsed = $default;
    } else {
        $groups_collapsed = json_decode($_SESSION['groups_collapsed'], true);

        if (!isset($groups_collapsed["objects"])) {
            $groups_collapsed["objects"] = $default["objects"];
        }
        if (!isset($groups_collapsed["markers"])) {
            $groups_collapsed["markers"] = $default["markers"];
        }
        if (!isset($groups_collapsed["routes"])) {
            $groups_collapsed["routes"] = $default["routes"];
        }
        if (!isset($groups_collapsed["zones"])) {
            $groups_collapsed["objects"] = $default["zones"];
        }
    }

    // ohc
    $default = ['no_connection' => false,
        'no_connection_color' => '#FFAEAE',
        'stopped' => false,
        'stopped_color' => '#FFAEAE',
        'moving' => false,
        'moving_color' => '#B0E57C',
        'engine_idle' => false,
        'engine_idle_color' => '#FFF0AA',
        'event_sos' => false,
        'event_sos_color' => '#B4D8E7',
    ];

    if (($_SESSION['ohc'] == '') || (json_decode($_SESSION['ohc'], true) == null)) {
        $ohc = $default;
    } else {
        $ohc = json_decode($_SESSION['ohc'], true);

        if (!isset($ohc["no_connection"])) {
            $ohc["no_connection"] = $default["no_connection"];
        }
        if (!isset($ohc["no_connection_color"])) {
            $ohc["no_connection_color"] = $default["no_connection_color"];
        }
        if (!isset($ohc["stopped"])) {
            $ohc["stopped"] = $default["stopped"];
        }
        if (!isset($ohc["stopped_color"])) {
            $ohc["stopped_color"] = $default["stopped_color"];
        }
        if (!isset($ohc["moving"])) {
            $ohc["moving"] = $default["moving"];
        }
        if (!isset($ohc["moving_color"])) {
            $ohc["moving_color"] = $default["moving_color"];
        }
        if (!isset($ohc["engine_idle"])) {
            $ohc["engine_idle"] = $default["engine_idle"];
        }
        if (!isset($ohc["engine_idle_color"])) {
            $ohc["engine_idle_color"] = $default["engine_idle_color"];
        }
        if (!isset($ohc["event_sos"])) {
            $ohc["event_sos"] = $default["event_sos"];
        }
        if (!isset($ohc["event_sos_color"])) {
            $ohc["event_sos_color"] = $default["event_sos_color"];
        }
    }

    if (($_SESSION['info'] == '') || (json_decode($_SESSION['info'], true) == null)) {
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
    } else {
        $info = json_decode($_SESSION['info'], true);
    }

    // get usage counters
    $q = "SELECT * FROM `gs_users` WHERE `id`='" . $_SESSION["user_id"] . "'";
    $r = mysqli_query($ms, $q);
    $row = mysqli_fetch_array($r);

    $usage_email_daily_cnt = $row['usage_email_daily_cnt'];
    $usage_sms_daily_cnt = $row['usage_sms_daily_cnt'];
    $usage_webhook_daily_cnt = $row['usage_webhook_daily_cnt'];
    $usage_api_daily_cnt = $row['usage_api_daily_cnt'];

    $result = [
        'id' => (int) $row["id"],
        'username' => $_SESSION["username"],
        'email' => $_SESSION["email"],
        'manager_id' => $_SESSION["manager_id"] ?? 0,
        'cpanel_privileges' => $_SESSION["cpanel_privileges"],
        'privileges' => $_SESSION["privileges"],
        'privileges_imei' => $_SESSION["privileges_imei"],
        'privileges_marker' => $_SESSION["privileges_marker"],
        'privileges_route' => $_SESSION["privileges_route"],
        'privileges_zone' => $_SESSION["privileges_zone"],
        'privileges_dashboard' => $_SESSION["privileges_dashboard"],
        'privileges_kml' => $_SESSION["privileges_kml"],
        'privileges_history' => $_SESSION["privileges_history"],
        'privileges_reports' => $_SESSION["privileges_reports"],
        'privileges_tachograph' => $_SESSION["privileges_tachograph"],
        'privileges_tasks' => $_SESSION["privileges_tasks"],
        'privileges_rilogbook' => $_SESSION["privileges_rilogbook"],
        'privileges_dtc' => $_SESSION["privileges_dtc"],
        'privileges_maintenance' => $_SESSION["privileges_maintenance"],
        'privileges_expenses' => $_SESSION["privileges_expenses"],
        'privileges_object_control' => $_SESSION["privileges_object_control"],
        'privileges_image_gallery' => $_SESSION["privileges_image_gallery"],
        'privileges_chat' => $_SESSION["privileges_chat"],
        'privileges_subaccounts' => $_SESSION["privileges_subaccounts"],
        'billing' => $_SESSION["billing"],
        'obj_add' => $_SESSION["obj_add"],
        'obj_limit' => $_SESSION["obj_limit"],
        'obj_limit_num' => $_SESSION["obj_limit_num"],
        'obj_days' => $_SESSION["obj_days"],
        'obj_days_dt' => $_SESSION["obj_days_dt"],
        'obj_edit' => $_SESSION["obj_edit"],
        'obj_delete' => $_SESSION["obj_delete"],
        'obj_history_clear' => $_SESSION["obj_history_clear"],
        'chat_notify' => $_SESSION['chat_notify'],
        'dashboard' => $dashboard,
        'map_sp' => $_SESSION['map_sp'],
        'map_is' => $_SESSION['map_is'],
        'map_rc' => $_SESSION['map_rc'],
        'map_rhc' => $_SESSION['map_rhc'],
        'map_ocp' => $_SESSION['map_ocp'],
        'groups_collapsed' => $groups_collapsed,
        'od' => $_SESSION['od'],
        'ohc' => $ohc,
        'datalist' => $_SESSION['datalist'],
        'datalist_items' => $_SESSION['datalist_items'],
        'push_notify_desktop' => $_SESSION['push_notify_desktop'],
        'push_notify_mobile' => $_SESSION['push_notify_mobile'],
        'push_notify_mobile_interval' => $_SESSION['push_notify_mobile_interval'],
        'sms_gateway' => $_SESSION['sms_gateway'],
        'sms_gateway_type' => $_SESSION['sms_gateway_type'],
        'sms_gateway_url' => $_SESSION['sms_gateway_url'],
        'sms_gateway_identifier' => $_SESSION['sms_gateway_identifier'],
        'sms_gateway_total_in_queue' => getSMSAPPTotalInQueue($_SESSION['sms_gateway_identifier']),
        'startup_tab' => $_SESSION["startup_tab"],
        'language' => $_SESSION["language"],
        'unit_distance' => $_SESSION["unit_distance"],
        'unit_capacity' => $_SESSION["unit_capacity"],
        'unit_temperature' => $_SESSION["unit_temperature"],
        'currency' => $_SESSION["currency"],
        'timezone' => $_SESSION["timezone"],
        'dst' => $_SESSION["dst"],
        'dst_start' => $_SESSION["dst_start"],
        'dst_end' => $_SESSION["dst_end"],
        'info' => $info,
        'usage_email_daily' => $_SESSION["usage_email_daily"],
        'usage_sms_daily' => $_SESSION["usage_sms_daily"],
        'usage_webhook_daily' => $_SESSION["usage_webhook_daily"],
        'usage_api_daily' => $_SESSION["usage_api_daily"],
        'usage_email_daily_cnt' => $usage_email_daily_cnt,
        'usage_sms_daily_cnt' => $usage_sms_daily_cnt,
        'usage_webhook_daily_cnt' => $usage_webhook_daily_cnt,
        'usage_api_daily_cnt' => $usage_api_daily_cnt,
    ];

    echo json_encode($result);
    die;
}

if ($post_command === 'save_user_settings') {
    $sms_gateway = $_POST["sms_gateway"];
    $sms_gateway_type = $_POST["sms_gateway_type"];
    $sms_gateway_url = $_POST["sms_gateway_url"];
    $sms_gateway_identifier = $_POST["sms_gateway_identifier"];

    $chat_notify = $_POST["chat_notify"];
    $dashboard = $_POST["dashboard"];
    $map_sp = $_POST["map_sp"];
    $map_is = $_POST["map_is"];
    $map_rc = $_POST["map_rc"];
    $map_rhc = $_POST["map_rhc"];
    $map_ocp = $_POST["map_ocp"];
    $groups_collapsed = $_POST["groups_collapsed"];
    $od = $_POST["od"];
    $ohc = $_POST["ohc"];
    $datalist = $_POST["datalist"];
    $datalist_items = $_POST["datalist_items"];
    $push_notify_desktop = $_POST["push_notify_desktop"];
    $push_notify_mobile = $_POST["push_notify_mobile"];
    $push_notify_mobile_interval = $_POST["push_notify_mobile_interval"];
    $language = $_POST["language"];
    $startup_tab = $_POST["startup_tab"];
    $units = $_POST["units"];
    $currency = $_POST["currency"];
    $timezone = $_POST["timezone"];
    $dst = $_POST["dst"];
    $dst_start = $_POST["dst_start"];
    $dst_end = $_POST["dst_end"];
    $info = $_POST["info"];
    $old_password = $_POST["old_password"];
    $new_password = $_POST["new_password"];

    $q = "UPDATE `gs_users` SET ";

    if ($sms_gateway != 'na') {
        $q .= "`sms_gateway`='" . $sms_gateway . "',";
    }

    if ($sms_gateway_type != 'na') {
        $q .= "`sms_gateway_type`='" . $sms_gateway_type . "',";
    }

    if ($sms_gateway_url != 'na') {
        $q .= "`sms_gateway_url`='" . $sms_gateway_url . "',";
    }

    if ($sms_gateway_identifier != 'na') {
        $q .= "`sms_gateway_identifier`='" . $sms_gateway_identifier . "',";
    }

    if ($chat_notify != 'na') {
        $q .= "`chat_notify`='" . $chat_notify . "',";
    }

    if ($dashboard != 'na') {
        $q .= "`dashboard`='" . $dashboard . "',";
    }

    $q .= "`map_sp`='" . $map_sp . "',";

    $q .= "`map_is`='" . $map_is . "',";

    if ($map_rc != 'na') {
        $q .= "`map_rc`='" . $map_rc . "',";
    }

    if ($map_rhc != 'na') {
        $q .= "`map_rhc`='" . $map_rhc . "',";
    }

    if ($map_ocp != 'na') {
        $q .= "`map_ocp`='" . $map_ocp . "',";
    }

    if ($groups_collapsed != 'na') {
        $q .= "`groups_collapsed`='" . $groups_collapsed . "',";
    }

    if ($od != 'na') {
        $q .= "`od`='" . $od . "',";
    }

    if ($ohc != 'na') {
        $q .= "`ohc`='" . $ohc . "',";
    }

    if ($datalist != 'na') {
        $q .= "`datalist`='" . $datalist . "',";
    }

    if ($datalist_items != 'na') {
        $q .= "`datalist_items`='" . $datalist_items . "',";
    }

    if ($push_notify_desktop != 'na') {
        $q .= "`push_notify_desktop`='" . $push_notify_desktop . "',";
    }

    if ($push_notify_mobile != 'na') {
        $q .= "`push_notify_mobile`='" . $push_notify_mobile . "',";
    }

    if ($push_notify_mobile_interval != 'na') {
        $q .= "`push_notify_mobile_interval`='" . $push_notify_mobile_interval . "',";
    }

    if ($info != 'na') {
        $q .= "`info`='" . $info . "',";
    }

    if ($currency != 'na') {
        $q .= "`currency`='" . $currency . "',";
    }

    if ($startup_tab != 'na') {
        $q .= "`startup_tab`='" . $startup_tab . "',";
    }

    $q .= "`language`='" . $language . "',
			`units`='" . $units . "',
			`timezone`='" . $timezone . "'";

    $q .= "WHERE `id`='" . $_SESSION["user_id"] . "'";
    $r = mysqli_query($ms, $q);

    // dst
    if ($dst != 'na') {
        $q = "UPDATE `gs_users` SET dst='" . $dst . "', dst_start='" . $dst_start . "', dst_end='" . $dst_end . "' WHERE `id`='" . $_SESSION["user_id"] . "'";
        $r = mysqli_query($ms, $q);
    }

    // password
    if ($new_password != '') {
        $q = "SELECT * FROM `gs_users` WHERE `id`='" . $_SESSION["user_id"] . "' AND `password`='" . md5($old_password) . "' LIMIT 1";
        $r = mysqli_query($ms, $q);
        $row = mysqli_fetch_array($r);

        if ($row) {
            $q = "UPDATE `gs_users` SET password='" . md5($new_password) . "' WHERE `id`='" . $_SESSION["user_id"] . "'";
            $r = mysqli_query($ms, $q);
        } else {
            echo 'ERROR_INCORRECT_PASSWORD';
            die;
        }
    }

    $raw = $_POST['settings'] ?? [];
    $settings = is_string($raw) ? (json_decode($raw, true) ?: []) : (is_array($raw) ? $raw : []);

    $mfa_verify_with_email_enabled = false;
    if (isset($settings['security']['mfa_verify_with_email_enabled'])) {
        $val = filter_var($settings['security']['mfa_verify_with_email_enabled'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        $mfa_verify_with_email_enabled = ($val === true);
    }

    $mfa = $mfa_verify_with_email_enabled ? 1 : 0;

    $stmt = mysqli_prepare($ms, "UPDATE `gs_users` SET `mfa_verify_with_email_enabled` = ? WHERE `id` = ?");
    if ($stmt === false) {
        throw new RuntimeException('Failed to prepare MFA setting update: ' . mysqli_error($ms));
    }

    mysqli_stmt_bind_param($stmt, 'ii', $mfa, $_SESSION["user_id"]);

    if (!mysqli_stmt_execute($stmt)) {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Failed to apply MFA setting update: ' . $err);
    }

    mysqli_stmt_close($stmt);

    echo 'OK';
    die;
}

if ($post_command === 'save_user_language') {
    $language = $_POST["language"];

    $q = "UPDATE `gs_users` SET `language`='" . $language . "' WHERE `id`='" . $_SESSION["user_id"] . "'";
    $r = mysqli_query($ms, $q);

    echo 'OK';
    die;
}

if ($post_command === 'save_user_security_settings') {
    $user_id = !empty($_POST['user_id']) ? (int) $_POST['user_id'] : null;

    if (!is_loggedin_user_has_privileges(['admin', 'super_admin']) && $_SESSION['user_id'] != $user_id) {
        header('HTTP/1.1 403 Forbidden');
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'status' => 'error',
            'code' => 403,
            'message' => 'Access denied',
        ]);
        exit(0);
    }

    $sql = "SELECT id, username, email, language, email_confirmed, mfa_verify_with_email_enabled FROM gs_users WHERE `id`='" . $user_id . "' LIMIT 1";
    $user = mysqli_fetch_array(mysqli_query($ms, $sql), MYSQLI_ASSOC);
    if (empty($user)) {
        header('HTTP/1.1 404 Not Found');
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'status' => 'error',
            'code' => 404,
            'message' => 'User not found',
        ]);
        exit(0);
    }

    if (!$user['email_confirmed']) {
        header('HTTP/1.1 400 Bad Request');
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'status' => 'error',
            'code' => 400,
            'message' => 'Email not confirmed',
        ]);
        exit(0);
    }

    $raw = $_POST['settings'] ?? [];
    $settings = is_string($raw) ? (json_decode($raw, true) ?: []) : (is_array($raw) ? $raw : []);

    $mfa_verify_with_email_enabled = false;
    if (isset($settings['security']['mfa_verify_with_email_enabled'])) {
        $val = filter_var($settings['security']['mfa_verify_with_email_enabled'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        $mfa_verify_with_email_enabled = ($val === true);
    }

    $mfa = $mfa_verify_with_email_enabled ? 1 : 0;

    $stmt = mysqli_prepare($ms, "UPDATE `gs_users` SET `mfa_verify_with_email_enabled` = ? WHERE `id` = ?");
    if ($stmt === false) {
        throw new RuntimeException('Failed to prepare MFA setting update: ' . mysqli_error($ms));
    }

    mysqli_stmt_bind_param($stmt, 'ii', $mfa, $user['id']);

    if (!mysqli_stmt_execute($stmt)) {
        $err = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Failed to apply MFA setting update: ' . $err);
    }

    mysqli_stmt_close($stmt);

    header('HTTP/1.1 200 OK');
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'status' => 'success',
        'message' => 'Security settings updated successfully.',
        'data' => [
            'mfa_verify_with_email_enabled' => $mfa_verify_with_email_enabled,
        ],
    ]);
    exit(0);
}

if ($post_command === 'account_settings_resend_verification_email') {
    $user_id = !empty($_POST['user_id']) ? (int) $_POST['user_id'] : null;

    if (!is_loggedin_user_has_privileges(['admin', 'super_admin']) && $_SESSION['user_id'] != $user_id) {
        header('HTTP/1.1 403 Forbidden');
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'status' => 'error',
            'code' => 403,
            'message' => 'Access denied',
        ]);
        exit(0);
    }

    $sql = "SELECT id, username, email, language, email_confirmed, mfa_verify_with_email_enabled FROM gs_users WHERE `id`='" . $user_id . "' LIMIT 1";
    $user = mysqli_fetch_array(mysqli_query($ms, $sql), MYSQLI_ASSOC);
    if (empty($user)) {
        header('HTTP/1.1 404 Not Found');
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'status' => 'error',
            'code' => 404,
            'message' => 'User not found',
        ]);
        exit(0);
    }

    $code = generate_unique_user_email_verification_code(128, 32);
    $language = $user['language'] ?? 'english';
    $ttl_seconds = 60 * 60 * 24;
    $expires_at = gmdate('Y-m-d H:i:s', time() + $ttl_seconds);

    $sql = "INSERT INTO user_email_verification_codes (user_id, user_email, verification_code, expired_at) VALUES (?, ?, ?, ?)";
    $stmt = mysqli_prepare($ms, $sql);
    if ($stmt === false) {
        throw new RuntimeException(sprintf('Prepare failed: %s', mysqli_error($ms)));
    }

    mysqli_stmt_bind_param($stmt, 'isss', $user['id'], $user['email'], $code, $expires_at);

    if (!mysqli_stmt_execute($stmt)) {
        throw new RuntimeException(sprintf('Insert failed: %s', mysqli_stmt_error($stmt)));
    }

    $insertId = mysqli_insert_id($ms);
    mysqli_stmt_close($stmt);

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    $verificationUrl = sprintf(
        '%s://%s/email_verification.php?language=%s&code=%s',
        $scheme,
        $host,
        rawurlencode($language),
        rawurlencode($code),
    );

    $brandingLogoPath = __DIR__ . '/../img/logo-email.png';
    $brandingLogoDataUri = null;
    if ($brandingLogoPath && is_readable($brandingLogoPath)) {
        $finfo = function_exists('finfo_open') ? finfo_open(FILEINFO_MIME_TYPE) : null;
        $mime = ($finfo && ($detected = @finfo_file($finfo, $brandingLogoPath))) ? $detected : 'image/png';
        if ($finfo) { finfo_close($finfo); }
        $binary = @file_get_contents($brandingLogoPath);
        if ($binary !== false) {
            $brandingLogoDataUri = 'data:' . $mime . ';base64,' . base64_encode($binary);
        }
    }

    $context = [
        'user' => $user,
        'code' => $code,
        'subject' => 'Alrakeen Tracking System',
        'verification_url' => $verificationUrl,
        'support_url' => 'https://iot.alrakeen.sa/',
        'branding_logo_data_uri' => $brandingLogoDataUri,
    ];

    $templatePath = __DIR__ . '/../templates/email/' . ($user['language'] ?? 'english') . '/email_verification_confirmation_request.php';
    if (!is_file($templatePath)) {
        throw new RuntimeException(sprintf('Email template not found: %s', $templatePath));
    }

    ob_start();
    $__context = $context;
    // extract($context, EXTR_SKIP);
    include $templatePath;
    $content = ob_get_clean();

    send_email_via_mailtrap_api(
        $user['email'],
        $user['username'],
        $context['subject'],
        $content,
    );

    /**
    $context = [
        'user' => $user,
        'code' => $code,
        'subject' => 'Alrakeen Tracking System',
        'verification_url' => $verificationUrl,
        'support_url' => 'https://iot.alrakeen.sa/',
        'branding_logo_path' => $brandingLogoPath,
        'branding_logo_data_uri' => $brandingLogoDataUri,
    ];

    $templatePath = __DIR__ . '/../templates/email/' . ($user['language'] ?? 'english') . '/email_verification_confirmed_success.php';
    if (!is_file($templatePath)) {
        throw new RuntimeException(sprintf('Email template not found: %s', $templatePath));
    }

    ob_start();
    $__context = $context;
    // extract($context, EXTR_SKIP);
    include $templatePath;
    $content = ob_get_clean();

    send_email_via_mailtrap_api(
        $user['email'],
        $user['username'],
        $context['subject'],
        $content,
    );
    */

    /**
    $context = [
        'user' => $user,
        'code' => [
            'verification' => '237891',
            'lifetime' => '24',
        ],
        'subject' => 'Alrakeen Tracking System',
        'verification_url' => $verificationUrl,
        'support_url' => 'https://iot.alrakeen.sa/',
        'branding_logo_path' => $brandingLogoPath,
        'branding_logo_data_uri' => $brandingLogoDataUri,
    ];

    $templatePath = __DIR__ . '/../templates/email/' . ($user['language'] ?? 'english') . '/mfa_verification_code.php';
    if (!is_file($templatePath)) {
        throw new RuntimeException(sprintf('Email template not found: %s', $templatePath));
    }

    ob_start();
    $__context = $context;
    // extract($context, EXTR_SKIP);
    include $templatePath;
    $content = ob_get_clean();

    send_email_via_mailtrap_api(
        $user['email'],
        $user['username'],
        $context['subject'],
        $content,
    );
    */

    header('HTTP/1.1 200 OK');
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode([
        'status' => 'success',
        'message' => 'Verification email sent successfully.',
    ]);

    exit(0);
}
