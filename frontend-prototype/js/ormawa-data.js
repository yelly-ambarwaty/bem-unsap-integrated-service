(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  // =========================================================================
  // Phase 2 Shared Demonstration Entities (Aligned with PRD Section 6)
  // Entities: Role, User, Surat_Ormawa, Tracking_Surat
  // NOTE: Public frontend test fixtures only — NOT real credentials or production DB.
  // =========================================================================

  const ROLES = [
    {
      id_role: 1,
      nama_role: "admin",
      alias_role: "admin_bem",
      deskripsi: "Administrator BEM UNSAP pengelola konten portal, peninjauan surat, validasi internal, arsip, dan akun Ormawa."
    },
    {
      id_role: 2,
      nama_role: "ormawa",
      alias_role: "pengurus_ormawa",
      deskripsi: "Pengurus Organisasi Mahasiswa (Ormawa) yang mengajukan, merevisi, dan memantau E-Surat milik organisasinya."
    },
    {
      id_role: 3,
      nama_role: "mahasiswa",
      deskripsi: "Kategori tamu Mahasiswa/Publik tanpa akun untuk akses baca portal informasi dan unduh template ruangan."
    }
  ];

  // User records (passwords are NEVER stored here or in browser storage)
  const INITIAL_USERS = [
    {
      id_user: 1,
      id_role: 1,
      nama_lengkap: "Admin Sekretariat BEM",
      asal_organisasi: null,
      email: "admin@demo.unsap.ac.id",
      is_active: true
    },
    {
      id_user: 2,
      id_role: 2,
      nama_lengkap: "Raka Pratama",
      asal_organisasi: "Ormawa Sistem Informasi",
      email: "ormawa@demo.unsap.ac.id",
      is_active: true
    },
    {
      id_user: 3,
      id_role: 2,
      nama_lengkap: "Nadia Kusuma",
      asal_organisasi: "Ormawa Seni & Musik",
      email: "ukm.musik@demo.unsap.ac.id",
      is_active: true
    }
  ];

  // Akun uji terpisah per organisasi
  const DEMO_AUTH_FIXTURES = {
    ormawa_himasi: {
      id_user: 2,
      email: "ormawa@demo.unsap.ac.id",
      demo_pass: "demo1234",
      label: "Pengurus Ormawa — Sistem Informasi"
    },
    ormawa_ukm: {
      id_user: 3,
      email: "ukm.musik@demo.unsap.ac.id",
      demo_pass: "demo1234",
      label: "Pengurus Ormawa — Seni & Musik"
    },
    admin_bem: {
      id_user: 1,
      email: "admin@demo.unsap.ac.id",
      demo_pass: "demo1234",
      label: "Admin BEM UNSAP"
    }
  };

  const JENIS_SURAT_ALLOWED = [
    "Surat Undangan",
    "Surat Pemberitahuan",
    "Surat Peminjaman Barang/Inventaris BEM"
  ];

  const STATUS_SURAT_ALLOWED = [
    "Terkirim",
    "Dalam Peninjauan",
    "Perlu Revisi",
    "Disetujui"
  ];

  // Representative Surat_Ormawa records across 2 distinct Ormawa accounts
  const INITIAL_SURAT_ORMAWA = [
    {
      id_surat: 1,
      id_user: 2,
      nomor_surat: "008/ORM-SI/XI/2026",
      jenis_surat: "Surat Undangan",
      perihal: "Undangan Pembukaan Seminar Nasional Teknologi Informasi",
      file_surat_pdf: "assets/demo-documents/surat-001-v1.pdf",
      status_terkini: "Terkirim",
      tgl_pengajuan: "2026-12-03 09:15:00",
      file_tervalidasi_pdf: null,
      current_version: 1,
      approved_at: null,
      approved_by: null,
      file_nama_asli: "surat-001-v1.pdf",
      file_ukuran_bytes: 1477
    },
    {
      id_surat: 2,
      id_user: 2,
      nomor_surat: "011/ORM-SI/XI/2026",
      jenis_surat: "Surat Pemberitahuan",
      perihal: "Pemberitahuan Pelaksanaan Musyawarah Anggota Tahunan",
      file_surat_pdf: "assets/demo-documents/surat-002-v1.pdf",
      status_terkini: "Dalam Peninjauan",
      tgl_pengajuan: "2026-12-01 13:40:00",
      file_tervalidasi_pdf: null,
      current_version: 1,
      approved_at: null,
      approved_by: null,
      file_nama_asli: "surat-002-v1.pdf",
      file_ukuran_bytes: 1479
    },
    {
      id_surat: 3,
      id_user: 2,
      nomor_surat: "014/ORM-SI/XII/2026",
      jenis_surat: "Surat Peminjaman Barang/Inventaris BEM",
      perihal: "Permohonan Peminjaman Proyektor & Sound System PKM",
      file_surat_pdf: "assets/demo-documents/surat-003-v1.pdf",
      status_terkini: "Perlu Revisi",
      tgl_pengajuan: "2026-11-28 10:20:00",
      file_tervalidasi_pdf: null,
      current_version: 2,
      approved_at: null,
      approved_by: null,
      file_nama_asli: "surat-003-v1.pdf",
      file_ukuran_bytes: 1497
    },
    {
      id_surat: 4,
      id_user: 2,
      nomor_surat: "005/ORM-SI/XI/2026",
      jenis_surat: "Surat Undangan",
      perihal: "Undangan Pelantikan Pengurus Ormawa Sistem Informasi Periode 2026/2027",
      file_surat_pdf: "assets/demo-documents/surat-004-v1.pdf",
      status_terkini: "Disetujui",
      tgl_pengajuan: "2026-11-21 10:00:00",
      file_tervalidasi_pdf: "assets/demo-documents/surat-004-tervalidasi.pdf",
      current_version: 2,
      approved_at: "2026-11-24 15:10:00",
      approved_by: 1,
      file_nama_asli: "surat-004-v1.pdf",
      file_ukuran_bytes: 1475
    },
    {
      id_surat: 5,
      id_user: 2,
      nomor_surat: "003/ORM-SI/XI/2026",
      jenis_surat: "Surat Pemberitahuan",
      perihal: "Pemberitahuan Study Club Pemrograman Web",
      file_surat_pdf: "assets/demo-documents/surat-005-v1.pdf",
      status_terkini: "Disetujui",
      tgl_pengajuan: "2026-11-17 08:45:00",
      file_tervalidasi_pdf: "assets/demo-documents/surat-005-tervalidasi.pdf",
      current_version: 1,
      approved_at: "2026-11-18 11:05:00",
      approved_by: 1,
      file_nama_asli: "surat-005-v1.pdf",
      file_ukuran_bytes: 1467
    },
    {
      id_surat: 6,
      id_user: 2,
      nomor_surat: "015/ORM-SI/XII/2026",
      jenis_surat: "Surat Peminjaman Barang/Inventaris BEM",
      perihal: "Peminjaman Tenda & Meja Registrasi Bazar FTI",
      file_surat_pdf: "assets/demo-documents/surat-006-v1.pdf",
      status_terkini: "Perlu Revisi",
      tgl_pengajuan: "2026-12-02 14:10:00",
      file_tervalidasi_pdf: null,
      current_version: 1,
      approved_at: null,
      approved_by: null,
      file_nama_asli: "surat-006-v1.pdf",
      file_ukuran_bytes: 1491
    },
    {
      id_surat: 7,
      id_user: 3,
      nomor_surat: "004/ORM-SM/XI/2026",
      jenis_surat: "Surat Undangan",
      perihal: "Undangan Malam Apresiasi Seni Kampus UNSAP",
      file_surat_pdf: "assets/demo-documents/surat-007-v1.pdf",
      status_terkini: "Dalam Peninjauan",
      tgl_pengajuan: "2026-12-01 15:25:00",
      file_tervalidasi_pdf: null,
      current_version: 1,
      approved_at: null,
      approved_by: null,
      file_nama_asli: "surat-007-v1.pdf",
      file_ukuran_bytes: 1444
    },
    {
      id_surat: 8,
      id_user: 3,
      nomor_surat: "002/ORM-SM/XI/2026",
      jenis_surat: "Surat Peminjaman Barang/Inventaris BEM",
      perihal: "Peminjaman Kabel Audio & Stand Mic Aula",
      file_surat_pdf: "assets/demo-documents/surat-008-v1.pdf",
      status_terkini: "Disetujui",
      tgl_pengajuan: "2026-11-19 09:30:00",
      file_tervalidasi_pdf: "assets/demo-documents/surat-008-tervalidasi.pdf",
      current_version: 1,
      approved_at: "2026-11-20 16:00:00",
      approved_by: 1,
      file_nama_asli: "surat-008-v1.pdf",
      file_ukuran_bytes: 1465
    },
    {
      id_surat: 9,
      id_user: 3,
      nomor_surat: "006/ORM-SM/XII/2026",
      jenis_surat: "Surat Pemberitahuan",
      perihal: "Pemberitahuan Latihan Gabungan Band Kampus",
      file_surat_pdf: "assets/demo-documents/surat-009-v1.pdf",
      status_terkini: "Perlu Revisi",
      tgl_pengajuan: "2026-12-02 11:00:00",
      file_tervalidasi_pdf: null,
      current_version: 1,
      approved_at: null,
      approved_by: null,
      file_nama_asli: "surat-009-v1.pdf",
      file_ukuran_bytes: 1450
    }
  ];

  // Append-only chronological Tracking_Surat records
  const INITIAL_TRACKING_SURAT = [
    // Surat 1 (Terkirim)
    {
      id_tracking: 1,
      id_surat: 1,
      status_tahapan: "Terkirim",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-12-03 09:15:00",
      id_aktor: 2,
      versi: 1,
      aksi: "Pengajuan surat baru dikirim oleh pengurus Ormawa"
    },
    // Surat 2 (Dalam Peninjauan)
    {
      id_tracking: 2,
      id_surat: 2,
      status_tahapan: "Terkirim",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-12-01 13:40:00",
      id_aktor: 2,
      versi: 1,
      aksi: "Pengajuan surat baru dikirim oleh pengurus Ormawa"
    },
    {
      id_tracking: 3,
      id_surat: 2,
      status_tahapan: "Dalam Peninjauan",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-12-02 09:10:00",
      id_aktor: 1,
      versi: 1,
      aksi: "Admin BEM mulai meninjau kelengkapan dokumen surat"
    },
    // Surat 3 (Repeated revision cycles -> Perlu Revisi v2)
    {
      id_tracking: 4,
      id_surat: 3,
      status_tahapan: "Terkirim",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-11-28 10:20:00",
      id_aktor: 2,
      versi: 1,
      aksi: "Pengajuan surat baru dikirim oleh pengurus Ormawa"
    },
    {
      id_tracking: 5,
      id_surat: 3,
      status_tahapan: "Dalam Peninjauan",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-11-28 14:00:00",
      id_aktor: 1,
      versi: 1,
      aksi: "Admin BEM meninjau daftar inventaris yang diajukan"
    },
    {
      id_tracking: 6,
      id_surat: 3,
      status_tahapan: "Perlu Revisi",
      catatan_revisi: "Mohon lampirkan rincian unit proyektor dan nama penanggung jawab barang beserta nomor kontak aktif.",
      file_revisi_pdf: null,
      waktu_update: "2026-11-29 10:15:00",
      id_aktor: 1,
      versi: 1,
      aksi: "Admin BEM meminta revisi dokumen"
    },
    {
      id_tracking: 7,
      id_surat: 3,
      status_tahapan: "Terkirim",
      catatan_revisi: null,
      file_revisi_pdf: "assets/demo-documents/surat-003-v2.pdf",
      waktu_update: "2026-11-30 08:50:00",
      id_aktor: 2,
      versi: 2,
      aksi: "Ormawa mengunggah dokumen perbaikan versi 2"
    },
    {
      id_tracking: 8,
      id_surat: 3,
      status_tahapan: "Dalam Peninjauan",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-12-01 09:30:00",
      id_aktor: 1,
      versi: 2,
      aksi: "Admin BEM meninjau ulang dokumen versi 2"
    },
    {
      id_tracking: 9,
      id_surat: 3,
      status_tahapan: "Perlu Revisi",
      catatan_revisi: "Rincian barang sudah sesuai, namun jam pengembalian barang belum tercantum pada paragraf jadwal kegiatan. Mohon lengkapi.",
      file_revisi_pdf: null,
      waktu_update: "2026-12-02 15:40:00",
      id_aktor: 1,
      versi: 2,
      aksi: "Admin BEM meminta revisi lanjutan pada versi 2"
    },
    // Surat 4 (1 revision cycle then Disetujui)
    {
      id_tracking: 10,
      id_surat: 4,
      status_tahapan: "Terkirim",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-11-21 10:00:00",
      id_aktor: 2,
      versi: 1,
      aksi: "Pengajuan surat baru dikirim oleh pengurus Ormawa"
    },
    {
      id_tracking: 11,
      id_surat: 4,
      status_tahapan: "Dalam Peninjauan",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-11-21 15:20:00",
      id_aktor: 1,
      versi: 1,
      aksi: "Admin BEM memeriksa surat undangan pelantikan"
    },
    {
      id_tracking: 12,
      id_surat: 4,
      status_tahapan: "Perlu Revisi",
      catatan_revisi: "Perbaiki penulisan hari dan tanggal pelantikan pada paragraf pembuka agar seragam dengan lampiran susunan acara.",
      file_revisi_pdf: null,
      waktu_update: "2026-11-22 09:00:00",
      id_aktor: 1,
      versi: 1,
      aksi: "Admin BEM meminta revisi dokumen"
    },
    {
      id_tracking: 13,
      id_surat: 4,
      status_tahapan: "Terkirim",
      catatan_revisi: null,
      file_revisi_pdf: "assets/demo-documents/surat-004-v2.pdf",
      waktu_update: "2026-11-23 11:15:00",
      id_aktor: 2,
      versi: 2,
      aksi: "Ormawa mengunggah dokumen perbaikan versi 2"
    },
    {
      id_tracking: 14,
      id_surat: 4,
      status_tahapan: "Dalam Peninjauan",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-11-24 10:05:00",
      id_aktor: 1,
      versi: 2,
      aksi: "Admin BEM meninjau ulang dokumen versi 2"
    },
    {
      id_tracking: 15,
      id_surat: 4,
      status_tahapan: "Disetujui",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-11-24 15:10:00",
      id_aktor: 1,
      versi: 2,
      aksi: "Admin BEM menyetujui surat dan menerbitkan salinan PDF tervalidasi internal"
    },
    // Surat 5 (Direct approval WITHOUT revision — demonstrates optional Perlu Revisi branch)
    {
      id_tracking: 16,
      id_surat: 5,
      status_tahapan: "Terkirim",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-11-17 08:45:00",
      id_aktor: 2,
      versi: 1,
      aksi: "Pengajuan surat baru dikirim oleh pengurus Ormawa"
    },
    {
      id_tracking: 17,
      id_surat: 5,
      status_tahapan: "Dalam Peninjauan",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-11-17 14:20:00",
      id_aktor: 1,
      versi: 1,
      aksi: "Admin BEM memeriksa pemberitahuan kegiatan"
    },
    {
      id_tracking: 18,
      id_surat: 5,
      status_tahapan: "Disetujui",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-11-18 11:05:00",
      id_aktor: 1,
      versi: 1,
      aksi: "Admin BEM menyetujui surat pemberitahuan tanpa revisi"
    },
    // Surat 6 (Perlu Revisi v1)
    {
      id_tracking: 19,
      id_surat: 6,
      status_tahapan: "Terkirim",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-12-02 14:10:00",
      id_aktor: 2,
      versi: 1,
      aksi: "Pengajuan surat baru dikirim oleh pengurus Ormawa"
    },
    {
      id_tracking: 20,
      id_surat: 6,
      status_tahapan: "Dalam Peninjauan",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-12-02 15:00:00",
      id_aktor: 1,
      versi: 1,
      aksi: "Admin BEM mulai meninjau pengajuan"
    },
    {
      id_tracking: 21,
      id_surat: 6,
      status_tahapan: "Perlu Revisi",
      catatan_revisi: "Jumlah tenda dan meja registrasi belum disesuaikan dengan kebutuhan panggung utama. Mohon diperbarui.",
      file_revisi_pdf: null,
      waktu_update: "2026-12-03 09:00:00",
      id_aktor: 1,
      versi: 1,
      aksi: "Admin BEM meminta perbaikan rincian barang"
    },
    // Surat 7 (Dalam Peninjauan v1)
    {
      id_tracking: 22,
      id_surat: 7,
      status_tahapan: "Terkirim",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-12-01 15:25:00",
      id_aktor: 3,
      versi: 1,
      aksi: "Pengajuan surat baru dikirim oleh pengurus Ormawa"
    },
    {
      id_tracking: 23,
      id_surat: 7,
      status_tahapan: "Dalam Peninjauan",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-12-03 08:30:00",
      id_aktor: 1,
      versi: 1,
      aksi: "Admin BEM mulai memeriksa proposal undangan"
    },
    // Surat 8 (Disetujui v1 tanpa revisi)
    {
      id_tracking: 24,
      id_surat: 8,
      status_tahapan: "Terkirim",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-11-19 09:30:00",
      id_aktor: 3,
      versi: 1,
      aksi: "Pengajuan surat baru dikirim oleh pengurus Ormawa"
    },
    {
      id_tracking: 25,
      id_surat: 8,
      status_tahapan: "Dalam Peninjauan",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-11-19 13:00:00",
      id_aktor: 1,
      versi: 1,
      aksi: "Admin BEM memeriksa daftar inventaris audio"
    },
    {
      id_tracking: 26,
      id_surat: 8,
      status_tahapan: "Disetujui",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-11-20 16:00:00",
      id_aktor: 1,
      versi: 1,
      aksi: "Admin BEM menyetujui peminjaman inventaris"
    },
    // Surat 9 (Perlu Revisi v1)
    {
      id_tracking: 27,
      id_surat: 9,
      status_tahapan: "Terkirim",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-12-02 11:00:00",
      id_aktor: 3,
      versi: 1,
      aksi: "Pengajuan surat baru dikirim oleh pengurus Ormawa"
    },
    {
      id_tracking: 28,
      id_surat: 9,
      status_tahapan: "Dalam Peninjauan",
      catatan_revisi: null,
      file_revisi_pdf: null,
      waktu_update: "2026-12-02 14:00:00",
      id_aktor: 1,
      versi: 1,
      aksi: "Admin BEM mulai meninjau pengajuan"
    },
    {
      id_tracking: 29,
      id_surat: 9,
      status_tahapan: "Perlu Revisi",
      catatan_revisi: "Nomor surat belum mencantumkan kode bulan Romawi dengan benar. Mohon diperbaiki.",
      file_revisi_pdf: null,
      waktu_update: "2026-12-03 10:15:00",
      id_aktor: 1,
      versi: 1,
      aksi: "Admin BEM meminta perbaikan penomoran surat"
    }
  ];

  const INITIAL_DATA = {
    ROLES: ROLES,
    INITIAL_USERS: INITIAL_USERS,
    DEMO_AUTH_FIXTURES: DEMO_AUTH_FIXTURES,
    JENIS_SURAT_ALLOWED: JENIS_SURAT_ALLOWED,
    STATUS_SURAT_ALLOWED: STATUS_SURAT_ALLOWED,
    INITIAL_SURAT_ORMAWA: INITIAL_SURAT_ORMAWA,
    INITIAL_TRACKING_SURAT: INITIAL_TRACKING_SURAT
  };

  BEM_PORTAL.ORMAWA_DATA = INITIAL_DATA;
})(window);