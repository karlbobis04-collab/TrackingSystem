<?php

session_start();
include('../init.php');
include('fn_common.php');
if (version_compare(PHP_VERSION, '5.5.0', '>=')) {
	include('../tools/email.php');
} else {
	include('../tools/email52.php');
}

loadLanguage($gsValues['LANGUAGE']);

$get_command = isset($_GET['cmd']) ? trim($_GET['cmd']) : null;
$post_command = isset($_POST['cmd']) ? trim($_POST['cmd']) : null;

if ($post_command === 'session_check') {
	checkUserSession();

	if (checkUserSession2() == true) {
		echo 'true';
	} else {
		echo 'false';
	}
	die;
}

if ($post_command === 'login') {
	$username = strtolower($_POST["username"]);
	$username = substr($username, 0, 50);
	$username = str_replace("\\", "", $username);
	$username = str_replace("/", "", $username);
	$username = str_replace("|", "", $username);
	$username = str_replace("(", "", $username);
	$username = str_replace(")", "", $username);
	$username = str_replace("'", "", $username);
	$username = str_replace('"', "", $username);
	$username = str_replace('`', "", $username);

	$password = $_POST["password"];
	$remember_me = $_POST["remember_me"];
	$mobile = $_POST["mobile"];

    $verification_code = isset($_POST['verification_code']) ? trim((string)$_POST['verification_code']) : null;
    if ($verification_code === '' || !ctype_digit($verification_code)) {
        $verification_code = null;
    }

    // check failed logins limit
	$q = "SELECT * FROM `gs_user_failed_logins` WHERE `ip`='" . $_SERVER['REMOTE_ADDR'] . "' AND dt_login > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 MINUTE)";
	$r = mysqli_query($ms, $q);
	$count = mysqli_num_rows($r);

    // $count = 0;
	if ($count >= 5) {
		echo 'ERROR_MANY_FAILED_LOGIN_ATTEMPTS';

		//write log
		writeLog('user_access', 'User login: too many failed login attempts. Username: "' . $username . '"');
	} else {
		$q = "SELECT * FROM `gs_users` WHERE `username`='" . $username . "' AND `password`='" . md5($password) . "' LIMIT 1";
		// $q = "SELECT * FROM `gs_users` WHERE `username`='".$username."' LIMIT 1";
		$r = mysqli_query($ms, $q);

		if ($row = mysqli_fetch_array($r, MYSQLI_ASSOC)) {
			if ($row['active'] == 'true') {

                $verification_ok = false;
                if (!empty($verification_code)) {
                    $sql = "SELECT id, code, attempts, max_attempts, expires_at, used_at
                            FROM user_mfa_verification_codes
                            WHERE user_id = ? AND code = ? AND used_at IS NULL
                            ORDER BY created_at DESC
                            LIMIT 1";
                    $stmt = mysqli_prepare($ms, $sql);
                    $verification_row = null;
                    if ($stmt) {
                        mysqli_stmt_bind_param($stmt, 'is', $row['id'], $verification_code);
                        mysqli_stmt_execute($stmt);
                        $res = mysqli_stmt_get_result($stmt);
                        $verification_row = $res ? mysqli_fetch_assoc($res) : null;
                        mysqli_stmt_close($stmt);
                    }

                    if (empty($verification_row)) {
                        echo 'COMMAND_MFA_VERIFICATION_CODE_NOT_FOUND';
                        exit();
                    }

                    $nowUtc = new DateTimeImmutable('now', new DateTimeZone('UTC'));
                    $expUtc = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $verification_row['expires_at'], new DateTimeZone('UTC'));

                    if ((int)$verification_row['attempts'] >= (int)$verification_row['max_attempts']) {
                        echo 'COMMAND_MFA_VERIFICATION_CODE_TOO_MANY_ATTEMPTS';
                        exit();
                    } else if (!$expUtc || $expUtc <= $nowUtc) {
                        echo 'COMMAND_MFA_VERIFICATION_CODE_EXPIRED';
                        exit();
                    } else {
                        $use = mysqli_prepare($ms, "UPDATE user_mfa_verification_codes SET used_at = UTC_TIMESTAMP() WHERE id = ?");
                        if ($use) {
                            $cid = (int)$verification_row['id'];
                            mysqli_stmt_bind_param($use, 'i', $cid);
                            if (mysqli_stmt_execute($use)) {
                                $verification_ok = true;
                            } else {
                                throw new Exception('Failed to mark verification code as used: ' . mysqli_error($ms));
                            }
                            mysqli_stmt_close($use);
                        } else {
                            throw new Exception('Failed to prepare statement for marking verification code as used: ' . mysqli_error($ms));
                        }
                    }

                    if (!$verification_ok) {
                        $bump = mysqli_prepare($ms, "UPDATE user_mfa_verification_codes SET attempts = attempts + 1 WHERE id = ? AND used_at IS NULL");
                        if ($bump) {
                            $cid = (int)$row['id'];
                            mysqli_stmt_bind_param($bump, 'i', $cid);
                            mysqli_stmt_execute($bump);
                            mysqli_stmt_close($bump);
                        }
                    }
                }

                if (!empty($row['email_confirmed']) && !empty($row['mfa_verify_with_email_enabled']) && !$verification_ok) {
                    $request_ip = $_SERVER['REMOTE_ADDR'] ?? '';
                    $count = mfa_find_requests_attempts_count($request_ip);
                    if ($count >= 5) {
                        echo 'COMMAND_MFA_VERIFICATION_CODE_ERROR_MANY_FAILED_VERIFICATION_RESENDS';
                        exit(0);
                    }
                    send_email_mfa_verification_code($row);
                    echo 'COMMAND_MFA_VERIFICATION_CODE_REQUIRED';
                    exit();
                }

				if ($remember_me == 'true') {
					setUserSessionHash($row['id']);
				}

				// reset session array
				$_SESSION = [];

				setUserSession($row['id']);
				setUserSessionSettings($row['id']);
				setUserSessionCPanel($row['id']);

				if (($gsValues['PAGE_AFTER_LOGIN'] == 'cpanel') && ($_SESSION["cpanel_privileges"] != false)) {
					echo 'LOGIN_CPANEL';
				} else {
					echo 'LOGIN_TRACKING';
				}

				//write log
				writeLog('user_access', 'User login: successful');

                //update user usage
				updateUserUsage($row['id'], 1, false, false, false, false);
			} else {
				echo 'ERROR_ACCOUNT_LOCKED';

				//write log
				writeLog('user_access', 'User login: account locked. Username: "' . $username . '"');
			}
		} else {
			// insert failed login
			$q = "INSERT INTO `gs_user_failed_logins` (`ip`, `dt_login`) VALUES ('" . $_SERVER['REMOTE_ADDR'] . "','" . gmdate("Y-m-d H:i:s") . "')";
			$r = mysqli_query($ms, $q);

			echo 'ERROR_USERNAME_PASSWORD_INCORRECT';

			//write log
			writeLog('user_access', 'User login: unsuccessful. Username: ' . $username);
		}
	}

	die;
}

