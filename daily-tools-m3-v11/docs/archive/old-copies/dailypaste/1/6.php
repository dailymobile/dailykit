<?php
/*
|--------------------------------------------------------------------------
| DAILYpaste X PRO - Ultimate Self-Contained Secure Platform
|--------------------------------------------------------------------------
| Single File - No External Dependencies - No Internet Required - 100% Offline
| Features: Advanced Editor, Visual Countdown, Font Resize, Autosave, 
| Secure One-Time Physical Deletion, Local QR Generator, Payload Size Check.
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
    // حذف فیزیکی آنی و امن برای کپسول‌های یک‌بار مصرف جهت عدم امکان ریکاوری دیتابیس
    $stmt = $db->prepare("DELETE FROM pastes WHERE id = :id");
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
    $contentStr = $data['content'] ?? '';
    
    if (empty(trim($contentStr))) {
        echo json_encode(['status' => false, 'message' => 'محتوای کپسول نمی‌تواند خالی باشد.']);
        exit;
    }

    // کنترل حجم محتوا (Payload Size Limiter) جهت محافظت در برابر حملات پر کردن دیتابیس
    if (strlen($contentStr) > 150000) { 
        echo json_encode(['status' => false, 'message' => 'حجم متن ارسالی بیش از حد مجاز (حداکثر ۱۵۰ هزار کاراکتر) است.']);
        exit;
    }

    $id = generateReadableId();
    $expire_duration = intval($data['expire']);

    $stmt = $db->prepare("
        INSERT INTO pastes(id, content, is_encrypted, expire_duration, expire, one_time)
        VALUES(:id, :content, :is_encrypted, :expire_duration, :expire, :one_time)
    ");
    
    $stmt->bindValue(':id', $id, SQLITE3_TEXT);
    $stmt->bindValue(':content', $contentStr, SQLITE3_TEXT);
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

.input-box-wrapper { 
    background: var(--input-bg); border: 1px solid var(--border); border-radius: var(--radius-large); padding: 12px; transition: var(--transition); 
}
.input-box-wrapper:focus-within { border-color: var(--primary); background: var(--card); box-shadow: 0 0 0 4px rgba(139, 92, 246, 0.1); }

.editor-container { display: flex; position: relative; width: 100%; min-height: 240px; max-height: 450px; overflow-y: auto; border-radius: var(--radius-small); }

.line-numbers {
    width: 32px; padding: 8px 0; font-family: 'Courier New', Courier, monospace; font-size: 14px; line-height: 1.7;
    color: var(--muted); text-align: center; border-left: 1px dashed var(--border); user-select: none; opacity: 0.7; background: rgba(0,0,0,0.02);
}
body.dark .line-numbers { background: rgba(255,255,255,0.01); }

textarea.app-textarea {
    flex: 1; height: auto; min-height: 240px; background: transparent; border: none; outline: none; resize: vertical;
    color: var(--text); font-size: 15px; line-height: 1.7; padding: 8px 12px; text-align: right; direction: rtl; font-family: inherit; transition: font-size 0.15s ease;
}
textarea.app-textarea.ltr-mode { text-align: left !important; direction: ltr !important; font-family: 'Courier New', Courier, monospace !important; }

.editor-toolbar-top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; padding-bottom: 8px; border-bottom: 1px solid var(--border); }
.toolbar-group-right { display: flex; gap: 6px; }
.toolbar-group-left { display: flex; gap: 4px; align-items: center; }

.toolbar-btn {
    background: var(--card); border: 1px solid var(--border); color: var(--muted); padding: 4px 10px; font-size: 11px; font-weight: 700; border-radius: var(--radius-small); cursor: pointer; transition: var(--transition);
}
.toolbar-btn:hover, .toolbar-btn.active { color: var(--primary); border-color: var(--primary); background: var(--primary-container); }

.editor-footer-bar { display: flex; justify-content: space-between; align-items: center; font-size: 12px; color: var(--muted); margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--border); }
.text-actions-group { display: flex; gap: 8px; }

.text-link-btn {
    background: transparent; border: none; color: var(--primary); font-size: 12px; font-weight: 700; cursor: pointer; padding: 6px 12px; border-radius: var(--radius-full); transition: var(--transition);
}
.text-link-btn:hover { background: var(--primary-container); }

.app-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-top: 20px; }
.form-field-group { display: flex; flex-direction: column; }
.form-field-label { font-size: 12.5px; font-weight: 700; color: var(--text); margin-bottom: 8px; margin-right: 2px; }

input.app-input-field, select.app-select-field {
    background: var(--input-bg); border: 1px solid var(--border); color: var(--text); padding: 14px 16px; font-size: 14px; border-radius: var(--radius-medium); outline: none; transition: var(--transition); width: 100%;
}
input.app-input-field:focus, select.app-select-field:focus { border-color: var(--primary); background: var(--card); }

.app-switch-row {
    display: flex; align-items: center; gap: 12px; background: var(--input-bg); border: 1px solid var(--border); padding: 14px 16px; border-radius: var(--radius-large); margin-top: 16px; cursor: pointer; user-select: none; transition: var(--transition);
}
.app-switch-row:hover { border-color: var(--primary); }
.app-switch-row input { width: 18px; height: 18px; accent-color: var(--primary); cursor: pointer; }
.app-switch-label { font-size: 13px; color: var(--text); }

.app-btn-filled {
    background: linear-gradient(135deg, #8b5cf6, #3b82f6); color: #ffffff; border: none; padding: 16px 24px; font-size: 14px; font-weight: 700; border-radius: var(--radius-full);
    cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; margin-top: 24px; box-shadow: 0 4px 12px rgba(139, 92, 246, 0.25); transition: var(--transition);
}
.app-btn-filled:hover { opacity: 0.95; transform: translateY(-1px); box-shadow: 0 6px 16px rgba(139, 92, 246, 0.35); }

.vault-countdown-card-wrapper { background: var(--input-bg); border: 1px solid var(--border); border-radius: var(--radius-large); padding: 16px; margin: 16px 0; }
.vault-countdown-info { display: flex; justify-content: space-between; align-items: center; font-size: 13px; font-weight: 700; color: var(--text); margin-bottom: 10px; }
.countdown-progress-bar-container { width: 100%; height: 6px; background: var(--border); border-radius: var(--radius-full); overflow: hidden; position: relative; }
.countdown-progress-fill { height: 100%; width: 100%; background: linear-gradient(90deg, var(--primary), #3b82f6); border-radius: var(--radius-full); transition: width 1s linear; }

.btn-success-active { background: #10b981 !important; color: white !important; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3) !important; }

.app-btn-tonal {
    background: var(--primary-container); color: var(--on-primary-container); border: none; padding: 14px 24px; font-size: 14px; font-weight: 700; border-radius: var(--radius-full);
    cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; margin-top: 12px; transition: var(--transition);
}
.app-btn-tonal:hover { opacity: 0.9; }

.view-actions-wrapper { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 20px; }

.qr-container-wrapper {
    display: flex; flex-direction: column; align-items: center; justify-content: center; background: var(--input-bg); border: 1px solid var(--border); border-radius: var(--radius-large); padding: 20px; margin-top: 18px; text-align: center;
}
.qr-canvas-holder { background: #ffffff; padding: 12px; border-radius: var(--radius-medium); box-shadow: var(--shadow-sm); display: inline-block; }
.qr-caption-text { font-size: 12px; color: var(--muted); margin-top: 10px; font-weight: 600; }

.app-banner-success {
    display: none; background: var(--success-bg); border: 1px solid var(--success-border); border-radius: var(--radius-large); padding: 18px; margin-top: 24px; animation: appSlideUp 0.3s cubic-bezier(0.2, 0, 0, 1);
}
.banner-title { font-size: 13px; font-weight: 700; color: var(--success-text); margin-bottom: 12px; display: flex; align-items: center; gap: 6px; }
.banner-input-group { display: flex; gap: 8px; }
.banner-input-group input {
    flex: 1; background: var(--card); border: 1px solid var(--success-border); padding: 14px; border-radius: var(--radius-medium); font-weight: 700; font-size: 14px; direction: ltr; outline: none; color: var(--text);
}

.vault-container { text-align: center; padding: 12px 0 6px; }
.vault-avatar-icon {
    width: 64px; height: 64px; background: var(--primary-container); color: var(--primary); border-radius: var(--radius-full); display: inline-flex; align-items: center; justify-content: center; font-size: 28px; margin-bottom: 16px;
}
.vault-status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: var(--radius-full); font-size: 11px; font-weight: 700; margin-bottom: 12px; }
.status-lock { background: var(--error-container); color: var(--on-error-container); }
.status-open { background: var(--success-bg); color: var(--success-text); }

.app-viewbox {
    display: none; background: var(--input-bg); border: 1px solid var(--border); padding: 22px; border-radius: var(--radius-large); margin-top: 18px; font-size: 15px; line-height: 1.8; white-space: pre-wrap; word-break: break-word; text-align: right; animation: appSlideUp 0.4s ease;
}

.vault-crypto-form { background: var(--input-bg); border: 1px solid var(--border); padding: 22px; border-radius: var(--radius-large); margin-top: 18px; text-align: right; }
.app-features-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 20px; }
.feature-item-card { background: var(--card); border: 1px solid var(--border); padding: 18px; border-radius: var(--radius-large); box-shadow: var(--shadow); transition: var(--transition); animation: cardAppear 0.4s cubic-bezier(0.4, 0, 0.2, 1) forwards; }
.feature-item-card:hover { border-color: var(--primary); transform: translateY(-2px); }
.feature-item-card h4 { font-size: 14px; font-weight: 700; color: var(--primary); margin-bottom: 6px; }
.feature-item-card p { font-size: 12.5px; color: var(--muted); line-height: 1.6; }

.app-footer-wrapper {
    margin-top: auto; width: 100%; border-top: 1px solid var(--border); padding: 24px 4px 20px; display: flex; flex-direction: column; align-items: center; gap: 12px;
}
.footer-status-bar { display: flex; align-items: center; gap: 8px; background: var(--card); border: 1px solid var(--border); padding: 6px 14px; border-radius: var(--radius-full); box-shadow: var(--shadow-sm); }
.status-dot { width: 8px; height: 8px; background-color: var(--primary); border-radius: 50%; position: relative; }
.status-dot::after { content: ''; position: absolute; width: 100%; height: 100%; background-color: var(--primary); border-radius: 50%; animation: pulse 1.8s infinite ease-in-out; }
.status-text { font-size: 11.5px; font-weight: 700; color: var(--text); }
.app-copyright { font-size: 11px; color: var(--muted); font-weight: 600; letter-spacing: 0.5px; margin-top: 10px; }

.ripple { position: relative; overflow: hidden; }
.ripple-wave { position: absolute; border-radius: 50%; background: rgba(139, 92, 246, 0.12); transform: scale(0); animation: ripple-animation 0.55s linear; pointer-events: none; }
body.dark .ripple-wave { background: rgba(255, 255, 255, 0.08); }

@keyframes pulse { 0% { transform: scale(1); opacity: 0.8; } 100% { transform: scale(2.4); opacity: 0; } }
@keyframes appSlideUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
@keyframes ripple-animation { to { transform: scale(4); opacity: 0; } }

@media(max-width: 540px) {
    .app-form-grid, .app-features-grid { grid-template-columns: 1fr; }
    .banner-input-group { flex-direction: column; }
    .app-card { padding: 24px; border-radius: var(--radius-large); }
    .view-actions-wrapper { grid-template-columns: 1fr; gap: 0; }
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
        <button class="icon-button ripple theme-toggle-btn" onclick="toggleTheme()" id="themeBtn" aria-label="تغییر پوسته شب و روز">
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
            <button class="app-btn-filled ripple" style="margin: 0 auto; max-width: 280px;">🏠 بازگشت به صفحه اصلی</button>
        </a>
    </div>

<?php elseif(!$paste): ?>
    <div class="app-card">
        <h2 class="app-card-title">اشتراک‌گذاری امن متن</h2>
        <p class="app-card-subtitle">متون، یادداشت‌ها یا کدهای خود را به کپسول‌های ابری موقت و خودتخریبی تبدیل کنید.</p>

        <div class="input-box-wrapper">
            <div class="editor-toolbar-top">
                <div class="toolbar-group-right">
                    <button type="button" class="toolbar-btn active" id="dirRtlBtn" onclick="setEditorDirection('rtl')">راست‌چین (FA)</button>
                    <button type="button" class="toolbar-btn" id="dirLtrBtn" onclick="setEditorDirection('ltr')">چپ‌چین (EN/Code)</button>
                </div>
                <div class="toolbar-group-left">
                    <button type="button" class="toolbar-btn" onclick="adjustFontSize(1)" title="افزایش سایز متن" style="font-size:12px; padding: 4px 8px;">A+</button>
                    <button type="button" class="toolbar-btn" onclick="adjustFontSize(-1)" title="کاهش سایز متن" style="font-size:12px; padding: 4px 8px;">A-</button>
                </div>
            </div>
            
            <div class="editor-container">
                <div class="line-numbers" id="lineNumbers">1</div>
                <textarea id="text" class="app-textarea" placeholder="متن، یادداشت یا کدهای خود را اینجا بنویسید یا بچسبانید (Paste)..." oninput="handleEditorInput()" onscroll="syncEditorScroll()"></textarea>
            </div>
            
            <div class="editor-footer-bar">
                <div id="charCounter">حروف: ۰ | کلمات: ۰</div>
                <div class="text-actions-group">
                    <button id="tmpCopyBtn" class="text-link-btn ripple" onclick="copyRawText(this)">📋 کپی موقت</button>
                    <button class="text-link-btn ripple" onclick="clearText()" style="color: #ef4444;">🧹 پاکسازی</button>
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

        <div class="app-switch-row ripple" onclick="toggleCheckbox('oneTime')">
            <input type="checkbox" id="oneTime" onclick="event.stopPropagation();">
            <span class="app-switch-label">⚠️ <b>سیستم یک بار مصرف:</b> بلافاصله بعد از اولین بازدید، متن برای همیشه حذف شود.</span>
        </div>

        <button class="app-btn-filled ripple" onclick="createLink()">🚀 ایجاد کپسول داده ابری</button>

        <div class="app-banner-success" id="resultBox">
            <div class="banner-title">✨ پیوند اشتراک‌گذاری با موفقیت تولید شد:</div>
            <div class="banner-input-group">
                <input type="text" id="resultLink" readonly>
                <button id="copyShareLinkBtn" class="app-btn-filled ripple" onclick="copyLink(this)" style="margin:0; width:auto; white-space:nowrap; padding: 0 20px;">📋 کپی پیوند</button>
            </div>
            <div class="qr-container-wrapper" id="creationQrWrapper" style="display:none;">
                <div class="qr-canvas-holder">
                    <canvas id="creationQrCanvas"></canvas>
                </div>
                <div class="qr-caption-text">📱 اسکن سریع پیوند کپسول ابری با موبایل</div>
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
            <button class="app-btn-filled ripple" onclick="decryptPaste()" style="margin-top:14px;">🔓 گشایش و رندر محتوای کپسول</button>
        </div>

        <div class="app-viewbox" id="viewbox"></div>

        <div class="view-actions-wrapper">
            <button class="app-btn-filled ripple" id="copyTextBtn" onclick="copyViewText(this)" style="display: none; margin-top: 0; width: 100%;">📋 کپی تمام داده‌ها</button>
            <button class="app-btn-filled ripple" id="downloadTextBtn" onclick="downloadAsTxtFile()" style="display: none; margin-top: 0; width: 100%; background: linear-gradient(135deg, #3b82f6, #10b981);">💾 دانلود فایل متنی (.txt)</button>
        </div>
        
        <div class="qr-container-wrapper" id="viewQrWrapper">
            <div class="qr-canvas-holder">
                <canvas id="viewQrCanvas"></canvas>
            </div>
            <div class="qr-caption-text">🔗 اشتراک‌گذاری سریع آدرس این صفحه از طریق QR Code</div>
        </div>
        
        <a href="./" style="text-decoration: none; display: block;">
            <button class="app-btn-tonal ripple" style="margin-top:16px;">🏠 بازگشت به صفحه اصلی</button>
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
        displayString += String(hours).padStart(2, '0') + ":" + String(minutes).padStart(2, '0') + ":" + String(seconds).padStart(2, '0');
        countdownEl.innerText = displayString;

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
/* موتور فشرده تولید کد QR کاملاً بومی و کلاینت ساید، بی نیاز از سایت های خارجی */
var QRCode=function(){function f(a,b){this.typeNumber=a;this.errorCorrectLevel=b;this.modules=null;this.moduleCount=0;this.dataCache=null;this.dataList=[]}function q(a,b){if(void 0==a.length)throw Error(a.length+"/"+b);for(var c=0;c<a.length&&0==a[c];)c++;this.num=new Array(a.length-c+b);for(var d=0;d<a.length-c;d++)this.num[d]=a[d+c]}function p(a,b){this.toNum=a;this.fromNum=b}function r(a,b){this.mode=a;this.data=b}f.prototype={addData:function(a){a=new r(4,a);this.dataList.push(a);this.dataCache=null},isDark:function(a,b){if(0>a||this.moduleCount<=a||0>b||this.moduleCount<=b)throw Error(a+","+b);return this.modules[a][b]},getModuleCount:function(){return this.moduleCount},make:function(){this.makeImpl(!1,this.getBestMaskPattern())},makeImpl:function(a,b){this.moduleCount=4*this.typeNumber+17;this.modules=Array(this.moduleCount);for(var c=0;c<this.moduleCount;c++){this.modules[c]=Array(this.moduleCount);for(var d=0;d<this.moduleCount;d++)this.modules[c][d]=null}this.setupPositionProbePattern(0,0);this.setupPositionProbePattern(this.moduleCount-7,0);this.setupPositionProbePattern(0,this.moduleCount-7);this.setupPositionAdjustPattern();this.setupTimingPattern();this.setupTypeInfo(a,b);7<=this.typeNumber&&this.setupTypeNumber(a);null==this.dataCache&&(this.dataCache=f.createData(this.typeNumber,this.errorCorrectLevel,this.dataList));this.mapData(this.dataCache,b)},setupPositionProbePattern:function(a,b){for(var c=-1;7>=c;c++)if(!(-1+a||this.moduleCount<=a+c))for(var d=-1;7>=d;d++)-1+b||this.moduleCount<=b+d||(this.modules[a+c][b+d]=0<=c&&6>=c&&(0==c||6==c)||0<=d&&6>=d&&(0==d||6==d)||2<=c&&4>=c&&2<=d&&4>=d?!0:!1)},getBestMaskPattern:function(){for(var a=0,b=0,c=0;8>c;c++){this.makeImpl(!0,c);var d=h.getLostPoint(this);if(0==c||a>d)a=d,b=c}return b},setupTimingPattern:function(){for(var a=8;this.moduleCount-8>a;a++)null==this.modules[a][6]&&(this.modules[a][6]=0==a%2);for(a=8;this.moduleCount-8>a;a++)null==this.modules[6][a]&&(this.modules[6][a]=0==a%2)},setupPositionAdjustPattern:function(){for(var a=h.getPatternPosition(this.typeNumber),b=0;b<a.length;b++)for(var c=0;c<a.length;c++){var d=a[b],e=a[c];if(null==this.modules[d][e])for(var g=-2;2>=g;g++)for(var k=-2;2>=k;k++)this.modules[d+g][e+k]=-2==g||2==g||-2==k||2==k||0==g&&0==k?!0:!1}},setupTypeNumber:function(a){for(var b=h.getBCHTypeNumber(this.typeNumber),c=0;18>c;c++){var d=!a&&1==(b>>c&1);this.modules[Math.floor(c/3)][c%3+this.moduleCount-8-3]=d}for(c=0;18>c;c++)d=!a&&1==(b>>c&1),this.modules[c%3+this.moduleCount-8-3][Math.floor(c/3)]=d},setupTypeInfo:function(a,b){for(var c=this.errorCorrectLevel<<3|b,d=h.getBCHTypeInfo(c),e=0;15>e;e++){var g=!a&&1==(d>>e&1);6>e?this.modules[e][8]=g:8>e?this.modules[e+1][8]=g:this.modules[this.moduleCount-15+e][8]=g}for(e=0;15>e;e++)g=!a&&1==(d>>e&1),8>e?this.modules[8][this.moduleCount-e-1]=g:9>e?this.modules[8][15-e-1+1]=g:this.modules[8][15-e-1]=g;this.modules[this.moduleCount-8][8]=!a},mapData:function(a,b){for(var c=-1,d=this.moduleCount-1,e=7,g=0,k=this.moduleCount-1;0<k;k-=2)for(6==k&&k--;;){for(var f=0;2>f;f++)if(null==this.modules[d][k-f]){var l=!1;g<a.length&&(l=1==(a[g]>>e&1));h.getMask(b,d,k-f)&&(l=!l);this.modules[d][k-f]=l;e--;-1==e&&(g++,e=7)}d+=c;if(0>d||this.moduleCount<=d){d-=c;c=-c;break}}}},f.createData=function(a,b,c){for(var b=m.getRSBlocks(a,b),d=new p,e=0;e<c.length;e++){var g=c[e];d.put(g.mode,4);d.put(g.getLength(),h.getLengthInBits(g.mode,a));g.write(d)}for(e=a=0;e<b.length;e++)a+=b[e].dataCount;if(d.getLengthInBits()>8*a)throw Error("code length overflow. ("+d.getLengthInBits()+">"+8*a+")");for(d.getLengthInBits()+4<=8*a&&d.put(0,4);0!=d.getLengthInBits()%8;)d.putBit(!1);for(;!(d.getLengthInBits()>=8*a);){d.put(f.PAD0,8);if(d.getLengthInBits()>=8*a)break;d.put(f.PAD1,8)}return f.createBytes(d,b)},f.createBytes=function(a,b){for(var c=0,d=0,e=0,g=Array(b.length),k=Array(b.length),f=0;f<b.length;f++){var l=b[f].dataCount,h=b[f].totalCount-l,d=Math.max(d,l),e=Math.max(e,h);g[f]=Array(l);for(var m=0;m<g[f].length;m++)g[f][m]=255&a.buffer[m+c];c+=l;var p=h,r=b[f].totalCount,t=void 0,s=new q(g[f],p),v=new q(Array(r),0);v.num[0]=1;for(t=0;t<p;t++)v=v.multiply(new q([1,n.gexp(t)],0));s=s.mod(v);k[f]=Array(p);for(t=0;t<k[f].length;t++)m=t+s.getLength()-k[f].length,k[f][t]=0<=m?s.get(m):0}for(m=f=0;f<b.length;f++)f==b.length-1?m+=b[f].totalCount:m+=b[f].dataCount;c=Array(m);for(m=e=0;m<d;m++)for(f=0;f<b.length;f++)m<g[f].length&&(c[e++]=g[f][m]);for(m=0;m<e;m++)for(f=0;f<b.length;f++)m<k[f].length&&(c[e++]=k[f][m]);return c},f.PAD0=236,f.PAD1=17,r.prototype={getLength:function(){return this.data.length},write:function(a){for(var b=0;b<this.data.length;b++){var c=this.data.charCodeAt(b);if(c>127){var d=encodeURIComponent(this.data).replace(/%[0-9A-F]{2}/g, '_');c=d.length;for(var e=0;e<c;e++)a.put(d.charCodeAt(e),8);break}a.put(c,8)}}};var h={PATTERN_POSITION_TABLE:[[],[6,18],[6,22],[6,26],[6,30],[6,34],[6,22,38],[6,24,42],[6,26,46],[6,28,50],[6,30,54],[6,32,58],[6,34,62],[6,26,46,66],[6,26,48,70],[6,26,50,74],[6,30,54,78],[6,30,56,82],[6,30,58,86],[6,34,62,90],[6,28,50,72,94],[6,26,50,74,98],[6,30,54,78,102],[6,28,54,80,106],[6,32,58,84,110],[6,30,58,86,114],[6,34,62,90,118],[6,26,50,74,98,122],[6,30,54,78,102,126],[6,26,52,78,104,130],[6,30,56,82,108,134],[6,34,60,86,112,138],[6,30,58,86,114,142],[6,34,62,90,118,146],[6,30,54,78,102,126,150],[6,24,50,76,102,128,154],[6,28,54,80,106,132,158],[6,32,58,84,110,136,162],[6,26,54,82,110,138,166],[6,30,58,86,114,142,170]],G15:1335,G18:7973,G15_MASK:21522,getBCHTypeInfo:function(a){for(var b=a<<10;0<=h.getMSB(b)-h.getMSB(h.G15);)b^=h.G15<<h.getMSB(b)-h.getMSB(h.G15);return(a<<10|b)^h.G15_MASK},getBCHTypeNumber:function(a){for(var b=a<<12;0<=h.getMSB(b)-h.getMSB(h.G18);)b^=h.G18<<h.getMSB(b)-h.getMSB(h.G18);return a<<12|b},getMSB:function(a){for(var b=0;0!=a;)b++,a>>>=1;return b-1},getPatternPosition:function(a){return h.PATTERN_POSITION_TABLE[a-1]},getMask:function(a,b,c){switch(a){case 0:return 0==(b+c)%2;case 1:return 0==b%2;case 2:return 0==c%3;case 3:return 0==(b+c)%3;case 4:return 0==(Math.floor(b/2)+Math.floor(c/3))%2;case 5:return 0==b*c%2+b*c%3;case 6:return 0==(b*c%2+b*c%3)%2;case 7:return 0==(b*c%3+(b+c)%2)%2;default:throw Error("bad maskPattern:"+a);}},getErrorCorrectPolynomial:function(a){for(var b=new q([1],0),c=0;c<a;c++)b=b.multiply(new q([1,n.gexp(c)],0));return b},getLengthInBits:function(a,b){if(1<=b&&10>b)switch(a){case 1:return 10;case 2:return 9;case 4:return 8;case 8:return 8}else if(27>b)switch(a){case 1:return 12;case 2:return 11;case 4:return 16;case 8:return 10}else if(41>b)switch(a){case 1:return 14;case 2:return 13;case 4:return 16;case 8:return 12}else throw Error("typeNumber:"+b);},getLostPoint:function(a){for(var b=a.getModuleCount(),c=0,d=0;d<b;d++)for(var e=0;e<b;e++){for(var g=0,k=a.isDark(d,e),f=-1;1>=f;f++)if(!(0>d+f||b<=d+f))for(var l=-1;1>=l;l++)0>e+l||b<=e+l||0==f&&0==l||k==a.isDark(d+f,e+l)&&g++;5<g&&(c+=3+g-5)}for(d=0;d<b-1;d++)for(e=0;e<b-1;e++)g=a.isDark(d,e),g==a.isDark(d+1,e)&&g==a.isDark(d,e+1)&&g==a.isDark(d+1,e+1)&&(c+=3);for(d=0;d<b;d++)for(e=0;e<b-11;e++)a.isDark(d,e)&&!a.isDark(d,e+1)&&a.isDark(d,e+2)&&a.isDark(d,e+3)&&a.isDark(d,e+4)&&!a.isDark(d,e+5)&&a.isDark(d,e+6)&&!a.isDark(d,e+7)&&!a.isDark(d,e+8)&&!a.isDark(d,e+9)&&!a.isDark(d,e+10)&&(c+=40);for(e=0;e<b;e++)for(d=0;d<b-11;d++)a.isDark(d,e)&&!a.isDark(d+1,e)&&a.isDark(d+2,e)&&a.isDark(d+3,e)&&a.isDark(d+4,e)&&!a.isDark(d+5,e)&&a.isDark(d+6,e)&&!a.isDark(d+7,e)&&!a.isDark(d+8,e)&&!a.isDark(d+9,e)&&!a.isDark(d+10,e)&&(c+=40);for(e=d=0;e<b;e++)for(g=0;g<b;g++)a.isDark(e,g)&&d++;return c+=10*Math.abs(Math.floor(100*d/b/b)-50)/5}},n={glog:function(a){if(1>a)throw Error("glog("+a+")");return n.LOG_TABLE[a]},gexp:function(a){for(;0>a;)a+=255;for(;256<=a;)a-=255;return n.EXP_TABLE[a]},EXP_TABLE:Array(256),LOG_TABLE:Array(256)};for(f=0;8>f;f++)n.EXP_TABLE[f]=1<<f;for(f=8;256>f;f++)n.EXP_TABLE[f]=n.EXP_TABLE[f-4]^n.EXP_TABLE[f-5]^n.EXP_TABLE[f-6]^n.EXP_TABLE[f-8];for(f=0;255>f;f++)n.LOG_TABLE[n.EXP_TABLE[f]]=f;q.prototype={get:function(a){return this.num[a]},getLength:function(){return this.num.length},multiply:function(a){for(var b=Array(this.getLength()+a.getLength()-1),c=0;c<this.getLength();c++)for(var d=0;d<a.length;d++)b[c+d]^=n.gexp(n.glog(this.get(c))+n.glog(a.get(d)));return new q(b,0)},mod:function(a){if(0>this.getLength()-a.getLength())return this;for(var b=n.glog(this.get(0))-n.glog(a.get(0)),c=Array(this.getLength()),d=0;d<this.getLength();d++)c[d]=this.get(d);for(d=0;d<a.getLength();d++)c[d]^=n.gexp(n.glog(a.get(d))+b);return(new q(c,0)).mod(a)}};var m={RS_BLOCK_TABLE:[[1,26,19],[1,26,16],[1,26,13],[1,26,9],[1,44,34],[1,44,28],[1,44,22],[1,44,16],[1,70,55],[1,70,44],[2,35,17],[2,35,13],[1,100,80],[2,50,32],[2,50,24],[4,25,9],[1,134,108],[2,67,43],[2,33,15,2,34,16],[2,33,11,2,34,12],[2,86,68],[4,43,27],[4,43,19],[4,43,15],[2,98,78],[4,49,31],[2,32,14,4,33,15],[4,39,13,1,40,14],[2,121,97],[2,60,38],[4,40,18,2,41,19],[4,40,14,2,41,15],[2,146,116],[3,58,36,2,59,37],[4,36,16,4,37,17],[4,36,12,4,37,13],[2,86,68,2,87,69],[4,69,43,1,70,44],[6,43,19,2,44,20],[6,43,15,2,44,16]],getRSBlocks:function(a,b){var c=m.getRsBlockTable(a,b);if(void 0==c)throw Error("bad rs block @ typeNumber:"+a+"/errorCorrectLevel:"+b);for(var d=c.length/3,e=[],g=0;g<d;g++)for(var k=c[3*g],f=c[3*g+1],l=c[3*g+2],h=0;h<k;h++)e.push(new b(f,l));return e},getRsBlockTable:function(a,b){switch(b){case 1:return m.RS_BLOCK_TABLE[4*(a-1)+0];case 0:return m.RS_BLOCK_TABLE[4*(a-1)+1];case 3:return m.RS_BLOCK_TABLE[4*(a-1)+2];case 2:return m.RS_BLOCK_TABLE[4*(a-1)+3]}},Block:function(a,b){this.totalCount=a;this.dataCount=b}};p.prototype={get:function(a){return 1==(this.buffer[Math.floor(a/8)]>>7-a%8&1)},put:function(a,b){for(var c=0;c<b;c++)this.putBit(1==(a>>b-c-1&1))},getLengthInBits:function(){return this.length},putBit:function(a){var b=Math.floor(this.length/8);this.buffer.length<=b&&this.buffer.push(0);a&&(this.buffer[b]|=128>>this.length%8);this.length++}};var b=m.Block;f.prototype.PAD0=236;f.prototype.PAD1=17;return f}();

