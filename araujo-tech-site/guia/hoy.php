<?php
@ini_set('display_errors', '0'); error_reporting(0);
// 11/12: "Hoy en Santa Rita" (guiadesantarita.com/hoy e /hoje): o resumo do dia numa tela só, para abrir todo dia e mandar no grupo.
// Clima e câmbio (mesmos da capa), farmácia de turno, quem está aberto agora, promoções do dia, eventos de hoje e vagas novas.
// Tudo vem do que já está na Central; seção sem nada hoje não aparece.
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: public, max-age=300');
require __DIR__ . '/../sitio/prods_lib.php';
require __DIR__ . '/../sitio/guia_lib.php';
$LQ = in_array($_GET['l'] ?? '', ['pt', 'es'], true) ? $_GET['l'] : '';
$e = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$tz = new DateTimeZone('America/Asuncion'); $now = new DateTime('now', $tz); $day = $now->format('Y-m-d'); $wd = (int)$now->format('w'); $nm = (int)$now->format('G') * 60 + (int)$now->format('i');
$rev = strpos((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/revision/') === 0;
$gsr = preg_match('/(^|\.)guiadesantarita\.com$/i', (string)($_SERVER['HTTP_HOST'] ?? ''));
$host = $gsr ? 'https://guiadesantarita.com' : 'https://araujotechsistemas.com/guia';
$G = $rev ? '/revision/' : ($gsr ? '/' : '/guia/');
$self = 'https://guiadesantarita.com/hoy';
$p = []; try { $p = guia_pub(); } catch (Throwable $t) {}
$DN = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado']; $DP = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
$MN = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre']; $MP = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
$dES = ucfirst($DN[$wd]) . ' ' . (int)$now->format('j') . ' de ' . $MN[(int)$now->format('n')]; $dPT = ucfirst($DP[$wd]) . ', ' . (int)$now->format('j') . ' de ' . $MP[(int)$now->format('n')];
// aberto agora (fichas com horário cadastrado; mesma conta da capa)
$toM = function ($h) { return preg_match('/^(\d{1,2}):(\d{2})$/', (string)$h, $m) ? (int)$m[1] * 60 + (int)$m[2] : null; };
$openUntil = function ($dy) use ($toM, $wd, $nm) {
  if (!is_array($dy) || count($dy) !== 7) return null;
  foreach ([[$wd, 0], [($wd + 6) % 7, 1440]] as [$di, $off]) { $d = $dy[$di] ?? null; if (!is_array($d) || empty($d['on'])) continue;
    foreach (['a', 'b'] as $k) { $r = $d[$k] ?? null; if (!is_array($r)) continue; $a = $toM($r[0] ?? ''); $b = $toM($r[1] ?? ''); if ($a === null || $b === null) continue; if ($b <= $a) $b += 1440; $t = $nm + $off; if ($t >= $a && $t < $b) return $r[1]; } }
  return null; };
$open = []; $names = [];
foreach ((array)($p['dir'] ?? []) as $x) {
  $names['d:' . $x['id']] = [$x['n'], ($x['sl'] ?? '') !== '' ? $host . '/negocio/' . $x['sl'] : ''];
  if (!empty($x['tc']) || trim((string)($x['ci'] ?? '')) !== '') continue; // fechado temporariamente ou de outra cidade
  $ho = function_exists('guia_hx_open') ? guia_hx_open('d:' . $x['id']) : null; // 11/12: horário especial de feriado
  $u = $ho ? ($ho['on'] ? $ho['until'] : null) : $openUntil($x['dy'] ?? null); if ($u === null || ($x['sl'] ?? '') === '') continue;
  $open[] = ['n' => $x['n'], 'u' => $u, 'url' => $host . '/negocio/' . $x['sl'], 'lg' => $x['lg'] ?? '', 'food' => ($x['g'] ?? '') === 'food', 's' => (!empty($x['pr']) ? 4 : 0) + (!empty($x['td']) ? 2 : 0) + (($x['g'] ?? '') === 'food' ? 1 : 0)];
}
try { foreach (guia_clients() as $c) $names['v:' . $c['id']] = [$c['name'], $host . '/' . $c['id']]; } catch (Throwable $t) {}
usort($open, function ($a, $b) { return ($b['s'] <=> $a['s']) ?: strcmp($a['n'], $b['n']); });
$nOpen = count($open); $open = array_slice($open, 0, 8);
// promoções do dia e ofertas da semana
$promo = []; foreach ((array)($p['promo'] ?? []) as $x) { $nk = $names[$x['k'] . ':' . $x['id']] ?? null; if ($nk) $promo[] = ['n' => $nk[0], 'url' => $nk[1], 't' => $x['t']]; }
// eventos de hoje (Agenda da Central + eventos do Conecta)
$ev = []; foreach ((array)($p['ev'] ?? []) as $x) if (($x['d'] ?? '') === $day) $ev[] = ['t' => $x['t'], 'h' => $x['h'] ?? '', 'l' => $x['l'] ?? '', 'url' => ''];
try { $cxl = is_file(__DIR__ . '/conecta_lib.php') ? __DIR__ . '/conecta_lib.php' : __DIR__ . '/../sitio/conecta_lib.php'; if (is_file($cxl)) { require_once $cxl; foreach (cx_pubs() as $cx) { if (($cx['c'] ?? '') !== 'eve') continue; $xd = (array)($cx['x'] ?? []); $d0 = (string)($xd['data'] ?? ''); $d1 = (string)($xd['df'] ?? '') ?: $d0; if ($d0 === '' || $d0 > $day || $d1 < $day) continue; $ev[] = ['t' => $cx['t'], 'h' => (string)($xd['hora'] ?? ''), 'l' => trim(implode(' · ', array_filter([(string)($xd['local'] ?? ''), (string)($xd['end'] ?? '')]))), 'url' => !empty($cx['sl']) ? $host . '/conecta/eventos/' . $cx['sl'] : '']; } } } catch (Throwable $t) {}
usort($ev, function ($a, $b) { return strcmp($a['h'] ?: '99', $b['h'] ?: '99'); });
// vagas novas (últimos 3 dias)
$jobs = []; try { foreach (guia_jobs(false) as $j) { if (($j['d'] ?? '') !== '' && strtotime($j['d']) < strtotime($day) - 3 * 86400) continue; $jobs[] = ['t' => $j['t'], 'co' => is_array($j['co'] ?? null) ? ($j['co']['n'] ?? '') : '', 'url' => $host . '/vacante/' . str_replace(':', '.', $j['id'])]; if (count($jobs) >= 6) break; } } catch (Throwable $t) {}
$turno = $p['turno'] ?? null;
$hxT = function_exists('guia_hx') ? guia_hx('-') : null; // 11/12: hoje é feriado com horário especial?
$ic = function ($d, $s = 20) { return '<svg aria-hidden="true" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $d . '</svg>'; };
$I = ['sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>', 'fx' => '<path d="M4 7h13l-3-3M20 17H7l3 3"/>', 'plus' => '<path d="M12 5v14M5 12h14"/>', 'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>', 'tag' => '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="7.5" r="1.5"/>', 'cal' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>', 'job' => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/>', 'wa' => '<path d="M21 11.5a8.4 8.4 0 0 1-12.4 7.4L3 21l2.1-5.4A8.4 8.4 0 1 1 21 11.5z"/>', 'tel' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>', 'pin' => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>', 'arr' => '<path d="M5 12h14M13 6l6 6-6 6"/>'];
$desc = 'Hoy en Santa Rita: clima, cambio, farmacia de turno, quién está abierto ahora, promociones, eventos y empleos nuevos. Todo en la Guía de Santa Rita.';
$share = "Hoy en Santa Rita · " . $dES . "\nClima, cambio, farmacia de turno, quién está abierto ahora, eventos y empleos:\n" . $self;
$shareP = "Hoje em Santa Rita · " . $dPT . "\nClima, câmbio, farmácia de plantão, quem está aberto agora, eventos e vagas:\n" . $self . '?l=pt';
?><!doctype html>
<html lang="<?= $LQ === 'pt' ? 'pt' : 'es' ?>"><head>
<script>try{var q=/[?&]l=(es|pt)(&|$)/.exec(location.search),k='gl:'+location.pathname+location.search;if(q&&!sessionStorage.getItem(k)){sessionStorage.setItem(k,'1');localStorage.setItem('at_lang',q[1])}}catch(e){}</script><script>/* 11/12: letra maior escolhida no menu Más */try{var z=+localStorage.getItem('at_fs');if(z>1&&z<1.3)document.documentElement.style.zoom=z}catch(e){}</script><script>/* 11/12: erro de JS no celular do visitante vai para a Central (só a mensagem, sem dados pessoais) */(function(){var n=0,S={};function snd(m,s){try{if(n>=5||navigator.webdriver||location.protocol!=='https:')return;m=String(m||'').slice(0,200);if(!m||/Failed to fetch|NetworkError|Load failed|AbortError|cancelad|Script error/i.test(m))return;var k=m+s;if(S[k])return;S[k]=1;n++;var d=JSON.stringify({m:m,s:String(s||'').slice(0,100),p:location.pathname.slice(0,60)}),u=(/guiadesantarita\.com$/.test(location.hostname)?'https://araujotechsistemas.com':'')+'/sitio/guia_err.php';if(navigator.sendBeacon)navigator.sendBeacon(u,d);else fetch(u,{method:'POST',body:d,keepalive:true,mode:'no-cors'})}catch(e){}}addEventListener('error',function(e){if(!e.message||/-extension:|^(?!https?:)/.test(e.filename||'https:'))return;snd(e.message,(e.filename||'').replace(/^.*\//,'').replace(/\?.*/,'')+':'+(e.lineno||0)+':'+(e.colno||0))});addEventListener('unhandledrejection',function(e){var r=e.reason;if(!r||!(r instanceof Error))return;snd('Promise: '+r.message,String(r.stack||'').split('\n')[1]||'')})})();</script>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= $LQ === 'pt' ? 'Hoje em Santa Rita · ' . $e($dPT) : 'Hoy en Santa Rita · ' . $e($dES) ?> | Guía de Santa Rita</title>
<meta name="description" content="<?= $e($desc) ?>">
<?php if ($rev): ?><meta name="robots" content="noindex,nofollow"><?php endif; ?>
<link rel="canonical" href="<?= $e($self . ($LQ === 'pt' ? '?l=pt' : '')) ?>"><link rel="alternate" hreflang="es" href="<?= $e($self) ?>"><link rel="alternate" hreflang="pt" href="<?= $e($self) ?>?l=pt"><link rel="alternate" hreflang="x-default" href="<?= $e($self) ?>">
<meta property="og:type" content="website"><meta property="og:site_name" content="Guía de Santa Rita"><meta property="og:title" content="Hoy en Santa Rita · <?= $e($dES) ?>"><meta property="og:description" content="<?= $e($desc) ?>"><meta property="og:image" content="https://araujotechsistemas.com/img/guia/og-guia-capa.jpg"><meta property="og:url" content="<?= $e($self) ?>"><meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="/img/guia/favicon.png?v=4"><link rel="manifest" href="<?= $gsr ? '/manifest.webmanifest' : '/guia/manifest.webmanifest' ?>"><link rel="apple-touch-icon" href="/guia/icon-180.png?v=3"><meta name="theme-color" content="#24093F">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Red+Hat+Display:wght@700;900&family=Red+Hat+Text:wght@400;500;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<style>
:root{--purple:#8A12D6;--deep:#4A0A80;--night:#24093F;--lilac:#F3ECFB;--ink:#1A1222;--muted:#5F566B;--line:#E4DAF0;--yellow:#FFC21A;--green:#15803D;--display:"Red Hat Display",system-ui,sans-serif;--text:"Red Hat Text",system-ui,sans-serif}
*{box-sizing:border-box;margin:0}body{font-family:var(--text);color:var(--ink);background:#FBF8FE;line-height:1.45}a{color:inherit}
.hdr{background:rgba(255,255,255,.97);border-bottom:1px solid #ECE6F3;position:sticky;top:0;z-index:60}.nav{max-width:760px;margin:0 auto;padding:0 16px;height:60px;display:flex;align-items:center;gap:12px}
.bk{display:inline-flex;align-items:center;gap:6px;text-decoration:none;font-weight:700;font-size:14px;padding:7px 12px;border-radius:999px;border:1px solid #E4DAF0;background:#F4F0F9;color:var(--deep)}.nav .sp{flex:1}.nav img{height:38px;width:auto;display:block}
.hero{background:linear-gradient(135deg,var(--night),var(--deep) 60%,var(--purple));color:#fff;padding:26px 16px 30px}.hero>div{max-width:760px;margin:0 auto}
.hero small{display:inline-block;background:var(--yellow);color:var(--night);font-weight:800;font-size:12.5px;padding:4px 10px;border-radius:999px;letter-spacing:.02em}
.hero h1{font-family:var(--display);font-weight:900;font-size:clamp(30px,8vw,44px);line-height:1.05;margin-top:10px}.hero p{color:#E3D3FA;margin-top:6px;font-size:16px}
.shb{display:inline-flex;align-items:center;gap:8px;margin-top:16px;background:#fff;color:var(--deep);text-decoration:none;font-weight:800;font-size:15px;padding:11px 16px;border-radius:14px;border:0;cursor:pointer;font-family:inherit}.shb svg{color:var(--green)}
main{max-width:760px;margin:0 auto;padding:6px 16px 40px}
.g2{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:16px}
.card{background:#fff;border:1px solid var(--line);border-radius:18px;padding:16px;margin-top:14px}.g2 .card{margin-top:0}
.card h2{font-family:var(--display);font-weight:900;font-size:19px;display:flex;align-items:center;gap:8px;margin-bottom:10px}.card h2 svg{color:var(--purple);flex:none}.card h2 em{font-style:normal;margin-left:auto;font-size:13px;font-weight:800;color:var(--green);background:#E6F6EC;padding:3px 9px;border-radius:999px}
.big{font-family:var(--display);font-weight:900;font-size:30px;line-height:1.1}.mut{color:var(--muted);font-size:14px}
.ls{list-style:none;padding:0;display:grid;gap:8px}.ls li a,.ls li>span{display:flex;align-items:center;gap:10px;text-decoration:none;padding:10px 12px;border-radius:12px;background:var(--lilac)}
.ls img{width:36px;height:36px;border-radius:10px;object-fit:cover;background:#fff;flex:none}.ls b{font-weight:700;flex:1;min-width:0}.ls small{color:var(--muted);font-size:13px;white-space:nowrap}.ls i{font-style:normal;display:block;font-size:13px;color:var(--muted);font-weight:500}
.ls li a .ar{color:var(--deep);flex:none}
.tn{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}.tn a{display:inline-flex;align-items:center;gap:6px;text-decoration:none;font-weight:700;font-size:14px;padding:9px 13px;border-radius:12px;border:1px solid var(--line);color:var(--deep)}.tn a.pri{background:var(--green);border-color:var(--green);color:#fff}
.more{display:inline-flex;align-items:center;gap:6px;margin-top:10px;font-weight:800;font-size:14px;color:var(--deep);text-decoration:none}
.cta{margin-top:20px;border-radius:20px;padding:20px;background:linear-gradient(120deg,var(--deep),var(--purple));color:#fff;text-align:center}.cta b{font-family:var(--display);font-size:20px;display:block}.cta a{display:inline-block;margin-top:12px;background:#fff;color:var(--deep);text-decoration:none;font-weight:800;padding:11px 18px;border-radius:12px}
footer{padding:22px 0 36px;text-align:center;color:var(--muted);font-size:14px;border-top:1px solid var(--line)}
@media (max-width:420px){.g2{grid-template-columns:1fr}}
.hxb{margin-top:12px;background:var(--yellow);color:var(--night);font-weight:800;font-size:14.5px;padding:10px 14px;border-radius:14px}
</style></head>
<body>
<header class="hdr"><div class="nav"><a class="bk" href="<?= $e($G) ?>" data-pt="Voltar ao Guia">Volver a la Guía</a><span class="sp"></span><a href="<?= $e($G) ?>" aria-label="Guía de Santa Rita"><img src="/img/guia/guia-logo-s.webp" alt="Guía de Santa Rita" width="83" height="40"></a></div></header>
<section class="hero"><div><small data-pt="HOJE">HOY</small><h1 data-pt="Hoje em Santa Rita">Hoy en Santa Rita</h1><p data-pt="<?= $e($dPT) ?>"><?= $e($dES) ?></p>
<?php if ($hxT): ?><p class="hxb" data-pt="<?= $e(($hxT['np'] ?: $hxT['n']) . ': os horários podem mudar hoje. Os negócios com horário especial já aparecem certos aqui.') ?>"><?= $e($hxT['n'] . ': los horarios pueden cambiar hoy. Los negocios con horario especial ya aparecen bien acá.') ?></p><?php endif; ?>
<button class="shb" type="button" id="hs"><?= $ic($I['wa'], 20) ?><span data-pt="Mandar o dia no WhatsApp">Mandar el día por WhatsApp</span></button></div></section>
<main>
<div class="g2" id="wfx" hidden>
<div class="card" id="w" hidden><h2><?= $ic($I['sun']) ?><span data-pt="Clima">Clima</span></h2><p class="big" id="wt"></p><p class="mut" id="wm"></p></div>
<div class="card" id="fx" hidden><h2><?= $ic($I['fx']) ?><span data-pt="Câmbio">Cambio</span></h2><p class="big" id="fu"></p><p class="mut" id="fb"></p></div>
</div>
<?php if ($turno): ?><section class="card"><h2><?= $ic($I['plus']) ?><span data-pt="Farmácia de plantão">Farmacia de turno</span></h2><p class="big" style="font-size:24px"><?= $e($turno['n']) ?></p><?php if ($turno['a'] !== ''): ?><p class="mut"><?= $e($turno['a']) ?></p><?php endif; ?>
<div class="tn"><?php if ($turno['tel'] !== ''): ?><a class="pri" href="tel:<?= $e(preg_replace('/[^\d+]/', '', $turno['tel'])) ?>"><?= $ic($I['tel'], 16) ?><span data-pt="Ligar">Llamar</span> <?= $e($turno['tel']) ?></a><?php endif; ?><?php if ($turno['map'] !== ''): ?><a href="<?= $e($turno['map']) ?>" target="_blank" rel="noopener"><?= $ic($I['pin'], 16) ?><span data-pt="Como chegar">Cómo llegar</span></a><?php endif; ?></div></section><?php endif; ?>
<?php if ($open): ?><section class="card"><h2><?= $ic($I['clock']) ?><span data-pt="Aberto agora">Abierto ahora</span><em><?= (int)$nOpen ?></em></h2><ul class="ls">
<?php foreach ($open as $o): ?><li><a href="<?= $e($o['url']) ?>"><?php if ($o['lg'] !== ''): ?><img src="<?= $e($o['lg']) ?>" alt="" loading="lazy"><?php endif; ?><b><?= $e($o['n']) ?></b><small data-pt="até as <?= $e($o['u']) ?>">hasta las <?= $e($o['u']) ?></small><span class="ar"><?= $ic($I['arr'], 16) ?></span></a></li>
<?php endforeach; ?></ul><?php if ($nOpen > count($open)): ?><a class="more" href="<?= $e($G) ?>#abiertos"><span data-pt="Ver todos os abertos">Ver todos los abiertos</span><?= $ic($I['arr'], 16) ?></a><?php endif; ?></section><?php endif; ?>
<?php if ($promo): ?><section class="card"><h2><?= $ic($I['tag']) ?><span data-pt="Promoções de hoje">Promociones de hoy</span></h2><ul class="ls">
<?php foreach ($promo as $o): ?><li><<?= $o['url'] ? 'a href="' . $e($o['url']) . '"' : 'span' ?>><b><?= $e($o['n']) ?><i><?= $e($o['t']) ?></i></b><?php if ($o['url']): ?><span class="ar"><?= $ic($I['arr'], 16) ?></span><?php endif; ?></<?= $o['url'] ? 'a' : 'span' ?>></li>
<?php endforeach; ?></ul></section><?php endif; ?>
<?php if ($ev): ?><section class="card"><h2><?= $ic($I['cal']) ?><span data-pt="Eventos de hoje">Eventos de hoy</span></h2><ul class="ls">
<?php foreach (array_slice($ev, 0, 8) as $o): ?><li><<?= $o['url'] ? 'a href="' . $e($o['url']) . '"' : 'span' ?>><b><?= $e($o['t']) ?><?php if ($o['l'] !== ''): ?><i><?= $e($o['l']) ?></i><?php endif; ?></b><?php if ($o['h'] !== ''): ?><small><?= $e($o['h']) ?></small><?php endif; ?></<?= $o['url'] ? 'a' : 'span' ?>></li>
<?php endforeach; ?></ul><a class="more" href="<?= $e($host) ?>/conecta/agenda"><span data-pt="Ver a agenda completa">Ver la agenda completa</span><?= $ic($I['arr'], 16) ?></a></section><?php endif; ?>
<?php if ($jobs): ?><section class="card"><h2><?= $ic($I['job']) ?><span data-pt="Vagas novas">Empleos nuevos</span></h2><ul class="ls">
<?php foreach ($jobs as $o): ?><li><a href="<?= $e($o['url']) ?>"><b><?= $e($o['t']) ?><?php if ($o['co'] !== ''): ?><i><?= $e($o['co']) ?></i><?php endif; ?></b><span class="ar"><?= $ic($I['arr'], 16) ?></span></a></li>
<?php endforeach; ?></ul><a class="more" href="<?= $e($host) ?>/conecta/empleos"><span data-pt="Ver todas as vagas">Ver todos los empleos</span><?= $ic($I['arr'], 16) ?></a></section><?php endif; ?>
<section class="cta"><b data-pt="Tudo de Santa Rita no seu celular">Todo Santa Rita en tu celular</b><a href="<?= $e($G) ?>" data-pt="Abrir o Guia de Santa Rita">Abrir la Guía de Santa Rita</a></section>
</main>
<footer id="gft"></footer><script src="/guia/rodape.js" defer></script><script src="/guia/on.js" defer></script>
<script>
(function(){var L;try{L=localStorage.getItem('at_lang')}catch(e){}if(L!=='es'&&L!=='pt')L=/^pt/i.test(navigator.language||'')?'pt':'es';var pt=L==='pt';
if(pt){document.documentElement.lang='pt';document.title=<?= json_encode('Hoje em Santa Rita · ' . $dPT . ' | Guia de Santa Rita', JSON_UNESCAPED_UNICODE) ?>;[].forEach.call(document.querySelectorAll('[data-pt]'),function(e){e.textContent=e.getAttribute('data-pt')})}
document.getElementById('hs').addEventListener('click',function(){var t=pt?<?= json_encode($shareP, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>:<?= json_encode($share, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;window.open('https://wa.me/?text='+encodeURIComponent(t),'_blank','noopener')});
var n=function(v){return Math.round(+v).toLocaleString('es-PY')};
fetch('/sitio/guia.php?hoy=1').then(function(r){return r.ok?r.json():null}).then(function(j){if(!j)return;var any=false;
 if(j.w){any=true;document.getElementById('w').hidden=false;document.getElementById('wt').textContent=(+j.w.t)+'°C';document.getElementById('wm').textContent=(pt?'Mín. ':'Mín. ')+(+j.w.min)+'° · '+(pt?'Máx. ':'Máx. ')+(+j.w.max)+'°'+(+j.w.rain>0?(pt?' · chuva ':' · lluvia ')+j.w.rain+' mm':'')}
 if(j.fx&&j.fx.usd){any=true;document.getElementById('fx').hidden=false;document.getElementById('fu').textContent='US$ 1 = '+n(j.fx.usd);document.getElementById('fb').textContent=(j.fx.brl?'R$ 1 = Gs. '+n(j.fx.brl):'')+(j.fx.src==='bcp'?' · BCP':'')}
 if(any)document.getElementById('wfx').hidden=false}).catch(function(){});
try{if(!navigator.webdriver&&!<?= $rev ? 'true' : 'false' ?>){var u=(location.hostname.endsWith('guiadesantarita.com')?'https://araujotechsistemas.com':'')+'/sitio/guia_hit.php?t=p&id=hoy';if(navigator.sendBeacon)navigator.sendBeacon(u)}}catch(e){}
})();
</script>
<script>/* botão ES/PT (mesmo das outras páginas) */
(function(){var L;try{L=localStorage.getItem('at_lang')}catch(e){}if(L!=='es'&&L!=='pt')L=/^pt/i.test(navigator.language||'')?'pt':'es';
var d=document.createElement('div');d.className='lgfx';d.setAttribute('role','group');d.setAttribute('aria-label','Idioma');
d.innerHTML='<button type="button" data-l="es">ES</button><button type="button" data-l="pt">PT</button>';
var st=document.createElement('style');st.textContent='.lgfx{position:fixed;left:12px;bottom:calc(12px + env(safe-area-inset-bottom,0px));z-index:9998;display:inline-flex;border-radius:999px;overflow:hidden;background:#fff;box-shadow:0 6px 18px -6px rgba(34,7,63,.45);border:1px solid #E7DDF3}.lgfx button{font:700 13px/1 system-ui,sans-serif;border:0;background:none;color:#5F566B;padding:9px 12px;cursor:pointer}.lgfx button[aria-pressed=true]{background:#4A0A80;color:#fff}@media print{.lgfx{display:none}}';
document.head.appendChild(st);[].forEach.call(d.querySelectorAll('button'),function(b){b.setAttribute('aria-pressed',b.getAttribute('data-l')===L?'true':'false');b.addEventListener('click',function(){var l=b.getAttribute('data-l');if(l===L)return;try{localStorage.setItem('at_lang',l)}catch(e){}location.reload()})});
document.body.appendChild(d)})();</script>
</body></html>
