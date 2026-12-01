<?php
require __DIR__ . '/_boot.php';
require_login();
$pdo = db();

// Snel zichtbaar/verborgen zetten vanuit het overzicht
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $pdo->prepare('UPDATE stories SET is_published = 1 - is_published WHERE id = ?')->execute([$id]);
    $st = $pdo->prepare('SELECT title, is_published FROM stories WHERE id = ?'); $st->execute([$id]);
    if ($r = $st->fetch()) { flash('"' . $r['title'] . '" is nu ' . ($r['is_published'] ? 'zichtbaar' : 'verborgen') . ' op de website.'); }
    header('Location: index.php'); exit;
}

$rows = $pdo->query('SELECT s.id, s.nr, s.title, s.title_en, s.description, s.start_seconds, s.is_bridge, s.is_published,
    (SELECT COUNT(*) FROM story_images i WHERE i.story_id = s.id) AS n_img,
    (SELECT i.file_path FROM story_images i WHERE i.story_id = s.id AND i.file_path IS NOT NULL ORDER BY i.sort_order, i.id LIMIT 1) AS thumb
    FROM stories s ORDER BY s.start_seconds, s.sort_order, s.id')->fetchAll();
page_head('Plekken langs de Oudegracht');
?>
<div class="intro">
  <p>Dit zijn de plekken die bezoekers tegenkomen tijdens de vaart over de Oudegracht, in de volgorde van de film.
  Klik op <strong>Bewerken</strong> om de tekst of de foto’s van een plek aan te passen.</p>
  <p><a class="btn pri big" href="story.php">+ Nieuwe plek toevoegen</a></p>
</div>

<?php if (!$rows): ?>
  <p class="card">Er zijn nog geen plekken. Klik op <strong>Nieuwe plek toevoegen</strong> om te beginnen.</p>
<?php else: ?>
<ol class="stops">
<?php foreach ($rows as $r):
    $todo = [];
    if (!$r['n_img']) { $todo[] = 'nog geen foto'; }
    if (!$r['title_en']) { $todo[] = 'nog geen Engelse titel'; }
    if (!$r['description'] || str_starts_with($r['description'], 'Hier ontbreekt de tekst')) { $todo[] = 'verhaal nog invullen'; }
?>
  <li class="stop<?= $r['is_published'] ? '' : ' off' ?>">
    <div class="thumb"<?= $r['thumb'] ? ' style="background-image:url(\'../' . h($r['thumb']) . '\')"' : '' ?>><?= $r['thumb'] ? '' : 'Geen foto' ?></div>
    <div class="info">
      <h2><span class="nr<?= $r['is_bridge'] ? ' brug' : '' ?>"><?= h($r['nr'] ?: '–') ?></span> <?= h($r['title']) ?></h2>
      <p class="meta"><?= $r['is_bridge'] ? 'Brug' : 'Plek' ?> · in de film vanaf <?= fmt_time((int)$r['start_seconds']) ?> · <?= (int)$r['n_img'] ?> foto<?= $r['n_img'] == 1 ? '' : '’s' ?></p>
      <?php if ($todo): ?><p class="todo">Let op: <?= h(implode(', ', $todo)) ?></p><?php endif; ?>
    </div>
    <div class="acts">
      <a class="btn pri" href="story.php?id=<?= (int)$r['id'] ?>">Bewerken<span class="sr"> <?= h($r['title']) ?></span></a>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
        <button class="<?= $r['is_published'] ? 'vis' : 'hid' ?>" aria-label="<?= h($r['title']) ?> is <?= $r['is_published'] ? 'zichtbaar. Klik om te verbergen' : 'verborgen. Klik om zichtbaar te maken' ?>"><?= $r['is_published'] ? '● Zichtbaar' : '○ Verborgen' ?></button>
      </form>
    </div>
  </li>
<?php endforeach; ?>
</ol>
<?php endif; ?>
<?php page_foot();
