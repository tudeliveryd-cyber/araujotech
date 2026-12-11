<?php
@ini_set('display_errors', '0'); error_reporting(0);
// 11/12: prévia bonita das fichas no WhatsApp/Facebook (1200x630, roxo da Guía): logo, nome, categoria e cidade.
// /guia/og.php?n=<negócio com catálogo>  ou  /guia/og.php?d=<endereço da ficha simples (/negocio/<nome>)>
// Se faltar o GD com fontes no servidor, ou o negócio não existir, manda a foto padrão da Guía (como antes).
// A imagem fica guardada no servidor e só é refeita quando o nome, a categoria, o logo ou a capa mudam.
require __DIR__ . '/../sitio/prods_lib.php';
require __DIR__ . '/../sitio/guia_lib.php';
$FB = 'https://araujotechsistemas.com/img/guia/og-guia-capa.jpg';
$fail = function () use ($FB) { header('Cache-Control: public, max-age=600'); header('Location: ' . $FB, true, 302); exit; };
if (!function_exists('imagettftext') || !function_exists('imagecreatetruecolor')) $fail();
$n = strtolower((string)($_GET['n'] ?? '')); $d = (string)($_GET['d'] ?? ''); $jv = (string)($_GET['j'] ?? ''); // 11/12: j = vaga de emprego (/vacante/<id>)
$name = ''; $sub = ''; $logo = ''; $cover = ''; $badge = '';
$tx = function ($v) { if (is_array($v)) return trim((string)($v['es'] ?? $v['pt'] ?? '')); return trim((string)$v); };
if (preg_match('/^[a-z0-9][a-z0-9-]{1,60}$/', $n)) {
  foreach (guia_clients() as $c) if ($c['id'] === $n) {
    $name = $c['name']; $sub = implode(' · ', array_filter([$c['segEs'], $c['city'] ?: 'Santa Rita']));
    $logo = preg_match('#^https://[^\s"\'<>]+$#', $c['logo']) ? $c['logo'] : '';
    if (!empty($c['dest']) || !empty($c['vip'])) $badge = 'Recomendado';
    $sh = at_shop_cfg($n); $st = $sh['cfg']['store'] ?? [];
    if (!$name) $name = $tx($st['name'] ?? $n);
    if (preg_match('/^m:([a-z0-9]{2,24})$/', (string)($st['cover'] ?? ''), $m)) $cover = 'https://araujotechsistemas.com/sitio/pimg.php?s=' . rawurlencode($n) . '&k=' . $m[1];
    break;
  }
} elseif (preg_match('/^[A-Za-z0-9._:-]{2,90}$/', $jv)) {
  $jid = str_replace('.', ':', $jv);
  foreach (guia_jobs(false) as $j) if ($j['id'] === $jid) {
    $name = (string)$j['t']; $co = is_array($j['co'] ?? null) ? (string)($j['co']['n'] ?? '') : '';
    $sub = implode(' · ', array_filter([$co, 'Santa Rita'])); $badge = 'Empleo · Emprego';
    $lo = is_array($j['co'] ?? null) ? (string)($j['co']['logo'] ?? '') : ''; if ($lo !== '') $logo = preg_match('#^https://#', $lo) ? $lo : 'https://guiadesantarita.com' . $lo;
    break;
  }
} elseif (preg_match('/^[A-Za-z0-9_-]{2,90}$/', $d)) {
  $x = guia_item('negocio', $d);
  if ($x) {
    $name = (string)$x['n'];
    $NG = ['food' => 'Comida y bebidas', 'shop' => 'Tiendas y moda', 'health' => 'Salud y belleza', 'home' => 'Hogar y construcción', 'car' => 'Autos, motos y náutica', 'serv' => 'Servicios'];
    foreach (guia_cat(guia_doc()['gcat'] ?? [])['neg'] as $cg) { if ($cg['n']['es'] !== '') $NG[$cg['k']] = $cg['n']['es']; foreach ($cg['tabs'] as $ct) if ($ct['n']['es'] !== '' && $ct['k'] === ($x['sub'] ?? '')) $NG['_sub'] = $ct['n']['es']; }
    $sub = implode(' · ', array_filter([$NG['_sub'] ?? ($NG[$x['g']] ?? ''), trim((string)($x['ci'] ?? '')) ?: 'Santa Rita']));
    $h = 'https://' . (preg_match('/(^|\.)guiadesantarita\.com$/i', (string)($_SERVER['HTTP_HOST'] ?? '')) ? 'guiadesantarita.com' : 'araujotechsistemas.com');
    if (($x['lg'] ?? '') !== '') $logo = $h . $x['lg'];
    $cv = ($x['phh'] ?? '') !== '' ? $x['phh'] : ($x['ph'] ?? ''); if ($cv !== '') $cover = $h . $cv;
    if (!empty($x['pr']) && (!empty($x['dp']) || !empty($x['po']))) $badge = 'Recomendado'; elseif (!empty($x['td'])) $badge = 'Aliado Tu Delivery';
  }
}
if ($name === '') $fail();
$key = md5('v1|' . $name . '|' . $sub . '|' . $logo . '|' . $cover . '|' . $badge);
$dir = __DIR__ . '/../sitio/datos/og'; if (!is_dir($dir)) @mkdir($dir, 0755, true); if (!is_dir($dir) || !is_writable($dir)) $dir = sys_get_temp_dir();
$file = $dir . '/og-' . $key . '.jpg';
header('Content-Type: image/jpeg'); header('Cache-Control: public, max-age=86400');
if (is_file($file) && filesize($file) > 1000) { readfile($file); exit; }

