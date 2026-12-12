#!/usr/bin/env python3
"""Frissítési csomag a GitHub-tárolóba.
mkpkg.py <repo> <id> <elo_alap_mappa> <uj_mappa> [--proba] [--sitemap-uj loc,lastmod,prio ...] [--sitemap-datum loc,lastmod ...] -- fajl1 fajl2 ...
elo_alap_mappa: a tárhely jelenlegi állapotának másolata (ebből számol 'elotte' hash-t; ha nincs benne a fájl: 'uj').
"""
import sys,os,json,hashlib,shutil
def h(path,b):
    if path.endswith(('.html','.xml','.css','.js')): b=b.replace(b'\r',b'')
    return hashlib.sha256(b).hexdigest()
a=sys.argv[1:]; sep=a.index('--'); opts=a[:sep]; files=a[sep+1:]
repo,pid,base,new=opts[:4]; rest=opts[4:]
m={'fajlok':[]}; i=0
while i<len(rest):
    o=rest[i]
    if o=='--proba': m['proba']=True; i+=1; continue
    if o=='--sitemap-uj':
        loc,lm,pr=rest[i+1].split(','); m.setdefault('sitemap_uj',[]).append({'loc':loc,'lastmod':lm,'priority':pr}); i+=2; continue
    if o=='--sitemap-datum':
        loc,lm=rest[i+1].split(','); m.setdefault('sitemap_datum',[]).append({'loc':loc,'lastmod':lm}); i+=2; continue
    raise SystemExit('ismeretlen: '+o)
d=os.path.join(repo,'frissitesek',pid)
for f in files:
    b=open(os.path.join(new,f),'rb').read()
    bp=os.path.join(base,f)
    el=h(f,open(bp,'rb').read()) if os.path.exists(bp) else 'uj'
    m['fajlok'].append({'ut':f,'elotte':el,'sha256':h(f,b)})
    os.makedirs(os.path.dirname(os.path.join(d,'fajlok',f)),exist_ok=True)
    shutil.copyfile(os.path.join(new,f),os.path.join(d,'fajlok',f))
os.makedirs(d,exist_ok=True)
json.dump(m,open(os.path.join(d,'manifest.json'),'w',encoding='utf-8'),ensure_ascii=False,indent=1)
lp=os.path.join(repo,'frissitesek','lista.json')
l=json.load(open(lp)) if os.path.exists(lp) else []
if pid not in l: l.append(pid)
json.dump(l,open(lp,'w'),indent=1)
print('kész:',pid,len(files),'fájl')
