<?php
/*
|--------------------------------------------------------------------------
| DAILYchat Pro - Premium Secure Real-Time Chat Engine
|--------------------------------------------------------------------------
| Single File - SQLite Backend - AJAX Polling - No External Dependencies
|--------------------------------------------------------------------------
*/

session_start();
set_time_limit(0);
error_reporting(0);

if (!class_exists('SQLite3')) {
    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    exit('<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><title>نیاز به فعال‌سازی SQLite</title><body style="font-family:Tahoma,Arial,sans-serif;background:#f5f7fb;padding:40px;line-height:2"><main style="max-width:650px;margin:auto;background:#fff;padding:28px;border-radius:18px"><h2>ماژول SQLite در PHP فعال نیست</h2><p>برای اجرای این سرویس، افزونه <b>SQLite3</b> را از بخش Select PHP Version یا PHP Extensions در هاست فعال کنید و سپس صفحه را دوباره باز کنید.</p></main></body></html>');
}
$db = new SQLite3('chat_database.db');

// بهینه‌سازی دیتابیس برای تعداد کاربران بالا (جلوگیری از قفل شدن)
$db->busyTimeout(5000); 
$db->exec("PRAGMA journal_mode = WAL;"); 
$db->exec("PRAGMA synchronous = NORMAL;"); 
$db->exec("PRAGMA temp_store = MEMORY;");

