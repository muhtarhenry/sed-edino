# sed-edino

(Nama proyek sejak 1 Des 2026; sebelumnya edino-new. Dokumen lama yang menyebut edino-new merujuk ke proyek ini.)

Aplikasi perencanaan dan pemantauan Unit SED (School Ecosystem Development), INOVASI. Dibangun bertahap di atas satu kerangka logika yang sudah disetujui pemilik (Amat, manajer SED). Semua fitur dikembangkan dari kerangka ini.

Bahasa kerja: Indonesia. Sapaan: "Amat" (bukan "Mas").

## Prinsip utama
1. **Pusat logika = baris AWP**: satu kombinasi **tema x kategori kegiatan** (keputusan 1 Des 2026, dari dokumen "Format AWP"; sebelumnya tema x sub-kegiatan x strategi). Strategi, EOPO/IO, marker, mitra, M/T, dan daftar sub-kegiatan adalah isian di dalam baris. Setiap fitur baru harus menempel pada baris AWP atau sub-kegiatannya. Kalau tidak bisa dijawab "ini milik baris yang mana", fitur ditunda atau dibuang.
2. **Satu pola navigasi di semua layar**: pilih tema, lalu tiga baris kategori kegiatan, lalu isian di dalam baris.
3. **Isian dipandu**, bukan formulir panjang: pilihan dan centang, nilai bawaan, kolom tambahan muncul hanya saat dibutuhkan.
4. **Mulai dari yang kasar**, perinci kemudian bila terbukti perlu (contoh: sub-kegiatan cukup nama dulu; anggaran dirancang kemudian).
5. **Tampilan dan logika yang sudah disetujui tidak diubah tanpa persetujuan Amat.** Beri kritik dan tantangan, jangan hanya menyetujui. Jaga struktur konsep yang ada, perbaiki konsistensi internalnya.
6. Edino.id lama terlalu kompleks. Fiturnya boleh diambil, tetapi tampilan dan logika isiannya disederhanakan mengikuti prinsip di atas. Jangan menyalin kerumitannya.

## Kerangka logika

### Dua tingkat hasil
- **Hasil program** = progress markers bersama (Des 2026 dan Jun 2027). SED hanya mengklaim **kontribusi**, bukan atribusi.
- **Hasil unit** = hasil yang dapat dikendalikan SED, ditulis sebagai **keadaan** (kata keadaan: terdokumentasi, teruji, tersedia, terlaksana). Pemanfaatan oleh pihak lain dipantau terpisah dan bukan ukuran kinerja SED.

### Kategori kegiatan = tiga baris per tema (keputusan 1 Des 2026)
Setiap tema wajib punya ketiga baris. Kategori tidak lagi dikaitkan dengan Ecosystem, Practice, atau System & Policy pada tampilan. Teks diatur di Data acuan sebagai templat dengan `[tema]`, diisi frasa tema.

| Kategori | Nama kegiatan (templat) | Hasil yang diharapkan (keadaan) | Strategi yang boleh dipilih |
|---|---|---|---|
| Pengembangan | Pengembangan, ujicoba, dan perbaikan pendekatan, strategi, alat, bahan, dan panduan implementasi [tema] | ... tersedia dalam bentuk yang teruji | Pilot, Technical Support, Partnership, Evidence & Knowledge (bawaan; dapat dipersempit admin) |
| Implementasi | Dukungan implementasi [tema] | ... tersedia dan terlaksana | Pilot, Technical Support, Partnership |
| Dokumentasi Bukti | Dokumentasi bukti pembelajaran dari implementasi [tema] | ... terdokumentasi dan tersedia | Pilot, Partnership, Evidence & Knowledge |

- Strategi per kategori adalah **batas pilihan** (tidak semua strategi cocok untuk tiap kategori), diatur di Data acuan.
- Redaksi deskripsi memakai "unit lain di nasional dan subnasional (serta mitra)" dan "adaptasi lokal" (dokumen Format AWP).
- Kode hasil UO1 sampai UO3 disimpan sebagai kode acuan, tidak ditampilkan. Asal-usul (peran Direktur): Dokumentasi Bukti = System & Policy (UO1), Pengembangan = Ecosystem (UO2), Implementasi = Practice (UO3).
- **Sub-kegiatan** = isian singkat (nama) yang ditambahkan PIC tema di bawah tiap baris ("Daftar Sub-Kegiatan" di kolom Activity Description). Sub-kegiatan setara proposal dalam Program Activity Budget yang disetujui pimpinan; anggaran nanti menempel pada sub-kegiatan, dan tiap tema diberi pagu (ceiling). Rancangan anggaran dibahas kemudian.

