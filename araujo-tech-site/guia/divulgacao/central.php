<?php
// 09/12: Central de Divulgação só para a equipe. Entra quem tem sessão ativa na Central do Vendedor (mesmo login, cookie gsr_vd).
$ok = false; $c = (string)($_COOKIE['gsr_vd'] ?? '');
if (preg_match('/^[a-f0-9]{48}$/', $c)) { $t = @file_get_contents(rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/') . '/sitio/datos/vend/central.php'); $i = is_string($t) ? strpos($t, "\n") : false;
  $d = $i !== false ? json_decode(substr($t, $i + 1), true) : null; $s = is_array($d) ? ($d['sess'][hash('sha256', $c)] ?? null) : null;
  if ($s && $s['exp'] > time()) foreach ($d['users'] as $u) if ($u['id'] === $s['u'] && !empty($u['ativo'])) { $ok = true; break; } }
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: private, no-store'); header('Referrer-Policy: no-referrer');
if (!$ok) { $rev = strpos((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/revision/') === 0; header('Location: ' . ($rev ? '/revision/equipe.php' : '/equipe') . '?volta=div', true, 302); exit; }
?><!doctype html>
<html lang="pt"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>Central de Divulgação | Guía Santa Rita</title>
<meta name="description" content="Logos, artes, vídeos e textos oficiais da Guia de Santa Rita e do Conecta Santa Rita, em português e espanhol, prontos para baixar e compartilhar.">
<meta name="robots" content="noindex,nofollow">
<meta property="og:type" content="website"><meta property="og:site_name" content="Guia de Santa Rita"><meta property="og:title" content="Central de Divulgação | Guía Santa Rita"><meta property="og:description" content="Materiais oficiais da Guia de Santa Rita e do Conecta Santa Rita para baixar e compartilhar, em português e espanhol."><meta property="og:url" content="https://guiadesantarita.com/divulgacao/"><meta property="og:image" content="https://guiadesantarita.com/img/guia/divulgacao/og-central.jpg?v=1"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="/img/guia/favicon.png?v=4"><meta name="theme-color" content="#24093F">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Red+Hat+Display:wght@700;900&family=Red+Hat+Text:wght@400;500;700&display=swap" rel="stylesheet">
<style>
/* 08/12: Central de Divulgação da Guia + Conecta. Página só de materiais (artes, logos, vídeos, textos).
   Os arquivos ficam em /img/guia/divulgacao/ (os modelos para refazer as artes estão nos arquivos do projeto: guia/central-divulgacao/modelo). */
:root{--p:#7A12C4;--p2:#8A2BE2;--deep:#4A0A80;--night:#24093F;--lilac:#F3ECFB;--ink:#1A1222;--muted:#5F566B;--line:#E4DAF0;--y:#FFC21A;--g:#25D366;
 --display:"Red Hat Display",system-ui,sans-serif;--text:"Red Hat Text",system-ui,sans-serif}
*{box-sizing:border-box;margin:0;padding:0}html{scroll-behavior:smooth;scroll-padding-top:200px}
body{font-family:var(--text);color:var(--ink);background:#FBF8FE;line-height:1.5;-webkit-text-size-adjust:100%}
a{color:inherit}button{font:inherit;cursor:pointer}
.wrap{max-width:1120px;margin:0 auto;padding:0 18px}
.i{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}
/* topo */
.hdr{background:var(--night);color:#fff;position:sticky;top:0;z-index:30;box-shadow:0 6px 20px -12px rgba(0,0,0,.6)}
.nav{display:flex;align-items:center;gap:10px;height:60px}
.nav img{height:34px;display:block}.nav .x{font-family:var(--display);font-weight:900;color:var(--y);font-size:20px}
.nav .cx{height:40px;background:#fff;border-radius:10px;padding:2px 6px}
.sp{flex:1}
.seg{display:inline-flex;border:1px solid rgba(255,255,255,.35);border-radius:999px;overflow:hidden;flex:none}
.seg button{border:0;background:none;color:#E3D3FA;font-size:13px;font-weight:700;padding:7px 11px}
.seg button[aria-pressed=true]{background:var(--y);color:var(--night)}
.cats{display:flex;gap:8px;overflow-x:auto;padding:0 18px 12px;scrollbar-width:none;max-width:1120px;margin:0 auto}
.cats::-webkit-scrollbar{display:none}
.cats a{flex:none;text-decoration:none;font-size:13px;font-weight:700;color:#E3D3FA;border:1px solid rgba(255,255,255,.22);border-radius:999px;padding:6px 12px;white-space:nowrap}
.cats a.on{background:#fff;color:var(--night);border-color:#fff}
/* hero */
.hero{color:#fff;padding:34px 0 40px;background:radial-gradient(700px 420px at 85% 0,#8A2BE266,transparent 70%),radial-gradient(600px 400px at 0 100%,#FFC21A1f,transparent 70%),linear-gradient(#2D0A52,#24073F)}
.kick{display:inline-flex;align-items:center;gap:8px;background:var(--y);color:var(--night);font-weight:900;font-family:var(--display);font-size:12.5px;letter-spacing:.06em;padding:6px 12px;border-radius:999px}
.hero h1{font-family:var(--display);font-weight:900;font-size:clamp(32px,7vw,58px);line-height:1.02;letter-spacing:-.02em;margin-top:14px}
.hero h1 b{color:var(--y)}
.hero .lead{color:#E3D3FA;font-size:17px;max-width:640px;margin-top:14px}
.duo{display:flex;align-items:center;gap:12px;margin-top:22px;background:#fff;border-radius:20px;padding:12px 18px;width:max-content;max-width:100%;box-shadow:0 20px 40px -20px rgba(0,0,0,.6)}
.duo img{height:58px;max-width:40vw;object-fit:contain}.duo img+b+img{height:70px}.duo b{font-family:var(--display);font-weight:900;font-size:28px;color:var(--p)}
.acts{display:flex;flex-wrap:wrap;gap:10px;margin-top:24px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;font-weight:700;font-size:15px;padding:12px 18px;border-radius:14px;text-decoration:none;border:1.5px solid transparent;line-height:1.1}
.btn.w{background:#fff;color:var(--night)}.btn.g{background:var(--g);color:#fff}.btn.o{border-color:rgba(255,255,255,.4);color:#fff;background:transparent}
.btn.p{background:var(--p);color:#fff}.btn.l{background:var(--lilac);color:var(--deep);border-color:var(--line)}
.stats{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin-top:26px;max-width:640px}
.stats div{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);border-radius:14px;padding:10px 12px}
.stats b{display:block;font-family:var(--display);font-weight:900;font-size:24px;color:var(--y)}.stats span{font-size:12.5px;color:#E3D3FA}
/* idioma dos materiais */
.ml{position:sticky;top:104px;z-index:20;background:#FBF8FE;border-bottom:1px solid var(--line)}
.ml .wrap{display:flex;align-items:center;gap:10px;padding-top:9px;padding-bottom:9px;flex-wrap:wrap}
.ml small{font-weight:700;color:var(--muted);font-size:13px}@media (max-width:430px){.ml small{display:none}.ml .seg button{padding:7px 10px}}
.ml .seg{border-color:var(--line)}.ml .seg button{color:var(--deep)}.ml .seg button[aria-pressed=true]{background:var(--p);color:#fff}
/* seções */
section{padding:38px 0 8px}
.sh{display:flex;gap:14px;align-items:flex-start;margin-bottom:18px}
.sh .n{flex:none;width:40px;height:40px;border-radius:12px;background:var(--p);color:#fff;font-family:var(--display);font-weight:900;font-size:18px;display:grid;place-items:center}
.sh h2{font-family:var(--display);font-weight:900;font-size:clamp(24px,4.6vw,32px);line-height:1.08;letter-spacing:-.01em;color:var(--night)}
.sh p{color:var(--muted);margin-top:4px;font-size:15.5px;max-width:720px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:16px}
/* cartão de arte */
.card{background:#fff;border:1px solid var(--line);border-radius:20px;overflow:hidden;display:flex;flex-direction:column;box-shadow:0 10px 30px -24px rgba(60,10,110,.5)}
.pv{background:linear-gradient(135deg,#F3ECFB,#FFF6DA);display:grid;place-items:center;height:300px;position:relative;cursor:zoom-in;border:0;width:100%}
.pv img{max-width:88%;max-height:270px;border-radius:10px;box-shadow:0 4px 12px -6px rgba(40,0,80,.45);display:block;background:#fff}
.pv .lg{position:absolute;left:10px;top:10px;font-size:11.5px;font-weight:900;font-family:var(--display);padding:4px 9px;border-radius:999px;background:var(--night);color:#fff;letter-spacing:.04em}
.pv .lg.es{background:#D52B1E}.pv .lg.pt{background:#009B3A}
.cb{padding:14px 14px 16px;display:flex;flex-direction:column;gap:10px;flex:1}
.cb h3{font-family:var(--display);font-weight:900;font-size:17.5px;line-height:1.2;color:var(--night)}
.cb .ds{font-size:13.5px;color:var(--muted);margin-top:-4px}
.fm{display:flex;flex-wrap:wrap;gap:6px}
.fm button{border:1px solid var(--line);background:#fff;color:var(--deep);font-size:12.5px;font-weight:700;padding:5px 9px;border-radius:999px}
.fm button[aria-pressed=true]{background:var(--p);border-color:var(--p);color:#fff}
.meta{font-size:12.5px;color:var(--muted);display:flex;flex-wrap:wrap;gap:4px 10px}
.meta b{color:var(--ink);font-weight:700}
.row{display:flex;gap:8px;margin-top:auto}
.row .btn{flex:1;padding:11px 10px;font-size:14px;border-radius:12px}
/* lista compacta (Instagram, WhatsApp, banners) */
.tbl{display:grid;gap:10px}
.tr{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid var(--line);border-radius:16px;padding:10px}
.tr img{width:46px;height:64px;object-fit:cover;object-position:top;border-radius:8px;flex:none;background:var(--lilac);cursor:zoom-in}
.tr .tt{flex:1;min-width:0}.tr .tt b{display:block;font-family:var(--display);font-weight:900;font-size:15px;color:var(--night);line-height:1.2}
.tr .tt span{font-size:12px;color:var(--muted)}
.tr .dl{display:flex;flex-wrap:wrap;gap:6px;justify-content:flex-end}
.tr .dl a{display:inline-flex;align-items:center;gap:5px;text-decoration:none;font-size:12.5px;font-weight:700;padding:7px 10px;border-radius:10px;background:var(--lilac);color:var(--deep);white-space:nowrap}
.tr .dl a small{font-weight:500;color:var(--muted)}
@media (max-width:640px){.tr{flex-wrap:wrap}.tr .dl{width:100%;justify-content:flex-start}}
/* blocos */
.panel{background:#fff;border:1px solid var(--line);border-radius:22px;padding:20px}
.sw{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:10px}
.sw div{border-radius:14px;overflow:hidden;border:1px solid var(--line);background:#fff;font-size:12.5px}
.sw i{display:block;height:64px}.sw span{display:block;padding:8px 10px}.sw b{display:block;font-family:var(--display)}
.cxc{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:10px}
.cxc div{background:#fff;border:1px solid var(--line);border-radius:16px;padding:14px}
.cxc .ic{width:42px;height:42px;border-radius:12px;background:var(--p);color:#fff;display:grid;place-items:center;margin-bottom:8px}
.cxc .ic .i{width:22px;height:22px}
.cxc b{font-family:var(--display);font-weight:900;font-size:16px;color:var(--night);display:block}.cxc span{font-size:13px;color:var(--muted)}
.pil{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:12px}
.pil>div{background:#fff;border:1px solid var(--line);border-radius:18px;padding:16px;display:flex;gap:12px;align-items:flex-start}
.pil .ic{flex:none;width:42px;height:42px;border-radius:12px;background:var(--y);color:var(--night);display:grid;place-items:center}
.pil b{font-family:var(--display);font-weight:900;color:var(--night);display:block;line-height:1.2}.pil span{font-size:13.5px;color:var(--muted)}
.inst{background:linear-gradient(135deg,#2D0A52,#4A0A80);color:#fff;border-radius:24px;padding:24px;margin-bottom:16px}
.inst h3{font-family:var(--display);font-weight:900;font-size:24px;line-height:1.1}.inst h3 b{color:var(--y)}
.inst p{color:#E3D3FA;margin-top:10px;font-size:15.5px;max-width:760px}
.grp{background:linear-gradient(135deg,#0E5E33,#14894A 60%,#25D366);color:#fff;border-radius:24px;padding:22px;display:grid;grid-template-columns:1fr auto;gap:20px;align-items:center;margin-bottom:16px}
.grp h3{font-family:var(--display);font-weight:900;font-size:26px;line-height:1.08}
.grp p{margin-top:8px;color:#E6FFF0;font-size:15.5px}
.grp ul{list-style:none;margin-top:12px;display:flex;flex-wrap:wrap;gap:6px}
.grp li{background:rgba(255,255,255,.16);border-radius:999px;padding:5px 11px;font-size:13px;font-weight:700}
.grp .qr{background:#fff;border-radius:16px;padding:10px;width:150px}
.grp .qr img{width:100%;display:block}
.grp .btn{margin-top:16px;background:#fff;color:#0E5E33;font-size:16px}
@media (max-width:640px){.grp{grid-template-columns:1fr}.grp .qr{width:130px}}
/* textos */
.txs{display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:14px}
.card{content-visibility:auto;contain-intrinsic-size:auto 600px}.tr{content-visibility:auto;contain-intrinsic-size:auto 96px}.tx{content-visibility:auto;contain-intrinsic-size:auto 420px}
.tx{background:#fff;border:1px solid var(--line);border-radius:18px;display:flex;flex-direction:column}
.tx header{display:flex;align-items:center;gap:8px;padding:12px 14px;border-bottom:1px solid var(--line)}
.tx header b{flex:1;font-family:var(--display);font-weight:900;color:var(--night);font-size:15.5px;line-height:1.2}
.tx .lg{font-size:11px;font-weight:900;padding:3px 8px;border-radius:999px;color:#fff;background:#009B3A}.tx .lg.es{background:#D52B1E}
.tx pre{white-space:pre-wrap;font-family:var(--text);font-size:14px;line-height:1.5;padding:12px 14px;flex:1;max-height:260px;overflow:auto;color:#2B2235}
.tx .row{padding:0 14px 14px}
/* links */
.lk{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:10px}
.lk a{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid var(--line);border-radius:16px;padding:14px;text-decoration:none}
.lk .ic{flex:none;width:42px;height:42px;border-radius:12px;background:var(--lilac);color:var(--p);display:grid;place-items:center}
.lk b{display:block;font-family:var(--display);font-weight:900;color:var(--night);line-height:1.2}.lk span{font-size:13px;color:var(--muted);word-break:break-all}
/* rodapé */
footer{margin-top:44px;background:var(--night);color:#E3D3FA;padding:28px 0 calc(28px + env(safe-area-inset-bottom));font-size:14px}
footer .duo{margin-top:0;margin-bottom:14px}
footer a{color:#fff}
/* v2 */
.subh{font-family:var(--display);font-weight:900;color:var(--night);font-size:19px;margin:26px 0 0}
.zipb{display:inline-flex;align-items:center;gap:8px;margin:-6px 0 16px 54px;border:1px dashed #B99BE3;background:#fff;color:var(--deep);font-weight:700;font-size:13.5px;padding:8px 14px;border-radius:999px}
.zipb[hidden]{display:none}
.plan{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:10px}
.plan>div{display:flex;gap:12px;align-items:center;background:#fff;border:1px solid var(--line);border-radius:16px;padding:10px}
.plan img{width:54px;height:96px;object-fit:cover;border-radius:8px;flex:none}
.plan small{display:block;font-size:11.5px;font-weight:900;letter-spacing:.06em;color:var(--p);text-transform:uppercase}
.plan b{display:block;font-family:var(--display);font-weight:900;color:var(--night);line-height:1.2}
.plan span{font-size:13px;color:var(--muted)}
.tips{padding-left:18px;display:grid;gap:6px;font-size:14.5px}
.srch{flex:1;min-width:160px;display:flex;align-items:center;gap:8px;background:#fff;border:1px solid var(--line);border-radius:999px;padding:6px 12px}
.srch input{border:0;outline:0;font:inherit;font-size:16px;width:100%;background:none}
.kit{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}
.prog{position:fixed;inset:auto 16px 16px 16px;max-width:420px;margin:0 auto;background:var(--night);color:#fff;border-radius:16px;padding:14px 16px;z-index:80;display:none;box-shadow:0 20px 40px -16px #000}
.prog.on{display:block}.prog i{display:block;height:6px;border-radius:9px;background:rgba(255,255,255,.2);margin-top:8px;overflow:hidden}.prog i b{display:block;height:100%;width:0;background:var(--y);transition:width .2s}
@media (max-width:640px){.zipb{margin-left:0}}
/* visualizador */
.lb{position:fixed;inset:0;background:rgba(14,3,26,.92);z-index:60;display:none;flex-direction:column;align-items:center;justify-content:center;padding:16px;gap:12px}
.lb.on{display:flex}
.lb img,.lb video{max-width:100%;max-height:calc(100vh - 130px);border-radius:12px;box-shadow:0 30px 60px -20px #000;background:#fff}
.lb .bar{display:flex;gap:8px;flex-wrap:wrap;justify-content:center}
.lb .t{color:#fff;font-family:var(--display);font-weight:900;text-align:center}
.toast{position:fixed;left:50%;bottom:24px;transform:translateX(-50%) translateY(120px);background:var(--night);color:#fff;font-weight:700;padding:11px 18px;border-radius:999px;z-index:70;transition:transform .25s}
.toast.on{transform:translateX(-50%) translateY(0)}
[data-l]{display:none}html[lang=pt] [data-l=pt],html[lang=es] [data-l=es]{display:revert}
.hide{display:none!important}
@media (min-width:900px){.pv{height:340px}.pv img{max-height:310px}}
</style>
</head><body>
<header class="hdr">
 <div class="wrap nav">
  <a href="/" aria-label="Guia de Santa Rita"><img src="/img/guia/guia-logo-blanco-hd.png" alt="Guia de Santa Rita"></a>
  <span class="x">+</span>
  <a href="/conecta/" aria-label="Conecta Santa Rita"><img class="cx" src="/img/guia/divulgacao/marca/conecta-santa-rita-logo-transparente.png" alt="Conecta Santa Rita"></a>
  <span class="sp"></span>
  <div class="seg" role="group" aria-label="Idioma"><button type="button" data-ui="es">ES</button><button type="button" data-ui="pt">PT</button></div>
 </div>
 <nav class="cats" id="cats"></nav>
</header>

<div class="hero"><div class="wrap">
 <span class="kick"><span data-l="pt">MATERIAIS OFICIAIS</span><span data-l="es">MATERIALES OFICIALES</span></span>
 <h1><span data-l="pt">Central de Divulgação<br><b>Guía Santa Rita</b></span><span data-l="es">Central de Difusión<br><b>Guía Santa Rita</b></span></h1>
 <p class="lead"><span data-l="pt">Logos, artes, vídeos e textos da Guia de Santa Rita e do Conecta Santa Rita, em português e espanhol. Escolha, baixe em alta qualidade e compartilhe no Instagram e no WhatsApp.</span><span data-l="es">Logos, artes, videos y textos de la Guía de Santa Rita y de Conecta Santa Rita, en español y portugués. Elegí, descargá en alta calidad y compartí en Instagram y WhatsApp.</span></p>
 <div class="duo"><img src="/img/guia/divulgacao/marca/guia-santa-rita-logo-cor.png" alt="Guia de Santa Rita"><b>+</b><img src="/img/guia/divulgacao/marca/conecta-santa-rita-logo-transparente.png" alt="Conecta Santa Rita"></div>
 <div class="acts">
  <a class="btn w" href="#s1"><svg class="i" viewBox="0 0 24 24"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg><span data-l="pt">Baixar logos</span><span data-l="es">Descargar logos</span></a>
  <a class="btn g" id="heroGrp" href="https://chat.whatsapp.com/KRi7StAO4sRIJ6szXvZvpq" target="_blank" rel="noopener"><svg class="i" viewBox="0 0 24 24"><path d="M20.5 12a8.5 8.5 0 0 1-12.6 7.4L3.5 20.5l1.2-4.2A8.5 8.5 0 1 1 20.5 12z"/></svg><span data-l="pt">Entrar no grupo</span><span data-l="es">Entrar al grupo</span></a>
  <button class="btn o" type="button" id="shareCentral"><svg class="i" viewBox="0 0 24 24"><circle cx="6" cy="12" r="2.6"/><circle cx="18" cy="6" r="2.6"/><circle cx="18" cy="18" r="2.6"/><path d="M8.3 10.8l7.4-3.6M8.3 13.2l7.4 3.6"/></svg><span data-l="pt">Compartilhar a Central</span><span data-l="es">Compartir la Central</span></button>
 </div>
 <div class="kit"><button class="btn w" type="button" id="kitAll"><svg class="i" viewBox="0 0 24 24"><path d="M12 4v11M7 10l5 5 5-5M5 20h14"/></svg><span data-l="pt">Baixar o kit completo (ZIP)</span><span data-l="es">Descargar el kit completo (ZIP)</span></button></div>
 <div class="stats" id="stats"></div>
</div></div>

<div class="ml"><div class="wrap">
 <small><span data-l="pt">Idioma das artes:</span><span data-l="es">Idioma de las artes:</span></small>
 <label class="srch"><svg class="i" viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4.2-4.2"/></svg><input id="q" type="search" placeholder="Buscar" aria-label="Buscar"></label>
 <div class="seg" role="group" id="mlang"><button type="button" data-m="pt">🇧🇷 Português</button><button type="button" data-m="es">🇵🇾 Español</button><button type="button" data-m="all"><span data-l="pt">Os dois</span><span data-l="es">Los dos</span></button></div>
</div></div>

<main class="wrap" id="main"></main>

<footer><div class="wrap">
 <div class="duo"><img src="/img/guia/divulgacao/marca/guia-santa-rita-logo-cor.png" alt=""><b>+</b><img src="/img/guia/divulgacao/marca/conecta-santa-rita-logo-transparente.png" alt=""></div>
 <p><span data-l="pt">Central de Divulgação da Guia de Santa Rita e do Conecta Santa Rita. Os materiais podem ser usados livremente para divulgar a Guia, o Conecta e os negócios da cidade, sem alterar os logotipos.</span><span data-l="es">Central de Difusión de la Guía de Santa Rita y de Conecta Santa Rita. Los materiales se pueden usar libremente para difundir la Guía, Conecta y los negocios de la ciudad, sin modificar los logotipos.</span></p>
 <p style="margin-top:10px"><a href="/">guiadesantarita.com</a> · <a href="/conecta/">Conecta Santa Rita</a> · <a href="https://instagram.com/guiasantarita" target="_blank" rel="noopener">@guiasantarita</a> · <a href="https://instagram.com/conecta_santaritapy" target="_blank" rel="noopener">@conecta_santaritapy</a></p>
</div></footer>

<div class="lb" id="lb" role="dialog" aria-modal="true"><div class="t" id="lbT"></div><div id="lbM"></div><div class="bar" id="lbB"></div></div>
<div class="toast" id="toast"></div>
<div class="prog" id="prog"><b id="progT"></b><i><b id="progB"></b></i></div>

<script>
(()=>{
const A='/img/guia/divulgacao/', SITE='https://guiadesantarita.com', CENTRAL=SITE+'/divulgacao/';
const GRUPO='https://chat.whatsapp.com/KRi7StAO4sRIJ6szXvZvpq', WA='595982086171';
const GRUPO2='https://chat.whatsapp.com/LHA5SDxsDEEAcynJYgRyvS', GRUPO2S='https://guiadesantarita.com/empleos';
const SZ=/*SZ*/{"app/icone-guia-512.png":68977,"app/imagem-destaque-1024x500.png":601211,"app/tela-1-inicio-es.jpg":297213,"app/tela-1-inicio-pt.jpg":297866,"app/tela-2-comer-es.jpg":226546,"app/tela-2-comer-pt.jpg":235730,"app/tela-3-abertos-es.jpg":203793,"app/tela-3-abertos-pt.jpg":199481,"app/tela-4-categorias-es.jpg":188148,"app/tela-4-categorias-pt.jpg":182640,"app/tela-5-conecta-es.jpg":265824,"app/tela-5-conecta-pt.jpg":265878,"apresentacao-guia-conecta-pt.pdf":4686873,"aprovados/boas-vindas-sq-es.jpg":132612,"aprovados/boas-vindas-sq-pt.jpg":130045,"aprovados/braz-story-es.jpg":205217,"aprovados/braz-story-pt.jpg":201973,"aprovados/cena-story-es.jpg":314014,"aprovados/empresarios-sq-es.jpg":174693,"aprovados/empresarios-sq-pt.jpg":176074,"aprovados/empresas-story-pt.jpg":370851,"aprovados/grupo-feed-es.jpg":252892,"aprovados/grupo-feed-pt.jpg":252272,"aprovados/grupo-story-es.jpg":362755,"aprovados/grupo-story-pt.jpg":361260,"aprovados/guia-cara-nova-story-pt.jpg":279541,"aprovados/guia-celular-story-pt.jpg":292002,"aprovados/guia-tudo-story-pt.jpg":243894,"aprovados/parceria-conecta-feed-pt.jpg":208243,"aprovados/parceria-conecta-story-pt.jpg":320503,"aprovados/parceria-guia-feed-pt.jpg":214306,"aprovados/parceria-guia-story-pt.jpg":284311,"aprovados/pdg-feed-es.jpg":274627,"aprovados/pdg-feed-pt.jpg":272765,"aprovados/pdg-story-es.jpg":393709,"aprovados/pdg-story-pt.jpg":390374,"aprovados/promo-fim-ano-sq-es.jpg":181638,"aprovados/promo-fim-ano-sq-pt.jpg":180192,"aprovados/promo-fim-ano-story-es.jpg":309952,"aprovados/promo-fim-ano-story-pt.jpg":307025,"c-emp-banner-es.jpg":368168,"c-emp-banner-pt.jpg":368226,"c-emp-feed-es.jpg":263909,"c-emp-feed-pt.jpg":264373,"c-emp-flyer-es.jpg":905045,"c-emp-flyer-pt.jpg":906306,"c-emp-sq-es.jpg":225834,"c-emp-sq-pt.jpg":226157,"c-emp-story-es.jpg":334929,"c-emp-story-pt.jpg":334747,"c-inst-banner-es.jpg":213234,"c-inst-banner-pt.jpg":211097,"c-inst-feed-es.jpg":165319,"c-inst-feed-pt.jpg":164368,"c-inst-flyer-es.jpg":608672,"c-inst-flyer-pt.jpg":599663,"c-inst-sq-es.jpg":165442,"c-inst-sq-pt.jpg":163727,"c-inst-story-es.jpg":234710,"c-inst-story-pt.jpg":242044,"c-pub-banner-es.jpg":169671,"c-pub-banner-pt.jpg":173748,"c-pub-feed-es.jpg":167953,"c-pub-feed-pt.jpg":173077,"c-pub-flyer-es.jpg":567412,"c-pub-flyer-pt.jpg":583444,"c-pub-sq-es.jpg":137700,"c-pub-sq-pt.jpg":141166,"c-pub-story-es.jpg":237612,"c-pub-story-pt.jpg":243805,"c-usos-banner-es.jpg":245742,"c-usos-banner-pt.jpg":240718,"c-usos-feed-es.jpg":198891,"c-usos-feed-pt.jpg":201003,"c-usos-flyer-es.jpg":695170,"c-usos-flyer-pt.jpg":700831,"c-usos-sq-es.jpg":175589,"c-usos-sq-pt.jpg":176244,"c-usos-story-es.jpg":295963,"c-usos-story-pt.jpg":297806,"cx-agenda-banner-es.jpg":186753,"cx-agenda-banner-pt.jpg":189354,"cx-agenda-feed-es.jpg":161223,"cx-agenda-feed-pt.jpg":164368,"cx-agenda-flyer-es.jpg":570713,"cx-agenda-flyer-pt.jpg":578886,"cx-agenda-sq-es.jpg":156630,"cx-agenda-sq-pt.jpg":155748,"cx-agenda-story-es.jpg":226299,"cx-agenda-story-pt.jpg":229896,"cx-cla-banner-es.jpg":152447,"cx-cla-banner-pt.jpg":151025,"cx-cla-feed-es.jpg":130048,"cx-cla-feed-pt.jpg":129021,"cx-cla-flyer-es.jpg":454757,"cx-cla-flyer-pt.jpg":452987,"cx-cla-sq-es.jpg":129903,"cx-cla-sq-pt.jpg":132438,"cx-cla-story-es.jpg":187618,"cx-cla-story-pt.jpg":186210,"cx-cnx-banner-es.jpg":154509,"cx-cnx-banner-pt.jpg":151492,"cx-cnx-feed-es.jpg":133059,"cx-cnx-feed-pt.jpg":132053,"cx-cnx-flyer-es.jpg":474082,"cx-cnx-flyer-pt.jpg":462772,"cx-cnx-sq-es.jpg":133597,"cx-cnx-sq-pt.jpg":129807,"cx-cnx-story-es.jpg":195448,"cx-cnx-story-pt.jpg":189882,"cx-com-banner-es.jpg":152913,"cx-com-banner-pt.jpg":151827,"cx-com-feed-es.jpg":136289,"cx-com-feed-pt.jpg":136152,"cx-com-flyer-es.jpg":473259,"cx-com-flyer-pt.jpg":468561,"cx-com-sq-es.jpg":135873,"cx-com-sq-pt.jpg":134500,"cx-com-story-es.jpg":194990,"cx-com-story-pt.jpg":191974,"cx-emp-banner-es.jpg":157031,"cx-emp-banner-pt.jpg":159894,"cx-emp-feed-es.jpg":138049,"cx-emp-feed-pt.jpg":146791,"cx-emp-flyer-es.jpg":485384,"cx-emp-flyer-pt.jpg":504011,"cx-emp-sq-es.jpg":140612,"cx-emp-sq-pt.jpg":140918,"cx-emp-story-es.jpg":199819,"cx-emp-story-pt.jpg":209621,"cx-eve-banner-es.jpg":158086,"cx-eve-banner-pt.jpg":160133,"cx-eve-feed-es.jpg":136934,"cx-eve-feed-pt.jpg":139888,"cx-eve-flyer-es.jpg":465841,"cx-eve-flyer-pt.jpg":474035,"cx-eve-sq-es.jpg":135296,"cx-eve-sq-pt.jpg":137971,"cx-eve-story-es.jpg":199372,"cx-eve-story-pt.jpg":202997,"cx-g-busco-banner-es.jpg":179319,"cx-g-busco-banner-pt.jpg":189801,"cx-g-busco-feed-es.jpg":185132,"cx-g-busco-feed-pt.jpg":187108,"cx-g-busco-flyer-es.jpg":615983,"cx-g-busco-flyer-pt.jpg":621018,"cx-g-busco-sq-es.jpg":165415,"cx-g-busco-sq-pt.jpg":163163,"cx-g-busco-story-es.jpg":256362,"cx-g-busco-story-pt.jpg":259113,"cx-g-regras-banner-es.jpg":263603,"cx-g-regras-banner-pt.jpg":259731,"cx-g-regras-feed-es.jpg":217003,"cx-g-regras-feed-pt.jpg":213682,"cx-g-regras-flyer-es.jpg":724362,"cx-g-regras-flyer-pt.jpg":716857,"cx-g-regras-sq-es.jpg":193737,"cx-g-regras-sq-pt.jpg":190859,"cx-g-regras-story-es.jpg":301009,"cx-g-regras-story-pt.jpg":297840,"cx-g-vaga-banner-es.jpg":242566,"cx-g-vaga-banner-pt.jpg":239332,"cx-g-vaga-feed-es.jpg":200021,"cx-g-vaga-feed-pt.jpg":196550,"cx-g-vaga-flyer-es.jpg":670156,"cx-g-vaga-flyer-pt.jpg":665440,"cx-g-vaga-sq-es.jpg":182596,"cx-g-vaga-sq-pt.jpg":181620,"cx-g-vaga-story-es.jpg":285913,"cx-g-vaga-story-pt.jpg":281301,"cx-grupo-banner-es.jpg":190581,"cx-grupo-banner-pt.jpg":188417,"cx-grupo-feed-es.jpg":218553,"cx-grupo-feed-pt.jpg":216619,"cx-grupo-flyer-es.jpg":702861,"cx-grupo-flyer-pt.jpg":698250,"cx-grupo-sq-es.jpg":164593,"cx-grupo-sq-pt.jpg":162900,"cx-grupo-story-es.jpg":291830,"cx-grupo-story-pt.jpg":289218,"cx-insta-banner-es.jpg":190568,"cx-insta-banner-pt.jpg":188144,"cx-insta-feed-es.jpg":169145,"cx-insta-feed-pt.jpg":166727,"cx-insta-flyer-es.jpg":582613,"cx-insta-flyer-pt.jpg":575624,"cx-insta-sq-es.jpg":153428,"cx-insta-sq-pt.jpg":150755,"cx-insta-story-es.jpg":238129,"cx-insta-story-pt.jpg":234272,"cx-opo-banner-es.jpg":154489,"cx-opo-banner-pt.jpg":155281,"cx-opo-feed-es.jpg":135604,"cx-opo-feed-pt.jpg":136737,"cx-opo-flyer-es.jpg":469054,"cx-opo-flyer-pt.jpg":471801,"cx-opo-sq-es.jpg":118787,"cx-opo-sq-pt.jpg":119242,"cx-opo-story-es.jpg":193692,"cx-opo-story-pt.jpg":195168,"cx-venda-banner-es.jpg":184201,"cx-venda-banner-pt.jpg":184159,"cx-venda-feed-es.jpg":157847,"cx-venda-feed-pt.jpg":159111,"cx-venda-flyer-es.jpg":580309,"cx-venda-flyer-pt.jpg":583405,"cx-venda-sq-es.jpg":157302,"cx-venda-sq-pt.jpg":157820,"cx-venda-story-es.jpg":227160,"cx-venda-story-pt.jpg":227462,"g-aberto-banner-es.jpg":208216,"g-aberto-banner-pt.jpg":203123,"g-aberto-feed-es.jpg":174764,"g-aberto-feed-pt.jpg":170806,"g-aberto-flyer-es.jpg":598427,"g-aberto-flyer-pt.jpg":581858,"g-aberto-sq-es.jpg":150773,"g-aberto-sq-pt.jpg":143817,"g-aberto-story-es.jpg":259996,"g-aberto-story-pt.jpg":252206,"g-anuncie-banner-es.jpg":268957,"g-anuncie-banner-pt.jpg":264986,"g-anuncie-feed-es.jpg":219040,"g-anuncie-feed-pt.jpg":218651,"g-anuncie-flyer-es.jpg":792437,"g-anuncie-flyer-pt.jpg":780510,"g-anuncie-sq-es.jpg":193261,"g-anuncie-sq-pt.jpg":193017,"g-anuncie-story-es.jpg":323632,"g-anuncie-story-pt.jpg":324344,"g-ben-banner-es.jpg":183372,"g-ben-banner-pt.jpg":193457,"g-ben-feed-es.jpg":161431,"g-ben-feed-pt.jpg":170097,"g-ben-flyer-es.jpg":527582,"g-ben-flyer-pt.jpg":551210,"g-ben-sq-es.jpg":139500,"g-ben-sq-pt.jpg":147352,"g-ben-story-es.jpg":221407,"g-ben-story-pt.jpg":230857,"g-cad-banner-es.jpg":186029,"g-cad-banner-pt.jpg":204672,"g-cad-feed-es.jpg":181643,"g-cad-feed-pt.jpg":193462,"g-cad-flyer-es.jpg":572097,"g-cad-flyer-pt.jpg":606706,"g-cad-sq-es.jpg":144693,"g-cad-sq-pt.jpg":147499,"g-cad-story-es.jpg":226581,"g-cad-story-pt.jpg":251837,"g-chega-banner-es.jpg":391876,"g-chega-banner-pt.jpg":394639,"g-chega-feed-es.jpg":274580,"g-chega-feed-pt.jpg":274420,"g-chega-flyer-es.jpg":1000345,"g-chega-flyer-pt.jpg":973979,"g-chega-sq-es.jpg":234355,"g-chega-sq-pt.jpg":233991,"g-chega-story-es.jpg":348556,"g-chega-story-pt.jpg":349214,"g-com-banner-es.jpg":221573,"g-com-banner-pt.jpg":218727,"g-com-feed-es.jpg":193955,"g-com-feed-pt.jpg":191436,"g-com-flyer-es.jpg":659744,"g-com-flyer-pt.jpg":651813,"g-com-sq-es.jpg":171155,"g-com-sq-pt.jpg":164330,"g-com-story-es.jpg":279665,"g-com-story-pt.jpg":271598,"g-comer-banner-es.jpg":215447,"g-comer-banner-pt.jpg":214884,"g-comer-feed-es.jpg":178762,"g-comer-feed-pt.jpg":177231,"g-comer-flyer-es.jpg":602822,"g-comer-flyer-pt.jpg":597741,"g-comer-sq-es.jpg":148210,"g-comer-sq-pt.jpg":151880,"g-comer-story-es.jpg":263853,"g-comer-story-pt.jpg":259789,"g-emp-banner-es.jpg":369287,"g-emp-banner-pt.jpg":370492,"g-emp-feed-es.jpg":273126,"g-emp-feed-pt.jpg":274822,"g-emp-flyer-es.jpg":935247,"g-emp-flyer-pt.jpg":938904,"g-emp-sq-es.jpg":230183,"g-emp-sq-pt.jpg":231777,"g-emp-story-es.jpg":334987,"g-emp-story-pt.jpg":334100,"g-idiomas-banner-es.jpg":187727,"g-idiomas-banner-pt.jpg":187900,"g-idiomas-feed-es.jpg":160186,"g-idiomas-feed-pt.jpg":161309,"g-idiomas-flyer-es.jpg":562839,"g-idiomas-flyer-pt.jpg":563001,"g-idiomas-sq-es.jpg":148266,"g-idiomas-sq-pt.jpg":148137,"g-idiomas-story-es.jpg":227403,"g-idiomas-story-pt.jpg":227353,"g-indique-banner-es.jpg":179968,"g-indique-banner-pt.jpg":181573,"g-indique-feed-es.jpg":162823,"g-indique-feed-pt.jpg":162728,"g-indique-flyer-es.jpg":568827,"g-indique-flyer-pt.jpg":565339,"g-indique-sq-es.jpg":147000,"g-indique-sq-pt.jpg":148081,"g-indique-story-es.jpg":229203,"g-indique-story-pt.jpg":229367,"g-inst-banner-es.jpg":245592,"g-inst-banner-pt.jpg":241934,"g-inst-feed-es.jpg":204495,"g-inst-feed-pt.jpg":200477,"g-inst-flyer-es.jpg":702841,"g-inst-flyer-pt.jpg":693344,"g-inst-sq-es.jpg":167343,"g-inst-sq-pt.jpg":173505,"g-inst-story-es.jpg":289984,"g-inst-story-pt.jpg":298418,"g-insta-banner-es.jpg":178894,"g-insta-banner-pt.jpg":177790,"g-insta-feed-es.jpg":157539,"g-insta-feed-pt.jpg":154083,"g-insta-flyer-es.jpg":550030,"g-insta-flyer-pt.jpg":538228,"g-insta-sq-es.jpg":143366,"g-insta-sq-pt.jpg":143720,"g-insta-story-es.jpg":220975,"g-insta-story-pt.jpg":214337,"g-par-banner-es.jpg":198542,"g-par-banner-pt.jpg":198795,"g-par-feed-es.jpg":157636,"g-par-feed-pt.jpg":158023,"g-par-flyer-es.jpg":590611,"g-par-flyer-pt.jpg":593831,"g-par-sq-es.jpg":136207,"g-par-sq-pt.jpg":136972,"g-par-story-es.jpg":239503,"g-par-story-pt.jpg":239981,"g-selo-banner-es.jpg":154685,"g-selo-banner-pt.jpg":153615,"g-selo-feed-es.jpg":129772,"g-selo-feed-pt.jpg":128015,"g-selo-flyer-es.jpg":407900,"g-selo-flyer-pt.jpg":406079,"g-selo-sq-es.jpg":117953,"g-selo-sq-pt.jpg":117176,"g-selo-story-es.jpg":187281,"g-selo-story-pt.jpg":185649,"g-serv-banner-es.jpg":176895,"g-serv-banner-pt.jpg":175274,"g-serv-feed-es.jpg":163590,"g-serv-feed-pt.jpg":161514,"g-serv-flyer-es.jpg":529556,"g-serv-flyer-pt.jpg":525980,"g-serv-sq-es.jpg":136928,"g-serv-sq-pt.jpg":135322,"g-serv-story-es.jpg":221981,"g-serv-story-pt.jpg":219077,"g-td-banner-es.jpg":181691,"g-td-banner-pt.jpg":182175,"g-td-feed-es.jpg":166108,"g-td-feed-pt.jpg":165714,"g-td-flyer-es.jpg":588099,"g-td-flyer-pt.jpg":588486,"g-td-sq-es.jpg":147245,"g-td-sq-pt.jpg":147201,"g-td-story-es.jpg":239970,"g-td-story-pt.jpg":240520,"g-topo-banner-es.jpg":190935,"g-topo-banner-pt.jpg":186514,"g-topo-feed-es.jpg":168608,"g-topo-feed-pt.jpg":170793,"g-topo-flyer-es.jpg":594172,"g-topo-flyer-pt.jpg":597225,"g-topo-sq-es.jpg":159585,"g-topo-sq-pt.jpg":156380,"g-topo-story-es.jpg":239334,"g-topo-story-pt.jpg":241798,"g-util-banner-es.jpg":158452,"g-util-banner-pt.jpg":165040,"g-util-feed-es.jpg":150500,"g-util-feed-pt.jpg":158628,"g-util-flyer-es.jpg":474349,"g-util-flyer-pt.jpg":494547,"g-util-sq-es.jpg":126045,"g-util-sq-pt.jpg":128508,"g-util-story-es.jpg":204624,"g-util-story-pt.jpg":212497,"g-vitrix-banner-es.jpg":186867,"g-vitrix-banner-pt.jpg":188251,"g-vitrix-feed-es.jpg":175548,"g-vitrix-feed-pt.jpg":175282,"g-vitrix-flyer-es.jpg":602637,"g-vitrix-flyer-pt.jpg":606546,"g-vitrix-sq-es.jpg":159666,"g-vitrix-sq-pt.jpg":160766,"g-vitrix-story-es.jpg":238335,"g-vitrix-story-pt.jpg":240802,"impressao/cartao-visita-frente-es.jpg":64126,"impressao/cartao-visita-frente-pt.jpg":62902,"impressao/cartao-visita-verso-es.jpg":99356,"impressao/cartao-visita-verso-pt.jpg":99183,"impressao/rollup-85x200-es.jpg":849433,"impressao/rollup-85x200-pt.jpg":833731,"manual-identidad-visual-es.pdf":9593382,"manual-identidade-visual-pt.pdf":9601925,"marca/conecta-empleos-oportunidades-logo-fundo-branco.png":595977,"marca/conecta-empleos-oportunidades-logo-transparente.png":837451,"marca/conecta-santa-rita-logo-completo.png":1175287,"marca/conecta-santa-rita-logo-transparente.png":899642,"marca/guia-santa-rita-logo-branco.png":409544,"marca/guia-santa-rita-logo-cor.png":560256,"marca/parceria-guia-conecta-logo-fundo-branco.png":1254902,"marca/parceria-guia-conecta-logo-fundo-roxo.png":2119000,"marca/parceria-guia-conecta-logo-transparente.png":1596356,"p-com-banner-es.jpg":207025,"p-com-banner-pt.jpg":208998,"p-com-feed-es.jpg":202589,"p-com-feed-pt.jpg":204428,"p-com-flyer-es.jpg":628236,"p-com-flyer-pt.jpg":637771,"p-com-sq-es.jpg":164413,"p-com-sq-pt.jpg":165660,"p-com-story-es.jpg":265561,"p-com-story-pt.jpg":268956,"p-uniao-banner-es.jpg":216196,"p-uniao-banner-pt.jpg":217207,"p-uniao-feed-es.jpg":214001,"p-uniao-feed-pt.jpg":214359,"p-uniao-flyer-es.jpg":648472,"p-uniao-flyer-pt.jpg":655000,"p-uniao-sq-es.jpg":174844,"p-uniao-sq-pt.jpg":176474,"p-uniao-story-es.jpg":283480,"p-uniao-story-pt.jpg":285586,"presentacion-guia-conecta-es.pdf":4669717,"qr/qr-central-divulgacao.png":5376,"qr/qr-conecta-santa-rita.png":5391,"qr/qr-grupo-conecta-empleos.png":6314,"qr/qr-grupo-oficial-whatsapp.png":5364,"qr/qr-guia-santa-rita.png":5116,"qr/qr-para-negocios.png":5390,"redes/capa-facebook-conecta-es.jpg":117392,"redes/capa-facebook-conecta-pt.jpg":118669,"redes/capa-facebook-guia-es.jpg":108256,"redes/capa-facebook-guia-pt.jpg":114328,"redes/capa-facebook-parceria-es.jpg":97300,"redes/capa-facebook-parceria-pt.jpg":97300,"redes/carrossel-conecta-1-es.jpg":184363,"redes/carrossel-conecta-1-pt.jpg":187634,"redes/carrossel-conecta-2-es.jpg":168307,"redes/carrossel-conecta-2-pt.jpg":165213,"redes/carrossel-conecta-3-es.jpg":149055,"redes/carrossel-conecta-3-pt.jpg":153130,"redes/carrossel-conecta-4-es.jpg":141844,"redes/carrossel-conecta-4-pt.jpg":141481,"redes/carrossel-conecta-5-es.jpg":147433,"redes/carrossel-conecta-5-pt.jpg":150253,"redes/carrossel-guia-1-es.jpg":185230,"redes/carrossel-guia-1-pt.jpg":187282,"redes/carrossel-guia-2-es.jpg":171941,"redes/carrossel-guia-2-pt.jpg":171389,"redes/carrossel-guia-3-es.jpg":160277,"redes/carrossel-guia-3-pt.jpg":157970,"redes/carrossel-guia-4-es.jpg":166692,"redes/carrossel-guia-4-pt.jpg":167982,"redes/carrossel-guia-5-es.jpg":164860,"redes/carrossel-guia-5-pt.jpg":160284,"redes/destaque-conecta-classificados.png":248204,"redes/destaque-conecta-comunidade.png":250184,"redes/destaque-conecta-conexoes.png":255968,"redes/destaque-conecta-empregos.png":247977,"redes/destaque-conecta-eventos.png":249167,"redes/destaque-conecta-oportunidades.png":251313,"redes/destaque-guia-abertos.png":508723,"redes/destaque-guia-comer.png":501023,"redes/destaque-guia-delivery.png":502970,"redes/destaque-guia-dicas.png":506545,"redes/destaque-guia-eventos.png":503790,"redes/destaque-guia-grupo.png":514083,"redes/destaque-guia-negocios.png":503628,"redes/destaque-guia-novos.png":507867,"redes/destaque-guia-parceiros.png":506316,"redes/destaque-guia-promocoes.png":502771,"redes/foto-perfil-conecta.png":427070,"redes/foto-perfil-grupo-conecta.png":444269,"redes/foto-perfil-grupo-guia.png":419462,"redes/foto-perfil-guia.png":405606,"video-guia-30s-es.mp4":5215310,"video-guia-30s-pt.mp4":5109657,"video-guia-status-1min25-es.mp4":8760686,"video-guia-status-1min25-pt.mp4":8517896,"video-guia-stories-58s-es.mp4":5825420,"video-guia-stories-58s-pt.mp4":5678671,"w-grupo-banner-es.jpg":163608,"w-grupo-banner-pt.jpg":162665,"w-grupo-feed-es.jpg":181057,"w-grupo-feed-pt.jpg":180352,"w-grupo-flyer-es.jpg":539717,"w-grupo-flyer-pt.jpg":537625,"w-grupo-sq-es.jpg":136004,"w-grupo-sq-pt.jpg":135614,"w-grupo-story-es.jpg":237612,"w-grupo-story-pt.jpg":236885}/*SZ*/;
const html=document.documentElement;
let UI=(()=>{try{const s=localStorage.getItem('gsrL');if(s==='pt'||s==='es')return s}catch(e){}return /^pt/i.test(navigator.language||'')?'pt':'es'})();
let ML=UI;
const t=(pt,es)=>UI==='pt'?pt:es;
const kb=n=>n>=1048576?(n/1048576).toFixed(1).replace('.',',')+' MB':Math.max(1,Math.round(n/1024))+' KB';
const ICO={
dl:'<path d="M12 4v11M7 10l5 5 5-5M5 20h14"/>',sh:'<circle cx="6" cy="12" r="2.6"/><circle cx="18" cy="6" r="2.6"/><circle cx="18" cy="18" r="2.6"/><path d="M8.3 10.8l7.4-3.6M8.3 13.2l7.4 3.6"/>',
eye:'<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',cp:'<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V5a1 1 0 0 0-1-1H5a1 1 0 0 0-1 1v10a1 1 0 0 0 1 1h3"/>',
wa:'<path d="M20.5 12a8.5 8.5 0 0 1-12.6 7.4L3.5 20.5l1.2-4.2A8.5 8.5 0 1 1 20.5 12z"/><path d="M9 8.5c0 3.5 3 6.5 6.5 6.5l1-1.6-2-1-.9.9c-1-.5-2-1.5-2.4-2.4l.9-.9-1-2-1.6 1z"/>',
emp:'<rect x="3" y="7" width="18" height="13" rx="2.5"/><path d="M8.5 7V5.5A1.5 1.5 0 0 1 10 4h4a1.5 1.5 0 0 1 1.5 1.5V7M3 12.5h18"/>',opo:'<path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11v5c2 2 10 2 12 0v-5M22 9v6"/>',com:'<path d="M3 11v3l11 4V7L3 11z"/><path d="M14 9.5a3 3 0 0 1 0 5M6 14.5l1 4.5h3l-1-3.5"/>',cla:'<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.6"/>',eve:'<rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M3 10h18M8 3v4M16 3v4"/>',cnx:'<circle cx="6" cy="12" r="2.6"/><circle cx="18" cy="6" r="2.6"/><circle cx="18" cy="18" r="2.6"/><path d="M8.3 10.8l7.4-3.6M8.3 13.2l7.4 3.6"/>',
store:'<path d="M3 9l1.5-5h15L21 9"/><path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/><path d="M5 11.5V20h14v-8.5"/>',mega:'<path d="M3 11v3l11 4V7L3 11z"/><path d="M14 9.5a3 3 0 0 1 0 5"/>',hand:'<path d="M2 12l4-4 4 1 3-2 4 1 5 4"/><path d="M6 8l-4 4 6 6 2-1 2 1 2-1 2 1 4-4"/>',users:'<circle cx="9" cy="8" r="3.2"/><path d="M3 20c0-3.5 2.7-6 6-6s6 2.5 6 6"/><circle cx="17" cy="9" r="2.5"/><path d="M16.5 14c2.7.2 4.5 2.4 4.5 5.5"/>',chart:'<path d="M4 20V4M4 20h16"/><path d="M8 16v-4M12 16V8M16 16v-6"/>',rocket:'<path d="M5 19c1-3 2-4 4-4M14 4c3 0 6 3 6 6l-7 7-6-6z"/><circle cx="14.5" cy="9.5" r="1.6"/>',shield:'<path d="M12 3l8 3v6c0 4.5-3.4 8-8 9-4.6-1-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
globe:'<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.6 2.6 2.6 14.4 0 17M12 3.5c-2.6 2.6-2.6 14.4 0 17"/>',ig:'<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17" cy="7" r="1"/>',link:'<path d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1"/><path d="M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"/>'};
const ic=(k,c='i')=>'<svg class="'+c+'" viewBox="0 0 24 24">'+(ICO[k]||'')+'</svg>';

/* formatos */
const FM={story:{pt:'Story / Status',es:'Story / Estado',d:'1080 × 1920 px',w:'Instagram Story · WhatsApp Status'},feed:{pt:'Feed vertical',es:'Feed vertical',d:'1080 × 1350 px',w:'Instagram Feed 4:5'},sq:{pt:'Quadrado',es:'Cuadrado',d:'1080 × 1080 px',w:'Instagram / Facebook 1:1'},flyer:{pt:'Flyer A4',es:'Flyer A4',d:'2480 × 3508 px',w:'A4 300 dpi'},banner:{pt:'Banner',es:'Banner',d:'1920 × 1080 px',w:'16:9'}};
/* artes geradas: nome PT/ES e descrição */
const AR={
'g-inst':['Apresentação institucional da Guia','Presentación institucional de la Guía','O que é a Guia de Santa Rita, para toda a cidade.','Qué es la Guía de Santa Rita, para toda la ciudad.'],
'g-serv':['Serviços e negócios de Santa Rita','Servicios y negocios de Santa Rita','Difusão das categorias da Guia para o público.','Difusión de las categorías de la Guía para el público.'],
'g-com':['Divulgação para comerciantes','Publicidad para comerciantes','Por que o comércio deve estar na Guia.','Por qué el comercio tiene que estar en la Guía.'],
'g-cad':['Convite para cadastrar estabelecimentos','Invitación para registrar negocios','Passo a passo para entrar na Guia.','Paso a paso para entrar en la Guía.'],
'g-ben':['Benefícios de fazer parte da Guia','Beneficios de ser parte de la Guía','Seis motivos para estar na Guia.','Seis motivos para estar en la Guía.'],
'g-emp':['Divulgação para empresas','Publicidad para empresas','Presença profissional para empresas e profissionais.','Presencia profesional para empresas y profesionales.'],
'g-par':['Parceiros comerciais da Guia','Socios comerciales de la Guía','Formas de aparecer: Recomendado, Destacado, Slider, Vitrix e Tu Delivery (sem preços).','Formas de aparecer: Recomendado, Destacado, Slider, Vitrix y Tu Delivery (sin precios).'],
'c-inst':['Conecta Santa Rita: as 6 categorias','Conecta Santa Rita: las 6 categorías','Empregos, Oportunidades, Comunidade, Classificados, Eventos e Conexões.','Empleos, Oportunidades, Comunidad, Clasificados, Eventos y Conexiones.'],
'c-usos':['Como a população usa o Conecta','Cómo la gente usa Conecta','Divulgar vagas, encontrar serviços, anunciar e conectar pessoas.','Difundir empleos, encontrar servicios, anunciar y conectar personas.'],
'c-pub':['Como publicar no Conecta','Cómo publicar en Conecta','Publicar em 3 passos, grátis.','Publicar en 3 pasos, gratis.'],
'c-emp':['Conecta para empresas: vagas e eventos','Conecta para empresas: empleos y eventos','Para empresas divulgarem vagas, eventos e avisos.','Para que las empresas difundan empleos, eventos y avisos.'],
'p-uniao':['Apresentação da parceria Guia + Conecta','Presentación de la alianza Guía + Conecta','União pelo comércio local e pela comunidade.','Unión por el comercio local y la comunidad.'],
'p-com':['Parceria comercial Guia + Conecta','Alianza comercial Guía + Conecta','Negócio na Guia, oportunidades no Conecta.','Negocio en la Guía, oportunidades en Conecta.'],
'w-grupo':['Convite para o grupo oficial','Invitación al grupo oficial','Grupo Mercado & Negócios no WhatsApp.','Grupo Mercado & Negocios en WhatsApp.'],
'g-comer':['Onde comer agora?','¿Dónde comer ahora?','Café da manhã, almoço, lanche e janta, pelo horário.','Desayuno, almuerzo, merienda y cena, según el horario.'],
'g-aberto':['Aberto agora','Abierto ahora','Quem está aberto neste momento na cidade.','Quién está abierto en este momento en la ciudad.'],
'g-util':['Santa Rita útil: emergências e serviços','Santa Rita útil: emergencias y servicios','Emergências, saúde, farmácia de plantão, ônibus e feriados.','Emergencias, salud, farmacia de turno, ómnibus y feriados.'],
'g-selo':['Selo “Estamos na Guia” para negócios','Sello “Estamos en la Guía” para negocios','Para colar na porta ou no balcão e postar: o cliente aponta a câmera e encontra o negócio na Guia.','Para pegar en la puerta o el mostrador y publicar: el cliente apunta la cámara y encuentra el negocio en la Guía.'],
'cx-emp':['Conecta: Empregos','Conecta: Empleos','Vagas e pessoas procurando trabalho.','Vacantes y personas buscando trabajo.'],
'cx-opo':['Conecta: Oportunidades','Conecta: Oportunidades','Cursos, bolsas, voluntariado e negócios.','Cursos, becas, voluntariado y negocios.'],
'cx-com':['Conecta: Comunidade','Conecta: Comunidad','Avisos, perdidos e achados, doações.','Avisos, perdidos y encontrados, donaciones.'],
'cx-cla':['Conecta: Classificados','Conecta: Clasificados','Venda, aluguel, imóveis e veículos.','Venta, alquiler, inmuebles y vehículos.'],
'cx-eve':['Conecta: Eventos','Conecta: Eventos','Festas, feiras, cultos, esportes e a Agenda de Santa Rita.','Fiestas, ferias, cultos, deportes y la Agenda de Santa Rita.'],
'cx-cnx':['Conecta: Conexões','Conecta: Conexiones','Caronas, grupos, networking e parceiros.','Viajes compartidos, grupos, contactos y compañeros.'],
'g-anuncie':['Anuncie na Guia','Anunciá en la Guía','Recomendado, Destacado, Slider e relatório (sem preços).','Recomendado, Destacado, Slider e informe (sin precios).'],
'g-topo':['Destacado em primeiro','Destacado en primero','Seu negócio em primeiro lugar na categoria.','Tu negocio en primer lugar en su categoría.'],
'g-vitrix':['Catálogo Vitrix','Catálogo Vitrix','Catálogo com carrinho e pedido pronto no WhatsApp.','Catálogo con carrito y pedido listo por WhatsApp.'],
'g-td':['Tu Delivery','Tu Delivery','13 entregadores e mais de 8.200 entregas por mês.','13 repartidores y más de 8.200 entregas por mes.'],
'g-indique':['Indique um negócio','Indicá un negocio','Falta algum negócio na Guia? Indique e a gente coloca.','¿Falta algún negocio en la Guía? Indicalo y lo sumamos.'],
'g-idiomas':['Uma Guia, dois idiomas','Una Guía, dos idiomas','Português e espanhol, para brasileiros e paraguaios.','Español y portugués, para paraguayos y brasileños.'],
'g-chega':['Para quem chega em Santa Rita','Para quien llega a Santa Rita','Passo a passo para quem está se mudando.','Paso a paso para quien se está mudando.'],
'g-insta':['Siga a Guia no Instagram','Seguí a la Guía en Instagram','@guiasantarita: novidades todos os dias.','@guiasantarita: novedades todos los días.'],
'cx-agenda':['Agenda de Santa Rita','Agenda de Santa Rita','Tudo o que acontece na cidade, no Conecta.','Todo lo que pasa en la ciudad, en Conecta.'],
'cx-venda':['Vendendo alguma coisa?','¿Estás vendiendo algo?','Classificados grátis no Conecta.','Clasificados gratis en Conecta.'],
'cx-insta':['Siga o Conecta no Instagram','Seguí a Conecta en Instagram','@conecta_santaritapy: vagas, eventos e oportunidades.','@conecta_santaritapy: empleos, eventos y oportunidades.'],
'cx-grupo':['Convite: grupo de vagas do Conecta','Invitación: grupo de empleos de Conecta','Conecta Santa Rita | Empleos y Oportunidades no WhatsApp.','Conecta Santa Rita | Empleos y Oportunidades en WhatsApp.'],
'cx-g-regras':['Regras do grupo de vagas','Reglas del grupo de empleos','Para fixar e postar no grupo.','Para fijar y publicar en el grupo.'],
'cx-g-vaga':['Como publicar uma vaga no grupo','Cómo publicar una vacante en el grupo','Para empresas: vaga completa, candidatos no WhatsApp.','Para empresas: vacante completa, postulantes por WhatsApp.'],
'cx-g-busco':['Procurando emprego?','¿Buscás trabajo?','Para quem procura trabalho entrar no grupo.','Para que quien busca trabajo entre al grupo.']};
const ALLF=['story','feed','sq','flyer','banner'];
/* artes já aprovadas e publicadas antes (alguns só em PT) */
const AP={
'grupo':{n:['Grupo Mercado & Negócios (arte com foto da cidade)','Grupo Mercado & Negocios (arte con foto de la ciudad)'],f:{story:['pt','es'],feed:['pt','es']}},
'parceria-guia':{n:['Parceria: “Agora a Guia também conecta pessoas”','Alianza: “Agora a Guia também conecta pessoas”'],f:{story:['pt'],feed:['pt']}},
'parceria-conecta':{n:['Parceria: “Somos parte da Guia de Santa Rita”','Alianza: “Somos parte da Guia de Santa Rita”'],f:{story:['pt'],feed:['pt']}},
'empresarios':{n:['Post para empresários (celular com a Guia)','Post para empresarios (celular con la Guía)'],f:{sq:['pt','es']}},
'guia-tudo':{n:['“Santa Rita, tudo o que você procura em um só lugar”','“Santa Rita, tudo o que você procura em um só lugar”'],f:{story:['pt']}},
'guia-cara-nova':{n:['“A Guia está de cara nova”','“A Guia está de cara nova”'],f:{story:['pt']}},
'guia-celular':{n:['“Santa Rita inteira na palma da mão” (celular)','“Santa Rita inteira na palma da mão” (celular)'],f:{story:['pt']}},
'empresas':{n:['Empresas que já estão na Guia','Empresas que ya están en la Guía'],f:{story:['pt']}},
'cena':{n:['“¿Qué vamos a cenar hoy?”','“¿Qué vamos a cenar hoy?”'],f:{story:['es']}},
'boas-vindas':{n:['Boas-vindas ao grupo','Bienvenida al grupo'],f:{sq:['pt','es']}},
'pdg':{n:['Parceiro oficial Paraguai da Gente (imóveis e assessoria)','Socio oficial Paraguai da Gente (inmuebles y asesoría)'],f:{story:['pt','es'],feed:['pt','es']}},
'braz':{n:['Braz Farma: farmácia online na Guia (em breve)','Braz Farma: farmacia online en la Guía (muy pronto)'],f:{story:['pt','es']}},
'promo-fim-ano':{n:['🎄 Promoção de Fim de Ano: 20% OFF de 14 a 30/12 (com preços)','🎄 Promo de Fin de Año: 20% OFF del 14 al 30/12 (con precios)'],f:{story:['pt','es'],sq:['pt','es']}}};

/* nome de arquivo bonito no download */
const SLUG={'g-inst':'guia-institucional','g-serv':'guia-servicos-negocios','g-com':'guia-comerciantes','g-cad':'guia-cadastre-seu-negocio','g-ben':'guia-beneficios','g-emp':'guia-empresas','g-par':'guia-parceiros-comerciais','c-inst':'conecta-categorias','c-usos':'conecta-como-usar','c-pub':'conecta-como-publicar','c-emp':'conecta-empresas','p-uniao':'parceria-guia-conecta','p-com':'parceria-comercial','w-grupo':'grupo-oficial-whatsapp','g-comer':'guia-onde-comer-agora','g-aberto':'guia-aberto-agora','g-util':'guia-santa-rita-util','g-selo':'selo-estamos-na-guia','cx-emp':'conecta-empregos','cx-opo':'conecta-oportunidades','cx-com':'conecta-comunidade','cx-cla':'conecta-classificados','cx-eve':'conecta-eventos','cx-cnx':'conecta-conexoes','g-anuncie':'guia-anuncie','g-topo':'guia-destacado-em-primeiro','g-vitrix':'guia-catalogo-vitrix','g-td':'tu-delivery','g-indique':'guia-indique-um-negocio','g-idiomas':'guia-dois-idiomas','g-chega':'guia-para-quem-chega','g-insta':'guia-siga-no-instagram','cx-agenda':'conecta-agenda','cx-venda':'conecta-vendendo-algo','cx-insta':'conecta-siga-no-instagram','cx-grupo':'grupo-conecta-empleos-convite','cx-g-regras':'grupo-conecta-empleos-regras','cx-g-vaga':'grupo-conecta-empleos-publicar-vaga','cx-g-busco':'grupo-conecta-empleos-procurando-emprego'};
const FN={story:'story-status-1080x1920',feed:'feed-1080x1350',sq:'quadrado-1080x1080',flyer:'flyer-a4',banner:'banner-1920x1080'};
const file=(id,f,l)=>id.startsWith('ap:')?'aprovados/'+id.slice(3)+'-'+f+'-'+l+'.jpg':id+'-'+f+'-'+l+'.jpg';
const thumb=(id,f,l)=>id.startsWith('ap:')?'pv/ap-'+id.slice(3)+'-'+f+'-'+l+'.webp':'pv/'+id+'-'+f+'-'+l+'.webp';
const dname=(id,f,l)=>(id.startsWith('ap:')?'guia-'+id.slice(3):SLUG[id])+'-'+FN[f]+'-'+l+'.jpg';
const name=(id,l)=>id.startsWith('ap:')?AP[id.slice(3)].n[UI==='pt'?0:1]:AR[id][UI==='pt'?0:1];
const fmts=(id,l)=>id.startsWith('ap:')?Object.keys(AP[id.slice(3)].f).filter(f=>AP[id.slice(3)].f[f].includes(l)):ALLF;
const langs=id=>id.startsWith('ap:')?[...new Set(Object.values(AP[id.slice(3)].f).flat())]:['pt','es'];

/* cartão de arte */
function card(id,l,pref){
 const fs=fmts(id,l); let f=pref&&fs.includes(pref)?pref:fs[0];
 const d=AR[id]; const ds=d?d[UI==='pt'?2:3]:'';
 const el=document.createElement('article');el.className='card';el.dataset.lang=l;el.dataset.q=(name(id,'pt')+' '+(AR[id]?AR[id].join(' '):AP[id.slice(3)].n.join(' '))).toLowerCase();
 el.dataset.files=JSON.stringify(fs.map(x=>[A+file(id,x,l),dname(id,x,l)]));
 const draw=()=>{const fn=file(id,f,l);
  el.innerHTML='<button type="button" class="pv" aria-label="'+t('Ver em tamanho grande','Ver en tamaño grande')+'"><span class="lg '+l+'">'+(l==='pt'?'PORTUGUÊS':'ESPAÑOL')+'</span><img loading="lazy" src="'+A+thumb(id,f,l)+'" alt="'+name(id,l)+'"></button>'+
  '<div class="cb"><h3>'+name(id,l)+'</h3>'+(ds?'<p class="ds">'+ds+'</p>':'')+
  '<div class="fm">'+fs.map(x=>'<button type="button" data-f="'+x+'" aria-pressed="'+(x===f)+'">'+FM[x][UI]+'</button>').join('')+'</div>'+
  '<div class="meta"><span>'+t('Idioma','Idioma')+': <b>'+(l==='pt'?'Português':'Español')+'</b></span><span>'+t('Formato','Formato')+': <b>JPG · '+FM[f].w+'</b></span><span>'+t('Dimensões','Dimensiones')+': <b>'+FM[f].d+'</b></span>'+(SZ[fn]?'<span>'+kb(SZ[fn])+'</span>':'')+'</div>'+
  '<div class="row"><a class="btn p" href="'+A+fn+'" download="'+dname(id,f,l)+'">'+ic('dl')+t('Baixar','Descargar')+'</a><button type="button" class="btn l" data-share>'+ic('sh')+t('Compartilhar','Compartir')+'</button></div></div>';
  el.querySelectorAll('[data-f]').forEach(b=>b.onclick=()=>{f=b.dataset.f;draw()});
  el.querySelector('.pv').onclick=()=>view(A+fn,name(id,l)+' · '+FM[f][UI]+' · '+(l==='pt'?'PT':'ES'),dname(id,f,l));
  el.querySelector('[data-share]').onclick=()=>shareFile(A+fn,dname(id,f,l),name(id,l));
 };draw();return el}
function cards(ids,pref){const g=document.createElement('div');g.className='grid';ids.forEach(id=>langs(id).forEach(l=>g.append(card(id,l,pref))));return g}
/* lista compacta: uma linha por arte+idioma, botões por formato */
function table(ids,fs){const g=document.createElement('div');g.className='tbl';
 ids.forEach(id=>langs(id).forEach(l=>{const ok=fmts(id,l).filter(f=>fs.includes(f));if(!ok.length)return;
  const r=document.createElement('div');r.className='tr';r.dataset.lang=l;r.dataset.q=(AR[id]?AR[id].join(' '):AP[id.slice(3)].n.join(' ')).toLowerCase();r.dataset.files=JSON.stringify(ok.map(f=>[A+file(id,f,l),dname(id,f,l)]));
  r.innerHTML='<img loading="lazy" src="'+A+thumb(id,ok[0],l)+'" alt=""><div class="tt"><b>'+name(id,l)+'</b><span>'+(l==='pt'?'🇧🇷 Português':'🇵🇾 Español')+' · JPG</span></div><div class="dl">'+ok.map(f=>'<a href="'+A+file(id,f,l)+'" download="'+dname(id,f,l)+'">'+ic('dl')+FM[f][UI]+' <small>'+FM[f].d.replace(' px','')+'</small></a>').join('')+'</div>';
  r.querySelector('img').onclick=()=>view(A+file(id,ok[0],l),name(id,l),dname(id,ok[0],l));g.append(r)}));return g}
function one(o){const e=document.createElement('article');e.className='card';if(o.l)e.dataset.lang=o.l;e.dataset.q=(o.title+' '+(o.ds||'')).toLowerCase();if(!o.vid)e.dataset.files=JSON.stringify([[A+o.file,o.dn]]);
 e.innerHTML='<button type="button" class="pv"'+(o.h?' style="height:'+o.h+'px'+(o.bg?';background:'+o.bg:'')+'"':'')+'>'+(o.l?'<span class="lg '+o.l+'">'+(o.l==='pt'?'PORTUGUÊS':'ESPAÑOL')+'</span>':'')+'<img loading="lazy" src="'+A+o.thumb+'" alt=""'+' style="'+(o.flat?'box-shadow:none;background:none;':'')+(o.h?'max-height:'+(o.h-34)+'px':'')+'"></button><div class="cb"><h3>'+o.title+'</h3>'+(o.ds?'<p class="ds">'+o.ds+'</p>':'')+'<div class="meta">'+(o.l?'<span>'+t('Idioma','Idioma')+': <b>'+(o.l==='pt'?'Português':'Español')+'</b></span>':'')+'<span>'+t('Formato','Formato')+': <b>'+o.fmt+'</b></span>'+(o.dim?'<span>'+t('Dimensões','Dimensiones')+': <b>'+o.dim+'</b></span>':'')+(SZ[o.file]?'<span>'+kb(SZ[o.file])+'</span>':'')+'</div><div class="row">'+dlBtn(A+o.file,o.dn,t('Baixar','Descargar'))+'<button type="button" class="btn l" data-share>'+ic('sh')+t('Compartilhar','Compartir')+'</button></div></div>';
 e.querySelector('.pv').onclick=()=>o.pdf?open(A+o.file,'_blank'):view(A+o.file,o.title,o.dn,o.vid);
 e.querySelector('[data-share]').onclick=()=>shareFile(A+o.file,o.dn,o.title);return e}
function grid(items){const g=document.createElement('div');g.className='grid';g.style.marginTop='16px';items.forEach(o=>g.append(one(o)));return g}
function sub(s,h){const e=document.createElement('h3');e.className='subh';e.textContent=h;s.append(e)}
function sec(n,id,h,p){const s=document.createElement('section');s.id=id;s.innerHTML='<div class="sh"><span class="n">'+n+'</span><div style="flex:1"><h2>'+h+'</h2>'+(p?'<p>'+p+'</p>':'')+'</div></div><button type="button" class="zipb" data-zip>'+ic('dl')+t('Baixar tudo desta seção (ZIP)','Descargar todo de esta sección (ZIP)')+'</button>';s.querySelector('[data-zip]').onclick=()=>zip(s,h);return s}
function txList(L){const tx=document.createElement('div');tx.className='txs';
 L.forEach(x=>['pt','es'].forEach(l=>{const e=document.createElement('article');e.className='tx';e.dataset.lang=l;e.dataset.q=((UI==='pt'?x.k:x.e)+' '+x[l]).toLowerCase();
  e.innerHTML='<header><b>'+(UI==='pt'?x.k:x.e)+'</b><span class="lg '+l+'">'+l.toUpperCase()+'</span></header><pre></pre><div class="row"><button type="button" class="btn p" data-cp>'+ic('cp')+t('Copiar','Copiar')+'</button><button type="button" class="btn g" data-wa>'+ic('wa')+'WhatsApp</button></div>';
  e.querySelector('pre').textContent=x[l];
  e.querySelector('[data-cp]').onclick=ev=>copy(x[l],ev.currentTarget);e.querySelector('[data-wa]').onclick=()=>open('https://wa.me/?text='+encodeURIComponent(x[l]),'_blank');tx.append(e)}));
 return tx}
function dlBtn(href,dn,label,cls='btn p'){return '<a class="'+cls+'" href="'+href+'" download="'+dn+'">'+ic('dl')+label+'</a>'}

/* textos prontos */
const TX=[
{k:'Apresentação institucional da Guia',e:'Presentación institucional de la Guía',pt:`A Guia de Santa Rita é o guia digital da nossa cidade, em português e espanhol.

Num só lugar você encontra comércios, serviços, gastronomia, saúde, farmácias, telefones úteis, eventos e oportunidades de Santa Rita, com contato direto pelo WhatsApp.

Mostra quem está aberto agora, onde comer em cada horário e o que está acontecendo na cidade.

👉 guiadesantarita.com
Instagram: @guiasantarita`,es:`La Guía de Santa Rita es la guía digital de nuestra ciudad, en español y portugués.

En un solo lugar encontrás comercios, servicios, gastronomía, salud, farmacias, teléfonos útiles, eventos y oportunidades de Santa Rita, con contacto directo por WhatsApp.

Muestra quién está abierto ahora, dónde comer en cada horario y lo que está pasando en la ciudad.

👉 guiadesantarita.com
Instagram: @guiasantarita`},
{k:'Mensagem para comerciantes (WhatsApp)',e:'Mensaje para comerciantes (WhatsApp)',pt:`Olá, tudo bem? 👋
Você já conhece a *Guia de Santa Rita*? É o guia digital da nossa cidade, em português e espanhol: as pessoas entram para achar negócios, ver quem está aberto agora, onde comer e falar direto pelo WhatsApp.

Seu negócio pode aparecer lá:
✅ Na busca e na sua categoria
✅ Com botão direto para o seu WhatsApp
✅ Em "Aberto agora" quando você está atendendo
✅ Com um link próprio para colocar no seu Instagram

Dá uma olhada: guiadesantarita.com
Se tiver interesse, me responde aqui que eu te explico como funciona. 😉`,es:`¡Hola! ¿Cómo estás? 👋
¿Ya conocés la *Guía de Santa Rita*? Es la guía digital de nuestra ciudad, en español y portugués: la gente entra para encontrar negocios, ver quién está abierto ahora, dónde comer y escribir directo por WhatsApp.

Tu negocio puede aparecer ahí:
✅ En la búsqueda y en tu rubro
✅ Con botón directo a tu WhatsApp
✅ En "Abierto ahora" cuando estás atendiendo
✅ Con tu propio link para poner en tu Instagram

Mirala acá: guiadesantarita.com
Si te interesa, respondeme por acá y te explico cómo funciona. 😉`},
{k:'Mensagem para empresas',e:'Mensaje para empresas',pt:`Bom dia! Somos da *Guia de Santa Rita*, o guia digital da cidade em português e espanhol.

Queremos convidar a sua empresa para ter uma presença profissional na Guia:
🏢 Perfil com endereço, horários, mapa e fotos
📲 Botão direto para o WhatsApp da empresa
⭐ Selo "Recomendado pela Guia" e link próprio para o Instagram
📊 Relatório de visitas e contatos

E no *Conecta Santa Rita*, a parte da Guia para a comunidade, a empresa pode divulgar vagas de emprego, eventos e avisos.

Conheça: guiadesantarita.com/negocios
Fale com a gente: wa.me/595982086171`,es:`¡Buen día! Somos de la *Guía de Santa Rita*, la guía digital de la ciudad en español y portugués.

Queremos invitar a tu empresa a tener una presencia profesional en la Guía:
🏢 Perfil con dirección, horarios, mapa y fotos
📲 Botón directo al WhatsApp de la empresa
⭐ Sello "Recomendado por la Guía" y link propio para el Instagram
📊 Informe de visitas y contactos

Y en *Conecta Santa Rita*, la parte de la Guía para la comunidad, la empresa puede publicar vacantes de empleo, eventos y avisos.

Conocé más: guiadesantarita.com/negocios
Hablá con nosotros: wa.me/595982086171`},
{k:'Convite para cadastrar o estabelecimento',e:'Invitación para registrar el negocio',pt:`📍 Seu negócio já está na Guia de Santa Rita?

Coloque seu estabelecimento no guia digital da cidade e seja encontrado por quem procura, em português e espanhol.

1️⃣ Entre em guiadesantarita.com/negocios
2️⃣ Envie nome, endereço, horários e WhatsApp
3️⃣ A Guia confere e publica

Dúvidas? Chame a Guia no WhatsApp: 0982 086 171`,es:`📍 ¿Tu negocio ya está en la Guía de Santa Rita?

Poné tu negocio en la guía digital de la ciudad y que te encuentre quien busca, en español y portugués.

1️⃣ Entrá a guiadesantarita.com/negocios
2️⃣ Mandá nombre, dirección, horarios y WhatsApp
3️⃣ La Guía revisa y publica

¿Dudas? Escribile a la Guía por WhatsApp: 0982 086 171`},
{k:'Legenda: Conecta Santa Rita',e:'Texto: Conecta Santa Rita',pt:`O Conecta Santa Rita faz parte da Guia de Santa Rita 🤝

Aqui você encontra e publica vagas de emprego, coisas à venda, eventos, avisos e caronas da cidade.

É grátis: entre em guiadesantarita.com/conecta, toque em Publicar e receba os contatos direto no seu WhatsApp.

Conheça também a @guiasantarita, com os comércios e serviços de Santa Rita.

#ConectaSantaRita #SantaRita #SantaRitaPY #GuiaDeSantaRita #Classificados`,es:`Conecta Santa Rita es parte de la Guía de Santa Rita 🤝

Acá encontrás y publicás empleos, cosas en venta, eventos, avisos y viajes compartidos de la ciudad.

Es gratis: entrá a guiadesantarita.com/conecta, tocá en Publicar y recibí los contactos directo en tu WhatsApp.

Conocé también a @guiasantarita, con los comercios y servicios de Santa Rita.

#ConectaSantaRita #SantaRita #SantaRitaPY #GuiaDeSantaRita #Clasificados`},
{k:'Legenda: a Guia também conecta pessoas',e:'Texto: la Guía también conecta personas',pt:`Agora a Guia também conecta pessoas 💜

Chegou o Conecta Santa Rita, a parte da Guia para vagas de emprego, classificados, eventos, avisos da comunidade e conexões.

Publicar é grátis e o contato é direto pelo WhatsApp.

👉 guiadesantarita.com/conecta
Siga também @conecta_santaritapy

#SantaRita #SantaRitaPY #GuiaDeSantaRita #ConectaSantaRita #EmpregosSantaRita`,es:`Ahora la Guía también conecta personas 💜

Llegó Conecta Santa Rita, la parte de la Guía para empleos, clasificados, eventos, avisos de la comunidad y conexiones.

Publicar es gratis y el contacto es directo por WhatsApp.

👉 guiadesantarita.com/conecta
Seguí también a @conecta_santaritapy

#SantaRita #SantaRitaPY #GuiaDeSantaRita #ConectaSantaRita #EmpleosSantaRita`},
{k:'Apresentação da parceria Guia + Conecta',e:'Presentación de la alianza Guía + Conecta',pt:`🤝 Guia de Santa Rita + Conecta Santa Rita

Juntos para fortalecer o comércio local e a nossa comunidade.

A Guia mostra os comércios, serviços e profissionais da cidade. O Conecta reúne vagas de emprego, oportunidades, classificados, eventos, avisos e conexões entre pessoas.

Unidos, aproximamos comerciantes e consumidores, divulgamos empresas e profissionais, levamos oportunidades a quem precisa e ajudamos a economia de Santa Rita a crescer.

Crescemos juntos, com a cidade.

👉 guiadesantarita.com
@guiasantarita · @conecta_santaritapy`,es:`🤝 Guía de Santa Rita + Conecta Santa Rita

Juntos para fortalecer el comercio local y nuestra comunidad.

La Guía muestra los comercios, servicios y profesionales de la ciudad. Conecta reúne empleos, oportunidades, clasificados, eventos, avisos y conexiones entre personas.

Unidos, acercamos comerciantes y consumidores, difundimos empresas y profesionales, llevamos oportunidades a quien las necesita y ayudamos a que la economía de Santa Rita crezca.

Crecemos juntos, con la ciudad.

👉 guiadesantarita.com
@guiasantarita · @conecta_santaritapy`},
{k:'Convite para o grupo (status / post)',e:'Invitación al grupo (estado / post)',pt:`Já está no grupo da Guia? 📲
Compra e venda, avisos e oportunidades de Santa Rita, tudo num lugar só.
Entre aqui 👉 ${GRUPO}`,es:`¿Ya estás en el grupo de la Guía? 📲
Compra y venta, avisos y oportunidades de Santa Rita, todo en un solo lugar.
Entrá acá 👉 ${GRUPO}`},
{k:'Mensagem fixa do grupo',e:'Mensaje fijado del grupo',pt:`Bem-vindo ao grupo da Guia de Santa Rita 👋

Aqui pode anunciar o que você vende, procurar o que precisa e ficar sabendo dos avisos da cidade.

Conheça também o nosso site:
🏪 Comércios, delivery e telefones úteis: guiadesantarita.com
🤝 Vagas, classificados e eventos (publicar é grátis): guiadesantarita.com/conecta

Respeito sempre. Golpe ou anúncio falso, avise um administrador.`,es:`Bienvenido al grupo de la Guía de Santa Rita 👋

Acá podés ofrecer lo que vendés, buscar lo que necesitás y enterarte de los avisos de la ciudad.

Conocé también nuestra página:
🏪 Comercios, delivery y teléfonos útiles: guiadesantarita.com
🤝 Empleos, clasificados y eventos (publicar es gratis): guiadesantarita.com/conecta

Respeto siempre. Si ves una estafa o un anuncio falso, avisá a un administrador.`},
{k:'Regras do grupo',e:'Reglas del grupo',pt:`🛍️ *MERCADO & NEGÓCIOS*

✅ *Aqui pode:* compra e venda, aluguéis, serviços, promoções, avisos, urgências e denúncias.

📋 *REGRAS DO GRUPO*
📸 Máximo *10 fotos por dia*
💰 Todo produto *com preço*
🚫 Mencionar status
🚫 Spam e jogos de azar
🚫 Conversa particular (chame no privado)
🚫 Figurinhas e links de redes sociais
🚫 Ofensas e confusão
🚫 Divulgar outros grupos

🙋 Precisa de uma exceção? Peça a um administrador no privado.
⚠️ *Quem não cumprir as regras será removido.*`,es:`🛍️ *MERCADO & NEGOCIOS*

✅ *Acá se puede:* compra y venta, alquileres, servicios, promociones, avisos, urgencias y denuncias.

📋 *REGLAS DEL GRUPO*
📸 Máximo *10 fotos por día*
💰 Todo producto *con precio*
🚫 Mencionar estados
🚫 Spam y juegos de azar
🚫 Conversación particular (escribí al privado)
🚫 Stickers y links de redes sociales
🚫 Ofender o armar lío
🚫 Promocionar otros grupos

🙋 ¿Necesitás una excepción? Pedile a un administrador por privado.
⚠️ *Quien no cumpla las reglas será eliminado.*`},
{k:'Legenda: Onde comer agora?',e:'Texto: ¿Dónde comer ahora?',pt:`Bateu a fome? 🍽️

Na Guia de Santa Rita você vê onde comer agora: café da manhã, almoço, lanche da tarde e janta, com quem está aberto neste momento.

Escolha, veja o cardápio e peça direto pelo WhatsApp.

👉 guiadesantarita.com
#SantaRita #OndeComer #GuiaDeSantaRita`,es:`¿Tenés hambre? 🍽️

En la Guía de Santa Rita ves dónde comer ahora: desayuno, almuerzo, merienda y cena, con quién está abierto en este momento.

Elegí, mirá el menú y pedí directo por WhatsApp.

👉 guiadesantarita.com
#SantaRita #DondeComer #GuiaDeSantaRita`},
{k:'Legenda: Empregos no Conecta',e:'Texto: Empleos en Conecta',pt:`💼 Procurando emprego ou contratando em Santa Rita?

No Conecta Santa Rita as empresas publicam vagas e quem procura trabalho se apresenta. É grátis e o contato é direto pelo WhatsApp.

👉 guiadesantarita.com/conecta/empregos
@conecta_santaritapy

#EmpregosSantaRita #VagasSantaRita #ConectaSantaRita`,es:`💼 ¿Buscás trabajo o estás contratando en Santa Rita?

En Conecta Santa Rita las empresas publican vacantes y quien busca trabajo se presenta. Es gratis y el contacto es directo por WhatsApp.

👉 guiadesantarita.com/conecta/empleos
@conecta_santaritapy

#EmpleosSantaRita #ConectaSantaRita`},
{k:'Mensagem para o negócio com o selo',e:'Mensaje para el negocio con el sello',pt:`Olá! 👋 Seu negócio já está na Guia de Santa Rita.

Mandamos o selo "Estamos na Guia" para você colar na porta ou no balcão e postar no seu Status e Instagram. O cliente aponta a câmera e encontra seus horários, endereço e WhatsApp.

Segue a arte do selo aqui embaixo 👇`,es:`¡Hola! 👋 Tu negocio ya está en la Guía de Santa Rita.

Te mandamos el sello "Estamos en la Guía" para pegar en la puerta o el mostrador y publicar en tu Estado e Instagram. El cliente apunta la cámara y encuentra tus horarios, dirección y WhatsApp.

Te mandamos el arte del sello acá abajo 👇`},
{k:'Convite para conhecer a Central',e:'Invitación para conocer la Central',pt:`📢 Central de Divulgação da Guia de Santa Rita

Logos, artes, vídeos e textos oficiais da Guia e do Conecta Santa Rita, em português e espanhol, prontos para baixar e compartilhar. Só para a equipe: entre com o seu usuário e senha da Central do Vendedor.

👉 ${CENTRAL}`,es:`📢 Central de Difusión de la Guía de Santa Rita

Logos, artes, videos y textos oficiales de la Guía y de Conecta Santa Rita, en español y portugués, listos para descargar y compartir. Solo para el equipo: entrá con tu usuario y contraseña de la Central del Vendedor.

👉 ${CENTRAL}`}];

/* v3 (08/12): biblioteca de mensagens. c = grupo da lista */
TX.push(
/* ---- grupo Conecta Empleos y Oportunidades ---- */
{c:'g2',k:'Convite para o grupo de vagas (status / post)',e:'Invitación al grupo de empleos (estado / post)',pt:`💼 Procurando emprego em Santa Rita?

Entre no grupo *Conecta Santa Rita | Empleos y Oportunidades*: vagas de emprego, cursos e oportunidades da cidade direto no seu WhatsApp.

👉 guiadesantarita.com/empleos`,es:`💼 ¿Buscás trabajo en Santa Rita?

Entrá al grupo *Conecta Santa Rita | Empleos y Oportunidades*: ofertas de empleo, cursos y oportunidades de la ciudad directo en tu WhatsApp.

👉 guiadesantarita.com/empleos`},
{c:'g2',k:'Descrição do grupo de vagas',e:'Descripción del grupo de empleos',pt:`Grupo oficial do Conecta Santa Rita, a parte da Guia de Santa Rita para vagas e oportunidades.

✅ Vagas de emprego
✅ Pessoas procurando trabalho
✅ Cursos, bolsas e oportunidades
✅ Bicos e serviços

Publique também grátis no site: guiadesantarita.com/conecta
Convide amigos: guiadesantarita.com/empleos`,es:`Grupo oficial de Conecta Santa Rita, la parte de la Guía de Santa Rita para empleos y oportunidades.

✅ Ofertas de empleo
✅ Personas que buscan trabajo
✅ Cursos, becas y oportunidades
✅ Changas y servicios

Publicá también gratis en la página: guiadesantarita.com/conecta
Invitá a tus amigos: guiadesantarita.com/empleos`},
{c:'g2',k:'Regras do grupo de vagas',e:'Reglas del grupo de empleos',pt:`💼 *CONECTA SANTA RITA | EMPLEOS Y OPORTUNIDADES*

📋 *REGRAS DO GRUPO*
✅ Só vagas, procura de trabalho, cursos e oportunidades
✅ Vaga completa: cargo, local, requisitos e contato
🔁 A mesma vaga no máximo 1 vez por dia
🚫 Venda de produtos (use o grupo Mercado & Negócios)
🚫 Correntes, figurinhas, política e ofensas
🚫 Cobrar para dar vaga: é golpe

⚠️ Viu algo estranho? Avise um administrador no privado.
*Quem não cumprir as regras será removido.*`,es:`💼 *CONECTA SANTA RITA | EMPLEOS Y OPORTUNIDADES*

📋 *REGLAS DEL GRUPO*
✅ Solo empleos, búsqueda de trabajo, cursos y oportunidades
✅ Vacante completa: puesto, lugar, requisitos y contacto
🔁 La misma vacante como máximo 1 vez por día
🚫 Venta de productos (usá el grupo Mercado & Negocios)
🚫 Cadenas, stickers, política y ofensas
🚫 Cobrar para dar un empleo: es estafa

⚠️ ¿Viste algo raro? Avisá a un administrador por privado.
*Quien no cumpla las reglas será eliminado.*`},
{c:'g2',k:'Boas-vindas do grupo de vagas',e:'Bienvenida del grupo de empleos',pt:`Bem-vindo ao *Conecta Santa Rita | Empleos y Oportunidades* 👋

Aqui chegam as vagas e oportunidades de Santa Rita.
📌 Leia as regras na descrição do grupo.
📝 Vai publicar? Mande completo: cargo, local, requisitos e contato.
🔎 Procurando trabalho? Conte o que você sabe fazer e o seu contato.

Mais vagas e oportunidades: guiadesantarita.com/conecta`,es:`Bienvenido a *Conecta Santa Rita | Empleos y Oportunidades* 👋

Acá llegan los empleos y oportunidades de Santa Rita.
📌 Leé las reglas en la descripción del grupo.
📝 ¿Vas a publicar? Mandalo completo: puesto, lugar, requisitos y contacto.
🔎 ¿Buscás trabajo? Contá qué sabés hacer y tu contacto.

Más empleos y oportunidades: guiadesantarita.com/conecta`},
{c:'g2',k:'Modelo para publicar uma vaga',e:'Modelo para publicar una vacante',pt:`💼 *VAGA DE EMPREGO*

*Cargo:* 
*Empresa / local:* 
*Requisitos:* 
*Horário:* 
*Como se candidatar:* 

Santa Rita · Conecta Santa Rita`,es:`💼 *OFERTA DE EMPLEO*

*Puesto:* 
*Empresa / lugar:* 
*Requisitos:* 
*Horario:* 
*Cómo postularse:* 

Santa Rita · Conecta Santa Rita`},
{c:'g2',k:'Modelo: estou procurando trabalho',e:'Modelo: estoy buscando trabajo',pt:`🔎 *PROCURO TRABALHO*

*Nome:* 
*O que sei fazer:* 
*Experiência:* 
*Disponibilidade:* 
*Contato:* 

Santa Rita · Conecta Santa Rita`,es:`🔎 *BUSCO TRABAJO*

*Nombre:* 
*Qué sé hacer:* 
*Experiencia:* 
*Disponibilidad:* 
*Contacto:* 

Santa Rita · Conecta Santa Rita`},
{c:'g2',k:'Mensagem para empresas publicarem vagas',e:'Mensaje para que las empresas publiquen vacantes',pt:`Olá! 👋 Está contratando?

Divulgue suas vagas no grupo *Conecta Santa Rita | Empleos y Oportunidades* e também no Conecta, a parte da Guia de Santa Rita para vagas. Publicar é grátis e os candidatos falam direto no seu WhatsApp.

📲 Grupo: guiadesantarita.com/empleos
🌐 Conecta: guiadesantarita.com/conecta`,es:`¡Hola! 👋 ¿Estás contratando?

Difundí tus vacantes en el grupo *Conecta Santa Rita | Empleos y Oportunidades* y también en Conecta, la parte de la Guía de Santa Rita para empleos. Publicar es gratis y los postulantes te escriben directo al WhatsApp.

📲 Grupo: guiadesantarita.com/empleos
🌐 Conecta: guiadesantarita.com/conecta`},
/* vendas e respostas com preços: só na Central da Equipe (área privada) */
/* ---- legendas das novas artes ---- */
{c:'l',k:'Legenda: Anuncie na Guia',e:'Texto: Anunciá en la Guía',pt:`📣 Seu negócio visto por toda Santa Rita.

Na Guia você escolhe como aparecer:
⭐ Recomendado + link próprio
🏆 Destacado em primeiro
🖼️ Slider na capa do site
🛒 Catálogo Vitrix com pedidos no WhatsApp

Planos e condições 👉 guiadesantarita.com/anunciar
WhatsApp: 0982 086 171`,es:`📣 Tu negocio visto por toda Santa Rita.

En la Guía elegís cómo aparecer:
⭐ Recomendado + link propio
🏆 Destacado en primero
🖼️ Slider en la portada del sitio
🛒 Catálogo Vitrix con pedidos por WhatsApp

Planes y condiciones 👉 guiadesantarita.com/anunciar
WhatsApp: 0982 086 171`},
{c:'l',k:'Legenda: Destacado em primeiro',e:'Texto: Destacado en primero',pt:`🏆 Quer aparecer antes dos outros?

Com o Destacado, seu negócio fica em primeiro nas listas da Guia de Santa Rita e ganha lugar em "Negócios destacados", com foto de capa.

👉 guiadesantarita.com/anunciar`,es:`🏆 ¿Querés aparecer antes que los demás?

Con Destacado, tu negocio queda primero en las listas de la Guía de Santa Rita y tiene lugar en "Negocios destacados", con foto de portada.

👉 guiadesantarita.com/anunciar`},
{c:'l',k:'Legenda: Catálogo Vitrix',e:'Texto: Catálogo Vitrix',pt:`🛒 Seu catálogo com pedidos no WhatsApp.

Com o Vitrix, seus produtos aparecem com foto e preço, o cliente monta o carrinho e o pedido chega pronto no seu WhatsApp. Sem comissão por pedido.

👉 guiadesantarita.com/negocios`,es:`🛒 Tu catálogo con pedidos por WhatsApp.

Con Vitrix, tus productos aparecen con foto y precio, el cliente arma el carrito y el pedido te llega listo al WhatsApp. Sin comisión por pedido.

👉 guiadesantarita.com/negocios`},
{c:'l',k:'Legenda: Tu Delivery',e:'Texto: Tu Delivery',pt:`🛵 Tu Delivery, o delivery de confiança de Santa Rita.

13 entregadores e mais de 8.200 entregas por mês. Peça dos negócios da cidade e receba na porta de casa.

📲 WhatsApp: 0982 086 171
👉 guiadesantarita.com/tu-delivery`,es:`🛵 Tu Delivery, el delivery de confianza de Santa Rita.

13 repartidores y más de 8.200 entregas por mes. Pedí de los negocios de la ciudad y recibilo en la puerta de tu casa.

📲 WhatsApp: 0982 086 171
👉 guiadesantarita.com/tu-delivery`},
{c:'l',k:'Legenda: Para quem chega em Santa Rita',e:'Texto: Para quien llega a Santa Rita',pt:`🏡 Chegou agora em Santa Rita?

A Guia tem um passo a passo para quem está se mudando: radicação e documentos, luz, água, celular, saúde, escola e quem pode te ajudar.

👉 guiadesantarita.com/llegar
Compartilhe com quem está chegando 💜`,es:`🏡 ¿Recién llegaste a Santa Rita?

La Guía tiene un paso a paso para quien se está mudando: radicación y documentos, luz, agua, celular, salud, escuela y quién te puede ayudar.

👉 guiadesantarita.com/llegar
Compartilo con quien está llegando 💜`},
{c:'l',k:'Legenda: Agenda de Santa Rita',e:'Texto: Agenda de Santa Rita',pt:`📅 O que tem para fazer em Santa Rita?

Na Agenda do Conecta você vê os próximos eventos da cidade, com filtro por data, bairro e entrada gratuita. Vai organizar um evento? Divulgue grátis!

👉 guiadesantarita.com/conecta/agenda`,es:`📅 ¿Qué hay para hacer en Santa Rita?

En la Agenda de Conecta ves los próximos eventos de la ciudad, con filtro por fecha, barrio y entrada gratuita. ¿Organizás un evento? ¡Difundilo gratis!

👉 guiadesantarita.com/conecta/agenda`},
{c:'l',k:'Legenda: Vendendo alguma coisa?',e:'Texto: ¿Estás vendiendo algo?',pt:`🏷️ Vendendo alguma coisa?

Anuncie grátis nos Classificados do Conecta Santa Rita, com fotos e preço. Os interessados falam direto no seu WhatsApp.

👉 guiadesantarita.com/conecta/classificados`,es:`🏷️ ¿Estás vendiendo algo?

Anunciá gratis en los Clasificados de Conecta Santa Rita, con fotos y precio. Los interesados te escriben directo al WhatsApp.

👉 guiadesantarita.com/conecta/clasificados`},
{c:'l',k:'Legenda: Uma Guia, dois idiomas',e:'Texto: Una Guía, dos idiomas',pt:`🇧🇷🇵🇾 Uma Guia, dois idiomas.

A Guia de Santa Rita abre no idioma do seu celular, e o botão ES/PT troca tudo, até as publicações. Feita para brasileiros e paraguaios que vivem aqui.

👉 guiadesantarita.com`,es:`🇵🇾🇧🇷 Una Guía, dos idiomas.

La Guía de Santa Rita abre en el idioma de tu celular, y el botón ES/PT cambia todo, hasta las publicaciones. Hecha para paraguayos y brasileños que viven acá.

👉 guiadesantarita.com`},
{c:'l',k:'Legenda: carrossel Como usar a Guia',e:'Texto: carrusel Cómo usar la Guía',pt:`📲 Como usar a Guia de Santa Rita em 4 passos:

1️⃣ Abra guiadesantarita.com no celular
2️⃣ Procure pelo nome ou pela categoria
3️⃣ Veja quem está aberto agora
4️⃣ Fale direto no WhatsApp do negócio

Salve este post e mande para quem ainda não conhece 💜`,es:`📲 Cómo usar la Guía de Santa Rita en 4 pasos:

1️⃣ Abrí guiadesantarita.com en el celular
2️⃣ Buscá por nombre o por categoría
3️⃣ Mirá quién está abierto ahora
4️⃣ Hablá directo al WhatsApp del negocio

Guardá este post y mandáselo a quien todavía no la conoce 💜`},
{c:'l',k:'Legenda: carrossel Como publicar no Conecta',e:'Texto: carrusel Cómo publicar en Conecta',pt:`✍️ Publique grátis no Conecta Santa Rita:

1️⃣ Entre em guiadesantarita.com/conecta e toque em Publicar
2️⃣ Escolha a categoria
3️⃣ Preencha com fotos e o seu WhatsApp
✅ A Guia confere e publica

Vagas, oportunidades, avisos, classificados, eventos e conexões 💜`,es:`✍️ Publicá gratis en Conecta Santa Rita:

1️⃣ Entrá a guiadesantarita.com/conecta y tocá Publicar
2️⃣ Elegí la categoría
3️⃣ Completá con fotos y tu WhatsApp
✅ La Guía revisa y publica

Empleos, oportunidades, avisos, clasificados, eventos y conexiones 💜`},
/* ---- status rápidos ---- */
{c:'s',k:'Frases curtas para o Status',e:'Frases cortas para el Estado',pt:`🍽️ Com fome? Veja quem está aberto agora 👉 guiadesantarita.com

🏪 Procurando um serviço em Santa Rita? Tá na Guia 👉 guiadesantarita.com

💼 Vagas novas todo dia 👉 guiadesantarita.com/empleos

🛍️ Compra e venda em Santa Rita 👉 guiadesantarita.com/grupo

📅 O que vai ter no fim de semana? 👉 guiadesantarita.com/conecta/agenda

📣 Seu negócio na Guia 👉 guiadesantarita.com/anunciar`,es:`🍽️ ¿Con hambre? Mirá quién está abierto ahora 👉 guiadesantarita.com

🏪 ¿Buscás un servicio en Santa Rita? Está en la Guía 👉 guiadesantarita.com

💼 Empleos nuevos todos los días 👉 guiadesantarita.com/empleos

🛍️ Compra y venta en Santa Rita 👉 guiadesantarita.com/grupo

📅 ¿Qué hay el fin de semana? 👉 guiadesantarita.com/conecta/agenda

📣 Tu negocio en la Guía 👉 guiadesantarita.com/anunciar`},
/* ---- Instagram ---- */
{c:'i',k:'Bio do Instagram da Guia',e:'Bio del Instagram de la Guía',pt:`📍 Guia de Santa Rita · Alto Paraná
🏪 Comércios, serviços, comida e saúde
🕐 Quem está aberto agora
🇧🇷🇵🇾 Português e espanhol
👇 Encontre o que precisa
guiadesantarita.com`,es:`📍 Guía de Santa Rita · Alto Paraná
🏪 Comercios, servicios, comida y salud
🕐 Quién está abierto ahora
🇵🇾🇧🇷 Español y portugués
👇 Encontrá lo que necesitás
guiadesantarita.com`},
{c:'i',k:'Bio do Instagram do Conecta',e:'Bio del Instagram de Conecta',pt:`🤝 Conecta Santa Rita · parte da @guiasantarita
💼 Empregos · Oportunidades · Comunidade
🏷️ Classificados · Eventos · Conexões
✍️ Publicar é grátis
👇 guiadesantarita.com/conecta`,es:`🤝 Conecta Santa Rita · parte de @guiasantarita
💼 Empleos · Oportunidades · Comunidad
🏷️ Clasificados · Eventos · Conexiones
✍️ Publicar es gratis
👇 guiadesantarita.com/conecta`},
{c:'i',k:'Hashtags',e:'Hashtags',pt:`#SantaRita #SantaRitaPY #AltoParana #GuiaDeSantaRita #ConectaSantaRita #TaNaGuia #ComercioLocal #Paraguai #VagasSantaRita #EventosSantaRita`,es:`#SantaRita #SantaRitaPY #AltoParana #GuiaDeSantaRita #ConectaSantaRita #EstaEnLaGuia #ComercioLocal #EmpleosSantaRita #EventosSantaRita #Paraguay`},
{k:'🎄 Promoção de Fim de Ano (grupo)',e:'🎄 Promo de Fin de Año (grupo)',pt:`🎄 *PROMOÇÃO DE FIM DE ANO DA GUIA* 🎄

Quer fechar o ano com o seu negócio aparecendo para toda Santa Rita?

De *14 a 30 de dezembro*, quem entrar na Guia ganha *20% de desconto nos 3 primeiros meses* de qualquer plano:

⭐ *Recomendado + link:* de Gs. 450.000 por *Gs. 360.000/mês*
🥇 *+ Destacado em 1º:* de Gs. 800.000 por *Gs. 640.000/mês*
🚀 *+ Slider da capa:* de Gs. 1.000.000 por *Gs. 800.000/mês*

✅ Ficha com logo, WhatsApp, horário e mapa
✅ Link próprio para colocar no Instagram
✅ Em português e espanhol

Pagamento adiantado dos 3 primeiros meses.
📲 Fale com a Guia: 0982 086 171
👉 wa.me/595982086171`,es:`🎄 *PROMO DE FIN DE AÑO DE LA GUÍA* 🎄

¿Querés cerrar el año con tu negocio apareciendo para toda Santa Rita?

Del *14 al 30 de diciembre*, quien entre en la Guía tiene *20% de descuento en los 3 primeros meses* de cualquier plan:

⭐ *Recomendado + link:* de Gs. 450.000 a *Gs. 360.000/mes*
🥇 *+ Destacado en 1º:* de Gs. 800.000 a *Gs. 640.000/mes*
🚀 *+ Slider de portada:* de Gs. 1.000.000 a *Gs. 800.000/mes*

✅ Ficha con logo, WhatsApp, horario y mapa
✅ Link propio para poner en Instagram
✅ En español y portugués

Pago adelantado de los 3 primeros meses.
📲 Escribile a la Guía: 0982 086 171
👉 wa.me/595982086171`},
{c:'s',k:'🎄 Promoção de Fim de Ano (Status)',e:'🎄 Promo de Fin de Año (Estado)',pt:`🎄 20% OFF na Guia de Santa Rita de 14 a 30/12!
Seu negócio na Guia com desconto nos 3 primeiros meses. Recomendado + link por Gs. 360.000/mês.
📲 0982 086 171`,es:`🎄 ¡20% OFF en la Guía de Santa Rita del 14 al 30/12!
Tu negocio en la Guía con descuento en los 3 primeros meses. Recomendado + link a Gs. 360.000/mes.
📲 0982 086 171`}
);
const TXC={undefined:['Guia, Conecta e grupo Mercado & Negócios','Guía, Conecta y grupo Mercado & Negocios'],g2:['Grupo Conecta Empleos y Oportunidades','Grupo Conecta Empleos y Oportunidades'],l:['Legendas das artes','Textos para las artes'],s:['Status do WhatsApp','Estado de WhatsApp'],i:['Instagram: bio e hashtags','Instagram: bio y hashtags']};

/* ===== montagem ===== */
function build(){
 html.lang=UI; try{localStorage.setItem('gsrL',UI)}catch(e){}
 document.querySelectorAll('[data-ui]').forEach(b=>b.setAttribute('aria-pressed',b.dataset.ui===UI));
 const M=document.getElementById('main');M.innerHTML='';
 const S=[]; const add=(n,id,h,p)=>{n=S.length+1;const s=sec(n,id,h,p);M.append(s);S.push([id,n,h]);return s};
 // 1 identidade
 let s=add(1,'s1',t('Identidade visual e logotipos','Identidad visual y logotipos'),t('Logos oficiais em PNG de alta resolução. Use sempre os arquivos originais, sem alterar cores ou proporções.','Logos oficiales en PNG de alta resolución. Usá siempre los archivos originales, sin cambiar colores ni proporciones.'));
 const LG=[['conecta-empleos-oportunidades-logo-transparente','Conecta Empleos y Oportunidades · '+t('logo do grupo','logo del grupo'),t('Fundo transparente, para fundos claros','Fondo transparente, para fondos claros'),'#fff'],['conecta-empleos-oportunidades-logo-fundo-branco','Conecta Empleos y Oportunidades · '+t('fundo branco','fondo blanco'),t('Use em fundos escuros e coloridos','Usalo en fondos oscuros y de color'),'#3A0A6A'],['guia-santa-rita-logo-cor','Guia de Santa Rita · '+t('colorido','a color'),t('Fundo transparente','Fondo transparente'),'#fff'],['guia-santa-rita-logo-branco','Guia de Santa Rita · '+t('branco','blanco'),t('Para fundos escuros','Para fondos oscuros'),'#3A0A6A'],['conecta-santa-rita-logo-completo','Conecta Santa Rita · '+t('completo','completo'),t('Com categorias e slogan, fundo branco','Con categorías y slogan, fondo blanco'),'#fff'],['conecta-santa-rita-logo-transparente','Conecta Santa Rita · '+t('marca','marca'),t('Fundo transparente, para fundos claros','Fondo transparente, para fondos claros'),'#fff'],['parceria-guia-conecta-logo-transparente',t('Parceria','Alianza')+' Guia + Conecta',t('Fundo transparente, para fundos claros','Fondo transparente, para fondos claros'),'#fff'],['parceria-guia-conecta-logo-fundo-branco',t('Parceria','Alianza')+' Guia + Conecta',t('Fundo branco','Fondo blanco'),'#fff'],['parceria-guia-conecta-logo-fundo-roxo',t('Parceria','Alianza')+' Guia + Conecta',t('Fundo roxo, Conecta no selo branco','Fondo violeta, Conecta en sello blanco'),'#3A0A6A']];
 LG.push(LG.shift(),LG.shift());const lg=document.createElement('div');lg.className='grid';
 LG.forEach(([f,n,d,bg])=>{const fn='marca/'+f+'.png';const e=document.createElement('article');e.className='card';
  e.innerHTML='<button type="button" class="pv" style="background:'+(bg==='#fff'?'repeating-conic-gradient(#F3ECFB 0 25%,#fff 0 50%) 0 0/22px 22px':bg)+';height:200px"><img loading="lazy" style="box-shadow:none;background:none;max-height:150px" src="'+A+'pv/logo-'+f+'.webp" alt="'+n+'"></button><div class="cb"><h3>'+n+'</h3><p class="ds">'+d+'</p><div class="meta"><span>'+t('Formato','Formato')+': <b>PNG</b></span>'+(SZ[fn]?'<span>'+kb(SZ[fn])+'</span>':'')+'<span data-dim="'+fn+'"></span></div><div class="row">'+dlBtn(A+fn,f+'.png',t('Baixar PNG','Descargar PNG'))+'</div></div>';
  e.dataset.files=JSON.stringify([[A+fn,f+'.png']]);e.dataset.q=n.toLowerCase();e.querySelector('.pv').onclick=()=>view(A+fn,n,f+'.png');lg.append(e)});
 s.append(lg);
 const pal=document.createElement('div');pal.className='panel';pal.style.marginTop='16px';
 pal.innerHTML='<h3 style="font-family:var(--display);font-weight:900;color:var(--night);margin-bottom:10px">'+t('Cores e tipografia','Colores y tipografía')+'</h3><div class="sw">'+[['#7A12C4',t('Roxo Guia','Violeta Guía')],['#24093F',t('Roxo noite','Violeta noche')],['#FFC21A',t('Amarelo','Amarillo')],['#25D366','WhatsApp'],['#FFFFFF',t('Branco','Blanco')]].map(c=>'<div><i style="background:'+c[0]+'"></i><span><b>'+c[1]+'</b>'+c[0]+'</span></div>').join('')+'</div><p style="margin-top:12px;font-size:14px;color:var(--muted)">'+t('Tipografia: <b style="font-family:var(--display)">Red Hat Display</b> (títulos) e Red Hat Text (textos), grátis no Google Fonts.','Tipografía: <b style="font-family:var(--display)">Red Hat Display</b> (títulos) y Red Hat Text (textos), gratis en Google Fonts.')+'</p>';
 s.append(pal);
 sub(s,t('Manual de identidade visual','Manual de identidad visual'));
 s.append(grid([['pt','manual-identidade-visual-pt'],['es','manual-identidad-visual-es']].map(([l,f])=>({l,file:f+'.pdf',dn:f+'.pdf',thumb:'pv/'+f+'.webp',h:220,pdf:1,title:t('Manual de identidade visual (PDF)','Manual de identidad visual (PDF)'),ds:t('Logos, versões, cores, tipografia, usos incorretos e tom de voz. 8 páginas.','Logos, versiones, colores, tipografía, usos incorrectos y tono. 8 páginas.'),fmt:'PDF A4',dim:'297 × 210 mm'}))));
 sub(s,t('QR codes oficiais','Códigos QR oficiales'));
 s.append(grid([['qr-guia-santa-rita','Guia de Santa Rita','guiadesantarita.com'],['qr-conecta-santa-rita','Conecta Santa Rita','guiadesantarita.com/conecta'],['qr-grupo-oficial-whatsapp',t('Grupo oficial no WhatsApp','Grupo oficial en WhatsApp'),'guiadesantarita.com/grupo'],['qr-para-negocios',t('Para negócios','Para negocios'),'guiadesantarita.com/negocios'],['qr-grupo-conecta-empleos',t('Grupo de vagas (Conecta Empleos)','Grupo de empleos (Conecta Empleos)'),'guiadesantarita.com/empleos'],['qr-central-divulgacao',t('Esta Central','Esta Central'),'guiadesantarita.com/divulgacao']].map(([f,n,u])=>({file:'qr/'+f+'.png',dn:f+'.png',thumb:'pv/'+f+'.webp',h:200,bg:'#fff',flat:1,title:'QR · '+n,ds:u,fmt:'PNG',dim:'1000 × 1000 px'}))));
 // 2 Guia
 s=add(2,'s2',t('Guía de Santa Rita','Guía de Santa Rita'),t('Artes para apresentar a Guia a toda a cidade. Toque no formato para trocar a prévia e baixar.','Artes para presentar la Guía a toda la ciudad. Tocá el formato para cambiar la vista previa y descargar.'));
 s.append(cards(['g-inst','g-serv','g-comer','g-aberto','g-util','g-idiomas','g-chega','g-insta','g-td']));
 sub(s,t('Artes já publicadas','Artes ya publicadas'));
 s.append(cards(['ap:guia-tudo','ap:guia-celular','ap:guia-cara-nova','ap:cena']));
 sub(s,t('Vídeos com a música da Guia','Videos con la música de la Guía'));
 const VD=[['30s','30 s · Reels / Story / Status','1080 × 1920 px'],['stories-58s','58 s · Instagram Stories','720 × 1280 px'],['status-1min25','1 min 25 s · WhatsApp Status','720 × 1280 px']];
 s.append(grid(VD.flatMap(([k,d,dim])=>['pt','es'].map(l=>({l,vid:1,file:'video-guia-'+k+'-'+l+'.mp4',dn:'guia-santa-rita-video-'+k+'-'+l+'.mp4',thumb:'pv/video-guia-'+k+'-'+l+'.webp',title:t('Vídeo da Guia','Video de la Guía')+' ('+(l==='pt'?'“Tá na Guia”':'“Está en la Guía”')+') · '+d.split(' · ')[0],fmt:'MP4 · '+d,dim})))));
 sub(s,t('Telas da Guia no celular','Pantallas de la Guía en el celular'));
 const TL=[['1-inicio',t('Início','Inicio')],['2-comer',t('Onde comer agora','Dónde comer ahora')],['3-abertos',t('Aberto agora','Abierto ahora')],['4-categorias',t('Categorias','Categorías')],['5-conecta','Conecta']];
 s.append(grid(TL.flatMap(([k,n])=>['pt','es'].map(l=>({l,file:'app/tela-'+k+'-'+l+'.jpg',dn:'guia-tela-'+k+'-'+l+'.jpg',thumb:'pv/app-tela-'+k+'-'+l+'.webp',title:t('Tela: ','Pantalla: ')+n,fmt:'JPG',dim:'1080 × 1920 px'}))).concat([{file:'app/imagem-destaque-1024x500.png',dn:'guia-imagem-destaque-1024x500.png',thumb:'pv/app-destaque.webp',h:200,title:t('Imagem de destaque do app','Imagen destacada de la app'),fmt:'PNG',dim:'1024 × 500 px'},{file:'app/icone-guia-512.png',dn:'guia-icone-512.png',thumb:'pv/app-icone.webp',h:200,flat:1,title:t('Ícone do app','Ícono de la app'),fmt:'PNG',dim:'512 × 512 px'}])));
 // 3 Conecta
 s=add(3,'s3','Conecta Santa Rita',t('A parte da Guia onde a cidade se conecta. Publicar é grátis e o contato é direto pelo WhatsApp.','La parte de la Guía donde la ciudad se conecta. Publicar es gratis y el contacto es directo por WhatsApp.'));
 const CX=UI==='pt'?[['emp','Empregos','Vagas e pessoas procurando trabalho'],['opo','Oportunidades','Cursos, bolsas, voluntariado e negócios'],['com','Comunidade','Avisos, perdidos e achados, doações'],['cla','Classificados','Venda, aluguel, imóveis e veículos'],['eve','Eventos','Festas, feiras, cultos, esportes e mais'],['cnx','Conexões','Caronas, grupos e contatos']]:[['emp','Empleos','Vacantes y personas buscando trabajo'],['opo','Oportunidades','Cursos, becas, voluntariado y negocios'],['com','Comunidad','Avisos, perdidos y encontrados, donaciones'],['cla','Clasificados','Venta, alquiler, inmuebles y vehículos'],['eve','Eventos','Fiestas, ferias, cultos, deportes y más'],['cnx','Conexiones','Viajes compartidos, grupos y contactos']];
 const cx=document.createElement('div');cx.className='cxc';cx.style.marginBottom='16px';
 cx.innerHTML=CX.map(c=>'<div><span class="ic">'+ic(c[0])+'</span><b>'+c[1]+'</b><span>'+c[2]+'</span></div>').join('');s.append(cx);
 s.append(cards(['c-inst','c-usos','c-pub','c-emp','cx-agenda','cx-venda','cx-insta']));
 sub(s,t('Uma arte para cada categoria','Un arte para cada categoría'));
 s.append(cards(['cx-emp','cx-opo','cx-com','cx-cla','cx-eve','cx-cnx']));
 // 4 institucional
 s=add(4,'s4',t('Apresentação institucional','Presentación institucional'),t('A parceria entre a Guia de Santa Rita e o Conecta Santa Rita e a apresentação completa para enviar a parceiros.','La alianza entre la Guía de Santa Rita y Conecta Santa Rita y la presentación completa para enviar a socios.'));
 const ins=document.createElement('div');ins.className='inst';
 ins.innerHTML='<h3>'+t('Guia + Conecta: <b>juntos para fortalecer Santa Rita</b>','Guía + Conecta: <b>juntos para fortalecer Santa Rita</b>')+'</h3><p>'+t('A Guia de Santa Rita mostra os comércios, serviços e profissionais da cidade. O Conecta Santa Rita reúne vagas, oportunidades, classificados, eventos e conexões entre pessoas. Unidos, trabalhamos com seriedade e transparência para que cada negócio seja encontrado e cada oportunidade chegue a quem precisa.','La Guía de Santa Rita muestra los comercios, servicios y profesionales de la ciudad. Conecta Santa Rita reúne empleos, oportunidades, clasificados, eventos y conexiones entre personas. Unidos, trabajamos con seriedad y transparencia para que cada negocio sea encontrado y cada oportunidad llegue a quien la necesita.')+'</p>';
 s.append(ins);
 const PL=UI==='pt'?[['hand','Nossa união e colaboração','Duas iniciativas da cidade trabalhando lado a lado.'],['store','Comércio local mais forte','Mais visibilidade para quem vende e atende em Santa Rita.'],['mega','Empresas e profissionais em destaque','Divulgação séria, em português e espanhol.'],['users','Comerciantes e consumidores conectados','Contato direto pelo WhatsApp, sem intermediários.'],['emp','Oportunidades para a comunidade','Vagas, cursos, eventos e avisos para todos.'],['chart','Economia local em crescimento','Quando o comércio cresce, a cidade cresce.'],['rocket','Crescimento conjunto','Projetos que crescem juntos, com a cidade.']]:[['hand','Nuestra unión y colaboración','Dos iniciativas de la ciudad trabajando lado a lado.'],['store','Comercio local más fuerte','Más visibilidad para quien vende y atiende en Santa Rita.'],['mega','Empresas y profesionales destacados','Difusión seria, en español y portugués.'],['users','Comerciantes y consumidores conectados','Contacto directo por WhatsApp, sin intermediarios.'],['emp','Oportunidades para la comunidad','Empleos, cursos, eventos y avisos para todos.'],['chart','Economía local en crecimiento','Cuando el comercio crece, la ciudad crece.'],['rocket','Crecimiento conjunto','Proyectos que crecen juntos, con la ciudad.']];
 const pl=document.createElement('div');pl.className='pil';pl.style.marginBottom='16px';pl.innerHTML=PL.map(c=>'<div><span class="ic">'+ic(c[0])+'</span><div><b>'+c[1]+'</b><span>'+c[2]+'</span></div></div>').join('');s.append(pl);
 const pd=document.createElement('div');pd.className='grid';pd.style.marginBottom='16px';
 [['pt','apresentacao-guia-conecta-pt','Apresentação Guia + Conecta (PDF)'],['es','presentacion-guia-conecta-es','Presentación Guía + Conecta (PDF)']].forEach(([l,f,n])=>{const fn=f+'.pdf';const e=document.createElement('article');e.className='card';e.dataset.lang=l;
  e.innerHTML='<a class="pv" href="'+A+fn+'" target="_blank" rel="noopener" style="height:220px"><span class="lg '+l+'">'+(l==='pt'?'PORTUGUÊS':'ESPAÑOL')+'</span><img loading="lazy" src="'+A+'pv/'+f+'.webp" alt=""></a><div class="cb"><h3>'+n+'</h3><p class="ds">'+t('24 páginas: parceria, Guia, Conecta e suas 6 categorias, comerciantes, parceiros, selo e grupo oficial.','24 páginas: alianza, Guía, Conecta y sus 6 categorías, comerciantes, socios, sello y grupo oficial.')+'</p><div class="meta"><span>'+t('Idioma','Idioma')+': <b>'+(l==='pt'?'Português':'Español')+'</b></span><span>'+t('Formato','Formato')+': <b>PDF</b></span><span>'+t('Dimensões','Dimensiones')+': <b>1920 × 1080 px · 16:9</b></span>'+(SZ[fn]?'<span>'+kb(SZ[fn])+'</span>':'')+'</div><div class="row">'+dlBtn(A+fn,fn,t('Baixar PDF','Descargar PDF'))+'<button type="button" class="btn l" data-share>'+ic('sh')+t('Compartilhar','Compartir')+'</button></div></div>';
  e.querySelector('[data-share]').onclick=()=>shareFile(A+fn,fn,n);pd.append(e)});
 s.append(pd);s.append(cards(['p-uniao']));
 // 5 parcerias
 s=add(5,'s5',t('Parcerias comerciais','Alianzas comerciales'),t('Para apresentar a parceiros e a negócios que querem crescer com a Guia e o Conecta.','Para presentar a socios y a negocios que quieren crecer con la Guía y Conecta.'));
 s.append(cards(['g-par','p-com','ap:parceria-guia','ap:parceria-conecta']));
 sub(s,t('Parceiros e aliados oficiais','Socios y aliados oficiales'));
 s.append(cards(['ap:pdg','ap:braz']));
 // 6 comerciantes
 s=add(6,'s6',t('Divulgação para comerciantes','Publicidad para comerciantes'),t('Para convidar lojas, restaurantes e prestadores de serviço a entrar na Guia.','Para invitar tiendas, restaurantes y prestadores de servicios a entrar en la Guía.'));
 s.append(cards(['g-com','g-cad','g-ben','g-selo','ap:empresarios','ap:empresas']));
 sub(s,t('🎄 Promoção de Fim de Ano (14 a 30/12)','🎄 Promo de Fin de Año (del 14 al 30/12)'));
 s.append(cards(['ap:promo-fim-ano']));
 sub(s,t('Anúncios: como aparecer mais','Anuncios: cómo aparecer más'));
 s.append(cards(['g-anuncie','g-topo','g-vitrix','g-indique']));
 // 7 empresas
 s=add(7,'s7',t('Divulgação para empresas','Publicidad para empresas'),t('Presença profissional na Guia e vagas, eventos e avisos no Conecta.','Presencia profesional en la Guía y empleos, eventos y avisos en Conecta.'));
 s.append(cards(['g-emp','c-emp','cx-emp','g-par']));
 // 8 Instagram
 const ALL=Object.keys(AR);
 s=add(8,'s8',t('Materiais para Instagram','Materiales para Instagram'),t('Todas as artes nos formatos do Instagram: Story 1080 × 1920, Feed vertical 1080 × 1350 e Quadrado 1080 × 1080. Marque @guiasantarita e @conecta_santaritapy.','Todas las artes en los formatos de Instagram: Story 1080 × 1920, Feed vertical 1080 × 1350 y Cuadrado 1080 × 1080. Etiquetá a @guiasantarita y @conecta_santaritapy.'));
 s.append(table(ALL.concat(['ap:parceria-guia','ap:parceria-conecta','ap:grupo','ap:empresarios','ap:boas-vindas','ap:promo-fim-ano','ap:pdg','ap:braz','ap:guia-tudo','ap:guia-celular','ap:guia-cara-nova','ap:empresas','ap:cena']),['story','feed','sq']));
 // 9 WhatsApp
 s=add(9,'s9',t('Materiais para WhatsApp','Materiales para WhatsApp'),t('Grupo oficial, artes para o Status (1080 × 1920) e mensagens prontas.','Grupo oficial, artes para el Estado (1080 × 1920) y mensajes listos.'));
 const gp=document.createElement('div');gp.className='grp';
 gp.innerHTML='<div><h3>'+t('Grupo oficial Guia Santa Rita | Mercado & Negócios','Grupo oficial Guía Santa Rita | Mercado & Negocios')+'</h3><p>'+t('O grupo de WhatsApp oficial da Guia: um lugar organizado para anunciar o que você vende, procurar o que precisa, divulgar serviços e ficar sabendo dos avisos e denúncias da cidade. Com regras claras e administradores atentos.','El grupo de WhatsApp oficial de la Guía: un lugar ordenado para ofrecer lo que vendés, buscar lo que necesitás, difundir servicios y enterarte de los avisos y denuncias de la ciudad. Con reglas claras y administradores atentos.')+'</p><ul>'+(UI==='pt'?['Compra e venda','Serviços','Promoções','Avisos','Denúncias']:['Compra y venta','Servicios','Promociones','Avisos','Denuncias']).map(x=>'<li>'+x+'</li>').join('')+'</ul><a class="btn" href="'+GRUPO+'" target="_blank" rel="noopener">'+ic('wa')+t('Entrar no grupo','Entrar al grupo')+'</a> <button type="button" class="btn" id="shGrp" style="background:rgba(255,255,255,.18);color:#fff;margin-top:16px">'+ic('sh')+t('Enviar convite','Enviar invitación')+'</button></div><div class="qr"><img src="/img/guia/divulgacao/qr-grupo.svg" alt="QR"></div>';
 s.append(gp);
 gp.querySelector('#shGrp').onclick=()=>shareText(TX[7][UI]);
 s.append(cards(['w-grupo','ap:grupo','ap:boas-vindas'],'story'));
 const st=document.createElement('div');st.style.marginTop='16px';st.innerHTML='<h3 style="font-family:var(--display);font-weight:900;color:var(--night);margin:6px 0 10px">'+t('Todas as artes para o Status (1080 × 1920)','Todas las artes para el Estado (1080 × 1920)')+'</h3>';
 st.append(table(ALL.concat(['ap:parceria-guia','ap:parceria-conecta','ap:promo-fim-ano','ap:pdg','ap:braz','ap:guia-tudo','ap:guia-celular','ap:guia-cara-nova','ap:empresas','ap:cena']),['story']));s.append(st);

 // grupo Conecta Empleos y Oportunidades
 s=add(0,'sg2',t('Grupo Conecta Empleos y Oportunidades','Grupo Conecta Empleos y Oportunidades'),t('O grupo de WhatsApp de vagas e oportunidades do Conecta Santa Rita: logo, link curto, QR, artes e mensagens prontas.','El grupo de WhatsApp de empleos y oportunidades de Conecta Santa Rita: logo, link corto, QR, artes y mensajes listos.'));
 const g2=document.createElement('div');g2.className='grp';g2.style.background='linear-gradient(135deg,#3A0A6A,#7A12C4 60%,#25D366)';
 g2.innerHTML='<div><h3>Conecta Santa Rita | Empleos y Oportunidades</h3><p>'+t('Vagas de emprego, pessoas procurando trabalho, cursos e oportunidades de Santa Rita, direto no WhatsApp. Grupo moderado, com regras claras e sem golpes.','Ofertas de empleo, personas que buscan trabajo, cursos y oportunidades de Santa Rita, directo en WhatsApp. Grupo moderado, con reglas claras y sin estafas.')+'</p><ul>'+(UI==='pt'?['Vagas','Procuro trabalho','Cursos','Oportunidades','Bicos']:['Empleos','Busco trabajo','Cursos','Oportunidades','Changas']).map(x=>'<li>'+x+'</li>').join('')+'</ul><p style="margin-top:12px"><b>'+t('Link curto para divulgar','Link corto para difundir')+':</b> guiadesantarita.com/empleos</p><a class="btn" href="'+GRUPO2+'" target="_blank" rel="noopener" style="color:#3A0A6A">'+ic('wa')+t('Entrar no grupo','Entrar al grupo')+'</a> <button type="button" class="btn" id="cpG2" style="background:rgba(255,255,255,.18);color:#fff;margin-top:16px">'+ic('cp')+t('Copiar link','Copiar link')+'</button> <button type="button" class="btn" id="shG2" style="background:rgba(255,255,255,.18);color:#fff;margin-top:16px">'+ic('sh')+t('Enviar convite','Enviar invitación')+'</button></div><div class="qr"><img src="/img/guia/divulgacao/qr-grupo-empleos.svg" alt="QR"></div>';
 s.append(g2);
 g2.querySelector('#cpG2').onclick=()=>copy(GRUPO2S);
 g2.querySelector('#shG2').onclick=()=>shareText(TX.find(x=>x.c==='g2')[UI]);
 s.append(cards(['cx-grupo','cx-g-regras','cx-g-vaga','cx-g-busco'],'story'));
 sub(s,t('Logo e foto do grupo','Logo y foto del grupo'));
 s.append(grid([{file:'marca/conecta-empleos-oportunidades-logo-transparente.png',dn:'conecta-empleos-oportunidades-logo-transparente.png',thumb:'pv/logo-conecta-empleos-oportunidades-logo-transparente.webp',h:200,bg:'#fff',flat:1,title:t('Logo do grupo (transparente)','Logo del grupo (transparente)'),fmt:'PNG',dim:'838 × 1134 px'},{file:'redes/foto-perfil-grupo-conecta.png',dn:'foto-grupo-conecta-empleos-1080.png',thumb:'pv/redes-foto-perfil-grupo-conecta.webp',h:200,flat:1,title:t('Foto do grupo no WhatsApp','Foto del grupo en WhatsApp'),fmt:'PNG',dim:'1080 × 1080 px'},{file:'qr/qr-grupo-conecta-empleos.png',dn:'qr-grupo-conecta-empleos.png',thumb:'pv/qr-grupo-conecta-empleos.webp',h:200,bg:'#fff',flat:1,title:'QR · guiadesantarita.com/empleos',fmt:'PNG',dim:'1000 × 1000 px'}]));
 sub(s,t('Mensagens prontas do grupo','Mensajes listos del grupo'));
 s.append(txList(TX.filter(x=>x.c==='g2')));
 // 10 banners e flyers
 s=add(10,'s10',t('Banners e flyers','Banners y flyers'),t('Flyer A4 em alta resolução (2480 × 3508 px, 300 dpi, pronto para imprimir) e banner horizontal 1920 × 1080 para telas, Facebook e apresentações.','Flyer A4 en alta resolución (2480 × 3508 px, 300 dpi, listo para imprimir) y banner horizontal 1920 × 1080 para pantallas, Facebook y presentaciones.'));
 s.append(table(ALL,['flyer','banner']));

 // kit redes sociais
 s=add(0,'sred',t('Kit para redes sociais','Kit para redes sociales'),t('Capas de destaques do Instagram, fotos de perfil, capas do Facebook e carrosséis prontos para postar.','Portadas de destacadas de Instagram, fotos de perfil, portadas de Facebook y carruseles listos para publicar.'));
 sub(s,t('Capas de destaques do Instagram (sem texto, servem nos dois idiomas)','Portadas de destacadas de Instagram (sin texto, sirven en los dos idiomas)'));
 const HLN=[['guia','negocios',t('Negócios','Negocios')],['guia','comer',t('Comer','Comer')],['guia','abertos',t('Abertos','Abiertos')],['guia','delivery','Delivery'],['guia','promocoes',t('Promoções','Promociones')],['guia','eventos','Eventos'],['guia','parceiros',t('Parceiros','Socios')],['guia','grupo',t('Grupo','Grupo')],['guia','novos',t('Novos','Nuevos')],['guia','dicas',t('Dicas','Tips')],['conecta','empregos',t('Empregos','Empleos')],['conecta','oportunidades','Oportunidades'],['conecta','comunidade',t('Comunidade','Comunidad')],['conecta','classificados',t('Classificados','Clasificados')],['conecta','eventos','Eventos'],['conecta','conexoes',t('Conexões','Conexiones')]];
 s.append(grid(HLN.map(([g,n,lb])=>({file:'redes/destaque-'+g+'-'+n+'.png',dn:'destaque-'+g+'-'+n+'.png',thumb:'pv/redes-destaque-'+g+'-'+n+'.webp',h:220,title:(g==='guia'?'Guia':'Conecta')+' · '+lb,fmt:'PNG',dim:'1080 × 1920 px'}))));
 sub(s,t('Fotos de perfil','Fotos de perfil'));
 s.append(grid([['guia',t('Perfil da Guia (Instagram, Facebook, WhatsApp)','Perfil de la Guía (Instagram, Facebook, WhatsApp)')],['conecta',t('Perfil do Conecta','Perfil de Conecta')],['grupo-guia',t('Foto do grupo Mercado & Negócios','Foto del grupo Mercado & Negocios')],['grupo-conecta',t('Foto do grupo Conecta Empleos','Foto del grupo Conecta Empleos')]].map(([n,ti])=>({file:'redes/foto-perfil-'+n+'.png',dn:'foto-perfil-'+n+'-1080.png',thumb:'pv/redes-foto-perfil-'+n+'.webp',h:200,flat:1,title:ti,fmt:'PNG',dim:'1080 × 1080 px'}))));
 sub(s,t('Capas do Facebook','Portadas de Facebook'));
 s.append(grid([['guia','Guia de Santa Rita'],['conecta','Conecta Santa Rita'],['parceria','Guia + Conecta']].flatMap(([n,ti])=>['pt','es'].map(l=>({l,file:'redes/capa-facebook-'+n+'-'+l+'.jpg',dn:'capa-facebook-'+n+'-'+l+'.jpg',thumb:'pv/redes-capa-facebook-'+n+'-'+l+'.webp',h:160,title:t('Capa do Facebook · ','Portada de Facebook · ')+ti,fmt:'JPG',dim:'1640 × 624 px'})))));
 [['guia',t('Carrossel: Como usar a Guia (5 slides)','Carrusel: Cómo usar la Guía (5 slides)')],['conecta',t('Carrossel: Como publicar no Conecta (5 slides)','Carrusel: Cómo publicar en Conecta (5 slides)')]].forEach(([g,ti])=>{sub(s,ti);
  s.append(grid(['pt','es'].flatMap(l=>[1,2,3,4,5].map(i=>({l,file:'redes/carrossel-'+g+'-'+i+'-'+l+'.jpg',dn:'carrossel-'+g+'-'+i+'-'+l+'.jpg',thumb:'pv/redes-carrossel-'+g+'-'+i+'-'+l+'.webp',title:'Slide '+i+' · '+ti.split(' (')[0].replace(/^Carross?e?l: /,''),fmt:'JPG · Feed',dim:'1080 × 1350 px'})))))});

 // impressão
 s=add(0,'simp',t('Materiais para imprimir','Materiales para imprimir'),t('Cartão de visita, roll-up e cartazes. Os flyers A4 da seção Banners e flyers têm a mesma proporção do A3: imprima em A3 sem cortar.','Tarjeta, roll-up y carteles. Los flyers A4 de la sección Banners y flyers tienen la misma proporción que el A3: imprimilos en A3 sin recortar.'));
 s.append(grid(['pt','es'].flatMap(l=>[{l,file:'impressao/cartao-visita-frente-'+l+'.jpg',dn:'cartao-visita-frente-'+l+'.jpg',thumb:'pv/impressao-cartao-visita-frente-'+l+'.webp',h:170,title:t('Cartão de visita · frente','Tarjeta · frente'),fmt:'JPG 300 dpi',dim:'90 × 50 mm'},{l,file:'impressao/cartao-visita-verso-'+l+'.jpg',dn:'cartao-visita-verso-'+l+'.jpg',thumb:'pv/impressao-cartao-visita-verso-'+l+'.webp',h:170,title:t('Cartão de visita · verso (QR)','Tarjeta · dorso (QR)'),fmt:'JPG 300 dpi',dim:'90 × 50 mm'},{l,file:'impressao/rollup-85x200-'+l+'.jpg',dn:'rollup-guia-85x200-'+l+'.jpg',thumb:'pv/impressao-rollup-85x200-'+l+'.webp',h:260,title:t('Roll-up / banner de pé','Roll-up / banner de pie'),fmt:'JPG',dim:'85 × 200 cm'}])));
 sub(s,t('Selo para porta e balcão','Sello para puerta y mostrador'));
 s.append(cards(['g-selo']));
 // 11 textos
 s=add(11,'s11',t('Textos prontos para publicação','Textos listos para publicar'),t('Copie e cole no Instagram, no WhatsApp ou envie direto.','Copiá y pegá en Instagram, en WhatsApp o enviá directo.'));
 Object.keys(TXC).forEach(c=>{const L=TX.filter(x=>String(x.c)===c);if(!L.length)return;sub(s,TXC[c][UI==='pt'?0:1]);s.append(txList(L))});
 if(0){const tx=document.createElement('div');tx.className='txs';
 TX.forEach(x=>['pt','es'].forEach(l=>{const e=document.createElement('article');e.className='tx';e.dataset.lang=l;
  e.innerHTML='<header><b>'+(UI==='pt'?x.k:x.e)+'</b><span class="lg '+l+'">'+l.toUpperCase()+'</span></header><pre></pre><div class="row"><button type="button" class="btn p" data-cp>'+ic('cp')+t('Copiar','Copiar')+'</button><button type="button" class="btn g" data-wa>'+ic('wa')+'WhatsApp</button></div>';
  e.querySelector('pre').textContent=x[l];
  e.querySelector('[data-cp]').onclick=ev=>copy(x[l],ev.currentTarget);e.querySelector('[data-wa]').onclick=()=>open('https://wa.me/?text='+encodeURIComponent(x[l]),'_blank');tx.append(e)}));
 s.append(tx);}
 // 12 links
 s=add(12,'s12',t('Links oficiais','Links oficiales'),'');
 const LK=[['globe','Guia de Santa Rita','https://guiadesantarita.com/'],['cnx','Conecta Santa Rita','https://guiadesantarita.com/conecta/'],['wa',t('Grupo oficial no WhatsApp','Grupo oficial en WhatsApp'),GRUPO],['wa',t('Grupo de vagas Conecta Empleos y Oportunidades','Grupo de empleos Conecta Empleos y Oportunidades'),GRUPO2S],['globe',t('Anunciar na Guia: planos','Anunciar en la Guía: planes'),'https://guiadesantarita.com/anunciar/'],['globe',t('Para quem chega em Santa Rita','Para quien llega a Santa Rita'),'https://guiadesantarita.com/llegar/'],['globe','Agenda de Santa Rita','https://guiadesantarita.com/conecta/agenda'],['globe','Tu Delivery','https://guiadesantarita.com/tu-delivery/'],['wa',t('WhatsApp da Guia · 0982 086 171','WhatsApp de la Guía · 0982 086 171'),'https://wa.me/'+WA],['ig','Instagram @guiasantarita','https://instagram.com/guiasantarita'],['ig','Instagram @conecta_santaritapy','https://instagram.com/conecta_santaritapy'],['store',t('Para negócios: cadastro e planos','Para negocios: registro y planes'),'https://guiadesantarita.com/negocios/'],['link',t('Esta Central de Divulgação','Esta Central de Difusión'),CENTRAL]];
 const lk=document.createElement('div');lk.className='lk';lk.innerHTML=LK.map(c=>'<a href="'+c[2]+'" target="_blank" rel="noopener"><span class="ic">'+ic(c[0])+'</span><span><b>'+c[1]+'</b><span>'+c[2].replace(/^https:\/\//,'').replace(/\/$/,'')+'</span></span></a>').join('');s.append(lk);
 // navegação
 document.getElementById('cats').innerHTML=S.map(([id,n,h])=>'<a href="#'+id+'">'+n+'. '+h+'</a>').join('');
 const n=document.querySelectorAll('.card[data-lang]').length;
 document.getElementById('stats').innerHTML=[[Object.keys(SZ).length,t('arquivos','archivos')],[Object.keys(AR).length,t('artes','artes')],[2,t('idiomas','idiomas')],[5,t('formatos','formatos')]].map(x=>'<div><b>'+x[0]+'</b><span>'+x[1]+'</span></div>').join('');
 document.querySelectorAll('main section').forEach(sc=>{const z=sc.querySelector('[data-zip]');if(z)z.hidden=!sc.querySelector('[data-files]')});
 filt();spy();
}
function filt(){document.querySelectorAll('[data-m]').forEach(b=>b.setAttribute('aria-pressed',b.dataset.m===ML));
 const q=(document.getElementById('q').value||'').trim().toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');
 document.querySelectorAll('main .card,main .tr,main .tx').forEach(e=>{const lg=e.dataset.lang;const okL=!lg||ML==='all'||lg===ML;const txt=(e.dataset.q||e.textContent).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'');e.classList.toggle('hide',!okL||(q&&!txt.includes(q)))});
 document.querySelectorAll('main section').forEach(sc=>{const any=!q||sc.querySelector('.card:not(.hide),.tr:not(.hide),.tx:not(.hide)');sc.classList.toggle('hide',!any)})}
let JSZ=null;const loadZip=()=>JSZ||(JSZ=new Promise((ok,no)=>{const sc=document.createElement('script');sc.src='/img/guia/divulgacao/jszip.min.js';sc.onload=()=>ok(window.JSZip);sc.onerror=no;document.head.append(sc)}));
async function zip(root,title){const seen=new Map();root.querySelectorAll('[data-files]').forEach(e=>{if(e.closest('.hide'))return;JSON.parse(e.dataset.files).forEach(([u,n])=>{if(!/\.mp4$/.test(u))seen.set(u,n)})});
 const list=[...seen];if(!list.length){toast(t('Nada para baixar aqui','Nada para descargar acá'));return}
 const P=document.getElementById('prog'),PT=document.getElementById('progT'),PB=document.getElementById('progB');P.classList.add('on');PT.textContent=t('Preparando ','Preparando ')+list.length+t(' arquivos…',' archivos…');PB.style.width='0';
 try{const Z=await loadZip();const z=new Z();const used=new Set();let i=0;
  for(const [u,n] of list){const r=await fetch(u);if(!r.ok)throw new Error(u);let nm=n;let k=2;while(used.has(nm))nm=n.replace(/(\.\w+)$/,'-'+(k++)+'$1');used.add(nm);z.file(nm,await r.blob());i++;PB.style.width=(i/list.length*90)+'%';PT.textContent=t('Baixando ','Descargando ')+i+' / '+list.length}
  PT.textContent=t('Criando o ZIP…','Creando el ZIP…');const b=await z.generateAsync({type:'blob',compression:'STORE'});PB.style.width='100%';
  const a=document.createElement('a');a.href=URL.createObjectURL(b);a.download='guia-santa-rita-'+(title||'kit').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'')+(ML!=='all'?'-'+ML:'')+'.zip';document.body.append(a);a.click();setTimeout(()=>{URL.revokeObjectURL(a.href);a.remove()},4000);
  setTimeout(()=>P.classList.remove('on'),1200)}catch(e){PT.textContent=t('Não deu para criar o ZIP. Baixe os arquivos um por um.','No se pudo crear el ZIP. Descargá los archivos uno por uno.');setTimeout(()=>P.classList.remove('on'),4000)}}
function spy(){const L=[...document.querySelectorAll('#cats a')];const io=new IntersectionObserver(es=>es.forEach(e=>{if(e.isIntersecting){L.forEach(a=>{const on=a.getAttribute('href')==='#'+e.target.id;a.classList.toggle('on',on);if(on){const c=a.parentNode;c.scrollTo({left:a.offsetLeft-(c.clientWidth-a.offsetWidth)/2,behavior:'auto'})}})}}),{rootMargin:'-140px 0px -60% 0px'});document.querySelectorAll('main section').forEach(s=>io.observe(s))}
/* ações */
const toast=m=>{const e=document.getElementById('toast');e.textContent=m;e.classList.add('on');clearTimeout(e._t);e._t=setTimeout(()=>e.classList.remove('on'),2200)};
/* 08/12: cópia que funciona no iPhone (Safari/Chrome iOS): primeiro o jeito síncrono dentro do toque, depois a API nova; se nada der, seleciona o texto para copiar à mão */
function copySync(s){const a=document.createElement('textarea');a.value=s;a.setAttribute('readonly','');a.contentEditable='true';a.style.cssText='position:fixed;top:0;left:0;width:1px;height:1px;opacity:0;font-size:16px;border:0;padding:0';document.body.append(a);
 const r=document.createRange();r.selectNodeContents(a);const sel=getSelection();sel.removeAllRanges();sel.addRange(r);a.focus({preventScroll:true});a.setSelectionRange(0,s.length);let ok=false;try{ok=document.execCommand('copy')}catch(e){}a.remove();sel.removeAllRanges();return ok}
function copy(s,el){let ok=copySync(s);const done=()=>toast(t('Texto copiado ✓','Texto copiado ✓'));
 if(ok)return done();
 if(navigator.clipboard&&navigator.clipboard.writeText){navigator.clipboard.writeText(s).then(done,()=>manual(el))}else manual(el)}
function manual(el){const pre=el&&el.closest('.tx')&&el.closest('.tx').querySelector('pre');if(pre){const r=document.createRange();r.selectNodeContents(pre);const sel=getSelection();sel.removeAllRanges();sel.addRange(r)}toast(t('Texto selecionado: toque e segure para copiar','Texto seleccionado: mantené presionado para copiar'))}
function shareText(s){if(navigator.share)navigator.share({text:s}).catch(()=>{});else open('https://wa.me/?text='+encodeURIComponent(s),'_blank')}
async function shareFile(u,fn,title){const url=new URL(u,location.href).href;
 try{if(navigator.canShare){const r=await fetch(u);const b=await r.blob();const f=new File([b],fn,{type:b.type});if(navigator.canShare({files:[f]})){await navigator.share({files:[f],title});return}}}catch(e){if(e&&e.name==='AbortError')return}
 shareText(title+'\n'+url)}
function view(u,title,dn,vid){const lb=document.getElementById('lb');document.getElementById('lbT').textContent=title;
 document.getElementById('lbM').innerHTML=vid?'<video src="'+u+'" controls autoplay playsinline></video>':'<img src="'+u+'" alt="">';
 document.getElementById('lbB').innerHTML='<a class="btn p" href="'+u+'" download="'+dn+'">'+ic('dl')+t('Baixar','Descargar')+'</a><button type="button" class="btn l" id="lbS">'+ic('sh')+t('Compartilhar','Compartir')+'</button><button type="button" class="btn w" id="lbX">'+t('Fechar','Cerrar')+'</button>';
 document.getElementById('lbS').onclick=()=>shareFile(u,dn,title);document.getElementById('lbX').onclick=close;lb.classList.add('on');document.body.style.overflow='hidden'}
function close(){const lb=document.getElementById('lb');lb.classList.remove('on');document.getElementById('lbM').innerHTML='';document.body.style.overflow=''}
document.getElementById('lb').addEventListener('click',e=>{if(e.target.id==='lb')close()});addEventListener('keydown',e=>{if(e.key==='Escape')close()});
document.querySelectorAll('[data-ui]').forEach(b=>b.onclick=()=>{UI=b.dataset.ui;if(ML!=='all')ML=UI;build()});
document.querySelectorAll('[data-m]').forEach(b=>b.onclick=()=>{ML=b.dataset.m;filt()});
document.getElementById('q').addEventListener('input',filt);
document.getElementById('kitAll').onclick=()=>zip(document.getElementById('main'),'kit-completo');
document.getElementById('shareCentral').onclick=()=>{const s=t('Central de Divulgação da Guia de Santa Rita: logos, artes e textos oficiais da Guia e do Conecta.','Central de Difusión de la Guía de Santa Rita: logos, artes y textos oficiales de la Guía y de Conecta.');if(navigator.share)navigator.share({title:'Central de Divulgação | Guía Santa Rita',text:s,url:CENTRAL}).catch(()=>{});else open('https://wa.me/?text='+encodeURIComponent(s+'\n'+CENTRAL),'_blank')};
build();
})();
</script>
</body></html>
