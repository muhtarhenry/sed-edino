<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
$c = $GLOBALS['CFG'];
$msg = ''; $ok = false;

function schema(string $driver): array {
    $pk = $driver === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
    $tail = $driver === 'sqlite' ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
    return [
        "CREATE TABLE IF NOT EXISTS users (
            id $pk,
            nama VARCHAR(120) NOT NULL,
            username VARCHAR(60) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'specialist',
            theme_id VARCHAR(20) NULL,
            active TINYINT NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS awp_items (
            id $pk,
            theme_id VARCHAR(20) NOT NULL,
            sub_idx TINYINT NOT NULL,
            strat_idx TINYINT NOT NULL,
            markers TEXT NOT NULL,
            partners TEXT NOT NULL,
            g TINYINT NOT NULL DEFAULT 0,
            d TINYINT NOT NULL DEFAULT 0,
            si TINYINT NOT NULL DEFAULT 0,
            c TINYINT NOT NULL DEFAULT 0,
            updated_by INT NULL,
            updated_at DATETIME NOT NULL,
            UNIQUE (theme_id, sub_idx, strat_idx)
        )$tail",
    ];
}

try {
    if ($c['driver'] === 'mysql') {
        db(false)->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $c['dbname']) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    }
    $pdo = db();
    foreach (schema($c['driver']) as $sql) $pdo->exec($sql);
    $has = (int)$pdo->query('SELECT COUNT(*) AS n FROM users')->fetch()['n'] > 0;
} catch (Throwable $e) {
    http_response_code(500);
    exit('Tidak bisa terhubung ke database. Pastikan MySQL di Laragon sudah berjalan dan periksa config.php. Pesan: ' . h($e->getMessage()));
}

if (!$has && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? ''); $user = trim($_POST['username'] ?? ''); $pw = (string)($_POST['password'] ?? '');
    if ($nama === '' || !preg_match('/^[A-Za-z0-9._-]{3,60}$/', $user) || strlen($pw) < 8) {
        $msg = 'Isi nama, username (3-60 karakter huruf/angka/titik/strip), dan password minimal 8 karakter.';
    } else {
        $pdo->prepare('INSERT INTO users (nama, username, password_hash, role, theme_id, active, created_at) VALUES (?,?,?,?,?,1,?)')
            ->execute([$nama, $user, password_hash($pw, PASSWORD_DEFAULT), 'admin', null, date('Y-m-d H:i:s')]);
        $ok = true; $has = true;
    }
}
page_head('Instalasi');
echo '<div class="box"><h1>Instalasi AWP SED</h1>';
if ($ok) {
    echo '<p class="alert ok">Database siap dan akun admin dibuat.</p><p><a href="login.php">Masuk</a>. Setelah itu hapus atau ganti nama <code>install.php</code>.</p>';
} elseif ($has) {
    echo '<p class="alert ok">Database sudah terpasang.</p><p><a href="login.php">Ke halaman masuk</a>. Sebaiknya hapus <code>install.php</code>.</p>';
} else {
    if ($msg) echo '<p class="alert err">' . h($msg) . '</p>';
    echo '<p>Tabel sudah dibuat. Buat akun admin pertama:</p><form class="form" method="post" autocomplete="off">'
       . '<label for="n">Nama</label><input type="text" id="n" name="nama" required>'
       . '<label for="u">Username</label><input type="text" id="u" name="username" required>'
       . '<label for="p">Password (min. 8 karakter)</label><input type="password" id="p" name="password" required minlength="8">'
       . '<button class="btn" type="submit">Buat admin</button></form>';
}
echo '</div>'; page_foot();
