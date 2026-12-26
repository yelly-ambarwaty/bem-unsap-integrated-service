(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  function initRevisiPage() {
    const layout = BEM_PORTAL.ORMAWA_LAYOUT;
    const service = BEM_PORTAL.ORMAWA_SERVICE;
    if (!layout || !service) return;

    const user = layout.init("riwayat");
    if (!user) return;

    const params = new URLSearchParams(global.location.search);
    const idSurat = params.get("id");

    const errorSection = document.getElementById("rev-error-state");
    const errorTitle = document.getElementById("rev-error-title");
    const errorMsg = document.getElementById("rev-error-msg");
    const errorBackBtn = document.getElementById("rev-back-detail");
    const contentWrap = document.getElementById("rev-content-wrap");

    function showBlocked(title, msg, backHref, backLabel) {
      if (contentWrap) contentWrap.hidden = true;
      if (errorSection) errorSection.hidden = false;
      if (errorTitle) errorTitle.textContent = title;
      if (errorMsg) errorMsg.textContent = msg;
      if (errorBackBtn) {
        errorBackBtn.href = backHref;
        errorBackBtn.textContent = backLabel;
      }
    }

    const lookup = service.getLetterById(idSurat, user.id_user);
    if (lookup.status === "not_found") {
      showBlocked(
        "Surat Tidak Ditemukan",
        "Identitas surat tidak valid atau tidak tersedia.",
        "riwayat-surat.html",
        "Kembali ke Riwayat Surat"
      );
      return;
    }
    if (lookup.status === "forbidden") {
      showBlocked(
        "Akses Ditolak",
        "Anda tidak diperkenankan mengunggah revisi untuk surat milik organisasi lain.",
        "riwayat-surat.html",
        "Kembali ke Riwayat Surat"
      );
      return;
    }

    const letter = lookup.letter;
    if (letter.status_terkini !== "Perlu Revisi") {
      showBlocked(
        "Revisi Tidak Tersedia untuk Status Ini",
        "Pengunggahan revisi hanya diperbolehkan apabila status surat adalah Perlu Revisi. Status surat saat ini: " +
          letter.status_terkini +
          ".",
        "detail-surat.html?id=" + encodeURIComponent(letter.id_surat),
        "Kembali ke Detail Surat"
      );
      return;
    }

    if (errorSection) errorSection.hidden = true;
    if (contentWrap) contentWrap.hidden = false;

    const detailUrl = "detail-surat.html?id=" + encodeURIComponent(letter.id_surat);
    document.getElementById("rev-header-back").href = detailUrl;
    document.getElementById("rev-cancel-btn").href = detailUrl;

    document.getElementById("rev-next-version-badge").textContent =
      "Akan Disimpan sebagai Versi " + ((letter.current_version || 1) + 1);

    const latestNote = service.getLatestRevisionNote(letter.id_surat);
    document.getElementById("rev-latest-note").textContent = latestNote
      ? latestNote.catatan_revisi
      : "Admin BEM meminta perbaikan dokumen tanpa catatan tambahan.";

    document.getElementById("rev-orig-nomor").textContent = letter.nomor_surat;
    document.getElementById("rev-orig-jenis").textContent = letter.jenis_surat;
    document.getElementById("rev-orig-perihal").textContent = letter.perihal;

    const history = service.getTrackingHistory(letter.id_surat);
    const prevVersions = service.getDocumentVersions(letter, history);
    const prevListEl = document.getElementById("rev-prev-versions");
    if (prevListEl) {
      prevListEl.innerHTML = "";
      prevVersions.forEach(function (ver) {
        const row = document.createElement("div");
        row.className = "version-row";
        const info = document.createElement("div");
        const st = document.createElement("strong");
        st.textContent = ver.label;
        const sm = document.createElement("small");
        sm.textContent = ver.fileName + " · " + service.formatDateTimeWIB(ver.uploadedAt);
        info.append(st, sm);
        row.appendChild(info);
        prevListEl.appendChild(row);
      });
    }

    // Upload interface
    const form = document.getElementById("revisi-form");
    const fileInput = document.getElementById("rev-pdf-input");
    const dropzone = document.getElementById("rev-dropzone");
    const pickBtn = document.getElementById("rev-pick-pdf");
    const replaceBtn = document.getElementById("rev-replace-pdf");
    const removeBtn = document.getElementById("rev-remove-pdf");
    const fileBox = document.getElementById("rev-file-box");
    const fileNameEl = document.getElementById("rev-file-name");
    const fileSizeEl = document.getElementById("rev-file-size");
    const previewEmpty = document.getElementById("rev-preview-empty");
    const previewWrap = document.getElementById("rev-preview-wrap");
    const previewFrame = document.getElementById("rev-preview-frame");
    const feedback = document.getElementById("revisi-feedback");
    const submitBtn = document.getElementById("btn-submit-revisi");

    let isSubmitting = false;

    function showFeedback(type, message) {
      if (!feedback) return;
      if (!message) {
        feedback.hidden = true;
        feedback.textContent = "";
        return;
      }
      feedback.hidden = false;
      feedback.className = "form-feedback form-feedback--" + type;
      feedback.textContent = message;
    }

    const dropCtrl = layout.createPdfDropzone({
      fileInput: fileInput,
      dropzone: dropzone,
      pickBtn: pickBtn,
      replaceBtn: replaceBtn,
      removeBtn: removeBtn,
      fileBox: fileBox,
      fileNameEl: fileNameEl,
      fileSizeEl: fileSizeEl,
      previewEmpty: previewEmpty,
      previewWrap: previewWrap,
      previewFrame: previewFrame,
      validateFn: service.validatePdfFile,
      onFeedback: showFeedback
    });

    if (form) {
      form.addEventListener("submit", function (event) {
        event.preventDefault();
        if (isSubmitting) return;
        const selectedFile = dropCtrl.getSelectedFile();
        if (!selectedFile) {
          showFeedback("error", "Pilih berkas PDF perbaikan terlebih dahulu.");
          if (pickBtn) pickBtn.focus();
          return;
        }

        isSubmitting = true;
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.textContent = "Mengirim Revisi...";
        }

        service
          .submitRevision(letter.id_surat, selectedFile)
          .then(function (updated) {
            showFeedback(
              "success",
              "Revisi versi " +
                updated.current_version +
                " berhasil dikirim. Status surat kembali ke Terkirim. Mengarahkan ke detail surat..."
            );
            dropCtrl.revoke();
            global.setTimeout(function () {
              global.location.href = detailUrl;
            }, 500);
          })
          .catch(function (err) {
            isSubmitting = false;
            if (submitBtn) {
              submitBtn.disabled = false;
              submitBtn.textContent = "Kirim Dokumen Revisi";
            }
            showFeedback("error", err && err.message ? err.message : "Gagal mengirim revisi.");
          });
      });
    }
  }

  document.addEventListener("DOMContentLoaded", initRevisiPage);
})(window);
