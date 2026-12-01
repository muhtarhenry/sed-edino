# Pemetaan fitur edino.id lama ke edino-new

Status: **disetujui Amat, 29 November 2026**, dengan perubahan: masuk hanya dengan akun Google yang didaftarkan Super Admin, tanpa email otomatis (lihat bagian A). Fitur edino.id lama diabaikan saat membangun; dirujuk hanya bila Amat memintanya.

Sumber yang dibaca: `C:\laragon\www\edino` cabang `main` (Laravel + Inertia/React; `CLAUDE.md`,
`docs/rancangan-aplikasi.md`, `routes/web.php`, controller, migrasi, `data/`), dan prototipe acuan di
`edino-new/referensi/` (isi `sed-awp.zip`). Folder `edino-perbaiki-forecast` hanya worktree cabang perbaikan dari repo
yang sama, jadi tidak dibaca terpisah.

Ukuran kode lama: 45 migrasi, sekitar 50 controller, 97 halaman React, 7 peran, sekitar 30 izin, keputusan K1 sampai K59.

## Arti kategori

- **Dipertahankan**: dibawa dengan logika yang sama.
- **Disederhanakan**: gagasannya dibawa, isian dan logikanya dipangkas mengikuti prinsip baris AWP.
- **Ditunda**: berguna dan bisa menempel pada baris AWP, tetapi dikerjakan pada tahap yang disebut.
- **Dibuang**: tidak menempel pada baris AWP atau di luar peran SED. Bila masih dipakai, tetap berjalan di edino.id lama.

## Tabel pemetaan

### A. Akun dan akses

| Fitur lama | Keputusan | Tahap | Alasan / bentuk baru |
|---|---|---|---|
| Masuk dengan email dan kata sandi | Dibuang | - | Diganti masuk Google (keputusan Amat). |
| Masuk dengan Google (OAuth) | Dipertahankan | 1 | Hanya email yang sudah didaftarkan Super Admin. |
| Undangan akun lewat email, Lupa sandi lewat email (Brevo) | Dibuang | - | Tanpa email otomatis; Amat memberi tahu spesialis sendiri. |
| 7 peran, ~30 izin, izin tambahan per akun, cakupan wilayah, aturan PIC berlapis | Disederhanakan | 1 | Dua peran saja: **admin** (semua tema, pengguna, data acuan) dan **spesialis** (satu tema). Batas tema diperiksa di server. |
| Peran Pimpinan, Staf wilayah, Pengawas, Dinas/Kemenag, Kontributor | Dibuang | - | SED tidak bekerja langsung dengan pemangku kepentingan; tidak ada akun pihak luar. Lihat pertanyaan 6 untuk pembaca baca-saja. |
| Log audit (siapa, apa, kapan untuk setiap perubahan) | Disederhanakan | 1, lalu 2 | Tahap 1: `diubah_oleh` dan `diubah_pada` per baris (dibutuhkan menu AWP SED). Riwayat lengkap digantikan snapshot di Tahap 2. |
| Istilah di layar yang bisa diganti (`label`, `useIstilah`) | Disederhanakan | 1 | Yang bisa diedit hanya data acuan: label strategi, rumusan sub-kegiatan, teks marker. Teks antarmuka lain tetap. |

### B. Kerangka program (Rujukan)

| Fitur lama | Keputusan | Tahap | Alasan / bentuk baru |
|---|---|---|---|
| Progress marker Annex 12 (matriks area x level x periode) | Disederhanakan | 1 | Tabel **marker**: kelompok (IO1, District Ecosystem, IO3, ...), periode (Des 2026, Jun 2027), teks apa adanya dari `data.json`. Diedit admin. Centang per baris AWP. |
| EOPO, IO, indikator, definisi operasional MERL | Ditunda | 5 (bila perlu) | Kolom AWP menyebut "including indicators", tetapi pimpinan minta workplan tidak rinci. Lihat pertanyaan 4. |
| Impor PM periode baru dari xlsx | Disederhanakan | 1 | Admin menambah dan mengubah marker langsung di layar. Tanpa impor. |
| Prinsip kerja program, halaman Rujukan baca-saja | Dibuang | - | Bukan isian; rujukan tetap di dokumen program. |
| Bukti tertaut ke PM dan DO (arsip) | Dibuang | - | Sudah dicabut di lama (K52, K53). |

