<?php

session_start();
include('../init.php');
include('fn_common.php');
checkUserSession();

loadLanguage($_SESSION["language"], $_SESSION["units"]);

// check privileges
if ($_SESSION["privileges"] == 'subuser') {
    $user_id = $_SESSION["manager_id"];
} else {
    $user_id = $_SESSION["user_id"];
}

$get_command = isset($_GET['cmd']) ? trim($_GET['cmd']) : null;
$post_command = isset($_POST['cmd']) ? trim($_POST['cmd']) : null;

if ($post_command === 'add_object') {
    if (($_SESSION["manager_id"] == 0) && ($_SESSION["obj_add"] != 'false')) {
        global $ms;

        $q = "SELECT * FROM `gs_users` WHERE `id`='" . $user_id . "'";
        $r = mysqli_query($ms, $q);
        $row = mysqli_fetch_array($r);

        $reference = $row['referenceKey'];

        $name = $_POST["name"];
        $imei = strtoupper($_POST["imei"]);

        $plate_number = !empty($_POST["plate_number"]) ? $_POST["plate_number"] : null;
        $vehiclePlate_rightLetter = !empty($_POST["vehiclePlate_rightLetter"]) ? $_POST["vehiclePlate_rightLetter"] : null;
        $vehiclePlate_middleLetter = !empty($_POST["vehiclePlate_middleLetter"]) ? $_POST["vehiclePlate_middleLetter"] : null;
        $vehiclePlate_leftLetter = !empty($_POST["vehiclePlate_leftLetter"]) ? $_POST["vehiclePlate_leftLetter"] : null;
        $sequenceNumber = !empty($_POST["sequenceNumber"]) ? $_POST["sequenceNumber"] : null;
        $plateType = !empty($_POST["plateType"]) ? $_POST["plateType"] : null;
        $send = !empty($_POST["send"]) ? $_POST["send"] : null;

        if (checkObjectLimitSystem()) {
            echo 'ERROR_OBJECT_LIMIT';
            die;
        }

        if (checkObjectExistsUser($imei)) {
            echo 'ERROR_IMEI_EXISTS';
            die;
        }

        if ($_SESSION["obj_add"] == 'true') {
            if (checkObjectLimitUser($user_id)) {
                echo 'ERROR_OBJECT_LIMIT';
                die;
            }

            if ($_SESSION["obj_days"] == 'true') {
                $object_expire = 'true';
                $object_expire_dt = $_SESSION["obj_days_dt"];
            } else {
                $object_expire = 'false';
                $object_expire_dt = '';
            }
        } else if ($_SESSION["obj_add"] == "trial") {
            $object_expire = 'true';
            $object_expire_dt = gmdate("Y-m-d", strtotime(gmdate("Y-m-d") . ' + ' . $gsValues['OBJ_DAYS_TRIAL'] . ' days'));
        }

        $result = addObjectSystem($name, $imei, 'true', $object_expire, $object_expire_dt, $_SESSION["manager_id"], $send, $plate_number, $vehiclePlate_rightLetter, $vehiclePlate_middleLetter, $vehiclePlate_leftLetter, $sequenceNumber, $plateType, $reference);


        addObjectUser($user_id, $imei, 0, 0, 0);

        createObjectDataTable($imei);
        if ($result == 'success' || $send == 'false') {
            echo 'OK';
        } else {
            echo $result;
            die;
        }
        //	echo 'OK';

    }
    die;
}

if ($post_command === 'duplicate_object') {
    if (($_SESSION["manager_id"] == 0) && ($_SESSION["obj_add"] != 'false')) {
        $duplicate_imei = strtoupper($_POST["duplicate_imei"]);
        $name = $_POST["name"];
        $imei = strtoupper($_POST["imei"]);

        if (checkObjectLimitSystem()) {
            echo 'ERROR_OBJECT_LIMIT';
            die;
        }

        if (checkObjectExistsUser($imei)) {
            echo 'ERROR_IMEI_EXISTS';
            die;
        }

        if ($_SESSION["obj_add"] == 'true') {
            if (checkObjectLimitUser($user_id)) {
                echo 'ERROR_OBJECT_LIMIT';
                die;
            }

            if ($_SESSION["obj_days"] == 'true') {
                $object_expire = 'true';
                $object_expire_dt = $_SESSION["obj_days_dt"];
            } else {
                $object_expire = 'false';
                $object_expire_dt = '';
            }
        } else if ($_SESSION["obj_add"] == "trial") {
            $object_expire = 'true';
            $object_expire_dt = gmdate("Y-m-d", strtotime(gmdate("Y-m-d") . ' + ' . $gsValues['OBJ_DAYS_TRIAL'] . ' days'));
        }

        duplicateObjectSystem($duplicate_imei, $imei, $object_expire, $object_expire_dt, $_SESSION["manager_id"], $name);

        $q = "SELECT * FROM `gs_user_objects` WHERE `imei`='" . $duplicate_imei . "' AND `user_id`='" . $user_id . "'";
        $r = mysqli_query($ms, $q);
        $row = mysqli_fetch_array($r);

        addObjectUser($user_id, $imei, $row['group_id'], $row['driver_id'], $row['trailer_id']);

        createObjectDataTable($imei);

        //write log
        writeLog('object_op', 'Add object: successful. IMEI: ' . $imei);

        echo 'OK';
    }
    die;
}

