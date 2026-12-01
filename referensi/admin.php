<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
$me = require_admin();
$themes = sed_data()['THEMES'];
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok($_POST['csrf'] ?? null)) { $err = 'Sesi kedaluwarsa. Muat ulang halaman.'; }
    else {
        $a = $_POST['a'] ?? '';
        $pdo = db();
        $theme = ($_POST['theme_id'] ?? '') === '' ? null : (theme_by_id((string)$_POST['theme_id'])['id'] ?? null);
        try {
            if ($a === 'add') {
                $nama = trim($_POST['nama'] ?? ''); $user = trim($_POST['username'] ?? ''); $pw = (string)($_POST['password'] ?? '');
                $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'specialist';
                if ($nama === '' || !preg_match('/^[A-Za-z0-9._-]{3,60}$/', $user) || strlen($pw) < 8) throw new RuntimeException('Isi nama, username (huruf/angka/titik/strip, min. 3) dan password minimal 8 karakter.');
                $pdo->prepare('INSERT INTO users (nama, username, password_hash, role, theme_id, active, created_at) VALUES (?,?,?,?,?,1,?)')
                    ->execute([$nama, $user, password_hash($pw, PASSWORD_DEFAULT), $role, $role === 'admin' ? null : $theme, date('Y-m-d H:i:s')]);
                $msg = 'Pengguna ditambahkan.';
            } elseif ($a === 'update') {
                $id = (int)($_POST['id'] ?? 0);
                $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'specialist';
                $active = !empty($_POST['active']) ? 1 : 0;
                if ($id === (int)$me['id'] && ($role !== 'admin' || !$active)) throw new RuntimeException('Anda tidak dapat menurunkan atau menonaktifkan akun Anda sendiri.');
                $pdo->prepare('UPDATE users SET role = ?, theme_id = ?, active = ? WHERE id = ?')->execute([$role, $role === 'admin' ? null : $theme, $active, $id]);
                $msg = 'Pengguna diperbarui.';
            } elseif ($a === 'pw') {
                $pw = (string)($_POST['password'] ?? '');
                if (strlen($pw) < 8) throw new RuntimeException('Password minimal 8 karakter.');
                $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($pw, PASSWORD_DEFAULT), (int)($_POST['id'] ?? 0)]);
                $msg = 'Password diganti.';
            }
        } catch (PDOException $e) {
            $err = ($e->getCode() === '23000' || str_contains($e->getMessage(), 'UNIQUE')) ? 'Username sudah dipakai.' : 'Gagal menyimpan.';
        } catch (RuntimeException $e) { $err = $e->getMessage(); }
    }
}
$users = db()->query('SELECT id, nama, username, role, theme_id, active FROM users ORDER BY role, nama')->fetchAll();
$tok = h(csrf_token());
$themeOpts = function (?string $sel) use ($themes): string {
    $o = '<option value="">— tanpa tema —</option>';
    foreach ($themes as $t) $o .= '<option value="' . h($t['id']) . '"' . ($sel === $t['id'] ? ' selected' : '') . '>' . h($t['label']) . '</option>';
    return $o;
};
page_head('Pengguna', 'admin.php');
?>
<header><h1>Pengguna</h1><p class="lead">Satu spesialis memegang satu tema dan hanya dapat menyusun AWP tema itu. Admin dapat menyusun semua tema.</p></header>
<main>
<?php if ($msg) echo '<p class="alert ok">' . h($msg) . '</p>'; if ($err) echo '<p class="alert err">' . h($err) . '</p>'; ?>
  <h2 style="font-size:1.05rem">Tambah pengguna</h2>
  <form class="form rowform" method="post" autocomplete="off">
    <input type="hidden" name="csrf" value="<?= $tok ?>"><input type="hidden" name="a" value="add">
    <div><label>Nama</label><input type="text" name="nama" required></div>
    <div><label>Username</label><input type="text" name="username" required></div>
    <div><label>Password awal</label><input type="password" name="password" required minlength="8"></div>
    <div><label>Peran</label><select name="role"><option value="specialist">Spesialis</option><option value="admin">Admin</option></select></div>
    <div><label>Tema (spesialis)</label><select name="theme_id"><?= $themeOpts(null) ?></select></div>
    <div><button class="btn" type="submit">Tambah</button></div>
  </form>

  <h2 style="font-size:1.05rem;margin-top:28px">Daftar pengguna</h2>
  <div class="tablewrap"><table class="plain">
    <thead><tr><th>Nama</th><th>Username</th><th>Peran</th><th>Tema</th><th>Aktif</th><th></th><th>Ganti password</th></tr></thead>
    <tbody>
<?php foreach ($users as $x): ?>
      <tr>
        <form method="post" id="f<?= (int)$x['id'] ?>"><input type="hidden" name="csrf" value="<?= $tok ?>"><input type="hidden" name="a" value="update"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>"></form>
        <td><?= h($x['nama']) ?></td><td><?= h($x['username']) ?></td>
        <td><select form="f<?= (int)$x['id'] ?>" name="role"><option value="specialist"<?= $x['role'] === 'specialist' ? ' selected' : '' ?>>Spesialis</option><option value="admin"<?= $x['role'] === 'admin' ? ' selected' : '' ?>>Admin</option></select></td>
        <td><select form="f<?= (int)$x['id'] ?>" name="theme_id"><?= $themeOpts($x['theme_id']) ?></select></td>
        <td><input type="checkbox" form="f<?= (int)$x['id'] ?>" name="active" value="1"<?= (int)$x['active'] ? ' checked' : '' ?> aria-label="Aktif"></td>
        <td><button class="btn" form="f<?= (int)$x['id'] ?>" type="submit">Simpan</button></td>
        <td><form method="post" style="display:flex;gap:6px"><input type="hidden" name="csrf" value="<?= $tok ?>"><input type="hidden" name="a" value="pw"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
          <input type="password" name="password" minlength="8" placeholder="password baru" aria-label="Password baru" style="font:inherit;padding:6px;border:1px solid var(--line);border-radius:6px;min-width:0"><button class="btn" type="submit">Ganti</button></form></td>
      </tr>
<?php endforeach; ?>
    </tbody>
  </table></div>
</main>
<?php page_foot();
