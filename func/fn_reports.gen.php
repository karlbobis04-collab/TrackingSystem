<?php

set_time_limit(36000);
ini_set('memory_limit', '65536M');

// error_reporting(E_ALL);
// ini_set('display_errors', 1);
// ini_set('display_startup_errors', 1);

// check if reports are called by user or service
if (!isset($_POST['schedule'])) {
    session_start();
}

require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/fn_common.php';
require_once __DIR__ . '/fn_route.php';
require_once __DIR__ . '/../tools/gc_func.php';
if (version_compare(PHP_VERSION, '5.5.0', '>=')) {
    require_once __DIR__ . '/../tools/html2pdf.php';
} else {
    require_once __DIR__ . '/../tools/html2pdf080.php';
}
if (version_compare(PHP_VERSION, '5.5.0', '>=')) {
    require_once __DIR__ . '/../tools/email.php';
} else {
    require_once __DIR__ . '../tools/email52.php';
}

// @todo: temporary solution, required for code decomposition and migration to system or report generation
require_once __DIR__ . '/../src/Report/Type/ReportType.php';

require_once __DIR__ . '/../tools/ar-php-master/src/Arabic.php';

require_once __DIR__ . '/language/language_direction.php';
require_once __DIR__ . '/language/language_translation.php';

require_once __DIR__ . '/report/report_acc_graph.php';
require_once __DIR__ . '/report/report_altitude_graph.php';
require_once __DIR__ . '/report/report_current_position_offline.php';
require_once __DIR__ . '/report/report_current_position_offline_ssem.php';
require_once __DIR__ . '/report/report_current_position_online.php';
require_once __DIR__ . '/report/report_diagnostic_trouble_codes.php';
require_once __DIR__ . '/report/report_drives_and_stops.php';
require_once __DIR__ . '/report/report_drives_and_stops_sensors.php';
require_once __DIR__ . '/report/report_drives_and_stops_ssem.php';
require_once __DIR__ . '/report/report_drives_and_stops_summary.php';
require_once __DIR__ . '/report/report_drives_and_stops_with_logic_sensors.php';
require_once __DIR__ . '/report/report_events.php';
require_once __DIR__ . '/report/report_expenses.php';
require_once __DIR__ . '/report/report_fuel_fillings.php';
require_once __DIR__ . '/report/report_fuel_level_graph.php';
require_once __DIR__ . '/report/report_fuel_thefts.php';
require_once __DIR__ . '/report/report_general.php';
require_once __DIR__ . '/report/report_general_information_merged.php';
require_once __DIR__ . '/report/report_general_information_ssem_merged.php';
require_once __DIR__ . '/report/report_general_information_ssem_millage_merged.php';
require_once __DIR__ . '/report/report_image_gallery.php';
require_once __DIR__ . '/report/report_logic_sensors.php';
require_once __DIR__ . '/report/report_marker_in_out.php';
require_once __DIR__ . '/report/report_marker_in_out_with_gen_info.php';
require_once __DIR__ . '/report/report_mileage_daily.php';
require_once __DIR__ . '/report/report_object_information.php';
require_once __DIR__ . '/report/report_over_speed.php';
require_once __DIR__ . '/report/report_over_speed_count.php';
require_once __DIR__ . '/report/report_passengers.php';
require_once __DIR__ . '/report/report_rag_by_driver.php';
require_once __DIR__ . '/report/report_rag_by_object.php';
require_once __DIR__ . '/report/report_rfid_and_ibutton_logbook.php';
require_once __DIR__ . '/report/report_route_data_with_sensors.php';
require_once __DIR__ . '/report/report_routes.php';
require_once __DIR__ . '/report/report_routes_with_stops.php';
require_once __DIR__ . '/report/report_sensor_graph.php';
require_once __DIR__ . '/report/report_service.php';
require_once __DIR__ . '/report/report_speed_graph.php';
require_once __DIR__ . '/report/report_tasks.php';
require_once __DIR__ . '/report/report_temperature.php';
require_once __DIR__ . '/report/report_temperature_graph.php';
require_once __DIR__ . '/report/report_time_sheet.php';
require_once __DIR__ . '/report/report_trailer_hitches.php';
require_once __DIR__ . '/report/report_travel_sheet.php';
require_once __DIR__ . '/report/report_travel_sheet_day_night.php';
require_once __DIR__ . '/report/report_under_speed.php';
require_once __DIR__ . '/report/report_under_speed_count.php';
require_once __DIR__ . '/report/report_vehicles_online.php';
require_once __DIR__ . '/report/report_zone_in_out.php';
require_once __DIR__ . '/report/report_zone_in_out_with_general_information.php';

use Alrakeen\TrackingEngine\Report\Type\ReportType;
use ArPHP\I18N\Arabic;

// check if reports are called by user or service
if (isset($_POST['schedule'])) {
    $_SESSION = getUserData($_POST['user_id']);
    loadLanguage($_SESSION["language"], $_SESSION["units"]);
} else {
    checkUserSession();
    loadLanguage($_SESSION["language"], $_SESSION["units"]);
}

$get_command = isset($_GET['cmd']) ? trim($_GET['cmd']) : null;
$post_command = isset($_POST['cmd']) ? trim($_POST['cmd']) : null;

// @todo: obsolete and abandoned global variables, needs to be removed in the future
$markers_addr = [];
$markers_addr_loaded = false;
$zones_addr = [];
$zones_addr_loaded = false;

if ($post_command === 'report') {
    // check privileges
    if ($_SESSION["privileges"] == 'subuser') {
        $user_id = $_SESSION["manager_id"];
    } else {
        $user_id = $_SESSION["user_id"];
    }

    // generate or send report to e-mail
    if (isset($_POST['schedule'])) {
        //check user usage
        if (!checkUserUsage($user_id, 'email')) die;

        reportsSend();
    } else {
        $report = reportsGenerate();

        if ($report != false) {
            echo $report;
        }
    }

    die;
}

function reportsSend()
{
    global $_POST, $la, $user_id;

    $template = getDefaultTemplate('schedule_reports', $_SESSION["language"]);

    $subject = $la['REPORT'] . ' - ' . $_POST['name'];
    $message = $template['message'];

    $filename = strtolower($_POST['name']) . '_' . $_POST['dtf'] . '_' . $_POST['dtt'] . '.' . $_POST['format'];
    $report = reportsGenerate();

    if ($report != false) {
        $result = sendEmail($_POST['email'], $subject, $message, true, $filename, $report);

        if ($result) {
            //update user usage
            updateUserUsage($user_id, false, $result, false, false, false);
        }
    }

    die;
}

