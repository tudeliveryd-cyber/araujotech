<?php
@ini_set('display_errors', '0'); error_reporting(0);
// 05/12 (Eventos, etapa 2): página de cada evento do Conecta Santa Rita — /conecta/eventos/<nome>-<código>.
// Junta os eventos do Conecta (cpub, categoria eve) e os da agenda antiga (gev e contas de instituição), sem duplicar.
// Montada no servidor para o WhatsApp e o Google lerem título, data, local e cartaz (Open Graph + Event).
// Na prévia (/revision/evento.php?id=...) os links ficam na prévia e a página não é indexada.
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: public, max-age=300');
require __DIR__ . '/ev_lib.php';
$rid = strtolower((string)($_GET['id'] ?? '')); $code = preg_match('/(?:^|-)(g?[a-f0-9]{8,10})$/', $rid, $m) ? $m[1] : '';
$ev = null; foreach ($all as $x) if ($code !== '' && $x['code'] === $code) { $ev = $x; break; }
if ($ev && $rid !== $ev['sl'] && !$REV) { header('Location: ' . $evU($ev['sl']), true, 301); exit; } // nome corrigido ou link curto: vai para o endereço certo

$up = array_values(array_filter($all, function ($x) use ($day, $ev) { return $x['nx'] >= $day && (!$ev || $x['code'] !== $ev['code']); }));
if ($ev) { usort($up, function ($a, $b) use ($ev) { return [($b['k'] === $ev['k']) ? 1 : 0, $b['top']] <=> [($a['k'] === $ev['k']) ? 1 : 0, $a['top']] ?: strcmp($a['nx'], $b['nx']); }); }
$more = array_slice($up, 0, $ev ? 4 : 6);

