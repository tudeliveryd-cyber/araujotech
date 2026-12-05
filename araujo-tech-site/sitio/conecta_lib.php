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

// 05/12 (pedido do usuário): cada publicação do Conecta aparece no idioma escolhido (ES ou PT), mesmo que tenha sido escrita no outro.
// A tradução é automática (uma vez por texto, guardada em sitio/datos/cx-tr.json em araujotechsistemas.com) e a Guía pode corrigir na Central.
// Chaves iguais às da página do Conecta: c:<cpub>, v:<vaga antiga>, a:<aviso/clasificado antigo>, e:<evento da agenda antiga>.
const CX_TR_X = ['local', 'val', 'sal', 'prof', 'exp', 'disp', 'inst', 'quando', 'animal', 'dest', 'dia', 'int', 'freq', 'ent']; // campos extras com texto livre (o nome de quem organiza fica como foi escrito)
function cx_tr_file() { return getenv('CX_TR_FILE') ?: __DIR__ . '/datos/cx-tr.json'; }
function cx_tr_main() { // o servidor que traduz e guarda (araujotechsistemas.com); os outros perguntam lá
  if (getenv('CX_TR_FILE')) return true;
  return !preg_match('/(^|\.)guiadesantarita\.com$/i', (string)($_SERVER['HTTP_HOST'] ?? '')) && is_dir(__DIR__ . '/datos');
}
function cx_tr_fields_pub($x) { // textos de uma publicação do cpub (formato de cx_pubs)
  $f = ['t' => $x['t'] ?? '', 'd' => $x['d'] ?? '', 'pr' => $x['pr'] ?? '', 'z' => $x['z'] ?? ''];
  foreach (CX_TR_X as $k) { $v = ((array)($x['x'] ?? []))[$k] ?? ''; if ($v !== '') $f['x.' . $k] = $v; }
  return array_filter(array_map(function ($v) { return trim((string)$v); }, $f), function ($v) { return $v !== '' && preg_match('/\pL{2}/u', $v); });
}
function cx_tr_src() { // tudo o que aparece no Conecta, com os textos que podem ser traduzidos
  $o = [];
  foreach (cx_pubs() as $x) if ($f = cx_tr_fields_pub($x)) $o['c:' . $x['id']] = $f;
  $keep = function ($f) { return array_filter(array_map(function ($v) { return trim((string)$v); }, $f), function ($v) { return $v !== '' && preg_match('/\pL{2}/u', $v); }); };
  if (function_exists('guia_jobs')) foreach ((array)guia_jobs(false) as $j) if ($f = $keep(['t' => $j['t'] ?? '', 'd' => $j['d'] ?? '', 'r' => $j['r'] ?? '', 'sal' => $j['sal'] ?? ''])) $o['v:' . $j['id']] = $f;
  if (function_exists('guia_pub')) { $g = guia_pub();
    foreach ((array)($g['clas'] ?? []) as $c) if ($f = $keep(['t' => $c['t'] ?? '', 'd' => $c['d'] ?? '', 'pr' => $c['pr'] ?? '', 'z' => $c['z'] ?? ''])) $o['a:' . $c['id']] = $f;
    foreach ((array)($g['ev'] ?? []) as $e) if ($f = $keep(['t' => $e['t'] ?? '', 'l' => $e['l'] ?? ''])) $o['e:' . $e['id']] = $f;
  }
  return $o;
}
// tradutor automático: vários textos de uma vez; devolve [[tradução, idioma detectado], ...] ou null se falhar
function cx_gt(array $texts, $tl) {
  if (!$texts) return [];
  if (!function_exists('curl_init')) return null;
  $body = implode('&', array_map(function ($t) { return 'q=' . rawurlencode($t); }, $texts));
  $c = curl_init((getenv('CX_GT_BASE') ?: 'https://translate.googleapis.com') . '/translate_a/t?client=gtx&sl=auto&tl=' . $tl . '&format=text');
  curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body,
    CURLOPT_HTTPHEADER => ['Content-Type: application/x-www-form-urlencoded;charset=utf-8'], CURLOPT_USERAGENT => 'Mozilla/5.0']);
  $r = curl_exec($c); $code = curl_getinfo($c, CURLINFO_HTTP_CODE); curl_close($c);
  $j = ($r !== false && $code === 200) ? json_decode((string)$r, true) : null;
  if (!is_array($j)) return null;
  if (count($texts) === 1 && isset($j[0]) && is_string($j[0])) $j = [$j]; // um texto só às vezes volta sem a lista de fora
  if (count($j) !== count($texts)) return null;
  $o = [];
  foreach ($j as $i => $p) {
    $tr = is_array($p) ? (string)($p[0] ?? '') : (string)$p; $lg = is_array($p) ? strtolower((string)($p[1] ?? '')) : '';
    if (trim($tr) === '' || mb_strlen($tr) > mb_strlen($texts[$i]) * 2 + 60) return null;
    $o[] = [$tr, $lg];
  }
  return $o;
}
// traduz o que falta (com limite de tempo por visita) e devolve {chave: {es: {campo: texto}, pt: {...}}}
function cx_tr_build($force = '') {
  $file = cx_tr_file(); $h = @fopen($file, 'c+'); if (!$h) return [];
  $lock = flock($h, LOCK_EX | LOCK_NB); // outra visita já está traduzindo: usa o que já existe
  $d = json_decode((string)stream_get_contents($h), true); if (!is_array($d)) $d = [];
  $src = cx_tr_src(); $mud = false;
  if ($lock) {
    $stop = sys_get_temp_dir() . '/at_cxgt_off'; $t0 = microtime(true);
    $todo = [];
    foreach ($src as $k => $f) {
      $hs = substr(md5(json_encode($f, JSON_UNESCAPED_UNICODE)), 0, 12);
      if (isset($d[$k]) && ($d[$k]['h'] ?? '') === $hs && $k !== $force) continue;
      if (isset($d[$k]) && ($d[$k]['h'] ?? '') === $hs && $k === $force) unset($d[$k]['m']); // "traduzir de novo" na Central
      $todo[$k] = [$f, $hs];
    }
    if ($todo && !(is_file($stop) && time() - filemtime($stop) < 600)) {
      $chunks = []; $cur = []; $len = 0; // vários textos por pedido (até ~4.000 letras)
      foreach ($todo as $k => $v) { $n = array_sum(array_map('mb_strlen', $v[0])); if ($cur && $len + $n > 4000) { $chunks[] = $cur; $cur = []; $len = 0; } $cur[$k] = $v; $len += $n; }
      if ($cur) $chunks[] = $cur;
      foreach ($chunks as $ch) {
        if (microtime(true) - $t0 > 7) break;
        $flat = []; foreach ($ch as $k => $v) foreach ($v[0] as $fk => $tx) $flat[] = [$k, $fk, $tx];
        $res = [];
        foreach (['es', 'pt'] as $tl) { $r = cx_gt(array_column($flat, 2), $tl); if ($r === null) { @touch($stop); break 2; } $res[$tl] = $r; }
        $new = [];
        foreach ($flat as $i => $z) { [$k, $fk, $tx] = $z;
          foreach (['es', 'pt'] as $tl) { [$tr, $lg] = $res[$tl][$i]; $same = $lg === $tl || ($tl === 'pt' && strpos($lg, 'pt') === 0); $new[$k][$tl][$fk] = $same ? $tx : $tr; }
          if ($fk === 't' || !isset($new[$k]['src'])) $new[$k]['src'] = $res['es'][$i][1];
        }
        foreach ($ch as $k => $v) {
          $old = $d[$k] ?? []; $m = ($old['h'] ?? '') === $v[1] ? ($old['m'] ?? null) : null; // correção da Central vale enquanto o texto original não muda
          $d[$k] = array_filter(['h' => $v[1], 'src' => (string)($new[$k]['src'] ?? ''), 'es' => $new[$k]['es'] ?? [], 'pt' => $new[$k]['pt'] ?? [], 'm' => $m, 'at' => gmdate('Y-m-d')], function ($x) { return $x !== null; });
          $mud = true;
        }
      }
    }
    $lim = gmdate('Y-m-d', time() - 60 * 86400); // some depois de 60 dias fora do ar
    foreach ($d as $k => $v) if (!isset($src[$k]) && (string)($v['at'] ?? '') < $lim) { unset($d[$k]); $mud = true; }
    if ($mud) { ftruncate($h, 0); rewind($h); fwrite($h, json_encode($d, JSON_UNESCAPED_UNICODE)); fflush($h); }
    flock($h, LOCK_UN);
  }
  fclose($h);
  $out = [];
  foreach ($src as $k => $f) { $v = $d[$k] ?? null; if (!$v) continue;
    $o = ['src' => (string)($v['src'] ?? '')];
    foreach (['es', 'pt'] as $tl) { $m = (array)(($v['m'] ?? [])[$tl] ?? []); $row = [];
      foreach ($f as $fk => $tx) { $val = (string)($m[$fk] ?? ($v[$tl][$fk] ?? '')); if ($val !== '' && $val !== $tx) $row[$fk] = $val; } // só o que muda
      if ($row) $o[$tl] = $row; }
    if (!empty($v['m'])) $o['m'] = 1;
    if (isset($o['es']) || isset($o['pt']) || isset($o['m'])) $out[$k] = $o;
  }
  return $out;
}
// correção feita pela Guía na Central (só textos que existem na publicação)
function cx_tr_save($k, $m) {
  $src = cx_tr_src(); if (!isset($src[$k])) return false;
  $file = cx_tr_file(); $h = @fopen($file, 'c+'); if (!$h || !flock($h, LOCK_EX)) return false;
  $d = json_decode((string)stream_get_contents($h), true); if (!is_array($d)) $d = [];
  $hs = substr(md5(json_encode($src[$k], JSON_UNESCAPED_UNICODE)), 0, 12);
  $row = $d[$k] ?? ['h' => $hs, 'src' => '', 'es' => [], 'pt' => [], 'at' => gmdate('Y-m-d')];
  if (($row['h'] ?? '') !== $hs) $row = ['h' => $hs, 'src' => '', 'es' => [], 'pt' => [], 'at' => gmdate('Y-m-d')];
  $mm = [];
  foreach (['es', 'pt'] as $tl) foreach ((array)($m[$tl] ?? []) as $fk => $v) {
    if (!isset($src[$k][$fk])) continue; $v = trim((string)$v); if ($v === '') continue;
    $mm[$tl][$fk] = mb_substr($v, 0, $fk === 'd' ? 1500 : ($fk === 't' ? 90 : 160));
  }
  if ($mm) $row['m'] = $mm; else unset($row['m']);
  $d[$k] = $row; ftruncate($h, 0); rewind($h); fwrite($h, json_encode($d, JSON_UNESCAPED_UNICODE)); fflush($h); flock($h, LOCK_UN); fclose($h);
  @unlink(sys_get_temp_dir() . '/at_cxtr1.json');
  return true;
}
function cx_tr_all() { // as traduções no servidor que guarda; nos outros, pergunta lá (guardado por 2 min)
  static $mem = null; if ($mem !== null) return $mem;
  $cache = sys_get_temp_dir() . '/at_cxtr1.json';
  if (is_file($cache) && time() - filemtime($cache) < 120) { $x = json_decode((string)@file_get_contents($cache), true); if (is_array($x)) return $mem = $x; }
  if (cx_tr_main()) { $mem = cx_tr_build(); @file_put_contents($cache, json_encode($mem, JSON_UNESCAPED_UNICODE)); return $mem; }
  $r = function_exists('at_get') ? at_get((getenv('CX_DEN_BASE') ?: 'https://araujotechsistemas.com') . '/sitio/conecta.php?tr=1') : null;
  $x = $r === null ? null : json_decode($r, true);
  if (!is_array($x) || !isset($x['tr']) || !is_array($x['tr'])) { if (is_file($cache)) { @touch($cache); $x = json_decode((string)@file_get_contents($cache), true); return $mem = (is_array($x) ? $x : []); } return $mem = []; }
  @file_put_contents($cache, json_encode($x['tr'], JSON_UNESCAPED_UNICODE)); return $mem = $x['tr'];
}
// uma publicação do cpub (formato de cx_pubs) com os textos no idioma pedido
function cx_tr_pub($x, $lang) {
  $v = (cx_tr_all()['c:' . ($x['id'] ?? '')] ?? [])[$lang] ?? null; if (!$v) return $x;
  $ex = (array)($x['x'] ?? []);
  foreach ($v as $fk => $tx) { if (strpos($fk, 'x.') === 0) $ex[substr($fk, 2)] = $tx; elseif (in_array($fk, ['t', 'd', 'pr', 'z'], true)) $x[$fk] = $tx; }
  $x['x'] = (object)$ex; return $x;
}
