(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  // =========================================================================
  // 1. Akun Ormawa Management (admin/akun-ormawa.html)
  // =========================================================================
  function initAkunOrmawaPage() {
    const layout = BEM_PORTAL.ADMIN_LAYOUT;
    const service = BEM_PORTAL.ADMIN_SERVICE;
    if (!layout || !service) return;

    const tbody = document.getElementById("akun-table-body");
    if (!tbody) return;

    const adminUser = layout.init("akun-ormawa");
    if (!adminUser) return;

    const searchInput = document.getElementById("akun-search");
    const statusFilter = document.getElementById("akun-status-filter");
    const resetFilterBtn = document.getElementById("akun-reset-filter");
    const countEl = document.getElementById("akun-count");
    const mobileList = document.getElementById("akun-mobile-list");
    const emptyEl = document.getElementById("akun-empty");

    const modal = document.getElementById("akun-modal");
    const modalTitle = document.getElementById("akun-modal-title");
    const modalBadge = document.getElementById("akun-modal-badge");
    const openCreateBtn = document.getElementById("btn-open-create-akun");
    const form = document.getElementById("akun-form");
    const idInput = document.getElementById("akun-id");
    const namaInput = document.getElementById("akun-nama");
    const orgInput = document.getElementById("akun-org");
    const orgHint = document.getElementById("akun-org-hint");
    const emailInput = document.getElementById("akun-email");
    const passNotice = document.getElementById("akun-pass-notice");
    const feedback = document.getElementById("akun-form-feedback");

    let lastTrigger = null;

    function openAkunModal(accountOrNull) {
      lastTrigger = document.activeElement;
      feedback.hidden = true;
      feedback.textContent = "";

      if (accountOrNull) {
        modalBadge.textContent = "Ubah Akun";
        modalTitle.textContent = "Ubah Akun Pengurus Ormawa";
        idInput.value = String(accountOrNull.id_user);
        namaInput.value = accountOrNull.nama_lengkap;
        orgInput.value = accountOrNull.asal_organisasi;
        emailInput.value = accountOrNull.email;

        const lettersCount = service.getLettersByUser(accountOrNull.id_user).length;
        if (lettersCount > 0) {
          orgInput.readOnly = true;
          orgInput.classList.add("readonly-field");
          orgHint.textContent =
            "Organisasi ini telah memiliki " +
            lettersCount +
            " riwayat surat sehingga nama organisasi dikunci untuk menjaga keutuhan arsip.";
        } else {
          orgInput.readOnly = false;
          orgInput.classList.remove("readonly-field");
          orgHint.textContent = "Organisasi belum memiliki surat; nama organisasi masih dapat disunting.";
        }
        passNotice.hidden = true;
      } else {
        modalBadge.textContent = "Akun Baru";
        modalTitle.textContent = "Tambah Akun Pengurus Ormawa";
        idInput.value = "";
        namaInput.value = "";
        orgInput.value = "";
        emailInput.value = "";
        orgInput.readOnly = false;
        orgInput.classList.remove("readonly-field");
        orgHint.textContent = "Aturan 1 akun per organisasi mahasiswa. Email wajib unik.";
        passNotice.hidden = false;
      }

      modal.hidden = false;
      namaInput.focus();
    }

    function closeAkunModal() {
      if (!modal || modal.hidden) return;
      modal.hidden = true;
      if (lastTrigger && typeof lastTrigger.focus === "function") {
        lastTrigger.focus();
      }
    }

    modal.querySelectorAll("[data-close-akun-modal]").forEach(function (el) {
      el.addEventListener("click", closeAkunModal);
    });
    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && !modal.hidden) {
        closeAkunModal();
      }
    });

    function createStatusPill(isActive) {
      const span = document.createElement("span");
      span.className = "state-pill " + (isActive ? "state-pill--active" : "state-pill--inactive");
      span.textContent = isActive ? "Aktif" : "Nonaktif";
      return span;
    }

    function createRowActions(acc) {
      const wrap = document.createElement("div");
      wrap.className = "table-actions";

      const editBtn = document.createElement("button");
      editBtn.type = "button";
      editBtn.className = "btn btn--ghost-dark btn--sm";
      editBtn.textContent = "Ubah Data";
      editBtn.addEventListener("click", function () {
        openAkunModal(acc);
      });
      wrap.appendChild(editBtn);

      const toggleBtn = document.createElement("button");
      toggleBtn.type = "button";
      toggleBtn.className = acc.is_active ? "btn btn--danger-outline btn--sm" : "btn btn--navy btn--sm";
      toggleBtn.textContent = acc.is_active ? "Nonaktifkan" : "Aktifkan";
      toggleBtn.addEventListener("click", function () {
        const nextActive = !acc.is_active;
        layout.confirmAction({
          badge: nextActive ? "Aktivasi Akun" : "Nonaktifkan Akun",
          title: (nextActive ? "Aktifkan Kembali " : "Nonaktifkan ") + acc.asal_organisasi + "?",
          message: nextActive
            ? "Akun " + acc.email + " akan diaktifkan kembali sehingga pengurus dapat masuk dan mengajukan E-Surat."
            : "Akun " +
              acc.email +
              " akan dinonaktifkan dan tidak dapat login untuk sementara. Seluruh riwayat E-Surat dan arsip " +
              acc.asal_organisasi +
              " tetap tersimpan utuh.",
          confirmLabel: nextActive ? "Aktifkan Akun" : "Nonaktifkan Akun",
          tone: nextActive ? "navy" : "danger",
          onConfirm: function () {
            const res = service.setAccountActiveStatus(acc.id_user, nextActive);
            if (!res.ok) {
              if (BEM_PORTAL.UI) BEM_PORTAL.UI.showToast(res.message);
              return;
            }
            if (BEM_PORTAL.UI) {
              BEM_PORTAL.UI.showToast(
                "Akun " + acc.asal_organisasi + " berhasil " + (nextActive ? "diaktifkan." : "dinonaktifkan.")
              );
            }
            renderAccounts();
          }
        });
      });
      wrap.appendChild(toggleBtn);

      return wrap;
    }

    function renderAccounts() {
      const allAccounts = service.getOrmawaAccounts();
      const q = searchInput.value.trim().toLowerCase();
      const statusVal = statusFilter.value;

      const filtered = allAccounts.filter(function (acc) {
        if (statusVal === "Aktif" && !acc.is_active) return false;
        if (statusVal === "Nonaktif" && acc.is_active) return false;
        if (q) {
          const hay = (acc.nama_lengkap + " " + acc.asal_organisasi + " " + acc.email).toLowerCase();
          if (hay.indexOf(q) === -1) return false;
        }
        return true;
      });

      const activeTotal = allAccounts.filter(function (a) { return a.is_active; }).length;
      countEl.textContent =
        "Menampilkan " +
        filtered.length +
        " dari " +
        allAccounts.length +
        " akun Ormawa (" +
        activeTotal +
        " aktif)";

      tbody.innerHTML = "";
      mobileList.innerHTML = "";

      if (filtered.length === 0) {
        emptyEl.hidden = false;
        return;
      }
      emptyEl.hidden = true;

      filtered.forEach(function (acc) {
        const letterCount = service.getLettersByUser(acc.id_user).length;

        const tr = document.createElement("tr");
        const tdName = document.createElement("td");
        const nameStrong = document.createElement("strong");
        nameStrong.textContent = acc.nama_lengkap;
        tdName.appendChild(nameStrong);

        const tdOrg = document.createElement("td");
        tdOrg.textContent = acc.asal_organisasi;

        const tdEmail = document.createElement("td");
        tdEmail.textContent = acc.email;

        const tdRole = document.createElement("td");
        tdRole.textContent = acc.label_role || "Pengurus Ormawa";

        const tdCount = document.createElement("td");
        tdCount.textContent = letterCount + " surat";

        const tdStatus = document.createElement("td");
        tdStatus.appendChild(createStatusPill(acc.is_active));

        const tdAct = document.createElement("td");
        tdAct.appendChild(createRowActions(acc));

        tr.append(tdName, tdOrg, tdEmail, tdRole, tdCount, tdStatus, tdAct);
        tbody.appendChild(tr);

        // Mobile card
        const card = document.createElement("article");
        card.className = "letter-mobile-card";
        const top = document.createElement("div");
        top.className = "letter-mobile-card__top";
        const strong = document.createElement("strong");
        strong.textContent = acc.asal_organisasi;
        top.append(strong, createStatusPill(acc.is_active));

        const h3 = document.createElement("h3");
        h3.textContent = acc.nama_lengkap;

        const meta = document.createElement("div");
        meta.className = "letter-mobile-card__meta";
        meta.textContent = acc.email + " · " + letterCount + " E-Surat";

        card.append(top, h3, meta, createRowActions(acc));
        mobileList.appendChild(card);
      });
    }

    openCreateBtn.addEventListener("click", function () {
      openAkunModal(null);
    });

    form.addEventListener("submit", function (event) {
      event.preventDefault();
      const editId = idInput.value ? parseInt(idInput.value, 10) : null;
      const payload = {
        nama_lengkap: namaInput.value,
        asal_organisasi: orgInput.value,
        email: emailInput.value
      };

      const res = editId
        ? service.updateOrmawaAccount(editId, payload)
        : service.createOrmawaAccount(payload);

      if (!res.ok) {
        feedback.hidden = false;
        feedback.className = "form-feedback form-feedback--error";
        feedback.textContent = res.message;
        return;
      }

      closeAkunModal();
      renderAccounts();
      if (BEM_PORTAL.UI) {
        BEM_PORTAL.UI.showToast(
          editId
            ? "Data akun Ormawa diperbarui."
            : "Akun Ormawa baru berhasil dibuat (kata sandi uji awal: " + (res.demoPasscode || "demo1234") + ")."
        );
      }
    });

    searchInput.addEventListener("input", renderAccounts);
    statusFilter.addEventListener("change", renderAccounts);
    resetFilterBtn.addEventListener("click", function () {
      searchInput.value = "";
      statusFilter.value = "Semua";
      renderAccounts();
    });

    renderAccounts();
  }

  // =========================================================================
  // 2. Admin Profile Page (admin/profil-akun.html)
  // =========================================================================
  function initAdminProfilePage() {
    const layout = BEM_PORTAL.ADMIN_LAYOUT;
    const service = BEM_PORTAL.ADMIN_SERVICE;
    if (!layout || !service) return;

    const form = document.getElementById("admin-profile-form");
    if (!form) return;

    const adminUser = layout.init("profil-akun");
    if (!adminUser) return;

    const namaInput = document.getElementById("admin-prof-nama");
    const cabinetInput = document.getElementById("admin-prof-cabinet");
    const emailInput = document.getElementById("admin-prof-email");
    const roleInput = document.getElementById("admin-prof-role");
    const statusInput = document.getElementById("admin-prof-status");
    const feedback = document.getElementById("admin-prof-feedback");

    function populateProfile(user) {
      namaInput.value = user.nama_lengkap || "";
      cabinetInput.value = user.asal_organisasi || "BEM UNSAP";
      emailInput.value = user.email || "";
      roleInput.value = user.label_role || "Admin BEM";
      statusInput.value = user.is_active ? "Aktif" : "Nonaktif";
    }

    populateProfile(adminUser);

    form.addEventListener("submit", function (event) {
      event.preventDefault();
      const res = service.updateDemoProfile(adminUser.id_user, {
        nama_lengkap: namaInput.value
      });

      feedback.hidden = false;
      if (!res.ok) {
        feedback.className = "form-feedback form-feedback--error";
        feedback.textContent = res.message;
        namaInput.focus();
        return;
      }

      feedback.className = "form-feedback form-feedback--success";
      feedback.textContent = "Nama tampil Admin BEM berhasil diperbarui.";
      populateProfile(res.user);
      document.querySelectorAll("[data-admin-name]").forEach(function (el) {
        el.textContent = res.user.nama_lengkap;
      });
      if (BEM_PORTAL.UI) {
        BEM_PORTAL.UI.showToast("Profil Admin BEM diperbarui.");
      }
    });
  }

  document.addEventListener("DOMContentLoaded", function () {
    initAkunOrmawaPage();
    initAdminProfilePage();
  });
})(window);
