<?php
// Plek toevoegen, bewerken of verwijderen, inclusief archiefbeelden.
require __DIR__ . '/_boot.php';
$u = require_login();
$pdo = db();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$s = ['title' => '', 'title_en' => '', 'description' => '', 'description_en' => '', 'alt_text' => '', 'alt_text_en' => '',
      'nr' => '', 'is_bridge' => 0, 'start_seconds' => 0, 'sort_order' => 0, 'is_published' => 1, 'qr_url' => ''];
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
$imgs = load_images($id);
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (($_POST['action'] ?? '') === 'delete' && $id) {
        foreach ($imgs as $im) { remove_file($im['file_path']); }
        $pdo->prepare('DELETE FROM stories WHERE id = ?')->execute([$id]);
        flash('Plek "' . $s['title'] . '" is verwijderd.');
        header('Location: index.php'); exit;
    }

    $str = function (string $k, int $max = 0): ?string {
        $v = trim((string)($_POST[$k] ?? ''));
        if ($max && mb_strlen($v) > $max) { $v = mb_substr($v, 0, $max); }
        return $v === '' ? null : $v;
    };
    $s = [
        'title' => (string)$str('title', 200), 'title_en' => $str('title_en', 200),
        'description' => $str('description'), 'description_en' => $str('description_en'),
        'alt_text' => $str('alt_text'), 'alt_text_en' => $str('alt_text_en'),
        'nr' => $str('nr', 10), 'is_bridge' => isset($_POST['is_bridge']) ? 1 : 0,
        'start_seconds' => parse_time((string)($_POST['start'] ?? '0')),
        'sort_order' => (int)($_POST['sort_order'] ?? 0),
        'is_published' => isset($_POST['is_published']) ? 1 : 0,
        'qr_url' => $str('qr_url', 500),
    ];

    if ($s['title'] === '') { $err = 'Vul een titel in.'; }
    elseif ($s['qr_url'] !== null && !preg_match('~^https?://~i', $s['qr_url'])) { $err = 'De QR-link moet beginnen met http:// of https://.'; }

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

            // Bestaande beelden bijwerken, vervangen of verwijderen
            $del = array_map('intval', (array)($_POST['img_del'] ?? []));
            foreach ($imgs as $im) {
                $iid = (int)$im['id'];
                if (in_array($iid, $del, true)) {
                    remove_file($im['file_path']);
                    $pdo->prepare('DELETE FROM story_images WHERE id = ? AND story_id = ?')->execute([$iid, $id]);
                    continue;
                }
                $path = $im['file_path'];
                $f = $_FILES['img_file']['name'][$iid] ?? null;
                if ($f !== null) {
                    $new = save_upload(file_at('img_file', $iid), (int)$u['id']);
                    if ($new) { remove_file($path); $path = $new; }
                }
                $pdo->prepare('UPDATE story_images SET caption = ?, archive_id = ?, sort_order = ?, file_path = ? WHERE id = ? AND story_id = ?')
                    ->execute([
                        mb_substr(trim((string)($_POST['img_cap'][$iid] ?? '')), 0, 255) ?: null,
                        archive_id((string)($_POST['img_arch'][$iid] ?? '')),
                        (int)($_POST['img_sort'][$iid] ?? 0), $path, $iid, $id,
                    ]);
            }

            // Nieuwe beelden
            $next = $imgs ? max(array_column($imgs, 'sort_order')) + 1 : 1;
            foreach ((array)($_POST['new_arch'] ?? []) as $k => $arch) {
                $path = save_upload(file_at('new_file', $k), (int)$u['id']);
                $arch = archive_id((string)$arch);
                $cap = mb_substr(trim((string)($_POST['new_cap'][$k] ?? '')), 0, 255) ?: null;
                if (!$path && !$arch) { continue; }
                $pdo->prepare('INSERT INTO story_images (story_id, file_path, caption, archive_id, sort_order) VALUES (?,?,?,?,?)')
                    ->execute([$id, $path, $cap, $arch, $next++]);
            }

            $pdo->commit();
            flash('Plek "' . $s['title'] . '" is opgeslagen.');
            header('Location: story.php?id=' . $id); exit;
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $err = $e->getMessage();
            if (!(int)($_POST['id'] ?? 0)) { $id = 0; }
        }
    }
}

