<?php
/*
|--------------------------------------------------------------------------
| DAILYfile Pro - Scalable & Secure File Sharing Service
|--------------------------------------------------------------------------
| High Performance Edition - Zero Blocking & Accurate Progress
|--------------------------------------------------------------------------
*/

set_time_limit(300); 
ini_set('memory_limit', '128M'); 
ini_set('upload_max_filesize', '200M');
ini_set('post_max_size', '200M');
error_reporting(0);

function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    $bytes = max($bytes, 0);
    $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
    $pow = min($pow, count($units) - 1);
    $bytes /= pow(1024, $pow);
    return round($bytes, $precision) . ' ' . $units[$pow];
}

if (!class_exists('SQLite3')) {
    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    exit('<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>نیاز به فعال‌سازی SQLite</title><body style="font-family:Tahoma,Arial,sans-serif;background:#f5f7fb;padding:40px;line-height:2"><main style="max-width:650px;margin:auto;background:#fff;padding:28px;border-radius:18px"><h2>ماژول SQLite در PHP فعال نیست</h2><p>برای اجرای این سرویس، افزونه <b>SQLite3</b> را از بخش Select PHP Version یا PHP Extensions در هاست فعال کنید و سپس صفحه را دوباره باز کنید.</p></main></body></html>');
}
$db = new SQLite3('database.db');
$db->busyTimeout(3000); 

$db->exec("PRAGMA journal_mode=WAL;"); 
$db->exec("PRAGMA synchronous=NORMAL;"); 

$storage_dir = __DIR__ . '/storage';
if (!is_dir($storage_dir)) {
    mkdir($storage_dir, 0755, true);
    file_put_contents($storage_dir . '/.htaccess', "Deny from all");
    file_put_contents($storage_dir . '/index.php', "<?php exit;");
}

$db->exec("
CREATE TABLE IF NOT EXISTS files (
    id TEXT PRIMARY KEY,
    filename TEXT,
    mime TEXT,
    filepath TEXT,
    expire INTEGER,
    one_time INTEGER DEFAULT 0,
    viewed INTEGER DEFAULT 0,
    password TEXT DEFAULT NULL,
    reported INTEGER DEFAULT 0
)
");

// ایجاد ایندکس برای جستجوی سریع در دیتابیس
$db->exec("CREATE INDEX IF NOT EXISTS idx_expire ON files(expire)");

// پاکسازی زباله‌ها فقط در زمان لود صفحه (بدون تداخل در سرعت آپلود)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $columns = [];
    $result = $db->query("PRAGMA table_info(files)");
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $columns[] = $row['name'];
    }
    if (!in_array('password', $columns)) {
        @$db->exec("ALTER TABLE files ADD COLUMN password TEXT DEFAULT NULL");
        @$db->exec("ALTER TABLE files ADD COLUMN reported INTEGER DEFAULT 0");
    }

    if (rand(1, 10) === 1) {
        $timeNow = time();
        $expiredFiles = $db->query("SELECT id, filepath FROM files WHERE expire < " . $timeNow);
        while ($row = $expiredFiles->fetchArray(SQLITE3_ASSOC)) {
            if (file_exists($row['filepath'])) {
                @unlink($row['filepath']);
            }
        }
        $db->exec("DELETE FROM files WHERE expire < " . $timeNow);
    }
}

// تولید آیدی سریع بدون قفل کردن سرور برای آنتروپی
function randomId($length=12){
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    $str = '';
    for($i=0; $i<$length; $i++){
        $str .= $chars[mt_rand(0, 61)];
    }
    return $str;
}

// هندل کردن ثبت گزارش تخلف
if(isset($_POST['report_file_id'])) {
    $rep_id = $_POST['report_file_id'];
    $stmt = $db->prepare("UPDATE files SET reported = 1 WHERE id = :id");
    $stmt->bindValue(':id', $rep_id, SQLITE3_TEXT);
    $stmt->execute();
    header("Location: ?f=" . $rep_id . "&reported=1");
    exit;
}

// هندل کردن دانلود
if(isset($_GET['download'])){
    $stmt = $db->prepare("SELECT * FROM files WHERE id = :id");
    $stmt->bindValue(':id', $_GET['download'], SQLITE3_TEXT);
    $file = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

    if($file && !($file['expire'] < time()) && !($file['one_time'] == 1 && $file['viewed'] >= 1) && file_exists($file['filepath'])){
        
        if(!empty($file['password'])) {
            if(!isset($_POST['dl_password']) || !password_verify($_POST['dl_password'], $file['password'])) {
                die("<h2 style='font-family:sans-serif; text-align:center; color:#ef4444; margin-top:50px;'>رمز عبور وارد شده اشتباه است یا دسترسی غیرمجاز می‌باشد.</h2><div style='text-align:center;'><a href='./?f={$file['id']}'>بازگشت</a></div>");
            }
        }

        $upStmt = $db->prepare("UPDATE files SET viewed = viewed + 1 WHERE id = :id");
        $upStmt->bindValue(':id', $file['id'], SQLITE3_TEXT);
        $upStmt->execute();

        if(session_id()) session_write_close();
        if($db) $db->close();

        @ini_set('output_buffering', 'Off');
        @ini_set('zlib.output_compression', 'Off');
        @ini_set('max_execution_time', 0);
        if (function_exists('apache_setenv')) {
            @apache_setenv('no-gzip', '1');
        }

        header('X-Content-Type-Options: nosniff');
        header('Content-Description: File Transfer');
        header('Content-Type: ' . $file['mime']);
        header('Content-Disposition: attachment; filename="' . basename($file['filename']) . '"');
        header('Expires: 0');
        header('Cache-Control: private, no-transform, no-store, must-revalidate');
        header('Pragma: no-cache');
        header('Content-Length: ' . filesize($file['filepath']));
        header('Accept-Ranges: bytes');
        
        while (ob_get_level()) { @ob_end_clean(); }
        
        $filepath = $file['filepath'];
        $fp = @fopen($filepath, 'rb');
        if ($fp) {
            $chunkSize = 8192; 
            while (!feof($fp) && connection_status() == 0) {
                echo fread($fp, $chunkSize);
                @ob_flush();
                @flush();
            }
            fclose($fp);
        }
        
        if($file['one_time'] == 1) {
            @unlink($filepath);
        }
        exit;
    }
}

// هندل کردن آپلود
if($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['report_file_id'])){
    header('Content-Type: application/json');
    
    if(!empty($_POST['website_hp'])) {
        echo json_encode(['status' => false, 'error' => 'درخواست مسدود شد. فعالیت ربات تشخیص داده شد.']);
        exit;
    }
    
    try {
        $id = randomId();
        $expire = time() + intval($_POST['expire']);
        $one_time = isset($_POST['one_time']) ? 1 : 0;
        $password = !empty($_POST['file_password']) ? password_hash($_POST['file_password'], PASSWORD_BCRYPT, ['cost' => 8]) : null;
        
        $filename = '';
        $mime = '';
        $filepath = $storage_dir . '/' . $id . '.dat'; 
        $upload_success = false;
        
        if(isset($_FILES['uploaded_file']) && $_FILES['uploaded_file']['error'] === UPLOAD_ERR_OK){
            $filename = $_FILES['uploaded_file']['name'];
            $mime = $_FILES['uploaded_file']['type'];
            if(move_uploaded_file($_FILES['uploaded_file']['tmp_name'], $filepath)) {
                $upload_success = true;
            }
        } 
        elseif(isset($_POST['upload_url'])){
            $url = trim($_POST['upload_url']);
            
            if(!filter_var($url, FILTER_VALIDATE_URL)){
                echo json_encode(['status' => false, 'error' => 'لینک وارد شده نامعتبر است.']);
                exit;
            }
            
            if(!function_exists('curl_init')) {
                echo json_encode(['status' => false, 'error' => 'افزونه cURL روی سرور فعال نیست.']);
                exit;
            }

            $ch = curl_init();
            $fp = fopen($filepath, 'w+'); 
            
            $header_filename = '';
            $header_mime = '';
            
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_FILE, $fp); 
            @curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true); 
            curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false); 
            curl_setopt($ch, CURLOPT_TIMEOUT, 300);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 30);
            
            curl_setopt($ch, CURLOPT_HEADERFUNCTION, function($curl, $header) use (&$header_filename, &$header_mime) {
                $len = strlen($header);
                $header_parts = explode(':', $header, 2);
                if (count($header_parts) == 2) {
                    $name = strtolower(trim($header_parts[0]));
                    $value = trim($header_parts[1]);
                    if ($name === 'content-disposition') {
                        if (preg_match('/filename\*=UTF-8\'\'([\w%\-\.]+)/i', $value, $matches)) {
                            $header_filename = urldecode($matches[1]);
                        } elseif (preg_match('/filename="([^"]+)"/i', $value, $matches)) {
                            $header_filename = $matches[1];
                        } elseif (preg_match('/filename=([^;\r\n]+)/i', $value, $matches)) {
                            $header_filename = trim($matches[1], "\"' ");
                        }
                    }
                    if ($name === 'content-type') {
                        $header_mime = preg_split('/[;]/', $value)[0];
                    }
                }
                return $len;
            });
            
            curl_exec($ch);
            $curl_err = curl_error($ch); 
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            fclose($fp);
            
            clearstatcache(); 
            
            if($http_code >= 200 && $http_code < 400 && filesize($filepath) > 0){
                $upload_success = true;
                $filename = $header_filename;
                
                if(empty($filename)) {
                    $clean_url = parse_url($url, PHP_URL_PATH);
                    $filename = urldecode(basename($clean_url));
                }
                if(empty($filename) || $filename == '/' || $filename == '\\') {
                    $filename = 'downloaded_file_' . time();
                }
                
                $mime = trim($header_mime);
                if(empty($mime) || $mime == 'application/octet-stream') {
                    if(class_exists('finfo')) {
                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $detected_mime = $finfo->file($filepath);
                        if ($detected_mime) $mime = $detected_mime;
                    }
                    if(empty($mime)) $mime = 'application/octet-stream';
                }

                $original_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

                if($original_ext === 'apk' || $mime === 'application/vnd.android.package-archive') {
                    $mime = 'application/vnd.android.package-archive';
                    if($original_ext !== 'apk') {
                        $filename = rtrim($filename, '.') . '.apk';
                    }
                }
            } else {
                @unlink($filepath);
                $error_detail = !empty($curl_err) ? $curl_err : "کد HTTP سرور مبدا: $http_code";
                echo json_encode(['status' => false, 'error' => 'خطا در دریافت فایل از لینک. ' . $error_detail]);
                exit;
            }
        } else {
            echo json_encode(['status' => false, 'error' => 'لطفاً یک فایل انتخاب کنید یا لینک معتبر وارد نمایید.']);
            exit;
        }

        if($upload_success){
            $stmt = $db->prepare("
                INSERT INTO files(id, filename, mime, filepath, expire, one_time, password, reported)
                VALUES(:id, :filename, :mime, :filepath, :expire, :one_time, :password, 0)
            ");
            $stmt->bindValue(':id', $id, SQLITE3_TEXT);
            $stmt->bindValue(':filename', $filename, SQLITE3_TEXT);
            $stmt->bindValue(':mime', $mime, SQLITE3_TEXT);
            $stmt->bindValue(':filepath', $filepath, SQLITE3_TEXT);
            $stmt->bindValue(':expire', $expire, SQLITE3_INTEGER);
            $stmt->bindValue(':one_time', $one_time, SQLITE3_INTEGER);
            $stmt->bindValue(':password', $password, $password ? SQLITE3_TEXT : SQLITE3_NULL);
            $stmt->execute();

            $uploaded_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[SCRIPT_NAME]?f=$id";
            
            echo json_encode(['status' => true, 'link' => $uploaded_link]);
        } else {
            @unlink($filepath);
            echo json_encode(['status' => false, 'error' => 'خطا در ذخیره‌سازی داده‌های فایل در سرور.']);
        }

    } catch (Exception $e) {
        echo json_encode(['status' => false, 'error' => 'خطای سیستمی رخ داد.']);
    }
    exit;
}

