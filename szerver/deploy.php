<?php
/*
 * akulcsos.hu – automatikus feltöltő (Claude, 2026-12-08; 2. változat: 2026-12-12)
 *
 * Óránként fut cPanel cronból. A GitHub-ról (Pi33r/akulcsos-feltoltes) letölti:
 *
 * A) a heti cikkcsomagokat (csomagok/lista.json) – mint eddig: új cikkoldal,
 *    kártya a tudastar.html-be és az index.html-be, új sor a sitemap.xml-be.
 *
 * B) a weboldal-frissítéseket (frissitesek/lista.json) – új vagy módosított oldalak
 *    és képek, valamint sitemap-sorok. Szabályok:
 *    - csak a listában engedélyezett helyekre ír (html-oldalak, markak/, tudastar/,
 *      kepek/<mappa>/[kis/]*.jpg); .htaccess-hez, php-hoz, más fájlhoz nem nyúl;
 *    - minden fájl ellenőrző összegét (sha256) a manifest megadja, letöltés után egyeztet;
 *    - meglévő fájlt csak akkor cserél, ha az a manifestben megadott "elotte" állapotban van
 *      (vagyis közben senki nem módosította); új fájlnál ("elotte": "uj") csak ha még nincs ilyen;
 *    - ha bármi nem stimmel, a csomagból SEMMIT nem ír, csak naplóz;
 *    - csere előtt mentést készít a ~/mentes-auto/ mappába;
 *    - "proba": true esetén mindent ellenőriz, de semmit nem ír.
 *
 * Semmit nem töröl, sem a tárhelyen, sem máshol.
 */

$HOME   = dirname(__DIR__);                       // <tárhely saját mappája>
$PUB    = $HOME . '/public_html';
$BASE   = __DIR__;                                // <tárhely saját mappája>/akulcsos-deploy
$RAW    = 'https://raw.githubusercontent.com/Pi33r/akulcsos-feltoltes/main/';
$DONE   = $BASE . '/kesz.txt';
$DONE2  = $BASE . '/kesz-frissites.txt';
$FAIL2  = $BASE . '/hibas-frissites.txt';     // a hibás csomagot nem próbálja újra (új azonosítóval kell küldeni)
$LOG    = $BASE . '/naplo.log';
$STATUS = $PUB . '/feltoltes-allapot.txt';        // csak azonosítók és időpontok, nyilvános ellenőrzéshez
$DOMAIN = 'https://www.akulcsos.hu';

function logm($m) { global $LOG; file_put_contents($LOG, date('Y-m-d H:i:s') . ' ' . $m . "\n", FILE_APPEND); }
function status($m) { global $STATUS; file_put_contents($STATUS, date('Y-m-d H:i') . ' ' . $m . "\n", FILE_APPEND); }

function fetch($url) {
    $ch = curl_init($url . (strpos($url, '?') === false ? '?' : '&') . 't=' . time());
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 60, CURLOPT_USERAGENT => 'akulcsos-deploy']);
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

// Ellenőrző összeg: szövegfájlnál a sorvégeket egységesítjük (a tárhely néha CRLF-fel ment).
function hash_of($path, $bytes = null) {
    $b = $bytes !== null ? $bytes : file_get_contents($path);
    if (preg_match('/\.(html|xml|css|js)$/', $path)) $b = str_replace("\r", '', $b);
    return hash('sha256', $b);
}

function read_list($url) {
    $l = fetch($url);
    if ($l === null) return null;
    $ids = json_decode($l, true);
    return is_array($ids) ? $ids : null;
}

$lock = fopen($BASE . '/.lock', 'c');
if (!flock($lock, LOCK_EX | LOCK_NB)) exit(0);

/* ===================== A) heti cikkcsomagok ===================== */

$ids = read_list($RAW . 'csomagok/lista.json');
if ($ids === null) { logm('HIBA: csomagok/lista.json nem töltődött le vagy hibás'); $ids = []; }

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
    status("$id OK (" . count($pages) . " cikk)");
    logm("OK [$id]: " . implode(', ', array_keys($pages)) . " | mentés: $bk");
}

/* ===================== B) weboldal-frissítések ===================== */

// Engedélyezett célhelyek (public_html-en belül). Minden más tiltott.
$ALLOWED = '#^(?:[a-z0-9-]+\.html'
         . '|markak/[a-z0-9-]+\.html'
         . '|tudastar/[a-z0-9-]+\.html'
         . '|kepek/[a-z0-9-]+/(?:kis/)?[a-z0-9-]+\.jpg)$#';

$ids2 = read_list($RAW . 'frissitesek/lista.json');
if ($ids2 === null) $ids2 = [];   // ha nincs még ilyen lista, nincs teendő
$done2 = file_exists($DONE2) ? array_filter(array_map('trim', file($DONE2))) : [];
$done2 = array_merge($done2, file_exists($FAIL2) ? array_filter(array_map('trim', file($FAIL2))) : []);

