(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  function initLoginPreview() {
    const modal = document.getElementById("login-modal");
    const form = document.getElementById("login-form");
    const emailInput = document.getElementById("login-email");
    const passInput = document.getElementById("login-password");
    const togglePass = document.getElementById("toggle-password");
    const feedback = document.getElementById("login-feedback");
    const loginContext = document.getElementById("login-context");

    const service = BEM_PORTAL.SHARED_SERVICE || BEM_PORTAL.ORMAWA_SERVICE;
    const ui = BEM_PORTAL.UI;

    if (!modal || !form || !emailInput || !passInput || !togglePass || !feedback) return;

    const activeUser = service ? service.getCurrentDemoUser() : null;

    if (activeUser && ui) {
      const isAdmin = service.isAdminRoleName ? service.isAdminRoleName(activeUser.nama_role) : activeUser.nama_role === "admin";
      document.querySelectorAll("[data-open-login]").forEach(function (trigger) {
        const source = trigger.getAttribute("data-open-login");
        if (source === "portal") {
          trigger.textContent = isAdmin ? "Dashboard Admin" : "Dashboard Ormawa";
          trigger.setAttribute(
            "aria-label",
            isAdmin ? "Buka Dashboard Admin BEM" : "Buka Dashboard Pengurus Ormawa"
          );
        }
      });
    }

    document.querySelectorAll("[data-open-login]").forEach(function (trigger) {
      trigger.addEventListener("click", function (event) {
        const source = trigger.getAttribute("data-open-login");
        const current = service ? service.getCurrentDemoUser() : null;

        if (current && ui) {
          event.preventDefault();
          const curIsOrmawa = service.isOrmawaRoleName ? service.isOrmawaRoleName(current.nama_role) : current.nama_role === "ormawa";
          const curIsAdmin = service.isAdminRoleName ? service.isAdminRoleName(current.nama_role) : current.nama_role === "admin";
          if (curIsOrmawa) {
            const targetPage = source === "esurat" ? "ormawa/pengajuan-surat.html" : "ormawa/dashboard.html";
            global.location.href = ui.resolvePath(targetPage);
            return;
          }
          if (curIsAdmin) {
            if (source === "esurat") {
              ui.showToast("Pengajuan E-Surat dilakukan melalui akun Pengurus Ormawa. Mengarahkan ke Surat Masuk Admin...");
              global.setTimeout(function () {
                global.location.href = ui.resolvePath("admin/surat-masuk.html");
              }, 650);
            } else {
              global.location.href = ui.resolvePath("admin/dashboard.html");
            }
            return;
          }
        }

        if (loginContext) {
          loginContext.textContent =
            source === "esurat"
              ? "Khusus Pengurus Ormawa dan Admin BEM. Mahasiswa/Publik dapat mengakses informasi tanpa login. Masuk sebagai Pengurus Ormawa untuk mengajukan E-Surat."
              : "Khusus Pengurus Ormawa dan Admin BEM. Mahasiswa/Publik dapat mengakses informasi tanpa login.";
        }
        feedback.hidden = true;
        feedback.textContent = "";
        if (ui) {
          ui.openModal("login-modal");
        }
      });
    });

    const params = new URLSearchParams(global.location.search);
    if (params.get("login") === "required" && !activeUser) {
      if (loginContext) {
        loginContext.textContent =
          "Khusus Pengurus Ormawa dan Admin BEM. Mahasiswa/Publik dapat mengakses informasi tanpa login. Sesi belum aktif atau akun dinonaktifkan; silakan masuk terlebih dahulu.";
      }
      if (ui) {
        ui.openModal("login-modal");
      }
    }

    togglePass.addEventListener("click", function () {
      const showing = passInput.type === "text";
      passInput.type = showing ? "password" : "text";
      togglePass.textContent = showing ? "Lihat" : "Sembunyi";
      togglePass.setAttribute("aria-pressed", String(!showing));
      togglePass.setAttribute("aria-label", showing ? "Tampilkan kata sandi" : "Sembunyikan kata sandi");
    });

    form.addEventListener("submit", function (event) {
      event.preventDefault();
      const email = emailInput.value.trim().toLowerCase();
      const password = passInput.value;

      feedback.hidden = false;
      feedback.className = "form-feedback";

      if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        feedback.classList.add("form-feedback--error");
        feedback.textContent = "Masukkan alamat email akun yang valid.";
        emailInput.focus();
        return;
      }

      if (password.length < 6) {
        feedback.classList.add("form-feedback--error");
        feedback.textContent = "Kata sandi minimal 6 karakter.";
        passInput.focus();
        return;
      }

      if (!service) {
        feedback.classList.add("form-feedback--error");
        feedback.textContent = "Layanan data portal belum dimuat pada halaman ini.";
        return;
      }

      const result = service.loginDemo(email, password);
      if (!result.ok) {
        feedback.classList.add("form-feedback--error");
        feedback.textContent = result.message;
        return;
      }

      const isAdmin = result.role && (service.isAdminRoleName ? service.isAdminRoleName(result.role.nama_role) : result.role.nama_role === "admin");
      const destRelative = isAdmin ? "admin/dashboard.html" : "ormawa/dashboard.html";
      const destLabel = isAdmin ? "Dashboard Admin BEM" : "Dashboard Ormawa";

      feedback.classList.add("form-feedback--success");
      feedback.textContent =
        "Masuk sebagai " +
        (result.user.asal_organisasi || result.user.nama_lengkap) +
        ". Mengarahkan ke " +
        destLabel +
        "...";

      global.setTimeout(function () {
        global.location.href = ui ? ui.resolvePath(destRelative) : destRelative;
      }, 300);
    });
  }

  document.addEventListener("DOMContentLoaded", initLoginPreview);
})(window);
