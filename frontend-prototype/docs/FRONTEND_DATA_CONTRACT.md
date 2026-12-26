# Frontend Data Contract & Traceability Basis Data — Phase 2 & Phase 3

**Proyek:** Sistem Informasi Layanan Terpadu BEM UNSAP Berbasis Web  
**Lingkup Dokumen:** Kontrak struktur data bersama frontend (`js/demo-data.js`, `js/ormawa-data.js`, `js/pdf-tools.js`, `js/shared-data-service.js`, `js/admin-service.js`) dan pemetaannya ke skema **Laravel 12 / MySQL 8** pada tahap backend mendatang.

---

## 1. Entitas Bisnis Utama (Acuan PRD §6 & ERD Gambar 3.7)

Enam entitas bisnis inti dipertahankan sepenuhnya tanpa menambah tabel bisnis baru di luar baseline PRD:

| Entitas PRD | Tabel Target MySQL | Sumber Data Frontend Terintegrasi | Cakupan Fase |
|---|---|---|---|
| `Role` | `roles` | `BEM_PORTAL.ORMAWA_DATA.ROLES` | Phase 2 & 3 |
| `User` | `users` | `state.users` (`INITIAL_USERS` + CRUD Admin) | Phase 2 & 3 |
| `Profil_BEM` | `profil_bem` | `state.profil_bem` (`PROFIL_BEM` + CRUD Admin) | Phase 1.3 & 3 |
| `Surat_Ormawa` | `surat_ormawa` | `state.surat_ormawa` (`INITIAL_SURAT_ORMAWA` + alur E-Surat) | Phase 2 & 3 |
| `Tracking_Surat` | `tracking_surat` | `state.tracking_surat` (`INITIAL_TRACKING_SURAT` + log audit Admin/Ormawa) | Phase 2 & 3 |
| `Informasi_Ruangan` | `informasi_ruangan` | `state.informasi_ruangan` (`INFORMASI_RUANGAN` + CRUD Admin) | Phase 1.3, 2 & 3 |

Relasi yang dipertahankan:
- `Role` 1 : N `User` (`users.id_role → roles.id_role`)
- `User` 1 : N `Surat_Ormawa` (`surat_ormawa.id_user → users.id_user`)
- `Surat_Ormawa` 1 : N `Tracking_Surat` (`tracking_surat.id_surat → surat_ormawa.id_surat`)
- `User` 1 : N `Profil_BEM` & `Informasi_Ruangan` (`id_user` pencatat Admin BEM terhubung ke kolom `users.id_user`)

---

## 2. Pemetaan Atribut & Aturan Bisnis per Entitas

### A. `Role` → `roles`
- `1`: `admin_bem` (Akses Dashboard Admin BEM: E-Surat, Arsip, Akun Ormawa, Konten, Template Ruangan)
- `2`: `pengurus_ormawa` (Akses Dashboard Ormawa: Pengajuan, Riwayat, Tracking, Revisi, Unduh PDF)
- `3`: `mahasiswa` (Pengakses portal publik & direktori template tanpa login)

### B. `User` → `users`
- Kolom inti: `id_user`, `id_role`, `nama_lengkap`, `asal_organisasi` (null untuk Admin; unik 1 organisasi per akun Ormawa), `email` (unik), `is_active` (boolean).
- Kata sandi demonstrasi (`demo1234` / fixture `DEMO_AUTH_FIXTURES`) **tidak pernah** disimpan ke `localStorage` atau `sessionStorage`. Pada backend Laravel wajib di-hash dengan `bcrypt`/`Argon2id`.
- Penambahan akun oleh Admin BEM mengunci `id_role = 2` (`pengurus_ormawa`), dan perubahan `asal_organisasi` dilarang jika user sudah memiliki entri `Surat_Ormawa`.

