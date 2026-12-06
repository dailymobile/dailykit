<?php
/*
 * DAILYkit core helpers (v12)
 * Everything here is prefixed dtc_ so it can never clash with the existing functions.
 * Storage is plain JSON inside /data (protected by data/.htaccess), written atomically under a file lock.
 */

function dtc_root() {
    return dirname(__DIR__);
}

function dtc_read_json($file, $default = []) {
    $x = json_decode((string)@file_get_contents($file), true);
    return is_array($x) ? $x : $default;
}

function dtc_write_json($file, $data) {
    $tmp = $file . '.' . bin2hex(random_bytes(6)) . '.tmp';
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | (defined('JSON_INVALID_UTF8_SUBSTITUTE') ? JSON_INVALID_UTF8_SUBSTITUTE : 0));
    if ($json === false || @file_put_contents($tmp, $json, LOCK_EX) === false) {
        return false;
    }
    if (!@rename($tmp, $file)) {
        @unlink($tmp);
        return false;
    }
    @chmod($file, 0600);
    return true;
}

/* Run $fn while holding an exclusive lock named $name. Returns null if the lock cannot be taken. */
function dtc_locked($name, $fn) {
    $dir = dtc_root() . '/data';
    if (!is_dir($dir) || !is_writable($dir)) {
        return null;
    }
    $lock = @fopen($dir . '/' . preg_replace('/[^a-z0-9-]/', '', (string)$name) . '.lock', 'c');
    if (!$lock) {
        return null;
    }
    flock($lock, LOCK_EX);
    try {
        return $fn();
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

function dtc_h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dtc_fa($s) {
    return strtr((string)$s, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
}

function dtc_services() {
    return ['dailychat', 'dailypaste', 'dailyfile', 'daily-time', 'daily-state'];
}

/* ---------- URLs ---------- */

function dtc_site_url($c) {
    $u = trim((string)(isset($c['site_url']) ? $c['site_url'] : ''));
    if ($u !== '' && preg_match('#^https?://[A-Za-z0-9.-]+(:[0-9]+)?(/[A-Za-z0-9._~/-]*)?$#', $u)) {
        return rtrim($u, '/');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ((isset($_SERVER['HTTP_X_FORWARDED_PROTO']) ? $_SERVER['HTTP_X_FORWARDED_PROTO'] : '') === 'https');
    $host = (string)(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost');
    if (!preg_match('#^[A-Za-z0-9.-]+(:[0-9]+)?$#', $host)) {
        $host = 'localhost';
    }
    $script = str_replace('\\', '/', (string)(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/index.php'));
    $dir = rtrim(str_replace('\\', '/', dirname($script)), '/');
    if ($dir === '/' || $dir === '.') {
        $dir = '';
    }
    $dir = preg_replace('#/admin$#', '', $dir);
    return ($https ? 'https' : 'http') . '://' . $host . $dir;
}

function dtc_tool_path($slug) {
    return in_array($slug, dtc_services(), true) ? '/' . $slug . '/' : '/tool/' . $slug;
}

/* ---------- statistics ---------- */

function dtc_stats_file() {
    return dtc_root() . '/data/stats.json';
}

function dtc_hit($slug) {
    dtc_locked('stats', function () use ($slug) {
        $file = dtc_stats_file();
        $s = dtc_read_json($file, ['tools' => []]);
        if (!isset($s['tools']) || !is_array($s['tools'])) {
            $s['tools'] = [];
        }
        if (!isset($s['tools'][$slug]) || !is_array($s['tools'][$slug])) {
            $s['tools'][$slug] = ['total' => 0, 'days' => []];
        }
        $day = gmdate('Y-m-d');
        $row = $s['tools'][$slug];
        $row['total'] = (int)(isset($row['total']) ? $row['total'] : 0) + 1;
        $days = isset($row['days']) && is_array($row['days']) ? $row['days'] : [];
        $days[$day] = (int)(isset($days[$day]) ? $days[$day] : 0) + 1;
        $cut = gmdate('Y-m-d', time() - 90 * 86400);
        foreach ($days as $d => $n) {
            if ((string)$d < $cut) {
                unset($days[$d]);
            }
        }
        $row['days'] = $days;
        $s['tools'][$slug] = $row;
        $s['updated'] = time();
        dtc_write_json($file, $s);
    });
}

function dtc_ranking($slugs, $days = 30) {
    $s = dtc_read_json(dtc_stats_file(), ['tools' => []]);
    $cut = gmdate('Y-m-d', time() - (int)$days * 86400);
    $out = [];
    foreach ($slugs as $slug) {
        $row = isset($s['tools'][$slug]) && is_array($s['tools'][$slug]) ? $s['tools'][$slug] : null;
        $score = 0;
        $total = 0;
        if ($row !== null) {
            $total = (int)(isset($row['total']) ? $row['total'] : 0);
            foreach ((array)(isset($row['days']) ? $row['days'] : []) as $d => $n) {
                if ((string)$d >= $cut) {
                    $score += (int)$n;
                }
            }
        }
        $out[$slug] = ['score' => $score, 'total' => $total];
    }
    return $out;
}

/* Most popular tools: manual pins first, then real usage, padded with the default list while data is still thin. */
function dtc_popular($slugs, $cfg, $fallback) {
    $mode = (string)(isset($cfg['mode']) ? $cfg['mode'] : 'mixed');
    $limit = max(1, min(24, (int)(isset($cfg['limit']) ? $cfg['limit'] : 8)));
    $pinned = [];
    foreach ((array)(isset($cfg['pinned']) ? $cfg['pinned'] : []) as $p) {
        if (in_array($p, $slugs, true) && !in_array($p, $pinned, true)) {
            $pinned[] = $p;
        }
    }
    $rank = dtc_ranking($slugs, 30);
    $auto = [];
    foreach ($rank as $slug => $r) {
        if ($r['total'] > 0) {
            $auto[] = $slug;
        }
    }
    usort($auto, function ($a, $b) use ($rank) {
        if ($rank[$a]['score'] !== $rank[$b]['score']) {
            return $rank[$b]['score'] - $rank[$a]['score'];
        }
        return $rank[$b]['total'] - $rank[$a]['total'];
    });
    if ($mode === 'manual' && $pinned) {
        $list = $pinned;
    } elseif ($mode === 'auto') {
        $list = $auto;
    } else {
        $list = array_values(array_unique(array_merge($pinned, $auto)));
    }
    foreach ($fallback as $f) {
        if (count($list) >= $limit) {
            break;
        }
        if (in_array($f, $slugs, true) && !in_array($f, $list, true)) {
            $list[] = $f;
        }
    }
    return array_slice($list, 0, $limit);
}

/* ---------- small guards ---------- */

function dtc_same_origin() {
    $o = (string)(isset($_SERVER['HTTP_ORIGIN']) ? $_SERVER['HTTP_ORIGIN'] : '');
    if ($o === '') {
        $o = (string)(isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : '');
    }
    if ($o === '') {
        return true;
    }
    $oh = strtolower((string)parse_url($o, PHP_URL_HOST));
    $host = strtolower(preg_replace('/:[0-9]+$/', '', (string)(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '')));
    return $oh !== '' && $oh === $host;
}

function dtc_rate($bucket, $max, $window) {
    $ip = (string)(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'x');
    $file = dtc_root() . '/data/rl-' . preg_replace('/[^a-z0-9]/', '', (string)$bucket) . '-' . substr(hash('sha256', $ip), 0, 24) . '.json';
    $res = dtc_locked('rl', function () use ($file, $max, $window) {
        $d = dtc_read_json($file, ['n' => 0, 't' => time()]);
        $now = time();
        if ($now - (int)$d['t'] > $window) {
            $d = ['n' => 0, 't' => $now];
        }
        if ((int)$d['n'] >= $max) {
            return false;
        }
        $d['n'] = (int)$d['n'] + 1;
        dtc_write_json($file, $d);
        return true;
    });
    return $res === null ? true : (bool)$res;
}

function dtc_json_out($data, $status = 200) {
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function dtc_404() {
    http_response_code(404);
    header('Content-Type: text/plain; charset=UTF-8');
    header('X-Robots-Tag: noindex');
    echo 'صفحه موردنظر پیدا نشد';
}

/* ---------- link shortener ---------- */

function dtc_links_file() {
    return dtc_root() . '/data/links.json';
}

/* Returns the cleaned URL, or '' when the URL must be refused. */
function dtc_valid_target($u, $ownHost) {
    $u = trim((string)$u);
    if ($u === '' || strlen($u) > 2000) {
        return '';
    }
    if (preg_match('/[\x00-\x20\x7f]/', $u)) {
        return '';
    }
    if (!preg_match('#^https?://#i', $u)) {
        return '';
    }
    $p = parse_url($u);
    if (!is_array($p) || empty($p['host']) || isset($p['user']) || isset($p['pass'])) {
        return '';
    }
    $host = strtolower((string)$p['host']);
    if (!preg_match('/^[a-z0-9.-]+$/', $host) || strpos($host, '.') === false) {
        return '';
    }
    if ($host === strtolower((string)$ownHost) || $host === 'localhost') {
        return '';
    }
    if (filter_var($host, FILTER_VALIDATE_IP) && !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        return '';
    }
    if (filter_var($u, FILTER_VALIDATE_URL) === false) {
        return '';
    }
    return $u;
}

function dtc_shorten($url) {
    $r = dtc_locked('links', function () use ($url) {
        $file = dtc_links_file();
        $d = dtc_read_json($file, ['links' => []]);
        $links = isset($d['links']) && is_array($d['links']) ? $d['links'] : [];
        foreach ($links as $code => $row) {
            if (is_array($row) && isset($row['u']) && $row['u'] === $url) {
                return ['ok' => true, 'code' => (string)$code];
            }
        }
        if (count($links) >= 20000) {
            return ['ok' => false, 'error' => 'ظرفیت ذخیره‌سازی لینک‌ها پر شده است.'];
        }
        $abc = '23456789abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ';
        $code = '';
        for ($i = 0; $i < 8; $i++) {
            $try = '';
            for ($j = 0; $j < 6; $j++) {
                $try .= $abc[random_int(0, strlen($abc) - 1)];
            }
            if (!isset($links[$try])) {
                $code = $try;
                break;
            }
        }
        if ($code === '') {
            return ['ok' => false, 'error' => 'ساخت کد انجام نشد؛ دوباره تلاش کنید.'];
        }
        $links[$code] = ['u' => $url, 't' => time(), 'c' => 0];
        $d['links'] = $links;
        return dtc_write_json($file, $d) ? ['ok' => true, 'code' => $code] : ['ok' => false, 'error' => 'ذخیره‌سازی انجام نشد.'];
    });
    return is_array($r) ? $r : ['ok' => false, 'error' => 'سرور مشغول است؛ دوباره تلاش کنید.'];
}

/* ---------- SEO ---------- */

function dtc_extra_head($c) {
    $out = '';
    $seo = isset($c['seo']) && is_array($c['seo']) ? $c['seo'] : [];
    $ver = trim((string)(isset($seo['google_verification']) ? $seo['google_verification'] : ''));
    if ($ver !== '' && preg_match('/^[A-Za-z0-9_-]{10,120}$/', $ver)) {
        $out .= '<meta name="google-site-verification" content="' . dtc_h($ver) . '">';
    }
    $ga = trim((string)(isset($seo['ga_id']) ? $seo['ga_id'] : ''));
    if ($ga !== '' && preg_match('/^G-[A-Z0-9]{4,14}$/', $ga)) {
        $out .= '<script async src="https://www.googletagmanager.com/gtag/js?id=' . dtc_h($ga) . '"></script>'
            . '<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag("js",new Date());gtag("config","' . dtc_h($ga) . '");</script>';
    }
    return $out;
}

function dtc_social($c, $url, $title, $desc) {
    $site = dtc_site_url($c);
    $name = (string)(isset($c['site_name']) ? $c['site_name'] : 'DAILYkit');
    $img = is_file(dtc_root() . '/assets/og-image.png') ? $site . '/assets/og-image.png' : '';
    $o = '<link rel="canonical" href="' . dtc_h($url) . '">'
        . '<meta property="og:type" content="website"><meta property="og:locale" content="fa_IR">'
        . '<meta property="og:site_name" content="' . dtc_h($name) . '">'
        . '<meta property="og:title" content="' . dtc_h($title) . '">'
        . '<meta property="og:description" content="' . dtc_h($desc) . '">'
        . '<meta property="og:url" content="' . dtc_h($url) . '">'
        . '<meta name="twitter:card" content="' . ($img !== '' ? 'summary_large_image' : 'summary') . '">'
        . '<meta name="twitter:title" content="' . dtc_h($title) . '">'
        . '<meta name="twitter:description" content="' . dtc_h($desc) . '">';
    if ($img !== '') {
        $o .= '<meta property="og:image" content="' . dtc_h($img) . '"><meta name="twitter:image" content="' . dtc_h($img) . '">';
    }
    return $o;
}

function dtc_ld($data) {
    return '<script type="application/ld+json">' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';
}

/* Tags added to the <head> of the home page. */
function dtc_home_head($c) {
    $site = dtc_site_url($c);
    $name = (string)(isset($c['site_name']) ? $c['site_name'] : 'DAILYkit');
    $desc = trim((string)(isset($c['subheadline']) ? $c['subheadline'] : ''));
    $title = $name . ' | ابزارهای آنلاین رایگان';
    $ld = ['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'WebSite', 'name' => $name, 'url' => $site . '/', 'inLanguage' => 'fa'],
        ['@type' => 'Organization', 'name' => $name, 'url' => $site . '/'],
    ]];
    return '<meta name="robots" content="index,follow,max-image-preview:large">'
        . dtc_social($c, $site . '/', $title, $desc)
        . '<link rel="icon" href="data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 24 24%27%3E%3Crect width=%2724%27 height=%2724%27 rx=%276%27 fill=%27%230b57d0%27/%3E%3Cpath d=%27M7 12l3 3 7-7%27 fill=%27none%27 stroke=%27white%27 stroke-width=%272.4%27 stroke-linecap=%27round%27 stroke-linejoin=%27round%27/%3E%3C/svg%3E">'
        . dtc_ld($ld) . dtc_extra_head($c);
}

/* Rewrites title/description and adds canonical, social tags and structured data to a tool page. */
function dtc_seo_inject($html, $c, $tool, $slug) {
    $site = dtc_site_url($c);
    $url = $site . '/tool/' . $slug;
    $name = (string)(isset($c['site_name']) ? $c['site_name'] : 'DAILYkit');
    $tt = trim((string)(isset($tool['title']) ? $tool['title'] : $slug));
    $title = trim((string)(isset($tool['seo_title']) ? $tool['seo_title'] : ''));
    if ($title === '') {
        $title = $tt . ' آنلاین و رایگان';
    }
    if (strpos($title, $name) === false) {
        $title .= ' | ' . $name;
    }
    $desc = trim((string)(isset($tool['seo_description']) ? $tool['seo_description'] : ''));
    if ($desc === '') {
        $desc = trim((string)(isset($tool['description']) ? $tool['description'] : ''));
    }
    $t = preg_replace('#<title>.*?</title>#is', '', $html, 1);
    if ($t !== null) {
        $html = $t;
    }
    $t = preg_replace('#<meta\s+name="description"[^>]*>#i', '', $html);
    if ($t !== null) {
        $html = $t;
    }
    $ld = ['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'WebApplication', 'name' => $tt, 'url' => $url, 'description' => $desc,
            'applicationCategory' => 'UtilitiesApplication', 'operatingSystem' => 'Any', 'inLanguage' => 'fa',
            'isAccessibleForFree' => true,
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'IRR'],
            'publisher' => ['@type' => 'Organization', 'name' => $name, 'url' => $site . '/']],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'خانه', 'item' => $site . '/'],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'همه ابزارها', 'item' => $site . '/#tools'],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $tt, 'item' => $url],
        ]],
    ]];
    $head = '<title>' . dtc_h($title) . '</title><meta name="description" content="' . dtc_h($desc) . '">'
        . '<meta name="robots" content="index,follow,max-image-preview:large">'
        . dtc_social($c, $url, $title, $desc) . dtc_ld($ld) . dtc_extra_head($c);
    $pos = strpos($html, '</head>');
    if ($pos === false) {
        return $html;
    }
    return substr($html, 0, $pos) . $head . substr($html, $pos);
}

