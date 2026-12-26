# Laporan Pengujian Phase 2 — Dashboard Pengurus Ormawa (Frontend Only)

**Proyek:** Sistem Informasi Layanan Terpadu BEM UNSAP Berbasis Web  
**Lingkup Pengujian:** Seluruh modul `ormawa/*.html`, integrasi login & template Phase 1.3, serta regresi halaman publik  
**Tanggal Pengujian:** 2026-12-03

---

## 1. Catatan Pelaksanaan & Keterbatasan Verifikasi
- **Verifikasi Level Sumber Kode / Statis (`Passed`):** Dijalankan melalui PowerShell terhadap seluruh **13 berkas HTML** (7 publik + 6 Ormawa), seluruh skrip JS, seluruh tautan relatif, seluruh ID DOM, seluruh **10 template DOCX/PDF**, serta seluruh **14 dokumen PDF demo**.
- **Verifikasi Browser Langsung (`Not Tested`):** Tool otomasi browser (`chrome_devtools` MCP) **tidak tersedia pada sesi ini**. Oleh karena itu, skenario interaksi klik, eksekusi DOM langsung, penyimpanan `sessionStorage`/`localStorage`/`IndexedDB` di browser hidup, serta rendering viewport (`1440px`, `1366px`, `1024px`, `768px`, `390px`, `360px`) belum dieksekusi di peramban dan dicatat sebagai **Not Tested**.
- Tidak ada klaim hasil UAT mitra, skor SUS, keamanan produksi, atau persetujuan resmi.

---

## 2. Ringkasan Verifikasi Statis (Source-Level Checks)

| Cek | Lingkup | Status | Hasil Aktual |
|---|---|---|---|
| Tautan relatif & path aset semua HTML | 13 berkas HTML (`index.html`, `pages/*.html`, `ormawa/*.html`) | **Passed** | 0 tautan rusak, 0 path aset hilang, 0 anchor `#id` hilang. |
| Binding DOM `getElementById` per halaman | 6 modul Ormawa + `ormawa-layout.js` + `auth-preview.js` + `template.js` | **Passed** | 0 ID hilang (`dashboard`: 15/15, `pengajuan`: 22/22, `riwayat`: 15/15, `detail`: 36/36, `revisi`: 31/31, `profil`: 11/11). |
| Kebersihan kode kebutuhan di UI | 13 berkas HTML | **Passed** | 0 kemunculan kode teknis (`KF-*`, `KND-*`, `KNF-*`) di tampilan pengguna akhir. |
| Integritas 14 PDF demo `assets/demo-documents/` | 14 berkas `.pdf` | **Passed** | Seluruh 14 berkas memiliki header `%PDF-1.4`, trailer `%%EOF`, dan label `DATA DEMONSTRASI - BUKAN SURAT RESMI`. |
| Pemisahan password dari `sessionStorage` | `js/ormawa-service.js` | **Passed** | `sessionData` hanya menyimpan `id_user`, `id_role`, `nama_role`, `email`, dan `login_at`. |

---

## 3. Matriks Skenario Uji & Keterlacakan Kebutuhan (Traceability Matrix)

> **Catatan Status:** Pengujian di kolom Status mencerminkan status eksekusi browser aktual (`Not Tested` karena `chrome_devtools` MCP tidak tersedia), disertai status kesiapan implementasi pada kode sumber (`Siap Uji Manual`).

