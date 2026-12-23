<?php
@ini_set('display_errors', '0'); error_reporting(0);
// 05/12 (Eventos, etapa 5): Agenda de Santa Rita — /conecta/agenda. Uma área do Conecta Santa Rita, dentro da Guía.
// Próximos eventos em ordem de data (Hoy, Este fin de semana, Esta semana e por mês), carrossel de cartazes e filtros
// (tipo, cuándo, barrio, solo gratuitos). Cada evento aparece uma vez só (repetidos: na próxima data). Montada no servidor.
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: public, max-age=300');
require __DIR__ . '/ev_lib.php';

$self = 'https://guiadesantarita.com/conecta/agenda';
$agU = $REV ? '/revision/agenda.php' : ($GH ? $host . '/conecta/agenda' : $host . '/agenda.php');
// grupos de tipo (os 14 tipos do evento cabem em 6 categorias da agenda, como na referência)
$GR = ['rel' => [$tx('Religiosos', 'Religiosos'), ['rel', 'cult', 'cong']], 'ben' => [$tx('Benéficos y solidarios', 'Beneficentes e solidários'), ['ben', 'camp', 'soc']], 'cul' => [$tx('Culturales', 'Culturais'), ['cul']], 'dep' => [$tx('Deportivos', 'Esportivos'), ['dep']],
  'com' => [$tx('Comunitarios e infantiles', 'Comunitários e infantis'), ['com', 'inf']], 'emp' => [$tx('Empresariales, ferias y cursos', 'Empresariais, feiras e cursos'), ['empr', 'neg', 'pal']]];
$fk = (string)($_GET['k'] ?? ''); if (!isset($GR[$fk])) $fk = '';
$fq = (string)($_GET['q'] ?? ''); if (!in_array($fq, ['hoy', 'finde', 'semana', 'mes'], true)) $fq = '';
$fz = trim(mb_substr((string)($_GET['z'] ?? ''), 0, 60));
$ff = !empty($_GET['g']);

$tz = new DateTimeZone('America/Asuncion'); $now = new DateTime('now', $tz); $dow = (int)$now->format('N'); // 1 = lunes
$sun = (clone $now)->modify('+' . ((7 - $dow) % 7) . ' days')->format('Y-m-d');
$fri = $dow >= 5 ? $day : (clone $now)->modify('+' . (5 - $dow) . ' days')->format('Y-m-d'); // fim de semana: sexta a domingo
$weekEnd = $sun; $monthEnd = $now->format('Y-m-t');

