<?php
// Maakt de eerste beheerder aan. Werkt alleen zolang er nog geen gebruikers zijn.
require __DIR__ . '/_boot.php';
if ((int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) { header('Location: login.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name = trim((string)($_POST['name'] ?? '')); $email = trim((string)($_POST['email'] ?? '')); $pw = (string)($_POST['password'] ?? '');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $err = 'Vul een naam en een geldig e-mailadres in.'; }
    elseif (strlen($pw) < 10) { $err = 'Kies een wachtwoord van minstens 10 tekens.'; }
    else {
        db()->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,"admin")')
            ->execute([$name, $email, password_hash($pw, PASSWORD_DEFAULT)]);
        flash('Beheerder aangemaakt. Je kunt nu inloggen.');
        header('Location: login.php'); exit;
    }
}
page_head('Eerste beheerder aanmaken');
if ($err) { echo '<p class="err" role="alert">' . h($err) . '</p>'; }
?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <label for="name">Naam</label><input id="name" name="name" required>
  <label for="email">E-mailadres</label><input id="email" name="email" type="email" required>
  <label for="password">Wachtwoord (minstens 10 tekens)</label><input id="password" name="password" type="password" minlength="10" autocomplete="new-password" required>
  <p><button class="pri">Aanmaken</button></p>
</form>
<?php page_foot();
