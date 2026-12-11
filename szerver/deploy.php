<?php
/*
 * akulcsos.hu – automatikus cikkfeltöltő (Claude, 2026-12-08)
 *
 * Óránként fut cPanel cronból. A GitHub-ról (Pi33r/akulcsos-feltoltes) letölti
 * az új heti csomagokat, és CSAK:
 *   - új cikkoldalakat ír a public_html/tudastar/ mappába,
 *   - kártyát szúr be a tudastar.html és az index.html "Hasznos olvasnivaló" blokkjába,
 *   - új <url> sort szúr be a sitemap.xml-be.
 * Semmit nem töröl. Minden módosítás előtt mentést készít a ~/mentes-auto/ mappába.
 * Galériákhoz, képekhez, e-mail címhez, .htaccess-hez nem nyúl.
 */

$HOME   = dirname(__DIR__);                       // <tárhely saját mappája>
$PUB    = $HOME . '/public_html';
$BASE   = __DIR__;                                // <tárhely saját mappája>/akulcsos-deploy
$RAW    = 'https://raw.githubusercontent.com/Pi33r/akulcsos-feltoltes/main/';
$DONE   = $BASE . '/kesz.txt';
$LOG    = $BASE . '/naplo.log';
$STATUS = $PUB . '/feltoltes-allapot.txt';        // csak azonosítók és időpontok, nyilvános ellenőrzéshez
$DOMAIN = 'https://www.akulcsos.hu';

function logm($m) { global $LOG; file_put_contents($LOG, date('Y-m-d H:i:s') . ' ' . $m . "\n", FILE_APPEND); }

function fetch($url) {
    $ch = curl_init($url . (strpos($url, '?') === false ? '?' : '&') . 't=' . time());
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 30, CURLOPT_USERAGENT => 'akulcsos-deploy']);
    $b = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    return ($code == 200 && $b !== false) ? $b : null;
}

function eol_of($s) { return strpos($s, "\r\n") !== false ? "\r\n" : "\n"; }

function card($c, $eol) {
    $d = $c['date'];
    return '<article class="card"><time datetime="' . $d . '">' . str_replace('-', '. ', $d) . '.</time>' . $eol
         . '<h3><a href="/tudastar/' . $c['slug'] . '.html">' . $c['title'] . '</a></h3><p class="muted small">'
         . $c['lead'] . '</p></article>';
}

$lock = fopen($BASE . '/.lock', 'c');
if (!flock($lock, LOCK_EX | LOCK_NB)) exit(0);

$lista = fetch($RAW . 'csomagok/lista.json');
if ($lista === null) { logm('HIBA: lista.json nem töltődött le'); exit(1); }
$ids = json_decode($lista, true);
if (!is_array($ids)) { logm('HIBA: lista.json hibás'); exit(1); }

$done = file_exists($DONE) ? array_filter(array_map('trim', file($DONE))) : [];

