(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  function initArsipPage() {
    const layout = BEM_PORTAL.ADMIN_LAYOUT;
    const service = BEM_PORTAL.ADMIN_SERVICE;
    if (!layout || !service) return;

    const tbody = document.getElementById("arc-table-body");
    if (!tbody) return;

    const adminUser = layout.init("arsip-surat");
    if (!adminUser) return;

    const searchInput = document.getElementById("arc-search");
    const orgSelect = document.getElementById("arc-org");
    const catSelect = document.getElementById("arc-category");
    const statusSelect = document.getElementById("arc-status");
    const periodSelect = document.getElementById("arc-period");
    const sortSelect = document.getElementById("arc-sort");
    const resetBtn = document.getElementById("arc-reset-btn");
    const emptyResetBtn = document.getElementById("arc-empty-reset-btn");
    const exportBtn = document.getElementById("arc-export-csv-btn");
    const countEl = document.getElementById("arc-count");
    const mobileList = document.getElementById("arc-mobile-list");
    const emptyState = document.getElementById("arc-empty");
    const paginationEl = document.getElementById("arc-pagination");

    let currentPage = 1;
    const pageSize = 10;
    let latestFiltered = [];

    function populateFilters() {
      const letters = service.getAllLetters();
      const orgs = service.getOrganizationOptions(letters);
      const months = service.getMonthOptions(letters);

      orgSelect.innerHTML = '<option value="Semua">Semua Organisasi</option>';
      orgs.forEach(function (org) {
        const opt = document.createElement("option");
        opt.value = org;
        opt.textContent = org;
        orgSelect.appendChild(opt);
      });

      periodSelect.innerHTML = '<option value="Semua">Semua Periode</option>';
      months.forEach(function (m) {
        const opt = document.createElement("option");
        opt.value = m.value;
        opt.textContent = m.label;
        periodSelect.appendChild(opt);
      });
    }

    function createActionGroup(letter) {
      const wrap = document.createElement("div");
      wrap.className = "table-actions";

      const detailBtn = document.createElement("a");
      detailBtn.href = "detail-surat.html?id=" + letter.id_surat;
      detailBtn.className = "btn btn--ghost-dark btn--sm";
      detailBtn.textContent = "Detail & Versi";
      wrap.appendChild(detailBtn);

      if (letter.status_terkini === "Disetujui" && letter.file_tervalidasi_pdf) {
        const dlBtn = document.createElement("button");
        dlBtn.type = "button";
        dlBtn.className = "btn btn--navy btn--sm";
        dlBtn.textContent = "Unduh Tervalidasi";
        dlBtn.addEventListener("click", function () {
          if (BEM_PORTAL.UI) {
            BEM_PORTAL.UI.triggerFileDownload(
              letter.file_tervalidasi_pdf,
              "Tervalidasi-" + letter.nomor_surat.replace(/[^a-zA-Z0-9_-]/g, "_") + ".pdf"
            );
          }
        });
        wrap.appendChild(dlBtn);
      } else {
        const history = service.getTrackingHistory(letter.id_surat);
        const versions = service.getDocumentVersions(letter, history);
        const latestVer = versions[versions.length - 1];
        if (latestVer && latestVer.fileRef) {
          const dlOrigBtn = document.createElement("button");
          dlOrigBtn.type = "button";
          dlOrigBtn.className = "btn btn--ghost-dark btn--sm";
          dlOrigBtn.textContent = "Unduh v" + latestVer.version;
          dlOrigBtn.addEventListener("click", function () {
            if (BEM_PORTAL.UI) {
              BEM_PORTAL.UI.triggerFileDownload(latestVer.fileRef, latestVer.fileName);
            }
          });
          wrap.appendChild(dlOrigBtn);
        }
      }

      return wrap;
    }

    function renderArchive() {
      const all = service.getAllLetters();
      latestFiltered = service.filterLetters(all, {
        query: searchInput.value,
        org: orgSelect.value,
        jenis: catSelect.value,
        status: statusSelect.value,
        period: periodSelect.value,
        sort: sortSelect.value
      });

      const pageInfo = service.paginateItems(latestFiltered, currentPage, pageSize);
      currentPage = pageInfo.page;

      const approvedCount = latestFiltered.filter(function (l) {
        return l.status_terkini === "Disetujui";
      }).length;

      countEl.textContent =
        "Menampilkan " +
        latestFiltered.length +
        " dari " +
        all.length +
        " arsip (" +
        approvedCount +
        " berstatus Disetujui)";

      tbody.innerHTML = "";
      mobileList.innerHTML = "";

      if (latestFiltered.length === 0) {
        emptyState.hidden = false;
        layout.renderPagination(paginationEl, { total: 0 }, renderArchive);
        return;
      }
      emptyState.hidden = true;

      pageInfo.items.forEach(function (letter) {
        const tr = document.createElement("tr");

        const tdNum = document.createElement("td");
        const numStrong = document.createElement("strong");
        numStrong.textContent = letter.nomor_surat;
        const verSub = document.createElement("div");
        verSub.style.fontSize = "0.76rem";
        verSub.style.color = "var(--ink-500)";
        verSub.textContent = "Versi akhir: v" + (letter.current_version || 1);
        tdNum.append(numStrong, verSub);

        const tdOrg = document.createElement("td");
        tdOrg.textContent = letter.asal_organisasi;

        const tdSubj = document.createElement("td");
        const subjTitle = document.createElement("div");
        subjTitle.style.fontWeight = "600";
        subjTitle.textContent = letter.perihal;
        const subjCat = document.createElement("small");
        subjCat.style.color = "var(--ink-500)";
        subjCat.textContent = letter.jenis_surat;
        tdSubj.append(subjTitle, subjCat);

        const tdTgl = document.createElement("td");
        tdTgl.textContent = service.formatDateTimeWIB(letter.tgl_pengajuan);

        const tdApp = document.createElement("td");
        tdApp.textContent = letter.approved_at ? service.formatDateTimeWIB(letter.approved_at) : "-";

        const tdStatus = document.createElement("td");
        tdStatus.appendChild(service.createStatusBadge(letter.status_terkini));

        const tdAct = document.createElement("td");
        tdAct.appendChild(createActionGroup(letter));

        tr.append(tdNum, tdOrg, tdSubj, tdTgl, tdApp, tdStatus, tdAct);
        tbody.appendChild(tr);

        // Mobile card
        const card = document.createElement("article");
        card.className = "letter-mobile-card";
        const top = document.createElement("div");
        top.className = "letter-mobile-card__top";
        const strong = document.createElement("strong");
        strong.textContent = letter.nomor_surat + " · " + letter.asal_organisasi;
        top.append(strong, service.createStatusBadge(letter.status_terkini));

        const h3 = document.createElement("h3");
        h3.textContent = letter.perihal;

        const meta = document.createElement("div");
        meta.className = "letter-mobile-card__meta";
        meta.textContent =
          letter.jenis_surat +
          " · Diajukan " +
          service.formatDateTimeWIB(letter.tgl_pengajuan) +
          (letter.approved_at ? " · Disetujui " + service.formatDateTimeWIB(letter.approved_at) : "");

        card.append(top, h3, meta, createActionGroup(letter));
        mobileList.appendChild(card);
      });

      layout.renderPagination(paginationEl, pageInfo, function (nextPage) {
        currentPage = nextPage;
        renderArchive();
      });
    }

    function resetFilters() {
      searchInput.value = "";
      orgSelect.value = "Semua";
      catSelect.value = "Semua";
      statusSelect.value = "Semua";
      periodSelect.value = "Semua";
      sortSelect.value = "desc";
      currentPage = 1;
      renderArchive();
    }

    [searchInput, orgSelect, catSelect, statusSelect, periodSelect, sortSelect].forEach(function (ctrl) {
      ctrl.addEventListener("input", function () {
        currentPage = 1;
        renderArchive();
      });
      ctrl.addEventListener("change", function () {
        currentPage = 1;
        renderArchive();
      });
    });

    resetBtn.addEventListener("click", resetFilters);
    emptyResetBtn.addEventListener("click", resetFilters);

    exportBtn.addEventListener("click", function () {
      if (!latestFiltered || latestFiltered.length === 0) {
        if (BEM_PORTAL.UI) {
          BEM_PORTAL.UI.showToast("Tidak ada data arsip sesuai filter untuk diekspor.");
        }
        return;
      }
      const csv = service.buildLettersCsv(latestFiltered);
      const stamp = service.nowJakartaIso().slice(0, 10);
      service.downloadCsvFile("arsip-esurat-bem-unsap-" + stamp + ".csv", csv);
      if (BEM_PORTAL.UI) {
        BEM_PORTAL.UI.showToast("Berhasil mengekspor " + latestFiltered.length + " baris arsip surat ke CSV.");
      }
    });

    populateFilters();
    renderArchive();
  }

  document.addEventListener("DOMContentLoaded", initArsipPage);
})(window);