/* ---------- routes handled before the normal page logic ---------- */

function dtc_enabled_slugs($c) {
    $out = [];
    foreach ((array)(isset($c['tools']) ? $c['tools'] : []) as $t) {
        if (is_array($t) && !empty($t['slug']) && !empty($t['enabled'])) {
            $out[] = (string)$t['slug'];
        }
    }
    return $out;
}

function dtc_route_seo($c, $what) {
    $site = dtc_site_url($c);
    $seo = isset($c['seo']) && is_array($c['seo']) ? $c['seo'] : [];
    if ($what === 'robots') {
        header('Content-Type: text/plain; charset=UTF-8');
        header('Cache-Control: public, max-age=3600');
        echo "User-agent: *\nAllow: /\n";
        foreach (['/admin/', '/data/', '/inc/', '/*?room=', '/*?p=', '/*?f=', '/*?download=', '/*?action=', '/*?admin', '/s/'] as $d) {
            echo 'Disallow: ' . $d . "\n";
        }
        $extra = trim((string)(isset($seo['robots_extra']) ? $seo['robots_extra'] : ''));
        if ($extra !== '') {
            echo preg_replace('/[^\x20-\x7e\n]/', '', $extra) . "\n";
        }
        echo 'Sitemap: ' . $site . "/sitemap.xml\n";
        return true;
    }
    if ($what === 'sitemap') {
        header('Content-Type: application/xml; charset=UTF-8');
        header('Cache-Control: public, max-age=3600');
        $cfgTime = (int)@filemtime(dtc_root() . '/data/config.json');
        $x = function ($s) {
            return htmlspecialchars((string)$s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        };
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        echo '<url><loc>' . $x($site . '/') . '</loc><lastmod>' . gmdate('c', $cfgTime ?: time()) . '</lastmod><priority>1.0</priority></url>' . "\n";
        foreach (dtc_enabled_slugs($c) as $slug) {
            $isSvc = in_array($slug, dtc_services(), true);
            $file = $isSvc ? dtc_root() . '/' . $slug . '/index.php' : dtc_root() . '/tools/' . $slug . '/index.html';
            $mt = (int)@filemtime($file);
            echo '<url><loc>' . $x($site . dtc_tool_path($slug)) . '</loc><lastmod>' . gmdate('c', $mt ?: ($cfgTime ?: time())) . '</lastmod><priority>' . ($isSvc ? '0.7' : '0.8') . '</priority></url>' . "\n";
        }
        echo '</urlset>';
        return true;
    }
    dtc_404();
    return true;
}

function dtc_route($c, $base = '') {
    if (isset($_GET['hit'])) {
        $slug = (string)$_GET['hit'];
        $ok = (isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '') === 'POST'
            && preg_match('/^[a-z0-9-]{1,60}$/', $slug) && dtc_same_origin() && in_array($slug, dtc_enabled_slugs($c), true);
        if ($ok) {
            dtc_hit($slug);
        }
        http_response_code(204);
        header('Cache-Control: no-store');
        return true;
    }
    if (isset($_GET['ip'])) {
        $ip = (string)(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '');
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            dtc_json_out(['error' => 'آدرس IP تشخیص داده نشد.'], 500);
            return true;
        }
        dtc_json_out(['ip' => $ip, 'version' => strpos($ip, ':') !== false ? 6 : 4]);
        return true;
    }
    if (isset($_GET['shorten'])) {
        $sh = isset($c['shortener']) && is_array($c['shortener']) ? $c['shortener'] : [];
        if ((isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : '') !== 'POST' || !dtc_same_origin()) {
            dtc_json_out(['error' => 'درخواست نامعتبر است.'], 405);
            return true;
        }
        if (isset($sh['enabled']) && !$sh['enabled']) {
            dtc_json_out(['error' => 'کوتاه‌کننده لینک موقتاً غیرفعال است.'], 403);
            return true;
        }
        if (!dtc_rate('short', 12, 3600)) {
            dtc_json_out(['error' => 'تعداد درخواست‌ها زیاد است؛ کمی بعد دوباره تلاش کنید.'], 429);
            return true;
        }
        $raw = (string)file_get_contents('php://input', false, null, 0, 4096);
        $in = json_decode($raw, true);
        $host = strtolower(preg_replace('/:[0-9]+$/', '', (string)(isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '')));
        $url = dtc_valid_target(is_array($in) && isset($in['url']) ? (string)$in['url'] : '', $host);
        if ($url === '') {
            dtc_json_out(['error' => 'لینک معتبر نیست. فقط آدرس‌های http و https پذیرفته می‌شوند.'], 400);
            return true;
        }
        $r = dtc_shorten($url);
        if (empty($r['ok'])) {
            dtc_json_out(['error' => isset($r['error']) ? $r['error'] : 'خطا در ساخت لینک.'], 500);
            return true;
        }
        dtc_json_out(['code' => $r['code'], 'short_url' => dtc_site_url($c) . '/s/' . $r['code']]);
        return true;
    }
    if (isset($_GET['go'])) {
        $code = (string)$_GET['go'];
        if (!preg_match('/^[A-Za-z0-9]{4,12}$/', $code)) {
            dtc_404();
            return true;
        }
        $url = dtc_locked('links', function () use ($code) {
            $file = dtc_links_file();
            $d = dtc_read_json($file, ['links' => []]);
            if (!isset($d['links'][$code]) || !is_array($d['links'][$code])) {
                return null;
            }
            $row = $d['links'][$code];
            $row['c'] = (int)(isset($row['c']) ? $row['c'] : 0) + 1;
            $d['links'][$code] = $row;
            dtc_write_json($file, $d);
            return (string)$row['u'];
        });
        if (!is_string($url) || !preg_match('#^https?://#i', $url)) {
            dtc_404();
            return true;
        }
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        header('Cache-Control: no-store');
        header('Location: ' . $url, true, 302);
        return true;
    }
    if (isset($_GET['seo'])) {
        return dtc_route_seo($c, (string)$_GET['seo']);
    }
    return false;
}