if ($post_command === 'resend_verification_code') {
    $username = strtolower($_POST["username"]);
    $username = substr($username, 0, 50);
    $username = str_replace("\\", "", $username);
    $username = str_replace("/", "", $username);
    $username = str_replace("|", "", $username);
    $username = str_replace("(", "", $username);
    $username = str_replace(")", "", $username);
    $username = str_replace("'", "", $username);
    $username = str_replace('"', "", $username);
    $username = str_replace('`', "", $username);

    $password = $_POST["password"];

    $request_ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $count = mfa_find_requests_attempts_count($request_ip);

    if ($count >= 5) {
        echo 'COMMAND_MFA_VERIFICATION_CODE_ERROR_MANY_FAILED_VERIFICATION_RESENDS';
        exit(0);
    } else {
        $q = "SELECT * FROM `gs_users` WHERE `username`='" . $username . "' AND `password`='" . md5($password) . "' LIMIT 1";
        // $q = "SELECT * FROM `gs_users` WHERE `username`='".$username."' LIMIT 1";
        $r = mysqli_query($ms, $q);

        if ($row = mysqli_fetch_array($r, MYSQLI_ASSOC)) {
            if ($row['active'] == 'true') {
                if (!empty($row['email_confirmed']) && !empty($row['mfa_verify_with_email_enabled'])) {
                    send_email_mfa_verification_code($row);

                    $q = "INSERT INTO `gs_user_failed_verification_resends` (`request_ip`, `created_at`) VALUES ('" . $request_ip . "','" . gmdate("Y-m-d H:i:s") . "')";
                    $r = mysqli_query($ms, $q);

                    echo 'COMMAND_MFA_VERIFICATION_CODE_RESEND_CODE_SUCCESS';
                    exit();
                } else {
                    echo 'COMMAND_MFA_VERIFICATION_CODE_NOT_ENABLED';
                    exit();
                }
            } else {
                echo 'COMMAND_MFA_VERIFICATION_CODE_ERROR_ACCOUNT_LOCKED';
                exit(0);
            }
        }
    }

    $q = "INSERT INTO `gs_user_failed_verification_resends` (`request_ip`, `created_at`) VALUES ('" . $request_ip . "','" . gmdate("Y-m-d H:i:s") . "')";
    $r = mysqli_query($ms, $q);

    echo 'COMMAND_MFA_VERIFICATION_CODE_RESEND_CODE_FAILED';
    exit(0);
}

