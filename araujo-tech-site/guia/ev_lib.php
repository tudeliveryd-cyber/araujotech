<?php
// 05/12 (Eventos, etapa 5): base comum da página de cada evento (evento.php) e da Agenda de Santa Rita (agenda.php).
// Junta os eventos do Conecta (cpub eve) e da agenda antiga (gev e contas de instituição), sem duplicar, e os textos de data/hora/entrada.
require __DIR__ . '/../sitio/prods_lib.php';
require __DIR__ . '/../sitio/guia_lib.php';
$cxl = is_file(__DIR__ . '/conecta_lib.php') ? __DIR__ . '/conecta_lib.php' : __DIR__ . '/../sitio/conecta_lib.php';
require_once $cxl;
$e = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
$REV = strpos((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/revision/') === 0;
$GH = preg_match('/(^|\.)guiadesantarita\.com$/i', (string)($_SERVER['HTTP_HOST'] ?? ''));
$host = $GH ? 'https://guiadesantarita.com' : 'https://araujotechsistemas.com/guia';
// 05/12: as páginas saem em espanhol ou em português (?l=pt). Sem ?l, o navegador abre na língua escolhida antes (botão ES/PT) ou na do celular.
$LG = (string)($_GET['l'] ?? '') === 'pt' ? 'pt' : 'es';
$tx = function ($es, $pt) use ($LG) { return $LG === 'pt' ? $pt : $es; };
$evU = function ($sl) use ($REV, $GH, $host, $LG) { return $REV ? '/revision/evento.php?id=' . rawurlencode($sl) . ($LG === 'pt' ? '&l=pt' : '') : ($GH ? $host . '/conecta/eventos/' . $sl . ($LG === 'pt' ? '?l=pt' : '') : $host . '/evento.php?id=' . rawurlencode($sl) . ($LG === 'pt' ? '&l=pt' : '')); };
$cxHome = $REV ? '/revision/conecta/?c=eventos' : ($GH ? $host . '/conecta/eventos' : $host . '/conecta/?c=eventos');
$pubU = 'https://araujotechsistemas.com/cuenta/conecta/?c=eve' . ($LG === 'pt' ? '&l=pt' : '');
$day = (new DateTime('now', new DateTimeZone('America/Asuncion')))->format('Y-m-d');
$EK = ['rel' => 'Religioso', 'cult' => 'Culto especial', 'cong' => 'Congreso o conferencia', 'ben' => 'Benéfico', 'camp' => 'Campaña solidaria', 'soc' => 'Acción social', 'dep' => 'Deportivo', 'cul' => 'Cultural', 'neg' => 'Feria o exposición', 'inf' => 'Infantil', 'com' => 'Comunitario', 'empr' => 'Empresarial', 'pal' => 'Curso, charla o encuentro', 'otr' => 'Evento'];
$DN = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado']; $DL = ['domingos', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábados'];
$MN = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$MS = ['', 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
if ($LG === 'pt') {
  $EK = ['rel' => 'Religioso', 'cult' => 'Culto especial', 'cong' => 'Congresso ou conferência', 'ben' => 'Beneficente', 'camp' => 'Campanha solidária', 'soc' => 'Ação social', 'dep' => 'Esportivo', 'cul' => 'Cultural', 'neg' => 'Feira ou exposição', 'inf' => 'Infantil', 'com' => 'Comunitário', 'empr' => 'Empresarial', 'pal' => 'Curso, palestra ou encontro', 'otr' => 'Evento'];
  $DN = ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado']; $DL = ['Todos os domingos', 'Todas as segundas', 'Todas as terças', 'Todas as quartas', 'Todas as quintas', 'Todas as sextas', 'Todos os sábados'];
  $MN = ['', 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
  $MS = ['', 'jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
}
$D = '/^\d{4}-\d{2}-\d{2}$/';
$dl = function ($d) use ($DN, $MN, $D) { if (!preg_match($D, (string)$d)) return ''; $t = new DateTime($d . ' 12:00:00'); return ucfirst($DN[(int)$t->format('w')]) . ' ' . (int)$t->format('j') . ' de ' . $MN[(int)$t->format('n')]; };
$ds = function ($d) use ($DN, $MS, $D) { if (!preg_match($D, (string)$d)) return ''; $t = new DateTime($d . ' 12:00:00'); return mb_substr($DN[(int)$t->format('w')], 0, 3) . ' ' . (int)$t->format('j') . ' ' . $MS[(int)$t->format('n')]; };
$wa = function ($n) { /* 07/12: aceita também números de fora (+55 Brasil etc.), igual a guia_wa() em sitio/guia_lib.php */ $r = trim((string)$n); $n = preg_replace('/\D/', '', $r); if ($n === '') return ''; if (strpos($n, '00') === 0) return substr($n, 2); if ($r[0] === '+') return $n; if ($n[0] === '0') return '595' . substr($n, 1); if (strpos($n, '595') === 0 || (strpos($n, '55') === 0 && strlen($n) >= 12)) return $n; if (strlen($n) === 11 && $n[2] === '9') return '55' . $n; return strlen($n) <= 10 ? '595' . $n : $n; };

// todos os eventos no ar, num formato só
$all = []; $seen = [];
$TRE = function_exists('cx_tr_all') ? cx_tr_all() : []; // 05/12: o conteúdo de cada evento vai no idioma da página (tradução automática, corrigível na Central)
foreach (cx_pubs() as $x) {
  if ($x['c'] !== 'eve') continue; $t0 = $x['t']; if ($TRE) $x = cx_tr_pub($x, $LG); $ex = (array)$x['x']; if (!preg_match($D, (string)($ex['data'] ?? ''))) continue;
  $sl = $x['sl'] ?? (cx_slug($t0) . '-' . cx_ev_code($x['id']));
  $all[] = ['code' => cx_ev_code($x['id']), 'sl' => $sl, 'id' => $x['id'], 'src' => 'c', 't' => $x['t'], 'k' => $x['s'] ?: 'otr', 'd0' => $ex['data'], 'df' => $ex['df'] ?? '', 'rec' => $ex['rec'] ?? '', 'nx' => $x['nx'] ?? $ex['data'],
    'h' => $ex['hora'] ?? '', 'hf' => $ex['hf'] ?? '', 'local' => $ex['local'] ?? '', 'end' => $ex['end'] ?? '', 'z' => $x['z'], 'ef' => $ex['ef'] ?? '', 'val' => $ex['val'] ?? ($ex['ent'] ?? ''), 'url' => $ex['url'] ?? '',
    'org' => $ex['org'] ?? ($x['nm'] ?? ''), 'lg' => $x['lg'] ?? '', 'ph' => (array)$x['ph'], 'desc' => $x['d'], 'wa' => $x['wa'], 'top' => $x['top'], 'until' => $x['until']];
  $seen[mb_strtolower(trim($t0)) . '|' . $ex['data']] = 1;
}
foreach ((array)(guia_pub()['ev'] ?? []) as $x) { // agenda antiga (só leitura): aparece até passar a data
  if (!preg_match($D, (string)($x['d'] ?? '')) || isset($seen[mb_strtolower(trim($x['t'])) . '|' . $x['d']])) continue;
  $seen[mb_strtolower(trim($x['t'])) . '|' . $x['d']] = 1;
  $t0 = $x['t']; foreach ((array)(($TRE['e:' . $x['id']] ?? [])[$LG] ?? []) as $fk => $tv) if ($fk === 't' || $fk === 'l') $x[$fk] = $tv;
  $all[] = ['code' => 'g' . $x['id'], 'sl' => cx_slug($t0) . '-g' . $x['id'], 'id' => $x['id'], 'src' => 'g', 't' => $x['t'], 'k' => $x['k'] ?: 'otr', 'd0' => $x['d'], 'df' => '', 'rec' => '', 'nx' => $x['d'],
    'h' => $x['h'] ?? '', 'hf' => '', 'local' => $x['l'] ?? '', 'end' => '', 'z' => '', 'ef' => '', 'val' => '', 'url' => $x['u'] ?? '', 'org' => '', 'lg' => '', 'ph' => [], 'desc' => '', 'wa' => '', 'top' => 0, 'until' => $x['d']];
}
usort($all, function ($a, $b) { return strcmp($a['nx'] . $a['h'], $b['nx'] . $b['h']); });


$whenTxt = function ($x) use ($dl, $DL, $D, $LG, $tx) { // quando: vários dias, repetido (com a próxima data) ou um dia
  if ($x['df'] !== '' && $x['df'] > $x['d0']) return [$dl($x['d0']) . $tx(' al ', ' a ') . $dl($x['df']), ''];
  if (preg_match('/^([wm]):(\d{4}-\d{2}-\d{2})$/', $x['rec'], $r)) { $t = new DateTime($x['d0'] . ' 12:00:00');
    if ($LG === 'pt') return [$dl($x['nx']), ($r[1] === 'w' ? $DL[(int)$t->format('w')] : 'Todo mês, no dia ' . (int)$t->format('j')) . ', até ' . mb_strtolower($dl($r[2]))];
    return [$dl($x['nx']), ($r[1] === 'w' ? 'Todos los ' . $DL[(int)$t->format('w')] : 'Todos los meses, el día ' . (int)$t->format('j')) . ', hasta el ' . mb_strtolower($dl($r[2]))]; }
  return [$dl($x['d0']), ''];
};
$hrs = function ($x) use ($tx) { return $x['h'] !== '' ? $x['h'] . ($x['hf'] !== '' ? $tx(' a ', ' às ') . $x['hf'] : '') . ' h' : ''; };
$entTxt = function ($x) use ($tx) { return $x['ef'] === 'gra' ? 'Entrada gratuita' : ($x['ef'] === 'pag' ? 'Entrada: ' . ($x['val'] ?: $tx('paga', 'paga')) : ($x['val'] !== '' ? 'Entrada: ' . $x['val'] : '')); };
// botão ES/PT das duas páginas + abrir na língua da pessoa (escolhida antes ou a do celular) quando o link não diz qual
$lgU = function ($l) { $q = $_GET; unset($q['l']); if ($l === 'pt') $q['l'] = 'pt'; $path = strtok((string)($_SERVER['REQUEST_URI'] ?? ''), '?'); return $path . ($q ? '?' . http_build_query($q) : ''); };
$lgSw = function () use ($LG, $lgU, $e) {
  return '<div class="lgsw" role="group" aria-label="Idioma"><a href="' . $e($lgU('es')) . '" data-l="es" aria-current="' . ($LG === 'es' ? 'true' : 'false') . '" hreflang="es">ES</a><a href="' . $e($lgU('pt')) . '" data-l="pt" aria-current="' . ($LG === 'pt' ? 'true' : 'false') . '" hreflang="pt-BR">PT</a></div>';
};
$lgJs = function () use ($LG, $lgU) {
  return '<script>(function(){var R=' . json_encode($LG) . ',H=/[?&]l=/.test(location.search),P;try{P=localStorage.getItem("at_lang")}catch(e){}if(P!=="es"&&P!=="pt")P=/^pt/i.test(navigator.language||"")?"pt":"es";'
    . 'if(!H&&P!==R&&!navigator.webdriver){location.replace(P==="pt"?' . json_encode($lgU('pt')) . ':' . json_encode($lgU('es')) . ');return}'
    . 'document.addEventListener("click",function(e){var a=e.target.closest(".lgsw a");if(a)try{localStorage.setItem("at_lang",a.dataset.l)}catch(_){}})})();</script>';
};
$lgCss = '.lgsw{display:inline-flex;border:1px solid rgba(255,255,255,.3);border-radius:999px;overflow:hidden}.lgsw a{font:700 13px/1 system-ui,sans-serif;text-decoration:none;color:#fff;padding:8px 10px}.lgsw a[aria-current=true]{background:#FFC21A;color:#22073F}';
