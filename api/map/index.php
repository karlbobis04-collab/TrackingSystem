<?php

session_start();

include ($_SERVER['DOCUMENT_ROOT'] . '/init.php');
include ($_SERVER['DOCUMENT_ROOT'] . '/func/fn_common.php');
//checkUserSession();
//
//setUserSessionSettings($_SESSION["user_id"]);
//loadLanguage($_SESSION['language'], $_SESSION["units"]);

?>
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="robots" content="noindex">
    <meta name="googlebot" content="noindex">
    <title><? echo $gsValues['NAME'].' '.$gsValues['VERSION']; ?></title>

    <?
    if (file_exists('favicon.png'))
    {
        echo '<link rel="shortcut icon" href="'.$gsValues['URL_ROOT'].'/favicon.png" type="image/x-icon">';
    }
    else
    {
        echo '<link rel="shortcut icon" href="'.$gsValues['URL_ROOT'].'/favicon.ico" type="image/x-icon">';
    }
    ?>

    <link type="text/css" href="/theme/jquery-ui.css?v=<? echo $gsValues['VERSION_ID']; ?>" rel="Stylesheet" />
    <link type="text/css" href="/theme/jquery.qtip.css?v=<? echo $gsValues['VERSION_ID']; ?>" rel="Stylesheet" />
    <link type="text/css" href="/theme/ui.jqgrid.css?v=<? echo $gsValues['VERSION_ID']; ?>" rel="Stylesheet" />
    <link type="text/css" href="/theme/jquery.pnotify.default.css?v=<? echo $gsValues['VERSION_ID']; ?>" rel="Stylesheet" />
    <link type="text/css" href="/theme/jquery.multiple.css?v=<? echo $gsValues['VERSION_ID']; ?>" rel="Stylesheet" />

    <link type="text/css" href="/theme/style.css?v=<? echo $gsValues['VERSION_ID']; ?>" rel="Stylesheet" />
    <link type="text/css" href="/theme/style.custom.php?v=<? echo $gsValues['VERSION_ID']; ?>" rel="Stylesheet" />

    <link type="text/css" href="/theme/leaflet/leaflet.css?v=<? echo $gsValues['VERSION_ID']; ?>" rel="Stylesheet" />
    <link type="text/css" href="/theme/leaflet/markercluster.css?v=<? echo $gsValues['VERSION_ID']; ?>" rel="Stylesheet" />
    <link type="text/css" href="/theme/leaflet/leaflet-routing-machine.css?v=<? echo $gsValues['VERSION_ID']; ?>" rel="Stylesheet" />

    <?
    if ($gsValues['MAP_GOOGLE'] == 'true')
    {
        if ($gsValues['MAP_GOOGLE_KEY'] == '')
        {
            echo '<script src="'.$gsValues['HTTP_MODE'].'://maps.google.com/maps/api/js"></script>';
        }
        else
        {
            echo '<script src="'.$gsValues['HTTP_MODE'].'://maps.google.com/maps/api/js?key='.$gsValues['MAP_GOOGLE_KEY'].'"></script>';
        }
    }
    ?>

    <?
    if ($gsValues['MAP_YANDEX'] == 'true')
    {
        if ($gsValues['MAP_YANDEX_KEY'] == '')
        {
            echo '<script src="'.$gsValues['HTTP_MODE'].'://api-maps.yandex.ru/2.1/?lang=ru-RU"></script>';
        }
        else
        {
            echo '<script src="'.$gsValues['HTTP_MODE'].'://api-maps.yandex.ru/2.1/?apikey='.$gsValues['MAP_YANDEX_KEY'].'&lang=ru-RU"></script>';
        }
    }
    ?>

    <script type="text/javascript" src="/js/leaflet/leaflet.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/es6-promise.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script>ES6Promise.polyfill();</script>

    <script type="text/javascript" src="/js/md5.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/csv2json.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/xml2json.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/sprintf.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>

    <script type="text/javascript" src="/js/leaflet/tile/google.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/leaflet/tile/bing.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/leaflet/tile/yandex.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/leaflet/leaflet.editable.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/leaflet/leaflet.markercluster.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/leaflet/leaflet.polylinedecorator.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/leaflet/leaflet.routingmachine.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/leaflet/marker.rotate.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/leaflet/path.drag.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/leaflet/l.kml.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/leaflet/leaflet.browser.print.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>

    <?
    if ($gsValues['MAP_ARCGIS'] == 'true')
    {
        echo '<script src="js/leaflet/esri-leaflet.js"></script>';
    }
    ?>

    <script type="text/javascript" src="/js/jquery-2.1.4.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/jquery-migrate-1.2.1.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/jquery-ui.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/jquery.qtip.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/jquery.jqGrid.locale.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/jquery.jqGrid.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/jquery.pnotify.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/jquery.generatefile.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/jquery.blockUI.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/jquery.multiple.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>

    <script type="text/javascript" src="/js/jquery.flot.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/jquery.flot.crosshair.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/jquery.flot.navigate.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/jquery.flot.selection.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/jquery.flot.time.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/jquery.flot.resize.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/jquery.flot.pie.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/jquery.flot.categories.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>

    <script type="text/javascript" src="/js/jscolor.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>

    <script type="text/javascript" src="/js/moment.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>

    <script type="text/javascript" src="/js/push.min.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>

    <script type="text/javascript" src="/js/gs.config.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/gs.common.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
    <script type="text/javascript" src="/js/gs.connect.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>

    <?
    // check if spare parts files exist, if not, use joined file
    if(file_exists($_SERVER['DOCUMENT_ROOT'] . '/js/src/gs.tracking.js'))
    {
        ?>
        <script type="text/javascript" src="/js/src/gs.share.js"></script>
        <script type="text/javascript" src="/js/src/gs.dashboard.js"></script>
        <script type="text/javascript" src="/js/src/gs.datalist.js"></script>
        <script type="text/javascript" src="/js/src/gs.billing.js"></script>
        <script type="text/javascript" src="/js/src/gs.chat.js"></script>
        <script type="text/javascript" src="/js/src/gs.cmd.js"></script>
        <script type="text/javascript" src="/js/src/gs.dtc.js"></script>
        <script type="text/javascript" src="/js/src/gs.maintenance.js"></script>
        <script type="text/javascript" src="/js/src/gs.expenses.js"></script>
        <script type="text/javascript" src="/js/src/gs.events.js"></script>
        <script type="text/javascript" src="/js/src/gs.gui.js"></script>
        <script type="text/javascript" src="/js/src/gs.history.inpexp.js"></script>
        <script type="text/javascript" src="/js/src/gs.history.js"></script>
        <script type="text/javascript" src="/js/src/gs.img.js"></script>
        <script type="text/javascript" src="/js/src/gs.misc.js"></script>
        <script type="text/javascript" src="/js/src/gs.notify.js"></script>
        <script type="text/javascript" src="/js/src/gs.places.inpexp.js"></script>
        <script type="text/javascript" src="/js/src/gs.places.js"></script>
        <script type="text/javascript" src="/js/src/gs.places.markers.js"></script>
        <script type="text/javascript" src="/js/src/gs.places.routes.js"></script>
        <script type="text/javascript" src="/js/src/gs.places.zones.js"></script>
        <script type="text/javascript" src="/js/src/gs.reports.js"></script>
        <script type="text/javascript" src="/js/src/gs.tachograph.js"></script>
        <script type="text/javascript" src="/js/src/gs.tasks.js"></script>
        <script type="text/javascript" src="/js/src/gs.rilogbook.js"></script>
        <script type="text/javascript" src="/js/src/gs.settings.customfields.js"></script>
        <script type="text/javascript" src="/js/src/gs.settings.drivers.js"></script>
        <script type="text/javascript" src="/js/src/gs.settings.events.js"></script>
        <script type="text/javascript" src="/js/src/gs.settings.groups.js"></script>
        <script type="text/javascript" src="/js/src/gs.settings.js"></script>
        <script type="text/javascript" src="/js/src/gs.settings.objects.js"></script>
        <script type="text/javascript" src="/js/src/gs.settings.passengers.js"></script>
        <script type="text/javascript" src="/js/src/gs.settings.sensors.js"></script>
        <script type="text/javascript" src="/js/src/gs.settings.service.js"></script>
        <script type="text/javascript" src="/js/src/gs.settings.templates.js"></script>
        <script type="text/javascript" src="/js/src/gs.settings.kml.js"></script>
        <script type="text/javascript" src="/js/src/gs.settings.subaccounts.js"></script>
        <script type="text/javascript" src="/js/src/gs.settings.trailers.js"></script>
        <script type="text/javascript" src="/js/src/gs.tracking.js"></script>

    <?
    }
    else
    {
    ?>
        <script type="text/javascript" src="/js/gs.main.js?v=<? echo $gsValues['VERSION_ID']; ?>"></script>
        <?
    }
    ?>