if ($post_command === 'logout') {
	//write log
	writeLog('user_access', 'User logout');

	if (isset($_SESSION["user_id"])) {
		deleteUserSessionHash($_SESSION["user_id"]);
	}

	session_unset();
	session_destroy();

	echo $gsValues['URL_LOGIN'];

	die;
}

if ($post_command === 'recover_url') {
	$email = $_POST['email'];
	$token = $_POST['token'];

	if ($email != "") {
		if ($token == $_SESSION["token"]) {
			$email = strtolower($email);

			$q = "SELECT * FROM `gs_user_account_recover` WHERE `email`='" . $email . "' AND dt_recover > DATE_SUB(UTC_TIMESTAMP(), INTERVAL 5 MINUTE)";
			$r = mysqli_query($ms, $q);
			$count = mysqli_num_rows($r);

			if ($count > 0) {
				echo 'ERROR_MANY_LOGIN_RECOVERY_ATTEMPTS';
			} else {
				$q = "SELECT * FROM `gs_users` WHERE `email`='" . $email . "' LIMIT 1";
				$r = mysqli_query($ms, $q);
				$num = mysqli_num_rows($r);

				if ($num > 0) {
					$row = mysqli_fetch_array($r);

					$token = genAccountRecoverToken($email);

					$url_recover = $gsValues['URL_ROOT'] . '/index.php?cmd=recover&token=' . $token;

					$template = getDefaultTemplate('account_recover_url', $gsValues['LANGUAGE']);

					$subject = $template['subject'];
					$message = $template['message'];

					$subject = str_replace("%SERVER_NAME%", $gsValues['NAME'], $subject);
					$subject = str_replace("%URL_RECOVER%", $url_recover, $subject);

					$message = str_replace("%SERVER_NAME%", $gsValues['NAME'], $message);
					$message = str_replace("%URL_RECOVER%", $url_recover, $message);

					if (sendEmail($email, $subject, $message)) {
						// inset token
						$q = "INSERT INTO `gs_user_account_recover` (`token`, `email`, `dt_recover`) VALUES ('" . $token . "','" . $email . "','" . gmdate("Y-m-d H:i:s") . "')";
						$r = mysqli_query($ms, $q);

						echo 'OK';

						//write log
						writeLog('user_access', 'User recover: URL sent. E-mail: ' . $email);
					} else {
						echo 'ERROR_NOT_SENT';
					}
				} else {
					echo 'ERROR_EMAIL_NOT_FOUND';

					//write log
					writeLog('user_access', 'User recover: no such e-mail. E-mail: ' . $email);
				}
			}
		}
	}

	die;
}

if ($post_command === 'recover') {
	$token = $_POST['token'];

	$q = "SELECT * FROM `gs_user_account_recover` WHERE `token`='" . $token . "' LIMIT 1";
	$r = mysqli_query($ms, $q);
	$num = mysqli_num_rows($r);

	if ($num > 0) {
		$row = mysqli_fetch_array($r);

		$email = $row['email'];

		$q = "SELECT * FROM `gs_users` WHERE `email`='" . $email . "' LIMIT 1";
		$r = mysqli_query($ms, $q);
		$num = mysqli_num_rows($r);

		if ($num > 0) {
			$row = mysqli_fetch_array($r);

			$new_password = genAccountPassword();

			$template = getDefaultTemplate('account_recover', $gsValues['LANGUAGE']);

			$subject = $template['subject'];
			$message = $template['message'];

			$subject = str_replace("%SERVER_NAME%", $gsValues['NAME'], $subject);
			$subject = str_replace("%URL_LOGIN%", $gsValues['URL_LOGIN'], $subject);
			$subject = str_replace("%EMAIL%", $email, $subject);
			$subject = str_replace("%USERNAME%", $row['username'], $subject);
			$subject = str_replace("%PASSWORD%", $new_password, $subject);

			$message = str_replace("%SERVER_NAME%", $gsValues['NAME'], $message);
			$message = str_replace("%URL_LOGIN%", $gsValues['URL_LOGIN'], $message);
			$message = str_replace("%EMAIL%", $email, $message);
			$message = str_replace("%USERNAME%", $row['username'], $message);
			$message = str_replace("%PASSWORD%", $new_password, $message);

			if (sendEmail($email, $subject, $message)) {
				$q = "UPDATE gs_users SET password='" . md5($new_password) . "' WHERE email='" . $email . "'";
				$r = mysqli_query($ms, $q);

				$q = "DELETE FROM `gs_user_account_recover` WHERE `token`='" . $token . "'";
				$r = mysqli_query($ms, $q);

				echo 'OK';

				//write log
				writeLog('user_access', 'User recover: successful. E-mail: ' . $email);
			} else {
				echo 'ERROR_NOT_SENT';
			}
		} else {
			echo 'ERROR_EMAIL_NOT_FOUND';

			//write log
			writeLog('user_access', 'User recover: no such e-mail. E-mail: ' . $email);
		}
	} else {
		echo 'ERROR_RECOVER_EXPIRED';
	}

	die;
}

