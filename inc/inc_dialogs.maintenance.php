<div id="dialog_maintenance" title="<?php echo $la['MAINTENANCE']; ?>">
	<table id="maintenance_list_grid"></table>
	<div id="maintenance_list_grid_pager"></div>
</div>

<div id="dialog_maintenance_service_properties" title="<?php echo $la['SERVICE_PROPERTIES'];?>">
	<div class="row">
		<div class="title-block"><?php echo $la['SERVICE']; ?></div>
		<div class="block width50">
			<div class="container">
				<div class="row2">
					<div class="width50"><?php echo $la['NAME']; ?></div>
					<div class="width50"><input id="dialog_maintenance_service_name" class="inputbox" type="text" value="" maxlength="30"></div>
				</div>				
				<div class="row2">
					<div class="width50"><?php echo $la['DATA_LIST']; ?></div>
					<div class="width10"><input id="dialog_maintenance_service_data_list" type="checkbox" class="checkbox" /></div>
				</div>
				<div class="row2">
					<div class="width50"><?php echo $la['POPUP']; ?></div>
					<div class="width10"><input id="dialog_maintenance_service_popup" type="checkbox" class="checkbox" /></div>
				</div>
				<div class="row2">
					<div class="width50"><?php echo $la['ODOMETER_INTERVAL'].' ('.$la["UNIT_DISTANCE"].')'; ?></div>
					<div class="width10"><input id="dialog_maintenance_service_odo" onchange="maintenanceServiceCheck();" type="checkbox" class="checkbox"/></div>
					<div class="width40"><input id="dialog_maintenance_service_odo_interval" onkeypress="return isNumberKey(event);" class="inputbox" type="text" value="" maxlength="15"></div>
				</div>
				
				<div class="row2">
					<div class="width50"><?php echo $la['ENGINE_HOURS_INTERVAL']. ' ('.$la["UNIT_H"].')'; ?></div>
					<div class="width10"><input id="dialog_maintenance_service_engh" onchange="maintenanceServiceCheck();" type="checkbox" class="checkbox"/></div>
					<div class="width40"><input id="dialog_maintenance_service_engh_interval" onkeypress="return isNumberKey(event);" class="inputbox" type="text" value="" maxlength="15"></div>
				</div>
				
				<div class="row2">
					<div class="width50"><?php echo $la['DAYS_INTERVAL']; ?></div>
					<div class="width10"><input id="dialog_maintenance_service_days" onchange="maintenanceServiceCheck();" type="checkbox" class="checkbox"/></div>
					<div class="width40"><input id="dialog_maintenance_service_days_interval" onkeypress="return isNumberKey(event);" class="inputbox" type="text" value="" maxlength="15"></div>
				</div>
			</div>
		</div>
		<div class="block width50">
			<div class="container last">
				<div class="row2">
					<div class="width50"><?php echo $la['OBJECTS']; ?></div>
					<div class="width50"><select id="dialog_maintenance_service_object_list" class="select-multiple-search width100" multiple="multiple"></select></div>
				</div>
				<div class="row2 empty"></div>
				<div class="row2 empty"></div>
				<div class="row2">
					<div class="width50"><?php echo $la['LAST_SERVICE'].' ('.$la["UNIT_DISTANCE"].')'; ?></div>
					<div class="width50"><input id="dialog_maintenance_service_odo_last" onkeypress="return isNumberKey(event);" class="inputbox" type="text" value="" maxlength="15"></div>
				</div>
				<div class="row2">
					<div class="width50"><?php echo $la['LAST_SERVICE']. ' ('.$la["UNIT_H"].')'; ?></div>
					<div class="width50"><input id="dialog_maintenance_service_engh_last" onkeypress="return isNumberKey(event);" class="inputbox" type="text" value="" maxlength="15"></div>
				</div>
				<div class="row2">
					<div class="width50"><?php echo $la['LAST_SERVICE']; ?></div>
					<div class="width50"><input id="dialog_maintenance_service_days_last" readonly class="inputbox inputbox-calendar" onkeypress="return isNumberKey(event);" class="inputbox" type="text" value="" maxlength="15"></div>
				</div>
			</div>
		</div>
	</div>
	<div class="row">
		<div class="title-block"><?php echo $la['TRIGGER_EVENT']; ?></div>
		<div class="block width50">
			<div class="container">
				<div class="row2">
					<div class="width50"><?  echo $la['ODOMETER_LEFT']. ' ('.$la["UNIT_DISTANCE"].')'; ?></div>
					<div class="width10"><input id="dialog_maintenance_service_odo_left" onchange="maintenanceServiceCheck();" type="checkbox" class="checkbox"/></div>
					<div class="width40"><input id="dialog_maintenance_service_odo_left_num" onkeypress="return isNumberKey(event);" class="inputbox" type="text" value="" maxlength="15"></div>
				</div>
				<div class="row2">
					<div class="width50"><?  echo $la['ENGINE_HOURS_LEFT']. ' ('.$la["UNIT_H"].')'; ?></div>
					<div class="width10"><input id="dialog_maintenance_service_engh_left" onchange="maintenanceServiceCheck();" type="checkbox" class="checkbox"/></div>
					<div class="width40"><input id="dialog_maintenance_service_engh_left_num" onkeypress="return isNumberKey(event);" class="inputbox" type="text" value="" maxlength="15"></div>
				</div>
				<div class="row2">
					<div class="width50"><?php echo $la['DAYS_LEFT']; ?></div>
					<div class="width10"><input id="dialog_maintenance_service_days_left" onchange="maintenanceServiceCheck();" type="checkbox" class="checkbox"/></div>
					<div class="width40"><input id="dialog_maintenance_service_days_left_num" onkeypress="return isNumberKey(event);" class="inputbox" type="text" value="" maxlength="15"></div>
				</div>
			</div>
		</div>
		<div class="block width50">
			<div class="container last">
				<div class="row2">
					<div class="width50"><?  echo $la['UPDATE_LAST_SERVICE']; ?></div>
					<div class="width50"><input id="dialog_maintenance_service_update_last" type="checkbox" class="checkbox"/></div>
				</div>
			</div>
		</div>
	</div>
	
	<center>
		<input class="button icon-save icon" type="button" onclick="maintenanceServiceProperties('save');" value="<?php echo $la['SAVE']; ?>" />&nbsp;
		<input class="button icon-close icon" type="button" onclick="maintenanceServiceProperties('cancel');" value="<?php echo $la['CANCEL']; ?>" />
	</center>
</div>

<div id="dialog_wasl_log" title="WASL log">
	<div class="flex_wrap">
		<div class="flex_wrap_calendar">
			<div> <?php echo $la['TIME_FROM']; ?></div>
			<input class="inputbox-calendar inputbox width100" id="wasl_log_from" type="text" value="" />
		</div>
		<div class="flex_wrap_calendar">
			<div class="width35"><?php echo $la['TIME_TO']; ?></div>
			<input class="inputbox-calendar inputbox width100" id="wasl_log_to" type="text" value="" />
		</div>
		<input class="button icon-save icon" type="button" onclick="getWaslLogs()" value="<?php echo $la['SHOW']; ?>" />
	</div>

	<table id="wasl_log_list_grid"></table>
	<div id="wasl_log_list_grid_pager"></div>
</div>
