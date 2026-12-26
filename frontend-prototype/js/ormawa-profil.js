(function (global) {
  "use strict";

  const BEM_PORTAL = (global.BEM_PORTAL = global.BEM_PORTAL || {});

  function initProfilAkunPage() {
    const layout = BEM_PORTAL.ORMAWA_LAYOUT;
    const service = BEM_PORTAL.ORMAWA_SERVICE;
    if (!layout || !service) return;

    const user = layout.init("profil");
    if (!user) return;

    const form = document.getElementById("profil-akun-form");
    const namaInput = document.getElementById("prof-nama");
    const orgInput = document.getElementById("prof-org");
    const emailInput = document.getElementById("prof-email");
    const roleInput = document.getElementById("prof-role");
    const statusInput = document.getElementById("prof-status");
    const feedback = document.getElementById("profil-feedback");

    function populateFields(u) {
      if (namaInput) namaInput.value = u.nama_lengkap;
      if (orgInput) orgInput.value = u.asal_organisasi || "-";
      if (emailInput) emailInput.value = u.email;
      if (roleInput) roleInput.value = "Pengurus Ormawa";
      if (statusInput) statusInput.value = u.is_active ? "Aktif" : "Nonaktif";
    }

    populateFields(user);

    if (form) {
      form.addEventListener("submit", function (event) {
        event.preventDefault();
        if (!feedback) return;

        const result = service.updateDemoProfile(user.id_user, {
          nama_lengkap: namaInput ? namaInput.value : ""
        });

        feedback.hidden = false;
        feedback.className = "form-feedback";

        if (!result.ok) {
          feedback.classList.add("form-feedback--error");
          feedback.textContent = result.message;
          if (namaInput) namaInput.focus();
          return;
        }

        // Sync topbar and header display immediately
        document.querySelectorAll("[data-user-name]").forEach(function (el) {
          el.textContent = result.user.nama_lengkap;
        });
        populateFields(result.user);

        feedback.classList.add("form-feedback--success");
        feedback.textContent =
          "Nama penanggung jawab diperbarui. Identitas organisasi, email, peran, dan status akun tetap terkunci.";
      });
    }
  }

  document.addEventListener("DOMContentLoaded", initProfilAkunPage);
})(window);
