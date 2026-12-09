// Gera img/guia/divulgacao/catalogo.json (biblioteca da Central do Vendedor) a partir da Central de Divulgação pública
// (guia/divulgacao/central.php) e dos arquivos em img/guia/divulgacao/. Só material público (sem preços).
// Uso: node tools/equipe_catalogo.js   (rodar de novo quando a Central pública ganhar artes novas)
// Materiais novos do dia a dia NÃO precisam disto: o administrador sobe pela própria Central do Vendedor (aba Divulgação).
const fs=require('fs'),path=require('path'),vm=require('vm');
const R=path.join(__dirname,'..','araujo-tech-site');const IMG=path.join(R,'img/guia/divulgacao');
const src=fs.readFileSync(path.join(R,'guia/divulgacao/central.php'),'utf8');
const grab=n=>{const i=src.indexOf('\nconst '+n+'=');if(i<0)throw n;const j=src.indexOf('\nconst ',i+5),k=src.indexOf('\n/*',i+5),e=Math.min(j<0?1e9:j,k<0?1e9:k);return src.slice(i,e).replace('const '+n+'=','X.'+n+'=')};
const X={};vm.runInNewContext(['FM','AR','ALLF','AP','SLUG','FN','TX','TXC'].map(grab).join('\n'),{X,t:(a,b)=>a,UI:'pt',A:'/img/guia/divulgacao/',SITE:'https://guiadesantarita.com',CENTRAL:'https://guiadesantarita.com/divulgacao/',GRUPO:'https://chat.whatsapp.com/KRi7StAO4sRIJ6szXvZvpq',WA:'595982086171',GRUPO2:'https://chat.whatsapp.com/LHA5SDxsDEEAcynJYgRyvS',GRUPO2S:'https://guiadesantarita.com/empleos'});
const has=f=>fs.existsSync(path.join(IMG,f)), A='/img/guia/divulgacao/';
const cat=id=>/^(c-|cx-)/.test(id)?'conecta':/^p-/.test(id)?'parceria':/^w-/.test(id)?'guia':'guia';
const apCat={grupo:'guia','parceria-guia':'parceria','parceria-conecta':'parceria',empresarios:'guia','guia-tudo':'guia','guia-cara-nova':'guia','guia-celular':'guia',empresas:'guia',cena:'guia','boas-vindas':'guia',pdg:'guia',braz:'guia'};
const arts=[];
for(const id in X.AR){const a=X.AR[id];const f=[];X.ALLF.forEach(fm=>['pt','es'].forEach(l=>{const fn=id+'-'+fm+'-'+l+'.jpg';if(has(fn))f.push([fm,l,A+fn,has('pv/'+id+'-'+fm+'-'+l+'.webp')?A+'pv/'+id+'-'+fm+'-'+l+'.webp':A+fn,(X.SLUG[id]||id)+'-'+X.FN[fm]+'-'+l+'.jpg'])}));
 if(f.length)arts.push({k:id,c:cat(id),n:[a[0],a[1]],d:[a[2]||'',a[3]||''],f})}
for(const id in X.AP){const a=X.AP[id];const f=[];for(const fm in a.f)a.f[fm].forEach(l=>{const fn='aprovados/'+id+'-'+fm+'-'+l+'.jpg';if(has(fn))f.push([fm,l,A+fn,has('pv/ap-'+id+'-'+fm+'-'+l+'.webp')?A+'pv/ap-'+id+'-'+fm+'-'+l+'.webp':A+fn,'guia-'+id+'-'+X.FN[fm]+'-'+l+'.jpg'])});
 if(f.length)arts.push({k:'ap:'+id,c:apCat[id]||'guia',n:a.n,d:['Arte já aprovada e publicada','Arte ya aprobada y publicada'],f,ap:1})}
const ls=d=>fs.existsSync(path.join(IMG,d))?fs.readdirSync(path.join(IMG,d)).sort():[];
const nice=s=>s.replace(/\.(jpg|png|svg|pdf|mp4)$/,'').replace(/-(pt|es)$/,'').replace(/-/g,' ').replace(/^./,c=>c.toUpperCase());
const lang=s=>(/-(pt|es)\.\w+$/.exec(s)||[])[1]||'';
const LN={'guia-santa-rita-logo-cor':'Guia de Santa Rita · colorido','guia-santa-rita-logo-branco':'Guia de Santa Rita · branco (fundo escuro)','conecta-santa-rita-logo-completo':'Conecta Santa Rita · completo','conecta-santa-rita-logo-transparente':'Conecta Santa Rita · marca','conecta-empleos-oportunidades-logo-transparente':'Conecta Empleos y Oportunidades · transparente','conecta-empleos-oportunidades-logo-fundo-branco':'Conecta Empleos y Oportunidades · fundo branco','parceria-guia-conecta-logo-transparente':'Parceria Guia + Conecta · transparente','parceria-guia-conecta-logo-fundo-branco':'Parceria Guia + Conecta · fundo branco','parceria-guia-conecta-logo-fundo-roxo':'Parceria Guia + Conecta · fundo roxo'};
const logos=Object.keys(LN).filter(k=>has('marca/'+k+'.png')).map(k=>({n:LN[k],u:A+'marca/'+k+'.png',dark:/logo-branco$|fundo-roxo$/.test(k)?1:0,c:/^conecta/.test(k)?'conecta':/^parceria/.test(k)?'parceria':'guia'}));
const files=(d,re)=>ls(d).filter(f=>re.test(f)).map(f=>({n:nice(f),l:lang(f),u:A+(d?d+'/':'')+f,c:/conecta/.test(f)?'conecta':/parceria/.test(f)?'parceria':'guia'}));
const out={v:new Date().toISOString().slice(0,10),fm:X.FM,arts,logos,
 redes:files('redes',/\.(jpg|png)$/),impr:files('impressao',/\.jpg$/),qr:files('qr',/\.png$/),
 docs:files('',/\.pdf$/),videos:files('',/\.mp4$/),app:files('app',/\.(jpg|png)$/),
 tx:X.TX.map(x=>({n:[x.k,x.e],c:x.c||'',pt:x.pt,es:x.es})).filter(x=>x.c!=='v'),txc:Object.fromEntries(Object.entries(X.TXC).map(([k,v])=>[k==='undefined'?'':k,v]))};
fs.writeFileSync(path.join(IMG,'catalogo.json'),JSON.stringify(out));
console.log('artes',arts.length,'arquivos',arts.reduce((a,x)=>a+x.f.length,0),'logos',logos.length,'redes',out.redes.length,'textos',out.tx.length,'videos',out.videos.length,'docs',out.docs.length,'kb',Math.round(fs.statSync(path.join(IMG,'catalogo.json')).size/1024));
