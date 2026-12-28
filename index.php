<?php
/**
 * MiahSMS V5 - Telegram OTP Bot (PREMIUM edition — premium emoji always ON)
Powered by MiahHost
 */

// ##########  EDIT HERE FIRST: BOT TOKEN · API KEY · ADMINS · CHANNEL / GROUP LINKS  ##########
// ==================== CONFIG SECTION ====================
define('BOT_TOKEN', getenv('BOT_TOKEN_PREMIUM') ?: '5378229462:WAkeecQVAYQ08AKFvSj4wtcVlN0S7667665');   // ⚠️ the PREMIUM bot needs its own token
define('API_KEY', getenv('API_KEY') ?: 'MIAHSMS_93DD67448A88DFE96304F382');
define('BASE_URL', 'https://miahsms.com/bot');
define('DATABASE_FILE', getenv('DB_FILE') ?: __DIR__ . '/miahsms_premium_database.sqlite');

// ----- WEBHOOK / HOSTING SETTINGS -----
define('SETUP_KEY', getenv('SETUP_KEY') ?: 'MiahSMS2026');   // ⚠️ CHANGE THIS: password for ?do=setup / ?do=cron / ?do=info URLs
define('WEBHOOK_URL', getenv('WEBHOOK_URL') ?: '');          // leave empty = detected automatically from the setup URL
define('MONITOR_BURST', 40);       // seconds the webhook keeps watching for OTPs right after a number is taken (cron covers the rest)
define('CRON_RUN_SECONDS', 55);    // how long one cron run keeps watching (cron runs every minute)

$ADMINS = [1863955305];
define('OTP_GROUP_ID', -1002999077816);

define('DEFAULT_LANG', 'en');
define('DEFAULT_OTP_RATE', 0.50);
define('REFERRAL_PRICE', 0);
define('DEFAULT_MIN_WITHDRAW', 50);
define('BDT_TO_USD_RATE', 125);
define('MAX_WITHDRAW', 10000);

define('SUPPORT_LINK', 'https://t.me/Miah_Host');
define('DEVELOPER_LINK', 'https://t.me/raselmiah819');
define('CHANNEL_LINK', 'https://t.me/MiahSMS');
define('OTP_GROUP_LINK', 'https://t.me/MiahSMS_OTP');
define('RANGE_GROUP_LINK', 'https://t.me/Miah_SMS');
define('PANEL_BOT_LINK', 'https://t.me/MiahSMS_bot');   // bot link used on the "PANEL" button of the OTP group message  ⚠️ CHANGE to the premium bot link
// ###################################################################################################

$IS_CLI = (php_sapi_name() === 'cli');
$ARGV = $IS_CLI ? ($argv ?? []) : [];
$ROUTE = 'home';
if ($IS_CLI) {
    $ROUTE = (string)($ARGV[1] ?? 'poll');
} else {
    $do = (string)($_GET['do'] ?? '');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && $do === '') $ROUTE = 'webhook';
    elseif (in_array($do, ['setup', 'info', 'cron', 'delete'], true)) $ROUTE = $do;
}

// ---- compatibility: hosts without the mbstring / ctype extensions (pure-PHP fallbacks, used only when missing) ----
if (!function_exists('mb_internal_encoding')) {
    function mb_internal_encoding($enc = null) { return $enc === null ? 'UTF-8' : true; }
}
if (!function_exists('mb_strlen')) {
    function mb_strlen($s, $enc = null) {
        $n = preg_match_all('/./su', (string)$s);
        return $n === false ? strlen((string)$s) : $n;
    }
}
if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $len = null, $enc = null) {
        $chars = preg_split('//u', (string)$s, -1, PREG_SPLIT_NO_EMPTY);
        if ($chars === false) return $len === null ? (string)substr((string)$s, $start) : (string)substr((string)$s, $start, $len);
        return implode('', array_slice($chars, $start, $len));
    }
}
if (!function_exists('mb_ord')) {
    function mb_ord($c, $enc = null) {
        $c = (string)$c;
        if ($c === '') return false;
        $b = ord($c[0]);
        if ($b < 0x80) return $b;
        if ($b >= 0xF0) return (($b & 0x07) << 18) | ((ord($c[1] ?? "\0") & 0x3F) << 12) | ((ord($c[2] ?? "\0") & 0x3F) << 6) | (ord($c[3] ?? "\0") & 0x3F);
        if ($b >= 0xE0) return (($b & 0x0F) << 12) | ((ord($c[1] ?? "\0") & 0x3F) << 6) | (ord($c[2] ?? "\0") & 0x3F);
        if ($b >= 0xC0) return (($b & 0x1F) << 6) | (ord($c[1] ?? "\0") & 0x3F);
        return $b;
    }
}
if (!function_exists('_mbfb_chr')) {
    function _mbfb_chr(int $cp): string {
        if ($cp < 0x80) return chr($cp);
        if ($cp < 0x800) return chr(0xC0 | ($cp >> 6)) . chr(0x80 | ($cp & 0x3F));
        if ($cp < 0x10000) return chr(0xE0 | ($cp >> 12)) . chr(0x80 | (($cp >> 6) & 0x3F)) . chr(0x80 | ($cp & 0x3F));
        return chr(0xF0 | ($cp >> 18)) . chr(0x80 | (($cp >> 12) & 0x3F)) . chr(0x80 | (($cp >> 6) & 0x3F)) . chr(0x80 | ($cp & 0x3F));
    }
}
if (!function_exists('_mbfb_case')) {
    function _mbfb_case(string $s, bool $upper): string {
        $s = $upper ? strtoupper($s) : strtolower($s);   // ASCII
        if (!preg_match('/[\x80-\xFF]/', $s)) return $s;
        $chars = preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY);
        if ($chars === false) return $s;
        foreach ($chars as $i => $ch) {
            if (strlen($ch) < 2) continue;
            $cp = mb_ord($ch);
            $n = $cp;
            if ($upper) {
                if ($cp >= 0xE0 && $cp <= 0xFE && $cp !== 0xF7) $n = $cp - 32;             // Latin-1
                elseif ($cp >= 0x3B1 && $cp <= 0x3C9 && $cp !== 0x3C2) $n = $cp - 32;      // Greek
                elseif ($cp >= 0x430 && $cp <= 0x44F) $n = $cp - 32;                       // Cyrillic
                elseif ($cp >= 0x450 && $cp <= 0x45F) $n = $cp - 80;
            } else {
                if ($cp >= 0xC0 && $cp <= 0xDE && $cp !== 0xD7) $n = $cp + 32;
                elseif ($cp >= 0x391 && $cp <= 0x3A9) $n = $cp + 32;
                elseif ($cp >= 0x410 && $cp <= 0x42F) $n = $cp + 32;
                elseif ($cp >= 0x400 && $cp <= 0x40F) $n = $cp + 80;
            }
            if ($n !== $cp) $chars[$i] = _mbfb_chr($n);
        }
        return implode('', $chars);
    }
}
if (!function_exists('mb_strtoupper')) {
    function mb_strtoupper($s, $enc = null) { return _mbfb_case((string)$s, true); }
}
if (!function_exists('mb_strtolower')) {
    function mb_strtolower($s, $enc = null) { return _mbfb_case((string)$s, false); }
}
if (!function_exists('mb_convert_encoding')) {
    function mb_convert_encoding($s, $to, $from = null) {
        $to = strtoupper((string)$to);
        $from = strtoupper((string)($from ?? 'UTF-8'));
        $s = (string)$s;
        if ($to === $from) return $s;
        if ($from === 'UTF-8' && $to === 'UTF-16LE') {
            $chars = preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY);
            if ($chars === false) return $s;
            $out = '';
            foreach ($chars as $ch) {
                $cp = mb_ord($ch);
                if ($cp >= 0x10000) {
                    $cp -= 0x10000;
                    $out .= pack('v', 0xD800 + ($cp >> 10)) . pack('v', 0xDC00 + ($cp & 0x3FF));
                } else {
                    $out .= pack('v', $cp);
                }
            }
            return $out;
        }
        if ($from === 'UTF-16LE' && $to === 'UTF-8') {
            $even = substr($s, 0, strlen($s) - (strlen($s) % 2));
            $units = $even === '' ? [] : array_values(unpack('v*', $even));
            $n = count($units);
            $out = '';
            for ($i = 0; $i < $n; $i++) {
                $u = $units[$i];
                if ($u >= 0xD800 && $u <= 0xDBFF && $i + 1 < $n && $units[$i + 1] >= 0xDC00 && $units[$i + 1] <= 0xDFFF) {
                    $u = 0x10000 + (($u - 0xD800) << 10) + ($units[$i + 1] - 0xDC00);
                    $i++;
                }
                $out .= _mbfb_chr($u);
            }
            return $out;
        }
        return $s;
    }
}
if (!function_exists('ctype_digit')) {
    function ctype_digit($t) { return is_string($t) && $t !== '' && preg_match('/^[0-9]+$/', $t) === 1; }
}
foreach (['curl', 'pdo_sqlite'] as $__ext) {   // these two cannot be faked: tell the owner clearly instead of a silent failure
    if (!extension_loaded($__ext)) bot_error_log("MISSING PHP EXTENSION: $__ext - enable it in the hosting panel (Select PHP Version / PHP Extensions)");
}

date_default_timezone_set('Asia/Dhaka');
mb_internal_encoding('UTF-8');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
define('BOT_DEBUG_ON', (bool)getenv('BOT_DEBUG') || file_exists(__DIR__ . '/bot_debug.on'));   // create an empty file "bot_debug.on" next to this script to get bot_debug.log

function bot_out_cb(string $buf): string {
    // everything the bot "echoes" is swallowed (or written to bot_debug.log when debug is on)
    if ($buf !== '' && BOT_DEBUG_ON) @file_put_contents(__DIR__ . '/bot_debug.log', '[' . date('H:i:s') . '] ' . $buf, FILE_APPEND);
    return '';
}
function bot_error_log(string $msg): void {
    $f = __DIR__ . '/bot_error.log';
    if (@filesize($f) > 200000) @unlink($f);
    @file_put_contents($f, '[' . date('Y-m-d H:i:s') . '] ' . $msg . "\n", FILE_APPEND);
}
register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        bot_error_log('FATAL ' . $e['message'] . ' @ ' . $e['file'] . ':' . $e['line']);
    }
});
ini_set('display_errors', '0');
ini_set('log_errors', '0');
if (in_array($ROUTE, ['webhook', 'cron', 'poll'], true)) {
    ob_start('bot_out_cb', 1);
} elseif ($ROUTE === 'migrate') {
    ini_set('display_errors', '1');
}
ignore_user_abort(true);
set_time_limit(0);

/** Small key/value store kept in SQLite — it replaces the in-memory arrays of the long-running bot,
 *  because every webhook request is a fresh PHP process. */
class RtMap implements ArrayAccess {
    private string $p;
    public function __construct(string $prefix) { $this->p = $prefix; }
    public function offsetExists(mixed $o): bool { return rt_get($this->p . $o) !== null; }
    public function offsetGet(mixed $o): mixed { return rt_get($this->p . $o); }
    public function offsetSet(mixed $o, mixed $v): void { rt_set($this->p . $o, $v); }
    public function offsetUnset(mixed $o): void { rt_del($this->p . $o); }
    public function clear(): void { q('DELETE FROM rt WHERE k LIKE ?', [$this->p . '%']); }
}

define('DEFAULT_REFERRAL_BONUS', 0.50);   // BDT added to the referrer for every new person who joins
define('DEFAULT_REF_COMMISSION', 0.01);   // BDT per successful OTP of a referred user (switch is OFF by default)
define('FJ_MAX_ITEMS', 8);                // FORCE JOIN: max channels/groups
define('FJ_CACHE_TTL', 90);               // seconds a positive "joined" answer is remembered
define('DUP_CLICK_WINDOW', 3);            // seconds: the same button on the same message is ignored if tapped again

define('CHECK_INTERVAL', 1);          // poll speed while someone waits for an OTP (seconds; was 2)
define('IDLE_CHECK_INTERVAL', 8);     // sleep when no number is waiting (no API call)
define('LIVEACCESS_REFRESH_INTERVAL', 60);

define('PE_ENABLED', true);
define('PE_PREMIUM_ONLY', false);
define('PE_DROP_UNMAPPED', true);
define('PE_VERIFY_IDS', true);

$DEFAULT_BUTTON_FLAGS = [
    'btn_search_otp' => true, 'btn_2fa' => false, 'btn_refer' => true, 'btn_leaderboard' => false,
    'btn_profile' => true, 'btn_support' => true, 'btn_traffic' => true,
];
$BUTTON_FLAG_LABELS = [
    'btn_search_otp' => '🔍 SEARCH OTP', 'btn_2fa' => '⚡ GET 2FA', 'btn_refer' => '🎁 REFER AND EARN',
    'btn_leaderboard' => '🏆 LEADERBOARD', 'btn_profile' => '👤 PROFILE', 'btn_support' => '💬 SUPPORT',
    'btn_traffic' => '🚦 TRAFFIC',
];
$DEFAULT_PAYMENT_FLAGS = ['pm_bkash' => true, 'pm_nagad' => true, 'pm_rocket' => true, 'pm_binance' => true];
$PAYMENT_METHOD_LABELS = [
    'pm_bkash' => '📱 BKASH', 'pm_nagad' => '💵 NAGAD', 'pm_rocket' => '🚀 ROCKET', 'pm_binance' => '🏦 BINANCE',
];
$PAYMENT_METHOD_NAMES = ['pm_bkash' => 'BKASH', 'pm_nagad' => 'NAGAD', 'pm_rocket' => 'ROCKET', 'pm_binance' => 'BINANCE'];
$SERVICE_DESIGN_NAMES = [1 => 'V1 · Classic', 2 => 'V2 · Icons', 3 => 'V3 · Bars'];
define('DEFAULT_SERVICE_DESIGN', 1);

// ==================== RUNTIME STATE (saved in SQLite so it survives between webhook requests) ====================
$LAST_RANGE = new RtMap('lr:');      // uid -> range text
$LAST_SERVICE = new RtMap('ls:');    // uid -> ['range'=>…, 'sid'=>…]
$LIVEACCESS_CACHE = [];  // (kept for compatibility — the real service cache lives in site_settings)
$UD_CACHE = [];          // per-request "user_data" cache (also persisted in DB)
$CB_ANSWERED = false;
$CUR_CB_ID = null;
$MONITOR_WAKE = false;   // set the moment a number is taken, so this request watches for the OTP right away
$FJ_CFG = null;          // FORCE JOIN settings cache (per request)
$FJ_JOINED = new RtMap('fj:');   // "uid|chat" => expiry timestamp
$FJ_WARNED = new RtMap('fw:');   // chat_id => last time a "cannot check" warning was printed

// ==================== DATA TABLES ====================
// ===== AUTO-GENERATED DATA TABLES (extracted directly from MiahSMS_V5.py) =====
$TEXTS = [
    'en' => [
        'welcome' => '✨👑 *WELCOME TO MIAHSMS* 👑✨
━━━━━━━━━━━━━━━━━━━━━━
🌐 *Bangladesh\'s #1 Premium SMS & OTP Provider*
⚡ *Powered by MiahHost*
━━━━━━━━━━━━━━━━━━━━━━
🚀 Instant Virtual Numbers
🔐 100% Secure & Reliable Service
💎 Premium Quality Guaranteed
🌍 Worldwide Coverage
━━━━━━━━━━━━━━━━━━━━━━
🎉 *Welcome!* Get started from the menu below 👇',
        'menu_prompt' => '━━━━━━━━━━━━━━━━━━━━━━
🔹 *Select the option you need from the buttons below* 🔹
━━━━━━━━━━━━━━━━━━━━━━',
        'btn_get_number' => '📞 GET NUMBER',
        'btn_search_otp' => '🔍 SEARCH OTP',
        'btn_2fa' => '⚡ GET 2FA',
        'btn_balance' => '💰 BALANCE',
        'btn_refer' => 'REFER AND EARN',
        'btn_profile' => '👤 PROFILE',
        'btn_leaderboard' => '🏆 LEADERBOARD',
        'btn_support' => '💬 SUPPORT',
        'btn_traffic' => '🚦 TRAFFIC',
        'btn_admin_panel' => '⚙️ ADMIN PANEL ⚙️',
        'banned' => '🚫 YOU ARE BANNED 🚫',
        'support_text' => '💬 SUPPORT 🎧

CLICK THE BUTTON BELOW TO CONTACT SUPPORT 📩',
        'btn_support_inline' => '💬 SUPPORT',
        'btn_developer' => '👨‍💻 DEVELOPER BY',
        'btn_active_range' => '📡 ACTIVE RANGE',
        'search_otp_prompt' => '🔍 **ENTER THE NUMBER TO SEARCH OTP:**',
        'balance_title' => '💰 <b>YOUR CURRENT BALANCE</b>',
        'balance_total' => 'TOTAL',
        'btn_withdraw' => '💸 WITHDRAW',
        'profile_title' => '👤 <b>YOUR PROFILE</b>',
        'profile_name' => 'NAME',
        'profile_username' => 'USERNAME',
        'profile_id' => 'TELEGRAM ID',
        'profile_balance' => 'BALANCE',
        'profile_today' => 'TODAY',
        'profile_7d' => 'LAST 7 DAYS',
        'profile_all' => 'ALL TIME',
        'profile_numbers' => 'NUMBERS',
        'profile_otps' => 'OTPS',
        'no_username' => 'No username',
        'btn_language' => '🌐 LANGUAGE',
        'lang_select_prompt' => '🌐 <b>SELECT LANGUAGE</b>

Choose your preferred language below:',
        'btn_lang_en' => '🇬🇧 English',
        'btn_lang_bn' => '🇧🇩 বাংলা',
        'lang_changed' => '✅ Language changed to <b>English</b>.',
    ],
    'bn' => [
        'welcome' => '✨👑 *মিয়াএসএমএস-এ স্বাগতম* 👑✨
━━━━━━━━━━━━━━━━━━━━━━
🌐 *বাংলাদেশের #১ প্রিমিয়াম এসএমএস ও ওটিপি প্রোভাইডার*
⚡ *পাওয়ার্ড বাই মিয়াহোস্ট*
━━━━━━━━━━━━━━━━━━━━━━
🚀 তাৎক্ষণিক ভার্চুয়াল নাম্বার
🔐 ১০০% নিরাপদ ও নির্ভরযোগ্য সার্ভিস
💎 প্রিমিয়াম কোয়ালিটির নিশ্চয়তা
🌍 বিশ্বব্যাপী কভারেজ
━━━━━━━━━━━━━━━━━━━━━━
🎉 *স্বাগতম!* নিচের মেনু থেকে শুরু করুন 👇',
        'menu_prompt' => '━━━━━━━━━━━━━━━━━━━━━━
🔹 *নিচের বাটন থেকে আপনার প্রয়োজনীয় অপশন সিলেক্ট করুন* 🔹
━━━━━━━━━━━━━━━━━━━━━━',
        'btn_get_number' => '📞 নাম্বার নিন',
        'btn_search_otp' => '🔍 ওটিপি সার্চ করুন',
        'btn_2fa' => '⚡ 2FA কোড নিন',
        'btn_balance' => '💰 ব্যালেন্স',
        'btn_refer' => 'রেফার করে আয় করুন',
        'btn_profile' => '👤 প্রোফাইল',
        'btn_leaderboard' => '🏆 লিডারবোর্ড',
        'btn_support' => '💬 সাপোর্ট',
        'btn_traffic' => '🚦 ট্রাফিক',
        'btn_admin_panel' => '⚙️ অ্যাডমিন প্যানেল ⚙️',
        'banned' => '🚫 আপনাকে ব্যান করা হয়েছে 🚫',
        'support_text' => '💬 সাপোর্ট 🎧

সাপোর্টের সাথে যোগাযোগ করতে নিচের বাটনে ক্লিক করুন 📩',
        'btn_support_inline' => '💬 সাপোর্ট',
        'btn_developer' => '👨‍💻 ডেভেলপার',
        'btn_active_range' => '📡 লাইভ রেঞ্জ',
        'search_otp_prompt' => '🔍 **যে নাম্বারের ওটিপি সার্চ করবেন সেটি লিখুন:**',
        'balance_title' => '💰 <b>আপনার বর্তমান ব্যালেন্স</b>',
        'balance_total' => 'মোট',
        'btn_withdraw' => '💸 উইথড্র',
        'profile_title' => '👤 <b>আপনার প্রোফাইল</b>',
        'profile_name' => 'নাম',
        'profile_username' => 'ইউজারনেম',
        'profile_id' => 'টেলিগ্রাম আইডি',
        'profile_balance' => 'ব্যালেন্স',
        'profile_today' => 'আজকের',
        'profile_7d' => 'গত ৭ দিন',
        'profile_all' => 'সর্বমোট',
        'profile_numbers' => 'নাম্বার',
        'profile_otps' => 'ওটিপি',
        'no_username' => 'ইউজারনেম নেই',
        'btn_language' => '🌐 ভাষা',
        'lang_select_prompt' => '🌐 <b>ভাষা নির্বাচন করুন</b>

আপনার পছন্দের ভাষা বেছে নিন:',
        'btn_lang_en' => '🇬🇧 English',
        'btn_lang_bn' => '🇧🇩 বাংলা',
        'lang_changed' => '✅ ভাষা <b>বাংলা</b> করা হয়েছে।',
    ],
];
$COUNTRY_MAP = [
    '2376' => ['🇨🇲', 'Cameroon'],
    '2250' => ['🇨🇮', 'Ivory Coast'],
    '2613' => ['🇲🇬', 'Madagascar'],
    '4077' => ['🇷🇴', 'Romania'],
    '237' => ['🇨🇲', 'Cameroon'],
    '225' => ['🇨🇮', 'Ivory Coast'],
    '261' => ['🇲🇬', 'Madagascar'],
    '20' => ['🇪🇬', 'Egypt'],
    '27' => ['🇿🇦', 'South Africa'],
    '234' => ['🇳🇬', 'Nigeria'],
    '254' => ['🇰🇪', 'Kenya'],
    '233' => ['🇬🇭', 'Ghana'],
    '212' => ['🇲🇦', 'Morocco'],
    '213' => ['🇩🇿', 'Algeria'],
    '216' => ['🇹🇳', 'Tunisia'],
    '218' => ['🇱🇾', 'Libya'],
    '249' => ['🇸🇩', 'Sudan'],
    '251' => ['🇪🇹', 'Ethiopia'],
    '252' => ['🇸🇴', 'Somalia'],
    '253' => ['🇩🇯', 'Djibouti'],
    '255' => ['🇹🇿', 'Tanzania'],
    '256' => ['🇺🇬', 'Uganda'],
    '257' => ['🇧🇮', 'Burundi'],
    '258' => ['🇲🇿', 'Mozambique'],
    '260' => ['🇿🇲', 'Zambia'],
    '263' => ['🇿🇼', 'Zimbabwe'],
    '264' => ['🇳🇦', 'Namibia'],
    '265' => ['🇲🇼', 'Malawi'],
    '266' => ['🇱🇸', 'Lesotho'],
    '267' => ['🇧🇼', 'Botswana'],
    '268' => ['🇸🇿', 'Swaziland'],
    '269' => ['🇰🇲', 'Comoros'],
    '220' => ['🇬🇲', 'Gambia'],
    '221' => ['🇸🇳', 'Senegal'],
    '222' => ['🇲🇷', 'Mauritania'],
    '223' => ['🇲🇱', 'Mali'],
    '224' => ['🇬🇳', 'Guinea'],
    '226' => ['🇧🇫', 'Burkina Faso'],
    '227' => ['🇳🇪', 'Niger'],
    '228' => ['🇹🇬', 'Togo'],
    '229' => ['🇧🇯', 'Benin'],
    '230' => ['🇲🇺', 'Mauritius'],
    '231' => ['🇱🇷', 'Liberia'],
    '232' => ['🇸🇱', 'Sierra Leone'],
    '235' => ['🇹🇩', 'Chad'],
    '236' => ['🇨🇫', 'Central African Republic'],
    '238' => ['🇨🇻', 'Cape Verde'],
    '239' => ['🇸🇹', 'Sao Tome and Principe'],
    '240' => ['🇬🇶', 'Equatorial Guinea'],
    '241' => ['🇬🇦', 'Gabon'],
    '242' => ['🇨🇬', 'Congo'],
    '243' => ['🇨🇩', 'DR Congo'],
    '244' => ['🇦🇴', 'Angola'],
    '245' => ['🇬🇼', 'Guinea-Bissau'],
    '247' => ['🇸🇭', 'Saint Helena'],
    '248' => ['🇸🇨', 'Seychelles'],
    '250' => ['🇷🇼', 'Rwanda'],
    '290' => ['🇸🇭', 'Saint Helena'],
    '291' => ['🇪🇷', 'Eritrea'],
    '40' => ['🇷🇴', 'Romania'],
    '44' => ['🇬🇧', 'United Kingdom'],
    '33' => ['🇫🇷', 'France'],
    '49' => ['🇩🇪', 'Germany'],
    '39' => ['🇮🇹', 'Italy'],
    '34' => ['🇪🇸', 'Spain'],
    '31' => ['🇳🇱', 'Netherlands'],
    '32' => ['🇧🇪', 'Belgium'],
    '41' => ['🇨🇭', 'Switzerland'],
    '43' => ['🇦🇹', 'Austria'],
    '46' => ['🇸🇪', 'Sweden'],
    '47' => ['🇳🇴', 'Norway'],
    '45' => ['🇩🇰', 'Denmark'],
    '358' => ['🇫🇮', 'Finland'],
    '351' => ['🇵🇹', 'Portugal'],
    '353' => ['🇮🇪', 'Ireland'],
    '36' => ['🇭🇺', 'Hungary'],
    '48' => ['🇵🇱', 'Poland'],
    '380' => ['🇺🇦', 'Ukraine'],
    '370' => ['🇱🇹', 'Lithuania'],
    '371' => ['🇱🇻', 'Latvia'],
    '372' => ['🇪🇪', 'Estonia'],
    '373' => ['🇲🇩', 'Moldova'],
    '374' => ['🇦🇲', 'Armenia'],
    '375' => ['🇧🇾', 'Belarus'],
    '376' => ['🇦🇩', 'Andorra'],
    '377' => ['🇲🇨', 'Monaco'],
    '381' => ['🇷🇸', 'Serbia'],
    '382' => ['🇲🇪', 'Montenegro'],
    '385' => ['🇭🇷', 'Croatia'],
    '386' => ['🇸🇮', 'Slovenia'],
    '387' => ['🇧🇦', 'Bosnia and Herzegovina'],
    '389' => ['🇲🇰', 'North Macedonia'],
    '350' => ['🇬🇮', 'Gibraltar'],
    '352' => ['🇱🇺', 'Luxembourg'],
    '354' => ['🇮🇸', 'Iceland'],
    '355' => ['🇦🇱', 'Albania'],
    '356' => ['🇲🇹', 'Malta'],
    '357' => ['🇨🇾', 'Cyprus'],
    '359' => ['🇧🇬', 'Bulgaria'],
    '421' => ['🇸🇰', 'Slovakia'],
    '420' => ['🇨🇿', 'Czech Republic'],
    '298' => ['🇫🇴', 'Faroe Islands'],
    '299' => ['🇬🇱', 'Greenland'],
    '1' => ['🇺🇸', 'United States'],
    '7' => ['🇷🇺', 'Russia'],
    '91' => ['🇮🇳', 'India'],
    '92' => ['🇵🇰', 'Pakistan'],
    '880' => ['🇧🇩', 'Bangladesh'],
    '86' => ['🇨🇳', 'China'],
    '81' => ['🇯🇵', 'Japan'],
    '82' => ['🇰🇷', 'South Korea'],
    '84' => ['🇻🇳', 'Vietnam'],
    '66' => ['🇹🇭', 'Thailand'],
    '62' => ['🇮🇩', 'Indonesia'],
    '60' => ['🇲🇾', 'Malaysia'],
    '65' => ['🇸🇬', 'Singapore'],
    '63' => ['🇵🇭', 'Philippines'],
    '95' => ['🇲🇲', 'Myanmar'],
    '94' => ['🇱🇰', 'Sri Lanka'],
    '977' => ['🇳🇵', 'Nepal'],
    '93' => ['🇦🇫', 'Afghanistan'],
    '98' => ['🇮🇷', 'Iran'],
    '90' => ['🇹🇷', 'Turkey'],
    '964' => ['🇮🇶', 'Iraq'],
    '963' => ['🇸🇾', 'Syria'],
    '961' => ['🇱🇧', 'Lebanon'],
    '962' => ['🇯🇴', 'Jordan'],
    '965' => ['🇰🇼', 'Kuwait'],
    '966' => ['🇸🇦', 'Saudi Arabia'],
    '967' => ['🇾🇪', 'Yemen'],
    '968' => ['🇴🇲', 'Oman'],
    '971' => ['🇦🇪', 'United Arab Emirates'],
    '972' => ['🇮🇱', 'Israel'],
    '973' => ['🇧🇭', 'Bahrain'],
    '974' => ['🇶🇦', 'Qatar'],
    '994' => ['🇦🇿', 'Azerbaijan'],
    '995' => ['🇬🇪', 'Georgia'],
    '996' => ['🇰🇬', 'Kyrgyzstan'],
    '992' => ['🇹🇯', 'Tajikistan'],
    '993' => ['🇹🇲', 'Turkmenistan'],
    '998' => ['🇺🇿', 'Uzbekistan'],
    '855' => ['🇰🇭', 'Cambodia'],
    '856' => ['🇱🇦', 'Laos'],
    '976' => ['🇲🇳', 'Mongolia'],
    '850' => ['🇰🇵', 'North Korea'],
    '55' => ['🇧🇷', 'Brazil'],
    '52' => ['🇲🇽', 'Mexico'],
    '54' => ['🇦🇷', 'Argentina'],
    '57' => ['🇨🇴', 'Colombia'],
    '51' => ['🇵🇪', 'Peru'],
    '58' => ['🇻🇪', 'Venezuela'],
    '56' => ['🇨🇱', 'Chile'],
    '593' => ['🇪🇨', 'Ecuador'],
    '591' => ['🇧🇴', 'Bolivia'],
    '595' => ['🇵🇾', 'Paraguay'],
    '598' => ['🇺🇾', 'Uruguay'],
    '502' => ['🇬🇹', 'Guatemala'],
    '503' => ['🇸🇻', 'El Salvador'],
    '504' => ['🇭🇳', 'Honduras'],
    '506' => ['🇨🇷', 'Costa Rica'],
    '507' => ['🇵🇦', 'Panama'],
    '509' => ['🇭🇹', 'Haiti'],
    '501' => ['🇧🇿', 'Belize'],
    '61' => ['🇦🇺', 'Australia'],
    '64' => ['🇳🇿', 'New Zealand'],
    '675' => ['🇵🇬', 'Papua New Guinea'],
    '679' => ['🇫🇯', 'Fiji'],
    '1246' => ['🇧🇧', 'Barbados'],
    '1876' => ['🇯🇲', 'Jamaica'],
    '53' => ['🇨🇺', 'Cuba'],
    '592' => ['🇬🇾', 'Guyana'],
];
$SERVICE_KEYWORDS = [
    'facebook' => 'FACEBOOK',
    'fb' => 'FACEBOOK',
    'instagram' => 'INSTAGRAM',
    'insta' => 'INSTAGRAM',
    'tiktok' => 'TIKTOK',
    'twitter' => 'TWITTER',
    'x.com' => 'TWITTER',
    'snapchat' => 'SNAPCHAT',
    'snap' => 'SNAPCHAT',
    'whatsapp' => 'WHATSAPP',
    'telegram' => 'TELEGRAM',
    'discord' => 'DISCORD',
    'messenger' => 'MESSENGER',
    'linkedin' => 'LINKEDIN',
    'google' => 'GOOGLE',
    'gmail' => 'GOOGLE',
    'amazon' => 'AMAZON',
    'microsoft' => 'MICROSOFT',
    'outlook' => 'MICROSOFT',
    'yahoo' => 'YAHOO',
    'paypal' => 'PAYPAL',
    'binance' => 'BINANCE',
    'coinbase' => 'COINBASE',
    'spotify' => 'SPOTIFY',
    'netflix' => 'NETFLIX',
    'uber' => 'UBER',
    'apple' => 'APPLE',
    'icloud' => 'APPLE',
    'bkash' => 'BKASH',
    'nagad' => 'NAGAD',
    'stripe' => 'STRIPE',
    'line' => 'LINE',
    'wechat' => 'WECHAT',
    'viber' => 'VIBER',
    'signal' => 'SIGNAL',
    'pubg' => 'PUBG',
    'free fire' => 'FREE FIRE',
];
$SVC_ICONS = [
    'FACEBOOK' => '📘',
    'INSTAGRAM' => '📸',
    'WHATSAPP' => '💬',
    'TELEGRAM' => '✈️',
    'TIKTOK' => '🎵',
    'IMO' => '💙',
    'TWILIO' => '🔔',
    'BOLT' => '⚡',
    'UBER' => '🚕',
    'DISCORD' => '🎮',
    'TINDER' => '🔥',
    'ALIPAY' => '💳',
    'VERIFY' => '✅',
    'LETZ' => '🎯',
    'GOOGLE' => '🔍',
    'TWITTER' => '🐦',
    'SNAPCHAT' => '👻',
    'PAYPAL' => '💰',
    'AMAZON' => '📦',
    'MICROSOFT' => '🪟',
    'APPLE' => '🍎',
];
$GLOBALS["PE_IDS"] = [
    'telegram' => '5271801931814165886',
    'instagram' => '5269682734820777950',
    'facebook' => '5269427536453984598',
    'tiktok' => '5271527792641595125',
    'x' => '5269500885905468781',
    'whatsapp' => '5271536803482981220',
    'discord' => '5807892405306791778',
    'uber' => '5298715455316303708',
    'up' => '5244837092042750681',
    'down' => '5246762912428603768',
    'add' => '5397916757333654639',
    'setting' => '5341715473882955310',
    '1st' => '5440539497383087970',
    '2st' => '5447203607294265305',
    '3rd' => '5453902265922376865',
    'free' => '5406756500108501710',
    'msg' => '5253742260054409879',
    'chain_icon' => '5271604874419647061',
    'status' => '5231200819986047254',
    'home' => '5416041192905265756',
    'gift_box' => '5970074171449808121',
    'delete' => '5422557736330106570',
    'refer_btn' => '5420396762189831222',
    'get_number_btn' => '5382357040008021292',
    'cross' => '5420130255174145507',
    'stop' => '5956074558044770726',
    'ban' => '5420323339723881652',
    'done' => '6298670698948724690',
    'nagad' => '5352985330628730418',
    'bkash' => '5348469219761626211',
    'rocket' => '5346042941196507141',
    'binance' => '5348212415077064131',
    'live' => '5355102594886833928',
    'channel' => '6215074610845585917',
    'admin' => '5350396951407895212',
    'waiting' => '6217721388736712699',
    'back' => '5267490665117275176',
    'leader_board' => '5280769763398671636',
    'money' => '6233367447789899509',
    'change_number' => '5402186569006210455',
    'google' => '5429558795015593080',
    'microsoft' => '5979047775470358891',
    'snapchat' => '5429398137468919845',
    'amazon' => '5431358656895568355',
    'viber' => '5429470576387335368',
    'twitter' => '5431899135580087595',
    'netflix' => '5431641055290235797',
    'spotify' => '5429235839244739644',
    'chatgpt' => '5429503209548847635',
    'imo' => '5431378937731129128',
    'wallet' => '5429105001655999635',
    'support' => '5303138782004924588',
    'withdraw' => '5445221832074483553',
    'traffic' => '5429571662737611814',
    'invite' => '5384394344859974865',
];
$GLOBALS["PE_FLAGS"] = [
    '🇺🇸' => '5913463998522592692',
    '🇺🇦' => '5911406692007941050',
    '🇵🇱' => '5913550391789752571',
    '🇰🇿' => '5913724621433082323',
    '🇨🇳' => '5913779335021466780',
    '🇦🇿' => '5911197578640233518',
    '🇪🇺' => '5911106310585193018',
    '🇦🇲' => '5913272455866093666',
    '🇷🇺' => '5913274246867456342',
    '🇺🇿' => '5911051846104912282',
    '🇩🇪' => '5911096835887337583',
    '🇯🇵' => '5913293711659241040',
    '🇹🇷' => '5910995113881901195',
    '🇧🇾' => '5911011185649521599',
    '🇬🇧' => '5913443365499703513',
    '🇮🇳' => '5913754823643107921',
    '🇧🇷' => '5911148568768418614',
    '🇿🇲' => '5913564754160389778',
    '🇾🇪' => '5913346492512341993',
    '🇻🇳' => '5913428887164949581',
    '🇨🇲' => '5911172109484167745',
    '🇨🇮' => '5222233374948602940',
    '🇲🇬' => '5913766918271012920',
    '🇷🇴' => '5913460373570195273',
    '🇨🇫' => '5913443245240619222',
    '🇹🇬' => '5913423260757790970',
    '🇧🇯' => '5913735869952430547',
    '🇸🇱' => '5911210450657218661',
    '🇧🇩' => '5911365056594973179',
    '🇰🇷' => '5913371673905598425',
    '🇬🇶' => '5911306279967529251',
    '🇬🇱' => '5292014752283774878',
    '🇫🇴' => '5296469342039327674',
    '🇧🇳' => '5911336409163109113',
    '🇧🇬' => '5294329219965272288',
    '🇧🇫' => '5913407764515786948',
    '🇪🇷' => '5433723401464198287',
    '🇲🇼' => '5433968339154122439',
    '🇲🇷' => '5433859405898594234',
    '🇳🇷' => '5434131139889478358',
    '🇸🇦' => '4985897134424328239',
    '🇹🇴' => '5433640100573491806',
    '🇹🇻' => '5433684690923961019',
    '🇹🇼' => '5366187256937726720',
    '🇭🇰' => '5292166459118606932',
    '🇲🇴' => '6323557758096377611',
    '🇨🇺' => '5431551436502611633',
    '🇰🇵' => '5434142701941437163',
    '🇻🇪' => '5434009132753499322',
    '🇸🇾' => '5433910876786670092',
    '🇲🇲' => '5433666360003540231',
    '🇳🇮' => '5334807849418003620',
    '🇬🇳' => '5913471858312744319',
    '🇰🇪' => '5222279743415531561',
    '🇻🇦' => '5911211932420938860',
    '🇻🇺' => '5913511535220625585',
    '🇺🇾' => '5913623088406204470',
    '🇦🇪' => '5913726554168365343',
    '🇺🇬' => '5913488939397681980',
    '🇹🇲' => '5913315521503170180',
    '🇹🇳' => '5911332947419468671',
    '🇹🇹' => '5911228635548750294',
    '🇹🇭' => '5913617968805187987',
    '🇹🇿' => '5911418949844603556',
    '🇹🇯' => '5911287639809463107',
    '🇨🇭' => '5913271227505448072',
    '🇸🇪' => '5911156510162949403',
    '🇸🇿' => '5913374525763883286',
    '🇸🇷' => '5913275539652611719',
    '🇸🇩' => '5911387497799094470',
    '🇪🇸' => '5911193287967904547',
    '🇱🇰' => '5911293163137406640',
    '🇸🇸' => '5911406262511211744',
    '🇿🇦' => '5911203119148044594',
    '🇸🇴' => '5911397852965244436',
    '🇸🇧' => '5911482712929080608',
    '🇸🇮' => '5913431983836368644',
    '🇸🇰' => '5913751666842145020',
    '🇸🇬' => '5911531460808051849',
    '🇸🇨' => '5911185183364616913',
    '🇷🇸' => '5913592598433369871',
    '🇸🇳' => '5910995302860461643',
    '🇸🇹' => '5913574331937462345',
    '🇸🇲' => '5913587968458625465',
    '🇼🇸' => '5913325971158602854',
    '🇰🇳' => '5913691898077253637',
    '🇻🇨' => '5911318941531116255',
    '🇱🇨' => '5911243659344351824',
    '🇵🇸' => '5913684768431541668',
    '🇷🇼' => '5911455229433352234',
    '🇶🇦' => '5911260864983339619',
    '🇵🇷' => '5911504350974317480',
    '🇵🇹' => '5911023653939581472',
    '🇵🇭' => '5911268638874145162',
    '🇵🇪' => '5911207993935925780',
    '🇵🇾' => '5911014265141072316',
    '🇵🇬' => '5911107251183030903',
    '🇵🇦' => '5913428968769327174',
    '🇵🇼' => '5911283903187915549',
    '🇵🇰' => '5913705895375672082',
    '🇴🇲' => '5913570801474343473',
    '🇳🇴' => '5913617397574537046',
    '🇳🇬' => '5911143844304393105',
    '🇳🇪' => '5911270086278124251',
    '🇳🇿' => '5913640044937089340',
    '🇳🇱' => '5913367645226275100',
    '🇳🇵' => '5913496520014958723',
    '🇳🇦' => '5911108535378252443',
    '🇲🇿' => '5911333419865871464',
    '🇲🇦' => '5911482111633658301',
    '🇲🇪' => '5913239436157522151',
    '🇲🇳' => '5911041383564580038',
    '🇲🇨' => '5911245347266500057',
    '🇲🇩' => '5913456847402045950',
    '🇲🇻' => '5913501399097806832',
    '🇲🇱' => '5911305266355245916',
    '🇲🇹' => '5911023714069123567',
    '🇧🇲' => '5913680005312811090',
    '🇲🇶' => '5911378005921370347',
    '🇲🇭' => '5913235935759175692',
    '🇲🇺' => '5913291113204027321',
    '🇲🇽' => '5913687302462246518',
    '🇫🇲' => '5911271104185373336',
    '🇲🇾' => '5913654360063087453',
    '🇲🇰' => '5913394029210374721',
    '🇱🇺' => '5913390842344640293',
    '🇱🇹' => '5911172315642597775',
    '🇱🇮' => '5911166650580734660',
    '🇱🇾' => '5911236989260140996',
    '🇱🇷' => '5913324167272337727',
    '🇰🇮' => '5911294443037660118',
    '🇽🇰' => '5911433681582429010',
    '🇰🇼' => '5913290705182134003',
    '🇰🇬' => '5911202161370337549',
    '🇱🇦' => '5913718526874489279',
    '🇱🇻' => '5913738489882480243',
    '🇱🇧' => '5911504273664905447',
    '🇱🇸' => '5911059881988723711',
    '🇮🇩' => '5913479361620611038',
    '🇮🇷' => '5911308891307643032',
    '🇮🇶' => '5911382442622587735',
    '🇮🇪' => '5913440715504881532',
    '🇮🇱' => '5911471936856134692',
    '🇮🇹' => '5913688444923547525',
    '🇯🇲' => '5913232280742006526',
    '🇯🇴' => '5913234136167878475',
    '🇮🇸' => '5911047899029967246',
    '🇭🇺' => '5913767635530551104',
    '🇭🇳' => '5911406889576436289',
    '🇭🇹' => '5913459789454643194',
    '🇬🇾' => '5913579412883771480',
    '🇬🇼' => '5911398694778836149',
    '🇬🇹' => '5913324858762072330',
    '🇬🇩' => '5913228063084121946',
    '🇬🇷' => '5911210399117611448',
    '🇬🇭' => '5913391155877252952',
    '🇬🇪' => '5913434771270144023',
    '🇬🇲' => '5913657267755945883',
    '🇬🇦' => '5911037896051137264',
    '🇫🇷' => '5913605586414473124',
    '🇫🇮' => '5911041344909873378',
    '🇫🇯' => '5911393832875856716',
    '🇪🇹' => '5911078333168227043',
    '🇩🇴' => '5911152099231536123',
    '🇩🇲' => '5911377121158107430',
    '🇩🇯' => '5911407709915190157',
    '🇩🇰' => '5911206009661034712',
    '🇨🇾' => '5911023550860366409',
    '🇨🇷' => '5911261745451635030',
    '🇨🇬' => '5911338788574990168',
    '🇨🇩' => '5913770362834783827',
    '🇰🇲' => '5911338582416560604',
    '🇰🇭' => '5913699998385573485',
    '🇨🇦' => '5913623736946265914',
    '🇨🇻' => '5913571501554012193',
    '🇹🇩' => '5913299849167507310',
    '🇨🇿' => '5911198691036764307',
    '🇨🇱' => '5911470957603592832',
    '🇨🇴' => '5913773060074246009',
    '🇧🇮' => '5913766441529642752',
    '🇧🇼' => '5911513782722499475',
    '🇧🇦' => '5913700002680541032',
    '🇧🇴' => '5913638795101606133',
    '🇧🇹' => '5913236734623093021',
    '🇦🇷' => '5913573356979884082',
    '🇦🇺' => '5913632326880858455',
    '🇦🇹' => '5911338831524664592',
    '🇧🇸' => '5911451643135660214',
    '🇧🇭' => '5913581663446634403',
    '🇧🇧' => '5911016996740272263',
    '🇧🇪' => '5913529642802745141',
    '🇧🇿' => '5913355005137522807',
    '🇦🇬' => '5913389025573475085',
    '🇦🇴' => '5913753316109586411',
    '🇦🇩' => '5911314702398396902',
    '🇩🇿' => '5913782968563800236',
    '🇦🇱' => '5911357458797826163',
    '🇿🇼' => '5911092502265336396',
    '🇪🇬' => '5913694831539916769',
    '🇪🇨' => '5911273865849347408',
    '🇪🇪' => '5910986042910969906',
    '🇭🇷' => '5913692684056269311',
    '🇦🇫' => '5913492040364068694',
    '🇸🇻' => '5913238624408703010',
];
$GLOBALS["PE_EMOJI_ID"] = [
    '📞' => '5382357040008021292',
    '💰' => '6233367447789899509',
    '💵' => '6233367447789899509',
    '💸' => '6233367447789899509',
    '🏆' => '5280769763398671636',
    '💬' => '5253742260054409879',
    '📩' => '5253742260054409879',
    '⚙️' => '5341715473882955310',
    '⚙' => '5341715473882955310',
    '🚫' => '5420323339723881652',
    '⛔' => '5420323339723881652',
    '✅' => '6298670698948724690',
    '🔓' => '6298670698948724690',
    '❌' => '5420130255174145507',
    '🔙' => '5267490665117275176',
    '◀️' => '5267490665117275176',
    '◀' => '5267490665117275176',
    '📡' => '5355102594886833928',
    '📢' => '6215074610845585917',
    '⏳' => '6217721388736712699',
    '🎁' => '5970074171449808121',
    '🔗' => '5271604874419647061',
    '🔄' => '5402186569006210455',
    '🗑️' => '5422557736330106570',
    '🗑' => '5422557736330106570',
    '➕' => '5397916757333654639',
    '📊' => '5231200819986047254',
    '📈' => '5231200819986047254',
];
$GLOBALS["PE_EXTRA_IDS"] = [
    '👋' => '5247133031235329609',
    '🔜' => '5440621591387980068',
    '❓' => '6113685078825505075',
    '👇' => '5231102735817918643',
    '⚠' => '5395358455768837479',
    '💝' => '5192879906295397710',
    '⭕' => '5188699696230573320',
    '🤑' => '5310177404474390190',
    '💳' => '5999336376342940892',
    '⌛' => '5386367538735104399',
    '👤' => '5249053508681883137',
    '👛' => '5215420556089776398',
    '📥' => '5443127283898405358',
    '📆' => '5199740957636970134',
    '➡' => '6269085886177087845',
    '🎄' => '6266905086467773719',
    '✏' => '5395444784611480792',
    '✍' => '4951897026552922930',
    '😽' => '6127238488078163452',
    '⏰' => '5348236797606379943',
    '🔔' => '5458603043203327669',
    '💱' => '5402186569006210455',
    '🟢' => '5416081784641168838',
    'ℹ' => '5334544901428229844',
    '🎉' => '6267117038808870117',
    '🌐' => '6206141766064674936',
    '🆔' => '5841276284155467413',
    '🔑' => '5256248974767046755',
    '🔐' => '6114136544312824398',
    '🔧' => '5341715473882955310',
    '🌍' => '5780471598922337683',
    '🌎' => '6206141766064674936',
    '🌏' => '6206141766064674936',
    '🗝' => '5256248974767046755',
    '📅' => '5199740957636970134',
    '📝' => '5192739271886282680',
    '👥' => '5249053508681883137',
    '😒' => '5334763399299506604',
    '🖥' => '5334880948259427772',
    '🌟' => '5337102391244263212',
    '🕓' => '5336983442125001376',
    '❔' => '5336850036145823599',
    '🔥' => '5337267511261960341',
    '🔢' => '5352862640592949843',
    '📁' => '5352721946054268944',
    '🚀' => '5352597830089347330',
    '📍' => '5352922460897452503',
    '🔤' => '5352727417842606016',
    '📣' => '5352980533150259581',
    '📤' => '5353001161878182134',
    '✨' => '5352552689983067014',
    '🔹' => '5352638632278660622',
    '🎙' => '5355102594886833928',
    '📴' => '5352974971167611327',
    '📱' => '5337132498965010628',
    '🫂' => '5420145051336485498',
    '🏢' => '5420156334215565595',
    '🛡' => '5190447043545438788',
    '🤝' => '5192805934073685937',
    '👀' => '5190645917711114179',
    '🕹' => '5193100774988617665',
    '🧪' => '5190781475468915802',
    '🎨' => '5190751148704833975',
    '📂' => '5257969839313526622',
    '📌' => '5318986077455795572',
    '🔍' => '5463352748751753567',
    '📶' => '5429353834881261942',
    '🚦' => '5429571662737611814',
    '🔸' => '5429576112323732785',
    '➖' => '5870818207383686839',
    '🥇' => '5440539497383087970',
    '🥈' => '5447203607294265305',
    '🥉' => '5453902265922376865',
    '🏠' => '5416041192905265756',
    '⬆' => '5244837092042750681',
    '⬇' => '5246762912428603768',
    '🛑' => '5956074558044770726',
    '🆓' => '5406756500108501710',
];
$GLOBALS["PE_EXTRA_BASE"] = [
    '🌎' => '🌐',
    '🌏' => '🌐',
    '🗝' => '🔑',
    '📅' => '📆',
    '👥' => '👤',
];
$GLOBALS["PE_KEYWORD_KEY"] = [
    'refer' => 'refer_btn',
    'telegram' => 'telegram',
    'instagram' => 'instagram',
    'facebook' => 'facebook',
    'tiktok' => 'tiktok',
    'whatsapp' => 'whatsapp',
    'discord' => 'discord',
    'uber' => 'uber',
    'bkash' => 'bkash',
    'nagad' => 'nagad',
    'rocket' => 'rocket',
    'binance' => 'binance',
    'google' => 'google',
    'gmail' => 'google',
    'microsoft' => 'microsoft',
    'snapchat' => 'snapchat',
    'amazon' => 'amazon',
    'viber' => 'viber',
    'twitter' => 'twitter',
    'netflix' => 'netflix',
    'spotify' => 'spotify',
    'chatgpt' => 'chatgpt',
    'imo' => 'imo',
];
$GLOBALS["PE_LABEL_KEY"] = [
    'balance' => 'wallet',
    'ব্যালেন্স' => 'wallet',
    'support' => 'support',
    'সাপোর্ট' => 'support',
    'withdraw' => 'withdraw',
    'উইথড্র' => 'withdraw',
    'traffic' => 'traffic',
    'live traffic' => 'traffic',
    'invite friend' => 'invite',
    'leaderboard' => 'leader_board',
    'লিডারবোর্ড' => 'leader_board',
];
$GLOBALS["PE_WORD_KEYS"] = ['imo'];
$GLOBALS["PE_BMP"] = [
    8505,
    8987,
    9193,
    9194,
    9200,
    9203,
    9654,
    9664,
    9728,
    9729,
    9742,
    9745,
    9749,
    9851,
    9881,
    9888,
    9889,
    9917,
    9940,
    9989,
    9993,
    9997,
    9999,
    10004,
    10006,
    10024,
    10052,
    10060,
    10062,
    10067,
    10071,
    10084,
    10133,
    10134,
    10135,
    10145,
    11013,
    11014,
    11015,
    11088,
    11093,
];


