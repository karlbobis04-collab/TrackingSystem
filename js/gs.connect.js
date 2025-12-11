var la = [];

function notifyDialog(text)
{
	document.getElementById('dialog_notify_text').innerHTML = text;

	$('#dialog_notify').dialog('open');
}

function getUrlVars()
{
	var vars = {};
	var parts = window.location.href.replace(/[?&]+([^=&]+)=([^&]*)/gi, function(m,key,value) {
		vars[key] = value;
	});
	return vars;
}

function initGui()
{
	$("#dialog_notify").dialog({
		autoOpen: false,
		width: "auto",
		height: "auto",
		minHeight: "auto",
		modal: true,
		resizable: false,
		draggable: false,
		dialogClass: 'dialog-notify-titlebar'
	});

	$(".custom-checkbox").click(function() {
		$(this).toggleClass('checked')
	});

	$(".select").multipleSelect({single: true});
}

function connectLoad()
{
	loadLanguage(function(response){});

	initGui();

	var cookie = getCookie("gs_language");
	if (cookie!=null && cookie!="")
  	{
		document.getElementById("system_language").value = cookie;
		$("#system_language").multipleSelect('refresh');
	}

	if (getUrlVars()["cmd"] == "recover")
	{
		if (getUrlVars()['token'] != undefined)
		{
			var token = getUrlVars()['token'];
			connectRecover(token);
        }
	}

	document.getElementById("username").focus();
	document.getElementById("loading_panel").style.display = "none";
}

function connectServer()
{
	var server = document.getElementById("server").value;
	window.open (server,'_self',false);
}

function connectLogin()
{
	let username = document.getElementById("username").value;
    let password = document.getElementById("password").value;
    let remember_me = document.getElementById("remember_me").checked;

    let verificationInput = document.getElementById("verification_code");
    let verification_code = verificationInput ? verificationInput.value.trim() : '';

    if ((username == '') || (password == ''))
	{
		return;
	}

    let isVerificationVisible = verificationInput && $(verificationInput).is(':visible');
    if (isVerificationVisible) {
        let isNumeric = /^\d+$/.test(verification_code);
        if (verification_code === '' || !isNumeric) {
            notifyDialog(la['CONNECT_ERROR_MESSAGE_VERIFICATION_CODE_MALFORMED']);
            return;
        }
    }

    let data = {
		cmd: 'login',
		username: username,
		password: password,
		remember_me: remember_me,
        verification_code: verification_code,
		mobile: 'false'
	};

	jQuery.ajax({
		type: "POST",
		url: "func/fn_connect.php",
		data: data,
		success: function(result)
		{
			if (result == 'LOGIN_TRACKING')
			{
				window.open ('tracking.php','_self',false);
			}
			else if (result == 'LOGIN_CPANEL')
			{
				window.open ('cpanel.php','_self',false);
			}
			else if (result == 'ERROR_USERNAME_PASSWORD_INCORRECT')
			{
				notifyDialog(la['USERNAME_OR_PASSWORD_INCORRECT']);
			}
			else if (result == 'ERROR_ACCOUNT_LOCKED')
			{
				notifyDialog(la['THIS_ACCOUNT_IS_LOCKED']);
			}
			else if (result == 'ERROR_MANY_FAILED_LOGIN_ATTEMPTS')
			{
				notifyDialog(la['TOO_MANY_FAILED_LOGIN_ATTEMPTS']);
			}
            else if (result == 'COMMAND_MFA_VERIFICATION_CODE_REQUIRED')
            {
                const $username = $('#connect .connect-username');
                const $password = $('#connect .connect-password');
                const $verification = $('#connect .connect-verification-code');

                $username.hide();
                $password.hide();
                $verification.show();

                const $legend = $verification.find('.verification-legend');
                const $countdown = $verification.find('.verification-countdown');
                const $action = $verification.find('.verification-action');

                $legend.show();
                $action.hide();
                $countdown.show();

                const prevTimer = $verification.data('vcTimerId');
                if (prevTimer) {
                    clearInterval(prevTimer);
                }

                let remaining = 60;
                const labelTpl = $countdown.data('countdown-label') || '{{ seconds }}';

                const render = () => {
                    const text = labelTpl.replace(/\{\{\s*seconds\s*\}\}/g, remaining);
                    $countdown.html('<strong>' + text + '</strong>');
                };

                render();

                const timerId = setInterval(() => {
                    remaining -= 1;
                    if (remaining <= 0) {
                        clearInterval(timerId);
                        $verification.removeData('vcTimerId');
                        $countdown.hide();
                        $action.show();
                        return;
                    }
                    render();
                }, 1000);

                $verification.data('vcTimerId', timerId);
            } else if (result == 'COMMAND_MFA_VERIFICATION_CODE_NOT_FOUND') {
                notifyDialog(la['CONNECT_ERROR_MESSAGE_MFA_VERIFICATION_CODE_NOT_FOUND']);
            } else if (result == 'COMMAND_MFA_VERIFICATION_CODE_TOO_MANY_ATTEMPTS') {
                notifyDialog(la['CONNECT_ERROR_MFA_VERIFICATION_CODE_TOO_MANY_ATTEMPTS']);
            } else if (result == 'COMMAND_MFA_VERIFICATION_CODE_EXPIRED') {
                notifyDialog(la['CONNECT_ERROR_MFA_VERIFICATION_CODE_EXPIRED']);
            } else if (result == 'COMMAND_MFA_VERIFICATION_CODE_ERROR_MANY_FAILED_VERIFICATION_RESENDS') {
                notifyDialog(la['CONNECT_ERROR_MFA_VERIFICATION_CODE_ERROR_MANY_FAILED_VERIFICATION_RESENDS']);
            }
		}
	});
}