| Test ID | Acuan KF/KNF | Skenario Pengujian | Status Browser | Keterangan Kode Sumber |
|---|---|---|---|---|
| **AUTH-01** | KF-01 | Login akun demo Ormawa valid (`ormawa@demo.unsap.ac.id` / `ukm.musik@demo.unsap.ac.id`) mengarahkan ke `ormawa/dashboard.html` | **Not Tested** | Diimplementasikan pada `js/auth-preview.js` & `js/ormawa-service.js` (`loginDemo`). |
| **AUTH-02** | KF-01 | Kredensial tidak valid menampilkan pesan kesalahan yang jelas | **Not Tested** | Validasi format & pencocokan fixture demo tersedia di `loginDemo()`. |
| **AUTH-03** | KF-01 | Tombol Keluar menghapus sesi demo dan kembali ke `index.html` | **Not Tested** | `logoutDemo(true)` membersihkan `sessionStorage` dan mengarahkan ke `../index.html`. |
| **AUTH-04** | KF-01, KNF-01 | Akses langsung ke `ormawa/*.html` tanpa sesi mengembalikan ke `index.html?login=required` | **Not Tested** | `requireOrmawaSession()` berjalan di `ormawa-layout.js` sebelum render konten. |
| **AUTH-05** | KF-01 | Login akun demo Admin BEM (`admin@demo.unsap.ac.id`) tidak mengalihkan ke dashboard yang belum ada | **Not Tested** | Mengembalikan pesan jujur `admin_not_implemented` tanpa redirect. |
| **AUTH-06** | KF-07, KNF-01 | Organisasi A tidak dapat mengakses surat Organisasi B (mis. HIMASI mengakses `?id=7..9` milik UKM) | **Not Tested** | `getLetterById(id, currentUser.id_user)` mengembalikan status `forbidden` dan merender state Akses Ditolak. |
| **DASH-01** | KF-07, KF-10 | Statistik dashboard dihitung dari data milik organisasi aktif | **Not Tested** | `getDashboardStatistics(user.id_user)` menghitung langsung dari `Surat_Ormawa`. |
| **DASH-02** | KF-07, KF-10 | Pengajuan terbaru menampilkan nomor, jenis, perihal, tanggal, status, dan tautan detail | **Not Tested** | Dirender oleh `js/ormawa-dashboard.js` untuk 5 surat terbaru. |
| **DASH-03** | KF-08 | Panel Perlu Revisi hanya menampilkan surat berstatus `Perlu Revisi` | **Not Tested** | Memfilter `status_terkini === "Perlu Revisi"` dengan tautan langsung ke `revisi-surat.html`. |
| **SURAT-01** | KF-06 | Pengajuan valid membuat record `Terkirim`, `current_version = 1`, dan tracking awal | **Not Tested** | Diimplementasikan di `createLetter()` dan mengarah ke `detail-surat.html?id=...`. |
| **SURAT-02** | KF-06 | Nomor surat, jenis, perihal, dan file wajib terisi | **Not Tested** | Validasi form di `js/ormawa-pengajuan.js` dan `createLetter()`. |
| **SURAT-03** | KF-06 | Kategori surat di luar 3 jenis resmi ditolak | **Not Tested** | Divalidasi terhadap `JENIS_SURAT_ALLOWED`. |
| **SURAT-04** | KF-06, KNF-01 | Berkas non-PDF (ekstensi/MIME/header bukan `%PDF-`) ditolak | **Not Tested** | `validatePdfFile()` memeriksa `.pdf`, MIME, ukuran, dan 5 byte header `%PDF-`. |
| **SURAT-05** | KNF-01 | Berkas PDF melebihi 10 MB ditolak | **Not Tested** | `MAX_PDF_BYTES = 10 * 1024 * 1024` di `validatePdfFile()`. |
| **SURAT-06** | KNF-02 | Klik ganda tombol kirim tidak menggandakan pengajuan | **Not Tested** | Flag `isSubmitting` dan `submitBtn.disabled = true` diterapkan saat submit. |
| **HIST-01** | KF-10 | Pencarian nomor surat dan perihal berfungsi | **Not Tested** | Filter teks di `js/ormawa-riwayat.js`. |
| **HIST-02** | KF-10 | Filter kategori, status, periode bulan, dan urutan tanggal berfungsi | **Not Tested** | Filter multi-kriteria & sort `asc`/`desc` di `js/ormawa-riwayat.js`. |
| **HIST-03** | KNF-02 | Empty state tampil saat hasil pencarian/filter kosong | **Not Tested** | `#hist-empty` ditampilkan saat `filtered.length === 0`. |
| **HIST-04** | KF-10, KNF-01 | Riwayat hanya menampilkan surat milik organisasi yang login | **Not Tested** | `getLettersByUser(user.id_user)` memfilter `id_user`. |
| **TRACK-01** | KF-07 | Halaman detail memuat surat berdasarkan `?id=` yang valid | **Not Tested** | `initDetailSuratPage()` membaca `URLSearchParams`. |
| **TRACK-02** | KF-07, KNF-01 | ID tidak valid atau tidak ditemukan menampilkan fallback aman | **Not Tested** | Merender `#detail-error-state` jika `not_found`. |
| **TRACK-03** | KF-07, KNF-04 | Timeline kronologis menampilkan status, timestamp, aktor, catatan, dan versi | **Not Tested** | `getTrackingHistory()` + render `#detail-timeline`. |
| **TRACK-04** | KF-07, §4 | Persetujuan langsung tanpa revisi (`id_surat: 5`, `id_surat: 8`) tampil benar | **Not Tested** | `renderTrackingFlow()` menandai node `Perlu Revisi` sebagai dilewati/tidak diperlukan (`is-skipped`). |
| **TRACK-05** | KF-08, §4 | Siklus revisi berulang (`id_surat: 3`) tampil lengkap pada timeline | **Not Tested** | Histori append-only menampilkan v1 → Perlu Revisi → v2 → Perlu Revisi. |
| **TRACK-06** | KF-07 | Refresh manual / 5 detik tidak menyetujui atau mengubah status surat otomatis | **Not Tested** | Interval 5 detik & tombol Segarkan Status hanya membaca ulang state demo lokal. |
| **REV-01** | KF-08 | Aksi unggah revisi hanya muncul saat status `Perlu Revisi` | **Not Tested** | Dicek di `riwayat-surat.html`, `detail-surat.html`, dan `revisi-surat.html`. |
| **REV-02** | KF-08, §4 | Unggah revisi valid mengembalikan status dari `Perlu Revisi` ke `Terkirim` | **Not Tested** | Diimplementasikan pada `submitRevision()`. |
| **REV-03** | KF-08, KNF-04 | `current_version` bertambah (`v1` → `v2` / `v2` → `v3`) | **Not Tested** | `nextVersion = (letter.current_version || 1) + 1` di `submitRevision()`. |
| **REV-04** | KF-08, KNF-04 | Dokumen awal dan riwayat status lama tidak tertimpa/dihapus | **Not Tested** | `file_surat_pdf` tetap utuh; entri baru ditambahkan ke array `tracking_surat`. |
| **REV-05** | KF-08, §4 | Revisi untuk surat berstatus `Terkirim`, `Dalam Peninjauan`, atau `Disetujui` ditolak | **Not Tested** | `revisi-surat.html` dan `submitRevision()` memblokir status selain `Perlu Revisi`. |
| **REV-06** | KF-08, KNF-01 | Revisi surat milik organisasi lain ditolak | **Not Tested** | `getLetterById(id, user.id_user)` & `submitRevision()` memverifikasi kepemilikan. |
| **DOC-01** | KF-07, KF-09 | PDF demo bawaan di `assets/demo-documents/` dapat dipratinjau/diunduh | **Not Tested** | 14 berkas `.pdf` terverifikasi valid di disk (ST-06). |
| **DOC-02** | KF-09 | Salinan tervalidasi hanya tersedia untuk surat berstatus `Disetujui` yang memiliki file valid | **Not Tested** | `getApprovedDocument()` memeriksa `status_terkini === "Disetujui"` dan `file_tervalidasi_pdf`. |
| **DOC-03** | KF-09 | Surat belum disetujui tidak menampilkan tombol unduh salinan tervalidasi | **Not Tested** | `#detail-approved-box` tetap `hidden` bila status bukan `Disetujui`. |
| **DOC-04** | KNF-02 | Berkas unggahan lokal sementara yang tidak tersedia ditangani dengan pesan jujur | **Not Tested** | Menampilkan `#doc-unavailable-notice` saat `getLocalPdfBlobUrl()` bernilai `null`. |
| **PROFIL-01** | KF-01, §2 | Halaman profil menampilkan nama, organisasi, email, peran, dan status akun aktif | **Not Tested** | `initProfilAkunPage()` mengisi seluruh kolom dari `getCurrentDemoUser()`. |
| **PROFIL-02** | §2 | Nama lengkap penanggung jawab dapat diperbarui dan tersinkron di header | **Not Tested** | `updateDemoProfile()` memperbarui `nama_lengkap` dan elemen `[data-user-name]`. |
| **PROFIL-03** | §2 | Peran, asal organisasi, email, dan status aktif terkunci (`readonly`) | **Not Tested** | Input bertanda `readonly` dan `updateDemoProfile()` mengabaikan field terlarang. |
| **TPL-01** | KF-11 | Direktori template ruangan tetap dapat diakses dari publik maupun dashboard Ormawa | **Not Tested** | Menu sidebar mengarah ke `../pages/template-ruangan.html` dan menampilkan banner kembali ke dashboard saat sesi aktif. |
| **TPL-02** | KF-11 | Unduhan berkas DOCX dan PDF template ruangan tetap berfungsi | **Not Tested** | 10 berkas template di `assets/templates/` tidak diubah dan tautan valid. |
| **RESP-01** | KNF-03 | Tampilan dashboard pada desktop (`1440px`, `1366px`) proporsional | **Not Tested** | Layout sidebar 264px + grid statistik 5 kolom tersedia di CSS; butuh inspeksi browser. |
| **RESP-02** | KNF-03 | Tampilan dashboard pada tablet (`1024px`, `768px`) responsif tanpa tumpang tindih | **Not Tested** | Breakpoint `<= 1024px` mengubah sidebar menjadi drawer dan stack kolom grid. |
| **RESP-03** | KNF-03 | Tampilan dashboard pada mobile (`390px`, `360px`) memakai kartu mobile tanpa horizontal scroll | **Not Tested** | Breakpoint `<= 768px` mengganti `.table-responsive` dengan `.mobile-cards-list`. |
| **RESP-04** | KNF-02, KNF-03 | Navigasi sidebar, drawer mobile, dan tombol keyboard (`Tab`, `Escape`) berfungsi | **Not Tested** | Dukungan `aria-expanded`, fokus, dan `Escape` tersedia di `ormawa-layout.js` & `navigation.js`. |
| **REG-01** | KF-03, KF-04, KF-11 | Seluruh 7 halaman publik tetap utuh dan dapat dibuka | **Not Tested** | Verifikasi tautan statis lulus (ST-01); uji klik browser belum dijalankan. |
| **REG-02** | KF-01, KF-03, KF-04, KF-11 | Navigasi publik, berita, kalender, template, dan login tetap berfungsi | **Not Tested** | Skrip publik tidak dihapus; integrasi login tidak merusak alur publik. |

