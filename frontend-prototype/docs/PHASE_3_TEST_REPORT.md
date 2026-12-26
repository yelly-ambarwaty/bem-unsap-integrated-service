# Laporan Pengujian Phase 3 — Dashboard Admin BEM & Integrasi Alur Kerja (Frontend Only)

**Proyek:** Sistem Informasi Layanan Terpadu BEM UNSAP Berbasis Web  
**Lingkup Pengujian:** Seluruh 10 modul `admin/*.html`, 8 modul `js/admin-*.js`, `css/admin.css`, integrasi `shared-data-service.js` + `pdf-tools.js`, serta sinkronisasi lintas Portal Publik (`index.html`, `pages/*.html`) dan Portal Ormawa (`ormawa/*.html`)  
**Tanggal Pengujian:** 2026-12-04

---

## 1. Status Pelaksanaan & Keterbatasan Verifikasi

- **Verifikasi Statis & Integritas Berkas (`Passed`):** Dijalankan langsung melalui PowerShell terhadap **23 berkas HTML** (7 publik, 6 Ormawa, 10 Admin), **4 CSS**, **27 skrip JS**, **14 berkas PDF demo**, serta **10 template ruangan (`5 DOCX + 5 PDF`)**.
- **Verifikasi Browser Langsung (`Not Tested`):** Pemeriksaan menggunakan `browser` subagent mengonfirmasi bahwa **`chrome_devtools` MCP server / alat otomasi browser tidak tersedia** di lingkungan sesi ini (`only read_file, send_message, manage_task available`). Oleh karena itu, seluruh skenario interaksi DOM langsung di Chrome/Edge, konsol runtime, pembuatan PDF di `IndexedDB`, ekspor CSV di peramban, dan inspeksi responsif (`1440px`, `1366px`, `1024px`, `768px`, `390px`, `360px`) dicatat jujur sebagai **Not Tested** hingga dijalankan manual via VS Code Live Server.

---

## 2. Ringkasan Verifikasi Statis Aktual (Source & Binary Level)

| Kode Cek | Lingkup Pemeriksaan | Status | Hasil Aktual |
|---|---|---|---|
| **ST3-01** | Inventori berkas Admin, Ormawa, Publik & Aset | **Passed** | 7 publik HTML, 6 Ormawa HTML, 10 Admin HTML (`23` total), `css/admin.css`, 8 `js/admin-*.js`, `shared-data-service.js`, `pdf-tools.js`. |
| **ST3-02** | Validitas seluruh tautan relatif & aset di 23 HTML | **Passed** | `BROKEN_REFS=0` pada seluruh `<a href>`, `<link href>`, `<script src>`, dan `<img src>`. |
| **ST3-03** | Ketersediaan & urutan skrip layanan bersama di 23 HTML | **Passed** | `MISSING_SHARED_SCRIPT=0` dan `SCRIPT_ORDER_ERRORS=0` (`demo-data.js`, `ormawa-data.js`, `pdf-tools.js` dimuat sebelum `shared-data-service.js` & `admin-service.js`). |
| **ST3-04** | Binding DOM `getElementById` per halaman Admin & kelengkapan sidebar | **Passed** | `MISSING_ADMIN_DOM_IDS=0`, `PER_PAGE_DOM_ERRORS=0` pada seluruh modul halaman tunggal & modul Admin, `ADMIN_NAV_ERRORS=0` (9 item nav + logout hadir di ke-10 HTML Admin). |
| **ST3-05** | Kebersihan UI dari kode spesifikasi teknis (`KF-*`/`KNF-*`/`KND-*`) | **Passed** | `0` kemunculan di seluruh 23 HTML antarmuka pengguna (3 kemunculan tercatat hanya di komentar developer JS pada `pdf-tools.js` & `shared-data-service.js`). |
| **ST3-06** | Kebijakan tidak ada hapus surat/arsip & tidak ada password tersimpan | **Passed** | `DELETE_LETTER_HITS=0` di modul Admin surat/arsip; `STORAGE_PW_HITS=0` pada seluruh berkas JS. |
| **ST3-07** | Validitas biner 14 PDF demo & 10 template DOCX/PDF | **Passed** | `INVALID_ASSETS=0` (header `%PDF-` dan struktur ZIP OpenXML `[Content_Types].xml` + `word/document.xml` utuh). |

