# Laporan Pengujian Frontend — Phase 1.3 (Public Pages & Template Directory)

**Proyek:** Sistem Informasi Layanan Terpadu BEM UNSAP Berbasis Web  
**Direktori Diuji:** `frontend-prototype/`  
**Tanggal Pengujian:** 2026-12-03

---

## 1. Catatan Metodologi & Keterbatasan Lingkungan
- Pengujian **level sumber kode / statis** dijalankan melalui PowerShell pada seluruh berkas HTML, CSS, JavaScript, SVG, serta berkas unduhan `.docx` dan `.pdf`.
- **Otomasi browser (`chrome_devtools` MCP) tidak tersedia pada sesi ini** (tool browser melaporkan server MCP `chrome_devtools` tidak terhubung). Oleh karena itu, seluruh pengujian visual viewport, interaksi klik di DOM hidup, serta pembacaan *browser console* dicatat jujur sebagai **Not Tested** dan dilengkapi panduan pengujian manual di Bagian 4.
- Dokumen ini tidak menyertakan klaim penerimaan UAT ataupun skor SUS.

---

## 2. Hasil Verifikasi Level Sumber Kode (Static Checks)

| ID | Aspek Pengujian | Lingkup | Status | Hasil Aktual |
|---|---|---|---|---|
| ST-01 | Validitas tautan relatif & path aset | 7 berkas HTML (`index.html` + `pages/*.html`) | **Passed** | 0 tautan atau path aset (`href`/`src`) yang hilang; seluruh halaman di `pages/` merujuk `../styles.css`, `../assets/...`, dan `../js/...` dengan benar. |
| ST-02 | Validitas anchor `#id` intra-halaman | 7 berkas HTML | **Passed** | Seluruh target `#id` (skip link, tab/section anchor, kontak) tersedia di halaman terkait. |
| ST-03 | Konsistensi DOM ID pada JavaScript | `app.js`, `js/navigation.js`, `js/auth-preview.js`, `js/profil.js`, `js/berita.js`, `js/kalender.js`, `js/template.js` | **Passed** | 0 ID hilang pada seluruh halaman target (`app.js`: 5/5, `profil.js`: 13/13, `kalender.js`: 7/7, `template.js`: 5/5, `berita.js`: 10/10, skrip bersama: 0 hilang). |
| ST-04 | Kompatibilitas eksekusi langsung (`file://`) | Seluruh berkas JS | **Passed** | 0 pemanggilan `fetch()`, 0 `import`/`export` ES module; seluruh dataset dimuat melalui `<script>` lokal biasa. |
| ST-05 | Keamanan & kebersihan dokumentasi publik | Seluruh berkas HTML & JS | **Passed** | 0 kemunculan `KF-*`, `KND-*`, `RBAC`, `As-Is`, `To-Be`, `Laravel`, `tracking_surat`, `/admin/dashboard`, `/ormawa/dashboard`, `localStorage`, atau `sessionStorage`. |
| ST-06 | Integritas berkas unduhan DOCX & PDF | `assets/templates/*` (10 berkas) | **Passed** | 5 berkas `.docx` terverifikasi sebagai paket ZIP OpenXML valid (`[Content_Types].xml`, `_rels/.rels`, `word/document.xml`); 5 berkas `.pdf` terverifikasi memiliki header `%PDF-1.4` dan trailer `%%EOF`. |

---

## 3. Matriks Pengujian Browser & Responsif (Interactive / Visual Checks)