---

## 4. Panduan Pengujian Manual di Browser (Disarankan via VS Code Live Server)

1. Buka folder `E:\Universitas Sebelas April\Semester VII\Proyek Sistem Informasi (Capstone Project)\CapstoneProject-BEM` di **Visual Studio Code**.
2. Klik kanan `frontend-prototype/index.html` → **Open with Live Server** (disarankan agar `sessionStorage`, `localStorage`, dan `IndexedDB` berada pada origin HTTP yang konsisten).
3. Jalankan skenario **AUTH-01 s.d. AUTH-06**:
   - Klik **Masuk Portal** → klik **Demo HIMASI** (`ormawa@demo.unsap.ac.id` / `demo1234`) → klik **Masuk** → pastikan diarahkan ke `ormawa/dashboard.html`.
   - Uji akses langsung `ormawa/detail-surat.html?id=7` (surat milik UKM) → pastikan tampil pesan **Akses Ditolak**.
   - Uji klik **Keluar**, lalu coba buka langsung `ormawa/dashboard.html` → pastikan kembali ke `index.html?login=required`.
   - Uji login **Demo Admin BEM** (`admin@demo.unsap.ac.id` / `demo1234`) → pastikan muncul pesan jujur bahwa dashboard Admin belum dibuat, tanpa redirect rusak.
