# -*- coding: utf-8 -*-
"""Heti cikkoldal-építő (generátor nélkül): egy élő, új dizájnos cikkoldalt használ sablonnak,
és kicseréli benne a cikkfüggő részeket (cím, leírás, canonical, og, JSON-LD, hero, cikktörzs,
GYIK, oldalsáv-lista, cta-band szöveg).

Használat:
  python3 tools/cikk_epito.py <sablon_cikk.html> <cikkek_modul.py> <kimeneti_mappa>

A cikkek_modul.py-ban egy CIKKEK lista legyen, legújabb elöl; elemei:
  {"slug","date","title","desc","lead","body"(HTML),"faqs":[(kérdés, válasz)], "cta":(cím, szöveg) opcionális}
Az oldalsávba az új cikkek + a sablon oldalsávjában lévő cikkek kerülnek (max. 5 cikk), utána a sablon
szolgáltatás-linkjei.
"""
import html, importlib.util, json, os, re, sys

DOMAIN = "https://www.akulcsos.hu"


def load(path):
    spec = importlib.util.spec_from_file_location("cikkek", path)
    m = importlib.util.module_from_spec(spec)
    spec.loader.exec_module(m)
    return m.CIKKEK


def faq_html(faqs):
    items = "".join(f"<details><summary>{q}</summary><div><p>{a}</p></div></details>" for q, a in faqs)
    return f'<h2>Gyakori kérdések</h2><div class="faq">{items}</div>'


def ld(obj):
    return '<script type="application/ld+json">' + json.dumps(obj, ensure_ascii=False) + "</script>"


def build(tpl, c, side_articles):
    url = f"{DOMAIN}/tudastar/{c['slug']}.html"
    full_title = f"{c['title']} | akulcsos.hu"
    t = html.escape(full_title, quote=True)
    d = html.escape(c["desc"], quote=True)
    s = tpl
    s = re.sub(r"<title>.*?</title>", lambda m: f"<title>{full_title}</title>", s, count=1, flags=re.S)
    s = re.sub(r'<meta name="description" content="[^"]*">', lambda m: f'<meta name="description" content="{d}">', s, count=1)
    s = re.sub(r'<link rel="canonical" href="[^"]*">', lambda m: f'<link rel="canonical" href="{url}">', s, count=1)
    s = re.sub(r'<meta property="og:title" content="[^"]*">', lambda m: f'<meta property="og:title" content="{t}">', s, count=1)
    s = re.sub(r'<meta property="og:description" content="[^"]*">', lambda m: f'<meta property="og:description" content="{d}">', s, count=1)
    s = re.sub(r'<meta property="og:url" content="[^"]*">', lambda m: f'<meta property="og:url" content="{url}">', s, count=1)

    # JSON-LD: a cég (Locksmith) marad, a többi oldalfüggőt újraírjuk
    blocks = re.findall(r'<script type="application/ld\+json">.*?</script>', s, flags=re.S)
    biz = [b for b in blocks if '"Locksmith"' in b]
    assert len(biz) == 1, "a sablonban nincs/több cég-JSON-LD van"
    crumbs = ld({"@context": "https://schema.org", "@type": "BreadcrumbList", "itemListElement": [
        {"@type": "ListItem", "position": 1, "name": "Főoldal", "item": DOMAIN + "/"},
        {"@type": "ListItem", "position": 2, "name": "Tudástár", "item": DOMAIN + "/tudastar.html"},
        {"@type": "ListItem", "position": 3, "name": c["title"], "item": url}]})
    art = ld({"@context": "https://schema.org", "@type": "Article", "headline": c["title"], "description": c["desc"],
              "datePublished": c["date"], "dateModified": c["date"], "inLanguage": "hu",
              "author": {"@type": "Organization", "name": "akulcsos.hu"}, "publisher": {"@id": DOMAIN + "/#business"},
              "mainEntityOfPage": url, "image": DOMAIN + "/og-image.png"})
    faq = ld({"@context": "https://schema.org", "@type": "FAQPage", "mainEntity": [
        {"@type": "Question", "name": q, "acceptedAnswer": {"@type": "Answer", "text": re.sub(r"<[^>]+>", "", a)}}
        for q, a in c["faqs"]]})
    for b in blocks:
        s = s.replace(b + "\n", "").replace(b, "")
    s = s.replace("</head>", biz[0] + "\n" + crumbs + "\n" + art + "\n" + faq + "\n</head>", 1)

    # hero
    s = re.sub(r'<li aria-current="page">.*?</li>', lambda m: f'<li aria-current="page">{c["title"]}</li>', s, count=1, flags=re.S)
    s = re.sub(r'<h1>.*?</h1><p class="lead">.*?</p>', lambda m: f'<h1>{c["title"]}</h1><p class="lead">{c["lead"]}</p>', s, count=1, flags=re.S)

    # cikktörzs
    datum = c["date"].replace("-", ". ") + "."
    body = (f'<div class="wrap content"><article class="prose">\n<p class="muted small">Közzétéve: '
            f'<time datetime="{c["date"]}">{datum}</time></p>\n{c["body"]}\n{faq_html(c["faqs"])}\n</article>')
    s = re.sub(r'<div class="wrap content"><article class="prose">.*?</article>', lambda m: body, s, count=1, flags=re.S)

    # oldalsáv
    m = re.search(r'<div class="side-list"><ul>(.*?)</ul></div>', s, flags=re.S)
    if m:
        lis = re.findall(r'<li><a href="([^"]+)">(.*?)</a></li>', m.group(1))
        services = [(h, x) for h, x in lis if not h.startswith("/tudastar/")]
        arts = [(h, x) for h, x in side_articles if h != f"/tudastar/{c['slug']}.html"][:5]
        new = "".join(f'<li><a href="{h}">{x}</a></li>' for h, x in arts + services)
        s = s[:m.start(1)] + new + s[m.end(1):]

    # cta-band
    if c.get("cta"):
        h2, p = c["cta"]
        s = re.sub(r'(<section class="cta-band"><div class="wrap">\s*<div><h2>).*?(</h2><p>).*?(</p></div>)',
                   lambda mm: mm.group(1) + h2 + mm.group(2) + p + mm.group(3), s, count=1, flags=re.S)
    return s


def main():
    tpl = open(sys.argv[1], encoding="utf-8").read()
    cikkek = load(sys.argv[2])
    out = sys.argv[3]
    os.makedirs(out, exist_ok=True)
    m = re.search(r'<div class="side-list"><ul>(.*?)</ul></div>', tpl, flags=re.S)
    old = [(h, x) for h, x in re.findall(r'<li><a href="([^"]+)">(.*?)</a></li>', m.group(1)) if h.startswith("/tudastar/")]
    # a sablon saját címe is mehet az oldalsávba
    tslug = re.search(r'<link rel="canonical" href="[^"]*/tudastar/([^"]+)\.html">', tpl)
    ttitle = re.search(r"<h1>(.*?)</h1>", tpl, flags=re.S)
    if tslug and ttitle:
        old = [(f"/tudastar/{tslug.group(1)}.html", ttitle.group(1))] + old
    side = [(f"/tudastar/{c['slug']}.html", c["title"]) for c in cikkek] + old
    seen, side_u = set(), []
    for h, x in side:
        if h not in seen:
            seen.add(h); side_u.append((h, x))
    for c in cikkek:
        page = build(tpl, c, side_u)
        open(os.path.join(out, c["slug"] + ".html"), "w", encoding="utf-8").write(page)
        print("kész:", c["slug"], len(page))


if __name__ == "__main__":
    main()