| ID | Skenario Uji | Status | Catatan |
|---|---|---|---|
| BR-01 | Pemuatan halaman & *console error* pada seluruh 7 halaman (`index.html`, `profil.html`, `berita.html`, `detail-berita.html?id=1`, `detail-berita.html?id=999`, `kalender.html`, `layanan-esurat.html`, `template-ruangan.html`) via `file://` dan Live Server | **Not Tested** | Memerlukan eksekusi manual di Chrome/Edge karena `chrome_devtools` MCP tidak tersedia. |
| BR-02 | Tombol CTA beranda (`Ajukan E-Surat` membuka modal login; `Lihat Program Kerja` menuju `pages/kalender.html`) | **Not Tested** | Binding DOM terverifikasi di sumber kode (`[data-open-login="esurat"]`, `href="pages/kalender.html"`), eksekusi klik browser belum diuji. |
| BR-03 | Render profil kelembagaan, visi-misi, struktur kabinet, & kontak pada `pages/profil.html` | **Not Tested** | Render dinamis oleh `js/profil.js` terverifikasi secara statis; tampilan browser belum diuji. |
| BR-04 | Pencarian berita, filter kategori, empty state, & detail artikel `?id=` pada `pages/berita.html` dan `pages/detail-berita.html` | **Not Tested** | Logika filter/pencarian/ID fallback terverifikasi secara statis di `js/berita.js`; uji klik browser belum dijalankan. |
| BR-05 | Kalender bulanan (navigasi bulan sebelumnya/berikutnya, `Hari Ini`, sorot tanggal agenda, panel tanggal dipilih, empty state, modal detail) pada `pages/kalender.html` | **Not Tested** | Perhitungan `Date` & grid 7 kolom terverifikasi di `js/kalender.js` dan `styles.css`; interaksi browser belum diuji. |
| BR-06 | Filter fakultas, pencarian template, pratinjau surat, & unduhan file `.docx`/`.pdf` nyata pada `pages/template-ruangan.html` | **Not Tested** | File biner `.docx`/`.pdf` terverifikasi valid di disk; dialog unduhan browser & pembukaan di Word/PDF viewer belum diuji. |
| BR-07 | Modal login lintas seluruh halaman (validasi email/sandi, toggle `Lihat`/`Sembunyi`, isi akun demo, `Escape` untuk tutup, fokus kembali) | **Not Tested** | Implementasi ada di `js/auth-preview.js` & `js/navigation.js`; uji keyboard & layar sempit browser belum dijalankan. |
| BR-08 | Tata letak responsif & tanpa horizontal overflow pada `1440px`, `1366px`, `1024px`, `768px`, `390px`, dan `360px` | **Not Tested** | Media query tersedia di `styles.css` (termasuk penyederhanaan indikator kalender pada `<= 600px`), verifikasi visual browser belum dijalankan. |

---

## 4. Panduan Pengujian Manual di Browser & VS Code

1. Buka folder `E:\Universitas Sebelas April\Semester VII\Proyek Sistem Informasi (Capstone Project)\CapstoneProject-BEM` di **Visual Studio Code**.
2. Uji mode **`file://`**: klik kanan `frontend-prototype/index.html` → *Reveal in File Explorer* → buka dengan Chrome atau Edge.
3. Uji mode **Live Server** (opsional): buka `frontend-prototype/index.html` di VS Code lalu klik **Go Live** di status bar.
4. Buka **DevTools (`F12`)** dan periksa tab **Console** di setiap halaman berikut untuk memastikan tidak ada error merah:
   - `index.html`
   - `pages/profil.html`
   - `pages/berita.html`
   - `pages/detail-berita.html?id=1` dan `pages/detail-berita.html?id=999`
   - `pages/kalender.html`
   - `pages/layanan-esurat.html`
   - `pages/template-ruangan.html`
5. Aktifkan **Toggle Device Toolbar (`Ctrl+Shift+M`)** dan uji lebar `1440px`, `1366px`, `1024px`, `768px`, `390px`, serta `360px` pada seluruh halaman:
   - Pastikan tidak ada scroll horizontal (`document.documentElement.scrollWidth <= window.innerWidth`).
   - Pastikan menu hamburger terbuka/tertutup rapi di `<= 960px` dan tidak ada tombol yang terpotong pada modal login maupun grid kalender `360px`.
6. Uji unduhan file `template-ruangan-fti-demo.docx` (buka dengan Microsoft Word / LibreOffice Writer) dan `template-ruangan-fti-demo.pdf` (buka dengan browser / PDF viewer) untuk memastikan dokumen terbaca normal.