$img = 'https://guiadesantarita.com/img/guia/conecta-og-guia.jpg'; $iw = 1200; $ih = 630;
if ($ev) {
  [$w1, $w2] = $whenTxt($ev); $hh = $hrs($ev); $ent = $entTxt($ev);
  $title = $ev['t'] . ' · ' . $ds($ev['nx']) . ' — Conecta Santa Rita';
  $desc = mb_substr(trim($w1 . ($w2 !== '' ? ' (' . $w2 . ')' : '') . ($hh !== '' ? ' · ' . $hh : '') . ($ev['local'] !== '' ? ' · ' . $ev['local'] : '') . ($ent !== '' ? ' · ' . $ent : '') . '. ' . preg_replace('/\s+/u', ' ', $ev['desc'])), 0, 190);
  if ($ev['ph']) { $img = 'https://araujotechsistemas.com' . $ev['ph'][0];
    if (preg_match('/f=([A-Za-z0-9_]+)&k=(\d)&v=([a-f0-9]{10})/', $ev['ph'][0], $pm) && ($gs = @getimagesize(sys_get_temp_dir() . '/at_cxf_' . $pm[1] . '_' . $pm[2] . '_' . $pm[3] . '.jpg'))) { $iw = $gs[0]; $ih = $gs[1]; } else { $iw = 0; $ih = 0; } }
  $self = 'https://guiadesantarita.com/conecta/eventos/' . $ev['sl'];
  $mapQ = trim($ev['local'] . ($ev['end'] !== '' ? ', ' . $ev['end'] : '')); $mapU = $mapQ !== '' ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($mapQ . ', Santa Rita, Alto Paraná, Paraguay') : '';
  $gt = function ($d, $h, $add = 0) { $t = new DateTime($d . ' ' . ($h !== '' ? $h : '00:00') . ':00', new DateTimeZone('America/Asuncion')); if ($add) $t->modify('+' . $add . ' hours'); $t->setTimezone(new DateTimeZone('UTC')); return $t->format('Ymd\THis\Z'); };
  $endD = $ev['df'] !== '' ? $ev['df'] : $ev['nx'];
  $calU = 'https://calendar.google.com/calendar/render?action=TEMPLATE&text=' . rawurlencode($ev['t']) . '&dates=' . ($ev['h'] !== '' ? $gt($ev['nx'], $ev['h']) . '/' . ($ev['hf'] !== '' ? $gt($endD, $ev['hf']) : $gt($endD, $ev['h'], 2)) : str_replace('-', '', $ev['nx']) . '/' . (new DateTime($endD . ' +1 day'))->format('Ymd'))
    . '&location=' . rawurlencode($mapQ !== '' ? $mapQ . ', Santa Rita' : 'Santa Rita') . '&details=' . rawurlencode(mb_substr($ev['desc'], 0, 300) . "\n\n" . $self);
  $waU = $ev['wa'] !== '' ? 'https://wa.me/' . $wa($ev['wa']) . '?text=' . rawurlencode($tx('Hola, vi el evento "', 'Olá, vi o evento "') . $ev['t'] . $tx('" en Conecta Santa Rita y quiero más información.', '" no Conecta Santa Rita e quero mais informações.')) : '';
  // 05/12 (Eventos, etapa 3): "Difundí este evento". Na prévia o link compartilhado é o da prévia, para dar para testar.
  $shU = $REV ? 'https://guiadesantarita.com/revision/evento.php?id=' . rawurlencode($ev['sl']) : $self;
  $shareTxt = '📅 *' . $ev['t'] . "*\n🗓 " . $w1 . ($hh !== '' ? ' · ' . $hh : '') . ($w2 !== '' ? "\n🔁 " . $w2 : '') . ($ev['local'] !== '' || $ev['end'] !== '' ? "\n📍 " . trim($ev['local'] . ($ev['local'] !== '' && $ev['end'] !== '' ? ', ' : '') . $ev['end']) : '')
    . ($ent !== '' ? "\n🎟 " . ($ev['ef'] === 'gra' ? 'Entrada gratuita' : 'Entrada: ' . ($ev['val'] ?: 'paga')) : '') . ($ev['org'] !== '' ? "\n👥 " . $tx('Organiza', 'Organização') . ': ' . $ev['org'] : '') . "\n\n" . $tx('Más información', 'Mais informações') . ': ' . $shU;
  $fbU = 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode($shU);
  // 05/12 (Eventos, etapa 4): dados do gerador de cartaz (canvas no navegador, sem IA). As fotos vêm com &cv=1 para pedir a versão com CORS.
  $dd = new DateTime($ev['nx'] . ' 12:00:00');
  $cart = ['t' => $ev['t'], 'k' => $EK[$ev['k']] ?? 'Evento', 'w1' => $w1, 'w2' => $w2, 'hh' => $hh, 'lo' => trim($ev['local'] . ($ev['local'] !== '' && $ev['end'] !== '' ? ', ' : '') . $ev['end']), 'z' => $ev['z'],
    'en' => $ent, 'free' => $ev['ef'] === 'gra', 'org' => $ev['org'], 'ph' => $ev['ph'] ? 'https://araujotechsistemas.com' . $ev['ph'][0] . '&cv=1' : '', 'lg' => $ev['lg'] !== '' ? 'https://araujotechsistemas.com' . $ev['lg'] . '&cv=1' : '',
    'u' => preg_replace('#^https://#', '', $shU), 'dw' => mb_strtoupper(mb_substr($DN[(int)$dd->format('w')], 0, 3)), 'dn' => $dd->format('j'), 'dm' => mb_strtoupper($MS[(int)$dd->format('n')]), 'f' => cx_slug($ev['t'])];
  $tm = function ($h) { return preg_match('/^\d{2}:\d{2}$/', (string)$h) ? 'T' . $h . ':00-03:00' : ''; };
  $ld = json_encode(array_filter(['@context' => 'https://schema.org', '@type' => 'Event', 'name' => $ev['t'], 'description' => $ev['desc'] ?: null, 'url' => $self, 'startDate' => $ev['nx'] . $tm($ev['h']),
    'endDate' => $ev['df'] !== '' ? $ev['df'] . $tm($ev['hf']) : ($ev['hf'] !== '' ? $ev['nx'] . $tm($ev['hf']) : null), 'eventStatus' => 'https://schema.org/EventScheduled', 'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
    'image' => $ev['ph'] ? [$img] : null, 'isAccessibleForFree' => $ev['ef'] === 'gra' ? true : ($ev['ef'] === 'pag' ? false : null), 'organizer' => $ev['org'] !== '' ? ['@type' => 'Organization', 'name' => $ev['org']] : null,
    'location' => ['@type' => 'Place', 'name' => $ev['local'] ?: 'Santa Rita', 'address' => array_filter(['@type' => 'PostalAddress', 'streetAddress' => $ev['end'] ?: null, 'addressLocality' => 'Santa Rita', 'addressRegion' => 'Alto Paraná', 'addressCountry' => 'PY'])]], function ($v) { return $v !== null; }), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} else {
  http_response_code(410);
  $title = $tx('Este evento ya terminó', 'Este evento já terminou') . ' — Conecta Santa Rita'; $desc = $tx('Mirá los próximos eventos de Santa Rita en Conecta Santa Rita. Publicar un evento es gratis.', 'Veja os próximos eventos de Santa Rita no Conecta Santa Rita. Publicar um evento é grátis.'); $self = 'https://guiadesantarita.com/conecta/eventos'; $ld = '';
}
$card = function ($x) use ($e, $evU, $ds, $EK, $hrs) {
  return '<a class="mc" href="' . $e($evU($x['sl'])) . '">' . ($x['ph'] ? '<img src="' . $e('https://araujotechsistemas.com' . $x['ph'][0]) . '" alt="" loading="lazy">' : '<span class="mi">' . $e(mb_strtoupper(mb_substr($ds($x['nx']), 4))) . '</span>')
    . '<span class="mb"><small>' . $e($ds($x['nx']) . ($x['h'] !== '' ? ' · ' . $x['h'] : '')) . '</small><b>' . $e($x['t']) . '</b><small>' . $e(trim(($EK[$x['k']] ?? 'Evento') . ($x['local'] !== '' ? ' · ' . $x['local'] : ''))) . '</small></span></a>';
};
?><!doctype html>
<html lang="<?= $LG === 'pt' ? 'pt-BR' : 'es' ?>"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<?php if (!isset($_GET['l'])): ?><script>/* 23/12: sem idioma no endereço, abre no idioma escolhido ou no do celular */(function(){try{var v=localStorage.getItem('at_lang')}catch(e){}if(v!=='es'&&v!=='pt')v=/^pt/i.test(navigator.language||'')?'pt':'es';if(v==='pt')location.replace(location.pathname+location.search+(location.search?'&':'?')+'l=pt'+location.hash)})();</script><?php endif; ?>
<title><?= $e($title) ?></title>
<meta name="description" content="<?= $e($desc) ?>">
<?php if ($REV || !$ev): ?><meta name="robots" content="noindex"><?php else: ?><link rel="canonical" href="<?= $e($self) ?>"><?php endif; ?>
<meta property="og:type" content="website"><meta property="og:site_name" content="Conecta Santa Rita"><meta property="og:locale" content="<?= $LG === 'pt' ? 'pt_BR' : 'es_PY' ?>">
<meta property="og:title" content="<?= $e($ev ? $ev['t'] . ' · ' . $ds($ev['nx']) : $tx('Eventos en Santa Rita', 'Eventos em Santa Rita')) ?>"><meta property="og:description" content="<?= $e($desc) ?>">
<meta property="og:image" content="<?= $e($img) ?>"><?php if ($iw): ?><meta property="og:image:width" content="<?= (int)$iw ?>"><meta property="og:image:height" content="<?= (int)$ih ?>"><?php endif; ?><meta property="og:image:alt" content="<?= $e($ev ? $tx('Cartel de ', 'Cartaz de ') . $ev['t'] : 'Conecta Santa Rita') ?>">
<meta property="og:url" content="<?= $e($self) ?>"><meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="/img/guia/favicon.png?v=4"><meta name="theme-color" content="#3B0A6B">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Red+Hat+Display:wght@700;900&family=Red+Hat+Text:wght@400;500;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
<?php if ($ld): ?><script type="application/ld+json"><?= $ld ?></script><?php endif; ?>
<style>
:root{--p:#6A11C9;--deep:#3B0A6B;--night:#22073F;--y:#FFC21A;--lilac:#F3ECFB;--ink:#1A1222;--muted:#5F566B;--line:#E7DDF3;--ok:#15803D;--display:"Red Hat Display",system-ui,sans-serif;--text:"Red Hat Text",system-ui,sans-serif}
*{box-sizing:border-box;margin:0}body{font-family:var(--text);color:var(--ink);background:#FBF8FE;line-height:1.55}
a{color:inherit}
.hdr{background:var(--night);color:#fff}.nav{max-width:820px;margin:0 auto;padding:0 16px;height:62px;display:flex;align-items:center;gap:12px}.nav .lgc{background:#fff;border-radius:12px;padding:4px 8px;display:flex;flex:none}.nav .lg{height:38px;width:auto;display:block}.nav .bk{white-space:nowrap;min-width:0}@media(max-width:420px){.nav{gap:8px}.nav .bk{font-size:13px;padding:7px 10px}.nav .lgc{padding:3px 6px}.nav .lg{height:32px}}.nav .sp{flex:1}
.bk{display:inline-flex;align-items:center;gap:6px;text-decoration:none;font-weight:700;font-size:14px;color:#fff;border:1px solid rgba(255,255,255,.25);border-radius:999px;padding:7px 12px}
main{max-width:820px;margin:0 auto;padding:18px 16px 40px}
.box{background:#fff;border:1px solid var(--line);border-radius:24px;overflow:hidden;box-shadow:0 24px 50px -34px rgba(34,7,63,.5)}
.cv{background:var(--lilac);display:flex;justify-content:center}.cv img{display:block;max-width:100%;max-height:620px;width:auto;height:auto}
.in{padding:20px}
.chips{display:flex;flex-wrap:wrap;gap:6px}.chip{font-size:13px;font-weight:700;border-radius:999px;padding:4px 11px;background:var(--lilac);color:var(--deep)}.chip.free{background:#E6F6EC;color:var(--ok)}.chip.top{background:#FFF4D1;color:#7A5200}
h1{font-family:var(--display);font-weight:900;font-size:clamp(26px,5.4vw,38px);line-height:1.08;letter-spacing:-.4px;margin-top:10px}
.org{display:flex;align-items:center;gap:10px;margin-top:12px}.org img{width:46px;height:46px;object-fit:contain;background:#fff;border:1px solid var(--line);border-radius:12px}.org small{display:block;font-size:12px;color:var(--muted)}.org b{font-size:16px}
.when{margin-top:16px;display:grid;gap:10px;grid-template-columns:1fr}@media(min-width:640px){.when{grid-template-columns:1fr 1fr}}
.wb{border:1px solid var(--line);border-radius:18px;padding:14px 16px;background:#FDFBFF}.wb small{display:block;font-size:12.5px;font-weight:700;color:var(--p);text-transform:uppercase;letter-spacing:.4px}.wb b{display:block;font-family:var(--display);font-size:20px;line-height:1.2;margin-top:2px}.wb p{font-size:14.5px;color:var(--muted);margin-top:2px}
.wb a{display:inline-block;margin-top:8px;font-weight:700;font-size:14px;color:var(--p)}
.ds{margin-top:18px;font-size:16.5px;white-space:pre-line}
.act{display:flex;flex-wrap:wrap;gap:10px;margin-top:20px}
.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;font:inherit;font-weight:700;font-size:15px;text-decoration:none;border-radius:14px;padding:12px 16px;border:1px solid var(--line);background:#fff;color:var(--deep);cursor:pointer}
.btn.wa{background:var(--ok);border-color:var(--ok);color:#fff}.btn.pri{background:var(--p);border-color:var(--p);color:#fff}
.btn:focus-visible,.bk:focus-visible,.mc:focus-visible{outline:3px solid var(--y);outline-offset:2px}
h2{font-family:var(--display);font-weight:900;font-size:21px;margin:28px 0 10px}
.ml{display:grid;gap:10px;grid-template-columns:1fr}@media(min-width:620px){.ml{grid-template-columns:1fr 1fr}}
.mc{display:flex;gap:12px;align-items:center;text-decoration:none;background:#fff;border:1px solid var(--line);border-radius:16px;padding:10px}.mc img,.mc .mi{width:64px;height:64px;border-radius:12px;object-fit:cover;flex:none;background:var(--lilac)}.mc .mi{display:flex;align-items:center;justify-content:center;font-family:var(--display);font-weight:900;color:var(--p);font-size:14px}
.mb{min-width:0}.mb b{display:block;font-size:15.5px;line-height:1.25;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.mb small{display:block;font-size:12.5px;color:var(--muted)}
.end{text-align:center;padding:32px 20px}.end h1{font-size:28px}.end p{margin-top:8px;color:var(--muted)}
.ft{margin-top:30px;border-top:1px solid var(--line);padding-top:18px;display:flex;flex-wrap:wrap;gap:12px;align-items:center;justify-content:space-between;font-size:13.5px;color:var(--muted)}.ft img{height:40px;width:auto;vertical-align:middle;margin-right:6px}
.free{color:var(--ok);font-weight:700}
.dif{margin-top:16px;background:linear-gradient(135deg,var(--deep),var(--p));color:#fff;border-radius:24px;padding:20px}.dif h2{margin:0;color:#fff}.dif p{margin-top:4px;font-size:15px;opacity:.92}
.dg{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:14px}@media(min-width:620px){.dg{grid-template-columns:repeat(4,1fr)}}.dg .btn{width:100%}.dif .btn.pri{background:var(--y);border-color:var(--y);color:var(--night)}.btn.fb{background:#1877F2;border-color:#1877F2;color:#fff}
.dif .tip{font-size:13.5px;margin-top:12px}
.btn.gc2{width:100%;margin-top:10px;background:transparent;border-color:rgba(255,255,255,.5);color:#fff}.btn.gc{width:100%;margin-top:12px;background:var(--y);border-color:var(--y);color:var(--night);font-size:16px}
.cdlg{border:0;border-radius:24px;padding:16px;width:min(560px,96vw);max-height:96vh;color:var(--ink)}.cdlg::backdrop{background:rgba(34,7,63,.7)}.csv{position:absolute;inset:0;background:#fff;border-radius:24px;padding:16px;display:flex;flex-direction:column;gap:10px;align-items:center;overflow:auto;z-index:5}.csv[hidden]{display:none}.csv p{margin:0;text-align:center;font-size:15px;line-height:1.4}.csv img{max-width:100%;max-height:70vh;border-radius:12px;box-shadow:0 4px 18px rgba(0,0,0,.2);-webkit-touch-callout:default}.cdlg{position:relative}
.ch{display:flex;align-items:center;justify-content:space-between;gap:10px}.ch h2{margin:0;font-size:20px}.ch .btn{padding:8px 12px}
.cf{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin-top:12px}.cf button{font:inherit;font-weight:700;font-size:14px;border:1px solid var(--line);background:#fff;border-radius:12px;padding:8px;cursor:pointer;color:var(--deep)}.cf button small{display:block;font-weight:500;font-size:11.5px;color:var(--muted)}.cf button[aria-selected=true]{background:var(--p);border-color:var(--p);color:#fff}.cf button[aria-selected=true] small{color:#fff}
.cp{margin-top:12px;background:var(--lilac);border-radius:16px;padding:10px;display:flex;justify-content:center}.cp canvas{display:block;max-width:100%;max-height:56vh;width:auto;height:auto;border-radius:10px;box-shadow:0 10px 30px -12px rgba(34,7,63,.5)}
.cb{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:12px}.cb .btn{width:100%}.cb .btn[hidden]{display:none}
.tip2{font-size:13px;color:var(--muted);margin-top:10px;word-break:break-word}
.rev{position:fixed;left:50%;transform:translateX(-50%);bottom:18px;z-index:9;background:var(--y);color:var(--night);font:700 13px/1.2 system-ui,sans-serif;padding:7px 14px;border-radius:999px;pointer-events:none}
<?= $lgCss ?>
</style>
<?= $lgJs() ?>
</head>
<body>
<header class="hdr"><div class="nav"><a class="bk" href="<?= $e($cxHome) ?>">← <?= $e($tx('Ver todos los eventos', 'Ver todos os eventos')) ?></a><span class="sp"></span><?= $lgSw() ?><a href="<?= $e($REV ? '/revision/conecta/' : ($GH ? $host . '/conecta/' : $host . '/conecta/')) ?>" aria-label="Conecta Santa Rita" class="lgc"><img class="lg" src="/img/guia/conecta-marca.webp?v=2" alt="Conecta Santa Rita" width="480" height="309"></a></div></header>
<main>
<?php if (!$ev): ?>
<div class="box end"><h1><?= $e($tx('Este evento ya terminó', 'Este evento já terminou')) ?></h1><p><?= $e($tx('Pasó la fecha o quien lo publicó lo retiró. Mirá lo que viene en Santa Rita.', 'A data passou ou quem publicou retirou. Veja o que vem por aí em Santa Rita.')) ?></p><div class="act" style="justify-content:center"><a class="btn pri" href="<?= $e($cxHome) ?>"><?= $e($tx('Ver la agenda de eventos', 'Ver a agenda de eventos')) ?></a><a class="btn" href="<?= $e($pubU) ?>"><?= $e($tx('Publicá tu evento gratis', 'Publique seu evento grátis')) ?></a></div></div>
<?php if ($more): ?><h2><?= $e($tx('Próximos eventos', 'Próximos eventos')) ?></h2><div class="ml"><?php foreach ($more as $x) echo $card($x); ?></div><?php endif; ?>
<?php else: ?>
<article class="box">
<?php if ($ev['ph']): ?><div class="cv"><img src="<?= $e('https://araujotechsistemas.com' . $ev['ph'][0]) ?>" alt="<?= $e($tx('Cartel de ', 'Cartaz de ')) ?><?= $e($ev['t']) ?>"></div><?php endif; ?>
<div class="in">
<div class="chips"><span class="chip"><?= $e($EK[$ev['k']] ?? 'Evento') ?></span><?php if ($ev['ef'] === 'gra'): ?><span class="chip free">Entrada gratuita</span><?php endif; ?><?php if ($ev['top']): ?><span class="chip top">★ <?= $e($tx('Destacado', 'Destaque')) ?></span><?php endif; ?></div>
<h1><?= $e($ev['t']) ?></h1>
<?php if ($ev['org'] !== ''): ?><div class="org"><?php if ($ev['lg'] !== ''): ?><img src="<?= $e('https://araujotechsistemas.com' . $ev['lg']) ?>" alt="Logo de <?= $e($ev['org']) ?>" width="46" height="46"><?php endif; ?><span><small><?= $e($tx('Organiza', 'Organização')) ?></small><b><?= $e($ev['org']) ?></b></span></div><?php endif; ?>
<div class="when">
<div class="wb"><small><?= $e($tx('Cuándo', 'Quando')) ?></small><b><?= $e($w1) ?></b><?php if ($hh !== ''): ?><p><?= $e($hh) ?></p><?php endif; ?><?php if ($w2 !== ''): ?><p><?= $e($w2) ?></p><?php endif; ?><a href="<?= $e($calU) ?>" target="_blank" rel="noopener"><?= $e($tx('Agregar a mi calendario', 'Adicionar ao meu calendário')) ?></a></div>
<?php if ($ev['local'] !== '' || $ev['end'] !== ''): ?><div class="wb"><small><?= $e($tx('Dónde', 'Onde')) ?></small><b><?= $e($ev['local'] ?: $ev['end']) ?></b><?php if ($ev['end'] !== '' && $ev['local'] !== ''): ?><p><?= $e($ev['end']) ?></p><?php endif; ?><?php if ($ev['z'] !== ''): ?><p><?= preg_match('/^(barrio|bairro)\b/iu', $ev['z']) ? '' : $e($tx('Barrio', 'Bairro')) . ' ' ?><?= $e($ev['z']) ?></p><?php endif; ?><?php if ($mapU): ?><a href="<?= $e($mapU) ?>" target="_blank" rel="noopener"><?= $e($tx('Cómo llegar', 'Como chegar')) ?></a><?php endif; ?></div><?php endif; ?>
<?php if ($ent !== ''): ?><div class="wb"><small>Entrada</small><b<?= $ev['ef'] === 'gra' ? ' class="free"' : '' ?>><?= $e($ev['ef'] === 'gra' ? 'Gratuita' : ($ev['val'] ?: 'Paga')) ?></b></div><?php endif; ?>
</div>
<?php if ($ev['desc'] !== ''): ?><p class="ds"><?= $e($ev['desc']) ?></p><?php endif; ?>
<div class="act">
<?php if ($waU): ?><a class="btn wa" href="<?= $e($waU) ?>" target="_blank" rel="noopener"><?= $e($tx('Más información por WhatsApp', 'Mais informações pelo WhatsApp')) ?></a><?php endif; ?>
<?php if ($ev['url'] !== ''): ?><a class="btn" href="<?= $e($ev['url']) ?>" target="_blank" rel="noopener nofollow"><?= $e($tx('Inscripción / más información', 'Inscrição / mais informações')) ?></a><?php endif; ?>
</div>
</div></article>
<section class="dif" id="dif" aria-labelledby="difh" data-id="<?= $e($ev['src'] === 'c' ? strtolower($ev['id']) : '') ?>">
<h2 id="difh"><?= $e($tx('Difundí este evento', 'Divulgue este evento')) ?></h2>
<p><?= $e($tx('Compartilo con tus contactos y grupos. El enlace muestra el cartel, la fecha y el lugar.', 'Compartilhe com seus contatos e grupos. O link mostra o cartaz, a data e o local.')) ?></p>
<div class="dg">
<button class="btn pri" type="button" id="shb" data-t="<?= $e($ev['t']) ?>" data-x="<?= $e($shareTxt) ?>" data-u="<?= $e($shU) ?>" hidden><?= $e($tx('Compartir', 'Compartilhar')) ?></button>
<a class="btn wa" id="shw" href="<?= $e('https://wa.me/?text=' . rawurlencode($shareTxt)) ?>" target="_blank" rel="noopener">WhatsApp</a>
<a class="btn fb" id="shf" href="<?= $e($fbU) ?>" target="_blank" rel="noopener">Facebook</a>
<button class="btn" type="button" id="shc" data-u="<?= $e($shU) ?>"><?= $e($tx('Copiar enlace', 'Copiar link')) ?></button>
</div>
<p class="tip" id="shm" role="status" aria-live="polite"><?= $e($tx('Para Instagram: copiá el enlace y pegalo con el sticker de enlace en tus historias.', 'Para o Instagram: copie o link e cole com o adesivo de link nos seus stories.')) ?></p>
<button class="btn gc" type="button" id="gcb">🎨 <?= $e($tx('Generar cartel para divulgar', 'Gerar cartaz para divulgar')) ?></button>
<?php if ($ev['ph']): ?><a class="btn gc2" id="gco" href="<?= $e('https://araujotechsistemas.com' . $ev['ph'][0]) ?>" target="_blank" rel="noopener" download="cartel-<?= $e(cx_slug($ev['t'])) ?>.jpg">⬇ <?= $e($tx('Descargar el cartel original', 'Baixar o cartaz original')) ?></a><?php endif; ?>
</section>
<dialog class="cdlg" id="cdlg" aria-labelledby="cdh">
<div class="ch"><h2 id="cdh"><?= $e($tx('Cartel para divulgar', 'Cartaz para divulgar')) ?></h2><button class="btn" type="button" id="cdx" aria-label="<?= $e($tx('Cerrar', 'Fechar')) ?>">✕</button></div>
<div class="cf" role="tablist" aria-label="Formato"><button type="button" role="tab" data-f="s" aria-selected="true"><?= $e($tx('Historias', 'Stories')) ?><small>1080 × 1920</small></button><button type="button" role="tab" data-f="p" aria-selected="false">Feed<small>1080 × 1350</small></button><button type="button" role="tab" data-f="q" aria-selected="false">WhatsApp<small>1080 × 1080</small></button></div>
<div class="cp"><canvas id="cvs" width="1080" height="1920" aria-label="<?= $e($tx('Vista previa del cartel', 'Prévia do cartaz')) ?>"></canvas></div>
<div class="cb"><a class="btn pri" id="cdl" href="#" download><?= $e($tx('Descargar', 'Baixar')) ?></a><button class="btn wa" type="button" id="csh" hidden><?= $e($tx('Compartir imagen', 'Compartilhar imagem')) ?></button></div>
<div class="csv" id="csv" hidden><p><?= $tx('<b>Mantené el dedo sobre la imagen</b> y tocá «Guardar en Fotos».', '<b>Segure o dedo na imagem</b> e toque em «Salvar imagem».') ?></p><img id="csi" alt="<?= $e($tx('Cartel para guardar', 'Cartaz para salvar')) ?>"><button class="btn pri" type="button" id="csx"><?= $e($tx('Listo', 'Pronto')) ?></button></div>
<p class="tip2" id="cmsg" role="status" aria-live="polite"><?= $e($tx('Hecho con los datos del evento. En Instagram, agregá el sticker de enlace con:', 'Feito com os dados do evento. No Instagram, adicione o adesivo de link com:')) ?> <b><?= $e(preg_replace('#^https://#', '', $shU)) ?></b></p>
</dialog>
<script type="application/json" id="cdat"><?= json_encode($cart, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php if ($more): ?><h2><?= $e($tx('Otros eventos en Santa Rita', 'Outros eventos em Santa Rita')) ?></h2><div class="ml"><?php foreach ($more as $x) echo $card($x); ?></div><?php endif; ?>
<?php endif; ?>
<div class="ft"><span><img src="/img/guia/conecta-marca.webp?v=2" alt="" width="480" height="309"><?= $e($tx('Publicado en Conecta Santa Rita, parte de la', 'Publicado no Conecta Santa Rita, parte do')) ?> <a href="<?= $e($REV ? '/revision/' : 'https://guiadesantarita.com/') ?>"><?= $e($tx('Guía de Santa Rita', 'Guia de Santa Rita')) ?></a>.</span><a class="btn pri" href="<?= $e($pubU) ?>"><?= $e($tx('Publicá tu evento gratis', 'Publique seu evento grátis')) ?></a></div>
</main>
<?php if ($REV): ?><div class="rev">Versión de revisión · todavía no publicada</div><?php endif; ?>
<script>
(function(){var d=document.getElementById('dif');if(!d)return;var id=d.dataset.id,m=document.getElementById('shm'),b=document.getElementById('shb'),c=document.getElementById('shc');
var hit=function(){try{if(!id||navigator.webdriver||<?= $REV ? 'true' : 'false' ?>)return;var u='https://araujotechsistemas.com/sitio/guia_hit.php?t=x&id='+encodeURIComponent('s-'+id);if(navigator.sendBeacon)navigator.sendBeacon(u);else fetch(u,{method:'POST',keepalive:true,mode:'no-cors'})}catch(e){}};
['shw','shf'].forEach(function(k){document.getElementById(k).addEventListener('click',hit)});
if(navigator.share){b.hidden=false;b.addEventListener('click',function(){hit();navigator.share({title:b.dataset.t,text:b.dataset.x.replace(/\n\n(Más información|Mais informações): \S+$/,''),url:b.dataset.u}).catch(function(){})})}
c.addEventListener('click',function(){var u=c.dataset.u,ok=function(){c.textContent='<?= $tx('¡Enlace copiado!', 'Link copiado!') ?>';m.textContent='<?= $tx('Listo: pegalo donde quieras (WhatsApp, Instagram, Facebook).', 'Pronto: cole onde quiser (WhatsApp, Instagram, Facebook).') ?>';hit();setTimeout(function(){c.textContent='<?= $tx('Copiar enlace', 'Copiar link') ?>'},2500)};
 var fb=function(){var t=document.createElement('textarea');t.value=u;t.setAttribute('readonly','');t.style.position='fixed';t.style.opacity='0';document.body.appendChild(t);t.select();var r=false;try{r=document.execCommand('copy')}catch(e){}t.remove();if(r)ok();else m.textContent=u};
 if(navigator.clipboard&&window.isSecureContext)navigator.clipboard.writeText(u).then(ok,fb);else fb()})})();
(function(){var D=document.getElementById('cdat'),g=document.getElementById('gcb'),dl=document.getElementById('cdlg');if(!D||!g||!dl)return;var d=JSON.parse(D.textContent),cv=document.getElementById('cvs'),c=cv.getContext('2d'),F='s',I={},busy=0;
var SZ={s:[1080,1920],p:[1080,1350],q:[1080,1080]},P='#6A11C9',DP='#3B0A6B',NI='#22073F',Y='#FFC21A',HD='"Red Hat Display",system-ui,sans-serif',TX='"Red Hat Text",system-ui,sans-serif';
var ld=function(u){return new Promise(function(ok){if(!u)return ok(null);var im=new Image();im.crossOrigin='anonymous';im.onload=function(){ok(im)};im.onerror=function(){ok(null)};im.src=u})};
var rr=function(x,y,w,h,r){c.beginPath();c.moveTo(x+r,y);c.arcTo(x+w,y,x+w,y+h,r);c.arcTo(x+w,y+h,x,y+h,r);c.arcTo(x,y+h,x,y,r);c.arcTo(x,y,x+w,y,r);c.closePath()};
var wrap=function(t,font,mw,ml){c.font=font;var ws=String(t).split(/[ \t\n]+/),L=[],cur='';ws.forEach(function(w){var tr=cur?cur+' '+w:w;if(c.measureText(tr).width<=mw||!cur)cur=tr;else{L.push(cur);cur=w}});if(cur)L.push(cur);
 L=L.map(function(l){while(c.measureText(l).width>mw&&l.length>1)l=l.slice(0,-1);return l});if(L.length>ml){L=L.slice(0,ml);var l=L[ml-1];while(c.measureText(l+'…').width>mw&&l.length>1)l=l.slice(0,-1);L[ml-1]=l.replace(/\s+$/,'')+'…'}return L};
var contain=function(im,x,y,w,h){var k=Math.min(w/im.naturalWidth,h/im.naturalHeight),iw=im.naturalWidth*k,ih=im.naturalHeight*k;c.drawImage(im,x+(w-iw)/2,y+(h-ih)/2,iw,ih)};
var cover=function(im,x,y,w,h){var k=Math.max(w/im.naturalWidth,h/im.naturalHeight),iw=im.naturalWidth*k,ih=im.naturalHeight*k;c.drawImage(im,x+(w-iw)/2,y+(h-ih)/2,iw,ih)};
function info(){var nb=function(v){return String(v).replace(/ /g,'\u00a0')};var a=[['🗓',d.w1+(d.hh?' · '+nb(d.hh):'')]];if(d.w2)a.push(['🔁',d.w2]);if(d.lo)a.push(['📍',d.lo+(d.z?' · '+d.z:'')]);if(d.en)a.push(['🎟',d.en]);return a}
function plan(W,H,ratio,ts,is,side){var pad=72,bandH=F==='q'?156:Math.round(H*0.085)+40,top=190,mw=W-pad*2,h=0,imgW=side?Math.round(mw*.42):0;if(side)mw-=imgW+36;var ph=I.ph&&ratio>0&&!side?Math.round((H-top-bandH)*ratio):0,tile=I.ph?0:(F==='q'?200:260);
 var tl=wrap(d.t,'900 '+ts+'px '+HD,mw,3),it=info().map(function(x){return [x[0],wrap(x[1],'700 '+is+'px '+TX,mw-is*1.6,side?3:2)]});
 h+=(ph?ph+44:0)+(tile?tile+36:0)+60+24+tl.length*ts*1.06+24;it.forEach(function(x){h+=x[1].length*is*1.25+is*0.45});if(d.org)h+=Math.max(96,is*2.3)+10;
 return {pad:pad,top:top,bandH:bandH,mw:mw,ph:ph,tile:tile,tl:tl,it:it,ts:ts,is:is,h:h,avail:H-top-bandH-40,side:side,imgW:imgW}}
function draw(){var W=SZ[F][0],H=SZ[F][1];cv.width=W;cv.height=H;var gr=c.createLinearGradient(0,0,W,H);gr.addColorStop(0,NI);gr.addColorStop(.55,DP);gr.addColorStop(1,P);c.fillStyle=gr;c.fillRect(0,0,W,H);
 c.globalAlpha=.08;c.fillStyle='#fff';c.beginPath();c.arc(W*.92,H*.06,W*.32,0,7);c.fill();c.beginPath();c.arc(W*.04,H*.6,W*.22,0,7);c.fill();c.globalAlpha=1;
 var R={s:.5,p:.44,q:.38}[F],L=null,T0=F==='q'?72:88,fit=function(tmin,rmin){for(var ts=T0;ts>=tmin&&!L;ts-=4){for(var r=R;r>=rmin-1e-9&&!L;r-=.04){var t=plan(W,H,r,ts,Math.max(28,Math.round(ts*.48)));if(t.h<=t.avail)L=t}}};if(F==='q'&&I.ph){for(var ts2=64;ts2>=36&&!L;ts2-=4){var t2=plan(W,H,0,ts2,Math.max(26,Math.round(ts2*.5)),true);if(t2.h<=t2.avail)L=t2}if(!L)L=plan(W,H,0,36,26,true)}else{fit(F==='q'?60:68,F==='q'?.3:.34);if(!L)fit(44,.2)}if(!L)L=plan(W,H,.2,44,28);
 var x=L.pad,y=64;c.textBaseline='alphabetic';c.fillStyle=Y;c.font='900 40px '+HD;c.fillText('AGENDA DE SANTA RITA',x,y+38);c.fillStyle='rgba(255,255,255,.85)';c.font='500 28px '+TX;c.fillText('<?= $tx('Una área de Conecta Santa Rita', 'Uma área do Conecta Santa Rita') ?>',x,y+76);
 y=L.top+(L.ph?0:Math.max(0,Math.round((L.avail-L.h)/2)));if(L.side){var sh2=L.avail+20;rr(x,L.top,L.imgW,sh2,30);c.save();c.clip();c.fillStyle='#F3ECFB';c.fillRect(x,L.top,L.imgW,sh2);if('filter' in c){c.filter='blur(24px) brightness(.75)';cover(I.ph,x-40,L.top-40,L.imgW+80,sh2+80);c.filter='none'}else{cover(I.ph,x,L.top,L.imgW,sh2);c.fillStyle='rgba(34,7,63,.55)';c.fillRect(x,L.top,L.imgW,sh2)}contain(I.ph,x,L.top,L.imgW,sh2);c.restore();x+=L.imgW+36}if(L.ph){rr(x,y,L.mw,L.ph,36);c.save();c.clip();c.fillStyle='#F3ECFB';c.fillRect(x,y,L.mw,L.ph);if('filter' in c){c.filter='blur(28px) brightness(.75)';cover(I.ph,x-40,y-40,L.mw+80,L.ph+80);c.filter='none'}else{cover(I.ph,x,y,L.mw,L.ph);c.fillStyle='rgba(34,7,63,.55)';c.fillRect(x,y,L.mw,L.ph)}contain(I.ph,x,y,L.mw,L.ph);c.restore();y+=L.ph+44}
 if(L.tile){var tw=L.tile,k=tw/200;rr(x,y,tw,tw,28*k);c.fillStyle=Y;c.fill();c.fillStyle=NI;c.textAlign='center';c.font='900 '+Math.round(40*k)+'px '+HD;c.fillText(d.dw,x+tw/2,y+58*k);c.font='900 '+Math.round(92*k)+'px '+HD;c.fillText(d.dn,x+tw/2,y+150*k);c.font='900 '+Math.round(36*k)+'px '+HD;c.fillText(d.dm,x+tw/2,y+188*k);c.textAlign='left';y+=L.tile+36}
 c.font='800 30px '+TX;var kw=c.measureText(d.k.toUpperCase()).width+44;rr(x,y,kw,60,30);c.fillStyle=Y;c.fill();c.fillStyle=NI;c.fillText(d.k.toUpperCase(),x+22,y+41);
 if(d.free){var fx=x+kw+12;c.font='800 30px '+TX;var fw=c.measureText('ENTRADA GRATUITA').width+44;if(fx+fw<=x+L.mw){rr(fx,y,fw,60,30);c.fillStyle='#16A34A';c.fill();c.fillStyle='#fff';c.fillText('ENTRADA GRATUITA',fx+22,y+41)}}
 y+=60+24;c.fillStyle='#fff';c.font='900 '+L.ts+'px '+HD;L.tl.forEach(function(l){y+=L.ts;c.fillText(l,x,y);y+=L.ts*.06});y+=24;
 L.it.forEach(function(it){c.font=L.is+'px system-ui,"Apple Color Emoji","Segoe UI Emoji","Noto Color Emoji",sans-serif';c.fillText(it[0],x,y+L.is);c.font='700 '+L.is+'px '+TX;it[1].forEach(function(l){y+=L.is*1.25;c.fillText(l,x+L.is*1.6,y-L.is*.25+L.is*.0)});y+=L.is*.45});
 if(d.org){var lh=Math.max(96,L.is*2.3);y+=10;var tx=x;if(I.lg){rr(x,y,lh,lh,22);c.fillStyle='#fff';c.fill();c.save();rr(x+8,y+8,lh-16,lh-16,16);c.clip();contain(I.lg,x+8,y+8,lh-16,lh-16);c.restore();tx=x+lh+22}
  c.fillStyle='rgba(255,255,255,.75)';c.font='600 '+Math.round(L.is*.72)+'px '+TX;c.fillText('<?= $tx('Organiza', 'Organização') ?>',tx,y+lh*.42);c.fillStyle='#fff';c.font='800 '+L.is+'px '+TX;c.fillText(wrap(d.org,'800 '+L.is+'px '+TX,x+L.mw-tx,1)[0],tx,y+lh*.42+L.is*1.15)}
 var by=H-L.bandH;c.fillStyle=Y;c.fillRect(0,by,W,L.bandH);var mh=L.bandH-36,mwid=0;if(I.mk){mwid=mh*I.mk.naturalWidth/I.mk.naturalHeight;c.drawImage(I.mk,L.pad-10,by+18,mwid,mh)}
 var ux=L.pad+mwid+18,uw=W-ux-L.pad;c.fillStyle=NI;c.font='900 '+34+'px '+HD;var two=c.measureText(d.u).width>uw*1.0&&(c.font='900 26px '+HD,c.measureText(d.u).width>uw);c.font='700 28px '+TX;c.fillText('<?= $tx('Más información en', 'Mais informações em') ?>',ux,by+L.bandH/2-(two?32:14));var us=34;c.font='900 '+us+'px '+HD;while(c.measureText(d.u).width>uw&&us>26){us--;c.font='900 '+us+'px '+HD}if(c.measureText(d.u).width<=uw)c.fillText(d.u,ux,by+L.bandH/2+us+2);else{var cut=d.u.lastIndexOf('/')+1,u1=d.u.slice(0,cut),u2=d.u.slice(cut);us=30;c.font='900 '+us+'px '+HD;while((c.measureText(u1).width>uw||c.measureText(u2).width>uw)&&us>16){us--;c.font='900 '+us+'px '+HD}c.fillText(u1,ux,by+L.bandH/2+us-16);c.fillText(u2,ux,by+L.bandH/2+us*2-10)}
 var link=document.getElementById('cdl');try{link.href=cv.toDataURL('image/png');link.download='cartel-'+d.f+'-'+{s:'historias',p:'feed',q:'whatsapp'}[F]+'.png';link.removeAttribute('aria-disabled')}catch(e){link.removeAttribute('href');link.setAttribute('aria-disabled','true');document.getElementById('cmsg').textContent='<?= $tx('No se pudo preparar la imagen en este navegador.', 'Não foi possível preparar a imagem neste navegador.') ?>'}}
function load(){if(busy)return Promise.resolve();busy=1;var fo=document.fonts&&document.fonts.load?Promise.all(['900 60px "Red Hat Display"','700 30px "Red Hat Text"','800 30px "Red Hat Text"','500 28px "Red Hat Text"'].map(function(f){return document.fonts.load(f).catch(function(){})})):Promise.resolve();
 return Promise.all([ld(d.ph),ld(d.lg),ld('/img/guia/conecta-marca.webp'),fo]).then(function(r){I={ph:r[0],lg:r[1],mk:r[2]}})}
g.addEventListener('click',function(){load().then(draw);if(dl.showModal)dl.showModal();else dl.setAttribute('open','')});
document.getElementById('cdx').addEventListener('click',function(){dl.close?dl.close():dl.removeAttribute('open')});
dl.querySelectorAll('[data-f]').forEach(function(b){b.addEventListener('click',function(){F=b.dataset.f;dl.querySelectorAll('[data-f]').forEach(function(x){x.setAttribute('aria-selected',x===b?'true':'false')});draw()})});
var sh=document.getElementById('csh');if(navigator.canShare&&window.File){try{if(navigator.canShare({files:[new File([''],'a.png',{type:'image/png'})]}))sh.hidden=false}catch(e){}}
sh.addEventListener('click',function(){cv.toBlob(function(b){if(!b)return;var f=new File([b],'cartel-'+d.f+'.png',{type:'image/png'});navigator.share({files:[f],title:d.t}).catch(function(){})},'image/png')});
/* iPhone/iPad: o atributo download não funciona (Safari e navegadores dentro de apps); mostra a imagem para salvar com o dedo */
var IOS=/iP(hone|ad|od)/.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1),sv=document.getElementById('csv'),si=document.getElementById('csi');
function keep(u){si.src=u;sv.hidden=false;try{sv.scrollTop=0}catch(e){}}
document.getElementById('csx').addEventListener('click',function(){sv.hidden=true});
document.getElementById('cdl').addEventListener('click',function(ev){if(!IOS)return;var h=this.getAttribute('href');if(!h||h==='#')return;ev.preventDefault();keep(h)});
var go=document.getElementById('gco');if(go)go.addEventListener('click',function(ev){if(IOS){ev.preventDefault();if(!(dl.open))try{dl.showModal()}catch(e){dl.setAttribute('open','')}keep(go.href+'&cv=1');return}if(!window.fetch||!window.URL)return;ev.preventDefault();fetch(go.href+'&cv=1').then(function(r){if(!r.ok)throw 0;return r.blob()}).then(function(b){var u=URL.createObjectURL(b),a=document.createElement('a');a.href=u;a.download=go.getAttribute('download');document.body.appendChild(a);a.click();a.remove();setTimeout(function(){URL.revokeObjectURL(u)},4000)}).catch(function(){window.open(go.href,'_blank','noopener')})});
if(location.hash==='#cartel')setTimeout(function(){g.click()},300);
window.__cartel={draw:function(f){F=f||F;return load().then(draw)},data:d};})();
</script>
</body></html>
