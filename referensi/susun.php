<?php
declare(strict_types=1);
require __DIR__ . '/lib.php';
$u = require_login();
$themes = editable_themes($u);
page_head('Susun AWP', 'susun.php');
$boot = [
    'data' => sed_data(),
    'themes' => array_column($themes, 'id'),
    'csrf' => csrf_token(),
    'fixed' => $u['role'] !== 'admin',
];
?>
<header>
  <h1>Susun AWP</h1>
  <p class="lead">Pilih strategi untuk tiap sub-kegiatan. Setiap kombinasi menjadi satu baris pada tabel AWP. Isian tersimpan otomatis ke database dan tampil di menu AWP SED.</p>
</header>
<main>
<?php if (!$themes): ?>
  <p class="alert err">Akun Anda belum dihubungkan ke tema. Minta admin mengatur tema Anda di menu Pengguna.</p>
<?php else: ?>
  <section class="filters" aria-label="Tema">
    <div class="field">
      <label class="lbl" for="theme">1. Tema</label>
      <select id="theme"></select>
    </div>
    <div class="hint themehint" id="themeHint">Setiap tema mengerjakan ketiga sub-kegiatan di bawah.</div>
  </section>

  <section aria-label="Sub-kegiatan dan strategi">
    <div class="stephead">
      <span class="lbl">2. Sub-kegiatan dan strategi</span>
      <span class="progress" id="progress" aria-live="polite"></span>
    </div>
    <div class="cards" id="cards"></div>
  </section>

  <div class="toolbar">
    <button class="btn" id="btnCopy" type="button">Salin tabel (tema ini)</button>
    <button class="btn danger" id="btnReset" type="button">Kosongkan tema ini</button>
    <span class="status" id="status" role="status"></span>
  </div>

  <div class="tablewrap">
    <table id="tbl">
      <colgroup>
        <col class="c-name"><col class="c-desc"><col class="c-mk"><col class="c-par">
        <col style="width:54px"><col style="width:54px"><col style="width:54px"><col style="width:54px">
      </colgroup>
      <thead>
        <tr>
          <th>Activity Name</th>
          <th>Activity Description</th>
          <th>EOPOs, IOs, and Markers <small>(including indicators)</small></th>
          <th>External Partners</th>
          <th class="flag" title="Gender Equality">G</th>
          <th class="flag" title="Disability">D</th>
          <th class="flag" title="Social Inclusion">SI</th>
          <th class="flag" title="Climate Change">C</th>
        </tr>
      </thead>
      <tbody id="tbody"></tbody>
    </table>
  </div>
  <p class="note">G = Gender Equality, D = Disability, SI = Social Inclusion, C = Climate Change. Tanda cek berarti poin tersebut di-mainstream dalam kegiatan.</p>
  <script>window.SED = <?= json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
  <script src="assets/susun.js"></script>
<?php endif; ?>
</main>
<?php page_foot();
