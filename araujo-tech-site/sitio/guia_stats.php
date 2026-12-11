<?php
@ini_set('display_errors', '0'); error_reporting(0);
// Números da Guía Vitrix para o Panel Araújo Tech (últimos 30 dias). Só o admin: confere o login do Firebase do pedido.
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
$o = $_SERVER['HTTP_ORIGIN'] ?? ''; if (preg_match('#^https://([a-z0-9-]+\.)?araujotechsistemas\.com$#', $o)) { header('Access-Control-Allow-Origin: ' . $o); header('Vary: Origin'); header('Access-Control-Allow-Headers: Content-Type'); }
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') exit;
require __DIR__ . '/prods_lib.php';
$in = json_decode((string)file_get_contents('php://input'), true) ?: []; $tk = (string)($in['t'] ?? ''); $shop = strtolower((string)($in['shop'] ?? ''));
if ($shop !== '' && !preg_match('/^[a-z0-9][a-z0-9-]{1,60}$/', $shop)) { echo '{"ok":false}'; exit; }
if ($tk === '' || strlen($tk) > 4000) { echo '{"ok":false}'; exit; }
$c = curl_init((getenv('GUIA_ID_BASE') ?: 'https://identitytoolkit.googleapis.com') . '/v1/accounts:lookup?key=' . AT_KEY); // GUIA_ID_BASE só nos testes (emulador)
curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode(['idToken' => $tk]), CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
$r = json_decode((string)curl_exec($c), true);
$mail = strtolower((string)($r['users'][0]['email'] ?? ''));
$admin = $mail === 'admin@araujotechsistemas.com';
if (!empty($in['on'])) { // "Ahora en la Guía": solo el admin
  if (!$admin) { echo '{"ok":false}'; exit; }
  require_once __DIR__ . '/guia_on_lib.php'; $on = guia_on(''); echo json_encode($on ? ['ok' => true] + $on : ['ok' => false]); exit;
}
// ficha própria (conta da Guía, /cuenta/): só os toques da ficha de quem está logado. O id vem do login verificado, não do pedido.
if (!empty($in['ficha'])) {
  $uid = (string)($r['users'][0]['localId'] ?? '');
  if (!preg_match('/^[A-Za-z0-9]{6,64}$/', $uid)) { echo '{"ok":false}'; exit; }
  $keys = ['d-f' . strtolower($uid)]; $tz = new DateTimeZone('America/Asuncion'); $now = new DateTime('now', $tz); $res = ['ok' => true, 'mes' => 0, 'ant' => 0];
  // 25/11: conta ligada a uma ficha da Guía (convite): os toques da ficha e do link para o Instagram
  require_once __DIR__ . '/guia_lib.php'; $dl = '';
  foreach (guia_acc()['fichas'] as $f) if ($f['uid'] === preg_replace('/[^a-z0-9]/i', '', $uid) && !empty($f['dl'])) { $dl = $f['dl']; break; }
  if ($dl !== '') { $keys = ['d-' . $dl]; foreach (guia_pub()['dir'] as $y) if ($y['id'] === $dl) { $keys[] = substr('bio-' . $y['sl'], 0, 70); $res['sl'] = $y['sl']; break; } }
  foreach (['mes' => $now->format('Y-m'), 'ant' => (clone $now)->modify('first day of last month')->format('Y-m')] as $k => $m) {
    $d = json_decode((string)@file_get_contents(__DIR__ . '/datos/hits-' . $m . '.json'), true);
    if (is_array($d)) foreach ($keys as $key) $res[$k] += (int)($d['c'][$key] ?? 0);
  }
  echo json_encode($res); exit;
}
if (!$admin) { // dono do local: só os números da própria loja (confere em shopUsers/<uid> com o login dele)
  $uid = (string)($r['users'][0]['localId'] ?? '');
  if ($shop === '' || !preg_match('/^[A-Za-z0-9]{6,64}$/', $uid)) { echo '{"ok":false}'; exit; }
  $c2 = curl_init('https://firestore.googleapis.com/v1/projects/araujotech-catalogos/databases/(default)/documents/shopUsers/' . $uid);
  curl_setopt_array($c2, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $tk]]);
  $u = json_decode((string)curl_exec($c2), true);
  if ((string)($u['fields']['shop']['stringValue'] ?? '') !== $shop) { echo '{"ok":false}'; exit; }
}
$tz = new DateTimeZone('America/Asuncion'); $now = new DateTime('now', $tz); $from = (clone $now)->modify('-29 days');
$out = ['ok' => true, 'v' => 0, 'c' => [], 's' => [], 'k' => [], 'q' => [], 'z' => [], 'p' => [], 'vd' => [], 'geo' => [], 'cd' => [], 'x' => [], 'xd' => []];
foreach (array_unique([$from->format('Y-m'), $now->format('Y-m')]) as $m) {
  $d = json_decode((string)@file_get_contents(__DIR__ . '/datos/hits-' . $m . '.json'), true); if (!is_array($d)) continue;
  // visitas: conta só os dias dentro dos 30 dias; toques e slider: o mês inteiro (aproximado)
  foreach (($d['vd'] ?? []) as $day => $n) { $dt = $m . '-' . $day; if ($dt >= $from->format('Y-m-d')) $out['v'] += (int)$n; }
  foreach (($d['x'] ?? []) as $id => $n) $out['x'][$id] = ($out['x'][$id] ?? 0) + (int)$n; // Conecta Santa Rita (mês inteiro)
  foreach (($d['xd'] ?? []) as $day => $n) { $dt = $m . '-' . $day; if ($dt >= $from->format('Y-m-d')) $out['xd'][$dt] = (int)$n; }
  foreach (['c', 's', 'k', 'q', 'z', 'p', 'geo'] as $k) foreach (($d[$k] ?? []) as $id => $n) $out[$k][$id] = ($out[$k][$id] ?? 0) + (int)$n;
  foreach (($d['vd'] ?? []) as $day => $n) { $dt = $m . '-' . $day; if ($dt >= $from->format('Y-m-d')) $out['vd'][$dt] = (int)$n; }
  foreach (($d['cd'] ?? []) as $day => $ids) { $dt = $m . '-' . $day; if ($dt >= (clone $now)->modify('-14 days')->format('Y-m-d') && is_array($ids)) $out['cd'][$dt] = $ids; } // toques por dia (últimos 14 dias)
}
if ($shop !== '') { echo json_encode(['ok' => true, 'shop' => $shop, 'c' => (int)($out['c'][$shop] ?? 0), 's' => (int)($out['s']['c-' . $shop] ?? 0), 'k' => (int)($out['k']['c-' . $shop] ?? 0)]); exit; }
if (!$admin) { echo '{"ok":false}'; exit; }
// 11/12: erros de JS dos visitantes (guia_err.php), deste mês e do anterior; errclr = limpar a lista depois de consertar
$em = [$now->format('Y-m'), (clone $now)->modify('first day of last month')->format('Y-m')];
if (!empty($in['errclr'])) { foreach ($em as $m) @unlink(__DIR__ . '/datos/errs-' . $m . '.json'); echo '{"ok":true}'; exit; }
$er = [];
foreach ($em as $m) { $d = json_decode((string)@file_get_contents(__DIR__ . '/datos/errs-' . $m . '.json'), true); if (!is_array($d)) continue;
  foreach ($d as $k => $e) { if (!isset($er[$k])) $er[$k] = $e; else { $er[$k]['n'] += $e['n']; $er[$k]['l'] = max($er[$k]['l'], $e['l']); $er[$k]['f'] = min($er[$k]['f'], $e['f']); foreach (['p', 'b'] as $z) foreach (($e[$z] ?? []) as $x => $n) $er[$k][$z][$x] = ($er[$k][$z][$x] ?? 0) + $n; } } }
uasort($er, function ($a, $b) { return strcmp($b['l'], $a['l']); });
$out['err'] = array_values(array_slice($er, 0, 40));
echo json_encode($out);
