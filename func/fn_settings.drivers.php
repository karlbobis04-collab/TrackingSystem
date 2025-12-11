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

if ($post_command === 'delete_object_driver') {
    $driver_id = $_POST["driver_id"];

    $q = "SELECT * FROM `gs_user_object_drivers` WHERE `driver_id`='" . $driver_id . "'";
    $r = mysqli_query($ms, $q);
    $row = mysqli_fetch_array($r);

    $img_file = $gsValues['PATH_ROOT'] . 'data/user/drivers/' . $row['driver_img_file'];
    if (is_file($img_file)) {
        @unlink($img_file);
    }

    $q = "DELETE FROM `gs_user_object_drivers` WHERE `driver_id`='" . $driver_id . "'";
    $r = mysqli_query($ms, $q);

    // reset driver_id in objects
    $q = "UPDATE `gs_user_objects` SET `driver_id`='0' WHERE `driver_id`='" . $driver_id . "'";
    $r = mysqli_query($ms, $q);

    echo 'OK';
    die;
}

if ($post_command === 'delete_selected_object_drivers') {
    $items = $_POST["items"];

    for ($i = 0; $i < count($items); ++$i) {
        $item = $items[$i];

        $q = "SELECT * FROM `gs_user_object_drivers` WHERE `driver_id`='" . $item . "' AND `user_id`='" . $user_id . "'";
        $r = mysqli_query($ms, $q);
        $row = mysqli_fetch_array($r);

        $img_file = $gsValues['PATH_ROOT'] . 'data/user/drivers/' . $row['driver_img_file'];
        if (is_file($img_file)) {
            @unlink($img_file);
        }

        $q = "DELETE FROM `gs_user_object_drivers` WHERE `driver_id`='" . $item . "' AND `user_id`='" . $user_id . "'";
        $r = mysqli_query($ms, $q);

        // reset driver_id in objects
        $q = "UPDATE `gs_user_objects` SET `driver_id`='0' WHERE `driver_id`='" . $item . "'";
        $r = mysqli_query($ms, $q);
    }

    echo 'OK';
    die;
}

