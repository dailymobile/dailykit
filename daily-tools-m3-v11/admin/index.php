<?php
require __DIR__ . '/common.php';
if (!file_exists($af)) { header('Location: setup.php'); exit; }
if (!logged()) { header('Location: login.php'); exit; }
$c = loadj($cf);
$tools = [];
foreach ((array)(isset($c['tools']) ? $c['tools'] : []) as $t) {
    if (is_array($t) && !empty($t['slug'])) { $tools[(string)$t['slug']] = $t; }
}
$slugs = array_keys($tools);
$rank = dtc_ranking($slugs, 30);
$stats = dtc_read_json(dtc_stats_file(), ['tools' => []]);
$today = gmdate('Y-m-d');
$series = [];
for ($i = 13; $i >= 0; $i--) { $series[gmdate('Y-m-d', time() - $i * 86400)] = 0; }
$total = 0;
$todayHits = 0;
foreach ((array)(isset($stats['tools']) ? $stats['tools'] : []) as $row) {
    if (!is_array($row)) { continue; }
    $total += (int)(isset($row['total']) ? $row['total'] : 0);
    foreach ((array)(isset($row['days']) ? $row['days'] : []) as $d => $n) {
        if (isset($series[$d])) { $series[$d] += (int)$n; }
        if ((string)$d === $today) { $todayHits += (int)$n; }
    }
}
$month = 0;
foreach ($rank as $r) { $month += $r['score']; }
$top = $slugs;
usort($top, function ($a, $b) use ($rank) {
    if ($rank[$a]['score'] !== $rank[$b]['score']) { return $rank[$b]['score'] - $rank[$a]['score']; }
    return $rank[$b]['total'] - $rank[$a]['total'];
});
$top = array_slice($top, 0, 10);
$maxBar = max(1, max($series));
$maxTop = 1;
foreach ($top as $s) { $maxTop = max($maxTop, $rank[$s]['score']); }
$links = dtc_read_json(dtc_links_file(), ['links' => []]);
$linkCount = count((array)(isset($links['links']) ? $links['links'] : []));
$seo = isset($c['seo']) && is_array($c['seo']) ? $c['seo'] : [];
$site = dtc_site_url($c);
$enabledCount = 0;
foreach ($tools as $t) { if (!empty($t['enabled'])) { $enabledCount++; } }
$checks = [
    [!empty($c['site_url']), 'آدرس اصلی سایت ثبت شده است', 'در بخش «سئو» آدرس کامل سایت (مثلاً https://example.com) را وارد کنید تا نقشه سایت و canonical دقیق شوند.'],
    [strpos($site, 'https://') === 0, 'سایت با HTTPS در دسترس است', 'گواهی SSL را در هاست فعال کنید؛ گوگل سایت‌های امن را ترجیح می‌دهد.'],
    [!empty($seo['google_verification']), 'سایت در Google Search Console تأیید شده است', 'کد تأیید را در بخش «سئو» وارد کنید و نقشه سایت را در Search Console ثبت کنید.'],
    [is_file($root . '/assets/og-image.png'), 'تصویر اشتراک‌گذاری (OG) موجود است', 'فایل assets/og-image.png را قرار دهید.'],
    [is_writable($root . '/data'), 'پوشه data قابل نوشتن است', 'برای ثبت آمار بازدید، پوشه data باید مجوز نوشتن داشته باشد.'],
];
head('داشبورد');
?>
<h1>داشبورد</h1>
<p class="muted">نگاه کلی به بازدید و وضعیت سئوی سایت</p>
<div class="grid">
  <div class="stat"><b><?= h(dtc_fa(number_format($total))) ?></b><span>کل بازدید ابزارها</span></div>
  <div class="stat"><b><?= h(dtc_fa(number_format($month))) ?></b><span>بازدید ۳۰ روز اخیر</span></div>
  <div class="stat"><b><?= h(dtc_fa(number_format($todayHits))) ?></b><span>بازدید امروز (UTC)</span></div>
  <div class="stat"><b><?= h(dtc_fa((string)$enabledCount)) ?></b><span>ابزار فعال</span></div>
  <div class="stat"><b><?= h(dtc_fa((string)$linkCount)) ?></b><span>لینک کوتاه ساخته‌شده</span></div>
</div>
<section class="panel"><h2>بازدید ۱۴ روز اخیر</h2>
  <div class="bars"><?php foreach ($series as $d => $n): ?><div title="<?= h($d) ?>"><span><?= h(dtc_fa((string)$n)) ?></span><i style="height:<?= (int)round($n / $maxBar * 80) ?>%"></i><span><?= h(dtc_fa(substr((string)$d, 8, 2))) ?></span></div><?php endforeach; ?></div>
</section>
<section class="panel"><h2>محبوب‌ترین ابزارها (۳۰ روز اخیر)</h2>
<?php if ($month === 0): ?><p class="muted">هنوز آماری ثبت نشده است. با بازدید کاربران از صفحه ابزارها، این بخش پر می‌شود.</p>
<?php else: ?><table><tr><th>#</th><th>ابزار</th><th>۳۰ روز</th><th></th><th>کل</th></tr>
<?php foreach ($top as $k => $s): ?><tr><td><?= h(dtc_fa((string)($k + 1))) ?></td><td><?= h(isset($tools[$s]['title']) ? $tools[$s]['title'] : $s) ?> <code><?= h($s) ?></code></td><td><?= h(dtc_fa((string)$rank[$s]['score'])) ?></td><td><div class="meter"><i style="width:<?= (int)round($rank[$s]['score'] / $maxTop * 100) ?>%"></i></div></td><td><?= h(dtc_fa((string)$rank[$s]['total'])) ?></td></tr><?php endforeach; ?></table><?php endif; ?>
</section>
<section class="panel"><h2>چک‌لیست سئو</h2>
<?php foreach ($checks as $ck): ?><div class="ck"><b class="<?= $ck[0] ? 'y' : 'n' ?>"><?= $ck[0] ? '✓' : '!' ?></b><div><?= h($ck[1]) ?><?php if (!$ck[0]): ?><div class="muted"><?= h($ck[2]) ?></div><?php endif; ?></div></div><?php endforeach; ?>
<p class="muted" style="margin-top:12px">نقشه سایت: <code><?= h($site) ?>/sitemap.xml</code> · robots: <code><?= h($site) ?>/robots.txt</code></p>
</section>
<?php foot();
