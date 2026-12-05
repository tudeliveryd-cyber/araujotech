<?php
@ini_set('display_errors', '0'); error_reporting(0); // avisos do PHP nunca aparecem na página
// Conecta Santa Rita: conecta.php?l=1 → publicações aprovadas e no prazo (JSON)
//                    conecta.php?u=<uid> → perfil público com as publicações da pessoa
//                    conecta.php?f=<id>&k=<0..2>&v= → foto de uma publicação · conecta.php?p=<uid>&v= → foto do perfil
require __DIR__ . '/prods_lib.php'; require __DIR__ . '/guia_lib.php'; require __DIR__ . '/conecta_lib.php';
$img = function ($glob) {
  $g = glob($glob); if (!$g) { http_response_code(404); exit; }
  header('X-Content-Type-Options: nosniff'); header('Access-Control-Allow-Origin: *'); header('Content-Type: image/jpeg'); header('Cache-Control: public, max-age=2592000'); header('Content-Length: ' . filesize($g[0])); readfile($g[0]); exit;
};
if (isset($_GET['f'])) {
  $id = (string)$_GET['f']; $k = (string)($_GET['k'] ?? '0'); $v = (string)($_GET['v'] ?? '');
  if (!preg_match('/^[A-Za-z0-9]{6,40}_\d{1,2}$/', $id) || !preg_match('/^[0-2]$/', $k) || !preg_match('/^[a-f0-9]{10}$/', $v)) { http_response_code(404); exit; }
  $want = '/sitio/conecta.php?f=' . $id . '&k=' . $k . '&v=' . $v; $okp = false;
  foreach (cx_pubs() as $x) if ($x['id'] === $id && (in_array($want, $x['ph'], true) || ($x['lg'] ?? '') === $want)) { $okp = true; break; } // só foto de publicação no ar
  if (!$okp) { http_response_code(404); exit; }
  $img(sys_get_temp_dir() . '/at_cxf_' . $id . '_' . $k . '_' . $v . '.jpg');
}
if (isset($_GET['p'])) {
  $u = (string)$_GET['p']; $v = (string)($_GET['v'] ?? '');
  if (!preg_match('/^[A-Za-z0-9]{6,40}$/', $u) || !preg_match('/^[a-f0-9]{10}$/', $v)) { http_response_code(404); exit; }
  $img(sys_get_temp_dir() . '/at_cxp_' . $u . '_' . $v . '.jpg');
}
header('Content-Type: application/json; charset=utf-8');
if (isset($_GET['den'])) { // denúncias: POST ?den=<publicação> soma um aparelho; GET ?den=1 devolve as horas (os outros servidores escondem as mesmas)
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $o = $_SERVER['HTTP_ORIGIN'] ?? ''; if ($o !== '' && !preg_match('#^https://(www\.)?(araujotechsistemas|guiadesantarita)\.com$#', $o)) { http_response_code(204); exit; }
    $id = (string)$_GET['den']; if (!preg_match('/^[A-Za-z0-9]{6,40}_\d{1,2}$/', $id)) { http_response_code(204); exit; }
    $rl = sys_get_temp_dir() . '/at_cxdl_' . md5(($_SERVER['REMOTE_ADDR'] ?? '') . '|' . date('YmdH'));
    $rn = (int)@file_get_contents($rl); if ($rn >= 6) { http_response_code(204); exit; } @file_put_contents($rl, (string)($rn + 1)); // até 6 denúncias por hora do mesmo endereço
    cx_den_add($id); http_response_code(204); exit;
  }
  header('Cache-Control: public, max-age=60'); $f = cx_den_file(); $d = is_file($f) ? json_decode((string)@file_get_contents($f), true) : [];
  $out = []; foreach ((is_array($d) ? $d : []) as $p => $l) $out[$p] = array_values((array)$l);
  echo json_encode(['den' => (object)$out]); exit;
}
if (isset($_GET['tr'])) { // 05/12: traduções ES/PT das publicações (GET) · correção ou "traduzir de novo" pela Guía na Central (POST com o login de admin)
  header('Access-Control-Allow-Origin: *');
  if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { header('Access-Control-Allow-Methods: GET, POST'); header('Access-Control-Allow-Headers: Content-Type'); http_response_code(204); exit; }
  if (!cx_tr_main()) { http_response_code(404); echo '{}'; exit; }
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Cache-Control: no-store');
    $in = json_decode((string)file_get_contents('php://input'), true); if (!is_array($in)) $in = [];
    $tk = (string)($in['tk'] ?? ''); $k = (string)($in['k'] ?? '');
    if ($tk === '' || strlen($tk) > 4000 || !preg_match('/^[cvae]:[A-Za-z0-9:_.-]{2,90}$/', $k)) { http_response_code(400); echo '{"ok":false}'; exit; }
    $c = curl_init((getenv('GUIA_ID_BASE') ?: 'https://identitytoolkit.googleapis.com') . '/v1/accounts:lookup?key=' . AT_KEY);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode(['idToken' => $tk]), CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
    $r = json_decode((string)curl_exec($c), true); $em = strtolower((string)($r['users'][0]['email'] ?? ''));
    if ($em !== 'admin@araujotechsistemas.com') { http_response_code(403); echo '{"ok":false}'; exit; }
    if (!empty($in['redo'])) { cx_tr_save($k, []); @unlink(sys_get_temp_dir() . '/at_cxtr1.json'); $all = cx_tr_build($k); }
    else { if (!cx_tr_save($k, (array)($in['m'] ?? []))) { http_response_code(404); echo '{"ok":false}'; exit; } $all = cx_tr_build(); }
    @file_put_contents(sys_get_temp_dir() . '/at_cxtr1.json', json_encode($all, JSON_UNESCAPED_UNICODE));
    echo json_encode(['ok' => true, 'tr' => (object)($all[$k] ?? [])], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;
  }
  header('Cache-Control: public, max-age=60');
  echo json_encode(['tr' => (object)cx_tr_all()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit;
}
if (isset($_GET['u'])) { header('Cache-Control: public, max-age=120'); $p = cx_perfil((string)$_GET['u']); if (!$p) { http_response_code(404); echo '{}'; exit; } echo json_encode($p, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
header('Cache-Control: public, max-age=120');
echo json_encode(['items' => cx_pubs()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