$get = function ($u) {
  if (!preg_match('#^https://(guiadesantarita\.com|araujotechsistemas\.com|[a-z0-9-]+\.araujotechsistemas\.com)/#i', $u)) return null;
  $ctx = stream_context_create(['http' => ['timeout' => 5, 'header' => "User-Agent: GuiaOG/1.0\r\n"], 'ssl' => ['verify_peer' => true]]);
  $b = @file_get_contents($u, false, $ctx, 0, 6000000); if (!$b) return null;
  $im = @imagecreatefromstring($b); return $im ?: null;
};
$W = 1200; $H = 630; $im = imagecreatetruecolor($W, $H); imagealphablending($im, true);
$F = __DIR__ . '/fontes/'; $FB_ = $F . 'RedHatDisplay-Black.ttf'; $FD = $F . 'RedHatDisplay-Bold.ttf'; $FT = $F . 'RedHatText-Medium.ttf';
if (!is_file($FB_) || !is_file($FT)) $fail();
// fundo: degradê roxo da Guía (night → purple), com a foto da capa bem escurecida por trás quando existe
for ($y = 0; $y < $H; $y++) for ($xx = 0; $xx < $W; $xx += 4) { $t = ($xx / $W) * .6 + ($y / $H) * .4; $r = (int)(0x24 + (0x8A - 0x24) * $t * .8); $g = (int)(0x09 + (0x12 - 0x09) * $t); $b = (int)(0x3F + (0xD6 - 0x3F) * $t * .8); imagefilledrectangle($im, $xx, $y, $xx + 3, $y, imagecolorallocate($im, $r, $g, $b)); }
if ($cover && ($cv = $get($cover))) {
  $cw = imagesx($cv); $ch = imagesy($cv); $s = max($W / $cw, $H / $ch); $sw = (int)($W / $s); $shh = (int)($H / $s);
  $tmp = imagecreatetruecolor($W, $H); imagecopyresampled($tmp, $cv, 0, 0, (int)(($cw - $sw) / 2), (int)(($ch - $shh) / 2), $W, $H, $sw, $shh);
  imagecopymerge($im, $tmp, 0, 0, 0, 0, $W, $H, 18); imagedestroy($tmp); imagedestroy($cv);
}
imagefilledrectangle($im, 0, $H - 10, $W, $H, imagecolorallocate($im, 0xFF, 0xC2, 0x1A)); // faixa amarela embaixo
$white = imagecolorallocate($im, 255, 255, 255); $lilac = imagecolorallocate($im, 0xE3, 0xD3, 0xFA); $yel = imagecolorallocate($im, 0xFF, 0xC2, 0x1A); $night = imagecolorallocate($im, 0x24, 0x09, 0x3F); $purple = imagecolorallocate($im, 0x8A, 0x12, 0xD6);
$rr = function ($x1, $y1, $x2, $y2, $r, $col) use ($im) { imagefilledrectangle($im, $x1 + $r, $y1, $x2 - $r, $y2, $col); imagefilledrectangle($im, $x1, $y1 + $r, $x2, $y2 - $r, $col); foreach ([[$x1 + $r, $y1 + $r], [$x2 - $r, $y1 + $r], [$x1 + $r, $y2 - $r], [$x2 - $r, $y2 - $r]] as $p) imagefilledellipse($im, $p[0], $p[1], $r * 2, $r * 2, $col); };
// logo da Guía (branco) no canto
$gl = @imagecreatefrompng(__DIR__ . '/../img/guia/guia-logo-blanco-hd.png');
if ($gl) { $gh = 64; $gw = (int)(imagesx($gl) * $gh / imagesy($gl)); imagealphablending($im, true); imagecopyresampled($im, $gl, 80, 58, 0, 0, $gw, $gh, imagesx($gl), imagesy($gl)); imagedestroy($gl); }
// cartão branco com o logo do negócio (ou as iniciais)
$lx = 80; $ly = 170; $ls = 300;
$rr($lx + 6, $ly + 12, $lx + $ls + 6, $ly + $ls + 12, 44, imagecolorallocatealpha($im, 0, 0, 0, 90));
$rr($lx, $ly, $lx + $ls, $ly + $ls, 44, $white);
$lg = $logo ? $get($logo) : null;
if ($lg) {
  $w0 = imagesx($lg); $h0 = imagesy($lg); $box = $ls - 40; $s = min($box / $w0, $box / $h0); $nw = (int)($w0 * $s); $nh = (int)($h0 * $s);
  imagecopyresampled($im, $lg, $lx + (int)(($ls - $nw) / 2), $ly + (int)(($ls - $nh) / 2), 0, 0, $nw, $nh, $w0, $h0); imagedestroy($lg);
} else {
  $w = preg_split('/\s+/u', trim($name)); $ini = ''; foreach (array_slice($w, 0, 2) as $p) $ini .= mb_strtoupper(mb_substr($p, 0, 1));
  $bb = imagettfbbox(110, 0, $FB_, $ini); $tw = $bb[2] - $bb[0];
  imagettftext($im, 110, 0, $lx + (int)(($ls - $tw) / 2), $ly + 200, $purple, $FB_, $ini);
}
// textos à direita: nome (até 2 linhas, diminui até caber), categoria · cidade, selo
$tx0 = 440; $maxw = $W - $tx0 - 70;
$wrap = function ($t, $size, $font, $maxw) { $words = preg_split('/\s+/u', trim($t)); $lines = []; $cur = '';
  foreach ($words as $wd) { $try = $cur === '' ? $wd : $cur . ' ' . $wd; $bb = imagettfbbox($size, 0, $font, $try); if ($bb[2] - $bb[0] > $maxw && $cur !== '') { $lines[] = $cur; $cur = $wd; } else $cur = $try; }
  if ($cur !== '') $lines[] = $cur; return $lines; };
