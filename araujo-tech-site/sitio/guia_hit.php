<?php
@ini_set('display_errors', '0'); error_reporting(0);
// Guía Vitrix: conta visitas da Guía (t=v), buscas com resultado (t=q) e sem resultado (t=z), toques em negócios (t=c&id=loja), páginas e ações (t=p&id=llegar|fav|td) vezes que um anúncio passou no slider (t=s&id=c-loja|a-banner|h-casa) e toques no slider (t=k, mesmos ids).
// Guarda só números por mês, sem dados de quem visitou. Os números só o admin vê (guia_stats.php).
// "De onde entram": procura o endereço na tabela do DB-IP (datos/geo/, atualizada todo mês pelo workflow geo.yml) e devolve só "Cidade|PY", "Estado|BR" ou "|XX".
// O endereço não é guardado em lugar nenhum: só o rótulo soma 1 no contador do mês.
function guia_geo($ip) {
  $dir = __DIR__ . '/datos/geo/'; $b = @inet_pton($ip); if ($b === false) return '';
  $v4 = strlen($b) === 4; $w = $v4 ? 4 : 16; $f = $dir . ($v4 ? 'geo4.bin' : 'geo6.bin'); $rs = $w + 2;
  $n = (int)(@filesize($f) / $rs); if ($n < 1) return ''; $h = @fopen($f, 'rb'); if (!$h) return '';
  $lo = 0; $hi = $n - 1; $hit = -1;
  while ($lo <= $hi) { $m = ($lo + $hi) >> 1; fseek($h, $m * $rs); $k = fread($h, $w); if (strcmp($k, $b) <= 0) { $hit = $m; $lo = $m + 1; } else $hi = $m - 1; }
  if ($hit < 0) { fclose($h); return ''; }
  fseek($h, $hit * $rs + $w); $li = unpack('n', fread($h, 2))[1]; fclose($h);
  $labs = json_decode((string)@file_get_contents($dir . 'geo-labels.json'), true);
  return is_array($labs) && isset($labs[$li]) ? (string)$labs[$li] : '';
}
header('Content-Type: text/plain; charset=utf-8'); header('Cache-Control: no-store');
$o = $_SERVER['HTTP_ORIGIN'] ?? ''; if ($o !== '' && !preg_match('#^https://(www\.)?(araujotechsistemas|guiadesantarita)\.com$#', $o)) { http_response_code(204); exit; }
$ua = strtolower((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
if ($ua === '' || preg_match('/bot|crawl|spider|headless|lighthouse|preview|facebookexternalhit|whatsapp/', $ua)) { http_response_code(204); exit; }
$t = (string)($_REQUEST['t'] ?? ''); $id = (string)($_REQUEST['id'] ?? ''); if ($t !== 'q' && $t !== 'z') $id = strtolower($id);
if ($t === 'q' || $t === 'z') { $id = trim(preg_replace('/-+/', '-', preg_replace('/[^a-z0-9ñ]+/u', '-', mb_strtolower($id))), '-'); if (!preg_match('/^[a-zñ][a-z0-9ñ-]{2,23}$/u', $id) || preg_match('/\d{4,}/', $id)) { http_response_code(204); exit; } } // buscas (q = com resultado, z = sem resultado na Guía): só palavras curtas, sem números longos
elseif ($t === 'x') { if (!preg_match('/^(v|grp|cat-[a-z]{3}|[ows]-[a-z0-9]{6,40}_\d{1,2})$/', $id)) { http_response_code(204); exit; } } // 05/12: Conecta Santa Rita (v = visita, cat-emp = categoria aberta, o/w/s-<publicação> = aberta, WhatsApp, compartilhada; 07/12 grp = clique no grupo de compra e venda)
elseif ($t === 'p') { if (!in_array($id, ['llegar', 'conoce', 'fav', 'td', 'bio', 'farmacia', 'pdg', 'pdg-im', 'pdg-as', 'pdg-wa', 'pdg-wim', 'pdg-was', 'pdg-cap', 'pdg-ig', 'pdg-igim', 'pdg-igas', 'cbx', 'cbx-cap', 'cbx-wa', 'cbx-wpi', 'cbx-wtr', 'cbx-wbo', 'cbx-wti', 'inv', 'inv-cap', 'inv-cta', 'inv-env', 'inv-fi', 'inv-pw', 'hoy', 'mic', 'fs', 'push-on', 'push-off'], true)) { http_response_code(204); exit; } } // páginas e ações: só nomes conhecidos
elseif (!in_array($t, ['v', 'c', 's', 'k'], true) || ($t !== 'v' && !preg_match('/^[a-z0-9][a-z0-9-]{1,70}$/', $id))) { http_response_code(204); exit; }
// freio por aparelho: no máximo 40 contagens por minuto vindas do mesmo endereço (evita inflar os números com um script)
$rl = sys_get_temp_dir() . '/at_ghl_' . md5(($_SERVER['REMOTE_ADDR'] ?? '') . '|' . date('YmdHi'));
$rn = (int)@file_get_contents($rl); if ($rn >= 40) { http_response_code(204); exit; } @file_put_contents($rl, (string)($rn + 1));
if (mt_rand(1, 200) === 1) foreach (glob(sys_get_temp_dir() . '/at_ghl_*') ?: [] as $x) if (time() - @filemtime($x) > 300) @unlink($x);
$f = __DIR__ . '/datos/hits-' . (new DateTime('now', new DateTimeZone('America/Asuncion')))->format('Y-m') . '.json';
$h = @fopen($f, 'c+'); if (!$h) { http_response_code(204); exit; }
if (flock($h, LOCK_EX)) {
  $d = json_decode((string)stream_get_contents($h), true); if (!is_array($d)) $d = ['v' => 0, 'c' => [], 's' => []];
  $day = (new DateTime('now', new DateTimeZone('America/Asuncion')))->format('d');
  if ($t === 'v') { $d['v'] = ($d['v'] ?? 0) + 1; $d['vd'][$day] = ($d['vd'][$day] ?? 0) + 1;
    $g = guia_geo((string)($_SERVER['REMOTE_ADDR'] ?? '')); if ($g !== '' && (count($d['geo'] ?? []) < 500 || isset($d['geo'][$g]))) $d['geo'][$g] = ($d['geo'][$g] ?? 0) + 1; }
  elseif (count($d[$t] ?? []) < 2000 || isset($d[$t][$id])) $d[$t][$id] = ($d[$t][$id] ?? 0) + 1;
  if ($t === 'x' && $id === 'v') $d['xd'][$day] = ($d['xd'][$day] ?? 0) + 1; // visitas do Conecta por dia
  if ($t === 'c' && (count($d['cd'][$day] ?? []) < 400 || isset($d['cd'][$day][$id]))) $d['cd'][$day][$id] = ($d['cd'][$day][$id] ?? 0) + 1; // toques por dia de cada negócio (relatório da semana)
  ftruncate($h, 0); rewind($h); fwrite($h, json_encode($d)); fflush($h); flock($h, LOCK_UN);
}
fclose($h); http_response_code(204);
