<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>DAILY Time - ابر ابزار هوشمند زمان و تقویم</title>
<style>
/* متغیرهای رنگی DAILY Time - تم اختصاصی آبی و ارغوانی متریال */
:root {
    --bg: #f4f6f9; --card: #ffffff; --input-bg: #f8fafc; --text: #1e293b; --muted: #64748b;
    --border: #e2e8f0; --primary: #3b82f6; --primary-hover: #2563eb; --btn-text: #ffffff;
    --secondary: #8b5cf6; --success: #10b981; --danger: #ef4444;
    --radius-lg: 24px; --radius-md: 16px;
    --shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
}
body.dark {
    --bg: #090d16; --card: #111827; --input-bg: #1f2937; --text: #f3f4f6; --muted: #9ca3af;
    --border: #374151; --primary: #3b82f6; --primary-hover: #60a5fa; --btn-text: #ffffff;
    --shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3);
}

* { margin: 0; padding: 0; box-sizing: border-box; font-family: system-ui, -apple-system, sans-serif; -webkit-tap-highlight-color: transparent; }
body { background: var(--bg); color: var(--text); min-height: 100vh; display: flex; flex-direction: column; transition: background 0.3s ease, color 0.3s ease; }

/* Navbar */
.navbar { width: 100%; max-width: 1200px; margin: 0 auto; padding: 24px 20px; display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); }
.logo-area { display: flex; align-items: center; gap: 12px; text-decoration: none; }
.logo-icon { background: linear-gradient(135deg, var(--primary), var(--secondary)); color: #ffffff; width: 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 20px; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.25); }
.logo-text { font-size: 20px; font-weight: 800; color: var(--text); letter-spacing: -0.5px; }
.theme-btn { background: var(--card); border: 1px solid var(--border); color: var(--text); width: 40px; height: 40px; border-radius: 12px; cursor: pointer; display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow); transition: all 0.2s ease; }
.theme-btn:hover { border-color: var(--primary); }

/* Main Layout Grid */
.container { width: 100%; max-width: 1200px; margin: 0 auto; padding: 24px 15px; flex: 1; display: grid; grid-template-columns: 1.2fr 1.8fr; gap: 24px; }

/* 🌟 انیمیشن نرم ورود متریال برای کارت‌ها مشابه DAILYchat */
@keyframes cardAppear {
    from { opacity: 0; transform: translateY(12px) scale(0.98); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}

.card { background: var(--card); border: 1px solid var(--border); border-radius: var(--radius-lg); padding: 32px; box-shadow: var(--shadow); transition: background 0.3s ease, border-color 0.3s ease; animation: cardAppear 0.35s cubic-bezier(0.4, 0, 0.2, 1) forwards; display: flex; flex-direction: column; gap: 4px; height: fit-content; }
h1, h2, h3 { font-size: 19px; font-weight: 800; color: var(--text); display: flex; align-items: center; gap: 10px; margin-bottom: 4px; }
.desc { color: var(--muted); font-size: 13px; margin-bottom: 20px; line-height: 1.6; border-bottom: 1px dashed var(--border); padding-bottom: 12px; }

/* Live Panel Elements */
.clock-display { font-size: 52px; font-weight: 900; color: var(--primary); text-align: center; margin: 15px 0; direction: ltr; font-variant-numeric: tabular-nums; text-shadow: 0 4px 12px rgba(59, 130, 246, 0.1); }
.date-display { text-align: center; font-size: 17px; font-weight: 700; color: var(--text); }
.miladi-display { text-align: center; font-size: 13px; color: var(--muted); margin-bottom: 15px; direction: ltr; }
.event-badge { background: rgba(139, 92, 246, 0.08); color: var(--secondary); border: 1px solid rgba(139, 92, 246, 0.15); padding: 12px; border-radius: var(--radius-md); font-size: 13px; font-weight: 700; display: flex; align-items: center; gap: 8px; margin-bottom: 20px; line-height: 1.5; }

/* Year Progress Component */
.progress-container { background: var(--input-bg); border: 1px solid var(--border); padding: 14px; border-radius: var(--radius-md); margin-bottom: 15px; }
.progress-label-row { display: flex; justify-content: space-between; font-size: 12px; font-weight: 700; margin-bottom: 8px; }
.progress-bar-bg { width: 100%; height: 8px; background: var(--border); border-radius: 99px; overflow: hidden; }
.progress-bar-fill { height: 100%; width: 0%; background: linear-gradient(90deg, var(--primary), var(--secondary)); border-radius: 99px; transition: width 0.8s cubic-bezier(0.4, 0, 0.2, 1); }

/* Sub-sections inside Left Card */
.sub-title { font-size: 14px; font-weight: 700; color: var(--text); margin: 15px 0 8px 0; display: flex; align-items: center; gap: 6px; }
.world-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.world-item { background: var(--input-bg); border: 1px solid var(--border); padding: 10px 14px; border-radius: 12px; display: flex; justify-content: space-between; align-items: center; }
.world-name { font-size: 12px; font-weight: 600; color: var(--muted); }
.world-time { font-size: 14px; font-weight: 700; font-variant-numeric: tabular-nums; direction: ltr; }

/* Monthly Events Box */
.month-events-box { background: var(--input-bg); border: 1px solid var(--border); padding: 12px; border-radius: 12px; max-height: 150px; overflow-y: auto; font-size: 12px; display: flex; flex-direction: column; gap: 8px; }
.month-event-item { display: flex; justify-content: space-between; border-bottom: 1px solid rgba(0,0,0,0.03); padding-bottom: 4px; }
body.dark .month-event-item { border-bottom-color: rgba(255,255,255,0.03); }

/* Master Tabs Navigation */
.master-tabs { display: flex; gap: 6px; overflow-x: auto; background: var(--input-bg); border: 1px solid var(--border); padding: 6px; border-radius: 16px; margin-bottom: 20px; white-space: nowrap; -webkit-overflow-scrolling: touch; }
.master-tabs::-webkit-scrollbar { display: none; }
.m-tab-btn { padding: 10px 16px; border: none; background: transparent; color: var(--muted); font-size: 13px; font-weight: 700; border-radius: 10px; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; gap: 6px; }
.m-tab-btn.active { background: var(--card); color: var(--primary); box-shadow: 0 4px 10px rgba(0,0,0,0.04); border: 1px solid var(--border); }

/* Inner Sub Tabs */
.inner-tabs { display: flex; background: var(--input-bg); border-radius: 10px; padding: 4px; margin-bottom: 15px; border: 1px solid var(--border); }
.inner-btn { flex: 1; padding: 8px; border: none; background: transparent; color: var(--muted); font-size: 12px; font-weight: 700; border-radius: 6px; cursor: pointer; text-align: center; }
.inner-btn.active { background: var(--card); color: var(--primary); box-shadow: 0 2px 4px rgba(0,0,0,0.03); }

/* Forms & Inputs */
.tool-content { display: none; animation: fadeIn 0.3s ease forwards; }
.tool-content.active { display: block; }
.text-input { width: 100%; background: var(--input-bg); border: 1px solid var(--border); color: var(--text); border-radius: var(--radius-md); padding: 14px 16px; font-size: 14px; outline: none; transition: all 0.2s; text-align: center; }
.text-input:focus { border-color: var(--primary); background: var(--card); box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.08); }
.flex-inputs { display: flex; gap: 10px; margin-bottom: 15px; direction: ltr; }
.flex-inputs input, .flex-inputs select { flex: 1; }

