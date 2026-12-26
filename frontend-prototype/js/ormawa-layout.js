(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  function getStatusClass(status) {
    if (status === "Terkirim") return "status-badge status-badge--sent";
    if (status === "Dalam Peninjauan") return "status-badge status-badge--review";
    if (status === "Perlu Revisi") return "status-badge status-badge--revision";
    if (status === "Disetujui") return "status-badge status-badge--approved";
    return "status-badge";
  }

  function renderSidebarAndHeader(activePageKey) {
    const service = BEM_PORTAL.ORMAWA_SERVICE;
    if (!service) return null;

    const currentUser = service.requireOrmawaSession();
    if (!currentUser) return null;

    const shell = document.getElementById("dash-shell");
    const sidebar = document.getElementById("dash-sidebar");
    const menuBtn = document.getElementById("dash-menu-btn");
    const backdrop = document.getElementById("dash-backdrop");

    // Populate user identity in sidebar & topbar
    const orgNameEls = document.querySelectorAll("[data-org-name]");
    const userNameEls = document.querySelectorAll("[data-user-name]");
    const userEmailEls = document.querySelectorAll("[data-user-email]");

    orgNameEls.forEach(function (el) {
      el.textContent = currentUser.asal_organisasi || "Organisasi Mahasiswa";
    });
    userNameEls.forEach(function (el) {
      el.textContent = currentUser.nama_lengkap;
    });
    userEmailEls.forEach(function (el) {
      el.textContent = currentUser.email;
    });

    // Highlight active sidebar navigation link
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

    // Sidebar toggle for desktop collapse & mobile drawer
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

    // Logout action
    document.querySelectorAll("[data-ormawa-logout]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        service.logoutDemo(true);
      });
    });

    // Optional QA Reset button
    document.querySelectorAll("[data-reset-demo]").forEach(function (btn) {
      btn.addEventListener("click", function () {
        service.resetDemoData().then(function () {
          if (BEM_PORTAL.UI) {
            BEM_PORTAL.UI.showToast("Data berhasil dikembalikan ke kondisi awal.");
          }
          global.setTimeout(function () {
            global.location.reload();
          }, 400);
        });
      });
    });

    if (BEM_PORTAL.UI && typeof BEM_PORTAL.UI.mountNotificationBell === "function") {
      BEM_PORTAL.UI.mountNotificationBell();
    }

    return currentUser;
  }

  function createPdfDropzone(options) {
    const fileInput = options.fileInput;
    const dropzone = options.dropzone;
    const pickBtn = options.pickBtn;
    const replaceBtn = options.replaceBtn;
    const removeBtn = options.removeBtn;
    const fileBox = options.fileBox;
    const fileNameEl = options.fileNameEl;
    const fileSizeEl = options.fileSizeEl;
    const previewEmpty = options.previewEmpty;
    const previewWrap = options.previewWrap;
    const previewFrame = options.previewFrame;
    const validateFn = options.validateFn;
    const onFeedback = options.onFeedback;

    let selectedFile = null;
    let currentObjectUrl = null;

    function revokePreview() {
      if (currentObjectUrl) {
        URL.revokeObjectURL(currentObjectUrl);
        currentObjectUrl = null;
      }
      if (previewFrame) previewFrame.removeAttribute("src");
    }

    function clear() {
      selectedFile = null;
      if (fileInput) fileInput.value = "";
      if (fileBox) fileBox.hidden = true;
      if (previewWrap) previewWrap.hidden = true;
      if (previewEmpty) previewEmpty.hidden = false;
      revokePreview();
    }

    function handleFileSelection(file) {
      if (!file) return;
      if (typeof onFeedback === "function") onFeedback(null, "");

      validateFn(file).then(function (check) {
        if (!check.valid) {
          clear();
          if (typeof onFeedback === "function") onFeedback("error", check.error);
          return;
        }
        selectedFile = file;
        if (fileNameEl) fileNameEl.textContent = check.fileName;
        if (fileSizeEl) fileSizeEl.textContent = check.sizeText + " · Format PDF tervalidasi";
        if (fileBox) fileBox.hidden = false;

        revokePreview();
        currentObjectUrl = URL.createObjectURL(file);
        if (previewFrame) previewFrame.src = currentObjectUrl;
        if (previewWrap) previewWrap.hidden = false;
        if (previewEmpty) previewEmpty.hidden = true;
      });
    }

    if (pickBtn && fileInput) {
      pickBtn.addEventListener("click", function () { fileInput.click(); });
    }
    if (replaceBtn && fileInput) {
      replaceBtn.addEventListener("click", function () { fileInput.click(); });
    }
    if (removeBtn) removeBtn.addEventListener("click", clear);
    if (fileInput) {
      fileInput.addEventListener("change", function () {
        if (fileInput.files && fileInput.files[0]) {
          handleFileSelection(fileInput.files[0]);
        }
      });
    }
    if (dropzone) {
      ["dragenter", "dragover"].forEach(function (evName) {
        dropzone.addEventListener(evName, function (event) {
          event.preventDefault();
          dropzone.classList.add("is-dragover");
        });
      });
      ["dragleave", "drop"].forEach(function (evName) {
        dropzone.addEventListener(evName, function (event) {
          event.preventDefault();
          dropzone.classList.remove("is-dragover");
        });
      });
      dropzone.addEventListener("drop", function (event) {
        const dt = event.dataTransfer;
        if (dt && dt.files && dt.files[0]) {
          handleFileSelection(dt.files[0]);
        }
      });
    }

    global.addEventListener("beforeunload", revokePreview);

    return {
      getSelectedFile: function () { return selectedFile; },
      clear: clear,
      revoke: revokePreview
    };
  }

  BEM_PORTAL.ORMAWA_LAYOUT = {
    init: renderSidebarAndHeader,
    getStatusClass: getStatusClass,
    createPdfDropzone: createPdfDropzone
  };
})(window);