if ($post_command === 'edit_object') {
    $result = '';

    $response = '';

    $q = "SELECT * FROM `gs_users` WHERE `id`='" . $user_id . "'";
    $r = mysqli_query($ms, $q);
    $row = mysqli_fetch_array($r);

    $reference = $row['referenceKey'];
    if ($_SESSION["obj_edit"] == 'true') {

        $group_id = $_POST["group_id"];
        $driver_id = $_POST["driver_id"];
        $trailer_id = $_POST["trailer_id"];
        $name = $_POST["name"];
        $imei = $_POST["imei"];
        $device = $_POST["device"];
        $sim_number = $_POST["sim_number"];
        $model = $_POST["model"];
        $vin = $_POST["vin"];
        $send_wasl = $_POST["send_wasl"];
        $plate_number = $_POST["plate_number"];
        $vehiclePlate_rightLetter = $_POST["vehiclePlate_rightLetter"];
        $vehiclePlate_middleLetter = $_POST["vehiclePlate_middleLetter"];
        $vehiclePlate_leftLetter = $_POST["vehiclePlate_leftLetter"];
        $sequenceNumber = $_POST["sequenceNumber"];
        $plateType = $_POST["plateType"];
        $icon = $_POST["icon"];
        $map_arrows = $_POST["map_arrows"];
        $map_icon = $_POST["map_icon"];
        $tail_color = $_POST["tail_color"];
        $tail_points = $_POST["tail_points"];
        $fcr = $_POST["fcr"];
        $time_adj = $_POST["time_adj"];
        $accuracy = !empty($_POST["accuracy"]) ? $_POST["accuracy"] : '';
        $unassign_driver = $_POST["unassign_driver"];
        $accvirt = $_POST["accvirt"];
        $accvirt_cn = $_POST["accvirt_cn"];
        $forward_loc_data = $_POST["forward_loc_data"];
        $forward_loc_data_imei = $_POST["forward_loc_data_imei"];
        $pmv_code = $_POST["pmv_code"];
        $vehicle_equipment = $_POST["vehicle_equipment"];
        $yom = $_POST["yom"];
        $region = $_POST["region"];
        $project = $_POST["project"];
        $status = $_POST["status"];

        if (is_null($reference) && $send_wasl == 'true') {
            echo 'user_is_not_registered_as_company';
        }

        if (!checkUserToObjectPrivileges($user_id, $forward_loc_data_imei)) {
            $forward_loc_data = 'false';
            $forward_loc_data_imei = '';
        }

        $q = "UPDATE `gs_user_objects` SET 	`group_id`='" . $group_id . "',
												`driver_id`='" . $driver_id . "',
												`trailer_id`='" . $trailer_id . "'
												WHERE `user_id`='" . $user_id . "' AND `imei`='" . $imei . "'";
        $r = mysqli_query($ms, $q);

        $q = "UPDATE `gs_objects` SET 	`name`='" . $name . "',
											`icon`='" . $icon . "',
											`map_icon`='" . $map_icon . "',
											`map_arrows`='" . $map_arrows . "',
											`tail_color`='" . $tail_color . "',
											`tail_points`='" . $tail_points . "',
											`device`='" . $device . "',
											`sim_number`='" . $sim_number . "',
											`model`='" . $model . "',
											`vin`='" . $vin . "',
											`plate_number`='" . $plate_number . "',
											`vehiclePlate_middleLetter`='" . $vehiclePlate_middleLetter . "',
                    						`vehiclePlate_rightLetter`='" . $vehiclePlate_rightLetter . "',
                    						`vehiclePlate_leftLetter`='" . $vehiclePlate_leftLetter . "',
                    						`sequenceNumber`='" . $sequenceNumber . "',
                    						`plateType`='" . $plateType . "',
											`fcr`='" . $fcr . "',
											`accuracy`='" . $accuracy . "',
											`unassign_driver`='" . $unassign_driver . "',
											`accvirt`='" . $accvirt . "',
											`accvirt_cn`='" . $accvirt_cn . "',
											`forward_loc_data`='" . $forward_loc_data . "',
											`pmv_code`='" . $pmv_code . "',
                                            `vehicle_equipment`='" . $vehicle_equipment . "',
                                            `yom`='" . $yom . "',
                                            `region`='" . $region . "',
                                            `project`='" . $project . "',
                                            `status`='" . $status . "',
											`forward_loc_data_imei`='" . $forward_loc_data_imei . "'
											WHERE `imei`='" . $imei . "'";
        $r = mysqli_query($ms, $q);


        // set time adjustment
        $q = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "'";
        $r = mysqli_query($ms, $q);
        $row = mysqli_fetch_array($r);

        if ($time_adj != $row["time_adj"]) {
            $q = "UPDATE `gs_objects` SET  	`dt_server`='0000-00-00 00:00:00',
												`dt_tracker`='0000-00-00 00:00:00',
												`lat`='0',
												`lng`='0',
												`altitude`='0',
												`angle`='0',
												`speed`='0',
												`loc_valid`='0',
												`params`='',
												`time_adj`='" . $time_adj . "'
												WHERE `imei`='" . $imei . "'";
            $r = mysqli_query($ms, $q);
        }

        // set odometer and engine hours type
        $odometer_type = $_POST["odometer_type"];
        $engine_hours_type = $_POST["engine_hours_type"];

        $q = "UPDATE `gs_objects` SET `odometer_type`='" . $odometer_type . "', `engine_hours_type`='" . $engine_hours_type . "' WHERE `imei`='" . $imei . "'";
        $r = mysqli_query($ms, $q);

        // get odometer and engine_hours and check if saving is needed
        $odometer = $_POST["odometer"];

        if ($odometer != 'false') {
            // save in km
            $odometer = floor(convDistanceUnits($odometer, $_SESSION["unit_distance"], 'km'));

            $q = "UPDATE `gs_objects` SET `odometer`='" . $odometer . "' WHERE `imei`='" . $imei . "'";
            $r = mysqli_query($ms, $q);
        }

        $engine_hours = $_POST["engine_hours"];

        if ($engine_hours != 'false') {
            $engine_hours = $engine_hours * 60 * 60;

            $q = "UPDATE `gs_objects` SET `engine_hours`='" . $engine_hours . "' WHERE `imei`='" . $imei . "'";
            $r = mysqli_query($ms, $q);
        }


        $tid = $row["deviceId"];
        if ($tid > 0) {
            $curl = curl_init();
            curl_setopt_array($curl, [
                CURLOPT_URL => "http://localhost:8068/api/devices/" . $tid,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "PUT",
                CURLOPT_POSTFIELDS => "{\"id\":\"" . $tid . "\",\"name\":\"" . $name . "\",\"uniqueId\":\"" . $imei . "\"}",
                CURLOPT_HTTPHEADER => [
                    "Accept: application/json",
                    "Content-Type: application/json",
                    "Authorization: Basic YWRtaW46YWRtaW5AcmFrZWVu",
                ],
            ]);

            $response = curl_exec($curl);
            curl_close($curl);
        }

        //echo 'OK';
        //$result = '';
        if ($send_wasl == 'true') {
            //echo $row["referenceKey"];
            $curl = curl_init();

            curl_setopt_array($curl, [
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_SSL_VERIFYPEER => 0,
                CURLOPT_URL => 'https://wasl.tga.gov.sa/api/tracking/v1/operating-companies/' . $reference . '/vehicles',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => '{
                    "vehiclePlate": {
                    "number": "' . $plate_number . '",
                    "rightLetter" : "' . $vehiclePlate_rightLetter . '",
                    "middleLetter": "' . $vehiclePlate_middleLetter . '",
                    "leftLetter": "' . $vehiclePlate_leftLetter . '"
                    },
                    "sequenceNumber": "' . $sequenceNumber . '",
                    "plateType": ' . $plateType . ',
                    "imeiNumber": "' . $imei . '"
                    }',
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/json',
                    'x-api-key: 69182462-3265-40aa-94e8-ff239b79163b',

                ],
            ]);

            $response = curl_exec($curl);
            if (curl_errno($curl)) {
                echo 'cURL error: ' . curl_error($curl);
            } else {
                // $wasl_rep = json_decode($response);
            }

            curl_close($curl);
            //echo $response;
            $wasl_rep = json_decode($response);
            //    print_r($wasl_rep->result->referenceKey);
            //$wasl_refrence = $wasl_rep->resultCode;

            //echo $wasl_rep->resultCode;
            //echo $response;
            //$wasl_rc = $wasl_rep->resultCode;
            if (isset($wasl_rep->resultCode)) {
                $result = $wasl_rep->resultCode;
            } else {
                $result = $response;
            }


            if ($result == 'success') {
                if (isset($wasl_rep->result->referenceKey)) {
                    $tid = $wasl_rep->result->referenceKey;
                    $q2 = "UPDATE gs_objects SET referenceKey='" . $tid . "' WHERE imei='" . $imei . "'";
                    mysqli_query($ms, $q2);
                    //$response = $wasl_rc;

                }

                //	$result = $response;
                echo 'OK';
            } else {
                if ($result == 'vehicle_not_found') {
                    echo 'vehicle_not_found';
                } else if ($result == 'duplicate') {
                    echo 'duplicate';
                } else if ($result == 'vehicle_plate_type_not_allowed') {
                    echo 'vehicle_plate_type_not_allowed';
                } else if ($result == 'operation_card_expired') {
                    echo 'operation_card_expired';
                } else {
                    echo $response;
                }
            }
        } else {
            echo 'OK';
        }
    }

    die;
}
if ($post_command === 'inquiry_object') {

    $imei = $_POST["imei"];
    $sequenceNumber = $_POST["sequenceNumber"];


    $curl = curl_init();

    curl_setopt_array($curl, [
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_URL => 'https://wasl.tga.gov.sa/api/tracking/v1/vehicles?sequenceNumber=' . $sequenceNumber . '',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'GET',
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-api-key: 69182462-3265-40aa-94e8-ff239b79163b',
            'Cookie: TS01966a86=015a42f27e4328d1a2a9af881da3ad0a9a73f46e0e2b7726a1e60b5131767aee4876377e5aa75fee6da76d7d856c5d3e8e51e2fefdd96c206f1ec73a996cc7e21bcc7dad37; NSC_Q-XTM-xbtm_uhb.hpw.tb=5ccba3d839e27a8084148abdc90419f94b50594569195f4496782c2fab5d4664abc68e36',
        ],
    ]);

    $response = curl_exec($curl);


    if (curl_errno($curl)) {
        echo 'cURL error: ' . curl_error($curl);
    } else {

        $data = json_decode($response);
        //  echo $data->referenceKey;

        if (isset($data->referenceKey)) {
            echo "Refrence Key: " . $data->referenceKey . "\n" . "RegistrationTime: " . $response . "\n";
        } else {
            echo "Response: " . $response . "\n";
        }
        // cURL executed successfully
        //print_r(curl_getinfo($curl));
        // will display the page contents i.e its html.
    }
    curl_close($curl);


}

