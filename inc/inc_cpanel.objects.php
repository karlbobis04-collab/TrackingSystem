<div id="dialog_object_add" title="<?php echo $la['ADD_OBJECT'] ?>">
    <div class="row">
        <div class="row2">
            <div class="width40"><?php echo $la['ACTIVE']; ?></div>
            <div class="width60"><input id="dialog_object_add_active" class="checkbox" type="checkbox" /></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['NAME']; ?></div>
            <div class="width60"><input id="dialog_object_add_name" class="inputbox" type="text" value="" maxlength="25"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['IMEI']; ?></div>
            <div class="width60"><input id="dialog_object_add_imei" class="inputbox" type="text" maxlength="15"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['TRANSPORT_MODEL']; ?></div>
            <div class="width60"><input id="dialog_object_add_model" class="inputbox" type="text" value="" maxlength="30"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['VIN']; ?></div>
            <div class="width60"><input id="dialog_object_add_vin" class="inputbox" type="text" maxlength="20"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['PLATE_NUMBER']; ?></div>
            <div class="width60"><input id="dialog_object_add_plate_number" class="inputbox" type="text" maxlength="15"></div>
        </div>

        <div class="row2">
            <div class="width40"><?php echo $la['vehiclePlate_rightLetter']; ?></div>
            <div class="width60"><input id="dialog_object_add_vehiclePlate_rightLetter" class="inputbox" type="text" maxlength="15"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['vehiclePlate_middleLetter']; ?></div>
            <div class="width60"><input id="dialog_object_add_vehiclePlate_middleLetter" class="inputbox" type="text" maxlength="15"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['vehiclePlate_leftLetter']; ?></div>
            <div class="width60"><input id="dialog_object_add_vehiclePlate_leftLetter" class="inputbox" type="text" maxlength="15"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['sequenceNumber']; ?></div>
            <div class="width60"><input id="dialog_object_add_sequenceNumber" class="inputbox" type="text" maxlength="15"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['plateType']; ?></div>
            <select id="dialog_object_add_plateType" class="select width60">
                <option value="1"><?php echo $la['PRIVATE_CAR']; ?></option>
                <option value="2"><?php echo $la['PUBLIC_TRANSPORT']; ?></option>
                <option value="3"><?php echo $la['PRIVATE_TRANSPORT']; ?></option>
                <option value="4"><?php echo $la['PUBLIC_MINIBUS']; ?></option>
                <option value="5"><?php echo $la['PRIVATE_MINIBUS']; ?></option>
                <option value="6"><?php echo $la['TAXI']; ?></option>
                <option value="7"><?php echo $la['HEAVY_EQIPMENT']; ?></option>
                <option value="8"><?php echo $la['EXPORT']; ?></option>
                <option value="9"><?php echo $la['DIPLOMATIC']; ?></option>
            </select>

        </div>

        <div class="row2">
            <div class="width40"><?php echo $la['GPS_DEVICE']; ?></div>
            <div class="width60"><input id="dialog_object_add_device" class="inputbox" type="text" maxlength="30"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['SIM_CARD_NUMBER']; ?></div>
            <div class="width60"><input id="dialog_object_add_sim_number" class="inputbox" type="text" value="" maxlength="30"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['MANAGER']; ?></div>
            <div class="width60"><select id="dialog_object_add_manager_id" class="select width100"></select></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['EXPIRE_ON']; ?></div>
            <div class="width10"><input id="dialog_object_add_object_expire" class="checkbox" type="checkbox" onChange="objectAddCheck();"/></div>
            <div class="width50"><input class="inputbox-calendar inputbox width100" id="dialog_object_add_object_expire_dt"/></div>
        </div>
        <div class="row2">
            <div class="width100">
                <select id="dialog_object_add_users" multiple="multiple" class="width100"></select>
            </div>
        </div>
    </div>
    <center>
        <input class="button icon-new icon" type="button" onclick="objectAdd('add');" value="<?php echo $la['ADD']; ?>" />&nbsp;
        <input class="button icon-close icon" type="button" onclick="objectAdd('cancel');" value="<?php echo $la['CANCEL']; ?>" />
    </center>
</div>

