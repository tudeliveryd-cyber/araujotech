<?php
// Loja da farmácia da Guía (Braz Farma). A página é o index.html; aqui só colocamos os produtos reais
// da loja Vitrix 'brazfarma' (cadastrados ou importados da planilha no painel). Sem produtos ativos,
// a página mostra os produtos de exemplo do protótipo. Qualquer falha cai na página normal.
@ini_set('display_errors', '0'); error_reporting(0);
header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-cache');
$html = @file_get_contents(__DIR__ . '/index.html');
if ($html === false) { http_response_code(500); exit('Error'); }
const BZ_SHOP = 'brazfarma';
try {
  require_once __DIR__ . '/../../../sitio/prods_lib.php';
  $s = at_shop_cfg(BZ_SHOP);
  if ($s && ($s['status'] ?? '') !== 'suspenso' && is_array($s['cfg'])) {
    $c = $s['cfg'];
    $tx = function ($v, $l) { if (is_array($v)) return trim((string)($v[$l] ?? ($v['es'] ?? ($v['pt'] ?? '')))); return trim((string)$v); };
    $off = array_flip($s['off'] ?? []);
    $ps = [];
    foreach (($c['products'] ?? []) as $p) {
      if (empty($p['on']) || isset($off[(string)($p['id'] ?? '')])) continue;
      $n = $tx($p['n'] ?? '', 'es'); $price = (int)($p['price'] ?? 0);
      if ($n === '' || $price <= 0) continue;
      $ps[] = ['id' => (string)($p['id'] ?? ''), 'n' => $n, 'pt' => $tx($p['n'] ?? '', 'pt'), 'd' => $tx($p['d'] ?? '', 'es'), 'dp' => $tx($p['d'] ?? '', 'pt'),
        'cat' => (string)($p['cat'] ?? ''), 'price' => $price, 'promo' => (int)($p['promo'] ?? 0), 'rx' => !empty($p['rx']), 'gen' => !empty($p['gen']),
        'best' => !empty($p['best']) || !empty($p['feat']), 'ph' => (string)(at_pimg(BZ_SHOP, $p['photo'] ?? '') ?? '')];
      if (count($ps) >= 3000) break;
    }
    if ($ps) {
      $cats = [];
      foreach (($c['cats'] ?? []) as $k) $cats[] = ['id' => (string)($k['id'] ?? ''), 'es' => $tx($k['n'] ?? '', 'es'), 'pt' => $tx($k['n'] ?? '', 'pt')];
      $wa = preg_replace('/\D/', '', (string)($c['store']['whatsapp'] ?? ''));
      $js = '<script>window.BZ_DATA=' . json_encode(['products' => $ps, 'cats' => $cats, 'wa' => $wa], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';
      $html = preg_replace('#</head>#i', $js . '</head>', $html, 1);
    }
  }
} catch (Throwable $e) { /* segue com o protótipo */ }
echo $html;