$up = array_values(array_filter($all, function ($x) use ($day) { return $x['nx'] >= $day; }));
$zs = []; foreach ($up as $x) if ($x['z'] !== '') $zs[mb_strtolower($x['z'])] = $x['z']; ksort($zs);
$list = array_values(array_filter($up, function ($x) use ($fk, $GR, $fq, $fz, $ff, $day, $fri, $weekEnd, $monthEnd) {
  if ($fk !== '' && !in_array($x['k'], $GR[$fk][1], true)) return false;
  if ($ff && $x['ef'] !== 'gra') return false;
  if ($fz !== '' && mb_strtolower($x['z']) !== mb_strtolower($fz)) return false;
  if ($fq === 'hoy' && $x['nx'] !== $day) return false;
  if ($fq === 'finde' && ($x['nx'] > $weekEnd || ($x['nx'] < $fri && !($x['df'] !== '' && $x['df'] >= $fri)))) return false;
  if ($fq === 'semana' && $x['nx'] > $weekEnd) return false;
  if ($fq === 'mes' && $x['nx'] > $monthEnd) return false;
  return true;
}));
// carrossel: eventos com cartaz, destacados primeiro, depois os mais próximos
$car = array_values(array_filter($list, function ($x) { return (bool)$x['ph']; }));
usort($car, function ($a, $b) { return [$b['top'] ? 1 : 0] <=> [$a['top'] ? 1 : 0] ?: strcmp($a['nx'] . $a['h'], $b['nx'] . $b['h']); });
$car = array_slice($car, 0, 12);
// grupos da lista
$MU = array_map(function ($m) { return mb_strtoupper(mb_substr($m, 0, 1)) . mb_substr($m, 1); }, $MN);
$groups = [];
foreach ($list as $x) {
  if ($x['nx'] === $day) $g = $tx('Hoy', 'Hoje');
  elseif ($x['nx'] >= $fri && $x['nx'] <= $sun) $g = $tx('Este fin de semana', 'Este fim de semana');
  elseif ($x['nx'] <= $weekEnd) $g = $tx('Esta semana', 'Esta semana');
  else { $t = new DateTime($x['nx'] . ' 12:00:00'); $g = $MU[(int)$t->format('n')] . ($t->format('Y') !== $now->format('Y') ? ' ' . $t->format('Y') : ''); }
  $groups[$g][] = $x;
}
$qs = function ($ch) use ($fk, $fq, $fz, $ff, $LG) { $p = array_filter(array_merge(['k' => $fk, 'q' => $fq, 'z' => $fz, 'g' => $ff ? '1' : '', 'l' => $LG === 'pt' ? 'pt' : ''], $ch), function ($v) { return $v !== '' && $v !== null; }); return $p ? '?' . http_build_query($p) : ''; };
$aU = function ($ch) use ($agU, $qs) { return $agU . $qs($ch); };
$filt = $fk !== '' || $fq !== '' || $fz !== '' || $ff;
$title = ($fk !== '' ? 'Eventos ' . mb_strtolower($GR[$fk][0]) . ' — ' : '') . 'Agenda de Santa Rita · Conecta Santa Rita';
$desc = $tx('Todo lo que pasa en Santa Rita: ' . count($up) . ' eventos próximos (religiosos, culturales, deportivos, solidarios y más). Publicar tu evento es gratis.', 'Tudo o que acontece em Santa Rita: ' . count($up) . ' próximos eventos (religiosos, culturais, esportivos, solidários e mais). Publicar seu evento é grátis.');
$card = function ($x) use ($e, $evU, $EK, $hrs, $MS, $DN, $tx) {
  $t = new DateTime($x['nx'] . ' 12:00:00'); $hh = $hrs($x);
  $wn = mb_strtoupper(mb_substr($DN[(int)$t->format('w')], 0, 3)); $mo = mb_strtoupper($MS[(int)$t->format('n')]);
  $sub = trim(($EK[$x['k']] ?? 'Evento') . ($x['local'] !== '' ? ' · ' . $x['local'] : '') . ($x['z'] !== '' ? ' · ' . $x['z'] : ''));
  $rep = preg_match('/^([wm]):/', $x['rec'], $r) ? ($r[1] === 'w' ? $tx('Cada semana', 'Toda semana') : $tx('Cada mes', 'Todo mês')) : ($x['df'] !== '' && $x['df'] > $x['d0'] ? $tx('Hasta el ', 'Até ') . (int)substr($x['df'], 8, 2) . ' ' . $MS[(int)substr($x['df'], 5, 2)] : '');
  return '<a class="ev" href="' . $e($evU($x['sl'])) . '"><span class="dt"><small>' . $e($wn) . '</small><b>' . (int)$t->format('j') . '</b><small>' . $e($mo) . '</small></span>'
    . ($x['ph'] ? '<img src="' . $e('https://araujotechsistemas.com' . $x['ph'][0]) . '" alt="" loading="lazy" width="72" height="72">' : '')
    . '<span class="eb"><b>' . $e($x['t']) . '</b><small>' . $e(trim($hh . ($hh !== '' && $rep !== '' ? ' · ' : '') . $rep)) . '</small><small>' . $e($sub) . '</small>'
    . '<span class="tg">' . ($x['ef'] === 'gra' ? '<i class="fr">' . $tx('Gratis', 'Grátis') . '</i>' : '') . ($x['top'] ? '<i class="tp">★ ' . $tx('Destacado', 'Destaque') . '</i>' : '') . '</span></span></a>';
};
$ld = json_encode(['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'Agenda de Santa Rita', 'itemListElement' => array_map(function ($x, $i) use ($evU) {
  return ['@type' => 'ListItem', 'position' => $i + 1, 'url' => 'https://guiadesantarita.com/conecta/eventos/' . $x['sl'], 'name' => $x['t']]; }, array_slice($up, 0, 30), array_keys(array_slice($up, 0, 30)))], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?><!doctype html>
