# -*- coding: utf-8 -*-
"""7. cikkadag (2026-12-28): VW Passat elektromos kormányzár + kódkártya / kulcsszám-biléta."""

D = "2026-12-28"


def src(items):
    li = "".join(f'<li><a href="{u}" target="_blank" rel="noopener">{t}</a></li>' for u, t in items)
    return f'<h2>Források</h2><ul class="sources small">{li}</ul>'


CIKKEK = [
 {"slug": "vw-passat-kormanyzar-hiba-nem-indul-b6-b7-cc", "date": D,
  "title": "VW Passat kormányzár hiba: nem indul, nem old ki (B6, B7, CC)",
  "desc": "VW Passat B6, B7 vagy CC: bedugja a kulcsot, és nem kapcsol a gyújtás, kormány jel világít, vagy beindul és rögtön leáll? Mit jelent az elektromos kormányzár hibája, és mi a megoldás.",
  "lead": "A kulcs bent van, a Passat mégis úgy tesz, mintha nem ismerné. Pedig ismeri, csak a kormányzár nem enged.",
  "body": """
<h2>Melyik Passatokat érinti?</h2>
<p>Ez a hiba a <strong>Volkswagen Passat B6</strong> (2005–2010), a <strong>Passat B7</strong> (2010–2014) és a <strong>Passat CC</strong> jellemző betegsége. Ezekben az autókban nincs hagyományos, elfordítható gyújtáskulcs: a kulcsot be kell dugni a műszerfalba, és benyomni. A kormányt egy <strong>elektromos kormányzár</strong> zárja és oldja: egy kis egység a kormányoszlopon, saját motorral és vezérléssel.</p>
<p>A <strong>Passat B8-ban (2014-től) ilyen kormányzár nincs</strong>, ott ez a hiba nem fordul elő.</p>

<h2>A tünetek</h2>
<ul>
<li><strong>Nem kapcsol a gyújtás.</strong> Bedugja a kulcsot, benyomja, és semmi: a műszerfal sötét marad, vagy csak egy piros vagy sárga kormány jel világít.</li>
<li><strong>Beindul, és rögtön leáll.</strong> Ez is tipikus: a motor egy pillanatra elindul, aztán leáll, mert az autó nem kapja meg a jelet, hogy a kormány szabad.</li>
<li><strong>Néha megy, néha nem.</strong> Az elején csak időnként jön elő, és pár próbálkozás után még elindul az autó. Később egyre gyakrabban.</li>
<li><strong>Nem old ki a kormány</strong>, vagy kiszálláskor nem hallani a megszokott kattanást.</li>
</ul>

<h2>A kulcs a hibás?</h2>
<p>Szinte soha. Sokan először a kulcsra gyanakszanak, elemet cserélnek benne, vagy új kulcsot rendelnének. A távirányító eleme azonban csak a nyitást-zárást érinti, az indításhoz nincs köze. Ha a kormányzár a hibás, az új kulcs sem segít.</p>
<p>Egy gyenge akkumulátor viszont ronthat a helyzeten, és hasonló tüneteket is okozhat, ezért azt is érdemes megnézni.</p>

<h2>Miért romlik el?</h2>
<p>Az egységben lévő kis motor, a kapcsolók és a relék évek alatt elkopnak. Egy idő után a zárócsap nem mozdul rendesen, vagy mozdul, de az egység nem jelzi az autónak, hogy kint van. Az autó ilyenkor biztonsági okból nem engedi rá a gyújtást, vagy leállítja a motort. Ez nem a használat módján múlik: a Passatok ezen generációinál egyszerűen ez a gyenge pont.</p>

<h2>Amit ne tegyen</h2>
<ul>
<li><strong>Ne indítgassa sokáig.</strong> Lemeríti az akkumulátort, és a hibán nem segít.</li>
<li><strong>Ne feszegesse a kormányt.</strong> Az elektromos kormányzárat erővel nem lehet kioldani.</li>
<li><strong>Ne vegyen bontott egységet.</strong> Ugyanolyan idős és elhasznált, mint a régi, és nem tudni, meddig bírja.</li>
</ul>

<h2>Mi a megoldás?</h2>
<ul>
<li><strong>Kiváltás:</strong> sokszor ez a legjobb. A hibás elektromos kormányzár helyett olyan megoldás kerül az autóba, amely többé nem tud elakadni, így ez a hiba nem jön vissza.</li>
<li><strong>Javítás:</strong> igény szerint a meglévő egységet is javítjuk, de ez kevésbé tartós.</li>
<li><strong>Csere új egységre:</strong> ez is lehetséges.</li>
</ul>
<p>Mivel az autó ilyenkor általában nem indul, <strong>Budapesten és Pest megyében kimegyünk hozzá</strong>, oda, ahol áll. Telefonon a típus, az évjárat és a tünet alapján általában megmondjuk, mire számíthat.</p>
<div class="callout"><strong>Nem indul a Passat, kormány jel világít?</strong> Hívjon, kimegyünk. Más márkákról és típusokról is írtunk: <a href="/elektromos-kormanyzar-hiba.html">elektromos kormányzár hiba</a>.</div>
<p>Hasonló hiba az Audiknál is gyakori, arról <a href="/tudastar/audi-kormanyzar-hiba-kormany-hibas-uzenet.html">ebben a cikkben</a> írtunk. Ha a Volkswagen hagyományos, elfordítható kulcsos (pl. Golf, Polo, Touran) és a kulcs nem fordul el, az egy másik hiba: <a href="/markak/volkswagen-audi-skoda-seat-gyujtaskapcsolo.html">VW-csoport gyújtáskapcsoló</a>.</p>
""" + src([("https://kfz-dietrich.com/blog/wegfahrsperre-lenksaeulenverriegelung-el-lenkschloss-audi-vw-bmw-instandsetzung/", "KFZ Dietrich: elektromos kormányzár (ELV) VW Passat B6/B7/CC, Audi, BMW – szakmai összefoglaló (német)"),
           ("https://www.motor-talk.de/forum/problem-mit-elv-tausch-t5407656.html", "Motor-Talk fórum: Passat B6 – indul, majd leáll (német)"),
           ("https://www.motor-talk.de/forum/lenkrad-verriegelung-defekt-t4773854.html", "Motor-Talk fórum: Passat kormányzár-hiba, a kulcs eleme nem oka (német)")]),
  "faqs": [("A Passat B8-ban is előfordul?", "Nem, a B8-ban (2014-től) nincs ilyen elektromos kormányzár. A hiba a B6, B7 és CC típusokra jellemző."),
           ("Segít, ha elemet cserélek a kulcsban?", "Nem. Az elem csak a távirányítós nyitáshoz kell, az indításhoz nincs köze. Ha a kormányzár a hibás, a kulcs cseréje sem segít."),
           ("Kijönnek az autóhoz?", "Igen, Budapesten és Pest megyében kimegyünk oda, ahol az autó áll."),
           ("Mennyibe kerül?", "Minden ár egyedi, a típustól és a választott megoldástól függ. Telefonon ingyenesen és kötelezettség nélkül megmondjuk.")],
  "cta": ("Nem indul a Passat? Hívjon.", "Mondja el az évjáratot és a tünetet. Megmondjuk, mi a teendő, és mikor tudunk kimenni.<br>A kulcsot hiába kérleli, ebben a vitában a kormányzár dönt.")},

 {"slug": "kodkartya-kulcsszam-bileta-mi-van-rajta-hol-tartsa", "date": D,
  "title": "Kódkártya, kulcsszám-biléta: mi van rajta, hol tartsa?",
  "desc": "Car Pass, CODE kártya, bizalmas kártya, kulcsszám-biléta: mi van ezeken, mire jók pótkulcs-készítésnél vagy ha minden kulcs elveszett, hol tartsa őket, és mi a teendő, ha nincs meg.",
  "lead": "Egy kis kártya vagy fémlapka, ami évekig egy fiókban porosodik. Pedig a legrosszabb napon ez lehet az autó legfontosabb papírja.",
  "body": """
<h2>Mi ez a kártya vagy biléta?</h2>
<p>Sok autóhoz új korában adtak egy kis kártyát vagy fémlapkát, rajta kódokkal. Márkánként más a neve és más van rajta, de a lényeg ugyanaz: olyan adatok, amelyek <strong>pótkulcs készítésekor vagy ha minden kulcs elveszett</strong>, megkönnyíthetik a munkát.</p>

<h2>Márkánként</h2>
<ul>
<li><strong>Opel – Car Pass:</strong> kártya a kulcsszámmal, a biztonsági kóddal és sokszor a rádió kódjával. A kezelési könyv is azt írja, hogy biztonságos helyen tartsa.</li>
<li><strong>Fiat, Alfa Romeo, Lancia – CODE kártya:</strong> rajta egy elektronikus kód és a kulcs mechanikus kódja. Ha eladja az autót, a kártyát és az összes kulcsot is át kell adni.</li>
<li><strong>Peugeot, Citroën – bizalmas kártya:</strong> a régebbi típusoknál egy lekaparható fedőréteg alatt van a kulcsok betanításához kellő kód. A kezelési könyv szerint ne kaparja le, és ne tartsa az autóban. A 2000-es évek végétől már nem adták.</li>
<li><strong>Toyota, Nissan, Honda, Suzuki, Mitsubishi, Mazda:</strong> többnyire egy kis fémlapka vagy biléta a kulcscsomón, rajta a kulcs száma. A Nissan kezelési könyve külön kiemeli, hogy a gyártó nem tárolja a kulcsszámokat, ezért ezt nagyon fontos megőrizni.</li>
<li><strong>Ford:</strong> a kezelési könyv mellett általában a rádió biztonsági kódját tartalmazó kártya van.</li>
</ul>
<p>Más márkáknál ilyen kártya nem mindig jár, ez nem jelenti azt, hogy valami hiányzik.</p>

<h2>Mire jó?</h2>
<p>Pótkulcs készítésekor vagy ha minden kulcs elveszett, a kódok alapján néha gyorsabban és egyszerűbben elkészülhet az új kulcs. A rádiókód akkor kell, ha az akkumulátor lemerült vagy cserélték, és a rádió kódot kér.</p>

<h2>Hol tartsa?</h2>
<p><strong>Ne az autóban, és főleg ne a kesztyűtartóban.</strong> Ha az autót a kártyával együtt viszik el, a tolvaj dolgát könnyíti meg vele. A legjobb otthon, az autó papírjai mellett vagy egy biztonságos helyen. Érdemes róla egy fotót is készíteni, és azt is biztonságosan tárolni.</p>
<p>A kulcscsomóra kapott bilétát is vegye le, és tegye el külön. Ha a kulcs elveszik, ne vigye magával a kódját is.</p>

<h2>Használt autó vásárlásakor</h2>
<p>Kérdezze meg az eladót, megvan-e a kódkártya vagy a biléta, és kérje el a kulcsokkal együtt. A Fiat kezelési könyve például kifejezetten előírja, hogy eladáskor a kártyát is át kell adni.</p>

<h2>Ha nincs meg</h2>
<p>Semmi gond. <strong>Kártya és kód nélkül is tudunk kulcsot készíteni</strong>, a legtöbb autónál akkor is, ha minden kulcs elveszett. Ha a kártya elveszett, a kódot a tulajdonjog igazolásával (forgalmi, személyi) általában ki lehet kérni a márkától, ez díjköteles. De ehhez nem kell várnia: hívjon, és megmondjuk, mire van szükség az Ön autójánál.</p>
<div class="callout"><strong>Elveszett a kulcs, és a kártya sincs meg?</strong> Akkor is van megoldás. Budapesten és Pest megyében kimegyünk az autóhoz. Részletek: <a href="/elveszett-autokulcs.html">elveszett autókulcs pótlása</a>.</div>
<p>Ha minden kulcs elveszett, ebben a cikkben írtuk le lépésről lépésre, mi a teendő: <a href="/tudastar/minden-kulcs-elveszett-nincs-potkulcs.html">minden kulcs elveszett, nincs pótkulcs</a>. Ha csak egy pótkulcs kellene: <a href="/autokulcs-keszites.html">autókulcs készítés, pótkulcs</a>.</p>
""",
  "faqs": [("Kell a kódkártya a pótkulcshoz?", "Nem feltétlenül. Néha gyorsítja a munkát, de kártya és kód nélkül is tudunk kulcsot készíteni a legtöbb autóhoz."),
           ("Hol tartsam a kódkártyát?", "Otthon, biztonságos helyen, ne az autóban. Ha a kártyát az autóval együtt ellopják, a tolvaj dolgát könnyíti meg."),
           ("Elveszett a kártya. Ki lehet kérni a kódot?", "A tulajdonjog igazolásával (forgalmi, személyi) általában ki lehet kérni a márkától, ez díjköteles. De kód nélkül is tudunk kulcsot készíteni."),
           ("Használt autónál mit kérjek el?", "Az összes kulcsot és, ha van, a kódkártyát vagy a kulcsszám-bilétát.")],
  "cta": ("Elveszett a kulcs, nincs meg a kártya? Hívjon.", "Mondja el a márkát, a típust és az évjáratot. Megmondjuk, mire van szükség, és mikor tudunk segíteni.<br>A fiókban porosodó kártya is hős lehet, de nélküle sem reménytelen a helyzet.")},
]