---

## 3. Matriks Skenario Uji Phase 3 (Admin BEM & Integrasi Lintas Peran)

> **Keterangan Kolom:** `Status Browser` mencatat hasil eksekusi peramban nyata (**Not Tested** karena keterbatasan lingkungan), sedangkan `Kesiapan Implementasi` mencatat implementasi kode sumber yang telah dibuat dan diverifikasi secara statis.

| Test ID | Acuan Kebutuhan | Skenario Pengujian | Status Browser | Kesiapan Implementasi Kode |
|---|---|---|---|---|
| **ADM-AUTH-01** | KF-01, KNF-01 | Login `admin@demo.unsap.ac.id` (`demo1234`) mengarahkan ke `admin/dashboard.html` | **Not Tested** | Tersedia di `js/auth-preview.js` & `js/shared-data-service.js` (`loginDemo`). |
| **ADM-AUTH-02** | KF-01, KNF-01 | Akses `admin/*.html` tanpa sesi mengarahkan ke `index.html?login=required` | **Not Tested** | `requireAdminSession()` dipanggil di `js/admin-layout.js` saat `DOMContentLoaded`. |
| **ADM-AUTH-03** | KNF-01 | Pengurus Ormawa yang membuka `admin/*.html` ditolak dengan pesan **Akses Ditolak** dan tautan kembali ke `ormawa/dashboard.html` | **Not Tested** | `requireAdminSession()` mengembalikan `{ unauthorized: true }`; `renderAccessDeniedView()` merender penolakan & menghapus tautan Admin. |
| **ADM-AUTH-04** | KF-01 | Tombol **Keluar** di sidebar atau topbar Admin menghapus sesi dan kembali ke portal publik | **Not Tested** | `[data-admin-logout]` memanggil `logoutDemo(true)` di `js/admin-layout.js`. |
| **ADM-DASH-01** | KF-07, KF-10 | 7 kartu statistik (`Total`, `Terkirim`, `Peninjauan`, `Revisi`, `Disetujui`, `Akun Ormawa`, `Template Terbit`) dihitung dinamis | **Not Tested** | `getDashboardStatistics(null)` di `shared-data-service.js` & `js/admin-dashboard.js`. |
| **ADM-DASH-02** | KF-07, §4 | Antrean prioritas tidak mengubah status `Terkirim` secara diam-diam saat klik Detail; tombol **Mulai Peninjauan** eksplisit meminta konfirmasi | **Not Tested** | Dipisah antara tautan `Buka Detail` dan tombol `Mulai Peninjauan` dengan `confirmAction()`. |
| **ADM-SM-01** | KF-07, KF-10 | Pencarian, filter organisasi/jenis/status/periode, sort tanggal, paginasi, dan kartu mobile di `surat-masuk.html` | **Not Tested** | Diimplementasikan pada `js/admin-service.js` (`filterLetters`, `paginateItems`) & `js/admin-surat.js`. |
| **ADM-REV-01** | KF-07, KF-08 | Split view `detail-surat.html` menampilkan pratinjau PDF di kiri, pemilih versi (`v1`, `v2+`), informasi & timeline di kanan | **Not Tested** | Diimplementasikan di `admin/detail-surat.html` & `initAdminDetailPage()` (`js/admin-surat.js`). |
| **ADM-REV-02** | §4 State Machine | Saat status `Terkirim`, tombol Revisi & Persetujuan dikunci sampai **Mulai Peninjauan** dijalankan (`Terkirim` -> `Dalam Peninjauan`) | **Not Tested** | `renderActionPanel()` hanya merender tombol `Mulai Peninjauan`; `requestRevision()` & `approveLetter()` menolak status `Terkirim`. |
| **ADM-REV-03** | KF-08, §4 | Saat status `Dalam Peninjauan`, **Kirim Permintaan Revisi** mewajibkan catatan >= 5 karakter dan mengubah status ke `Perlu Revisi` | **Not Tested** | Validasi catatan di UI + `requestRevision()` di `shared-data-service.js` dengan modal konfirmasi. |
| **ADM-REV-04** | KF-08, §4 | Saat status `Perlu Revisi`, Admin dilarang menyetujui surat dan diminta menunggu unggahan perbaikan dari Ormawa | **Not Tested** | `renderActionPanel()` mengunci tombol aksi dan `approveLetter()` menolak status `Perlu Revisi`. |
| **ADM-REV-05** | KF-09, §4 | Saat status `Dalam Peninjauan`, **Setujui Surat & Terbitkan PDF** menghasilkan PDF berlabel `VALIDASI DEMONSTRASI - BUKAN DOKUMEN RESMI` dan menyimpan ke `IndexedDB` (`status -> Disetujui`) | **Not Tested** | `approveLetter()` memakai `BEM_PORTAL.PDF_TOOLS.generateApprovedPdfBlob()` (append halaman atau standalone sheet) lalu mengupdate state secara atomik. |
| **ADM-REV-06** | KF-07, KF-08, KF-09 | Siklus E2E Ormawa <-> Admin (`Pengajuan -> Mulai Peninjauan -> Minta Revisi -> Ormawa Unggah v2 -> Peninjauan -> Setujui -> Ormawa Unduh PDF Tervalidasi`) | **Not Tested** | Terhubung melalui satu state v3 `bem_unsap_portal_state_v3` & `IndexedDB` store `pdf_blobs`. |
| **ADM-ARSIP-01** | KF-10 | `arsip-surat.html` menampilkan seluruh arsip permanen tanpa opsi hapus (meski akun Ormawa dinonaktifkan) | **Not Tested** | `js/admin-arsip.js` memfilter seluruh `Surat_Ormawa` tanpa tombol delete; terkonfirmasi `DELETE_LETTER_HITS=0`. |
| **ADM-ARSIP-02** | KF-10, KNF-01 | **Ekspor CSV (Hasil Filter)** mengekspor baris terfilter dengan UTF-8 BOM, pengamanan formula (`=`, `+`, `-`, `@`), dan tanpa password | **Not Tested** | `escapeCsvCell()`, `buildLettersCsv()`, dan `downloadCsvFile()` di `js/admin-service.js`. |
| **ADM-AKUN-01** | KF-02 | Tambah akun Ormawa baru (`1` akun per organisasi, email unik, peran terkunci `pengurus_ormawa`, sandi uji `demo1234`) dan login dengan akun baru tersebut | **Not Tested** | `createOrmawaAccount()` di `shared-data-service.js` + `akun-ormawa.html` + `auth-preview.js`. |
| **ADM-AKUN-02** | KF-02, KNF-04 | Edit akun Ormawa mengunci field organisasi jika akun telah memiliki riwayat surat | **Not Tested** | Dicek baik di modal UI (`js/admin-akun.js`) maupun validasi layanan `updateOrmawaAccount()`. |
| **ADM-AKUN-03** | KF-02 | Nonaktifkan / Aktifkan akun Ormawa menolak login akun nonaktif tanpa menghapus riwayat `Surat_Ormawa` | **Not Tested** | `setAccountActiveStatus()` & pengecekan `is_active` pada `loginDemo()` dan `getCurrentDemoUser()`. |
| **ADM-KONTEN-01** | KF-05 | Edit Identitas Kabinet, Visi Misi, Struktur Kabinet & Kontak di `profil-kabinet.html` tersinkron ke `index.html` & `pages/profil.html` | **Not Tested** | `updateCabinetIdentity()`, CRUD `Profil_BEM`, dan dynamic getters `BEM_PORTAL.DATA`. |
| **ADM-KONTEN-02** | KF-03, KF-05 | CRUD Berita & status `Terbit/Draf` di `berita.html` tersinkron ke `index.html`, `pages/berita.html`, dan `pages/detail-berita.html` | **Not Tested** | `initBeritaAdminPage()` (`js/admin-konten.js`) + `getNewsSorted()`. |
| **ADM-KONTEN-03** | KF-04, KF-05 | CRUD Agenda Proker & status `Terbit/Draf` di `kalender-proker.html` tersinkron ke `index.html` & `pages/kalender.html` | **Not Tested** | `initKalenderAdminPage()` (`js/admin-konten.js`) + `getAgendaSorted()`. |
| **ADM-TPL-01** | KF-11, KF-12 | CRUD Template Ruangan & unggah `.docx` (OpenXML ZIP) / `.pdf` (<= 10 MB) di `template-ruangan.html` tersinkron ke `pages/template-ruangan.html` | **Not Tested** | `initAdminTemplatePage()` (`js/admin-template.js`), `validateTemplateFile()`, dan `triggerFileDownload()`. |
| **ADM-PROFIL-01** | KF-01, §2 | `profil-akun.html` mengizinkan ubah nama Admin dan mengunci email/peran/status | **Not Tested** | `initAdminProfilePage()` (`js/admin-akun.js`) memanggil `updateDemoProfile()`. |
| **ADM-RESP-01** | KNF-03 | Responsivitas desktop (`1440px`, `1366px`), tablet (`1024px`, `768px`), dan mobile (`390px`, `360px`) tanpa overflow horizontal | **Not Tested** | Aturan grid & mobile card views didefinisikan di `css/dashboard.css`, `css/ormawa.css`, dan `css/admin.css`. |