if ($post_command === 'edit_object_api') {
    $imei = $_POST["imei"];
    $sequenceNumber = $_POST["sequenceNumber"];
    $wimei = $_POST["wimei"];
    //echo $wimei;

    //	$q = "UPDATE `gs_objects` SET `imei`='".$imei."' WHERE `imei`='".$imei."'";
    //	$r = mysqli_query($ms, $q);


    $curl = curl_init();

    curl_setopt_array($curl, [
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_URL => 'https://wasl.tga.gov.sa/api/tracking/v1/vehicles/imei',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'PUT',
        CURLOPT_POSTFIELDS => '{
                "sequenceNumber": "' . $sequenceNumber . '", 
                "imeiNumber": "' . $wimei . '"
                }',
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-api-key: 69182462-3265-40aa-94e8-ff239b79163b',
            'Cookie: TS01966a86=015a42f27e4328d1a2a9af881da3ad0a9a73f46e0e2b7726a1e60b5131767aee4876377e5aa75fee6da76d7d856c5d3e8e51e2fefdd96c206f1ec73a996cc7e21bcc7dad37; NSC_Q-XTM-xbtm_uhb.hpw.tb=5ccba3d839e27a8084148abdc90419f94b50594569195f4496782c2fab5d4664abc68e36',
        ],
    ]);

    $response = curl_exec($curl);
    if (curl_errno($curl)) {
        echo 'cURL error: ' . curl_error($curl);
    } else {

    }
    curl_close($curl);
    $data = json_decode($response);
    if (isset($data->resultCode)) {
        if ($data->resultCode == 'success') {
            echo 'OK';
        } else {
            echo $data->resultCode;
        }
    } else {
        echo 'OK';
    }


    /*	$tid = $row["deviceId"];
        if($tid > 0)
        {
            $curl = curl_init();
            curl_setopt_array($curl, array(
                CURLOPT_URL => "http://161.97.92.233:8068/api/devices/".$tid,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => "",
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => "PUT",
                CURLOPT_POSTFIELDS =>"{\"id\":\"".$tid."\",\"name\":\"".$name."\",\"uniqueId\":\"".$imei."\"}",
                CURLOPT_HTTPHEADER => array(
                    "Accept: application/json",
                    "Content-Type: application/json",
                    "Authorization: Basic YWRtaW46YWRtaW5AcmFrZWVu"
                ),
            ));
				$r = mysqli_query($ms, $q);
			}

			// set odometer and engine hours type
			$odometer_type = $_POST["odometer_type"];
			$engine_hours_type = $_POST["engine_hours_type"];

			$q = "UPDATE `gs_objects` SET `odometer_type`='".$odometer_type."', `engine_hours_type`='".$engine_hours_type."' WHERE `imei`='".$imei."'";
			$r = mysqli_query($ms, $q);

			// get odometer and engine_hours and check if saving is needed
			$odometer = $_POST["odometer"];

			if ($odometer != 'false')
			{
				// save in km
				$odometer = floor(convDistanceUnits($odometer, $_SESSION["unit_distance"], 'km'));

				$q = "UPDATE `gs_objects` SET `odometer`='".$odometer."' WHERE `imei`='".$imei."'";
				$r = mysqli_query($ms, $q);
			}

			$engine_hours = $_POST["engine_hours"];

			if ($engine_hours != 'false')
			{
				$engine_hours = $engine_hours * 60 * 60;

				$q = "UPDATE `gs_objects` SET `engine_hours`='".$engine_hours."' WHERE `imei`='".$imei."'";
				$r = mysqli_query($ms, $q);
			}

			$tid = $row["deviceId"];
			if($tid > 0)
			{
				$curl = curl_init();
				curl_setopt_array($curl, array(
					CURLOPT_URL => "http://161.97.92.233:8068/api/devices/".$tid,
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_ENCODING => "",
					CURLOPT_MAXREDIRS => 10,
					CURLOPT_TIMEOUT => 0,
					CURLOPT_FOLLOWLOCATION => true,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_CUSTOMREQUEST => "PUT",
					CURLOPT_POSTFIELDS =>"{\"id\":\"".$tid."\",\"name\":\"".$name."\",\"uniqueId\":\"".$imei."\"}",
					CURLOPT_HTTPHEADER => array(
						"Accept: application/json",
						"Content-Type: application/json",
						"Authorization: Basic YWRtaW46YWRtaW5AcmFrZWVu"
					),
				));

            $response = curl_exec($curl);
            curl_close($curl);
        }
    */
    //	echo 'OK';


    die;
}