<div id="dialog_object_edit" title="<?php echo $la['EDIT_OBJECT']; ?>">
    <div class="row">
        <div class="row2">
            <div class="width40"><?php echo $la['ACTIVE']; ?></div>
            <div class="width60"><input id="dialog_object_edit_active" class="checkbox" type="checkbox" /></div>
        </div>

        <div class="row2">
            <div class="width40"><?php echo $la['NAME']; ?></div>
            <div class="width60"><input id="dialog_object_edit_name" class="inputbox" type="text" maxlength="25" /></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['IMEI']; ?></div>
            <div class="width60"><input id="dialog_object_edit_imei" class="inputbox" type="text" maxlength="15" /></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['TRANSPORT_MODEL']; ?></div>
            <div class="width60"><input id="dialog_object_edit_model" class="inputbox" type="text" value="" maxlength="30"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['VIN']; ?></div>
            <div class="width60"><input id="dialog_object_edit_vin" class="inputbox" type="text" maxlength="20"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['PLATE_NUMBER']; ?></div>
            <div class="width60"><input id="dialog_object_edit_plate_number" class="inputbox" type="text" maxlength="20"></div>
        </div>

        <div class="row2">
            <div class="width40"><?php echo $la['vehiclePlate_rightLetter']; ?></div>
            <div class="width60"><input id="dialog_object_edit_vehiclePlate_rightLetter" class="inputbox" type="text" maxlength="15"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['vehiclePlate_middleLetter']; ?></div>
            <div class="width60"><input id="dialog_object_edit_vehiclePlate_middleLetter" class="inputbox" type="text" maxlength="15"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['vehiclePlate_leftLetter']; ?></div>
            <div class="width60"><input id="dialog_object_edit_vehiclePlate_leftLetter" class="inputbox" type="text" maxlength="15"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['sequenceNumber']; ?></div>
            <div class="width60"><input id="dialog_object_edit_sequenceNumber" class="inputbox" type="text" maxlength="15"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['plateType']; ?></div>
            <select id="dialog_object_edit_plateType" class="select width60">
                <option value="1"><?php echo $la['PRIVATE_CAR']; ?></option>
                <option value="2"><?php echo $la['PUBLIC_TRANSPORT']; ?></option>
                <option value="3"><?php echo $la['PRIVATE_TRANSPORT']; ?></option>
                <option value="4"><?php echo $la['PUBLIC_MINIBUS']; ?></option>
                <option value="5"><?php echo $la['PRIVATE_MINIBUS']; ?></option>
                <option value="6"><?php echo $la['TAXI']; ?></option>
                <option value="7"><?php echo $la['HEAVY_EQIPMENT']; ?></option>
                <option value="8"><?php echo $la['EXPORT']; ?></option>
                <option value="9"><?php echo $la['DIPLOMATIC']; ?></option>
            </select>

        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['GPS_DEVICE']; ?></div>
            <div class="width60"><input id="dialog_object_edit_device" class="inputbox" type="text" maxlength="30"></select></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['SIM_CARD_NUMBER']; ?></div>
            <div class="width60"><input id="dialog_object_edit_sim_number" class="inputbox" type="text" value="" maxlength="30"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['MANAGER']; ?></div>
            <div class="width60"><select id="dialog_object_edit_manager_id" class="select width100"></select></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['EXPIRE_ON']; ?></div>
            <div class="width10"><input id="dialog_object_edit_object_expire" class="checkbox" type="checkbox" onChange="objectEditCheck();"/></div>
            <div class="width50"><input class="inputbox-calendar inputbox width100" id="dialog_object_edit_object_expire_dt"/></div>
        </div>
        <div class="row2">
            <div class="width40">PMV code</div>
            <div class="width60"><input id="dialog_object_edit_pmv_code" class=" inputbox" type="text" value="" maxlength="30"></div>
        </div>
        <div class="row2">
            <div class="width40">Vehicle Equipment</div>
            <div class="width60"><select id="dialog_object_edit_vehicle_equipment" class="select width100"></select></div>
        </div>
        <div class="row2">
            <div class="width40">YOM</div>
            <div class="width60"><input id="dialog_object_edit_yom" class="inputbox width100" placeholder="YYYY" maxlength="4" /></div>
        </div>
        <div class="row2">
            <div class="width40">Regione</div>
            <div class="width60"><select id="dialog_object_edit_region" class="select width100"></select></div>
        </div>
        <div class="row2">
            <div class="width40">Project</div>
            <div class="width60"><select id="dialog_object_edit_project" class="select width100"></select></div>
        </div>
        <div class="row2">
                <div class="width40"><?php echo $la['STATUS']; ?></div>
                <div class="width60"><select id="dialog_object_edit_status" class="select width100"></select></div>
        </div>
        <div class="row2">
            <div class="width100">
                <select id="dialog_object_edit_users" multiple="multiple" class="width100"></select>
            </div>
        </div>
    </div>
    <center>
        <input class="button icon-save icon" type="button" onclick="objectEdit('save');" value="<?php echo $la['SAVE']; ?>" />&nbsp;
        <input class="button icon-close icon" type="button" onclick="objectEdit('cancel');" value="<?php echo $la['CANCEL']; ?>" />
    </center>
</div>
