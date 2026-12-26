(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  // =========================================================================
  // 1. Surat Masuk List & Filtering (admin/surat-masuk.html)
  // =========================================================================
  function initSuratMasukPage() {
    const layout = BEM_PORTAL.ADMIN_LAYOUT;
    const service = BEM_PORTAL.ADMIN_SERVICE;
    if (!layout || !service) return;

    const tbody = document.getElementById("sm-table-body");
    if (!tbody) return;

    const adminUser = layout.init("surat-masuk");
    if (!adminUser) return;

    const searchInput = document.getElementById("sm-search");
    const orgSelect = document.getElementById("sm-org");
    const catSelect = document.getElementById("sm-category");
    const statusSelect = document.getElementById("sm-status");
    const periodSelect = document.getElementById("sm-period");
    const sortSelect = document.getElementById("sm-sort");
    const resetBtn = document.getElementById("sm-reset-btn");
    const emptyResetBtn = document.getElementById("sm-empty-reset-btn");
    const countEl = document.getElementById("sm-count");
    const mobileList = document.getElementById("sm-mobile-list");
    const emptyState = document.getElementById("sm-empty");
    const paginationEl = document.getElementById("sm-pagination");

    let currentPage = 1;
    const pageSize = 8;

    function populateDynamicFilters() {
      const letters = service.getAllLetters();
      const orgs = service.getOrganizationOptions(letters);
      const months = service.getMonthOptions(letters);

      const prevOrg = orgSelect.value;
      orgSelect.innerHTML = '<option value="Semua">Semua Organisasi</option>';
      orgs.forEach(function (org) {
        const opt = document.createElement("option");
        opt.value = org;
        opt.textContent = org;
        orgSelect.appendChild(opt);
      });
      if (orgs.indexOf(prevOrg) !== -1) orgSelect.value = prevOrg;

      const prevPeriod = periodSelect.value;
      periodSelect.innerHTML = '<option value="Semua">Semua Periode</option>';
      months.forEach(function (m) {
        const opt = document.createElement("option");
        opt.value = m.value;
        opt.textContent = m.label;
        periodSelect.appendChild(opt);
      });
      if (months.some(function (m) { return m.value === prevPeriod; })) {
        periodSelect.value = prevPeriod;
      }
    }

    function applyFilterAndRender() {
      const all = service.getAllLetters();
      const filtered = service.filterLetters(all, {
        query: searchInput.value,
        org: orgSelect.value,
        jenis: catSelect.value,
        status: statusSelect.value,
        period: periodSelect.value,
        sort: sortSelect.value
      });

      const pageInfo = service.paginateItems(filtered, currentPage, pageSize);
      currentPage = pageInfo.page;

      countEl.textContent = "Menampilkan " + filtered.length + " dari " + all.length + " pengajuan E-Surat";
      tbody.innerHTML = "";
      mobileList.innerHTML = "";

      if (filtered.length === 0) {
        emptyState.hidden = false;
        layout.renderPagination(paginationEl, { total: 0 }, applyFilterAndRender);
        return;
      }
      emptyState.hidden = true;

      pageInfo.items.forEach(function (letter) {
        tbody.appendChild(buildTableRow(letter));
        mobileList.appendChild(buildMobileCard(letter));
      });

      layout.renderPagination(paginationEl, pageInfo, function (nextPage) {
        currentPage = nextPage;
        applyFilterAndRender();
      });
    }

    function createContextualActions(letter) {
      const wrap = document.createElement("div");
      wrap.className = "table-actions";

      if (letter.status_terkini === "Terkirim") {
        const reviewBtn = document.createElement("button");
        reviewBtn.type = "button";
        reviewBtn.className = "btn btn--navy btn--sm";
        reviewBtn.textContent = "Mulai Peninjauan";
        reviewBtn.addEventListener("click", function () {
          layout.confirmAction({
            badge: "Transisi Peninjauan",
            title: "Mulai Peninjauan Dokumen?",
            message:
              "Status surat " +
              letter.nomor_surat +
              " (" +
              letter.asal_organisasi +
              ") akan berubah dari Terkirim ke Dalam Peninjauan sebelum Anda membuka pemeriksaan inline.",
            confirmLabel: "Mulai Peninjauan",
            onConfirm: function () {
              const res = service.startReview(letter.id_surat, letter.current_version);
              if (!res.ok) {
                if (BEM_PORTAL.UI) BEM_PORTAL.UI.showToast(res.message);
                applyFilterAndRender();
                return;
              }
              global.location.href = "detail-surat.html?id=" + letter.id_surat;
            }
          });
        });
        wrap.appendChild(reviewBtn);
      }

      const detailLink = document.createElement("a");
      detailLink.href = "detail-surat.html?id=" + letter.id_surat;
      detailLink.className =
        letter.status_terkini === "Dalam Peninjauan" ? "btn btn--navy btn--sm" : "btn btn--ghost-dark btn--sm";
      detailLink.textContent = letter.status_terkini === "Dalam Peninjauan" ? "Tinjau & Putuskan" : "Buka Detail";
      wrap.appendChild(detailLink);

      if (letter.status_terkini === "Disetujui" && letter.file_tervalidasi_pdf) {
        const dlBtn = document.createElement("button");
        dlBtn.type = "button";
        dlBtn.className = "btn btn--gold btn--sm";
        dlBtn.textContent = "Unduh PDF";
        dlBtn.addEventListener("click", function () {
          if (BEM_PORTAL.UI) {
            BEM_PORTAL.UI.triggerFileDownload(
              letter.file_tervalidasi_pdf,
              "Tervalidasi-" + letter.nomor_surat.replace(/[^a-zA-Z0-9_-]/g, "_") + ".pdf"
            );
          }
        });
        wrap.appendChild(dlBtn);
      }

      return wrap;
    }

    function buildTableRow(letter) {
      const tr = document.createElement("tr");

      const tdNum = document.createElement("td");
      const numStrong = document.createElement("strong");
      numStrong.textContent = letter.nomor_surat;
      tdNum.appendChild(numStrong);

      const tdOrg = document.createElement("td");
      const orgStrong = document.createElement("div");
      orgStrong.style.fontWeight = "600";
      orgStrong.textContent = letter.asal_organisasi;
      const pj = document.createElement("small");
      pj.style.color = "var(--ink-500)";
      pj.textContent = letter.nama_pengaju;
      tdOrg.append(orgStrong, pj);

      const tdSubject = document.createElement("td");
      const subTitle = document.createElement("div");
      subTitle.style.fontWeight = "600";
      subTitle.textContent = letter.perihal;
      const subCat = document.createElement("small");
      subCat.style.color = "var(--ink-500)";
      subCat.textContent = letter.jenis_surat;
      tdSubject.append(subTitle, subCat);

      const tdDate = document.createElement("td");
      tdDate.textContent = service.formatDateTimeWIB(letter.tgl_pengajuan);

      const tdVer = document.createElement("td");
      tdVer.textContent = "v" + (letter.current_version || 1);

      const tdStatus = document.createElement("td");
      tdStatus.appendChild(service.createStatusBadge(letter.status_terkini));

      const tdAct = document.createElement("td");
      tdAct.appendChild(createContextualActions(letter));

      tr.append(tdNum, tdOrg, tdSubject, tdDate, tdVer, tdStatus, tdAct);
      return tr;
    }

    function buildMobileCard(letter) {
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
        " · Versi " +
        (letter.current_version || 1) +
        " · " +
        service.formatDateTimeWIB(letter.tgl_pengajuan);

      card.append(top, h3, meta, createContextualActions(letter));
      return card;
    }

    function resetAllFilters() {
      searchInput.value = "";
      orgSelect.value = "Semua";
      catSelect.value = "Semua";
      statusSelect.value = "Semua";
      periodSelect.value = "Semua";
      sortSelect.value = "desc";
      currentPage = 1;
      applyFilterAndRender();
    }

    [searchInput, orgSelect, catSelect, statusSelect, periodSelect, sortSelect].forEach(function (ctrl) {
      ctrl.addEventListener("input", function () {
        currentPage = 1;
        applyFilterAndRender();
      });
      ctrl.addEventListener("change", function () {
        currentPage = 1;
        applyFilterAndRender();
      });
    });

    resetBtn.addEventListener("click", resetAllFilters);
    emptyResetBtn.addEventListener("click", resetAllFilters);

    populateDynamicFilters();
    applyFilterAndRender();
  }

  // =========================================================================
  // 2. Inline Review & Approval Detail (admin/detail-surat.html)
  // =========================================================================
  function initAdminDetailPage() {
    const layout = BEM_PORTAL.ADMIN_LAYOUT;
    const service = BEM_PORTAL.ADMIN_SERVICE;
    if (!layout || !service) return;

    const wrap = document.getElementById("admin-detail-wrap");
    if (!wrap) return;

    const adminUser = layout.init("surat-masuk");
    if (!adminUser) return;

    const params = new URLSearchParams(global.location.search);
    const idSurat = params.get("id");

    const errorCard = document.getElementById("admin-detail-error");
    const errorTitle = document.getElementById("admin-detail-error-title");
    const errorMsg = document.getElementById("admin-detail-error-msg");

    let activeObjectUrl = null;
    let activePreviewKey = null;
    let activePreviewFilename = "dokumen-surat.pdf";
    let isApproving = false;

    function revokePreviewUrl() {
      if (activeObjectUrl) {
        URL.revokeObjectURL(activeObjectUrl);
        activeObjectUrl = null;
      }
    }

    function showNotFound(title, msg) {
      wrap.hidden = true;
      errorCard.hidden = false;
      errorTitle.textContent = title;
      errorMsg.textContent = msg;
    }

    function loadPdfIntoViewer(fileRef, labelText, filename) {
      const labelEl = document.getElementById("admin-preview-label");
      const wrapEl = document.getElementById("admin-pdf-wrap");
      const frameEl = document.getElementById("admin-pdf-frame");
      const missingEl = document.getElementById("admin-doc-missing");
      const missingText = document.getElementById("admin-doc-missing-text");
      const dlBtn = document.getElementById("admin-btn-download-preview");

      activePreviewKey = fileRef;
      activePreviewFilename = filename || "dokumen-surat.pdf";
      if (labelEl) labelEl.textContent = labelText || "";
      revokePreviewUrl();

      if (!fileRef) {
        wrapEl.hidden = true;
        frameEl.removeAttribute("src");
        missingEl.hidden = false;
        missingText.textContent = "Belum ada berkas PDF pada entri ini.";
        dlBtn.disabled = true;
        return;
      }

      if (fileRef.indexOf("local-idb://") === 0) {
        service.getLocalPdfBlobUrl(fileRef).then(function (blobUrl) {
          if (blobUrl) {
            activeObjectUrl = blobUrl;
            frameEl.src = blobUrl;
            wrapEl.hidden = false;
            missingEl.hidden = true;
            dlBtn.disabled = false;
          } else {
            frameEl.removeAttribute("src");
            wrapEl.hidden = true;
            missingEl.hidden = false;
            dlBtn.disabled = true;
            missingText.textContent =
              "Berkas PDF unggahan lokal (" +
              activePreviewFilename +
              ") tidak tersedia di IndexedDB sesi ini. Persetujuan dinonaktifkan sementara bila berkas terakhir hilang.";
          }
        });
        return;
      }

      frameEl.src = "../" + fileRef;
      wrapEl.hidden = false;
      missingEl.hidden = true;
      dlBtn.disabled = false;
    }

    function renderTrackingFlow(letter, history) {
      const container = document.getElementById("tracking-flow");
      if (!container) return;
      container.innerHTML = "";

      const status = letter.status_terkini;
      const hadRevision = history.some(function (h) {
        return h.status_tahapan === "Perlu Revisi";
      });
      const revCount = history.filter(function (h) {
        return h.status_tahapan === "Perlu Revisi";
      }).length;

      const nodes = [
        {
          title: "1. Terkirim",
          desc: status === "Terkirim" ? "Menunggu tindakan Admin BEM" : "Masuk ke antrean",
          cls: status === "Terkirim" ? "is-current" : "is-done"
        },
        {
          title: "2. Dalam Peninjauan",
          desc:
            status === "Dalam Peninjauan"
              ? "Sedang ditinjau Admin BEM"
              : status === "Terkirim"
                ? "Belum dimulai"
                : "Peninjauan berjalan/selesai",
          cls:
            status === "Dalam Peninjauan"
              ? "is-current"
              : status === "Perlu Revisi" || status === "Disetujui"
                ? "is-done"
                : ""
        },
        {
          title: "Perlu Revisi (Opsional)",
          desc:
            status === "Perlu Revisi"
              ? "Menunggu revisi Ormawa"
              : status === "Disetujui" && !hadRevision
                ? "Tidak diperlukan (dilewati)"
                : hadRevision
                  ? revCount + "x siklus revisi tercatat"
                  : "Hanya jika diminta Admin",
          cls:
            status === "Perlu Revisi"
              ? "is-revision"
              : status === "Disetujui" && !hadRevision
                ? "is-skipped"
                : hadRevision
                  ? "is-done"
                  : "is-skipped"
        },
        {
          title: "Disetujui",
          desc: status === "Disetujui" ? "PDF tervalidasi diterbitkan" : "Menunggu keputusan akhir",
          cls: status === "Disetujui" ? "is-done" : ""
        }
      ];

      nodes.forEach(function (n) {
        const div = document.createElement("div");
        div.className = "tracking-node" + (n.cls ? " " + n.cls : "");
        const st = document.createElement("strong");
        st.textContent = n.title;
        const sm = document.createElement("small");
        sm.textContent = n.desc;
        div.append(st, sm);
        container.appendChild(div);
      });
    }

    function showActionFeedback(type, message) {
      const fb = document.getElementById("action-feedback");
      if (!fb) return;
      fb.hidden = false;
      fb.className = "form-feedback form-feedback--" + type;
      fb.textContent = message;
    }

    function renderActionPanel(letter) {
      const panel = document.getElementById("admin-action-panel");
      if (!panel) return;
      panel.innerHTML = "";

      const status = letter.status_terkini;

      if (status === "Terkirim") {
        const step = document.createElement("div");
        step.className = "action-step-box";
        const h3 = document.createElement("h3");
        h3.textContent = "Tahap 1: Mulai Peninjauan Dokumen";
        const p = document.createElement("p");
        p.textContent =
          "Surat masih berstatus Terkirim. Permintaan revisi dan persetujuan dikunci sampai Anda memulai peninjauan secara eksplisit.";

        const btn = document.createElement("button");
        btn.type = "button";
        btn.id = "btn-start-review";
        btn.className = "btn btn--navy btn--sm";
        btn.textContent = "Mulai Peninjauan";
        btn.addEventListener("click", function () {
          layout.confirmAction({
            badge: "Mulai Peninjauan",
            title: "Ubah Status ke Dalam Peninjauan?",
            message:
              "Sistem akan mencatat Anda sebagai peninjau dokumen versi " +
              (letter.current_version || 1) +
              " pada timeline histori surat.",
            confirmLabel: "Ya, Mulai Peninjauan",
            onConfirm: function () {
              const res = service.startReview(letter.id_surat, letter.current_version);
              if (!res.ok) {
                showActionFeedback("error", res.message);
                return;
              }
              showActionFeedback("success", "Status diperbarui ke Dalam Peninjauan.");
              renderDetail();
            }
          });
        });

        step.append(h3, p, btn);
        panel.appendChild(step);
        return;
      }

      if (status === "Dalam Peninjauan") {
        // Revision request box
        const revBox = document.createElement("div");
        revBox.className = "action-step-box action-step-box--warn";

        const revH3 = document.createElement("h3");
        revH3.textContent = "Opsi A: Minta Perbaikan / Revisi ke Ormawa";
        const revP = document.createElement("p");
        revP.textContent =
          "Masukkan catatan koreksi yang jelas (minimal 5 karakter). Ormawa akan diminta mengunggah berkas PDF revisi baru.";

        const fg = document.createElement("div");
        fg.className = "form-group";
        fg.style.marginBottom = "0.7rem";
        const lbl = document.createElement("label");
        lbl.setAttribute("for", "revision-note-input");
        lbl.textContent = "Catatan Revisi untuk Pengurus Ormawa *";
        const ta = document.createElement("textarea");
        ta.id = "revision-note-input";
        ta.rows = 3;
        ta.placeholder = "Contoh: Lampirkan rincian daftar alat beserta tanggal pengembalian pada halaman kedua...";
        ta.style.width = "100%";
        ta.style.padding = "0.55rem 0.7rem";
        ta.style.borderRadius = "8px";
        ta.style.border = "1px solid var(--border-200)";
        ta.style.font = "inherit";
        fg.append(lbl, ta);

        const revBtn = document.createElement("button");
        revBtn.type = "button";
        revBtn.id = "btn-request-revision";
        revBtn.className = "btn btn--danger-outline btn--sm";
        revBtn.textContent = "Kirim Permintaan Revisi";
        revBtn.addEventListener("click", function () {
          const note = ta.value.trim();
          if (note.length < 5) {
            showActionFeedback("error", "Catatan revisi wajib diisi minimal 5 karakter.");
            ta.focus();
            return;
          }
          layout.confirmAction({
            badge: "Permintaan Revisi",
            title: "Kirim Permintaan Revisi?",
            message:
              "Status surat akan berubah ke Perlu Revisi dan catatan Anda ditampilkan pada dashboard pengaju (" +
              letter.asal_organisasi +
              ").",
            confirmLabel: "Kirim Revisi",
            tone: "danger",
            onConfirm: function () {
              const res = service.requestRevision(letter.id_surat, note, letter.current_version);
              if (!res.ok) {
                showActionFeedback("error", res.message);
                return;
              }
              showActionFeedback("success", "Permintaan revisi terkirim ke Ormawa. Status kini Perlu Revisi.");
              renderDetail();
            }
          });
        });

        revBox.append(revH3, revP, fg, revBtn);

        // Approval box
        const appBox = document.createElement("div");
        appBox.className = "action-step-box action-step-box--success";

        const appH3 = document.createElement("h3");
        appH3.textContent = "Opsi B: Setujui Surat & Terbitkan PDF Tervalidasi";
        const appP = document.createElement("p");
        appP.textContent =
          "Sistem akan menyematkan lembar validasi internal pada versi dokumen terbaru (v" +
          (letter.current_version || 1) +
          ") dan menyimpan salinan permanen di arsip.";

        const appBtn = document.createElement("button");
        appBtn.type = "button";
        appBtn.id = "btn-approve-letter";
        appBtn.className = "btn btn--navy btn--sm";
        appBtn.textContent = isApproving ? "Menyusun PDF Validasi..." : "Setujui Surat & Terbitkan PDF";
        appBtn.disabled = isApproving;

        appBtn.addEventListener("click", function () {
          layout.confirmAction({
            badge: "Persetujuan Akhir",
            title: "Setujui Surat & Terbitkan Salinan PDF?",
            message:
              "Anda akan menyetujui surat " +
              letter.nomor_surat +
              " versi " +
              (letter.current_version || 1) +
              ". Salinan PDF bertanda VALIDASI DEMONSTRASI — BUKAN DOKUMEN RESMI akan langsung tersedia bagi " +
              letter.asal_organisasi +
              ".",
            confirmLabel: "Setujui Sekarang",
            onConfirm: function () {
              if (isApproving) return;
              isApproving = true;
              appBtn.disabled = true;
              appBtn.textContent = "Menyusun PDF Validasi...";

              service
                .approveLetter(letter.id_surat, letter.current_version)
                .then(function (res) {
                  isApproving = false;
                  showActionFeedback(
                    "success",
                    "Surat berhasil disetujui! Salinan PDF tervalidasi internal (" +
                      (res.generationMode === "appended_page" ? "halaman validasi ditambahkan ke PDF" : "lembar validasi PDF diterbitkan") +
                      ") siap diunduh."
                  );
                  renderDetail("approved");
                })
                .catch(function (err) {
                  isApproving = false;
                  appBtn.disabled = false;
                  appBtn.textContent = "Setujui Surat & Terbitkan PDF";
                  showActionFeedback(
                    "error",
                    (err && err.message) || "Gagal menerbitkan PDF tervalidasi. Status tetap Dalam Peninjauan."
                  );
                });
            }
          });
        });

        appBox.append(appH3, appP, appBtn);
        panel.append(revBox, appBox);
        return;
      }

      if (status === "Perlu Revisi") {
        const latestRev = service.getLatestRevisionNote(letter.id_surat);
        const box = document.createElement("div");
        box.className = "action-step-box action-step-box--warn";

        const h3 = document.createElement("h3");
        h3.textContent = "Menunggu Unggah Ulang dari Pengurus Ormawa";

        const p = document.createElement("p");
        p.textContent =
          "Persetujuan dan penolakan ulang dikunci selama status Perlu Revisi. Setelah " +
          letter.asal_organisasi +
          " mengunggah berkas revisi baru, surat akan kembali ke status Terkirim untuk ditinjau.";

        const noteDiv = document.createElement("div");
        noteDiv.className = "timeline-note";
        noteDiv.id = "latest-revision-note-display";
        noteDiv.textContent =
          "Catatan revisi terakhir: " +
          (latestRev && latestRev.catatan_revisi ? latestRev.catatan_revisi : "-");

        box.append(h3, p, noteDiv);
        panel.appendChild(box);
        return;
      }

      if (status === "Disetujui") {
        const box = document.createElement("div");
        box.className = "action-step-box action-step-box--success";

        const h3 = document.createElement("h3");
        h3.textContent = "Surat Telah Disetujui & Diarsipkan";

        const p = document.createElement("p");
        p.textContent =
          "Disetujui pada " +
          service.formatDateTimeWIB(letter.approved_at) +
          ". Dokumen bertanda validasi internal (bukan tanda tangan elektronik tersertifikasi) tersimpan permanen di arsip.";

        const actions = document.createElement("div");
        actions.className = "table-actions";

        const dlBtn = document.createElement("button");
        dlBtn.type = "button";
        dlBtn.className = "btn btn--navy btn--sm";
        dlBtn.textContent = "Unduh Salinan PDF Tervalidasi";
        dlBtn.addEventListener("click", function () {
          if (BEM_PORTAL.UI) {
            BEM_PORTAL.UI.triggerFileDownload(
              letter.file_tervalidasi_pdf,
              "Tervalidasi-" + letter.nomor_surat.replace(/[^a-zA-Z0-9_-]/g, "_") + ".pdf"
            );
          }
        });
        actions.appendChild(dlBtn);

        box.append(h3, p, actions);
        panel.appendChild(box);
      }
    }

    function renderVersionsAndSelectPreview(letter, history, preferredTarget) {
      const tabsEl = document.getElementById("admin-version-tabs");
      const listEl = document.getElementById("admin-version-list");
      const versions = service.getDocumentVersions(letter, history);

      tabsEl.innerHTML = "";
      listEl.innerHTML = "";

      const previewEntries = versions.map(function (v) {
        return {
          key: "v" + v.version,
          tabLabel: "Versi " + v.version + (v.docType === "original" ? " (Awal)" : " (Revisi)"),
          fullLabel: v.label + " — " + v.fileName,
          fileRef: v.fileRef,
          fileName: v.fileName,
          meta: "Diunggah " + service.formatDateTimeWIB(v.uploadedAt)
        };
      });

      if (letter.status_terkini === "Disetujui" && letter.file_tervalidasi_pdf) {
        previewEntries.push({
          key: "approved",
          tabLabel: "PDF Tervalidasi",
          fullLabel: "Salinan Tervalidasi Internal — " + letter.nomor_surat,
          fileRef: letter.file_tervalidasi_pdf,
          fileName: "Tervalidasi-" + letter.nomor_surat.replace(/[^a-zA-Z0-9_-]/g, "_") + ".pdf",
          meta: "Diterbitkan " + service.formatDateTimeWIB(letter.approved_at)
        });
      }

      let selectedEntry = previewEntries[previewEntries.length - 1];
      if (preferredTarget === "approved") {
        const found = previewEntries.find(function (e) { return e.key === "approved"; });
        if (found) selectedEntry = found;
      }

      function activateEntry(entry) {
        tabsEl.querySelectorAll(".version-tab").forEach(function (btn) {
          btn.classList.toggle("is-active", btn.getAttribute("data-ver-key") === entry.key);
        });
        loadPdfIntoViewer(entry.fileRef, entry.fullLabel, entry.fileName);
      }

      previewEntries.forEach(function (entry) {
        const tabBtn = document.createElement("button");
        tabBtn.type = "button";
        tabBtn.className = "version-tab" + (entry.key === selectedEntry.key ? " is-active" : "");
        tabBtn.setAttribute("data-ver-key", entry.key);
        tabBtn.textContent = entry.tabLabel;
        tabBtn.addEventListener("click", function () {
          activateEntry(entry);
        });
        tabsEl.appendChild(tabBtn);

        const row = document.createElement("div");
        row.className = "version-row";

        const left = document.createElement("div");
        const st = document.createElement("strong");
        st.textContent = entry.fullLabel;
        const sm = document.createElement("small");
        sm.textContent = entry.meta;
        left.append(st, sm);

        const right = document.createElement("div");
        right.className = "version-row__actions";

        const pvBtn = document.createElement("button");
        pvBtn.type = "button";
        pvBtn.className = "btn btn--ghost-dark btn--sm";
        pvBtn.textContent = "Tampilkan";
        pvBtn.addEventListener("click", function () {
          activateEntry(entry);
        });

        const dlBtn = document.createElement("button");
        dlBtn.type = "button";
        dlBtn.className = "btn btn--navy btn--sm";
        dlBtn.textContent = "Unduh";
        dlBtn.addEventListener("click", function () {
          if (BEM_PORTAL.UI) {
            BEM_PORTAL.UI.triggerFileDownload(entry.fileRef, entry.fileName);
          }
        });

        right.append(pvBtn, dlBtn);
        row.append(left, right);
        listEl.appendChild(row);
      });

      if (selectedEntry) {
        activateEntry(selectedEntry);
      }
    }

    function renderTimeline(history) {
      const ol = document.getElementById("admin-detail-timeline");
      if (!ol) return;
      ol.innerHTML = "";

      history.forEach(function (item) {
        const li = document.createElement("li");
        li.className = "timeline-item";
        if (item.status_tahapan === "Perlu Revisi") li.classList.add("timeline-item--revision");
        if (item.status_tahapan === "Disetujui") li.classList.add("timeline-item--approved");

        const top = document.createElement("div");
        top.className = "timeline-item__top";
        const time = document.createElement("span");
        time.className = "timeline-item__time";
        time.textContent = service.formatDateTimeWIB(item.waktu_update) + " · Versi " + (item.versi || 1);
        top.append(service.createStatusBadge(item.status_tahapan), time);

        const desc = document.createElement("p");
        desc.className = "timeline-item__desc";
        desc.textContent = item.aksi;

        const actor = document.createElement("div");
        actor.className = "timeline-item__actor";
        actor.textContent = "Oleh: " + item.actor_label;

        li.append(top, desc, actor);

        if (item.catatan_revisi) {
          const note = document.createElement("div");
          note.className = "timeline-note";
          note.textContent = "Catatan Revisi: " + item.catatan_revisi;
          li.appendChild(note);
        }

        ol.appendChild(li);
      });
    }

    function renderDetail(preferredPreviewKey) {
      const lookup = service.getLetterById(idSurat, null);
      if (lookup.status !== "ok" || !lookup.letter) {
        showNotFound("Surat Tidak Ditemukan", "Identitas surat tidak valid atau belum terdaftar di antrean E-Surat.");
        return;
      }

      const letter = lookup.letter;
      const history = service.getTrackingHistory(letter.id_surat);

      errorCard.hidden = true;
      wrap.hidden = false;

      document.title = letter.nomor_surat + " — Peninjauan Admin BEM";
      document.getElementById("breadcrumb-surat").textContent = letter.nomor_surat;
      document.getElementById("detail-jenis-eyebrow").textContent = letter.jenis_surat + " · " + letter.asal_organisasi;
      document.getElementById("detail-perihal-title").textContent = letter.perihal;

      const badgeHost = document.getElementById("detail-current-badge");
      badgeHost.innerHTML = "";
      badgeHost.appendChild(service.createStatusBadge(letter.status_terkini));

      document.getElementById("last-sync-time").textContent =
        "Disinkronkan pada: " + service.formatDateTimeWIB(service.nowJakartaIso());

      document.getElementById("info-nomor").textContent = letter.nomor_surat;
      document.getElementById("info-jenis").textContent = letter.jenis_surat;
      document.getElementById("info-ormawa").textContent = letter.asal_organisasi;
      document.getElementById("info-pengaju").textContent = letter.nama_pengaju;
      document.getElementById("info-tanggal").textContent = service.formatDateTimeWIB(letter.tgl_pengajuan);
      document.getElementById("info-status-text").textContent =
        "Versi " + (letter.current_version || 1) + " · " + letter.status_terkini;

      renderTrackingFlow(letter, history);
      renderActionPanel(letter);
      renderVersionsAndSelectPreview(letter, history, preferredPreviewKey);
      renderTimeline(history);
    }

    document.getElementById("admin-btn-download-preview").addEventListener("click", function () {
      if (activePreviewKey && BEM_PORTAL.UI) {
        BEM_PORTAL.UI.triggerFileDownload(activePreviewKey, activePreviewFilename);
      }
    });

    document.getElementById("btn-refresh-admin-detail").addEventListener("click", function () {
      renderDetail();
      if (BEM_PORTAL.UI) BEM_PORTAL.UI.showToast("Data surat dan histori disegarkan.");
    });

    global.addEventListener("beforeunload", revokePreviewUrl);
    renderDetail();
  }

  document.addEventListener("DOMContentLoaded", function () {
    initSuratMasukPage();
    initAdminDetailPage();
  });
})(window);