---

## 4. Daftar Uji Manual yang Disarankan via VS Code Live Server

1. Buka folder `CapstoneProject-BEM` di VS Code dan jalankan `frontend-prototype/index.html` dengan **Live Server**.
2. Uji **Pembatasan Akses**:
   - Masuk sebagai `ormawa@demo.unsap.ac.id` (`demo1234`), lalu buka `admin/dashboard.html` secara manual → pastikan tampil layar **Akses Ditolak — Halaman Khusus Admin BEM** dengan tombol kembali ke Dashboard Ormawa.
3. Uji **Siklus Peninjauan & Persetujuan PDF E2E**:
   - Masuk sebagai **Demo Admin BEM** (`admin@demo.unsap.ac.id` / `demo1234`) → verifikasi redirect ke `admin/dashboard.html`.
   - Buka `Surat Masuk` (`admin/surat-masuk.html`), pilih surat `Terkirim`, klik **Mulai Peninjauan**, lalu buka `detail-surat.html`.
   - Uji kirim permintaan revisi (pastikan catatan < 5 karakter ditolak), masuk sebagai akun Ormawa terkait untuk unggah versi 2, kembali masuk sebagai Admin BEM, klik **Mulai Peninjauan**, lalu **Setujui Surat & Terbitkan PDF** → pastikan file PDF tervalidasi terunduh baik dari panel Admin maupun panel Ormawa.
4. Uji **Arsip & Ekspor CSV**:
   - Buka `admin/arsip-surat.html`, terapkan filter status `Disetujui`, klik **Ekspor CSV (Hasil Filter)**, dan buka file `.csv` di Excel/Notepad untuk memverifikasi BOM UTF-8, kolom lengkap, dan tidak adanya kolom sandi.
5. Uji **Akun Ormawa & Konten Publik**:
   - Tambah akun Ormawa baru (mis. HMIF) di `admin/akun-ormawa.html`, keluar, dan uji login dengan email baru + `demo1234`; kemudian nonaktifkan akun tersebut dan pastikan login ditolak namun riwayat surat tetap aman di arsip.
   - Tambahkan berita/agenda/template baru di menu **Manajemen Konten** dan buka halaman publik (`index.html`, `pages/berita.html`, `pages/kalender.html`, `pages/template-ruangan.html`) untuk memastikan perubahan langsung tampil.
