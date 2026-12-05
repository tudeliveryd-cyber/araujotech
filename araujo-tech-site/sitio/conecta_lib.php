<?php
// Conecta Santa Rita (divisão da Guía): publicações aprovadas (cpub, st = 'ok') e as fotos delas (cfoto/<id>).
// Só leitura pública do Firestore, com cache no servidor. Precisa de prods_lib.php e guia_lib.php antes.
const CX_CATS = ['emp', 'opo', 'com', 'cla', 'eve', 'con'];
// tipos de cada categoria (os mesmos do formulário em /cuenta/conecta/)
const CX_SUB = [
  'emp' => ['vaga', 'procuro'],
  'opo' => ['curso', 'bolsa', 'volunt', 'negocio'],
  'com' => ['aviso', 'perd', 'enc', 'doacao', 'campanha', 'adocao'],
  'cla' => ['venda', 'compra', 'aluguel', 'imovel', 'veiculo', 'servico'],
  'eve' => ['rel', 'dep', 'cul', 'neg', 'inf', 'otr'],
  'con' => ['carona', 'grupo', 'network', 'parceiro'],
];
function cx_today() { return (new DateTime('now', new DateTimeZone('America/Asuncion')))->format('Y-m-d'); }
function cx_photos($pid, $nf) { // baixa as fotos uma vez (só de publicação aprovada) e devolve os endereços com versão
  if ($nf < 1 || !function_exists('at_get')) return [];
  $r = at_get((getenv('GUIA_FS_BASE') ?: 'https://firestore.googleapis.com') . '/v1/projects/araujotech-catalogos/databases/(default)/documents/cfoto/' . $pid . '?key=' . AT_KEY);
  if ($r === null) return [];
  $f = (array)(guia_fv(['mapValue' => ['fields' => (array)(json_decode($r, true)['fields'] ?? [])]])['f'] ?? []);
  $o = [];
  foreach (array_slice(array_values($f), 0, 3) as $i => $v) {
    if (!is_string($v) || !preg_match('#^data:image/jpeg;base64,(.+)$#s', $v, $m)) continue;
    $h = substr(md5($v), 0, 10); $file = sys_get_temp_dir() . '/at_cxf_' . $pid . '_' . $i . '_' . $h . '.jpg';
    if (!is_file($file)) { $bin = base64_decode($m[1]); if ($bin) @file_put_contents($file, $bin); }
    if (is_file($file)) $o[] = '/sitio/conecta.php?f=' . $pid . '&k=' . $i . '&v=' . $h;
  }
  return $o;
}
function cx_pubs() {
  $cache = sys_get_temp_dir() . '/at_cxpub1.json';
  if (is_file($cache) && time() - filemtime($cache) < 120) { $d = json_decode((string)@file_get_contents($cache), true); if (is_array($d)) return $d; }
  $rows = guia_fsq('cpub', 500);
  if ($rows === null) { if (is_file($cache)) { $d = json_decode((string)@file_get_contents($cache), true); if (is_array($d)) { @touch($cache); return $d; } } return []; }
  $day = cx_today(); $out = [];
  foreach ($rows as $x) {
    $id = (string)$x['_id']; if (!preg_match('/^[A-Za-z0-9]{6,40}_\d{1,2}$/', $id)) continue;
    $c = (string)($x['c'] ?? ''); if (!in_array($c, CX_CATS, true)) continue;
    $u = (string)($x['until'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $u) || $u < $day) continue; // vencida: some sozinha
    $t = trim((string)($x['t'] ?? '')); $wa = preg_replace('/\D/', '', (string)($x['wa'] ?? '')); if (mb_strlen($t) < 3 || strlen($wa) < 8) continue;
    $s = (string)($x['s'] ?? ''); if (!in_array($s, CX_SUB[$c], true)) $s = '';
    $ex = []; foreach ((array)($x['x'] ?? []) as $k => $v) { if (!preg_match('/^[a-z]{1,8}$/', (string)$k) || !is_scalar($v)) continue; $v = mb_substr(trim((string)$v), 0, 160); if ($v !== '') $ex[$k] = $v; }
    if (isset($ex['url']) && !preg_match('#^https://[^\s"\'<>]+$#i', $ex['url'])) unset($ex['url']);
    $o = ['id' => $id, 'c' => $c, 's' => $s, 't' => mb_substr($t, 0, 90), 'd' => mb_substr(trim((string)($x['d'] ?? '')), 0, 1500), 'wa' => $wa, 'tv' => !empty($x['tv']),
      'z' => mb_substr(trim((string)($x['z'] ?? '')), 0, 60), 'pr' => mb_substr(trim((string)($x['pr'] ?? '')), 0, 40), 'x' => (object)$ex, 'until' => $u,
      'top' => (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($x['top'] ?? '')) && $x['top'] >= $day) ? 1 : 0,
      'at' => substr((string)($x['at'] ?? ''), 0, 10), 'u' => explode('_', $id)[0], 'nm' => mb_substr(trim((string)($x['nm'] ?? '')), 0, 60),
      'ph' => cx_photos($id, (int)($x['nf'] ?? 0))];
    $out[] = $o;
  }
  usort($out, function ($a, $b) { return ($b['top'] <=> $a['top']) ?: strcmp($b['at'], $a['at']); }); // destaque primeiro, depois a mais nova
  @file_put_contents($cache, json_encode($out, JSON_UNESCAPED_UNICODE));
  return $out;
}
function cx_perfil($uid) { // perfil público (nome, bairro, apresentação, foto) + publicações no ar
  if (!preg_match('/^[A-Za-z0-9]{6,40}$/', $uid)) return null;
  $r = at_get((getenv('GUIA_FS_BASE') ?: 'https://firestore.googleapis.com') . '/v1/projects/araujotech-catalogos/databases/(default)/documents/cperfil/' . $uid . '?key=' . AT_KEY);
  $p = $r === null ? [] : (array)guia_fv(['mapValue' => ['fields' => (array)(json_decode($r, true)['fields'] ?? [])]]);
  $items = array_values(array_filter(cx_pubs(), function ($x) use ($uid) { return $x['u'] === $uid; }));
  if (!$p && !$items) return null;
  $ph = '';
  if (preg_match('#^data:image/jpeg;base64,(.+)$#s', (string)($p['ph'] ?? ''), $m)) { $h = substr(md5($p['ph']), 0, 10); $file = sys_get_temp_dir() . '/at_cxp_' . $uid . '_' . $h . '.jpg'; if (!is_file($file)) { $bin = base64_decode($m[1]); if ($bin) @file_put_contents($file, $bin); } if (is_file($file)) $ph = '/sitio/conecta.php?p=' . $uid . '&v=' . $h; }
  return ['u' => $uid, 'n' => mb_substr(trim((string)($p['n'] ?? ($items[0]['nm'] ?? ''))), 0, 40), 'z' => mb_substr(trim((string)($p['z'] ?? '')), 0, 60), 'b' => mb_substr(trim((string)($p['b'] ?? '')), 0, 300), 'ph' => $ph, 'items' => $items];
}