### C. Struktur workplan

| Fitur lama | Keputusan | Tahap | Alasan / bentuk baru |
|---|---|---|---|
| Strategi (4 baris, label, alias Inggris/Indonesia) | Dipertahankan | 1 | Tabel **strategi**: label bisa diedit admin, urutan, aktif. Alias dibuang karena tidak ada impor. |
| Kegiatan Utama ("Workplan") per strategi, nama tampil = label strategi + nama, kode `FY3-P1`, PIC, status | Disederhanakan | 1 | Digantikan **baris AWP** = tema x sub-kegiatan x strategi. Activity Name berbasis **tema**, bukan strategi. Ini perubahan konsep terbesar; lihat pertanyaan 2. |
| Tema berganda per Kegiatan Utama (mis. Pilot Implementasi PM: kepemimpinan, literasi, numerasi) | Dibuang | - | Satu baris satu tema. |
| Tema tambahan: Perubahan iklim, Inklusi Disabilitas, Inklusi Sosial | Disederhanakan | 1 | Menjadi centang **G/D/SI/C** per baris, bukan tema. Tema tinggal empat, urutan tetap. |
| Nama tema lama ("Penguatan literasi", "Penguatan numerasi") | Disederhanakan | 1 | Ikut CLAUDE.md baru: "Peningkatan literasi", "Peningkatan numerasi". |
| Dokumen AWP berversi (`dokumen_awp`), baris AWP disalin dari Word (`rencana_strategi`), GEDSI M/T | Disederhanakan | 1 dan 2 | AWP sekarang **disusun di aplikasi**, bukan disalin dari Word. G/D/SI/C jadi centang. Versi menjadi snapshot di Tahap 2. |
| Mitra per baris AWP (`rencana_strategi_mitra`, tabel lembaga) | Disederhanakan | 1 | Teks bebas "External Partners" per baris, seperti prototipe. |
| Tahun fiskal, periode/semester | Ditunda | 2 | Sesuai urutan tahap. |
| Tahap dan templat tahap per strategi (Baseline, Endline, ...) | Dibuang | - | CLAUDE.md: pakai tipe kegiatan, bukan tahapan. |
| Wilayah sasaran dan pendekatan per Kegiatan Utama | Ditunda | 5 | Bagian dari data kabupaten (alat admin). |

### D. Kegiatan (di lama disebut "Sub-kegiatan")

