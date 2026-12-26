# PRD — Sistem Informasi Layanan Terpadu BEM UNSAP Berbasis Web (FINAL)

**Capstone Project | Kelompok 1 | Sistem Informasi FTI Universitas Sebelas April**

**Status Dokumen:** Final — Baseline Implementasi Full-Stack. 
**Versi:** 2.0 
**Tanggal Rilis Final:** 9 Desember 2026

**Ringkasan Eksekusi:** 
Dokumen ini adalah versi final PRD yang telah diselaraskan dengan kondisi implementasi aktual. Aplikasi telah berhasil dibangun dari prototipe frontend (HTML/CSS/JS) menjadi aplikasi web *full-stack* menggunakan **Laravel 12**, **PHP 8.2**, **MySQL 8**, **Blade**, **Tailwind CSS**, dan **Alpine.js**. Seluruh modul utama (Publik, Ormawa, Admin), autentikasi, RBAC, alur E-Surat, validasi PDF, notifikasi, dan manajemen konten telah selesai diimplementasikan dan diuji (34 *feature tests* dengan 343 asersi LULUS). Repositori kode terbagi menjadi dua: `frontend-prototype/` (referensi desain asli) dan `bem-unsap/` (aplikasi Laravel utama).

---

## 1. Baseline dan Ruang Lingkup

**Sumber:** Proposal Kelompok 1 BAB I–VII, BAB III.docx (Tabel 3.1–3.11, Gambar 3.1–3.8), PRD Phase 4.1, serta penyesuaian teknis selama Phase 5–8.6.

**Tujuan:** Portal informasi terpusat, digitalisasi persuratan internal BEM, dan penyeragaman template surat peminjaman ruangan fakultas.

**Pendekatan:** User-Centered Design (UCD). Tiga aktor, tiga modul utama, durasi 16 pertemuan.

**Luaran Final:** Aplikasi Web Full-Stack, Blueprint SI, Dokumen Pengujian/Implementasi, BMC, dan User Manual.

### 1.1 Keputusan Implementasi Final (Mengatasi Perbedaan Dokumen)

| Perbedaan Dokumen | Keputusan Implementasi Final |
|---|---|
| Proposal menyebut aspirasi, 3 modul BAB III | Tiga modul; **tidak ada kanal aspirasi**. |
| BAB I menyebut booking ruangan | **KND-01:** Hanya ketentuan & template. Tidak ada booking/approval ruangan. |
| Tabel 3.1/3.8 menyebut surat mahasiswa pribadi | Mahasiswa/Publik hanya baca/unduh tanpa login. **Tidak ada akun/surat pribadi.** |
| RBAC menyebut status "Reject" | Tidak ada penolakan permanen. Hanya 4 status: **Terkirim, Dalam Peninjauan, Perlu Revisi, Disetujui.** |
| KF-10 menyebut surat keluar mandiri | Surat keluar BEM diimplementasikan sebagai **Arsip Mandiri BEM** (unggahan manual), bukan alur persuratan baru. |
| KF-01 (Lupa Password) belum ada | **Diimplementasikan** menggunakan Laravel Password Broker (reset via email). |
| Notifikasi dua arah | **Diimplementasikan** menggunakan data `Tracking_Surat` dan tabel `notification_reads`. |

---

## 2. Aktor dan RBAC

Sistem memiliki **tiga kategori pengguna** dengan **dua role akun terautentikasi** (`admin` dan `ormawa`).

