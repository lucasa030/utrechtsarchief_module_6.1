<?php
declare(strict_types=1);
require __DIR__ . '/../lib.php';
// ---- Beveiliging van de CMS-sessie ----
const SESSION_IDLE = 30 * 60;   // na 30 minuten niets doen word je uitgelogd
const SESSION_MAX = 8 * 3600;   // na 8 uur altijd opnieuw inloggen
ini_set('session.use_strict_mode', '1');   // geen sessie-ID's accepteren die de server niet zelf heeft gemaakt
ini_set('session.use_only_cookies', '1');  // sessie-ID nooit in de URL
session_name('oudegracht_cms');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => dirname($_SERVER['SCRIPT_NAME']) . '/',
    'httponly' => true,             // JavaScript kan het cookie niet lezen
    'samesite' => 'Strict',         // cookie gaat niet mee met verzoeken van andere sites
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
security_headers(true);

if (!empty($_SESSION['user'])) {
    $now = time();
    $idle = $now - ($_SESSION['last_active'] ?? $now);
    $age = $now - ($_SESSION['logged_in_at'] ??= $now);
    if ($idle > SESSION_IDLE || $age > SESSION_MAX) {
        $_SESSION = [];
        session_regenerate_id(true);
        header('Location: login.php?timeout=1'); exit;
    }
    $_SESSION['last_active'] = $now;

    // Bestaat het account nog, en klopt de rol nog? (bijv. na verwijderen of rol wijzigen door een beheerder)
    $st = db()->prepare('SELECT id, name, role FROM users WHERE id = ?');
    $st->execute([(int)$_SESSION['user']['id']]);
    if ($fresh = $st->fetch()) {
        $_SESSION['user'] = ['id' => (int)$fresh['id'], 'name' => $fresh['name'], 'role' => $fresh['role']];
    } else {
        $_SESSION = [];
        session_regenerate_id(true);
        header('Location: login.php'); exit;
    }
}

function csrf(): string {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . h(csrf()) . '">'; }
function csrf_check(): void {
    $expected = (string)($_SESSION['csrf'] ?? '');
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || $expected === '' || !hash_equals($expected, (string)($_POST['csrf'] ?? ''))) {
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
/** Haalt uit een link of tekst het archiefnummer (32 tekens) van Het Utrechts Archief. */
function archive_id(string $v): ?string {
    $v = trim($v);
    if (preg_match('~/beeld/([A-Za-z0-9]+)~', $v, $m)) { $v = $m[1]; }
    elseif (preg_match('~/detail/([0-9a-f-]{36})~i', $v, $m)) { $v = $m[1]; }
    $v = strtoupper(preg_replace('~[^A-Za-z0-9]~', '', $v));
    return $v === '' ? null : substr($v, 0, 64);
}
/**
 * Haalt de foto en beschrijving van een archiefstuk op van hetutrechtsarchief.nl en slaat de foto op.
 * Geeft ['path' => ..., 'caption' => ...] terug, of null als het niet lukt.
 */
function fetch_archive(string $id): ?array {
    $path = UPLOAD_URL . '/archief-' . $id . '.jpg';
    $full = UPLOAD_DIR . '/archief-' . $id . '.jpg';
    $ctx = stream_context_create(['http' => ['timeout' => 12, 'user_agent' => 'Mozilla/5.0 (Oudegracht CMS)', 'follow_location' => 1]]);
    $html = @file_get_contents('https://hetutrechtsarchief.nl/beeld/' . rawurlencode($id), false, $ctx);
    if (!$html || !preg_match('~property="og:image"\s+content="(https://images\.memorix\.nl/[^"]+)"~', $html, $m)) { return null; }
    $cap = '';
    if (preg_match('~property="og:description"\s+content="([^"]*)"~', $html, $d)) {
        $cap = html_entity_decode($d[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $cap = preg_replace('~\s+te Utrecht~', '', preg_split('~\.,\s~', preg_replace('~^\d+,\s*~', '', $cap))[0]);
        if (mb_strlen($cap) > 160) { $cap = rtrim(mb_substr($cap, 0, 157), ' ,;') . '…'; }
    }
    if (!is_file($full)) {
        $img = @file_get_contents(html_entity_decode($m[1]), false, $ctx);
        if (!$img || (new finfo(FILEINFO_MIME_TYPE))->buffer($img) !== 'image/jpeg') { return null; }
        if (!is_dir(UPLOAD_DIR)) { mkdir(UPLOAD_DIR, 0755, true); }
        file_put_contents($full, $img);
        db()->prepare('INSERT INTO media (filename, file_path, mime_type, uploaded_by) VALUES (?,?,?,?)')
            ->execute(['archief-' . $id . '.jpg', $path, 'image/jpeg', user()['id'] ?? null]);
    }
    return ['path' => $path, 'caption' => $cap];
}
function page_head(string $title): void {
    $u = user();
    $here = basename($_SERVER['SCRIPT_NAME']);
    echo '<!doctype html><html lang="nl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . h($title) . ' – CMS</title><link rel="stylesheet" href="admin.css?v=' . @filemtime(__DIR__ . '/admin.css') . '"></head><body>';
    echo '<a class="skip" href="#main">Naar de inhoud</a><header><div class="logo" role="img" aria-label="Het Utrechts Archief"><div>HET <span>//////////</span></div><div>UTRECHTS</div><div>ARCHIEF <span>//</span></div></div>';
    if ($u) {
        $cur = fn(array $p) => in_array($here, $p, true) ? ' aria-current="page"' : '';
        echo '<nav aria-label="Hoofdmenu"><a href="index.php"' . $cur(['index.php', 'story.php']) . '>Plekken</a><a href="settings.php"' . $cur(['settings.php']) . '>Instellingen</a>';
        if ($u['role'] === 'admin') { echo '<a href="users.php"' . $cur(['users.php']) . '>Gebruikers</a>'; }
        echo '<a href="../index.php" target="_blank" rel="noopener">Bekijk website</a><form method="post" action="logout.php">' . csrf_field() . '<button>Uitloggen (' . h($u['name']) . ')</button></form></nav>';
    }
    echo '</header><main id="main"><h1>' . h($title) . '</h1>';
    if ($m = flash()) { echo '<p class="ok" role="status">' . h($m) . '</p>'; }
}
function page_foot(): void { echo '</main><script src="admin.js?v=' . @filemtime(__DIR__ . '/admin.js') . '"></script></body></html>'; }
