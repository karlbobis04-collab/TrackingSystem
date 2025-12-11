<?php
$language = !empty($_GET['language']) && in_array($_GET['language'], ['english', 'arabic'], true) ? $_GET['language'] : 'english';
$isArabic = ($language === 'arabic');

$t = [
    'english' => [
        'title' => 'Email Verification Successful',
        'subtitle' => 'Your email address has been verified.',
        'desc' => 'Thank you for confirming your email. Your account is now fully activated and you can continue using Alrakeen services.',
        'tips_title' => 'What’s next?',
        'tips_1' => 'You can safely close this page or proceed to the dashboard.',
        'tips_2' => 'Make sure your profile information is up to date.',
        'tips_3' => 'Need assistance? Our support team is here to help.',
        'contact' => 'Contact support',
        'email' => 'support@alrakeen.sa',
        'primary_action' => 'Go to dashboard',
        'secondary_action' => 'Back to homepage',
    ],
    'arabic' => [
        'title' => 'تم التحقق من البريد الإلكتروني بنجاح',
        'subtitle' => 'تم التحقق من عنوان بريدك الإلكتروني.',
        'desc' => 'شكراً لتأكيد بريدك الإلكتروني. تم تفعيل حسابك ويمكنك متابعة استخدام خدمات الركين.',
        'tips_title' => 'ماذا بعد؟',
        'tips_1' => 'يمكنك إغلاق هذه الصفحة بأمان أو الانتقال إلى لوحة التحكم.',
        'tips_2' => 'تأكد من تحديث معلومات ملفك الشخصي.',
        'tips_3' => 'تحتاج إلى مساعدة؟ فريق الدعم جاهز لخدمتك.',
        'contact' => 'التواصل مع الدعم',
        'email' => 'support@alrakeen.sa',
        'primary_action' => 'الانتقال إلى لوحة التحكم',
        'secondary_action' => 'العودة إلى الصفحة الرئيسية',
    ],
];

$tr = $t[$isArabic ? 'arabic' : 'english'];
?>
<!DOCTYPE html>
<html lang="<?php echo $isArabic ? 'ar' : 'en'; ?>" dir="<?php echo $isArabic ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php echo htmlspecialchars($tr['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></title>
    <style>
        :root {
            --primary: #51396a;
            --accent:  #fc8230;
            --text:    #444444;
            --card-bg: rgba(255,255,255,0.92);
        }

        html, body {
            height: 100%;
            margin: 0;
        }

        body {
            font-family: -apple-system, Segoe UI, Tahoma, Arial, sans-serif;
            color: var(--text);
            background:
                    linear-gradient(0deg, rgba(0,0,0,0.2), rgba(0,0,0,0.2)),
                    center / cover no-repeat url('img/login-background.jpg');
            background-attachment: fixed;
        }

        .page {
            min-height: 100%;
            display: grid;
            grid-template-rows: 1fr auto;
            align-items: center;
            justify-items: center;
            padding: 24px;
            box-sizing: border-box;
        }

        .card {
            width: 100%;
            max-width: 560px;
            background: var(--card-bg);
            border-radius: 14px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.25);
            backdrop-filter: blur(2px);
            -webkit-backdrop-filter: blur(2px);
            overflow: hidden;
        }

        .card-header {
            background: var(--primary);
            color: #ffffff;
            padding: 16px 20px;
            font-size: 18px;
            font-weight: 600;
            text-align: <?php echo $isArabic ? 'right' : 'left'; ?>;
        }

        .card-body {
            padding: 20px 20px 12px 20px;
        }

        .subtitle {
            margin: 0 0 6px 0;
            font-size: 16px;
            color: var(--primary);
            font-weight: 600;
        }

        .desc {
            margin: 0 0 16px 0;
            line-height: 1.7;
            font-size: 14px;
        }

        .tips-title {
            margin: 12px 0 6px 0;
            font-size: 14px;
            color: var(--primary);
            font-weight: 700;
        }

        .tips {
            margin: 0 0 10px 0;
            padding-<?php echo $isArabic ? 'right' : 'left'; ?>: 18px;
            line-height: 1.7;
            font-size: 13px;
        }

        .tips li {
            margin: 6px 0;
        }

        .support {
            border-top: 1px solid rgba(0,0,0,0.08);
            margin-top: 12px;
            padding-top: 12px;
            font-size: 13px;
        }

        .support a {
            color: var(--accent);
            text-decoration: none;
        }

        .actions {
            padding: 0 20px 20px 20px;
            display: flex;
            gap: 10px;
            flex-direction: <?php echo $isArabic ? 'row-reverse' : 'row'; ?>;
            justify-content: <?php echo $isArabic ? 'flex-start' : 'flex-end'; ?>;
        }

        .btn {
            background: var(--accent);
            color: #ffffff;
            border: none;
            border-radius: 8px;
            padding: 10px 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .btn.secondary {
            background: transparent;
            color: var(--primary);
            border: 1px solid var(--primary);
        }

        .footer {
            color: rgba(255,255,255,0.9);
            font-size: 12px;
            padding: 10px 0;
            text-align: center;
        }

        @media (max-width: 480px) {
            .card { max-width: 94vw; }
            .card-header { font-size: 16px; }
        }
    </style>
</head>
<body>
<div class="page">
    <main class="card" role="main" aria-labelledby="title">
        <div class="card-header" id="title"><?php echo htmlspecialchars($tr['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
        <div class="card-body">
            <p class="subtitle"><?php echo htmlspecialchars($tr['subtitle'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></p>
            <p class="desc"><?php echo htmlspecialchars($tr['desc'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></p>

            <div class="tips-title"><?php echo htmlspecialchars($tr['tips_title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></div>
            <ul class="tips">
                <li><?php echo htmlspecialchars($tr['tips_1'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></li>
                <li><?php echo htmlspecialchars($tr['tips_2'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></li>
                <li><?php echo htmlspecialchars($tr['tips_3'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></li>
            </ul>

            <div class="support">
                <span><?php echo htmlspecialchars($tr['contact'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>:</span>
                <a href="mailto:<?php echo htmlspecialchars($tr['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>">
                    <?php echo htmlspecialchars($tr['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
                </a>
            </div>
        </div>
        <div class="actions">
            <a class="btn" href="/cpanel.php"><?php echo htmlspecialchars($tr['primary_action'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></a>
            <a class="btn secondary" href="/index.php"><?php echo htmlspecialchars($tr['secondary_action'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?></a>
        </div>
    </main>

    <footer class="footer">
        © <?php echo date('Y'); ?> Alrakeen
    </footer>
</div>
</body>
</html>
