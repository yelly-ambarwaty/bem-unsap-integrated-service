(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});
  let activeConfirmHandler = null;
  let lastTriggerEl = null;

  function ensureConfirmModal() {
    let modal = document.getElementById("admin-confirm-modal");
    if (modal) return modal;

    modal = document.createElement("div");
    modal.id = "admin-confirm-modal";
    modal.className = "modal";
    modal.hidden = true;
    modal.setAttribute("role", "dialog");
    modal.setAttribute("aria-modal", "true");
    modal.setAttribute("aria-labelledby", "admin-confirm-title");

    modal.innerHTML =
      '<div class="modal__backdrop" data-close-confirm></div>' +
      '<div class="modal__dialog modal__dialog--login" style="max-width: 460px;">' +
      '  <div class="modal__header modal__header--compact">' +
      '    <div>' +
      '      <span class="eyebrow eyebrow--dark" id="admin-confirm-badge">Konfirmasi Tindakan</span>' +
      '      <h2 id="admin-confirm-title">Lanjutkan Aksi?</h2>' +
      '    </div>' +
      '    <button type="button" class="icon-btn" data-close-confirm aria-label="Tutup dialog">&times;</button>' +
      '  </div>' +
      '  <div class="modal__body">' +
      '    <p class="confirm-message" id="admin-confirm-message"></p>' +
      '  </div>' +
      '  <div class="modal__footer">' +
      '    <button type="button" class="btn btn--ghost-dark btn--sm" data-close-confirm id="admin-confirm-cancel">Batal</button>' +
      '    <button type="button" class="btn btn--navy btn--sm" id="admin-confirm-ok">Ya, Lanjutkan</button>' +
      '  </div>' +
      '</div>';

    document.body.appendChild(modal);

    modal.querySelectorAll("[data-close-confirm]").forEach(function (el) {
      el.addEventListener("click", closeConfirmModal);
    });

    const okBtn = document.getElementById("admin-confirm-ok");
    if (okBtn) {
      okBtn.addEventListener("click", function () {
        const handler = activeConfirmHandler;
        closeConfirmModal();
        if (typeof handler === "function") {
          handler();
        }
      });
    }

    document.addEventListener("keydown", function (event) {
      if (event.key === "Escape" && !modal.hidden) {
        closeConfirmModal();
      }
    });

    return modal;
  }

  function closeConfirmModal() {
    const modal = document.getElementById("admin-confirm-modal");
    if (!modal || modal.hidden) return;
    modal.hidden = true;
    activeConfirmHandler = null;
    if (lastTriggerEl && typeof lastTriggerEl.focus === "function") {
      lastTriggerEl.focus();
    }
  }

  function confirmAction(options) {
    const modal = ensureConfirmModal();
    lastTriggerEl = document.activeElement;
    activeConfirmHandler = options && options.onConfirm ? options.onConfirm : null;

    const badgeEl = document.getElementById("admin-confirm-badge");
    const titleEl = document.getElementById("admin-confirm-title");
    const msgEl = document.getElementById("admin-confirm-message");
    const okBtn = document.getElementById("admin-confirm-ok");
    const cancelBtn = document.getElementById("admin-confirm-cancel");

    if (badgeEl) badgeEl.textContent = (options && options.badge) || "Konfirmasi Admin";
    if (titleEl) titleEl.textContent = (options && options.title) || "Konfirmasi Tindakan";
    if (msgEl) msgEl.textContent = (options && options.message) || "Apakah Anda yakin ingin melanjutkan tindakan ini?";
    if (okBtn) {
      okBtn.textContent = (options && options.confirmLabel) || "Ya, Lanjutkan";
      okBtn.className =
        options && options.tone === "danger"
          ? "btn btn--danger btn--sm"
          : options && options.tone === "gold"
            ? "btn btn--gold btn--sm"
            : "btn btn--navy btn--sm";
    }

    modal.hidden = false;
    if (cancelBtn) cancelBtn.focus();
  }

  function renderAccessDeniedView(user, service) {
    const main = document.getElementById("dash-main-content");
    const sidebar = document.getElementById("dash-sidebar");
    if (sidebar) {
      sidebar.querySelectorAll(".dash-nav a").forEach(function (link) {
        link.remove();
      });
    }

    if (!main) return;
    main.innerHTML = "";

    const card = document.createElement("section");
    card.className = "dash-card";
    card.style.maxWidth = "640px";
    card.style.margin = "2rem auto";
    card.style.borderTop = "4px solid var(--error-ink)";

    const ey = document.createElement("span");
    ey.className = "eyebrow eyebrow--dark";
    ey.textContent = "Pembatasan Peran Pengguna";

    const h1 = document.createElement("h1");
    h1.textContent = "Akses Ditolak — Halaman Khusus Admin BEM";
    h1.style.margin = "0.35rem 0 0.5rem";
    h1.style.color = "var(--error-ink)";
    h1.style.fontSize = "1.35rem";

    const p = document.createElement("p");
    p.style.margin = "0 0 1rem";
    p.style.color = "var(--ink-700)";
    p.textContent =
      "Akun Anda saat ini masuk sebagai Pengurus Ormawa (" +
      ((user && (user.asal_organisasi || user.nama_lengkap)) || "-") +
      "). Area pengelolaan Admin BEM hanya dapat diakses oleh akun Admin BEM UNSAP.";

    const actions = document.createElement("div");
    actions.className = "table-actions";

    const backLink = document.createElement("a");
    backLink.href = "../ormawa/dashboard.html";
    backLink.className = "btn btn--navy btn--sm";
    backLink.textContent = "Kembali ke Dashboard Ormawa";

    const switchBtn = document.createElement("button");
    switchBtn.type = "button";
    switchBtn.className = "btn btn--ghost-dark btn--sm";
    switchBtn.textContent = "Keluar & Masuk sebagai Admin";
    switchBtn.addEventListener("click", function () {
      service.logoutDemo(true);
    });

    actions.append(backLink, switchBtn);
    card.append(ey, h1, p, actions);
    main.appendChild(card);
  }

  function renderAdminShell(activePageKey) {
    const service = BEM_PORTAL.ADMIN_SERVICE || BEM_PORTAL.SHARED_SERVICE;
    if (!service) return null;

    const sessionResult = service.requireAdminSession();
    if (!sessionResult) return null;

    if (sessionResult.unauthorized) {
      renderAccessDeniedView(sessionResult.user, service);
      return null;
    }

    const adminUser = sessionResult;
    const cabinet = service.getCabinetIdentity ? service.getCabinetIdentity() : null;

    document.querySelectorAll("[data-admin-name]").forEach(function (el) {
      el.textContent = adminUser.nama_lengkap;
    });
    document.querySelectorAll("[data-admin-email]").forEach(function (el) {
      el.textContent = adminUser.email;
    });
    document.querySelectorAll("[data-admin-role]").forEach(function (el) {
      el.textContent = adminUser.label_role || "Admin BEM";
    });
    document.querySelectorAll("[data-cabinet-name]").forEach(function (el) {
      el.textContent = cabinet ? cabinet.nama_kabinet : "BEM UNSAP";
    });

    const sidebar = document.getElementById("dash-sidebar");
    const shell = document.getElementById("dash-shell");
    const menuBtn = document.getElementById("dash-menu-btn");
    const backdrop = document.getElementById("dash-backdrop");

    if (sidebar) {
      sidebar.querySelectorAll("[data-dash-nav]").forEach(function (link) {
        const isCurrent = link.getAttribute("data-dash-nav") === activePageKey;
        link.classList.toggle("is-active", isCurrent);
        if (isCurrent) {
          link.setAttribute("aria-current", "page");
        } else {
          link.removeAttribute("aria-current");
        }
      });
    }

    if (menuBtn && shell) {
      function closeMobileDrawer() {
        shell.classList.remove("is-mobile-open");
        menuBtn.setAttribute("aria-expanded", "false");
      }

      menuBtn.addEventListener("click", function () {
        const isMobile = global.innerWidth <= 1024;
        if (isMobile) {
          const open = shell.classList.toggle("is-mobile-open");
          menuBtn.setAttribute("aria-expanded", String(open));
        } else {
          const collapsed = shell.classList.toggle("is-sidebar-collapsed");
          menuBtn.setAttribute("aria-expanded", String(!collapsed));
        }
      });

      if (backdrop) {
        backdrop.addEventListener("click", closeMobileDrawer);
      }

      document.addEventListener("keydown", function (event) {
        if (event.key === "Escape" && shell.classList.contains("is-mobile-open")) {
          closeMobileDrawer();
          menuBtn.focus();
        }
      });
    }

    document.querySelectorAll("[data-admin-logout]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        service.logoutDemo(true);
      });
    });

    document.querySelectorAll("[data-reset-demo]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        confirmAction({
          badge: "Utilitas Lingkungan Uji",
          title: "Kembalikan Data ke Kondisi Awal?",
          message:
            "Semua perubahan surat, akun Ormawa baru, profil kabinet, berita, agenda, dan template unggahan lokal akan dikembalikan ke kondisi awal.",
          confirmLabel: "Reset Data",
          tone: "danger",
          onConfirm: function () {
            service.resetDemoData().then(function () {
              if (BEM_PORTAL.UI) {
                BEM_PORTAL.UI.showToast("Seluruh data berhasil dikembalikan ke kondisi awal.");
              }
              global.setTimeout(function () {
                global.location.reload();
              }, 450);
            });
          }
        });
      });
    });

    if (BEM_PORTAL.UI && typeof BEM_PORTAL.UI.mountNotificationBell === "function") {
      BEM_PORTAL.UI.mountNotificationBell();
    }

    return adminUser;
  }

  function renderPagination(containerEl, pageInfo, onPageChange) {
    if (!containerEl) return;
    containerEl.innerHTML = "";
    if (!pageInfo || pageInfo.total === 0) {
      containerEl.hidden = true;
      return;
    }
    containerEl.hidden = false;

    const info = document.createElement("span");
    info.className = "pagination-bar__info";
    info.textContent =
      "Menampilkan " +
      pageInfo.startNumber +
      "–" +
      pageInfo.endNumber +
      " dari " +
      pageInfo.total +
      " data (Halaman " +
      pageInfo.page +
      " / " +
      pageInfo.totalPages +
      ")";

    const controls = document.createElement("div");
    controls.className = "pagination-bar__controls";

    function createBtn(label, targetPage, disabled, isCurrent) {
      const btn = document.createElement("button");
      btn.type = "button";
      btn.className = "page-btn" + (isCurrent ? " is-current" : "");
      btn.textContent = label;
      btn.disabled = disabled;
      if (isCurrent) btn.setAttribute("aria-current", "page");
      btn.addEventListener("click", function () {
        onPageChange(targetPage);
      });
      return btn;
    }

    controls.appendChild(createBtn("Sebelumnya", pageInfo.page - 1, pageInfo.page <= 1, false));
    for (let p = 1; p <= pageInfo.totalPages; p++) {
      controls.appendChild(createBtn(String(p), p, false, p === pageInfo.page));
    }
    controls.appendChild(createBtn("Berikutnya", pageInfo.page + 1, pageInfo.page >= pageInfo.totalPages, false));

    containerEl.append(info, controls);
  }

  BEM_PORTAL.ADMIN_LAYOUT = {
    init: renderAdminShell,
    confirmAction: confirmAction,
    renderPagination: renderPagination
  };
})(window);
