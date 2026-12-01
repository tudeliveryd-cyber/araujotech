# Comercial (TORQ AI) bloqueia/libera clientes direto no Firebase. A Central regrava billing/licencias/shops
# e a Guía (gdir) a partir da memória; este patch faz a Central respeitar o que o Comercial mudou depois.
# - billing: se a nuvem tem stSrc='comercial' com stAt mais novo que o da memória, a Central adota o status.
#   Se a Central muda o status à mão depois, marca stSrc='central' (o Comercial vê quem mexeu por último).
# - Guía: ao salvar, fichas que o Comercial tirou/devolveu (cmAt mais novo) mantêm on/cmOff da nuvem.
# - Sanitizador da Guía mantém cmOff/cmAt.
import sys
FILES=['admin/index.html','araujo-tech-site/admin/index.html','index.html','painel/index.html','404.html']
HELP=("async function cmBill(){const m={};try{(await CLOUD.api.listBilling()).forEach(b=>{if(b.stSrc==='comercial')m[b.id]={status:b.status,stAt:String(b.stAt||'')}})}catch(e){console.warn('cm',e)}return m}\n"
 "function cmAdopt(s,m){const c=m[s.id];if(!c)return;if(c.stAt>String(s.stAt||'')){if(s.status!==c.status){s.status=c.status;m._ch=1}s.stSrc='comercial';s.stAt=c.stAt}else if(c.status!==s.status){s.stSrc='central';s.stAt=new Date().toISOString()}}\n")
GUIA=("  async putGuia(d){try{const cs=await getDoc(doc(db,'platform','sitio'));const cg=cs.exists()&&Array.isArray(cs.data().gdir)?cs.data().gdir:[];const cm={};cg.forEach(e=>{if(e&&e.id&&e.cmAt)cm[e.id]=e});"
 "(d.gdir||[]).forEach(e=>{const c=e&&cm[e.id];if(c&&String(c.cmAt)>String(e.cmAt||'')){e.on=c.on;e.cmAt=c.cmAt;if(c.cmOff)e.cmOff=true;else delete e.cmOff}})}catch(e){console.warn('cm',e)}"
 "return setDoc(doc(db,'platform','sitio'),{gads:d.gads,")
R=[
 ("function cloudSavePL(){", HELP+"function cloudSavePL(){", 1),
 ("console.warn('lz',e)}\n  for(const s of PL.shops", "console.warn('lz',e)}\n  const cmB=await cmBill();for(const s of PL.shops", 1),
 ("{const d=JSON.parse(JSON.stringify(s));delete d.id;await CLOUD.api.putBilling(s.id,d);if(sysOf(s)==='catalogo'", "{cmAdopt(s,cmB);const d=JSON.parse(JSON.stringify(s));delete d.id;await CLOUD.api.putBilling(s.id,d);if(sysOf(s)==='catalogo'", 1),
 ("console.warn('lic',e)}}}}catch(e){console.warn(e);toast(t('sync_err'),true)}},700)}", "console.warn('lic',e)}}}if(cmB._ch)S.set(K.pl,PL)}catch(e){console.warn(e);toast(t('sync_err'),true)}},700)}", 1),
 ("  putGuia(d){return setDoc(doc(db,'platform','sitio'),{gads:d.gads,", GUIA, 1),
 ("td:!!x.td,pr:!!x.pr,", "td:!!x.td,pr:!!x.pr,...(x.cmOff?{cmOff:true}:{}),...(x.cmAt?{cmAt:String(x.cmAt).slice(0,40)}:{}),", 2),
]
ok=True
for f in FILES:
    s=open(f,encoding='utf-8').read()
    if 'function cmBill(' in s: print(f,'já aplicado'); continue
    for a,b,n in R:
        if s.count(a)!=n: print(f,'ERRO: achei',s.count(a),'esperava',n,'->',a[:60]); ok=False; break
        s=s.replace(a,b)
    else:
        open(f,'w',encoding='utf-8').write(s); print(f,'ok')
sys.exit(0 if ok else 1)