if ($post_command === 'save_object_driver') {
    $q = "SELECT * FROM `gs_users` WHERE `id`='" . $user_id . "'";
    $r = mysqli_query($ms, $q);
    $row = mysqli_fetch_array($r);

    $reference = $row['referenceKey'];

    $driver_id = $_POST["driver_id"];
    $driver_name = $_POST["driver_name"];
    $driver_assign_id = strtoupper($_POST["driver_assign_id"]);
    $driver_idn = $_POST["driver_idn"];
    $driver_address = $_POST["driver_address"];
    $driver_phone = $_POST["driver_phone"];
    $driver_email = $_POST["driver_email"];
    $driver_dateOfBirthHijri = !empty($_POST["driver_dateOfBirthHijri"]) ? $_POST["driver_dateOfBirthHijri"] : null;
    $driver_desc = $_POST["driver_desc"];
    $send_data = !empty($_POST["send_data"]) ? $_POST["send_data"] : null;
    $driver_img_file = $_POST["driver_img_file"];

    if ($driver_img_file == 'false') {
        $driver_img_file = '';
    }

    if ($driver_img_file == 'delete') {
        $driver_img_file = '';

        if ($driver_id != 'false') {
            $q = "SELECT * FROM `gs_user_object_drivers` WHERE `driver_id`='" . $driver_id . "'";
            $r = mysqli_query($ms, $q);
            $row = mysqli_fetch_array($r);

            $img_file = $gsValues['PATH_ROOT'] . 'data/user/drivers/' . $row['driver_img_file'];
            if (is_file($img_file)) {
                @unlink($img_file);
            }

            $q = "UPDATE `gs_user_object_drivers` SET `driver_img_file`='' WHERE `driver_id`='" . $driver_id . "'";
            $r = mysqli_query($ms, $q);
        }
    }

    if ($driver_img_file == 'true') {
        $driver_img_file = $user_id . '_' . md5(gmdate("Y-m-d H:i:s")) . '.png';

        $file_temp = $gsValues['PATH_ROOT'] . 'data/user/drivers/' . $user_id . '_temp.png';
        $file_new = $gsValues['PATH_ROOT'] . 'data/user/drivers/' . $driver_img_file;

        if (is_file($file_temp)) {
            rename($file_temp, $file_new);
        }

        if ($driver_id != 'false') {
            $q = "SELECT * FROM `gs_user_object_drivers` WHERE `driver_id`='" . $driver_id . "'";
            $r = mysqli_query($ms, $q);
            $row = mysqli_fetch_array($r);

            $img_file = $gsValues['PATH_ROOT'] . 'data/user/drivers/' . $row['driver_img_file'];
            if (is_file($img_file)) {
                @unlink($img_file);
            }

            $q = "UPDATE `gs_user_object_drivers` SET `driver_img_file`='" . $driver_img_file . "' WHERE `driver_id`='" . $driver_id . "'";
            $r = mysqli_query($ms, $q);
        }
    }


    if ($driver_id == 'false') {
        $result = '';
        if ($send_data == 'true') {
            $curl = curl_init();

            curl_setopt_array($curl, [
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_SSL_VERIFYPEER => 0,
                CURLOPT_URL => 'https://wasl.tga.gov.sa/api/tracking/v1/operating-companies/' . $reference . '/drivers',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => '{
                    "identityNumber": "' . $driver_idn . '", 
                    "dateOfBirthHijri": "' . $driver_dateOfBirthHijri . '", 
                    "mobileNumber": "' . $driver_phone . '"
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
            $wasl_rep = json_decode($response);

            //$wasl_refrence = $wasl_rep->result->referenceKey;

            if (isset($wasl_rep->resultCode)) {
                $result = $wasl_rep->resultCode;
            } else {
                $result = $response;
            }

            // echo $response;
            //echo "responsewasl";
            if ($result == 'success') {

                $q = "INSERT INTO `gs_user_object_drivers`(	`user_id`,
									`driver_name`,
									`driver_assign_id`,
									`driver_idn`,
									`driver_address`,
									`driver_phone`,
									`driver_email`,
									`driver_dateOfBirthHijri`,
									`driver_desc`,
									`driver_img_file`)
									VALUES
									('" . $user_id . "',
									 '" . $driver_name . "',
									 '" . $driver_assign_id . "',
									 '" . $driver_idn . "',
									 '" . $driver_address . "',
									 '" . $driver_phone . "',
									 '" . $driver_email . "',
									 '" . $driver_dateOfBirthHijri . "',
									 '" . $driver_desc . "',
									 '" . $driver_img_file . "')";

                $r = mysqli_query($ms, $q);
                //echo $q;
                //	echo "testing";
                // $response = 'OK';

                if (isset($wasl_rep)) {
                    $tid = $wasl_rep->result->referenceKey;
                    $q2 = "UPDATE gs_user_object_drivers SET referenceKey='" . $tid . "' WHERE driver_id='" . $driver_id . "'";
                    mysqli_query($ms, $q2);
                    //$response = $wasl_rc;

                }

                //	$result = $response;
                echo 'OK';
            } else {
                if ($result == 'driver_not_found') {
                    echo 'driver_not_found';
                } else if ($result == 'duplicate') {
                    echo 'duplicate';
                } else if ($result == 'wrong_id_or_date_of_birth') {
                    echo 'wrong_id_or_date_of_birth';
                } else {
                    echo $response;
                }


            }

        } else {
            $q = "INSERT INTO `gs_user_object_drivers`(	`user_id`,
									`driver_name`,
									`driver_assign_id`,
									`driver_idn`,
									`driver_address`,
									`driver_phone`,
									`driver_email`,
									`driver_dateOfBirthHijri`,
									`driver_desc`,
									`driver_img_file`)
									VALUES
									('" . $user_id . "',
									 '" . $driver_name . "',
									 '" . $driver_assign_id . "',
									 '" . $driver_idn . "',
									 '" . $driver_address . "',
									 '" . $driver_phone . "',
									 '" . $driver_email . "',
									 '" . $driver_dateOfBirthHijri . "',
									 '" . $driver_desc . "',
									 '" . $driver_img_file . "')";

            $r = mysqli_query($ms, $q);
            echo 'OK';
        }

    } else {
        $result = '';
        if ($send_data == 'true') {

            $curl = curl_init();

            curl_setopt_array($curl, [
                CURLOPT_SSL_VERIFYHOST => 0,
                CURLOPT_SSL_VERIFYPEER => 0,
                CURLOPT_URL => 'https://wasl.tga.gov.sa/api/tracking/v1/operating-companies/' . $reference . '/drivers',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => '{
                    "identityNumber": "' . $driver_idn . '", 
                    "dateOfBirthHijri": "' . $driver_dateOfBirthHijri . '", 
                    "mobileNumber": "' . $driver_phone . '"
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
            $wasl_rep = json_decode($response);

            //$wasl_refrence = $wasl_rep->result->referenceKey;
            // $wasl_refrence = $wasl_rep->resultCode;

            if (isset($wasl_rep->resultCode)) {
                $result = $wasl_rep->resultCode;
            } else {
                $result = $response;
                //echo $response;
            }

            // echo $response;
            //echo "responsewasl";


            if ($result == 'success') {

                $q = "UPDATE `gs_user_object_drivers` SET  	`driver_name`='" . $driver_name . "',
    									`driver_assign_id`='" . $driver_assign_id . "',
    									`driver_idn`='" . $driver_idn . "',
    									`driver_address`='" . $driver_address . "',
    									`driver_phone`='" . $driver_phone . "',
    									`driver_email`='" . $driver_email . "',
    									`driver_dateOfBirthHijri`='" . $driver_dateOfBirthHijri . "',
    									`driver_desc`='" . $driver_desc . "'
    									WHERE `driver_id`='" . $driver_id . "'";


                $r = mysqli_query($ms, $q);

                if (isset($wasl_rep)) {
                    //echo $driver_id;
                    $tid = $wasl_rep->result->referenceKey;
                    $q2 = "UPDATE `gs_user_object_drivers` SET `referenceKey`='" . $tid . "' WHERE `driver_id`='" . $driver_id . "'";
                    mysqli_query($ms, $q2);
                    //$response = $wasl_rc;
                    //echo $response;

                }

                //	$result = $response;
                echo 'OK';
            } else {
                if ($result == 'driver_not_found') {
                    echo 'driver_not_found';
                } else if ($result == 'duplicate') {
                    echo 'duplicate';
                } else if ($result == 'wrong_id_or_date_of_birth') {
                    echo 'wrong_id_or_date_of_birth';
                } else {
                    echo $response;
                }

            }
        } else {
            $q = "UPDATE `gs_user_object_drivers` SET  	`driver_name`='" . $driver_name . "',
    									`driver_assign_id`='" . $driver_assign_id . "',
    									`driver_idn`='" . $driver_idn . "',
    									`driver_address`='" . $driver_address . "',
    									`driver_phone`='" . $driver_phone . "',
    									`driver_email`='" . $driver_email . "',
    									`driver_dateOfBirthHijri`='" . $driver_dateOfBirthHijri . "',
    									`driver_desc`='" . $driver_desc . "'
    									WHERE `driver_id`='" . $driver_id . "'";


            $r = mysqli_query($ms, $q);
            echo 'OK';
        }
    }


    die;
}

if ($post_command === 'inquiry_driver') {
    $identityNumber = $_POST["identityNumber"];

    $curl = curl_init();

    curl_setopt_array($curl, [
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_URL => 'https://wasl.tga.gov.sa/api/tracking/v1/drivers?identityNumber=' . $identityNumber . '',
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
            echo "Response: " . $data->resultCode . "\n";
        }
        // cURL executed successfully
        //print_r(curl_getinfo($curl));
        // will display the page contents i.e its html.
    }
    curl_close($curl);


}
if ($post_command === 'edit_driver_api') {
    $q = "SELECT * FROM `gs_users` WHERE `id`='" . $user_id . "'";
    $r = mysqli_query($ms, $q);
    $row = mysqli_fetch_array($r);

    $reference = $row['referenceKey'];

    $identityNumber = $_POST["identityNumber"];
    $driver_phone = $_POST["driver_phone"];
    $driver_email = $_POST["driver_email"];

    $curl = curl_init();

    curl_setopt_array($curl, [
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_URL => 'https://wasl.tga.gov.sa/api/tracking/v1/operating-companies/' . $reference . '/drivers',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'PUT',
        CURLOPT_POSTFIELDS => '{
                "identityNumber": "' . $identityNumber . '", 
                "mobileNumber": "' . $driver_phone . '", 
                "email": "' . $driver_email . '"
                }',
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
        //  echo $data->referenceKey;

        if (isset($data->referenceKey)) {
            echo "Refrence Key: " . $data->referenceKey . "\n" . "RegistrationTime: " . $response . "\n";
        } else {
            echo "Response: " . $data->resultCode . "\n";
        }
        // cURL executed successfully
        //print_r(curl_getinfo($curl));
        // will display the page contents i.e its html.
    }
    curl_close($curl);


}

if ($post_command === 'delete_wasl_driver') {

    $referenceKey = $_POST["referenceKey"];
    $referenceKeyV = $_POST["referenceKeyV"];
    //echo $referenceKey;
    // echo $referenceKeyV;

    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_SSL_VERIFYPEER => 0,
        CURLOPT_URL => 'https://wasl.tga.gov.sa/api/tracking/v1/operationCompany/' . $referenceKey . '/driver/' . $referenceKeyV . '',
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


        // cURL executed successfully
        //print_r(curl_getinfo($curl));
        // will display the page contents i.e its html.
    }
    curl_close($curl);
    $data = json_decode($response);

    //echo $data->resultCode;
    echo $response;


    //echo 'OK';
    die;
}

if ($get_command === 'load_object_driver_list') {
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

    $q = "SELECT * FROM `gs_user_object_drivers` WHERE `user_id`='" . $user_id . "'";

    if ($search != '') {
        $q .= " AND (UPPER(`driver_name`) LIKE '%$search%')";
    }

    $r = mysqli_query($ms, $q);
    $count = mysqli_num_rows($r);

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
            $driver_id = $row['driver_id'];
            $driver_name = $row['driver_name'];
            $driver_idn = $row["driver_idn"];
            $driver_desc = $row['driver_desc'];

            // set modify buttons
            $modify = '<a href="#" onclick="settingsObjectDriverProperties(\'' . $driver_id . '\');"  title="' . $la['EDIT'] . '"><img src="theme/images/edit.svg" /></a>';
            $modify .= '<a href="#" onclick="settingsObjectDriverDelete(\'' . $driver_id . '\');"  title="' . $la['DELETE'] . '"><img src="theme/images/remove3.svg" /></a>';
            $modify .= '<a href="#" onclick="settingsObjectDriverInquiry(\'' . $driver_id . '\');" title="' . $la['Inquiry'] . '"><img src="theme/images/search.svg"/></a>';
            $modify .= '<a href="#" onclick="settingsObjectDriverDeleteWASL(\'' . $driver_id . '\',\'' . $ref['referenceKey'] . '\',\'' . $row['referenceKey'] . '\');"  title="' . $la['DELETE_WASL'] . '"><img src="theme/images/remove3.svg" /></a>';
            // set row
            $response->rows[$i]['id'] = $driver_id;
            $response->rows[$i]['cell'] = [$driver_name, $driver_idn, $driver_desc, $modify];
            $i++;
        }
    }

    header('Content-type: application/json');
    echo json_encode($response);
    die;
}

if ($post_command === 'load_object_driver_data') {
    $q = "SELECT * FROM `gs_user_object_drivers` WHERE `user_id`='" . $user_id . "' ORDER BY `driver_name` ASC";
    $r = mysqli_query($ms, $q);

    $result = [];

    while ($row = mysqli_fetch_array($r)) {
        $driver_id = $row['driver_id'];
        $result[$driver_id] = ['name' => $row['driver_name'],
            'assign_id' => $row['driver_assign_id'],
            'idn' => $row['driver_idn'],
            'address' => $row['driver_address'],
            'phone' => $row['driver_phone'],
            'email' => $row['driver_email'],
            'desc' => $row['driver_desc'],
            'dateOfBirthHijri' => $row['driver_dateOfBirthHijri'],
            'img' => $row['driver_img_file'],
        ];
    }
    echo json_encode($result);
    die;
}
