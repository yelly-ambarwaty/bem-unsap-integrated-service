# BUKU PANDUAN TEKNIS
## Sistem Informasi Layanan Terpadu BEM UNSAP Berbasis Web

**Versi Aplikasi:** 1.0.0 (Final)
**Tanggal Rilis:** 9 Desember 2026
**Disusun oleh:** Tim Capstone Project Kelompok 1 – Sistem Informasi FTI Universitas Sebelas April
**Ditujukan untuk:** Admin BEM UNSAP, Pengurus Ormawa, dan Tim IT Pendukung

---

## DAFTAR ISI
1. [Pendahuluan](#1-pendahuluan)
2. [Prasyarat Sistem](#2-prasyarat-sistem)
3. [Panduan Instalasi](#3-panduan-instalasi)
4. [Konfigurasi Aplikasi](#4-konfigurasi-aplikasi)
5. [Panduan Pengguna](#5-panduan-pengguna)
   - [5.1 Mahasiswa/Publik (Guest)](#51-mahasiswapublik-guest)
   - [5.2 Pengurus Ormawa](#52-pengurus-ormawa)
   - [5.3 Admin BEM](#53-admin-bem)
6. [Pemecahan Masalah (Troubleshooting)](#6-pemecahan-masalah-troubleshooting)
7. [Pemeliharaan & Backup](#7-pemeliharaan--backup)
8. [Keamanan](#8-keamanan)
9. [Lampiran](#9-lampiran)

---

## 1. Pendahuluan

### 1.1 Tentang Panduan Ini
Buku Panduan Teknis ini adalah petunjuk lengkap untuk menginstal, mengonfigurasi, menggunakan, dan memelihara **Sistem Informasi Layanan Terpadu BEM UNSAP**. Panduan ini dirancang agar dapat diikuti oleh pengguna dengan pengetahuan teknis dasar hingga menengah.

### 1.2 Gambaran Singkat Sistem
Sistem ini adalah aplikasi web yang dibangun menggunakan **Laravel 12**, **PHP 8.2**, **MySQL/MariaDB**, dan **Tailwind CSS**. Aplikasi ini memiliki tiga peran pengguna utama:
- **Mahasiswa/Publik (Guest):** Dapat melihat informasi, berita, kalender, dan mengunduh template tanpa login.
- **Pengurus Ormawa:** Dapat mengajukan surat, memantau status, merevisi, dan mengunduh surat yang telah disetujui.
- **Admin BEM:** Mengelola akun Ormawa, memproses surat, mengelola konten portal, dan mengarsipkan surat.

### 1.3 Ruang Lingkup
Panduan ini mencakup:
- Instalasi pada lingkungan lokal (localhost) menggunakan XAMPP.
- Cara menjalankan aplikasi.
- Panduan penggunaan fitur untuk setiap peran.
- Pemecahan masalah umum.

---

## 2. Prasyarat Sistem

Sebelum memulai, pastikan komputer Anda telah terpasang perangkat lunak berikut:

| Perangkat Lunak | Versi Minimal | Keterangan |
|---|---|---|
| **Windows** | 10/11 | Sistem operasi yang didukung. |
| **XAMPP** | 8.2+ | Menyediakan PHP dan MySQL/MariaDB. |
| **Composer** | 2.x | Manajer paket PHP. |
| **Node.js & npm** | 22.x | Untuk kompilasi aset frontend (Vite). |
| **VS Code** | Terbaru | Editor kode dan terminal. |
| **Git** | Terbaru | (Opsional) Untuk kontrol versi. |

**Catatan:** Semua perangkat lunak di atas **gratis** dan dapat diunduh dari situs resmi masing-masing.

---

## 3. Panduan Instalasi

### 3.1 Instalasi XAMPP
1. Unduh XAMPP dari [https://www.apachefriends.org](https://www.apachefriends.org).
2. Instal seperti biasa (klik Next hingga Finish).
3. Setelah selesai, buka **XAMPP Control Panel**.
4. Klik **Start** pada modul **MySQL**. (Apache tidak wajib dinyalakan).

### 3.2 Instalasi Composer
1. Unduh **Composer-Setup.exe** dari [https://getcomposer.org/download](https://getcomposer.org/download).
2. Jalankan installer. Saat diminta lokasi PHP, arahkan ke `C:\xampp\php\php.exe`.
3. Klik Next hingga Finish.

### 3.3 Instalasi Node.js
1. Unduh versi **LTS** dari [https://nodejs.org](https://nodejs.org).
2. Jalankan installer, klik Next hingga Finish.

### 3.4 Verifikasi Instalasi
Buka **Command Prompt** (cmd) atau **PowerShell**, lalu jalankan perintah berikut satu per satu. Pastikan muncul nomor versi.

```bash
php -v
composer -V
node -v
npm -v
mysql --version
```

Jika semua perintah di atas menampilkan versi, berarti instalasi berhasil.

### 3.5 Mengunduh dan Menjalankan Aplikasi
1. Salin folder `CapstoneProject-BEM` (dari flashdisk) ke komputer Anda, misalnya ke `D:\CapstoneProject-BEM`.
2. Buka folder `bem-unsap` di **VS Code**.
3. Buka terminal di VS Code (`Ctrl + ~`).
4. Jalankan perintah berikut secara berurutan:

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan storage:link
npm install
npm run build
php artisan migrate --seed
```

5. Terakhir, jalankan server:

```bash
php artisan serve
```

6. Buka browser dan akses `http://127.0.0.1:8000`. Aplikasi siap digunakan.

---

## 4. Konfigurasi Aplikasi

### 4.1 Konfigurasi Database
Secara default, aplikasi menggunakan database `bem_unsap` dengan user `root` dan password kosong (standar XAMPP). Jika Anda ingin mengubahnya, edit file `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=bem_unsap
DB_USERNAME=root
DB_PASSWORD=
```

### 4.2 Konfigurasi Email (Fitur Lupa Password)
Agar fitur "Lupa Password" berfungsi, Anda perlu mengatur SMTP. Untuk pengujian lokal, gunakan **Mailtrap** (gratis). Untuk produksi, gunakan Gmail atau SMTP kampus.

Contoh konfigurasi Gmail (produksi):

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=email.bem@gmail.com
MAIL_PASSWORD=app_password_16_digit
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="email.bem@gmail.com"
MAIL_FROM_NAME="BEM UNSAP"
```

**Catatan:** Untuk Gmail, Anda harus membuat *App Password* (bukan password biasa). Caranya: aktifkan Verifikasi 2 Langkah di akun Google, lalu buat App Password.

### 4.3 Konfigurasi Aplikasi (APP_URL)
Pastikan `APP_URL` di `.env` sesuai dengan alamat aplikasi. Untuk lokal: `http://127.0.0.1:8000`.

---

## 5. Panduan Pengguna

### 5.1 Mahasiswa/Publik (Guest)
Sebagai pengunjung tanpa login, Anda dapat:
- Melihat **Beranda**, **Profil BEM**, **Berita**, **Kalender Program Kerja**.
- Mengunduh **Template Surat Peminjaman Ruangan** per fakultas.
- Melihat informasi **Layanan E-Surat**.
- Tidak perlu akun untuk mengakses fitur-fitur di atas.

**Cara Mengunduh Template:**
1. Buka menu **Template Ruangan**.
2. Pilih fakultas yang diinginkan.
3. Klik tombol **Unduh Template** (format DOCX/PDF).

---

### 5.2 Pengurus Ormawa

#### 5.2.1 Login
1. Buka halaman login (`/login`).
2. Masukkan **Email** dan **Password** yang diberikan oleh Admin BEM.
3. Klik **Masuk**.

#### 5.2.2 Lupa Password
Jika lupa password:
1. Klik tautan **"Lupa Kata Sandi?"** di halaman login.
2. Masukkan email terdaftar.
3. Buka email Anda (atau Mailtrap jika pengujian), cari email dari BEM UNSAP.
4. Klik tautan reset password, lalu buat password baru.

#### 5.2.3 Ganti Password Mandiri
1. Setelah login, buka menu **Profil Akun**.
2. Di panel kanan, isi form **Ganti Kata Sandi** (password lama, password baru, konfirmasi).
3. Klik **Simpan**.

#### 5.2.4 Mengajukan E-Surat
1. Dari Dashboard, klik **Ajukan E-Surat**.
2. Isi **Nomor Surat**, pilih **Jenis Surat**, isi **Perihal**.
3. Unggah file PDF (maksimal 10 MB).
4. Klik **Kirim Pengajuan**. Surat akan berstatus **Terkirim**.

#### 5.2.5 Memantau Status Surat
1. Buka menu **Riwayat Surat**.
2. Klik **Detail** pada surat yang ingin dilihat.
3. Anda akan melihat *timeline* status dan catatan dari Admin (jika ada).

#### 5.2.6 Merevisi Surat
Jika Admin meminta revisi:
1. Buka detail surat yang berstatus **Perlu Revisi**.
2. Baca catatan revisi dari Admin.
3. Klik **Unggah Revisi**, lalu unggah PDF baru.
4. Surat akan kembali berstatus **Terkirim** dan menunggu review ulang.

#### 5.2.7 Mengunduh Surat Tervalidasi & Balasan
Jika surat telah **Disetujui**:
1. Buka detail surat.
2. Klik **Unduh PDF Tervalidasi** untuk mendapatkan salinan resmi.
3. Jika Admin melampirkan **Surat Balasan**, tombol **Unduh Surat Balasan** akan muncul.

#### 5.2.8 Notifikasi
- Ikon **Lonceng** di pojok kanan atas akan menampilkan notifikasi ketika status surat Anda berubah.
- Klik lonceng untuk melihat daftar notifikasi, lalu klik salah satu untuk membuka detail surat.
- Klik **Tandai semua dibaca** untuk menghapus *badge* merah.

---

### 5.3 Admin BEM

#### 5.3.1 Login
Sama seperti Ormawa, gunakan email dan password Admin.

#### 5.3.2 Dashboard
Menampilkan ringkasan statistik surat, antrean peninjauan, dan surat yang menunggu revisi.

#### 5.3.3 Mengelola Surat Masuk
1. Buka menu **Surat Masuk**.
2. Lihat daftar surat dari Ormawa (hanya yang **aktif**).
3. Klik **Detail & Tinjau** untuk memproses surat.

#### 5.3.4 Memproses Surat
- **Mulai Peninjauan:** Mengubah status menjadi *Dalam Peninjauan*.
- **Minta Revisi:** Mengirim catatan revisi ke Ormawa. Wajib diisi.
- **Setujui:** Menyetujui surat. Anda dapat menambahkan **Catatan BEM** dan mengunggah **Surat Balasan** (opsional). Setelah disetujui, sistem akan membuat PDF tervalidasi.
- **Arsipkan:** Memindahkan surat ke daftar arsip (tidak muncul lagi di Surat Masuk).

#### 5.3.5 Mengelola Arsip
1. Buka menu **Arsip Persuratan**.
2. Terdapat dua tab:
   - **Surat Ormawa (Diarsipkan):** Daftar surat yang telah diarsipkan.
   - **Arsip Mandiri BEM:** Surat yang diunggah manual oleh Admin.
3. Gunakan filter **Kata Kunci, Organisasi, Jenis, Status, Rentang Tanggal**.
4. Klik **Ekspor CSV** untuk mengunduh data (format Excel).
5. Untuk mengunggah surat manual, klik **+ Unggah Surat BEM**.

#### 5.3.6 Mengelola Akun Ormawa
1. Buka menu **Akun Ormawa**.
2. Klik **Tambah Akun** untuk membuat akun baru (email unik, password awal).
3. Klik **Edit** untuk mengubah data atau me-*reset* password.
4. Klik **Nonaktifkan** untuk menonaktifkan akun (tidak bisa login).

#### 5.3.7 Mengelola Konten Portal
1. Buka menu **Manajemen Konten** (terdiri dari sub-menu: Visi & Misi, Struktur Kabinet, Kontak, Berita, Agenda).
2. Klik **Tambah Konten**.
3. Pilih **Kategori** (dropdown). Form akan menyesuaikan otomatis (misal: untuk Kontak, field Tanggal/Gambar akan hilang).
4. Isi data, centang **Publish** jika ingin langsung tampil di portal publik.
5. Klik **Simpan**.

#### 5.3.8 Mengelola Template Ruangan
1. Buka menu **Template Ruangan**.
2. Klik **Tambah Template**.
3. Isi data fakultas, ketentuan, dan unggah file template (PDF/DOCX).
4. Centang **Publish** agar dapat diunduh publik.

#### 5.3.9 Notifikasi
Admin juga memiliki lonceng notifikasi yang akan memberi tahu ketika ada pengajuan surat baru atau revisi dari Ormawa.

---

## 6. Pemecahan Masalah (Troubleshooting)

| Masalah | Penyebab | Solusi |
|---|---|---|
| **Halaman error 500** | Konfigurasi `.env` salah atau database belum terhubung. | Periksa `.env`, pastikan database `bem_unsap` ada. Jalankan `php artisan config:clear`. |
| **CSS/JS tidak muncul** | Aset belum di-build. | Jalankan `npm run build`. |
| **Tidak bisa login** | Password salah atau akun nonaktif. | Gunakan fitur Lupa Password atau minta Admin reset. |
| **Email reset password tidak terkirim** | SMTP belum dikonfigurasi. | Atur `.env` bagian MAIL, gunakan Mailtrap untuk pengujian. |
| **Error "Class not found"** | Folder `vendor` hilang. | Jalankan `composer install`. |
| **Error "Vite manifest not found"** | Aset belum di-build. | Jalankan `npm run build`. |
| **Port 8000 sudah digunakan** | Ada aplikasi lain di port tersebut. | Jalankan `php artisan serve --port=8001`. |
| **Database tidak ditemukan** | Database `bem_unsap` belum dibuat. | Buat database baru di phpMyAdmin, import `bem_unsap.sql`. |

Jika masalah berlanjut, hubungi tim pengembang melalui kontak di Lampiran.

---

## 7. Pemeliharaan & Backup

### 7.1 Backup Database
Lakukan secara berkala (misal: mingguan) untuk menghindari kehilangan data.
1. Buka `http://localhost/phpmyadmin`.
2. Pilih database `bem_unsap` → klik tab **Export** → **Go**.
3. Simpan file `.sql` di tempat aman.

### 7.2 Backup File Storage
File PDF dan gambar tersimpan di folder `storage/app/private` dan `storage/app/public`. Salin folder `storage` secara berkala.

### 7.3 Update Aplikasi
Jika ada pembaruan kode, lakukan:

```bash
composer install
npm install
npm run build
php artisan migrate
php artisan optimize:clear
```

### 7.4 Log dan Error
Jika terjadi error, periksa file `storage/logs/laravel.log` untuk melihat detail.

---

## 8. Keamanan

- **Ganti password default** segera setelah instalasi.
- **Jangan bagikan file `.env`** kepada publik (berisi kredensial database dan email).
- **Aktifkan HTTPS** saat produksi (gunakan Let's Encrypt atau sertifikat dari hosting).
- **Batasi akses ke phpMyAdmin** hanya dari localhost.
- **Lakukan backup rutin** untuk mencegah kehilangan data.
- **Jangan mengunggah file berbahaya** (aplikasi sudah memvalidasi ekstensi PDF/DOCX).

---

## 9. Lampiran

### 9.1 Akun Uji (Default)
| Peran | Email | Password |
|---|---|---|
| Admin BEM | `admin@bem.test` | `rahasia123` |
| Ormawa (HIMASI) | `himasi@bem.test` | `rahasia123` |
| Ormawa (UKM Seni) | `ukm.seni@bem.test` | `rahasia123` |

**Catatan:** Segera ganti password ini setelah serah terima.

### 9.2 Struktur Folder Penyerahan

```text
CapstoneProject-BEM/
├── PRD_BEM_UNSAP.md
├── bem_unsap.sql
├── BUKU_PANDUAN_TEKNIS_BEM_UNSAP.md
├── frontend-prototype/      (Arsip desain)
└── bem-unsap/               (Aplikasi Laravel)
    ├── app/
    ├── database/
    ├── public/
    ├── resources/
    ├── routes/
    ├── storage/
    └── ...
```

### 9.3 Kontak Dukungan
- **Tim Pengembang Capstone:** [email/WhatsApp ketua tim]
- **Admin BEM UNSAP:** [email admin]

---

**Akhir Dokumen**

*Dokumen ini disusun untuk memenuhi kebutuhan dokumentasi teknis pada proyek Capstone. Segala perubahan terhadap sistem setelah tanggal rilis harus didokumentasikan dalam revisi terpisah.*
