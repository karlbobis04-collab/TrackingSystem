<div id="dialog_notify" title="">
	<div class="row">
		<div class="row2">
			<div class="width100 center-middle">
				<span id="dialog_notify_text"></span>
			</div>
		</div>
	</div>
	<center>
		<input class="button" type="button" onclick="$('#dialog_notify').dialog('close');" value="<?php echo $la['OK']; ?>" />
	</center>
</div>

<div id="dialog_confirm" title="">
	<div class="row">
		<div class="row2">
			<div class="width100 center-middle">
				<span id="dialog_confirm_text"></span>
			</div>
		</div>
	</div>
	<center>
		<input class="button" type="button" onclick="confirmResponse(true);" value="<?php echo $la['YES']; ?>" />&nbsp;
		<input class="button" type="button" onclick="confirmResponse(false);" value="<?php echo $la['NO']; ?>" />
	</center>
</div>

<div id="dialog_about" title="<?php echo $la['ABOUT']; ?>">
	<div class="row">
		<center><img class="logo" src="<?php echo $gsValues['URL_ROOT'].'/img/'.$gsValues['LOGO']; ?>" /></center>
	</div>
	<center><?php echo '2010 - '.gmdate("Y").' © '.$gsValues['NAME'].'. '.$la['ALL_RIGHTS_RESERVED']; ?></center>
</div>

<div id="dialog_show_point" title="<?php echo $la['SHOW_POINT'];?>">
	<div class="row">
		<div class="row2">
			<div class="width30"><?php echo $la['LATITUDE']; ?></div>
			<div class="width70"><input id="dialog_show_point_lat" class="inputbox" type="text" value="" maxlength="15"></div>
		</div>
		<div class="row2">
			<div class="width30"><?php echo $la['LONGITUDE']; ?></div>
			<div class="width70"><input id="dialog_show_point_lng" class="inputbox" type="text" maxlength="15"></div>
		</div>
	</div>
	
	<center>
	    <input class="button icon-show icon" type="button" onclick="utilsShowPoint();" value="<?php echo $la['SHOW']; ?>" />
	    <input class="button icon-close icon" type="button" onclick="$('#dialog_show_point').dialog('close');" value="<?php echo $la['CANCEL']; ?>" />
	</center>
</div>

<div id="dialog_address_search" title="<?php echo $la['ADDRESS_SEARCH'];?>">
	<div class="row">
		<div class="row2">
			<div class="width100">
				<input class="inputbox" type='text' id='dialog_address_search_addr' onkeydown="if (event.keyCode == 13) utilsSearchAddress();" maxlength="100"/>
			</div>
		</div>
	</div>
		
	<center>
	    <input class="button icon-search icon" type="button" onclick="utilsSearchAddress();" value="<?php echo $la['SEARCH']; ?>" />&nbsp;&nbsp;&nbsp;
	    <input class="button icon-close icon" type="button" onclick="$('#dialog_address_search').dialog('close');" value="<?php echo $la['CANCEL']; ?>" />
	</center>
</div>

<div id="dialog_billing" title="<?php echo $la['BILLING']; ?>">
	<div class="info">
		<?php echo $la['BILLING_ALLOWS_TO_PURCHASE_ADDITIONAL_PLANS']; ?>
	</div>
	
	<table id="billing_plan_list_grid"></table>
	<div id="billing_plan_list_grid_pager"></div>
</div>

<div id="dialog_billing_plan_purchase" title="<?php echo $la['PURCHASE_PLAN']; ?>">
	<div id="billing_plan_purchase_list"></div>
</div>

<div id="dialog_billing_plan_use" title="">
	<div class="controls-block width100">
		<div class="block width20">
			<div class="info2">
				<?php echo $la['OBJECTS']; ?>:&nbsp;<span id="dialog_billing_plan_use_objects"></span>
			</div>
		</div>
		<div class="block width20">
			<div class="info2">
				<?php echo $la['PERIOD']; ?>:&nbsp;<span id="dialog_billing_plan_use_period"></span>
			</div>
		</div>
		<div class="block width30">
			<div class="info2">
				<?php echo $la['SELECTED']; ?>:&nbsp;<span id="dialog_billing_plan_use_selected"></span>
			</div>
		</div>
		<div class="block width30">
			<input class="button panel icon-check icon float-right" type="button" onclick="billingPlanUseActivate();" value="<?php echo $la['ACTIVATE']; ?>" />
		</div>
	</div>
	
	<div class="info">
		<?php echo $la['APPLY_CURRENT_PLAN_TO_BELOW_SELECTED_OBJECTS']; ?>
	</div>
	
	<table id="billing_plan_object_list_grid"></table>
	<div id="billing_plan_object_list_grid_pager"></div>
</div>

<div id="topHeader_status_total" title="<?php echo $la['TOP_HEADER_OBJECTS_STATUS_TOTAL']; ?>">
    <table id="topHeader_status_object_list_grid"></table>
    <div id="topHeader_status_object_list_grid_pager"></div>
    <a href="#" class="top_header_object_export_button top_header_object_export_button_gene">Export Excel</a>
</div>
<div id="topHeader_status_online" title="<?php echo $la['TOP_HEADER_OBJECTS_STATUS_ONLINE']; ?>">
    <table id="topHeader_status_object_online_list_grid"></table>
    <div id="topHeader_status_object_online_list_grid_pager"></div>
    <a href="#" class="top_header_object_export_button2 top_header_object_export_button_gene">Export Excel</a>
</div>
<div id="topHeader_status_problem" title="<?php echo $la['TOP_HEADER_OBJECTS_STATUS_PROBLEM']; ?>">
    <table id="topHeader_status_object_problem_list_grid"></table>
    <div id="topHeader_status_object_problem_list_grid_pager"></div>
    <a href="#" class="top_header_object_export_button3 top_header_object_export_button_gene">Export Excel</a>
</div>
<div id="topHeader_status_idel" title="<?php echo $la['TOP_HEADER_OBJECTS_STATUS_IDEL']; ?>" style="width: auto; min-height: 0px; max-height: none; height: 520px;">
    <table id="topHeader_status_object_idel_list_grid"></table>
    <div id="topHeader_status_object_idel_list_grid_pager"></div>
    <a href="#" class="top_header_object_export_button4 top_header_object_export_button_gene">Export Excel</a>
</div>
