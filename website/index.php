<?php
require __DIR__ . '/lib.php';
try { $data = public_data(); } catch (Throwable $e) { error_log($e->getMessage()); $data = ['settings' => [], 'stories' => []]; }
$title = $data['settings']['site_title'] ?? 'Het Utrechts Archief';
security_headers(false, 'https://cdnjs.cloudflare.com');
?><!DOCTYPE html>
<html lang="nl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>Ontmoet de Oudegracht – <?= h($title) ?></title>
<link rel="stylesheet" href="assets/app.css?v=<?= @filemtime(__DIR__ . '/assets/app.css') ?>">
</head>
<body>

<a class="skip" id="skip" href="#cT"></a>
<div id="app" role="main">
 <div id="stage"><div class="top"><div class="logo" role="img" aria-label="Het Utrechts Archief"><div>HET <span>//////////</span></div><div>UTRECHTS</div><div>ARCHIEF <span>//</span></div><div><span>///////////////</span></div><div><span>///////////////</span></div></div>
   <div class="row"><button class="lt" id="lang"></button><button class="lt" id="big"></button><button class="lt" id="hc"></button><button class="lt" id="snd"></button><button class="lt" id="fs"></button><button class="lt" id="info"></button></div></div><div class="main"><div id="vwrap"><video id="v" playsinline muted loop autoplay preload="auto" poster="assets/poster.jpg" aria-label="Filmopname uit 1929 vanaf een varende boot over de Oudegracht"><source src="assets/oudegracht.mp4" type="video/mp4"></video><button class="nav" id="prev"></button><button class="nav" id="next"></button><button class="rd" id="play"></button></div><div id="map"></div></div></div>
 <section class="panel">
  <div class="txt"><div id="meta" aria-live="polite"></div>
  <h2 id="cT" tabindex="-1"></h2><p id="cX"></p><p id="alt" class="alt"></p></div><div class="side"><div class="cards" id="cards"></div><a id="qr" class="qr" href="#" target="_blank" rel="noopener" hidden><div id="qrbox"></div><span id="qrt" class="qd"></span><span id="qrm" class="qm"></span></a></div>
  <div class="ctl" style="grid-column:1/-1"><input type="range" id="seek" min="0" max="1000" value="0"><span id="tm" aria-hidden="true"></span></div>
  <div class="chips" id="chips" style="grid-column:1/-1;flex-wrap:nowrap;overflow-x:auto"></div>
 </section>
</div>
<dialog id="intro" aria-labelledby="iT"><h2 id="iT"></h2><p id="iP"></p><button class="rd" id="iGo"></button></dialog>
<dialog id="img" aria-labelledby="gT"><h2 id="gT"></h2><div id="gB"></div><button class="rd" id="gX"></button></dialog>
<dialog id="colo" aria-labelledby="oT"><h2 id="oT"></h2><p id="oP"></p><button class="rd" id="oX"></button></dialog>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js" integrity="sha512-CNgIRecGo7nphbeZ04Sc13ka07paqdeTu0WR1IM4kNcpmBAUSHSQX0FslNhTDadL4O5SAGapGt4FodqL8My0mA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script nonce="<?= csp_nonce() ?>">window.OG = <?= json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="assets/app.js?v=<?= @filemtime(__DIR__ . '/assets/app.js') ?>"></script>
</body>
</html>