if ($post_command === 'clear_history_object') {
    if ($_SESSION["obj_history_clear"] == 'true') {
        $imei = $_POST['imei'];

        $q = "SELECT * FROM `gs_user_objects` WHERE `imei`='" . $imei . "' AND `user_id`='" . $user_id . "'";
        $r = mysqli_query($ms, $q);
        $row = mysqli_fetch_array($r);

        if ($row) {
            clearObjectHistory($imei);
        }

        echo 'OK';
    }

    die;
}

if ($post_command === 'delete_object') {
    $imei = $_POST["imei"];

    if (($_SESSION["billing"] == true) && ($gsValues['BILLING_RECOVER_PLAN'] == 'true') && ($_SESSION["obj_add"] == 'trial')) {
        moveObjectPlanToBilling($user_id, $imei);
    }

    delObjectUser($user_id, $imei);

    echo 'OK';
    die;
}

if ($post_command === 'delete_wasl_object') {
    $imei = $_POST["imei"];
    $referenceKey = $_POST["referenceKey"];
    $referenceKeyV = $_POST["referenceKeyV"];
    //echo $referenceKey;
    // echo $referenceKeyV;

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_URL => 'https://wasl.tga.gov.sa/api/tracking/v1/operationCompany/' . $referenceKey . '/vehicle/' . $referenceKeyV . '',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'DELETE',
        CURLOPT_HTTPHEADER => [
            'x-api-key: 69182462-3265-40aa-94e8-ff239b79163b',
            'Content-Type: application/json',
        ],
    ]);

    $response = curl_exec($curl);


    if (curl_errno($curl)) {
        echo 'cURL error: ' . curl_error($curl);
    } else {

        $data = json_decode($response);

        //echo $data->resultCode;
        echo $response;

        // cURL executed successfully
        //print_r(curl_getinfo($curl));
        // will display the page contents i.e its html.
    }
    curl_close($curl);
    //echo 'OK';
    die;
}


