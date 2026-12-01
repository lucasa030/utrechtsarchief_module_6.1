<?php
// Algemene instellingen van de website.
require __DIR__ . '/_boot.php';
require_login();

$fields = [
    'site_title'   => ['Naam van de organisatie', 'Staat in de titel van het browsertabblad.', 'text'],
    'colofon'      => ['Tekst bij "Over"', 'Leeg laten = de standaardtekst over de tentoonstelling wordt getoond.', 'textarea'],
    'idle_seconds' => ['Wachtstand na (seconden)', 'Alleen in kioskmodus (adres eindigt op ?kiosk=1): na zoveel seconden zonder aanraking begint de app opnieuw.', 'number'],
    'site_intro'   => ['Korte introductie', 'Algemene omschrijving van de site (voor later gebruik).', 'textarea'],
];
$err = '';
$cur = settings();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $new = [];
    foreach ($fields as $k => $f) { $new[$k] = trim((string)($_POST[$k] ?? '')); }
    $n = (int)$new['idle_seconds'];
    if ($new['site_title'] === '') { $err = 'Vul een naam in.'; }
    elseif ($n < 15 || $n > 3600) { $err = 'Kies voor de wachtstand een waarde tussen 15 en 3600 seconden.'; }
    else {
        $new['idle_seconds'] = (string)$n;
        $st = db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        foreach ($new as $k => $v) { $st->execute([$k, $v]); }
        flash('Instellingen opgeslagen.');
        header('Location: settings.php'); exit;
    }
    $cur = array_merge($cur, $new);
}

page_head('Instellingen');
if ($err) { echo '<p class="err" role="alert">' . h($err) . '</p>'; }
?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <?php foreach ($fields as $k => [$label, $hint, $type]): $val = (string)($cur[$k] ?? ($k === 'idle_seconds' ? '60' : '')); ?>
    <label for="<?= $k ?>"><?= h($label) ?> <span class="hint"><?= h($hint) ?></span></label>
    <?php if ($type === 'textarea'): ?>
      <textarea id="<?= $k ?>" name="<?= $k ?>"><?= h($val) ?></textarea>
    <?php else: ?>
      <input id="<?= $k ?>" name="<?= $k ?>" type="<?= $type ?>" value="<?= h($val) ?>" <?= $type === 'number' ? 'min="15" max="3600" style="max-width:160px"' : 'required' ?>>
    <?php endif; ?>
  <?php endforeach; ?>
  <div class="actions"><button class="pri">Opslaan</button></div>
</form>
<?php page_foot();
