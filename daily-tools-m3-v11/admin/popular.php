<?php
require __DIR__ . '/common.php';
if (!file_exists($af)) { header('Location: setup.php'); exit; }
if (!logged()) { header('Location: login.php'); exit; }
$c = loadj($cf);
$msg = '';
$err = '';
$tools = [];
foreach ((array)(isset($c['tools']) ? $c['tools'] : []) as $t) {
    if (is_array($t) && !empty($t['slug'])) { $tools[(string)$t['slug']] = $t; }
}
$slugs = array_keys($tools);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify();
    if (isset($_POST['reset'])) {
        if (!empty($_POST['confirm'])) {
            $ok = dtc_locked('stats', function () { return dtc_write_json(dtc_stats_file(), ['tools' => [], 'updated' => time()]); });
            if ($ok) { $msg = 'آمار بازدید پاک شد.'; } else { $err = 'پاک‌کردن آمار انجام نشد.'; }
        } else {
            $err = 'برای پاک‌کردن آمار، تیک تأیید را بزنید.';
        }
    } else {
        $mode = isset($_POST['mode']) ? (string)$_POST['mode'] : 'mixed';
        if (!in_array($mode, ['auto', 'manual', 'mixed'], true)) { $mode = 'mixed'; }
        $limit = max(1, min(24, (int)(isset($_POST['limit']) ? $_POST['limit'] : 8)));
        $order = isset($_POST['pin']) && is_array($_POST['pin']) ? $_POST['pin'] : [];
        $pairs = [];
        foreach ($order as $s => $n) {
            $n = (int)$n;
            if ($n > 0 && isset($tools[(string)$s])) { $pairs[(string)$s] = $n; }
        }
        asort($pairs);
        $c['popular'] = ['mode' => $mode, 'limit' => $limit, 'pinned' => array_keys($pairs)];
        save_cfg($cf, $c, $msg, $err, 'تنظیمات محبوب‌ترین ابزارها ذخیره شد.');
    }
}
$pop = isset($c['popular']) && is_array($c['popular']) ? $c['popular'] : [];
$mode = isset($pop['mode']) ? (string)$pop['mode'] : 'mixed';
$limit = isset($pop['limit']) ? (int)$pop['limit'] : 8;
$pinned = isset($pop['pinned']) && is_array($pop['pinned']) ? array_values($pop['pinned']) : [];
$rank = dtc_ranking($slugs, 30);
$current = dtc_popular($slugs, $pop, []);
head('محبوب‌ترین ابزارها');
?>
<h1>محبوب‌ترین ابزارها</h1>
<p class="muted">این بخش در صفحه اصلی نمایش داده می‌شود. می‌توانید آن را از روی بازدید واقعی پر کنید یا ابزارهای دلخواه را سنجاق کنید.</p>
<?php msgs($msg, $err); ?>
<form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>">
<section class="panel"><h2>روش انتخاب</h2>
  <div class="row2">
    <div><label>حالت</label><select name="mode">
      <option value="mixed" <?= $mode === 'mixed' ? 'selected' : '' ?>>ترکیبی: اول سنجاق‌شده‌ها، بعد پربازدیدها</option>
      <option value="auto" <?= $mode === 'auto' ? 'selected' : '' ?>>خودکار: فقط بر اساس بازدید ۳۰ روز اخیر</option>
      <option value="manual" <?= $mode === 'manual' ? 'selected' : '' ?>>دستی: فقط سنجاق‌شده‌ها</option></select></div>
    <div><label>تعداد ابزارهای نمایش‌داده‌شده</label><input type="number" name="limit" min="1" max="24" value="<?= h((string)$limit) ?>"></div>
  </div>
  <p class="muted">تا وقتی بازدید کافی ثبت نشده، فهرست پیش‌فرض سایت برای پر شدن بخش استفاده می‌شود.</p>
</section>
<section class="panel"><h2>ابزارهای سنجاق‌شده</h2>
  <p class="muted">برای سنجاق‌کردن، یک شماره ترتیب (۱ برای اولی) بنویسید. خالی یا صفر یعنی سنجاق نشود.</p>
  <table><tr><th>ابزار</th><th>بازدید ۳۰ روز</th><th>ترتیب</th></tr>
  <?php foreach ($tools as $s => $t): $pos = array_search($s, $pinned, true); ?>
  <tr><td><?= h(isset($t['title']) ? $t['title'] : $s) ?> <code><?= h($s) ?></code></td><td><?= h(dtc_fa((string)$rank[$s]['score'])) ?></td><td style="width:110px"><input type="number" min="0" max="99" name="pin[<?= h($s) ?>]" value="<?= $pos === false ? '' : (int)$pos + 1 ?>"></td></tr>
  <?php endforeach; ?></table>
</section>
<button class="btn" type="submit">ذخیره تنظیمات</button>
</form>
<section class="panel" style="margin-top:20px"><h2>فهرست فعلی صفحه اصلی</h2>
  <p><?php foreach ($current as $k => $s): ?><code><?= h(dtc_fa((string)($k + 1))) ?>. <?= h(isset($tools[$s]['title']) ? $tools[$s]['title'] : $s) ?></code> <?php endforeach; ?></p>
</section>
<section class="panel"><h2>پاک‌کردن آمار</h2>
  <form method="post" onsubmit="return confirm('آمار همه ابزارها پاک شود؟')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="reset" value="1">
  <label class="chk"><input type="checkbox" name="confirm" value="1"> مطمئنم که می‌خواهم همه آمار بازدید پاک شود</label>
  <button class="btn red" type="submit">پاک‌کردن آمار</button></form>
</section>
<?php foot();