| Fitur | Mahasiswa/Publik (Guest) | Pengurus Ormawa | Admin BEM |
|---|---|---|---|
| Profil, Kabinet, Berita, Kalender, Template | Baca & Unduh | Baca & Unduh | **CRUD** |
| Login / Logout | Tidak | Ya | Ya |
| **Ganti Password Mandiri** | Tidak | **Ya** | **Ya** |
| **Lupa Password (Reset Email)** | Tidak | **Ya** | **Ya** |
| Akun Ormawa | Tidak | Profil Sendiri | **CRUD + Reset Password** |
| E-Surat (Pengajuan, Revisi, Tracking) | Tidak | **Ya** (milik sendiri) | **Review & Validasi** |
| **Arsip Persuratan (Surat Ormawa)** | Tidak | Riwayat Sendiri | **Cari, Filter, Ekspor, Arsipkan** |
| **Arsip Mandiri BEM (Upload Manual)** | Tidak | Tidak | **CRUD** (Surat Masuk/Keluar) |
| **Catatan BEM & Surat Balasan** | Tidak | **Lihat & Unduh** | **Tulis & Unggah** |
| Lonceng Notifikasi | Tidak | Ya (status surat sendiri) | Ya (pengajuan baru & revisi) |
| Status Baca Notifikasi | Tidak | Ya | Ya |

**Aturan Keamanan:**
- HIMA/UKM **tidak dibedakan** sebagai role, filter, atau aturan akses. Semua organisasi mahasiswa berstatus tunggal: **Ormawa**.
- Tidak ada registrasi publik. Akun Ormawa dibuat oleh Admin BEM.
- Akun nonaktif tidak dapat login (middleware `EnsureUserIsActive`).
- Admin tidak dapat melihat isi *password* Ormawa (di-*hash*). Jika Ormawa lupa, ada dua jalur: (1) Lupa Password via email; (2) Admin me-*reset* password dari panel Manajemen Akun.

---

## 3. SRS dan Acceptance Criteria

| ID | Fitur | Penerimaan |
|---|---|---|
| **KF-01** | Login Multi-Role + Lupa Password | Login valid redirect sesuai role; logout; login invalid ditolak; reset password via email; ganti password mandiri. |
| **KF-02** | Manajemen Akun Ormawa | Admin CRUD akun Ormawa; email unik; aktivasi/nonaktivasi; **reset password paksa** oleh Admin. |
| **KF-03** | Profil BEM & Kontak | Visi-misi, struktur kabinet, kontak resmi tampil di portal publik **dan footer**. |
| **KF-04** | Berita & Kalender | Daftar/detail berita & agenda berdasarkan tanggal; filter kategori. |
| **KF-05** | Kelola Konten & Kategori | CRUD terpisah per kategori (Visi/Misi, Struktur Kabinet, Kontak, Berita, Agenda) dengan **sidebar navigasi khusus**. |
| **KF-06** | E-Surat | Form + unggah PDF; kategori: Undangan, Pemberitahuan, Peminjaman Inventaris; status Terkirim. |
| **KF-07** | Tracking & Notifikasi | Status terkini, timeline histori, **lonceng notifikasi in-app** dengan *badge* dan *mark-as-read*. |
| **KF-08** | Review & Revisi | Admin *preview* PDF inline; catatan revisi wajib; Ormawa unggah PDF revisi; **versi lama tetap tersimpan**. |
| **KF-09** | Validasi & Surat Balasan | Admin setujui versi terbaru → generate PDF tervalidasi; **dapat melampirkan Surat Balasan & Catatan**; Ormawa dapat unduh keduanya. |
| **KF-10** | Repositori Arsip | **Arsip Aktif vs Diarsipkan** (toggle); filter; **Ekspor CSV** (kompatibel Excel Indonesia). |
| **KF-11** | Template Ruangan | Baca ketentuan fakultas; unduh DOCX/PDF yang telah di-*publish*. |
| **KF-12** | Kelola Template | Admin CRUD template ruangan; validasi MIME/DOCX. |
| **KF-13** | Arsip Mandiri BEM *(Baru)* | Admin dapat mengunggah surat masuk/keluar BEM secara manual ke repositori terpisah (`arsip_bem`). |

---

## 4. Proses Bisnis dan State Machine

