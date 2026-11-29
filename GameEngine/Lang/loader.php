<?php

/**
 * Load one interface language and fill its gaps from English.
 *
 * Language files define constants through tz_def(), so loading the selected
 * locale first preserves translated constants while English defines only the
 * missing ones. Their legacy $lang arrays need an explicit merge because those
 * assignments are not guarded.
 */
if (!function_exists('tz_language_array_from_file')) {
    function tz_language_array_from_file($file)
    {
        $lang = [];
        require $file;

        return is_array($lang) ? $lang : [];
    }
}

if (!function_exists('tz_load_language')) {
    function tz_load_language($language, $languageDirectory = __DIR__)
    {
        global $lang;

        $language = strtolower(trim((string) $language));
        if (!preg_match('/\A[a-z_]+\z/', $language)) {
            $language = 'en';
        }
        $GLOBALS['tz_active_lang'] = $language;

        $languageDirectory = rtrim($languageDirectory, '/\\');
        $englishFile = $languageDirectory . '/en.php';
        if (!is_file($englishFile)) {
            throw new RuntimeException('English language fallback not found: ' . $englishFile);
        }

        $selectedFile = $languageDirectory . '/' . $language . '.php';
        if (!is_file($selectedFile)) {
            $selectedFile = $englishFile;
        }

        $localized = tz_language_array_from_file($selectedFile);
        if ($selectedFile === $englishFile) {
            $lang = $localized;
            return $lang;
        }

        $english = tz_language_array_from_file($englishFile);
        $lang = array_replace_recursive($english, $localized);

        return $lang;
    }
}

/*
 * Dates in the player's calendar. For Persian (fa) the Gregorian date parts
 * of a PHP date() format (d, j, m, n, Y, y, F, M, D, l) are printed in the
 * Solar Hijri (Jalali) calendar and a day.month.year layout becomes
 * year/month/day. Every other language gets exactly what date() gives.
 * Time parts (H, i, s, a, ...) are never changed.
 */
if (!function_exists('tz_uses_jalali')) {
    function tz_uses_jalali()
    {
        $lang = isset($GLOBALS['tz_active_lang']) ? $GLOBALS['tz_active_lang']
            : (defined('LANG') ? strtolower((string) LANG) : '');
        return $lang === 'fa';
    }
}

if (!function_exists('tz_gregorian_to_jalali')) {
    function tz_gregorian_to_jalali($gy, $gm, $gd)
    {
        $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100)
            + intdiv($gy2 + 399, 400) + $gd + $g_d_m[$gm - 1];
        $jy = -1595 + (33 * intdiv($days, 12053));
        $days %= 12053;
        $jy += 4 * intdiv($days, 1461);
        $days %= 1461;
        if ($days > 365) {
            $jy += intdiv($days - 1, 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            $jm = 1 + intdiv($days, 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + intdiv($days - 186, 30);
            $jd = 1 + (($days - 186) % 30);
        }
        return [$jy, $jm, $jd];
    }
}

if (!function_exists('tz_format_date')) {
    function tz_format_date(DateTimeInterface $dt, $format)
    {
        $format = (string) $format;
        if (!tz_uses_jalali()) {
            return $dt->format($format);
        }

        // day.month.year (any order of the usual separators) -> year/month/day
        $format = preg_replace('/([dj])[.\/-]\s?([mn])[.\/-]([Yy])/', '$3/$2/$1', $format);
        $format = preg_replace('/([mn])\/([dj])\/([Yy])/', '$3/$1/$2', $format);
        $format = preg_replace('/(?<![\/\w])([dj])\.([mn])(?![\/.\w])/', '$2/$1', $format);
        $format = preg_replace('/([dj])\.\s+([MF])/', '$1 $2', $format);

        list($jy, $jm, $jd) = tz_gregorian_to_jalali((int) $dt->format('Y'), (int) $dt->format('n'), (int) $dt->format('j'));
        $months = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور',
                   'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
        $weekdays = ['یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنجشنبه', 'جمعه', 'شنبه'];

        $out = '';
        $len = strlen($format);
        for ($i = 0; $i < $len; $i++) {
            $c = $format[$i];
            if ($c === '\\' && $i + 1 < $len) {
                $out .= $format[++$i];
                continue;
            }
            switch ($c) {
                case 'd': $out .= sprintf('%02d', $jd); break;
                case 'j': $out .= $jd; break;
                case 'm': $out .= sprintf('%02d', $jm); break;
                case 'n': $out .= $jm; break;
                case 'Y': $out .= $jy; break;
                case 'y': $out .= sprintf('%02d', $jy % 100); break;
                case 'F':
                case 'M': $out .= $months[$jm - 1]; break;
                case 'D':
                case 'l': $out .= $weekdays[(int) $dt->format('w')]; break;
                case 'a':
                case 'A': $out .= ((int) $dt->format('G') < 12) ? 'ق.ظ' : 'ب.ظ'; break;
                default:
                    $out .= ctype_alpha($c) ? $dt->format($c) : $c;
            }
        }
        return $out;
    }
}

if (!function_exists('tz_date')) {
    function tz_date($format, $timestamp = null)
    {
        $dt = new DateTime('@' . (int) ($timestamp === null ? time() : $timestamp));
        $dt->setTimezone(new DateTimeZone(date_default_timezone_get()));
        return tz_format_date($dt, $format);
    }
}


/*
 * Page <title> suffixes. Persian players get a Persian title; other
 * languages keep the original English text.
 */
if (!function_exists('tz_title')) {
    function tz_title($en)
    {
        static $fa = [
            'Village overview' => 'نمای دهکده', 'Village Centre' => 'مرکز دهکده',
            'World Map' => 'نقشهٔ جهان', 'Messages' => 'پیام‌ها', 'Login' => 'ورود',
            'Registration' => 'ثبت‌نام', 'Logged Out' => 'خروج', 'Manual' => 'راهنما',
            'Forgotten Password' => 'فراموشی رمز', 'Game Over' => 'پایان بازی',
            'Account transactions' => 'تراکنش‌های حساب', 'Crop Finder' => 'گندم‌یاب',
            'Send Troops' => 'ارسال نیرو', 'PLUS packages' => 'بسته‌های کیان پلاس', 'PLUS Packages' => 'بسته‌های کیان پلاس',
            'Impressum' => 'درباره ما', 'Build Croppers' => 'ساخت گندم‌زار',
            'Account Activation' => 'فعال‌سازی حساب', 'Game Rules' => 'قوانین بازی',
            'Player Banned' => 'بازیکن مسدود شد', 'Combat Simulator' => 'شبیه‌ساز نبرد',
            'Support Request' => 'درخواست پشتیبانی', 'Game Version' => 'نسخهٔ بازی',
            'Cross-Village Totals' => 'جمع دهکده‌ها',
        ];
        return (tz_uses_jalali() && isset($fa[$en])) ? $fa[$en] : $en;
    }
}