| Fitur lama | Keputusan | Tahap | Alasan / bentuk baru |
|---|---|---|---|
| Kegiatan: nama, jenis, status, bulan rencana, bulan realisasi | Dipertahankan | 3 | Menempel pada baris AWP. Isian awal hanya: nama, tipe, bulan rencana; status dan bulan realisasi diisi kemudian. |
| Jenis kegiatan (tabel, 5 bawaan, kata kunci tebakan, centang pre/post dan survei wajib) | Disederhanakan | 3 | Tabel **tipe kegiatan** (nama, urutan, aktif) diedit admin. Kata kunci tebakan dibuang (hanya berguna untuk impor). |
| Tujuan, output, hasil, tempat, moda, tanggal mulai/selesai, alasan status | Dibuang | - | Formulir panjang. Bila perlu satu kolom "catatan". |
| Peserta (jumlah, laki-laki, perempuan, uraian) | Ditunda | 5 | Bisa menjadi bukti GEDSI. Tidak di isian awal. |
| PIC per kegiatan (`kegiatan.pic_id`) | Dibuang | - | Satu tema satu PIC; kegiatan mewarisi PIC tema. |
| Budget line, nomor PAB/TR, klaim belum masuk, perkiraan biaya riil per kegiatan | Ditunda | 4 (sebagian) | Anggaran per baris, bukan per kegiatan (prinsip 4). Lihat pertanyaan 3. |
| Topik kegiatan (tabel terpisah dari tema) | Dibuang | - | Tema sudah cukup. |
| Kabupaten dan SD/MI yang dijangkau per kegiatan | Ditunda | 5 | Data kabupaten. |
| Survei peserta dan pre/post test per kegiatan | Ditunda | 5 | Bisa dicatat sebagai bukti, bukan isian wajib. |
| Impor sub-kegiatan dari Dashboard_FY3 (xlsx) | Dibuang | - | Kegiatan diisi di layar; daftarnya pendek. |
| Status perkembangan otomatis (stagnan, batas hari di Pengaturan) | Disederhanakan | sesudah 3 | Cukup penanda "bulan rencana lewat, belum selesai". Tanpa pengaturan batas hari. |
| Beranda kerja (stagnan, pekan ini, bukti menunggu) | Ditunda | sesudah 3 | Dibuat bila datanya sudah ada. |
| Kalender kegiatan | Ditunda | sesudah 3 | Bisa berupa tampilan bulan dari kegiatan yang sudah ada. |
| Jadwal staf (travel, TOIL, WFH, leave) | Dibuang | - | Tidak menempel pada baris AWP. |
| Halaman publik kegiatan (judul publik, deskripsi singkat, tanda tampil) | Dibuang | - | Lihat bagian I. |

### E. Target dan capaian

| Fitur lama | Keputusan | Tahap | Alasan / bentuk baru |
|---|---|---|---|
| Target SED per FY, tag EOPO/IO, ukuran, capaian kumulatif bertanggal, status (belum, berjalan, tercapai, dilanjutkan), pemeriksaan | Disederhanakan | 5 | Digantikan **Hasil unit U1 sampai U3** per tema per sub-kegiatan: status dan bukti. Rumusannya sudah tetap (diganti `[tema]`), jadi spesialis tidak menulis target sendiri. Lihat pertanyaan 5. |
| Narasi capaian per target per semester | Disederhanakan | 5 | Satu catatan singkat per hasil unit per semester (sesudah Tahap 2 ada semester). |
| Pasangan workplan–target, target–kegiatan sebagai kontribusi | Dibuang | - | Hubungannya sudah tetap: baris AWP milik sub-kegiatan, sub-kegiatan punya satu hasil unit. |
| Capaian progress marker | Disederhanakan | 1 dan 5 | Tahap 1: centang marker per baris (rencana kontribusi). Tahap 5: catatan kontribusi per marker, bukan atribusi. |
| Capaian PM per kabupaten, Rekap PM, aturan baca monitoring | Dibuang | - | Sudah dicabut di lama (K52). |
| Data capaian (kuantitatif/kualitatif, grafik, tingkat sekolah, impor NPSN) | Dibuang | - | Pemanfaatan oleh pihak lain dipantau terpisah dan bukan ukuran kinerja SED. Bila ada angka, ditautkan sebagai bukti. |

### F. Bukti dan materi

| Fitur lama | Keputusan | Tahap | Alasan / bentuk baru |
|---|---|---|---|
| Rencana bukti dan bukti terkumpul (judul, jenis, cara, lokasi, tautan) | Disederhanakan | 5 | **Rencana bukti** per baris AWP: apa, cara, lokasi atau tautan; status rencana/terkumpul. Tetap tautan, bukan unggah berkas. |
| Jenis bukti (tabel) | Disederhanakan | 5 | Daftar pendek, diedit admin. |
| Persetujuan penggunaan (wajib untuk testimoni/foto orang) | Ditunda | 5 | Layak dipertahankan sebagai satu centang karena menyangkut etika. |
| Alur kirim bukti oleh staf wilayah, terima/tolak, alasan tolak | Dibuang | - | Tidak ada akun staf wilayah. |
| Materi (modul, presentasi, panduan, instrumen) | Disederhanakan | 5 | Digabung ke bukti berjenis "produk" pada baris Ecosystem: ini bukti langsung U2 (alat dan bahan tersedia dan teruji). |
| Pembelajaran bertopik, agregat terbit | Dibuang | - | Fitur halaman publik. |

