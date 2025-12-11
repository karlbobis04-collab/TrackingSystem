<div id="dialog_send_email" title="<?php echo $la['SEND_EMAIL']; ?>">
    <div class="row">
        <div class="row2">
            <div class="width20"><?php echo $la['SEND_TO']; ?></div>
            <div class="width80">
                <select id="send_email_send_to" class="select width100" onchange="sendEmailSendToSwitch('test');">
                    <option value="all"><?php echo $la['ALL_USER_ACCOUNTS']; ?></option>
                    <option value="selected"><?php echo $la['SELECTED_USER_ACCOUNTS']; ?></option>
                </select>
            </div>
        </div>
        <div class="row2" id="send_email_username_row">
            <div class="width20"><?php echo $la['USERNAME']; ?></div>
            <div class="width80"><select id="send_email_username" multiple="multiple" class="width100"></select></div>
        </div>
        <div class="row2">
            <div class="width20"><?php echo $la['SUBJECT']; ?></div>
            <div class="width80"><input id="send_email_subject" class="inputbox" type="text" value="" maxlength="50"></div>
        </div>
        <div class="row3">
            <div class="width20"><?php echo $la['MESSAGE']; ?></div>
            <div class="width80"><textarea id="send_email_message" class="inputbox" style="height: 250px;" type='text'></textarea></div>
        </div>
        <div class="row3">
            <div class="width20"><?php echo $la['STATUS']; ?></div>
            <div class="width80">
                <div id="send_email_status" style="text-align:center;"></div>
            </div>
        </div>
    </div>

    <center>
        <input class="button icon-time icon" type="button" onclick="sendEmail('test');" value="<?php echo $la['TEST']; ?>" />&nbsp;
        <input class="button icon-create icon" type="button" onclick="sendEmail('send');" value="<?php echo $la['SEND']; ?>" />&nbsp;
        <input class="button icon-close icon" type="button" onclick="sendEmail('cancel');" value="<?php echo $la['CANCEL']; ?>" />
    </center>
</div>

<div id="dialog_subaccounts" title="<?php echo $la['SUB_ACCOUNTS']; ?>">
    <table id="dialog_subaccounts_subaccount_list_grid"></table>
    <div id="dialog_subaccounts_subaccount_list_grid_pager"></div>
</div>

<div id="dialog_user_add" title="<?php echo $la['ADD_USER']; ?>">
    <div class="row">
        <div class="row2">
            <div class="width40"><?php echo $la['EMAIL']; ?></div>
            <div class="width60"><input id="dialog_user_add_email" class="inputbox" type="text" maxlength="50"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['SEND_CREDENTIALS']; ?></div>
            <div class="width60"><input id="dialog_user_add_send" type="checkbox" class="checkbox" /></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['identityNumber']; ?></div>
            <div class="width60"><input id="dialog_user_add_identityNumber" class="inputbox" type="text" maxlength="50"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['commercial_record_number']; ?></div>
            <div class="width60"><input id="dialog_user_add_commercial_record_number" class="inputbox" type="text" maxlength="50"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['commercial_record_issueDateHijri']; ?></div>
            <div class="width60"><input id="dialog_user_add_commercial_record_issueDateHijri" class="inputbox-calendar-hijri inputbox" type="text" maxlength="50"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['phone_number']; ?></div>
            <div class="width60"><input id="dialog_user_add_phone_number" class="inputbox" type="text" maxlength="50"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['extension_number']; ?></div>
            <div class="width60"><input id="dialog_user_add_extension_number" class="inputbox" type="text" maxlength="50"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['manager_name']; ?></div>
            <div class="width60"><input id="dialog_user_add_manager_name" class="inputbox" type="text" maxlength="50"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['manager_phone_number']; ?></div>
            <div class="width60"><input id="dialog_user_add_manager_phone_number" class="inputbox" type="text" maxlength="50"></div>
        </div>
        <div class="row2">
            <div class="width40"><?php echo $la['manager_phone_number']; ?></div>
            <div class="width60"><input id="dialog_user_add_manager_mobile_number" class="inputbox" type="text" maxlength="50"></div>
        </div>
        <div class="wasl-notification-group">
            <div class="row2">
                <div class="width40"><?php echo $la['SEND_NOTIFICATION_TO_WASL_SERVICE']; ?></div>
                <div class="width60"><input id="dialog_user_add_send_wasl_notification" type="checkbox" name="wasl_notification" class="checkbox" /></div>
            </div>
            <div class="row2 wasl-notification-group-item">
                <div class="width40"><?php echo $la['wasl_company']; ?></div>
                <div class="width60"><input id="dialog_user_add_send_wasl_company" type="checkbox" class="checkbox" /></div>
            </div>
            <div class="row2 wasl-notification-group-item">
                <div class="width40"><?php echo $la['wasl_indivisual']; ?></div>
                <div class="width60"><input id="dialog_user_add_send_wasl_indivisual" type="checkbox" class="checkbox" /></div>
            </div>
        </div>
    </div>
    <center>
        <input class="button icon-new icon" type="button" onclick="userAdd('register');" value="<?php echo $la['REGISTER']; ?>" />&nbsp;
        <input class="button icon-close icon" type="button" onclick="userAdd('cancel');" value="<?php echo $la['CANCEL']; ?>" />
    </center>
