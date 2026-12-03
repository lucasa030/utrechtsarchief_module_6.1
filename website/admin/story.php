<?php
// Plek toevoegen of bewerken – gemaakt voor redacteuren zonder technische kennis.
require __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
const ARCH = 'https://hetutrechtsarchief.nl/beeld/';

$s = ['title' => '', 'title_en' => '', 'description' => '', 'description_en' => '', 'alt_text' => '', 'alt_text_en' => '',
      'nr' => '', 'is_bridge' => 0, 'start_seconds' => 0, 'sort_order' => 0, 'is_published' => 1, 'qr_url' => null];
if ($id) {
    $st = $pdo->prepare('SELECT * FROM stories WHERE id = ?');
    $st->execute([$id]);
    $s = $st->fetch();
    if (!$s) { http_response_code(404); page_head('Plek niet gevonden'); echo '<p><a href="index.php">Terug naar alle plekken</a></p>'; page_foot(); exit; }
}
function load_images(int $id): array {
    if (!$id) { return []; }
    $st = db()->prepare('SELECT * FROM story_images WHERE story_id = ? ORDER BY sort_order, id');
    $st->execute([$id]);
    return $st->fetchAll();
}
/** Haalt één bestand uit een upload-veld met meerdere bestanden. */
function file_at(string $field, $key): array {
    $F = $_FILES[$field] ?? null;
    if (!$F || !isset($F['error'][$key])) { return ['error' => UPLOAD_ERR_NO_FILE]; }
    return ['name' => $F['name'][$key], 'tmp_name' => $F['tmp_name'][$key], 'error' => $F['error'][$key], 'size' => $F['size'][$key]];
}
function v(array $s, string $k): string { return h((string)($s[$k] ?? '')); }