### Empat strategi = cara kerja
Satu baris dapat dikerjakan dengan satu atau lebih strategi, dalam batas strategi kategorinya. Urutan tampil: Pilot, Technical Support, Partnership, Evidence & Knowledge.
- **Technical Support** (Dukungan Teknis)
- **Partnership** (Kemitraan): pemberian grant/hibah dengan tujuan menguatkan kapabilitas mitra terpilih untuk melakukan salah satu hal di atas. Bukan kolaborasi umum.
- **Pilot**
- **Evidence & Knowledge** (Bukti Pembelajaran / Lessons Evidence). Advis kebijakan ke mitra nasional adalah tugas unit Policy; Policy mendapat bukti dari SED.

Label strategi harus **bisa diedit admin** karena dapat berubah. Dalam program ada 5 strategi: 1 utama (Penguatan Ekosistem) dan 4 pendukung (keempat di atas).

### Empat tema, satu PIC per tema (urutan tampil tetap)
1. Kepemimpinan (Penguatan kepemimpinan sekolah)
2. Karakter (Penguatan karakter)
3. Literasi (Peningkatan literasi)
4. Numerasi (Peningkatan numerasi)

Digital solutions melebur ke dalam tema. Setiap tema punya **frasa tema** (pengisi `[tema]`) dan **judul AWP** berbahasa Inggris (School Leadership, Character Education, Literacy, Numeracy), keduanya dapat diedit di Data acuan.

### Batas peran SED
SED tidak bekerja langsung dengan pemangku kepentingan. Di kabupaten dikerjakan unit **Sub-nasional**, di tingkat nasional unit **System & Policy**. SED menyuplai bukti dan produk kepada mereka.

## Format AWP (kolom tabel, dokumen "Format AWP" 1 Des 2026)
Activity Name | Activity Description | EOPOs, IOs, and Markers | External Partners | Mainstreaming or Targeting (G | D | SI | CC)

- Satu tabel per tema berjudul "AWP: [judul AWP], SED", tiga baris bernomor (1. Pengembangan, 2. Implementasi, 3. Dokumentasi Bukti).
- Activity Name: nama kegiatan dan strategi (yang tidak dipilih tampil samar di Susun AWP, tidak muncul di AWP SED).
- Activity Description: deskripsi, "Hasil yang diharapkan", dan "Daftar Sub-Kegiatan".
- EOPOs, IOs, and Markers: centang EOPO dan IO (EOPO1 Policy, EOPO2 Practice, IO1 Curriculum & Assessment, IO2 Teaching Practice, IO3 Education Leadership, IO4 Gender Equality, IO5 Climate Change), lalu progress markers dikelompokkan "Level (Area)". Opsi yang tidak dipilih tampil samar di Susun AWP dan tidak muncul di AWP SED. Ketiga baris satu tema menawarkan marker yang sama.
- External Partners: isian per baris yang bisa ditambah, dengan saran dari nama yang pernah diisi; daftar mitra (berlaku lintas FY) diedit di Data acuan.
- G/D/SI/CC = Gender Equality, Disability, Social Inclusion, Climate Change; masing-masing dipilih **M** (Mainstreaming), **T** (Targeting), atau kosong.
- Pimpinan meminta workplan tidak terlalu rinci.
- Marker tersusun **Outcome Area x Level** (keputusan 1 Des 2026, dari dokumen "Outcome Area"). Level (acuan program, bisa diedit): System & Policy, District Ecosystem, School Leadership, Teaching Practice. Sel "NA" dan "Supported through school improvement processes." bukan marker; sel tanpa periode dimuat sebagai marker tanpa periode.
- **Pemetaan tema ke marker** diatur Super Admin per marker: hanya marker yang dicentang untuk sebuah tema yang muncul sebagai pilihan spesialis tema itu. **Tidak ada tanda "disarankan"** (dihapus 1 Des 2026).
- Teks marker diambil apa adanya dari sumber (Dashboard_Online_FY3 dan dokumen Outcome Area). Salah ketik sumber dipertahankan. (Marker Numeracy · System & Policy berbunyi "...supporting numeracy improvement."; "reading comprehension" di dokumen Format AWP adalah salah salin.) Lihat `database/data/acuan.json`.

