<div id="map"></div>

<div class="map-layer-control">
	<div class="row4">
		<select id="map_layer" class="select" style="min-width: 100px;" onChange="switchMapLayer($(this).val());"></select>
	</div>
</div>

<div id="history_view_control" class="history-view-control">
	<a href="#" onclick="historyRouteRouteToggle();" title="<?php echo $la['ENABLE_DISABLE_ROUTE']; ?>">
		<span class="icon-route-route" id="history_view_control_route"></span>
	</a>
	<a href="#" onclick="historyRouteSnapToggle();" title="<?php echo $la['ENABLE_DISABLE_SNAP']; ?>">
		<span class="icon-route-snap disabled" id="history_view_control_snap"></span>
	</a>
	<a href="#" onclick="historyRouteArrowsToggle();" title="<?php echo $la['ENABLE_DISABLE_ARROWS']; ?>">
		<span class="icon-route-arrow disabled" id="history_view_control_arrows"></span>
	</a>
	<a href="#" onclick="historyRouteDataPointsToggle();" title="<?php echo $la['ENABLE_DISABLE_DATA_POINTS']; ?>">
		<span class="icon-route-data-point disabled" id="history_view_control_data_points"></span>
	</a>
	<a href="#" onclick="historyRouteStopsToggle();" title="<?php echo $la['ENABLE_DISABLE_STOPS']; ?>">
		<span class="icon-route-stop" id="history_view_control_stops"></span>
	</a>
	<a href="#" onclick="historyRouteEventsToggle();" title="<?php echo $la['ENABLE_DISABLE_EVENTS']; ?>">
		<span class="icon-route-event" id="history_view_control_events"></span>
	</a>
	<a href="#" onclick="historyHideRoute();" title="<?php echo $la['HIDE']; ?>">
		<span class="icon-close"></span>
	</a>
</div>

<div id="camera_control" class="camera-control">
	<?php echo $la['CAMERA']; ?>
</div>

<div id="street_view_control" class="street-view-control">
	<?php echo $la['STREET_VIEW']; ?>
</div>