### 4.1 Alur E-Surat Ormawa (Utama)
`Ormawa Login → Ajukan Surat (PDF) → Terkirim → [Admin] Mulai Peninjauan → Dalam Peninjauan → [Admin] Minta Revisi (Catatan Wajib) → Ormawa Unggah Revisi → Terkirim → [Admin] Review Ulang → [Admin] Setujui (Opsional: Unggah Balasan & Catatan) → Disetujui → Ormawa Unduh PDF Tervalidasi & Balasan.`

**Aturan Transisi:**

| Dari | Ke | Aktor | Syarat |
|---|---|---|---|
| — | Terkirim | Ormawa | Input valid + PDF valid. |
| Terkirim | Dalam Peninjauan | Admin | — |
| Dalam Peninjauan | Perlu Revisi | Admin | Catatan wajib. |
| Perlu Revisi | Terkirim | Ormawa (Pemilik) | PDF versi baru. |
| Dalam Peninjauan | Disetujui | Admin | PDF validasi berhasil di-*generate*. |
| Disetujui | — | — | **Terminal (tidak dapat diubah)**. |

### 4.2 Alur Arsip (Baru)
- **Arsip Surat Ormawa:** Setelah disetujui, Admin dapat menekan tombol **"Arsipkan"** untuk memindahkan surat ke tab "Diarsipkan" (menghilangkannya dari antrean aktif "Surat Masuk").
- **Arsip Mandiri BEM:** Admin dapat mengunggah surat manual (Surat Masuk/Keluar) yang tidak melalui alur E-Surat Ormawa. File disimpan di *private storage* dan hanya dapat diakses oleh Admin.

### 4.3 Lonceng Notifikasi
- **Sumber:** Tabel `tracking_surat` (setiap perubahan status yang berhasil).
- **Admin:** Notifikasi muncul saat Ormawa mengajukan surat baru atau mengunggah revisi.
- **Ormawa:** Notifikasi muncul saat Admin memulai peninjauan, meminta revisi, atau menyetujui.
- **Penyimpanan Baca:** Tabel `notification_reads` dengan *composite PK* (`id_user`, `id_tracking`).
- **Sinkronisasi:** *Polling* 5 detik saat halaman aktif; *badge unread* akurat setelah *reload*.

---

## 5. Arsitektur dan Stack (Final)

**Target:** Monolit *server-rendered* modern.

| Komponen | Teknologi | Versi |
|---|---|---|
| Framework | **Laravel** | 12.x |
| Bahasa | **PHP** | 8.2.12 |
| Database | **MariaDB** (XAMPP) | 10.4.32 |
| Package Manager (PHP) | **Composer** | 2.11.3 |
| Package Manager (JS) | **npm** | 11.21.3 |
| Runtime JS | **Node.js** | 26.14.0 |
| Asset Bundler | **Vite** | 7.3.8 |
| Interaktivitas UI | **Alpine.js** | 3.x |
| Styling | **Tailwind CSS** + Custom CSS | 4.x |
| PDF Manipulation | **FPDI & FPDF** | 2.6.10 / 1.8.2 |
| Testing | **PHPUnit** | *Feature tests* (34+) |

**Keamanan:** 
- Autentikasi *session* Laravel, *password hashing* (`bcrypt`).
- *Middleware* `auth`, `active`, `role:admin`, `role:ormawa`.
- *Policy* `SuratOrmawaPolicy` (kepemilikan surat), `ArsipBemPolicy`.
- *Private Storage* untuk PDF (`storage/app/private/esurat`, `storage/app/private/arsip_bem`).
- CSRF Protection pada semua form.
- Validasi *Form Request* di sisi *server*.

---

## 6. Database (Final Schema)

Enam entitas bisnis utama + tambahan teknis. PK `bigint unsigned`, waktu disimpan UTC, tampil Asia/Jakarta.

