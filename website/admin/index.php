<?php
require __DIR__ . '/_boot.php';
require_login();
$rows = db()->query('SELECT id, nr, title, start_seconds, is_bridge, is_published FROM stories ORDER BY start_seconds, sort_order, id')->fetchAll();
page_head('Plekken');
?>
<p><a class="btn pri" href="story.php">+ Nieuwe plek</a></p>
<div class="wrap"><table>
<caption>Alle plekken langs de vaart, op volgorde van de film</caption>
<thead><tr><th scope="col">Nr</th><th scope="col">Titel</th><th scope="col">Start in film</th><th scope="col">Soort</th><th scope="col">Zichtbaar</th><th scope="col"><span class="sr">Acties</span></th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= h($r['nr']) ?></td><td><?= h($r['title']) ?></td><td><?= fmt_time((int)$r['start_seconds']) ?></td>
<td><?= $r['is_bridge'] ? 'Brug' : 'Plek' ?></td><td><?= $r['is_published'] ? 'Ja' : 'Nee' ?></td>
<td><a class="btn" href="story.php?id=<?= (int)$r['id'] ?>">Bewerken<span class="sr"> <?= h($r['title']) ?></span></a></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="6">Nog geen plekken.</td></tr><?php endif; ?>
</tbody></table></div>
<?php page_foot();
