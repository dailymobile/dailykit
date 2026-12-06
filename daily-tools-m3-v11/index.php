<?php
declare(strict_types=1);
$cf = __DIR__ . '/data/config.json';
function dt_config(): array {
    static $config = null;
    if ($config !== null) return $config;
    $raw = @file_get_contents(__DIR__ . '/data/config.json');
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    $config = is_array($decoded) ? $decoded : [];
    return $config;
}
function dt_e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function dt_icon(string $name): string {
    $paths = [
       'words'=>'<path d="M4 6h16M4 11h16M4 16h10"/>',
       'id'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M5.8 16c.7-1.8 4.7-1.8 6.4 0M14 10h4M14 14h3"/>',
       'percent'=>'<path d="M19 5 5 19"/><circle cx="7" cy="7" r="2.5"/><circle cx="17" cy="17" r="2.5"/>',
       'hash'=>'<path d="M5 9h14M5 15h14M10 4 8 20M16 4l-2 16"/>',
       'dice'=>'<rect x="4" y="4" width="16" height="16" rx="3"/><circle cx="9" cy="9" r=".9"/><circle cx="15" cy="15" r=".9"/><circle cx="12" cy="12" r=".9"/>',

      'lock'=>'<rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/>',
      'chat'=>'<path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5H5l1.8-3A7.5 7.5 0 1 1 20 11.5Z"/><path d="M8 11h8M8 14h5"/>',
      'code'=>'<path d="m8 7-5 5 5 5M16 7l5 5-5 5M14 4l-4 16"/>',
      'image'=>'<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="m21 15-5-5L5 20"/>',
      'link'=>'<path d="M10 13.5a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1.7 1.7"/><path d="M14 10.5a4 4 0 0 0-5.7 0l-3 3A4 4 0 0 0 11 19.2l1.7-1.7"/>',
      'palette'=>'<path d="M12 3a9 9 0 1 0 0 18h1.2a2 2 0 0 0 1.5-3.3 1.8 1.8 0 0 1 1.4-3h.9A4 4 0 0 0 21 10.5C21 6.4 17 3 12 3Z"/><circle cx="7.5" cy="10" r="1"/><circle cx="11" cy="7" r="1"/><circle cx="15.5" cy="8" r="1"/>',
      'file'=>'<path d="M13 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10Z"/><path d="M13 3v7h7M8 14h8M8 17h6"/>',
      'text'=>'<path d="M4 6V4h16v2M12 4v16M8 20h8"/><path d="M7 10h10"/>',
      'qr'=>'<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v2M17 20h4M20 18v3"/>',
      'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
      'paste'=>'<path d="M9 4h6l1 2h3v15H5V6h3Z"/><path d="M9 4a3 3 0 0 1 6 0M8 11h8M8 15h8M8 18h5"/>',
      'globe'=>'<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
      'activity'=>'<path d="M3 12h4l3-7 4 14 3-7h4"/><circle cx="12" cy="12" r="9" opacity=".15"/>',
      'spark'=>'<path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8Z"/><path d="m19 16 .8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8Z"/>',
      'clean'=>'<path d="M4 6h16M7 12h10M10 18h4"/><path d="m17 15 3 3-3 3"/>',
      'case'=>'<path d="M4 19 10 5l6 14M6.5 13h7M17 9h3v10h-3a3 3 0 0 1 0-6h3"/>',
      'diff'=>'<path d="M4 5h7v5H4zM13 14h7v5h-7zM11 7h3a2 2 0 0 1 2 2v5"/><path d="m13 12 3 3 3-3"/>',
      'shield'=>'<path d="M12 3 20 6v5c0 5-3.5 8-8 10-4.5-2-8-5-8-10V6Z"/><path d="m9 12 2 2 4-4"/>',
      'calc'=>'<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M8 7h8M8 12h2m4 0h2M8 16h2m4 0h2"/>',
      'convert'=>'<path d="M4 7h15l-3-3M20 17H5l3 3"/><path d="M8 11v4m4-4v4m4-4v4"/>',
      'calendar'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18m-13 4h3m-3 3h6"/>',
      'barcode'=>'<path d="M4 5v14M7 5v14M10 5v14M14 5v14M16 5v14M20 5v14"/><path d="M2 3h2m16 0h2M2 21h2m16 0h2"/>'
    ];
    $svg = $paths[$name] ?? $paths['spark'];
    return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><g fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">'.$svg.'</g></svg>';
}
$c = dt_config();
$script = str_replace('\\\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
$base = rtrim(str_replace('\\\\', '/', dirname($script)), '/');
if ($base === '/' || $base === '.') $base = '';
require_once __DIR__ . '/inc/dt-core.php';
if (dtc_route($c, isset($base) ? $base : '')) { exit; }
$slug = (string)($_GET['tool'] ?? '');
if ($slug !== '') {
    if (!preg_match('/^[a-z0-9-]{1,60}$/', $slug)) { http_response_code(404); exit('صفحه موردنظر پیدا نشد'); }
    // Dedicated first-party DAILY services: run their original PHP applications in their own folders.
    $dailyServices = ['dailychat','dailypaste','dailyfile','daily-time','daily-state'];
    if (in_array($slug, $dailyServices, true)) {
        $serviceDir = __DIR__ . '/' . $slug;
        $serviceIndex = $serviceDir . '/index.php';
        if (is_file($serviceIndex)) {
            // Their SQLite databases and relative assets are intentionally kept inside each service folder.
            chdir($serviceDir);
            require $serviceIndex;
            exit;
        }
    }
    foreach (($c['tools'] ?? []) as $tool) {
        if (($tool['slug'] ?? '') === $slug && !empty($tool['enabled'])) {
            $file = __DIR__ . '/tools/' . $slug . '/index.html';
            if (is_file($file)) {
                header('Content-Type: text/html; charset=UTF-8');
                header('X-Content-Type-Options: nosniff');
                header('Referrer-Policy: strict-origin-when-cross-origin');
                header('Cache-Control: no-cache, must-revalidate');
                $html = file_get_contents($file);
                $servicePaths = ['https://www.dailymobile.ir/tools/chat/index.php'=>'__DT_SERVICE_CHAT__','https://www.dailymobile.ir/tools/paste/index.php'=>'__DT_SERVICE_PASTE__','https://www.dailymobile.ir/tools/upload/index.php'=>'__DT_SERVICE_UPLOAD__','https://www.dailymobile.ir/tools/time/index.php'=>'__DT_SERVICE_TIME__','https://www.dailymobile.ir/tools/data/index.php'=>'__DT_SERVICE_DATA__'];
                $html = str_replace(array_keys($servicePaths), array_values($servicePaths), $html);
                // Convert the original WordPress /tools/ navigation to this installation path.
                $html = str_replace('https://www.dailymobile.ir/tools/', $base . '/', $html);
                $html = str_replace('http://www.dailymobile.ir/tools/', $base . '/', $html);
                $html = str_replace('"/tools/', '"' . $base . '/', $html);
                $html = str_replace("'/tools/", "'" . $base . '/', $html);
                $html = str_replace(array_values($servicePaths), array_keys($servicePaths), $html);
                $html = dtc_seo_inject($html, $c, $tool, $slug);
                echo $html;
                exit;
            }
        }
    }
    http_response_code(404); header('Content-Type: text/plain; charset=UTF-8'); echo 'صفحه موردنظر پیدا نشد'; exit;
}
$enabledTools = array_values(array_filter(($c['tools'] ?? []), static function ($t) { return is_array($t) && !empty($t['enabled']) && !empty($t['slug']); }));
$groups = [
  'daily' => ['title'=>'سرویس‌های اختصاصی دیلی','desc'=>'چت، اشتراک‌گذاری و سرویس‌های ویژه','class'=>'c-green','icon'=>'spark'],
  'web' => ['title'=>'وب و برنامه‌نویسی','desc'=>'JSON، کدنویسی و ابزارهای توسعه','class'=>'c-blue','icon'=>'code'],
  'security' => ['title'=>'امنیت و حریم خصوصی','desc'=>'رمز عبور و ابزارهای امن','class'=>'c-purple','icon'=>'lock'],
  'image' => ['title'=>'ابزارهای تصویری','desc'=>'ویرایش، تبدیل و فشرده‌سازی','class'=>'c-orange','icon'=>'image'],
  'text' => ['title'=>'متن و محتوا','desc'=>'ویرایش و تبدیل متن','class'=>'c-pink','icon'=>'text'],
  'network' => ['title'=>'شبکه و اینترنت','desc'=>'IP، لینک و ابزارهای آنلاین','class'=>'c-cyan','icon'=>'globe'],
  'utility' => ['title'=>'ابزارهای کاربردی','desc'=>'ابزارهای روزمره و محاسباتی','class'=>'c-green','icon'=>'calc']
];
$map = [
'dailychat'=>'daily','dailypaste'=>'daily','dailyfile'=>'daily','daily-state'=>'daily','daily-time'=>'daily',
'json-formatter'=>'web','html-formatter'=>'web','css-formatter'=>'web','js-formatter'=>'web',
'password-generator'=>'security','base64-tool'=>'security',
'image-compressor'=>'image','image-resizer'=>'image','image-converter'=>'image','image-colors'=>'image',
'word-counter'=>'text','text-cleaner'=>'text','text-case'=>'text','text-diff'=>'text','text-converter'=>'text',
'ip-checker'=>'network','url-shortener'=>'network',
'qr-generator'=>'utility','color-picker'=>'utility','calculator'=>'utility','unit-converter'=>'utility','age-calculator'=>'utility','barcode-generator'=>'utility',
'number-to-words'=>'text',
'iran-validator'=>'utility',
'date-converter'=>'utility',
'tax-calculator'=>'utility',
'hash-generator'=>'security',
'lorem-ipsum'=>'text',
'random-picker'=>'utility',
'timestamp-converter'=>'web',
'regex-tester'=>'web'
];
$counts = array_fill_keys(array_keys($groups),0);
foreach ($enabledTools as $t) { $g=$map[$t['slug']] ?? 'utility'; $counts[$g]++; }
$popularDefault = ['dailychat','dailypaste','dailyfile','password-generator','qr-generator','json-formatter','image-compressor'];
$newTools = ['number-to-words','iran-validator','date-converter','tax-calculator','hash-generator','lorem-ipsum','random-picker','timestamp-converter','regex-tester'];
$toolsBySlug = [];
foreach ($enabledTools as $dtcTool) { $toolsBySlug[(string)$dtcTool['slug']] = $dtcTool; }
$popular = dtc_popular(array_keys($toolsBySlug), (array)($c['popular'] ?? []), $popularDefault);
$popularList = $popular;
$popularRank = dtc_ranking($popularList, 30);
?><!doctype html>
<html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#f6f8fc"><meta name="description" content="<?=dt_e($c['subheadline'] ?? 'مجموعه ابزارهای آنلاین DAILYkit')?>"><title><?=dt_e($c['site_name'] ?? 'DAILYkit')?> | ابزارهای آنلاین</title>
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
/* ---- Homepage v12: quieter, product-grade ---- */
:root{--md-heart:#d93025}body.dark{--md-heart:#f28b82}
.wrap{width:min(1120px,calc(100% - 32px));margin-inline:auto}
svg{flex:none}
/* Hero */
.hero{margin-top:24px;padding:clamp(28px,4.5vw,44px) clamp(20px,4vw,48px);text-align:center;border-radius:28px;background:var(--md-surface-1);border:1px solid var(--md-outline-var)}
.hero-copy{max-width:720px;margin-inline:auto}
.hero-copy>*{animation:rise .6s var(--md-ease) both}
.hero-copy>:nth-child(1){animation-delay:.04s}.hero-copy>:nth-child(2){animation-delay:.1s}.hero-copy>:nth-child(3){animation-delay:.16s}.hero-copy>:nth-child(4){animation-delay:.22s}
.hero h1{margin:0 0 10px;font-size:clamp(28px,4.6vw,44px);line-height:1.4;font-weight:800;letter-spacing:-.3px;text-wrap:balance}
.hero-lead{margin:0 auto 26px;max-width:600px;color:var(--md-on-surface-var);font-size:clamp(15px,1.8vw,17px)}
.search-box{text-align:start;display:flex;align-items:center;gap:8px;height:56px;padding-inline:8px 18px;border-radius:28px;background:var(--md-surface);border:1px solid var(--md-outline-var);transition:border-color .2s,box-shadow .2s}
.search-box:hover{border-color:var(--md-outline)}
.search-box:focus-within{border-color:var(--md-primary);box-shadow:0 0 0 1px var(--md-primary)}
.search-box button{width:42px;height:42px;display:grid;place-items:center;border:0;border-radius:50%;background:transparent;color:var(--md-on-surface-var);cursor:pointer}
.search-box svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round}
.search-box input{flex:1;min-width:0;height:100%;border:0;outline:0;background:transparent;font-size:16px;color:inherit}
.search-box kbd{padding:0 8px;border:1px solid var(--md-outline-var);border-radius:6px;font-size:12px;color:var(--md-on-surface-var)}
.popular{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:8px;margin-top:16px;font-size:13px;color:var(--md-on-surface-var)}
.popular button,.filter,.chip{min-height:34px;padding:0 16px;border:1px solid var(--md-outline-var);border-radius:8px;background:transparent;color:var(--md-on-surface);font-size:13px;font-weight:600;cursor:pointer;transition:background-color .2s,border-color .2s}
.popular button:hover,.filter:hover,.chip:hover{background:color-mix(in srgb,var(--md-on-surface) 6%,transparent);border-color:var(--md-outline)}
.filter.active,.chip.active{background:var(--md-secondary-container);color:var(--md-on-secondary-container);border-color:transparent}
/* Sections */
.section{margin-block:48px 0}
.section-heading{display:flex;justify-content:space-between;align-items:end;gap:12px;flex-wrap:wrap;margin-bottom:18px}
.section-kicker{display:block;margin-bottom:2px;font-size:13px;font-weight:700;color:var(--md-primary)}
.section-heading h2{font-size:clamp(20px,2.8vw,26px);font-weight:700}
.section-heading small{color:var(--md-on-surface-var);font-size:13px}
.text-link{padding:8px 16px;border-radius:20px;font-size:14px;font-weight:600;color:var(--md-primary);transition:background-color .2s}
.text-link:hover{background:color-mix(in srgb,var(--md-primary) 10%,transparent)}
.filter-row{display:flex;gap:8px;flex-wrap:wrap}
/* Favorites rail */
#favorites{margin-block:28px 0}
#favorites .section-heading{margin-bottom:12px}
#favorites .section-heading h2{display:flex;align-items:center;gap:8px;font-size:18px}
#favorites .section-heading h2 svg{width:20px;height:20px;fill:var(--md-heart);stroke:var(--md-heart);stroke-width:1.9}
.favorites-grid{display:flex;gap:10px;overflow-x:auto;padding-bottom:8px;scroll-snap-type:x proximity;scrollbar-width:thin}
.favorite-card{flex:0 0 auto;min-width:210px;display:flex;align-items:center;gap:12px;padding:10px 18px 10px 14px;border:1px solid var(--md-outline-var);border-radius:16px;background:var(--md-surface);scroll-snap-align:start;transition:background-color .2s,border-color .2s,transform .25s var(--md-ease)}
.favorite-card:hover{background:var(--md-surface-1);border-color:var(--md-primary);transform:translateY(-2px)}
.favorite-card .tool-icon{width:40px;height:40px;border-radius:12px}.favorite-card .tool-icon svg{width:22px;height:22px}
.favorite-card h3{margin:0;font-size:14px;font-weight:700}.favorite-card p{display:none}
.favorites-empty{flex:1;display:flex;align-items:center;gap:14px;padding:14px 18px;border:1px dashed var(--md-outline);border-radius:16px;color:var(--md-on-surface-var);font-size:14px}
.favorites-empty b{display:block;color:var(--md-on-surface);font-size:14px}.favorites-empty small{font-size:13px}
.favorites-empty svg{width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:1.8}
.favorites-empty a{margin-inline-start:auto;color:var(--md-primary);font-weight:600;white-space:nowrap}
/* Categories */
.category-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:12px}
.category-card{display:flex;align-items:center;gap:14px;padding:16px;border:1px solid var(--md-outline-var);border-radius:16px;background:var(--md-surface);color:inherit;text-align:start;cursor:pointer;transition:background-color .2s,border-color .2s,transform .25s var(--md-ease)}
.category-card:hover{background:var(--md-surface-1);border-color:var(--tone);transform:translateY(-2px)}
.category-card:active{transform:none}
.cat-symbol{width:44px;height:44px;display:grid;place-items:center;border-radius:12px;background:var(--tone-c);color:var(--tone)}
.cat-symbol svg{width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.cat-copy{display:flex;flex-direction:column;min-width:0}.cat-copy b{font-size:15px}.cat-copy small{font-size:12px;color:var(--md-on-surface-var)}.cat-copy em,.category-card i{display:none}
.cat-count{margin-inline-start:auto;font-size:12px;font-weight:600;color:var(--md-on-surface-var);white-space:nowrap}
.c-blue{--tone:#0b57d0;--tone-c:#e1ebfc}.c-green{--tone:#146c2e;--tone-c:#dcf2e3}.c-cyan{--tone:#006a6a;--tone-c:#d5f0f0}
.c-orange{--tone:#8a5100;--tone-c:#fdebd3}.c-pink{--tone:#a8365f;--tone-c:#fde3ec}.c-purple{--tone:#6750a4;--tone-c:#ece4fb}
body.dark .c-blue{--tone:#a8c7fa;--tone-c:#0f2a55}body.dark .c-green{--tone:#6dd58c;--tone-c:#123422}body.dark .c-cyan{--tone:#4fd8d8;--tone-c:#0c3535}
body.dark .c-orange{--tone:#ffb868;--tone-c:#3c2a0e}body.dark .c-pink{--tone:#ffb0c9;--tone-c:#451a2c}body.dark .c-purple{--tone:#cfbcff;--tone-c:#2d2347}
/* Tools toolbar + grid */
.tools-bar{position:sticky;top:68px;z-index:20;display:flex;align-items:center;gap:8px;margin-bottom:16px;padding:10px 4px;background:color-mix(in srgb,var(--md-bg) 92%,transparent);backdrop-filter:blur(10px);overflow-x:auto;scrollbar-width:none}
.tools-bar::-webkit-scrollbar{display:none}.chip{flex:none}
.result-count{flex:none;margin-inline-start:auto;padding-inline:8px;font-size:13px;color:var(--md-on-surface-var);white-space:nowrap}
.tools-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:12px}
.tool-card{position:relative;display:flex;flex-direction:column;gap:2px;padding:18px;border:1px solid var(--md-outline-var);border-radius:16px;background:var(--md-surface);transition:background-color .2s,border-color .2s,transform .25s var(--md-ease),box-shadow .25s}
.tool-card:hover{background:var(--md-surface-1);border-color:var(--md-primary);transform:translateY(-2px);box-shadow:var(--md-e1)}
.tool-icon{width:44px;height:44px;display:grid;place-items:center;border-radius:12px;background:var(--md-primary-container);color:var(--md-on-primary-container)}
.tool-icon svg{width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.tool-color-pass{background:#ece4fb;color:#21005d}.tool-color-image{background:#fde3ec;color:#3b0720}.tool-color-text{background:#dcf2e3;color:#072711}.tool-color-ip{background:#d5f0f0;color:#002020}.tool-color-qr,.tool-color-link{background:#fdebd3;color:#2c1600}
body.dark .tool-color-pass{background:#2d2347;color:#e9ddff}body.dark .tool-color-image{background:#451a2c;color:#ffd8e4}body.dark .tool-color-text{background:#123422;color:#c4eed0}body.dark .tool-color-ip{background:#0c3535;color:#c2eeee}body.dark .tool-color-qr,body.dark .tool-color-link{background:#3c2a0e;color:#ffddb4}
.tool-cat{margin-top:12px;font-size:12px;color:var(--md-on-surface-var)}
.tool-card h3{margin:0;font-size:16px;font-weight:700}
.tool-card p{margin:4px 0 0;font-size:13px;line-height:1.8;color:var(--md-on-surface-var);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.badge{position:absolute;top:18px;inset-inline-end:58px;padding:0 10px;border-radius:8px;background:var(--md-secondary-container);color:var(--md-on-secondary-container);font-size:11px;font-weight:700;line-height:22px}
.badge-new{background:var(--md-tertiary-container);color:var(--md-on-tertiary-container)}
.tool-link{display:inline-flex;gap:6px;margin-top:auto;padding-top:14px;font-size:13px;font-weight:600;color:var(--md-primary)}
.tool-link span{display:inline-block;transition:transform .25s var(--md-ease)}.tool-card:hover .tool-link span{transform:translateX(-4px)}
.favorite-toggle{position:absolute;top:10px;inset-inline-end:10px;width:40px;height:40px;display:grid;place-items:center;border:0;border-radius:50%;background:transparent;color:var(--md-on-surface-var);cursor:pointer;transition:background-color .2s,color .2s}
.favorite-toggle:hover{background:color-mix(in srgb,var(--md-on-surface) 8%,transparent);color:var(--md-heart)}
.favorite-toggle span{display:grid;place-items:center}
.favorite-toggle svg{width:21px;height:21px;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.favorite-toggle.is-favorite{color:var(--md-heart)}.favorite-toggle.is-favorite svg{fill:currentColor;animation:pop .4s var(--md-ease)}
.empty-state{display:none;padding:40px;text-align:center;color:var(--md-on-surface-var)}
/* Benefits */
.benefits{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-block:56px 0;padding-top:32px;border-top:1px solid var(--md-outline-var)}
.benefit{display:flex;align-items:center;gap:14px;padding:4px}
.benefit b{display:block;font-size:15px}.benefit small{color:var(--md-on-surface-var);font-size:13px}
.benefit-icon{width:44px;height:44px;display:grid;place-items:center;border-radius:12px;background:var(--md-surface-3);color:var(--md-primary)}
.benefit-icon svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}

/* Popular tools */
.popular-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:12px}
.popular-card{display:flex;align-items:center;gap:12px;padding:12px 16px;border:1px solid var(--md-outline-var);border-radius:16px;background:var(--md-surface);transition:background-color .2s,border-color .2s,transform .25s var(--md-ease)}
.popular-card:hover{background:var(--md-surface-1);border-color:var(--md-primary);transform:translateY(-2px)}
.pop-rank{flex:none;width:28px;height:28px;display:grid;place-items:center;border-radius:50%;background:var(--md-surface-3);font-size:13px;font-weight:800;color:var(--md-on-surface-var)}
.popular-card:nth-child(-n+3) .pop-rank{background:var(--md-primary);color:var(--md-on-primary)}
.popular-card .tool-icon{width:40px;height:40px;border-radius:12px}.popular-card .tool-icon svg{width:22px;height:22px}
.pop-copy{min-width:0;flex:1}.pop-copy b{display:block;font-size:15px}.pop-copy small{display:block;color:var(--md-on-surface-var);font-size:12px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.pop-copy .pop-views{color:var(--md-primary);font-weight:600;margin-top:2px}
</style>
<script>document.documentElement.classList.add("js")</script>
<?=dtc_home_head($c)?>
</head><body>
<header class="topbar" id="top"><div class="header-inner shell-w">
<a class="brand" href="#home" aria-label="DAILYkit"><span class="brand-mark"><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M29.5 5.5a13 13 0 0 0-15.8 16.8L5.8 30.2a5.7 5.7 0 0 0 8 8l7.9-7.9A13 13 0 0 0 38.5 14l-8 8-7-1.5-1.5-7 7.5-8z"/><path d="m10 34 4 4"/></svg></span><span class="brand-name">DAILY<b>kit</b><small>ابزارهای آنلاین دیلی موبایل</small></span></a>
<nav class="nav" id="mainNav"><a class="active" href="#home">خانه</a><a href="#favorites">علاقه‌مندی‌ها</a><a href="#popular">محبوب‌ترین‌ها</a><a href="#categories">دسته‌بندی ابزارها</a><a href="#tools">همه ابزارها</a><a href="#about">درباره دیلی تولز</a></nav>
<div class="top-actions"><a class="header-cta" href="#tools">پیدا کردن ابزار <span>←</span></a><div class="fav-wrap" id="favWrap"></div><button class="icon-btn theme-toggle" id="themeToggle" type="button" aria-label="تغییر پوسته" title="حالت روشن/تاریک"><svg class="moon" viewBox="0 0 24 24"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg><svg class="sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg></button><button class="menu-btn" id="menuToggle" type="button" aria-label="باز کردن منو" aria-expanded="false"><span></span><span></span><span></span></button></div>
</div></header>
<main id="home">
<section class="hero wrap"><div class="hero-copy"><h1><?=dt_e($c['headline'] ?? 'کارهای روزمره‌ات را ساده‌تر انجام بده.')?></h1><p class="hero-lead"><?=dt_e($c['subheadline'] ?? 'مجموعه‌ای از ابزارهای آنلاین سریع و کاربردی؛ بدون نصب، بدون دردسر.')?></p>
<form class="search-box" id="searchForm"><button type="submit" aria-label="جستجو"><svg viewBox="0 0 24 24"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 5 5"/></svg></button><input id="toolSearch" type="search" placeholder="دنبال چه ابزاری می‌گردی؟" autocomplete="off"><kbd>/</kbd></form>
<div class="popular"><span>جستجوی سریع:</span><button type="button" data-search="QR">QR Code</button><button type="button" data-search="تصویر">فشرده‌سازی تصویر</button><button type="button" data-search="رمز">ساخت رمز</button></div></div>
</section>
<section class="section wrap" id="favorites"><div class="section-heading"><h2><svg viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/></svg>علاقه‌مندی‌های شما</h2><small>در همین مرورگر ذخیره می‌شود</small></div><div class="favorites-grid" id="favoritesGrid"></div></section>
<?php if (!empty($popularList)): ?>
<section class="section wrap" id="popular"><div class="section-heading"><div><span class="section-kicker">پراستفاده</span><h2>محبوب‌ترین ابزارها</h2></div><small>بر اساس بازدید ۳۰ روز اخیر</small></div><div class="popular-grid">
<?php foreach ($popularList as $pr => $ps): $pt = $toolsBySlug[$ps]; $pv = isset($popularRank[$ps]) ? (int)$popularRank[$ps]['score'] : 0; ?>
<a class="popular-card" href="<?=dt_e($base . (in_array($ps, dtc_services(), true) ? '/' . $ps . '/' : '/tool/' . $ps))?>"><span class="pop-rank"><?=dt_e(dtc_fa((string)($pr + 1)))?></span><span class="tool-icon"><?=dt_icon((string)($pt['icon'] ?? 'spark'))?></span><span class="pop-copy"><b><?=dt_e($pt['title'] ?? $ps)?></b><small><?=dt_e($pt['description'] ?? '')?></small><?php if ($pv > 0): ?><small class="pop-views"><?=dt_e(dtc_fa(number_format($pv)))?> بازدید در ۳۰ روز</small><?php endif; ?></span></a>
<?php endforeach; ?></div></section>
<?php endif; ?>

<section class="section wrap" id="categories"><div class="section-heading"><div><span class="section-kicker">مرتب و دسته‌بندی‌شده</span><h2>ابزارها برای هر کاری</h2></div><a class="text-link" href="#tools">مشاهده همه ابزارها <span>←</span></a></div><div class="category-grid">
<?php foreach($groups as $key=>$g): if(($counts[$key]??0)<1) continue; ?><button class="category-card <?=dt_e($g['class'])?>" type="button" data-category="<?=dt_e($key)?>"><span class="cat-symbol"><?=dt_icon((string)$g['icon'])?></span><span class="cat-copy"><b><?=dt_e($g['title'])?></b><small><?=dt_e($g['desc'])?></small><em>مشاهده ابزارها</em></span><span class="cat-count"><?=number_format($counts[$key],0,'.','٬')?> ابزار</span><i>←</i></button><?php endforeach; ?>
</div></section>
<section class="section tools-section wrap" id="tools"><div class="section-heading"><div><span class="section-kicker">مجموعه ابزارهای دیلی</span><h2>همه ابزارها</h2></div><div class="filter-row"><button class="filter active" type="button" data-filter="all">همه</button><button class="filter" type="button" data-filter="popular">محبوب</button><button class="filter" type="button" data-filter="new">جدید</button></div></div>
<div class="tools-grid" id="toolsGrid">
<?php foreach($enabledTools as $i=>$t): $slug=(string)$t['slug']; $cat=$map[$slug]??'utility'; $tags=[]; if(in_array($slug,$popular,true))$tags[]='popular'; if(in_array($slug,$newTools,true))$tags[]='new'; $color=($cat==='daily'?'tool-color-json':($cat==='image'?'tool-color-image':($cat==='security'?'tool-color-pass':($cat==='text'?'tool-color-text':($cat==='network'?'tool-color-ip':($slug==='qr-generator'?'tool-color-qr':'tool-color-json')))))); ?>
<article class="tool-card" data-id="<?=dt_e($slug)?>" data-name="<?=dt_e(($t['title']??'').' '.($t['description']??'').' '.$slug)?>" data-category="<?=dt_e($cat)?>" data-tags="<?=dt_e(implode(' ',$tags))?>"><button class="favorite-toggle" type="button" aria-label="افزودن به علاقه‌مندی‌ها" title="افزودن به علاقه‌مندی‌ها"><span><svg viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/></svg></span></button><div class="tool-icon <?=dt_e($color)?>"><?=dt_icon((string)($t['icon']??'spark'))?></div><?php if($cat==='daily'): ?><span class="badge">سرویس دیلی</span><?php elseif(in_array($slug,$newTools,true)): ?><span class="badge badge-new">جدید</span><?php endif; ?><h3><?=dt_e($t['title']??'')?></h3><p><?=dt_e($t['description']??'')?></p><a href="<?=dt_e($base.(in_array($slug,['dailychat','dailypaste','dailyfile','daily-time','daily-state'],true)?'/'.$slug.'/':'/tool/'.$slug))?>" class="tool-link">ورود به ابزار <span>←</span></a></article>
<?php endforeach; ?></div><div class="empty-state" id="emptyState">ابزاری با این مشخصات پیدا نشد.</div></section>

<section class="benefits wrap" id="about"><div class="benefit"><span class="benefit-icon"><svg viewBox="0 0 24 24"><path d="M13 3 5 14h6l-1 7 8-11h-6Z"/></svg></span><div><b>سریع و سبک</b><small>بدون مراحل اضافه و بدون ثبت‌نام</small></div></div><div class="benefit"><span class="benefit-icon"><svg viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></span><div><b>حریم خصوصی</b><small>پردازش ابزارها در مرورگر شما انجام می‌شود</small></div></div><div class="benefit"><span class="benefit-icon"><svg viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg></span><div><b>بدون نصب</b><small>روی موبایل و دسکتاپ، مستقیم در مرورگر</small></div></div></section>
</main>
<footer class="footer"><div class="footer-inner shell-w"><div class="footer-brand"><a class="brand" href="#home" aria-label="DAILYkit"><span class="brand-mark"><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M29.5 5.5a13 13 0 0 0-15.8 16.8L5.8 30.2a5.7 5.7 0 0 0 8 8l7.9-7.9A13 13 0 0 0 38.5 14l-8 8-7-1.5-1.5-7 7.5-8z"/><path d="m10 34 4 4"/></svg></span><span class="brand-name">DAILY<b>kit</b><small>ابزارهای آنلاین دیلی موبایل</small></span></a><p>ابزارهای ساده و کاربردی برای کارهای هر روز؛ سریع، رایگان و همیشه در دسترس.</p><span class="footer-made">بخشی از خانواده DAILYMOBILE.IR</span></div><nav class="footer-col"><h4>دسترسی سریع</h4><a href="#home">صفحه اصلی</a><a href="#favorites">علاقه‌مندی‌ها</a><a href="#popular">محبوب‌ترین‌ها</a><a href="#categories">دسته‌بندی ابزارها</a><a href="#tools">تمام ابزارها</a></nav><nav class="footer-col"><h4>سرویس‌های دیلی</h4><a href="<?=dt_e($base)?>/dailychat/">DAILYchat</a><a href="<?=dt_e($base)?>/dailypaste/">DAILYpaste</a><a href="<?=dt_e($base)?>/dailyfile/">DAILYfile</a><a href="<?=dt_e($base)?>/daily-time/">DAILY Time</a><a href="<?=dt_e($base)?>/daily-state/">DAILY State</a></nav><div class="footer-cta"><b>ابزار دلخواهت را پیدا نکردی؟</b><p>پیشنهادت را برای اضافه شدن ابزارهای جدید با ما در میان بگذار.</p><a href="mailto:hello@dailymobile.ir">ارسال پیشنهاد</a></div></div><div class="footer-bottom shell-w"><small>© <?=date('Y')?> DAILYkit · بخشی از DAILYMOBILE.IR</small><a class="to-top" href="#home">بازگشت به بالا <svg viewBox="0 0 24 24"><path d="M12 19V5M5 12l7-7 7 7"/></svg></a></div></footer>
<div class="tool-toast" id="toolToast" role="status" aria-live="polite"></div>
<script>
(()=>{'use strict';const search=document.getElementById('toolSearch'),cards=[...document.querySelectorAll('.tool-card')],empty=document.getElementById('emptyState'),grid=document.getElementById('toolsGrid');let filter='all',category='all';
function apply(){const q=(search.value||'').trim().toLocaleLowerCase('fa');let n=0;cards.forEach(c=>{const ok=(!q||(c.dataset.name+' '+c.textContent).toLocaleLowerCase('fa').includes(q))&&(category==='all'||c.dataset.category===category)&&(filter==='all'||(c.dataset.tags||'').split(' ').includes(filter));c.hidden=!ok;if(ok)n++;});empty.style.display=n?'none':'block';document.dispatchEvent(new CustomEvent('dt:count',{detail:{n:n,c:category,f:filter}}));}
window.dtSet=function(c){category=c;apply();};search.addEventListener('input',apply);document.getElementById('searchForm').addEventListener('submit',e=>{e.preventDefault();apply();document.getElementById('tools').scrollIntoView({behavior:'smooth'});});
document.querySelectorAll('[data-search]').forEach(b=>b.addEventListener('click',()=>{search.value=b.dataset.search;category='all';filter='all';document.querySelectorAll('.filter').forEach(x=>x.classList.toggle('active',x.dataset.filter==='all'));apply();document.getElementById('tools').scrollIntoView({behavior:'smooth'});}));
document.querySelectorAll('.filter').forEach(b=>b.addEventListener('click',()=>{filter=b.dataset.filter;document.querySelectorAll('.filter').forEach(x=>x.classList.toggle('active',x===b));apply();}));
document.querySelectorAll('.category-card').forEach(b=>b.addEventListener('click',()=>{category=b.dataset.category;filter='all';search.value='';document.querySelectorAll('.filter').forEach(x=>x.classList.toggle('active',x.dataset.filter==='all'));apply();document.getElementById('tools').scrollIntoView({behavior:'smooth'});}));
const theme=document.getElementById('themeToggle');try{const v=localStorage.getItem('dailytools-theme');document.body.classList.toggle('dark',v?v==='dark':matchMedia('(prefers-color-scheme:dark)').matches);}catch(e){}theme.addEventListener('click',()=>{document.body.classList.toggle('dark');try{localStorage.setItem('dailytools-theme',document.body.classList.contains('dark')?'dark':'light')}catch(e){}});
document.getElementById('menuToggle').addEventListener('click',()=>document.getElementById('mainNav').classList.toggle('open'));document.querySelectorAll('.nav a').forEach(a=>a.addEventListener('click',()=>document.getElementById('mainNav').classList.remove('open')));document.addEventListener('keydown',e=>{if(e.key==='/'&&!['INPUT','TEXTAREA'].includes(document.activeElement.tagName)){e.preventDefault();search.focus();}});
const favKey='dailytools-favorites-v1';let fav=[];try{fav=JSON.parse(localStorage.getItem(favKey)||'[]')}catch(e){}const favGrid=document.getElementById('favoritesGrid');function renderFav(){cards.forEach(c=>{const b=c.querySelector('.favorite-toggle'),yes=fav.includes(c.dataset.id);b.classList.toggle('is-favorite',yes);});favGrid.innerHTML='';const selected=cards.filter(c=>fav.includes(c.dataset.id));if(!selected.length){favGrid.innerHTML='<div class="favorites-empty"><svg viewBox="0 0 24 24"><path d="M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z"/></svg><div><b>هنوز ابزاری ذخیره نکرده‌اید</b><small>با زدن قلب روی هر ابزار، همین‌جا برای دسترسی سریع می‌ماند.</small></div><a href="#tools">دیدن ابزارها ←</a></div>';return;}selected.forEach(c=>{const a=document.createElement('a');a.className='favorite-card';a.href=c.querySelector('.tool-link').href;const icon=c.querySelector('.tool-icon').cloneNode(true),h=document.createElement('h3'),p=document.createElement('p');h.textContent=c.querySelector('h3').textContent;p.textContent=c.querySelector('p').textContent;a.append(icon,h,p);favGrid.append(a);});}
window.dtFavRefresh=function(){try{fav=JSON.parse(localStorage.getItem(favKey)||'[]')}catch(e){fav=[]}renderFav()};grid.addEventListener('click',e=>{const b=e.target.closest('.favorite-toggle');if(!b)return;const id=b.closest('.tool-card').dataset.id;fav=fav.includes(id)?fav.filter(x=>x!==id):[...fav,id];try{localStorage.setItem(favKey,JSON.stringify(fav))}catch(e){}renderFav();document.dispatchEvent(new Event('dt:fav'));});renderFav();
if('IntersectionObserver'in window){const obs=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('is-visible');obs.unobserve(e.target)}}),{threshold:.1});document.querySelectorAll('.section-heading,.category-card,.tool-card,.quick-wrap,.benefits,.hero-copy').forEach(el=>{el.classList.add('reveal');obs.observe(el)});}
})();
</script><script>(()=>{const K='dailytools-favorites-v1',d=document,HEART="<svg viewBox=\"0 0 24 24\"><path d=\"M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z\"/></svg>";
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
<script>(()=>{const d=document,$=(q,r=d)=>r.querySelector(q),$$=(q,r=d)=>[...r.querySelectorAll(q)];
const bar=$('.topbar'),sc=()=>bar.classList.toggle('scrolled',scrollY>8);sc();addEventListener('scroll',sc,{passive:true});
const mb=$('#menuToggle'),nav=$('#mainNav');mb.addEventListener('click',()=>{const o=nav.classList.contains('open');mb.classList.toggle('open',o);mb.setAttribute('aria-expanded',String(o))});
$$('.nav a').forEach(a=>a.addEventListener('click',()=>{mb.classList.remove('open');mb.setAttribute('aria-expanded','false')}));
const fa=n=>Number(n).toLocaleString('fa-IR');
const cats=$$('.category-card'),cards=$$('.tool-card'),sec=$('#tools'),head=$('.section-heading',sec),catTitle={};
cats.forEach(c=>{catTitle[c.dataset.category]=c.querySelector('.cat-copy b').textContent});
cards.forEach(c=>{const l=d.createElement('div');l.className='tool-cat';l.textContent=catTitle[c.dataset.category]||'';c.querySelector('h3').before(l)});
if(window.DTFav)DTFav.mount($('#favWrap'),cards.map(c=>({s:c.dataset.id,t:c.querySelector('h3').textContent,u:c.querySelector('.tool-link').getAttribute('href'),svg:c.querySelector('.tool-icon').innerHTML})));
const tb=d.createElement('div');tb.className='tools-bar';tb.setAttribute('role','toolbar');tb.setAttribute('aria-label','فیلتر دسته‌بندی');
const mk=(c,t,on)=>{const x=d.createElement('button');x.type='button';x.className='chip'+(on?' active':'');x.dataset.c=c;x.textContent=t;x.onclick=()=>window.dtSet&&window.dtSet(c);tb.append(x)};
mk('all','همه دسته‌ها',true);cats.forEach(c=>mk(c.dataset.category,catTitle[c.dataset.category],false));
const cnt=d.createElement('span');cnt.className='result-count';cnt.setAttribute('aria-live','polite');cnt.textContent=fa(cards.length)+' ابزار';tb.append(cnt);head.after(tb);
d.addEventListener('dt:count',e=>{cnt.textContent=fa(e.detail.n)+' ابزار';$$('.chip',tb).forEach(x=>x.classList.toggle('active',x.dataset.c===e.detail.c))});
if('IntersectionObserver'in window){
const links=$$('.nav a'),spy=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting)links.forEach(a=>a.classList.toggle('active',a.getAttribute('href')==='#'+e.target.id))}),{rootMargin:'-35% 0px -60% 0px'});
['home','favorites','popular','categories','tools','about'].map(i=>d.getElementById(i)).filter(Boolean).forEach(x=>spy.observe(x));
const rv=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){e.target.classList.add('in');rv.unobserve(e.target)}}),{threshold:.06});
['.section-heading','.category-card','.tool-card','.benefit'].forEach(g=>$$(g).forEach((el,i)=>{el.classList.add('rv');el.style.setProperty('--i',i%6);rv.observe(el)}))}
})();</script>
</body></html>