foreach ($ids as $id) {
    if (!preg_match('/^[0-9]{8}-[a-z0-9-]+$/', $id) || in_array($id, $done)) continue;

    $mj = fetch($RAW . 'csomagok/' . $id . '/manifest.json');
    $m = $mj ? json_decode($mj, true) : null;
    if (!$m || empty($m['cikkek'])) { logm("HIBA [$id]: manifest hiányzik vagy hibás"); continue; }

    // 1) minden fájl letöltése és ellenőrzése, mielőtt bármihez nyúlnánk
    $pages = [];
    $ok = true;
    foreach ($m['cikkek'] as $c) {
        foreach (['slug', 'date', 'title', 'lead'] as $k) if (empty($c[$k])) $ok = false;
        if (!$ok || !preg_match('/^[a-z0-9-]{3,120}$/', $c['slug']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $c['date'])) {
            logm("HIBA [$id]: hibás cikkadat"); $ok = false; break;
        }
        $html = fetch($RAW . 'csomagok/' . $id . '/tudastar/' . $c['slug'] . '.html');
        if ($html === null || strlen($html) > 400000 || stripos($html, '<?php') !== false
            || strpos($html, '</html>') === false || strpos($html, 'ajanlat@akulcsos.hu') === false) {
            logm("HIBA [$id]: a(z) {$c['slug']} oldal nem töltődött le vagy nem megy át az ellenőrzésen"); $ok = false; break;
        }
        $dest = $PUB . '/tudastar/' . $c['slug'] . '.html';
        if (file_exists($dest) && empty($m['felulirhato'])) {
            logm("HIBA [$id]: {$c['slug']} már létezik, nem írom felül"); $ok = false; break;
        }
        $pages[$c['slug']] = $html;
    }
    if (!$ok) continue;

    // 2) mentés
    $bk = $HOME . '/mentes-auto/' . date('Ymd-His') . '-' . $id;
    @mkdir($bk, 0750, true);
    foreach (['tudastar.html', 'index.html', 'sitemap.xml'] as $f) copy("$PUB/$f", "$bk/$f");
    foreach ($pages as $slug => $_) if (file_exists("$PUB/tudastar/$slug.html")) copy("$PUB/tudastar/$slug.html", "$bk/$slug.html");

    // 3) cikkoldalak
    foreach ($pages as $slug => $html) file_put_contents("$PUB/tudastar/$slug.html", $html);

    // a kártyák a manifestben a legújabb elöl sorrendben vannak
    $cikkek = $m['cikkek'];

    // 4) tudastar.html
    $t = file_get_contents("$PUB/tudastar.html"); $e = eol_of($t);
    $ins = '';
    foreach ($cikkek as $c) if (strpos($t, '/tudastar/' . $c['slug'] . '.html') === false) $ins .= card($c, $e);
    $needle = '<div class="grid g2 blog-list">';
    if ($ins !== '' && strpos($t, $needle) !== false) {
        file_put_contents("$PUB/tudastar.html", str_replace($needle, $needle . $ins, $t));
    } elseif ($ins !== '') logm("FIGYELEM [$id]: tudastar.html blokk nem található");

    // 5) index.html – a 3 legújabb kártya
    $x = file_get_contents("$PUB/index.html"); $e = eol_of($x);
    if (preg_match('#(<div class="grid g3 blog-list">)(.*?)(</div>)#s', $x, $mm, PREG_OFFSET_CAPTURE)) {
        preg_match_all('#<article class="card">.*?</article>#s', $mm[2][0], $old);
        $new = [];
        foreach ($cikkek as $c) if (strpos($mm[2][0], '/tudastar/' . $c['slug'] . '.html') === false) $new[] = card($c, $e);
        $all = array_slice(array_merge($new, $old[0]), 0, 3);
        $x = substr($x, 0, $mm[2][1]) . implode('', $all) . substr($x, $mm[2][1] + strlen($mm[2][0]));
        file_put_contents("$PUB/index.html", $x);
    } else logm("FIGYELEM [$id]: index.html blokk nem található");

    // 6) sitemap.xml
    $s = file_get_contents("$PUB/sitemap.xml"); $e = eol_of($s); $ins = '';
    foreach ($cikkek as $c) {
        $loc = $DOMAIN . '/tudastar/' . $c['slug'] . '.html';
        if (strpos($s, $loc) === false) $ins .= "<url><loc>$loc</loc><lastmod>{$c['date']}</lastmod><priority>0.5</priority></url>$e";
    }
    if ($ins !== '') file_put_contents("$PUB/sitemap.xml", str_replace('</urlset>', $ins . '</urlset>', $s));

    file_put_contents($DONE, $id . "\n", FILE_APPEND);
    file_put_contents($STATUS, date('Y-m-d H:i') . " $id OK (" . count($pages) . " cikk)\n", FILE_APPEND);
    logm("OK [$id]: " . implode(', ', array_keys($pages)) . " | mentés: $bk");
}
file_put_contents($BASE . '/utolso-futas.txt', date('Y-m-d H:i:s') . "\n");