// ==================== DATABASE ====================
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('sqlite:' . DATABASE_FILE);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_TIMEOUT, 15);
        $pdo->exec('PRAGMA busy_timeout=15000');
        try {
            if (strtolower((string)$pdo->query('PRAGMA journal_mode')->fetchColumn()) !== 'wal') $pdo->exec('PRAGMA journal_mode=WAL');   // several webhook requests can run at once
        } catch (Throwable $e) {}
        $pdo->exec('PRAGMA synchronous=NORMAL');
        $pdo->exec('PRAGMA temp_store=MEMORY');
        $pdo->exec('PRAGMA cache_size=-8000');      // 8 MB page cache
        try { $pdo->exec('PRAGMA mmap_size=67108864'); } catch (Throwable $e) {}
        if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() < 3) {   // tables are (re)checked only once
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            user_id TEXT PRIMARY KEY, balance REAL DEFAULT 0, total_numbers INTEGER DEFAULT 0,
            referral_count INTEGER DEFAULT 0, lang TEXT DEFAULT 'en', full_name TEXT, username TEXT)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS switches (name TEXT PRIMARY KEY, state TEXT NOT NULL CHECK (state IN ('ON','OFF')))");
        $pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (key TEXT PRIMARY KEY, value TEXT NOT NULL)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS range_db (number TEXT PRIMARY KEY, user_id TEXT, range_text TEXT, country TEXT)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS paid_sms (sms_key TEXT PRIMARY KEY, user_id TEXT, otp TEXT)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS withdraw_requests (payment_id TEXT PRIMARY KEY, user_id TEXT, method TEXT, amount REAL, number TEXT, status TEXT, timestamp TEXT)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS user_stats (user_id TEXT, type TEXT, ts INTEGER)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_stats_user ON user_stats (user_id, type, ts)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS banned_users (user_id TEXT PRIMARY KEY)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS user_data (user_id TEXT PRIMARY KEY, data TEXT)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS active_numbers (number TEXT PRIMARY KEY, user_id TEXT, range_text TEXT, ts INTEGER)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS seen_updates (update_id INTEGER PRIMARY KEY)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS kv (section TEXT PRIMARY KEY, data TEXT NOT NULL)");
        $pdo->exec("CREATE TABLE IF NOT EXISTS rt (k TEXT PRIMARY KEY, v TEXT, ts INTEGER)");
        // columns added by the newest version (safe to repeat: only added when missing)
        $addcol = function (string $table, string $col, string $def) use ($pdo) {
            $have = array_column($pdo->query("PRAGMA table_info($table)")->fetchAll(PDO::FETCH_ASSOC), 'name');
            if (!in_array($col, $have, true)) $pdo->exec("ALTER TABLE $table ADD COLUMN $col $def");
        };
        $addcol('users', 'referred_by', 'TEXT');
        $addcol('users', 'ref_earned', 'REAL DEFAULT 0');
        $addcol('users', 'ref_state', 'TEXT');   // referral flow: pending_join -> pending_otp -> done (NULL = old referral)
        $addcol('range_db', 'sid', "TEXT DEFAULT ''");
        $addcol('active_numbers', 'sid', "TEXT DEFAULT ''");
        // one-time on upgrade: NUMBER TEMPLATE V2 + SHORT SMS are ON by default (the admin can still switch them off later)
        $pdo->exec("INSERT INTO switches (name, state) VALUES ('number_template_v2', 'ON') ON CONFLICT(name) DO UPDATE SET state = 'ON'");
        $pdo->exec("INSERT INTO switches (name, state) VALUES ('short_sms', 'ON') ON CONFLICT(name) DO UPDATE SET state = 'ON'");
        $pdo->exec('PRAGMA user_version=3');
        }
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function kv_load(string $section): array {
    $v = q('SELECT data FROM kv WHERE section = ?', [$section])->fetchColumn();
    if ($v === false) return [];
    $d = json_decode($v, true);
    return is_array($d) ? $d : [];
}

function kv_save(string $section, array $data): void {
    q('INSERT INTO kv (section, data) VALUES (?, ?) ON CONFLICT(section) DO UPDATE SET data = excluded.data',
      [$section, json_encode($data, JSON_UNESCAPED_UNICODE)]);
}

// ---- runtime store (see RtMap) ----
function rt_get(string $k) {
    $v = q('SELECT v FROM rt WHERE k = ?', [$k])->fetchColumn();
    return $v === false ? null : json_decode((string)$v, true);
}
function rt_set(string $k, $val): void {
    q('INSERT INTO rt (k, v, ts) VALUES (?, ?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v, ts = excluded.ts',
      [$k, json_encode($val, JSON_UNESCAPED_UNICODE), time()]);
}
function rt_del(string $k): void { q('DELETE FROM rt WHERE k = ?', [$k]); }

// ---- switches ----
function get_switch(string $name, bool $default = false): bool {
    $s = q('SELECT state FROM switches WHERE name = ?', [$name])->fetchColumn();
    return $s === false ? $default : ($s === 'ON');
}

function set_switch(string $name, bool $on): void {
    q('INSERT INTO switches (name, state) VALUES (?, ?) ON CONFLICT(name) DO UPDATE SET state = excluded.state',
      [$name, $on ? 'ON' : 'OFF']);
}

// ---- site settings ----
function setting_get(string $key, $default = null) {
    $v = q('SELECT value FROM site_settings WHERE key = ?', [$key])->fetchColumn();
    return $v === false ? $default : $v;
}

function setting_set(string $key, $value): void {
    q('INSERT INTO site_settings (key, value) VALUES (?, ?) ON CONFLICT(key) DO UPDATE SET value = excluded.value',
      [$key, (string)$value]);
}

function get_otp_rate(): float {
    $r = (float)setting_get('otp_rate', DEFAULT_OTP_RATE);
    return $r > 0 ? $r : DEFAULT_OTP_RATE;
}
function set_otp_rate(float $r): void { setting_set('otp_rate', $r); }

// ---- JSON settings (service_prices, country_prices, force_join ...) ----
function settings_json(string $key): array {
    $v = json_decode((string)setting_get($key, ''), true);
    return is_array($v) ? $v : [];
}
function settings_json_save(string $key, array $a): void {
    setting_set($key, json_encode($a, JSON_UNESCAPED_UNICODE));
}

// ==================== SERVICE / COUNTRY PRICING ====================
// Each service (Instagram, Facebook ...) can have its own OTP payout, and each country can have one price for ALL
// services. A service/country without its own price keeps using the global OTP RATE.
function svc_key($name): string { return preg_replace('/[^a-z0-9]/', '', strtolower((string)$name)); }

function get_service_price($sid): ?float {
    if ($sid === null || $sid === '') return null;
    $prices = settings_json('service_prices');
    $val = $prices[$sid] ?? null;
    if ($val === null) {
        $key = svc_key($sid);
        foreach ($prices as $k => $v) {
            if (svc_key($k) === $key) { $val = $v; break; }
        }
    }
    if ($val === null || !is_numeric($val)) return null;
    return (float)$val > 0 ? (float)$val : null;
}

function set_service_price($sid, ?float $price): void {
    $prices = settings_json('service_prices');
    $stamps = settings_json('service_price_ts');
    if ($price === null || $price <= 0) {
        unset($prices[$sid], $stamps[$sid]);
    } else {
        $prices[$sid] = $price;
        $stamps[$sid] = microtime(true);
    }
    settings_json_save('service_prices', $prices);
    settings_json_save('service_price_ts', $stamps);
}

function get_country_price($cname): ?float {
    $raw = settings_json('country_prices');
    $val = $raw[$cname] ?? null;
    if ($val === null || !is_numeric($val)) return null;
    return (float)$val > 0 ? (float)$val : null;
}

function set_country_price($cname, ?float $price): void {
    $prices = settings_json('country_prices');
    $stamps = settings_json('country_price_ts');
    if ($price === null || $price <= 0) {
        unset($prices[$cname], $stamps[$cname]);
    } else {
        $prices[$cname] = $price;
        $stamps[$cname] = microtime(true);
    }
    settings_json_save('country_prices', $prices);
    settings_json_save('country_price_ts', $stamps);
}

/** Price of this country inside this service. When both exist, the one the admin set LAST wins. null = global OTP RATE. */
function get_effective_price($sid, $cname): ?float {
    $sp = get_service_price($sid);
    $cp = $cname ? get_country_price($cname) : null;
    if ($sp === null) return $cp;
    if ($cp === null) return $sp;
    $s_stamps = settings_json('service_price_ts');
    $s_ts = $s_stamps[$sid] ?? null;
    if ($s_ts === null) {
        $key = svc_key($sid);
        foreach ($s_stamps as $k => $v) {
            if (svc_key($k) === $key) { $s_ts = $v; break; }
        }
    }
    $c_ts = settings_json('country_price_ts')[$cname] ?? 0;
    return (float)$c_ts >= (float)($s_ts ?? 0) ? $cp : $sp;
}

/** BDT to pay for one OTP: service + country the number was taken for; else the service detected from the SMS; else the global rate. */
function get_rate_for_otp($sid = null, ?string $full_sms = null, $number = null): float {
    $cname = $number ? get_country_info($number)[1] : null;
    $price = get_effective_price($sid, $cname);
    if ($price === null && $full_sms) $price = get_effective_price(detect_service($full_sms), $cname);
    return $price !== null ? $price : get_otp_rate();
}

// ==================== REFER CONTROL ====================
function ref_setting(string $key, float $default): float {
    $v = setting_get($key, null);
    if ($v === null || !is_numeric($v)) return $default;
    return (float)$v >= 0 ? (float)$v : $default;
}
function set_ref_setting(string $key, float $value): void { setting_set($key, $value); }
function get_referral_bonus(): float { return ref_setting('referral_bonus', DEFAULT_REFERRAL_BONUS); }
function get_ref_commission(): float { return ref_setting('ref_commission', DEFAULT_REF_COMMISSION); }
function is_ref_commission_on(): bool { return get_switch('ref_commission', false); }
function calc_ref_commission(): float { return round(get_ref_commission(), 4); }
function add_referral_earning($uid, float $amount): void {
    get_user($uid);
    q('UPDATE users SET ref_earned = ROUND(COALESCE(ref_earned, 0) + ?, 4) WHERE user_id = ?', [$amount, (string)$uid]);
}

// ==================== MULTI NUMBER (2 / 3 NUMBERS PER CLICK) ====================
function get_numbers_per_click(): int {
    if (get_switch('multi_num_3', false)) return 3;
    if (get_switch('multi_num_2', false)) return 2;
    return 1;
}

// ---- services on/off ----
function get_disabled_services(): array {
    $rows = q("SELECT name FROM switches WHERE name LIKE 'svc\\_%' ESCAPE '\\' AND state = 'OFF'")->fetchAll(PDO::FETCH_COLUMN);
    return array_map(fn($n) => substr($n, 4), $rows);
}
function is_service_enabled($sid): bool { return get_switch('svc_' . $sid, true); }
function set_service_enabled($sid, bool $en): void { set_switch('svc_' . $sid, $en); }

// ---- main-menu buttons ----
function is_button_enabled(string $key): bool {
    global $DEFAULT_BUTTON_FLAGS;
    return get_switch($key, $DEFAULT_BUTTON_FLAGS[$key] ?? true);
}
function set_button_enabled(string $key, bool $en): void { set_switch($key, $en); }
function get_button_flags(): array {
    global $DEFAULT_BUTTON_FLAGS;
    $o = [];
    foreach ($DEFAULT_BUTTON_FLAGS as $k => $d) $o[$k] = get_switch($k, $d);
    return $o;
}

// ---- payment methods ----
function is_payment_method_enabled(string $key): bool {
    global $DEFAULT_PAYMENT_FLAGS;
    return get_switch($key, $DEFAULT_PAYMENT_FLAGS[$key] ?? true);
}
function set_payment_method_enabled(string $key, bool $en): void { set_switch($key, $en); }
function get_payment_flags(): array {
    global $DEFAULT_PAYMENT_FLAGS;
    $o = [];
    foreach ($DEFAULT_PAYMENT_FLAGS as $k => $d) $o[$k] = get_switch($k, $d);
    return $o;
}

function get_min_withdraw_map(): array {
    global $PAYMENT_METHOD_LABELS;
    $o = [];
    foreach ($PAYMENT_METHOD_LABELS as $k => $_) {
        $v = (float)setting_get('min_wd_' . $k, DEFAULT_MIN_WITHDRAW);
        $o[$k] = $v > 0 ? $v : DEFAULT_MIN_WITHDRAW;
    }
    return $o;
}

function get_min_withdraw(?string $key = null): float {
    $m = get_min_withdraw_map();
    if ($key === null) {
        $en = [];
        foreach ($m as $k => $a) if (is_payment_method_enabled($k)) $en[] = $a;
        return $en ? min($en) : (float)DEFAULT_MIN_WITHDRAW;
    }
    return $m[$key] ?? (float)DEFAULT_MIN_WITHDRAW;
}
function set_min_withdraw(string $key, float $amount): void { setting_set('min_wd_' . $key, $amount); }

// ---- number manage ----
function is_old_number_delete_on(): bool { return get_switch('old_number_delete', false); }
function set_old_number_delete(bool $b): void { set_switch('old_number_delete', $b); }
function is_number_template_v2_on(): bool { return get_switch('number_template_v2', true); }
function set_number_template_v2(bool $b): void { set_switch('number_template_v2', $b); }

// ---- SHORT SMS (works only while NUMBER TEMPLATE V2 is ON) ----
// ON (default, while V2 is ON): OTP messages show only number + OTP (no full SMS text) and the
//   OTP group message is short too.  OFF: the full SMS text is shown again.
function is_short_sms_on(): bool { return is_number_template_v2_on() && get_switch('short_sms', true); }
function set_short_sms(bool $b): void { set_switch('short_sms', $b); }

// ---- service design ----
function get_service_design(): int {
    global $SERVICE_DESIGN_NAMES;
    $v = (int)setting_get('service_design', DEFAULT_SERVICE_DESIGN);
    return isset($SERVICE_DESIGN_NAMES[$v]) ? $v : DEFAULT_SERVICE_DESIGN;
}
function set_service_design(int $v): void { setting_set('service_design', $v); }

// ==================== USERS / BALANCE ====================
function is_admin($uid): bool { global $ADMINS; return in_array((int)$uid, $ADMINS, true); }

function user_exists($uid): bool {
    return (bool)q('SELECT 1 FROM users WHERE user_id = ?', [(string)$uid])->fetchColumn();
}

function get_user($uid): array {
    $uid = (string)$uid;
    $row = q('SELECT * FROM users WHERE user_id = ?', [$uid])->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        q('INSERT OR IGNORE INTO users (user_id, balance) VALUES (?, 0)', [$uid]);
        $row = q('SELECT * FROM users WHERE user_id = ?', [$uid])->fetch(PDO::FETCH_ASSOC);
    }
    return $row;
}

function get_all_users(): array {
    return q('SELECT user_id FROM users ORDER BY rowid')->fetchAll(PDO::FETCH_COLUMN);
}

function update_db_balance($uid, float $amount): float {
    $uid = (string)$uid;
    get_user($uid);
    q('UPDATE users SET balance = ROUND(balance + ?, 2) WHERE user_id = ?', [$amount, $uid]);
    return (float)q('SELECT balance FROM users WHERE user_id = ?', [$uid])->fetchColumn();
}

/** Deduct only if funds are sufficient. Returns new balance or null. */
function try_deduct_balance($uid, float $amount): ?float {
    $uid = (string)$uid;
    get_user($uid);
    $st = q('UPDATE users SET balance = ROUND(balance - ?, 2) WHERE user_id = ? AND balance >= ?', [$amount, $uid, $amount]);
    if ($st->rowCount() < 1) return null;
    return (float)q('SELECT balance FROM users WHERE user_id = ?', [$uid])->fetchColumn();
}

function touch_user_profile(array $from): void {
    $uid = (string)$from['id'];
    $name = trim(($from['first_name'] ?? '') . ' ' . ($from['last_name'] ?? ''));
    q('UPDATE users SET full_name = ?, username = ? WHERE user_id = ?', [$name, $from['username'] ?? null, $uid]);
}

function get_user_lang($uid): string {
    global $TEXTS;
    $row = q('SELECT lang FROM users WHERE user_id = ?', [(string)$uid])->fetchColumn();
    return ($row !== false && isset($TEXTS[$row])) ? $row : DEFAULT_LANG;
}

function set_user_lang($uid, string $lang): void {
    global $TEXTS;
    if (!isset($TEXTS[$lang])) $lang = DEFAULT_LANG;
    get_user($uid);
    q('UPDATE users SET lang = ? WHERE user_id = ?', [$lang, (string)$uid]);
}

function tr($uid, string $key): string {
    global $TEXTS;
    $lang = get_user_lang($uid);
    return $TEXTS[$lang][$key] ?? ($TEXTS['en'][$key] ?? '');
}

function is_menu_btn(string $text, string $key): bool {
    global $TEXTS;
    return $text === ($TEXTS['en'][$key] ?? null) || $text === ($TEXTS['bn'][$key] ?? null);
}

// ---- ban ----
function is_user_banned($uid): bool {
    return (bool)q('SELECT 1 FROM banned_users WHERE user_id = ?', [(string)$uid])->fetchColumn();
}
function ban_user($uid): bool {
    if (is_user_banned($uid)) return false;
    q('INSERT INTO banned_users (user_id) VALUES (?)', [(string)$uid]);
    return true;
}
function unban_user($uid): bool {
    if (!is_user_banned($uid)) return false;
    q('DELETE FROM banned_users WHERE user_id = ?', [(string)$uid]);
    return true;
}
function load_banned_users(): array {
    return q('SELECT user_id FROM banned_users ORDER BY rowid')->fetchAll(PDO::FETCH_COLUMN);
}

// ---- referral ----
function get_referral_count($uid): int {
    return (int)q('SELECT referral_count FROM users WHERE user_id = ?', [(string)$uid])->fetchColumn();
}
function update_referral_count($uid, int $count): void {
    get_user($uid);
    q('UPDATE users SET referral_count = ? WHERE user_id = ?', [$count, (string)$uid]);
}

// ==================== REFERRAL FLOW (anti-fake) ====================
// 1) /start with a referral link  -> the link is only REMEMBERED (ref_state = 'pending_join').
// 2) The referral is COUNTED only when the new user has completed force-join (immediately when
//    force-join is OFF)                                        -> ref_state = 'pending_otp'.
// 3) The referrer's BALANCE BONUS is paid only after the referred user receives at least ONE
//    real OTP (paid once)                                       -> ref_state = 'done'.
// Old referrals (ref_state IS NULL) are left untouched and count as active.
function ref_register($uid, $referrer): bool {
    $uid = (string)$uid;
    $ref = (string)$referrer;
    if ($uid === $ref || !user_exists($ref) || !user_exists($uid)) return false;
    $st = q("UPDATE users SET referred_by = ?, ref_state = 'pending_join' WHERE user_id = ? AND (referred_by IS NULL OR referred_by = '') AND ref_state IS NULL", [$ref, $uid]);
    return $st->rowCount() > 0;
}

/** Count the referral once force-join is complete (or force-join is OFF). $joined = true skips the check. */
function ref_try_count($uid, ?bool $joined = null): bool {
    $uid = (string)$uid;
    $row = q('SELECT referred_by, ref_state FROM users WHERE user_id = ?', [$uid])->fetch(PDO::FETCH_ASSOC);
    if (!$row || ($row['ref_state'] ?? '') !== 'pending_join') return false;
    if ($joined === null) {
        $joined = true;
        if (fj_active() && !is_admin($uid)) {
            try {
                $joined = !array_filter(fj_statuses($uid), fn($s) => !$s[1]);
            } catch (Throwable $e) {
                $joined = false;
            }
        }
    }
    if (!$joined) return false;
    // exactly once: only the request that flips the state counts the referral
    $st = q("UPDATE users SET ref_state = 'pending_otp' WHERE user_id = ? AND ref_state = 'pending_join'", [$uid]);
    if ($st->rowCount() < 1) return false;
    $ref = (string)($row['referred_by'] ?? '');
    if ($ref === '') return false;
    q('UPDATE users SET referral_count = COALESCE(referral_count, 0) + 1 WHERE user_id = ?', [$ref]);
    $new_count = get_referral_count($ref);
    try {   // keep the referred list used by the YOUR REFERRAL report
        db()->exec('BEGIN IMMEDIATE');
        $rd = kv_load('referral_data');
        $rd[$ref]['referred'][] = ['id' => $uid, 'time' => date('c')];
        kv_save('referral_data', $rd);
        db()->exec('COMMIT');
    } catch (Throwable $e) {
        try { db()->exec('ROLLBACK'); } catch (Throwable $e2) {}
    }
    send_message($ref, "🎉 <b>NEW REFERRAL!</b>\n\n<blockquote>🗝️ ID: <code>$uid</code>\n👥 TOTAL REFERS: $new_count\n💰 BONUS "
        . format_balance(get_referral_bonus()) . ' BDT — added after this user receives their first OTP</blockquote>', null, 'HTML');
    return true;
}

