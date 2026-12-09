<?php
@ini_set('display_errors', '0'); error_reporting(0);
// 08/12: CENTRAL DO VENDEDOR (guiadesantarita.com/equipe). Área privada da equipe comercial da Guia + Conecta.
// - Cada pessoa entra com usuário e senha próprios (password_hash). Papel 'admin' vê e controla tudo; 'vend' só vê os próprios
//   clientes, compromissos e atendimentos (o filtro é feito AQUI no servidor, não no navegador).
// - Primeiro acesso: com a equipe ainda vazia, a senha da equipe (sha256 em $H; a senha não está no repositório) entra como
//   administrador e cria o usuário "admin" com essa mesma senha.
// - Dados: arquivo JSON protegido (começa com "<?php exit;") em /sitio/datos/vend/, fora do deploy (o FTP não apaga nem
//   sobrescreve). Sessão por cookie aleatório HttpOnly (30 dias). Limite de 8 logins errados por 15 min por IP.
// - Conteúdo de venda com preços: criptografado em /img/guia/divulgacao/equipe.enc.json (tools/equipe_cripto.py). A chave
//   fica só no servidor (guardada no primeiro acesso do admin) e vai para quem estiver logado.
$H = 'ebb17c1889a1d8cfab321f9e34a02616aaa01db636d3fb03bbab11e6c9a04074';
header('X-Robots-Tag: noindex, nofollow'); header('Cache-Control: private, no-store'); header('Referrer-Policy: no-referrer'); header('X-Frame-Options: DENY'); header('X-Content-Type-Options: nosniff');
$DIR = rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? dirname(__DIR__)), '/') . '/sitio/datos/vend';
if (!is_dir($DIR)) { @mkdir($DIR, 0750, true); }
if (!is_file($DIR . '/.htaccess')) { @file_put_contents($DIR . '/.htaccess', "Require all denied\nDeny from all\n"); @file_put_contents($DIR . '/index.html', ''); }
$DB = $DIR . '/central.php';
function db_read($f) { $t = @file_get_contents($f); if (!is_string($t) || $t === '') return null; $i = strpos($t, "\n"); $j = json_decode(substr($t, $i + 1), true); return is_array($j) ? $j : null; }
function db_blank() { return ['v' => 1, 'k' => '', 'users' => [], 'sess' => [], 'cli' => [], 'cmp' => [], 'atd' => [], 'mat' => [], 'hid' => [], 'seq' => 0]; }
// lê, altera e grava com trava (vários vendedores ao mesmo tempo)
function db_tx($f, $fn) { $h = @fopen($f, 'c+'); if (!$h) return [null, 'disco']; flock($h, LOCK_EX); $t = stream_get_contents($h); $i = strpos((string)$t, "\n");
  $d = ($t !== '' && $i !== false) ? json_decode(substr($t, $i + 1), true) : null; if (!is_array($d)) $d = db_blank();
  $r = $fn($d); ftruncate($h, 0); rewind($h); fwrite($h, "<?php exit; ?>\n" . json_encode($d, JSON_UNESCAPED_UNICODE)); fflush($h); flock($h, LOCK_UN); fclose($h); return [$d, $r]; }
function uid() { return bin2hex(random_bytes(6)); }
function clean($v, $n = 200) { return mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string)$v)), 0, $n); }
function out($a, $code = 200) { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
function pub_user($u) { return ['id' => $u['id'], 'nome' => $u['nome'], 'login' => $u['login'], 'papel' => $u['papel'], 'ativo' => !empty($u['ativo']), 'meta' => (int)($u['meta'] ?? 0), 'ft' => (int)($u['ft'] ?? 0)]; }
$setc = function ($v, $exp) { setcookie('gsr_vd', $v, ['expires' => $exp, 'path' => '/', 'secure' => true, 'httponly' => true, 'samesite' => 'Strict']); };
$me = function ($d) { $c = (string)($_COOKIE['gsr_vd'] ?? ''); if (!preg_match('/^[a-f0-9]{48}$/', $c)) return null; $s = $d['sess'][hash('sha256', $c)] ?? null;
  if (!$s || $s['exp'] < time()) return null; foreach ($d['users'] as $u) if ($u['id'] === $s['u'] && !empty($u['ativo'])) return $u; return null; };
// foto de perfil: só para quem está logado
if (isset($_GET['foto'])) { $d = db_read($DB) ?: db_blank(); if (!$me($d)) { http_response_code(403); exit; } $f = $DIR . '/f/' . preg_replace('/[^a-f0-9]/', '', (string)$_GET['foto']) . '.jpg';
  if (!is_file($f)) { http_response_code(404); exit; } header('Content-Type: image/jpeg'); header('Cache-Control: private, max-age=2592000'); readfile($f); exit; }
// arquivo de material subido pelo administrador: só para quem está logado
if (isset($_GET['m'])) { $d = db_read($DB) ?: db_blank(); if (!$me($d)) { http_response_code(403); exit; }
  foreach (($d['mat'] ?? []) as $x) if ($x['id'] === (string)$_GET['m'] && is_file($DIR . '/m/' . $x['f'])) {
    header('Content-Type: ' . $x['mime']); header('Cache-Control: private, max-age=604800'); header('X-Content-Type-Options: nosniff');
    if (isset($_GET['dl'])) header('Content-Disposition: attachment; filename="' . preg_replace('/[^a-z0-9._-]/i', '-', $x['dn'] ?? $x['f']) . '"');
    header('Content-Length: ' . filesize($DIR . '/m/' . $x['f'])); readfile($DIR . '/m/' . $x['f']); exit; }
  http_response_code(404); exit; }
if (($_GET['sair'] ?? '') === '1') { $c = (string)($_COOKIE['gsr_vd'] ?? ''); if ($c !== '') db_tx($DB, function (&$d) use ($c) { unset($d['sess'][hash('sha256', $c)]); }); $setc('', time() - 3600); header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'), true, 302); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (($_SERVER['HTTP_X_EQ'] ?? '') !== '1') out(['ok' => 0, 'e' => 'origem'], 403); // só a própria página (cabeçalho próprio + cookie SameSite=Strict)
  $in = stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'multipart/') === 0 ? $_POST : json_decode((string)file_get_contents('php://input'), true); if (!is_array($in)) $in = []; $a = (string)($in['a'] ?? '');
  if ($a === 'login') {
    $ip = preg_replace('/[^0-9a-f:.]/i', '', (string)($_SERVER['REMOTE_ADDR'] ?? 'x')); $rf = $DIR . '/rl_' . md5($ip) . '.php'; $now = time();
    $rl = db_read($rf) ?: []; $rl = array_values(array_filter($rl, function ($t) use ($now) { return $t > $now - 900; }));
    if (count($rl) >= 8) out(['ok' => 0, 'e' => 'tentativas'], 429);
    $lg = strtolower(clean($in['u'] ?? '', 40)); $pw = (string)($in['p'] ?? '');
    $tok = bin2hex(random_bytes(24)); $exp = $now + 30 * 86400;
    [$d, $res] = db_tx($DB, function (&$d) use ($lg, $pw, $H, $tok, $exp, $now) {
      foreach ($d['sess'] as $k => $s) if ($s['exp'] < $now) unset($d['sess'][$k]);
      $u = null;
      if (!$d['users'] && $pw !== '' && hash_equals($H, hash('sha256', $pw))) { // primeiro acesso: cria o administrador
        $u = ['id' => uid(), 'nome' => 'Administrador', 'login' => 'admin', 'h' => password_hash($pw, PASSWORD_DEFAULT), 'papel' => 'admin', 'ativo' => 1, 'cr' => date('c')]; $d['users'][] = $u; $d['k'] = $pw;
      } else foreach ($d['users'] as $x) if ($x['login'] === $lg && !empty($x['ativo']) && password_verify($pw, $x['h'])) { $u = $x; break; }
      if (!$u) return 0;
      if ($d['k'] === '' && $pw !== '' && hash_equals($H, hash('sha256', $pw))) $d['k'] = $pw;
      $d['sess'][hash('sha256', $tok)] = ['u' => $u['id'], 'exp' => $exp]; return 1; });
    if ($res === 1) { $setc($tok, $exp); @unlink($rf); out(['ok' => 1]); }
    $rl[] = $now; @file_put_contents($rf, "<?php exit; ?>\n" . json_encode($rl)); usleep(400000); out(['ok' => 0, 'e' => $res === 'disco' ? 'disco' : 'senha'], 403);
  }
  $d = db_read($DB) ?: db_blank(); $u = $me($d); if (!$u) out(['ok' => 0, 'e' => 'sessao'], 401);
  $adm = $u['papel'] === 'admin';
  $mine = function ($x) use ($u, $adm) { return $adm || ($x['o'] ?? '') === $u['id']; };
  if ($a === 'me') out(['ok' => 1, 'u' => pub_user($u), 'k' => $d['k']]);
  if ($a === 'dados') {
    $f = function ($l) use ($mine) { return array_values(array_filter($l, $mine)); };
    out(['ok' => 1, 'cli' => $f($d['cli']), 'cmp' => $f($d['cmp']), 'atd' => $f($d['atd']), 'users' => $adm ? array_map('pub_user', $d['users']) : [pub_user($u)], 'mat' => array_values(array_filter($d['mat'] ?? [], function ($x) use ($adm) { return $adm || !empty($x['on']); })), 'hid' => $d['hid'] ?? []]);
  }
  $owner = function ($x) use ($u, $adm, $d) { $o = (string)($x['o'] ?? ''); if ($adm && $o !== '') { foreach ($d['users'] as $y) if ($y['id'] === $o) return $o; } return $u['id']; };
  $col = ['cli' => 'cli', 'cmp' => 'cmp', 'atd' => 'atd'];
  if ($a === 'salvar' && isset($col[$in['t'] ?? ''])) {
    $t = $in['t']; $x = is_array($in['x'] ?? null) ? $in['x'] : [];
    $F = ['cli' => ['nome' => 80, 'resp' => 60, 'wa' => 30, 'ramo' => 60, 'end' => 140, 'etapa' => 12, 'plano' => 40, 'valor' => 12, 'prox' => 10, 'notas' => 1500, 'origem' => 30],
          'cmp' => ['cli' => 20, 'tit' => 100, 'data' => 10, 'hora' => 5, 'dur' => 4, 'tipo' => 12, 'local' => 140, 'st' => 12, 'res' => 600],
          'atd' => ['cli' => 20, 'data' => 10, 'tipo' => 12, 'resumo' => 1500, 'res' => 20, 'cmp' => 20]][$t];
    $y = []; foreach ($F as $k => $n) $y[$k] = clean($x[$k] ?? '', $n);
    if ($t === 'cli' && $y['nome'] === '') out(['ok' => 0, 'e' => 'Informe o nome do cliente'], 400);
    if ($t === 'cmp' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $y['data']) || $y['tit'] === '')) out(['ok' => 0, 'e' => 'Informe título e data'], 400);
    if ($t === 'atd' && ($y['resumo'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $y['data']))) out(['ok' => 0, 'e' => 'Informe data e resumo'], 400);
    $id = preg_match('/^[a-f0-9]{12}$/', (string)($x['id'] ?? '')) ? $x['id'] : '';
    [$d2, $r] = db_tx($DB, function (&$d) use ($t, $y, $id, $mine, $owner, $x, $u) {
      if ($id !== '') { foreach ($d[$t] as $i => $old) if ($old['id'] === $id) { if (!$mine($old)) return 'proibido'; $y['id'] = $id; $y['o'] = $owner($x + ['o' => $old['o']]); $y['cr'] = $old['cr'] ?? date('c'); $y['at'] = date('c'); $y['por'] = $u['id']; $d[$t][$i] = $y; return $y; } return 'sumiu'; }
      $y['id'] = uid(); $y['o'] = $owner($x); $y['cr'] = $y['at'] = date('c'); $y['por'] = $u['id']; $d[$t][] = $y; return $y; });
    if (!is_array($r)) out(['ok' => 0, 'e' => $r === 'proibido' ? 'Sem permissão' : 'Registro não encontrado'], 403);
    out(['ok' => 1, 'x' => $r]);
  }
  if ($a === 'apagar' && isset($col[$in['t'] ?? ''])) {
    $t = $in['t']; $id = (string)($in['id'] ?? '');
    [$d2, $r] = db_tx($DB, function (&$d) use ($t, $id, $mine) { foreach ($d[$t] as $i => $old) if ($old['id'] === $id) { if (!$mine($old)) return 0; array_splice($d[$t], $i, 1); return 1; } return 0; });
    out(['ok' => $r ? 1 : 0], $r ? 200 : 403);
  }

  // ---------- biblioteca: materiais e campanhas (só o administrador altera) ----------
  if ($a === 'mat_salvar' || $a === 'mat_apagar' || $a === 'ocultar') {
    if (!$adm) out(['ok' => 0, 'e' => 'Só o administrador'], 403);
    if ($a === 'ocultar') { $k = clean($in['k'] ?? '', 60); $on = !empty($in['on']);
      db_tx($DB, function (&$d) use ($k, $on) { $h = $d['hid'] ?? []; $h = array_values(array_diff($h, [$k])); if ($on) $h[] = $k; $d['hid'] = $h; }); out(['ok' => 1]); }
    if ($a === 'mat_apagar') { $id = (string)($in['id'] ?? '');
      [$d2, $r] = db_tx($DB, function (&$d) use ($id, $DIR) { foreach (($d['mat'] ?? []) as $i => $x) if ($x['id'] === $id) { @unlink($DIR . '/m/' . $x['f']); array_splice($d['mat'], $i, 1); return 1; } return 0; }); out(['ok' => $r]); }
    $C = ['tit' => 100, 'c' => 12, 'camp' => 60, 'fm' => 10, 'l' => 2, 'tpt' => 3000, 'tes' => 3000, 'ds' => 200];
    $y = []; foreach ($C as $k => $n) $y[$k] = clean($in[$k] ?? '', $n); $y['on'] = ($in['on'] ?? '1') === '1' ? 1 : 0;
    if ($y['tit'] === '') out(['ok' => 0, 'e' => 'Dê um nome ao material'], 400);
    $id = preg_match('/^[a-f0-9]{12}$/', (string)($in['id'] ?? '')) ? $in['id'] : ''; $fl = null;
    if (!empty($_FILES['arq']) && ($_FILES['arq']['error'] ?? 4) !== 4) {
      $F = $_FILES['arq']; if ($F['error'] !== UPLOAD_ERR_OK) out(['ok' => 0, 'e' => in_array($F['error'], [1, 2]) ? 'Arquivo grande demais para o servidor' : 'Falha no envio do arquivo'], 400);
      if ($F['size'] > 40 * 1048576) out(['ok' => 0, 'e' => 'Arquivo acima de 40 MB'], 400);
      $T = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'application/pdf' => 'pdf', 'video/mp4' => 'mp4', 'video/quicktime' => 'mov'];
      $mime = function_exists('finfo_open') ? finfo_file(finfo_open(FILEINFO_MIME_TYPE), $F['tmp_name']) : (string)$F['type'];
      if (!isset($T[$mime])) out(['ok' => 0, 'e' => 'Tipo de arquivo não aceito (use JPG, PNG, WEBP, PDF ou MP4)'], 400);
      if (!is_dir($DIR . '/m')) @mkdir($DIR . '/m', 0750, true);
      $fn = bin2hex(random_bytes(10)) . '.' . $T[$mime]; if (!move_uploaded_file($F['tmp_name'], $DIR . '/m/' . $fn)) out(['ok' => 0, 'e' => 'Não foi possível guardar o arquivo'], 500);
      $base = preg_replace('/[^a-z0-9]+/', '-', strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $y['tit']) ?: 'material'));
      $fl = ['f' => $fn, 'mime' => $mime, 'sz' => (int)$F['size'], 'dn' => trim($base, '-') . ($y['l'] ? '-' . $y['l'] : '') . '.' . $T[$mime]];
    }
    if ($id === '' && !$fl && $y['tpt'] === '' && $y['tes'] === '') out(['ok' => 0, 'e' => 'Envie um arquivo ou escreva um texto'], 400);
    [$d2, $r] = db_tx($DB, function (&$d) use ($id, $y, $fl, $u, $DIR) { if (!isset($d['mat'])) $d['mat'] = [];
      if ($id !== '') { foreach ($d['mat'] as $i => $x) if ($x['id'] === $id) { if ($fl && !empty($x['f'])) @unlink($DIR . '/m/' . $x['f']); $d['mat'][$i] = array_merge($x, $y, $fl ?: [], ['at' => date('c')]); return $d['mat'][$i]; } return 'Material não encontrado'; }
      $n = array_merge(['id' => uid(), 'f' => '', 'mime' => '', 'sz' => 0], $y, $fl ?: [], ['cr' => date('c'), 'por' => $u['id']]); array_unshift($d['mat'], $n); return $n; });
    if (!is_array($r)) out(['ok' => 0, 'e' => $r], 400);
    out(['ok' => 1, 'x' => $r]);
  }
  if ($a === 'foto') { // foto de perfil (já recortada no celular: JPEG quadrado em base64). Admin pode trocar a de qualquer um.
    $id = (string)($in['id'] ?? $u['id']); if ($id !== $u['id'] && !$adm) out(['ok' => 0, 'e' => 'Sem permissão'], 403);
    $ok = false; foreach ($d['users'] as $y) if ($y['id'] === $id) $ok = true; if (!$ok) out(['ok' => 0, 'e' => 'Usuário não encontrado'], 404);
    if (!is_dir($DIR . '/f')) @mkdir($DIR . '/f', 0750, true); $fn = $DIR . '/f/' . $id . '.jpg'; $ft = 0;
    if (!empty($in['del'])) @unlink($fn);
    else { $b = base64_decode(preg_replace('/^data:image\/jpeg;base64,/', '', (string)($in['img'] ?? '')), true);
      if (!$b || strlen($b) > 1500000 || substr($b, 0, 3) !== "\xFF\xD8\xFF") out(['ok' => 0, 'e' => 'Imagem inválida'], 400);
      if (function_exists('getimagesizefromstring') && !@getimagesizefromstring($b)) out(['ok' => 0, 'e' => 'Imagem inválida'], 400);
      file_put_contents($fn, $b); $ft = time(); }
    [$d2, $r] = db_tx($DB, function (&$d) use ($id, $ft) { foreach ($d['users'] as $i => $y) if ($y['id'] === $id) { $d['users'][$i]['ft'] = $ft; return pub_user($d['users'][$i]); } return 0; });
    out(['ok' => 1, 'x' => $r]);
  }
  if ($a === 'senha') {
    $old = (string)($in['old'] ?? ''); $nw = (string)($in['new'] ?? ''); if (mb_strlen($nw) < 8) out(['ok' => 0, 'e' => 'A senha nova precisa ter 8 caracteres ou mais'], 400);
    [$d2, $r] = db_tx($DB, function (&$d) use ($u, $old, $nw) { foreach ($d['users'] as $i => $x) if ($x['id'] === $u['id']) { if (!password_verify($old, $x['h'])) return 0; $d['users'][$i]['h'] = password_hash($nw, PASSWORD_DEFAULT); return 1; } return 0; });
    out(['ok' => $r ? 1 : 0, 'e' => $r ? '' : 'Senha atual incorreta'], $r ? 200 : 403);
  }
  if ($a === 'usuario') {
    if (!$adm) out(['ok' => 0, 'e' => 'Só o administrador'], 403);
    $x = is_array($in['x'] ?? null) ? $in['x'] : []; $nome = clean($x['nome'] ?? '', 60); $lg = strtolower(preg_replace('/[^a-z0-9._-]/i', '', (string)($x['login'] ?? ''))); $pw = (string)($x['senha'] ?? '');
    $papel = ($x['papel'] ?? '') === 'admin' ? 'admin' : 'vend'; $ativo = !empty($x['ativo']) ? 1 : 0; $meta = max(0, min(999, (int)($x['meta'] ?? 0))); $id = (string)($x['id'] ?? '');
    if ($nome === '' || strlen($lg) < 3) out(['ok' => 0, 'e' => 'Informe nome e usuário (3 letras ou mais)'], 400);
    if ($id === '' && mb_strlen($pw) < 8) out(['ok' => 0, 'e' => 'A senha precisa ter 8 caracteres ou mais'], 400);
    if ($pw !== '' && mb_strlen($pw) < 8) out(['ok' => 0, 'e' => 'A senha precisa ter 8 caracteres ou mais'], 400);
    [$d2, $r] = db_tx($DB, function (&$d) use ($id, $nome, $lg, $pw, $papel, $ativo, $meta, $u) {
      foreach ($d['users'] as $y) if ($y['login'] === $lg && $y['id'] !== $id) return 'Esse usuário já existe';
      if ($id === '') { $n = ['id' => uid(), 'nome' => $nome, 'login' => $lg, 'h' => password_hash($pw, PASSWORD_DEFAULT), 'papel' => $papel, 'ativo' => $ativo, 'meta' => $meta, 'cr' => date('c')]; $d['users'][] = $n; return $n; }
      foreach ($d['users'] as $i => $y) if ($y['id'] === $id) {
        if ($y['id'] === $u['id'] && ($papel !== 'admin' || !$ativo)) return 'Você não pode tirar o seu próprio acesso de administrador';
        $d['users'][$i] = array_merge($y, ['nome' => $nome, 'login' => $lg, 'papel' => $papel, 'ativo' => $ativo, 'meta' => $meta]) + ($pw !== '' ? [] : []);
        if ($pw !== '') $d['users'][$i]['h'] = password_hash($pw, PASSWORD_DEFAULT);
        if (!$ativo || $pw !== '') foreach ($d['sess'] as $k => $s) if ($s['u'] === $id && $id !== $u['id']) unset($d['sess'][$k]); // tira o acesso na hora
        return $d['users'][$i]; }
      return 'Usuário não encontrado'; });
    if (!is_array($r)) out(['ok' => 0, 'e' => $r], 400);
    out(['ok' => 1, 'x' => pub_user($r)]);
  }
  out(['ok' => 0, 'e' => 'acao'], 400);
}
$d0 = db_read($DB) ?: db_blank(); $ok = (bool)$me($d0);
header('Content-Type: text/html; charset=utf-8');
?><!doctype html><html lang="pt"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#24093F">
<title>Central do Vendedor · Guia + Conecta</title>
<link rel="icon" href="/guia/icon-192.png">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Red+Hat+Display:wght@500;700;900&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--p:#7A12C4;--p7:#5B0D94;--p1:#F4ECFB;--p2:#E9DAF7;--night:#1E0838;--y:#FFC21A;--y1:#FFF6DA;--g:#16A34A;--g1:#E8F6EE;--r:#DC2626;--r1:#FDECEC;--o:#C2410C;--o1:#FFF1E6;--b:#2563EB;--b1:#EAF1FE;
 --ink:#16131F;--ink2:#46424F;--muted:#757181;--line:#E8E6ED;--line2:#F1F0F4;--bg:#F6F6F8;--card:#fff;--rad:12px;--sh:0 1px 2px rgba(22,19,31,.05),0 1px 1px rgba(22,19,31,.03);
 --f:"Inter",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;--d:"Red Hat Display",var(--f)}