$file = null;
$isExpiredOrNotFound = false;

if(isset($_GET['f'])){
    $stmt = $db->prepare("SELECT * FROM files WHERE id = :id");
    $stmt->bindValue(':id', $_GET['f'], SQLITE3_TEXT);
    $file = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

    if(!$file || $file['expire'] < time() || ($file['one_time'] == 1 && $file['viewed'] >= 1) || !file_exists($file['filepath'])){
        $isExpiredOrNotFound = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>دیلی فایل پرو | اشتراک گذاری امن و فوری فایل</title>
<style>
:root {
    --bg: #f3f4f6;
    --card: #ffffff;
    --input-bg: #f9fafb;
    --text: #111827;
    --muted: #6b7280;
    --border: #e5e7eb;
    
    --primary: #10b981;
    --primary-hover: #059669;
    --primary-container: rgba(16, 185, 129, 0.1);
    --on-primary-container: #065f46;
    
    --success-bg: #f0fdf4; --success-border: #bbf7d0; --success-text: #166534;
    --error-container: #fee2e2; --on-error-container: #991b1b;
    
    --radius-small: 8px; --radius-medium: 12px; --radius-large: 16px; --radius-extra-large: 24px; --radius-full: 100px;
    
    --shadow-sm: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
    --shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
    --shadow-hover: 0 20px 25px -5px rgba(16, 185, 129, 0.1), 0 10px 10px -5px rgba(16, 185, 129, 0.04);
    
    --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

body.dark {
    --bg: #0b0f19;
    --card: #151f32;
    --input-bg: #1e293b;
    --text: #f9fafb;
    --muted: #94a3b8;
    --border: #26334d;
    
    --primary: #10b981;
    --primary-container: rgba(16, 185, 129, 0.2);
    --on-primary-container: #6ee7b7;
    
    --success-bg: rgba(22, 101, 52, 0.2); --success-border: #16a34a; --success-text: #4ade80;
    --error-container: rgba(153, 27, 27, 0.2); --on-error-container: #fca5a5;
    
    --shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4);
    --shadow-hover: 0 20px 25px -5px rgba(16, 185, 129, 0.15);
}

* { margin: 0; padding: 0; box-sizing: border-box; font-family: system-ui, sans-serif; -webkit-tap-highlight-color: transparent; }

body { background-color: var(--bg); color: var(--text); min-height: 100vh; display: flex; flex-direction: column; align-items: center; transition: var(--transition); }

.app-header-wrapper {
    position: sticky; top: 0; z-index: 100;
    background: rgba(243, 244, 246, 0.8); 
    backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
    width: 100%; transition: var(--transition); border-bottom: 1px solid transparent;
}
body.dark .app-header-wrapper { background: rgba(11, 15, 25, 0.8); }

.app-bar { 
    display: flex; justify-content: space-between; align-items: center; 
    height: 72px; padding: 0 16px; max-width: 680px; margin: 0 auto; width: 100%;
}

.app-brand { display: flex; align-items: center; gap: 14px; text-decoration: none; color: var(--text); }
.app-logo-badge { background: linear-gradient(135deg, #10b981, #06b6d4); color: #ffffff; width: 42px; height: 42px; border-radius: var(--radius-medium); display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 20px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25); }
.app-title-group { display: flex; flex-direction: column; }
.app-title { font-size: 18px; font-weight: 800; letter-spacing: -0.5px; line-height: 1.2; }
.app-subtitle-tag { font-size: 11px; color: var(--muted); font-weight: 500; margin-top: 2px; }

.icon-button { 
    background: var(--card); border: 1px solid var(--border); color: var(--text); 
    width: 42px; height: 42px; border-radius: var(--radius-medium); 
    cursor: pointer; display: flex; align-items: center; justify-content: center; 
    transition: var(--transition); box-shadow: var(--shadow-sm); 
}
.icon-button:hover { border-color: var(--primary); transform: scale(1.04); }

.app-container { width: 100%; max-width: 680px; display: flex; flex-direction: column; min-height: 100vh; padding: 0 16px; position: relative; }

@keyframes cardAppear {
    from { opacity: 0; transform: translateY(12px) scale(0.97); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

.app-card { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius-extra-large); padding: 32px; margin-top: 16px; box-shadow: var(--shadow); transition: var(--transition); animation: cardAppear 0.35s cubic-bezier(0.4, 0, 0.2, 1) forwards; }
.app-card:hover { transform: translateY(-3px); box-shadow: var(--shadow-hover); border-color: var(--primary); }
.app-card-title { font-size: 22px; font-weight: 800; color: var(--text); margin-bottom: 6px; }
.app-card-subtitle { font-size: 14px; color: var(--muted); line-height: 1.6; margin-bottom: 24px; }

.upload-zone { border: 2px dashed var(--border); background: var(--input-bg); border-radius: var(--radius-large); padding: 40px 20px; text-align: center; cursor: pointer; position: relative; transition: var(--transition); }
.upload-zone:hover { border-color: var(--primary); background: var(--card); }
.upload-zone input[type="file"] { position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }
.upload-icon { font-size: 40px; margin-bottom: 10px; display: block; }
.upload-text { font-size: 15px; font-weight: 600; color: var(--text); }
.upload-subtext { font-size: 13px; color: var(--muted); margin-top: 4px; }

.editor-footer-bar { display: flex; justify-content: space-between; align-items: center; font-size: 12px; color: var(--muted); margin-top: 10px; padding-top: 10px; border-top: 1px dashed var(--border); margin-bottom: 20px; }

.app-form-grid { display: grid; grid-template-columns: 1fr; gap: 16px; margin-top: 10px; }
.form-field-group { display: flex; flex-direction: column; }
.form-field-label { font-size: 12.5px; font-weight: 700; color: var(--text); margin-bottom: 8px; margin-right: 2px; }

input.app-input-field, select.app-select-field { background: var(--input-bg); border: 1px solid var(--border); color: var(--text); padding: 14px 16px; font-size: 14px; border-radius: var(--radius-medium); outline: none; transition: var(--transition); width: 100%; }
input.app-input-field:focus, select.app-select-field:focus { border-color: var(--primary); background: var(--card); box-shadow: 0 0 0 3px var(--primary-container); }

.app-switch-row { display: flex; align-items: center; gap: 12px; background: var(--input-bg); border: 1px solid var(--border); padding: 14px 16px; border-radius: var(--radius-large); margin-top: 16px; cursor: pointer; user-select: none; transition: var(--transition); }
.app-switch-row:hover { border-color: var(--primary); }
.app-switch-row input { width: 18px; height: 18px; accent-color: var(--primary); cursor: pointer; }
.app-switch-label { font-size: 13px; color: var(--text); }

.app-btn-filled { background: linear-gradient(135deg, #10b981, #06b6d4); color: #ffffff; border: none; padding: 16px 24px; font-size: 14px; font-weight: 700; border-radius: var(--radius-full); cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; margin-top: 24px; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25); transition: var(--transition); }
.app-btn-filled:hover { opacity: 0.95; transform: translateY(-1px); box-shadow: 0 6px 16px rgba(16, 185, 129, 0.3); }

.app-btn-tonal { background: var(--primary-container); color: var(--on-primary-container); border: none; padding: 14px 24px; font-size: 14px; font-weight: 700; border-radius: var(--radius-full); cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; margin-top: 12px; transition: var(--transition); }
.app-btn-tonal:hover { opacity: 0.9; }

.progress-container { display: none; margin-top: 24px; background: var(--input-bg); border: 1px solid var(--border); padding: 20px; border-radius: var(--radius-large); }
.progress-info { display: flex; justify-content: space-between; font-size: 13px; color: var(--text); margin-bottom: 8px; font-weight: 600; }
.progress-bar-bg { width: 100%; background: var(--border); height: 10px; border-radius: var(--radius-full); overflow: hidden; }
.progress-bar-fill { width: 0%; height: 100%; background: linear-gradient(90deg, #10b981, #06b6d4); transition: width 0.1s linear; }

/* اضافه شدن افکت انیمیشنی برای زمان پردازش بک‌اند */
.progress-bar-fill.processing {
    background: linear-gradient(90deg, #10b981, #06b6d4, #10b981);
    background-size: 200% 100%;
    animation: progressLoading 2s linear infinite;
}
@keyframes progressLoading {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}

.app-banner-success { display: none; background: var(--success-bg); border: 1px solid var(--success-border); border-radius: var(--radius-large); padding: 18px; margin-top: 24px; animation: cardAppear 0.3s cubic-bezier(0.2, 0, 0, 1); }
.banner-title { font-size: 13px; font-weight: 700; color: var(--success-text); margin-bottom: 12px; display: flex; align-items: center; gap: 6px; }
.banner-input-group { display: flex; gap: 8px; }
.banner-input-group input { flex: 1; background: var(--card); border: 1px solid var(--success-border); padding: 14px; border-radius: var(--radius-medium); font-weight: 700; font-size: 14px; direction: ltr; outline: none; color: var(--text); }

.error-box { display: none; margin-top: 20px; background: var(--error-container); border: 1px solid #fca5a5; color: var(--on-error-container); padding: 16px; border-radius: var(--radius-large); font-size: 14px; font-weight: 600; animation: cardAppear 0.3s cubic-bezier(0.2, 0, 0, 1); }

.vault-container { text-align: center; padding: 12px 0 6px; }
.vault-avatar-icon { width: 64px; height: 64px; background: var(--primary-container); color: var(--primary); border-radius: var(--radius-full); display: inline-flex; align-items: center; justify-content: center; font-size: 28px; margin-bottom: 16px; }
.vault-status-badge { display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: var(--radius-full); font-size: 11px; font-weight: 700; margin-bottom: 12px; }
.status-open { background: var(--success-bg); color: var(--success-text); }

.vault-countdown-card { background: var(--input-bg); border: 1px solid var(--border); border-radius: var(--radius-large); padding: 12px 16px; margin: 14px 0; display: flex; align-items: center; justify-content: center; gap: 8px; font-size: 13px; font-weight: 700; color: var(--text); }
.vault-crypto-form { background: var(--input-bg); border: 1px solid var(--border); padding: 22px; border-radius: var(--radius-large); margin-top: 18px; text-align: center; }
.file-stats-box { display: flex; justify-content: center; align-items: center; flex-wrap: wrap; gap: 16px; margin-top: 16px; font-size: 12.5px; color: var(--muted); background: var(--card); padding: 12px; border-radius: var(--radius-medium); border: 1px solid var(--border); }
.file-stats-item { display: flex; align-items: center; gap: 6px; }

.app-features-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 20px; }
.feature-item-card { background: var(--card); border: 1px solid var(--border); padding: 18px; border-radius: var(--radius-large); box-shadow: var(--shadow); transition: var(--transition); animation: cardAppear 0.4s cubic-bezier(0.4, 0, 0.2, 1) forwards; }
.feature-item-card:hover { border-color: var(--primary); transform: translateY(-2px); }
.feature-item-card h4 { font-size: 14px; font-weight: 700; color: var(--primary); margin-bottom: 6px; }
.feature-item-card p { font-size: 12.5px; color: var(--muted); line-height: 1.6; }

.app-footer-wrapper { margin-top: auto; width: 100%; border-top: 1px solid var(--border); padding: 24px 4px 20px; display: flex; flex-direction: column; align-items: center; gap: 12px; }
.footer-status-bar { display: flex; align-items: center; gap: 8px; background: var(--card); border: 1px solid var(--border); padding: 8px 16px; border-radius: var(--radius-full); box-shadow: var(--shadow-sm); }
.status-dot { width: 8px; height: 8px; background-color: var(--primary); border-radius: 50%; position: relative; }
.status-dot::after { content: ''; position: absolute; width: 100%; height: 100%; background-color: var(--primary); border-radius: 50%; animation: pulse 1.8s infinite ease-in-out; }
.status-text { font-size: 12px; font-weight: 700; color: var(--text); }
.app-copyright { font-size: 12px; color: var(--muted); font-weight: 600; letter-spacing: 0.5px; margin-top: 10px; }

.ripple { position: relative; overflow: hidden; }
.ripple-wave {
    position: absolute; border-radius: 50%; background: rgba(16, 185, 129, 0.12);
    transform: scale(0); animation: ripple-animation 0.55s linear; pointer-events: none;
}
body.dark .ripple-wave { background: rgba(255, 255, 255, 0.08); }
.icon-button .ripple-wave { background: rgba(0, 0, 0, 0.06); }
body.dark .icon-button .ripple-wave { background: rgba(255, 255, 255, 0.15); }
.app-btn-filled .ripple-wave { background: rgba(255, 255, 255, 0.3); }

@keyframes ripple-animation { to { transform: scale(4); opacity: 0; } }

.snackbar {
    position: fixed; bottom: -60px; left: 50%; transform: translateX(-50%);
    background: #1e293b; color: #ffffff; padding: 12px 24px;
    border-radius: var(--radius-medium); font-size: 13.5px; font-weight: 700;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.2); z-index: 1100;
    transition: bottom 0.3s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.3s ease;
    opacity: 0; display: flex; align-items: center; gap: 8px; pointer-events: none;
}
body.dark .snackbar { background: #f3f4f6; color: #0b0f19; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.4); }
.snackbar.show { bottom: 24px; opacity: 1; }

@keyframes pulse { 0% { transform: scale(1); opacity: 0.8; } 100% { transform: scale(2.4); opacity: 0; } }

@media(max-width: 540px) {
    .app-form-grid, .app-features-grid { grid-template-columns: 1fr; }
    .banner-input-group { flex-direction: column; }
    .banner-input-group button { width: 100%; }
    .app-card { padding: 24px; border-radius: var(--radius-large); }
}
</style>
<style id="m3">
/* DAILYkit 11 — Material 3 (Google) design tokens */
:root{
--md-primary:#0b57d0;--md-on-primary:#fff;--md-primary-container:#d3e3fd;--md-on-primary-container:#041e49;
--md-secondary-container:#dde3ea;--md-on-secondary-container:#151c23;
--md-tertiary-container:#c4eed0;--md-on-tertiary-container:#072711;
--md-error:#b3261e;--md-error-container:#f9dedc;--md-on-error-container:#410e0b;
--md-bg:#f8fafd;--md-surface:#fff;--md-surface-1:#f3f6fc;--md-surface-2:#edf1f9;--md-surface-3:#e9eef6;
--md-on-surface:#1f1f1f;--md-on-surface-var:#444746;--md-outline:#747775;--md-outline-var:#c4c7c5;
--md-inverse:#303030;--md-on-inverse:#f2f2f2;
--md-r-sm:8px;--md-r-md:12px;--md-r-lg:16px;--md-r-xl:28px;
--md-font:"Vazirmatn","Google Sans",system-ui,-apple-system,"Segoe UI",Tahoma,Arial,sans-serif;
--md-e1:0 1px 2px rgba(0,0,0,.3),0 1px 3px 1px rgba(0,0,0,.15);--md-e2:0 1px 2px rgba(0,0,0,.3),0 2px 6px 2px rgba(0,0,0,.15);
color-scheme:light}
body.dark{
--md-primary:#a8c7fa;--md-on-primary:#062e6f;--md-primary-container:#0842a0;--md-on-primary-container:#d3e3fd;
--md-secondary-container:#3c4043;--md-on-secondary-container:#e3e3e3;
--md-tertiary-container:#0f5223;--md-on-tertiary-container:#c4eed0;
--md-error:#f2b8b5;--md-error-container:#8c1d18;--md-on-error-container:#f9dedc;
--md-bg:#131314;--md-surface:#1e1f20;--md-surface-1:#1b1c1d;--md-surface-2:#232526;--md-surface-3:#282a2c;
--md-on-surface:#e3e3e3;--md-on-surface-var:#c4c7c5;--md-outline:#8e918f;--md-outline-var:#444746;
--md-inverse:#e3e3e3;--md-on-inverse:#303030;color-scheme:dark}
*,*::before,*::after{box-sizing:border-box}
html{scroll-behavior:smooth;scroll-padding-top:84px;-webkit-text-size-adjust:100%}
body{margin:0;background:var(--md-bg);color:var(--md-on-surface);font:400 15px/1.85 var(--md-font);-webkit-font-smoothing:antialiased}
a{color:inherit;text-decoration:none}
button,input,textarea,select{font:inherit;color:inherit}
h1,h2,h3{font-weight:700;line-height:1.4;margin:0}
img,canvas,svg{max-width:100%}
pre,code,kbd{font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace;direction:ltr}
:focus-visible{outline:3px solid var(--md-primary);outline-offset:2px}
[hidden]{display:none!important}
@media (prefers-reduced-motion:reduce){*{transition:none!important;animation:none!important;scroll-behavior:auto!important}}
/* state layer helper: hover/press overlay for any interactive element */
.btn,.tool-action,.filter,.category-card,.tool-card,.dt-promo-card,.related-card,.icon-btn,.theme,.favorite-toggle,.nav a,.navlinks a,.dt-nav a{transition:background-color .15s,box-shadow .15s,border-color .15s}
/* ---- Shared shell: header, footer, motion ---- */
:root{--md-ease:cubic-bezier(.2,0,0,1)}
.shell-w{width:min(1120px,calc(100% - 32px));margin-inline:auto}
@keyframes rise{from{opacity:0;transform:translateY(18px)}to{opacity:1;transform:none}}
@keyframes drift{0%,100%{transform:translate(0,0) scale(1)}50%{transform:translate(28px,-20px) scale(1.1)}}
@keyframes floaty{0%,100%{transform:translateY(0) rotate(var(--r,0deg))}50%{transform:translateY(-12px) rotate(var(--r,0deg))}}
@keyframes pop{0%{transform:scale(1)}40%{transform:scale(1.4)}100%{transform:scale(1)}}
@keyframes spin{from{transform:rotate(-90deg) scale(.6);opacity:0}to{transform:none;opacity:1}}
/* Header */
.topbar{position:sticky;top:0;z-index:50;background:color-mix(in srgb,var(--md-bg) 86%,transparent);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);transition:background-color .25s,box-shadow .25s}
.topbar.scrolled{background:color-mix(in srgb,var(--md-surface-2) 94%,transparent);box-shadow:0 1px 0 var(--md-outline-var),var(--md-e1)}
.header-inner{position:relative;display:flex;align-items:center;gap:16px;min-height:68px;padding-block:8px}
.brand{display:flex;align-items:center;gap:12px;direction:ltr;font-weight:800;font-size:19px;letter-spacing:-.2px}
.brand-mark{width:42px;height:42px;display:grid;place-items:center;border-radius:14px;background:var(--md-primary-container);color:var(--md-on-primary-container);transition:transform .3s var(--md-ease),border-radius .3s var(--md-ease)}
.brand:hover .brand-mark{transform:rotate(-8deg) scale(1.06);border-radius:50%}
.brand-mark svg{width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round}
.brand-name b{color:var(--md-primary)}
.brand-name small{display:block;font-size:11px;font-weight:400;color:var(--md-on-surface-var);line-height:1.2;letter-spacing:0}
.nav{display:flex;gap:4px;margin-inline:auto 0}
.nav a{position:relative;padding:8px 16px;border-radius:20px;font-size:14px;font-weight:600;color:var(--md-on-surface-var);transition:background-color .2s,color .2s}
.nav a:hover{background:color-mix(in srgb,var(--md-on-surface) 8%,transparent);color:var(--md-on-surface)}
.nav a.active{background:var(--md-secondary-container);color:var(--md-on-secondary-container)}
.top-actions{display:flex;align-items:center;gap:6px;margin-inline-start:auto}
.header-cta{display:inline-flex;align-items:center;gap:8px;min-height:40px;padding:0 20px;border-radius:20px;background:var(--md-primary);color:var(--md-on-primary);font-size:14px;font-weight:600;transition:box-shadow .2s,transform .2s}
.header-cta:hover{box-shadow:var(--md-e1)}
.header-cta span{display:inline-block;transition:transform .25s var(--md-ease)}
.header-cta:hover span{transform:translateX(-4px)}
.icon-btn{width:42px;height:42px;display:grid;place-items:center;border:0;border-radius:50%;background:transparent;cursor:pointer;color:var(--md-on-surface-var);padding:0}
.icon-btn:hover{background:color-mix(in srgb,var(--md-on-surface) 8%,transparent)}
.icon-btn svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round;animation:spin .45s var(--md-ease)}
.theme-toggle .sun{display:none}body.dark .theme-toggle .sun{display:block}body.dark .theme-toggle .moon{display:none}
.menu-btn{display:none;width:42px;height:42px;border:0;border-radius:50%;background:transparent;cursor:pointer;flex-direction:column;justify-content:center;align-items:center;gap:5px;padding:0}
.menu-btn:hover{background:color-mix(in srgb,var(--md-on-surface) 8%,transparent)}
.menu-btn span{width:18px;height:2px;border-radius:2px;background:var(--md-on-surface);transition:transform .3s var(--md-ease),opacity .2s}
.menu-btn.open span:nth-child(1){transform:translateY(7px) rotate(45deg)}.menu-btn.open span:nth-child(2){opacity:0}.menu-btn.open span:nth-child(3){transform:translateY(-7px) rotate(-45deg)}
@media (max-width:900px){
.menu-btn{display:flex}.header-cta{display:none}
.nav{position:absolute;top:100%;inset-inline:0;margin:0;flex-direction:column;padding:8px 12px 16px;background:var(--md-surface-2);border-radius:0 0 24px 24px;box-shadow:var(--md-e2);opacity:0;visibility:hidden;transform:translateY(-10px);transition:opacity .25s,transform .3s var(--md-ease),visibility .3s}
.nav.open{opacity:1;visibility:visible;transform:none}.nav a{padding:12px 16px}}
/* Footer */
.footer{margin-top:72px;padding-top:48px;background:var(--md-surface-2);border-radius:32px 32px 0 0}
.footer-inner{display:grid;grid-template-columns:1.5fr 1fr 1fr 1.3fr;gap:32px}
.footer h4{margin:0 0 12px;font-size:14px;color:var(--md-on-surface)}
.footer p,.footer small{margin:10px 0 0;font-size:13px;color:var(--md-on-surface-var);line-height:1.9}
.footer-made{display:inline-block;margin-top:12px;font-size:12px;padding:2px 12px;border:1px solid var(--md-outline-var);border-radius:8px;color:var(--md-on-surface-var)}
.footer-col{display:flex;flex-direction:column}
.footer-col a{padding:5px 0;font-size:14px;color:var(--md-on-surface-var);transition:color .2s,padding-inline-start .25s var(--md-ease)}
.footer-col a:hover{color:var(--md-primary);padding-inline-start:8px}
.footer-cta{align-self:start;padding:20px;border-radius:20px;background:var(--md-primary-container);color:var(--md-on-primary-container)}
.footer-cta b{font-size:15px}.footer-cta p{color:inherit;opacity:.85;margin:6px 0 14px}
.footer-cta a{display:inline-flex;align-items:center;min-height:38px;padding:0 20px;border-radius:19px;background:var(--md-primary);color:var(--md-on-primary);font-size:14px;font-weight:600}
.footer-cta a:hover{box-shadow:var(--md-e1)}
.footer-bottom{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:36px;padding-block:18px;border-top:1px solid var(--md-outline-var)}
.footer-bottom small{margin:0}
.to-top{display:inline-flex;align-items:center;gap:8px;min-height:38px;padding:0 16px;border-radius:19px;background:var(--md-secondary-container);color:var(--md-on-secondary-container);font-size:13px;font-weight:600}
.to-top:hover{box-shadow:var(--md-e1)}.to-top svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2.2;stroke-linecap:round;stroke-linejoin:round;transition:transform .25s var(--md-ease)}.to-top:hover svg{transform:translateY(-3px)}
@media (max-width:900px){.footer-inner{grid-template-columns:1fr 1fr}.footer-brand,.footer-cta{grid-column:1/-1}}
@media (max-width:520px){.footer-inner{grid-template-columns:1fr}.footer-bottom{flex-direction:column;align-items:flex-start}}
/* Scroll reveal (only when JS is on, so content never stays hidden) */
html.js .rv{opacity:0}html.js .rv.in{opacity:1;animation:rise .6s var(--md-ease) backwards;animation-delay:calc(var(--i,0)*55ms)}
/* Snackbar */
.tool-toast,.toast{position:fixed;inset-inline:16px;bottom:20px;margin-inline:auto;width:fit-content;max-width:calc(100% - 32px);padding:12px 20px;border-radius:8px;background:var(--md-inverse);color:var(--md-on-inverse);font-size:14px;box-shadow:var(--md-e2);opacity:0;transform:translateY(16px);transition:.25s var(--md-ease);pointer-events:none;z-index:70}
.tool-toast.show,.toast.show{opacity:1;transform:none}

:root{--md-heart:#d93025}body.dark{--md-heart:#f28b82}
.fav-wrap,.fav-trigger{position:relative}
.fav-trigger svg{fill:none;animation:none}.fav-trigger.has-fav svg{fill:var(--md-heart);stroke:var(--md-heart)}
.fav-badge{position:absolute;top:3px;inset-inline-end:1px;min-width:18px;height:18px;padding:0 5px;display:grid;place-items:center;border-radius:9px;background:var(--md-primary);color:var(--md-on-primary);font-size:11px;font-weight:700;line-height:1}
.fav-pop{position:absolute;top:calc(100% + 10px);left:0;width:min(340px,calc(100vw - 24px));padding:8px;border-radius:20px;background:var(--md-surface-2);border:1px solid var(--md-outline-var);box-shadow:var(--md-e2);z-index:80;animation:rise .2s var(--md-ease)}
.fav-head{padding:10px 12px 6px;font-size:13px;font-weight:700;color:var(--md-on-surface-var)}
.fav-empty{margin:0;padding:6px 12px 14px;font-size:13px;line-height:1.9;color:var(--md-on-surface-var)}
.fav-item{display:flex;align-items:center;gap:2px;border-radius:14px}
.fav-item:hover{background:color-mix(in srgb,var(--md-on-surface) 6%,transparent)}
.fav-item a{flex:1;min-width:0;display:flex;align-items:center;gap:12px;padding:8px 10px}
.fav-ic{width:36px;height:36px;flex:none;display:grid;place-items:center;border-radius:10px;background:var(--md-primary-container);color:var(--md-on-primary-container)}
.fav-ic svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.fav-t{font-size:14px;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.fav-x{width:32px;height:32px;flex:none;display:grid;place-items:center;border:0;border-radius:50%;background:transparent;color:var(--md-on-surface-var);cursor:pointer;opacity:0;transition:opacity .15s}
.fav-item:hover .fav-x,.fav-x:focus-visible{opacity:1}.fav-x:hover{background:color-mix(in srgb,var(--md-on-surface) 10%,transparent)}
.fav-x svg{width:16px;height:16px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round}
@media (hover:none){.fav-x{opacity:1}}
@media (max-width:520px){.fav-wrap{position:static}.fav-pop{position:fixed;top:72px;left:12px;right:12px;width:auto}}
.fav-btn{margin-inline-start:auto;flex:none;display:inline-flex;align-items:center;gap:8px;min-height:40px;padding:0 16px;border:1px solid var(--md-outline);border-radius:20px;background:transparent;color:var(--md-on-surface);font-size:14px;font-weight:600;cursor:pointer;transition:background-color .2s}
.fav-btn:hover{background:color-mix(in srgb,var(--md-on-surface) 6%,transparent)}
.fav-btn svg{width:20px;height:20px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.fav-btn.on{background:var(--md-secondary-container);border-color:transparent}.fav-btn.on svg{fill:var(--md-heart);stroke:var(--md-heart);animation:pop .4s var(--md-ease)}
@media (max-width:640px){.fav-btn span{display:none}.fav-btn{width:40px;padding:0;justify-content:center}}
.crumb{display:flex;flex-wrap:wrap;align-items:center;gap:6px;padding:20px 4px 12px;font-size:13px;color:var(--md-on-surface-var)}
.crumb a{color:var(--md-primary);font-weight:600}.crumb a:hover{text-decoration:underline}.crumb i{font-style:normal;opacity:.5}
.hero,.tool-hero{display:flex;align-items:center;gap:16px;margin:4px 0 16px;padding:22px 26px;border-radius:24px;background:var(--md-surface-1);border:1px solid var(--md-outline-var);color:var(--md-on-surface);animation:rise .5s var(--md-ease) both}
.tool-hero h1,.tool-hero .hero-h{margin:0;font-size:clamp(22px,3.4vw,30px);font-weight:800;line-height:1.4}
.tool-hero p{margin:2px 0 0;font-size:14px;color:var(--md-on-surface-var)}
.tool-icon{width:56px;height:56px;flex:none;display:grid;place-items:center;border-radius:16px;background:var(--md-primary-container);color:var(--md-on-primary-container)}
.tool-icon svg{width:28px;height:28px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
body:not(.zz){--bg:var(--md-bg);--card:var(--md-surface);--input-bg:var(--md-surface-1);--text:var(--md-on-surface);--muted:var(--md-on-surface-var);--border:var(--md-outline-var);
--primary:var(--md-primary);--primary-hover:color-mix(in srgb,var(--md-primary) 88%,var(--md-on-surface));--btn-text:var(--md-on-primary);--primary-container:var(--md-primary-container);--on-primary-container:var(--md-on-primary-container);--secondary:var(--md-primary);
--success:#146c2e;--danger:var(--md-error);--success-bg:var(--md-tertiary-container);--success-border:transparent;--success-text:var(--md-on-tertiary-container);
--error-container:var(--md-error-container);--on-error-container:var(--md-on-error-container);--error-bg:var(--md-error-container);--error-border:transparent;--error-text:var(--md-on-error-container);
--notice-bg:var(--md-primary-container);--notice-text:var(--md-on-primary-container);--notice-border:transparent;
--msg-inbound:var(--md-surface);--msg-outbound:var(--md-primary-container);--msg-outbound-text:var(--md-on-primary-container);--reply-preview-bg:var(--md-surface-3);
--radius-small:8px;--radius-medium:12px;--radius-large:16px;--radius-extra-large:28px;--radius-md:16px;--radius-lg:24px;--radius-full:100px;--shadow:none;--shadow-sm:none}
html body,html body button,html body input,html body textarea,html body select{font-family:var(--md-font)}
body{background:var(--md-bg);color:var(--md-on-surface)}
.app-header-wrapper,.navbar,.app-bar{display:none!important}
.topbar,.footer{align-self:stretch;width:100%}
.app-card,.card{border:1px solid var(--md-outline-var)}
.app-btn-filled,.action-btn,.btn{background:var(--md-primary)!important;color:var(--md-on-primary)!important;box-shadow:none!important}
.app-btn-filled:hover,.action-btn:hover,.btn:hover{box-shadow:var(--md-e1)!important}
.btn-danger,.btn.btn-danger{background:var(--md-error-container)!important;color:var(--md-on-error-container)!important}
.progress-bar-fill{background:var(--md-primary)!important}
h1{background:none!important;-webkit-text-fill-color:currentColor!important;color:var(--md-on-surface)}
.svc-top{margin:0 auto}
</style>
</head>
<body>

<div class="app-header-wrapper">
    <div class="app-bar">
        <a href="./" class="app-brand">
            <div class="app-logo-badge">F</div>
            <div class="app-title-group">
                <div class="app-title">DAILYfile</div>
                <div class="app-subtitle-tag">پلتفرم بومی ابری فایل‌ها</div>
            </div>
        </a>
        <button class="icon-button ripple" onclick="toggleTheme()" onmousedown="createRipple(event)" id="themeBtn" aria-label="تغییر پوسته شب و روز">
            <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
        </button>
    </div>
</div>

<div class="app-container">

    <div class="error-box" id="errorBox"></div>

<?php if($isExpiredOrNotFound): ?>
    <div class="app-card" style="text-align: center; padding: 40px 24px;">
        <div class="vault-avatar-icon" style="background: var(--error-container); color: var(--on-error-container); font-size: 32px; width: 72px; height: 72px;">⚠️</div>
        <h2 class="app-card-title" style="color: var(--on-error-container); margin-top: 8px;">پیوند منقضی یا حذف شده است</h2>
        <p class="app-card-subtitle" style="margin-bottom: 28px; max-width: 460px; margin-right: auto; margin-left: auto;">
            زمان انقضای تعیین‌شده برای این کپسول فایل به پایان رسیده است، یا ممکن است یکبار مصرف بوده و پیش از این دانلود شده باشد. داده‌ها کاملاً از روی سرور حذف شده‌اند.
        </p>
        <a href="./" style="text-decoration: none; display: block;">
            <button class="app-btn-filled ripple" onmousedown="createRipple(event)" style="margin: 0 auto; max-width: 280px;">🏠 بازگشت به صفحه اصلی</button>
        </a>
    </div>

<?php elseif(!isset($_GET['f'])): ?>
    <div class="app-card">
        <h2 class="app-card-title">اشتراک‌گذاری موقت فایل</h2>
        <p class="app-card-subtitle">فایل‌ها، تصاویر یا اسناد خود را آپلود کنید و کپسول‌های پیوند موقت ایجاد نمایید.</p>

        <form id="uploadForm" onsubmit="handleFormSubmit(event)">
            <input type="text" name="website_hp" style="display:none;" autocomplete="off">
            
            <div class="upload-zone ripple" onmousedown="createRipple(event)">
                <span class="upload-icon">📁</span>
                <div class="upload-text" id="fileNameDisplay">انتخاب فایل یا رها کردن آن در این محدوده</div>
                <div class="upload-subtext">حداکثر حجم فایل مجاز: ۲۰۰ مگابایت</div>
                <input type="file" name="uploaded_file" id="fileInput" onchange="displayFileInfo()">
            </div>
            
            <div class="editor-footer-bar">
                <div id="fileSizeCounter">حجم فایل: ۰ مگابایت</div>
                <div><span style="cursor:pointer; color:#ef4444; font-weight:700;" onclick="resetFile()">🧹 حذف فرم</span></div>
            </div>
            
            <div class="app-form-grid">
                <div class="form-field-group">
                    <label class="form-field-label">🔗 یا آپلود از طریق لینک مستقیم (URL)</label>
                    <input type="url" name="upload_url" id="urlInput" class="app-input-field" placeholder="https://example.com/file.zip" dir="ltr">
                </div>
            </div>
            
            <div class="app-form-grid" style="margin-top:16px;">
                <div class="form-field-group">
                    <label class="form-field-label">🕒 زمان حذف خودکار</label>
                    <select name="expire" class="app-select-field">
                        <option value="300">5 دقیقه بعد</option>
                        <option value="3600">1 ساعت بعد</option>
                        <option value="86400" selected>1 روز بعد</option>
                        <option value="604800">1 هفته بعد</option>
                    </select>
                </div>
                
                <div class="form-field-group">
                    <label class="form-field-label">🔒 رمز عبور کپسول (اختیاری)</label>
                    <input type="password" name="file_password" class="app-input-field" placeholder="برای امنیت بیشتر، رمز تعیین کنید">
                </div>
            </div>

            <div class="app-switch-row ripple" onclick="toggleCheckbox('oneTime')" onmousedown="createRipple(event)">
                <input type="checkbox" name="one_time" id="oneTime" value="1" onclick="event.stopPropagation();">
                <span class="app-switch-label">⚠️ <b>سیستم یک بار مصرف:</b> بلافاصله بعد از اولین دانلود کامل، حذف شود.</span>
            </div>

            <button type="submit" class="app-btn-filled ripple" id="submitBtn" onmousedown="createRipple(event)">🚀 ساخت لینک اشتراک‌ گذاری امن</button>
        </form>

        <div class="progress-container" id="progressContainer">
            <div class="progress-info">
                <span id="progressStatus">در حال پردازش...</span>
                <span id="progressDetails">لطفاً صبر کنید</span>
            </div>
            <div class="progress-bar-bg">
                <div class="progress-bar-fill" id="progressBarFill"></div>
            </div>
        </div>

        <div class="app-banner-success" id="resultBox">
            <div class="banner-title">✨ پیوند اشتراک‌گذاری با موفقیت تولید شد:</div>
            <div class="banner-input-group">
                <input type="text" id="resultLink" readonly>
                <button type="button" class="app-btn-filled ripple" onmousedown="createRipple(event)" onclick="copyLink()" style="margin:0; width:auto; white-space:nowrap; padding: 0 20px;">📋 کپی پیوند</button>
            </div>
        </div>
    </div>

<?php else: ?>
    <div class="app-card" style="text-align: center;">
        
        <?php if(isset($_GET['reported'])): ?>
            <div style="background: var(--success-bg); color: var(--success-text); padding: 14px; border-radius: var(--radius-medium); margin-bottom: 20px; border: 1px solid var(--success-border); font-size: 13.5px; font-weight:bold;">
                🚩 گزارش شما با موفقیت ثبت شد. مدیریت به زودی بررسی خواهد کرد.
            </div>
        <?php endif; ?>

        <div class="vault-container">
            <div class="vault-avatar-icon"><?= !empty($file['password']) ? '🔒' : '📥' ?></div>
            <div><span class="vault-status-badge status-open">کپسول فایل آماده است</span></div>
            <h2 class="app-card-title" style="margin-top:4px;">فایل آماده دریافت است</h2>
            <p class="app-card-subtitle">شما به کپسول امن داده‌های فایل ذخیره شده دسترسی پیدا کرده‌اید.</p>
        </div>

        <div class="vault-countdown-card">
            <span>⏱️ زمان خودتخریبی و حذف کامل فایل:</span>
            <span id="countdownText" style="color: var(--primary);">محاسبه زمان...</span>
        </div>
        
        <div class="vault-crypto-form">
            <div style="font-size: 16px; font-weight: 700; word-break: break-all; color: var(--text);"><?= htmlspecialchars($file['filename']) ?></div>
            
            <div class="file-stats-box">
                <div class="file-stats-item">📦 <span>حجم: <b><?= formatBytes(filesize($file['filepath'])) ?></b></span></div>
                <div class="file-stats-item">📅 <span>آپلود: <b id="uploadTimeSpan">در حال محاسبه...</b></span></div>
                <div class="file-stats-item">👁️ <span>تعداد دانلود: <b><?= intval($file['viewed']) ?></b> بار</span></div>
            </div>
        </div>

        <?php if(!empty($file['password'])): ?>
            <form method="POST" action="?download=<?= $file['id'] ?>" style="margin-top: 24px;">
                <input type="password" name="dl_password" class="app-input-field" placeholder="🔑 رمز عبور فایل را وارد کنید" required style="margin-bottom: 12px; text-align: center;">
                <button type="submit" class="app-btn-filled ripple" onmousedown="createRipple(event)">⬇️ تایید رمز و دانلود فایل</button>
            </form>
        <?php else: ?>
            <a href="?download=<?= $file['id'] ?>" style="text-decoration: none; display: block;">
                <button class="app-btn-filled ripple" onmousedown="createRipple(event)" style="margin-top: 24px;">⬇️ دانلود و دریافت کامل فایل</button>
            </a>
        <?php endif; ?>
        
        <div style="display: flex; gap: 12px; margin-top: 12px;">
            <a href="./" style="text-decoration: none; display: block; flex: 1;">
                <button class="app-btn-tonal ripple" onmousedown="createRipple(event)" style="margin-top:0;">🏠 صفحه اصلی</button>
            </a>
            <form method="POST" action="" style="flex: 1;" onsubmit="return confirm('آیا از گزارش این فایل به عنوان محتوای نامناسب و خلاف قوانین اطمینان دارید؟');">
                <input type="hidden" name="report_file_id" value="<?= $file['id'] ?>">
                <button type="submit" class="app-btn-tonal ripple" onmousedown="createRipple(event)" style="margin-top:0; background: var(--error-container); color: var(--on-error-container);">🚩 گزارش تخلف</button>
            </form>
        </div>

    </div>
<script>
const expireTimestamp = <?= intval($file['expire']) ?>;
const isOneTime = <?= intval($file['one_time']) ?>;
const uploadTimestamp = <?= filemtime($file['filepath']) * 1000 ?>;
const serverTime = <?= time() ?>; 
</script>
<?php endif; ?>

    <div class="app-features-grid">
        <div class="feature-item-card">
            <h4>🛡️ ذخیره‌سازی روی سرور (File System)</h4>
            <p>فایل‌های شما برای افزایش چشمگیر سرعت پردازش و مقیاس‌پذیری بالا، در پوشه‌های امن سرور ذخیره می‌شوند.</p>
        </div>
        <div class="feature-item-card">
            <h4>⏱️ کپسول‌های موقت خودتخریبی</h4>
            <p>فایل‌ها پس از اتمام زمان تعیین شده یا بلافاصله پس از اولین دانلود کامل به طور کامل و بدون بازگشت از هارد دیسک پاک می‌شوند.</p>
        </div>
    </div>

    <div class="app-footer-wrapper">
        <div class="footer-status-bar">
            <div class="status-dot"></div>
            <span class="status-text">تمامی سیستم‌ها پایدار و فعال هستند</span>
        </div>
        <div class="app-copyright">
            طراحی و توسعه یافته توسط Delshad | <a href="terms.html" style="color: var(--primary); text-decoration: none;">قوانین و مقررات</a>
        </div>
    </div>
</div>

<div id="snackbar" class="snackbar"></div>

<script>
const sunIcon = '<svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>';
const moonIcon = '<svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>';

let toastTimeout;

function toggleTheme(){
    document.body.classList.toggle('dark');
    const isDark = document.body.classList.contains('dark');
    document.getElementById('themeBtn').innerHTML = isDark ? sunIcon : moonIcon;
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
}

function showToast(message) {
    const toast = document.getElementById('snackbar');
    toast.textContent = message;
    toast.classList.add('show');
    clearTimeout(toastTimeout);
    toastTimeout = setTimeout(() => {
        toast.classList.remove('show');
    }, 2800);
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

function displayFileInfo() {
    const fileInput = document.getElementById('fileInput');
    if(fileInput.files.length > 0) {
        document.getElementById('urlInput').value = '';
        const file = fileInput.files[0];
        document.getElementById('fileNameDisplay').innerText = file.name;
        let sizeInMb = (file.size / (1024 * 1024)).toFixed(2);
        document.getElementById('fileSizeCounter').innerText = `حجم فایل: ${parseFloat(sizeInMb).toLocaleString('fa-IR')} مگابایت`;
    }
}

document.getElementById('urlInput')?.addEventListener('input', function(){
    if(this.value.trim().length > 0){
        document.getElementById('fileInput').value = '';
        document.getElementById('fileNameDisplay').innerText = 'انتخاب فایل یا رها کردن آن در این محدوده';
        document.getElementById('fileSizeCounter').innerText = 'حجم فایل: ۰ مگابایت';
    }
});

function resetFile() {
    document.getElementById('uploadForm').reset();
    document.getElementById('fileNameDisplay').innerText = 'انتخاب فایل یا رها کردن آن در این محدوده';
    document.getElementById('fileSizeCounter').innerText = 'حجم فایل: ۰ مگابایت';
    document.getElementById('resultBox').style.display = 'none';
    document.getElementById('progressContainer').style.display = 'none';
    document.getElementById('errorBox').style.display = 'none';
    document.getElementById('progressBarFill').classList.remove('processing');
}

function handleFormSubmit(event) {
    event.preventDefault();
    
    const form = document.getElementById('uploadForm');
    const fileInput = document.getElementById('fileInput');
    const urlInput = document.getElementById('urlInput');
    
    if (fileInput.files.length === 0 && (!urlInput || urlInput.value.trim() === '')) {
        showError('لطفاً یک فایل انتخاب کنید یا لینک آپلود را وارد نمایید.');
        return;
    }

    const formData = new FormData(form);
    const xhr = new XMLHttpRequest();

    document.getElementById('resultBox').style.display = 'none';
    document.getElementById('errorBox').style.display = 'none';
    
    const progressContainer = document.getElementById('progressContainer');
    const progressBarFill = document.getElementById('progressBarFill');
    const progressStatus = document.getElementById('progressStatus');
    const progressDetails = document.getElementById('progressDetails');
    const submitBtn = document.getElementById('submitBtn');
    
    progressContainer.style.display = 'block';
    submitBtn.disabled = true;
    submitBtn.style.opacity = '0.6';

    xhr.upload.addEventListener('progress', function(e) {
        if (e.lengthComputable) {
            const percentComplete = Math.round((e.loaded / e.total) * 100);
            const loadedMb = (e.loaded / (1024 * 1024)).toFixed(1);
            const totalMb = (e.total / (1024 * 1024)).toFixed(1);

            progressBarFill.style.width = percentComplete + '%';
            
            if (percentComplete >= 100) {
                progressBarFill.classList.add('processing');
                progressStatus.innerText = 'آپلود پایان یافت. در حال ذخیره‌سازی و اسکن سرور...';
                progressDetails.innerText = 'لطفاً چند لحظه صبر کنید';
            } else {
                progressBarFill.classList.remove('processing');
                progressStatus.innerText = `در حال انتقال دیتا... ${percentComplete.toLocaleString('fa-IR')}%`;
                
                if(fileInput.files.length > 0){
                    progressDetails.innerText = `${parseFloat(loadedMb).toLocaleString('fa-IR')} / ${parseFloat(totalMb).toLocaleString('fa-IR')} MB`;
                } else {
                    progressDetails.innerText = `در حال دریافت از سرور مبدا...`;
                }
            }
        }
    });

    xhr.addEventListener('load', function() {
        submitBtn.disabled = false;
        submitBtn.style.opacity = '1';
        progressBarFill.classList.remove('processing');
        
        if (xhr.status === 200) {
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.status) {
                    progressStatus.innerText = 'عملیات با موفقیت انجام شد! ✨';
                    progressBarFill.style.width = '100%';
                    progressDetails.innerText = '';
                    
                    document.getElementById('resultLink').value = response.link;
                    document.getElementById('resultBox').style.display = 'block';
                    document.getElementById('resultBox').scrollIntoView({ behavior: 'smooth' });
                } else {
                    showError(response.error);
                }
            } catch (err) {
                showError('سرور خطای غیرمنتظره‌ای داد. اگر فایل خیلی حجیم است، احتمالاً محدودیت‌های هاست شما اجازه پردازش را نمی‌دهد.');
            }
        } else {
            showError('اتصال به سرور برقرار نشد. کد وضعیت: ' + xhr.status);
        }
    });

    xhr.open('POST', '', true);
    xhr.send(formData);
}

function showError(msg) {
    const errBox = document.getElementById('errorBox');
    errBox.innerText = msg;
    errBox.style.display = 'block';
    document.getElementById('progressContainer').style.display = 'none';
}

function copyLink(){
    navigator.clipboard.writeText(document.getElementById('resultLink').value);
    showToast('📋 لینک اشتراک‌گذاری با موفقیت کپی شد!');
}

function startCountdown() {
    const el = document.getElementById('countdownText');
    if(!el || typeof expireTimestamp === 'undefined') return;

    if (isOneTime === 1) {
        el.innerText = "بلافاصله پس از اولین دانلود کامل (یک‌بار مصرف)";
        return;
    }

    const clientTime = Math.floor(Date.now() / 1000);
    const timeOffset = clientTime - serverTime;

    function update() {
        const now = Math.floor(Date.now() / 1000) - timeOffset;
        const diff = expireTimestamp - now;

        if (diff <= 0) {
            el.innerText = "منقضی شده (در حال حذف...)";
            clearInterval(timer);
            setTimeout(() => location.reload(), 1500);
            return;
        }

        const hours = Math.floor(diff / 3600);
        const minutes = Math.floor((diff % 3600) / 60);
        const seconds = diff % 60;

        let timeStr = "";
        if (hours > 0) timeStr += `${hours} ساعت و `;
        if (minutes > 0 || hours > 0) timeStr += `${minutes} دقیقه و `;
        timeStr += `${seconds} ثانیه دیگر`;

        el.innerText = timeStr;
    }

    update();
    const timer = setInterval(update, 1000);
}

function formatJalaliDate(timestamp) {
    try {
        const date = new Date(timestamp);
        return new Intl.DateTimeFormat('fa-IR', { 
            year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit'
        }).format(date);
    } catch(e) {
        return "ثبت شده";
    }
}

window.onload = function(){
    const savedTheme = localStorage.getItem('theme');
    const prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
    
    if(savedTheme === 'dark' || (!savedTheme && prefersDark)){
        document.body.classList.add('dark');
        document.getElementById('themeBtn').innerHTML = sunIcon;
    } else {
        document.getElementById('themeBtn').innerHTML = moonIcon;
    }
    
    if(typeof expireTimestamp !== 'undefined' && typeof uploadTimestamp !== 'undefined'){
        startCountdown();
        const timeSpan = document.getElementById('uploadTimeSpan');
        if(timeSpan) timeSpan.innerText = formatJalaliDate(uploadTimestamp);
    }
}
</script>
<script id="dailytools-unified-tool-script">
(()=>{const current=new URL(location.href),parts=location.pathname.split('/').filter(Boolean);const slug=current.searchParams.get('tool')||parts[parts.length-1]||'';const serviceIds=new Set(['dailychat','dailypaste','dailyfile','daily-time','daily-state']);const base=serviceIds.has(slug)?('/'+parts.slice(0,-1).join('/')).replace(/^\/$/,''):current.pathname.replace(/\/index\.php$/,'').replace(/\/$/,'');
const tools=[
['dailychat','DAILYchat','گفت‌وگوی سریع و اشتراک‌گذاری مکالمه','◉'],['dailypaste','DAILYpaste','ذخیره و اشتراک‌گذاری متن و کد','▤'],['dailyfile','DAILYfile','ارسال و دریافت فایل','↥'],['daily-time','DAILY Time','زمان و ابزارهای زمانی','◷'],['daily-state','DAILY State','وضعیت و اطلاعات شبکه','⌁'],
['password-generator','ساخت رمز عبور','تولید رمزهای امن و تصادفی','◇'],['json-formatter','مرتب‌ساز JSON','خواندن و قالب‌بندی داده‌های JSON','{}'],['image-compressor','فشرده‌سازی تصویر','کاهش حجم عکس‌ها','▧'],['qr-generator','ساخت QR Code','تبدیل متن و لینک به QR','▦'],['word-counter','شمارشگر متن','شمارش کلمات و کاراکترها','T'],['text-cleaner','پاک‌سازی متن','حذف فاصله و خطوط اضافی','✧'],['text-case','تغییر حالت حروف','تبدیل حالت نوشتار متن','Aa'],['text-diff','مقایسه متن','مشاهده تفاوت دو متن','⇄'],['base64-tool','ابزار Base64','رمزگذاری و رمزگشایی متن','⌘'],['html-formatter','مرتب‌ساز HTML','قالب‌بندی کد HTML','</>'],['css-formatter','مرتب‌ساز CSS','قالب‌بندی کد CSS','{ }'],['js-formatter','مرتب‌ساز JavaScript','قالب‌بندی کد جاوااسکریپت','JS'],['image-resizer','تغییر اندازه تصویر','تنظیم ابعاد عکس','↗'],['image-converter','تبدیل فرمت تصویر','تبدیل PNG، JPG و WebP','▣'],['image-colors','استخراج رنگ تصویر','پیدا کردن رنگ‌های تصویر','◈'],['calculator','ماشین‌حساب','محاسبات روزمره','＋'],['unit-converter','تبدیل واحد','تبدیل واحدهای پرکاربرد','⇄'],['age-calculator','محاسبه سن','محاسبه سن از روی تاریخ تولد','▦'],['barcode-generator','ساخت بارکد','تولید بارکد Code 128','▥'],['color-picker','انتخابگر رنگ','انتخاب و تبدیل کد رنگ','◉'],['url-shortener','کوتاه‌کننده لینک','ساخت لینک کوتاه','↗'],['ip-checker','بررسی IP','اطلاعات اتصال اینترنت','◎'],['text-converter','تبدیل متن','تبدیل و پردازش متن','T']];
const service=new Set(['dailychat','dailypaste','dailyfile','daily-time','daily-state']);const url=id=>base+(service.has(id)?'/'+id+'/':'/index.php?tool='+encodeURIComponent(id));
const oldTop=document.querySelector('.top');if(oldTop){oldTop.outerHTML='<div class="dt-appbar"><a class="dt-brand" href="'+(base||'')+'/index.php"><span class="dt-logo">✦</span><span>DAILYkit<small>ابزارهای آنلاین دیلی موبایل</small></span></a><nav class="dt-nav"><a href="'+(base||'')+'/index.php#tools">همه ابزارها</a><a href="'+(base||'')+'/index.php#categories">دسته‌بندی‌ها</a><a class="dt-back" href="'+(base||'')+'/index.php">بازگشت به خانه ←</a></nav></div>';}
const oldRelated=document.querySelector('.related');if(oldRelated)oldRelated.remove();const related=tools.filter(t=>t[0]!==slug).sort((a,b)=>((service.has(a[0])?0:1)-(service.has(b[0])?0:1)));const chosen=related.slice(0,8);const section=document.createElement('section');section.className='dt-promo';section.innerHTML='<div class="dt-promo-head"><div><span>ادامه تجربه DAILY</span><h2>شاید این ابزارها هم به کارت بیایند</h2></div><p>برای دسترسی سریع، ابزارهای دیگر را هم امتحان کن.</p></div><div class="dt-promo-grid"></div>';const grid=section.querySelector('.dt-promo-grid');chosen.forEach(t=>{const a=document.createElement('a');a.className='dt-promo-card';a.href=url(t[0]);const icon=document.createElement('span');icon.className='dt-promo-icon';icon.textContent=t[3];const title=document.createElement('b');title.textContent=t[1];const desc=document.createElement('small');desc.textContent=t[2];const more=document.createElement('em');more.textContent='مشاهده ابزار ←';a.append(icon,title,desc,more);grid.append(a)});
const wrap=document.querySelector('main.wrap')||document.querySelector('main');if(wrap)wrap.append(section);const oldFooter=document.querySelector('main.wrap > footer, main > footer');if(oldFooter)oldFooter.remove();const footer=document.createElement('footer');footer.className='dt-footer';footer.innerHTML='<span>© '+new Date().getFullYear()+' DAILYkit · بخشی از DAILYMOBILE.IR</span><a href="'+(base||'')+'/index.php">بازگشت به صفحه اصلی ↑</a>';if(wrap)wrap.append(footer);else document.body.append(footer);
})();
</script>
<script>(()=>{const K='dailytools-favorites-v1',d=document,HEART="<svg viewBox=\"0 0 24 24\"><path d=\"M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z\"/></svg>";
const rd=()=>{try{const a=JSON.parse(localStorage.getItem(K)||'[]');return Array.isArray(a)?a.filter(x=>typeof x==='string'):[]}catch(e){return[]}};
const wr=a=>{try{localStorage.setItem(K,JSON.stringify(a))}catch(e){}d.dispatchEvent(new Event('dt:fav'))};
const F={get:rd,has:s=>rd().includes(s),toggle:s=>{const a=rd(),had=a.includes(s);wr(had?a.filter(x=>x!==s):[...a,s]);return !had},heart:HEART};
F.mount=(wrap,tools)=>{if(!wrap)return;
wrap.innerHTML='<button class="icon-btn fav-trigger" type="button" aria-label="علاقه‌مندی‌ها" aria-haspopup="true" aria-expanded="false">'+HEART+'<span class="fav-badge" hidden></span></button><div class="fav-pop" role="dialog" aria-label="علاقه‌مندی‌ها" hidden></div>';
const btn=wrap.firstChild,pop=wrap.lastChild,badge=btn.querySelector('.fav-badge');
const render=()=>{const list=rd().map(id=>tools.find(t=>t.s===id)).filter(Boolean);badge.hidden=!list.length;badge.textContent=list.length.toLocaleString('fa-IR');btn.classList.toggle('has-fav',!!list.length);
pop.textContent='';const h=d.createElement('div');h.className='fav-head';h.textContent='علاقه‌مندی‌های شما';pop.append(h);
if(!list.length){const e=d.createElement('p');e.className='fav-empty';e.textContent='هنوز ابزاری ذخیره نکرده‌اید. روی نماد قلب هر ابزار بزنید تا همیشه در دسترس باشد.';pop.append(e)}
list.forEach(t=>{const r=d.createElement('div');r.className='fav-item';const a=d.createElement('a');a.href=t.u;const ic=d.createElement('span');ic.className='fav-ic';ic.innerHTML=t.svg;const n=d.createElement('span');n.className='fav-t';n.textContent=t.t;a.append(ic,n);const x=d.createElement('button');x.type='button';x.className='fav-x';x.setAttribute('aria-label','حذف از علاقه‌مندی‌ها');x.innerHTML='<svg viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg>';x.onclick=()=>{F.toggle(t.s);if(window.dtFavRefresh)window.dtFavRefresh()};r.append(a,x);pop.append(r)})};
const close=()=>{pop.hidden=true;btn.setAttribute('aria-expanded','false')};
btn.onclick=e=>{e.stopPropagation();const o=pop.hidden;pop.hidden=!o;btn.setAttribute('aria-expanded',String(o))};
d.addEventListener('click',e=>{if(!wrap.contains(e.target))close()});d.addEventListener('keydown',e=>{if(e.key==='Escape')close()});
d.addEventListener('dt:fav',render);addEventListener('storage',e=>{if(e.key===K){render();if(window.dtFavRefresh)window.dtFavRefresh()}});render()};
window.DTFav=F})();</script>
<script>(()=>{const d=document,b=d.body,C={"svc": true, "slug": "dailyfile", "title": "DAILYfile", "desc": "آپلود و اشتراک فایل با لینک موقت و حذف خودکار.", "icon": "file"},ICON={"words": "<path d=\"M4 6h16M4 11h16M4 16h10\"/>", "id": "<rect x=\"3\" y=\"5\" width=\"18\" height=\"14\" rx=\"2\"/><circle cx=\"9\" cy=\"11\" r=\"2\"/><path d=\"M5.8 16c.7-1.8 4.7-1.8 6.4 0M14 10h4M14 14h3\"/>", "percent": "<path d=\"M19 5 5 19\"/><circle cx=\"7\" cy=\"7\" r=\"2.5\"/><circle cx=\"17\" cy=\"17\" r=\"2.5\"/>", "hash": "<path d=\"M5 9h14M5 15h14M10 4 8 20M16 4l-2 16\"/>", "dice": "<rect x=\"4\" y=\"4\" width=\"16\" height=\"16\" rx=\"3\"/><circle cx=\"9\" cy=\"9\" r=\".9\"/><circle cx=\"15\" cy=\"15\" r=\".9\"/><circle cx=\"12\" cy=\"12\" r=\".9\"/>", "lock": "<rect x=\"5\" y=\"10\" width=\"14\" height=\"11\" rx=\"2\"/><path d=\"M8 10V7a4 4 0 0 1 8 0v3M12 14v3\"/>", "chat": "<path d=\"M20 11.5a7.5 7.5 0 0 1-7.5 7.5H5l1.8-3A7.5 7.5 0 1 1 20 11.5Z\"/><path d=\"M8 11h8M8 14h5\"/>", "code": "<path d=\"m8 7-5 5 5 5M16 7l5 5-5 5M14 4l-4 16\"/>", "image": "<rect x=\"3\" y=\"4\" width=\"18\" height=\"16\" rx=\"2\"/><circle cx=\"8.5\" cy=\"9\" r=\"1.5\"/><path d=\"m21 15-5-5L5 20\"/>", "link": "<path d=\"M10 13.5a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1.7 1.7\"/><path d=\"M14 10.5a4 4 0 0 0-5.7 0l-3 3A4 4 0 0 0 11 19.2l1.7-1.7\"/>", "palette": "<path d=\"M12 3a9 9 0 1 0 0 18h1.2a2 2 0 0 0 1.5-3.3 1.8 1.8 0 0 1 1.4-3h.9A4 4 0 0 0 21 10.5C21 6.4 17 3 12 3Z\"/><circle cx=\"7.5\" cy=\"10\" r=\"1\"/><circle cx=\"11\" cy=\"7\" r=\"1\"/><circle cx=\"15.5\" cy=\"8\" r=\"1\"/>", "file": "<path d=\"M13 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10Z\"/><path d=\"M13 3v7h7M8 14h8M8 17h6\"/>", "text": "<path d=\"M4 6V4h16v2M12 4v16M8 20h8\"/><path d=\"M7 10h10\"/>", "qr": "<rect x=\"3\" y=\"3\" width=\"7\" height=\"7\" rx=\"1\"/><rect x=\"14\" y=\"3\" width=\"7\" height=\"7\" rx=\"1\"/><rect x=\"3\" y=\"14\" width=\"7\" height=\"7\" rx=\"1\"/><path d=\"M14 14h3v3h-3zM20 14v2M17 20h4M20 18v3\"/>", "clock": "<circle cx=\"12\" cy=\"12\" r=\"9\"/><path d=\"M12 7v5l3.5 2\"/>", "paste": "<path d=\"M9 4h6l1 2h3v15H5V6h3Z\"/><path d=\"M9 4a3 3 0 0 1 6 0M8 11h8M8 15h8M8 18h5\"/>", "globe": "<circle cx=\"12\" cy=\"12\" r=\"9\"/><path d=\"M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18\"/>", "activity": "<path d=\"M3 12h4l3-7 4 14 3-7h4\"/><circle cx=\"12\" cy=\"12\" r=\"9\" opacity=\".15\"/>", "spark": "<path d=\"m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8Z\"/><path d=\"m19 16 .8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8Z\"/>", "clean": "<path d=\"M4 6h16M7 12h10M10 18h4\"/><path d=\"m17 15 3 3-3 3\"/>", "case": "<path d=\"M4 19 10 5l6 14M6.5 13h7M17 9h3v10h-3a3 3 0 0 1 0-6h3\"/>", "diff": "<path d=\"M4 5h7v5H4zM13 14h7v5h-7zM11 7h3a2 2 0 0 1 2 2v5\"/><path d=\"m13 12 3 3 3-3\"/>", "shield": "<path d=\"M12 3 20 6v5c0 5-3.5 8-8 10-4.5-2-8-5-8-10V6Z\"/><path d=\"m9 12 2 2 4-4\"/>", "calc": "<rect x=\"5\" y=\"3\" width=\"14\" height=\"18\" rx=\"2\"/><path d=\"M8 7h8M8 12h2m4 0h2M8 16h2m4 0h2\"/>", "convert": "<path d=\"M4 7h15l-3-3M20 17H5l3 3\"/><path d=\"M8 11v4m4-4v4m4-4v4\"/>", "calendar": "<rect x=\"3\" y=\"5\" width=\"18\" height=\"16\" rx=\"2\"/><path d=\"M7 3v4m10-4v4M3 10h18m-13 4h3m-3 3h6\"/>", "barcode": "<path d=\"M4 5v14M7 5v14M10 5v14M14 5v14M16 5v14M20 5v14\"/><path d=\"M2 3h2m16 0h2M2 21h2m16 0h2\"/>"},TOOLS=[{"s": "password-generator", "t": "ساخت رمز عبور", "d": "تولید رمز عبور قوی و تصادفی، عبارت عبور و پین امن با نمایش قدرت رمز؛ کاملاً داخل مرورگر و بدون ذخیره.", "c": "security", "i": "lock"}, {"s": "dailychat", "t": "DAILYchat", "d": "گفتگوی خصوصی و موقت", "c": "daily", "i": "chat"}, {"s": "json-formatter", "t": "مرتب‌ساز JSON", "d": "مرتب‌سازی، فشرده‌سازی و اعتبارسنجی JSON آنلاین با نمایش دقیق خط و ستون خطا، مرتب‌سازی کلیدها و رفع خطاهای رایج.", "c": "web", "i": "code"}, {"s": "image-compressor", "t": "فشرده‌سازی تصویر", "d": "کاهش حجم عکس JPG، PNG و WebP بدون آپلود؛ فشرده‌سازی دسته‌ای با تنظیم کیفیت و ابعاد و نمایش درصد صرفه‌جویی.", "c": "image", "i": "image"}, {"s": "url-shortener", "t": "کوتاه‌کننده لینک", "d": "کوتاه‌کردن لینک‌های بلند با آدرس کوتاه روی همین سایت؛ سریع، رایگان و بدون ثبت‌نام.", "c": "network", "i": "link"}, {"s": "color-picker", "t": "انتخاب رنگ", "d": "انتخاب رنگ و تبدیل HEX، RGB، HSL و HSV، بررسی کنتراست WCAG، ساخت پالت رنگ هماهنگ و قطره‌چکان رنگ.", "c": "utility", "i": "palette"}, {"s": "dailyfile", "t": "DAILYfile", "d": "اشتراک‌گذاری آسان فایل‌ها", "c": "daily", "i": "file"}, {"s": "text-converter", "t": "مبدل متن و کیبورد", "d": "تبدیل ارقام فارسی و انگلیسی، اصلاح ی و ک عربی، و تبدیل متنِ تایپ‌شده با کیبورد اشتباه (فارسی به انگلیسی و برعکس).", "c": "text", "i": "text"}, {"s": "qr-generator", "t": "ساخت QR Code", "d": "ساخت QR کد رایگان برای لینک، متن، Wi-Fi، تماس و ایمیل؛ کاملاً آفلاین در مرورگر، با دانلود PNG و SVG.", "c": "utility", "i": "qr"}, {"s": "daily-time", "t": "DAILY Time", "d": "ابزارهای زمان و ساعت جهانی", "c": "daily", "i": "clock"}, {"s": "dailypaste", "t": "DAILYpaste", "d": "ذخیره و اشتراک متن و کد", "c": "daily", "i": "paste"}, {"s": "ip-checker", "t": "آی‌پی من چیست؟", "d": "نمایش آدرس IP شما و اطلاعات مرورگر، سیستم‌عامل، زبان، منطقه زمانی و صفحه نمایش؛ بدون ارسال اطلاعات به سرویس‌های خارجی.", "c": "network", "i": "globe"}, {"s": "daily-state", "t": "DAILY State", "d": "بررسی وضعیت سرویس‌ها", "c": "daily", "i": "activity"}, {"s": "word-counter", "t": "شمارش کلمات و کاراکتر", "d": "شمارش آنلاین کلمه، حرف، جمله و پاراگراف، محاسبه زمان مطالعه، تراکم کلمات کلیدی و تعداد بخش‌های پیامک برای متن فارسی و انگلیسی.", "c": "text", "i": "text"}, {"s": "text-cleaner", "t": "پاک‌سازی و نیم‌فاصله متن", "d": "پاک‌سازی متن فارسی: اصلاح ی و ک عربی، نیم‌فاصله «می‌» و «ها»، حذف فاصله و خط‌های اضافه، حذف تگ HTML، لینک و ایموجی.", "c": "text", "i": "text"}, {"s": "text-case", "t": "تبدیل حالت متن", "d": "تبدیل متن به حروف بزرگ و کوچک، Title Case، camelCase، snake_case، kebab-case و slug؛ همراه با مرتب‌سازی خطوط و حذف خطوط تکراری.", "c": "text", "i": "text"}, {"s": "text-diff", "t": "مقایسه دو متن", "d": "مقایسه دو متن یا کد و نمایش تفاوت‌ها خط‌به‌خط و کلمه‌به‌کلمه، با گزینه نادیده‌گرفتن فاصله و حروف بزرگ و کوچک.", "c": "text", "i": "diff"}, {"s": "base64-tool", "t": "کدگذاری Base64", "d": "تبدیل متن و فایل به Base64 و بازگردانی آن، با پشتیبانی کامل از UTF-8 و فارسی، حالت URL-safe و ساخت Data URI.", "c": "security", "i": "code"}, {"s": "html-formatter", "t": "مرتب‌ساز HTML", "d": "مرتب‌سازی و فشرده‌سازی کد HTML آنلاین با تورفتگی درست، حفظ pre و script و style و حذف کامنت‌ها در حالت فشرده.", "c": "web", "i": "code"}, {"s": "css-formatter", "t": "مرتب‌ساز CSS", "d": "مرتب‌سازی و فشرده‌سازی کد CSS آنلاین با حفظ کامنت‌ها و رشته‌ها؛ مناسب خوانایی کد و کاهش حجم فایل استایل.", "c": "web", "i": "code"}, {"s": "js-formatter", "t": "مرتب‌ساز JavaScript", "d": "مرتب‌سازی (Beautify) و فشرده‌سازی محافظه‌کارانه کد جاوااسکریپت آنلاین؛ پشتیبانی از رشته‌ها، Template Literal و Regex بدون خراب‌کردن کد.", "c": "web", "i": "code"}, {"s": "image-resizer", "t": "تغییر اندازه تصویر", "d": "تغییر ابعاد عکس با حفظ نسبت، تنظیم درصدی یا اندازه دقیق پیکسل، با پیش‌تنظیم‌های پرکاربرد و دانلود PNG، JPEG و WebP.", "c": "image", "i": "image"}, {"s": "image-converter", "t": "تبدیل فرمت تصویر", "d": "تبدیل عکس به PNG، JPG و WebP به‌صورت آنلاین و دسته‌ای؛ بدون آپلود و با کنترل کیفیت و رنگ پس‌زمینه.", "c": "image", "i": "image"}, {"s": "image-colors", "t": "استخراج رنگ از تصویر", "d": "استخراج پالت رنگ‌های اصلی هر عکس با کد HEX و RGB و درصد غلبه؛ مناسب طراحان و برنامه‌نویسان.", "c": "image", "i": "palette"}, {"s": "calculator", "t": "ماشین‌حساب", "d": "ماشین‌حساب ساده و علمی آنلاین با پرانتز، درصد، توان، ریشه، مثلثات، حافظه و تاریخچه محاسبات.", "c": "utility", "i": "calc"}, {"s": "unit-converter", "t": "مبدل واحد", "d": "تبدیل واحدهای طول، وزن، دما، مساحت، حجم، سرعت، زمان، داده، فشار و انرژی با نمایش همه تبدیل‌ها و واحدهای ایرانی مثل مثقال.", "c": "utility", "i": "convert"}, {"s": "age-calculator", "t": "محاسبه سن", "d": "محاسبه دقیق سن با تاریخ تولد شمسی یا میلادی به سال، ماه و روز، تعداد روزهای زندگی، تولد بعدی و روز هفته تولد.", "c": "utility", "i": "calendar"}, {"s": "barcode-generator", "t": "ساخت بارکد", "d": "ساخت بارکد Code128، EAN-13، EAN-8، UPC-A و Code39 با محاسبه خودکار رقم کنترل و دانلود PNG و SVG.", "c": "utility", "i": "barcode"}, {"s": "number-to-words", "t": "عدد به حروف", "d": "تبدیل عدد به حروف فارسی برای چک، فاکتور و قرارداد.", "c": "text", "i": "words"}, {"s": "iran-validator", "t": "بررسی کد ملی، کارت و شبا", "d": "اعتبارسنجی کد ملی، شماره کارت بانکی و شماره شبا؛ همه‌چیز فقط در مرورگر شما.", "c": "utility", "i": "id"}, {"s": "date-converter", "t": "تبدیل تاریخ", "d": "تبدیل تاریخ شمسی، میلادی و قمری به یکدیگر، همراه با روز هفته.", "c": "utility", "i": "calendar"}, {"s": "tax-calculator", "t": "ماشین‌حساب مالیات و تخفیف", "d": "محاسبه ارزش افزوده، تخفیف و حاشیه سود برای فاکتور و فروشگاه.", "c": "utility", "i": "percent"}, {"s": "hash-generator", "t": "تولید هش و UUID", "d": "ساخت SHA-1، SHA-256، SHA-384 و SHA-512 از متن یا فایل و تولید UUID v4.", "c": "security", "i": "hash"}, {"s": "lorem-ipsum", "t": "متن نمونه فارسی", "d": "تولید متن آزمایشی فارسی برای طراحی صفحه، قالب و چاپ.", "c": "text", "i": "text"}, {"s": "random-picker", "t": "قرعه‌کشی و عدد تصادفی", "d": "انتخاب تصادفی از یک لیست یا تولید عدد در یک بازه، با تصادفی‌ساز امن مرورگر.", "c": "utility", "i": "dice"}, {"s": "timestamp-converter", "t": "تبدیل تایم‌استمپ", "d": "تبدیل Unix timestamp به تاریخ (UTC، تهران، شمسی) و برعکس.", "c": "web", "i": "clock"}, {"s": "regex-tester", "t": "آزمایش Regex", "d": "تست عبارت باقاعده روی متن، با نمایش تطابق‌ها و گروه‌ها.", "c": "web", "i": "code"}],CATS={"daily": "سرویس‌های اختصاصی دیلی", "web": "وب و برنامه‌نویسی", "security": "امنیت و حریم خصوصی", "image": "ابزارهای تصویری", "text": "متن و محتوا", "network": "شبکه و اینترنت", "utility": "ابزارهای کاربردی"},SERV=["dailychat", "dailypaste", "dailyfile", "daily-time", "daily-state"],BRAND="<span class=\"brand-mark\"><svg viewBox=\"0 0 48 48\" aria-hidden=\"true\"><path d=\"M29.5 5.5a13 13 0 0 0-15.8 16.8L5.8 30.2a5.7 5.7 0 0 0 8 8l7.9-7.9A13 13 0 0 0 38.5 14l-8 8-7-1.5-1.5-7 7.5-8z\"/><path d=\"m10 34 4 4\"/></svg></span>",ICONS="<svg class=\"moon\" viewBox=\"0 0 24 24\"><path d=\"M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z\"/></svg><svg class=\"sun\" viewBox=\"0 0 24 24\"><circle cx=\"12\" cy=\"12\" r=\"4\"/><path d=\"M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4\"/></svg>",UP="<svg viewBox=\"0 0 24 24\"><path d=\"M12 19V5M5 12l7-7 7 7\"/></svg>";
const k=C.svc?'theme':'dailytools-theme';let v=null;try{v=localStorage.getItem(k)}catch(e){}
if(C.svc){if(!v&&matchMedia('(prefers-color-scheme:dark)').matches)b.classList.add('dark')}else b.classList.toggle('dark',v?v==='dark':matchMedia('(prefers-color-scheme:dark)').matches);
const cur=new URL(location.href),parts=location.pathname.split('/').filter(Boolean),slug=C.slug||cur.searchParams.get('tool')||parts[parts.length-1]||'';
let p=cur.pathname.replace(/\/index\.php$/,'').replace(/\/$/,'');if(slug&&p.endsWith('/'+slug))p=p.slice(0,-(slug.length+1));p=p.replace(/\/tool$/,'');
const home=p+'/',url=s=>SERV.includes(s)?p+'/'+s+'/':p+'/tool/'+s,svg=n=>'<svg viewBox="0 0 24 24" aria-hidden="true">'+(ICON[n]||ICON.spark)+'</svg>';
const room=cur.searchParams.has('room'),F=window.DTFav;
const adm=d.querySelector('a[href="?admin=login"]');
['.top','.topbar','.dt-appbar','.dt-footer','.footer','.crumb','.dt-promo','.related'].forEach(s=>d.querySelectorAll(s).forEach(e=>e.remove()));
const hdr=d.createElement('header');hdr.className='topbar';hdr.innerHTML='<div class="header-inner shell-w"><a class="brand" href="'+home+'" aria-label="DAILYkit">'+BRAND+'<span class="brand-name">DAILY<b>kit</b><small>ابزارهای آنلاین دیلی موبایل</small></span></a><nav class="nav" id="mainNav"><a href="'+home+'">خانه</a><a href="'+home+'#categories">دسته‌بندی ابزارها</a><a href="'+home+'#tools">همه ابزارها</a><a href="'+home+'#favorites">علاقه‌مندی‌ها</a></nav><div class="top-actions"><a class="header-cta" href="'+home+'#tools">پیدا کردن ابزار <span>←</span></a><div class="fav-wrap" id="favWrap"></div><button class="icon-btn theme-toggle" id="themeToggle" type="button" aria-label="تغییر پوسته">'+ICONS+'</button><button class="menu-btn" id="menuToggle" type="button" aria-label="باز کردن منو" aria-expanded="false"><span></span><span></span><span></span></button></div></div>';b.prepend(hdr);
if(F)F.mount(d.getElementById('favWrap'),TOOLS.map(t=>({s:t.s,t:t.t,u:url(t.s),svg:svg(t.i)})));
if(adm){const c=adm.cloneNode(true);c.className='icon-btn';c.removeAttribute('onmousedown');c.setAttribute('aria-label','پنل مدیریت');hdr.querySelector('.top-actions').prepend(c)}
const crumbHTML='<a href="'+home+'">خانه</a><i>/</i><a href="'+home+'#tools">همه ابزارها</a><i>/</i><span></span>';
function heart(hero){if(!F||!hero)return;const h=d.createElement('button');h.type='button';h.className='fav-btn';h.innerHTML=F.heart+'<span></span>';
const upd=()=>{const on=F.has(slug);h.classList.toggle('on',on);h.setAttribute('aria-pressed',String(on));h.querySelector('span').textContent=on?'در علاقه‌مندی‌هاست':'افزودن به علاقه‌مندی‌ها';h.title=on?'حذف از علاقه‌مندی‌ها':'افزودن به علاقه‌مندی‌ها'};
h.onclick=()=>F.toggle(slug);d.addEventListener('dt:fav',upd);upd();hero.append(h)}
let showFooter=true;
if(C.svc){const cont=d.querySelector('.app-container,.container');showFooter=!room;
if(cont&&!room){const cs=getComputedStyle(cont),mw=parseFloat(cs.maxWidth),pad=(parseFloat(cs.paddingLeft)||0)+(parseFloat(cs.paddingRight)||0),t=d.createElement('div');t.className='svc-top';t.style.width='calc(100% - '+pad+'px)';if(isFinite(mw))t.style.maxWidth=(cs.boxSizing==='border-box'?mw-pad:mw)+'px';
t.innerHTML='<nav class="crumb" aria-label="مسیر صفحه">'+crumbHTML+'</nav><section class="tool-hero"><span class="tool-icon">'+svg(C.icon)+'</span><div><div class="hero-h"></div><p></p></div></section>';
t.querySelector('.crumb span').textContent=C.title;t.querySelector('.hero-h').textContent=C.title;t.querySelector('p').textContent=C.desc;cont.before(t);heart(t.querySelector('.tool-hero'))}}
else{const main=d.querySelector('main.wrap')||d.querySelector('main'),title=(d.querySelector('h1')||{}).textContent||'';
if(main){const c=d.createElement('nav');c.className='crumb';c.setAttribute('aria-label','مسیر صفحه');c.innerHTML=crumbHTML;c.querySelector('span').textContent=title;main.prepend(c);heart(main.querySelector('.tool-hero,.hero'));
const me=TOOLS.find(t=>t.s===slug),pool=TOOLS.filter(t=>t.s!==slug),same=me?pool.filter(t=>t.c===me.c):[],rel=[...same.filter(t=>TOOLS.indexOf(t)>TOOLS.indexOf(me)),...same.filter(t=>TOOLS.indexOf(t)<TOOLS.indexOf(me)),...pool.filter(t=>!same.includes(t))].slice(0,4);
if(rel.length){const sec=d.createElement('section');sec.className='dt-promo';sec.innerHTML='<div class="dt-promo-head"><div><span>ادامه تجربه DAILY</span><h2>ابزارهای مرتبط</h2></div><p>ابزارهای دیگری که شاید به کارتان بیایند.</p></div><div class="dt-promo-grid"></div>';
const g=sec.querySelector('.dt-promo-grid');rel.forEach(t=>{const a=d.createElement('a');a.className='dt-promo-card';a.href=url(t.s);a.innerHTML='<span class="dt-promo-icon">'+svg(t.i)+'</span><b></b><small></small><em>مشاهده ابزار ←</em>';a.querySelector('b').textContent=t.t;a.querySelector('small').textContent=t.d;g.append(a)});main.append(sec)}}}
if(showFooter){const ft=d.createElement('footer');ft.className='footer';ft.innerHTML='<div class="footer-inner shell-w"><div class="footer-brand"><a class="brand" href="'+home+'">'+BRAND+'<span class="brand-name">DAILY<b>kit</b></span></a><p>ابزارهای ساده و کاربردی برای کارهای هر روز؛ سریع، رایگان و همیشه در دسترس.</p><span class="footer-made">بخشی از خانواده DAILYMOBILE.IR</span></div><nav class="footer-col"><h4>دسترسی سریع</h4><a href="'+home+'">صفحه اصلی</a><a href="'+home+'#categories">دسته‌بندی ابزارها</a><a href="'+home+'#tools">تمام ابزارها</a><a href="'+home+'#favorites">علاقه‌مندی‌ها</a></nav><nav class="footer-col"><h4>سرویس‌های دیلی</h4><a href="'+url('dailychat')+'">DAILYchat</a><a href="'+url('dailypaste')+'">DAILYpaste</a><a href="'+url('dailyfile')+'">DAILYfile</a><a href="'+url('daily-time')+'">DAILY Time</a><a href="'+url('daily-state')+'">DAILY State</a></nav><div class="footer-cta"><b>ابزار دلخواهت را پیدا نکردی؟</b><p>پیشنهادت را برای اضافه شدن ابزارهای جدید با ما در میان بگذار.</p><a href="mailto:hello@dailymobile.ir">ارسال پیشنهاد</a></div></div><div class="footer-bottom shell-w"><small></small><a class="to-top" href="#" id="toTop">بازگشت به بالا '+UP+'</a></div>';ft.querySelector('.footer-bottom small').textContent='© '+new Date().getFullYear()+' DAILYkit · بخشی از DAILYMOBILE.IR';
if(C.svc)b.append(ft);else(d.querySelector('main.wrap')||d.querySelector('main')||b).after(ft);d.getElementById('toTop').onclick=e=>{e.preventDefault();scrollTo({top:0,behavior:'smooth'})}}
try{const kx='dk-hit-'+slug;if(slug&&!sessionStorage.getItem(kx)){sessionStorage.setItem(kx,'1');const u=p+'/index.php?hit='+encodeURIComponent(slug);if(navigator.sendBeacon)navigator.sendBeacon(u);else fetch(u,{method:'POST',keepalive:true})}}catch(e){}
const sc=()=>hdr.classList.toggle('scrolled',scrollY>8);sc();addEventListener('scroll',sc,{passive:true});
const mb=d.getElementById('menuToggle'),nav=d.getElementById('mainNav');mb.onclick=()=>{const o=nav.classList.toggle('open');mb.classList.toggle('open',o);mb.setAttribute('aria-expanded',String(o))};
d.getElementById('themeToggle').onclick=()=>{if(C.svc&&typeof toggleTheme==='function'){toggleTheme()}else{const x=!b.classList.contains('dark');b.classList.toggle('dark',x);try{localStorage.setItem(k,x?'dark':'light')}catch(e){}}};
})();</script>
</body>
</html>