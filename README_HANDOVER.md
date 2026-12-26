# 📄 SERAH TERIMA SISTEM INFORMASI BEM UNSAP

**Proyek:** Capstone Project - Sistem Informasi Layanan Terpadu  
**Pengembang:** Kelompok 1 Sistem Informasi (2026)  
**Teknologi:** Laravel, MySQL, Vite, dan Tailwind CSS

---

## 🔐 A. INFORMASI AKSES

> **Catatan:** Simpan informasi kredensial berikut dengan baik dan rahasia. Jangan membagikannya kepada pihak yang tidak berkepentingan.

- **URL Sistem:** `http://127.0.0.1:8000`  
  *(Sesuaikan dengan domain hosting apabila sistem telah di-deploy.)*
- **Email Admin:** `[Isi dengan email Gmail BEM yang didaftarkan]`
- **Password Admin:** `[Isi dengan password yang telah dibuat]`

---

## ⚠️ B. CATATAN PENTING

1. **Mode Produksi**  
   Sistem dikonfigurasi untuk berjalan dalam mode `production`, dengan pengaturan `APP_ENV=production` dan `APP_DEBUG=false`. Apabila terjadi kesalahan, pengguna tidak akan melihat detail teknis sistem, melainkan halaman error standar. Untuk keperluan pengembangan atau penelusuran kesalahan, pengaturan environment dapat disesuaikan oleh pihak pengelola sistem.

2. **Keamanan Akun**  
   Demi menjaga keamanan sistem, Admin disarankan segera mengganti password setelah login pertama kali melalui menu Profil. Jangan menggunakan password yang sama dengan akun pribadi atau akun layanan lainnya.

3. **Fitur Lupa Password**  
   Fitur lupa password membutuhkan konfigurasi SMTP Gmail milik BEM pada file `.env`, khususnya variabel `MAIL_...`. Apabila menggunakan Gmail, gunakan **App Password** yang telah dibuat melalui pengaturan keamanan akun Google. Pastikan konfigurasi email sudah diuji agar sistem dapat mengirimkan tautan reset password kepada pengguna.

4. **Penyimpanan File E-Surat**  
   File PDF asli dan tervalidasi disimpan secara privat di direktori `storage/app/private/esurat`. File tersebut tidak dapat diakses secara langsung melalui URL publik. Akses dokumen dilakukan melalui mekanisme yang disediakan oleh sistem sesuai dengan hak akses pengguna.

5. **Kerahasiaan File Environment**  
   File `.env` berisi konfigurasi sensitif, termasuk kredensial database, aplikasi, dan email. File tersebut tidak boleh disertakan dalam repositori publik atau dibagikan secara sembarangan. Gunakan `.env.example` sebagai acuan konfigurasi ketika sistem dipindahkan ke lingkungan baru.

---

## 🚀 C. CARA MENJALANKAN SISTEM (UNTUK IT BEM)

Apabila sistem dipindahkan ke server atau komputer baru, ikuti tahapan berikut.

### 1. Clone atau Ekstrak Source Code

Salin repository atau ekstrak file ZIP project ke direktori yang akan digunakan sebagai lokasi sistem.

Pastikan direktori utama project memiliki file seperti:

- `artisan`
- `composer.json`
- `package.json`
- `.env.example`

### 2. Install Dependensi PHP dan JavaScript

Buka terminal pada direktori utama project, kemudian jalankan:

```bash
composer install
npm install
```

Perintah tersebut digunakan untuk menginstal seluruh dependensi PHP dan JavaScript yang dibutuhkan oleh sistem.

### 3. Konfigurasi Environment

Salin file `.env.example` menjadi `.env`.

Pada Linux atau macOS, jalankan:

```bash
cp .env.example .env
```

Pada Windows PowerShell, jalankan:

```powershell
Copy-Item .env.example .env
```

Selanjutnya, buka file `.env` dan sesuaikan konfigurasi aplikasi, terutama bagian database:

```env
APP_NAME="Sistem Informasi BEM UNSAP"
APP_ENV=production
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=nama_database
DB_USERNAME=username_database
DB_PASSWORD=password_database
```

