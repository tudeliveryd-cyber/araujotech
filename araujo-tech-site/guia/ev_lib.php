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
$evU = function ($sl) use ($REV, $GH, $host) { return $REV ? '/revision/evento.php?id=' . rawurlencode($sl) : ($GH ? $host . '/conecta/eventos/' . $sl : $host . '/evento.php?id=' . rawurlencode($sl)); };
$cxHome = $REV ? '/revision/conecta/?c=eventos' : ($GH ? $host . '/conecta/eventos' : $host . '/conecta/?c=eventos');
$pubU = 'https://araujotechsistemas.com/cuenta/conecta/?c=eve';
$day = (new DateTime('now', new DateTimeZone('America/Asuncion')))->format('Y-m-d');
$EK = ['rel' => 'Religioso', 'cult' => 'Culto especial', 'cong' => 'Congreso o conferencia', 'ben' => 'Benéfico', 'camp' => 'Campaña solidaria', 'soc' => 'Acción social', 'dep' => 'Deportivo', 'cul' => 'Cultural', 'neg' => 'Feria o exposición', 'inf' => 'Infantil', 'com' => 'Comunitario', 'empr' => 'Empresarial', 'pal' => 'Curso, charla o encuentro', 'otr' => 'Evento'];
$DN = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado']; $DL = ['domingos', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábados'];
$MN = ['', 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$MS = ['', 'ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
$D = '/^\d{4}-\d{2}-\d{2}$/';
$dl = function ($d) use ($DN, $MN, $D) { if (!preg_match($D, (string)$d)) return ''; $t = new DateTime($d . ' 12:00:00'); return ucfirst($DN[(int)$t->format('w')]) . ' ' . (int)$t->format('j') . ' de ' . $MN[(int)$t->format('n')]; };
$ds = function ($d) use ($DN, $MS, $D) { if (!preg_match($D, (string)$d)) return ''; $t = new DateTime($d . ' 12:00:00'); return mb_substr($DN[(int)$t->format('w')], 0, 3) . ' ' . (int)$t->format('j') . ' ' . $MS[(int)$t->format('n')]; };
$wa = function ($n) { $n = preg_replace('/\D/', '', (string)$n); if ($n !== '' && $n[0] === '0') $n = '595' . substr($n, 1); elseif ($n !== '' && strpos($n, '595') !== 0 && strlen($n) <= 10) $n = '595' . $n; return $n; };

// todos os eventos no ar, num formato só
$all = []; $seen = [];
$TRE = function_exists('cx_tr_all') ? cx_tr_all() : []; // 05/12: as páginas de evento e a Agenda estão em espanhol: o conteúdo vai traduzido para o espanhol
foreach (cx_pubs() as $x) {
  if ($x['c'] !== 'eve') continue; $t0 = $x['t']; if ($TRE) $x = cx_tr_pub($x, 'es'); $ex = (array)$x['x']; if (!preg_match($D, (string)($ex['data'] ?? ''))) continue;
  $sl = $x['sl'] ?? (cx_slug($t0) . '-' . cx_ev_code($x['id']));
  $all[] = ['code' => cx_ev_code($x['id']), 'sl' => $sl, 'id' => $x['id'], 'src' => 'c', 't' => $x['t'], 'k' => $x['s'] ?: 'otr', 'd0' => $ex['data'], 'df' => $ex['df'] ?? '', 'rec' => $ex['rec'] ?? '', 'nx' => $x['nx'] ?? $ex['data'],
    'h' => $ex['hora'] ?? '', 'hf' => $ex['hf'] ?? '', 'local' => $ex['local'] ?? '', 'end' => $ex['end'] ?? '', 'z' => $x['z'], 'ef' => $ex['ef'] ?? '', 'val' => $ex['val'] ?? ($ex['ent'] ?? ''), 'url' => $ex['url'] ?? '',
    'org' => $ex['org'] ?? ($x['nm'] ?? ''), 'lg' => $x['lg'] ?? '', 'ph' => (array)$x['ph'], 'desc' => $x['d'], 'wa' => $x['wa'], 'top' => $x['top'], 'until' => $x['until']];
  $seen[mb_strtolower(trim($t0)) . '|' . $ex['data']] = 1;
}
foreach ((array)(guia_pub()['ev'] ?? []) as $x) { // agenda antiga (só leitura): aparece até passar a data
  if (!preg_match($D, (string)($x['d'] ?? '')) || isset($seen[mb_strtolower(trim($x['t'])) . '|' . $x['d']])) continue;
  $seen[mb_strtolower(trim($x['t'])) . '|' . $x['d']] = 1;
  $t0 = $x['t']; foreach ((array)(($TRE['e:' . $x['id']] ?? [])['es'] ?? []) as $fk => $tv) if ($fk === 't' || $fk === 'l') $x[$fk] = $tv;
  $all[] = ['code' => 'g' . $x['id'], 'sl' => cx_slug($t0) . '-g' . $x['id'], 'id' => $x['id'], 'src' => 'g', 't' => $x['t'], 'k' => $x['k'] ?: 'otr', 'd0' => $x['d'], 'df' => '', 'rec' => '', 'nx' => $x['d'],
    'h' => $x['h'] ?? '', 'hf' => '', 'local' => $x['l'] ?? '', 'end' => '', 'z' => '', 'ef' => '', 'val' => '', 'url' => $x['u'] ?? '', 'org' => '', 'lg' => '', 'ph' => [], 'desc' => '', 'wa' => '', 'top' => 0, 'until' => $x['d']];
}
usort($all, function ($a, $b) { return strcmp($a['nx'] . $a['h'], $b['nx'] . $b['h']); });


$whenTxt = function ($x) use ($dl, $DL, $D) { // quando: vários dias, repetido (com a próxima data) ou um dia
  if ($x['df'] !== '' && $x['df'] > $x['d0']) return [$dl($x['d0']) . ' al ' . $dl($x['df']), ''];
  if (preg_match('/^([wm]):(\d{4}-\d{2}-\d{2})$/', $x['rec'], $r)) { $t = new DateTime($x['d0'] . ' 12:00:00');
    return [$dl($x['nx']), ($r[1] === 'w' ? 'Todos los ' . $DL[(int)$t->format('w')] : 'Todos los meses, el día ' . (int)$t->format('j')) . ', hasta el ' . mb_strtolower($dl($r[2]))]; }
  return [$dl($x['d0']), ''];
};
$hrs = function ($x) { return $x['h'] !== '' ? $x['h'] . ($x['hf'] !== '' ? ' a ' . $x['hf'] : '') . ' h' : ''; };
$entTxt = function ($x) { return $x['ef'] === 'gra' ? 'Entrada gratuita' : ($x['ef'] === 'pag' ? 'Entrada: ' . ($x['val'] ?: 'paga') : ($x['val'] !== '' ? 'Entrada: ' . $x['val'] : '')); };