<div id="top_panel">
	<div class="tp-menu left-menu">
		<? if ($gsValues["ABOUT"] == 'true') { ?>
			<div class="about-btn">
				<a href="#" onclick="$('#dialog_about').dialog('open');" title="<?php echo $la['ABOUT']; ?>">
					<img src="<?php echo $gsValues['URL_ROOT'] . '/img/' . $gsValues['LOGO_SMALL']; ?>" border="0" />
				</a>
			</div>

		<? } ?>
		<? if ($gsValues["HELP_PAGE"] == 'true') { ?>
			<div class="help-btn">
				<a href="<?php echo $gsValues['URL_HELP']; ?>" target="_blank" title="<?php echo $la['HELP']; ?>">
					<img src="theme/images/info.svg" border="0" />
				</a>
			</div>
		<? } ?>
		<div class="settings-btn">
			<a href="#" onclick="settingsOpen();" title="<?php echo $la['SETTINGS']; ?>">
				<img src="theme/images/settings.svg" border="0" />
			</a>
		</div>
		<? if ($_SESSION["privileges_dashboard"] == true) { ?>
			<div class="dashboard-btn">
				<a href="#" onclick="dashboardOpen();" title="<?php echo $la['DASHBOARD']; ?>">
					<img src="theme/images/dashboard.svg" border="0" />
				</a>
			</div>
		<? } ?>
		<div class="point-btn">
			<a href="#" onclick="$('#dialog_show_point').dialog('open');" title="<?php echo $la['SHOW_POINT']; ?>">
				<img src="theme/images/marker.svg" border="0" />
			</a>
		</div>
		<div class="search-btn">
			<a href="#" onclick="$('#dialog_address_search').dialog('open');" title="<?php echo $la['ADDRESS_SEARCH']; ?>">
				<img src="theme/images/search.svg" border="0" />
			</a>
		</div>
		<? if ($_SESSION["privileges_reports"] == true) { ?>
			<div class="report-btn">
				<a href="#" onclick="reportsOpen();" title="<?php echo $la['REPORTS']; ?>">
					<img src="theme/images/report.svg" border="0" />
				</a>
			</div>
		<? } ?>
		<? if (($_SESSION["privileges_tachograph"] == true) && (1 == 0)) { // disabled till next version
		?>
			<div class="report-btn">
				<a href="#" onclick="tachographOpen();" title="<?php echo $la['TACHOGRAPH']; ?>">
					<img src="theme/images/tachograph.svg" border="0" />
				</a>
			</div>
		<? } ?>
		<? if ($_SESSION["privileges_tasks"] == true) { ?>
			<div class="tasks-btn">
				<a href="#" onclick="tasksOpen();" title="<?php echo $la['TASKS']; ?>">
					<img src="theme/images/tasks.svg" border="0" />
				</a>
			</div>
		<? } ?>
		<? if ($_SESSION["privileges_rilogbook"] == true) { ?>
			<div class="rilogbook-btn">
				<a href="#" onclick="rilogbookOpen();" title="<?php echo $la['RFID_AND_IBUTTON_LOGBOOK']; ?>">
					<img src="theme/images/logbook.svg" border="0" />
				</a>
			</div>
		<? } ?>
		<? if ($_SESSION["privileges_dtc"] == true) { ?>
			<div class="dtc-btn">
				<a href="#" onclick="dtcOpen();" title="<?php echo $la['DIAGNOSTIC_TROUBLE_CODES']; ?>">
					<img src="theme/images/dtc.svg" border="0" />
				</a>
			</div>
		<? } ?>
		<? if ($_SESSION["privileges_maintenance"] == true) { ?>
			<div class="maintenance-btn">
				<a href="#" onclick="maintenanceOpen();" title="<?php echo $la['MAINTENANCE']; ?>">
					<img src="theme/images/maintenance.svg" border="0" />
				</a>
			</div>
		<? } ?>
		<? if ($_SESSION["privileges_expenses"] == true) { ?>
			<div class="expenses-btn">
				<a href="#" onclick="expensesOpen();" title="<?php echo $la['EXPENSES']; ?>">
					<img src="theme/images/expenses.svg" border="0" />
				</a>
			</div>
		<? } ?>
		<? if ($_SESSION["privileges_object_control"] == true) { ?>
			<div class="cmd-btn">
				<a href="#" onclick="cmdOpen();" title="<?php echo $la['OBJECT_CONTROL']; ?>">
					<img src="theme/images/cmd.svg" border="0" />
				</a>
			</div>
		<? } ?>
		<? if ($_SESSION["privileges_image_gallery"] == true) { ?>
			<div class="gallery-btn">
				<a href="#" onclick="imgOpen();" title="<?php echo $la['IMAGE_GALLERY']; ?>">
					<img src="theme/images/gallery.svg" border="0" />
				</a>
			</div>
		<? } ?>
		<? if ($_SESSION["privileges_chat"] == true) { ?>
			<div class="chat-btn">
				<a href="#" onclick="chatOpen();" title="<?php echo $la['CHAT']; ?>">
					<img class="float-left" src="theme/images/chat.svg" border="0" />
					<span id="chat_msg_count">0</span>
				</a>
			</div>
		<? } ?>
		<div>
			<a href="https://tamm.sa " title="TAMM">
				<img src="theme/images/tamm.png" />
			</a>
		</div>
		<div class="top_panel_dashboard_wrap">
			<div class="top_panel_dashboard_item" title="<?php echo $la['NO_DATA']; ?>" id='top_panel_dashboard_no_data'></div>
			<div class="top_panel_dashboard_item" title="<?php echo $la['OFFLINE']; ?>" id='top_panel_dashboard_offline'></div>
			<div class="top_panel_dashboard_item" title="<?php echo $la['STOPPED']; ?>" id='top_panel_dashboard_stopped'></div>
			<div class="top_panel_dashboard_item" title="<?php echo $la['MOVING']; ?>" id='top_panel_dashboard_moving'></div>
			<div class="top_panel_dashboard_item" title="<?php echo $la['TOP_HEADER_OBJECTS_STATUS_IDEL']; ?>" id='top_panel_dashboard_idle'></div>
			<div class="top_panel_dashboard_item" title="<?php echo $la['TOTAL']; ?>" id='top_panel_dashboard_total'></div>
		</div>
		<!-- <div class="report-btn">
            <a class="top_panel_btn_objects_numb" href="#" title="Numb">
                12
            </a>
        </div>
        <div class="report-btn">
            <a class="top_panel_btn_objects_online" href="#" title="Online"">
                12
            </a>
        </div>
        <div class="report-btn">
            <a class="top_panel_btn_objects_offline" href="#" title="Offline">
                12
            </a>
        </div>
        <div class="report-btn">
            <a class="top_panel_btn_objects_parked_on" href="#" title="Parked on">
                12
            </a>
        </div> -->
	</div>

	<div class="tp-menu right-menu">
		<div>
			<time-widget></time-widget>
		</div>
		<div class="select-language <? if ($_SESSION["cpanel_privileges"]) { ?>cp<? } ?>">
			<select id="system_language" onChange="switchLanguageTracking();" class="select">
				<?php echo getLanguageList(); ?>
			</select>
		</div>
		<? if ($_SESSION["cpanel_privileges"]) { ?>
			<div class="cpanel-btn">
				<a href="cpanel.php" title="<?php echo $la['CONTROL_PANEL']; ?>">
					<img src="theme/images/cogs-white.svg" border="0" />
				</a>
			</div>
		<? } ?>
		<? if ($_SESSION["billing"] == true) { ?>
			<div class="billing-btn">
				<a href="#" onclick="billingOpen();" title="<?php echo $la['BILLING']; ?>">
					<img class="float-left" src="theme/images/cart-white.svg" border="0" />
					<span id="billing_plan_count">0</span>
				</a>
			</div>
		<? } ?>
		<div class="user-btn">
			<a href="#" onclick="settingsOpenUser();" title="<?php echo $la['MY_ACCOUNT']; ?>">
				<img src="theme/images/user.svg" border="0" />
				<span><?php echo $_SESSION["username"]; ?></span>
			</a>
		</div>
		<div class="mobile-btn">
			<a href="mobile/tracking.php" title="<?php echo $la['MOBILE_VERSION']; ?>">
				<img src="theme/images/mobile.svg" border="0" />
			</a>
		</div>
		<div class="logout-btn">
			<a href="#" onclick="connectLogout();" title="<?php echo $la['LOGOUT']; ?>">
				<img src="theme/images/logout.svg" border="0" />
			</a>
		</div>
	</div>