/** Called after an OTP of $uid was credited: pays the referrer's bonus once. */
function ref_try_bonus($uid): void {
    $uid = (string)$uid;
    $row = q('SELECT referred_by, ref_state FROM users WHERE user_id = ?', [$uid])->fetch(PDO::FETCH_ASSOC);
    $state = $row['ref_state'] ?? null;
    if ($state === 'pending_join') ref_try_count($uid);
    elseif ($state !== 'pending_otp') return;
    $st = q("UPDATE users SET ref_state = 'done' WHERE user_id = ? AND ref_state = 'pending_otp'", [$uid]);
    if ($st->rowCount() < 1) return;
    $ref = (string)($row['referred_by'] ?? '');
    $bonus = get_referral_bonus();
    if ($ref === '' || $bonus <= 0) return;
    update_db_balance($ref, $bonus);
    add_referral_earning($ref, $bonus);
    send_message($ref, "💰 <b>REFERRAL BONUS ADDED!</b>\n\n<blockquote>🗝️ ID: <code>$uid</code> received their first OTP\n💵 +"
        . format_balance($bonus) . ' BDT</blockquote>', null, 'HTML');
}

// ---- user_data (per-user conversation state, persisted) ----
function ud_all($uid): array {
    global $UD_CACHE;
    $uid = (string)$uid;
    if (!isset($UD_CACHE[$uid])) {
        $v = q('SELECT data FROM user_data WHERE user_id = ?', [$uid])->fetchColumn();
        $d = $v !== false ? json_decode($v, true) : [];
        $UD_CACHE[$uid] = is_array($d) ? $d : [];
    }
    return $UD_CACHE[$uid];
}
function ud_save($uid, array $d): void {
    global $UD_CACHE;
    $uid = (string)$uid;
    $UD_CACHE[$uid] = $d;
    q('INSERT INTO user_data (user_id, data) VALUES (?, ?) ON CONFLICT(user_id) DO UPDATE SET data = excluded.data',
      [$uid, json_encode($d, JSON_UNESCAPED_UNICODE)]);
}
function ud($uid, string $key, $default = null) {
    $d = ud_all($uid);
    return array_key_exists($key, $d) && $d[$key] !== null ? $d[$key] : $default;
}
function ud_set($uid, string $key, $value): void {
    $d = ud_all($uid);
    $d[$key] = $value;
    ud_save($uid, $d);
}
function ud_clear($uid): void { ud_save($uid, []); }

// ==================== STATS ====================
function add_number_taken($uid, int $count = 1): void {
    $now = time();
    for ($i = 0; $i < $count; $i++) q("INSERT INTO user_stats (user_id, type, ts) VALUES (?, 'number', ?)", [(string)$uid, $now]);
}
function add_otp_received($uid): void {
    q("INSERT INTO user_stats (user_id, type, ts) VALUES (?, 'otp', ?)", [(string)$uid, time()]);
}
function stat_count(string $uid, string $type, int $since = 0): int {
    return (int)q('SELECT COUNT(*) FROM user_stats WHERE user_id = ? AND type = ? AND ts >= ?', [$uid, $type, $since])->fetchColumn();
}
function today_midnight(): int { return strtotime('today'); }

function get_user_stats($uid): array {
    $uid = (string)$uid;
    $m = today_midnight();
    $d7 = time() - 7 * 86400;
    return [
        'total_numbers' => stat_count($uid, 'number'), 'total_otps' => stat_count($uid, 'otp'),
        'today_numbers' => stat_count($uid, 'number', $m), 'today_otps' => stat_count($uid, 'otp', $m),
        'last7d_numbers' => stat_count($uid, 'number', $d7 + 1), 'last7d_otps' => stat_count($uid, 'otp', $d7 + 1),
    ];
}

function get_global_system_stats(): array {
    $m = today_midnight();
    $d7 = time() - 7 * 86400;
    $c = fn($type, $since) => (int)q('SELECT COUNT(*) FROM user_stats WHERE type = ? AND ts >= ?', [$type, $since])->fetchColumn();
    return [$c('number', $m), $c('otp', $m), $c('number', $d7), $c('otp', $d7), $c('number', 0), $c('otp', 0)];
}

// ==================== OTP CREDIT (only once per SMS) ====================
function credit_otp_if_new(string $sms_key, $uid, ?string $otp_code = null, ?float $rate = null): bool {
    $uid = (string)$uid;
    $st = q('INSERT OR IGNORE INTO paid_sms (sms_key, user_id, otp) VALUES (?, ?, ?)', [$sms_key, $uid, $otp_code]);
    if ($st->rowCount() < 1) return false;
    update_db_balance($uid, $rate ?? get_otp_rate());
    add_otp_received($uid);
    try {
        if (is_ref_commission_on()) {
            $ref = q('SELECT referred_by FROM users WHERE user_id = ?', [$uid])->fetchColumn();
            $comm = calc_ref_commission();
            if ($ref && $comm > 0 && !is_user_banned($ref)) {
                update_db_balance($ref, $comm);
                add_referral_earning($ref, $comm);
            }
        }
    } catch (Throwable $e) {
        echo 'Referral commission error: ' . $e->getMessage() . "\n";
    }
    try {
        ref_try_bonus($uid);
    } catch (Throwable $e) {
        echo 'Referral bonus error: ' . $e->getMessage() . "\n";
    }
    return true;
}

// ==================== RANGE DB / ACTIVE NUMBERS ====================
function save_number_range_info($uid, string $number, string $range_text, string $sid = ''): void {
    $n = normalize_number($number);
    [$flag, $name] = get_country_info($n);
    q('INSERT INTO range_db (number, user_id, range_text, country, sid) VALUES (?, ?, ?, ?, ?)
       ON CONFLICT(number) DO UPDATE SET user_id = excluded.user_id, range_text = excluded.range_text, country = excluded.country, sid = excluded.sid',
      [$n, (string)$uid, $range_text, "$flag $name", $sid]);
}

function get_range_record($number): ?array {
    $r = q('SELECT * FROM range_db WHERE number = ?', [normalize_number($number)])->fetch(PDO::FETCH_ASSOC);
    return $r ?: null;
}

function set_active_number(string $num, $uid, string $range_text, string $sid = ''): void {
    q('INSERT INTO active_numbers (number, user_id, range_text, ts, sid) VALUES (?, ?, ?, ?, ?)
       ON CONFLICT(number) DO UPDATE SET user_id = excluded.user_id, range_text = excluded.range_text, ts = excluded.ts, sid = excluded.sid',
      [$num, (string)$uid, $range_text, time(), $sid]);
}

// ==================== HELPERS ====================
function normalize_number($n): string { return preg_replace('/\D/', '', (string)$n); }

function mask_number(string $n): string {
    return strlen($n) > 6 ? substr($n, 0, 4) . '****' . substr($n, -6) : $n;
}

function format_balance($b): string { return number_format((float)$b, 2, '.', ''); }