// ایجاد یا بروزرسانی جدول اتاق‌ها
$db->exec("
CREATE TABLE IF NOT EXISTS rooms (
    id TEXT PRIMARY KEY,
    password_hash TEXT,
    created_at INTEGER
)
");

// ایجاد جدول پیام‌ها
$db->exec("
CREATE TABLE IF NOT EXISTS messages (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    room_id TEXT,
    sender_id TEXT,
    sender_name TEXT,
    msg_type TEXT,
    message TEXT,
    file_data BLOB,
    timestamp INTEGER,
    reply_to_id INTEGER DEFAULT NULL
)
");

// ایجاد جدول وضعیت آنلاین و تایپ کاربران
$db->exec("
CREATE TABLE IF NOT EXISTS typing_status (
    room_id TEXT,
    sender_id TEXT,
    sender_name TEXT,
    last_typing INTEGER,
    PRIMARY KEY (room_id, sender_id)
)
");

// ایجاد جدول برای کنترل درخواست‌ها و جلوگیری از اسپم ربات‌ها
$db->exec("
CREATE TABLE IF NOT EXISTS rate_limits (
    ip TEXT,
    action_time INTEGER
)
");

// افزودن ستون‌های کمکی برای سیستم تایپ و سین شدن پیام (تیک دوم) به صورت امن
@$db->exec("ALTER TABLE typing_status ADD COLUMN is_typing INTEGER DEFAULT 0");
@$db->exec("ALTER TABLE messages ADD COLUMN is_read INTEGER DEFAULT 0");

// ایندکس‌گذاری برای سرعت بخشیدن به خواندن پیام‌ها در شلوغی
$db->exec("CREATE INDEX IF NOT EXISTS idx_msg_room ON messages(room_id, id);");
$db->exec("CREATE INDEX IF NOT EXISTS idx_type_room ON typing_status(room_id, last_typing);");
$db->exec("CREATE INDEX IF NOT EXISTS idx_rate_ip ON rate_limits(ip);");

// پاکسازی خودکار ۲۴ ساعته
$old_time = time() - 86400;
$db->exec("DELETE FROM rooms WHERE created_at < $old_time");
$db->exec("DELETE FROM messages WHERE timestamp < $old_time");
$db->exec("DELETE FROM typing_status WHERE last_typing < " . (time() - 10));

function randomId($length = 12) {
    return substr(bin2hex(random_bytes($length)), 0, $length);
}

// مدیریت درخواست‌های API
if (isset($_GET['action'])) {
    header('Content-Type: application/json');
    $action = $_GET['action'];

    // ۱. ساخت اتاق جدید همراه با محافظت در برابر اسپم ربات‌ها
    if ($action === 'create_room') {
        $ip = $_SERVER['REMOTE_ADDR'];
        $time_window = time() - 3600; // محدودیت زمانی: ۱ ساعت گذشته
        
        // پاکسازی رکوردهای قدیمی برای سبک ماندن دیتابیس
        $db->exec("DELETE FROM rate_limits WHERE action_time < $time_window");
        
        // بررسی تعداد اتاق‌های ساخته شده توسط این IP در یک ساعت اخیر
        $stmtLimit = $db->prepare("SELECT COUNT(*) as count FROM rate_limits WHERE ip = :ip");
        $stmtLimit->bindValue(':ip', $ip, SQLITE3_TEXT);
        $count = $stmtLimit->execute()->fetchArray(SQLITE3_ASSOC)['count'];
        
        if ($count >= 5) { // حداکثر ۵ اتاق در هر ساعت برای هر IP
            echo json_encode(['status' => false, 'error' => 'شما به سقف مجاز ساخت اتاق رسیده‌اید. لطفاً کمی بعد تلاش کنید.']);
            exit;
        }

        $room_id = randomId();
        $password = $_POST['room_password'] ?? '';
        $pwd_hash = !empty($password) ? password_hash($password, PASSWORD_BCRYPT) : null;
        $current_time = time();

        $stmt = $db->prepare("INSERT INTO rooms (id, password_hash, created_at) VALUES (:id, :pwd, :chat)");
        $stmt->bindValue(':id', $room_id, SQLITE3_TEXT);
        $stmt->bindValue(':pwd', $pwd_hash, SQLITE3_TEXT);
        $stmt->bindValue(':chat', $current_time, SQLITE3_INTEGER);
        $stmt->execute();

        // ثبت IP کاربر پس از ساخت موفقیت‌آمیز اتاق
        $stmtLog = $db->prepare("INSERT INTO rate_limits (ip, action_time) VALUES (:ip, :ts)");
        $stmtLog->bindValue(':ip', $ip, SQLITE3_TEXT);
        $stmtLog->bindValue(':ts', time(), SQLITE3_INTEGER);
        $stmtLog->execute();

        $chat_link = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[SCRIPT_NAME]?room=$room_id";
        echo json_encode(['status' => true, 'link' => $chat_link, 'room_id' => $room_id]);
        exit;
    }

    // ۲. بررسی و تایید رمز عبور
    if ($action === 'unlock_room') {
        $room_id = $_POST['room_id'] ?? '';
        $password = $_POST['password'] ?? '';

        $stmt = $db->prepare("SELECT password_hash FROM rooms WHERE id = :id");
        $stmt->bindValue(':id', $room_id, SQLITE3_TEXT);
        $room = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

        if ($room && password_verify($password, $room['password_hash'])) {
            $_SESSION['unlocked_rooms'][$room_id] = true;
            echo json_encode(['status' => true]);
        } else {
            echo json_encode(['status' => false, 'error' => 'رمز عبور وارد شده اشتباه است.']);
        }
        exit;
    }

    // ۳. حذف فوری و کامل اتاق
    if ($action === 'destroy_room') {
        $room_id = $_POST['room_id'] ?? '';
        
        $stmt1 = $db->prepare("DELETE FROM rooms WHERE id = :id");
        $stmt1->bindValue(':id', $room_id, SQLITE3_TEXT);
        $stmt1->execute();

        $stmt2 = $db->prepare("DELETE FROM messages WHERE room_id = :id");
        $stmt2->bindValue(':id', $room_id, SQLITE3_TEXT);
        $stmt2->execute();

        $stmt3 = $db->prepare("DELETE FROM typing_status WHERE room_id = :id");
        $stmt3->bindValue(':id', $room_id, SQLITE3_TEXT);
        $stmt3->execute();

        unset($_SESSION['unlocked_rooms'][$room_id]);
        echo json_encode(['status' => true]);
        exit;
    }

    // ۴. احیای امن اتاق حذف شده
    if ($action === 'reactivate_room') {
        $room_id = $_POST['room_id'] ?? '';
        
        // پاکسازی کامل دیتای باقی مانده
        $stmt1 = $db->prepare("DELETE FROM messages WHERE room_id = :id");
        $stmt1->bindValue(':id', $room_id, SQLITE3_TEXT);
        $stmt1->execute();
        
        $stmt2 = $db->prepare("DELETE FROM typing_status WHERE room_id = :id");
        $stmt2->bindValue(':id', $room_id, SQLITE3_TEXT);
        $stmt2->execute();

        // بررسی اینکه اتاق وجود دارد یا کاملا حذف شده
        $chk = $db->prepare("SELECT password_hash FROM rooms WHERE id = :id");
        $chk->bindValue(':id', $room_id, SQLITE3_TEXT);
        $existing = $chk->execute()->fetchArray(SQLITE3_ASSOC);

        if ($existing) {
            $upd = $db->prepare("UPDATE rooms SET created_at = :ts WHERE id = :id");
            $upd->bindValue(':ts', time(), SQLITE3_INTEGER);
            $upd->bindValue(':id', $room_id, SQLITE3_TEXT);
            $upd->execute();
        } else {
            $ins = $db->prepare("INSERT INTO rooms (id, password_hash, created_at) VALUES (:id, NULL, :ts)");
            $ins->bindValue(':id', $room_id, SQLITE3_TEXT);
            $ins->bindValue(':ts', time(), SQLITE3_INTEGER);
            $ins->execute();
        }

        echo json_encode(['status' => true]);
        exit;
    }

    // بروزرسانی وضعیت هارت‌بیت
    if ($action === 'update_status') {
        $room_id = $_POST['room_id'] ?? '';
        $sender_id = $_POST['sender_id'] ?? '';
        $sender_name = $_POST['sender_name'] ?? '';
        $is_typing = intval($_POST['is_typing'] ?? 0);

        if(!empty($room_id) && !empty($sender_id)) {
            $stmt = $db->prepare("INSERT OR REPLACE INTO typing_status (room_id, sender_id, sender_name, last_typing, is_typing) VALUES (:room_id, :sender_id, :sender_name, :ts, :is_typing)");
            $stmt->bindValue(':room_id', $room_id, SQLITE3_TEXT);
            $stmt->bindValue(':sender_id', $sender_id, SQLITE3_TEXT);
            $stmt->bindValue(':sender_name', htmlspecialchars($sender_name, ENT_QUOTES, 'UTF-8'), SQLITE3_TEXT);
            $stmt->bindValue(':ts', time(), SQLITE3_INTEGER);
            $stmt->bindValue(':is_typing', $is_typing, SQLITE3_INTEGER);
            $stmt->execute();
        }
        echo json_encode(['status' => true]);
        exit;
    }

    // ۵. ارسال پیام
    if ($action === 'send_message') {
        $room_id = $_POST['room_id'] ?? '';
        $sender_id = $_POST['sender_id'] ?? '';
        $sender_name = $_POST['sender_name'] ?? 'ناشناس';
        $message_text = $_POST['message'] ?? '';
        $reply_to_id = !empty($_POST['reply_to_id']) ? intval($_POST['reply_to_id']) : null;
        
        $chk = $db->prepare("SELECT password_hash FROM rooms WHERE id = :r");
        $chk->bindValue(':r', $room_id, SQLITE3_TEXT);
        $room_info = $chk->execute()->fetchArray(SQLITE3_ASSOC);

        if (!$room_info) {
            echo json_encode(['status' => false, 'error' => 'اتاق یافت نشد، منقضی شده یا حذف شده است.']);
            exit;
        }

        $stmt = $db->prepare("INSERT INTO messages (room_id, sender_id, sender_name, msg_type, message, file_data, timestamp, reply_to_id) VALUES (:room_id, :sender_id, :sender_name, :msg_type, :message, :file_data, :ts, :reply_to_id)");
        $stmt->bindValue(':room_id', $room_id, SQLITE3_TEXT);
        $stmt->bindValue(':sender_id', $sender_id, SQLITE3_TEXT);
        $stmt->bindValue(':sender_name', htmlspecialchars($sender_name, ENT_QUOTES, 'UTF-8'), SQLITE3_TEXT);
        $stmt->bindValue(':ts', time(), SQLITE3_INTEGER);
        $stmt->bindValue(':reply_to_id', $reply_to_id, $reply_to_id !== null ? SQLITE3_INTEGER : SQLITE3_NULL);

        if (isset($_FILES['chat_file']) && $_FILES['chat_file']['error'] === UPLOAD_ERR_OK) {
            $file_mime = $_FILES['chat_file']['type'];
            $file_name = $_FILES['chat_file']['name'];
            $file_data = file_get_contents($_FILES['chat_file']['tmp_name']);

            if (strpos($file_mime, 'image/') === 0) {
                $stmt->bindValue(':msg_type', 'image', SQLITE3_TEXT);
            } else {
                $stmt->bindValue(':msg_type', 'file', SQLITE3_TEXT);
            }
            $stmt->bindValue(':message', htmlspecialchars($file_name, ENT_QUOTES, 'UTF-8'), SQLITE3_TEXT);
            $stmt->bindValue(':file_data', $file_data, SQLITE3_BLOB);
        } 
        elseif (isset($_FILES['chat_voice']) && $_FILES['chat_voice']['error'] === UPLOAD_ERR_OK) {
            $voice_data = file_get_contents($_FILES['chat_voice']['tmp_name']);
            $stmt->bindValue(':msg_type', 'voice', SQLITE3_TEXT);
            $stmt->bindValue(':message', 'Voice Message.ogg', SQLITE3_TEXT);
            $stmt->bindValue(':file_data', $voice_data, SQLITE3_BLOB);
        }
        else {
            if (trim($message_text) === '') {
                echo json_encode(['status' => false, 'error' => 'پیام نمی‌تواند خالی باشد.']);
                exit;
            }
            $stmt->bindValue(':msg_type', 'text', SQLITE3_TEXT);
            $stmt->bindValue(':message', htmlspecialchars($message_text, ENT_QUOTES, 'UTF-8'), SQLITE3_TEXT);
            $stmt->bindValue(':file_data', null, SQLITE3_BLOB);
        }

        $stmt->execute();
        echo json_encode(['status' => true]);
        exit;
    }

    // ۶. دریافت پیام‌های جدید
    if ($action === 'get_messages') {
        $room_id = $_GET['room_id'] ?? '';
        $last_id = intval($_GET['last_id'] ?? 0);
        $my_id = $_GET['my_id'] ?? '';

        $chk = $db->prepare("SELECT password_hash FROM rooms WHERE id = :r");
        $chk->bindValue(':r', $room_id, SQLITE3_TEXT);
        if (!$chk->execute()->fetchArray()) {
            echo json_encode(['status' => 'destroyed']);
            exit;
        }

        $upStmt = $db->prepare("UPDATE messages SET is_read = 1 WHERE room_id = :room_id AND sender_id != :my_id AND is_read = 0");
        $upStmt->bindValue(':room_id', $room_id, SQLITE3_TEXT);
        $upStmt->bindValue(':my_id', $my_id, SQLITE3_TEXT);
        $upStmt->execute();

        $mStmt = $db->prepare("SELECT MAX(id) as max_read FROM messages WHERE room_id = :room_id AND sender_id = :my_id AND is_read = 1");
        $mStmt->bindValue(':room_id', $room_id, SQLITE3_TEXT);
        $mStmt->bindValue(':my_id', $my_id, SQLITE3_TEXT);
        $mRes = $mStmt->execute()->fetchArray(SQLITE3_ASSOC);
        $max_read_id = $mRes ? intval($mRes['max_read']) : 0;

        $stmt = $db->prepare("SELECT id, sender_id, sender_name, msg_type, message, timestamp, reply_to_id, is_read FROM messages WHERE room_id = :room_id AND id > :last_id ORDER BY id ASC");
        $stmt->bindValue(':room_id', $room_id, SQLITE3_TEXT);
        $stmt->bindValue(':last_id', $last_id, SQLITE3_INTEGER);
        $res = $stmt->execute();

        $messages = [];
        while ($row = $res->fetchArray(SQLITE3_ASSOC)) {
            if (in_array($row['msg_type'], ['image', 'voice', 'file'])) {
                $row['file_src'] = $_SERVER['SCRIPT_NAME'] . "?action=get_file&msg_id=" . $row['id'] . "&room_id=" . $room_id;
            }
            $row['time_formatted'] = date('H:i', $row['timestamp']);
            
            $row['reply_to_text'] = null;
            $row['reply_to_name'] = null;
            if (!empty($row['reply_to_id'])) {
                $rStmt = $db->prepare("SELECT sender_name, msg_type, message FROM messages WHERE id = :rid");
                $rStmt->bindValue(':rid', $row['reply_to_id'], SQLITE3_INTEGER);
                $rRes = $rStmt->execute()->fetchArray(SQLITE3_ASSOC);
                if ($rRes) {
                    $row['reply_to_name'] = $rRes['sender_name'];
                    if($rRes['msg_type'] === 'image') $row['reply_to_text'] = '📷 تصویر ارسالی';
                    elseif($rRes['msg_type'] === 'voice') $row['reply_to_text'] = '🎵 پیام صوتی';
                    elseif($rRes['msg_type'] === 'file') $row['reply_to_text'] = '📁 فایل پیوست';
                    else $row['reply_to_text'] = $rRes['message'];
                }
            }
            $messages[] = $row;
        }

        $tStmt = $db->prepare("SELECT sender_name FROM typing_status WHERE room_id = :room_id AND sender_id != :my_id AND last_typing > :limit AND is_typing = 1");
        $tStmt->bindValue(':room_id', $room_id, SQLITE3_TEXT);
        $tStmt->bindValue(':my_id', $my_id, SQLITE3_TEXT);
        $tStmt->bindValue(':limit', time() - 4, SQLITE3_INTEGER);
        $tRes = $tStmt->execute();
        
        $typing_users = [];
        while($tRow = $tRes->fetchArray(SQLITE3_ASSOC)){
            $typing_users[] = $tRow['sender_name'];
        }

        $oStmt = $db->prepare("SELECT COUNT(DISTINCT sender_id) as online_count FROM typing_status WHERE room_id = :room_id AND last_typing > :limit");
        $oStmt->bindValue(':room_id', $room_id, SQLITE3_TEXT);
        $oStmt->bindValue(':limit', time() - 4, SQLITE3_INTEGER);
        $oRes = $oStmt->execute()->fetchArray(SQLITE3_ASSOC);
        $online_count = $oRes ? intval($oRes['online_count']) : 1;
        if ($online_count < 1) $online_count = 1;

        echo json_encode([
            'status' => true, 
            'messages' => $messages, 
            'typing_users' => $typing_users, 
            'online_count' => $online_count,
            'max_read_id' => $max_read_id
        ]);
        exit;
    }

    // ۷. رندر امن فایل‌ها
    if ($action === 'get_file') {
        $msg_id = intval($_GET['msg_id'] ?? 0);
        $room_id = $_GET['room_id'] ?? '';

        $chk = $db->prepare("SELECT password_hash FROM rooms WHERE id = :r");
        $chk->bindValue(':r', $room_id, SQLITE3_TEXT);
        if (!$chk->execute()->fetchArray()) exit;

        $stmt = $db->prepare("SELECT file_data, message, msg_type FROM messages WHERE id = :id");
        $stmt->bindValue(':id', $msg_id, SQLITE3_INTEGER);
        $file = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

        if ($file && $file['file_data']) {
            if($file['msg_type'] === 'image') {
                header("X-Content-Type-Options: nosniff");
                header("Content-Type: image/jpeg");
            } elseif($file['msg_type'] === 'voice') {
                header("Content-Type: audio/ogg");
            } else {
                header("Content-Type: application/octet-stream");
                header("Content-Disposition: attachment; filename=\"" . $file['message'] . "\"");
            }
            echo $file['file_data'];
        }
        exit;
    }
}

// بررسی وضعیت اتاق
$current_room = $_GET['room'] ?? null;
$room_exists = false;
$is_locked = false;

if ($current_room) {
    $stmt = $db->prepare("SELECT password_hash FROM rooms WHERE id = :id");
    $stmt->bindValue(':id', $current_room, SQLITE3_TEXT);
    $room_data = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
    if ($room_data) {
        $room_exists = true;
        if (!empty($room_data['password_hash']) && !isset($_SESSION['unlocked_rooms'][$current_room])) {
            $is_locked = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>DAILYchat Pro - سیستم چت زنده موقت و امن</title>
<style>
/* تغییر متغیرهای رنگی به تم قرمز/نارنجی DAILYchat Pro */
:root {
    --bg: #f4f6f9; --card: #ffffff; --input-bg: #f8fafc; --text: #1e293b; --muted: #64748b;
    --border: #e2e8f0; --primary: #ef4444; --primary-hover: #dc2626; --btn-text: #ffffff;
    --success-bg: #f0fdf4; --success-border: #bbf7d0; --success-text: #166534;
    --error-bg: #fef2f2; --error-border: #fca5a5; --error-text: #991b1b;
    --radius-lg: 24px; --radius-md: 16px;
    --shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
    --msg-inbound: #ffffff; --msg-outbound: #fee2e2; --msg-outbound-text: #991b1b; --reply-preview-bg: #f1f5f9;
}
body.dark {
    --bg: #090d16; --card: #111827; --input-bg: #1f2937; --text: #f3f4f6; --muted: #9ca3af;
    --border: #374151; --primary: #ef4444; --primary-hover: #dc2626; --btn-text: #ffffff;
    --success-bg: rgba(22, 101, 52, 0.2); --success-border: #16a34a; --success-text: #4ade80;
    --error-bg: rgba(153, 27, 27, 0.2); --error-border: #ef4444; --error-text: #fca5a5;
    --shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
    --msg-inbound: #1f2937; --msg-outbound: rgba(239, 68, 68, 0.15); --msg-outbound-text: #fecaca; --reply-preview-bg: #1f2937;
}

* { margin: 0; padding: 0; box-sizing: border-box; font-family: system-ui, -apple-system, sans-serif; -webkit-tap-highlight-color: transparent; }
body { background: var(--bg); color: var(--text); min-height: 100vh; display: flex; flex-direction: column; transition: background 0.3s ease, color 0.3s ease; }
.navbar { width: 100%; max-width: 900px; margin: 0 auto; padding: 24px 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); }
.logo-area { display: flex; align-items: center; gap: 12px; text-decoration: none; }
/* بروزرسانی گرادیانت لوگو مطابق درخواست */
.logo-icon { background: linear-gradient(135deg, #ef4444, #f97316); color: #ffffff; width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 20px; box-shadow: 0 4px 12px rgba(239, 68, 68, 0.25); }
.logo-text { font-size: 20px; font-weight: 800; color: var(--text); letter-spacing: -0.5px; }
.theme-btn { background: var(--card); border: 1px solid var(--border); color: var(--text); width: 40px; height: 40px; border-radius: 12px; cursor: pointer; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow); transition: all 0.2s ease; }
.theme-btn:hover { border-color: var(--primary); }

.container { width: 100%; max-width: 900px; margin: 0 auto; padding: 24px 15px; flex: 1; display: flex; flex-direction: column; }

/* 🌟 انیمیشن نرم ورود متریال برای کارت‌ها */
@keyframes cardAppear {
    from { opacity: 0; transform: translateY(12px) scale(0.98); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

.card { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 32px; box-shadow: var(--shadow); transition: background 0.3s ease, border-color 0.3s ease; animation: cardAppear 0.35s cubic-bezier(0.4, 0, 0.2, 1) forwards; }
h1 { font-size: 24px; font-weight: 800; margin-bottom: 8px; background: linear-gradient(to left, var(--text), var(--muted)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
.desc { color: var(--muted); font-size: 14px; margin-bottom: 25px; line-height: 1.6; }
label.field-label { font-size: 13px; color: var(--text); margin-bottom: 8px; display: block; font-weight: 600; }
.text-input { width: 100%; background: var(--input-bg); border: 1px solid var(--border); color: var(--text); border-radius: var(--radius-md); padding: 16px; font-size: 14px; outline: none; transition: all 0.3s; }
.text-input:focus { border-color: var(--primary); background: var(--card); box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.08); }

/* بروزرسانی دکمه‌های اصلی به گرادیانت نارنجی/قرمز */
.action-btn { width: 100%; background: linear-gradient(135deg, var(--primary), #f97316); color: var(--btn-text); border: none; padding: 18px; font-size: 15px; font-weight: 700; border-radius: var(--radius-md); cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 10px; box-shadow: 0 4px 15px rgba(239, 68, 68, 0.2); transition: all 0.3s ease; margin-top: 24px; }
.action-btn:hover { opacity: 0.95; transform: translateY(-2px); box-shadow: 0 6px 20px rgba(239, 68, 68, 0.3); }

.result-box { display: none; margin-top: 30px; background: var(--success-bg); border: 1px solid var(--success-border); padding: 24px; border-radius: var(--radius-md); animation: fadeIn 0.4s cubic-bezier(0.16, 1, 0.3, 1); }
.result-box h3 { font-size: 15px; color: var(--success-text); margin-bottom: 14px; display: flex; align-items: center; gap: 8px; }
.flex-input { display: flex; gap: 12px; }
.flex-input input { flex: 1; padding: 14px; border-radius: var(--radius-md); border: 1px solid var(--success-border); background: var(--card); color: var(--text); font-weight: 600; direction: ltr; outline: none; min-width: 0;}
.error-box { display: none; margin-top: 20px; background: var(--error-bg); border: 1px solid var(--error-border); color: var(--error-text); padding: 16px; border-radius: var(--radius-md); font-size: 14px; font-weight: 600; }

.chat-wrapper { display: flex; flex-direction: column; height: 75vh; min-height: 520px; background: var(--card); border: 1px solid var(--border); border-radius: var(--radius-lg); box-shadow: var(--shadow); overflow: hidden; position: relative; transition: background 0.3s, border-color 0.3s; animation: cardAppear 0.35s cubic-bezier(0.4, 0, 0.2, 1) forwards; }
.chat-header { padding: 16px 20px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; background: var(--card); z-index: 10; }
.chat-room-status { display: flex; flex-direction: column; gap: 4px; }
.chat-room-status .room-title { font-size: 15px; font-weight: 700; color: var(--text); display: flex; align-items: center; gap: 8px; }
.status-dot { width: 8px; height: 8px; background: #10b981; border-radius: 50%; display: inline-block; animation: pulse 2s infinite; }
.online-counter { font-size: 12px; color: var(--muted); font-weight: 500; display: flex; align-items: center; gap: 4px; }
.header-actions { display: flex; gap: 8px; }
.header-btn { background: var(--input-bg); border: 1px solid var(--border); color: var(--text); padding: 8px 14px; font-size: 13px; font-weight: 600; border-radius: 12px; cursor: pointer; display: flex; align-items: center; gap: 6px; transition: all 0.2s ease; }
.header-btn:hover { background: var(--border); }
.header-btn.danger { background: rgba(239, 68, 68, 0.1); border-color: rgba(239, 68, 68, 0.2); color: #ef4444; }
.header-btn.danger:hover { background: #ef4444; color: #ffffff; }

.chat-messages { flex: 1; padding: 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 14px; background: var(--input-bg); }
.msg-row { display: flex; align-items: flex-end; gap: 10px; width: 100%; position: relative; max-width: 80%; animation: fadeIn 0.25s cubic-bezier(0.16, 1, 0.3, 1); }
.msg-row.outbound { margin-right: auto; flex-direction: row-reverse; }
.msg-row.inbound { margin-left: auto; }
.msg-avatar { width: 36px; height: 36px; border-radius: 12px; color: #ffffff; font-weight: 700; font-size: 13px; display: flex; align-items: center; justify-content: center; user-select: none; flex-shrink: 0; box-shadow: 0 4px 10px rgba(0, 0, 0, 0.05); }
.msg-container { display: flex; flex-direction: column; min-width: 0; max-width: 100%; }

.msg-bubble { width: 100%; padding: 12px 16px; border-radius: 18px; font-size: 14.5px; line-height: 1.6; word-break: break-word; overflow-wrap: anywhere; white-space: pre-wrap; position: relative; box-shadow: 0 2px 5px rgba(0, 0, 0, 0.02); user-select: text; -webkit-user-select: text; }
.msg-bubble.inbound { background: var(--msg-inbound); color: var(--text); border-bottom-right-radius: 4px; border: 1px solid var(--border); }
.msg-bubble.outbound { background: var(--msg-outbound); color: var(--msg-outbound-text); border-bottom-left-radius: 4px; }
.msg-author { display: block; font-size: 11.5px; font-weight: 700; margin-bottom: 4px; color: var(--primary); }

.msg-reply-quote { background: rgba(0, 0, 0, 0.04); border-right: 3px solid var(--primary); padding: 6px 12px; border-radius: 8px; font-size: 12.5px; margin-bottom: 8px; opacity: 0.9; }
body.dark .msg-reply-quote { background: rgba(255, 255, 255, 0.05); }
.reply-quote-name { font-weight: 700; display: block; font-size: 11px; margin-bottom: 2px; }
.voice-player { display: flex; align-items: center; padding: 4px 0; width: 220px; max-width: 100%; }
.voice-player audio { width: 100%; height: 34px; outline: none; }
.file-attachment { display: flex; align-items: center; gap: 10px; padding: 4px 0; text-decoration: none; color: inherit; }
.file-info { display: flex; flex-direction: column; min-width: 0; }
.file-name-text { font-size: 13.5px; font-weight: 700; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.file-download-lbl { font-size: 11px; opacity: 0.7; margin-top: 2px; }

.msg-footer-inner { display: flex; align-items: center; gap: 6px; margin-top: 5px; font-size: 10px; opacity: 0.6; font-weight: 500; }
.msg-ticks { font-size: 11px; margin-right: auto; font-weight: 800; letter-spacing: -1px; display: inline-block; }
.msg-ticks.read { color: #3b82f6; opacity: 1; }
body.dark .msg-ticks.read { color: #60a5fa; }
.copy-msg-btn { background: none; border: none; color: inherit; cursor: pointer; padding: 3px; border-radius: 4px; transition: all 0.2s; display: flex; align-items: center; justify-content: center; margin-right: 4px; opacity: 0.6; }
.copy-msg-btn:hover { opacity: 1; background: rgba(0,0,0,0.08); }
body.dark .copy-msg-btn:hover { background: rgba(255,255,255,0.15); }

.msg-bubble img { max-width: 100%; max-height: 280px; border-radius: 12px; margin-top: 6px; display: block; cursor: pointer; }
.chat-footer { padding: 16px 20px; border-top: 1px solid var(--border); background: var(--card); display: flex; flex-direction: column; width: 100%; }
.typing-indicator-bar { font-size: 12px; color: var(--muted); margin-bottom: 8px; padding: 0 4px; font-weight: 500; min-height: 18px; }
.reply-preview-bar { display: none; background: var(--reply-preview-bg); border-right: 4px solid var(--primary); padding: 10px 14px; font-size: 13px; margin-bottom: 10px; border-radius: 12px; width: 100%; }
.reply-preview-content { display: flex; justify-content: space-between; align-items: center; gap: 10px; width: 100%; }
.reply-preview-text { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1; min-width: 0; }
.reply-preview-text b { color: var(--primary); display: block; font-size: 11px; margin-bottom: 2px; }

#chatForm { width: 100%; margin: 0; padding: 0; }
.chat-input-row { display: flex; gap: 8px; align-items: center; width: 100%; }
.chat-text-input { flex: 1; min-width: 0; background: var(--input-bg); border: 1px solid var(--border); color: var(--text); border-radius: 14px; padding: 12px 16px; font-size: 14px; outline: none; transition: all 0.2s ease; }
.chat-text-input:focus { border-color: var(--primary); background: var(--card); box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.08); }

.icon-btn { background: var(--input-bg); border: 1px solid var(--border); color: var(--text); width: 44px; height: 44px; border-radius: 14px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s ease; flex-shrink: 0; }
.icon-btn:hover { border-color: var(--primary); background: var(--border); }
.icon-btn.submit-btn { background: var(--primary); color: #ffffff; border: none; }
.icon-btn.submit-btn:hover { background: var(--primary-hover); transform: scale(1.02); }
.icon-btn.recording { background: #ef4444 !important; border-color: #ef4444 !important; color: #ffffff !important; animation: pulse 1s infinite; }

.emoji-panel { display: none; grid-template-columns: repeat(7, 1fr); gap: 8px; padding: 12px; background: var(--card); border: 1px solid var(--border); border-radius: 14px; margin-bottom: 10px; max-height: 120px; overflow-y: auto; width: 100%; }
.emoji-item { text-align: center; font-size: 20px; cursor: pointer; padding: 4px; border-radius: 8px; transition: background 0.15s; }
.emoji-item:hover { background: var(--input-bg); }

.info-section { margin-top: 30px; display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
.info-card { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius-md); padding: 20px; box-shadow: var(--shadow); }
.info-card h4 { font-size: 15px; font-weight: 700; margin-bottom: 10px; display: flex; align-items: center; gap: 8px; color: var(--primary); }
.info-card p { font-size: 13px; color: var(--muted); line-height: 1.7; }
.footer { text-align: center; padding: 40px 0 20px; font-size: 13px; color: var(--muted); font-weight: 500; border-top: 1px solid var(--border); margin-top: auto; }

.svg-icon { display: block; }
.header-btn svg { margin-left: 4px; }
.icon-btn svg { width: 20px; height: 20px; }

/* 🌟 استایل جدید و مدرن Snackbar (Toast) منطبق با داشبورد */
#customToast {
    position: fixed; bottom: -60px; left: 50%; transform: translateX(-50%);
    background: #1e293b; color: #ffffff; padding: 12px 24px;
    border-radius: var(--radius-md); font-size: 13.5px; font-weight: 700;
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.2); z-index: 1100;
    transition: bottom 0.3s cubic-bezier(0.4, 0, 0.2, 1), opacity 0.3s ease;
    opacity: 0; display: flex; align-items: center; justify-content: center; pointer-events: none;
}
body.dark #customToast { background: #f3f4f6; color: #0b0f19; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.4); }
#customToast.show { bottom: 24px; opacity: 1; }

.msg-bubble a { color: var(--primary); text-decoration: underline; word-break: break-all; }
.msg-bubble.outbound a { color: inherit; font-weight: bold; }

/* 🌟 افکت‌های موجی متریال دیزاین (Ripple Effect) */
.ripple { position: relative; overflow: hidden; }
.ripple-wave {
    position: absolute; border-radius: 50%; background: rgba(255, 255, 255, 0.3);
    transform: scale(0); animation: ripple-animation 0.55s linear; pointer-events: none;
}
.icon-btn .ripple-wave, .header-btn .ripple-wave, .theme-btn .ripple-wave { background: rgba(0, 0, 0, 0.08); }
body.dark .icon-btn .ripple-wave, body.dark .header-btn .ripple-wave, body.dark .theme-btn .ripple-wave { background: rgba(255, 255, 255, 0.15); }
.action-btn .ripple-wave, .icon-btn.submit-btn .ripple-wave { background: rgba(255, 255, 255, 0.3); }

@keyframes ripple-animation { to { transform: scale(4); opacity: 0; } }
@keyframes fadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }
@keyframes pulse { 0% { transform: scale(0.96); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.5); } 70% { transform: scale(1); box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); } 100% { transform: scale(0.96); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); } }

@media(max-width: 680px) { 
    .info-section { grid-template-columns: 1fr; } .card { padding: 20px; } .flex-input { flex-direction: column; } 
    .chat-wrapper { height: 76vh; min-height: 460px; border-radius: 16px; } 
    .chat-header { padding: 12px 14px; } .chat-messages { padding: 14px; gap: 10px; }
    .msg-row { max-width: 88%; gap: 8px; } .msg-avatar { width: 32px; height: 32px; border-radius: 10px; font-size: 12px; }
    .msg-bubble { padding: 10px 14px; font-size: 14px; border-radius: 16px; }
    .voice-player { width: 180px; } .chat-footer { padding: 12px 14px; }
    .icon-btn { width: 40px; height: 40px; }
    .chat-text-input { padding: 10px 14px; font-size: 14px; border-radius: 12px; }
    .header-btn { padding: 6px 10px; font-size: 11.5px; border-radius: 10px; }
    .header-btn span:not(.status-dot) { display: none; }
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

<div id="customToast"></div>

<div class="navbar">
    <a href="?" class="logo-area">
        <div class="logo-icon">C</div>
        <div class="logo-text">DAILYchat</div>
    </a>
    <button class="theme-btn ripple" onclick="toggleTheme()" onmousedown="createRipple(event)" id="themeBtn" aria-label="تغییر پوسته شب و روز">
        <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
    </button>
</div>

<div class="container">
    <div class="error-box" id="errorBox"></div>

    <?php if (!$current_room): ?>
        <div class="card">
            <h1>اتاق گفتگوی زنده، امن و موقت خود را بسازید</h1>
            <div class="desc">بدون نیاز به ثبت‌نام، یک اتاق خصوصی ایجاد کنید، لینک آن را برای دوست خود بفرستید و به صورت ایزوله گفتگو کنید.</div>

            <form id="createRoomForm" onsubmit="createNewRoom(event)">
                <div style="margin-bottom: 20px;">
                    <label class="field-label">
                        <svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" stroke-width="2" fill="none" style="display:inline-block; vertical-align:middle;"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                        رمز عبور اتاق گفتگو (اختیاری)
                    </label>
                    <input type="password" id="roomPasswordInput" class="text-input" placeholder="اگر می‌خواهید اتاق قفل باشد، رمزی وارد کنید..." dir="rtl">
                </div>
                <button type="submit" class="action-btn ripple" onmousedown="createRipple(event)" id="createRoomBtn">
                    <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="16"></line><line x1="8" y1="12" x2="16" y2="12"></line></svg>
                        ساخت فوری اتاق گفتگو خصوصی
                </button>
            </form>

            <div class="result-box" id="resultBox">
                <h3>اتاق شما آماده شد! لینک زیر را برای دوست خود بفرستید:</h3>
                <div class="flex-input">
                    <input type="text" id="resultLink" readonly>
                    <button type="button" class="action-btn ripple" onmousedown="createRipple(event)" onclick="copyLink()" style="margin:0; width:auto; white-space:nowrap; padding:0 24px;">
                        <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                        کپی لینک
                    </button>
                </div>
                <a id="enterChatBtn" href="#" class="action-btn ripple" onmousedown="createRipple(event)" style="background: #10b981; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2); text-decoration: none; margin-top:15px;">
                    <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
                    ورود به اتاق گفتگو
                </a>
            </div>
        </div>

        <div class="info-section">
            <div class="info-card">
                <h4>🛡️ امنیت در سطح پایگاه‌ داده اختصاصی</h4>
                <p>تمام پیام‌ها و تصاویر شما به صورت ایزوله و در حافظه امن ذخیره می‌شوند. هیچ فایلی در دایرکتوری‌های عمومی سرور آپلود نمی‌شود.</p>
            </div>
            <div class="info-card">
                <h4>⏱️ خودتخریبی و انقضای خودکار</h4>
                <p>نیازی به حذف گفتگوها نیست. دیتابیس به صورت کاملاً خودکار تمامی پیام‌ها و اتاق‌های ایجاد شده را پس از گذشت ۲۴ ساعت برای همیشه نابود می‌کند.</p>
            </div>
        </div>

    <?php else: ?>
        <?php if ($room_exists): ?>
            
            <div class="card" id="nameGateCard" style="max-width: 500px; margin: 40px auto 0; text-align: center; display: none;">
                <svg viewBox="0 0 24 24" width="48" height="48" stroke="var(--primary)" stroke-width="1.5" fill="none" style="margin-bottom:15px;"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                <h1>نام مستعار شما؟</h1>
                <div class="desc">لطفاً برای متمایز شدن پیام‌هایتان در گفتگو، یک نام برای خود انتخاب کنید.</div>
                <form onsubmit="saveNickname(event)">
                    <input type="text" id="nicknameInput" class="text-input" placeholder="نام خود را اینجا بنویسید..." style="text-align: center;" required maxlength="25">
                    <button type="submit" class="action-btn ripple" onmousedown="createRipple(event)">تایید و ورود به اتاق چت</button>
                </form>
            </div>

            <?php if ($is_locked): ?>
                <div class="card" id="passwordGateCard" style="max-width: 500px; margin: 40px auto 0; text-align: center;">
                    <svg viewBox="0 0 24 24" width="48" height="48" stroke="var(--primary)" stroke-width="1.5" fill="none" style="margin-bottom:15px;"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    <h1>این اتاق گفتگو قفل است</h1>
                    <div class="desc">برای ورود به این گفتگو باید رمز عبور تعیین شده توسط سازنده را وارد نمایید.</div>
                    
                    <form onsubmit="unlockRoom(event)">
                        <input type="password" id="gatePasswordInput" class="text-input" placeholder="رمز عبور اتاق را وارد کنید..." style="text-align: center;" required>
                        <button type="submit" class="action-btn ripple" onmousedown="createRipple(event)">تأیید و ورود به چت</button>
                    </form>
                </div>
            <?php else: ?>
                <div class="chat-wrapper" id="mainChatArea" style="display: none;">
                    <div class="chat-header">
                        <div class="chat-room-status">
                            <div class="room-title">
                                <span class="status-dot"></span>
                                <span>اتاق: <?= htmlspecialchars($current_room) ?></span>
                            </div>
                            <div class="online-counter" id="onlineCounter">۱ نفر آنلاین</div>
                        </div>
                        <div class="header-actions">
                            <button class="header-btn ripple" onmousedown="createRipple(event)" onclick="copyCurrentLink()">
                                <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                                <span>کپی لینک</span>
                            </button>
                            <button class="header-btn danger ripple" onmousedown="createRipple(event)" onclick="destroyRoomInstant()">
                                <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                <span>حذف کامل</span>
                            </button>
                        </div>
                    </div>

                    <div class="chat-messages" id="chatMessages"></div>

                    <div class="chat-footer">
                        <div class="typing-indicator-bar" id="typingIndicatorBar"></div>

                        <div class="reply-preview-bar" id="replyPreviewBar">
                            <div class="reply-preview-content">
                                <div class="reply-preview-text" id="replyPreviewText"></div>
                                <span style="cursor:pointer; font-size:12px; padding: 5px; flex-shrink: 0;" onclick="cancelReply()">❌</span>
                            </div>
                        </div>

                        <div class="emoji-panel" id="emojiPanel">
                            <div class="emoji-item" onclick="insertEmoji('😊')">😊</div>
                            <div class="emoji-item" onclick="insertEmoji('😂')">😂</div>
                            <div class="emoji-item" onclick="insertEmoji('❤️')">❤️</div>
                            <div class="emoji-item" onclick="insertEmoji('👍')">👍</div>
                            <div class="emoji-item" onclick="insertEmoji('🔥')">🔥</div>
                            <div class="emoji-item" onclick="insertEmoji('🎉')">🎉</div>
                            <div class="emoji-item" onclick="insertEmoji('🤔')">🤔</div>
                            <div class="emoji-item" onclick="insertEmoji('😢')">😢</div>
                            <div class="emoji-item" onclick="insertEmoji('😎')">😎</div>
                            <div class="emoji-item" onclick="insertEmoji('✨')">✨</div>
                        </div>

                        <form id="chatForm" onsubmit="sendChatMessage(event)" enctype="multipart/form-data">
                            <div class="chat-input-row">
                                <button type="button" class="icon-btn ripple" onmousedown="createRipple(event)" onclick="toggleEmojiPanel()" title="ایموجی" aria-label="باز کردن پنل ایموجی">
                                    <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon"><circle cx="12" cy="12" r="10"></circle><path d="M8 14s1.5 2 4 2 4-2 4-2"></path><line x1="9" y1="9" x2="9.01" y2="9"></line><line x1="15" y1="9" x2="15.01" y2="9"></line></svg>
                                </button>
                                
                                <label class="icon-btn ripple" onmousedown="createRipple(event)" style="cursor: pointer;" title="ارسال عکس یا فایل" aria-label="ارسال فایل">
                                    <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path></svg>
                                    <input type="file" id="chatFileInput" name="chat_file" accept="*/*" style="display: none;" onchange="uploadFileInstant()">
                                </label>

                                <button type="button" class="icon-btn ripple" onmousedown="createRipple(event)" id="voiceRecordBtn" onclick="toggleVoiceRecording()" title="ضبط صدا" aria-label="ارسال ویس">
                                    <svg id="micIcon" viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path><path d="M19 10v2a7 7 0 0 1-14 0v-2"></path><line x1="12" y1="19" x2="12" y2="23"></line><line x1="8" y1="23" x2="16" y2="23"></line></svg>
                                    <svg id="stopIcon" viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon" style="display:none;"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect></svg>
                                </button>

                                <input type="text" id="chatMessageInput" name="message" class="chat-text-input" placeholder="پیام خود را بنویسید..." autocomplete="off" oninput="notifyTyping()">
                                
                                <button type="submit" class="icon-btn submit-btn ripple" onmousedown="createRipple(event)" title="ارسال" aria-label="ارسال پیام">
                                    <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon" style="transform: rotate(45deg); margin-left:-3px; margin-bottom:-2px;"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            <?php endif; ?>

        <?php else: ?>
            <div class="card" style="text-align: center; max-width: 500px; margin: 40px auto 0;">
                <div style="margin-bottom: 15px; display: flex; justify-content: center; color: var(--error-text);">
                    <svg viewBox="0 0 24 24" width="64" height="64" stroke="currentColor" stroke-width="1.5" fill="none"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                </div>
                <h1 style="background:none; -webkit-text-fill-color:initial; color:var(--error-text);">اتاق منقضی یا حذف شده</h1>
                <div class="desc">این اتاق گفتگو وجود ندارد، زمان آن به پایان رسیده یا حذف شده است. <b>تمامی پیام‌های قبلی برای امنیت پاک شده‌اند.</b></div>
                
                <div style="display: flex; gap: 12px; margin-top: 24px; flex-direction: column;">
                    <button onclick="reactivateRoom('<?= htmlspecialchars($current_room) ?>')" class="action-btn ripple" onmousedown="createRipple(event)" style="margin-top: 0; background: #10b981; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.2);">
                        <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon"><polyline points="23 4 23 10 17 10"></polyline><polyline points="1 20 1 14 7 14"></polyline><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path></svg>
                        فعال‌سازی مجدد همین اتاق
                    </button>
                    <a href="?" class="action-btn ripple" onmousedown="createRipple(event)" style="background: var(--input-bg); color: var(--text); border: 1px solid var(--border); text-decoration: none; margin-top: 0; box-shadow: none;">
                        <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="16"></line><line x1="8" y1="12" x2="16" y2="12"></line></svg>
                        ساخت اتاق جدید
                    </a>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<div class="footer">DAILYchat PRO — امن، سریع و مینی‌مال (۱۰۰٪ مستقل)</div>

<script>
// ۱. مرتب‌سازی آدرس‌دهی
const apiPath = window.location.pathname;

const SvgIcons = {
    copy: '<svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>',
    check: '<svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>',
    attach: '<svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2" fill="none"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path></svg>',
    voice: '<svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2" fill="none"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path></svg>'
};

if(!localStorage.getItem('chat_user_id')){
    localStorage.setItem('chat_user_id', 'user_' + Math.random().toString(36).substring(2, 11));
}
const mySenderId = localStorage.getItem('chat_user_id');
const roomId = "<?= $current_room ?>";
let lastMessageId = 0;
let activeReplyId = null;

let amITyping = false;
let typingTimeout = null;

let mediaRecorder = null;
let voiceChunks = [];
let isRecording = false;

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

// ۲. جایگزین هشدار Alert با Toast ارتقا یافته متریال
let toastTimeout;
function showToast(message) {
    const toast = document.getElementById("customToast");
    toast.innerText = message;
    toast.classList.add("show");
    clearTimeout(toastTimeout);
    toastTimeout = setTimeout(() => { 
        toast.classList.remove("show"); 
    }, 2800);
}

// ۳. تابع پیش‌نمایش لینک (تبدیل متن به تگ a)
function linkify(text) {
    const urlRegex = /(https?:\/\/[^\s]+)/g;
    return text.replace(urlRegex, function(url) {
        return '<a href="' + url + '" target="_blank" rel="noopener noreferrer">' + url + '</a>';
    });
}

function toggleTheme(){
    document.body.classList.toggle('dark');
    const isDark = document.body.classList.contains('dark');
    const themeBtn = document.getElementById('themeBtn');
    if (isDark) {
        themeBtn.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>';
    } else {
        themeBtn.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>';
    }
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
}

function generateAvatarColor(str) {
    let hash = 0;
    for (let i = 0; i < str.length; i++) {
        hash = str.charCodeAt(i) + ((hash << 5) - hash);
    }
    const colors = ['#ef4444', '#f97316', '#f59e0b', '#10b981', '#06b6d4', '#4f46e5', '#8b5cf6', '#ec4899'];
    return colors[Math.abs(hash) % colors.length];
}

function playNotificationSound() {
    try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = audioCtx.createOscillator();
        const gainNode = audioCtx.createGain();
        oscillator.type = 'sine';
        oscillator.frequency.setValueAtTime(587.33, audioCtx.currentTime);
        gainNode.gain.setValueAtTime(0.08, audioCtx.currentTime);
        gainNode.gain.exponentialRampToValueAtTime(0.00001, audioCtx.currentTime + 0.15);
        oscillator.connect(gainNode);
        gainNode.connect(audioCtx.destination);
        oscillator.start();
        oscillator.stop(audioCtx.currentTime + 0.15);
    } catch(e) {}
}

function notifyTyping() {
    if (!amITyping) {
        amITyping = true;
        sendStatusHeartbeat();
    }
    clearTimeout(typingTimeout);
    typingTimeout = setTimeout(() => {
        amITyping = false;
        sendStatusHeartbeat();
    }, 1500); 
}

function sendStatusHeartbeat() {
    if(!roomId) return;
    const formData = new FormData();
    formData.append('room_id', roomId);
    formData.append('sender_id', mySenderId);
    formData.append('sender_name', localStorage.getItem('chat_nickname') || 'ناشناس');
    formData.append('is_typing', amITyping ? '1' : '0');
    fetch(apiPath + '?action=update_status', { method: 'POST', body: formData });
}

function toggleVoiceRecording() {
    const vBtn = document.getElementById('voiceRecordBtn');
    const micIcon = document.getElementById('micIcon');
    const stopIcon = document.getElementById('stopIcon');
    
    if (!isRecording) {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showToast('مرورگر شما یا پروتکل امنیتی اجازه استفاده از میکروفون را نمی‌دهد.');
            return;
        }
        navigator.mediaDevices.getUserMedia({ audio: true })
        .then(stream => {
            mediaRecorder = new MediaRecorder(stream);
            voiceChunks = [];
            mediaRecorder.ondataavailable = e => voiceChunks.push(e.data);
            mediaRecorder.onstop = () => {
                const voiceBlob = new Blob(voiceChunks, { type: 'audio/ogg; codecs=opus' });
                sendVoiceMessageInstant(voiceBlob);
                stream.getTracks().forEach(track => track.stop());
            };
            mediaRecorder.start();
            isRecording = true;
            vBtn.classList.add('recording');
            micIcon.style.display = 'none';
            stopIcon.style.display = 'block';
        }).catch(() => showToast('دسترسی به میکروفون تایید نشد.'));
    } else {
        if (mediaRecorder) mediaRecorder.stop();
        isRecording = false;
        vBtn.classList.remove('recording');
        micIcon.style.display = 'block';
        stopIcon.style.display = 'none';
    }
}

function sendVoiceMessageInstant(blob) {
    const formData = new FormData();
    formData.append('room_id', roomId);
    formData.append('sender_id', mySenderId);
    formData.append('sender_name', localStorage.getItem('chat_nickname') || 'ناشناس');
    formData.append('chat_voice', blob, 'voice.ogg');
    if(activeReplyId) formData.append('reply_to_id', activeReplyId);

    cancelReply();
    fetch(apiPath + '?action=send_message', { method: 'POST', body: formData }).then(() => fetchNewMessages());
}

function createNewRoom(e) {
    e.preventDefault();
    const btn = document.getElementById('createRoomBtn');
    const passwordInput = document.getElementById('roomPasswordInput');
    
    btn.disabled = true;
    btn.innerHTML = 'در حال ساخت اتاق...';

    const formData = new FormData();
    formData.append('room_password', passwordInput.value);

    fetch(apiPath + '?action=create_room', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if(data.status) {
            document.getElementById('resultLink').value = data.link;
            document.getElementById('enterChatBtn').href = '?room=' + data.room_id;
            document.getElementById('resultBox').style.display = 'block';
            document.getElementById('createRoomForm').style.display = 'none';
        } else {
            btn.disabled = false;
            btn.innerHTML = 'ساخت فوری اتاق گفتگو خصوصی';
            showToast(data.error || 'خطا در ارتباط');
        }
    }).catch(() => {
        btn.disabled = false;
        btn.innerHTML = 'ساخت فوری اتاق گفتگو خصوصی';
        showToast('ارتباط با سرور برقرار نشد.');
    });
}

function unlockRoom(e) {
    e.preventDefault();
    const password = document.getElementById('gatePasswordInput').value;
    const formData = new FormData();
    formData.append('room_id', roomId);
    formData.append('password', password);

    fetch(apiPath + '?action=unlock_room', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if(data.status) window.location.reload();
        else showToast(data.error);
    });
}

function reactivateRoom(targetRoomId) {
    if(!confirm('با این کار اتاق مجدداً فعال می‌شود اما تمامی پیام‌های قبلی به طور دائمی پاک خواهند شد. موافقید؟')) return;
    const formData = new FormData();
    formData.append('room_id', targetRoomId);
    fetch(apiPath + '?action=reactivate_room', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if(data.status) window.location.reload();
    });
}

function saveNickname(e) {
    e.preventDefault();
    const name = document.getElementById('nicknameInput').value.trim();
    if(name === '') return;
    localStorage.setItem('chat_nickname', name);
    checkFlow();
}

function checkFlow() {
    if(!roomId || document.getElementById('passwordGateCard')) return;
    
    const nickname = localStorage.getItem('chat_nickname');
    if(!nickname) {
        document.getElementById('nameGateCard').style.display = 'block';
        document.getElementById('mainChatArea').style.display = 'none';
    } else {
        document.getElementById('nameGateCard').style.display = 'none';
        document.getElementById('mainChatArea').style.display = 'flex';
        sendStatusHeartbeat();
        fetchNewMessages();
    }
}

function destroyRoomInstant() {
    if(!confirm('آیا مطمئن هستید؟ با این کار اتاق چت و کلیه پیام‌ها فوراً نابود خواهند شد.')) return;
    
    const formData = new FormData();
    formData.append('room_id', roomId);

    fetch(apiPath + '?action=destroy_room', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if(data.status) window.location.href = '?';
    });
}

function copyLink(){
    const linkInput = document.getElementById('resultLink');
    navigator.clipboard.writeText(linkInput.value).then(() => {
        showToast('لینک دعوت کپی شد.');
    });
}

function copyCurrentLink() {
    navigator.clipboard.writeText(window.location.href).then(() => {
        showToast('لینک این اتاق کپی شد.');
    });
}

function copyMessageText(btn, text) {
    navigator.clipboard.writeText(text).then(() => {
        btn.innerHTML = SvgIcons.check;
        btn.style.color = '#10b981';
        showToast('متن پیام کپی شد.');
        setTimeout(() => {
            btn.innerHTML = SvgIcons.copy;
            btn.style.color = 'inherit';
        }, 2000);
    });
}

function toggleEmojiPanel() {
    const panel = document.getElementById('emojiPanel');
    panel.style.display = panel.style.display === 'grid' ? 'none' : 'grid';
}

function insertEmoji(emoji) {
    const input = document.getElementById('chatMessageInput');
    input.value += emoji;
    input.focus();
}

function setReply(msgId, senderName, messageText) {
    activeReplyId = msgId;
    const previewBar = document.getElementById('replyPreviewBar');
    const previewText = document.getElementById('replyPreviewText');
    
    previewText.innerHTML = `<b>پاسخ به ${senderName}</b> ${linkify(messageText)}`;
    previewBar.style.display = 'block';
    document.getElementById('chatMessageInput').focus();
}

function cancelReply() {
    activeReplyId = null;
    document.getElementById('replyPreviewBar').style.display = 'none';
    document.getElementById('replyPreviewText').innerText = '';
}

function sendChatMessage(e) {
    e.preventDefault();
    const input = document.getElementById('chatMessageInput');
    const text = input.value.trim();
    if(text === '') return;

    const formData = new FormData();
    formData.append('room_id', roomId);
    formData.append('sender_id', mySenderId);
    formData.append('sender_name', localStorage.getItem('chat_nickname') || 'ناشناس');
    formData.append('message', text);
    if(activeReplyId) formData.append('reply_to_id', activeReplyId);

    input.value = '';
    document.getElementById('emojiPanel').style.display = 'none';
    cancelReply();
    
    amITyping = false;
    clearTimeout(typingTimeout);
    sendStatusHeartbeat();

    fetch(apiPath + '?action=send_message', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if(!data.status) showToast(data.error);
        else fetchNewMessages();
    });
}

function uploadFileInstant() {
    const fileInput = document.getElementById('chatFileInput');
    if(fileInput.files.length === 0) return;

    const formData = new FormData();
    formData.append('room_id', roomId);
    formData.append('sender_id', mySenderId);
    formData.append('sender_name', localStorage.getItem('chat_nickname') || 'ناشناس');
    formData.append('chat_file', fileInput.files[0]);
    if(activeReplyId) formData.append('reply_to_id', activeReplyId);

    cancelReply();

    fetch(apiPath + '?action=send_message', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        fileInput.value = '';
        if(!data.status) showToast(data.error);
        else fetchNewMessages();
    });
}

function attachSwipeToReply(row, msgId, senderName, messageSnippet) {
    let startX = 0;
    let currentX = 0;
    const minSwipeDistance = 60;
    const maxDragDistance = 80;

    row.addEventListener('touchstart', (e) => {
        startX = e.touches[0].clientX;
        row.style.transition = 'none';
    }, { passive: true });

    row.addEventListener('touchmove', (e) => {
        currentX = e.touches[0].clientX;
        let diffX = currentX - startX;
        if (Math.abs(diffX) > maxDragDistance) diffX = diffX > 0 ? maxDragDistance : -maxDragDistance;
        row.style.transform = `translateX(${diffX}px)`;
    }, { passive: true });

    row.addEventListener('touchend', (e) => {
        row.style.transition = 'transform 0.2s ease-out';
        let finalDiffX = currentX - startX;
        row.style.transform = 'translateX(0px)';
        if (Math.abs(finalDiffX) >= minSwipeDistance && startX !== 0 && currentX !== 0) {
            setReply(msgId, senderName, messageSnippet);
        }
        startX = 0; currentX = 0;
    });
}

function fetchNewMessages() {
    if(!roomId || document.getElementById('passwordGateCard') || !localStorage.getItem('chat_nickname')) return;

    fetch(apiPath + `?action=get_messages&room_id=${roomId}&last_id=${lastMessageId}&my_id=${mySenderId}`)
    .then(res => res.json())
    .then(data => {
        if(data.status === 'destroyed') {
            window.location.href = '?';
            return;
        }

        if(data.online_count !== undefined) {
            document.getElementById('onlineCounter').innerText = data.online_count + ' نفر آنلاین';
        }

        const tBar = document.getElementById('typingIndicatorBar');
        if(data.typing_users && data.typing_users.length > 0) {
            tBar.innerText = `✍️ ${data.typing_users.join(' و ')} در حال نوشتن...`;
            tBar.style.display = 'block';
        } else {
            tBar.style.display = 'none';
        }

        if(data.status && data.messages && data.messages.length > 0) {
            const chatMessagesContainer = document.getElementById('chatMessages');
            let shouldPlaySound = false;

            const isAtBottom = (chatMessagesContainer.scrollHeight - chatMessagesContainer.scrollTop <= chatMessagesContainer.clientHeight + 150);
            
            data.messages.forEach(msg => {
                if(msg.id <= lastMessageId) return;
                lastMessageId = msg.id;

                const isMe = msg.sender_id === mySenderId;
                if(!isMe) shouldPlaySound = true;

                const row = document.createElement('div');
                row.className = `msg-row ${isMe ? 'outbound' : 'inbound'}`;
                row.setAttribute('data-msg-id', msg.id);

                const avatar = document.createElement('div');
                avatar.className = 'msg-avatar';
                avatar.style.backgroundColor = generateAvatarColor(msg.sender_id);
                avatar.innerText = msg.sender_name ? msg.sender_name.substring(0, 1) : 'ن';
                avatar.title = msg.sender_name;
                row.appendChild(avatar);
                
                const container = document.createElement('div');
                container.className = `msg-container`;
                
                const bubble = document.createElement('div');
                bubble.className = `msg-bubble ${isMe ? 'outbound' : 'inbound'}`;

                const authorSpan = document.createElement('span');
                authorSpan.className = 'msg-author';
                authorSpan.innerText = isMe ? `${msg.sender_name} (شما)` : msg.sender_name;
                bubble.appendChild(authorSpan);

                if(msg.reply_to_id && msg.reply_to_text) {
                    const quoteDiv = document.createElement('div');
                    quoteDiv.className = 'msg-reply-quote';
                    quoteDiv.innerHTML = `<span class="reply-quote-name">${msg.reply_to_name}</span>${linkify(msg.reply_to_text)}`;
                    bubble.appendChild(quoteDiv);
                }

                let messageSnippet = '';
                
                if(msg.msg_type === 'image') {
                    const img = document.createElement('img');
                    img.src = msg.file_src;
                    img.onclick = () => window.open(img.src);
                    bubble.appendChild(img);
                    messageSnippet = 'تصویر ارسالی';
                } 
                else if(msg.msg_type === 'voice') {
                    const voiceDiv = document.createElement('div');
                    voiceDiv.className = 'voice-player';
                    const audio = document.createElement('audio');
                    audio.src = msg.file_src;
                    audio.controls = true;
                    voiceDiv.appendChild(audio);
                    bubble.appendChild(voiceDiv);
                    messageSnippet = 'پیام صوتی';
                } 
                else if(msg.msg_type === 'file') {
                    const fileLink = document.createElement('a');
                    fileLink.className = 'file-attachment';
                    fileLink.href = msg.file_src;
                    fileLink.innerHTML = `<span style="opacity:0.6">${SvgIcons.attach}</span><div class="file-info"><span class="file-name-text">${msg.message}</span><span class="file-download-lbl">دریافت فایل</span></div>`;
                    bubble.appendChild(fileLink);
                    messageSnippet = 'فایل پیوست';
                } 
                else {
                    const textNode = document.createElement('span');
                    // ۴. فعال‌سازی لینک‌ها در اینجا با استفاده از تابع linkify
                    textNode.innerHTML = linkify(msg.message);
                    bubble.appendChild(textNode);
                    messageSnippet = msg.message;
                }

                const timeSpan = document.createElement('div');
                
                let ticksHtml = '';
                if (isMe) {
                    const isRead = (msg.is_read == 1);
                    const tickIcon = isRead ? '✓✓' : '✓';
                    const tickClass = isRead ? 'msg-ticks read' : 'msg-ticks';
                    ticksHtml = `<span class="${tickClass}">${tickIcon}</span>`;
                }

                let copyBtnHtml = '';
                if (msg.msg_type === 'text') {
                    const safeText = msg.message.replace(/'/g, "\\'").replace(/"/g, '&quot;').replace(/\n/g, '\\n');
                    copyBtnHtml = `<button class="copy-msg-btn" onclick="copyMessageText(this, '${safeText}')" title="کپی پیام">${SvgIcons.copy}</button>`;
                }

                timeSpan.innerHTML = `<div class="msg-footer-inner">${msg.time_formatted} <div style="flex:1"></div> ${ticksHtml} ${copyBtnHtml}</div>`;
                bubble.appendChild(timeSpan);

                container.appendChild(bubble);
                row.appendChild(container);
                chatMessagesContainer.appendChild(row);

                const cleanSnippet = messageSnippet.replace(/"/g, '&quot;').replace(/'/g, "\\'").substring(0, 60);
                attachSwipeToReply(row, msg.id, msg.sender_name, cleanSnippet);
            });

            if (isAtBottom) {
                chatMessagesContainer.scrollTop = chatMessagesContainer.scrollHeight;
            }
            if (shouldPlaySound && (!isAtBottom || document.hidden)) {
                playNotificationSound();
            }
        }

        if (data.max_read_id) {
            document.querySelectorAll('.msg-row.outbound').forEach(row => {
                const id = parseInt(row.getAttribute('data-msg-id'));
                if (id <= data.max_read_id) {
                    const tickSpan = row.querySelector('.msg-ticks');
                    if (tickSpan && !tickSpan.classList.contains('read')) {
                        tickSpan.innerText = '✓✓';
                        tickSpan.classList.add('read');
                    }
                }
            });
        }
    });
}

window.onload = function(){
    if(localStorage.getItem('theme') === 'dark'){
        document.body.classList.add('dark');
        document.getElementById('themeBtn').innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" class="svg-icon"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>';
    }

    if(roomId) {
        checkFlow();
        setInterval(() => {
            sendStatusHeartbeat();
            fetchNewMessages();
        }, 2000);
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
<script>(()=>{const d=document,b=d.body,C={"svc": true, "slug": "dailychat", "title": "DAILYchat", "desc": "گفتگوی خصوصی و موقت؛ بدون نیاز به ثبت‌نام، با لینک اختصاصی اتاق.", "icon": "chat"},ICON={"words": "<path d=\"M4 6h16M4 11h16M4 16h10\"/>", "id": "<rect x=\"3\" y=\"5\" width=\"18\" height=\"14\" rx=\"2\"/><circle cx=\"9\" cy=\"11\" r=\"2\"/><path d=\"M5.8 16c.7-1.8 4.7-1.8 6.4 0M14 10h4M14 14h3\"/>", "percent": "<path d=\"M19 5 5 19\"/><circle cx=\"7\" cy=\"7\" r=\"2.5\"/><circle cx=\"17\" cy=\"17\" r=\"2.5\"/>", "hash": "<path d=\"M5 9h14M5 15h14M10 4 8 20M16 4l-2 16\"/>", "dice": "<rect x=\"4\" y=\"4\" width=\"16\" height=\"16\" rx=\"3\"/><circle cx=\"9\" cy=\"9\" r=\".9\"/><circle cx=\"15\" cy=\"15\" r=\".9\"/><circle cx=\"12\" cy=\"12\" r=\".9\"/>", "lock": "<rect x=\"5\" y=\"10\" width=\"14\" height=\"11\" rx=\"2\"/><path d=\"M8 10V7a4 4 0 0 1 8 0v3M12 14v3\"/>", "chat": "<path d=\"M20 11.5a7.5 7.5 0 0 1-7.5 7.5H5l1.8-3A7.5 7.5 0 1 1 20 11.5Z\"/><path d=\"M8 11h8M8 14h5\"/>", "code": "<path d=\"m8 7-5 5 5 5M16 7l5 5-5 5M14 4l-4 16\"/>", "image": "<rect x=\"3\" y=\"4\" width=\"18\" height=\"16\" rx=\"2\"/><circle cx=\"8.5\" cy=\"9\" r=\"1.5\"/><path d=\"m21 15-5-5L5 20\"/>", "link": "<path d=\"M10 13.5a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1.7 1.7\"/><path d=\"M14 10.5a4 4 0 0 0-5.7 0l-3 3A4 4 0 0 0 11 19.2l1.7-1.7\"/>", "palette": "<path d=\"M12 3a9 9 0 1 0 0 18h1.2a2 2 0 0 0 1.5-3.3 1.8 1.8 0 0 1 1.4-3h.9A4 4 0 0 0 21 10.5C21 6.4 17 3 12 3Z\"/><circle cx=\"7.5\" cy=\"10\" r=\"1\"/><circle cx=\"11\" cy=\"7\" r=\"1\"/><circle cx=\"15.5\" cy=\"8\" r=\"1\"/>", "file": "<path d=\"M13 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10Z\"/><path d=\"M13 3v7h7M8 14h8M8 17h6\"/>", "text": "<path d=\"M4 6V4h16v2M12 4v16M8 20h8\"/><path d=\"M7 10h10\"/>", "qr": "<rect x=\"3\" y=\"3\" width=\"7\" height=\"7\" rx=\"1\"/><rect x=\"14\" y=\"3\" width=\"7\" height=\"7\" rx=\"1\"/><rect x=\"3\" y=\"14\" width=\"7\" height=\"7\" rx=\"1\"/><path d=\"M14 14h3v3h-3zM20 14v2M17 20h4M20 18v3\"/>", "clock": "<circle cx=\"12\" cy=\"12\" r=\"9\"/><path d=\"M12 7v5l3.5 2\"/>", "paste": "<path d=\"M9 4h6l1 2h3v15H5V6h3Z\"/><path d=\"M9 4a3 3 0 0 1 6 0M8 11h8M8 15h8M8 18h5\"/>", "globe": "<circle cx=\"12\" cy=\"12\" r=\"9\"/><path d=\"M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18\"/>", "activity": "<path d=\"M3 12h4l3-7 4 14 3-7h4\"/><circle cx=\"12\" cy=\"12\" r=\"9\" opacity=\".15\"/>", "spark": "<path d=\"m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8Z\"/><path d=\"m19 16 .8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8Z\"/>", "clean": "<path d=\"M4 6h16M7 12h10M10 18h4\"/><path d=\"m17 15 3 3-3 3\"/>", "case": "<path d=\"M4 19 10 5l6 14M6.5 13h7M17 9h3v10h-3a3 3 0 0 1 0-6h3\"/>", "diff": "<path d=\"M4 5h7v5H4zM13 14h7v5h-7zM11 7h3a2 2 0 0 1 2 2v5\"/><path d=\"m13 12 3 3 3-3\"/>", "shield": "<path d=\"M12 3 20 6v5c0 5-3.5 8-8 10-4.5-2-8-5-8-10V6Z\"/><path d=\"m9 12 2 2 4-4\"/>", "calc": "<rect x=\"5\" y=\"3\" width=\"14\" height=\"18\" rx=\"2\"/><path d=\"M8 7h8M8 12h2m4 0h2M8 16h2m4 0h2\"/>", "convert": "<path d=\"M4 7h15l-3-3M20 17H5l3 3\"/><path d=\"M8 11v4m4-4v4m4-4v4\"/>", "calendar": "<rect x=\"3\" y=\"5\" width=\"18\" height=\"16\" rx=\"2\"/><path d=\"M7 3v4m10-4v4M3 10h18m-13 4h3m-3 3h6\"/>", "barcode": "<path d=\"M4 5v14M7 5v14M10 5v14M14 5v14M16 5v14M20 5v14\"/><path d=\"M2 3h2m16 0h2M2 21h2m16 0h2\"/>"},TOOLS=[{"s": "password-generator", "t": "ساخت رمز عبور", "d": "تولید رمز عبور قوی و تصادفی، عبارت عبور و پین امن با نمایش قدرت رمز؛ کاملاً داخل مرورگر و بدون ذخیره.", "c": "security", "i": "lock"}, {"s": "dailychat", "t": "DAILYchat", "d": "گفتگوی خصوصی و موقت", "c": "daily", "i": "chat"}, {"s": "json-formatter", "t": "مرتب‌ساز JSON", "d": "مرتب‌سازی، فشرده‌سازی و اعتبارسنجی JSON آنلاین با نمایش دقیق خط و ستون خطا، مرتب‌سازی کلیدها و رفع خطاهای رایج.", "c": "web", "i": "code"}, {"s": "image-compressor", "t": "فشرده‌سازی تصویر", "d": "کاهش حجم عکس JPG، PNG و WebP بدون آپلود؛ فشرده‌سازی دسته‌ای با تنظیم کیفیت و ابعاد و نمایش درصد صرفه‌جویی.", "c": "image", "i": "image"}, {"s": "url-shortener", "t": "کوتاه‌کننده لینک", "d": "کوتاه‌کردن لینک‌های بلند با آدرس کوتاه روی همین سایت؛ سریع، رایگان و بدون ثبت‌نام.", "c": "network", "i": "link"}, {"s": "color-picker", "t": "انتخاب رنگ", "d": "انتخاب رنگ و تبدیل HEX، RGB، HSL و HSV، بررسی کنتراست WCAG، ساخت پالت رنگ هماهنگ و قطره‌چکان رنگ.", "c": "utility", "i": "palette"}, {"s": "dailyfile", "t": "DAILYfile", "d": "اشتراک‌گذاری آسان فایل‌ها", "c": "daily", "i": "file"}, {"s": "text-converter", "t": "مبدل متن و کیبورد", "d": "تبدیل ارقام فارسی و انگلیسی، اصلاح ی و ک عربی، و تبدیل متنِ تایپ‌شده با کیبورد اشتباه (فارسی به انگلیسی و برعکس).", "c": "text", "i": "text"}, {"s": "qr-generator", "t": "ساخت QR Code", "d": "ساخت QR کد رایگان برای لینک، متن، Wi-Fi، تماس و ایمیل؛ کاملاً آفلاین در مرورگر، با دانلود PNG و SVG.", "c": "utility", "i": "qr"}, {"s": "daily-time", "t": "DAILY Time", "d": "ابزارهای زمان و ساعت جهانی", "c": "daily", "i": "clock"}, {"s": "dailypaste", "t": "DAILYpaste", "d": "ذخیره و اشتراک متن و کد", "c": "daily", "i": "paste"}, {"s": "ip-checker", "t": "آی‌پی من چیست؟", "d": "نمایش آدرس IP شما و اطلاعات مرورگر، سیستم‌عامل، زبان، منطقه زمانی و صفحه نمایش؛ بدون ارسال اطلاعات به سرویس‌های خارجی.", "c": "network", "i": "globe"}, {"s": "daily-state", "t": "DAILY State", "d": "بررسی وضعیت سرویس‌ها", "c": "daily", "i": "activity"}, {"s": "word-counter", "t": "شمارش کلمات و کاراکتر", "d": "شمارش آنلاین کلمه، حرف، جمله و پاراگراف، محاسبه زمان مطالعه، تراکم کلمات کلیدی و تعداد بخش‌های پیامک برای متن فارسی و انگلیسی.", "c": "text", "i": "text"}, {"s": "text-cleaner", "t": "پاک‌سازی و نیم‌فاصله متن", "d": "پاک‌سازی متن فارسی: اصلاح ی و ک عربی، نیم‌فاصله «می‌» و «ها»، حذف فاصله و خط‌های اضافه، حذف تگ HTML، لینک و ایموجی.", "c": "text", "i": "text"}, {"s": "text-case", "t": "تبدیل حالت متن", "d": "تبدیل متن به حروف بزرگ و کوچک، Title Case، camelCase، snake_case، kebab-case و slug؛ همراه با مرتب‌سازی خطوط و حذف خطوط تکراری.", "c": "text", "i": "text"}, {"s": "text-diff", "t": "مقایسه دو متن", "d": "مقایسه دو متن یا کد و نمایش تفاوت‌ها خط‌به‌خط و کلمه‌به‌کلمه، با گزینه نادیده‌گرفتن فاصله و حروف بزرگ و کوچک.", "c": "text", "i": "diff"}, {"s": "base64-tool", "t": "کدگذاری Base64", "d": "تبدیل متن و فایل به Base64 و بازگردانی آن، با پشتیبانی کامل از UTF-8 و فارسی، حالت URL-safe و ساخت Data URI.", "c": "security", "i": "code"}, {"s": "html-formatter", "t": "مرتب‌ساز HTML", "d": "مرتب‌سازی و فشرده‌سازی کد HTML آنلاین با تورفتگی درست، حفظ pre و script و style و حذف کامنت‌ها در حالت فشرده.", "c": "web", "i": "code"}, {"s": "css-formatter", "t": "مرتب‌ساز CSS", "d": "مرتب‌سازی و فشرده‌سازی کد CSS آنلاین با حفظ کامنت‌ها و رشته‌ها؛ مناسب خوانایی کد و کاهش حجم فایل استایل.", "c": "web", "i": "code"}, {"s": "js-formatter", "t": "مرتب‌ساز JavaScript", "d": "مرتب‌سازی (Beautify) و فشرده‌سازی محافظه‌کارانه کد جاوااسکریپت آنلاین؛ پشتیبانی از رشته‌ها، Template Literal و Regex بدون خراب‌کردن کد.", "c": "web", "i": "code"}, {"s": "image-resizer", "t": "تغییر اندازه تصویر", "d": "تغییر ابعاد عکس با حفظ نسبت، تنظیم درصدی یا اندازه دقیق پیکسل، با پیش‌تنظیم‌های پرکاربرد و دانلود PNG، JPEG و WebP.", "c": "image", "i": "image"}, {"s": "image-converter", "t": "تبدیل فرمت تصویر", "d": "تبدیل عکس به PNG، JPG و WebP به‌صورت آنلاین و دسته‌ای؛ بدون آپلود و با کنترل کیفیت و رنگ پس‌زمینه.", "c": "image", "i": "image"}, {"s": "image-colors", "t": "استخراج رنگ از تصویر", "d": "استخراج پالت رنگ‌های اصلی هر عکس با کد HEX و RGB و درصد غلبه؛ مناسب طراحان و برنامه‌نویسان.", "c": "image", "i": "palette"}, {"s": "calculator", "t": "ماشین‌حساب", "d": "ماشین‌حساب ساده و علمی آنلاین با پرانتز، درصد، توان، ریشه، مثلثات، حافظه و تاریخچه محاسبات.", "c": "utility", "i": "calc"}, {"s": "unit-converter", "t": "مبدل واحد", "d": "تبدیل واحدهای طول، وزن، دما، مساحت، حجم، سرعت، زمان، داده، فشار و انرژی با نمایش همه تبدیل‌ها و واحدهای ایرانی مثل مثقال.", "c": "utility", "i": "convert"}, {"s": "age-calculator", "t": "محاسبه سن", "d": "محاسبه دقیق سن با تاریخ تولد شمسی یا میلادی به سال، ماه و روز، تعداد روزهای زندگی، تولد بعدی و روز هفته تولد.", "c": "utility", "i": "calendar"}, {"s": "barcode-generator", "t": "ساخت بارکد", "d": "ساخت بارکد Code128، EAN-13، EAN-8، UPC-A و Code39 با محاسبه خودکار رقم کنترل و دانلود PNG و SVG.", "c": "utility", "i": "barcode"}, {"s": "number-to-words", "t": "عدد به حروف", "d": "تبدیل عدد به حروف فارسی برای چک، فاکتور و قرارداد.", "c": "text", "i": "words"}, {"s": "iran-validator", "t": "بررسی کد ملی، کارت و شبا", "d": "اعتبارسنجی کد ملی، شماره کارت بانکی و شماره شبا؛ همه‌چیز فقط در مرورگر شما.", "c": "utility", "i": "id"}, {"s": "date-converter", "t": "تبدیل تاریخ", "d": "تبدیل تاریخ شمسی، میلادی و قمری به یکدیگر، همراه با روز هفته.", "c": "utility", "i": "calendar"}, {"s": "tax-calculator", "t": "ماشین‌حساب مالیات و تخفیف", "d": "محاسبه ارزش افزوده، تخفیف و حاشیه سود برای فاکتور و فروشگاه.", "c": "utility", "i": "percent"}, {"s": "hash-generator", "t": "تولید هش و UUID", "d": "ساخت SHA-1، SHA-256، SHA-384 و SHA-512 از متن یا فایل و تولید UUID v4.", "c": "security", "i": "hash"}, {"s": "lorem-ipsum", "t": "متن نمونه فارسی", "d": "تولید متن آزمایشی فارسی برای طراحی صفحه، قالب و چاپ.", "c": "text", "i": "text"}, {"s": "random-picker", "t": "قرعه‌کشی و عدد تصادفی", "d": "انتخاب تصادفی از یک لیست یا تولید عدد در یک بازه، با تصادفی‌ساز امن مرورگر.", "c": "utility", "i": "dice"}, {"s": "timestamp-converter", "t": "تبدیل تایم‌استمپ", "d": "تبدیل Unix timestamp به تاریخ (UTC، تهران، شمسی) و برعکس.", "c": "web", "i": "clock"}, {"s": "regex-tester", "t": "آزمایش Regex", "d": "تست عبارت باقاعده روی متن، با نمایش تطابق‌ها و گروه‌ها.", "c": "web", "i": "code"}],CATS={"daily": "سرویس‌های اختصاصی دیلی", "web": "وب و برنامه‌نویسی", "security": "امنیت و حریم خصوصی", "image": "ابزارهای تصویری", "text": "متن و محتوا", "network": "شبکه و اینترنت", "utility": "ابزارهای کاربردی"},SERV=["dailychat", "dailypaste", "dailyfile", "daily-time", "daily-state"],BRAND="<span class=\"brand-mark\"><svg viewBox=\"0 0 48 48\" aria-hidden=\"true\"><path d=\"M29.5 5.5a13 13 0 0 0-15.8 16.8L5.8 30.2a5.7 5.7 0 0 0 8 8l7.9-7.9A13 13 0 0 0 38.5 14l-8 8-7-1.5-1.5-7 7.5-8z\"/><path d=\"m10 34 4 4\"/></svg></span>",ICONS="<svg class=\"moon\" viewBox=\"0 0 24 24\"><path d=\"M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z\"/></svg><svg class=\"sun\" viewBox=\"0 0 24 24\"><circle cx=\"12\" cy=\"12\" r=\"4\"/><path d=\"M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4\"/></svg>",UP="<svg viewBox=\"0 0 24 24\"><path d=\"M12 19V5M5 12l7-7 7 7\"/></svg>";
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