if ($post_command === 'clear_history_selected_objects') {
    if ($_SESSION["obj_history_clear"] == 'true') {
        $items = $_POST["items"];

        for ($i = 0; $i < count($items); ++$i) {
            $item = $items[$i];

            clearObjectHistory($item);
        }

        echo 'OK';
        die;
    }
}

if ($post_command === 'delete_selected_objects') {
    $items = $_POST["items"];

    for ($i = 0; $i < count($items); ++$i) {
        $item = $items[$i];

        if (($_SESSION["billing"] == true) && ($gsValues['BILLING_RECOVER_PLAN'] == 'true') && ($_SESSION["obj_add"] == 'trial')) {
            moveObjectPlanToBilling($user_id, $item);
        }

        delObjectUser($user_id, $item);
    }

    echo 'OK';
    die;
}

if ($post_command === 'load_object_data') {
    // check privileges
    if ($_SESSION["privileges"] == 'subuser') {
        $q = "SELECT gs_objects.*, gs_user_objects.*
				FROM gs_objects
				INNER JOIN gs_user_objects ON gs_objects.imei = gs_user_objects.imei
				WHERE gs_user_objects.user_id='" . $user_id . "'
				AND gs_objects.imei IN (" . $_SESSION["privileges_imei"] . ")";
    } else {
        $q = "SELECT gs_objects.*, gs_user_objects.*
				FROM gs_objects
				INNER JOIN gs_user_objects ON gs_objects.imei = gs_user_objects.imei
				WHERE gs_user_objects.user_id='" . $user_id . "'";
    }

    $r = mysqli_query($ms, $q);

    $result = [];

    while ($row = mysqli_fetch_array($r)) {
        $imei = $row['imei'];

        // get object accuracy
        $accuracy = getObjectAccuracy($imei);

        // get object sensor list
        $sensors = getObjectSensors($imei);

        // get object service list
        $service = getObjectService($imei);

        // get object custom fields list
        $custom_fields = getObjectCustomFields($imei);

        // set default fcr if not set in DB
        $fcr = getObjectFCR($imei);

        // set default odometer and engine hours type if not set in DB
        if ($row['odometer_type'] == '') {
            $row['odometer_type'] = 'gps';
        }

        if ($row['engine_hours_type'] == '') {
            $row['engine_hours_type'] = 'acc';
        }

        // odometer and engine hours
        $row['odometer'] = floor(convDistanceUnits($row['odometer'], 'km', $_SESSION["unit_distance"]));

        $row['engine_hours'] = floor($row['engine_hours'] / 60 / 60);

        // map arrows
        $default = ['arrow_no_connection' => 'arrow_red',
            'arrow_stopped' => 'arrow_red',
            'arrow_moving' => 'arrow_green',
            'arrow_engine_idle' => 'off',
        ];

        if (($row['map_arrows'] == '') || (json_decode($row['map_arrows'], true) == null)) {
            $map_arrows = $default;
        } else {
            $map_arrows = json_decode($row['map_arrows'], true);

            if (!isset($map_arrows["arrow_no_connection"])) {
                $map_arrows["arrow_no_connection"] = $default["arrow_no_connection"];
            }
            if (!isset($map_arrows["arrow_stopped"])) {
                $map_arrows["arrow_stopped"] = $default["arrow_stopped"];
            }
            if (!isset($map_arrows["arrow_moving"])) {
                $map_arrows["arrow_moving"] = $default["arrow_moving"];
            }
            if (!isset($map_arrows["arrow_engine_idle"])) {
                $map_arrows["arrow_engine_idle"] = $default["arrow_engine_idle"];
            }
        }

        // accvirt
        if ($row['accvirt'] == '') {
            $row['accvirt'] = 'false';
        }

        $default = ['param' => '',
            'accvirt_1_cn' => 'gr',
            'accvirt_0_cn' => 'lw',
            'accvirt_1_val' => 12,
            'accvirt_0_val' => 10,
        ];

        if (($row['accvirt_cn'] == '') || (json_decode($row['accvirt_cn'], true) == null)) {
            $accvirt_cn = $default;
        } else {
            $accvirt_cn = json_decode($row['accvirt_cn'], true);

            if (!isset($accvirt_cn["param"])) {
                $accvirt_cn["param"] = $default["param"];
            }
            if (!isset($accvirt_cn["accvirt_1_cn"])) {
                $accvirt_cn["accvirt_1_cn"] = $default["accvirt_1_cn"];
            }
            if (!isset($accvirt_cn["accvirt_0_cn"])) {
                $accvirt_cn["accvirt_0_cn"] = $default["accvirt_0_cn"];
            }
            if (!isset($accvirt_cn["accvirt_1_val"])) {
                $accvirt_cn["accvirt_1_val"] = $default["accvirt_1_val"];
            }
            if (!isset($accvirt_cn["accvirt_0_val"])) {
                $accvirt_cn["accvirt_0_val"] = $default["accvirt_0_val"];
            }
        }

        $result[$imei] = [$row['protocol'],
            $row['group_id'],
            $row['driver_id'],
            $row['trailer_id'],
            $row['name'],
            $row['icon'],
            $map_arrows,
            $row['map_icon'],
            $row['tail_color'],
            $row['tail_points'],
            $row['device'],
            $row['sim_number'],
            $row['model'],
            $row['vin'],
            $row['plate_number'],
            $row['vehiclePlate_rightLetter'],
            $row['vehiclePlate_middleLetter'],
            $row['vehiclePlate_leftLetter'],
            $row['sequenceNumber'],
            $row['plateType'],
            $row['odometer_type'],
            $row['engine_hours_type'],
            $row['odometer'],
            $row['engine_hours'],
            $fcr,
            $row['time_adj'],
            $accuracy,
            $row['unassign_driver'],
            $row['accvirt'],
            $accvirt_cn,
            $row['forward_loc_data'],
            $row['forward_loc_data_imei'],
            $sensors,
            $service,
            $custom_fields,
            getParamsArray($row['params']),
            $row['active'],
            $row['object_expire'],
            $row['object_expire_dt'],
        ];
    }

    echo json_encode($result);
    die;
}

