<?php
require __DIR__ . '/common.php';
if (!file_exists($af)) { header('Location: setup.php'); exit; }
if (!logged()) { header('Location: login.php'); exit; }
$c = loadj($cf);
$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify();
    $url = rtrim(ctext(isset($_POST['site_url']) ? $_POST['site_url'] : '', 200), '/');
    $ver = ctext(isset($_POST['google_verification']) ? $_POST['google_verification'] : '', 120);
    $ga = strtoupper(ctext(isset($_POST['ga_id']) ? $_POST['ga_id'] : '', 20));
    $robots = ctext(isset($_POST['robots_extra']) ? $_POST['robots_extra'] : '', 600);
    if ($url !== '' && !preg_match('#^https?://[A-Za-z0-9.-]+(:[0-9]+)?(/[A-Za-z0-9._~/-]*)?$#', $url)) {
        $err = 'آدرس سایت معتبر نیست. نمونه درست: https://example.com';
    } elseif ($ver !== '' && !preg_match('/^[A-Za-z0-9_-]{10,120}$/', $ver)) {
        $err = 'کد تأیید گوگل فقط شامل حروف انگلیسی، عدد، خط تیره و زیرخط است (فقط مقدار content را وارد کنید).';
    } elseif ($ga !== '' && !preg_match('/^G-[A-Z0-9]{4,14}$/', $ga)) {
        $err = 'شناسه Google Analytics باید شبیه G-XXXXXXXXXX باشد.';
    } else {
        $c['site_url'] = $url;
        $c['seo'] = ['google_verification' => $ver, 'ga_id' => $ga, 'robots_extra' => $robots];
        save_cfg($cf, $c, $msg, $err, 'تنظیمات سئو ذخیره شد.');
    }
}
$seo = isset($c['seo']) && is_array($c['seo']) ? $c['seo'] : [];
$site = dtc_site_url($c);
head('تنظیمات سئو');
?>
<h1>سئو و حضور در گوگل</h1>
<p class="muted">این تنظیمات روی همه صفحه‌ها اثر می‌گذارد: آدرس canonical، نقشه سایت، robots و داده ساختاریافته</p>
<?php msgs($msg, $err); ?>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<section class="panel"><h2>آدرس سایت</h2>
  <?= fld('آدرس کامل سایت (بدون / در انتها)', 'site_url', isset($c['site_url']) ? $c['site_url'] : '', 'dir="ltr" placeholder="https://example.com"') ?>
  <p class="muted">اگر خالی باشد، آدرس از روی دامنه فعلی تشخیص داده می‌شود: <code><?= h($site) ?></code>. بهتر است آدرس نهایی را ثبت کنید.</p>
</section>
<section class="panel"><h2>Google Search Console و Analytics</h2>
  <div class="row2">
    <div><?= fld('کد تأیید مالکیت (مقدار content متای google-site-verification)', 'google_verification', isset($seo['google_verification']) ? $seo['google_verification'] : '', 'dir="ltr"') ?></div>
    <div><?= fld('شناسه Google Analytics 4 (اختیاری)', 'ga_id', isset($seo['ga_id']) ? $seo['ga_id'] : '', 'dir="ltr" placeholder="G-XXXXXXXXXX"') ?></div>
  </div>
  <p class="muted">فعال‌کردن Analytics یک اسکریپت خارجی از گوگل در همه صفحه‌ها بارگذاری می‌کند. اگر نمی‌خواهید خالی بگذارید؛ آمار بازدید داخلی سایت بدون آن هم کار می‌کند.</p>
</section>
<section class="panel"><h2>robots.txt</h2>
  <?= area('خطوط اضافه (اختیاری، هر خط یک دستور)', 'robots_extra', isset($seo['robots_extra']) ? $seo['robots_extra'] : '', 'dir="ltr" placeholder="Disallow: /private/"') ?>
  <p class="muted">پوشه‌های مدیریت و داده، اتاق‌های چت و لینک‌های کوتاه از ایندکس شدن مستثنا هستند.</p>
</section>
<button class="btn" type="submit">ذخیره تنظیمات سئو</button>
</form>
<section class="panel" style="margin-top:20px"><h2>آدرس‌های مهم</h2>
  <p>نقشه سایت: <a href="<?= h($site) ?>/sitemap.xml" target="_blank" rel="noopener"><code><?= h($site) ?>/sitemap.xml</code></a></p>
  <p>robots.txt: <a href="<?= h($site) ?>/robots.txt" target="_blank" rel="noopener"><code><?= h($site) ?>/robots.txt</code></a></p>
  <p class="muted">مراحل پیشنهادی: ۱) سایت را در Search Console اضافه و تأیید کنید. ۲) آدرس sitemap.xml را در بخش Sitemaps ثبت کنید. ۳) چند صفحه ابزار را با «URL Inspection» بررسی و درخواست ایندکس بدهید.</p>
</section>
<?php foot();