</div>

<div id="dialog_user_edit" title="<?php echo $la['EDIT_USER']; ?>">
    <div id="dialog_user_edit_tabs">
        <ul>
            <li><a href="#dialog_user_edit_account"><?php echo $la['ACCOUNT']; ?></a></li>
            <?php if (is_loggedin_user_can_manage_mfa_settings() && is_loggedin_user_has_privileges(['admin', 'super_admin'])): ?>
            <li><a href="#dialog_user_edit_account_security"><?php echo $la['ACCOUNT_SETTINGS_LABEL_SECURITY']; ?></a></li>
            <?php endif; ?>
            <li><a href="#dialog_user_edit_wasl_info"><?php echo $la['WASL_INFO']; ?></a></li>
            <li><a href="#dialog_user_edit_contact_info"><?php echo $la['CONTACT_INFO']; ?></a></li>
            <li><a href="#dialog_user_edit_subaccounts"><?php echo $la['SUB_ACCOUNTS']; ?></a></li>
            <li><a href="#dialog_user_edit_objects"><?php echo $la['OBJECTS']; ?></a></li>
            <? if ($_SESSION["billing"] == true) { ?>
                <li><a href="#dialog_user_edit_billing_plans"><?php echo $la['BILLING_PLANS']; ?></a></li>
            <? } ?>
            <li><a href="#dialog_user_edit_usage"><?php echo $la['USAGE']; ?></a></li>
        </ul>

        <div id="dialog_user_edit_account">
            <div class="controls">
                <input class="button panel icon-save icon" type="button" onclick="userEdit('save');" value="<?php echo $la['SAVE']; ?>">
                <input class="button panel icon-key icon" type="button" onclick="userEditLogin();" value="<?php echo $la['LOGIN_AS_USER']; ?>">
            </div>
            <div class="block width40">
                <div class="container">
                    <div class="row">
                        <div class="title-block"><?php echo $la['USER']; ?></div>
                        <div class="row2">
                            <div class="width40"><?php echo $la['ACTIVE']; ?></div>
                            <div class="width60"><input id="dialog_user_edit_account_active" class="checkbox" type="checkbox" /></div>
                        </div>
                        <div class="row2">
                            <div class="width40"><?php echo $la['USERNAME']; ?></div>
                            <div class="width60"><input id="dialog_user_edit_account_username" class="inputbox" maxlength="50" /></div>
                        </div>
                        <div class="row2">
                            <div class="width40"><?php echo $la['EMAIL']; ?></div>
                            <div class="width60"><input id="dialog_user_edit_account_email" class="inputbox" maxlength="50" /></div>
                        </div>

                        <?php if (is_loggedin_user_has_privileges(['admin', 'super_admin'])): ?>
                        <div class="row2">
                            <div class="width40"><?php echo $la['ACCOUNT_SETTINGS_LABEL_EMAIL_VALID']; ?></div>
                            <div class="width60"><input id="dialog_user_edit_account_email_valid" class="inputbox" maxlength="50" disabled /></div>
                        </div>
                        <div class="row2">
                            <div class="width40"><?php echo $la['ACCOUNT_SETTINGS_LABEL_EMAIL_CONFIRMED']; ?></div>
                            <div class="width60"><input id="dialog_user_edit_account_email_confirmed" class="inputbox" maxlength="50" disabled /></div>
                        </div>
                        <?php endif; ?>

                        <div class="row2">
                            <div class="width40"><?php echo $la['PASSWORD']; ?></div>
                            <div class="width60"><input id="dialog_user_edit_account_password" class="inputbox" maxlength="20" placeholder="<?php echo $la['ENTER_NEW_PASSWORD']; ?>" /></div>
                        </div>
                        <div class="row2">
                            <div class="width40"><?php echo $la['PRIVILEGES']; ?></div>
                            <div class="width60"><select id="dialog_user_edit_account_privileges" class="select width100" onChange="userEditCheck();"></select></div>
                        </div>
                        <? if (($_SESSION["cpanel_privileges"] == 'super_admin') || ($_SESSION["cpanel_privileges"] == 'admin')) { ?>
                            <div class="row2">
                                <div class="width40"><?php echo $la['MANAGER']; ?></div>
                                <div class="width60"><select id="dialog_user_edit_account_manager_id" class="select width100" onChange="userEditCheck();"></select></div>
                            </div>
                        <? } ?>
                        <div class="row2">
                            <div class="width40">
                                <?php echo $la['EXPIRE_ON']; ?>
                            </div>
                            <div class="width10">
                                <input id="dialog_user_edit_account_expire" type="checkbox" class="checkbox" onChange="userEditCheck();" />
                            </div>
                            <div class="width50">
                                <input class="inputbox-calendar inputbox width100" id="dialog_user_edit_account_expire_dt" />
                            </div>
                        </div>
                    </div>

                    <?php if (is_loggedin_user_has_privileges(['admin', 'super_admin'])): ?>
                        <div class="row">
                            <div class="title-block"><?php echo $la['MANAGER_PRIVILEGES']; ?></div>
                            <div class="row2">
                                <div class="width40"><?php echo $la['BILLING']; ?></div>
                                <div class="width30">
                                    <select id="dialog_user_edit_account_manager_billing" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            </div>

            <div class="block width60">
                <div class="container last">
                    <div class="row">
                        <div class="title-block"><?php echo $la['ACCOUNT_PRIVILEGES']; ?></div>
                        <div style="height: 460px; overflow-y: scroll;">
                            <div class="row2">
                                <div class="width50">
                                    OSM Map
                                </div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_map_osm" class="select width100" />
                                    <option value="true"><?php echo $la['YES']; ?></option>
                                    <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50">
                                    Bing Maps
                                </div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_map_bing" class="select width100" />
                                    <option value="true"><?php echo $la['YES']; ?></option>
                                    <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50">
                                    Google Maps
                                </div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_map_google" class="select width100" />
                                    <option value="true"><?php echo $la['YES']; ?></option>
                                    <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50">
                                    Google Maps Street View
                                </div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_map_google_street_view" class="select width100" />
                                    <option value="true"><?php echo $la['YES']; ?></option>
                                    <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50">
                                    Google Maps Traffic
                                </div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_map_google_traffic" class="select width100" />
                                    <option value="true"><?php echo $la['YES']; ?></option>
                                    <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50">
                                    Mapbox Maps
                                </div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_map_mapbox" class="select width100" />
                                    <option value="true"><?php echo $la['YES']; ?></option>
                                    <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50">
                                    ArcGIS Maps
                                </div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_map_arcgis" class="select width100" />
                                    <option value="true"><?php echo $la['YES']; ?></option>
                                    <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50">
                                    Yandex Map
                                </div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_map_yandex" class="select width100" />
                                    <option value="true"><?php echo $la['YES']; ?></option>
                                    <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <? if (($_SESSION["cpanel_privileges"] == 'super_admin') || ($_SESSION["cpanel_privileges"] == 'admin')) { ?>
                                <div class="row2">
                                    <div class="width50"><?php echo $la['ADD_OBJECTS']; ?></div>
                                    <div class="width20">
                                        <select id="dialog_user_edit_account_obj_add" class="select width100" onChange="userEditCheck();">
                                            <option value="true"><?php echo $la['YES']; ?></option>
                                            <option value="false"><?php echo $la['NO']; ?></option>
                                            <option value="trial"><?php echo $la['TRIAL']; ?></option>
                                        </select>
                                    </div>
                                </div>
                                <div class="row2">
                                    <div class="width50"><?php echo $la['OBJECT_LIMIT']; ?></div>
                                    <div class="width20">
                                        <select id="dialog_user_edit_account_obj_limit" class="select width100" onChange="userEditCheck();">
                                            <option value="true"><?php echo $la['YES']; ?></option>
                                            <option value="false"><?php echo $la['NO']; ?></option>
                                        </select>
                                    </div>
                                    <div class="width2"></div>
                                    <div class="width20">
                                        <input id="dialog_user_edit_account_obj_limit_num" class="inputbox width100" onkeypress="return isNumberKey(event);" maxlength="4" />
                                    </div>
                                </div>
                                <div class="row2">
                                    <div class="width50"><?php echo $la['OBJECT_DATE_LIMIT']; ?></div>
                                    <div class="width20">
                                        <select id="dialog_user_edit_account_obj_days" class="select width100" onChange="userEditCheck();">
                                            <option value="true"><?php echo $la['YES']; ?></option>
                                            <option value="false"><?php echo $la['NO']; ?></option>
                                        </select>
                                    </div>
                                    <div class="width2"></div>
                                    <div class="width20">
                                        <input class="inputbox-calendar inputbox width100" id="dialog_user_edit_account_obj_days_dt" />
                                    </div>
                                </div>
                            <? } ?>
                            <div class="row2">
                                <div class="width50"><?php echo $la['EDIT_OBJECTS']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_obj_edit" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['DELETE_OBJECTS']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_obj_delete" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['CLEAR_OBJECTS_HISTORY']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_obj_history_clear" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['DASHBOARD']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_dashboard" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['KML']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_kml" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['HISTORY']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_history" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['REPORTS']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_reports" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2" style="display: none;">
                                <div class="width50"><?php echo $la['TACHOGRAPH']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_tachograph" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['TASKS']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_tasks" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['RFID_AND_IBUTTON_LOGBOOK']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_rilogbook" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['DIAGNOSTIC_TROUBLE_CODES']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_dtc" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['MAINTENANCE']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_maintenance" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['EXPENSES']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_expenses" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['OBJECT_CONTROL']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_object_control" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['IMAGE_GALLERY']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_image_gallery" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['CHAT']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_chat" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['SUB_ACCOUNTS']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_subaccounts" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['SERVER_SMS_GATEWAY']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_account_sms_gateway_server" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['API']; ?></div>
                                <div class="width20">
                                    <select id="dialog_user_edit_api_active" class="select width100">
                                        <option value="true"><?php echo $la['YES']; ?></option>
                                        <option value="false"><?php echo $la['NO']; ?></option>
                                    </select>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50"><?php echo $la['API_KEY']; ?></div>
                                <div class="width50">
                                    <input id="dialog_user_edit_api_key" class="inputbox width100" readOnly="true" />
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50">
                                    <?php echo $la['MAX_MARKERS']; ?>
                                </div>
                                <div class="width20">
                                    <input id="dialog_user_edit_places_markers" class="inputbox width100" onkeypress="return isNumberKey(event);" maxlength="5" />
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50">
                                    <?php echo $la['MAX_ROUTES']; ?>
                                </div>
                                <div class="width20">
                                    <input id="dialog_user_edit_places_routes" class="inputbox width100" onkeypress="return isNumberKey(event);" maxlength="5" />
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50">
                                    <?php echo $la['MAX_ZONES']; ?>
                                </div>
                                <div class="width20">
                                    <input id="dialog_user_edit_places_zones" class="inputbox width100" onkeypress="return isNumberKey(event);" maxlength="5" />
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50">
                                    <?php echo $la['MAX_EMAILS_DAILY']; ?>
                                </div>
                                <div class="width20">
                                    <input id="dialog_user_edit_usage_email_daily" class="inputbox width100" onkeypress="return isNumberKey(event);" maxlength="8" />
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50">
                                    <?php echo $la['MAX_SMS_DAILY']; ?>
                                </div>
                                <div class="width20">
                                    <input id="dialog_user_edit_usage_sms_daily" class="inputbox width100" onkeypress="return isNumberKey(event);" maxlength="8" />
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50">
                                    <?php echo $la['MAX_WEBHOOK_DAILY']; ?>
                                </div>
                                <div class="width20">
                                    <input id="dialog_user_edit_usage_webhook_daily" class="inputbox width100" onkeypress="return isNumberKey(event);" maxlength="8" />
                                </div>
                            </div>
                            <div class="row2">
                                <div class="width50">
                                    <?php echo $la['MAX_API_DAILY']; ?>
                                </div>
                                <div class="width20">
                                    <input id="dialog_user_edit_usage_api_daily" class="inputbox width100" onkeypress="return isNumberKey(event);" maxlength="8" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (is_loggedin_user_can_manage_mfa_settings() && is_loggedin_user_has_privileges(['admin', 'super_admin'])): ?>
        <div id="dialog_user_edit_account_security">
            <div class="controls">
                <input class="button panel icon-save icon" type="button" onclick="saveUserSecuritySettings();" value="<?php echo $la['SAVE']; ?>">
                <input class="button panel icon-key icon" type="button" onclick="userEditLogin();" value="<?php echo $la['LOGIN_AS_USER']; ?>">
            </div>
            <div class="block width100">
                <div class="container">
                    <div class="row">
                        <div class="title-block"><?php echo $la['ACCOUNT_SETTINGS_LABEL_SECURITY']; ?></div>
                        <div class="row2">
                            <div class="width100"><?php echo $la['ACCOUNT_SETTINGS_LABEL_TWO_FACTOR_AUTHENTICATION']; ?></div>
                        </div>

                        <div class="row2 row-middle" id="account-settings-security-verify-with-email">
                            <div class="width50 row-middle"><?php echo $la['ACCOUNT_SETTINGS_LABEL_VERIFY_WITH_EMAIL']; ?></div>
                            <div class="width50 row-middle">
                                <input
                                        class="checkbox"
                                        type="checkbox"
                                        id="user-account-settings-security-mfa-verify-with-email-enabled"
                                        name="user_account_settings_security_mfa_verify_with_email_enabled" />
                                <span class="tooltip" data-tooltip="<?php echo htmlspecialchars($la['ACCOUNT_SETTINGS_HELPER_TEXT_VERIFY_WITH_EMAIL'], ENT_QUOTES, 'UTF-8'); ?>">
                                <span class="help-icon" tabindex="0" aria-label="More info">?</span>
                            </span>
                            </div>
                        </div>

                        <div class="row2 row-middle" id="account-settings-security-verify-with-email-could-not-enable-2fa">
                            <div class="width100 row-middle">
                                <div class="notice" role="alert" aria-live="polite">
                                    <div class="content">
                                        <div class="title">
                                            <?php echo htmlspecialchars($la['ACCOUNT_SETTINGS_ERROR_LABEL_COULD_NOT_ENABLE_2FA'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <p class="message">
                                            <?php echo htmlspecialchars($la['ACCOUNT_SETTINGS_ERROR_MESSAGE_COULD_NOT_ENABLE_2FA'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row2 row-middle" id="account-settings-security-verify-with-email-email-verification-required">
                            <div class="width100 row-middle">
                                <div class="notice" role="alert" aria-live="polite">
                                    <div class="content">
                                        <div class="title">
                                            <?php echo htmlspecialchars($la['ACCOUNT_SETTINGS_ERROR_LABEL_EMAIL_VERIFICATION_REQUIRED'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <p class="message">
                                            <?php echo htmlspecialchars($la['ACCOUNT_SETTINGS_ERROR_MESSAGE_EMAIL_VERIFICATION_REQUIRED'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                        </p>
                                        <div class="container-resend-email">
                                            <div class="container-resend-email-timer container-resend-email-timer-hidden">
                                            <span
                                                    class="timer-resend-email"
                                                    data-message="<?php echo htmlspecialchars($la['ACCOUNT_SETTINGS_LABEL_REQUEST_NEW_VALIDATION_CODE'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                                <?php echo htmlspecialchars($la['ACCOUNT_SETTINGS_LABEL_REQUEST_NEW_VALIDATION_CODE'] ?? '', ENT_QUOTES, 'UTF-8'); ?>
                                                <!--
                                                You can request a new validation code in <span class="timer-resend-email-counter">60</span> seconds.
                                                -->
                                            </span>
                                            </div>
                                            <div class="container-resend-email-button">
                                                <input
                                                        type="button"
                                                        class="button icon-email icon button-resend-email"
                                                        id="user-account-settings-security-button-resend-email"
                                                        onclick="accountSettingsResendVerificationEmail();"
                                                        value="<?php echo htmlspecialchars($la['ACCOUNT_SETTINGS_LABEL_RESEND_EMAIL'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- aaa -->
        <div id="dialog_user_edit_wasl_info">
            <div class="controls">
                <input class="button panel icon-save icon" type="button" onclick="userEdit('save');" value="<?php echo $la['SAVE']; ?>">
            </div>
            <div class="block width100">
                <div class="wasl-notification-group">
                    <div class="row wasl-box">
                        <div class="title-block wasl-box"><?php echo $la['SEND_DATA_TO_WASL']; ?></div>
                        <div class="row2">
                            <div class="width40"><?php echo $la['SEND_NOTIFICATION_TO_WASL_SERVICE']; ?></div>
                            <div class="width60"><input id="dialog_user_edit_send_wasl_notification" type="checkbox" name="wasl_notification" class="checkbox" /></div>
                        </div>
                        <div class="row2 wasl-notification-group-item">
                            <div class="width40"><?php echo $la['wasl_company']; ?></div>
                            <div class="width60"><input id="dialog_user_edit_send_wasl_company" type="radio" name="wasl_type" class="checkbox" checked /></div>
                        </div>
                        <div class="row2 wasl-notification-group-item">
                            <div class="width40"><?php echo $la['wasl_indivisual']; ?></div>
                            <div class="width60"><input id="dialog_user_edit_send_wasl_indivisual" type="radio" name="wasl_type" class="checkbox" /></div>
                        </div>
                    </div>
                    <div class="container last wasl-notification-group-item">
                        <div class="title-block"><?php echo $la['WASL_INFO']; ?></div>
                        <div class="row2">
                            <div class="width40"><?php echo $la['identityNumber']; ?></div>
                            <div class="width60">
                                <input id="dialog_user_edit_identityNumber" require class="inputbox" type="text" maxlength="50" placeholder="<?php echo $la['identityNumber']; ?>">
                                <div id="identityNumberError" class="wasl_form_box" style="display: none">
                                    <img src="/theme/images/marker-form.svg" border="0" class="wasl-img">
                                    <div>This field is required. Organization or individual identity number. 10 digits.</div>
                                </div>
                            </div>
                        </div>
                        <div class="row2" id="dateOfBirthHijriBox">
                            <div class="width40">Date of birth Hijri</div>
                            <div class="width60">
                                <input id="dateOfBirthHijri" class="inputbox" type="text" maxlength="50" placeholder="Date of birth Hijri">
                                <div id="dateOfBirthHijriError" class="wasl_form_box" style="display: none">
                                    <img src="/theme/images/marker-form.svg" border="0" class="wasl-img">
                                    <div>This field is required.</div>
                                </div>
                            </div>
                        </div>
                        <div class="row2" id="dialog_user_edit_commercial_record_numberBox">
                            <div class="width40"><?php echo $la['commercial_record_number']; ?></div>
                            <div class="width60">
                                <input id="dialog_user_edit_commercial_record_number" class="inputbox" type="text" maxlength="50" placeholder="<?php echo $la['commercial_record_number']; ?>">
                                <div id="commercialRecordNumberError" class="wasl_form_box" style="display: none">
                                    <img src="/theme/images/marker-form.svg" border="0" class="wasl-img">
                                    <div>This field is required. The number of commercial registration of the company. 10 digits</div>
                                </div>
                            </div>
                        </div>
                        <div class="row2" id="dialog_user_edit_commercial_record_issueDateHijriBox">
                            <div class="width40"><?php echo $la['commercial_record_issueDateHijri']; ?></div>
                            <div class="width60">
                                <input id="dialog_user_edit_commercial_record_issueDateHijri" class="inputbox-calendar-hijri inputbox" type="text" maxlength="50" placeholder="<?php echo $la['commercial_record_issueDateHijri']; ?>">
                                <div id="recordIssueDateHijriError" class="wasl_form_box" style="display: none">
                                    <img src="/theme/images/marker-form.svg" border="0" class="wasl-img">
                                    <div>This field is required.</div>
                                </div>
                            </div>
                        </div>
                        <div class="row2">
                            <div class="width40"><?php echo $la['phone_number']; ?></div>
                            <div class="width60">
                                <input id="dialog_user_edit_phone_number" class="inputbox" type="text" maxlength="50" placeholder="<?php echo $la['phone_number']; ?>">
                                <div id="phoneNumberError" class="wasl_form_box" style="display: none">
                                    <img src="/theme/images/marker-form.svg" border="0" class="wasl-img">
                                    <div>This field is required. Phone number of operating company. It must start with "+966"</div>
                                </div>
                            </div>
                        </div>
                        <div class="row2">
                            <div class="width40"><?php echo $la['extension_number']; ?></div>
                            <div class="width60"><input id="dialog_user_edit_extension_number" class="inputbox" type="text" maxlength="50" placeholder="<?php echo $la['extension_number']; ?>"></div>
                        </div>
                        <div class="row2">
                            <div class="width40">Email address</div>
                            <div class="width60">
                                <input id="dialog_user_email" class="inputbox" type="text" maxlength="50" placeholder="Email address">
                                <div id="emailError" class="wasl_form_box" style="display: none">
                                    <img src="/theme/images/marker-form.svg" border="0" class="wasl-img">
                                    <div>This field is required. Email address</div>
                                </div>
                            </div>
                        </div>
                        <div class="row2" id="dialog_user_edit_manager_nameBox">
                            <div class="width40"><?php echo $la['manager_name']; ?></div>
                            <div class="width60">
                                <input id="dialog_user_edit_manager_name" class="inputbox" type="text" maxlength="50" placeholder="<?php echo $la['manager_name']; ?>">
                                <div id="editManagerNameError" class="wasl_form_box" style="display: none">
                                    <img src="/theme/images/marker-form.svg" border="0" class="wasl-img">
                                    <div>This field is required.</div>
                                </div>
                            </div>
                        </div>
                        <div class="row2" id="dialog_user_edit_manager_phone_numberBox">
                            <div class="width40"><?php echo $la['manager_phone_number']; ?></div>
                            <div class="width60">
                                <input id="dialog_user_edit_manager_phone_number" class="inputbox" type="text" maxlength="50" placeholder="<?php echo $la['manager_phone_number']; ?>">
                                <div id="editManagerPhoneError" class="wasl_form_box" style="display: none">
                                    <img src="/theme/images/marker-form.svg" border="0" class="wasl-img">
                                    <div>This field is required. Manager's phone number</div>
                                </div>
                            </div>
                        </div>
                        <div class="row2" id="dialog_user_edit_manager_mobile_numberBox">
                            <div class="width40"><?php echo $la['manager_mobile_number']; ?></div>
                            <div class="width60">
                                <input id="dialog_user_edit_manager_mobile_number" class="inputbox" type="text" maxlength="50" placeholder="<?php echo $la['manager_mobile_number']; ?>">
                                <div id="editManagerMobileError" class="wasl_form_box" style="display: none">
                                    <img src="/theme/images/marker-form.svg" border="0" class="wasl-img">
                                    <div>This field is required. Manager's mobile number</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="dialog_user_edit_contact_info">
            <div class="block width100">
                <div class="container last">
                    <div class="title-block"><?php echo $la['CONTACT_INFO']; ?></div>
                    <div class="row2">
                        <div class="width40"><?php echo $la['NAME_SURNAME']; ?></div>
                        <div class="width60"><input class="inputbox" id="dialog_user_edit_account_contact_surname"></div>
                    </div>
                    <div class="row2">
                        <div class="width40"><?php echo $la['COMPANY']; ?></div>
                        <div class="width60"><input class="inputbox" id="dialog_user_edit_account_contact_company"></div>
                    </div>
                    <div class="row2">
                        <div class="width40"><?php echo $la['ADDRESS']; ?></div>
                        <div class="width60"><input class="inputbox" id="dialog_user_edit_account_contact_address"></div>
                    </div>
                    <div class="row2">
                        <div class="width40"><?php echo $la['POST_CODE']; ?></div>
                        <div class="width60"><input class="inputbox" id="dialog_user_edit_account_contact_post_code"></div>
                    </div>
                    <div class="row2">
                        <div class="width40"><?php echo $la['CITY']; ?></div>
                        <div class="width60"><input class="inputbox" id="dialog_user_edit_account_contact_city"></div>
                    </div>
                    <div class="row2">
                        <div class="width40"><?php echo $la['COUNTRY_STATE']; ?></div>
                        <div class="width60"><input class="inputbox" id="dialog_user_edit_account_contact_country"></div>
                    </div>
                    <div class="row2">
                        <div class="width40"><?php echo $la['PHONE_NUMBER_1']; ?></div>
                        <div class="width60"><input class="inputbox" id="dialog_user_edit_account_contact_phone1"></div>
                    </div>
                    <div class="row2">
                        <div class="width40"><?php echo $la['PHONE_NUMBER_2']; ?></div>
                        <div class="width60"><input class="inputbox" id="dialog_user_edit_account_contact_phone2"></div>
                    </div>
                    <div class="row2">
                        <div class="width40"><?php echo $la['EMAIL']; ?></div>
                        <div class="width60"><input class="inputbox" id="dialog_user_edit_account_contact_email"></div>
                    </div>
                    <div class="row2">
                        <div class="width40"><?php echo $la['COMMENT']; ?></div>
                        <div class="width60">
                            <textarea id="dialog_user_edit_account_comment" class="inputbox" style="height:109px;" maxlength="500" placeholder="<?php echo $la['COMMENT_ABOUT_USER']; ?>"></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="dialog_user_edit_subaccounts">
            <div id="dialog_user_edit_subaccount_list">
                <table id="dialog_user_edit_subaccount_list_grid"></table>
                <div id="dialog_user_edit_subaccount_list_grid_pager"></div>
            </div>
        </div>

        <div id="dialog_user_edit_objects">
            <div id="dialog_user_edit_object_list">
                <table id="dialog_user_edit_object_list_grid"></table>
                <div id="dialog_user_edit_object_list_grid_pager"></div>
            </div>
        </div>
        <? if ($_SESSION["billing"] == true) { ?>
            <div id="dialog_user_edit_billing_plans">
                <div id="dialog_user_edit_billing_plan_list">
                    <table id="dialog_user_edit_billing_plan_list_grid"></table>
                    <div id="dialog_user_edit_billing_plan_list_grid_pager"></div>
                </div>
            </div>
        <? } ?>
        <div id="dialog_user_edit_usage">
            <div id="dialog_user_edit_usage_list">
                <table id="dialog_user_edit_usage_list_grid"></table>
                <div id="dialog_user_edit_usage_list_grid_pager"></div>
            </div>
        </div>
    </div>
</div>

<div id="dialog_user_inquiry" title="<?php echo $la['Inquiry']; ?>">
    <div class="row">

        <div class="container">
            <div class="title-block"><?php echo $la['WASL_INFO']; ?></div>
            <div class="block width50">
                <div class="container">
                    <div class="row2">
                        <div class="width40"><?php echo $la['referenceKey']; ?></div>
                        <div class="width60"><input id="dialog_user_inquiry_referenceKey" class="inputbox" type="text" maxlength="50"></div>
                    </div>
                    <div class="row2">
                        <div class="width40"><?php echo $la['identityNumber']; ?></div>
                        <div class="width60"><input id="dialog_user_inquiry_identityNumber" class="inputbox" type="text" maxlength="50"></div>
                    </div>
                    <div class="row2">
                        <div class="width40"><?php echo $la['wasl_company_inquiry']; ?></div>
                        <div class="width60"><input id="dialog_user_inquiry__send_wasl_company" type="checkbox" class="checkbox" />
                        </div>
                    </div>



                </div>
            </div>
            <div class="block width50">
                <div class="container">
                    <div class="row2">
                        <div class="width40"><?php echo $la['commercial_record_number']; ?></div>
                        <div class="width60"><input id="dialog_user_inquiry_commercial_record_number" class="inputbox" type="text" maxlength="50"></div>
                    </div>
                    <div class="row2">
                        <div class="width40"><?php echo $la['wasl_indivisual_inquiry']; ?></div>
                        <div class="width60"><input id="dialog_user_inquiry__send_wasl_indivisual" type="checkbox" class="checkbox" />
                        </div>
                    </div>
                </div>
            </div>
            <div class="row2">
                <div class="width195">
                    <input class="button icon-save icon" type="button" onclick="userInquiry('inquiry');" value="<?php echo $la['Inquiry']; ?>" />

                </div>
                <div class="width805"><textarea id="dialog_user_inquiry_data" class="inputbox" style="height:100px;" maxlength="2000"></textarea></div>
            </div>

        </div>


    </div>
</div>

<div id="dialog_user_object_add" title="<?php echo $la['ADD_OBJECT'] ?>">
    <div class="row">
        <div class="row2">
            <div class="width100">
                <select id="dialog_user_object_add_objects" multiple="multiple" class="width100"></select>
            </div>
        </div>
    </div>
    <center>
        <input class="button icon-new icon" type="button" onclick="userObjectAdd('add');" value="<?php echo $la['ADD']; ?>" />&nbsp;
        <input class="button icon-close icon" type="button" onclick="userObjectAdd('cancel');" value="<?php echo $la['CANCEL']; ?>" />
    </center>
</div>

<div id="dialog_user_billing_plan_add" title="<?php echo $la['ADD_PLAN'] ?>">
    <div class="row">
        <div class="row2">
            <div class="width35"><?php echo $la['PLAN']; ?></div>
            <div class="width65">
                <select id="dialog_user_billing_plan_add_plan" class="select width100" onchange="userBillingPlanAdd('load');"></select>
            </div>
        </div>
        <div class="row2">
            <div class="width35"><?php echo $la['NAME']; ?></div>
            <div class="width65"><input id="dialog_user_billing_plan_add_name" class="inputbox" type="text" value="" maxlength="50"></div>
        </div>
        <div class="row2">
            <div class="width35"><?php echo $la['NUMBER_OF_OBJECTS']; ?></div>
            <div class="width30"><input id="dialog_user_billing_plan_add_objects" onkeypress="return isNumberKey(event);" class="inputbox" type="text" value="" maxlength="10"></div>
        </div>
        <div class="row2">
            <div class="width35"><?php echo $la['PERIOD']; ?></div>
            <div class="width30"><input id="dialog_user_billing_plan_add_period" onkeypress="return isNumberKey(event);" class="inputbox" type="text" value="" maxlength="10"></div>
            <div class="width5"></div>
            <div class="width30">
                <select id="dialog_user_billing_plan_add_period_type" class="select width100">
                    <option value="days"><?php echo $la['DAYS']; ?></option>
                    <option value="months"><?php echo $la['MONTHS']; ?></option>
                    <option value="years"><?php echo $la['YEARS']; ?></option>
                </select>
            </div>
        </div>
        <div class="row2">
            <div class="width35"><?php echo $la['PRICE']; ?></div>
            <div class="width30"><input id="dialog_user_billing_plan_add_price" onkeypress="return isNumberKey(event);" class="inputbox" type="text" value="" maxlength="10"></div>
        </div>
    </div>
    <center>
        <input class="button icon-new icon" type="button" onclick="userBillingPlanAdd('add');" value="<?php echo $la['ADD']; ?>" />&nbsp;
        <input class="button icon-close icon" type="button" onclick="userBillingPlanAdd('cancel');" value="<?php echo $la['CANCEL']; ?>" />
    </center>
</div>

<div id="dialog_user_billing_plan_edit" title="<?php echo $la['EDIT_PLAN'] ?>">
    <div class="row">
        <div class="row2">
            <div class="width35"><?php echo $la['NAME']; ?></div>
            <div class="width65"><input id="dialog_user_billing_plan_edit_name" class="inputbox" type="text" value="" maxlength="50"></div>
        </div>
        <div class="row2">
            <div class="width35"><?php echo $la['NUMBER_OF_OBJECTS']; ?></div>
            <div class="width30"><input id="dialog_user_billing_plan_edit_objects" onkeypress="return isNumberKey(event);" class="inputbox" type="text" value="" maxlength="10"></div>
        </div>
        <div class="row2">
            <div class="width35"><?php echo $la['PERIOD']; ?></div>
            <div class="width30"><input id="dialog_user_billing_plan_edit_period" onkeypress="return isNumberKey(event);" class="inputbox" type="text" value="" maxlength="10"></div>
            <div class="width5"></div>
            <div class="width30">
                <select id="dialog_user_billing_plan_edit_period_type" class="select width100">
                    <option value="days"><?php echo $la['DAYS']; ?></option>
                    <option value="months"><?php echo $la['MONTHS']; ?></option>
                    <option value="years"><?php echo $la['YEARS']; ?></option>
                </select>
            </div>
        </div>
        <div class="row2">
            <div class="width35"><?php echo $la['PRICE']; ?></div>
            <div class="width30"><input id="dialog_user_billing_plan_edit_price" onkeypress="return isNumberKey(event);" class="inputbox" type="text" value="" maxlength="10"></div>
        </div>
    </div>
    <center>
        <input class="button icon-save icon" type="button" onclick="userBillingPlanEdit('save');" value="<?php echo $la['SAVE']; ?>" />&nbsp;
        <input class="button icon-close icon" type="button" onclick="userBillingPlanEdit('cancel');" value="<?php echo $la['CANCEL']; ?>" />
    </center>
</div>
