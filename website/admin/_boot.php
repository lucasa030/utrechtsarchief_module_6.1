<?php
declare(strict_types=1);
require __DIR__ . '/../lib.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

function csrf(): string {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h(csrf()) . '">'; }
function csrf_check(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Ongeldig formulier. Ga terug, herlaad de pagina en probeer opnieuw.');
    }
}
function user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): array {
    $u = user();
    if (!$u) { header('Location: login.php'); exit; }
    return $u;
}
function require_admin(): array {
    $u = require_login();
    if ($u['role'] !== 'admin') { http_response_code(403); exit('Alleen voor beheerders.'); }
    return $u;
}
function flash(?string $m = null): ?string {
    if ($m !== null) { $_SESSION['flash'] = $m; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function fmt_time(int $s): string { return intdiv($s, 60) . ':' . str_pad((string)($s % 60), 2, '0', STR_PAD_LEFT); }
function parse_time(string $s): int {
    $s = trim($s);
    if (strpos($s, ':') !== false) { [$m, $r] = array_pad(explode(':', $s, 2), 2, '0'); return max(0, (int)$m * 60 + (int)$r); }
    return max(0, (int)$s);
}
function save_upload(array $f, int $userId): ?string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { return null; }
    if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > MAX_UPLOAD) {
        throw new RuntimeException('Bestand "' . $f['name'] . '" is te groot (max 5 MB) of de upload is mislukt.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? null;
    if (!$ext || !@getimagesize($f['tmp_name'])) {
        throw new RuntimeException('Bestand "' . $f['name'] . '" is geen jpg, png of webp.');
    }
    if (!is_dir(UPLOAD_DIR)) { mkdir(UPLOAD_DIR, 0755, true); }
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . '/' . $name)) { throw new RuntimeException('Opslaan mislukt.'); }
    $path = UPLOAD_URL . '/' . $name;
    db()->prepare('INSERT INTO media (filename, file_path, mime_type, uploaded_by) VALUES (?,?,?,?)')
        ->execute([mb_substr($f['name'], 0, 255), $path, $mime, $userId]);
    return $path;
}
function remove_file(?string $p): void {
    if (!$p || strpos($p, UPLOAD_URL . '/') !== 0) { return; }
    $full = UPLOAD_DIR . '/' . basename($p);
    if (is_file($full)) { @unlink($full); }
    db()->prepare('DELETE FROM media WHERE file_path = ?')->execute([$p]);
}
function page_head(string $title): void {
    $u = user();
    echo '<!doctype html><html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . h($title) . ' – CMS</title><link rel="stylesheet" href="admin.css"></head><body>';
    echo '<a class="skip" href="#main">Naar de inhoud</a><header><div class="logo" role="img" aria-label="Het Utrechts Archief"><div>HET <span>//////////</span></div><div>UTRECHTS</div><div>ARCHIEF <span>//</span></div></div>';
    if ($u) {
        echo '<nav aria-label="Hoofdmenu"><a href="index.php">Plekken</a><a href="settings.php">Instellingen</a>';
        if ($u['role'] === 'admin') { echo '<a href="users.php">Gebruikers</a>'; }
        echo '<a href="../index.php" target="_blank" rel="noopener">Bekijk website</a><form method="post" action="logout.php">' . csrf_field() . '<button>Uitloggen (' . h($u['name']) . ')</button></form></nav>';
    }
    echo '</header><main id="main"><h1>' . h($title) . '</h1>';
    if ($m = flash()) { echo '<p class="ok" role="status">' . h($m) . '</p>'; }
}
function page_foot(): void { echo '</main></body></html>'; }
