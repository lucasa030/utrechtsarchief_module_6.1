<?php
// Gebruikersbeheer – alleen voor beheerders.
require __DIR__ . '/_boot.php';
$me = require_admin();
$pdo = db();
$err = '';

function admins(): int { return (int)db()->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn(); }
function find_user(int $id): ?array { $st = db()->prepare('SELECT * FROM users WHERE id = ?'); $st->execute([$id]); return $st->fetch() ?: null; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = (string)($_POST['action'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'editor';

    if ($a === 'add') {
        $name = trim((string)($_POST['name'] ?? '')); $email = trim((string)($_POST['email'] ?? '')); $pw = (string)($_POST['password'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $err = 'Vul een naam en een geldig e-mailadres in.'; }
        elseif (strlen($pw) < 10) { $err = 'Kies een wachtwoord van minstens 10 tekens.'; }
        else {
            try {
                $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,?)')
                    ->execute([mb_substr($name, 0, 120), $email, password_hash($pw, PASSWORD_DEFAULT), $role]);
                flash($name . ' is toegevoegd.');
                header('Location: users.php'); exit;
            } catch (PDOException $e) {
                $err = $e->getCode() === '23000' ? 'Er bestaat al een gebruiker met dit e-mailadres.' : 'Opslaan mislukt.';
            }
        }
    } elseif ($t = find_user($id)) {
        if ($a === 'role') {
            if ($t['role'] === 'admin' && $role !== 'admin' && admins() <= 1) { $err = 'Er moet minstens één beheerder overblijven.'; }
            else {
                $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $id]);
                if ($id === (int)$me['id']) { $_SESSION['user']['role'] = $role; }
                flash('Rol van ' . $t['name'] . ' is aangepast.');
                header('Location: ' . ($id === (int)$me['id'] && $role !== 'admin' ? 'index.php' : 'users.php')); exit;
            }
        } elseif ($a === 'password') {
            $pw = (string)($_POST['password'] ?? '');
            if (strlen($pw) < 10) { $err = 'Kies een wachtwoord van minstens 10 tekens.'; }
            else {
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
                flash('Wachtwoord van ' . $t['name'] . ' is gewijzigd.');
                header('Location: users.php'); exit;
            }
        } elseif ($a === 'delete') {
            if ($id === (int)$me['id']) { $err = 'Je kunt jezelf niet verwijderen.'; }
            elseif ($t['role'] === 'admin' && admins() <= 1) { $err = 'Er moet minstens één beheerder overblijven.'; }
            else {
                $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
                flash($t['name'] . ' is verwijderd.');
                header('Location: users.php'); exit;
            }
        }
    } else {
        $err = 'Gebruiker niet gevonden.';
    }
}

$rows = $pdo->query('SELECT id, name, email, role, created_at FROM users ORDER BY name')->fetchAll();
page_head('Gebruikers');
if ($err) { echo '<p class="err" role="alert">' . h($err) . '</p>'; }
?>
<p class="hint">Redacteuren kunnen plekken en instellingen bewerken. Beheerders kunnen daarnaast gebruikers beheren.</p>
<div class="wrap"><table>
<caption>Alle gebruikers van het CMS</caption>
<thead><tr><th scope="col">Naam</th><th scope="col">E-mailadres</th><th scope="col">Rol</th><th scope="col">Nieuw wachtwoord</th><th scope="col"><span class="sr">Verwijderen</span></th></tr></thead>
<tbody>
<?php foreach ($rows as $r): $rid = (int)$r['id']; $self = $rid === (int)$me['id']; ?>
<tr>
  <td><?= h($r['name']) ?><?= $self ? ' <span class="hint" style="display:inline">(jij)</span>' : '' ?></td>
  <td><?= h($r['email']) ?></td>
  <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="role"><input type="hidden" name="id" value="<?= $rid ?>">
    <label class="sr" for="role<?= $rid ?>">Rol van <?= h($r['name']) ?></label>
    <select id="role<?= $rid ?>" name="role" style="width:auto"><option value="editor" <?= $r['role'] === 'editor' ? 'selected' : '' ?>>Redacteur</option><option value="admin" <?= $r['role'] === 'admin' ? 'selected' : '' ?>>Beheerder</option></select>
    <button>Wijzig</button></form></td>
  <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password"><input type="hidden" name="id" value="<?= $rid ?>">
    <label class="sr" for="pw<?= $rid ?>">Nieuw wachtwoord voor <?= h($r['name']) ?></label>
    <input id="pw<?= $rid ?>" name="password" type="password" minlength="10" autocomplete="new-password" required style="width:180px">
    <button>Opslaan</button></form></td>
  <td><?php if (!$self): ?><form method="post" onsubmit="return confirm('<?= h(addslashes($r['name'])) ?> verwijderen?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $rid ?>">
    <button class="danger">Verwijder<span class="sr"> <?= h($r['name']) ?></span></button></form><?php endif; ?></td>
</tr>
<?php endforeach; ?>
</tbody></table></div>

<h2>Gebruiker toevoegen</h2>
<form method="post" class="card">
  <?= csrf_field() ?><input type="hidden" name="action" value="add">
  <div class="grid2">
    <div><label for="name">Naam</label><input id="name" name="name" maxlength="120" required></div>
    <div><label for="email">E-mailadres</label><input id="email" name="email" type="email" required></div>
    <div><label for="password">Wachtwoord <span class="hint">Minstens 10 tekens</span></label><input id="password" name="password" type="password" minlength="10" autocomplete="new-password" required></div>
    <div><label for="role">Rol</label><select id="role" name="role"><option value="editor">Redacteur</option><option value="admin">Beheerder</option></select></div>
  </div>
  <div class="actions"><button class="pri">Toevoegen</button></div>
</form>
<?php page_foot();
