<?php

$container_width = 'width25';

if (($_SESSION["privileges_maintenance"] == false) && ($_SESSION["privileges_tasks"] == false)) {
    $container_width = 'width50';
}

if (($_SESSION["privileges_maintenance"] == true) && ($_SESSION["privileges_tasks"] == false)) {
    $container_width = 'width33';
}

if (($_SESSION["privileges_maintenance"] == false) && ($_SESSION["privileges_tasks"] == true)) {
    $container_width = 'width33';
}

?>

<div id="dialog_dashboard" title="<?php echo $la['DASHBOARD']; ?>" style="overflow: scroll;">
    <div class="row">
        <div class="block">
            <div id="dialog-dashboard-filter" class="dialog-dashboard-filter">
                <div class="dashboard-filter-container">
                    <div class="dashboard-filter-cell">
                        <select id="dialog-dashboard-filter-model" name="dialog_dashboard_filter_model" data-filter-type="models" class="select width100" >
                            <option value="0">Model</option>
                        </select>
                    </div>
                    <div class="dashboard-filter-cell">
                        <select id="dialog-dashboard-filter-region" name="dialog_dashboard_filter_region" data-filter-type="regions" class="select width100" >
                            <option value="0">Region</option>
                        </select>
                    </div>
                    <div class="dashboard-filter-cell">
                        <select id="dialog-dashboard-filter-project" name="dialog_dashboard_filter_project" data-filter-type="projects" class="select width100" >
                            <option value="0">Project</option>
                        </select>
                    </div>
                    <div class="dashboard-filter-cell">
                        <select id="dialog-dashboard-filter-department" name="dialog_dashboard_filter_department" data-filter-type="departments" class="select width100" >
                            <option value="0">Department</option>
                        </select>
                    </div>
                    <div class="dashboard-filter-cell">
                        <select id="dialog-dashboard-filter-criteria" name="dialog_dashboard_filter_criteria" data-filter-type="criteria" class="select width100" >
                            <option value="0">Criteria</option>
                        </select>
                    </div>
                    <div class="dashboard-filter-cell" style="justify-content: center;display: flex;">
                        <button onclick="onDialogDashboardFilterChange();">Show</button>
                        <div id="loading_panel_dashboard" style="justify-content: center;align-content: center;display:none;">
                            <div class="row" style="margin-bottom: unset;">
                                <div class="loader" style="margin: unset;">
                                    <span></span><span></span><span></span><span></span><span></span><span></span><span></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="block <?php echo $container_width; ?>">
            <div class="container">
                <div id="dialog_dashboard_objects" class="dashboard-container">
                    <div class="table">
                        <div class="table-cell center-middle">
                            <div class="loader">
                                <span></span><span></span><span></span><span></span><span></span><span></span><span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="block <?php echo $container_width; ?>">
            <div class="container <?php if (($_SESSION["privileges_maintenance"] == false) && ($_SESSION["privileges_tasks"] == false)) {
                echo 'last';
            } ?>">
                <div id="dialog_dashboard_events" class="dashboard-container">
                    <div class="table">
                        <div class="table-cell center-middle">
                            <div class="loader">
                                <span></span><span></span><span></span><span></span><span></span><span></span><span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php if ($_SESSION["privileges_maintenance"] == true): ?>
            <div class="block <?php echo $container_width; ?>">
                <div class="container <?php if ($_SESSION["privileges_tasks"] == false) {
                    echo 'last';
                } ?>">
                    <div id="dialog_dashboard_maintenance" class="dashboard-container">
                        <div class="table">
                            <div class="table-cell center-middle">
                                <div class="loader">
                                    <span></span><span></span><span></span><span></span><span></span><span></span><span></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
        <?php if ($_SESSION["privileges_tasks"] == true): ?>
            <div class="block <?php echo $container_width; ?>">
                <div class="container last">
                    <div id="dialog_dashboard_tasks" class="dashboard-container">
                        <div class="table">
                            <div class="table-cell center-middle">
                                <div class="loader">
                                    <span></span><span></span><span></span><span></span><span></span><span></span><span></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <div class="row">
        <div class="block width25">
            <div class="container">
                <div id="dialog_dashboard_odometer" class="dashboard-container">
                    <div class="table">
                        <div class="table-cell center-middle">
                            <div class="loader">
                                <span></span><span></span><span></span><span></span><span></span><span></span><span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="block width25">
            <div class="container">
                <div id="dialog_dashboard_mileage" class="dashboard-container">
                    <div class="table">
                        <div class="table-cell center-middle">
                            <div class="loader">
                                <span></span><span></span><span></span><span></span><span></span><span></span><span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="block width25">
            <div class="container">
                <input class="dashboard_block_input" onchange="dashboardInitMileageLimit();"
                    id="dialog_dashboard_mileage_limit_input" title="<?php echo $la['UNIT_DISTANCE']; ?>"
                    placeholder="<?php echo $la['LIMIT']; ?>" value="150" type="number" style="display: none;" />

                <div class="row2 dashboard_block_input_filter">
                    <div class="width30"><?php echo $la['FILTER'];?></div>
                    <div class="width30">
                        <input class="dashboard_block_input2" onchange="dashboardInitMileageLimit();"
                               id="dialog_dashboard_mileage_limit_input_value" title="<?php echo $la['UNIT_DISTANCE']; ?>"
                               placeholder="<?php echo $la['LIMIT']; ?>" value="150" type="number" />
                    </div>
                    <div class="width40">
                        <select id="dialog_dashboard_mileage_limit_input_filter" class="select width100" onchange="dashboardInitMileageLimit();">
                            <option value="1"><?php echo $la['LAST_HOUR'];?></option>
                            <option value="2"><?php echo $la['TODAY'];?></option>
                            <option value="3" selected><?php echo $la['YESTERDAY'];?></option>
                            <option value="4"><?php echo $la['BEFORE_2_DAYS'];?></option>
                            <option value="5"><?php echo $la['BEFORE_3_DAYS'];?></option>
                            <option value="6"><?php echo $la['THIS_WEEK'];?></option>
                            <option value="7"><?php echo $la['LAST_WEEK'];?></option>
                            <option value="8"><?php echo $la['THIS_MONTH'];?></option>
                            <option value="9"><?php echo $la['LAST_MONTH'];?></option>
                        </select>
                    </div>
                </div>

                <div id="dialog_dashboard_mileage_limit" class="dashboard-container">
                    <div class="table">
                        <div class="table-cell center-middle">
                            <div id="loader_mileage_limit" class="loader block_input_loader">
                                <span></span><span></span><span></span><span></span><span></span><span></span><span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="block width25">
            <div class="container last">
                <input class="dashboard_block_input" onchange="dashboardInitInactiveTime();"
                    id="dialog_dashboard_inactive_time_input" title="<?php echo $la['UNIT_H']; ?>"
                    placeholder="<?php echo $la['LIMIT']; ?>" value="24" type="number" style="display: none;" />

                <div class="row2 dashboard_block_input_filter">
                    <div class="width60"><?php echo $la['FILTER'];?></div>
                    <div class="width40">
                        <select id="dialog_dashboard_inactive_time_input_filter" class="select width100" onchange="dashboardInitInactiveTime();">
                            <option value="1"><?php echo $la['LAST_HOUR'];?></option>
                            <option value="2"><?php echo $la['TODAY'];?></option>
                            <option value="3" selected><?php echo $la['YESTERDAY'];?></option>
                            <option value="4"><?php echo $la['BEFORE_2_DAYS'];?></option>
                            <option value="5"><?php echo $la['BEFORE_3_DAYS'];?></option>
                            <option value="6"><?php echo $la['THIS_WEEK'];?></option>
                            <option value="7"><?php echo $la['LAST_WEEK'];?></option>
                            <option value="8"><?php echo $la['THIS_MONTH'];?></option>
                            <option value="9"><?php echo $la['LAST_MONTH'];?></option>
                        </select>
                    </div>
                </div>

                <div id="dialog_dashboard_inactive_time" class="dashboard-container">
                    <div class="table">
                        <div class="table-cell center-middle">
                            <div id="loader_inactive_time" class="loader block_input_loader">
                                <span></span><span></span><span></span><span></span><span></span><span></span><span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