/** Haalt één bestand uit een multi-upload veld (name="veld[sleutel]"). */
function file_at(string $field, $key): array {
    $F = $_FILES[$field] ?? null;
    if (!$F || !isset($F['error'][$key])) { return ['error' => UPLOAD_ERR_NO_FILE]; }
    return ['name' => $F['name'][$key], 'tmp_name' => $F['tmp_name'][$key], 'error' => $F['error'][$key], 'size' => $F['size'][$key]];
}
/** Accepteert een archief-ID of een volledige link naar hetutrechtsarchief.nl/beeld/... */
function archive_id(string $v): ?string {
    $v = trim($v);
    if (preg_match('~/beeld/([A-Za-z0-9]+)~', $v, $m)) { $v = $m[1]; }
    $v = preg_replace('~[^A-Za-z0-9]~', '', $v);
    return $v === '' ? null : substr($v, 0, 64);
}
function v(array $s, string $k): string { return h((string)($s[$k] ?? '')); }

page_head($id ? 'Plek bewerken: ' . $s['title'] : 'Nieuwe plek');
if ($err) { echo '<p class="err" role="alert">' . h($err) . '</p>'; }
?>
<p><a href="index.php">← Terug naar alle plekken</a></p>

<form method="post" enctype="multipart/form-data" class="card">
  <?= csrf_field() ?>
  <?php if ($id): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>

  <fieldset><legend>Plaats in de film</legend>
    <div class="grid2">
      <div><label for="nr">Nummer <span class="hint">Bijv. 2 of 2a. Bruggen krijgen een heel nummer.</span></label><input id="nr" name="nr" maxlength="10" value="<?= v($s, 'nr') ?>"></div>
      <div><label for="start">Start in de film <span class="hint">Minuten:seconden, bijv. 1:38</span></label><input id="start" name="start" inputmode="numeric" pattern="\d+(:\d{1,2})?" value="<?= h(fmt_time((int)$s['start_seconds'])) ?>" required></div>
    </div>
    <label class="check"><input type="checkbox" name="is_bridge" value="1" <?= $s['is_bridge'] ? 'checked' : '' ?>> Dit is een brug (groot op de kaart, met geluid)</label>
    <label class="check"><input type="checkbox" name="is_published" value="1" <?= $s['is_published'] ? 'checked' : '' ?>> Zichtbaar op de website</label>
    <label for="sort_order">Volgorde <span class="hint">Alleen nodig als twee plekken op hetzelfde moment starten.</span></label><input id="sort_order" name="sort_order" type="number" value="<?= (int)$s['sort_order'] ?>" style="max-width:140px">
  </fieldset>

  <fieldset><legend>Nederlands</legend>
    <label for="title">Titel</label><input id="title" name="title" maxlength="200" required value="<?= v($s, 'title') ?>">
    <label for="description">Verhaal</label><textarea id="description" name="description"><?= v($s, 'description') ?></textarea>
    <label for="alt_text">Wat zie je? <span class="hint">Beschrijving van het filmbeeld voor bezoekers die slecht zien.</span></label><textarea id="alt_text" name="alt_text" style="min-height:70px"><?= v($s, 'alt_text') ?></textarea>
  </fieldset>

  <fieldset><legend>Engels</legend>
    <label for="title_en">Title</label><input id="title_en" name="title_en" maxlength="200" value="<?= v($s, 'title_en') ?>">
    <label for="description_en">Story</label><textarea id="description_en" name="description_en"><?= v($s, 'description_en') ?></textarea>
    <label for="alt_text_en">What you see</label><textarea id="alt_text_en" name="alt_text_en" style="min-height:70px"><?= v($s, 'alt_text_en') ?></textarea>
  </fieldset>

  <fieldset><legend>QR-code</legend>
    <label for="qr_url">Link achter de QR-code <span class="hint">Leeg laten = geen QR-code.</span></label><input id="qr_url" name="qr_url" type="url" maxlength="500" placeholder="https://hetutrechtsarchief.nl/beeld/..." value="<?= v($s, 'qr_url') ?>">
  </fieldset>

  <fieldset><legend>Archiefbeelden</legend>
    <p class="hint">Upload een afbeelding (jpg, png of webp, max 5 MB) en/of vul het archief-ID in. Een volledige link naar hetutrechtsarchief.nl/beeld/… mag ook.</p>
    <?php if ($imgs): ?>
    <ul class="imgs">
      <?php foreach ($imgs as $n => $im): $iid = (int)$im['id']; ?>
      <li>
        <div class="thumb" <?= $im['file_path'] ? 'style="background-image:url(\'../' . h($im['file_path']) . '\')"' : '' ?>><?= $im['file_path'] ? '' : 'Geen bestand' ?></div>
        <div>
          <div class="grid2">
            <div><label for="cap<?= $iid ?>">Onderschrift</label><input id="cap<?= $iid ?>" name="img_cap[<?= $iid ?>]" maxlength="255" value="<?= h($im['caption']) ?>"></div>
            <div><label for="arch<?= $iid ?>">Archief-ID</label><input id="arch<?= $iid ?>" name="img_arch[<?= $iid ?>]" value="<?= h($im['archive_id']) ?>"></div>
            <div><label for="file<?= $iid ?>">Bestand vervangen</label><input id="file<?= $iid ?>" name="img_file[<?= $iid ?>]" type="file" accept="image/jpeg,image/png,image/webp"></div>
            <div><label for="sort<?= $iid ?>">Volgorde</label><input id="sort<?= $iid ?>" name="img_sort[<?= $iid ?>]" type="number" value="<?= (int)$im['sort_order'] ?>"></div>
          </div>
          <label class="check"><input type="checkbox" name="img_del[]" value="<?= $iid ?>"> Archiefbeeld <?= $n + 1 ?> verwijderen</label>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
    <h2 style="font-size:18px">Nieuw archiefbeeld toevoegen</h2>
    <?php for ($k = 0; $k < 2; $k++): ?>
    <div class="grid2" style="margin-bottom:10px">
      <div><label for="nf<?= $k ?>">Bestand <?= $k + 1 ?></label><input id="nf<?= $k ?>" name="new_file[<?= $k ?>]" type="file" accept="image/jpeg,image/png,image/webp"></div>
      <div><label for="na<?= $k ?>">Archief-ID <?= $k + 1 ?></label><input id="na<?= $k ?>" name="new_arch[<?= $k ?>]"></div>
      <div style="grid-column:1/-1"><label for="nc<?= $k ?>">Onderschrift <?= $k + 1 ?></label><input id="nc<?= $k ?>" name="new_cap[<?= $k ?>]" maxlength="255"></div>
    </div>
    <?php endfor; ?>
  </fieldset>

  <div class="actions">
    <button class="pri">Opslaan</button>
    <a class="btn" href="index.php">Annuleren</a>
    <?php if ($id): ?><a class="btn" href="../index.php" target="_blank" rel="noopener">Bekijk op de website</a><?php endif; ?>
  </div>
</form>

<?php if ($id): ?>
<form method="post" class="card" onsubmit="return confirm('Weet je zeker dat je deze plek en de bijbehorende beelden wilt verwijderen? Dit kan niet ongedaan worden.')">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="action" value="delete">
  <h2 style="margin-top:0">Plek verwijderen</h2>
  <p>De plek en alle archiefbeelden worden definitief verwijderd.</p>
  <button class="danger">Verwijder "<?= v($s, 'title') ?>"</button>
</form>
<?php endif; ?>
<?php page_foot();
