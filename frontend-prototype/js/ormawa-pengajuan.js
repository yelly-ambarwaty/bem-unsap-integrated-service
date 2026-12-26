(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  function initPengajuanPage() {
    const layout = BEM_PORTAL.ORMAWA_LAYOUT;
    const service = BEM_PORTAL.ORMAWA_SERVICE;
    if (!layout || !service) return;

    const user = layout.init("pengajuan");
    if (!user) return;

    const orgInput = document.getElementById("org-pengaju");
    const form = document.getElementById("pengajuan-form");
    const nomorInput = document.getElementById("nomor-surat");
    const jenisInput = document.getElementById("jenis-surat");
    const perihalInput = document.getElementById("perihal-surat");
    const fileInput = document.getElementById("file-pdf-input");
    const dropzone = document.getElementById("pdf-dropzone");
    const pickBtn = document.getElementById("btn-pick-pdf");
    const replaceBtn = document.getElementById("btn-replace-pdf");
    const removeBtn = document.getElementById("btn-remove-pdf");
    const fileBox = document.getElementById("file-selected-box");
    const fileNameEl = document.getElementById("selected-file-name");
    const fileSizeEl = document.getElementById("selected-file-size");
    const previewEmpty = document.getElementById("pdf-preview-empty");
    const previewWrap = document.getElementById("pdf-preview-wrap");
    const previewFrame = document.getElementById("pdf-preview-frame");
    const feedback = document.getElementById("pengajuan-feedback");
    const submitBtn = document.getElementById("btn-submit-surat");

    if (orgInput) {
      orgInput.value = (user.asal_organisasi || "-") + " (" + user.nama_lengkap + ")";
    }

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

        const nomor = nomorInput ? nomorInput.value.trim() : "";
        const jenis = jenisInput ? jenisInput.value.trim() : "";
        const perihal = perihalInput ? perihalInput.value.trim() : "";
        const selectedFile = dropCtrl.getSelectedFile();

        if (!nomor) {
          showFeedback("error", "Nomor surat wajib diisi.");
          if (nomorInput) nomorInput.focus();
          return;
        }
        if (!jenis) {
          showFeedback("error", "Pilih jenis surat yang sesuai.");
          if (jenisInput) jenisInput.focus();
          return;
        }
        if (!perihal) {
          showFeedback("error", "Perihal surat wajib diisi.");
          if (perihalInput) perihalInput.focus();
          return;
        }
        if (!selectedFile) {
          showFeedback("error", "Silakan unggah berkas surat berformat PDF terlebih dahulu.");
          if (pickBtn) pickBtn.focus();
          return;
        }

        isSubmitting = true;
        if (submitBtn) {
          submitBtn.disabled = true;
          submitBtn.textContent = "Menyimpan Pengajuan...";
        }

        service
          .createLetter(
            {
              nomor_surat: nomor,
              jenis_surat: jenis,
              perihal: perihal
            },
            selectedFile
          )
          .then(function (createdLetter) {
            showFeedback(
              "success",
              "Pengajuan E-Surat berhasil dikirim dengan status Terkirim. Mengarahkan ke halaman detail..."
            );
            dropCtrl.revoke();
            global.setTimeout(function () {
              global.location.href = "detail-surat.html?id=" + encodeURIComponent(createdLetter.id_surat);
            }, 500);
          })
          .catch(function (err) {
            isSubmitting = false;
            if (submitBtn) {
              submitBtn.disabled = false;
              submitBtn.textContent = "Kirim Pengajuan E-Surat";
            }
            showFeedback("error", err && err.message ? err.message : "Gagal menyimpan pengajuan E-Surat.");
          });
      });
    }
  }

  document.addEventListener("DOMContentLoaded", initPengajuanPage);
})(window);
