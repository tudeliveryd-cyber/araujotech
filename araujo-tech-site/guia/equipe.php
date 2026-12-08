<?php
@ini_set('display_errors', '0'); error_reporting(0);
// 08/12: Central da Equipe (guiadesantarita.com/equipe). Área privada do dono e do sócio, com SENHA.
// - A senha NÃO está no repositório: aqui só o sha256 dela ($H). O servidor confere a senha e dá um cookie assinado
//   (HttpOnly, 30 dias) com uma chave aleatória guardada só no servidor. Limite de 8 tentativas erradas por 15 min por IP.
// - O conteúdo interno (respostas com preços, artes de venda) fica criptografado em /img/guia/divulgacao/equipe.enc.json
//   (AES-GCM, chave tirada da senha) e só abre no navegador de quem sabe a senha. Gerar: tools/equipe_cripto.py.
// - Trocar a senha: rodar o equipe_cripto.py com a senha nova e colocar o sha256 dela em $H.
$H = 'ebb17c1889a1d8cfab321f9e34a02616aaa01db636d3fb03bbab11e6c9a04074';
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: private, no-store'); header('Referrer-Policy: no-referrer'); header('X-Frame-Options: DENY');
$tmp = sys_get_temp_dir();
$kf = $tmp . '/gsr_eq_key.txt'; $key = @file_get_contents($kf);
if (!is_string($key) || strlen($key) < 32) { $key = bin2hex(random_bytes(32)); @file_put_contents($kf, $key); @chmod($kf, 0600); }
$sign = function ($exp) use ($key, $H) { return hash_hmac('sha256', $exp . '|' . $H, $key); };
$valid = function () use ($sign) { $c = (string)($_COOKIE['gsr_eq'] ?? ''); if (!preg_match('/^(\d{10})\.([a-f0-9]{64})$/', $c, $m)) return false; return (int)$m[1] > time() && hash_equals($sign($m[1]), $m[2]); };
$setc = function ($v, $exp) { setcookie('gsr_eq', $v, ['expires' => $exp, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']); };
if (($_GET['sair'] ?? '') === '1') { $setc('', time() - 3600); header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'), true, 302); exit; }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  header('Content-Type: application/json; charset=utf-8');
  $ip = preg_replace('/[^0-9a-f:.]/i', '', (string)($_SERVER['REMOTE_ADDR'] ?? 'x'));
  $rf = $tmp . '/gsr_eq_rl_' . md5($ip) . '.json'; $now = time();
  $rl = json_decode((string)@file_get_contents($rf), true); $rl = array_values(array_filter(is_array($rl) ? $rl : [], function ($t) use ($now) { return $t > $now - 900; }));
  if (count($rl) >= 8) { http_response_code(429); echo '{"ok":0,"e":"tentativas"}'; exit; }
  $p = (string)(json_decode((string)file_get_contents('php://input'), true)['p'] ?? '');
  if ($p !== '' && hash_equals($H, hash('sha256', $p))) { $exp = $now + 30 * 86400; $setc($exp . '.' . $sign((string)$exp), $exp); @unlink($rf); echo '{"ok":1}'; exit; }
  $rl[] = $now; @file_put_contents($rf, json_encode($rl)); usleep(400000); http_response_code(403); echo '{"ok":0,"e":"senha"}'; exit;
}
$ok = $valid();
header('Content-Type: text/html; charset=utf-8');
?><!doctype html><html lang="pt"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#24093F">
<title>Central da Equipe · Guia + Conecta</title>
<link rel="icon" href="/guia/icon-192.png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Red+Hat+Display:wght@500;700;900&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--p:#7A12C4;--night:#24093F;--y:#FFC21A;--g:#1FAF54;--bg:#F7F3FC;--line:#E7DDF3;--muted:#6B5C80;--d:"Red Hat Display",system-ui,sans-serif}
html,body{background:var(--bg)}body{font-family:var(--d);color:var(--night);padding-bottom:calc(76px + env(safe-area-inset-bottom));-webkit-tap-highlight-color:transparent}
button,input,select,textarea{font:inherit;color:inherit}
.hd{background:var(--night);color:#fff;padding:14px 16px 12px;position:sticky;top:0;z-index:20;display:flex;align-items:center;gap:10px}
.hd img{height:34px}.hd .x{color:var(--y);font-weight:900}.hd .chip{background:#fff;border-radius:10px;padding:3px 6px;display:flex}.hd .chip img{height:28px}
.hd h1{font-size:15px;font-weight:900;line-height:1.1;margin-left:auto;text-align:right}.hd h1 small{display:block;font-weight:500;color:#D9C8F0;font-size:12px}
.lg{display:flex;background:rgba(255,255,255,.12);border-radius:999px;padding:3px}.lg button{border:0;background:none;color:#fff;font-weight:900;font-size:13px;padding:6px 10px;border-radius:999px}.lg button[aria-pressed=true]{background:var(--y);color:var(--night)}
main{max-width:860px;margin:0 auto;padding:16px}
.tab{display:none}.tab.on{display:block}
h2{font-size:24px;font-weight:900;line-height:1.1;margin:4px 0 4px}h3{font-size:17px;font-weight:900;margin:18px 0 10px}
.sub{color:var(--muted);font-size:14.5px;margin-bottom:12px}
.box{background:#fff;border:1px solid var(--line);border-radius:18px;padding:14px;margin-bottom:12px}
.row{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
.btn{border:0;border-radius:12px;padding:11px 14px;font-weight:900;font-size:15px;display:inline-flex;align-items:center;justify-content:center;gap:7px;cursor:pointer;text-decoration:none;background:#F1E8FB;color:var(--p)}
.btn.p{background:var(--p);color:#fff}.btn.g{background:var(--g);color:#fff}.btn.y{background:var(--y);color:var(--night)}.btn.s{padding:8px 11px;font-size:13.5px}.btn.f{flex:1}
.btn svg{width:18px;height:18px;flex:none}
.day{background:linear-gradient(135deg,#3A0A6A,#7A12C4);color:#fff;border-radius:20px;padding:18px;margin-bottom:12px}
.day small{color:var(--y);font-weight:900;letter-spacing:.04em;font-size:12.5px;text-transform:uppercase}.day h2{color:#fff;margin-top:4px}.day p{color:#E9DDF8;font-size:14.5px;margin-top:6px}
.arts{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}
.art{background:#fff;border:1px solid var(--line);border-radius:16px;padding:10px;display:flex;flex-direction:column;gap:8px}
.art img{width:100%;aspect-ratio:9/16;object-fit:cover;border-radius:10px;background:#EEE6F8}
.art b{font-size:14px;line-height:1.2}.art .row{margin-top:0}
.tx pre{white-space:pre-wrap;font-family:inherit;font-size:14.5px;line-height:1.45;background:#FBF9FE;border-radius:12px;padding:12px;border:1px solid var(--line);max-height:260px;overflow:auto}
.tx header{display:flex;align-items:center;gap:8px;margin-bottom:8px}.tx header b{font-size:15.5px;flex:1}
.tag{font-size:11.5px;font-weight:900;border-radius:999px;padding:3px 8px;background:#F1E8FB;color:var(--p)}
.done{background:#E7F8EE;color:#0E7A3B}
.chips{display:flex;gap:8px;overflow-x:auto;padding-bottom:4px;scrollbar-width:none}.chips::-webkit-scrollbar{display:none}
.chips button{flex:none;border:1px solid var(--line);background:#fff;border-radius:999px;padding:9px 13px;font-weight:900;font-size:14px;cursor:pointer}
.chips button[aria-pressed=true]{background:var(--p);color:#fff;border-color:var(--p)}
.seg{display:flex;gap:6px;margin-top:10px;flex-wrap:wrap}.seg button{border:1px solid var(--line);background:#fff;border-radius:10px;padding:8px 11px;font-weight:700;font-size:13.5px}.seg button[aria-pressed=true]{background:var(--night);color:#fff;border-color:var(--night)}
.q{width:100%;border:1px solid var(--line);border-radius:12px;padding:11px 12px;background:#fff;font-size:16px}
.bl{max-height:320px;overflow:auto;border:1px solid var(--line);border-radius:14px;background:#fff;margin-top:8px}
.bl label{display:flex;align-items:center;gap:10px;padding:9px 12px;border-bottom:1px solid #F1EBF8;font-size:14.5px;cursor:pointer}
.bl label:last-child{border:0}.bl img,.bl i{width:34px;height:34px;border-radius:8px;object-fit:contain;background:#F6F1FB;flex:none;display:grid;place-items:center;font-style:normal;font-weight:900;color:var(--p)}
.bl span{flex:1;line-height:1.2}.bl small{display:block;color:var(--muted);font-size:12px}
.bl input{width:20px;height:20px;accent-color:var(--p);flex:none}
.cv{display:flex;justify-content:center;background:repeating-conic-gradient(#EFE7F8 0 25%,#fff 0 50%) 0 0/20px 20px;border-radius:16px;padding:12px;margin-top:12px}
.cv canvas{width:100%;max-width:340px;height:auto;border-radius:10px;box-shadow:0 8px 24px -12px rgba(36,9,63,.5)}
.nav{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid var(--line);display:flex;z-index:30;padding-bottom:env(safe-area-inset-bottom)}
.nav button{flex:1;border:0;background:none;padding:9px 2px 8px;display:flex;flex-direction:column;align-items:center;gap:3px;font-size:11.5px;font-weight:900;color:var(--muted);cursor:pointer}
.nav button svg{width:23px;height:23px}.nav button[aria-current=true]{color:var(--p)}
.grp{background:linear-gradient(135deg,#0E5E33,#14894A 60%,#25D366);color:#fff;border-radius:20px;padding:16px;margin-bottom:12px;display:grid;grid-template-columns:1fr 96px;gap:12px;align-items:center}
.grp.cx{background:linear-gradient(135deg,#3A0A6A,#7A12C4 60%,#25D366)}
.grp h3{margin:0;font-size:18px;color:#fff}.grp p{font-size:13.5px;color:#E6FFF0;margin-top:4px}.grp .qr{background:#fff;border-radius:12px;padding:6px}.grp .qr img{width:100%;display:block}
.grp .btn{background:#fff;color:#0E5E33}.grp .btn.t{background:rgba(255,255,255,.18);color:#fff}
.lk a{display:flex;align-items:center;gap:10px;padding:12px;border-bottom:1px solid #F1EBF8;text-decoration:none;color:var(--night);font-weight:700}.lk a:last-child{border:0}.lk a span{color:var(--muted);font-weight:500;font-size:13px;display:block}
.hist li{list-style:none;padding:10px 0;border-bottom:1px solid #F1EBF8;font-size:14px}.hist li small{color:var(--muted);display:block}
.empty{color:var(--muted);text-align:center;padding:18px;font-size:14px}
#toast{position:fixed;left:50%;bottom:92px;transform:translate(-50%,20px);background:var(--night);color:#fff;padding:11px 16px;border-radius:12px;font-weight:700;font-size:14px;opacity:0;transition:.2s;pointer-events:none;z-index:50;max-width:90vw;text-align:center}
#toast.on{opacity:1;transform:translate(-50%,0)}
.note{font-size:13px;color:var(--muted);margin-top:8px}
@media (min-width:700px){.arts{grid-template-columns:repeat(3,1fr)}}
.login{min-height:100vh;display:grid;place-items:center;padding:24px;background:radial-gradient(80% 60% at 50% 30%,#8A2BE2 0,transparent 70%),linear-gradient(#3A0A6A,#1C0532)}
.login form{background:#fff;border-radius:24px;padding:26px 22px;width:100%;max-width:380px;text-align:center;box-shadow:0 30px 60px -20px rgba(0,0,0,.6)}
.login img{height:64px;margin-bottom:10px}.login h1{font-size:22px;font-weight:900}.login p{color:var(--muted);font-size:14px;margin:6px 0 16px}
.login input{width:100%;border:1.5px solid var(--line);border-radius:14px;padding:14px;font-size:17px;text-align:center;margin-bottom:10px}
.login .err{color:#C0262D;font-weight:700;font-size:14px;min-height:20px;margin-bottom:6px}
</style></head><body>
<?php if (!$ok) { ?>
<div class="login"><form id="lf" autocomplete="on">
<img src="/img/guia/divulgacao/marca/guia-santa-rita-logo-cor.png" alt="Guia de Santa Rita">
<h1>Central da Equipe</h1><p>Área privada da Guia e do Conecta. Digite a senha da equipe.<br><small>Área privada · Área privada del equipo</small></p>
<input type="text" name="username" value="equipe" autocomplete="username" hidden>
<input id="pw" type="password" autocomplete="current-password" placeholder="Senha" required>
<div class="err" id="er"></div>
<button class="btn p" style="width:100%;padding:14px" id="bt">Entrar</button>
</form></div>
<script>
const f=document.getElementById('lf'),er=document.getElementById('er'),bt=document.getElementById('bt'),pw=document.getElementById('pw');
async function go(p,auto){bt.disabled=true;bt.textContent='Entrando…';try{const r=await fetch(location.pathname,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({p}),credentials:'same-origin'});const j=await r.json().catch(()=>({}));
 if(j.ok){try{localStorage.setItem('eqP',p)}catch(e){}location.replace(location.pathname+location.hash);return}
 if(!auto)er.textContent=j.e==='tentativas'?'Muitas tentativas. Espere 15 minutos.':'Senha incorreta.';try{localStorage.removeItem('eqP')}catch(e){}}catch(e){er.textContent='Sem conexão. Tente de novo.'}bt.disabled=false;bt.textContent='Entrar'}
f.onsubmit=e=>{e.preventDefault();go(pw.value.trim())};
try{const p=localStorage.getItem('eqP');if(p)go(p,1)}catch(e){}
</script></body></html>
<?php exit; } ?>
<header class="hd"><img src="/img/guia/divulgacao/marca/guia-santa-rita-logo-branco.png" alt="Guia"><span class="x">+</span><span class="chip"><img src="/img/guia/divulgacao/marca/conecta-santa-rita-logo-transparente.png" alt="Conecta"></span>
<h1>Central da Equipe<small id="hdD"></small></h1></header>
<main>
<section class="tab on" id="t-hoje"></section>
<section class="tab" id="t-arte"></section>
<section class="tab" id="t-resp"></section>
<section class="tab" id="t-grp"></section>
<section class="tab" id="t-mais"></section>
</main>
<nav class="nav" id="nav"></nav>
<div id="toast"></div>
<script>
'use strict';
const A='/img/guia/divulgacao/', SITE='guiadesantarita.com';
const G1='https://chat.whatsapp.com/KRi7StAO4sRIJ6szXvZvpq', G2='https://chat.whatsapp.com/LHA5SDxsDEEAcynJYgRyvS';
const $=s=>document.querySelector(s), el=(t,c,h)=>{const e=document.createElement(t);if(c)e.className=c;if(h!=null)e.innerHTML=h;return e};
const I={wa:'<path fill="currentColor" stroke="none" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.2 13.9c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.5-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.4.6-.4.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.4 2.4 1.5.3.1.5.1.6-.1l.9-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.1.1.6-.1 1.2z"/>',
cp:'<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a1 1 0 0 1 1-1h10"/>',dl:'<path d="M12 4v11m0 0l-4.5-4.5M12 15l4.5-4.5M5 20h14"/>',sh:'<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M8.2 10.8l7.6-3.6M8.2 13.2l7.6 3.6"/>',
ok:'<path d="M5 12.5l4.5 4.5L19 7.5"/>',sun:'<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
img:'<rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',msg:'<path d="M4 5h16v11H8l-4 4z"/><path d="M8 9h8M8 12h5"/>',grp:'<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17.5" cy="9" r="2.5"/><path d="M16 14.2A5 5 0 0 1 21.5 19"/>',
more:'<circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/>',lnk:'<path d="M10 14a4.5 4.5 0 0 0 6.4 0l3-3a4.5 4.5 0 0 0-6.4-6.4l-1 1"/><path d="M14 10a4.5 4.5 0 0 0-6.4 0l-3 3a4.5 4.5 0 0 0 6.4 6.4l1-1"/>'};
const ic=k=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'+I[k]+'</svg>';
let L=(()=>{try{return localStorage.getItem('eqL')||'pt'}catch(e){return 'pt'}})();
const toast=m=>{const t=$('#toast');t.textContent=m;t.classList.add('on');clearTimeout(t._t);t._t=setTimeout(()=>t.classList.remove('on'),2200)};

/* ---------- cópia que funciona no iPhone ---------- */
function copySync(s){const a=document.createElement('textarea');a.value=s;a.setAttribute('readonly','');a.contentEditable='true';a.style.cssText='position:fixed;top:0;left:0;width:1px;height:1px;opacity:0;font-size:16px;border:0;padding:0';document.body.append(a);
 const r=document.createRange();r.selectNodeContents(a);const sel=getSelection();sel.removeAllRanges();sel.addRange(r);a.focus({preventScroll:true});a.setSelectionRange(0,s.length);let ok=false;try{ok=document.execCommand('copy')}catch(e){}a.remove();sel.removeAllRanges();return ok}
function copy(s,pre){if(copySync(s))return toast('Texto copiado ✓');
 if(navigator.clipboard&&navigator.clipboard.writeText)navigator.clipboard.writeText(s).then(()=>toast('Texto copiado ✓'),()=>sel(pre));else sel(pre)}
function sel(pre){if(pre){const r=document.createRange();r.selectNodeContents(pre);const s=getSelection();s.removeAllRanges();s.addRange(r)}toast('Texto selecionado: toque e segure para copiar')}
const waSend=s=>open('https://wa.me/?text='+encodeURIComponent(s),'_blank');

/* ---------- histórico (neste aparelho) ---------- */
const HK='eqHist';
const hist=()=>{try{return JSON.parse(localStorage.getItem(HK)||'[]')}catch(e){return []}};
function logH(what,ch){const h=hist();h.unshift({d:new Date().toISOString(),w:what,c:ch||''});try{localStorage.setItem(HK,JSON.stringify(h.slice(0,300)))}catch(e){}if(cur==='mais')renderMais()}
const todayKey=()=>new Date().toISOString().slice(0,10);
const postedToday=w=>hist().some(x=>x.d.slice(0,10)===todayKey()&&x.w===w);

/* ---------- caixa de texto pronta ---------- */
function txBox(title,text,tag,logName){const b=el('div','box tx');b.innerHTML='<header><b></b>'+(tag?'<span class="tag">'+tag+'</span>':'')+'</header><pre></pre><div class="row"><button class="btn p f" data-c>'+ic('cp')+'Copiar</button><button class="btn g f" data-w>'+ic('wa')+'WhatsApp</button></div>';
 b.querySelector('b').textContent=title;const pre=b.querySelector('pre');pre.textContent=text;
 b.querySelector('[data-c]').onclick=()=>{copy(text,pre);if(logName)logH(logName,'copiado')};
 b.querySelector('[data-w]').onclick=()=>{waSend(text);if(logName)logH(logName,'WhatsApp')};return b}

/* ---------- compartilhar arquivo ---------- */
async function shareUrl(url,name,title){try{const r=await fetch(url);const bl=await r.blob();const f=new File([bl],name,{type:bl.type});if(navigator.canShare&&navigator.canShare({files:[f]})){await navigator.share({files:[f],title});return true}}catch(e){if(e&&e.name==='AbortError')return false}
 dlUrl(url,name);toast('Arquivo baixado. Envie pelo app que quiser.');return true}
function dlUrl(url,name){const a=document.createElement('a');a.href=url;a.download=name;document.body.append(a);a.click();a.remove()}

/* ===================== HOJE ===================== */
const DN={pt:['Domingo','Segunda','Terça','Quarta','Quinta','Sexta','Sábado'],es:['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado']};
const MN=['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
const NAMES={'g-inst':'Apresentação da Guia','g-serv':'Serviços e negócios','g-idiomas':'Uma Guia, dois idiomas','cx-grupo':'Grupo de vagas','cx-emp':'Conecta: Empregos','cx-g-busco':'Procurando emprego?','cx-opo':'Conecta: Oportunidades','g-com':'Para comerciantes','g-anuncie':'Anuncie na Guia','g-ben':'Benefícios','g-vitrix':'Catálogo Vitrix','g-topo':'Destacado em primeiro','g-comer':'Onde comer agora?','g-aberto':'Aberto agora','g-td':'Tu Delivery','cx-eve':'Conecta: Eventos','cx-agenda':'Agenda de Santa Rita','w-grupo':'Grupo Mercado & Negócios','cx-venda':'Vendendo algo?','cx-cla':'Conecta: Classificados','p-uniao':'Guia + Conecta','g-chega':'Para quem chega','g-util':'Santa Rita útil','cx-com':'Conecta: Comunidade','g-insta':'Siga a Guia','cx-insta':'Siga o Conecta','g-indique':'Indique um negócio'};
const DAYS=[
 {t:'Comunidade e parceria',d:'Mostre a Guia e o Conecta como parte da cidade.',a:['p-uniao','g-chega','g-util','cx-com','g-insta'],
  pt:{g:`Bom domingo, Santa Rita! ☀️\nPrecisa de farmácia de plantão, emergência ou um telefone útil? Está tudo na Guia 👉 guiadesantarita.com\nChegou agora na cidade? Veja o passo a passo 👉 guiadesantarita.com/llegar`,s:`☀️ Domingo em Santa Rita: farmácia de plantão, emergências e telefones úteis na Guia 👉 guiadesantarita.com`,i:`A Guia de Santa Rita e o Conecta Santa Rita, juntos pela nossa cidade 💜\n\n🏪 Negócios, serviços e telefones úteis na Guia\n🤝 Vagas, eventos, classificados e avisos no Conecta\n\n👉 guiadesantarita.com\n#SantaRita #AltoParana #GuiaDeSantaRita #ConectaSantaRita`},
  es:{g:`¡Buen domingo, Santa Rita! ☀️\n¿Necesitás farmacia de turno, emergencias o un teléfono útil? Está todo en la Guía 👉 guiadesantarita.com\n¿Recién llegaste a la ciudad? Mirá el paso a paso 👉 guiadesantarita.com/llegar`,s:`☀️ Domingo en Santa Rita: farmacia de turno, emergencias y teléfonos útiles en la Guía 👉 guiadesantarita.com`,i:`La Guía de Santa Rita y Conecta Santa Rita, juntos por nuestra ciudad 💜\n\n🏪 Negocios, servicios y teléfonos útiles en la Guía\n🤝 Empleos, eventos, clasificados y avisos en Conecta\n\n👉 guiadesantarita.com\n#SantaRita #AltoParana #GuiaDeSantaRita #ConectaSantaRita`}},
 {t:'Vitrine da semana',d:'Comece a semana mostrando os negócios da Guia. Gere a arte ao vivo com os recomendados.',a:['g-inst','g-serv','g-idiomas','g-indique'],live:'rec',
  pt:{g:`Bom dia, Santa Rita! 💜 Começou a semana.\nProcurando comida, serviço, loja ou farmácia? Na Guia você acha e fala direto no WhatsApp 👉 guiadesantarita.com`,s:`🏪 Toda Santa Rita na palma da mão. Procure, veja quem está aberto e chame no WhatsApp 👉 guiadesantarita.com`,i:`Começou a semana! 💜\nNa Guia de Santa Rita você encontra comércios, serviços, gastronomia e saúde da cidade, com contato direto pelo WhatsApp. Em português e espanhol.\n\n👉 guiadesantarita.com\n#SantaRita #ComercioLocal #GuiaDeSantaRita`},
  es:{g:`¡Buen día, Santa Rita! 💜 Arrancó la semana.\n¿Buscás comida, un servicio, una tienda o una farmacia? En la Guía lo encontrás y escribís directo por WhatsApp 👉 guiadesantarita.com`,s:`🏪 Toda Santa Rita en la palma de tu mano. Buscá, mirá quién está abierto y escribí por WhatsApp 👉 guiadesantarita.com`,i:`¡Arrancó la semana! 💜\nEn la Guía de Santa Rita encontrás comercios, servicios, gastronomía y salud de la ciudad, con contacto directo por WhatsApp. En español y portugués.\n\n👉 guiadesantarita.com\n#SantaRita #ComercioLocal #GuiaDeSantaRita`}},
 {t:'Empregos e oportunidades',d:'Dia de divulgar o grupo de vagas e o Conecta.',a:['cx-grupo','cx-g-busco','cx-emp','cx-opo','cx-insta'],
  pt:{g:`💼 Procurando emprego ou contratando em Santa Rita?\nEntre no grupo de vagas Conecta Santa Rita | Empleos y Oportunidades 👉 guiadesantarita.com/empleos\nPublicar vaga no Conecta é grátis 👉 guiadesantarita.com/conecta`,s:`💼 Vagas novas em Santa Rita todo dia. Entre no grupo 👉 guiadesantarita.com/empleos`,i:`💼 Sua próxima vaga pode estar aqui.\n\nNo grupo Conecta Santa Rita | Empleos y Oportunidades chegam vagas, cursos e oportunidades da cidade direto no seu WhatsApp. Empresas publicam grátis.\n\n👉 guiadesantarita.com/empleos\n#VagasSantaRita #EmpregoSantaRita #ConectaSantaRita`},
  es:{g:`💼 ¿Buscás trabajo o estás contratando en Santa Rita?\nEntrá al grupo de empleos Conecta Santa Rita | Empleos y Oportunidades 👉 guiadesantarita.com/empleos\nPublicar una vacante en Conecta es gratis 👉 guiadesantarita.com/conecta`,s:`💼 Empleos nuevos en Santa Rita todos los días. Entrá al grupo 👉 guiadesantarita.com/empleos`,i:`💼 Tu próximo empleo puede estar acá.\n\nEn el grupo Conecta Santa Rita | Empleos y Oportunidades llegan empleos, cursos y oportunidades de la ciudad directo a tu WhatsApp. Las empresas publican gratis.\n\n👉 guiadesantarita.com/empleos\n#EmpleosSantaRita #ConectaSantaRita`}},
 {t:'Para comerciantes',d:'Convide negócios para entrar e aparecer mais na Guia.',a:['g-com','g-anuncie','g-ben','g-vitrix','g-topo'],
  pt:{g:`📣 Tem um negócio em Santa Rita?\nApareça na Guia para quem procura na cidade, com botão direto para o seu WhatsApp e link próprio para o Instagram.\nFale com a gente 👉 wa.me/595982086171`,s:`📣 Seu negócio visto por toda Santa Rita. Fale com a Guia 👉 wa.me/595982086171`,i:`📣 Seu negócio na vitrine de Santa Rita.\n\nNa Guia, quem procura encontra o seu negócio, vê se está aberto e fala direto no seu WhatsApp. Você ainda ganha um link próprio para a bio do Instagram.\n\nPlanos 👉 guiadesantarita.com/anunciar\nWhatsApp 0982 086 171\n#ComercioLocal #SantaRita #GuiaDeSantaRita`},
  es:{g:`📣 ¿Tenés un negocio en Santa Rita?\nAparecé en la Guía para quien busca en la ciudad, con botón directo a tu WhatsApp y link propio para el Instagram.\nHablá con nosotros 👉 wa.me/595982086171`,s:`📣 Tu negocio visto por toda Santa Rita. Hablá con la Guía 👉 wa.me/595982086171`,i:`📣 Tu negocio en la vidriera de Santa Rita.\n\nEn la Guía, quien busca encuentra tu negocio, ve si estás abierto y te escribe directo al WhatsApp. Además tenés un link propio para la bio del Instagram.\n\nPlanes 👉 guiadesantarita.com/anunciar\nWhatsApp 0982 086 171\n#ComercioLocal #SantaRita #GuiaDeSantaRita`}},
 {t:'Onde comer',d:'À tarde, gere a arte ao vivo "Janta hoje" com quem abre à noite.',a:['g-comer','g-aberto','g-td'],live:'jan',
  pt:{g:`🍽️ O que vamos jantar hoje?\nNa Guia você vê quem está aberto agora, por horário: almoço, lanche e janta 👉 guiadesantarita.com\nPrefere em casa? Tu Delivery 👉 0982 086 171`,s:`🍽️ Bateu a fome? Veja quem está aberto agora 👉 guiadesantarita.com`,i:`Bateu a fome? 🍽️\nNa Guia de Santa Rita você vê onde comer agora: café da manhã, almoço, lanche e janta, com quem está aberto neste momento.\n\n👉 guiadesantarita.com\n#OndeComer #SantaRita #GuiaDeSantaRita`},
  es:{g:`🍽️ ¿Qué cenamos hoy?\nEn la Guía ves quién está abierto ahora, por horario: almuerzo, merienda y cena 👉 guiadesantarita.com\n¿Preferís en casa? Tu Delivery 👉 0982 086 171`,s:`🍽️ ¿Con hambre? Mirá quién está abierto ahora 👉 guiadesantarita.com`,i:`¿Con hambre? 🍽️\nEn la Guía de Santa Rita ves dónde comer ahora: desayuno, almuerzo, merienda y cena, con quién está abierto en este momento.\n\n👉 guiadesantarita.com\n#DondeComer #SantaRita #GuiaDeSantaRita`}},
 {t:'Eventos do fim de semana',d:'Mostre a Agenda e convide a divulgar eventos de graça.',a:['cx-agenda','cx-eve'],
  pt:{g:`📅 O que tem para fazer neste fim de semana em Santa Rita?\nVeja a Agenda 👉 guiadesantarita.com/conecta/agenda\nVai organizar um evento? Divulgue grátis no Conecta.`,s:`📅 Fim de semana em Santa Rita: veja a Agenda 👉 guiadesantarita.com/conecta/agenda`,i:`📅 Tudo o que acontece em Santa Rita, num lugar só.\n\nNa Agenda do Conecta você vê os próximos eventos, com filtro por data, bairro e entrada gratuita. Organiza um evento? Divulgue grátis!\n\n👉 guiadesantarita.com/conecta/agenda\n#EventosSantaRita #ConectaSantaRita`},
  es:{g:`📅 ¿Qué hay para hacer este fin de semana en Santa Rita?\nMirá la Agenda 👉 guiadesantarita.com/conecta/agenda\n¿Organizás un evento? Difundilo gratis en Conecta.`,s:`📅 Fin de semana en Santa Rita: mirá la Agenda 👉 guiadesantarita.com/conecta/agenda`,i:`📅 Todo lo que pasa en Santa Rita, en un solo lugar.\n\nEn la Agenda de Conecta ves los próximos eventos, con filtro por fecha, barrio y entrada gratuita. ¿Organizás un evento? ¡Difundilo gratis!\n\n👉 guiadesantarita.com/conecta/agenda\n#EventosSantaRita #ConectaSantaRita`}},
 {t:'Classificados e grupo',d:'Dia de compra e venda: convide para o grupo Mercado & Negócios.',a:['w-grupo','cx-venda','cx-cla'],live:'td',
  pt:{g:`🛍️ Sábado de compra e venda!\nAnuncie o que você vende no grupo Mercado & Negócios (lembre: foto e preço) e também grátis nos Classificados do Conecta 👉 guiadesantarita.com/conecta/classificados`,s:`🛍️ Compra e venda em Santa Rita: entre no grupo 👉 guiadesantarita.com/grupo`,i:`🛍️ Vendendo alguma coisa?\n\nAnuncie grátis nos Classificados do Conecta Santa Rita, com fotos e preço, e entre no grupo Mercado & Negócios.\n\n👉 guiadesantarita.com/grupo\n#ClassificadosSantaRita #SantaRita`},
  es:{g:`🛍️ ¡Sábado de compra y venta!\nOfrecé lo que vendés en el grupo Mercado & Negocios (acordate: foto y precio) y también gratis en los Clasificados de Conecta 👉 guiadesantarita.com/conecta/clasificados`,s:`🛍️ Compra y venta en Santa Rita: entrá al grupo 👉 guiadesantarita.com/grupo`,i:`🛍️ ¿Estás vendiendo algo?\n\nAnunciá gratis en los Clasificados de Conecta Santa Rita, con fotos y precio, y entrá al grupo Mercado & Negocios.\n\n👉 guiadesantarita.com/grupo\n#ClasificadosSantaRita #SantaRita`}}
];
const week=d=>{const t=new Date(Date.UTC(d.getFullYear(),d.getMonth(),d.getDate()));const n=(t.getUTCDay()+6)%7;t.setUTCDate(t.getUTCDate()-n+3);const f=new Date(Date.UTC(t.getUTCFullYear(),0,4));return 1+Math.round(((t-f)/864e5-3+((f.getUTCDay()+6)%7))/7)};
let dayOff=0;
function renderHoje(){const s=$('#t-hoje');s.innerHTML='';const now=new Date();const d=new Date(now.getTime()+dayOff*864e5);const wd=d.getDay(),D=DAYS[wd],w=week(d);
 const top=el('div','day');top.innerHTML='<small>'+DN.pt[wd]+', '+d.getDate()+' de '+MN[d.getMonth()]+(dayOff?' · '+(dayOff>0?'amanhã':'ontem'):' · hoje')+'</small><h2></h2><p></p><div class="row"><button class="btn s t" data-p style="background:rgba(255,255,255,.16);color:#fff">‹ Ontem</button><button class="btn s t" data-h style="background:rgba(255,255,255,.16);color:#fff">Hoje</button><button class="btn s t" data-n style="background:rgba(255,255,255,.16);color:#fff">Amanhã ›</button></div>';
 top.querySelector('h2').textContent=D.t;top.querySelector('p').textContent=D.d;
 top.querySelector('[data-p]').onclick=()=>{dayOff=Math.max(-1,dayOff-1);renderHoje()};top.querySelector('[data-h]').onclick=()=>{dayOff=0;renderHoje()};top.querySelector('[data-n]').onclick=()=>{dayOff=Math.min(1,dayOff+1);renderHoje()};
 s.append(top);s.append(langSeg(renderHoje));
 const ids=[0,1].map(i=>D.a[(w+i)%D.a.length]);
 s.append(el('h3','','1. Arte do dia'));const g=el('div','arts');
 ids.forEach(id=>{const c=el('div','art');const nm=NAMES[id]||id;const dn=(f)=>id+'-'+f+'-'+L+'.jpg';
  c.innerHTML='<img loading="lazy" alt=""><b></b><div class="row"><button class="btn p s f" data-s>'+ic('sh')+'Enviar</button><button class="btn s" data-d title="Baixar">'+ic('dl')+'</button></div><div class="seg" style="margin-top:0"><button data-f="story" aria-pressed="true">Status</button><button data-f="feed" aria-pressed="false">Feed</button><button data-f="sq" aria-pressed="false">Quadrado</button></div>';
  let f='story';const im=c.querySelector('img');const upd=()=>{im.src=A+'pv/'+id+'-'+f+'-'+L+'.webp';im.style.aspectRatio=f==='story'?'9/16':f==='feed'?'4/5':'1/1';c.querySelectorAll('[data-f]').forEach(b=>b.setAttribute('aria-pressed',b.dataset.f===f))};upd();
  c.querySelector('b').textContent=nm+(postedToday('arte '+id)?' ✓':'');
  c.querySelectorAll('[data-f]').forEach(b=>b.onclick=()=>{f=b.dataset.f;upd()});
  c.querySelector('[data-s]').onclick=async()=>{if(await shareUrl(A+dn(f),dn(f),nm))logH('arte '+id,f)};
  c.querySelector('[data-d]').onclick=()=>{dlUrl(A+dn(f),dn(f));logH('arte '+id,'baixada')};g.append(c)});
 s.append(g);
 if(D.live){const lv=el('div','box');const LN={rec:'Recomendados da Guia',jan:'Janta hoje',td:'Aliados Tu Delivery'};lv.innerHTML='<b>✨ Arte ao vivo de hoje: '+LN[D.live]+'</b><p class="note">Feita na hora com os negócios reais da Guia.</p><div class="row"><button class="btn y f">'+ic('img')+'Criar agora</button></div>';lv.querySelector('button').onclick=()=>{go('arte');setMode(D.live)};s.append(lv)}
 s.append(el('h3','','2. Textos do dia'));
 s.append(txBox('Para o grupo de WhatsApp',D[L].g,'Grupo','texto grupo '+wd));
 s.append(txBox('Para o Status',D[L].s,'Status','texto status '+wd));
 s.append(txBox('Legenda do Instagram',D[L].i,'Instagram','texto instagram '+wd));
 const mk=el('div','box');const k='dia '+todayKey();mk.innerHTML='<b>3. Pronto?</b><p class="note">Marque quando terminar de postar. Fica no Histórico (aba Mais) deste celular.</p><div class="row"><button class="btn f '+(postedToday(k)?'done':'g')+'">'+ic('ok')+(postedToday(k)?'Já marcado hoje':'Marcar o dia como postado')+'</button></div>';
 mk.querySelector('button').onclick=()=>{if(!postedToday(k)){logH(k,D.t);toast('Marcado ✓');renderHoje()}};if(!dayOff)s.append(mk)}
function langSeg(cb){const d=el('div','seg');d.innerHTML='<button data-l="pt">🇧🇷 Português</button><button data-l="es">🇵🇾 Español</button>';d.querySelectorAll('button').forEach(b=>{b.setAttribute('aria-pressed',b.dataset.l===L);b.onclick=()=>{L=b.dataset.l;try{localStorage.setItem('eqL',L)}catch(e){}cb()}});return d}

/* ===================== CRIAR ARTE (negócios reais) ===================== */
let BIZ=null,BIZerr='',mode='novo',fmt='story',picked=[];
const MODES={novo:['Novo na Guia',1],abe:['Abertos agora',9],jan:['Janta hoje',9],rec:['Recomendados',9],td:['Aliados Tu Delivery',9],vit:['Vitrine (você escolhe)',9]};
const toM=s=>{const m=/^(\d{1,2}):(\d{2})$/.exec(String(s||''));return m?+m[1]*60+ +m[2]:null};
function openAt(days,d,min){if(!Array.isArray(days)||days.length!==7)return false;const n=min!=null?min:d.getHours()*60+d.getMinutes(),wd=d.getDay();
 const ivs=x=>!x||!x.on?[]:[x.a,x.b].filter(r=>Array.isArray(r)&&toM(r[0])!=null&&toM(r[1])!=null).map(r=>{const a=toM(r[0]);let b=toM(r[1]);if(b<=a)b+=1440;return [a,b]});
 for(const [a,b] of ivs(days[wd]))if(n>=a&&n<b)return true;for(const [a,b] of ivs(days[(wd+6)%7]))if(b>1440&&n<b-1440)return true;return false}
async function loadBiz(){if(BIZ)return BIZ;try{const r=await fetch('/sitio/guia.php?g=1',{cache:'no-store'});const j=await r.json();
 BIZ=(j.dir||[]).filter(x=>x&&x.n&&!x.tc).map(x=>({id:String(x.id),n:String(x.n).trim(),d:String(x.d||'').trim(),dP:String(x.dP||x.d||'').trim(),wa:String(x.wa||''),g:x.g||'',lg:/^\/sitio\/gimg\.php\?/.test(x.lg||'')?x.lg:'',dy:Array.isArray(x.dy)&&x.dy.length===7?x.dy:null,td:!!x.td,pago:!!(x.pr||x.dp||x.po||x.rc),dest:!!(x.dp||x.po)})).sort((a,b)=>a.n.localeCompare(b.n,'pt'))}catch(e){BIZerr='Não consegui carregar os negócios da Guia agora. Confira a internet e toque em Tentar de novo.';BIZ=null}return BIZ}
function auto(m){const B=BIZ||[],d=new Date();
 if(m==='abe')return B.filter(b=>openAt(b.dy,d)).sort((a,b)=>(b.pago-a.pago)||(b.td-a.td)).slice(0,9).map(b=>b.id);
 if(m==='jan')return B.filter(b=>b.g==='food'&&openAt(b.dy,d,20*60+30)).sort((a,b)=>(b.pago-a.pago)||(b.td-a.td)).slice(0,9).map(b=>b.id);
 if(m==='rec')return B.filter(b=>b.pago).sort((a,b)=>b.dest-a.dest).slice(0,9).map(b=>b.id);
 if(m==='td')return B.filter(b=>b.td).slice(0,9).map(b=>b.id);
 return picked.filter(id=>B.some(b=>b.id===id)).slice(0,MODES[m][1])}
function setMode(m){mode=m;picked=auto(m);renderArte()}
const fmtWa=w=>{const s=String(w).replace(/\D/g,'');if(s.startsWith('595')&&s.length>=11)return '0'+s.slice(3,6)+' '+s.slice(6,9)+' '+s.slice(9);if(s.startsWith('55'))return '+55 '+s.slice(2,4)+' '+s.slice(4);return s};
async function renderArte(){const s=$('#t-arte');s.innerHTML='<h2>Criar arte</h2><p class="sub">Com os negócios reais da Guia, na hora. Escolha o tipo, o formato e o idioma.</p>';
 const ch=el('div','chips');Object.entries(MODES).forEach(([k,v])=>{const b=el('button','',v[0]);b.setAttribute('aria-pressed',k===mode);b.onclick=()=>setMode(k);ch.append(b)});s.append(ch);
 const fs=el('div','seg');[['story','Status / Story'],['feed','Feed'],['sq','Quadrado']].forEach(([k,t])=>{const b=el('button','',t);b.setAttribute('aria-pressed',k===fmt);b.onclick=()=>{fmt=k;renderArte()};fs.append(b)});s.append(fs);s.append(langSeg(renderArte));
 if(!BIZ){s.append(el('p','empty','Carregando negócios da Guia…'));await loadBiz();if(!BIZ){s.innerHTML+='';const e=el('div','box');e.innerHTML='<p>'+BIZerr+'</p><div class="row"><button class="btn p">Tentar de novo</button></div>';e.querySelector('button').onclick=renderArte;s.lastChild.replaceWith(e);return}if(!picked.length&&mode!=='novo'&&mode!=='vit')picked=auto(mode);s.lastChild.remove()}
 const max=MODES[mode][1];
 const info=el('p','note');info.textContent=mode==='novo'?'Escolha 1 negócio.':mode==='vit'?'Escolha até 9 negócios.':'Já marquei os negócios certos. Você pode trocar (até 9).';s.append(info);
 const q=el('input','q');q.placeholder='Buscar negócio';q.type='search';s.append(q);const bl=el('div','bl');s.append(bl);
 const draw=()=>{const v=q.value.trim().toLowerCase();bl.innerHTML='';const list=BIZ.filter(b=>!v||(b.n+' '+b.d).toLowerCase().includes(v));
  const ord=list.sort((a,b)=>(picked.includes(b.id)-picked.includes(a.id)));ord.slice(0,200).forEach(b=>{const lb=el('label');lb.innerHTML=(b.lg?'<img loading="lazy" alt="">':'<i></i>')+'<span><b></b><small></small></span><input type="'+(max===1?'radio':'checkbox')+'" name="bz">';
   if(b.lg)lb.querySelector('img').src=b.lg;else lb.querySelector('i').textContent=b.n[0];lb.querySelector('b').textContent=b.n;lb.querySelector('small').textContent=(L==='pt'?b.dP:b.d)+(b.dy&&openAt(b.dy,new Date())?' · aberto agora':'');
   const inp=lb.querySelector('input');inp.checked=picked.includes(b.id);inp.onchange=()=>{if(max===1)picked=[b.id];else if(inp.checked){if(picked.length>=max){inp.checked=false;return toast('Máximo de '+max+' negócios')}picked.push(b.id)}else picked=picked.filter(x=>x!==b.id);paint()};bl.append(lb)});
  if(!ord.length)bl.innerHTML='<p class="empty">Nenhum negócio encontrado.</p>'};
 q.oninput=draw;draw();
 const cvw=el('div','cv');const cv=document.createElement('canvas');cvw.append(cv);s.append(cvw);
 const act=el('div','row');act.innerHTML='<button class="btn p f" data-s>'+ic('sh')+'Enviar</button><button class="btn f" data-d>'+ic('dl')+'Baixar</button>';s.append(act);
 const txw=el('div');s.append(txw);
 let busy=0;async function paint(){const my=++busy;const sel=picked.map(id=>BIZ.find(b=>b.id===id)).filter(Boolean);await drawArt(cv,sel);if(my!==busy)return;
  txw.innerHTML='';if(sel.length)txw.append(txBox('Texto para acompanhar a arte',artText(sel),L.toUpperCase(),'texto arte '+mode))}
 const fname=()=>'guia-'+({novo:'novo-na-guia',abe:'abertos-agora',jan:'janta-hoje',rec:'recomendados',td:'aliados-tu-delivery',vit:'vitrine'}[mode])+'-'+fmt+'-'+L+'.png';
 act.querySelector('[data-d]').onclick=()=>{if(!picked.length)return toast('Escolha pelo menos 1 negócio');cv.toBlob(b=>{const u=URL.createObjectURL(b);dlUrl(u,fname());setTimeout(()=>URL.revokeObjectURL(u),4000);logH('arte ao vivo: '+MODES[mode][0],'baixada')},'image/png')};
 act.querySelector('[data-s]').onclick=()=>{if(!picked.length)return toast('Escolha pelo menos 1 negócio');cv.toBlob(async b=>{const f=new File([b],fname(),{type:'image/png'});try{if(navigator.canShare&&navigator.canShare({files:[f]})){await navigator.share({files:[f]});logH('arte ao vivo: '+MODES[mode][0],'enviada');return}}catch(e){if(e.name==='AbortError')return}const u=URL.createObjectURL(b);dlUrl(u,fname());logH('arte ao vivo: '+MODES[mode][0],'baixada')},'image/png')};
 paint()}
function artText(sel){const pt=L==='pt';const nm=sel.map(b=>'• '+b.n+(b.wa?' · WhatsApp '+fmtWa(b.wa):'')).join('\n');
 if(mode==='novo'){const b=sel[0];return pt?`🎉 Novo na Guia de Santa Rita: *${b.n}*${b.dP?' ('+b.dP+')':''}!\n${b.wa?'Fale direto no WhatsApp: '+fmtWa(b.wa)+'\n':''}Veja na Guia 👉 guiadesantarita.com`:`🎉 Nuevo en la Guía de Santa Rita: *${b.n}*${b.d?' ('+b.d+')':''}!\n${b.wa?'Escribiles directo por WhatsApp: '+fmtWa(b.wa)+'\n':''}Miralo en la Guía 👉 guiadesantarita.com`}
 const H={abe:pt?'🟢 Abertos agora em Santa Rita':'🟢 Abiertos ahora en Santa Rita',jan:pt?'🍽️ O que vamos jantar hoje?':'🍽️ ¿Qué cenamos hoy?',rec:pt?'⭐ Recomendados pela Guia':'⭐ Recomendados por la Guía',td:pt?'🛵 Aliados Tu Delivery':'🛵 Aliados Tu Delivery',vit:pt?'🏪 Vitrine da semana na Guia':'🏪 Vidriera de la semana en la Guía'}[mode];
 return H+'\n\n'+nm+'\n\n'+(mode==='td'?(pt?'Peça pela Tu Delivery 👉 0982 086 171\n':'Pedí por Tu Delivery 👉 0982 086 171\n'):'')+(pt?'Veja todos na Guia 👉 guiadesantarita.com':'Mirá todos en la Guía 👉 guiadesantarita.com')}
const IMC={};const loadImg=src=>IMC[src]||(IMC[src]=new Promise(ok=>{const i=new Image();i.onload=()=>ok(i);i.onerror=()=>ok(null);i.src=src}));
function rr(c,x,y,w,h,r){c.beginPath();c.moveTo(x+r,y);c.arcTo(x+w,y,x+w,y+h,r);c.arcTo(x+w,y+h,x,y+h,r);c.arcTo(x,y+h,x,y,r);c.arcTo(x,y,x+w,y,r);c.closePath()}
function fitText(c,t,max,size,weight){let s=size;do{c.font=weight+' '+s+'px "Red Hat Display",sans-serif';if(c.measureText(t).width<=max)break;s-=2}while(s>14);return s}
function wrap(c,t,max){const w=t.split(' ');const L2=[];let l='';w.forEach(x=>{const tt=l?l+' '+x:x;if(c.measureText(tt).width>max&&l){L2.push(l);l=x}else l=tt});if(l)L2.push(l);return L2}
function contain(c,img,x,y,w,h){const r=Math.min(w/img.width,h/img.height);const iw=img.width*r,ih=img.height*r;c.drawImage(img,x+(w-iw)/2,y+(h-ih)/2,iw,ih)}
async function drawArt(cv,sel){const W=1080,H=fmt==='story'?1920:fmt==='feed'?1350:1080;cv.width=W;cv.height=H;const c=cv.getContext('2d');const pt=L==='pt';
 try{await Promise.all([document.fonts.load('900 60px "Red Hat Display"'),document.fonts.load('700 40px "Red Hat Display"'),document.fonts.load('500 30px "Red Hat Display"')])}catch(e){}
 let g=c.createLinearGradient(0,0,0,H);g.addColorStop(0,'#3A0A6A');g.addColorStop(.8,'#24073F');g.addColorStop(1,'#1C0532');c.fillStyle=g;c.fillRect(0,0,W,H);
 g=c.createRadialGradient(W/2,H*.42,0,W/2,H*.42,W*.8);g.addColorStop(0,'rgba(138,43,226,.85)');g.addColorStop(1,'rgba(138,43,226,0)');c.fillStyle=g;c.fillRect(0,0,W,H);
 const sm=fmt==='sq';const pad=sm?60:70;let y=sm?50:fmt==='feed'?60:90;
 const logo=await loadImg(A+'marca/guia-santa-rita-logo-branco.png');if(logo){const lh=sm?96:120;contain(c,logo,W/2-300,y,600,lh);y+=lh+(sm?20:34)}
 const PILL={novo:pt?'NOVO NA GUIA':'NUEVO EN LA GUÍA',abe:pt?'ABERTOS AGORA':'ABIERTOS AHORA',jan:pt?'JANTA HOJE':'CENA DE HOY',rec:pt?'RECOMENDADOS PELA GUIA':'RECOMENDADOS POR LA GUÍA',td:'ALIADOS TU DELIVERY',vit:pt?'VITRINE DA SEMANA':'VIDRIERA DE LA SEMANA'}[mode];
 c.font='900 '+(sm?30:34)+'px "Red Hat Display",sans-serif';const pw=c.measureText(PILL).width+56,ph=sm?54:62;rr(c,W/2-pw/2,y,pw,ph,ph/2);c.fillStyle='#FFC21A';c.fill();c.fillStyle='#24093F';c.textAlign='center';c.textBaseline='middle';c.fillText(PILL,W/2,y+ph/2+2);y+=ph+(sm?24:36);
 const TT={novo:[pt?'Chegou na Guia':'Llegó a la Guía',pt?'de Santa Rita':'de Santa Rita'],abe:[pt?'Quem está aberto':'Quién está abierto',pt?'agora em Santa Rita':'ahora en Santa Rita'],jan:[pt?'O que vamos':'¿Qué cenamos',pt?'jantar hoje?':'hoy?'],rec:[pt?'Os recomendados':'Los recomendados',pt?'pela Guia':'por la Guía'],td:[pt?'Peça dos aliados':'Pedí de los aliados',pt?'Tu Delivery':'Tu Delivery'],vit:[pt?'Vitrine da semana':'Vidriera de la semana',pt?'na Guia':'en la Guía']}[mode];
 const ts=sm?62:fmt==='feed'?70:84;c.font='900 '+ts+'px "Red Hat Display",sans-serif';c.fillStyle='#fff';c.fillText(TT[0],W/2,y+ts/2);y+=ts*1.05;c.fillStyle='#FFC21A';c.fillText(TT[1],W/2,y+ts/2);y+=ts+(sm?26:44);
 const foot=sm?150:fmt==='feed'?170:220;const bot=H-pad-foot;
 if(!sel.length){c.fillStyle='rgba(255,255,255,.8)';c.font='700 38px "Red Hat Display",sans-serif';c.fillText(pt?'Escolha os negócios na lista':'Elegí los negocios en la lista',W/2,(y+bot)/2)}
 else if(mode==='novo'){const b=sel[0];const cw=W-pad*2,chh=bot-y-10;rr(c,pad,y,cw,chh,44);c.fillStyle='#fff';c.fill();
  const img=b.lg?await loadImg(b.lg):null;const lhh=Math.min(chh*.46,520);const cat=pt?b.dP:b.d;const bh=sm?84:100;const tot=lhh+20+(sm?60:70)+16+(cat?60:0)+(b.wa?bh+10:0);const y0=y+Math.max(30,(chh-tot)/2);
  if(img)contain(c,img,pad+60,y0,cw-120,lhh);else{c.fillStyle='#F1E8FB';rr(c,W/2-140,y0+lhh/2-140,280,280,60);c.fill();c.fillStyle='#7A12C4';c.font='900 150px "Red Hat Display",sans-serif';c.fillText(b.n[0].toUpperCase(),W/2,y0+lhh/2+8)}
  let yy=y0+20+lhh;c.fillStyle='#24093F';const ns=fitText(c,b.n,cw-80,sm?60:70,900);c.fillText(b.n,W/2,yy+ns/2);yy+=ns+16;if(cat){c.fillStyle='#6B5C80';fitText(c,cat,cw-100,sm?32:38,700);c.fillText(cat,W/2,yy+20);yy+=60}
  if(b.wa){const bw=cw-120;const by=Math.min(yy+10,y+chh-bh-36);rr(c,pad+60,by,bw,bh,bh/2);c.fillStyle='#1FAF54';c.fill();c.fillStyle='#fff';const wt=(pt?'WhatsApp ':'WhatsApp ')+fmtWa(b.wa);fitText(c,wt,bw-60,sm?40:46,900);c.fillText(wt,W/2,by+bh/2+2)}}
 else{const n=sel.length,cols=n<=4?2:3,rows=Math.ceil(n/cols);const gap=sm?18:22,gw=W-pad*2;const cw=(gw-gap*(cols-1))/cols;const avail=bot-y;const chh=Math.min((avail-gap*(rows-1))/rows,cw*1.1);const gy=y+(avail-(chh*rows+gap*(rows-1)))/2;
  for(let i=0;i<n;i++){const b=sel[i],r=Math.floor(i/cols),cc=i%cols;const inRow=Math.min(cols,n-r*cols);const off=(cols-inRow)*(cw+gap)/2;const x=pad+off+cc*(cw+gap),yy=gy+r*(chh+gap);
   rr(c,x,yy,cw,chh,28);c.fillStyle='#fff';c.fill();const img=b.lg?await loadImg(b.lg):null;const ih=chh*.56;
   if(img)contain(c,img,x+18,yy+16,cw-36,ih-10);else{c.fillStyle='#7A12C4';c.font='900 '+Math.round(ih*.5)+'px "Red Hat Display",sans-serif';c.fillText(b.n[0].toUpperCase(),x+cw/2,yy+ih/2+8)}
   c.fillStyle='#24093F';const fz=cols===2?34:28,lhN=fz*1.12,area=chh-ih-10;c.font='900 '+fz+'px "Red Hat Display",sans-serif';let ls=wrap(c,b.n,cw-24);if(area<lhN*2.1||ls.length===1)ls=[b.n];ls=ls.slice(0,2);const y1=yy+ih+(area-ls.length*lhN)/2;ls.forEach((t,k)=>{fitText(c,t,cw-24,fz,900);c.fillText(t,x+cw/2,y1+(k+.5)*lhN)})}}
 // rodapé
 const fy=H-pad-foot+20;rr(c,pad,fy,W-pad*2,foot-20,30);c.fillStyle='rgba(255,255,255,.1)';c.fill();
 const qr=await loadImg(A+'qr/qr-guia-santa-rita.png');const qs=foot-60;if(qr){rr(c,pad+20,fy+20,qs,qs,16);c.fillStyle='#fff';c.fill();c.drawImage(qr,pad+28,fy+28,qs-16,qs-16)}
 c.textAlign='left';const tx=pad+40+qs;c.fillStyle='rgba(255,255,255,.85)';c.font='500 '+(sm?24:28)+'px "Red Hat Display",sans-serif';c.fillText(mode==='td'?(pt?'Peça pela Tu Delivery':'Pedí por Tu Delivery'):(pt?'Veja todos na Guia':'Mirá todos en la Guía'),tx,fy+(foot-20)/2-(sm?22:28));
 c.fillStyle='#fff';const big=mode==='td'?'0982 086 171':SITE;fitText(c,big,W-pad*2-qs-70,sm?42:50,900);c.fillText(big,tx,fy+(foot-20)/2+(sm?18:22));c.textAlign='center'}

/* ===================== RESPOSTAS ===================== */
let R=[]; /* respostas com preços: vêm criptografadas (equipe.enc.json); fonte em /mnt/project-files/guia/equipe/privado.json */
function renderResp(){const s=$('#t-resp');s.innerHTML='<h2>Vendas e respostas</h2><p class="sub">Artes de planos e respostas prontas com os preços atuais. Toque em Copiar e cole na conversa.</p>';
 if(!R.length){s.append(el('p','empty','Abrindo o conteúdo privado…'));return}
 if(ART.length){s.append(el('h3','','Artes de venda (com preços)'));const g=el('div','arts');ART.forEach(a=>{const c=el('div','art');c.innerHTML='<img alt=""><b></b><small class="note" style="margin:0"></small><div class="row"><button class="btn p s f" data-s>'+ic('sh')+'Enviar</button><button class="btn s" data-d>'+ic('dl')+'</button></div>';const im=c.querySelector('img');im.src=a.u;im.style.aspectRatio=/Feed/.test(a.d)?'4/5':'9/16';c.querySelector('b').textContent=a.t;c.querySelector('small').textContent=a.d;
  c.querySelector('[data-s]').onclick=async()=>{if(await shareUrl(a.u,a.n,a.t))logH('arte de venda: '+a.t,'enviada')};c.querySelector('[data-d]').onclick=()=>{dlUrl(a.u,a.n);logH('arte de venda: '+a.t,'baixada')};g.append(c)});s.append(g)}
 s.append(langSeg(renderResp));
 const q=el('input','q');q.type='search';q.placeholder='Buscar resposta (ex.: preço, golpe, vaga)';q.style.marginTop='10px';s.append(q);const w=el('div');s.append(w);
 const draw=()=>{const v=q.value.trim().toLowerCase();w.innerHTML='';R.forEach(([cat,items])=>{const its=items.filter(it=>!v||(it[0]+' '+it[1]+' '+it[2]).toLowerCase().includes(v));if(!its.length)return;w.append(el('h3','',cat));its.forEach(it=>w.append(txBox(it[0],L==='pt'?it[1]:it[2],L.toUpperCase(),'resposta: '+it[0])))});if(!w.children.length)w.innerHTML='<p class="empty">Nada encontrado.</p>'};
 q.oninput=draw;draw()}

/* ===================== GRUPOS ===================== */
const GR=[{cx:0,n:'Guia Santa Rita | Mercado & Negócios',u:G1,s:'guiadesantarita.com/grupo',qr:A+'qr-grupo.svg',d:'Compra e venda, serviços, avisos e denúncias.',
  inv:[`Já está no grupo da Guia? 📲\nCompra e venda, avisos e oportunidades de Santa Rita, tudo num lugar só.\nEntre aqui 👉 guiadesantarita.com/grupo`,`¿Ya estás en el grupo de la Guía? 📲\nCompra y venta, avisos y oportunidades de Santa Rita, todo en un solo lugar.\nEntrá acá 👉 guiadesantarita.com/grupo`],
  reg:[`🛍️ *MERCADO & NEGÓCIOS*\n\n✅ *Aqui pode:* compra e venda, aluguéis, serviços, promoções, avisos, urgências e denúncias.\n\n📋 *REGRAS DO GRUPO*\n📸 Máximo *10 fotos por dia*\n💰 Todo produto *com preço*\n🚫 Mencionar status\n🚫 Spam e jogos de azar\n🚫 Conversa particular (chame no privado)\n🚫 Figurinhas e links de redes sociais\n🚫 Ofensas e confusão\n🚫 Divulgar outros grupos\n\n🙋 Precisa de uma exceção? Peça a um administrador no privado.\n⚠️ *Quem não cumprir as regras será removido.*`,`🛍️ *MERCADO & NEGOCIOS*\n\n✅ *Acá se puede:* compra y venta, alquileres, servicios, promociones, avisos, urgencias y denuncias.\n\n📋 *REGLAS DEL GRUPO*\n📸 Máximo *10 fotos por día*\n💰 Todo producto *con precio*\n🚫 Mencionar estados\n🚫 Spam y juegos de azar\n🚫 Conversación particular (escribí al privado)\n🚫 Stickers y links de redes sociales\n🚫 Ofender o armar lío\n🚫 Promocionar otros grupos\n\n🙋 ¿Necesitás una excepción? Pedile a un administrador por privado.\n⚠️ *Quien no cumpla las reglas será eliminado.*`]},
 {cx:1,n:'Conecta Santa Rita | Empleos y Oportunidades',u:G2,s:'guiadesantarita.com/empleos',qr:A+'qr-grupo-empleos.svg',d:'Vagas, procura de trabalho, cursos e oportunidades.',
  inv:[`💼 Procurando emprego em Santa Rita?\nEntre no grupo *Conecta Santa Rita | Empleos y Oportunidades*: vagas, cursos e oportunidades da cidade direto no seu WhatsApp.\n👉 guiadesantarita.com/empleos`,`💼 ¿Buscás trabajo en Santa Rita?\nEntrá al grupo *Conecta Santa Rita | Empleos y Oportunidades*: empleos, cursos y oportunidades de la ciudad directo en tu WhatsApp.\n👉 guiadesantarita.com/empleos`],
  reg:[`💼 *CONECTA SANTA RITA | EMPLEOS Y OPORTUNIDADES*\n\n📋 *REGRAS DO GRUPO*\n✅ Só vagas, procura de trabalho, cursos e oportunidades\n✅ Vaga completa: cargo, local, requisitos e contato\n🔁 A mesma vaga no máximo 1 vez por dia\n🚫 Venda de produtos (use o grupo Mercado & Negócios)\n🚫 Correntes, figurinhas, política e ofensas\n🚫 Cobrar para dar vaga: é golpe\n\n⚠️ Viu algo estranho? Avise um administrador no privado.\n*Quem não cumprir as regras será removido.*`,`💼 *CONECTA SANTA RITA | EMPLEOS Y OPORTUNIDADES*\n\n📋 *REGLAS DEL GRUPO*\n✅ Solo empleos, búsqueda de trabajo, cursos y oportunidades\n✅ Vacante completa: puesto, lugar, requisitos y contacto\n🔁 La misma vacante como máximo 1 vez por día\n🚫 Venta de productos (usá el grupo Mercado & Negocios)\n🚫 Cadenas, stickers, política y ofensas\n🚫 Cobrar para dar un empleo: es estafa\n\n⚠️ ¿Viste algo raro? Avisá a un administrador por privado.\n*Quien no cumpla las reglas será eliminado.*`]}];
function renderGrp(){const s=$('#t-grp');s.innerHTML='<h2>Grupos de WhatsApp</h2><p class="sub">Links, convites e regras prontos.</p>';s.append(langSeg(renderGrp));
 GR.forEach(g=>{const b=el('div','grp'+(g.cx?' cx':''));b.style.marginTop='12px';b.innerHTML='<div><h3></h3><p></p><p><b>'+g.s+'</b></p><div class="row"><a class="btn s" target="_blank" rel="noopener">'+ic('wa')+'Abrir</a><button class="btn s t" data-c>'+ic('cp')+'Copiar link</button><button class="btn s t" data-i>'+ic('sh')+'Convidar</button></div></div><div class="qr"><img alt="QR"></div>';
  b.querySelector('h3').textContent=g.n;b.querySelector('p').textContent=g.d;b.querySelector('a').href=g.u;b.querySelector('img').src=g.qr;
  b.querySelector('[data-c]').onclick=()=>copy('https://'+g.s);b.querySelector('[data-i]').onclick=()=>{waSend(g.inv[L==='pt'?0:1]);logH('convite '+g.n,'WhatsApp')};s.append(b);
  s.append(txBox('Convite · '+g.n.split('|')[1].trim(),g.inv[L==='pt'?0:1],L.toUpperCase(),'convite '+g.n));s.append(txBox('Regras · '+g.n.split('|')[1].trim(),g.reg[L==='pt'?0:1],L.toUpperCase(),'regras '+g.n))})}

/* ===================== MAIS ===================== */
function renderMais(){const s=$('#t-mais');s.innerHTML='<h2>Mais</h2>';
 const lk=el('div','box lk');lk.style.padding='4px 14px';[['Central de Divulgação completa','Logos, todas as artes, vídeos, PDFs e textos','/divulgacao/'],['Painel da Guia (admin)','Cadastrar e editar negócios','https://araujotechsistemas.com/admin/'],['Guia de Santa Rita','guiadesantarita.com','/'],['Conecta Santa Rita','guiadesantarita.com/conecta','/conecta/'],['Planos para negócios','guiadesantarita.com/anunciar','/anunciar/'],['Instagram da Guia','@guiasantarita','https://instagram.com/guiasantarita'],['Instagram do Conecta','@conecta_santaritapy','https://instagram.com/conecta_santaritapy']].forEach(([t,d,u])=>{const a=el('a');a.href=u;a.target='_blank';a.rel='noopener';a.innerHTML=ic('lnk')+'<div><b></b><span></span></div>';a.querySelector('b').textContent=t;a.querySelector('span').textContent=d;lk.append(a)});s.append(lk);
 const sh=el('div','box');sh.innerHTML='<b>Acesso da equipe</b><p class="note">Para dar acesso ao sócio, mande o link guiadesantarita.com/equipe e, em outra mensagem, a senha. O celular fica conectado por 30 dias.</p><div class="row"><button class="btn f" data-a>'+ic('ok')+'Adicionar à tela inicial</button><button class="btn f" data-o>Sair deste celular</button></div>';sh.querySelector('[data-o]').onclick=sair;
 sh.querySelector('[data-a]').onclick=()=>toast('No iPhone: botão Compartilhar › Adicionar à Tela de Início. No Android: menu ⋮ › Adicionar à tela inicial.');s.append(sh);
 s.append(el('h3','','Histórico deste celular'));const h=hist();const b=el('div','box');
 if(!h.length)b.innerHTML='<p class="empty">Ainda nada. O que você enviar, copiar ou marcar aparece aqui.</p>';else{const ul=el('ul','hist');h.slice(0,80).forEach(x=>{const li=el('li');const d=new Date(x.d);li.innerHTML='<b></b><small></small>';li.querySelector('b').textContent=x.w;li.querySelector('small').textContent=d.toLocaleDateString('pt-BR')+' '+d.toLocaleTimeString('pt-BR',{hour:'2-digit',minute:'2-digit'})+(x.c?' · '+x.c:'');ul.append(li)});b.append(ul);
  const cl=el('div','row');cl.innerHTML='<button class="btn s">Limpar histórico</button>';cl.querySelector('button').onclick=()=>{if(confirm('Apagar o histórico deste celular?')){localStorage.removeItem(HK);renderMais()}};b.append(cl)}
 s.append(b)}

/* ===================== navegação ===================== */
const TABS=[['hoje','Hoje','sun',renderHoje],['arte','Criar arte','img',renderArte],['resp','Vendas','msg',renderResp],['grp','Grupos','grp',renderGrp],['mais','Mais','more',renderMais]];
let cur='hoje';const done={};
function go(t){cur=t;TABS.forEach(([k])=>{$('#t-'+k).classList.toggle('on',k===t)});$('#nav').querySelectorAll('button').forEach(b=>b.setAttribute('aria-current',b.dataset.t===t));const T=TABS.find(x=>x[0]===t);if(!done[t]||t==='mais'){done[t]=1;T[3]()}scrollTo(0,0);try{history.replaceState(null,'','#'+t)}catch(e){}}
$('#nav').innerHTML=TABS.map(([k,t,i])=>'<button data-t="'+k+'">'+ic(i)+t+'</button>').join('');$('#nav').querySelectorAll('button').forEach(b=>b.onclick=()=>go(b.dataset.t));
const d0=new Date();$('#hdD').textContent=DN.pt[d0.getDay()]+', '+d0.getDate()+'/'+(d0.getMonth()+1);
let ART=[];
async function unlock(){const p=(()=>{try{return localStorage.getItem('eqP')||''}catch(e){return ''}})();if(!p)return false;
 try{const j=await (await fetch(A+'equipe.enc.json',{cache:'no-cache'})).json();const b=x=>Uint8Array.from(atob(x),c=>c.charCodeAt(0));
  const base=await crypto.subtle.importKey('raw',new TextEncoder().encode(p),'PBKDF2',false,['deriveKey']);
  const key=await crypto.subtle.deriveKey({name:'PBKDF2',salt:b(j.s),iterations:j.n,hash:'SHA-256'},base,{name:'AES-GCM',length:256},false,['decrypt']);
  const d=JSON.parse(new TextDecoder().decode(await crypto.subtle.decrypt({name:'AES-GCM',iv:b(j.i)},key,b(j.d))));R=d.r||[];ART=d.art||[];return true}catch(e){return false}}
const sair=()=>{try{localStorage.removeItem('eqP')}catch(e){}location.href=location.pathname+'?sair=1'};
go((location.hash||'').slice(1)&&TABS.some(x=>x[0]===location.hash.slice(1))?location.hash.slice(1):'hoje');
unlock().then(ok=>{if(!ok){toast('Entre de novo com a senha da equipe');setTimeout(sair,1500);return}done.resp=0;if(cur==='resp')renderResp()});
</script></body></html>
