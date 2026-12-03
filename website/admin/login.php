<?php
require __DIR__ . '/_boot.php';
if (user()) { header('Location: index.php'); exit; }
if ((int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) { header('Location: setup.php'); exit; }

// Beveiliging tegen het raden van wachtwoorden (brute force):
// na 5 mislukte pogingen voor één e-mailadres, of 20 vanaf één apparaat, wacht je 15 minuten.
const MAX_PER_EMAIL = 5;
const MAX_PER_IP = 20;
const LOCK_MINUTES = 15;

db()->exec('CREATE TABLE IF NOT EXISTS login_attempts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip VARCHAR(45) NOT NULL,
    email VARCHAR(190) NOT NULL,
    attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_ip (ip, attempted_at),
    KEY idx_email (email, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');

function failed_attempts(string $col, string $val): int {
    $st = db()->prepare("SELECT COUNT(*) FROM login_attempts WHERE $col = ? AND attempted_at > NOW() - INTERVAL " . LOCK_MINUTES . ' MINUTE');
    $st->execute([$val]);
    return (int)$st->fetchColumn();
}

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = mb_strtolower(mb_substr(trim((string)($_POST['email'] ?? '')), 0, 190));
    $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

    if (failed_attempts('email', $email) >= MAX_PER_EMAIL || failed_attempts('ip', $ip) >= MAX_PER_IP) {
        $err = 'Te veel mislukte pogingen. Wacht ' . LOCK_MINUTES . ' minuten en probeer het dan opnieuw.';
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE LOWER(email) = ?');
        $st->execute([$email]);
        $u = $st->fetch();
        if ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
            db()->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$email]);
            if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                    ->execute([password_hash((string)$_POST['password'], PASSWORD_DEFAULT), $u['id']]);
            }
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'role' => $u['role']];
            $_SESSION['last_active'] = time();
            unset($_SESSION['csrf']);
            header('Location: index.php'); exit;
        }
        db()->prepare('INSERT INTO login_attempts (ip, email) VALUES (?, ?)')->execute([$ip, $email]);
        db()->exec('DELETE FROM login_attempts WHERE attempted_at < NOW() - INTERVAL 1 DAY');
        sleep(1);
        $left = MAX_PER_EMAIL - failed_attempts('email', $email);
        $err = 'E-mailadres of wachtwoord klopt niet.' . ($left > 0 && $left <= 2 ? ' Je kunt het nog ' . $left . ' keer proberen.' : '');
    }
}
page_head('Inloggen');
if ($err) { echo '<p class="err" role="alert">' . h($err) . '</p>'; }
if (!empty($_GET['timeout'])) { echo '<p class="ok" role="status">Je bent automatisch uitgelogd omdat je een tijd niets hebt gedaan. Log opnieuw in.</p>'; }
?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <label for="email">E-mailadres</label><input id="email" name="email" type="email" autocomplete="username" required>
  <label for="password">Wachtwoord</label><input id="password" name="password" type="password" autocomplete="current-password" required>
  <p><button class="pri">Inloggen</button></p>
</form>
<?php page_foot();
