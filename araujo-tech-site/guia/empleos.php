<?php
@ini_set('display_errors', '0'); error_reporting(0);
// 08/12: link curto guiadesantarita.com/empleos (também /empregos e /vagas) -> grupo de WhatsApp
// "Conecta Santa Rita | Empleos y Oportunidades". Para trocar o link do grupo, mude $u abaixo.
$u = 'https://chat.whatsapp.com/LHA5SDxsDEEAcynJYgRyvS';
header('Cache-Control: no-cache');
// Robôs de prévia (WhatsApp, Facebook, Instagram...) recebem página com imagem própria; pessoas vão direto ao grupo.
$ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
if (preg_match('#WhatsApp|facebookexternalhit|Facebot|meta-externalagent|Instagram|TelegramBot|Twitterbot|Slackbot|Discordbot|LinkedInBot|SkypeUriPreview|Pinterest|vkShare|redditbot|Applebot|Googlebot|bingbot#i', $ua)) {
  header('Content-Type: text/html; charset=utf-8');
  $e = htmlspecialchars($u, ENT_QUOTES);
  $img = 'https://guiadesantarita.com/img/guia/grupo-empleos-og.jpg?v=1';
  $t = 'Conecta Santa Rita | Empleos y Oportunidades';
  $d = 'Grupo oficial de empleos de Santa Rita en WhatsApp. Vagas de emprego, cursos y oportunidades. ¡Tocá y entrá! / Toque e entre!';
  echo '<!doctype html><html lang="es"><head><meta charset="utf-8"><title>' . htmlspecialchars($t) . '</title>'
    . '<meta name="description" content="' . htmlspecialchars($d, ENT_QUOTES) . '">'
    . '<meta property="og:type" content="website"><meta property="og:site_name" content="Conecta Santa Rita">'
    . '<meta property="og:url" content="https://guiadesantarita.com/empleos">'
    . '<meta property="og:title" content="' . htmlspecialchars($t, ENT_QUOTES) . '">'
    . '<meta property="og:description" content="' . htmlspecialchars($d, ENT_QUOTES) . '">'
    . '<meta property="og:image" content="' . $img . '"><meta property="og:image:secure_url" content="' . $img . '">'
    . '<meta property="og:image:type" content="image/jpeg"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="1200">'
    . '<meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="' . $img . '">'
    . '<meta http-equiv="refresh" content="0;url=' . $e . '"></head><body><a href="' . $e . '">Entrar al grupo</a></body></html>';
  exit;
}
header('Location: ' . $u, true, 302);
echo '<!doctype html><meta charset="utf-8"><title>Conecta Santa Rita | Empleos y Oportunidades</title><a href="' . htmlspecialchars($u) . '">Entrar al grupo</a>';
