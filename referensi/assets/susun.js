"use strict";
(function () {
const { STRATEGIES, SUBS, GROUPS, THEMES } = SED.data;
const $ = (id) => document.getElementById(id);
const esc = (s) => String(s).replace(/[&<>"']/g, ch => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[ch]));
const fill = (txt, th) => txt.split("[tema]").join(th.tema);

let theme = SED.themes[0] || "";
let items = {};              // "sub|st" -> {markers, partners, g,d,si,c}
let loaded = false, pending = false, saving = false, timer = null;

const themeObj = () => THEMES.find(t => t.id === theme) || null;
const keyOf = (sub, st) => sub + "|" + st;
const blank = () => ({ markers: {}, partners: [""], g: false, d: false, si: false, c: false });
function activeCombos() {
  const out = [];
  SUBS.forEach((_, si) => STRATEGIES.forEach((_, st) => { const c = items[keyOf(si, st)]; if (c) out.push({ sub: si, st, c }); }));
  return out;
}
function missingSubs() { return SUBS.map((_, i) => i).filter(i => !STRATEGIES.some((_, st) => items[keyOf(i, st)])); }
function suggestedGroups(th, sub) { return sub === 0 ? ["io1"] : sub === 1 ? ["eco"] : th.practice; }

/* ---------- status dan simpan ---------- */
function setStatus(msg, cls) { const el = $("status"); el.textContent = msg; el.className = "status " + (cls || ""); }
function flash(msg) { setStatus(msg); clearTimeout(flash._t); flash._t = setTimeout(() => setStatus(pending ? "Menyimpan…" : ""), 3000); }
function scheduleSave() {
  if (!loaded) return;
  pending = true; setStatus("Menyimpan…");
  clearTimeout(timer); timer = setTimeout(doSave, 700);
}
async function doSave() {
  clearTimeout(timer);
  if (saving) { timer = setTimeout(doSave, 300); return true; }
  if (!pending) return true;
  saving = true; pending = false;
  const payload = { action: "save", theme, items: activeCombos().map(x => ({ sub: x.sub, st: x.st, markers: x.c.markers, partners: x.c.partners, g: x.c.g, d: x.c.d, si: x.c.si, c: x.c.c })) };
  try {
    const r = await fetch("api.php", { method: "POST", headers: { "Content-Type": "application/json", "X-CSRF": SED.csrf }, body: JSON.stringify(payload), credentials: "same-origin" });
    const j = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(j.error || "Gagal menyimpan");
    if (!pending) setStatus("Tersimpan " + new Date().toLocaleTimeString("id-ID", { hour: "2-digit", minute: "2-digit" }), "ok");
    return true;
  } catch (e) {
    pending = true; setStatus("Belum tersimpan: " + e.message + ". Mencoba lagi…", "err");
    timer = setTimeout(doSave, 4000); return false;
  } finally { saving = false; }
}
window.addEventListener("beforeunload", (e) => { if (pending || saving) { e.preventDefault(); e.returnValue = ""; } });

async function loadTheme() {
  loaded = false; items = {};
  renderAll();
  if (!theme) return;
  try {
    const r = await fetch("api.php?action=load&theme=" + encodeURIComponent(theme), { credentials: "same-origin" });
    const j = await r.json();
    if (!r.ok) throw new Error(j.error || "Gagal memuat");
    (j.items || []).forEach(it => {
      items[keyOf(it.sub, it.st)] = { markers: Array.isArray(it.markers) ? {} : (it.markers || {}), partners: (it.partners && it.partners.length) ? it.partners : [""], g: !!it.g, d: !!it.d, si: !!it.si, c: !!it.c };
    });
    loaded = true; setStatus(j.updated_at ? "Dimuat dari database" : "Belum ada isian untuk tema ini");
  } catch (e) { setStatus("Gagal memuat: " + e.message, "err"); }
  renderAll();
}

/* ---------- render ---------- */
function renderTheme() {
  const sel = $("theme");
  sel.innerHTML = SED.themes.map(id => { const t = THEMES.find(x => x.id === id); return `<option value="${t.id}">${esc(t.label)}</option>`; }).join("");
  sel.value = theme; sel.disabled = SED.themes.length < 2;
  $("themeHint").textContent = SED.fixed ? "Tema Anda ditetapkan oleh admin. Setiap tema mengerjakan ketiga sub-kegiatan di bawah." : "Setiap tema mengerjakan ketiga sub-kegiatan di bawah.";
}
function renderCards() {
  const th = themeObj(), box = $("cards"), pg = $("progress");
  if (!th || !loaded) { box.innerHTML = '<div class="hint">Memuat…</div>'; pg.textContent = ""; pg.className = "progress"; return; }
  const miss = missingSubs(), done = SUBS.length - miss.length;
  pg.textContent = done === SUBS.length ? "Ketiga sub-kegiatan sudah memiliki strategi" : `${done} dari ${SUBS.length} sub-kegiatan sudah memiliki strategi`;
  pg.className = "progress" + (done === SUBS.length ? " done" : "");
  box.innerHTML = SUBS.map((s, i) => {
    const ok = !miss.includes(i);
    const chips = STRATEGIES.map((nm, st) => `<button type="button" class="chip" data-sub="${i}" data-st="${st}" aria-pressed="${!!items[keyOf(i, st)]}">${esc(nm)}</button>`).join("");
    return `<div class="card ${ok ? "ok" : "pending"}"><div class="ch"><h3>${esc(s.area)}</h3>` +
      `<span class="badge ${ok ? "ok" : "pending"}">${ok ? "Strategi dipilih" : "Pilih strategi"}</span></div>` +
      `<p>${esc(fill(s.text, th))}</p><span class="lbl">Strategi (boleh lebih dari satu)</span>` +
      `<div class="chips" role="group" aria-label="Strategi untuk ${esc(s.area)}">${chips}</div></div>`;
  }).join("");
}
function markersHtml(th, x) {
  const sug = suggestedGroups(th, x.sub);
  const mk = (gid) => {
    const g = GROUPS[gid];
    const anyChecked = g.items.some((_, i) => x.c.markers[gid + "|" + i]);
    const body = g.items.map((it, i) => {
      const id = gid + "|" + i;
      return `<label class="mk"><input type="checkbox" data-kind="marker" data-key="${x.sub}|${x.st}" data-mid="${id}" ${x.c.markers[id] ? "checked" : ""}><span><b>${esc(it[0])}</b> ${esc(it[1])}</span></label>`;
    }).join("");
    if (sug.includes(gid)) return `<div class="grp"><div class="gt">${esc(g.title)}<span class="sug">disarankan</span></div>${body}</div>`;
    return `<details class="grp" ${anyChecked ? "open" : ""}><summary>${esc(g.title)}</summary>${body}</details>`;
  };
  return th.groups.slice().sort((a, b) => (sug.includes(b) ? 1 : 0) - (sug.includes(a) ? 1 : 0)).map(mk).join("");
}
function partnersHtml(x) {
  const key = x.sub + "|" + x.st;
  return x.c.partners.map((p, i) =>
    `<div class="partner"><input type="text" maxlength="120" placeholder="Nama mitra" aria-label="Mitra ${i + 1}" data-kind="partner" data-key="${key}" data-idx="${i}" value="${esc(p)}">` +
    `<button type="button" data-act="delp" data-key="${key}" data-idx="${i}" aria-label="Hapus mitra ${i + 1}">×</button></div>`).join("") +
    `<button type="button" class="addp" data-act="addp" data-key="${key}">+ Tambah mitra</button>`;
}
function renderTable(focusSel) {
  const th = themeObj(), tb = $("tbody");
  if (!th || !loaded) { tb.innerHTML = '<tr><td colspan="8" class="empty">Memuat…</td></tr>'; $("btnCopy").disabled = true; $("btnReset").disabled = true; return; }
  $("btnCopy").disabled = false; $("btnReset").disabled = false;
  const rows = [];
  SUBS.forEach((s, si) => { const act = activeCombos().filter(x => x.sub === si); if (!act.length) rows.push({ ph: true, sub: si }); else act.forEach(x => rows.push(x)); });
  const nameCell = `<td rowspan="${rows.length}"><div class="wpname">${esc(th.workplan)}</div><div class="wpmeta">Tema: ${esc(th.label)}</div></td>`;
  tb.innerHTML = rows.map((x, i) => {
    const s = SUBS[x.sub];
    if (x.ph) return `<tr class="ph">${i === 0 ? nameCell : ""}<td colspan="7"><b>${esc(s.area)}</b>: ${esc(fill(s.text, th))}<br>Belum ada strategi. Pilih minimal satu strategi di kartu sub-kegiatan di atas.</td></tr>`;
    const key = x.sub + "|" + x.st;
    const flag = (f, label) => `<td class="flag"><input type="checkbox" data-kind="flag" data-flag="${f}" data-key="${key}" aria-label="${label}" ${x.c[f] ? "checked" : ""}></td>`;
    return `<tr>${i === 0 ? nameCell : ""}` +
      `<td><span class="tag">${esc(STRATEGIES[x.st])}</span> ${esc(fill(s.text, th))}<div class="outcome"><b>Hasil unit:</b> ${esc(fill(s.outcome, th))}</div></td>` +
      `<td>${markersHtml(th, x)}</td><td>${partnersHtml(x)}</td>` +
      flag("g", "Gender Equality") + flag("d", "Disability") + flag("si", "Social Inclusion") + flag("c", "Climate Change") + `</tr>`;
  }).join("");
  if (focusSel) { const el = tb.querySelector(focusSel); if (el) el.focus(); }
}
function renderAll() { renderTheme(); renderCards(); renderTable(); }

/* ---------- events ---------- */
$("theme").addEventListener("change", async (e) => {
  const next = e.target.value;
  if (pending || saving) { await doSave(); }
  theme = next; loadTheme();
});
$("cards").addEventListener("click", (e) => {
  const b = e.target.closest("button[data-st]"); if (!b || !loaded) return;
  const sub = Number(b.dataset.sub), st = Number(b.dataset.st), k = keyOf(sub, st);
  if (items[k]) delete items[k]; else items[k] = blank();
  scheduleSave(); renderCards(); renderTable();
  const again = $("cards").querySelector(`button[data-sub="${sub}"][data-st="${st}"]`); if (again) again.focus();
});
function comboFromKey(key) { return items[key] || null; }
$("tbody").addEventListener("change", (e) => {
  const t = e.target; if (!t.dataset || !t.dataset.kind) return;
  const c = comboFromKey(t.dataset.key); if (!c) return;
  if (t.dataset.kind === "marker") { if (t.checked) c.markers[t.dataset.mid] = true; else delete c.markers[t.dataset.mid]; }
  if (t.dataset.kind === "flag") c[t.dataset.flag] = t.checked;
  scheduleSave();
});
$("tbody").addEventListener("input", (e) => {
  const t = e.target; if (!t.dataset || t.dataset.kind !== "partner") return;
  const c = comboFromKey(t.dataset.key); if (!c) return;
  c.partners[Number(t.dataset.idx)] = t.value; scheduleSave();
});
$("tbody").addEventListener("click", (e) => {
  const b = e.target.closest("button[data-act]"); if (!b) return;
  const c = comboFromKey(b.dataset.key); if (!c) return;
  const key = b.dataset.key;
  if (b.dataset.act === "addp") { c.partners.push(""); scheduleSave(); renderTable(`input[data-kind="partner"][data-key="${key}"][data-idx="${c.partners.length - 1}"]`); }
  else if (b.dataset.act === "delp") { c.partners.splice(Number(b.dataset.idx), 1); if (!c.partners.length) c.partners.push(""); scheduleSave(); renderTable(); }
});

/* ---------- salin tabel ---------- */
function rowsFor(th) {
  return activeCombos().map(x => {
    const marks = [];
    Object.keys(x.c.markers).forEach(id => { const [gid, i] = id.split("|"); const g = GROUPS[gid]; if (g && g.items[i]) marks.push(`${g.title} – ${g.items[i][0]}: ${g.items[i][1]}`); });
    return { name: th.workplan, desc: `${STRATEGIES[x.st]}: ${fill(SUBS[x.sub].text, th)}`, marks, partners: x.c.partners.map(p => p.trim()).filter(Boolean), g: x.c.g, d: x.c.d, si: x.c.si, c: x.c.c };
  });
}
function tableHtml(th) {
  const rows = rowsFor(th); if (!rows.length) return "";
  const cell = (t) => `<td style="border:1px solid #000;padding:4px;vertical-align:top">${t}</td>`;
  let h = '<table style="border-collapse:collapse;font-family:Arial;font-size:10pt"><thead><tr>' +
    ["Activity Name", "Activity Description", "EOPOs, IOs, and Markers (including indicators)", "External Partners", "G", "D", "SI", "C"].map(t => `<th style="border:1px solid #000;padding:4px;background:#a3dbff">${t}</th>`).join("") + "</tr></thead><tbody>";
  rows.forEach((r, i) => {
    h += "<tr>" + (i === 0 ? `<td rowspan="${rows.length}" style="border:1px solid #000;padding:4px;vertical-align:top"><b>${esc(r.name)}</b></td>` : "") +
      cell(esc(r.desc)) + cell(r.marks.map(esc).join("<br><br>")) + cell(r.partners.map(esc).join("<br>")) + [r.g, r.d, r.si, r.c].map(v => cell(v ? "✓" : "")).join("") + "</tr>";
  });
  return h + "</tbody></table>";
}
function tableText(th) {
  const one = (s) => s.replace(/\s+/g, " ");
  return ["Activity Name\tActivity Description\tEOPOs, IOs, and Markers\tExternal Partners\tG\tD\tSI\tC"].concat(
    rowsFor(th).map(r => [r.name, r.desc, r.marks.join(" | "), r.partners.join("; "), r.g ? "✓" : "", r.d ? "✓" : "", r.si ? "✓" : "", r.c ? "✓" : ""].map(one).join("\t"))).join("\n");
}
$("btnCopy").addEventListener("click", async () => {
  const th = themeObj(); if (!th) return;
  const html = tableHtml(th);
  if (!html) { flash("Belum ada baris untuk disalin."); return; }
  const miss = missingSubs(), warn = miss.length ? ` Catatan: ${miss.length} sub-kegiatan belum punya strategi.` : "";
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
  const btn = $("btnReset");
  if (!resetArmed) { resetArmed = true; btn.textContent = "Klik lagi untuk mengosongkan"; setTimeout(() => { resetArmed = false; btn.textContent = "Kosongkan tema ini"; }, 3000); return; }
  resetArmed = false; btn.textContent = "Kosongkan tema ini";
  items = {}; scheduleSave(); renderAll(); flash("Tema ini dikosongkan.");
});

renderAll(); loadTheme();
})();
