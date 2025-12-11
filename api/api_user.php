<?php

if (@$api_access != true) {
    die;
}

// split command and params
$cmd = urldecode($cmd);
$cmd = stripslashes($cmd);
$cmd = str_getcsv($cmd, ",", '"');
$command = @$cmd[0];
$command = strtoupper($command);

if ($command == 'USER_GET_OBJECTS') {
    // command validation
    if (count($cmd) < 1) {
        echo 'ERROR: missing command parameters';
        die;
    }

    $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "'";
    $r = mysqli_query($ms, $q);

    $result = [];

    while ($row = mysqli_fetch_array($r)) {
        $imei = $row['imei'];

        $q2 = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "'";
        $r2 = mysqli_query($ms, $q2);

        $row2 = mysqli_fetch_array($r2);

        if ($row2) {
            $q3 = "SELECT * FROM `gs_object_custom_fields` WHERE `imei`='" . $row2['imei'] . "' ORDER BY name ASC";
            $r3 = mysqli_query($ms, $q3);

            $custom_fields = [];

            while ($row3 = mysqli_fetch_array($r3)) {
                $custom_fields[] = ['name' => $row3['name'], 'value' => $row3['value']];
            }

            if ($gsValues['SIM_NUMBER'] == 'false') {
                $row2['sim_number'] = '';
            }

            $result[] = ['imei' => $row2['imei'],
                'protocol' => $row2['protocol'],
                'net_protocol' => $row2['net_protocol'],
                'ip' => $row2['ip'],
                'port' => $row2['port'],
                'active' => $row2['active'],
                'object_expire' => $row2['object_expire'],
                'object_expire_dt' => $row2['object_expire_dt'],
                'dt_server' => $row2['dt_server'],
                'dt_tracker' => $row2['dt_tracker'],
                'lat' => $row2['lat'],
                'lng' => $row2['lng'],
                'altitude' => $row2['altitude'],
                'angle' => $row2['angle'],
                'speed' => $row2['speed'],
                'params' => json_decode($row2['params'], true),
                'loc_valid' => $row2['loc_valid'],
                'dt_last_stop' => $row2['dt_last_stop'],
                'dt_last_idle' => $row2['dt_last_idle'],
                'dt_last_move' => $row2['dt_last_move'],
                'name' => $row2['name'],
                'device' => $row2['device'],
                'sim_number' => $row2['sim_number'],
                'model' => $row2['model'],
                'vin' => $row2['vin'],
                'plate_number' => $row2['plate_number'],
                'odometer' => $row2['odometer'],
                'engine_hours' => $row2['engine_hours'],
                'custom_fields' => $custom_fields,
            ];
        }
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'GET_GEOZONES') {
    $result = [];

    $q = "SELECT * FROM `gs_user_zones`
			WHERE `user_id`='" . $user_id . "' ORDER BY `zone_name` ASC";

    $r = mysqli_query($ms, $q);

    while ($row = mysqli_fetch_array($r)) {
        $zone_id = $row['zone_id'];
        $result[$zone_id]['visible'] = true;

        $result[$zone_id]['data'] = ['group_id' => $row['group_id'],
            'name' => $row['zone_name'],
            'color' => $row['zone_color'],
            'visible' => $row['zone_visible'],
            'name_visible' => $row['zone_name_visible'],
            'area' => $row['zone_area'],
            'vertices' => $row['zone_vertices'],
        ];
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'GET_SETTINGS') {
    global $gsValues;

    $q = "SELECT * FROM `gs_users` WHERE `id`='" . $user_id . "'";
    $r = mysqli_query($ms, $q);
    $user = mysqli_fetch_array($r);
    $privileges = json_decode($user['privileges'], 1);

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

    if (($gsValues['MAP_OSM'] == 'true') && ($privileges['map_osm'] == true)) {
        $map_osm = 'true';
    } else {
        $map_osm = 'false';
    }
    if (($gsValues['MAP_BING'] == 'true') && ($privileges['map_bing'] == true)) {
        $map_bing = 'true';
    } else {
        $map_bing = 'false';
    }
    if (($gsValues['MAP_GOOGLE'] == 'true') && ($privileges['map_google'] == true)) {
        $map_google = 'true';
    } else {
        $map_google = 'false';
    }
    if (($gsValues['MAP_GOOGLE_STREET_VIEW'] == 'true') && ($privileges['map_google_street_view'] == true)) {
        $map_google_street_view = 'true';
    } else {
        $map_google_street_view = 'false';
    }
    if (($gsValues['MAP_GOOGLE_TRAFFIC'] == 'true') && ($privileges['map_google_traffic'] == true)) {
        $map_google_traffic = 'true';
    } else {
        $map_google_traffic = 'false';
    }
    if (($gsValues['MAP_MAPBOX'] == 'true') && ($privileges['map_mapbox'] == true)) {
        $map_mapbox = 'true';
    } else {
        $map_mapbox = 'false';
    }
    if (($gsValues['MAP_ARCGIS'] == 'true') && ($privileges['map_arcgis'] == true)) {
        $map_arcgis = 'true';
    } else {
        $map_arcgis = 'false';
    }
    if (($gsValues['MAP_YANDEX'] == 'true') && ($privileges['map_yandex'] == true)) {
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

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'GET_USER') {
    // get usage counters
    $q = "SELECT * FROM `gs_users` WHERE `id`='" . $user_id . "'";
    $r = mysqli_query($ms, $q);
    $row = mysqli_fetch_array($r);

    $usage_email_daily_cnt = $row['usage_email_daily_cnt'];
    $usage_sms_daily_cnt = $row['usage_sms_daily_cnt'];
    $usage_webhook_daily_cnt = $row['usage_webhook_daily_cnt'];
    $usage_api_daily_cnt = $row['usage_api_daily_cnt'];
    $privileges = json_decode($row['privileges'], 1);
    $result = ['username' => $row["username"],
        'email' => $row["email"],
        'manager_id' => $row["manager_id"] ?? 0,
        'cpanel_privileges' => $privileges["privileges"],
        'privileges' => $privileges,
        'privileges_imei' => $privileges["imei"],
        'privileges_marker' => $privileges["marker"],
        'privileges_route' => $privileges["route"],
        'privileges_zone' => $privileges["zone"],
        'privileges_dashboard' => $privileges["dashboard"],
        'privileges_kml' => $privileges["kml"],
        'privileges_history' => $privileges["history"],
        'privileges_reports' => $privileges["reports"],
        'privileges_tachograph' => $privileges["tachograph"],
        'privileges_tasks' => $privileges["tasks"],
        'privileges_rilogbook' => $privileges["rilogbook"],
        'privileges_dtc' => $privileges["dtc"],
        'privileges_maintenance' => $privileges["maintenance"],
        'privileges_expenses' => $privileges["expenses"],
        'privileges_object_control' => $privileges["object_control"],
        'privileges_image_gallery' => $privileges["image_gallery"],
        'privileges_chat' => $privileges["chat"],
        'privileges_subaccounts' => $privileges["subaccounts"],
        'billing' => $row['billing'],
        'obj_add' => $row['obj_add'],
        'obj_limit' => $row['obj_limit'],
        'obj_limit_num' => $row['obj_limit_num'],
        'obj_days' => $row['obj_days'],
        'obj_days_dt' => $row['obj_days_dt'],
        'obj_edit' => $row['obj_edit'],
        'obj_delete' => $row['obj_delete'],
        'obj_history_clear' => $row['obj_history_clear'],
        'chat_notify' => $row['chat_notify'],
        'dashboard' => $row['dashboard'],
        'map_sp' => $row['map_sp'],
        'map_is' => $row['map_is'],
        'map_rc' => $row['map_rc'],
        'map_rhc' => $row['map_rhc'],
        'map_ocp' => $row['map_ocp'],
        'groups_collapsed' => $row['groups_collapsed'],
        'od' => $row['od'],
        'ohc' => $row['ohc'],
        'datalist' => $row['datalist'],
        'datalist_items' => $row['datalist_items'],
        'push_notify_desktop' => $row['push_notify_desktop'],
        'push_notify_mobile' => $row['push_notify_mobile'],
        'push_notify_mobile_interval' => $row['push_notify_mobile_interval'],
        'sms_gateway' => $row['sms_gateway'],
        'sms_gateway_type' => $row['sms_gateway_type'],
        'sms_gateway_url' => $row['sms_gateway_url'],
        'sms_gateway_identifier' => $row['sms_gateway_identifier'],
        'sms_gateway_total_in_queue' => getSMSAPPTotalInQueue($row['sms_gateway_identifier']),
        'startup_tab' => $row["startup_tab"],
        'language' => $row["language"],
        'unit_distance' => $row["unit_distance"],
        'unit_capacity' => $row["unit_capacity"],
        'unit_temperature' => $row["unit_temperature"],
        'currency' => $row["currency"],
        'timezone' => $row["timezone"],
        'dst' => $row["dst"],
        'dst_start' => $row["dst_start"],
        'dst_end' => $row["dst_end"],
        'info' => $row["info"],
        'usage_email_daily' => $row["usage_email_daily"],
        'usage_sms_daily' => $row["usage_sms_daily"],
        'usage_webhook_daily' => $row["usage_webhook_daily"],
        'usage_api_daily' => $row["usage_api_daily"],
        'usage_email_daily_cnt' => $usage_email_daily_cnt,
        'usage_sms_daily_cnt' => $usage_sms_daily_cnt,
        'usage_webhook_daily_cnt' => $usage_webhook_daily_cnt,
        'usage_api_daily_cnt' => $usage_api_daily_cnt,
    ];

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'DELETE_GEOZONE') {
    $zone_id = $cmd[1];

    $q = "DELETE FROM `gs_user_zones` WHERE `zone_id`='" . $zone_id . "' AND `user_id`='" . $user_id . "'";
    $r = mysqli_query($ms, $q);

    header('Content-type: application/json');
    echo json_encode(["result" => "OK"]);
    die;
}

if ($command == 'CREATE_GEOZONE') {
    $zone_id = $cmd[1];
    $group_id = $cmd[2];
    $zone_name = $cmd[3];
    $zone_color = $cmd[4];
    $zone_visible = $cmd[5];
    $zone_name_visible = $cmd[6];
    $zone_area = $cmd[7];
    $zone_vertices = $cmd[8];

    if ($zone_id == 'false') {
        $count = getUserNumberOfZones($user_id);

        if ($_SESSION["places_zones"] != '') {
            if ($count >= $_SESSION["places_zones"]) {
                echo 'ERROR_ZONE_LIMIT';
                die;
            }
        } else {
            if ($count >= $gsValues['PLACES_ZONES']) {
                echo 'ERROR_ZONE_LIMIT';
                die;
            }
        }

        $q = "INSERT INTO `gs_user_zones` (	`user_id`,
								`group_id`,
								`zone_name`,
								`zone_color`,
								`zone_visible`,
								`zone_name_visible`,
								`zone_area`,
								`zone_vertices`)
							VALUES ('" . $user_id . "',
								'" . $group_id . "',
								'" . $zone_name . "',
								'" . $zone_color . "',
								'" . $zone_visible . "',
								'" . $zone_name_visible . "',
								'" . $zone_area . "',
								'" . $zone_vertices . "')";
    } else {
        $q = "UPDATE `gs_user_zones` SET 	`group_id`='" . $group_id . "',
								`zone_name`='" . $zone_name . "',
								`zone_color`='" . $zone_color . "',
								`zone_visible`='" . $zone_visible . "',
								`zone_name_visible`='" . $zone_name_visible . "',
								`zone_area`='" . $zone_area . "',
								`zone_vertices`='" . $zone_vertices . "'
								WHERE 	`zone_id`='" . $zone_id . "'";
    }

    $r = mysqli_query($ms, $q);

    header('Content-type: application/json');
    echo json_encode(["result" => "OK"]);
    die;
}

if ($command == 'OBJECT_GET_CMDS') {
    // command validation
    if (count($cmd) < 2) {
        echo 'ERROR: missing command parameters';
        die;
    }

    // command parameters
    $imei = strtoupper($cmd[1]);

    if (!ctype_alnum($imei)) {
        echo 'ERROR: IMEI is not valid';
        die;
    }

    $q = "SELECT * FROM `gs_object_cmd_exec` WHERE `user_id`='" . $user_id . "' AND `imei`='" . $imei . "' AND `status`='0'";
    $r = mysqli_query($ms, $q);

    $result = [];

    while ($row = mysqli_fetch_array($r)) {
        $result[] = [$row['cmd_id'], $row['type'], $row['cmd']];

        $q2 = "UPDATE `gs_object_cmd_exec` SET `status`='1' WHERE `cmd_id`='" . $row["cmd_id"] . "'";
        $r2 = mysqli_query($ms, $q2);
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'OBJECT_CMD_GPRS') {
    // command validation
    if (count($cmd) < 5) {
        echo 'ERROR: missing command parameters';
        die;
    }

    // command parameters
    $imei = strtoupper($cmd[1]);
    $name = $cmd[2];
    $type = $cmd[3];
    $cmd = $cmd[4];

    if (!ctype_alnum($imei)) {
        echo 'ERROR: IMEI is not valid';
        die;
    }

    if ($name == '') {
        echo "ERROR: name can't be empty";
        die;
    }

    if ($type == '') {
        echo "ERROR: type can't be empty";
        die;
    }

    if ($cmd == '') {
        echo "ERROR: command can't be empty";
        die;
    }

    $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' AND `imei`='" . $imei . "'";
    $r = mysqli_query($ms, $q);
    $row = mysqli_fetch_array($r);

    if (!$row) {
        echo 'ERROR: no permission to access this IMEI';
        die;
    }

    $result = sendObjectGPRSCommand($user_id, $imei, $name, $type, $cmd);

    if ($result) {
        echo 'success';
    } else {
        echo 'fail';
    }
    die;
}

if ($command == 'OBJECT_CMD_SMS') {
    // command validation
    if (count($cmd) < 4) {
        echo 'ERROR: missing command parameters';
        die;
    }

    // command parameters
    $imei = strtoupper($cmd[1]);
    $name = $cmd[2];
    $cmd = $cmd[3];

    if (!ctype_alnum($imei)) {
        echo 'ERROR: IMEI is not valid';
        die;
    }

    if ($name == '') {
        echo "ERROR: name can't be empty";
        die;
    }

    if ($cmd == '') {
        echo "ERROR: command can't be empty";
        die;
    }

    $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' AND `imei`='" . $imei . "'";
    $r = mysqli_query($ms, $q);
    $row = mysqli_fetch_array($r);

    if (!$row) {
        echo 'ERROR: no permission to access this IMEI';
        die;
    }

    $result = sendObjectSMSCommand($user_id, $imei, $name, $cmd);

    if ($result) {
        echo 'success';
    } else {
        echo 'fail';
    }
    die;
}

if ($command == 'OBJECT_GET_LOCATIONS') {
    // command validation
    if (count($cmd) < 2) {
        echo 'ERROR: missing command parameters';
        die;
    }

    // command parameters
    if ($cmd[1] == "*") {
        $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "'";
        $r = mysqli_query($ms, $q);
    } else {
        $imeis = strtoupper($cmd[1]);
        $imeis = explode(';', $imeis);
        $imeis = implode('","', $imeis);
        $imeis = '"' . $imeis . '"';

        $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' AND `imei` IN (" . $imeis . ")";
        $r = mysqli_query($ms, $q);
    }

    if ($cmd[1] == "") {
        echo 'ERROR: IMEI is not valid';
        die;
    }

    $result = [];

    while ($row = mysqli_fetch_array($r)) {
        $imei = $row['imei'];

        $q2 = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "'";
        $r2 = mysqli_query($ms, $q2);
        $row2 = mysqli_fetch_array($r2);

        $result[$imei] = ['name' => $row2['name'],
            'dt_server' => $row2['dt_server'],
            'dt_tracker' => $row2['dt_tracker'],
            'lat' => $row2['lat'],
            'lng' => $row2['lng'],
            'altitude' => $row2['altitude'],
            'angle' => $row2['angle'],
            'speed' => $row2['speed'],
            'params' => json_decode($row2['params'], true),
            'loc_valid' => $row2['loc_valid']];
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'OBJECT_GET_ROUTE') {
    // command validation
    if (count($cmd) < 5) {
        echo 'ERROR: missing command parameters';
        die;
    }

    // command parameters
    $imei = strtoupper($cmd[1]);
    $dtf = $cmd[2];
    $dtt = $cmd[3];
    $min_stop_duration = $cmd[4];

    if (!ctype_alnum($imei)) {
        echo 'ERROR: IMEI is not valid';
        die;
    }

    if ($dtf == '') {
        echo "ERROR: date and time from can't be empty";
        die;
    }

    if ($dtt == '') {
        echo "ERROR: date and time to can't be empty";
        die;
    }

    if ($min_stop_duration == '') {
        echo "ERROR: min. stop duration can't be empty";
        die;
    }

    loadLanguage('english', 'km,l,c');

    $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' AND `imei`='" . $imei . "'";
    $r = mysqli_query($ms, $q);
    $row = mysqli_fetch_array($r);

    if (!$row) {
        echo 'ERROR: no permission to access this IMEI';
        die;
    }

    $result = getRoute($user_id, $imei, $dtf, $dtt, $min_stop_duration, true);

    $sstops = $result['stops'];
    $stops = [];
    for ($i = 0; $i < count($sstops); ++$i) {
        $stops[] = ['id_start' => $sstops[$i][0],
            'id_end' => $sstops[$i][1],
            'lat' => $sstops[$i][2],
            'lng' => $sstops[$i][3],
            'altitude' => $sstops[$i][4],
            'angle' => $sstops[$i][5],
            'speed' => 0,
            'dt_start' => $sstops[$i][6],
            'dt_end' => $sstops[$i][7],
            'duration' => $sstops[$i][8],
            'fuel_consumption' => $sstops[$i][9],
            'fuel_cost' => $sstops[$i][10],
            'engine_idle' => $sstops[$i][11],
            'params' => $sstops[$i][12]];
    }

    $sdrives = $result['drives'];
    $drives = [];
    for ($i = 0; $i < count($sdrives); ++$i) {
        $drives[] = ['id_start_s' => $sdrives[$i][0],
            'id_start' => $sdrives[$i][1],
            'id_end' => $sdrives[$i][2],
            'dt_start_s' => $sdrives[$i][3],
            'dt_start' => $sdrives[$i][4],
            'dt_end' => $sdrives[$i][5],
            'duration' => $sdrives[$i][6],
            'route_length' => $sdrives[$i][7],
            'top_speed' => $sdrives[$i][8],
            'avg_speed' => $sdrives[$i][9],
            'fuel_consumption' => $sdrives[$i][10],
            'fuel_cost' => $sdrives[$i][11],
            'engine_work' => $sdrives[$i][12],
            'fuel_consumption_per_100km' => $sdrives[$i][13],
            'fuel_consumption_mpg' => $sdrives[$i][14]];
    }

    $sevents = $result['events'];
    $events = [];
    for ($i = 0; $i < count($sevents); ++$i) {
        $events[] = ['event_desc' => $sevents[$i][0],
            'dt_tracker' => $sevents[$i][1],
            'lat' => $sevents[$i][2],
            'lng' => $sevents[$i][3],
            'altitude' => $sevents[$i][4],
            'angle' => $sevents[$i][5],
            'speed' => $sevents[$i][6],
            'params' => $sevents[$i][7]];
    }

    $result['stops'] = $stops;
    $result['drives'] = $drives;
    $result['events'] = $events;

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'OBJECT_GET_MESSAGES') {
    // command validation
    if (count($cmd) < 4) {
        echo 'ERROR: missing command parameters';
        die;
    }

    // command parameters
    $imei = strtoupper($cmd[1]);
    $dtf = $cmd[2];
    $dtt = $cmd[3];

    if (!ctype_alnum($imei)) {
        echo 'ERROR: IMEI is not valid';
        die;
    }

    if ($dtf == '') {
        echo "ERROR: date and time from can't be empty";
        die;
    }

    if ($dtt == '') {
        echo "ERROR: date and time to can't be empty";
        die;
    }

    $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' AND `imei`='" . $imei . "'";
    $r = mysqli_query($ms, $q);
    $row = mysqli_fetch_array($r);

    if (!$row) {
        echo 'ERROR: no permission to access this IMEI';
        die;
    }

    $result = [];

    $q = "SELECT DISTINCT	dt_tracker,
                                lat,
                                lng,
                                altitude,
                                angle,
                                speed,
                                params
                                FROM `gs_object_data_" . $imei . "` WHERE dt_tracker BETWEEN '" . $dtf . "' AND '" . $dtt . "' ORDER BY dt_tracker ASC";

    $r = mysqli_query($ms, $q);

    while ($route_data = mysqli_fetch_array($r)) {
        $route_data['params'] = json_decode($route_data['params'], true);

        $result[] = [$route_data['dt_tracker'],
            $route_data['lat'],
            $route_data['lng'],
            $route_data['altitude'],
            $route_data['angle'],
            $route_data['speed'],
            $route_data['params']];
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'OBJECT_GET_EVENTS') {
    // command validation
    if (count($cmd) < 4) {
        echo 'ERROR: missing command parameters';
        die;
    }

    // command parameters
    $imei = strtoupper($cmd[1]);
    $dtf = $cmd[2];
    $dtt = $cmd[3];

    if (!ctype_alnum($imei)) {
        echo 'ERROR: IMEI is not valid';
        die;
    }

    if ($dtf == '') {
        echo "ERROR: date and time from can't be empty";
        die;
    }

    if ($dtt == '') {
        echo "ERROR: date and time to can't be empty";
        die;
    }

    $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' AND `imei`='" . $imei . "'";
    $r = mysqli_query($ms, $q);
    $row = mysqli_fetch_array($r);

    if (!$row) {
        echo 'ERROR: no permission to access this IMEI';
        die;
    }

    $result = [];

    $q = "SELECT * FROM `gs_user_events_data` WHERE `user_id`='" . $user_id . "' AND `imei`='" . $imei . "' AND dt_tracker BETWEEN '" . $dtf . "' AND '" . $dtt . "' ORDER BY dt_tracker ASC";
    $r = mysqli_query($ms, $q);

    while ($event_data = mysqli_fetch_array($r)) {
        $event_data['params'] = json_decode($event_data['params'], true);

        $result[] = [$event_data['type'],
            $event_data['event_desc'],
            $event_data['imei'],
            $event_data['name'],
            $event_data['dt_tracker'],
            $event_data['lat'],
            $event_data['lng'],
            $event_data['altitude'],
            $event_data['angle'],
            $event_data['speed'],
            $event_data['params']];
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'OBJECT_GET_LAST_EVENTS') {
    // command validation
    if (count($cmd) < 1) {
        echo 'ERROR: missing command parameters';
        die;
    }

    $q = "SELECT * FROM `gs_users` WHERE `id`='" . $user_id . "'";
    $r = mysqli_query($ms, $q);
    $user = mysqli_fetch_array($r);

    $timezone_offset = !empty($user['timezone']) ? trim($user['timezone']) : '+0 hour';

    preg_match('/([+-]?)\s*(\d+)/', $timezone_offset, $matches);
    $timezone_formatted = isset($matches[1], $matches[2]) ? $matches[1] . $matches[2] . ':00' : '+0:00';

    $result = [];

    $q = "SELECT * FROM `gs_user_last_events_data` WHERE `user_id`='" . $user_id . "' AND dt_server > DATE_SUB(UTC_DATE(), INTERVAL 1 DAY) ORDER BY dt_tracker ASC";
    $r = mysqli_query($ms, $q);

    while ($event_data = mysqli_fetch_array($r)) {
        $event_data['params'] = json_decode($event_data['params'], true);

        $dt = new DateTime($event_data['dt_tracker'], new DateTimeZone('UTC'));
        $dt->setTimezone(new DateTimeZone($timezone_formatted));
        $event_data['dt_tracker'] = $dt->format('Y-m-d H:i:s');

        $result[] = [$event_data['type'],
            $event_data['event_desc'],
            $event_data['imei'],
            $event_data['name'],
            $event_data['dt_tracker'],
            $event_data['lat'],
            $event_data['lng'],
            $event_data['altitude'],
            $event_data['angle'],
            $event_data['speed'],
            $event_data['params']];
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'OBJECT_GET_LAST_EVENTS_7D') {
    // command validation
    if (count($cmd) < 1) {
        echo 'ERROR: missing command parameters';
        die;
    }

    $dtf = date('Y-m-d', strtotime(gmdate("Y-m-d") . ' - 7 days')) . ' 00:00:00';
    $dtt = date('Y-m-d', strtotime(gmdate("Y-m-d") . ' + 1 days')) . ' 00:00:00';

    $result = [];

    $q = "SELECT * FROM `gs_user_events_data` WHERE `user_id`='" . $user_id . "' AND dt_server BETWEEN '" . $dtf . "' AND '" . $dtt . "' ORDER BY dt_tracker ASC";
    $r = mysqli_query($ms, $q);

    while ($event_data = mysqli_fetch_array($r)) {
        $event_data['params'] = json_decode($event_data['params'], true);

        $result[] = [$event_data['type'],
            $event_data['event_desc'],
            $event_data['imei'],
            $event_data['name'],
            $event_data['dt_tracker'],
            $event_data['lat'],
            $event_data['lng'],
            $event_data['altitude'],
            $event_data['angle'],
            $event_data['speed'],
            $event_data['params']];
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'USER_GET_MARKERS') {
    // command validation
    if (count($cmd) < 1) {
        echo 'ERROR: missing command parameters';
        die;
    }

    $q = "SELECT * FROM `gs_user_markers` WHERE `user_id`='" . $user_id . "' ORDER BY `marker_name` ASC";
    $r = mysqli_query($ms, $q);

    $result = [];

    while ($row = mysqli_fetch_array($r)) {
        $marker_id = $row['marker_id'];
        $result[$marker_id] = ['name' => $row['marker_name'],
            'desc' => $row['marker_desc'],
            'icon' => $row['marker_icon'],
            'visible' => $row['marker_visible'],
            'lat' => $row['marker_lat'],
            'lng' => $row['marker_lng'],
            'radius' => $row['marker_radius'],
        ];
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'USER_GET_ROUTES') {
    // command validation
    if (count($cmd) < 1) {
        echo 'ERROR: missing command parameters';
        die;
    }

    $q = "SELECT * FROM `gs_user_routes` WHERE `user_id`='" . $user_id . "' ORDER BY `route_name` ASC";
    $r = mysqli_query($ms, $q);

    $result = [];

    while ($row = mysqli_fetch_array($r)) {
        $route_id = $row['route_id'];
        $result[$route_id] = ['name' => $row['route_name'],
            'color' => $row['route_color'],
            'visible' => $row['route_visible'],
            'name_visible' => $row['route_name_visible'],
            'deviation' => $row['route_deviation'],
            'points' => $row['route_points'],
        ];
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'USER_GET_ZONES') {

    $q = "SELECT * FROM `gs_user_zones` WHERE `user_id`='" . $user_id . "' ORDER BY `zone_name` ASC";
    $r = mysqli_query($ms, $q);

    $result = [];

    while ($row = mysqli_fetch_array($r)) {
        $zone_id = $row['zone_id'];
        $result[$zone_id] = ['name' => $row['zone_name'],
            'color' => $row['zone_color'],
            'visible' => $row['zone_visible'],
            'name_visible' => $row['zone_name_visible'],
            'area' => $row['zone_area'],
            'vertices' => $row['zone_vertices'],
        ];
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'USER_GET_TASKS') {
    // command validation
    if (count($cmd) < 4) {
        echo 'ERROR: missing command parameters';
        die;
    }

    // command parameters
    $imei = strtoupper($cmd[1]);
    $dtf = $cmd[2];
    $dtt = $cmd[3];

    if ($imei == '') {
        echo 'ERROR: IMEI is not valid';
        die;
    }

    if ($dtf == '') {
        echo "ERROR: date and time from can't be empty";
        die;
    }

    if ($dtt == '') {
        echo "ERROR: date and time to can't be empty";
        die;
    }

    if ($cmd[1] == "*") {
        $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "'";
        $r = mysqli_query($ms, $q);
    } else {
        $imeis = strtoupper($cmd[1]);
        $imeis = explode(';', $imeis);
        $imeis = implode('","', $imeis);
        $imeis = '"' . $imeis . '"';

        $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' AND `imei` IN (" . $imeis . ")";
        $r = mysqli_query($ms, $q);
    }

    $imeis_array = [];
    while ($row = mysqli_fetch_array($r)) {
        $imeis_array[] = $row['imei'];
    }
    $imeis = implode(",", $imeis_array);

    $result = [];

    $q = "SELECT * FROM `gs_object_tasks` WHERE `imei` IN (" . $imeis . ") AND dt_task BETWEEN '" . $dtf . "' AND '" . $dtt . "' ORDER BY dt_task ASC";
    $r = mysqli_query($ms, $q);

    if (!$r) {
        echo 'ERROR: no permission to access this IMEI';
        die;
    }

    while ($row = mysqli_fetch_array($r)) {
        $task_id = $row['task_id'];
        $result[$task_id] = ['name' => $row['name'],
            'imei' => $row['imei'],
            'object_name' => getObjectName($row['imei']),
            'dt_task' => $row['dt_task'],
            'delivered' => $row['delivered'],
            'priority' => $row['priority'],
            'status' => $row['status'],
            'desc' => $row['desc'],
            'start_lat' => $row['start_lat'],
            'start_lng' => $row['start_lng'],
            'start_address' => $row['start_address'],
            'start_from_dt' => $row['start_from_dt'],
            'start_to_dt' => $row['start_to_dt'],
            'end_lat' => $row['end_lat'],
            'end_lng' => $row['end_lng'],
            'end_address' => $row['end_address'],
            'end_from_dt' => $row['end_from_dt'],
            'end_to_dt' => $row['end_to_dt'],
        ];
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'USER_GET_RILOGBOOK') {
    // command validation
    if (count($cmd) < 4) {
        echo 'ERROR: missing command parameters';
        die;
    }

    // command parameters
    $imei = strtoupper($cmd[1]);
    $dtf = $cmd[2];
    $dtt = $cmd[3];

    if ($imei == '') {
        echo 'ERROR: IMEI is not valid';
        die;
    }

    if ($dtf == '') {
        echo "ERROR: date and time from can't be empty";
        die;
    }

    if ($dtt == '') {
        echo "ERROR: date and time to can't be empty";
        die;
    }

    if ($cmd[1] == "*") {
        $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "'";
        $r = mysqli_query($ms, $q);
    } else {
        $imeis = strtoupper($cmd[1]);
        $imeis = explode(';', $imeis);
        $imeis = implode('","', $imeis);
        $imeis = '"' . $imeis . '"';

        $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' AND `imei` IN (" . $imeis . ")";
        $r = mysqli_query($ms, $q);
    }

    $imeis_array = [];
    while ($row = mysqli_fetch_array($r)) {
        $imeis_array[] = $row['imei'];
    }
    $imeis = implode(",", $imeis_array);

    $result = [];

    $q = "SELECT * FROM `gs_rilogbook_data` WHERE `imei` IN (" . $imeis . ") AND dt_tracker BETWEEN '" . $dtf . "' AND '" . $dtt . "' ORDER BY dt_tracker ASC";
    $r = mysqli_query($ms, $q);

    if (!$r) {
        echo 'ERROR: no permission to access this IMEI';
        die;
    }

    while ($row = mysqli_fetch_array($r)) {
        $assign_data = [];
        $is_assign_data = false;

        $group = $row['group'];
        $assign_id = $row['assign_id'];

        if ($group == 'da') {
            $q2 = "SELECT * FROM `gs_user_object_drivers` WHERE `user_id`='" . $user_id . "' AND `driver_assign_id`='" . $assign_id . "'";
            $r2 = mysqli_query($ms, $q2);
            $row2 = mysqli_fetch_array($r2);

            if ($row2) {
                $assign_data = ['name' => $row2['driver_name'],
                    'assign_id' => $row2['driver_assign_id'],
                    'idn' => $row2['driver_idn'],
                    'address' => $row2['driver_address'],
                    'phone' => $row2['driver_phone'],
                    'email' => $row2['driver_email'],
                    'desc' => $row2['driver_desc'],
                ];

                $is_assign_data = true;
            }
        } else if ($group == 'pa') {
            $q2 = "SELECT * FROM `gs_user_object_passengers` WHERE `user_id`='" . $user_id . "' AND `passenger_assign_id`='" . $assign_id . "'";
            $r2 = mysqli_query($ms, $q2);
            $row2 = mysqli_fetch_array($r2);

            if ($row2) {
                $assign_data = ['name' => $row2['passenger_name'],
                    'assign_id' => $row2['passenger_assign_id'],
                    'idn' => $row2['passenger_idn'],
                    'address' => $row2['passenger_address'],
                    'phone' => $row2['passenger_phone'],
                    'email' => $row2['passenger_email'],
                    'desc' => $row2['passenger_desc'],
                ];

                $is_assign_data = true;
            }
        } else if ($group == 'ta') {
            $q2 = "SELECT * FROM `gs_user_object_trailers` WHERE `user_id`='" . $user_id . "' AND `trailer_assign_id`='" . $assign_id . "'";
            $r2 = mysqli_query($ms, $q2);
            $row2 = mysqli_fetch_array($r2);

            if ($row2) {
                $assign_data = ['name' => $row2['trailer_name'],
                    'assign_id' => $row2['trailer_assign_id'],
                    'model' => $row2['trailer_model'],
                    'vin' => $row2['trailer_vin'],
                    'plate_number' => $row2['trailer_plate_number'],
                    'desc' => $row2['trailer_desc'],
                ];

                $is_assign_data = true;
            }
        }

        if (!$is_assign_data) {
            $assign_data = ['assign_id' => $assign_id];
        }

        $rilogbook_id = $row['rilogbook_id'];
        $result[$rilogbook_id] = ['imei' => $row['imei'],
            'object_name' => getObjectName($row['imei']),
            'dt_tracker' => $row['dt_tracker'],
            'group' => $group,
            'assign_data' => $assign_data,
            'lat' => $row['lat'],
            'lng' => $row['lng'],
            'address' => $row['address'],
        ];
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'USER_GET_DTC') {
    // command validation
    if (count($cmd) < 4) {
        echo 'ERROR: missing command parameters';
        die;
    }

    // command parameters
    $imei = strtoupper($cmd[1]);
    $dtf = $cmd[2];
    $dtt = $cmd[3];

    if ($imei == '') {
        echo 'ERROR: IMEI is not valid';
        die;
    }

    if ($dtf == '') {
        echo "ERROR: date and time from can't be empty";
        die;
    }

    if ($dtt == '') {
        echo "ERROR: date and time to can't be empty";
        die;
    }

    if ($cmd[1] == "*") {
        $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "'";
        $r = mysqli_query($ms, $q);
    } else {
        $imeis = strtoupper($cmd[1]);
        $imeis = explode(';', $imeis);
        $imeis = implode('","', $imeis);
        $imeis = '"' . $imeis . '"';

        $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' AND `imei` IN (" . $imeis . ")";
        $r = mysqli_query($ms, $q);
    }

    $imeis_array = [];
    while ($row = mysqli_fetch_array($r)) {
        $imeis_array[] = $row['imei'];
    }
    $imeis = implode(",", $imeis_array);

    $result = [];

    $q = "SELECT * FROM `gs_dtc_data` WHERE `imei` IN (" . $imeis . ") AND dt_tracker BETWEEN '" . $dtf . "' AND '" . $dtt . "' ORDER BY dt_tracker ASC";
    $r = mysqli_query($ms, $q);

    if (!$r) {
        echo 'ERROR: no permission to access this IMEI';
        die;
    }

    while ($row = mysqli_fetch_array($r)) {
        $dtc_id = $row['dtc_id'];
        $result[$dtc_id] = ['imei' => $row['imei'],
            'object_name' => getObjectName($row['imei']),
            'dt_tracker' => $row['dt_tracker'],
            'code' => $row['code'],
            'lat' => $row['lat'],
            'lng' => $row['lng'],
            'address' => $row['address'],
        ];
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'USER_GET_MAINTENANCE') {
    // command validation
    if (count($cmd) < 2) {
        echo 'ERROR: missing command parameters';
        die;
    }

    // command parameters
    $imei = strtoupper($cmd[1]);

    if ($imei == '') {
        echo 'ERROR: IMEI is not valid';
        die;
    }

    if ($cmd[1] == "*") {
        $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "'";
        $r = mysqli_query($ms, $q);
    } else {
        $imeis = strtoupper($cmd[1]);
        $imeis = explode(';', $imeis);
        $imeis = implode('","', $imeis);
        $imeis = '"' . $imeis . '"';

        $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' AND `imei` IN (" . $imeis . ")";
        $r = mysqli_query($ms, $q);
    }

    $imeis_array = [];
    while ($row = mysqli_fetch_array($r)) {
        $imeis_array[] = $row['imei'];
    }
    $imeis = implode(",", $imeis_array);

    $result = [];

    $q = "SELECT gs_objects.*, gs_object_services.*
				FROM gs_objects
				INNER JOIN gs_object_services ON gs_objects.imei = gs_object_services.imei
				WHERE gs_object_services.imei IN (" . $imeis . ")
                ORDER BY gs_object_services.imei ASC";
    $r = mysqli_query($ms, $q);

    if (!$r) {
        echo 'ERROR: no permission to access this IMEI';
        die;
    }

    while ($row = mysqli_fetch_array($r)) {
        $service_id = $row['service_id'];
        $imei = $row['imei'];
        $object_name = getObjectName($imei);
        $service_name = $row['name'];

        $odometer = getObjectOdometer($imei);
        $odometer_left = '';

        if ($row['odo'] == 'true') {
            $odo_diff = $odometer - $row['odo_last'];
            $odometer_left = $row['odo_interval'] - $odo_diff;
        }

        $engine_hours = getObjectEngineHours($imei, false);
        $engine_hours_left = '';

        if ($row['engh'] == 'true') {
            $engh_diff = $engine_hours - $row['engh_last'];
            $engine_hours_left = $row['engh_interval'] - $engh_diff;
        }

        $days = '';
        $days_left = '';

        if ($row['days'] == 'true') {
            $days_diff = strtotime(gmdate("Y-m-d")) - (strtotime($row['days_last']));
            $days_diff = floor($days_diff / 3600 / 24);
            $days = $days_diff;
            $days_left = $row['days_interval'] - $days_diff;
        }

        if (($row['odo_left'] == 'true') || ($row['engh_left'] == 'true') || ($row['days_left'] == 'true')) {
            $event = true;
        } else {
            $event = false;
        }

        $result[$service_id] = ['imei' => $imei,
            'object_name' => $object_name,
            'service_name' => $service_name,
            'odometer' => $odometer,
            'odometer_left' => $odometer_left,
            'engine_hours' => $engine_hours,
            'engine_hours_left' => $engine_hours_left,
            'days' => $days,
            'days_left' => $days_left,
            'event' => $event,
        ];
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'USER_GET_EXPENSES') {
    // command validation
    if (count($cmd) < 4) {
        echo 'ERROR: missing command parameters';
        die;
    }

    // command parameters
    $imei = strtoupper($cmd[1]);
    $dtf = $cmd[2];
    $dtt = $cmd[3];

    if ($imei == '') {
        echo 'ERROR: IMEI is not valid';
        die;
    }

    if ($dtf == '') {
        echo "ERROR: date and time from can't be empty";
        die;
    }

    if ($dtt == '') {
        echo "ERROR: date and time to can't be empty";
        die;
    }

    if ($cmd[1] == "*") {
        $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "'";
        $r = mysqli_query($ms, $q);
    } else {
        $imeis = strtoupper($cmd[1]);
        $imeis = explode(';', $imeis);
        $imeis = implode('","', $imeis);
        $imeis = '"' . $imeis . '"';

        $q = "SELECT * FROM `gs_user_objects` WHERE `user_id`='" . $user_id . "' AND `imei` IN (" . $imeis . ")";
        $r = mysqli_query($ms, $q);
    }

    $imeis_array = [];
    while ($row = mysqli_fetch_array($r)) {
        $imeis_array[] = $row['imei'];
    }
    $imeis = implode(",", $imeis_array);

    $result = [];

    $q = "SELECT * FROM `gs_user_expenses` WHERE `imei` IN (" . $imeis . ") AND dt_expense BETWEEN '" . $dtf . "' AND '" . $dtt . "' ORDER BY dt_expense ASC";
    $r = mysqli_query($ms, $q);

    if (!$r) {
        echo 'ERROR: no permission to access this IMEI';
        die;
    }

    while ($row = mysqli_fetch_array($r)) {
        $expense_id = $row['expense_id'];
        $result[$expense_id] = ['name' => $row['name'],
            'imei' => $row['imei'],
            'object_name' => getObjectName($row['imei']),
            'dt_expense' => $row['dt_expense'],
            'quantity' => $row['quantity'],
            'cost' => $row['cost'],
            'supplier' => $row['supplier'],
            'buyer' => $row['buyer'],
            'odometer' => $row['odometer'],
            'engine_hours' => $row['engine_hours'],
            'desc' => $row['desc'],
        ];
    }

    header('Content-type: application/json');
    echo json_encode($result);
    die;
}

if ($command == 'GET_ADDRESS') {
    // command validation
    if (count($cmd) < 3) {
        echo 'ERROR: missing command parameters';
        die;
    }

    // command parameters
    $lat = $cmd[1];
    $lng = $cmd[2];

    if ($lat == '') {
        echo "ERROR: lat can't be empty";
        die;
    }

    if ($lng == '') {
        echo "ERROR: lng can't be empty";
        die;
    }

    $result = '';

    if (($lat <> '') && ($lng <> '')) {
        $result = geocoderGetAddress($lat, $lng);
    }

    header('Content-Type: text/html; charset=utf-8');
    echo $result;
    die;
}

if ($command == 'OBJECT_GET_ZONE_IN_OUT_24H') {
    $q = "SELECT * FROM `gs_users` WHERE `id`='" . $user_id . "'";
    $r = mysqli_query($ms, $q);
    $user = mysqli_fetch_array($r);

    $timezone_offset = !empty($user['timezone']) ? trim($user['timezone']) : '+0 hour';

    preg_match('/([+-]?)\s*(\d+)/', $timezone_offset, $matches);
    $timezone_formatted = isset($matches[1], $matches[2]) ? $matches[1] . $matches[2] . ':00' : '+0:00';


    $q = "SELECT zone_id FROM `gs_user_zones` WHERE `user_id`='" . $user_id . "' ORDER BY `zone_name` ASC";
    $r = mysqli_query($ms, $q);

    $zone_ids = [];

    while ($row = mysqli_fetch_array($r)) {
        $zone_ids[] = $row['zone_id'];
    }

    $q = "SELECT gs_objects.imei, gs_objects.name
			FROM gs_objects
			         INNER JOIN gs_user_objects ON gs_objects.imei = gs_user_objects.imei
			WHERE gs_user_objects.user_id = $user_id";
    $r = mysqli_query($ms, $q);

    $object_imeis = [];

    while ($row = mysqli_fetch_array($r)) {
        $object_imeis[] = [
            'imei' => $row['imei'],
            'name' => $row['name'],
        ];
    }

    $dtf = date('Y-m-d H:i:s', strtotime('-1 day'));
    $dtt = date('Y-m-d H:i:s', strtotime('+1 day'));

    $response = [];

    foreach ($object_imeis as $object_single) {
        $imei = $object_single['imei'];
        $name = $object_single['name'];

        $accuracy = getObjectAccuracy($imei);

        $route = getRouteRaw($imei, $accuracy, $dtf, $dtt);

        $q = "SELECT * FROM `gs_user_zones` WHERE `user_id`='" . $user_id . "'";
        $r = mysqli_query($ms, $q);
        $zones = [];

        while ($row = mysqli_fetch_array($r)) {
            if (in_array($row['zone_id'], $zone_ids)) {
                $zones[] = [$row['zone_id'], $row['zone_name'], $row['zone_vertices']];
            }
        }

        if ((count($route) == 0) || (count($zones) == 0)) {
            continue;
        }

        $in_zones = [];
        $in_zone = 0;
        $in_zone_route_length = 0;
        $in_zone_engine_hours = 0;
        $in_zones_total = [];

        // get ACC sensor
        $sensor = getSensorFromType($imei, 'acc');
        $acc = $sensor[0]['param'];

        for ($i = 0; $i < count($route); ++$i) {
            $point_dt_tracker = $route[$i][0];
            $point_lat = $route[$i][1];
            $point_lng = $route[$i][2];
            $point_params = $route[$i][6];

            for ($j = 0; $j < count($zones); ++$j) {
                $zone_id = $zones[$j][0];
                $zone_name = $zones[$j][1];
                $zone_vertices = $zones[$j][2];

                $isPointInPolygon = isPointInPolygon($zone_vertices, $point_lat, $point_lng);

                if ($isPointInPolygon) {
                    if ($in_zone == 0) {
                        $in_zone_start = $route[$i][0];
                        $in_zone_name = $zone_name;
                        $in_zone_lat = $point_lat;
                        $in_zone_lng = $point_lng;
                        $in_zone = $zone_id;
                    }

                    if (isset($prev_point_lat) && isset($prev_point_lng)) {
                        $in_zone_route_length += getLengthBetweenCoordinates($prev_point_lat, $prev_point_lng, $point_lat, $point_lng);

                        if ($acc !== false) {
                            if (isset($prev_point_params[$acc]) && isset($point_params[$acc])) {
                                if (($prev_point_params[$acc] == '1') && ($point_params[$acc] == '1')) {
                                    $in_zone_engine_hours += strtotime($point_dt_tracker) - strtotime($prev_point_dt_tracker);
                                }
                            }
                        }
                    }
                } else {
                    if ($in_zone == $zone_id) {
                        $in_zone_end = $route[$i][0];
                        $in_zone_duration = strtotime($in_zone_end) - strtotime($in_zone_start);

                        $in_zone_route_length = convDistanceUnits($in_zone_route_length, 'km', $_SESSION["unit_distance"]);
                        $in_zone_route_length = (round($in_zone_route_length * 100) / 100);

                        $in_zones[] = [$in_zone_start,
                            $in_zone_end,
                            $in_zone_duration,
                            $in_zone_route_length,
                            $in_zone_engine_hours,
                            $in_zone_name,
                            $in_zone_lat,
                            $in_zone_lng,
                        ];

                        if (isset($in_zones_total[$zone_id])) {
                            $in_zones_total[$zone_id]['duration'] += $in_zone_duration;
                            $in_zones_total[$zone_id]['route_length'] += $in_zone_route_length;
                            $in_zones_total[$zone_id]['engine_hours'] += $in_zone_engine_hours;
                        } else {
                            $in_zones_total[$zone_id] = ['name' => $in_zone_name, 'duration' => $in_zone_duration, 'route_length' => $in_zone_route_length, 'engine_hours' => $in_zone_engine_hours];
                        }

                        $in_zone = 0;
                        $in_zone_route_length = 0;
                        $in_zone_engine_hours = 0;
                    }
                }
            }

            $prev_point_dt_tracker = $point_dt_tracker;
            $prev_point_lat = $point_lat;
            $prev_point_lng = $point_lng;
            $prev_point_params = $point_params;
        }

        // add last zone record if it did not leave
        if ($in_zone != 0) {
            $in_zone_end = $route[$i - 1][0];
            $in_zone_duration = strtotime($in_zone_end) - strtotime($in_zone_start);

            $in_zone_route_length = convDistanceUnits($in_zone_route_length, 'km', $_SESSION["unit_distance"]);
            $in_zone_route_length = (round($in_zone_route_length * 100) / 100);

            $in_zones[] = [$in_zone_start,
                "",
                $in_zone_duration,
                $in_zone_route_length,
                $in_zone_engine_hours,
                $in_zone_name,
                $in_zone_lat,
                $in_zone_lng,
            ];

            if (isset($in_zones_total[$zone_id])) {
                $in_zones_total[$zone_id]['duration'] += $in_zone_duration;
                $in_zones_total[$zone_id]['route_length'] += $in_zone_route_length;
                $in_zones_total[$zone_id]['engine_hours'] += $in_zone_engine_hours;
            } else {
                $in_zones_total[$zone_id] = ['name' => $in_zone_name, 'duration' => $in_zone_duration, 'route_length' => $in_zone_route_length, 'engine_hours' => $in_zone_engine_hours];
            }
        }

        if (count($in_zones) == 0) {
            continue;
        }

        $data = [];

        for ($i = 0; $i < count($in_zones); ++$i) {
            $data[$i] = [
                "zone_in" => null,
                "zone_out" => null,
                "duration" => null,
                "route_length" => null,
                "engine_hours" => null,
                "zone_name" => null,
            ];

            $dt = new DateTime($in_zones[$i][0], new DateTimeZone('UTC'));
            $dt->setTimezone(new DateTimeZone($timezone_formatted));
            $data[$i]['zone_in'] = $dt->format('Y-m-d H:i:s');;
            $dt = new DateTime($in_zones[$i][1], new DateTimeZone('UTC'));
            $dt->setTimezone(new DateTimeZone($timezone_formatted));
            $data[$i]['zone_out'] = $dt->format('Y-m-d H:i:s');;
            $data[$i]['duration'] = $in_zones[$i][2];
            $data[$i]['route_length'] = $in_zones[$i][3] . ' ' . "km";
            $data[$i]['engine_hours'] = $in_zones[$i][4];
            $data[$i]['zone_name'] = $in_zones[$i][5];
        }

        $response[$name] = $data;
    }


    header('Content-Type: text/html; charset=utf-8');
    echo json_encode($response);
    die;
}

echo 'ERROR: unknown command';
die;
