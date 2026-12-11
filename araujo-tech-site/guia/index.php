<?php
@ini_set('display_errors', '0'); error_reporting(0);
// Guía de Santa Rita para o Google: entrega o mesmo index.html, mas com a lista de negócios já escrita no HTML
// (o Google lê sem rodar JavaScript) e os dados estruturados. Qualquer falha cai no index.html normal.
header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-cache');
$html = @file_get_contents(__DIR__ . '/index.html');
if ($html === false) { http_response_code(500); exit; }
try {
  require __DIR__ . '/../sitio/prods_lib.php';
  require __DIR__ . '/../sitio/guia_lib.php';
  $cl = guia_clients();
  if ($cl) {
    $e = function ($x) { return htmlspecialchars((string)$x, ENT_QUOTES, 'UTF-8'); };
    $li = ''; $ld = [];
    foreach ($cl as $i => $c) {
      $u = 'https://guiadesantarita.com/' . $c['id'];
      $li .= '<li><a href="/guia/' . $e($c['id']) . '">' . $e($c['name']) . '</a>' . ($c['segEs'] || $c['city'] ? ' · ' . $e(trim($c['segEs'] . ($c['city'] ? ' · ' . $c['city'] : ''), ' ·')) : '') . '</li>';
      $ld[] = ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $u, 'name' => $c['name']];
    }
    try { foreach (guia_pub()['dir'] as $x) if (!empty($x['sl'])) { $li .= '<li><a href="/guia/negocio/' . $e($x['sl']) . '">' . $e($x['n']) . '</a>' . ($x['d'] ? ' · ' . $e($x['d']) : '') . '</li>'; $ld[] = ['@type' => 'ListItem', 'position' => count($ld) + 1, 'url' => 'https://guiadesantarita.com/negocio/' . $x['sl'], 'name' => $x['n']]; } } catch (Throwable $e2) {}
    $tp = ''; try { require_once __DIR__ . '/../sitio/guia_seo.php'; foreach (guia_seo_topics() as $k => $t) $tp .= '<li><a href="/santa-rita/' . $e($k) . '">' . $e($t['es']) . ' en Santa Rita</a></li>'; } catch (Throwable $e3) {} // 04/12: links para as páginas por busca
    $seo = '<nav class="seo-l" aria-label="Negocios de la Guía"><p class="empty" data-t="loading"></p><ul>' . $li . $tp . '</ul></nav>';
    $html = str_replace('<div id="list"><p class="empty" data-t="loading"></p></div>', '<div id="list">' . $seo . '</div>', $html);
    $j = ['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => 'Guía de Santa Rita · Negocios', 'itemListElement' => $ld];
    $ws = ['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => 'Guía de Santa Rita', 'url' => 'https://guiadesantarita.com/', 'inLanguage' => ['es', 'pt'], 'publisher' => ['@type' => 'Organization', 'name' => 'Guía de Santa Rita', 'url' => 'https://guiadesantarita.com/', 'logo' => 'https://guiadesantarita.com/guia/icon-512.png']];
    $html = str_replace('</head>', '<script type="application/ld+json">' . str_replace('</', '<\/', json_encode($ws, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . "</script>\n</head>", $html);
    $html = str_replace('</head>', '<script type="application/ld+json">' . str_replace('</', '<\/', json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) . "</script>\n<style>.seo-l ul{list-style:none;padding:0;margin:0 0 30px;display:grid;gap:8px;font-size:15px;color:var(--muted)}.seo-l a{color:var(--deep);font-weight:700}</style>\n</head>", $html);
  }
} catch (Throwable $e) {}
// domínio próprio guiadesantarita.com: app instalado com escopo na raiz e endereços curtos para o Google
if (strtolower(preg_replace('/^www\./', '', (string)($_SERVER['HTTP_HOST'] ?? ''))) === 'guiadesantarita.com') {
  $html = str_replace('href="/guia/manifest.webmanifest"', 'href="/manifest.webmanifest"', $html);
  $html = str_replace(['https://guiadesantarita.com/', 'href="/guia/'], ['https://guiadesantarita.com/', 'href="/'], $html);
}
// 11/12: guiadesantarita.com/?l=pt = a capa em português para o Google (título, descrição e endereço próprios)
if (($_GET['l'] ?? '') === 'pt') {
  $html = str_replace('<html lang="es">', '<html lang="pt">', $html);
  $html = str_replace('<link rel="canonical" href="https://guiadesantarita.com/">', '<link rel="canonical" href="https://guiadesantarita.com/?l=pt">', $html);
  $html = preg_replace('#<title>[^<]*</title>#', '<title>Guia de Santa Rita · Negócios, delivery e o que comer agora</title>', $html, 1);
  $html = preg_replace('#<meta name="description" content="[^"]*">#', '<meta name="description" content="Guia de Santa Rita: negócios, delivery, farmácias, igrejas, escolas, empregos, eventos e classificados de Santa Rita, Paraguai. Grátis, em português e espanhol.">', $html, 1);
}
echo $html;
