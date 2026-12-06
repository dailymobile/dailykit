<?php
require __DIR__ . '/common.php';
if (!file_exists($af)) { header('Location: setup.php'); exit; }
if (!logged()) { header('Location: login.php'); exit; }
$c = loadj($cf);
$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify();
    $c['site_name'] = ctext(isset($_POST['site_name']) ? $_POST['site_name'] : 'DAILYkit', 60);
    if ($c['site_name'] === '') { $c['site_name'] = 'DAILYkit'; }
    $c['headline'] = ctext(isset($_POST['headline']) ? $_POST['headline'] : '', 120);
    $c['subheadline'] = ctext(isset($_POST['subheadline']) ? $_POST['subheadline'] : '', 300);
    $c['notice'] = ctext(isset($_POST['notice']) ? $_POST['notice'] : '', 200);
    save_cfg($cf, $c, $msg, $err, 'محتوای صفحه اصلی ذخیره شد.');
}
head('صفحه اصلی');
?>
<h1>محتوای صفحه اصلی</h1>
<p class="muted">نام سایت و متن بالای صفحه اصلی</p>
<?php msgs($msg, $err); ?>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<section class="panel">
  <?= fld('نام سایت', 'site_name', isset($c['site_name']) ? $c['site_name'] : '', 'maxlength="60"') ?>
  <?= fld('عنوان اصلی', 'headline', isset($c['headline']) ? $c['headline'] : '', 'maxlength="120"') ?>
  <?= area('توضیح زیر عنوان (برای متای description صفحه اصلی هم استفاده می‌شود)', 'subheadline', isset($c['subheadline']) ? $c['subheadline'] : '', 'maxlength="300"') ?>
  <?= fld('پیام اطلاع‌رسانی (اختیاری)', 'notice', isset($c['notice']) ? $c['notice'] : '', 'maxlength="200"') ?>
</section>
<button class="btn" type="submit">ذخیره</button>
</form>
<?php foot();