4. Jalankan skenario **DASH, SURAT, HIST, TRACK, REV, DOC, PROFIL, TPL**:
   - Uji unggah file non-PDF (ditolak), PDF > 10 MB (ditolak), dan PDF valid `< 10 MB` (status `Terkirim`, statistik bertambah, klik ganda dicegah).
   - Buka `detail-surat.html?id=5` (disetujui langsung tanpa revisi) dan `detail-surat.html?id=3` (siklus revisi berulang), lalu klik **Unggah Revisi** pada surat `id=3` untuk mengunggah versi 3 dan pastikan status kembali ke `Terkirim` serta v1 & v2 tetap utuh.
   - Uji unduh salinan tervalidasi pada surat `id=4` atau `id=5` dan verifikasi label `DATA DEMONSTRASI - BUKAN SURAT RESMI` di dalamnya.
   - Buka **Template Ruangan** dari sidebar dashboard dan pastikan tombol **← Kembali ke Dashboard Ormawa** muncul, lalu uji **Reset Data Demo**.
5. Uji responsif pada **DevTools (`F12` → `Ctrl+Shift+M`)** untuk lebar `1440px`, `1366px`, `1024px`, `768px`, `390px`, dan `360px`, pastikan tidak ada *console error* dan tidak ada elemen terpotong.
