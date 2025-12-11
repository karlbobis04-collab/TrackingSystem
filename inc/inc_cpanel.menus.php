<ul id="dialog_subaccounts_subaccount_list_grid_action_menu" class="menu">
        <li><a class="icon-tick first-item" href="#" onclick="userSubaccountsActivateSelected();"><?php echo $la['ACTIVATE'];?></a></li>
        <li><a class="icon-close" href="#" onclick="userSubaccountsDeactivateSelected();"><?php echo $la['DEACTIVATE'];?></a></li>
        <li><a class="icon-remove3" href="#" onclick="userSubaccountsDeleteSelected();"><?php echo $la['DELETE'];?></a></li>
</ul>

<ul id="cpanel_user_list_grid_action_menu" class="menu">
        <li><a class="icon-tick first-item" href="#" onclick="userActivateSelected();"><?php echo $la['ACTIVATE'];?></a></li>
        <li><a class="icon-close" href="#" onclick="userDeactivateSelected();"><?php echo $la['DEACTIVATE'];?></a></li>
        <li><a class="icon-time" href="#" onclick="setExpirationSelected('open_users');"><?php echo $la['SET_EXPIRATION'];?></a></li>
        
        <?php if ($_SESSION["cpanel_privileges"] != 'manager'): ?>
        <li><a class="icon-import" href="#" onclick="userImport();"><?php echo $la['IMPORT'];?></a></li>
        <?php endif; ?>
        
        <li><a class="icon-remove3" href="#" onclick="userDeleteSelected();"><?php echo $la['DELETE'];?></a></li>
</ul>

<ul id="cpanel_object_list_grid_action_menu" class="menu">
        <li><a class="icon-tick first-item" href="#" onclick="objectActivateSelected();"><?php echo $la['ACTIVATE'];?></a></li>
        <li><a class="icon-close" href="#" onclick="objectDeactivateSelected();"><?php echo $la['DEACTIVATE'];?></a></li>
        <li><a class="icon-time" href="#" onclick="setExpirationSelected('open_objects');"><?php echo $la['SET_EXPIRATION'];?></a></li>
        <li><a class="icon-erase" href="#" onclick="objectClearHistorySelected();"><?php echo $la['CLEAR_HISTORY'];?></a></li>
        
        <?php if ($_SESSION["cpanel_privileges"] != 'manager'): ?>
        <li><a class="icon-import" href="#" onclick="objectImport();"><?php echo $la['IMPORT'];?></a></li>
        <?php endif; ?>

        <li><a class="icon-remove3" href="#" onclick="objectDeleteSelected();"><?php echo $la['DELETE'];?></a></li>
</ul>

<ul id="cpanel_unused_object_list_grid_action_menu" class="menu">
        <li><a class="icon-remove3 first-item" href="#" onclick="unusedObjectDeleteSelected();"><?php echo $la['DELETE'];?></a></li>
</ul>

<?php if ($_SESSION["billing"] == true): ?>
<ul id="cpanel_billing_plan_list_grid_action_menu" class="menu">
        <li><a class="icon-remove3 first-item" href="#" onclick="billingPlanDeleteSelected();"><?php echo $la['DELETE'];?></a></li>
</ul>
<?php endif; ?>

<ul id="dialog_user_edit_subaccount_list_grid_action_menu" class="menu">
        <li><a class="icon-tick first-item" href="#" onclick="userSubaccountActivateSelected();"><?php echo $la['ACTIVATE'];?></a></li>
        <li><a class="icon-close" href="#" onclick="userSubaccountDeactivateSelected();"><?php echo $la['DEACTIVATE'];?></a></li>
        <li><a class="icon-remove3" href="#" onclick="userSubaccountDeleteSelected();"><?php echo $la['DELETE'];?></a></li>
</ul>

<ul id="dialog_user_edit_object_list_grid_action_menu" class="menu">
        <li><a class="icon-tick first-item" href="#" onclick="userObjectActivateSelected();"><?php echo $la['ACTIVATE'];?></a></li>
        <li><a class="icon-close" href="#" onclick="userObjectDeactivateSelected();"><?php echo $la['DEACTIVATE'];?></a></li>
        <li><a class="icon-time" href="#" onclick="setExpirationSelected('open_user_objects');"><?php echo $la['SET_EXPIRATION'];?></a></li>
        <li><a class="icon-erase" href="#" onclick="userObjectClearHistorySelected();"><?php echo $la['CLEAR_HISTORY'];?></a></li>
        <li><a class="icon-remove3" href="#" onclick="userObjectDeleteSelected();"><?php echo $la['DELETE'];?></a></li>
</ul>

<?php if ($_SESSION["billing"] == true): ?>
<ul id="dialog_user_edit_billing_plan_list_grid_action_menu" class="menu">
        <li><a class="icon-remove3 first-item" href="#" onclick="userBillingPlanDeleteSelected();"><?php echo $la['DELETE'];?></a></li>
</ul>
<?php endif; ?>

<ul id="dialog_user_edit_usage_list_grid_action_menu" class="menu">
        <li><a class="icon-remove3 first-item" href="#" onclick="userUsageDeleteSelected();"><?php echo $la['DELETE'];?></a></li>
</ul>
