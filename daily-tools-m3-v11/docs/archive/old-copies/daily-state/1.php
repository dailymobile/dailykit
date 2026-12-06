<?php
/*
|--------------------------------------------------------------------------
| DAILY State - Ultimate Stabilized Hub (2026)
|--------------------------------------------------------------------------
*/

ini_set('display_errors', 0);
error_reporting(0);

header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; img-src 'self' data: https:;");

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'use_strict_mode' => true,
        'cookie_samesite' => 'Strict'
    ]);
}

date_default_timezone_set('Asia/Tehran');

// =========================================================================
// تنظیمات چند سرور XUI
// =========================================================================

$XUI_SERVERS = [
    [
        'host' => 'http://video.daymobile.ir',
        'port' => '8080',
        'path' => '/jF3QCfZDT1ji1cBcPm',
        'user' => 'cLLTj33cnv',
        'pass' => 'gTOlmiiGCF'
    ],

    [
        'host' => 'https://ge.onlineg4me.xyz',
        'port' => '8853',
        'path' => '/L1jDjB37PvndfSwKPq',
        'user' => 'DelshaDCM',
        'pass' => 'rj6UcWuBEH@@'
    ]
];

// رمز عبور ورود به پنل مدیریت اعلان‌ها
define('ADMIN_PASSWORD', 'DAILY_ADMIN_PASS_2026'); 
// =========================================================================

define('SECRET_SALT', 'DailyNetworkStateStrictSystemSalt_v6!'); 

// فایل پنهان و امن ذخیره‌سازی اعلان‌ها در پوشه جاری
$noticeFile = __DIR__ . '/.dns_global_notice_vault.dat';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$admin_error = '';
$admin_success = '';
$is_admin_logged = isset($_SESSION['admin_logged']) && $_SESSION['admin_logged'] === true;

$show_admin_icon = isset($_GET['admin']) || $is_admin_logged;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_action'])) {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $admin_error = "خطای امنیتی. توکن نامعتبر است.";
    } else {
        if ($_POST['admin_action'] === 'login') {
            $pass = $_POST['admin_pass'] ?? '';
            if ($pass === ADMIN_PASSWORD) {
                $_SESSION['admin_logged'] = true;
                $is_admin_logged = true;
                $show_admin_icon = true; 
                $admin_success = "خوش آمدید! وارد پنل مدیریت شدید.";
            } else {
                $admin_error = "رمز عبور وارد شده اشتباه است.";
            }
        } elseif ($_POST['admin_action'] === 'save_notice' && $is_admin_logged) {
            $notice_text = trim($_POST['notice_text'] ?? '');
            @file_put_contents($noticeFile, $notice_text);
            $admin_success = "اعلان با موفقیت به‌روزرسانی شد.";
        } elseif ($_POST['admin_action'] === 'delete_notice' && $is_admin_logged) {
            @file_put_contents($noticeFile, '');
            $admin_success = "اعلان فعلی حذف شد.";
        } elseif ($_POST['admin_action'] === 'logout') {
            unset($_SESSION['admin_logged']);
            $is_admin_logged = false;
            $show_admin_icon = isset($_GET['admin']); 
            $admin_success = "با موفقیت خارج شدید.";
        }
    }
}

$current_notice = '';
if (file_exists($noticeFile)) {
    $current_notice = trim(@file_get_contents($noticeFile));
}

function formatBytes($bytes, $precision = 2) {
    $bytes = floatval($bytes);
    if ($bytes <= 0) return '0 B';
    $base = log($bytes, 1024);
    $suffixes = array('B', 'KB', 'MB', 'GB', 'TB');
    return round(pow(1024, $base - floor($base)), $precision) . ' ' . $suffixes[floor($base)];
}

function formatExpiry($timestamp) {
    $timestamp = intval($timestamp);
    if ($timestamp <= 0) return 'نامحدود';
    $remaining_seconds = $timestamp - time();
    if ($remaining_seconds <= 0) return 'منقضی شده';
    $days = floor($remaining_seconds / 86400);
    $hours = floor(($remaining_seconds % 86400) / 3600);
    if ($days > 0) return intval($days) . ' روز و ' . intval($hours) . ' ساعت';
    return intval($hours) . ' ساعت';
}

