<?php
$subject = htmlentities($context['subject'] ?? 'نظام الركين للتتبع', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$username = htmlentities($context['user']['username'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$code_verification = htmlentities($context['code']['verification'] ?? '000000', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$code_lifetime = htmlentities($context['code']['lifetime'] ?? '10', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$support_url = htmlentities($context['support_url'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$branding_logo_data_uri = isset($context['branding_logo_data_uri']) && is_string($context['branding_logo_data_uri']) ? $context['branding_logo_data_uri'] : null;
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light only">
    <meta name="supported-color-schemes" content="light only">
    <title><?php echo $subject; ?></title>
    <style type="text/css">
        html, body { margin:0 !important; padding:0 !important; height:100% !important; width:100% !important; }
        * { -ms-text-size-adjust:100%; -webkit-text-size-adjust:100%; }
        div[style*="margin: 16px 0"] { margin:0 !important; }
        table, td { mso-table-lspace:0pt; mso-table-rspace:0pt; }
        table { border-collapse:collapse !important; }
        img { border:0; outline:none; text-decoration:none; -ms-interpolation-mode:bicubic; }
        a { text-decoration:none; }
        .font-base { font-family: -apple-system, Segoe UI, Tahoma, Arial, sans-serif; color:#444444; }
        .wrapper { width:100%; background-color:#ffffff; }
        .outer { width:100%; max-width:600px; margin:0 auto; }
        .header { background:#51396a; color:#ffffff; }
        .header h1 { margin:0; font-size:20px; line-height:24px; font-weight:600; padding:16px 24px; }
        .content { padding:24px 24px 8px 24px; text-align:right; }
        .greeting { font-size:16px; line-height:24px; margin:0 0 12px 0; }
        .info { font-size:14px; line-height:22px; margin:0 0 16px 0; }
        .code-box { background:#f9f7fb; border:1px solid #e6e0ef; border-radius:6px; text-align:center; padding:18px; }
        .code { font-size:28px; letter-spacing:4px; font-weight:700; color:#51396a; font-family: "Courier New", Courier, monospace; display:inline-block; direction:ltr; unicode-bidi:bidi-override; }
        .cta { display:inline-block; background:#fc8230; color:#ffffff !important; border-radius:6px; padding:12px 20px; font-weight:600; }
        .footer { padding:8px 24px 32px 24px; font-size:12px; line-height:18px; color:#777777; text-align:right; }
        .divider { height:1px; background:#eee; margin:24px 0; }
        .motif { height:4px; background: repeating-linear-gradient(90deg, #fc8230, #fc8230 12px, #e6e0ef 12px, #e6e0ef 24px); }
        .breakword,
        a.breakword {
            overflow-wrap:anywhere;
            word-break:break-word;
            word-wrap:break-word;
            -ms-word-break:break-all;
        }
        .truncate-cell { max-width:100%; }
        .footer-logo { margin:0 0 8px 0; line-height:0; }
        @media only screen and (max-width:600px) {
            .content { padding:16px !important; }
            .header h1 { padding:14px 16px !important; font-size:18px !important; }
            .code { font-size:24px !important; letter-spacing:3px !important; }
        }
        .btn a { color:#ffffff !important; }
        :root { color-scheme: light; supported-color-schemes: light; }
    </style>
    <!--[if mso]>
    <style type="text/css">
        .font-base { font-family: Tahoma, Arial, sans-serif !important; }
        .code { font-family: "Courier New", Courier, monospace !important; }
    </style>
    <![endif]-->
</head>
<body class="font-base" style="background:#ffffff;">
<div style="display:none; max-height:0; overflow:hidden; mso-hide:all;">
    رمز التحقق الخاص بك هو <?php echo $code_verification; ?>. ينتهي خلال <?php echo $code_lifetime; ?> ساعات.
</div>
<center class="wrapper" role="article" aria-roledescription="email" lang="ar" dir="rtl">
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%">
        <tr>
            <td align="center">
                <table role="presentation" class="outer" cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr>
                        <td class="header">
                            <h1 class="font-base" style="color:#ffffff;">نظام الركين للتتبع</h1>
                        </td>
                    </tr>
                    <tr>
                        <td class="motif" aria-hidden="true"></td>
                    </tr>
                    <tr>
                        <td class="content font-base">
                            <p class="greeting">مرحباً <?php echo $username; ?>،</p>
                            <p class="info">إليك رمز التحقق الخاص بك:</p>
                            <div class="code-box">
                                <span class="code"><?php echo $code_verification; ?></span>
                            </div>
                            <p class="info" style="margin-top:16px;">هذا الرمز صالح لمدة <?php echo $code_lifetime; ?> ساعات قادمة. يرجى إدخاله في صفحة تسجيل الدخول الخاصة بـ <strong style="color:#51396a;">نظام الركين للتتبع</strong> لإكمال عملية الدخول.</p>
                            <p class="info">نتمنى لك تجربة ممتعة مع <strong style="color:#51396a;">نظام الركين للتتبع</strong>!</p>
                            <p class="info">لأي استفسار، لا تتردد في التواصل مع فريق الدعم عبر <a href="mailto:support@alrakeen.sa">support@alrakeen.sa</a> أو زيارة مركز المساعدة.</p>
                            <div class="divider"></div>
                            <p class="info" style="margin:0;"><strong style="color:#51396a;">مهم:</strong> لا تشارك هذا الرمز مع أي شخص. إذا لم تطلب هذا الرمز، يرجى تجاهل هذه الرسالة.</p>
                            <p class="info" style="margin-top:16px;">أطيب التحيات،<br />فريق <strong style="color:#51396a;">نظام الركين للتتبع</strong>.</p>
                        </td>
                    </tr>
                    <tr>
                        <td class="footer font-base" align="right">
                            <?php if (!empty($branding_logo_data_uri)): ?>
                                <div class="footer-logo" style="text-align:right;">
                                    <img src="<?php echo $branding_logo_data_uri; ?>" alt="شعار الركين" width="120" style="display:inline-block; width:120px; height:auto; max-width:100%;" />
                                </div>
                            <?php endif; ?>
                            <p style="margin:24px 0 0 0; color:#999999;">© <?php echo date('Y'); ?> الركين. جميع الحقوق محفوظة.</p>
                            <p style="margin:8px 0 0 0;">
                                <a href="<?php echo $support_url; ?>" style="color:#fc8230;">هل تحتاج إلى مساعدة؟</a>
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</center>
</body>
</html>