if ($get_command === 'load_object_info_list') {
    $page = $_GET['page']; // get the requested page
    $limit = $_GET['rows']; // get how many rows we want to have into the grid
    $sidx = $_GET['sidx']; // get index row - i.e. user click to sort
    $sord = $_GET['sord']; // get the direction

    $imei = $_GET['imei'];

    if (!$sidx) $sidx = 1;

    // get records number
    $q = "SELECT * FROM `gs_objects` WHERE `imei`='" . $imei . "'";
    $r = mysqli_query($ms, $q);
    $count = mysqli_num_rows($r);
    $row = mysqli_fetch_array($r);

    $row['dt_server'] = convUserTimezone($row['dt_server']);
    $row['dt_tracker'] = convUserTimezone($row['dt_tracker']);

    $row['lat'] = sprintf('%0.6f', $row['lat']);
    $row['lng'] = sprintf('%0.6f', $row['lng']);

    $row['altitude'] = convAltitudeUnits($row['altitude'], 'km', $_SESSION["unit_distance"]) . ' ' . $la["UNIT_HEIGHT"];
    $row['speed'] = convSpeedUnits($row['speed'], 'km', $_SESSION["unit_distance"]) . ' ' . $la["UNIT_SPEED"];

    if ($row['params'] == '') {
        $row['params'] = '';
    } else {
        $row['params'] = json_decode($row['params'], true);

        $arr_params = [];

        foreach ($row['params'] as $key => $value) {
            array_push($arr_params, $key . '=' . $value);
        }

        $row['params'] = implode(', ', $arr_params);
    }

    $list_array = [$la['ALTITUDE'] => $row['altitude'],
        $la['ANGLE'] => $row['angle'] . ' &deg;',
        $la['LATITUDE'] => $row['lat'] . ' &deg;',
        $la['LONGITUDE'] => $row['lng'] . ' &deg;',
        $la['PARAMETERS'] => $row['params'],
        $la['PROTOCOL'] => $row['protocol'],
        $la['SPEED'] => $row['speed'],
        $la['TIME_POSITION'] => $row['dt_tracker'],
        $la['TIME_SERVER'] => $row['dt_server'],
    ];

    ksort($list_array);

    $response = new stdClass();
    $response->page = 1;
    //$response->total = $count;
    $response->records = $count;

    $i = 0;
    foreach ($list_array as $key => $value) {
        $response->rows[$i]['cell'] = [$key, $value];
        $i++;
    }

    header('Content-type: application/json');
    echo json_encode($response);
    die;
}

