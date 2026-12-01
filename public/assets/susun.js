"use strict";
/* Susun AWP (Format AWP 1 Des 2026): satu tabel per tema, satu baris per kategori kegiatan.
   Di dalam baris: strategi (dibatasi per kategori), sub-kegiatan, EOPO dan IO, progress markers, mitra, dan M/T.
   Pilihan yang tidak dipilih tampil samar. Semua acuan memakai id dari database. */
(function () {
const A = SED.acuan;
const STRAT = A.strategi, EOPO = A.eopo, KAT = A.kategori, THEMES = A.tema;
const MT = [["g", "Gender Equality"], ["d", "Disability"], ["si", "Social Inclusion"], ["cc", "Climate Change"]];
const CSRF = document.querySelector('meta[name="csrf-token"]').content;
const $ = (id) => document.getElementById(id);
const esc = (s) => String(s == null ? "" : s).replace(/[&<>"']/g, ch => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[ch]));
const fill = (txt, th) => String(txt || "").split("[tema]").join(th.frasa);
let mitraSaran = A.mitra.slice();

let theme = THEMES.length ? THEMES[0].id : null;
let rows = {};               // kategoriId -> {strategi:{id:true}, eopo:{}, markers:{}, mitra:[], sub:[{id,k,nama}], g,d,si,cc}
let loaded = false, pending = false, saving = false, timer = null, seq = 0;

const themeObj = () => THEMES.find(t => t.id === theme) || null;
const blank = () => ({ strategi: {}, eopo: {}, markers: {}, mitra: [""], sub: [], g: null, d: null, si: null, cc: null });
const ids = (o) => Object.keys(o).filter(k => o[k]).map(Number);
const belum = () => KAT.filter(k => !ids(rows[k.id].strategi).length);

/* ---------- status dan simpan ---------- */
function setStatus(msg, cls) { const el = $("status"); el.textContent = msg; el.className = "status " + (cls || ""); }
function flash(msg) { setStatus(msg); clearTimeout(flash._t); flash._t = setTimeout(() => setStatus(pending ? "Menyimpan…" : ""), 3000); }
function scheduleSave() {
  if (!loaded) return;
  pending = true; setStatus("Menyimpan…"); renderProgress();
  clearTimeout(timer); timer = setTimeout(doSave, 700);
}
async function doSave() {
  clearTimeout(timer);
  if (saving) { timer = setTimeout(doSave, 300); return true; }
  if (!pending) return true;
  saving = true; pending = false;
  const payload = { baris: KAT.map(k => { const r = rows[k.id]; return {
    kategori: k.id, strategi: ids(r.strategi), eopo: ids(r.eopo), markers: ids(r.markers), mitra: r.mitra,
    sub: r.sub.map(s => ({ id: s.id, k: s.id ? null : s.k, nama: s.nama, tipe: s.tipe || null, status: s.status || null, rencana: s.rencana || null, realisasi: s.realisasi || null })), g: r.g, d: r.d, si: r.si, cc: r.cc,
  }; }) };
  try {
    const r = await fetch(SED.url + "/" + theme, { method: "POST", headers: { "Content-Type": "application/json", "Accept": "application/json", "X-CSRF-TOKEN": CSRF }, body: JSON.stringify(payload), credentials: "same-origin" });
    const j = await r.json().catch(() => ({}));
    if (r.status === 401 || r.status === 419) throw new Error("sesi berakhir, muat ulang halaman dan masuk lagi");
    if (!r.ok) throw new Error(j.error || j.message || "gagal menyimpan");
    const baru = j.sub_baru || {};
    KAT.forEach(k => rows[k.id].sub.forEach(s => { if (!s.id && baru[s.k]) s.id = baru[s.k]; }));
    payload.baris.forEach(b => b.mitra.forEach(m => { m = m.trim(); if (m && !mitraSaran.some(x => x.toLowerCase() === m.toLowerCase())) mitraSaran.push(m); }));
    renderSaran();
    if (!pending) setStatus("Tersimpan " + new Date().toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit" }), "ok");
    return true;
  } catch (e) {
    pending = true; setStatus("Belum tersimpan: " + e.message + ". Mencoba lagi…", "err");
    timer = setTimeout(doSave, 4000); return false;
  } finally { saving = false; renderProgress(); }
}
window.addEventListener("beforeunload", (e) => { if (pending || saving) { e.preventDefault(); e.returnValue = ""; } });

async function loadTheme() {
  loaded = false; rows = {}; KAT.forEach(k => { rows[k.id] = blank(); });
  renderAll();
  if (!theme) return;
  try {
    const r = await fetch(SED.url + "/" + theme, { headers: { "Accept": "application/json" }, credentials: "same-origin" });
    const j = await r.json();
    if (!r.ok) throw new Error(j.error || j.message || "gagal memuat");
    (j.baris || []).forEach(b => {
      if (!rows[b.kategori]) return;
      const set = (arr) => { const o = {}; (arr || []).forEach(id => { o[id] = true; }); return o; };
      rows[b.kategori] = { strategi: set(b.strategi), eopo: set(b.eopo), markers: set(b.markers),
        mitra: (b.mitra && b.mitra.length) ? b.mitra : [""],
        sub: (b.sub || []).map(s => ({ id: s.id, k: null, nama: s.nama, tipe: s.tipe, status: s.status, rencana: s.rencana, realisasi: s.realisasi })),
        g: b.g, d: b.d, si: b.si, cc: b.cc };
    });
    loaded = true; setStatus(j.diubah_pada ? "Dimuat dari database" : "Belum ada isian untuk tema ini");
  } catch (e) { setStatus("Gagal memuat: " + e.message, "err"); }
  renderAll();
}

/* ---------- render ---------- */
function renderTheme() {
  const sel = $("theme"); if (!sel) return; // spesialis: tema tampil sebagai judul, bukan pilihan
  sel.innerHTML = THEMES.map(t => `<option value="${t.id}">${esc(t.label)}</option>`).join("");
  sel.value = theme;
}
function renderSaran() { $("dl-mitra").innerHTML = mitraSaran.map(m => `<option value="${esc(m)}">`).join(""); }
function renderProgress() {
  const pg = $("progress");
  if (!loaded) { pg.textContent = ""; pg.className = "progress"; return; }
  const n = KAT.length - belum().length;
  pg.textContent = n === KAT.length ? `Ketiga kegiatan sudah memiliki strategi` : `${n} dari ${KAT.length} kegiatan sudah memiliki strategi`;
  pg.className = "progress" + (n === KAT.length ? " done" : "");
}
/* Satu pilihan bercentang: samar bila tidak dipilih. */
function opsi(kind, kat, id, checked, html, extra) {
  /* EOPO/IO dan marker tetap tanda cek (masukan #14); pilihan lain tampil sebagai on/off. */
  const box = kind === "eopo" || kind === "marker" ? "keep-box" : "";
  return `<label class="opsi${checked ? " on" : ""}${extra ? " " + extra : ""}"><input type="checkbox" class="${box}" data-kind="${kind}" data-kat="${kat}" data-id="${id}" ${checked ? "checked" : ""}><span>${html}</span></label>`;
}
function cellName(k, i, r, th) {
  const boleh = STRAT.filter(s => k.strategi.includes(s.id) || r.strategi[s.id]);
  return `<div class="wpname">${i + 1}. ${esc(fill(k.nama_kegiatan, th))}</div>` +
    `<div class="sublbl">Strategi:</div><div class="opsi-daftar baris">` +
    boleh.map(s => opsi("strategi", k.id, s.id, !!r.strategi[s.id], esc(s.label))).join("") + `</div>` +
    (ids(r.strategi).length ? "" : `<div class="peringatan">Pilih minimal satu strategi.</div>`);
}
/* Rincian sub-kegiatan: tersembunyi sampai dibuka, supaya isian kasar (hanya nama) tetap ringkas. */
const BULAN = SED.sub.bulan.map(b => [b.nilai, b.label]);
const NAMA_TIPE = SED.sub.tipe, NAMA_STATUS = SED.sub.status;
const LABEL_BULAN = Object.fromEntries(BULAN);
function pilihSub(kat, i, f, label, opts, cur, ph) {
  return `<label class="rinc"><span>${esc(label)}</span><select data-kind="subf" data-kat="${kat}" data-idx="${i}" data-f="${f}" aria-label="${esc(label)} sub-kegiatan ${i + 1}">` +
    `<option value="">${ph}</option>` + opts.map(([v, l]) => `<option value="${esc(v)}"${cur === v ? " selected" : ""}>${esc(l)}</option>`).join("") + `</select></label>`;
}
function ringkasSub(s) {
  const bagian = [];
  if (s.tipe) bagian.push(NAMA_TIPE[s.tipe]);
  if (s.status) bagian.push(NAMA_STATUS[s.status]);
  if (s.rencana) bagian.push("rencana " + LABEL_BULAN[s.rencana]);
  if (s.realisasi) bagian.push("realisasi " + LABEL_BULAN[s.realisasi]);
  return bagian.length ? bagian.join(" · ") : "belum dirinci";
}
function cellDesc(k, r, th) {
  const subs = r.sub.map((s, i) =>
    `<div class="partner"><input type="text" maxlength="255" placeholder="Nama sub-kegiatan" aria-label="Sub-kegiatan ${i + 1}" data-kind="sub" data-kat="${k.id}" data-idx="${i}" value="${esc(s.nama)}">` +
    `<button type="button" data-act="delsub" data-kat="${k.id}" data-idx="${i}" aria-label="Hapus sub-kegiatan ${i + 1}">×</button></div>` +
    `<details class="rincian"><summary>Rincian: ${esc(ringkasSub(s))}</summary>` +
    pilihSub(k.id, i, "tipe", "Tipe", Object.entries(NAMA_TIPE), s.tipe, "–") +
    pilihSub(k.id, i, "status", "Status", Object.entries(NAMA_STATUS), s.status, "–") +
    pilihSub(k.id, i, "rencana", "Bulan rencana", BULAN, s.rencana, "–") +
    pilihSub(k.id, i, "realisasi", "Bulan realisasi", BULAN, s.realisasi, "–") + `</details>`).join("");
  return `<p class="desk">${esc(fill(k.deskripsi, th))}</p>` +
    `<div class="sublbl">Hasil yang diharapkan:</div><p class="desk">${esc(fill(k.hasil, th))}</p>` +
    `<div class="sublbl">Daftar Sub-Kegiatan:</div>${subs}` +
    `<button type="button" class="addp" data-act="addsub" data-kat="${k.id}">+ Tambah sub-kegiatan</button>`;
}
function cellMarker(k, r, th) {
  const eopo = EOPO.map(e => opsi("eopo", k.id, e.id, !!r.eopo[e.id], `<b>${esc(e.kode)}</b> ${esc(e.label)}`)).join("");
  const grup = th.grup.length ? th.grup.map(g => `<div class="grp-judul">${esc(g.judul)}</div>` + g.marker.map(m =>
    opsi("marker", k.id, m.id, !!r.markers[m.id], `${m.periode ? `<b>${esc(m.periode)}:</b> ` : ""}${esc(m.teks)}`, "mk")).join("")).join("")
    : '<div class="hint">Belum ada marker yang dipetakan untuk tema ini. Hubungi Amat.</div>';
  return `<div class="sublbl">EOPO &amp; IO</div><div class="opsi-daftar kolom">${eopo}</div>` +
    `<div class="sublbl">Progress Markers</div>${grup}`;
}
function cellMitra(k, r) {
  return r.mitra.map((p, i) =>
    `<div class="partner"><input type="text" maxlength="120" list="dl-mitra" placeholder="Nama mitra" aria-label="Mitra ${i + 1}" data-kind="mitra" data-kat="${k.id}" data-idx="${i}" value="${esc(p)}">` +
    `<button type="button" data-act="delp" data-kat="${k.id}" data-idx="${i}" aria-label="Hapus mitra ${i + 1}">×</button></div>`).join("") +
    `<button type="button" class="addp" data-act="addp" data-kat="${k.id}">+ Tambah mitra</button>`;
}
function cellMt(k, r, f, label) {
  return `<td class="flag"><select data-kind="mt" data-kat="${k.id}" data-f="${f}" aria-label="${label}" class="mt${r[f] ? " on" : ""}">` +
    `<option value="">–</option><option value="M" ${r[f] === "M" ? "selected" : ""}>M</option><option value="T" ${r[f] === "T" ? "selected" : ""}>T</option></select></td>`;
}
function renderTable(focusSel) {
  const th = themeObj(), tb = $("tbody");
  $("judulAwp").textContent = th ? `AWP: ${th.judul_awp || th.label}, SED` : "";
  if (!th || !loaded) { tb.innerHTML = '<tr><td colspan="8" class="empty">Memuat…</td></tr>'; $("btnCopy").disabled = true; $("btnReset").disabled = true; return; }
  $("btnCopy").disabled = false; $("btnReset").disabled = false;
  tb.innerHTML = KAT.map((k, i) => {
    const r = rows[k.id];
    return `<tr class="${ids(r.strategi).length ? "" : "belum"}"><td>${cellName(k, i, r, th)}</td><td>${cellDesc(k, r, th)}</td>` +
      `<td>${cellMarker(k, r, th)}</td><td>${cellMitra(k, r)}</td>` + MT.map(([f, l]) => cellMt(k, r, f, l)).join("") + `</tr>`;
  }).join("");
  if (focusSel) { const el = tb.querySelector(focusSel); if (el) el.focus(); }
}
function renderAll() { renderTheme(); renderSaran(); renderProgress(); renderTable(); }

/* ---------- events ---------- */
if ($("theme")) $("theme").addEventListener("change", async (e) => {
  const next = Number(e.target.value);
  if (pending || saving) { await doSave(); }
  theme = next; loadTheme();
});
$("tbody").addEventListener("change", (e) => {
  const t = e.target; if (!t.dataset || !t.dataset.kind) return;
  const r = rows[t.dataset.kat]; if (!r) return;
  const kind = t.dataset.kind;
  if (kind === "strategi" || kind === "eopo" || kind === "marker") {
    const box = kind === "marker" ? r.markers : r[kind];
    if (t.checked) box[t.dataset.id] = true; else delete box[t.dataset.id];
    t.closest(".opsi").classList.toggle("on", t.checked);
    if (kind === "strategi") {
      t.closest("tr").classList.toggle("belum", !ids(r.strategi).length);
      const cell = t.closest("td"), w = cell.querySelector(".peringatan");
      if (ids(r.strategi).length && w) w.remove();
      if (!ids(r.strategi).length && !w) cell.insertAdjacentHTML("beforeend", `<div class="peringatan">Pilih minimal satu strategi.</div>`);
    }
  } else if (kind === "mt") {
    r[t.dataset.f] = t.value || null; t.classList.toggle("on", !!t.value);
  } else if (kind === "subf") {
    const s = r.sub[Number(t.dataset.idx)]; if (!s) return;
    s[t.dataset.f] = t.value || null;
    t.closest("details").querySelector("summary").textContent = "Rincian: " + ringkasSub(s);
  } else return;
  scheduleSave();
});
$("tbody").addEventListener("input", (e) => {
  const t = e.target; if (!t.dataset) return;
  const r = rows[t.dataset.kat]; if (!r) return;
  if (t.dataset.kind === "mitra") r.mitra[Number(t.dataset.idx)] = t.value;
  else if (t.dataset.kind === "sub") r.sub[Number(t.dataset.idx)].nama = t.value;
  else return;
  scheduleSave();
});
$("tbody").addEventListener("click", (e) => {
  const b = e.target.closest("button[data-act]"); if (!b) return;
  const kat = b.dataset.kat, r = rows[kat]; if (!r) return;
  const idx = Number(b.dataset.idx);
  if (b.dataset.act === "addp") { r.mitra.push(""); scheduleSave(); renderTable(`input[data-kind="mitra"][data-kat="${kat}"][data-idx="${r.mitra.length - 1}"]`); }
  else if (b.dataset.act === "delp") { r.mitra.splice(idx, 1); if (!r.mitra.length) r.mitra.push(""); scheduleSave(); renderTable(); }
  else if (b.dataset.act === "addsub") { r.sub.push({ id: null, k: "s" + (++seq) + "-" + Date.now(), nama: "", tipe: null, status: null, rencana: null, realisasi: null }); scheduleSave(); renderTable(`input[data-kind="sub"][data-kat="${kat}"][data-idx="${r.sub.length - 1}"]`); }
  else if (b.dataset.act === "delsub") { r.sub.splice(idx, 1); scheduleSave(); renderTable(); }
});

/* ---------- salin tabel (hanya yang dipilih, seperti AWP SED) ---------- */
function rowsFor(th) {
  return KAT.map((k, i) => {
    const r = rows[k.id], grup = [];
    th.grup.forEach(g => { const m = g.marker.filter(x => r.markers[x.id]); if (m.length) grup.push({ judul: g.judul, marker: m }); });
    return {
      nama: `${i + 1}. ${fill(k.nama_kegiatan, th)}`, strategi: STRAT.filter(s => r.strategi[s.id]).map(s => s.label),
      desk: fill(k.deskripsi, th), hasil: fill(k.hasil, th), sub: r.sub.map(s => s.nama.trim()).filter(Boolean),
      eopo: EOPO.filter(e => r.eopo[e.id]).map(e => `${e.kode} ${e.label}`), grup,
      mitra: r.mitra.map(p => p.trim()).filter(Boolean), mt: MT.map(([f]) => r[f] || ""),
    };
  });
}
function tableHtml(th) {
  const td = (t, extra) => `<td style="border:1px solid #000;padding:4px;vertical-align:top${extra || ""}">${t}</td>`;
  const hd = (t, attr) => `<th ${attr || ""} style="border:1px solid #000;padding:4px;background:#d9d9d9">${t}</th>`;
  let h = `<p><b>${esc(`AWP: ${th.judul_awp || th.label}, SED`)}</b></p><table style="border-collapse:collapse;font-family:Arial;font-size:10pt"><thead><tr>` +
    hd("Activity Name", 'rowspan="2"') + hd("Activity Description", 'rowspan="2"') + hd("EOPOs, IOs, and Markers", 'rowspan="2"') + hd("External Partners", 'rowspan="2"') +
    hd("Mainstreaming or Targeting", 'colspan="4"') + "</tr><tr>" + ["G", "D", "SI", "CC"].map(x => hd(x)).join("") + "</tr></thead><tbody>";
  rowsFor(th).forEach(r => {
    const list = (a) => a.map(esc).join("<br>");
    h += "<tr>" +
      td(`<b>${esc(r.nama)}</b><br><br>Strategi:<br>${list(r.strategi)}`) +
      td(`${esc(r.desk)}<br><br><b>Hasil yang diharapkan:</b><br>${esc(r.hasil)}<br><br><b>Daftar Sub-Kegiatan:</b><br>${list(r.sub)}`) +
      td(`<b>EOPO &amp; IO</b><br>${list(r.eopo)}<br><br><b>Progress Markers</b><br>` +
        r.grup.map(g => `<u>${esc(g.judul)}</u><br>` + g.marker.map(m => esc((m.periode ? m.periode + ": " : "") + m.teks)).join("<br>")).join("<br>")) +
      td(list(r.mitra)) + r.mt.map(v => td(esc(v), ";text-align:center")).join("") + "</tr>";
  });
  return h + "</tbody></table>";
}
function tableText(th) {
  const one = (s) => s.replace(/\s+/g, " ");
  return ["Activity Name\tStrategi\tActivity Description\tHasil yang diharapkan\tDaftar Sub-Kegiatan\tEOPO & IO\tProgress Markers\tExternal Partners\tG\tD\tSI\tCC"].concat(
    rowsFor(th).map(r => [r.nama, r.strategi.join("; "), r.desk, r.hasil, r.sub.join("; "), r.eopo.join("; "),
      r.grup.map(g => g.judul + ": " + g.marker.map(m => (m.periode ? m.periode + ": " : "") + m.teks).join(" | ")).join(" || "),
      r.mitra.join("; ")].concat(r.mt).map(one).join("\t"))).join("\n");
}
$("btnCopy").addEventListener("click", async () => {
  const th = themeObj(); if (!th) return;
  const html = tableHtml(th), miss = belum().length, warn = miss ? ` Catatan: ${miss} kegiatan belum punya strategi.` : "";
  try {
    if (navigator.clipboard && window.ClipboardItem) {
      await navigator.clipboard.write([new ClipboardItem({ "text/html": new Blob([html], { type: "text/html" }), "text/plain": new Blob([tableText(th)], { type: "text/plain" }) })]);
      flash("Tabel tersalin. Tempel di Word atau Excel." + warn); return;
    }
    throw new Error("clipboard api tidak tersedia");
  } catch (err) {
    const holder = document.createElement("div");
    holder.contentEditable = "true"; holder.style.position = "fixed"; holder.style.left = "-9999px"; holder.innerHTML = html; document.body.appendChild(holder);
    const range = document.createRange(); range.selectNodeContents(holder);
    const sel = window.getSelection(); sel.removeAllRanges(); sel.addRange(range);
    let ok = false; try { ok = document.execCommand("copy"); } catch (e2) { ok = false; }
    sel.removeAllRanges(); document.body.removeChild(holder);
    flash(ok ? "Tabel tersalin. Tempel di Word atau Excel." + warn : "Salin gagal. Pakai menu AWP SED untuk CSV.");
  }
});
let resetArmed = false;
$("btnReset").addEventListener("click", () => {
  const btn = $("btnReset"), lbl = btn.querySelector("span");
  if (!resetArmed) { resetArmed = true; lbl.textContent = "Klik lagi untuk mengosongkan"; setTimeout(() => { resetArmed = false; lbl.textContent = "Kosongkan tema ini"; }, 3000); return; }
  resetArmed = false; lbl.textContent = "Kosongkan tema ini";
  KAT.forEach(k => { rows[k.id] = blank(); }); scheduleSave(); renderAll(); flash("Tema ini dikosongkan.");
});

renderAll(); loadTheme();
})();