function h($s): string { return htmlspecialchars((string)$s, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function extract_otp(?string $text): string {
    if (!$text || $text === 'No Content') return 'N/A';
    // 123-456 / 123 456 (WhatsApp etc.)
    if (preg_match('/(?<!\d)(?<!\d[ -])(\d{3})(?:\s|-|–)(\d{3})(?![ -]?\d)/u', $text, $m)) return $m[1] . $m[2];
    // a code standing on its own, then a code stuck to letters
    if (preg_match('/\b(\d{4,8})\b/', $text, $m)) return $m[1];
    if (preg_match('/(?<!\d)(\d{4,8})(?!\d)/', $text, $m)) return $m[1];
    return 'N/A';
}

// ==================== PREFIX ON / OFF (per user) ====================
function split_country_code($num): array {
    static $two = ['20','27','30','31','32','33','34','36','39','40','41','43','44','45','46','47','48','49',
        '51','52','53','54','55','56','57','58','60','61','62','63','64','65','66','81','82','84','86',
        '90','91','92','93','94','95','98'];
    $d = preg_replace('/\D/', '', (string)$num);
    $first = substr($d, 0, 1);
    $size = ($first === '1' || $first === '7') ? 1 : (in_array(substr($d, 0, 2), $two, true) ? 2 : 3);
    return [substr($d, 0, $size), (string)substr($d, $size)];
}
function is_prefix_off($uid): bool { return !empty(kv_load('prefix_off')[(string)$uid]); }
function set_prefix_off($uid, bool $off): void {
    $p = kv_load('prefix_off');
    if ($off) $p[(string)$uid] = true; else unset($p[(string)$uid]);
    kv_save('prefix_off', $p);
}
function apply_prefix_pref(string $text, bool $off): string {
    if (!$off) return $text;
    return preg_replace_callback('/<code>\+(\d{8,15})<\/code>/',
        fn($m) => '<code>' . split_country_code($m[1])[1] . '</code>', $text);
}
function utf16_len(string $t): int { return intdiv(strlen(mb_convert_encoding($t, 'UTF-16LE', 'UTF-8')), 2); }

// Change the numbers inside an already sent message, keeping its formatting (entities)
function swap_numbers_in_message(array $msg, array $nums, bool $off): ?array {
    $u = mb_convert_encoding($msg['text'] ?? '', 'UTF-16LE', 'UTF-8');
    $entities = $msg['entities'] ?? [];
    $changed = false;
    foreach ($entities as $i => $ent) {
        if ($ent['type'] !== 'code') continue;
        $start = $entities[$i]['offset'];
        $len = $entities[$i]['length'];
        $cur = mb_convert_encoding(substr($u, $start * 2, $len * 2), 'UTF-8', 'UTF-16LE');
        foreach ($nums as $n) {
            $local = split_country_code($n)[1];
            if ($cur !== ($off ? "+$n" : $local)) continue;
            $new = $off ? $local : "+$n";
            $diff = utf16_len($new) - $len;
            $u = substr($u, 0, $start * 2) . mb_convert_encoding($new, 'UTF-16LE', 'UTF-8') . substr($u, ($start + $len) * 2);
            foreach ($entities as $k => $other) {
                if ($other['offset'] > $start) $entities[$k]['offset'] += $diff;
                elseif ($other['offset'] + $other['length'] >= $start + $len) $entities[$k]['length'] += $diff;
            }
            $changed = true;
            break;
        }
    }
    return $changed ? [mb_convert_encoding($u, 'UTF-8', 'UTF-16LE'), $entities] : null;
}

function is_valid_bangladesh_number(string $n): bool {
    $n = preg_replace('/\D/', '', $n);
    return strlen($n) === 11 && str_starts_with($n, '01');
}
function is_valid_binance_id(string $n): bool {
    $l = strlen(preg_replace('/\D/', '', $n));
    return $l >= 6 && $l <= 15;
}
function is_range_request(string $p): bool { return str_contains(strtoupper($p), 'X'); }
function is_referral_request(string $p): bool { return $p !== '' && ctype_digit($p); }

function generate_payment_id(): string {
    $chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
    $o = '';
    for ($i = 0; $i < 20; $i++) $o .= $chars[random_int(0, 35)];
    return $o;
}

function get_country_info($number): array {
    global $COUNTRY_MAP;
    static $prefixes = null;
    if ($prefixes === null) {
        $prefixes = array_map('strval', array_keys($COUNTRY_MAP));
        usort($prefixes, fn($a, $b) => strlen($b) <=> strlen($a));
    }
    $clean = str_replace(['+', ' ', '-'], '', trim((string)$number));
    foreach ($prefixes as $p) {
        if (str_starts_with($clean, $p)) return $COUNTRY_MAP[$p];
    }
    return ['🌍', 'Unknown'];
}

function detect_service(?string $sms): string {
    global $SERVICE_KEYWORDS;
    if (!$sms) return 'SMS SERVICE';
    $low = mb_strtolower($sms);
    $kw = $SERVICE_KEYWORDS;
    $keys = array_keys($kw);
    usort($keys, fn($a, $b) => strlen((string)$b) <=> strlen((string)$a));
    foreach ($keys as $k) {
        if (str_contains($low, (string)$k)) return $kw[$k];
    }
    return 'SMS SERVICE';
}

// ==================== 2FA (TOTP, pure PHP) ====================
function base32_decode_str(string $s): ?string {
    $s = strtoupper(str_replace(' ', '', $s));
    $s = rtrim($s, '=');
    if ($s === '' || !preg_match('/^[A-Z2-7]+$/', $s)) return null;
    $map = array_flip(str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'));
    $bits = '';
    foreach (str_split($s) as $c) $bits .= str_pad(decbin($map[$c]), 5, '0', STR_PAD_LEFT);
    $out = '';
    foreach (str_split($bits, 8) as $byte) {
        if (strlen($byte) === 8) $out .= chr(bindec($byte));
    }
    return $out;
}

function generate_2fa_code(string $secret): array {
    $clean = trim(str_replace(' ', '', $secret));
    $key = base32_decode_str($clean);
    if ($key === null) return [null, null];
    $counter = intdiv(time(), 30);
    $hash = hash_hmac('sha1', pack('J', $counter), $key, true);
    $offset = ord($hash[19]) & 0x0F;
    $bin = ((ord($hash[$offset]) & 0x7F) << 24) | (ord($hash[$offset + 1]) << 16)
         | (ord($hash[$offset + 2]) << 8) | ord($hash[$offset + 3]);
    return [str_pad((string)($bin % 1000000), 6, '0', STR_PAD_LEFT), $clean];
}

// ==================== PREMIUM EMOJI ENGINE STATE ====================
$PE_PREMIUM = [];
$PE_REVERSE = [];
$PE_CUSTOM = [];
$PE_PACK = [];
$PE_MISSING = [];
$PE_OFF_UNTIL = 0.0;
$PE_LAST_ERROR = '';
$PE_BAD = [];                 // "base|id" => true
$PE_VERIFY = ['done' => false, 'tries' => 0, 'bad' => [], 'total' => 0];
$PE_BYPASS = false;
$PE_BMP_SET = [];
$PE_VS16 = "\u{FE0F}";

function pe_init(): void {
    global $PE_PREMIUM, $PE_REVERSE, $PE_CUSTOM, $PE_PACK, $PE_BMP_SET, $PE_BAD, $PE_VERIFY, $PE_OFF_UNTIL, $PE_LAST_ERROR;
    $PE_PREMIUM = kv_load('premium_users');
    $PE_REVERSE = kv_load('premium_text_map');
    $PE_CUSTOM = kv_load('premium_custom_map');
    $PE_PACK = kv_load('premium_pack_map');
    $PE_BMP_SET = array_flip($GLOBALS['PE_BMP']);
    $st = kv_load('pe_verify_state');
    if ($st) {
        $PE_BAD = is_array($st['bad_map'] ?? null) ? $st['bad_map'] : [];
        if (is_array($st['verify'] ?? null)) $PE_VERIFY = array_merge($PE_VERIFY, $st['verify']);
    }
    $PE_OFF_UNTIL = (float)setting_get('pe_off_until', 0);
    $PE_LAST_ERROR = (string)setting_get('pe_last_error', '');
}
function pe_off_for(int $sec): void {
    global $PE_OFF_UNTIL;
    $PE_OFF_UNTIL = microtime(true) + $sec;
    setting_set('pe_off_until', $PE_OFF_UNTIL);
}

function pe_split(string $t): array {
    $chars = preg_split('//u', $t, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $cps = array_map(fn($c) => mb_ord($c, 'UTF-8'), $chars);
    return [$chars, $cps];
}

function pe_is_emoji_cp(int $c): bool {
    global $PE_BMP_SET;
    return ($c >= 0x1F300 && $c <= 0x1FAFF) || isset($PE_BMP_SET[$c]);
}

function pe_emoji_len(array $cps, int $i): int {
    $n = count($cps);
    $c = $cps[$i];
    if ($c >= 0x1F1E6 && $c <= 0x1F1FF) {
        if ($i + 1 < $n && $cps[$i + 1] >= 0x1F1E6 && $cps[$i + 1] <= 0x1F1FF) return 2;
        return 0;
    }
    if (!pe_is_emoji_cp($c)) return 0;
    $j = $i + 1;
    while ($j < $n) {
        $d = $cps[$j];
        if ($d === 0xFE0F || $d === 0x20E3 || ($d >= 0x1F3FB && $d <= 0x1F3FF)) {
            $j++;
        } elseif ($d === 0x200D && $j + 1 < $n && pe_is_emoji_cp($cps[$j + 1])) {
            $j += 2;
        } else {
            break;
        }
    }
    return $j - $i;
}

function pe_has_any(string $text): bool {
    [$chars, $cps] = pe_split($text);
    for ($i = 0, $n = count($cps); $i < $n; $i++) {
        if (pe_emoji_len($cps, $i)) return true;
    }
    return false;
}

function pe_lookup(string $tok): ?string {
    global $PE_CUSTOM, $PE_PACK, $PE_BAD, $PE_VS16;
    $base = str_replace($PE_VS16, '', $tok);
    $tables = [
        ['t' => $PE_CUSTOM, 'extra' => false],
        ['t' => $GLOBALS['PE_EMOJI_ID'], 'extra' => false],
        ['t' => $GLOBALS['PE_EXTRA_IDS'], 'extra' => true],
        ['t' => $PE_PACK, 'extra' => false],
    ];
    foreach ($tables as $tb) {
        $v = $tb['t'][$tok] ?? ($tb['t'][$base] ?? null);
        if ($v) {
            if ($tb['extra'] && isset($PE_BAD[$base . '|' . $v])) continue;
            return (string)$v;
        }
    }
    return $GLOBALS['PE_FLAGS'][$tok] ?? null;
}

function pe_note_missing(string $tok): void {
    global $PE_MISSING, $PE_VS16;
    $k = str_replace($PE_VS16, '', $tok);
    $PE_MISSING[$k] = ($PE_MISSING[$k] ?? 0) + 1;
}

function pe_swap(string $text, array &$budget): string {
    [$chars, $cps] = pe_split($text);
    $out = [];
    $n = count($chars);
    $i = 0;
    while ($i < $n) {
        $k = pe_emoji_len($cps, $i);
        if (!$k) {
            $out[] = $chars[$i];
            $i++;
            continue;
        }
        $tok = implode('', array_slice($chars, $i, $k));
        $cid = pe_lookup($tok);
        if ($cid && $budget[0] < 90) {
            $budget[0]++;
            $out[] = '<tg-emoji emoji-id="' . $cid . '">' . $tok . '</tg-emoji>';
        } elseif (!$cid && PE_DROP_UNMAPPED) {
            pe_note_missing($tok);
            $nxt = $i + $k;
            if ($nxt < $n && $chars[$nxt] === ' ') {
                $last = $out ? mb_substr(end($out), -1) : '';
                if (!$out || $last === ' ' || $last === "\n") $i++;
            }
        } else {
            $out[] = $tok;
        }
        $i += $k;
    }
    return implode('', $out);
}

function pe_html(string $text): string {
    $parts = preg_split('/(<[^>]*>)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    $out = [];
    $skip = 0;
    $budget = [0];
    foreach ($parts as $p) {
        if (strlen($p) > 1 && $p[0] === '<' && substr($p, -1) === '>') {
            $low = strtolower($p);
            if (preg_match('/^<\/?(code|pre|tg-emoji)/', $low)) {
                $skip = max($skip + (str_starts_with($low, '</') ? -1 : 1), 0);
            }
            $out[] = $p;
        } elseif ($skip) {
            $out[] = $p;
        } else {
            $out[] = pe_swap($p, $budget);
        }
    }
    return implode('', $out);
}

function pe_md_to_html(string $t): string {
    [$ch, $cps] = pe_split($t);
    $n = count($ch);
    $out = [];
    $i = 0;
    $bold = $ital = false;
    $bt = chr(96);
    $bt3 = str_repeat($bt, 3);
    $esc = fn($s) => htmlspecialchars($s, ENT_NOQUOTES, 'UTF-8');
    $find = function (string $needle, int $from) use ($ch, $n) {
        $len = mb_strlen($needle);
        for ($x = $from; $x + $len <= $n; $x++) {
            if (implode('', array_slice($ch, $x, $len)) === $needle) return $x;
        }
        return -1;
    };
    while ($i < $n) {
        $c = $ch[$i];
        if ($c === '\\' && $i + 1 < $n) {
            $out[] = $esc($ch[$i + 1]);
            $i += 2;
            continue;
        }
        if (implode('', array_slice($ch, $i, 3)) === $bt3) {
            $j = $find($bt3, $i + 3);
            if ($j !== -1) {
                $out[] = '<pre>' . $esc(implode('', array_slice($ch, $i + 3, $j - $i - 3))) . '</pre>';
                $i = $j + 3;
                continue;
            }
        }
        if ($c === $bt) {
            $j = $find($bt, $i + 1);
            if ($j !== -1) {
                $out[] = '<code>' . $esc(implode('', array_slice($ch, $i + 1, $j - $i - 1))) . '</code>';
                $i = $j + 1;
                continue;
            }
        }
        if ($c === '*') {
            $bold = !$bold;
            $out[] = $bold ? '<b>' : '</b>';
        } elseif ($c === '_') {
            $ital = !$ital;
            $out[] = $ital ? '<i>' : '</i>';
        } elseif ($c === '[') {
            $rest = implode('', array_slice($ch, $i));
            if (preg_match('/^\[([^\]]+)\]\(([^)]+)\)/u', $rest, $m)) {
                $out[] = '<a href="' . htmlspecialchars($m[2], ENT_QUOTES, 'UTF-8') . '">' . $esc($m[1]) . '</a>';
                $i += mb_strlen($m[0]);
                continue;
            }
            $out[] = '[';
        } else {
            $out[] = $esc($c);
        }
        $i++;
    }
    if ($bold) $out[] = '</b>';
    if ($ital) $out[] = '</i>';
    return preg_replace('/<(b|i)><\/\1>/', '', implode('', $out));
}

function pe_button(array &$b, bool $is_reply): bool {
    global $PE_REVERSE, $PE_VS16;
    if (!empty($b['icon_custom_emoji_id'])) return false;
    $text = $b['text'] ?? null;
    if (!is_string($text) || $text === '') return false;
    [$chars, $cps] = pe_split($text);
    $icon = null;
    $kept = [];
    $n = count($chars);
    for ($i = 0; $i < $n;) {
        $k = pe_emoji_len($cps, $i);
        if ($k) {
            $cid = pe_lookup(implode('', array_slice($chars, $i, $k)));
            if ($cid === null) pe_note_missing(implode('', array_slice($chars, $i, $k)));
            elseif ($icon === null) $icon = $cid;
            $i += $k;
        } else {
            $kept[] = $chars[$i];
            $i++;
        }
    }
    $clean = trim(preg_replace('/\s+/u', ' ', implode('', $kept)));
    if ($clean === '') return false;
    $low = mb_strtolower($clean);
    $words = ' ' . preg_replace('/[^\w]+/u', ' ', $low) . ' ';
    $matched = false;
    foreach ($GLOBALS['PE_KEYWORD_KEY'] as $kw => $name) {
        $kw = (string)$kw;
        $hit = in_array($kw, $GLOBALS['PE_WORD_KEYS'], true) ? str_contains($words, ' ' . $kw . ' ') : str_contains($low, $kw);
        if ($hit && isset($GLOBALS['PE_IDS'][$name])) {
            $icon = $GLOBALS['PE_IDS'][$name];
            $matched = true;
            break;
        }
    }
    if (!$matched) {
        $label = $GLOBALS['PE_LABEL_KEY'][$low] ?? null;
        if ($label && isset($GLOBALS['PE_IDS'][$label])) $icon = $GLOBALS['PE_IDS'][$label];
    }
    if ($icon === null && $clean === $text) return false;
    if ($icon !== null) $b['icon_custom_emoji_id'] = (string)$icon;
    if ($clean !== $text) {
        $b['text'] = $clean;
        if ($is_reply && ($PE_REVERSE[$clean] ?? null) !== $text) {
            $PE_REVERSE[$clean] = $text;
            kv_save('premium_text_map', $PE_REVERSE);
        }
    }
    return true;
}

function pe_markup($rm): ?array {
    if (!is_array($rm)) return null;
    if (isset($rm['inline_keyboard'])) { $key = 'inline_keyboard'; $is_reply = false; }
    elseif (isset($rm['keyboard'])) { $key = 'keyboard'; $is_reply = true; }
    else return null;
    $changed = false;
    foreach ($rm[$key] as $ri => $row) {
        foreach ($row as $bi => $b) {
            if (is_array($b) && pe_button($b, $is_reply)) {
                $rm[$key][$ri][$bi] = $b;
                $changed = true;
            }
        }
    }
    return $changed ? $rm : null;
}

function pe_transform(string $endpoint, array $data): ?array {
    global $PE_PREMIUM;
    $chat_id = $data['chat_id'] ?? null;
    if ($chat_id === null) return null;
    if (PE_PREMIUM_ONLY && empty($PE_PREMIUM[(string)$chat_id])) return null;
    $new = $data;
    $changed = false;
    $pm = isset($data['parse_mode']) && is_string($data['parse_mode']) ? $data['parse_mode'] : '';
    foreach ([['text', 'entities'], ['caption', 'caption_entities']] as [$key, $ent]) {
        $v = $data[$key] ?? null;
        if (!is_string($v) || !empty($data[$ent])) continue;
        if ($pm === 'HTML') {
            $nv = pe_html($v);
        } elseif ($pm === 'Markdown' && pe_has_any($v)) {
            $nv = pe_html(pe_md_to_html($v));
            $new['parse_mode'] = 'HTML';
        } elseif ($pm === '' && pe_has_any($v)) {
            $nv = pe_html(htmlspecialchars($v, ENT_NOQUOTES, 'UTF-8'));
            $new['parse_mode'] = 'HTML';
        } else {
            continue;
        }
        if ($nv !== $v) {
            $new[$key] = $nv;
            $changed = true;
        }
    }
    $nrm = pe_markup($data['reply_markup'] ?? null);
    if ($nrm !== null) {
        $new['reply_markup'] = $nrm;
        $changed = true;
    }
    return $changed ? $new : null;
}

// ==================== TELEGRAM API ====================
/** One reusable curl handle per host: the TCP/TLS connection stays open between calls (keep-alive),
 *  so only the first call to a host pays the handshake. */
function curl_pooled(string $url) {
    static $pool = [];
    $host = (string)parse_url($url, PHP_URL_HOST);
    if (!isset($pool[$host])) $pool[$host] = curl_init();
    else curl_reset($pool[$host]);   // clears the options, keeps the open connection
    return $pool[$host];
}

function curl_json(string $url, ?array $payload, array $headers, int $timeout, int $connect = 5): ?array {
    $ch = curl_pooled($url);
    $opts = [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_CONNECTTIMEOUT => $connect,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_ENCODING => '',          // accept gzip / deflate (smaller, faster answers)
        CURLOPT_TCP_KEEPALIVE => 1,
        CURLOPT_FORBID_REUSE => false,
        CURLOPT_FRESH_CONNECT => false,
    ];
    if (defined('CURL_HTTP_VERSION_2TLS')) $opts[CURLOPT_HTTP_VERSION] = CURL_HTTP_VERSION_2TLS;
    if ($payload !== null) {
        $opts[CURLOPT_POST] = true;
        $opts[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    curl_setopt_array($ch, $opts);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    if ($res === false) return ['ok' => false, 'description' => 'curl: ' . $err, 'error_code' => 0];
    $d = json_decode($res, true);
    return is_array($d) ? $d : ['ok' => false, 'description' => 'bad json', 'error_code' => 0];
}

function tg_raw(string $method, array $data = [], int $timeout = 30): array {
    return curl_json('https://api.telegram.org/bot' . BOT_TOKEN . '/' . $method, $data,
        ['Content-Type: application/json'], $timeout);
}

/** Several Telegram calls at the same time. $calls = [key => [method, data]] → [key => decoded answer]. */
function tg_raw_multi(array $calls, int $timeout = 10): array {
    $mh = curl_multi_init();
    $hs = [];
    foreach ($calls as $key => [$method, $data]) {
        $ch = curl_init('https://api.telegram.org/bot' . BOT_TOKEN . '/' . $method);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_ENCODING => '',
        ]);
        curl_multi_add_handle($mh, $ch);
        $hs[$key] = $ch;
    }
    do {
        $st = curl_multi_exec($mh, $active);
        if ($active && curl_multi_select($mh, 0.5) === -1) usleep(10000);
    } while ($active && $st === CURLM_OK);
    $out = [];
    foreach ($hs as $key => $ch) {
        $res = curl_multi_getcontent($ch);
        $d = ($res !== null && $res !== '') ? json_decode($res, true) : null;
        $out[$key] = is_array($d) ? $d : ['ok' => false, 'description' => 'curl: ' . curl_error($ch), 'error_code' => 0];
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);
    return $out;
}

function pe_should_run(string $endpoint): bool {
    global $PE_BYPASS, $PE_OFF_UNTIL;
    static $eps = ['sendMessage', 'editMessageText', 'editMessageCaption', 'editMessageReplyMarkup',
                   'sendPhoto', 'sendDocument', 'sendVideo', 'sendAnimation', 'sendAudio'];
    return PE_ENABLED && in_array($endpoint, $eps, true) && !$PE_BYPASS && microtime(true) >= $PE_OFF_UNTIL;
}

function pe_fallback_ok(array $res): bool {
    global $PE_LAST_ERROR, $PE_OFF_UNTIL;
    $desc = (string)($res['description'] ?? '');
    if (($res['error_code'] ?? 0) !== 400) return false;
    if (stripos($desc, 'not modified') !== false) return false;
    $PE_LAST_ERROR = $desc;
    setting_set('pe_last_error', $desc);
    echo "[premium-emoji] fallback to normal message: $desc\n";
    return true;
}

function tg(string $method, array $data = [], int $timeout = 30): array {
    global $PE_OFF_UNTIL;
    $new = null;
    if (pe_should_run($method)) {
        try { $new = pe_transform($method, $data); } catch (Throwable $e) { echo "[premium-emoji] transform skipped: {$e->getMessage()}\n"; }
    }
    if ($new === null) return tg_raw($method, $data, $timeout);
    $res = tg_raw($method, $new, $timeout);
    if (!($res['ok'] ?? false) && pe_fallback_ok($res)) {
        $res = tg_raw($method, $data, $timeout);
        pe_off_for(120);
    }
    return $res;
}

/** multipart upload (documents created in memory) */
function tg_upload(string $method, array $fields, string $field, string $content, string $filename): array {
    global $PE_OFF_UNTIL;
    $send = function (array $f) use ($method, $field, $content, $filename) {
        $tmp = tempnam(sys_get_temp_dir(), 'tgd');
        file_put_contents($tmp, $content);
        if (isset($f['reply_markup']) && is_array($f['reply_markup'])) {
            $f['reply_markup'] = json_encode($f['reply_markup'], JSON_UNESCAPED_UNICODE);
        }
        $f[$field] = new CURLFile($tmp, 'text/plain', $filename);
        $ch = curl_init('https://api.telegram.org/bot' . BOT_TOKEN . '/' . $method);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $f, CURLOPT_TIMEOUT => 60, CURLOPT_CONNECTTIMEOUT => 5]);
        $res = curl_exec($ch);
        curl_close($ch);
        @unlink($tmp);
        $d = $res === false ? null : json_decode($res, true);
        return is_array($d) ? $d : ['ok' => false, 'description' => 'upload failed', 'error_code' => 0];
    };
    $new = null;
    if (pe_should_run($method)) {
        try { $new = pe_transform($method, $fields); } catch (Throwable $e) { $new = null; }
    }
    if ($new === null) return $send($fields);
    $res = $send($new);
    if (!($res['ok'] ?? false) && pe_fallback_ok($res)) {
        $res = $send($fields);
        pe_off_for(120);
    }
    return $res;
}

// ---- thin wrappers ----
function send_message($chat_id, string $text, ?array $kb = null, ?string $pm = null, array $extra = []): array {
    $d = ['chat_id' => $chat_id, 'text' => $text];
    if ($pm) $d['parse_mode'] = $pm;
    if ($kb) $d['reply_markup'] = $kb;
    $r = tg('sendMessage', array_merge($d, $extra));
    if (!($r['ok'] ?? false)) echo "sendMessage fail ($chat_id): " . ($r['description'] ?? '?') . "\n";
    return $r;
}

function edit_text($chat_id, $message_id, string $text, ?string $pm = null, ?array $kb = null): array {
    $d = ['chat_id' => $chat_id, 'message_id' => $message_id, 'text' => $text];
    if ($pm) $d['parse_mode'] = $pm;
    if ($kb) $d['reply_markup'] = $kb;
    $r = tg('editMessageText', $d);
    if (!($r['ok'] ?? false)) echo "editMessageText fail: " . ($r['description'] ?? '?') . "\n";
    return $r;
}

function edit_markup($chat_id, $message_id, ?array $kb): array {
    return tg('editMessageReplyMarkup', ['chat_id' => $chat_id, 'message_id' => $message_id,
        'reply_markup' => $kb ?: ['inline_keyboard' => []]]);
}

function delete_message($chat_id, $message_id): array {
    return tg('deleteMessage', ['chat_id' => $chat_id, 'message_id' => $message_id]);
}

function send_doc($chat_id, string $content, string $filename, ?string $caption = null, ?array $kb = null, ?string $pm = null): array {
    $f = ['chat_id' => $chat_id];
    if ($caption !== null) $f['caption'] = $caption;
    if ($pm) $f['parse_mode'] = $pm;
    if ($kb) $f['reply_markup'] = $kb;
    return tg_upload('sendDocument', $f, 'document', $content, $filename);
}

function cb_answer(?string $text = null, bool $alert = false): void {
    global $CB_ANSWERED, $CUR_CB_ID;
    if ($CB_ANSWERED || !$CUR_CB_ID) return;
    $CB_ANSWERED = true;
    $d = ['callback_query_id' => $CUR_CB_ID];
    if ($text !== null) { $d['text'] = $text; if ($alert) $d['show_alert'] = true; }
    tg_raw('answerCallbackQuery', $d, 10);
}

// ==================== PANEL API (miahsms.com) ====================
function panel_request(string $path, ?array $payload = null): ?array {
    $hdr = ['X-API-Key: ' . API_KEY];
    if ($payload !== null) $hdr[] = 'Content-Type: application/json';
    $r = curl_json(BASE_URL . $path, $payload, $hdr, 8, 3);
    if (is_array($r) && ($r['ok'] ?? null) === false && ($r['error_code'] ?? null) === 0) {
        echo "[panel] request failed ($path): " . ($r['description'] ?? '?') . "\n";
        return null;
    }
    return $r;
}

function do_liveaccess_fetch(): void {
    $d = panel_request('/api/liveaccess');
    if ($d && ($d['status'] ?? '') === 'ok') {
        $svcs = $d['services'] ?? [];
        if ($svcs) {
            settings_json_save('liveaccess_cache', $svcs);
            setting_set('liveaccess_ts', time());
            echo '[liveaccess] cache updated — ' . count($svcs) . " service(s)\n";
        }
    }
}

/** Service list from the panel. Kept in the database (shared by all webhook requests) and refreshed when it is old. */
function get_cached_services(): array {
    static $tried = 0;
    $svcs = settings_json('liveaccess_cache');
    $age = time() - (int)setting_get('liveaccess_ts', 0);
    if ((!$svcs || $age > LIVEACCESS_REFRESH_INTERVAL * 3) && time() - $tried > 20) {
        $tried = time();
        do_liveaccess_fetch();
        $svcs = settings_json('liveaccess_cache') ?: $svcs;
    }
    return $svcs;
}

/** Parse one getnum answer. Returns [result|null, retry_ok].
 *  retry_ok is true ONLY when the panel certainly did not allocate a number (could not connect, or it answered "no number").
 *  After a read timeout / unknown error the panel may already have allocated a number, so we must NOT ask for another one. */
function getnum_parse($body, int $errno, float $connect_time): array {
    if ($errno !== 0) {
        $safe = in_array($errno, [5, 6, 7], true) || ($errno === 28 && $connect_time <= 0);
        echo $safe ? "Fetch number connect error (safe to retry): curl $errno\n"
                   : "⚠️ Fetch number error (number may have been allocated on the panel, NOT retrying): curl $errno\n";
        return [null, $safe];
    }
    $data = json_decode((string)$body, true);
    if (!is_array($data)) {
        echo '⚠️ Fetch number bad reply, NOT retrying: ' . substr((string)$body, 0, 200) . "\n";
        return [null, false];
    }
    $d = $data['data'] ?? [];
    if (is_array($d) && isset($d['full_number'])) {
        return [[
            'number' => $d['full_number'],
            'otp_now' => (bool)($d['otp_now'] ?? false),
            'otp' => $d['otp'] ?? null,
            'sms' => $d['sms'] ?? null,
        ], false];
    }
    echo 'Fetch number: no number in reply: ' . substr((string)$body, 0, 200) . "\n";
    return [null, true];
}

/** Sends $n getnum requests at the same time. Returns a list of [result|null, retry_ok]. */
function getnum_requests(string $range_str, int $n): array {
    $mh = curl_multi_init();
    $chs = [];
    $payload = json_encode(['range' => $range_str, 'is_national' => false]);
    for ($i = 0; $i < $n; $i++) {
        $ch = curl_init(BASE_URL . '/api/getnum');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_POST => true, CURLOPT_POSTFIELDS => $payload,
            CURLOPT_HTTPHEADER => ['X-API-Key: ' . API_KEY, 'Content-Type: application/json'],
        ]);
        curl_multi_add_handle($mh, $ch);
        $chs[] = $ch;
    }
    $active = 0;
    do {
        $st = curl_multi_exec($mh, $active);
        if ($active && curl_multi_select($mh, 0.5) === -1) usleep(10000);
    } while ($active && $st === CURLM_OK);
    $out = [];
    foreach ($chs as $ch) {
        $out[] = getnum_parse(curl_multi_getcontent($ch), curl_errno($ch), (float)curl_getinfo($ch, CURLINFO_CONNECT_TIME));
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);
    return $out;
}

function fetch_number_async(string $range_str, int $attempts = 2): ?array {
    for ($i = 0; $i < $attempts; $i++) {
        [$res, $retry_ok] = getnum_requests($range_str, 1)[0];
        if ($res) return $res;
        if (!$retry_ok) return null;
        if ($i + 1 < $attempts) usleep(200000);
    }
    return null;
}

/** Fetch $count DIFFERENT numbers from the range in parallel. Returns a list of ['num','otp_now','otp','sms'].
 *  If some replies fail or repeat a number, one extra parallel round tops the list up. */
function fetch_numbers_async(string $range_str, int $count = 1): array {
    $count = max(1, $count);
    $entries = [];
    $seen = [];
    $collect = function (array $results) use (&$entries, &$seen) {
        foreach ($results as $item) {
            $r = $item[0];
            if ($r && !empty($r['number'])) {
                $n = normalize_number($r['number']);
                if ($n !== '' && !isset($seen[$n])) {
                    $seen[$n] = true;
                    $entries[] = ['num' => $n, 'otp_now' => $r['otp_now'] ?? false, 'otp' => $r['otp'] ?? null, 'sms' => $r['sms'] ?? null];
                }
            }
        }
    };
    $results = getnum_requests($range_str, $count);
    $collect($results);
    $retry = count(array_filter($results, fn($x) => !$x[0] && $x[1]));   // certainly no number was allocated → try once more
    if ($retry > 0) $collect(getnum_requests($range_str, $retry));
    if ($entries && count($entries) < $count) $collect(getnum_requests($range_str, $count - count($entries)));
    return array_slice($entries, 0, $count);
}

function fetch_success_otps(): ?array {
    $r = panel_request('/api/success-otp-info');
    if ($r && isset($r['data']['otps']) && is_array($r['data']['otps'])) return $r['data']['otps'];
    return null;
}

function otp_sms_text(array $o, string $fallback): string {
    foreach (['message', 'otp', 'sms'] as $k) {
        if (!empty($o[$k])) return (string)$o[$k];
    }
    return $fallback;
}

// ==================== KEYBOARD HELPERS ====================
function rb(string $text, ?string $style = null): array {
    $b = ['text' => $text];
    if ($style) $b['style'] = $style;
    return $b;
}
function ib(string $text, string $cb, ?string $style = null): array {
    $b = ['text' => $text, 'callback_data' => $cb];
    if ($style) $b['style'] = $style;
    return $b;
}
function iu(string $text, string $url, ?string $style = null): array {
    $b = ['text' => $text, 'url' => $url];
    if ($style) $b['style'] = $style;
    return $b;
}
function ic(string $text, string $copy, ?string $style = null): array {
    $b = ['text' => $text, 'copy_text' => ['text' => $copy]];
    if ($style) $b['style'] = $style;
    return $b;
}
function ikb(array $rows): array { return ['inline_keyboard' => $rows]; }
function rkb(array $rows): array { return ['keyboard' => $rows, 'resize_keyboard' => true]; }

function main_keyboard($uid): array {
    $kb = [[rb(tr($uid, 'btn_get_number'), 'success')]];
    $opt = [];
    if (is_button_enabled('btn_search_otp')) $opt[] = rb(tr($uid, 'btn_search_otp'), 'primary');
    if (is_button_enabled('btn_2fa')) $opt[] = rb(tr($uid, 'btn_2fa'), 'danger');
    $opt[] = rb(tr($uid, 'btn_balance'), 'success');
    if (is_button_enabled('btn_refer')) $opt[] = rb(tr($uid, 'btn_refer'), 'primary');
    if (is_button_enabled('btn_profile')) $opt[] = rb(tr($uid, 'btn_profile'), 'primary');
    if (is_button_enabled('btn_leaderboard')) $opt[] = rb(tr($uid, 'btn_leaderboard'), 'danger');
    if (is_button_enabled('btn_support')) $opt[] = rb(tr($uid, 'btn_support'), 'primary');
    if (is_button_enabled('btn_traffic')) $opt[] = rb(tr($uid, 'btn_traffic'), 'success');
    foreach (array_chunk($opt, 2) as $row) $kb[] = $row;
    if (is_admin($uid)) $kb[] = [rb(tr($uid, 'btn_admin_panel'), 'danger')];
    return rkb($kb);
}

function cancel_keyboard(): array { return rkb([[rb('❌ CANCEL', 'danger')]]); }

function admin_main_keyboard(): array {
    return rkb([
        [rb('👥 USER MANAGEMENT', 'success'), rb('💳 PAYMENT SETUP', 'success')],
        [rb('⚙️ SYSTEM CONFIGURATION', 'success')],
        [rb('🔙 BACK TO MAIN', 'danger')],
    ]);
}

function user_management_keyboard(): array {
    return rkb([
        [rb('📢 BROADCAST', 'success'), rb('🆔 ALL USER ID', 'primary')],
        [rb('📜 BAN USER LIST', 'primary'), rb('💰 ALL USER BALANCE', 'primary')],
        [rb('🔙 BACK TO ADMIN', 'danger')],
    ]);
}

function system_config_keyboard(): array {
    return rkb([
        [rb('📈 TODAY ALL STATUS', 'success'), rb('👤 USER STATUS CHECK', 'success')],
        [rb('⛔ BAN USER', 'danger'), rb('🔓 UNBAN USER', 'primary')],
        [rb('📜 BAN USER LIST', 'primary'), rb('💱 OTP RATE', 'primary')],
        [rb('➖ REMOVE BALANCE', 'danger'), rb('➕ ADD BALANCE', 'success')],
        [rb('📡 MANAGE SERVICES', 'primary'), rb('🔘 MANAGE BUTTONS', 'primary')],
        [rb('🔢 NUMBER MANAGE', 'primary'), rb('🎁 REFER CONTROL', 'primary')],
        [rb('🔐 FORCE JOIN', 'primary')],
        [rb('🔙 BACK TO ADMIN', 'danger')],
    ]);
}

function withdraw_method_keyboard(): array {
    global $PAYMENT_METHOD_LABELS;
    $flags = get_payment_flags();
    $styles = ['pm_bkash' => 'success', 'pm_nagad' => 'success', 'pm_rocket' => 'primary', 'pm_binance' => 'primary'];
    $buttons = [];
    foreach (['pm_bkash', 'pm_nagad', 'pm_rocket', 'pm_binance'] as $k) {
        if ($flags[$k] ?? true) $buttons[] = rb($PAYMENT_METHOD_LABELS[$k], $styles[$k]);
    }
    $rows = array_chunk($buttons, 2);
    $rows[] = [rb('❌ CANCEL', 'danger')];
    return rkb($rows);
}

// ==================== NUMBER MESSAGE TEMPLATES ====================
function build_number_text_v2(string $flag, $num = null, $otp = null, $sms = null): string {
    $t = "$flag <b>NEW NUMBER</b>";
    if ($otp) $t .= "\n🔑 <code>" . h($otp) . '</code>';
    if ($sms && !is_short_sms_on()) $t .= "\n📩 <code>" . h($sms) . '</code>';
    return $t;
}

function build_otp_text_v2(string $flag, string $num, $otp, $sms = null): string {
    return "✅ <b>OTP RECEIVED</b> ✅\n\n"
        . "<blockquote>$flag <code>+$num</code></blockquote>\n"
        . '<blockquote>🔑 <code>' . h($otp) . '</code></blockquote>'
        . (($sms && !is_short_sms_on()) ? "\n<blockquote>📩 FULL SMS:\n<code>" . h($sms) . '</code></blockquote>' : '');
}

/** Short OTP group message (V2 + SHORT SMS): flag + masked number + OTP only. */
function build_group_text_short(string $flag, string $masked, $otp): string {
    return "✅ <b>OTP RECEIVED</b> ✅\n\n"
        . "<blockquote>$flag <code>$masked</code></blockquote>\n"
        . '<blockquote>🔑 <code>' . h($otp) . '</code></blockquote>';
}

function build_otp_keyboard_v2($otp): ?array {
    $otp = trim((string)($otp ?? ''));
    if ($otp === '' || $otp === 'N/A') return null;
    return ikb([[ic("🔑 $otp", $otp, 'success')]]);
}

function build_number_keyboard($num = null, bool $v2 = false, string $flag = '', string $sid = '', $uid = null, array $nums = []): array {
    $new_btn = ib('🔄 NEW NUMBER', 'same_range', 'success');
    $grp_btn = iu('📢 CHECK OTP GROUP', OTP_GROUP_LINK, 'primary');
    if (!$nums && $num) $nums = [(string)$num];
    $off = $uid !== null && is_prefix_off($uid);
    $toggle = ib($off ? '➕ PREFIX ON' : '✂️ PREFIX OFF', 'pfx:' . ($off ? 0 : 1) . ':' . implode(',', $nums), 'primary');
    if (!$v2) return ikb([[$toggle], [$new_btn], [$grp_btn]]);
    $rows = [];
    if ($sid !== '') $rows[] = [ib("📱 $sid", 'noop_svc', 'primary')];
    foreach ($nums as $n) {
        $shown = $off ? split_country_code($n)[1] : "+$n";
        $rows[] = [ic(trim("$flag $shown"), $shown, 'success')];
    }
    $rows[] = [ib('🌍 CHANGE COUNTRY', 'change_country', 'danger'), $toggle];
    $rows[] = [$new_btn, $grp_btn];
    return ikb($rows);
}

// ==================== SERVICE LIST KEYBOARDS ====================
const SVC_NAME_MAX = 11;
const SVC_HIGH = 10;
const SVC_MID = 3;
const SVC_V3_NAME_MAX = 9;

function svc_display_name($sid): string {
    $name = mb_strtoupper(trim((string)$sid));
    if ($name !== '' && ctype_digit($name)) {
        $name = '+' . $name;
        return mb_strlen($name) > 8 ? mb_substr($name, 0, 8) . '…' : $name;
    }
    if (mb_strlen($name) > SVC_NAME_MAX) $name = mb_substr($name, 0, SVC_NAME_MAX - 1) . '…';
    return $name;
}

function svc_icon($sid): string {
    global $SVC_ICONS;
    $key = mb_strtoupper(trim((string)$sid));
    if ($key !== '' && ctype_digit($key)) return '📞';
    foreach ($SVC_ICONS as $word => $icon) {
        if (str_contains($key, (string)$word)) return $icon;
    }
    return '📱';
}

function svc_style(int $count): string {
    if ($count >= SVC_HIGH) return 'success';
    if ($count >= SVC_MID) return 'primary';
    return 'danger';
}

function legend_html(): string {
    $v = get_service_design();
    if ($v === 2) return "\n<i>🟢 Many  🔵 Medium  🔴 Few</i>";
    if ($v === 3) return "\n<i>▰▰▰ stock level  ·  🟢 Many  🔵 Medium  🔴 Few</i>";
    return '';
}

function services_items(array $services): array {
    $items = [];
    foreach (array_values($services) as $i => $svc) {
        $items[] = [$i, $svc['sid'] ?? 'Service ' . ($i + 1), count($svc['ranges'] ?? [])];
    }
    return $items;
}

function build_services_keyboard_v1(array $services): array {
    $styles = ['danger', 'primary', 'success'];
    $buttons = [];
    foreach (array_values($services) as $i => $svc) {
        $sid = $svc['sid'] ?? 'Service ' . ($i + 1);
        $buttons[] = ib('🚀 ' . $sid . ' (' . count($svc['ranges'] ?? []) . ')', "svc_$i", $styles[$i % 3]);
    }
    $max = 0;
    foreach ($buttons as $b) $max = max($max, mb_strlen($b['text']));
    $cols = $max > 14 ? 2 : 3;
    $rows = $buttons ? array_chunk($buttons, $cols) : [];
    $rows[] = [ib('⚙️ CUSTOM RANGE', 'custom_range', 'danger')];
    return ikb($rows);
}

function build_services_keyboard_v2(array $services): array {
    $items = services_items($services);
    usort($items, fn($a, $b) => $b[2] <=> $a[2]);
    $buttons = [];
    foreach ($items as [$i, $sid, $count]) {
        $buttons[] = ib(svc_icon($sid) . ' ' . svc_display_name($sid) . ' · ' . $count, "svc_$i", svc_style($count));
    }
    $rows = $buttons ? array_chunk($buttons, 2) : [];
    $rows[] = [ib('⚙️ CUSTOM RANGE', 'custom_range', 'danger')];
    return ikb($rows);
}

function svc_v3_name($sid): string {
    $n = svc_display_name($sid);
    return mb_strlen($n) <= SVC_V3_NAME_MAX ? $n : mb_substr($n, 0, SVC_V3_NAME_MAX - 1) . '…';
}

function build_services_keyboard_v3(array $services): array {
    $items = services_items($services);
    usort($items, fn($a, $b) => $b[2] <=> $a[2]);
    $buttons = [];
    foreach ($items as [$i, $sid, $count]) {
        $filled = $count <= 0 ? 0 : ($count >= SVC_HIGH ? 3 : ($count >= SVC_MID ? 2 : 1));
        $bar = str_repeat('▰', $filled) . str_repeat('▱', 3 - $filled);
        $buttons[] = ib(svc_v3_name($sid) . " $bar $count", "svc_$i", svc_style($count));
    }
    $rows = $buttons ? array_chunk($buttons, 2) : [];
    $rows[] = [ib('⚙️ CUSTOM RANGE', 'custom_range', 'danger')];
    return ikb($rows);
}

function build_services_keyboard(array $services): array {
    $v = get_service_design();
    if ($v === 3) return build_services_keyboard_v3($services);
    if ($v === 2) return build_services_keyboard_v2($services);
    return build_services_keyboard_v1($services);
}

function fmt_g($v): string {
    $s = rtrim(rtrim(sprintf('%.6F', (float)$v), '0'), '.');
    return $s === '' ? '0' : $s;
}

function build_countries_keyboard(array $ranges, $service_idx, string $sid = ''): array {
    $btns = [];
    $seen = [];
    $clrs = ['primary', 'success', 'danger'];
    $ci = 0;
    foreach (array_slice(array_values($ranges), 0, 24) as $i => $r) {
        $prefix = trim(preg_replace('/[xX]+$/', '', (string)$r));
        $prefix_clean = preg_replace('/\D/', '', $prefix);
        [$flag, $cname] = get_country_info($prefix_clean);
        $label = "$flag $cname";
        if (!isset($seen[$label])) {
            $seen[$label] = $i;
            $p = get_effective_price($sid, $cname);
            $tag = $p !== null ? ' · ' . fmt_g($p) . '৳' : '';
            $btns[] = ib($label . $tag, "rng_$i", $clrs[$ci % 3]);
            $ci++;
        }
    }
    $rows = $btns ? array_chunk($btns, 2) : [];
    $rows[] = [ib('◀️ BACK', 'back_services', 'danger')];
    return ikb($rows);
}

function visible_services(): array {
    $services = get_cached_services();
    $disabled = get_disabled_services();
    return array_values(array_filter($services, fn($s) => !in_array($s['sid'] ?? null, $disabled, true)));
}

// ==================== ADMIN INLINE MENUS ====================
function build_manage_services_rows(array $services): array {
    global $SERVICE_DESIGN_NAMES;
    $disabled = get_disabled_services();
    $buttons = [];
    foreach (array_values($services) as $i => $svc) {
        $sid = $svc['sid'] ?? 'Service ' . ($i + 1);
        $off = in_array($sid, $disabled, true);
        $buttons[] = ib(($off ? '❌' : '✅') . " $sid", "togsvc_$i", $off ? 'danger' : 'success');
    }
    $rows = $buttons ? array_chunk($buttons, 2) : [];
    $cur = get_service_design();
    $design = [];
    foreach ($SERVICE_DESIGN_NAMES as $n => $_) {
        $design[] = ib(($n === $cur ? '✅ ' : '') . "DESIGN V$n", "svcdesign_$n", $n === $cur ? 'success' : 'primary');
    }
    array_unshift($rows, $design);
    $rows[] = [ib('💰 SERVICE PRICING SETUP', 'svcprice_menu', 'primary')];
    $rows[] = [ib('🌍 COUNTRY PRICING SETUP', 'cprice_menu', 'primary')];
    $rows[] = [ib('🔙 CLOSE', 'close_admin_menu', 'danger')];
    return $rows;
}

function manage_services_text(): string {
    return "📡 <b>MANAGE SERVICES</b>\n\n"
        . "<blockquote>✅ = shown to users | ❌ = hidden from users\nTap a service to enable/disable it in GET NUMBER.\n\n"
        . "🎨 DESIGN V1 = Classic | V2 = Icons | V3 = Bars\nTap a design to change how GET NUMBER looks.\n\n"
        . "💰 SERVICE PRICING SETUP = set the OTP price of each service.\n"
        . "🌍 COUNTRY PRICING SETUP = set one price for a country in ALL services.</blockquote>";
}

function build_payment_management_rows(): array {
    global $PAYMENT_METHOD_LABELS;
    $flags = get_payment_flags();
    $buttons = [];
    foreach ($PAYMENT_METHOD_LABELS as $k => $label) {
        $en = $flags[$k] ?? true;
        $buttons[] = ib(($en ? '✅' : '❌') . " $label", "togpay_$k", $en ? 'success' : 'danger');
    }
    $rows = array_chunk($buttons, 2);
    $rows[] = [ib('📉 MINIMUM WITHDRAW LIMITS', 'minwd_menu', 'primary')];
    $rows[] = [ib('🔙 CLOSE', 'close_admin_menu', 'danger')];
    return $rows;
}

function build_min_withdraw_menu_rows(): array {
    global $PAYMENT_METHOD_LABELS;
    $amounts = get_min_withdraw_map();
    $buttons = [];
    foreach ($PAYMENT_METHOD_LABELS as $k => $label) {
        $buttons[] = ib("$label: " . number_format($amounts[$k], 0, '.', '') . ' BDT', "selminwd_$k", 'primary');
    }
    $rows = array_chunk($buttons, 2);
    $rows[] = [ib('🔙 BACK', 'minwd_back', 'danger')];
    return $rows;
}

function build_manage_buttons_rows(): array {
    global $BUTTON_FLAG_LABELS;
    $flags = get_button_flags();
    $buttons = [];
    foreach ($BUTTON_FLAG_LABELS as $k => $label) {
        $en = $flags[$k] ?? true;
        $buttons[] = ib(($en ? '✅' : '❌') . " $label", "togbtn_$k", $en ? 'success' : 'danger');
    }
    $rows = array_chunk($buttons, 2);
    $rows[] = [ib('🔙 CLOSE', 'close_admin_menu', 'danger')];
    return $rows;
}

function build_number_manage_rows(): array {
    $on = is_old_number_delete_on();
    $v2 = is_number_template_v2_on();
    $ssms = get_switch('short_sms', true);
    $m2 = get_switch('multi_num_2', false);
    $m3 = get_switch('multi_num_3', false);
    return [
        [ib(($on ? '✅' : '❌') . ' OLD NUMBER DELETE: ' . ($on ? 'ON' : 'OFF'), 'togoldnum', $on ? 'success' : 'danger')],
        [ib(($v2 ? '✅' : '❌') . ' NUMBER TEMPLATE V2: ' . ($v2 ? 'ON' : 'OFF'), 'togtplv2', $v2 ? 'success' : 'danger')],
        [ib(($ssms ? '✅' : '❌') . ' SHORT SMS: ' . ($ssms ? 'ON' : 'OFF'), 'togshortsms', $ssms ? 'success' : 'danger')],
        [ib(($m2 ? '✅' : '❌') . ' 2 NUMBERS PER CLICK: ' . ($m2 ? 'ON' : 'OFF'), 'togmulti2', $m2 ? 'success' : 'danger')],
        [ib(($m3 ? '✅' : '❌') . ' 3 NUMBERS PER CLICK: ' . ($m3 ? 'ON' : 'OFF'), 'togmulti3', $m3 ? 'success' : 'danger')],
        [ib('🔙 CLOSE', 'close_admin_menu', 'danger')],
    ];
}

function number_manage_text(): string {
    return "🔢 <b>NUMBER MANAGE</b>\n\n"
        . "<blockquote>❌ OFF (default) = old number stays above when a user gets a NEW NUMBER\n✅ ON = old number message is deleted automatically when a user gets a NEW NUMBER</blockquote>\n\n"
        . "<blockquote>🧾 <b>NUMBER TEMPLATE V2</b>\n✅ ON (default) = flag + NEW NUMBER header, platform button, number as a one-tap copy button, CHANGE COUNTRY, NEW NUMBER / OTP GROUP buttons, and a neat OTP RECEIVED message\n❌ OFF = normal message (country, range, number, status)</blockquote>\n\n"
        . "<blockquote>✂️ <b>SHORT SMS</b> (only works while V2 is ON)\n✅ ON (default) = OTP message shows only number + OTP, and the OTP group message is short too\n❌ OFF = full SMS message is shown again</blockquote>\n\n"
        . "<blockquote>🔢 <b>2 / 3 NUMBERS PER CLICK</b>\n❌ OFF (default) = every click gives 1 number\n✅ ON = every click (country, custom range, NEW NUMBER) gives 2 (or 3) numbers. Only one of them can be ON at a time.</blockquote>";
}

const PAYMENT_SETUP_TEXT = "💳 <b>PAYMENT SETUP</b>\n\n<blockquote>✅ = shown to users | ❌ = hidden from withdraw list\nTap a payment method to turn it on/off, or tap MINIMUM WITHDRAW LIMITS to set each method's own minimum.</blockquote>";

// ==================== NUMBER ALLOCATION ====================
function parse_float($s): ?float {
    $s = trim((string)$s);
    if ($s === '' || !is_numeric($s)) return null;
    $f = (float)$s;
    return is_finite($f) ? $f : null;
}

function number_result_text(string $flag, string $cname, string $range_text, string $clean_num, array $res, bool $v2, string $title = 'YOUR NUMBER', bool $spaced = false): string {
    $instant = !empty($res['otp_now']) && !empty($res['otp']);
    if ($v2) return $instant ? build_number_text_v2($flag, $clean_num, $res['otp'], $res['sms'] ?? null) : build_number_text_v2($flag, $clean_num);
    $gap = $spaced ? "\n" : '';
    $head = "✅ <b>$title</b> ✅\n\n"
        . "<blockquote>🌍 COUNTRY: <code>$flag " . h($cname) . "</code></blockquote>\n"
        . "<blockquote>📶 RANGE: <code>$range_text</code></blockquote>\n" . $gap;
    if ($instant) {
        $otp_safe = h($res['otp']);
        $sms_safe = h($res['sms'] ?? '');
        return $head
            . ($spaced ? '' : '') . "<blockquote>📞 NUMBER: <code>+$clean_num</code></blockquote>\n"
            . $gap . "<blockquote>🔑 OTP: <code>$otp_safe</code></blockquote>"
            . ($sms_safe !== '' ? "\n<blockquote>📩 SMS: <code>$sms_safe</code></blockquote>" : '')
            . "\n\n<b>✅ OTP RECEIVED INSTANTLY!</b>";
    }
    return $head . "<blockquote>📞 NUMBER: <code>+$clean_num</code></blockquote>\n\n<b>📩 SMS STATUS: ⏳ WAITING…</b>";
}

function fast_allocate_multi($chat_id, $mid, $uid, string $range_text, string $sid, int $count): void {
    global $LAST_SERVICE;
    $entries = fetch_numbers_async($range_text, $count);
    if (!$entries) {
        edit_text($chat_id, $mid,
            "❌ <b>No number found.</b>\n\n<blockquote>⚠️ No number is available in this range right now, or the server is busy.\nPlease try another range.</blockquote>",
            'HTML', ikb([[ib('🔙 BACK', 'back_services', 'danger')]]));
        return;
    }
    register_numbers($uid, $range_text, $entries, $sid);
    $LAST_SERVICE[$uid] = ['range' => $range_text, 'sid' => $sid];
    [$flag, $cname] = get_country_info($entries[0]['num']);
    $v2 = is_number_template_v2_on();
    show_numbers($chat_id, $mid, $uid, numbers_text($flag, $cname, $range_text, $entries, $v2, 'YOUR NUMBER'),
        build_number_keyboard($entries[0]['num'], $v2, $flag, $sid, $uid, array_column($entries, 'num')));
}

function fast_allocate_number($chat_id, $mid, $uid, string $range_text, string $sid): void {
    global $LAST_RANGE, $LAST_SERVICE, $MONITOR_WAKE;
    if (is_user_banned($uid)) { edit_text($chat_id, $mid, tr($uid, 'banned')); return; }
    $per_click = get_numbers_per_click();
    if ($per_click > 1) { fast_allocate_multi($chat_id, $mid, $uid, $range_text, $sid, $per_click); return; }
    $res = fetch_number_async($range_text);
    if (!$res || empty($res['number'])) {
        edit_text($chat_id, $mid,
            "❌ <b>No number found.</b>\n\n<blockquote>⚠️ No number is available in this range right now, or the server is busy.\nPlease try another range.</blockquote>",
            'HTML', ikb([[ib('🔙 BACK', 'back_services', 'danger')]]));
        return;
    }
    $clean = normalize_number($res['number']);
    add_number_taken($uid, 1);
    $LAST_RANGE[$uid] = $range_text;
    $LAST_SERVICE[$uid] = ['range' => $range_text, 'sid' => $sid];
    set_active_number($clean, $uid, $range_text, $sid);
    save_number_range_info($uid, $clean, $range_text, $sid);
    $MONITOR_WAKE = true;
    [$flag, $cname] = get_country_info($clean);
    $v2 = is_number_template_v2_on();
    if (!empty($res['otp_now']) && !empty($res['otp'])) add_otp_received($uid);
    $text = number_result_text($flag, $cname, $range_text, $clean, $res, $v2);
    show_numbers($chat_id, $mid, $uid, $text, build_number_keyboard($clean, $v2, $flag, $sid, $uid));
}

function process_auto_number($chat_id, $uid, string $range_text): void {
    global $LAST_RANGE, $LAST_SERVICE, $MONITOR_WAKE;
    if (is_user_banned($uid)) { send_message($chat_id, tr($uid, 'banned'), main_keyboard($uid)); return; }
    $st = send_message($chat_id, '🔍 SEARCHING…');
    $mid = $st['result']['message_id'] ?? null;
    if (!$mid) return;
    $per_click = get_numbers_per_click();
    if ($per_click > 1) {
        $entries = fetch_numbers_async($range_text, $per_click);
        if (!$entries) { edit_text($chat_id, $mid, '❌ NO NUMBERS FOUND. TRY A VALID RANGE.'); return; }
        register_numbers($uid, $range_text, $entries);
        unset($LAST_SERVICE[$uid]);
        [$flag, $cname] = get_country_info($entries[0]['num']);
        $v2 = is_number_template_v2_on();
        show_numbers($chat_id, $mid, $uid, numbers_text($flag, $cname, $range_text, $entries, $v2, 'YOUR NUMBER DETAILS'),
            build_number_keyboard($entries[0]['num'], $v2, $flag, '', $uid, array_column($entries, 'num')));
        return;
    }
    $res = fetch_number_async($range_text);
    $num = $res ? normalize_number($res['number']) : '';
    if (!$res || $num === '') { edit_text($chat_id, $mid, '❌ NO NUMBERS FOUND. TRY A VALID RANGE.'); return; }
    add_number_taken($uid, 1);
    $LAST_RANGE[$uid] = $range_text;
    unset($LAST_SERVICE[$uid]);
    set_active_number($num, $uid, $range_text);
    save_number_range_info($uid, $num, $range_text);
    $MONITOR_WAKE = true;
    [$flag, $cname] = get_country_info($num);
    $v2 = is_number_template_v2_on();
    if (!empty($res['otp_now']) && !empty($res['otp'])) add_otp_received($uid);
    $text = number_result_text($flag, $cname, $range_text, $num, $res, $v2, 'YOUR NUMBER DETAILS', true);
    show_numbers($chat_id, $mid, $uid, $text, build_number_keyboard($num, $v2, $flag, '', $uid));
}

function register_numbers($uid, string $range_text, array $entries, string $sid = ''): void {
    global $LAST_RANGE, $MONITOR_WAKE;
    foreach ($entries as $e) {
        set_active_number($e['num'], $uid, $range_text, $sid);
        save_number_range_info($uid, $e['num'], $range_text, $sid);
        if (!empty($e['otp_now']) && !empty($e['otp'])) add_otp_received($uid);
    }
    $LAST_RANGE[$uid] = $range_text;
    add_number_taken($uid, count($entries));
    $MONITOR_WAKE = true;
}

/** Message for 1, 2 or 3 numbers. */
function numbers_text(string $flag, string $name, string $range_text, array $entries, bool $v2, string $title): string {
    if ($v2) {
        $e0 = $entries[0];
        if (count($entries) === 1) {
            return build_number_text_v2($flag, $e0['num'], $e0['otp_now'] ? $e0['otp'] : null, $e0['otp_now'] ? ($e0['sms'] ?? null) : null);
        }
        $text = "$flag <b>NEW NUMBERS</b>";
        foreach ($entries as $e) {
            if ($e['otp_now'] && $e['otp']) {
                $text .= "\n📞 <code>+{$e['num']}</code> 🔑 <code>" . h($e['otp']) . '</code>';
                if (!empty($e['sms']) && !is_short_sms_on()) $text .= "\n📩 <code>" . h($e['sms']) . '</code>';
            }
        }
        return $text;
    }
    $lines = [];
    $any = false;
    foreach ($entries as $e) {
        if ($e['otp_now'] && $e['otp']) {
            $any = true;
            $sms_safe = h($e['sms'] ?? '');
            $lines[] = "<blockquote>📞 NUMBER: <code>+{$e['num']}</code>\n🔑 OTP: <code>" . h($e['otp']) . '</code>'
                . ($sms_safe !== '' ? "\n📩 SMS: <code>$sms_safe</code>" : '') . '</blockquote>';
        } else {
            $lines[] = "<blockquote>📞 NUMBER: <code>+{$e['num']}</code></blockquote>";
        }
    }
    $status = $any ? '✅ OTP RECEIVED INSTANTLY!' : '📩 SMS STATUS: ⏳ WAITING...';
    return "✅ <b>$title</b> ✅\n\n"
        . "<blockquote>🌍 COUNTRY: <code>$flag " . h($name) . "</code></blockquote>\n"
        . "<blockquote>📶 RANGE: <code>$range_text</code></blockquote>\n\n"
        . implode("\n", $lines) . "\n\n<b>$status</b>";
}

/** Show the number message. A number was already taken from the panel, so it MUST reach the user:
 *  retry the edit, and if editing keeps failing, send it as a new message. */
function show_numbers($chat_id, $mid, $uid, string $text, ?array $kb): bool {
    if (is_prefix_off($uid)) $text = apply_prefix_pref($text, true);
    for ($attempt = 0; $attempt < 3; $attempt++) {
        $r = edit_text($chat_id, $mid, $text, 'HTML', $kb);
        if ($r['ok'] ?? false) return true;
        if (stripos((string)($r['description'] ?? ''), 'not modified') !== false) return true;
        $ra = (int)($r['parameters']['retry_after'] ?? 0);
        usleep((int)(($ra > 0 ? min($ra, 5) : 0.4 * ($attempt + 1)) * 1000000));
    }
    for ($attempt = 0; $attempt < 2; $attempt++) {
        $r = send_message($chat_id, $text, $kb, 'HTML');
        if ($r['ok'] ?? false) return true;
        usleep(700000);
    }
    return false;
}

function process_numbers($chat_id, $uid, string $range_text, int $count): bool {
    global $LAST_SERVICE;
    if (is_user_banned($uid)) { send_message($chat_id, tr($uid, 'banned'), main_keyboard($uid)); return false; }
    $st = send_message($chat_id, '🔍 SEARCHING . . .');
    $mid = $st['result']['message_id'] ?? null;
    if (!$mid) return false;
    // 2 / 3 numbers per click (NUMBER MANAGE): never fewer than what the caller asked for
    $count = max($count, get_numbers_per_click());
    $entries = fetch_numbers_async($range_text, $count);
    if (!$entries) { edit_text($chat_id, $mid, '❌ NO NUMBERS FOUND. TRY A VALID RANGE.'); return false; }
    $svc = $LAST_SERVICE[$uid] ?? [];
    $sid = (($svc['range'] ?? null) === $range_text) ? (string)($svc['sid'] ?? '') : '';
    register_numbers($uid, $range_text, $entries, $sid);
    [$flag, $cname] = get_country_info($entries[0]['num']);
    $v2 = is_number_template_v2_on();
    $text = numbers_text($flag, $cname, $range_text, $entries, $v2, 'YOUR NUMBER DETAILS');
    return show_numbers($chat_id, $mid, $uid, $text,
        build_number_keyboard($entries[0]['num'], $v2, $flag, $sid, $uid, array_column($entries, 'num')));
}

// ==================== AUTO OTP MONITOR ====================
/** Returns seconds until next tick. */
function monitor_tick(): int {
    static $processed = [];
    $rows = q('SELECT * FROM active_numbers')->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) return IDLE_CHECK_INTERVAL;
    if (count($processed) > 5000) $processed = [];
    $active = [];
    foreach ($rows as $r) $active[$r['number']] = $r;

    $otps = fetch_success_otps();
    if ($otps === null) return CHECK_INTERVAL;

    foreach ($otps as $otp) {
        if (!is_array($otp)) continue;
        $num = normalize_number($otp['number'] ?? '');
        $full_sms = otp_sms_text($otp, 'No SMS Content');
        $otp_code = extract_otp($full_sms);
        $otp_id = (string)($otp['otp_id'] ?? '');
        $sms_key = $otp_id !== '' ? $otp_id : "{$num}_{$full_sms}";
        if (!isset($active[$num]) || isset($processed[$sms_key])) continue;

        $details = $active[$num];
        $uid = $details['user_id'];
        $sid = (string)($details['sid'] ?? '');
        if ($sid === '') $sid = (string)(get_range_record($num)['sid'] ?? '');
        $otp_rate = get_rate_for_otp($sid, $full_sms, $num);
        $credited = credit_otp_if_new($sms_key, $uid, $otp_code, $otp_rate);
        $processed[$sms_key] = true;
        if (!$credited) continue;

        $range_info = q('SELECT range_text FROM range_db WHERE number = ?', [$num])->fetchColumn() ?: '';
        if ($range_info === '') $range_info = $details['range_text'] ?? '';
        if ($range_info === '' && $num !== '') {
            $d = preg_replace('/\D/', '', $num);
            $range_info = strlen($d) > 3 ? substr($d, 0, -3) . 'XXX' : $d . 'XXX';
        }
        [$flag, $cname] = get_country_info($num);
        $service = detect_service($full_sms);
        $clean = str_replace('+', '', trim($num));
        $full_number = "+$clean";
        $masked = '+' . mask_number($clean);
        $safe_sms = h($full_sms);
        $safe_otp = h($otp_code);
        $rate = number_format($otp_rate, 2, '.', '');

        $user_msg = "✅ <b>OTP RECEIVE SUCCESSFUL</b> ✅\n\n"
            . "<blockquote>📶 RANGE: <code>$range_info</code></blockquote>\n"
            . "<blockquote>🌍 COUNTRY: <code>$flag $cname</code></blockquote>\n"
            . "<blockquote>📱 SERVICE: <code>$service</code></blockquote>\n"
            . "<blockquote>📞 NUMBER: <code>$full_number</code></blockquote>\n"
            . "<blockquote>🔑 OTP: <code>$safe_otp</code></blockquote>\n\n"
            . "<blockquote>📩 FULL SMS:\n<code>$safe_sms</code></blockquote>\n\n"
            . "<b>💵 ADD BALANCE FOR $rate BDT</b>";
        $user_markup = null;
        if (is_number_template_v2_on()) {
            $user_msg = build_otp_text_v2($flag, $clean, $otp_code, $full_sms);
            $user_markup = build_otp_keyboard_v2($otp_code);
        }
        $group_msg = "✅ <b>OTP RECEIVE SUCCESSFUL</b> ✅\n\n"
            . "<blockquote>📶 RANGE: <code>$range_info</code></blockquote>\n"
            . "<blockquote>🌍 COUNTRY: <code>$flag $cname</code></blockquote>\n"
            . "<blockquote>📱 SERVICE: <code>$service</code></blockquote>\n"
            . "<blockquote>📞 NUMBER: <code>$masked</code></blockquote>\n"
            . "<blockquote>🔑 OTP: <code>$safe_otp</code></blockquote>\n\n"
            . "<blockquote>📩 FULL SMS:\n<code>$safe_sms</code></blockquote>";
        if (is_short_sms_on()) {
            $group_msg = build_group_text_short($flag, $masked, $otp_code);
        }
        $group_buttons = ikb([[iu('‼️ PANEL', PANEL_BOT_LINK, 'danger'), iu('📢 CHANNEL', CHANNEL_LINK, 'success')]]);

        send_message((int)$uid, $user_msg, $user_markup, 'HTML');
        send_message(OTP_GROUP_ID, $group_msg, $group_buttons, 'HTML');
    }
    q('DELETE FROM active_numbers WHERE ts < ?', [time() - 3600]);
    return CHECK_INTERVAL;
}

