<?php
require __DIR__ . '/common.php';
if (!file_exists($af)) { header('Location: setup.php'); exit; }
if (!logged()) { header('Location: login.php'); exit; }
$c = loadj($cf);
if (!isset($c['tools']) || !is_array($c['tools'])) { $c['tools'] = []; }
$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify();
    $in = isset($_POST['t']) && is_array($_POST['t']) ? $_POST['t'] : [];
    foreach ($c['tools'] as $i => $t) {
        if (!is_array($t) || empty($t['slug'])) { continue; }
        $s = (string)$t['slug'];
        $row = isset($in[$s]) && is_array($in[$s]) ? $in[$s] : [];
        $c['tools'][$i]['enabled'] = !empty($row['enabled']);
        $c['tools'][$i]['title'] = ctext(isset($row['title']) ? $row['title'] : (isset($t['title']) ? $t['title'] : $s), 80);
        $c['tools'][$i]['description'] = ctext(isset($row['description']) ? $row['description'] : '', 220);
        $c['tools'][$i]['seo_title'] = ctext(isset($row['seo_title']) ? $row['seo_title'] : '', 80);
        $c['tools'][$i]['seo_description'] = ctext(isset($row['seo_description']) ? $row['seo_description'] : '', 200);
    }
    save_cfg($cf, $c, $msg, $err, 'تغییرات ابزارها ذخیره شد.');
}
$slugs = [];
foreach ($c['tools'] as $t) { if (is_array($t) && !empty($t['slug'])) { $slugs[] = (string)$t['slug']; } }
$rank = dtc_ranking($slugs, 30);
head('مدیریت ابزارها');
?>
<h1>مدیریت ابزارها</h1>
<p class="muted">عنوان و توضیح کارت‌ها، نمایش یا پنهان‌کردن هر ابزار و متن‌های مخصوص گوگل (عنوان و توضیح سئو)</p>
<?php msgs($msg, $err); ?>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<section class="panel">
<input type="text" id="q" placeholder="جستجوی ابزار..." style="margin-bottom:8px" aria-label="جستجو">
<?php foreach ($c['tools'] as $t): if (!is_array($t) || empty($t['slug'])) { continue; } $s = (string)$t['slug']; ?>
<details class="tool" data-q="<?= h($s . ' ' . (isset($t['title']) ? $t['title'] : '')) ?>">
  <summary><label class="chk"><input type="checkbox" name="t[<?= h($s) ?>][enabled]" value="1" <?= !empty($t['enabled']) ? 'checked' : '' ?>> فعال</label> <?= h(isset($t['title']) ? $t['title'] : $s) ?> <small><code><?= h($s) ?></code> · <?= h(dtc_fa((string)$rank[$s]['score'])) ?> بازدید در ۳۰ روز</small></summary>
  <div class="row2">
    <div><?= fld('عنوان', 't[' . $s . '][title]', isset($t['title']) ? $t['title'] : '', 'maxlength="80"') ?></div>
    <div><?= fld('توضیح کوتاه کارت', 't[' . $s . '][description]', isset($t['description']) ? $t['description'] : '', 'maxlength="220"') ?></div>
    <div><?= fld('عنوان سئو (حداکثر ۶۰ کاراکتر توصیه می‌شود)', 't[' . $s . '][seo_title]', isset($t['seo_title']) ? $t['seo_title'] : '', 'maxlength="80"') ?></div>
    <div><?= fld('توضیح سئو (۱۲۰ تا ۱۶۰ کاراکتر)', 't[' . $s . '][seo_description]', isset($t['seo_description']) ? $t['seo_description'] : '', 'maxlength="200"') ?></div>
  </div>
</details>
<?php endforeach; ?>
</section>
<button class="btn" type="submit">ذخیره همه تغییرات</button>
</form>
<script>document.getElementById('q').addEventListener('input',function(e){var v=e.target.value.trim().toLowerCase();document.querySelectorAll('.tool').forEach(function(d){d.style.display=d.dataset.q.toLowerCase().indexOf(v)>-1?'':'none'})})</script>
<?php foot();
