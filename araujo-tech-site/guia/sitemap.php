<?php
@ini_set('display_errors', '0'); error_reporting(0);
// Mapa do site da Guía Vitrix para o Google: a Guía e a página de cada negócio publicado.
header('Content-Type: application/xml; charset=utf-8'); header('Cache-Control: public, max-age=3600');
require __DIR__ . '/../sitio/prods_lib.php';
require __DIR__ . '/../sitio/guia_lib.php';
$d = date('Y-m-d');
// 11/12: cada página com a versão em português (?l=pt) ao lado, para o Google mostrar a Guía em PT para quem busca em português
$pt = function ($u, $extra = '') use ($d) { $u = htmlspecialchars($u, ENT_XML1); $al = '<xhtml:link rel="alternate" hreflang="es" href="' . $u . '"/><xhtml:link rel="alternate" hreflang="pt" href="' . $u . '?l=pt"/><xhtml:link rel="alternate" hreflang="x-default" href="' . $u . '"/>';
  return '<url><loc>' . $u . '</loc>' . $al . "<lastmod>$d</lastmod>$extra</url>\n" . '<url><loc>' . $u . '?l=pt</loc>' . $al . "<lastmod>$d</lastmod>$extra</url>\n"; };
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
echo $pt('https://guiadesantarita.com/', '<changefreq>daily</changefreq><priority>0.9</priority>');
echo $pt('https://guiadesantarita.com/hoy', '<changefreq>daily</changefreq><priority>0.8</priority>'); // 11/12: Hoy en Santa Rita
echo "<url><loc>https://guiadesantarita.com/sobre/</loc><lastmod>$d</lastmod><changefreq>monthly</changefreq></url>";
echo "<url><loc>https://guiadesantarita.com/anunciar/</loc><lastmod>$d</lastmod><changefreq>monthly</changefreq><priority>0.7</priority></url>\n";
echo "<url><loc>https://guiadesantarita.com/negocios/</loc><lastmod>$d</lastmod><changefreq>monthly</changefreq><priority>0.6</priority></url>\n";
echo "<url><loc>https://guiadesantarita.com/llegar/</loc><lastmod>$d</lastmod><changefreq>monthly</changefreq><priority>0.8</priority></url>\n";
echo "<url><loc>https://guiadesantarita.com/conoce/</loc><lastmod>$d</lastmod><changefreq>monthly</changefreq><priority>0.8</priority></url>\n";
echo "<url><loc>https://guiadesantarita.com/paraguai-da-gente/</loc><lastmod>$d</lastmod><changefreq>monthly</changefreq><priority>0.7</priority></url>\n"; // 05/12: parceiro Paraguai da Gente
echo "<url><loc>https://guiadesantarita.com/cambio/</loc><lastmod>$d</lastmod><changefreq>monthly</changefreq><priority>0.7</priority></url>\n"; // 10/12: câmbio e Pix (Andresa Alves Câmbios)
echo "<url><loc>https://guiadesantarita.com/investir/</loc><lastmod>$d</lastmod><changefreq>monthly</changefreq><priority>0.7</priority></url>\n"; // 11/12: Investir no Paraguai (empresários e indústrias)
echo "<url><loc>https://guiadesantarita.com/tu-delivery/</loc><lastmod>$d</lastmod><changefreq>monthly</changefreq><priority>0.7</priority></url>\n";
echo "<url><loc>https://guiadesantarita.com/terminos/</loc><lastmod>$d</lastmod><changefreq>yearly</changefreq><priority>0.3</priority></url>\n";
foreach (guia_clients() as $c) echo $pt('https://guiadesantarita.com/' . $c['id'], '<changefreq>weekly</changefreq><priority>0.7</priority>');
try { foreach (guia_pub()['dir'] as $x) if (!empty($x['sl'])) echo $pt('https://guiadesantarita.com/negocio/' . $x['sl'], '<changefreq>weekly</changefreq><priority>0.6</priority>'); } catch (Throwable $e) {}
try { foreach (guia_notas() as $n) echo '<url><loc>https://guiadesantarita.com/nota/' . htmlspecialchars($n['id'], ENT_XML1) . '</loc>' . ($n['d'] ? '<lastmod>' . $n['d'] . '</lastmod>' : '') . "<changefreq>monthly</changefreq><priority>0.6</priority></url>\n"; } catch (Throwable $t) {} // Santa Rita al día
try { foreach (guia_lugares() as $l) echo '<url><loc>https://guiadesantarita.com/lugar/' . htmlspecialchars($l['slug'], ENT_XML1) . "</loc><lastmod>$d</lastmod><changefreq>monthly</changefreq><priority>0.5</priority></url>\n";
  foreach (guia_jobs(false) as $j) echo '<url><loc>https://guiadesantarita.com/vacante/' . htmlspecialchars(str_replace(':', '.', $j['id']), ENT_XML1) . "</loc><lastmod>$d</lastmod><changefreq>daily</changefreq><priority>0.6</priority></url>\n"; } catch (Throwable $e) {}
try { require_once __DIR__ . '/../sitio/guia_seo.php'; $st = guia_seo_topics(); if ($st) echo "<url><loc>https://guiadesantarita.com/santa-rita/</loc><lastmod>$d</lastmod><changefreq>weekly</changefreq><priority>0.7</priority></url>\n"; foreach ($st as $k => $t) echo '<url><loc>https://guiadesantarita.com/santa-rita/' . htmlspecialchars($k, ENT_XML1) . "</loc><lastmod>$d</lastmod><changefreq>weekly</changefreq><priority>0.8</priority></url>\n"; } catch (Throwable $e) {} // 04/12: páginas por busca comum
try { // 05/12: Conecta Santa Rita (página, categorias e cada publicação no ar)
  echo "<url><loc>https://guiadesantarita.com/conecta/</loc><lastmod>$d</lastmod><changefreq>daily</changefreq><priority>0.8</priority></url>\n";
  echo "<url><loc>https://guiadesantarita.com/conecta/agenda</loc><lastmod>$d</lastmod><changefreq>daily</changefreq><priority>0.8</priority></url>\n"; // 05/12: Agenda de Santa Rita
  foreach (['empregos', 'oportunidades', 'comunidade', 'classificados', 'eventos', 'conexoes', 'empleos', 'comunidad', 'clasificados', 'conexiones'] as $cs) echo "<url><loc>https://guiadesantarita.com/conecta/$cs</loc><lastmod>$d</lastmod><changefreq>daily</changefreq><priority>0.6</priority></url>\n";
  require_once __DIR__ . '/../sitio/conecta_lib.php';
  foreach (cx_pubs() as $cx) echo '<url><loc>https://guiadesantarita.com/' . htmlspecialchars(isset($cx['sl']) ? 'conecta/eventos/' . $cx['sl'] : 'publicacion/' . $cx['id'], ENT_XML1) . '</loc>' . ($cx['at'] ? '<lastmod>' . htmlspecialchars($cx['at'], ENT_XML1) . '</lastmod>' : '') . "<changefreq>weekly</changefreq><priority>0.5</priority></url>\n";
} catch (Throwable $t) {}
echo '</urlset>';