foreach ($ids2 as $id) {
    if (!preg_match('/^[0-9]{8}-[a-z0-9-]+$/', $id) || in_array($id, $done2)) continue;

    $mj = fetch($RAW . 'frissitesek/' . $id . '/manifest.json');
    $m = $mj ? json_decode($mj, true) : null;
    if (!$m || !isset($m['fajlok']) || !is_array($m['fajlok'])) { logm("HIBA [$id]: manifest hiányzik vagy hibás"); continue; }
    $proba = !empty($m['proba']);

    // 1) minden letöltése és ellenőrzése – előbb mindent, írni csak ha minden rendben
    $files = []; $ok = true; $why = '';
    foreach ($m['fajlok'] as $f) {
        $ut = isset($f['ut']) ? $f['ut'] : '';
        if (!preg_match($ALLOWED, $ut) || strpos($ut, '..') !== false) { $why = "nem engedélyezett hely: $ut"; $ok = false; break; }
        if (empty($f['sha256']) || empty($f['elotte'])) { $why = "hiányzó ellenőrző összeg: $ut"; $ok = false; break; }
        $b = fetch($RAW . 'frissitesek/' . $id . '/fajlok/' . $ut);
        if ($b === null) { $why = "nem töltődött le: $ut"; $ok = false; break; }
        if (strlen($b) > 5000000) { $why = "túl nagy: $ut"; $ok = false; break; }
        if (hash_of($ut, $b) !== $f['sha256']) { $why = "ellenőrző összeg eltér: $ut"; $ok = false; break; }
        if (substr($ut, -5) === '.html') {
            if (stripos($b, '<?') !== false || strpos($b, '</html>') === false) { $why = "hibás html: $ut"; $ok = false; break; }
        } else {
            if (substr($b, 0, 2) !== "\xFF\xD8") { $why = "nem jpg: $ut"; $ok = false; break; }
        }
        $dest = "$PUB/$ut";
        if ($f['elotte'] === 'uj') {
            if (file_exists($dest)) { $why = "már létezik, nem írom felül: $ut"; $ok = false; break; }
        } else {
            if (!file_exists($dest)) { $why = "nincs meg a cserélendő fájl: $ut"; $ok = false; break; }
            if (hash_of($dest) !== $f['elotte']) { $why = "közben módosult a tárhelyen, nem írom felül: $ut"; $ok = false; break; }
        }
        $files[$ut] = $b;
    }

    // sitemap-műveletek ellenőrzése
    $sm_add = isset($m['sitemap_uj']) && is_array($m['sitemap_uj']) ? $m['sitemap_uj'] : [];
    $sm_mod = isset($m['sitemap_datum']) && is_array($m['sitemap_datum']) ? $m['sitemap_datum'] : [];
    if ($ok) foreach (array_merge($sm_add, $sm_mod) as $u) {
        if (empty($u['loc']) || strpos($u['loc'], $DOMAIN . '/') !== 0 || !preg_match('#^[a-zA-Z0-9/:._-]+$#', $u['loc'])
            || empty($u['lastmod']) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $u['lastmod'])) { $why = 'hibás sitemap-adat'; $ok = false; break; }
    }
    if ($ok) foreach ($sm_add as $u) {
        if (isset($u['priority']) && !preg_match('/^(0\.\d|1\.0)$/', $u['priority'])) { $why = 'hibás sitemap-prioritás'; $ok = false; break; }
    }

    if (!$ok) { logm("HIBA [$id]: $why – a csomagból semmi nem lett felírva"); status("$id HIBA: $why"); file_put_contents($FAIL2, $id . "\n", FILE_APPEND); continue; }
    if ($proba) {
        file_put_contents($DONE2, $id . "\n", FILE_APPEND);
        logm("PROBA OK [$id]: " . count($files) . ' fájl és ' . (count($sm_add) + count($sm_mod)) . ' sitemap-művelet ellenőrizve, semmi nem lett felírva');
        status("$id PROBA OK (" . count($files) . " fájl ellenőrizve, nem írt semmit)");
        continue;
    }

    // 2) mentés
    $bk = $HOME . '/mentes-auto/' . date('Ymd-His') . '-' . $id;
    @mkdir($bk, 0750, true);
    foreach ($files as $ut => $_) {
        if (file_exists("$PUB/$ut")) { @mkdir(dirname("$bk/$ut"), 0750, true); copy("$PUB/$ut", "$bk/$ut"); }
    }
    if ($sm_add || $sm_mod) copy("$PUB/sitemap.xml", "$bk/sitemap.xml");

    // 3) írás
    $written = 0;
    foreach ($files as $ut => $b) {
        $dir = dirname("$PUB/$ut");
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        if (file_put_contents("$PUB/$ut", $b) === strlen($b)) $written++;
        else logm("HIBA [$id]: nem sikerült írni: $ut");
    }

    // 4) sitemap
    if ($sm_add || $sm_mod) {
        $s = file_get_contents("$PUB/sitemap.xml"); $e = eol_of($s); $ins = '';
        foreach ($sm_add as $u) {
            if (strpos($s, '<loc>' . $u['loc'] . '</loc>') !== false) continue;
            $p = isset($u['priority']) ? $u['priority'] : '0.5';
            $ins .= "<url><loc>{$u['loc']}</loc><lastmod>{$u['lastmod']}</lastmod><priority>$p</priority></url>$e";
        }
        if ($ins !== '') $s = str_replace('</urlset>', $ins . '</urlset>', $s);
        foreach ($sm_mod as $u) {
            $s = preg_replace('#(<loc>' . preg_quote($u['loc'], '#') . '</loc><lastmod>)\d{4}-\d{2}-\d{2}(</lastmod>)#',
                              '${1}' . $u['lastmod'] . '${2}', $s);
        }
        file_put_contents("$PUB/sitemap.xml", $s);
    }

    file_put_contents($DONE2, $id . "\n", FILE_APPEND);
    status("$id OK ($written fájl)");
    logm("OK [$id]: " . implode(', ', array_keys($files)) . " | mentés: $bk");
}

file_put_contents($BASE . '/utolso-futas.txt', date('Y-m-d H:i:s') . "\n");
