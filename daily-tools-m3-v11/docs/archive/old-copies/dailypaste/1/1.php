<?php
/*
|--------------------------------------------------------------------------
| DAILYpaste X PRO - Enhanced Editor & Visual Timer Edition
|--------------------------------------------------------------------------
| Single File - No External Dependencies - No Internet Required - Offline
|--------------------------------------------------------------------------
*/

ini_set('display_errors', 0);
error_reporting(0);

// افزایش امنیت با هدرهای سخت‌گیرانه سیستم‌های DAILY
header("X-Frame-Options: DENY");
header("X-Content-Type-Options: nosniff");
header("X-XSS-Protection: 1; mode=block");
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; img-src 'self' data: https:;");

if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_secure' => isset($_SERVER['HTTPS']),
        'use_strict_mode' => true
    ]);
}

$db = new SQLite3('database.db');

$db->exec("
CREATE TABLE IF NOT EXISTS pastes (
    id TEXT PRIMARY KEY,
    content TEXT,
    is_encrypted INTEGER DEFAULT 0,
    expire_duration INTEGER,
    expire INTEGER,
    one_time INTEGER DEFAULT 0,
    viewed INTEGER DEFAULT 0
)
");

// حذف کپسول‌های قدیمی از دیتابیس (بر اساس زمان سرور)
$db->exec("DELETE FROM pastes WHERE expire < " . time());

// تولید شناسه‌های ترکیبی و خوانا
function generateReadableId($length = 6) {
    $bytes = bin2hex(random_bytes($length / 2));
    return 'daily-' . substr($bytes, 0, $length);
}

if (isset($_GET['markViewed'])) {
    header('Content-Type: application/json');
    $stmt = $db->prepare("UPDATE pastes SET viewed = 1 WHERE id = :id");
    $stmt->bindValue(':id', $_GET['markViewed'], SQLITE3_TEXT);
    $stmt->execute();
    echo json_encode(['status' => true]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // سیستم ضد اسپم (Rate Limiter) بر پایه IP کلاینت
    $userIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $rateKey = 'rate_' . md5($userIp);
    if (!isset($_SESSION[$rateKey])) {
        $_SESSION[$rateKey] = ['count' => 1, 'start_time' => time()];
    } else {
        if (time() - $_SESSION[$rateKey]['start_time'] < 60) {
            if ($_SESSION[$rateKey]['count'] >= 4) { // حداکثر ۴ بار ثبت در یک دقیقه
                echo json_encode(['status' => false, 'message' => 'تعداد درخواست‌های شما بیش از حد مجاز است. لطفا ۱ دقیقه صبر کنید.']);
                exit;
            }
            $_SESSION[$rateKey]['count']++;
        } else {
            $_SESSION[$rateKey] = ['count' => 1, 'start_time' => time()];
        }
    }

    $data = json_decode(file_get_contents("php://input"), true);
    
    if (empty(trim($data['content'] ?? ''))) {
        echo json_encode(['status' => false, 'message' => 'محتوای کپسول نمی‌تواند خالی باشد.']);
        exit;
    }

    $id = generateReadableId();
    $expire_duration = intval($data['expire']);

    $stmt = $db->prepare("
        INSERT INTO pastes(id, content, is_encrypted, expire_duration, expire, one_time)
        VALUES(:id, :content, :is_encrypted, :expire_duration, :expire, :one_time)
    ");
    
    $stmt->bindValue(':id', $id, SQLITE3_TEXT);
    $stmt->bindValue(':content', $data['content'], SQLITE3_TEXT);
    $stmt->bindValue(':is_encrypted', intval($data['is_encrypted']), SQLITE3_INTEGER);
    $stmt->bindValue(':expire_duration', $expire_duration, SQLITE3_INTEGER);
    $stmt->bindValue(':expire', time() + $expire_duration, SQLITE3_INTEGER);
    $stmt->bindValue(':one_time', intval($data['one_time']), SQLITE3_INTEGER);
    $stmt->execute();

    echo json_encode([
        'status' => true,
        'id' => $id
    ]);
    exit;
}

$paste = null;
$isExpiredOrNotFound = false;

if (isset($_GET['p'])) {
    $clean_p = preg_replace('/[^a-zA-Z0-9-]/', '', $_GET['p']);
    $stmt = $db->prepare("SELECT * FROM pastes WHERE id = :id");
    $stmt->bindValue(':id', $clean_p, SQLITE3_TEXT);
    $paste = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

    if (!$paste || $paste['expire'] < time() || ($paste['one_time'] == 1 && $paste['viewed'] == 1)) {
        $isExpiredOrNotFound = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>دیلی پیست پرو | اشتراک گذاری امن و فوری متن و کد</title>
<style>
/* متغیرهای رنگی کاملاً سینک شده با هاب اصلی (بنفش-آبی) */
:root {
    --bg: #f3f4f6;
    --card: #ffffff;
    --input-bg: #f9fafb;
    --text: #111827;
    --muted: #6b7280;
    --border: #e5e7eb;
    
    --primary: #8b5cf6;
    --primary-hover: #7c3aed;
    --primary-container: rgba(139, 92, 246, 0.1);
    --on-primary-container: #5b21b6;
    
    --success-bg: #f0fdf4;
    --success-border: #bbf7d0;
    --success-text: #166534;
    --error-container: #fee2e2;
    --on-error-container: #991b1b;
    
    --radius-small: 8px;
    --radius-medium: 12px;
    --radius-large: 16px;
    --radius-extra-large: 24px;
    --radius-full: 100px;
    
    --shadow-sm: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
    --shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
    --shadow-hover: 0 20px 25px -5px rgba(139, 92, 246, 0.1), 0 10px 10px -5px rgba(139, 92, 246, 0.04);
    
    --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

body.dark {
    --bg: #0b0f19;
    --card: #151f32;
    --input-bg: #1e293b;
    --text: #f9fafb;
    --muted: #94a3b8;
    --border: #26334d;
    
    --primary: #a78bfa;
    --primary-hover: #8b5cf6;
    --primary-container: rgba(139, 92, 246, 0.2);
    --on-primary-container: #ddd6fe;
    
    --success-bg: rgba(22, 101, 52, 0.2);
    --success-border: #16a34a;
    --success-text: #4ade80;
    --error-container: rgba(153, 27, 27, 0.2);
    --on-error-container: #fca5a5;
    
    --shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4);
    --shadow-hover: 0 20px 25px -5px rgba(139, 92, 246, 0.15);
}

* { 
    margin: 0; padding: 0; box-sizing: border-box; 
    font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    -webkit-tap-highlight-color: transparent;
}

body { background-color: var(--bg); color: var(--text); min-height: 100vh; display: flex; flex-direction: column; align-items: center; transition: var(--transition); }
.app-container { width: 100%; max-width: 680px; display: flex; flex-direction: column; min-height: 100vh; padding: 0 16px; position: relative; }

/* هدر و تراز دکمه‌ها دقیقاً مشابه هاب اصلی */
.app-header-wrapper {
    position: sticky; top: 0; z-index: 100;
    background: rgba(243, 244, 246, 0.8); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
    width: 100%; transition: var(--transition); border-bottom: 1px solid transparent;
}
body.dark .app-header-wrapper { background: rgba(11, 15, 25, 0.8); }

.app-bar { 
    display: flex; justify-content: space-between; align-items: center; 
    height: 72px; padding: 0 16px; max-width: 680px; margin: 0 auto; width: 100%;
}

.app-brand { display: flex; align-items: center; gap: 14px; text-decoration: none; color: var(--text); }

.app-logo-badge {
    background: linear-gradient(135deg, #8b5cf6, #3b82f6); color: #ffffff;
    width: 42px; height: 42px; border-radius: var(--radius-medium);
    display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 20px;
    box-shadow: 0 4px 12px rgba(139, 92, 246, 0.25);
}

.app-title-group { display: flex; flex-direction: column; }
.app-title { font-size: 18px; font-weight: 800; letter-spacing: -0.5px; line-height: 1.2; }
.app-subtitle-tag { font-size: 11px; color: var(--muted); font-weight: 500; margin-top: 2px; }

.icon-button {
    background: var(--card); border: 1px solid var(--border); color: var(--text);
    width: 42px; height: 42px; border-radius: var(--radius-medium);
    cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 18px;
    transition: var(--transition); box-shadow: var(--shadow-sm);
}
.icon-button:hover { border-color: var(--primary); transform: scale(1.04); }

/* انیمیشن لود کارت‌ها */
@keyframes cardAppear {
    from { opacity: 0; transform: translateY(12px) scale(0.97); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

.app-card {
    background: var(--card); border: 1px solid var(--border); border-radius: var(--radius-extra-large);
    padding: 32px; margin-top: 16px; box-shadow: var(--shadow); transition: var(--transition);
    animation: cardAppear 0.35s cubic-bezier(0.4, 0, 0.2, 1) forwards;
}
.app-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-hover); border-color: var(--primary); }

.app-card-title { font-size: 22px; font-weight: 800; color: var(--text); margin-bottom: 6px; }
.app-card-subtitle { font-size: 14px; color: var(--muted); line-height: 1.6; margin-bottom: 24px; }

/* بخش بهینه‌سازی شده ادیتور متنی پیشرفته */
.input-box-wrapper { 
    background: var(--input-bg); 
    border: 1px solid var(--border); 
    border-radius: var(--radius-large); 
    padding: 12px; 
    transition: var(--transition); 
}
.input-box-wrapper:focus-within { border-color: var(--primary); background: var(--card); box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.1); }

.editor-container {
    display: flex;
    position: relative;
    width: 100%;
    min-height: 240px;
    max-height: 450px;
    overflow-y: auto;
    border-radius: var(--radius-small);
}

.line-numbers {
    width: 32px;
    padding: 8px 0;
    font-family: 'Courier New', Courier, monospace;
    font-size: 14px;
    line-height: 1.7;
    color: var(--muted);
    text-align: center;
    border-left: 1px dashed var(--border);
    user-select: none;
    opacity: 0.7;
    background: rgba(0,0,0,0.02);
}
body.dark .line-numbers { background: rgba(255,255,255,0.01); }

textarea.app-textarea {
    flex: 1;
    height: auto;
    min-height: 240px;
    background: transparent;
    border: none;
    outline: none;
    resize: vertical;
    color: var(--text);
    font-size: 15px;
    line-height: 1.7;
    padding: 8px 12px;
    text-align: right;
    direction: rtl;
    font-family: inherit;
}

/* استایل‌های شخصی‌سازی شده برای کدهای برنامه نویسی */
textarea.app-textarea.ltr-mode {
    text-align: left !important;
    direction: ltr !important;
    font-family: 'Courier New', Courier, monospace !important;
}

.editor-toolbar-top {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-bottom: 10px;
    padding-bottom: 8px;
    border-bottom: 1px solid var(--border);
}

.toolbar-btn {
    background: var(--card);
    border: 1px solid var(--border);
    color: var(--muted);
    padding: 4px 10px;
    font-size: 11px;
    font-weight: 700;
    border-radius: var(--radius-small);
    cursor: pointer;
    transition: var(--transition);
}
.toolbar-btn:hover, .toolbar-btn.active {
    color: var(--primary);
    border-color: var(--primary);
    background: var(--primary-container);
}

.editor-footer-bar { display: flex; justify-content: space-between; align-items: center; font-size: 12px; color: var(--muted); margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--border); }
.text-actions-group { display: flex; gap: 8px; }

.text-link-btn {
    background: transparent; border: none; color: var(--primary); font-size: 12px; font-weight: 700;
    cursor: pointer; padding: 6px 12px; border-radius: var(--radius-full); transition: var(--transition);
}
.text-link-btn:hover { background: var(--primary-container); }

.app-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 20px; }
.form-field-group { display: flex; flex-direction: column; }
.form-field-label { font-size: 12.5px; font-weight: 700; color: var(--text); margin-bottom: 8px; margin-right: 2px; }

input.app-input-field, select.app-select-field {
    background: var(--input-bg); border: 1px solid var(--border); color: var(--text);
    padding: 14px 16px; font-size: 14px; border-radius: var(--radius-medium); outline: none; transition: var(--transition); width: 100%;
}
input.app-input-field:focus, select.app-select-field:focus { border-color: var(--primary); background: var(--card); }

.app-switch-row {
    display: flex; align-items: center; gap: 12px; background: var(--input-bg); border: 1px solid var(--border);
    padding: 14px 16px; border-radius: var(--radius-large); margin-top: 16px; cursor: pointer; user-select: none; transition: var(--transition);
}
.app-switch-row:hover { border-color: var(--primary); }
.app-switch-row input { width: 18px; height: 18px; accent-color: var(--primary); cursor: pointer; }
.app-switch-label { font-size: 13px; color: var(--text); }

.app-btn-filled {
    background: linear-gradient(135deg, #8b5cf6, #3b82f6); color: #ffffff; border: none;
    padding: 16px 24px; font-size: 14px; font-weight: 700; border-radius: var(--radius-full);
    cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; margin-top: 24px;
    box-shadow: 0 4px 12px rgba(139, 92, 246, 0.25); transition: var(--transition);
}
.app-btn-filled:hover { opacity: 0.95; transform: translateY(-1px); box-shadow: 0 6px 16px rgba(139, 92, 246, 0.35); }

/* ساختار بهبودیافته و بصری شمارش معکوس و تایمر زنده */
.vault-countdown-card-wrapper {
    background: var(--input-bg);
    border: 1px solid var(--border);
    border-radius: var(--radius-large);
    padding: 16px;
    margin: 16px 0;
}
.vault-countdown-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 13px;
    font-weight: 700;
    color: var(--text);
    margin-bottom: 10px;
}
.countdown-progress-bar-container {
    width: 100%;
    height: 6px;
    background: var(--border);
    border-radius: var(--radius-full);
    overflow: hidden;
    position: relative;
}
.countdown-progress-fill {
    height: 100%;
    width: 100%;
    background: linear-gradient(90deg, var(--primary), #3b82f6);
    border-radius: var(--radius-full);
    transition: width 1s linear;
}

.btn-success-active { background: #10b981 !important; color: white !important; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3) !important; }

.app-btn-tonal {
    background: var(--primary-container); color: var(--on-primary-container); border: none;
    padding: 14px 24px; font-size: 14px; font-weight: 700; border-radius: var(--radius-full);
    cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; margin-top: 12px; transition: var(--transition);
}
.app-btn-tonal:hover { opacity: 0.9; }

.app-banner-success {
    display: none; background: var(--success-bg); border: 1px solid var(--success-border); border-radius: var(--radius-large);
    padding: 18px; margin-top: 24px; animation: appSlideUp 0.3s cubic-bezier(0.2, 0, 0, 1);
}
.banner-title { font-size: 13px; font-weight: 700; color: var(--success-text); margin-bottom: 12px; display: flex; align-items: center; gap: 6px; }
.banner-input-group { display: flex; gap: 8px; }
.banner-input-group input {
    flex: 1; background: var(--card); border: 1px solid var(--success-border); padding: 14px;
    border-radius: var(--radius-medium); font-weight: 700; font-size: 14px; direction: ltr; outline: none; color: var(--text);
}

.vault-container { text-align: center; padding: 12px 0 6px; }
.vault-avatar-icon {
    width: 64px; height: 64px; background: var(--primary-container); color: var(--primary);
    border-radius: var(--radius-full); display: inline-flex; align-items: center; justify-content: center; font-size: 28px; margin-bottom: 16px;
}
.vault-status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: var(--radius-full); font-size: 11px; font-weight: 700; margin-bottom: 12px; }
.status-lock { background: var(--error-container); color: var(--on-error-container); }
.status-open { background: var(--success-bg); color: var(--success-text); }

.app-viewbox {
    display: none; background: var(--input-bg); border: 1px solid var(--border); padding: 22px;
    border-radius: var(--radius-large); margin-top: 18px; font-size: 15px; line-height: 1.8;
    white-space: pre-wrap; word-break: break-word; text-align: right; animation: appSlideUp 0.4s ease;
}

.vault-crypto-form { background: var(--input-bg); border: 1px solid var(--border); padding: 22px; border-radius: var(--radius-large); margin-top: 18px; text-align: right; }
.app-features-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 20px; }
.feature-item-card { background: var(--card); border: 1px solid var(--border); padding: 18px; border-radius: var(--radius-large); box-shadow: var(--shadow); transition: var(--transition); animation: cardAppear 0.4s cubic-bezier(0.4, 0, 0.2, 1) forwards; }
.feature-item-card:hover { border-color: var(--primary); transform: translateY(-2px); }
.feature-item-card h4 { font-size: 14px; font-weight: 700; color: var(--primary); margin-bottom: 6px; }
.feature-item-card p { font-size: 12.5px; color: var(--muted); line-height: 1.6; }

.app-footer-wrapper {
    margin-top: auto; width: 100%; border-top: 1px solid var(--border); padding: 24px 4px 20px;
    display: flex; flex-direction: column; align-items: center; gap: 12px;
}
.footer-status-bar { display: flex; align-items: center; gap: 8px; background: var(--card); border: 1px solid var(--border); padding: 6px 14px; border-radius: var(--radius-full); box-shadow: var(--shadow-sm); }
.status-dot { width: 8px; height: 8px; background-color: var(--primary); border-radius: 50%; position: relative; }
.status-dot::after { content: ''; position: absolute; width: 100%; height: 100%; background-color: var(--primary); border-radius: 50%; animation: pulse 1.8s infinite ease-in-out; }
.status-text { font-size: 11.5px; font-weight: 700; color: var(--text); }
.app-copyright { font-size: 11px; color: var(--muted); font-weight: 600; letter-spacing: 0.5px; margin-top: 10px; }

/* افکت‌های موجی متریال دیزاین (Ripple Effect) */
.ripple { position: relative; overflow: hidden; }
.ripple-wave {
    position: absolute; border-radius: 50%; background: rgba(139, 92, 246, 0.12);
    transform: scale(0); animation: ripple-animation 0.55s linear; pointer-events: none;
}
body.dark .ripple-wave { background: rgba(255, 255, 255, 0.08); }
.icon-button .ripple-wave, .text-link-btn .ripple-wave { background: rgba(0, 0, 0, 0.06); }
body.dark .icon-button .ripple-wave, body.dark .text-link-btn .ripple-wave { background: rgba(255, 255, 255, 0.15); }
.app-btn-filled .ripple-wave { background: rgba(255, 255, 255, 0.3); }

@keyframes pulse { 0% { transform: scale(1); opacity: 0.8; } 100% { transform: scale(2.4); opacity: 0; } }
@keyframes appSlideUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
@keyframes ripple-animation { to { transform: scale(4); opacity: 0; } }

@media(max-width: 540px) {
    .app-form-grid, .app-features-grid { grid-template-columns: 1fr; }
    .banner-input-group { flex-direction: column; }
    .banner-input-group button { width: 100%; }
    .app-card { padding: 24px; border-radius: var(--radius-large); }
}
</style>
</head>
<body>

<div class="app-header-wrapper">
    <div class="app-bar">
        <a href="./" class="app-brand">
            <div class="app-logo-badge">P</div>
            <div class="app-title-group">
                <div class="app-title">DAILYpaste</div>
                <div class="app-subtitle-tag">پلتفرم بومی ابری متون</div>
            </div>
        </a>
        <button class="icon-button ripple theme-toggle-btn" onclick="toggleTheme()" onmousedown="createRipple(event)" id="themeBtn" aria-label="تغییر پوسته شب و روز">
            <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
        </button>
    </div>
</div>

<div class="app-container">

<?php if($isExpiredOrNotFound): ?>
    <div class="app-card" style="text-align: center; padding: 40px 24px;">
        <div class="vault-avatar-icon" style="background: var(--error-container); color: var(--on-error-container); font-size: 32px; width: 72px; height: 72px;">⚠️</div>
        <h2 class="app-card-title" style="color: var(--on-error-container); margin-top: 8px;">پیوند منقضی یا حذف شده است</h2>
        <p class="app-card-subtitle" style="margin-bottom: 28px; max-width: 460px; margin-right: auto; margin-left: auto;">
            زمان انقضای تعیین‌شده برای این کپسول داده به پایان رسیده است، یا ممکن است یکبار مصرف بوده و توسط شخص دیگری بازدید شده باشد. داده‌ها به صورت کامل از روی سرور حذف شده‌اند.
        </p>
        <a href="./" style="text-decoration: none; display: block;">
            <button class="app-btn-filled ripple" onmousedown="createRipple(event)" style="margin: 0 auto; max-width: 280px;">🏠 بازگشت به صفحه اصلی</button>
        </a>
    </div>

<?php elseif(!$paste): ?>
    <div class="app-card">
        <h2 class="app-card-title">اشتراک‌گذاری امن متن</h2>
        <p class="app-card-subtitle">متون، یادداشت‌ها یا کدهای خود را به کپسول‌های ابری موقت و خودتخریبی تبدیل کنید.</p>

        <div class="input-box-wrapper">
            <!-- نوار ابزار جدید بالای ادیتور -->
            <div class="editor-toolbar-top">
                <button type="button" class="toolbar-btn active" id="dirRtlBtn" onclick="setEditorDirection('rtl')">راست‌چین (FA)</button>
                <button type="button" class="toolbar-btn" id="dirLtrBtn" onclick="setEditorDirection('ltr')">چپ‌چین (EN/Code)</button>
            </div>
            
            <div class="editor-container">
                <!-- سیستم شمارش خط کاملا بومی -->
                <div class="line-numbers" id="lineNumbers">1</div>
                <textarea id="text" class="app-textarea" placeholder="متن، یادداشت یا کدهای خود را اینجا بنویسید یا بچسبانید (Paste)..." oninput="handleEditorInput()" onscroll="syncEditorScroll()"></textarea>
            </div>
            
            <div class="editor-footer-bar">
                <div id="charCounter">حروف: ۰ | کلمات: ۰</div>
                <div class="text-actions-group">
                    <button id="tmpCopyBtn" class="text-link-btn ripple" onmousedown="createRipple(event)" onclick="copyRawText(this)">📋 کپی موقت</button>
                    <button class="text-link-btn ripple" onmousedown="createRipple(event)" onclick="clearText()" style="color: #ef4444;">🧹 پاکسازی</button>
                </div>
            </div>
        </div>
        
        <div class="app-form-grid">
            <div class="form-field-group">
                <label class="form-field-label">🔒 رمزگذاری سرتاسری (اختیاری)</label>
                <input type="password" id="password" class="app-input-field" placeholder="یک کلمه عبور برای قفل متن">
            </div>
            <div class="form-field-group">
                <label class="form-field-label">🕒 زمان حذف خودکار کپسول</label>
                <select id="expire" class="app-select-field">
                    <option value="300">5 دقیقه بعد</option>
                    <option value="3600">1 ساعت بعد</option>
                    <option value="84600" selected>1 روز بعد</option>
                    <option value="604800">1 هفته بعد</option>
                </select>
            </div>
        </div>

        <div class="app-switch-row ripple" onmousedown="createRipple(event)" onclick="toggleCheckbox('oneTime')">
            <input type="checkbox" id="oneTime" onclick="event.stopPropagation();">
            <span class="app-switch-label">⚠️ <b>سیستم یک بار مصرف:</b> بلافاصله بعد از اولین بازدید، متن برای همیشه حذف شود.</span>
        </div>

        <button class="app-btn-filled ripple" onmousedown="createRipple(event)" onclick="createLink()">🚀 ایجاد کپسول داده ابری</button>

        <div class="app-banner-success" id="resultBox">
            <div class="banner-title">✨ پیوند اشتراک‌گذاری با موفقیت تولید شد:</div>
            <div class="banner-input-group">
                <input type="text" id="resultLink" readonly>
                <button id="copyShareLinkBtn" class="app-btn-filled ripple" onmousedown="createRipple(event)" onclick="copyLink(this)" style="margin:0; width:auto; white-space:nowrap; padding: 0 20px;">📋 کپی پیوند</button>
            </div>
        </div>
    </div>

<?php else: ?>
    <div class="app-card">
        <div class="vault-container">
            <div id="vaultIcon" class="vault-avatar-icon">📄</div>
            <div><span id="vaultBadge" class="vault-status-badge"></span></div>
            <h2 class="app-card-title" id="pageTitle" style="margin-top:4px;">در حال ارزیابی...</h2>
            <p class="app-card-subtitle" id="pageDesc">سیستم در حال اعتبارسنجی پیوند و فراخوانی پارامترهاست.</p>
        </div>

        <!-- پیاده‌سازی تایمر به صورت کارت پیشرفت خطی متریال دیزاین -->
        <div class="vault-countdown-card-wrapper">
            <div class="vault-countdown-info">
                <span>⏱️ زمان باقی‌مانده کپسول:</span>
                <span id="countdownText" style="color: var(--primary); direction: ltr;">محاسبه...</span>
            </div>
            <div class="countdown-progress-bar-container">
                <div class="countdown-progress-fill" id="timerProgress"></div>
            </div>
        </div>

        <div id="passwordSection" class="vault-crypto-form" style="display: none;">
            <label class="form-field-label" style="font-size:13px; margin-bottom:12px; display:block;">🔑 این کپسول متنی قفل شده است؛ رمز عبور را وارد کنید:</label>
            <input type="password" id="decryptPassword" class="app-input-field" placeholder="کلمه عبور جهت رمزگشایی...">
            <button class="app-btn-filled ripple" onmousedown="createRipple(event)" onclick="decryptPaste()" style="margin-top:14px;">🔓 گشایش و رندر محتوای کپسول</button>
        </div>

        <div class="app-viewbox" id="viewbox"></div>

        <button class="app-btn-filled ripple" onmousedown="createRipple(event)" id="copyTextBtn" onclick="copyViewText(this)" style="display: none; margin-top: 20px;">📋 کپی تمام داده‌های متنی کپسول</button>
        
        <a href="./" style="text-decoration: none; display: block;">
            <button class="app-btn-tonal ripple" onmousedown="createRipple(event)">🏠 بازگشت به صفحه اصلی</button>
        </a>
    </div>
<script>
const dbContent = <?= json_encode($paste['content']) ?>;
const isEncrypted = <?= intval($paste['is_encrypted']) ?>;
const isOneTime = <?= intval($paste['one_time']) ?>;
const pasteId = "<?= htmlspecialchars($paste['id'], ENT_QUOTES, 'UTF-8') ?>";
const expireDurationTotal = <?= intval($paste['expire_duration'] ?? 84600) ?>;
const expireTimestamp = <?= intval($paste['expire']) ?>;
const serverTime = <?= time() ?>; 

// سیستم کاملاً بهینه‌شده شمارش معکوس و نوار پیشرفت زنده
let currentRemainingSeconds = expireTimestamp - serverTime;

function startCountdown() {
    const countdownEl = document.getElementById('countdownText');
    const progressFill = document.getElementById('timerProgress');
    if (!countdownEl) return;

    function updateTimerDisplay() {
        if (currentRemainingSeconds <= 0) {
            countdownEl.innerText = "منقضی شده است";
            if(progressFill) progressFill.style.width = "0%";
            clearInterval(timerInterval);
            setTimeout(() => { location.reload(); }, 1500);
            return;
        }

        const days = Math.floor(currentRemainingSeconds / 86400);
        const hours = Math.floor((currentRemainingSeconds % 86400) / 3600);
        const minutes = Math.floor((currentRemainingSeconds % 3600) / 60);
        const seconds = currentRemainingSeconds % 60;

        let displayString = "";
        if (days > 0) displayString += days + " روز و ";
        displayString += 
            String(hours).padStart(2, '0') + ":" + 
            String(minutes).padStart(2, '0') + ":" + 
            String(seconds).padStart(2, '0');

        countdownEl.innerText = displayString;

        // محاسبه و اعمال درصد نوار پیشرفت خطی بر مبنای کل زمان کپسول
        if(progressFill && expireDurationTotal > 0) {
            let percentage = (currentRemainingSeconds / expireDurationTotal) * 100;
            progressFill.style.width = Math.max(0, Math.min(100, percentage)) + "%";
        }

        currentRemainingSeconds--;
    }

    updateTimerDisplay();
    const timerInterval = setInterval(updateTimerDisplay, 1000);
}
</script>
<?php endif; ?>

    <div class="app-features-grid">
        <div class="feature-item-card">
            <h4>🛡️ حریم خصوصی Zero-Knowledge</h4>
            <p>رمزگذاری متون با الگوریتم بومی مرورگر (AES-GCM) انجام شده و کلید قفل هرگز به سرور فرستاده نمی‌شود؛ امنیت کامل کلاینت.</p>
        </div>
        <div class="feature-item-card">
            <h4>⏱️ پیوندهای خودتخریبی هوشمند</h4>
            <p>کپسول‌های متنی پس از اتمام زمان تعیین‌شده یا بلافاصله پس از اولین بازدید (سیستم یک‌بار مصرف) بدون بازگشت حذف می‌شوند.</p>
        </div>
    </div>

    <div class="app-footer-wrapper">
        <div class="footer-status-bar">
            <div class="status-dot"></div>
            <span class="status-text">تمامی سیستم‌ها پایدار و فعال هستند</span>
        </div>
        <div class="app-copyright">DAILYpaste PRO — SECURE CLOUD STORAGE</div>
    </div>
</div>

<script>
// استفاده از SVG های دقیق هاب اصلی
const sunIcon = '<svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>';
const moonIcon = '<svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>';

function toggleTheme(){
    document.body.classList.toggle('dark');
    const isDark = document.body.classList.contains('dark');
    document.getElementById('themeBtn').innerHTML = isDark ? sunIcon : moonIcon;
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
}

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

function toggleCheckbox(id) {
    const el = document.getElementById(id);
    if(el) el.checked = !el.checked;
}

// ابزارهای جدید بخش ادیتور متنی پیشرفته کلاینت
function setEditorDirection(dir) {
    const txt = document.getElementById('text');
    const rtlBtn = document.getElementById('dirRtlBtn');
    const ltrBtn = document.getElementById('dirLtrBtn');
    if(!txt) return;

    if(dir === 'ltr') {
        txt.classList.add('ltr-mode');
        ltrBtn.classList.add('active');
        rtlBtn.classList.remove('active');
    } else {
        txt.classList.remove('ltr-mode');
        rtlBtn.classList.add('active');
        ltrBtn.classList.remove('active');
    }
}

function handleEditorInput() {
    updateStats();
    updateLineNumbers();
}

function updateLineNumbers() {
    const textarea = document.getElementById('text');
    const lineNumbersEle = document.getElementById('lineNumbers');
    if(!textarea || !lineNumbersEle) return;

    const lines = textarea.value.split('\n');
    const lineCount = Math.max(1, lines.length);
    
    let lineNumbersHtml = '';
    for (let i = 1; i <= lineCount; i++) {
        lineNumbersHtml += i + '<br>';
    }
    lineNumbersEle.innerHTML = lineNumbersHtml;
}

function syncEditorScroll() {
    const textarea = document.getElementById('text');
    const lineNumbersEle = document.getElementById('lineNumbers');
    if(textarea && lineNumbersEle) {
        lineNumbersEle.scrollTop = textarea.scrollTop;
    }
}

function updateStats() {
    const text = document.getElementById('text').value;
    const chars = text.length;
    const words = text.trim() === '' ? 0 : text.trim().split(/\s+/).length;
    document.getElementById('charCounter').innerText = `حروف: ${chars.toLocaleString('fa-IR')} | کلمات: ${words.toLocaleString('fa-IR')}`;
}

function clearText() {
    document.getElementById('text').value = '';
    handleEditorInput();
    document.getElementById('resultBox').style.display = 'none';
}

function copyRawText(btnElement) {
    const text = document.getElementById('text').value;
    if(!text) return;
    navigator.clipboard.writeText(text).then(() => {
        const orig = btnElement.innerHTML;
        btnElement.innerHTML = '✅ کپی شد!';
        btnElement.classList.add('btn-success-active');
        setTimeout(() => { 
            btnElement.innerHTML = orig; 
            btnElement.classList.remove('btn-success-active');
        }, 2000);
    });
}

async function getKey(password){
    const enc = new TextEncoder();
    const material = await crypto.subtle.importKey("raw", enc.encode(password), "PBKDF2", false, ["deriveKey"]);
    return crypto.subtle.deriveKey(
        { name:"PBKDF2", salt:enc.encode("UltraPasteSalt"), iterations:100000, hash:"SHA-256" },
        material,
        { name:"AES-GCM", length:256 },
        false,
        ["encrypt","decrypt"]
    );
}

async function encrypt(text, password){
    const key = await getKey(password);
    const iv = crypto.getRandomValues(new Uint8Array(12));
    const encrypted = await crypto.subtle.encrypt({ name:"AES-GCM", iv }, key, new TextEncoder().encode(text));
    return JSON.stringify({ iv:Array.from(iv), data:Array.from(new Uint8Array(encrypted)) });
}

async function decrypt(data, password){
    const parsed = JSON.parse(data);
    const key = await getKey(password);
    const decrypted = await crypto.subtle.decrypt({ name:"AES-GCM", iv:new Uint8Array(parsed.iv) }, key, new Uint8Array(parsed.data));
    return new TextDecoder().decode(decrypted);
}

async function createLink() {
    const text = document.getElementById('text').value.trim();
    const password = document.getElementById('password').value.trim();
    const expire = document.getElementById('expire').value;
    const oneTime = document.getElementById('oneTime').checked ? 1 : 0;

    if(!text) return;

    document.getElementById('resultBox').style.display = 'none';
    let finalContent = text;
    let hasEnc = 0;

    if(password){
        finalContent = await encrypt(text, password);
        hasEnc = 1;
    }

    const response = await fetch('', {
        method:'POST',
        headers:{ 'Content-Type':'application/json' },
        body:JSON.stringify({ content:finalContent, is_encrypted:hasEnc, expire:expire, one_time:oneTime })
    });
    
    const result = await response.json();
    if(result.status){
        const link = location.origin + location.pathname + '?p=' + result.id;
        document.getElementById('resultBox').style.display = 'block';
        document.getElementById('resultLink').value = link;
        document.getElementById('resultBox').scrollIntoView({ behavior: 'smooth' });
    } else {
        alert(result.message);
    }
}

function copyLink(btnElement){
    navigator.clipboard.writeText(document.getElementById('resultLink').value).then(() => {
        const orig = btnElement.innerHTML;
        btnElement.innerHTML = '✅ لینک کپی شد!';
        btnElement.classList.add('btn-success-active');
        setTimeout(() => { 
            btnElement.innerHTML = orig; 
            btnElement.classList.remove('btn-success-active');
        }, 2000);
    });
}

function copyViewText(btnElement){
    navigator.clipboard.writeText(document.getElementById('viewbox').innerText).then(() => {
        const orig = btnElement.innerHTML;
        btnElement.innerHTML = '✅ محتوا کپی شد!';
        btnElement.classList.add('btn-success-active');
        setTimeout(() => { 
            btnElement.innerHTML = orig; 
            btnElement.classList.remove('btn-success-active');
        }, 2000);
    });
}

async function decryptPaste(){
    let password = document.getElementById('decryptPassword').value.trim();
    if(!password) return;
    try {
        const text = await decrypt(dbContent, password);
        showFinalText(text, "🔒 کپسول ابری با موفقیت رمزگشایی شد:");
        document.getElementById('vaultIcon').innerText = "🔓";
        document.getElementById('vaultBadge').className = "vault-status-badge status-open";
        document.getElementById('vaultBadge').innerText = "کپسول رمزگشایی شده";
        
        if(isOneTime === 1){
            fetch('?markViewed=' + pasteId);
        }
    } catch(e) {
        alert('رمز عبور نادرست است.');
    }
}

function showFinalText(text, statusDesc){
    const box = document.getElementById('viewbox');
    box.style.display = 'block';
    box.innerText = text;
    document.getElementById('copyTextBtn').style.display = 'flex';
    document.getElementById('passwordSection').style.display = 'none';
    document.getElementById('pageDesc').innerText = statusDesc;
}

window.onload = function(){
    const savedTheme = localStorage.getItem('theme');
    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    
    if(savedTheme === 'dark' || (!savedTheme && prefersDark)){
        document.body.classList.add('dark');
        document.getElementById('themeBtn').innerHTML = sunIcon;
    } else {
        document.body.classList.remove('dark');
        document.getElementById('themeBtn').innerHTML = moonIcon;
    }
    
    if(typeof isEncrypted !== 'undefined' && !<?= json_encode($isExpiredOrNotFound) ?>){
        const badge = document.getElementById('vaultBadge');
        startCountdown();
        
        if(isEncrypted === 1){
            badge.className = "vault-status-badge status-lock";
            badge.innerText = "قفل شده سرتاسری";
            document.getElementById('vaultIcon').innerText = "🔒";
            document.getElementById('pageTitle').innerText = "کپسول داده محافظت‌شده";
            document.getElementById('passwordSection').style.display = 'block';
            document.getElementById('pageDesc').innerText = "محتوای این پیوند به وسیله استاندارد کلاینت قفل شده و سرور امکان خواندن آن را ندارد.";
        } else {
            badge.className = "vault-status-badge status-open";
            badge.innerText = "بدون قفل (عمومی)";
            document.getElementById('vaultIcon').innerText = "📄";
            document.getElementById('pageTitle').innerText = "محتوای یادداشت ابری";
            showFinalText(dbContent, "پیوند عمومی دریافتی بدون قفل محلی است. محتوای ذخیره شده:");
            if(isOneTime === 1){
                fetch('?markViewed=' + pasteId);
            }
        }
    }
}
</script>
</body>
</html>