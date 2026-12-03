# Comercial (TORQ AI) também tira do slider o banner de Capa de quem foi bloqueado (gads: on=false, cmOff, cmAt)
# e devolve ao liberar. Este patch faz a Central guardar cmOff/cmAt dos banners e respeitar o que o Comercial
# mudou depois (mesma regra das fichas da Guía no patch_comercial_bloqueio.py).
import sys
FILES=['admin/index.html','araujo-tech-site/admin/index.html','index.html','painel/index.html','404.html']
MERGE=("(d.gdir||[]).forEach(e=>{const c=e&&cm[e.id];",
 "const ca=cs.exists()&&Array.isArray(cs.data().gads)?cs.data().gads:[];const cma={};ca.forEach(e=>{if(e&&e.id&&e.cmAt)cma[e.id]=e});"
 "(d.gads||[]).forEach(e=>{const c=e&&cma[e.id];if(c&&String(c.cmAt)>String(e.cmAt||'')){e.on=c.on;e.cmAt=c.cmAt;if(c.cmOff)e.cmOff=true;else delete e.cmOff}});"
 "(d.gdir||[]).forEach(e=>{const c=e&&cm[e.id];")
SAN=("on:x.on!==false,own:!!x.own}", "on:x.on!==false,own:!!x.own,...(x.cmOff?{cmOff:true}:{}),...(x.cmAt?{cmAt:String(x.cmAt).slice(0,40)}:{})}")
ok=True
for f in FILES:
    s=open(f,encoding='utf-8').read()
    if 'const cma={}' in s: print(f,'já aplicado'); continue
    for a,b in (MERGE,SAN):
        if s.count(a)!=1: print(f,'ERRO',s.count(a),a[:50]); ok=False; break
        s=s.replace(a,b)
    else:
        open(f,'w',encoding='utf-8').write(s); print(f,'ok')
sys.exit(0 if ok else 1)
