<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
$u = require_login();
$data = sed_data();
$S = $data['STRATEGIES']; $SUBS = $data['SUBS']; $G = $data['GROUPS'];

// semua isian, dikelompokkan per tema
$byTheme = []; $upd = [];
foreach (db()->query('SELECT a.*, u.nama AS by_name FROM awp_items a LEFT JOIN users u ON u.id = a.updated_by ORDER BY a.theme_id, a.sub_idx, a.strat_idx')->fetchAll() as $r) {
    $byTheme[$r['theme_id']][] = $r;
    if (!isset($upd[$r['theme_id']]) || $r['updated_at'] > $upd[$r['theme_id']]['at']) $upd[$r['theme_id']] = ['at' => $r['updated_at'], 'by' => $r['by_name']];
}
$pics = [];
foreach (db()->query("SELECT nama, theme_id FROM users WHERE active = 1 AND theme_id IS NOT NULL ORDER BY nama")->fetchAll() as $r) $pics[$r['theme_id']][] = $r['nama'];

function marks_of(array $r, array $G): array {
    $out = [];
    foreach (array_keys(json_decode($r['markers'], true) ?: []) as $id) {
        [$gid, $i] = explode('|', $id) + [null, null];
        if (isset($G[$gid]['items'][(int)$i])) $out[] = [$G[$gid]['title'], $G[$gid]['items'][(int)$i][0], $G[$gid]['items'][(int)$i][1]];
    }
    return $out;
}
function partners_of(array $r): array { return array_values(array_filter(array_map('trim', json_decode($r['partners'], true) ?: []))); }

if (($_GET['format'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="AWP_SED.csv"');
    $f = fopen('php://output', 'w'); fwrite($f, "\xEF\xBB\xBF");
    fputcsv($f, ['Tema', 'Activity Name', 'Activity Description', 'EOPOs, IOs, and Markers', 'External Partners', 'G', 'D', 'SI', 'C']);
    foreach ($data['THEMES'] as $th) foreach ($byTheme[$th['id']] ?? [] as $r) {
        fputcsv($f, [$th['label'], $th['workplan'], $S[$r['strat_idx']] . ': ' . fill_tema($SUBS[$r['sub_idx']]['text'], $th),
            implode(' | ', array_map(fn($m) => "$m[0] – $m[1]: $m[2]", marks_of($r, $G))), implode('; ', partners_of($r)),
            $r['g'] ? '✓' : '', $r['d'] ? '✓' : '', $r['si'] ? '✓' : '', $r['c'] ? '✓' : '']);
    }
    exit;
}

page_head('AWP SED', 'awp.php');
?>
<header>
  <h1>AWP Unit SED</h1>
  <p class="lead">Gabungan AWP yang disusun spesialis, berurutan: Kepemimpinan, Karakter, Literasi, Numerasi. Halaman ini hanya untuk dibaca.</p>
</header>
<main class="ro">
  <div class="toolbar noprint">
    <a class="btn" href="awp.php?format=csv">Unduh CSV</a>
    <button class="btn" type="button" onclick="window.print()">Cetak</button>
  </div>
<?php foreach ($data['THEMES'] as $th):
    $rows = $byTheme[$th['id']] ?? [];
    $bySub = [];
    foreach ($rows as $r) $bySub[(int)$r['sub_idx']][] = $r;
    $miss = array_values(array_diff(array_keys($SUBS), array_keys($bySub)));
    $total = 0; foreach ($SUBS as $si => $_) $total += max(1, count($bySub[$si] ?? []));
    $first = true;
?>
  <section class="themeblock">
    <h2><?= h($th['label']) ?></h2>
    <div class="meta">
      PIC: <?= h(isset($pics[$th['id']]) ? implode(', ', $pics[$th['id']]) : 'belum ditetapkan') ?>
      <?php if (isset($upd[$th['id']])): ?> · Diperbarui <?= h(date('d/m/Y H:i', strtotime($upd[$th['id']]['at']))) ?> oleh <?= h($upd[$th['id']]['by'] ?? '-') ?><?php endif; ?>
      <?php if (!$rows): ?> · <b>Belum ada isian</b><?php elseif ($miss): ?> · <b><?= count($miss) ?> sub-kegiatan belum punya strategi</b><?php endif; ?>
    </div>
    <div class="tablewrap">
    <table class="plain">
      <thead><tr><th style="width:15%">Activity Name</th><th style="width:27%">Activity Description</th><th>EOPOs, IOs, and Markers</th><th style="width:15%">External Partners</th><th>G</th><th>D</th><th>SI</th><th>C</th></tr></thead>
      <tbody>
<?php foreach ($SUBS as $si => $s):
        $list = $bySub[$si] ?? [];
        if (!$list) { ?>
        <tr class="ph"><?php if ($first) { $first = false; ?><td rowspan="<?= $total ?>"><div class="wpname"><?= h($th['workplan']) ?></div></td><?php } ?>
          <td colspan="7"><b><?= h($s['area']) ?></b>: <?= h(fill_tema($s['text'], $th)) ?><br>Belum disusun.</td></tr>
<?php   continue; }
        foreach ($list as $r): ?>
        <tr><?php if ($first) { $first = false; ?><td rowspan="<?= $total ?>"><div class="wpname"><?= h($th['workplan']) ?></div></td><?php } ?>
          <td><span class="tag"><?= h($S[$r['strat_idx']]) ?></span> <?= h(fill_tema($s['text'], $th)) ?></td>
          <td><?php foreach (marks_of($r, $G) as $m): ?><p class="mkline"><b><?= h($m[0]) ?> – <?= h($m[1]) ?></b> <?= h($m[2]) ?></p><?php endforeach; ?></td>
          <td><?= implode('<br>', array_map('h', partners_of($r))) ?></td>
          <td class="flagc"><?= $r['g'] ? '✓' : '' ?></td><td class="flagc"><?= $r['d'] ? '✓' : '' ?></td><td class="flagc"><?= $r['si'] ? '✓' : '' ?></td><td class="flagc"><?= $r['c'] ? '✓' : '' ?></td>
        </tr>
<?php   endforeach;
      endforeach; ?>
      </tbody>
    </table>
    </div>
  </section>
<?php endforeach; ?>
</main>
<?php page_foot();