/* Buttons */
.action-btn { width: 100%; background: linear-gradient(135deg, var(--primary), var(--secondary)); color: var(--btn-text); border: none; padding: 16px; font-size: 14px; font-weight: 700; border-radius: var(--radius-md); cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 4px 12px rgba(59, 130, 246, 0.15); transition: all 0.2s ease; }
.action-btn:hover { transform: translateY(-2px); box-shadow: 0 6px 15px rgba(59, 130, 246, 0.25); }
.btn-danger { background: linear-gradient(135deg, var(--danger), #b91c1c); box-shadow: 0 4px 12px rgba(239, 68, 68, 0.15); }

/* Specialized UI Elements */
.result-box { margin-top: 15px; background: rgba(59, 130, 246, 0.04); border: 1px solid rgba(59, 130, 246, 0.15); padding: 16px; border-radius: var(--radius-md); text-align: center; font-size: 14px; font-weight: 700; color: var(--text); line-height: 1.6; }
.stopwatch-time { font-size: 42px; font-weight: 900; text-align: center; margin: 15px 0; font-variant-numeric: tabular-nums; direction: ltr; color: var(--text); }
.btn-group { display: flex; gap: 10px; margin-bottom: 15px; }
.lap-list { max-height: 120px; overflow-y: auto; background: var(--input-bg); border: 1px solid var(--border); border-radius: 12px; padding: 10px; font-size: 13px; display: flex; flex-direction: column; gap: 6px; }
.lap-item { display: flex; justify-content: space-between; font-variant-numeric: tabular-nums; direction: ltr; padding: 6px; border-bottom: 1px solid rgba(0,0,0,0.02); }

/* Footer Info Area */
.footer-area { width: 100%; max-width: 1200px; margin: 24px auto 40px auto; padding: 0 15px; }
.footer-card { background: var(--card); border: 1px dashed var(--border); border-radius: var(--radius-lg); padding: 24px 32px; box-shadow: var(--shadow); }
.footer-title { font-size: 15px; font-weight: 800; color: var(--text); margin-bottom: 10px; display: flex; align-items: center; gap: 8px; }
.footer-text { font-size: 13px; color: var(--muted); line-height: 1.8; text-align: justify; }

/* 🌟 استایل مدرن Snackbar (Toast) مشابه فایل Chat */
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

/* 🌟 افکت‌های موجی متریال (Ripple Effect) */
.ripple { position: relative; overflow: hidden; }
.ripple-wave { position: absolute; border-radius: 50%; background: rgba(255, 255, 255, 0.3); transform: scale(0); animation: ripple-animation 0.55s linear; pointer-events: none; }
.theme-btn .ripple-wave { background: rgba(0, 0, 0, 0.08); }
body.dark .theme-btn .ripple-wave { background: rgba(255, 255, 255, 0.15); }
@keyframes ripple-animation { to { transform: scale(4); opacity: 0; } }
@keyframes fadeIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: translateY(0); } }

/* ========================================= */
/* 📱 بهینه‌سازی کامل و دقیق برای موبایل (Responsive) */
/* ========================================= */
@media(max-width: 992px) {
    .container { grid-template-columns: 1fr; gap: 15px; padding: 15px; }
}

