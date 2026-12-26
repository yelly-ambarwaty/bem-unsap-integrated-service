(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  function initTemplateDirectoryPage() {
    const listContainer = document.getElementById("template-directory-list");
    if (!listContainer || !BEM_PORTAL.DATA || !BEM_PORTAL.UI) return;

    const searchInput = document.getElementById("template-search");
    const filterBar = document.querySelector(".filter-bar");
    const emptyState = document.getElementById("template-empty-state");
    const countLabel = document.getElementById("template-count");
    const resetBtn = document.getElementById("template-reset-btn");

    const allTemplates = BEM_PORTAL.DATA.INFORMASI_RUANGAN;
    let activeFaculty = "Semua";
    let searchQuery = "";

    function renderFilterButtons() {
      if (!filterBar) return;
      const codes = [];
      allTemplates.forEach(function (item) {
        if (item.kode_fakultas && codes.indexOf(item.kode_fakultas) === -1) {
          codes.push(item.kode_fakultas);
        }
      });

      filterBar.innerHTML = "";
      ["Semua"].concat(codes).forEach(function (code) {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.className = "chip" + (activeFaculty === code ? " is-active" : "");
        btn.setAttribute("data-faculty-filter", code);
        btn.textContent = code === "Semua" ? "Semua Fakultas" : code;
        btn.addEventListener("click", function () {
          activeFaculty = code;
          renderFilterButtons();
          renderDirectory();
        });
        filterBar.appendChild(btn);
      });
    }

    function renderDirectory() {
      const q = searchQuery.trim().toLowerCase();
      const filtered = allTemplates.filter(function (item) {
        const matchFac = activeFaculty === "Semua" || item.kode_fakultas === activeFaculty;
        const rulesJoined = (item.ketentuan_umum || []).join(" ").toLowerCase();
        const matchQuery =
          !q ||
          item.nama_fakultas.toLowerCase().includes(q) ||
          item.kode_fakultas.toLowerCase().includes(q) ||
          item.judul_template.toLowerCase().includes(q) ||
          rulesJoined.includes(q);
        return matchFac && matchQuery;
      });

      listContainer.innerHTML = "";

      if (countLabel) {
        countLabel.textContent = "Menampilkan " + filtered.length + " dari " + allTemplates.length + " fakultas";
      }

      if (emptyState) {
        emptyState.hidden = filtered.length > 0;
      }

      filtered.forEach(function (item) {
        const card = document.createElement("article");
        card.className = "template-card";

        const head = document.createElement("div");
        head.className = "template-card__head";

        const titleBlock = document.createElement("div");
        const codeBadge = document.createElement("span");
        codeBadge.className = "badge badge--navy";
        codeBadge.textContent = item.kode_fakultas;
        const h2 = document.createElement("h2");
        h2.textContent = item.nama_fakultas;
        const docTitle = document.createElement("p");
        docTitle.className = "template-card__doc-title";
        docTitle.textContent = item.judul_template;
        titleBlock.append(codeBadge, h2, docTitle);

        const metaBlock = document.createElement("div");
        metaBlock.className = "template-card__meta";
        const statusBadge = document.createElement("span");
        statusBadge.className = "badge badge--demo";
        statusBadge.textContent = item.status_dokumen;
        const updatedSpan = document.createElement("span");
        updatedSpan.className = "template-card__updated";
        updatedSpan.textContent = "Diperbarui: " + item.tgl_diperbarui_display + " · Format: DOCX & PDF";
        metaBlock.append(statusBadge, updatedSpan);

        head.append(titleBlock, metaBlock);

        const rulesHeading = document.createElement("h3");
        rulesHeading.className = "faculty-rules-heading";
        rulesHeading.textContent = "Ketentuan Administratif Fakultas";

        const rulesList = document.createElement("ol");
        rulesList.className = "faculty-rules";
        item.ketentuan_umum.forEach(function (rule) {
          const li = document.createElement("li");
          li.textContent = rule;
          rulesList.appendChild(li);
        });

        const actions = document.createElement("div");
        actions.className = "faculty-actions";

        if (item.file_template_surat) {
          const downloadDocx = document.createElement("button");
          downloadDocx.type = "button";
          downloadDocx.className = "btn btn--navy btn--sm";
          downloadDocx.textContent = "Unduh DOCX";
          downloadDocx.addEventListener("click", function () {
            BEM_PORTAL.UI.triggerFileDownload(
              item.file_template_surat,
              item.file_nama_asli_docx || "template-ruangan-" + item.kode_fakultas.toLowerCase() + ".docx"
            );
          });
          actions.appendChild(downloadDocx);
        }

        if (item.file_template_pdf) {
          const downloadPdf = document.createElement("button");
          downloadPdf.type = "button";
          downloadPdf.className = "btn btn--gold btn--sm";
          downloadPdf.textContent = "Unduh PDF";
          downloadPdf.addEventListener("click", function () {
            BEM_PORTAL.UI.triggerFileDownload(
              item.file_template_pdf,
              item.file_nama_asli_pdf || "template-ruangan-" + item.kode_fakultas.toLowerCase() + ".pdf"
            );
          });
          actions.appendChild(downloadPdf);
        }

        const previewBtn = document.createElement("button");
        previewBtn.type = "button";
        previewBtn.className = "btn btn--ghost-dark btn--sm";
        previewBtn.textContent = "Lihat Format Surat";
        previewBtn.addEventListener("click", function () {
          BEM_PORTAL.UI.openDetailModal(
            "Format Surat · " + item.kode_fakultas,
            item.judul_template,
            item.ringkasan_isi_surat || "Ringkasan isi format surat tidak tersedia untuk berkas ini.",
            true
          );
        });

        actions.appendChild(previewBtn);
        card.append(head, rulesHeading, rulesList, actions);
        listContainer.appendChild(card);
      });
    }

    if (resetBtn) {
      resetBtn.addEventListener("click", function () {
        activeFaculty = "Semua";
        searchQuery = "";
        if (searchInput) searchInput.value = "";
        renderFilterButtons();
        renderDirectory();
      });
    }

    renderFilterButtons();
    renderDirectory();
  }

  function renderOrmawaReturnBanner() {
    const banner = document.getElementById("ormawa-return-banner");
    const svc = BEM_PORTAL.SHARED_SERVICE || BEM_PORTAL.ORMAWA_SERVICE;
    if (!banner || !svc) return;
    const activeUser = svc.getCurrentDemoUser();
    if (!activeUser || (activeUser.nama_role !== "pengurus_ormawa" && activeUser.nama_role !== "admin_bem")) {
      banner.hidden = true;
      return;
    }

    const isAdmin = activeUser.nama_role === "admin_bem";
    banner.innerHTML = "";
    banner.hidden = false;

    const info = document.createElement("div");
    const title = document.createElement("strong");
    title.textContent = "Sesi Aktif: " + (isAdmin ? activeUser.nama_lengkap : activeUser.asal_organisasi || activeUser.nama_lengkap);
    const note = document.createElement("span");
    note.textContent = isAdmin
      ? " — Anda sedang meninjau direktori template ruangan publik sebagai Admin BEM."
      : " — Anda sedang mengakses direktori template ruangan sebagai pengurus Ormawa.";
    info.append(title, note);

    const actions = document.createElement("div");
    actions.className = "ormawa-return-banner__actions";
    const backBtn = document.createElement("a");
    backBtn.href = isAdmin ? "../admin/dashboard.html" : "../ormawa/dashboard.html";
    backBtn.className = "btn btn--navy btn--sm";
    backBtn.textContent = isAdmin ? "← Kembali ke Dashboard Admin" : "← Kembali ke Dashboard Ormawa";
    actions.appendChild(backBtn);

    banner.append(info, actions);
  }

  document.addEventListener("DOMContentLoaded", function () {
    renderOrmawaReturnBanner();
    initTemplateDirectoryPage();
  });
})(window);
