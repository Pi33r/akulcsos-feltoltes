# akulcsos-feltoltes

Az akulcsos.hu heti cikkcsomagjai. A tárhelyen futó `szerver/deploy.php` (cPanel cron, minden óra 17. percében) innen tölti le az új csomagokat.

- `csomagok/lista.json` – a csomagok azonosítói, sorrendben.
- `csomagok/<ÉÉÉÉHHNN-nev>/manifest.json` – a cikkek adatai (slug, dátum, cím, bevezető), legújabb elöl.
- `csomagok/<ÉÉÉÉHHNN-nev>/tudastar/<slug>.html` – az új cikkoldalak.

A szerveroldali program csak új cikkoldalakat ír, és kártyát/sitemap-sort szúr be; előtte mentést készít, és semmit nem töröl.
`szerver/deploy.php` csak másolat (dokumentáció); az élő példány a tárhelyen van.
