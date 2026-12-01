<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8');

function out(array $a, int $code = 200): void { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }

$u = current_user();
if (!$u) out(['error' => 'Belum masuk'], 401);
$data = sed_data();

function allowed_theme(array $u, string $id): ?array {
    $th = theme_by_id($id);
    if (!$th) return null;
    return ($u['role'] === 'admin' || $u['theme_id'] === $id) ? $th : null;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $th = allowed_theme($u, (string)($_GET['theme'] ?? ''));
    if (!$th) out(['error' => 'Tema tidak tersedia untuk akun ini'], 403);
    $st = db()->prepare('SELECT sub_idx, strat_idx, markers, partners, g, d, si, c, updated_at FROM awp_items WHERE theme_id = ?');
    $st->execute([$th['id']]);
    $items = []; $last = null;
    foreach ($st->fetchAll() as $r) {
        $items[] = ['sub' => (int)$r['sub_idx'], 'st' => (int)$r['strat_idx'],
            'markers' => json_decode($r['markers'], true) ?: new stdClass(),
            'partners' => json_decode($r['partners'], true) ?: [''],
            'g' => (bool)$r['g'], 'd' => (bool)$r['d'], 'si' => (bool)$r['si'], 'c' => (bool)$r['c']];
        if ($last === null || $r['updated_at'] > $last) $last = $r['updated_at'];
    }
    out(['items' => $items, 'updated_at' => $last]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(['error' => 'Metode tidak didukung'], 405);
if (!csrf_ok($_SERVER['HTTP_X_CSRF'] ?? null)) out(['error' => 'Sesi kedaluwarsa. Muat ulang halaman.'], 403);

$body = json_decode(file_get_contents('php://input') ?: '', true);
if (!is_array($body) || ($body['action'] ?? '') !== 'save') out(['error' => 'Permintaan tidak valid'], 400);
$th = allowed_theme($u, (string)($body['theme'] ?? ''));
if (!$th) out(['error' => 'Tema tidak tersedia untuk akun ini'], 403);
$in = $body['items'] ?? null;
if (!is_array($in) || count($in) > 12) out(['error' => 'Data tidak valid'], 400);

$nSub = count($data['SUBS']); $nSt = count($data['STRATEGIES']);
$clean = []; $seen = [];
foreach ($in as $it) {
    if (!is_array($it)) out(['error' => 'Data tidak valid'], 400);
    $sub = $it['sub'] ?? null; $st = $it['st'] ?? null;
    if (!is_int($sub) || !is_int($st) || $sub < 0 || $sub >= $nSub || $st < 0 || $st >= $nSt) out(['error' => 'Sub-kegiatan atau strategi tidak valid'], 400);
    if (isset($seen["$sub|$st"])) continue;
    $seen["$sub|$st"] = true;
    $markers = [];
    foreach ((is_array($it['markers'] ?? null) ? $it['markers'] : []) as $k => $v) {
        if (!$v || !preg_match('/^([a-z0-9]+)\|(\d+)$/', (string)$k, $m)) continue;
        if (isset($data['GROUPS'][$m[1]]['items'][(int)$m[2]])) $markers[$k] = true;
    }
    $partners = [];
    foreach (array_slice(is_array($it['partners'] ?? null) ? $it['partners'] : [], 0, 20) as $p) {
        $partners[] = mb_substr(trim(preg_replace('/\s+/u', ' ', (string)$p)), 0, 120);
    }
    if (!$partners) $partners = [''];
    $clean[] = [$sub, $st, json_encode($markers ?: new stdClass()), json_encode($partners, JSON_UNESCAPED_UNICODE),
        !empty($it['g']) ? 1 : 0, !empty($it['d']) ? 1 : 0, !empty($it['si']) ? 1 : 0, !empty($it['c']) ? 1 : 0];
}

$pdo = db(); $now = date('Y-m-d H:i:s');
try {
    $pdo->beginTransaction();
    $pdo->prepare('DELETE FROM awp_items WHERE theme_id = ?')->execute([$th['id']]);
    $ins = $pdo->prepare('INSERT INTO awp_items (theme_id, sub_idx, strat_idx, markers, partners, g, d, si, c, updated_by, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    foreach ($clean as $r) $ins->execute([$th['id'], $r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6], $r[7], $u['id'], $now]);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    out(['error' => 'Gagal menyimpan ke database'], 500);
}
out(['ok' => true, 'saved_at' => $now, 'count' => count($clean)]);
