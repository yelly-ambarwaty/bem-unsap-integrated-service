(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  // Shared temporary frontend fixtures aligned with PRD Section 6 entities:
  // - Profil_BEM (id_profil, kategori_konten, judul, isi_konten, tanggal_agenda, lampiran_media)
  // - Informasi_Ruangan (id_info, nama_fakultas, ketentuan_umum, judul_template, file_template_surat, tgl_diperbarui)
  // Additional presentation properties are documented inline for UI rendering.

  const CABINET_IDENTITY = {
    nama_organisasi: "Badan Eksekutif Mahasiswa Universitas Sebelas April (BEM UNSAP)",
    nama_kabinet: "Kabinet BEM UNSAP (Identitas Resmi Menunggu Penetapan)",
    periode: "Periode Kepengurusan 2026 / 2027",
    pengenalan:
      "Badan Eksekutif Mahasiswa Universitas Sebelas April (BEM UNSAP) merupakan lembaga eksekutif kemahasiswaan tingkat universitas yang mengoordinasikan program kerja lintas fakultas, membina sinergi organisasi mahasiswa (Ormawa), serta menyediakan layanan administrasi kemahasiswaan secara tertib dan transparan."
  };

  const PROFIL_BEM = [
    // =========================================================================
    // 1. Berita & Kegiatan (kategori_konten: "berita") — id_profil 1..5
    // =========================================================================
    {
      id_profil: 1,
      kategori_konten: "berita",
      judul: "Penataan Layanan Persuratan Digital bagi Pengurus Ormawa",
      isi_konten:
        "BEM UNSAP menyiapkan layanan E-Surat untuk mempermudah pengurus organisasi mahasiswa (Ormawa) dalam mengajukan surat undangan, surat pemberitahuan, serta permohonan peminjaman barang atau inventaris BEM.\n\nSetiap dokumen diunggah dalam format PDF oleh pengurus organisasi yang terdaftar. Setelah masuk dengan status Terkirim, berkas diperiksa oleh Sekretariat BEM (Dalam Peninjauan). Apabila terdapat perbaikan redaksi atau lampiran, pengurus menerima catatan revisi (Perlu Revisi) sebelum mengunggah versi perbaikan dan kembali ditinjau hingga Disetujui dengan salinan PDF bertanda validasi internal.",
      tanggal_agenda: null,
      lampiran_media: "assets/hero-campus-placeholder.svg",
      // Presentation fields
      kategori_berita: "Administrasi",
      tgl_publikasi: "2026-12-02",
      tgl_publikasi_display: "02 Des 2026 · 09:00 WIB",
      ringkasan:
        "Pengurus organisasi mahasiswa dapat memantau perkembangan pengajuan surat undangan, pemberitahuan, dan peminjaman inventaris BEM secara terpusat.",
      penulis: "Sekretariat BEM UNSAP",
      unggulan: true
    },
    {
      id_profil: 2,
      kategori_konten: "berita",
      judul: "Ketersediaan Pedoman & Format Surat Peminjaman Ruangan",
      isi_konten:
        "Seluruh mahasiswa dan panitia kegiatan dapat mengakses direktori ketentuan dan template peminjaman ruangan tanpa perlu masuk akun.\n\nMelalui halaman Template Ruangan, pengguna memilih fakultas tujuan, membaca ketentuan administratif yang berlaku, lalu mengunduh template surat berformat DOCX atau PDF. Portal ini tidak melayani pemesanan jadwal ruang maupun persetujuan ruangan daring; izin pemakaian ruangan diajukan langsung kepada pihak fakultas terkait.",
      tanggal_agenda: null,
      lampiran_media: "assets/hero-campus-placeholder.svg",
      kategori_berita: "Pengumuman",
      tgl_publikasi: "2026-11-29",
      tgl_publikasi_display: "29 Nov 2026 · 14:30 WIB",
      ringkasan:
        "Mahasiswa dan publik dapat membaca ketentuan tiap fakultas dan mengunduh format surat ruangan secara terbuka melalui menu Template Ruangan.",
      penulis: "Kementerian Sarana Prasarana",
      unggulan: false
    },
    {
      id_profil: 3,
      kategori_konten: "berita",
      judul: "Rapat Koordinasi Kalender Program Kerja Bersama Ormawa",
      isi_konten:
        "BEM UNSAP menyelenggarakan rapat koordinasi bersama perwakilan organisasi mahasiswa (Ormawa) untuk menyelaraskan agenda kegiatan kemahasiswaan tingkat universitas dan fakultas.\n\nSeluruh agenda yang telah ditetapkan dipublikasikan melalui halaman Kalender Proker agar mahasiswa dan pengurus organisasi dapat memantau jadwal kegiatan tanpa benturan waktu pelaksanaan.",
      tanggal_agenda: null,
      lampiran_media: "assets/hero-campus-placeholder.svg",
      kategori_berita: "Kegiatan",
      tgl_publikasi: "2026-11-25",
      tgl_publikasi_display: "25 Nov 2026 · 10:15 WIB",
      ringkasan:
        "Penyelarasan agenda kegiatan tingkat universitas dan fakultas untuk menjaga ketertiban jadwal program kerja kemahasiswaan.",
      penulis: "Kementerian Dalam Negeri",
      unggulan: false
    },
    {
      id_profil: 4,
      kategori_konten: "berita",
      judul: "Pemutakhiran Data Kontak Sekretariat & Jam Pelayanan Ormawa",
      isi_konten:
        "Dalam rangka meningkatkan ketertiban layanan administrasi kemahasiswaan, Sekretariat BEM UNSAP menyampaikan informasi jadwal pelayanan administrasi bagi pengurus organisasi mahasiswa.\n\nPengurus Ormawa yang membutuhkan aktivasi akun atau konfirmasi administrasi inventaris BEM dapat menghubungi Sekretariat BEM UNSAP pada jam pelayanan.",
      tanggal_agenda: null,
      lampiran_media: "assets/hero-campus-placeholder.svg",
      kategori_berita: "Pengumuman",
      tgl_publikasi: "2026-11-18",
      tgl_publikasi_display: "18 Nov 2026 · 11:00 WIB",
      ringkasan:
        "Informasi jadwal pelayanan Sekretariat BEM UNSAP untuk aktivasi akun Ormawa dan koordinasi administrasi kegiatan.",
      penulis: "Kementerian Kominfo",
      unggulan: false
    },
    {
      id_profil: 5,
      kategori_konten: "berita",
      judul: "Panduan Pengajuan Peminjaman Barang & Inventaris BEM UNSAP",
      isi_konten:
        "Organisasi mahasiswa yang memerlukan dukungan perlengkapan atau inventaris milik BEM UNSAP diwajibkan melampirkan surat permohonan resmi melalui layanan E-Surat dengan kategori Peminjaman Barang/Inventaris BEM.\n\nPastikan tanggal pemakaian, daftar barang, dan nama penanggung jawab tercantum jelas pada dokumen PDF sebelum dikirim untuk peninjauan.",
      tanggal_agenda: null,
      lampiran_media: "assets/hero-campus-placeholder.svg",
      kategori_berita: "Administrasi",
      tgl_publikasi: "2026-11-12",
      tgl_publikasi_display: "12 Nov 2026 · 13:45 WIB",
      ringkasan:
        "Ketentuan pengajuan surat peminjaman perlengkapan dan inventaris BEM UNSAP bagi panitia kegiatan organisasi mahasiswa.",
      penulis: "Bendahara & Inventaris BEM",
      unggulan: false
    },

    // =========================================================================
    // 2. Visi & Misi (kategori_konten: "visi_misi") — id_profil 10..11
    // =========================================================================
    {
      id_profil: 10,
      kategori_konten: "visi_misi",
      judul: "Visi BEM UNSAP",
      isi_konten:
        "Menjadi Pusat Koordinasi Kemahasiswaan yang Kolaboratif, Transparan, dan Tertib Administrasi Digital di Lingkungan Universitas Sebelas April.",
      tanggal_agenda: null,
      lampiran_media: null,
      ringkasan:
        "Mendorong tata kelola organisasi kemahasiswaan Universitas Sebelas April yang akuntabel, terbuka dalam informasi program kerja, serta responsif melayani kebutuhan Ormawa."
    },
    {
      id_profil: 11,
      kategori_konten: "visi_misi",
      judul: "Misi BEM UNSAP",
      isi_konten:
        "1. Menyediakan portal informasi terpusat mengenai profil, berita, dan agenda program kerja BEM UNSAP.\n2. Menghadirkan layanan pengajuan surat organisasi mahasiswa yang tertelusur dan terdokumentasi rapi.\n3. Menyeragamkan pedoman dan template surat peminjaman ruangan sesuai ketentuan tiap fakultas.\n4. Memperkuat sinergi antar lembaga kemahasiswaan di lingkungan Universitas Sebelas April.",
      tanggal_agenda: null,
      lampiran_media: null,
      misi_list: [
        "Menyediakan portal informasi terpusat mengenai profil, berita, dan agenda program kerja BEM UNSAP.",
        "Menghadirkan layanan pengajuan surat organisasi mahasiswa yang tertelusur dan terdokumentasi rapi.",
        "Menyeragamkan pedoman dan template surat peminjaman ruangan sesuai ketentuan tiap fakultas.",
        "Memperkuat sinergi antar lembaga kemahasiswaan di lingkungan Universitas Sebelas April."
      ]
    },

    // =========================================================================
    // 3. Struktur Kabinet (kategori_konten: "struktur_kabinet") — id_profil 12..19
    // =========================================================================
    {
      id_profil: 12,
      kategori_konten: "struktur_kabinet",
      judul: "Presiden Mahasiswa",
      isi_konten: "Koordinator umum arah kebijakan organisasi dan representasi kemahasiswaan.",
      tanggal_agenda: null,
      lampiran_media: null,
      inisial: "PM",
      divisi: "Pengurus Inti",
      kelompok_struktur: "Pimpinan Inti"
    },
    {
      id_profil: 13,
      kategori_konten: "struktur_kabinet",
      judul: "Wakil Presiden Mahasiswa",
      isi_konten: "Pengawasan sinergi antar kementerian serta koordinasi lembaga mahasiswa.",
      tanggal_agenda: null,
      lampiran_media: null,
      inisial: "WP",
      divisi: "Pengurus Inti",
      kelompok_struktur: "Pimpinan Inti"
    },
    {
      id_profil: 14,
      kategori_konten: "struktur_kabinet",
      judul: "Sekretaris Kabinet",
      isi_konten: "Pengelolaan tata naskah, peninjauan surat masuk Ormawa, dan arsip organisasi.",
      tanggal_agenda: null,
      lampiran_media: null,
      inisial: "SK",
      divisi: "Kesekretariatan",
      kelompok_struktur: "Administrasi & Keuangan"
    },
    {
      id_profil: 15,
      kategori_konten: "struktur_kabinet",
      judul: "Bendahara Umum",
      isi_konten: "Pengelolaan administrasi keuangan kegiatan dan inventaris BEM.",
      tanggal_agenda: null,
      lampiran_media: null,
      inisial: "BU",
      divisi: "Keuangan & Inventaris",
      kelompok_struktur: "Administrasi & Keuangan"
    },
    {
      id_profil: 16,
      kategori_konten: "struktur_kabinet",
      judul: "Kementerian Kominfo",
      isi_konten: "Pengelolaan publikasi berita, profil organisasi, dan kalender program kerja.",
      tanggal_agenda: null,
      lampiran_media: null,
      inisial: "KM",
      divisi: "Informasi & Publikasi",
      kelompok_struktur: "Kementerian"
    },
    {
      id_profil: 17,
      kategori_konten: "struktur_kabinet",
      judul: "Kementerian Dalam Negeri",
      isi_konten: "Pembinaan komunikasi bersama organisasi mahasiswa (Ormawa) di lingkungan UNSAP.",
      tanggal_agenda: null,
      lampiran_media: null,
      inisial: "DN",
      divisi: "Koordinasi Ormawa",
      kelompok_struktur: "Kementerian"
    },
    {
      id_profil: 18,
      kategori_konten: "struktur_kabinet",
      judul: "Kementerian Sarana Prasarana",
      isi_konten: "Pembaruan informasi pedoman fasilitas dan format surat peminjaman ruangan.",
      tanggal_agenda: null,
      lampiran_media: null,
      inisial: "SP",
      divisi: "Inventaris & Pedoman",
      kelompok_struktur: "Kementerian"
    },
    {
      id_profil: 19,
      kategori_konten: "struktur_kabinet",
      judul: "Kementerian PSDM",
      isi_konten: "Penyelenggaraan program kaderisasi dan pengembangan kapasitas mahasiswa.",
      tanggal_agenda: null,
      lampiran_media: null,
      inisial: "PS",
      divisi: "Pengembangan Mahasiswa",
      kelompok_struktur: "Kementerian"
    },

    // =========================================================================
    // 4. Kontak Resmi (kategori_konten: "kontak") — id_profil 20
    // =========================================================================
    {
      id_profil: 20,
      kategori_konten: "kontak",
      judul: "Sekretariat BEM UNSAP",
      isi_konten:
        "Pengurus Ormawa yang belum memiliki akun layanan E-Surat dapat menghubungi Sekretariat BEM UNSAP untuk aktivasi akun organisasi.",
      tanggal_agenda: null,
      lampiran_media: null,
      alamat: "Sekretariat BEM Universitas Sebelas April (Gedung PKM UNSAP)",
      email_demo: "Alamat email resmi sekretariat akan diperbarui oleh Admin BEM",
      jam_layanan: "Mengikuti jadwal operasional Sekretariat BEM"
    },

    // =========================================================================
    // 5. Kalender Program Kerja (kategori_konten: "agenda") — id_profil 21..26
    // =========================================================================
    {
      id_profil: 21,
      kategori_konten: "agenda",
      judul: "Rapat Persiapan Portal Layanan Informasi BEM",
      isi_konten:
        "Koordinasi internal tim sekretariat dan bidang kominfo untuk pemutakhiran konten berita, agenda, dan panduan administrasi semester berjalan.",
      tanggal_agenda: "2026-12-03",
      lampiran_media: null,
      waktu_pelaksanaan: "13.00 – 15.00 WIB",
      lokasi: "Ruang Sekretariat PKM UNSAP",
      penyelenggara: "Kementerian Kominfo & Sekretariat"
    },
    {
      id_profil: 22,
      kategori_konten: "agenda",
      judul: "Sosialisasi Tata Naskah & Administrasi E-Surat Ormawa",
      isi_konten:
        "Pendampingan penyusunan surat resmi dan tata cara pengajuan dokumen digital bagi sekretaris organisasi mahasiswa Universitas Sebelas April.",
      tanggal_agenda: "2026-12-10",
      lampiran_media: null,
      waktu_pelaksanaan: "09.00 – 12.00 WIB",
      lokasi: "Aula Kampus 1 UNSAP",
      penyelenggara: "Sekretariat BEM UNSAP"
    },
    {
      id_profil: 23,
      kategori_konten: "agenda",
      judul: "Forum Komunikasi Pimpinan Ormawa UNSAP",
      isi_konten:
        "Evaluasi program kerja akhir semester serta penyelarasan agenda kegiatan kemahasiswaan lintas fakultas.",
      tanggal_agenda: "2026-12-18",
      lampiran_media: null,
      waktu_pelaksanaan: "13.30 – 16.00 WIB",
      lokasi: "Ruang Rapat PKM UNSAP",
      penyelenggara: "Kementerian Dalam Negeri"
    },
    {
      id_profil: 24,
      kategori_konten: "agenda",
      judul: "Workshop Kepemimpinan & Manajemen Kegiatan Mahasiswa",
      isi_konten:
        "Pelatihan perencanaan program kerja, tata kelola kepanitiaan, dan tertib administrasi kegiatan bagi pengurus muda Ormawa.",
      tanggal_agenda: "2026-12-23",
      lampiran_media: null,
      waktu_pelaksanaan: "08.30 – 12.30 WIB",
      lokasi: "Gedung Serbaguna Kampus UNSAP",
      penyelenggara: "Kementerian PSDM"
    },
    {
      id_profil: 25,
      kategori_konten: "agenda",
      judul: "Pekan Pengenalan Layanan Kemahasiswaan Terpadu",
      isi_konten:
        "Sosialisasi pemanfaatan portal informasi BEM dan panduan administrasi kegiatan bagi mahasiswa dan panitia kegiatan.",
      tanggal_agenda: "2027-01-14",
      lampiran_media: null,
      waktu_pelaksanaan: "08.30 – 11.30 WIB",
      lokasi: "Gedung FTI UNSAP",
      penyelenggara: "Kementerian Kominfo"
    },
    {
      id_profil: 26,
      kategori_konten: "agenda",
      judul: "Inventarisasi & Pemeriksaan Kelayakan Sarana Ormawa",
      isi_konten:
        "Pendataan berkala barang inventaris milik BEM yang dapat dipinjamkan untuk kegiatan organisasi mahasiswa pada awal tahun.",
      tanggal_agenda: "2027-01-22",
      lampiran_media: null,
      waktu_pelaksanaan: "10.00 – 14.00 WIB",
      lokasi: "Gudang Inventaris PKM UNSAP",
      penyelenggara: "Kementerian Sarana Prasarana"
    }
  ];

  // PRD Entity: Informasi_Ruangan (id_info, nama_fakultas, ketentuan_umum, judul_template, file_template_surat, tgl_diperbarui)
  const INFORMASI_RUANGAN = [
    {
      id_info: 1,
      kode_fakultas: "FTI",
      nama_fakultas: "Fakultas Teknologi Informasi",
      ketentuan_umum: [
        "Ajukan surat tercetak langsung ke Bagian Tata Usaha FTI minimal 5 hari kerja sebelum kegiatan berlangsung.",
        "Lampirkan susunan acara singkat serta identitas penanggung jawab kegiatan (nama, NIM, dan kontak aktif).",
        "Konfirmasi ketersediaan ruang kelas atau laboratorium dilakukan langsung ke staf Tata Usaha FTI.",
        "Jaga kebersihan serta kembalikan kondisi perangkat proyektor dan pendingin ruangan setelah selesai."
      ],
      judul_template: "Template Surat Peminjaman Ruangan FTI",
      file_template_surat: "assets/templates/template-ruangan-fti-demo.docx",
      file_template_pdf: "assets/templates/template-ruangan-fti-demo.pdf",
      tgl_diperbarui: "2026-12-01 10:00:00",
      tgl_diperbarui_display: "01 Des 2026",
      status_dokumen: "Format Rujukan — Belum Disahkan Fakultas",
      ringkasan_isi_surat:
        "SURAT PERMOHONAN PEMINJAMAN RUANGAN — FAKULTAS TEKNOLOGI INFORMASI (BELUM DISAHKAN FAKULTAS)\n\nNomor      : .../PAN-KEG/.../2026\nLampiran   : 1 (satu) berkas susunan acara\nPerihal    : Permohonan Peminjaman Ruangan [Nama Ruang]\n\nKepada Yth.\nDekan / Bagian Umum Fakultas Teknologi Informasi\nUniversitas Sebelas April\ndi Tempat\n\nDengan hormat,\nSehubungan dengan akan dilaksanakannya kegiatan [Nama Kegiatan] oleh [Nama Ormawa], kami memohon izin penggunaan ruangan [Nama Ruang] pada:\nHari / Tanggal : [Hari, Tanggal]\nWaktu          : [Jam Mulai – Jam Selesai] WIB\nJumlah Peserta : [Jumlah] orang\n\nDemikian permohonan ini kami sampaikan. Atas perhatian dan izin yang diberikan, kami ucapkan terima kasih."
    },
    {
      id_info: 2,
      kode_fakultas: "FEB",
      nama_fakultas: "Fakultas Ekonomi dan Bisnis",
      ketentuan_umum: [
        "Pengajuan dilakukan langsung ke Bagian Tata Usaha FEB minimal 4 hari kerja sebelum acara dilaksanakan.",
        "Kegiatan di luar jam perkuliahan reguler menyertakan surat pengantar organisasi mahasiswa.",
        "Penanggung jawab wajib memastikan kelengkapan dan kerapihan kursi serta perangkat audio setelah acara."
      ],
      judul_template: "Template Surat Izin Penggunaan Ruang FEB",
      file_template_surat: "assets/templates/template-ruangan-feb-demo.docx",
      file_template_pdf: "assets/templates/template-ruangan-feb-demo.pdf",
      tgl_diperbarui: "2026-11-28 13:20:00",
      tgl_diperbarui_display: "28 Nov 2026",
      status_dokumen: "Format Rujukan — Belum Disahkan Fakultas",
      ringkasan_isi_surat:
        "SURAT PERMOHONAN PEMINJAMAN RUANGAN — FAKULTAS EKONOMI DAN BISNIS (BELUM DISAHKAN FAKULTAS)\n\nNomor   : .../ORM-FEB/.../2026\nPerihal : Permohonan Izin Penggunaan Ruang [Nama Ruang]\n\nKepada Yth.\nKepala Bagian Tata Usaha Fakultas Ekonomi dan Bisnis\nUniversitas Sebelas April\n\nDengan hormat,\nKami dari [Nama Ormawa] bermaksud mengajukan permohonan izin penggunaan ruangan untuk kegiatan [Nama Kegiatan] pada [Hari/Tanggal], pukul [Waktu] WIB.\n\nAtas kerja sama dan perkenannya kami sampaikan terima kasih."
    },
    {
      id_info: 3,
      kode_fakultas: "FKIP",
      nama_fakultas: "Fakultas Keguruan dan Ilmu Pendidikan",
      ketentuan_umum: [
        "Serahkan surat permohonan fisik ke loket administrasi FKIP minimal 5 hari kerja sebelum kegiatan.",
        "Cantumkan kontak aktif koordinator kegiatan dan daftar panitia penanggung jawab kebersihan.",
        "Penggunaan aula bersama mengikuti persetujuan jadwal langsung dari pimpinan fakultas."
      ],
      judul_template: "Template Surat Peminjaman Ruang/Aula FKIP",
      file_template_surat: "assets/templates/template-ruangan-fkip-demo.docx",
      file_template_pdf: "assets/templates/template-ruangan-fkip-demo.pdf",
      tgl_diperbarui: "2026-11-25 09:45:00",
      tgl_diperbarui_display: "25 Nov 2026",
      status_dokumen: "Format Rujukan — Belum Disahkan Fakultas",
      ringkasan_isi_surat:
        "SURAT PERMOHONAN PENGGUNAAN RUANGAN — FKIP UNSAP (BELUM DISAHKAN FAKULTAS)\n\nNomor   : .../PAN-FKIP/.../2026\nPerihal : Permohonan Peminjaman Ruang/Aula FKIP\n\nKepada Yth.\nPimpinan Fakultas Keguruan dan Ilmu Pendidikan\nUniversitas Sebelas April\n\nDengan hormat,\nBersama surat ini kami mengajukan permohonan izin penggunaan ruangan [Nama Ruang] untuk keperluan [Nama Kegiatan] pada [Hari/Tanggal] pukul [Waktu] WIB."
    },
    {
      id_info: 4,
      kode_fakultas: "FIKES",
      nama_fakultas: "Fakultas Ilmu Kesehatan",
      ketentuan_umum: [
        "Pengajuan ruangan wajib memperhatikan jadwal praktikum laboratorium yang sedang berjalan di FIKES.",
        "Serahkan berkas permohonan dan ringkasan kegiatan ke bagian umum FIKES maksimal H-5.",
        "Peralatan praktikum tidak diperkenankan dipindahkan tanpa pendampingan petugas laboratorium."
      ],
      judul_template: "Template Surat Peminjaman Ruang FIKES",
      file_template_surat: "assets/templates/template-ruangan-fikes-demo.docx",
      file_template_pdf: "assets/templates/template-ruangan-fikes-demo.pdf",
      tgl_diperbarui: "2026-11-22 15:10:00",
      tgl_diperbarui_display: "22 Nov 2026",
      status_dokumen: "Format Rujukan — Belum Disahkan Fakultas",
      ringkasan_isi_surat:
        "SURAT PERMOHONAN PEMINJAMAN RUANGAN — FIKES UNSAP (BELUM DISAHKAN FAKULTAS)\n\nNomor   : .../FIKES/.../2026\nPerihal : Permohonan Peminjaman Ruang Kegiatan\n\nKepada Yth.\nBagian Akademik & Umum Fakultas Ilmu Kesehatan\nUniversitas Sebelas April\n\nDengan hormat,\nKami mengajukan permohonan izin penggunaan ruangan [Nama Ruang] pada [Tanggal] pukul [Waktu] WIB untuk kegiatan [Nama Kegiatan]."
    },
    {
      id_info: 5,
      kode_fakultas: "FISIP",
      nama_fakultas: "Fakultas Ilmu Sosial dan Ilmu Politik",
      ketentuan_umum: [
        "Ajukan surat permohonan langsung ke sekretariat FISIP minimal 4 hari kerja sebelum kegiatan.",
        "Lampirkan susunan acara dan nama penanggung jawab lapangan.",
        "Konfirmasi persetujuan penggunaan ruang diberikan langsung oleh bagian tata usaha FISIP."
      ],
      judul_template: "Template Surat Peminjaman Ruang FISIP",
      file_template_surat: "assets/templates/template-ruangan-fisip-demo.docx",
      file_template_pdf: "assets/templates/template-ruangan-fisip-demo.pdf",
      tgl_diperbarui: "2026-11-20 11:00:00",
      tgl_diperbarui_display: "20 Nov 2026",
      status_dokumen: "Format Rujukan — Belum Disahkan Fakultas",
      ringkasan_isi_surat:
        "SURAT PERMOHONAN PEMINJAMAN RUANGAN — FISIP UNSAP (BELUM DISAHKAN FAKULTAS)\n\nNomor   : .../FISIP/.../2026\nPerihal : Permohonan Izin Penggunaan Ruang FISIP\n\nKepada Yth.\nTata Usaha Fakultas Ilmu Sosial dan Ilmu Politik\nUniversitas Sebelas April\n\nDengan hormat,\nKami memohon izin penggunaan ruangan [Nama Ruang] pada [Tanggal], pukul [Waktu] WIB untuk pelaksanaan [Nama Kegiatan]."
    }
  ];

  // Akun uji akses portal (tidak pernah disimpan ke browser storage)
  const DEMO_ACCOUNTS = {
    ormawa: {
      email: "ormawa@demo.unsap.ac.id",
      pass: "demo1234",
      label: "Pengurus Ormawa"
    },
    admin: {
      email: "admin@demo.unsap.ac.id",
      pass: "demo1234",
      label: "Admin BEM"
    }
  };

  function getProfilByKategori(kategori) {
    return PROFIL_BEM.filter(function (item) {
      return item.kategori_konten === kategori;
    });
  }

  function getNewsSorted() {
    return getProfilByKategori("berita").sort(function (a, b) {
      return b.tgl_publikasi.localeCompare(a.tgl_publikasi);
    });
  }

  function getAgendaSorted() {
    return getProfilByKategori("agenda").sort(function (a, b) {
      return (a.tanggal_agenda || "").localeCompare(b.tanggal_agenda || "");
    });
  }

  BEM_PORTAL.DATA = {
    CABINET_IDENTITY: CABINET_IDENTITY,
    PROFIL_BEM: PROFIL_BEM,
    INFORMASI_RUANGAN: INFORMASI_RUANGAN,
    DEMO_ACCOUNTS: DEMO_ACCOUNTS,
    getProfilByKategori: getProfilByKategori,
    getNewsSorted: getNewsSorted,
    getAgendaSorted: getAgendaSorted
  };
})(window);