function resendVerificationCode() {
    var username = document.getElementById("username").value;
    var password = document.getElementById("password").value;

    if (username === '' || password === '') {
        return;
    }

    const $verification = $('#connect .connect-verification-code');
    const $legend = $verification.find('.verification-legend');
    const $countdown = $verification.find('.verification-countdown');
    const $action = $verification.find('.verification-action');

    const startCountdown = () => {
        $legend.show();
        $action.hide();
        $countdown.show();

        const prevTimer = $verification.data('vcTimerId');
        if (prevTimer) clearInterval(prevTimer);

        let remaining = 60;
        const labelTpl = $countdown.data('countdown-label') || '{{ seconds }}';

        const render = () => {
            const text = labelTpl.replace(/\{\{\s*seconds\s*\}\}/g, remaining);
            $countdown.html('<strong>' + text + '</strong>');
        };

        render();

        const timerId = setInterval(() => {
            remaining -= 1;
            if (remaining <= 0) {
                clearInterval(timerId);
                $verification.removeData('vcTimerId');
                $countdown.hide();
                $action.show();
                return;
            }
            render();
        }, 1000);

        $verification.data('vcTimerId', timerId);
    };

    startCountdown();

    var data = {
        cmd: 'resend_verification_code',
        username: username,
        password: password
    };

    jQuery.ajax({
        type: "POST",
        url: "func/fn_connect.php",
        data: data,
        success: function (result) {
            if (result === 'COMMAND_MFA_VERIFICATION_CODE_RESEND_CODE_SUCCESS') {
                notifyDialog(la['CONNECT_ERROR_MFA_VERIFICATION_CODE_RESEND_CODE_SUCCESS']);
            } else if (result === 'COMMAND_MFA_VERIFICATION_CODE_RESEND_CODE_FAILED') {
                notifyDialog(la['CONNECT_ERROR_VERIFICATION_CODE_RESEND_CODE_FAILED']);
                const t = $verification.data('vcTimerId');
                if (t) clearInterval(t);
                $verification.removeData('vcTimerId');
                $countdown.hide();
                $action.show();
            } else if (result === 'COMMAND_MFA_VERIFICATION_CODE_ERROR_MANY_FAILED_VERIFICATION_RESENDS') {
                notifyDialog(la['CONNECT_ERROR_MFA_VERIFICATION_CODE_ERROR_MANY_FAILED_VERIFICATION_RESENDS']);
            } else if (result === 'COMMAND_MFA_VERIFICATION_CODE_NOT_ENABLED') {
                notifyDialog(la['CONNECT_ERROR_MFA_VERIFICATION_CODE_NOT_ENABLED']);
                const t = $verification.data('vcTimerId');
                if (t) clearInterval(t);
                $verification.removeData('vcTimerId');
                $countdown.hide();
                $action.show();
            } else if (result === 'COMMAND_MFA_VERIFICATION_CODE_ERROR_ACCOUNT_LOCKED') {
                notifyDialog(la['CONNECT_ERROR_MFA_VERIFICATION_CODE_ERROR_ACCOUNT_LOCKED']);
                const t = $verification.data('vcTimerId');
                if (t) clearInterval(t);
                $verification.removeData('vcTimerId');
                $countdown.hide();
                $action.show();
            } else {
                const t = $verification.data('vcTimerId');
                if (t) clearInterval(t);
                $verification.removeData('vcTimerId');
                $countdown.hide();
                $action.show();
                notifyDialog(result || 'Unexpected server response.');
            }
        },
        error: function () {
            const t = $verification.data('vcTimerId');
            if (t) clearInterval(t);
            $verification.removeData('vcTimerId');
            $countdown.hide();
            $action.show();
            notifyDialog(la['ERROR']);
        }
    });
}

