(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});
  const shared = BEM_PORTAL.SHARED_SERVICE;

  function escapeCsvCell(value) {
    let str = value === null || value === undefined ? "" : String(value);
    // Guard against spreadsheet formula injection (=, +, -, @, tab, CR)
    if (/^[=+\-@\t\r]/.test(str)) {
      str = "'" + str;
    }
    return '"' + str.replace(/"/g, '""') + '"';
  }

  function buildLettersCsv(letters) {
    const headers = [
      "ID Surat",
      "Nomor Surat",
      "Jenis Surat",
      "Perihal",
      "Asal Organisasi",
      "Penanggung Jawab",
      "Tanggal Pengajuan (WIB)",
      "Versi Terkini",
      "Status Terkini",
      "Tanggal Disetujui (WIB)",
      "Status Salinan Tervalidasi"
    ];

    const rows = [headers.map(escapeCsvCell).join(",")];
    (letters || []).forEach(function (letter) {
      const approvedLabel =
        letter.status_terkini === "Disetujui" && letter.file_tervalidasi_pdf
          ? "Tersedia (Validasi Internal)"
          : "Belum Diterbitkan";

      const cols = [
        letter.id_surat,
        letter.nomor_surat,
        letter.jenis_surat,
        letter.perihal,
        letter.asal_organisasi || "-",
        letter.nama_pengaju || "-",
        shared ? shared.formatDateTimeWIB(letter.tgl_pengajuan) : letter.tgl_pengajuan,
        "v" + (letter.current_version || 1),
        letter.status_terkini,
        letter.approved_at && shared ? shared.formatDateTimeWIB(letter.approved_at) : "-",
        approvedLabel
      ];
      rows.push(cols.map(escapeCsvCell).join(","));
    });

    return rows.join("\r\n");
  }

  function downloadCsvFile(filename, csvContent) {
    const blob = new Blob(["\uFEFF" + csvContent], { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(blob);
    const link = document.createElement("a");
    link.href = url;
    link.setAttribute("download", filename || "arsip-esurat-bem-unsap.csv");
    document.body.appendChild(link);
    link.click();
    link.remove();
    global.setTimeout(function () {
      URL.revokeObjectURL(url);
    }, 1500);
  }

  function filterLetters(letters, criteria) {
    const q = String((criteria && criteria.query) || "").trim().toLowerCase();
    const org = (criteria && criteria.org) || "Semua";
    const jenis = (criteria && criteria.jenis) || "Semua";
    const status = (criteria && criteria.status) || "Semua";
    const period = (criteria && criteria.period) || "Semua";
    const sortDir = (criteria && criteria.sort) || "desc";

    const filtered = (letters || []).filter(function (item) {
      if (org !== "Semua" && String(item.asal_organisasi || "") !== org) return false;
      if (jenis !== "Semua" && item.jenis_surat !== jenis) return false;
      if (status !== "Semua" && item.status_terkini !== status) return false;
      if (period !== "Semua" && String(item.tgl_pengajuan || "").slice(0, 7) !== period) return false;
      if (q) {
        const hay = (
          String(item.nomor_surat || "") +
          " " +
          String(item.perihal || "") +
          " " +
          String(item.asal_organisasi || "") +
          " " +
          String(item.nama_pengaju || "")
        ).toLowerCase();
        if (hay.indexOf(q) === -1) return false;
      }
      return true;
    });

    filtered.sort(function (a, b) {
      const cmp = String(a.tgl_pengajuan || "").localeCompare(String(b.tgl_pengajuan || ""));
      if (cmp !== 0) return sortDir === "asc" ? cmp : -cmp;
      return sortDir === "asc" ? a.id_surat - b.id_surat : b.id_surat - a.id_surat;
    });

    return filtered;
  }

  function paginateItems(items, page, pageSize) {
    const list = items || [];
    const perPage = Math.max(1, parseInt(pageSize, 10) || 10);
    const total = list.length;
    const totalPages = Math.max(1, Math.ceil(total / perPage));
    const currentPage = Math.min(Math.max(1, parseInt(page, 10) || 1), totalPages);
    const startIdx = (currentPage - 1) * perPage;
    return {
      items: list.slice(startIdx, startIdx + perPage),
      page: currentPage,
      perPage: perPage,
      total: total,
      totalPages: totalPages,
      startNumber: total === 0 ? 0 : startIdx + 1,
      endNumber: Math.min(total, startIdx + perPage)
    };
  }

  function getMonthOptions(letters) {
    const monthsMap = {};
    const monthNames = [
      "Januari",
      "Februari",
      "Maret",
      "April",
      "Mei",
      "Juni",
      "Juli",
      "Agustus",
      "September",
      "Oktober",
      "November",
      "Desember"
    ];

    (letters || []).forEach(function (l) {
      const ym = String(l.tgl_pengajuan || "").slice(0, 7);
      if (/^\d{4}-\d{2}$/.test(ym) && !monthsMap[ym]) {
        const parts = ym.split("-");
        const mIdx = parseInt(parts[1], 10) - 1;
        monthsMap[ym] = (monthNames[mIdx] || parts[1]) + " " + parts[0];
      }
    });

    return Object.keys(monthsMap)
      .sort()
      .reverse()
      .map(function (ym) {
        return { value: ym, label: monthsMap[ym] };
      });
  }

  function getOrganizationOptions(letters) {
    const seen = {};
    const list = [];
    (letters || []).forEach(function (l) {
      const org = String(l.asal_organisasi || "").trim();
      if (org && org !== "-" && !seen[org]) {
        seen[org] = true;
        list.push(org);
      }
    });
    return list.sort();
  }

  function getStatusClass(status) {
    if (status === "Terkirim") return "status-badge status-badge--sent";
    if (status === "Dalam Peninjauan") return "status-badge status-badge--review";
    if (status === "Perlu Revisi") return "status-badge status-badge--revision";
    if (status === "Disetujui") return "status-badge status-badge--approved";
    return "status-badge";
  }

  function createStatusBadge(status) {
    const span = document.createElement("span");
    span.className = getStatusClass(status);
    span.textContent = status;
    return span;
  }

  BEM_PORTAL.ADMIN_SERVICE = Object.assign({}, shared, {
    escapeCsvCell: escapeCsvCell,
    buildLettersCsv: buildLettersCsv,
    downloadCsvFile: downloadCsvFile,
    filterLetters: filterLetters,
    paginateItems: paginateItems,
    getMonthOptions: getMonthOptions,
    getOrganizationOptions: getOrganizationOptions,
    getStatusClass: getStatusClass,
    createStatusBadge: createStatusBadge
  });
})(window);