| Tabel | Kolom Utama (Tambahan ditandai **BOLD**) |
|---|---|
| `roles` | `id_role`, `nama_role` (unik: admin/ormawa), `deskripsi` |
| `users` | `id_user`, `id_role`, `nama_lengkap`, `asal_organisasi`, `email` (unik), `password`, `is_active`, `remember_token` |
| `profil_bem` | `id_profil`, `id_user`, `kategori_konten` (visi_misi, struktur_kabinet, kontak, berita, agenda), `judul`, `isi_konten`, `tanggal_agenda`, `lampiran_media`, `is_published`, `urutan` |
| `surat_ormawa` | `id_surat`, `id_user`, `nomor_surat`, `jenis_surat`, `perihal`, `file_surat_pdf`, `status_terkini`, `tgl_pengajuan`, `file_tervalidasi_pdf`, `current_version`, `approved_at`, `approved_by`, **`is_archived`**, **`catatan_bem`**, **`file_surat_balasan`** |
| `tracking_surat` | `id_tracking`, `id_surat`, `status_tahapan`, `catatan_revisi`, `file_revisi_pdf`, `waktu_update`, `id_aktor`, `versi`, `aksi` |
| `informasi_ruangan` | `id_info`, `id_user`, `nama_fakultas`, `ketentuan_umum`, `file_template_surat`, `tgl_diperbarui`, `judul_template`, `is_published` |
| **`arsip_bem`** *(Baru)* | `id`, `nomor_surat`, `perihal`, `jenis_arsip` (enum: Surat Masuk/Keluar), `tgl_surat`, `file_pdf`, `timestamps` |
| **`notification_reads`** | `id_user` (FK), `id_tracking` (FK), `read_at`, *composite PK*. |
| `password_reset_tokens` | (Tabel bawaan Laravel untuk Lupa Password) |

**Relasi:** `roles 1:N users`; `users 1:N profil_bem, surat_ormawa, informasi_ruangan`; `surat_ormawa 1:N tracking_surat`; `surat_ormawa 1:N notification_reads`.

**Storage:**
- PDF E-Surat: `storage/app/private/esurat/` (hanya diakses via *Controller*).
- PDF Arsip BEM: `storage/app/private/arsip_bem/`.
- Gambar Konten Publik: `storage/app/public/portal_assets/` (di-*symlink* ke `public/storage`).

---

## 7. UI/UX Final