function reportsGenerate()
{
    global $_POST, $ms, $gsValues, $user_id, $la;

    $direction = get_language_direction();
    $arabic = new Arabic();

    $name = $_POST['name'];
    $type = $_POST['type'];
    $ignore_empty_reports = $_POST['ignore_empty_reports'];
    $format = $_POST['format'];
    $show_coordinates = $_POST['show_coordinates'];
    $show_addresses = $_POST['show_addresses'];
    $markers_addresses = $_POST['markers_addresses'];
    $zones_addresses = $_POST['zones_addresses'];
    $stop_duration = $_POST['stop_duration'];
    $speed_limit = $_POST['speed_limit'];
    $imei = $_POST['imei'];
    $marker_ids = $_POST['marker_ids'];
    $zone_ids = $_POST['zone_ids'];
    $sensor_names = $_POST['sensor_names'];
    $data_items = $_POST['data_items'];
    $other = $_POST['other'];
    $dtf = $_POST['dtf'];
    $dtt = $_POST['dtt'];
    $regular_time = isset($_POST['regular_time']) && $_POST['regular_time'] !== '' ? (float)$_POST['regular_time'] : null;

    // check if object is not removed from system and also if it is active
    $imeis = [];
    $imeis_ = explode(",", $imei);
    for ($i = 0; $i < count($imeis_); ++$i) {
        $imei = $imeis_[$i];

        if (checkObjectActive($imei)) {
            if ($_SESSION["privileges"] == 'subuser') {
                if (checkSubuserToObjectPrivileges($_SESSION["privileges_imei"], $imei)) {
                    $imeis[] = $imei;
                }
            } else {
                if (checkUserToObjectPrivileges($user_id, $imei)) {
                    $imeis[] = $imei;
                }
            }
        }
    }

    if (count($imeis) == 0) {
        return false;
    }

    $data_items = explode(',', $data_items);

    // other
    if ($type === ReportType::TYPE_TRAVEL_DAY_NIGHT_SHEET) {
        $default = ['dn_starts_hour' => '22',
            'dn_starts_minute' => '00',
            'dn_ends_hour' => '06',
            'dn_ends_minute' => '00'];

        if (($other == '') || (json_decode(stripslashes($other), true) == null)) {
            $other = $default;
        } else {
            $other = json_decode(stripslashes($other), true);

            if (!isset($other["dn_starts_hour"])) {
                $other["dn_starts_hour"] = $default["dn_starts_hour"];
            }
            if (!isset($other["dn_starts_minute"])) {
                $other["dn_starts_minute"] = $default["dn_starts_minute"];
            }
            if (!isset($other["dn_ends_hour"])) {
                $other["dn_ends_hour"] = $default["dn_ends_hour"];
            }
            if (!isset($other["dn_ends_minute"])) {
                $other["dn_ends_minute"] = $default["dn_ends_minute"];
            }
        }
    } else if (($type === ReportType::TYPE_RAG_BY_OBJECT) || ($type === ReportType::TYPE_RAG_BY_DRIVER)) {
        $default = ['low_score' => 0, 'high_score' => 5];

        if (($other == '') || (json_decode(stripslashes($other), true) == null)) {
            $other = $default;
        } else {
            $other = json_decode(stripslashes($other), true);

            if (!isset($other["low_score"])) {
                $other["low_score"] = $default["low_score"];
            }
            if (!isset($other["high_score"])) {
                $other["high_score"] = $default["high_score"];
            }
        }
    } else {
        $other = '';
    }

    $report_html = reportsAddHeaderStart($format);
    $report_html .= reportsAddStyle($type, $format);
    $report_html .= reportsAddJS($type, $format);
    $report_html .= reportsAddHeaderEnd();

    if ($format == 'html') {
        // $report_html .= '<img class="logo" src="'.$gsValues['URL_ROOT'].'/img/'.$gsValues['LOGO'].'" /><hr/>';
        $report_html .= '<img class="logo" src="' . $gsValues['URL_ROOT'] . '/img/logo-report.png" /><hr/>';
    } else if ($format == 'pdf') {
        // $image_source = $gsValues['PATH_ROOT'].'/img/'.$gsValues['LOGO'];
        $image_source = $gsValues['PATH_ROOT'] . '/img/logo-report.png';
        $image = fopen($image_source, 'r');
        $image_string = fread($image, filesize($image_source));

        $img_base64 = base64_encode($image_string);

        $report_html .= '<img class="logo" src="data:image/jpg;base64,' . $img_base64 . '" /></br><hr/>';
    }

    if ($type === ReportType::TYPE_DRIVE_STOP_SUMMARY) {
        $direction = get_language_direction();

        $result2 = '';

        $report_summary = reportsGenerateLoop($type, $imeis, $dtf, $dtt, $ignore_empty_reports, $speed_limit, $stop_duration, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $marker_ids, $zone_ids, $sensor_names, $data_items, $other, $regular_time, $format);
        if ($report_summary == false) {
            if ($ignore_empty_reports == 'false') {
                $result2 .= '<h3 dir="' . $direction . '">' . get_language_translation($la['DRIVES_AND_STOPS_SUMMARY'], $format) . '</h3>';
                $result2 .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result2 .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                $result2 .= '<br/><hr/>';
            }
        } else {
            $result2 .= '<h3 dir="' . $direction . '">' . get_language_translation($la['DRIVES_AND_STOPS_SUMMARY'], $format) . '</h3>';
            $result2 .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);

            $result2 .= '<table dir="' . $direction . '" style="width: 100%; text-align: center; border-collapse: collapse;">';
            $result2 .= '<thead dir="' . $direction . '">';
            $result2 .= '<tr dir="' . $direction . '" style="background-color: #fafafa;">';
            $result2 .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['OBJECT'], $format) . '</th>';
            $result2 .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['DATE'], $format) . '</th>';
            $result2 .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation('Date\Time Start', $format) . '</th>';
            $result2 .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation('Date\Time End', $format) . '</th>';
            $result2 .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['MOVE_DURATION'], $format) . '</th>';
            $result2 .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['STOP_DURATION'], $format) . '</th>';
            $result2 .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['ROUTE_LENGTH'], $format) . '</th>';
            $result2 .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['TOP_SPEED'], $format) . '</th>';
            $result2 .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['AVG_SPEED'], $format) . '</th>';
            $result2 .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['ENGINE_WORK'], $format) . '</th>';
            $result2 .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation($la['ENGINE_IDLE'], $format) . '</th>';
            $result2 .= '<th dir="' . $direction . '" style="padding: 5px 5px;">' . get_language_translation('Stoped with contact off', $format) . '</th>';
            $result2 .= '</tr>';
            $result2 .= '</thead>';

            $result2 .= $report_summary;

            $result2 .= '</tbody>';
            $result2 .= '</table>';

            $result2 .= '<br/><hr/>';
            $report_html .= $result2;
        }
    } else {
        $report_html .= reportsGenerateLoop($type, $imeis, $dtf, $dtt, $ignore_empty_reports, $speed_limit, $stop_duration, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $marker_ids, $zone_ids, $sensor_names, $data_items, $other, $regular_time, $format);
    }

    $report_html .= '</body></html>';

    $report = $report_html;

    if ($format == 'pdf') {
        $report = html2pdf($report, get_language_direction());
    }

    if (!isset($_POST['schedule'])) {
        if ($format != 'html') {
            $report = base64_encode($report);
        }
    }

    // store generated report
    if ($marker_ids != '') {
        $markers = count(explode(",", $marker_ids));
    } else {
        $markers = 0;
    }

    if ($zone_ids != '') {
        $zones = count(explode(",", $zone_ids));
    } else {
        $zones = 0;
    }

    if ($sensor_names != '') {
        $sensors = count(explode(",", $sensor_names));
    } else {
        $sensors = 0;
    }

    if (isset($_POST['schedule'])) {
        $schedule = 'true';
    } else {
        $schedule = 'false';
    }
    $filename = strtolower($name) . '_' . $dtf . '_' . $dtt;

    $report_file = $user_id . '_' . md5($type . $dtf . $dtt . gmdate("Y-m-d H:i:s") . rand());
    $file_path = $gsValues['PATH_ROOT'] . 'data/user/reports/' . $report_file;

    $report_html = base64_encode($report_html);

    $fp = fopen($file_path, 'wb');
    fwrite($fp, $report_html);
    fclose($fp);

    if (is_file($file_path)) {
        $q = "INSERT INTO `gs_user_reports_generated`(	`user_id`,
															`dt_report`,
															`name`,
															`type`,
															`format`,
															`objects`,
															`markers`,
															`zones`,
															`sensors`,
															`schedule`,
															`filename`,
															`report_file`)
															VALUES
															('" . $user_id . "',
															'" . gmdate("Y-m-d H:i:s") . "',
															'" . $name . "',
															'" . $type . "',
															'" . $format . "',
															'" . count($imeis) . "',
															'" . $markers . "',
															'" . $zones . "',
															'" . $sensors . "',
															'" . $schedule . "',
															'" . $filename . "',
															'" . $report_file . "')";
        $r = @mysqli_query($ms, $q);

        // in case MySQL connection is closed due to long report generation - open it again
        if (!$r) {
            $ms = mysqli_connect($gsValues['DB_HOSTNAME'], $gsValues['DB_USERNAME'], $gsValues['DB_PASSWORD'], $gsValues['DB_NAME'], $gsValues['DB_PORT']);

            if ($ms) {
                $r = mysqli_query($ms, $q);
            }
        }
    }

    return $report;
}