Sesuaikan nilai konfigurasi tersebut dengan lingkungan server yang digunakan.

Apabila fitur pengiriman email ingin digunakan, lengkapi juga konfigurasi SMTP pada bagian `MAIL_...` di file `.env`.

### 4. Generate Application Key dan Migrasi Database

Jalankan perintah berikut:

```bash
php artisan key:generate
php artisan migrate
```

Perintah pertama digunakan untuk membuat application key, sedangkan perintah kedua digunakan untuk membuat struktur tabel database berdasarkan migration yang tersedia.

**Catatan:** Pastikan database sudah dibuat dan konfigurasi koneksinya benar sebelum menjalankan migrasi.

### 5. Build Aset Frontend

Jalankan perintah:

```bash
npm run build
```

Perintah ini digunakan untuk membangun aset frontend agar dapat digunakan oleh aplikasi Laravel.

### 6. Persiapkan Storage

Apabila diperlukan oleh konfigurasi sistem, jalankan:

```bash
php artisan storage:link
```

Perintah tersebut membuat symbolic link untuk direktori penyimpanan publik Laravel.

**Catatan:** File E-Surat yang disimpan secara privat di `storage/app/private/esurat` tidak menjadi file publik melalui symbolic link tersebut.

### 7. Jalankan Sistem

Untuk menjalankan aplikasi menggunakan server pengembangan Laravel, gunakan:

```bash
php artisan serve
```

Secara default, aplikasi dapat diakses melalui:

```text
http://127.0.0.1:8000
```

Untuk penggunaan pada lingkungan produksi, sistem sebaiknya dijalankan melalui web server seperti Apache atau Nginx dengan document root diarahkan ke direktori `public` milik Laravel.

---

## 📦 D. STRUKTUR PENYERAHAN PROJECT

Pastikan file dan folder utama berikut disertakan dalam source code yang diserahkan:

```text
bem-unsap/
├── app/
├── bootstrap/
├── config/
├── database/
├── public/
├── resources/
├── routes/
├── storage/
├── tests/
├── artisan
├── composer.json
├── composer.lock
├── package.json
├── package-lock.json
├── vite.config.js
├── .env.example
└── README_HANDOVER.md
```

**Catatan:**

- File `.env` tidak perlu disertakan dalam ZIP apabila berisi kredensial atau konfigurasi sensitif.
- Folder `vendor` dan `node_modules` dapat dibuat kembali menggunakan `composer install` dan `npm install`.
- Pastikan file migration, source code, konfigurasi, dan aset yang dibutuhkan sistem ikut disertakan.
- Pastikan database telah dicadangkan apabila data awal atau data operasional perlu ikut diserahterimakan.

---

## 👥 E. INFORMASI PENGELOLAAN SISTEM

Sistem Informasi Layanan Terpadu BEM UNSAP diserahkan kepada pihak BEM UNSAP untuk digunakan dan dikelola sesuai kebutuhan organisasi.

Pihak pengelola diharapkan memperhatikan beberapa hal berikut:

1. Menjaga kerahasiaan akun Admin dan informasi akses sistem.
2. Melakukan pencadangan database secara berkala.
3. Menjaga keamanan file dokumen dan konfigurasi aplikasi.
4. Memastikan data yang dimasukkan ke dalam sistem sesuai dengan kebutuhan administrasi organisasi.
5. Menghubungi tim pengembang apabila ditemukan kendala yang membutuhkan pemeriksaan lebih lanjut selama masa serah terima yang disepakati.

---

## 🎓 F. PENUTUP

Demikian dokumentasi serah terima Sistem Informasi Layanan Terpadu BEM UNSAP ini disusun sebagai panduan awal bagi pihak pengelola dalam mengakses, menjalankan, dan memelihara sistem.

Terima kasih telah mempercayakan pengembangan sistem ini kepada Kelompok 1 Sistem Informasi. Semoga sistem yang telah dibangun dapat memberikan manfaat, mendukung efektivitas layanan administrasi, serta membantu kemajuan BEM UNSAP.

**Kelompok 1 Sistem Informasi**  
**Capstone Project 2026**  
**Fakultas Teknologi Informasi**  
**Universitas Sebelas April**