## Aturan akses
- Dua peran saja (disetujui 29 Nov 2026): **Super Admin** dan **Spesialis**.
- Masuk dengan **akun Google**, hanya untuk email Gmail yang sudah didaftarkan Super Admin (nama, email, peran, tema). Email yang tidak terdaftar atau nonaktif ditolak. Tidak ada kata sandi aplikasi dan tidak ada email otomatis (undangan, pemberitahuan); Amat memberi tahu spesialis sendiri.
- Super Admin pertama dibuat lewat perintah artisan.
- Spesialis hanya melihat dan menyusun tema miliknya.
- Super Admin (Amat) melihat dan menyusun semua tema, mengelola pengguna, dan mengelola data acuan.
- Menu **AWP SED** dapat dilihat semua pengguna: gabungan keempat tema berurutan, hanya baca, dengan PIC, waktu pembaruan terakhir, penanda baris yang belum punya strategi, unduh CSV, dan cetak.

## Konteks dari edino.id lama (istilah dipertahankan)
- Istilah: **Workplan** (dulu "Kegiatan Utama"), kategori kegiatan, sub-kegiatan, strategi, tipe kegiatan.
- Tipe kegiatan: Workshop, Diskusi, Pelatihan, Pengembangan Bahan, Lainnya. Pakai tipe kegiatan, bukan tahapan per kegiatan. Ada status serta bulan rencana dan bulan realisasi.
- Tahun fiskal INOVASI: Juli sampai Juni. EOPO, IO, indikator (dengan definisi operasional), dan 4 strategi ditetapkan di awal proyek, relatif stabil tetapi dapat direvisi.
- Siklus tahunan: manajemen memberi pagu anggaran dan progress markers enam bulanan (peran per unit). Amat membuat forecast anggaran bulanan setahun dan dokumen workplan berisi target SED per semester, workplan, sub-kegiatan dengan forecast belanja bulanan, dan rencana bukti (apa, cara mengumpulkan, tempat disimpan atau tautan).
- Realisasi anggaran bulanan berbasis penyelesaian (settlement): bisa mencakup kegiatan hingga 2 bulan sebelumnya. Kegiatan sampai tanggal 10 biasanya selesai bulan itu, selebihnya bulan berikutnya.
- **Data acuan dipilah** (1 Des 2026): *acuan program* yang tetap berlaku (strategi, level marker) dan *acuan per tahun fiskal* (tema, kategori kegiatan dan hasilnya, strategi per kategori, Outcome Area dan marker, pemetaan tema ke marker); EOPO/IO dan daftar mitra termasuk acuan program. FY3 = Juli 2026 sampai Juni 2027. Pada pergantian FY, Super Admin menugaskan ulang spesialis ke tema FY baru (fitur salin dari FY sebelumnya di Tahap 2).
- Template anggaran INOVASI tetap setiap tahun, template workplan berubah hampir tiap tahun. Karena itu daftar kategori kegiatan, strategi, EOPO/IO, dan marker disimpan di **database yang bisa diedit**, bukan ditanam di kode.
- Data kabupaten diunggah atau diimpor Amat sendiri (alat admin terpisah, di luar alur spesialis).
- Edino.id adalah alat pribadi Amat untuk mendukung perannya dan timnya. Bila ia pindah posisi, aplikasi akan ditawarkan kepada penerusnya. Bila terbukti bermanfaat, akan ditawarkan ke program untuk dipakai secara resmi dengan lebih banyak pengguna.

## Tahap pembangunan (satu tahap harus berdiri sendiri sebelum lanjut)
1. **Inti**: login, satu spesialis satu tema, Susun AWP, AWP SED. Kategori kegiatan, strategi, EOPO/IO, marker, dan mitra di tabel database yang dapat diedit admin. Daftar sub-kegiatan (nama saja) diisi PIC.
2. **Periode dan versi**: tahun fiskal, semester, snapshot AWP agar dapat dibandingkan (mis. sebelum dan sesudah masukan Direktur).
3. **Rincian sub-kegiatan**: tipe, status, bulan rencana dan realisasi.
4. **Anggaran**: per sub-kegiatan (Program Activity Budget) dengan pagu per tema; rancangan dibahas kemudian.
5. **Bukti dan data kabupaten**: rencana bukti, impor data kabupaten, capaian progress markers.