<html lang="<?= $LG === 'pt' ? 'pt-BR' : 'es' ?>"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<?php if (!isset($_GET['l'])): ?><script>/* 23/12: sem idioma no endereço, abre no idioma escolhido ou no do celular */(function(){try{var v=localStorage.getItem('at_lang')}catch(e){}if(v!=='es'&&v!=='pt')v=/^pt/i.test(navigator.language||'')?'pt':'es';if(v==='pt')location.replace(location.pathname+location.search+(location.search?'&':'?')+'l=pt'+location.hash)})();</script><?php endif; ?>
<title><?= $e($title) ?></title>
<meta name="description" content="<?= $e($desc) ?>">
<?php if ($REV || $filt): ?><meta name="robots" content="<?= $REV ? 'noindex' : 'noindex,follow' ?>"><?php endif; ?><link rel="canonical" href="<?= $e($self) ?>">
<meta property="og:type" content="website"><meta property="og:site_name" content="Conecta Santa Rita"><meta property="og:locale" content="<?= $LG === 'pt' ? 'pt_BR' : 'es_PY' ?>">
<meta property="og:title" content="Agenda de Santa Rita — <?= $e($tx('todo lo que pasa en nuestra ciudad', 'tudo o que acontece na nossa cidade')) ?>"><meta property="og:description" content="<?= $e($desc) ?>">
<meta property="og:image" content="https://guiadesantarita.com/img/guia/conecta-og-guia.jpg"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630">
<meta property="og:url" content="<?= $e($self) ?>"><meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="/img/guia/favicon.png?v=4"><meta name="theme-color" content="#3B0A6B">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Red+Hat+Display:wght@700;900&family=Red+Hat+Text:wght@400;500;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<script type="application/ld+json"><?= $ld ?></script>
<style>
:root{--p:#6A11C9;--deep:#3B0A6B;--night:#22073F;--y:#FFC21A;--lilac:#F3ECFB;--ink:#1A1222;--muted:#5F566B;--line:#E7DDF3;--ok:#15803D;--display:"Red Hat Display",system-ui,sans-serif;--text:"Red Hat Text",system-ui,sans-serif}
*{box-sizing:border-box;margin:0}body{font-family:var(--text);color:var(--ink);background:#FBF8FE;line-height:1.5}
a{color:inherit}
.hdr{background:var(--night);color:#fff}.nav{max-width:960px;margin:0 auto;padding:0 16px;height:62px;display:flex;align-items:center;gap:12px}.nav .lgc{background:#fff;border-radius:12px;padding:4px 8px;display:flex;flex:none}.nav .lg{height:38px;width:auto;display:block}.nav .bk{white-space:nowrap;min-width:0}@media(max-width:420px){.nav{gap:8px}.nav .bk{font-size:13px;padding:7px 10px}.nav .lgc{padding:3px 6px}.nav .lg{height:32px}}.nav .sp{flex:1}
.bk{display:inline-flex;align-items:center;gap:6px;text-decoration:none;font-weight:700;font-size:14px;color:#fff;border:1px solid rgba(255,255,255,.25);border-radius:999px;padding:7px 12px}
main{max-width:960px;margin:0 auto;padding:18px 16px 40px}
.hero{background:#fff;border:1px solid var(--line);border-radius:26px;padding:22px 20px 18px;box-shadow:0 24px 50px -34px rgba(34,7,63,.5)}
.hero h1{font-family:var(--display);font-weight:900;color:var(--p);font-size:clamp(30px,7vw,52px);line-height:1;letter-spacing:-.5px}
.hero .s1{font-family:var(--display);font-weight:900;font-size:clamp(19px,4vw,26px);margin-top:8px}.hero .s2{color:var(--muted);font-size:16.5px;margin-top:2px}
.hrow{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-top:14px}
.free{display:inline-block;background:#E6F6EC;color:var(--ok);font-weight:700;border-radius:999px;padding:6px 14px;font-size:14.5px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;font:inherit;font-weight:700;font-size:15px;text-decoration:none;border-radius:14px;padding:11px 16px;border:1px solid var(--line);background:#fff;color:var(--deep);cursor:pointer}
.btn.pri{background:var(--p);border-color:var(--p);color:#fff}
.car{display:flex;gap:12px;overflow-x:auto;scroll-snap-type:x mandatory;padding:16px 2px 6px;margin:0 -2px;scrollbar-width:thin}
.car a{flex:0 0 auto;width:min(62vw,250px);scroll-snap-align:start;text-decoration:none;border-radius:20px;overflow:hidden;background:var(--lilac);position:relative;box-shadow:0 14px 30px -20px rgba(34,7,63,.6)}
.car img{display:block;width:100%;aspect-ratio:4/5;object-fit:cover}
.car span{position:absolute;left:0;right:0;bottom:0;padding:26px 12px 10px;background:linear-gradient(transparent,rgba(34,7,63,.92));color:#fff}.car small{display:block;font-size:12.5px;font-weight:700;color:var(--y)}.car b{display:block;font-size:15px;line-height:1.2;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
h2{font-family:var(--display);font-weight:900;font-size:21px;margin:26px 0 10px}
.cats{display:flex;gap:8px;overflow-x:auto;padding-bottom:4px}.cats a{flex:0 0 auto;text-decoration:none;font-weight:700;font-size:14.5px;border:1px solid var(--line);background:#fff;color:var(--deep);border-radius:999px;padding:8px 14px}.cats a[aria-current=true]{background:var(--p);border-color:var(--p);color:#fff}
.flt{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:10px}.flt a{text-decoration:none;font-weight:700;font-size:14px;border-radius:12px;padding:7px 12px;background:var(--lilac);color:var(--deep)}.flt a[aria-current=true]{background:var(--night);color:#fff}
.flt form{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.flt select{font:inherit;font-size:14px;border:1px solid var(--line);border-radius:12px;padding:7px 10px;background:#fff}.flt label{display:inline-flex;gap:6px;align-items:center;font-weight:700;font-size:14px}
.gh{font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:.6px;color:var(--p);margin:22px 0 8px}
.ls{display:grid;gap:10px;grid-template-columns:1fr}@media(min-width:720px){.ls{grid-template-columns:1fr 1fr}}
.ls>*{min-width:0}.ev{display:flex;gap:12px;align-items:center;text-decoration:none;background:#fff;border:1px solid var(--line);border-radius:18px;padding:10px}
.ev .dt{flex:none;width:58px;text-align:center;background:var(--y);color:var(--night);border-radius:14px;padding:6px 0;line-height:1.05}.ev .dt small{display:block;font-size:11.5px;font-weight:800}.ev .dt b{display:block;font-family:var(--display);font-size:24px;font-weight:900}
.ev img{flex:none;width:72px;height:72px;border-radius:12px;object-fit:cover;background:var(--lilac)}
.eb{min-width:0;flex:1}.eb b{display:block;font-size:16px;line-height:1.25}.eb small{display:block;font-size:13px;color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.tg{display:flex;gap:6px;margin-top:3px}.tg i{font-style:normal;font-size:12px;font-weight:800;border-radius:999px;padding:2px 9px}.tg .fr{background:#E6F6EC;color:var(--ok)}.tg .tp{background:#FFF4D1;color:#7A5200}
.empty{background:#fff;border:1px dashed var(--line);border-radius:18px;padding:24px;text-align:center;color:var(--muted)}
.ft{margin-top:30px;border-top:1px solid var(--line);padding-top:18px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;font-size:13.5px;color:var(--muted)}.ft img{height:40px;width:auto;vertical-align:middle;margin-right:6px}
a:focus-visible,select:focus-visible,input:focus-visible{outline:3px solid var(--y);outline-offset:2px}
.rev{position:fixed;left:50%;transform:translateX(-50%);bottom:18px;z-index:9;background:var(--y);color:var(--night);font:700 13px/1.2 system-ui,sans-serif;padding:7px 14px;border-radius:999px;pointer-events:none}
<?= $lgCss ?>
</style>
<?= $lgJs() ?>
</head>
<body>
<header class="hdr"><div class="nav"><a class="bk" href="<?= $e($REV ? '/revision/conecta/' : $host . '/conecta/') ?>">← Conecta Santa Rita</a><span class="sp"></span><?= $lgSw() ?><a href="<?= $e($REV ? '/revision/conecta/' : $host . '/conecta/') ?>" aria-label="Conecta Santa Rita" class="lgc"><img class="lg" src="/img/guia/conecta-marca.webp?v=2" alt="Conecta Santa Rita" width="480" height="309"></a></div></header>
<main>
<section class="hero">
<h1>AGENDA DE SANTA RITA</h1>
<p class="s1"><?= $e($tx('Todo lo que pasa en nuestra ciudad.', 'Tudo o que acontece na nossa cidade.')) ?></p>
<p class="s2"><?= $e($tx('Un área de Conecta Santa Rita.', 'Uma área do Conecta Santa Rita.')) ?></p>
<?php if ($car): ?><div class="car" aria-label="<?= $e($tx('Eventos con cartel', 'Eventos com cartaz')) ?>"><?php foreach ($car as $x): ?><a href="<?= $e($evU($x['sl'])) ?>"><img src="<?= $e('https://araujotechsistemas.com' . $x['ph'][0]) ?>" alt="<?= $e($tx('Cartel de ', 'Cartaz de ')) ?><?= $e($x['t']) ?>" loading="lazy"><span><small><?= $e($ds($x['nx']) . ($x['h'] !== '' ? ' · ' . $x['h'] : '')) ?></small><b><?= $e($x['t']) ?></b></span></a><?php endforeach; ?></div><?php endif; ?>
<div class="hrow"><span class="free"><?= $e($tx('Publicación gratuita', 'Publicação gratuita')) ?></span><a class="btn pri" href="<?= $e($pubU) ?>"><?= $e($tx('Publicá tu evento gratis', 'Publique seu evento grátis')) ?></a></div>
</section>

<h2 id="cat"><?= $e($tx('Categorías de la agenda', 'Categorias da agenda')) ?></h2>
<nav class="cats" aria-label="<?= $e($tx('Categorías', 'Categorias')) ?>"><a href="<?= $e($aU(['k' => ''])) ?>#cat" aria-current="<?= $fk === '' ? 'true' : 'false' ?>"><?= $e($tx('Todos', 'Todos')) ?></a><?php foreach ($GR as $k => $g): ?><a href="<?= $e($aU(['k' => $k])) ?>#cat" aria-current="<?= $fk === $k ? 'true' : 'false' ?>"><?= $e($g[0]) ?></a><?php endforeach; ?></nav>
<div class="flt">
<?php foreach (['' => $tx('Próximos', 'Próximos'), 'hoy' => $tx('Hoy', 'Hoje'), 'finde' => $tx('Este fin de semana', 'Este fim de semana'), 'semana' => 'Esta semana', 'mes' => $tx('Este mes', 'Este mês')] as $k => $l): ?><a href="<?= $e($aU(['q' => $k])) ?>#cat" aria-current="<?= $fq === $k ? 'true' : 'false' ?>"><?= $e($l) ?></a><?php endforeach; ?>
<form method="get" action="<?= $e($agU) ?>#cat"><?php if ($LG === 'pt'): ?><input type="hidden" name="l" value="pt"><?php endif; ?><?php if ($fk !== ''): ?><input type="hidden" name="k" value="<?= $e($fk) ?>"><?php endif; ?><?php if ($fq !== ''): ?><input type="hidden" name="q" value="<?= $e($fq) ?>"><?php endif; ?>
<?php if ($zs): ?><select name="z" aria-label="<?= $e($tx('Barrio', 'Bairro')) ?>" onchange="this.form.submit()"><option value=""><?= $e($tx('Todos los barrios', 'Todos os bairros')) ?></option><?php foreach ($zs as $z): ?><option<?= mb_strtolower($z) === mb_strtolower($fz) ? ' selected' : '' ?>><?= $e($z) ?></option><?php endforeach; ?></select><?php endif; ?>
<label><input type="checkbox" name="g" value="1"<?= $ff ? ' checked' : '' ?> onchange="this.form.submit()"> <?= $e($tx('Solo gratuitos', 'Só gratuitos')) ?></label><noscript><button class="btn" type="submit">Filtrar</button></noscript></form>
</div>

<?php if (!$list): ?>
<div class="empty" style="margin-top:18px"><p><?= $e($filt ? $tx('No hay eventos con estos filtros.', 'Não há eventos com esses filtros.') : $tx('Todavía no hay eventos próximos.', 'Ainda não há próximos eventos.')) ?></p><p style="margin-top:10px"><?php if ($filt): ?><a class="btn" href="<?= $e($aU(['k' => '', 'q' => '', 'z' => '', 'g' => ''])) ?>"><?= $e($tx('Ver todos los eventos', 'Ver todos os eventos')) ?></a> <?php endif; ?><a class="btn pri" href="<?= $e($pubU) ?>"><?= $e($tx('Publicá tu evento gratis', 'Publique seu evento grátis')) ?></a></p></div>
<?php else: foreach ($groups as $g => $xs): ?>
<h3 class="gh"><?= $e($g) ?></h3><div class="ls"><?php foreach ($xs as $x) echo $card($x); ?></div>
<?php endforeach; endif; ?>

<div class="ft"><span><img src="/img/guia/conecta-marca.webp?v=2" alt="" width="480" height="309"><?= $e($tx('Agenda de Conecta Santa Rita, parte de la', 'Agenda do Conecta Santa Rita, parte do')) ?> <a href="<?= $e($REV ? '/revision/' : 'https://guiadesantarita.com/') ?>"><?= $e($tx('Guía de Santa Rita', 'Guia de Santa Rita')) ?></a>.</span><a class="btn pri" href="<?= $e($pubU) ?>"><?= $e($tx('Publicá tu evento gratis', 'Publique seu evento grátis')) ?></a></div>
</main>
<?php if ($REV): ?><div class="rev">Versión de revisión · todavía no publicada</div><?php endif; ?>
</body></html>
