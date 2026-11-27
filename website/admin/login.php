<?php
require __DIR__ . '/_boot.php';
if (user()) { header('Location: index.php'); exit; }
if ((int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) { header('Location: setup.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = db()->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([trim((string)($_POST['email'] ?? ''))]);
    $u = $st->fetch();
    if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'role' => $u['role']];
        header('Location: index.php'); exit;
    }
    sleep(1);
    $err = 'E-mailadres of wachtwoord klopt niet.';
}
page_head('Inloggen');
if ($err) { echo '<p class="err" role="alert">' . h($err) . '</p>'; }
?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <label for="email">E-mailadres</label><input id="email" name="email" type="email" autocomplete="username" required>
  <label for="password">Wachtwoord</label><input id="password" name="password" type="password" autocomplete="current-password" required>
  <p><button class="pri">Inloggen</button></p>
</form>
<?php page_foot();