## Pemetaan fitur edino.id ke baris AWP
| Fitur | Menempel pada | Isian awal |
|---|---|---|
| Sub-kegiatan | Baris AWP | Nama (tipe dan bulan menyusul) |
| Anggaran | Sub-kegiatan, pagu per tema | Dirancang kemudian |
| Rencana bukti | Baris AWP | Apa, cara, lokasi atau tautan |
| Marker progress | Baris AWP | Centang |
| Hasil yang diharapkan | Baris AWP (kategori) | Status dan bukti |
| Data kabupaten | Alat admin terpisah | Impor |

Pemetaan fitur edino.id lama sudah dibuat dan disetujui (29 Nov 2026): `docs/pemetaan-fitur-edino-lama.md`. **Abaikan fitur edino.id lama** saat membangun; jangan membaca atau merujuk kode edino.id (`C:\laragon\www\edino`) kecuali Amat memintanya. edino-new dibangun bertahap dari kerangka di dokumen ini.

## Keputusan terbuka
- Arti "coaching" pada peran Direktur belum dikonfirmasi.
- Nilai bawaan G/D/SI/CC: saat ini kosong.
- Dua pengguna pada tema yang sama: saat ini simpanan terakhir menang, belum ada penguncian.
- Rencana (1 Des 2026): sed-edino dipasang di domain **edino.id** menggantikan aplikasi lama. Belum diputuskan: jenis hosting dan aksesnya, nasib data dan aplikasi lama (arsip atau subdomain), dan waktu peralihan.

## Teknis
- Laravel, MySQL, dijalankan di Laragon (`C:\laragon\www\sed-edino`, alamat lokal http://sed-edino.test). Repositori git bernama `sed-edino`.
- Prototipe acuan (PHP polos, sudah diuji alurnya dengan SQLite, belum dengan MySQL) ada di `sed-awp.zip`: tampilan tiga kartu sub-kegiatan, tabel AWP dengan rowspan nama kegiatan, penyimpanan otomatis, dan skema dua tabel (`users`, `awp_items`). Pakai sebagai acuan tampilan dan perilaku, bukan sebagai kode yang disalin begitu saja.
- Keamanan minimum: masuk Google untuk email terdaftar, CSRF, query terparameter, pembatasan akses per tema di sisi server.
- **Tampilan bergaya Tabler** (tabler.io, disetujui 1 Des 2026): ditulis ulang sebagai CSS sendiri di `public/assets/app.css`, tanpa file atau CDN Tabler. Bilah atas putih, kartu putih bersudut 8px dengan bayangan tipis, aksen biru `#066fd1`, kepala tabel abu-abu huruf kapital kecil.
- Tahap 1 dibangun 29 Nov 2026: Laravel 13 + Blade polos + JavaScript tanpa build (`public/assets/`), tanpa React/Vite. Database `sed_edino` (kerja) dan `sed_edino_uji` (uji, MySQL); sebelum 1 Des 2026 bernama `edino_new` dan `edino_new_uji`.
- Perintah: `php artisan serve` (http://localhost:8000), `php artisan migrate --seed` (data acuan dari `database/data/acuan.json`, tidak menimpa suntingan), `php artisan edino:super-admin email "Nama"`, `php artisan test`. Panduan Google: `docs/panduan-google.md`.
- **Beri masukan** (disetujui 30 Nov 2026) adalah pengecualian prinsip baris AWP: alat pengembangan aplikasi, bukan fitur program. Tombol mengambang di setiap halaman, tabel `feedback`, halaman admin `/masukan`. Di awal sesi, jalankan `php artisan edino:masukan` dan baca `docs/masukan-baru.md` (masukan berstatus Baru); ekspor tidak mengubah status, Amat yang mengubahnya.
- Database kerja `sed_edino` berisi akun dan isian asli. Jangan menambah data contoh di sana; bila terpaksa untuk mencoba, hapus lagi sesudahnya.
- Baris AWP diperbarui di tempat (id tetap) karena tahap berikutnya menempel pada id baris. Data acuan yang sudah dipakai baris AWP tidak bisa dinonaktifkan atau dilepas.