// ==================== SEARCH OTP ====================
function perform_otp_search($chat_id, $uid, string $target_num): void {
    $uid = (string)$uid;
    if (is_user_banned($uid)) { send_message($chat_id, tr($uid, 'banned'), main_keyboard($uid)); return; }
    if (!is_admin($uid)) {
        $owner = q('SELECT user_id FROM range_db WHERE number = ?', [$target_num])->fetchColumn();
        if ($owner === false || (string)$owner !== $uid) {
            send_message($chat_id, "🚫 <b>এই নাম্বারটি আপনার নেওয়া নয়।</b>\n\n<blockquote>শুধু নিজের নেওয়া নাম্বারের OTP সার্চ করা যাবে।</blockquote>",
                main_keyboard($uid), 'HTML');
            return;
        }
    }
    $st = send_message($chat_id, '🔍 SEARCHING IN SERVER…');
    $mid = $st['result']['message_id'] ?? null;
    $all = fetch_success_otps();
    if ($all === null) {
        if ($mid) edit_text($chat_id, $mid, '❌ SERVER RETURNED AN ERROR.');
        send_message($chat_id, '🔙 Returning to Main Menu…', main_keyboard($uid));
        return;
    }
    $found = array_values(array_filter($all, fn($o) => is_array($o) && normalize_number($o['number'] ?? '') === $target_num));
    if (!$found) {
        $err = "━━━━━━━━━━━━━━━━━━\n❌ NO OTP FOUND\n━━━━━━━━━━━━━━━━━━\n\n📞 NUMBER:\n<code>+$target_num</code>\n\n⏳ PLEASE TRY AGAIN LATER\n━━━━━━━━━━━━━━━━━━";
        if ($mid) edit_text($chat_id, $mid, $err, 'HTML');
        send_message($chat_id, '🔙 RETURNING TO MAIN MENU…', main_keyboard($uid));
        return;
    }
    if ($mid) delete_message($chat_id, $mid);
    foreach ($found as $o) {
        $full_sms = otp_sms_text($o, 'No Content Found');
        $otp_code = extract_otp($full_sms);
        $otp_id = (string)($o['otp_id'] ?? '');
        $sms_key = $otp_id !== '' ? $otp_id : "{$target_num}_{$full_sms}";
        $sid = (string)(get_range_record($target_num)['sid'] ?? '');
        $otp_rate = get_rate_for_otp($sid, $full_sms, $target_num);
        $credited = credit_otp_if_new($sms_key, $uid, $otp_code, $otp_rate);
        $pay = $credited ? '💵 ADD BALANCE FOR ' . number_format($otp_rate, 2, '.', '') . ' BDT' : '❌ ALREADY PAID';
        [$flag, $cname] = get_country_info($target_num);
        $service = detect_service($full_sms);
        $msg = "✅ <b>OTP FOUND!</b>\n\n"
            . "<blockquote>🌍 COUNTRY: <code>$flag $cname</code></blockquote>\n"
            . "<blockquote>📱 SERVICE: <code>$service</code></blockquote>\n"
            . "<blockquote>📞 NUMBER: <code>+$target_num</code></blockquote>\n"
            . '<blockquote>🔑 OTP: <code>' . h($otp_code) . "</code></blockquote>\n\n"
            . '<blockquote>📩 FULL SMS:' . "\n<code>" . h($full_sms) . "</code></blockquote>\n\n"
            . "<b>$pay</b>";
        send_message($chat_id, $msg, main_keyboard($uid), 'HTML');
    }
}

// ==================== TRAFFIC ====================
// Shows the 10 platforms receiving the most OTPs on the panel, with the 3 busiest ranges of each.
$TRAFFIC_EXTRA = [
    'imo' => 'IMO', 'chatgpt' => 'CHATGPT', 'openai' => 'OPENAI', 'tinder' => 'TINDER', 'bumble' => 'BUMBLE',
    'grab' => 'GRAB', 'foodpanda' => 'FOODPANDA', 'shopee' => 'SHOPEE', 'lazada' => 'LAZADA', 'temu' => 'TEMU',
    'aliexpress' => 'ALIEXPRESS', 'alibaba' => 'ALIBABA', 'airbnb' => 'AIRBNB', 'booking' => 'BOOKING',
    'steam' => 'STEAM', 'roblox' => 'ROBLOX', 'garena' => 'GARENA', 'truecaller' => 'TRUECALLER',
    'skype' => 'SKYPE', 'zoom' => 'ZOOM', 'dropbox' => 'DROPBOX', 'paytm' => 'PAYTM', 'phonepe' => 'PHONEPE',
    'gcash' => 'GCASH', 'payoneer' => 'PAYONEER', 'okx' => 'OKX', 'bybit' => 'BYBIT', 'kucoin' => 'KUCOIN',
    'bitget' => 'BITGET', 'mexc' => 'MEXC', 'huawei' => 'HUAWEI', 'samsung' => 'SAMSUNG', 'vk' => 'VK',
    'yandex' => 'YANDEX', 'kakao' => 'KAKAO', 'naver' => 'NAVER', 'zalo' => 'ZALO', 'likee' => 'LIKEE',
    'bigo' => 'BIGO', 'botim' => 'BOTIM', 'ebay' => 'EBAY', 'shein' => 'SHEIN', 'hotmail' => 'MICROSOFT',
    'twitter' => 'TWITTER', 'tiktok' => 'TIKTOK', 'facebook' => 'FACEBOOK', 'instagram' => 'INSTAGRAM',
    'whatsapp' => 'WHATSAPP', 'telegram' => 'TELEGRAM', 'google' => 'GOOGLE', 'snapchat' => 'SNAPCHAT',
];

/** Best-effort service name for one OTP: panel field -> known keywords -> brand found in the SMS. */
function traffic_service(array $o, string $sms): string {
    global $TRAFFIC_EXTRA;
    foreach (['service', 'app', 'app_name', 'sid', 'platform', 'cli', 'sender'] as $k) {
        $v = $o[$k] ?? null;
        if (is_string($v) && trim($v) !== '') return mb_strtoupper(trim($v));
    }
    $name = detect_service($sms);
    if ($name && $name !== 'SMS SERVICE') return $name;
    $low = mb_strtolower($sms);
    $kws = array_map('strval', array_keys($TRAFFIC_EXTRA));
    usort($kws, fn($a, $b) => strlen($b) <=> strlen($a));
    foreach ($kws as $kw) {
        if (preg_match('/(?<![a-z0-9])' . preg_quote($kw, '/') . '(?![a-z0-9])/u', $low)) return $TRAFFIC_EXTRA[$kw];
    }
    $bad = ['your', 'the', 'this', 'verification', 'security', 'login', 'code', 'otp', 'one', 'sms'];
    foreach ([
        '/\[([^\]]{2,20})\]/u',
        '/(?:your|use|enter)\s+([A-Za-z][A-Za-z0-9]{1,15})\s+(?:verification|confirmation|security|login|log-in|code|otp|pin)/iu',
        '/^\W*([A-Za-z][A-Za-z0-9]{1,15})\s+(?:verification|confirmation|security|login|code|otp)/iu',
        '/([A-Za-z][A-Za-z0-9]{1,15})\s+is your/iu',
    ] as $pat) {
        if (preg_match($pat, $sms, $m)) {
            $g = trim($m[1]);
            if (!ctype_digit($g) && !in_array(strtolower($g), $bad, true)) return mb_strtoupper($g);
        }
    }
    return 'OTHER';
}

/** Python-style round (half to even) so the bars look exactly like the Python bot. */
function py_round(float $x): int {
    $f = floor($x);
    $d = $x - $f;
    if ($d > 0.5) return (int)$f + 1;
    if ($d < 0.5) return (int)$f;
    return ((int)$f % 2 === 0) ? (int)$f : (int)$f + 1;
}

function traffic_command($chat_id, $uid): void {
    if (is_user_banned($uid)) { send_message($chat_id, tr($uid, 'banned'), main_keyboard($uid)); return; }
    $otps = fetch_success_otps() ?? [];

    $known = [];   // prefix => range of the panel (longest prefix first)
    foreach (get_cached_services() as $svc) {
        foreach (($svc['ranges'] ?? []) as $rng) {
            $pre = preg_replace('/\D/', '', preg_replace('/[xX]+$/', '', (string)$rng));
            if ($pre !== '') $known["p$pre"] = [$pre, (string)$rng];
        }
    }
    uasort($known, fn($a, $b) => strlen($b[0]) <=> strlen($a[0]));

    $platforms = [];   // platform => [range => OTP count]
    foreach ($otps as $o) {
        if (!is_array($o)) continue;
        $num = normalize_number($o['number'] ?? '');
        if ($num === '') continue;
        $rng = null;
        foreach ($known as [$pre, $r]) {
            if (str_starts_with($num, $pre)) { $rng = $r; break; }
        }
        if ($rng === null) $rng = (strlen($num) > 3 ? substr($num, 0, -3) : $num) . 'XXX';
        $name = (string)traffic_service($o, otp_sms_text($o, ''));
        $platforms[$name][$rng] = ($platforms[$name][$rng] ?? 0) + 1;
    }

    // biggest platform first ("OTHER" always last); each shows its top 3 ranges
    $ordered = [];
    foreach ($platforms as $name => $rngs) $ordered[] = [(string)$name, $rngs, array_sum($rngs)];
    usort($ordered, fn($a, $b) => [$a[0] === 'OTHER' ? 1 : 0, -$a[2]] <=> [$b[0] === 'OTHER' ? 1 : 0, -$b[2]]);
    $ordered = array_slice($ordered, 0, 10);

    if (!$ordered) {
        $msg = "<b>🚦 TRAFFIC 🚦</b>\n━━━━━━━━━━━━━━━━━━━━\n\n❌ No traffic data available right now.\n";
    } else {
        $nums = ['1️⃣', '2️⃣', '3️⃣', '4️⃣', '5️⃣', '6️⃣', '7️⃣', '8️⃣', '9️⃣', '🔟'];
        $head = "<b>🚦 LIVE RANGE TRAFFIC 🚦</b>\n<i>Top 3 ranges of each platform</i>\n━━━━━━━━━━━━━━━━━━━━\n\n";
        $foot = "━━━━━━━━━━━━━━━━━━━━\n🕒 <i>Last 1 Hour</i>";
        $blocks = [];
        foreach ($ordered as $idx => [$name, $rngs, $total]) {
            arsort($rngs);
            $top3 = array_slice($rngs, 0, 3, true);
            $best = max($top3);
            $lines = [];
            foreach ($top3 as $rng => $count) {
                [$flag] = get_country_info(preg_replace('/\D/', '', preg_replace('/[xX]+$/', '', (string)$rng)));
                $filled = max(1, py_round(5 * $count / $best));
                $bar = str_repeat('▰', $filled) . str_repeat('▱', 5 - $filled);
                $lines[] = "$flag <code>" . h((string)$rng) . "</code> · <b>$count</b> $bar";
            }
            $blocks[] = "{$nums[$idx]} <b>" . h($name) . "</b> · 🔑 $total OTP\n<blockquote>" . implode("\n", $lines) . "</blockquote>\n";
        }
        while (count($blocks) > 1 && mb_strlen($head) + mb_strlen(implode('', $blocks)) + mb_strlen($foot) > 3900) array_pop($blocks);
        $msg = $head . implode('', $blocks) . $foot;
    }
    send_message($chat_id, $msg, main_keyboard($uid), 'HTML');
}

// ==================== 2FA ====================
function get_2fa_code_start($chat_id, $uid): void {
    if (is_user_banned($uid)) { send_message($chat_id, tr($uid, 'banned'), main_keyboard($uid)); return; }
    ud_set($uid, 'mode', 'get_2fa');
    send_message($chat_id, "⚡ <b>GET 2FA CODE</b> ⚡\n\n<blockquote>🔑 ENTER YOUR 2FA SECRET KEY:</blockquote>", null, 'HTML');
}

function process_2fa_key($chat_id, $uid, string $secret): void {
    ud_set($uid, 'mode', null);
    [$code, $clean] = generate_2fa_code(trim($secret));
    if ($code === null) {
        send_message($chat_id, "❌ <b>INVALID 2FA SECRET KEY</b>\n\n⚠️ Please send a valid base32 key.", main_keyboard($uid), 'HTML');
        return;
    }
    $msg = "✅ <b>2FA CODE GENERATED!</b>\n\n"
        . '<blockquote>🔑 KEY: <code>' . h($clean) . "</code></blockquote>\n"
        . "<blockquote>🔢 CODE: <code>$code</code></blockquote>\n"
        . "<blockquote>⏳ EXPIRES IN: 30 SECONDS</blockquote>\n"
        . '📅 ' . date('d F, Y') . ' | ' . date('h:i A');
    send_message($chat_id, $msg, null, 'HTML');
}