html,body{background:var(--bg)}body{font-family:var(--f);color:var(--ink);font-size:14.5px;line-height:1.45;padding-bottom:calc(64px + env(safe-area-inset-bottom));-webkit-tap-highlight-color:transparent;-webkit-font-smoothing:antialiased}
button,input,select,textarea{font:inherit;color:inherit}button{cursor:pointer}
svg{flex:none}
/* cabeçalho */
.hd{background:#fff;border-bottom:1px solid var(--line);height:56px;padding:0 14px;position:sticky;top:0;z-index:20;display:flex;align-items:center;gap:10px}
.hd .lgo{height:30px;width:auto}.hd .sep{width:1px;height:24px;background:var(--line)}
.hd .ttl{display:flex;flex-direction:column;line-height:1.15;min-width:0}.hd .ttl b{font-size:13.5px;font-weight:700;color:var(--ink);white-space:nowrap}.hd .ttl small{font-size:11.5px;color:var(--muted);white-space:nowrap}
.hd .sp{flex:1}
.icb{position:relative;width:38px;height:38px;border-radius:10px;border:0;background:none;color:var(--ink2);display:grid;place-items:center}.icb:hover{background:var(--line2)}.icb svg{width:21px;height:21px}
.icb em{position:absolute;top:4px;right:4px;min-width:17px;height:17px;padding:0 4px;border-radius:99px;background:var(--y);color:var(--night);font-style:normal;font-size:10.5px;font-weight:800;display:grid;place-items:center;border:2px solid #fff}
.pf{display:flex;align-items:center;gap:8px;border:0;background:none;padding:3px;border-radius:99px}.pf .pn{font-size:13px;font-weight:600;color:var(--ink2);display:none}
.mi,.av,.hav{border-radius:50%;display:grid;place-items:center;font-weight:700;color:#fff;background:var(--p);overflow:hidden;flex:none}
.mi{width:32px;height:32px;font-size:13px}.av{width:36px;height:36px;font-size:14px}.av.adm{background:var(--night)}.hav{width:44px;height:44px;font-size:17px}
.ph{background:var(--line2)!important}.ph img{width:100%;height:100%;object-fit:cover;display:block}
@media (min-width:640px){.pf .pn{display:block}.hd{padding:0 22px}}
@media (max-width:380px){.hd .ttl small{display:none}.hd .sep{display:none}}
main{max-width:980px;margin:0 auto;padding:18px 16px 24px}
.tab{display:none}.tab.on{display:block}
h2{font-size:20px;font-weight:700;letter-spacing:-.01em;line-height:1.2}h3{font-size:13px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.04em;margin:22px 0 8px}
.sub{color:var(--muted);font-size:13.5px;margin:2px 0 14px}
.ph2{display:flex;align-items:flex-start;gap:12px;margin-bottom:14px}.ph2>div{flex:1;min-width:0}.ph2 .sub{margin-bottom:0}
.sec{display:flex;align-items:center;justify-content:space-between;margin:22px 0 8px}.sec h3{margin:0}.sec a,.sec button{border:0;background:none;color:var(--p);font-size:13px;font-weight:600;text-decoration:none}
.box{background:var(--card);border:1px solid var(--line);border-radius:var(--rad);padding:14px;margin-bottom:10px;box-shadow:var(--sh)}
.row{display:flex;gap:8px;flex-wrap:wrap;margin-top:10px}
.btn{border:1px solid var(--line);border-radius:10px;padding:9px 13px;font-weight:600;font-size:14px;display:inline-flex;align-items:center;justify-content:center;gap:7px;text-decoration:none;background:#fff;color:var(--ink);min-height:40px;line-height:1.2}
.btn:hover{background:var(--line2)}.btn svg{width:17px;height:17px}
.btn.p{background:var(--p);border-color:var(--p);color:#fff}.btn.p:hover{background:var(--p7)}.btn.g{background:var(--g);border-color:var(--g);color:#fff}.btn.y{background:var(--y);border-color:var(--y);color:var(--night)}
.btn.s{padding:6px 10px;font-size:13px;min-height:34px}.btn.f{flex:1}.btn.big{width:100%;margin-top:10px}
.btn.sm{padding:7px 12px;font-size:13.5px;min-height:36px;flex:none}
.note{font-size:12.5px;color:var(--muted);margin-top:8px}.empty{color:var(--muted);text-align:center;padding:20px 12px;font-size:13.5px}
.tag{display:inline-flex;align-items:center;font-size:11.5px;font-weight:600;border-radius:6px;padding:2px 7px;background:var(--line2);color:var(--ink2);white-space:nowrap}.done{background:var(--g1);color:var(--g)}
.chips{display:flex;gap:6px;overflow-x:auto;padding-bottom:2px;scrollbar-width:none;margin-bottom:10px}.chips::-webkit-scrollbar{display:none}
.chips button{flex:none;border:1px solid var(--line);background:#fff;border-radius:99px;padding:6px 12px;font-weight:500;font-size:13px;color:var(--ink2)}
.chips button[aria-pressed=true]{background:var(--ink);color:#fff;border-color:var(--ink)}
.seg{display:inline-flex;gap:2px;background:var(--line2);border-radius:10px;padding:3px;margin-bottom:12px;max-width:100%;overflow-x:auto;scrollbar-width:none}.seg::-webkit-scrollbar{display:none}
.seg button{border:0;background:none;border-radius:8px;padding:6px 11px;font-weight:600;font-size:13px;color:var(--muted);white-space:nowrap}.seg button[aria-pressed=true]{background:#fff;color:var(--ink);box-shadow:0 1px 2px rgba(0,0,0,.08)}
.q{width:100%;border:1px solid var(--line);border-radius:10px;padding:9px 12px;background:#fff;font-size:15px;margin-bottom:10px}.q:focus{outline:2px solid var(--p2);border-color:var(--p)}
.srch{display:flex;align-items:center;gap:8px;background:#fff;border:1px solid var(--line);border-radius:10px;padding:0 12px;margin-bottom:10px}.srch svg{width:18px;height:18px;color:var(--muted)}.srch input{border:0;outline:0;flex:1;padding:10px 0;font-size:15px;background:none}
/* indicadores */
.stats{display:grid;grid-template-columns:repeat(2,1fr);background:#fff;border:1px solid var(--line);border-radius:var(--rad);box-shadow:var(--sh);margin-bottom:10px;overflow:hidden}
.stats button{border:0;background:none;text-align:left;padding:12px 14px;display:flex;flex-direction:column;gap:2px;border-right:1px solid var(--line2);border-bottom:1px solid var(--line2)}
.stats button:nth-child(2n){border-right:0}.stats button:nth-child(n+3){border-bottom:0}.stats button:hover{background:#FBFAFC}
.stats b{font-size:22px;font-weight:700;letter-spacing:-.02em;color:var(--ink);display:flex;align-items:center;gap:6px}.stats small{font-size:12px;color:var(--muted);font-weight:500}.stats i{width:7px;height:7px;border-radius:50%;display:inline-block}
@media (min-width:640px){.stats{grid-template-columns:repeat(4,1fr)}.stats button{border-bottom:0}.stats button:nth-child(2n){border-right:1px solid var(--line2)}.stats button:last-child{border-right:0}}
.greet{display:flex;align-items:center;gap:12px;margin-bottom:14px}.greet h2{font-size:19px}.greet p{color:var(--muted);font-size:13px}
.qa{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:6px}
.qa button{border:1px solid var(--line);background:#fff;border-radius:var(--rad);padding:10px 4px;font-weight:600;font-size:12px;color:var(--ink2);display:flex;flex-direction:column;align-items:center;gap:6px;box-shadow:var(--sh);line-height:1.2;text-align:center}
.qa button span{width:34px;height:34px;border-radius:10px;background:var(--p1);color:var(--p);display:grid;place-items:center}.qa svg{width:18px;height:18px}
.mods{display:grid;grid-template-columns:1fr;gap:8px}@media (min-width:640px){.mods{grid-template-columns:repeat(2,1fr)}}@media (min-width:900px){.mods{grid-template-columns:repeat(3,1fr)}}
.mod{background:#fff;border:1px solid var(--line);border-radius:var(--rad);box-shadow:var(--sh);padding:12px 12px 10px}
.mod header{display:flex;align-items:center;gap:10px;cursor:pointer}.mod header span{width:34px;height:34px;border-radius:10px;background:var(--p1);color:var(--p);display:grid;place-items:center}.mod header svg{width:18px;height:18px}
.mod header b{flex:1;font-size:14.5px;font-weight:700}.mod header em{font-style:normal;font-size:11.5px;font-weight:700;background:var(--y);color:var(--night);border-radius:99px;padding:1px 7px}.mod header .chev{width:16px;height:16px;color:var(--muted)}
.mod nav{display:flex;flex-wrap:wrap;gap:4px 6px;margin-top:9px}.mod nav button{border:0;background:var(--line2);border-radius:7px;padding:5px 9px;font-size:12.5px;font-weight:500;color:var(--ink2)}.mod nav button:hover{background:var(--p1);color:var(--p)}
/* listas */
.ls{padding:0 14px}.it{display:flex;align-items:center;gap:12px;padding:11px 0;border-bottom:1px solid var(--line2);cursor:pointer;min-width:0}.it:last-child{border:0}
.it .tm{width:48px;flex:none}.it .tm b{display:block;font-size:14px;font-weight:700;color:var(--ink)}.it .tm small{display:block;font-size:11px;color:var(--muted);font-weight:600}
.it .bd{flex:1;min-width:0}.it .bd b{display:block;font-size:14px;font-weight:600;line-height:1.3;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.it .bd small{display:block;color:var(--muted);font-size:12.5px;margin-top:1px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.it .bd p{font-size:13px;margin-top:4px;white-space:pre-wrap;overflow-wrap:anywhere;color:var(--ink2)}
.it .ac{display:flex;gap:6px;flex:none;align-items:center}
.it.fz .bd b{color:var(--muted)}.it.cz .bd b{text-decoration:line-through;color:var(--muted)}.it.late .tm b{color:var(--r)}
.ti{width:34px;height:34px;border-radius:9px;display:grid;place-items:center;flex:none}.ti svg{width:17px;height:17px}
.ib{width:34px;height:34px;border-radius:9px;border:1px solid var(--line);display:grid;place-items:center;background:#fff;color:var(--g)}.ib svg{width:17px;height:17px}.ib.g{background:var(--g);border-color:var(--g);color:#fff}
.pill{display:inline-flex;align-items:center;gap:4px;font-size:11px;font-weight:600;border-radius:6px;padding:1px 7px;margin-left:6px;vertical-align:1px}.pill.ok{background:var(--g1);color:var(--g)}.pill.pd{background:var(--y1);color:#8A5A00}.pill.no{background:var(--r1);color:var(--r)}
.it .bd .pl{display:none}
.red{color:var(--r)!important}.dh{font-size:11.5px;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.04em;padding:12px 0 4px}
.cnt{display:inline-grid;place-items:center;min-width:20px;height:20px;padding:0 6px;border-radius:99px;background:var(--line2);color:var(--ink2);font-size:11.5px;margin-left:6px}
/* calendário */
.cal{background:#fff;border:1px solid var(--line);border-radius:var(--rad);box-shadow:var(--sh);padding:10px 10px 8px;margin-bottom:12px}
.cal .mh{display:flex;align-items:center;gap:4px}.cal .mh b{flex:1;font-size:14.5px;font-weight:700;padding-left:6px}.cal .mh button{border:0;background:none;color:var(--ink2);width:32px;height:32px;border-radius:8px;display:grid;place-items:center}.cal .mh button:hover{background:var(--line2)}.cal .mh svg{width:18px;height:18px}
.cal .mh .vt{width:auto;padding:0 9px;font-size:12.5px;font-weight:600;color:var(--p);border:1px solid var(--line)}
.cal .wd,.cal .wn{display:grid;grid-template-columns:repeat(7,1fr);text-align:center}.cal .wd{margin-top:6px}.cal .wd span{font-size:11px;font-weight:600;color:var(--muted);padding:4px 0}
.cal .wn button{border:0;background:none;font-size:14px;font-weight:500;height:40px;border-radius:9px;margin:1px;display:flex;flex-direction:column;align-items:center;justify-content:center;color:var(--ink);gap:1px}
.cal .wn button.ot{color:#C3C0CB}.cal .wn button i{font-style:normal;width:4px;height:4px;border-radius:50%;background:transparent}.cal .wn button.hv i{background:var(--p)}
.cal .wn button.td{color:var(--p);font-weight:700}.cal .wn button.on{background:var(--p);color:#fff}.cal .wn button.on i{background:#fff}.cal .wn button:hover:not(.on){background:var(--line2)}
.free{display:flex;align-items:center;gap:6px}.free svg{width:15px;height:15px}
/* formulários (janela) */
body.lock{overflow:hidden}
.sh-bg{position:fixed;inset:0;background:rgba(22,19,31,.45);z-index:60;display:flex;align-items:flex-end;justify-content:center}
.sh{background:#fff;width:100%;max-width:560px;max-height:92vh;overflow:auto;border-radius:16px 16px 0 0;padding:0 16px calc(16px + env(safe-area-inset-bottom));overscroll-behavior:contain}
.sh header{position:sticky;top:0;background:#fff;display:flex;align-items:center;gap:8px;padding:14px 0 10px;z-index:2;border-bottom:1px solid var(--line2);margin-bottom:12px}.sh header b{flex:1;font-size:16px;font-weight:700}
.sh .x{border:0;background:var(--line2);color:var(--ink2);width:32px;height:32px;border-radius:8px;font-size:20px;line-height:1}
.sh .sticky{position:sticky;bottom:0;background:#fff;padding-top:10px;border-top:1px solid var(--line2);margin-top:12px}
@media (min-width:700px){.sh-bg{align-items:center}.sh{border-radius:16px}}
.fld{display:block;margin-bottom:10px}.fld span{display:block;font-size:12.5px;font-weight:600;color:var(--ink2);margin-bottom:4px}
.fld input,.fld select,.fld textarea{width:100%;border:1px solid var(--line);border-radius:10px;padding:9px 11px;font-size:15px;background:#fff;min-height:42px}
.fld input:focus,.fld select:focus,.fld textarea:focus{outline:2px solid var(--p2);border-color:var(--p)}
.info{font-size:13px;line-height:1.5;color:var(--muted);background:var(--bg);border-radius:10px;padding:10px 12px}.info:empty{display:none}.info .bad{color:var(--r)}.info .ok{color:var(--g)}.info b{color:var(--ink)}
.dl{display:grid;grid-template-columns:auto 1fr;gap:6px 14px;margin:12px 0;font-size:13.5px}.dl dt{color:var(--muted)}.dl dd{white-space:pre-wrap;overflow-wrap:anywhere}
.chead{display:flex;align-items:center;gap:12px;margin-bottom:10px}.chead .av{width:44px;height:44px;font-size:17px;border-radius:12px}.chead div{flex:1;min-width:0}
.acts{display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin:12px 0}.acts a,.acts button{border:1px solid var(--line);background:#fff;border-radius:10px;padding:8px 2px;display:flex;flex-direction:column;align-items:center;gap:4px;font-size:11.5px;font-weight:600;color:var(--ink2);text-decoration:none}.acts svg{width:18px;height:18px;color:var(--p)}.acts .wa svg{color:var(--g)}
/* desempenho */
.kpi{display:grid;grid-template-columns:repeat(2,1fr);gap:8px;margin-bottom:10px}.kpi div{background:#fff;border:1px solid var(--line);border-radius:var(--rad);padding:11px 13px;box-shadow:var(--sh)}.kpi b{display:block;font-size:20px;font-weight:700;color:var(--ink)}.kpi small{color:var(--muted);font-size:12px}
@media (min-width:640px){.kpi{grid-template-columns:repeat(4,1fr)}}
.bar{height:6px;background:var(--line2);border-radius:99px;overflow:hidden;margin-top:8px;flex:1}.bar i{display:block;height:100%;background:var(--p);border-radius:99px}
.fn{display:flex;align-items:center;gap:10px;font-size:13px;margin-top:8px}.fn span{width:120px;flex:none;color:var(--ink2)}.fn .bar{margin:0}.fn b{width:24px;text-align:right;font-weight:600}
.tbw{overflow-x:auto;padding:0}.tb{border-collapse:collapse;width:100%;font-size:13px;min-width:540px}.tb th{text-align:left;color:var(--muted);font-weight:600;font-size:11.5px;padding:10px 12px;border-bottom:1px solid var(--line);background:#FBFAFC;text-transform:uppercase;letter-spacing:.03em}.tb td{padding:10px 12px;border-top:1px solid var(--line2)}.tb tr[data-u]{cursor:pointer}.tb tr[data-u]:hover td{background:#FBFAFC}
/* divulgação */
.bk{border:0;background:none;color:var(--muted);font-weight:600;font-size:13px;display:inline-flex;align-items:center;gap:4px;padding:0 0 10px}.bk svg{width:16px;height:16px}
.dg{display:grid;grid-template-columns:1fr;gap:8px}@media (min-width:640px){.dg{grid-template-columns:repeat(2,1fr)}}@media (min-width:900px){.dg{grid-template-columns:repeat(3,1fr)}}
.tl{background:#fff;border:1px solid var(--line);border-radius:var(--rad);box-shadow:var(--sh);padding:11px 12px;display:flex;align-items:center;gap:11px;text-align:left;color:var(--ink);text-decoration:none;min-width:0}
.tl>span{width:34px;height:34px;border-radius:10px;background:var(--p1);color:var(--p);display:grid;place-items:center;flex:none}.tl>span svg{width:18px;height:18px}.tl div{flex:1;min-width:0}.tl b{display:block;font-size:14px;font-weight:600}.tl small{display:block;font-size:12px;color:var(--muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.tl em{font-style:normal;font-size:12px;color:var(--muted);font-weight:600}.tl.adm>span{background:var(--y1);color:#8A5A00}.tl.wide{grid-column:1/-1}
.agr{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;margin-bottom:6px}@media (min-width:640px){.agr{grid-template-columns:repeat(3,1fr)}}@media (min-width:900px){.agr{grid-template-columns:repeat(4,1fr)}}
.ac2,.fc{background:#fff;border:1px solid var(--line);border-radius:var(--rad);box-shadow:var(--sh);padding:8px;display:flex;flex-direction:column;gap:3px;text-align:left;color:var(--ink);min-width:0}
.ac2 .th,.fc .th{display:grid;place-items:center;background:var(--line2);border-radius:8px;aspect-ratio:4/5;overflow:hidden;position:relative}.ac2 .th img{width:100%;height:100%;object-fit:cover}
.ac2 .lgs{position:absolute;top:6px;left:6px;display:flex;gap:3px}.ac2 .lgs i{font-style:normal;font-size:10px;font-weight:700;background:rgba(22,19,31,.72);color:#fff;letter-spacing:.02em;border-radius:4px;padding:1px 5px}
.fc .th{aspect-ratio:4/3;background:repeating-conic-gradient(#F1F0F4 0 25%,#fff 0 50%) 0 0/14px 14px}.fc .th.dk{background:var(--night)}.fc .th img{max-width:88%;max-height:88%;object-fit:contain}.fc .th video{width:100%;height:100%;object-fit:cover}
.th i.ft{font-style:normal;font-weight:700;color:var(--p);font-size:15px}.th.sm{width:42px;height:42px;flex:none;border-radius:8px;display:grid;place-items:center;background:var(--line2);overflow:hidden}.th.sm img{width:100%;height:100%;object-fit:cover}
.ac2 b,.fc b{font-size:13px;font-weight:600;line-height:1.3;margin-top:5px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}.ac2 small,.fc small{font-size:11.5px;color:var(--muted)}.fc .row{margin-top:6px}.ac2.hz{opacity:.45}
.vw{background:var(--bg);border-radius:10px;display:grid;place-items:center;padding:10px}.vw img,.vw video{max-width:100%;max-height:52vh;border-radius:6px;box-shadow:0 4px 14px -6px rgba(0,0,0,.3)}
.meta{display:flex;flex-wrap:wrap;gap:6px;margin:10px 0 2px}
.cpn{display:flex;align-items:center;gap:12px;width:100%;border:1px solid var(--p2);border-radius:var(--rad);padding:12px;background:var(--p1);color:var(--ink);text-align:left;margin:0 0 10px}.cpn svg{width:20px;height:20px;flex:none;color:var(--p)}.cpn b{display:block;font-size:14px}.cpn small{color:var(--muted);font-size:12.5px}
/* textos */
.tx header{display:flex;align-items:center;gap:8px;margin-bottom:8px}.tx header b{font-size:14px;font-weight:600;flex:1}
.tx pre{white-space:pre-wrap;font-family:var(--f);font-size:13.5px;line-height:1.5;background:var(--bg);border-radius:8px;padding:10px 12px;max-height:220px;overflow:auto;color:var(--ink2)}
/* postar hoje (código anterior) */
.day{background:#fff;border:1px solid var(--line);border-left:3px solid var(--p);border-radius:var(--rad);padding:14px;margin-bottom:12px;box-shadow:var(--sh)}
.day small{color:var(--p);font-weight:700;letter-spacing:.03em;font-size:11.5px;text-transform:uppercase}.day h2{margin-top:4px}.day p{color:var(--muted);font-size:13.5px;margin-top:4px}
.day .btn{background:#fff}
.arts{display:grid;grid-template-columns:repeat(2,1fr);gap:10px}@media (min-width:700px){.arts{grid-template-columns:repeat(3,1fr)}}
.art{background:#fff;border:1px solid var(--line);border-radius:var(--rad);padding:8px;display:flex;flex-direction:column;gap:8px;box-shadow:var(--sh)}
.art img{width:100%;aspect-ratio:9/16;object-fit:cover;border-radius:8px;background:var(--line2)}.art b{font-size:13px;line-height:1.25;font-weight:600}.art .row{margin-top:0}
.bl{max-height:320px;overflow:auto;border:1px solid var(--line);border-radius:var(--rad);background:#fff;margin-top:8px}
.bl label{display:flex;align-items:center;gap:10px;padding:8px 12px;border-bottom:1px solid var(--line2);font-size:14px;cursor:pointer}.bl label:last-child{border:0}
.bl img,.bl i{width:32px;height:32px;border-radius:8px;object-fit:contain;background:var(--line2);flex:none;display:grid;place-items:center;font-style:normal;font-weight:700;color:var(--p)}
.bl span{flex:1;line-height:1.25}.bl small{display:block;color:var(--muted);font-size:12px}.bl input{width:18px;height:18px;accent-color:var(--p);flex:none}
.cv{display:flex;justify-content:center;background:repeating-conic-gradient(#F1F0F4 0 25%,#fff 0 50%) 0 0/16px 16px;border-radius:var(--rad);padding:12px;margin-top:12px;border:1px solid var(--line)}
.cv canvas{width:100%;max-width:320px;height:auto;border-radius:8px;box-shadow:0 6px 18px -10px rgba(0,0,0,.4)}
.grp{background:#fff;border:1px solid var(--line);border-left:3px solid #25D366;border-radius:var(--rad);padding:14px;margin-bottom:10px;display:grid;grid-template-columns:1fr 84px;gap:12px;align-items:center;box-shadow:var(--sh)}
.grp.cx{border-left-color:var(--p)}.grp h3{margin:0;font-size:15px;color:var(--ink);text-transform:none;letter-spacing:0}.grp p{font-size:13px;color:var(--muted);margin-top:3px}.grp .qr{border:1px solid var(--line);border-radius:8px;padding:5px}.grp .qr img{width:100%;display:block}
.grp .btn.t{background:#fff}
.lk{padding:0 14px!important}.lk a{display:flex;align-items:center;gap:12px;padding:11px 0;border-bottom:1px solid var(--line2);text-decoration:none;color:var(--ink);font-weight:600;font-size:14px}.lk a:last-child{border:0}.lk a svg{width:18px;height:18px;color:var(--muted)}.lk a span{color:var(--muted);font-weight:400;font-size:12.5px;display:block}
.hist li{list-style:none;padding:9px 0;border-bottom:1px solid var(--line2);font-size:13.5px}.hist li small{color:var(--muted);display:block}
.accp{display:flex;gap:12px;align-items:center}
.lgsel{display:inline-flex;gap:2px;background:var(--line2);border-radius:10px;padding:3px}.lgsel button{border:0;background:none;border-radius:8px;padding:6px 14px;font-weight:600;font-size:13px;color:var(--muted)}.lgsel button[aria-pressed=true]{background:#fff;color:var(--ink);box-shadow:0 1px 2px rgba(0,0,0,.08)}
/* menu inferior */
.nav{position:fixed;left:0;right:0;bottom:0;background:rgba(255,255,255,.97);border-top:1px solid var(--line);display:flex;z-index:30;padding-bottom:env(safe-area-inset-bottom)}
.nav button{flex:1;border:0;background:none;padding:7px 2px 6px;display:flex;flex-direction:column;align-items:center;gap:2px;font-size:10.5px;font-weight:600;color:var(--muted)}
.nav button svg{width:21px;height:21px;stroke-width:1.8}.nav button[aria-current=true]{color:var(--p)}
@media (min-width:900px){body{padding-bottom:0}.nav{position:sticky;top:56px;bottom:auto;max-width:980px;margin:0 auto;border:0;background:var(--bg);justify-content:flex-start;gap:4px;padding:10px 16px 0}.nav button{flex:none;flex-direction:row;gap:7px;font-size:13.5px;padding:8px 12px;border-radius:9px}.nav button svg{width:18px;height:18px}.nav button[aria-current=true]{background:var(--p1)}main{padding-top:10px}}
#toast{position:fixed;left:50%;bottom:80px;transform:translate(-50%,16px);background:var(--ink);color:#fff;padding:10px 14px;border-radius:10px;font-weight:500;font-size:13.5px;opacity:0;transition:.2s;pointer-events:none;z-index:70;max-width:90vw;text-align:center}
#toast.on{opacity:1;transform:translate(-50%,0)}
/* login */
.login{min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--bg)}
.login form{background:#fff;border:1px solid var(--line);border-radius:16px;padding:28px 22px;width:100%;max-width:380px;text-align:center;box-shadow:0 10px 30px -18px rgba(22,19,31,.25)}
.login img{height:52px;margin-bottom:14px}.login h1{font-size:19px;font-weight:700}.login p{color:var(--muted);font-size:13.5px;margin:4px 0 18px}
.login input{width:100%;border:1px solid var(--line);border-radius:10px;padding:12px;font-size:16px;margin-bottom:10px}.login input:focus{outline:2px solid var(--p2);border-color:var(--p)}
.login .err{color:var(--r);font-weight:600;font-size:13.5px;min-height:20px;margin-bottom:6px}
.lg{display:inline-flex;gap:2px;background:var(--line2);border-radius:9px;padding:3px}.lg button{border:0;background:none;border-radius:7px;padding:5px 11px;font-weight:600;font-size:12.5px;color:var(--muted)}.lg button[aria-pressed=true]{background:#fff;color:var(--ink);box-shadow:0 1px 2px rgba(0,0,0,.08)}
.ll{margin:0 auto 12px}
</style></head><body>
<?php if (!$ok) { ?>
<div class="login"><form id="lf" autocomplete="on">
<img src="/img/guia/divulgacao/marca/guia-santa-rita-logo-cor.png" alt="Guia de Santa Rita">
<div class="lg ll"><button type="button" data-l="pt">PT</button><button type="button" data-l="es">ES</button></div>
<h1 id="lt">Central do Vendedor</h1><p id="ls">Área privada da equipe da Guia e do Conecta.</p>
<input id="us" type="text" name="username" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" placeholder="Usuário" required>
<input id="pw" type="password" name="password" autocomplete="current-password" placeholder="Senha" required>
<div class="err" id="er"></div>
<button class="btn p" style="width:100%;padding:14px" id="bt">Entrar</button>
<p class="note" style="margin-top:14px" id="ln">Cada vendedor tem usuário e senha próprios, criados pelo administrador.</p>
</form></div>
<script>
const UL=(()=>{try{return localStorage.getItem('eqUI')||(/^pt/i.test(navigator.language||'')?'pt':'es')}catch(e){return 'pt'}})(),T=(p,e)=>UL==='es'?e:p;
document.querySelectorAll('.ll button').forEach(b=>{b.setAttribute('aria-pressed',b.dataset.l===UL);b.onclick=()=>{try{localStorage.setItem('eqUI',b.dataset.l);localStorage.setItem('eqL',b.dataset.l)}catch(e){}location.reload()}});
if(UL==='es'){document.documentElement.lang='es';document.getElementById('lt').textContent='Central del Vendedor';document.getElementById('ls').textContent='Área privada del equipo de la Guía y de Conecta.';document.getElementById('ln').textContent='Cada vendedor tiene usuario y contraseña propios, creados por el administrador.';document.getElementById('us').placeholder='Usuario';document.getElementById('pw').placeholder='Contraseña';document.getElementById('bt').textContent='Entrar'}
const f=document.getElementById('lf'),er=document.getElementById('er'),bt=document.getElementById('bt'),pw=document.getElementById('pw'),us=document.getElementById('us');
async function go(u,p,auto){bt.disabled=true;bt.textContent=T('Entrando…','Entrando…');try{const r=await fetch(location.pathname,{method:'POST',headers:{'Content-Type':'application/json','X-Eq':'1'},body:JSON.stringify({a:'login',u,p}),credentials:'same-origin'});const j=await r.json().catch(()=>({}));
 if(j.ok){location.replace(location.pathname+location.hash);return}
 if(!auto)er.textContent=j.e==='tentativas'?T('Muitas tentativas. Espere 15 minutos.','Demasiados intentos. Esperá 15 minutos.'):j.e==='disco'?T('Erro no servidor. Avise o administrador.','Error en el servidor. Avisale al administrador.'):T('Usuário ou senha incorretos.','Usuario o contraseña incorrectos.')}catch(e){er.textContent=T('Sem conexão. Tente de novo.','Sin conexión. Probá de nuevo.')}bt.disabled=false;bt.textContent='Entrar'}
f.onsubmit=e=>{e.preventDefault();go(us.value.trim().toLowerCase(),pw.value)};
/* quem já usava a senha antiga da equipe neste celular entra como admin uma vez */
try{const p=localStorage.getItem('eqP');if(p){localStorage.removeItem('eqP');go('admin',p,1)}}catch(e){}
</script></body></html>
<?php exit; } ?>
<header class="hd"><img class="lgo" src="/img/guia/divulgacao/marca/guia-santa-rita-logo-cor.png" alt="Guía de Santa Rita"><span class="sep"></span><div class="ttl"><b>Central do Vendedor</b><small id="hdD"></small></div><span class="sp"></span><button class="icb" id="bellB" aria-label="Notificações"></button><button class="pf" id="meB" aria-label="Meu perfil"></button></header>
<nav class="nav" id="nav"></nav>
<main>
<section class="tab on" id="t-inicio"></section>
<section class="tab" id="t-agenda"></section>
<section class="tab" id="t-cli"></section>
<section class="tab" id="t-div"><div id="divSeg"></div><div id="t-hoje"></div><div id="t-arte" hidden></div><div id="t-grp" hidden></div><div id="t-lib" hidden></div></section>
<section class="tab" id="t-resp"></section>
<section class="tab" id="t-perf"></section>
<section class="tab" id="t-mais"></section>
</main>
<div id="toast"></div>
<script>
'use strict';
const A='/img/guia/divulgacao/', SITE='guiadesantarita.com';
const G1='https://chat.whatsapp.com/KRi7StAO4sRIJ6szXvZvpq', G2='https://chat.whatsapp.com/LHA5SDxsDEEAcynJYgRyvS';
const $=s=>document.querySelector(s), el=(t,c,h)=>{const e=document.createElement(t);if(c)e.className=c;if(h!=null)e.innerHTML=h;return e};
const I={wa:'<path fill="currentColor" stroke="none" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.2 13.9c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.5-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.4.6-.4.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.4 2.4 1.5.3.1.5.1.6-.1l.9-1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.1.1.6-.1 1.2z"/>',
cp:'<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a1 1 0 0 1 1-1h10"/>',dl:'<path d="M12 4v11m0 0l-4.5-4.5M12 15l4.5-4.5M5 20h14"/>',sh:'<circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="6" r="2.5"/><circle cx="18" cy="18" r="2.5"/><path d="M8.2 10.8l7.6-3.6M8.2 13.2l7.6 3.6"/>',
ok:'<path d="M5 12.5l4.5 4.5L19 7.5"/>',sun:'<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
img:'<rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="2"/><path d="M21 16l-5-5-9 9"/>',msg:'<path d="M4 5h16v11H8l-4 4z"/><path d="M8 9h8M8 12h5"/>',grp:'<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><circle cx="17.5" cy="9" r="2.5"/><path d="M16 14.2A5 5 0 0 1 21.5 19"/>',
meg:'<path d="M3 10v4a1 1 0 0 0 1 1h3l6 4V5L7 9H4a1 1 0 0 0-1 1z"/><path d="M17 8a5 5 0 0 1 0 8M7 15l1.5 5h2.5l-1-4.5"/>',hand:'<path d="M11 17l2 2a1.4 1.4 0 0 0 2-2"/><path d="M14 14l2.5 2.5a1.4 1.4 0 0 0 2-2L15 11l-3 1.5a1.8 1.8 0 0 1-2.2-2.8L13 6.5l5 2.5 3-1"/><path d="M3 8l3-1.5 4 2M3 8v7l6 5.5a1.4 1.4 0 0 0 2-2"/>',usr:'<circle cx="12" cy="8" r="3.5"/><path d="M5 20a7 7 0 0 1 14 0"/><circle cx="5.5" cy="10" r="2.3"/><circle cx="18.5" cy="10" r="2.3"/>',book:'<rect x="3" y="4" width="4" height="16" rx="1"/><rect x="8" y="4" width="4" height="16" rx="1"/><path d="M13.5 5.2l3.8-1 3.7 14.5-3.8 1z"/>',bars:'<path d="M4 20h16"/><rect x="5" y="12" width="3" height="6" rx="1"/><rect x="10.5" y="8" width="3" height="10" rx="1"/><rect x="16" y="4" width="3" height="14" rx="1"/>',plus:'<path d="M12 5v14M5 12h14"/>',lay:'<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>',doc:'<path d="M6 3h8l5 5v13H6z"/><path d="M14 3v5h5M9 13h7M9 17h7"/>',pres:'<rect x="3" y="4" width="18" height="11" rx="1.5"/><path d="M12 15v3M8 21l4-3 4 3M8 11l3-3 2 2 3-3"/>',play:'<rect x="3" y="5" width="18" height="14" rx="3"/><path d="M10 9.5v5l4.5-2.5z"/>',srch:'<circle cx="11" cy="11" r="6.5"/><path d="M20 20l-4-4"/>',back:'<path d="M15 5l-7 7 7 7"/>',prn:'<path d="M7 9V3h10v6M7 17H4v-7h16v7h-3"/><rect x="7" y="14" width="10" height="7"/>',clk:'<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',bell:'<path d="M6 9a6 6 0 0 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9z"/><path d="M10 20a2 2 0 0 0 4 0"/>',edit:'<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="M13.5 6.5l4 4"/>',key:'<circle cx="8" cy="14" r="4"/><path d="M11 11l8-8M16 6l2 2M14 8l2 2"/>',out:'<path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9"/>',cam:'<path d="M4 8h3l2-3h6l2 3h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',emp:'<rect x="3" y="7" width="18" height="13" rx="2.5"/><path d="M8.5 7V5.5A1.5 1.5 0 0 1 10 4h4a1.5 1.5 0 0 1 1.5 1.5V7M3 12.5h18"/>',globe:'<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.6 2.6 2.6 14.4 0 17M12 3.5c-2.6 2.6-2.6 14.4 0 17"/>',home:'<path d="M4 11l8-7 8 7v9a1 1 0 0 1-1 1h-4v-6h-6v6H5a1 1 0 0 1-1-1z"/>',ig:'<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17" cy="7" r="1"/>',pin:'<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',tel:'<path d="M5 4h3.5l1.5 4-2 1.5a11 11 0 0 0 6.5 6.5L16 14l4 1.5V19a1.5 1.5 0 0 1-1.6 1.5A16 16 0 0 1 3.5 5.6 1.5 1.5 0 0 1 5 4z"/>',cal:'<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4M16 3v4"/>',more:'<circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/>',lnk:'<path d="M10 14a4.5 4.5 0 0 0 6.4 0l3-3a4.5 4.5 0 0 0-6.4-6.4l-1 1"/><path d="M14 10a4.5 4.5 0 0 0-6.4 0l-3 3a4.5 4.5 0 0 0 6.4 6.4l1-1"/>'};
const ic=k=>'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'+I[k]+'</svg>';
let L=(()=>{try{return localStorage.getItem('eqL')||localStorage.getItem('eqUI')||'pt'}catch(e){return 'pt'}})();
const toast=m=>{const t=$('#toast');t.textContent=m;t.classList.add('on');clearTimeout(t._t);t._t=setTimeout(()=>t.classList.remove('on'),2200)};
let UL=(()=>{try{return localStorage.getItem('eqUI')||'pt'}catch(e){return 'pt'}})();
/* ===================== IDIOMA DA INTERFACE (PT/ES) ===================== */
const ES={"Convide negócios para entrar e aparecer mais na Guia.":"Invitá a los negocios a entrar y aparecer más en la Guía.","Divulgar":"Difundir","Conta":"Cuenta","Minha conta":"Mi cuenta","Perfil, equipe, links e preferências.":"Perfil, equipo, links y preferencias.","Idioma":"Idioma","Agendamentos hoje":"Citas hoy","Contatos pendentes":"Contactos pendientes","Negociações em andamento":"Negociaciones en curso","Próximos 7 dias":"Próximos 7 días","Abrir agenda":"Abrir agenda","Nada agendado para hoje.":"Nada agendado para hoy.","Pendências":"Pendientes","Ver todas":"Ver todas","Módulos":"Módulos","Visitas":"Visitas","Compromissos":"Compromisos","Lembretes":"Recordatorios","Calendário":"Calendario","Artes prontas":"Artes listas","Stories":"Stories","Posts para Instagram":"Posts para Instagram","Flyers":"Flyers","Guía Santa Rita":"Guía Santa Rita","Conecta Santa Rita":"Conecta Santa Rita","Links de divulgação":"Links de difusión","Planos e preços":"Planes y precios","Argumentos de venda":"Argumentos de venta","Apresentação dos serviços":"Presentación de los servicios","Artes de venda":"Artes de venta","Histórico de conversas":"Historial de conversaciones","Negociações":"Negociaciones","Acompanhamento":"Seguimiento","Logos oficiais":"Logos oficiales","Apresentações":"Presentaciones","Documentos e manuais":"Documentos y manuales","Atividades do mês":"Actividades del mes","Resultados":"Resultados","Ver agenda":"Ver agenda","Ver clientes":"Ver clientes","Agendamentos no mês":"Citas en el mes","Atividades recentes":"Actividades recientes","Ver histórico":"Ver historial","Novo":"Nuevo","Registrar":"Registrar","Visitas, ligações e compromissos. Toque no ✓ para registrar como foi.":"Visitas, llamadas y compromisos. Tocá el ✓ para registrar cómo fue.","Mês":"Mes","Semana":"Semana","Anterior":"Anterior","Próximo":"Siguiente","Compromissos atrasados e clientes com contato marcado para hoje ou antes.":"Compromisos atrasados y clientes con contacto marcado para hoy o antes.","Nenhum compromisso atrasado.":"Ningún compromiso atrasado.","Nenhum contato pendente.":"Ningún contacto pendiente.","Histórico":"Historial","Do primeiro contato ao fechamento.":"Del primer contacto al cierre.","Ligar":"Llamar","Agendar":"Agendar","Editar":"Editar","Respostas":"Respuestas","Editar dados":"Editar datos","Divulgação":"Difusión","Tudo o que você precisa para divulgar a Guía e o Conecta.":"Todo lo que necesitás para difundir la Guía y Conecta.","Buscar arte, texto ou material…":"Buscar arte, texto o material…","Por marca":"Por marca","Por tema":"Por tema","Por formato":"Por formato","Negócios, serviços e utilidade":"Negocios, servicios y utilidad","Empregos, comunidade e eventos":"Empleos, comunidad y eventos","Empregos e oportunidades":"Empleos y oportunidades","Classificados":"Clasificados","Eventos":"Eventos","Serviços e negócios":"Servicios y negocios","Campanhas institucionais":"Campañas institucionales","Artes, stories e posts":"Artes, stories y posts","Publicadas pela administração":"Publicadas por la administración","Stories e Status":"Stories y Estados","1080×1920 · WhatsApp e Instagram":"1080×1920 · WhatsApp e Instagram","Feed 1080×1350":"Feed 1080×1350","WhatsApp, Instagram e Facebook":"WhatsApp, Instagram y Facebook","A4 para imprimir":"A4 para imprimir","Textos, materiais e ferramentas":"Textos, materiales y herramientas","Site, grupos e Instagram":"Sitio, grupos e Instagram","Para baixar":"Para descargar","Materiais e apresentações":"Materiales y presentaciones","Documentos, manuais e telas":"Documentos, manuales y pantallas","Arte ao vivo com os negócios da Guía":"Arte en vivo con los negocios de la Guía","Artes e publicações":"Artes y publicaciones","Feed, Stories, flyers e banners da Guía e do Conecta, em português e espanhol.":"Feed, Stories, flyers y banners de la Guía y de Conecta, en portugués y español.","Buscar arte…":"Buscar arte…","Todas as marcas":"Todas las marcas","Todos os temas":"Todos los temas","PT e ES":"PT y ES","Story / Status":"Story / Estado","Copiar texto":"Copiar texto","Compartilhar copia o texto e abre o menu do celular (WhatsApp, Status, Instagram, Facebook). Depois é só colar.":"Compartir copia el texto y abre el menú del celular (WhatsApp, Estado, Instagram, Facebook). Después solo pegás.","Texto da publicação":"Texto de la publicación","Editar material":"Editar material","Ocultar da equipe":"Ocultar del equipo","Mostrar para a equipe":"Mostrar al equipo","Materiais publicados pela administração. Aparecem aqui sem mexer no site.":"Materiales publicados por la administración. Aparecen acá sin tocar el sitio.","Nenhuma campanha ainda. Toque em \"Novo\" para publicar a primeira.":"Todavía no hay campañas. Tocá \"Nuevo\" para publicar la primera.","Logos para baixar. Os brancos são para fundos escuros.":"Logos para descargar. Los blancos son para fondos oscuros.","Vídeos da Guía para Status, Stories e Reels.":"Videos de la Guía para Estados, Stories y Reels.","Materiais":"Materiales","Logos, apresentações institucionais, documentos, manuais e materiais comerciais.":"Logos, presentaciones institucionales, documentos, manuales y materiales comerciales.","Materiais comerciais com preços":"Materiales comerciales con precios","Planos, argumentos e artes de venda (Vendas)":"Planes, argumentos y artes de venta (Ventas)","Apresentações e documentos":"Presentaciones y documentos","Ver todos":"Ver todos","Telas do aplicativo":"Pantallas de la app","Toque em Copiar e cole onde quiser.":"Tocá Copiar y pegá donde quieras.","Links oficiais para colar em mensagens, bio e status.":"Links oficiales para pegar en mensajes, bio y estados.","Agenda de eventos":"Agenda de eventos","Grupo Mercado & Negócios":"Grupo Mercado & Negocios","Grupo Conecta Empleos y Oportunidades":"Grupo Conecta Empleos y Oportunidades","Instagram da Guía":"Instagram de la Guía","Para esconder uma arte que já vem com a Central, abra a arte em \"Artes e publicações\" e toque em \"Ocultar da equipe\".":"Para ocultar un arte que ya viene con la Central, abrí el arte en \"Artes y publicaciones\" y tocá \"Ocultar del equipo\".","Planos, preços, argumentos e artes de venda. Toque em Copiar e cole na conversa.":"Planes, precios, argumentos y artes de venta. Tocá Copiar y pegá en la conversación.","Trocar foto":"Cambiar foto","Colocar foto":"Poner foto","Trocar minha senha":"Cambiar mi contraseña","Tudo em dia. Nenhuma pendência.":"Todo al día. Ningún pendiente.","Agendados para hoje":"Agendados para hoy","Clientes para contatar":"Clientes para contactar","Compromissos atrasados":"Compromisos atrasados","Notificações":"Notificaciones","Meu perfil":"Mi perfil","Desempenho":"Desempeño","Equipe":"Equipo","Novo vendedor":"Nuevo vendedor","Negociações · 0":"Negociaciones · 0","Hoje":"Hoy","Dia livre.":"Día libre.","Guía + Conecta":"Guía + Conecta","Campanhas da equipe":"Campañas del equipo","Textos das campanhas":"Textos de las campañas","Planos e preços":"Planes y precios","Planos da Guia (com preços)":"Planes de la Guía (con precios)","Plano negociado de 300 mil (só em conversa)":"Plan negociado de 300 mil (solo en conversación)","Catálogo Vitrix":"Catálogo Vitrix","Destaque pago no Conecta":"Destacado pago en Conecta","Primeiro contato":"Primer contacto","Retorno (2 ou 3 dias depois)":"Seguimiento (2 o 3 días después)","\"Já tenho Instagram\"":"\"Ya tengo Instagram\"","\"Agora não tenho tempo\"":"\"Ahora no tengo tiempo\"","\"Está caro\"":"\"Está caro\"","Pedir os dados para o cadastro":"Pedir los datos para el registro","Depois do cadastro":"Después del registro","Lembrete de renovação":"Recordatorio de renovación","Grupos e avisos":"Grupos y avisos","Aviso: anúncio sem preço (Mercado)":"Aviso: anuncio sin precio (Mercado)","Aviso: cuidado com golpes":"Aviso: cuidado con las estafas","Aviso: pessoa removida":"Aviso: persona eliminada","Resposta: \"como anuncio na Guia?\"":"Respuesta: \"¿cómo anuncio en la Guía?\"","Resposta: \"como publico uma vaga?\"":"Respuesta: \"¿cómo publico una vacante?\"","Pedir indicação de negócios":"Pedir recomendaciones de negocios","Planos para anunciantes (Status)":"Planes para anunciantes (Estado)","Planos para aliados Tu Delivery (Status)":"Planes para aliados Tu Delivery (Estado)","Tabela de planos (Feed)":"Tabla de planes (Feed)","Guia de Santa Rita · colorido":"Guía de Santa Rita · a color","Guia de Santa Rita · branco (fundo escuro)":"Guía de Santa Rita · blanco (fondo oscuro)","Conecta Santa Rita · completo":"Conecta Santa Rita · completo","Conecta Santa Rita · marca":"Conecta Santa Rita · marca","Conecta Empleos y Oportunidades · fundo branco":"Conecta Empleos y Oportunidades · fondo blanco","Parceria Guia + Conecta · transparente":"Alianza Guía + Conecta · transparente","Parceria Guia + Conecta · fundo branco":"Alianza Guía + Conecta · fondo blanco","Parceria Guia + Conecta · fundo roxo":"Alianza Guía + Conecta · fondo violeta","Guia, Conecta e grupo Mercado & Negócios":"Guía, Conecta y grupo Mercado & Negocios","Legendas das artes":"Textos para las artes","Status do WhatsApp":"Estado de WhatsApp","Instagram: bio e hashtags":"Instagram: bio y hashtags",'Central do Vendedor':'Central del Vendedor','Área privada da equipe da Guia e do Conecta.':'Área privada del equipo de la Guía y de Conecta.','Entrar':'Entrar','Cada vendedor tem usuário e senha próprios, criados pelo administrador.':'Cada vendedor tiene usuario y contraseña propios, creados por el administrador.','Usuário':'Usuario','Senha':'Contraseña',
'hoje':'hoy','para contatar':'para contactar','negociando':'negociando','Agenda':'Agenda','Agendamentos, visitas e compromissos':'Citas, visitas y compromisos','Divulgação':'Difusión','Artes, flyers e publicações prontas':'Artes, flyers y publicaciones listas','Vendas':'Ventas','Planos, preços e argumentos comerciais':'Planes, precios y argumentos comerciales','Clientes':'Clientes','Contatos, negociações e acompanhamento':'Contactos, negociaciones y seguimiento','Materiais':'Materiales','Logos, apresentações e manuais':'Logos, presentaciones y manuales','Desempenho':'Desempeño','Resultados, visitas e metas':'Resultados, visitas y metas',
'Novo agendamento':'Nueva cita','Novo cliente':'Nuevo cliente','Registrar contato':'Registrar contacto','Postar hoje':'Publicar hoy','Compromissos de hoje':'Compromisos de hoy','Nada marcado para hoje. Que tal agendar visitas?':'Nada agendado para hoy. ¿Qué tal agendar visitas?','Próximos compromissos':'Próximos compromisos','Nenhum compromisso futuro.':'Ningún compromiso futuro.','Nenhum cliente com proposta ou negociação.':'Ningún cliente con propuesta o negociación.',
'Visitas':'Visitas','Ligações':'Llamadas','Contatos no total':'Contactos en total','Clientes novos':'Clientes nuevos','Fechamentos':'Cierres','Valor fechado/mês':'Valor cerrado/mes','Clientes ativos':'Clientes activos','Funil de clientes':'Embudo de clientes','Novo contato':'Nuevo contacto','Em contato':'En contacto','Proposta enviada':'Propuesta enviada','Negociando':'Negociando','Fechado':'Cerrado','Perdido':'Perdido','Início':'Inicio','Minha conta e mais':'Mi cuenta y más',
'Agenda e agendamentos':'Agenda y citas','Toque no ✓ verde para registrar como foi.':'Tocá el ✓ verde para registrar cómo fue.','Por dia':'Por día','Próximos':'Próximos','Atrasados':'Atrasados','Feitos':'Hechos','Compromissos do dia':'Compromisos del día','Dia livre.':'Día libre.','Semana anterior':'Semana anterior','Próxima semana':'Próxima semana','Voltar para hoje':'Volver a hoy',
'Acompanhe cada empresa do primeiro contato até o fechamento.':'Seguí cada empresa desde el primer contacto hasta el cierre.','Histórico de contatos':'Historial de contactos','Nenhum cliente ainda. Cadastre o primeiro!':'Todavía no hay clientes. ¡Registrá el primero!','Nenhum cliente encontrado.':'Ningún cliente encontrado.','Buscar por nome, ramo, contato…':'Buscar por nombre, rubro, contacto…','Vendas e respostas':'Ventas y respuestas',
'Artes de planos e respostas prontas com os preços atuais. Toque em Copiar e cole na conversa.':'Artes de planes y respuestas listas con los precios actuales. Tocá Copiar y pegá en la conversación.','Artes de venda (com preços)':'Artes de venta (con precios)','Enviar':'Enviar','Copiar':'Copiar','Buscar resposta (ex.: preço, golpe, vaga)':'Buscar respuesta (ej.: precio, estafa, vacante)','Nada aqui.':'Nada acá.','Nada encontrado.':'Nada encontrado.','Todos':'Todos','Todas':'Todas',
'Visita':'Visita','Ligação':'Llamada','Reunião':'Reunión','Retorno':'Seguimiento','Nenhum contato registrado.':'Ningún contacto registrado.','Registrar ligação ou visita':'Registrar llamada o visita','Central de Divulgação':'Central de Difusión','Artes, logos, textos e campanhas da Guia e do Conecta.':'Artes, logos, textos y campañas de la Guía y de Conecta.','Guia':'Guía','Campanhas':'Campañas','Campanha do dia: artes e textos':'Campaña del día: artes y textos','Artes e flyers':'Artes y flyers','Feed, Stories, flyers e banners':'Feed, Stories, flyers y banners','Campanhas da equipe':'Campañas del equipo','Materiais publicados pela administração':'Materiales publicados por la administración','Logos e identidade':'Logos e identidad','Logos oficiais para baixar':'Logos oficiales para descargar','Textos prontos':'Textos listos','Português e espanhol, com copiar':'Portugués y español, con copiar','Materiais comerciais':'Materiales comerciales','Apresentações e manuais':'Presentaciones y manuales','Criar arte':'Crear arte','Arte ao vivo com os negócios da Guia':'Arte en vivo con los negocios de la Guía','Vídeos e Reels':'Videos y Reels','Para Status, Stories e Reels':'Para Estados, Stories y Reels','Kit para redes':'Kit para redes','Capas, carrosséis e destaques':'Portadas, carruseles y destacadas','Grupos de WhatsApp':'Grupos de WhatsApp','Links, convites e regras':'Links, invitaciones y reglas','Para imprimir':'Para imprimir','Cartão, roll-up e QR codes':'Tarjeta, roll-up y códigos QR','Gerenciar materiais':'Gestionar materiales','Subir artes, campanhas, logos e textos':'Subir artes, campañas, logos y textos','Buscar material…':'Buscar material…','Central de Divulgação pública':'Central de Difusión pública',
'Empregos e oportunidades':'Empleos y oportunidades','Dia de divulgar o grupo de vagas e o Conecta.':'Día de difundir el grupo de empleos y Conecta.','‹ Ontem':'‹ Ayer','Hoje':'Hoy','Amanhã ›':'Mañana ›','Ontem':'Ayer','Amanhã':'Mañana','1. Arte do dia':'1. Arte del día','Status':'Estado','Feed':'Feed','Quadrado':'Cuadrado','2. Textos do dia':'2. Textos del día','Para o grupo de WhatsApp':'Para el grupo de WhatsApp','Grupo':'Grupo','Para o Status':'Para el Estado','Legenda do Instagram':'Texto de Instagram','3. Pronto?':'3. ¿Listo?','Marque quando terminar de postar. Fica no Histórico (aba Mais) deste celular.':'Marcá cuando termines de publicar. Queda en el historial de este celular.','Marcar o dia como postado':'Marcar el día como publicado','Dia postado ✓':'Día publicado ✓','Baixar':'Descargar',
'Feed, Stories, flyers e banners da Guia e do Conecta, em português e espanhol.':'Feed, Stories, flyers y banners de la Guía y de Conecta, en portugués y español.','Parceria':'Alianza','Todos os formatos':'Todos los formatos','Story':'Story','Flyer A4':'Flyer A4','Banner':'Banner','Português':'Portugués','Español':'Español','Artes da Guia e do Conecta':'Artes de la Guía y de Conecta','Artes aprovadas':'Artes aprobadas','Adicionar material':'Agregar material',
'Materiais e campanhas publicados pela administração. Novos materiais aparecem aqui sem mexer no site.':'Materiales y campañas publicados por la administración. Los materiales nuevos aparecen acá sin tocar el sitio.','Campanha do dia com artes e textos prontos':'Campaña del día con artes y textos listos','Nenhuma campanha ainda. Toque em "Adicionar material" para publicar a primeira.':'Todavía no hay campañas. Tocá "Agregar material" para publicar la primera.','A administração ainda não publicou campanhas.':'La administración todavía no publicó campañas.','Textos das campanhas':'Textos de las campañas',
'Logos oficiais para baixar. Os brancos são para fundos escuros.':'Logos oficiales para descargar. Los blancos son para fondos oscuros.','Compartilhar':'Compartir','Toque em Copiar e cole onde quiser. Em português e espanhol.':'Tocá Copiar y pegá donde quieras. En portugués y español.','Adicionar texto':'Agregar texto','Materiais comerciais e apresentações':'Materiales comerciales y presentaciones','Apresentações, manuais e telas do aplicativo. Os preços ficam em Vendas.':'Presentaciones, manuales y pantallas de la app. Los precios están en Ventas.','Artes de planos e respostas com preços':'Artes de planes y respuestas con precios','Abrir Vendas':'Abrir Ventas',
'Com os negócios reais da Guia, na hora. Escolha o tipo, o formato e o idioma.':'Con los negocios reales de la Guía, al instante. Elegí el tipo, el formato y el idioma.','Novo na Guia':'Nuevo en la Guía','Abertos agora':'Abiertos ahora','Janta hoje':'Cena hoy','Recomendados':'Recomendados','Vitrine (você escolhe)':'Vitrina (vos elegís)','Status / Story':'Estado / Story','Carregando negócios da Guia…':'Cargando negocios de la Guía…','Escolha até 9 negócios.':'Elegí hasta 9 negocios.','Buscar negócio':'Buscar negocio','Vídeos da Guia para Status, Stories e Reels.':'Videos de la Guía para Estados, Stories y Reels.','Kit para redes sociais':'Kit para redes sociales','Capas, carrosséis, destaques e fotos de perfil.':'Portadas, carruseles, destacadas y fotos de perfil.',
'Links, convites e regras prontos.':'Links, invitaciones y reglas listos.','Compra e venda, serviços, avisos e denúncias.':'Compra y venta, servicios, avisos y denuncias.','Abrir':'Abrir','Copiar link':'Copiar link','Convidar':'Invitar','Vagas, procura de trabalho, cursos e oportunidades.':'Empleos, búsqueda de trabajo, cursos y oportunidades.','Cartão de visita, roll-up e QR codes.':'Tarjeta de presentación, roll-up y códigos QR.',
'Suba artes, logos, vídeos, PDFs e textos. Eles aparecem na hora para toda a equipe.':'Subí artes, logos, videos, PDF y textos. Aparecen al instante para todo el equipo.','Nenhum material enviado ainda.':'Todavía no se subió ningún material.','Para esconder uma arte que já vem com a Central, abra a arte em "Artes e flyers" e toque em "Ocultar da equipe".':'Para ocultar un arte que ya viene con la Central, abrí el arte en "Artes y flyers" y tocá "Ocultar del equipo".','visível':'visible','oculto':'oculto',
'Administrador':'Administrador','🔑 Trocar minha senha':'🔑 Cambiar mi contraseña','Sair':'Salir','Equipe':'Equipo','ativo':'activo','sem acesso':'sin acceso','➕ Novo vendedor':'➕ Nuevo vendedor',
'Cada vendedor entra em guiadesantarita.com/equipe com o próprio usuário e senha e só vê a agenda, os clientes e os contatos dele. Para tirar o acesso de alguém, abra o nome e escolha "Sem acesso": sai na hora de todos os celulares.':'Cada vendedor entra en guiadesantarita.com/equipe con su propio usuario y contraseña y solo ve su agenda, sus clientes y sus contactos. Para quitarle el acceso a alguien, abrí el nombre y elegí "Sin acceso": sale al instante de todos los celulares.',
'Links':'Links','Logos, artes, vídeos e textos para parceiros':'Logos, artes, videos y textos para aliados','Painel da Guia (admin)':'Panel de la Guía (admin)','Cadastrar e editar negócios':'Registrar y editar negocios','Planos para negócios':'Planes para negocios','Instagram da Guia':'Instagram de la Guía','Instagram do Conecta':'Instagram de Conecta','Usar como aplicativo':'Usar como aplicación','Coloque a Central na tela inicial do celular. O acesso fica salvo por 30 dias.':'Poné la Central en la pantalla de inicio del celular. El acceso queda guardado por 30 días.','Adicionar à tela inicial':'Agregar a la pantalla de inicio','O que você divulgou neste celular':'Lo que difundiste en este celular','Ainda nada. O que você enviar, copiar ou marcar aparece aqui.':'Todavía nada. Lo que envíes, copies o marques aparece acá.','Limpar histórico':'Borrar historial',
'Novo compromisso':'Nuevo compromiso','Editar compromisso':'Editar compromiso','Tipo':'Tipo','Cliente':'Cliente','— sem cliente —':'— sin cliente —','Assunto (opcional)':'Asunto (opcional)','Data *':'Fecha *','Hora':'Hora','Duração':'Duración','1 hora':'1 hora','2 horas':'2 horas','Meio dia':'Medio día','Local / endereço':'Lugar / dirección','Vendedor responsável':'Vendedor responsable','Situação':'Situación','Agendado':'Agendado','Feito':'Hecho','Cancelado':'Cancelado','Atrasado':'Atrasado','Salvar':'Guardar','Fechar':'Cerrar','Apagar':'Borrar',
'Empresa / cliente *':'Empresa / cliente *','Editar cliente':'Editar cliente','Pessoa de contato':'Persona de contacto','WhatsApp ou telefone':'WhatsApp o teléfono','Ramo (ex.: restaurante, farmácia)':'Rubro (ej.: restaurante, farmacia)','Endereço / bairro':'Dirección / barrio','Etapa':'Etapa','Plano de interesse':'Plan de interés','Só na Guia':'Solo en la Guía','Recomendado + link':'Recomendado + link','Destacado':'Destacado','Aliado Tu Delivery':'Aliado Tu Delivery','Destaque no Conecta':'Destacado en Conecta','Outro':'Otro','Valor mensal (Gs.)':'Valor mensual (Gs.)','Próximo contato':'Próximo contacto','Como chegou':'Cómo llegó','Indicação':'Recomendación','Visita na rua':'Visita en la calle','Grupo de WhatsApp':'Grupo de WhatsApp','Site da Guia':'Sitio de la Guía','Cliente antigo':'Cliente antiguo','Anotações':'Notas',
'Data':'Fecha','Resultado':'Resultado','Interessado':'Interesado','Fechou negócio':'Cerró negocio','Pediu retorno':'Pidió seguimiento','Não atendeu':'No atendió','Sem interesse':'Sin interés','Resumo *':'Resumen *','Próximo contato do cliente':'Próximo contacto del cliente','Editar atendimento':'Editar atención',
'Registrar resultado':'Registrar resultado','Como foi?':'¿Cómo fue?','O que aconteceu':'Qué pasó','Manter':'Mantener','Já agendar o retorno?':'¿Agendar ya el seguimiento?','Não':'No','Sim, ligação':'Sí, llamada','Sim, visita':'Sí, visita','Sim, WhatsApp':'Sí, WhatsApp','Sim, reunião':'Sí, reunión','Hora do retorno':'Hora del seguimiento','Concluir':'Concluir',
'Mudar etapa':'Cambiar etapa','✏️ Editar dados':'✏️ Editar datos','Respostas prontas':'Respuestas listas','Histórico':'Historial','Nenhum contato ainda.':'Ningún contacto todavía.','📞 Ligar':'📞 Llamar','📅 Agendar':'📅 Agendar','📝 Registrar contato':'📝 Registrar contacto','Contato':'Contacto','Ramo':'Rubro','Endereço':'Dirección','Vendedor':'Vendedor','Sem cliente':'Sin cliente',
'Novo vendedor':'Nuevo vendedor','Editar acesso':'Editar acceso','Nome *':'Nombre *','Usuário para entrar * (sem espaço)':'Usuario para entrar * (sin espacios)','Senha * (8 ou mais)':'Contraseña * (8 o más)','Nova senha (deixe vazio para manter)':'Nueva contraseña (dejá vacío para mantener)','Permissão':'Permiso','Vendedor: vê só os próprios dados':'Vendedor: ve solo sus datos','Administrador: vê e controla tudo':'Administrador: ve y controla todo','Acesso':'Acceso','Ativo':'Activo','Sem acesso':'Sin acceso','Meta de fechamentos por mês':'Meta de cierres por mes','Senha sugerida já preenchida. Depois de salvar aparece a mensagem pronta para mandar ao vendedor.':'Contraseña sugerida ya cargada. Después de guardar aparece el mensaje listo para mandarle al vendedor.','Acesso pronto ✓':'Acceso listo ✓',
'Trocar minha senha':'Cambiar mi contraseña','Senha atual':'Contraseña actual','Senha nova (8 ou mais)':'Contraseña nueva (8 o más)','Repita a senha nova':'Repetí la contraseña nueva',
'Nome do material *':'Nombre del material *','Editar material':'Editar material','Arquivo: imagem, PDF ou vídeo':'Archivo: imagen, PDF o video','Trocar arquivo (opcional)':'Cambiar archivo (opcional)','Marca':'Marca','Parceria Guia + Conecta':'Alianza Guía + Conecta','Comercial / vendas':'Comercial / ventas','Campanha (ex.: Natal 2026)':'Campaña (ej.: Navidad 2026)','Formato':'Formato','Logo':'Logo','Vídeo':'Video','Apresentação / PDF':'Presentación / PDF','Idioma':'Idioma','Os dois / sem texto':'Los dos / sin texto','Descrição curta':'Descripción corta','Legenda ou texto em português':'Texto en portugués','Legenda ou texto em espanhol':'Texto en español','Visível para a equipe':'Visible para el equipo','Sim':'Sí','Não (rascunho)':'No (borrador)',
'Sem arquivo e só com texto, vira um texto pronto. Formato "Logo", "Vídeo" ou "Apresentação" coloca o material na seção certa.':'Sin archivo y solo con texto, queda como texto listo. El formato "Logo", "Video" o "Presentación" pone el material en la sección correcta.',
'Legenda sugerida':'Texto sugerido','Publicar':'Publicar','Publicar: copia a legenda e abre o compartilhamento do celular (Status do WhatsApp, Instagram, Facebook).':'Publicar: copia el texto y abre el menú de compartir del celular (Estado de WhatsApp, Instagram, Facebook).','✏️ Editar material':'✏️ Editar material','🚫 Ocultar da equipe':'🚫 Ocultar del equipo','👁 Mostrar para a equipe':'👁 Mostrar al equipo','Nenhuma arte com esse filtro.':'Ningún arte con ese filtro.','Carregando materiais…':'Cargando materiales…','Carregando sua agenda…':'Cargando tu agenda…',
'Salvo ✓':'Guardado ✓','Apagado':'Borrado','Registrado ✓':'Registrado ✓','Resultado registrado ✓':'Resultado registrado ✓','Parabéns pelo fechamento! 🎉':'¡Felicitaciones por el cierre! 🎉','Senha trocada ✓':'Contraseña cambiada ✓','Material salvo ✓':'Material guardado ✓','Texto copiado ✓':'Texto copiado ✓','Legenda copiada. Cole na publicação.':'Texto copiado. Pegalo en la publicación.','Oculto para os vendedores':'Oculto para los vendedores','Visível de novo':'Visible de nuevo','Escolha outro horário':'Elegí otro horario','Escolha a data do próximo contato':'Elegí la fecha del próximo contacto','As senhas novas não são iguais':'Las contraseñas nuevas no son iguales','Sessão encerrada. Entre de novo.':'Sesión cerrada. Entrá de nuevo.','Arquivo baixado. Envie pelo app que quiser.':'Archivo descargado. Envialo por la app que quieras.','Texto selecionado: toque e segure para copiar':'Texto seleccionado: tocá y mantené para copiar',
'Apagar mesmo? Não dá para desfazer.':'¿Borrar de verdad? No se puede deshacer.','Apagar o histórico deste celular?':'¿Borrar el historial de este celular?','Toda a equipe':'Todo el equipo','Equipe neste mês':'Equipo este mes','Contatos':'Contactos','Agenda hoje':'Agenda hoy','Fechou':'Cerró','Meta':'Meta','Toque num vendedor para ver só os dados dele.':'Tocá un vendedor para ver solo sus datos.','Meta batida! 🎉':'¡Meta cumplida! 🎉',
'Informe o nome do cliente':'Escribí el nombre del cliente','Informe título e data':'Escribí título y fecha','Informe data e resumo':'Escribí fecha y resumen','Sem permissão':'Sin permiso','Registro não encontrado':'Registro no encontrado','Senha atual incorreta':'Contraseña actual incorrecta','Só o administrador':'Solo el administrador','Usuário ou senha incorretos.':'Usuario o contraseña incorrectos.','Muitas tentativas. Espere 15 minutos.':'Demasiados intentos. Esperá 15 minutos.','Sem conexão. Tente de novo.':'Sin conexión. Probá de nuevo.','Entrando…':'Entrando…','Enviando…':'Enviando…',
'O conteúdo de vendas ainda não foi liberado. Peça para o administrador entrar uma vez na Central com a senha da equipe.':'El contenido de ventas todavía no está habilitado. Pedile al administrador que entre una vez a la Central con la contraseña del equipo.','Abrindo o conteúdo privado…':'Abriendo el contenido privado…','Convite':'Invitación','📷 Trocar foto':'📷 Cambiar foto','📷 Colocar foto':'📷 Poner foto','Tirar foto':'Quitar foto','Imagem inválida':'Imagen inválida','Regras':'Reglas','Sem hora':'Sin hora','sem hora':'sin hora','cancelado':'cancelado','atrasado':'atrasado'};
const ESR=[[/^(.+) · (\d+)$/,(m,a,n)=>(ES[a]||a)+' · '+n],[/^Boa noite, (.+)$/,'Buenas noches, $1'],[/^Bom dia, (.+)$/,'Buen día, $1'],[/^Boa tarde, (.+)$/,'Buenas tardes, $1'],[/^Resultados de (.+)$/,m=>'Resultados de '+m.slice(14).replace(/[A-Za-zÀ-ú]+/g,w=>MES[w]||({'toda':'todo','a':'el','equipe':'equipo'}[w])||w)],[/^(\d+) arte\(s\)$/,'$1 arte(s)'],[/^Olá, (.+)!$/,'¡Hola, $1!'],[/^(Visita|Ligação|Reunião|WhatsApp) \(retorno\)$/,(m,a)=>({Visita:'Visita','Ligação':'Llamada','Reunião':'Reunión',WhatsApp:'WhatsApp'}[a])+' (seguimiento)'],[/^Bom dia, (.+)!$/,'¡Buen día, $1!'],[/^Boa tarde, (.+)!$/,'¡Buenas tardes, $1!'],[/^Em negociação \((\d+)\)(.*)$/,'En negociación ($1)$2'],[/^Desempenho em (.+)$/,'Desempeño en $1'],[/^Taxa de fechamento: (\d+)% dos clientes cadastrados\.$/,'Tasa de cierre: $1% de los clientes registrados.'],
 [/^Todos (\d+)$/,'Todos $1'],[/^Em aberto (\d+)$/,'Abiertos $1'],[/^Novo contato (\d+)$/,'Nuevo contacto $1'],[/^Em contato (\d+)$/,'En contacto $1'],[/^Proposta enviada (\d+)$/,'Propuesta enviada $1'],[/^Negociando (\d+)$/,'Negociando $1'],[/^Fechado (\d+)$/,'Cerrado $1'],[/^Perdido (\d+)$/,'Perdido $1'],
 [/^(\d+) contato\(s\) registrados\.$/,'$1 contacto(s) registrados.'],[/^Compromissos de (.+)$/,'Compromisos de $1'],[/^Compromissos atrasados \((\d+)\)$/,'Compromisos atrasados ($1)'],[/^Clientes para contatar hoje \((\d+)\)$/,'Clientes para contactar hoy ($1)'],[/^Meta do mês: (\d+) de (\d+) fechamentos$/,'Meta del mes: $1 de $2 cierres'],[/^Faltam (\d+)\.$/,'Faltan $1.'],
 [/^Horários livres \(8h às 18h\): (.*)$/,'Horarios libres (8 a 18 h): $1'],[/^(.*): dia livre ✓$/,'$1: día libre ✓'],[/^(.*): (\d+) compromisso\(s\)$/,'$1: $2 compromiso(s)'],[/^Livre: (.*)$/,'Libre: $1'],[/^⚠ Conflito com o horário escolhido$/,'⚠ Choca con el horario elegido'],[/^Etapa do cliente \((.+)\)$/,'Etapa del cliente ($1)'],
 [/^Usuário: (.+) · Administrador \(vê toda a equipe\)$/,'Usuario: $1 · Administrador (ve todo el equipo)'],[/^Usuário: (.+) · Vendedor \(vê só os seus dados\)$/,'Usuario: $1 · Vendedor (ve solo sus datos)'],[/^usuário: (.+)$/,m=>'usuario: '+m.slice(9).replace('administrador','administrador').replace('vendedor','vendedor').replace(/meta (\d+)\/mês/,'meta $1/mes')],
 [/^Mande para (.+)$/,'Mandale a $1'],[/^Buscar “(.+)” nas artes$/,'Buscar “$1” en las artes'],[/^Esse horário já tem compromisso:/,'Ese horario ya tiene un compromiso:'],[/^Contato: (.+)$/,'Contacto: $1'],
 [/^Você tem (\d+) compromisso\(s\) hoje\.(.*)$/,(m,n,r)=>'Tenés '+n+' compromiso(s) hoy.'+r.replace(/ (\d+) cliente\(s\) esperando contato\./,' $1 cliente(s) esperando contacto.')],[/^Nenhum compromisso pendente hoje\.(.*)$/,(m,r)=>'Ningún compromiso pendiente hoy.'+r.replace(/ (\d+) cliente\(s\) esperando contato\./,' $1 cliente(s) esperando contacto.')]];
const MES={janeiro:'enero',fevereiro:'febrero','março':'marzo',abril:'abril',maio:'mayo',junho:'junio',julho:'julio',agosto:'agosto',setembro:'septiembre',outubro:'octubre',novembro:'noviembre',dezembro:'diciembre',Janeiro:'Enero',Fevereiro:'Febrero','Março':'Marzo',Abril:'Abril',Maio:'Mayo',Junho:'Junio',Julho:'Julio',Agosto:'Agosto',Setembro:'Septiembre',Outubro:'Octubre',Novembro:'Noviembre',Dezembro:'Diciembre',Domingo:'Domingo',Segunda:'Lunes','Terça':'Martes',Quarta:'Miércoles',Quinta:'Jueves',Sexta:'Viernes','Sábado':'Sábado',Seg:'Lun',Ter:'Mar',Qua:'Mié',Qui:'Jue',Sex:'Vie','Sáb':'Sáb',Dom:'Dom',Hoje:'Hoy','Amanhã':'Mañana',Ontem:'Ayer',de:'de'};
const dateTr=s=>/^(Domingo|Segunda|Terça|Quarta|Quinta|Sexta|Sábado|Seg|Ter|Qua|Qui|Sex|Sáb|Dom|Hoje|Amanhã|Ontem|Janeiro|Fevereiro|Março|Abril|Maio|Junho|Julho|Agosto|Setembro|Outubro|Novembro|Dezembro)\b/.test(s)?s.replace(/[A-Za-zÀ-ú]+/g,w=>MES[w]||w):null;
function trS(s){if(UL!=='es'||!s)return s;const t=s.trim();if(!t)return s;let r=ES[t];if(r==null){for(const [re,to] of ESR)if(re.test(t)){r=t.replace(re,to);break}}if(r==null)r=dateTr(t);if(r==null&&/ · /.test(t)){const p=t.split(' · ');const q=p.map(x=>ES[x]||dateTr(x)||x);if(q.some((x,i)=>x!==p[i]))r=q.join(' · ')}return r==null?s:s.replace(t,r)}
function trDom(root){if(UL!=='es')return;const w=document.createTreeWalker(root,NodeFilter.SHOW_TEXT);let n;const ns=[];while(n=w.nextNode())ns.push(n);
 ns.forEach(n=>{const p=n.parentElement;if(!p||p.closest('pre,script,style,textarea,.notr'))return;const v=trS(n.nodeValue);if(v!==n.nodeValue)n.nodeValue=v});
 (root.querySelectorAll?[root,...root.querySelectorAll('[placeholder],[title],[aria-label]')]:[]).forEach(e=>{if(!e.getAttribute)return;['placeholder','title','aria-label'].forEach(a=>{const v=e.getAttribute(a);if(v){const t=trS(v);if(t!==v)e.setAttribute(a,t)}})})}
if(UL==='es'){document.documentElement.lang='es';new MutationObserver(ms=>ms.forEach(m=>m.addedNodes.forEach(x=>{if(x.nodeType===1)trDom(x);else if(x.nodeType===3&&x.parentElement)trDom(x.parentElement)}))).observe(document.body,{childList:true,subtree:true});
 const _c=window.confirm.bind(window);window.confirm=m=>_c(String(m).split('\n').map(trS).join('\n').replace('Salvar mesmo assim?','¿Guardar igual?'));document.title='Central del Vendedor · Guía + Conecta'}
function setUL(l){try{localStorage.setItem('eqUI',l);localStorage.setItem('eqL',l)}catch(e){}location.reload()}

/* ---------- cópia que funciona no iPhone ---------- */
function copySync(s){const a=document.createElement('textarea');a.value=s;a.setAttribute('readonly','');a.contentEditable='true';a.style.cssText='position:fixed;top:0;left:0;width:1px;height:1px;opacity:0;font-size:16px;border:0;padding:0';document.body.append(a);
 const r=document.createRange();r.selectNodeContents(a);const sel=getSelection();sel.removeAllRanges();sel.addRange(r);a.focus({preventScroll:true});a.setSelectionRange(0,s.length);let ok=false;try{ok=document.execCommand('copy')}catch(e){}a.remove();sel.removeAllRanges();return ok}
function copy(s,pre){if(copySync(s))return toast('Texto copiado ✓');
 if(navigator.clipboard&&navigator.clipboard.writeText)navigator.clipboard.writeText(s).then(()=>toast('Texto copiado ✓'),()=>sel(pre));else sel(pre)}
function sel(pre){if(pre){const r=document.createRange();r.selectNodeContents(pre);const s=getSelection();s.removeAllRanges();s.addRange(r)}toast('Texto selecionado: toque e segure para copiar')}
const waSend=s=>open('https://wa.me/?text='+encodeURIComponent(s),'_blank');

/* ---------- histórico (neste aparelho) ---------- */
const HK='eqHist';
const hist=()=>{try{return JSON.parse(localStorage.getItem(HK)||'[]')}catch(e){return []}};
function logH(what,ch){const h=hist();h.unshift({d:new Date().toISOString(),w:what,c:ch||''});try{localStorage.setItem(HK,JSON.stringify(h.slice(0,300)))}catch(e){}if(cur==='mais')renderMais()}
const todayKey=()=>new Date().toISOString().slice(0,10);
const postedToday=w=>hist().some(x=>x.d.slice(0,10)===todayKey()&&x.w===w);

/* ---------- caixa de texto pronta ---------- */
function txBox(title,text,tag,logName){const b=el('div','box tx');b.innerHTML='<header><b></b>'+(tag?'<span class="tag">'+tag+'</span>':'')+'</header><pre></pre><div class="row"><button class="btn p f" data-c>'+ic('cp')+'Copiar</button><button class="btn g f" data-w>'+ic('wa')+'WhatsApp</button></div>';
 b.querySelector('b').textContent=title;const pre=b.querySelector('pre');pre.textContent=text;
 b.querySelector('[data-c]').onclick=()=>{copy(text,pre);if(logName)logH(logName,'copiado')};
 b.querySelector('[data-w]').onclick=()=>{waSend(text);if(logName)logH(logName,'WhatsApp')};return b}

/* ---------- compartilhar arquivo ---------- */
async function shareUrl(url,name,title){try{const r=await fetch(url);const bl=await r.blob();const f=new File([bl],name,{type:bl.type});if(navigator.canShare&&navigator.canShare({files:[f]})){await navigator.share({files:[f],title});return true}}catch(e){if(e&&e.name==='AbortError')return false}
 dlUrl(url,name);toast('Arquivo baixado. Envie pelo app que quiser.');return true}
function dlUrl(url,name){const a=document.createElement('a');a.href=url;a.download=name;document.body.append(a);a.click();a.remove()}

/* ===================== HOJE ===================== */
const DN={pt:['Domingo','Segunda','Terça','Quarta','Quinta','Sexta','Sábado'],es:['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado']};
const MN=['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
const NAMES={'g-inst':'Apresentação da Guia','g-serv':'Serviços e negócios','g-idiomas':'Uma Guia, dois idiomas','cx-grupo':'Grupo de vagas','cx-emp':'Conecta: Empregos','cx-g-busco':'Procurando emprego?','cx-opo':'Conecta: Oportunidades','g-com':'Para comerciantes','g-anuncie':'Anuncie na Guia','g-ben':'Benefícios','g-vitrix':'Catálogo Vitrix','g-topo':'Destacado em primeiro','g-comer':'Onde comer agora?','g-aberto':'Aberto agora','g-td':'Tu Delivery','cx-eve':'Conecta: Eventos','cx-agenda':'Agenda de Santa Rita','w-grupo':'Grupo Mercado & Negócios','cx-venda':'Vendendo algo?','cx-cla':'Conecta: Classificados','p-uniao':'Guia + Conecta','g-chega':'Para quem chega','g-util':'Santa Rita útil','cx-com':'Conecta: Comunidade','g-insta':'Siga a Guia','cx-insta':'Siga o Conecta','g-indique':'Indique um negócio'};
const DAYS=[
 {t:'Comunidade e parceria',d:'Mostre a Guia e o Conecta como parte da cidade.',a:['p-uniao','g-chega','g-util','cx-com','g-insta'],
  pt:{g:`Bom domingo, Santa Rita! ☀️\nPrecisa de farmácia de plantão, emergência ou um telefone útil? Está tudo na Guia 👉 guiadesantarita.com\nChegou agora na cidade? Veja o passo a passo 👉 guiadesantarita.com/llegar`,s:`☀️ Domingo em Santa Rita: farmácia de plantão, emergências e telefones úteis na Guia 👉 guiadesantarita.com`,i:`A Guia de Santa Rita e o Conecta Santa Rita, juntos pela nossa cidade 💜\n\n🏪 Negócios, serviços e telefones úteis na Guia\n🤝 Vagas, eventos, classificados e avisos no Conecta\n\n👉 guiadesantarita.com\n#SantaRita #AltoParana #GuiaDeSantaRita #ConectaSantaRita`},
  es:{g:`¡Buen domingo, Santa Rita! ☀️\n¿Necesitás farmacia de turno, emergencias o un teléfono útil? Está todo en la Guía 👉 guiadesantarita.com\n¿Recién llegaste a la ciudad? Mirá el paso a paso 👉 guiadesantarita.com/llegar`,s:`☀️ Domingo en Santa Rita: farmacia de turno, emergencias y teléfonos útiles en la Guía 👉 guiadesantarita.com`,i:`La Guía de Santa Rita y Conecta Santa Rita, juntos por nuestra ciudad 💜\n\n🏪 Negocios, servicios y teléfonos útiles en la Guía\n🤝 Empleos, eventos, clasificados y avisos en Conecta\n\n👉 guiadesantarita.com\n#SantaRita #AltoParana #GuiaDeSantaRita #ConectaSantaRita`}},
 {t:'Vitrine da semana',d:'Comece a semana mostrando os negócios da Guia. Gere a arte ao vivo com os recomendados.',a:['g-inst','g-serv','g-idiomas','g-indique'],live:'rec',
  pt:{g:`Bom dia, Santa Rita! 💜 Começou a semana.\nProcurando comida, serviço, loja ou farmácia? Na Guia você acha e fala direto no WhatsApp 👉 guiadesantarita.com`,s:`🏪 Toda Santa Rita na palma da mão. Procure, veja quem está aberto e chame no WhatsApp 👉 guiadesantarita.com`,i:`Começou a semana! 💜\nNa Guia de Santa Rita você encontra comércios, serviços, gastronomia e saúde da cidade, com contato direto pelo WhatsApp. Em português e espanhol.\n\n👉 guiadesantarita.com\n#SantaRita #ComercioLocal #GuiaDeSantaRita`},
  es:{g:`¡Buen día, Santa Rita! 💜 Arrancó la semana.\n¿Buscás comida, un servicio, una tienda o una farmacia? En la Guía lo encontrás y escribís directo por WhatsApp 👉 guiadesantarita.com`,s:`🏪 Toda Santa Rita en la palma de tu mano. Buscá, mirá quién está abierto y escribí por WhatsApp 👉 guiadesantarita.com`,i:`¡Arrancó la semana! 💜\nEn la Guía de Santa Rita encontrás comercios, servicios, gastronomía y salud de la ciudad, con contacto directo por WhatsApp. En español y portugués.\n\n👉 guiadesantarita.com\n#SantaRita #ComercioLocal #GuiaDeSantaRita`}},
 {t:'Empregos e oportunidades',d:'Dia de divulgar o grupo de vagas e o Conecta.',a:['cx-grupo','cx-g-busco','cx-emp','cx-opo','cx-insta'],
  pt:{g:`💼 Procurando emprego ou contratando em Santa Rita?\nEntre no grupo de vagas Conecta Santa Rita | Empleos y Oportunidades 👉 guiadesantarita.com/empleos\nPublicar vaga no Conecta é grátis 👉 guiadesantarita.com/conecta`,s:`💼 Vagas novas em Santa Rita todo dia. Entre no grupo 👉 guiadesantarita.com/empleos`,i:`💼 Sua próxima vaga pode estar aqui.\n\nNo grupo Conecta Santa Rita | Empleos y Oportunidades chegam vagas, cursos e oportunidades da cidade direto no seu WhatsApp. Empresas publicam grátis.\n\n👉 guiadesantarita.com/empleos\n#VagasSantaRita #EmpregoSantaRita #ConectaSantaRita`},
  es:{g:`💼 ¿Buscás trabajo o estás contratando en Santa Rita?\nEntrá al grupo de empleos Conecta Santa Rita | Empleos y Oportunidades 👉 guiadesantarita.com/empleos\nPublicar una vacante en Conecta es gratis 👉 guiadesantarita.com/conecta`,s:`💼 Empleos nuevos en Santa Rita todos los días. Entrá al grupo 👉 guiadesantarita.com/empleos`,i:`💼 Tu próximo empleo puede estar acá.\n\nEn el grupo Conecta Santa Rita | Empleos y Oportunidades llegan empleos, cursos y oportunidades de la ciudad directo a tu WhatsApp. Las empresas publican gratis.\n\n👉 guiadesantarita.com/empleos\n#EmpleosSantaRita #ConectaSantaRita`}},
 {t:'Para comerciantes',d:'Convide negócios para entrar e aparecer mais na Guia.',a:['g-com','g-anuncie','g-ben','g-vitrix','g-topo'],
  pt:{g:`📣 Tem um negócio em Santa Rita?\nApareça na Guia para quem procura na cidade, com botão direto para o seu WhatsApp e link próprio para o Instagram.\nFale com a gente 👉 wa.me/595982086171`,s:`📣 Seu negócio visto por toda Santa Rita. Fale com a Guia 👉 wa.me/595982086171`,i:`📣 Seu negócio na vitrine de Santa Rita.\n\nNa Guia, quem procura encontra o seu negócio, vê se está aberto e fala direto no seu WhatsApp. Você ainda ganha um link próprio para a bio do Instagram.\n\nPlanos 👉 guiadesantarita.com/anunciar\nWhatsApp 0982 086 171\n#ComercioLocal #SantaRita #GuiaDeSantaRita`},
  es:{g:`📣 ¿Tenés un negocio en Santa Rita?\nAparecé en la Guía para quien busca en la ciudad, con botón directo a tu WhatsApp y link propio para el Instagram.\nHablá con nosotros 👉 wa.me/595982086171`,s:`📣 Tu negocio visto por toda Santa Rita. Hablá con la Guía 👉 wa.me/595982086171`,i:`📣 Tu negocio en la vidriera de Santa Rita.\n\nEn la Guía, quien busca encuentra tu negocio, ve si estás abierto y te escribe directo al WhatsApp. Además tenés un link propio para la bio del Instagram.\n\nPlanes 👉 guiadesantarita.com/anunciar\nWhatsApp 0982 086 171\n#ComercioLocal #SantaRita #GuiaDeSantaRita`}},
 {t:'Onde comer',d:'À tarde, gere a arte ao vivo "Janta hoje" com quem abre à noite.',a:['g-comer','g-aberto','g-td'],live:'jan',
  pt:{g:`🍽️ O que vamos jantar hoje?\nNa Guia você vê quem está aberto agora, por horário: almoço, lanche e janta 👉 guiadesantarita.com\nPrefere em casa? Tu Delivery 👉 0982 086 171`,s:`🍽️ Bateu a fome? Veja quem está aberto agora 👉 guiadesantarita.com`,i:`Bateu a fome? 🍽️\nNa Guia de Santa Rita você vê onde comer agora: café da manhã, almoço, lanche e janta, com quem está aberto neste momento.\n\n👉 guiadesantarita.com\n#OndeComer #SantaRita #GuiaDeSantaRita`},
  es:{g:`🍽️ ¿Qué cenamos hoy?\nEn la Guía ves quién está abierto ahora, por horario: almuerzo, merienda y cena 👉 guiadesantarita.com\n¿Preferís en casa? Tu Delivery 👉 0982 086 171`,s:`🍽️ ¿Con hambre? Mirá quién está abierto ahora 👉 guiadesantarita.com`,i:`¿Con hambre? 🍽️\nEn la Guía de Santa Rita ves dónde comer ahora: desayuno, almuerzo, merienda y cena, con quién está abierto en este momento.\n\n👉 guiadesantarita.com\n#DondeComer #SantaRita #GuiaDeSantaRita`}},
 {t:'Eventos do fim de semana',d:'Mostre a Agenda e convide a divulgar eventos de graça.',a:['cx-agenda','cx-eve'],
  pt:{g:`📅 O que tem para fazer neste fim de semana em Santa Rita?\nVeja a Agenda 👉 guiadesantarita.com/conecta/agenda\nVai organizar um evento? Divulgue grátis no Conecta.`,s:`📅 Fim de semana em Santa Rita: veja a Agenda 👉 guiadesantarita.com/conecta/agenda`,i:`📅 Tudo o que acontece em Santa Rita, num lugar só.\n\nNa Agenda do Conecta você vê os próximos eventos, com filtro por data, bairro e entrada gratuita. Organiza um evento? Divulgue grátis!\n\n👉 guiadesantarita.com/conecta/agenda\n#EventosSantaRita #ConectaSantaRita`},
  es:{g:`📅 ¿Qué hay para hacer este fin de semana en Santa Rita?\nMirá la Agenda 👉 guiadesantarita.com/conecta/agenda\n¿Organizás un evento? Difundilo gratis en Conecta.`,s:`📅 Fin de semana en Santa Rita: mirá la Agenda 👉 guiadesantarita.com/conecta/agenda`,i:`📅 Todo lo que pasa en Santa Rita, en un solo lugar.\n\nEn la Agenda de Conecta ves los próximos eventos, con filtro por fecha, barrio y entrada gratuita. ¿Organizás un evento? ¡Difundilo gratis!\n\n👉 guiadesantarita.com/conecta/agenda\n#EventosSantaRita #ConectaSantaRita`}},
 {t:'Classificados e grupo',d:'Dia de compra e venda: convide para o grupo Mercado & Negócios.',a:['w-grupo','cx-venda','cx-cla'],live:'td',
  pt:{g:`🛍️ Sábado de compra e venda!\nAnuncie o que você vende no grupo Mercado & Negócios (lembre: foto e preço) e também grátis nos Classificados do Conecta 👉 guiadesantarita.com/conecta/classificados`,s:`🛍️ Compra e venda em Santa Rita: entre no grupo 👉 guiadesantarita.com/grupo`,i:`🛍️ Vendendo alguma coisa?\n\nAnuncie grátis nos Classificados do Conecta Santa Rita, com fotos e preço, e entre no grupo Mercado & Negócios.\n\n👉 guiadesantarita.com/grupo\n#ClassificadosSantaRita #SantaRita`},
  es:{g:`🛍️ ¡Sábado de compra y venta!\nOfrecé lo que vendés en el grupo Mercado & Negocios (acordate: foto y precio) y también gratis en los Clasificados de Conecta 👉 guiadesantarita.com/conecta/clasificados`,s:`🛍️ Compra y venta en Santa Rita: entrá al grupo 👉 guiadesantarita.com/grupo`,i:`🛍️ ¿Estás vendiendo algo?\n\nAnunciá gratis en los Clasificados de Conecta Santa Rita, con fotos y precio, y entrá al grupo Mercado & Negocios.\n\n👉 guiadesantarita.com/grupo\n#ClasificadosSantaRita #SantaRita`}}
];
const week=d=>{const t=new Date(Date.UTC(d.getFullYear(),d.getMonth(),d.getDate()));const n=(t.getUTCDay()+6)%7;t.setUTCDate(t.getUTCDate()-n+3);const f=new Date(Date.UTC(t.getUTCFullYear(),0,4));return 1+Math.round(((t-f)/864e5-3+((f.getUTCDay()+6)%7))/7)};
let dayOff=0;
function renderHoje(){const s=$('#t-hoje');s.innerHTML='';const now=new Date();const d=new Date(now.getTime()+dayOff*864e5);const wd=d.getDay(),D=DAYS[wd],w=week(d);
 const top=el('div','day');top.innerHTML='<small>'+DN.pt[wd]+', '+d.getDate()+' de '+MN[d.getMonth()]+(dayOff?' · '+(dayOff>0?'amanhã':'ontem'):' · hoje')+'</small><h2></h2><p></p><div class="row"><button class="btn s t" data-p style="background:rgba(255,255,255,.16);color:#fff">‹ Ontem</button><button class="btn s t" data-h style="background:rgba(255,255,255,.16);color:#fff">Hoje</button><button class="btn s t" data-n style="background:rgba(255,255,255,.16);color:#fff">Amanhã ›</button></div>';
 top.querySelector('h2').textContent=D.t;top.querySelector('p').textContent=D.d;
 top.querySelector('[data-p]').onclick=()=>{dayOff=Math.max(-1,dayOff-1);renderHoje()};top.querySelector('[data-h]').onclick=()=>{dayOff=0;renderHoje()};top.querySelector('[data-n]').onclick=()=>{dayOff=Math.min(1,dayOff+1);renderHoje()};
 s.append(top);s.append(langSeg(renderHoje));
 const ids=[0,1].map(i=>D.a[(w+i)%D.a.length]);
 s.append(el('h3','','1. Arte do dia'));const g=el('div','arts');
 ids.forEach(id=>{const c=el('div','art');const nm=NAMES[id]||id;const dn=(f)=>id+'-'+f+'-'+L+'.jpg';
  c.innerHTML='<img loading="lazy" alt=""><b></b><div class="row"><button class="btn p s f" data-s>'+ic('sh')+'Enviar</button><button class="btn s" data-d title="Baixar">'+ic('dl')+'</button></div><div class="seg" style="margin-top:0"><button data-f="story" aria-pressed="true">Status</button><button data-f="feed" aria-pressed="false">Feed</button><button data-f="sq" aria-pressed="false">Quadrado</button></div>';
  let f='story';const im=c.querySelector('img');const upd=()=>{im.src=A+'pv/'+id+'-'+f+'-'+L+'.webp';im.style.aspectRatio=f==='story'?'9/16':f==='feed'?'4/5':'1/1';c.querySelectorAll('[data-f]').forEach(b=>b.setAttribute('aria-pressed',b.dataset.f===f))};upd();
  c.querySelector('b').textContent=nm+(postedToday('arte '+id)?' ✓':'');
  c.querySelectorAll('[data-f]').forEach(b=>b.onclick=()=>{f=b.dataset.f;upd()});
  c.querySelector('[data-s]').onclick=async()=>{if(await shareUrl(A+dn(f),dn(f),nm))logH('arte '+id,f)};
  c.querySelector('[data-d]').onclick=()=>{dlUrl(A+dn(f),dn(f));logH('arte '+id,'baixada')};g.append(c)});
 s.append(g);
 if(D.live){const lv=el('div','box');const LN={rec:'Recomendados da Guia',jan:'Janta hoje',td:'Aliados Tu Delivery'};lv.innerHTML='<b>✨ Arte ao vivo de hoje: '+LN[D.live]+'</b><p class="note">Feita na hora com os negócios reais da Guia.</p><div class="row"><button class="btn y f">'+ic('img')+'Criar agora</button></div>';lv.querySelector('button').onclick=()=>{go('arte');setMode(D.live)};s.append(lv)}
 s.append(el('h3','','2. Textos do dia'));
 s.append(txBox('Para o grupo de WhatsApp',D[L].g,'Grupo','texto grupo '+wd));
 s.append(txBox('Para o Status',D[L].s,'Status','texto status '+wd));
 s.append(txBox('Legenda do Instagram',D[L].i,'Instagram','texto instagram '+wd));
 const mk=el('div','box');const k='dia '+todayKey();mk.innerHTML='<b>3. Pronto?</b><p class="note">Marque quando terminar de postar. Fica no Histórico (aba Mais) deste celular.</p><div class="row"><button class="btn f '+(postedToday(k)?'done':'g')+'">'+ic('ok')+(postedToday(k)?'Já marcado hoje':'Marcar o dia como postado')+'</button></div>';
 mk.querySelector('button').onclick=()=>{if(!postedToday(k)){logH(k,D.t);toast('Marcado ✓');renderHoje()}};if(!dayOff)s.append(mk)}
function langSeg(cb){const d=el('div','seg');d.innerHTML='<button data-l="pt">🇧🇷 Português</button><button data-l="es">🇵🇾 Español</button>';d.querySelectorAll('button').forEach(b=>{b.setAttribute('aria-pressed',b.dataset.l===L);b.onclick=()=>{L=b.dataset.l;try{localStorage.setItem('eqL',L)}catch(e){}cb()}});return d}

/* ===================== CRIAR ARTE (negócios reais) ===================== */
let BIZ=null,BIZerr='',mode='novo',fmt='story',picked=[];
const MODES={novo:['Novo na Guia',1],abe:['Abertos agora',9],jan:['Janta hoje',9],rec:['Recomendados',9],td:['Aliados Tu Delivery',9],vit:['Vitrine (você escolhe)',9]};
const toM=s=>{const m=/^(\d{1,2}):(\d{2})$/.exec(String(s||''));return m?+m[1]*60+ +m[2]:null};
function openAt(days,d,min){if(!Array.isArray(days)||days.length!==7)return false;const n=min!=null?min:d.getHours()*60+d.getMinutes(),wd=d.getDay();
 const ivs=x=>!x||!x.on?[]:[x.a,x.b].filter(r=>Array.isArray(r)&&toM(r[0])!=null&&toM(r[1])!=null).map(r=>{const a=toM(r[0]);let b=toM(r[1]);if(b<=a)b+=1440;return [a,b]});
 for(const [a,b] of ivs(days[wd]))if(n>=a&&n<b)return true;for(const [a,b] of ivs(days[(wd+6)%7]))if(b>1440&&n<b-1440)return true;return false}
async function loadBiz(){if(BIZ)return BIZ;try{const r=await fetch('/sitio/guia.php?g=1',{cache:'no-store'});const j=await r.json();
 BIZ=(j.dir||[]).filter(x=>x&&x.n&&!x.tc).map(x=>({id:String(x.id),n:String(x.n).trim(),d:String(x.d||'').trim(),dP:String(x.dP||x.d||'').trim(),wa:String(x.wa||''),g:x.g||'',lg:/^\/sitio\/gimg\.php\?/.test(x.lg||'')?x.lg:'',dy:Array.isArray(x.dy)&&x.dy.length===7?x.dy:null,td:!!x.td,pago:!!(x.pr||x.dp||x.po||x.rc),dest:!!(x.dp||x.po)})).sort((a,b)=>a.n.localeCompare(b.n,'pt'))}catch(e){BIZerr='Não consegui carregar os negócios da Guia agora. Confira a internet e toque em Tentar de novo.';BIZ=null}return BIZ}
function auto(m){const B=BIZ||[],d=new Date();
 if(m==='abe')return B.filter(b=>openAt(b.dy,d)).sort((a,b)=>(b.pago-a.pago)||(b.td-a.td)).slice(0,9).map(b=>b.id);
 if(m==='jan')return B.filter(b=>b.g==='food'&&openAt(b.dy,d,20*60+30)).sort((a,b)=>(b.pago-a.pago)||(b.td-a.td)).slice(0,9).map(b=>b.id);
 if(m==='rec')return B.filter(b=>b.pago).sort((a,b)=>b.dest-a.dest).slice(0,9).map(b=>b.id);
 if(m==='td')return B.filter(b=>b.td).slice(0,9).map(b=>b.id);
 return picked.filter(id=>B.some(b=>b.id===id)).slice(0,MODES[m][1])}
function setMode(m){mode=m;picked=auto(m);renderArte()}
const fmtWa=w=>{const s=String(w).replace(/\D/g,'');if(s.startsWith('595')&&s.length>=11)return '0'+s.slice(3,6)+' '+s.slice(6,9)+' '+s.slice(9);if(s.startsWith('55'))return '+55 '+s.slice(2,4)+' '+s.slice(4);return s};
async function renderArte(){const s=$('#t-arte');s.innerHTML='<h2>Criar arte</h2><p class="sub">Com os negócios reais da Guia, na hora. Escolha o tipo, o formato e o idioma.</p>';
 const ch=el('div','chips');Object.entries(MODES).forEach(([k,v])=>{const b=el('button','',v[0]);b.setAttribute('aria-pressed',k===mode);b.onclick=()=>setMode(k);ch.append(b)});s.append(ch);
 const fs=el('div','seg');[['story','Status / Story'],['feed','Feed'],['sq','Quadrado']].forEach(([k,t])=>{const b=el('button','',t);b.setAttribute('aria-pressed',k===fmt);b.onclick=()=>{fmt=k;renderArte()};fs.append(b)});s.append(fs);s.append(langSeg(renderArte));
 if(!BIZ){s.append(el('p','empty','Carregando negócios da Guia…'));await loadBiz();if(!BIZ){s.innerHTML+='';const e=el('div','box');e.innerHTML='<p>'+BIZerr+'</p><div class="row"><button class="btn p">Tentar de novo</button></div>';e.querySelector('button').onclick=renderArte;s.lastChild.replaceWith(e);return}if(!picked.length&&mode!=='novo'&&mode!=='vit')picked=auto(mode);s.lastChild.remove()}
 const max=MODES[mode][1];
 const info=el('p','note');info.textContent=mode==='novo'?'Escolha 1 negócio.':mode==='vit'?'Escolha até 9 negócios.':'Já marquei os negócios certos. Você pode trocar (até 9).';s.append(info);
 const q=el('input','q');q.placeholder='Buscar negócio';q.type='search';s.append(q);const bl=el('div','bl');s.append(bl);
 const draw=()=>{const v=q.value.trim().toLowerCase();bl.innerHTML='';const list=BIZ.filter(b=>!v||(b.n+' '+b.d).toLowerCase().includes(v));
  const ord=list.sort((a,b)=>(picked.includes(b.id)-picked.includes(a.id)));ord.slice(0,200).forEach(b=>{const lb=el('label');lb.innerHTML=(b.lg?'<img loading="lazy" alt="">':'<i></i>')+'<span><b></b><small></small></span><input type="'+(max===1?'radio':'checkbox')+'" name="bz">';
   if(b.lg)lb.querySelector('img').src=b.lg;else lb.querySelector('i').textContent=b.n[0];lb.querySelector('b').textContent=b.n;lb.querySelector('small').textContent=(L==='pt'?b.dP:b.d)+(b.dy&&openAt(b.dy,new Date())?' · aberto agora':'');
   const inp=lb.querySelector('input');inp.checked=picked.includes(b.id);inp.onchange=()=>{if(max===1)picked=[b.id];else if(inp.checked){if(picked.length>=max){inp.checked=false;return toast('Máximo de '+max+' negócios')}picked.push(b.id)}else picked=picked.filter(x=>x!==b.id);paint()};bl.append(lb)});
  if(!ord.length)bl.innerHTML='<p class="empty">Nenhum negócio encontrado.</p>'};
 q.oninput=draw;draw();
 const cvw=el('div','cv');const cv=document.createElement('canvas');cvw.append(cv);s.append(cvw);
 const act=el('div','row');act.innerHTML='<button class="btn p f" data-s>'+ic('sh')+'Enviar</button><button class="btn f" data-d>'+ic('dl')+'Baixar</button>';s.append(act);
 const txw=el('div');s.append(txw);
 let busy=0;async function paint(){const my=++busy;const sel=picked.map(id=>BIZ.find(b=>b.id===id)).filter(Boolean);await drawArt(cv,sel);if(my!==busy)return;
  txw.innerHTML='';if(sel.length)txw.append(txBox('Texto para acompanhar a arte',artText(sel),L.toUpperCase(),'texto arte '+mode))}
 const fname=()=>'guia-'+({novo:'novo-na-guia',abe:'abertos-agora',jan:'janta-hoje',rec:'recomendados',td:'aliados-tu-delivery',vit:'vitrine'}[mode])+'-'+fmt+'-'+L+'.png';
 act.querySelector('[data-d]').onclick=()=>{if(!picked.length)return toast('Escolha pelo menos 1 negócio');cv.toBlob(b=>{const u=URL.createObjectURL(b);dlUrl(u,fname());setTimeout(()=>URL.revokeObjectURL(u),4000);logH('arte ao vivo: '+MODES[mode][0],'baixada')},'image/png')};
 act.querySelector('[data-s]').onclick=()=>{if(!picked.length)return toast('Escolha pelo menos 1 negócio');cv.toBlob(async b=>{const f=new File([b],fname(),{type:'image/png'});try{if(navigator.canShare&&navigator.canShare({files:[f]})){await navigator.share({files:[f]});logH('arte ao vivo: '+MODES[mode][0],'enviada');return}}catch(e){if(e.name==='AbortError')return}const u=URL.createObjectURL(b);dlUrl(u,fname());logH('arte ao vivo: '+MODES[mode][0],'baixada')},'image/png')};
 paint()}
function artText(sel){const pt=L==='pt';const nm=sel.map(b=>'• '+b.n+(b.wa?' · WhatsApp '+fmtWa(b.wa):'')).join('\n');
 if(mode==='novo'){const b=sel[0];return pt?`🎉 Novo na Guia de Santa Rita: *${b.n}*${b.dP?' ('+b.dP+')':''}!\n${b.wa?'Fale direto no WhatsApp: '+fmtWa(b.wa)+'\n':''}Veja na Guia 👉 guiadesantarita.com`:`🎉 Nuevo en la Guía de Santa Rita: *${b.n}*${b.d?' ('+b.d+')':''}!\n${b.wa?'Escribiles directo por WhatsApp: '+fmtWa(b.wa)+'\n':''}Miralo en la Guía 👉 guiadesantarita.com`}
 const H={abe:pt?'🟢 Abertos agora em Santa Rita':'🟢 Abiertos ahora en Santa Rita',jan:pt?'🍽️ O que vamos jantar hoje?':'🍽️ ¿Qué cenamos hoy?',rec:pt?'⭐ Recomendados pela Guia':'⭐ Recomendados por la Guía',td:pt?'🛵 Aliados Tu Delivery':'🛵 Aliados Tu Delivery',vit:pt?'🏪 Vitrine da semana na Guia':'🏪 Vidriera de la semana en la Guía'}[mode];
 return H+'\n\n'+nm+'\n\n'+(mode==='td'?(pt?'Peça pela Tu Delivery 👉 0982 086 171\n':'Pedí por Tu Delivery 👉 0982 086 171\n'):'')+(pt?'Veja todos na Guia 👉 guiadesantarita.com':'Mirá todos en la Guía 👉 guiadesantarita.com')}
const IMC={};const loadImg=src=>IMC[src]||(IMC[src]=new Promise(ok=>{const i=new Image();i.onload=()=>ok(i);i.onerror=()=>ok(null);i.src=src}));
function rr(c,x,y,w,h,r){c.beginPath();c.moveTo(x+r,y);c.arcTo(x+w,y,x+w,y+h,r);c.arcTo(x+w,y+h,x,y+h,r);c.arcTo(x,y+h,x,y,r);c.arcTo(x,y,x+w,y,r);c.closePath()}
function fitText(c,t,max,size,weight){let s=size;do{c.font=weight+' '+s+'px "Red Hat Display",sans-serif';if(c.measureText(t).width<=max)break;s-=2}while(s>14);return s}
function wrap(c,t,max){const w=t.split(' ');const L2=[];let l='';w.forEach(x=>{const tt=l?l+' '+x:x;if(c.measureText(tt).width>max&&l){L2.push(l);l=x}else l=tt});if(l)L2.push(l);return L2}
function contain(c,img,x,y,w,h){const r=Math.min(w/img.width,h/img.height);const iw=img.width*r,ih=img.height*r;c.drawImage(img,x+(w-iw)/2,y+(h-ih)/2,iw,ih)}
async function drawArt(cv,sel){const W=1080,H=fmt==='story'?1920:fmt==='feed'?1350:1080;cv.width=W;cv.height=H;const c=cv.getContext('2d');const pt=L==='pt';
 try{await Promise.all([document.fonts.load('900 60px "Red Hat Display"'),document.fonts.load('700 40px "Red Hat Display"'),document.fonts.load('500 30px "Red Hat Display"')])}catch(e){}
 let g=c.createLinearGradient(0,0,0,H);g.addColorStop(0,'#3A0A6A');g.addColorStop(.8,'#24073F');g.addColorStop(1,'#1C0532');c.fillStyle=g;c.fillRect(0,0,W,H);
 g=c.createRadialGradient(W/2,H*.42,0,W/2,H*.42,W*.8);g.addColorStop(0,'rgba(138,43,226,.85)');g.addColorStop(1,'rgba(138,43,226,0)');c.fillStyle=g;c.fillRect(0,0,W,H);
 const sm=fmt==='sq';const pad=sm?60:70;let y=sm?50:fmt==='feed'?60:90;
 const logo=await loadImg(A+'marca/guia-santa-rita-logo-branco.png');if(logo){const lh=sm?96:120;contain(c,logo,W/2-300,y,600,lh);y+=lh+(sm?20:34)}
 const PILL={novo:pt?'NOVO NA GUIA':'NUEVO EN LA GUÍA',abe:pt?'ABERTOS AGORA':'ABIERTOS AHORA',jan:pt?'JANTA HOJE':'CENA DE HOY',rec:pt?'RECOMENDADOS PELA GUIA':'RECOMENDADOS POR LA GUÍA',td:'ALIADOS TU DELIVERY',vit:pt?'VITRINE DA SEMANA':'VIDRIERA DE LA SEMANA'}[mode];
 c.font='900 '+(sm?30:34)+'px "Red Hat Display",sans-serif';const pw=c.measureText(PILL).width+56,ph=sm?54:62;rr(c,W/2-pw/2,y,pw,ph,ph/2);c.fillStyle='#FFC21A';c.fill();c.fillStyle='#24093F';c.textAlign='center';c.textBaseline='middle';c.fillText(PILL,W/2,y+ph/2+2);y+=ph+(sm?24:36);
 const TT={novo:[pt?'Chegou na Guia':'Llegó a la Guía',pt?'de Santa Rita':'de Santa Rita'],abe:[pt?'Quem está aberto':'Quién está abierto',pt?'agora em Santa Rita':'ahora en Santa Rita'],jan:[pt?'O que vamos':'¿Qué cenamos',pt?'jantar hoje?':'hoy?'],rec:[pt?'Os recomendados':'Los recomendados',pt?'pela Guia':'por la Guía'],td:[pt?'Peça dos aliados':'Pedí de los aliados',pt?'Tu Delivery':'Tu Delivery'],vit:[pt?'Vitrine da semana':'Vidriera de la semana',pt?'na Guia':'en la Guía']}[mode];
 const ts=sm?62:fmt==='feed'?70:84;c.font='900 '+ts+'px "Red Hat Display",sans-serif';c.fillStyle='#fff';c.fillText(TT[0],W/2,y+ts/2);y+=ts*1.05;c.fillStyle='#FFC21A';c.fillText(TT[1],W/2,y+ts/2);y+=ts+(sm?26:44);
 const foot=sm?150:fmt==='feed'?170:220;const bot=H-pad-foot;
 if(!sel.length){c.fillStyle='rgba(255,255,255,.8)';c.font='700 38px "Red Hat Display",sans-serif';c.fillText(pt?'Escolha os negócios na lista':'Elegí los negocios en la lista',W/2,(y+bot)/2)}
 else if(mode==='novo'){const b=sel[0];const cw=W-pad*2,chh=bot-y-10;rr(c,pad,y,cw,chh,44);c.fillStyle='#fff';c.fill();
  const img=b.lg?await loadImg(b.lg):null;const lhh=Math.min(chh*.46,520);const cat=pt?b.dP:b.d;const bh=sm?84:100;const tot=lhh+20+(sm?60:70)+16+(cat?60:0)+(b.wa?bh+10:0);const y0=y+Math.max(30,(chh-tot)/2);
  if(img)contain(c,img,pad+60,y0,cw-120,lhh);else{c.fillStyle='#F1E8FB';rr(c,W/2-140,y0+lhh/2-140,280,280,60);c.fill();c.fillStyle='#7A12C4';c.font='900 150px "Red Hat Display",sans-serif';c.fillText(b.n[0].toUpperCase(),W/2,y0+lhh/2+8)}
  let yy=y0+20+lhh;c.fillStyle='#24093F';const ns=fitText(c,b.n,cw-80,sm?60:70,900);c.fillText(b.n,W/2,yy+ns/2);yy+=ns+16;if(cat){c.fillStyle='#6B5C80';fitText(c,cat,cw-100,sm?32:38,700);c.fillText(cat,W/2,yy+20);yy+=60}
  if(b.wa){const bw=cw-120;const by=Math.min(yy+10,y+chh-bh-36);rr(c,pad+60,by,bw,bh,bh/2);c.fillStyle='#1FAF54';c.fill();c.fillStyle='#fff';const wt=(pt?'WhatsApp ':'WhatsApp ')+fmtWa(b.wa);fitText(c,wt,bw-60,sm?40:46,900);c.fillText(wt,W/2,by+bh/2+2)}}
 else{const n=sel.length,cols=n<=4?2:3,rows=Math.ceil(n/cols);const gap=sm?18:22,gw=W-pad*2;const cw=(gw-gap*(cols-1))/cols;const avail=bot-y;const chh=Math.min((avail-gap*(rows-1))/rows,cw*1.1);const gy=y+(avail-(chh*rows+gap*(rows-1)))/2;
  for(let i=0;i<n;i++){const b=sel[i],r=Math.floor(i/cols),cc=i%cols;const inRow=Math.min(cols,n-r*cols);const off=(cols-inRow)*(cw+gap)/2;const x=pad+off+cc*(cw+gap),yy=gy+r*(chh+gap);
   rr(c,x,yy,cw,chh,28);c.fillStyle='#fff';c.fill();const img=b.lg?await loadImg(b.lg):null;const ih=chh*.56;
   if(img)contain(c,img,x+18,yy+16,cw-36,ih-10);else{c.fillStyle='#7A12C4';c.font='900 '+Math.round(ih*.5)+'px "Red Hat Display",sans-serif';c.fillText(b.n[0].toUpperCase(),x+cw/2,yy+ih/2+8)}
   c.fillStyle='#24093F';const fz=cols===2?34:28,lhN=fz*1.12,area=chh-ih-10;c.font='900 '+fz+'px "Red Hat Display",sans-serif';let ls=wrap(c,b.n,cw-24);if(area<lhN*2.1||ls.length===1)ls=[b.n];ls=ls.slice(0,2);const y1=yy+ih+(area-ls.length*lhN)/2;ls.forEach((t,k)=>{fitText(c,t,cw-24,fz,900);c.fillText(t,x+cw/2,y1+(k+.5)*lhN)})}}
 // rodapé
 const fy=H-pad-foot+20;rr(c,pad,fy,W-pad*2,foot-20,30);c.fillStyle='rgba(255,255,255,.1)';c.fill();
 const qr=await loadImg(A+'qr/qr-guia-santa-rita.png');const qs=foot-60;if(qr){rr(c,pad+20,fy+20,qs,qs,16);c.fillStyle='#fff';c.fill();c.drawImage(qr,pad+28,fy+28,qs-16,qs-16)}
 c.textAlign='left';const tx=pad+40+qs;c.fillStyle='rgba(255,255,255,.85)';c.font='500 '+(sm?24:28)+'px "Red Hat Display",sans-serif';c.fillText(mode==='td'?(pt?'Peça pela Tu Delivery':'Pedí por Tu Delivery'):(pt?'Veja todos na Guia':'Mirá todos en la Guía'),tx,fy+(foot-20)/2-(sm?22:28));
 c.fillStyle='#fff';const big=mode==='td'?'0982 086 171':SITE;fitText(c,big,W-pad*2-qs-70,sm?42:50,900);c.fillText(big,tx,fy+(foot-20)/2+(sm?18:22));c.textAlign='center'}

/* ===================== RESPOSTAS ===================== */
let R=[]; /* respostas com preços: vêm criptografadas (equipe.enc.json); fonte em /mnt/project-files/guia/equipe/privado.json */
let RQ='';function renderResp(){const s=$('#t-resp');s.innerHTML='<h2>Vendas</h2><p class="sub">Planos, preços, argumentos e artes de venda. Toque em Copiar e cole na conversa.</p>';
 if(!R.length){s.append(el('p','empty',NOK?'O conteúdo de vendas ainda não foi liberado. Peça para o administrador entrar uma vez na Central com a senha da equipe.':'Abrindo o conteúdo privado…'));return}
 if(ART.length){s.append(el('h3','','Artes de venda (com preços)'));const g=el('div','arts');ART.forEach(a=>{const c=el('div','art');c.innerHTML='<img alt=""><b></b><small class="note" style="margin:0"></small><div class="row"><button class="btn p s f" data-s>'+ic('sh')+'Enviar</button><button class="btn s" data-d>'+ic('dl')+'</button></div>';const im=c.querySelector('img');im.src=a.u;im.style.aspectRatio=/Feed/.test(a.d)?'4/5':'9/16';c.querySelector('b').textContent=a.t;c.querySelector('small').textContent=a.d;
  c.querySelector('[data-s]').onclick=async()=>{if(await shareUrl(a.u,a.n,a.t))logH('arte de venda: '+a.t,'enviada')};c.querySelector('[data-d]').onclick=()=>{dlUrl(a.u,a.n);logH('arte de venda: '+a.t,'baixada')};g.append(c)});s.append(g)}
 s.append(langSeg(renderResp));
 const q=el('input','q');q.type='search';q.placeholder='Buscar resposta (ex.: preço, golpe, vaga)';q.style.marginTop='10px';s.append(q);const w=el('div');s.append(w);
 const draw=()=>{const v=q.value.trim().toLowerCase();w.innerHTML='';R.forEach(([cat,items])=>{const its=items.filter(it=>!v||(it[0]+' '+it[1]+' '+it[2]).toLowerCase().includes(v));if(!its.length)return;w.append(el('h3','',cat));its.forEach(it=>w.append(txBox(it[0],L==='pt'?it[1]:it[2],L.toUpperCase(),'resposta: '+it[0])))});if(!w.children.length)w.innerHTML='<p class="empty">Nada encontrado.</p>'};
 if(RQ){q.value=RQ;RQ=''}q.oninput=draw;draw()}

/* ===================== GRUPOS ===================== */
const GR=[{cx:0,n:'Guia Santa Rita | Mercado & Negócios',u:G1,s:'guiadesantarita.com/grupo',qr:A+'qr-grupo.svg',d:'Compra e venda, serviços, avisos e denúncias.',
  inv:[`Já está no grupo da Guia? 📲\nCompra e venda, avisos e oportunidades de Santa Rita, tudo num lugar só.\nEntre aqui 👉 guiadesantarita.com/grupo`,`¿Ya estás en el grupo de la Guía? 📲\nCompra y venta, avisos y oportunidades de Santa Rita, todo en un solo lugar.\nEntrá acá 👉 guiadesantarita.com/grupo`],
  reg:[`🛍️ *MERCADO & NEGÓCIOS*\n\n✅ *Aqui pode:* compra e venda, aluguéis, serviços, promoções, avisos, urgências e denúncias.\n\n📋 *REGRAS DO GRUPO*\n📸 Máximo *10 fotos por dia*\n💰 Todo produto *com preço*\n🚫 Mencionar status\n🚫 Spam e jogos de azar\n🚫 Conversa particular (chame no privado)\n🚫 Figurinhas e links de redes sociais\n🚫 Ofensas e confusão\n🚫 Divulgar outros grupos\n\n🙋 Precisa de uma exceção? Peça a um administrador no privado.\n⚠️ *Quem não cumprir as regras será removido.*`,`🛍️ *MERCADO & NEGOCIOS*\n\n✅ *Acá se puede:* compra y venta, alquileres, servicios, promociones, avisos, urgencias y denuncias.\n\n📋 *REGLAS DEL GRUPO*\n📸 Máximo *10 fotos por día*\n💰 Todo producto *con precio*\n🚫 Mencionar estados\n🚫 Spam y juegos de azar\n🚫 Conversación particular (escribí al privado)\n🚫 Stickers y links de redes sociales\n🚫 Ofender o armar lío\n🚫 Promocionar otros grupos\n\n🙋 ¿Necesitás una excepción? Pedile a un administrador por privado.\n⚠️ *Quien no cumpla las reglas será eliminado.*`]},
 {cx:1,n:'Conecta Santa Rita | Empleos y Oportunidades',u:G2,s:'guiadesantarita.com/empleos',qr:A+'qr-grupo-empleos.svg',d:'Vagas, procura de trabalho, cursos e oportunidades.',
  inv:[`💼 Procurando emprego em Santa Rita?\nEntre no grupo *Conecta Santa Rita | Empleos y Oportunidades*: vagas, cursos e oportunidades da cidade direto no seu WhatsApp.\n👉 guiadesantarita.com/empleos`,`💼 ¿Buscás trabajo en Santa Rita?\nEntrá al grupo *Conecta Santa Rita | Empleos y Oportunidades*: empleos, cursos y oportunidades de la ciudad directo en tu WhatsApp.\n👉 guiadesantarita.com/empleos`],
  reg:[`💼 *CONECTA SANTA RITA | EMPLEOS Y OPORTUNIDADES*\n\n📋 *REGRAS DO GRUPO*\n✅ Só vagas, procura de trabalho, cursos e oportunidades\n✅ Vaga completa: cargo, local, requisitos e contato\n🔁 A mesma vaga no máximo 1 vez por dia\n🚫 Venda de produtos (use o grupo Mercado & Negócios)\n🚫 Correntes, figurinhas, política e ofensas\n🚫 Cobrar para dar vaga: é golpe\n\n⚠️ Viu algo estranho? Avise um administrador no privado.\n*Quem não cumprir as regras será removido.*`,`💼 *CONECTA SANTA RITA | EMPLEOS Y OPORTUNIDADES*\n\n📋 *REGLAS DEL GRUPO*\n✅ Solo empleos, búsqueda de trabajo, cursos y oportunidades\n✅ Vacante completa: puesto, lugar, requisitos y contacto\n🔁 La misma vacante como máximo 1 vez por día\n🚫 Venta de productos (usá el grupo Mercado & Negocios)\n🚫 Cadenas, stickers, política y ofensas\n🚫 Cobrar para dar un empleo: es estafa\n\n⚠️ ¿Viste algo raro? Avisá a un administrador por privado.\n*Quien no cumpla las reglas será eliminado.*`]}];
function renderGrp(){const s=$('#t-grp');s.innerHTML='<h2>Grupos de WhatsApp</h2><p class="sub">Links, convites e regras prontos.</p>';s.append(langSeg(renderGrp));
 GR.forEach(g=>{const b=el('div','grp'+(g.cx?' cx':''));b.style.marginTop='12px';b.innerHTML='<div><h3></h3><p></p><p><b>'+g.s+'</b></p><div class="row"><a class="btn s" target="_blank" rel="noopener">'+ic('wa')+'Abrir</a><button class="btn s t" data-c>'+ic('cp')+'Copiar link</button><button class="btn s t" data-i>'+ic('sh')+'Convidar</button></div></div><div class="qr"><img alt="QR"></div>';
  b.querySelector('h3').textContent=g.n;b.querySelector('p').textContent=g.d;b.querySelector('a').href=g.u;b.querySelector('img').src=g.qr;
  b.querySelector('[data-c]').onclick=()=>copy('https://'+g.s);b.querySelector('[data-i]').onclick=()=>{waSend(g.inv[L==='pt'?0:1]);logH('convite '+g.n,'WhatsApp')};s.append(b);
  s.append(txBox('Convite · '+g.n.split('|')[1].trim(),g.inv[L==='pt'?0:1],L.toUpperCase(),'convite '+g.n));s.append(txBox('Regras · '+g.n.split('|')[1].trim(),g.reg[L==='pt'?0:1],L.toUpperCase(),'regras '+g.n))})}

/* ===================== CENTRAL DO VENDEDOR: dados ===================== */
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const p2=n=>String(n).padStart(2,'0'), ymd=d=>d.getFullYear()+'-'+p2(d.getMonth()+1)+'-'+p2(d.getDate()), TODAY=()=>ymd(new Date());
const addD=(s,n)=>{const d=new Date(s+'T12:00');d.setDate(d.getDate()+n);return ymd(d)};
const DS=UL==='es'?['Dom','Lun','Mar','Mié','Jue','Vie','Sáb']:['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'];
const fmtD=s=>{if(!s)return '';const d=new Date(s+'T12:00');const t=TODAY();return s===t?(UL==='es'?'Hoy':'Hoje'):s===addD(t,1)?(UL==='es'?'Mañana':'Amanhã'):s===addD(t,-1)?(UL==='es'?'Ayer':'Ontem'):DS[d.getDay()]+' '+d.getDate()+'/'+(d.getMonth()+1)};
const hm=h=>{const m=/^(\d\d):(\d\d)$/.exec(h||'');return m?+m[1]*60+ +m[2]:null}, mh=m=>p2(Math.floor(m/60))+':'+p2(m%60);
const ETAPAS=[['lead','Novo contato','#6B5C80'],['contato','Em contato','#2F6FD6'],['proposta','Proposta enviada','#B26A00'],['negociacao','Negociando','#7A12C4'],['fechado','Fechado','#0E7A3B'],['perdido','Perdido','#C0262D']];
const TIPOS=[['visita','Visita'],['ligacao','Ligação'],['reuniao','Reunião'],['whatsapp','WhatsApp'],['retorno','Retorno']];
const RES=[['interessado','Interessado'],['proposta','Proposta enviada'],['fechou','Fechou negócio'],['retornar','Pediu retorno'],['nao_atendeu','Não atendeu'],['sem_interesse','Sem interesse']];
const PLANOS=['Só na Guia','Recomendado + link','Destacado','Slider','Aliado Tu Delivery','Vitrix','Destaque no Conecta','Outro'];
const ORIG=['Indicação','Visita na rua','WhatsApp','Instagram','Grupo de WhatsApp','Site da Guia','Cliente antigo','Outro'];
const TI={visita:'📍',ligacao:'📞',reuniao:'🤝',whatsapp:'💬',retorno:'🔁'};
let ME=null,D={cli:[],cmp:[],atd:[],users:[]},VF='';
const adm=()=>!!ME&&ME.papel==='admin';
const avatar=(u,cls)=>{const n=esc(((u&&u.nome)||'?').trim().charAt(0).toUpperCase());return u&&u.ft?'<span class="'+cls+' ph"><img alt="" src="'+location.pathname+'?foto='+u.id+'&v='+u.ft+'"></span>':'<span class="'+cls+'">'+n+'</span>'};
function pickPhoto(u){const i=el('input');i.type='file';i.accept='image/*';i.onchange=async()=>{const f=i.files[0];if(!f)return;try{const bmp=await new Promise((ok,no)=>{const im=new Image();im.onload=()=>ok(im);im.onerror=no;im.src=URL.createObjectURL(f)});
  const s=Math.min(bmp.naturalWidth,bmp.naturalHeight),c=document.createElement('canvas');c.width=c.height=480;const x=c.getContext('2d');x.imageSmoothingQuality='high';x.drawImage(bmp,(bmp.naturalWidth-s)/2,(bmp.naturalHeight-s)/2,s,s,0,0,480,480);
  toast(UL==='es'?'Subiendo foto…':'Enviando foto…');const j=await api('foto',{id:u.id,img:c.toDataURL('image/jpeg',.88)});updUser(j.x);toast(UL==='es'?'Foto actualizada ✓':'Foto atualizada ✓')}catch(e){toast(e.message||'Erro')}};i.click()}
function updUser(x){const k=D.users.findIndex(y=>y.id===x.id);if(k>=0)D.users[k]=x;if(x.id===ME.id){ME=x;setMe()}rerender();if(cur==='mais')renderMais()}
async function api(a,b){const r=await fetch(location.pathname,{method:'POST',headers:{'Content-Type':'application/json','X-Eq':'1'},credentials:'same-origin',body:JSON.stringify(Object.assign({a},b||{}))});
 if(r.status===401){toast('Sessão encerrada. Entre de novo.');setTimeout(()=>location.reload(),1200);throw new Error('Sessão encerrada')}
 const j=await r.json().catch(()=>({ok:0,e:'Erro no servidor'}));if(!j.ok)throw new Error(j.e||'Erro');return j}
const uname=id=>{const u=D.users.find(x=>x.id===id);return u?u.nome:'—'};
const vis=l=>VF?l.filter(x=>x.o===VF):l;
const cliOf=id=>D.cli.find(x=>x.id===id);
const lab=(L,k)=>(L.find(x=>x[0]===k)||[k,k||'—'])[1];
const etp=k=>ETAPAS.find(x=>x[0]===k)||ETAPAS[0];
const num=v=>parseInt(String(v||'').replace(/\D/g,''))||0, gs=v=>num(v)?num(v).toLocaleString('es-PY')+' Gs.':'';
const waNum=n=>{let d=String(n||'').replace(/\D/g,'');if(d.length<7)return '';if(d.startsWith('00'))d=d.slice(2);else if(d.startsWith('0'))d='595'+d.slice(1);else if(d.length<=9)d='595'+d;return d};
const byDH=(a,b)=>(a.data+(a.hora||'99')).localeCompare(b.data+(b.hora||'99'));
const openM=c=>!['fechado','perdido'].includes(c.etapa);
async function save(t,x,quiet){const j=await api('salvar',{t,x});const L=D[t];const i=L.findIndex(y=>y.id===j.x.id);if(i>=0)L[i]=j.x;else L.push(j.x);if(!quiet){rerender();toast('Salvo ✓')}return j.x}
async function del(t,id){await api('apagar',{t,id});D[t]=D[t].filter(y=>y.id!==id);rerender();toast('Apagado')}
function rerender(){try{setBell()}catch(e){}['inicio','agenda','cli','perf'].forEach(k=>done[k]=0);if(['inicio','agenda','cli','perf'].includes(cur)){done[cur]=1;TABS.find(x=>x[0]===cur)[3]()}}
const ownerF=()=>adm()?[['o','Vendedor responsável','select',D.users.filter(u=>u.ativo).map(u=>[u.id,u.nome])]]:[];
const cliOpts=()=>[['','— sem cliente —'],...vis(D.cli).filter(c=>c.etapa!=='perdido').sort((a,b)=>a.nome.localeCompare(b.nome)).map(c=>[c.id,c.nome+(adm()&&!VF?' · '+uname(c.o):'')])];

/* ---------- janela (formulário de baixo para cima) ---------- */
function modal(title){const w=el('div','sh-bg');const f=el('form','sh');f.innerHTML='<header><b></b><button type="button" class="x" aria-label="Fechar">×</button></header><div class="sb"></div>';f.querySelector('b').textContent=title;
 const close=()=>{w.remove();if(!document.querySelector('.sh-bg'))document.body.classList.remove('lock')};f.querySelector('.x').onclick=close;w.onclick=e=>{if(e.target===w)close()};
 w.append(f);document.body.append(w);document.body.classList.add('lock');return {f,b:f.querySelector('.sb'),close}}
function sheet(title,fields,v,onSave,opt){opt=opt||{};const M=modal(title);const inp={};
 fields.forEach(([k,l,t,o])=>{const lb=el('label','fld');lb.innerHTML='<span></span>';lb.querySelector('span').textContent=l;let e;
  if(t==='select'){e=el('select');o.forEach(x=>{const[a,b]=Array.isArray(x)?x:[x,x];const op=el('option');op.value=a;op.textContent=b;e.append(op)})}
  else if(t==='area'){e=el('textarea');e.rows=3}
  else{e=el('input');e.type=t==='number'||!t?'text':t;if(t==='tel')e.inputMode='tel';if(t==='number')e.inputMode='numeric'}
  e.name=k;e.value=v[k]??'';if(t==='select'&&e.selectedIndex<0)e.selectedIndex=0;inp[k]=e;lb.append(e);M.b.append(lb)});
 const info=el('div','info');M.b.append(info);
 const r=el('div','row sticky');r.innerHTML='<button class="btn p f" type="submit">'+(opt.ok||'Salvar')+'</button>'+(opt.del?'<button class="btn" type="button" data-del>Apagar</button>':'');M.f.append(r);
 if(opt.del)r.querySelector('[data-del]').onclick=async()=>{if(!confirm('Apagar mesmo? Não dá para desfazer.'))return;try{await opt.del();M.close()}catch(er){toast(er.message)}};
 M.f.onsubmit=async e=>{e.preventDefault();const x=Object.assign({},v);for(const k in inp)x[k]=inp[k].value.trim();const b=r.querySelector('[type=submit]');b.disabled=true;try{await onSave(x);M.close()}catch(er){if(er.message)toast(er.message)}b.disabled=false};
 if(opt.init)opt.init(inp,info);return M}

/* ---------- formulários ---------- */
function cliForm(c){const v=Object.assign({etapa:'lead',o:VF||ME.id},c||{});
 sheet(v.id?'Editar cliente':'Novo cliente',[['nome','Empresa / cliente *'],['resp','Pessoa de contato'],['wa','WhatsApp ou telefone','tel'],['ramo','Ramo (ex.: restaurante, farmácia)'],['end','Endereço / bairro'],['etapa','Etapa','select',ETAPAS.map(e=>[e[0],e[1]])],['plano','Plano de interesse','select',[['','—'],...PLANOS]],['valor','Valor mensal (Gs.)','number'],['prox','Próximo contato','date'],['origem','Como chegou','select',[['','—'],...ORIG]],['notas','Anotações','area'],...ownerF()],v,
  async x=>{x.valor=String(num(x.valor)||'');const n=await save('cli',x);if(!v.id)setTimeout(()=>cliView(n),50)},{del:v.id&&(()=>del('cli',v.id))})}
function dayList(o,data,skip){return D.cmp.filter(m=>m.o===o&&m.data===data&&m.st!=='cancelado'&&m.id!==skip).sort(byDH)}
function conflicts(x){const a=hm(x.hora);if(a==null)return [];const b=a+(+x.dur||30);return dayList(x.o||ME.id,x.data,x.id).filter(m=>{const c=hm(m.hora);if(c==null)return false;return c<b&&a<c+(+m.dur||30)})}
function cmpForm(m){const v=Object.assign({data:TODAY(),hora:'',dur:'30',tipo:'visita',st:'agendado',o:VF||ME.id},m||{});
 sheet(v.id?'Editar compromisso':'Novo compromisso',[['tipo','Tipo','select',TIPOS],['cli','Cliente','select',cliOpts()],['tit','Assunto (opcional)'],['data','Data *','date'],['hora','Hora','time'],['dur','Duração','select',[['15','15 min'],['30','30 min'],['45','45 min'],['60','1 hora'],['90','1h30'],['120','2 horas'],['240','Meio dia']]],['local','Local / endereço'],...(v.id?[['st','Situação','select',[['agendado','Agendado'],['feito','Feito'],['cancelado','Cancelado']]]]:[]),...ownerF()],v,
  async x=>{const c=cliOf(x.cli);if(!x.tit)x.tit=lab(TIPOS,x.tipo)+(c?' · '+c.nome:'');const cf=conflicts(x);
   if(cf.length&&!confirm('Esse horário já tem compromisso:\n'+cf.map(m=>m.hora+' '+m.tit).join('\n')+'\n\nSalvar mesmo assim?'))throw new Error('Escolha outro horário');await save('cmp',x)},
  {del:v.id&&(()=>del('cmp',v.id)),init:(inp,info)=>{const upd=()=>{const o=inp.o?inp.o.value:(v.o||ME.id);const l=dayList(o,inp.data.value,v.id);const cf=conflicts({hora:inp.hora.value,dur:inp.dur.value,data:inp.data.value,o,id:v.id});
    info.innerHTML='<b>'+(inp.data.value?esc(fmtD(inp.data.value))+': ':'')+(l.length?l.length+' compromisso(s)':'dia livre ✓')+'</b>'+l.map(m=>'<div'+(cf.includes(m)?' class="bad"':'')+'>'+(m.hora?m.hora+'–'+mh(hm(m.hora)+(+m.dur||30)):'sem hora')+' · '+esc(m.tit)+'</div>').join('')+(l.length?'<div class="ok">Livre: '+esc(freeSlots(l).join(', ')||'nenhum horário entre 8h e 18h')+'</div>':'')+(cf.length?'<div class="bad"><b>⚠ Conflito com o horário escolhido</b></div>':'')};
   ['data','hora','dur'].forEach(k=>inp[k].addEventListener('input',upd));if(inp.o)inp.o.onchange=upd;inp.cli.onchange=()=>{const c=cliOf(inp.cli.value);if(c&&!inp.local.value)inp.local.value=c.end||''};upd()}})}
function freeSlots(l,a=480,b=1080){const busy=l.map(m=>[hm(m.hora),hm(m.hora)+(+m.dur||30)]).filter(x=>x[0]!=null).sort((x,y)=>x[0]-y[0]);const out=[];let t=a;
 busy.forEach(([s,e])=>{if(s-t>=30)out.push(mh(t)+'–'+mh(Math.min(s,b)));t=Math.max(t,e)});if(b-t>=30)out.push(mh(t)+'–'+mh(b));return out.filter(x=>x.slice(0,5)<mh(b))}
function concluir(m){const c=cliOf(m.cli);
 sheet('Registrar resultado',[['res','Como foi?','select',RES],['resumo','O que aconteceu','area'],...(c?[['etapa','Etapa do cliente ('+etp(c.etapa)[1]+')','select',[['','Manter'],...ETAPAS.map(e=>[e[0],e[1]])]],['valor','Valor mensal (Gs.)','number']]:[]),['prox','Próximo contato','date'],['ret','Já agendar o retorno?','select',[['','Não'],['ligacao','Sim, ligação'],['visita','Sim, visita'],['whatsapp','Sim, WhatsApp'],['reuniao','Sim, reunião']]],['rh','Hora do retorno','time']],{res:'interessado',valor:c?c.valor:''},
  async x=>{if(x.ret&&!x.prox)throw new Error('Escolha a data do próximo contato');const rs=lab(RES,x.res);
   await save('cmp',Object.assign({},m,{st:'feito',res:rs+(x.resumo?': '+x.resumo:'')}),1);
   await save('atd',{cli:m.cli,data:m.data<TODAY()?m.data:TODAY(),tipo:m.tipo,resumo:x.resumo||rs,res:x.res,cmp:m.id,o:m.o},1);
   if(c){const up=Object.assign({},c);up.etapa=x.etapa||(x.res==='fechou'?'fechado':x.res==='sem_interesse'?'perdido':x.res==='proposta'&&['lead','contato'].includes(c.etapa)?'proposta':c.etapa==='lead'?'contato':c.etapa);if(x.prox)up.prox=x.prox;if(x.valor)up.valor=String(num(x.valor));await save('cli',up,1)}
   if(x.ret)await save('cmp',{cli:m.cli,tipo:x.ret,tit:'Retorno'+(c?' · '+c.nome:''),data:x.prox,hora:x.rh,dur:'30',st:'agendado',o:m.o,local:x.ret==='visita'&&c?c.end:''},1);
   rerender();toast(x.res==='fechou'?'Parabéns pelo fechamento! 🎉':'Resultado registrado ✓')},{ok:'Concluir'})}
function atdForm(a){const v=Object.assign({data:TODAY(),tipo:'ligacao',res:'interessado',o:VF||ME.id},a||{});
 sheet(v.id?'Editar atendimento':'Registrar ligação ou visita',[['tipo','Tipo','select',TIPOS],['cli','Cliente','select',cliOpts()],['data','Data','date'],['res','Resultado','select',RES],['resumo','Resumo *','area'],...(v.id?[]:[['prox','Próximo contato do cliente','date']]),...ownerF()],v,
  async x=>{if(!x.resumo)x.resumo=lab(RES,x.res);const c=cliOf(x.cli);await save('atd',x,1);
   if(c&&!v.id){const up=Object.assign({},c);let ch=0;if(x.prox){up.prox=x.prox;ch=1}if(x.res==='fechou'&&c.etapa!=='fechado'){up.etapa='fechado';ch=1}else if(c.etapa==='lead'){up.etapa='contato';ch=1}if(ch)await save('cli',up,1)}
   rerender();toast('Registrado ✓')},{del:v.id&&(()=>del('atd',v.id))})}

/* ---------- pedaços de tela ---------- */
function sellerBar(fn){if(!adm()||D.users.length<2)return el('div');const b=el('div','chips');b.style.marginBottom='12px';
 [['','Toda a equipe'],...D.users.map(u=>[u.id,u.nome])].forEach(([id,n])=>{const x=el('button');x.textContent=n;x.setAttribute('aria-pressed',VF===id);x.onclick=()=>{VF=id;rerender();if(fn)fn()};b.append(x)});return b}
function badge(k){const e=etp(k);return '<span class="tag" style="background:'+e[2]+'1A;color:'+e[2]+'">'+e[1]+'</span>'}
const TC={visita:'#1FAF54',ligacao:'#2F6FD6',reuniao:'#7A12C4',whatsapp:'#14894A',retorno:'#E58A00'};
const TIC={visita:'pin',ligacao:'tel',reuniao:'hand',whatsapp:'wa',retorno:'clk'};
function stPill(m){const late=m.st==='agendado'&&m.data<TODAY();const [c,t]=m.st==='feito'?['ok','Feito']:m.st==='cancelado'?['no','Cancelado']:late?['no','Atrasado']:['pd','Agendado'];return '<span class="pill '+c+'">'+t+'</span>'}
function cmpItem(m,showDate){const c=cliOf(m.cli);const it=el('div','it ci'+(m.st==='feito'?' fz':m.st==='cancelado'?' cz':''));const late=m.st==='agendado'&&m.data<TODAY();const col=late?'#C0262D':TC[m.tipo]||'#7A12C4';
 it.style.borderLeftColor=col;
 it.innerHTML='<div class="ti" style="color:'+col+';background:'+col+'14">'+ic(I[TIC[m.tipo]]?TIC[m.tipo]:'cal')+'</div><div class="tm">'+(showDate?'<small>'+esc(fmtD(m.data))+'</small>':'')+'<b>'+(m.hora||'—')+'</b></div><div class="bd"><b></b><small></small><div>'+stPill(m)+'</div></div><div class="ac"></div>';
 it.querySelector('.bd b').textContent=c&&m.tit.endsWith(c.nome)?lab(TIPOS,m.tipo)+(m.tit.startsWith('Retorno')?' (retorno)':''):m.tit;
 it.querySelector('.bd small').textContent=[c?c.nome:'',m.st==='feito'&&m.res?m.res:m.local,adm()&&!VF?uname(m.o):''].filter(Boolean).join(' · ');
 const ac=it.querySelector('.ac');
 if(c&&waNum(c.wa)){const a=el('a','ib',ic('wa'));a.href='https://wa.me/'+waNum(c.wa);a.target='_blank';a.rel='noopener';a.onclick=e=>e.stopPropagation();ac.append(a)}
 if(m.st==='agendado'){const b=el('button','ib g',ic('ok'));b.title='Concluir';b.onclick=e=>{e.stopPropagation();concluir(m)};ac.append(b)}
 it.onclick=()=>c?cliView(c):cmpForm(m);return it}
function cliItem(c){const it=el('div','it');const t=TODAY();const late=c.prox&&c.prox<=t&&openM(c);
 it.innerHTML='<div class="av" style="border-radius:10px;background:'+etp(c.etapa)[2]+'">'+esc((c.nome||'?').trim().charAt(0).toUpperCase())+'</div><div class="bd"><b></b><small></small></div><div class="ac">'+badge(c.etapa)+'</div>';
 it.querySelector('.bd b').textContent=c.nome;
 it.querySelector('.bd small').innerHTML=[esc(c.ramo),c.plano?esc(c.plano):'',gs(c.valor),c.prox&&openM(c)?'<span class="'+(late?'red':'')+'">Contato: '+esc(fmtD(c.prox))+'</span>':'',adm()&&!VF?esc(uname(c.o)):''].filter(Boolean).join(' · ');
 it.onclick=()=>cliView(c);return it}
function atdItem(a){const c=cliOf(a.cli);const it=el('div','it');const col=TC[a.tipo]||'#7A12C4';it.innerHTML='<div class="ti" style="color:'+col+';background:'+col+'14">'+ic(I[TIC[a.tipo]]?TIC[a.tipo]:'doc')+'</div><div class="tm"><small>'+esc(fmtD(a.data))+'</small></div><div class="bd"><b></b><small></small><p></p></div>';
 it.querySelector('.bd b').textContent=(c?c.nome:'Sem cliente')+' · '+lab(RES,a.res);it.querySelector('.bd small').textContent=[lab(TIPOS,a.tipo),adm()&&!VF?uname(a.o):''].filter(Boolean).join(' · ');it.querySelector('.bd p').textContent=a.resumo;
 it.onclick=()=>atdForm(a);return it}
function list(arr,fn,empty){const b=el('div','box ls');if(!arr.length)b.innerHTML='<p class="empty">'+empty+'</p>';else arr.forEach(x=>b.append(fn(x)));return b}

/* ---------- ficha do cliente ---------- */
function cliView(c){const M=modal(c.nome);const b=M.b;const w=waNum(c.wa);
 b.innerHTML='<div class="chead"><span class="av" style="background:'+etp(c.etapa)[2]+'">'+esc((c.nome||'?').trim().charAt(0).toUpperCase())+'</span><div><div style="display:flex;gap:6px;flex-wrap:wrap">'+badge(c.etapa)+(c.plano?'<span class="tag">'+esc(c.plano)+'</span>':'')+(num(c.valor)?'<span class="tag done">'+gs(c.valor)+'/mês</span>':'')+'</div></div></div>';
 const r=el('div','acts');r.innerHTML=(w?'<a class="wa" target="_blank" rel="noopener" href="https://wa.me/'+w+'">'+ic('wa')+'WhatsApp</a><a href="tel:+'+w+'">'+ic('tel')+'Ligar</a>':'')+'<button type="button" data-ag>'+ic('cal')+'Agendar</button><button type="button" data-at>'+ic('doc')+'Registrar</button>'+(w?'':'<button type="button" data-ed2>'+ic('edit')+'Editar</button><button type="button" data-rp2>'+ic('msg')+'Respostas</button>');b.append(r);
 r.querySelector('[data-ag]').onclick=()=>{M.close();cmpForm({cli:c.id,o:c.o,local:c.end||''})};r.querySelector('[data-at]').onclick=()=>{M.close();atdForm({cli:c.id,o:c.o})};
 if(r.querySelector('[data-ed2]')){r.querySelector('[data-ed2]').onclick=()=>{M.close();cliForm(c)};r.querySelector('[data-rp2]').onclick=()=>{M.close();go('resp')}}
 const dl=el('dl','dl');dl.innerHTML=[['Contato',c.resp],['WhatsApp',c.wa],['Ramo',c.ramo],['Endereço',c.end],['Próximo contato',c.prox?fmtD(c.prox)+' ('+c.prox.split('-').reverse().join('/')+')':''],['Como chegou',c.origem],['Vendedor',adm()?uname(c.o):''],['Anotações',c.notas]].filter(x=>x[1]).map(([k,v])=>'<dt>'+k+'</dt><dd>'+esc(v)+'</dd>').join('');b.append(dl);
 b.append(el('h3','','Mudar etapa'));const ch=el('div','chips');ETAPAS.forEach(e=>{const x=el('button');x.type='button';x.textContent=e[1];x.setAttribute('aria-pressed',c.etapa===e[0]);x.onclick=async()=>{try{const n=await save('cli',Object.assign({},c,{etapa:e[0]}));M.close();cliView(n)}catch(er){toast(er.message)}};ch.append(x)});b.append(ch);
 const r2=el('div','row');r2.innerHTML='<button type="button" class="btn s" data-ed>'+ic('edit')+'Editar dados</button><button type="button" class="btn s" data-rp>'+ic('msg')+'Respostas prontas</button>';b.append(r2);
 r2.querySelector('[data-ed]').onclick=()=>{M.close();cliForm(c)};r2.querySelector('[data-rp]').onclick=()=>{M.close();go('resp')};
 b.append(el('h3','','Histórico'));
 const src=[...D.cmp.filter(m=>m.cli===c.id).map(m=>({d:m.data+(m.hora||''),k:'c',x:m})),...D.atd.filter(a=>a.cli===c.id&&!a.cmp).map(a=>({d:a.data+'~',k:'a',x:a}))].sort((x,y)=>y.d.localeCompare(x.d));
 const lb=el('div','box ls');if(!src.length)lb.innerHTML='<p class="empty">Nenhum contato ainda.</p>';
 src.forEach(o=>{const n=o.k==='c'?cmpItem(o.x,1):atdItem(o.x);n.onclick=()=>{M.close();o.k==='c'?cmpForm(o.x):atdForm(o.x)};const ok=n.querySelector('.ib.g');if(ok)ok.onclick=e=>{e.stopPropagation();M.close();concluir(o.x)};lb.append(n)});b.append(lb)}

/* ===================== INÍCIO ===================== */
function pageHead(s,t,sub,btn,fn){const h=el('div','ph2');h.innerHTML='<div><h2></h2>'+(sub?'<p class="sub"></p>':'')+'</div>';h.querySelector('h2').textContent=t;if(sub)h.querySelector('.sub').textContent=sub;if(btn){const b=el('button','btn p sm');b.innerHTML=ic('plus')+'<span>'+btn+'</span>';b.onclick=fn;h.append(b)}s.append(h)}
function secHead(s,t,link,fn){const h=el('div','sec');h.innerHTML='<h3></h3>';h.querySelector('h3').innerHTML=t;if(link){const b=el('button');b.textContent=link;b.onclick=fn;h.append(b)}s.append(h)}
function counts(){const t=TODAY(),cmp=vis(D.cmp),cli=vis(D.cli);const hj=cmp.filter(m=>m.data===t&&m.st==='agendado');const atr=cmp.filter(m=>m.data<t&&m.st==='agendado');
 const fol=cli.filter(c=>c.prox&&c.prox<=t&&openM(c)&&!cmp.some(m=>m.cli===c.id&&m.data===t&&m.st==='agendado'));const neg=cli.filter(c=>['proposta','negociacao'].includes(c.etapa));
 const prox=cmp.filter(m=>m.data>t&&m.data<=addD(t,7)&&m.st==='agendado');return {hj,atr,fol,neg,prox}}
function renderInicio(){const s=$('#t-inicio');s.innerHTML='';const t=TODAY();const cmp=vis(D.cmp);const C=counts();
 const nome=VF?uname(VF):ME.nome.split(' ')[0];const h=new Date().getHours();const hu=VF?D.users.find(x=>x.id===VF):ME;
 const g=el('div','greet');g.innerHTML=avatar(hu,'hav')+'<div><h2>'+(h<12?'Bom dia':h<18?'Boa tarde':'Boa noite')+', '+esc(nome)+'</h2><p>'+DN.pt[new Date().getDay()]+', '+new Date().getDate()+' de '+MN[new Date().getMonth()]+'</p></div>';s.append(g);
 s.append(sellerBar());
 const st=el('div','stats');[[C.hj.length,'Agendamentos hoje','#7A12C4',()=>{AG.v='dia';AG.d=t;go('agenda')}],[C.fol.length+C.atr.length,'Contatos pendentes',C.fol.length+C.atr.length?'#DC2626':'#C9C6D1',()=>{AG.v='lemb';go('agenda')}],[C.neg.length,'Negociações em andamento','#C2410C',()=>{CL.v='cli';CL.e='negociar';go('cli')}],[C.prox.length,'Próximos 7 dias','#2563EB',()=>{AG.v='lista';go('agenda')}]].forEach(([n,l,c,f])=>{const b=el('button');b.innerHTML='<b><i style="background:'+c+'"></i>'+n+'</b><small>'+l+'</small>';b.onclick=f;st.append(b)});s.append(st);
 const qa=el('div','qa');[['plus','Novo agendamento',()=>cmpForm()],['usr','Novo cliente',()=>cliForm()],['doc','Registrar contato',()=>atdForm()],['meg','Postar hoje',()=>go('hoje')]].forEach(([i,l,f])=>{const b=el('button');b.innerHTML='<span>'+ic(i)+'</span>'+l;b.onclick=f;qa.append(b)});s.append(qa);
 const hj=cmp.filter(m=>m.data===t&&m.st!=='cancelado').sort(byDH);
 secHead(s,'Hoje <span class="cnt">'+hj.length+'</span>','Abrir agenda',()=>{AG.v='dia';AG.d=t;go('agenda')});s.append(list(hj,m=>cmpItem(m),'Nada agendado para hoje.'));
 const pend=[...C.atr.sort(byDH).map(m=>({k:'c',x:m})),...C.fol.sort((a,b)=>a.prox.localeCompare(b.prox)).map(c=>({k:'l',x:c}))];
 if(pend.length){secHead(s,'Pendências <span class="cnt">'+pend.length+'</span>','Ver todas',()=>{AG.v='lemb';go('agenda')});s.append(list(pend.slice(0,5),o=>o.k==='c'?cmpItem(o.x,1):cliItem(o.x),''))}
 const MODS=[['cal','Agenda',C.hj.length,()=>{AG.v='dia';go('agenda')},[['Novo agendamento',()=>cmpForm()],['Visitas',()=>{AG.v='lista';AG.t='visita';go('agenda')}],['Compromissos',()=>{AG.v='lista';AG.t='';go('agenda')}],['Histórico',()=>{AG.v='feitos';go('agenda')}],['Lembretes',()=>{AG.v='lemb';go('agenda')}],['Calendário',()=>{AG.v='dia';AG.mv=1;go('agenda')}]]],
  ['meg','Divulgação',0,()=>{DV='';go('div')},[['Artes prontas',()=>openLib('artes','')],['Stories',()=>openLib('artes','','story')],['Posts para Instagram',()=>openLib('artes','','feed')],['Flyers',()=>openLib('artes','','flyer')],['Guía Santa Rita',()=>openLib('artes','guia')],['Conecta Santa Rita',()=>openLib('artes','conecta')],['Textos prontos',()=>openLib('textos')],['Links de divulgação',()=>openLib('links')]]],
  ['hand','Vendas',0,()=>go('resp'),[['Planos e preços',()=>{RQ='Planos';go('resp')}],['Argumentos de venda',()=>{RQ='Vendas';go('resp')}],['Apresentação dos serviços',()=>openLib('materiais')],['Artes de venda',()=>{RQ='';go('resp')}]]],
  ['usr','Clientes',C.fol.length,()=>go('cli'),[['Novo cliente',()=>cliForm()],['Contatos',()=>{CL.v='cli';CL.e='';go('cli')}],['Histórico de conversas',()=>{CL.v='hist';go('cli')}],['Negociações',()=>{CL.v='cli';CL.e='negociar';go('cli')}],['Acompanhamento',()=>{CL.v='cli';CL.e='abertos';go('cli')}]]],
  ['book','Materiais',0,()=>openLib('materiais'),[['Logos oficiais',()=>openLib('logos')],['Apresentações',()=>openLib('materiais')],['Documentos e manuais',()=>openLib('materiais')],['Para imprimir',()=>openLib('impr')],['Campanhas da equipe',()=>openLib('camp')]]],
  ['bars','Desempenho',0,()=>go('perf'),[['Atividades do mês',()=>go('perf')],['Resultados',()=>go('perf')],...(adm()?[['Equipe',()=>go('perf')]]:[])]]];
 secHead(s,'Módulos');const mg=el('div','mods');MODS.forEach(([i,t,n,f,subs])=>{const m=el('div','mod');m.innerHTML='<header><span>'+ic(i)+'</span><b>'+t+'</b>'+(n?'<em>'+n+'</em>':'')+'<svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 6l6 6-6 6"/></svg></header><nav></nav>';m.querySelector('header').onclick=f;const nv=m.querySelector('nav');subs.forEach(([l,fn])=>{const b=el('button');b.textContent=l;b.onclick=fn;nv.append(b)});mg.append(m)});s.append(mg);
 const prox=cmp.filter(m=>m.data>t&&m.st==='agendado').sort(byDH).slice(0,5);secHead(s,'Próximos compromissos','Ver agenda',()=>{AG.v='lista';go('agenda')});s.append(list(prox,m=>cmpItem(m,1),'Nenhum compromisso futuro.'));
 if(C.neg.length){secHead(s,'Em negociação <span class="cnt">'+C.neg.length+'</span>','Ver clientes',()=>{CL.e='negociar';go('cli')});s.append(list(C.neg.sort((a,b)=>num(b.valor)-num(a.valor)).slice(0,5),cliItem,''))}}
/* ===================== DESEMPENHO ===================== */
function renderPerf(){const s=$('#t-perf');s.innerHTML='';const t=TODAY(),mes=t.slice(0,7);const cli=vis(D.cli),atd=vis(D.atd),cmp=vis(D.cmp);
 pageHead(s,'Desempenho','Resultados de '+MN[new Date().getMonth()]+(VF?' · '+uname(VF):adm()?' · toda a equipe':''));s.append(sellerBar());
 const am=atd.filter(a=>(a.data||'').slice(0,7)===mes),fech=am.filter(a=>a.res==='fechou').length,fechV=cli.filter(c=>c.etapa==='fechado'&&(c.at||'').slice(0,7)===mes).reduce((x,c)=>x+num(c.valor),0);
 const k=el('div','kpi');[['Contatos no total',am.length],['Visitas',am.filter(a=>a.tipo==='visita').length],['Ligações',am.filter(a=>a.tipo==='ligacao').length],['WhatsApp',am.filter(a=>a.tipo==='whatsapp').length],['Agendamentos no mês',cmp.filter(m=>(m.data||'').slice(0,7)===mes&&m.st!=='cancelado').length],['Clientes novos',cli.filter(c=>(c.cr||'').slice(0,7)===mes).length],['Fechamentos',fech],['Valor fechado/mês',gs(fechV)||'0']].forEach(([l,v])=>k.append(el('div','','<b>'+v+'</b><small>'+l+'</small>')));s.append(k);
 const u=VF?D.users.find(x=>x.id===VF):adm()?null:ME;const meta=u?u.meta:D.users.reduce((x,y)=>x+(y.ativo?y.meta:0),0);
 if(meta){const pc=Math.min(100,Math.round(fech/meta*100));s.append(el('div','box','<b>Meta do mês: '+fech+' de '+meta+' fechamentos</b><div class="bar"><i style="width:'+pc+'%"></i></div><p class="note">'+(pc>=100?'Meta batida! 🎉':'Faltam '+(meta-fech)+'.')+'</p>'))}
 const fz=cli.length?Math.round(cli.filter(c=>c.etapa==='fechado').length/cli.length*100):0;
 secHead(s,'Funil de clientes');const fun=el('div','box');fun.innerHTML=ETAPAS.map(e=>{const n=cli.filter(c=>c.etapa===e[0]).length;return '<div class="fn"><span>'+e[1]+'</span><div class="bar"><i style="width:'+(cli.length?n/cli.length*100:0)+'%;background:'+e[2]+'"></i></div><b>'+n+'</b></div>'}).join('')+'<p class="note">Taxa de fechamento: '+fz+'% dos clientes cadastrados.</p>';s.append(fun);
 secHead(s,'Atividades recentes','Ver histórico',()=>{CL.v='hist';go('cli')});s.append(list(atd.slice().sort((a,b)=>(b.data+b.cr).localeCompare(a.data+a.cr)).slice(0,8),atdItem,'Nenhum contato registrado.'));
 if(adm()&&!VF&&D.users.length>1){secHead(s,'Equipe neste mês');const tb=el('div','box tbw');tb.innerHTML='<table class="tb"><tr><th>Vendedor</th><th>Contatos</th><th>Visitas</th><th>Agenda hoje</th><th>Negociando</th><th>Fechou</th><th>Meta</th></tr>'+D.users.map(u=>{const A=D.atd.filter(a=>a.o===u.id&&(a.data||'').slice(0,7)===mes);const f=A.filter(a=>a.res==='fechou').length;
  return '<tr data-u="'+u.id+'"><td><b>'+esc(u.nome)+'</b>'+(u.ativo?'':' <small>(inativo)</small>')+'</td><td>'+A.length+'</td><td>'+A.filter(a=>a.tipo==='visita').length+'</td><td>'+D.cmp.filter(m=>m.o===u.id&&m.data===t&&m.st==='agendado').length+'</td><td>'+D.cli.filter(c=>c.o===u.id&&['proposta','negociacao'].includes(c.etapa)).length+'</td><td>'+f+'</td><td>'+(u.meta?Math.round(f/u.meta*100)+'%':'—')+'</td></tr>'}).join('')+'</table>';
  tb.querySelectorAll('tr[data-u]').forEach(r=>r.onclick=()=>{VF=r.dataset.u;rerender()});s.append(tb);s.append(el('p','note','Toque num vendedor para ver só os dados dele.'))}}

/* ===================== AGENDA ===================== */
const AG={d:TODAY(),v:'dia',t:'',mv:0};
function renderAgenda(){const s=$('#t-agenda');s.innerHTML='';pageHead(s,'Agenda','Visitas, ligações e compromissos. Toque no ✓ para registrar como foi.','Novo',()=>cmpForm({data:AG.v==='dia'?AG.d:TODAY()}));s.append(sellerBar());
 const sg=el('div','seg');[['dia','Calendário'],['lista','Próximos'],['lemb','Lembretes'],['atr','Atrasados'],['feitos','Histórico']].forEach(([k,l])=>{const b=el('button');b.textContent=l;b.setAttribute('aria-pressed',AG.v===k);b.onclick=()=>{AG.v=k;renderAgenda()};sg.append(b)});s.append(sg);
 const t=TODAY();const cmp=vis(D.cmp).filter(m=>!AG.t||m.tipo===AG.t);
 if(AG.v!=='lemb'){const ch=el('div','chips');[['','Todos'],...TIPOS].forEach(([k,l])=>{const b=el('button');b.textContent=k===''?l:l+(k==='visita'?'s':'');b.setAttribute('aria-pressed',AG.t===k);b.onclick=()=>{AG.t=k;renderAgenda()};ch.append(b)});s.append(ch)}
 if(AG.v==='dia'){const d=new Date(AG.d+'T12:00');const MC=MN[d.getMonth()];const has=x=>cmp.some(m=>m.data===x&&m.st!=='cancelado');
  let days=[];if(AG.mv){const f=new Date(d.getFullYear(),d.getMonth(),1);const st=addD(ymd(f),-f.getDay());for(let i=0;i<42;i++)days.push(addD(st,i));if(days[35].slice(5,7)!==ymd(f).slice(5,7))days=days.slice(0,35)}else{const ws=addD(AG.d,-d.getDay());for(let i=0;i<7;i++)days.push(addD(ws,i))}
  const cal=el('div','cal');cal.innerHTML='<div class="mh"><b>'+MC.charAt(0).toUpperCase()+MC.slice(1)+' '+d.getFullYear()+'</b>'+(AG.d!==t?'<button class="vt" data-h>Hoje</button>':'')+'<button class="vt" data-m>'+(AG.mv?'Semana':'Mês')+'</button><button data-p aria-label="Anterior">'+ic('back')+'</button><button data-n aria-label="Próximo" style="transform:scaleX(-1)">'+ic('back')+'</button></div><div class="wd">'+(UL==='es'?['D','L','M','M','J','V','S']:['D','S','T','Q','Q','S','S']).map(x=>'<span>'+x+'</span>').join('')+'</div><div class="wn">'+days.map(x=>'<button data-d="'+x+'" class="'+(x===AG.d?'on ':'')+(x===t?'td ':'')+(has(x)?'hv ':'')+(AG.mv&&x.slice(5,7)!==AG.d.slice(5,7)?'ot':'')+'">'+new Date(x+'T12:00').getDate()+'<i></i></button>').join('')+'</div>';
  const mv=n=>{if(AG.mv){const x=new Date(d.getFullYear(),d.getMonth()+n,1);AG.d=ymd(x)}else AG.d=addD(AG.d,7*n);renderAgenda()};
  cal.querySelector('[data-p]').onclick=()=>mv(-1);cal.querySelector('[data-n]').onclick=()=>mv(1);cal.querySelector('[data-m]').onclick=()=>{AG.mv=AG.mv?0:1;renderAgenda()};cal.querySelectorAll('[data-d]').forEach(b=>b.onclick=()=>{AG.d=b.dataset.d;renderAgenda()});if(cal.querySelector('[data-h]'))cal.querySelector('[data-h]').onclick=()=>{AG.d=t;renderAgenda()};s.append(cal);
  const l=cmp.filter(m=>m.data===AG.d).sort(byDH);
  secHead(s,esc(fmtD(AG.d))+' · '+AG.d.split('-').reverse().join('/')+' <span class="cnt">'+l.length+'</span>');s.append(list(l,m=>cmpItem(m),'Dia livre.'));
  const own=VF||(!adm()?ME.id:'');if(own){const fs=freeSlots(dayList(own,AG.d));s.append(el('p','note free',ic('clk')+' Horários livres (8h às 18h): '+esc(fs.join(', ')||'nenhum')))}}
 else if(AG.v==='lemb'){const C=counts();s.append(el('p','note','Compromissos atrasados e clientes com contato marcado para hoje ou antes.'));
  secHead(s,'Compromissos atrasados <span class="cnt">'+C.atr.length+'</span>');s.append(list(C.atr.sort(byDH),m=>cmpItem(m,1),'Nenhum compromisso atrasado.'));
  secHead(s,'Clientes para contatar <span class="cnt">'+C.fol.length+'</span>');s.append(list(C.fol.sort((a,b)=>a.prox.localeCompare(b.prox)),cliItem,'Nenhum contato pendente.'));
  secHead(s,'Agendados para hoje <span class="cnt">'+C.hj.length+'</span>');s.append(list(C.hj.sort(byDH),m=>cmpItem(m),'Nada agendado para hoje.'))}
 else{const l=AG.v==='lista'?cmp.filter(m=>m.data>=t&&m.st==='agendado').sort(byDH):AG.v==='atr'?cmp.filter(m=>m.data<t&&m.st==='agendado').sort(byDH):cmp.filter(m=>m.st!=='agendado').sort(byDH).reverse().slice(0,80);
  let last='';const b=el('div','box ls');if(!l.length)b.innerHTML='<p class="empty">Nada aqui.</p>';l.forEach(m=>{if(m.data!==last){last=m.data;b.append(el('div','dh',esc(fmtD(m.data))+' · '+m.data.split('-').reverse().join('/')))}b.append(cmpItem(m))});s.append(b)}}

/* ===================== CLIENTES ===================== */
const CL={v:'cli',e:'',q:'',t:''};
function renderCli(){const s=$('#t-cli');s.innerHTML='';pageHead(s,'Clientes','Do primeiro contato ao fechamento.',CL.v==='cli'?'Novo':'Registrar',()=>CL.v==='cli'?cliForm():atdForm());s.append(sellerBar());
 const sg=el('div','seg');[['cli','Clientes'],['hist','Histórico de contatos']].forEach(([k,l])=>{const b=el('button');b.textContent=l;b.setAttribute('aria-pressed',CL.v===k);b.onclick=()=>{CL.v=k;renderCli()};sg.append(b)});s.append(sg);
 if(CL.v==='cli'){const cli=vis(D.cli);const isNeg=c=>['proposta','negociacao'].includes(c.etapa);
  const q=el('label','srch');q.innerHTML=ic('srch')+'<input type="search" placeholder="Buscar por nome, ramo, contato…">';const qi=q.querySelector('input');qi.value=CL.q;s.append(q);
  const ch=el('div','chips');[['','Todos'],['abertos','Em aberto'],['negociar','Negociações'],...ETAPAS.map(e=>[e[0],e[1]])].forEach(([k,l])=>{const n=k===''?cli.length:k==='abertos'?cli.filter(openM).length:k==='negociar'?cli.filter(isNeg).length:cli.filter(c=>c.etapa===k).length;const b=el('button');b.textContent=l+' · '+n;b.setAttribute('aria-pressed',CL.e===k);b.onclick=()=>{CL.e=k;renderCli()};ch.append(b)});s.append(ch);
  const w=el('div');s.append(w);
  const draw=()=>{CL.q=qi.value;const v=qi.value.trim().toLowerCase();const l=cli.filter(c=>(CL.e===''||(CL.e==='abertos'?openM(c):CL.e==='negociar'?isNeg(c):c.etapa===CL.e))&&(!v||[c.nome,c.ramo,c.resp,c.wa,c.end,c.notas].join(' ').toLowerCase().includes(v))).sort((a,b)=>((openM(a)&&a.prox)||'9').localeCompare((openM(b)&&b.prox)||'9')||a.nome.localeCompare(b.nome));
   w.innerHTML='';w.append(list(l,cliItem,cli.length?'Nenhum cliente encontrado.':'Nenhum cliente ainda. Cadastre o primeiro!'))};qi.oninput=draw;draw()}
 else{const atd=vis(D.atd).slice().sort((a,b)=>(b.data+b.cr).localeCompare(a.data+a.cr));const ch=el('div','chips');[['','Todos'],...TIPOS].forEach(([k,l])=>{const b=el('button');b.textContent=l;b.setAttribute('aria-pressed',CL.t===k);b.onclick=()=>{CL.t=k;renderCli()};ch.append(b)});s.append(ch);
  const l=atd.filter(a=>!CL.t||a.tipo===CL.t);s.append(el('p','note',l.length+' contato(s) registrados.'));s.append(list(l.slice(0,150),atdItem,'Nenhum contato registrado.'))}}

/* ===================== DIVULGAÇÃO: biblioteca de marketing ===================== */
let DV='',DQ='',DC='';const DVS=[['hoje','Postar hoje',renderHoje],['arte','Criar arte',renderArte],['grp','Grupos de WhatsApp',renderGrp]];const dvDone={};
let CAT=null;const LB={c:'',f:'',l:'',t:''};
const FMN={story:'Story / Status',feed:'Feed',sq:'Quadrado',flyer:'Flyer A4',banner:'Banner',logo:'Logo',video:'Vídeo',doc:'Apresentação / PDF',outro:'Outro'};
const FMD={story:'1080×1920',feed:'1080×1350',sq:'1080×1080',flyer:'A4',banner:'1920×1080'};
const FMU={story:'WhatsApp Status · Instagram Stories',feed:'Instagram Feed',sq:'WhatsApp · Instagram · Facebook',flyer:'Impressão',banner:'Facebook · site'};
const CATN={guia:'Guía',conecta:'Conecta',parceria:'Guía + Conecta',vendas:'Vendas'};
/* temas da biblioteca */
const TEMAS=[['emp','Empregos e oportunidades'],['cla','Classificados'],['eve','Eventos'],['neg','Serviços e negócios'],['ins','Campanhas institucionais']];
const TEMA_ID={'cx-emp':'emp','cx-opo':'emp','cx-grupo':'emp','cx-g-regras':'emp','cx-g-vaga':'emp','cx-g-busco':'emp','c-emp':'emp','cx-cla':'cla','cx-venda':'cla','w-grupo':'cla','ap:grupo':'cla','ap:boas-vindas':'cla','cx-eve':'eve','cx-agenda':'eve',
 'g-serv':'neg','g-comer':'neg','g-aberto':'neg','g-util':'neg','g-com':'neg','g-cad':'neg','g-ben':'neg','g-emp':'neg','g-par':'neg','g-selo':'neg','g-anuncie':'neg','g-topo':'neg','g-vitrix':'neg','g-td':'neg','g-indique':'neg','ap:empresarios':'neg','ap:empresas':'neg','ap:cena':'neg','ap:braz':'neg','ap:pdg':'neg','cx-com':'ins','cx-cnx':'ins'};
const temaOf=a=>a.tema||TEMA_ID[a.k]||'ins';
async function loadCat(){if(CAT)return CAT;try{CAT=await (await fetch(A+'catalogo.json',{cache:'no-cache'})).json()}catch(e){CAT={arts:[],logos:[],redes:[],impr:[],qr:[],docs:[],videos:[],app:[],tx:[],txc:{}}}return CAT}
const hidden=k=>(D.hid||[]).includes(k);
const matU=(m,dl)=>location.pathname+'?m='+m.id+(dl?'&dl=1':'');
const isImg=m=>/^image\//.test(m.mime||''), isVid=m=>/^video\//.test(m.mime||''), isPdf=m=>m.mime==='application/pdf';
/* uma entrada por arte, com as versões PT/ES e os formatos: f=[[fm,lang,url,thumb,nome]] */
function allArts(){const out=[];(CAT.arts||[]).forEach(a=>{if(hidden(a.k)&&!adm())return;out.push({k:a.k,c:a.c,camp:a.ap?'Artes aprovadas':'',n:a.n,d:a.d,f:a.f,hid:hidden(a.k)})});
 (D.mat||[]).filter(m=>isImg(m)&&m.fm!=='logo'&&(m.on||adm())).forEach(m=>{const ls=m.l?[m.l]:['pt'];out.unshift({k:'m:'+m.id,c:m.c||'guia',tema:m.c==='vendas'?'ins':'',camp:m.camp||'Campanhas da equipe',n:[m.tit,m.tit],d:[m.ds||'',m.ds||''],f:ls.map(l=>[m.fm||'outro',l,matU(m),matU(m),m.dn||'arte.jpg']),tx:{pt:m.tpt,es:m.tes},mat:m,hid:!m.on})});return out}
function openLib(v,c,f){DV=v;LB.c=c||'';LB.f=f||'';LB.t='';go('div')}
function libHead(s,title,sub){const b=el('button','bk');b.innerHTML=ic('back')+'Divulgação';b.onclick=()=>{DV='';renderDiv();scrollTo(0,0)};s.append(b);const h=el('div','ph2');h.innerHTML='<div><h2></h2>'+(sub?'<p class="sub"></p>':'')+'</div>';h.querySelector('h2').textContent=title;if(sub)h.querySelector('.sub').textContent=sub;s.append(h);return h}
function chipRow(opts,val,fn){const c=el('div','chips');opts.forEach(([k,l])=>{const b=el('button');b.textContent=l;b.setAttribute('aria-pressed',val===k);b.onclick=()=>fn(k);c.append(b)});return c}
async function shareAny(u,n,t,txt){if(txt)copySync(txt);const ok=await shareUrl(u,n,t);if(txt)toast('Legenda copiada. Cole na publicação.');return ok}
function defCap(a,l){const pt=l==='pt',tm=temaOf(a);const C={emp:['💼 Vagas, cursos e oportunidades de Santa Rita no Conecta. Publicar é grátis.\n👉 guiadesantarita.com/empleos','💼 Empleos, cursos y oportunidades de Santa Rita en Conecta. Publicar es gratis.\n👉 guiadesantarita.com/empleos'],
  cla:['🛍️ Compra e venda em Santa Rita: anuncie e encontre no Conecta e no grupo Mercado & Negócios.\n👉 guiadesantarita.com/grupo','🛍️ Compra y venta en Santa Rita: anunciá y encontrá en Conecta y en el grupo Mercado & Negocios.\n👉 guiadesantarita.com/grupo'],
  eve:['📅 Tudo o que acontece em Santa Rita está na Agenda do Conecta.\n👉 guiadesantarita.com/conecta/agenda','📅 Todo lo que pasa en Santa Rita está en la Agenda de Conecta.\n👉 guiadesantarita.com/conecta/agenda']};
 if(C[tm])return C[tm][pt?0:1];return a.c==='conecta'?(pt?'💜 Conecta Santa Rita: empregos, oportunidades, comunidade e eventos da cidade. Publicar é grátis.\n👉 guiadesantarita.com/conecta':'💜 Conecta Santa Rita: empleos, oportunidades, comunidad y eventos de la ciudad. Publicar es gratis.\n👉 guiadesantarita.com/conecta'):(pt?'📍 Guia de Santa Rita: negócios, serviços e telefones úteis da cidade, com contato direto no WhatsApp.\n👉 guiadesantarita.com':'📍 Guía de Santa Rita: negocios, servicios y teléfonos útiles de la ciudad, con contacto directo por WhatsApp.\n👉 guiadesantarita.com')}
function viewer(a,pf){const M=modal(a.n[UL==='es'?1:0]);const b=M.b;const langs=[...new Set(a.f.map(x=>x[1]))];let l=langs.includes(LB.l||L)?(LB.l||L):langs[0];let fm=pf&&a.f.some(x=>x[0]===pf)?pf:a.f[0][0];
 const draw=()=>{b.innerHTML='';const fs=a.f.filter(x=>x[1]===l);let f=fs.find(x=>x[0]===fm)||fs[0];fm=f[0];
  const pv=el('div','vw');pv.innerHTML=/video/.test(a.mat&&a.mat.mime||'')?'<video controls playsinline preload="metadata"></video>':'<img alt="">';pv.firstChild.src=f[2];b.append(pv);
  const mt=el('div','meta');mt.innerHTML='<span class="tag">'+esc(FMN[fm]||fm)+'</span>'+(FMD[fm]?'<span class="tag">'+FMD[fm]+'</span>':'')+(FMU[fm]?'<span class="tag">'+FMU[fm]+'</span>':'')+'<span class="tag">'+esc(CATN[a.c]||'')+'</span>';b.append(mt);
  const ctl=el('div','row');ctl.style.alignItems='center';if(langs.length>1){const lg=el('div','lgsel');langs.forEach(x=>{const z=el('button');z.type='button';z.textContent=x==='pt'?'Português':'Español';z.setAttribute('aria-pressed',x===l);z.onclick=()=>{l=x;draw()};lg.append(z)});ctl.append(lg)}
  if(fs.length>1){const sg=el('div','seg');sg.style.margin='0';fs.forEach(x=>{const z=el('button');z.type='button';z.textContent=FMN[x[0]]||x[0];z.setAttribute('aria-pressed',x[0]===fm);z.onclick=()=>{fm=x[0];draw()};sg.append(z)});ctl.append(sg)}if(ctl.children.length)b.append(ctl);
  const tx=a.tx&&(a.tx[l]||a.tx.pt||a.tx.es)||defCap(a,l);const nm=a.n[l==='es'?1:0];
  const r=el('div','row');r.innerHTML='<button type="button" class="btn p f" data-d>'+ic('dl')+'Baixar</button><button type="button" class="btn f" data-s>'+ic('sh')+'Compartilhar</button><button type="button" class="btn f" data-c>'+ic('cp')+'Copiar texto</button>';b.append(r);
  r.querySelector('[data-d]').onclick=()=>{dlUrl(a.mat?matU(a.mat,1):f[2],f[4]);logH('baixou: '+nm,FMN[fm])};
  r.querySelector('[data-s]').onclick=async()=>{if(await shareAny(f[2],f[4],nm,tx))logH('compartilhou: '+nm,FMN[fm])};
  r.querySelector('[data-c]').onclick=()=>{copy(tx);logH('copiou texto: '+nm,l)};
  b.append(el('p','note','Compartilhar copia o texto e abre o menu do celular (WhatsApp, Status, Instagram, Facebook). Depois é só colar.'));
  b.append(txBox('Texto da publicação',tx,l.toUpperCase(),'texto: '+nm));
  if(adm()){const ad=el('div','row');ad.innerHTML=a.mat?'<button type="button" class="btn s" data-e>'+ic('edit')+'Editar material</button>':'<button type="button" class="btn s" data-h>'+(a.hid?'Mostrar para a equipe':'Ocultar da equipe')+'</button>';b.append(ad);
   if(a.mat)ad.querySelector('[data-e]').onclick=()=>{M.close();matForm(a.mat)};else ad.querySelector('[data-h]').onclick=async()=>{await api('ocultar',{k:a.k,on:!a.hid});const h=new Set(D.hid||[]);a.hid?h.delete(a.k):h.add(a.k);D.hid=[...h];a.hid=!a.hid;M.close();renderLib();toast(a.hid?'Oculto para os vendedores':'Visível de novo')}}};draw()}
function artCard(a){const c=el('button','ac2'+(a.hid?' hz':''));c.type='button';const l=LB.l||L;const fs=a.f.filter(x=>!LB.f||x[0]===LB.f);const pick=fs.find(x=>x[1]===l)||fs[0]||a.f[0];const langs=[...new Set(a.f.map(x=>x[1]))];const fms=[...new Set(a.f.map(x=>x[0]))];
 c.innerHTML='<span class="th"><img loading="lazy" alt=""><span class="lgs">'+langs.map(x=>'<i>'+x.toUpperCase()+'</i>').join('')+'</span></span><b></b><small></small>';c.querySelector('img').src=pick[3];c.querySelector('b').textContent=a.n[l==='es'?1:0];
 c.querySelector('small').textContent=[fms.map(x=>(FMN[x]||x).split(' /')[0]).join(' · '),a.hid?'oculto':''].filter(Boolean).join(' · ');c.onclick=()=>viewer(a,LB.f||pick[0]);return c}
function fileCard(o,kind){const c=el('div','fc');const vid=kind==='video',pdf=kind==='doc';
 c.innerHTML='<span class="th'+(o.dark?' dk':'')+'">'+(vid?'<video preload="metadata" muted playsinline></video>':pdf?'<i class="ft">PDF</i>':'<img loading="lazy" alt="">')+'</span><b></b><small></small><div class="row"><button class="btn s f" data-d>'+ic('dl')+'Baixar</button><button class="btn s" data-s aria-label="Compartilhar">'+ic('sh')+'</button></div>';
 const m=c.querySelector('img,video');if(m)m.src=o.u+(vid?'#t=1':'');c.querySelector('b').textContent=o.n;c.querySelector('small').textContent=[o.l?o.l.toUpperCase():'',CATN[o.c]||''].filter(Boolean).join(' · ');
 const dn=o.dn||o.u.split('/').pop().split('?')[0];c.querySelector('[data-d]').onclick=()=>{dlUrl(o.dl||o.u,dn);logH('baixou: '+o.n,kind)};c.querySelector('[data-s]').onclick=()=>shareAny(o.u,dn,o.n);
 c.querySelector('.th').onclick=()=>pdf?open(o.u,'_blank'):viewer({n:[o.n,o.n],c:o.c,f:[[vid?'video':kind==='logo'?'logo':'outro',o.l||'pt',o.u,o.u,dn]],mat:o.mat,tx:{pt:' ',es:' '}});return c}
const matFiles=fm=>(D.mat||[]).filter(m=>m.f&&(m.on||adm())&&(fm==='logo'?m.fm==='logo':fm==='video'?isVid(m):fm==='doc'?isPdf(m):false)).map(m=>({n:m.tit,l:m.l,c:m.c,u:matU(m),dl:matU(m,1),dn:m.dn,mat:m}));
function addBtn(h,lbl,fn){if(!adm())return;const b=el('button','btn p sm');b.innerHTML=ic('plus')+'<span>'+lbl+'</span>';b.onclick=fn;h.append(b)}
function grid(items,kind){const g=el('div','agr');items.forEach(o=>g.append(fileCard(o,/\.pdf/.test(o.u)||(o.mat&&isPdf(o.mat))?'doc':/\.mp4/.test(o.u)||(o.mat&&isVid(o.mat))?'video':kind)));return g}
async function renderLib(){const s=$('#t-lib');s.innerHTML='<p class="empty">Carregando materiais…</p>';await loadCat();s.innerHTML='';const q=DQ.trim().toLowerCase();const mq=x=>!q||JSON.stringify(x).toLowerCase().includes(q);const brand=o=>!LB.c||o.c===LB.c||(LB.c!=='vendas'&&o.c==='parceria');
 if(DV==='artes'){const h=libHead(s,'Artes e publicações','Feed, Stories, flyers e banners da Guía e do Conecta, em português e espanhol.');addBtn(h,'Novo',()=>matForm());
  const sr=el('label','srch');sr.innerHTML=ic('srch')+'<input type="search" placeholder="Buscar arte…">';const si=sr.querySelector('input');si.value=DQ;si.onchange=()=>{DQ=si.value;renderLib()};s.append(sr);
  s.append(chipRow([['','Todas as marcas'],['guia','Guía Santa Rita'],['conecta','Conecta Santa Rita']],LB.c,k=>{LB.c=k;renderLib()}));
  s.append(chipRow([['','Todos os temas'],...TEMAS],LB.t,k=>{LB.t=k;renderLib()}));
  s.append(chipRow([['','Todos os formatos'],['story','Story / Status'],['feed','Feed'],['sq','Quadrado'],['flyer','Flyer'],['banner','Banner']],LB.f,k=>{LB.f=k;renderLib()}));
  s.append(chipRow([['','PT e ES'],['pt','Português'],['es','Español']],LB.l,k=>{LB.l=k;renderLib()}));
  const l=allArts().filter(a=>brand(a)&&(!LB.t||temaOf(a)===LB.t)&&(!LB.f||a.f.some(x=>x[0]===LB.f))&&(!LB.l||a.f.some(x=>x[1]===LB.l))&&mq([a.n,a.d,a.camp]));
  s.append(el('p','note',l.length+' arte(s)'));const groups=LB.t?[[LB.t,TEMAS.find(x=>x[0]===LB.t)[1]]]:[['_c','Campanhas da equipe'],...TEMAS];
  groups.forEach(([k,n])=>{const g=l.filter(a=>k==='_c'?a.mat:(!a.mat||LB.t)&&temaOf(a)===k);if(!g.length)return;secHead(s,esc(n)+' <span class="cnt">'+g.length+'</span>');const gr=el('div','agr');g.forEach(a=>gr.append(artCard(a)));s.append(gr)});if(!l.length)s.append(el('p','empty','Nenhuma arte com esse filtro.'));return}
 if(DV==='camp'){const h=libHead(s,'Campanhas da equipe','Materiais publicados pela administração. Aparecem aqui sem mexer no site.');addBtn(h,'Novo',()=>matForm());
  const ph=el('button','cpn');ph.innerHTML=ic('meg')+'<div><b>Postar hoje</b><small>Campanha do dia com artes e textos prontos</small></div>';ph.onclick=()=>{DV='hoje';renderDiv()};s.append(ph);
  const ms=allArts().filter(a=>a.mat&&mq(a.n));const camps=[...new Set(ms.map(a=>a.camp))];camps.forEach(cp=>{secHead(s,esc(cp));const g=el('div','agr');ms.filter(a=>a.camp===cp).forEach(a=>g.append(artCard(a)));s.append(g)});
  const tx=(D.mat||[]).filter(m=>!m.f&&(m.on||adm())&&mq(m));if(tx.length){secHead(s,'Textos das campanhas');tx.forEach(m=>s.append(txBox(m.tit+(m.camp?' · '+m.camp:''),(L==='es'&&m.tes)||m.tpt||m.tes,L.toUpperCase(),'texto: '+m.tit)))}
  if(!ms.length&&!tx.length)s.append(el('p','empty',adm()?'Nenhuma campanha ainda. Toque em "Novo" para publicar a primeira.':'A administração ainda não publicou campanhas.'));return}
 const kits={logos:['Logos oficiais','Logos para baixar. Os brancos são para fundos escuros.',[...matFiles('logo'),...CAT.logos],'logo','logo'],
  videos:['Vídeos e Reels','Vídeos da Guía para Status, Stories e Reels.',[...matFiles('video'),...CAT.videos],'video','video'],
  redes:['Kit para redes sociais','Capas, carrosséis, destaques e fotos de perfil.',CAT.redes,'img','outro'],
  impr:['Para imprimir','Cartão de visita, roll-up e QR codes.',[...CAT.impr,...CAT.qr],'img','outro']};
 if(kits[DV]){const [t,sb,items,kind,fm]=kits[DV];const h=libHead(s,t,sb);addBtn(h,'Novo',()=>matForm({fm}));
  s.append(chipRow([['','Todos'],['guia','Guía'],['conecta','Conecta']],LB.c,k=>{LB.c=k;renderLib()}));const l=items.filter(o=>brand(o)&&mq(o));s.append(grid(l,kind));if(!l.length)s.append(el('p','empty','Nada aqui.'));return}
 if(DV==='materiais'){const h=libHead(s,'Materiais','Logos, apresentações institucionais, documentos, manuais e materiais comerciais.');addBtn(h,'Novo',()=>matForm({fm:'doc'}));
  const v=el('button','cpn');v.innerHTML=ic('hand')+'<div><b>Materiais comerciais com preços</b><small>Planos, argumentos e artes de venda (Vendas)</small></div>';v.onclick=()=>go('resp');s.append(v);
  secHead(s,'Apresentações e documentos');s.append(grid([...matFiles('doc'),...CAT.docs].filter(mq),'doc'));
  secHead(s,'Logos oficiais','Ver todos',()=>openLib('logos'));s.append(grid(CAT.logos.slice(0,4),'logo'));
  secHead(s,'Telas do aplicativo');s.append(grid(CAT.app.filter(mq),'img'));return}
 if(DV==='textos'){const h=libHead(s,'Textos prontos','Toque em Copiar e cole onde quiser.');addBtn(h,'Novo',()=>matForm({fm:'outro'}));const lg=el('div','lgsel');lg.style.marginBottom='12px';[['pt','Português'],['es','Español']].forEach(([k,n])=>{const z=el('button');z.textContent=n;z.setAttribute('aria-pressed',L===k);z.onclick=()=>{L=k;try{localStorage.setItem('eqL',L)}catch(e){}renderLib()};lg.append(z)});s.append(lg);
  const groups={};CAT.tx.filter(mq).forEach(x=>{(groups[x.c]=groups[x.c]||[]).push(x)});Object.keys(groups).forEach(c=>{secHead(s,esc((CAT.txc[c]||[c])[0]));groups[c].forEach(x=>s.append(txBox(x.n[L==='pt'?0:1],x[L],L.toUpperCase(),'texto: '+x.n[0])))});
  const tx=(D.mat||[]).filter(m=>(m.tpt||m.tes)&&(m.on||adm())&&mq(m));if(tx.length){secHead(s,'Textos das campanhas');tx.forEach(m=>s.append(txBox(m.tit,(L==='es'&&m.tes)||m.tpt||m.tes,L.toUpperCase(),'texto: '+m.tit)))}return}
 if(DV==='links'){libHead(s,'Links de divulgação','Links oficiais para colar em mensagens, bio e status.');
  [['Guía de Santa Rita','https://guiadesantarita.com'],['Conecta Santa Rita','https://guiadesantarita.com/conecta'],['Agenda de eventos','https://guiadesantarita.com/conecta/agenda'],['Grupo Mercado & Negócios','https://guiadesantarita.com/grupo'],['Grupo Conecta Empleos y Oportunidades','https://guiadesantarita.com/empleos'],['Planos para negócios','https://guiadesantarita.com/anunciar'],['Central de Divulgação pública','https://guiadesantarita.com/divulgacao/'],['Instagram da Guía','https://instagram.com/guiasantarita'],['Instagram do Conecta','https://instagram.com/conecta_santaritapy']].forEach(([n,u])=>{const b=el('div','box');b.style.display='flex';b.style.alignItems='center';b.style.gap='10px';b.innerHTML='<div style="flex:1;min-width:0"><b style="font-size:14px"></b><div class="note" style="margin:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"></div></div><button class="btn s" data-c>'+ic('cp')+'Copiar</button><a class="btn s" target="_blank" rel="noopener" aria-label="Abrir">'+ic('lnk')+'</a>';b.querySelector('b').textContent=n;b.querySelector('.note').textContent=u.replace('https://','');b.querySelector('a').href=u;b.querySelector('[data-c]').onclick=()=>{copy(u);logH('copiou link: '+n,'')};s.append(b)});return}
 if(DV==='gerir'){const h=libHead(s,'Gerenciar materiais','Suba artes, logos, vídeos, PDFs e textos. Eles aparecem na hora para toda a equipe.');addBtn(h,'Novo',()=>matForm());
  const b=el('div','box ls');if(!(D.mat||[]).length)b.innerHTML='<p class="empty">Nenhum material enviado ainda.</p>';
  (D.mat||[]).forEach(m=>{const it=el('div','it');it.innerHTML='<span class="th sm">'+(isImg(m)?'<img loading="lazy" alt="">':'<i class="ft">'+(isPdf(m)?'PDF':isVid(m)?'▶':'Aa')+'</i>')+'</span><div class="bd"><b></b><small></small></div><div class="ac"><span class="tag'+(m.on?' done':'')+'">'+(m.on?'visível':'oculto')+'</span></div>';if(isImg(m))it.querySelector('img').src=matU(m);
   it.querySelector('b').textContent=m.tit;it.querySelector('small').textContent=[CATN[m.c],m.camp,FMN[m.fm],(m.l||'').toUpperCase()].filter(Boolean).join(' · ');it.onclick=()=>matForm(m);b.append(it)});s.append(b);
  s.append(el('p','note','Para esconder uma arte que já vem com a Central, abra a arte em "Artes e publicações" e toque em "Ocultar da equipe".'));return}}
function matForm(m){const v=Object.assign({c:'guia',fm:'story',l:'pt',on:'1',camp:''},m||{},m?{on:m.on?'1':''}:{});const camps=[...new Set((D.mat||[]).map(x=>x.camp).filter(Boolean))];
 const M=sheet(m&&m.id?'Editar material':'Adicionar material',[['tit','Nome do material *'],['c','Marca','select',[['guia','Guia de Santa Rita'],['conecta','Conecta Santa Rita'],['parceria','Parceria Guia + Conecta'],['vendas','Comercial / vendas']]],['camp','Campanha (ex.: Natal 2026)'],['fm','Formato','select',Object.entries(FMN)],['l','Idioma','select',[['pt','Português'],['es','Español'],['','Os dois / sem texto']]],['ds','Descrição curta'],['tpt','Legenda ou texto em português','area'],['tes','Legenda ou texto em espanhol','area'],['on','Visível para a equipe','select',[['1','Sim'],['','Não (rascunho)']]]],v,
  async x=>{const fd=new FormData();fd.append('a','mat_salvar');if(m&&m.id)fd.append('id',m.id);Object.entries(x).forEach(([k,val])=>{if(['tit','c','camp','fm','l','ds','tpt','tes','on'].includes(k))fd.append(k,val)});const fi=M.f.querySelector('[name=arq]');if(fi&&fi.files[0])fd.append('arq',fi.files[0]);
   const bt=M.f.querySelector('[type=submit]');bt.textContent='Enviando…';
   const r=await fetch(location.pathname,{method:'POST',headers:{'X-Eq':'1'},credentials:'same-origin',body:fd});const j=await r.json().catch(()=>({ok:0,e:r.status===413?'Arquivo grande demais para o servidor':'Erro no servidor'}));bt.textContent='Salvar';if(!j.ok)throw new Error(j.e||'Erro');
   const i=(D.mat=D.mat||[]).findIndex(y=>y.id===j.x.id);if(i>=0)D.mat[i]=j.x;else D.mat.unshift(j.x);toast('Material salvo ✓');if(DV)renderLib();else renderDiv()},
  {del:m&&m.id&&(async()=>{await api('mat_apagar',{id:m.id});D.mat=D.mat.filter(y=>y.id!==m.id);if(DV)renderLib()}),init:(inp,info)=>{const lb=el('label','fld');lb.innerHTML='<span>'+(m&&m.f?'Trocar arquivo (opcional)':'Arquivo: imagem, PDF ou vídeo')+'</span><input type="file" name="arq" accept="image/*,application/pdf,video/mp4,video/quicktime">';inp.tit.closest('label').after(lb);
   const dl=el('datalist');dl.id='campL';camps.forEach(c=>{const o=el('option');o.value=c;dl.append(o)});inp.camp.setAttribute('list','campL');inp.camp.after(dl);
   info.innerHTML='<div>Sem arquivo e só com texto, vira um texto pronto. Formato "Logo", "Vídeo" ou "Apresentação" coloca o material na seção certa.</div>'}})}
const LIBV=['artes','camp','logos','textos','materiais','videos','redes','impr','links','gerir'];
function tile(i,t,d,fn,cls,cnt){const b=el('button','tl'+(cls?' '+cls:''));b.innerHTML='<span>'+ic(I[i]?i:'img')+'</span><div><b></b><small></small></div>'+(cnt!=null?'<em>'+cnt+'</em>':'');b.querySelector('b').textContent=t;b.querySelector('small').textContent=d;b.onclick=fn;return b}
async function renderDiv(){const sg=$('#divSeg');sg.innerHTML='';DVS.forEach(([k])=>$('#t-'+k).hidden=DV!==k);$('#t-lib').hidden=!LIBV.includes(DV);
 if(LIBV.includes(DV)){renderLib();return}
 if(DV){const b=el('button','bk');b.innerHTML=ic('back')+'Divulgação';b.onclick=()=>{DV='';renderDiv();scrollTo(0,0)};sg.append(b);const T=DVS.find(x=>x[0]===DV);if(!dvDone[DV]){dvDone[DV]=1;T[2]()}return}
 const h=el('div','ph2');h.innerHTML='<div><h2>Divulgação</h2><p class="sub">Tudo o que você precisa para divulgar a Guía e o Conecta.</p></div>';sg.append(h);
 const sr=el('label','srch');sr.innerHTML=ic('srch')+'<input type="search" placeholder="Buscar arte, texto ou material…">';const si=sr.querySelector('input');si.value=DQ;si.onkeydown=e=>{if(e.key==='Enter'&&si.value.trim()){DQ=si.value;openLib('artes')}};sg.append(sr);
 await loadCat();const arts=allArts();const cntB=c=>arts.filter(a=>!c||a.c===c||a.c==='parceria').length;
 secHead(sg,'Por marca');const g0=el('div','dg');g0.append(tile('img','Guía Santa Rita','Negócios, serviços e utilidade',()=>openLib('artes','guia'),'',cntB('guia')),tile('usr','Conecta Santa Rita','Empregos, comunidade e eventos',()=>openLib('artes','conecta'),'',cntB('conecta')));sg.append(g0);
 secHead(sg,'Por tema');const g1=el('div','dg');const TI2={emp:'emp',cla:'meg',eve:'cal',neg:'hand',ins:'lay'};TEMAS.forEach(([k,n])=>{const c=arts.filter(a=>temaOf(a)===k).length;g1.append(tile(TI2[k]||'img',n,'Artes, stories e posts',()=>{DV='artes';LB.c='';LB.f='';LB.t=k;go('div')},'',c))});
 const nc=arts.filter(a=>a.mat).length;g1.append(tile('lay','Campanhas da equipe','Publicadas pela administração',()=>openLib('camp'),'',nc));sg.append(g1);
 secHead(sg,'Por formato');const g2=el('div','dg');[['story','Stories e Status','1080×1920 · WhatsApp e Instagram'],['feed','Posts para Instagram','Feed 1080×1350'],['sq','Quadrado','WhatsApp, Instagram e Facebook'],['flyer','Flyers','A4 para imprimir']].forEach(([f,n,d])=>g2.append(tile(f==='flyer'?'prn':f==='story'?'wa':'ig',n,d,()=>openLib('artes','',f),'',arts.filter(a=>a.f.some(x=>x[0]===f)).length)));sg.append(g2);
 secHead(sg,'Textos, materiais e ferramentas');const g3=el('div','dg');
 g3.append(tile('meg','Postar hoje','Campanha do dia: artes e textos',()=>{DV='hoje';renderDiv()}),tile('doc','Textos prontos','Português e espanhol, com copiar',()=>openLib('textos'),'',CAT.tx.length),tile('lnk','Links de divulgação','Site, grupos e Instagram',()=>openLib('links')),tile('book','Logos oficiais','Para baixar',()=>openLib('logos'),'',CAT.logos.length),
  tile('pres','Materiais e apresentações','Documentos, manuais e telas',()=>openLib('materiais')),tile('play','Vídeos e Reels','Para Status, Stories e Reels',()=>openLib('videos'),'',CAT.videos.length),tile('ig','Kit para redes','Capas, carrosséis e destaques',()=>openLib('redes'),'',CAT.redes.length),tile('prn','Para imprimir','Cartão, roll-up e QR codes',()=>openLib('impr')),
  tile('img','Criar arte','Arte ao vivo com os negócios da Guía',()=>{DV='arte';renderDiv()}),tile('wa','Grupos de WhatsApp','Links, convites e regras',()=>{DV='grp';renderDiv()}));
 if(adm())g3.append(tile('plus','Gerenciar materiais','Subir artes, campanhas, logos e textos',()=>openLib('gerir'),'adm',(D.mat||[]).length));sg.append(g3)}

/* ===================== MAIS ===================== */
function renderMais(){const s=$('#t-mais');s.innerHTML='';pageHead(s,'Minha conta','Perfil, equipe, links e preferências.');
 const me=el('div','box acc');me.innerHTML='<div class="accp">'+avatar(ME,'hav')+'<div><b style="font-size:17px"></b><p class="note"></p></div></div><div class="row"><button class="btn f" data-ft>'+ic('cam')+(ME.ft?'Trocar foto':'Colocar foto')+'</button>'+(ME.ft?'<button class="btn s" data-fx>Tirar foto</button>':'')+'</div><div class="row"><button class="btn f" data-pw>'+ic('key')+'Trocar minha senha</button><button class="btn f" data-o>'+ic('out')+'Sair</button></div><div class="row" style="align-items:center;justify-content:space-between"><span class="note" style="margin:0">'+ic('globe').replace('<svg','<svg style="width:15px;height:15px;vertical-align:-3px;margin-right:4px"')+'Idioma</span><div class="lgsel" id="ulB"><button data-l="pt">Português</button><button data-l="es">Español</button></div></div>';me.querySelector('b').textContent=ME.nome;me.querySelector('p').textContent='Usuário: '+ME.login+' · '+(adm()?'Administrador (vê toda a equipe)':'Vendedor (vê só os seus dados)');
 me.querySelector('[data-o]').onclick=sair;me.querySelectorAll('#ulB button').forEach(b=>{b.setAttribute('aria-pressed',b.dataset.l===UL);b.onclick=()=>{if(b.dataset.l!==UL)setUL(b.dataset.l)}});me.querySelector('[data-ft]').onclick=()=>pickPhoto(ME);if(me.querySelector('[data-fx]'))me.querySelector('[data-fx]').onclick=async()=>{const j=await api('foto',{id:ME.id,del:1});updUser(j.x)};me.querySelector('[data-pw]').onclick=()=>sheet('Trocar minha senha',[['old','Senha atual','password'],['new','Senha nova (8 ou mais)','password'],['new2','Repita a senha nova','password']],{},async x=>{if(x.new!==x.new2)throw new Error('As senhas novas não são iguais');await api('senha',{old:x.old,new:x.new});toast('Senha trocada ✓')});s.append(me);
 if(adm()){s.append(el('h3','','Equipe'));const b=el('div','box ls');D.users.forEach(u=>{const it=el('div','it');it.innerHTML=avatar(u,'av'+(u.papel==='admin'?' adm':''))+'<div class="bd"><b></b><small></small></div><div class="ac"><span class="tag'+(u.ativo?' done':'')+'">'+(u.ativo?'ativo':'sem acesso')+'</span></div>';it.querySelector('b').textContent=u.nome;it.querySelector('small').textContent='usuário: '+u.login+' · '+(u.papel==='admin'?'administrador':'vendedor')+(u.meta?' · meta '+u.meta+'/mês':'');it.onclick=()=>userForm(u);b.append(it)});s.append(b);
  const nb=el('button','btn p big');nb.innerHTML=ic('plus')+'Novo vendedor';nb.onclick=()=>userForm();s.append(nb);
  s.append(el('p','note','Cada vendedor entra em guiadesantarita.com/equipe com o próprio usuário e senha e só vê a agenda, os clientes e os contatos dele. Para tirar o acesso de alguém, abra o nome e escolha "Sem acesso": sai na hora de todos os celulares.'))}
 s.append(el('h3','','Links'));
 const lk=el('div','box lk');lk.style.padding='4px 14px';[['Central de Divulgação pública','Logos, artes, vídeos e textos para parceiros','/divulgacao/'],['Painel da Guia (admin)','Cadastrar e editar negócios','https://araujotechsistemas.com/admin/'],['Guia de Santa Rita','guiadesantarita.com','/'],['Conecta Santa Rita','guiadesantarita.com/conecta','/conecta/'],['Planos para negócios','guiadesantarita.com/anunciar','/anunciar/'],['Instagram da Guia','@guiasantarita','https://instagram.com/guiasantarita'],['Instagram do Conecta','@conecta_santaritapy','https://instagram.com/conecta_santaritapy']].forEach(([t,d,u])=>{const a=el('a');a.href=u;a.target='_blank';a.rel='noopener';a.innerHTML=ic('lnk')+'<div><b></b><span></span></div>';a.querySelector('b').textContent=t;a.querySelector('span').textContent=d;lk.append(a)});s.append(lk);
 const sh=el('div','box');sh.innerHTML='<b>Usar como aplicativo</b><p class="note">Coloque a Central na tela inicial do celular. O acesso fica salvo por 30 dias.</p><div class="row"><button class="btn f" data-a>'+ic('ok')+'Adicionar à tela inicial</button></div>';
 sh.querySelector('[data-a]').onclick=()=>toast('No iPhone: botão Compartilhar › Adicionar à Tela de Início. No Android: menu ⋮ › Adicionar à tela inicial.');s.append(sh);
 s.append(el('h3','','O que você divulgou neste celular'));const h=hist();const b=el('div','box');
 if(!h.length)b.innerHTML='<p class="empty">Ainda nada. O que você enviar, copiar ou marcar aparece aqui.</p>';else{const ul=el('ul','hist');h.slice(0,80).forEach(x=>{const li=el('li');const d=new Date(x.d);li.innerHTML='<b></b><small></small>';li.querySelector('b').textContent=x.w;li.querySelector('small').textContent=d.toLocaleDateString('pt-BR')+' '+d.toLocaleTimeString('pt-BR',{hour:'2-digit',minute:'2-digit'})+(x.c?' · '+x.c:'');ul.append(li)});b.append(ul);
  const cl=el('div','row');cl.innerHTML='<button class="btn s">Limpar histórico</button>';cl.querySelector('button').onclick=()=>{if(confirm('Apagar o histórico deste celular?')){localStorage.removeItem(HK);renderMais()}};b.append(cl)}
 s.append(b)}
function userForm(u){const v=Object.assign({papel:'vend',ativo:'1',meta:''},u||{},u?{ativo:u.ativo?'1':'',meta:u.meta||''}:{});
 sheet(u?'Editar acesso':'Novo vendedor',[['nome','Nome *'],['login','Usuário para entrar * (sem espaço)'],['senha',u?'Nova senha (deixe vazio para manter)':'Senha * (8 ou mais)','text'],['papel','Permissão','select',[['vend','Vendedor: vê só os próprios dados'],['admin','Administrador: vê e controla tudo']]],['ativo','Acesso','select',[['1','Ativo'],['','Sem acesso']]],['meta','Meta de fechamentos por mês','number']],v,
  async x=>{const j=await api('usuario',{x:Object.assign(x,{id:u?u.id:'',ativo:x.ativo==='1',meta:num(x.meta)})});const i=D.users.findIndex(y=>y.id===j.x.id);if(i>=0)D.users[i]=j.x;else D.users.push(j.x);if(j.x.id===ME.id)ME=j.x;renderMais();done.inicio=0;
   if(x.senha){const msg='Seu acesso à Central do Vendedor da Guia de Santa Rita:\n\n🔗 https://guiadesantarita.com/equipe\n👤 Usuário: '+j.x.login+'\n🔑 Senha: '+x.senha+'\n\nNo primeiro acesso, troque a senha em "Minha conta".';
    const M=modal('Acesso pronto ✓');M.b.append(txBox('Mande para '+j.x.nome,msg,'',''));}else toast('Salvo ✓')},
  {init:(inp,info)=>{inp.login.autocapitalize='none';if(u){const fb=el('button','btn s');fb.type='button';fb.innerHTML=ic('cam')+(u.ft?'Trocar foto':'Colocar foto');fb.onclick=()=>pickPhoto(u);info.before(fb)}if(!u){const g=()=>{const p='abcdefghjkmnpqrstuvwxyz23456789';let r='';const a=crypto.getRandomValues(new Uint8Array(10));a.forEach(n=>r+=p[n%p.length]);return r.slice(0,5)+'-'+r.slice(5)};inp.senha.value=g();info.innerHTML='<div class="ok">Senha sugerida já preenchida. Depois de salvar aparece a mensagem pronta para mandar ao vendedor.</div>'}}})}

/* ===================== navegação ===================== */
const TABS=[['inicio','Início','home',renderInicio],['agenda','Agenda','cal',renderAgenda],['cli','Clientes','usr',renderCli],['div','Divulgar','meg',renderDiv],['resp','Vendas','hand',renderResp],['perf','Desempenho','bars',renderPerf,1],['mais','Conta','more',renderMais,1]];
let cur='inicio';const done={};
function go(t){if(DVS.some(x=>x[0]===t)){DV=t;t='div'}if(t==='div')done.div=0;if(t==='perf')done.perf=0;if(!TABS.some(x=>x[0]===t))t='inicio';cur=t;TABS.forEach(([k])=>{$('#t-'+k).classList.toggle('on',k===t)});$('#nav').querySelectorAll('button').forEach(b=>b.setAttribute('aria-current',b.dataset.t===t));const T=TABS.find(x=>x[0]===t);if(!done[t]||t==='mais'){done[t]=1;T[3]()}scrollTo(0,0);try{history.replaceState(null,'','#'+(t==='div'?DV||'div':t))}catch(e){}}
$('#nav').innerHTML=TABS.filter(x=>!x[4]).map(([k,t,i])=>'<button data-t="'+k+'">'+ic(i)+t+'</button>').join('');$('#nav').querySelectorAll('button').forEach(b=>b.onclick=()=>{if(b.dataset.t==='div'&&cur==='div')DV='';if(b.dataset.t==='agenda'&&cur==='agenda'){AG.v='dia';AG.d=TODAY()}go(b.dataset.t)});
$('#meB').onclick=()=>go('mais');$('#bellB').onclick=bellSheet;trDom(document.body);
const d0=new Date();$('#hdD').textContent='Guía + Conecta · '+DN.pt[d0.getDay()]+', '+d0.getDate()+'/'+(d0.getMonth()+1);
function setMe(){$('#meB').innerHTML=avatar(ME,'mi')+'<span class="pn"></span>';$('#meB .pn').textContent=ME.nome}
function setBell(){if(!ME)return;const C=counts();const n=C.atr.length+C.fol.length+C.hj.length;$('#bellB').innerHTML=ic('bell')+(n?'<em>'+(n>99?'99+':n)+'</em>':'')}
function bellSheet(){const C=counts();const M=modal(UL==='es'?'Notificaciones':'Notificações');const b=M.b;
 const sec=(t,arr,fn)=>{if(!arr.length)return;b.append(el('h3','',t+' ('+arr.length+')'));const l=list(arr,fn,'');l.querySelectorAll('.it').forEach(n=>n.addEventListener('click',()=>M.close(),true));b.append(l)};
 sec('Compromissos atrasados',C.atr.sort(byDH),m=>cmpItem(m,1));sec('Clientes para contatar',C.fol.sort((a,b)=>a.prox.localeCompare(b.prox)),cliItem);sec('Agendados para hoje',C.hj.sort(byDH),m=>cmpItem(m));
 if(!b.children.length)b.innerHTML='<p class="empty">Tudo em dia. Nenhuma pendência.</p>'}
let ART=[],NOK=0;
async function unlock(p){if(!p)return false;
 try{const j=await (await fetch(A+'equipe.enc.json',{cache:'no-cache'})).json();const b=x=>Uint8Array.from(atob(x),c=>c.charCodeAt(0));
  const base=await crypto.subtle.importKey('raw',new TextEncoder().encode(p),'PBKDF2',false,['deriveKey']);
  const key=await crypto.subtle.deriveKey({name:'PBKDF2',salt:b(j.s),iterations:j.n,hash:'SHA-256'},base,{name:'AES-GCM',length:256},false,['decrypt']);
  const d=JSON.parse(new TextDecoder().decode(await crypto.subtle.decrypt({name:'AES-GCM',iv:b(j.i)},key,b(j.d))));R=d.r||[];ART=d.art||[];return true}catch(e){return false}}
const sair=()=>{location.href=location.pathname+'?sair=1'};
(async()=>{try{localStorage.removeItem('eqP')}catch(e){}
 $('#t-inicio').innerHTML='<p class="empty">Carregando sua agenda…</p>';
 let K='';try{const m=await api('me');ME=m.u;K=m.k||'';const x=await api('dados');D={cli:x.cli,cmp:x.cmp,atd:x.atd,users:x.users,mat:x.mat||[],hid:x.hid||[]}}catch(e){$('#t-inicio').innerHTML='<p class="empty">Não foi possível carregar. <a href="">Tentar de novo</a></p>';return}
 setMe();setBell();
 const h=(location.hash||'').slice(1);go(h||'inicio');
 const ok=await unlock(K);if(!ok)NOK=1;done.resp=0;if(cur==='resp')renderResp()})();
</script></body></html>
