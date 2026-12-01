# Menyiapkan masuk dengan Google

Aplikasi hanya menerima akun Google yang emailnya sudah didaftarkan Super Admin di menu **Pengguna**.
Langkah ini dikerjakan sekali oleh Amat.

## 1. Buat kredensial di Google Cloud

1. Buka https://console.cloud.google.com/ dan masuk dengan akun Google Amat.
2. Buat proyek baru, misalnya `sed-edino`.
3. Menu **APIs & Services > OAuth consent screen**: pilih **External**, isi nama aplikasi (misalnya "AWP Unit SED")
   dan email dukungan. Cakupan (scopes) cukup bawaan: `email`, `profile`, `openid`.
   Selama status aplikasi **Testing**, tambahkan email setiap spesialis di bagian **Test users** (maksimal 100).
   Bila tidak ingin menambah satu per satu, tekan **Publish app**; cakupan dasar ini tidak memerlukan verifikasi Google.
4. Menu **APIs & Services > Credentials > Create credentials > OAuth client ID**:
   - Application type: **Web application**
   - Authorized redirect URIs: `http://localhost:8000/masuk/google/kembali`
     (Google tidak menerima alamat `.test`; untuk mencoba masuk Google di laptop, buka aplikasi lewat
     `php artisan serve` di http://localhost:8000 dan isi `APP_URL=http://localhost:8000` di `.env`)
     (nanti ditambah alamat server, misalnya `https://awp.edino.id/masuk/google/kembali`)
5. Salin **Client ID** dan **Client secret**.

## 2. Isi berkas `.env`

```
GOOGLE_CLIENT_ID=isi-client-id
GOOGLE_CLIENT_SECRET=isi-client-secret
```

`GOOGLE_REDIRECT_URI` sudah terisi otomatis dari `APP_URL`. Jangan bagikan isi `.env`.

## 3. Daftarkan Super Admin pertama

```
php artisan edino:super-admin email-amat@gmail.com "Amat"
```

Lalu buka http://localhost:8000, tekan **Masuk dengan Google**, dan pilih akun itu.
Spesialis didaftarkan dari menu **Pengguna**; aplikasi tidak mengirim email, jadi beri tahu mereka sendiri.

## Masuk tanpa Google (hanya laptop)

Selama `APP_ENV=local` dan `MASUK_LOKAL=true`, halaman masuk menampilkan pilihan akun untuk mencoba tanpa Google.
Di server, `APP_ENV=production` sehingga pilihan ini selalu mati.
