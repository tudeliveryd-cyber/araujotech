<?php
@ini_set('display_errors', '0'); error_reporting(0);
// 04/12: página para o Google de cada busca comum: /santa-rita/<tema> ("Pizzerías en Santa Rita" / "Pizzaria em Santa Rita").
// /santa-rita/ lista todos os temas. Só mostra negócios reais da Guía; tema sem negócio volta para a capa.
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: public, max-age=900');
require __DIR__ . '/../sitio/prods_lib.php';
require __DIR__ . '/../sitio/guia_lib.php';
$LQ = in_array($_GET['l'] ?? '', ['pt', 'es'], true) ? $_GET['l'] : ''; // 11/12: ?l=pt = mesma página em português (para o Google achar a versão PT)
require __DIR__ . '/../sitio/guia_seo.php';
$e = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$host = preg_match('/(^|\.)guiadesantarita\.com$/i', (string)($_SERVER['HTTP_HOST'] ?? '')) ? 'https://guiadesantarita.com' : 'https://araujotechsistemas.com/guia';
$G = $host . '/';
$s = strtolower((string)($_GET['s'] ?? ''));
$T = []; try { $T = guia_seo_topics(); } catch (Throwable $t) {}
$x = ($s !== '' && isset($T[$s])) ? $T[$s] : null;
if ($s !== '' && !$x) { header('Location: ' . $G . 'santa-rita/', true, 302); exit; }
$wa = function ($n) { /* 07/12: aceita também números de fora (+55 Brasil etc.), igual a guia_wa() em sitio/guia_lib.php */ $r = trim((string)$n); $n = preg_replace('/\D/', '', $r); if ($n === '') return ''; if (strpos($n, '00') === 0) return substr($n, 2); if ($r[0] === '+') return $n; if ($n[0] === '0') return '595' . substr($n, 1); if (strpos($n, '595') === 0 || (strpos($n, '55') === 0 && strlen($n) >= 12)) return $n; if (strlen($n) === 11 && $n[2] === '9') return '55' . $n; return strlen($n) <= 10 ? '595' . $n : $n; };
if ($x) {
  $n = count($x['l']);
  $title = $x['es'] . ' en Santa Rita, Paraguay';
  $h1 = $x['es'] . ' en Santa Rita';
  $sub = $x['pt'] . ' em Santa Rita';
  $desc = $n . ' ' . ($n === 1 ? 'opción' : 'opciones') . ' de ' . mb_strtolower($x['es']) . ' en Santa Rita, Paraguay, con WhatsApp, dirección y horario. ' . $x['pt'] . ' em Santa Rita: ' . $n . ' ' . ($n === 1 ? 'opção' : 'opções') . ' na Guía de Santa Rita.';
  $self = $host . '/santa-rita/' . $s;
  $ld = ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $h1, 'itemListElement' => []];
  foreach ($x['l'] as $i => $it) $ld['itemListElement'][] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $host . $it['u'], 'name' => $it['n']];
  // 11/12: perguntas frequentes (aparecem na página e vão para o Google como FAQPage) + trilha Guía › Rubros › tema
  $lst = function ($l) { $n = array_map(function ($i) { return $i['n']; }, array_slice($l, 0, 6)); return implode(', ', $n) . (count($l) > 6 ? '…' : ''); };
  $tdL = array_values(array_filter($x['l'], function ($i) { return $i['td']; }));
  $rcL = array_values(array_filter($x['l'], function ($i) { return $i['rc']; }));
  $faq = ['es' => [], 'pt' => []];
  $faq['es'][] = ['¿Dónde encontrar ' . mb_strtolower($x['es']) . ' en Santa Rita?', 'La Guía de Santa Rita tiene ' . $n . ' ' . ($n === 1 ? 'opción' : 'opciones') . ': ' . $lst($x['l']) . '. Cada una con dirección, horario y WhatsApp.'];
  $faq['pt'][] = ['Onde encontrar ' . mb_strtolower($x['pt']) . ' em Santa Rita?', 'O Guia de Santa Rita tem ' . $n . ' ' . ($n === 1 ? 'opção' : 'opções') . ': ' . $lst($x['l']) . '. Cada uma com endereço, horário e WhatsApp.'];
  if ($rcL) { $faq['es'][] = ['¿Cuáles recomienda la Guía?', 'Recomendados por la Guía: ' . $lst($rcL) . '.']; $faq['pt'][] = ['Quais o Guia recomenda?', 'Recomendados pelo Guia: ' . $lst($rcL) . '.']; }
  if ($tdL) { $faq['es'][] = ['¿Cuáles tienen delivery?', 'Con delivery de Tu Delivery: ' . $lst($tdL) . '.']; $faq['pt'][] = ['Quais têm delivery?', 'Com delivery da Tu Delivery: ' . $lst($tdL) . '.']; }
  $faq['es'][] = ['¿Cómo hago una consulta o un pedido?', 'Tocá el nombre para ver la dirección, el horario y si está abierto ahora, o el botón verde para escribir directo por WhatsApp. No hace falta registrarse.'];
  $faq['pt'][] = ['Como faço uma consulta ou um pedido?', 'Toque no nome para ver o endereço, o horário e se está aberto agora, ou no botão verde para chamar direto no WhatsApp. Não precisa se cadastrar.'];
  $fl = $LQ === 'pt' ? 'pt' : 'es';
  $ldF = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(function ($q) { return ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]]; }, $faq[$fl])];
  $ldB = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Guía de Santa Rita', 'item' => $G],
    ['@type' => 'ListItem', 'position' => 2, 'name' => $fl === 'pt' ? 'Ramos' : 'Rubros', 'item' => $host . '/santa-rita/'],
    ['@type' => 'ListItem', 'position' => 3, 'name' => $x[$fl], 'item' => $self]]];
} else {
  $title = 'Negocios de Santa Rita por rubro';
  $h1 = 'Negocios de Santa Rita por rubro'; $sub = 'Negócios de Santa Rita por ramo';
  $desc = 'Pizzerías, farmacias, supermercados, talleres y más en Santa Rita, Paraguay. Pizzaria, farmácia, mercado e muito mais em Santa Rita.';
  $self = $host . '/santa-rita/'; $ld = null;
  $faq = null; $ldF = null;
  $ldB = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => 'Guía de Santa Rita', 'item' => $G],
    ['@type' => 'ListItem', 'position' => 2, 'name' => $LQ === 'pt' ? 'Ramos' : 'Rubros', 'item' => $self]]];
}
?><!doctype html>
<html lang="<?= $LQ === 'pt' ? 'pt' : 'es' ?>"><head>
<script>/* 11/12: ?l=pt ou ?l=es no endereço escolhe o idioma (uma vez; depois vale o botão ES/PT) */try{var q=/[?&]l=(es|pt)(&|$)/.exec(location.search),k='gl:'+location.pathname+location.search;if(q&&!sessionStorage.getItem(k)){sessionStorage.setItem(k,'1');localStorage.setItem('at_lang',q[1])}}catch(e){}</script><script>/* 11/12: letra maior escolhida no menu Más */try{var z=+localStorage.getItem('at_fs');if(z>1&&z<1.3)document.documentElement.style.zoom=z}catch(e){}</script><script>/* 11/12: erro de JS no celular do visitante vai para a Central (só a mensagem, sem dados pessoais) */(function(){var n=0,S={};function snd(m,s){try{if(n>=5||navigator.webdriver||location.protocol!=='https:')return;m=String(m||'').slice(0,200);if(!m||/Failed to fetch|NetworkError|Load failed|AbortError|cancelad|Script error/i.test(m))return;var k=m+s;if(S[k])return;S[k]=1;n++;var d=JSON.stringify({m:m,s:String(s||'').slice(0,100),p:location.pathname.slice(0,60)}),u=(/guiadesantarita\.com$/.test(location.hostname)?'https://araujotechsistemas.com':'')+'/sitio/guia_err.php';if(navigator.sendBeacon)navigator.sendBeacon(u,d);else fetch(u,{method:'POST',body:d,keepalive:true,mode:'no-cors'})}catch(e){}}addEventListener('error',function(e){if(!e.message||/-extension:|^(?!https?:)/.test(e.filename||'https:'))return;snd(e.message,(e.filename||'').replace(/^.*\//,'').replace(/\?.*/,'')+':'+(e.lineno||0)+':'+(e.colno||0))});addEventListener('unhandledrejection',function(e){var r=e.reason;if(!r||!(r instanceof Error))return;snd('Promise: '+r.message,String(r.stack||'').split('\n')[1]||'')})})();</script>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= $e($title) ?> | Guía de Santa Rita</title>
<meta name="description" content="<?= $e($desc) ?>">
<link rel="canonical" href="<?= $e($self . ($LQ === 'pt' ? '?l=pt' : '')) ?>"><link rel="alternate" hreflang="es" href="<?= $e($self) ?>"><link rel="alternate" hreflang="pt" href="<?= $e($self) ?>?l=pt"><link rel="alternate" hreflang="x-default" href="<?= $e($self) ?>">
<meta property="og:type" content="website"><meta property="og:site_name" content="Guía de Santa Rita"><meta property="og:title" content="<?= $e($title) ?>"><meta property="og:description" content="<?= $e($desc) ?>"><meta property="og:image" content="https://araujotechsistemas.com/img/guia/og-guia-capa.jpg"><meta property="og:url" content="<?= $e($self) ?>">
<link rel="icon" href="/img/guia/favicon.png?v=4"><meta name="theme-color" content="#24093F">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Red+Hat+Display:wght@700;900&family=Red+Hat+Text:wght@400;500;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<?php if ($ld): ?><script type="application/ld+json"><?= str_replace('</', '<\/', json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></script><?php endif; ?>
<?php foreach ([$ldB, $ldF] as $j) if ($j): ?><script type="application/ld+json"><?= str_replace('</', '<\/', json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></script><?php endif; ?>
<style>
:root{--purple:#8A12D6;--deep:#4A0A80;--night:#24093F;--lilac:#F3ECFB;--ink:#1A1222;--muted:#5F566B;--line:#E4DAF0;--yellow:#FFC21A;--display:"Red Hat Display",system-ui,sans-serif;--text:"Red Hat Text",system-ui,sans-serif}
*{box-sizing:border-box;margin:0}body{font-family:var(--text);color:var(--ink);background:#FBF8FE;line-height:1.55}
.hdr{background:#fff;border-bottom:1px solid #ECE6F3}.nav{max-width:860px;margin:0 auto;padding:0 16px;height:64px;display:flex;align-items:center;gap:12px}.nav img{height:40px;width:auto;display:block}.nav .sp{flex:1}
.bk{display:inline-flex;align-items:center;gap:6px;text-decoration:none;font-weight:700;font-size:14px;color:var(--deep);border:1px solid var(--line);background:#F4F0F9;border-radius:999px;padding:7px 12px}
main{max-width:860px;margin:0 auto;padding:22px 16px 40px}
h1{font-family:var(--display);font-weight:900;font-size:clamp(28px,6vw,40px);line-height:1.1;letter-spacing:-.4px}
.sub{margin-top:6px;font-size:17px;font-weight:700;color:var(--purple)}
.lead{margin-top:10px;color:var(--muted);font-size:15.5px}
.ls{list-style:none;padding:0;margin:20px 0 0;display:grid;gap:12px}
.it{display:flex;gap:14px;align-items:center;background:#fff;border:1px solid var(--line);border-radius:18px;padding:14px}
.it.rc{border:2px solid var(--yellow)}
.lg{width:56px;height:56px;border-radius:14px;flex:none;overflow:hidden;background:var(--lilac);display:grid;place-items:center;font-family:var(--display);font-weight:900;color:var(--deep);font-size:20px}.lg img{width:100%;height:100%;object-fit:cover;display:block}
.tx{flex:1;min-width:0}.tx a{color:var(--ink);font-weight:800;font-size:17px;text-decoration:none}.tx a:hover{text-decoration:underline}.tx small{display:block;color:var(--muted);font-size:14px}
.tg{display:inline-block;margin-left:6px;font-size:11.5px;font-weight:800;padding:2px 8px;border-radius:999px;background:#FFF4D1;color:#7A5200;vertical-align:2px}
.wa{flex:none;display:inline-flex;align-items:center;gap:6px;background:#25D366;color:#fff;font-weight:800;font-size:14px;text-decoration:none;padding:10px 14px;border-radius:12px}
.tp{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}.tp a{font-size:14.5px;font-weight:700;text-decoration:none;color:var(--deep);background:#fff;border:1px solid var(--line);border-radius:999px;padding:8px 13px}.tp a b{color:var(--muted);font-weight:600;margin-left:4px}
h2{font-family:var(--display);font-weight:900;font-size:21px;margin-top:30px}
.cta{margin-top:26px;padding:18px;border-radius:18px;background:var(--lilac);font-size:15px}.cta a{color:var(--deep);font-weight:800}
.go{display:inline-flex;margin-top:18px;background:var(--deep);color:#fff;font-weight:800;text-decoration:none;padding:12px 18px;border-radius:14px}
a:focus-visible{outline:3px solid var(--yellow);outline-offset:2px}
.bc{font-size:13.5px;color:var(--muted);margin-bottom:10px}.bc a{color:var(--deep);font-weight:700;text-decoration:none}.bc a:hover{text-decoration:underline}.bc span{margin:0 6px;opacity:.6}
.faq{margin-top:12px;display:grid;gap:10px}.faq details{background:#fff;border:1px solid var(--line);border-radius:16px;padding:12px 16px}.faq summary{font-weight:800;cursor:pointer;font-size:15.5px;list-style:none;display:flex;justify-content:space-between;gap:10px}.faq summary::-webkit-details-marker{display:none}.faq summary::after{content:"+";color:var(--purple);font-size:20px;line-height:1}.faq details[open] summary::after{content:"–"}.faq p{margin-top:8px;color:var(--muted);font-size:15px}
@media(max-width:480px){.wa span{display:none}.wa{padding:10px 12px}}
</style>
</head>
<body>
<header class="hdr"><div class="nav"><a class="bk" href="<?= $e($G) ?>">Volver a la Guía</a><span class="sp"></span><a href="<?= $e($G) ?>" aria-label="Guía de Santa Rita"><img src="/img/guia/guia-logo-s.webp" alt="Guía de Santa Rita" width="83" height="40"></a></div></header>
<main id="main">
<nav class="bc" aria-label="Ruta"><a href="<?= $e($G) ?>">Guía</a><span>›</span><?php if ($x): ?><a href="<?= $e($host . '/santa-rita/') ?>">Rubros</a><span>›</span><b><?= $e($x['es']) ?></b><?php else: ?><b>Rubros</b><?php endif; ?></nav>
<h1><?= $e($h1) ?></h1>
<p class="sub"><?= $e($sub) ?></p>
<?php if ($x): ?>
<p class="lead" data-pt="<?= $e(count($x['l']) . ' ' . (count($x['l']) === 1 ? 'negócio' : 'negócios') . ' de Santa Rita, Paraguai, no Guia. Toque para ver o endereço, o horário e chamar no WhatsApp.') ?>"><?= count($x['l']) ?> <?= count($x['l']) === 1 ? 'negocio' : 'negocios' ?> de Santa Rita, Paraguay, en la Guía. Tocá para ver la dirección, el horario y escribir por WhatsApp.</p>
<ul class="ls">
<?php foreach ($x['l'] as $it): $w = $wa($it['wa']); $ini = mb_strtoupper(implode('', array_map(function ($p) { return mb_substr($p, 0, 1); }, array_slice(preg_split('/\s+/', trim($it['n'])), 0, 2)))); ?>
<li class="it<?= $it['rc'] ? ' rc' : '' ?>"><span class="lg"><?php if ($it['lg'] !== ''): ?><img src="<?= $e($it['lg']) ?>" alt="" loading="lazy" width="56" height="56"><?php else: ?><?= $e($ini) ?><?php endif; ?></span><span class="tx"><a href="<?= $e($host . $it['u']) ?>"><?= $e($it['n']) ?></a><?php if ($it['rc']): ?><span class="tg">Recomendado</span><?php endif; ?><?php if ($it['d'] !== ''): ?><small><?= $e($it['d']) ?></small><?php endif; ?></span><?php if (strlen($w) >= 10): ?><a class="wa" href="<?= $e('https://wa.me/' . $w . '?text=' . rawurlencode('¡Hola! Te encontré en la Guía de Santa Rita.')) ?>" target="_blank" rel="noopener nofollow" aria-label="WhatsApp de <?= $e($it['n']) ?>">WhatsApp<span>&nbsp;→</span></a><?php endif; ?></li>
<?php endforeach; ?>
</ul>
<a class="go" href="<?= $e($G) ?>">Ver todo en la Guía de Santa Rita</a>
<?php endif; ?>
<?php if (!empty($faq)): foreach (['es', 'pt'] as $fq): ?>
<section class="fqw" data-fl="<?= $fq ?>"<?= $fq === 'pt' ? ' hidden' : '' ?>><h2><?= $fq === 'pt' ? 'Perguntas frequentes' : 'Preguntas frecuentes' ?></h2><div class="faq"><?php foreach ($faq[$fq] as $i => $q): ?><details<?= $i === 0 ? ' open' : '' ?>><summary><?= $e($q[0]) ?></summary><p><?= $e($q[1]) ?></p></details><?php endforeach; ?></div></section>
<?php endforeach; endif; ?>
<?php $oth = array_diff_key($T, [$s => 1]); if ($oth): ?>
<h2><?= $x ? 'Otros rubros en Santa Rita' : 'Elegí un rubro' ?></h2>
<div class="tp"><?php foreach ($oth as $k => $t): ?><a href="<?= $e($host . '/santa-rita/' . $k) ?>"><span data-pt="<?= $e($t['pt']) ?>"><?= $e($t['es']) ?></span><b><?= count($t['l']) ?></b></a><?php endforeach; ?></div>
<?php endif; ?>
<p class="cta"><span data-pt="Tem um negócio em Santa Rita e ele não está aqui?">¿Tenés un negocio en Santa Rita y no está acá?</span> <a href="<?= $e('https://wa.me/595982086171?text=' . rawurlencode('¡Hola! Quiero aparecer en la Guía de Santa Rita' . ($x ? ' (' . $x['es'] . ')' : '') . '.')) ?>" target="_blank" rel="noopener">Escribinos por WhatsApp</a> <span data-pt="ou veja os">o mirá los</span> <a href="<?= $e($G) ?>anunciar/">planes de la Guía</a>.</p>
</main>
<footer id="gft"></footer><script src="/guia/rodape.js" defer></script>
<script>/* quem escolheu português vê os textos fixos da página em português */
(function(){try{if((function(){var v;try{v=localStorage.getItem('at_lang')}catch(e){}return v==='es'||v==='pt'?v:(/^pt/i.test(navigator.language||'')?'pt':'es')})()!=='pt')return}catch(e){return}document.documentElement.lang='pt';
var U={'Volver a la Guía':'Voltar ao Guia','Ver todo en la Guía de Santa Rita':'Ver tudo no Guia de Santa Rita','Otros rubros en Santa Rita':'Outros ramos em Santa Rita','Elegí un rubro':'Escolha um ramo','Escribinos por WhatsApp':'Fale com a gente no WhatsApp','planes de la Guía':'planos do Guia','Rubros':'Ramos','Guía':'Guia'};
var w=document.createTreeWalker(document.body,NodeFilter.SHOW_TEXT),n,L=[];while(n=w.nextNode())L.push(n);L.forEach(function(n){var k=n.nodeValue.trim();if(U[k])n.nodeValue=n.nodeValue.replace(k,U[k])});[].forEach.call(document.querySelectorAll('[data-pt]'),function(x){x.textContent=x.getAttribute('data-pt')});
var h=document.querySelector('h1'),s=document.querySelector('.sub');if(h&&s){var t=h.textContent;h.textContent=s.textContent;s.textContent=t};[].forEach.call(document.querySelectorAll('.fqw'),function(f){f.hidden=f.getAttribute('data-fl')!=='pt'});var bb=document.querySelector('.bc b');if(bb&&s&&h&&document.querySelector('.fqw'))bb.textContent=h.textContent.replace(/ em Santa Rita$/,'')})();</script>
<script>/* 05/12: botão ES/PT (a página abre no idioma do celular ou no escolhido antes) */
(function(){var L;try{L=localStorage.getItem('at_lang')}catch(e){}if(L!=='es'&&L!=='pt')L=/^pt/i.test(navigator.language||'')?'pt':'es';
var d=document.createElement('div');d.className='lgfx';d.setAttribute('role','group');d.setAttribute('aria-label','Idioma');
d.innerHTML='<button type="button" data-l="es">ES</button><button type="button" data-l="pt">PT</button>';
var st=document.createElement('style');st.textContent='.lgfx{position:fixed;left:12px;bottom:calc(12px + env(safe-area-inset-bottom,0px));z-index:9998;display:inline-flex;border-radius:999px;overflow:hidden;background:#fff;box-shadow:0 6px 18px -6px rgba(34,7,63,.45);border:1px solid #E7DDF3}.lgfx button{font:700 13px/1 system-ui,sans-serif;border:0;background:none;color:#5F566B;padding:9px 12px;cursor:pointer}.lgfx button[aria-pressed=true]{background:#4A0A80;color:#fff}@media print{.lgfx{display:none}}';
document.head.appendChild(st);[].forEach.call(d.querySelectorAll('button'),function(b){b.setAttribute('aria-pressed',b.getAttribute('data-l')===L?'true':'false');b.addEventListener('click',function(){var l=b.getAttribute('data-l');if(l===L)return;try{localStorage.setItem('at_lang',l)}catch(e){}location.reload()})});
document.body.appendChild(d)})();</script>
</body></html>
