<?php
@ini_set('display_errors', '0'); error_reporting(0);
// 07/12: link curto guiadesantarita.com/grupo -> grupo oficial de WhatsApp "Guia Santa Rita | Mercado & Negócios".
// Usa o link configurado na Central (platform/sitio.cxgrp.u, o mesmo do cartão da capa e do Conecta).
// Se a Central não responder ou o link estiver vazio/estranho, usa o link fixo abaixo.
require __DIR__ . '/../sitio/prods_lib.php';
$fixo = 'https://chat.whatsapp.com/KRi7StAO4sRIJ6szXvZvpq';
$ok = function ($u) { return is_string($u) && preg_match('#^https://chat\.whatsapp\.com/[A-Za-z0-9]{10,40}$#', $u); };
$cache = sys_get_temp_dir() . '/at_grupo1.txt';
$u = '';
if (is_file($cache) && time() - filemtime($cache) < 300) $u = trim((string)@file_get_contents($cache));
if (!$ok($u)) {
  $r = at_get((getenv('GUIA_FS_BASE') ?: 'https://firestore.googleapis.com') . '/v1/projects/araujotech-catalogos/databases/(default)/documents/platform/sitio?key=' . AT_KEY . '&mask.fieldPaths=cxgrp');
  $j = $r ? json_decode($r, true) : null;
  $u = (string)($j['fields']['cxgrp']['mapValue']['fields']['u']['stringValue'] ?? '');
  if ($ok($u)) @file_put_contents($cache, $u);
}
if (!$ok($u)) $u = $fixo;
header('Cache-Control: no-cache');
// 07/12: robôs de prévia (WhatsApp, Facebook, Instagram, Telegram...) recebem uma página com imagem própria e chamativa,
// em vez da foto do grupo que o chat.whatsapp.com mostraria. Pessoas continuam indo direto para o grupo.
$ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
if (preg_match('#WhatsApp|facebookexternalhit|Facebot|meta-externalagent|Instagram|TelegramBot|Twitterbot|Slackbot|Discordbot|LinkedInBot|SkypeUriPreview|Pinterest|vkShare|redditbot|Applebot|Googlebot|bingbot#i', $ua)) {
  header('Content-Type: text/html; charset=utf-8');
  $e = htmlspecialchars($u, ENT_QUOTES);
  $img = 'https://guiadesantarita.com/img/guia/grupo-og.jpg?v=1';
  $t = 'Guia Santa Rita | Mercado & Negócios';
  $d = 'Grupo oficial da Guia no WhatsApp: compra e venda, negócios e avisos de Santa Rita. Toque e entre!';
  echo '<!doctype html><html lang="pt"><head><meta charset="utf-8"><title>' . htmlspecialchars($t) . '</title>'
    . '<meta name="description" content="' . htmlspecialchars($d, ENT_QUOTES) . '">'
    . '<meta property="og:type" content="website"><meta property="og:site_name" content="Guia de Santa Rita">'
    . '<meta property="og:url" content="https://guiadesantarita.com/grupo">'
    . '<meta property="og:title" content="' . htmlspecialchars($t, ENT_QUOTES) . '">'
    . '<meta property="og:description" content="' . htmlspecialchars($d, ENT_QUOTES) . '">'
    . '<meta property="og:image" content="' . $img . '"><meta property="og:image:secure_url" content="' . $img . '">'
    . '<meta property="og:image:type" content="image/jpeg"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="1200">'
    . '<meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="' . $img . '">'
    . '<meta http-equiv="refresh" content="0;url=' . $e . '"></head><body><a href="' . $e . '">Entrar no grupo</a></body></html>';
  exit;
}
header('Location: ' . $u, true, 302);
echo '<!doctype html><meta charset="utf-8"><title>Grupo da Guia</title><a href="' . htmlspecialchars($u) . '">Entrar no grupo</a>';
