<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

if (!APP_DEBUG) {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

/** Eenmalige, willekeurige code waarmee alleen onze eigen inline scripts mogen draaien (CSP). */
function csp_nonce(): string {
    static $n = null;
    return $n ??= base64_encode(random_bytes(16));
}

/**
 * Beveiligingsheaders die de browser vertellen wat wel en niet mag op deze pagina.
 * $extraScript: extra bron voor scripts (bijv. de QR-bibliotheek).
 */
function security_headers(bool $admin = false, string $extraScript = ''): void {
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    $csp = [
        "default-src 'self'",
        "script-src 'self' 'nonce-" . csp_nonce() . "'" . ($extraScript ? ' ' . $extraScript : ''),
        "style-src 'self' 'unsafe-inline'",
        "img-src 'self' data:",
        "media-src 'self'",
        "connect-src 'self'",
        "font-src 'self'",
        "object-src 'none'",
        "base-uri 'self'",
        "form-action 'self'",
        'frame-ancestors ' . ($admin ? "'none'" : "'self'"),
    ];
    header('Content-Security-Policy: ' . implode('; ', $csp));
    if ($admin) {
        header('X-Frame-Options: DENY');
        header('Cache-Control: no-store, max-age=0');
    } else {
        header('X-Frame-Options: SAMEORIGIN');
    }
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function h(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function settings(): array {
    $o = [];
    foreach (db()->query('SELECT setting_key, setting_value FROM settings') as $r) {
        $o[$r['setting_key']] = $r['setting_value'];
    }
    return $o;
}

/** Gepubliceerde plekken met afbeeldingen, in de vorm die de website verwacht. */
function public_data(): array {
    $pdo = db();
    $stories = $pdo->query('SELECT * FROM stories WHERE is_published = 1 ORDER BY start_seconds, sort_order, id')->fetchAll();
    $imgs = [];
    foreach ($pdo->query('SELECT * FROM story_images ORDER BY sort_order, id') as $r) {
        $imgs[$r['story_id']][] = ['id' => $r['archive_id'] ?? '', 'img' => $r['file_path'] ?: null, 'cap' => $r['caption'] ?? ''];
    }
    $out = [];
    foreach ($stories as $s) {
        $out[] = [
            'id' => (int)$s['id'], 'nr' => $s['nr'] ?? '', 'b' => (bool)$s['is_bridge'], 't' => (int)$s['start_seconds'],
            'nl' => $s['title'], 'en' => $s['title_en'] ?? '', 'nlx' => $s['description'] ?? '', 'enx' => $s['description_en'] ?? '',
            'alt' => $s['alt_text'] ?? '', 'enAlt' => $s['alt_text_en'] ?? '', 'qr' => $s['qr_url'] ?? '',
            'im' => $imgs[$s['id']] ?? [],
        ];
    }
    return ['settings' => settings(), 'stories' => $out];
}