</div>

<div id="side_panel">
	<ul>
		<li><a href="#side_panel_objects" onclick="datalistBottomSwitch('object');"><?php echo $la['OBJECTS']; ?></a></li>
		<li><a href="#side_panel_events" onclick="datalistBottomSwitch('event');"><?php echo $la['EVENTS']; ?></a></li>
		<li><a href="#side_panel_places" id="side_panel_places_tab"><?php echo $la['PLACES']; ?></a></li>
		<li><a href="#side_panel_history" onclick="datalistBottomSwitch('route');"><?php echo $la['HISTORY']; ?></a></li>
	</ul>

	<div id="side_panel_objects">
		<div id="side_panel_objects_object_list">
			<div id="loading_panel_text_objects">
				<div class="row">
					<div class="loader">
						<span></span><span></span><span></span><span></span><span></span><span></span><span></span>
					</div>
				</div>
			</div>
			<table id="side_panel_objects_object_list_grid"></table>
		</div>
		<div id="side_panel_objects_dragbar">
		</div>
		<div id="side_panel_objects_object_data_list">
			<table id="side_panel_objects_object_data_list_grid"></table>
		</div>
	</div>

	<div id="side_panel_events">
		<div id="side_panel_events_event_list">
			<table id="side_panel_events_event_list_grid"></table>
			<div id="side_panel_events_event_list_grid_pager"></div>
		</div>
		<div id="side_panel_events_dragbar">
		</div>
		<div id="side_panel_events_event_data_list">
			<table id="side_panel_events_event_datalist_grid"></table>
		</div>
	</div>

	<div id="side_panel_places">
		<ul>
			<li><a href="#side_panel_places_markers" id="side_panel_places_markers_tab"><span><?php echo $la['MARKERS']; ?> </span><span id="side_panel_places_markers_num"></span></a></li>
			<li><a href="#side_panel_places_routes" id="side_panel_places_routes_tab"><span><?php echo $la['ROUTES']; ?> </span><span id="side_panel_places_routes_num"></span></a></li>
			<li><a href="#side_panel_places_zones" id="side_panel_places_zones_tab"><span><?php echo $la['ZONES']; ?> </span><span id="side_panel_places_zones_num"></span></a></li>
		</ul>

		<div id="side_panel_places_markers">
			<div id="side_panel_places_marker_list">
				<table id="side_panel_places_marker_list_grid"></table>
				<div id="side_panel_places_marker_list_grid_pager"></div>
			</div>
		</div>

		<div id="side_panel_places_routes">
			<div id="side_panel_places_route_list">
				<table id="side_panel_places_route_list_grid"></table>
				<div id="side_panel_places_route_list_grid_pager"></div>
			</div>
		</div>

		<div id="side_panel_places_zones">
			<div id="side_panel_places_zone_list">
				<table id="side_panel_places_zone_list_grid"></table>
				<div id="side_panel_places_zone_list_grid_pager"></div>
			</div>
		</div>
	</div>

	<div id="side_panel_history">
		<div id="side_panel_history_parameters">
			<div class="row2">
				<div class="width35"><?php echo $la['OBJECT']; ?></div>
				<div class="width65"><select id="side_panel_history_object_list" class="select-search width100"></select></div>
			</div>
			<div class="row2">
				<div class="width35"><?php echo $la['FILTER']; ?></div>
				<div class="width65">
					<select id="side_panel_history_filter" class="select width100" onchange="switchDateFilter('history');">
						<option value="0" selected></option>
						<option value="1"><?php echo $la['LAST_HOUR']; ?></option>
						<option value="2"><?php echo $la['TODAY']; ?></option>
						<option value="3"><?php echo $la['YESTERDAY']; ?></option>
						<option value="4"><?php echo $la['BEFORE_2_DAYS']; ?></option>
						<option value="5"><?php echo $la['BEFORE_3_DAYS']; ?></option>
						<option value="6"><?php echo $la['THIS_WEEK']; ?></option>
						<option value="7"><?php echo $la['LAST_WEEK']; ?></option>
						<option value="8"><?php echo $la['THIS_MONTH']; ?></option>
						<option value="9"><?php echo $la['LAST_MONTH']; ?></option>
					</select>
				</div>
			</div>
			<div class="row2">
				<div class="width35"><?php echo $la['TIME_FROM']; ?></div>
				<div class="width31">
					<input readonly class="inputbox-calendar inputbox width100" id="side_panel_history_date_from" type="text" value="" />
				</div>
				<div class="width2"></div>
				<div class="width15">
					<select id="side_panel_history_hour_from" class="select width100">
						<?php include("inc/inc_dt.hours.php"); ?>
					</select>
				</div>
				<div class="width2"></div>
				<div class="width15">
					<select id="side_panel_history_minute_from" class="select width100">
						<?php include("inc/inc_dt.minutes.php"); ?>
					</select>
				</div>
			</div>
			<div class="row2">
				<div class="width35"><?php echo $la['TIME_TO']; ?></div>
				<div class="width31">
					<input readonly class="inputbox-calendar inputbox width100" id="side_panel_history_date_to" type="text" value="" />
				</div>
				<div class="width2"></div>
				<div class="width15">
					<select id="side_panel_history_hour_to" class="select width100">
						<?php include("inc/inc_dt.hours.php"); ?>
					</select>
				</div>
				<div class="width2"></div>
				<div class="width15">
					<select id="side_panel_history_minute_to" class="select width100">
						<?php include("inc/inc_dt.minutes.php"); ?>
					</select>
				</div>
			</div>

			<div class="row3">
				<div class="width35"><?php echo $la['STOPS']; ?></div>
				<div class="width31">
					<select id="side_panel_history_stop_duration" class="select width100">
						<option value="1">> 1 <?php echo $la['UNIT_MIN']; ?></option>
						<option value="2">> 2 <?php echo $la['UNIT_MIN']; ?></option>
						<option value="5">> 5 <?php echo $la['UNIT_MIN']; ?></option>
						<option value="10">> 10 <?php echo $la['UNIT_MIN']; ?></option>
						<option value="20">> 20 <?php echo $la['UNIT_MIN']; ?></option>
						<option value="30">> 30 <?php echo $la['UNIT_MIN']; ?></option>
						<option value="60">> 1 <?php echo $la['UNIT_H']; ?></option>
						<option value="120">> 2 <?php echo $la['UNIT_H']; ?></option>
						<option value="300">> 5 <?php echo $la['UNIT_H']; ?></option>
					</select>
				</div>
			</div>

			<div class="row3">
				<input style="width: 100px; margin-right: 3px;" class="button" type="button" value="<?php echo $la['SHOW']; ?>" onclick="historyLoadRoute();" />
				<input style="width: 100px; margin-right: 3px;" class="button" type="button" value="<?php echo $la['HIDE']; ?>" onclick="historyHideRoute();" />
				<input style="width: 134px;" id="side_panel_history_import_export_action_menu_button" class="button" type="button" value="<?php echo $la['IMPORT_EXPORT']; ?>" />
			</div>
		</div>

		<div id="side_panel_history_route">
			<table id="side_panel_history_route_detail_list_grid"></table>
		</div>

		<div id="side_panel_history_dragbar">
		</div>

		<div id="side_panel_history_route_data_list">
			<table id="side_panel_history_route_datalist_grid"></table>
		</div>
	</div>
