(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  function initDetailSuratPage() {
    const layout = BEM_PORTAL.ORMAWA_LAYOUT;
    const service = BEM_PORTAL.ORMAWA_SERVICE;
    if (!layout || !service) return;

    const user = layout.init("riwayat");
    if (!user) return;

    const params = new URLSearchParams(global.location.search);
    const idSurat = params.get("id");

    const errorSection = document.getElementById("detail-error-state");
    const errorTitle = document.getElementById("detail-error-title");
    const errorMsg = document.getElementById("detail-error-msg");
    const contentWrap = document.getElementById("detail-content-wrap");

    let activeObjectUrl = null;
    let pollTimer = null;

    function revokeActiveUrl() {
      if (activeObjectUrl) {
        URL.revokeObjectURL(activeObjectUrl);
        activeObjectUrl = null;
      }
    }

    function showError(title, msg) {
      if (contentWrap) contentWrap.hidden = true;
      if (errorSection) errorSection.hidden = false;
      if (errorTitle) errorTitle.textContent = title;
      if (errorMsg) errorMsg.textContent = msg;
      if (pollTimer) global.clearInterval(pollTimer);
    }

    function loadDocumentIntoPreview(fileRef, labelText) {
      const labelEl = document.getElementById("preview-doc-label");
      const unavailEl = document.getElementById("doc-unavailable-notice");
      const unavailText = document.getElementById("doc-unavailable-text");
      const wrapEl = document.getElementById("detail-pdf-wrap");
      const frameEl = document.getElementById("detail-pdf-frame");

      if (labelEl) labelEl.textContent = labelText;
      revokeActiveUrl();

      if (!fileRef) {
        if (wrapEl) wrapEl.hidden = true;
        if (unavailEl) unavailEl.hidden = false;
        return;
      }

      if (fileRef.indexOf("local-idb://") === 0) {
        service.getLocalPdfBlobUrl(fileRef).then(function (blobUrl) {
          if (blobUrl) {
            activeObjectUrl = blobUrl;
            if (frameEl) frameEl.src = blobUrl;
            if (wrapEl) wrapEl.hidden = false;
            if (unavailEl) unavailEl.hidden = true;
          } else {
            if (frameEl) frameEl.removeAttribute("src");
            if (wrapEl) wrapEl.hidden = true;
            if (unavailEl) unavailEl.hidden = false;
            if (unavailText) {
              unavailText.textContent =
                "Berkas PDF unggahan lokal sementara tidak tersedia lintas sesi atau peramban pada penyimpanan lokal.";
            }
          }
        });
        return;
      }

      if (frameEl) frameEl.src = "../" + fileRef;
      if (wrapEl) wrapEl.hidden = false;
      if (unavailEl) unavailEl.hidden = true;
    }

    function renderTrackingFlow(letter, history) {
      const container = document.getElementById("tracking-flow");
      if (!container) return;
      container.innerHTML = "";

      const status = letter.status_terkini;
      const hadRevision = history.some(function (h) {
        return h.status_tahapan === "Perlu Revisi";
      });
      const revCycles = history.filter(function (h) {
        return h.status_tahapan === "Perlu Revisi";
      }).length;

      const nodes = [
        {
          title: "1. Terkirim",
          desc:
            status === "Terkirim"
              ? "Sedang menunggu peninjauan"
              : "Berkas diterima antrean",
          cls: status === "Terkirim" ? "is-current" : "is-done"
        },
        {
          title: "2. Dalam Peninjauan",
          desc:
            status === "Dalam Peninjauan"
              ? "Diperiksa Admin BEM"
              : status === "Terkirim"
                ? "Menunggu giliran"
                : "Telah diperiksa",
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
              ? "Menunggu perbaikan Ormawa"
              : status === "Disetujui" && !hadRevision
                ? "Tidak diperlukan (dilewati)"
                : hadRevision
                  ? "Riwayat " + revCycles + "x permintaan revisi"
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
          desc:
            status === "Disetujui"
              ? "Salinan PDF tervalidasi siap"
              : "Menunggu persetujuan akhir",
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

    function renderAll(isRefresh) {
      const liveUser = service.getCurrentDemoUser();
      const isOrmawa = liveUser && (service.isOrmawaRoleName ? service.isOrmawaRoleName(liveUser.nama_role) : liveUser.nama_role === "ormawa");
      if (!isOrmawa) {
        if (pollTimer) global.clearInterval(pollTimer);
        service.requireOrmawaSession();
        return;
      }

      const lookup = service.getLetterById(idSurat, liveUser.id_user);
      if (lookup.status === "not_found") {
        showError("Surat Tidak Ditemukan", "Identitas surat tidak valid atau data pengajuan tidak tersedia.");
        return;
      }
      if (lookup.status === "forbidden") {
        showError(
          "Akses Ditolak",
          "Anda tidak memiliki akses ke surat ini karena dokumen tercatat milik organisasi mahasiswa lain."
        );
        return;
      }

      const letter = lookup.letter;
      const history = service.getTrackingHistory(letter.id_surat);
      const versions = service.getDocumentVersions(letter, history);

      if (errorSection) errorSection.hidden = true;
      if (contentWrap) contentWrap.hidden = false;

      document.title = letter.nomor_surat + " — Detail E-Surat Ormawa";

      document.getElementById("breadcrumb-surat").textContent = letter.nomor_surat;
      document.getElementById("detail-jenis-eyebrow").textContent = letter.jenis_surat;
      document.getElementById("detail-perihal-title").textContent = letter.perihal;

      const badgeWrap = document.getElementById("detail-current-badge");
      if (badgeWrap) {
        badgeWrap.innerHTML = "";
        const badge = document.createElement("span");
        badge.className = layout.getStatusClass(letter.status_terkini);
        badge.textContent = letter.status_terkini;
        badgeWrap.appendChild(badge);
      }

      const syncEl = document.getElementById("last-sync-time");
      if (syncEl) {
        syncEl.textContent =
          "Terakhir disegarkan: " + service.formatDateTimeWIB(service.nowJakartaIso());
      }

      // Contextual Actions (Header)
      const actionsWrap = document.getElementById("detail-contextual-actions");
      if (actionsWrap) {
        actionsWrap.innerHTML = "";
        const backBtn = document.createElement("a");
        backBtn.href = "riwayat-surat.html";
        backBtn.className = "btn btn--ghost-dark btn--sm";
        backBtn.textContent = "← Riwayat Surat";
        actionsWrap.appendChild(backBtn);

        if (letter.status_terkini === "Perlu Revisi") {
          const revBtn = document.createElement("a");
          revBtn.href = "revisi-surat.html?id=" + encodeURIComponent(letter.id_surat);
          revBtn.className = "btn btn--navy btn--sm";
          revBtn.textContent = "Unggah Revisi";
          actionsWrap.appendChild(revBtn);
        } else if (letter.status_terkini === "Disetujui") {
          const approved = service.getApprovedDocument(letter.id_surat, liveUser.id_user);
          if (approved) {
            const dlBtn = document.createElement("button");
            dlBtn.type = "button";
            dlBtn.className = "btn btn--gold btn--sm";
            dlBtn.textContent = "Unduh Surat Tervalidasi";
            dlBtn.addEventListener("click", function () {
              if (BEM_PORTAL.UI && typeof BEM_PORTAL.UI.triggerFileDownload === "function") {
                BEM_PORTAL.UI.triggerFileDownload(
                  approved.file_path,
                  "surat-tervalidasi-" + letter.id_surat + ".pdf"
                );
              }
            });
            actionsWrap.appendChild(dlBtn);
          }
        }
      }

      // Metadata
      document.getElementById("info-nomor").textContent = letter.nomor_surat;
      document.getElementById("info-jenis").textContent = letter.jenis_surat;
      document.getElementById("info-ormawa").textContent = liveUser.asal_organisasi || "-";
      document.getElementById("info-tanggal").textContent = service.formatDateTimeWIB(letter.tgl_pengajuan);
      document.getElementById("info-versi").textContent = "Versi " + (letter.current_version || 1);
      document.getElementById("info-status-text").textContent = letter.status_terkini;

      // Tracking Flow
      renderTrackingFlow(letter, history);

      // Revision Callout (ONLY when Perlu Revisi)
      const revCallout = document.getElementById("detail-revision-callout");
      if (revCallout) {
        if (letter.status_terkini === "Perlu Revisi") {
          const latestNote = service.getLatestRevisionNote(letter.id_surat);
          revCallout.hidden = false;
          document.getElementById("detail-revision-note-text").textContent = latestNote
            ? latestNote.catatan_revisi
            : "Admin BEM meminta perbaikan pada dokumen yang diajukan.";
          document.getElementById("btn-go-revisi").href =
            "revisi-surat.html?id=" + encodeURIComponent(letter.id_surat);
        } else {
          revCallout.hidden = true;
        }
      }

      // Approved Box (ONLY when Disetujui AND approved doc exists)
      const approvedBox = document.getElementById("detail-approved-box");
      if (approvedBox) {
        const approved = service.getApprovedDocument(letter.id_surat, liveUser.id_user);
        if (letter.status_terkini === "Disetujui" && approved) {
          approvedBox.hidden = false;
          document.getElementById("approved-meta-text").textContent =
            "Disetujui pada " +
            service.formatDateTimeWIB(approved.approved_at) +
            " oleh " +
            approved.approved_by_label;
          const dlLink = document.getElementById("btn-download-approved");
          if (dlLink) {
            dlLink.onclick = function (event) {
              event.preventDefault();
              if (BEM_PORTAL.UI && typeof BEM_PORTAL.UI.triggerFileDownload === "function") {
                BEM_PORTAL.UI.triggerFileDownload(
                  approved.file_path,
                  "surat-tervalidasi-" + letter.id_surat + ".pdf"
                );
              }
            };
          }

          const previewApprovedBtn = document.getElementById("btn-preview-approved");
          previewApprovedBtn.onclick = function () {
            loadDocumentIntoPreview(approved.file_path, "Salinan Tervalidasi Internal");
          };
        } else {
          approvedBox.hidden = true;
        }
      }

      // Chronological Timeline
      const timelineEl = document.getElementById("detail-timeline");
      if (timelineEl) {
        timelineEl.innerHTML = "";
        history.forEach(function (item) {
          const li = document.createElement("li");
          li.className = "timeline-item";
          if (item.status_tahapan === "Perlu Revisi") li.classList.add("timeline-item--revision");
          if (item.status_tahapan === "Disetujui") li.classList.add("timeline-item--approved");

          const top = document.createElement("div");
          top.className = "timeline-item__top";
          const stBadge = document.createElement("span");
          stBadge.className = layout.getStatusClass(item.status_tahapan);
          stBadge.textContent = item.status_tahapan + " (v" + (item.versi || 1) + ")";
          const timeSpan = document.createElement("span");
          timeSpan.className = "timeline-item__time";
          timeSpan.textContent = service.formatDateTimeWIB(item.waktu_update);
          top.append(stBadge, timeSpan);

          const desc = document.createElement("p");
          desc.className = "timeline-item__desc";
          desc.textContent = item.aksi || item.status_tahapan;

          const actor = document.createElement("div");
          actor.className = "timeline-item__actor";
          actor.textContent = "Aktor: " + item.actor_label;

          li.append(top, desc, actor);

          if (item.catatan_revisi) {
            const noteDiv = document.createElement("div");
            noteDiv.className = "timeline-note";
            noteDiv.textContent = "Catatan Revisi: " + item.catatan_revisi;
            li.appendChild(noteDiv);
          }

          timelineEl.appendChild(li);
        });
      }

      // Document Versions
      const versionListEl = document.getElementById("version-list");
      if (versionListEl) {
        versionListEl.innerHTML = "";
        versions.forEach(function (ver) {
          const row = document.createElement("div");
          row.className = "version-row";

          const info = document.createElement("div");
          const title = document.createElement("strong");
          title.textContent = ver.label;
          const small = document.createElement("small");
          small.textContent = ver.fileName + " · " + service.formatDateTimeWIB(ver.uploadedAt);
          info.append(title, small);

          const actions = document.createElement("div");
          actions.className = "version-row__actions";
          const prevBtn = document.createElement("button");
          prevBtn.type = "button";
          prevBtn.className = "btn btn--ghost-dark btn--sm";
          prevBtn.textContent = "Tampilkan";
          prevBtn.addEventListener("click", function () {
            loadDocumentIntoPreview(ver.fileRef, "Versi " + ver.version);
          });
          actions.appendChild(prevBtn);

          if (ver.fileRef) {
            const dl = document.createElement("button");
            dl.type = "button";
            dl.className = "btn btn--navy btn--sm";
            dl.textContent = "Unduh";
            dl.addEventListener("click", function () {
              if (BEM_PORTAL.UI && typeof BEM_PORTAL.UI.triggerFileDownload === "function") {
                BEM_PORTAL.UI.triggerFileDownload(ver.fileRef, ver.fileName);
              }
            });
            actions.appendChild(dl);
          }

          row.append(info, actions);
          versionListEl.appendChild(row);
        });
      }

      // Load latest version into preview on initial load
      if (!isRefresh && versions.length > 0) {
        const latestVer = versions[versions.length - 1];
        loadDocumentIntoPreview(latestVer.fileRef, "Versi " + latestVer.version);
      }
    }

    const refreshBtn = document.getElementById("btn-refresh-tracking");
    if (refreshBtn) {
      refreshBtn.addEventListener("click", function () {
        renderAll(true);
        if (BEM_PORTAL.UI) {
          BEM_PORTAL.UI.showToast("Status surat diperbarui.");
        }
      });
    }

    renderAll(false);

    // 5-second refresh from local shared demo source (never fakes server responses or alters statuses)
    pollTimer = global.setInterval(function () {
      if (!document.hidden) {
        renderAll(true);
      }
    }, 5000);

    global.addEventListener("beforeunload", function () {
      if (pollTimer) global.clearInterval(pollTimer);
      revokeActiveUrl();
    });
  }

  document.addEventListener("DOMContentLoaded", initDetailSuratPage);
})(window);