### G. Anggaran

| Fitur lama | Keputusan | Tahap | Alasan / bentuk baru |
|---|---|---|---|
| Forecast bulanan (versi, draf revisi berbobot, impor templat) | Disederhanakan | 4 | Satu angka per baris AWP per bulan. Versi forecast ikut snapshot Tahap 2. |
| Actual bulanan dari laporan manajemen (impor xlsx per budget line, kurs AUD/IDR) | Disederhanakan | 4 | Satu angka realisasi per baris per bulan. Masalahnya: laporan manajemen per budget line, bukan per baris AWP. Lihat pertanyaan 3. |
| Budget line (9 kode, PIC per line) | Ditunda | 4 | Dibutuhkan hanya bila realisasi harus dicocokkan dengan laporan manajemen. |
| Ceiling unit dan alokasi per budget line | Disederhanakan | 4 | Pagu unit satu angka per tahun fiskal; sisa = pagu - jumlah forecast. |
| Aturan settlement tanggal 10, jendela 2 bulan | Disederhanakan | 4 | Sebagai petunjuk di layar saat mengisi realisasi, bukan perhitungan otomatis. |
| Komitmen PAB/TR, revisi komitmen, carry-over | Ditunda | sesudah 4 | Rinci per kegiatan; prinsip 4 meminta per baris dulu. |
| Rekonsiliasi kumulatif, rasio actual/PAB, estimasi posisi pekanan, BVA, "selisih naik" | Dibuang | - | Terlalu rinci untuk tahap awal. Tetap tersedia di edino.id lama selama dibutuhkan. |
| Ekspor budget xlsx | Disederhanakan | 4 | Unduh CSV, sama dengan menu AWP SED. |

### H. Data kabupaten dan sekolah

| Fitur lama | Keputusan | Tahap | Alasan / bentuk baru |
|---|---|---|---|
| Wilayah (provinsi, kabupaten), impor 10.362 SD/MI dari xlsx | Ditunda | 5 | Alat admin terpisah, di luar alur spesialis. |
| SD/MI sasaran kabupaten, sebaran dukungan (kabupaten x pendekatan, "x dari y") | Ditunda | 5 | Informasi berguna, tetapi bukan ukuran kinerja SED. |
| Pendekatan (KGA, CBM, Elemen Proses) | Ditunda | 5 | Ikut data kabupaten. |
| Pengawas pembina, sekolah binaan, halaman sekolah dengan tombol Salinan | Dibuang | - | Kerja langsung dengan pemangku kepentingan adalah tugas unit Sub-nasional. |

### I. Fitur di luar baris AWP

| Fitur lama | Keputusan | Alasan |
|---|---|---|
| Pengumpulan data Pilot Kepemimpinan (Tabel hasil, dashboard hasil, lampiran slide, aturan privasi responden) | Dibuang | Tetap di edino.id lama. Di edino-new cukup ditautkan sebagai bukti pada baris Pilot. |
| Fasilitator (profil, kontak, keterlibatan, rubrik, penilaian diri lewat tautan, impor, rekap) | Dibuang | Data pribadi pihak luar dan tidak menempel pada baris AWP. Tetap di edino.id lama. |
| Sumber belajar (integrasi inspirasi-solusi, kontributor, jenis/jenjang/kelas) | Dibuang | Bukan perencanaan dan pemantauan SED. |
| Halaman publik (Kolaborasi, hero, Upaya, angka jangkauan, Bukti dan pembelajaran) | Dibuang | Aplikasi internal; SED menyuplai ke unit lain, bukan ke publik. |
| Menu Panduan | Disederhanakan | Petunjuk satu kalimat di setiap layar, seperti prototipe. |
| Pola impor bertemplat xlsx (unggah, pratinjau, simpan) | Ditunda | Hanya untuk alat admin data kabupaten di Tahap 5. |

## Tahap 1 yang dihasilkan pemetaan ini

