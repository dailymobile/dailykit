<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/inc/dt-core.php';
$root=dirname(__DIR__);$cf=$root.'/data/config.json';$af=$root.'/data/admin.json';
$https=(!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off') || (($_SERVER['HTTP_X_FORWARDED_PROTO']??'')==='https');
ini_set('session.use_strict_mode','1');ini_set('session.cookie_httponly','1');ini_set('session.cookie_samesite','Lax');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$https,'httponly'=>true,'samesite'=>'Lax']);
session_start();header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');header('X-Frame-Options: DENY');header('X-Content-Type-Options: nosniff');header('Referrer-Policy: same-origin');
function loadj($f,$d=[]){$x=json_decode((string)@file_get_contents($f),true);return is_array($x)?$x:$d;}
function savej($f,$x){$dir=dirname($f);if(!is_dir($dir)||!is_writable($dir))throw new RuntimeException('پوشه data قابل نوشتن نیست.');$tmp=$f.'.'.bin2hex(random_bytes(6)).'.tmp';$json=json_encode($x,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT|JSON_INVALID_UTF8_SUBSTITUTE);if($json===false||file_put_contents($tmp,$json,LOCK_EX)===false)throw new RuntimeException('ذخیره‌سازی انجام نشد.');if(!@rename($tmp,$f)){@unlink($tmp);throw new RuntimeException('جایگزینی فایل تنظیمات انجام نشد.');} @chmod($f,0600);}
function h($x){return htmlspecialchars((string)$x,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function logged(){return !empty($_SESSION['dt_admin']);}
function csrf(){if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(24));return $_SESSION['csrf'];}
function verify(){if(!hash_equals(csrf(),$_POST['csrf']??'')){http_response_code(403);exit('درخواست نامعتبر است.');}}
function login_limiter(): array {$ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');$key=hash('sha256',$ip);$file=dirname(__DIR__).'/data/login-'.$key.'.json';$data=loadj($file,['count'=>0,'start'=>time(),'blocked'=>0]);$now=time();if(($now-(int)$data['start'])>900)$data=['count'=>0,'start'=>$now,'blocked'=>0];return [$file,$data];}
function login_failed($file,$data){$data['count']=(int)$data['count']+1;if($data['count']>=8)$data['blocked']=time()+900;savej($file,$data);}
function login_succeeded($file){@unlink($file);}
function ctext($v, $max) {
    $v = (string)$v;
    $x = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $v);
    if ($x !== null) { $v = $x; }
    $v = trim($v);
    return function_exists('mb_substr') ? mb_substr($v, 0, (int)$max, 'UTF-8') : substr($v, 0, (int)$max);
}
function fld($label, $name, $value, $attrs = '') {
    return '<label>' . h($label) . '</label><input type="text" name="' . h($name) . '" value="' . h($value) . '" ' . $attrs . '>';
}
function area($label, $name, $value, $attrs = '') {
    return '<label>' . h($label) . '</label><textarea name="' . h($name) . '" ' . $attrs . '>' . h($value) . '</textarea>';
}
function msgs($msg, $err) {
    if ($msg !== '') { echo '<div class="msg ok">' . h($msg) . '</div>'; }
    if ($err !== '') { echo '<div class="msg bad">' . h($err) . '</div>'; }
}
function save_cfg($cf, $c, &$msg, &$err, $okText) {
    try { savej($cf, $c); $msg = $okText; } catch (Throwable $e) { $err = $e->getMessage(); }
}
function head($title) {
    $cur = basename((string)(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : ''));
    $nav = [['index.php', 'داشبورد'], ['tools.php', 'ابزارها'], ['popular.php', 'محبوب‌ها'], ['seo.php', 'سئو'], ['site.php', 'صفحه اصلی'], ['links.php', 'لینک‌ها'], ['password.php', 'امنیت']];
    ?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title><?= h($title) ?> | DAILYkit</title><style>
:root{--bg:#f8fafd;--sf:#fff;--sf2:#f0f4f9;--ln:#d9dde3;--tx:#1f1f1f;--mu:#5c6066;--pr:#0b57d0;--onpr:#fff;--pc:#d3e3fd;--ok:#146c2e;--okc:#dcf2e3;--bd:#b3261e;--bdc:#f9dedc;--r:16px}
body.dark{--bg:#131314;--sf:#1e1f20;--sf2:#282a2c;--ln:#444746;--tx:#e3e3e3;--mu:#a9adb0;--pr:#a8c7fa;--onpr:#062e6f;--pc:#0842a0;--ok:#6dd58c;--okc:#123422;--bd:#f2b8b5;--bdc:#4a1a17}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--tx);font:15px/1.8 Vazirmatn,system-ui,Tahoma,sans-serif}a{color:inherit;text-decoration:none}
.top{position:sticky;top:0;z-index:10;display:flex;align-items:center;gap:16px;flex-wrap:wrap;padding:10px max(16px,calc((100vw - 1100px)/2));background:var(--sf2);border-bottom:1px solid var(--ln)}
.brand{font-weight:800;font-size:18px;direction:ltr}.brand b{color:var(--pr)}.brand span{font-weight:400;font-size:13px;color:var(--mu);margin-inline-start:8px;direction:rtl;display:inline-block}
.tabs{display:flex;gap:4px;flex-wrap:wrap}.tabs a{padding:6px 14px;border-radius:18px;font-size:14px;font-weight:600;color:var(--mu)}.tabs a:hover{background:var(--ln)}.tabs a.on{background:var(--pc);color:var(--tx)}
.acts{margin-inline-start:auto;display:flex;gap:14px;font-size:14px;color:var(--pr);font-weight:600}
.layout{max-width:1100px;margin:24px auto;padding:0 16px 60px}h1{font-size:24px;margin:0 0 4px}h2{font-size:17px;margin:0 0 12px}.muted{color:var(--mu);font-size:13px}
.panel{margin-bottom:16px;padding:22px;border:1px solid var(--ln);border-radius:var(--r);background:var(--sf)}
.grid{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));margin-bottom:16px}.stat{padding:16px 18px;border-radius:var(--r);background:var(--sf2)}.stat b{display:block;font-size:28px;line-height:1.3;color:var(--pr)}.stat span{font-size:13px;color:var(--mu)}
label{display:block;margin:12px 0 5px;font-size:13px;font-weight:600;color:var(--mu)}input[type=text],input[type=number],input[type=url],input[type=password],select,textarea{width:100%;padding:10px 12px;border:1px solid var(--ln);border-radius:12px;background:transparent;color:var(--tx);font:inherit;outline:0}textarea{min-height:76px;resize:vertical}
input:focus,select:focus,textarea:focus{border-color:var(--pr);box-shadow:inset 0 0 0 1px var(--pr)}
.btn{display:inline-flex;align-items:center;min-height:40px;margin-top:14px;padding:0 22px;border:0;border-radius:20px;background:var(--pr);color:var(--onpr);font:inherit;font-weight:700;cursor:pointer}.btn.gray{background:var(--sf2);color:var(--tx)}.btn.red{background:var(--bdc);color:var(--bd)}.btn.sm{min-height:32px;margin:0;padding:0 14px;font-size:13px}
.msg{margin-bottom:14px;padding:12px 16px;border-radius:12px}.msg.ok{background:var(--okc);color:var(--ok)}.msg.bad{background:var(--bdc);color:var(--bd)}
table{width:100%;border-collapse:collapse}th,td{padding:10px 8px;border-bottom:1px solid var(--ln);text-align:start;font-size:14px;vertical-align:middle}th{font-size:12px;color:var(--mu);font-weight:700}
.bars{display:flex;align-items:flex-end;gap:6px;height:120px;padding-top:8px}.bars div{flex:1;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:4px;height:100%;font-size:11px;color:var(--mu)}.bars i{display:block;width:100%;min-height:3px;border-radius:6px 6px 2px 2px;background:var(--pr)}
.meter{height:8px;border-radius:4px;background:var(--sf2);overflow:hidden;min-width:80px}.meter i{display:block;height:100%;background:var(--pr)}
.tool{border-top:1px solid var(--ln);padding:12px 0}.tool summary{cursor:pointer;display:flex;gap:12px;align-items:center;flex-wrap:wrap;font-weight:700}.tool summary small{font-weight:400;color:var(--mu)}
.row2{display:grid;gap:12px;grid-template-columns:1fr 1fr}.chk{display:flex;gap:8px;align-items:center;font-size:14px;margin:0;color:var(--tx)}
.ck{display:flex;gap:10px;align-items:flex-start;padding:8px 0;border-top:1px solid var(--ln)}.ck b{flex:none;width:22px;height:22px;border-radius:50%;display:grid;place-items:center;font-size:13px}.ck .y{background:var(--okc);color:var(--ok)}.ck .n{background:var(--bdc);color:var(--bd)}
code{direction:ltr;display:inline-block;padding:1px 8px;border-radius:8px;background:var(--sf2);font-size:13px}
@media(max-width:700px){.row2{grid-template-columns:1fr}}
</style></head><body><header class="top"><div class="brand">DAILY<b>kit</b><span>مدیریت</span></div><?php if (logged()): ?><nav class="tabs"><?php foreach ($nav as $n): ?><a href="<?= h($n[0]) ?>"<?= $cur === $n[0] ? ' class="on"' : '' ?>><?= h($n[1]) ?></a><?php endforeach; ?></nav><?php endif; ?><div class="acts"><a href="../" target="_blank" rel="noopener">مشاهده سایت</a><?php if (logged()): ?><a href="logout.php">خروج</a><?php endif; ?></div></header><main class="layout"><?php
}
function foot() {
    ?></main><script>document.body.classList.toggle("dark",matchMedia("(prefers-color-scheme:dark)").matches)</script></body></html><?php
}
