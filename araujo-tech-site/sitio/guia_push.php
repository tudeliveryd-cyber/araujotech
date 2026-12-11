<?php
@ini_set('display_errors', '0'); error_reporting(0);
// 11/12: avisos no celular (notificação) para quem pediu na Guía de Santa Rita.
// - GET ?k=1      chave pública (VAPID) para o navegador assinar.
// - GET ?last=1   o último aviso (o celular busca depois de receber o toque, porque o envio vai vazio, sem criptografia).
// - POST {sub:{endpoint}, on:true|false}  liga/desliga o aviso daquele navegador.
// - POST {t:<login admin>, cnt:1}           quantos aparelhos recebem + último aviso (Central).
// - POST {t:<login admin>, send:{t,b,u}}    manda o aviso (Central > Guía > Avisos no celular).
// As chaves ficam só no servidor (datos/push-vapid.pem, criada no primeiro uso). Não guarda nada de quem é a pessoa:
// só o endereço de entrega que o próprio navegador cria (Google/Apple/Mozilla), apagado quando o navegador avisa que não vale mais.
require __DIR__ . '/prods_lib.php';
$DIR = __DIR__ . '/datos/'; $FS = $DIR . 'push-subs.json'; $FL = $DIR . 'push-last.json'; $FK = $DIR . 'push-vapid.pem';
$o = $_SERVER['HTTP_ORIGIN'] ?? '';
if (preg_match('#^https://(www\.)?(araujotechsistemas|guiadesantarita)\.com$#', $o)) { header('Access-Control-Allow-Origin: ' . $o); header('Vary: Origin'); header('Access-Control-Allow-Headers: Content-Type'); }
elseif ($o !== '') { http_response_code(204); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') exit;
header('Cache-Control: no-store');
$b64 = function ($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); };
$key = function () use ($FK) {
  $pem = (string)@file_get_contents($FK);
  if ($pem === '') {
    $k = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]); if (!$k) return null;
    openssl_pkey_export($k, $pem); if (!$pem) return null; @file_put_contents($FK, $pem, LOCK_EX); @chmod($FK, 0600);
  }
  return openssl_pkey_get_private($pem) ?: null;
};
$pub = function ($k) use ($b64) { $d = openssl_pkey_get_details($k); return $b64("\x04" . str_pad($d['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($d['ec']['y'], 32, "\0", STR_PAD_LEFT)); };
$jread = function ($f) { $d = json_decode((string)@file_get_contents($f), true); return is_array($d) ? $d : []; };

if (isset($_GET['k'])) { header('Content-Type: text/plain; charset=utf-8'); $k = $key(); echo $k ? $pub($k) : ''; exit; }
if (isset($_GET['last'])) { header('Content-Type: application/json; charset=utf-8'); header('Access-Control-Allow-Origin: *'); $l = $jread($FL); echo json_encode($l ? ['t' => $l['t'], 'b' => $l['b'], 'u' => $l['u'], 'id' => $l['id']] : new stdClass(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }

header('Content-Type: application/json; charset=utf-8');
$in = json_decode((string)file_get_contents('php://input', false, null, 0, 8000), true); if (!is_array($in)) { echo '{"ok":false}'; exit; }
$okEp = function ($u) { $h = parse_url((string)$u, PHP_URL_HOST); return is_string($u) && strlen($u) < 900 && strpos($u, 'https://') === 0 && $h && preg_match('/(^|\.)(fcm\.googleapis\.com|push\.services\.mozilla\.com|push\.apple\.com|notify\.windows\.com|wns\.windows\.com)$/i', $h); };

// liga / desliga (vem do navegador do visitante)
if (isset($in['sub'])) {
  $ep = $in['sub']['endpoint'] ?? ''; if (!$okEp($ep)) { echo '{"ok":false}'; exit; }
  $rl = sys_get_temp_dir() . '/at_gps_' . md5(($_SERVER['REMOTE_ADDR'] ?? '') . '|' . date('YmdH'));
  $rn = (int)@file_get_contents($rl); if ($rn >= 20) { echo '{"ok":false}'; exit; } @file_put_contents($rl, (string)($rn + 1));
  $h = @fopen($FS, 'c+'); if (!$h) { echo '{"ok":false}'; exit; }
  if (flock($h, LOCK_EX)) {
    $d = json_decode((string)stream_get_contents($h), true); if (!is_array($d)) $d = [];
    $id = substr(md5($ep), 0, 16);
    if (!empty($in['on'])) { if (isset($d[$id]) || count($d) < 50000) $d[$id] = [$ep, date('Y-m-d')]; } else unset($d[$id]);
    ftruncate($h, 0); rewind($h); fwrite($h, json_encode($d, JSON_UNESCAPED_SLASHES)); fflush($h); flock($h, LOCK_UN);
  }
  fclose($h); echo '{"ok":true}'; exit;
}

// daqui para baixo só o admin (mesmo login da Central)
$tk = (string)($in['t'] ?? ''); if ($tk === '' || strlen($tk) > 4000) { echo '{"ok":false}'; exit; }
$c = curl_init((getenv('GUIA_ID_BASE') ?: 'https://identitytoolkit.googleapis.com') . '/v1/accounts:lookup?key=' . AT_KEY);
curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode(['idToken' => $tk]), CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
$r = json_decode((string)curl_exec($c), true);
if (strtolower((string)($r['users'][0]['email'] ?? '')) !== 'admin@araujotechsistemas.com') { echo '{"ok":false}'; exit; }

if (!empty($in['cnt'])) { $l = $jread($FL); echo json_encode(['ok' => true, 'n' => count($jread($FS)), 'last' => $l ?: null], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }

if (isset($in['send']) && is_array($in['send'])) {
  $cl = function ($s, $n) { return trim(mb_substr(preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string)$s), 0, $n)); };
  $t = $cl($in['send']['t'] ?? '', 60); $bd = $cl($in['send']['b'] ?? '', 180); $u = $cl($in['send']['u'] ?? '', 300);
  if ($t === '' || $bd === '') { echo '{"ok":false,"e":"txt"}'; exit; }
  if ($u !== '' && !preg_match('#^https://(guiadesantarita\.com|araujotechsistemas\.com)(/|$)#', $u)) { echo '{"ok":false,"e":"url"}'; exit; }
  $k = $key(); if (!$k) { echo '{"ok":false,"e":"key"}'; exit; }
  $last = $jread($FL); if (!empty($last['at']) && time() - strtotime($last['at']) < 60) { echo '{"ok":false,"e":"wait"}'; exit; } // um aviso por minuto no máximo
  $l = ['t' => $t, 'b' => $bd, 'u' => $u ?: 'https://guiadesantarita.com/', 'id' => substr(md5($t . $bd . microtime()), 0, 10), 'at' => date('c')];
  @file_put_contents($FL, json_encode($l, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
  @set_time_limit(300); ignore_user_abort(true);
  $pk = $pub($k); $jw = [];
  $jwt = function ($aud) use ($k, $b64, &$jw) {
    if (isset($jw[$aud])) return $jw[$aud];
    $in = $b64('{"typ":"JWT","alg":"ES256"}') . '.' . $b64(json_encode(['aud' => $aud, 'exp' => time() + 43200, 'sub' => 'https://guiadesantarita.com/']));
    if (!openssl_sign($in, $der, $k, OPENSSL_ALGO_SHA256)) return '';
    // assinatura DER -> 64 bytes (r||s)
    $p = 2; if (ord($der[1]) & 0x80) $p += ord($der[1]) & 0x7f;
    $rl = ord($der[$p + 1]); $rr = substr($der, $p + 2, $rl); $p += 2 + $rl; $sl = ord($der[$p + 1]); $ss = substr($der, $p + 2, $sl);
    $raw = str_pad(ltrim($rr, "\0"), 32, "\0", STR_PAD_LEFT) . str_pad(ltrim($ss, "\0"), 32, "\0", STR_PAD_LEFT);
    return $jw[$aud] = $in . '.' . $b64($raw);
  };
  $subs = $jread($FS); $sent = 0; $gone = []; $fail = 0;
  foreach (array_chunk($subs, 100, true) as $grp) {
    $mh = curl_multi_init(); $hs = [];
    foreach ($grp as $id => $s) {
      $ep = $s[0]; $pu = parse_url($ep); $aud = $pu['scheme'] . '://' . $pu['host'];
      $ch = curl_init($ep);
      curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_POST => true, CURLOPT_POSTFIELDS => '',
        CURLOPT_HTTPHEADER => ['TTL: 86400', 'Urgency: normal', 'Content-Length: 0', 'Authorization: vapid t=' . $jwt($aud) . ', k=' . $pk]]);
      curl_multi_add_handle($mh, $ch); $hs[$id] = $ch;
    }
    do { $st = curl_multi_exec($mh, $run); if ($run) curl_multi_select($mh, 1); } while ($run && $st === CURLM_OK);
    foreach ($hs as $id => $ch) { $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); if ($code >= 200 && $code < 300) $sent++; elseif ($code === 404 || $code === 410) $gone[] = $id; else $fail++; curl_multi_remove_handle($mh, $ch); curl_close($ch); }
    curl_multi_close($mh);
  }
  if ($gone) { $h = @fopen($FS, 'c+'); if ($h && flock($h, LOCK_EX)) { $d = json_decode((string)stream_get_contents($h), true) ?: []; foreach ($gone as $id) unset($d[$id]); ftruncate($h, 0); rewind($h); fwrite($h, json_encode($d, JSON_UNESCAPED_SLASHES)); fflush($h); flock($h, LOCK_UN); fclose($h); } }
  $l['n'] = $sent; $l['f'] = $fail; @file_put_contents($FL, json_encode($l, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
  echo json_encode(['ok' => true, 'sent' => $sent, 'gone' => count($gone), 'fail' => $fail, 'n' => count($subs) - count($gone)]); exit;
}
echo '{"ok":false}';