1. Masuk dan keluar; admin mengelola pengguna (nama, username, peran, satu tema, aktif).
2. Data acuan di database, diedit admin: tema (4, urutan tetap), sub-kegiatan (3: area, rumusan kegiatan, hasil unit),
   strategi (label bisa diedit), kelompok marker dan teks marker, sub-kegiatan ke kelompok marker yang disarankan.
3. **Susun AWP** (tampilan prototipe: tiga kartu sub-kegiatan, centang strategi, marker, mitra, G/D/SI/C,
   simpan otomatis), dibatasi tema di server.
4. **AWP SED**: gabungan empat tema berurutan, baca-saja, PIC, waktu pembaruan, penanda sub-kegiatan belum disusun,
   unduh CSV, cetak.

Catatan teknis dari prototipe: `awp_items` menyimpan `sub_idx` dan `strat_idx` (posisi dalam `data.json`). Di Laravel
ini diganti kunci ke tabel `sub_kegiatan` dan `strategi`, supaya mengubah label atau urutan tidak menggeser baris yang
sudah tersimpan. Marker disimpan sebagai tabel penghubung, bukan teks JSON.

## Kritik dan pertanyaan untuk Amat

1. **Istilah "sub-kegiatan" berganti arti.** Di edino.id lama, "Sub-kegiatan" adalah kegiatan pelaksanaan (workshop,
   pelatihan). Di edino-new, sub-kegiatan adalah System & Policy, Ecosystem, Practice. Usul: kegiatan pelaksanaan
   disebut **Kegiatan** saja, dan istilah lama tidak dipakai di layar. Setuju?
2. **Kegiatan Utama lama tidak satu-satu dengan baris AWP.** Contoh: "Pilot Kepemimpinan" kemungkinan menyentuh
   Kepemimpinan x Ecosystem x Pilot dan Kepemimpinan x Practice x Pilot; "Pilot Implementasi PM" bertema tiga.
   Usul: di Tahap 3 setiap kegiatan menempel pada **satu** baris utama (tidak banyak ke banyak), dan kegiatan lintas tema
   dipecah per tema. Ini lebih ketat dari kebiasaan lama.
3. **Realisasi anggaran per baris AWP tidak tersedia dari manajemen.** Laporan actual datang per budget line (kode
   `A11330...`), dan satu budget line bisa membiayai beberapa baris. Pilihan: (a) realisasi per baris diisi manual
   spesialis, (b) realisasi tetap per budget line dengan pemetaan baris ke budget line, (c) Tahap 4 hanya forecast per
   baris, realisasi tetap di edino.id lama. Saran saya (c) dulu, lalu (b) bila terbukti perlu. Ini perlu diputuskan
   sebelum Tahap 4, bukan sekarang.
4. **"including indicators" di kolom marker.** Apakah indikator MERL perlu dipilih di baris AWP pada Tahap 1, atau
   cukup marker? Saran: cukup marker dulu (pimpinan minta tidak rinci).
5. **Target SED per semester.** Siklus tahunan menyebut "target SED per semester". Apakah itu sama dengan U1 sampai U3
   per tema (status per semester), atau tetap ada target lain yang ditulis spesialis? Pemetaan ini menganggap sama.
6. **Pembaca baca-saja.** Menu AWP SED dibuka "semua pengguna". Apakah Direktur atau pimpinan perlu akun baca-saja,
   atau cukup CSV dan cetak yang dikirim Amat? Saran: cukup CSV dan cetak dulu.
7. **edino.id lama tetap berjalan.** Budget (forecast, actual, rekonsiliasi), data Pilot Kepemimpinan, dan fasilitator
   tidak dipindah. Tidak ada pemindahan data lama ke edino-new di Tahap 1. Setuju?
8. **Tempat menjalankan.** edino.id lama ada di VPS dengan domain. edino-new di Laragon hanya bisa dipakai di laptop
   Amat. Agar spesialis bisa menyusun AWP, perlu server. Mau dipasang di VPS yang sama (subdomain) sesudah Tahap 1?
