<?php
use App\Utils\AccessLogger;

if(!file_exists('var/installed') && @opendir('install')) { header("Location: install/"); exit; }

include('GameEngine/Account.php');
AccessLogger::logRequest();

$invited = (isset($_GET['uid'])) ? filter_var($_GET['uid'], FILTER_SANITIZE_NUMBER_INT) : $form->getError('invt');

if (!function_exists('regText')) {
    function regText($constant, $fallback) { return defined($constant) ? constant($constant) : $fallback; }
}

// استفاده از ثابت‌های زبان برای نام قبایل
$regTribes = array(
    3 => array('name' => defined('TRIBE3') ? TRIBE3 : 'Gauls', 'flag' => true, 'best' => true, 'lines' => array('نیاز به زمان کم', 'محافظت از غنائم و دفاع عالی', 'سواره‌نظام سریع و عالی', 'مناسب برای بازیکنان تازه‌کار')),
    1 => array('name' => defined('TRIBE1') ? TRIBE1 : 'Romans', 'flag' => true, 'best' => false, 'lines' => array('نیاز به زمان متوسط', 'سریع‌ترین پیشرفت در ساخت و ساز', 'نیروهای بسیار قوی اما گران‌قیمت', 'سخت برای بازیکنان تازه‌کار')),
    2 => array('name' => defined('TRIBE2') ? TRIBE2 : 'Teutons', 'flag' => true, 'best' => false, 'lines' => array('نیاز به زمان زیاد', 'غارتگران خوب در اوایل بازی', 'پیاده‌نظام قوی و ارزان', 'مناسب برای بازیکنان تهاجمی')),
    7 => array('name' => defined('TRIBE7') ? TRIBE7 : 'Egyptians', 'flag' => (defined('NEW_FUNCTION_TRIBE_EGIPTEANS') && NEW_FUNCTION_TRIBE_EGIPTEANS), 'best' => false, 'lines' => array('نیاز به زمان کم', 'منابع بیشتر در دسترس', 'نیروهای دفاعی عالی', 'مناسب برای بازیکنان تازه‌کار')),
    6 => array('name' => defined('TRIBE6') ? TRIBE6 : 'Huns', 'flag' => (defined('NEW_FUNCTION_TRIBE_HUNS') && NEW_FUNCTION_TRIBE_HUNS), 'best' => false, 'lines' => array('نیاز به زمان زیاد', 'سواره‌نظام به‌شدت قوی', 'وابسته به دیگران برای محافظت', 'توصیه نمی‌شود برای تازه‌کارها!')),
    8 => array('name' => defined('TRIBE8') ? TRIBE8 : 'Spartans', 'flag' => (defined('NEW_FUNCTION_TRIBE_SPARTANS') && NEW_FUNCTION_TRIBE_SPARTANS), 'best' => false, 'lines' => array('نیاز به زمان متوسط', 'مصرف بهینه غلات', 'بازیابی آسان‌تر پس از نبردها', 'توصیه شده برای تازه‌کارهای فعال')),
    9 => array('name' => defined('TRIBE9') ? TRIBE9 : 'Vikings', 'flag' => (defined('NEW_FUNCTION_TRIBE_VIKINGS') && NEW_FUNCTION_TRIBE_VIKINGS), 'best' => false, 'lines' => array('نیاز به زمان زیاد', 'غارتگران بی‌باک با حمله قوی', 'دفاع ضعیف در اوایل بازی', 'توصیه نمی‌شود برای تازه‌کارها!')),
);
foreach ($regTribes as $tribeId => $tribeData) { if (!$tribeData['flag']) unset($regTribes[$tribeId]); }

$regQuadrants = array(
    0 => array('name' => 'تصادفی', 'coords' => ''),
    1 => array('name' => 'شمال غرب', 'coords' => '(-|+)'),
    2 => array('name' => 'شمال شرق', 'coords' => '(+|+)'),
    3 => array('name' => 'جنوب غرب', 'coords' => '(-|-)'),
    4 => array('name' => 'جنوب شرق', 'coords' => '(+|-)'),
);

$regErrors  = ($form->returnErrors() > 0);
$regTribe   = (int) $form->getValue('vid');
if (!isset($regTribes[$regTribe])) { reset($regTribes); $regTribe = (int) key($regTribes); }
$regQuad = (int) $form->getValue('kid');
if (!isset($regQuadrants[$regQuad])) { $regQuad = 0; }
$regStep = $regErrors ? 3 : 1;