// ==================== LEADERBOARD ====================
function leaderboard_command($chat_id, $uid): void {
    if (is_user_banned($uid)) { send_message($chat_id, tr($uid, 'banned'), main_keyboard($uid)); return; }
    $rows = q("SELECT s.user_id AS uid, COUNT(*) AS c, u.full_name, u.username
               FROM user_stats s LEFT JOIN users u ON u.user_id = s.user_id
               WHERE s.type = 'otp' AND s.ts >= ? GROUP BY s.user_id ORDER BY c DESC LIMIT 10", [today_midnight()])->fetchAll(PDO::FETCH_ASSOC);
    if (!$rows) {
        $msg = "<b>🏆 TOP 10 OTP LEADERBOARD 🏆</b>\n━━━━━━━━━━━━━━━━━━━━\n\n❌ No one has received an OTP today yet.\n";
    } else {
        $msg = "<b>🏆 TOP 10 OTP RECEIVERS (TODAY) 🏆</b>\n━━━━━━━━━━━━━━━━━━━━\n\n";
        foreach ($rows as $i => $r) {
            $idx = $i + 1;
            $medal = $idx === 1 ? '🥇' : ($idx === 2 ? '🥈' : ($idx === 3 ? '🥉' : $idx . "\u{FE0F}\u{20E3}"));
            $name = $r['full_name'] ?: ($r['username'] ?: 'User ' . $r['uid']);
            $msg .= "$medal <b>" . h($name) . "</b>\n   🔑 <code>{$r['c']}</code> OTPs\n\n";
        }
        $msg .= "━━━━━━━━━━━━━━━━━━━━\n📊 <i>Resets daily at 12 AM</i>";
    }
    send_message($chat_id, $msg, main_keyboard($uid), 'HTML');
}

// ==================== GET NUMBER (service list) ====================
function show_app_selection($chat_id, $uid): void {
    if (is_user_banned($uid)) { send_message($chat_id, tr($uid, 'banned'), main_keyboard($uid)); return; }
    $services = get_cached_services();
    if (!$services) { do_liveaccess_fetch(); }
    $services = visible_services();
    if (!$services) {
        send_message($chat_id, "⚠️ <b>No service available</b>\n⏳ Please try again in a moment.", main_keyboard($uid), 'HTML');
        return;
    }
    ud_set($uid, 'la_services', $services);
    send_message($chat_id,
        "📞 <b>GET NUMBER</b>\n\n<blockquote>✨ Select your preferred <b>Service</b> from below:</blockquote>" . legend_html(),
        build_services_keyboard($services), 'HTML');
}

// ==================== REFER ====================
function bot_username(): string {
    $u = (string)setting_get('bot_username', '');
    if ($u === '') {
        $r = tg_raw('getMe', [], 10);
        $u = (string)($r['result']['username'] ?? '');
        if ($u !== '') { setting_set('bot_username', $u); setting_set('bot_id', (int)($r['result']['id'] ?? 0)); }
    }
    return $u !== '' ? $u : 'bot';
}

function refer_command($chat_id, $uid): void {
    if (is_user_banned($uid)) { send_message($chat_id, tr($uid, 'banned'), main_keyboard($uid)); return; }
    get_user($uid);
    $join_url = 'https://t.me/' . bot_username() . "?start=$uid";
    $refers = get_referral_count($uid);
    $bonus = get_referral_bonus();
    $total = (float)q('SELECT ref_earned FROM users WHERE user_id = ?', [(string)$uid])->fetchColumn();
    $comm_line = '';
    if (is_ref_commission_on() && calc_ref_commission() > 0) {
        $comm_line = '<blockquote>💸 PLUS ' . fmt_g(calc_ref_commission()) . " BDT FOR EVERY OTP YOUR REFERRALS RECEIVE</blockquote>\n\n";
    }
    $msg = "🎁 <b>REFER AND EARN SYSTEM</b> 🎁\n\n"
        . '<blockquote>🚀 INVITE FRIENDS &amp; EARN ' . format_balance($bonus) . " BDT EACH! 💸</blockquote>\n\n"
        . $comm_line
        . "<i>ℹ️ Your referral must receive at least 1 OTP — then the bonus is added to your balance.</i>\n\n"
        . "<b>🔗 YOUR REFERRAL LINK:</b>\n<blockquote><code>$join_url</code></blockquote>\n\n"
        . "<b>📊 YOUR STATS:</b>\n<blockquote>👥 TOTAL REFERS: $refers\n💰 TOTAL EARNED: " . format_balance($total) . " BDT</blockquote>\n\n"
        . '✨ <b>SHARE LINK &amp; EARN MONEY!</b> ✨';
    send_message($chat_id, $msg, ikb([[ib('👥 YOUR REFERRAL', "my_ref_$uid", 'primary')]]), 'HTML',
        ['link_preview_options' => ['is_disabled' => true]]);
}

// ==================== WITHDRAW FLOW ====================
function withdraw_cancelled($chat_id, $uid): void {
    ud_set($uid, 'withdraw_mode', null);
    send_message($chat_id, '❌ WITHDRAW CANCELLED', main_keyboard($uid));
}

function withdraw_method_selected($chat_id, $uid, string $text): void {
    global $PAYMENT_METHOD_LABELS, $PAYMENT_METHOD_NAMES;
    if ($text === '❌ CANCEL') { withdraw_cancelled($chat_id, $uid); return; }
    foreach ($PAYMENT_METHOD_LABELS as $k => $label) {
        if ($label === $text && is_payment_method_enabled($k)) {
            $balance = (float)get_user($uid)['balance'];
            $d = ud_all($uid);
            $d['withdraw_method'] = $PAYMENT_METHOD_NAMES[$k];
            $d['withdraw_method_key'] = $k;
            $d['withdraw_mode'] = 'amount';
            ud_save($uid, $d);
            $msg = "<blockquote>💸 SEND YOUR AMOUNT!\n💵 TOTAL BALANCE: " . format_balance($balance) . " BDT</blockquote>\n\n"
                . '<blockquote>📉 MINIMUM WITHDRAW ' . number_format(get_min_withdraw($k), 0, '.', '') . ' BDT</blockquote>';
            send_message($chat_id, $msg, cancel_keyboard(), 'HTML');
            return;
        }
    }
    send_message($chat_id, '⚠️ PLEASE SELECT A VALID PAYMENT METHOD!', withdraw_method_keyboard());
}

function withdraw_amount_received($chat_id, $uid, string $text): void {
    if ($text === '❌ CANCEL') { withdraw_cancelled($chat_id, $uid); return; }
    $amount = parse_float($text);
    if ($amount === null) { send_message($chat_id, '⚠️ PLEASE SEND A VALID AMOUNT!', cancel_keyboard()); return; }
    $balance = (float)get_user($uid)['balance'];
    $min = get_min_withdraw(ud($uid, 'withdraw_method_key'));
    if ($amount < $min || $amount > MAX_WITHDRAW) {
        send_message($chat_id, '📉 MIN: ' . number_format($min, 0, '.', '') . ' BDT | MAX: ' . MAX_WITHDRAW . ' BDT', cancel_keyboard());
        return;
    }
    if ($amount > $balance) { send_message($chat_id, '🚫 INSUFFICIENT BALANCE!', cancel_keyboard()); return; }
    ud_set($uid, 'withdraw_amount', $amount);
    ud_set($uid, 'withdraw_mode', 'number');
    if (ud($uid, 'withdraw_method_key') === 'pm_binance') {
        send_message($chat_id, "🆔 PLEASE SEND YOUR BINANCE ID!\n\n<blockquote>🔢 EXAMPLE: 432767980</blockquote>", cancel_keyboard(), 'HTML');
    } else {
        send_message($chat_id, "📞 PLEASE SEND YOUR PAYMENT NUMBER!\n\n<blockquote>🔢 EXAMPLE: 017XXXXXXXX</blockquote>", cancel_keyboard(), 'HTML');
    }
}

function withdraw_number_received($chat_id, $uid, string $text): void {
    if ($text === '❌ CANCEL') { withdraw_cancelled($chat_id, $uid); return; }
    $is_binance = ud($uid, 'withdraw_method_key') === 'pm_binance';
    if ($is_binance) {
        if (!is_valid_binance_id($text)) { send_message($chat_id, '⚠️ PLEASE SEND A VALID BINANCE ID!', cancel_keyboard()); return; }
    } else {
        if (!is_valid_bangladesh_number($text)) { send_message($chat_id, '⚠️ PLEASE SEND VALID NUMBER! 017XXXXXXXX', cancel_keyboard()); return; }
    }
    $method = ud($uid, 'withdraw_method');
    $amount = ud($uid, 'withdraw_amount');
    $pid = generate_payment_id();
    ud_set($uid, 'temp_withdraw', ['method' => $method, 'amount' => $amount, 'number' => $text, 'payment_id' => $pid]);
    $label = $is_binance ? 'BINANCE ID' : 'NUMBER';
    $msg = "✨ <b>YOUR PAYMENT DETAILS!</b> ✨\n\n<blockquote>📝 METHOD: $method\n📞 $label: " . h($text)
        . "\n\n✅ CORRECT → CONFIRM\n❌ WRONG → CANCEL</blockquote>";
    send_message($chat_id, $msg, ikb([[ib('❌ CANCEL', 'withdraw_cancel', 'danger'), ib('✅ CONFIRM', 'withdraw_confirm', 'success')]]), 'HTML');
}

function process_withdraw_confirm($chat_id, $mid, $uid): void {
    $temp = ud($uid, 'temp_withdraw');
    if (!$temp) { send_message($chat_id, '⚠️ SESSION EXPIRED.', main_keyboard($uid)); return; }
    ud_set($uid, 'temp_withdraw', null);
    ud_set($uid, 'withdraw_mode', null);
    $method = $temp['method'];
    $amount = (float)$temp['amount'];
    $number = $temp['number'];
    $pid = $temp['payment_id'];

    if (try_deduct_balance($uid, $amount) === null) {
        edit_text($chat_id, $mid, '🚫 INSUFFICIENT BALANCE! Your balance may have changed since you started this request.');
        return;
    }
    q('INSERT INTO withdraw_requests (payment_id, user_id, method, amount, number, status, timestamp) VALUES (?, ?, ?, ?, ?, ?, ?)',
      [$pid, (string)$uid, $method, $amount, $number, 'pending', date('c')]);
    $label = $method === 'BINANCE' ? 'BINANCE ID' : 'NUMBER';
    $amt = format_balance($amount);
    edit_text($chat_id, $mid,
        "✅ <b>WITHDRAWAL REQUEST SUBMITTED</b> ✅\n\n<blockquote>📝 METHOD: <code>$method</code>\n📞 $label: <code>" . h($number)
        . "</code>\n💰 AMOUNT: <code>$amt BDT</code>\n🆔 ID: <code>$pid</code></blockquote>", 'HTML');
    send_message($uid, '🎉 <b>WITHDRAW REQUEST SUBMITTED!</b>', main_keyboard($uid), 'HTML');

    $usd = $method === 'BINANCE' ? "\n💵 USD (≈" . BDT_TO_USD_RATE . ' BDT/$): <code>' . number_format($amount / BDT_TO_USD_RATE, 2, '.', '') . ' USD</code>' : '';
    $admin_msg = "✅ <b>NEW WITHDRAWAL REQUEST</b>\n\n<blockquote>🆔 USER: <code>$uid</code>\n📝 METHOD: <code>$method</code>\n📞 $label: <code>"
        . h($number) . "</code>\n💰 AMOUNT: <code>$amt BDT</code>$usd\n🆔 ID: <code>$pid</code></blockquote>";
    $kb = ikb([[ib('❌ REJECT', "admin_reject_$pid", 'danger'), ib('✅ APPROVE', "admin_approve_$pid", 'success')]]);
    global $ADMINS;
    foreach ($ADMINS as $aid) send_message($aid, $admin_msg, $kb, 'HTML');
}

function process_withdraw_cancel($chat_id, $mid, $uid): void {
    ud_set($uid, 'temp_withdraw', null);
    ud_set($uid, 'withdraw_mode', null);
    edit_text($chat_id, $mid, '❌ WITHDRAW CANCELLED');
    send_message($uid, tr($uid, 'menu_prompt'), main_keyboard($uid), 'Markdown');
}

function admin_approve_withdraw($chat_id, $mid, string $pid): void {
    $rd = q('SELECT * FROM withdraw_requests WHERE payment_id = ?', [$pid])->fetch(PDO::FETCH_ASSOC);
    if (!$rd) { cb_answer(); send_message($chat_id, '⚠️ REQUEST NOT FOUND!'); return; }
    if (in_array($rd['status'], ['approved', 'rejected'], true)) { cb_answer("⚠️ Already {$rd['status']}, no action taken.", true); return; }
    cb_answer();
    q("UPDATE withdraw_requests SET status = 'approved' WHERE payment_id = ?", [$pid]);
    send_message((int)$rd['user_id'], "🎉 <b>WITHDRAWAL APPROVED!</b>\n\n<blockquote>📝 METHOD: <code>{$rd['method']}</code>\n📞 NUMBER: <code>"
        . h($rd['number']) . "</code>\n💰 AMOUNT: <code>" . format_balance($rd['amount']) . ' BDT</code></blockquote>', null, 'HTML');
    edit_text($chat_id, $mid, "✅ APPROVED | User: {$rd['user_id']} | Amount: " . format_balance($rd['amount']) . ' BDT');
}

function admin_reject_withdraw($chat_id, $mid, string $pid): void {
    $rd = q('SELECT * FROM withdraw_requests WHERE payment_id = ?', [$pid])->fetch(PDO::FETCH_ASSOC);
    if (!$rd) { cb_answer(); send_message($chat_id, '⚠️ REQUEST NOT FOUND!'); return; }
    if (in_array($rd['status'], ['approved', 'rejected'], true)) { cb_answer("⚠️ Already {$rd['status']}, no action taken.", true); return; }
    cb_answer();
    q("UPDATE withdraw_requests SET status = 'rejected' WHERE payment_id = ?", [$pid]);
    $new = update_db_balance($rd['user_id'], (float)$rd['amount']);
    send_message((int)$rd['user_id'], "❌ <b>WITHDRAWAL REQUEST REJECTED</b>\n\n<blockquote>💰 AMOUNT REFUNDED: <code>" . format_balance($rd['amount'])
        . " BDT</code>\n💵 NEW BALANCE: <code>" . format_balance($new) . " BDT</code></blockquote>\n\nContact admin for more info.", null, 'HTML');
    edit_text($chat_id, $mid, "❌ REJECTED & REFUNDED | User: {$rd['user_id']} | Amount: " . format_balance($rd['amount']) . ' BDT');
}

// ==================== ADMIN: BALANCE / RATE / BAN / MENUS ====================
function admin_add_balance_start($chat_id, $uid): void {
    ud_set($uid, 'add_balance_mode', true);
    ud_set($uid, 'remove_balance_mode', false);
    send_message($chat_id, '💰 SEND USER ID TO ADD BALANCE:');
}
function admin_remove_balance_start($chat_id, $uid): void {
    ud_set($uid, 'remove_balance_mode', true);
    ud_set($uid, 'add_balance_mode', false);
    send_message($chat_id, '💸 SEND USER ID TO REMOVE BALANCE:');
}

function process_add_balance_user($chat_id, $uid, string $text): void {
    if (!ctype_digit($text)) { send_message($chat_id, '❌ INVALID USER ID!'); return; }
    if (!user_exists($text)) {
        send_message($chat_id, '❌ USER NOT FOUND!');
        ud_set($uid, 'add_balance_mode', false);
        return;
    }
    ud_set($uid, 'pending_add_user', (int)$text);
    send_message($chat_id, '💵 SEND AMOUNT TO ADD:');
}

function process_remove_balance_user($chat_id, $uid, string $text): void {
    if (!ctype_digit($text)) { send_message($chat_id, '❌ INVALID USER ID!'); return; }
    if (!user_exists($text)) {
        send_message($chat_id, '❌ USER NOT FOUND!');
        ud_set($uid, 'remove_balance_mode', false);
        return;
    }
    ud_set($uid, 'pending_remove_user', (int)$text);
    send_message($chat_id, '💸 SEND AMOUNT TO REMOVE:');
}

function process_add_balance_amount($chat_id, $uid, string $text): void {
    $amount = parse_float($text);
    if ($amount === null || $amount <= 0) { send_message($chat_id, '❌ INVALID AMOUNT!'); return; }
    $target = ud($uid, 'pending_add_user');
    if (!$target) { ud_set($uid, 'add_balance_mode', false); send_message($chat_id, '⚠️ SESSION EXPIRED.'); return; }
    $new = update_db_balance($target, $amount);
    send_message($chat_id, "✅ <b>ADD BALANCE SUCCESSFUL</b>\n🆔 USER: <code>$target</code>\n💰 ADDED: <code>" . format_balance($amount)
        . " BDT</code>\n📈 NEW BALANCE: <code>" . format_balance($new) . ' BDT</code>', null, 'HTML');
    send_message($target, '🎉 ADMIN ADDED <code>' . format_balance($amount) . " BDT</code> TO YOUR ACCOUNT!\n💵 NEW BALANCE: <code>" . format_balance($new) . ' BDT</code>', null, 'HTML');
    ud_set($uid, 'add_balance_mode', false);
    ud_set($uid, 'pending_add_user', null);
}

function process_remove_balance_amount($chat_id, $uid, string $text): void {
    $amount = parse_float($text);
    if ($amount === null || $amount <= 0) { send_message($chat_id, '❌ INVALID AMOUNT!'); return; }
    $target = ud($uid, 'pending_remove_user');
    if (!$target) { ud_set($uid, 'remove_balance_mode', false); send_message($chat_id, '⚠️ SESSION EXPIRED.'); return; }
    $old = (float)get_user($target)['balance'];
    if ($amount > $old) {
        send_message($chat_id, '❌ INSUFFICIENT BALANCE! Current: ' . format_balance($old) . ' BDT');
        ud_set($uid, 'remove_balance_mode', false);
        ud_set($uid, 'pending_remove_user', null);
        return;
    }
    $new = update_db_balance($target, -$amount);
    send_message($chat_id, "✅ <b>REMOVE BALANCE SUCCESSFUL</b>\n🆔 USER: <code>$target</code>\n💸 REMOVED: <code>" . format_balance($amount)
        . " BDT</code>\n📉 NEW BALANCE: <code>" . format_balance($new) . ' BDT</code>', null, 'HTML');
    send_message($target, '⚠️ ADMIN REMOVED <code>' . format_balance($amount) . " BDT</code> FROM YOUR ACCOUNT!\n💵 NEW BALANCE: <code>" . format_balance($new) . ' BDT</code>', null, 'HTML');
    ud_set($uid, 'remove_balance_mode', false);
    ud_set($uid, 'pending_remove_user', null);
}

function admin_otp_rate_start($chat_id, $uid): void {
    ud_set($uid, 'otp_rate_mode', true);
    send_message($chat_id, '💱 CURRENT OTP RATE: <code>' . number_format(get_otp_rate(), 2, '.', '') . " BDT</code>\n\n💵 SEND THE NEW RATE (e.g. 0.60):", cancel_keyboard(), 'HTML');
}

function process_otp_rate_amount($chat_id, $uid, string $text): void {
    ud_set($uid, 'otp_rate_mode', false);
    $r = parse_float($text);
    if ($r === null || $r <= 0) {
        send_message($chat_id, '❌ INVALID RATE! SEND A POSITIVE NUMBER, e.g. 0.60', system_config_keyboard());
        return;
    }
    set_otp_rate($r);
    send_message($chat_id, "✅ <b>OTP RATE UPDATED</b>\n💱 NEW RATE: <code>" . number_format($r, 2, '.', '') . ' BDT</code> PER OTP', system_config_keyboard(), 'HTML');
}

function process_ban_user($chat_id, $uid, string $text): void {
    if (!ctype_digit($text)) { send_message($chat_id, '❌ INVALID USER ID!'); return; }
    if (!user_exists($text)) { send_message($chat_id, '❌ USER NOT FOUND!'); ud_set($uid, 'admin_ban_mode', false); return; }
    if (is_user_banned($text)) { send_message($chat_id, '⚠️ USER IS ALREADY BANNED!'); ud_set($uid, 'admin_ban_mode', false); return; }
    ban_user($text);
    send_message($text, "🚫 <b>YOU HAVE BEEN BANNED</b>\n📞 Contact support.", null, 'HTML');
    send_message($chat_id, "✅ USER <code>$text</code> BANNED!", system_config_keyboard(), 'HTML');
    ud_set($uid, 'admin_ban_mode', false);
}

function process_unban_user($chat_id, $uid, string $text): void {
    if (!ctype_digit($text)) { send_message($chat_id, '❌ INVALID USER ID!'); return; }
    if (!is_user_banned($text)) { send_message($chat_id, '⚠️ THIS USER IS NOT BANNED!'); ud_set($uid, 'admin_unban_mode', false); return; }
    unban_user($text);
    send_message($text, '✅ <b>YOU HAVE BEEN UNBANNED!</b> Use /start', null, 'HTML');
    send_message($chat_id, "✅ USER <code>$text</code> UNBANNED!", system_config_keyboard(), 'HTML');
    ud_set($uid, 'admin_unban_mode', false);
}

function show_banned_users_list($chat_id): void {
    $list = load_banned_users();
    if (!$list) { send_message($chat_id, '📜 NO BANNED USERS.', system_config_keyboard()); return; }
    $t = "📜 <b>BANNED USER LIST</b>\n━━━━━━━━━━━━━━━━━━━━\n\n";
    foreach ($list as $i => $u) $t .= ($i + 1) . ". <code>$u</code>\n";
    $t .= "\n📊 Total: " . count($list);
    send_message($chat_id, $t, system_config_keyboard(), 'HTML');
}

function show_manage_services_menu($chat_id, $uid): void {
    $services = get_cached_services();
    if (!$services) { do_liveaccess_fetch(); $services = get_cached_services(); }
    if (!$services) { send_message($chat_id, '⚠️ No services are loaded yet. Please try again in a moment.', system_config_keyboard()); return; }
    ud_set($uid, 'admin_svc_list', $services);
    send_message($chat_id, manage_services_text(), ikb(build_manage_services_rows($services)), 'HTML');
}

function show_payment_management_menu($chat_id): void {
    send_message($chat_id, PAYMENT_SETUP_TEXT, ikb(build_payment_management_rows()), 'HTML');
}

function admin_min_withdraw_start($chat_id, $uid, string $key): void {
    global $PAYMENT_METHOD_LABELS;
    ud_set($uid, 'min_withdraw_mode', true);
    ud_set($uid, 'min_withdraw_target', $key);
    send_message($chat_id, "📉 {$PAYMENT_METHOD_LABELS[$key]} — CURRENT MINIMUM WITHDRAW: <code>" . number_format(get_min_withdraw($key), 0, '.', '')
        . " BDT</code>\n\n💵 SEND THE NEW MINIMUM (e.g. 50):", cancel_keyboard(), 'HTML');
}

function process_min_withdraw_amount($chat_id, $uid, string $text): void {
    global $PAYMENT_METHOD_LABELS;
    ud_set($uid, 'min_withdraw_mode', false);
    $key = ud($uid, 'min_withdraw_target');
    ud_set($uid, 'min_withdraw_target', null);
    if (!$key || !isset($PAYMENT_METHOD_LABELS[$key])) {
        send_message($chat_id, '⚠️ Session expired — please reopen MINIMUM WITHDRAW LIMITS.', admin_main_keyboard());
        return;
    }
    $a = parse_float($text);
    if ($a === null || $a <= 0) { send_message($chat_id, '❌ INVALID AMOUNT! SEND A POSITIVE NUMBER, e.g. 50', admin_main_keyboard()); return; }
    set_min_withdraw($key, $a);
    send_message($chat_id, "✅ <b>MINIMUM WITHDRAW UPDATED</b>\n{$PAYMENT_METHOD_LABELS[$key]} — NEW MINIMUM: <code>" . number_format($a, 0, '.', '') . ' BDT</code>', admin_main_keyboard(), 'HTML');
}

// ==================== BROADCAST ====================
function format_broadcast_caption(?string $c): string {
    if (!$c) return '<blockquote>📢 <b>ADMIN NOTICE :</b></blockquote>';
    $f = preg_replace('/(\d{3,}[xX]{3,})/', '<code>$1</code>', $c);
    return "<blockquote>📢 <b>ADMIN NOTICE :</b></blockquote>\n\n$f";
}

function broadcast_one(int $target, array $m): bool {
    $cap = isset($m['caption']) && $m['caption'] !== '' ? format_broadcast_caption($m['caption']) : null;
    $capx = $cap ? ['caption' => $cap, 'parse_mode' => 'HTML'] : [];
    if (isset($m['text'])) {
        $r = tg('sendMessage', ['chat_id' => $target, 'text' => format_broadcast_caption($m['text']), 'parse_mode' => 'HTML']);
    } elseif (isset($m['photo'])) {
        $r = tg('sendPhoto', ['chat_id' => $target, 'photo' => end($m['photo'])['file_id']] + $capx);
    } elseif (isset($m['video'])) {
        $r = tg('sendVideo', ['chat_id' => $target, 'video' => $m['video']['file_id']] + $capx);
    } elseif (isset($m['animation'])) {
        $r = tg('sendAnimation', ['chat_id' => $target, 'animation' => $m['animation']['file_id']] + $capx);
    } elseif (isset($m['document'])) {
        $r = tg('sendDocument', ['chat_id' => $target, 'document' => $m['document']['file_id']] + $capx);
    } elseif (isset($m['audio'])) {
        $r = tg('sendAudio', ['chat_id' => $target, 'audio' => $m['audio']['file_id']] + $capx);
    } elseif (isset($m['voice'])) {
        $r = tg('sendVoice', ['chat_id' => $target, 'voice' => $m['voice']['file_id']] + $capx);
    } elseif (isset($m['sticker'])) {
        $r = tg('sendSticker', ['chat_id' => $target, 'sticker' => $m['sticker']['file_id']]);
    } else {
        $r = tg('copyMessage', ['chat_id' => $target, 'from_chat_id' => $m['chat']['id'], 'message_id' => $m['message_id']]);
        if (!($r['ok'] ?? false)) {
            $r = tg('sendMessage', ['chat_id' => $target, 'parse_mode' => 'HTML',
                'text' => "📢 <b>ADMIN NOTICE :</b>\n\nYou have a new message, but it could not be displayed."]);
        }
    }
    return (bool)($r['ok'] ?? false);
}

function do_broadcast($chat_id, $uid, array $m): void {
    ud_set($uid, 'broadcast_mode', false);
    $all = get_all_users();
    if (!$all) { send_message($chat_id, '❌ No users found to send to!'); return; }
    $st = send_message($chat_id, "🚀 <b>Broadcast started…</b>\n🎯 Target: " . count($all) . ' users.', null, 'HTML');
    $ok = $fail = [];
    foreach ($all as $u) {
        try {
            if (broadcast_one((int)$u, $m)) $ok[] = $u; else $fail[] = $u;
        } catch (Throwable $e) {
            echo "Broadcast fail to $u: {$e->getMessage()}\n";
            $fail[] = $u;
        }
        usleep(50000);
    }
    $report = "✅ <b>ADMIN NOTICE COMPLETE !</b>\n\n📊 <b>BROADCAST REPORT:</b>\n\n"
        . '<blockquote>✅ SUCCESSFULLY SENT: ' . count($ok) . " USERS !</blockquote>\n"
        . '<blockquote>❌ FAILED TO SEND: ' . count($fail) . ' USERS !</blockquote>';
    if (!empty($st['result']['message_id'])) delete_message($chat_id, $st['result']['message_id']);
    send_message($chat_id, $report, main_keyboard($uid), 'HTML');
    $suffix = '';
    $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    for ($i = 0; $i < 5; $i++) $suffix .= $chars[random_int(0, 35)];
    if ($ok) send_doc($chat_id, implode("\n", $ok), "SUCCESS_$suffix.txt", '✅ Success User List');
    if ($fail) send_doc($chat_id, implode("\n", $fail), "FAILED_$suffix.txt", '❌ Failed User List');
}

// ==================== PROFILE / BALANCE (button + slash variants) ====================
function profile_html($uid, array $from): string {
    $u = get_user($uid);
    $s = get_user_stats($uid);
    $name = h(trim(($from['first_name'] ?? '') . ' ' . ($from['last_name'] ?? '')));
    $uname = h($from['username'] ?? tr($uid, 'no_username'));
    return tr($uid, 'profile_title') . "\n\n"
        . "<blockquote>🏷️ " . tr($uid, 'profile_name') . ": <b>$name</b></blockquote>\n"
        . "<blockquote>🆔 " . tr($uid, 'profile_username') . ": @$uname</blockquote>\n"
        . "<blockquote>🗝️ " . tr($uid, 'profile_id') . ": <code>$uid</code></blockquote>\n\n"
        . "<blockquote>💵 " . tr($uid, 'profile_balance') . ': <b>' . format_balance($u['balance']) . " BDT</b></blockquote>\n\n"
        . '✨ <b>' . tr($uid, 'profile_today') . "</b>\n"
        . '<blockquote>📱 ' . tr($uid, 'profile_numbers') . ": {$s['today_numbers']}\n🔑 " . tr($uid, 'profile_otps') . ": {$s['today_otps']}</blockquote>\n\n"
        . '🔥 <b>' . tr($uid, 'profile_7d') . "</b>\n"
        . '<blockquote>📱 ' . tr($uid, 'profile_numbers') . ": {$s['last7d_numbers']}\n🔑 " . tr($uid, 'profile_otps') . ": {$s['last7d_otps']}</blockquote>\n\n"
        . '🌐 <b>' . tr($uid, 'profile_all') . "</b>\n"
        . '<blockquote>📱 ' . tr($uid, 'profile_numbers') . ": {$s['total_numbers']}\n🔑 " . tr($uid, 'profile_otps') . ": {$s['total_otps']}</blockquote>";
}

// ==================== COMMANDS ====================
function cmd_start($chat_id, $uid, array $from, array $args): void {
    $is_new = !user_exists($uid);
    get_user($uid);
    touch_user_profile($from);
    if ($args) {
        $param = $args[0];
        if (is_range_request($param)) {
            if (fj_block_start($chat_id, $uid)) return;
            process_auto_number($chat_id, $uid, $param);
            return;
        }
        if (is_referral_request($param) && $is_new) {
            try {
                // only remember the referrer now; count after force-join, bonus after the first OTP
                ref_register($uid, (int)$param);
                ref_try_count($uid);
            } catch (Throwable $e) {
                echo 'Referral error: ' . $e->getMessage() . "\n";
            }
        }
    }
    ud_clear($uid);
    send_message($chat_id, tr($uid, 'welcome'), fj_welcome_markup($uid), 'Markdown');
    send_message($chat_id, tr($uid, 'menu_prompt'), main_keyboard($uid), 'Markdown');
}

function banned_guard($chat_id, $uid): bool {
    if (is_user_banned($uid)) { send_message($chat_id, tr($uid, 'banned'), main_keyboard($uid)); return true; }
    return false;
}

function handle_command(string $cmd, array $args, array $msg): void {
    $chat_id = $msg['chat']['id'];
    $from = $msg['from'];
    $uid = (string)$from['id'];
    switch ($cmd) {
        case 'start': cmd_start($chat_id, $uid, $from, $args); break;
        case 'get1number':
            if (banned_guard($chat_id, $uid)) return;
            show_app_selection($chat_id, $uid); break;
        case 'searchotp':
            if (banned_guard($chat_id, $uid)) return;
            ud_set($uid, 'mode', 'search_otp');
            send_message($chat_id, '🔍 **ENTER THE NUMBER TO SEARCH OTP:**', null, 'Markdown'); break;
        case 'balance':
            if (banned_guard($chat_id, $uid)) return;
            send_message($chat_id, '💰 BALANCE: <code>' . format_balance(get_user($uid)['balance']) . ' BDT</code>', main_keyboard($uid), 'HTML'); break;
        case 'profile':
            if (banned_guard($chat_id, $uid)) return;
            $u = get_user($uid);
            $s = get_user_stats($uid);
            $full = trim(($from['first_name'] ?? '') . ' ' . ($from['last_name'] ?? ''));
            $t = tr($uid, 'profile_title') . "\n━━━━━━━━━━━━━━━━━━━━━━\n\n"
                . '🏷️ ' . tr($uid, 'profile_name') . ': <code>' . h($full) . "</code>\n"
                . '🆔 ' . tr($uid, 'profile_username') . ': @' . h($from['username'] ?? tr($uid, 'no_username')) . "\n"
                . '🗝️ ' . tr($uid, 'profile_id') . ": <code>$uid</code>\n\n"
                . '💵 ' . tr($uid, 'profile_balance') . ': ' . format_balance($u['balance']) . " BDT\n\n"
                . '✨ ' . tr($uid, 'profile_today') . ": 📱 {$s['today_numbers']} | 🔑 {$s['today_otps']}\n"
                . '🔥 ' . tr($uid, 'profile_7d') . ": 📱 {$s['last7d_numbers']} | 🔑 {$s['last7d_otps']}\n"
                . '🌐 ' . tr($uid, 'profile_all') . ": 📱 {$s['total_numbers']} | 🔑 {$s['total_otps']}";
            send_message($chat_id, $t, ikb([[ib(tr($uid, 'btn_language'), 'lang_menu', 'primary')]]), 'HTML'); break;
        case 'refer':
            if (banned_guard($chat_id, $uid)) return;
            if (!is_button_enabled('btn_refer')) { send_message($chat_id, tr($uid, 'menu_prompt'), main_keyboard($uid), 'Markdown'); break; }
            refer_command($chat_id, $uid); break;
        case 'leaderboard':
            if (banned_guard($chat_id, $uid)) return;
            leaderboard_command($chat_id, $uid); break;
        case 'pecheck': pe_check($chat_id, $from); break;
        case 'pemissing': if (is_admin($uid)) pe_missing($chat_id); break;
        case 'peverify': if (is_admin($uid)) pe_verify($chat_id); break;
        case 'setpe': if (is_admin($uid)) pe_setpe($chat_id, $msg); break;
        case 'addpack': if (is_admin($uid)) pe_addpack($chat_id, $args); break;
        default: break; // unknown command: ignored (same as the Python bot)
    }
}

// ==================== MESSAGE HANDLER ====================
function reset_admin_modes($uid): void {
    $d = ud_all($uid);
    foreach (['admin_ban_mode', 'admin_unban_mode', 'add_balance_mode', 'remove_balance_mode', 'otp_rate_mode',
              'min_withdraw_mode', 'broadcast_mode'] as $k) $d[$k] = false;
    foreach (['pending_add_user', 'pending_remove_user', 'min_withdraw_target', 'mode',
              'ref_input', 'fj_add', 'svc_price_sid', 'country_price_name'] as $k) $d[$k] = null;
    ud_save($uid, $d);
}

function process_message(array $msg): void {
    global $PE_REVERSE;
    if (empty($msg['from']) || !empty($msg['from']['is_bot'])) return;
    $chat_id = $msg['chat']['id'];
    $from = $msg['from'];
    $uid = (string)$from['id'];
    $isAdmin = is_admin($uid);
    $text = isset($msg['text']) ? trim($msg['text']) : '';
    if ($text !== '' && isset($PE_REVERSE[$text]) && empty($msg['entities'])) $text = $PE_REVERSE[$text];
    if (user_exists($uid)) touch_user_profile($from);

    // non-text message: only meaningful for an admin broadcast
    if ($text === '') {
        if ($isAdmin && ud($uid, 'broadcast_mode')) do_broadcast($chat_id, $uid, $msg);
        return;
    }

    // slash commands
    if ($text[0] === '/' && preg_match('/^\/(\w+)(?:@\w+)?(?:\s+(.*))?$/su', $text, $cm)) {
        $args = isset($cm[2]) && trim($cm[2]) !== '' ? preg_split('/\s+/', trim($cm[2])) : [];
        handle_command(strtolower($cm[1]), $args, $msg);
        return;
    }

    // escape hatch: BACK TO ADMIN / BACK TO MAIN
    if ($isAdmin && ($text === '🔙 BACK TO ADMIN' || $text === '🔙 BACK TO MAIN')) {
        reset_admin_modes($uid);
        if ($text === '🔙 BACK TO ADMIN') {
            ud_set($uid, 'user_management_mode', null);
            ud_set($uid, 'system_config_mode', null);
            ud_set($uid, 'admin_mode', 'main');
            send_message($chat_id, '🔙 Back to admin panel.', admin_main_keyboard());
        } else {
            ud_set($uid, 'admin_mode', null);
            send_message($chat_id, '🔙 Back to main menu.', main_keyboard($uid));
        }
        return;
    }

    // withdraw flow
    $wm = ud($uid, 'withdraw_mode');
    if ($wm === 'select_method') { withdraw_method_selected($chat_id, $uid, $text); return; }
    if ($wm === 'amount') { withdraw_amount_received($chat_id, $uid, $text); return; }
    if ($wm === 'number') { withdraw_number_received($chat_id, $uid, $text); return; }

    // admin input modes
    if ($isAdmin) {
        if (ud($uid, 'add_balance_mode')) {
            if (ud($uid, 'pending_add_user')) process_add_balance_amount($chat_id, $uid, $text);
            else process_add_balance_user($chat_id, $uid, $text);
            return;
        }
        if (ud($uid, 'remove_balance_mode')) {
            if (ud($uid, 'pending_remove_user')) process_remove_balance_amount($chat_id, $uid, $text);
            else process_remove_balance_user($chat_id, $uid, $text);
            return;
        }
        if (ud($uid, 'country_price_name')) { process_country_price_input($chat_id, $uid, $text); return; }
        if (ud($uid, 'svc_price_sid')) { process_svc_price_input($chat_id, $uid, $text); return; }
        if (ud($uid, 'ref_input')) { process_ref_input($chat_id, $uid, $text); return; }
        if (ud($uid, 'fj_add')) { process_fj_add($chat_id, $uid, $text, $msg); return; }
        if (ud($uid, 'otp_rate_mode')) { process_otp_rate_amount($chat_id, $uid, $text); return; }
        if (ud($uid, 'min_withdraw_mode')) { process_min_withdraw_amount($chat_id, $uid, $text); return; }
        if (ud($uid, 'admin_ban_mode')) { process_ban_user($chat_id, $uid, $text); return; }
        if (ud($uid, 'admin_unban_mode')) { process_unban_user($chat_id, $uid, $text); return; }
    }

    // CUSTOM RANGE
    if (ud($uid, 'mode') === 'custom_range') {
        ud_set($uid, 'mode', null);
        $range_text = strtoupper(trim($text));
        if (!preg_match('/\d/', $range_text)) {
            send_message($chat_id, "❌ <b>INVALID RANGE!</b>\n\n<blockquote>Correct example: <code>234XXX</code></blockquote>", main_keyboard($uid), 'HTML');
            return;
        }
        process_numbers($chat_id, $uid, $range_text, 1);
        return;
    }

    // ban check
    if (!$isAdmin && is_user_banned($uid)) { send_message($chat_id, tr($uid, 'banned'), main_keyboard($uid)); return; }

    // cancel
    if ($text === '❌ CANCEL') {
        ud_clear($uid);
        send_message($chat_id, '❌ CANCELLED', main_keyboard($uid));
        return;
    }

    // main menu
    if (is_menu_btn($text, 'btn_profile') && is_button_enabled('btn_profile')) {
        send_message($chat_id, profile_html($uid, $from), ikb([[ib(tr($uid, 'btn_language'), 'lang_menu', 'primary')]]), 'HTML');
        return;
    }
    if (is_menu_btn($text, 'btn_balance')) {
        $bal = get_user($uid)['balance'];
        send_message($chat_id, tr($uid, 'balance_title') . "\n\n<blockquote>💵 " . tr($uid, 'balance_total') . ': <b>' . format_balance($bal) . ' BDT</b></blockquote>',
            ikb([[ib(tr($uid, 'btn_withdraw'), 'withdraw_start', 'primary')]]), 'HTML');
        return;
    }
    if (is_menu_btn($text, 'btn_refer') && is_button_enabled('btn_refer')) { refer_command($chat_id, $uid); return; }

    if (is_menu_btn($text, 'btn_search_otp') && is_button_enabled('btn_search_otp')) {
        ud_set($uid, 'mode', 'search_otp');
        send_message($chat_id, tr($uid, 'search_otp_prompt'), null, 'Markdown');
        return;
    }
    if (ud($uid, 'mode') === 'search_otp') {
        ud_set($uid, 'mode', null);
        perform_otp_search($chat_id, $uid, normalize_number($text));
        return;
    }
    if (is_menu_btn($text, 'btn_2fa') && is_button_enabled('btn_2fa')) { get_2fa_code_start($chat_id, $uid); return; }
    if (is_menu_btn($text, 'btn_get_number')) { show_app_selection($chat_id, $uid); return; }
    if (ud($uid, 'mode') === 'get_2fa') { process_2fa_key($chat_id, $uid, $text); return; }
    if (is_menu_btn($text, 'btn_leaderboard') && is_button_enabled('btn_leaderboard')) { leaderboard_command($chat_id, $uid); return; }
    if (is_menu_btn($text, 'btn_traffic') && is_button_enabled('btn_traffic')) { traffic_command($chat_id, $uid); return; }
    if (is_menu_btn($text, 'btn_support') && is_button_enabled('btn_support')) {
        send_message($chat_id, tr($uid, 'support_text'), ikb([
            [iu(tr($uid, 'btn_support_inline'), SUPPORT_LINK, 'primary')],
            [iu(tr($uid, 'btn_developer'), DEVELOPER_LINK, 'danger')],
            [iu(tr($uid, 'btn_active_range'), RANGE_GROUP_LINK, 'success')],
        ]), 'Markdown');
        return;
    }

    // admin panel
    if (is_menu_btn($text, 'btn_admin_panel') && $isAdmin) {
        ud_set($uid, 'admin_mode', 'main');
        send_message($chat_id, "⌬━━━━━━━━━━━━━━━━━━━━⌬\n   WELCOME ADMIN PANEL\n⌬━━━━━━━━━━━━━━━━━━━━⌬", admin_main_keyboard());
        return;
    }

    $am = ud($uid, 'admin_mode');
    $sm = ud($uid, 'system_config_mode');
    $um = ud($uid, 'user_management_mode');

    if ($text === '👥 USER MANAGEMENT' && $am === 'main' && $isAdmin) {
        ud_set($uid, 'user_management_mode', 'main');
        send_message($chat_id, '👥 User Management:', user_management_keyboard());
        return;
    }
    if ($text === '⚙️ SYSTEM CONFIGURATION' && $am === 'main' && $isAdmin) {
        ud_set($uid, 'system_config_mode', 'main');
        send_message($chat_id, '⚙️ System Configuration:', system_config_keyboard());
        return;
    }
    if ($text === '💳 PAYMENT SETUP' && $am === 'main' && $isAdmin) { show_payment_management_menu($chat_id); return; }
    if ($text === '📈 TODAY ALL STATUS' && $sm === 'main' && $isAdmin) {
        [$tn, $to, $sn, $so, $an, $ao] = get_global_system_stats();
        send_message($chat_id, "📊 <b>SYSTEM STATUS</b>\n━━━━━━━━━━━━━━━━━━━━━━\n\n✨ <b>TODAY</b>\n📱 NUMBERS: $tn\n🔑 OTPS: $to\n\n🔥 <b>LAST 7 DAYS</b>\n📱 NUMBERS: $sn\n🔑 OTPS: $so\n\n🌐 <b>ALL TIME</b>\n📱 NUMBERS: $an\n🔑 OTPS: $ao", null, 'HTML');
        return;
    }
    if ($text === '👤 USER STATUS CHECK' && $isAdmin) {
        ud_set($uid, 'mode', 'input_user_id');
        send_message($chat_id, '🔍 ENTER TELEGRAM ID:', cancel_keyboard());
        return;
    }
    if (ud($uid, 'mode') === 'input_user_id' && $isAdmin) {
        if (!ctype_digit($text)) { send_message($chat_id, '❌ INVALID ID!'); return; }
        ud_set($uid, 'mode', null);
        $s = get_user_stats($text);
        send_message($chat_id, "👤 <b>USER STATUS</b> — <code>$text</code>\n━━━━━━━━━━━━━━━━━━━━━━\n\n✨ TODAY: 📱 {$s['today_numbers']} | 🔑 {$s['today_otps']}\n🔥 7 DAYS: 📱 {$s['last7d_numbers']} | 🔑 {$s['last7d_otps']}\n🌐 ALL TIME: 📱 {$s['total_numbers']} | 🔑 {$s['total_otps']}",
            ikb([[ib('📂 CHECK ALL DATA', "full_logs_$text", 'primary')]]), 'HTML');
        return;
    }
    if ($text === '🆔 ALL USER ID' && $um === 'main' && $isAdmin) {
        $users = get_all_users();
        if ($users) {
            $lines = [];
            foreach ($users as $i => $u) $lines[] = ($i + 1) . ". $u";
            send_doc($chat_id, implode("\n", $lines), 'ALL_USERS_' . count($users) . '.txt', '👥 Total Users: ' . count($users), user_management_keyboard());
        } else {
            send_message($chat_id, 'No users found.', user_management_keyboard());
        }
        return;
    }
    if ($text === '💰 ALL USER BALANCE' && $um === 'main' && $isAdmin) {
        $rows = q('SELECT user_id, balance FROM users ORDER BY rowid')->fetchAll(PDO::FETCH_ASSOC);
        if ($rows) {
            $total = 0.0;
            $lines = [];
            foreach ($rows as $i => $r) {
                $total += (float)$r['balance'];
                $lines[] = ($i + 1) . ". {$r['user_id']}: " . number_format((float)$r['balance'], 2, '.', '') . ' BDT';
            }
            $tt = number_format($total, 2, '.', '');
            send_doc($chat_id, "💰 TOTAL BALANCE: $tt BDT\n\n" . implode("\n", $lines), 'BALANCES_' . number_format($total, 0, '.', '') . '.txt', "💵 Total Balance: $tt BDT", user_management_keyboard());
        } else {
            send_message($chat_id, 'No data.', user_management_keyboard());
        }
        return;
    }
    if ($text === '📜 BAN USER LIST' && $isAdmin) { show_banned_users_list($chat_id); return; }
    if ($sm === 'main' && $isAdmin) {
        if ($text === '⛔ BAN USER') { ud_set($uid, 'admin_ban_mode', true); ud_set($uid, 'admin_unban_mode', false); send_message($chat_id, '🚫 SEND TELEGRAM ID TO BAN USER:'); return; }
        if ($text === '🔓 UNBAN USER') { ud_set($uid, 'admin_unban_mode', true); ud_set($uid, 'admin_ban_mode', false); send_message($chat_id, '🔓 SEND TELEGRAM ID TO UNBAN USER:'); return; }
        if ($text === '➕ ADD BALANCE') { admin_add_balance_start($chat_id, $uid); return; }
        if ($text === '➖ REMOVE BALANCE') { admin_remove_balance_start($chat_id, $uid); return; }
        if ($text === '💱 OTP RATE') { admin_otp_rate_start($chat_id, $uid); return; }
        if ($text === '📡 MANAGE SERVICES') { show_manage_services_menu($chat_id, $uid); return; }
        if ($text === '🔘 MANAGE BUTTONS') {
            send_message($chat_id, "🔘 <b>MANAGE BUTTONS</b>\n\n<blockquote>✅ = visible in main menu | ❌ = hidden from main menu\nTap a button to show/hide it for users.</blockquote>", ikb(build_manage_buttons_rows()), 'HTML');
            return;
        }
        if ($text === '🎁 REFER CONTROL') { show_refer_control_menu($chat_id); return; }
        if ($text === '🔐 FORCE JOIN') { show_fj_menu($chat_id); return; }
        if ($text === '🔢 NUMBER MANAGE') {
            send_message($chat_id, number_manage_text(), ikb(build_number_manage_rows()), 'HTML');
            return;
        }
    }

    // broadcast
    if ($text === '📢 BROADCAST' && $isAdmin) {
        ud_set($uid, 'broadcast_mode', true);
        send_message($chat_id, "📢 <b>ADMIN BROADCAST PANEL (PRO)</b>\n\n💬 Send the message you want to broadcast now. Text, photo, video, document, voice, audio, animation and sticker are all supported, and a professional header is added automatically.\n\n✨ Ranges like 237XXX become click-to-copy automatically.", cancel_keyboard(), 'HTML');
        return;
    }
    if ($isAdmin && ud($uid, 'broadcast_mode')) { do_broadcast($chat_id, $uid, $msg); return; }

    send_message($chat_id, tr($uid, 'menu_prompt'), main_keyboard($uid), 'Markdown');
}

// ==================== CALLBACK HANDLER ====================
function process_callback(array $cb): void {
    global $CB_ANSWERED, $CUR_CB_ID, $LAST_RANGE, $SERVICE_DESIGN_NAMES, $BUTTON_FLAG_LABELS, $PAYMENT_METHOD_LABELS;
    $CUR_CB_ID = $cb['id'];
    $CB_ANSWERED = false;
    $uid = (string)$cb['from']['id'];
    $data = (string)($cb['data'] ?? '');
    $isAdmin = is_admin($uid);
    if (empty($cb['message'])) { cb_answer(); return; }
    $chat_id = $cb['message']['chat']['id'];
    $mid = $cb['message']['message_id'];

    // double tap on the same button of the same message → the second (queued) tap is ignored, so no duplicate message / number
    $gkey = ($data === 'noop_svc' || str_starts_with($data, 'pfx:') || str_starts_with($data, 'cprice_pg_') || str_starts_with($data, 'fj'))
        ? null : "c|$uid|$mid|$data";
    if ($gkey !== null && !tap_claim($gkey, DUP_CLICK_WINDOW)) { cb_answer(); return; }

    try {
        handle_callback($cb, $uid, $data, $isAdmin, $chat_id, $mid);
    } finally {
        if ($gkey !== null) mark_tap($gkey);
        cb_answer();
    }
}

function handle_callback(array $cb, string $uid, string $data, bool $isAdmin, $chat_id, $mid): void {
    global $LAST_RANGE, $SERVICE_DESIGN_NAMES, $BUTTON_FLAG_LABELS, $PAYMENT_METHOD_LABELS;

    if (!$isAdmin && is_user_banned($uid)) { cb_answer(); edit_text($chat_id, $mid, tr($uid, 'banned')); return; }
    if ($data === 'noop_svc') return;
    if (str_starts_with($data, 'fj')) { fj_callback($cb, $uid, $data, $isAdmin, $chat_id, $mid); return; }

    if (str_starts_with($data, 'pfx:')) {
        [, $off_flag, $joined] = array_pad(explode(':', $data, 3), 3, '');
        $nums = array_values(array_filter(explode(',', $joined)));
        if (!$nums) return;
        $off = $off_flag === '1';
        set_prefix_off($uid, $off);
        $sid = '';
        foreach ($cb['message']['reply_markup']['inline_keyboard'] ?? [] as $row) {
            foreach ($row as $b) {
                if (($b['callback_data'] ?? '') === 'noop_svc') $sid = preg_replace('/^📱\s*/u', '', $b['text']);
            }
        }
        $kb = build_number_keyboard($nums[0], is_number_template_v2_on(), get_country_info($nums[0])[0], $sid, $uid, $nums);
        $swap = swap_numbers_in_message($cb['message'], $nums, $off);
        if ($swap) tg('editMessageText', ['chat_id' => $chat_id, 'message_id' => $mid, 'text' => $swap[0], 'entities' => $swap[1], 'reply_markup' => $kb]);
        else edit_markup($chat_id, $mid, $kb);
        cb_answer();
        return;
    }

    if ($data === 'close_admin_menu') {
        cb_answer();
        $r = delete_message($chat_id, $mid);
        if (!($r['ok'] ?? false)) edit_markup($chat_id, $mid, null);
        return;
    }

    // ---- COUNTRY PRICING SETUP ----
    if ($data === 'cprice_menu' && $isAdmin) {
        cb_answer();
        $services = ud($uid, 'admin_svc_list') ?: get_cached_services();
        $countries = all_countries($services ?: []);
        $d = ud_all($uid);
        $d['admin_country_list'] = $countries;
        $d['cprice_page'] = 0;
        ud_save($uid, $d);
        edit_text($chat_id, $mid, country_price_text(), 'HTML', ikb(build_country_price_rows($countries, 0)));
        return;
    }
    if (str_starts_with($data, 'cprice_pg_') && $isAdmin) {
        cb_answer();
        $pg = (int)substr($data, 10);
        $countries = ud($uid, 'admin_country_list', []);
        ud_set($uid, 'cprice_page', $pg);
        edit_markup($chat_id, $mid, ikb(build_country_price_rows($countries, $pg)));
        return;
    }
    if (str_starts_with($data, 'cprice_') && $isAdmin) {
        $idx = (int)substr($data, 7);
        $countries = ud($uid, 'admin_country_list', []);
        if ($idx >= count($countries)) { cb_answer('⚠️ Country list changed — please reopen COUNTRY PRICING SETUP.', true); return; }
        [$flag, $cname] = $countries[$idx];
        ud_set($uid, 'country_price_name', $cname);
        $cur = get_country_price($cname);
        $cur_txt = $cur !== null ? fmt_g($cur) . ' BDT' : 'NOT SET (service prices apply)';
        cb_answer();
        send_message($uid, "🌍 <b>$flag " . h($cname) . "</b>\nCURRENT COUNTRY PRICE: <b>$cur_txt</b>\n\n"
            . "✏️ SEND THE NEW PRICE IN BDT (e.g. <code>0.5</code>) — it is set for this country in ALL services.\nSend <code>0</code> to remove the country price.",
            cancel_keyboard(), 'HTML');
        return;
    }

    // ---- SERVICE PRICING SETUP ----
    if ($data === 'svcprice_menu' && $isAdmin) {
        cb_answer();
        $services = ud($uid, 'admin_svc_list') ?: get_cached_services();
        ud_set($uid, 'admin_svc_list', $services);
        edit_text($chat_id, $mid, service_price_text(), 'HTML', ikb(build_service_price_rows($services ?: [])));
        return;
    }
    if ($data === 'svcprice_back' && $isAdmin) {
        cb_answer();
        $services = ud($uid, 'admin_svc_list') ?: get_cached_services();
        edit_text($chat_id, $mid, manage_services_text(), 'HTML', ikb(build_manage_services_rows($services ?: [])));
        return;
    }
    if (str_starts_with($data, 'svcprice_') && $isAdmin) {
        $idx = (int)substr($data, 9);
        $services = ud($uid, 'admin_svc_list') ?: get_cached_services();
        if ($idx >= count($services)) { cb_answer('⚠️ Service list changed — please reopen MANAGE SERVICES.', true); return; }
        $sid = $services[$idx]['sid'] ?? 'Service ' . ($idx + 1);
        ud_set($uid, 'svc_price_sid', $sid);
        $cur = get_service_price($sid);
        $cur_txt = $cur !== null ? fmt_g($cur) . ' BDT' : 'DEFAULT (' . number_format(get_otp_rate(), 2, '.', '') . ' BDT)';
        cb_answer();
        send_message($uid, '💰 <b>' . h($sid) . "</b>\nCURRENT PRICE: <b>$cur_txt</b>\n\n"
            . "✏️ SEND THE NEW PRICE IN BDT (e.g. <code>0.2</code> = 20 paisa)\nSend <code>0</code> to go back to the DEFAULT rate.",
            cancel_keyboard(), 'HTML');
        return;
    }

    // ---- REFER CONTROL ----
    if ($data === 'refctl_tog' && $isAdmin) {
        $on = !is_ref_commission_on();
        set_switch('ref_commission', $on);
        edit_text($chat_id, $mid, refer_control_text(), 'HTML', ikb(build_refer_control_rows()));
        cb_answer(($on ? '✅ ON' : '❌ OFF') . ': OTP COMMISSION');
        return;
    }
    if (($data === 'refctl_bonus' || $data === 'refctl_comm') && $isAdmin) {
        $key = substr($data, 7);
        ud_set($uid, 'ref_input', $key);
        $label = $key === 'bonus' ? 'REFER BONUS' : 'COMMISSION PER OTP';
        $cur = $key === 'bonus' ? get_referral_bonus() : get_ref_commission();
        cb_answer();
        send_message($uid, "✏️ CURRENT $label: " . number_format($cur, 2, '.', '') . " BDT\n\n💵 SEND THE NEW AMOUNT (e.g. 0.50):", cancel_keyboard());
        return;
    }

    if ($data === 'refctl_list' && $isAdmin) {
        cb_answer();
        $rows = q("SELECT u.user_id, u.username, u.referral_count AS refers, COALESCE(u.ref_earned, 0) AS earned,
                   (SELECT COUNT(*) FROM users r WHERE r.referred_by = u.user_id AND r.ref_state = 'pending_otp') AS pending
                   FROM users u WHERE u.referral_count > 0 ORDER BY u.referral_count DESC, u.rowid")->fetchAll(PDO::FETCH_ASSOC);
        $total = 0;
        foreach ($rows as $r_) $total += (int)$r_['refers'];
        $content = "👥 REFERRAL USER LIST\n"
            . 'Generated: ' . date('d/m/Y h:i A') . "\n"
            . 'Total referrers: ' . count($rows) . " | Total refers: $total\n"
            . "━━━━━━━━━━━━━━━━━━━━━━\n\n";
        foreach ($rows as $i => $r_) {
            $refers = (int)$r_['refers'];
            $active = max(0, $refers - (int)$r_['pending']);   // ACTIVE = the referred user received at least 1 OTP (old referrals count as active)
            $who = $r_['user_id'] . (($r_['username'] ?? '') !== '' ? ' (@' . $r_['username'] . ')' : '');
            $content .= ($i + 1) . '. ' . $who . " → $refers REFERS | ACTIVE (got OTP): $active | EARNED: "
                . number_format((float)$r_['earned'], 2, '.', '') . " BDT\n";
        }
        if (!$rows) $content .= "No referrals yet.\n";
        send_doc($uid, $content, 'REFERRAL_USER_LIST_' . date('Ymd_Hi') . '.txt',
            '✅ <b>REFERRAL USER LIST</b> — ' . count($rows) . " referrers, $total refers", null, 'HTML');
        return;
    }

    // ---- 2 / 3 NUMBERS PER CLICK ----
    if (($data === 'togmulti2' || $data === 'togmulti3') && $isAdmin) {
        $key = $data === 'togmulti2' ? 'multi_num_2' : 'multi_num_3';
        $other = $data === 'togmulti2' ? 'multi_num_3' : 'multi_num_2';
        $on = !get_switch($key, false);
        set_switch($key, $on);
        if ($on) set_switch($other, false);   // only one mode at a time
        edit_markup($chat_id, $mid, ikb(build_number_manage_rows()));
        cb_answer(($on ? '✅ ON' : '❌ OFF') . ': ' . ($data === 'togmulti2' ? '2' : '3') . ' NUMBERS PER CLICK');
        return;
    }

    if (str_starts_with($data, 'svcdesign_') && $isAdmin) {
        $n = (int)substr($data, 10);
        if (!isset($SERVICE_DESIGN_NAMES[$n])) { cb_answer('⚠️ Unknown design.', true); return; }
        set_service_design($n);
        $services = ud($uid, 'admin_svc_list') ?: get_cached_services();
        edit_markup($chat_id, $mid, ikb(build_manage_services_rows($services)));
        cb_answer('🎨 GET NUMBER design: ' . $SERVICE_DESIGN_NAMES[$n]);
        return;
    }
    if (str_starts_with($data, 'togsvc_') && $isAdmin) {
        $idx = (int)substr($data, 7);
        $services = ud($uid, 'admin_svc_list') ?: get_cached_services();
        if ($idx >= count($services)) { cb_answer('⚠️ Service list changed — please reopen MANAGE SERVICES.', true); return; }
        $sid = $services[$idx]['sid'] ?? 'Service ' . ($idx + 1);
        $cur = is_service_enabled($sid);
        set_service_enabled($sid, !$cur);
        edit_markup($chat_id, $mid, ikb(build_manage_services_rows($services)));
        cb_answer(($cur ? '❌ Disabled' : '✅ Enabled') . ": $sid");
        return;
    }
    if (str_starts_with($data, 'togbtn_') && $isAdmin) {
        $key = substr($data, 7);
        if (!isset($BUTTON_FLAG_LABELS[$key])) { cb_answer('⚠️ Unknown button.', true); return; }
        $cur = is_button_enabled($key);
        set_button_enabled($key, !$cur);
        edit_markup($chat_id, $mid, ikb(build_manage_buttons_rows()));
        cb_answer(($cur ? '❌ Disabled' : '✅ Enabled') . ': ' . $BUTTON_FLAG_LABELS[$key]);
        return;
    }
    if ($data === 'togoldnum' && $isAdmin) {
        $on = !is_old_number_delete_on();
        set_old_number_delete($on);
        edit_markup($chat_id, $mid, ikb(build_number_manage_rows()));
        cb_answer(($on ? '✅ ON' : '❌ OFF') . ': OLD NUMBER DELETE');
        return;
    }
    if ($data === 'togshortsms' && $isAdmin) {
        $on = !get_switch('short_sms', true);
        set_short_sms($on);
        edit_markup($chat_id, $mid, ikb(build_number_manage_rows()));
        cb_answer(($on ? '✅ ON' : '❌ OFF') . ': SHORT SMS');
        return;
    }
    if ($data === 'togtplv2' && $isAdmin) {
        $on = !is_number_template_v2_on();
        set_number_template_v2($on);
        edit_markup($chat_id, $mid, ikb(build_number_manage_rows()));
        cb_answer(($on ? '✅ ON' : '❌ OFF') . ': NUMBER TEMPLATE V2');
        return;
    }
    if (str_starts_with($data, 'togpay_') && $isAdmin) {
        $key = substr($data, 7);
        if (!isset($PAYMENT_METHOD_LABELS[$key])) { cb_answer('⚠️ Unknown payment method.', true); return; }
        $cur = is_payment_method_enabled($key);
        set_payment_method_enabled($key, !$cur);
        edit_markup($chat_id, $mid, ikb(build_payment_management_rows()));
        cb_answer(($cur ? '❌ Disabled' : '✅ Enabled') . ': ' . $PAYMENT_METHOD_LABELS[$key]);
        return;
    }
    if ($data === 'minwd_menu' && $isAdmin) {
        cb_answer();
        edit_text($chat_id, $mid, "📉 <b>MINIMUM WITHDRAW LIMITS</b>\n\n<blockquote>Tap a payment method, then send the new minimum amount for that method only.</blockquote>", 'HTML', ikb(build_min_withdraw_menu_rows()));
        return;
    }
    if ($data === 'minwd_back' && $isAdmin) {
        cb_answer();
        edit_text($chat_id, $mid, PAYMENT_SETUP_TEXT, 'HTML', ikb(build_payment_management_rows()));
        return;
    }
    if (str_starts_with($data, 'selminwd_') && $isAdmin) {
        $key = substr($data, 9);
        if (!isset($PAYMENT_METHOD_LABELS[$key])) { cb_answer('⚠️ Unknown payment method.', true); return; }
        cb_answer();
        admin_min_withdraw_start($chat_id, $uid, $key);
        return;
    }

    // language
    if ($data === 'lang_menu') {
        cb_answer();
        send_message($chat_id, tr($uid, 'lang_select_prompt'), ikb([[ib(tr($uid, 'btn_lang_en'), 'set_lang_en', 'primary'), ib(tr($uid, 'btn_lang_bn'), 'set_lang_bn', 'success')]]), 'HTML');
        return;
    }
    if ($data === 'set_lang_en' || $data === 'set_lang_bn') {
        cb_answer();
        set_user_lang($uid, $data === 'set_lang_en' ? 'en' : 'bn');
        send_message($chat_id, tr($uid, 'lang_changed'), null, 'HTML');
        send_message($uid, tr($uid, 'menu_prompt'), main_keyboard($uid), 'Markdown');
        return;
    }

    // CHANGE COUNTRY (template V2)
    if ($data === 'change_country') {
        $ranges = ud($uid, 'la_ranges');
        $idx = ud($uid, 'la_svc_idx');
        $sid = ud($uid, 'la_sid', '');
        if ($ranges && $idx !== null && $sid !== '') {
            cb_answer();
            edit_text($chat_id, $mid, "📞 <b>GET NUMBER</b>\n\n<blockquote>📱 Service: <b>" . h($sid) . "</b></blockquote>\n<blockquote>🌍 Select your preferred <b>Country</b>:</blockquote>", 'HTML', build_countries_keyboard($ranges, $idx, (string)$sid));
            return;
        }
        $data = 'back_services';
    }

    // SERVICE SELECTION
    if (str_starts_with($data, 'svc_')) {
        $idx = (int)substr($data, 4);
        $services = ud($uid, 'la_services', []);
        if (!$services) { $services = get_cached_services(); ud_set($uid, 'la_services', $services); }
        if ($idx >= count($services)) { cb_answer('Service not found. Please try again.', true); return; }
        $svc = $services[$idx];
        $sid = $svc['sid'] ?? 'Service';
        $ranges = $svc['ranges'] ?? [];
        if (!is_service_enabled($sid)) { cb_answer('This service is currently disabled.', true); return; }
        if (!$ranges) { cb_answer('No ranges available for this service right now.', true); return; }
        $d = ud_all($uid);
        $d['la_svc_idx'] = $idx;
        $d['la_sid'] = $sid;
        $d['la_ranges'] = $ranges;
        ud_save($uid, $d);
        cb_answer();
        edit_text($chat_id, $mid, "📞 <b>GET NUMBER</b>\n\n<blockquote>📱 Service: <b>" . h($sid) . "</b></blockquote>\n<blockquote>🌍 Select your preferred <b>Country</b>:</blockquote>", 'HTML', build_countries_keyboard($ranges, $idx, (string)$sid));
        return;
    }

    // RANGE SELECTION
    if (str_starts_with($data, 'rng_')) {
        $idx = (int)substr($data, 4);
        $ranges = ud($uid, 'la_ranges', []);
        if ($idx >= count($ranges)) { cb_answer('Range not found. Please try again.', true); return; }
        cb_answer();
        // Instant loading text (buttons removed); the number message replaces it, so it disappears by itself.
        edit_text($chat_id, $mid, '⏳ <b>GETTING NUMBER...</b>', 'HTML');
        fast_allocate_number($chat_id, $mid, $uid, (string)$ranges[$idx], (string)ud($uid, 'la_sid', ''));
        return;
    }

    if ($data === 'custom_range') {
        cb_answer();
        ud_set($uid, 'mode', 'custom_range');
        edit_text($chat_id, $mid, "⚙️ <b>CUSTOM RANGE</b>\n\n<blockquote>📶 Type your custom range.\nExample: <code>234XXX</code> or <code>225XXX</code></blockquote>\n\n<blockquote>⌨️ Type the range below and Send it:</blockquote>", 'HTML', ikb([[ib('◀️ BACK', 'back_services', 'danger')]]));
        return;
    }

    if ($data === 'back_services') {
        cb_answer();
        $services = get_cached_services() ?: ud($uid, 'la_services', []);
        $disabled = get_disabled_services();
        $services = array_values(array_filter($services, fn($s) => !in_array($s['sid'] ?? null, $disabled, true)));
        if (!$services) { edit_text($chat_id, $mid, '❌ Could not load services. Please try again later.'); return; }
        ud_set($uid, 'la_services', $services);
        edit_text($chat_id, $mid, "📞 <b>GET NUMBER</b>\n\n<blockquote>📱 Select a <b>Service</b> from below:</blockquote>" . legend_html(), 'HTML', build_services_keyboard($services));
        return;
    }

    // SAME RANGE (NEW NUMBER)
    if ($data === 'same_range') {
        cb_answer();
        $r_text = $LAST_RANGE[$uid] ?? null;
        if ($r_text) {
            $kept = [];
            foreach (($cb['message']['reply_markup']['inline_keyboard'] ?? []) as $row) {
                $nrow = array_values(array_filter($row, fn($b) => !in_array($b['callback_data'] ?? null, ['same_range', 'change_country'], true)));
                if ($nrow) $kept[] = $nrow;
            }
            if (!$kept) $kept = [[iu('📢 CHECK OTP GROUP', OTP_GROUP_LINK, 'primary')]];
            edit_markup($chat_id, $mid, ikb($kept));
            $ok = process_numbers($chat_id, $uid, $r_text, 1);
            if ($ok && is_old_number_delete_on()) delete_message($chat_id, $mid);
        }
        return;
    }

    // WITHDRAW
    if ($data === 'withdraw_start') {
        cb_answer();
        $bal = (float)get_user($uid)['balance'];
        $min = get_min_withdraw();
        if ($bal < $min) {
            send_message($chat_id, '<blockquote>💵 BALANCE: ' . format_balance($bal) . " BDT\n📉 MIN WITHDRAW: " . number_format($min, 0, '.', '') . ' BDT</blockquote>', null, 'HTML');
            return;
        }
        ud_set($uid, 'withdraw_mode', 'select_method');
        send_message($chat_id, '💳 SELECT YOUR PAYMENT METHOD!', withdraw_method_keyboard());
        return;
    }
    if ($data === 'withdraw_confirm') { cb_answer(); process_withdraw_confirm($chat_id, $mid, $uid); return; }
    if ($data === 'withdraw_cancel') { cb_answer(); process_withdraw_cancel($chat_id, $mid, $uid); return; }

    if (str_starts_with($data, 'admin_approve_')) {
        if (!$isAdmin) { cb_answer('⛔ Admin only.', true); return; }
        admin_approve_withdraw($chat_id, $mid, substr($data, 14));
        return;
    }
    if (str_starts_with($data, 'admin_reject_')) {
        if (!$isAdmin) { cb_answer('⛔ Admin only.', true); return; }
        admin_reject_withdraw($chat_id, $mid, substr($data, 13));
        return;
    }

    if (str_starts_with($data, 'copy_id_')) { cb_answer('✅ Copied ID: ' . substr($data, 8), true); return; }
    if (str_starts_with($data, 'copy_text_')) { cb_answer('✅ Copied: ' . substr($data, 10), true); return; }

    // referral report (activity log is disabled in V5, so only the total is listed)
    if (str_starts_with($data, 'my_ref_')) {
        cb_answer();
        $target = substr($data, 7);
        $content = "👥 REFERRAL REPORT — $target\n━━━━━━━━━━━━\nTOTAL: " . get_referral_count($target) . "\n\n";
        $mine = kv_load('referral_data')[$target]['referred'] ?? [];
        foreach (array_values($mine) as $i => $r_) {
            $t = strtotime((string)($r_['time'] ?? ''));
            if (!$t) continue;
            $content .= ($i + 1) . ". ID: {$r_['id']} | " . date('d/m/Y h:i A', $t) . "\n";
        }
        send_doc($uid, $content, "REF_$target.txt", '✅ <b>REFERRAL DATA</b>', null, 'HTML');
        return;
    }

    if (str_starts_with($data, 'full_logs_')) {
        if (!$isAdmin) { cb_answer('⛔ Admin only.', true); return; }
        cb_answer();
        $target = substr($data, 10);
        $s = get_user_stats($target);
        $bal = q('SELECT balance FROM users WHERE user_id = ?', [$target])->fetchColumn();
        $content = "📊 USER DATA REPORT — $target\n💰 BALANCE: " . number_format((float)$bal, 2, '.', '') . " BDT\n━━━━━━━━━━━━━━━━━━\n"
            . "TODAY NUMBERS: {$s['today_numbers']}\nTODAY OTPS: {$s['today_otps']}\n7D NUMBERS: {$s['last7d_numbers']}\n7D OTPS: {$s['last7d_otps']}\n"
            . "TOTAL NUMBERS: {$s['total_numbers']}\nTOTAL OTPS: {$s['total_otps']}\n━━━━━━━━━━━━━━━━━━\n\nOTP LOGS:\n";
        send_doc($uid, $content, "USER_$target.txt", "✅ <b>DATA FOR USER: <code>$target</code></b>", null, 'HTML');
        return;
    }
}

// ==================== ADMIN: SERVICE / COUNTRY PRICING ====================
const COUNTRY_PRICE_PAGE = 20;

function build_service_price_rows(array $services): array {
    $buttons = [];
    foreach (array_values($services) as $i => $svc) {
        $sid = $svc['sid'] ?? 'Service ' . ($i + 1);
        $price = get_service_price($sid);
        $label = $price !== null ? "$sid · " . fmt_g($price) . '৳' : "$sid · DEFAULT";
        $buttons[] = ib($label, "svcprice_$i", $price !== null ? 'success' : 'primary');
    }
    $rows = $buttons ? array_chunk($buttons, 2) : [];
    $rows[] = [ib('◀️ BACK', 'svcprice_back', 'danger')];
    return $rows;
}

function service_price_text(): string {
    return "💰 <b>SERVICE PRICING SETUP</b>\n\n"
        . "<blockquote>Tap a service and send its OTP price in BDT (e.g. <code>0.2</code> = 20 paisa).\n"
        . "The price shows next to every country in GET NUMBER and is paid for each OTP of that service.\n\n"
        . 'DEFAULT = the global OTP RATE (' . number_format(get_otp_rate(), 2, '.', '') . ' BDT).</blockquote>';
}

/** Every country found in the ranges of every service -> sorted [[flag, name], ...]. */
function all_countries(array $services): array {
    $seen = [];
    foreach ($services as $svc) {
        foreach (($svc['ranges'] ?? []) as $r) {
            $prefix = preg_replace('/\D/', '', trim(preg_replace('/[xX]+$/', '', (string)$r)));
            [$flag, $cname] = get_country_info($prefix);
            if (!isset($seen[$cname])) $seen[$cname] = $flag;
        }
    }
    $out = [];
    foreach ($seen as $cname => $flag) $out[] = [$flag, (string)$cname];
    usort($out, fn($a, $b) => strcmp(mb_strtolower($a[1]), mb_strtolower($b[1])));
    return $out;
}

function build_country_price_rows(array $countries, int $page): array {
    $pages = max(1, (int)ceil(count($countries) / COUNTRY_PRICE_PAGE));
    $page = max(0, min($page, $pages - 1));
    $start = $page * COUNTRY_PRICE_PAGE;
    $buttons = [];
    for ($i = $start; $i < min($start + COUNTRY_PRICE_PAGE, count($countries)); $i++) {
        [$flag, $cname] = $countries[$i];
        $price = get_country_price($cname);
        $label = $price !== null ? "$flag $cname · " . fmt_g($price) . '৳' : "$flag $cname";
        $buttons[] = ib($label, "cprice_$i", $price !== null ? 'success' : 'primary');
    }
    $rows = $buttons ? array_chunk($buttons, 2) : [];
    if ($pages > 1) {
        $nav = [];
        if ($page > 0) $nav[] = ib('⬅️ PREV', 'cprice_pg_' . ($page - 1), 'primary');
        $nav[] = ib(($page + 1) . "/$pages", 'noop_svc', 'primary');
        if ($page < $pages - 1) $nav[] = ib('NEXT ➡️', 'cprice_pg_' . ($page + 1), 'primary');
        $rows[] = $nav;
    }
    $rows[] = [ib('◀️ BACK', 'svcprice_back', 'danger')];
    return $rows;
}

function country_price_text(): string {
    return "🌍 <b>COUNTRY PRICING SETUP</b>\n\n"
        . "<blockquote>Tap a country and send its OTP price in BDT (e.g. <code>0.5</code>).\n"
        . "That price is set for this country in ALL services (Facebook, Emo, ...).\n"
        . "Other countries keep their service price. If a service price is set later, the newest one wins.</blockquote>";
}

function process_country_price_input($chat_id, $uid, string $text): void {
    $cname = ud($uid, 'country_price_name');
    ud_set($uid, 'country_price_name', null);
    if ($text === '❌ CANCEL' || !$cname) { send_message($chat_id, '❌ CANCELLED', system_config_keyboard()); return; }
    $value = parse_float(str_replace(',', '.', $text));
    if ($value === null || $value < 0 || $value > 1000) {
        send_message($chat_id, '❌ INVALID PRICE! SEND A NUMBER, e.g. 0.5 (or 0 to remove)', system_config_keyboard());
        return;
    }
    set_country_price($cname, $value > 0 ? $value : null);
    $msg = $value > 0
        ? '✅ <b>' . h($cname) . '</b> PRICE SET: <b>' . fmt_g($value) . ' BDT</b> PER OTP (all services)'
        : '✅ <b>' . h($cname) . '</b> COUNTRY PRICE REMOVED: service prices apply again';
    send_message($chat_id, $msg, system_config_keyboard(), 'HTML');
    $countries = ud($uid, 'admin_country_list', []);
    if ($countries) send_message($chat_id, country_price_text(), ikb(build_country_price_rows($countries, (int)ud($uid, 'cprice_page', 0))), 'HTML');
}

function process_svc_price_input($chat_id, $uid, string $text): void {
    $sid = ud($uid, 'svc_price_sid');
    ud_set($uid, 'svc_price_sid', null);
    if ($text === '❌ CANCEL' || !$sid) { send_message($chat_id, '❌ CANCELLED', system_config_keyboard()); return; }
    $value = parse_float(str_replace(',', '.', $text));
    if ($value === null || $value < 0 || $value > 1000) {
        send_message($chat_id, '❌ INVALID PRICE! SEND A NUMBER, e.g. 0.2 (or 0 for DEFAULT)', system_config_keyboard());
        return;
    }
    set_service_price($sid, $value > 0 ? $value : null);
    $msg = $value > 0
        ? '✅ <b>' . h($sid) . '</b> PRICE SET: <b>' . fmt_g($value) . ' BDT</b> PER OTP'
        : '✅ <b>' . h($sid) . '</b> PRICE RESET: now uses the DEFAULT OTP RATE (' . number_format(get_otp_rate(), 2, '.', '') . ' BDT)';
    send_message($chat_id, $msg, system_config_keyboard(), 'HTML');
    $services = ud($uid, 'admin_svc_list') ?: get_cached_services();
    if ($services) send_message($chat_id, service_price_text(), ikb(build_service_price_rows($services)), 'HTML');
}

// ==================== ADMIN: REFER CONTROL ====================
function build_refer_control_rows(): array {
    $on = is_ref_commission_on();
    return [
        [ib('🎁 REFER BONUS: ' . number_format(get_referral_bonus(), 2, '.', '') . ' BDT ✏️', 'refctl_bonus', 'primary')],
        [ib(($on ? '✅' : '❌') . ' OTP COMMISSION: ' . ($on ? 'ON' : 'OFF'), 'refctl_tog', $on ? 'success' : 'danger')],
        [ib('💰 COMMISSION PER OTP: ' . number_format(get_ref_commission(), 2, '.', '') . ' BDT ✏️', 'refctl_comm', 'primary')],
        [ib('📥 REFERRAL USER LIST (TXT)', 'refctl_list', 'primary')],
        [ib('🔙 CLOSE', 'close_admin_menu', 'danger')],
    ];
}

function refer_control_text(): string {
    return "🎁 <b>REFER CONTROL</b>\n\n"
        . "<blockquote>🎁 <b>REFER BONUS</b>\nA new user joins with someone's link and completes force-join → the referral is counted. After that user receives at least 1 OTP → the referrer gets " . number_format(get_referral_bonus(), 2, '.', '') . " BDT.</blockquote>\n\n"
        . "<blockquote>💸 <b>OTP COMMISSION</b> (OFF by default)\nEvery successful OTP of a referred user pays the referrer " . number_format(get_ref_commission(), 2, '.', '')
        . " BDT extra (paid by the bot, not taken from the user).</blockquote>";
}

function show_refer_control_menu($chat_id): void {
    send_message($chat_id, refer_control_text(), ikb(build_refer_control_rows()), 'HTML');
}

function process_ref_input($chat_id, $uid, string $text): void {
    $key = ud($uid, 'ref_input');
    ud_set($uid, 'ref_input', null);
    $map = ['bonus' => ['referral_bonus', 'REFER BONUS'], 'comm' => ['ref_commission', 'COMMISSION PER OTP']];
    if ($text === '❌ CANCEL' || !isset($map[$key])) { send_message($chat_id, '❌ CANCELLED', system_config_keyboard()); return; }
    $value = parse_float($text);
    if ($value === null || $value < 0) { send_message($chat_id, '❌ INVALID AMOUNT! SEND A NUMBER, e.g. 0.50', system_config_keyboard()); return; }
    [$setting, $label] = $map[$key];
    set_ref_setting($setting, $value);
    send_message($chat_id, "✅ $label UPDATED: " . number_format($value, 2, '.', '') . ' BDT', system_config_keyboard());
    show_refer_control_menu($chat_id);
}

// ==================== FORCE JOIN SYSTEM ====================
// Admin: SYSTEM CONFIGURATION -> 🔐 FORCE JOIN
//   ADD CHANNEL / GROUP -> pick CHANNEL or GROUP -> pick PUBLIC or PRIVATE -> send the link.
//   PUBLIC  : link / @username is enough (bot must be ADMIN there).
//   PRIVATE : invite link first, then the bot asks for the chat ID (or just forward any message from that chat).
// /start always shows the normal welcome + menu. Join buttons (side by side) are attached to the welcome message,
// and any feature a non-joined user tries to use shows the "ACCESS LOCKED" card. Admins are never blocked.
const FJ_UNLOCKED_TEXT = "<b>◤━━━━━━━━━━━━━━━━◥</b>\n<b>   🔓 ACCESS UNLOCKED</b>\n<b>◣━━━━━━━━━━━━━━━━◢</b>\n\n<blockquote>🎉 All set! Use the menu below to continue.</blockquote>";

function fj_cfg(): array {
    global $FJ_CFG;
    if ($FJ_CFG === null) {
        $raw = settings_json('force_join');
        $items = array_values(array_filter($raw['items'] ?? [], fn($i) => is_array($i) && isset($i['chat_id'])));
        $FJ_CFG = ['enabled' => (bool)($raw['enabled'] ?? false), 'items' => $items];
    }
    return $FJ_CFG;
}

function fj_save(array $cfg): void {
    global $FJ_CFG, $FJ_JOINED;
    settings_json_save('force_join', $cfg);
    $FJ_CFG = $cfg;
    $FJ_JOINED->clear();
}

function fj_active(): bool {
    $cfg = fj_cfg();
    return $cfg['enabled'] && $cfg['items'];
}

function fj_icon(array $item): string { return ($item['kind'] ?? '') === 'channel' ? '📢' : '👥'; }

function fj_short($title, int $n = 12): string {
    $title = trim((string)$title);
    if ($title === '') $title = 'CHAT';
    return mb_strlen($title) <= $n ? $title : mb_substr($title, 0, $n - 1) . '…';
}

function bot_id(): int {
    $id = (int)setting_get('bot_id', 0);
    if ($id === 0) {
        $r = tg_raw('getMe', [], 10);
        $id = (int)($r['result']['id'] ?? 0);
        if ($id !== 0) { setting_set('bot_id', $id); setting_set('bot_username', (string)($r['result']['username'] ?? '')); }
    }
    return $id;
}

function fj_check_one(array $item, $uid, bool $force = false): bool {
    global $FJ_JOINED, $FJ_WARNED, $FJ_PREFETCH;
    $key = $uid . '|' . $item['chat_id'];
    $now = time();
    if (!$force && ($FJ_JOINED[$key] ?? 0) > $now) return true;
    $r = $FJ_PREFETCH[$item['chat_id']] ?? null;   // answer already fetched in parallel by fj_statuses()
    unset($FJ_PREFETCH[$item['chat_id']]);
    if ($r === null) $r = tg_raw('getChatMember', ['chat_id' => $item['chat_id'], 'user_id' => (int)$uid], 10);
    if (!($r['ok'] ?? false)) {
        // The bot cannot check (not admin any more / chat deleted): never lock users out for an admin-side problem.
        if ($now - ($FJ_WARNED[$item['chat_id']] ?? 0) > 600) {
            $FJ_WARNED[$item['chat_id']] = $now;
            echo "[force-join] cannot check chat {$item['chat_id']} (is the bot admin there?): " . ($r['description'] ?? '?') . "\n";
        }
        return true;
    }
    $st = $r['result']['status'] ?? '';
    $ok = $st === 'restricted' ? (bool)($r['result']['is_member'] ?? true) : in_array($st, ['member', 'administrator', 'creator', 'owner'], true);
    if ($ok) {
        $FJ_JOINED[$key] = $now + FJ_CACHE_TTL;
    }
    return $ok;
}

/** [[item, joined_bool], ...] for every required chat. */
function fj_statuses($uid, bool $force = false): array {
    global $FJ_JOINED, $FJ_PREFETCH;
    $now = time();
    $calls = [];
    foreach (fj_cfg()['items'] as $it) {
        if ($force || ($FJ_JOINED[$uid . '|' . $it['chat_id']] ?? 0) <= $now) {
            $calls[$it['chat_id']] = ['getChatMember', ['chat_id' => $it['chat_id'], 'user_id' => (int)$uid]];
        }
    }
    $FJ_PREFETCH = count($calls) > 1 ? tg_raw_multi($calls, 10) : [];   // 2+ chats to check → all at once
    $out = [];
    foreach (fj_cfg()['items'] as $it) $out[] = [$it, fj_check_one($it, $uid, $force)];
    return $out;
}

function fj_card_text(array $statuses): string {
    $total = count($statuses);
    $done = count(array_filter($statuses, fn($s) => $s[1]));
    $bar = str_repeat('▰', $done) . str_repeat('▱', $total - $done);
    $lines = [];
    foreach ($statuses as [$it, $ok]) {
        $lines[] = fj_icon($it) . ' <b>' . h($it['title'] ?? 'CHAT') . "</b>\n      ╰ " . ($ok ? '✅ JOINED' : '⏳ NOT JOINED');
    }
    return "<b>◤━━━━━━━━━━━━━━━━◥</b>\n<b>   🔐 ACCESS LOCKED</b>\n<b>◣━━━━━━━━━━━━━━━━◢</b>\n\n"
        . "<blockquote>Join everything below to unlock the bot. 🚀</blockquote>\n\n"
        . "<b>$bar  $done/$total</b>\n\n"
        . implode("\n", $lines) . "\n\n"
        . '<i>Tap the buttons, then press ✅ VERIFY 👇</i>';
}

/** Join buttons side by side (2 per row) + one VERIFY button. */
function fj_markup(array $missing, string $verify_data = 'fj_vc'): array {
    $rows = [];
    $row = [];
    foreach ($missing as $it) {
        $url = $it['join_url'] ?? '';
        if (!$url) continue;
        $row[] = iu(fj_icon($it) . ' JOIN ' . fj_short($it['title'] ?? ''), $url, 'primary');
        if (count($row) === 2) { $rows[] = $row; $row = []; }
    }
    if ($row) $rows[] = $row;
    $rows[] = [ib('✅ VERIFY', $verify_data, 'success')];
    return ikb($rows);
}

function fj_send_card($chat_id, array $statuses): void {
    $missing = array_values(array_map(fn($s) => $s[0], array_filter($statuses, fn($s) => !$s[1])));
    send_message($chat_id, fj_card_text($statuses), fj_markup($missing, 'fj_vc'), 'HTML');
}

/** Global gate: runs before every other handler. true = the update was blocked (the ACCESS LOCKED card was sent). */
function fj_gate(array $upd): bool {
    if (!fj_active()) return false;
    $cb = $upd['callback_query'] ?? null;
    if ($cb) {
        $user = $cb['from'] ?? null;
        $chat = $cb['message']['chat'] ?? null;
        if (str_starts_with((string)($cb['data'] ?? ''), 'fj')) return false;
    } elseif (!empty($upd['message'])) {
        $user = $upd['message']['from'] ?? null;
        $chat = $upd['message']['chat'] ?? null;
        if (str_starts_with((string)($upd['message']['text'] ?? ''), '/start')) return false;   // /start shows the welcome + menu itself
    } else {
        return false;
    }
    if (!$user || !$chat || ($chat['type'] ?? '') !== 'private' || is_admin($user['id'])) return false;
    $statuses = fj_statuses($user['id']);
    if (!array_filter($statuses, fn($s) => !$s[1])) {
        try { ref_try_count($user['id'], true); } catch (Throwable $e) { echo 'Referral count error: ' . $e->getMessage() . "\n"; }
        return false;
    }
    if ($cb) tg_raw('answerCallbackQuery', ['callback_query_id' => $cb['id'], 'text' => '🔐 JOIN REQUIRED CHATS FIRST'], 10);
    fj_send_card($chat['id'], $statuses);
    return true;
}

/** Used by /start deep-links (auto number). true = the user is locked out and the card was sent. */
function fj_block_start($chat_id, $uid): bool {
    if (!fj_active() || is_admin($uid)) return false;
    $statuses = fj_statuses($uid);
    if (!array_filter($statuses, fn($s) => !$s[1])) return false;
    fj_send_card($chat_id, $statuses);
    return true;
}

/** Inline join buttons for the /start welcome message (null when there is nothing to join). */
function fj_welcome_markup($uid): ?array {
    if (!fj_active() || is_admin($uid)) return null;
    try {
        $statuses = fj_statuses($uid);
    } catch (Throwable $e) {
        return null;
    }
    $missing = array_values(array_map(fn($s) => $s[0], array_filter($statuses, fn($s) => !$s[1])));
    return $missing ? fj_markup($missing, 'fj_vw') : null;
}

// ---------- admin side ----------
function fj_parse_url(string $text): ?array {
    $t = trim($text);
    if (preg_match('~^(?:https?://)?(?:www\.)?(?:t|telegram)\.me/(?:\+|joinchat/)([A-Za-z0-9_\-]{8,})/?$~i', $t, $m)) {
        return ['private', 'https://t.me/+' . $m[1]];
    }
    if (preg_match('~^(?:https?://)?(?:www\.)?(?:t|telegram)\.me/(?:s/)?([A-Za-z][A-Za-z0-9_]{3,31})/?(?:\?.*)?$~i', $t, $m)
        && !in_array(strtolower($m[1]), ['joinchat', 'addlist', 'share'], true)) {
        return ['public', $m[1]];
    }
    if (preg_match('/^@([A-Za-z][A-Za-z0-9_]{3,31})$/', $t, $m)) return ['public', $m[1]];
    return null;
}

function fj_parse_chat_id(string $text): ?int {
    $t = trim($text);
    if (preg_match('/^-100\d{6,}$/', $t)) return (int)$t;
    if (preg_match('/^\d{7,}$/', $t)) return (int)('-100' . $t);
    if (preg_match('/^-\d{5,}$/', $t)) return (int)$t;
    return null;
}

function fj_forwarded_chat(array $msg): ?array {
    $fo = $msg['forward_origin'] ?? null;
    $c = is_array($fo) ? ($fo['chat'] ?? ($fo['sender_chat'] ?? null)) : null;
    if (!$c) $c = $msg['forward_from_chat'] ?? null;
    return is_array($c) ? $c : null;
}

function fj_bot_is_admin(array $item): bool {
    $r = tg_raw('getChatMember', ['chat_id' => $item['chat_id'], 'user_id' => bot_id()], 10);
    return ($r['ok'] ?? false) && in_array($r['result']['status'] ?? '', ['administrator', 'creator'], true);
}

/** [text, markup] of the FORCE JOIN admin screen. */
function fj_admin_view(): array {
    $cfg = fj_cfg();
    $items = $cfg['items'];
    $on = $cfg['enabled'];
    $lines = [];
    foreach ($items as $n => $it) {
        $lines[] = ($n + 1) . '. ' . fj_icon($it) . ' <b>' . h($it['title'] ?? '?') . "</b>\n      ╰ "
            . (($it['access'] ?? '') === 'public' ? '🌐 PUBLIC' : '🔐 PRIVATE') . ' · '
            . (fj_bot_is_admin($it) ? '✅ BOT ADMIN' : '⚠️ BOT NOT ADMIN');
    }
    $body = $lines ? implode("\n", $lines) : 'NOTHING ADDED YET — TAP ➕ ADD BELOW';
    $text = "🔐 <b>FORCE JOIN</b>\n\n"
        . '<blockquote>STATUS: ' . ($on ? '✅ ON' : '❌ OFF') . "\nUsers must join every chat below before they can use the bot. Admins are never blocked.</blockquote>\n\n"
        . '<b>REQUIRED CHATS (' . count($items) . '/' . FJ_MAX_ITEMS . ")</b>\n<blockquote>$body</blockquote>";
    $rows = [
        [ib(($on ? '✅' : '❌') . ' FORCE JOIN: ' . ($on ? 'ON' : 'OFF'), 'fjadm_tog', $on ? 'success' : 'danger')],
        [ib('➕ ADD CHANNEL / GROUP', 'fjadm_add', 'primary')],
    ];
    $row = [];
    foreach ($items as $it) {
        $row[] = ib('🗑 ' . fj_short($it['title'] ?? ''), 'fjadm_del_' . $it['chat_id'], 'danger');
        if (count($row) === 2) { $rows[] = $row; $row = []; }
    }
    if ($row) $rows[] = $row;
    $rows[] = [ib('🔄 REFRESH', 'fjadm_menu', 'primary'), ib('🔙 CLOSE', 'close_admin_menu', 'danger')];
    return [$text, ikb($rows)];
}

function show_fj_menu($chat_id): void {
    [$text, $markup] = fj_admin_view();
    send_message($chat_id, $text, $markup, 'HTML');
}

function fj_edit($chat_id, $mid, string $text, ?array $markup = null): void {
    edit_text($chat_id, $mid, $text, 'HTML', $markup);
}

function fj_callback(array $cb, string $uid, string $data, bool $isAdmin, $chat_id, $mid): void {
    // ---- user: VERIFY ----
    if ($data === 'fj_vc' || $data === 'fj_vw') {
        $statuses = fj_statuses($uid, true);
        $missing = array_values(array_map(fn($s) => $s[0], array_filter($statuses, fn($s) => !$s[1])));
        if (!$missing) {
            try { ref_try_count($uid, true); } catch (Throwable $e) { echo 'Referral count error: ' . $e->getMessage() . "\n"; }
            cb_answer('✅ VERIFIED — ALL FEATURES UNLOCKED', true);
            if ($data === 'fj_vc') fj_edit($chat_id, $mid, FJ_UNLOCKED_TEXT);
            else edit_markup($chat_id, $mid, null);
        } else {
            cb_answer('❌ STILL ' . count($missing) . ' TO JOIN — JOIN THEN TAP VERIFY', true);
            if ($data === 'fj_vc') fj_edit($chat_id, $mid, fj_card_text($statuses), fj_markup($missing, 'fj_vc'));
        }
        return;
    }

    // ---- admin only below ----
    if (!$isAdmin) { cb_answer(); return; }
    cb_answer();
    $cfg = fj_cfg();

    if ($data === 'fjadm_menu') {
        [$text, $markup] = fj_admin_view();
        fj_edit($chat_id, $mid, $text, $markup);
        return;
    }
    if ($data === 'fjadm_tog') {
        if (!$cfg['enabled'] && !$cfg['items']) {
            tg_raw('answerCallbackQuery', ['callback_query_id' => $cb['id'], 'text' => '⚠️ ADD AT LEAST ONE CHANNEL / GROUP FIRST', 'show_alert' => true], 10);
            return;
        }
        fj_save(['enabled' => !$cfg['enabled'], 'items' => $cfg['items']]);
        [$text, $markup] = fj_admin_view();
        fj_edit($chat_id, $mid, $text, $markup);
        return;
    }
    if (str_starts_with($data, 'fjadm_del_')) {
        $cid = substr($data, strlen('fjadm_del_'));
        $items = array_values(array_filter($cfg['items'], fn($i) => (string)$i['chat_id'] !== $cid));
        fj_save(['enabled' => $cfg['enabled'] && (bool)$items, 'items' => $items]);
        [$text, $markup] = fj_admin_view();
        fj_edit($chat_id, $mid, $text, $markup);
        return;
    }
    if ($data === 'fjadm_add') {
        if (count($cfg['items']) >= FJ_MAX_ITEMS) {
            tg_raw('answerCallbackQuery', ['callback_query_id' => $cb['id'], 'text' => '⚠️ MAX ' . FJ_MAX_ITEMS . ' CHATS', 'show_alert' => true], 10);
            return;
        }
        fj_edit($chat_id, $mid, "➕ <b>ADD TO FORCE JOIN</b>\n\n<blockquote>What do you want to add?</blockquote>", ikb([
            [ib('📢 CHANNEL', 'fjadd_t_channel', 'primary'), ib('👥 GROUP', 'fjadd_t_group', 'primary')],
            [ib('🔙 BACK', 'fjadm_menu', 'danger')],
        ]));
        return;
    }
    if (str_starts_with($data, 'fjadd_t_')) {
        $kind = substr($data, strlen('fjadd_t_'));
        if (!in_array($kind, ['channel', 'group'], true)) return;
        fj_edit($chat_id, $mid, ($kind === 'channel' ? '📢 CHANNEL' : '👥 GROUP') . "\n\n<blockquote>Is it public or private?</blockquote>", ikb([
            [ib('🌐 PUBLIC', "fjadd_a_{$kind}_public", 'success'), ib('🔐 PRIVATE', "fjadd_a_{$kind}_private", 'primary')],
            [ib('🔙 BACK', 'fjadm_add', 'danger')],
        ]));
        return;
    }
    if (str_starts_with($data, 'fjadd_a_')) {
        $parts = explode('_', $data);
        if (count($parts) !== 4 || !in_array($parts[2], ['channel', 'group'], true) || !in_array($parts[3], ['public', 'private'], true)) return;
        [$kind, $access] = [$parts[2], $parts[3]];
        ud_set($uid, 'fj_add', ['kind' => $kind, 'access' => $access, 'step' => 'url']);
        $label = ($access === 'public' ? 'PUBLIC' : 'PRIVATE') . ' ' . strtoupper($kind);
        fj_edit($chat_id, $mid, "✍️ <b>$label</b>\n\n<blockquote>Waiting for the link below…</blockquote>");
        if ($access === 'public') {
            $prompt = "🌐 <b>$label</b>\n\n<blockquote>Send the link or @username, e.g.\n<code>https://t.me/MiahSMS</code>\n<code>@MiahSMS</code></blockquote>\n\n"
                . "⚠️ Make the bot an <b>ADMIN</b> of this $kind first.";
        } else {
            $prompt = "🔐 <b>$label</b>\n\n<blockquote>Send the <b>INVITE LINK</b>, e.g.\n<code>https://t.me/+AbCdEf123456</code>\nNext I will ask for the chat ID.</blockquote>\n\n"
                . "⚠️ Make the bot an <b>ADMIN</b> of this $kind first.";
        }
        send_message($uid, $prompt, cancel_keyboard(), 'HTML');
        return;
    }
}

/** Validate the chat + bot admin rights, then save. Returns true when the flow is finished. */
function fj_finish_add($chat_id, $uid, array $chat, ?string $join_url, string $access, string $wanted_kind): bool {
    if (($chat['type'] ?? '') === 'private') {
        send_message($chat_id, '❌ THAT IS A USER / BOT, NOT A CHANNEL OR GROUP. SEND AGAIN:', cancel_keyboard());
        return false;
    }
    $kind = ($chat['type'] ?? '') === 'channel' ? 'channel' : 'group';
    $title = $chat['title'] ?? ($chat['username'] ?? (string)$chat['id']);
    $item = ['chat_id' => $chat['id']];
    if (!fj_bot_is_admin($item)) {
        send_message($chat_id, '⚠️ <b>BOT IS NOT ADMIN</b> in <b>' . h($title) . "</b>.\n\n<blockquote>Add the bot as ADMIN there, then send the link / ID again.</blockquote>",
            cancel_keyboard(), 'HTML');
        return false;
    }
    $cfg = fj_cfg();
    $items = $cfg['items'];
    foreach ($items as $i) {
        if ((string)$i['chat_id'] === (string)$chat['id']) {
            ud_set($uid, 'fj_add', null);
            send_message($chat_id, 'ℹ️ ALREADY ADDED.', system_config_keyboard());
            show_fj_menu($chat_id);
            return true;
        }
    }
    $first = !$items;
    $items[] = ['chat_id' => $chat['id'], 'kind' => $kind, 'access' => $access, 'title' => $title, 'join_url' => $join_url];
    fj_save(['enabled' => $first ? true : $cfg['enabled'], 'items' => $items]);
    ud_set($uid, 'fj_add', null);
    $note = $kind !== $wanted_kind ? "\n(detected as " . strtoupper($kind) . ')' : '';
    $extra = $first ? "\n🔐 FORCE JOIN turned ON." : '';
    send_message($chat_id, '✅ <b>ADDED:</b> ' . fj_icon(['kind' => $kind]) . ' ' . h($title) . $note . $extra, system_config_keyboard(), 'HTML');
    show_fj_menu($chat_id);
    return true;
}

function process_fj_add($chat_id, $uid, string $text, array $msg): void {
    $st = ud($uid, 'fj_add', []);
    if ($text === '❌ CANCEL') {
        ud_set($uid, 'fj_add', null);
        send_message($chat_id, '❌ CANCELLED', system_config_keyboard());
        return;
    }
    $wanted = $st['kind'] ?? 'channel';

    if (($st['step'] ?? '') === 'url') {
        $parsed = fj_parse_url($text);
        if (!$parsed) {
            send_message($chat_id, "❌ INVALID LINK. SEND LIKE:\n<code>https://t.me/MiahSMS</code>  or  <code>https://t.me/+AbCdEf123456</code>", cancel_keyboard(), 'HTML');
            return;
        }
        [$ltype, $val] = $parsed;
        if ($ltype === 'public') {
            $r = tg_raw('getChat', ['chat_id' => '@' . $val], 10);
            if (!($r['ok'] ?? false)) {
                send_message($chat_id, "❌ CANNOT FIND @$val. CHECK THE LINK AND SEND AGAIN:", cancel_keyboard());
                return;
            }
            fj_finish_add($chat_id, $uid, $r['result'], 'https://t.me/' . $val, 'public', $wanted);
            return;
        }
        // an invite link means PRIVATE: the chat ID is needed (asked automatically)
        ud_set($uid, 'fj_add', ['kind' => $wanted, 'access' => 'private', 'step' => 'id', 'join_url' => $val]);
        send_message($chat_id, "🔐 <b>PRIVATE — CHAT ID NEEDED</b>\n\n<blockquote>Send the chat ID (looks like <code>-1001234567890</code>)\n"
            . "💡 Easy way: <b>forward any message</b> from that chat here.</blockquote>\n\n⚠️ The bot must already be <b>ADMIN</b> there.",
            cancel_keyboard(), 'HTML');
        return;
    }

    if (($st['step'] ?? '') === 'id') {
        $fchat = fj_forwarded_chat($msg);
        $cid = $fchat ? ($fchat['id'] ?? null) : fj_parse_chat_id($text);
        if ($cid === null) {
            send_message($chat_id, '❌ INVALID ID. SEND LIKE <code>-1001234567890</code> OR FORWARD A MESSAGE FROM THE CHAT:', cancel_keyboard(), 'HTML');
            return;
        }
        $r = tg_raw('getChat', ['chat_id' => $cid], 10);
        if (!($r['ok'] ?? false)) {
            send_message($chat_id, "❌ THE BOT CANNOT SEE THAT CHAT.\n\n<blockquote>Add the bot as ADMIN there, then send the ID again.</blockquote>", cancel_keyboard(), 'HTML');
            return;
        }
        fj_finish_add($chat_id, $uid, $r['result'], $st['join_url'] ?? null, 'private', $wanted);
        return;
    }
    ud_set($uid, 'fj_add', null);
}

// ==================== DUPLICATE TAP PROTECTION ====================
// A double tap on a button queues two identical updates. The second one is ignored when the same user
// taps the same button on the same message within DUP_CLICK_WINDOW seconds after the first one finished.
function is_duplicate_tap(string $key, float $window = DUP_CLICK_WINDOW): bool {
    $t = rt_get('tp:' . $key);
    return $t !== null && (microtime(true) - (float)$t) < $window;
}
function mark_tap(string $key): void { rt_set('tp:' . $key, microtime(true)); }
/** Atomic "check + mark": true = this tap is the first one (go ahead), false = duplicate (ignore). */
function tap_claim(string $key, float $window): bool {
    $pdo = db();
    try {
        $pdo->exec('BEGIN IMMEDIATE');
        $t = rt_get('tp:' . $key);
        $now = microtime(true);
        if ($t !== null && ($now - (float)$t) < $window) { $pdo->exec('COMMIT'); return false; }
        rt_set('tp:' . $key, $now);
        $pdo->exec('COMMIT');
        return true;
    } catch (Throwable $e) {
        try { $pdo->exec('ROLLBACK'); } catch (Throwable $x) {}
        return true;
    }
}

/** Key for a main-menu button tap (GET NUMBER, BALANCE, TRAFFIC ...), null for every other text. */
function menu_tap_key(array $m): ?string {
    global $TEXTS;
    $text = trim((string)($m['text'] ?? ''));
    if ($text === '' || empty($m['from']['id'])) return null;
    foreach ($TEXTS as $pack) {
        foreach ($pack as $k => $v) {
            if (str_starts_with((string)$k, 'btn_') && $v === $text) return 'm|' . $m['from']['id'] . '|' . $text;
        }
    }
    return null;
}

// ==================== PREMIUM EMOJI: ADMIN TOOLS ====================
function pe_with_bypass(callable $fn) {
    global $PE_BYPASS;
    $PE_BYPASS = true;
    try { return $fn(); } finally { $PE_BYPASS = false; }
}

function pe_verify_ids_run(): void {
    global $PE_BAD, $PE_VERIFY, $PE_VS16;
    $pairs = [];
    foreach ($GLOBALS['PE_EXTRA_IDS'] as $key => $cid) {
        $pairs[] = [(string)$key, (string)$cid, $GLOBALS['PE_EXTRA_BASE'][$key] ?? (string)$key];
    }
    $ids = array_values(array_unique(array_map(fn($p) => $p[1], $pairs)));
    sort($ids);
    $found = [];
    foreach (array_chunk($ids, 200) as $chunk) {
        $r = tg_raw('getCustomEmojiStickers', ['custom_emoji_ids' => $chunk], 20);
        if (!($r['ok'] ?? false)) throw new RuntimeException($r['description'] ?? 'getCustomEmojiStickers failed');
        foreach ($r['result'] as $st) {
            if (!empty($st['custom_emoji_id'])) $found[$st['custom_emoji_id']] = str_replace($PE_VS16, '', $st['emoji'] ?? '');
        }
    }
    $bad = [];
    $report = [];
    foreach ($pairs as [$key, $cid, $want]) {
        $got = $found[$cid] ?? null;
        $base = str_replace($PE_VS16, '', $key);
        if ($got === null) { $bad[$base . '|' . $cid] = true; $report[] = [$key, 'id not found']; }
        elseif (!str_contains($got, str_replace($PE_VS16, '', $want))) { $bad[$base . '|' . $cid] = true; $report[] = [$key, 'is ' . $got]; }
    }
    $PE_BAD = $bad;
    $PE_VERIFY['bad'] = $report;
    $PE_VERIFY['total'] = count($pairs);
}

function pe_verify_once(): void {
    global $PE_VERIFY, $PE_BAD;
    if ($PE_VERIFY['done'] || !PE_VERIFY_IDS) return;
    $PE_VERIFY['tries']++;
    try {
        pe_verify_ids_run();
        $PE_VERIFY['done'] = true;
    } catch (Throwable $e) {
        echo "[premium-emoji] icon check failed: {$e->getMessage()}\n";
        if ($PE_VERIFY['tries'] >= 3) $PE_VERIFY['done'] = true;
    }
    kv_save('pe_verify_state', ['bad_map' => $PE_BAD, 'verify' => $PE_VERIFY]);   // remembered between webhook requests
}

function pe_track_user(array $update): void {
    global $PE_PREMIUM;
    try { pe_verify_once(); } catch (Throwable $e) { echo "[premium-emoji] icon check skipped: {$e->getMessage()}\n"; }
    $u = $update['message']['from'] ?? ($update['edited_message']['from'] ?? ($update['callback_query']['from'] ?? null));
    if ($u && empty($u['is_bot'])) {
        $v = (bool)($u['is_premium'] ?? false);
        if (($PE_PREMIUM[(string)$u['id']] ?? null) !== $v) {
            $PE_PREMIUM[(string)$u['id']] = $v;
            kv_save('premium_users', $PE_PREMIUM);
        }
    }
}

function pe_check($chat_id, array $u): void {
    global $PE_CUSTOM, $PE_PACK, $PE_VERIFY, $PE_LAST_ERROR, $PE_OFF_UNTIL;
    $PE_OFF_UNTIL = 0.0;
    setting_set('pe_off_until', 0);
    $info = [
        'PREMIUM EMOJI CHECK',
        'Engine on: ' . (PE_ENABLED ? 'True' : 'False'),
        'Premium mode: always ON',
        'Telegram says YOU have Premium: ' . (!empty($u['is_premium']) ? 'True' : 'False'),
        'Emojis taught: ' . count($PE_CUSTOM) . ' custom, ' . count($PE_PACK) . ' from packs (auto packs loaded: False)',
        'Icon check: ' . ($PE_VERIFY['done'] ? count($PE_VERIFY['bad']) . ' dropped' : 'not run yet'),
        'Last Telegram error: ' . ($PE_LAST_ERROR ?: 'none'),
    ];
    tg('sendMessage', ['chat_id' => $chat_id, 'text' => implode("\n", $info)]);
    $test_id = $GLOBALS['PE_IDS']['done'] ?? '6298670698948724690';
    $r = tg('sendMessage', ['chat_id' => $chat_id, 'parse_mode' => 'HTML',
        'text' => '<tg-emoji emoji-id="' . $test_id . '">✅</tg-emoji> TEXT TEST: you should see a premium emoji on the left']);
    if (!($r['ok'] ?? false)) tg('sendMessage', ['chat_id' => $chat_id, 'text' => 'TEXT TEST FAILED. Telegram said: ' . ($r['description'] ?? '?')]);
    $r = tg('sendMessage', ['chat_id' => $chat_id, 'text' => 'BUTTON TEST below:', 'reply_markup' => ikb([[
        ['text' => 'BUTTON TEST', 'url' => 'https://t.me', 'icon_custom_emoji_id' => $GLOBALS['PE_IDS']['chain_icon'] ?? $test_id]]])]);
    if (!($r['ok'] ?? false)) tg('sendMessage', ['chat_id' => $chat_id, 'text' => 'BUTTON TEST FAILED. Telegram said: ' . ($r['description'] ?? '?')]);
}

function pe_missing($chat_id): void {
    global $PE_MISSING;
    pe_scan_source();   // looks at every emoji used in this file
    $items = [];
    arsort($PE_MISSING);
    foreach ($PE_MISSING as $k => $c) if (pe_lookup((string)$k) === null) $items[] = (string)$k;
    pe_with_bypass(function () use ($chat_id, $items) {
        if (!$items) { tg('sendMessage', ['chat_id' => $chat_id, 'text' => 'All emojis used by the bot have a premium version.']); return; }
        $lines = ['Emojis WITHOUT a premium version (removed while premium mode is ON): ' . count($items), '',
            mb_substr(implode(' ', $items), 0, 3000), '',
            'Fix: send  /setpe  followed by the premium version of these emojis (needs a Premium account),',
            'or import a whole pack with  /addpack PackName  (from t.me/addemoji/PackName).'];
        tg('sendMessage', ['chat_id' => $chat_id, 'text' => implode("\n", $lines)]);
    });
}

function pe_verify($chat_id): void {
    global $PE_VERIFY;
    $PE_VERIFY['done'] = false;
    $PE_VERIFY['tries'] = 0;
    pe_verify_once();
    pe_with_bypass(function () use ($chat_id, $PE_VERIFY) {
        $bad = $GLOBALS['PE_VERIFY']['bad'];
        $tot = $GLOBALS['PE_VERIFY']['total'];
        $lines = ['ICON CHECK: ' . ($tot - count($bad)) . " of $tot icons match their emoji"];
        if ($bad) {
            $lines[] = 'Not used (icon does not match): ' . implode(' ', array_map(fn($b) => $b[0], $bad));
            $lines[] = '';
            $lines[] = mb_substr(implode(', ', array_map(fn($b) => $b[0] . ' ' . $b[1], $bad)), 0, 3000);
        }
        tg('sendMessage', ['chat_id' => $chat_id, 'text' => implode("\n", $lines)]);
    });
}

function utf16_slice(string $text, int $offset, int $length): string {
    $u = mb_convert_encoding($text, 'UTF-16LE', 'UTF-8');
    return mb_convert_encoding(substr($u, $offset * 2, $length * 2), 'UTF-8', 'UTF-16LE');
}

function pe_setpe($chat_id, array $msg): void {
    global $PE_CUSTOM, $PE_VS16;
    $text = $msg['text'] ?? '';
    $done = [];
    foreach (($msg['entities'] ?? []) as $ent) {
        if (($ent['type'] ?? '') === 'custom_emoji' && !empty($ent['custom_emoji_id'])) {
            $base = utf16_slice($text, $ent['offset'], $ent['length']);
            $PE_CUSTOM[str_replace($PE_VS16, '', $base)] = $ent['custom_emoji_id'];
            $done[] = $base;
        }
    }
    if (!$done) {
        tg('sendMessage', ['chat_id' => $chat_id, 'text' => 'Send /setpe together with the premium emojis, e.g.  /setpe  <premium rocket> <premium key> …']);
        return;
    }
    kv_save('premium_custom_map', $PE_CUSTOM);
    pe_with_bypass(fn() => tg('sendMessage', ['chat_id' => $chat_id, 'text' => 'Saved ' . count($done) . ' premium emoji: ' . implode(' ', $done)]));
}

function pe_addpack($chat_id, array $args): void {
    global $PE_PACK, $PE_VS16;
    if (!$args) { tg('sendMessage', ['chat_id' => $chat_id, 'text' => 'Usage: /addpack PackName   (the last part of t.me/addemoji/PackName)']); return; }
    $parts = explode('/', rtrim(trim($args[0]), '/'));
    $name = end($parts);
    $r = tg_raw('getStickerSet', ['name' => $name], 20);
    if (!($r['ok'] ?? false)) { tg('sendMessage', ['chat_id' => $chat_id, 'text' => 'Could not load that pack: ' . ($r['description'] ?? '?')]); return; }
    $added = 0;
    $stickers = $r['result']['stickers'] ?? [];
    foreach ($stickers as $st) {
        if (!empty($st['custom_emoji_id']) && !empty($st['emoji'])) {
            $base = str_replace($PE_VS16, '', $st['emoji']);
            if (!isset($PE_PACK[$base])) { $PE_PACK[$base] = $st['custom_emoji_id']; $added++; }
        }
    }
    kv_save('premium_pack_map', $PE_PACK);
    tg('sendMessage', ['chat_id' => $chat_id, 'text' => "Pack $name: $added new emojis added out of " . count($stickers) . ' (total from packs: ' . count($PE_PACK) . ').']);
}

function pe_scan_source(): void {
    $lines = @file(__FILE__, FILE_IGNORE_NEW_LINES);
    if ($lines === false) return;
    $src = implode("\n", $lines);
    [$chars, $cps] = pe_split($src);
    for ($i = 0, $n = count($cps); $i < $n;) {
        $k = pe_emoji_len($cps, $i);
        if ($k) {
            $tok = implode('', array_slice($chars, $i, $k));
            if (pe_lookup($tok) === null) pe_note_missing($tok);
            $i += $k;
        } else {
            $i++;
        }
    }
}

// ==================== UPDATE DISPATCH ====================
/** The bot is for private chats only. Messages of channel Direct Messages, groups and supergroups
 *  (the bot receives them when it is an admin there) are ignored silently. */
function is_non_private_update(array $upd): bool {
    foreach (['message', 'edited_message'] as $k) {
        if (isset($upd[$k]['chat']['type'])) return $upd[$k]['chat']['type'] !== 'private';
    }
    if (isset($upd['callback_query'])) {
        $t = $upd['callback_query']['message']['chat']['type'] ?? null;
        return $t !== null && $t !== 'private';
    }
    return false;
}

function process_update(array $upd): void {
    if (is_non_private_update($upd)) return;   // ignore channel DMs / groups
    pe_track_user($upd);
    if (fj_gate($upd)) return;   // FORCE JOIN: not joined → ACCESS LOCKED card, nothing else runs
    if (isset($upd['callback_query'])) { process_callback($upd['callback_query']); return; }
    $m = $upd['message'] ?? null;
    if ($m) {
        $tapkey = menu_tap_key($m);   // double tap on a main-menu button → answered only once
        if ($tapkey !== null && !tap_claim($tapkey, 2.0)) return;
        process_message($m);
        if ($tapkey !== null) mark_tap($tapkey);
    }
}

// ==================== MIGRATION FROM THE OLD PYTHON DATABASE ====================
function migrate_python_db(string $path): void {
    if (!is_file($path)) { echo "File not found: $path\n"; exit(1); }
    $old = new PDO('sqlite:' . $path);
    $old->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $sec = function (string $name) use ($old) {
        $v = $old->query('SELECT data FROM sections WHERE section = ' . $old->quote($name))->fetchColumn();
        $d = $v ? json_decode($v, true) : null;
        return is_array($d) ? $d : [];
    };
    $ts = fn($iso) => ($t = strtotime((string)$iso)) ? $t : time();
    db()->beginTransaction();
    $c = ['users' => 0, 'paid' => 0, 'stats' => 0, 'ranges' => 0, 'withdraw' => 0, 'banned' => 0];

    $refs = $sec('referral_data');
    foreach ($sec('users') as $uid => $u) {
        $rc = (int)($refs[$uid]['referral_count'] ?? ($u['referral_count'] ?? 0));
        q('INSERT OR REPLACE INTO users (user_id, balance, total_numbers, referral_count, lang) VALUES (?, ?, ?, ?, ?)',
          [(string)$uid, (float)($u['balance'] ?? 0), (int)($u['total_numbers'] ?? 0), $rc, $u['lang'] ?? 'en']);
        $c['users']++;
    }
    foreach ($sec('paid_sms') as $key => $p) {
        q('INSERT OR IGNORE INTO paid_sms (sms_key, user_id, otp) VALUES (?, ?, ?)', [(string)$key, (string)($p['uid'] ?? ''), $p['otp'] ?? null]);
        $c['paid']++;
    }
    foreach ($sec('user_stats') as $uid => $s) {
        foreach (($s['numbers_taken'] ?? []) as $iso) { q("INSERT INTO user_stats (user_id, type, ts) VALUES (?, 'number', ?)", [(string)$uid, $ts($iso)]); $c['stats']++; }
        foreach (($s['otps_received'] ?? []) as $iso) { q("INSERT INTO user_stats (user_id, type, ts) VALUES (?, 'otp', ?)", [(string)$uid, $ts($iso)]); $c['stats']++; }
    }
    foreach ($sec('banned_users') as $uid) { q('INSERT OR IGNORE INTO banned_users (user_id) VALUES (?)', [(string)$uid]); $c['banned']++; }
    foreach ($sec('withdraw_requests') as $pid => $w) {
        q('INSERT OR REPLACE INTO withdraw_requests (payment_id, user_id, method, amount, number, status, timestamp) VALUES (?, ?, ?, ?, ?, ?, ?)',
          [(string)$pid, (string)($w['user_id'] ?? ''), $w['method'] ?? '', (float)($w['amount'] ?? 0), (string)($w['number'] ?? ''), $w['status'] ?? 'pending', $w['timestamp'] ?? date('c')]);
        $c['withdraw']++;
    }
    foreach ($sec('datarange') as $num => $r) {
        q('INSERT OR REPLACE INTO range_db (number, user_id, range_text, country) VALUES (?, ?, ?, ?)',
          [(string)$num, (string)($r['user_id'] ?? ''), $r['range'] ?? '', $r['country'] ?? '']);
        $c['ranges']++;
    }
    $ss = $sec('site_settings');
    if (isset($ss['otp_rate'])) set_otp_rate((float)$ss['otp_rate']);
    if (isset($ss['service_design'])) set_service_design((int)$ss['service_design']);
    foreach (['service_prices', 'service_price_ts', 'country_prices', 'country_price_ts', 'force_join'] as $jk) {
        if (isset($ss[$jk]) && is_array($ss[$jk])) settings_json_save($jk, $ss[$jk]);
    }
    foreach (['referral_bonus', 'ref_commission'] as $nk) {
        if (isset($ss[$nk])) setting_set($nk, (float)$ss[$nk]);
    }
    foreach (($ss['min_withdraw'] ?? []) as $k => $v) set_min_withdraw((string)$k, (float)$v);
    try {
        foreach ($old->query('SELECT name, state FROM switches') as $row) set_switch($row['name'], $row['state'] === 'ON');
    } catch (Throwable $e) {}
    foreach (['premium_users', 'premium_text_map', 'premium_custom_map', 'premium_pack_map'] as $name) {
        $d = $sec($name);
        if ($d) kv_save($name, $d);
    }
    db()->commit();
    echo "Migration finished: " . json_encode($c) . "\n";
}

// ==================== MAIN: WEBHOOK / CRON / SETUP ====================
function key_ok(): bool {
    return hash_equals((string)SETUP_KEY, (string)($_GET['key'] ?? ''));
}

function webhook_secret(): string { return substr(hash('sha256', BOT_TOKEN . '|miahsms-webhook'), 0, 40); }

function public_script_url(): string {
    if (WEBHOOK_URL !== '') return WEBHOOK_URL;
    return 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . ($_SERVER['SCRIPT_NAME'] ?? '/MiahSMS_V5.php');
}

/** Answer Telegram right away (HTTP 200) and keep working in the background. */
function finish_http(): void {
    ignore_user_abort(true);
    while (ob_get_level() > 0) @ob_end_clean();
    if (!headers_sent()) {
        header('Content-Type: text/plain; charset=utf-8');
        header('Connection: close');
        header('Content-Length: 2');
    }
    echo 'OK';
    if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
    elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
    else { @ob_flush(); @flush(); }
    ob_start('bot_out_cb', 1);   // anything printed from now on is swallowed
}

/** Watches the panel for OTPs and delivers them. Only one watcher runs at a time (file lock). */
function monitor_run(int $seconds, bool $cron = false): void {
    $lock = @fopen(__DIR__ . '/.monitor.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) return;   // another watcher is already running
    $end = microtime(true) + $seconds;
    $next_live = 0;
    while (true) {
        $wait = CHECK_INTERVAL;
        try {
            if ($cron && time() >= $next_live) { do_liveaccess_fetch(); $next_live = time() + LIVEACCESS_REFRESH_INTERVAL; }
            $wait = monitor_tick();
        } catch (Throwable $e) {
            echo 'Monitor error: ' . $e->getMessage() . "\n";
            bot_error_log('Monitor error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        }
        if (!$cron && $wait >= IDLE_CHECK_INTERVAL) break;       // short run: nothing left to watch
        if ($cron) $wait = min($wait, CHECK_INTERVAL);
        if (microtime(true) + $wait >= $end) break;
        sleep($wait);
    }
    flock($lock, LOCK_UN);
    fclose($lock);
}

function handle_webhook(): void {
    global $MONITOR_WAKE;
    $upd = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($upd) || !isset($upd['update_id'])) { http_response_code(400); return; }
    if (setting_get('webhook_secret_on') === '1') {
        $hdr = (string)($_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '');
        if (!hash_equals(webhook_secret(), $hdr)) { http_response_code(403); return; }
    }
    finish_http();   // Telegram gets its answer immediately, the real work continues below
    // every update is handled at most once (Telegram may re-send it)
    $claim = q('INSERT OR IGNORE INTO seen_updates (update_id) VALUES (?)', [$upd['update_id']]);
    if ($claim->rowCount() < 1) return;
    q('DELETE FROM seen_updates WHERE update_id < ?', [$upd['update_id'] - 500]);
    try {
        process_update($upd);
    } catch (Throwable $e) {
        echo 'Update error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . "\n";
        bot_error_log('Update error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    }
    if ($MONITOR_WAKE) {   // a number was just taken → watch for its OTP right away
        $MONITOR_WAKE = false;
        monitor_run(MONITOR_BURST, false);
    }
}

function handle_cron(): void {
    global $IS_CLI;
    if (!$IS_CLI) finish_http();
    $now = time();
    q("DELETE FROM rt WHERE (k LIKE 'tp:%' AND ts < ?) OR (k LIKE 'fj:%' AND ts < ?) OR (k LIKE 'fw:%' AND ts < ?)",
      [$now - 300, $now - 600, $now - 86400]);
    monitor_run(CRON_RUN_SECONDS, true);
}

function handle_setup(): void {
    global $IS_CLI, $ARGV;
    if (!$IS_CLI) header('Content-Type: text/plain; charset=utf-8');
    $url = $IS_CLI ? (string)($ARGV[2] ?? WEBHOOK_URL) : public_script_url();
    if ($url === '') { echo "Usage (SSH): php MiahSMS_V5.php setup https://your-domain.com/MiahSMS_V5.php\n"; return; }
    setting_set('webhook_secret_on', '1');
    $payload = [
        'url' => $url,
        'secret_token' => webhook_secret(),
        'allowed_updates' => ['message', 'edited_message', 'callback_query'],
        'max_connections' => 20,
    ];
    if (empty($_GET['keep'])) $payload['drop_pending_updates'] = true;   // old queued updates are thrown away (add &keep=1 to keep them)
    $r = tg_raw('setWebhook', $payload, 20);
    echo ($r['ok'] ?? false) ? "✅ WEBHOOK CONNECTED\n" : "❌ setWebhook FAILED\n";
    echo "URL: $url\nTelegram says: " . ($r['description'] ?? json_encode($r)) . "\n\n";
    $me = tg_raw('getMe', [], 10);
    if (!empty($me['result']['username'])) {
        setting_set('bot_username', $me['result']['username']);
        setting_set('bot_id', (int)$me['result']['id']);
        echo 'Bot: @' . $me['result']['username'] . "\n";
    } else {
        echo "⚠️ getMe failed: " . ($me['description'] ?? '?') . " (check BOT_TOKEN and that the server can reach api.telegram.org)\n";
    }
    do_liveaccess_fetch();
    echo 'Services loaded from panel: ' . count(settings_json('liveaccess_cache')) . "\n\n";
    echo "NEXT STEP — add a cron job (hosting panel → Cron Jobs → every minute). It delivers the OTPs:\n";
    echo '  * * * * * php ' . __FILE__ . " cron >/dev/null 2>&1\n";
    echo "  or call this URL every minute:\n  " . $url . '?do=cron&key=' . SETUP_KEY . "\n\n";
    echo 'Status page: ' . $url . '?do=info&key=' . SETUP_KEY . "\n";
}

function handle_info(): void {
    header('Content-Type: text/plain; charset=utf-8');
    $w = tg_raw('getWebhookInfo', [], 15)['result'] ?? [];
    echo "MIAHSMS V5 — STATUS\n===================\n";
    echo 'PHP: ' . PHP_VERSION . ' | pdo_sqlite: ' . (extension_loaded('pdo_sqlite') ? 'yes' : 'NO')
        . ' | curl: ' . (extension_loaded('curl') ? 'yes' : 'NO') . ' | mbstring: ' . (extension_loaded('mbstring') ? 'yes' : 'NO') . "\n";
    echo 'Webhook URL: ' . ($w['url'] ?? '(not set)') . "\n";
    echo 'Pending updates: ' . ($w['pending_update_count'] ?? '?') . "\n";
    if (!empty($w['last_error_message'])) echo 'Last Telegram error: ' . $w['last_error_message'] . ' (' . date('Y-m-d H:i:s', (int)($w['last_error_date'] ?? 0)) . ")\n";
    echo 'Secret token check: ' . (setting_get('webhook_secret_on') === '1' ? 'ON' : 'OFF (run ?do=setup to turn it on)') . "\n";
    echo 'Numbers waiting for OTP: ' . (int)q('SELECT COUNT(*) FROM active_numbers')->fetchColumn() . "\n";
    $lock = @fopen(__DIR__ . '/.monitor.lock', 'c');
    $free = $lock && flock($lock, LOCK_EX | LOCK_NB);
    if ($free) flock($lock, LOCK_UN);
    echo 'OTP monitor running right now: ' . ($free ? 'no' : 'yes') . "\n";
    echo 'Services cached: ' . count(settings_json('liveaccess_cache')) . ' (updated ' . (time() - (int)setting_get('liveaccess_ts', 0)) . "s ago)\n";
    $ef = __DIR__ . '/bot_error.log';
    if (is_file($ef)) echo "\nLAST ERRORS (bot_error.log):\n" . implode('', array_slice(file($ef), -15));
}

function handle_delete_webhook(): void {
    header('Content-Type: text/plain; charset=utf-8');
    setting_set('webhook_secret_on', '0');
    $r = tg_raw('deleteWebhook', ['drop_pending_updates' => false], 15);
    echo ($r['ok'] ?? false) ? "Webhook removed.\n" : 'Failed: ' . ($r['description'] ?? '?') . "\n";
}

/** Old long-polling mode (SSH only): php MiahSMS_V5.php poll */
function run_polling(): void {
    global $MONITOR_WAKE;
    $instance_lock = @fopen(__DIR__ . DIRECTORY_SEPARATOR . '.poll.lock', 'c');
    if ($instance_lock && !flock($instance_lock, LOCK_EX | LOCK_NB)) exit(0);
    tg_raw('deleteWebhook', [], 15);
    do_liveaccess_fetch();
    $next_live = time() + LIVEACCESS_REFRESH_INTERVAL;
    $next_monitor = 0;
    $offset = 0;
    while (true) {
        try {
            $res = tg_raw('getUpdates', ['offset' => $offset, 'timeout' => 2,
                'allowed_updates' => ['message', 'edited_message', 'callback_query']], 20);
            if (!($res['ok'] ?? false)) {
                echo 'getUpdates error: ' . ($res['description'] ?? '?') . "\n";
                sleep(2);
            } else {
                foreach ($res['result'] as $upd) {
                    $offset = $upd['update_id'] + 1;
                    $claim = q('INSERT OR IGNORE INTO seen_updates (update_id) VALUES (?)', [$upd['update_id']]);
                    if ($claim->rowCount() < 1) continue;
                    q('DELETE FROM seen_updates WHERE update_id < ?', [$upd['update_id'] - 500]);
                    try { process_update($upd); }
                    catch (Throwable $e) { echo 'Update error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . "\n"; }
                }
            }
            if (time() >= $next_live) { do_liveaccess_fetch(); $next_live = time() + LIVEACCESS_REFRESH_INTERVAL; }
            if (time() >= $next_monitor || $MONITOR_WAKE) {
                $MONITOR_WAKE = false;
                $next_monitor = time() + monitor_tick();
            }
        } catch (Throwable $e) {
            echo 'Loop error: ' . $e->getMessage() . "\n";
            sleep(1);
        }
    }
}

// ---------------------------------------------------------------- ENTRY POINT
if ($ROUTE === 'migrate') {
    migrate_python_db($ARGV[2] ?? 'miahsms_database.db');
    exit(0);
}
if (!$IS_CLI && in_array($ROUTE, ['setup', 'info', 'cron', 'delete'], true) && !key_ok()) {
    http_response_code(403);
    echo 'Forbidden: wrong or missing key';
    exit;
}
if (!$IS_CLI && $ROUTE === 'home') {
    header('Content-Type: text/plain; charset=utf-8');
    echo "MiahSMS V5 webhook endpoint is online ✅\n";
    exit;
}

try {
    db();
    pe_init();
    switch ($ROUTE) {
        case 'webhook': handle_webhook(); break;
        case 'cron':    handle_cron(); break;
        case 'setup':   handle_setup(); break;
        case 'info':    handle_info(); break;
        case 'delete':  handle_delete_webhook(); break;
        case 'poll':    run_polling(); break;
        default:        echo "Unknown command '$ROUTE'. Use: cron | setup | info | delete | poll | migrate\n";
    }
} catch (Throwable $e) {
    bot_error_log('Fatal: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!$IS_CLI && $ROUTE !== 'webhook' && $ROUTE !== 'cron') echo 'Error: ' . $e->getMessage();
}