function reportsGenerateLoop($type, $imeis, $dtf, $dtt, $ignore_empty_reports, $speed_limit, $stop_duration, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $marker_ids, $zone_ids, $sensor_names, $data_items, $other, $regular_time, $format)
{
    global $la;

    $direction = get_language_direction();

    $result = '';

    for ($i = 0; $i < count($imeis); ++$i) {
        $imei = $imeis[$i];

        if ($type === ReportType::TYPE_GENERAL) {
            $report = report_general_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $speed_limit, $stop_duration, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['GENERAL_INFO'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['GENERAL_INFO'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_TIME_SHEET) {
            $report = report_time_sheet_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $speed_limit, $stop_duration, $data_items, $regular_time, $format);
            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['REPORT_TIME_SHEET_TITLE'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['REPORT_TIME_SHEET_TITLE'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_ROUTE_DATA_WITH_SENSOR) //ROUTE DATA WITH SENSORS
        {
            $sensors = getSensors($imei);
            $sensors_ = [];

            $sensor_names_ = explode(",", $sensor_names);
            for ($j = 0; $j < count($sensor_names_); ++$j) {
                if (!empty($sensors) && is_array($sensors)) {
                    for ($k = 0; $k < count($sensors); ++$k) {
                        if ($sensor_names_[$j] == $sensors[$k]['name']) {
                            $sensors_[] = $sensors[$k];
                        }
                    }
                }
            }

            $report = report_route_data_with_sensors_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $sensors_, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $format);
            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['ROUTE_DATA_WITH_SENSORS'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['ROUTE_DATA_WITH_SENSORS'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_DRIVE_STOP) {
            $report = report_drives_and_stops_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $stop_duration, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['DRIVES_AND_STOPS'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['DRIVES_AND_STOPS'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_DRIVE_STOP_SUMMARY)
        {
            $report = report_drives_and_stops_summary_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $stop_duration, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, false, $format);
            if ($report) {
                $result .= $report;
            }

            /**
             * if ($report == false)
             * {
             * if ($ignore_empty_reports == 'false')
             * {
             * $result .= '<h3 dir="' . $direction . '">'.get_language_translation($la['DRIVES_AND_STOPS_SUMMARY'], $format).'</h3>';
             * $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
             * $result .= '<table><tr><td dir="' . $direction . '">'.get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format).'</td></tr></table>';
             * $result .= '<br/><hr/>';
             * }
             * }
             * else
             * {
             * $result .= '<h3 dir="' . $direction . '">'.get_language_translation($la['DRIVES_AND_STOPS_SUMMARY'], $format).'</h3>';
             * $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
             * $result .= $report;
             * $result .= '<br/><hr/>';
             * }
             */
        } else if ($type === ReportType::TYPE_DRIVE_STOP_SSEM) //DRIVES_AND_STOPS
        {
            $report = report_drives_and_stops_ssem_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $stop_duration, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['DRIVES_AND_STOPS'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['DRIVES_AND_STOPS'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_DRIVE_STOP_WITH_SENSOR) //DRIVES_AND_STOPS_WITH_SENSORS
        {
            $sensors = getSensors($imei);
            $sensors_ = [];

            $sensor_names_ = explode(",", $sensor_names);
            for ($j = 0; $j < count($sensor_names_); ++$j) {
                if (!empty($sensors) && is_array($sensors)) {
                    for ($k = 0; $k < count($sensors); ++$k) {
                        if ($sensor_names_[$j] == $sensors[$k]['name']) {
                            $sensors_[] = $sensors[$k];
                        }
                    }
                }
            }

            $report = report_drives_and_stops_sensors_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $sensors_, $stop_duration, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['DRIVES_AND_STOPS_WITH_SENSORS'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['DRIVES_AND_STOPS_WITH_SENSORS'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_DRIVE_STOP_WITH_LOGIC_SENSOR) //DRIVES_AND_STOPS_WITH_LOGIC_SENSORS
        {
            $sensors = getSensors($imei);
            $sensors_ = [];

            $sensor_names_ = explode(",", $sensor_names);
            for ($j = 0; $j < count($sensor_names_); ++$j) {
                if (!empty($sensors) && is_array($sensors)) {
                    for ($k = 0; $k < count($sensors); ++$k) {
                        if ($sensors[$k]['result_type'] == 'logic') {
                            if ($sensor_names_[$j] == $sensors[$k]['name']) {
                                $sensors_[] = $sensors[$k];
                            }
                        }
                    }
                }
            }

            $report = report_drives_and_stops_with_logic_sensors_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $sensors_, $stop_duration, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['DRIVES_AND_STOPS_WITH_LOGIC_SENSORS'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['DRIVES_AND_STOPS_WITH_LOGIC_SENSORS'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_TRAVEL_SHEET) //TRAVEL_SHEET
        {
            $report = report_travel_sheet_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $stop_duration, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['TRAVEL_SHEET'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['TRAVEL_SHEET'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_TRAVEL_DAY_NIGHT_SHEET)
        {
            $report = report_travel_sheet_day_night_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $stop_duration, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $other, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['TRAVEL_SHEET_DAY_NIGHT'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['TRAVEL_SHEET_DAY_NIGHT'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_MILEAGE_DAILY)
        {
            $report = report_mileage_daily_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['MILEAGE_DAILY'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['MILEAGE_DAILY'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_OVER_SPEED)
        {
            $report = report_over_speed_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $speed_limit, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['OVERSPEEDS'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td>' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['OVERSPEEDS'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_UNDER_SPEED)
        {
            $report = report_under_speed_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $speed_limit, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['UNDERSPEEDS'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['UNDERSPEEDS'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_MARKER_IN_OUT)
        {
            $report = report_marker_in_out_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $marker_ids, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['MARKER_IN_OUT'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['MARKER_IN_OUT'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_MARKER_IN_OUT_WITH_GENERAL_INFORMATION) {
            $report = report_marker_in_out_with_gen_info_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $speed_limit, $stop_duration, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $marker_ids, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['MARKER_IN_OUT_WITH_GEN_INFORMATION'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['MARKER_IN_OUT_WITH_GEN_INFORMATION'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_ZONE_IN_OUT) {
            $report = report_zone_in_out_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $zone_ids, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['ZONE_IN_OUT'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['ZONE_IN_OUT'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_ZONE_IN_OUT_WITH_GENERAL_INFORMATION) {
            $report = report_zone_in_out_with_general_information_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $speed_limit, $stop_duration, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $zone_ids, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['ZONE_IN_OUT_WITH_GEN_INFORMATION'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['ZONE_IN_OUT_WITH_GEN_INFORMATION'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_EVENT) {
            $report = report_events_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['EVENTS'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['EVENTS'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_SERVICE)
        {
            $report = report_service_generate($imei, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['SERVICE'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['SERVICE'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_FUEL_FILLING)
        {
            $report = report_fuel_fillings_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['FUEL_FILLINGS'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['FUEL_FILLINGS'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_FUEL_THEFT)
        {
            $report = report_fuel_thefts_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['FUEL_THEFTS'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['FUEL_THEFTS'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_LOGIC_SENSOR)
        {
            $sensors = getSensors($imei);
            $sensors_ = [];

            $sensor_names_ = explode(",", $sensor_names);
            for ($j = 0; $j < count($sensor_names_); ++$j) {
                if (!empty($sensors) && is_array($sensors)) {
                    for ($k = 0; $k < count($sensors); ++$k) {
                        if ($sensors[$k]['result_type'] == 'logic') {
                            if ($sensor_names_[$j] == $sensors[$k]['name']) {
                                $sensors_[] = $sensors[$k];
                            }
                        }
                    }
                }
            }

            $report = report_logic_sensors_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $sensors_, $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['LOGIC_SENSORS'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['LOGIC_SENSORS'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_SPEED_GRAPH)
        {
            $sensors = [['name' => '', 'type' => 'speed', 'units' => get_language_translation($la['UNIT_SPEED'], $format), 'result_type' => '']];

            $report = report_speed_graph_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $sensors, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['SPEED_GRAPH'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['SPEED_GRAPH'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_ALTITUDE_GRAPH)
        {
            $sensors = [['name' => '', 'type' => 'altitude', 'units' => get_language_translation($la['UNIT_HEIGHT'], $format), 'result_type' => '']];

            $report = report_altitude_graph_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $sensors, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['ALTITUDE_GRAPH'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['ALTITUDE_GRAPH'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_ACC_GRAPH)
        {
            $sensors = getSensorFromType($imei, 'acc');

            $report = report_acc_graph_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $sensors, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['IGNITION_GRAPH'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['IGNITION_GRAPH'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_FUEL_LEVEL_GRAPH)
        {
            $fuel_sensors = getSensorFromType($imei, 'fuel');
            $fuelsumup_sensor = getSensorFromType($imei, 'fuelsumup');

            if ($fuelsumup_sensor == false) {
                $sensors = $fuel_sensors;
            } else {
                $sensors = array_merge($fuel_sensors, $fuelsumup_sensor);
            }

            $report = report_fuel_level_graph_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $sensors, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['FUEL_LEVEL_GRAPH'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['FUEL_LEVEL_GRAPH'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_TEMPERATURE_GRAPH)
        {
            $sensors = getSensorFromType($imei, 'temp');

            $report = report_temperature_graph_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $sensors, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['TEMPERATURE_GRAPH'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['TEMPERATURE_GRAPH'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } else if ($type === ReportType::TYPE_SENSOR_GRAPH) {
            $sensors = getSensors($imei);
            $sensors_ = [];

            $sensor_names_ = explode(",", $sensor_names);
            for ($j = 0; $j < count($sensor_names_); ++$j) {
                if (!empty($sensors) && is_array($sensors)) {
                    for ($k = 0; $k < count($sensors); ++$k) {
                        if ($sensor_names_[$j] == $sensors[$k]['name']) {
                            $sensors_[] = $sensors[$k];
                        }
                    }
                }
            }

            $report = report_sensor_graph_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $sensors_, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['SENSOR_GRAPH'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['SENSOR_GRAPH'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        } elseif ($type === ReportType::TYPE_ROUTE) {
            $report = report_routes_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $speed_limit, $stop_duration, $data_items, false, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    if ($i == 0) {
                        $result .= '<div style="height: 815px">';
                    } else {
                        $result .= '<div style="height: 900px">';
                    }
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['ROUTES'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                    $result .= '</div>';
                }
            } else {
                if ($i == 0) {
                    $result .= '<div style="height: 815px">';
                } else {
                    $result .= '<div style="height: 900px">';
                }
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['ROUTES'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
                $result .= '</div>';
            }
        } elseif ($type === ReportType::TYPE_ROUTE_WITH_STOP) {
            $report = report_routes_with_stops_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $speed_limit, $stop_duration, $data_items, true, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    if ($i == 0) {
                        $result .= '<div style="height: 815px">';
                    } else {
                        $result .= '<div style="height: 900px">';
                    }
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['ROUTES'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                    $result .= '</div>';
                }
            } else {
                if ($i == 0) {
                    $result .= '<div style="height: 815px">';
                } else {
                    $result .= '<div style="height: 900px">';
                }
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['ROUTES'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
                $result .= '</div>';
            }
        } elseif ($type === ReportType::TYPE_IMAGE_GALLERY) {
            $report = report_image_gallery_generate($imei, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $format);

            if ($report == false) {
                if ($ignore_empty_reports == 'false') {
                    $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['IMAGE_GALLERY'], $format) . '</h3>';
                    $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                    $result .= '<table dir="' . $direction . '"><tr><td dir="' . $direction . '">' . get_language_translation($la['NOTHING_HAS_BEEN_FOUND_ON_YOUR_REQUEST'], $format) . '</td></tr></table>';
                    $result .= '<br/><hr/>';
                }
            } else {
                $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['IMAGE_GALLERY'], $format) . '</h3>';
                $result .= reportsAddReportHeader($imei, $dtf, $dtt, $type, $format);
                $result .= $report;
                $result .= '<br/><hr/>';
            }
        }
    }

    if ($type === ReportType::TYPE_VEHICLE_ONLINE) {
        $result .= '<h3 dir="' . $direction . '">Vehicles online status report</h3>';
        $result .= reportsAddReportHeader('', $dtf, $dtt, null, $format);

        $result .= report_vehicles_online_generate($imeis, $dtf, $dtt, $format);

    } elseif ($type === ReportType::TYPE_GENERAL_INFORMATION_MERGED) {
        $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['GENERAL_INFO_MERGED'], $format) . '</h3>';
        $result .= reportsAddReportHeader('', $dtf, $dtt, null, $format);

        $result .= report_general_information_merged_generate($imeis, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $speed_limit, $stop_duration, $data_items, $format);

        $result .= '<br/><hr/>';
    } elseif ($type === ReportType::TYPE_GENERAL_INFORMATION_SSEM_MERGED) {

        $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['SSEM_GENERAL_REPORT'], $format) . '</h3>';

        // $result .= reportsAddReportHeader('', $dtf, $dtt, null, $format);
        $result .= report_general_information_ssem_merged_generate($imeis, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $speed_limit, $stop_duration, $data_items, $format);

        $result .= '<br/><hr/>';
    } elseif ($type === ReportType::TYPE_GENERAL_INFORMATION_SSEM_MILLAGE_MERGED) {
        $result .= '<h3 dir="' . $direction . '">SSEM millage report</h3>';

        // $result .= reportsAddReportHeader('', $dtf, $dtt, null, $format);
        $result .= report_general_information_ssem_millage_merged_generate($imeis, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $speed_limit, $stop_duration, $data_items, $format);

        $result .= '<br/><hr/>';
    } elseif ($type === ReportType::TYPE_OBJECT_INFORMATION) {
        $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['OBJECT_INFO'], $format) . '</h3>';
        $result .= reportsAddReportHeader('', $dtf, $dtt, null, $format);

        $result .= report_object_information_generate($imeis, $data_items, $format);

        $result .= '<br/><hr/>';
    } else if ($type === ReportType::TYPE_CURRENT_POSITION_ONLINE) {
        $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['CURRENT_POSITION'], $format) . '</h3>';
        $result .= reportsAddReportHeader('', $dtf, $dtt, null, $format);

        $result .= report_current_position_online_generate($imeis, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, false, $format);

        $result .= '<br/><hr/>';
    } else if ($type === ReportType::TYPE_CURRENT_POSITION_OFFLINE) {
        $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['CURRENT_POSITION_OFFLINE'], $format) . '</h3>';
        $result .= reportsAddReportHeader('', $dtf, $dtt, null, $format);

        $result .= report_current_position_offline_generate($imeis, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, 'offline', $format);

        $result .= '<br/><hr/>';
    } else if ($type === ReportType::TYPE_CURRENT_POSITION_OFFLINE_SSEM) {
        $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['CURRENT_POSITION_OFFLINE'], $format) . '</h3>';
        $result .= reportsAddReportHeader('', $dtf, $dtt, null, $format);

        $result .= report_current_position_offline_ssem_generate($imeis, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, 'offline', $format);

        $result .= '<br/><hr/>';
    } else if ($type === ReportType::TYPE_OVER_SPEED_COUNT) {
        $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['OVERSPEED_COUNT_MERGED'], $format) . '</h3>';
        $result .= reportsAddReportHeader('', $dtf, $dtt, null, $format);

        $result .= report_over_speed_count_generate($imeis, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $speed_limit, $data_items, $format);

        $result .= '<br/><hr/>';
    } else if ($type === ReportType::TYPE_UNDER_SPEED_COUNT) {
        $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['UNDERSPEED_COUNT_MERGED'], $format) . '</h3>';
        $result .= reportsAddReportHeader('', $dtf, $dtt, null, $format);

        $result .= report_under_speed_count_generate($imeis, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $speed_limit, $data_items, $format);

        $result .= '<br/><hr/>';
    } elseif ($type === ReportType::TYPE_RAG_BY_OBJECT) {
        $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['DRIVER_BEHAVIOR_RAG'], $format) . '</h3>';
        $result .= reportsAddReportHeader('', $dtf, $dtt, null, $format);

        $result .= report_rag_by_object_generate($imeis, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $speed_limit, $data_items, $other, $format);

        $result .= '<br/><hr/>';
    } elseif ($type === ReportType::TYPE_RAG_BY_DRIVER) {
        $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['DRIVER_BEHAVIOR_RAG'], $format) . '</h3>';
        $result .= reportsAddReportHeader('', $dtf, $dtt, null, $format);

        $result .= report_rag_by_driver_generate($imeis, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $speed_limit, $data_items, $other, $format);

        $result .= '<br/><hr/>';
    } elseif ($type === ReportType::TYPE_TASK) {
        $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['TASKS'], $format) . '</h3>';
        $result .= reportsAddReportHeader('', $dtf, $dtt, null, $format);

        $result .= report_tasks_generate($imeis, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $format);

        $result .= '<br/><hr/>';
    } elseif ($type === ReportType::TYPE_RFID_IBUTTON_LOGBOOK) {
        $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['RFID_AND_IBUTTON_LOGBOOK'], $format) . '</h3>';
        $result .= reportsAddReportHeader('', $dtf, $dtt, null, $format);

        $result .= report_rfid_and_ibutton_logbook_generate($imeis, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $format);

        $result .= '<br/><hr/>';
    } elseif ($type === ReportType::TYPE_DIAGNOSTIC_TROUBLE_CODE) {
        $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['DIAGNOSTIC_TROUBLE_CODES'], $format) . '</h3>';
        $result .= reportsAddReportHeader('', $dtf, $dtt, null, $format);

        $result .= report_diagnostic_trouble_codes_generate($imeis, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $show_coordinates, $show_addresses, $markers_addresses, $zones_addresses, $data_items, $format);

        $result .= '<br/><hr/>';
    } elseif ($type === ReportType::TYPE_EXPENSE) {
        $result .= '<h3 dir="' . $direction . '">' . get_language_translation($la['EXPENSES'], $format) . '</h3>';
        $result .= reportsAddReportHeader('', $dtf, $dtt, null, $format);

        $result .= report_expenses_generate($imeis, convUserUTCTimezone($dtf), convUserUTCTimezone($dtt), $data_items, $format);

        $result .= '<br/><hr/>';
    }

    return $result;
}

function reportsAddReportHeader($imei, $dtf = false, $dtt = false, ?string $type = null, ?string $format = null)
{
    global $la, $user_id;

    $direction = get_language_direction();

    $result = '';
    if (!in_array($type, ['drives_stops_summary'], true)) {
        $result = '<table dir="' . $direction . '">';
        if ($imei != "") {
            $result .= '<tr dir="' . $direction . '"><td dir="' . $direction . '"><strong>' . get_language_translation($la['OBJECT'], $format) . ':</strong></td><td dir="' . $direction . '">' . getObjectName($imei) . '</td></tr>';
        }
        if (($dtf != false) && ($dtt != false)) {
            $result .= '<tr dir="' . $direction . '"><td dir="' . $direction . '"><strong>' . get_language_translation($la['PERIOD'], $format) . ':</strong></td><td dir="' . $direction . '">' . $dtf . ' - ' . $dtt . '</td></tr>';
        }
        $result .= '</table>';
        $result .= '<br />';
    }

    return $result;
}

function reportsAddHeaderStart($format)
{
    global $ms, $gsValues;

    $direction = get_language_direction();

    $result = '';

    if (($format == 'html') || ($format == 'pdf')) {
        $result = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
						<html dir="' . $direction . '">
						<head>
						<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
						<title>' . $gsValues['NAME'] . ' ' . $gsValues['VERSION'] . '</title>';

        if (file_exists('../favicon.png')) {
            $result .= '<link rel="shortcut icon" href="' . $gsValues['URL_ROOT'] . '/favicon.png" type="image/x-icon">';
        } else {
            $result .= '<link rel="shortcut icon" href="' . $gsValues['URL_ROOT'] . '/favicon.ico" type="image/x-icon">';
        }

    } else if ($format == 'xls') {
        $result = '<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
						<html xmlns="http://www.w3.org/1999/xhtml">
						<head>
						<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
						<meta http-equiv="X-UA-Compatible" content="IE=EmulateIE7">
						<title></title>';
    }

    return $result;
}

function reportsAddHeaderEnd()
{
    $result = '</head><body>';

    return $result;
}

function reportsAddStyle($type, $format)
{
    global $gsValues;

    $direction = get_language_direction();

    $result = "<style type='text/css'>";

    if ($format == 'html') {
        $result .= "@import url(https://fonts.googleapis.com/css?family=Open+Sans:400,600,300,700&subset=latin,greek,greek-ext,cyrillic,cyrillic-ext,latin-ext,vietnamese);
				
				html, body {
					text-align: left; 
					margin: 10px;
					padding: 0px;
					font-size: 11px;
					font-family: 'open sans';
					color: #444444;
				}";
    } else if ($format == 'pdf') {
        if ($_SESSION["language"] == 'thai') {
            $result .= "html, body {
							text-align: left; 
							margin: 10px;
							padding: 0px;
							font-size: 11px;
							font-family: 'Garuda';
							color: #444444;
						}";
        } else {
            if ($direction == 'ltr') {
                $result .= "@import url(https://fonts.googleapis.com/css?family=Open+Sans:400,600,300,700&subset=latin,greek,greek-ext,cyrillic,cyrillic-ext,latin-ext,vietnamese);";
                $result .= "html, body {
					margin: 10px;
					padding: 0px;
					font-size: 11px;
					font-family: 'DejaVu Sans';
					color: #444444;
					direction: ltr !important;
					text-align: left !important;
				}";
            }
            if ($direction == 'rtl') {
                $result .= "@import url('https://fonts.googleapis.com/css2?family=Amiri:ital,wght@0,400;0,700;1,400;1,700&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap');";
                $result .= "@font-face {
                    font-family: 'Amiri';
                    src: url('https://iot.alrakeen.sa/fonts/Amiri-Regular.ttf') format('truetype');
                }";
                $result .= "html, body {
					margin: 10px;
					padding: 0px;
					font-size: 11px;
					font-family: 'DejaVu Sans';
					direction: rtl !important;
					text-align: right !important;
					color: #444444;
				}";
                $result .= "html *{direction: rtl !important; text-align: right !important;}";
                $result .= "body *{direction: rtl !important; text-align: right !important;}";
            }
        }
    } else if ($format == 'xls') {
        $result .= "html, body {
					text-align: left; 
					margin: 10px;
					padding: 0px;
					font-size: 11px;
					color: #444444;
				}";
    }

    if ($format === 'pdf') {
        $result .= ".logo { border:0px; width: 7.5%; height: 7.5%; }";
    } else {
        $result .= ".logo { border:0px; transform: scale(1.00); transform-origin: top left; }";
    }

    if ($direction == 'ltr') {
        $result .= "#html_generated_report { direction: ltr !important; text-align: left; }";
    } else {
        $result .= "#html_generated_report { direction: rtl !important; text-align: right; }";
    }

    $result .= "
		
				h3 { 
					font-size: 13px;
					font-weight: 600;
				}
				
				hr {
					border-color: #eeeeee;
					border-style: solid none none;
					border-width: 1px 0 0;
					height: 1px;
					margin-left: 1px;
					margin-right: 1px;
				}
				
				a,
				a:hover { text-decoration: none; color: #2b82d4; }
				b, strong{ font-weight: 600; }
				
				.graph-controls
				{
					margin-bottom: 10px;
					display: table;
					width: 100%;
				}
				.graph-controls div
				{
					display: inline-block;
					vertical-align: middle;
					font-size: 11px;
				}
				.graph-controls-left
				{
					float: left;
					margin-top: 5px;
				}
				.graph-controls-right
				{
					float: right;
				}
				.graph-label
				{
					line-height: 24px;
					margin-right: 5px;
				}
				.panel-button img {
					display: block;
					padding: 6px;
					background: #f5f5f5;
				}				
				.panel-button img:hover {
					background: #ffffff;
				}
				
				caption,
				th,
				td { vertical-align: middle; }
				
				table.report {
					border: 1px solid #eeeeee;
					border-collapse: collapse;
				}
				
				table.report th {
					font-weight: 600;
					padding: 2px;
					border: 1px solid #eeeeee;
					background-color: #eeeeee;
				}
				
				table.report td {
					padding: 2px;
					border: 1px solid #eeeeee;
				}
				
				table.report td.night {
					background-color: #f5f5f5;
				}
				
				table.report tr.night {
					background-color: #f5f5f5;
				}
				
				table.report tr:hover { background-color: #f8f8f8; }
				
				td { mso-number-format:'\@';/*force text*/ }
				
			</style>";


    if (($type == 'routes') || ($type == 'routes_stops')) {
        $result .= '<link type="text/css" href="' . $gsValues['URL_ROOT'] . '/theme/leaflet/leaflet.css" rel="Stylesheet" />';

        $result .= "<style type='text/css'>			
					.map {
						width: 640px;
						height: 480px;
					}
				</style>";
    }

    return $result;
}

function reportsAddJS($type, $format)
{
    global $gsValues;

    $direction = get_language_direction();

    $result = '';

    if ((($type == 'speed_graph') || ($type == 'altitude_graph') || ($type == 'acc_graph') || ($type == 'fuellevel_graph') || ($type == 'temperature_graph') || ($type == 'sensor_graph')))
    {

        if ($format === 'pdf') {
            $result .= '
                <script type="text/javascript" src="' . $gsValues['URL_ROOT'] . '/js/jquery-2.1.4.min.js"></script>
				<script type="text/javascript" src="' . $gsValues['URL_ROOT'] . '/js/jquery-migrate-1.2.1.min.js"></script>
				<script type="text/javascript" src="' . $gsValues['URL_ROOT'] . '/js/jquery-ui.min.js"></script>
				<script type="text/javascript" src="' . $gsValues['URL_ROOT'] . '/js/jquery.flot.min.js"></script>
				<script type="text/javascript" src="' . $gsValues['URL_ROOT'] . '/js/jquery.flot.crosshair.min.js"></script>
				<script type="text/javascript" src="' . $gsValues['URL_ROOT'] . '/js/jquery.flot.navigate.min.js"></script>
				<script type="text/javascript" src="' . $gsValues['URL_ROOT'] . '/js/jquery.flot.selection.min.js"></script>
				<script type="text/javascript" src="' . $gsValues['URL_ROOT'] . '/js/jquery.flot.time.min.js"></script>
				<script type="text/javascript" src="' . $gsValues['URL_ROOT'] . '/js/jquery.flot.resize.min.js"></script>
				<script type="text/javascript" src="' . $gsValues['URL_ROOT'] . '/js/gs.common.js"></script>
            ';
        }

        $result .= '
				<script type="text/javascript">
					var graphPlot = new Array();
					
					function initGraph(id, graph)
					{
						if (!graph)
						{
							var data = []; // if no data, just create array for empty graph
							var units = "";
							var steps_flag = false;
							var points_flag = false;
						} 
						else
						{
							var data = graph["data"];
							var units = graph["units"];
							
							if (graph["result_type"] == "logic")
							{
								var steps_flag = true;
								var points_flag = false;
							}
							else
							{
								var steps_flag = false;
								var points_flag = false;
							}
						}
						
						var minzoomRange = 30000;//	min zoom in is within 1 minute range (1*60*1000 = 60000)
						var maxzoomRange = 30 * 86400000;//	max zoom out is 5 times greater then chosen period (default is equal to 30 days 30 * 24*60*60*1000 = 86400000 )
						
						var options = {
							xaxis: {
								mode: "time", 
								zoomRange: [minzoomRange, maxzoomRange]
								},
							yaxis: {
								//min: 0, 
								tickFormatter: function (v) {
										var result = "";
										if (graph)
										{
											result = Math.round(v * 100)/100  + " " + units;
										}
										return result;
									}, 
								zoomRange: [0, 0], 
								panRange: false
								},
							selection: {mode: "x"},
							crosshair: {mode: "x"},
							lines: {show: true, lineWidth: 1, fill: true, fillColor: "rgba(43,130,212,0.3)", steps: steps_flag},
							series: {lines: {show: true} , points: { show: points_flag, radius: 1 }},
							colors: ["#2b82d4"],
							grid: {hoverable: true, autoHighlight: true, clickable: true},
							zoom: {
								//interactive: true,
								animate: true,
								trigger: "dblclick", // or "click" for single click
								amount: 3         // 2 = 200% (zoom in), 0.5 = 50% (zoom out)
							},
							pan: {interactive: false, animate: true}
						};
						
						graphPlot[id] = $.plot($("#graph_plot_"+id), [data], options);
					
						$("#graph_plot_"+id).unbind("plothover");
						$("#graph_plot_"+id).bind("plothover", function (event, pos, item) {
							if (item)
							{
								var dt_tracker = getDatetimeFromTimestamp(item.datapoint[0]);
								
								var value = item.datapoint[1];
								document.getElementById("graph_label_"+id).innerHTML = value + " " + units + " - " + dt_tracker;			
							}
						});
						
						$("#graph_plot_"+id).unbind("plotpan");
						$("#graph_plot_"+id).bind("plotpan", function (event, plot) {							
							var scrollTop = document.documentElement.scrollTop;							
							setTimeout(function(){
								document.documentElement.scrollTop = scrollTop;
							}, 1);
						});
						
						$("#graph_plot_"+id).unbind("plotzoom");
						$("#graph_plot_"+id).bind("plotzoom", function (event, plot) {							
							var scrollTop = document.documentElement.scrollTop;
							
							setTimeout(function(){
								document.documentElement.scrollTop = scrollTop;
							}, 1);
						});
						
						$("#graph_plot_"+id).unbind("plotselected");
						$("#graph_plot_"+id).bind("plotselected", function (event, ranges) {
							graphPlot[id] = $.plot($("#graph_plot_"+id), 
							[data],
							$.extend(true, {}, options, {
								xaxis: { min: ranges.xaxis.from, max: ranges.xaxis.to }
							}));
							
							// dont fire event on the overview to prevent eternal loop
							overview.setSelection(ranges, true);
						});
					}
					function graphPanLeft(id)
					{						
						graphPlot[id].pan({left: -100});						
					}
					
					function graphPanRight(id)
					{
						graphPlot[id].pan({left: +100});
					}
					
					function graphZoomIn(id)
					{
						graphPlot[id].zoom();
					}
					
					function graphZoomOut(id)
					{
						graphPlot[id].zoomOut();
					}
                    function throttle(func, delay) {
                        let timeoutId;
                        let lastExecTime = 0;
                        return function () {
                            const currentTime = Date.now();
                            
                            if (currentTime - lastExecTime > delay) {
                                func.apply(this, arguments);
                                lastExecTime = currentTime;
                            } else {
                                clearTimeout(timeoutId);
                                timeoutId = setTimeout(() => {
                                    func.apply(this, arguments);
                                    lastExecTime = Date.now();
                                }, delay);
                            }
                        };
                    }
                    function redrawAllGraphs() {
                        for (var id in graphPlot) {
                            if (graphPlot[id]) {
                                graphPlot[id].resize();
                                graphPlot[id].setupGrid();
                                graphPlot[id].draw();
                            }
                        }
                    }                    
                    function redrawVisibleGraphs() {
                        for (var id in graphPlot) {
                            if (graphPlot[id]) {
                                var container = $("#graph_plot_" + id);
                                if (container.length && isElementInViewport(container[0])) {
                                    graphPlot[id].resize();
                                    graphPlot[id].setupGrid();
                                    graphPlot[id].draw();
                                }
                            }
                        }
                    }
                    function isElementInViewport(el) {
                        var rect = el.getBoundingClientRect();
                        return (
                            rect.top >= 0 &&
                            rect.left >= 0 &&
                            rect.bottom <= (window.innerHeight || document.documentElement.clientHeight) &&
                            rect.right <= (window.innerWidth || document.documentElement.clientWidth)
                        );
                    }
                    $(window).on("resize", function() {
                        setTimeout(redrawAllGraphs, 100);
                    });
                    $(window).on("scroll", throttle(function() {
                        redrawVisibleGraphs();
                    }, 100));
                    $(document).on("scroll", "#contentholder", function() {
                        setTimeout(redrawAllGraphs, 50);
                    });
                    $("#contentholder").on("scroll", function() {
                        setTimeout(redrawAllGraphs, 50);
                    });
                    $(document).on("shown.bs.tab shown.bs.collapse", function() {
                        setTimeout(redrawAllGraphs, 100);
                    });
                    $(document).ready(function () {
                        setTimeout(redrawAllGraphs, 250);
                    });
				</script>';
    } else if (($type == 'routes') || ($type == 'routes_stops')) {
        if ($format === 'pdf') {
            $result .= '
                <script type="text/javascript" src="' . $gsValues['URL_ROOT'] . '/js/jquery-2.1.4.min.js"></script>
				<script type="text/javascript" src="' . $gsValues['URL_ROOT'] . '/js/leaflet/leaflet.js"></script>
				<script type="text/javascript" src="' . $gsValues['URL_ROOT'] . '/js/gs.common.js"></script>
            ';
        }

        $result .= '
				<script type="text/javascript">				
					var map = new Array();
					var zoom = 1;
					var icon_size_x = 28 * zoom;
					var icon_size_y = 28 * zoom;
					var icon_anc_x = 14 * zoom;
					var icon_anc_y = 28 * zoom;
					
					var routeStartMarkerIcon = L.icon({
						iconUrl: "' . $gsValues['URL_ROOT'] . '/img/markers/route-start.svg",
						iconSize:     [icon_size_x, icon_size_y],
						iconAnchor:   [icon_anc_x, icon_anc_y],
						popupAnchor:  [0, 0]
					});
					    
					var routeEndMarkerIcon = L.icon({
						iconUrl: "' . $gsValues['URL_ROOT'] . '/img/markers/route-end.svg",
						iconSize:     [icon_size_x, icon_size_y],
						iconAnchor:   [icon_anc_x, icon_anc_y],
						popupAnchor:  [0, 0]
					});
					
					var routeStopMarkerIcon = L.icon({
						iconUrl: "' . $gsValues['URL_ROOT'] . '/img/markers/route-stop.svg",
						iconSize:     [icon_size_x, icon_size_y],
						iconAnchor:   [icon_anc_x, icon_anc_y],
						popupAnchor:  [0, 0]
					});
					
					function initMap(imei)
					{
						map[imei] = L.map("map_"+imei, {minZoom: 3, maxZoom: 18, editable: false, zoomControl: false});
						
						var mapLayer = new L.TileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {attribution: "&copy; <a href=\"http://osm.org/copyright\">OpenStreetMap</a> contributors"});
						
						map[imei].addLayer(mapLayer);
					}
					
					function showRoute(imei, data, stops)
					{
						// prepare points
						var route_points = new Array();
						for (i = 0; i<data["route"].length; i++)
						{
							var lat = data["route"][i]["lat"];
							var lng = data["route"][i]["lng"];
							
							route_points.push(L.latLng(lat, lng));
						}
						
						// draw route
						var routeLayer = L.polyline(route_points, {color: "' . $_SESSION['map_rc'] . '", opacity: 0.8, weight: 3});
						map[imei].addLayer(routeLayer);
						
						// add route start marker
						var lng = data["route"][0]["lng"];
						var lat = data["route"][0]["lat"];						
						var routeStartMarker = L.marker([lat, lng], {icon: routeStartMarkerIcon});						
						map[imei].addLayer(routeStartMarker);
						
						// add route end marker
						var lng = data["route"][data["route"].length-1]["lng"];
						var lat = data["route"][data["route"].length-1]["lat"];						
						var routeEndMarker = L.marker([lat, lng], {icon: routeEndMarkerIcon});						
						map[imei].addLayer(routeEndMarker);
						
						// put stop markers
						if (stops)
						{
							for (i=0;i<data["stops"].length;i++)
							{
								var lng = data["stops"][i]["lng"];
								var lat = data["stops"][i]["lat"];
								
								var routeStopMarker = L.marker([lat, lng], {icon: routeStopMarkerIcon});
								
								map[imei].addLayer(routeStopMarker);
							}	
						}
						
						// zoom to fit route
						var bounds = routeLayer.getBounds();
						map[imei].fitBounds(bounds);
					}
				</script>';
    }

    return $result;
}
