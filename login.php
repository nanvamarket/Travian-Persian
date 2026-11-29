<?php
use App\Utils\AccessLogger;

if(!file_exists('var/installed') && @opendir('install')) {
    header("Location: install/");
    exit;
}

include("GameEngine/Account.php");
AccessLogger::logRequest();

if(isset($_GET['del_cookie'])) {
	setcookie("COOKUSR","",time()-3600*24,"/");
	header("Location: login.php");
	exit;
}
if(!isset($_COOKIE['COOKUSR'])) {
	$_COOKIE['COOKUSR'] = "";
}

if ( $_SERVER[ 'REQUEST_METHOD' ] == 'POST' ) {
    if ( !isset( $_SESSION[ 'csrf' ] ) || $_SESSION[ 'csrf' ] !== $_POST[ 'csrf' ] )
        throw new RuntimeException( 'CSRF attack' );
}
$key = sha1( microtime() );
$_SESSION[ 'csrf' ] = $key;

$langCode = defined('LANG') ? strtolower(LANG) : 'en';
$isRtl = in_array($langCode, ['fa','ar','he']);
$serverName = defined('SERVER_NAME') ? SERVER_NAME : 'کیان: شمشیر دودمان‌ها';
?>
<!DOCTYPE html>
<html lang="<?php echo $langCode; ?>" dir="<?php echo $isRtl ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $serverName; ?> - ورود</title>
    <link rel="shortcut icon" href="favicon.ico"/>
    <link rel="stylesheet" href="css/auth-modern.css">
    <?php require_once __DIR__ . '/GameEngine/Lang/i18n_head.php'; tz_i18n_head('', 'game'); ?>