</div>

<div id="bottom_panel">
	<div class="controls">
		<a href="#" onclick="hideBottomPanel();" title="<?php echo $la['HIDE']; ?>">
			<span class="icon-close"></span>
		</a>
	</div>

	<div id="bottom_panel_tabs" style="height: 100%;">
		<ul>
			<li id="bottom_panel_datalist_tab"><a href="#bottom_panel_datalist"><?php echo $la['DATA']; ?></a></li>
			<li><a href="#bottom_panel_graph"><?php echo $la['GRAPH']; ?></a></li>
			<li><a href="#bottom_panel_msg"><?php echo $la['MESSAGES']; ?></a></li>
		</ul>

		<div id="bottom_panel_datalist" class="datalist">
			<div id="bottom_panel_datalist_object_data_list" class="datalist-item-list">
				<div class="data-item-text"><?php echo $la['NO_OBJECT_SELECTED']; ?></div>
			</div>
			<div id="bottom_panel_datalist_event_data_list" class="datalist-item-list" style="display: none;">
				<div class="data-item-text"><?php echo $la['NO_EVENT_SELECTED']; ?></div>
			</div>
			<div id="bottom_panel_datalist_route_data_list" class="datalist-item-list" style="display: none;">
				<div class="data-item-text"><?php echo $la['NO_HISTORY_LOADED']; ?></div>
			</div>
		</div>

		<div id="bottom_panel_graph">
			<div class="graph-controls">
				<div class="graph-controls-left">
					<select id="bottom_panel_graph_data_source" class="select" style="width:120px;" onchange="historyRouteChangeGraphSource();"></select>
					<a href="#" onclick="historyRoutePlay();">
						<div class="panel-button" title="<?php echo $la['PLAY']; ?>">
							<img src="theme/images/play.svg" width="12px" border="0" />
						</div>
					</a>
					<a href="#" onclick="historyRoutePause();">
						<div class="panel-button" title="<?php echo $la['PAUSE']; ?>">
							<img src="theme/images/pause.svg" width="12px" border="0" />
						</div>
					</a>
					<a href="#" onclick="historyRouteStop();">
						<div class="panel-button" title="<?php echo $la['STOP']; ?>">
							<img src="theme/images/stop.svg" width="12px" border="0" />
						</div>
					</a>
					<select id="bottom_panel_graph_play_speed" class="select" style="width:50px;">
						<option value=1>x1</option>
						<option value=2>x2</option>
						<option value=3>x3</option>
						<option value=4>x4</option>
						<option value=5>x5</option>
						<option value=6>x6</option>
					</select>
				</div>
				<div class="graph-controls-right">
					<div id="bottom_panel_graph_label" class="graph-label"></div>

					<a href="#" onclick="graphPanLeft();">
						<div class="panel-button" title="<?php echo $la['PAN_LEFT']; ?>">
							<img src="theme/images/arrow-left.svg" width="12px" border="0" />
						</div>
					</a>

					<a href="#" onclick="graphPanRight();">
						<div class="panel-button" title="<?php echo $la['PAN_RIGHT']; ?>">
							<img src="theme/images/arrow-right.svg" width="12px" border="0" />
						</div>
					</a>

					<a href="#" onclick="graphZoomIn();">
						<div class="panel-button" title="<?php echo $la['ZOOM_IN']; ?>">
							<img src="theme/images/plus.svg" width="12px" border="0" />
						</div>
					</a>

					<a href="#" onclick="graphZoomOut();">
						<div class="panel-button" title="<?php echo $la['ZOOM_OUT']; ?>">
							<img src="theme/images/minus.svg" width="12px" border="0" />
						</div>
					</a>
				</div>
			</div>

			<div id="bottom_panel_graph_plot"></div>
		</div>

		<div id="bottom_panel_msg">
			<table id="bottom_panel_msg_list_grid"></table>
			<div id="bottom_panel_msg_list_grid_pager"></div>
		</div>
	</div>
</div>

<a href="#" onclick="showHideLeftPanel();">
	<div id="side_panel_dragbar">
	</div>
</a>

<a href="#" onclick="showBottomPanel();">
	<div id="bottom_panel_dragbar">
	</div>
</a>
