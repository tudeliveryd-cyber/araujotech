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
  'eve' => ['rel', 'cult', 'cong', 'ben', 'camp', 'soc', 'dep', 'cul', 'neg', 'inf', 'com', 'empr', 'pal', 'otr'], // 05/12 (Eventos, etapa 1): tipos novos
  'con' => ['carona', 'grupo', 'network', 'parceiro'],
];
// 05/12 (Eventos, etapa 1): próxima data de um evento (um dia, vários dias seguidos ou repetido toda semana/todo mês até uma data).
// Uma publicação só: a página e as listas mostram a próxima data; depois da última, a publicação vence sozinha.
function cx_ev_next($ex, $day) {
  $d = (string)($ex['data'] ?? ''); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return '';
  $df = (string)($ex['df'] ?? '');
  if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $df) && $df > $d) return $d >= $day ? $d : ($df >= $day ? $day : $df);
  if (preg_match('/^([wm]):(\d{4}-\d{2}-\d{2})$/', (string)($ex['rec'] ?? ''), $m) && $d < $day) {
    $t = new DateTime($d . ' 12:00:00'); $n = 0;
    while ($t->format('Y-m-d') < $day && $n++ < 400) $t->modify($m[1] === 'w' ? '+1 week' : '+1 month');
    $x = $t->format('Y-m-d'); return $x <= $m[2] ? $x : $m[2];
  }
  return $d;
}
// 05/12 (Eventos, etapa 2): endereço da página do evento /conecta/eventos/<nome>-<código>. O código vem do id (não muda se o nome for corrigido).
function cx_slug($t) {
  $t = class_exists('Normalizer') ? Normalizer::normalize((string)$t, Normalizer::FORM_D) : (string)$t;
  $t = mb_strtolower(preg_replace('/\p{Mn}+/u', '', $t));
  return substr(trim(preg_replace('/[^a-z0-9]+/', '-', $t), '-'), 0, 60) ?: 'evento';
}
function cx_ev_code($id) { return substr(md5((string)$id), 0, 8); }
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
const CX_DEN_MIN = 3; // denúncias de aparelhos diferentes que escondem a publicação até a Guía revisar
function cx_den_file() { return getenv('CX_DEN_FILE') ?: __DIR__ . '/datos/cx-den.json'; }
function cx_den_all() { // {id: [hora de cada aparelho que denunciou]}. As denúncias chegam só em araujotechsistemas.com; os outros servidores perguntam lá.
  $f = cx_den_file();
  if (is_file($f)) { $d = json_decode((string)@file_get_contents($f), true); return is_array($d) ? array_map(function ($l) { return array_values((array)$l); }, $d) : []; }
  $cache = sys_get_temp_dir() . '/at_cxden1.json';
  if (is_file($cache) && time() - filemtime($cache) < 120) { $d = json_decode((string)@file_get_contents($cache), true); if (is_array($d)) return $d; }
  $r = function_exists('at_get') ? at_get((getenv('CX_DEN_BASE') ?: 'https://araujotechsistemas.com') . '/sitio/conecta.php?den=1') : null;
  $d = $r === null ? null : json_decode($r, true);
  if (!is_array($d) || !isset($d['den']) || !is_array($d['den'])) { if (is_file($cache)) { @touch($cache); $d = json_decode((string)@file_get_contents($cache), true); return is_array($d) ? $d : []; } return []; }
  @file_put_contents($cache, json_encode($d['den'])); return $d['den'];
}
function cx_den_hidden($id, $nota, $den) { // escondida: CX_DEN_MIN denúncias depois da última revisão da Guía (nota "rev:<hora>")
  $rev = preg_match('/^rev:(\S+)/', (string)$nota, $m) ? $m[1] : '';
  $n = 0; foreach ((array)($den[$id] ?? []) as $t) if ((string)$t > $rev) $n++;
  return $n >= CX_DEN_MIN;
}
function cx_den_add($id) { // guarda só um código do aparelho (sem endereço) e a hora; um voto por aparelho e publicação
  $f = cx_den_file(); $h = @fopen($f, 'c+'); if (!$h) return false;
  $k = substr(md5(($_SERVER['REMOTE_ADDR'] ?? '') . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? '') . '|' . $id), 0, 12);
  if (flock($h, LOCK_EX)) {
    $d = json_decode((string)stream_get_contents($h), true); if (!is_array($d)) $d = [];
    $old = gmdate('Y-m-d\TH:i:s', time() - 90 * 86400);
    foreach ($d as $p => $l) { $d[$p] = array_filter((array)$l, function ($t) use ($old) { return (string)$t > $old; }); if (!$d[$p]) unset($d[$p]); }
    if (count($d) < 3000 || isset($d[$id])) { $d[$id] = (array)($d[$id] ?? []); if (count($d[$id]) < 50) $d[$id][$k] = gmdate('Y-m-d\TH:i:s\Z'); }
    ftruncate($h, 0); rewind($h); fwrite($h, json_encode($d)); fflush($h); flock($h, LOCK_UN);
  }
  fclose($h); @unlink(sys_get_temp_dir() . '/at_cxpub2.json'); return true;
}
function cx_pubs() {
  $cache = sys_get_temp_dir() . '/at_cxpub2.json';
  if (is_file($cache) && time() - filemtime($cache) < 120) { $d = json_decode((string)@file_get_contents($cache), true); if (is_array($d)) return $d; }
  $rows = guia_fsq('cpub', 500);
  if ($rows === null) { if (is_file($cache)) { $d = json_decode((string)@file_get_contents($cache), true); if (is_array($d)) { @touch($cache); return $d; } } return []; }
  $day = cx_today(); $out = []; $den = cx_den_all();
  foreach ($rows as $x) {
    $id = (string)$x['_id']; if (!preg_match('/^[A-Za-z0-9]{6,40}_\d{1,2}$/', $id)) continue;
    $c = (string)($x['c'] ?? ''); if (!in_array($c, CX_CATS, true)) continue;
    if (cx_den_hidden($id, $x['nota'] ?? '', $den)) continue; // muitas denúncias: fora do ar até a Guía revisar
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
    if ($c === 'eve') { // logotipo do organizador = última foto (x.lg = '1'), fora da galeria; próxima data em nx
      $nf = (int)($x['nf'] ?? 0); $lg = '';
      if (($ex['lg'] ?? '') === '1' && $o['ph'] && strpos((string)end($o['ph']), '&k=' . ($nf - 1) . '&') !== false) $lg = array_pop($o['ph']);
      unset($ex['lg']); $o['x'] = (object)$ex; $o['lg'] = $lg; $o['nx'] = cx_ev_next($ex, $day); $o['sl'] = cx_slug($o['t']) . '-' . cx_ev_code($id);
    }
    if (strpos($id, 'gsr') === 0) $o['np'] = 1; // criada pela Central (envio sem conta ou evento novo): não há perfil de pessoa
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
