"use strict";
/* Tombol "Beri masukan": pilih elemen di halaman atau tulis catatan bebas, lalu kirim ke POST /masukan.
   Tanpa paket pihak ketiga. Semua elemen buatan skrip ini berawalan "bm-". */
(function () {
  const CSRF = document.querySelector('meta[name="csrf-token"]').content;
  const JENIS = [["tampilan", "Tampilan"], ["proses", "Proses"], ["data", "Data"]];
  let mode = "tutup";          // tutup | pilih-cara | memilih | formulir
  let target = null;           // {selector, teks}
  let sorot = null;

  const el = (tag, attrs, html) => { const e = document.createElement(tag); Object.assign(e, attrs || {}); if (html != null) e.innerHTML = html; return e; };
  const esc = (s) => String(s).replace(/[&<>"']/g, ch => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[ch]));
  const milikKita = (n) => n && n.closest && n.closest("[data-bm]");

  const IKON = (d) => `<svg class="ikon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${d}</svg>`;
  const IK_PESAN = IKON('<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>');
  const IK_KIRIM = IKON('<path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/>');
  const tombol = el("button", { type: "button", className: "bm-tombol" }, IK_PESAN + " Beri masukan");
  tombol.dataset.bm = "1";
  const panel = el("div", { className: "bm-panel", hidden: true });
  panel.dataset.bm = "1";
  panel.setAttribute("role", "dialog"); panel.setAttribute("aria-label", "Beri masukan");
  const bilah = el("div", { className: "bm-bilah", hidden: true }, "Klik elemen yang ingin dikomentari. <b>Esc</b> untuk batal.");
  bilah.dataset.bm = "1";
  document.body.append(tombol, panel, bilah);

  /* ---------- selector dan teks elemen ---------- */
  function selectorUntuk(n) {
    const bagian = [];
    while (n && n.nodeType === 1 && n !== document.body) {
      if (n.id && !n.id.startsWith("bm-")) { bagian.unshift("#" + CSS.escape(n.id)); return bagian.join(" > "); }
      let s = n.tagName.toLowerCase();
      const p = n.parentElement;
      if (p) {
        const sama = Array.from(p.children).filter(c => c.tagName === n.tagName);
        if (sama.length > 1) s += `:nth-of-type(${sama.indexOf(n) + 1})`;
      }
      bagian.unshift(s);
      n = p;
    }
    return ["body"].concat(bagian).join(" > ");
  }
  function teksUntuk(n) {
    const lbl = n.closest("label");
    const t = (n.getAttribute("aria-label") || (lbl && lbl.innerText) || n.innerText || n.getAttribute("placeholder") || n.getAttribute("title") || "");
    return t.replace(/\s+/g, " ").trim().slice(0, 150);
  }

  /* ---------- mode memilih elemen ---------- */
  function mulaiMemilih() {
    mode = "memilih"; panel.hidden = true; bilah.hidden = false; tombol.hidden = true;
    document.documentElement.classList.add("bm-memilih");
  }
  function hentikanMemilih() {
    document.documentElement.classList.remove("bm-memilih");
    if (sorot) sorot.classList.remove("bm-sorot");
    sorot = null; bilah.hidden = true; tombol.hidden = false;
  }
  document.addEventListener("mouseover", (e) => {
    if (mode !== "memilih" || milikKita(e.target)) return;
    if (sorot) sorot.classList.remove("bm-sorot");
    sorot = e.target; sorot.classList.add("bm-sorot");
  }, true);
  // Selama memilih, klik tidak menjalankan tombol atau tautan aplikasi.
  ["pointerdown", "mousedown", "mouseup", "click"].forEach(ev => document.addEventListener(ev, (e) => {
    if (mode !== "memilih" || milikKita(e.target)) return;
    e.preventDefault(); e.stopPropagation();
    if (ev === "click") {
      target = { selector: selectorUntuk(e.target), teks: teksUntuk(e.target) };
      hentikanMemilih(); bukaFormulir();
    }
  }, true));
  document.addEventListener("keydown", (e) => {
    if (e.key !== "Escape") return;
    if (mode === "memilih") { hentikanMemilih(); tutup(); }
    else if (mode !== "tutup") tutup();
  });

  /* ---------- panel ---------- */
  function tutup() { mode = "tutup"; panel.hidden = true; target = null; tombol.focus(); }
  function bukaPilihCara() {
    mode = "pilih-cara"; target = null; panel.hidden = false;
    panel.innerHTML =
      `<div class="bm-kepala"><b>Beri masukan</b><button type="button" class="bm-x" data-aksi="tutup" aria-label="Tutup">×</button></div>` +
      `<p class="bm-ket">Tentang tampilan, proses, atau data di halaman ini.</p>` +
      `<div class="bm-cara"><button type="button" class="btn" data-aksi="pilih">Pilih elemen di halaman</button>` +
      `<button type="button" class="btn" data-aksi="bebas">Tulis catatan bebas</button></div>`;
    panel.querySelector('[data-aksi="pilih"]').focus();
  }
  function bukaFormulir() {
    mode = "formulir"; panel.hidden = false;
    const ttg = target
      ? `<p class="bm-ket">Elemen: <b>${esc(target.teks || "(tanpa teks)")}</b> <button type="button" class="bm-link" data-aksi="pilih">ganti</button></p>`
      : `<p class="bm-ket">Catatan bebas, tidak terikat elemen.</p>`;
    panel.innerHTML =
      `<div class="bm-kepala"><b>Beri masukan</b><button type="button" class="bm-x" data-aksi="tutup" aria-label="Tutup">×</button></div>` + ttg +
      `<form class="bm-form"><span class="lbl">Jenis</span><div class="chips" role="radiogroup" aria-label="Jenis masukan">` +
      JENIS.map(([v, l], i) => `<label class="bm-jenis"><input type="radio" name="jenis" value="${v}" ${i === 0 ? "checked" : ""}> ${l}</label>`).join("") +
      `</div><label class="lbl" for="bm-isi">Isi</label><textarea id="bm-isi" name="isi" rows="4" maxlength="2000" required></textarea>` +
      `<div class="bm-aksi"><button type="submit" class="btn primary">${IK_KIRIM} Kirim</button><span class="bm-status" role="status"></span></div></form>`;
    panel.querySelector("#bm-isi").focus();
  }
  async function kirim(form) {
    const st = form.querySelector(".bm-status"), btn = form.querySelector('button[type="submit"]');
    const isi = form.isi.value.trim();
    if (!isi) { st.textContent = "Tulis isi masukan dulu."; return; }
    const temaSel = document.getElementById("theme");
    const data = {
      jenis: form.jenis.value, isi, url: location.pathname + location.search,
      selector: target ? target.selector : null, teks_elemen: target ? target.teks : null,
      tema_id: temaSel && temaSel.value ? Number(temaSel.value) : null,
      layar: window.innerWidth + "x" + window.innerHeight,
    };
    btn.disabled = true; st.textContent = "Mengirim…";
    try {
      const r = await fetch(window.MASUKAN_URL, { method: "POST", credentials: "same-origin",
        headers: { "Content-Type": "application/json", "Accept": "application/json", "X-CSRF-TOKEN": CSRF }, body: JSON.stringify(data) });
      const j = await r.json().catch(() => ({}));
      if (r.status === 419 || r.status === 401) throw new Error("sesi berakhir, muat ulang halaman");
      if (!r.ok) throw new Error(j.error || j.message || "gagal mengirim");
      panel.innerHTML = `<div class="bm-kepala"><b>Terima kasih</b><button type="button" class="bm-x" data-aksi="tutup" aria-label="Tutup">×</button></div><p class="bm-ket">Masukan terkirim.</p>`;
      mode = "selesai"; target = null;
      setTimeout(() => { if (mode === "selesai") tutup(); }, 2500);
    } catch (e) { st.textContent = "Belum terkirim: " + e.message; btn.disabled = false; }
  }

  tombol.addEventListener("click", () => { if (mode === "tutup" || mode === "selesai") bukaPilihCara(); else tutup(); });
  panel.addEventListener("click", (e) => {
    const b = e.target.closest("[data-aksi]"); if (!b) return;
    if (b.dataset.aksi === "tutup") tutup();
    else if (b.dataset.aksi === "pilih") mulaiMemilih();
    else if (b.dataset.aksi === "bebas") { target = null; bukaFormulir(); }
  });
  panel.addEventListener("submit", (e) => { e.preventDefault(); kirim(e.target); });
})();
