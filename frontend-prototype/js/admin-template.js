(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  function initAdminTemplatePage() {
    const layout = BEM_PORTAL.ADMIN_LAYOUT;
    const service = BEM_PORTAL.ADMIN_SERVICE;
    if (!layout || !service) return;

    const tbody = document.getElementById("template-table-body");
    if (!tbody) return;

    const adminUser = layout.init("template-ruangan");
    if (!adminUser) return;

    const searchInput = document.getElementById("tpl-search");
    const pubFilter = document.getElementById("tpl-pub-filter");
    const resetBtn = document.getElementById("tpl-reset-filter");
    const countEl = document.getElementById("tpl-count");
    const mobileList = document.getElementById("template-mobile-list");
    const emptyEl = document.getElementById("template-empty");

    const modal = document.getElementById("template-modal");
    const modalTitle = document.getElementById("template-modal-title");
    const form = document.getElementById("template-form");
    const idInput = document.getElementById("tpl-id");
    const kodeInput = document.getElementById("tpl-kode");
    const namaInput = document.getElementById("tpl-nama");
    const judulInput = document.getElementById("tpl-judul");
    const rulesInput = document.getElementById("tpl-rules");
    const ringkasanInput = document.getElementById("tpl-ringkasan");
    const fileInput = document.getElementById("tpl-file");
    const fileHint = document.getElementById("tpl-file-hint");
    const publishedInput = document.getElementById("tpl-published");
    const feedbackEl = document.getElementById("feedback-template");
    const submitBtn = document.getElementById("tpl-submit-btn");
    let lastTrigger = null;

    function createPubPill(isPublished) {
      const span = document.createElement("span");
      span.className = "state-pill " + (isPublished !== false ? "state-pill--active" : "state-pill--draft");
      span.textContent = isPublished !== false ? "Terbit" : "Draf";
      return span;
    }

    function openTemplateModal(itemOrNull) {
      lastTrigger = document.activeElement;
      feedbackEl.hidden = true;
      fileInput.value = "";

      if (itemOrNull) {
        modalTitle.textContent = "Sunting Template — " + itemOrNull.kode_fakultas;
        idInput.value = String(itemOrNull.id_info);
        kodeInput.value = itemOrNull.kode_fakultas || "";
        namaInput.value = itemOrNull.nama_fakultas || "";
        judulInput.value = itemOrNull.judul_template || "";
        rulesInput.value = (itemOrNull.ketentuan_umum || []).join("\n");
        ringkasanInput.value = itemOrNull.ringkasan_isi_surat || "";
        publishedInput.checked = itemOrNull.is_published !== false;
        fileHint.textContent =
          "Kosongkan jika tetap menggunakan berkas saat ini (" +
          (itemOrNull.file_nama_asli_docx || itemOrNull.file_template_surat ? "DOCX " : "") +
          (itemOrNull.file_nama_asli_pdf || itemOrNull.file_template_pdf ? "PDF" : "") +
          "). Unggah .docx atau .pdf untuk mengganti.";
      } else {
        modalTitle.textContent = "Tambah Fakultas & Template Ruangan";
        idInput.value = "";
        kodeInput.value = "";
        namaInput.value = "";
        judulInput.value = "";
        rulesInput.value = "";
        ringkasanInput.value = "";
        publishedInput.checked = true;
        fileHint.textContent =
          "Wajib mengunggah 1 berkas template (.docx OpenXML valid atau .pdf valid, maks 10 MB).";
      }

      modal.hidden = false;
      kodeInput.focus();
    }

    function closeTemplateModal() {
      if (!modal || modal.hidden) return;
      modal.hidden = true;
      if (lastTrigger && typeof lastTrigger.focus === "function") lastTrigger.focus();
    }

    modal.querySelectorAll("[data-close-template-modal]").forEach(function (el) {
      el.addEventListener("click", closeTemplateModal);
    });
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && !modal.hidden) closeTemplateModal();
    });
    document.getElementById("btn-add-template").addEventListener("click", function () {
      openTemplateModal(null);
    });

    function createRowActions(item) {
      const wrap = document.createElement("div");
      wrap.className = "table-actions";

      const previewBtn = document.createElement("button");
      previewBtn.type = "button";
      previewBtn.className = "btn btn--ghost-dark btn--sm";
      previewBtn.textContent = "Lihat Format";
      previewBtn.addEventListener("click", function () {
        if (BEM_PORTAL.UI) {
          BEM_PORTAL.UI.openDetailModal(
            item.kode_fakultas + " · " + item.status_dokumen,
            item.judul_template,
            item.ringkasan_isi_surat || (item.ketentuan_umum || []).join("\n"),
            true
          );
        }
      });
      wrap.appendChild(previewBtn);

      if (item.file_template_surat) {
        const dlDocx = document.createElement("button");
        dlDocx.type = "button";
        dlDocx.className = "btn btn--ghost-dark btn--sm";
        dlDocx.textContent = "DOCX";
        dlDocx.addEventListener("click", function () {
          if (BEM_PORTAL.UI) {
            BEM_PORTAL.UI.triggerFileDownload(
              item.file_template_surat,
              item.file_nama_asli_docx || "template-" + item.kode_fakultas.toLowerCase() + ".docx"
            );
          }
        });
        wrap.appendChild(dlDocx);
      }

      if (item.file_template_pdf) {
        const dlPdf = document.createElement("button");
        dlPdf.type = "button";
        dlPdf.className = "btn btn--ghost-dark btn--sm";
        dlPdf.textContent = "PDF";
        dlPdf.addEventListener("click", function () {
          if (BEM_PORTAL.UI) {
            BEM_PORTAL.UI.triggerFileDownload(
              item.file_template_pdf,
              item.file_nama_asli_pdf || "template-" + item.kode_fakultas.toLowerCase() + ".pdf"
            );
          }
        });
        wrap.appendChild(dlPdf);
      }

      const editBtn = document.createElement("button");
      editBtn.type = "button";
      editBtn.className = "btn btn--navy btn--sm";
      editBtn.textContent = "Sunting";
      editBtn.addEventListener("click", function () { openTemplateModal(item); });
      wrap.appendChild(editBtn);

      const nextPub = item.is_published === false;
      const pubBtn = document.createElement("button");
      pubBtn.type = "button";
      pubBtn.className = "btn btn--ghost-dark btn--sm";
      pubBtn.textContent = nextPub ? "Terbitkan" : "Sembunyikan";
      pubBtn.addEventListener("click", function () {
        service.setTemplatePublishStatus(item.id_info, nextPub);
        renderTemplates();
        if (BEM_PORTAL.UI) {
          BEM_PORTAL.UI.showToast(nextPub ? "Template diterbitkan di direktori publik." : "Template disembunyikan (Draf).");
        }
      });
      wrap.appendChild(pubBtn);

      const delBtn = document.createElement("button");
      delBtn.type = "button";
      delBtn.className = "btn btn--danger-outline btn--sm";
      delBtn.textContent = "Hapus";
      delBtn.addEventListener("click", function () {
        layout.confirmAction({
          badge: "Hapus Entri Template",
          title: "Hapus Template " + item.kode_fakultas + "?",
          message:
            "Data pedoman dan template " +
            item.nama_fakultas +
            " akan dihapus dari daftar portal publik (berkas statis bawaan di disk tetap aman).",
          confirmLabel: "Hapus Template",
          tone: "danger",
          onConfirm: function () {
            service.deleteTemplateInfo(item.id_info);
            renderTemplates();
            if (BEM_PORTAL.UI) BEM_PORTAL.UI.showToast("Entri template fakultas dihapus.");
          }
        });
      });
      wrap.appendChild(delBtn);

      return wrap;
    }

    function renderTemplates() {
      const all = service.getAllTemplates();
      const q = searchInput.value.trim().toLowerCase();
      const pub = pubFilter.value;

      const filtered = all.filter(function (item) {
        const isPub = item.is_published !== false;
        if (pub === "Terbit" && !isPub) return false;
        if (pub === "Draf" && isPub) return false;
        if (q) {
          const hay = (
            item.kode_fakultas +
            " " +
            item.nama_fakultas +
            " " +
            item.judul_template +
            " " +
            (item.ketentuan_umum || []).join(" ")
          ).toLowerCase();
          if (hay.indexOf(q) === -1) return false;
        }
        return true;
      });

      countEl.textContent = "Menampilkan " + filtered.length + " dari " + all.length + " entri fakultas";
      tbody.innerHTML = "";
      mobileList.innerHTML = "";

      if (filtered.length === 0) {
        emptyEl.hidden = false;
        return;
      }
      emptyEl.hidden = true;

      filtered.forEach(function (item) {
        const tr = document.createElement("tr");

        const tdFac = document.createElement("td");
        const code = document.createElement("strong");
        code.textContent = item.kode_fakultas;
        const fname = document.createElement("div");
        fname.style.fontWeight = "600";
        fname.textContent = item.nama_fakultas;
        const rulesCnt = document.createElement("small");
        rulesCnt.style.color = "var(--ink-500)";
        rulesCnt.textContent = (item.ketentuan_umum || []).length + " poin ketentuan";
        tdFac.append(code, fname, rulesCnt);

        const tdTpl = document.createElement("td");
        const jt = document.createElement("div");
        jt.style.fontWeight = "600";
        jt.textContent = item.judul_template;
        const filesMeta = document.createElement("small");
        filesMeta.style.color = "var(--ink-500)";
        const fmts = [];
        if (item.file_template_surat) fmts.push("DOCX");
        if (item.file_template_pdf) fmts.push("PDF");
        filesMeta.textContent = "Format tersedia: " + (fmts.join(" & ") || "-");
        tdTpl.append(jt, filesMeta);

        const tdUpd = document.createElement("td");
        tdUpd.textContent = item.tgl_diperbarui_display || service.formatDateTimeWIB(item.tgl_diperbarui);

        const tdPub = document.createElement("td");
        tdPub.appendChild(createPubPill(item.is_published));

        const tdAct = document.createElement("td");
        tdAct.appendChild(createRowActions(item));

        tr.append(tdFac, tdTpl, tdUpd, tdPub, tdAct);
        tbody.appendChild(tr);

        const card = document.createElement("article");
        card.className = "letter-mobile-card";
        const top = document.createElement("div");
        top.className = "letter-mobile-card__top";
        const strong = document.createElement("strong");
        strong.textContent = item.kode_fakultas + " · " + item.nama_fakultas;
        top.append(strong, createPubPill(item.is_published));

        const h3 = document.createElement("h3");
        h3.textContent = item.judul_template;
        const meta = document.createElement("div");
        meta.className = "letter-mobile-card__meta";
        meta.textContent =
          (item.ketentuan_umum || []).length +
          " ketentuan · Format: " +
          (fmts.join(" & ") || "-");
        card.append(top, h3, meta, createRowActions(item));
        mobileList.appendChild(card);
      });
    }

    form.addEventListener("submit", function (event) {
      event.preventDefault();
      feedbackEl.hidden = true;

      const editId = idInput.value ? parseInt(idInput.value, 10) : null;
      const uploadedFile = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
      const payload = {
        kode_fakultas: kodeInput.value,
        nama_fakultas: namaInput.value,
        judul_template: judulInput.value,
        ketentuan_umum: rulesInput.value,
        ringkasan_isi_surat: ringkasanInput.value,
        is_published: publishedInput.checked
      };

      submitBtn.disabled = true;
      submitBtn.textContent = "Memvalidasi & Menyimpan...";

      service
        .saveTemplateWithFiles(editId, payload, uploadedFile)
        .then(function () {
          submitBtn.disabled = false;
          submitBtn.textContent = "Simpan Template Fakultas";
          closeTemplateModal();
          renderTemplates();
          if (BEM_PORTAL.UI) {
            BEM_PORTAL.UI.showToast(
              editId ? "Data template fakultas berhasil diperbarui." : "Template fakultas baru berhasil ditambahkan."
            );
          }
        })
        .catch(function (err) {
          submitBtn.disabled = false;
          submitBtn.textContent = "Simpan Template Fakultas";
          feedbackEl.hidden = false;
          feedbackEl.className = "form-feedback form-feedback--error";
          feedbackEl.textContent = (err && err.message) || "Gagal memvalidasi atau menyimpan template.";
        });
    });

    searchInput.addEventListener("input", renderTemplates);
    pubFilter.addEventListener("change", renderTemplates);
    resetBtn.addEventListener("click", function () {
      searchInput.value = "";
      pubFilter.value = "Semua";
      renderTemplates();
    });

    renderTemplates();
  }

  document.addEventListener("DOMContentLoaded", initAdminTemplatePage);
})(window);