</head>

<body onload="load()" onUnload="unload()">

<div id="content">
    <div id="map" style="position: absolute; width: 100vw; height: 100vh;top: unset;left: unset;right: unset;bottom: unset"></div>
    <div class="map-layer-control">
        <div class="row4">
            <select id="map_layer" class="select" style="min-width: 100px;" onChange="switchMapLayer($(this).val());"></select>
        </div>
    </div>
</div>
<input id="side_panel_places_zone_list_search" class="inputbox-search" type="text" value="" placeholder="' + la.SEARCH + '" maxlength="25">
<script type="text/javascript" src="/js/custom_Script.js"></script>

<script type="text/javascript">
    function loadSettingsApi(e, t)
    {
        switch (e) {
            case "cookies":
                var a = getCookie("gs_dragbars");
                null == a && (a = guiDragbars.objects + ";" + guiDragbars.events + ";" + guiDragbars.history + ";" + guiDragbars.bottom_panel), null != (a = a.split(";"))[0] && "" != a[0] && (guiDragbars.objects = a[0]), null != a[1] && "" != a[1] && (guiDragbars.events = a[1]), null != a[2] && "" != a[2] && (guiDragbars.history = a[2]), null != a[3] && "" != a[3] && (guiDragbars.bottom_panel = a[3]);
                var i = getCookie("gs_map");
                null == i && (i = gsValues.map_lat + ";" + gsValues.map_lng + ";" + gsValues.map_zoom + ";" + gsValues.map_layer + ";", i += gsValues.map_objects + ";" + gsValues.map_object_labels + ";" + gsValues.map_markers + ";" + gsValues.map_routes + ";" + gsValues.map_zones + ";" + gsValues.map_clusters + ";" + gsValues.map_kml), i = i.split(";"), "last" == settingsUserData.map_sp && (null != i[0] && "" != i[0] && (gsValues.map_lat = i[0]), null != i[1] && "" != i[1] && (gsValues.map_lng = i[1]), null != i[2] && "" != i[2] && (gsValues.map_zoom = i[2])), null != i[3] && "" != i[3] && (gsValues.map_layer = i[3]), null != i[4] && "" != i[4] && (gsValues.map_objects = strToBoolean(i[4])), null != i[5] && "" != i[5] && (gsValues.map_object_labels = strToBoolean(i[5])), null != i[6] && "" != i[6] && (gsValues.map_markers = strToBoolean(i[6])), null != i[7] && "" != i[7] && (gsValues.map_routes = strToBoolean(i[7])), null != i[8] && "" != i[8] && (gsValues.map_zones = strToBoolean(i[8])), null != i[9] && "" != i[9] && (gsValues.map_clusters = strToBoolean(i[9])), null != i[10] && "" != i[10] && (gsValues.map_kml = strToBoolean(i[10])), t(!0);
                break;
            case "server":
                var o = {
                    cmd: "GET_SETTINGS",
                    key: "F7C1B4961F5661983769D058C89DE795",
                    api: "user"
                };
                $.ajax({
                    type: "GET",
                    url: "/api/api.php",
                    data: o,
                    dataType: "json",
                    cache: !1,
                    success: function (e) {
                        console.log(e);
                        gsValues.url_root = e.url_root, gsValues.map_custom = e.map_custom, gsValues.map_osm = strToBoolean(e.map_osm), gsValues.map_bing = strToBoolean(e.map_bing), gsValues.map_google = strToBoolean(e.map_google), gsValues.map_google_street_view = strToBoolean(e.map_google_street_view), gsValues.map_google_traffic = strToBoolean(e.map_google_traffic), gsValues.map_mapbox = strToBoolean(e.map_mapbox), gsValues.map_arcgis = strToBoolean(e.map_arcgis), gsValues.map_yandex = strToBoolean(e.map_yandex), gsValues.map_bing_key = e.map_bing_key, gsValues.map_mapbox_key = e.map_mapbox_key, gsValues.map_arcgis_key = e.map_arcgis_key, gsValues.routing_osmr_service_url = e.routing_osmr_service_url, gsValues.map_layer = e.map_layer, gsValues.map_zoom = e.map_zoom, gsValues.map_lat = e.map_lat, gsValues.map_lng = e.map_lng, gsValues.address_display_object_data_list = strToBoolean(e.address_display_object_data_list), gsValues.address_display_event_data_list = strToBoolean(e.address_display_event_data_list), gsValues.address_display_history_route_data_list = strToBoolean(e.address_display_history_route_data_list), gsValues.notify_obj_expire = strToBoolean(e.notify_obj_expire), gsValues.notify_obj_expire_period = e.notify_obj_expire_period, gsValues.notify_account_expire = strToBoolean(e.notify_account_expire), gsValues.notify_account_expire_period = e.notify_account_expire_period, gsValues.sim_number = strToBoolean(e.sim_number), gsValues.object_control_default_templates = strToBoolean(e.object_control_default_templates), t(!0)
                    }
                });
                break;
            case "user":
                var o = {
                    cmd: "GET_USER",
                    key: "F7C1B4961F5661983769D058C89DE795",
                    api: "user"
                };
                $.ajax({
                    type: "GET",
                    url: "/api/api.php",
                    data: o,
                    dataType: "json",
                    cache: !1,
                    success: function (e) {
                        "subuser" != (settingsUserData = e).privileges && (document.getElementById("settings_main_sms_gateway").checked = strToBoolean(settingsUserData.sms_gateway), "" == settingsUserData.sms_gateway_type && (settingsUserData.sms_gateway_type = "app"), document.getElementById("settings_main_sms_gateway_type").value = settingsUserData.sms_gateway_type, document.getElementById("settings_main_sms_gateway_url").value = settingsUserData.sms_gateway_url, document.getElementById("settings_main_sms_gateway_identifier").value = settingsUserData.sms_gateway_identifier, document.getElementById("settings_main_sms_gateway_total_in_queue").innerHTML = settingsUserData.sms_gateway_total_in_queue, settingsSMSGatewaySwitchType()), document.getElementById("settings_main_push_notify_desktop").checked = strToBoolean(settingsUserData.push_notify_desktop), "" == settingsUserData.chat_notify && (settingsUserData.chat_notify = "alarm1.mp3"), document.getElementById("settings_main_chat_notify_sound_file").value = settingsUserData.chat_notify, document.getElementById("settings_main_dashboard_open_after_login").checked = settingsUserData.dashboard.open_after_login, document.getElementById("settings_main_map_startup_possition").value = settingsUserData.map_sp, document.getElementById("settings_main_map_icon_size").value = settingsUserData.map_is, document.getElementById("settings_main_history_route_color").value = settingsUserData.map_rc.substr(1), document.getElementById("settings_main_history_route_color").style.backgroundColor = settingsUserData.map_rc, document.getElementById("settings_main_history_route_highlight_color").value = settingsUserData.map_rhc.substr(1), document.getElementById("settings_main_history_route_highlight_color").style.backgroundColor = settingsUserData.map_rhc, document.getElementById("settings_main_map_object_cluster_popup").checked = strToBoolean(settingsUserData.map_ocp), document.getElementById("settings_main_groups_collapsed_objects").checked = settingsUserData.groups_collapsed.objects, document.getElementById("settings_main_groups_collapsed_markers").checked = settingsUserData.groups_collapsed.markers, document.getElementById("settings_main_groups_collapsed_routes").checked = settingsUserData.groups_collapsed.routes, document.getElementById("settings_main_groups_collapsed_zones").checked = settingsUserData.groups_collapsed.zones, document.getElementById("settings_main_od").value = settingsUserData.od;
                        settingsUserData.ohc;
                        document.getElementById("settings_main_ohc_no_connection").checked = settingsUserData.ohc.no_connection, document.getElementById("settings_main_ohc_no_connection_color").value = settingsUserData.ohc.no_connection_color.substr(1), document.getElementById("settings_main_ohc_no_connection_color").style.backgroundColor = settingsUserData.ohc.no_connection_color, document.getElementById("settings_main_datalist_position").value = settingsUserData.datalist;
                        var a = document.getElementById("settings_main_datalist_items");
                        if (0 != a) {
                            var i = settingsUserData.datalist_items.split(",");
                            multiselectSetValues(a, i)
                        }
                        if (document.getElementById("settings_main_ohc_stopped").checked = settingsUserData.ohc.stopped, document.getElementById("settings_main_ohc_stopped_color").value = settingsUserData.ohc.stopped_color.substr(1), document.getElementById("settings_main_ohc_stopped_color").style.backgroundColor = settingsUserData.ohc.stopped_color, document.getElementById("settings_main_ohc_moving").checked = settingsUserData.ohc.moving, document.getElementById("settings_main_ohc_moving_color").value = settingsUserData.ohc.moving_color.substr(1), document.getElementById("settings_main_ohc_moving_color").style.backgroundColor = settingsUserData.ohc.moving_color, document.getElementById("settings_main_ohc_engine_idle").checked = settingsUserData.ohc.engine_idle, document.getElementById("settings_main_ohc_engine_idle_color").value = settingsUserData.ohc.engine_idle_color.substr(1), document.getElementById("settings_main_ohc_engine_idle_color").style.backgroundColor = settingsUserData.ohc.engine_idle_color, document.getElementById("settings_main_language").value = settingsUserData.language, document.getElementById("system_language").value = settingsUserData.language, document.getElementById("settings_main_distance_unit").value = settingsUserData.unit_distance, document.getElementById("settings_main_capacity_unit").value = settingsUserData.unit_capacity, document.getElementById("settings_main_temperature_unit").value = settingsUserData.unit_temperature, document.getElementById("settings_main_currency").value = settingsUserData.currency, document.getElementById("settings_main_timezone").value = settingsUserData.timezone, 11 == settingsUserData.dst_start.length && 11 == settingsUserData.dst_end.length) {
                            document.getElementById("settings_main_dst").checked = strToBoolean(settingsUserData.dst);
                            var o = settingsUserData.dst_start.split(" ");
                            document.getElementById("settings_main_dst_start_mmdd").value = o[0], document.getElementById("settings_main_dst_start_hhmm").value = o[1];
                            var s = settingsUserData.dst_end.split(" ");
                            document.getElementById("settings_main_dst_end_mmdd").value = s[0], document.getElementById("settings_main_dst_end_hhmm").value = s[1]
                        } else document.getElementById("settings_main_dst").checked = !1, document.getElementById("settings_main_dst_start_mmdd").value = "", document.getElementById("settings_main_dst_start_hhmm").value = "00:00", document.getElementById("settings_main_dst_end_mmdd").value = "", document.getElementById("settings_main_dst_end_hhmm").value = "00:00";
                        var n = settingsUserData.info;
                        document.getElementById("settings_main_name_surname").value = n.name, document.getElementById("settings_main_company").value = n.company, document.getElementById("settings_main_address").value = n.address, document.getElementById("settings_main_post_code").value = n.post_code, document.getElementById("settings_main_city").value = n.city, document.getElementById("settings_main_country").value = n.country, document.getElementById("settings_main_phone1").value = n.phone1, document.getElementById("settings_main_phone2").value = n.phone2, document.getElementById("settings_main_email").value = n.email, document.getElementById("settings_main_old_password").value = "", document.getElementById("settings_main_new_password").value = "", document.getElementById("settings_main_new_password_rep").value = "", document.getElementById("settings_main_usage_email_daily").innerHTML = settingsUserData.usage_email_daily_cnt + "/" + settingsUserData.usage_email_daily, document.getElementById("settings_main_usage_sms_daily").innerHTML = settingsUserData.usage_sms_daily_cnt + "/" + settingsUserData.usage_sms_daily, document.getElementById("settings_main_usage_webhook_daily").innerHTML = settingsUserData.usage_webhook_daily_cnt + "/" + settingsUserData.usage_webhook_daily, document.getElementById("settings_main_usage_api_daily").innerHTML = settingsUserData.usage_api_daily_cnt + "/" + settingsUserData.usage_api_daily, settingsCheck(), t(!0)
                    }
                });
                break;
        }

    }

    function placesZoneLoadData()
    {
        $.ajax({
            type: "GET",
            url: "/api/api.php",
            data: o = {
                cmd: "USER_GET_ZONES",
                key: "F7C1B4961F5661983769D058C89DE795",
                api: "user"
            },
            dataType: "json",
            cache: !1,
            success: function (e) {
                placesZoneData.zones = e,
                    console.log(placesZoneData.zones);
                // placesZoneInitLists(),
                // placesZoneSetListCheckbox(),
                // placesZoneSetListNumber(),
                "" != placesZoneData.zones ? placesZoneAddAllToMap() : placesZoneRemoveAllFromMap()
            }
        })
    }

    function initMapApi()
    {
        map = L.map("map", {
            minZoom: gsValues.map_min_zoom,
            maxZoom: gsValues.map_max_zoom,
            editable: !0,
            zoomControl: !1
        }), defineMapLayers(), mapLayers.utils = L.layerGroup(), mapLayers.utils.addTo(map), mapLayers.realtime = createCluster("objects"), mapLayers.realtime.addTo(map), mapLayers.history = L.layerGroup(), mapLayers.history.addTo(map), mapLayers.places_markers = createCluster("markers"), mapLayers.places_markers.addTo(map), mapLayers.places_zones = L.layerGroup(), mapLayers.places_zones.addTo(map), mapLayers.places_routes = L.layerGroup(), mapLayers.places_routes.addTo(map), mapLayers.kml = L.layerGroup(), mapLayers.kml.addTo(map), map.addControl(L.control.zoom({
            zoomInText: "",
            zoomOutText: "",
            zoomInTitle: la.ZOOM_IN,
            zoomOutTitle: la.ZOOM_OUT
        })), L.MapViewControls = mapViewControls(), map.addControl(new L.MapViewControls), L.MapViewControls = mapToolControls(), map.addControl(new L.MapViewControls), L.Control.BrowserPrint.Utils.registerLayer(L.BingLayer, "L.BingLayer", function (e) {
            return new L.BingLayer(e._key, e.options)
        }), L.Control.BrowserPrint.Utils.registerLayer(L.Google, "L.Google", function (e) {
            return new L.Google(e._type)
        }), L.Control.BrowserPrint.Utils.registerLayer(L.Yandex, "L.Yandex", function (e) {
            return new L.Yandex
        }), L.control.browserPrint({
            title: la.PRINT_MAP,
            printModes: [L.control.browserPrint.mode.portrait(la.PORTRAIT, "A4"), L.control.browserPrint.mode.landscape(la.LANDSCAPE, "A4"), L.control.browserPrint.mode.custom(la.CUSTOM, "A4")]
        }).addTo(map), map.setView([gsValues.map_lat, gsValues.map_lng], gsValues.map_zoom), switchMapLayer(gsValues.map_layer), defineMapKMLLayers(map), gsValues.map_objects || document.getElementById("map_control_objects").click(), gsValues.map_object_labels || (iconObjectLabels.className = "icon-text disabled"), gsValues.map_markers || document.getElementById("map_control_markers").click(), gsValues.map_routes || document.getElementById("map_control_routes").click(), gsValues.map_zones || document.getElementById("map_control_zones").click(), gsValues.map_kml || document.getElementById("map_control_kml").click(), map.on("zoomend", function () {
            historyRouteDataPoints()
        });
    }





    loadSettingsApi('server');
    loadSettingsApi('user');
    loadSettingsApi('cookies');

</script>
</body>
</html>
