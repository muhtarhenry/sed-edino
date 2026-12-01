<?php
declare(strict_types=1);

$GLOBALS['CFG'] = require __DIR__ . '/config.php';
date_default_timezone_set($GLOBALS['CFG']['timezone']);
if (session_status() === PHP_SESSION_NONE) {
    session_name('sedawp');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => '/']);
    session_start();
}

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function db(bool $withDb = true): PDO {
    static $pdo = null;
    $c = $GLOBALS['CFG'];
    if ($c['driver'] === 'sqlite') {
        if ($pdo) return $pdo;
        $pdo = new PDO('sqlite:' . $c['sqlite'], null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        return $pdo;
    }
    $dsn = "mysql:host={$c['host']};port={$c['port']};charset=utf8mb4" . ($withDb ? ";dbname={$c['dbname']}" : '');
    $p = new PDO($dsn, $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    if ($withDb) $pdo = $p;
    return $p;
}

function sed_data(): array {
    static $d = null;
    if ($d === null) $d = json_decode(file_get_contents(__DIR__ . '/data.json'), true, 512, JSON_THROW_ON_ERROR);
    return $d;
}
function theme_by_id(string $id): ?array {
    foreach (sed_data()['THEMES'] as $t) if ($t['id'] === $id) return $t;
    return null;
}
function fill_tema(string $txt, array $th): string { return str_replace('[tema]', $th['tema'], $txt); }

/* ---- sesi dan akses ---- */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    return $_SESSION['csrf'];
}
function csrf_ok(?string $t): bool { return is_string($t) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $t); }

function current_user(): ?array {
    if (empty($_SESSION['uid'])) return null;
    static $u = false;
    if ($u === false) {
        $st = db()->prepare('SELECT id, nama, username, role, theme_id, active FROM users WHERE id = ?');
        $st->execute([$_SESSION['uid']]);
        $row = $st->fetch();
        $u = ($row && (int)$row['active'] === 1) ? $row : null;
        if (!$u) { $_SESSION = []; }
    }
    return $u;
}
function require_login(): array {
    $u = current_user();
    if (!$u) { header('Location: login.php'); exit; }
    return $u;
}
function require_admin(): array {
    $u = require_login();
    if ($u['role'] !== 'admin') { http_response_code(403); exit('Hanya admin yang dapat membuka halaman ini.'); }
    return $u;
}
/** Tema yang boleh disusun pengguna ini. Admin: semua. Spesialis: satu tema miliknya. */
function editable_themes(array $u): array {
    $all = sed_data()['THEMES'];
    if ($u['role'] === 'admin') return $all;
    return array_values(array_filter($all, fn($t) => $t['id'] === $u['theme_id']));
}

/* ---- tata letak ---- */
function page_head(string $title, string $active = ''): void {
    $u = current_user();
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . h($title) . ' | AWP SED</title><link rel="stylesheet" href="assets/app.css"></head><body>';
    if ($u) {
        $nav = ['susun.php' => 'Susun AWP', 'awp.php' => 'AWP SED'];
        if ($u['role'] === 'admin') $nav['admin.php'] = 'Pengguna';
        echo '<div class="topbar"><div class="in"><span class="brand">AWP Unit SED</span><nav>';
        foreach ($nav as $href => $label) echo '<a href="' . $href . '"' . ($active === $href ? ' class="on"' : '') . '>' . h($label) . '</a>';
        echo '</nav><span class="me">' . h($u['nama']) . ' <a href="logout.php">Keluar</a></span></div></div>';
    }
}
function page_foot(): void { echo '</body></html>'; }