if (($post_command === 'register') && ($gsValues['ALLOW_REGISTRATION'] == "true")) {
	$email = $_POST['email'];
	$token = $_POST['token'];

	if ($email != '') {
		if ($token == @$_SESSION["token"]) {
			$account_expire = $gsValues['ACCOUNT_EXPIRE'];
			$account_expire_dt = '';

			if ($account_expire == 'true') {
				$account_expire_dt = gmdate("Y-m-d", strtotime(gmdate("Y-m-d") . ' + ' . $gsValues['ACCOUNT_EXPIRE_PERIOD'] . ' days'));
			}

			$privileges = [];
			$privileges['type'] = 'user';
			$privileges['map_osm'] = stringToBool($gsValues['USER_MAP_OSM']);
			$privileges['map_bing'] = stringToBool($gsValues['USER_MAP_BING']);
			$privileges['map_google'] = stringToBool($gsValues['USER_MAP_GOOGLE']);
			$privileges['map_google_street_view'] = stringToBool($gsValues['USER_MAP_GOOGLE_STREET_VIEW']);
			$privileges['map_google_traffic'] = stringToBool($gsValues['USER_MAP_GOOGLE_TRAFFIC']);
			$privileges['map_mapbox'] = stringToBool($gsValues['USER_MAP_MAPBOX']);
			$privileges['map_arcgis'] = stringToBool($gsValues['USER_MAP_ARCGIS']);
			$privileges['map_yandex'] = stringToBool($gsValues['USER_MAP_YANDEX']);
			$privileges['kml'] = stringToBool($gsValues['KML']);
			$privileges['dashboard'] = stringToBool($gsValues['DASHBOARD']);
			$privileges['history'] = stringToBool($gsValues['HISTORY']);
			$privileges['reports'] = stringToBool($gsValues['REPORTS']);
			$privileges['tachograph'] = stringToBool($gsValues['TACHOGRAPH']);
			$privileges['tasks'] = stringToBool($gsValues['TASKS']);
			$privileges['rilogbook'] = stringToBool($gsValues['RILOGBOOK']);
			$privileges['dtc'] = stringToBool($gsValues['DTC']);
			$privileges['maintenance'] = stringToBool($gsValues['MAINTENANCE']);
			$privileges['expenses'] = stringToBool($gsValues['EXPENSES']);
			$privileges['object_control'] = stringToBool($gsValues['OBJECT_CONTROL']);
			$privileges['image_gallery'] = stringToBool($gsValues['IMAGE_GALLERY']);
			$privileges['chat'] = stringToBool($gsValues['CHAT']);
			$privileges['subaccounts'] = stringToBool($gsValues['SUBACCOUNTS']);
			$privileges = json_encode($privileges);

			$result = addUser('true', 'true', $account_expire, $account_expire_dt, $privileges, '', $email, $email, '', $gsValues['OBJ_ADD'], $gsValues['OBJ_LIMIT'], $gsValues['OBJ_LIMIT_NUM'], $gsValues['OBJ_DAYS'], $gsValues['OBJ_DAYS_NUM'], $gsValues['OBJ_EDIT'], $gsValues['OBJ_DELETE'], $gsValues['OBJ_HISTORY_CLEAR']);

			echo $result;
		}
	}

	die;
}