$langCode = defined('LANG') ? strtolower(LANG) : 'en';
$isRtl = in_array($langCode, ['fa','ar','he']);
$serverName = defined('SERVER_NAME') ? SERVER_NAME : 'کیان: شمشیر دودمان‌ها';
?>
<!DOCTYPE html>
<html lang="<?php echo $langCode; ?>" dir="<?php echo $isRtl ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $serverName; ?> - ثبت‌نام</title>
    <link rel="shortcut icon" href="favicon.ico"/>
    <link rel="stylesheet" href="css/auth-modern.css">
    <?php require_once __DIR__ . '/GameEngine/Lang/i18n_head.php'; tz_i18n_head('', 'game'); ?>
</head>
<body class="tz-auth">

    <!-- کانتینر اصلی برای وسط‌چین شدن -->
    <div class="tz-main-wrapper">
        
        <div class="tz-auth-header">
            <img src="kian.webp" alt="<?php echo $serverName; ?>" class="tz-auth-logo" onerror="this.style.display='none'">
            <h1>ثبت‌نام</h1>
            <p><?php echo $serverName; ?></p>
        </div>

        <div class="tz-auth-card tz-wide">
            <?php if(REG_OPEN == true){ ?>
            
            <div class="tz-wizard-steps">
                <div class="tz-wizard-step <?php echo $regStep >= 1 ? 'active' : ''; ?>" id="step-ind-1">۱</div>
                <div class="tz-wizard-step <?php echo $regStep >= 2 ? 'active' : ''; ?>" id="step-ind-2">۲</div>
                <div class="tz-wizard-step <?php echo $regStep >= 3 ? 'active' : ''; ?>" id="step-ind-3">۳</div>
            </div>

            <form name="snd" method="post" action="anmelden.php" id="regform">
                <input type="hidden" name="invited" value="<?php echo htmlspecialchars($invited, ENT_QUOTES, 'UTF-8'); ?>" />
                <input type="hidden" name="ft" value="a1" />
                <input type="hidden" name="vid" id="rw_vid" value="<?php echo (int) $regTribe; ?>" />
                <input type="hidden" name="kid" id="rw_kid" value="<?php echo (int) $regQuad; ?>" />

                <!-- =============== STEP 1 : tribe =============== -->
                <div class="tz-wizard-pane <?php echo $regStep == 1 ? 'active' : ''; ?>" id="rw_step1">
                    <p class="tz-step-desc">
                        امپراتوری‌های بزرگ با تصمیم‌های مهم شروع می‌شوند! قبیله خود را با دقت انتخاب کنید.
                    </p>

                    <div class="tz-tribe-grid">
                        <?php foreach ($regTribes as $tribeId => $tribeData) { ?>
                        <div class="tz-tribe-card <?php echo ($tribeId == $regTribe) ? 'selected' : ''; ?>" data-vid="<?php echo (int) $tribeId; ?>">
                            <img src="img/reg/thumb_v<?php echo (int) $tribeId; ?>.png" alt="<?php echo htmlspecialchars($tribeData['name'], ENT_QUOTES, 'UTF-8'); ?>" />
                            <h3><?php echo htmlspecialchars($tribeData['name'], ENT_QUOTES, 'UTF-8'); ?></h3>
                        </div>
                        <?php } ?>
                    </div>

                    <div class="tz-tribe-panel">
                        <?php foreach ($regTribes as $tribeId => $tribeData) { ?>
                        <div class="rw-info" id="rw_info<?php echo (int) $tribeId; ?>" style="display: <?php echo ($tribeId == $regTribe) ? 'flex' : 'none'; ?>;">
                            <img class="tz-tribe-portrait" src="img/reg/portrait_v<?php echo (int) $tribeId; ?>.png" alt="" />
                            <div class="tz-tribe-info">
                                <h2><?php echo htmlspecialchars($tribeData['name'], ENT_QUOTES, 'UTF-8'); ?></h2>
                                <ul>
                                    <?php foreach ($tribeData['lines'] as $line) { ?>
                                        <li><span>✔</span> <?php echo htmlspecialchars($line, ENT_QUOTES, 'UTF-8'); ?></li>
                                    <?php } ?>
                                </ul>
                            </div>
                        </div>
                        <?php } ?>
                    </div>

                    <div class="tz-wizard-actions">
                        <button type="button" class="tz-btn tz-btn-gold" id="rw_next1">تایید</button>
                    </div>
                </div>

                <!-- =============== STEP 2 : starting position =============== -->
                <div class="tz-wizard-pane <?php echo $regStep == 2 ? 'active' : ''; ?>" id="rw_step2">
                    <p class="tz-step-desc">
                        می‌خواهید امپراتوری خود را از کجا شروع کنید؟ ناحیه «پیشنهادی» بهترین مکان است. یا ناحیه‌ای را انتخاب کنید که دوستانتان آنجا هستند.
                    </p>

                    <div class="tz-map-container" id="rw_map">
                        <img class="tz-map-image" src="img/reg/map.png" alt="نقشه جهان" />
                        <div class="tz-map-quadrant q-nw <?php echo ($regQuad == 1) ? 'selected' : ''; ?>" data-kid="1" title="شمال غرب (-|+)"></div>
                        <div class="tz-map-quadrant q-ne <?php echo ($regQuad == 2) ? 'selected' : ''; ?>" data-kid="2" title="شمال شرق (+|+)"></div>
                        <div class="tz-map-quadrant q-sw <?php echo ($regQuad == 3) ? 'selected' : ''; ?>" data-kid="3" title="جنوب غرب (-|-)"></div>
                        <div class="tz-map-quadrant q-se <?php echo ($regQuad == 4) ? 'selected' : ''; ?>" data-kid="4" title="جنوب شرق (+|-)"></div>
                    </div>

                    <div class="tz-map-labels">
                        <div class="tz-map-label <?php echo ($regQuad == 1) ? 'selected' : ''; ?>" data-kid="1">شمال غرب (-|+)</div>
                        <div class="tz-map-label <?php echo ($regQuad == 2) ? 'selected' : ''; ?>" data-kid="2">شمال شرق (+|+)</div>
                        <div class="tz-map-label <?php echo ($regQuad == 3) ? 'selected' : ''; ?>" data-kid="3">جنوب غرب (-|-)</div>
                        <div class="tz-map-label <?php echo ($regQuad == 4) ? 'selected' : ''; ?>" data-kid="4">جنوب شرق (+|-)</div>
                        <div class="tz-map-label <?php echo ($regQuad == 0) ? 'selected' : ''; ?>" data-kid="0">🎲 تصادفی</div>
                    </div>

                    <div class="tz-wizard-actions">
                        <button type="button" class="tz-btn tz-btn-ghost" id="rw_back2" style="flex: 0.5;">بازگشت</button>
                        <button type="button" class="tz-btn tz-btn-gold" id="rw_next2">تایید</button>
                    </div>
                </div>

                <!-- =============== STEP 3 : recap + account data =============== -->
                <div class="tz-wizard-pane <?php echo $regStep == 3 ? 'active' : ''; ?>" id="rw_step3">
                    <p class="tz-step-desc">
                        انتخاب‌های خود را تأیید کنید و حساب کاربری خود را بسازید.
                    </p>

                    <div class="tz-recap-grid">
                        <div class="tz-recap-card">
                            <small>قبیله</small>
                            <h3 id="rw_r_tribe">-</h3>
                        </div>
                        <div class="tz-recap-card">
                            <small>موقعیت شروع</small>
                            <h3 id="rw_r_quad">-</h3>
                        </div>
                    </div>

                    <div class="tz-form-group">
                        <label for="rw_name">نام فرمانده (آواتار):</label>
                        <input class="tz-input" type="text" id="rw_name" name="name" maxlength="30" value="<?php echo htmlspecialchars($form->getValue('name'), ENT_QUOTES, 'UTF-8'); ?>" />
                        <span class="tz-error-msg"><?php echo $form->getError('name'); ?></span>
                    </div>

                    <div class="tz-form-group">
                        <label for="rw_email">ایمیل:</label>
                        <input class="tz-input" type="text" id="rw_email" name="email" value="<?php echo htmlspecialchars(stripslashes($form->getValue('email')), ENT_QUOTES, 'UTF-8'); ?>" />
                        <span class="tz-error-msg"><?php echo $form->getError('email'); ?></span>
                    </div>

                    <div class="tz-form-group">
                        <label for="rw_pw">رمز عبور:</label>
                        <input class="tz-input" type="password" id="rw_pw" name="pw" maxlength="100" value="" />
                        <span class="tz-error-msg"><?php echo $form->getError('pw'); ?></span>
                    </div>

                    <?php if($form->getError('winner') || $form->getError('tribe') || $form->getError('agree')): ?>
                        <div class="tz-alert tz-alert-error">
                            <?php echo $form->getError('winner'); ?>
                            <?php echo $form->getError('tribe'); ?>
                            <?php echo $form->getError('agree'); ?>
                        </div>
                    <?php endif; ?>

                    <div class="tz-form-group" style="display: flex; align-items: flex-start; gap: 10px; margin-top: 20px;">
                        <input type="checkbox" name="agb" value="1" <?php echo $form->getRadio('agb',1); ?> style="margin-top: 5px; cursor: pointer; width: 18px; height: 18px;" />
                        <label for="agb" style="font-weight: normal; color: var(--tz-text); margin: 0; cursor: pointer; font-size: 0.9rem;">
                            قوانین بازی و شرایط عمومی را می‌پذیرم.
                        </label>
                    </div>

                    <div class="tz-wizard-actions">
                        <button type="button" class="tz-btn tz-btn-ghost" id="rw_back3" style="flex: 0.5;">بازگشت</button>
                        <button type="submit" name="s1" value="anmelden" class="tz-btn tz-btn-gold" style="flex: 1.5;">شروع بازی</button>
                    </div>
                </div>
            </form>

            <div class="tz-auth-links">
                <a href="login.php">ورود</a> &nbsp;|&nbsp; 
                <a href="index.php">صفحه اصلی</a>
            </div>

            <?php } else { ?>
                <div class="tz-alert tz-alert-error" style="text-align: center;">
                    <h3 style="margin-bottom: 10px;">ثبت‌نام در حال حاضر بسته است.</h3>
                </div>
            <?php } ?>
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

    </div> <!-- پایان tz-main-wrapper -->

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        var TRIBES = <?php $jsT = array(); foreach ($regTribes as $id => $d) { $jsT[$id] = $d['name']; } echo json_encode($jsT); ?>;
        var QUADS = <?php $jsQ = array(); foreach ($regQuadrants as $id => $d) { $jsQ[$id] = $d['name'] . ' ' . $d['coords']; } echo json_encode($jsQ); ?>;
        
        var step = <?php echo (int)$regStep; ?>;
        var fVid = document.getElementById('rw_vid');
        var fKid = document.getElementById('rw_kid');

        function showStep(n) {
            step = n;
            document.querySelectorAll('.tz-wizard-pane').forEach(function(el) { el.classList.remove('active'); });
            document.getElementById('rw_step' + n).classList.add('active');
            
            document.querySelectorAll('.tz-wizard-step').forEach(function(el, index) {
                var sNum = index + 1;
                el.classList.remove('active', 'done');
                if (sNum < n) el.classList.add('done');
                if (sNum === n) el.classList.add('active');
            });

            if (n === 3) {
                var v = fVid.value; var k = fKid.value;
                document.getElementById('rw_r_tribe').innerText = TRIBES[v] || '';
                document.getElementById('rw_r_quad').innerText = QUADS[k] || 'تصادفی';
            }
        }

        var tribeCards = document.querySelectorAll('.tz-tribe-card');
        tribeCards.forEach(function(card) {
            card.addEventListener('click', function() {
                var vid = this.getAttribute('data-vid');
                fVid.value = vid;
                
                tribeCards.forEach(function(c) { c.classList.remove('selected'); });
                this.classList.add('selected');

                document.querySelectorAll('.rw-info').forEach(function(info) { info.style.display = 'none'; });
                document.getElementById('rw_info' + vid).style.display = 'flex';
            });
        });

        var mapQuads = document.querySelectorAll('.tz-map-quadrant');
        var mapLabels = document.querySelectorAll('.tz-map-label');
        
        function selectQuad(kid) {
            fKid.value = kid;
            mapQuads.forEach(function(q) { 
                q.classList.remove('selected'); 
                if(q.getAttribute('data-kid') === String(kid)) q.classList.add('selected');
            });
            mapLabels.forEach(function(l) { 
                l.classList.remove('selected'); 
                if(l.getAttribute('data-kid') === String(kid)) l.classList.add('selected');
            });
        }

        mapQuads.forEach(function(q) {
            q.addEventListener('click', function() { selectQuad(this.getAttribute('data-kid')); });
        });
        
        mapLabels.forEach(function(l) {
            l.addEventListener('click', function() { selectQuad(this.getAttribute('data-kid')); });
        });

        document.getElementById('rw_next1').addEventListener('click', function() { showStep(2); });
        document.getElementById('rw_next2').addEventListener('click', function() { showStep(3); });
        document.getElementById('rw_back2').addEventListener('click', function() { showStep(1); });
        document.getElementById('rw_back3').addEventListener('click', function() { showStep(2); });

        showStep(step);
    });
    </script>
</body>
</html>