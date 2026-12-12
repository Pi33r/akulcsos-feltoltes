# akulcsos-feltoltes

Az akulcsos.hu heti cikkcsomagjai. A tárhelyen futó `szerver/deploy.php` (cPanel cron, minden óra 17. percében) innen tölti le az új csomagokat.

- `csomagok/lista.json` – a csomagok azonosítói, sorrendben.
- `csomagok/<ÉÉÉÉHHNN-nev>/manifest.json` – a cikkek adatai (slug, dátum, cím, bevezető), legújabb elöl.
- `csomagok/<ÉÉÉÉHHNN-nev>/tudastar/<slug>.html` – az új cikkoldalak.

A szerveroldali program csak új cikkoldalakat ír, és kártyát/sitemap-sort szúr be; előtte mentést készít, és semmit nem töröl.
`szerver/deploy.php` csak másolat (dokumentáció); az élő példány a tárhelyen van.

## Weboldal-frissítések (2026-12-12 óta)

- `frissitesek/lista.json` – a frissítőcsomagok azonosítói (`ÉÉÉÉHHNN-nev`), sorrendben.
- `frissitesek/<azonosító>/manifest.json` – `fajlok`: `ut` (a public_html-en belüli hely), `sha256` (az új fájl), `elotte` (a tárhelyen lévő fájl elvárt sha256-ja, vagy `"uj"`); opcionálisan `sitemap_uj`, `sitemap_datum`, `proba`.
- `frissitesek/<azonosító>/fajlok/<ut>` – maguk a fájlok.

A szerver csak engedélyezett helyre ír (html-oldalak, `markak/`, `tudastar/`, `kepek/<mappa>/[kis/]*.jpg`), meglévő fájlt csak az `elotte` állapotból cserél, csere előtt ment, és semmit nem töröl. Hibás csomagot nem próbál újra – javítva új azonosítóval kell küldeni. Az ellenőrző összeg szövegfájlnál sorvég-független (CR nélkül számolva).
`tools/mkpkg.py` – csomagkészítő.
