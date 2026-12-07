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
header('Location: ' . $u, true, 302);
echo '<!doctype html><meta charset="utf-8"><title>Grupo da Guia</title><a href="' . htmlspecialchars($u) . '">Entrar no grupo</a>';
