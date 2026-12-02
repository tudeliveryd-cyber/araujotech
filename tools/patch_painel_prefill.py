# Painel Araújo Tech (TORQ AI › Comercial) abre a Central com o cadastro do cliente já preenchido:
# /admin/?novo=1&sys=catalogo|guia|agenda|caja|pulpito|iglesia&name=..&wa=..&city=..&contact=..&lp=..&trial=..
# A Central guarda o pedido até o administrador entrar e abre o formulário de novo cliente certo.
import sys
FILES=['admin/index.html','araujo-tech-site/admin/index.html','index.html','painel/index.html','404.html']
FN=("/* Painel Araújo Tech: cadastro já preenchido vindo do painel (?novo=1) */\n"
"(function(){try{const q=new URLSearchParams(location.search);if(q.get('novo')!=='1')return;const o={};['sys','name','wa','city','contact','lp','trial'].forEach(k=>{const v=q.get(k);if(v)o[k]=String(v).slice(0,120)});sessionStorage.setItem('cm_novo',JSON.stringify(o));history.replaceState(null,'',location.pathname+'#plataforma')}catch(e){}})();\n"
"function cmPrefill(){let o=null;try{o=JSON.parse(sessionStorage.getItem('cm_novo')||'null')}catch(e){}if(!o||!CLOUD.admin||!CLOUD.plLoaded)return;try{sessionStorage.removeItem('cm_novo')}catch(e){}\n"
" const SYS=['catalogo','guia','agenda','caja','pulpito','iglesia'];const sys=SYS.includes(o.sys)?o.sys:'catalogo';const lp=String(o.lp||'').replace(/\\D/g,'');const tr=Math.max(0,Math.min(120,parseInt(o.trial,10)||0));\n"
" ui.view='platform';history.replaceState(null,'',location.pathname+'#plataforma');render();\n"
" if(sys==='catalogo'){acts.newshop();Object.assign(ui.ns,{name:o.name||'',wa:String(o.wa||'').replace(/\\D/g,''),city:o.city||ui.ns.city,...(lp?{lp}:{}),...(tr?{trial:tr}:{})});newShopSheet()}\n"
" else{acts.newclient();ui.nc.sys=sys;ui.nc.plan=(plansFor(sys)[0]||{}).id||'';Object.assign(ui.nc,{name:o.name||'',city:o.city||ui.nc.city,contact:o.contact||String(o.wa||''),...(lp?{lp}:{}),...(tr?{trial:tr,paid:false}:{})});newClientSheet()}\n"
" toast(lang==='pt'?'Cadastro vindo do Painel: confira e toque em Registrar':'Registro desde el Panel: revisá y tocá Registrar')}\n")
R=[
 ("function viewFromHash", FN+"function viewFromHash", 1),
 ("CLOUD.plLoaded=true;if(seedSysPlans())setTimeout(savePL,500);", "CLOUD.plLoaded=true;if(seedSysPlans())setTimeout(savePL,500);setTimeout(()=>{try{cmPrefill()}catch(e){console.warn('cm',e)}},1200);", 1),
]
bad=0
for f in FILES:
    s=open(f,encoding='utf-8').read()
    if 'function cmPrefill(' in s: print(f,'já aplicado'); continue
    for a,b,n in R:
        if s.count(a)!=n: print(f,'ERRO',s.count(a),a[:50]); bad+=1; break
        s=s.replace(a,b)
    else: open(f,'w',encoding='utf-8').write(s); print(f,'ok')
sys.exit(1 if bad else 0)