function callXuiApi($server, $endpoint, $postData = null, $cookieFile = null) {

    $baseUrl = rtrim($server['host'], '/') . ':' . intval($server['port']) . '/' . trim($server['path'], '/');
    $url = rtrim($baseUrl, '/') . '/' . ltrim($endpoint, '/');

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return null;
    }

    $ch = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json'
        ]
    ]);

    if ($cookieFile) {
        curl_setopt($ch, CURLOPT_COOKIEJAR, $cookieFile);
        curl_setopt($ch, CURLOPT_COOKIEFILE, $cookieFile);
    }

    if ($postData !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    }

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        curl_close($ch);
        return null;
    }

    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    curl_close($ch);

    if ($httpCode < 200 || $httpCode >= 300) {
        return null;
    }

    return json_decode($response, true);
}


$result_data = null;
$error_msg = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'check_traffic') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $error_msg = "درخواست نامعتبر است.";
    } else {
        if (!isset($_SESSION['request_poses'])) { $_SESSION['request_poses'] = []; }
        $_SESSION['request_poses'] = array_filter($_SESSION['request_poses'], function($ts) { return $ts > (time() - 60); });
        
        if (count($_SESSION['request_poses']) >= 5) {
            $error_msg = "تعداد درخواست‌ها بیش از حد مجاز است. لطفاً کمی صبر کنید.";
        } else if (!empty($_POST['config_link'])) {
            $_SESSION['request_poses'][] = time();
            $input = trim($_POST['config_link']);
            $search_target = '';

            if (preg_match('/^(?:vless|vmess|trojan|ss):\/\/([^@\s]+)@/i', $input, $matches)) {
                $search_target = trim($matches[1]); 
            }
            $search_target = preg_replace('/[^a-zA-Z0-9@._-]/', '', $search_target);

            if (empty($search_target) || strlen($search_target) < 6) {
                $error_msg = "ساختار لینک وارد شده نامعتبر است.";
            } else {
                $storageDir = sys_get_temp_dir() . '/.xui_secure_vault_gate';
                if (!is_dir($storageDir)) { @mkdir($storageDir, 0700, true); }
                $cookieFile = $storageDir . '/sess_' . hash('sha256', XUI_HOST . SECRET_SALT) . '.txt';
                $loginRes = callXuiApi('login', ['username' => XUI_USER, 'password' => XUI_PASS], $cookieFile);

                if ($loginRes && isset($loginRes['success']) && $loginRes['success'] === true) {
                    $listRes = callXuiApi('panel/api/inbounds/list', null, $cookieFile);

                    if ($listRes && isset($listRes['success']) && $listRes['success'] === true && !empty($listRes['obj'])) {
                        $found_client = null;
                        foreach ($listRes['obj'] as $inbound) {
                            $settings = json_decode($inbound['settings'], true);
                            if (isset($settings['clients'])) {
                                foreach ($settings['clients'] as $client) {
                                    if ((isset($client['id']) && $client['id'] === $search_target) || (isset($client['password']) && $client['password'] === $search_target)) {
                                        $found_client = $client;
                                        break 2;
                                    }
                                }
                            }
                        }

                        if ($found_client) {
                            $email = preg_replace('/[^a-zA-Z0-9@._-]/', '', $found_client['email']);
                            $clientStatsRes = callXuiApi("panel/api/inbounds/getClientTraffics/$email", null, $cookieFile);
                            
                            if($clientStatsRes && isset($clientStatsRes['success']) && $clientStatsRes['success'] === true && !empty($clientStatsRes['obj'])) {
                                $stats = $clientStatsRes['obj'];
                                $up = floatval($stats['up'] ?? 0);
                                $down = floatval($stats['down'] ?? 0);
                                $total_used = $up + $down;
                                $total_allow = floatval($stats['total'] ?? 0);
                                $expiry_time = intval($stats['expiryTime'] ?? 0);
                                if ($expiry_time > 100000000000) { $expiry_time = floor($expiry_time / 1000); }

                                $percentage = 0;
                                if ($total_allow > 0) {
                                    $percentage = min(100, round(($total_used / $total_allow) * 100, 1));
                                }

                                $result_data = [
                                    'email' => htmlspecialchars($email, ENT_QUOTES, 'UTF-8'),
                                    'up' => formatBytes($up),
                                    'down' => formatBytes($down),
                                    'used' => formatBytes($total_used),
                                    'total' => ($total_allow > 0) ? formatBytes($total_allow) : 'نامحدود',
                                    'remaining' => ($total_allow > 0) ? formatBytes(max(0, $total_allow - $total_used)) : 'نامحدود',
                                    'expiry' => formatExpiry($expiry_time),
                                    'percentage' => $percentage,
                                    'is_expired' => ($total_allow > 0 && $total_used >= $total_allow) || ($expiry_time > 0 && $expiry_time < time())
                                ];
                            } else { $error_msg = "آمار ترافیک کلاینت یافت نشد."; }
                        } else { $error_msg = "کانفیگ یافت نشد یا غیرفعال شده است."; }
                    } else { $error_msg = "خطا در برقراری ارتباط با سرور مقصد."; }
                } else { $error_msg = "خطای امنیتی در تایید هویت سرور."; }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>DAILY State — سیستم مدیریت ترافیک</title>
    <style>
        :root {
            --bg: #f3f4f6;
            --card: #ffffff;
            --input-bg: #f9fafb;
            --text: #111827;
            --muted: #6b7280;
            --border: #e5e7eb;
            --primary: #4f46e5;
            --primary-hover: #4338ca;
            --radius-medium: 12px;
            --radius-large: 16px;
            --radius-full: 100px;
            --shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
            --transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            --notice-bg: #eff6ff;
            --notice-text: #1e40af;
            --notice-border: #bfdbfe;
        }
        body.dark {
            --bg: #0b0f19;
            --card: #151f32;
            --input-bg: #1e293b;
            --text: #f9fafb;
            --muted: #94a3b8;
            --border: #26334d;
            --primary: #6366f1;
            --primary-hover: #4f46e5;
            --shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
            --notice-bg: rgba(30, 64, 175, 0.2);
            --notice-text: #93c5fd;
            --notice-border: rgba(30, 64, 175, 0.4);
        }
        
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: system-ui, -apple-system, sans-serif; -webkit-tap-highlight-color: transparent; }
        body { background-color: var(--bg); color: var(--text); min-height: 100vh; display: flex; flex-direction: column; align-items: center; transition: background-color 0.3s ease, color 0.3s ease; padding-bottom: 40px; }
        .app-container { width: 100%; max-width: 600px; padding: 0 16px; margin-top: 10px; }
        .app-bar { display: flex; justify-content: space-between; align-items: center; height: 64px; width: 100%; max-width: 600px; padding: 0 16px; margin-top: 10px; }
        .app-brand { display: flex; align-items: center; gap: 10px; text-decoration: none; color: var(--text); font-weight: 800; font-size: 18px; }
        .app-logo { background: linear-gradient(135deg, var(--primary), #a855f7); color: white; width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 16px; font-weight: 900; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.25); }
        
        .icon-btn { background: var(--card); border: 1px solid var(--border); color: var(--text); width: 40px; height: 40px; border-radius: var(--radius-medium); cursor: pointer; display: flex; align-items: center; justify-content: center; text-decoration: none; font-size: 14px; transition: var(--transition); box-shadow: var(--shadow); }
        .icon-btn:hover { border-color: var(--primary); }

        /* 🌟 انیمیشن ورود نرم کارت‌ها */
        @keyframes cardAppear {
            from { opacity: 0; transform: translateY(12px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .system-notice-box { background: var(--notice-bg); border: 1px solid var(--notice-border); color: var(--notice-text); padding: 14px 16px; border-radius: var(--radius-large); font-size: 13px; font-weight: 600; line-height: 1.6; margin-bottom: 16px; box-shadow: var(--shadow); text-align: justify; animation: cardAppear 0.35s cubic-bezier(0.4, 0, 0.2, 1) forwards; }
        
        .app-card { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius-large); padding: 24px; box-shadow: var(--shadow); margin-bottom: 16px; position: relative; transition: var(--transition); animation: cardAppear 0.35s cubic-bezier(0.4, 0, 0.2, 1) forwards; }
        
        textarea, input[type="text"], input[type="password"] { background: var(--input-bg); border: 1px solid var(--border); color: var(--text); padding: 14px; font-size: 14px; border-radius: var(--radius-medium); width: 100%; outline: none; transition: var(--transition); }
        textarea { height: 95px; resize: none; text-align: left; direction: ltr; }
        textarea:focus, input:focus { border-color: var(--primary); background: var(--card); box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.08); }
        
        /* اعمال تم رنگی دقیق مشابه داشبورد */
        .btn { background: linear-gradient(135deg, var(--primary), #a855f7); color: white; border: none; padding: 16px; width: 100%; border-radius: var(--radius-full); font-weight: 700; cursor: pointer; margin-top: 10px; transition: var(--transition); font-size: 14px; display: flex; align-items: center; justify-content: center; gap: 8px; position: relative; box-shadow: 0 4px 15px rgba(79, 70, 229, 0.2); }
        .btn:hover { opacity: 0.95; transform: translateY(-2px); box-shadow: 0 6px 20px rgba(79, 70, 229, 0.3); }
        .btn:disabled { opacity: 0.6; cursor: not-allowed; transform: translateY(0); box-shadow: none; }
        .btn-danger { background: #ef4444; box-shadow: 0 4px 15px rgba(239, 68, 68, 0.2); }
        .btn-danger:hover { box-shadow: 0 6px 20px rgba(239, 68, 68, 0.3); }
        
        .spinner { width: 18px; height: 18px; border: 2.5px solid rgba(255,255,255,0.3); border-radius: 50%; border-top-color: white; animation: spin 0.8s linear infinite; display: none; }
        @keyframes spin { to { transform: rotate(360deg); } }

        .progress-container { background: var(--border); width: 100%; height: 8px; border-radius: var(--radius-full); margin: 15px 0; overflow: hidden; }
        .progress-bar { height: 100%; width: 0%; transition: width 0.6s ease; }
        .info-row { display: flex; justify-content: space-between; padding: 13px 4px; border-bottom: 1px solid var(--border); font-size: 14px; }
        .info-value { font-weight: 700; direction: ltr; }
        .error-box { background: #fee2e2; color: #991b1b; padding: 14px; border-radius: var(--radius-medium); text-align: center; margin-top: 15px; font-size: 14px; font-weight: 600; border: 1px solid #fca5a5; }
        .success-box { background: #d1fae5; color: #065f46; padding: 14px; border-radius: var(--radius-medium); text-align: center; margin-bottom: 15px; font-size: 14px; font-weight: bold; border: 1px solid #6ee7b7; }
        
        /* استایل‌های راهنمای کشویی */
        .accordion-wrapper { background: var(--input-bg); border: 1px solid var(--border); border-radius: var(--radius-medium); margin-top: 20px; overflow: hidden; transition: var(--transition); }
        .accordion-trigger { display: flex; justify-content: space-between; align-items: center; padding: 14px 16px; font-size: 13.5px; font-weight: 700; color: var(--text); cursor: pointer; user-select: none; }
        .accordion-trigger:hover { background: rgba(0, 0, 0, 0.02); }
        body.dark .accordion-trigger:hover { background: rgba(255, 255, 255, 0.02); }
        .accordion-chevron { font-size: 12px; transition: transform 0.3s ease; color: var(--muted); }
        .accordion-body { max-height: 0; overflow: hidden; transition: max-height 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .accordion-inner-tabs { display: flex; border-bottom: 1px solid var(--border); background: rgba(0,0,0,0.01); }
        .acc-tab-btn { flex: 1; padding: 14px; font-size: 13px; font-weight: bold; background: none; border: none; color: var(--muted); cursor: pointer; text-align: center; transition: var(--transition); position: relative; }
        .acc-tab-btn.active { color: var(--primary); border-bottom: 2px solid var(--primary); background: var(--card); }
        .acc-tab-pane { display: none; padding: 18px; font-size: 13px; line-height: 1.8; color: var(--text); }
        .acc-tab-pane.active { display: block; }
        .accordion-wrapper.open .accordion-chevron { transform: rotate(180deg); }
        .guide-step-list { padding-right: 20px; margin: 0; }
        .guide-step-list li { margin-bottom: 10px; text-align: justify; color: var(--text); }
        .guide-step-list strong { color: var(--primary); }

        .btn-outline { background: transparent; border: 1px solid var(--primary); color: var(--primary); padding: 14px; width: 100%; border-radius: var(--radius-full); font-weight: 700; cursor: pointer; margin-top: 15px; transition: var(--transition); font-size: 13px; text-align: center; text-decoration: none; display: block; box-sizing: border-box; }
        .btn-outline:hover { background: rgba(79, 70, 229, 0.05); }
        body.dark .btn-outline:hover { background: rgba(99, 102, 241, 0.1); }
        .btn-outline.copied-state { background: #10b981 !important; border-color: #10b981 !important; color: white !important; }
        
        .footer-status-bar { display: flex; align-items: center; gap: 8px; background: var(--card); border: 1px solid var(--border); padding: 8px 16px; border-radius: var(--radius-full); box-shadow: var(--shadow); margin: 20px auto 0; width: fit-content; }
        .status-dot { width: 8px; height: 8px; background-color: #10b981; border-radius: 50%; position: relative; }
        .status-dot::after { content: ''; position: absolute; width: 100%; height: 100%; background-color: #10b981; border-radius: 50%; animation: pulse 1.8s infinite ease-in-out; left: 0; top: 0; }
        .status-text { font-size: 12px; font-weight: 700; color: var(--text); }
        
        /* 🌟 افکت‌های موجی متریال دیزاین (Ripple Effect) */
        .ripple { position: relative; overflow: hidden; }
        .ripple-wave {
            position: absolute; border-radius: 50%; background: rgba(255, 255, 255, 0.3);
            transform: scale(0); animation: ripple-animation 0.55s linear; pointer-events: none;
        }
        .icon-btn .ripple-wave, .btn-outline .ripple-wave, .acc-tab-btn .ripple-wave, .accordion-trigger .ripple-wave { background: rgba(0, 0, 0, 0.06); }
        body.dark .icon-btn .ripple-wave, body.dark .btn-outline .ripple-wave, body.dark .acc-tab-btn .ripple-wave, body.dark .accordion-trigger .ripple-wave { background: rgba(255, 255, 255, 0.15); }
        .btn .ripple-wave { background: rgba(255, 255, 255, 0.3); }
        @keyframes ripple-animation { to { transform: scale(4); opacity: 0; } }

        /* 🌟 استایل نوتیفیکیشن اسنک‌بار متریال */
        #customToast {
            position: fixed; bottom: -60px; left: 50%; transform: translateX(-50%);
            background: #1e293b; color: #ffffff; padding: 12px 24px;
            border-radius: var(--radius-medium); font-size: 13.5px; font-weight: 700;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.2); z-index: 1100;
            transition: bottom 0.3s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.3s ease;
            opacity: 0; display: flex; align-items: center; justify-content: center; pointer-events: none;
        }
        body.dark #customToast { background: #f3f4f6; color: #0b0f19; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.4); }
        #customToast.show { bottom: 24px; opacity: 1; }

        .svg-icon { display: block; }
    </style>
</head>
<body>

<div id="customToast"></div>

<div class="app-bar">
    <a href="./" class="app-brand"><div class="app-logo">S</div>DAILY State</a>
    <div style="display: flex; gap: 8px;">
        <?php if ($show_admin_icon): ?>
            <a href="?admin=login" class="icon-btn ripple" onmousedown="createRipple(event)" title="پنل مدیریت">
                <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
            </a>
        <?php endif; ?>
        <button class="icon-btn ripple" onmousedown="createRipple(event)" onclick="toggleTheme()" id="themeBtn" aria-label="تغییر پوسته شب و روز">
            <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
        </button>
    </div>
</div>

<div class="app-container">

    <?php if (!empty($current_notice)): ?>
        <div class="system-notice-box">
            <?= nl2br(htmlspecialchars($current_notice, ENT_QUOTES, 'UTF-8')) ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['admin']) || $is_admin_logged): ?>
        <div class="app-card" style="border: 2px solid var(--primary);">
            <h3 style="margin-bottom: 15px; font-size: 16px; text-align: center; color: var(--primary);">⚙️ پنل مدیریت اعلان‌های سیستم</h3>
            
            <?php if ($admin_error): ?><div class="error-box" style="margin-bottom: 15px;">❌ <?= htmlspecialchars($admin_error) ?></div><?php endif; ?>
            <?php if ($admin_success): ?><div class="success-box">✅ <?= htmlspecialchars($admin_success) ?></div><?php endif; ?>

            <?php if (!$is_admin_logged): ?>
                <form action="" method="POST">
                    <input type="hidden" name="admin_action" value="login">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="password" name="admin_pass" placeholder="رمز عبور ادمین را وارد کنید..." required style="text-align: center; margin-bottom: 10px;">
                    <button type="submit" class="btn ripple" onmousedown="createRipple(event)">ورود به بخش مدیریت</button>
                </form>
            <?php else: ?>
                <form action="" method="POST" style="margin-bottom: 15px;">
                    <input type="hidden" name="admin_action" value="save_notice">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <label style="font-size: 13px; font-weight: bold; display: block; margin-bottom: 8px;">متن اعلان جدید:</label>
                    <textarea name="notice_text" style="text-align: right; direction: rtl; height: 110px;" placeholder="متن اعلان خود را بنویسید..." required><?= htmlspecialchars($current_notice) ?></textarea>
                    <button type="submit" class="btn ripple" onmousedown="createRipple(event)">ثبت و انتشار اعلان</button>
                </form>

                <?php if (!empty($current_notice)): ?>
                    <form action="" method="POST" style="margin-bottom: 15px;">
                        <input type="hidden" name="admin_action" value="delete_notice">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn btn-danger ripple" onmousedown="createRipple(event)">🗑️ حذف کامل اعلان فعلی</button>
                    </form>
                <?php endif; ?>

                <form action="" method="POST" style="display: flex; gap: 8px;">
                    <input type="hidden" name="admin_action" value="logout">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn-outline ripple" onmousedown="createRipple(event)" style="margin-top: 0; flex: 1;">خروج از مدیریت</button>
                    <a href="./" class="btn-outline ripple" onmousedown="createRipple(event)" style="margin-top: 0; flex: 1; background: var(--input-bg); border-color: var(--border); color: var(--text);">مشاهده سایت</a>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="app-card">
        <h3 style="margin-bottom: 15px; font-size: 17px; text-align: center;">📊 استعلام آنی حجم مصرفی</h3>
        
        <form action="" method="POST" id="trafficForm" onsubmit="startLoading()">
            <input type="hidden" name="action" value="check_traffic">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <textarea name="config_link" id="configInput" placeholder="لینک کانفیگ خود را کپی کرده و اینجا پیست کنید..." required><?= isset($_POST['config_link']) ? htmlspecialchars($_POST['config_link'], ENT_QUOTES, 'UTF-8') : '' ?></textarea>
            <button type="submit" class="btn ripple" onmousedown="createRipple(event)" id="submitBtn">
                <span class="spinner" id="btnSpinner"></span>
                <span id="btnText">🔍 بررسی ترافیک اکانت</span>
            </button>
        </form>

        <?php if ($error_msg): ?>
            <div class="error-box">❌ <?= htmlspecialchars($error_msg, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="accordion-wrapper" id="guideAccordion">
            <div class="accordion-trigger ripple" onmousedown="createRipple(event)" onclick="toggleAccordion()">
                <span>💡 راهنمای کپی لینک اتصال</span>
                <span class="accordion-chevron">▼</span>
            </div>
            <div class="accordion-body" id="accordionBody">
                <div class="accordion-inner-tabs">
                    <button class="acc-tab-btn active ripple" onmousedown="createRipple(event)" onclick="switchAccTab(event, 'ios-pane')">🍏 آیفون (iOS)</button>
                    <button class="acc-tab-btn ripple" onmousedown="createRipple(event)" onclick="switchAccTab(event, 'android-pane')">🤖 اندروید</button>
                </div>
                <div id="ios-pane" class="acc-tab-pane active">
                    <ul class="guide-step-list">
                        <li>در نرم‌افزار <strong>Streisand</strong>: روی کانفیگ مورد نظر نگه داشته و گزینه <strong>Copy Export URL</strong> را لمس کنید.</li>
                        <li>در نرم‌افزار <strong>V2Box</strong>: روی کانفیگ کلیک کرده و علامت اشتراک‌گذاری یا گزینه <strong>Copy Configuration</strong> را انتخاب کنید.</li>
                        <li>در نرم‌افزار <strong>FoXray</strong>: انگشت خود را روی نام کانفیگ نگه دارید و گزینه <strong>Export Config URL</strong> را بزنید.</li>
                        <li>متن کپی شده را در کادر بالا قرار داده و روی دکمه استعلام کلیک کنید.</li>
                    </ul>
                </div>
                <div id="android-pane" class="acc-tab-pane">
                    <ul class="guide-step-list">
                        <li>در نرم‌افزار <strong>v2rayNG</strong>: روی سه نقطه جلوی کانفیگ خود بزنید و سپس گزینه <strong>Copy to clipboard</strong> را انتخاب نمایید.</li>
                        <li>در نرم‌افزار <strong>NekoBox</strong>: انگشت خود را روی کانفیگ نگه‌داشته و گزینه <strong>Share / Copy to Clipboard</strong> را انتخاب کنید.</li>
                        <li>در نرم‌افزار <strong>Karing</strong>: وارد منوی کانفیگ‌ها شده و دکمه کپی لینک اتصال اصلی را لمس کنید.</li>
                        <li>لینک برداشته شده را در باکس متنی بالا پیست (Paste) کرده و دکمه بررسی ترافیک را بزنید.</li>
                    </ul>
                </div>
            </div>
        </div>

        <?php if ($result_data): ?>
            <div style="margin-top: 25px; border-top: 1px dashed var(--border); padding-top: 15px;">
                <div style="display: flex; justify-content: space-between; font-weight: bold; margin-bottom: 12px;">
                    <span>👤 اکانت کلاینت: <?= $result_data['email'] ?></span>
                    <span style="color: <?= $result_data['is_expired'] ? '#ef4444' : '#10b981' ?>"><?= $result_data['is_expired'] ? '🔴 منقضی / به اتمام رسیده' : '🟢 اکانت فعال' ?></span>
                </div>

                <?php if ($result_data['total'] !== 'نامحدود'): ?>
                    <div style="display: flex; justify-content: space-between; font-size: 12px; color: var(--muted); margin-top: 10px;">
                        <span>مصرف شده: <?= $result_data['used'] ?></span>
                        <span>سقف کل: <?= $result_data['total'] ?> (<?= $result_data['percentage'] ?>%)</span>
                    </div>
                    <div class="progress-container">
                        <?php 
                            $color = '#10b981'; 
                            if ($result_data['percentage'] > 85) { $color = '#ef4444'; } 
                            elseif ($result_data['percentage'] > 60) { $color = '#f59e0b'; } 
                        ?>
                        <div class="progress-bar" style="width: <?= $result_data['percentage'] ?>%; background: <?= $color ?>;"></div>
                    </div>
                <?php endif; ?>

                <div class="info-row"><span>📥 میزان دانلود:</span><span class="info-value"><?= $result_data['down'] ?></span></div>
                <div class="info-row"><span>📤 میزان آپلود:</span><span class="info-value"><?= $result_data['up'] ?></span></div>
                <div class="info-row" style="background: var(--primary-container); padding: 12px 8px; border-radius: 8px; margin-top: 5px;">
                    <span style="color: var(--primary); font-weight: bold;">🔋 حجم باقی‌مانده واقعی:</span>
                    <span class="info-value" style="font-size: 16px; color: #10b981;"><?= $result_data['remaining'] ?></span>
                </div>
                <div class="info-row"><span>⏱️ مدت زمان اعتبار:</span><span class="info-value" style="direction: rtl;"><?= $result_data['expiry'] ?></span></div>

                <button id="copyBtn" class="btn-outline ripple" onmousedown="createRipple(event)" onclick="copyReport(this, `<?= $result_data['email'] ?>`, `<?= $result_data['used'] ?>`, `<?= $result_data['remaining'] ?>`, `<?= $result_data['expiry'] ?>`)">📋 کپی متن گزارش وضعیت</button>
            </div>
        <?php endif; ?>
    </div>

    <div class="footer-status-bar">
        <div class="status-dot"></div>
        <span class="status-text">تمامی سرورهای DAILY State پایدار هستند</span>
    </div>
</div>

<script>
const sunIcon = '<svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>';
const moonIcon = '<svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>';

let toastTimeout;

// 🌟 سیستم نمایش نوتیفیکیشن اسنک‌بار
function showToast(message) {
    const toast = document.getElementById('customToast');
    toast.textContent = message;
    toast.classList.add('show');
    clearTimeout(toastTimeout);
    toastTimeout = setTimeout(() => {
        toast.classList.remove('show');
    }, 2800);
}

// 🌟 پیاده‌سازی افکت کلیک متریال (Ripple Effect)
function createRipple(event) {
    const element = event.currentTarget;
    const circle = document.createElement("span");
    const diameter = Math.max(element.clientWidth, element.clientHeight);
    const radius = diameter / 2;
    
    const rect = element.getBoundingClientRect();
    
    circle.style.width = circle.style.height = `${diameter}px`;
    circle.style.left = `${event.clientX - rect.left - radius}px`;
    circle.style.top = `${event.clientY - rect.top - radius}px`;
    circle.classList.add("ripple-wave");
    
    const previousWave = element.querySelector(".ripple-wave");
    if (previousWave) { previousWave.remove(); }
    
    element.appendChild(circle);
}

const configInput = document.getElementById('configInput');
const trafficForm = document.getElementById('trafficForm');

function startLoading() {
    document.getElementById('submitBtn').disabled = true;
    document.getElementById('btnSpinner').style.display = 'inline-block';
    document.getElementById('btnText').innerText = 'در حال ارتباط با سرور...';
}

if(trafficForm) {
    trafficForm.addEventListener('submit', function() {
        if(configInput.value.trim().length > 15) {
            localStorage.setItem('saved_config_v6', configInput.value.trim());
        }
    });
}

function toggleAccordion() {
    const wrapper = document.getElementById('guideAccordion');
    const body = document.getElementById('accordionBody');
    wrapper.classList.toggle('open');
    if (wrapper.classList.contains('open')) {
        body.style.maxHeight = body.scrollHeight + "px";
    } else {
        body.style.maxHeight = "0";
    }
}

function switchAccTab(evt, paneId) {
    evt.stopPropagation(); 
    const contents = document.getElementsByClassName('acc-tab-pane');
    for (let i = 0; i < contents.length; i++) { contents[i].style.display = 'none'; }
    const buttons = document.getElementsByClassName('acc-tab-btn');
    for (let i = 0; i < buttons.length; i++) { buttons[i].classList.remove('active'); }
    
    document.getElementById(paneId).style.display = 'block';
    evt.currentTarget.classList.add('active');
    
    const body = document.getElementById('accordionBody');
    body.style.maxHeight = body.scrollHeight + "px";
}

function copyReport(btnElement, email, used, rem, exp) {
    const text = `📊 گزارش وضعیت ترافیک DAILY State\n👤 کاربر: ${email}\n📉 مصرف شده: ${used}\n🔋 باقی‌مانده: ${rem}\n⏱️ اعتبار: ${exp}`;
    navigator.clipboard.writeText(text).then(() => {
        const originalText = btnElement.innerHTML;
        btnElement.innerHTML = '✅ کپی شد!';
        btnElement.classList.add('copied-state');
        showToast('متن گزارش با موفقیت در کلیپ‌بورد ذخیره شد.');
        setTimeout(() => {
            btnElement.innerHTML = originalText;
            btnElement.classList.remove('copied-state');
        }, 2000);
    });
}

function toggleTheme(){
    document.body.classList.toggle('dark');
    const isDark = document.body.classList.contains('dark');
    document.getElementById('themeBtn').innerHTML = isDark ? sunIcon : moonIcon;
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
}

window.addEventListener('DOMContentLoaded', () => {
    if(!configInput.value && localStorage.getItem('saved_config_v6')) {
        configInput.value = localStorage.getItem('saved_config_v6');
    }

    const savedTheme = localStorage.getItem('theme');
    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    
    if(savedTheme === 'dark' || (!savedTheme && prefersDark)){
        document.body.classList.add('dark');
        document.getElementById('themeBtn').innerHTML = sunIcon;
    } else {
        document.getElementById('themeBtn').innerHTML = moonIcon;
    }
});
</script>
</body>
</html>