$size = 74; do { $lines = $wrap($name, $size, $FB_, $maxw); $wide = false; foreach ($lines as $l) { $bb = imagettfbbox($size, 0, $FB_, $l); if ($bb[2] - $bb[0] > $maxw) $wide = true; } if (count($lines) <= 2 && !$wide) break; $size -= 4; } while ($size > 40);
if (count($lines) > 2) { $lines = array_slice($lines, 0, 2); $lines[1] = rtrim(mb_substr($lines[1], 0, max(1, mb_strlen($lines[1]) - 2))) . '…'; }
$lh = (int)($size * 1.12); $blockH = count($lines) * $lh + ($sub !== '' ? 58 : 0) + ($badge !== '' ? 74 : 0);
$y = (int)(($ly + $ls / 2) - $blockH / 2) + $size;
if ($badge !== '') { $bb = imagettfbbox(24, 0, $FD, $badge); $bw = $bb[2] - $bb[0] + 40; $rr($tx0, $y - $size - 4, $tx0 + $bw, $y - $size + 44, 24, $yel); imagettftext($im, 24, 0, $tx0 + 20, $y - $size + 30, $night, $FD, $badge); $y += 74; }
foreach ($lines as $l) { imagettftext($im, $size, 0, $tx0, $y, $white, $FB_, $l); $y += $lh; }
if ($sub !== '') { $s2 = 32; $sl = $wrap($sub, $s2, $FT, $maxw); imagettftext($im, $s2, 0, $tx0, $y - $lh + $size + 50, $lilac, $FT, $sl[0]); }
// endereço do site embaixo à direita
$bb = imagettfbbox(26, 0, $FD, 'guiadesantarita.com'); imagettftext($im, 26, 0, $W - 70 - ($bb[2] - $bb[0]), $H - 48, $white, $FD, 'guiadesantarita.com');
ob_start(); imagejpeg($im, null, 84); $out = ob_get_clean(); imagedestroy($im);
@file_put_contents($file, $out);
if (mt_rand(1, 50) === 1) foreach (glob($dir . '/og-*.jpg') ?: [] as $old) if (time() - @filemtime($old) > 30 * 86400) @unlink($old);
echo $out;