function connectRecoverURL()
{
	var email = document.getElementById("rec_email").value;
	var token = document.getElementById("rec_token").value;

	if(!isEmailValid(email))
	{
		notifyDialog(la['THIS_EMAIL_IS_NOT_VALID']);
		return;
	}

	var data = {
		cmd: 'recover_url',
		email: email,
		token: token
	};

	jQuery.ajax({
		type: "POST",
		url: "func/fn_connect.php",
		data: data,
		success: function(result)
		{
			if (result == 'OK')
			{
					notifyDialog(la['RECOVERY_LINK_SENT'] + ' ' + la['PLEASE_CHECK_YOUR_EMAIL']);
			}
			else if (result == 'ERROR_NOT_SENT')
			{
					notifyDialog(la['CANT_SEND_EMAIL'] + ' ' + la['CONTACT_ADMINISTRATOR']);
			}
			else if (result == 'ERROR_EMAIL_NOT_FOUND')
			{
					notifyDialog(la['THIS_EMAIL_IS_NOT_REGISTERED']);
			}
			else if (result == 'ERROR_MANY_LOGIN_RECOVERY_ATTEMPTS')
			{
					notifyDialog(la['TOO_MANY_LOGIN_RECOVERY_ATTEMPTS']);
			}
		}
	});
}

function connectRecover(token)
{
	var data = {
		cmd: 'recover',
		token: token
	};

	jQuery.ajax({
		type: "POST",
		url: "func/fn_connect.php",
		data: data,
		success: function(result)
		{
		    if (result == 'OK')
			{
				notifyDialog(la['USERNAME_PASSWORD_SENT'] + ' ' + la['PLEASE_CHECK_YOUR_EMAIL']);
            }
			else if (result == 'ERROR_NOT_SENT')
			{
				notifyDialog(la['CANT_SEND_EMAIL'] + ' ' + la['PLEASE_CHECK_SERVER_EMAIL_SMTP_SETTINGS']);
			}
			else if (result == 'ERROR_EMAIL_NOT_FOUND')
			{
				notifyDialog(la['THIS_EMAIL_IS_NOT_REGISTERED']);
            }
			else if (result == 'ERROR_RECOVER_EXPIRED')
			{
				notifyDialog(la['RECOVERY_LINK_EXPIRED']);
            }
		}
	});
}

function connectRegister()
{
	var email = document.getElementById("reg_email").value;
	var token = document.getElementById("reg_token").value;

	if(!isEmailValid(email))
	{
		notifyDialog(la['THIS_EMAIL_IS_NOT_VALID']);
		return;
	}

	var data = {
		cmd: 'register',
		email: email,
		token: token
	};

	jQuery.ajax({
		type: "POST",
		url: "func/fn_connect.php",
		data: data,
		success: function(result)
		{
			if (result == 'OK')
			{
				notifyDialog(la['REGISTRATION_SUCCESSFUL'] + ' ' + la['PLEASE_CHECK_YOUR_EMAIL']);
            }
			else if (result == 'ERROR_EMAIL_EXISTS')
			{
				notifyDialog(la['THIS_EMAIL_ALREADY_EXISTS']);
			}
			else if (result == 'ERROR_NOT_SENT')
			{
				notifyDialog(la['CANT_SEND_EMAIL'] + ' ' + la['PLEASE_CHECK_SERVER_EMAIL_SMTP_SETTINGS']);
			}
		}
	});
}

function connectLogout()
{
	var data = {
		cmd: 'logout'
	};

	jQuery.ajax({
		type: "POST",
		url: "func/fn_connect.php",
		data: data,
		success: function(result)
		{
			window.open (result,'_self',false);
		}
	});
}