if ($get_command === 'load_object_list') {
    $q = "SELECT * FROM `gs_users` WHERE `id`='" . $user_id . "'";
    $r = mysqli_query($ms, $q);
    $ref = mysqli_fetch_array($r);

    $reference = $ref['referenceKey'];

    $page = $_GET['page']; // get the requested page
    $limit = $_GET['rows']; // get how many rows we want to have into the grid
    $sidx = $_GET['sidx']; // get index row - i.e. user click to sort
    $sord = $_GET['sord']; // get the direction
    if (!empty($_GET['s'])) {
        $search = caseToUpper(strip_tags(trim($_GET['s'])));
    } else {
        $search = '';
    }

    if (!$sidx) $sidx = 1;

    $q = "SELECT gs_objects.*, gs_user_objects.* , gs_user_object_groups.*
				FROM gs_objects
				INNER JOIN gs_user_objects ON gs_objects.imei = gs_user_objects.imei
				LEFT JOIN gs_user_object_groups ON gs_user_objects.group_id = gs_user_object_groups.group_id
				WHERE gs_user_objects.user_id='" . $user_id . "'";

    if ($search != '') {
        $q .= " AND (UPPER(gs_objects.imei) LIKE '%$search%' OR UPPER(gs_objects.name) LIKE '%$search%')";
    }

    $r = mysqli_query($ms, $q);
    if ($r) {
        $count = mysqli_num_rows($r);
    } else {
        $count = 0;
    }

    if ($count > 0) {
        $total_pages = ceil($count / $limit);
    } else {
        $total_pages = 1;
    }

    if ($page > $total_pages) $page = $total_pages;
    $start = $limit * $page - $limit; // do not put $limit*($page - 1)

    // prevent injection attacks
    if (!isMySQLOrderByValid($sidx, $sord)) {
        die;
    }

    if (!isMySQLLimitValid($start, $limit)) {
        die;
    }

    $q .= " ORDER BY $sidx $sord LIMIT $start, $limit";
    $r = mysqli_query($ms, $q);

    $response = new stdClass();
    $response->page = $page;
    $response->total = $total_pages;
    $response->records = $count;

    if ($r) {
        $i = 0;
        while ($row = mysqli_fetch_array($r)) {
            $imei = $row['imei'];

            $group_name = $row['group_name'];

            if ($group_name != '') {
                $group_name = '<a href="#" onclick="settingsObjectGroupProperties(\'' . $row['group_id'] . '\');" title="Edit">' . $group_name . '</a>';
            }

            $object_expire_dt = '';

            if ($row['active'] == 'true') {
                $active = '<img src="theme/images/tick-green.svg" />';

                if ($row['object_expire'] == 'true') {
                    $object_expire_dt = $row['object_expire_dt'];
                }
            } else {
                $active = '<img src="theme/images/remove-red.svg" style="width:12px;" />';

                if ($row['object_expire'] == 'true') {
                    if ($_SESSION["billing"] == true) {
                        $object_expire_dt = '<a href="#" onclick="billingOpen();">' . $la['ACTIVATE'] . '</a>';
                    } else {
                        $object_expire_dt = $row['object_expire_dt'];
                    }
                }
            }

            // set modify buttons
            $modify = '<a href="#" onclick="settingsObjectEdit(\'' . $imei . '\');" title="' . $la['EDIT'] . '"><img src="theme/images/edit.svg" /></a>';
            $modify .= '<a href="#" onclick="settingsObjectDuplicate(\'' . $imei . '\');" title="' . $la['DUPLICATE'] . '"><img src="theme/images/copy.svg" /></a>';
            $modify .= '<a href="#" onclick="settingsObjectClearHistory(\'' . $imei . '\');" title="' . $la['CLEAR_HISTORY'] . '"><img src="theme/images/erase.svg" /></a>';
            $modify .= '<a href="#" onclick="settingsObjectDelete(\'' . $imei . '\');" title="' . $la['DELETE'] . '"><img src="theme/images/remove3.svg" /></a>';
            $modify .= '<a href="#" onclick="settingsObjectsInquiry(\'' . $imei . '\');" title="' . $la['WASL_Inquiry'] . '"><img src="theme/images/search.svg"/></a>';
            $modify .= '<a href="#" onclick="settingsObjectWASLDelete(\'' . $imei . '\',\'' . $ref['referenceKey'] . '\',\'' . $row['referenceKey'] . '\');" title="' . $la['DELETE_FROM_WASL'] . '"><img src="theme/images/remove3.svg" /></a>';

            // set row
            $response->rows[$i]['id'] = $imei;
            $response->rows[$i]['cell'] = [$row['name'], $imei, $group_name, $active, $object_expire_dt, $modify];
            $i++;
        }
    }

    header('Content-type: application/json');
    echo json_encode($response);
    die;
}

if ($post_command === 'delete_custom_icon') {
    $file = $_POST['file'];
    $path = $gsValues['PATH_ROOT'];

    $icon_file = $path . '/' . $file;

    if (!isFilePathValid($icon_file)) {
        die;
    }

    if (is_file($icon_file)) {
        @unlink($icon_file);
    }

    echo 'OK';
    die;
}

if ($post_command === 'delete_all_custom_icons') {
    $filter = $_SESSION['user_id'] . '_';

    $path = $gsValues['PATH_ROOT'] . 'data/user/objects';
    $dh = opendir($path);

    $result = [];

    while (($file = readdir($dh)) !== false) {
        if ($file != '.' && $file != '..' && $file != 'Thumbs.db') {
            if (0 === strpos($file, $filter)) {
                $icon_file = $path . '/' . $file;
                if (is_file($icon_file)) {
                    @unlink($icon_file);
                }
            }
        }
    }

    closedir($dh);

    echo 'OK';
    die;
}
