<?php
require __DIR__ . '/common.php';
if (!file_exists($af)) { header('Location: setup.php'); exit; }
if (!logged()) { header('Location: login.php'); exit; }
$c = loadj($cf);
$msg = '';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify();
    if (isset($_POST['toggle'])) {
        $c['shortener'] = ['enabled' => !empty($_POST['enabled'])];
        save_cfg($cf, $c, $msg, $err, 'وضعیت کوتاه‌کننده لینک ذخیره شد.');
    } elseif (isset($_POST['delete'])) {
        $code = (string)$_POST['delete'];
        if (preg_match('/^[A-Za-z0-9]{4,12}$/', $code)) {
            $ok = dtc_locked('links', function () use ($code) {
                $d = dtc_read_json(dtc_links_file(), ['links' => []]);
                if (isset($d['links'][$code])) { unset($d['links'][$code]); }
                return dtc_write_json(dtc_links_file(), $d);
            });
            if ($ok) { $msg = 'لینک حذف شد.'; } else { $err = 'حذف انجام نشد.'; }
        }
    }
}
$enabled = !isset($c['shortener']['enabled']) || !empty($c['shortener']['enabled']);
$d = dtc_read_json(dtc_links_file(), ['links' => []]);
$links = isset($d['links']) && is_array($d['links']) ? $d['links'] : [];
uasort($links, function ($a, $b) { return (int)(isset($b['t']) ? $b['t'] : 0) - (int)(isset($a['t']) ? $a['t'] : 0); });
$site = dtc_site_url($c);
$shown = array_slice($links, 0, 200, true);
head('لینک‌های کوتاه');
?>
<h1>لینک‌های کوتاه</h1>
<p class="muted">لینک‌هایی که کاربران با ابزار «کوتاه‌کننده لینک» ساخته‌اند</p>
<?php msgs($msg, $err); ?>
<section class="panel">
  <form method="post"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="toggle" value="1">
  <label class="chk"><input type="checkbox" name="enabled" value="1" <?= $enabled ? 'checked' : '' ?>> کوتاه‌کننده لینک فعال باشد</label>
  <p class="muted">اگر سوءاستفاده دیدید می‌توانید ابزار را موقتاً غیرفعال کنید یا لینک‌های مشکل‌دار را حذف کنید. هر IP در هر ساعت حداکثر ۱۲ لینک می‌سازد.</p>
  <button class="btn" type="submit">ذخیره</button></form>
</section>
<section class="panel"><h2>آخرین لینک‌ها (<?= h(dtc_fa((string)count($links))) ?> مورد)</h2>
<?php if (!$shown): ?><p class="muted">هنوز لینکی ساخته نشده است.</p><?php else: ?>
<table><tr><th>کوتاه</th><th>مقصد</th><th>کلیک</th><th>تاریخ</th><th></th></tr>
<?php foreach ($shown as $code => $row): if (!is_array($row)) { continue; } ?>
<tr><td><code><?= h($site) ?>/s/<?= h((string)$code) ?></code></td><td style="max-width:320px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;direction:ltr;text-align:left" title="<?= h(isset($row['u']) ? $row['u'] : '') ?>"><?= h(isset($row['u']) ? $row['u'] : '') ?></td><td><?= h(dtc_fa((string)(isset($row['c']) ? (int)$row['c'] : 0))) ?></td><td><?= h(gmdate('Y-m-d', (int)(isset($row['t']) ? $row['t'] : 0))) ?></td>
<td><form method="post" onsubmit="return confirm('این لینک حذف شود؟')"><input type="hidden" name="csrf" value="<?= h(csrf()) ?>"><input type="hidden" name="delete" value="<?= h((string)$code) ?>"><button class="btn red sm" type="submit">حذف</button></form></td></tr>
<?php endforeach; ?></table><?php endif; ?>
</section>
<?php foot();
