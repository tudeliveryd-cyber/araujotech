# Catálogo suspenso: mostra "Catálogo hecho con [logo Vitrix]" embaixo do aviso (02/12). Aplica em todas as cópias.
import glob,sys
FILES=sorted(set(f for f in glob.glob('**/*.html',recursive=True) if 'function suspendedHTML()' in open(f,encoding='utf-8').read()))
VX='https://araujotechsistemas.com/img/vitrix/vitrix-nombre.webp'
R=[
 ("suspended_cat_sub:'Este estabelecimento está com a assinatura suspensa. Volte mais tarde.'","suspended_cat_sub:'Este estabelecimento está com a assinatura suspensa. Volte mais tarde.',susp_by:'Catálogo feito com'"),
 ("suspended_cat_sub:'Este local tiene la suscripción suspendida. Volvé más tarde.'","suspended_cat_sub:'Este local tiene la suscripción suspendida. Volvé más tarde.',susp_by:'Catálogo hecho con'"),
 ("<h1>${t('suspended_cat')}</h1><p>${t('suspended_cat_sub')}</p></div></div>`}",
  "<h1>${t('suspended_cat')}</h1><p>${t('suspended_cat_sub')}</p><a class=\"susp-vx\" href=\"https://araujotechsistemas.com/vitrix/\" target=\"_blank\" rel=\"noopener\"><span>${t('susp_by')}</span><img src=\""+VX+"\" alt=\"Vitrix\" width=\"140\" height=\"44\" loading=\"lazy\"></a></div></div>`}"),
 (".susp-wrap p{margin:0;opacity:.7}",".susp-wrap p{margin:0;opacity:.7}\n.susp-vx{margin-top:28px;padding-top:20px;border-top:1px solid rgba(127,127,127,.25);align-self:stretch;display:flex;flex-direction:column;align-items:center;gap:8px;color:inherit;text-decoration:none;font-size:12px;letter-spacing:.02em}\n.susp-vx span{opacity:.6}\n.susp-vx img{width:140px;height:auto;display:block;background:#fff;border-radius:10px;padding:6px 10px;box-sizing:content-box}"),
]
bad=0
for f in FILES:
    s=open(f,encoding='utf-8').read()
    if 'susp_by:' in s: print(f,'já aplicado'); continue
    for a,b in R:
        if s.count(a)!=1: print(f,'ERRO',s.count(a),a[:50]); bad+=1; break
        s=s.replace(a,b)
    else: open(f,'w',encoding='utf-8').write(s)
print(len(FILES),'arquivos;',bad,'erros'); sys.exit(1 if bad else 0)