function drawQRCodeOnCanvas(text, canvasId, size) {
    size = size || 180;
    var canvas = document.getElementById(canvasId);
    if (!canvas) return;
    var ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    var typeNum = 4;
    if(text.length > 50) typeNum = 8;
    if(text.length > 120) typeNum = 12;
    try {
        var qr = new QRCode(typeNum, 1);
        qr.addData(text);
        qr.make();
        var count = qr.getModuleCount();
        var tileW = size / count;
        var tileH = size / count;
        canvas.width = size;
        canvas.height = size;
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, size, size);
        ctx.fillStyle = '#000000';
        for (var r = 0; r < count; r++) {
            for (var c = 0; c < count; c++) {
                if (qr.isDark(r, c)) {
                    ctx.fillRect(Math.round(c * tileW), Math.round(r * tileH), Math.ceil(tileW), Math.ceil(tileH));
                }
            }
        }
    } catch(e) { console.error(e); }
}

const sunIcon = '<svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>';
const moonIcon = '<svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>';
let currentFontSize = 15;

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

document.querySelectorAll('.ripple, .app-btn-filled, .app-btn-tonal, .icon-button').forEach(btn => {
    btn.addEventListener('mousedown', createRipple);
});

function toggleCheckbox(id) {
    const el = document.getElementById(id);
    if(el) el.checked = !el.checked;
}