@media(max-width: 680px) {
    .navbar { padding: 16px 15px; }
    .card { padding: 20px; border-radius: 20px; }
    .clock-display { font-size: 42px; margin: 10px 0; }
    .stopwatch-time { font-size: 38px; }
    
    /* تبدیل فیلدهای کنار هم به روی هم در موبایل برای تایپ راحت‌تر */
    .flex-inputs { flex-direction: column; gap: 10px; }
    .text-input { padding: 12px; font-size: 14px; }
    
    /* تبدیل دکمه‌های کرنومتر/تایمر به ستونی در صفحات خیلی کوچک */
    .btn-group { flex-direction: column; gap: 10px; }
    
    .m-tab-btn { padding: 10px 14px; font-size: 13px; }
    .footer-card { padding: 20px; }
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
    <a href="#" class="logo-area">
        <div class="logo-icon">T</div>
        <div class="logo-text">DAILY Time</div>
    </a>
    <button class="theme-btn ripple" onclick="toggleTheme()" onmousedown="createRipple(event)" id="themeBtn" aria-label="تغییر پوسته">
        <svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>
    </button>
</div>

<div class="container">
    
    <div class="card">
        <h2>
            <svg viewBox="0 0 24 24" width="22" height="22" stroke="var(--primary)" stroke-width="2" fill="none"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            وضعیت کنونی زمان
        </h2>
        <div class="desc">نمایش ثانیه‌به‌ثانیه‌ زمان محلی سیستم، تاریخ‌های رسمی کشور و مانیتورینگ مناطق زمانی پایتخت‌های مهم جهان.</div>
        
        <div class="clock-display" id="liveClock">00:00:00</div>
        <div class="date-display" id="shamsiDate">در حال محاسبه...</div>
        <div class="miladi-display" id="miladiDate">...</div>
        
        <div class="event-badge" id="eventBadge" style="display: none;">
            <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2" fill="none"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path></svg>
            <span id="eventText"></span>
        </div>

        <div class="progress-container">
            <div class="progress-label-row">
                <span style="color: var(--text);">میزان سپری‌شده از سال جاری</span>
                <span id="yearProgressPercent" style="color: var(--primary);">0%</span>
            </div>
            <div class="progress-bar-bg">
                <div class="progress-bar-fill" id="yearProgressFill"></div>
            </div>
            <div style="font-size: 11px; color: var(--muted); margin-top: 6px; text-align: left;" id="yearProgressDetails">0 روز سپری شده</div>
        </div>

        <div class="sub-title">
            <svg viewBox="0 0 24 24" width="16" height="16" stroke="var(--secondary)" stroke-width="2" fill="none"><circle cx="12" cy="12" r="10"></circle><line x1="2" y1="12" x2="22" y2="12"></line><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"></path></svg>
            ساعت جهانی (World Clock)
        </div>
        <div class="world-grid">
            <div class="world-item"><span class="world-name">تهران</span><span class="world-time" id="tz_tehran">00:00</span></div>
            <div class="world-item"><span class="world-name">لندن</span><span class="world-time" id="tz_london">00:00</span></div>
            <div class="world-item"><span class="world-name">نیویورک</span><span class="world-time" id="tz_newyork">00:00</span></div>
            <div class="world-item"><span class="world-name">توکیو</span><span class="world-time" id="tz_tokyo">00:00</span></div>
        </div>

        <div class="sub-title">
            <svg viewBox="0 0 24 24" width="16" height="16" stroke="var(--success)" stroke-width="2" fill="none"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
            مناسبت‌های این ماه
        </div>
        <div class="month-events-box" id="monthEventsContainer"></div>
    </div>

    <div class="card">
        <div class="master-tabs">
            <button class="m-tab-btn active" onclick="switchMasterTab('converter')">مبدل تاریخ</button>
            <button class="m-tab-btn" onclick="switchMasterTab('ageCalc')">محاسبه سن</button>
            <button class="m-tab-btn" onclick="switchMasterTab('alarm')">زنگ هشدار</button>
            <button class="m-tab-btn" onclick="switchMasterTab('timer')">تایمر</button>
            <button class="m-tab-btn" onclick="switchMasterTab('stopwatch')">کرنومتر</button>
        </div>

        <div id="tool_converter" class="tool-content active">
            <h3>مبدل هوشمند تاریخ</h3>
            <div class="desc">تبدیل بسیار دقیق تاریخ‌های شمسی به میلادی و برعکس بدون نیاز به اتصال شبکه.</div>
            <div class="inner-tabs">
                <button class="inner-btn active" id="btn_toMiladi" onclick="switchConvTab('toMiladi')">شمسی به میلادی</button>
                <button class="inner-btn" id="btn_toShamsi" onclick="switchConvTab('toShamsi')">میلادی به شمسی</button>
            </div>
            <form id="form_toMiladi" onsubmit="convertToMiladi(event)">
                <div class="flex-inputs">
                    <input type="number" id="sh_d" class="text-input" placeholder="روز" min="1" max="31" required>
                    <input type="number" id="sh_m" class="text-input" placeholder="ماه" min="1" max="12" required>
                    <input type="number" id="sh_y" class="text-input" placeholder="سال (۱۴۰۳)" required>
                </div>
                <button type="submit" class="action-btn ripple" onmousedown="createRipple(event)">تبدیل به میلادی</button>
            </form>
            <form id="form_toShamsi" onsubmit="convertToShamsi(event)" style="display: none;">
                <div class="flex-inputs">
                    <input type="number" id="mi_d" class="text-input" placeholder="Day" min="1" max="31" required>
                    <input type="number" id="mi_m" class="text-input" placeholder="Month" min="1" max="12" required>
                    <input type="number" id="mi_y" class="text-input" placeholder="Year" required>
                </div>
                <button type="submit" class="action-btn ripple" onmousedown="createRipple(event)">تبدیل به شمسی</button>
            </form>
            <div class="result-box" id="convResult" style="display: none;"></div>
        </div>

        <div id="tool_ageCalc" class="tool-content">
            <h3>محاسبه‌گر سن و فواصل زمانی</h3>
            <div class="desc">تاریخ تولد خود را بر اساس تقویم شمسی یا میلادی وارد کنید تا سن دقیق شما محاسبه شود.</div>
            
            <div class="inner-tabs">
                <button class="inner-btn active" id="btn_ageShamsi" onclick="switchAgeTab('shamsi')">تولد شمسی</button>
                <button class="inner-btn" id="btn_ageMiladi" onclick="switchAgeTab('miladi')">تولد میلادی</button>
            </div>

            <form id="form_ageShamsi" onsubmit="calculateAge(event, 'shamsi')">
                <div class="flex-inputs">
                    <input type="number" id="age_sh_d" class="text-input" placeholder="روز" min="1" max="31" required>
                    <input type="number" id="age_sh_m" class="text-input" placeholder="ماه" min="1" max="12" required>
                    <input type="number" id="age_sh_y" class="text-input" placeholder="سال تولد" required>
                </div>
                <button type="submit" class="action-btn ripple" onmousedown="createRipple(event)">بررسی دقیق سن (شمسی)</button>
            </form>

            <form id="form_ageMiladi" onsubmit="calculateAge(event, 'miladi')" style="display: none;">
                <div class="flex-inputs">
                    <input type="number" id="age_mi_d" class="text-input" placeholder="Day" min="1" max="31" required>
                    <input type="number" id="age_mi_m" class="text-input" placeholder="Month" min="1" max="12" required>
                    <input type="number" id="age_mi_y" class="text-input" placeholder="Year of Birth" required>
                </div>
                <button type="submit" class="action-btn ripple" onmousedown="createRipple(event)">بررسی دقیق سن (میلادی)</button>
            </form>

            <div class="result-box" id="ageResult" style="display: none;"></div>
        </div>

        <div id="tool_alarm" class="tool-content">
            <h3>زنگ هشدار آفلاین</h3>
            <div class="desc">تنظیم آلارم برای ساعت مشخص. صدا به صورت کاملاً مستقل و با استفاده از موتور پردازش صوتی داخلی مرورگر تولید می‌شود.</div>
            <div class="flex-inputs">
                <input type="time" id="alarmTime" class="text-input" style="font-size: 18px;">
            </div>
            <div class="btn-group">
                <button onclick="setAlarm()" class="action-btn ripple" onmousedown="createRipple(event)">تنظیم زنگ</button>
                <button onclick="clearAlarm()" class="action-btn btn-danger ripple" onmousedown="createRipple(event)">قطع/لغو</button>
            </div>
            <div class="result-box" id="alarmStatus">هیچ زنگ هشداری فعال نیست.</div>
        </div>

        <div id="tool_timer" class="tool-content">
            <h3>تایمر معکوس (Countdown)</h3>
            <div class="desc">تعیین مدت زمان برای شمارش معکوس. پس از پایان زمان، بوق هشدار خودکار نواخته خواهد شد.</div>
            <div class="flex-inputs" id="timerInputs">
                <input type="number" id="t_m" class="text-input" placeholder="دقیقه" min="0" value="5">
                <input type="number" id="t_s" class="text-input" placeholder="ثانیه" min="0" max="59" value="0">
            </div>
            <div class="stopwatch-time" id="timerDisplay" style="display:none; color:var(--secondary);">05:00</div>
            <div class="btn-group">
                <button id="btnTimerStart" onclick="toggleTimer()" class="action-btn ripple" onmousedown="createRipple(event)">شروع</button>
                <button onclick="resetTimer()" class="action-btn btn-danger ripple" onmousedown="createRipple(event)">بازنشانی</button>
            </div>
        </div>

        <div id="tool_stopwatch" class="tool-content">
            <h3>کرنومتر متریال</h3>
            <div class="desc">محاسبه‌گر صدم‌ثانیه‌ای فواصل رکورد زنی همراه با ثبت لَپ (دور) های مختلف.</div>
            <div class="stopwatch-time" id="swDisplay">00:00:00.00</div>
            <div class="btn-group">
                <button id="btnSwStart" onclick="toggleStopwatch()" class="action-btn ripple" onmousedown="createRipple(event)">شروع</button>
                <button id="btnSwLap" onclick="recordSwLap()" class="action-btn ripple" onmousedown="createRipple(event)" style="background:var(--secondary);" disabled>ثبت دور</button>
                <button onclick="resetStopwatch()" class="action-btn btn-danger ripple" onmousedown="createRipple(event)">بازنشانی</button>
            </div>
            <div class="lap-list" id="swLapList" style="display: none;"></div>
        </div>

    </div>
</div>

<div class="footer-area">
    <div class="footer-card">
        <div class="footer-title">
            <svg viewBox="0 0 24 24" width="18" height="18" stroke="var(--primary)" stroke-width="2" fill="none"><path d="M12 22c5.523 0 10-4.477 10-10S17.523 2 12 2 2 6.477 2 12s4.477 10 10 10z"></path><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
            درباره ابزار پیشرفته زمان DAILY Time
        </div>
        <div class="footer-text">
            <strong>DAILY Time</strong> یک ماژول متمرکز، بومی و بدون وابستگی (Zero-Dependency) از ابزارهای هوشمند است که به صورت کاملاً مستقل و آفلاین درون مرورگر کاربر اجرا می‌شود. این سیستم با بهره‌گیری از هسته محاسباتی بهینه‌سازی‌شده برای الگوریتم استاندارد جلالی، امنیت و حفظ حریم خصوصی را تضمین می‌کند.
        </div>
    </div>
</div>

<script>
// ==========================================
// توابع متریال دیزاین و رابط کاربری
// ==========================================
let toastTimeout;
function showToast(message) {
    const toast = document.getElementById("customToast");
    toast.innerText = message;
    toast.classList.add("show");
    clearTimeout(toastTimeout);
    toastTimeout = setTimeout(() => { toast.classList.remove("show"); }, 2800);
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

function toggleTheme(){
    document.body.classList.toggle('dark');
    const isDark = document.body.classList.contains('dark');
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
    updateThemeButton(isDark);
}

function updateThemeButton(isDark) {
    const btn = document.getElementById('themeBtn');
    btn.innerHTML = isDark ? 
    `<svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></svg>` :
    `<svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>`;
}

function switchMasterTab(tabId) {
    document.querySelectorAll('.m-tab-btn').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.tool-content').forEach(c => c.classList.remove('active'));
    event.currentTarget.classList.add('active');
    document.getElementById('tool_' + tabId).classList.add('active');
}

function switchConvTab(type) {
    document.getElementById('btn_toMiladi').classList.remove('active');
    document.getElementById('btn_toShamsi').classList.remove('active');
    document.getElementById('form_toMiladi').style.display = 'none';
    document.getElementById('form_toShamsi').style.display = 'none';
    document.getElementById('convResult').style.display = 'none';
    document.getElementById('btn_' + type).classList.add('active');
    document.getElementById('form_' + type).style.display = 'block';
}

function switchAgeTab(type) {
    document.getElementById('btn_ageShamsi').classList.remove('active');
    document.getElementById('btn_ageMiladi').classList.remove('active');
    document.getElementById('form_ageShamsi').style.display = 'none';
    document.getElementById('form_ageMiladi').style.display = 'none';
    document.getElementById('ageResult').style.display = 'none';
    document.getElementById('btn_age' + (type === 'shamsi' ? 'Shamsi' : 'Miladi')).classList.add('active');
    document.getElementById('form_age' + (type === 'shamsi' ? 'Shamsi' : 'Miladi')).style.display = 'block';
}

// ==========================================
// هسته محاسباتی تقویم جلالی و میلادی
// ==========================================
function g2j(gy, gm, gd) {
    var g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    var jy, jm, jd;
    if (gy > 1600) { jy = 979; gy -= 1600; } else { jy = 0; gy -= 621; }
    var gy2 = (gm > 2) ? (gy + 1) : gy;
    var days = (365 * gy) + parseInt((gy2 + 3) / 4) - parseInt((gy2 + 99) / 100) + parseInt((gy2 + 399) / 400) - 80 + gd + g_d_m[gm - 1];
    jy += 33 * parseInt(days / 12053);
    days %= 12053;
    jy += 4 * parseInt(days / 1461);
    days %= 1461;
    if (days > 365) { jy += parseInt((days - 1) / 365); days = (days - 1) % 365; }
    if (days < 186) { jm = 1 + parseInt(days / 31); jd = 1 + (days % 31); } else { jm = 7 + parseInt((days - 186) / 30); jd = 1 + ((days - 186) % 30); }
    return [jy, jm, jd];
}

function j2g(jy, jm, jd) {
    var gy, gm, gd;
    if (jy > 979) { gy = 1600; jy -= 979; } else { gy = 621; }
    var days = (365 * jy) + parseInt(jy / 33) * 8 + parseInt(((jy % 33) + 3) / 4) + 78 + jd + ((jm < 7) ? (jm - 1) * 31 : ((jm - 7) * 30 + 186));
    gy += 400 * parseInt(days / 146097);
    days %= 146097;
    if (days > 36524) { gy += 100 * parseInt(--days / 36524); days %= 36524; if (days >= 365) days++; }
    gy += 4 * parseInt(days / 1461);
    days %= 1461;
    if (days > 365) { gy += parseInt((days - 1) / 365); days = (days - 1) % 365; }
    gd = days + 1;
    var sal_a = [0, 31, ((gy % 4 === 0 && gy % 100 !== 0) || (gy % 400 === 0)) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    for (gm = 0; gm < 13; gm++) {
        var v = sal_a[gm];
        if (gd <= v) break;
        gd -= v;
    }
    return [gy, gm, gd];
}

const shamsiMonths = ["فروردین", "اردیبهشت", "خرداد", "تیر", "مرداد", "شهریور", "مهر", "آبان", "آذر", "دی", "بهمن", "اسفند"];
const shamsiDays = ["یکشنبه", "دوشنبه", "سه‌شنبه", "چهارشنبه", "پنج‌شنبه", "جمعه", "شنبه"];
const miladiMonths = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];

const staticEvents = {
    "1-1": "عید نوروز باستانی", "1-13": "روز طبیعت (سیزده بدر)", "2-12": "روز بزرگداشت معلم", 
    "3-14": "رحلت امام خمینی (ره)", "4-10": "جشن تیرگان", "5-15": "جشن بازخوانی مشروطه",
    "6-1": "روز بزرگداشت ابن سینا (پزشک)", "7-20": "روز بزرگداشت حافظ", "8-7": "روز بزرگداشت کوروش بزرگ",
    "9-30": "جشن شب یلدا (چله)", "10-1": "جشن دیگان", "11-22": "پیروزی انقلاب اسلامی",
    "12-29": "روز ملی شدن صنعت نفت ایران"
};

// ==========================================
// موتور پردازش صوتی آفلاین
// ==========================================
let audioCtx = null;
let alarmBeepInterval = null;

function startBuzzer() {
    if (!audioCtx) audioCtx = new (window.AudioContext || window.webkitAudioContext)();
    if (alarmBeepInterval) return;
    
    alarmBeepInterval = setInterval(() => {
        let osc = audioCtx.createOscillator();
        let gain = audioCtx.createGain();
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.type = 'square';
        osc.frequency.setValueAtTime(988.37, audioCtx.currentTime);
        gain.gain.setValueAtTime(0.3, audioCtx.currentTime);
        osc.start();
        setTimeout(() => osc.stop(), 150);
    }, 500);
}

function stopBuzzer() {
    if (alarmBeepInterval) {
        clearInterval(alarmBeepInterval);
        alarmBeepInterval = null;
    }
}

// ==========================================
// ابزارها
// ==========================================
function calculateYearProgress(jy, jm, jd) {
    let passedDays = 0;
    for (let i = 1; i < jm; i++) { passedDays += (i <= 6) ? 31 : 30; }
    passedDays += jd;
    let isLeap = (~~((8 * jy + 21) / 33) !== ~~((8 * (jy - 1) + 21) / 33));
    let totalYearDays = isLeap ? 366 : 365;
    let remainingDays = totalYearDays - passedDays;
    let percentage = ((passedDays / totalYearDays) * 100).toFixed(1);

    document.getElementById('yearProgressFill').style.width = percentage + '%';
    document.getElementById('yearProgressPercent').innerText = percentage + '%';
    document.getElementById('yearProgressDetails').innerText = `${passedDays} روز سپری شده | ${remainingDays} روز باقی‌مانده تا سال ${jy + 1}`;
}

let activeAlarmTime = null;
function pad(n) { return n < 10 ? '0' + n : n; }

function updateClock() {
    const now = new Date();
    const h = now.getHours(), m = now.getMinutes(), s = now.getSeconds();
    document.getElementById('liveClock').innerText = `${pad(h)}:${pad(m)}:${pad(s)}`;

    if(activeAlarmTime === `${pad(h)}:${pad(m)}` && s === 0) {
        startBuzzer();
        document.getElementById('alarmStatus').innerText = "⏰ زنگ هشدار به صدا درآمده است!";
        showToast('⏰ زنگ هشدار به صدا درآمد!');
    }

    const options = { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false };
    document.getElementById('tz_tehran').innerText = new Intl.DateTimeFormat('en-US', { ...options, timeZone: 'Asia/Tehran' }).format(now);
    document.getElementById('tz_london').innerText = new Intl.DateTimeFormat('en-US', { ...options, timeZone: 'Europe/London' }).format(now);
    document.getElementById('tz_newyork').innerText = new Intl.DateTimeFormat('en-US', { ...options, timeZone: 'America/New_York' }).format(now);
    document.getElementById('tz_tokyo').innerText = new Intl.DateTimeFormat('en-US', { ...options, timeZone: 'Asia/Tokyo' }).format(now);
}

function renderMonthEvents(currentMonth) {
    const container = document.getElementById('monthEventsContainer');
    container.innerHTML = '';
    let hasEvent = false;
    for (let key in staticEvents) {
        let [m, d] = key.split('-');
        if (parseInt(m) === currentMonth) {
            hasEvent = true;
            container.innerHTML += `<div class="month-event-item"><strong>${d} ${shamsiMonths[currentMonth-1]}:</strong> <span>${staticEvents[key]}</span></div>`;
        }
    }
    if(!hasEvent) container.innerHTML = '<div style="color:var(--muted); text-align:center;">مناسبت خاصی ثبت نشده است.</div>';
}

function convertToMiladi(e) {
    e.preventDefault();
    const d = parseInt(document.getElementById('sh_d').value), m = parseInt(document.getElementById('sh_m').value), y = parseInt(document.getElementById('sh_y').value);
    const [gY, gM, gD] = j2g(y, m, d);
    const res = document.getElementById('convResult');
    res.innerHTML = `میلادی معادل: ${gD} ${miladiMonths[gM - 1]} ${gY}`;
    res.style.display = 'block';
}

function convertToShamsi(e) {
    e.preventDefault();
    const d = parseInt(document.getElementById('mi_d').value), m = parseInt(document.getElementById('mi_m').value), y = parseInt(document.getElementById('mi_y').value);
    const [jY, jM, jD] = g2j(y, m, d);
    const res = document.getElementById('convResult');
    res.innerHTML = `شمسی معادل: ${jD} ${shamsiMonths[jM - 1]} ${jY}`;
    res.style.display = 'block';
}

function calculateAge(e, mode) {
    e.preventDefault();
    let d, m, y;
    if (mode === 'shamsi') {
        d = parseInt(document.getElementById('age_sh_d').value); m = parseInt(document.getElementById('age_sh_m').value); y = parseInt(document.getElementById('age_sh_y').value);
    } else {
        d = parseInt(document.getElementById('age_mi_d').value); m = parseInt(document.getElementById('age_mi_m').value); y = parseInt(document.getElementById('age_mi_y').value);
    }
    
    let gY, gM, gD;
    if (mode === 'shamsi') { [gY, gM, gD] = j2g(y, m, d); } else { gY = y; gM = m; gD = d; }
    
    const birthDate = new Date(gY, gM - 1, gD);
    const today = new Date();
    let diff = today - birthDate;
    
    if (diff < 0) return showToast("تاریخ تولد نمی‌تواند در آینده باشد!");

    let ageYears = today.getFullYear() - birthDate.getFullYear();
    let ageMonths = today.getMonth() - birthDate.getMonth();
    let ageDays = today.getDate() - birthDate.getDate();

    if (ageDays < 0) { ageMonths--; ageDays += new Date(today.getFullYear(), today.getMonth(), 0).getDate(); }
    if (ageMonths < 0) { ageYears--; ageMonths += 12; }

    const totalDays = Math.floor(diff / (1000 * 60 * 60 * 24));
    const dayOfWeek = shamsiDays[birthDate.getDay()];
    
    const res = document.getElementById('ageResult');
    res.innerHTML = `<div>شما دقیقاً <strong>${ageYears} سال</strong> و <strong>${ageMonths} ماه</strong> و <strong>${ageDays} روز</strong> سن دارید.</div>
                     <div style="font-size:12px; color:var(--muted); margin-top:5px;">روز تولد شما: ${dayOfWeek} | مجموع روزهای سپری شده: ${totalDays.toLocaleString('fa-IR')} روز</div>`;
    res.style.display = 'block';
}

function setAlarm() {
    const val = document.getElementById('alarmTime').value;
    if(!val) return showToast('لطفاً زمان معتبری تعیین کنید');
    activeAlarmTime = val;
    document.getElementById('alarmStatus').innerText = `🔔 زنگ هشدار برای ساعت ${val} تنظیم شد.`;
    showToast(`هشدار برای ${val} فعال شد`);
}
function clearAlarm() {
    activeAlarmTime = null; stopBuzzer();
    document.getElementById('alarmStatus').innerText = "هیچ زنگ هشداری فعال نیست.";
    showToast('هشدار لغو شد');
}

let timerInterval = null; let timerTotalSeconds = 0;
function toggleTimer() {
    const btn = document.getElementById('btnTimerStart');
    if (timerInterval) {
        clearInterval(timerInterval); timerInterval = null; btn.innerText = "ادامه"; stopBuzzer();
    } else {
        if (timerTotalSeconds === 0) {
            const m = parseInt(document.getElementById('t_m').value) || 0;
            const s = parseInt(document.getElementById('t_s').value) || 0;
            timerTotalSeconds = (m * 60) + s;
        }
        if(timerTotalSeconds <= 0) return;
        
        document.getElementById('timerInputs').style.display = 'none';
        document.getElementById('timerDisplay').style.display = 'block';
        btn.innerText = "توقف";
        
        timerInterval = setInterval(() => {
            timerTotalSeconds--;
            let displayM = Math.floor(timerTotalSeconds / 60); let displayS = timerTotalSeconds % 60;
            document.getElementById('timerDisplay').innerText = `${pad(displayM)}:${pad(displayS)}`;
            
            if (timerTotalSeconds <= 0) { 
                clearInterval(timerInterval); timerInterval = null; 
                startBuzzer(); btn.innerText = "شروع مجدد"; 
                showToast("تایمر به پایان رسید!");
            }
        }, 1000);
    }
}
function resetTimer() {
    clearInterval(timerInterval); timerInterval = null; timerTotalSeconds = 0; stopBuzzer();
    document.getElementById('timerInputs').style.display = 'flex';
    document.getElementById('timerDisplay').style.display = 'none';
    document.getElementById('btnTimerStart').innerText = "شروع";
}

let swInterval = null; let swStartTime = 0; let swElapsedTime = 0; let lapCounter = 0;
function toggleStopwatch() {
    const btnStart = document.getElementById('btnSwStart');
    const btnLap = document.getElementById('btnSwLap');
    
    if (swInterval) {
        clearInterval(swInterval); swInterval = null; swElapsedTime += Date.now() - swStartTime;
        btnStart.innerText = "ادامه"; btnLap.disabled = true;
    } else {
        swStartTime = Date.now(); btnLap.disabled = false; btnStart.innerText = "توقف";
        swInterval = setInterval(() => {
            let total = swElapsedTime + (Date.now() - swStartTime);
            let ms = Math.floor((total % 1000) / 10); let s = Math.floor((total / 1000) % 60);
            let m = Math.floor((total / (1000 * 60)) % 60); let h = Math.floor(total / (1000 * 60 * 60));
            document.getElementById('swDisplay').innerText = `${pad(h)}:${pad(m)}:${pad(s)}.${pad(ms)}`;
        }, 10);
    }
}
function recordSwLap() {
    lapCounter++;
    const list = document.getElementById('swLapList'); list.style.display = 'flex';
    const current = document.getElementById('swDisplay').innerText;
    list.innerHTML += `<div class="lap-item"><span>دور ${lapCounter}</span><span>${current}</span></div>`;
    list.scrollTop = list.scrollHeight;
}
function resetStopwatch() {
    clearInterval(swInterval); swInterval = null; swElapsedTime = 0; lapCounter = 0;
    document.getElementById('swDisplay').innerText = "00:00:00.00";
    document.getElementById('btnSwStart').innerText = "شروع"; document.getElementById('btnSwLap').disabled = true;
    const list = document.getElementById('swLapList'); list.innerHTML = ''; list.style.display = 'none';
}

// مقداردهی اولیه سیستم
window.onload = function() {
    const isDark = localStorage.getItem('theme') === 'dark';
    if(isDark) document.body.classList.add('dark');
    updateThemeButton(isDark);
    
    const now = new Date();
    const [jY, jM, jD] = g2j(now.getFullYear(), now.getMonth() + 1, now.getDate());
    
    document.getElementById('sh_d').value = jD; document.getElementById('sh_m').value = jM; document.getElementById('sh_y').value = jY;
    document.getElementById('mi_d').value = now.getDate(); document.getElementById('mi_m').value = now.getMonth() + 1; document.getElementById('mi_y').value = now.getFullYear();
    
    document.getElementById('age_sh_d').value = jD; document.getElementById('age_sh_m').value = jM; document.getElementById('age_sh_y').value = jY - 20;
    document.getElementById('age_mi_d').value = now.getDate(); document.getElementById('age_mi_m').value = now.getMonth() + 1; document.getElementById('age_mi_y').value = now.getFullYear() - 20;

    const dayName = shamsiDays[now.getDay()];
    document.getElementById('shamsiDate').innerText = `${dayName}، ${jD} ${shamsiMonths[jM - 1]} ${jY}`;
    document.getElementById('miladiDate').innerText = `${now.getDate()} ${miladiMonths[now.getMonth()]} ${now.getFullYear()}`;

    const eventKey = `${jM}-${jD}`;
    if(staticEvents[eventKey]) {
        document.getElementById('eventText').innerText = staticEvents[eventKey];
        document.getElementById('eventBadge').style.display = 'flex';
    }
    
    calculateYearProgress(jY, jM, jD);
    renderMonthEvents(jM);
    updateClock();
    setInterval(updateClock, 1000);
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
<script>(()=>{const d=document,b=d.body,C={"svc": true, "slug": "daily-time", "title": "DAILY Time", "desc": "ساعت زنده، تاریخ شمسی و میلادی و ساعت جهانی.", "icon": "clock"},ICON={"words": "<path d=\"M4 6h16M4 11h16M4 16h10\"/>", "id": "<rect x=\"3\" y=\"5\" width=\"18\" height=\"14\" rx=\"2\"/><circle cx=\"9\" cy=\"11\" r=\"2\"/><path d=\"M5.8 16c.7-1.8 4.7-1.8 6.4 0M14 10h4M14 14h3\"/>", "percent": "<path d=\"M19 5 5 19\"/><circle cx=\"7\" cy=\"7\" r=\"2.5\"/><circle cx=\"17\" cy=\"17\" r=\"2.5\"/>", "hash": "<path d=\"M5 9h14M5 15h14M10 4 8 20M16 4l-2 16\"/>", "dice": "<rect x=\"4\" y=\"4\" width=\"16\" height=\"16\" rx=\"3\"/><circle cx=\"9\" cy=\"9\" r=\".9\"/><circle cx=\"15\" cy=\"15\" r=\".9\"/><circle cx=\"12\" cy=\"12\" r=\".9\"/>", "lock": "<rect x=\"5\" y=\"10\" width=\"14\" height=\"11\" rx=\"2\"/><path d=\"M8 10V7a4 4 0 0 1 8 0v3M12 14v3\"/>", "chat": "<path d=\"M20 11.5a7.5 7.5 0 0 1-7.5 7.5H5l1.8-3A7.5 7.5 0 1 1 20 11.5Z\"/><path d=\"M8 11h8M8 14h5\"/>", "code": "<path d=\"m8 7-5 5 5 5M16 7l5 5-5 5M14 4l-4 16\"/>", "image": "<rect x=\"3\" y=\"4\" width=\"18\" height=\"16\" rx=\"2\"/><circle cx=\"8.5\" cy=\"9\" r=\"1.5\"/><path d=\"m21 15-5-5L5 20\"/>", "link": "<path d=\"M10 13.5a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1.7 1.7\"/><path d=\"M14 10.5a4 4 0 0 0-5.7 0l-3 3A4 4 0 0 0 11 19.2l1.7-1.7\"/>", "palette": "<path d=\"M12 3a9 9 0 1 0 0 18h1.2a2 2 0 0 0 1.5-3.3 1.8 1.8 0 0 1 1.4-3h.9A4 4 0 0 0 21 10.5C21 6.4 17 3 12 3Z\"/><circle cx=\"7.5\" cy=\"10\" r=\"1\"/><circle cx=\"11\" cy=\"7\" r=\"1\"/><circle cx=\"15.5\" cy=\"8\" r=\"1\"/>", "file": "<path d=\"M13 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10Z\"/><path d=\"M13 3v7h7M8 14h8M8 17h6\"/>", "text": "<path d=\"M4 6V4h16v2M12 4v16M8 20h8\"/><path d=\"M7 10h10\"/>", "qr": "<rect x=\"3\" y=\"3\" width=\"7\" height=\"7\" rx=\"1\"/><rect x=\"14\" y=\"3\" width=\"7\" height=\"7\" rx=\"1\"/><rect x=\"3\" y=\"14\" width=\"7\" height=\"7\" rx=\"1\"/><path d=\"M14 14h3v3h-3zM20 14v2M17 20h4M20 18v3\"/>", "clock": "<circle cx=\"12\" cy=\"12\" r=\"9\"/><path d=\"M12 7v5l3.5 2\"/>", "paste": "<path d=\"M9 4h6l1 2h3v15H5V6h3Z\"/><path d=\"M9 4a3 3 0 0 1 6 0M8 11h8M8 15h8M8 18h5\"/>", "globe": "<circle cx=\"12\" cy=\"12\" r=\"9\"/><path d=\"M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18\"/>", "activity": "<path d=\"M3 12h4l3-7 4 14 3-7h4\"/><circle cx=\"12\" cy=\"12\" r=\"9\" opacity=\".15\"/>", "spark": "<path d=\"m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8Z\"/><path d=\"m19 16 .8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8Z\"/>", "clean": "<path d=\"M4 6h16M7 12h10M10 18h4\"/><path d=\"m17 15 3 3-3 3\"/>", "case": "<path d=\"M4 19 10 5l6 14M6.5 13h7M17 9h3v10h-3a3 3 0 0 1 0-6h3\"/>", "diff": "<path d=\"M4 5h7v5H4zM13 14h7v5h-7zM11 7h3a2 2 0 0 1 2 2v5\"/><path d=\"m13 12 3 3 3-3\"/>", "shield": "<path d=\"M12 3 20 6v5c0 5-3.5 8-8 10-4.5-2-8-5-8-10V6Z\"/><path d=\"m9 12 2 2 4-4\"/>", "calc": "<rect x=\"5\" y=\"3\" width=\"14\" height=\"18\" rx=\"2\"/><path d=\"M8 7h8M8 12h2m4 0h2M8 16h2m4 0h2\"/>", "convert": "<path d=\"M4 7h15l-3-3M20 17H5l3 3\"/><path d=\"M8 11v4m4-4v4m4-4v4\"/>", "calendar": "<rect x=\"3\" y=\"5\" width=\"18\" height=\"16\" rx=\"2\"/><path d=\"M7 3v4m10-4v4M3 10h18m-13 4h3m-3 3h6\"/>", "barcode": "<path d=\"M4 5v14M7 5v14M10 5v14M14 5v14M16 5v14M20 5v14\"/><path d=\"M2 3h2m16 0h2M2 21h2m16 0h2\"/>"},TOOLS=[{"s": "password-generator", "t": "ساخت رمز عبور", "d": "تولید رمز عبور قوی و تصادفی، عبارت عبور و پین امن با نمایش قدرت رمز؛ کاملاً داخل مرورگر و بدون ذخیره.", "c": "security", "i": "lock"}, {"s": "dailychat", "t": "DAILYchat", "d": "گفتگوی خصوصی و موقت", "c": "daily", "i": "chat"}, {"s": "json-formatter", "t": "مرتب‌ساز JSON", "d": "مرتب‌سازی، فشرده‌سازی و اعتبارسنجی JSON آنلاین با نمایش دقیق خط و ستون خطا، مرتب‌سازی کلیدها و رفع خطاهای رایج.", "c": "web", "i": "code"}, {"s": "image-compressor", "t": "فشرده‌سازی تصویر", "d": "کاهش حجم عکس JPG، PNG و WebP بدون آپلود؛ فشرده‌سازی دسته‌ای با تنظیم کیفیت و ابعاد و نمایش درصد صرفه‌جویی.", "c": "image", "i": "image"}, {"s": "url-shortener", "t": "کوتاه‌کننده لینک", "d": "کوتاه‌کردن لینک‌های بلند با آدرس کوتاه روی همین سایت؛ سریع، رایگان و بدون ثبت‌نام.", "c": "network", "i": "link"}, {"s": "color-picker", "t": "انتخاب رنگ", "d": "انتخاب رنگ و تبدیل HEX، RGB، HSL و HSV، بررسی کنتراست WCAG، ساخت پالت رنگ هماهنگ و قطره‌چکان رنگ.", "c": "utility", "i": "palette"}, {"s": "dailyfile", "t": "DAILYfile", "d": "اشتراک‌گذاری آسان فایل‌ها", "c": "daily", "i": "file"}, {"s": "text-converter", "t": "مبدل متن و کیبورد", "d": "تبدیل ارقام فارسی و انگلیسی، اصلاح ی و ک عربی، و تبدیل متنِ تایپ‌شده با کیبورد اشتباه (فارسی به انگلیسی و برعکس).", "c": "text", "i": "text"}, {"s": "qr-generator", "t": "ساخت QR Code", "d": "ساخت QR کد رایگان برای لینک، متن، Wi-Fi، تماس و ایمیل؛ کاملاً آفلاین در مرورگر، با دانلود PNG و SVG.", "c": "utility", "i": "qr"}, {"s": "daily-time", "t": "DAILY Time", "d": "ابزارهای زمان و ساعت جهانی", "c": "daily", "i": "clock"}, {"s": "dailypaste", "t": "DAILYpaste", "d": "ذخیره و اشتراک متن و کد", "c": "daily", "i": "paste"}, {"s": "ip-checker", "t": "آی‌پی من چیست؟", "d": "نمایش آدرس IP شما و اطلاعات مرورگر، سیستم‌عامل، زبان، منطقه زمانی و صفحه نمایش؛ بدون ارسال اطلاعات به سرویس‌های خارجی.", "c": "network", "i": "globe"}, {"s": "daily-state", "t": "DAILY State", "d": "بررسی وضعیت سرویس‌ها", "c": "daily", "i": "activity"}, {"s": "word-counter", "t": "شمارش کلمات و کاراکتر", "d": "شمارش آنلاین کلمه، حرف، جمله و پاراگراف، محاسبه زمان مطالعه، تراکم کلمات کلیدی و تعداد بخش‌های پیامک برای متن فارسی و انگلیسی.", "c": "text", "i": "text"}, {"s": "text-cleaner", "t": "پاک‌سازی و نیم‌فاصله متن", "d": "پاک‌سازی متن فارسی: اصلاح ی و ک عربی، نیم‌فاصله «می‌» و «ها»، حذف فاصله و خط‌های اضافه، حذف تگ HTML، لینک و ایموجی.", "c": "text", "i": "text"}, {"s": "text-case", "t": "تبدیل حالت متن", "d": "تبدیل متن به حروف بزرگ و کوچک، Title Case، camelCase، snake_case، kebab-case و slug؛ همراه با مرتب‌سازی خطوط و حذف خطوط تکراری.", "c": "text", "i": "text"}, {"s": "text-diff", "t": "مقایسه دو متن", "d": "مقایسه دو متن یا کد و نمایش تفاوت‌ها خط‌به‌خط و کلمه‌به‌کلمه، با گزینه نادیده‌گرفتن فاصله و حروف بزرگ و کوچک.", "c": "text", "i": "diff"}, {"s": "base64-tool", "t": "کدگذاری Base64", "d": "تبدیل متن و فایل به Base64 و بازگردانی آن، با پشتیبانی کامل از UTF-8 و فارسی، حالت URL-safe و ساخت Data URI.", "c": "security", "i": "code"}, {"s": "html-formatter", "t": "مرتب‌ساز HTML", "d": "مرتب‌سازی و فشرده‌سازی کد HTML آنلاین با تورفتگی درست، حفظ pre و script و style و حذف کامنت‌ها در حالت فشرده.", "c": "web", "i": "code"}, {"s": "css-formatter", "t": "مرتب‌ساز CSS", "d": "مرتب‌سازی و فشرده‌سازی کد CSS آنلاین با حفظ کامنت‌ها و رشته‌ها؛ مناسب خوانایی کد و کاهش حجم فایل استایل.", "c": "web", "i": "code"}, {"s": "js-formatter", "t": "مرتب‌ساز JavaScript", "d": "مرتب‌سازی (Beautify) و فشرده‌سازی محافظه‌کارانه کد جاوااسکریپت آنلاین؛ پشتیبانی از رشته‌ها، Template Literal و Regex بدون خراب‌کردن کد.", "c": "web", "i": "code"}, {"s": "image-resizer", "t": "تغییر اندازه تصویر", "d": "تغییر ابعاد عکس با حفظ نسبت، تنظیم درصدی یا اندازه دقیق پیکسل، با پیش‌تنظیم‌های پرکاربرد و دانلود PNG، JPEG و WebP.", "c": "image", "i": "image"}, {"s": "image-converter", "t": "تبدیل فرمت تصویر", "d": "تبدیل عکس به PNG، JPG و WebP به‌صورت آنلاین و دسته‌ای؛ بدون آپلود و با کنترل کیفیت و رنگ پس‌زمینه.", "c": "image", "i": "image"}, {"s": "image-colors", "t": "استخراج رنگ از تصویر", "d": "استخراج پالت رنگ‌های اصلی هر عکس با کد HEX و RGB و درصد غلبه؛ مناسب طراحان و برنامه‌نویسان.", "c": "image", "i": "palette"}, {"s": "calculator", "t": "ماشین‌حساب", "d": "ماشین‌حساب ساده و علمی آنلاین با پرانتز، درصد، توان، ریشه، مثلثات، حافظه و تاریخچه محاسبات.", "c": "utility", "i": "calc"}, {"s": "unit-converter", "t": "مبدل واحد", "d": "تبدیل واحدهای طول، وزن، دما، مساحت، حجم، سرعت، زمان، داده، فشار و انرژی با نمایش همه تبدیل‌ها و واحدهای ایرانی مثل مثقال.", "c": "utility", "i": "convert"}, {"s": "age-calculator", "t": "محاسبه سن", "d": "محاسبه دقیق سن با تاریخ تولد شمسی یا میلادی به سال، ماه و روز، تعداد روزهای زندگی، تولد بعدی و روز هفته تولد.", "c": "utility", "i": "calendar"}, {"s": "barcode-generator", "t": "ساخت بارکد", "d": "ساخت بارکد Code128، EAN-13، EAN-8، UPC-A و Code39 با محاسبه خودکار رقم کنترل و دانلود PNG و SVG.", "c": "utility", "i": "barcode"}, {"s": "number-to-words", "t": "عدد به حروف", "d": "تبدیل عدد به حروف فارسی برای چک، فاکتور و قرارداد.", "c": "text", "i": "words"}, {"s": "iran-validator", "t": "بررسی کد ملی، کارت و شبا", "d": "اعتبارسنجی کد ملی، شماره کارت بانکی و شماره شبا؛ همه‌چیز فقط در مرورگر شما.", "c": "utility", "i": "id"}, {"s": "date-converter", "t": "تبدیل تاریخ", "d": "تبدیل تاریخ شمسی، میلادی و قمری به یکدیگر، همراه با روز هفته.", "c": "utility", "i": "calendar"}, {"s": "tax-calculator", "t": "ماشین‌حساب مالیات و تخفیف", "d": "محاسبه ارزش افزوده، تخفیف و حاشیه سود برای فاکتور و فروشگاه.", "c": "utility", "i": "percent"}, {"s": "hash-generator", "t": "تولید هش و UUID", "d": "ساخت SHA-1، SHA-256، SHA-384 و SHA-512 از متن یا فایل و تولید UUID v4.", "c": "security", "i": "hash"}, {"s": "lorem-ipsum", "t": "متن نمونه فارسی", "d": "تولید متن آزمایشی فارسی برای طراحی صفحه، قالب و چاپ.", "c": "text", "i": "text"}, {"s": "random-picker", "t": "قرعه‌کشی و عدد تصادفی", "d": "انتخاب تصادفی از یک لیست یا تولید عدد در یک بازه، با تصادفی‌ساز امن مرورگر.", "c": "utility", "i": "dice"}, {"s": "timestamp-converter", "t": "تبدیل تایم‌استمپ", "d": "تبدیل Unix timestamp به تاریخ (UTC، تهران، شمسی) و برعکس.", "c": "web", "i": "clock"}, {"s": "regex-tester", "t": "آزمایش Regex", "d": "تست عبارت باقاعده روی متن، با نمایش تطابق‌ها و گروه‌ها.", "c": "web", "i": "code"}],CATS={"daily": "سرویس‌های اختصاصی دیلی", "web": "وب و برنامه‌نویسی", "security": "امنیت و حریم خصوصی", "image": "ابزارهای تصویری", "text": "متن و محتوا", "network": "شبکه و اینترنت", "utility": "ابزارهای کاربردی"},SERV=["dailychat", "dailypaste", "dailyfile", "daily-time", "daily-state"],BRAND="<span class=\"brand-mark\"><svg viewBox=\"0 0 48 48\" aria-hidden=\"true\"><path d=\"M29.5 5.5a13 13 0 0 0-15.8 16.8L5.8 30.2a5.7 5.7 0 0 0 8 8l7.9-7.9A13 13 0 0 0 38.5 14l-8 8-7-1.5-1.5-7 7.5-8z\"/><path d=\"m10 34 4 4\"/></svg></span>",ICONS="<svg class=\"moon\" viewBox=\"0 0 24 24\"><path d=\"M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z\"/></svg><svg class=\"sun\" viewBox=\"0 0 24 24\"><circle cx=\"12\" cy=\"12\" r=\"4\"/><path d=\"M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4\"/></svg>",UP="<svg viewBox=\"0 0 24 24\"><path d=\"M12 19V5M5 12l7-7 7 7\"/></svg>";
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