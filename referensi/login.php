<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
if (current_user()) { header('Location: susun.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? null)) { $err = 'Sesi kedaluwarsa. Muat ulang halaman.'; }
    else {
        $st = db()->prepare('SELECT * FROM users WHERE username = ?');
        $st->execute([trim($_POST['username'] ?? '')]);
        $u = $st->fetch();
        if ($u && (int)$u['active'] === 1 && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$u['id'];
            header('Location: susun.php'); exit;
        }
        usleep(400000);
        $err = 'Username atau password salah.';
    }
}
page_head('Masuk');
echo '<div class="box"><h1>Masuk</h1>';
if ($err) echo '<p class="alert err">' . h($err) . '</p>';
echo '<form class="form" method="post"><input type="hidden" name="csrf" value="' . h(csrf_token()) . '">'
   . '<label for="u">Username</label><input type="text" id="u" name="username" required autofocus autocomplete="username">'
   . '<label for="p">Password</label><input type="password" id="p" name="password" required autocomplete="current-password">'
   . '<button class="btn" type="submit">Masuk</button></form></div>';
page_foot();