</head>
<body class="tz-auth">

    <div class="tz-main-wrapper">
        
        <!-- هدر و لوگو (کاملاً ثابت) -->
        <div class="tz-auth-header">
            <img src="kian.webp" alt="<?php echo $serverName; ?>" class="tz-auth-logo" onerror="this.style.display='none'">
            <h1><?php echo $serverName; ?></h1>
            <p><?php echo defined('LOGIN') ? LOGIN : 'ورود به بازی'; ?></p>
        </div>

        <!-- کارت ورود -->
        <div class="tz-auth-card">
            <?php
            $time = time();
            if( COMMENCE > $time ) {
                echo '<div class="tz-alert tz-alert-error" style="text-align:center;">'.NOT_OPENED_YET.'</div>';
            } else {
                $stime = strtotime( date( 'm/d/Y H:i', strtotime(START_DATE . ' ' . START_TIME ) ) );
                
                if ( $stime > $time ) {
                    // تایمر شروع سرور
                    ?>
                    <div style="text-align: center; margin-bottom: 20px;">
                        <p style="color: var(--tz-gold-2); font-weight: bold; margin-bottom: 10px; font-size: 1.1rem;">سرور به زودی آغاز می‌شود:</p>
                        <div id="cntdwn" class="tz-countdown"></div>
                    </div>
                    <script language="JavaScript">
                    TargetDate = "<?php echo date( 'm/d/Y H:i', strtotime(START_DATE . ' ' . START_TIME ) ); ?>";
                    CountActive = true; CountStepper = -1; LeadingZero = true;
                    DisplayFormat = "%%H%%:%%M%%:%%S%%"; FinishMessage = "شروع شد!";
                    function calcage(secs, num1, num2) { s = ((Math.floor(secs/num1))%num2).toString(); if (LeadingZero && s.length < 2) s = "0" + s; return "" + s + ""; }
                    function CountBack(secs) { if (secs < 0) { document.getElementById("cntdwn").innerHTML = FinishMessage; return; } DisplayStr = DisplayFormat.replace(/%%D%%/g, calcage(secs,86400,100000)); DisplayStr = DisplayStr.replace(/%%H%%/g, calcage(secs,3600,100000)); DisplayStr = DisplayStr.replace(/%%M%%/g, calcage(secs,60,60)); DisplayStr = DisplayStr.replace(/%%S%%/g, calcage(secs,1,60)); document.getElementById("cntdwn").innerHTML = DisplayStr; if (CountActive) setTimeout("CountBack(" + (secs+CountStepper) + ")", SetTimeOutPeriod); }
                    var SetTimeOutPeriod = (Math.abs(CountStepper)-1)*1000 + 990;
                    var dthen = new Date(TargetDate); var dnow = new Date();
                    ddiff = (CountStepper>0) ? new Date(dnow-dthen) : new Date(dthen-dnow);
                    gsecs = Math.floor(ddiff.valueOf()/1000); CountBack(gsecs);
                    </script>
                    <?php
                } else {
                    // فرم ورود
                    ?>
                    <form method="post" name="snd" action="login.php">
                        <input type="hidden" name="ft" value="a4" />
                        <input type="hidden" name="csrf" value="<?php echo $key; ?>" />
                        
                        <div class="tz-form-group tz-input-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <input class="tz-input" type="text" id="user" name="user" placeholder="<?php echo NAME; ?>" value="<?php echo htmlspecialchars($form->getDiff("user",$_COOKIE['COOKUSR'])); ?>" maxlength="30" autocomplete="off" />
                            <?php if($form->getError("user")) echo '<span class="tz-error-msg">'.$form->getError("user").'</span>'; ?>
                        </div>

                        <div class="tz-form-group tz-input-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            <input class="tz-input" type="password" id="pw" name="pw" placeholder="<?php echo PASSWORD; ?>" value="<?php echo htmlspecialchars($form->getValue("pw"), ENT_QUOTES, 'UTF-8');?>" maxlength="100" autocomplete="off" />
                            <?php if($form->getError("pw")) echo '<span class="tz-error-msg">'.$form->getError("pw").'</span>'; ?>
                        </div>

                        <button type="submit" name="s1" value="login" class="tz-btn tz-btn-gold" style="margin-top: 10px;">
                            <?php echo LOGIN; ?>
                        </button>
                    </form>
                    <?php
                }
            }

            // مدیریت خطاهای ورود
            if ($form->getError("pw") == LOGIN_PW_ERROR) {
                echo '<div class="tz-alert tz-alert-error" style="margin-top: 20px;">
                    <span style="font-weight:bold;">'.PW_FORGOTTEN.'</span><br>
                    '.PW_REQUEST.'<br>
                    <a href="password.php?npw='.$database->getUserField($form->getValue('user'), 'id', 1).'">'.PW_GENERATE.'</a>
                </div>';
            }
            if($form->getError("activate") != "") {
                echo '<div class="tz-alert tz-alert-info" style="margin-top: 20px;">
                    <span style="font-weight:bold;">'.EMAIL_NOT_VERIFIED.'</span><br>
                    '.EMAIL_FOLLOW.'<br>
                    <a href="activate.php?usr='.urlencode($form->getError("activate")).'">'.VERIFY_EMAIL.'</a>
                </div>';
            }
            if($form->getError("vacation") != "") {
                echo '<div class="tz-alert tz-alert-error" style="margin-top: 20px;">'.$form->getError("vacation").'</div>';
            }
            ?>

            <div class="tz-auth-links">
                <a href="index.php">صفحه اصلی</a> &nbsp;|&nbsp; 
                <a href="anmelden.php">ثبت‌نام</a>
            </div>
        </div>

        <!-- بخش اخبار -->
        <?php if(NEWSBOX1 || NEWSBOX2 || NEWSBOX3): ?>
        <div class="tz-news-section">
            <h2 class="tz-news-title">
                <svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align: middle; margin-left: 10px; color: var(--tz-gold);">
                    <path d="M4 22h14a2 2 0 0 0 2-2V7.5L14.5 2H6a2 2 0 0 0-2 2v4"/>
                    <polyline points="14 2 14 8 20 8"/>
                    <path d="M2 15h10"/>
                    <path d="M2 18h10"/>
                </svg>
                اخبار سرور
            </h2>
            <div class="tz-news-grid">
                <?php
                if(NEWSBOX1) { echo '<div class="tz-news-box">'; include("Templates/News/newsbox1.tpl"); echo '</div>'; }
                if(NEWSBOX2) { echo '<div class="tz-news-box">'; include("Templates/News/newsbox2.tpl"); echo '</div>'; }
                if(NEWSBOX3) { echo '<div class="tz-news-box">'; include("Templates/News/newsbox3.tpl"); echo '</div>'; }
                ?>
            </div>
        </div>
        <?php endif; ?>

    </div> <!-- پایان wrapper -->

</body>
</html>