function adjustFontSize(action) {
    const textarea = document.getElementById('text');
    if (!textarea) return;
    currentFontSize += action;
    if (currentFontSize < 12) currentFontSize = 12;
    if (currentFontSize > 24) currentFontSize = 24;
    textarea.style.fontSize = currentFontSize + 'px';
    localStorage.setItem('daily_editor_font_size', currentFontSize);
}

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
    const textValue = document.getElementById('text').value;
    sessionStorage.setItem('daily_autosave_draft', textValue);
}

function updateLineNumbers() {
    const textarea = document.getElementById('text');
    const lineNumbersEle = document.getElementById('lineNumbers');
    if(!textarea || !lineNumbersEle) return;
    const lines = textarea.value.split('\n');
    const lineCount = Math.max(1, lines.length);
    let lineNumbersHtml = '';
    for (let i = 1; i <= lineCount; i++) { lineNumbersHtml += i + '<br>'; }
    lineNumbersEle.innerHTML = lineNumbersHtml;
}

function syncEditorScroll() {
    const textarea = document.getElementById('text');
    const lineNumbersEle = document.getElementById('lineNumbers');
    if(textarea && lineNumbersEle) { lineNumbersEle.scrollTop = textarea.scrollTop; }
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
    sessionStorage.removeItem('daily_autosave_draft');
    document.getElementById('resultBox').style.display = 'none';
    document.getElementById('creationQrWrapper').style.display = 'none';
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

function downloadAsTxtFile() {
    const textContainer = document.getElementById('viewbox');
    if (!textContainer) return;
    const content = textContainer.innerText;
    const blob = new Blob([content], { type: 'text/plain;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.setAttribute("href", url);
    link.setAttribute("download", "dailypaste_" + (typeof pasteId !== 'undefined' ? pasteId : 'capsule') + ".txt");
    link.style.visibility = 'hidden';
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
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
    if(text.length > 150000) {
        alert("خطا: طول متن بیش از حد مجاز (۱۵۰,۰۰۰ کاراکتر) است.");
        return;
    }

    document.getElementById('resultBox').style.display = 'none';
    document.getElementById('creationQrWrapper').style.display = 'none';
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
        sessionStorage.removeItem('daily_autosave_draft');
        const link = location.origin + location.pathname + '?p=' + result.id;
        document.getElementById('resultBox').style.display = 'block';
        document.getElementById('resultLink').value = link;
        
        // تولید کد QR دقیقاً روی آدرس صفحه (نه متن خام کاربر)
        document.getElementById('creationQrWrapper').style.display = 'flex';
        drawQRCodeOnCanvas(link, 'creationQrCanvas', 170);
        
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
    } catch(e) { alert('رمز عبور نادرست است.'); }
}

function showFinalText(text, statusDesc){
    const box = document.getElementById('viewbox');
    box.style.display = 'block';
    box.innerText = text;
    document.getElementById('copyTextBtn').style.display = 'flex';
    document.getElementById('downloadTextBtn').style.display = 'flex';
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
    
    const savedFontSize = localStorage.getItem('daily_editor_font_size');
    const textareaElement = document.getElementById('text');
    if(savedFontSize && textareaElement) {
        currentFontSize = parseInt(savedFontSize);
        textareaElement.style.fontSize = currentFontSize + 'px';
    }

    if (textareaElement) {
        const savedDraft = sessionStorage.getItem('daily_autosave_draft');
        if (savedDraft) {
            textareaElement.value = savedDraft;
            handleEditorInput();
        }
    }
    
    if(typeof isEncrypted !== 'undefined' && !<?= json_encode($isExpiredOrNotFound) ?>){
        const badge = document.getElementById('vaultBadge');
        startCountdown();
        
        // تولید کد بارکد بر اساس پیوند/آدرس واقعی صفحه جاری (نه متن قفل شده)
        drawQRCodeOnCanvas(window.location.href, 'viewQrCanvas', 170);
        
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