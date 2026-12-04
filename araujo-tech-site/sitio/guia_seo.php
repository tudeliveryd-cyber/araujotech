<?php
// 04/12: páginas para o Google por busca comum ("Pizzaria em Santa Rita", "Farmacia en Santa Rita"...).
// Cada tema junta os negócios da Guía (fichas e catálogos Vitrix) que batem com as palavras do tema ou com a categoria
// cadastrada na Central. Só entra no mapa do site o tema que tem pelo menos um negócio de verdade.
require_once __DIR__ . '/guia_lib.php';

function guia_seo_norm($t) {
  $t = class_exists('Normalizer') ? Normalizer::normalize((string)$t, Normalizer::FORM_D) : (string)$t;
  $t = preg_replace('/\p{Mn}+/u', '', $t);
  return ' ' . trim(preg_replace('/[^a-z0-9]+/', ' ', mb_strtolower($t))) . ' ';
}
function guia_seo_slug($t) { return trim(preg_replace('/\s+/', '-', trim(guia_seo_norm($t))), '-'); }

// slug => [nome em espanhol (plural), nome em português (singular, como o brasileiro busca), palavras (começo de palavra, já sem acento)]
const GUIA_SEO_T = [
  'pizzerias' => ['Pizzerías', 'Pizzaria', ['pizz']],
  'hamburgueserias' => ['Hamburgueserías y lomiterías', 'Hamburgueria e lanchonete', ['hamburg', 'burger', 'lomit', 'lanch', 'sandu']],
  'restaurantes' => ['Restaurantes', 'Restaurante', ['restaur', 'almuerz', 'buffet', 'churras', 'asado', 'parrill', 'marmit', 'rotiser']],
  'farmacias' => ['Farmacias', 'Farmácia', ['farmac', 'drogu']],
  'supermercados' => ['Supermercados y despensas', 'Mercado e supermercado', ['mercad', 'supermerc', 'despens', 'atacad', 'autoserv']],
  'panaderias' => ['Panaderías y confiterías', 'Padaria e confeitaria', ['panader', 'padar', 'confit', 'confeit', 'reposter', 'torta', 'bolo']],
  'heladerias' => ['Heladerías', 'Sorveteria', ['helad', 'sorvet', 'acai']],
  'carnicerias' => ['Carnicerías', 'Açougue', ['carnic', 'acougu', 'frigor']],
  'cafeterias' => ['Cafeterías', 'Cafeteria', ['cafe', 'cafeter']],
  'talleres-mecanicos' => ['Talleres mecánicos', 'Oficina mecânica', ['mecan', 'taller', 'autoelec', 'gomer', 'borrach', 'chaper']],
  'peluquerias' => ['Peluquerías y barberías', 'Salão de beleza e barbearia', ['pelu', 'barber', 'salon', 'estetic', 'cabelei', 'manicur', 'unas', 'unhas']],
  'ferreterias' => ['Ferreterías y materiales de construcción', 'Ferragem e material de construção', ['ferret', 'ferrag', 'construc', 'material', 'pintur']],
  'veterinarias' => ['Veterinarias y pet shops', 'Veterinária e pet shop', ['veterin', 'pet', 'mascot', 'agroveter']],
  'odontologos' => ['Odontólogos', 'Dentista', ['odont', 'dentist', 'dental']],
  'ropa' => ['Tiendas de ropa y calzados', 'Loja de roupas e calçados', ['ropa', 'roupa', 'moda', 'boutiq', 'calzad', 'calcad', 'zapat']],
  'celulares' => ['Celulares e informática', 'Celular e informática', ['celular', 'informat', 'tecnolog', 'computad']],
  'hoteles' => ['Hoteles y alojamientos', 'Hotel e pousada', ['hotel', 'posada', 'pousad', 'hosped', 'aloja']],
  'delivery' => ['Delivery', 'Delivery', ['delivery', 'entreg']],
];

function guia_seo_topics() {
  static $out = null; if ($out !== null) return $out;
  $p = guia_pub(); $out = [];
  $rk = function ($x) { return !empty($x['dp']) ? 3 : (!empty($x['rc']) ? 2 : (!empty($x['td']) ? 1 : 0)); };
  $items = [];
  $cn = []; $tn = []; // nomes das categorias e abas da Central, para a busca bater também pela categoria
  foreach (($p['cat']['neg'] ?? []) as $c) { $cn[$c['k']] = $c['n']['es'] . ' ' . $c['n']['pt'] . ' ' . $c['kw']; foreach ($c['tabs'] as $t) $tn[$c['k'] . '.' . $t['k']] = $t['n']['es'] . ' ' . $t['n']['pt']; }
  foreach (($p['dir'] ?? []) as $x) {
    $items[] = ['n' => $x['n'], 'd' => $x['d'], 'u' => '/negocio/' . $x['sl'], 'wa' => $x['wa'] ?? '', 'lg' => $x['lg'] ?? '', 'g' => $x['g'], 'sub' => $x['sub'] ?? '', 'r' => $rk($x), 'rc' => !empty($x['rc']) || !empty($x['dp']), 'td' => !empty($x['td']),
      'h' => guia_seo_norm($x['n'] . ' ' . $x['d'] . ' ' . ($cn[$x['g']] ?? '') . ' ' . ($tn[$x['g'] . '.' . ($x['sub'] ?? '')] ?? '') . (!empty($x['td']) ? ' delivery' : ''))];
  }
  foreach (guia_clients() as $c) {
    $items[] = ['n' => $c['name'], 'd' => $c['segEs'], 'u' => '/' . $c['id'], 'wa' => '', 'lg' => preg_match('#^https://#', $c['logo']) ? $c['logo'] : '', 'g' => '', 'sub' => '', 'r' => $c['dest'] && !$c['vip'] ? 2 : 0, 'rc' => $c['dest'] && !$c['vip'], 'td' => false,
      'h' => guia_seo_norm($c['name'] . ' ' . $c['segEs'] . ' ' . $c['segPt'] . ' catalogo delivery')];
  }
  $sort = function ($l) { usort($l, function ($a, $b) { return ($b['r'] <=> $a['r']) ?: strcasecmp($a['n'], $b['n']); }); return $l; };
  foreach (GUIA_SEO_T as $sl => $t) {
    $l = array_values(array_filter($items, function ($i) use ($t) { foreach ($t[2] as $w) if (strpos($i['h'], ' ' . $w) !== false) return true; return false; }));
    if ($l) $out[$sl] = ['es' => $t[0], 'pt' => $t[1], 'l' => $sort($l)];
  }
  // categorias e abas cadastradas na Central que ainda não têm tema próprio
  foreach (($p['cat']['neg'] ?? []) as $c) {
    $tabs = array_merge([['k' => '', 'n' => $c['n']]], $c['tabs']);
    foreach ($tabs as $t) {
      $sl = guia_seo_slug($t['n']['es']); if ($sl === '' || isset($out[$sl]) || strlen($sl) < 3) continue;
      $l = array_values(array_filter($items, function ($i) use ($c, $t) { return $i['g'] === $c['k'] && ($t['k'] === '' || $i['sub'] === $t['k']); }));
      if ($l) $out[$sl] = ['es' => $t['n']['es'], 'pt' => $t['n']['pt'] ?: $t['n']['es'], 'l' => $sort($l)];
    }
  }
  return $out;
}
