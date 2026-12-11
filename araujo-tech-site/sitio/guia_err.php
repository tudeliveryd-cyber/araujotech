<?php
@ini_set('display_errors', '0'); error_reporting(0);
// 11/12: erros de JavaScript que acontecem no celular dos visitantes da Guía (capa e páginas), para a Central avisar.
// Guarda só a mensagem do erro, o arquivo:linha, a página e o tipo de navegador ("Chrome Android"), contados por mês.
// Nada de endereço, aparelho ou dados de quem visitou. Só o admin vê (guia_stats.php devolve em "err").
header('Content-Type: text/plain; charset=utf-8'); header('Cache-Control: no-store');
$o = $_SERVER['HTTP_ORIGIN'] ?? ''; if ($o !== '' && !preg_match('#^https://(www\.)?(araujotechsistemas|guiadesantarita)\.com$#', $o)) { http_response_code(204); exit; }
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { http_response_code(204); exit; }
$ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
if ($ua === '' || preg_match('/bot|crawl|spider|headless|lighthouse|preview|facebookexternalhit|whatsapp/i', $ua)) { http_response_code(204); exit; }
$raw = (string)file_get_contents('php://input', false, null, 0, 2000);
$in = json_decode($raw, true); if (!is_array($in)) { http_response_code(204); exit; }
// limpa o texto: tira números longos, e-mails e endereços com parâmetros (podem ter dados pessoais)
$cl = function ($s, $n) {
  $s = preg_replace('/[\x00-\x1F\x7F]+/', ' ', (string)$s);
  $s = preg_replace('/[^\s@]+@[^\s@]+/', '[e-mail]', $s);
  $s = preg_replace('#(https?://[^\s?\#]+)[?\#]\S*#', '$1', $s);
  $s = preg_replace('/\d{5,}/', '#', $s);
  return trim(mb_substr($s, 0, $n));
};
$m = $cl($in['m'] ?? '', 180); $src = $cl($in['s'] ?? '', 80); $pg = $cl($in['p'] ?? '', 60);
if ($m === '' || preg_match('/^(Script error\.?|ResizeObserver loop)/i', $m)) { http_response_code(204); exit; }
$pg = preg_replace('#^/(revision/)?(negocio|vacante|aviso|evento|publicacion|l|conecta/eventos)/.*$#', '/$1$2/…', $pg); // agrupa as páginas de ficha
$br = (preg_match('/Edg\//', $ua) ? 'Edge' : (preg_match('/SamsungBrowser/', $ua) ? 'Samsung' : (preg_match('/OPR\//', $ua) ? 'Opera' : (preg_match('/Firefox|FxiOS/', $ua) ? 'Firefox' : (preg_match('/CriOS|Chrome/', $ua) ? 'Chrome' : (preg_match('/Safari/', $ua) ? 'Safari' : 'Outro'))))))
  . ' ' . (preg_match('/Android/', $ua) ? 'Android' : (preg_match('/iPhone|iPad|iPod/', $ua) ? 'iPhone' : (preg_match('/Windows/', $ua) ? 'Windows' : (preg_match('/Mac OS/', $ua) ? 'Mac' : 'outro'))));
// freio: no máximo 10 erros por minuto do mesmo endereço
$rl = sys_get_temp_dir() . '/at_ger_' . md5(($_SERVER['REMOTE_ADDR'] ?? '') . '|' . date('YmdHi'));
$rn = (int)@file_get_contents($rl); if ($rn >= 10) { http_response_code(204); exit; } @file_put_contents($rl, (string)($rn + 1));
if (mt_rand(1, 100) === 1) foreach (glob(sys_get_temp_dir() . '/at_ger_*') ?: [] as $x) if (time() - @filemtime($x) > 300) @unlink($x);
$tz = new DateTimeZone('America/Asuncion'); $now = new DateTime('now', $tz);
$f = __DIR__ . '/datos/errs-' . $now->format('Y-m') . '.json';
$h = @fopen($f, 'c+'); if (!$h) { http_response_code(204); exit; }
if (flock($h, LOCK_EX)) {
  $d = json_decode((string)stream_get_contents($h), true); if (!is_array($d)) $d = [];
  $k = substr(md5($m . '|' . $src), 0, 12);
  if (isset($d[$k]) || count($d) < 300) {
    $e = $d[$k] ?? ['m' => $m, 's' => $src, 'n' => 0, 'p' => [], 'b' => [], 'f' => $now->format('Y-m-d H:i')];
    $e['n']++; $e['l'] = $now->format('Y-m-d H:i');
    if (isset($e['p'][$pg]) || count($e['p']) < 8) $e['p'][$pg] = ($e['p'][$pg] ?? 0) + 1;
    if (isset($e['b'][$br]) || count($e['b']) < 8) $e['b'][$br] = ($e['b'][$br] ?? 0) + 1;
    $d[$k] = $e;
    ftruncate($h, 0); rewind($h); fwrite($h, json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); fflush($h);
  }
  flock($h, LOCK_UN);
}
fclose($h);
http_response_code(204);