### C. `Surat_Ormawa` → `surat_ormawa` & `Tracking_Surat` → `tracking_surat`
- Kategori resmi surat (`JENIS_SURAT_ALLOWED`): `Surat Undangan`, `Surat Pemberitahuan`, `Surat Peminjaman Barang/Inventaris BEM`.
- Transisi Status State Machine:
  1. Pengajuan baru / unggah revisi → `Terkirim`
  2. Admin memulai pemeriksaan (`startReview`) → `Dalam Peninjauan`
  3. Admin meminta revisi dengan catatan wajib >= 5 karakter (`requestRevision`) → `Perlu Revisi`
  4. Ormawa mengunggah perbaikan (`submitRevision`) → versi bertambah + status kembali ke `Terkirim`
  5. Admin menyetujui (`approveLetter`, hanya dari `Dalam Peninjauan`) → menerbitkan `file_tervalidasi_pdf` berlabel `"VALIDASI DEMONSTRASI - BUKAN DOKUMEN RESMI"`, mencatat `approved_at` & `approved_by`, dan mengubah status menjadi `Disetujui`.
- Catatan surat dan timeline bersifat **append-only / permanen** dan tidak dapat dihapus.

### D. `Profil_BEM` → `profil_bem` & `Informasi_Ruangan` → `informasi_ruangan`
- `Profil_BEM` menampung kategori: `visi_misi`, `struktur_kabinet`, `kontak`, `berita`, `agenda` plus objek `cabinet_identity` untuk nama organisasi, nama kabinet, periode, dan teks pengenalan.
- Atribut presentasi publik tambahan: `is_published` (boolean `Terbit/Draf`), `tgl_diperbarui_display`, `unggulan`, `ringkasan`, `kelompok_struktur`, `waktu_pelaksanaan`, `lokasi`, `penyelenggara`.
- `Informasi_Ruangan` menyimpan pedoman fakultas dan berkas contoh format surat (`.docx` OpenXML & `.pdf`), dibaca secara reaktif oleh `index.html`, `pages/template-ruangan.html`, dan dikelola di `admin/template-ruangan.html`.

---

## 3. Abstraksi Service Frontend & Rancangan Integrasi Backend Laravel

### Layanan Bersama (`js/shared-data-service.js`) & Layanan Admin (`js/admin-service.js`)
- `loginDemo()` / `logoutDemo()` / `getCurrentDemoUser()` / `requireAdminSession()` → Laravel Session Auth + Role Middleware (`admin_bem`, `pengurus_ormawa`)
- `getAllLetters()` / `startReview()` / `requestRevision()` / `approveLetter()` → `Admin/SuratController` + `DB::transaction` + generator PDF validasi server (FPDI/Dompdf)
- `buildLettersCsv()` → `GET /admin/arsip/export-csv` dengan CSV formula injection guard & streaming UTF-8 BOM
- `createOrmawaAccount()` / `updateOrmawaAccount()` / `setAccountActiveStatus()` → `Admin/AkunOrmawaController`
- `updateCabinetIdentity()` / `createProfilContent()` / `updateProfilContent()` / `setProfilPublishStatus()` / `deleteProfilContent()` → `Admin/KontenPortalController`
- `saveTemplateWithFiles()` / `setTemplatePublishStatus()` / `deleteTemplateInfo()` → `Admin/TemplateRuanganController`

---

## 4. Skema Penyimpanan Lokal Browser (Prototype Only)

- **State Terpadu (`localStorage`):** `bem_unsap_portal_state_v3` (berisi `cabinet_identity`, `users` tanpa password, `surat_ormawa`, `tracking_surat`, `profil_bem`, `informasi_ruangan`, `documents_meta`).
  - Migrasi otomatis dilakukan satu kali apabila ditemukan state lama Phase 2 (`bem_unsap_phase2_state_v1`).
- **Sesi Aktif (`sessionStorage`):** `bem_unsap_demo_session_v1` (hanya `{ id_user, id_role, nama_role, email, login_at }`).
- **Penyimpanan Berkas Biner Sementara (`IndexedDB`):** Database `bem_unsap_demo_files_v1`, object store `pdf_blobs` — menyimpan berkas PDF pengajuan, PDF revisi, PDF tervalidasi yang diterbitkan Admin, serta unggahan template `.docx`/`.pdf` dengan kunci `local-idb://...`.
- **Reset Data Demo:** `resetDemoData()` mengembalikan seluruh store di `bem_unsap_portal_state_v3` dan `pdf_blobs` ke data demo awal.