$imgs = load_images($id);
$firstArch = null;
foreach ($imgs as $im) { if ($im['archive_id']) { $firstArch = ARCH . $im['archive_id']; break; } }
$qrMode = !$s['qr_url'] ? ($id ? 'none' : 'auto') : ($s['qr_url'] === $firstArch ? 'auto' : 'own');
$err = ''; $warn = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (($_POST['action'] ?? '') === 'delete' && $id) {
        foreach ($imgs as $im) { if (!str_starts_with((string)$im['file_path'], UPLOAD_URL . '/archief-')) { remove_file($im['file_path']); } }
        $pdo->prepare('DELETE FROM stories WHERE id = ?')->execute([$id]);
        flash('De plek "' . $s['title'] . '" is verwijderd.');
        header('Location: index.php'); exit;
    }

    $str = function (string $k, int $max = 0): ?string {
        $v = trim((string)($_POST[$k] ?? ''));
        if ($max && mb_strlen($v) > $max) { $v = mb_substr($v, 0, $max); }
        return $v === '' ? null : $v;
    };
    $qrMode = in_array($_POST['qr_mode'] ?? '', ['auto', 'own', 'none'], true) ? $_POST['qr_mode'] : 'auto';
    $s = [
        'title' => (string)$str('title', 200), 'title_en' => $str('title_en', 200),
        'description' => $str('description'), 'description_en' => $str('description_en'),
        'alt_text' => $str('alt_text'), 'alt_text_en' => $str('alt_text_en'),
        'nr' => $str('nr', 10), 'is_bridge' => ($_POST['kind'] ?? '') === 'bridge' ? 1 : 0,
        'start_seconds' => parse_time((string)($_POST['start'] ?? '0')),
        'sort_order' => (int)($_POST['sort_order'] ?? $s['sort_order']),
        'is_published' => isset($_POST['is_published']) ? 1 : 0,
        'qr_url' => $qrMode === 'own' ? $str('qr_url', 500) : null,
    ];

    if ($s['title'] === '') { $err = 'Geef de plek een naam (bovenaan het formulier).'; }
    elseif ($qrMode === 'own' && (!$s['qr_url'] || !preg_match('~^https?://~i', $s['qr_url']))) { $err = 'Vul bij de QR-code een volledige link in, die begint met https://'; }

    if (!$err) {
        try {
            $pdo->beginTransaction();
            $cols = array_keys($s);
            if ($id) {
                $pdo->prepare('UPDATE stories SET ' . implode(', ', array_map(fn($c) => "$c = ?", $cols)) . ' WHERE id = ?')
                    ->execute([...array_values($s), $id]);
            } else {
                $pdo->prepare('INSERT INTO stories (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')')
                    ->execute(array_values($s));
                $id = (int)$pdo->lastInsertId();
            }

            // Bestaande foto's: onderschrift, volgorde, verwijderen
            $del = array_map('intval', (array)($_POST['img_del'] ?? []));
            foreach ($imgs as $im) {
                $iid = (int)$im['id'];
                if (in_array($iid, $del, true)) {
                    if (!str_starts_with((string)$im['file_path'], UPLOAD_URL . '/archief-')) { remove_file($im['file_path']); }
                    $pdo->prepare('DELETE FROM story_images WHERE id = ? AND story_id = ?')->execute([$iid, $id]);
                    continue;
                }
                $pdo->prepare('UPDATE story_images SET caption = ?, sort_order = ? WHERE id = ? AND story_id = ?')
                    ->execute([mb_substr(trim((string)($_POST['img_cap'][$iid] ?? '')), 0, 255) ?: null, (int)($_POST['img_sort'][$iid] ?? 0), $iid, $id]);
            }
            $next = (int)$pdo->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM story_images WHERE story_id = ' . $id)->fetchColumn();
            $add = $pdo->prepare('INSERT INTO story_images (story_id, file_path, caption, archive_id, sort_order) VALUES (?,?,?,?,?)');

            // Nieuwe foto's via een link naar Het Utrechts Archief (één per regel)
            foreach (preg_split('~[\s,]+~', (string)($_POST['arch_links'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $link) {
                $aid = archive_id($link);
                if (!$aid || strlen($aid) < 20) { $warn[] = '"' . mb_substr($link, 0, 60) . '" is geen geldige link naar Het Utrechts Archief.'; continue; }
                $got = fetch_archive($aid);
                if (!$got) { $warn[] = 'De foto bij "' . mb_substr($link, 0, 60) . '" kon niet worden opgehaald. De link is wel bewaard.'; }
                $add->execute([$id, $got['path'] ?? null, ($got['caption'] ?? '') ?: null, $aid, $next++]);
            }
            // Nieuwe foto's van de eigen computer
            foreach (array_keys((array)($_FILES['photos']['name'] ?? [])) as $k) {
                $path = save_upload(file_at('photos', $k), (int)$u['id']);
                if ($path) { $add->execute([$id, $path, null, null, $next++]); }
            }

            // QR-code: automatisch naar de eerste archieffoto
            if ($qrMode === 'auto') {
                $a = $pdo->query('SELECT archive_id FROM story_images WHERE story_id = ' . $id . ' AND archive_id IS NOT NULL ORDER BY sort_order, id LIMIT 1')->fetchColumn();
                $pdo->prepare('UPDATE stories SET qr_url = ? WHERE id = ?')->execute([$a ? ARCH . $a : null, $id]);
            }

            $pdo->commit();
            flash('Opgeslagen! De wijzigingen staan meteen op de website.' . ($warn ? ' Let op: ' . implode(' ', $warn) : ''));
            header('Location: story.php?id=' . $id); exit;
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $err = $e->getMessage();
            if (!(int)($_POST['id'] ?? 0)) { $id = 0; }
        }
    }
}

page_head($id ? $s['title'] : 'Nieuwe plek');
if ($err) { echo '<p class="err" role="alert">' . h($err) . '</p>'; }
?>
<p><a href="index.php">← Terug naar alle plekken</a></p>

<form method="post" enctype="multipart/form-data" id="storyform">
  <?= csrf_field() ?>
  <?php if ($id): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
  <input type="hidden" name="sort_order" value="<?= (int)$s['sort_order'] ?>">

  <section class="step card">
    <h2><span class="num">1</span> Naam en verhaal</h2>
    <label for="title">Naam van de plek</label>
    <input id="title" name="title" maxlength="200" required value="<?= v($s, 'title') ?>" placeholder="Bijvoorbeeld: Maartensbrug">
    <label for="description">Het verhaal <span class="hint">Wat wil je de bezoeker over deze plek vertellen? Houd het kort: 2 tot 5 zinnen.</span></label>
    <textarea id="description" name="description" data-count="600"><?= v($s, 'description') ?></textarea>
    <label for="alt_text">Wat is er te zien in de film? <span class="hint">Beschrijf in één of twee zinnen wat er in beeld is. Dit wordt voorgelezen aan bezoekers die slecht zien.</span></label>
    <textarea id="alt_text" name="alt_text" class="short"><?= v($s, 'alt_text') ?></textarea>
  </section>

  <section class="step card">
    <h2><span class="num">2</span> Engelse vertaling <span class="opt">mag je ook later invullen</span></h2>
    <label for="title_en">Naam in het Engels</label>
    <input id="title_en" name="title_en" maxlength="200" value="<?= v($s, 'title_en') ?>">
    <label for="description_en">Het verhaal in het Engels</label>
    <textarea id="description_en" name="description_en"><?= v($s, 'description_en') ?></textarea>
    <label for="alt_text_en">Wat is er te zien in de film? (Engels)</label>
    <textarea id="alt_text_en" name="alt_text_en" class="short"><?= v($s, 'alt_text_en') ?></textarea>
  </section>

  <section class="step card">
    <h2><span class="num">3</span> Waar in de film?</h2>
    <p class="hint">Speel de film af of sleep de balk naar het moment waarop deze plek in beeld komt. Klik dan op <strong>Gebruik dit moment</strong>.</p>
    <div class="picker">
      <video id="film" src="../assets/oudegracht.mp4" preload="metadata" controls muted playsinline poster="../assets/poster.jpg"></video>
      <div>
        <button type="button" class="pri" id="usetime">⏱ Gebruik dit moment</button>
        <label for="start">De plek verschijnt na <span class="hint">minuten:seconden</span></label>
        <input id="start" name="start" inputmode="numeric" pattern="\d+(:\d{1,2})?" value="<?= h(fmt_time((int)$s['start_seconds'])) ?>" required style="max-width:120px;font-size:22px;font-weight:700">
        <p><button type="button" id="jump">▶ Bekijk dit moment</button></p>
      </div>
    </div>
  </section>

  <section class="step card">
    <h2><span class="num">4</span> Foto’s</h2>
    <p class="hint">Deze foto’s ziet de bezoeker naast het verhaal. De eerste foto verschijnt ook even over de film heen.</p>
    <?php if ($imgs): ?>
    <ul class="imgs" id="imglist">
      <?php foreach ($imgs as $n => $im): $iid = (int)$im['id']; ?>
      <li>
        <div class="thumb big"<?= $im['file_path'] ? ' style="background-image:url(\'../' . h($im['file_path']) . '\')"' : '' ?>><?= $im['file_path'] ? '' : 'Geen foto beschikbaar' ?></div>
        <div>
          <label for="cap<?= $iid ?>">Onderschrift <span class="hint">Korte uitleg bij de foto</span></label>
          <input id="cap<?= $iid ?>" name="img_cap[<?= $iid ?>]" maxlength="255" value="<?= h($im['caption']) ?>">
          <input type="hidden" name="img_sort[<?= $iid ?>]" value="<?= (int)$im['sort_order'] ?>" class="sortval">
          <div class="row">
            <button type="button" class="up" aria-label="Foto <?= $n + 1 ?> naar voren">↑ Eerder</button>
            <button type="button" class="down" aria-label="Foto <?= $n + 1 ?> naar achteren">↓ Later</button>
            <label class="check del"><input type="checkbox" name="img_del[]" value="<?= $iid ?>"> Verwijder deze foto</label>
            <?php if ($im['archive_id']): ?><a href="<?= h(ARCH . $im['archive_id']) ?>" target="_blank" rel="noopener">Bekijk in het archief ↗</a><?php endif; ?>
          </div>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php else: ?>
      <p class="empty">Deze plek heeft nog geen foto’s.</p>
    <?php endif; ?>

    <div class="add">
      <h3>Foto toevoegen</h3>
      <div class="grid2">
        <div class="choice">
          <label for="arch_links">Uit de collectie van Het Utrechts Archief</label>
          <p class="hint">Zoek de foto op <a href="https://hetutrechtsarchief.nl/collectie/beeldmateriaal" target="_blank" rel="noopener">hetutrechtsarchief.nl</a>, kopieer de link uit de adresbalk en plak hem hier. Meerdere foto’s? Zet elke link op een nieuwe regel. De foto en het onderschrift worden automatisch opgehaald.</p>
          <textarea id="arch_links" name="arch_links" class="short" placeholder="https://hetutrechtsarchief.nl/beeld/..."></textarea>
        </div>
        <div class="choice">
          <label for="photos">Van je eigen computer</label>
          <p class="hint">Kies één of meer foto’s (jpg, png of webp, maximaal 5 MB per foto).</p>
          <input id="photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
        </div>
      </div>
    </div>
  </section>

  <section class="step card">
    <h2><span class="num">5</span> Laatste details</h2>
    <fieldset class="plain"><legend>Wat voor plek is dit?</legend>
      <label class="check"><input type="radio" name="kind" value="bridge" <?= $s['is_bridge'] ? 'checked' : '' ?>> Een brug <span class="hint" style="display:inline">– wordt groot op de kaart getoond</span></label>
      <label class="check"><input type="radio" name="kind" value="place" <?= $s['is_bridge'] ? '' : 'checked' ?>> Een plek tussen twee bruggen</label>
    </fieldset>
    <label for="nr">Nummer op de kaart <span class="hint">Bruggen: 1, 2, 3 … Plekken daartussen: 1a, 1b, 2a …</span></label>
    <input id="nr" name="nr" maxlength="10" value="<?= v($s, 'nr') ?>" style="max-width:120px">

    <fieldset class="plain"><legend>QR-code bij deze plek</legend>
      <label class="check"><input type="radio" name="qr_mode" value="auto" <?= $qrMode === 'auto' ? 'checked' : '' ?>> Automatisch: naar de eerste foto in het archief</label>
      <label class="check"><input type="radio" name="qr_mode" value="own" <?= $qrMode === 'own' ? 'checked' : '' ?>> Naar een eigen link</label>
      <input id="qr_url" name="qr_url" type="url" maxlength="500" aria-label="Eigen link voor de QR-code" placeholder="https://..." value="<?= $qrMode === 'own' ? v($s, 'qr_url') : '' ?>">
      <label class="check"><input type="radio" name="qr_mode" value="none" <?= $qrMode === 'none' ? 'checked' : '' ?>> Geen QR-code</label>
    </fieldset>

    <label class="check pub"><input type="checkbox" name="is_published" value="1" <?= $s['is_published'] ? 'checked' : '' ?>> <strong>Laat deze plek zien op de website</strong></label>
  </section>

  <div class="savebar">
    <button class="pri big">Opslaan</button>
    <a class="btn" href="index.php">Annuleren</a>
    <span class="hint" id="dirty" hidden>Je hebt wijzigingen die nog niet zijn opgeslagen.</span>
  </div>
</form>

<?php if ($id): ?>
<details class="card danger-zone">
  <summary>Plek verwijderen</summary>
  <form method="post" data-confirm="Weet je zeker dat je “<?= h($s['title']) ?>” wilt verwijderen? Dit kan niet ongedaan worden gemaakt.">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="delete">
    <p>De plek en de foto’s verdwijnen definitief van de website. Wil je de plek alleen tijdelijk weghalen? Zet dan het vinkje bij <em>Laat deze plek zien</em> uit.</p>
    <button class="danger">Ja, verwijder “<?= v($s, 'title') ?>”</button>
  </form>
</details>
<?php endif; ?>

<script nonce="<?= csp_nonce() ?>">
(function () {
  var f = document.getElementById('film'), start = document.getElementById('start');
  function sec(v) { var p = String(v).split(':'); return p.length > 1 ? (+p[0] || 0) * 60 + (+p[1] || 0) : (+v || 0); }
  function fmt(s) { s = Math.floor(s); return Math.floor(s / 60) + ':' + ('0' + s % 60).slice(-2); }
  function seekStart() { f.currentTime = sec(start.value); }
  if (f.readyState >= 1) seekStart(); else f.addEventListener('loadedmetadata', seekStart, { once: true });
  document.getElementById('usetime').onclick = function () { start.value = fmt(f.currentTime); f.pause(); mark(); };
  document.getElementById('jump').onclick = function () { f.currentTime = sec(start.value); f.play(); };

  var list = document.getElementById('imglist');
  function renumber() { if (!list) return; list.querySelectorAll('li').forEach(function (li, i) { li.querySelector('.sortval').value = i + 1; }); }
  if (list) list.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    var li = b.closest('li');
    if (b.classList.contains('up') && li.previousElementSibling) list.insertBefore(li, li.previousElementSibling);
    else if (b.classList.contains('down') && li.nextElementSibling) list.insertBefore(li.nextElementSibling, li);
    else return;
    renumber(); b.focus(); mark();
  });
  if (list) list.addEventListener('change', function (e) { if (e.target.name === 'img_del[]') e.target.closest('li').classList.toggle('removing', e.target.checked); });

  var qr = document.getElementById('qr_url');
  function qrState() { qr.hidden = !document.querySelector('input[name=qr_mode][value=own]').checked; }
  document.querySelectorAll('input[name=qr_mode]').forEach(function (r) { r.addEventListener('change', qrState); }); qrState();

  document.querySelectorAll('textarea[data-count]').forEach(function (t) {
    var c = document.createElement('span'); c.className = 'hint count'; t.after(c);
    function u() { var n = t.value.length, m = +t.dataset.count; c.textContent = n + ' tekens' + (n > m ? ' – dit is vrij lang voor een scherm in de tentoonstelling' : ''); }
    t.addEventListener('input', u); u();
  });

  var form = document.getElementById('storyform'), dirty = false;
  function mark() { dirty = true; document.getElementById('dirty').hidden = false; }
  form.addEventListener('input', function (e) { if (e.target.name) mark(); });
  form.addEventListener('change', function (e) { if (e.target.name) mark(); });
  form.addEventListener('submit', function () { dirty = false; });
  window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
})();
</script>
<?php page_foot();
