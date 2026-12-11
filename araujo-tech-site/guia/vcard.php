<?php
@ini_set('display_errors', '0'); error_reporting(0);
// 11/12: "Salvar contato": entrega o cartão de contato (.vcf) de um negócio da Guía para gravar na agenda do celular.
// /guia/vcard.php?n=<negócio com catálogo>  ou  ?d=<endereço da ficha simples>. Só dados públicos da ficha.
require __DIR__ . '/../sitio/prods_lib.php';
require __DIR__ . '/../sitio/guia_lib.php';
$n = strtolower((string)($_GET['n'] ?? '')); $d = (string)($_GET['d'] ?? '');
$name = ''; $tel = ''; $wa = ''; $adr = ''; $city = 'Santa Rita'; $url = ''; $kind = ''; $ig = ''; $web = '';
$num = function ($v) { $w = preg_replace('/\D/', '', (string)$v); if ($w === '') return ''; if (strpos($w, '00') === 0) $w = substr($w, 2); elseif ($w[0] === '0') $w = '595' . substr($w, 1); elseif (strlen($w) === 11 && $w[2] === '9') $w = '55' . $w; elseif (strpos($w, '595') !== 0 && strpos($w, '55') !== 0 && strlen($w) <= 10) $w = '595' . $w; return '+' . $w; };
if (preg_match('/^[a-z0-9][a-z0-9-]{1,60}$/', $n)) {
  foreach (guia_clients() as $c) if ($c['id'] === $n) {
    $sh = at_shop_cfg($n); $st = $sh['cfg']['store'] ?? [];
    $name = $c['name']; $kind = $c['segEs']; $city = $c['city'] ?: 'Santa Rita'; $url = 'https://guiadesantarita.com/' . $n;
    $wa = $num($st['whatsapp'] ?? ''); $adr = trim(preg_replace('/^[\s—-]+/u', '', (string)($st['address'] ?? '')));
    break;
  }
} elseif (preg_match('/^[A-Za-z0-9_-]{2,90}$/', $d)) {
  $x = guia_item('negocio', $d);
  if ($x) {
    $name = (string)$x['n']; $kind = (string)($x['d'] ?? ''); $city = trim((string)($x['ci'] ?? '')) ?: 'Santa Rita'; $url = 'https://guiadesantarita.com/negocio/' . ($x['sl'] ?: $d);
    $wa = $x['wa'] ? $num($x['wa']) : ''; $tel = $x['tel'] ? $num($x['tel']) : ''; $adr = trim((string)($x['a'] ?? ''));
    $ig = (string)($x['ig'] ?? ''); $web = preg_match('#^https://#', (string)($x['web'] ?? '')) ? $x['web'] : '';
  }
}
if ($name === '') { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); echo 'No encontrado'; exit; }
$q = function ($v) { return str_replace(["\\", ';', ',', "\r", "\n"], ["\\\\", '\;', '\,', '', ' '], trim((string)$v)); };
$L = ['BEGIN:VCARD', 'VERSION:3.0', 'FN:' . $q($name), 'N:' . $q($name) . ';;;;', 'ORG:' . $q($name)];
if ($kind !== '') $L[] = 'TITLE:' . $q(mb_substr($kind, 0, 60));
if ($wa !== '') $L[] = 'TEL;TYPE=CELL:' . $wa;
if ($tel !== '' && $tel !== $wa) $L[] = 'TEL;TYPE=WORK:' . $tel;
if ($adr !== '' || $city !== '') $L[] = 'ADR;TYPE=WORK:;;' . $q($adr) . ';' . $q($city) . ';Alto Paraná;;Paraguay';
$L[] = 'URL:' . $url;
if ($web !== '') $L[] = 'URL;TYPE=WORK:' . $web;
if ($ig !== '') $L[] = 'X-SOCIALPROFILE;TYPE=instagram:https://instagram.com/' . $q($ig);
$L[] = 'NOTE:' . $q('Guía de Santa Rita · ' . $url);
$L[] = 'END:VCARD';
$fn = trim(preg_replace('/[^A-Za-z0-9 _-]+/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: 'contacto')) ?: 'contacto';
header('Content-Type: text/vcard; charset=utf-8');
header('Content-Disposition: attachment; filename="' . str_replace(' ', '-', $fn) . '.vcf"');
header('Cache-Control: public, max-age=600');
echo implode("\r\n", $L) . "\r\n";