**Design System:** Navy (#0B1F3A), Gold (#F5B700), Putih, Abu-abu Netral. Font Sans-Serif. Bahasa Indonesia.

### 7.1 Halaman Publik
`/`, `/profil`, `/berita`, `/berita/{id}`, `/kalender`, `/layanan-esurat`, `/template`, `/template/{id}/unduh`, `/login`, `/forgot-password`, `/reset-password/{token}`.
- **Beranda:** Hero, Layanan, Profil, Berita (kartu), Kalender, E-Surat, Template, Footer Dinamis.
- **Footer Dinamis:** Menampilkan daftar Kontak resmi dari database.

### 7.2 Dashboard Ormawa (`/ormawa/*`)
- **Sidebar:** Dashboard, Ajukan E-Surat, Riwayat Surat, Template Ruangan, Profil Akun, Logout.
- **Topbar:** Identitas Ormawa + **Lonceng Notifikasi**.
- **Detail Surat:** Timeline *tracking*, preview PDF, tombol revisi (jika `Perlu Revisi`), tombol unduh (jika `Disetujui`), tampilan **Catatan BEM** dan **Surat Balasan**.

### 7.3 Dashboard Admin (`/admin/*`)
- **Sidebar (Manajemen Konten):** Visi & Misi, Struktur Kabinet, Kontak BEM, Berita & Pengumuman, Agenda Proker (masing-masing memiliki URL `/admin/konten?kategori=...`).
- **Topbar:** Identitas Admin + **Lonceng Notifikasi**.
- **Surat Masuk:** Hanya menampilkan surat **aktif** (`is_archived=false`). Tombol "Arsipkan".
- **Detail Surat:** *Inline preview*, aksi (Mulai Tinjau / Minta Revisi / Setujui), form persetujuan dengan **Catatan BEM** & **Upload Surat Balasan**.
- **Arsip Persuratan:** Dua tab — **"Surat Ormawa (Diarsipkan)"** dan **"Arsip Mandiri BEM"**. Filter, Pencarian, Pintasan Tanggal (Minggu Ini/Bulan Ini), **Ekspor CSV**.
- **Form Konten Dinamis (Alpine.js):** Field Tanggal/Gambar hanya muncul untuk kategori yang relevan.

---

## 8. Rute Final (Minimum)

**Publik:** `GET /, /profil, /berita, /berita/{id}, /kalender, /template, /template/{id}/unduh, /login, /forgot-password, /reset-password/{token}`; `POST /login, /forgot-password, /reset-password, /logout`.

**Ormawa (`/ormawa/*`):** `dashboard, surat, surat/create, surat/{id}, profil-akun`; `POST surat, surat/{id}/revisi, profil-akun/password`; `GET surat/{id}/dokumen/{version}, surat/{id}/balasan`.

**Admin (`/admin/*`):** 
- Surat: `dashboard, surat, surat/{id}, arsip, arsip/ekspor-csv`.
- Konten: `konten?kategori=...`, `konten/create`, `konten/{id}/edit`, `konten/{id}/toggle-publish`.
- Template: `template-ruangan`, `template-ruangan/create`, `template-ruangan/{id}/edit`.
- Akun: `akun`, `akun/create`, `akun/{id}/edit`.
- **Arsip BEM:** `arsip-bem/create`, `arsip-bem` (POST), `arsip-bem/{id}/unduh`.
- **Persetujuan:** `POST surat/{id}/tinjau, surat/{id}/minta-revisi, surat/{id}/setujui, surat/{id}/arsipkan`.
- **Dokumen:** `GET surat/{id}/dokumen/{version}, surat/{id}/dokumen-tervalidasi, surat/{id}/balasan`.

**Notifikasi (Auth):** `GET /notifications, /notifications/unread-count`; `POST /notifications/{id}/read, /notifications/read-all`.

---

## 9. Non-Fungsional dan Kendala

- **KNF-01 (Keamanan):** RBAC server, *password hashing*, CSRF, *rate limit* login, validasi MIME PDF, batas unggah 10 MB, *private storage*, *parameterized query*, cegah IDOR & *path traversal*.
- **KNF-02 (Usability):** UCD, target SUS ≥ 68 (akan diuji divisi terkait).
- **KNF-03 (Responsif):** Desktop, tablet, mobile (360px–1440px).
- **KNF-04 (Akuntabilitas):** *Timeline* & *tracking* dengan waktu, aktor, versi.
- **KND-01:** Tidak ada booking ruangan.
- **KND-02:** Durasi 16 pertemuan.
- **KND-03:** Data uji *dummy*/anonim.
- **KND-04:** User manual & pelatihan (tanggung jawab divisi terkait).

---

## 10. Pengujian dan Acceptance

| ID | Skenario Minimal |
|---|---|
| KF-01/02 | Login benar/salah; redirect role; akun nonaktif ditolak; **Lupa Password via log/email**; **Ganti Password mandiri**. |
| KF-03/04/05 | Konten publik dari DB; CRUD admin (form dinamis); *draft* tidak bocor; **Kontak muncul di Footer**. |
| KF-06/07 | Upload valid/invalid/oversize; status berubah; akses lintas akun ditolak; **Lonceng notifikasi akurat**. |
| KF-08/09 | Review; catatan wajib; revisi versi baru; transisi ilegal ditolak; **Unggah Balasan & Catatan saat setujui**; Ormawa unduh balasan. |
| KF-10 | **Arsip Aktif vs Diarsipkan**; filter; **Ekspor CSV terbuka rapi di Excel**. |
| KF-11/12 | Unduh template; CRUD; validasi *file*. |
| KF-13 *(Arsip BEM)* | Admin **unggah surat manual**; file tersimpan privat; dapat diunduh. |
| KNF-01/04 | RBAC, IDOR, *hash*, CSRF, *file private*, histori. |
| KNF-03 | Responsif & keyboard. |

**Status Pengujian Aktual (Desember 2026):**
- **34 Feature Tests** (PHPUnit) — **LULUS**.
- **343 Asersi** — **LULUS**.
- *Manual Acceptance Testing* oleh Pengembang — **LULUS** pada semua modul.

**Target full-stack:** Migrations & seeders berhasil; modul end-to-end; tidak ada *TODO* fitur inti. Pengujian formal (UAT, SUS, Black Box) menjadi tanggung jawab **Divisi Pengujian**.

---

## 11. Deliverables dan Operasi

### 11.1 Status Pengembangan
- ✅ **Phase 0–4.1:** PRD & Frontend Prototype.
- ✅ **Phase 5:** Environment Setup (Laravel 12 terinstal).
- ✅ **Phase 6:** Backend (Auth, RBAC, E-Surat, PDF, Arsip, Notifikasi, Konten).
- ✅ **Phase 7:** Full-Stack Integration (Blade migration).
- ✅ **Phase 7.6–8.6:** Final Refinements (Kategori, Arsip BEM, Balasan, CSV, Lupa Password).

### 11.2 Struktur Direktori Penyerahan
CapstoneProject-BEM/
├── PRD_BEM_UNSAP.md
├── bem_unsap.sql (Database final bersih)
├── CARA_MENJALANKAN.txt
├── frontend-prototype/ (Arsip desain asli, read-only)
└── bem-unsap/ (Aplikasi Laravel utama)

text

### 11.3 Panduan Instalasi (untuk Mitra/Tim Penguji)
1.  Instal **XAMPP (MySQL), Composer, Node.js, VS Code**.
2.  Nyalakan MySQL di XAMPP.
3.  Buat database `bem_unsap`, lalu **Import** `bem_unsap.sql`.
4.  Buka folder `bem-unsap` di VS Code.
5.  Jalankan: 
composer install
copy .env.example .env
php artisan key:generate
php artisan storage:link
npm install
npm run build
php artisan serve

text
6.  Akses `http://127.0.0.1:8000`.

### 11.4 Konfigurasi Produksi
- Ganti `APP_ENV=production`, `APP_DEBUG=false`.
- Konfigurasi SMTP asli di `.env` untuk fitur Lupa Password (contoh: Gmail *App Password*, SendGrid, atau email kampus).
- `php artisan optimize` untuk *cache* produksi.
- Dokument root diarahkan ke folder `public/`.

---

## 12. Validasi Sebelum Rilis Produksi

Sebelum diserahkan ke BEM UNSAP untuk penggunaan operasional:
1.  **Konten:** Ganti semua data *dummy* dengan konten asli (Visi/Misi, Kabinet, Berita, Agenda, Template Fakultas).
2.  **Akun:** Admin membuat akun Ormawa asli dan menonaktifkan akun uji.
3.  **Email:** Konfigurasi SMTP kampus/BEM untuk fitur Lupa Password.
4.  **Hosting:** Deploy ke server dengan HTTPS (Phase 9).
5.  **Serah Terima:** Lakukan pelatihan penggunaan aplikasi kepada Admin BEM (tanggung jawab divisi terkait).

**Kesimpulan:**
Aplikasi Sistem Informasi Layanan Terpadu BEM UNSAP telah selesai diimplementasikan sebagai aplikasi *full-stack* yang aman, fungsional, dan teruji. Dokumen ini menjadi acuan final untuk penyerahan kepada mitra dan dasar pelaporan Capstone.